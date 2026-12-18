<?php
header('Content-Type: application/json');
echo json_encode(['success' => false, 'message' => 'Contact form submissions have been disabled.']);
exit;
?>
