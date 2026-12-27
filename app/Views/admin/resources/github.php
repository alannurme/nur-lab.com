<?php
/**
 * Admin - One-Click GitHub Connect (OAuth + Webhook + Connected Repos).
 *
 * @var array  $cfg
 * @var array  $repos
 * @var string $callbackUrl
 * @var string $webhookUrl
 * @var string $message
 * @var string $error
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$connected = ! empty($cfg['access_token']);
?>
<link rel="stylesheet" href="<?= asset_url('assets/css/admin-orders.css') ?>">
<style>
    .gh-field { display: flex; flex-direction: column; gap: 6px; }
    .gh-field label {
        display: block;
        font-size: 0.8rem;
        font-weight: 600;
        color: #cbd5e1;
        margin: 0;
    }
    .gh-field input {
        width: 100%;
        box-sizing: border-box;
        padding: 11px 14px;
        border-radius: 10px;
        border: 1px solid #2b3a5c;
        background: #0a1020;
        color: #f8fafc;
        font-size: 0.9rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .gh-field input::placeholder { color: #64748b; }
    .gh-field input:focus {
        outline: none;
        border-color: #6366f1;
        box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.22);
    }
    .gh-grid-2 {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 16px;
    }
    .gh-url-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        padding: 8px 0;
    }
    .gh-url-row + .gh-url-row { border-top: 1px solid rgba(148, 163, 184, 0.12); }
    .gh-copy-btn {
        padding: 4px 10px;
        border-radius: 6px;
        border: 1px solid rgba(148, 163, 184, 0.25);
        background: rgba(255, 255, 255, 0.06);
        color: #e2e8f0;
        font-size: 0.74rem;
        font-weight: 600;
        cursor: pointer;
    }
    .gh-copy-btn:hover { background: rgba(99, 102, 241, 0.25); border-color: #6366f1; }
    @media (max-width: 720px) {
        .gh-grid-2 { grid-template-columns: 1fr; }
    }
</style>

<div class="main-content ao-page">
    <div class="ao-header">
        <div>
            <p class="ao-eyebrow">Catalog // GitHub Integration</p>
            <h1>GitHub Connect</h1>
            <p class="ao-subtitle">Connect your GitHub account once to pick any public or private repository from a dropdown in Resources and auto-sync updates.</p>
        </div>
        <div class="ao-actions">
            <a href="<?= $h(site_url('admin/resources')) ?>" class="ao-btn ghost"><i class="fas fa-arrow-left"></i> All Resources</a>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="ao-alert success"><i class="fas fa-circle-check"></i> <?= $h($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <div class="ao-alert error"><i class="fas fa-circle-exclamation"></i> <?= $h($error) ?></div>
    <?php endif; ?>

    <!-- Connection Status -->
    <div class="ao-card" style="margin-bottom:20px;">
        <div class="ao-card-head">
            <h2><i class="fab fa-github"></i> Account Connection</h2>
        </div>
        <div style="padding:0 20px 20px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:14px;">
            <?php if ($connected): ?>
                <div style="display:flex; align-items:center; gap:12px;">
                    <?php if (! empty($cfg['avatar_url'])): ?>
                        <img src="<?= $h($cfg['avatar_url']) ?>" alt="GitHub" style="width:44px;height:44px;border-radius:50%;border:1px solid rgba(255,255,255,0.15);">
                    <?php endif; ?>
                    <div>
                        <div style="font-weight:700;font-size:1rem;">Connected as <code>@<?= $h($cfg['username'] ?: 'github') ?></code></div>
                        <div class="ao-muted" style="font-size:0.8rem;">Connected at: <?= $h($cfg['connected_at'] ?? '') ?> &bull; <?= count($repos) ?> repositories available</div>
                    </div>
                </div>
                <form action="<?= $h(site_url('admin/resources/github/disconnect')) ?>" method="POST" onsubmit="return confirm('Disconnect GitHub account?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="ao-btn ghost" style="color:#fb7185;"><i class="fas fa-unlink"></i> Disconnect</button>
                </form>
            <?php else: ?>
                <div>
                    <div style="font-weight:700;">Not Connected</div>
                    <div class="ao-muted" style="font-size:0.82rem;">Save your GitHub OAuth Client ID &amp; Secret below, then click <strong>Connect with GitHub</strong>.</div>
                </div>
                <a href="<?= $h(site_url('admin/resources/github/oauth')) ?>" class="ao-btn primary">
                    <i class="fab fa-github"></i> Connect with GitHub
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- OAuth App & Webhook Configuration -->
    <div class="ao-card" style="margin-bottom:20px;">
        <div class="ao-card-head">
            <h2><i class="fas fa-key" style="color:#6366f1;"></i> OAuth App &amp; Webhook Settings</h2>
        </div>
        <div style="padding:0 20px 20px;">
            <form action="<?= $h(site_url('admin/resources/github')) ?>" method="POST">
                <?= csrf_field() ?>
                <div class="gh-grid-2">
                    <div class="gh-field">
                        <label for="gh-client-id">GitHub OAuth Client ID</label>
                        <input id="gh-client-id" type="text" name="client_id" value="<?= $h($cfg['client_id'] ?? '') ?>" placeholder="Ov23li... or Iv1.xxxxxxxxxxxx">
                    </div>
                    <div class="gh-field">
                        <label for="gh-client-secret">GitHub OAuth Client Secret</label>
                        <input id="gh-client-secret" type="password" name="client_secret" value="" placeholder="<?= ! empty($cfg['client_secret']) ? 'Saved (leave blank to keep existing)' : 'Enter Client Secret' ?>" autocomplete="new-password">
                    </div>
                </div>
                <div class="gh-field" style="margin-bottom:16px;">
                    <label for="gh-webhook-secret">Webhook Secret (Optional — recommended for auto-sync on push/release)</label>
                    <input id="gh-webhook-secret" type="password" name="webhook_secret" value="" placeholder="<?= ! empty($cfg['webhook_secret']) ? 'Saved (leave blank to keep existing)' : 'Random secret string matching your GitHub webhook' ?>" autocomplete="new-password">
                </div>
                <div class="ao-brief" style="font-size:0.82rem; margin-bottom:18px; padding:10px 16px;">
                    <div class="gh-url-row">
                        <div><strong>Authorization Callback URL:</strong> <code id="gh-cb-url"><?= $h($callbackUrl) ?></code></div>
                        <button type="button" class="gh-copy-btn" onclick="navigator.clipboard.writeText(document.getElementById('gh-cb-url').textContent);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',1500);">Copy</button>
                    </div>
                    <div class="gh-url-row">
                        <div><strong>Webhook Payload URL:</strong> <code id="gh-wh-url"><?= $h($webhookUrl) ?></code> <span class="ao-muted">(JSON, Events: <em>Pushes &amp; Releases</em>)</span></div>
                        <button type="button" class="gh-copy-btn" onclick="navigator.clipboard.writeText(document.getElementById('gh-wh-url').textContent);this.textContent='Copied!';setTimeout(()=>this.textContent='Copy',1500);">Copy</button>
                    </div>
                </div>
                <button type="submit" class="ao-btn primary"><i class="fas fa-save"></i> Save Settings</button>
                <?php if (! empty($cfg['client_id']) && ! $connected): ?>
                    <a href="<?= $h(site_url('admin/resources/github/oauth')) ?>" class="ao-btn ghost" style="margin-left:8px;"><i class="fab fa-github"></i> Connect with GitHub</a>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <!-- Connected Repositories List -->
    <?php if ($connected): ?>
    <div class="ao-card">
        <div class="ao-card-head">
            <h2><i class="fas fa-code-branch" style="color:#10b981;"></i> Available Repositories (<?= count($repos) ?>)</h2>
        </div>
        <div class="ao-table-wrap">
            <table class="ao-table">
                <thead>
                    <tr><th>Repository</th><th>Visibility</th><th>Default Branch</th><th>Last Updated</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($repos as $repo): ?>
                        <tr>
                            <td style="font-family:monospace;"><?= $h($repo['full_name']) ?></td>
                            <td>
                                <span class="ao-badge <?= ! empty($repo['private']) ? 'cancelled' : 'confirmed' ?>">
                                    <?= ! empty($repo['private']) ? 'Private' : 'Public' ?>
                                </span>
                            </td>
                            <td><code><?= $h($repo['default_branch']) ?></code></td>
                            <td class="ao-muted"><?= $h(substr((string) ($repo['updated_at'] ?? ''), 0, 10)) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>
