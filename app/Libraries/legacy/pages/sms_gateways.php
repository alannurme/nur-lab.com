<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/sms_manager.php';

$conn = sms_pdo();
sms_ensure_tables($conn);

$page_title   = 'SMS Gateways';
$current_page = 'sms_gateways.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'save_gateway') {
            $id       = (int) ($_POST['gateway_id'] ?? 0);
            $name     = trim((string) ($_POST['name'] ?? ''));
            $provider = trim((string) ($_POST['provider'] ?? 'custom'));
            $apiUrl   = trim((string) ($_POST['api_url'] ?? ''));
            $authType = (string) ($_POST['auth_type'] ?? 'bearer');
            $authType = in_array($authType, ['bearer', 'header', 'query', 'body'], true) ? $authType : 'bearer';
            $reqFormat = strtolower(trim((string) ($_POST['request_format'] ?? 'json')));
            $reqFormat = in_array($reqFormat, ['json', 'form'], true) ? $reqFormat : 'json';
            $authHeader = trim((string) ($_POST['auth_header'] ?? 'Authorization')) ?: 'Authorization';
            $userName   = trim((string) ($_POST['user_name'] ?? ''));
            $apiKey     = trim((string) ($_POST['api_key'] ?? ''));
            $apiSecret  = trim((string) ($_POST['api_secret'] ?? ''));
            $senderId   = trim((string) ($_POST['sender_id'] ?? ''));
            $toField    = trim((string) ($_POST['to_field'] ?? 'to')) ?: 'to';
            $msgField   = trim((string) ($_POST['message_field'] ?? 'message')) ?: 'message';
            $senderField = trim((string) ($_POST['sender_field'] ?? ''));
            $keyField   = trim((string) ($_POST['api_key_field'] ?? 'api_key')) ?: 'api_key';
            $userNameField = trim((string) ($_POST['user_name_field'] ?? ''));
            $extra      = trim((string) ($_POST['extra_params'] ?? ''));
            $successField = trim((string) ($_POST['success_field'] ?? ''));
            $successValue = trim((string) ($_POST['success_value'] ?? ''));
            $priority   = (int) ($_POST['priority'] ?? 10);
            $status     = (string) ($_POST['status'] ?? 'active');
            $status     = in_array($status, ['active', 'inactive'], true) ? $status : 'active';

            if ($name === '' || $apiUrl === '') {
                sms_flash_set('error', 'Gateway name and API URL are required.');
            } elseif (! preg_match('#^https?://#i', $apiUrl)) {
                sms_flash_set('error', 'API URL must start with http:// or https://');
            } elseif ($extra !== '' && json_decode($extra, true) === null && json_last_error() !== JSON_ERROR_NONE) {
                sms_flash_set('error', 'Extra params must be valid JSON (or leave empty).');
            } else {
                if ($provider === '') {
                    $provider = 'custom';
                }
                if ($id > 0) {
                    // Keep existing secrets when the field is left blank on edit.
                    $cur = $conn->prepare('SELECT api_key, api_secret FROM sms_gateways WHERE id = ? LIMIT 1');
                    $cur->execute([$id]);
                    $existing = $cur->fetch() ?: [];
                    if ($apiKey === '') {
                        $apiKey = (string) ($existing['api_key'] ?? '');
                    }
                    if ($apiSecret === '') {
                        $apiSecret = (string) ($existing['api_secret'] ?? '');
                    }
                    $stmt = $conn->prepare('UPDATE sms_gateways SET name = ?, provider = ?, api_url = ?, auth_type = ?, request_format = ?, auth_header = ?, user_name = ?, api_key = ?, api_secret = ?, sender_id = ?, to_field = ?, message_field = ?, sender_field = ?, api_key_field = ?, user_name_field = ?, extra_params = ?, success_field = ?, success_value = ?, priority = ?, status = ? WHERE id = ?');
                    $stmt->execute([
                        $name, $provider, $apiUrl, $authType, $reqFormat, $authHeader,
                        $userName !== '' ? $userName : null,
                        $apiKey !== '' ? $apiKey : null, $apiSecret !== '' ? $apiSecret : null, $senderId !== '' ? $senderId : null,
                        $toField, $msgField, $senderField, $keyField, $userNameField, $extra !== '' ? $extra : null,
                        $successField !== '' ? $successField : null, $successValue !== '' ? $successValue : null,
                        $priority, $status, $id,
                    ]);
                    sms_flash_set('success', 'Gateway updated.');
                } else {
                    $stmt = $conn->prepare('INSERT INTO sms_gateways (name, provider, api_url, auth_type, request_format, auth_header, user_name, api_key, api_secret, sender_id, to_field, message_field, sender_field, api_key_field, user_name_field, extra_params, success_field, success_value, priority, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $stmt->execute([
                        $name, $provider, $apiUrl, $authType, $reqFormat, $authHeader,
                        $userName !== '' ? $userName : null,
                        $apiKey !== '' ? $apiKey : null, $apiSecret !== '' ? $apiSecret : null, $senderId !== '' ? $senderId : null,
                        $toField, $msgField, $senderField, $keyField, $userNameField, $extra !== '' ? $extra : null,
                        $successField !== '' ? $successField : null, $successValue !== '' ? $successValue : null,
                        $priority, $status,
                    ]);
                    sms_flash_set('success', 'Gateway created.');
                }
            }
        } elseif ($action === 'toggle_gateway') {
            $id = (int) ($_POST['gateway_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare("UPDATE sms_gateways SET status = IF(status = 'active', 'inactive', 'active') WHERE id = ?")->execute([$id]);
                sms_flash_set('success', 'Gateway status updated.');
            }
        } elseif ($action === 'delete_gateway') {
            $id = (int) ($_POST['gateway_id'] ?? 0);
            if ($id > 0) {
                $conn->prepare('DELETE FROM sms_gateways WHERE id = ?')->execute([$id]);
                sms_flash_set('success', 'Gateway deleted.');
            }
        } elseif ($action === 'test_gateway') {
            $id = (int) ($_POST['gateway_id'] ?? 0);
            $testTo = trim((string) ($_POST['test_to'] ?? ''));
            $stmt = $conn->prepare('SELECT * FROM sms_gateways WHERE id = ? LIMIT 1');
            $stmt->execute([$id]);
            $gw = $stmt->fetch();
            if (! $gw) {
                sms_flash_set('error', 'Gateway not found.');
            } else {
                $res = sms_gateway_test($gw, $testTo);
                $conn->prepare('UPDATE sms_gateways SET last_tested_at = CURRENT_TIMESTAMP, last_test_status = ? WHERE id = ?')
                    ->execute([($res['ok'] ? 'OK: ' : 'FAIL: ') . mb_substr($res['message'], 0, 220), $id]);
                sms_flash_set($res['ok'] ? 'success' : 'error', $res['message'] . ($res['response'] !== '' ? ' Response: ' . mb_substr($res['response'], 0, 300) : ''));
            }
        }
    } catch (Throwable $e) {
        sms_flash_set('error', 'Action failed: ' . $e->getMessage());
    }
    header('Location: ' . ADMIN_URL . '/pages/sms_gateways.php');
    exit;
}

