<?php

namespace Pivel\Hydro2Tidal\Services\Tidal;

use Exception;
use Override;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2Identity\Models\Identity\User;
use Pivel\Hydro2\Models\Uuid;
use Pivel\Hydro2\Services\ILoggerService;
use RuntimeException;
use Socket;

class TidalServer implements ITidalServer
{
    private Hydro2 $_app;
    private ILoggerService $_logger;
    private ITidalService $_tidalService;
    private TidalConfiguration $_configuration;
    private ?string $_startupConfigurationFingerprint = null;

    private array $_subscriptions = [];
    /**
     * Key is token, value is an array of connections for that token.
     * @var array<string, array<int, TidalConnection>> $_authenticatedConnections
     */
    private array $_authenticatedConnections = [];
    /**
     * Key is event, value is an array of client connections for that event.
     * @var array<string, array<int, TidalConnection>> $_clientSubscriptions
     */
    private array $_clientSubscriptions = [];

    // key is unique string, value is TidalConnection
    // contains all connections, even if they haven't submitted a token yet.
    private array $_connections = [];

    public function __construct(Hydro2 $app, ILoggerService $logger, ITidalService $tidalService, TidalConfiguration $configuration)
    {
        $this->_app = $app;
        $this->_logger = $logger;
        $this->_tidalService = $tidalService;
        $this->_configuration = $configuration;
    }

    public function Start(): void
    {
        $stopFile = $this->_configuration->GetStopFilePath();
        if (is_file($stopFile) && !unlink($stopFile)) {
            throw new RuntimeException("Unable to clear the previous Tidal stop signal.");
        }
        $this->_startupConfigurationFingerprint = $this->_configuration->GetConfigurationFingerprint();
        $this->writeStatus(TidalStatus::Starting);

        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if ($socket === false) {
            $message = "Failed to create socket: " . socket_strerror(socket_last_error());
            $this->_logger->Error("TidalServer", $message);
            $this->writeStatus(TidalStatus::Stopped);
            throw new RuntimeException($message);
        }

        try {
            if (!socket_set_option($socket, SOL_SOCKET, SO_REUSEADDR, 1)) {
                throw new RuntimeException("Failed to set socket option: " . socket_strerror(socket_last_error($socket)));
            }
            if (!socket_bind($socket, $this->_configuration->listenAddress, $this->_configuration->listenPort)) {
                throw new RuntimeException("Failed to bind socket: " . socket_strerror(socket_last_error($socket)));
            }
            if (!socket_listen($socket)) {
                throw new RuntimeException("Failed to listen on socket: " . socket_strerror(socket_last_error($socket)));
            }

            $this->loop($socket);
        } catch (\Throwable $exception) {
            $this->_logger->Error("TidalServer", $exception->getMessage());
            $this->writeStatus(TidalStatus::Stopped);
            throw $exception;
        } finally {
            socket_close($socket);
        }
    }

    public static function Stop(TidalConfiguration $configuration, int $timeoutSeconds = 10): void
    {
        if ($timeoutSeconds < 0) {
            throw new \InvalidArgumentException('Tidal stop timeout must not be negative.');
        }
        if (self::GetStatus($configuration) === TidalStatus::Stopped) {
            return;
        }

        self::writeState($configuration, TidalStatus::Stopping);
        if (!touch($configuration->GetStopFilePath())) {
            throw new RuntimeException("Unable to create the Tidal stop signal.");
        }
        $deadline = time() + $timeoutSeconds;
        while (self::GetStatus($configuration) !== TidalStatus::Stopped) {
            if (time() >= $deadline) {
                throw new RuntimeException("Timed out waiting for Tidal to stop.");
            }
            sleep(1);
        }

        if (file_exists($configuration->GetStopFilePath()) && !unlink($configuration->GetStopFilePath())) {
            throw new RuntimeException("Unable to remove the Tidal stop signal.");
        }
    }

    public static function GetStatus(TidalConfiguration $configuration): TidalStatus
    {
        $state = self::readState($configuration);
        if ($state === null || time() - $state['updated_at'] > 5) {
            return TidalStatus::Stopped;
        }

        return TidalStatus::from($state['status']);
    }

