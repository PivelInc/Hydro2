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

$applicationDirectory = getenv('HYDRO2_BROWSER_SMOKE_APP_DIR');
if (!is_string($applicationDirectory) || $applicationDirectory === '') {
    throw new RuntimeException('The browser smoke application directory is missing.');
}
if (!is_dir($applicationDirectory)
    && !mkdir($applicationDirectory, 0777, true)
    && !is_dir($applicationDirectory)
) {
    throw new RuntimeException('Unable to create the browser smoke application directory.');
}

require_once $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

$app = Hydro2::CreateHydro2App(
    $webRoot,
    $applicationDirectory,
    [
        $projectRoot . DIRECTORY_SEPARATOR . 'app',
        $projectRoot . DIRECTORY_SEPARATOR . 'examples' . DIRECTORY_SEPARATOR . 'minimal-app' . DIRECTORY_SEPARATOR . 'app',
    ],
);
$request = new Request($_SERVER, $_COOKIE, $_POST, $_GET, 'apache2handler');
$response = $app->processRequest($request);
$response->send(buffer: false);
$app->Dispose();
