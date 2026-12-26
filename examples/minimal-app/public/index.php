<?php

use Pivel\Hydro2\Hydro2;

$projectRoot = dirname(__DIR__, 3);
require_once $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';

$appDirectory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'app';
$app = Hydro2::CreateHydro2App(__DIR__, $appDirectory);
$app->Run();
