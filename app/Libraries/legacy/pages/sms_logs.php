<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/sms_manager.php';

$conn = sms_pdo();
sms_ensure_tables($conn);
sms_expire_clients($conn);

$page_title   = 'SMS Logs';
$current_page = 'sms_logs.php';

$status  = trim((string) ($_GET['status'] ?? ''));
$search  = trim((string) ($_GET['q'] ?? ''));
$gateway = (int) ($_GET['gateway'] ?? 0);
$client  = (int) ($_GET['client'] ?? 0);
$from    = trim((string) ($_GET['from'] ?? ''));
$to      = trim((string) ($_GET['to'] ?? ''));
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 25;

$where  = [];
$params = [];

if ($status !== '' && in_array($status, ['pending', 'sent', 'delivered', 'failed'], true)) {
    $where[] = 'l.status = ?';
    $params[] = $status;
}
if ($search !== '') {
    $where[] = '(l.recipient LIKE ? OR l.message LIKE ? OR l.sender_id LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like);
}
if ($gateway > 0) {
    $where[] = 'l.gateway_id = ?';
    $params[] = $gateway;
}
if ($client > 0) {
    $where[] = 'l.client_id = ?';
    $params[] = $client;
}
if ($from !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $where[] = 'l.created_at >= ?';
    $params[] = $from . ' 00:00:00';
}
if ($to !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $where[] = 'l.created_at <= ?';
    $params[] = $to . ' 23:59:59';
}

$whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

$total = 0;
try {
    $cnt = $conn->prepare('SELECT COUNT(*) FROM sms_logs l' . $whereSql);
    $cnt->execute($params);
    $total = (int) $cnt->fetchColumn();
} catch (Throwable $e) {
    $total = 0;
}

$pages = max(1, (int) ceil($total / $perPage));
if ($page > $pages) {
    $page = $pages;
}
$offset = ($page - 1) * $perPage;

$logs = [];
try {
    $sql = "SELECT l.*, c.name AS client_name, g.name AS gateway_name
            FROM sms_logs l
            LEFT JOIN sms_clients c ON c.id = l.client_id
            LEFT JOIN sms_gateways g ON g.id = l.gateway_id"
            . $whereSql . ' ORDER BY l.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset;
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $logs = $stmt->fetchAll();
} catch (Throwable $e) {
    $logs = [];
}

$gateways = $conn->query('SELECT id, name FROM sms_gateways ORDER BY priority ASC, id ASC')->fetchAll();
$clients  = $conn->query('SELECT id, name FROM sms_clients ORDER BY name ASC')->fetchAll();

$qs = static function (array $extra = []) use ($status, $search, $gateway, $client, $from, $to): string {
    $base = array_filter([
        'status'  => $status,
        'q'       => $search,
        'gateway' => $gateway > 0 ? $gateway : '',
        'client'  => $client > 0 ? $client : '',
        'from'    => $from,
        'to'      => $to,
    ], static fn ($v) => $v !== '' && $v !== null);
    return http_build_query(array_merge($base, $extra));
};

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/sms-manager.css?v=<?php echo @filemtime(LEGACY_PUBLIC . 'admin/css/sms-manager.css') ?: time(); ?>">

