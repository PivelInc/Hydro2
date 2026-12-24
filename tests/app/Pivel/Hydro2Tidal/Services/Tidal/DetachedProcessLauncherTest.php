<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2Tidal\Services\Tidal\DetachedProcessLauncher;
use RuntimeException;

#[CoversClass(DetachedProcessLauncher::class)]
class DetachedProcessLauncherTest extends TestCase
{
    private string $temporaryDirectory;
    private string $markerFile;

    protected function setUp(): void
    {
        $this->temporaryDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'hydro2 worker-'
            . bin2hex(random_bytes(8));
        if (!mkdir($this->temporaryDirectory)) {
            $this->fail('Unable to create the worker test directory.');
        }

        $this->markerFile = $this->temporaryDirectory . DIRECTORY_SEPARATOR . 'worker-started';
    }

    protected function tearDown(): void
    {
        if (is_file($this->markerFile)) {
            unlink($this->markerFile);
        }
        if (is_dir($this->temporaryDirectory)) {
            rmdir($this->temporaryDirectory);
        }
    }

    public function testWorkerContinuesAfterLauncherProcessExits(): void
    {
        $autoloadPath = dirname(__DIR__, 6) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
        $parentCode = 'require ' . var_export($autoloadPath, true)
            . '; (new \\Pivel\\Hydro2Tidal\\Services\\Tidal\\DetachedProcessLauncher())->Launch('
            . '[PHP_BINARY, "-r", $argv[1], $argv[2]], $argv[3]);';
        $workerCode = 'usleep(300000); file_put_contents($argv[1], chr(65));';
        $nullDevice = PHP_OS_FAMILY === 'Windows' ? 'NUL' : '/dev/null';
        $pipes = [];
        $parent = @proc_open(
            [PHP_BINARY, '-r', $parentCode, $workerCode, $this->markerFile, $this->temporaryDirectory],
            [
                0 => ['file', $nullDevice, 'r'],
                1 => ['file', $nullDevice, 'a'],
                2 => ['file', $nullDevice, 'a'],
            ],
            $pipes,
            dirname(__DIR__, 6),
            null,
            ['bypass_shell' => true],
        );
        if (!is_resource($parent)) {
            throw new RuntimeException('Unable to create the worker test launcher process.');
        }

        $this->assertSame(0, proc_close($parent), 'The launcher subprocess should exit successfully.');

        $deadline = microtime(true) + 5;
        while (!is_file($this->markerFile) && microtime(true) < $deadline) {
            usleep(100_000);
        }

        $this->assertFileExists($this->markerFile, 'The detached worker should finish after its launcher exits.');
    }
}