    public static function IsRestartRequired(TidalConfiguration $configuration): bool
    {
        if (self::GetStatus($configuration) === TidalStatus::Stopped) {
            return false;
        }

        $state = self::readState($configuration);
        $startupFingerprint = $state['configuration_fingerprint'] ?? null;

        return !is_string($startupFingerprint)
            || !hash_equals($startupFingerprint, $configuration->GetConfigurationFingerprint());
    }

    public static function IsRunning(TidalConfiguration $configuration): bool
    {
        return self::GetStatus($configuration) === TidalStatus::Running;
    }

    public function Subscribe(string $event, callable $callback): void
    {
        $this->_subscriptions[$event][] = $callback;
    }

    public function Publish(string $event, TidalConnection|null $connection = null, array|null $data = null): void
    {
        // Process the event and data
        if (isset($this->_subscriptions[$event])) {
            foreach ($this->_subscriptions[$event] as $callback) {
                try {
                    call_user_func($callback, $this, $connection, $data);
                } catch (\Throwable $e) {
                    $this->_logger->Error("TidalServer", "Error invoking Tidal subscriber for event '$event': " . $e->getMessage());
                }
            }
        }
    }

    public function SendToAll(string $event, array|null $data = null): void
    {
        foreach ($this->_authenticatedConnections as $token => $connections) {
            $this->SendToClient($token, $event, $data);
        }
    }

    public function SendToUsersWithPermission(string $permission, string $event, array|null $data = null) : void
    {
        foreach ($this->_authenticatedConnections as $token => $connections) {
            foreach ($connections as $connection) {
                if (!$connection->user->GetUserRole()->HasPermission($permission)) {
                    // token is per user, so if one connection for this token doesn't have permission, we can skip the rest of the connections for this token
                    break;
                }

                $this->SendToClient($token, $event, $data);
            }
        }
    }

    public function SendToUsersWithTokenReference(string $reference, string $event, ?array $data = null): void
    {
        foreach ($this->_authenticatedConnections as $token => $connections) {
            foreach ($connections as $connection) {
                if ($connection->token?->reference !== $reference) {
                    // connections all share the same token, so if one connection for this token doesn't match the reference,
                    // we can skip the rest of the connections for this token
                    break;
                }

                $this->SendToClient($token, $event, $data);
            }
        }
    }

    public function SendToUser(User $user, string $event, array|null $data = null): void
    {
        $this->SendToUserId($user->Id, $event, $data);
    }

    public function SendToUserId(Uuid $user, string $event, array|null $data = null): void
    {
        $tokens = $this->_tidalService->GetTokensByUserId($user);

        foreach ($tokens as $token) {
            $this->SendToClient($token->token, $event, $data);
        }
    }

    public function SendToClient(string $token, string $event, array|null $data = null): void
    {
        if (!isset($this->_authenticatedConnections[$token])) {
            return;
        }

        foreach ($this->_authenticatedConnections[$token] as $connection) {
            // send the event and data to the connection
            //$connection->send(json_encode(['event' => $event, 'data' => $data]));
            $messageData = ['event' => $event];
            if ($data !== null) {
                $messageData['data'] = $data;
            }
            $this->send($connection, json_encode($messageData));
        }
    }

