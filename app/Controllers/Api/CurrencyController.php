<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class CurrencyController extends BaseController
{
    public function index()
    {
        helper('currency');

        $payload = currency_payload();

        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setJSON($payload);
    }
}
