<?php

$webRoot = realpath(__DIR__);
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if ($webRoot !== false && is_string($requestPath)) {
    $decodedPath = rawurldecode($requestPath);
    $target = realpath($webRoot . DIRECTORY_SEPARATOR . ltrim($decodedPath, '/\\'));

    if ($target !== false && is_file($target) && str_starts_with($target, $webRoot . DIRECTORY_SEPARATOR)) {
        $relativePath = substr($target, strlen($webRoot) + 1);
        $hasHiddenSegment = preg_match('~(^|[\\\\/])\.~', $relativePath) === 1;

        if (!$hasHiddenSegment && strtolower(pathinfo($target, PATHINFO_EXTENSION)) !== 'php') {
            return false;
        }
    }
}

require __DIR__ . '/index.php';