$flash    = sms_flash_get();
$gateways = $conn->query('SELECT * FROM sms_gateways ORDER BY priority ASC, id ASC')->fetchAll();

$editGw = null;
$editId = (int) ($_GET['edit'] ?? 0);
if ($editId > 0) {
    foreach ($gateways as $g) {
        if ((int) $g['id'] === $editId) {
            $editGw = $g;
            break;
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/sms-manager.css?v=<?php echo @filemtime(LEGACY_PUBLIC . 'admin/css/sms-manager.css') ?: time(); ?>">

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">SMS Manager // Upstream Providers</p>
            <h1>SMS Gateways</h1>
            <p>Connect the upstream SMS providers you buy/resell SMS from. The active gateway with the lowest priority number is used automatically.</p>
        </div>
        <div class="sms-header-actions">
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_manager.php" class="sms-btn"><i class="fas fa-gauge-high"></i> Overview</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="sms-alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo sms_h($flash['msg']); ?></span>
        </div>
    <?php endif; ?>

    <div class="sms-card">
        <h3><i class="fas <?php echo $editGw ? 'fa-edit' : 'fa-plus-circle'; ?>"></i> <?php echo $editGw ? 'Edit Gateway' : 'Add Upstream Gateway'; ?></h3>
        <form method="POST" id="smsGatewayForm">
            <input type="hidden" name="action" value="save_gateway">
            <input type="hidden" name="gateway_id" value="<?php echo (int) ($editGw['id'] ?? 0); ?>">
            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">

            <div class="sms-form-section">
                <div class="sms-section-head">
                    <i class="fas fa-plug"></i>
                    <h4>Connection</h4>
                    <span>Provider endpoint and authentication</span>
                </div>
                <div class="sms-form-grid cols-4">
                    <div class="sms-field">
                        <label class="sms-label">Gateway Name *</label>
                        <input type="text" name="name" class="sms-input" required placeholder="e.g. BulkSMS BD (Primary)" value="<?php echo sms_h($editGw['name'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Provider Preset</label>
                        <select name="provider" class="sms-select" id="smsProviderSelect">
                            <?php
                            $providers = [
                                'custom'      => 'Custom / Generic',
                                'nurlab'      => 'NUR LAB SMS (sms.nur-lab.com)',
                                'bulksmsbd'   => 'BulkSMSBD',
                                'smsnetbd'    => 'SMS.net.bd',
                                'sslwireless' => 'SSL Wireless',
                                'mimsms'      => 'MIM SMS',
                            ];
                            $curProvider = (string) ($editGw['provider'] ?? 'custom');
                            foreach ($providers as $pk => $pl):
                            ?>
                                <option value="<?php echo sms_h($pk); ?>" <?php echo $curProvider === $pk ? 'selected' : ''; ?>><?php echo sms_h($pl); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sms-field span-2">
                        <label class="sms-label">API Endpoint URL *</label>
                        <input type="text" name="api_url" id="smsApiUrl" class="sms-input" required placeholder="https://provider.com/api/send" value="<?php echo sms_h($editGw['api_url'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Auth Type</label>
                        <select name="auth_type" class="sms-select" id="smsAuthType">
                            <?php foreach (['bearer' => 'Bearer token (Authorization header)', 'header' => 'Custom header (API key)', 'query' => 'Query string parameter', 'body' => 'JSON body field'] as $ak => $al): ?>
                                <option value="<?php echo sms_h($ak); ?>" <?php echo (($editGw['auth_type'] ?? 'bearer') === $ak) ? 'selected' : ''; ?>><?php echo sms_h($al); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Auth Header / Key Name</label>
                        <input type="text" name="auth_header" id="smsAuthHeader" class="sms-input" placeholder="Authorization" value="<?php echo sms_h($editGw['auth_header'] ?? 'Authorization'); ?>">
                        <div class="sms-help">Used for "Custom header" (header name) or "Query string" (param name).</div>
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">API Key <?php echo $editGw ? '(leave blank to keep)' : ''; ?></label>
                        <input type="text" name="api_key" class="sms-input" autocomplete="off" placeholder="<?php echo $editGw && ! empty($editGw['api_key']) ? 'Saved — enter new value to replace' : 'Provider API key'; ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">API Secret <?php echo $editGw ? '(leave blank to keep)' : ''; ?></label>
                        <input type="text" name="api_secret" class="sms-input" autocomplete="off" placeholder="<?php echo $editGw && ! empty($editGw['api_secret']) ? 'Saved — enter new value to replace' : 'Optional'; ?>">
                    </div>
                </div>
                <div class="sms-form-grid cols-4" style="margin-top: 0.9rem;">
                    <div class="sms-field">
                        <label class="sms-label">API Username (optional)</label>
                        <input type="text" name="user_name" class="sms-input" autocomplete="off" placeholder="e.g. login email (MiMSMS)" value="<?php echo sms_h($editGw['user_name'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Default Sender ID</label>
                        <input type="text" name="sender_id" class="sms-input" placeholder="e.g. NURLAB" value="<?php echo sms_h($editGw['sender_id'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Priority (lower = first)</label>
                        <input type="number" name="priority" class="sms-input" value="<?php echo (int) ($editGw['priority'] ?? 10); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Status</label>
                        <select name="status" class="sms-select">
                            <option value="active" <?php echo (($editGw['status'] ?? 'active') === 'active') ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo (($editGw['status'] ?? '') === 'inactive') ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="sms-form-section">
                <div class="sms-section-head">
                    <i class="fas fa-code"></i>
                    <h4>Payload Mapping</h4>
                    <span>POST body fields sent to the provider</span>
                </div>
                <div class="sms-form-grid cols-3">
                    <div class="sms-field">
                        <label class="sms-label">Request Format</label>
                        <select name="request_format" id="smsReqFormat" class="sms-select">
                            <option value="json" <?php echo (($editGw['request_format'] ?? 'json') === 'json') ? 'selected' : ''; ?>>JSON (application/json)</option>
                            <option value="form" <?php echo (($editGw['request_format'] ?? 'json') === 'form') ? 'selected' : ''; ?>>Form data (x-www-form-urlencoded)</option>
                        </select>
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Recipient Field</label>
                        <input type="text" name="to_field" id="smsToField" class="sms-input" value="<?php echo sms_h($editGw['to_field'] ?? 'to'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Message Field</label>
                        <input type="text" name="message_field" id="smsMsgField" class="sms-input" value="<?php echo sms_h($editGw['message_field'] ?? 'message'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Sender Field (leave blank to omit)</label>
                        <input type="text" name="sender_field" id="smsSenderField" class="sms-input" value="<?php echo sms_h($editGw ? (string) ($editGw['sender_field'] ?? '') : 'sender_id'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">API Key Field (body auth)</label>
                        <input type="text" name="api_key_field" id="smsKeyField" class="sms-input" value="<?php echo sms_h($editGw['api_key_field'] ?? 'api_key'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Username Field (optional)</label>
                        <input type="text" name="user_name_field" id="smsUserNameField" class="sms-input" placeholder="userName" value="<?php echo sms_h($editGw['user_name_field'] ?? 'userName'); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Success Field (optional)</label>
                        <input type="text" name="success_field" class="sms-input" placeholder="e.g. status" value="<?php echo sms_h($editGw['success_field'] ?? ''); ?>">
                    </div>
                    <div class="sms-field">
                        <label class="sms-label">Success Value (optional)</label>
                        <input type="text" name="success_value" class="sms-input" placeholder="e.g. success / true" value="<?php echo sms_h($editGw['success_value'] ?? ''); ?>">
                    </div>
                    <div class="sms-field span-full">
                        <label class="sms-label">Extra Params (JSON, optional)</label>
                        <textarea name="extra_params" id="smsExtraParams" class="sms-textarea" style="min-height: 64px;" placeholder='{"type":"text"} — placeholders: {unique}, {to}, {sender}, {timestamp}, {api_key}, {user_name}'><?php echo sms_h($editGw['extra_params'] ?? ''); ?></textarea>
                    </div>
                </div>
            </div>

            <div class="sms-form-actions">
                <button type="submit" class="sms-btn primary"><i class="fas fa-save"></i> <?php echo $editGw ? 'Update Gateway' : 'Create Gateway'; ?></button>
                <?php if ($editGw): ?>
                    <a href="<?php echo ADMIN_URL; ?>/pages/sms_gateways.php" class="sms-btn">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-plug"></i> Connected Gateways (<?php echo count($gateways); ?>)</h3>
        <div class="sms-table-wrap">
            <table class="sms-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Gateway</th>
                        <th>API URL</th>
                        <th>Sender ID</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Last Test</th>
                        <th style="text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($gateways)): ?>
                        <tr>
                            <td colspan="8" class="sms-empty"><i class="fas fa-plug"></i>No gateways configured yet. Add your upstream SMS provider above.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($gateways as $g): ?>
                            <tr>
                                <td class="sms-sub">#<?php echo (int) $g['id']; ?></td>
                                <td>
                                    <div class="sms-strong"><?php echo sms_h($g['name']); ?></div>
                                    <div class="sms-sub"><?php echo sms_h($g['provider']); ?> · <?php echo sms_h($g['auth_type']); ?><?php echo ! empty($g['api_key']) ? ' · key ' . sms_h(substr((string) $g['api_key'], 0, 4) . '••••') : ''; ?></div>
                                </td>
                                <td class="sms-mono" style="max-width: 240px;"><?php echo sms_h(mb_strimwidth((string) $g['api_url'], 0, 46, '…')); ?></td>
                                <td><?php echo sms_h($g['sender_id'] ?: '—'); ?></td>
                                <td><?php echo (int) $g['priority']; ?></td>
                                <td><span class="sms-badge <?php echo sms_h($g['status']); ?>"><?php echo sms_h(ucfirst((string) $g['status'])); ?></span></td>
                                <td class="sms-sub" style="max-width: 220px;">
                                    <?php if (! empty($g['last_tested_at'])): ?>
                                        <?php echo sms_h(date('d M Y, h:i A', strtotime((string) $g['last_tested_at']))); ?><br>
                                        <?php echo sms_h(mb_strimwidth((string) $g['last_test_status'], 0, 60, '…')); ?>
                                    <?php else: ?>
                                        Never tested
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <div class="sms-actions" style="justify-content: flex-end;">
                                        <a href="<?php echo ADMIN_URL; ?>/pages/sms_gateways.php?edit=<?php echo (int) $g['id']; ?>" class="sms-btn sm"><i class="fas fa-edit"></i> Edit</a>
                                        <form method="POST" class="sms-inline-form sms-test-form" style="display:inline-flex; gap:5px; align-items:center;">
                                            <input type="hidden" name="action" value="test_gateway">
                                            <input type="hidden" name="gateway_id" value="<?php echo (int) $g['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <input type="text" name="test_to" class="sms-input" placeholder="8801XXXXXXXXX" title="Enter a test mobile number to send a real test SMS" style="width:140px; padding:5px 8px; font-size:0.75rem;">
                                            <button type="submit" class="sms-btn sm"><i class="fas fa-vial"></i> Test</button>
                                        </form>
                                        <form method="POST" class="sms-inline-form">
                                            <input type="hidden" name="action" value="toggle_gateway">
                                            <input type="hidden" name="gateway_id" value="<?php echo (int) $g['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm"><i class="fas fa-toggle-on"></i> <?php echo $g['status'] === 'active' ? 'Disable' : 'Enable'; ?></button>
                                        </form>
                                        <form method="POST" class="sms-inline-form" onsubmit="return confirm('Delete gateway <?php echo sms_h(addslashes((string) $g['name'])); ?>?');">
                                            <input type="hidden" name="action" value="delete_gateway">
                                            <input type="hidden" name="gateway_id" value="<?php echo (int) $g['id']; ?>">
                                            <input type="hidden" name="csrf_test_name" value="<?php echo sms_h(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                            <button type="submit" class="sms-btn sm danger"><i class="fas fa-trash"></i> Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <div class="sms-help" style="margin-top: 1rem; line-height: 1.7;">
            <strong>Test</strong> with an empty number checks endpoint reachability (GET). Enter a mobile number (e.g. <code>8801XXXXXXXXX</code>) next to Test to send a real POST test SMS, or use <a href="<?php echo ADMIN_URL; ?>/pages/sms_send.php" style="color: var(--primary-light);">Send SMS</a>.
            Every send posts JSON to the API URL with the mapped fields above. For <strong>MiMSMS</strong>, fill in <em>API Username</em> with your panel login email and whitelist your server IP in the MiMSMS dashboard. A response is treated as success when HTTP status is 2xx and (if configured) <em>Success Field</em> equals <em>Success Value</em>.
        </div>
    </div>

</div>
</div>

<script>
(function () {
    var presets = {
        nurlab: {
            api_url: 'https://sms.nur-lab.com/services/send.php', auth_type: 'body', request_format: 'form', auth_header: 'key',
            to_field: 'number', message_field: 'message', sender_field: '', api_key_field: 'key', user_name_field: '',
            extra_params: '{"devices":0,"type":"sms","prioritize":0}'
        },
        bulksmsbd: {
            api_url: 'https://bulksmsbd.net/api/smsapi', auth_type: 'query', request_format: 'json', auth_header: 'api_key',
            to_field: 'number', message_field: 'message', sender_field: 'senderid', api_key_field: 'api_key', user_name_field: '',
            extra_params: '{"type":"text"}'
        },
        smsnetbd: {
            api_url: 'https://api.sms.net.bd/sendsms', auth_type: 'body', request_format: 'json', auth_header: 'api_key',
            to_field: 'to', message_field: 'msg', sender_field: 'sender_id', api_key_field: 'api_key', user_name_field: '',
            extra_params: ''
        },
        sslwireless: {
            api_url: 'https://smsplus.sslwireless.com/api/v3/send-sms', auth_type: 'body', request_format: 'json', auth_header: 'api_token',
            to_field: 'msisdn', message_field: 'sms', sender_field: 'sid', api_key_field: 'api_token', user_name_field: '',
            extra_params: '{"csms_id":"{unique}"}'
        },
        mimsms: {
            api_url: 'https://api.mimsms.com/api/V2/SMS', auth_type: 'body', request_format: 'json', auth_header: 'apiKey',
            to_field: 'mobileNumber', message_field: 'message', sender_field: 'senderName', api_key_field: 'apiKey', user_name_field: 'userName',
            extra_params: '{"transactionType":"T","campaignName":"null"}'
        }
    };
    var sel = document.getElementById('smsProviderSelect');
    if (!sel) return;
    sel.addEventListener('change', function () {
        var p = presets[this.value];
        if (!p) return;
        var map = { smsApiUrl: 'api_url', smsAuthType: 'auth_type', smsReqFormat: 'request_format', smsAuthHeader: 'auth_header', smsToField: 'to_field', smsMsgField: 'message_field', smsSenderField: 'sender_field', smsKeyField: 'api_key_field', smsUserNameField: 'user_name_field', smsExtraParams: 'extra_params' };
        Object.keys(map).forEach(function (id) {
            var el = document.getElementById(id);
            if (el && typeof p[map[id]] !== 'undefined') el.value = p[map[id]];
        });
    });
    document.querySelectorAll('.sms-test-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var input = form.querySelector('input[name="test_to"]');
            if (!input || input.value.trim() !== '') return;
            var num = window.prompt('Enter test mobile number (e.g. 88017XXXXXXXX) to send a real test SMS.\nLeave blank and click OK to only check endpoint reachability (GET).', '');
            if (num === null) {
                e.preventDefault();
                return;
            }
            input.value = num.trim();
        });
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
