<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use PDO;

require_once APPPATH . 'Libraries/legacy/tracker.php';

class TrackerController extends BaseController
{
    private const POLL_INTERVAL      = 10;
    private const HEARTBEAT_INTERVAL = 30;
    private const MAX_UPLOAD_BYTES   = 52428800; // 50 MB (supports videos)

    private function pdo(): PDO
    {
        $conn = tracker_pdo();
        tracker_ensure_tables($conn);

        return $conn;
    }

    private function out(array $payload, int $status = 200)
    {
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-Device-Token, Authorization')
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->setJSON($payload);
    }

    private function input(): array
    {
        $ct = strtolower((string) $this->request->getHeaderLine('Content-Type'));
        $data = [];

        if (str_contains($ct, 'application/json')) {
            $decoded = json_decode((string) $this->request->getBody(), true);
            if (is_array($decoded)) {
                $data = $decoded;
            }
        } else {
            $post = $this->request->getPost();
            if (is_array($post) && $post !== []) {
                $data = $post;
            } else {
                $decoded = json_decode((string) $this->request->getBody(), true);
                if (is_array($decoded)) {
                    $data = $decoded;
                }
            }
        }

        return $data;
    }

    private function tokenFromRequest(array $input): string
    {
        $token = trim((string) $this->request->getHeaderLine('X-Device-Token'));
        if ($token === '') {
            $auth = trim((string) $this->request->getHeaderLine('Authorization'));
            if (preg_match('/^Bearer\s+(.+)$/i', $auth, $m)) {
                $token = trim($m[1]);
            }
        }
        if ($token === '') {
            $token = trim((string) ($input['device_token'] ?? $input['token'] ?? ''));
        }

        return $token;
    }

    /**
     * @return array{0: ?array, 1: ?\CodeIgniter\HTTP\Response}
     */
    private function authenticate(PDO $conn, array $input): array
    {
        $token  = $this->tokenFromRequest($input);
        $device = tracker_find_device_by_token($conn, $token);
        if (! $device) {
            return [null, $this->out(['success' => false, 'message' => 'Unauthorized device token.'], 401)];
        }
        if (($device['status'] ?? 'active') !== 'active') {
            return [null, $this->out(['success' => false, 'message' => 'Device is disabled.'], 403)];
        }

        return [$device, null];
    }

    public function options()
    {
        return $this->response
            ->setStatusCode(204)
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Access-Control-Allow-Headers', 'Content-Type, X-Device-Token, Authorization')
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
    }

    /**
     * POST /api/tracker/register
     * Auto-registers a phone using the shared enrollment key and returns a
     * per-device token that is used for all subsequent requests.
     */
    public function register()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();

        $enrollKey = trim((string) ($input['enroll_key'] ?? ''));
        $expected  = tracker_enroll_key($conn);
        if ($enrollKey === '' || ! hash_equals($expected, $enrollKey)) {
            return $this->out(['success' => false, 'message' => 'Invalid enrollment key.'], 403);
        }

        $deviceUid = trim((string) ($input['device_uid'] ?? ''));
        $deviceUid = preg_replace('/[\x00-\x1F\x7F]/', '', $deviceUid);
        if ($deviceUid === '' || strlen($deviceUid) > 128) {
            return $this->out(['success' => false, 'message' => 'device_uid is required (max 128 chars).'], 422);
        }

        $manufacturer = mb_substr(trim((string) ($input['manufacturer'] ?? '')), 0, 120);
        $model        = mb_substr(trim((string) ($input['model'] ?? '')), 0, 120);
        $name         = mb_substr(trim((string) ($input['name'] ?? '')), 0, 120);
        if ($name === '') {
            $name = trim($manufacturer . ' ' . $model) ?: 'Android Device';
        }
        $androidVersion = mb_substr(trim((string) ($input['android_version'] ?? '')), 0, 32);
        $sdkInt         = isset($input['sdk_int']) ? (int) $input['sdk_int'] : null;
        $appVersion     = mb_substr(trim((string) ($input['app_version'] ?? '')), 0, 32);
        $battery        = isset($input['battery']) && $input['battery'] !== '' ? max(0, min(100, (int) $input['battery'])) : null;
        $isCharging     = ! empty($input['is_charging']) ? 1 : 0;
        $isDeviceOwner  = ! empty($input['is_device_owner']) ? 1 : 0;
        $isAdminActive  = ! empty($input['is_admin_active']) ? 1 : 0;
        $fcmToken       = mb_substr(trim((string) ($input['fcm_token'] ?? '')), 0, 255);

