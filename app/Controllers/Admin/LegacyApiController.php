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

        if (! isLoggedIn() && $api !== 'save_tool_record') {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'message' => 'Unauthorized']);
        }

        ob_start();
        include $file;
        $output = ob_get_clean();

        return $this->response->setHeader('Content-Type', 'application/json')->setBody((string) $output);
    }
}