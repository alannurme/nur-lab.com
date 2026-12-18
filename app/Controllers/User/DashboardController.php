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

    private function userOrders(array $user): array
    {
        $db = db_connect();

        return $db->table('service_orders')
            ->groupStart()
                ->where('user_id', (int) $user['id'])
                ->orWhere('customer_email', (string) ($user['email'] ?? ''))
            ->groupEnd()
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

        return view('layouts/user', [
            'panelTitle'    => 'Dashboard',
            'panelSubtitle' => 'Welcome back, ' . $displayName,
            'activeMenu'    => 'dashboard',
            'user'          => $user,
            'content'       => view('user/dashboard', [
                'user'     => $user,
                'orders'   => $orders,
                'stats'    => $stats,
                'services' => $services,
                'tools'    => $tools,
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

        $order = $db->table('service_orders')
            ->where('id', $orderId)
            ->groupStart()
                ->where('user_id', (int) $user['id'])
                ->orWhere('customer_email', (string) ($user['email'] ?? ''))
            ->groupEnd()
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
                'expenses'   => $expenses,
                'contracts'  => $contracts,
                'progress'   => $progress,
                'message'    => (string) session()->getFlashdata('order_msg'),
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

        $order = $db->table('service_orders')
            ->where('id', $orderId)
            ->groupStart()
                ->where('user_id', (int) $user['id'])
                ->orWhere('customer_email', (string) ($user['email'] ?? ''))
            ->groupEnd()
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

        $order = $db->table('service_orders')
            ->where('id', $orderId)
            ->groupStart()
                ->where('user_id', (int) $user['id'])
                ->orWhere('customer_email', (string) ($user['email'] ?? ''))
            ->groupEnd()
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

            if ($error === '' && ($currentPassword !== '' || $newPassword !== '' || $confirmPassword !== '')) {
                if (! password_verify($currentPassword, (string) $user['password'])) {
                    $error = 'Current password is incorrect.';
                } elseif (strlen($newPassword) < 6) {
                    $error = 'New password must be at least 6 characters.';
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

                $db->table('users')->where('id', (int) $user['id'])->update($update);

                session()->set([
                    'username'  => $fields['username'],
                    'full_name' => $fields['full_name'],
                    'email'     => $fields['email'],
                ]);

                $user    = array_merge($user, $update);
                $message = 'Profile updated successfully.';
            } else {
                $user = array_merge($user, $fields);
            }
        }

        return view('layouts/user', [
            'panelTitle'    => 'Profile Settings',
            'panelSubtitle' => 'Manage your profile, billing address and account security',
            'activeMenu'    => 'profile',
            'user'          => $user,
            'content'       => view('shared/profile_settings', [
                'profile'    => $user,
                'formAction' => site_url('user/profile'),
                'isAdmin'    => false,
                'message'    => $message,
                'error'      => $error,
                'activeTab'  => $activeTab,
                'heading'    => 'Profile Settings',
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

                if ($customerName === '' || $customerEmail === '' || $customerPhone === '') {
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
                        'package_name'     => $this->request->getPost('package_name'),
                        'package_price'    => $this->request->getPost('package_price'),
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

                            order_workspace_log((int) $newOrderId, 'user', (int) $user['id'], $profile['name'] ?: (string) ($user['username'] ?? 'Customer'), 'order_placed', 'Order placed for ' . $service['title'] . ' (' . (string) $this->request->getPost('package_name') . ')');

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
}