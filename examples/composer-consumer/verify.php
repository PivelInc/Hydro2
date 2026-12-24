<?php

require_once __DIR__ . '/vendor/autoload.php';

$selectedPackages = ['pivel/hydro2', 'pivel/hydro2-ui'];
$installedPackages = array_values(array_filter(
    Composer\InstalledVersions::getInstalledPackages(),
    static fn (string $package): bool => str_starts_with($package, 'pivel/hydro2')
        && $package !== 'pivel/hydro2-consumer-fixture',
));
sort($installedPackages);
$expectedPackages = $selectedPackages;
sort($expectedPackages);

if ($installedPackages !== $expectedPackages) {
    throw new RuntimeException(
        'Expected only ' . implode(', ', $expectedPackages) . ' but found ' . implode(', ', $installedPackages) . '.',
    );
}

foreach ([
    'Pivel\\Hydro2\\Hydro2',
    'Pivel\\Hydro2UI\\Views\\Components\\Spinner',
] as $class) {
    if (!class_exists($class)) {
        throw new RuntimeException("Expected Composer to autoload {$class}.");
    }
}

foreach ([
    'Pivel\\Hydro2Admin\\Controllers\\AdminPanelController',
    'Pivel\\Hydro2Email\\Services\\Email\\EmailService',
    'Pivel\\Hydro2Identity\\Services\\IdentityService',
    'Pivel\\Hydro2MySql\\Services\\Entity\\MySqlPersistenceProvider',
    'Pivel\\Hydro2Tidal\\Services\\Tidal\\TidalService',
] as $class) {
    if (class_exists($class)) {
        throw new RuntimeException("Unexpected optional package class was autoloaded: {$class}.");
    }
}

echo "Hydro2 Core and Hydro2UI autoloaded; other optional packages are absent.\n";
