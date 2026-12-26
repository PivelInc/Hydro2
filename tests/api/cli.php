<?php

use Pivel\Hydro2\Hydro2;

$configuration = require __DIR__ . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app = Hydro2::CreateHydro2App(
    $configuration['webRoot'],
    $configuration['applicationDirectory'],
    [$configuration['projectRoot'] . DIRECTORY_SEPARATOR . 'app'],
);
$app->Run()->Dispose();
