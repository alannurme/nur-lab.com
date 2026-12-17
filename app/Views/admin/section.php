<div class="main-content">
    <div class="admin-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; padding-bottom: 1rem; border-bottom: 1px solid var(--glass-border);">
        <div>
            <h1 style="margin: 0; font-size: 1.8rem; font-weight: 800;"><?= esc($title) ?></h1>
            <p style="margin: 4px 0 0; color: var(--text-muted);">Table: <code><?= esc($table) ?></code> (<?= count($rows) ?> records)</p>
        </div>
        <a href="<?= site_url('admin/dashboard') ?>" class="btn btn-outline" style="padding: 8px 16px; border-radius: 8px;">Back to Console</a>
    </div>

    <div class="glass-card" style="padding: 1.5rem; overflow-x: auto;">
        <?php if ($rows === []): ?>
            <p style="color: var(--text-muted); margin: 0;">No records found in <?= esc($table) ?>.</p>
        <?php else: ?>
            <table style="width: 100%; border-collapse: collapse; font-size: 0.85rem; text-align: left;">
                <thead>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.1); color: var(--text-muted);">
                        <?php foreach ($cols as $col): ?>
                            <th style="padding: 10px 8px; text-transform: uppercase; font-size: 0.72rem;"><?= esc($col) ?></th>
                        <?php endforeach ?>
                        <th style="padding: 10px 8px; text-align: right; font-size: 0.72rem;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                    <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                        <?php foreach ($cols as $col): ?>
                            <td style="padding: 10px 8px; color: #e2e8f0; max-width: 240px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                <?= esc(mb_substr((string) ($row[$col] ?? ''), 0, 80)) ?>
                            </td>
                        <?php endforeach ?>
                        <td style="padding: 10px 8px; text-align: right;">
                            <?php if (! in_array($table, ['login_logs', 'settings'], true) && isset($row['id'])): ?>
                                <form method="POST" action="<?= site_url('admin/section/' . $table . '/delete/' . (int) $row['id']) ?>" style="display: inline;" onsubmit="return confirm('Delete this record?');">
                                    <?= csrf_field() ?>
                                    <button type="submit" style="background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.4); color: #f87171; padding: 4px 10px; border-radius: 6px; cursor: pointer;">Delete</button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        <?php endif ?>
    </div>
</div>
