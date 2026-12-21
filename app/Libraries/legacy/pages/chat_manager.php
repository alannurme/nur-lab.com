<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/chat_system.php';
chat_ensure_tables();

$conn      = chat_pdo();
$adminName = trim((string) ($_SESSION['full_name'] ?? ''));
if ($adminName === '') {
    $adminName = trim((string) ($_SESSION['username'] ?? 'Admin')) ?: 'Admin';
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action      = (string) ($_POST['action'] ?? '');
    $flashType   = 'success';
    $flashMsg    = '';
    $redirectConv = 0;

    if ($action === 'save_settings') {
        chat_save_settings([
            'chat_enabled_frontend' => isset($_POST['chat_enabled_frontend']) ? '1' : '0',
            'chat_enabled_user'     => isset($_POST['chat_enabled_user']) ? '1' : '0',
            'chat_enabled_admin'    => isset($_POST['chat_enabled_admin']) ? '1' : '0',
            'chat_enabled_external' => isset($_POST['chat_enabled_external']) ? '1' : '0',
            'chat_widget_title'     => (string) ($_POST['chat_widget_title'] ?? ''),
            'chat_assistant_name'   => (string) ($_POST['chat_assistant_name'] ?? ''),
            'chat_welcome_message'  => (string) ($_POST['chat_welcome_message'] ?? ''),
            'chat_placeholder'      => (string) ($_POST['chat_placeholder'] ?? ''),
            'chat_primary_color'    => (string) ($_POST['chat_primary_color'] ?? ''),
        ]);
        $flashMsg = 'Chat settings saved successfully.';
    } elseif ($action === 'save_chat_mode') {
        $mode = (string) ($_POST['chat_mode'] ?? 'admin');
        if (! in_array($mode, ['ai', 'admin'], true)) {
            $mode = 'admin';
        }
        chat_save_settings(['chat_mode' => $mode]);
        $flashMsg = $mode === 'ai'
            ? 'Chat mode set to AI Mode. AI now handles all conversations, including human support requests.'
            : 'Chat mode set to Admin Mode. AI replies normally and notifies admin when human support is requested.';
    } elseif ($action === 'save_ai_settings') {
        chat_save_settings([
            'chat_ai_provider'      => (string) ($_POST['chat_ai_provider'] ?? 'gemini'),
            'chat_ai_api_key'       => (string) ($_POST['chat_ai_api_key'] ?? ''),
            'chat_ai_model'         => (string) ($_POST['chat_ai_model'] ?? ''),
            'chat_ai_base_url'      => (string) ($_POST['chat_ai_base_url'] ?? ''),
            'chat_ai_system_prompt' => (string) ($_POST['chat_ai_system_prompt'] ?? ''),
        ]);
        $flashMsg = 'AI Agent settings saved successfully.';
    } elseif ($action === 'create_site') {
        $res = chat_create_site((string) ($_POST['site_name'] ?? ''), (string) ($_POST['domain'] ?? ''), [
            'db_host' => (string) ($_POST['db_host'] ?? ''),
            'db_port' => (int) ($_POST['db_port'] ?? 3306),
            'db_name' => (string) ($_POST['db_name'] ?? ''),
            'db_user' => (string) ($_POST['db_user'] ?? ''),
            'db_pass' => (string) ($_POST['db_pass'] ?? ''),
        ]);
        if (! empty($res['ok'])) {
            $flashMsg = 'External site created, database details saved, and API key generated.';
        } else {
            $flashType = 'error';
            $flashMsg  = (string) ($res['error'] ?? 'Could not create site.');
        }
    } elseif ($action === 'test_site_db') {
        $siteId = (int) ($_POST['site_id'] ?? 0);
        $stmt   = $conn->prepare("SELECT * FROM chat_sites WHERE id = ? LIMIT 1");
        $stmt->execute([$siteId]);
        $siteRow = $stmt->fetch();
        if (! $siteRow) {
            $flashType = 'error';
            $flashMsg  = 'Site not found.';
        } else {
            $res = chat_test_site_db($siteRow);
            $flashType = ! empty($res['ok']) ? 'success' : 'error';
            $flashMsg  = (string) ($res['message'] ?? 'Test failed.');
        }
    } elseif ($action === 'toggle_site') {
        $siteId = (int) ($_POST['site_id'] ?? 0);
        $stmt   = $conn->prepare("SELECT is_active FROM chat_sites WHERE id = ? LIMIT 1");
        $stmt->execute([$siteId]);
        $active = $stmt->fetchColumn();
        if ($active !== false) {
            $conn->prepare("UPDATE chat_sites SET is_active = ? WHERE id = ?")->execute([$active ? 0 : 1, $siteId]);
            $flashMsg = $active ? 'Site deactivated.' : 'Site activated.';
        }
    } elseif ($action === 'delete_site') {
        $siteId = (int) ($_POST['site_id'] ?? 0);
        if ($siteId > 0) {
            chat_delete_site($siteId, $conn);
            $flashMsg = 'Site and its conversations deleted.';
        }
    } elseif ($action === 'reply') {
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $msg    = trim((string) ($_POST['message'] ?? ''));
        $redirectConv = $convId;
        if ($convId > 0 && $msg !== '') {
            if (mb_strlen($msg) > 2000) {
                $msg = mb_substr($msg, 0, 2000);
            }
            chat_add_message($convId, 'admin', $msg, $adminName, $conn);
            chat_mark_read($convId, 'admin', $conn);
            chat_admin_mark_handled($convId, $conn);
            $flashMsg = 'Reply sent. AI is paused for this conversation while you handle it.';
        } else {
            $flashType = 'error';
            $flashMsg  = 'Reply message cannot be empty.';
        }
    } elseif ($action === 'toggle_ai') {
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $paused = (int) ($_POST['ai_paused'] ?? 0) === 1;
        if ($convId > 0) {
            chat_set_ai_paused($convId, $paused, $conn);
            $flashMsg     = $paused ? 'AI paused for this conversation. You are handling it now.' : 'AI resumed for this conversation. AI will reply to the next visitor message.';
            $redirectConv = $convId;
        }
    } elseif ($action === 'set_status') {
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? 'open');
        if ($convId > 0 && in_array($status, ['open', 'closed'], true)) {
            $conn->prepare("UPDATE chat_conversations SET status = ?, updated_at = NOW() WHERE id = ?")->execute([$status, $convId]);
            $flashMsg     = $status === 'closed' ? 'Conversation closed.' : 'Conversation reopened.';
            $redirectConv = $convId;
        }
    } elseif ($action === 'delete_conversation') {
        $convId = (int) ($_POST['conversation_id'] ?? 0);
        if ($convId > 0) {
            chat_delete_conversation($convId, $conn);
            $flashMsg = 'Conversation deleted.';
        }
    }

    if ($flashMsg !== '') {
        $_SESSION['chat_flash'] = ['type' => $flashType, 'message' => $flashMsg];
    } else {
        unset($_SESSION['chat_flash']);
    }
    $qs = $_GET;
    if ($redirectConv > 0) {
        $qs['conversation'] = $redirectConv;
    } else {
        unset($qs['conversation']);
    }
    $redir = ADMIN_URL . '/pages/chat_manager.php' . ($qs !== [] ? '?' . http_build_query($qs) : '');
    header('Location: ' . $redir);
    exit;
}

$flash = $_SESSION['chat_flash'] ?? null;
unset($_SESSION['chat_flash']);

$settings = chat_get_settings(true);
$sites    = chat_sites($conn);
$stats    = chat_stats($conn);

$fSource = trim((string) ($_GET['source'] ?? ''));
$fSite   = (int) ($_GET['site_id'] ?? 0);
$fStatus = trim((string) ($_GET['status'] ?? ''));
$fQ      = trim((string) ($_GET['q'] ?? ''));

$conversations = chat_conversations([
    'source'  => $fSource,
    'site_id' => $fSite,
    'status'  => $fStatus,
    'q'       => $fQ,
    'limit'   => 100,
], $conn);

$activeConvId   = (int) ($_GET['conversation'] ?? 0);
$activeConv     = $activeConvId > 0 ? chat_conversation($activeConvId, $conn) : null;
$activeMessages = [];
$lastMsgId      = 0;

if ($activeConv) {
    chat_mark_read($activeConvId, 'admin', $conn);
    $activeMessages = chat_get_messages($activeConvId, 0, 300, $conn);
    foreach ($activeMessages as $m) {
        if ((int) $m['id'] > $lastMsgId) {
            $lastMsgId = (int) $m['id'];
        }
    }
    $stats = chat_stats($conn);
}

$e = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$filterQuery = http_build_query(array_filter([
    'source'  => $fSource,
    'site_id' => $fSite > 0 ? $fSite : '',
    'status'  => $fStatus,
    'q'       => $fQ,
], static fn ($v) => $v !== '' && $v !== 0));

$cmTabs = [
    'widget'  => ['label' => 'Widget Control', 'icon' => 'fa-sliders'],
    'ai'      => ['label' => 'AI Agent', 'icon' => 'fa-robot'],
    'ai_chat' => ['label' => 'AI Chat', 'icon' => 'fa-comments'],
    'inbox'   => ['label' => 'Inbox', 'icon' => 'fa-inbox'],
    'api'     => ['label' => 'External API', 'icon' => 'fa-plug'],
];
$activeTab = (string) ($_GET['tab'] ?? '');
if (! isset($cmTabs[$activeTab])) {
    $activeTab = $activeConvId > 0 ? 'inbox' : 'widget';
}

