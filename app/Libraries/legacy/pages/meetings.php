<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();
require_once dirname(__DIR__) . '/google_meet.php';

$conn = gmeet_pdo();
gmeet_ensure_tables($conn);

$adminId  = (int) ($_SESSION['user_id'] ?? 0);
$settings = gmeet_get_settings($conn);
$apiReady = gmeet_api_ready($settings);

$defaultTz = trim((string) ($settings['google_meet_timezone'] ?? ''));
if ($defaultTz === '') {
    $defaultTz = 'Asia/Dhaka';
}
try {
    new DateTimeZone($defaultTz);
} catch (Throwable $e) {
    $defaultTz = 'Asia/Dhaka';
}
$defaultDuration = max(5, (int) ($settings['google_meet_default_duration'] ?? 30));
try {
    $defaultNow = new DateTime('now', new DateTimeZone($defaultTz));
} catch (Throwable $e) {
    $defaultNow = new DateTime('now', new DateTimeZone('Asia/Dhaka'));
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_meeting' || $action === 'update_meeting') {
        $meetingId    = (int) ($_POST['meeting_id'] ?? 0);
        $title        = trim((string) ($_POST['title'] ?? ''));
        $clientUserId = (int) ($_POST['client_user_id'] ?? 0);
        $meetingDate  = trim((string) ($_POST['meeting_date'] ?? ''));
        $meetingTime  = trim((string) ($_POST['meeting_time'] ?? ''));

        $backUrl = ADMIN_URL . '/pages/meetings.php' . ($meetingId > 0 ? '?edit=' . $meetingId . '#meetingForm' : '#meetingForm');

        if ($title === '') {
            gmeet_flash_set('error', 'Meeting title is required.');
            header('Location: ' . $backUrl);
            exit;
        }
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $meetingDate) || ! preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $meetingTime)) {
            gmeet_flash_set('error', 'Please provide a valid meeting date and time.');
            header('Location: ' . $backUrl);
            exit;
        }
        $scheduledStart = $meetingDate . ' ' . (strlen($meetingTime) === 5 ? $meetingTime . ':00' : $meetingTime);

        $clientName  = '';
        $clientEmail = '';
        if ($clientUserId > 0) {
            $cStmt = $conn->prepare("SELECT id, username, full_name, email FROM users WHERE id = ? LIMIT 1");
            $cStmt->execute([$clientUserId]);
            $client = $cStmt->fetch();
            if (! $client) {
                gmeet_flash_set('error', 'Selected client was not found.');
                header('Location: ' . $backUrl);
                exit;
            }
            $clientName  = trim((string) ($client['full_name'] ?? '')) ?: (string) ($client['username'] ?? '');
            $clientEmail = (string) ($client['email'] ?? '');
        } else {
            $clientUserId = 0;
        }

        if ($action === 'create_meeting') {
            if (! $apiReady) {
                gmeet_flash_set('error', 'Google Meet API is not connected. Please connect it in Settings → Google Setup → Google Meet; after that, creating a meeting will automatically generate a Google Meet link.');
                header('Location: ' . $backUrl);
                exit;
            }

            $meetingData = [
                'title'            => $title,
                'description'      => '',
                'client_email'     => $clientEmail,
                'scheduled_start'  => $scheduledStart,
                'duration_minutes' => $defaultDuration,
                'timezone'         => $defaultTz,
            ];

            $created = gmeet_create_calendar_event($meetingData, $settings, $conn);
            if (empty($created['ok'])) {
                gmeet_flash_set('error', 'Could not create Google Meet link: ' . (string) ($created['error'] ?? 'Unknown error'));
                header('Location: ' . $backUrl);
                exit;
            }

            $meetLink        = (string) $created['meet_link'];
            $meetingCode     = (string) ($created['meeting_code'] ?? '');
            $calendarEventId = (string) ($created['calendar_event_id'] ?? '');

            $stmt = $conn->prepare("INSERT INTO google_meet_meetings
                (title, description, client_user_id, client_name, client_email, order_id, meet_link, meeting_code, calendar_event_id, scheduled_start, duration_minutes, timezone, status, created_by, created_at, updated_at)
                VALUES (?, NULL, ?, ?, ?, NULL, ?, ?, ?, ?, ?, ?, 'scheduled', ?, NOW(), NOW())");
            $stmt->execute([
                $title,
                $clientUserId > 0 ? $clientUserId : null,
                $clientName !== '' ? $clientName : null,
                $clientEmail !== '' ? $clientEmail : null,
                $meetLink,
                $meetingCode !== '' ? $meetingCode : null,
                $calendarEventId !== '' ? $calendarEventId : null,
                $scheduledStart,
                $defaultDuration,
                $defaultTz,
                $adminId ?: null,
            ]);

            gmeet_flash_set('success', 'Live meeting created with an automatic Google Meet link.');
        } else {
            $existing = gmeet_get_meeting($meetingId, $conn);
            if (! $existing) {
                gmeet_flash_set('error', 'Meeting not found.');
                header('Location: ' . ADMIN_URL . '/pages/meetings.php');
                exit;
            }

            $meetLink         = (string) ($existing['meet_link'] ?? '');
            $meetingCode      = (string) ($existing['meeting_code'] ?? '');
            $calendarEventId  = (string) ($existing['calendar_event_id'] ?? '');
            $existingDuration = max(5, (int) ($existing['duration_minutes'] ?? $defaultDuration));
            $existingTz       = trim((string) ($existing['timezone'] ?? '')) ?: $defaultTz;
            $existingDesc     = (string) ($existing['description'] ?? '');

            $meetingData = [
                'title'            => $title,
                'description'      => $existingDesc,
                'client_email'     => $clientEmail,
                'scheduled_start'  => $scheduledStart,
                'duration_minutes' => $existingDuration,
                'timezone'         => $existingTz,
            ];

            if ($apiReady) {
                if ($calendarEventId !== '') {
                    $upd = gmeet_update_calendar_event($calendarEventId, $meetingData, $settings, $conn);
                    if (empty($upd['ok'])) {
                        gmeet_flash_set('error', 'Meeting saved, but Google Calendar update failed: ' . (string) ($upd['error'] ?? 'Unknown error'));
                    }
                } elseif ($meetLink === '') {
                    $created = gmeet_create_calendar_event($meetingData, $settings, $conn);
                    if (empty($created['ok'])) {
                        gmeet_flash_set('error', 'Could not create Google Meet link: ' . (string) ($created['error'] ?? 'Unknown error'));
                        header('Location: ' . $backUrl);
                        exit;
                    }
                    $meetLink        = (string) $created['meet_link'];
                    $meetingCode     = (string) ($created['meeting_code'] ?? '');
                    $calendarEventId = (string) ($created['calendar_event_id'] ?? '');
                }
            } elseif ($meetLink === '') {
                gmeet_flash_set('error', 'Google Meet API is not connected. Please connect it in Settings → Google Setup → Google Meet to generate a Google Meet link.');
                header('Location: ' . $backUrl);
                exit;
            }

            $newStatus = in_array((string) $existing['status'], ['cancelled', 'completed'], true) ? 'scheduled' : (string) $existing['status'];
            $resetTimes = $newStatus === 'scheduled';

            $stmt = $conn->prepare("UPDATE google_meet_meetings SET
                title = ?, client_user_id = ?, client_name = ?, client_email = ?,
                meet_link = ?, meeting_code = ?, calendar_event_id = ?, scheduled_start = ?,
                status = ?, started_at = " . ($resetTimes ? 'NULL' : 'started_at') . ", ended_at = " . ($resetTimes ? 'NULL' : 'ended_at') . ", updated_at = NOW()
                WHERE id = ?");
            $stmt->execute([
                $title,
                $clientUserId > 0 ? $clientUserId : null,
                $clientName !== '' ? $clientName : null,
                $clientEmail !== '' ? $clientEmail : null,
                $meetLink,
                $meetingCode !== '' ? $meetingCode : null,
                $calendarEventId !== '' ? $calendarEventId : null,
                $scheduledStart,
                $newStatus,
                $meetingId,
            ]);

            if (empty($_SESSION['gmeet_flash'])) {
                gmeet_flash_set('success', 'Meeting updated successfully.');
            }
        }
    } elseif ($action === 'start_meeting') {
        $id = (int) ($_POST['meeting_id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE google_meet_meetings SET status = 'live', started_at = COALESCE(started_at, NOW()), ended_at = NULL, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            gmeet_flash_set('success', 'Meeting started. You can now join the Google Meet.');
        }
    } elseif ($action === 'complete_meeting') {
        $id = (int) ($_POST['meeting_id'] ?? 0);
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE google_meet_meetings SET status = 'completed', ended_at = NOW(), updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            gmeet_flash_set('success', 'Meeting marked as completed.');
        }
    } elseif ($action === 'cancel_meeting') {
        $id = (int) ($_POST['meeting_id'] ?? 0);
        if ($id > 0) {
            $m = gmeet_get_meeting($id, $conn);
            if ($m && ! empty($m['calendar_event_id']) && $apiReady) {
                gmeet_delete_calendar_event((string) $m['calendar_event_id'], $settings, $conn);
            }
            $stmt = $conn->prepare("UPDATE google_meet_meetings SET status = 'cancelled', ended_at = COALESCE(ended_at, NOW()), updated_at = NOW() WHERE id = ?");
            $stmt->execute([$id]);
            gmeet_flash_set('success', 'Meeting cancelled.');
        }
    } elseif ($action === 'delete_meeting') {
        $id = (int) ($_POST['meeting_id'] ?? 0);
        if ($id > 0) {
            $m = gmeet_get_meeting($id, $conn);
            if ($m && ! empty($m['calendar_event_id']) && $apiReady) {
                gmeet_delete_calendar_event((string) $m['calendar_event_id'], $settings, $conn);
            }
            $stmt = $conn->prepare("DELETE FROM google_meet_meetings WHERE id = ?");
            $stmt->execute([$id]);
            gmeet_flash_set('success', 'Meeting deleted.');
        }
    }

    header('Location: ' . ADMIN_URL . '/pages/meetings.php');
    exit;
}

