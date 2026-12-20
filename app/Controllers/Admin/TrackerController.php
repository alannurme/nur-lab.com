<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use PDO;

require_once APPPATH . 'Libraries/legacy/tracker.php';
require_once APPPATH . 'Libraries/legacy/tracker_builder.php';

class TrackerController extends BaseController
{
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

    private function adminName(): string
    {
        $name = trim((string) (session('full_name') ?? session('username') ?? 'admin'));

        return $name !== '' ? $name : 'admin';
    }

    private function findDevice(PDO $conn, int $id): ?array
    {
        $stmt = $conn->prepare('SELECT * FROM tracker_devices WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    /**
     * GET /admin/tracker/devices
     */
    public function devices()
    {
        $conn = $this->pdo();
        $rows = $conn->query('SELECT * FROM tracker_devices ORDER BY last_seen_at DESC, id DESC')->fetchAll();

        $devices = [];
        $online  = 0;
        foreach ($rows as $row) {
            $pub = tracker_device_public($row);
            if ($pub['online']) {
                $online++;
            }
            $devices[] = $pub;
        }

        $pending = (int) $conn->query("SELECT COUNT(*) FROM tracker_commands WHERE status = 'pending'")->fetchColumn();

        return $this->out([
            'success'     => true,
            'devices'     => $devices,
            'stats'       => [
                'total'   => count($devices),
                'online'  => $online,
                'offline' => count($devices) - $online,
                'pending' => $pending,
            ],
            'server_time' => date('c'),
        ]);
    }

    /**
     * GET /admin/tracker/device/{id}
     */
    public function device(int $id)
    {
        $conn   = $this->pdo();
        $device = $this->findDevice($conn, $id);
        if (! $device) {
            return $this->out(['success' => false, 'message' => 'Device not found.'], 404);
        }

        $locStmt = $conn->prepare('SELECT id, lat, lng, accuracy, altitude, speed, bearing, provider, created_at
                                   FROM tracker_locations WHERE device_id = ? ORDER BY id DESC LIMIT 40');
        $locStmt->execute([$id]);
        $locations = [];
        foreach ($locStmt->fetchAll() as $loc) {
            $locations[] = [
                'id'         => (int) $loc['id'],
                'lat'        => (float) $loc['lat'],
                'lng'        => (float) $loc['lng'],
                'accuracy'   => $loc['accuracy'] !== null ? (float) $loc['accuracy'] : null,
                'altitude'   => $loc['altitude'] !== null ? (float) $loc['altitude'] : null,
                'speed'      => $loc['speed'] !== null ? (float) $loc['speed'] : null,
                'bearing'    => $loc['bearing'] !== null ? (float) $loc['bearing'] : null,
                'provider'   => (string) ($loc['provider'] ?? ''),
                'created_at' => (string) $loc['created_at'],
            ];
        }

        $mediaStmt = $conn->prepare("SELECT id, command_id, media_type, file_path, mime_type, file_size, created_at
                                     FROM tracker_media WHERE device_id = ? AND media_type <> 'live' ORDER BY id DESC LIMIT 60");
        $mediaStmt->execute([$id]);
        $media = [];
        foreach ($mediaStmt->fetchAll() as $m) {
            $media[] = [
                'id'         => (int) $m['id'],
                'command_id' => $m['command_id'] !== null ? (int) $m['command_id'] : null,
                'media_type' => (string) $m['media_type'],
                'file_path'  => (string) $m['file_path'],
                'url'        => tracker_media_url((string) $m['file_path']),
                'mime_type'  => (string) ($m['mime_type'] ?? ''),
                'file_size'  => $m['file_size'] !== null ? (int) $m['file_size'] : null,
                'created_at' => (string) $m['created_at'],
            ];
        }

        $liveStmt = $conn->prepare("SELECT id, file_path, created_at FROM tracker_media
                                    WHERE device_id = ? AND media_type = 'live' ORDER BY id DESC LIMIT 1");
        $liveStmt->execute([$id]);
        $liveRow = $liveStmt->fetch();
        $live = $liveRow ? [
            'id'         => (int) $liveRow['id'],
            'url'        => tracker_media_url((string) $liveRow['file_path']),
            'created_at' => (string) $liveRow['created_at'],
        ] : null;

        $cmdStmt = $conn->prepare('SELECT id, command, params, status, result, created_by, created_at, sent_at, completed_at
                                   FROM tracker_commands WHERE device_id = ? ORDER BY id DESC LIMIT 40');
        $cmdStmt->execute([$id]);
        $commands = [];
        foreach ($cmdStmt->fetchAll() as $c) {
            $params = null;
            if (! empty($c['params'])) {
                $decoded = json_decode((string) $c['params'], true);
                $params  = is_array($decoded) ? $decoded : null;
            }
            $commands[] = [
                'id'           => (int) $c['id'],
                'command'      => (string) $c['command'],
                'label'        => tracker_command_label((string) $c['command']),
                'params'       => $params,
                'status'       => (string) $c['status'],
                'result'       => (string) ($c['result'] ?? ''),
                'created_by'   => (string) ($c['created_by'] ?? ''),
                'created_at'   => (string) $c['created_at'],
                'sent_at'      => $c['sent_at'] ?? null,
                'completed_at' => $c['completed_at'] ?? null,
            ];
        }

        $evStmt = $conn->prepare('SELECT id, event_type, message, ip_address, created_at
                                  FROM tracker_events WHERE device_id = ? ORDER BY id DESC LIMIT 20');
        $evStmt->execute([$id]);
        $events = [];
        foreach ($evStmt->fetchAll() as $ev) {
            $events[] = [
                'id'         => (int) $ev['id'],
                'event_type' => (string) $ev['event_type'],
                'message'    => (string) ($ev['message'] ?? ''),
                'ip_address' => (string) ($ev['ip_address'] ?? ''),
                'created_at' => (string) $ev['created_at'],
            ];
        }

        return $this->out([
            'success'     => true,
            'device'      => tracker_device_public($device),
            'locations'   => $locations,
            'media'       => $media,
            'live'        => $live,
            'snapshots'   => tracker_get_snapshots($conn, $id),
            'commands'    => $commands,
            'events'      => $events,
            'server_time' => date('c'),
        ]);
    }

    /**
     * POST /admin/tracker/command
     */
    public function command()
    {
        $conn  = $this->pdo();
        $input = $this->input();

        $deviceId = (int) ($input['device_id'] ?? 0);
        $command  = strtolower(trim((string) ($input['command'] ?? '')));
        $catalog  = tracker_command_catalog();

        if ($deviceId <= 0) {
            return $this->out(['success' => false, 'message' => 'device_id is required.'], 422);
        }
        if (! isset($catalog[$command])) {
            return $this->out(['success' => false, 'message' => 'Unsupported command.'], 422);
        }
        if (! $this->findDevice($conn, $deviceId)) {
            return $this->out(['success' => false, 'message' => 'Device not found.'], 404);
        }
        if ($command === 'wipe' && strtoupper(trim((string) ($input['confirm'] ?? ''))) !== 'WIPE') {
            return $this->out(['success' => false, 'message' => 'Type WIPE to confirm the factory reset command.'], 422);
        }

        $params = $input['params'] ?? [];
        if (is_string($params)) {
            $decoded = json_decode($params, true);
            $params  = is_array($decoded) ? $decoded : [];
        }
        if (! is_array($params)) {
            $params = [];
        }

        try {
            $cmdId = tracker_issue_command($conn, $deviceId, $command, $params, $this->adminName());
        } catch (\Throwable $e) {
            return $this->out(['success' => false, 'message' => 'Failed to queue command: ' . $e->getMessage()], 500);
        }

        tracker_log_event($conn, $deviceId, 'command_queued', $command . ' queued by ' . $this->adminName(), tracker_client_ip());

        return $this->out([
            'success'    => true,
            'command_id' => $cmdId,
            'command'    => $command,
            'label'      => $catalog[$command]['label'],
            'message'    => $catalog[$command]['label'] . ' queued. It will run on the next device poll (within ~10 seconds).',
        ]);
    }

    /**
     * POST /admin/tracker/device/{id}/update
     */
    public function updateDevice(int $id)
    {
        $conn   = $this->pdo();
        $device = $this->findDevice($conn, $id);
        if (! $device) {
            return $this->out(['success' => false, 'message' => 'Device not found.'], 404);
        }

        $input  = $this->input();
        $name   = mb_substr(trim((string) ($input['name'] ?? $device['name'])), 0, 120);
        $notes  = mb_substr(trim((string) ($input['notes'] ?? $device['notes'] ?? '')), 0, 2000);
        $status = strtolower(trim((string) ($input['status'] ?? $device['status'])));
        $status = in_array($status, ['active', 'disabled'], true) ? $status : 'active';

        if ($name === '') {
            $name = 'Android Device';
        }

        $stmt = $conn->prepare('UPDATE tracker_devices SET name = ?, notes = ?, status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $stmt->execute([$name, $notes, $status, $id]);

        $fresh = $this->findDevice($conn, $id);

        return $this->out([
            'success' => true,
            'message' => 'Device updated.',
            'device'  => tracker_device_public($fresh ?: $device),
        ]);
    }

    /**
     * POST /admin/tracker/device/{id}/delete
     */
    public function deleteDevice(int $id)
    {
        $conn   = $this->pdo();
        $device = $this->findDevice($conn, $id);
        if (! $device) {
            return $this->out(['success' => false, 'message' => 'Device not found.'], 404);
        }

        $stmt = $conn->prepare('DELETE FROM tracker_devices WHERE id = ?');
        $stmt->execute([$id]);

        // Remove uploaded media files for this device.
        $dir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'tracker' . DIRECTORY_SEPARATOR . $id;
        if (is_dir($dir)) {
            foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
                if (is_file($file)) {
                    @unlink($file);
                }
            }
            @rmdir($dir);
        }

        return $this->out(['success' => true, 'message' => 'Device deleted.']);
    }

    /**
     * POST /admin/tracker/device/{id}/clear-locations
     */
    public function clearLocations(int $id)
    {
        $conn = $this->pdo();
        if (! $this->findDevice($conn, $id)) {
            return $this->out(['success' => false, 'message' => 'Device not found.'], 404);
        }

        $stmt = $conn->prepare('DELETE FROM tracker_locations WHERE device_id = ?');
        $stmt->execute([$id]);

        $upd = $conn->prepare('UPDATE tracker_devices SET last_lat = NULL, last_lng = NULL, last_accuracy = NULL, last_location_at = NULL WHERE id = ?');
        $upd->execute([$id]);

        return $this->out(['success' => true, 'message' => 'Location history cleared.']);
    }

    /**
     * POST /admin/tracker/media/{id}/delete
     */
    public function deleteMedia(int $id)
    {
        $conn = $this->pdo();
        $stmt = $conn->prepare('SELECT * FROM tracker_media WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $media = $stmt->fetch();
        if (! $media) {
            return $this->out(['success' => false, 'message' => 'Media not found.'], 404);
        }

        $rel = ltrim((string) $media['file_path'], '/\\');
        if (str_starts_with($rel, 'uploads/tracker/')) {
            $abs = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        $del = $conn->prepare('DELETE FROM tracker_media WHERE id = ?');
        $del->execute([$id]);

        return $this->out(['success' => true, 'message' => 'Media deleted.']);
    }

    /**
     * POST /admin/tracker/enroll-key
     * Regenerate or set a custom enrollment key.
     */
    public function enrollKey()
    {
        $conn  = $this->pdo();
        $input = $this->input();
        $mode  = strtolower(trim((string) ($input['mode'] ?? 'regenerate')));

        if ($mode === 'set') {
            $key = trim((string) ($input['enroll_key'] ?? ''));
            if (! preg_match('/^[A-Za-z0-9\-_]{8,64}$/', $key)) {
                return $this->out(['success' => false, 'message' => 'Enrollment key must be 8-64 characters (letters, numbers, - or _).'], 422);
            }
            tracker_save_setting($conn, 'tracker_enroll_key', $key);
        } else {
            $key = tracker_generate_enroll_key($conn);
        }

        return $this->out([
            'success'    => true,
            'enroll_key' => $key,
            'message'    => 'Enrollment key updated. Click Generate APK to rebuild the APK with the new key.',
        ]);
    }

    /**
     * POST /admin/tracker/generate-apk
     * Build a fresh APK on the server using the current site base URL and enrollment key.
     */
    public function generateApk()
    {
        $conn      = $this->pdo();
        $baseUrl   = rtrim((string) base_url(), '/');
        $enrollKey = tracker_enroll_key($conn);

        $res = tracker_build_start($baseUrl, $enrollKey);
        if (empty($res['success'])) {
            return $this->out([
                'success' => false,
                'message' => (string) ($res['message'] ?? 'Could not start APK build.'),
            ], (int) ($res['status'] ?? 422));
        }

        return $this->out([
            'success' => true,
            'message' => (string) $res['message'],
            'build'   => tracker_build_public_status(),
        ]);
    }

    /**
     * GET /admin/tracker/build-status
     */
    public function buildStatus()
    {
        return $this->out([
            'success' => true,
            'build'   => tracker_build_public_status(),
        ]);
    }
}