$page_title   = 'Chat Manager';
$current_page = 'chat_manager.php';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content chat-manager">
    <style>
        .chat-manager .cm-header { text-align: left; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; display: flex; justify-content: space-between; align-items: flex-end; gap: 1rem; flex-wrap: wrap; }
        .chat-manager .cm-header h1 { font-size: 1.8rem; font-weight: 700; color: var(--text-primary); margin: 0; letter-spacing: -0.5px; }
        .chat-manager .cm-header p { color: var(--text-muted); margin: 0.35rem 0 0; font-size: 0.9rem; }
        .chat-manager .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        .chat-manager .stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.15rem 1.25rem; display: flex; align-items: center; justify-content: space-between; }
        .chat-manager .stat-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.35rem; }
        .chat-manager .stat-value { font-size: 1.65rem; font-weight: 800; color: var(--text-primary); line-height: 1.1; }
        .chat-manager .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.05rem; background: rgba(var(--primary-rgb), 0.14); color: var(--primary-light); }
        .chat-manager .cm-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; padding: 1.35rem 1.4rem; margin-bottom: 1.5rem; }
        .chat-manager .cm-card-title { font-size: 1.05rem; font-weight: 700; color: var(--text-primary); margin: 0 0 0.25rem; display: flex; align-items: center; gap: 0.55rem; }
        .chat-manager .cm-card-sub { color: var(--text-muted); font-size: 0.82rem; margin: 0 0 1.1rem; }
        .chat-manager .cm-flash { padding: 0.85rem 1.1rem; border-radius: 10px; margin-bottom: 1.25rem; font-size: 0.9rem; display: flex; align-items: center; gap: 0.6rem; }
        .chat-manager .cm-flash.success { background: rgba(var(--success-rgb), 0.12); border: 1px solid rgba(var(--success-rgb), 0.3); color: var(--success-light); }
        .chat-manager .cm-human-alert { display: flex; align-items: center; gap: 0.7rem; flex-wrap: wrap; padding: 0.85rem 1.1rem; border-radius: 10px; margin-bottom: 1.25rem; background: rgba(var(--warning-rgb), 0.12); border: 1px solid rgba(var(--warning-rgb), 0.4); color: var(--warning); font-size: 0.88rem; }
        .chat-manager .cm-human-alert i { color: var(--warning); }
        .chat-manager .cm-human-alert a { margin-left: auto; }
        .chat-manager .cm-flash.error { background: rgba(var(--danger-rgb), 0.12); border: 1px solid rgba(var(--danger-rgb), 0.3); color: var(--danger-light); }
        .chat-manager .cm-toggle-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 0.85rem; margin-bottom: 1.25rem; }
        .chat-manager .cm-toggle-card { background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 0.95rem 1rem; display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; }
        .chat-manager .cm-toggle-card strong { display: block; color: var(--text-primary); font-size: 0.92rem; }
        .chat-manager .cm-toggle-card small { color: var(--text-muted); font-size: 0.76rem; }
        .chat-manager .cm-switch { position: relative; display: inline-block; width: 46px; height: 25px; flex: 0 0 auto; }
        .chat-manager .cm-switch input { opacity: 0; width: 0; height: 0; }
        .chat-manager .cm-slider { position: absolute; cursor: pointer; inset: 0; background: #2a3550; border-radius: 999px; transition: 0.2s; }
        .chat-manager .cm-slider::before { content: ""; position: absolute; height: 19px; width: 19px; left: 3px; top: 3px; background: #fff; border-radius: 50%; transition: 0.2s; }
        .chat-manager .cm-switch input:checked + .cm-slider { background: var(--primary); }
        .chat-manager .cm-switch input:checked + .cm-slider::before { transform: translateX(21px); }
        .chat-manager .cm-form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem; }
        .chat-manager .cm-mode-bar { padding: 0.75rem 1rem; margin-bottom: 1.5rem; }
        .chat-manager .cm-mode-bar-row { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
        .chat-manager .cm-mode-bar-info { flex: 1 1 240px; min-width: 0; }
        .chat-manager .cm-mode-bar-title { font-size: 0.92rem; font-weight: 700; color: var(--text-primary); margin: 0 0 2px; display: flex; align-items: center; gap: 0.45rem; }
        .chat-manager .cm-mode-bar-title > i { color: var(--primary-light); }
        .chat-manager .cm-mode-bar-sub { color: var(--text-muted); font-size: 0.76rem; margin: 0; }
        .chat-manager .cm-mode-bar-sub strong { color: var(--text-primary); }
        .chat-manager .cm-mode-bar-form { display: inline-flex; gap: 8px; align-items: center; flex-wrap: wrap; margin-left: auto; }
        .chat-manager .cm-mode-toggle { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 9px; border: 1px solid var(--border-color); background: rgba(255,255,255,0.03); color: var(--text-muted); font-size: 0.78rem; font-weight: 600; font-family: inherit; cursor: pointer; transition: all 0.15s ease; }
        .chat-manager .cm-mode-toggle:hover { border-color: rgba(var(--primary-rgb), 0.4); color: var(--text-primary); }
        .chat-manager .cm-mode-toggle.is-active { background: rgba(var(--primary-rgb), 0.16); border-color: var(--primary); color: #fff; box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.12); }
        .chat-manager .cm-field label { display: block; font-size: 0.78rem; font-weight: 600; color: var(--text-muted); margin-bottom: 0.4rem; text-transform: uppercase; letter-spacing: 0.4px; }
        .chat-manager .cm-field input[type="text"], .chat-manager .cm-field input[type="password"], .chat-manager .cm-field textarea, .chat-manager .cm-field select { width: 100%; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 9px; padding: 0.68rem 0.85rem; color: var(--text-primary); font-size: 0.9rem; font-family: inherit; outline: none; transition: border-color 0.15s ease, box-shadow 0.15s ease; }
        .chat-manager .cm-field input[type="text"]:focus, .chat-manager .cm-field input[type="password"]:focus, .chat-manager .cm-field textarea:focus, .chat-manager .cm-field select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.15); }
        .chat-manager .cm-field input[type="text"], .chat-manager .cm-field input[type="password"], .chat-manager .cm-field select { height: 44px; }
        .chat-manager .cm-field select { appearance: none; -webkit-appearance: none; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%238b93a7' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 0.9rem center; padding-right: 2.2rem; cursor: pointer; }
        .chat-manager .cm-hint { display: block; color: var(--text-muted); font-size: 0.74rem; line-height: 1.45; margin-top: 0.4rem; }
        .chat-manager .cm-hint code { color: #a5b4fc; background: rgba(var(--primary-rgb), 0.12); padding: 0.05rem 0.3rem; border-radius: 4px; font-size: 0.72rem; }
        .chat-manager .cm-input-group { position: relative; display: flex; align-items: center; }
        .chat-manager .cm-input-group input { padding-right: 2.75rem !important; }
        .chat-manager .cm-input-icon-btn { position: absolute; right: 5px; top: 50%; transform: translateY(-50%); width: 34px; height: 34px; border: 0; border-radius: 7px; background: transparent; color: var(--text-muted); cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: background 0.15s ease, color 0.15s ease; }
        .chat-manager .cm-input-icon-btn:hover { background: rgba(var(--primary-rgb), 0.14); color: var(--primary-light); }
        .chat-manager .cm-ai-section { background: rgba(255, 255, 255, 0.015); border: 1px solid var(--border-color); border-radius: 10px; padding: 1rem 1.05rem; margin-bottom: 0.9rem; }
        .chat-manager .cm-ai-section-title { display: flex; align-items: center; gap: 0.45rem; font-size: 0.76rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); margin-bottom: 0.85rem; }
        .chat-manager .cm-ai-section-title i { color: var(--primary-light); font-size: 0.8rem; }
        .chat-manager .cm-ai-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; align-items: start; }
        .chat-manager .cm-ai-grid .cm-field-wide { grid-column: 1 / -1; }
        .chat-manager .cm-ai-model-row { display: flex; align-items: flex-end; gap: 0.7rem; flex-wrap: wrap; }
        .chat-manager .cm-ai-model-row .cm-field { flex: 1 1 260px; min-width: 0; }
        .chat-manager .cm-fetch-btn { height: 44px; padding: 0 1.05rem; white-space: nowrap; flex: 0 0 auto; }
        .chat-manager .cm-ai-status { font-size: 0.78rem; line-height: 1.45; margin-top: 0.55rem; color: var(--text-muted); }
        .chat-manager .cm-ai-status:empty { display: none; }
        .chat-manager .cm-ai-status.is-error { color: var(--danger-light); }
        .chat-manager .cm-ai-status.is-success { color: var(--success-light); }
        .chat-manager .cm-ai-model-select { width: 100%; height: 44px; margin-top: 0.55rem; background-color: var(--bg-input); background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' fill='none' stroke='%238b93a7' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 0.9rem center; border: 1px solid var(--border-color); border-radius: 9px; padding: 0.68rem 2.2rem 0.68rem 0.85rem; color: var(--text-primary); font-size: 0.9rem; font-family: inherit; outline: none; appearance: none; -webkit-appearance: none; cursor: pointer; }
        .chat-manager .cm-ai-model-select:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.15); }
        .chat-manager .cm-form-actions { display: flex; justify-content: flex-start; margin-top: 0.35rem; }
        @media (max-width: 700px) { .chat-manager .cm-ai-grid { grid-template-columns: 1fr; } }
        .chat-manager .cm-field textarea { resize: vertical; min-height: 84px; }
        .chat-manager .cm-color-row { display: flex; align-items: center; gap: 0.6rem; }
        .chat-manager .cm-color-row input[type="color"] { width: 46px; height: 40px; padding: 2px; border: 1px solid var(--border-color); border-radius: 9px; background: var(--bg-input); cursor: pointer; flex: 0 0 auto; }
        .chat-manager .cm-btn { display: inline-flex; align-items: center; gap: 0.45rem; border: 0; border-radius: 9px; padding: 0.68rem 1.15rem; font-size: 0.88rem; font-weight: 600; cursor: pointer; text-decoration: none; transition: transform 0.12s ease, opacity 0.12s ease; font-family: inherit; }
        .chat-manager .cm-btn:hover { transform: translateY(-1px); }
        .chat-manager .cm-btn-primary { background: var(--primary); color: #fff; }
        .chat-manager .cm-btn-soft { background: rgba(var(--primary-rgb), 0.14); color: var(--primary-light); border: 1px solid rgba(var(--primary-rgb), 0.25); }
        .chat-manager .cm-btn-danger { background: rgba(var(--danger-rgb), 0.12); color: var(--danger-light); border: 1px solid rgba(var(--danger-rgb), 0.28); }
        .chat-manager .cm-btn-success { background: rgba(var(--success-rgb), 0.14); color: var(--success-light); border: 1px solid rgba(var(--success-rgb), 0.28); }
        .chat-manager .cm-btn-sm { padding: 0.42rem 0.7rem; font-size: 0.78rem; border-radius: 7px; }
        .chat-manager .cm-filter-form { display: flex; flex-wrap: wrap; gap: 0.65rem; margin-bottom: 1.1rem; align-items: center; }
        .chat-manager .cm-filter-form select, .chat-manager .cm-filter-form input[type="text"] { background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 8px; padding: 0.55rem 0.75rem; color: var(--text-primary); font-size: 0.84rem; font-family: inherit; outline: none; }
        .chat-manager .cm-filter-form input[type="text"] { flex: 1 1 180px; min-width: 150px; }
        .chat-manager .cm-inbox { display: grid; grid-template-columns: 340px minmax(0, 1fr); gap: 1rem; align-items: stretch; }
        .chat-manager .cm-conv-list { background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; overflow-y: auto; max-height: 620px; min-height: 420px; }
        .chat-manager .cm-conv-item { display: block; padding: 0.85rem 0.95rem; border-bottom: 1px solid var(--border-color); text-decoration: none; color: inherit; transition: background 0.14s ease; }
        .chat-manager .cm-conv-item:hover { background: rgba(var(--primary-rgb), 0.07); }
        .chat-manager .cm-conv-item.active { background: rgba(var(--primary-rgb), 0.14); border-left: 3px solid var(--primary); }
        .chat-manager .cm-conv-top { display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; margin-bottom: 0.3rem; }
        .chat-manager .cm-conv-name { font-size: 0.88rem; font-weight: 700; color: var(--text-primary); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .chat-manager .cm-conv-time { font-size: 0.7rem; color: var(--text-muted); white-space: nowrap; flex: 0 0 auto; }
        .chat-manager .cm-conv-preview { font-size: 0.78rem; color: var(--text-muted); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-bottom: 0.4rem; }
        .chat-manager .cm-conv-meta { display: flex; align-items: center; gap: 0.4rem; flex-wrap: wrap; }
        .chat-manager .cm-badge { display: inline-flex; align-items: center; gap: 0.3rem; padding: 0.16rem 0.5rem; border-radius: 999px; font-size: 0.67rem; font-weight: 700; letter-spacing: 0.2px; text-transform: uppercase; }
        .chat-manager .cm-badge.frontend { background: rgba(56, 189, 248, 0.14); color: #7dd3fc; }
        .chat-manager .cm-badge.user { background: rgba(16, 185, 129, 0.14); color: #6ee7b7; }
        .chat-manager .cm-badge.admin { background: rgba(139, 92, 246, 0.16); color: #c4b5fd; }
        .chat-manager .cm-badge.external { background: rgba(245, 158, 11, 0.14); color: #fcd34d; }
        .chat-manager .cm-badge.open { background: rgba(16, 185, 129, 0.14); color: #6ee7b7; }
        .chat-manager .cm-badge.closed { background: rgba(148, 163, 184, 0.14); color: #cbd5e1; }
        .chat-manager .cm-unread { background: var(--danger); color: #fff; border-radius: 999px; font-size: 0.68rem; font-weight: 700; padding: 0.12rem 0.45rem; min-width: 20px; text-align: center; }
        .chat-manager .cm-empty-list { padding: 2.5rem 1rem; text-align: center; color: var(--text-muted); font-size: 0.86rem; }
        .chat-manager .cm-thread { background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; display: flex; flex-direction: column; min-height: 420px; max-height: 620px; overflow: hidden; }
        .chat-manager .cm-thread-head { padding: 0.9rem 1.1rem; border-bottom: 1px solid var(--border-color); display: flex; align-items: center; justify-content: space-between; gap: 0.75rem; flex-wrap: wrap; background: rgba(255,255,255,0.02); }
        .chat-manager .cm-thread-title { font-size: 0.95rem; font-weight: 700; color: var(--text-primary); display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
        .chat-manager .cm-thread-sub { font-size: 0.75rem; color: var(--text-muted); margin-top: 0.2rem; word-break: break-all; }
        .chat-manager .cm-handover-note { margin-top: 0.5rem; padding: 0.5rem 0.7rem; border-radius: 8px; background: rgba(245, 158, 11, 0.1); border: 1px solid rgba(245, 158, 11, 0.28); color: #fcd34d; font-size: 0.78rem; line-height: 1.45; white-space: pre-wrap; word-break: break-word; }
        .chat-manager .cm-thread-actions { display: flex; align-items: center; gap: 0.45rem; flex-wrap: wrap; }
        .chat-manager .cm-thread-actions form { margin: 0; }
        .chat-manager .cm-messages { flex: 1 1 auto; overflow-y: auto; padding: 1rem 1.1rem; display: flex; flex-direction: column; gap: 0.65rem; }
        .chat-manager .cm-msg { max-width: 78%; padding: 0.68rem 0.9rem; border-radius: 12px; font-size: 0.87rem; line-height: 1.5; white-space: pre-wrap; word-break: break-word; overflow-wrap: anywhere; }
        .chat-manager .cm-msg.visitor { align-self: flex-start; background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-primary); border-top-left-radius: 4px; }
        .chat-manager .cm-msg.admin { align-self: flex-end; background: var(--primary); color: #fff; border-top-right-radius: 4px; }
        .chat-manager .cm-msg-meta { font-size: 0.66rem; opacity: 0.7; margin-top: 0.28rem; display: block; }
        .chat-manager .cm-msg a, .chat-manager .cm-aichat-msg a { color: #93c5fd; text-decoration: underline; word-break: break-all; }
        .chat-manager .cm-msg.admin a { color: #e0f2fe; }
        .chat-manager .cm-reply-form { display: flex; gap: 0.6rem; padding: 0.85rem 1.1rem; border-top: 1px solid var(--border-color); background: rgba(255,255,255,0.02); align-items: flex-end; }
        .chat-manager .cm-reply-form textarea { flex: 1 1 auto; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 9px; padding: 0.65rem 0.85rem; color: var(--text-primary); font-size: 0.88rem; font-family: inherit; resize: none; min-height: 44px; max-height: 130px; outline: none; }
        .chat-manager .cm-reply-form textarea:focus { border-color: var(--primary); }
        .chat-manager .cm-thread-empty { flex: 1 1 auto; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.5rem; color: var(--text-muted); padding: 2rem; text-align: center; }
        .chat-manager .cm-thread-empty i { font-size: 2rem; opacity: 0.35; }
        .chat-manager .cm-site-form { display: flex; flex-wrap: wrap; gap: 0.7rem; align-items: flex-end; margin-bottom: 1.1rem; }
        .chat-manager .cm-site-form .cm-field { flex: 1 1 200px; }
        .chat-manager .cm-key { font-family: Consolas, Monaco, monospace; font-size: 0.76rem; color: #a5b4fc; background: rgba(var(--primary-rgb), 0.1); padding: 0.25rem 0.45rem; border-radius: 5px; word-break: break-all; }
        .chat-manager .cm-code { background: #060a14; border: 1px solid var(--border-color); border-radius: 9px; padding: 0.9rem 1rem; font-family: Consolas, Monaco, monospace; font-size: 0.78rem; color: #cbd5e1; white-space: pre-wrap; word-break: break-all; margin: 0 0 0.75rem; position: relative; }
        .chat-manager .cm-api-list { display: grid; gap: 0.7rem; }
        .chat-manager .cm-api-item { background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 9px; padding: 0.75rem 0.9rem; }
        .chat-manager .cm-api-item code { color: #7dd3fc; font-size: 0.8rem; }
        .chat-manager .cm-api-item p { margin: 0.35rem 0 0; color: var(--text-muted); font-size: 0.8rem; }
        .chat-manager .cm-inline-actions { display: flex; gap: 0.4rem; flex-wrap: wrap; }
        .chat-manager .cm-table { width: 100%; border-collapse: collapse; }
        .chat-manager .cm-table th, .chat-manager .cm-table td { padding: 0.75rem 0.8rem; border-bottom: 1px solid var(--border-color); text-align: left; font-size: 0.84rem; color: var(--text-primary); vertical-align: middle; }
        .chat-manager .cm-table th { color: var(--text-muted); font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .chat-manager .cm-tabs { display: flex; gap: 0.5rem; flex-wrap: wrap; margin: 0 0 1.25rem; padding: 0.4rem; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; }
        .chat-manager .cm-tab { display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.65rem 1rem; border-radius: 9px; font-size: 0.86rem; font-weight: 600; color: var(--text-muted); text-decoration: none; border: 1px solid transparent; transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease; }
        .chat-manager .cm-tab:hover { color: var(--text-primary); background: rgba(255, 255, 255, 0.04); }
        .chat-manager .cm-tab.is-active { color: #fff; background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.9), rgba(var(--primary-rgb), 0.65)); border-color: rgba(var(--primary-rgb), 0.7); box-shadow: 0 4px 14px rgba(var(--primary-rgb), 0.22); }
        .chat-manager .cm-tab-count { background: rgba(255, 255, 255, 0.16); border-radius: 999px; padding: 0.05rem 0.45rem; font-size: 0.72rem; font-weight: 700; line-height: 1.4; }
        .chat-manager .cm-tab.is-active .cm-tab-count { background: rgba(0, 0, 0, 0.25); }
        .chat-manager .cm-panel[hidden] { display: none !important; }
        .chat-manager .cm-aichat { display: flex; flex-direction: column; gap: 0.75rem; }
        .chat-manager .cm-aichat-messages { background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 10px; padding: 1rem; min-height: 360px; max-height: 520px; overflow-y: auto; display: flex; flex-direction: column; gap: 0.65rem; }
        .chat-manager .cm-aichat-empty { margin: auto; text-align: center; color: var(--text-muted); font-size: 0.86rem; max-width: 440px; line-height: 1.55; display: flex; flex-direction: column; align-items: center; gap: 0.5rem; }
        .chat-manager .cm-aichat-empty i { font-size: 1.8rem; opacity: 0.4; }
        .chat-manager .cm-aichat-msg { max-width: 82%; padding: 0.7rem 0.95rem; border-radius: 12px; font-size: 0.88rem; line-height: 1.55; white-space: pre-wrap; word-break: break-word; overflow-wrap: anywhere; }
        .chat-manager .cm-aichat-msg.user { align-self: flex-end; background: var(--primary); color: #fff; border-top-right-radius: 4px; }
        .chat-manager .cm-aichat-msg.assistant { align-self: flex-start; background: var(--bg-card); border: 1px solid var(--border-color); color: var(--text-primary); border-top-left-radius: 4px; }
        .chat-manager .cm-aichat-msg.error { align-self: center; background: rgba(var(--danger-rgb), 0.12); border: 1px solid rgba(var(--danger-rgb), 0.3); color: var(--danger-light); font-size: 0.8rem; max-width: 92%; text-align: center; }
        .chat-manager .cm-aichat-msg-meta { display: block; font-size: 0.66rem; opacity: 0.7; margin-top: 0.3rem; }
        .chat-manager .cm-aichat-typing { align-self: flex-start; display: inline-flex; gap: 4px; padding: 0.75rem 0.95rem; background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 12px; border-top-left-radius: 4px; }
        .chat-manager .cm-aichat-typing span { width: 6px; height: 6px; border-radius: 50%; background: var(--text-muted); animation: cmAiBlink 1.2s infinite ease-in-out; }
        .chat-manager .cm-aichat-typing span:nth-child(2) { animation-delay: 0.18s; }
        .chat-manager .cm-aichat-typing span:nth-child(3) { animation-delay: 0.36s; }
        @keyframes cmAiBlink { 0%, 80%, 100% { opacity: 0.25; } 40% { opacity: 1; } }
        .chat-manager .cm-aichat-suggest { display: flex; flex-wrap: wrap; gap: 0.5rem; }
        .chat-manager .cm-aichat-chip { background: rgba(var(--primary-rgb), 0.1); border: 1px solid rgba(var(--primary-rgb), 0.25); color: var(--primary-light); border-radius: 999px; padding: 0.4rem 0.75rem; font-size: 0.78rem; font-family: inherit; cursor: pointer; transition: background 0.15s ease; }
        .chat-manager .cm-aichat-chip:hover { background: rgba(var(--primary-rgb), 0.2); }
        .chat-manager .cm-aichat-form { display: flex; gap: 0.55rem; align-items: flex-end; }
        .chat-manager .cm-aichat-form textarea { flex: 1 1 auto; min-height: 44px; max-height: 130px; resize: none; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 9px; padding: 0.65rem 0.85rem; color: var(--text-primary); font-size: 0.9rem; font-family: inherit; outline: none; }
        .chat-manager .cm-aichat-form textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(var(--primary-rgb), 0.15); }
        @media (max-width: 900px) {
            .chat-manager .cm-inbox { grid-template-columns: 1fr; }
            .chat-manager .cm-conv-list { max-height: 300px; min-height: 0; }
            .chat-manager .cm-thread { max-height: 560px; }
        }
    </style>

    <div class="cm-header">
        <div>
            <h1>Chat Manager</h1>
            <p>Control the chat widget for frontend, user panel and admin panel — and manage messages from connected external websites.</p>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="cm-flash <?php echo $flash['type'] === 'error' ? 'error' : 'success'; ?>">
            <i class="fas <?php echo $flash['type'] === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'; ?>"></i>
            <span><?php echo $e($flash['message']); ?></span>
        </div>
    <?php endif; ?>

    <?php if ((int) ($stats['needs_human'] ?? 0) > 0): ?>
        <div class="cm-human-alert">
            <i class="fas fa-bell"></i>
            <span><strong>Human support requested:</strong> <?php echo (int) $stats['needs_human']; ?> conversation(s) waiting for an admin reply.</span>
            <a href="<?php echo ADMIN_URL; ?>/pages/chat_manager.php?tab=inbox" class="cm-btn cm-btn-primary cm-btn-sm"><i class="fas fa-inbox"></i> Open Inbox</a>
        </div>
    <?php endif; ?>

    <?php $chatMode = chat_get_mode(); ?>
    <div class="cm-card cm-mode-bar" id="cmModeCard">
        <div class="cm-mode-bar-row">
            <div class="cm-mode-bar-info">
                <h2 class="cm-mode-bar-title"><i class="fas fa-toggle-on"></i> Chat Mode</h2>
                <p class="cm-mode-bar-sub">Current mode: <strong><?php echo $chatMode === 'ai' ? 'AI Mode' : 'Admin Mode'; ?></strong> — <?php echo $chatMode === 'ai' ? 'AI handles all conversations, including human support requests.' : 'AI + Admin both active; human support requests notify admin.'; ?></p>
            </div>
            <form method="post" action="" class="cm-mode-bar-form">
                <input type="hidden" name="action" value="save_chat_mode">
                <button type="submit" name="chat_mode" value="ai" class="cm-mode-toggle <?php echo $chatMode === 'ai' ? 'is-active' : ''; ?>" title="AI handles all conversations, including human support requests" aria-pressed="<?php echo $chatMode === 'ai' ? 'true' : 'false'; ?>">
                    <i class="fas fa-robot"></i> AI Mode
                </button>
                <button type="submit" name="chat_mode" value="admin" class="cm-mode-toggle <?php echo $chatMode === 'admin' ? 'is-active' : ''; ?>" title="AI + Admin both active; human support requests notify admin" aria-pressed="<?php echo $chatMode === 'admin' ? 'true' : 'false'; ?>">
                    <i class="fas fa-user-shield"></i> Admin Mode
                </button>
            </form>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Conversations</div>
                <div class="stat-value"><?php echo (int) $stats['total']; ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-comments"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Open Conversations</div>
                <div class="stat-value"><?php echo (int) $stats['open']; ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-envelope-open-text"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Unread Messages</div>
                <div class="stat-value"><?php echo (int) $stats['unread']; ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-bell"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Connected Sites</div>
                <div class="stat-value"><?php echo (int) $stats['sites']; ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-globe"></i></div>
        </div>
    </div>

    <nav class="cm-tabs" role="tablist" aria-label="Chat Manager sections">
        <?php foreach ($cmTabs as $tabKey => $tab): ?>
            <?php $tabUrl = ADMIN_URL . '/pages/chat_manager.php?' . http_build_query(array_merge($_GET, ['tab' => $tabKey])); ?>
            <a href="<?php echo $e($tabUrl); ?>" class="cm-tab <?php echo $activeTab === $tabKey ? 'is-active' : ''; ?>" data-cm-tab="<?php echo $e($tabKey); ?>" role="tab" aria-selected="<?php echo $activeTab === $tabKey ? 'true' : 'false'; ?>">
                <i class="fas <?php echo $e($tab['icon']); ?>"></i>
                <span><?php echo $e($tab['label']); ?></span>
                <?php if ($tabKey === 'inbox' && (int) $stats['unread'] > 0): ?>
                    <span class="cm-tab-count"><?php echo (int) $stats['unread']; ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Widget Control -->
    <div class="cm-card cm-panel" data-cm-panel="widget"<?php echo $activeTab !== 'widget' ? ' hidden' : ''; ?>>
        <h2 class="cm-card-title"><i class="fas fa-sliders"></i> Widget Control</h2>
        <p class="cm-card-sub">Turn the chat widget on or off for each area and customize how it looks.</p>

        <form method="post" action="">
            <input type="hidden" name="action" value="save_settings">

            <div class="cm-toggle-grid">
                <div class="cm-toggle-card">
                    <div>
                        <strong>Frontend Website</strong>
                        <small>Public website chat widget</small>
                    </div>
                    <label class="cm-switch">
                        <input type="checkbox" name="chat_enabled_frontend" value="1" <?php echo ($settings['chat_enabled_frontend'] ?? '1') === '1' ? 'checked' : ''; ?>>
                        <span class="cm-slider"></span>
                    </label>
                </div>
                <div class="cm-toggle-card">
                    <div>
                        <strong>User Panel</strong>
                        <small>Logged-in customer panel</small>
                    </div>
                    <label class="cm-switch">
                        <input type="checkbox" name="chat_enabled_user" value="1" <?php echo ($settings['chat_enabled_user'] ?? '1') === '1' ? 'checked' : ''; ?>>
                        <span class="cm-slider"></span>
                    </label>
                </div>
                <div class="cm-toggle-card">
                    <div>
                        <strong>Admin Panel</strong>
                        <small>Admin dashboard pages</small>
                    </div>
                    <label class="cm-switch">
                        <input type="checkbox" name="chat_enabled_admin" value="1" <?php echo ($settings['chat_enabled_admin'] ?? '1') === '1' ? 'checked' : ''; ?>>
                        <span class="cm-slider"></span>
                    </label>
                </div>
                <div class="cm-toggle-card">
                    <div>
                        <strong>External Sites API</strong>
                        <small>Connected external websites</small>
                    </div>
                    <label class="cm-switch">
                        <input type="checkbox" name="chat_enabled_external" value="1" <?php echo ($settings['chat_enabled_external'] ?? '1') === '1' ? 'checked' : ''; ?>>
                        <span class="cm-slider"></span>
                    </label>
                </div>
            </div>

            <div class="cm-form-grid">
                <div class="cm-field">
                    <label for="chat_widget_title">Widget Title</label>
                    <input type="text" id="chat_widget_title" name="chat_widget_title" value="<?php echo $e($settings['chat_widget_title'] ?? 'AI Assistant'); ?>" maxlength="150">
                </div>
                <div class="cm-field">
                    <label for="chat_assistant_name">Assistant Name</label>
                    <input type="text" id="chat_assistant_name" name="chat_assistant_name" value="<?php echo $e($settings['chat_assistant_name'] ?? 'AI Assistant'); ?>" maxlength="150">
                </div>
                <div class="cm-field">
                    <label for="chat_placeholder">Input Placeholder</label>
                    <input type="text" id="chat_placeholder" name="chat_placeholder" value="<?php echo $e($settings['chat_placeholder'] ?? 'এখানে লিখুন...'); ?>" maxlength="150">
                </div>
                <div class="cm-field">
                    <label for="chat_primary_color">Primary Color</label>
                    <div class="cm-color-row">
                        <input type="color" id="chat_primary_color_picker" value="<?php echo $e($settings['chat_primary_color'] ?? '#6c5ce7'); ?>" oninput="document.getElementById('chat_primary_color').value = this.value">
                        <input type="text" id="chat_primary_color" name="chat_primary_color" value="<?php echo $e($settings['chat_primary_color'] ?? '#6c5ce7'); ?>" pattern="^#[0-9a-fA-F]{6}$" maxlength="7" oninput="if (/^#[0-9a-fA-F]{6}$/.test(this.value)) document.getElementById('chat_primary_color_picker').value = this.value">
                    </div>
                </div>
            </div>

            <div class="cm-field" style="margin-bottom: 1.15rem;">
                <label for="chat_welcome_message">Welcome Message</label>
                <textarea id="chat_welcome_message" name="chat_welcome_message" maxlength="1000"><?php echo $e($settings['chat_welcome_message'] ?? ''); ?></textarea>
            </div>

            <button type="submit" class="cm-btn cm-btn-primary"><i class="fas fa-floppy-disk"></i> Save Settings</button>
        </form>
    </div>

    <!-- AI Agent Settings -->
    <?php
    $aiCfg       = chat_ai_config();
    $aiEnabled   = chat_ai_is_enabled();
    $aiKeySet    = $aiCfg['api_key'] !== '';
    $aiProviders = [
        'gemini'     => 'Google Gemini',
        'openai'     => 'OpenAI',
        'openrouter' => 'OpenRouter',
        'groq'       => 'Groq',
        'custom'     => 'Custom (OpenAI-compatible)',
    ];
    $aiBasePlaceholders = [
        'gemini'     => 'Default: Google Gemini API',
        'openai'     => 'Default: https://api.openai.com/v1',
        'openrouter' => 'Default: https://openrouter.ai/api/v1',
        'groq'       => 'Default: https://api.groq.com/openai/v1',
        'custom'     => 'Required: e.g. https://api.example.com/v1',
    ];
    ?>
    <div class="cm-card cm-panel" id="cmAiCard" data-cm-panel="ai"<?php echo $activeTab !== 'ai' ? ' hidden' : ''; ?>>
        <h2 class="cm-card-title">
            <i class="fas fa-robot"></i> AI Agent (Third-Party API)
            <?php if ($aiEnabled && $aiKeySet): ?>
                <span class="cm-badge open" style="margin-left:0.4rem;">AI Active</span>
            <?php else: ?>
                <span class="cm-badge closed" style="margin-left:0.4rem;">Not Configured</span>
            <?php endif; ?>
        </h2>
        <p class="cm-card-sub">Connect a third-party AI provider (Gemini, OpenAI, OpenRouter, Groq or any OpenAI-compatible API). Once an API key and model are saved, the AI agent replies automatically to new visitor messages. If you reply manually to a conversation, AI pauses for that conversation until you resume it. Live database knowledge (services, tools, SaaS, pages, team, schema and scoped orders) is automatically attached to every AI reply.</p>

        <form method="post" action="" id="cmAiForm">
            <input type="hidden" name="action" value="save_ai_settings">

            <div class="cm-ai-section">
                <div class="cm-ai-section-title"><i class="fas fa-plug"></i> Connection</div>
                <div class="cm-ai-grid">
                    <div class="cm-field">
                        <label for="chat_ai_provider">AI Provider</label>
                        <select id="chat_ai_provider" name="chat_ai_provider">
                            <?php foreach ($aiProviders as $pKey => $pLabel): ?>
                                <option value="<?php echo $e($pKey); ?>" <?php echo ($aiCfg['provider'] ?? 'gemini') === $pKey ? 'selected' : ''; ?>><?php echo $e($pLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="cm-hint">Select the AI service that will generate replies.</small>
                    </div>
                    <div class="cm-field">
                        <label for="chat_ai_api_key">API Key</label>
                        <div class="cm-input-group">
                            <input type="password" id="chat_ai_api_key" name="chat_ai_api_key" value="<?php echo $e($aiCfg['api_key'] ?? ''); ?>" placeholder="Enter your AI provider API key" autocomplete="off">
                            <button type="button" class="cm-input-icon-btn" id="cmToggleKeyBtn" title="Show / hide API key" aria-label="Show / hide API key"><i class="fas fa-eye"></i></button>
                        </div>
                        <small class="cm-hint">For Gemini, if left blank the existing <code>gemini_api_key</code> from General Settings will be used as fallback.</small>
                    </div>
                    <div class="cm-field cm-field-wide">
                        <label for="chat_ai_base_url">API Base URL <span style="text-transform:none; font-weight:500; opacity:0.8;">(optional)</span></label>
                        <input type="text" id="chat_ai_base_url" name="chat_ai_base_url" value="<?php echo $e($aiCfg['base_url'] ?? ''); ?>" placeholder="<?php echo $e($aiBasePlaceholders[$aiCfg['provider'] ?? 'gemini'] ?? 'https://api.openai.com/v1'); ?>">
                        <small class="cm-hint">Leave blank to use the provider default. Required for Custom (OpenAI-compatible) endpoints.</small>
                    </div>
                </div>
            </div>

            <div class="cm-ai-section">
                <div class="cm-ai-section-title"><i class="fas fa-microchip"></i> Model</div>
                <div class="cm-ai-model-row">
                    <div class="cm-field">
                        <label for="chat_ai_model">AI Model</label>
                        <input type="text" id="chat_ai_model" name="chat_ai_model" value="<?php echo $e($aiCfg['model'] ?? ''); ?>" placeholder="e.g. gemini-2.0-flash">
                    </div>
                    <button type="button" class="cm-btn cm-btn-soft cm-fetch-btn" id="cmFetchModelsBtn"><i class="fas fa-rotate"></i> Fetch Models</button>
                </div>
                <div id="cmAiModelStatus" class="cm-ai-status"></div>
                <select id="cmAiModelSelect" class="cm-ai-model-select" style="display:none;" aria-label="Available AI models"></select>
            </div>

            <div class="cm-ai-section">
                <div class="cm-ai-section-title"><i class="fas fa-message"></i> System Prompt (AI Instructions)</div>
                <div class="cm-field">
                    <textarea id="chat_ai_system_prompt" name="chat_ai_system_prompt" maxlength="2000" style="min-height:110px;"><?php echo $e($aiCfg['system_prompt'] ?? ''); ?></textarea>
                    <small class="cm-hint">Live database knowledge is automatically appended to these instructions for every reply. Admin AI chat can see all orders; user panel AI sees only that user's orders; guest visitors must provide Order ID + email.</small>
                </div>
            </div>

            <div class="cm-form-actions">
                <button type="submit" class="cm-btn cm-btn-primary"><i class="fas fa-floppy-disk"></i> Save AI Settings</button>
            </div>
        </form>
    </div>

    <!-- Admin AI Chat -->
    <div class="cm-card cm-panel" data-cm-panel="ai_chat"<?php echo $activeTab !== 'ai_chat' ? ' hidden' : ''; ?>>
        <h2 class="cm-card-title">
            <i class="fas fa-comments"></i> AI Chat (Admin)
            <span class="cm-badge open" style="margin-left:0.4rem;">Live Database</span>
        </h2>
        <p class="cm-card-sub">Ask the AI anything about your live database — services, tools, SaaS products, orders, customers, settings and more. Admin AI chat can see all orders and live data. AI answers only; it cannot change data.</p>

        <div class="cm-aichat" id="cmAdminAiChat">
            <div class="cm-aichat-messages" id="cmAiChatMessages">
                <div class="cm-aichat-empty" id="cmAiChatEmpty">
                    <i class="fas fa-robot"></i>
                    <span>Ask a question about your live database. For example: "সব অর্ডারের অবস্থা কী?" or "What services do you offer?"</span>
                </div>
            </div>
            <div class="cm-aichat-suggest" id="cmAiChatSuggest">
                <button type="button" class="cm-aichat-chip" data-cm-ai-prompt="সব অর্ডারের অবস্থা ও ডিটেইলস বলো">All orders status</button>
                <button type="button" class="cm-aichat-chip" data-cm-ai-prompt="সার্ভিস ও প্রাইসিংয়ের তালিকা দাও">Services &amp; pricing</button>
                <button type="button" class="cm-aichat-chip" data-cm-ai-prompt="কতগুলো টুল ও SaaS সার্ভিস আছে? তালিকা দাও">Tools &amp; SaaS list</button>
            </div>
            <form class="cm-aichat-form" id="cmAiChatForm" autocomplete="off">
                <textarea id="cmAiChatInput" rows="1" placeholder="Ask AI about orders, services, database..." maxlength="2000"></textarea>
                <button type="submit" class="cm-btn cm-btn-primary" id="cmAiChatSend"><i class="fas fa-paper-plane"></i> Send</button>
                <button type="button" class="cm-btn cm-btn-soft" id="cmAiChatClear" title="Clear conversation"><i class="fas fa-trash"></i></button>
            </form>
        </div>
    </div>

    <!-- Inbox -->
    <div class="cm-card cm-panel" data-cm-panel="inbox"<?php echo $activeTab !== 'inbox' ? ' hidden' : ''; ?>>
        <h2 class="cm-card-title"><i class="fas fa-inbox"></i> Conversations Inbox</h2>
        <p class="cm-card-sub">All messages from the frontend, user panel, admin panel and connected external websites appear here.</p>

        <form method="get" action="" class="cm-filter-form">
            <input type="hidden" name="tab" value="inbox">
            <select name="source">
                <option value="">All Sources</option>
                <option value="frontend" <?php echo $fSource === 'frontend' ? 'selected' : ''; ?>>Frontend</option>
                <option value="user" <?php echo $fSource === 'user' ? 'selected' : ''; ?>>User Panel</option>
                <option value="admin" <?php echo $fSource === 'admin' ? 'selected' : ''; ?>>Admin Panel</option>
                <option value="external" <?php echo $fSource === 'external' ? 'selected' : ''; ?>>External Site</option>
            </select>
            <select name="site_id">
                <option value="0">All External Sites</option>
                <?php foreach ($sites as $site): ?>
                    <option value="<?php echo (int) $site['id']; ?>" <?php echo $fSite === (int) $site['id'] ? 'selected' : ''; ?>><?php echo $e($site['site_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <option value="open" <?php echo $fStatus === 'open' ? 'selected' : ''; ?>>Open</option>
                <option value="closed" <?php echo $fStatus === 'closed' ? 'selected' : ''; ?>>Closed</option>
            </select>
            <input type="text" name="q" value="<?php echo $e($fQ); ?>" placeholder="Search name, email, message...">
            <button type="submit" class="cm-btn cm-btn-soft cm-btn-sm"><i class="fas fa-filter"></i> Filter</button>
            <?php if ($filterQuery !== ''): ?>
                <a href="<?php echo ADMIN_URL; ?>/pages/chat_manager.php?tab=inbox" class="cm-btn cm-btn-soft cm-btn-sm"><i class="fas fa-rotate-left"></i> Reset</a>
            <?php endif; ?>
        </form>

        <div class="cm-inbox">
            <div class="cm-conv-list">
                <?php if ($conversations === []): ?>
                    <div class="cm-empty-list">No conversations found.</div>
                <?php else: ?>
                    <?php foreach ($conversations as $conv): ?>
                        <?php
                        $convName = trim((string) ($conv['visitor_name'] ?? ''));
                        if ($convName === '') {
                            $convName = 'Visitor';
                        }
                        $initial = strtoupper(mb_substr($convName, 0, 1));
                        $convUrl = ADMIN_URL . '/pages/chat_manager.php?' . http_build_query(array_filter([
                            'tab'          => 'inbox',
                            'conversation' => $conv['id'],
                            'source'       => $fSource,
                            'site_id'      => $fSite > 0 ? $fSite : '',
                            'status'       => $fStatus,
                            'q'            => $fQ,
                        ], static fn ($v) => $v !== '' && $v !== 0));
                        ?>
                        <a href="<?php echo $e($convUrl); ?>" class="cm-conv-item <?php echo $activeConvId === (int) $conv['id'] ? 'active' : ''; ?>">
                            <div class="cm-conv-top">
                                <span class="cm-conv-name"><?php echo $e($convName); ?></span>
                                <span class="cm-conv-time"><?php echo $e($conv['last_time'] ?: $conv['last_date']); ?></span>
                            </div>
                            <div class="cm-conv-preview"><?php echo $e($conv['last_message'] !== '' ? $conv['last_message'] : 'No messages yet'); ?></div>
                            <div class="cm-conv-meta">
                                <span class="cm-badge <?php echo $e($conv['source']); ?>"><?php echo $e($conv['source_label']); ?></span>
                                <?php if ($conv['source'] === 'external' && ! empty($conv['site_name'])): ?>
                                    <span class="cm-badge external" style="text-transform:none;"><?php echo $e($conv['site_name']); ?></span>
                                <?php endif; ?>
                                <span class="cm-badge <?php echo $e($conv['status']); ?>"><?php echo $e($conv['status']); ?></span>
                                <?php if (! empty($conv['needs_human'])): ?>
                                    <span class="cm-badge external">Human Requested</span>
                                <?php endif; ?>
                                <?php if (! empty($conv['ai_paused'])): ?>
                                    <span class="cm-badge closed">AI Paused</span>
                                <?php endif; ?>
                                <?php if ((int) $conv['unread_admin'] > 0): ?>
                                    <span class="cm-unread"><?php echo (int) $conv['unread_admin']; ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <div class="cm-thread">
                <?php if ($activeConv): ?>
                    <?php
                    $acName = trim((string) ($activeConv['visitor_name'] ?? ''));
                    if ($acName === '') {
                        $acName = 'Visitor';
                    }
                    ?>
                    <div class="cm-thread-head">
                        <div>
                            <div class="cm-thread-title">
                                <span><?php echo $e($acName); ?></span>
                                <span class="cm-badge <?php echo $e($activeConv['source']); ?>"><?php echo $e(chat_source_label((string) $activeConv['source'])); ?></span>
                                <?php if (! empty($activeConv['site_name'])): ?>
                                    <span class="cm-badge external" style="text-transform:none;"><?php echo $e($activeConv['site_name']); ?></span>
                                <?php endif; ?>
                                <span class="cm-badge <?php echo $e($activeConv['status']); ?>" id="cmStatusBadge"><?php echo $e($activeConv['status']); ?></span>
                                <?php if (! empty($activeConv['needs_human'])): ?>
                                    <span class="cm-badge external">Human Requested</span>
                                <?php endif; ?>
                                <?php if (! empty($activeConv['ai_paused'])): ?>
                                    <span class="cm-badge closed">AI Paused</span>
                                <?php endif; ?>
                            </div>
                            <div class="cm-thread-sub">
                                <?php if (! empty($activeConv['visitor_email'])): ?>Email: <?php echo $e($activeConv['visitor_email']); ?> &middot; <?php endif; ?>
                                <?php if (! empty($activeConv['ip_address'])): ?>IP: <?php echo $e($activeConv['ip_address']); ?> &middot; <?php endif; ?>
                                Key: <?php echo $e($activeConv['visitor_key']); ?>
                                <?php if (! empty($activeConv['page_url'])): ?><br>Page: <?php echo $e($activeConv['page_url']); ?><?php endif; ?>
                            </div>
                            <?php if (! empty($activeConv['handover_summary'])): ?>
                                <div class="cm-handover-note"><strong>Human handover details:</strong> <?php echo $e($activeConv['handover_summary']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="cm-thread-actions">
                            <form method="post" action="">
                                <input type="hidden" name="action" value="toggle_ai">
                                <input type="hidden" name="conversation_id" value="<?php echo (int) $activeConv['id']; ?>">
                                <input type="hidden" name="ai_paused" value="<?php echo ! empty($activeConv['ai_paused']) ? '0' : '1'; ?>">
                                <button type="submit" class="cm-btn cm-btn-soft cm-btn-sm" title="When AI is paused, AI will not reply to this conversation until you resume it.">
                                    <i class="fas <?php echo ! empty($activeConv['ai_paused']) ? 'fa-play' : 'fa-pause'; ?>"></i>
                                    <?php echo ! empty($activeConv['ai_paused']) ? 'Resume AI' : 'Pause AI'; ?>
                                </button>
                            </form>
                            <form method="post" action="">
                                <input type="hidden" name="action" value="set_status">
                                <input type="hidden" name="conversation_id" value="<?php echo (int) $activeConv['id']; ?>">
                                <input type="hidden" name="status" value="<?php echo $activeConv['status'] === 'closed' ? 'open' : 'closed'; ?>">
                                <button type="submit" class="cm-btn cm-btn-soft cm-btn-sm">
                                    <i class="fas <?php echo $activeConv['status'] === 'closed' ? 'fa-lock-open' : 'fa-lock'; ?>"></i>
                                    <?php echo $activeConv['status'] === 'closed' ? 'Reopen' : 'Close'; ?>
                                </button>
                            </form>
                            <form method="post" action="" onsubmit="return confirm('Delete this conversation and all its messages?');">
                                <input type="hidden" name="action" value="delete_conversation">
                                <input type="hidden" name="conversation_id" value="<?php echo (int) $activeConv['id']; ?>">
                                <button type="submit" class="cm-btn cm-btn-danger cm-btn-sm"><i class="fas fa-trash"></i> Delete</button>
                            </form>
                        </div>
                    </div>

                    <div class="cm-messages" id="cmMessages">
                        <?php if ($activeMessages === []): ?>
                            <div class="cm-thread-empty" style="border:0; padding:1.5rem;">
                                <i class="fas fa-comment-dots"></i>
                                <span>No messages in this conversation yet.</span>
                            </div>
                        <?php else: ?>
                            <?php foreach ($activeMessages as $m): ?>
                                <div class="cm-msg <?php echo $m['sender'] === 'visitor' ? 'visitor' : 'admin'; ?>" data-msg-id="<?php echo (int) $m['id']; ?>">
                                    <?php echo chat_linkify_html((string) $m['message']); ?>
                                    <span class="cm-msg-meta"><?php echo $e($m['sender'] === 'visitor' ? ($m['sender_name'] ?: 'Visitor') : 'Admin'); ?> &middot; <?php echo $e($m['time']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <form method="post" action="" class="cm-reply-form" id="cmReplyForm">
                        <input type="hidden" name="action" value="reply">
                        <input type="hidden" name="conversation_id" value="<?php echo (int) $activeConv['id']; ?>">
                        <textarea name="message" id="cmReplyInput" rows="1" placeholder="Type your reply..." maxlength="2000" required></textarea>
                        <button type="submit" class="cm-btn cm-btn-primary" id="cmReplyBtn"><i class="fas fa-paper-plane"></i> Send</button>
                    </form>
                <?php else: ?>
                    <div class="cm-thread-empty">
                        <i class="fas fa-comments"></i>
                        <span>Select a conversation from the list to view and reply to messages.</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- External Sites & API -->
    <div class="cm-card cm-panel" data-cm-panel="api"<?php echo $activeTab !== 'api' ? ' hidden' : ''; ?>>
        <h2 class="cm-card-title"><i class="fas fa-plug"></i> External Websites &amp; API</h2>
        <p class="cm-card-sub">Create an API key for each external website, then embed the widget or call the REST API. All messages from connected sites appear in the inbox above.</p>

        <h3 style="font-size:0.95rem; font-weight:700; color:var(--text-primary); margin:0 0 0.5rem;">API Base URL</h3>
        <p style="color:var(--text-muted); font-size:0.82rem; margin:0 0 0.6rem;">Use this base URL for REST API calls and external website integrations.</p>
        <div style="display:flex; gap:0.5rem; align-items:stretch; flex-wrap:wrap; margin-bottom:1.25rem;">
            <div class="cm-code" id="cmApiBaseUrl" style="flex:1 1 280px; margin:0; display:flex; align-items:center;"><?php echo $e(rtrim(SITE_URL . '/api/chat', '/')); ?></div>
            <button type="button" class="cm-btn cm-btn-soft cm-btn-sm" onclick="cmCopy(document.getElementById('cmApiBaseUrl').textContent, this)"><i class="fas fa-copy"></i> Copy Base URL</button>
        </div>

        <form method="post" action="" class="cm-site-form" style="display:grid; gap:0.75rem; grid-template-columns:repeat(auto-fit, minmax(180px, 1fr)); align-items:end; margin-bottom:1.25rem;">
            <input type="hidden" name="action" value="create_site">
            <div class="cm-field">
                <label for="site_name">Website Name *</label>
                <input type="text" id="site_name" name="site_name" placeholder="e.g. My Business Website" required maxlength="150">
            </div>
            <div class="cm-field">
                <label for="domain">Domain (optional)</label>
                <input type="text" id="domain" name="domain" placeholder="e.g. example.com" maxlength="255">
            </div>
            <div class="cm-field">
                <label for="db_host">Database Host *</label>
                <input type="text" id="db_host" name="db_host" placeholder="e.g. localhost or db.example.com" required maxlength="190">
            </div>
            <div class="cm-field">
                <label for="db_port">DB Port *</label>
                <input type="number" id="db_port" name="db_port" value="3306" required min="1" max="65535">
            </div>
            <div class="cm-field">
                <label for="db_name">Database Name *</label>
                <input type="text" id="db_name" name="db_name" placeholder="e.g. client_site_db" required maxlength="128">
            </div>
            <div class="cm-field">
                <label for="db_user">Database Username *</label>
                <input type="text" id="db_user" name="db_user" placeholder="e.g. readonly_user" required maxlength="128" autocomplete="off">
            </div>
            <div class="cm-field">
                <label for="db_pass">Database Password *</label>
                <input type="password" id="db_pass" name="db_pass" placeholder="Database password" required maxlength="255" autocomplete="new-password">
            </div>
            <button type="submit" class="cm-btn cm-btn-primary"><i class="fas fa-plus"></i> Create Site &amp; API Key</button>
        </form>

        <?php if ($sites === []): ?>
            <div class="cm-empty-list" style="border:1px dashed var(--border-color); border-radius:10px; margin-bottom:1.1rem;">No external sites connected yet. Create one above to get an API key.</div>
        <?php else: ?>
            <div style="overflow-x:auto; margin-bottom:1.25rem;">
                <table class="cm-table">
                    <thead>
                        <tr>
                            <th>Site</th>
                            <th>Domain</th>
                            <th>Database</th>
                            <th>API Key</th>
                            <th>Conversations</th>
                            <th>Status</th>
                            <th>Last Seen</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($sites as $site): ?>
                            <tr>
                                <td><strong><?php echo $e($site['site_name']); ?></strong><br><small style="color:var(--text-muted);">#<?php echo (int) $site['id']; ?> &middot; <?php echo $e(date('M d, Y', strtotime((string) $site['created_at']))); ?></small></td>
                                <td><?php echo $e($site['domain'] ?: '—'); ?></td>
                                <td><?php echo ! empty($site['db_name']) ? $e($site['db_name'] . ' @ ' . ($site['db_host'] ?? '') . ':' . ($site['db_port'] ?? 3306)) : '<span style="color:#f87171;">Not configured</span>'; ?></td>
                                <td><span class="cm-key"><?php echo $e($site['site_key']); ?></span></td>
                                <td><?php echo (int) $site['conversations_count']; ?><?php if ((int) $site['unread_conversations'] > 0): ?> <span class="cm-unread"><?php echo (int) $site['unread_conversations']; ?></span><?php endif; ?></td>
                                <td>
                                    <span class="cm-badge <?php echo $site['is_active'] ? 'open' : 'closed'; ?>"><?php echo $site['is_active'] ? 'Active' : 'Inactive'; ?></span>
                                </td>
                                <td><?php echo $site['last_seen_at'] ? $e(date('M d, Y h:i A', strtotime((string) $site['last_seen_at']))) : 'Never'; ?></td>
                                <td>
                                    <div class="cm-inline-actions">
                                        <button type="button" class="cm-btn cm-btn-soft cm-btn-sm" onclick="cmCopy('<?php echo $e($site['site_key']); ?>', this)"><i class="fas fa-copy"></i> Key</button>
                                        <button type="button" class="cm-btn cm-btn-soft cm-btn-sm" data-site-key="<?php echo $e($site['site_key']); ?>" onclick="cmCopyEmbed(this.getAttribute('data-site-key'), this)"><i class="fas fa-code"></i> Embed</button>
                                        <form method="post" action="" style="margin:0;">
                                            <input type="hidden" name="action" value="test_site_db">
                                            <input type="hidden" name="site_id" value="<?php echo (int) $site['id']; ?>">
                                            <button type="submit" class="cm-btn cm-btn-soft cm-btn-sm"><i class="fas fa-database"></i> Test DB</button>
                                        </form>
                                        <form method="post" action="" style="margin:0;">
                                            <input type="hidden" name="action" value="toggle_site">
                                            <input type="hidden" name="site_id" value="<?php echo (int) $site['id']; ?>">
                                            <button type="submit" class="cm-btn cm-btn-soft cm-btn-sm"><i class="fas <?php echo $site['is_active'] ? 'fa-pause' : 'fa-play'; ?>"></i> <?php echo $site['is_active'] ? 'Disable' : 'Enable'; ?></button>
                                        </form>
                                        <form method="post" action="" style="margin:0;" onsubmit="return confirm('Delete this site and all its conversations?');">
                                            <input type="hidden" name="action" value="delete_site">
                                            <input type="hidden" name="site_id" value="<?php echo (int) $site['id']; ?>">
                                            <button type="submit" class="cm-btn cm-btn-danger cm-btn-sm"><i class="fas fa-trash"></i></button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <h3 style="font-size:0.95rem; font-weight:700; color:var(--text-primary); margin:0 0 0.5rem;">Embed Code (External Website)</h3>
        <p style="color:var(--text-muted); font-size:0.82rem; margin:0 0 0.6rem;">Paste this before <code>&lt;/body&gt;</code> on any external website (replace <code>YOUR_SITE_KEY</code> with a key from the table above):</p>
        <div class="cm-code" id="cmEmbedSnippet">&lt;script src="<?php echo $e(SITE_URL); ?>/assets/js/chat-embed.js"
        data-site-key="YOUR_SITE_KEY"
        data-api-base="<?php echo $e(SITE_URL); ?>/api/chat"&gt;&lt;/script&gt;</div>
        <button type="button" class="cm-btn cm-btn-soft cm-btn-sm" style="margin-bottom:1.25rem;" onclick="cmCopy(document.getElementById('cmEmbedSnippet').textContent, this)"><i class="fas fa-copy"></i> Copy Embed Code</button>

        <h3 style="font-size:0.95rem; font-weight:700; color:var(--text-primary); margin:0 0 0.5rem;">Mandatory Requirement: External Database Access (Read-Only)</h3>
        <div class="cm-code" style="white-space:pre-wrap; margin-bottom:1.25rem; line-height:1.6;">To allow Chat Manager AI to read the connected website's database schema and table data, providing database credentials is MANDATORY when creating an external site:
• db_host (Required) — MySQL server host / IP
• db_port (Required) — Default: 3306
• db_name (Required) — Target website database name
• db_user (Required) — Read-only MySQL username
• db_pass (Required) — MySQL password

Recommended read-only user setup on the external website's MySQL server:
CREATE USER 'chat_reader'@'%' IDENTIFIED BY 'STRONG_PASSWORD';
GRANT SELECT ON your_database.* TO 'chat_reader'@'%';
FLUSH PRIVILEGES;

Note: AI only performs read-only SELECT queries and automatically skips sensitive columns (password, secret, token, api_key, hash, otp, pin, card, cvv). Make sure this server's IP is allowed in Remote MySQL / firewall on the external website.</div>

        <h3 style="font-size:0.95rem; font-weight:700; color:var(--text-primary); margin:0 0 0.5rem;">REST API Endpoints</h3>
        <div class="cm-api-list">
            <div class="cm-api-item">
                <code>GET <?php echo $e(SITE_URL); ?>/api/chat/config?site_key=YOUR_SITE_KEY</code>
                <p>Returns widget settings and whether chat is enabled. You can also send the key as <code>X-API-Key</code> header.</p>
            </div>
            <div class="cm-api-item">
                <code>POST <?php echo $e(SITE_URL); ?>/api/chat/send</code>
                <p>Send a visitor message. JSON body: <code>{"site_key":"YOUR_SITE_KEY","visitor_key":"visitor-123","message":"Hello","name":"Visitor","email":"v@example.com","page_url":"https://example.com"}</code></p>
            </div>
            <div class="cm-api-item">
                <code>GET <?php echo $e(SITE_URL); ?>/api/chat/messages?site_key=YOUR_SITE_KEY&amp;visitor_key=visitor-123&amp;after_id=0</code>
                <p>Fetch messages and admin replies for a visitor. Use <code>after_id</code> to get only new messages.</p>
            </div>
        </div>
    </div>
</div>

<script>
window.CM_ACTIVE_CONV = <?php echo (int) $activeConvId; ?>;
window.CM_LAST_MSG_ID = <?php echo (int) $lastMsgId; ?>;
window.CM_API_BASE = <?php echo json_encode(rtrim(SITE_URL . '/api/chat', '/'), JSON_UNESCAPED_SLASHES); ?>;
window.CM_SITE_URL = <?php echo json_encode(SITE_URL, JSON_UNESCAPED_SLASHES); ?>;

function cmLinkify(el, text) {
    text = String(text == null ? '' : text);
    if (!text) {
        return;
    }
    var re = /https?:\/\/[^\s<>"'।॥，。、；：！？（）【】「」『』“”‘’]+/gi;
    var last = 0;
    var matched = false;
    var m;
    while ((m = re.exec(text)) !== null) {
        var start = m.index;
        var raw = m[0];
        var url = raw;
        var trail = '';
        while (/[.,;:!?\)\]\}।॥，。、；：！？）】」』”’]$/.test(url)) {
            var ch = url.slice(-1);
            if (ch === ')' && (url.match(/\(/g) || []).length >= (url.match(/\)/g) || []).length) {
                break;
            }
            if (ch === ']' && (url.match(/\[/g) || []).length >= (url.match(/\]/g) || []).length) {
                break;
            }
            trail = ch + trail;
            url = url.slice(0, -1);
        }
        if (url.length <= 8) {
            continue;
        }
        matched = true;
        if (start > last) {
            el.appendChild(document.createTextNode(text.slice(last, start)));
        }
        var a = document.createElement('a');
        a.href = url;
        a.textContent = url;
        a.target = '_blank';
        a.rel = 'noopener noreferrer';
        el.appendChild(a);
        if (trail) {
            el.appendChild(document.createTextNode(trail));
        }
        last = start + raw.length;
    }
    if (!matched) {
        el.appendChild(document.createTextNode(text));
        return;
    }
    if (last < text.length) {
        el.appendChild(document.createTextNode(text.slice(last)));
    }
}

(function () {
    var tabs = Array.prototype.slice.call(document.querySelectorAll('[data-cm-tab]'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('[data-cm-panel]'));
    if (!tabs.length || !panels.length) {
        return;
    }
    function activate(tabKey, updateUrl) {
        tabs.forEach(function (t) {
            var on = t.getAttribute('data-cm-tab') === tabKey;
            t.classList.toggle('is-active', on);
            t.setAttribute('aria-selected', on ? 'true' : 'false');
        });
        panels.forEach(function (p) {
            p.hidden = p.getAttribute('data-cm-panel') !== tabKey;
        });
        if (updateUrl && window.history && window.history.replaceState) {
            try {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', tabKey);
                window.history.replaceState(null, '', url.toString());
            } catch (e) {}
        }
    }
    tabs.forEach(function (t) {
        t.addEventListener('click', function (e) {
            e.preventDefault();
            activate(t.getAttribute('data-cm-tab'), true);
        });
    });
    var initial = document.querySelector('[data-cm-tab].is-active');
    if (initial) {
        activate(initial.getAttribute('data-cm-tab'), false);
    }
})();

function cmCopy(text, btn) {
    var done = function () {
        if (!btn) return;
        var old = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check"></i> Copied';
        setTimeout(function () { btn.innerHTML = old; }, 1600);
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done, function () { cmFallbackCopy(text); done(); });
    } else {
        cmFallbackCopy(text);
        done();
    }
}

function cmFallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try { document.execCommand('copy'); } catch (e) {}
    document.body.removeChild(ta);
}

function cmCopyEmbed(siteKey, btn) {
    var snippet = '<script src="' + window.CM_SITE_URL + '/assets/js/chat-embed.js"\n' +
        '        data-site-key="' + siteKey + '"\n' +
        '        data-api-base="' + window.CM_API_BASE + '"><\/script>';
    cmCopy(snippet, btn);
}

(function () {
    var providerEl = document.getElementById('chat_ai_provider');
    var baseUrlEl = document.getElementById('chat_ai_base_url');
    var apiKeyEl = document.getElementById('chat_ai_api_key');
    var modelEl = document.getElementById('chat_ai_model');
    var fetchBtn = document.getElementById('cmFetchModelsBtn');
    var statusEl = document.getElementById('cmAiModelStatus');
    var selectEl = document.getElementById('cmAiModelSelect');
    var toggleKeyBtn = document.getElementById('cmToggleKeyBtn');

    if (!providerEl || !apiKeyEl || !modelEl || !fetchBtn || !statusEl || !selectEl) {
        return;
    }

    if (toggleKeyBtn) {
        toggleKeyBtn.addEventListener('click', function () {
            var show = apiKeyEl.type === 'password';
            apiKeyEl.type = show ? 'text' : 'password';
            var icon = toggleKeyBtn.querySelector('i');
            if (icon) {
                icon.className = show ? 'fas fa-eye-slash' : 'fas fa-eye';
            }
        });
    }

    var placeholders = {
        gemini: 'Default: Google Gemini API',
        openai: 'Default: https://api.openai.com/v1',
        openrouter: 'Default: https://openrouter.ai/api/v1',
        groq: 'Default: https://api.groq.com/openai/v1',
        custom: 'Required: e.g. https://api.example.com/v1'
    };

    function setStatus(text, type) {
        statusEl.textContent = text || '';
        statusEl.className = 'cm-ai-status' + (type === 'error' ? ' is-error' : (type === 'success' ? ' is-success' : ''));
    }

    function updatePlaceholder() {
        if (baseUrlEl) {
            baseUrlEl.placeholder = placeholders[providerEl.value] || 'https://api.openai.com/v1';
        }
    }

    providerEl.addEventListener('change', function () {
        updatePlaceholder();
        setStatus('', '');
        selectEl.style.display = 'none';
        selectEl.innerHTML = '';
    });
    updatePlaceholder();

    selectEl.addEventListener('change', function () {
        if (selectEl.value) {
            modelEl.value = selectEl.value;
            setStatus('Model selected: ' + selectEl.value, 'success');
        }
    });

    fetchBtn.addEventListener('click', function () {
        var provider = providerEl.value;
        var apiKey = (apiKeyEl.value || '').trim();
        var baseUrl = baseUrlEl ? (baseUrlEl.value || '').trim() : '';

        if (!apiKey) {
            setStatus('Please enter the API key first.', 'error');
            selectEl.style.display = 'none';
            apiKeyEl.focus();
            return;
        }

        fetchBtn.disabled = true;
        var oldHtml = fetchBtn.innerHTML;
        fetchBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Fetching...';
        setStatus('Fetching available models from provider...', '');
        selectEl.style.display = 'none';
        selectEl.innerHTML = '';

        fetch(window.CM_API_BASE + '/admin/ai-models', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ provider: provider, api_key: apiKey, base_url: baseUrl })
        })
            .then(function (r) {
                return r.json().then(function (d) { return { ok: r.ok, data: d }; });
            })
            .then(function (res) {
                fetchBtn.disabled = false;
                fetchBtn.innerHTML = oldHtml;
                var data = res.data || {};
                if (!res.ok || !data.success || !Array.isArray(data.models)) {
                    setStatus((data && data.error) ? data.error : 'Could not fetch models. Please check the API key and try again.', 'error');
                    return;
                }
                if (data.models.length === 0) {
                    setStatus('No models found for this provider.', 'error');
                    return;
                }
                var current = (modelEl.value || '').trim();
                var matched = false;
                for (var i = 0; i < data.models.length; i++) {
                    var m = data.models[i];
                    var opt = document.createElement('option');
                    opt.value = m.id;
                    opt.textContent = (m.name && m.name !== m.id) ? (m.name + ' (' + m.id + ')') : m.id;
                    if (m.id === current) {
                        opt.selected = true;
                        matched = true;
                    }
                    selectEl.appendChild(opt);
                }
                selectEl.style.display = 'block';
                setStatus(data.models.length + ' model(s) found. Select a model from the list below.', 'success');
                if (!matched) {
                    modelEl.value = selectEl.value;
                }
            })
            .catch(function () {
                fetchBtn.disabled = false;
                fetchBtn.innerHTML = oldHtml;
                setStatus('Could not fetch models. Please check your connection and try again.', true);
            });
    });
})();

(function () {
    var convId = window.CM_ACTIVE_CONV || 0;
    var lastId = window.CM_LAST_MSG_ID || 0;
    var listEl = document.getElementById('cmMessages');
    var form = document.getElementById('cmReplyForm');
    var input = document.getElementById('cmReplyInput');
    var replyBtn = document.getElementById('cmReplyBtn');

    if (!convId || !listEl) {
        return;
    }

    function scrollBottom() {
        listEl.scrollTop = listEl.scrollHeight;
    }

    function appendMessage(m) {
        var empty = listEl.querySelector('.cm-thread-empty');
        if (empty) { empty.remove(); }

        var div = document.createElement('div');
        div.className = 'cm-msg ' + (m.sender === 'visitor' ? 'visitor' : 'admin');
        div.setAttribute('data-msg-id', String(m.id || ''));
        cmLinkify(div, m.message || '');

        var meta = document.createElement('span');
        meta.className = 'cm-msg-meta';
        meta.textContent = (m.sender === 'visitor' ? (m.sender_name || 'Visitor') : 'Admin') + ' \u00b7 ' + (m.time || '');
        div.appendChild(meta);

        listEl.appendChild(div);
        if (m.id && parseInt(m.id, 10) > lastId) {
            lastId = parseInt(m.id, 10);
        }
    }

    function renderAll(messages) {
        listEl.innerHTML = '';
        if (!messages || !messages.length) {
            return;
        }
        for (var i = 0; i < messages.length; i++) {
            appendMessage(messages[i]);
        }
        scrollBottom();
    }

    function poll() {
        fetch(window.CM_API_BASE + '/admin/messages?conversation_id=' + encodeURIComponent(convId) + '&after_id=' + encodeURIComponent(lastId), {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (!data || !data.success || !Array.isArray(data.messages)) {
                    return;
                }
                if (data.messages.length > 0) {
                    for (var i = 0; i < data.messages.length; i++) {
                        appendMessage(data.messages[i]);
                    }
                    scrollBottom();
                }
            })
            .catch(function () {});
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var text = (input.value || '').trim();
            if (!text || replyBtn.disabled) {
                return;
            }
            replyBtn.disabled = true;
            fetch(window.CM_API_BASE + '/admin/reply', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ conversation_id: convId, message: text })
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    replyBtn.disabled = false;
                    if (data && data.success) {
                        input.value = '';
                        input.style.height = 'auto';
                        renderAll(data.messages || []);
                    } else {
                        alert((data && data.error) ? data.error : 'Could not send reply.');
                    }
                })
                .catch(function () {
                    replyBtn.disabled = false;
                    alert('Could not send reply. Please try again.');
                });
        });

        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
            }
        });

        input.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 130) + 'px';
        });
    }

    scrollBottom();
    setInterval(poll, 4000);
})();

(function () {
    var chatEl = document.getElementById('cmAdminAiChat');
    if (!chatEl) {
        return;
    }
    var listEl = document.getElementById('cmAiChatMessages');
    var form = document.getElementById('cmAiChatForm');
    var input = document.getElementById('cmAiChatInput');
    var sendBtn = document.getElementById('cmAiChatSend');
    var clearBtn = document.getElementById('cmAiChatClear');
    var suggestEl = document.getElementById('cmAiChatSuggest');
    var sending = false;
    var loaded = false;

    function scrollBottom() {
        listEl.scrollTop = listEl.scrollHeight;
    }

    function renderEmpty() {
        listEl.innerHTML = '<div class="cm-aichat-empty" id="cmAiChatEmpty"><i class="fas fa-robot"></i><span>Ask a question about your live database. For example: "সব অর্ডারের অবস্থা কী?" or "What services do you offer?"</span></div>';
    }

    function appendMessage(m, cls) {
        var empty = listEl.querySelector('.cm-aichat-empty');
        if (empty) {
            empty.remove();
        }
        var div = document.createElement('div');
        div.className = 'cm-aichat-msg ' + cls;
        cmLinkify(div, m.message || '');
        if (m.time) {
            var meta = document.createElement('span');
            meta.className = 'cm-aichat-msg-meta';
            meta.textContent = (cls === 'user' ? 'You' : (m.sender_name || 'AI')) + ' \u00b7 ' + m.time;
            div.appendChild(meta);
        }
        listEl.appendChild(div);
        scrollBottom();
        return div;
    }

    function renderMessages(messages) {
        listEl.innerHTML = '';
        if (!messages || !messages.length) {
            renderEmpty();
            return;
        }
        for (var i = 0; i < messages.length; i++) {
            var m = messages[i];
            appendMessage(m, m.sender === 'visitor' ? 'user' : 'assistant');
        }
    }

    function showTyping() {
        var empty = listEl.querySelector('.cm-aichat-empty');
        if (empty) {
            empty.remove();
        }
        var t = document.createElement('div');
        t.className = 'cm-aichat-typing';
        t.id = 'cmAiChatTyping';
        t.innerHTML = '<span></span><span></span><span></span>';
        listEl.appendChild(t);
        scrollBottom();
    }

    function removeTyping() {
        var t = document.getElementById('cmAiChatTyping');
        if (t) {
            t.remove();
        }
    }

    function loadHistory() {
        if (loaded) {
            return;
        }
        loaded = true;
        fetch(window.CM_API_BASE + '/admin/ai-chat', {
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.success) {
                    renderMessages(data.messages || []);
                }
            })
            .catch(function () {});
    }

    function send(text) {
        text = String(text || '').trim();
        if (!text || sending) {
            return;
        }
        sending = true;
        sendBtn.disabled = true;
        input.value = '';
        input.style.height = 'auto';
        appendMessage({ message: text, time: '' }, 'user');
        showTyping();
        fetch(window.CM_API_BASE + '/admin/ai-chat', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ message: text })
        })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                sending = false;
                sendBtn.disabled = false;
                removeTyping();
                if (data && data.success) {
                    renderMessages(data.messages || []);
                } else {
                    if (data && Array.isArray(data.messages) && data.messages.length) {
                        renderMessages(data.messages);
                    }
                    appendMessage({ message: (data && data.error) ? data.error : 'Could not get an AI reply.' }, 'error');
                }
                input.focus();
            })
            .catch(function () {
                sending = false;
                sendBtn.disabled = false;
                removeTyping();
                appendMessage({ message: 'Could not reach the AI service. Please try again.' }, 'error');
                input.focus();
            });
    }

    if (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            send(input.value);
        });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                send(input.value);
            }
        });
        input.addEventListener('input', function () {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 130) + 'px';
        });
    }

    if (clearBtn) {
        clearBtn.addEventListener('click', async function () {
            if (sending) {
                return;
            }
            if (!(await window.NurDialog.confirm('Clear the AI chat history?', { danger: true }))) {
                return;
            }
            fetch(window.CM_API_BASE + '/admin/ai-chat', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({ action: 'clear' })
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data && data.success) {
                        renderEmpty();
                    }
                })
                .catch(function () {});
        });
    }

    if (suggestEl) {
        suggestEl.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('[data-cm-ai-prompt]') : null;
            if (!btn) {
                return;
            }
            send(btn.getAttribute('data-cm-ai-prompt') || '');
        });
    }

    var aiTab = document.querySelector('[data-cm-tab="ai_chat"]');
    if (aiTab) {
        aiTab.addEventListener('click', function () {
            loadHistory();
            setTimeout(function () { input.focus(); }, 80);
        });
    }
    if (document.querySelector('[data-cm-panel="ai_chat"]:not([hidden])')) {
        loadHistory();
    }
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
