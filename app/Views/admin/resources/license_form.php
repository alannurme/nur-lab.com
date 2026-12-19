<?php
/**
 * Admin - Add License (manual or auto-generated license key).
 *
 * @var array $resources
 * @var array $old
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$old       = is_array($old ?? null) ? $old : [];
$resources = is_array($resources ?? null) ? $resources : [];
$error     = (string) ($error ?? '');

$keyMode = ($old['key_mode'] ?? 'generate') === 'manual' ? 'manual' : 'generate';
$expiryType = (string) ($old['expiry_type'] ?? 'lifetime');
if (! in_array($expiryType, ['lifetime', 'days', 'date'], true)) {
    $expiryType = 'lifetime';
}
$selectedResource = (int) ($old['resource_id'] ?? 0);
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Catalog // New License</p>
            <h1>Add License</h1>
            <p class="ao-subtitle">Create a license key manually for a resource — enter the details yourself and either type a custom key or let the system generate a unique one.</p>
        </div>
        <div class="ao-actions">
            <a href="<?= $h(site_url('admin/resources/licenses')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> All Licenses</a>
            <a href="<?= $h(site_url('admin/resources')) ?>" class="ao-btn ghost"><i class="fas fa-cubes"></i> All Resources</a>
        </div>
    </div>

    <?php if ($error !== ''): ?>
    <div class="ao-alert error"><i class="fas fa-circle-exclamation"></i> <?= $h($error) ?></div>
    <?php endif; ?>

    <?php if ($resources === []): ?>
    <div class="ao-card">
        <div class="ao-empty">
            <i class="fas fa-cubes"></i>
            <strong>No resources found</strong>
            <span>Create a resource with licensing enabled first, then come back here to add a license key.</span>
            <a href="<?= $h(site_url('admin/resources/create')) ?>" class="ao-btn primary" style="margin-top:10px;"><i class="fas fa-plus"></i> Add Resource</a>
        </div>
    </div>
    <?php else: ?>
    <form method="POST" action="<?= $h(site_url('admin/resources/licenses/create')) ?>" class="ao-form">
        <?= csrf_field() ?>

        <div class="ao-card">
            <div class="ao-card-head">
                <h2><i class="fas fa-key" style="color:#f59e0b;"></i> License Key</h2>
            </div>
            <div style="padding: 0 20px 20px; display:flex; flex-direction:column; gap:14px;">
                <div style="display:flex; flex-wrap:wrap; gap:18px;">
                    <label style="display:inline-flex; align-items:center; gap:8px; text-transform:none; letter-spacing:0; font-size:0.86rem; margin:0; cursor:pointer;">
                        <input type="radio" name="key_mode" value="generate" <?= $keyMode === 'generate' ? 'checked' : '' ?> style="width:auto;">
                        <span>Auto-generate a unique key (RLAB-XXXX-XXXX-XXXX-XXXX)</span>
                    </label>
                    <label style="display:inline-flex; align-items:center; gap:8px; text-transform:none; letter-spacing:0; font-size:0.86rem; margin:0; cursor:pointer;">
                        <input type="radio" name="key_mode" value="manual" <?= $keyMode === 'manual' ? 'checked' : '' ?> style="width:auto;">
                        <span>Enter a custom license key manually</span>
                    </label>
                </div>
                <div id="manualKeyWrap">
                    <label>License Key (manual)</label>
                    <input type="text" name="license_key" id="manualKeyInput" value="<?= $h($old['license_key'] ?? '') ?>" placeholder="e.g. MYAPP-PRO-2026-ABCD" maxlength="120" autocomplete="off" style="font-family:monospace; text-transform:uppercase;">
                    <div class="ao-muted" style="font-size:11px; margin-top:4px;">6–120 characters: letters A–Z, numbers 0–9, hyphens (-) and underscores (_). Saved in uppercase. Must be unique.</div>
                </div>
                <div class="ao-muted" id="generateKeyHint" style="font-size:0.78rem; line-height:1.6;">
                    The system will generate a unique key in the format <strong>RLAB-XXXX-XXXX-XXXX-XXXX</strong> when you submit this form.
                </div>
            </div>
        </div>

        <div class="ao-card" style="margin-top:20px;">
            <div class="ao-card-head">
                <h2><i class="fas fa-circle-info" style="color:#6366f1;"></i> Resource &amp; Client Details</h2>
            </div>
            <div style="padding: 0 20px 20px; display:flex; flex-direction:column; gap:14px;">
                <div>
                    <label>Resource *</label>
                    <select name="resource_id" required>
                        <option value="">— Select a resource —</option>
                        <?php foreach ($resources as $res):
                            $rid   = (int) ($res['id'] ?? 0);
                            $licOn = (int) ($res['license_enabled'] ?? 0) === 1;
                            $label = (string) ($res['title'] ?? 'Resource');
                            if (! empty($res['category'])) {
                                $label .= ' — ' . $res['category'];
                            }
                            if (! $licOn) {
                                $label .= ' (license disabled)';
                            } elseif (($res['status'] ?? 'active') !== 'active') {
                                $label .= ' (inactive)';
                            }
                        ?>
                        <option value="<?= $rid ?>" <?= $selectedResource === $rid ? 'selected' : '' ?>><?= $h($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="ao-muted" style="font-size:11px; margin-top:4px;">Only resources with licensing enabled can have license keys verified through the API.</div>
                </div>
                <div style="display:grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <label>Client Name (optional)</label>
                        <input type="text" name="client_name" value="<?= $h($old['client_name'] ?? '') ?>" placeholder="e.g. John Doe" maxlength="180">
                    </div>
                    <div>
                        <label>Client Email (optional)</label>
                        <input type="text" name="client_email" value="<?= $h($old['client_email'] ?? '') ?>" placeholder="client@example.com" maxlength="200">
                    </div>
                </div>
                <div style="display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <label>Status</label>
                        <select name="status">
                            <option value="active" <?= ($old['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="suspended" <?= ($old['status'] ?? '') === 'suspended' ? 'selected' : '' ?>>Suspended</option>
                            <option value="revoked" <?= ($old['status'] ?? '') === 'revoked' ? 'selected' : '' ?>>Revoked</option>
                        </select>
                    </div>
                    <div>
                        <label>Max Activations (domains)</label>
                        <input type="number" name="max_activations" min="0" step="1" value="<?= (int) ($old['max_activations'] ?? 1) ?>">
                        <div class="ao-muted" style="font-size:11px; margin-top:4px;">0 = Unlimited domains.</div>
                    </div>
                    <div>
                        <label>Allowed Domain(s) (optional)</label>
                        <input type="text" name="allowed_domain" value="<?= $h($old['allowed_domain'] ?? '') ?>" placeholder="example.com, shop.example.com">
                        <div class="ao-muted" style="font-size:11px; margin-top:4px;">Comma separated. Leave empty for any domain.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="ao-card" style="margin-top:20px;">
            <div class="ao-card-head">
                <h2><i class="fas fa-clock" style="color:#38bdf8;"></i> Expiry &amp; Notes</h2>
            </div>
            <div style="padding: 0 20px 20px; display:flex; flex-direction:column; gap:14px;">
                <div style="display:grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap:12px;">
                    <div>
                        <label>Expiry Type</label>
                        <select name="expiry_type" id="expiryTypeSelect">
                            <option value="lifetime" <?= $expiryType === 'lifetime' ? 'selected' : '' ?>>Lifetime (never expires)</option>
                            <option value="days" <?= $expiryType === 'days' ? 'selected' : '' ?>>Expires after N days</option>
                            <option value="date" <?= $expiryType === 'date' ? 'selected' : '' ?>>Expires on a fixed date</option>
                        </select>
                    </div>
                    <div id="expiryDaysWrap">
                        <label>Expiry Days</label>
                        <input type="number" name="expiry_days" min="1" max="3650" step="1" value="<?= (int) ($old['expiry_days'] ?? 365) ?>">
                        <div class="ao-muted" style="font-size:11px; margin-top:4px;">1–3650 days from now.</div>
                    </div>
                    <div id="expiryDateWrap">
                        <label>Expiry Date</label>
                        <input type="date" name="expires_at" value="<?= $h($old['expires_at'] ?? '') ?>" min="<?= date('Y-m-d') ?>">
                        <div class="ao-muted" style="font-size:11px; margin-top:4px;">License expires at 11:59 PM on this date.</div>
                    </div>
                </div>
                <div>
                    <label>Notes (optional)</label>
                    <textarea name="notes" rows="3" maxlength="2000" placeholder="Internal notes about this license (e.g. manual sale, reseller, special terms)..."><?= $h($old['notes'] ?? '') ?></textarea>
                </div>
            </div>
        </div>

        <div class="ao-actions" style="margin-top:20px;">
            <button type="submit" class="ao-btn primary"><i class="fas fa-key"></i> Create License</button>
            <a href="<?= $h(site_url('admin/resources/licenses')) ?>" class="ao-btn ghost">Cancel</a>
        </div>
    </form>
    <?php endif; ?>
</div>

<script>
(function () {
    var modeRadios = document.querySelectorAll('input[name="key_mode"]');
    var manualWrap = document.getElementById('manualKeyWrap');
    var manualInput = document.getElementById('manualKeyInput');
    var genHint = document.getElementById('generateKeyHint');
    if (!manualWrap || !manualInput) return;

    function syncKeyMode() {
        var checked = document.querySelector('input[name="key_mode"]:checked');
        var isManual = checked && checked.value === 'manual';
        manualWrap.style.display = isManual ? '' : 'none';
        manualInput.disabled = !isManual;
        manualInput.required = isManual;
        if (genHint) genHint.style.display = isManual ? 'none' : '';
    }
    modeRadios.forEach(function (r) { r.addEventListener('change', syncKeyMode); });
    syncKeyMode();

    var expSelect = document.getElementById('expiryTypeSelect');
    var daysWrap = document.getElementById('expiryDaysWrap');
    var dateWrap = document.getElementById('expiryDateWrap');
    if (expSelect && daysWrap && dateWrap) {
        var daysInput = daysWrap.querySelector('input');
        var dateInput = dateWrap.querySelector('input');
        var syncExpiry = function () {
            var v = expSelect.value;
            daysWrap.style.display = v === 'days' ? '' : 'none';
            dateWrap.style.display = v === 'date' ? '' : 'none';
            if (daysInput) daysInput.disabled = v !== 'days';
            if (dateInput) dateInput.disabled = v !== 'date';
        };
        expSelect.addEventListener('change', syncExpiry);
        syncExpiry();
    }
})();
</script>
