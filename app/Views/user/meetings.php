<?php
$h        = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$meetings = is_array($meetings ?? null) ? $meetings : [];

$counts = ['total' => count($meetings), 'scheduled' => 0, 'live' => 0, 'completed' => 0];
foreach ($meetings as $m) {
    $st = (string) ($m['_state'] ?? 'scheduled');
    if (isset($counts[$st])) {
        $counts[$st]++;
    }
}
?>

<style>
    .up-meet-list { display: flex; flex-direction: column; gap: 14px; }
    .up-meet-card { background: var(--up-card); border: 1px solid var(--up-border); border-radius: 14px; padding: 18px 20px; }
    .up-meet-card.is-live { border-color: rgba(34, 197, 94, 0.45); box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.14); }
    .up-meet-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; margin-bottom: 8px; }
    .up-meet-title { margin: 0 0 4px; font-size: 1.02rem; font-weight: 700; color: var(--up-text); }
    .up-meet-meta { display: flex; flex-wrap: wrap; gap: 6px 16px; font-size: 0.8rem; color: var(--up-muted); }
    .up-meet-meta i { color: #6366f1; margin-right: 4px; }
    .up-meet-desc { margin: 8px 0 0; font-size: 0.84rem; color: var(--up-muted); line-height: 1.6; }
    .up-meet-badge { padding: 4px 10px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
    .up-meet-badge.scheduled { background: rgba(245, 158, 11, 0.14); color: #d97706; }
    .up-meet-badge.live { background: rgba(34, 197, 94, 0.15); color: #16a34a; }
    .up-meet-badge.live::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: #16a34a; display: inline-block; animation: upMeetPulse 1.2s infinite; }
    .up-meet-badge.ended { background: rgba(148, 163, 184, 0.16); color: #64748b; }
    .up-meet-badge.completed { background: rgba(34, 197, 94, 0.14); color: #16a34a; }
    .up-meet-badge.cancelled { background: rgba(220, 38, 38, 0.14); color: #dc2626; }
    @keyframes upMeetPulse { 0% { opacity: 1; } 50% { opacity: 0.25; } 100% { opacity: 1; } }
    .up-meet-countdown { font-size: 0.8rem; color: var(--up-muted); margin-top: 8px; }
    .up-meet-countdown strong { color: var(--up-text); }
    .up-meet-link-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 10px; }
    .up-meet-link-pill { display: inline-flex; align-items: center; gap: 6px; background: rgba(255,255,255,0.04); border: 1px solid var(--up-border); border-radius: 8px; padding: 5px 10px; font-family: monospace; font-size: 0.78rem; color: var(--up-text); max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .up-meet-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 12px; padding-top: 12px; border-top: 1px solid var(--up-border); }
    .up-meet-join { background: #dc2626; border: 1px solid #dc2626; color: #fff; border-radius: 10px; padding: 9px 14px; font-size: 0.86rem; font-weight: 600; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; }
    .up-meet-join:hover { background: #b91c1c; color: #fff; }
    .up-meet-join.is-disabled { opacity: 0.55; cursor: not-allowed; filter: grayscale(0.4); }
    .up-meet-ghost { background: rgba(255,255,255,0.04); border: 1px solid var(--up-border); color: var(--up-muted); border-radius: 10px; padding: 9px 14px; font-size: 0.84rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
    .up-meet-ghost:hover { color: var(--up-text); border-color: #6366f1; }
    .up-meet-empty { text-align: center; padding: 48px 16px; color: var(--up-muted); }
    .up-meet-empty i { font-size: 2.4rem; opacity: 0.25; display: block; margin-bottom: 12px; }
    html[data-theme="light"] .up-meet-link-pill,
    html[data-theme="light"] .up-meet-ghost { background: #f8fafc; border-color: #e2e8f0; }
    html[data-theme="light"] .up-meet-ghost:hover { color: #0f172a; border-color: #6366f1; }
</style>

<div class="up-stats" style="margin-bottom: 18px;">
    <div class="up-stat">
        <div class="up-stat-icon blue"><i class="fas fa-video"></i></div>
        <div>
            <div class="up-stat-label">Total Meetings</div>
            <div class="up-stat-value"><?= (int) $counts['total'] ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon amber"><i class="fas fa-calendar-clock"></i></div>
        <div>
            <div class="up-stat-label">Upcoming</div>
            <div class="up-stat-value"><?= (int) $counts['scheduled'] ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon green"><i class="fas fa-broadcast-tower"></i></div>
        <div>
            <div class="up-stat-label">Live Now</div>
            <div class="up-stat-value"><?= (int) $counts['live'] ?></div>
        </div>
    </div>
    <div class="up-stat">
        <div class="up-stat-icon red"><i class="fas fa-circle-check"></i></div>
        <div>
            <div class="up-stat-label">Completed</div>
            <div class="up-stat-value"><?= (int) $counts['completed'] ?></div>
        </div>
    </div>
</div>

<div class="up-card">
    <?php if (empty($meetings)): ?>
        <div class="up-meet-empty">
            <i class="fas fa-video"></i>
            <p style="margin:0;">No live meetings have been scheduled for your account yet.</p>
        </div>
    <?php else: ?>
        <div class="up-meet-list">
            <?php foreach ($meetings as $m):
                $state   = (string) ($m['_state'] ?? 'scheduled');
                $join    = is_array($m['_join'] ?? null) ? $m['_join'] : ['open' => false, 'start_ts' => 0, 'end_ts' => 0, 'early_open_ts' => 0, 'late_close_ts' => 0];
                $parsed  = function_exists('gmeet_parse_schedule') ? gmeet_parse_schedule($m) : null;
                $startDt = $parsed[0] ?? null;
                $endDt   = $parsed[1] ?? null;
                $tzLabel = (string) ($m['timezone'] ?? 'Asia/Dhaka');
                $meetLink = trim((string) ($m['meet_link'] ?? ''));
                $isOpen   = ! empty($join['open']);
                $isExplicitLive = strtolower((string) ($m['status'] ?? '')) === 'live' ? '1' : '0';

                $badgeLabel = ['scheduled' => 'Upcoming', 'live' => 'Live Now', 'ended' => 'Ended', 'completed' => 'Completed', 'cancelled' => 'Cancelled'][$state] ?? ucfirst($state);
                $btnLabel = $isOpen ? 'Join Google Meet' : ($state === 'scheduled' ? 'Opens Before Start' : ($state === 'cancelled' ? 'Cancelled' : ($state === 'completed' ? 'Completed' : 'Meeting Ended')));
            ?>
            <div class="up-meet-card <?= $state === 'live' ? 'is-live' : '' ?>"
                 data-meet-card
                 data-state="<?= $h($state) ?>"
                 data-explicit-live="<?= $isExplicitLive ?>"
                 data-start-ts="<?= (int) $join['start_ts'] ?>"
                 data-end-ts="<?= (int) $join['end_ts'] ?>"
                 data-early-open-ts="<?= (int) $join['early_open_ts'] ?>"
                 data-late-close-ts="<?= (int) $join['late_close_ts'] ?>">

                <div class="up-meet-head">
                    <div>
                        <h3 class="up-meet-title"><?= $h($m['title'] ?? 'Live Meeting') ?></h3>
                        <div class="up-meet-meta">
                            <span><i class="fas fa-calendar-day"></i> <?= $h($startDt ? $startDt->format('d M Y, h:i A') : (string) ($m['scheduled_start'] ?? '')) ?></span>
                            <span><i class="fas fa-clock"></i> <?= (int) ($m['duration_minutes'] ?? 30) ?> min<?= $endDt ? ' (until ' . $h($endDt->format('h:i A')) . ')' : '' ?></span>
                            <span><i class="fas fa-globe"></i> <?= $h($tzLabel) ?></span>
                            <?php if (! empty($m['order_id'])): ?>
                                <span><i class="fas fa-box"></i> Order #<?= (int) $m['order_id'] ?><?= ! empty($m['order_project']) ? ' — ' . $h($m['order_project']) : (! empty($m['order_service']) ? ' — ' . $h($m['order_service']) : '') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="up-meet-badge <?= $h($state) ?>"><?= $h($badgeLabel) ?></span>
                </div>

                <?php if (! empty($m['description'])): ?>
                    <p class="up-meet-desc"><?= nl2br($h($m['description'])) ?></p>
                <?php endif; ?>

                <div class="up-meet-countdown">
                    <?php if ($state === 'live'): ?>
                        <strong>Meeting is live now.</strong> Join the Google Meet below.
                    <?php elseif ($state === 'scheduled' && $startDt): ?>
                        Starts at <strong><?= $h($startDt->format('d M Y, h:i A')) ?></strong> (<?= $h($tzLabel) ?>).
                    <?php elseif ($state === 'cancelled'): ?>
                        This meeting was cancelled.
                    <?php elseif ($state === 'completed'): ?>
                        This meeting has been completed.
                    <?php else: ?>
                        Meeting time has ended.
                    <?php endif; ?>
                </div>

                <?php if ($meetLink !== ''): ?>
                <div class="up-meet-link-row">
                    <span class="up-meet-link-pill"><i class="fas fa-link"></i> <?= $h($meetLink) ?></span>
                    <button type="button" class="up-meet-ghost up-meet-copy" data-copy="<?= $h($meetLink) ?>"><i class="fas fa-copy"></i> Copy Link</button>
                </div>
                <?php endif; ?>

                <div class="up-meet-actions">
                    <?php if ($meetLink !== ''): ?>
                        <a href="<?= $h($meetLink) ?>" target="_blank" rel="noopener"
                           class="up-meet-join js-meet-open <?= $isOpen ? '' : 'is-disabled' ?>"
                           aria-disabled="<?= $isOpen ? 'false' : 'true' ?>">
                            <i class="fas fa-video"></i> <span class="js-meet-label"><?= $h($btnLabel) ?></span>
                        </a>
                    <?php else: ?>
                        <span class="up-meet-ghost" style="cursor:default;"><i class="fas fa-link-slash"></i> Meet link not available yet</span>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
(function() {
    document.querySelectorAll('.up-meet-copy').forEach(function(btn) {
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
            btn.innerHTML = '<i class="fas fa-check"></i> Copied';
            setTimeout(function() { btn.innerHTML = orig; }, 1400);
        });
    });

    document.querySelectorAll('.js-meet-open').forEach(function(a) {
        a.addEventListener('click', function(e) {
            if (a.classList.contains('is-disabled')) {
                e.preventDefault();
            }
        });
    });

    function fmtDur(sec) {
        sec = Math.max(0, Math.floor(sec));
        var d = Math.floor(sec / 86400);
        var h = Math.floor((sec % 86400) / 3600);
        var m = Math.floor((sec % 3600) / 60);
        var s = sec % 60;
        if (d > 0) return d + 'd ' + h + 'h ' + m + 'm';
        if (h > 0) return h + 'h ' + m + 'm';
        if (m > 0) return m + 'm ' + s + 's';
        return s + 's';
    }

    function setMeetBtn(btn, open, label) {
        if (!btn) return;
        btn.classList.toggle('is-disabled', !open);
        btn.setAttribute('aria-disabled', open ? 'false' : 'true');
        var lbl = btn.querySelector('.js-meet-label');
        if (lbl && label) lbl.textContent = label;
    }

    function updateCountdowns() {
        var now = Math.floor(Date.now() / 1000);
        document.querySelectorAll('[data-meet-card]').forEach(function(card) {
            var state = card.getAttribute('data-state') || '';
            if (state === 'cancelled' || state === 'completed') return;

            var startTs = parseInt(card.getAttribute('data-start-ts') || '0', 10);
            var endTs   = parseInt(card.getAttribute('data-end-ts') || '0', 10);
            var earlyTs = parseInt(card.getAttribute('data-early-open-ts') || '0', 10);
            var lateTs  = parseInt(card.getAttribute('data-late-close-ts') || '0', 10);
            var explicitLive = card.getAttribute('data-explicit-live') === '1';
            if (!startTs || !endTs) return;

            var btn   = card.querySelector('.js-meet-open');
            var badge = card.querySelector('.up-meet-badge');
            var cd    = card.querySelector('.up-meet-countdown');

            if (now < startTs && !explicitLive) {
                if (badge) { badge.textContent = 'Upcoming'; badge.className = 'up-meet-badge scheduled'; }
                if (now >= earlyTs) {
                    setMeetBtn(btn, true, 'Join Google Meet');
                    if (cd) cd.innerHTML = 'Join window is open — meeting starts in <strong>' + fmtDur(startTs - now) + '</strong>.';
                } else {
                    setMeetBtn(btn, false, 'Opens in ' + fmtDur(earlyTs - now));
                    if (cd) cd.innerHTML = 'Meeting opens in <strong>' + fmtDur(earlyTs - now) + '</strong> (starts in ' + fmtDur(startTs - now) + ').';
                }
            } else if (now <= endTs) {
                if (badge) { badge.textContent = 'Live Now'; badge.className = 'up-meet-badge live'; }
                setMeetBtn(btn, true, 'Join Google Meet');
                if (cd) cd.innerHTML = '<strong>Meeting is live now</strong> — ends in ' + fmtDur(endTs - now) + '.';
            } else if (now <= lateTs) {
                if (badge) { badge.textContent = 'Live Now'; badge.className = 'up-meet-badge live'; }
                setMeetBtn(btn, true, 'Join Google Meet');
                if (cd) cd.innerHTML = 'Meeting ended — join window closes in ' + fmtDur(lateTs - now) + '.';
            } else {
                if (badge) { badge.textContent = 'Ended'; badge.className = 'up-meet-badge ended'; }
                setMeetBtn(btn, false, 'Meeting Ended');
                if (cd) cd.innerHTML = 'Meeting time has ended.';
            }
        });
    }

    updateCountdowns();
    setInterval(updateCountdowns, 1000);
})();
</script>
