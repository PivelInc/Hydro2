<?php

$projectRoot = dirname(__DIR__, 2);
$webRoot = realpath($projectRoot . DIRECTORY_SEPARATOR . 'web');
$applicationDirectory = getenv('HYDRO2_API_TEST_APP_DIR');

if ($webRoot === false) {
    throw new RuntimeException('The Hydro2 web directory was not found.');
}
if (!is_string($applicationDirectory) || $applicationDirectory === '') {
    throw new RuntimeException('The API test application directory was not configured.');
}
if (!is_dir($applicationDirectory)
    && !mkdir($applicationDirectory, 0777, true)
    && !is_dir($applicationDirectory)
) {
    throw new RuntimeException('Unable to create the API test application directory.');
}

require_once $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

return [
    'projectRoot' => $projectRoot,
    'webRoot' => $webRoot,
    'applicationDirectory' => $applicationDirectory,
];
