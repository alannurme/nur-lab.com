<?php

/**
 * Optional Two-Factor Authentication helpers (TOTP + Email OTP).
 *
 * - TOTP (RFC 6238, SHA1, 6 digits, 30s period) with encrypted secrets
 * - Email OTP (6-digit hashed codes, 10 minute expiry)
 * - Recovery codes (hashed, one-time use)
 * - Trusted devices ("Remember this device" cookie, 30 days)
 */

if (! defined('TWO_FACTOR_COOKIE_NAME')) {
    define('TWO_FACTOR_COOKIE_NAME', 'nurlab_2fa_device');
}
if (! defined('TWO_FACTOR_DEVICE_DAYS')) {
    define('TWO_FACTOR_DEVICE_DAYS', 30);
}
if (! defined('TWO_FACTOR_PENDING_TTL')) {
    define('TWO_FACTOR_PENDING_TTL', 600);
}
if (! defined('TWO_FACTOR_EMAIL_CODE_TTL')) {
    define('TWO_FACTOR_EMAIL_CODE_TTL', 600);
}

if (! function_exists('two_factor_ensure_schema')) {
    function two_factor_ensure_schema(): void
    {
        if (function_exists('profile_ensure_columns')) {
            profile_ensure_columns();
        }
    }
}

if (! function_exists('two_factor_is_enabled')) {
    function two_factor_is_enabled(array $user): bool
    {
        return (int) ($user['two_factor_enabled'] ?? 0) === 1
            && ((int) ($user['two_factor_totp_enabled'] ?? 0) === 1
                || (int) ($user['two_factor_email_enabled'] ?? 0) === 1);
    }
}

/* -------------------------------------------------------------------------
 * Base32 + TOTP
 * ---------------------------------------------------------------------- */

if (! function_exists('two_factor_base32_encode')) {
    function two_factor_base32_encode(string $data): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $bits     = '';
        $len      = strlen($data);
        for ($i = 0; $i < $len; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $out  .= $alphabet[bindec($chunk)];
        }

        return $out;
    }
}

if (! function_exists('two_factor_base32_decode')) {
    function two_factor_base32_decode(string $secret): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret   = strtoupper((string) preg_replace('/[^A-Za-z2-7]/', '', $secret));
        if ($secret === '') {
            return '';
        }

        $bits = '';
        $len  = strlen($secret);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos($alphabet, $secret[$i]);
            if ($pos === false) {
                continue;
            }
            $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }

        $out   = '';
        $bytes = intdiv(strlen($bits), 8);
        for ($i = 0; $i < $bytes; $i++) {
            $out .= chr(bindec(substr($bits, $i * 8, 8)));
        }

        return $out;
    }
}

if (! function_exists('two_factor_generate_totp_secret')) {
    function two_factor_generate_totp_secret(): string
    {
        return two_factor_base32_encode(random_bytes(20));
    }
}

