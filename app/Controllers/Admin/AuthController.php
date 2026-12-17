<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class AuthController extends BaseController
{
    public function login()
    {
        if (session('user_id') && session('role') === 'admin') {
            return redirect()->to(site_url('admin/dashboard'));
        }

        return view('admin/login', [
            'error' => session()->getFlashdata('error') ?? '',
        ]);
    }

    public function attempt()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->back()->with('error', 'Please fill in all fields');
        }

        $db   = db_connect();
        $user = $db->table('users')
            ->groupStart()
                ->where('username', $username)
                ->orWhere('email', $username)
            ->groupEnd()
            ->get()
            ->getRowArray();

        $ok = $user && password_verify($password, (string) $user['password']);

        try {
            $db->table('login_logs')->insert([
                'user_id'    => $user['id'] ?? null,
                'username'   => $username,
                'ip_address' => $this->request->getIPAddress(),
                'user_agent' => (string) $this->request->getUserAgent(),
                'status'     => $ok ? 'success' : 'failed',
            ]);
        } catch (\Throwable $e) {
            // ignore logging failures
        }

        if (! $ok) {
            return redirect()->back()->with('error', 'Invalid username or password');
        }

        session()->set([
            'user_id'   => $user['id'],
            'admin_id'  => $user['id'],
            'username'  => $user['username'],
            'full_name' => $user['full_name'] ?? $user['name'] ?? '',
            'role'      => $user['role'] ?? 'user',
            'email'     => $user['email'] ?? '',
        ]);

        return redirect()->to(site_url('admin/dashboard'));
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to(site_url('admin/login'));
    }
}
