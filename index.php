<?php

/**
 * Root front controller for NUR LAB (CodeIgniter 4).
 *
 * This file boots public/index.php without redirecting, so the address bar
 * keeps the clean project URL while CodeIgniter's real front controller lives
 * in public/. The script name is derived dynamically from the current request
 * so the app works at a domain root or in any subfolder.
 */

$publicDir = __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR;

if (! is_file($publicDir . 'index.php')) {
    http_response_code(500);
    exit('CodeIgniter front controller not found in public/index.php');
}

$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$baseDir    = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
if ($baseDir === '.' || $baseDir === '/') {
    $baseDir = '';
} else {
    $baseDir = (string) preg_replace('#/public$#i', '', $baseDir);
}

$_SERVER['SCRIPT_NAME']     = $baseDir . '/index.php';
$_SERVER['PHP_SELF']        = $baseDir . '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __FILE__;

chdir($publicDir);

require $publicDir . 'index.php';
