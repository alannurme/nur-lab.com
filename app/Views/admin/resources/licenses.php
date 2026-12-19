<?php
/**
 * Admin - Resource Licenses list.
 *
 * @var array $licenses
 * @var array $stats
 * @var array $logs
 * @var string $search
 * @var string $status
 * @var string $message
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$search = $search ?? '';
$status = $status ?? '';
$stats  = is_array($stats ?? null) ? $stats : [];
$baseUrl = site_url('admin/resources/licenses');

$tabs = [
    ''          => ['label' => 'All', 'count' => (int) ($stats['total'] ?? 0)],
    'active'    => ['label' => 'Active', 'count' => (int) ($stats['active'] ?? 0)],
    'suspended' => ['label' => 'Suspended', 'count' => (int) ($stats['suspended'] ?? 0)],
    'revoked'   => ['label' => 'Revoked', 'count' => (int) ($stats['revoked'] ?? 0)],
    'expired'   => ['label' => 'Expired', 'count' => (int) ($stats['expired'] ?? 0)],
];
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Catalog // License Keys</p>
            <h1>Resource Licenses</h1>
            <p class="ao-subtitle">Create license keys manually or auto-generate them, and monitor activations, expiry and verification logs.</p>
        </div>
        <div class="ao-actions">
            <a href="<?= $h(site_url('admin/resources/licenses/create')) ?>" class="ao-btn primary"><i class="fas fa-plus"></i> Add License</a>
            <a href="<?= $h(site_url('admin/resources/api-docs')) ?>" class="ao-btn ghost"><i class="fas fa-book"></i> API Docs</a>
            <a href="<?= $h(site_url('admin/resources')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> All Resources</a>
        </div>
    </div>

    <?php if ($message !== ''): ?>
    <div class="ao-alert success"><i class="fas fa-circle-check"></i> <?= $h($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
    <div class="ao-alert error"><i class="fas fa-circle-exclamation"></i> <?= $h($error) ?></div>
    <?php endif; ?>

    <div class="ao-stats">
        <div class="ao-stat">
            <div class="ao-stat-icon blue"><i class="fas fa-key"></i></div>
            <div><span>Total Keys</span><strong><?= number_format((int) ($stats['total'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon green"><i class="fas fa-circle-check"></i></div>
            <div><span>Active</span><strong><?= number_format((int) ($stats['active'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon amber"><i class="fas fa-pause"></i></div>
            <div><span>Suspended</span><strong><?= number_format((int) ($stats['suspended'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon red"><i class="fas fa-ban"></i></div>
            <div><span>Revoked</span><strong><?= number_format((int) ($stats['revoked'] ?? 0)) ?></strong></div>
        </div>
        <div class="ao-stat">
            <div class="ao-stat-icon sky"><i class="fas fa-clock"></i></div>
            <div><span>Expired</span><strong><?= number_format((int) ($stats['expired'] ?? 0)) ?></strong></div>
        </div>
    </div>

    <div class="ao-toolbar">
        <div class="ao-tabs">
            <?php foreach ($tabs as $key => $tab): ?>
            <a href="<?= $h($baseUrl . '?status=' . $key . ($search !== '' ? '&q=' . rawurlencode($search) : '')) ?>" class="ao-tab <?= $status === $key ? 'active' : '' ?>">
                <?= $h($tab['label']) ?> <span><?= (int) $tab['count'] ?></span>
            </a>
            <?php endforeach; ?>
        </div>
        <form method="GET" action="<?= $h($baseUrl) ?>" class="ao-search">
            <input type="hidden" name="status" value="<?= $h($status) ?>">
            <i class="fas fa-search"></i>
            <input type="text" name="q" value="<?= $h($search) ?>" placeholder="Search license key, client, resource...">
            <?php if ($search !== ''): ?>
            <a href="<?= $h($baseUrl . '?status=' . $status) ?>" class="ao-search-clear" title="Clear search"><i class="fas fa-times"></i></a>
            <?php endif; ?>
        </form>
    </div>

    <div class="ao-card">
        <div class="ao-table-wrap">
            <table class="ao-table">
                <thead>
                    <tr>
                        <th>License Key</th>
                        <th>Resource</th>
                        <th>Client</th>
                        <th>Activations</th>
                        <th>Expires</th>
                        <th>Last Verified</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($licenses === []): ?>
                    <tr>
                        <td colspan="8">
                            <div class="ao-empty">
                                <i class="fas fa-key"></i>
                                <strong>No license keys found</strong>
                                <span>License keys are generated automatically when a customer purchases a resource with licensing enabled, or you can create one manually with the Add License button.</span>
                            </div>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($licenses as $lic):
                        $lid     = (int) $lic['id'];
                        $lstatus = strtolower((string) ($lic['status'] ?? 'active'));
                        $domains = json_decode((string) ($lic['active_domains_json'] ?? '[]'), true);
                        if (! is_array($domains)) {
                            $domains = [];
                        }
                        $maxAct = (int) ($lic['max_activations'] ?? 1);
                        $badge  = in_array($lstatus, ['active'], true) ? 'active' : (in_array($lstatus, ['suspended', 'expired'], true) ? 'pending' : 'cancelled');
                    ?>
                    <tr>
                        <td>
                            <div style="display:inline-flex; align-items:center; gap:6px; font-family:monospace; font-weight:700; white-space:nowrap;">
                                <span><?= $h($lic['license_key']) ?></span>
                                <button type="button" class="ao-icon-btn rl-copy" data-copy="<?= $h($lic['license_key']) ?>" title="Copy key" style="width:28px; height:28px;"><i class="fas fa-copy"></i></button>
                            </div>
                            <?php if (! empty($lic['order_id'])): ?>
                            <div class="ao-muted" style="font-size:12px;">Order #<?= (int) $lic['order_id'] ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= $h($lic['resource_title'] ?: '—') ?></strong>
                            <div class="ao-muted" style="font-size:12px;">v<?= $h($lic['resource_version'] ?? '') ?></div>
                        </td>
                        <td>
                            <div class="ao-customer-name"><?= $h($lic['client_name'] ?: '—') ?></div>
                            <div class="ao-muted"><?= $h($lic['client_email'] ?? '') ?></div>
                        </td>
                        <td>
                            <div><?= count($domains) ?> / <?= $maxAct > 0 ? $maxAct : 'Unlimited' ?></div>
                            <?php if ($domains !== []): ?>
                            <div class="ao-muted" style="font-size:12px; max-width:180px; word-break:break-word;"><?= $h(implode(', ', $domains)) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= ! empty($lic['expires_at']) ? $h(date('d M Y', strtotime((string) $lic['expires_at']))) : 'Lifetime' ?></td>
                        <td>
                            <?php if (! empty($lic['last_verified_at'])): ?>
                            <div><?= $h(date('d M Y, h:i A', strtotime((string) $lic['last_verified_at']))) ?></div>
                            <div class="ao-muted" style="font-size:12px;"><?= (int) ($lic['verification_count'] ?? 0) ?> checks</div>
                            <?php else: ?>
                            <span class="ao-muted">Never</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="ao-badge <?= $badge ?>"><?= $h(ucfirst($lstatus)) ?></span></td>
                        <td style="text-align:right;">
                            <div class="ao-actions" style="justify-content:flex-end;">
                                <?php if ($lstatus !== 'active'): ?>
                                <form method="POST" action="<?= $h(site_url('admin/resources/licenses/' . $lid . '/status')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="active">
                                    <button type="submit" class="ao-btn success"><i class="fas fa-check"></i> Activate</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($lstatus !== 'suspended'): ?>
                                <form method="POST" action="<?= $h(site_url('admin/resources/licenses/' . $lid . '/status')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="suspended">
                                    <button type="submit" class="ao-btn ghost">Suspend</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($lstatus !== 'revoked'): ?>
                                <form method="POST" action="<?= $h(site_url('admin/resources/licenses/' . $lid . '/status')) ?>">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="status" value="revoked">
                                    <button type="submit" class="ao-btn danger">Revoke</button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" action="<?= $h(site_url('admin/resources/licenses/' . $lid . '/delete')) ?>" onsubmit="return confirm('Delete this license key and its logs?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="ao-icon-btn danger" title="Delete license"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="ao-card" style="margin-top:20px;">
        <div class="ao-card-head">
            <h2><i class="fas fa-clock-rotate-left" style="color:#38bdf8;"></i> Recent Verification Logs</h2>
            <span class="ao-count"><?= count($logs) ?></span>
        </div>
        <div class="ao-table-wrap">
            <table class="ao-table" style="min-width:820px;">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>License Key</th>
                        <th>Resource</th>
                        <th>Action</th>
                        <th>Domain</th>
                        <th>Result</th>
                        <th>Message</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($logs === []): ?>
                    <tr><td colspan="7"><div class="ao-empty"><i class="fas fa-list"></i><strong>No verification logs yet</strong><span>API verification attempts will appear here.</span></div></td></tr>
                    <?php else: ?>
                    <?php foreach ($logs as $log):
                        $ok = in_array((string) ($log['result'] ?? ''), ['valid', 'activated', 'deactivated'], true);
                    ?>
                    <tr>
                        <td style="white-space:nowrap;"><?= $h(date('d M Y, h:i A', strtotime((string) $log['created_at']))) ?></td>
                        <td style="font-family:monospace;"><?= $h($log['license_key'] ?: '—') ?></td>
                        <td><?= $h($log['resource_title'] ?: '—') ?></td>
                        <td><?= $h(ucfirst((string) ($log['action'] ?? ''))) ?></td>
                        <td><?= $h($log['domain'] ?: '—') ?></td>
                        <td><span class="ao-badge <?= $ok ? 'active' : 'cancelled' ?>"><?= $h((string) ($log['result'] ?? '')) ?></span></td>
                        <td class="ao-muted" style="font-size:12px;"><?= $h($log['message'] ?? '') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
(function () {
    document.querySelectorAll('.rl-copy').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var val = btn.getAttribute('data-copy') || '';
            if (!val) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val);
            }
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check" style="color:#10b981;"></i>';
            setTimeout(function () { btn.innerHTML = orig; }, 1200);
        });
    });
})();
</script>
