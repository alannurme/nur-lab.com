<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;

class OrderController extends BaseController
{
    private function adminIdentity(): array
    {
        $id   = (int) session('user_id');
        $name = trim((string) (session('full_name') ?: session('username') ?: 'Admin'));

        return [$id, $name !== '' ? $name : 'Admin'];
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

    public function index()
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $db     = db_connect();
        $all    = $db->table('service_orders')->orderBy('created_at', 'DESC')->get()->getResultArray();
        $filter = strtolower(trim((string) ($this->request->getGet('status') ?? 'all')));
        $search = trim((string) ($this->request->getGet('q') ?? ''));

        $stats = [
            'total'      => count($all),
            'pending'    => 0,
            'processing' => 0,
            'completed'  => 0,
            'cancelled'  => 0,
            'revenue'    => 0.0,
        ];

        foreach ($all as $o) {
            $st = order_workspace_status_key((string) ($o['order_status'] ?? 'pending'));
            if ($st === 'confirmed') {
                $stats['processing']++;
            } elseif (isset($stats[$st])) {
                $stats[$st]++;
            }
            $pay = order_workspace_status_key((string) ($o['payment_status'] ?? 'pending'));
            if ($pay === 'paid' || $st === 'completed') {
                $stats['revenue'] += (float) ($o['package_price'] ?? 0);
            }
        }

        $orders = [];
        foreach ($all as $o) {
            $st = order_workspace_status_key((string) ($o['order_status'] ?? 'pending'));
            $bucket = $st === 'confirmed' ? 'processing' : $st;

            if ($filter !== 'all' && $filter !== '' && $bucket !== $filter) {
                continue;
            }

            if ($search !== '') {
                $haystack = strtolower(implode(' ', [
                    '#' . (int) $o['id'],
                    (string) ($o['service_name'] ?? ''),
                    (string) ($o['project_title'] ?? ''),
                    (string) ($o['package_name'] ?? ''),
                    (string) ($o['customer_name'] ?? ''),
                    (string) ($o['customer_email'] ?? ''),
                    (string) ($o['customer_phone'] ?? ''),
                    (string) ($o['transaction_id'] ?? ''),
                    (string) ($o['order_details'] ?? ''),
                ]));
                if (strpos($haystack, strtolower($search)) === false) {
                    continue;
                }
            }

            $orders[] = $o;
        }

        $counts = order_workspace_counts(array_column($orders, 'id'));

        $content = view('admin/orders/index', [
            'orders' => $orders,
            'stats'  => $stats,
            'counts' => $counts,
            'filter' => $filter,
            'search' => $search,
            'message' => (string) session()->getFlashdata('admin_order_msg'),
        ]);

        return view('layouts/admin', [
            'pageTitle'      => 'Service Orders',
            'currentSection' => 'service_orders',
            'content'        => $content,
        ]);
    }

    public function show(string $id)
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $orderId = (int) $id;
        $db      = db_connect();
        $order   = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();

        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        [$adminId, $adminName] = $this->adminIdentity();

