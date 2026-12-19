<?php
$h          = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$entries    = is_array($entries ?? null) ? $entries : [];
$categories = is_array($categories ?? null) ? $categories : [];
$filters    = is_array($filters ?? null) ? $filters : ['q' => '', 'category_id' => 0];
$roleLabel  = ucfirst((string) ($user['role'] ?? 'user'));
?>

<style>
    .up-pm-toolbar { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; margin-bottom: 16px; }
    .up-pm-input { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.1); color: var(--up-text); border-radius: 10px; padding: 9px 12px; font-size: 0.88rem; outline: none; }
    .up-pm-input:focus { border-color: #6366f1; }
    .up-pm-btn { background: #6366f1; border: 1px solid #6366f1; color: #fff; border-radius: 10px; padding: 9px 14px; font-size: 0.86rem; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .up-pm-ghost { background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.1); color: var(--up-muted); border-radius: 10px; padding: 9px 14px; font-size: 0.84rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .up-pm-secret { display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.09); border-radius: 8px; padding: 4px 8px; font-family: monospace; font-size: 0.83rem; color: var(--up-text); }
    .up-pm-icon-btn { background: transparent; border: none; color: var(--up-muted); cursor: pointer; padding: 2px 4px; font-size: 0.83rem; }
    .up-pm-icon-btn:hover { color: var(--up-text); }
    .up-pm-cat { display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 8px; font-size: 0.76rem; font-weight: 600; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.08); color: var(--up-text); }
</style>

<div class="up-stats" style="margin-bottom: 18px;">
    <div class="up-stat">
        <div class="up-stat-icon blue"><i class="fas fa-key"></i></div>
        <div>
            <div class="up-stat-label">Assigned Passwords</div>
            <div class="up-stat-value"><?= count($entries) ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon green"><i class="fas fa-user-shield"></i></div>
        <div>
            <div class="up-stat-label">Your Role</div>
            <div class="up-stat-value" style="font-size: 1.15rem;"><?= $h($roleLabel) ?></div>
        </div>
    </div>
</div>

<div class="up-card">
    <form method="GET" action="<?= $h(site_url('user/passwords')) ?>" class="up-pm-toolbar">
        <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
            <select name="category" class="up-pm-input">
                <option value="0">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= (int) ($filters['category_id'] ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= $h($cat['name']) ?>
                    </option>
                <?php endforeach ?>
            </select>
            <input type="text" name="q" value="<?= $h($filters['q'] ?? '') ?>" placeholder="Search title, username, URL..." class="up-pm-input" style="min-width: 220px;">
            <button type="submit" class="up-pm-btn"><i class="fas fa-search"></i> Search</button>
            <?php if (! empty($filters['q']) || ! empty($filters['category_id'])): ?>
                <a href="<?= $h(site_url('user/passwords')) ?>" class="up-pm-ghost">Reset</a>
            <?php endif ?>
        </div>
        <span style="font-size: 0.8rem; color: var(--up-muted);"><i class="fas fa-lock me-1"></i> Encrypted Vault</span>
    </form>

    <?php if (empty($entries)): ?>
        <div style="text-align:center; padding: 48px 16px; color: var(--up-muted);">
            <i class="fas fa-key" style="font-size: 2.5rem; opacity: 0.25; margin-bottom: 12px; display:block;"></i>
            <p style="margin:0;">No passwords have been assigned to your account or role yet.</p>
        </div>
    <?php else: ?>
        <div class="up-table-wrap">
            <table class="up-table">
                <thead>
                    <tr>
                        <th>Title &amp; URL</th>
                        <th>Category</th>
                        <th>Username</th>
                        <th>Password</th>
                        <th>Access</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($entries as $item): ?>
                        <tr>
                            <td>
                                <div style="font-weight:600; color:var(--up-text);"><?= $h($item['title']) ?></div>
                                <?php if (! empty($item['url'])): ?>
                                    <a href="<?= $h($item['url']) ?>" target="_blank" rel="noopener" style="font-size:0.78rem; color:#6366f1; text-decoration:none;">
                                        <i class="fas fa-external-link-alt me-1"></i><?= $h($item['url']) ?>
                                    </a>
                                <?php endif ?>
                                <?php if (! empty($item['notes'])): ?>
                                    <div style="font-size:0.76rem; color:var(--up-muted); margin-top:2px;"><?= $h($item['notes']) ?></div>
                                <?php endif ?>
                            </td>
                            <td>
                                <?php if (! empty($item['category_name'])): ?>
                                    <span class="up-pm-cat">
                                        <i class="<?= $h($item['category_icon'] ?: 'fas fa-folder') ?>" style="color: <?= $h($item['category_color'] ?: '#6366f1') ?>;"></i>
                                        <?= $h($item['category_name']) ?>
                                    </span>
                                <?php else: ?>
                                    <span style="color:var(--up-muted);">Uncategorized</span>
                                <?php endif ?>
                            </td>
                            <td>
                                <?php if (! empty($item['username'])): ?>
                                    <div class="up-pm-secret">
                                        <span><?= $h($item['username']) ?></span>
                                        <button type="button" class="up-pm-icon-btn up-pm-copy" data-copy="<?= $h($item['username']) ?>" title="Copy username"><i class="fas fa-copy"></i></button>
                                    </div>
                                <?php else: ?>
                                    <span style="color:var(--up-muted);">—</span>
                                <?php endif ?>
                            </td>
                            <td>
                                <div class="up-pm-secret">
                                    <span class="up-pm-val" data-secret="<?= $h($item['password_plain'] ?? '') ?>" data-shown="0">&bull;&bull;&bull;&bull;&bull;&bull;&bull;&bull;</span>
                                    <button type="button" class="up-pm-icon-btn up-pm-reveal" title="Show/Hide"><i class="fas fa-eye"></i></button>
                                    <button type="button" class="up-pm-icon-btn up-pm-copy" data-copy="<?= $h($item['password_plain'] ?? '') ?>" title="Copy password"><i class="fas fa-copy"></i></button>
                                </div>
                            </td>
                            <td>
                                <span style="font-size:0.78rem; color:var(--up-muted);">
                                    <?= $h(function_exists('pm_access_badge_label') ? pm_access_badge_label($item) : ($item['access_scope'] ?? 'Assigned')) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php endif ?>
</div>

<script>
(function() {
    document.querySelectorAll('.up-pm-reveal').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var box = btn.closest('.up-pm-secret');
            var span = box ? box.querySelector('.up-pm-val') : null;
            if (!span) return;
            var shown = span.getAttribute('data-shown') === '1';
            if (shown) {
                span.textContent = '\u2022\u2022\u2022\u2022\u2022\u2022\u2022\u2022';
                span.setAttribute('data-shown', '0');
                btn.innerHTML = '<i class="fas fa-eye"></i>';
            } else {
                span.textContent = span.getAttribute('data-secret') || '';
                span.setAttribute('data-shown', '1');
                btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
            }
        });
    });

    document.querySelectorAll('.up-pm-copy').forEach(function(btn) {
        btn.addEventListener('click', function() {
            var val = btn.getAttribute('data-copy') || '';
            if (!val) return;
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(val);
            } else {
                var ta = document.createElement('textarea');
                ta.value = val;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
            }
            var orig = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check" style="color:#10b981;"></i>';
            setTimeout(function() { btn.innerHTML = orig; }, 1200);
        });
    });
})();
</script>
