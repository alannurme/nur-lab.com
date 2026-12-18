<?php

namespace App\Libraries;

/**
 * PipraPay (pay.nur-lab.com) API client.
 */
class PipraPay
{
    private string $baseUrl;
    private string $apiKey;
    private string $currency;

    public function __construct(?string $baseUrl = null, ?string $apiKey = null, ?string $currency = null)
    {
        $this->baseUrl  = rtrim($baseUrl ?? (string) setting('pp_base_url', ''), '/');
        $this->apiKey   = $apiKey ?? (string) setting('pp_api_key', '');
        $this->currency = $currency ?? (string) setting('pp_currency', 'BDT');
    }

    public static function isEnabled(): bool
    {
        return (string) setting('pp_enabled', '0') === '1'
            && trim((string) setting('pp_base_url', '')) !== ''
            && trim((string) setting('pp_api_key', '')) !== '';
    }

    /**
     * Create a payment session and get the hosted checkout URL.
     *
     * @return array{ok: bool, data?: array, error?: string}
     */
    public function createPayment(array $data): array
    {
        $payload = [
            'full_name'     => (string) ($data['full_name'] ?? ''),
            'email_address' => (string) ($data['email'] ?? ''),
            'mobile_number' => (string) ($data['mobile'] ?? ''),
            'amount'        => (float) ($data['amount'] ?? 0),
            'currency'      => (string) ($data['currency'] ?? $this->currency),
            'return_url'    => (string) ($data['return_url'] ?? ''),
            'webhook_url'   => (string) ($data['webhook_url'] ?? ''),
            'metadata'      => $data['metadata'] ?? [],
        ];

        return $this->post('api/checkout/redirect', $payload);
    }

    /**
     * Verify a payment by PipraPay payment ID (pp_id).
     *
     * @return array{ok: bool, data?: array, error?: string}
     */
    public function verifyPayment(string $ppId): array
    {
        return $this->post('api/verify-payment', ['pp_id' => $ppId]);
    }

    /**
     * @return array{ok: bool, data?: array, error?: string}
     */
    private function post(string $path, array $payload): array
    {
        if ($this->baseUrl === '' || $this->apiKey === '') {
            return ['ok' => false, 'error' => 'Payment gateway is not configured.'];
        }

        $url  = $this->baseUrl . '/' . ltrim($path, '/');
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'MHS-PIPRAPAY-API-KEY: ' . $this->apiKey,
            ],
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);

        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'error' => $err !== '' ? $err : 'Could not connect to payment gateway.'];
        }

        $json = json_decode((string) $raw, true);
        if (! is_array($json)) {
            return ['ok' => false, 'error' => 'Invalid response from payment gateway (HTTP ' . $code . ').'];
        }

        if (isset($json['error'])) {
            return [
                'ok'    => false,
                'error' => (string) ($json['error']['message'] ?? 'Payment gateway error.'),
                'data'  => $json,
            ];
        }

        return ['ok' => true, 'data' => $json];
    }
}