<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class GeminiProxyController extends BaseController
{
    public function index()
    {
        if ($this->request->getMethod() !== 'POST') {
            return $this->response->setJSON(['success' => false, 'error' => 'Method not allowed']);
        }

        $prompt      = $this->request->getPost('prompt') ?? '';
        $width       = $this->request->getPost('width') ?? 1024;
        $height      = $this->request->getPost('height') ?? 1024;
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

        $parts = [];

        if ($imageBase64) {
            preg_match('/^data:([^;]+);base64,(.*)$/', $imageBase64, $matches);
            if (isset($matches[2])) {
                $parts[] = [
                    'inlineData' => [
                        'mimeType' => $matches[1],
                        'data'     => $matches[2],
                    ],
                ];
            }
        }

        if (! empty($imagesArray) && is_array($imagesArray)) {
            foreach ($imagesArray as $img) {
                preg_match('/^data:([^;]+);base64,(.*)$/', $img, $matches);
                if (isset($matches[2])) {
                    $parts[] = [
                        'inlineData' => [
                            'mimeType' => $matches[1],
                            'data'     => $matches[2],
                        ],
                    ];
                }
            }
        }

        $parts[] = ['text' => $prompt];

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash-exp:generateContent?key=' . $apiKey;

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

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return $this->response->setJSON([
                'success' => false,
                'error'   => 'Gemini API Error (HTTP ' . $httpCode . ')',
                'debug'   => $response,
            ]);
        }

        $data     = json_decode($response, true);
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