    // ======= Socket management methods =======
    private function loop(Socket $socket)
    {
        $nextKeepAliveTime = time() + 60; // 30 seconds from now
        while (true) {
            if (file_exists($this->_configuration->GetStopFilePath())) {
                $this->writeStatus(TidalStatus::Stopping);
                // disconnect all clients
                $this->_logger->Info("TidalServer", "Stopping Tidal server. Disconnecting all clients...");
                foreach ($this->_connections as $connection) {
                    $this->disconnectClient($connection->socket, false);
                }
                $this->writeStatus(TidalStatus::Stopped);
                $this->_logger->Info("TidalServer", "Tidal server stopped.");
                break;
            }
            $this->writeStatus(TidalStatus::Running);

            $now = time();
            if ($now >= $nextKeepAliveTime) {
                // send keep-alive ping to all clients
                $this->SendToAll('pivel.hydro2.keepalive');
                $nextKeepAliveTime = $now + 60; // next keep-alive in 30 seconds
            }

            $r = $w = $e = array_merge(
                [$socket],
                array_map(function(TidalConnection $conn) { return $conn->socket; }, $this->_connections)
            );
            socket_select($r, $w, $e, 1);
            foreach ($r as $read_socket) {
                if ($read_socket === $socket) {
                    $client_socket = socket_accept($socket);
                    if (!$client_socket) {
                        $this->_logger->Error("TidalServer", "Failed to accept client connection: " . socket_strerror(socket_last_error($socket)));
                        continue;
                    }

                    $this->handleNewConnection($client_socket);
                    $this->_logger->Info("TidalServer", "New client connected.");
                    continue;
                }

                $n = socket_recv($read_socket, $buffer, 2048, 0);
                if ($n === false) {
                    switch (socket_last_error($read_socket)) {
                        case SOCKET_ENETRESET:
                        case SOCKET_ECONNABORTED:
                        case SOCKET_ECONNRESET:
                        case SOCKET_ESHUTDOWN:
                        case SOCKET_ETIMEDOUT:
                        case SOCKET_ECONNREFUSED:
                        case SOCKET_EHOSTDOWN:
                        case SOCKET_EHOSTUNREACH:
                        case SOCKET_EREMOTEIO:
                        case 125: // ECANCELED
                            $this->_logger->Info("TidalServer", "Client disconnected.");
                            $this->disconnectClient($read_socket);
                            break;
                        default:
                            $this->_logger->Error("TidalServer", "Socket error: " . socket_strerror(socket_last_error($read_socket)));
                    }
                    continue;
                }

                if ($n === 0) {
                    $this->_logger->Info("TidalServer", "Client disconnected.");
                    $this->disconnectClient($read_socket);
                    continue;
                }

                // get TidalConnection from socket
                $connection = $this->getTidalConnectionFromSocket($read_socket);
                if (!$connection) {
                    $this->_logger->Error("TidalServer", "Failed to get TidalConnection from socket.");
                    continue;
                }

                // if handshake is not complete, perform handshake
                // add buffer to connection's buffer
                // if buffer contains a complete message, process it
                if (!$connection->isHandshakeComplete) {
                    $connection->handshakeBuffer .= substr($buffer, 0, $n);
                    $handshakeEnd = strpos($connection->handshakeBuffer, "\r\n\r\n");
                    if ($handshakeEnd === false) {
                        continue;
                    }

                    $handshakeLength = $handshakeEnd + 4;
                    $handshake = substr($connection->handshakeBuffer, 0, $handshakeLength);
                    $connection->receiveBuffer = substr($connection->handshakeBuffer, $handshakeLength);
                    $connection->handshakeBuffer = '';
                    $this->doHandshake($connection, $handshake);
                    if (!$connection->isHandshakeComplete) {
                        continue;
                    }
                    $this->splitPacket($connection);
                    continue;
                }

                $connection->receiveBuffer .= substr($buffer, 0, $n);
                $this->splitPacket($connection);
            }
        }
    }

    private function writeStatus(TidalStatus $status): void
    {
        self::writeState($this->_configuration, $status, $this->_startupConfigurationFingerprint);
    }

    private static function writeState(
        TidalConfiguration $configuration,
        TidalStatus $status,
        ?string $configurationFingerprint = null,
    ): void
    {
        if (!is_dir($configuration->stateDirectory)
            && !mkdir($configuration->stateDirectory, 0770, true)
            && !is_dir($configuration->stateDirectory)
        ) {
            throw new RuntimeException("Unable to create Tidal state directory: {$configuration->stateDirectory}");
        }

        if ($configurationFingerprint === null) {
            $configurationFingerprint = self::readState($configuration)['configuration_fingerprint'] ?? null;
        }

        $state = [
            'status' => $status->value,
            'updated_at' => time(),
        ];
        if ($configurationFingerprint !== null) {
            $state['configuration_fingerprint'] = $configurationFingerprint;
        }
        $contents = json_encode($state, JSON_THROW_ON_ERROR);
        $handle = fopen($configuration->GetStateFilePath(), 'c+b');
        if ($handle === false) {
            throw new RuntimeException("Unable to open Tidal status file for writing.");
        }

        $locked = false;
        try {
            if (!flock($handle, LOCK_EX)) {
                throw new RuntimeException("Unable to lock Tidal status file for writing.");
            }
            $locked = true;

            if (!ftruncate($handle, 0) || !rewind($handle)) {
                throw new RuntimeException("Unable to truncate Tidal status file.");
            }

            $bytesWritten = 0;
            $contentsLength = \strlen($contents);
            while ($bytesWritten < $contentsLength) {
                $written = fwrite($handle, substr($contents, $bytesWritten));
                if ($written === false || $written === 0) {
                    throw new RuntimeException("Unable to write Tidal status file.");
                }
                $bytesWritten += $written;
            }
            if (!fflush($handle)) {
                throw new RuntimeException("Unable to flush Tidal status file.");
            }
        } finally {
            if ($locked) {
                flock($handle, LOCK_UN);
            }
            fclose($handle);
        }
    }

