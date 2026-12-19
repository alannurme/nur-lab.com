<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class SectionController extends BaseController
{
    private const ALLOWED = [
        'users'              => 'Users',
        'services'           => 'Services',
        'service_categories' => 'Service Categories',
        'tools'              => 'Tools',
        'tool_categories'    => 'Tool Categories',
        'menus'              => 'Menus',
        'hero_slides'        => 'Hero Slides',
        'seo_configs'        => 'Site SEO',
        'team_members'       => 'Team Members',
        'testimonials'       => 'Testimonials',
        'service_orders'     => 'Service Orders',
        'dynamic_pages'      => 'Dynamic Pages',
        'blogs'              => 'Blogs',
        'notes'              => 'Notes',
        'configured_drives'  => 'Drives',
        'settings'           => 'General Settings',
        'login_logs'         => 'Security Monitor',
    ];

    public function show(string $table)
    {
        if (! isset(self::ALLOWED[$table])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if ($table === 'service_orders') {
            return redirect()->to(site_url('admin/orders'));
        }

        $db   = db_connect();
        $rows = $db->table($table)->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        $cols = $rows !== [] ? array_slice(array_keys($rows[0]), 0, 6) : $db->getFieldNames($table);

        $content = view('admin/section', [
            'table' => $table,
            'title' => self::ALLOWED[$table],
            'cols'  => array_slice($cols, 0, 6),
            'rows'  => $rows,
        ]);

        return view('layouts/admin', [
            'pageTitle'      => self::ALLOWED[$table],
            'currentSection' => $table,
            'content'        => $content,
        ]);
    }

    public function delete(string $table, int $id)
    {
        if (! isset(self::ALLOWED[$table]) || in_array($table, ['login_logs', 'settings'], true)) {
            return redirect()->back();
        }

        $db = db_connect();
        if ($table === 'service_orders') {
            helper('order_workspace');
            order_workspace_delete_order_children($id);
            $db->table('service_orders')->where('id', $id)->delete();

            return redirect()->to(site_url('admin/orders'));
        }

        $db->table($table)->where('id', $id)->delete();
        if (function_exists('site_cache_bump')) {
            site_cache_bump();
        }

        return redirect()->to(site_url('admin/section/' . $table));
    }
}
