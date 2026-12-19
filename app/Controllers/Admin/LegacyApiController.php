<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class LegacyApiController extends BaseController
{
    public function handle(string $api)
    {
        $api  = preg_replace('/\.php$/i', '', $api);
        $api  = preg_replace('/[^a-zA-Z0-9_\-]/', '', $api);
        $file = APPPATH . 'Libraries/legacy/api/' . $api . '.php';

        if (! is_file($file)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        require_once APPPATH . 'Libraries/legacy/bootstrap.php';

        if (! isLoggedIn()) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        $method    = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $getAction = strtolower((string) ($_GET['action'] ?? ''));
        $mutating  = in_array($getAction, ['delete', 'update', 'add', 'save', 'create', 'toggle', 'status', 'edit'], true);
        if ($method === 'POST' || $mutating) {
            register_shutdown_function(static function (): void {
                if (function_exists('site_cache_bump')) {
                    site_cache_bump();
                }
            });
        }

        ob_start();
        include $file;
        $output = ob_get_clean();

        return $this->response->setHeader('Content-Type', 'application/json')->setBody((string) $output);
    }
}