        $token     = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $ip        = tracker_client_ip();

        $stmt = $conn->prepare('SELECT * FROM tracker_devices WHERE device_uid = ? LIMIT 1');
        $stmt->execute([$deviceUid]);
        $existing = $stmt->fetch();

        if ($existing) {
            $deviceId = (int) $existing['id'];
            $upd = $conn->prepare('UPDATE tracker_devices SET
                name = ?, model = ?, manufacturer = ?, android_version = ?, sdk_int = ?, app_version = ?,
                battery = ?, is_charging = ?, is_device_owner = ?, is_admin_active = ?,
                device_token_hash = ?, status = \'active\', online_status = 1,
                last_seen_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP
                WHERE id = ?');
            $upd->execute([
                $name !== '' ? $name : (string) ($existing['name'] ?? 'Android Device'),
                $model, $manufacturer, $androidVersion, $sdkInt, $appVersion,
                $battery, $isCharging, $isDeviceOwner, $isAdminActive,
                $tokenHash, $deviceId,
            ]);
            if ($fcmToken !== '') {
                try {
                    $conn->prepare('UPDATE tracker_devices SET fcm_token = ? WHERE id = ?')->execute([$fcmToken, $deviceId]);
                } catch (Throwable $e) {
                }
            }
            tracker_log_event($conn, $deviceId, 'reconnected', 'Device re-registered from ' . $ip, $ip);
        } else {
            $ins = $conn->prepare('INSERT INTO tracker_devices
                (device_uid, name, model, manufacturer, android_version, sdk_int, app_version,
                 battery, is_charging, is_device_owner, is_admin_active, online_status, last_seen_at,
                 device_token_hash, status, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, CURRENT_TIMESTAMP, ?, \'active\', CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)');
            $ins->execute([
                $deviceUid, $name, $model, $manufacturer, $androidVersion, $sdkInt, $appVersion,
                $battery, $isCharging, $isDeviceOwner, $isAdminActive, $tokenHash,
            ]);
            $deviceId = (int) $conn->lastInsertId();
            if ($fcmToken !== '') {
                try {
                    $conn->prepare('UPDATE tracker_devices SET fcm_token = ? WHERE id = ?')->execute([$fcmToken, $deviceId]);
                } catch (Throwable $e) {
                }
            }
            tracker_log_event($conn, $deviceId, 'registered', 'New device registered: ' . $name . ' from ' . $ip, $ip);
        }

        return $this->out([
            'success'            => true,
            'device_id'          => $deviceId,
            'device_token'       => $token,
            'device_name'        => $name,
            'poll_interval'      => self::POLL_INTERVAL,
            'heartbeat_interval' => self::HEARTBEAT_INTERVAL,
            'server_time'        => date('c'),
        ]);
    }

    /**
     * POST /api/tracker/heartbeat
     */
    public function heartbeat()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        $deviceId = (int) $device['id'];
        $sets     = ['last_seen_at = CURRENT_TIMESTAMP', 'online_status = 1', 'updated_at = CURRENT_TIMESTAMP'];
        $params   = [];

        if (array_key_exists('battery', $input) && $input['battery'] !== '' && $input['battery'] !== null) {
            $sets[]   = 'battery = ?';
            $params[] = max(0, min(100, (int) $input['battery']));
        }
        if (array_key_exists('is_charging', $input)) {
            $sets[]   = 'is_charging = ?';
            $params[] = ! empty($input['is_charging']) ? 1 : 0;
        }
        if (array_key_exists('is_device_owner', $input)) {
            $sets[]   = 'is_device_owner = ?';
            $params[] = ! empty($input['is_device_owner']) ? 1 : 0;
        }
        if (array_key_exists('is_admin_active', $input)) {
            $sets[]   = 'is_admin_active = ?';
            $params[] = ! empty($input['is_admin_active']) ? 1 : 0;
        }
        if (! empty($input['app_version'])) {
            $sets[]   = 'app_version = ?';
            $params[] = mb_substr(trim((string) $input['app_version']), 0, 32);
        }
        if (! empty($input['model'])) {
            $sets[]   = 'model = ?';
            $params[] = mb_substr(trim((string) $input['model']), 0, 120);
        }
        if (! empty($input['android_version'])) {
            $sets[]   = 'android_version = ?';
            $params[] = mb_substr(trim((string) $input['android_version']), 0, 32);
        }
        if (! empty($input['fcm_token'])) {
            $sets[]   = 'fcm_token = ?';
            $params[] = mb_substr(trim((string) $input['fcm_token']), 0, 255);
        }

        $params[] = $deviceId;
        $stmt = $conn->prepare('UPDATE tracker_devices SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $stmt->execute($params);

        tracker_evaluate_schedules($conn, $deviceId);
        tracker_maybe_auto_sync_calls($conn, $deviceId);

        if (! empty($input['sim_info'])) {
            tracker_check_sim_change($conn, $deviceId, (string) $input['sim_info']);
        }
        tracker_record_telemetry($conn, $deviceId, [
            'battery'          => array_key_exists('battery', $input) && $input['battery'] !== '' ? (int) $input['battery'] : null,
            'is_charging'      => ! empty($input['is_charging']),
            'network_type'     => (string) ($input['network_type'] ?? ''),
            'ip'               => tracker_client_ip(),
            'storage_free_mb'  => isset($input['storage_free_mb']) ? (int) $input['storage_free_mb'] : 0,
            'storage_total_mb' => isset($input['storage_total_mb']) ? (int) $input['storage_total_mb'] : 0,
        ]);

        $cnt = $conn->prepare("SELECT COUNT(*) FROM tracker_commands WHERE device_id = ? AND status = 'pending'");
        $cnt->execute([$deviceId]);
        $pending = (int) $cnt->fetchColumn();

        $smsCfg = tracker_get_sms_cmd_config($conn, $deviceId);

        return $this->out([
            'success'            => true,
            'device_id'          => $deviceId,
            'pending_commands'   => $pending,
            'live'               => tracker_device_is_watched($device),
            'gallery_paused'     => tracker_gallery_sync_paused($conn, $deviceId),
            'schedules'          => tracker_get_schedules($conn, $deviceId),
            'app_rules'          => tracker_get_app_rules($conn, $deviceId),
            'sms_commands'       => [
                'enabled'         => ! empty($smsCfg['enabled']),
                'pin'             => (string) ($smsCfg['pin'] ?? ''),
                'allowed_numbers' => (string) ($smsCfg['allowed_numbers'] ?? ''),
                'reply_sms'       => ! empty($smsCfg['reply_sms']),
            ],
            'poll_interval'      => self::POLL_INTERVAL,
            'heartbeat_interval' => self::HEARTBEAT_INTERVAL,
            'server_time'        => date('c'),
        ]);
    }

    /**
     * POST /api/tracker/location
     */
    public function location()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        if (! isset($input['lat'], $input['lng']) || ! is_numeric($input['lat']) || ! is_numeric($input['lng'])) {
            return $this->out(['success' => false, 'message' => 'lat and lng are required.'], 422);
        }

        $lat = (float) $input['lat'];
        $lng = (float) $input['lng'];
        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return $this->out(['success' => false, 'message' => 'Invalid coordinates.'], 422);
        }

