<?php

namespace App\Controllers;

use App\Libraries\PipraPay;

class PaymentController extends BaseController
{
    /**
     * PipraPay return URL: verify payment and update order status.
     */
    public function paymentReturn()
    {
        $viewerId   = (int) (session('user_id') ?? 0);
        $viewerRole = (string) (session('role') ?? '');

        // Admin ৳10 test payment return (admin only)
        if ((string) ($this->request->getGet('test') ?? '') === '1') {
            if ($viewerRole !== 'admin') {
                return $this->renderResult(false, 'Not Allowed', 'This test payment page is only available to administrators.', null);
            }
            $ppId = trim((string) ($this->request->getGet('transaction_ref') ?? $this->request->getGet('pp_id') ?? ''));
            if ($ppId === '' || ! PipraPay::isEnabled()) {
                return $this->renderResult(false, 'Test Payment Pending', 'No payment reference found. Please try again from the Payment Gateway page.', null);
            }

            $pp     = new PipraPay();
            $res    = $pp->verifyPayment($ppId);
            $data   = $res['ok'] ? ($res['data'] ?? []) : [];
            $status = strtolower((string) ($data['status'] ?? ''));
            $paid   = $status === 'completed';

            $testOrder = [
                'id'             => 'TEST',
                'service_name'   => 'PipraPay Test Payment',
                'package_name'   => 'Test',
                'package_price'  => $data['amount'] ?? 10,
                'payment_status' => $paid ? 'paid' : ($status !== '' ? $status : 'pending'),
            ];

            if ($paid) {
                return $this->renderResult(true, 'Test Payment Successful', 'Your ৳10 test payment was completed successfully. PipraPay gateway is working.', $testOrder);
            }

            return $this->renderResult(false, 'Test Payment ' . ucfirst($status !== '' ? $status : 'Pending'), 'Test payment status: ' . ($status !== '' ? $status : 'pending') . '. Complete the payment on PipraPay to confirm the gateway.', $testOrder);
        }

        $smsOrderId = (int) ($this->request->getGet('sms_order_id') ?? 0);
        if ($smsOrderId > 0) {
            return $this->handleSmsOrderReturn($smsOrderId);
        }

        $mosqueOrderId = (int) ($this->request->getGet('mosque_order_id') ?? 0);
        if ($mosqueOrderId > 0) {
            return $this->handleMosqueOrderReturn($mosqueOrderId);
        }

        $resourceOrderId = (int) ($this->request->getGet('resource_order_id') ?? 0);
        if ($resourceOrderId > 0) {
            return $this->handleResourceOrderReturn($resourceOrderId);
        }

        $orderId = (int) ($this->request->getGet('order_id') ?? 0);
        $db      = db_connect();
        $order   = $orderId > 0 ? $db->table('service_orders')->where('id', $orderId)->get()->getRowArray() : null;

        if (! $order) {
            return $this->renderResult(false, 'Order Not Found', 'We could not find this order.', null);
        }

        // Only the order owner (or an admin) may view/confirm the payment result.
        $ownsOrder = $viewerRole === 'admin'
            || ($viewerId > 0 && (int) ($order['user_id'] ?? 0) === $viewerId);
        if (! $ownsOrder) {
            return $this->renderResult(false, 'Order Not Found', 'We could not find this order.', null);
        }

        $paymentId = (int) ($this->request->getGet('payment_id') ?? 0);
        if ($paymentId > 0) {
            return $this->handleDuePaymentReturn($order, $paymentId);
        }

        if (($order['payment_status'] ?? '') === 'paid') {
            return $this->renderResult(true, 'Payment Successful', 'Your payment has already been confirmed. Thank you!', $order);
        }

        $ppId = trim((string) ($order['transaction_id'] ?? ''));
        if ($ppId === '' || ! PipraPay::isEnabled()) {
            return $this->renderResult(false, 'Payment Pending', 'We could not verify this payment. Please contact support if you were charged.', $order);
        }

        $pp   = new PipraPay();
        $res  = $pp->verifyPayment($ppId);
        $data = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($data['status'] ?? ''));

