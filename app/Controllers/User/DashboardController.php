<?php

namespace App\Controllers\User;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ServiceModel;
use App\Models\SaasServiceModel;
use App\Models\ToolModel;

class DashboardController extends BaseController
{
    private function currentUser(): array
    {
        $db   = db_connect();
        $id   = (int) session('user_id');
        $user = $db->table('users')->where('id', $id)->get()->getRowArray();

        if (! $user) {
            session()->destroy();
            redirect()->to(site_url('user/login'))->send();
            exit;
        }

        return $user;
    }

    private function returnTabFragment(): string
    {
        $tab = strtolower(trim((string) $this->request->getPost('return_tab')));
        $allowed = [
            'overview', 'tasks-list', 'tasks-kanban', 'milestones', 'gantt', 'notes',
            'files', 'comments', 'feedback', 'timesheets', 'invoices', 'payments',
            'expenses', 'contracts',
        ];

        return in_array($tab, $allowed, true) ? '?tab=' . $tab : '';
    }

    private function currentTab(): string
    {
        $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'overview')));
        $allowed = [
            'overview', 'tasks-list', 'tasks-kanban', 'milestones', 'gantt', 'notes',
            'files', 'comments', 'feedback', 'timesheets', 'invoices', 'payments',
            'expenses', 'contracts',
        ];

        return in_array($tab, $allowed, true) ? $tab : 'overview';
    }

    /**
     * Restrict a service_orders query to orders owned by the given user.
     * Email matching is only allowed for verified accounts and legacy orders
     * that are not linked to another user account.
     */
    private function scopeOrdersToUser($builder, array $user)
    {
        $userId   = (int) ($user['id'] ?? 0);
        $email    = trim((string) ($user['email'] ?? ''));
        $verified = (int) ($user['email_verified'] ?? 0) === 1;

        $builder->groupStart()->where('user_id', $userId);
        if ($verified && $email !== '') {
            $builder->groupStart()
                ->groupStart()
                    ->where('user_id', null)
                    ->orWhere('user_id', 0)
                ->groupEnd()
                ->where('customer_email', $email)
            ->groupEnd();
        }
        $builder->groupEnd();

        return $builder;
    }

    private function userOrders(array $user): array
    {
        $db = db_connect();

        return $this->scopeOrdersToUser($db->table('service_orders'), $user)
            ->orderBy('created_at', 'DESC')
            ->get()
            ->getResultArray();
    }

    public function index()
    {
        $user   = $this->currentUser();
        $orders = $this->userOrders($user);

        $stats = [
            'total'       => count($orders),
            'pending'     => 0,
            'processing'  => 0,
            'completed'   => 0,
            'cancelled'   => 0,
            'total_spent' => 0.0,
        ];

        foreach ($orders as $o) {
            $st = strtolower((string) ($o['order_status'] ?? 'pending'));
            if ($st === 'confirmed') {
                $st = 'processing';
            }
            if (isset($stats[$st])) {
                $stats[$st]++;
            }
            if (strtolower((string) ($o['payment_status'] ?? '')) === 'paid' || $st === 'completed') {
                $stats['total_spent'] += (float) ($o['package_price'] ?? 0);
            }
        }

        $displayName = trim((string) ($user['full_name'] ?? '')) ?: (string) ($user['username'] ?? 'User');

        helper('resource');
        resource_ensure_schema();
        $resourceOrders = resource_user_orders((int) ($user['id'] ?? 0));
        $resourceStats  = [
            'total'           => count($resourceOrders),
            'paid'            => 0,
            'pending'         => 0,
            'cancelled'       => 0,
            'spent'           => 0.0,
            'licenses'        => 0,
            'active_licenses' => 0,
        ];
        foreach ($resourceOrders as $ro) {
            $pay = strtolower(trim((string) ($ro['payment_status'] ?? '')));
            $st  = strtolower(trim((string) ($ro['order_status'] ?? '')));
            if ($pay === 'paid' || $st === 'completed') {
                $resourceStats['paid']++;
                $resourceStats['spent'] += (float) ($ro['price'] ?? 0);
            } elseif (in_array($st, ['cancelled', 'failed'], true) || in_array($pay, ['cancelled', 'failed', 'refunded'], true)) {
                $resourceStats['cancelled']++;
            } else {
                $resourceStats['pending']++;
            }
            if (! empty($ro['license']) && is_array($ro['license'])) {
                $resourceStats['licenses']++;
                if (strtolower((string) ($ro['license']['status'] ?? '')) === 'active') {
                    $resourceStats['active_licenses']++;
                }
            }
        }
        $resources = resource_all(true, 6);

        $services = (new ServiceModel())->active(4);
        $tools    = [];
        foreach ((new ToolModel())->active(12) as $tool) {
            if (($tool['status'] ?? '') !== 'active') {
                continue;
            }
            $tools[] = $tool;
            if (count($tools) >= 4) {
                break;
            }
        }
        $saasServices = (new SaasServiceModel())->active(6);

        return view('layouts/user', [
            'panelTitle'    => 'Dashboard',
            'panelSubtitle' => 'Welcome back, ' . $displayName,
            'activeMenu'    => 'dashboard',
            'user'          => $user,
            'content'       => view('user/dashboard', [
                'user'           => $user,
                'orders'         => $orders,
                'stats'          => $stats,
                'resourceOrders' => $resourceOrders,
                'resourceStats'  => $resourceStats,
                'resources'      => $resources,
                'services'       => $services,
                'tools'          => $tools,
                'saasServices'   => $saasServices,
            ]),
        ]);
    }

    public function orders()
    {
        helper('order_workspace');

        $user   = $this->currentUser();
        $orders = $this->userOrders($user);

        $stats = [
            'total'       => count($orders),
            'pending'     => 0,
            'processing'  => 0,
            'completed'   => 0,
            'cancelled'   => 0,
            'total_spent' => 0.0,
        ];

        foreach ($orders as $o) {
            $st = strtolower(trim((string) ($o['order_status'] ?? 'pending')));
            if ($st === '') {
                $st = 'pending';
            }
            if ($st === 'confirmed') {
                $st = 'processing';
            }
            if (isset($stats[$st])) {
                $stats[$st]++;
            }
            if (strtolower((string) ($o['payment_status'] ?? '')) === 'paid' || $st === 'completed') {
                $stats['total_spent'] += (float) ($o['package_price'] ?? 0);
            }
        }

        $counts = order_workspace_counts(array_column($orders, 'id'));

        return view('layouts/user', [
            'panelTitle'    => 'My Orders',
            'panelSubtitle' => 'Track all your service orders in one place',
            'activeMenu'    => 'orders',
            'user'          => $user,
            'content'       => view('user/orders', [
                'user'   => $user,
                'orders' => $orders,
                'stats'  => $stats,
                'counts' => $counts,
            ]),
        ]);
    }

    private function startDueBillPayment(array $order, array $user, string $displayName): array
    {
        $orderId = (int) ($order['id'] ?? 0);

        if (! \App\Libraries\PipraPay::isEnabled()) {
            return ['ok' => false, 'error' => 'Online payment is currently unavailable. Please try again later.'];
        }

        $summary = order_workspace_due_summary($orderId);
        $due     = (float) ($summary['due'] ?? 0);
        if ($due <= 0) {
            return ['ok' => false, 'error' => 'There is no due bill to pay for this order.'];
        }

        $prep = order_workspace_prepare_due_payment($orderId, $due);
        if (empty($prep['ok'])) {
            return ['ok' => false, 'error' => (string) ($prep['error'] ?? 'Could not prepare the payment.')];
        }

        $paymentId = (int) $prep['payment_id'];
        $reused    = ! empty($prep['reused']);

        $customerName  = trim((string) ($order['customer_name'] ?? '')) ?: $displayName;
        $customerEmail = trim((string) ($order['customer_email'] ?? '')) ?: trim((string) ($user['email'] ?? ''));
        $customerPhone = trim((string) ($order['customer_phone'] ?? '')) ?: trim((string) ($user['phone'] ?? ''));

        $pp    = new \App\Libraries\PipraPay();
        $ppRes = $pp->createPayment([
            'full_name'   => $customerName,
            'email'       => $customerEmail,
            'mobile'      => $customerPhone,
            'amount'      => $due,
            'return_url'  => site_url('pages/payment_return.php?order_id=' . $orderId . '&payment_id=' . $paymentId),
            'webhook_url' => site_url('pages/payment_webhook.php'),
            'metadata'    => ['order_id' => $orderId, 'payment_id' => $paymentId, 'type' => 'due'],
        ]);

        if (! empty($ppRes['ok']) && ! empty($ppRes['data']['pp_url'])) {
            order_workspace_attach_due_payment_session($paymentId, $orderId, (string) ($ppRes['data']['pp_id'] ?? ''), $due);
            order_workspace_log(
                $orderId,
                'user',
                (int) ($user['id'] ?? 0),
                $displayName,
                'payment_initiated',
                'Customer started online payment of ৳' . number_format($due, 0) . ' for due bill via PipraPay'
            );

            return ['ok' => true, 'redirect' => (string) $ppRes['data']['pp_url']];
        }

        if (! $reused) {
            db_connect()->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->delete();
        }

        $ppError = ! empty($ppRes['error']) ? (string) $ppRes['error'] : 'Please try again.';

        return ['ok' => false, 'error' => 'Could not start online payment. ' . $ppError];
    }

    public function orderDetail(string $id)
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $user    = $this->currentUser();
        $orderId = (int) $id;
        $db      = db_connect();

        $order = $this->scopeOrdersToUser($db->table('service_orders')->where('id', $orderId), $user)
            ->get()
            ->getRowArray();

        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $displayName = trim((string) ($user['full_name'] ?? '')) ?: ((string) ($user['username'] ?? 'Customer'));

        if ($this->request->getMethod() === 'POST') {
            $action = (string) $this->request->getPost('action');
            $result = ['ok' => false, 'error' => 'Unknown action.'];

            if ($action === 'add_task') {
                $result = order_workspace_add_task($orderId, (int) $user['id'], 'user', (int) $user['id'], $displayName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'due_date'    => $this->request->getPost('due_date'),
                ]);
            } elseif ($action === 'update_task') {
                $result = order_workspace_update_task((int) $this->request->getPost('task_id'), $orderId, 'user', (int) $user['id'], $displayName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'due_date'    => $this->request->getPost('due_date'),
                    'status'      => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'toggle_task') {
                $result = order_workspace_update_task((int) $this->request->getPost('task_id'), $orderId, 'user', (int) $user['id'], $displayName, [
                    'status' => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'delete_task') {
                $result = order_workspace_delete_task((int) $this->request->getPost('task_id'), $orderId, 'user', (int) $user['id'], $displayName);
            } elseif ($action === 'add_extra') {
                $result = order_workspace_add_extra($orderId, (int) $user['id'], 'user', (int) $user['id'], $displayName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'price'       => $this->request->getPost('price'),
                ]);
            } elseif ($action === 'delete_extra') {
                $result = order_workspace_delete_extra((int) $this->request->getPost('extra_id'), $orderId, 'user', (int) $user['id'], $displayName);
            } elseif ($action === 'add_comment') {
                $result = order_workspace_add_comment($orderId, 'user', (int) $user['id'], $displayName, (string) $this->request->getPost('message'));
            } elseif ($action === 'add_milestone') {
                $result = order_workspace_add_milestone($orderId, 'user', (int) $user['id'], $displayName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'due_date'    => $this->request->getPost('due_date'),
                ]);
            } elseif ($action === 'update_milestone') {
                $result = order_workspace_update_milestone((int) $this->request->getPost('milestone_id'), $orderId, 'user', (int) $user['id'], $displayName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'due_date'    => $this->request->getPost('due_date'),
                    'status'      => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'toggle_milestone') {
                $result = order_workspace_update_milestone((int) $this->request->getPost('milestone_id'), $orderId, 'user', (int) $user['id'], $displayName, [
                    'status' => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'delete_milestone') {
                $result = order_workspace_delete_milestone((int) $this->request->getPost('milestone_id'), $orderId, 'user', (int) $user['id'], $displayName);
            } elseif ($action === 'add_note') {
                $result = order_workspace_add_note($orderId, 'user', (int) $user['id'], $displayName, [
                    'title' => $this->request->getPost('title'),
                    'body'  => $this->request->getPost('body'),
                ]);
            } elseif ($action === 'update_note') {
                $result = order_workspace_update_note((int) $this->request->getPost('note_id'), $orderId, 'user', (int) $user['id'], $displayName, [
                    'title' => $this->request->getPost('title'),
                    'body'  => $this->request->getPost('body'),
                ]);
            } elseif ($action === 'delete_note') {
                $result = order_workspace_delete_note((int) $this->request->getPost('note_id'), $orderId, 'user', (int) $user['id'], $displayName);
            } elseif ($action === 'add_file_url') {
                $result = order_workspace_add_file_url($orderId, (string) $this->request->getPost('file_url'), (string) $this->request->getPost('title'), 'user', (int) $user['id'], $displayName);
            } elseif ($action === 'delete_file') {
                $result = order_workspace_delete_file((int) $this->request->getPost('file_id'), $orderId, 'user', (int) $user['id'], $displayName);
            } elseif ($action === 'add_feedback') {
                $result = order_workspace_add_feedback($orderId, (int) $user['id'], 'user', (int) $user['id'], $displayName, [
                    'rating'   => $this->request->getPost('rating'),
                    'feedback' => $this->request->getPost('feedback'),
                ]);
            } elseif ($action === 'delete_feedback') {
                $result = order_workspace_delete_feedback((int) $this->request->getPost('feedback_id'), $orderId, 'user', (int) $user['id'], $displayName);
            } elseif ($action === 'sign_contract') {
                $result = order_workspace_sign_contract((int) $this->request->getPost('contract_id'), $orderId, 'user', (int) $user['id'], $displayName);
            } elseif ($action === 'pay_due') {
                $result = $this->startDueBillPayment($order, $user, $displayName);
                if (! empty($result['ok']) && ! empty($result['redirect'])) {
                    return redirect()->to((string) $result['redirect']);
                }
            }

            if (! empty($result['ok'])) {
                session()->setFlashdata('order_msg', 'Your changes have been saved.');
            } else {
                session()->setFlashdata('order_error', (string) ($result['error'] ?? 'Something went wrong.'));
            }

            return redirect()->to(site_url('user/orders/' . $orderId) . $this->returnTabFragment());
        }

        $tasks      = order_workspace_tasks($orderId);
        $extras     = order_workspace_extras($orderId);
        $activities = order_workspace_activities($orderId);
        $progress   = order_workspace_progress($order, $tasks);
        order_workspace_ensure_order_invoice($order);
        $invoices   = order_workspace_invoices($orderId);
        $milestones = order_workspace_milestones($orderId);
        $notes      = order_workspace_notes($orderId);
        $files      = order_workspace_files($orderId);
        $feedback   = order_workspace_feedbacks($orderId);
        $timesheets = order_workspace_timesheets($orderId);
        order_workspace_ensure_order_payment($order);
        $payments   = order_workspace_payments($orderId);
        $expenses   = order_workspace_expenses($orderId);
        $contracts  = order_workspace_contracts($orderId);

        $service = null;
        if (! empty($order['service_id'])) {
            $service = $db->table('services')->where('id', (int) $order['service_id'])->get()->getRowArray();
        }

        return view('layouts/user', [
            'panelTitle'    => 'Order #' . $orderId,
            'panelSubtitle' => (string) ($order['service_name'] ?? 'Order workspace'),
            'activeMenu'    => 'orders',
            'user'          => $user,
            'content'       => view('user/order_detail', [
                'activeTab'  => $this->currentTab(),
                'user'       => $user,
                'order'      => $order,
                'service'    => $service,
                'tasks'      => $tasks,
                'extras'     => $extras,
                'invoices'   => $invoices,
                'activities' => $activities,
                'milestones' => $milestones,
                'notes'      => $notes,
                'files'      => $files,
                'feedback'   => $feedback,
                'timesheets' => $timesheets,
                'payments'   => $payments,
                'expenses'          => $expenses,
                'contracts'         => $contracts,
                'progress'          => $progress,
                'message'           => (string) session()->getFlashdata('order_msg'),
                'error'      => (string) session()->getFlashdata('order_error'),
            ]),
        ]);
    }

    public function invoice(string $orderId, string $invoiceId)
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $user    = $this->currentUser();
        $orderId = (int) $orderId;
        $db      = db_connect();

        $order = $this->scopeOrdersToUser($db->table('service_orders')->where('id', $orderId), $user)
            ->get()
            ->getRowArray();

        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        order_workspace_ensure_order_invoice($order);
        $invoice = order_workspace_invoice($orderId, (int) $invoiceId);
        if (! $invoice) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $invoiceUrl  = site_url('user/orders/' . $orderId . '/invoices/' . (int) $invoice['id']);
        $isDownload  = $this->request->getGet('download') === '1';
        $siteName    = function_exists('setting') ? (string) setting('site_name', 'NUR LAB') : 'NUR LAB';
        $siteLogo    = function_exists('setting') ? (string) setting('site_logo', '') : '';
        $siteEmail   = function_exists('setting') ? (string) setting('site_email', '') : '';
        $sitePhone   = function_exists('setting') ? (string) setting('site_phone', '') : '';
        $siteAddress = function_exists('setting') ? (string) setting('site_address', '') : '';

        $html = view('shared/invoice', [
            'order'       => $order,
            'invoice'     => $invoice,
            'backUrl'     => site_url('user/orders/' . $orderId) . '#invoices',
            'backLabel'   => 'Back to Order #' . $orderId,
            'invoiceUrl'  => $invoiceUrl,
            'downloadUrl' => $invoiceUrl . '?download=1',
            'isDownload'  => $isDownload,
            'siteName'    => $siteName,
            'siteLogo'    => $siteLogo,
            'siteEmail'   => $siteEmail,
            'sitePhone'   => $sitePhone,
            'siteAddress' => $siteAddress,
        ]);

        if ($isDownload) {
            $filename = 'Invoice-' . preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($invoice['invoice_number'] ?? ('INV-' . $invoice['id']))) . '.html';

            return $this->response->download($filename, $html);
        }

        return $html;
    }

    public function downloadFile(string $orderId, string $fileId)
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $user    = $this->currentUser();
        $orderId = (int) $orderId;
        $db      = db_connect();

        $order = $this->scopeOrdersToUser($db->table('service_orders')->where('id', $orderId), $user)
            ->get()
            ->getRowArray();

        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $file = order_workspace_file($orderId, (int) $fileId);
        if (! $file) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $rel  = ltrim((string) ($file['file_path'] ?? ''), '/');
        $full = FCPATH . $rel;
        if ($rel === '' || ! str_starts_with($rel, 'uploads/orders/') || ! is_file($full)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $response = $this->response->download($full, null);
        if ($response instanceof \CodeIgniter\HTTP\DownloadResponse) {
            $response->setFileName((string) ($file['file_name'] ?: basename($full)));
        }

        return $response;
    }

    public function profile()
    {
        profile_ensure_columns();

        $user      = $this->currentUser();
        $db        = db_connect();
        $message   = '';
        $error     = '';
        $activeTab = 'profile';
        $newRecoveryCodes = [];

        if ($this->request->getMethod() === 'POST') {
            $twoFactorAction = trim((string) $this->request->getPost('two_factor_action'));
            if ($twoFactorAction !== '') {
                $activeTab        = 'security';
                $tfResult         = two_factor_handle_profile_action($twoFactorAction, $user, $this->request);
                $message          = $tfResult['message'];
                $error            = $tfResult['error'];
                $newRecoveryCodes = $tfResult['new_recovery_codes'];
                $freshUser        = $db->table('users')->where('id', (int) $user['id'])->get()->getRowArray();
                if ($freshUser) {
                    $user = $freshUser;
                }
                if (in_array($twoFactorAction, ['two_factor_disable', 'two_factor_revoke_all'], true) || str_starts_with($twoFactorAction, 'two_factor_revoke_device:')) {
                    $this->response->deleteCookie(TWO_FACTOR_COOKIE_NAME);
                    unset($_COOKIE[TWO_FACTOR_COOKIE_NAME]);
                }
            } else {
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
            $emailChanged    = strcasecmp($fields['email'], (string) ($user['email'] ?? '')) !== 0;

            if ($fields['full_name'] === '' || $fields['username'] === '' || $fields['email'] === '') {
                $error = 'Name, username and email are required.';
            } elseif (! filter_var($fields['email'], FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $exists = $db->table('users')
                    ->where('id !=', (int) $user['id'])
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

            if ($error === '' && $emailChanged) {
                if ($currentPassword === '' || ! password_verify($currentPassword, (string) $user['password'])) {
                    $error = 'Current password is required to change your email address.';
                }
            }

            if ($error === '' && ($newPassword !== '' || $confirmPassword !== '')) {
                if (! password_verify($currentPassword, (string) $user['password'])) {
                    $error = 'Current password is incorrect.';
                } elseif (! security_password_strong($newPassword)) {
                    $error = 'New password must be at least 8 characters and include letters and numbers.';
                } elseif ($newPassword !== $confirmPassword) {
                    $error = 'New passwords do not match.';
                }
            }

            $avatarResult = ['changed' => false, 'path' => $user['avatar'] ?? null];
            if ($error === '') {
                $avatarErr    = '';
                $avatarResult = profile_handle_avatar(
                    $this->request->getFile('avatar'),
                    $user['avatar'] ?? null,
                    (bool) $this->request->getPost('remove_avatar'),
                    $avatarErr
                );
                if ($avatarErr !== '') {
                    $error = $avatarErr;
                }
            }

            if ($error === '') {
                $update                = $fields;
                $update['address']     = $fields['present_address'];
                $update['updated_at']  = date('Y-m-d H:i:s');
                if ($newPassword !== '') {
                    $update['password'] = password_hash($newPassword, PASSWORD_BCRYPT);
                }
                if ($avatarResult['changed']) {
                    $update['avatar'] = $avatarResult['path'];
                }

                $newVerifyCode = null;
                if ($emailChanged) {
                    $newVerifyCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $update['email_verified']                = 0;
                    $update['email_verification_code']       = $newVerifyCode;
                    $update['email_verification_expires_at'] = date('Y-m-d H:i:s', time() + 15 * 60);
                }

                $db->table('users')->where('id', (int) $user['id'])->update($update);

                if ($newPassword !== '') {
                    two_factor_revoke_all_devices((int) $user['id']);
                    $this->response->deleteCookie(TWO_FACTOR_COOKIE_NAME);
                    unset($_COOKIE[TWO_FACTOR_COOKIE_NAME]);
                }

                session()->set([
                    'username'  => $fields['username'],
                    'full_name' => $fields['full_name'],
                    'email'     => $fields['email'],
                ]);

                $user = array_merge($user, $update);

                if ($emailChanged && $newVerifyCode !== null) {
                    try {
                        require_once APPPATH . 'Libraries/legacy/bootstrap.php';
                        require_once APPPATH . 'Libraries/legacy/utils/Mailer.php';
                        \Mailer::getInstance()->sendVerificationCode($fields['email'], $newVerifyCode, $fields['full_name']);
                    } catch (\Throwable $e) {
                        log_message('error', 'Email change verification mail failed: ' . $e->getMessage());
                    }
                    $message = 'Profile updated. Please verify your new email address at your next sign-in.';
                } else {
                    $message = 'Profile updated successfully.';
                }
            } else {
                $user = array_merge($user, $fields);
            }
            }
        }

        $twoFactorData = two_factor_profile_data($user);

        return view('layouts/user', [
            'panelTitle'    => 'Profile Settings',
            'panelSubtitle' => 'Manage your profile, billing address and account security',
            'activeMenu'    => 'profile',
            'user'          => $user,
            'content'       => view('shared/profile_settings', [
                'profile'          => $user,
                'formAction'       => site_url('user/profile'),
                'isAdmin'          => false,
                'message'          => $message,
                'error'            => $error,
                'activeTab'        => $activeTab,
                'twoFactor'        => $twoFactorData,
                'newRecoveryCodes' => $newRecoveryCodes,
                'heading'          => 'Profile Settings',
                'subtitle'   => 'Manage your profile, billing address and account security.',
                'backUrl'    => site_url('user/dashboard'),
                'backLabel'  => 'Back to Dashboard',
                'hideHead'   => true,
            ]),
        ]);
    }

    public function services()
    {
        $user        = $this->currentUser();
        $allServices = (new ServiceModel())->active(200);
        $grouped     = [];

        foreach ($allServices as $service) {
            $cat = $service['category'] ?: 'Other Services';
            $grouped[$cat][] = $service;
        }

        return view('layouts/user', [
            'panelTitle'    => 'Browse Services',
            'panelSubtitle' => 'Explore our services and place an order right from your panel',
            'activeMenu'    => 'services',
            'user'          => $user,
            'content'       => view('user/services', [
                'user'            => $user,
                'groupedServices' => $grouped,
            ]),
        ]);
    }

    private function profileStatus(?array $user): array
    {
        if (! $user) {
            return [
                'complete' => false,
                'name'     => '',
                'email'    => '',
                'phone'    => '',
                'address'  => '',
            ];
        }

        $fullName = trim((string) ($user['full_name'] ?? ''));
        $email    = trim((string) ($user['email'] ?? ''));
        $phone    = trim((string) ($user['phone'] ?? ''));
        $address  = trim((string) ($user['present_address'] ?? ''));
        if ($address === '') {
            $address = trim((string) ($user['address'] ?? ''));
        }
        $displayName = $fullName !== '' ? $fullName : trim((string) ($user['username'] ?? ''));

        return [
            'complete' => $fullName !== '' && $email !== '' && $phone !== '' && $address !== '',
            'name'     => $displayName,
            'email'    => $email,
            'phone'    => $phone,
            'address'  => $address,
        ];
    }

    public function service(string $slugOrId)
    {
        $user    = $this->currentUser();
        $service = (new ServiceModel())->findBySlugOrId($slugOrId);

        if (! $service) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $orderSuccess = false;
        $errorMsg     = '';
        $profile      = $this->profileStatus($user);

        if ($this->request->getMethod() === 'POST' && $this->request->getPost('place_order')) {
            helper('order_workspace');
            require_once APPPATH . 'Libraries/legacy/bootstrap.php';
            require_once APPPATH . 'Libraries/legacy/models/Order.php';

            if (! \App\Libraries\PipraPay::isEnabled()) {
                $errorMsg = 'Online payment is currently unavailable. Orders cannot be placed right now. Please try again later.';
            } else {
                $orderModel = new \Order();

                if ($profile['complete']) {
                    $customerName    = $profile['name'];
                    $customerEmail   = $profile['email'];
                    $customerPhone   = $profile['phone'];
                    $customerAddress = $profile['address'];
                } else {
                    $customerName    = trim((string) $this->request->getPost('customer_name'));
                    $customerEmail   = trim((string) $this->request->getPost('customer_email'));
                    $customerPhone   = trim((string) $this->request->getPost('customer_phone'));
                    $customerAddress = trim((string) ($this->request->getPost('customer_address') ?? ''));

                    // Save missing profile details back to the user's profile (only blank fields).
                    $fill = [];
                    if (trim((string) ($user['full_name'] ?? '')) === '' && $customerName !== '') {
                        $fill['full_name'] = $customerName;
                    }
                    if (trim((string) ($user['email'] ?? '')) === '' && $customerEmail !== '') {
                        $fill['email'] = $customerEmail;
                    }
                    if (trim((string) ($user['phone'] ?? '')) === '' && $customerPhone !== '') {
                        $fill['phone'] = $customerPhone;
                    }
                    if (trim((string) ($user['present_address'] ?? '')) === '' && trim((string) ($user['address'] ?? '')) === '' && $customerAddress !== '') {
                        $fill['present_address'] = $customerAddress;
                    }
                    if ($fill !== []) {
                        $fill['updated_at'] = date('Y-m-d H:i:s');
                        db_connect()->table('users')->where('id', (int) $user['id'])->update($fill);
                        $user    = array_merge($user, $fill);
                        $profile = $this->profileStatus($user);
                    }
                }

                $projectTitle    = trim((string) $this->request->getPost('project_title'));
                $projectDeadline = trim((string) $this->request->getPost('project_deadline'));
                if ($projectDeadline !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $projectDeadline)) {
                    $projectDeadline = '';
                }
                $referenceLinks = trim((string) $this->request->getPost('reference_links'));
                $orderDetails   = trim((string) $this->request->getPost('order_details'));

                $requestedPackage = trim((string) $this->request->getPost('package_name'));
                $resolvedPackage  = security_resolve_service_package($service, $requestedPackage);

                if (! $resolvedPackage) {
                    $errorMsg = 'Please select a valid package.';
                } elseif ($customerName === '' || $customerEmail === '' || $customerPhone === '') {
                    $errorMsg = 'Please provide your full name, email address and phone number.';
                } elseif ($orderDetails === '') {
                    $errorMsg = 'Please describe your project requirements in the Project Details field.';
                } else {
                    $orderData = [
                        'user_id'          => (int) $user['id'],
                        'service_id'       => $service['id'],
                        'service_name'     => $service['title'],
                        'project_title'    => $projectTitle !== '' ? $projectTitle : null,
                        'project_deadline' => $projectDeadline !== '' ? $projectDeadline : null,
                        'package_name'     => $resolvedPackage['name'],
                        'package_price'    => $resolvedPackage['price'],
                        'customer_name'    => $customerName,
                        'customer_email'   => $customerEmail,
                        'customer_phone'   => $customerPhone,
                        'customer_address' => $customerAddress,
                        'order_details'    => $orderDetails,
                        'reference_links'  => $referenceLinks !== '' ? $referenceLinks : null,
                        'payment_method'   => 'PipraPay',
                    ];

                    $newOrderId = $orderModel->createOrder($orderData);

                    if ($newOrderId) {
                        $pp    = new \App\Libraries\PipraPay();
                        $ppRes = $pp->createPayment([
                            'full_name'   => $orderData['customer_name'],
                            'email'       => $orderData['customer_email'],
                            'mobile'      => $orderData['customer_phone'],
                            'amount'      => (float) $orderData['package_price'],
                            'return_url'  => site_url('pages/payment_return.php?order_id=' . $newOrderId),
                            'webhook_url' => site_url('pages/payment_webhook.php'),
                            'metadata'    => ['order_id' => (int) $newOrderId],
                        ]);

                        if (! empty($ppRes['ok']) && ! empty($ppRes['data']['pp_url'])) {
                            db_connect()->table('service_orders')->where('id', (int) $newOrderId)->update([
                                'transaction_id' => (string) ($ppRes['data']['pp_id'] ?? ''),
                                'payment_method' => 'PipraPay',
                                'updated_at'     => date('Y-m-d H:i:s'),
                            ]);

                            order_workspace_log((int) $newOrderId, 'user', (int) $user['id'], $profile['name'] ?: (string) ($user['username'] ?? 'Customer'), 'order_placed', 'Order placed for ' . $service['title'] . ' (' . $resolvedPackage['name'] . ')');

                            return redirect()->to((string) $ppRes['data']['pp_url']);
                        }

                        db_connect()->table('service_orders')->where('id', (int) $newOrderId)->delete();

                        $ppError  = ! empty($ppRes['error']) ? (string) $ppRes['error'] : 'Please try again.';
                        $errorMsg = 'Could not start online payment. ' . $ppError;
                    } else {
                        $errorMsg = 'Failed to place order. Please try again.';
                    }
                }
            }
        }

        $packages = ! empty($service['packages']) ? json_decode((string) $service['packages'], true) : [];

        return view('layouts/user', [
            'panelTitle'    => (string) $service['title'],
            'panelSubtitle' => 'Service details & ordering',
            'activeMenu'    => 'services',
            'user'          => $user,
            'content'       => view('user/service_detail', [
                'user'          => $user,
                'service'       => $service,
                'packages'      => is_array($packages) ? $packages : [],
                'order_success' => $orderSuccess,
                'error_msg'     => $errorMsg,
                'profile'       => $profile,
            ]),
        ]);
    }

    public function resources()
    {
        $user = $this->currentUser();
        helper('resource');
        resource_ensure_schema();

        $all     = resource_all(true, 500);
        $grouped = [];
        foreach ($all as $resource) {
            $cat = trim((string) ($resource['category'] ?? '')) ?: 'General';
            $grouped[$cat][] = $resource;
        }

        return view('layouts/user', [
            'panelTitle'    => 'Resources',
            'panelSubtitle' => 'Premium digital resources with optional license keys',
            'activeMenu'    => 'resources',
            'user'          => $user,
            'content'       => view('user/resources', [
                'user'             => $user,
                'groupedResources' => $grouped,
            ]),
        ]);
    }

    public function resourceOrders()
    {
        $user = $this->currentUser();
        helper('resource');
        resource_ensure_schema();

        $orders = resource_user_orders((int) ($user['id'] ?? 0));

        return view('layouts/user', [
            'panelTitle'    => 'My Resource Orders',
            'panelSubtitle' => 'Your purchased resources and license keys',
            'activeMenu'    => 'resource-orders',
            'user'          => $user,
            'content'       => view('user/resource_orders', [
                'user'   => $user,
                'orders' => $orders,
            ]),
        ]);
    }

    public function resource(string $slugOrId)
    {
        $user = $this->currentUser();
        helper('resource');
        resource_ensure_schema();

        $resource = resource_find_by_slug_or_id($slugOrId, true);
        if (! $resource) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $errorMsg = '';
        $profile  = $this->profileStatus($user);

        $purchased   = resource_user_has_paid_order((int) ($user['id'] ?? 0), (int) ($resource['id'] ?? 0));
        $downloadUrl = $purchased ? resource_download_url((string) ($resource['resource_url'] ?? '')) : '';

        if ($this->request->getMethod() === 'POST' && $this->request->getPost('place_order')) {
            $post = [
                'customer_name'  => $this->request->getPost('customer_name'),
                'customer_email' => $this->request->getPost('customer_email'),
                'customer_phone' => $this->request->getPost('customer_phone'),
                'order_details'  => $this->request->getPost('order_details'),
            ];

            $result = resource_place_order($resource, $user, $post, $profile);
            if (! empty($result['ok']) && ! empty($result['redirect'])) {
                return redirect()->to((string) $result['redirect']);
            }
            $errorMsg = (string) ($result['error'] ?? 'Could not place the order. Please try again.');

            $freshUser = db_connect()->table('users')->where('id', (int) $user['id'])->get()->getRowArray();
            if ($freshUser) {
                $user    = $freshUser;
                $profile = $this->profileStatus($user);
            }
        }

        return view('layouts/user', [
            'panelTitle'    => (string) $resource['title'],
            'panelSubtitle' => 'Resource details & checkout',
            'activeMenu'    => 'resources',
            'user'          => $user,
            'content'       => view('user/resource_detail', [
                'user'         => $user,
                'resource'     => $resource,
                'error_msg'    => $errorMsg,
                'profile'      => $profile,
                'purchased'    => $purchased,
                'download_url' => $downloadUrl,
            ]),
        ]);
    }

    public function tools()
    {
        $user     = $this->currentUser();
        $allTools = (new ToolModel())->active(200);
        $grouped  = [];

        foreach ($allTools as $tool) {
            if (($tool['status'] ?? '') !== 'active') {
                continue;
            }
            $cat = $tool['category'] ?: 'Uncategorized';
            $grouped[$cat][] = $tool;
        }

        $catIcons = [];
        foreach (CategoryModel::toolCategories() as $tc) {
            $catIcons[$tc['name']] = $tc['icon'];
        }

        return view('layouts/user', [
            'panelTitle'    => 'Free Tools',
            'panelSubtitle' => 'Professional-grade utilities and curated digital resources',
            'activeMenu'    => 'tools',
            'user'          => $user,
            'content'       => view('user/tools', [
                'user'        => $user,
                'groupedTools' => $grouped,
                'catIcons'    => $catIcons,
            ]),
        ]);
    }

    public function saasService()
    {
        $user  = $this->currentUser();
        $items = (new SaasServiceModel())->active(200);
        $grouped = [];

        foreach ($items as $item) {
            $cat = trim((string) ($item['category'] ?? ''));
            if ($cat === '') {
                $cat = 'SaaS Service';
            }
            $grouped[$cat][] = $item;
        }

        return view('layouts/user', [
            'panelTitle'    => 'SaaS Service',
            'panelSubtitle' => 'Access our SaaS services — click any item to open its website',
            'activeMenu'    => 'saas-service',
            'user'          => $user,
            'content'       => view('user/saas-service', [
                'user'                => $user,
                'groupedSaasServices' => $grouped,
            ]),
        ]);
    }

    public function tool(string $slugOrId)
    {
        $user = $this->currentUser();
        $tool = (new ToolModel())->findBySlugOrId($slugOrId);

        if (! $tool) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        if (! empty($tool['external_url'])) {
            return redirect()->to((string) $tool['external_url']);
        }

        return view('layouts/user', [
            'panelTitle'    => (string) $tool['title'],
            'panelSubtitle' => 'Free Tool',
            'activeMenu'    => 'tools',
            'user'          => $user,
            'content'       => view('user/tool_detail', [
                'user'      => $user,
                'tool'      => $tool,
                'geminiKey' => (string) setting('gemini_api_key', ''),
            ]),
        ]);
    }

    public function subscriptions()
    {
        $user = $this->currentUser();

        // Build subscription cards shown on the User Panel Subscriptions hub.
        // Add more cards here as new subscription services are enabled from the Admin Panel.
        $smsPackageCount = 0;
        $smsCredits      = null;
        $smsStatus       = '';
        try {
            require_once APPPATH . 'Libraries/legacy/sms_manager.php';
            $conn = sms_pdo();
            sms_ensure_tables($conn);
            $smsPackageCount = (int) $conn->query("SELECT COUNT(*) FROM sms_packages WHERE status = 'active'")->fetchColumn();
            $email = trim((string) ($user['email'] ?? ''));
            if ($email !== '') {
                $stmt = $conn->prepare('SELECT sms_credits, status FROM sms_clients WHERE email = ? ORDER BY id DESC LIMIT 1');
                $stmt->execute([$email]);
                $client = $stmt->fetch();
                if ($client) {
                    $smsCredits = (int) ($client['sms_credits'] ?? 0);
                    $smsStatus  = (string) ($client['status'] ?? '');
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'User subscriptions hub SMS load failed: ' . $e->getMessage());
        }

        $mosquePackageCount = 0;
        $mosqueApkReady     = false;
        try {
            require_once APPPATH . 'Libraries/legacy/mosque_manager.php';
            $mConn = mosque_pdo();
            mosque_ensure_tables($mConn);
            $mosquePackageCount = (int) $mConn->query("SELECT COUNT(*) FROM mosque_packages WHERE status = 'active'")->fetchColumn();
            $mosqueApkInfo      = mosque_apk_info();
            $mosqueApkReady     = ! empty($mosqueApkInfo['available']);
        } catch (\Throwable $e) {
            log_message('error', 'User subscriptions hub Mosque load failed: ' . $e->getMessage());
        }

        $items = [
            [
                'key'         => 'sms',
                'title'       => 'SMS Subscription',
                'description' => 'Browse SMS packages, manage your SMS balance, view delivery logs, and integrate via API.',
                'icon'        => 'fas fa-comment-sms',
                'accent'      => '#22c55e',
                'url'         => site_url('user/sms'),
                'badge'       => $smsStatus === 'active'
                    ? 'Active'
                    : ($smsPackageCount > 0 ? $smsPackageCount . ' Packages' : 'Available'),
                'badge_class' => $smsStatus === 'active' ? 'active' : 'neutral',
                'meta'        => $smsCredits !== null
                    ? number_format($smsCredits) . ' SMS credits available'
                    : ($smsPackageCount > 0 ? $smsPackageCount . ' active packages' : 'Click to view plans'),
            ],
            [
                'key'         => 'mosque',
                'title'       => 'Mosque Management',
                'description' => 'View Mosque Management subscription packages and download the Android APK.',
                'icon'        => 'fas fa-mosque',
                'accent'      => '#3b82f6',
                'url'         => site_url('user/subscriptions/mosque'),
                'badge'       => $mosqueApkReady
                    ? 'APK Ready'
                    : ($mosquePackageCount > 0 ? $mosquePackageCount . ' Packages' : 'Available'),
                'badge_class' => $mosqueApkReady ? 'active' : 'neutral',
                'meta'        => $mosquePackageCount > 0
                    ? $mosquePackageCount . ' active packages'
                    : 'Click to view details',
            ],
        ];

        return view('layouts/user', [
            'panelTitle'    => 'Subscriptions',
            'panelSubtitle' => 'Select a subscription service to view plans and manage access',
            'activeMenu'    => 'subscriptions',
            'user'          => $user,
            'content'       => view('user/subscriptions', [
                'user'          => $user,
                'subscriptions' => $items,
            ]),
        ]);
    }

    public function mosque()
    {
        $user = $this->currentUser();

        require_once APPPATH . 'Libraries/legacy/mosque_manager.php';
        $packages = [];
        $apkInfo  = mosque_apk_info();
        try {
            $conn = mosque_pdo();
            mosque_ensure_tables($conn);
            $packages = mosque_active_packages($conn);
        } catch (\Throwable $e) {
            log_message('error', 'User Mosque Management load failed: ' . $e->getMessage());
        }

        return view('layouts/user', [
            'panelTitle'    => 'Mosque Management',
            'panelSubtitle' => 'Subscription packages and Android APK download',
            'activeMenu'    => 'subscriptions',
            'user'          => $user,
            'content'       => view('user/mosque', [
                'user'     => $user,
                'packages' => $packages,
                'apkInfo'  => $apkInfo,
            ]),
        ]);
    }

    public function sms()
    {
        $user = $this->currentUser();

        require_once APPPATH . 'Libraries/legacy/sms_manager.php';
        $conn = sms_pdo();
        sms_ensure_tables($conn);
        sms_expire_clients($conn);

        $packages = [];
        $smsClient = null;
        $recentOrders = [];
        $recentLogs = [];
        $smsUsage = ['remaining' => 0, 'used' => 0, 'total' => 0, 'percent' => 0, 'expires_at' => null, 'expired' => false];
        $smsWarning = null;
        $errorMsg = (string) session()->getFlashdata('sms_error');
        $successMsg = (string) session()->getFlashdata('sms_success');
        $paymentEnabled = \App\Libraries\PipraPay::isEnabled();

        try {
            $packages = $conn->query("SELECT * FROM sms_packages WHERE status = 'active' ORDER BY display_order ASC, id ASC")->fetchAll();

            $email = trim((string) ($user['email'] ?? ''));
            if ($email !== '') {
                $stmt = $conn->prepare('SELECT * FROM sms_clients WHERE email = ? ORDER BY id DESC LIMIT 1');
                $stmt->execute([$email]);
                $row = $stmt->fetch();
                if ($row) {
                    $smsClient = $row;
                }
            }
            if ($smsClient) {
                $clientId = (int) $smsClient['id'];
                $ord = $conn->prepare('SELECT * FROM sms_orders WHERE client_id = ? ORDER BY id DESC LIMIT 10');
                $ord->execute([$clientId]);
                $recentOrders = $ord->fetchAll();

                $remaining = max(0, (int) ($smsClient['sms_credits'] ?? 0));
                $usedStmt = $conn->prepare("SELECT COALESCE(SUM(sms_parts), 0) FROM sms_logs WHERE client_id = ? AND status IN ('sent', 'delivered')");
                $usedStmt->execute([$clientId]);
                $used = max(0, (int) $usedStmt->fetchColumn());
                $total = $remaining + $used;
                $expiresAt = ! empty($smsClient['sms_expires_at']) ? (string) $smsClient['sms_expires_at'] : null;
                $expired = $expiresAt !== null && strtotime($expiresAt) !== false && strtotime($expiresAt) < time();
                $smsUsage = [
                    'remaining'  => $remaining,
                    'used'       => $used,
                    'total'      => $total,
                    'percent'    => $total > 0 ? (int) round(($used / $total) * 100) : 0,
                    'expires_at' => $expiresAt,
                    'expired'    => $expired,
                ];

                // Low-credit / expiry warning shown at the top of the user SMS panel.
                if ($expired) {
                    $smsWarning = [
                        'type' => 'danger',
                        'icon' => 'fa-circle-exclamation',
                        'text' => 'Your SMS package validity has expired and your remaining SMS credits have been reset to zero. Please purchase a new package to continue sending SMS.',
                    ];
                } elseif ($remaining <= 0) {
                    $smsWarning = [
                        'type' => 'danger',
                        'icon' => 'fa-circle-exclamation',
                        'text' => 'Your SMS credits are finished (0 left). Purchase a new SMS package to continue sending messages.',
                    ];
                } elseif ($total > 0 && ($remaining <= 100 || ($remaining / $total) <= 0.2)) {
                    $smsWarning = [
                        'type' => 'warning',
                        'icon' => 'fa-triangle-exclamation',
                        'text' => 'Your SMS credits are running low — only ' . number_format($remaining) . ' SMS left. Top up soon to avoid interruption.',
                    ];
                }
                if ($expiresAt !== null && ! $expired && $remaining > 0) {
                    $daysLeft = (int) floor((strtotime($expiresAt) - time()) / 86400);
                    if ($daysLeft <= 7) {
                        $expMsg = 'Your SMS credits will expire on ' . date('d M Y', strtotime($expiresAt)) . ' (' . max(0, $daysLeft) . ' day' . ($daysLeft === 1 ? '' : 's') . ' left).';
                        if ($smsWarning === null) {
                            $smsWarning = ['type' => 'warning', 'icon' => 'fa-clock', 'text' => $expMsg];
                        } else {
                            $smsWarning['text'] .= ' ' . $expMsg;
                        }
                    }
                }

                $logsStmt = $conn->prepare('SELECT id, recipient, message, sms_parts, status, created_at, sent_at FROM sms_logs WHERE client_id = ? ORDER BY id DESC LIMIT 10');
                $logsStmt->execute([$clientId]);
                $recentLogs = $logsStmt->fetchAll();
            }
        } catch (\Throwable $e) {
            log_message('error', 'User SMS page load failed: ' . $e->getMessage());
        }

        return view('layouts/user', [
            'panelTitle'    => 'SMS Subscription',
            'panelSubtitle' => 'View SMS packages and your SMS account details',
            'activeMenu'    => 'sms',
            'user'          => $user,
            'content'       => view('user/sms', [
                'user'           => $user,
                'packages'       => $packages,
                'smsClient'      => $smsClient,
                'recentOrders'   => $recentOrders,
                'recentLogs'     => $recentLogs,
                'smsUsage'       => $smsUsage,
                'smsWarning'     => $smsWarning,
                'error_msg'      => $errorMsg,
                'success_msg'    => $successMsg,
                'paymentEnabled' => $paymentEnabled,
            ]),
        ]);
    }

    /**
     * Start an SMS package checkout through PipraPay.
     * Credits are added automatically once the payment is confirmed.
     */
    public function smsCheckout(int $packageId)
    {
        $user = $this->currentUser();

        require_once APPPATH . 'Libraries/legacy/sms_manager.php';
        $conn = sms_pdo();
        sms_ensure_tables($conn);

        if (! \App\Libraries\PipraPay::isEnabled()) {
            session()->setFlashdata('sms_error', 'Online payment is currently unavailable. Please try again later.');

            return redirect()->to(site_url('user/sms'));
        }

        $pkgStmt = $conn->prepare("SELECT * FROM sms_packages WHERE id = ? AND status = 'active' LIMIT 1");
        $pkgStmt->execute([$packageId]);
        $pkg = $pkgStmt->fetch();
        if (! $pkg) {
            session()->setFlashdata('sms_error', 'The selected SMS package is not available.');

            return redirect()->to(site_url('user/sms'));
        }

        $price = (float) ($pkg['price'] ?? 0);
        if ($price <= 0) {
            session()->setFlashdata('sms_error', 'This package cannot be purchased online right now.');

            return redirect()->to(site_url('user/sms'));
        }

        $client = sms_client_find_or_create($conn, $user);

        $fullName = trim((string) ($user['full_name'] ?? ''));
        if ($fullName === '') {
            $fullName = trim((string) ($user['username'] ?? 'Customer'));
        }
        $email  = trim((string) ($user['email'] ?? ''));
        $mobile = trim((string) ($user['phone'] ?? ''));
        if ($mobile === '') {
            $mobile = trim((string) ($user['billing_phone'] ?? ''));
        }
        if ($mobile === '') {
            $mobile = '01700000000';
        }

        $currency = strtoupper(trim((string) ($pkg['currency'] ?? 'BDT'))) ?: 'BDT';

        try {
            $conn->prepare("INSERT INTO sms_orders (user_id, client_id, package_id, package_name, sms_count, amount, currency, status, created_at, updated_at)
                            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', NOW(), NOW())")
                ->execute([
                    (int) $user['id'],
                    (int) $client['id'],
                    (int) $pkg['id'],
                    (string) $pkg['name'],
                    (int) $pkg['sms_count'],
                    $price,
                    $currency,
                ]);
            $orderId = (int) $conn->lastInsertId();
        } catch (\Throwable $e) {
            log_message('error', 'SMS checkout order create failed: ' . $e->getMessage());
            session()->setFlashdata('sms_error', 'Could not create the SMS order. Please try again.');

            return redirect()->to(site_url('user/sms'));
        }

        $pp    = new \App\Libraries\PipraPay();
        $ppRes = $pp->createPayment([
            'full_name'   => $fullName,
            'email'       => $email,
            'mobile'      => $mobile,
            'amount'      => $price,
            'currency'    => $currency,
            'return_url'  => site_url('pages/payment_return.php?sms_order_id=' . $orderId),
            'webhook_url' => site_url('pages/payment_webhook.php'),
            'metadata'    => [
                'sms_order_id' => $orderId,
                'type'         => 'sms',
            ],
        ]);

        if (! empty($ppRes['ok']) && ! empty($ppRes['data']['pp_url'])) {
            $ppId = (string) ($ppRes['data']['pp_id'] ?? '');
            if ($ppId !== '') {
                $conn->prepare('UPDATE sms_orders SET payment_ref = ?, updated_at = NOW() WHERE id = ?')->execute([$ppId, $orderId]);
            }

            return redirect()->to((string) $ppRes['data']['pp_url']);
        }

        $conn->prepare('DELETE FROM sms_orders WHERE id = ?')->execute([$orderId]);
        $ppError = ! empty($ppRes['error']) ? (string) $ppRes['error'] : 'Please try again.';
        session()->setFlashdata('sms_error', 'Could not start online payment. ' . $ppError);

        return redirect()->to(site_url('user/sms'));
    }
    /**
     * User-facing SMS API documentation with the user's own API key.
     */
    public function smsApiDocs()
    {
        $user = $this->currentUser();

        require_once APPPATH . 'Libraries/legacy/sms_manager.php';
        $conn = sms_pdo();
        sms_ensure_tables($conn);
        sms_expire_clients($conn);

        $smsClient = null;
        $packages  = [];
        try {
            $email = trim((string) ($user['email'] ?? ''));
            if ($email !== '') {
                $stmt = $conn->prepare('SELECT * FROM sms_clients WHERE email = ? ORDER BY id DESC LIMIT 1');
                $stmt->execute([$email]);
                $row = $stmt->fetch();
                if ($row) {
                    $smsClient = $row;
                }
            }
            $packages = $conn->query("SELECT * FROM sms_packages WHERE status = 'active' ORDER BY display_order ASC, id ASC")->fetchAll();
        } catch (\Throwable $e) {
            log_message('error', 'User SMS API docs load failed: ' . $e->getMessage());
        }

        $baseUrl = rtrim(site_url(), '/') . '/api/sms';

        return view('layouts/user', [
            'panelTitle'    => 'SMS API Docs',
            'panelSubtitle' => 'Integrate SMS sending into your website or application',
            'activeMenu'    => 'sms',
            'user'          => $user,
            'content'       => view('user/sms_api_docs', [
                'user'      => $user,
                'smsClient' => $smsClient,
                'packages'  => $packages,
                'baseUrl'   => $baseUrl,
            ]),
        ]);
    }
    public function passwords()
    {
        $user = $this->currentUser();

        require_once APPPATH . 'Libraries/legacy/password_manager.php';
        $conn = pm_pdo();
        pm_ensure_tables($conn);

        $filters = [
            'q'           => trim((string) ($this->request->getGet('q') ?? '')),
            'category_id' => (int) ($this->request->getGet('category') ?? 0),
        ];

        $categories = pm_all_categories($conn);
        $entries    = pm_visible_passwords($user, $filters, $conn);

        return view('layouts/user', [
            'panelTitle'    => 'Password Manager',
            'panelSubtitle' => 'Credentials assigned to your account or role',
            'activeMenu'    => 'passwords',
            'user'          => $user,
            'content'       => view('user/passwords', [
                'user'       => $user,
                'categories' => $categories,
                'entries'    => $entries,
                'filters'    => $filters,
            ]),
        ]);
    }

    public function meetings()
    {
        $user = $this->currentUser();

        require_once APPPATH . 'Libraries/legacy/google_meet.php';
        $conn = gmeet_pdo();
        gmeet_ensure_tables($conn);

        $meetings = gmeet_user_meetings($user, $conn);

        return view('layouts/user', [
            'panelTitle'    => 'Live Meetings',
            'panelSubtitle' => 'Your scheduled Google Meet sessions',
            'activeMenu'    => 'meetings',
            'user'          => $user,
            'content'       => view('user/meetings', [
                'user'     => $user,
                'meetings' => $meetings,
            ]),
        ]);
    }
}