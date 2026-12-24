<?php

namespace Pivel\Hydro2\Services;

use DirectoryIterator;
use JsonException;
use Pivel\Hydro2\Exceptions\PackageManifestException;
use Pivel\Hydro2\Hydro2;

class PackageManifestService
{
    private ?array $pkg_manifest = null;
    private array $packageDiagnostics = [];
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

                    $vendor = $vendorDir->getFilename();
                    $name = $packageDir->getFilename();
                    try {
                        $manifest = $this->ReadManifest($manifestPath, $vendor, $name);
                    } catch (PackageManifestException $exception) {
                        $this->AddPackageError($vendor, $name, null, $exception->getMessage());
                        continue;
                    }
                    $manifest['has_dependent'] = false;
                    $packages[$manifest['vendor']][$manifest['name']] = $manifest;
                }
            }
        }

        $invalidPackages = [];
        foreach ($packages as $vendor => $vendorPackages) {
            foreach ($vendorPackages as $packageName => $manifest) {
                $packageId = "{$vendor}/{$packageName}";
                foreach ($manifest['dependencies'] as $dependency) {
                    $dependencyVendor = $dependency['vendor'];
                    $dependencyName = $dependency['name'];
                    $dependencyId = "{$dependencyVendor}/{$dependencyName}";
                    $dependencyManifest = $packages[$dependencyVendor][$dependencyName] ?? null;

                    if ($dependencyManifest === null) {
                        $this->AddPackageError(
                            $vendor,
                            $packageName,
                            $manifest,
                            "Requires missing package {$dependencyId} ({$dependency['min_version']} or newer).",
                        );
                        $invalidPackages[$packageId] = true;
                        continue;
                    }

                    if (version_compare($dependencyManifest['version'], $dependency['min_version'], '<')) {
                        $this->AddPackageError(
                            $vendor,
                            $packageName,
                            $manifest,
                            "Requires {$dependencyId} {$dependency['min_version']} or newer; {$dependencyManifest['version']} is installed.",
                        );
                        $invalidPackages[$packageId] = true;
                    }
                }
            }
        }

        $this->MarkCircularDependencies($packages, $invalidPackages);

        do {
            $changed = false;
            foreach ($packages as $vendor => $vendorPackages) {
                foreach ($vendorPackages as $packageName => $manifest) {
                    $packageId = "{$vendor}/{$packageName}";
                    if (isset($invalidPackages[$packageId])) {
                        continue;
                    }

                    foreach ($manifest['dependencies'] as $dependency) {
                        $dependencyId = $dependency['vendor'] . '/' . $dependency['name'];
                        if (!isset($invalidPackages[$dependencyId])) {
                            continue;
                        }

                        $this->AddPackageError(
                            $vendor,
                            $packageName,
                            $manifest,
                            "Depends on unavailable package {$dependencyId}.",
                        );
                        $invalidPackages[$packageId] = true;
                        $changed = true;
                        break;
                    }
                }
            }
        } while ($changed);

        foreach ($invalidPackages as $packageId => $_) {
            [$vendor, $packageName] = explode('/', $packageId, 2);
            unset($packages[$vendor][$packageName]);
            if (isset($packages[$vendor]) && $packages[$vendor] === []) {
                unset($packages[$vendor]);
            }
        }

        foreach ($packages as $vendor => $vendorPackages) {
            foreach ($vendorPackages as $manifest) {
                foreach ($manifest['dependencies'] as $dependency) {
                    $packages[$dependency['vendor']][$dependency['name']]['has_dependent'] = true;
                }
            }
        }

        $this->pkg_manifest = $packages;

        return $this->pkg_manifest;
    }

    /**
     * @return array<int, array{vendor: string, name: string, version: ?string, description: string, errors: string[]}>
     */
    public function GetPackageDiagnostics(): array
    {
        $this->GetPackageManifest();
        return array_values($this->packageDiagnostics);
    }

    private function AddPackageError(
        string $vendor,
        string $name,
        ?array $manifest,
        string $message,
    ): void {
        $packageId = "{$vendor}/{$name}";
        if (!isset($this->packageDiagnostics[$packageId])) {
            $this->packageDiagnostics[$packageId] = [
                'vendor' => $vendor,
                'name' => $name,
                'version' => $manifest['version'] ?? null,
                'description' => $manifest['description'] ?? '',
                'errors' => [],
            ];
        }
        $this->packageDiagnostics[$packageId]['errors'][] = $message;
    }

    private function MarkCircularDependencies(array $packages, array &$invalidPackages): void
    {
        $visited = [];
        $visiting = [];
        $stack = [];
        $visit = function (string $packageId) use (
            &$visit,
            &$visited,
            &$visiting,
            &$stack,
            &$invalidPackages,
            $packages,
        ): void {
            if (isset($visited[$packageId])) {
                return;
            }
            if (isset($visiting[$packageId])) {
                $cycle = array_slice($stack, $visiting[$packageId]);
                $cycle[] = $packageId;
                $message = 'Circular dependency detected: ' . implode(' -> ', $cycle) . '.';
                foreach (array_unique($cycle) as $cyclePackageId) {
                    [$vendor, $name] = explode('/', $cyclePackageId, 2);
                    $this->AddPackageError($vendor, $name, $packages[$vendor][$name], $message);
                    $invalidPackages[$cyclePackageId] = true;
                }
                return;
            }

            $visiting[$packageId] = count($stack);
            $stack[] = $packageId;
            [$vendor, $name] = explode('/', $packageId, 2);
            foreach ($packages[$vendor][$name]['dependencies'] as $dependency) {
                $dependencyId = $dependency['vendor'] . '/' . $dependency['name'];
                if (isset($packages[$dependency['vendor']][$dependency['name']])) {
                    $visit($dependencyId);
                }
            }
            array_pop($stack);
            unset($visiting[$packageId]);
            $visited[$packageId] = true;
        };

        foreach ($packages as $vendor => $vendorPackages) {
            foreach ($vendorPackages as $packageName => $_manifest) {
                $visit("{$vendor}/{$packageName}");
            }
        }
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

}
