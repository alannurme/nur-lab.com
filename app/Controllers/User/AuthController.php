<?php

namespace App\Controllers\User;

use App\Controllers\BaseController;

class AuthController extends BaseController
{
    private function safeRedirect(?string $target): string
    {
        $target = trim((string) $target);
        if ($target === '' || preg_match('~^(?:https?:)?//~i', $target) || str_contains($target, '..') || str_contains($target, '\\')) {
            return '';
        }

        return ltrim($target, '/');
    }

    private function ensureVerificationColumns(): void
    {
        if (function_exists('profile_ensure_columns')) {
            profile_ensure_columns();
        }
    }

    private function emailVerificationEnabled(): bool
    {
        return (string) setting('user_email_verification', '1') === '1';
    }

    private function generateVerificationCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function sendVerificationEmail(string $email, string $code, string $name = ''): bool
    {
        try {
            require_once APPPATH . 'Libraries/legacy/bootstrap.php';
            require_once APPPATH . 'Libraries/legacy/utils/Mailer.php';
            $mailer = \Mailer::getInstance();

            return (bool) $mailer->sendVerificationCode($email, $code, $name);
        } catch (\Throwable $e) {
            log_message('error', 'Verification email failed: ' . $e->getMessage());

            return false;
        }
    }

    private function pendingVerifyEmail(): string
    {
        return trim((string) (session()->get('pending_verify_email') ?? ''));
    }

    private function setUserSession(array $user): void
    {
        session()->remove('pending_verify_email');
        session()->set([
            'user_id'   => $user['id'],
            'username'  => $user['username'],
            'full_name' => $user['full_name'] ?? '',
            'role'      => $user['role'] ?? 'user',
            'email'     => $user['email'] ?? '',
        ]);
    }

    public function login()
    {
        $redirect = $this->safeRedirect($this->request->getGet('redirect'));

        if (session('user_id')) {
            return redirect()->to($redirect !== '' ? site_url($redirect) : site_url('user/dashboard'));
        }

        return view('user/login', [
            'error'          => session()->getFlashdata('error') ?? '',
            'success'        => session()->getFlashdata('success') ?? '',
            'old'            => session()->getFlashdata('old') ?? [],
            'redirect'       => $redirect,
            'login_required' => (bool) $this->request->getGet('login_required'),
        ]);
    }

    public function attempt()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $redirect = $this->safeRedirect($this->request->getPost('redirect'));
        $loginUrl = site_url('user/login');
        if ($redirect !== '') {
            $loginUrl .= '?redirect=' . rawurlencode($redirect);
        }

        if ($username === '' || $password === '') {
            return redirect()->to($loginUrl)->with('error', 'Please fill in all fields')->with('old', ['username' => $username]);
        }

