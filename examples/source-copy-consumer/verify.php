<?php

use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\HTTP\Method;
use Pivel\Hydro2\Models\HTTP\Request;
use Pivel\Hydro2\Models\HTTP\StatusCode;
use Pivel\Hydro2\Services\PackageManifestService;

function sourceCopyProfiles(): array
{
    return [
        'core-only' => [
            'source' => ['Hydro2'],
            'available' => ['Hydro2'],
        ],
        'ui' => [
            'source' => ['Hydro2', 'Hydro2UI'],
            'available' => ['Hydro2', 'Hydro2UI'],
        ],
        'admin' => [
            'source' => ['Hydro2', 'Hydro2UI', 'Hydro2Email', 'Hydro2Identity', 'Hydro2Admin'],
            'available' => ['Hydro2', 'Hydro2UI', 'Hydro2Email', 'Hydro2Identity', 'Hydro2Admin'],
        ],
        'mysql' => [
            'source' => ['Hydro2', 'Hydro2MySql'],
            'available' => ['Hydro2', 'Hydro2MySql'],
        ],
        'tidal' => [
            'source' => ['Hydro2', 'Hydro2UI', 'Hydro2Email', 'Hydro2Identity', 'Hydro2Tidal'],
            'available' => ['Hydro2', 'Hydro2UI', 'Hydro2Email', 'Hydro2Identity', 'Hydro2Tidal'],
        ],
        'missing-admin-dependencies' => [
            'source' => ['Hydro2', 'Hydro2Admin'],
            'available' => ['Hydro2'],
            'unavailable' => ['Hydro2Admin'],
        ],
    ];
}

function runAllProfiles(): void
{
    foreach (array_keys(sourceCopyProfiles()) as $profile) {
        $process = proc_open(
            [PHP_BINARY, __FILE__, '--profile', $profile],
            [
                0 => ['pipe', 'r'],
                1 => ['pipe', 'w'],
                2 => ['pipe', 'w'],
            ],
            $pipes,
            __DIR__,
        );
        if (!is_resource($process)) {
            throw new RuntimeException("Unable to start source-copy profile {$profile}.");
        }

        fclose($pipes[0]);
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[2]);
        $exitCode = proc_close($process);

        if ($exitCode !== 0) {
            throw new RuntimeException(
                "Source-copy profile {$profile} failed with exit code {$exitCode}:\n{$output}{$errors}",
            );
        }

        echo $output;
    }
}

