<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2Tidal\Services\Tidal\PhpCliBinaryLocator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

#[CoversClass(PhpCliBinaryLocator::class)]
class PhpCliBinaryLocatorTest extends TestCase
{
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        $this->temporaryDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'hydro2-php-cli-'
            . bin2hex(random_bytes(8));
        if (!mkdir($this->temporaryDirectory)) {
            $this->fail('Unable to create the PHP CLI locator test directory.');
        }
    }

    protected function tearDown(): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->temporaryDirectory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }
        rmdir($this->temporaryDirectory);
    }

    public function testPrefersCliBinaryBesideCurrentCgiBinary(): void
    {
        $currentBinaryDirectory = $this->temporaryDirectory . DIRECTORY_SEPARATOR . 'php';
        mkdir($currentBinaryDirectory);
        $currentBinary = $currentBinaryDirectory . DIRECTORY_SEPARATOR
            . (PHP_OS_FAMILY === 'Windows' ? 'php-cgi.exe' : 'php-cgi');
        $cliBinary = $currentBinaryDirectory . DIRECTORY_SEPARATOR
            . (PHP_OS_FAMILY === 'Windows' ? 'php.exe' : 'php');
        file_put_contents($currentBinary, '');
        file_put_contents($cliBinary, '');
        if (PHP_OS_FAMILY !== 'Windows') {
            chmod($cliBinary, 0700);
        }

        $locatedBinary = PhpCliBinaryLocator::Locate(
            $currentBinary,
            $this->temporaryDirectory . DIRECTORY_SEPARATOR . 'other',
            '',
        );

        $this->assertSame($cliBinary, $locatedBinary);
    }
}