    /**
     * @return array{status: string, updated_at: int, configuration_fingerprint?: string}|null
     */
    private static function readState(TidalConfiguration $configuration): ?array
    {
        $stateFile = $configuration->GetStateFilePath();
        if (!is_file($stateFile)) {
            return null;
        }

        $handle = fopen($stateFile, 'rb');
        if ($handle === false) {
            throw new RuntimeException("Unable to read Tidal status file.");
        }
        try {
            if (!flock($handle, LOCK_SH)) {
                throw new RuntimeException("Unable to lock Tidal status file.");
            }
            $contents = stream_get_contents($handle);
            flock($handle, LOCK_UN);
        } finally {
            fclose($handle);
        }
        if ($contents === false) {
            throw new RuntimeException("Unable to read Tidal status file.");
        }

        try {
            $state = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return null;
        }
        if (!is_array($state)
            || !isset($state['status'], $state['updated_at'])
            || !is_string($state['status'])
            || TidalStatus::tryFrom($state['status']) === null
            || !is_int($state['updated_at'])
            || isset($state['configuration_fingerprint']) && !is_string($state['configuration_fingerprint'])
        ) {
            return null;
        }

        return $state;
    }

    // unadjusted code
    private function process(TidalConnection $connection, string $message)
    {
        $messageData = json_decode(trim($message), true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->_logger->Error("TidalServer", "Failed to decode JSON message from user {$connection->id}: " . json_last_error_msg());
            $this->send($connection, json_encode(['error' => 'Invalid JSON message']));
            return;
        }

        if (!$connection->isAuthenticated) {
            // first message must have "token" field
            if (!isset($messageData['token'])) {
                $this->send($connection, json_encode(['error' => 'Missing token']));
                return;
            }

            // validate token and get user if there is one associated
            try {
                $token = $this->_tidalService->GetTokenByValue($messageData['token']);
                if (!$token) {
                    $this->send($connection, json_encode(['error' => 'Invalid token']));
                    return;
                }
            } catch (Exception $e) {
                $this->send($connection, json_encode(['error' => 'Error occurred while validating token']));
                return;
            }

            $this->_logger->Info("TidalServer", "Connection {$connection->id} authenticated.");
            $connection->token = $token;
            $connection->user = $token->user;
            $connection->isAuthenticated = true;
            $this->_authenticatedConnections[$connection->token->token][] = $connection;
        }

        // message contents:
        // {'subscribe': ['event1', 'event2']}
        // {'unsubscribe': ['event1', 'event2']}
        // {'event': 'event_name', 'data': {...}}`
        // {'events': []}
        if (isset($messageData['subscribe'])) {
            foreach ($messageData['subscribe'] as $event) {
                if (!isset($this->_clientSubscriptions[$event])) {
                    $this->_clientSubscriptions[$event] = [];
                }
                if (!in_array($connection, $this->_clientSubscriptions[$event])) {
                    $this->_clientSubscriptions[$event][] = $connection;
                }
                if (!in_array($event, $connection->subscriptions)) {
                    $connection->subscriptions[] = $event;
                }
            }
        }
        if (isset($messageData['unsubscribe'])) {
            foreach ($messageData['unsubscribe'] as $event) {
                if (isset($this->_clientSubscriptions[$event])) {
                    $index = array_search($connection, $this->_clientSubscriptions[$event]);
                    if ($index !== false) {
                        unset($this->_clientSubscriptions[$event][$index]);
                    }
                }
                if (($key = array_search($event, $connection->subscriptions)) !== false) {
                    unset($connection->subscriptions[$key]);
                }
            }
        }
        if (isset($messageData['event'])) {
            // publish event to all subscribers
            $event = $messageData['event'];
            $data = $messageData['data'] ?? null;

            $this->Publish($event, $connection, $data);
        }
        if (isset($messageData['events'])) {
            foreach ($messageData['events'] as $eventData) {
                $event = $eventData['event'];
                $data = $eventData['data'] ?? null;

                $this->Publish($event, $connection, $data);
            }
        }
    }

