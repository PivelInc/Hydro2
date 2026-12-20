<?php

namespace Pivel\Hydro2\Services\Tidal;

use DateTime;
use Override;
use Pivel\Hydro2\Extensions\Query;
use Pivel\Hydro2\Extensions\TidalController;
use Pivel\Hydro2\Extensions\TidalSubscription;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\HTTP\Request;
use Pivel\Hydro2\Models\Identity\User;
use Pivel\Hydro2\Models\Uuid;
use Pivel\Hydro2\Services\Entity\IEntityRepository;
use Pivel\Hydro2\Services\Entity\IEntityService;
use Pivel\Hydro2\Services\ILoggerService;
use Pivel\Hydro2\Services\PackageManifestService;
use ReflectionClass;
use RuntimeException;

class TidalService implements ITidalService
{
    private const string LOG_PACKAGE_NAME = "Hydro2/Tidal";

    private Hydro2 $_app;
    private ILoggerService $_logger;
    private IEntityService $_entityService;
    private PackageManifestService $_packageManifestService;
    private TidalConfiguration $_configuration;
    
    private IEntityRepository $_tokenRepository;

    public ITidalServer $server;

    // fields: date time
    public function __construct(
        Hydro2 $app,
        ILoggerService $logger,
        PackageManifestService $packageManifestService,
        IEntityService $entityService,
        TidalConfiguration $configuration,
    )
    {
        $this->_app = $app;
        $this->_logger = $logger;
        $this->_entityService = $entityService;
        $this->_packageManifestService = $packageManifestService;
        $this->_configuration = $configuration;
        
        $this->_tokenRepository = $this->_entityService->GetRepository(TidalToken::class);
    }

    public function PublishRemoteEvent(string $event, array|null $data = null): bool
    {
        if (!$this->IsTidalRunning()) {
            $this->_logger->Warn(self::LOG_PACKAGE_NAME, "Cannot publish event '{$event}' because Tidal service is not running.");
            return false;
        }

        // this method is used by controllers during regular HTTP requests, so the Tidal server is not available here.
        // process:
        // 1. generate a new token
        // 2. initiate a client connection to the websocket
        // 3. complete the handshake process
        // 4. send the token and event data to the websocket
        // 5. close the client connection

        $token = $this->CreateToken(new DateTime('+1 minute'), null, 'tidal_publish_event');

        $socket = socket_create(AF_INET, SOCK_STREAM, SOL_TCP);
        if ($socket === false || !socket_connect($socket, $this->_configuration->internalHost, $this->_configuration->listenPort)) {
            $this->_logger->Error(
                self::LOG_PACKAGE_NAME,
                "Unable to connect to Tidal server at {$this->_configuration->internalHost}:{$this->_configuration->listenPort}",
            );
            if ($socket !== false) {
                socket_close($socket);
            }
            return false;
        }

        try {
            $webSocketKey = base64_encode(random_bytes(16));
            $handshake = "GET {$this->_configuration->path} HTTP/1.1\r\n"
                . "Host: {$this->_configuration->internalHost}:{$this->_configuration->listenPort}\r\n"
                . "Upgrade: websocket\r\n"
                . "Connection: Upgrade\r\n"
                . "Sec-WebSocket-Key: {$webSocketKey}\r\n"
                . "Sec-WebSocket-Version: 13\r\n\r\n";
            socket_write($socket, $handshake, strlen($handshake));

            $response = '';
            while (!str_contains($response, "\r\n\r\n")) {
                $chunk = socket_read($socket, 2048);
                if ($chunk === false || $chunk === '') {
                    throw new \RuntimeException('Tidal handshake response was empty.');
                }
                $response .= $chunk;
            }

            $expectedAccept = base64_encode(hex2bin(sha1(
                $webSocketKey . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11'
            )));
            if (!str_starts_with($response, 'HTTP/1.1 101')
                || !preg_match('/\r\nSec-WebSocket-Accept:\s*([^\r\n]+)/i', $response, $matches)
                || trim($matches[1]) !== $expectedAccept
            ) {
                throw new \RuntimeException('Tidal websocket handshake failed.');
            }

            $message = json_encode([
                'token' => $token->token,
                'event' => $event,
                'data' => $data,
            ], JSON_THROW_ON_ERROR);
            $mask = random_bytes(4);
            $maskedMessage = '';
            for ($index = 0, $length = strlen($message); $index < $length; $index++) {
                $maskedMessage .= $message[$index] ^ $mask[$index % 4];
            }

            $length = strlen($maskedMessage);
            if ($length < 126) {
                $frame = chr(0x81) . chr(0x80 | $length);
            } elseif ($length <= 65535) {
                $frame = chr(0x81) . chr(0xFE) . pack('n', $length);
            } else {
                throw new \RuntimeException('Tidal message is too large.');
            }
            socket_write($socket, $frame . $mask . $maskedMessage);
            socket_write($socket, "\x88\x80\x00\x00\x00\x00");
            return true;
        } catch (\Throwable $exception) {
            $this->_logger->Error(self::LOG_PACKAGE_NAME, "Unable to publish Tidal event '{$event}': " . $exception->getMessage());
            return false;
        } finally {
            socket_close($socket);
        }

    }