$flash       = gmeet_flash_get();
$stateFilter = strtolower(trim((string) ($_GET['state'] ?? 'all')));
$allowedStates = ['all', 'scheduled', 'live', 'ended', 'completed', 'cancelled'];
if (! in_array($stateFilter, $allowedStates, true)) {
    $stateFilter = 'all';
}
$search = trim((string) ($_GET['q'] ?? ''));

$allMeetings = gmeet_list_meetings($conn, ['q' => $search]);
$counts      = ['all' => count($allMeetings), 'scheduled' => 0, 'live' => 0, 'ended' => 0, 'completed' => 0, 'cancelled' => 0];
foreach ($allMeetings as $m) {
    $st = (string) ($m['_state'] ?? 'scheduled');
    $counts[$st] = ($counts[$st] ?? 0) + 1;
}
$meetings = $stateFilter === 'all'
    ? $allMeetings
    : array_values(array_filter($allMeetings, static fn ($m) => ($m['_state'] ?? '') === $stateFilter));

$editId  = (int) ($_GET['edit'] ?? 0);
$editRow = $editId > 0 ? gmeet_get_meeting($editId, $conn) : null;

$clients = gmeet_clients($conn);

$form = [
    'id'             => (int) ($editRow['id'] ?? 0),
    'title'          => (string) ($editRow['title'] ?? ''),
    'client_user_id' => (int) ($editRow['client_user_id'] ?? 0),
    'meeting_date'   => ! empty($editRow['scheduled_start']) ? substr((string) $editRow['scheduled_start'], 0, 10) : $defaultNow->format('Y-m-d'),
    'meeting_time'   => ! empty($editRow['scheduled_start']) ? substr((string) $editRow['scheduled_start'], 11, 5) : $defaultNow->format('H:i'),
];
$canSubmit = $apiReady || ($editRow && trim((string) ($editRow['meet_link'] ?? '')) !== '');