if (! function_exists('two_factor_totp_code')) {
    function two_factor_totp_code(string $secret, int $timeSlice): string
    {
        $key = two_factor_base32_decode($secret);
        if ($key === '' || $timeSlice <= 0) {
            return '';
        }

        $time   = pack('N*', 0) . pack('N*', $timeSlice);
        $hash   = hash_hmac('sha1', $time, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $value  = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);

        return str_pad((string) ($value % 1000000), 6, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('two_factor_verify_totp')) {
    /**
     * Verify a 6-digit TOTP code with a +/-1 step window and replay protection.
     */
    function two_factor_verify_totp(string $secret, string $code, int $lastStep = 0, ?int &$matchedStep = null): bool
    {
        $code = (string) preg_replace('/\s+/', '', trim($code));
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $secret = strtoupper((string) preg_replace('/[^A-Za-z2-7]/', '', $secret));
        if ($secret === '') {
            return false;
        }

        $current = (int) floor(time() / 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $step = $current + $offset;
            if ($step <= 0 || $step <= $lastStep) {
                continue;
            }
            $expected = two_factor_totp_code($secret, $step);
            if ($expected !== '' && hash_equals($expected, $code)) {
                $matchedStep = $step;

                return true;
            }
        }

        return false;
    }
}

if (! function_exists('two_factor_totp_uri')) {
    function two_factor_totp_uri(string $secret, string $email, string $issuer = ''): string
    {
        $issuer = trim($issuer);
        if ($issuer === '') {
            $issuer = trim((string) setting('site_name', 'NUR LAB'));
        }
        if ($issuer === '') {
            $issuer = 'NUR LAB';
        }

        $label  = rawurlencode($issuer) . ':' . rawurlencode(trim($email));
        $params = http_build_query([
            'secret'    => $secret,
            'issuer'    => $issuer,
            'algorithm' => 'SHA1',
            'digits'    => 6,
            'period'    => 30,
        ], '', '&', PHP_QUERY_RFC3986);

        return 'otpauth://totp/' . $label . '?' . $params;
    }
}

/* -------------------------------------------------------------------------
 * Secret encryption
 * ---------------------------------------------------------------------- */

if (! function_exists('two_factor_encrypt_secret')) {
    function two_factor_encrypt_secret(string $secret): string
    {
        if ($secret === '') {
            return '';
        }
        try {
            $encrypted = service('encrypter')->encrypt($secret);
            if (! is_string($encrypted) || $encrypted === '') {
                return '';
            }

            return 'enc:' . base64_encode($encrypted);
        } catch (\Throwable $e) {
            log_message('error', '2FA secret encryption failed: ' . $e->getMessage());

            return '';
        }
    }
}

if (! function_exists('two_factor_decrypt_secret')) {
    function two_factor_decrypt_secret(string $stored): string
    {
        $stored = trim($stored);
        if ($stored === '') {
            return '';
        }
        if (str_starts_with($stored, 'enc:')) {
            $raw = base64_decode(substr($stored, 4), true);
            if ($raw === false) {
                return '';
            }
            try {
                $plain = service('encrypter')->decrypt($raw);

                return is_string($plain) ? $plain : '';
            } catch (\Throwable $e) {
                log_message('error', '2FA secret decryption failed: ' . $e->getMessage());

                return '';
            }
        }

        return $stored;
    }
}

/* -------------------------------------------------------------------------
 * Email OTP
 * ---------------------------------------------------------------------- */

if (! function_exists('two_factor_generate_email_code')) {
    function two_factor_generate_email_code(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('two_factor_hash_email_code')) {
    function two_factor_hash_email_code(string $code): string
    {
        return hash('sha256', trim($code));
    }
}

if (! function_exists('two_factor_store_email_code')) {
    function two_factor_store_email_code(int $userId, string $code): void
    {
        $now = date('Y-m-d H:i:s');
        db_connect()->table('users')->where('id', $userId)->update([
            'two_factor_email_code'       => two_factor_hash_email_code($code),
            'two_factor_email_expires_at' => date('Y-m-d H:i:s', time() + TWO_FACTOR_EMAIL_CODE_TTL),
            'updated_at'                  => $now,
        ]);
    }
}

if (! function_exists('two_factor_clear_email_code')) {
    function two_factor_clear_email_code(int $userId): void
    {
        db_connect()->table('users')->where('id', $userId)->update([
            'two_factor_email_code'       => null,
            'two_factor_email_expires_at' => null,
            'updated_at'                  => date('Y-m-d H:i:s'),
        ]);
    }
}

if (! function_exists('two_factor_verify_email_code')) {
    function two_factor_verify_email_code(array $user, string $code): bool
    {
        $code = (string) preg_replace('/\s+/', '', trim($code));
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $stored  = trim((string) ($user['two_factor_email_code'] ?? ''));
        $expires = trim((string) ($user['two_factor_email_expires_at'] ?? ''));
        if ($stored === '' || $expires === '') {
            return false;
        }

        $expiresTs = strtotime($expires);
        if ($expiresTs === false || $expiresTs < time()) {
            return false;
        }

        return hash_equals($stored, two_factor_hash_email_code($code));
    }
}

if (! function_exists('two_factor_send_email_code')) {
    function two_factor_send_email_code(array $user, string $code, string $purpose = 'login'): bool
    {
        $email = trim((string) ($user['email'] ?? ''));
        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        try {
            require_once APPPATH . 'Libraries/legacy/bootstrap.php';
            require_once APPPATH . 'Libraries/legacy/utils/Mailer.php';
            $mailer = \Mailer::getInstance();

            return (bool) $mailer->sendTwoFactorCode($email, $code, (string) ($user['full_name'] ?? ''), $purpose);
        } catch (\Throwable $e) {
            log_message('error', '2FA email code failed: ' . $e->getMessage());

            return false;
        }
    }
}

if (! function_exists('two_factor_mask_email')) {
    function two_factor_mask_email(string $email): string
    {
        $email = trim($email);
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2 || $parts[0] === '') {
            return $email;
        }

        $name = $parts[0];
        $len  = strlen($name);
        if ($len <= 2) {
            $masked = substr($name, 0, 1) . str_repeat('*', max(1, $len - 1));
        } else {
            $masked = substr($name, 0, 2) . str_repeat('*', max(1, $len - 2));
        }

        return $masked . '@' . $parts[1];
    }
}

/* -------------------------------------------------------------------------
 * Recovery codes
 * ---------------------------------------------------------------------- */

if (! function_exists('two_factor_generate_recovery_codes')) {
    /**
     * @return list<string>
     */
    function two_factor_generate_recovery_codes(int $count = 8): array
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $max      = strlen($alphabet) - 1;
        $codes    = [];
        for ($i = 0; $i < $count; $i++) {
            $part = '';
            for ($j = 0; $j < 8; $j++) {
                $part .= $alphabet[random_int(0, $max)];
            }
            $codes[] = substr($part, 0, 4) . '-' . substr($part, 4, 4);
        }

        return $codes;
    }
}

if (! function_exists('two_factor_normalize_recovery_code')) {
    function two_factor_normalize_recovery_code(string $code): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $code));
    }
}