<div class="main-content">
<div class="sms-wrap">

    <div class="sms-header">
        <div>
            <p class="sms-eyebrow">SMS Manager // Logs</p>
            <h1>SMS Logs</h1>
            <p>Every SMS sent from the admin panel or the API is recorded here. Total: <?php echo number_format($total); ?></p>
        </div>
        <div class="sms-header-actions">
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_send.php" class="sms-btn primary"><i class="fas fa-paper-plane"></i> Send SMS</a>
            <a href="<?php echo ADMIN_URL; ?>/pages/sms_manager.php" class="sms-btn"><i class="fas fa-gauge-high"></i> Overview</a>
        </div>
    </div>

    <div class="sms-card">
        <form method="GET" class="sms-form-grid">
            <div>
                <label class="sms-label">Search</label>
                <input type="text" name="q" class="sms-input" placeholder="Recipient, message, sender..." value="<?php echo sms_h($search); ?>">
            </div>
            <div>
                <label class="sms-label">Status</label>
                <select name="status" class="sms-select">
                    <option value="">All Statuses</option>
                    <?php foreach (['pending', 'sent', 'delivered', 'failed'] as $st): ?>
                        <option value="<?php echo $st; ?>" <?php echo $status === $st ? 'selected' : ''; ?>><?php echo ucfirst($st); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="sms-label">Gateway</label>
                <select name="gateway" class="sms-select">
                    <option value="0">All Gateways</option>
                    <?php foreach ($gateways as $g): ?>
                        <option value="<?php echo (int) $g['id']; ?>" <?php echo $gateway === (int) $g['id'] ? 'selected' : ''; ?>><?php echo sms_h($g['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="sms-label">Client</label>
                <select name="client" class="sms-select">
                    <option value="0">All Clients</option>
                    <?php foreach ($clients as $c): ?>
                        <option value="<?php echo (int) $c['id']; ?>" <?php echo $client === (int) $c['id'] ? 'selected' : ''; ?>><?php echo sms_h($c['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="sms-label">From Date</label>
                <input type="date" name="from" class="sms-input" value="<?php echo sms_h($from); ?>">
            </div>
            <div>
                <label class="sms-label">To Date</label>
                <input type="date" name="to" class="sms-input" value="<?php echo sms_h($to); ?>">
            </div>
            <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                <button type="submit" class="sms-btn primary"><i class="fas fa-filter"></i> Filter</button>
                <a href="<?php echo ADMIN_URL; ?>/pages/sms_logs.php" class="sms-btn"><i class="fas fa-rotate-left"></i> Reset</a>
            </div>
        </form>
    </div>

    <div class="sms-card">
        <h3><i class="fas fa-list"></i> Log Entries</h3>
        <div class="sms-table-wrap">
            <table class="sms-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Recipient</th>
                        <th>Message</th>
                        <th>Sender</th>
                        <th>Parts</th>
                        <th>Status</th>
                        <th>Gateway</th>
                        <th>Client</th>
                        <th>Source</th>
                        <th>Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="10" class="sms-empty"><i class="fas fa-inbox"></i>No SMS logs match your filters.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="sms-sub">#<?php echo (int) $log['id']; ?></td>
                                <td class="sms-strong"><?php echo sms_h($log['recipient']); ?></td>
                                <td style="max-width: 320px;">
                                    <div><?php echo sms_h(mb_strimwidth((string) $log['message'], 0, 90, '…')); ?></div>
                                    <?php if (! empty($log['error'])): ?>
                                        <div class="sms-sub" style="color: var(--danger);"><?php echo sms_h(mb_strimwidth((string) $log['error'], 0, 90, '…')); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo sms_h($log['sender_id'] ?: '—'); ?></td>
                                <td><?php echo (int) $log['sms_parts']; ?></td>
                                <td><span class="sms-badge <?php echo sms_h($log['status']); ?>"><?php echo sms_h(ucfirst((string) $log['status'])); ?></span></td>
                                <td><?php echo sms_h($log['gateway_name'] ?: '—'); ?></td>
                                <td><?php echo sms_h($log['client_name'] ?: 'Admin'); ?></td>
                                <td class="sms-sub"><?php echo sms_h($log['source']); ?></td>
                                <td class="sms-sub"><?php echo sms_h(date('d M Y, h:i A', strtotime((string) $log['created_at']))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($pages > 1): ?>
            <div class="sms-pagination">
                <?php if ($page > 1): ?>
                    <a href="?<?php echo sms_h($qs(['page' => $page - 1])); ?>"><i class="fas fa-chevron-left"></i></a>
                <?php endif; ?>
                <?php
                $start = max(1, $page - 2);
                $end   = min($pages, $page + 2);
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <?php if ($i === $page): ?>
                        <span class="current"><?php echo $i; ?></span>
                    <?php else: ?>
                        <a href="?<?php echo sms_h($qs(['page' => $i])); ?>"><?php echo $i; ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                <?php if ($page < $pages): ?>
                    <a href="?<?php echo sms_h($qs(['page' => $page + 1])); ?>"><i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>

</div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