        if ($status === 'completed') {
            $this->markOrderPaid($order, $data);
            $order['payment_status'] = 'paid';
            $order['order_status']   = 'confirmed';

            return $this->renderResult(true, 'Payment Successful', 'Thank you! Your payment has been received and your order is confirmed.', $order);
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed'], true)) {
            $db->table('service_orders')->where('id', (int) $order['id'])->update([
                'payment_status' => 'failed',
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);

            return $this->renderResult(false, 'Payment Failed', 'Your payment was not completed. You can try again from your account.', $order);
        }

        return $this->renderResult(false, 'Payment Pending', 'Your payment is still being processed. You will be notified once it is confirmed.', $order);
    }

    /**
     * PipraPay webhook/IPN endpoint.
     */
    public function webhook()
    {
        $raw  = file_get_contents('php://input');
        $data = json_decode((string) $raw, true);
        if (! is_array($data)) {
            $data = $this->request->getPost() ?? [];
        }

        $ppId      = trim((string) ($data['pp_id'] ?? $data['ref'] ?? ''));
        $orderId   = (int) ($data['metadata']['order_id'] ?? $data['order_id'] ?? 0);
        $paymentId = (int) ($data['metadata']['payment_id'] ?? $data['payment_id'] ?? 0);
        $type      = strtolower((string) ($data['metadata']['type'] ?? $data['type'] ?? ''));

        $db = db_connect();

        // SMS package order payment (PipraPay).
        $smsOrderId = (int) ($data['metadata']['sms_order_id'] ?? $data['sms_order_id'] ?? 0);
        if ($smsOrderId > 0 || $type === 'sms') {
            $smsOrder = null;
            if ($smsOrderId > 0) {
                $smsOrder = $db->table('sms_orders')->where('id', $smsOrderId)->get()->getRowArray();
            }
            if (! $smsOrder && $ppId !== '') {
                $smsOrder = $db->table('sms_orders')->where('payment_ref', $ppId)->get()->getRowArray();
            }
            if (! $smsOrder) {
                return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'SMS order not found']);
            }