        $this->ensureVerificationColumns();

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
            return redirect()->to($loginUrl)->with('error', 'Invalid username or password')->with('old', ['username' => $username]);
        }

        if (($user['status'] ?? 'active') !== 'active') {
            return redirect()->to($loginUrl)->with('error', 'Your account is inactive. Please contact support.')->with('old', ['username' => $username]);
        }

        $role = (string) ($user['role'] ?? 'user');
        if ($role === 'user' && (int) ($user['email_verified'] ?? 0) !== 1 && $this->emailVerificationEnabled()) {
            session()->set('pending_verify_email', (string) $user['email']);

            return redirect()->to(site_url('user/verify-email'))->with('notice', 'Please verify your email address to continue. Enter the 6-digit code sent to your email, or request a new code.');
        }

        $this->setUserSession($user);

        return redirect()->to($redirect !== '' ? site_url($redirect) : site_url('user/dashboard'));
    }

    public function register()
    {
        if (session('user_id')) {
            return redirect()->to(site_url('user/dashboard'));
        }

        $this->ensureVerificationColumns();

        return view('user/register', [
            'error' => session()->getFlashdata('error') ?? '',
            'old'   => session()->getFlashdata('old') ?? [],
        ]);
    }

    public function attemptRegister()
    {
        $this->ensureVerificationColumns();

        $fullName       = trim((string) $this->request->getPost('full_name'));
        $username       = trim((string) $this->request->getPost('username'));
        $email          = trim((string) $this->request->getPost('email'));
        $phone          = trim((string) $this->request->getPost('phone'));
        $country        = trim((string) $this->request->getPost('country'));
        $city           = trim((string) $this->request->getPost('city'));
        $presentAddress = trim((string) $this->request->getPost('present_address'));
        $billingCountry = trim((string) $this->request->getPost('billing_country'));
        $billingCity    = trim((string) $this->request->getPost('billing_city'));
        $billingAddress = trim((string) $this->request->getPost('billing_address'));
        $password       = (string) $this->request->getPost('password');
        $confirm        = (string) $this->request->getPost('confirm_password');

        $old = [
            'full_name'       => $fullName,
            'username'        => $username,
            'email'           => $email,
            'phone'           => $phone,
            'country'         => $country,
            'city'            => $city,
            'present_address' => $presentAddress,
            'billing_country' => $billingCountry,
            'billing_city'    => $billingCity,
            'billing_address' => $billingAddress,
        ];

        if ($fullName === '' || $username === '' || $email === '' || $password === '') {
            return redirect()->to(site_url('user/register'))->with('error', 'Please fill in all required fields')->with('old', $old);
        }
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->to(site_url('user/register'))->with('error', 'Please enter a valid email address')->with('old', $old);
        }
        if (strlen($username) < 3) {
            return redirect()->to(site_url('user/register'))->with('error', 'Username must be at least 3 characters')->with('old', $old);
        }
        if (strlen($password) < 6) {
            return redirect()->to(site_url('user/register'))->with('error', 'Password must be at least 6 characters')->with('old', $old);
        }
        if ($password !== $confirm) {
            return redirect()->to(site_url('user/register'))->with('error', 'Passwords do not match')->with('old', $old);
        }

        $db     = db_connect();
        $exists = $db->table('users')
            ->groupStart()
                ->where('username', $username)
                ->orWhere('email', $email)
            ->groupEnd()
            ->get()
            ->getRowArray();

        if ($exists) {
            return redirect()->to(site_url('user/register'))->with('error', 'Username or email is already registered')->with('old', $old);
        }

        $avatarPath = null;
        $avatarErr  = '';
        $avatarFile = $this->request->getFile('avatar');
        if ($avatarFile && $avatarFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $avatarFile->isValid()) {
                return redirect()->to(site_url('user/register'))->with('error', 'Could not upload the profile photo. Please try again.')->with('old', $old);
            }
            $avatarResult = profile_handle_avatar($avatarFile, null, false, $avatarErr);
            if ($avatarErr !== '') {
                return redirect()->to(site_url('user/register'))->with('error', $avatarErr)->with('old', $old);
            }
            $avatarPath = $avatarResult['path'] ?? null;
        }

        $verificationEnabled = $this->emailVerificationEnabled();
        $code                = $verificationEnabled ? $this->generateVerificationCode() : null;
        $expires             = $verificationEnabled ? date('Y-m-d H:i:s', time() + 15 * 60) : null;
        $now                 = date('Y-m-d H:i:s');

        try {
            $inserted = $db->table('users')->insert([
                'username'                      => $username,
                'email'                         => $email,
                'password'                      => password_hash($password, PASSWORD_BCRYPT),
                'full_name'                     => $fullName,
                'phone'                         => $phone !== '' ? $phone : null,
                'country'                       => $country !== '' ? $country : null,
                'city'                          => $city !== '' ? $city : null,
                'present_address'               => $presentAddress !== '' ? $presentAddress : null,
                'address'                       => $presentAddress !== '' ? $presentAddress : null,
                'billing_country'               => $billingCountry !== '' ? $billingCountry : null,
                'billing_city'                  => $billingCity !== '' ? $billingCity : null,
                'billing_address'               => $billingAddress !== '' ? $billingAddress : null,
                'avatar'                        => $avatarPath,
                'role'                          => 'user',
                'status'                        => 'active',
                'email_verified'                => $verificationEnabled ? 0 : 1,
                'email_verification_code'       => $code,
                'email_verification_expires_at' => $expires,
                'created_at'                    => $now,
                'updated_at'                    => $now,
            ]);
            if (! $inserted) {
                throw new \RuntimeException('Unable to create account.');
            }
        } catch (\Throwable $e) {
            if ($avatarPath && str_starts_with($avatarPath, 'uploads/avatars/')) {
                $avatarFileOnDisk = FCPATH . ltrim($avatarPath, '/');
                if (is_file($avatarFileOnDisk)) {
                    @unlink($avatarFileOnDisk);
                }
            }
            log_message('error', 'Registration failed: ' . $e->getMessage());

            return redirect()->to(site_url('user/register'))->with('error', 'Could not create your account. Please try again.')->with('old', $old);
        }

        $id = (int) $db->insertID();

        if (! $verificationEnabled) {
            $this->setUserSession([
                'id'        => $id,
                'username'  => $username,
                'full_name' => $fullName,
                'role'      => 'user',
                'email'     => $email,
            ]);

            return redirect()->to(site_url('user/dashboard'))->with('success', 'Your account has been created successfully.');
        }

        $sent = $this->sendVerificationEmail($email, (string) $code, $fullName);
        session()->set('pending_verify_email', $email);

        if ($sent) {
            return redirect()->to(site_url('user/verify-email'))->with('success', 'We sent a 6-digit verification code to ' . $email . '.');
        }

        return redirect()->to(site_url('user/verify-email'))->with('notice', 'Your account was created, but we could not send the verification email right now. Please use Resend Code to try again.');
    }

    public function verifyEmail()
    {
        if (session('user_id')) {
            return redirect()->to(site_url('user/dashboard'));
        }

        $this->ensureVerificationColumns();

        if (! $this->emailVerificationEnabled()) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/login'))->with('success', 'Email verification is currently disabled. You can sign in now.');
        }

        $email = $this->pendingVerifyEmail();
        if ($email === '') {
            return redirect()->to(site_url('user/login'))->with('error', 'Please sign in or register to verify your email address.');
        }

        $user = db_connect()->table('users')->where('email', $email)->get()->getRowArray();
        if (! $user) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/register'))->with('error', 'Account not found. Please register again.');
        }
        if ((int) ($user['email_verified'] ?? 0) === 1) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/login'))->with('success', 'Your email is already verified. Please sign in.');
        }

        return view('user/verify_email', [
            'email'   => $email,
            'error'   => session()->getFlashdata('error') ?? '',
            'success' => session()->getFlashdata('success') ?? '',
            'notice'  => session()->getFlashdata('notice') ?? '',
        ]);
    }

    public function attemptVerifyEmail()
    {
        $this->ensureVerificationColumns();

        if (! $this->emailVerificationEnabled()) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/login'))->with('success', 'Email verification is currently disabled. You can sign in now.');
        }

        $email = $this->pendingVerifyEmail();
        if ($email === '') {
            $email = trim((string) $this->request->getPost('email'));
        }
        if ($email === '') {
            return redirect()->to(site_url('user/login'))->with('error', 'Please sign in or register to verify your email address.');
        }

        $code = preg_replace('/\s+/', '', trim((string) $this->request->getPost('code')));
        if ($code === '' || ! preg_match('/^\d{6}$/', $code)) {
            return redirect()->to(site_url('user/verify-email'))->with('error', 'Please enter the 6-digit verification code.');
        }

        $db   = db_connect();
        $user = $db->table('users')->where('email', $email)->get()->getRowArray();
        if (! $user) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/register'))->with('error', 'Account not found. Please register again.');
        }
        if ((int) ($user['email_verified'] ?? 0) === 1) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/login'))->with('success', 'Your email is already verified. Please sign in.');
        }
        if (($user['status'] ?? 'active') !== 'active') {
            return redirect()->to(site_url('user/verify-email'))->with('error', 'Your account is inactive. Please contact support.');
        }

        $storedCode = trim((string) ($user['email_verification_code'] ?? ''));
        $expires    = trim((string) ($user['email_verification_expires_at'] ?? ''));
        if ($storedCode === '' || ! hash_equals($storedCode, $code)) {
            return redirect()->to(site_url('user/verify-email'))->with('error', 'Invalid verification code. Please check the code and try again.');
        }
        if ($expires === '' || strtotime($expires) === false || strtotime($expires) < time()) {
            return redirect()->to(site_url('user/verify-email'))->with('error', 'This verification code has expired. Please request a new code.');
        }

        $db->table('users')->where('id', (int) $user['id'])->update([
            'email_verified'                => 1,
            'email_verification_code'       => null,
            'email_verification_expires_at' => null,
            'verification_token'            => null,
            'updated_at'                    => date('Y-m-d H:i:s'),
        ]);

        $this->setUserSession($user);

        return redirect()->to(site_url('user/dashboard'))->with('success', 'Your email has been verified successfully.');
    }

    public function resendVerification()
    {
        $this->ensureVerificationColumns();

        if (! $this->emailVerificationEnabled()) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/login'))->with('success', 'Email verification is currently disabled. You can sign in now.');
        }

        $email = $this->pendingVerifyEmail();
        if ($email === '') {
            $email = trim((string) $this->request->getPost('email'));
        }
        if ($email === '') {
            return redirect()->to(site_url('user/login'))->with('error', 'Please sign in or register to verify your email address.');
        }

        $db   = db_connect();
        $user = $db->table('users')->where('email', $email)->get()->getRowArray();
        if (! $user) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/register'))->with('error', 'Account not found. Please register again.');
        }
        if ((int) ($user['email_verified'] ?? 0) === 1) {
            session()->remove('pending_verify_email');

            return redirect()->to(site_url('user/login'))->with('success', 'Your email is already verified. Please sign in.');
        }
        if (($user['status'] ?? 'active') !== 'active') {
            return redirect()->to(site_url('user/verify-email'))->with('error', 'Your account is inactive. Please contact support.');
        }

        $code    = $this->generateVerificationCode();
        $expires = date('Y-m-d H:i:s', time() + 15 * 60);
        $db->table('users')->where('id', (int) $user['id'])->update([
            'email_verification_code'       => $code,
            'email_verification_expires_at' => $expires,
            'updated_at'                    => date('Y-m-d H:i:s'),
        ]);

        session()->set('pending_verify_email', $email);
        $sent = $this->sendVerificationEmail($email, $code, (string) ($user['full_name'] ?? ''));

        if ($sent) {
            return redirect()->to(site_url('user/verify-email'))->with('success', 'A new verification code has been sent to ' . $email . '.');
        }

        return redirect()->to(site_url('user/verify-email'))->with('notice', 'We could not send the verification email right now. Please try again in a moment.');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to(site_url('user/login'));
    }
}
