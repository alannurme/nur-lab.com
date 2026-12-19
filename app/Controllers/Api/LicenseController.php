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
}