function runProfile(string $name): void
{
    $profiles = sourceCopyProfiles();
    if (!isset($profiles[$name])) {
        throw new RuntimeException("Unknown source-copy profile: {$name}.");
    }
    if (!is_file(__DIR__ . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php')) {
        throw new RuntimeException('Run composer install in examples/source-copy-consumer first.');
    }

    foreach ($profiles[$name]['source'] as $package) {
        if ($package === 'Hydro2MySql' && !extension_loaded('pdo_mysql')) {
            throw new RuntimeException('The MySQL profile requires the pdo_mysql extension.');
        }
        if ($package === 'Hydro2Tidal' && !extension_loaded('sockets')) {
            throw new RuntimeException('The Tidal profile requires the sockets extension.');
        }
    }

    $repositoryRoot = dirname(__DIR__, 2);
    $temporaryRoot = sys_get_temp_dir()
        . DIRECTORY_SEPARATOR
        . 'hydro2-source-copy-'
        . bin2hex(random_bytes(8));
    createDirectory($temporaryRoot);

    try {
        $appDirectory = $temporaryRoot . DIRECTORY_SEPARATOR . 'app';
        $publicDirectory = $temporaryRoot . DIRECTORY_SEPARATOR . 'public';
        createDirectory($appDirectory);
        createDirectory($publicDirectory);

        copyDirectory(
            __DIR__ . DIRECTORY_SEPARATOR . 'vendor',
            $temporaryRoot . DIRECTORY_SEPARATOR . 'vendor',
        );
        require_once $temporaryRoot
            . DIRECTORY_SEPARATOR . 'vendor'
            . DIRECTORY_SEPARATOR . 'autoload.php';
        if (class_exists(Hydro2::class)) {
            throw new RuntimeException('The fixture Composer autoloader unexpectedly provides Hydro2.');
        }
        foreach (['pivel/hydro2', 'pivel/hydro2-ui', 'pivel/hydro2-email', 'pivel/hydro2-identity', 'pivel/hydro2-admin', 'pivel/hydro2-mysql', 'pivel/hydro2-tidal'] as $package) {
            if (Composer\InstalledVersions::isInstalled($package)) {
                throw new RuntimeException("The fixture Composer project unexpectedly installs {$package}.");
            }
        }

        copyDirectory(
            $repositoryRoot . DIRECTORY_SEPARATOR . 'examples' . DIRECTORY_SEPARATOR . 'minimal-app' . DIRECTORY_SEPARATOR . 'app',
            $appDirectory,
        );

        foreach ($profiles[$name]['source'] as $package) {
            $sourceDirectory = $repositoryRoot
                . DIRECTORY_SEPARATOR . 'app'
                . DIRECTORY_SEPARATOR . 'Pivel'
                . DIRECTORY_SEPARATOR . $package;
            $targetDirectory = $appDirectory
                . DIRECTORY_SEPARATOR . 'Pivel'
                . DIRECTORY_SEPARATOR . $package;
            copyDirectory($sourceDirectory, $targetDirectory);
            copyPackageWebFiles($repositoryRoot, $sourceDirectory, $publicDirectory);
        }

        require_once $appDirectory
            . DIRECTORY_SEPARATOR . 'Pivel'
            . DIRECTORY_SEPARATOR . 'Hydro2'
            . DIRECTORY_SEPARATOR . 'Hydro2.php';

        $app = Hydro2::CreateHydro2App($publicDirectory, $appDirectory);
        $manifestService = $app->ResolveDependency(PackageManifestService::class);
        if (!$manifestService instanceof PackageManifestService) {
            throw new RuntimeException('Unable to resolve the source-copy package manifest service.');
        }

        $manifest = $manifestService->GetPackageManifest();
        $available = array_keys($manifest['Pivel'] ?? []);
        sort($available);
        $expected = $profiles[$name]['available'];
        sort($expected);
        if ($available !== $expected) {
            throw new RuntimeException(
                "Profile {$name} expected packages " . implode(', ', $expected)
                . ' but found ' . implode(', ', $available) . '.',
            );
        }

        $diagnosticNames = array_column($manifestService->GetPackageDiagnostics(), 'name');
        foreach ($profiles[$name]['unavailable'] ?? [] as $package) {
            if (!in_array($package, $diagnosticNames, true)) {
                throw new RuntimeException("Profile {$name} did not report unavailable package {$package}.");
            }
        }
        verifyPackageWebFiles($manifest, $repositoryRoot, $publicDirectory);

        $classByPackage = [
            'Hydro2' => Hydro2::class,
            'Hydro2UI' => 'Pivel\\Hydro2UI\\Views\\Components\\Spinner',
            'Hydro2Email' => 'Pivel\\Hydro2Email\\Services\\Email\\EmailService',
            'Hydro2Identity' => 'Pivel\\Hydro2Identity\\Services\\IdentityService',
            'Hydro2Admin' => 'Pivel\\Hydro2Admin\\Controllers\\AdminPanelController',
            'Hydro2MySql' => 'Pivel\\Hydro2MySql\\Services\\Entity\\MySqlPersistenceProvider',
            'Hydro2Tidal' => 'Pivel\\Hydro2Tidal\\Services\\Tidal\\TidalService',
        ];
        foreach ($profiles[$name]['available'] as $package) {
            if (!class_exists($classByPackage[$package])) {
                throw new RuntimeException("Profile {$name} could not autoload {$classByPackage[$package]}.");
            }
        }
        if ($name === 'core-only') {
            foreach (array_diff(array_keys($classByPackage), ['Hydro2']) as $package) {
                if (class_exists($classByPackage[$package])) {
                    throw new RuntimeException("Core-only profile unexpectedly autoloaded {$classByPackage[$package]}.");
                }
            }
        }

        verifyReferenceApplication($app);
        echo "Source-copy profile {$name} passed.\n";
    } finally {
        removeDirectory($temporaryRoot);
    }
}

function verifyReferenceApplication(Hydro2 $app): void
{
    $request = new Request([], [], [], [], 'cli');
    $request->method = Method::GET;
    $request->endpoint = '';
    $response = $app->processRequest($request);
    if ($response->getStatus() !== StatusCode::OK
        || !str_contains($response->getContent(), 'Welcome to Hydro2.')) {
        throw new RuntimeException('The copied reference application did not render its home page.');
    }

    $request = new Request([], [], [], [], 'cli');
    $request->method = Method::POST;
    $request->endpoint = 'api/message';
    $request->Args = ['message' => '<script>alert("x")</script>'];
    $response = $app->processRequest($request);
    if ($response->getContent() !== '{"saved":true}') {
        throw new RuntimeException('The copied reference application failed to save a message.');
    }

    $request = new Request([], [], [], [], 'cli');
    $request->method = Method::GET;
    $request->endpoint = '';
    $response = $app->processRequest($request);
    if (!str_contains($response->getContent(), '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;')
        || str_contains($response->getContent(), '<script>alert')) {
        throw new RuntimeException('The copied reference application did not safely render saved content.');
    }
}

function copyPackageWebFiles(string $repositoryRoot, string $packageDirectory, string $publicDirectory): void
{
    $manifestPath = $packageDirectory . DIRECTORY_SEPARATOR . 'manifest.json';
    $manifest = json_decode(file_get_contents($manifestPath), true, 512, JSON_THROW_ON_ERROR);
    foreach ($manifest['web_files'] ?? [] as $webFile) {
        if (!is_string($webFile)
            || str_starts_with($webFile, '/')
            || preg_match('~(^|[\\\\/])\.\.?([\\\\/]|$)|^[A-Za-z]:~', $webFile) === 1) {
            throw new RuntimeException("Unsafe public file path in {$manifestPath}.");
        }

        $source = $repositoryRoot
            . DIRECTORY_SEPARATOR . 'web'
            . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $webFile);
        if (!is_file($source)) {
            throw new RuntimeException("Declared public file does not exist in the source archive: {$webFile}.");
        }

        $destination = $publicDirectory
            . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $webFile);
        createDirectory(dirname($destination));
        if (!copy($source, $destination)) {
            throw new RuntimeException("Unable to copy public file {$webFile}.");
        }
    }
}

