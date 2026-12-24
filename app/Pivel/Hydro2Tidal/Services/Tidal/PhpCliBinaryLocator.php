<?php

namespace Pivel\Hydro2Tidal\Services\Tidal;

use RuntimeException;

class PhpCliBinaryLocator
{
    public static function Locate(string $currentBinary, string $binaryDirectory, ?string $searchPath = null): string
    {
        $binaryName = PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php';
        $directories = [
            dirname($currentBinary),
            $binaryDirectory,
            ...explode(PATH_SEPARATOR, $searchPath ?? (getenv('PATH') ?: '')),
        ];
        $candidates = [];

        foreach (array_unique($directories) as $directory) {
            $directory = trim($directory, " \t\n\r\0\x0B\"'");
            if ($directory === '') {
                continue;
            }

            $candidate = rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . $binaryName;
            $candidates[] = $candidate;
            if (is_file($candidate) && (PHP_OS_FAMILY === 'Windows' || is_executable($candidate))) {
                return $candidate;
            }
        }

        throw new RuntimeException(
            'Unable to locate the PHP CLI executable needed to start Tidal. Searched: '
            . implode('; ', $candidates),
        );
    }
}
