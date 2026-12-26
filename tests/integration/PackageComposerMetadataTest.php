<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;

#[CoversNothing]
class PackageComposerMetadataTest extends TestCase
{
    private const PACKAGE_DIRS = [
        'Hydro2' => 'pivel/hydro2',
        'Hydro2Admin' => 'pivel/hydro2-admin',
        'Hydro2Email' => 'pivel/hydro2-email',
        'Hydro2Identity' => 'pivel/hydro2-identity',
        'Hydro2MySql' => 'pivel/hydro2-mysql',
        'Hydro2Tidal' => 'pivel/hydro2-tidal',
        'Hydro2UI' => 'pivel/hydro2-ui',
    ];

    private const PACKAGE_EXTENSIONS = [
        'Hydro2' => ['ext-pdo' => '*'],
        'Hydro2Admin' => [],
        'Hydro2Email' => [],
        'Hydro2Identity' => [],
        'Hydro2MySql' => ['ext-pdo_mysql' => '*'],
        'Hydro2Tidal' => ['ext-sockets' => '*'],
        'Hydro2UI' => [],
    ];

    public function testComposerMetadataMatchesPackageManifests(): void
    {
        $projectRoot = dirname(__DIR__, 2);
        $rootComposer = $this->readJson($projectRoot . '/composer.json');
        $coreManifest = $this->readJson($projectRoot . '/app/Pivel/Hydro2/manifest.json');
        $releaseVersion = $coreManifest['version'];
        $releaseConstraint = '^' . $this->majorMinor($releaseVersion);
        $repositories = $rootComposer['repositories'];
        $this->assertSame('path', $repositories[0]['type']);
        $this->assertSame('app/Pivel/*', $repositories[0]['url']);
        $this->assertTrue($repositories[0]['options']['symlink']);
        $this->assertArrayNotHasKey('autoload', $rootComposer);
        $this->assertSame($releaseConstraint, $rootComposer['require']['pivel/hydro2']);

        $consumerComposer = $this->readJson($projectRoot . '/examples/composer-consumer/composer.json');
        $this->assertSame(
            [
                'pivel/hydro2' => $releaseConstraint,
                'pivel/hydro2-ui' => $releaseConstraint,
            ],
            $consumerComposer['require'],
        );
        $this->assertArrayNotHasKey('autoload', $consumerComposer);
        $this->assertSame(
            $repositories[0]['options']['versions'],
            $consumerComposer['repositories'][0]['options']['versions'],
        );

        foreach (self::PACKAGE_DIRS as $directory => $composerName) {
            $packageDirectory = $projectRoot . '/app/Pivel/' . $directory;
            $composer = $this->readJson($packageDirectory . '/composer.json');
            $manifest = $this->readJson($packageDirectory . '/manifest.json');

            $this->assertSame($composerName, $composer['name'], "{$directory} package name");
            $this->assertSame('^8.3', $composer['require']['php'], "{$directory} PHP requirement");
            $this->assertSame(self::PACKAGE_EXTENSIONS[$directory], $this->extensionRequirements($composer));
            $this->assertArrayNotHasKey('version', $composer, "{$directory} version must come from its release tag");
            if ($directory === 'Hydro2') {
                $this->assertSame('^3.32.1', $composer['require']['twig/twig']);
                $sourceCopyComposer = $this->readJson(
                    $projectRoot . '/examples/source-copy-consumer/composer.json',
                );
                $this->assertSame('^3.32.1', $sourceCopyComposer['require']['twig/twig']);
            }
            $this->assertSame(
                $releaseVersion,
                $manifest['version'],
                "{$directory} must use the Core release version",
            );
            $this->assertSame(
                ['Pivel\\' . $directory . '\\' => ''],
                $composer['autoload']['psr-4'],
                "{$directory} PSR-4 mapping",
            );
            $this->assertSame(
                $manifest['version'],
                $repositories[0]['options']['versions'][$composerName],
                "{$directory} local path version",
            );
            if ($directory !== 'Hydro2') {
                $this->assertSame($releaseConstraint, $rootComposer['require-dev'][$composerName]);
            }

            $manifestDependencies = [];
            foreach ($manifest['dependencies'] as $dependency) {
                $dependencyName = self::PACKAGE_DIRS[$dependency['name']] ?? null;
                $this->assertNotNull($dependencyName, "{$directory} has a known package dependency");
                $this->assertSame('Pivel', $dependency['vendor']);
                $this->assertSame(
                    $releaseVersion,
                    $dependency['min_version'],
                    "{$directory} dependency minimum must match the lock-step release",
                );
                $manifestDependencies[$dependencyName] = '^' . $this->majorMinor($dependency['min_version']);
            }

            $composerDependencies = array_filter(
                $composer['require'],
                static fn (string $name): bool => str_starts_with($name, 'pivel/'),
                ARRAY_FILTER_USE_KEY,
            );
            ksort($manifestDependencies);
            ksort($composerDependencies);
            $this->assertSame($manifestDependencies, $composerDependencies, "{$directory} dependencies");
        }
    }

    private function readJson(string $path): array
    {
        return json_decode(file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    private function extensionRequirements(array $composer): array
    {
        $extensions = array_filter(
            $composer['require'],
            static fn (string $name): bool => str_starts_with($name, 'ext-'),
            ARRAY_FILTER_USE_KEY,
        );
        ksort($extensions);

        return $extensions;
    }

    private function majorMinor(string $version): string
    {
        $parts = explode('.', $version);
        $this->assertCount(3, $parts, 'Manifest minimum versions must use semantic versioning.');

        return $parts[0] . '.' . $parts[1];
    }
}