function verifyPackageWebFiles(array $packages, string $repositoryRoot, string $publicDirectory): void
{
    foreach ($packages as $vendorPackages) {
        foreach ($vendorPackages as $package) {
            foreach ($package['web_files'] ?? [] as $webFile) {
                $relativePath = str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $webFile);
                $source = $repositoryRoot
                    . DIRECTORY_SEPARATOR . 'web'
                    . DIRECTORY_SEPARATOR . $relativePath;
                $destination = $publicDirectory
                    . DIRECTORY_SEPARATOR . $relativePath;

                if (!is_file($source) || !is_file($destination)) {
                    throw new RuntimeException(
                        "Profile is missing declared public file {$package['vendor']}/{$package['name']}: {$webFile}.",
                    );
                }

                $sourceHash = hash_file('sha256', $source);
                $destinationHash = hash_file('sha256', $destination);
                if ($sourceHash === false || $destinationHash === false) {
                    throw new RuntimeException("Unable to verify copied public file {$webFile}.");
                }
                if (!hash_equals($sourceHash, $destinationHash)) {
                    throw new RuntimeException("Copied public file does not match its source: {$webFile}.");
                }
            }
        }
    }
}

function copyDirectory(string $source, string $destination): void
{
    if (!is_dir($source)) {
        throw new RuntimeException("Source-copy directory does not exist: {$source}.");
    }
    createDirectory($destination);
    $source = rtrim($source, DIRECTORY_SEPARATOR);

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST,
    );
    foreach ($iterator as $item) {
        if ($item->isLink()) {
            throw new RuntimeException("Source-copy fixture does not permit symlinks: {$item->getPathname()}.");
        }

        $relativePath = substr($item->getPathname(), strlen($source) + 1);
        $target = $destination . DIRECTORY_SEPARATOR . $relativePath;
        if ($item->isDir()) {
            createDirectory($target);
            continue;
        }

        createDirectory(dirname($target));
        if (!copy($item->getPathname(), $target)) {
            throw new RuntimeException("Unable to copy source file {$item->getPathname()}.");
        }
    }
}

function createDirectory(string $directory): void
{
    if (!is_dir($directory) && !mkdir($directory, 0777, true) && !is_dir($directory)) {
        throw new RuntimeException("Unable to create directory {$directory}.");
    }
}

function removeDirectory(string $directory): void
{
    if (!is_dir($directory)) {
        return;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($iterator as $item) {
        if ($item->isLink() || !$item->isDir()) {
            if (!unlink($item->getPathname())) {
                throw new RuntimeException("Unable to remove temporary file {$item->getPathname()}.");
            }
        } elseif (!rmdir($item->getPathname())) {
            throw new RuntimeException("Unable to remove temporary directory {$item->getPathname()}.");
        }
    }
    if (!rmdir($directory)) {
        throw new RuntimeException("Unable to remove temporary directory {$directory}.");
    }
}

if (($argv[1] ?? null) === '--profile' && isset($argv[2])) {
    runProfile($argv[2]);
} elseif ($argc === 1) {
    runAllProfiles();
} else {
    throw new RuntimeException('Usage: php verify.php [--profile <name>].');
}
