<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class GeminiProxyController extends BaseController
{
    private const MAX_PROMPT_LENGTH = 20000;
    private const MAX_IMAGES = 4;
    private const MAX_IMAGE_BYTES = 8 * 1024 * 1024; // 8 MB decoded
    private const ALLOWED_IMAGE_MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

    public function index()
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setStatusCode(405)->setJSON(['success' => false, 'error' => 'Method not allowed']);
        }

        if (! security_rate_limit('gemini_proxy_' . security_client_ip(), 20, 60)) {
            return $this->response->setStatusCode(429)->setJSON(['success' => false, 'error' => 'Too many requests. Please wait a moment and try again.']);
        }

        $prompt = trim((string) ($this->request->getPost('prompt') ?? ''));
        if (mb_strlen($prompt) > self::MAX_PROMPT_LENGTH) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'Prompt is too long (maximum ' . self::MAX_PROMPT_LENGTH . ' characters).']);
        }

        $width  = (int) ($this->request->getPost('width') ?? 1024);
        $height = (int) ($this->request->getPost('height') ?? 1024);
        if ($width < 1 || $width > 4096) {
            $width = 1024;
        }
        if ($height < 1 || $height > 4096) {
            $height = 1024;
        }

        $imageBase64 = $this->request->getPost('image') ?? null;
        $imagesArray = $this->request->getPost('images') ?? [];

        $apiKey = (string) setting('gemini_api_key', '');

        if (empty($apiKey)) {
            return $this->response->setJSON(['success' => false, 'error' => 'API Key is missing in settings.']);
        }

        $ratioVal = $width / $height;
        $ratios   = [
            'SQUARE'               => 1,
            'PORTRAIT_3_4'         => 0.75,
            'LANDSCAPE_4_3'        => 1.333,
            'WIDESCREEN_16_9'      => 1.778,
            'MOBILE_PORTRAIT_9_16' => 0.5625,
        ];

        $closestRatio = 'SQUARE';
        $minDiff      = 999;
        foreach ($ratios as $name => $val) {
            if (abs($val - $ratioVal) < $minDiff) {
                $minDiff      = abs($val - $ratioVal);
                $closestRatio = $name;
            }
        }

        $rawImages = [];
        if (is_string($imageBase64) && $imageBase64 !== '') {
            $rawImages[] = $imageBase64;
        }
        if (is_array($imagesArray)) {
            foreach ($imagesArray as $img) {
                if (is_string($img) && $img !== '') {
                    $rawImages[] = $img;
                }
            }
        }

        if (count($rawImages) > self::MAX_IMAGES) {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'Too many images (maximum ' . self::MAX_IMAGES . ').']);
        }

        $parts = [];
        foreach ($rawImages as $img) {
            if (! preg_match('/^data:(image\/[a-z0-9.+-]+);base64,([A-Za-z0-9+\/=]+)$/i', $img, $matches)) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'Invalid image data.']);
            }
            $mime = strtolower($matches[1]);
            if (! in_array($mime, self::ALLOWED_IMAGE_MIMES, true)) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'Unsupported image type.']);
            }
            $decoded = base64_decode($matches[2], true);
            if ($decoded === false || $decoded === '' || strlen($decoded) > self::MAX_IMAGE_BYTES) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'error' => 'Image is invalid or too large.']);
            }
            $parts[] = [
                'inlineData' => [
                    'mimeType' => $mime,
                    'data'     => $matches[2],
                ],
            ];
        }

        $parts[] = ['text' => $prompt];

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash-exp:generateContent?key=' . rawurlencode($apiKey);

        $body = [
            'contents' => [
                [
                    'parts' => $parts,
                ],
            ],
            'generationConfig' => [
                'aspectRatio' => $closestRatio,
            ],
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 60);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($httpCode !== 200) {
            log_message('error', 'Gemini proxy error: HTTP ' . $httpCode . ' ' . ($curlErr !== '' ? $curlErr : ''));
            return $this->response->setStatusCode(502)->setJSON([
                'success' => false,
                'error'   => 'Gemini API Error (HTTP ' . $httpCode . ')',
            ]);
        }

        $data     = json_decode((string) $response, true);
        $imageUrl = null;

        if (isset($data['candidates'][0]['content']['parts'])) {
            foreach ($data['candidates'][0]['content']['parts'] as $part) {
                if (isset($part['inlineData'])) {
                    $imageUrl = 'data:' . $part['inlineData']['mimeType'] . ';base64,' . $part['inlineData']['data'];
                }
            }
        }

        if ($imageUrl) {
            return $this->response->setJSON(['success' => true, 'imageUrl' => $imageUrl]);
        }

        return $this->response->setJSON(['success' => false, 'error' => 'No image generated. Please try a different prompt.']);
    }
}