if (! function_exists('two_factor_hash_recovery_code')) {
    function two_factor_hash_recovery_code(string $code): string
    {
        return hash('sha256', two_factor_normalize_recovery_code($code));
    }
}

if (! function_exists('two_factor_hash_recovery_codes')) {
    /**
     * @param list<string> $codes
     * @return list<string>
     */
    function two_factor_hash_recovery_codes(array $codes): array
    {
        $hashes = [];
        foreach ($codes as $code) {
            $hashes[] = two_factor_hash_recovery_code((string) $code);
        }

        return $hashes;
    }
}

if (! function_exists('two_factor_verify_recovery_code')) {
    function two_factor_verify_recovery_code(array $user, string $input, ?array &$remainingHashes = null): bool
    {
        $normalized = two_factor_normalize_recovery_code($input);
        if (strlen($normalized) < 6) {
            return false;
        }

        $raw = (string) ($user['two_factor_recovery_codes'] ?? '');
        $hashes = $raw !== '' ? json_decode($raw, true) : [];
        if (! is_array($hashes) || $hashes === []) {
            return false;
        }

        $candidate = two_factor_hash_recovery_code($normalized);
        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && hash_equals($hash, $candidate)) {
                unset($hashes[$index]);
                $remainingHashes = array_values($hashes);

                return true;
            }
        }

        return false;
    }
}

/* -------------------------------------------------------------------------
 * Trusted devices (30-day cookie)
 * ---------------------------------------------------------------------- */

if (! function_exists('two_factor_is_https')) {
    function two_factor_is_https(): bool
    {
        $https = $_SERVER['HTTPS'] ?? '';
        if ($https !== '' && strtolower((string) $https) !== 'off') {
            return true;
        }

        return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }
}

if (! function_exists('two_factor_get_device_cookie')) {
    function two_factor_get_device_cookie($request = null): string
    {
        try {
            $request = $request ?? service('request');
            $value   = $request->getCookie(TWO_FACTOR_COOKIE_NAME);

            return is_string($value) ? trim($value) : '';
        } catch (\Throwable $e) {
            return '';
        }
    }
}