            return $this->completeSmsOrderWebhook($smsOrder, $ppId);
        }

        // Mosque Management APK subscription payment (PipraPay).
        $mosqueOrderId = (int) ($data['metadata']['mosque_order_id'] ?? $data['mosque_order_id'] ?? 0);
        if ($mosqueOrderId > 0 || $type === 'mosque') {
            require_once APPPATH . 'Libraries/legacy/mosque_manager.php';
            $conn = mosque_pdo();
            mosque_ensure_tables($conn);
            $mosqueOrder = null;
            if ($mosqueOrderId > 0) {
                $stmt = $conn->prepare('SELECT * FROM mosque_orders WHERE id = ? LIMIT 1');
                $stmt->execute([$mosqueOrderId]);
                $mosqueOrder = $stmt->fetch() ?: null;
            }
            if (! $mosqueOrder && $ppId !== '') {
                $stmt = $conn->prepare('SELECT * FROM mosque_orders WHERE payment_ref = ? LIMIT 1');
                $stmt->execute([$ppId]);
                $mosqueOrder = $stmt->fetch() ?: null;
            }
            if (! $mosqueOrder) {
                return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Mosque order not found']);
            }

            return $this->completeMosqueOrderWebhook($mosqueOrder, $ppId);
        }

        // Resource order payment (PipraPay).
        $resourceOrderId = (int) ($data['metadata']['resource_order_id'] ?? $data['resource_order_id'] ?? 0);
        if ($resourceOrderId > 0 || $type === 'resource') {
            $resourceOrder = null;
            if ($resourceOrderId > 0) {
                $resourceOrder = $db->table('resource_orders')->where('id', $resourceOrderId)->get()->getRowArray();
            }
            if (! $resourceOrder && $ppId !== '') {
                $resourceOrder = $db->table('resource_orders')->where('transaction_id', $ppId)->get()->getRowArray();
            }
            if (! $resourceOrder) {
                return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Resource order not found']);
            }

            return $this->completeResourceOrderWebhook($resourceOrder, $ppId);
        }

        // Order workspace due-bill payment (PipraPay).
        helper('order_workspace');
        $duePayment = null;
        if ($paymentId > 0) {
            $duePayment = $db->table('order_payments')->where('id', $paymentId)->get()->getRowArray();
            if ($duePayment && $orderId > 0 && (int) $duePayment['order_id'] !== $orderId) {
                $duePayment = null;
            }
        } elseif ($ppId !== '' && $type === 'due') {
            $duePayment = $db->table('order_payments')->where('transaction_id', $ppId)->get()->getRowArray();
        } elseif ($ppId !== '') {
            $cand = $db->table('order_payments')->where('transaction_id', $ppId)->get()->getRowArray();
            if ($cand
                && strtolower((string) ($cand['method'] ?? '')) === 'piprapay'
                && order_workspace_status_key((string) ($cand['status'] ?? '')) === 'pending') {
                $duePayment = $cand;
            }
        }

        if ($duePayment) {
            order_workspace_ensure_schema();

            $dueOrder = $db->table('service_orders')->where('id', (int) $duePayment['order_id'])->get()->getRowArray();
            if (! $dueOrder) {
                return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Order not found']);
            }
            if (order_workspace_status_key((string) ($duePayment['status'] ?? 'pending')) === 'completed') {
                return $this->response->setJSON(['status' => 'success', 'message' => 'Already paid']);
            }

            $verifyId = trim((string) ($duePayment['transaction_id'] ?? '')) ?: $ppId;
            if ($verifyId === '' || ! PipraPay::isEnabled()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Payment gateway not configured']);
            }

            $pp    = new PipraPay();
            $res   = $pp->verifyPayment($verifyId);
            $vData = $res['ok'] ? ($res['data'] ?? []) : [];

            if (strtolower((string) ($vData['status'] ?? '')) === 'completed') {
                $trx = trim((string) ($vData['transaction_id'] ?? ''));
                order_workspace_complete_due_payment((int) $dueOrder['id'], (int) $duePayment['id'], $trx !== '' ? $trx : null, (string) ($dueOrder['customer_name'] ?? 'Customer'));

                return $this->response->setJSON(['status' => 'success', 'message' => 'Payment confirmed']);
            }

            return $this->response->setJSON(['status' => 'pending', 'message' => 'Payment not completed yet']);
        }

        $order = null;

        if ($ppId !== '') {
            $order = $db->table('service_orders')->where('transaction_id', $ppId)->get()->getRowArray();
        }
        if (! $order && $orderId > 0) {
            $order = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
        }

        if (! $order) {
            if ($ppId !== '') {
                $resourceOrder = $db->table('resource_orders')->where('transaction_id', $ppId)->get()->getRowArray();
                if ($resourceOrder) {
                    return $this->completeResourceOrderWebhook($resourceOrder, $ppId);
                }
            }
            if ($ppId !== '' && PipraPay::isEnabled()) {
                $pp    = new PipraPay();
                $res   = $pp->verifyPayment($ppId);
                $vData = $res['ok'] ? ($res['data'] ?? []) : [];
                if (! empty($vData['metadata']['test'])) {
                    if (strtolower((string) ($vData['status'] ?? '')) === 'completed') {
                        return $this->response->setJSON(['status' => 'success', 'message' => 'Test payment confirmed']);
                    }
                    return $this->response->setJSON(['status' => 'pending', 'message' => 'Test payment not completed yet']);
                }
            }
            return $this->response->setStatusCode(404)->setJSON(['status' => 'error', 'message' => 'Order not found']);
        }

        if (($order['payment_status'] ?? '') === 'paid') {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Already paid']);
        }

        $ppId = trim((string) ($order['transaction_id'] ?? ''));
        if ($ppId === '' || ! PipraPay::isEnabled()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Payment gateway not configured']);
        }

        $pp     = new PipraPay();
        $res    = $pp->verifyPayment($ppId);
        $vData  = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($vData['status'] ?? ''));

        if ($status === 'completed') {
            $this->markOrderPaid($order, $vData);

            return $this->response->setJSON(['status' => 'success', 'message' => 'Payment confirmed']);
        }

        return $this->response->setJSON(['status' => 'pending', 'message' => 'Payment not completed yet']);
    }

    /**
     * Verify and complete an order workspace due-bill payment (PipraPay).
     */
    private function handleDuePaymentReturn(array $order, int $paymentId): string
    {
        helper('order_workspace');
        order_workspace_ensure_schema();

        $db      = db_connect();
        $orderId = (int) $order['id'];
        $payment = $db->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->get()->getRowArray();

        if (! $payment) {
            return $this->renderResult(false, 'Payment Not Found', 'We could not find this bill payment record.', $order);
        }

        $resultOrder                  = $order;
        $resultOrder['package_name']  = 'Due Bill Payment';
        $resultOrder['package_price'] = (float) ($payment['amount'] ?? 0);

        if (order_workspace_status_key((string) ($payment['status'] ?? 'pending')) === 'completed') {
            $resultOrder['payment_status'] = 'paid';

            return $this->renderResult(true, 'Payment Successful', 'Your due bill has already been paid. Thank you!', $resultOrder);
        }

        $ppId = trim((string) ($payment['transaction_id'] ?? ''));
        if ($ppId === '' || ! PipraPay::isEnabled()) {
            $resultOrder['payment_status'] = 'pending';

            return $this->renderResult(false, 'Payment Pending', 'We could not verify this payment. Please contact support if you were charged.', $resultOrder);
        }

        $pp     = new PipraPay();
        $res    = $pp->verifyPayment($ppId);
        $data   = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($data['status'] ?? ''));

        if ($status === 'completed') {
            $trx = trim((string) ($data['transaction_id'] ?? ''));
            order_workspace_complete_due_payment($orderId, $paymentId, $trx !== '' ? $trx : null, (string) ($order['customer_name'] ?? 'Customer'));
            $resultOrder['payment_status'] = 'paid';

            return $this->renderResult(true, 'Payment Successful', 'Thank you! Your due bill payment has been received.', $resultOrder);
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed'], true)) {
            $db->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->update([
                'status'     => 'failed',
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            order_workspace_log($orderId, 'system', null, 'PipraPay', 'payment_updated', 'Online due bill payment failed or was cancelled.');
            $resultOrder['payment_status'] = 'failed';

            return $this->renderResult(false, 'Payment Failed', 'Your payment was not completed. You can try again from the Payments tab of your order.', $resultOrder);
        }

        $resultOrder['payment_status'] = 'pending';

        return $this->renderResult(false, 'Payment Pending', 'Your payment is still being processed. You will be notified once it is confirmed.', $resultOrder);
    }

    /**
     * Verify and complete a resource order payment triggered by a webhook.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function completeResourceOrderWebhook(array $resourceOrder, string $ppId)
    {
        helper('resource');
        resource_ensure_schema();

        if (($resourceOrder['payment_status'] ?? '') === 'paid') {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Already paid']);
        }

        $verifyId = trim((string) ($resourceOrder['transaction_id'] ?? '')) ?: $ppId;
        if ($verifyId === '' || ! PipraPay::isEnabled()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Payment gateway not configured']);
        }

        $pp     = new PipraPay();
        $res    = $pp->verifyPayment($verifyId);
        $vData  = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($vData['status'] ?? ''));

        if ($status === 'completed') {
            $this->markResourceOrderPaid($resourceOrder, $vData);

            return $this->response->setJSON(['status' => 'success', 'message' => 'Resource payment confirmed']);
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed'], true)) {
            db_connect()->table('resource_orders')->where('id', (int) $resourceOrder['id'])->update([
                'payment_status' => 'failed',
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
        }

        return $this->response->setJSON(['status' => 'pending', 'message' => 'Payment not completed yet']);
    }

    /**
     * Verify and complete a resource order payment on return from PipraPay.
     */
    private function handleResourceOrderReturn(int $resourceOrderId): string
    {
        helper('resource');
        resource_ensure_schema();

        $db    = db_connect();
        $order = $db->table('resource_orders')->where('id', $resourceOrderId)->get()->getRowArray();
        if (! $order) {
            return $this->renderResult(false, 'Order Not Found', 'We could not find this resource order.', null);
        }

        $viewerId   = (int) (session('user_id') ?? 0);
        $viewerRole = (string) (session('role') ?? '');
        $ownsOrder  = $viewerRole === 'admin'
            || ($viewerId > 0 && (int) ($order['user_id'] ?? 0) === $viewerId);
        if (! $ownsOrder) {
            return $this->renderResult(false, 'Order Not Found', 'We could not find this resource order.', null);
        }

        $licenseEnabled = (int) ($order['license_enabled'] ?? 0) === 1;
        $resource       = resource_find((int) ($order['resource_id'] ?? 0));
        $downloadUrl    = resource_download_url((string) ($resource['resource_url'] ?? ''));
        $resultOrder    = [
            'id'             => (int) $order['id'],
            'service_name'   => (string) ($order['resource_name'] ?? 'Resource'),
            'package_name'   => $licenseEnabled ? 'Resource + License' : 'Resource',
            'package_price'  => (float) ($order['price'] ?? 0),
            'payment_status' => (string) ($order['payment_status'] ?? 'pending'),
            'is_resource'    => true,
            'download_url'   => $downloadUrl,
        ];

        $attachLicense = static function (array $resultOrder, ?array $license): array {
            if ($license && ! empty($license['license_key'])) {
                $resultOrder['license_key'] = (string) $license['license_key'];
            }

            return $resultOrder;
        };

        if (($order['payment_status'] ?? '') === 'paid') {
            $resultOrder = $attachLicense($resultOrder, resource_order_license((int) $order['id']));
            $message     = 'Your payment has already been confirmed. Thank you!';
            if (! empty($resultOrder['license_key'])) {
                $message .= ' Your license key: ' . $resultOrder['license_key'];
            }

            return $this->renderResult(true, 'Payment Successful', $message, $resultOrder);
        }

        $ppId = trim((string) ($order['transaction_id'] ?? ''));
        if ($ppId === '' || ! PipraPay::isEnabled()) {
            return $this->renderResult(false, 'Payment Pending', 'We could not verify this payment. Please contact support if you were charged.', $resultOrder);
        }

        $pp     = new PipraPay();
        $res    = $pp->verifyPayment($ppId);
        $data   = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($data['status'] ?? ''));

        if ($status === 'completed') {
            $license = $this->markResourceOrderPaid($order, $data);
            $resultOrder['payment_status'] = 'paid';
            $resultOrder = $attachLicense($resultOrder, $license);
            $message = 'Thank you! Your payment has been received.';
            if (! empty($resultOrder['license_key'])) {
                $message .= ' Your license key: ' . $resultOrder['license_key'];
            }

            return $this->renderResult(true, 'Payment Successful', $message, $resultOrder);
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed'], true)) {
            $db->table('resource_orders')->where('id', (int) $order['id'])->update([
                'payment_status' => 'failed',
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            $resultOrder['payment_status'] = 'failed';

            return $this->renderResult(false, 'Payment Failed', 'Your payment was not completed. You can try again from the resource page.', $resultOrder);
        }

        return $this->renderResult(false, 'Payment Pending', 'Your payment is still being processed. You will be notified once it is confirmed.', $resultOrder);
    }

    /**
     * Mark a resource order paid and auto-generate its license (when enabled).
     */
    private function markResourceOrderPaid(array $order, array $paymentData): ?array
    {
        helper('resource');
        resource_ensure_schema();

        $db    = db_connect();
        $trxId = trim((string) ($paymentData['transaction_id'] ?? ''));
        if ($trxId === '' || $trxId === '--') {
            $trxId = (string) ($order['transaction_id'] ?? '');
        }

        $db->table('resource_orders')->where('id', (int) $order['id'])->update([
            'payment_status' => 'paid',
            'order_status'   => 'completed',
            'transaction_id' => $trxId,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        $order['payment_status'] = 'paid';
        $order['order_status']   = 'completed';
        $order['transaction_id'] = $trxId;

        if ((int) ($order['license_enabled'] ?? 0) === 1) {
            $resource = resource_find((int) ($order['resource_id'] ?? 0));
            if ($resource) {
                return resource_generate_license_for_order($order, $resource);
            }
        }

        return null;
    }

    private function markOrderPaid(array $order, array $paymentData): void
    {
        $db = db_connect();
        $trxId = trim((string) ($paymentData['transaction_id'] ?? ''));
        if ($trxId === '' || $trxId === '--') {
            $trxId = (string) ($order['transaction_id'] ?? '');
        }

        $db->table('service_orders')->where('id', (int) $order['id'])->update([
            'payment_status' => 'paid',
            'order_status'   => 'confirmed',
            'transaction_id' => $trxId,
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Verify and complete an SMS package order on return from PipraPay.
     */
    private function handleSmsOrderReturn(int $smsOrderId): string
    {
        require_once APPPATH . 'Libraries/legacy/sms_manager.php';
        $conn = sms_pdo();
        sms_ensure_tables($conn);

        $stmt = $conn->prepare('SELECT * FROM sms_orders WHERE id = ? LIMIT 1');
        $stmt->execute([$smsOrderId]);
        $order = $stmt->fetch() ?: null;
        if (! $order) {
            return $this->renderResult(false, 'Order Not Found', 'We could not find this SMS order.', null);
        }

        $viewerId   = (int) (session('user_id') ?? 0);
        $viewerRole = (string) (session('role') ?? '');
        $ownsOrder  = $viewerRole === 'admin'
            || ($viewerId > 0 && (int) ($order['user_id'] ?? 0) === $viewerId);
        if (! $ownsOrder) {
            return $this->renderResult(false, 'Order Not Found', 'We could not find this SMS order.', null);
        }

        $resultOrder = [
            'id'             => (int) $order['id'],
            'service_name'   => 'SMS Package',
            'package_name'   => (string) ($order['package_name'] ?? 'SMS Package'),
            'package_price'  => (float) ($order['amount'] ?? 0),
            'payment_status' => (string) ($order['status'] ?? 'pending'),
            'is_sms'         => true,
        ];

        if (($order['status'] ?? '') === 'paid') {
            $resultOrder['payment_status'] = 'paid';

            return $this->renderResult(true, 'Payment Successful', 'Your payment has already been confirmed. Your SMS credits have been added to your account.', $resultOrder);
        }

        $ppId = trim((string) ($order['payment_ref'] ?? ''));
        if ($ppId === '' || ! PipraPay::isEnabled()) {
            return $this->renderResult(false, 'Payment Pending', 'We could not verify this payment. Please contact support if you were charged.', $resultOrder);
        }

        $pp     = new PipraPay();
        $res    = $pp->verifyPayment($ppId);
        $data   = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($data['status'] ?? ''));

        if ($status === 'completed') {
            $trx = trim((string) ($data['transaction_id'] ?? ''));
            sms_complete_order($conn, (int) $order['id'], $trx !== '' ? $trx : $ppId);
            $resultOrder['payment_status'] = 'paid';

            return $this->renderResult(true, 'Payment Successful', 'Thank you! Your payment has been received and ' . number_format((int) ($order['sms_count'] ?? 0)) . ' SMS credits have been added to your balance.', $resultOrder);
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed'], true)) {
            $conn->prepare("UPDATE sms_orders SET status = 'failed' WHERE id = ? AND status = 'pending'")->execute([(int) $order['id']]);
            $resultOrder['payment_status'] = 'failed';

            return $this->renderResult(false, 'Payment Failed', 'Your payment was not completed. You can try again from the SMS Subscription page.', $resultOrder);
        }

        return $this->renderResult(false, 'Payment Pending', 'Your payment is still being processed. You will be notified once it is confirmed.', $resultOrder);
    }

    /**
     * Verify and complete an SMS package order payment triggered by a webhook.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function completeSmsOrderWebhook(array $smsOrder, string $ppId)
    {
        require_once APPPATH . 'Libraries/legacy/sms_manager.php';
        $conn = sms_pdo();
        sms_ensure_tables($conn);

        if (($smsOrder['status'] ?? '') === 'paid') {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Already paid']);
        }

        $verifyId = trim((string) ($smsOrder['payment_ref'] ?? '')) ?: $ppId;
        if ($verifyId === '' || ! PipraPay::isEnabled()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Payment gateway not configured']);
        }

        $pp     = new PipraPay();
        $res    = $pp->verifyPayment($verifyId);
        $vData  = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($vData['status'] ?? ''));

        if ($status === 'completed') {
            $trx = trim((string) ($vData['transaction_id'] ?? ''));
            sms_complete_order($conn, (int) $smsOrder['id'], $trx !== '' ? $trx : $verifyId);

            return $this->response->setJSON(['status' => 'success', 'message' => 'SMS payment confirmed']);
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed'], true)) {
            $conn->prepare("UPDATE sms_orders SET status = 'failed' WHERE id = ? AND status = 'pending'")->execute([(int) $smsOrder['id']]);
        }

        return $this->response->setJSON(['status' => 'pending', 'message' => 'Payment not completed yet']);
    }

    /**
     * Verify and complete a Mosque Management APK subscription order on return from PipraPay.
     */
    private function handleMosqueOrderReturn(int $mosqueOrderId): string
    {
        require_once APPPATH . 'Libraries/legacy/mosque_manager.php';
        $conn = mosque_pdo();
        mosque_ensure_tables($conn);

        $stmt = $conn->prepare('SELECT * FROM mosque_orders WHERE id = ? LIMIT 1');
        $stmt->execute([$mosqueOrderId]);
        $order = $stmt->fetch() ?: null;
        if (! $order) {
            return $this->renderResult(false, 'Order Not Found', 'We could not find this Mosque Management subscription order.', null);
        }

        $resultOrder = [
            'id'             => (int) $order['id'],
            'service_name'   => 'Mosque Management Subscription',
            'package_name'   => (string) ($order['package_name'] ?? 'Subscription'),
            'package_price'  => (float) ($order['amount'] ?? 0),
            'payment_status' => (string) ($order['status'] ?? 'pending'),
        ];

        if (($order['status'] ?? '') === 'paid') {
            $resultOrder['payment_status'] = 'paid';

            return $this->renderResult(true, 'Payment Successful', 'Your Mosque Management subscription is already active. You may return to the app.', $resultOrder);
        }

        $ppId = trim((string) ($order['payment_ref'] ?? ''));
        if ($ppId === '' || ! PipraPay::isEnabled()) {
            return $this->renderResult(false, 'Payment Pending', 'We could not verify this payment. Please return to the app or contact support if you were charged.', $resultOrder);
        }

        $pp     = new PipraPay();
        $res    = $pp->verifyPayment($ppId);
        $data   = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($data['status'] ?? ''));

        if ($status === 'completed') {
            $trx = trim((string) ($data['transaction_id'] ?? ''));
            mosque_complete_order($conn, (int) $order['id'], $trx !== '' ? $trx : $ppId);
            $resultOrder['payment_status'] = 'paid';

            return $this->renderResult(true, 'Payment Successful', 'Thank you! Your Mosque Management subscription has been activated. You can now return to the app.', $resultOrder);
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed'], true)) {
            $conn->prepare("UPDATE mosque_orders SET status = 'failed' WHERE id = ? AND status = 'pending'")->execute([(int) $order['id']]);
            $resultOrder['payment_status'] = 'failed';

            return $this->renderResult(false, 'Payment Failed', 'Your payment was not completed. Please try again from the Mosque Management app.', $resultOrder);
        }

        return $this->renderResult(false, 'Payment Pending', 'Your payment is still being processed. Your subscription will activate once confirmed.', $resultOrder);
    }

    /**
     * Verify and complete a Mosque Management APK subscription payment triggered by a webhook.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    private function completeMosqueOrderWebhook(array $mosqueOrder, string $ppId)
    {
        require_once APPPATH . 'Libraries/legacy/mosque_manager.php';
        $conn = mosque_pdo();
        mosque_ensure_tables($conn);

        if (($mosqueOrder['status'] ?? '') === 'paid') {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Already paid']);
        }

        $verifyId = trim((string) ($mosqueOrder['payment_ref'] ?? '')) ?: $ppId;
        if ($verifyId === '' || ! PipraPay::isEnabled()) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Payment gateway not configured']);
        }

        $pp     = new PipraPay();
        $res    = $pp->verifyPayment($verifyId);
        $vData  = $res['ok'] ? ($res['data'] ?? []) : [];
        $status = strtolower((string) ($vData['status'] ?? ''));

        if ($status === 'completed') {
            $trx = trim((string) ($vData['transaction_id'] ?? ''));
            mosque_complete_order($conn, (int) $mosqueOrder['id'], $trx !== '' ? $trx : $verifyId);

            return $this->response->setJSON(['status' => 'success', 'message' => 'Mosque subscription payment confirmed']);
        }

        if (in_array($status, ['canceled', 'cancelled', 'failed'], true)) {
            $conn->prepare("UPDATE mosque_orders SET status = 'failed' WHERE id = ? AND status = 'pending'")->execute([(int) $mosqueOrder['id']]);
        }

        return $this->response->setJSON(['status' => 'pending', 'message' => 'Payment not completed yet']);
    }

    private function renderResult(bool $success, string $title, string $message, ?array $order): string
    {
        return view('layouts/main', [
            'page'      => 'payment_result',
            'pageTitle' => $title,
            'pageCss'   => '',
            'content'   => view('pages/payment_result', [
                'success' => $success,
                'title'   => $title,
                'message' => $message,
                'order'   => $order,
            ]),
        ]);
    }
}