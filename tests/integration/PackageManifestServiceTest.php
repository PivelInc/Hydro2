<?php

namespace Tests;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2Identity\Models\Permissions;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

#[CoversClass(PackageManifestService::class)]
class PackageManifestServiceTest extends TestCase
{
    private string $appDir;

    protected function setUp(): void
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'hydro2-manifest-');
        if ($temporaryFile === false || !unlink($temporaryFile) || !mkdir($temporaryFile)) {
            $this->fail('Unable to create a temporary package directory.');
        }

        $this->appDir = $temporaryFile;
    }

    protected function tearDown(): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->appDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($this->appDir);
    }

    public function testLoadsSemanticVersionsAndMarksDirectDependencies(): void
    {
        $this->writeManifest('Pivel', 'Core', $this->manifest('Pivel', 'Core', '1.2.0'));
        $this->writeManifest('Pivel', 'Addon', $this->manifest(
            'Pivel',
            'Addon',
            '2.0.0',
            [['vendor' => 'Pivel', 'name' => 'Core', 'min_version' => '1.1.0']],
        ));

        $packages = $this->createService()->GetPackageManifest();

        $this->assertSame('1.2.0', $packages['Pivel']['Core']['version']);
        $this->assertTrue($packages['Pivel']['Core']['has_dependent']);
        $this->assertFalse($packages['Pivel']['Addon']['has_dependent']);
    }

    public function testExcludesPackagesWithMissingDependenciesAndReportsTheError(): void
    {
        $this->writeManifest('Pivel', 'Safe', $this->manifest('Pivel', 'Safe', '1.0.0'));
        $this->writeManifest('Pivel', 'Addon', $this->manifest(
            'Pivel',
            'Addon',
            '1.0.0',
            [['vendor' => 'Pivel', 'name' => 'Missing', 'min_version' => '1.0.0']],
        ));

        $service = $this->createService();
        $packages = $service->GetPackageManifest();
        $diagnostics = $service->GetPackageDiagnostics();

        $this->assertArrayNotHasKey('Addon', $packages['Pivel']);
        $this->assertArrayHasKey('Safe', $packages['Pivel']);
        $this->assertSame('Addon', $diagnostics[0]['name']);
        $this->assertStringContainsString('Requires missing package Pivel/Missing', $diagnostics[0]['errors'][0]);
    }

    public function testExcludesPackagesWithOutdatedDependenciesAndTheirDependents(): void
    {
        $this->writeManifest('Pivel', 'Core', $this->manifest('Pivel', 'Core', '1.2.0'));
        $this->writeManifest('Pivel', 'Addon', $this->manifest(
            'Pivel',
            'Addon',
            '1.0.0',
            [['vendor' => 'Pivel', 'name' => 'Core', 'min_version' => '1.3.0']],
        ));
        $this->writeManifest('Pivel', 'Dependent', $this->manifest(
            'Pivel',
            'Dependent',
            '1.0.0',
            [['vendor' => 'Pivel', 'name' => 'Addon', 'min_version' => '1.0.0']],
        ));

        $service = $this->createService();
        $packages = $service->GetPackageManifest();
        $diagnostics = $service->GetPackageDiagnostics();

        $this->assertArrayHasKey('Core', $packages['Pivel']);
        $this->assertArrayNotHasKey('Addon', $packages['Pivel']);
        $this->assertArrayNotHasKey('Dependent', $packages['Pivel']);
        $this->assertCount(2, $diagnostics);
        $this->assertStringContainsString('1.3.0 or newer', $diagnostics[0]['errors'][0]);
        $this->assertStringContainsString('Depends on unavailable package Pivel/Addon', $diagnostics[1]['errors'][0]);
    }

    public function testExcludesPackagesWithCircularDependenciesAndReportsTheCycle(): void
    {
        $this->writeManifest('Pivel', 'First', $this->manifest(
            'Pivel',
            'First',
            '1.0.0',
            [['vendor' => 'Pivel', 'name' => 'Second', 'min_version' => '1.0.0']],
        ));
        $this->writeManifest('Pivel', 'Second', $this->manifest(
            'Pivel',
            'Second',
            '1.0.0',
            [['vendor' => 'Pivel', 'name' => 'First', 'min_version' => '1.0.0']],
        ));

        $service = $this->createService();
        $packages = $service->GetPackageManifest();
        $diagnostics = $service->GetPackageDiagnostics();

        $this->assertSame([], $packages);
        $this->assertCount(2, $diagnostics);
        $this->assertStringContainsString('Circular dependency detected', $diagnostics[0]['errors'][0]);
    }

    public function testSkipsMalformedPackageManifestAndReportsItsLocation(): void
    {
        $packageDir = $this->appDir . DIRECTORY_SEPARATOR . 'Pivel' . DIRECTORY_SEPARATOR . 'Broken';
        mkdir($packageDir, 0777, true);
        file_put_contents($packageDir . DIRECTORY_SEPARATOR . 'manifest.json', '{invalid');

        $service = $this->createService();

        $this->assertSame([], $service->GetPackageManifest());
        $diagnostics = $service->GetPackageDiagnostics();
        $this->assertSame('Pivel', $diagnostics[0]['vendor']);
        $this->assertSame('Broken', $diagnostics[0]['name']);
        $this->assertStringContainsString('Invalid JSON', $diagnostics[0]['errors'][0]);
    }

    public function testReadsLegacyFourPartVersions(): void
    {
        $manifest = $this->manifest('Pivel', 'Legacy', '1.0.0');
        unset($manifest['manifest_schema_version']);
        $manifest['version'] = [1, 0, 0, 4];
        $this->writeManifest('Pivel', 'Legacy', $manifest);

        $packages = $this->createService()->GetPackageManifest();

        $this->assertSame('1.0.0.4', $packages['Pivel']['Legacy']['version']);
    }

    public function testMySqlProviderIsRegisteredOnlyByItsOptionalPackage(): void
    {
        $app = Hydro2::CreateHydro2App();
        $packages = (new PackageManifestService($app))->GetPackageManifest();
        $this->assertSame('2.5.0', $packages['Pivel']['Hydro2']['version']);
        $optionalProvider = 'Pivel\\Hydro2MySql\\Services\\Entity\\MySqlPersistenceProvider';

        $this->assertContains($optionalProvider, $packages['Pivel']['Hydro2MySql']['persistence_providers']);
        $this->assertNotContains($optionalProvider, $packages['Pivel']['Hydro2']['persistence_providers']);
        $this->assertTrue(class_exists($optionalProvider));
        $this->assertFalse(class_exists('Pivel\\Hydro2\\Services\\Entity\\MySqlPersistenceProvider'));
    }

    public function testPermissionEnumsAndRequirementsUseOwningPackageKeys(): void
    {
        $app = Hydro2::CreateHydro2App();
        $packages = (new PackageManifestService($app))->GetPackageManifest();
        $declaredPermissionIds = [];
        $requiredPermissionIds = [];

        foreach ($packages as $vendorPackages) {
            foreach ($vendorPackages as $package) {
                $packagePrefix = strtolower($package['vendor'] . '/' . $package['name'] . '/');
                foreach ($package['permissions'] ?? [] as $permission) {
                    $declaredPermissionIds[] = $packagePrefix . strtolower($permission['key']);
                    $requirements = $permission['requires'] ?? [];
                    foreach (\is_array($requirements) ? $requirements : [$requirements] as $requiredPermission) {
                        $requiredPermissionIds[] = strtolower($requiredPermission);
                    }
                }

                foreach ($package['admin_panel_nodes'] ?? [] as $node) {
                    $requirements = $node['requires'] ?? [];
                    foreach (\is_array($requirements) ? $requirements : [$requirements] as $requiredPermission) {
                        $requiredPermissionIds[] = strtolower($requiredPermission);
                    }
                }
            }
        }

        foreach (Permissions::cases() as $permission) {
            $this->assertContains($permission->value, $declaredPermissionIds);
        }
        foreach ($requiredPermissionIds as $requiredPermissionId) {
            $this->assertContains($requiredPermissionId, $declaredPermissionIds);
        }
    }

    public function testExtractedFeaturePackagesDeclareAcyclicDependenciesAndOwnAssets(): void
    {
        $app = Hydro2::CreateHydro2App();
        $packages = (new PackageManifestService($app))->GetPackageManifest();
        $dependencies = [];
        foreach (['Hydro2UI', 'Hydro2Email', 'Hydro2Identity', 'Hydro2Tidal', 'Hydro2Admin'] as $name) {
            $dependencies[$name] = array_column($packages['Pivel'][$name]['dependencies'], 'name');
        }

        $this->assertSame(['Hydro2'], $dependencies['Hydro2UI']);
        $this->assertSame(['Hydro2'], $dependencies['Hydro2Email']);
        $this->assertSame(['Hydro2', 'Hydro2Email', 'Hydro2UI'], $dependencies['Hydro2Identity']);
        $this->assertSame(['Hydro2', 'Hydro2Identity'], $dependencies['Hydro2Tidal']);
        $this->assertSame(['Hydro2', 'Hydro2Identity', 'Hydro2Email', 'Hydro2UI'], $dependencies['Hydro2Admin']);
        $this->assertSame(
            ['Pivel\\Hydro2\\Controllers\\FallbackController'],
            $packages['Pivel']['Hydro2']['controllers'],
        );

        $webDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'web';
        foreach ($packages['Pivel'] as $package) {
            foreach ($package['web_files'] ?? [] as $webFile) {
                $this->assertFileExists($webDirectory . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $webFile));
            }
        }
    }

    private function manifest(string $vendor, string $name, string $version, array $dependencies = []): array
    {
        return [
            'manifest_schema_version' => 1,
            'vendor' => $vendor,
            'name' => $name,
            'description' => "{$name} package",
            'version' => $version,
            'dependencies' => $dependencies,
        ];
    }

    private function writeManifest(string $vendor, string $name, array $manifest): void
    {
        $packageDir = $this->appDir . DIRECTORY_SEPARATOR . $vendor . DIRECTORY_SEPARATOR . $name;
        if (!is_dir($packageDir) && !mkdir($packageDir, 0777, true) && !is_dir($packageDir)) {
            $this->fail("Unable to create package fixture {$vendor}/{$name}.");
        }

        file_put_contents(
            $packageDir . DIRECTORY_SEPARATOR . 'manifest.json',
            json_encode($manifest, JSON_THROW_ON_ERROR),
        );
    }

    private function createService(): PackageManifestService
    {
        return new PackageManifestService(new Hydro2('', $this->appDir));
    }
}