$page_title   = "Live Meetings";
$current_page = "meetings.php";
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <style>
        .page-header { text-align: left; margin-bottom: 1.75rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.25rem; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px; }
        .stats-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
        @media (max-width: 992px) { .stats-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 576px) { .stats-grid { grid-template-columns: 1fr; } }
        .stat-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.15rem 1.25rem; display: flex; align-items: center; justify-content: space-between; }
        .stat-label { font-size: 0.72rem; text-transform: uppercase; letter-spacing: 0.6px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.35rem; }
        .stat-value { font-size: 1.55rem; font-weight: 800; color: #fff; line-height: 1.1; }
        .stat-icon { width: 42px; height: 42px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; background: var(--bg-input); border: 1px solid var(--border-color); color: var(--primary); }
        .admin-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3); padding: 1.5rem; margin-bottom: 1.25rem; }
        .form-label-dark { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; color: var(--text-muted); font-weight: 700; margin-bottom: 0.38rem; }
        .form-control-dark { width: 100%; background: var(--bg-input); border: 1px solid var(--border-color); color: #fff; border-radius: 8px; padding: 0.52rem 0.85rem; font-size: 0.86rem; outline: none; }
        .form-control-dark:focus { border-color: var(--primary); }
        .mt-form-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1rem; }
        @media (max-width: 600px) { .mt-form-grid { grid-template-columns: 1fr; } }
        .premium-btn { background: var(--primary); border: 1px solid var(--primary); color: #fff; padding: 0.52rem 1rem; border-radius: 8px; font-weight: 600; font-size: 0.84rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .premium-btn:hover { opacity: 0.92; color: #fff; }
        .premium-btn[disabled] { opacity: 0.5; cursor: not-allowed; }
        .btn-ghost { background: var(--bg-input); border: 1px solid var(--border-color); color: var(--text-muted); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-ghost:hover { border-color: var(--primary); color: #fff; }
        .btn-danger-soft { background: rgba(var(--danger-rgb), 0.12); border: 1px solid rgba(var(--danger-rgb), 0.3); color: var(--danger); padding: 0.48rem 0.85rem; border-radius: 8px; font-size: 0.82rem; font-weight: 600; text-decoration: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; }
        .btn-danger-soft:hover { background: rgba(var(--danger-rgb), 0.2); color: #fff; }
        .alert-box { padding: 0.85rem 1rem; border-radius: 10px; font-size: 0.86rem; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px; }
        .alert-success { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .alert-error { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
        .mt-info-note { background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 8px; padding: 0.7rem 0.9rem; font-size: 0.82rem; color: var(--text-muted); line-height: 1.55; margin-bottom: 1rem; }
        .mt-info-note.ok { border-color: rgba(var(--success-rgb), 0.3); color: var(--success); }
        .mt-info-note.warn { border-color: rgba(245, 158, 11, 0.3); color: #fbbf24; }
        .mt-info-note a { color: inherit; text-decoration: underline; }
        .mt-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 1rem; }
        .mt-tab { padding: 6px 12px; border-radius: 8px; font-size: 0.8rem; font-weight: 600; text-decoration: none; color: var(--text-muted); background: var(--bg-input); border: 1px solid var(--border-color); display: inline-flex; align-items: center; gap: 6px; }
        .mt-tab:hover { color: #fff; border-color: var(--primary); }
        .mt-tab.active { background: var(--primary); border-color: var(--primary); color: #fff; }
        .mt-tab span { background: rgba(255,255,255,0.12); padding: 1px 6px; border-radius: 6px; font-size: 0.72rem; }
        .mt-list { display: flex; flex-direction: column; gap: 1rem; }
        .mt-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 1.25rem 1.35rem; }
        .mt-card.is-live { border-color: rgba(var(--success-rgb), 0.45); box-shadow: 0 0 0 1px rgba(var(--success-rgb), 0.15); }
        .mt-card-head { display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem; flex-wrap: wrap; margin-bottom: 0.65rem; }
        .mt-card-title { font-size: 1.05rem; font-weight: 700; color: #fff; margin: 0 0 4px; }
        .mt-card-meta { display: flex; flex-wrap: wrap; gap: 10px 16px; font-size: 0.8rem; color: var(--text-muted); }
        .mt-card-meta i { color: var(--primary); margin-right: 4px; }
        .mt-desc { color: var(--text-muted); font-size: 0.84rem; line-height: 1.6; margin: 0.5rem 0 0; }
        .meet-state-badge { padding: 4px 10px; border-radius: 8px; font-size: 0.7rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap; }
        .meet-state-badge.scheduled { background: rgba(245, 158, 11, 0.14); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.3); }
        .meet-state-badge.live { background: rgba(var(--success-rgb), 0.15); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.35); }
        .meet-state-badge.live::before { content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--success); display: inline-block; animation: mtPulse 1.2s infinite; }
        .meet-state-badge.ended { background: rgba(148, 163, 184, 0.14); color: #94a3b8; border: 1px solid rgba(148, 163, 184, 0.3); }
        .meet-state-badge.completed { background: rgba(var(--success-rgb), 0.12); color: var(--success); border: 1px solid rgba(var(--success-rgb), 0.25); }
        .meet-state-badge.cancelled { background: rgba(var(--danger-rgb), 0.12); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.25); }
        @keyframes mtPulse { 0% { opacity: 1; } 50% { opacity: 0.25; } 100% { opacity: 1; } }
        .mt-link-row { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 0.85rem; }
        .mt-link-pill { display: inline-flex; align-items: center; gap: 6px; background: var(--bg-input); border: 1px solid var(--border-color); border-radius: 8px; padding: 5px 10px; font-family: monospace; font-size: 0.78rem; color: #fff; max-width: 100%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
        .mt-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-top: 0.9rem; padding-top: 0.85rem; border-top: 1px solid var(--border-color); }
        .mt-actions form { display: inline; margin: 0; }
        .js-meet-open.is-disabled { opacity: 0.55; cursor: not-allowed; filter: grayscale(0.4); }
        .meet-countdown { font-size: 0.8rem; color: var(--text-muted); margin-top: 0.55rem; }
        .meet-countdown strong { color: #fff; }
        .mt-empty { text-align: center; padding: 42px 16px; color: var(--text-muted); }
        .mt-empty i { font-size: 2.2rem; opacity: 0.3; display: block; margin-bottom: 10px; }
    </style>

    <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h6 class="text-uppercase text-danger fw-bold mb-2" style="letter-spacing: 4px; font-size: 0.75rem;">Meetings // Live Sessions</h6>
            <h1>Live Meetings</h1>
            <p style="color: var(--text-muted); margin: 6px 0 0; font-size: 0.86rem;">Create Google Meet sessions, assign them to clients with a scheduled time and launch meetings when it is time.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap align-items-center">
            <span class="meet-state-badge <?php echo $apiReady ? 'live' : 'scheduled'; ?>">
                <i class="fas <?php echo $apiReady ? 'fa-plug-circle-check' : 'fa-plug-circle-xmark'; ?>"></i>
                <?php echo $apiReady ? 'Google Meet API Connected' : 'Google Meet API Not Connected'; ?>
            </span>
            <a href="google_setup.php?tab=meet" class="btn-ghost"><i class="fas fa-gear"></i> Google Meet Settings</a>
        </div>
    </div>

    <?php if ($flash): ?>
        <div class="alert-box <?php echo $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>">
            <i class="fas <?php echo $flash['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle'; ?>"></i>
            <span><?php echo gmeet_h($flash['text']); ?></span>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div>
                <div class="stat-label">Total Meetings</div>
                <div class="stat-value"><?php echo number_format($counts['all']); ?></div>
            </div>
            <div class="stat-icon"><i class="fas fa-video"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Upcoming</div>
                <div class="stat-value"><?php echo number_format($counts['scheduled']); ?></div>
            </div>
            <div class="stat-icon" style="color: #fbbf24;"><i class="fas fa-calendar-clock"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Live Now</div>
                <div class="stat-value"><?php echo number_format($counts['live']); ?></div>
            </div>
            <div class="stat-icon" style="color: var(--success);"><i class="fas fa-broadcast-tower"></i></div>
        </div>
        <div class="stat-card">
            <div>
                <div class="stat-label">Completed</div>
                <div class="stat-value"><?php echo number_format($counts['completed'] + $counts['ended']); ?></div>
            </div>
            <div class="stat-icon" style="color: #94a3b8;"><i class="fas fa-circle-check"></i></div>
        </div>
    </div>

    <!-- Create / Edit form -->
    <div class="admin-card" id="meetingForm">
        <h3 style="margin:0 0 1rem; font-size:1.05rem; color:#fff;">
            <i class="fas <?php echo $editRow ? 'fa-pen-to-square' : 'fa-plus-circle'; ?> text-primary me-2"></i>
            <?php echo $editRow ? 'Edit Meeting' : 'Create Live Meeting'; ?>
        </h3>

        <?php if ($apiReady): ?>
            <div class="mt-info-note ok">
                <i class="fas fa-check-circle me-1"></i> Google Meet API is connected — a Google Meet link will be generated automatically when you create a meeting.
            </div>
        <?php else: ?>
            <div class="mt-info-note warn">
                <i class="fas fa-triangle-exclamation me-1"></i> Google Meet API is not connected. <a href="google_setup.php?tab=meet">Connect your Google account in Settings → Google Setup → Google Meet</a>; after that, creating a meeting will automatically generate a Google Meet link.
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="action" value="<?php echo $editRow ? 'update_meeting' : 'create_meeting'; ?>">
            <input type="hidden" name="meeting_id" value="<?php echo (int) $form['id']; ?>">

            <div class="mt-form-grid">
                <div style="grid-column: 1 / -1;">
                    <label class="form-label-dark">Meeting Title *</label>
                    <input type="text" name="title" class="form-control-dark" placeholder="e.g. Project Kickoff / Website Design Review" value="<?php echo gmeet_h($form['title']); ?>" required>
                </div>

                <div style="grid-column: 1 / -1;">
                    <label class="form-label-dark">Assign to Client</label>
                    <select name="client_user_id" id="mtClientSelect" class="form-control-dark">
                        <option value="0">External / No client</option>
                        <?php foreach ($clients as $c):
                            $cName = trim((string) ($c['full_name'] ?? '')) ?: (string) ($c['username'] ?? '');
                        ?>
                            <option value="<?php echo (int) $c['id']; ?>" <?php echo $form['client_user_id'] === (int) $c['id'] ? 'selected' : ''; ?>>
                                <?php echo gmeet_h($cName . ' (' . ($c['email'] ?? '') . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p style="margin:6px 0 0; font-size:0.75rem; color:var(--text-muted);">Leave as External / No client to create an unassigned meeting, or select a client to show it in their user panel.</p>
                </div>

                <div>
                    <label class="form-label-dark">Meeting Date *</label>
                    <input type="date" name="meeting_date" class="form-control-dark" value="<?php echo gmeet_h($form['meeting_date']); ?>" required>
                </div>

                <div>
                    <label class="form-label-dark">Meeting Time *</label>
                    <input type="time" name="meeting_time" class="form-control-dark" value="<?php echo gmeet_h($form['meeting_time']); ?>" required>
                </div>
            </div>

            <p style="margin:0.85rem 0 0; font-size:0.76rem; color:var(--text-muted);">
                <i class="fas fa-wand-magic-sparkles me-1"></i> Google Meet link is generated automatically • Duration: <?php echo (int) $defaultDuration; ?> min • Timezone: <?php echo gmeet_h($defaultTz); ?>
            </p>

            <div class="d-flex gap-2 mt-3 flex-wrap">
                <button type="submit" class="premium-btn" <?php echo $canSubmit ? '' : 'disabled'; ?>>
                    <i class="fas <?php echo $editRow ? 'fa-floppy-disk' : 'fa-video'; ?>"></i>
                    <?php echo $editRow ? 'Update Meeting' : 'Create Meeting'; ?>
                </button>
                <?php if ($editRow): ?>
                    <a href="meetings.php" class="btn-ghost">Cancel Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- Filter tabs + search -->
    <div class="admin-card">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div class="mt-tabs" style="margin-bottom:0;">
                <?php
                $tabLabels = [
                    'all'       => 'All',
                    'scheduled' => 'Upcoming',
                    'live'      => 'Live Now',
                    'ended'     => 'Ended',
                    'completed' => 'Completed',
                    'cancelled' => 'Cancelled',
                ];
                foreach ($tabLabels as $tk => $tl):
                    $qs = ['state' => $tk];
                    if ($search !== '') { $qs['q'] = $search; }
                ?>
                    <a href="meetings.php?<?php echo gmeet_h(http_build_query($qs)); ?>" class="mt-tab <?php echo $stateFilter === $tk ? 'active' : ''; ?>">
                        <?php echo gmeet_h($tl); ?> <span><?php echo (int) ($counts[$tk] ?? 0); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <form method="GET" action="meetings.php" class="d-flex gap-2" style="margin:0;">
                <input type="hidden" name="state" value="<?php echo gmeet_h($stateFilter); ?>">
                <input type="text" name="q" class="form-control-dark" style="width:230px;" placeholder="Search title, client, link..." value="<?php echo gmeet_h($search); ?>">
                <button type="submit" class="btn-ghost"><i class="fas fa-search"></i></button>
            </form>
        </div>

        <?php if (empty($meetings)): ?>
            <div class="mt-empty">
                <i class="fas fa-video"></i>
                <strong style="color:#fff; display:block; margin-bottom:4px;">No meetings found</strong>
                <span>Create a live meeting above and assign it to a client with a scheduled time.</span>
            </div>
        <?php else: ?>
            <div class="mt-list">
                <?php foreach ($meetings as $m):
                    $state   = (string) $m['_state'];
                    $meta    = gmeet_state_meta($state);
                    $join    = is_array($m['_join'] ?? null) ? $m['_join'] : ['open' => false, 'start_ts' => 0, 'end_ts' => 0, 'early_open_ts' => 0, 'late_close_ts' => 0];
                    $parsed  = gmeet_parse_schedule($m);
                    $startDt = $parsed[0] ?? null;
                    $endDt   = $parsed[1] ?? null;
                    $tzLabel = (string) ($m['timezone'] ?? 'Asia/Dhaka');
                    $clientLabel = trim((string) ($m['client_name'] ?? ''));
                    if ($clientLabel === '') {
                        $clientLabel = trim((string) ($m['user_full_name'] ?? '')) ?: (string) ($m['user_username'] ?? '');
                    }
                    $clientEmail = trim((string) ($m['client_email'] ?? '')) ?: (string) ($m['user_email'] ?? '');
                    $isExternal  = $clientLabel === '' && $clientEmail === '';
                    $meetLink    = trim((string) ($m['meet_link'] ?? ''));
                    $isOpen      = ! empty($join['open']);
                    $isExplicitLive = strtolower((string) $m['status']) === 'live' ? '1' : '0';
                    $btnLabel = $isOpen ? 'Join Google Meet' : ($state === 'scheduled' ? 'Opens Before Start' : ($state === 'cancelled' ? 'Cancelled' : ($state === 'completed' ? 'Completed' : 'Meeting Ended')));
                ?>
                <div class="mt-card <?php echo $state === 'live' ? 'is-live' : ''; ?>"
                     data-meet-card
                     data-state="<?php echo gmeet_h($state); ?>"
                     data-explicit-live="<?php echo $isExplicitLive; ?>"
                     data-start-ts="<?php echo (int) $join['start_ts']; ?>"
                     data-end-ts="<?php echo (int) $join['end_ts']; ?>"
                     data-early-open-ts="<?php echo (int) $join['early_open_ts']; ?>"
                     data-late-close-ts="<?php echo (int) $join['late_close_ts']; ?>">

                    <div class="mt-card-head">
                        <div>
                            <h4 class="mt-card-title"><?php echo gmeet_h($m['title']); ?></h4>
                            <div class="mt-card-meta">
                                <span><i class="fas fa-user"></i> <?php echo gmeet_h($isExternal ? 'External / No client' : $clientLabel); ?><?php echo $clientEmail !== '' ? ' (' . gmeet_h($clientEmail) . ')' : ''; ?></span>
                                <?php if (! empty($m['order_id'])): ?>
                                    <span><i class="fas fa-box"></i> Order #<?php echo (int) $m['order_id']; ?><?php echo ! empty($m['order_project']) ? ' — ' . gmeet_h($m['order_project']) : (! empty($m['order_service']) ? ' — ' . gmeet_h($m['order_service']) : ''); ?></span>
                                <?php endif; ?>
                                <span><i class="fas fa-calendar-day"></i> <?php echo gmeet_h($startDt ? $startDt->format('d M Y, h:i A') : (string) $m['scheduled_start']); ?></span>
                                <span><i class="fas fa-clock"></i> <?php echo (int) $m['duration_minutes']; ?> min<?php echo $endDt ? ' (until ' . gmeet_h($endDt->format('h:i A')) . ')' : ''; ?></span>
                                <span><i class="fas fa-globe"></i> <?php echo gmeet_h($tzLabel); ?></span>
                            </div>
                        </div>
                        <span class="meet-state-badge <?php echo gmeet_h($meta['class']); ?>"><?php echo gmeet_h($meta['label']); ?></span>
                    </div>

                    <?php if (! empty($m['description'])): ?>
                        <p class="mt-desc"><?php echo nl2br(gmeet_h($m['description'])); ?></p>
                    <?php endif; ?>

                    <div class="meet-countdown">
                        <?php if ($state === 'live'): ?>
                            <strong>Meeting is live now.</strong> Join the Google Meet below.
                        <?php elseif ($state === 'scheduled' && $startDt): ?>
                            Starts at <strong><?php echo gmeet_h($startDt->format('d M Y, h:i A')); ?></strong> (<?php echo gmeet_h($tzLabel); ?>).
                        <?php elseif ($state === 'cancelled'): ?>
                            This meeting was cancelled.
                        <?php elseif ($state === 'completed'): ?>
                            This meeting has been completed.
                        <?php else: ?>
                            Meeting time has ended.
                        <?php endif; ?>
                    </div>

                    <div class="mt-link-row">
                        <?php if ($meetLink !== ''): ?>
                            <span class="mt-link-pill"><i class="fas fa-link"></i> <?php echo gmeet_h($meetLink); ?></span>
                            <button type="button" class="btn-ghost meet-copy-btn" data-copy="<?php echo gmeet_h($meetLink); ?>"><i class="fas fa-copy"></i> Copy Link</button>
                        <?php else: ?>
                            <span class="mt-link-pill" style="color:var(--text-muted);"><i class="fas fa-link-slash"></i> No Meet link</span>
                        <?php endif; ?>
                    </div>

                    <div class="mt-actions">
                        <?php if ($meetLink !== ''): ?>
                            <a href="<?php echo gmeet_h($meetLink); ?>" target="_blank" rel="noopener"
                               class="premium-btn js-meet-open <?php echo $isOpen ? '' : 'is-disabled'; ?>"
                               aria-disabled="<?php echo $isOpen ? 'false' : 'true'; ?>">
                                <i class="fas fa-video"></i> <span class="js-meet-label"><?php echo gmeet_h($btnLabel); ?></span>
                            </a>
                        <?php endif; ?>

                        <?php if (in_array($state, ['scheduled', 'live'], true)): ?>
                            <?php if ($state === 'scheduled'): ?>
                                <form method="POST" action="">
                                    <input type="hidden" name="action" value="start_meeting">
                                    <input type="hidden" name="meeting_id" value="<?php echo (int) $m['id']; ?>">
                                    <button type="submit" class="btn-ghost"><i class="fas fa-play"></i> Start Now</button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" action="">
                                <input type="hidden" name="action" value="complete_meeting">
                                <input type="hidden" name="meeting_id" value="<?php echo (int) $m['id']; ?>">
                                <button type="submit" class="btn-ghost"><i class="fas fa-circle-check"></i> Mark Completed</button>
                            </form>
                            <form method="POST" action="" onsubmit="return confirm('Cancel this meeting?');">
                                <input type="hidden" name="action" value="cancel_meeting">
                                <input type="hidden" name="meeting_id" value="<?php echo (int) $m['id']; ?>">
                                <button type="submit" class="btn-ghost"><i class="fas fa-ban"></i> Cancel</button>
                            </form>
                        <?php endif; ?>

                        <a href="meetings.php?edit=<?php echo (int) $m['id']; ?>#meetingForm" class="btn-ghost"><i class="fas fa-pen"></i> Edit</a>

                        <form method="POST" action="" onsubmit="return confirm('Delete this meeting permanently?');">
                            <input type="hidden" name="action" value="delete_meeting">
                            <input type="hidden" name="meeting_id" value="<?php echo (int) $m['id']; ?>">
                            <button type="submit" class="btn-danger-soft"><i class="fas fa-trash"></i> Delete</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function() {
    // Copy meet link buttons
    document.querySelectorAll('.meet-copy-btn').forEach(function(btn) {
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

    // Prevent opening disabled meet buttons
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
            var badge = card.querySelector('.meet-state-badge');
            var cd    = card.querySelector('.meet-countdown');

            if (now < startTs && !explicitLive) {
                if (badge) { badge.textContent = 'Upcoming'; badge.className = 'meet-state-badge scheduled'; }
                if (now >= earlyTs) {
                    setMeetBtn(btn, true, 'Join Google Meet');
                    if (cd) cd.innerHTML = 'Join window is open — meeting starts in <strong>' + fmtDur(startTs - now) + '</strong>.';
                } else {
                    setMeetBtn(btn, false, 'Opens in ' + fmtDur(earlyTs - now));
                    if (cd) cd.innerHTML = 'Meeting opens in <strong>' + fmtDur(earlyTs - now) + '</strong> (starts in ' + fmtDur(startTs - now) + ').';
                }
            } else if (now <= endTs) {
                if (badge) { badge.textContent = 'Live Now'; badge.className = 'meet-state-badge live'; }
                setMeetBtn(btn, true, 'Join Google Meet');
                if (cd) cd.innerHTML = '<strong>Meeting is live now</strong> — ends in ' + fmtDur(endTs - now) + '.';
            } else if (now <= lateTs) {
                if (badge) { badge.textContent = 'Live Now'; badge.className = 'meet-state-badge live'; }
                setMeetBtn(btn, true, 'Join Google Meet');
                if (cd) cd.innerHTML = 'Meeting ended — join window closes in ' + fmtDur(lateTs - now) + '.';
            } else {
                if (badge) { badge.textContent = 'Ended'; badge.className = 'meet-state-badge ended'; }
                setMeetBtn(btn, false, 'Meeting Ended');
                if (cd) cd.innerHTML = 'Meeting time has ended.';
            }
        });
    }

    updateCountdowns();
    setInterval(updateCountdowns, 1000);
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