    private function onConnected($user) {}

    private function onClosed($user) {}

    private function handleNewConnection(Socket $socket)
    {
        $connection = new TidalConnection($socket, uniqid('u'));
        // = new WebSocketUser(uniqid('u'), $socket);
        $this->_connections[$connection->id] = $connection;
    }

    private function disconnectClient(Socket $socket, $triggerClosed = true, $sockErrNo = null)
    {
        $this->_logger->Debug("TidalServer", "Disconnecting client.");
        $connection = $this->getTidalConnectionFromSocket($socket);

        if ($connection === null) {
            return;
        }

        // remove from list of all connections
        unset($this->_connections[$connection->id]);
        $connection->isAuthenticated = false;

        // remove from authenticatedconnections[$connection->token]
        if (!is_null($connection->token) && isset($this->_authenticatedConnections[$connection->token->token])) {
            $index = array_search($connection, $this->_authenticatedConnections[$connection->token->token]);
            if ($index !== false) {
                unset($this->_authenticatedConnections[$connection->token->token][$index]);
            }
        }

        // remove from clientSubscriptions[$event] for each event in $connection->subscriptions
        foreach ($connection->subscriptions as $event) {
            if (isset($this->_clientSubscriptions[$event])) {
                $index = array_search($connection, $this->_clientSubscriptions[$event]);
                if ($index !== false) {
                    unset($this->_clientSubscriptions[$event][$index]);
                }
            }
        }

        if (!is_null($sockErrNo)) {
            socket_clear_error($socket);
        }

        if ($triggerClosed) {
            $this->_logger->Info("TidalServer", "Client disconnected. Triggering closed event.");
            $this->onClosed($connection);
            socket_close($connection->socket);
        } else {
            $message = $this->frame('', $connection, 'close');
            socket_write($connection->socket, $message, strlen($message));
        }
    }

    private function getTidalConnectionFromSocket(Socket $socket) : TidalConnection|null
    {
        foreach ($this->_connections as $id => $connection) {
            if ($connection->socket == $socket) {
                return $connection;
            }
        }

        return null;
    }

