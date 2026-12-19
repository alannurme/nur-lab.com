    </div>
    <?php
    require_once dirname(__DIR__) . '/chat_system.php';
    if (chat_is_enabled('admin')) {
        $chatIdentity    = chat_session_identity();
        $chatVisitorKey  = $chatIdentity['user_id'] > 0 ? 'admin_' . $chatIdentity['user_id'] : '';
        $chatVisitorName = $chatIdentity['name'] !== '' ? $chatIdentity['name'] : 'Admin';
        $chatConfig      = [
            'mode'         => 'internal',
            'area'         => 'admin',
            'apiBase'      => rtrim(SITE_URL . '/api/chat', '/'),
            'visitorKey'   => $chatVisitorKey,
            'visitorName'  => $chatVisitorName,
            'visitorEmail' => $chatIdentity['email'],
            'settings'     => chat_public_settings(),
        ];
        $chatJson = json_encode($chatConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        $chatCssV = @filemtime(LEGACY_PUBLIC . 'assets/css/chat-widget.css') ?: time();
        $chatJsV  = @filemtime(LEGACY_PUBLIC . 'assets/js/chat-widget.js') ?: time();
        ?>
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/chat-widget.css?v=<?php echo $chatCssV; ?>">
    <script>window.NurChatConfig = <?php echo $chatJson; ?>;</script>
    <script src="<?php echo SITE_URL; ?>/assets/js/chat-widget.js?v=<?php echo $chatJsV; ?>" defer></script>
        <?php
    }
    ?>
    <?php $toastJsV = @filemtime(LEGACY_PUBLIC . 'assets/js/toast.js') ?: time(); ?>
    <script src="<?php echo SITE_URL; ?>/assets/js/toast.js?v=<?php echo $toastJsV; ?>"></script>
</body>
</html>
