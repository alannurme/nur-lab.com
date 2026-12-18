<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class LegacyPageController extends BaseController
{
    public function show(string $page)
    {
        $page = preg_replace('/\.php$/i', '', $page);
        $page = preg_replace('/[^a-zA-Z0-9_\-]/', '', $page);
        $file = APPPATH . 'Libraries/legacy/pages/' . $page . '.php';

        if (! is_file($file)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        require_once APPPATH . 'Libraries/legacy/bootstrap.php';

        if (! isLoggedIn()) {
            return redirect()->to(site_url('admin/login'));
        }

        ob_start();
        include $file;

        return ob_get_clean();
    }
}
