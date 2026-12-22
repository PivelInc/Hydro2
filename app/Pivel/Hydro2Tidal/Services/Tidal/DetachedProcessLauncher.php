<?php

namespace Pivel\Hydro2Tidal\Services\Tidal;

use RuntimeException;

class DetachedProcessLauncher
{
    /**
     * @param non-empty-list<string> $command
     */
    public function Launch(array $command, string $workingDirectory): void
    {
        if ($command === [] || !array_is_list($command) || $command[0] === '' || !is_dir($workingDirectory)) {
            throw new RuntimeException('A command and valid working directory are required to launch a process.');
        }
        foreach ($command as $argument) {
            if (!is_string($argument) || str_contains($argument, "\0")) {
                throw new RuntimeException('Process command arguments must be valid strings.');
            }
        }
        if (!function_exists('proc_open')) {
            throw new RuntimeException('The proc_open function is required to launch the Tidal worker.');
        }

        $process = PHP_OS_FAMILY === 'Windows'
            ? $this->LaunchWindows($command, $workingDirectory)
            : $this->LaunchPosix($command, $workingDirectory);

        if (!is_resource($process)) {
            throw new RuntimeException('Unable to create the Tidal worker process.');
        }

        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            throw new RuntimeException('The Tidal worker process launcher returned an error.');
        }
    }

    /**
     * @param non-empty-list<string> $command
     * @return resource|false
     */
    private function LaunchWindows(array $command, string $workingDirectory)
    {
        $systemRoot = getenv('SystemRoot');
        $powerShell = ($systemRoot === false ? 'C:\\Windows' : $systemRoot)
            . '\\System32\\WindowsPowerShell\\v1.0\\powershell.exe';
        if (!is_file($powerShell)) {
            throw new RuntimeException('Windows PowerShell is required to launch the Tidal worker.');
        }

        $argumentLine = implode(' ', array_map(
            self::QuoteWindowsArgument(...),
            array_slice($command, 1),
        ));
        $script = '$ErrorActionPreference = \'Stop\'; try { Start-Process -FilePath '
            . self::QuotePowerShellLiteral($command[0])
            . ' -ArgumentList '
            . self::QuotePowerShellLiteral($argumentLine)
            . ' -WorkingDirectory '
            . self::QuotePowerShellLiteral($workingDirectory)
            . ' -WindowStyle Hidden; exit 0 } catch { exit 1 }';

        return @proc_open(
            [$powerShell, '-NoProfile', '-NonInteractive', '-Command', $script],
            self::NullDescriptors(),
            $pipes,
            $workingDirectory,
            null,
            ['bypass_shell' => true],
        );
    }

    /**
     * @param non-empty-list<string> $command
     * @return resource|false
     */
    private function LaunchPosix(array $command, string $workingDirectory)
    {
        return @proc_open(
            array_merge(
                [
                    '/bin/sh',
                    '-c',
                    'nohup "$@" </dev/null >/dev/null 2>&1 &',
                    'hydro2-worker',
                ],
                $command,
            ),
            self::NullDescriptors(),
            $pipes,
            $workingDirectory,
            null,
            ['bypass_shell' => true],
        );
    }

    /**
     * @return array{0: array{0: string, 1: string, 2: string}, 1: array{0: string, 1: string, 2: string}, 2: array{0: string, 1: string, 2: string}}
     */
    private static function NullDescriptors(): array
    {
        $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        return [
            0 => ['file', $nullDevice, 'r'],
            1 => ['file', $nullDevice, 'a'],
            2 => ['file', $nullDevice, 'a'],
        ];
    }

    private static function QuotePowerShellLiteral(string $value): string
    {
        return "'" . str_replace("'", "''", $value) . "'";
    }

    private static function QuoteWindowsArgument(string $argument): string
    {
        $quoted = '"';
        $backslashes = 0;
        $length = strlen($argument);
        for ($index = 0; $index < $length; $index++) {
            $character = $argument[$index];
            if ($character === '\\') {
                $backslashes++;
                continue;
            }

            if ($character === '"') {
                $quoted .= str_repeat('\\', $backslashes * 2 + 1) . '"';
            } else {
                $quoted .= str_repeat('\\', $backslashes) . $character;
            }
            $backslashes = 0;
        }

        return $quoted . str_repeat('\\', $backslashes * 2) . '"';
    }
}
