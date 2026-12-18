<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class ProfileController extends BaseController
{
    private function currentAdmin(): array
    {
        $db    = db_connect();
        $id    = (int) (session('admin_id') ?? session('user_id'));
        $admin = $db->table('users')->where('id', $id)->get()->getRowArray();

        if (! $admin) {
            session()->destroy();
            redirect()->to(site_url('admin/login'))->send();
            exit;
        }

        return $admin;
    }

    public function index()
    {
        profile_ensure_columns();

        $admin     = $this->currentAdmin();
        $db        = db_connect();
        $message   = '';
        $error     = '';
        $activeTab = 'profile';

        if ($this->request->getMethod() === 'POST') {
            $fields = [
                'full_name'           => trim((string) $this->request->getPost('full_name')),
                'username'            => trim((string) $this->request->getPost('username')),
                'email'               => trim((string) $this->request->getPost('email')),
                'phone'               => trim((string) $this->request->getPost('phone')),
                'country'             => trim((string) $this->request->getPost('country')),
                'city'                => trim((string) $this->request->getPost('city')),
                'present_address'     => trim((string) $this->request->getPost('present_address')),
                'billing_country'     => trim((string) $this->request->getPost('billing_country')),
                'billing_city'        => trim((string) $this->request->getPost('billing_city')),
                'billing_address'     => trim((string) $this->request->getPost('billing_address')),
            ];

            $postedTab = (string) $this->request->getPost('active_tab');
            if (in_array($postedTab, ['profile', 'billing', 'security'], true)) {
                $activeTab = $postedTab;
            }

            $currentPassword = (string) $this->request->getPost('current_password');
            $newPassword     = (string) $this->request->getPost('new_password');
            $confirmPassword = (string) $this->request->getPost('confirm_password');

            if ($fields['full_name'] === '' || $fields['username'] === '' || $fields['email'] === '') {
                $error = 'Name, username and email are required.';
            } elseif (! filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $exists = $db->table('users')
                    ->where('id !=', (int) $admin['id'])
                    ->groupStart()
                        ->where('username', $fields['username'])
                        ->orWhere('email', $fields['email'])
                    ->groupEnd()
                    ->get()
                    ->getRowArray();

                if ($exists) {
                    $error = 'Username or email is already taken.';
                }
            }

            if ($error === '' && ($currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '')) {
                if (! password_verify($currentPassword, (string) $admin['password'])) {
                    $error = 'Current password is incorrect.';
                } elseif (strlen($newPassword) < 6) {
                    $error = 'New password must be at least 6 characters.';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = 'New passwords do not match.';
                }
            }

            $avatarResult = ['changed' => false, 'path' => $admin['avatar'] ?? null];
            if ($error === '') {
                $avatarErr    = '';
                $avatarResult = profile_handle_avatar(
                    $this->request->getFile('avatar'),
                    $admin['avatar'] ?? null,
                    (bool) $this->request->getPost('remove_avatar'),
                    $avatarErr
                );
                if ($avatarErr !== '') {
                    $error = $avatarErr;
                }
            }

            if ($error === '') {
                $update               = $fields;
                $update['address']    = $fields['present_address'];
                $update['updated_at'] = date('Y-m-d H:i:s');
                if ($newPassword !== '') {
                    $update['password'] = password_hash($newPassword, PASSWORD_BCRYPT);
                }
                if ($avatarResult['changed']) {
                    $update['avatar'] = $avatarResult['path'];
                }

                $db->table('users')->where('id', (int) $admin['id'])->update($update);

                session()->set([
                    'username'  => $fields['username'],
                    'full_name' => $fields['full_name'],
                    'email'     => $fields['email'],
                ]);

                $admin   = array_merge($admin, $update);
                $message = 'Profile updated successfully.';
            } else {
                $admin = array_merge($admin, $fields);
            }
        }

        return view('layouts/admin', [
            'pageTitle'      => 'Profile Settings',
            'currentSection' => 'profile',
            'content'        => view('shared/profile_settings', [
                'profile'    => $admin,
                'formAction' => site_url('admin/profile'),
                'isAdmin'    => true,
                'message'    => $message,
                'error'      => $error,
                'activeTab'  => $activeTab,
                'heading'    => 'Profile Settings',
                'subtitle'   => 'Manage your admin profile, billing address and account security.',
                'backUrl'    => site_url('admin/dashboard'),
                'backLabel'  => 'Back to Console',
            ]),
        ]);
    }
}
