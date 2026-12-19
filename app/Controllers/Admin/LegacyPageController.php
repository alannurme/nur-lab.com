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

        $method    = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $hasAction = isset($_GET['action']) || isset($_GET['delete']) || isset($_GET['toggle']) || isset($_GET['status']);
        if ($method === 'POST' || $hasAction) {
            register_shutdown_function(static function (): void {
                if (function_exists('site_cache_bump')) {
                    site_cache_bump();
                }
            });
        }

        ob_start();
        include $file;

        return ob_get_clean();
    }
}
