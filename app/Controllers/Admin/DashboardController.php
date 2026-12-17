<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class DashboardController extends BaseController
{
    public function index()
    {
        $db = db_connect();

        if ($this->request->is('post')) {
            $action = (string) $this->request->getPost('action');

            if ($action === 'quick_draft_blog') {
                $title   = trim((string) $this->request->getPost('title')) ?: 'Untitled Draft';
                $content = (string) $this->request->getPost('content');
                $slug    = strtolower(trim((string) preg_replace('/[^A-Za-z0-9-]+/', '-', $title), '-')) ?: 'draft-' . time();
                $catRow  = $db->table('blog_categories')->select('id')->limit(1)->get()->getRowArray();

                $ok = $db->table('blogs')->insert([
                    'category_id' => (int) ($catRow['id'] ?? 1),
                    'title'       => $title,
                    'slug'        => $slug,
                    'content'     => $content,
                    'author_id'   => (int) (session('admin_id') ?? 1),
                    'status'      => 'Draft',
                ]);

                return redirect()->to(site_url('admin/dashboard'))
                    ->with($ok ? 'dashboard_message' : 'dashboard_error', $ok ? 'Quick blog draft saved successfully!' : 'Failed to save blog draft.');
            }

            if ($action === 'quick_draft_note') {
                $colors = ['#3b82f6', '#10b981', '#f59e0b', '#ec4899', '#8b5cf6'];
                $ok = $db->table('notes')->insert([
                    'title'   => trim((string) $this->request->getPost('title')) ?: 'Draft Note',
                    'content' => (string) $this->request->getPost('content'),
                    'color'   => $colors[array_rand($colors)],
                ]);

                return redirect()->to(site_url('admin/dashboard'))
                    ->with($ok ? 'dashboard_message' : 'dashboard_error', $ok ? 'Quick sticky note saved!' : 'Failed to save note.');
            }
        }

        $count = static function (string $table, ?array $where = null) use ($db): int {
            try {
                $b = $db->table($table);
                if ($where) {
                    $b->where($where);
                }
                return (int) $b->countAllResults();
            } catch (\Throwable $e) {
                return 0;
            }
        };

        $recentLogins = [];
        try {
            $recentLogins = $db->table('login_logs')->orderBy('id', 'DESC')->limit(5)->get()->getResultArray();
        } catch (\Throwable $e) {
        }

        $quickNotes = [];
        try {
            $quickNotes = $db->table('notes')->orderBy('id', 'DESC')->limit(4)->get()->getResultArray();
        } catch (\Throwable $e) {
        }

        $content = view('admin/dashboard', [
            'totalServices'     => $count('services'),
            'totalBlogs'        => $count('blogs'),
            'totalDrives'       => $count('configured_drives'),
            'totalShares'       => $count('shared_items'),
            'totalTools'        => $count('tools'),
            'totalTestimonials' => $count('testimonials'),
            'totalOrders'       => $count('service_orders'),
            'totalAdmins'       => $count('users', ['role' => 'admin']),
            'totalGateways'     => $count('manual_gateways'),
            'totalCategories'   => $count('service_categories') + $count('tool_categories'),
            'totalPages'        => $count('dynamic_pages'),
            'totalMenus'        => $count('menus'),
            'recentLogins'      => $recentLogins,
            'quickNotes'        => $quickNotes,
            'dashboardMessage'  => session()->getFlashdata('dashboard_message'),
            'dashboardError'    => session()->getFlashdata('dashboard_error'),
        ]);

        return view('layouts/admin', [
            'pageTitle'      => 'Command Console',
            'currentSection' => 'dashboard',
            'content'        => $content,
        ]);
    }
}