if (! function_exists('two_factor_is_trusted_device')) {
    function two_factor_is_trusted_device(int $userId, $request = null): bool
    {
        $cookie = two_factor_get_device_cookie($request);
        if ($cookie === '' || ! preg_match('/^([a-f0-9]{32}):([a-f0-9]{64})$/', $cookie, $m)) {
            return false;
        }

        try {
            $db  = db_connect();
            $row = $db->table('user_trusted_devices')
                ->where('selector', $m[1])
                ->where('user_id', $userId)
                ->get()
                ->getRowArray();
            if (! $row) {
                return false;
            }

            $expiresTs = strtotime((string) ($row['expires_at'] ?? ''));
            if ($expiresTs === false || $expiresTs < time()) {
                $db->table('user_trusted_devices')->where('id', (int) $row['id'])->delete();

                return false;
            }

            if (! hash_equals((string) $row['token_hash'], hash('sha256', $m[2]))) {
                return false;
            }

            $db->table('user_trusted_devices')->where('id', (int) $row['id'])->update([
                'last_used_at' => date('Y-m-d H:i:s'),
            ]);

            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Trusted device check failed: ' . $e->getMessage());

            return false;
        }
    }
}

if (! function_exists('two_factor_remember_device')) {
    function two_factor_remember_device(int $userId, $request = null): string
    {
        try {
            $request   = $request ?? service('request');
            $selector  = bin2hex(random_bytes(16));
            $validator = bin2hex(random_bytes(32));
            $now       = date('Y-m-d H:i:s');
            $expires   = date('Y-m-d H:i:s', time() + TWO_FACTOR_DEVICE_DAYS * 86400);

            $ua = '';
            $ip = '';
            try {
                $ua = substr((string) $request->getUserAgent(), 0, 255);
            } catch (\Throwable $e) {
            }
            try {
                $ip = substr((string) $request->getIPAddress(), 0, 45);
            } catch (\Throwable $e) {
            }

            db_connect()->table('user_trusted_devices')->insert([
                'user_id'      => $userId,
                'selector'     => $selector,
                'token_hash'   => hash('sha256', $validator),
                'user_agent'   => $ua !== '' ? $ua : null,
                'ip_address'   => $ip !== '' ? $ip : null,
                'expires_at'   => $expires,
                'created_at'   => $now,
                'last_used_at' => $now,
            ]);

            return $selector . ':' . $validator;
        } catch (\Throwable $e) {
            log_message('error', 'Remember device failed: ' . $e->getMessage());

            return '';
        }
    }
}

if (! function_exists('two_factor_attach_device_cookie')) {
    function two_factor_attach_device_cookie($response, string $cookieValue)
    {
        if ($cookieValue === '' || ! is_object($response) || ! method_exists($response, 'setCookie')) {
            return $response;
        }

        $response->setCookie(
            TWO_FACTOR_COOKIE_NAME,
            $cookieValue,
            TWO_FACTOR_DEVICE_DAYS * 86400,
            '',
            '/',
            '',
            two_factor_is_https(),
            true,
            'Lax'
        );

        return $response;
    }
}

