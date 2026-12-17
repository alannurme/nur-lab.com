<?php

/**
 * Root front controller for NUR LAB (CodeIgniter 4).
 *
 * Apache serves this project from D:/Development, so http://localhost/nur-lab.com/
 * lands in this folder while CodeIgniter's real front controller lives in public/.
 * This file boots public/index.php without redirecting, so the address bar keeps
 * showing http://localhost/nur-lab.com/ .
 */

$publicDir = __DIR__ . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR;

if (! is_file($publicDir . 'index.php')) {
    http_response_code(500);
    exit('CodeIgniter front controller not found in public/index.php');
}

$_SERVER['SCRIPT_NAME']     = '/nur-lab.com/index.php';
$_SERVER['PHP_SELF']        = '/nur-lab.com/index.php';
$_SERVER['SCRIPT_FILENAME'] = __FILE__;

chdir($publicDir);

require $publicDir . 'index.php';
