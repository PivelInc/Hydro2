<?php

namespace Pivel\Hydro2\Services\Tidal;

use InvalidArgumentException;

class TidalConfiguration
{
    public readonly string $listenAddress;
    public readonly int $listenPort;
    public readonly string $internalHost;
    public readonly string $path;
    public readonly ?string $publicUrl;
    public readonly string $stateDirectory;

    public function __construct(
        ?string $listenAddress = null,
        ?int $listenPort = null,
        ?string $internalHost = null,
        ?string $path = null,
        ?string $publicUrl = null,
        ?string $stateDirectory = null,
    ) {
        $this->listenAddress = $listenAddress ?? $this->GetEnvironmentValue('HYDRO2_TIDAL_LISTEN_ADDRESS', '0.0.0.0');
        $portValue = getenv('HYDRO2_TIDAL_LISTEN_PORT');
        if ($listenPort !== null) {
            $this->listenPort = $listenPort;
        } elseif ($portValue === false || $portValue === '') {
            $this->listenPort = 8080;
        } else {
            $parsedPort = filter_var($portValue, FILTER_VALIDATE_INT);
            $this->listenPort = $parsedPort === false ? 0 : $parsedPort;
        }
        $this->internalHost = $internalHost ?? $this->GetEnvironmentValue('HYDRO2_TIDAL_INTERNAL_HOST', '127.0.0.1');
        $this->path = $path ?? $this->GetEnvironmentValue('HYDRO2_TIDAL_PATH', '/ws');
        $this->publicUrl = $publicUrl ?? (($url = getenv('HYDRO2_TIDAL_PUBLIC_URL')) === false || $url === '' ? null : $url);
        $this->stateDirectory = $stateDirectory ?? $this->GetEnvironmentValue(
            'HYDRO2_TIDAL_STATE_DIRECTORY',
            sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hydro2-tidal',
        );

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
        if ($this->stateDirectory === '') {
            throw new InvalidArgumentException('Tidal state directory must not be empty.');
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

    private function GetInstanceKey(): string
    {
        return hash('sha256', $this->listenAddress . ':' . $this->listenPort);
    }

    private function GetEnvironmentValue(string $key, string $default): string
    {
        $value = getenv($key);
        return $value === false || $value === '' ? $default : $value;
    }
}