if (! function_exists('two_factor_revoke_device')) {
    function two_factor_revoke_device(int $userId, int $deviceId): bool
    {
        if ($deviceId <= 0) {
            return false;
        }
        try {
            $db = db_connect();
            $db->table('user_trusted_devices')->where('id', $deviceId)->where('user_id', $userId)->delete();

            return $db->affectedRows() > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

if (! function_exists('two_factor_revoke_all_devices')) {
    function two_factor_revoke_all_devices(int $userId): void
    {
        try {
            db_connect()->table('user_trusted_devices')->where('user_id', $userId)->delete();
        } catch (\Throwable $e) {
            log_message('error', 'Revoke trusted devices failed: ' . $e->getMessage());
        }
    }
}

if (! function_exists('two_factor_list_devices')) {
    function two_factor_list_devices(int $userId): array
    {
        try {
            $db  = db_connect();
            $now = date('Y-m-d H:i:s');
            $db->table('user_trusted_devices')->where('user_id', $userId)->where('expires_at <', $now)->delete();

            return $db->table('user_trusted_devices')
                ->where('user_id', $userId)
                ->orderBy('last_used_at', 'DESC')
                ->orderBy('created_at', 'DESC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return [];
        }
    }
}

/* -------------------------------------------------------------------------
 * Pending login session
 * ---------------------------------------------------------------------- */

if (! function_exists('two_factor_clear_pending')) {
    function two_factor_clear_pending(): void
    {
        session()->remove([
            'pending_2fa_user_id',
            'pending_2fa_context',
            'pending_2fa_redirect',
            'pending_2fa_started_at',
        ]);
    }
}

if (! function_exists('two_factor_start_pending')) {
    /**
     * Put the user into the pending 2FA state. Returns false only when an
     * email code was requested but the email could not be sent.
     */
    function two_factor_start_pending(array $user, string $context, string $redirect = ''): bool
    {
        session()->regenerate(true);
        session()->set([
            'pending_2fa_user_id'    => (int) $user['id'],
            'pending_2fa_context'    => $context,
            'pending_2fa_redirect'   => $redirect,
            'pending_2fa_started_at' => time(),
        ]);

        if ((int) ($user['two_factor_email_enabled'] ?? 0) === 1) {
            $code = two_factor_generate_email_code();
            two_factor_store_email_code((int) $user['id'], $code);

            return two_factor_send_email_code($user, $code, 'login');
        }

        return true;
    }
}

if (! function_exists('two_factor_pending')) {
    /**
     * @return array{user: array, context: string, redirect: string, started_at: int}|null
     */
    function two_factor_pending(string $expectedContext): ?array
    {
        $userId    = (int) (session()->get('pending_2fa_user_id') ?? 0);
        $context   = (string) (session()->get('pending_2fa_context') ?? '');
        $startedAt = (int) (session()->get('pending_2fa_started_at') ?? 0);

        if ($userId <= 0 || $startedAt <= 0 || (time() - $startedAt) > TWO_FACTOR_PENDING_TTL) {
            two_factor_clear_pending();

            return null;
        }
        if ($context !== $expectedContext) {
            return null;
        }

        $user = db_connect()->table('users')->where('id', $userId)->get()->getRowArray();
        if (! $user || ! two_factor_is_enabled($user) || ($user['status'] ?? 'active') !== 'active') {
            two_factor_clear_pending();

            return null;
        }

        return [
            'user'       => $user,
            'context'    => $context,
            'redirect'   => (string) (session()->get('pending_2fa_redirect') ?? ''),
            'started_at' => $startedAt,
        ];
    }
}

if (! function_exists('two_factor_verify_user_code')) {
    /**
     * @return array{ok: bool, method: string, error: string, matched_step: ?int, remaining_recovery_hashes: ?array}
     */
    function two_factor_verify_user_code(array $user, string $code, string $recoveryCode = ''): array
    {
        $result = [
            'ok'                        => false,
            'method'                    => '',
            'error'                     => '',
            'matched_step'              => null,
            'remaining_recovery_hashes' => null,
        ];

        if (trim($recoveryCode) !== '') {
            $remaining = null;
            if (two_factor_verify_recovery_code($user, $recoveryCode, $remaining)) {
                $result['ok']                        = true;
                $result['method']                    = 'recovery';
                $result['remaining_recovery_hashes'] = $remaining;

                return $result;
            }
            $result['error'] = 'Invalid recovery code. Please check the code and try again.';

            return $result;
        }

        $code = (string) preg_replace('/\s+/', '', trim($code));
        if (! preg_match('/^\d{6}$/', $code)) {
            $result['error'] = 'Please enter the 6-digit verification code.';

            return $result;
        }

        $totpEnabled  = (int) ($user['two_factor_totp_enabled'] ?? 0) === 1;
        $emailEnabled = (int) ($user['two_factor_email_enabled'] ?? 0) === 1;

        if ($totpEnabled) {
            $secret = two_factor_decrypt_secret((string) ($user['two_factor_secret'] ?? ''));
            if ($secret !== '') {
                $matchedStep = null;
                $lastStep    = (int) ($user['two_factor_last_totp_step'] ?? 0);
                if (two_factor_verify_totp($secret, $code, $lastStep, $matchedStep)) {
                    $result['ok']           = true;
                    $result['method']       = 'totp';
                    $result['matched_step'] = $matchedStep;

                    return $result;
                }
            }
        }

        if ($emailEnabled && two_factor_verify_email_code($user, $code)) {
            $result['ok']     = true;
            $result['method'] = 'email';

            return $result;
        }

        $result['error'] = 'Invalid verification code. Please check the code and try again.';

        return $result;
    }
}

if (! function_exists('two_factor_after_verification')) {
    /**
     * Persist the verification result and optionally create a trusted device.
     * Returns the cookie value to attach, or '' when not remembering.
     */
    function two_factor_after_verification(int $userId, array $result, bool $remember, $request = null): string
    {
        $db     = db_connect();
        $update = ['updated_at' => date('Y-m-d H:i:s')];
        $method = (string) ($result['method'] ?? '');

        if ($method === 'totp' && ! empty($result['matched_step'])) {
            $update['two_factor_last_totp_step'] = (int) $result['matched_step'];
        } elseif ($method === 'email') {
            $update['two_factor_email_code']       = null;
            $update['two_factor_email_expires_at'] = null;
        } elseif ($method === 'recovery') {
            $remaining = is_array($result['remaining_recovery_hashes'] ?? null) ? $result['remaining_recovery_hashes'] : [];
            $update['two_factor_recovery_codes'] = $remaining === [] ? null : json_encode(array_values($remaining));
        }

        $db->table('users')->where('id', $userId)->update($update);

        if ($remember) {
            return two_factor_remember_device($userId, $request);
        }

        return '';
    }
}

if (! function_exists('two_factor_resend_email_code')) {
    /**
     * @return array{ok: bool, message: string}
     */
    function two_factor_resend_email_code(array $user): array
    {
        if ((int) ($user['two_factor_email_enabled'] ?? 0) !== 1) {
            return ['ok' => false, 'message' => 'Email OTP is not enabled on your account.'];
        }

        $userId = (int) $user['id'];
        if (! security_rate_limit('2fa_resend_cd_' . $userId, 1, 60)) {
            return ['ok' => false, 'message' => 'Please wait a minute before requesting another code.'];
        }
        if (! security_rate_limit('2fa_resend_' . $userId, 3, 600)) {
            return ['ok' => false, 'message' => 'Too many code requests. Please wait a few minutes and try again.'];
        }

        $code = two_factor_generate_email_code();
        two_factor_store_email_code($userId, $code);
        $sent = two_factor_send_email_code($user, $code, 'login');

        if ($sent) {
            return ['ok' => true, 'message' => 'A new 6-digit code has been sent to your email.'];
        }

        return ['ok' => false, 'message' => 'We could not send the email code right now. Please try again shortly.'];
    }
}

/* -------------------------------------------------------------------------
 * Profile actions
 * ---------------------------------------------------------------------- */

if (! function_exists('two_factor_handle_profile_action')) {
    /**
     * @return array{message: string, error: string, new_recovery_codes: list<string>}
     */
    function two_factor_handle_profile_action(string $action, array $user, $request = null): array
    {
        $request = $request ?? service('request');
        $out     = ['message' => '', 'error' => '', 'new_recovery_codes' => []];
        $userId  = (int) ($user['id'] ?? 0);
        if ($userId <= 0) {
            $out['error'] = 'Account not found.';

            return $out;
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $clearSetupSession = static function () use ($userId): void {
            if ((int) (session()->get('two_factor_totp_setup_user') ?? 0) === $userId) {
                session()->remove(['two_factor_totp_setup_secret', 'two_factor_totp_setup_user']);
            }
            if ((int) (session()->get('two_factor_email_setup_user') ?? 0) === $userId) {
                session()->remove('two_factor_email_setup_user');
            }
        };

        if ($action === 'two_factor_setup_totp') {
            if ((int) ($user['two_factor_totp_enabled'] ?? 0) === 1) {
                $out['error'] = 'Authenticator app is already enabled.';

                return $out;
            }
            $secret = two_factor_generate_totp_secret();
            session()->set([
                'two_factor_totp_setup_secret' => $secret,
                'two_factor_totp_setup_user'   => $userId,
            ]);
            $out['message'] = 'Scan the QR code with your authenticator app, then enter the 6-digit code to confirm.';

            return $out;
        }

        if ($action === 'two_factor_cancel_totp') {
            if ((int) (session()->get('two_factor_totp_setup_user') ?? 0) === $userId) {
                session()->remove(['two_factor_totp_setup_secret', 'two_factor_totp_setup_user']);
            }
            $out['message'] = 'Authenticator setup cancelled.';

            return $out;
        }

        if ($action === 'two_factor_confirm_totp') {
            $setupUser   = (int) (session()->get('two_factor_totp_setup_user') ?? 0);
            $setupSecret = (string) (session()->get('two_factor_totp_setup_secret') ?? '');
            if ($setupUser !== $userId || $setupSecret === '') {
                $out['error'] = 'Authenticator setup session expired. Please start again.';

                return $out;
            }

            $code        = trim((string) $request->getPost('two_factor_code'));
            $matchedStep = null;
            if (! two_factor_verify_totp($setupSecret, $code, 0, $matchedStep)) {
                $out['error'] = 'Invalid authenticator code. Please check the time on your device and try again.';

                return $out;
            }

            $encrypted = two_factor_encrypt_secret($setupSecret);
            if ($encrypted === '') {
                $out['error'] = 'Could not securely store the authenticator secret. Please try again.';

                return $out;
            }

            $update = [
                'two_factor_secret'         => $encrypted,
                'two_factor_totp_enabled'   => 1,
                'two_factor_enabled'        => 1,
                'two_factor_last_totp_step' => $matchedStep,
                'updated_at'                => $now,
            ];
            if (empty($user['two_factor_confirmed_at'])) {
                $update['two_factor_confirmed_at'] = $now;
            }

            $existingCodes = json_decode((string) ($user['two_factor_recovery_codes'] ?? ''), true);
            if (! is_array($existingCodes) || $existingCodes === []) {
                $plain = two_factor_generate_recovery_codes(8);
                $update['two_factor_recovery_codes'] = json_encode(two_factor_hash_recovery_codes($plain));
                $out['new_recovery_codes']           = $plain;
            }

            $db->table('users')->where('id', $userId)->update($update);
            session()->remove(['two_factor_totp_setup_secret', 'two_factor_totp_setup_user']);

            $out['message'] = 'Authenticator app enabled successfully.';

            return $out;
        }

        if ($action === 'two_factor_email_send') {
            $email = trim((string) ($user['email'] ?? ''));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $out['error'] = 'Add a valid email address to your profile first.';

                return $out;
            }
            if (! security_rate_limit('2fa_setup_email_' . $userId, 3, 600)) {
                $out['error'] = 'Too many code requests. Please wait a few minutes and try again.';

                return $out;
            }

            $code = two_factor_generate_email_code();
            two_factor_store_email_code($userId, $code);
            session()->set('two_factor_email_setup_user', $userId);

            if (! two_factor_send_email_code($user, $code, 'setup')) {
                $out['error'] = 'We could not send the verification email right now. Please try again.';

                return $out;
            }

            $out['message'] = 'We sent a 6-digit code to your email. Enter it below to enable Email OTP.';

            return $out;
        }

        if ($action === 'two_factor_cancel_email') {
            if ((int) (session()->get('two_factor_email_setup_user') ?? 0) === $userId) {
                session()->remove('two_factor_email_setup_user');
            }
            two_factor_clear_email_code($userId);
            $out['message'] = 'Email OTP setup cancelled.';

            return $out;
        }

        if ($action === 'two_factor_email_confirm') {
            if ((int) (session()->get('two_factor_email_setup_user') ?? 0) !== $userId) {
                $out['error'] = 'Email OTP setup session expired. Please request a new code.';

                return $out;
            }

            $code = trim((string) $request->getPost('two_factor_email_code'));
            if (! two_factor_verify_email_code($user, $code)) {
                $out['error'] = 'Invalid or expired email code. Please try again.';

                return $out;
            }

            $update = [
                'two_factor_email_enabled'    => 1,
                'two_factor_enabled'          => 1,
                'two_factor_email_code'       => null,
                'two_factor_email_expires_at' => null,
                'updated_at'                  => $now,
            ];
            if (empty($user['two_factor_confirmed_at'])) {
                $update['two_factor_confirmed_at'] = $now;
            }

            $existingCodes = json_decode((string) ($user['two_factor_recovery_codes'] ?? ''), true);
            if (! is_array($existingCodes) || $existingCodes === []) {
                $plain = two_factor_generate_recovery_codes(8);
                $update['two_factor_recovery_codes'] = json_encode(two_factor_hash_recovery_codes($plain));
                $out['new_recovery_codes']           = $plain;
            }

            $db->table('users')->where('id', $userId)->update($update);
            session()->remove('two_factor_email_setup_user');
            $out['message'] = 'Email OTP enabled successfully.';

            return $out;
        }

        if ($action === 'two_factor_disable') {
            $currentPassword = (string) $request->getPost('current_password');
            if ($currentPassword === '' || ! password_verify($currentPassword, (string) ($user['password'] ?? ''))) {
                $out['error'] = 'Enter your current password to disable two-factor authentication.';

                return $out;
            }

            $db->table('users')->where('id', $userId)->update([
                'two_factor_enabled'          => 0,
                'two_factor_totp_enabled'     => 0,
                'two_factor_email_enabled'    => 0,
                'two_factor_secret'           => null,
                'two_factor_recovery_codes'   => null,
                'two_factor_confirmed_at'     => null,
                'two_factor_email_code'       => null,
                'two_factor_email_expires_at' => null,
                'two_factor_last_totp_step'   => null,
                'updated_at'                  => $now,
            ]);
            two_factor_revoke_all_devices($userId);
            $clearSetupSession();
            $out['message'] = 'Two-factor authentication has been disabled.';

            return $out;
        }

        if ($action === 'two_factor_regenerate_codes') {
            if (! two_factor_is_enabled($user)) {
                $out['error'] = 'Enable two-factor authentication first.';

                return $out;
            }
            $currentPassword = (string) $request->getPost('current_password');
            if ($currentPassword === '' || ! password_verify($currentPassword, (string) ($user['password'] ?? ''))) {
                $out['error'] = 'Enter your current password to regenerate recovery codes.';

                return $out;
            }

            $plain = two_factor_generate_recovery_codes(8);
            $db->table('users')->where('id', $userId)->update([
                'two_factor_recovery_codes' => json_encode(two_factor_hash_recovery_codes($plain)),
                'updated_at'                => $now,
            ]);
            $out['new_recovery_codes'] = $plain;
            $out['message']            = 'New recovery codes generated. Save them now — they will not be shown again.';

            return $out;
        }

        if ($action === 'two_factor_revoke_all') {
            two_factor_revoke_all_devices($userId);
            $out['message'] = 'All trusted devices have been removed.';

            return $out;
        }

        if (str_starts_with($action, 'two_factor_revoke_device:')) {
            $deviceId = (int) substr($action, strlen('two_factor_revoke_device:'));
            if (two_factor_revoke_device($userId, $deviceId)) {
                $out['message'] = 'Trusted device removed.';
            } else {
                $out['error'] = 'Device not found.';
            }

            return $out;
        }

        $out['error'] = 'Unknown two-factor action.';

        return $out;
    }
}

if (! function_exists('two_factor_profile_data')) {
    /**
     * @return array{enabled: bool, totp_enabled: bool, email_enabled: bool, setup_secret: string, totp_uri: string, email_setup_pending: bool, recovery_count: int, devices: array}
     */
    function two_factor_profile_data(array $user): array
    {
        $userId       = (int) ($user['id'] ?? 0);
        $enabled      = two_factor_is_enabled($user);
        $totpEnabled  = (int) ($user['two_factor_totp_enabled'] ?? 0) === 1 && trim((string) ($user['two_factor_secret'] ?? '')) !== '';
        $emailEnabled = (int) ($user['two_factor_email_enabled'] ?? 0) === 1;

        $setupSecret = '';
        if ($userId > 0 && (int) (session()->get('two_factor_totp_setup_user') ?? 0) === $userId) {
            $setupSecret = (string) (session()->get('two_factor_totp_setup_secret') ?? '');
        }

        $totpUri = '';
        if ($setupSecret !== '') {
            $totpUri = two_factor_totp_uri($setupSecret, (string) ($user['email'] ?? ''), (string) setting('site_name', 'NUR LAB'));
        }

        $emailSetupPending = $userId > 0 && (int) (session()->get('two_factor_email_setup_user') ?? 0) === $userId;

        $hashes = json_decode((string) ($user['two_factor_recovery_codes'] ?? ''), true);
        $recoveryCount = is_array($hashes) ? count($hashes) : 0;

        $devices = $enabled && $userId > 0 ? two_factor_list_devices($userId) : [];

        return [
            'enabled'             => $enabled,
            'totp_enabled'        => $totpEnabled,
            'email_enabled'       => $emailEnabled,
            'setup_secret'        => $setupSecret,
            'totp_uri'            => $totpUri,
            'email_setup_pending' => $emailSetupPending,
            'recovery_count'      => $recoveryCount,
            'devices'             => $devices,
        ];
    }
}