    public function CreateToken(DateTime $expires, ?User $user, string|null $reference = null): TidalToken {
        $token = bin2hex(random_bytes(32));
        $tidalToken = new TidalToken($token, $expires, $user, $reference);
        $this->_tokenRepository->Create($tidalToken);
        return $tidalToken;
    }

    public function GetTokenByValue(string $token): TidalToken|null {
        $query = (new Query())->Equal('token', $token);
        $tokens = $this->_tokenRepository->Read($query);

        if (count($tokens) != 1) {
            return null;
        }

        if ($tokens[0]->expires < new DateTime()) {
            // delete expired token
            $this->_tokenRepository->Delete($tokens[0]);
            return null;
        }

        return $tokens[0];
    }

    public function GetTokensByUserId(Uuid $userId): array {
        $query = (new Query())->Equal('user_id', $userId);
        $tokens = $this->_tokenRepository->Read($query);

        $validTokens = [];
        foreach ($tokens as $token) {
            if ($token->expires >= new DateTime()) {
                $validTokens[] = $token;
            }
            else {
                // delete expired tokens
                $this->_tokenRepository->Delete($token);
            }
        }

        return $validTokens;
    }

    public function GetTokensByReference(string $reference): array
    {
        $query = (new Query())->Equal('reference', $reference);
        $tokens = $this->_tokenRepository->Read($query);

        $validTokens = [];
        foreach ($tokens as $token) {
            if ($token->expires >= new DateTime()) {
                $validTokens[] = $token;
            } else {
                // delete expired tokens
                $this->_tokenRepository->Delete($token);
            }
        }

        return $validTokens;
    }

    public function DeleteTokensByReference(string $reference): void
    {
        $tokens = $this->GetTokensByReference($reference);

        foreach ($tokens as $token) {
            $this->_tokenRepository->Delete($token);
        }
    }

    public function GetPublicUrl(string $httpBaseUrl): string
    {
        return $this->_configuration->GetPublicUrl($httpBaseUrl);
    }

    public function GetStatus(): TidalStatus
    {
        return TidalServer::GetStatus($this->_configuration);
    }

    public function IsRestartRequired(): bool
    {
        return TidalServer::IsRestartRequired($this->_configuration);
    }

    public function IsTidalRunning() : bool {
        return $this->GetStatus() === TidalStatus::Running;
    }

    public function StartTidalWorker(): void
    {
        if ($this->GetStatus() !== TidalStatus::Stopped) {
            throw new RuntimeException('Tidal service is already running or changing state.');
        }

        $entryPoint = $this->_app->WebDir . DIRECTORY_SEPARATOR . 'index.php';
        if (!is_file($entryPoint)) {
            throw new RuntimeException("Tidal worker entry point was not found: {$entryPoint}");
        }
        (new DetachedProcessLauncher())->Launch(
            [$this->GetPhpCliBinary(), '-f', $entryPoint, '~TidalStart'],
            $this->_app->MainAppDir,
        );

        $deadline = microtime(true) + 5;
        do {
            $status = $this->GetStatus();
            if ($status === TidalStatus::Starting || $status === TidalStatus::Running) {
                return;
            }
            if ($status === TidalStatus::Stopping) {
                throw new RuntimeException('Tidal worker is stopping and cannot be started yet.');
            }
            usleep(100_000);
        } while (microtime(true) < $deadline);

        throw new RuntimeException('Tidal worker did not report a started state. Check the Tidal log for details.');
    }

    private function GetPhpCliBinary(): string
    {
        if (PHP_SAPI === 'cli') {
            return PHP_BINARY;
        }

        $binaryName = PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php';
        $binaryPath = PHP_BINDIR . DIRECTORY_SEPARATOR . $binaryName;
        if (!is_file($binaryPath)) {
            throw new RuntimeException('Unable to locate the PHP CLI executable needed to start Tidal.');
        }

        return $binaryPath;
    }

