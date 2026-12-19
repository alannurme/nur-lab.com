<?php

namespace App\Controllers;

class AdsTxt extends BaseController
{
    public function index()
    {
        $content = '';
        $pubId   = '';

        try {
            $content = trim((string) setting('seo_ads_txt', ''));
            $pubId   = trim((string) setting('seo_google_adsense', ''));
        } catch (\Throwable $e) {
            $content = '';
            $pubId   = '';
        }

        if ($content === '' && preg_match('/^ca-pub-(\d{8,})$/i', $pubId, $m)) {
            $content = 'google.com, pub-' . $m[1] . ', DIRECT, f08c47fec0942fa0';
        }

        if ($content === '') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->response
            ->setHeader('Content-Type', 'text/plain; charset=utf-8')
            ->setHeader('Cache-Control', 'public, max-age=3600')
            ->setBody(str_replace(["\r\n", "\r"], "\n", $content) . "\n");
    }
}
