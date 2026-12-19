<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index()
    {
        if ($this->request->is('post')) {
            $action = (string) $this->request->getPost('action');

            if ($action === 'save_chat_mode') {
                require_once APPPATH . 'Libraries/legacy/chat_system.php';
                $mode = (string) $this->request->getPost('chat_mode');

                if (in_array($mode, ['ai', 'admin'], true)) {
                    chat_save_settings(['chat_mode' => $mode]);

                    return redirect()->to(site_url('admin/dashboard'))->with('dashboard_message', $mode === 'ai'
                        ? 'Chat mode set to AI Mode. AI now handles all conversations, including human support requests.'
                        : 'Chat mode set to Admin Mode. AI replies normally and notifies admin when human support is requested.');
                }

                session()->set('dashboard_error', 'Invalid chat mode selected.');

                return redirect()->to(site_url('admin/dashboard'));
            }
        }

        return redirect()->to(site_url('admin/dashboard'));
    }
}
