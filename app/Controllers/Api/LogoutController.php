<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;

class LogoutController extends BaseController
{
    public function index()
    {
        session()->destroy();

        return redirect()->to(site_url('/'));
    }
}