        $accuracy = isset($input['accuracy']) && is_numeric($input['accuracy']) ? (float) $input['accuracy'] : null;
        $altitude = isset($input['altitude']) && is_numeric($input['altitude']) ? (float) $input['altitude'] : null;
        $speed    = isset($input['speed']) && is_numeric($input['speed']) ? (float) $input['speed'] : null;
        $bearing  = isset($input['bearing']) && is_numeric($input['bearing']) ? (float) $input['bearing'] : null;
        $provider = mb_substr(trim((string) ($input['provider'] ?? '')), 0, 32);

        $deviceId = (int) $device['id'];

        $ins = $conn->prepare('INSERT INTO tracker_locations (device_id, lat, lng, accuracy, altitude, speed, bearing, provider, created_at)
                               VALUES (?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $ins->execute([$deviceId, $lat, $lng, $accuracy, $altitude, $speed, $bearing, $provider !== '' ? $provider : null]);
        $locationId = (int) $conn->lastInsertId();

        $upd = $conn->prepare('UPDATE tracker_devices SET
            last_lat = ?, last_lng = ?, last_accuracy = ?, last_location_at = CURRENT_TIMESTAMP,
            last_seen_at = CURRENT_TIMESTAMP, online_status = 1, updated_at = CURRENT_TIMESTAMP
            WHERE id = ?');
        $upd->execute([$lat, $lng, $accuracy, $deviceId]);

        $geofenceAlerts = tracker_evaluate_geofences($conn, $deviceId, $lat, $lng);

        return $this->out([
            'success'         => true,
            'location_id'     => $locationId,
            'geofence_alerts' => $geofenceAlerts,
            'server_time'     => date('c'),
        ]);
    }

    /**
     * GET|POST /api/tracker/commands?wait=25
     * Live channel: returns pending actions immediately and long-polls up to
     * `wait` seconds (max 25) so actions reach the phone in real time. Also
     * reports whether the admin panel is currently watching the device so the
     * phone can start/stop live screen streaming automatically.
     */
    public function commands()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        $deviceId = (int) $device['id'];

        $wait = (int) ($input['wait'] ?? $this->request->getGet('wait') ?? 0);
        $wait = max(0, min(25, $wait));
        if ($wait > 0) {
            @set_time_limit($wait + 15);
        }

        $touch = $conn->prepare('UPDATE tracker_devices SET last_seen_at = CURRENT_TIMESTAMP, online_status = 1 WHERE id = ?');
        $touch->execute([$deviceId]);

        tracker_evaluate_schedules($conn, $deviceId);
        tracker_maybe_auto_sync_calls($conn, $deviceId);

        $wasWatched = tracker_device_is_watched($device);
        $watched    = $wasWatched;
        $commands   = tracker_poll_commands($conn, $deviceId);

        if (! $commands && $wait > 0) {
            $deadline = microtime(true) + $wait;
            $watchStmt = $conn->prepare('SELECT live_watch_until FROM tracker_devices WHERE id = ? LIMIT 1');
            while (microtime(true) < $deadline) {
                if (connection_aborted()) {
                    break;
                }
                usleep(200000);
                $commands = tracker_poll_commands($conn, $deviceId);
                if ($commands) {
                    break;
                }
                $watchStmt->execute([$deviceId]);
                $until   = $watchStmt->fetchColumn();
                $watched = ! empty($until) && strtotime((string) $until) > time();
                if ($watched !== $wasWatched) {
                    break;
                }
            }
        }

        if ($wait > 0) {
            $touch->execute([$deviceId]);
        }

        return $this->out([
            'success'          => true,
            'commands'         => $commands,
            'live'             => $watched,
            'gallery_paused'   => tracker_gallery_sync_paused($conn, $deviceId),
            'live_interval_ms' => 1500,
            'poll_interval'    => self::POLL_INTERVAL,
            'server_time'      => date('c'),
        ]);
    }

    /**
     * POST /api/tracker/command-result
     */
    public function commandResult()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        $commandId = (int) ($input['command_id'] ?? 0);
        if ($commandId <= 0) {
            return $this->out(['success' => false, 'message' => 'command_id is required.'], 422);
        }

        $status = strtolower(trim((string) ($input['status'] ?? 'completed')));
        $status = in_array($status, ['completed', 'failed'], true) ? $status : 'completed';

        $result = $input['result'] ?? '';
        if (is_array($result) || is_object($result)) {
            $result = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $result = (string) $result;

        $ok = tracker_complete_command($conn, (int) $device['id'], $commandId, $status, $result);

        return $this->out([
            'success' => $ok,
            'message' => $ok ? 'Command result saved.' : 'Command not found for this device.',
            'server_time' => date('c'),
        ], $ok ? 200 : 404);
    }

    /**
     * POST /api/tracker/drive-token
     * Issues a short-lived Google access token so the phone can upload media
     * directly to Drive (no Google sign-in on the device).
     */
    public function driveToken()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }
        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        return $this->out(tracker_drive_token_endpoint($conn, $device));
    }

    /**
     * POST /api/tracker/media
     * Accepts either a multipart file upload, or Drive metadata
     * (drive_file_id, drive_url, media_type) when the phone uploaded directly.
     */
    public function media()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        // Direct-to-Drive path: the phone already uploaded the file and is only
        // reporting the Drive file ID + link (no bytes pass through this server).
        $driveFileId = trim((string) ($_POST['drive_file_id'] ?? $input['drive_file_id'] ?? ''));
        if ($driveFileId !== '' && (empty($_FILES['file']) || ! is_array($_FILES['file']))) {
            $mediaType = strtolower(trim((string) ($_POST['media_type'] ?? $input['media_type'] ?? 'gallery')));
            $mediaType = in_array($mediaType, ['photo', 'screenshot', 'gallery', 'live', 'file', 'audio'], true) ? $mediaType : 'gallery';
            $driveUrl  = trim((string) ($_POST['drive_url'] ?? $input['drive_url'] ?? ''));
            $driveName = trim((string) ($_POST['drive_name'] ?? $input['drive_name'] ?? ''));
            $mime      = trim((string) ($_POST['mime_type'] ?? $input['mime_type'] ?? 'application/octet-stream'));
            $size      = (int) ($_POST['file_size'] ?? $input['file_size'] ?? 0);
            $commandId = (int) ($_POST['command_id'] ?? $input['command_id'] ?? 0);
            if ($driveUrl === '') {
                $driveUrl = 'https://drive.google.com/file/d/' . rawurlencode($driveFileId) . '/view';
            }

            $ins = $conn->prepare('INSERT INTO tracker_media (device_id, command_id, media_type, file_path, mime_type, file_size, created_at)
                                   VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
            $ins->execute([(int) $device['id'], $commandId > 0 ? $commandId : null, $mediaType, $driveUrl, $mime, $size]);
            $mediaId = (int) $conn->lastInsertId();

            $conn->prepare('UPDATE tracker_devices SET last_seen_at = CURRENT_TIMESTAMP, online_status = 1 WHERE id = ?')
                ->execute([(int) $device['id']]);

            return $this->out([
                'success'       => true,
                'media_id'      => $mediaId,
                'media_type'    => $mediaType,
                'drive_file_id' => $driveFileId,
                'drive_name'    => $driveName,
                'url'           => $driveUrl,
                'server_time'   => date('c'),
            ]);
        }

        if (empty($_FILES['file']) || ! is_array($_FILES['file'])) {
            return $this->out(['success' => false, 'message' => 'No file uploaded (field name: file).'], 422);
        }

        $file = $_FILES['file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return $this->out(['success' => false, 'message' => 'Upload failed (code ' . (int) ($file['error'] ?? -1) . ').'], 422);
        }
        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > self::MAX_UPLOAD_BYTES) {
            return $this->out(['success' => false, 'message' => 'File too large (max 50 MB).'], 422);
        }
        if (! is_uploaded_file((string) $file['tmp_name'])) {
            return $this->out(['success' => false, 'message' => 'Invalid upload.'], 422);
        }

        $mime = '';
        if (function_exists('finfo_open')) {
            $fi = finfo_open(FILEINFO_MIME_TYPE);
            if ($fi) {
                $mime = (string) finfo_file($fi, (string) $file['tmp_name']);
                finfo_close($fi);
            }
        }
        if ($mime === '' && function_exists('getimagesize')) {
            $info = @getimagesize((string) $file['tmp_name']);
            if (is_array($info) && ! empty($info['mime'])) {
                $mime = (string) $info['mime'];
            }
        }

        $deviceId  = (int) $device['id'];
        $mediaType = strtolower(trim((string) ($_POST['media_type'] ?? $input['media_type'] ?? 'photo')));
        $mediaType = in_array($mediaType, ['photo', 'screenshot', 'gallery', 'live', 'file', 'audio'], true) ? $mediaType : 'photo';

        $allowed = [
            'image/jpeg'      => 'jpg',
            'image/png'       => 'png',
            'image/webp'      => 'webp',
            'video/mp4'       => 'mp4',
            'video/3gpp'      => '3gp',
            'video/webm'      => 'webm',
            'video/quicktime' => 'mov',
            'video/x-m4v'     => 'm4a',
            'application/mp4' => 'm4a',
            'application/pdf' => 'pdf',
            'text/plain'      => 'txt',
            'text/csv'        => 'csv',
            'application/json' => 'json',
            'application/zip' => 'zip',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx',
            'application/vnd.ms-excel' => 'xls',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => 'xlsx',
            'audio/mpeg'      => 'mp3',
            'audio/mp3'       => 'mp3',
            'audio/mp4'       => 'm4a',
            'audio/x-m4a'     => 'm4a',
            'audio/m4a'       => 'm4a',
            'audio/x-m4b'     => 'm4a',
            'audio/mp4a-latm' => 'm4a',
            'audio/aac'       => 'aac',
            'audio/x-aac'     => 'aac',
            'audio/x-hx-aac-adts' => 'aac',
            'audio/amr'       => 'amr',
            'audio/3gpp'      => '3gp',
            'audio/ogg'       => 'ogg',
            'audio/wav'       => 'wav',
            'audio/x-wav'     => 'wav',
            'audio/webm'      => 'webm',
        ];

        $origName = strtolower((string) ($file['name'] ?? ''));
        $origExt  = pathinfo($origName, PATHINFO_EXTENSION);
        $audioExts = ['m4a', 'mp3', 'aac', 'ogg', 'wav', '3gp', 'amr', 'webm', 'mp4'];

        if ($mediaType === 'audio' && ! isset($allowed[$mime])) {
            if (str_starts_with($mime, 'audio/') || $mime === 'application/octet-stream' || $mime === '' || in_array($origExt, $audioExts, true)) {
                $ext  = in_array($origExt, $audioExts, true) ? ($origExt === 'mp4' ? 'm4a' : $origExt) : 'm4a';
                $mime = $ext === 'mp3' ? 'audio/mpeg' : ($ext === 'aac' ? 'audio/aac' : ($ext === 'ogg' ? 'audio/ogg' : ($ext === 'wav' ? 'audio/wav' : 'audio/mp4')));
            }
        }

        if (! isset($allowed[$mime])) {
            return $this->out(['success' => false, 'message' => 'Unsupported file type (' . $mime . ').'], 422);
        }
        $ext = $allowed[$mime];

        if ($mediaType === 'audio' && in_array($mime, ['video/mp4', 'video/3gpp', 'video/quicktime', 'video/x-m4v', 'application/mp4'], true)) {
            $ext  = 'm4a';
            $mime = 'audio/mp4';
        }
        $commandId = (int) ($_POST['command_id'] ?? $input['command_id'] ?? 0);

        $relDir = 'uploads/tracker/' . $deviceId;
        $absDir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
        if (! is_dir($absDir) && ! @mkdir($absDir, 0775, true) && ! is_dir($absDir)) {
            return $this->out(['success' => false, 'message' => 'Unable to create upload directory.'], 500);
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $ext;
        $absPath  = $absDir . DIRECTORY_SEPARATOR . $filename;
        if (! @move_uploaded_file((string) $file['tmp_name'], $absPath)) {
            return $this->out(['success' => false, 'message' => 'Unable to store uploaded file.'], 500);
        }
        @chmod($absPath, 0644);

        $relPath = $relDir . '/' . $filename;
        $ins = $conn->prepare('INSERT INTO tracker_media (device_id, command_id, media_type, file_path, mime_type, file_size, created_at)
                               VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)');
        $ins->execute([$deviceId, $commandId > 0 ? $commandId : null, $mediaType, $relPath, $mime, (int) $file['size']]);
        $mediaId = (int) $conn->lastInsertId();

        // Keep storage bounded: only the latest live frame per device and up to
        // 1000 gallery items (images + videos) per device are retained.
        if ($mediaType === 'live' || $mediaType === 'gallery') {
            $limit = $mediaType === 'live' ? 1 : 1000;
            $old = $conn->prepare('SELECT id, file_path FROM tracker_media WHERE device_id = ? AND media_type = ? ORDER BY id DESC');
            $old->execute([$deviceId, $mediaType]);
            $rows = $old->fetchAll();
            if (count($rows) > $limit) {
                $del = $conn->prepare('DELETE FROM tracker_media WHERE id = ?');
                foreach (array_slice($rows, $limit) as $orow) {
                    $del->execute([(int) $orow['id']]);
                    $oldAbs = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim((string) $orow['file_path'], '/\\'));
                    if (is_file($oldAbs)) {
                        @unlink($oldAbs);
                    }
                }
            }
        }

        $touch = $conn->prepare('UPDATE tracker_devices SET last_seen_at = CURRENT_TIMESTAMP, online_status = 1 WHERE id = ?');
        $touch->execute([$deviceId]);

        return $this->out([
            'success'     => true,
            'media_id'    => $mediaId,
            'media_type'  => $mediaType,
            'path'        => $relPath,
            'url'         => tracker_media_url($relPath),
            'server_time' => date('c'),
        ]);
    }

    /**
     * POST /api/tracker/snapshot
     * Stores the latest snapshot (sms, call_log, apps, contacts) for a device.
     */
    public function snapshot()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }

        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }

        $kind = strtolower(trim((string) ($input['kind'] ?? '')));
        if (! in_array($kind, ['sms', 'mms', 'call_log', 'apps', 'contacts', 'calendar', 'files', 'notifications', 'chat_screen', 'site_web', 'clipboard', 'fs_list', 'fs_file'], true)) {
            return $this->out(['success' => false, 'message' => 'Unsupported snapshot kind.'], 422);
        }

        $data = $input['data'] ?? null;
        if (! is_array($data)) {
            return $this->out(['success' => false, 'message' => 'data must be an object/array.'], 422);
        }

        $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return $this->out(['success' => false, 'message' => 'Unable to encode snapshot data.'], 422);
        }
        if (strlen($json) > 2097152) {
            return $this->out(['success' => false, 'message' => 'Snapshot too large (max 2 MB).'], 422);
        }

        $deviceId = (int) $device['id'];
        tracker_save_snapshot($conn, $deviceId, $kind, $json);
        tracker_check_keyword_alerts($conn, $deviceId, $kind, $json);

        $touch = $conn->prepare('UPDATE tracker_devices SET last_seen_at = CURRENT_TIMESTAMP, online_status = 1 WHERE id = ?');
        $touch->execute([$deviceId]);

        return $this->out([
            'success'     => true,
            'kind'        => $kind,
            'server_time' => date('c'),
        ]);
    }

    /**
     * POST /api/tracker/webrtc/signal
     */
    public function webrtcSignal()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }
        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }
        $type = strtolower(trim((string) ($input['signal_type'] ?? '')));
        if (! in_array($type, ['offer', 'answer', 'ice', 'stop'], true)) {
            return $this->out(['success' => false, 'message' => 'Invalid signal_type.'], 422);
        }
        $id = tracker_push_webrtc_signal($conn, (int) $device['id'], 'device', $type, $input['payload'] ?? []);

        return $this->out(['success' => $id > 0, 'signal_id' => $id]);
    }

    /**
     * GET /api/tracker/webrtc/signals?after=0
     */
    public function webrtcSignals()
    {
        if (strtoupper($this->request->getMethod()) === 'OPTIONS') {
            return $this->options();
        }
        $conn  = $this->pdo();
        $input = $this->input();
        [$device, $err] = $this->authenticate($conn, $input);
        if ($err) {
            return $err;
        }
        $after = (int) ($input['after'] ?? $this->request->getGet('after') ?? 0);
        $signals = tracker_fetch_webrtc_signals($conn, (int) $device['id'], 'admin', max(0, $after));

        return $this->out(['success' => true, 'signals' => $signals]);
    }
}