    private function doHandshake(TidalConnection $connection, string $buffer)
    {
        $this->_logger->Debug("TidalServer", "Performing handshake with client.");
        $magicGUID = "258EAFA5-E914-47DA-95CA-C5AB0DC85B11";
        $headers = array();
        $lines = explode("\n", $buffer);
        foreach ($lines as $line) {
            if (strpos($line, ":") !== false) {
                $header = explode(":", $line, 2);
                $headers[strtolower(trim($header[0]))] = trim($header[1]);
            } elseif (stripos($line, "get ") !== false) {
                preg_match("/GET (.*) HTTP/i", $buffer, $reqResource);
                $headers['get'] = trim($reqResource[1]);
            }
        }
        if (isset($headers['get'])) {
            $requestedPath = parse_url($headers['get'], PHP_URL_PATH);
            if ($requestedPath !== $this->_configuration->path) {
                $handshakeResponse = "HTTP/1.1 404 Not Found\r\n\r\n";
            }
        } else {
            $handshakeResponse = "HTTP/1.1 405 Method Not Allowed\r\n\r\n";
        }
        if (!isset($headers['host']) || !$this->checkHost($headers['host'])) {
            $handshakeResponse = "HTTP/1.1 400 Bad Request";
        }
        if (!isset($headers['upgrade']) || strtolower($headers['upgrade']) != 'websocket') {
            $handshakeResponse = "HTTP/1.1 400 Bad Request";
        }
        if (!isset($headers['connection']) || strpos(strtolower($headers['connection']), 'upgrade') === FALSE) {
            $handshakeResponse = "HTTP/1.1 400 Bad Request";
        }
        if (!isset($headers['sec-websocket-key'])) {
            $handshakeResponse = "HTTP/1.1 400 Bad Request";
        }
        if (!isset($headers['sec-websocket-version']) || strtolower($headers['sec-websocket-version']) != 13) {
            $this->_logger->Warn("TidalServer", "Client requested an unsupported WebSocket version; only version 13 is supported.");
            $handshakeResponse = "HTTP/1.1 426 Upgrade Required\r\nSec-WebSocketVersion: 13";
        }
        if (isset($headers['sec-websocket-protocol']) && !$this->checkWebsocProtocol($headers['sec-websocket-protocol'])) {
            $handshakeResponse = "HTTP/1.1 400 Bad Request";
        }
        if (isset($headers['sec-websocket-extensions']) && !$this->checkWebsocExtensions($headers['sec-websocket-extensions'])) {
            $handshakeResponse = "HTTP/1.1 400 Bad Request";
        }

        // Done verifying the _required_ headers and optionally required headers.

        if (isset($handshakeResponse)) {
            $this->_logger->Warn("TidalServer", "WebSocket handshake failed.");
            socket_write($connection->socket, $handshakeResponse, strlen($handshakeResponse));
            $this->disconnectClient($connection->socket);
            return;
        }

        $connection->headers = $headers;
        $connection->isHandshakeComplete = true;

        $webSocketKeyHash = sha1($headers['sec-websocket-key'] . $magicGUID);

        $rawToken = "";
        for ($i = 0; $i < 20; $i++) {
            $rawToken .= chr(hexdec(substr($webSocketKeyHash, $i * 2, 2)));
        }
        $handshakeToken = base64_encode($rawToken) . "\r\n";

        $subProtocol = (isset($headers['sec-websocket-protocol'])) ? $this->processProtocol($headers['sec-websocket-protocol']) : "";
        $extensions = (isset($headers['sec-websocket-extensions'])) ? $this->processExtensions($headers['sec-websocket-extensions']) : "";

        $handshakeResponse = "HTTP/1.1 101 Switching Protocols\r\nUpgrade: websocket\r\nConnection: Upgrade\r\nSec-WebSocket-Accept: $handshakeToken$subProtocol$extensions\r\n";
        socket_write($connection->socket, $handshakeResponse, strlen($handshakeResponse));
        $this->_logger->Debug("TidalServer", "WebSocket handshake completed.");
        $this->onConnected($connection);
    }

    protected function checkHost($hostName)
    {
        return true; // Override and return false if the host is not one that you would expect.
        // Ex: You only want to accept hosts from the my-domain.com domain,
        // but you receive a host from malicious-site.com instead.
    }

    protected function checkOrigin($origin)
    {
        return true; // Override and return false if the origin is not one that you would expect.
    }

    protected function checkWebsocProtocol($protocol)
    {
        return true; // Override and return false if a protocol is not found that you would expect.
    }

    protected function checkWebsocExtensions($extensions)
    {
        return true; // Override and return false if an extension is not found that you would expect.
    }

    protected function processProtocol($protocol)
    {
        return ""; // return either "Sec-WebSocket-Protocol: SelectedProtocolFromClientList\r\n" or return an empty string.  
        // The carriage return/newline combo must appear at the end of a non-empty string, and must not
        // appear at the beginning of the string nor in an otherwise empty string, or it will be considered part of 
        // the response body, which will trigger an error in the client as it will not be formatted correctly.
    }

    protected function processExtensions($extensions)
    {
        return ""; // return either "Sec-WebSocket-Extensions: SelectedExtensions\r\n" or return an empty string.
    }

