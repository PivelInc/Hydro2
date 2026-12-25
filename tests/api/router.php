<?php

use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\HTTP\Request;

$projectRoot = dirname(__DIR__, 2);
$webRoot = realpath($projectRoot . DIRECTORY_SEPARATOR . 'web');
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($webRoot !== false && is_string($requestPath)) {
    $target = realpath(
        $webRoot . DIRECTORY_SEPARATOR . ltrim(rawurldecode($requestPath), '/\\'),
    );
    $webRootPrefix = rtrim($webRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

    if ($target !== false
        && is_file($target)
        && str_starts_with($target, $webRootPrefix)
        && strtolower(pathinfo($target, PATHINFO_EXTENSION)) !== 'php'
    ) {
        return false;
    }
}

$configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';
$_SERVER['DOCUMENT_ROOT'] = $configuration['webRoot'];

$app = Hydro2::CreateHydro2App(
    $configuration['webRoot'],
    $configuration['applicationDirectory'],
    [$configuration['projectRoot'] . DIRECTORY_SEPARATOR . 'app'],
);
$request = new Request($_SERVER, $_COOKIE, $_POST, $_GET, 'apache2handler');
$response = $app->processRequest($request);
$response->send(buffer: false);
$app->Dispose();
