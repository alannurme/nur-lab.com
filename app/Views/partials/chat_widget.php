<?php
require_once APPPATH . 'Libraries/legacy/chat_system.php';

$chatArea = $chatArea ?? 'frontend';
if (! chat_is_enabled($chatArea)) {
    return;
}

$chatSettings    = chat_public_settings();
$chatIdentity    = chat_session_identity();
$chatVisitorKey  = '';
$chatVisitorName = '';
$chatVisitorEmail = '';

if ($chatArea === 'admin' && $chatIdentity['user_id'] > 0) {
    $chatVisitorKey   = 'admin_' . $chatIdentity['user_id'];
    $chatVisitorName  = $chatIdentity['name'] !== '' ? $chatIdentity['name'] : 'Admin';
    $chatVisitorEmail = $chatIdentity['email'];
} elseif ($chatArea === 'user' && $chatIdentity['user_id'] > 0) {
    $chatVisitorKey   = 'user_' . $chatIdentity['user_id'];
    $chatVisitorName  = $chatIdentity['name'] !== '' ? $chatIdentity['name'] : 'User';
    $chatVisitorEmail = $chatIdentity['email'];
}

$chatConfig = [
    'mode'         => 'internal',
    'area'         => $chatArea,
    'apiBase'      => rtrim(base_url('api/chat'), '/'),
    'visitorKey'   => $chatVisitorKey,
    'visitorName'  => $chatVisitorName,
    'visitorEmail' => $chatVisitorEmail,
    'settings'     => $chatSettings,
];

$chatJson = json_encode($chatConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/chat-widget.css') ?>">
<script>window.NurChatConfig = <?= $chatJson ?>;</script>
<script src="<?= asset_url('assets/js/chat-widget.js') ?>" defer></script>
