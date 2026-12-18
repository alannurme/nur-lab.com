<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

// Legacy Service Orders page now lives in the unified admin order workspace.
$target = defined('ADMIN_URL') ? ADMIN_URL . '/orders' : '/admin/orders';
header('Location: ' . $target);
exit;
