<?php

namespace Pivel\Hydro2\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use Pivel\Hydro2\Hydro2;
use RuntimeException;

class LoggerService implements ILoggerService
{
    private const array LEVELS = [
        'DEBUG' => 0,
        'INFO' => 1,
        'WARN' => 2,
        'ERROR' => 3,
    ];

    /**
     * @var array{
     *     core: array{path: string, minimum_level: int},
     *     tidal: array{path: string, minimum_level: int}
     * }
     */
    private array $channels;

    public function __construct(private Hydro2 $app)
    {
        $corePath = $this->app->MainAppDir . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'hydro2.log';
        $tidalPath = $this->app->MainAppDir . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'tidal.log';
        $this->channels = [
            'core' => ['path' => $corePath, 'minimum_level' => self::LEVELS['DEBUG']],
            'tidal' => ['path' => $tidalPath, 'minimum_level' => self::LEVELS['DEBUG']],
        ];
        self::EnsureLogFile($corePath);
    }

    public function Configure(IConfigurationService $configurationService): void
    {
        $defaults = [
            'core' => $this->app->MainAppDir . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'hydro2.log',
            'tidal' => $this->app->MainAppDir . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'tidal.log',
        ];
        $paths = [];
        $levels = [];

        foreach (['core', 'tidal'] as $channel) {
            $paths[$channel] = $configurationService->Get(
                "logging.{$channel}.path",
                $defaults[$channel],
            ) ?? $defaults[$channel];
            $levels[$channel] = $configurationService->Get("logging.{$channel}.level", 'DEBUG') ?? 'DEBUG';
        }

        self::ValidateLogOptions(
            $paths['core'],
            $levels['core'],
            $paths['tidal'],
            $levels['tidal'],
            $this->app->MainAppDir,
        );

        $channels = [];
        foreach (['core', 'tidal'] as $channel) {
            $level = strtoupper(trim($levels[$channel]));
            $channels[$channel] = [
                'path' => self::ResolveLogPath($paths[$channel], $this->app->MainAppDir),
                'minimum_level' => self::LEVELS[$level],
            ];
            self::EnsureLogFile($channels[$channel]['path']);
        }
        $this->channels = $channels;
    }

    public static function PrepareLogFiles(
        string $corePath,
        string $coreLevel,
        string $tidalPath,
        string $tidalLevel,
        string $appDirectory,
    ): void {
        self::ValidateLogOptions($corePath, $coreLevel, $tidalPath, $tidalLevel, $appDirectory);
        self::EnsureLogFile(self::ResolveLogPath($corePath, $appDirectory));
        self::EnsureLogFile(self::ResolveLogPath($tidalPath, $appDirectory));
    }

    public static function ValidateLogOptions(
        string $corePath,
        string $coreLevel,
        string $tidalPath,
        string $tidalLevel,
        string $appDirectory,
    ): void {
        $paths = ['core' => $corePath, 'tidal' => $tidalPath];
        foreach ($paths as $channel => $path) {
            if (trim($path) === '' || str_contains($path, "\0")) {
                throw new InvalidArgumentException("The {$channel} log path is invalid.");
            }
        }

        foreach (['core' => $coreLevel, 'tidal' => $tidalLevel] as $channel => $levelSetting) {
            $level = strtoupper(trim($levelSetting));
            if (!array_key_exists($level, self::LEVELS)) {
                throw new InvalidArgumentException("Invalid {$channel} log level '{$levelSetting}'.");
            }
        }

        $pathComparison = static function (string $path) use ($appDirectory): string {
            $path = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, self::ResolveLogPath($path, $appDirectory));
            return DIRECTORY_SEPARATOR === '\\' ? strtolower($path) : $path;
        };
        if ($pathComparison($corePath) === $pathComparison($tidalPath)) {
            throw new InvalidArgumentException('Core and Tidal log files must be different.');
        }
    }

    private static function ResolveLogPath(string $path, string $appDirectory): string
    {
        $path = trim($path);
        $isAbsolute = str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;

        return $isAbsolute
            ? $path
            : $appDirectory . DIRECTORY_SEPARATOR . $path;
    }

    private static function EnsureLogFile(string $path): void
    {
        $directory = dirname($path);
        if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
            throw new RuntimeException("Unable to create log directory '{$directory}'.");
        }

        if (file_exists($path) && !is_file($path)) {
            throw new RuntimeException("Log destination '{$path}' is not a file.");
        }
        if (!file_exists($path) && file_put_contents($path, self::LogHeader(), LOCK_EX) === false) {
            throw new RuntimeException("Unable to create log file '{$path}'.");
        }
        if (!is_writable($path)) {
            throw new RuntimeException("Log file '{$path}' is not writable.");
        }
    }

    private static function LogHeader(): string
    {
        return "#Version: 1.0\n"
            . "#Software: Hydro2\n"
            . "#Fields: date time type package message\n";
    }

    private function AppendLine(string $path, array $fields): void
    {
        $line = implode("\t", $fields) . "\n";
        if (file_put_contents($path, $line, FILE_APPEND | LOCK_EX) === false) {
            throw new RuntimeException("Unable to append to log file '{$path}'.");
        }
    }

    private function Log(string $type, string $package, string $message): void
    {
        $channel = $this->IsTidalPackage($package) ? 'tidal' : 'core';
        if (self::LEVELS[$type] < $this->channels[$channel]['minimum_level']) {
            return;
        }

        $now = new DateTimeImmutable(timezone: new DateTimeZone('UTC'));
        $line = [
            $now->format('Y-m-d'),
            $now->format('H:i:s.v'),
            $type,
            $package,
            $message,
        ];
        $path = $this->channels[$channel]['path'];
        $this->AppendLine($path, $line);

        $fileSize = filesize($path);
        if ($fileSize === false) {
            throw new RuntimeException("Unable to read log file size for '{$path}'.");
        }
        if ($fileSize >= 10 * 1024 * 1024) {
            $pathInfo = pathinfo($path);
            $extension = isset($pathInfo['extension']) ? '.' . $pathInfo['extension'] : '';
            $rotatedPath = $pathInfo['dirname'] . DIRECTORY_SEPARATOR
                . $pathInfo['filename'] . '_' . $now->format('Ymd_His_u') . $extension;
            if (!rename($path, $rotatedPath)) {
                throw new RuntimeException("Unable to rotate log file '{$path}'.");
            }
            self::EnsureLogFile($path);
        }

        if ($channel === 'tidal' && PHP_SAPI === 'cli') {
            echo $now->format('Y-m-d H:i:s.v') . " {$type} {$package}: {$message}\n";
        }
    }

    private function IsTidalPackage(string $package): bool
    {
        $package = strtolower(str_replace('\\', '/', $package));

        return in_array($package, ['hydro2/tidal', 'tidalserver'], true);
    }

    public function Info(string $package, string $message): void
    {
        $this->Log('INFO', $package, $message);
    }

    public function Warn(string $package, string $message): void
    {
        $this->Log('WARN', $package, $message);
    }

    public function Error(string $package, string $message): void
    {
        $this->Log('ERROR', $package, $message);
    }

    public function Debug(string $package, string $message): void
    {
        $this->Log('DEBUG', $package, $message);
    }
}