        if ($this->request->getMethod() === 'POST') {
            $action = (string) $this->request->getPost('action');
            $result = ['ok' => false, 'error' => 'Unknown action.'];

            if ($action === 'update_status') {
                $result = order_workspace_update_order_status(
                    $orderId,
                    (string) $this->request->getPost('order_status'),
                    'admin',
                    $adminId,
                    $adminName,
                    (string) $this->request->getPost('status_note')
                );
            } elseif ($action === 'update_payment') {
                $result = order_workspace_update_payment(
                    $orderId,
                    (string) $this->request->getPost('payment_status'),
                    $this->request->getPost('transaction_id') !== null ? (string) $this->request->getPost('transaction_id') : null,
                    'admin',
                    $adminId,
                    $adminName
                );
            } elseif ($action === 'add_task') {
                $result = order_workspace_add_task($orderId, ! empty($order['user_id']) ? (int) $order['user_id'] : null, 'admin', $adminId, $adminName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'due_date'    => $this->request->getPost('due_date'),
                    'status'      => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'update_task') {
                $result = order_workspace_update_task((int) $this->request->getPost('task_id'), $orderId, 'admin', $adminId, $adminName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'due_date'    => $this->request->getPost('due_date'),
                    'status'      => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'toggle_task') {
                $result = order_workspace_update_task((int) $this->request->getPost('task_id'), $orderId, 'admin', $adminId, $adminName, [
                    'status' => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'delete_task') {
                $result = order_workspace_delete_task((int) $this->request->getPost('task_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_extra') {
                $result = order_workspace_add_extra($orderId, ! empty($order['user_id']) ? (int) $order['user_id'] : null, 'admin', $adminId, $adminName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'price'       => $this->request->getPost('price'),
                ]);
            } elseif ($action === 'update_extra') {
                $result = order_workspace_update_extra((int) $this->request->getPost('extra_id'), $orderId, 'admin', $adminId, $adminName, [
                    'status'     => $this->request->getPost('status'),
                    'price'      => $this->request->getPost('price'),
                    'admin_note' => $this->request->getPost('admin_note'),
                ]);
            } elseif ($action === 'delete_extra') {
                $result = order_workspace_delete_extra((int) $this->request->getPost('extra_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_comment') {
                $result = order_workspace_add_comment($orderId, 'admin', $adminId, $adminName, (string) $this->request->getPost('message'));
            } elseif ($action === 'add_invoice') {
                $result = order_workspace_add_invoice($orderId, 'admin', $adminId, $adminName, [
                    'title'      => $this->request->getPost('title'),
                    'amount'     => $this->request->getPost('amount'),
                    'status'     => $this->request->getPost('status'),
                    'issue_date' => $this->request->getPost('issue_date'),
                    'due_date'   => $this->request->getPost('due_date'),
                    'notes'      => $this->request->getPost('notes'),
                ]);
            } elseif ($action === 'update_invoice_status') {
                $result = order_workspace_update_invoice_status(
                    (int) $this->request->getPost('invoice_id'),
                    $orderId,
                    (string) $this->request->getPost('status'),
                    'admin',
                    $adminId,
                    $adminName
                );
            } elseif ($action === 'delete_invoice') {
                $result = order_workspace_delete_invoice((int) $this->request->getPost('invoice_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_milestone') {
                $result = order_workspace_add_milestone($orderId, 'admin', $adminId, $adminName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'due_date'    => $this->request->getPost('due_date'),
                    'status'      => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'update_milestone') {
                $result = order_workspace_update_milestone((int) $this->request->getPost('milestone_id'), $orderId, 'admin', $adminId, $adminName, [
                    'title'       => $this->request->getPost('title'),
                    'description' => $this->request->getPost('description'),
                    'due_date'    => $this->request->getPost('due_date'),
                    'status'      => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'toggle_milestone') {
                $result = order_workspace_update_milestone((int) $this->request->getPost('milestone_id'), $orderId, 'admin', $adminId, $adminName, [
                    'status' => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'delete_milestone') {
                $result = order_workspace_delete_milestone((int) $this->request->getPost('milestone_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_note') {
                $result = order_workspace_add_note($orderId, 'admin', $adminId, $adminName, [
                    'title' => $this->request->getPost('title'),
                    'body'  => $this->request->getPost('body'),
                ]);
            } elseif ($action === 'update_note') {
                $result = order_workspace_update_note((int) $this->request->getPost('note_id'), $orderId, 'admin', $adminId, $adminName, [
                    'title' => $this->request->getPost('title'),
                    'body'  => $this->request->getPost('body'),
                ]);
            } elseif ($action === 'delete_note') {
                $result = order_workspace_delete_note((int) $this->request->getPost('note_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_file_url') {
                $result = order_workspace_add_file_url($orderId, (string) $this->request->getPost('file_url'), (string) $this->request->getPost('title'), 'admin', $adminId, $adminName);
            } elseif ($action === 'delete_file') {
                $result = order_workspace_delete_file((int) $this->request->getPost('file_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'delete_feedback') {
                $result = order_workspace_delete_feedback((int) $this->request->getPost('feedback_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_timesheet') {
                $result = order_workspace_add_timesheet($orderId, 'admin', $adminId, $adminName, [
                    'work_date'   => $this->request->getPost('work_date'),
                    'hours'       => $this->request->getPost('hours'),
                    'hourly_rate' => $this->request->getPost('hourly_rate'),
                    'billable'    => $this->request->getPost('billable'),
                    'description' => $this->request->getPost('description'),
                ]);
            } elseif ($action === 'update_timesheet') {
                $result = order_workspace_update_timesheet((int) $this->request->getPost('timesheet_id'), $orderId, 'admin', $adminId, $adminName, [
                    'work_date'   => $this->request->getPost('work_date'),
                    'hours'       => $this->request->getPost('hours'),
                    'hourly_rate' => $this->request->getPost('hourly_rate'),
                    'billable'    => $this->request->getPost('billable'),
                    'description' => $this->request->getPost('description'),
                ]);
            } elseif ($action === 'delete_timesheet') {
                $result = order_workspace_delete_timesheet((int) $this->request->getPost('timesheet_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_payment') {
                $result = order_workspace_add_payment($orderId, 'admin', $adminId, $adminName, [
                    'amount'         => $this->request->getPost('amount'),
                    'method'         => $this->request->getPost('method'),
                    'transaction_id' => $this->request->getPost('transaction_id'),
                    'status'         => $this->request->getPost('status'),
                    'payment_date'   => $this->request->getPost('payment_date'),
                    'notes'          => $this->request->getPost('notes'),
                ]);
            } elseif ($action === 'update_payment_record') {
                $result = order_workspace_update_payment_record((int) $this->request->getPost('payment_id'), $orderId, 'admin', $adminId, $adminName, [
                    'amount'         => $this->request->getPost('amount'),
                    'method'         => $this->request->getPost('method'),
                    'transaction_id' => $this->request->getPost('transaction_id'),
                    'status'         => $this->request->getPost('status'),
                    'payment_date'   => $this->request->getPost('payment_date'),
                    'notes'          => $this->request->getPost('notes'),
                ]);
            } elseif ($action === 'update_payment_status') {
                $result = order_workspace_update_payment_record((int) $this->request->getPost('payment_id'), $orderId, 'admin', $adminId, $adminName, [
                    'status' => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'delete_payment') {
                $result = order_workspace_delete_payment_record((int) $this->request->getPost('payment_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_expense') {
                $result = order_workspace_add_expense($orderId, 'admin', $adminId, $adminName, [
                    'title'        => $this->request->getPost('title'),
                    'category'     => $this->request->getPost('category'),
                    'amount'       => $this->request->getPost('amount'),
                    'expense_date' => $this->request->getPost('expense_date'),
                    'notes'        => $this->request->getPost('notes'),
                ]);
            } elseif ($action === 'update_expense') {
                $result = order_workspace_update_expense((int) $this->request->getPost('expense_id'), $orderId, 'admin', $adminId, $adminName, [
                    'title'        => $this->request->getPost('title'),
                    'category'     => $this->request->getPost('category'),
                    'amount'       => $this->request->getPost('amount'),
                    'expense_date' => $this->request->getPost('expense_date'),
                    'notes'        => $this->request->getPost('notes'),
                ]);
            } elseif ($action === 'delete_expense') {
                $result = order_workspace_delete_expense((int) $this->request->getPost('expense_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'add_contract') {
                $result = order_workspace_add_contract($orderId, 'admin', $adminId, $adminName, [
                    'title'   => $this->request->getPost('title'),
                    'content' => $this->request->getPost('content'),
                    'amount'  => $this->request->getPost('amount'),
                    'status'  => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'update_contract') {
                $result = order_workspace_update_contract((int) $this->request->getPost('contract_id'), $orderId, 'admin', $adminId, $adminName, [
                    'title'   => $this->request->getPost('title'),
                    'content' => $this->request->getPost('content'),
                    'amount'  => $this->request->getPost('amount'),
                    'status'  => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'update_contract_status') {
                $result = order_workspace_update_contract((int) $this->request->getPost('contract_id'), $orderId, 'admin', $adminId, $adminName, [
                    'status' => $this->request->getPost('status'),
                ]);
            } elseif ($action === 'delete_contract') {
                $result = order_workspace_delete_contract((int) $this->request->getPost('contract_id'), $orderId, 'admin', $adminId, $adminName);
            } elseif ($action === 'delete_order') {
                order_workspace_delete_order_children($orderId);
                $db->table('service_orders')->where('id', $orderId)->delete();
                session()->setFlashdata('admin_order_msg', 'Order #' . $orderId . ' has been deleted.');
                return redirect()->to(site_url('admin/orders'));
            }

            if (! empty($result['ok'])) {
                session()->setFlashdata('admin_order_msg', 'Order updated successfully.');
            } else {
                session()->setFlashdata('admin_order_error', (string) ($result['error'] ?? 'Something went wrong.'));
            }

            return redirect()->to(site_url('admin/orders/' . $orderId) . $this->returnTabFragment());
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

        $customer = null;
        if (! empty($order['user_id'])) {
            $customer = $db->table('users')->where('id', (int) $order['user_id'])->get()->getRowArray();
        }

        $content = view('admin/orders/show', [
            'activeTab'  => $this->currentTab(),
            'order'      => $order,
            'service'    => $service,
            'customer'   => $customer,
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
            'message'           => (string) session()->getFlashdata('admin_order_msg'),
            'error'      => (string) session()->getFlashdata('admin_order_error'),
        ]);

        return view('layouts/admin', [
            'pageTitle'      => 'Order #' . $orderId . ' - Service Orders',
            'currentSection' => 'service_orders',
            'content'        => $content,
        ]);
    }

    public function delete(string $id)
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $orderId = (int) $id;
        $db      = db_connect();
        $order   = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();

        if ($order) {
            order_workspace_delete_order_children($orderId);
            $db->table('service_orders')->where('id', $orderId)->delete();
            session()->setFlashdata('admin_order_msg', 'Order #' . $orderId . ' has been deleted.');
        }

        return redirect()->to(site_url('admin/orders'));
    }

    public function downloadFile(string $orderId, string $fileId)
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $orderId = (int) $orderId;
        $db      = db_connect();
        $order   = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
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

    public function invoice(string $orderId, string $invoiceId)
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $orderId = (int) $orderId;
        $db      = db_connect();
        $order   = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();

        if (! $order) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        order_workspace_ensure_order_invoice($order);
        $invoice = order_workspace_invoice($orderId, (int) $invoiceId);
        if (! $invoice) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $invoiceUrl  = site_url('admin/orders/' . $orderId . '/invoices/' . (int) $invoice['id']);
        $isDownload  = $this->request->getGet('download') === '1';
        $siteName    = function_exists('setting') ? (string) setting('site_name', 'NUR LAB') : 'NUR LAB';
        $siteLogo    = function_exists('setting') ? (string) setting('site_logo', '') : '';
        $siteEmail   = function_exists('setting') ? (string) setting('site_email', '') : '';
        $sitePhone   = function_exists('setting') ? (string) setting('site_phone', '') : '';
        $siteAddress = function_exists('setting') ? (string) setting('site_address', '') : '';

        $html = view('shared/invoice', [
            'order'       => $order,
            'invoice'     => $invoice,
            'backUrl'     => site_url('admin/orders/' . $orderId) . '#invoices',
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
}