    private function splitPacket(TidalConnection $connection): void
    {
        while (strlen($connection->receiveBuffer) >= 2) {
            $headers = $this->extractHeaders($connection->receiveBuffer);
            $headers_size = $this->calcoffset($headers);
            $framesize = $headers['length'] + $headers_size;

            if (strlen($connection->receiveBuffer) < $framesize) {
                return;
            }

            $frame = substr($connection->receiveBuffer, 0, $framesize);
            $connection->receiveBuffer = substr($connection->receiveBuffer, $framesize);

            $message = $this->deframe($frame, $connection);
            if ($connection->hasSentClose) {
                $this->disconnectClient($connection->socket);
                return;
            } elseif ($message !== false && $message !== "") {
                if ((preg_match('//u', $message)) || ($headers['opcode'] == 2)) {
                    //$this->stdout("Text msg encoded UTF-8 or Binary msg\n".$message); 
                    $this->process($connection, $message);
                } else {
                    $this->_logger->Warn("TidalServer", "Text msg not encoded UTF-8");
                }
            }
        }
    }

    public function send(TidalConnection $connection, string $message)
    {
        if ($connection->isHandshakeComplete) {
            $message = $this->frame($message, $connection);
            $result = socket_write($connection->socket, $message, strlen($message));
        } else {
            // User has not yet performed their handshake.  Store for sending later.
            //$holdingMessage = array('user' => $connection, 'message' => $message);
            //$this->heldMessages[] = $holdingMessage;
        }
    }

    private function frame(string $message, TidalConnection $connection, string $messageType = "text", bool $messageContinues = false)
    {
        $b1 = 0;
        switch ($messageType) {
            case 'continuous':
                $b1 = 0;
                break;
            case 'text':
                $b1 = ($connection->sendingContinuous) ? 0 : 1;
                break;
            case 'binary':
                $b1 = ($connection->sendingContinuous) ? 0 : 2;
                break;
            case 'close':
                $b1 = 8;
                break;
            case 'ping':
                $b1 = 9;
                break;
            case 'pong':
                $b1 = 10;
                break;
        }
        if ($messageContinues) {
            $connection->sendingContinuous = true;
        } else {
            $b1 += 128;
            $connection->sendingContinuous = false;
        }

        $length = strlen($message);
        $lengthField = "";
        if ($length < 126) {
            $b2 = $length;
        } elseif ($length < 65536) {
            $b2 = 126;
            $hexLength = dechex($length);
            //$this->stdout("Hex Length: $hexLength");
            if (strlen($hexLength) % 2 == 1) {
                $hexLength = '0' . $hexLength;
            }
            $n = strlen($hexLength) - 2;

            for ($i = $n; $i >= 0; $i = $i - 2) {
                $lengthField = chr(hexdec(substr($hexLength, $i, 2))) . $lengthField;
            }
            while (strlen($lengthField) < 2) {
                $lengthField = chr(0) . $lengthField;
            }
        } else {
            $b2 = 127;
            $hexLength = dechex($length);
            if (strlen($hexLength) % 2 == 1) {
                $hexLength = '0' . $hexLength;
            }
            $n = strlen($hexLength) - 2;

            for ($i = $n; $i >= 0; $i = $i - 2) {
                $lengthField = chr(hexdec(substr($hexLength, $i, 2))) . $lengthField;
            }
            while (strlen($lengthField) < 8) {
                $lengthField = chr(0) . $lengthField;
            }
        }

        return chr($b1) . chr($b2) . $lengthField . $message;
    }

    protected function calcoffset(array $headers)
    {
        $offset = 2;
        if ($headers['hasmask']) {
            $offset += 4;
        }
        if ($headers['length'] > 65535) {
            $offset += 8;
        } elseif ($headers['length'] > 125) {
            $offset += 2;
        }
        return $offset;
    }

