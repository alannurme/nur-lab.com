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

        two_factor_clear_pending();

        return view('admin/login', [
            'error' => session()->getFlashdata('error') ?? '',
        ]);
    }

    public function attempt()
    {
        two_factor_ensure_schema();

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        if ($username === '' || $password === '') {
            return redirect()->back()->with('error', 'Please fill in all fields');
        }

        $rateKey = 'admin_login_' . security_client_ip() . '_' . strtolower($username);
        if (! security_rate_limit($rateKey, 5, 900)) {
            return redirect()->back()->with('error', 'Too many failed login attempts. Please wait 15 minutes and try again.');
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

        if (($user['role'] ?? '') !== 'admin') {
            return redirect()->back()->with('error', 'You do not have permission to access the admin panel.');
        }

        if (($user['status'] ?? 'active') !== 'active') {
            return redirect()->back()->with('error', 'Your account is inactive. Please contact support.');
        }

        security_rate_limit_clear($rateKey);

        if (two_factor_is_enabled($user) && ! two_factor_is_trusted_device((int) $user['id'], $this->request)) {
            $sent = two_factor_start_pending($user, 'admin', 'admin/dashboard');
            if (! $sent && (int) ($user['two_factor_email_enabled'] ?? 0) === 1) {
                session()->setFlashdata('notice', 'We could not send the email code right now. You can try resending it below.');
            }

            return redirect()->to(site_url('admin/2fa'));
        }

        session()->regenerate(true);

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

    public function twoFactorVerify()
    {
        two_factor_ensure_schema();

        if (session('user_id') && session('role') === 'admin') {
            return redirect()->to(site_url('admin/dashboard'));
        }

        $pending = two_factor_pending('admin');
        if ($pending === null) {
            return redirect()->to(site_url('admin/login'))->with('error', 'Please sign in to continue.');
        }

        $user = $pending['user'];

        return view('admin/two_factor_verify', [
            'email'        => two_factor_mask_email((string) ($user['email'] ?? '')),
            'totp_enabled' => (int) ($user['two_factor_totp_enabled'] ?? 0) === 1,
            'email_enabled' => (int) ($user['two_factor_email_enabled'] ?? 0) === 1,
            'error'        => session()->getFlashdata('error') ?? '',
            'notice'       => session()->getFlashdata('notice') ?? '',
            'success'      => session()->getFlashdata('success') ?? '',
        ]);
    }

    public function attemptTwoFactor()
    {
        two_factor_ensure_schema();

        $pending = two_factor_pending('admin');
        if ($pending === null) {
            return redirect()->to(site_url('admin/login'))->with('error', 'Your verification session expired. Please sign in again.');
        }

        $user   = $pending['user'];
        $userId = (int) $user['id'];

        $rateKey = '2fa_verify_' . security_client_ip() . '_' . $userId;
        if (! security_rate_limit($rateKey, 5, 900)) {
            return redirect()->to(site_url('admin/2fa'))->with('error', 'Too many verification attempts. Please wait 15 minutes and try again.');
        }

        $code         = trim((string) $this->request->getPost('code'));
        $recoveryCode = trim((string) $this->request->getPost('recovery_code'));
        $result       = two_factor_verify_user_code($user, $code, $recoveryCode);

        if (! $result['ok']) {
            return redirect()->to(site_url('admin/2fa'))->with('error', $result['error']);
        }

        $remember    = (bool) $this->request->getPost('remember_device');
        $cookieValue = two_factor_after_verification($userId, $result, $remember, $this->request);

        security_rate_limit_clear($rateKey);
        two_factor_clear_pending();

        session()->regenerate(true);
        session()->set([
            'user_id'   => $user['id'],
            'admin_id'  => $user['id'],
            'username'  => $user['username'],
            'full_name' => $user['full_name'] ?? $user['name'] ?? '',
            'role'      => $user['role'] ?? 'admin',
            'email'     => $user['email'] ?? '',
        ]);

        $response = redirect()->to(site_url('admin/dashboard'))->with('success', 'Signed in successfully.');

        return two_factor_attach_device_cookie($response, $cookieValue);
    }

    public function resendTwoFactor()
    {
        two_factor_ensure_schema();

        $pending = two_factor_pending('admin');
        if ($pending === null) {
            return redirect()->to(site_url('admin/login'))->with('error', 'Your verification session expired. Please sign in again.');
        }

        $res = two_factor_resend_email_code($pending['user']);

        return redirect()->to(site_url('admin/2fa'))->with($res['ok'] ? 'success' : 'error', $res['message']);
    }

    public function logout()
    {
        if (! $this->request->is('post')) {
            return redirect()->to(site_url('admin/dashboard'));
        }

        session()->destroy();

        return redirect()->to(site_url('admin/login'));
    }
}
