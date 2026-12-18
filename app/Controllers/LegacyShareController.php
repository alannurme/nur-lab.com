<?php

namespace App\Controllers;

class LegacyShareController extends BaseController
{
    public function index()
    {
        require_once APPPATH . 'Libraries/legacy/bootstrap.php';
        include APPPATH . 'Libraries/legacy/share.php';
        exit;
    }
}