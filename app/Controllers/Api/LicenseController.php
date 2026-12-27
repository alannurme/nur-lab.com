<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class LicenseController extends BaseController
{
    private function extractInputs(): array
    {
        $json = [];
        $raw  = (string) $this->request->getBody();
        if ($raw !== '') {
            $trimmed = ltrim($raw);
            if (str_contains(strtolower((string) $this->request->getHeaderLine('Content-Type')), 'application/json') || str_starts_with($trimmed, '{')) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    $json = $decoded;
                }
            }
        }

        $post = $this->request->getPost() ?? [];
        $get  = $this->request->getGet() ?? [];

        $pick = static function (array $keys) use ($json, $post, $get): string {
            foreach ($keys as $key) {
                if (isset($json[$key]) && trim((string) $json[$key]) !== '') {
                    return trim((string) $json[$key]);
                }
                if (isset($post[$key]) && trim((string) $post[$key]) !== '') {
                    return trim((string) $post[$key]);
                }
                if (isset($get[$key]) && trim((string) $get[$key]) !== '') {
                    return trim((string) $get[$key]);
                }
            }

            return '';
        };

        $ip = function_exists('security_client_ip') ? security_client_ip() : (string) $this->request->getIPAddress();
        $ua = (string) ($this->request->getUserAgent() ?? ($_SERVER['HTTP_USER_AGENT'] ?? ''));

        return [
            'license_key'  => $pick(['license_key', 'license', 'key']),
            'domain'       => $pick(['domain', 'site_domain', 'site']),
            'resource_ref' => $pick(['resource', 'resource_slug', 'product', 'slug']),
            'ip'           => $ip,
            'ua'           => $ua,
        ];
    }

    private function handleAction(string $action)
    {
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');

        if (! security_rate_limit('license_api_' . security_client_ip(), 120, 60)) {
            return $this->response
                ->setStatusCode(429)
                ->setJSON([
                    'ok'      => false,
                    'success' => false,
                    'valid'   => false,
                    'code'    => 'rate_limited',
                    'message' => 'Too many requests. Please try again later.',
                ]);
        }

        helper('resource');

        $in  = $this->extractInputs();
        $res = resource_verify_request(
            $action,
            $in['license_key'],
            $in['domain'],
            $in['ip'],
            $in['ua'],
            $in['resource_ref']
        );

        $http = (int) ($res['http'] ?? 200);
        unset($res['http']);

        return $this->response
            ->setStatusCode($http)
            ->setJSON($res);
    }

    public function verify()
    {
        return $this->handleAction('verify');
    }

    public function activate()
    {
        return $this->handleAction('activate');
    }

    public function deactivate()
    {
        return $this->handleAction('deactivate');
    }

    public function status()
    {
        return $this->handleAction('status');
    }

    public function update()
    {
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');

        if (! security_rate_limit('license_api_' . security_client_ip(), 120, 60)) {
            return $this->response
                ->setStatusCode(429)
                ->setJSON([
                    'ok'      => false,
                    'success' => false,
                    'valid'   => false,
                    'code'    => 'rate_limited',
                    'message' => 'Too many requests. Please try again later.',
                ]);
        }

        helper('resource');

        $in  = $this->extractInputs();
        $res = resource_verify_request(
            'verify',
            $in['license_key'],
            $in['domain'],
            $in['ip'],
            $in['ua'],
            $in['resource_ref']
        );

        $http = (int) ($res['http'] ?? 200);
        unset($res['http']);

        if (empty($res['valid'])) {
            $res['action'] = 'update';
            return $this->response
                ->setStatusCode($http)
                ->setJSON($res);
        }

        $resourceData  = is_array($res['resource'] ?? null) ? $res['resource'] : [];
        $resourceId    = (int) ($resourceData['id'] ?? 0);
        $latestVersion = (string) ($resourceData['version'] ?? '1.0.0');
        $downloadUrl   = '';
        $releasedAt    = null;
        $changelog     = '';

        if ($resourceId > 0) {
            try {
                $db  = \Config\Database::connect();
                $row = $db->table('resources')->where('id', $resourceId)->get()->getRowArray();
                if (is_array($row)) {
                    $latestVersion = (string) ($row['version'] ?? $latestVersion);
                    $releasedAt    = $row['updated_at'] ?? $row['created_at'] ?? null;
                    $githubRepo    = function_exists('resource_normalize_github_repo')
                        ? resource_normalize_github_repo((string) ($row['github_repo'] ?? ''))
                        : trim((string) ($row['github_repo'] ?? ''));

                    if ($githubRepo !== '') {
                        $githubRef   = trim((string) ($row['github_ref'] ?? '')) ?: 'main';
                        $githubToken = function_exists('resource_github_active_token')
                            ? resource_github_active_token((string) ($row['github_token'] ?? ''))
                            : trim((string) ($row['github_token'] ?? ''));

                        // Auto-detect latest version from GitHub Release or version.txt
                        if (function_exists('resource_fetch_github_version')) {
                            $ghInfo = resource_fetch_github_version($githubRepo, $githubRef, $githubToken);
                            if (is_array($ghInfo) && ! empty($ghInfo['version'])) {
                                $detectedVer = (string) $ghInfo['version'];
                                if ($detectedVer !== $latestVersion) {
                                    $latestVersion = $detectedVer;
                                    $db->table('resources')->where('id', $resourceId)->update([
                                        'version'    => $latestVersion,
                                        'updated_at' => date('Y-m-d H:i:s'),
                                    ]);
                                }
                                if (! empty($ghInfo['changelog'])) {
                                    $changelog = (string) $ghInfo['changelog'];
                                }
                                if (! empty($ghInfo['released_at'])) {
                                    $releasedAt = (string) $ghInfo['released_at'];
                                }
                            }
                        }

                        $downloadUrl = site_url('api/license/download') . '?' . http_build_query([
                            'license_key' => $in['license_key'],
                            'domain'      => $in['domain'],
                            'resource'    => (string) ($row['slug'] ?? $resourceId),
                        ]);
                    } else {
                        $rawDownload = (string) ($row['resource_url'] ?? $row['file_url'] ?? $row['download_url'] ?? '');
                        if ($rawDownload !== '' && function_exists('resource_direct_download_url')) {
                            $downloadUrl = resource_direct_download_url($rawDownload);
                        } else {
                            $downloadUrl = $rawDownload;
                        }
                    }
                    $changelog = (string) ($row['changelog'] ?? '');
                }
            } catch (\Throwable $e) {
                log_message('error', 'License update lookup error: ' . $e->getMessage());
            }
        }

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'ok'             => true,
                'success'        => true,
                'valid'          => true,
                'code'           => 'update_checked',
                'action'         => 'update',
                'latest_version' => $latestVersion,
                'version'        => $latestVersion,
                'download_url'   => $downloadUrl,
                'changelog'      => $changelog,
                'released_at'    => $releasedAt,
                'resource'       => $resourceData,
                'license'        => $res['license'] ?? [],
            ]);
    }

    /**
     * License-verified download proxy for resources linked to a (public or private) GitHub repo.
     * Keeps the owner's GitHub token strictly server-side.
     */
    public function download()
    {
        $this->response->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate');

        if (! security_rate_limit('license_api_' . security_client_ip(), 120, 60)) {
            return $this->response->setStatusCode(429)->setJSON([
                'ok' => false, 'code' => 'rate_limited', 'message' => 'Too many requests.',
            ]);
        }

        helper('resource');

        $in  = $this->extractInputs();
        $res = resource_verify_request(
            'verify',
            $in['license_key'],
            $in['domain'],
            $in['ip'],
            $in['ua'],
            $in['resource_ref']
        );

        if (empty($res['valid'])) {
            $http = (int) ($res['http'] ?? 403);
            unset($res['http']);
            $res['action'] = 'download';
            return $this->response->setStatusCode($http)->setJSON($res);
        }

        $resourceId = (int) ($res['resource']['id'] ?? 0);
        if ($resourceId <= 0) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok' => false, 'code' => 'resource_not_found', 'message' => 'Resource not found.',
            ]);
        }

        $row = \Config\Database::connect()->table('resources')->where('id', $resourceId)->get()->getRowArray();
        if (! is_array($row)) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok' => false, 'code' => 'resource_not_found', 'message' => 'Resource not found.',
            ]);
        }

        $githubRepo  = resource_normalize_github_repo((string) ($row['github_repo'] ?? ''));
        $githubRef   = trim((string) ($row['github_ref'] ?? '')) ?: 'main';
        $githubToken = function_exists('resource_github_active_token')
            ? resource_github_active_token((string) ($row['github_token'] ?? ''))
            : trim((string) ($row['github_token'] ?? ''));
        $slug        = preg_replace('/[^A-Za-z0-9._-]/', '-', (string) ($row['slug'] ?? 'resource'));
        $version     = preg_replace('/[^A-Za-z0-9._-]/', '', (string) ($row['version'] ?? '1.0.0'));

        if ($githubRepo !== '') {
            $zipApiUrl = 'https://api.github.com/repos/' . $githubRepo . '/zipball/' . rawurlencode($githubRef);
            $headers   = [
                'Accept: application/vnd.github+json',
                'User-Agent: NurLab-Resource-Updater',
                'X-GitHub-Api-Version: 2022-11-28',
            ];
            if ($githubToken !== '') {
                $headers[] = 'Authorization: Bearer ' . $githubToken;
            }

            $ch = curl_init($zipApiUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS      => 5,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT        => 180,
                CURLOPT_HTTPHEADER     => $headers,
            ]);
            $zipBody  = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlErr  = curl_error($ch);
            curl_close($ch);

            if ($zipBody === false || $httpCode >= 400 || strlen((string) $zipBody) < 100) {
                return $this->response->setStatusCode(502)->setJSON([
                    'ok'      => false,
                    'code'    => 'github_download_failed',
                    'message' => 'Failed to fetch release archive from GitHub (HTTP ' . $httpCode . ($curlErr !== '' ? ': ' . $curlErr : '') . ').',
                ]);
            }

            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'application/zip')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $slug . '-' . $version . '.zip"')
                ->setHeader('Content-Length', (string) strlen((string) $zipBody))
                ->setBody($zipBody);
        }

        $rawDownload = (string) ($row['resource_url'] ?? '');
        if ($rawDownload !== '') {
            $direct = function_exists('resource_direct_download_url') ? resource_direct_download_url($rawDownload) : $rawDownload;
            return redirect()->to($direct);
        }

        return $this->response->setStatusCode(404)->setJSON([
            'ok' => false, 'code' => 'no_download_source', 'message' => 'No download URL or GitHub repository is linked to this resource.',
        ]);
    }

    /**
     * GitHub Webhook receiver: automatically syncs resource version on push/release events.
     */
    public function githubWebhook()
    {
        helper('resource');
        resource_ensure_schema();

        $raw    = (string) $this->request->getBody();
        $cfg    = resource_github_config();
        $secret = trim((string) ($cfg['webhook_secret'] ?? ''));

        if ($secret !== '') {
            $sig      = (string) $this->request->getHeaderLine('X-Hub-Signature-256');
            $expected = 'sha256=' . hash_hmac('sha256', $raw, $secret);
            if ($sig === '' || ! hash_equals($expected, $sig)) {
                return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Invalid webhook signature.']);
            }
        }

        $payload = json_decode($raw, true);
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'message' => 'Invalid JSON payload.']);
        }

        $repoFull = resource_normalize_github_repo((string) ($payload['repository']['full_name'] ?? ''));
        if ($repoFull === '') {
            return $this->response->setStatusCode(200)->setJSON(['ok' => true, 'message' => 'No repository specified.']);
        }

        $db   = \Config\Database::connect();
        $rows = $db->table('resources')->where('github_repo', $repoFull)->get()->getResultArray();
        if (empty($rows)) {
            return $this->response->setStatusCode(200)->setJSON(['ok' => true, 'message' => 'No linked resources for ' . $repoFull]);
        }

        $updated = 0;
        foreach ($rows as $row) {
            $ref   = trim((string) ($row['github_ref'] ?? '')) ?: 'main';
            $token = resource_github_active_token((string) ($row['github_token'] ?? ''));
            $info  = resource_fetch_github_version($repoFull, $ref, $token);
            if (is_array($info) && ! empty($info['version'])) {
                $db->table('resources')->where('id', (int) $row['id'])->update([
                    'version'    => (string) $info['version'],
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
                $updated++;
            }
        }

        return $this->response->setStatusCode(200)->setJSON([
            'ok'      => true,
            'repo'    => $repoFull,
            'updated' => $updated,
        ]);
    }
}
