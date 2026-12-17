<div class="main-content">
    <div class="admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1.5rem; border-bottom: 1px solid var(--glass-border); flex-wrap: wrap; gap: 15px;">
        <div>
            <h6 style="text-transform: uppercase; letter-spacing: 4px; color: var(--primary); font-weight: 700; font-size: 0.72rem; margin-bottom: 5px;">Aesthetic Control Console</h6>
            <h1 class="text-premium-glow" style="font-size: 2.2rem; font-weight: 900; margin: 0; letter-spacing: -1px;">Dashboard Console</h1>
            <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 5px;">Welcome back, <?= esc(session('full_name') ?: session('username') ?: 'Administrator') ?>. Full system monitor active.</p>
        </div>

        <div style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
            <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); padding: 10px 15px; border-radius: 12px; display: flex; align-items: center; gap: 10px;">
                <span style="width: 8px; height: 8px; border-radius: 50%; background: #10b981; display: inline-block;"></span>
                <span style="font-size: 0.78rem; font-weight: 700; color: #fff; text-transform: uppercase;">CodeIgniter 4 Active</span>
            </div>

            <div style="background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); padding: 10px 20px; border-radius: 12px; text-align: right;">
                <div id="live-time" style="font-family: monospace; font-size: 1.2rem; font-weight: 700; color: #fff; letter-spacing: 1px;">00:00:00</div>
                <div id="live-date" style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; margin-top: 2px; font-weight: 600;"></div>
            </div>
        </div>
    </div>

    <?php if (! empty($dashboardMessage)): ?>
    <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid #10b981; color: #10b981; padding: 1rem; border-radius: 8px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle"></i> <?= esc($dashboardMessage) ?>
    </div>
    <?php elseif (! empty($dashboardError)): ?>
    <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid #ef4444; color: #ef4444; padding: 1rem; border-radius: 8px; margin-bottom: 2rem;">
        <i class="fas fa-exclamation-circle"></i> <?= esc($dashboardError) ?>
    </div>
    <?php endif ?>

    <?php
    $cards = [
        ['Services', $totalServices, 'fa-cubes', '#3b82f6', 'admin/section/services'],
        ['Blogs', $totalBlogs, 'fa-feather-pointed', '#10b981', 'admin/section/blogs'],
        ['Drives', $totalDrives, 'fa-hard-drive', '#dc2626', 'admin/section/configured_drives'],
        ['Shares', $totalShares, 'fa-link', '#38bdf8', 'admin/section/configured_drives'],
        ['Tools', $totalTools, 'fa-toolbox', '#8b5cf6', 'admin/section/tools'],
        ['Feedback', $totalTestimonials, 'fa-quote-left', '#f43f5e', 'admin/section/testimonials'],
        ['Orders', $totalOrders, 'fa-shopping-basket', '#10b981', 'admin/section/service_orders'],
        ['Admins', $totalAdmins, 'fa-users-gear', '#f59e0b', 'admin/section/users'],
        ['Gateways', $totalGateways, 'fa-credit-card', '#8b5cf6', 'admin/section/settings'],
        ['Categories', $totalCategories, 'fa-tags', '#3b82f6', 'admin/section/service_categories'],
        ['Pages', $totalPages, 'fa-file-lines', '#10b981', 'admin/section/dynamic_pages'],
        ['Menus', $totalMenus, 'fa-bars-staggered', '#dc2626', 'admin/section/menus'],
    ];
    ?>
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 1rem; margin-bottom: 1.5rem;">
        <?php foreach ($cards as [$label, $val, $icon, $color, $url]): ?>
        <a href="<?= site_url($url) ?>" class="glass-card" style="grid-column: span 2; padding: 1rem; display: flex; align-items: center; gap: 0.8rem; text-decoration: none;">
            <div style="width: 36px; height: 36px; background: rgba(255,255,255,0.04); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: <?= $color ?>; border: 1px solid rgba(255,255,255,0.08);">
                <i class="fas <?= $icon ?>"></i>
            </div>
            <div>
                <p style="font-size: 0.65rem; color: var(--text-muted); margin: 0; text-transform: uppercase;"><?= esc($label) ?></p>
                <p style="font-size: 1.05rem; font-weight: 800; color: #fff; margin: 2px 0 0;"><?= (int) $val ?></p>
            </div>
        </a>
        <?php endforeach ?>
    </div>

    <div class="powerhouse-grid" style="display: grid; grid-template-columns: repeat(12, 1fr); gap: 1.5rem;">
        <div class="dashboard-col" style="grid-column: span 4; display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-pen-to-square me-2 text-primary"></i> Quick Blog Draft</h3>
                <form method="POST" action="<?= site_url('admin/dashboard') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quick_draft_blog">
                    <input type="text" name="title" placeholder="Draft Title..." required style="width: 100%; padding: 8px 12px; margin-bottom: 10px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 8px;">
                    <textarea name="content" rows="3" placeholder="Write draft content..." style="width: 100%; padding: 8px 12px; margin-bottom: 10px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 8px;"></textarea>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Save Blog Draft</button>
                </form>
            </div>
        </div>

        <div class="dashboard-col" style="grid-column: span 4; display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="glass-card" style="padding: 1.25rem;">
                <h3 style="font-size: 1rem; margin-bottom: 1rem; color: #fff;"><i class="fas fa-note-sticky me-2 text-primary"></i> Quick Sticky Note</h3>
                <form method="POST" action="<?= site_url('admin/dashboard') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="quick_draft_note">
                    <input type="text" name="title" placeholder="Note Title..." required style="width: 100%; padding: 8px 12px; margin-bottom: 10px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 8px;">
                    <textarea name="content" rows="3" placeholder="Note content..." style="width: 100%; padding: 8px 12px; margin-bottom: 10px; background: rgba(255,255,255,0.03); border: 1px solid var(--glass-border); color: #fff; border-radius: 8px;"></textarea>
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Save Note</button>
                </form>
            </div>
        </div>

        <div class="dashboard-col" style="grid-column: span 4; display: flex; flex-direction: column; gap: 1.5rem;">
            <div class="glass-card" style="padding: 1.25rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; margin: 0; color: #fff;"><i class="fas fa-shield-halved me-2 text-primary"></i> Security Monitor</h3>
                    <a href="<?= site_url('admin/section/login_logs') ?>" style="font-size: 0.75rem; color: #38bdf8; text-decoration: none;">View All</a>
                </div>
                <table style="width: 100%; border-collapse: collapse; font-size: 0.78rem;">
                    <?php foreach ($recentLogins as $log): ?>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                        <td style="padding: 6px 4px; color: #fff;"><?= esc($log['username'] ?? '-') ?></td>
                        <td style="padding: 6px 4px; color: var(--text-muted);"><?= esc($log['ip_address'] ?? '-') ?></td>
                        <td style="padding: 6px 4px; text-align: right; color: <?= ($log['status'] ?? '') === 'success' ? '#10b981' : '#f87171' ?>;"><?= esc($log['status'] ?? '-') ?></td>
                    </tr>
                    <?php endforeach ?>
                </table>
            </div>
        </div>
    </div>
</div>

<script>
function updateClock() {
    const now = new Date();
    const t = document.getElementById('live-time');
    const d = document.getElementById('live-date');
    if (t) t.textContent = now.toLocaleTimeString();
    if (d) d.textContent = now.toLocaleDateString(undefined, { weekday: 'long', year: 'numeric', month: 'short', day: 'numeric' });
}
updateClock();
setInterval(updateClock, 1000);
</script>
