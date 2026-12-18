<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$type = $_GET['type'] ?? 'service';
$map  = [
    'service'   => 'service_categories.php',
    'tool'      => 'tool_categories.php',
    'agreement' => 'agreement_categories.php',
    'product'   => 'service_categories.php',
];
$target = $map[$type] ?? 'service_categories.php';
header('Location: ' . ADMIN_URL . '/pages/' . $target);
exit();
