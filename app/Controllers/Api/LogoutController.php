<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class LogoutController extends BaseController
{
    public function index()
    {
        if (! $this->request->is('post')) {
            return redirect()->to(site_url('/'));
        }

        session()->destroy();

        return redirect()->to(site_url('/'));
    }
}