    public function StartTidalService() : void {
        $this->_logger->Info(self::LOG_PACKAGE_NAME, "Request to start Tidal service...");
        if ($this->GetStatus() !== TidalStatus::Stopped) {
            $this->_logger->Warn(self::LOG_PACKAGE_NAME, "Tidal service is already running.");
            throw new \Exception("Tidal service is already running");
        }

        $this->_logger->Info(self::LOG_PACKAGE_NAME, "Starting Tidal service...");

        $this->server = new TidalServer($this->_app, $this->_logger, $this, $this->_configuration);

        // SIGINT = 2
        $this->_app->OnSignal(2, function() {
            $this->_logger->Info(self::LOG_PACKAGE_NAME, "SIGINT received. Stopping Tidal service...");
            TidalServer::Stop($this->_configuration);
        });

        // register all Tidal subscriptions
        $subscribers = $this->GetSubscribers();

        foreach ($subscribers as $subscriber) {
            $this->server->Subscribe($subscriber['event'], function(ITidalServer $server, TidalConnection|null $connection, array|null $data) use ($subscriber) {
                $controller_class = $subscriber['controller_class'];
                $controller_method = $subscriber['controller_method'];
                $request = new Request([], [], [], []);
                // get the instance of the controller from Hydro2's dependency injection container
                $controller = $this->_app->ResolveDependency($controller_class, [$request]);
                
                try {
                    $this->_logger->Debug(self::LOG_PACKAGE_NAME, "Invoking Tidal subscriber: {$controller_class}::{$controller_method}");
                    $controller->$controller_method($server, $connection, $data);
                } catch (\Throwable $e) {
                    $this->_logger->Error(self::LOG_PACKAGE_NAME, "Error invoking Tidal subscriber: {$controller_class}::{$controller_method}: " . $e->getMessage());
                }
            });
        }

        $this->server->Start();
    }

    public function StopTidalService() : void {
        $this->_logger->Info(self::LOG_PACKAGE_NAME, "Request to stop Tidal service...");
        if ($this->GetStatus() === TidalStatus::Stopped) {
            $this->_logger->Warn(self::LOG_PACKAGE_NAME, "Tidal service not running.");
            return;
        }

        $this->_logger->Warn(self::LOG_PACKAGE_NAME, "Stopping Tidal service...");
        
        TidalServer::Stop($this->_configuration);

        $this->_logger->Info(self::LOG_PACKAGE_NAME, "Tidal service stopped.");

        return;
    }

    private function GetSubscribers() : array {
        /** @var array<object> $subscribers */
        $subscribers = [];

        // Get list of controllers
        $controllers = [];
        $pkg_manifest = $this->_packageManifestService->GetPackageManifest();
        foreach ($pkg_manifest as $vendor_name => $vendor_pkg) {
            foreach ($vendor_pkg as $pkg_name => $pkg_info) {
                $this->_logger->Debug(self::LOG_PACKAGE_NAME, "Checking package {$vendor_name}/{$pkg_name} for controllers.");
                if (!isset($pkg_info['controllers'])) {
                    continue;
                }

                foreach ($pkg_info['controllers'] as $c) {
                    $controllers[] = $c;//::class;
                }
            }
        }

        foreach ($controllers as $c) {
            $class = new ReflectionClass($c);
            $this->_logger->Debug(self::LOG_PACKAGE_NAME, "Checking class {$class->getName()} for Tidal subscriptions.");

            if (count($class->getAttributes(TidalController::class)) == 0) {
                continue;
            }

            foreach ($class->getMethods() as $method) {
                $attributes = $method->getAttributes(TidalSubscription::class);

                if (count($attributes) == 0) {
                    continue;
                }

                foreach ($attributes as $attribute) {
                    $subscription = $attribute->newInstance();
                    $this->_logger->Info(self::LOG_PACKAGE_NAME, "Found Tidal subscription: {$subscription->event} in {$c}::{$method->getName()}");
                    $subscribers[] = [
                        'event' => $subscription->event,
                        'controller_class' => $c,
                        'controller_method' => $method->getName(),
                    ];
                }
            }
        }

        $this->_logger->Info(self::LOG_PACKAGE_NAME, "Found " . count($subscribers) . " Tidal subscriptions.");

        return $subscribers;
    }
}