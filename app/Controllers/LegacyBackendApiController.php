<?php

namespace App\Controllers;

class LegacyBackendApiController extends BaseController
{
    public function handle(string $api)
    {
        $api  = preg_replace('/\.php$/i', '', $api);
        $api  = preg_replace('/[^a-zA-Z0-9_\-]/', '', $api);
        $file = APPPATH . 'Libraries/legacy/backend_api/' . $api . '.php';

        if (! is_file($file)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        require_once APPPATH . 'Libraries/legacy/bootstrap.php';
        include $file;
        exit;
    }
}