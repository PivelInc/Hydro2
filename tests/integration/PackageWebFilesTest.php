<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\PackageManifestService;

#[CoversNothing]
class PackageWebFilesTest extends TestCase
{
    private const CORE_PUBLIC_FILES = ['.htaccess', 'index.php', 'robots.txt'];

    public function testPackageWebFilesUseValidPublicPathsAndResolveWithinWebRoot(): void
    {
        $projectRoot = dirname(__DIR__, 2);
        $webRoot = realpath($projectRoot . DIRECTORY_SEPARATOR . 'web');
        $this->assertNotFalse($webRoot, 'The repository web root must exist.');
        $webRootPrefix = strtolower(rtrim($webRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR);

        $app = Hydro2::CreateHydro2App();
        $packages = (new PackageManifestService($app))->GetPackageManifest();

        foreach ($packages as $vendorPackages) {
            foreach ($vendorPackages as $package) {
                foreach ($package['web_files'] ?? [] as $webFile) {
                    $packageId = $package['vendor'] . '/' . $package['name'];
                    $message = "{$packageId} web_files entry";

                    $this->assertIsString($webFile, $message . ' must be a string.');
                    $this->assertNotSame('', $webFile, $message . ' must not be empty.');
                    $this->assertSame(
                        $webFile,
                        str_replace('\\', '/', $webFile),
                        $message . ' must use forward slashes.',
                    );
                    $this->assertDoesNotMatchRegularExpression(
                        '~(^/|//|(?:^|/)\.{1,2}(?:/|$)|[\x00-\x20\x7f?#])~',
                        $webFile,
                        $message . ' must be a normalized relative path.',
                    );

                    $isAssetPath = str_starts_with($webFile, 'assets/')
                        || str_starts_with($webFile, 'h2_modules/');
                    $isCorePublicFile = $package['name'] === 'Hydro2'
                        && in_array($webFile, self::CORE_PUBLIC_FILES, true);
                    $this->assertTrue(
                        $isAssetPath || $isCorePublicFile,
                        $message . ' must target a public asset directory or a Core entry file.',
                    );

                    $sourcePath = $webRoot . DIRECTORY_SEPARATOR
                        . str_replace('/', DIRECTORY_SEPARATOR, $webFile);
                    $resolvedPath = realpath($sourcePath);
                    $this->assertNotFalse($resolvedPath, $message . " source file '{$webFile}' must exist.");
                    $this->assertTrue(
                        str_starts_with(strtolower($resolvedPath), $webRootPrefix),
                        $message . ' must resolve inside the web root.',
                    );
                    $this->assertFileExists($resolvedPath, $message . " source file '{$webFile}' must exist.");
                }
            }
        }
    }
}
