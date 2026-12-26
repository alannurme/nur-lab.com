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
                    $rawDownload   = (string) ($row['file_url'] ?? $row['download_url'] ?? '');
                    if ($rawDownload !== '' && function_exists('resource_direct_download_url')) {
                        $downloadUrl = resource_direct_download_url($rawDownload);
                    } else {
                        $downloadUrl = $rawDownload;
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
}
