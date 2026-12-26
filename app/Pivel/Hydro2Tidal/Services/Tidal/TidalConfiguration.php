<?php

namespace Pivel\Hydro2Tidal\Services\Tidal;

use InvalidArgumentException;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\IConfigurationService;

class TidalConfiguration
{
    public readonly string $listenAddress;
    public readonly int $listenPort;
    public readonly string $internalHost;
    public readonly string $path;
    public readonly ?string $publicUrl;
    public readonly string $stateDirectory;

    public function __construct(
        private ?Hydro2 $app = null,
        private ?IConfigurationService $configurationService = null,
        ?string $listenAddress = null,
        ?int $listenPort = null,
        ?string $internalHost = null,
        ?string $path = null,
        ?string $publicUrl = null,
        ?string $stateDirectory = null,
    ) {
        $this->listenAddress = $listenAddress
            ?? $this->GetStoredValue('tidal.listen_address', '0.0.0.0');

        if ($listenPort !== null) {
            $this->listenPort = $listenPort;
        } else {
            $portValue = $this->GetStoredValue('tidal.listen_port', '8080');
            $parsedPort = filter_var($portValue, FILTER_VALIDATE_INT);
            if ($parsedPort === false) {
                throw new InvalidArgumentException('Tidal listen port must be an integer.');
            }
            $this->listenPort = $parsedPort;
        }

        $this->internalHost = $internalHost
            ?? $this->GetStoredValue('tidal.internal_host', '127.0.0.1');
        $this->path = $path ?? $this->GetStoredValue('tidal.path', '/ws');
        $storedPublicUrl = $this->GetStoredValue('tidal.public_url', '');
        $resolvedPublicUrl = $publicUrl ?? $storedPublicUrl;
        $this->publicUrl = $resolvedPublicUrl === '' ? null : $resolvedPublicUrl;

        $defaultStateDirectory = ($this->app?->MainAppDir ?? sys_get_temp_dir())
            . DIRECTORY_SEPARATOR . '.state' . DIRECTORY_SEPARATOR . 'tidal';
        $this->stateDirectory = $stateDirectory
            ?? $this->GetStoredValue('tidal.state_directory', $defaultStateDirectory);

        if (filter_var($this->listenAddress, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
            || filter_var($this->internalHost, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false
        ) {
            throw new InvalidArgumentException('Tidal listen address and internal host must be IPv4 addresses.');
        }
        if ($this->listenPort < 1 || $this->listenPort > 65535) {
            throw new InvalidArgumentException('Tidal listen port must be between 1 and 65535.');
        }
        if (!str_starts_with($this->path, '/')
            || str_starts_with($this->path, '//')
            || strpbrk($this->path, "?#") !== false
            || preg_match('/[\x00-\x20\x7f]/', $this->path)
        ) {
            throw new InvalidArgumentException('Tidal path must be an absolute path without a query or fragment.');
        }
        if ($this->stateDirectory === '' || str_contains($this->stateDirectory, "\0")) {
            throw new InvalidArgumentException('Tidal state directory must be a valid path.');
        }
        if ($this->publicUrl !== null) {
            $parts = parse_url($this->publicUrl);
            if ($parts === false
                || !\in_array($parts['scheme'] ?? '', ['ws', 'wss'], true)
                || !isset($parts['host'])
                || isset($parts['user'])
                || isset($parts['pass'])
                || isset($parts['query'])
                || isset($parts['fragment'])
                || isset($parts['port']) && ($parts['port'] < 1 || $parts['port'] > 65535)
                || preg_match('/[\x00-\x20\x7f]/', $this->publicUrl)
            ) {
                throw new InvalidArgumentException('Tidal public URL must be a ws:// or wss:// URL without credentials, query, or fragment.');
            }
        }
    }

    public function GetPublicUrl(string $httpBaseUrl): string
    {
        if ($this->publicUrl !== null) {
            return $this->publicUrl;
        }

        $parts = parse_url($httpBaseUrl);
        if ($parts === false || !\in_array($parts['scheme'] ?? '', ['http', 'https'], true) || !isset($parts['host'])) {
            throw new InvalidArgumentException('A valid HTTP base URL is required to derive the Tidal public URL.');
        }

        $scheme = $parts['scheme'] === 'https' ? 'wss' : 'ws';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        return "{$scheme}://{$parts['host']}{$port}{$this->path}";
    }

    public function GetStateFilePath(): string
    {
        return $this->stateDirectory . DIRECTORY_SEPARATOR . $this->GetInstanceKey() . '.json';
    }

    public function GetStopFilePath(): string
    {
        return $this->stateDirectory . DIRECTORY_SEPARATOR . $this->GetInstanceKey() . '.stop';
    }

    public function GetConfigurationFingerprint(): string
    {
        $defaultCoreLogPath = ($this->app?->MainAppDir ?? sys_get_temp_dir())
            . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'hydro2.log';
        $defaultTidalLogPath = ($this->app?->MainAppDir ?? sys_get_temp_dir())
            . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'tidal.log';
        $configuration = [
            'listen_address' => $this->listenAddress,
            'listen_port' => $this->listenPort,
            'internal_host' => $this->internalHost,
            'path' => $this->path,
            'public_url' => $this->publicUrl,
            'state_directory' => $this->stateDirectory,
            'core_log_path' => $this->GetStoredValue('logging.core.path', $defaultCoreLogPath),
            'core_log_level' => $this->GetStoredValue('logging.core.level', 'DEBUG'),
            'tidal_log_path' => $this->GetStoredValue('logging.tidal.path', $defaultTidalLogPath),
            'tidal_log_level' => $this->GetStoredValue('logging.tidal.level', 'DEBUG'),
        ];

        return hash('sha256', json_encode($configuration, JSON_THROW_ON_ERROR));
    }

    private function GetInstanceKey(): string
    {
        $directory = rtrim($this->stateDirectory, '/\\');
        if (DIRECTORY_SEPARATOR === '\\') {
            $directory = strtolower($directory);
        }

        return hash('sha256', $directory);
    }

    private function GetStoredValue(string $key, string $default): string
    {
        return $this->configurationService?->Get($key, $default) ?? $default;
    }
}
