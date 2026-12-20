<?php

namespace Pivel\Hydro2\Services;

use DirectoryIterator;
use JsonException;
use Pivel\Hydro2\Exceptions\PackageManifestException;
use Pivel\Hydro2\Hydro2;

class PackageManifestService
{
    private ?array $pkg_manifest = null;
    private array $pkgDirs;

    public function __construct(Hydro2 $app)
    {
        $this->pkgDirs = array_merge([$app->MainAppDir], $app->AdditionalAppDirs);
    }

    public function GetPackageManifest(): array
    {
        if ($this->pkg_manifest !== null) {
            return $this->pkg_manifest;
        }

        $packages = [];
        foreach ($this->pkgDirs as $searchDir) {
            if (!is_dir($searchDir)) {
                throw new PackageManifestException("Package directory does not exist: {$searchDir}");
            }

            foreach (new DirectoryIterator($searchDir) as $vendorDir) {
                if ($vendorDir->isDot() || !$vendorDir->isDir()) {
                    continue;
                }

                foreach (new DirectoryIterator($vendorDir->getPath() . DIRECTORY_SEPARATOR . $vendorDir->getFilename()) as $packageDir) {
                    if ($packageDir->isDot() || !$packageDir->isDir()) {
                        continue;
                    }

                    $manifestPath = $packageDir->getPathname() . DIRECTORY_SEPARATOR . 'manifest.json';
                    if (!is_file($manifestPath)) {
                        continue;
                    }

                    $manifest = $this->ReadManifest(
                        $manifestPath,
                        $vendorDir->getFilename(),
                        $packageDir->getFilename(),
                    );
                    $manifest['has_dependent'] = false;
                    $packages[$manifest['vendor']][$manifest['name']] = $manifest;
                }
            }
        }

        $this->ValidateDependencies($packages);
        $this->pkg_manifest = $packages;

        return $this->pkg_manifest;
    }

    private function ReadManifest(string $path, string $vendorDir, string $packageDir): array
    {
        $json = file_get_contents($path);
        if ($json === false) {
            throw new PackageManifestException("Unable to read package manifest: {$path}");
        }

        try {
            $manifest = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new PackageManifestException(
                "Invalid JSON in package manifest {$path}: {$exception->getMessage()}",
                previous: $exception,
            );
        }

        if (!is_array($manifest)) {
            throw new PackageManifestException("Package manifest must contain a JSON object: {$path}");
        }

        $isLegacy = !array_key_exists('manifest_schema_version', $manifest);
        if (!$isLegacy && $manifest['manifest_schema_version'] !== 1) {
            throw new PackageManifestException("Unsupported manifest schema version in {$path}");
        }

        foreach (['vendor', 'name', 'description', 'version'] as $requiredField) {
            if (!isset($manifest[$requiredField]) || !is_string($manifest[$requiredField]) && $requiredField !== 'version') {
                throw new PackageManifestException("Missing or invalid '{$requiredField}' in package manifest {$path}");
            }
        }

        if ($manifest['vendor'] !== $vendorDir || $manifest['name'] !== $packageDir) {
            throw new PackageManifestException(
                "Package identity in {$path} must match its directory ({$vendorDir}/{$packageDir})",
            );
        }

        $manifest['version'] = $this->NormalizeVersion($manifest['version'], $path, $isLegacy);

        if (!isset($manifest['dependencies'])) {
            $manifest['dependencies'] = [];
        }
        if (!is_array($manifest['dependencies']) || !array_is_list($manifest['dependencies'])) {
            throw new PackageManifestException("The 'dependencies' field must be a list in {$path}");
        }

        foreach ($manifest['dependencies'] as $index => &$dependency) {
            if (!is_array($dependency)
                || !isset($dependency['vendor'], $dependency['name'], $dependency['min_version'])
                || !is_string($dependency['vendor'])
                || !is_string($dependency['name'])
            ) {
                throw new PackageManifestException("Invalid dependency at index {$index} in {$path}");
            }

            $dependency['min_version'] = $this->NormalizeVersion(
                $dependency['min_version'],
                $path,
                $isLegacy,
            );
        }
        unset($dependency);

        foreach (['web_files', 'controllers', 'singletons', 'persistence_providers', 'permissions', 'admin_panel_nodes'] as $listField) {
            if (isset($manifest[$listField]) && !is_array($manifest[$listField])) {
                throw new PackageManifestException("The '{$listField}' field must be a list in {$path}");
            }
        }

        return $manifest;
    }

    private function NormalizeVersion(mixed $version, string $path, bool $isLegacy): string
    {
        if (is_string($version) && preg_match(
            '/^(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)(?:-[-0-9A-Za-z.]+)?(?:\+[0-9A-Za-z.-]+)?$/',
            $version,
        ) === 1) {
            return $version;
        }

        if ($isLegacy && is_array($version) && array_is_list($version) && count($version) === 4) {
            if (array_reduce($version, static fn(bool $valid, mixed $part): bool => $valid && is_int($part) && $part >= 0, true)) {
                return implode('.', $version);
            }
        }

        throw new PackageManifestException("Invalid " . ($isLegacy ? 'legacy ' : '') . "version in package manifest {$path}");
    }

    private function ValidateDependencies(array &$packages): void
    {
        foreach ($packages as $vendor => &$vendorPackages) {
            foreach ($vendorPackages as $packageName => &$manifest) {
                foreach ($manifest['dependencies'] as $dependency) {
                    $dependencyVendor = $dependency['vendor'];
                    $dependencyName = $dependency['name'];
                    $dependencyId = "{$dependencyVendor}/{$dependencyName}";

                    if (!isset($packages[$dependencyVendor][$dependencyName])) {
                        throw new PackageManifestException(
                            "Package {$vendor}/{$packageName} requires missing package {$dependencyId} ({$dependency['min_version']} or newer)",
                        );
                    }

                    $installedVersion = $packages[$dependencyVendor][$dependencyName]['version'];
                    if (version_compare($installedVersion, $dependency['min_version'], '<')) {
                        throw new PackageManifestException(
                            "Package {$vendor}/{$packageName} requires {$dependencyId} {$dependency['min_version']} or newer; {$installedVersion} is installed",
                        );
                    }

                    $packages[$dependencyVendor][$dependencyName]['has_dependent'] = true;
                }
            }
            unset($manifest);
        }
        unset($vendorPackages);

        $visited = [];
        $visiting = [];
        $visit = function (string $packageId) use (&$visit, &$visited, &$visiting, $packages): void {
            if (isset($visited[$packageId])) {
                return;
            }
            if (isset($visiting[$packageId])) {
                throw new PackageManifestException("Circular package dependency detected at {$packageId}");
            }

            $visiting[$packageId] = true;
            [$vendor, $packageName] = explode('/', $packageId, 2);
            foreach ($packages[$vendor][$packageName]['dependencies'] as $dependency) {
                $visit($dependency['vendor'] . '/' . $dependency['name']);
            }
            unset($visiting[$packageId]);
            $visited[$packageId] = true;
        };

        foreach ($packages as $vendor => $vendorPackages) {
            foreach ($vendorPackages as $packageName => $_manifest) {
                $visit($vendor . '/' . $packageName);
            }
        }
    }
}
