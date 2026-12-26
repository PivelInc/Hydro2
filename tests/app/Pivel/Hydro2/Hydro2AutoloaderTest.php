<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

#[CoversClass(Hydro2::class)]
class Hydro2AutoloaderTest extends TestCase
{
    public function testAutoloaderLoadsApplicationPackagesOutsideTheFrameworkDirectory(): void
    {
        $applicationDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'hydro2-autoloader-'
            . bin2hex(random_bytes(8));
        $packageDirectory = $applicationDirectory
            . DIRECTORY_SEPARATOR
            . 'Example'
            . DIRECTORY_SEPARATOR
            . 'Greeting';
        mkdir($packageDirectory, 0777, true);

        $classFile = $packageDirectory . DIRECTORY_SEPARATOR . 'Greeter.php';
        file_put_contents(
            $classFile,
            "<?php\nnamespace Example\\Greeting;\nclass Greeter {}\n",
        );

        try {
            $app = new Hydro2($applicationDirectory, $applicationDirectory);
            $app->RegisterAutoloader();

            $this->assertTrue(class_exists('Example\\Greeting\\Greeter'));
        } finally {
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($applicationDirectory, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST,
            );
            foreach ($files as $file) {
                if ($file->isDir()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }
            rmdir($applicationDirectory);
        }
    }
}