    protected function deframe(string $message, TidalConnection &$connection)
    {
        //echo $this->strtohex($message);
        $headers = $this->extractHeaders($message);
        $pongReply = false;
        $willClose = false;
        switch ($headers['opcode']) {
            case 0:
            case 1:
            case 2:
                break;
            case 8:
                $connection->hasSentClose = true;
                return false;
            case 9:
                $pongReply = true;
            case 10:
                break;
            default:
                //$this->disconnect($user); // todo: fail connection
                $willClose = true;
                break;
        }

        /* Deal by split_packet() as now deframe() do only one frame at a time.
        if ($user->handlingPartialPacket) {
          $message = $user->partialBuffer . $message;
          $user->handlingPartialPacket = false;
          return $this->deframe($message, $user);
        }
        */

        if ($this->checkRSVBits($headers, $connection)) {
            return false;
        }

        if ($willClose) {
            // todo: fail the connection
            return false;
        }

        $payload = $connection->partialMessage . $this->extractPayload($message, $headers);

        if ($pongReply) {
            $reply = $this->frame($payload, $connection, 'pong');
            socket_write($connection->socket, $reply, strlen($reply));
            return false;
        }
        if ($headers['length'] > strlen($this->applyMask($headers, $payload))) {
            $connection->handlingPartialPacket = true;
            $connection->buffer = $message;
            return false;
        }

        $payload = $this->applyMask($headers, $payload);

        if ($headers['fin']) {
            $connection->partialMessage = "";
            return $payload;
        }
        $connection->partialMessage = $payload;
        return false;
    }

    protected function extractHeaders(string $message): array
    {
        $header = array(
            'fin'     => $message[0] & chr(128),
            'rsv1'    => $message[0] & chr(64),
            'rsv2'    => $message[0] & chr(32),
            'rsv3'    => $message[0] & chr(16),
            'opcode'  => ord($message[0]) & 15,
            'hasmask' => $message[1] & chr(128),
            'length'  => 0,
            'mask'    => ""
        );
        $header['length'] = (ord($message[1]) >= 128) ? ord($message[1]) - 128 : ord($message[1]);

        if ($header['length'] == 126) {
            if ($header['hasmask']) {
                $header['mask'] = $message[4] . $message[5] . $message[6] . $message[7];
            }
            $header['length'] = ord($message[2]) * 256
                + ord($message[3]);
        } elseif ($header['length'] == 127) {
            if ($header['hasmask']) {
                $header['mask'] = $message[10] . $message[11] . $message[12] . $message[13];
            }
            $header['length'] = ord($message[2]) * 65536 * 65536 * 65536 * 256
                + ord($message[3]) * 65536 * 65536 * 65536
                + ord($message[4]) * 65536 * 65536 * 256
                + ord($message[5]) * 65536 * 65536
                + ord($message[6]) * 65536 * 256
                + ord($message[7]) * 65536
                + ord($message[8]) * 256
                + ord($message[9]);
        } elseif ($header['hasmask']) {
            $header['mask'] = $message[2] . $message[3] . $message[4] . $message[5];
        }
        //echo $this->strtohex($message);
        //$this->printHeaders($header);
        return $header;
    }

    protected function extractPayload(string $message, array $headers): string
    {
        $offset = 2;
        if ($headers['hasmask']) {
            $offset += 4;
        }
        if ($headers['length'] > 65535) {
            $offset += 8;
        } elseif ($headers['length'] > 125) {
            $offset += 2;
        }
        return substr($message, $offset);
    }

    protected function applyMask(array $headers, string $payload): string
    {
        $effectiveMask = "";
        if ($headers['hasmask']) {
            $mask = $headers['mask'];
        } else {
            return $payload;
        }

        while (strlen($effectiveMask) < strlen($payload)) {
            $effectiveMask .= $mask;
        }
        while (strlen($effectiveMask) > strlen($payload)) {
            $effectiveMask = substr($effectiveMask, 0, -1);
        }
        return $effectiveMask ^ $payload;
    }

    protected function checkRSVBits(array $headers, TidalConnection $connection): bool
    { // override this method if you are using an extension where the RSV bits are used.
        if (ord($headers['rsv1']) + ord($headers['rsv2']) + ord($headers['rsv3']) > 0) {
            //$this->disconnect($connection); // todo: fail connection
            return true;
        }
        return false;
    }

    protected function strtohex(string $str): string
    {
        $strout = "";
        for ($i = 0; $i < strlen($str); $i++) {
            $strout .= (ord($str[$i]) < 16) ? "0" . dechex(ord($str[$i])) : dechex(ord($str[$i]));
            $strout .= " ";
            if ($i % 32 == 7) {
                $strout .= ": ";
            }
            if ($i % 32 == 15) {
                $strout .= ": ";
            }
            if ($i % 32 == 23) {
                $strout .= ": ";
            }
            if ($i % 32 == 31) {
                $strout .= "\n";
            }
        }
        return $strout . "\n";
    }
}
