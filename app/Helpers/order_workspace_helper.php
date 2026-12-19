<?php

/**
 * Shared order workspace helpers used by both the user panel (My Orders)
 * and the admin panel (Service Orders). Keeps tasks, extras, activity
 * timeline and order details synchronized between both sides.
 */

if (! function_exists('order_workspace_ensure_schema')) {
    function order_workspace_ensure_schema(): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        if (function_exists('site_schema_checked') && site_schema_checked('order_workspace_v1')) {
            return;
        }

        $db = db_connect();

        try {
            $db->query("CREATE TABLE IF NOT EXISTS order_tasks (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                user_id INT(11) DEFAULT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT DEFAULT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'pending',
                created_by VARCHAR(20) NOT NULL DEFAULT 'user',
                due_date DATE DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_tasks_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_extras (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                user_id INT(11) DEFAULT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT DEFAULT NULL,
                price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(30) NOT NULL DEFAULT 'pending',
                admin_note TEXT DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_extras_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_activities (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                actor_type VARCHAR(20) NOT NULL DEFAULT 'system',
                actor_id INT(11) DEFAULT NULL,
                actor_name VARCHAR(255) DEFAULT NULL,
                action VARCHAR(50) NOT NULL,
                message TEXT DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_activities_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_invoices (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                invoice_number VARCHAR(64) NOT NULL,
                title VARCHAR(255) NOT NULL,
                notes TEXT DEFAULT NULL,
                amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(20) NOT NULL DEFAULT 'unpaid',
                issue_date DATE DEFAULT NULL,
                due_date DATE DEFAULT NULL,
                created_by VARCHAR(20) NOT NULL DEFAULT 'admin',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_invoices_order (order_id),
                KEY idx_order_invoices_number (invoice_number)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_milestones (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                title VARCHAR(255) NOT NULL,
                description TEXT DEFAULT NULL,
                due_date DATE DEFAULT NULL,
                status VARCHAR(30) NOT NULL DEFAULT 'pending',
                created_by VARCHAR(20) NOT NULL DEFAULT 'admin',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_milestones_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_notes (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                title VARCHAR(255) NOT NULL,
                body TEXT DEFAULT NULL,
                created_by VARCHAR(20) NOT NULL DEFAULT 'admin',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_notes_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_files (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                title VARCHAR(255) DEFAULT NULL,
                file_name VARCHAR(255) NOT NULL,
                file_path VARCHAR(500) NOT NULL,
                file_size INT(11) NOT NULL DEFAULT 0,
                mime_type VARCHAR(120) DEFAULT NULL,
                uploaded_by VARCHAR(20) NOT NULL DEFAULT 'admin',
                uploaded_by_name VARCHAR(255) DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_files_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_feedback (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                user_id INT(11) DEFAULT NULL,
                rating TINYINT(1) NOT NULL DEFAULT 5,
                feedback TEXT DEFAULT NULL,
                created_by VARCHAR(20) NOT NULL DEFAULT 'user',
                created_by_name VARCHAR(255) DEFAULT NULL,
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_feedback_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_timesheets (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                work_date DATE DEFAULT NULL,
                hours DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                hourly_rate DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                billable TINYINT(1) NOT NULL DEFAULT 1,
                description TEXT DEFAULT NULL,
                created_by VARCHAR(20) NOT NULL DEFAULT 'admin',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_timesheets_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_payments (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                method VARCHAR(80) DEFAULT NULL,
                transaction_id VARCHAR(120) DEFAULT NULL,
                status VARCHAR(20) NOT NULL DEFAULT 'pending',
                payment_date DATE DEFAULT NULL,
                notes TEXT DEFAULT NULL,
                created_by VARCHAR(20) NOT NULL DEFAULT 'admin',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_payments_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_expenses (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                title VARCHAR(255) NOT NULL,
                category VARCHAR(100) DEFAULT NULL,
                amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                expense_date DATE DEFAULT NULL,
                notes TEXT DEFAULT NULL,
                created_by VARCHAR(20) NOT NULL DEFAULT 'admin',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_expenses_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $db->query("CREATE TABLE IF NOT EXISTS order_contracts (
                id INT(11) NOT NULL AUTO_INCREMENT,
                order_id INT(11) NOT NULL,
                title VARCHAR(255) NOT NULL,
                content TEXT DEFAULT NULL,
                amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                status VARCHAR(20) NOT NULL DEFAULT 'draft',
                signed_by VARCHAR(255) DEFAULT NULL,
                signed_at DATETIME DEFAULT NULL,
                created_by VARCHAR(20) NOT NULL DEFAULT 'admin',
                created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id),
                KEY idx_order_contracts_order (order_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

            $cols = $db->query("SHOW COLUMNS FROM service_orders")->getResultArray();
            $existing = array_column($cols, 'Field');
            $add = [
                'project_title'    => "ALTER TABLE service_orders ADD COLUMN project_title VARCHAR(255) DEFAULT NULL AFTER service_name",
                'project_deadline' => "ALTER TABLE service_orders ADD COLUMN project_deadline DATE DEFAULT NULL AFTER project_title",
                'reference_links'  => "ALTER TABLE service_orders ADD COLUMN reference_links TEXT DEFAULT NULL AFTER order_details",
            ];
            foreach ($add as $col => $sql) {
                if (! in_array($col, $existing, true)) {
                    $db->query($sql);
                }
            }

            if (function_exists('site_schema_mark_checked')) {
                site_schema_mark_checked('order_workspace_v1');
            }
        } catch (\Throwable $e) {
            log_message('error', 'order_workspace_ensure_schema: ' . $e->getMessage());
        }
    }
}

if (! function_exists('order_workspace_order_statuses')) {
    function order_workspace_order_statuses(): array
    {
        return [
            'pending'    => 'Pending',
            'confirmed'  => 'Confirmed',
            'processing' => 'Processing',
            'completed'  => 'Completed',
            'cancelled'  => 'Cancelled',
        ];
    }
}

if (! function_exists('order_workspace_payment_statuses')) {
    function order_workspace_payment_statuses(): array
    {
        return [
            'pending'  => 'Pending',
            'paid'     => 'Paid',
            'failed'   => 'Failed',
            'refunded' => 'Refunded',
        ];
    }
}

if (! function_exists('order_workspace_task_statuses')) {
    function order_workspace_task_statuses(): array
    {
        return [
            'pending'     => 'Pending',
            'in_progress' => 'In Progress',
            'completed'   => 'Completed',
        ];
    }
}

if (! function_exists('order_workspace_extra_statuses')) {
    function order_workspace_extra_statuses(): array
    {
        return [
            'pending'   => 'Pending Review',
            'approved'  => 'Approved',
            'rejected'  => 'Rejected',
            'completed' => 'Completed',
        ];
    }
}

if (! function_exists('order_workspace_invoice_statuses')) {
    function order_workspace_invoice_statuses(): array
    {
        return [
            'unpaid'   => 'Unpaid',
            'paid'     => 'Paid',
            'refunded' => 'Refunded',
        ];
    }
}

if (! function_exists('order_workspace_milestone_statuses')) {
    function order_workspace_milestone_statuses(): array
    {
        return [
            'pending'     => 'Pending',
            'in_progress' => 'In Progress',
            'completed'   => 'Completed',
        ];
    }
}

if (! function_exists('order_workspace_payment_record_statuses')) {
    function order_workspace_payment_record_statuses(): array
    {
        return [
            'pending'   => 'Pending',
            'completed' => 'Completed',
            'failed'    => 'Failed',
            'refunded'  => 'Refunded',
        ];
    }
}

if (! function_exists('order_workspace_contract_statuses')) {
    function order_workspace_contract_statuses(): array
    {
        return [
            'draft'     => 'Draft',
            'sent'      => 'Sent',
            'signed'    => 'Signed',
            'cancelled' => 'Cancelled',
        ];
    }
}

if (! function_exists('order_workspace_allowed_file_exts')) {
    function order_workspace_allowed_file_exts(): array
    {
        return [
            'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'csv', 'rtf',
            'zip', 'rar', '7z', 'jpg', 'jpeg', 'png', 'gif', 'webp', 'psd', 'ai', 'fig',
            'mp3', 'mp4', 'mov', 'wav', 'json', 'xml',
        ];
    }
}

if (! function_exists('order_workspace_status_key')) {
    function order_workspace_status_key(string $status): string
    {
        $s = strtolower(trim($status));
        $s = str_replace([' ', '-'], '_', $s);

        return $s !== '' ? $s : 'pending';
    }
}

if (! function_exists('order_workspace_status_label')) {
    function order_workspace_status_label(string $status): string
    {
        $s = order_workspace_status_key($status);
        $all = array_merge(
            order_workspace_order_statuses(),
            order_workspace_payment_statuses(),
            order_workspace_task_statuses(),
            order_workspace_extra_statuses(),
            order_workspace_invoice_statuses(),
            order_workspace_milestone_statuses(),
            order_workspace_payment_record_statuses(),
            order_workspace_contract_statuses(),
            ['unpaid' => 'Unpaid']
        );

        return $all[$s] ?? ucwords(str_replace('_', ' ', $s));
    }
}

if (! function_exists('order_workspace_status_badge_class')) {
    function order_workspace_status_badge_class(string $status): string
    {
        $s = order_workspace_status_key($status);
        $valid = [
            'pending', 'confirmed', 'processing', 'completed', 'cancelled',
            'paid', 'failed', 'unpaid', 'refunded',
            'in_progress', 'approved', 'rejected',
            'draft', 'sent', 'signed',
        ];

        return in_array($s, $valid, true) ? $s : 'pending';
    }
}

if (! function_exists('order_workspace_progress')) {
    function order_workspace_progress(array $order, array $tasks = []): array
    {
        $status = order_workspace_status_key((string) ($order['order_status'] ?? 'pending'));
        $cancelled = $status === 'cancelled';

        $totalTasks = count($tasks);
        $doneTasks  = 0;
        foreach ($tasks as $task) {
            if (order_workspace_status_key((string) ($task['status'] ?? '')) === 'completed') {
                $doneTasks++;
            }
        }

        $base = [
            'pending'    => 10,
            'confirmed'  => 25,
            'processing' => 50,
            'completed'  => 100,
            'cancelled'  => 0,
        ];
        $percent = $base[$status] ?? 10;

        if (! $cancelled && $status !== 'completed' && $totalTasks > 0) {
            $percent = min(95, $percent + (int) round(35 * ($doneTasks / $totalTasks)));
        }

        $orderSteps = ['pending', 'confirmed', 'processing', 'completed'];
        $currentIndex = array_search($status, $orderSteps, true);
        if ($currentIndex === false) {
            $currentIndex = 0;
        }

        $steps = [];
        foreach ($orderSteps as $i => $step) {
            $state = 'upcoming';
            if (! $cancelled) {
                if ($i < $currentIndex || $status === 'completed') {
                    $state = 'done';
                } elseif ($i === $currentIndex) {
                    $state = 'current';
                }
            }
            $steps[] = [
                'key'   => $step,
                'label' => order_workspace_order_statuses()[$step] ?? ucfirst($step),
                'state' => $state,
            ];
        }

        return [
            'percent'     => $percent,
            'cancelled'   => $cancelled,
            'status'      => $status,
            'steps'       => $steps,
            'tasks_total' => $totalTasks,
            'tasks_done'  => $doneTasks,
        ];
    }
}

if (! function_exists('order_workspace_log')) {
    function order_workspace_log(int $orderId, string $actorType, ?int $actorId, string $actorName, string $action, string $message = ''): void
    {
        order_workspace_ensure_schema();
        try {
            db_connect()->table('order_activities')->insert([
                'order_id'   => $orderId,
                'actor_type' => $actorType,
                'actor_id'   => $actorId,
                'actor_name' => $actorName !== '' ? $actorName : ($actorType === 'admin' ? 'Admin' : 'Customer'),
                'action'     => $action,
                'message'    => $message,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'order_workspace_log: ' . $e->getMessage());
        }
    }
}

if (! function_exists('order_workspace_tasks')) {
    function order_workspace_tasks(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_tasks')->where('order_id', $orderId)->orderBy('id', 'ASC')->get()->getResultArray();
    }
}

if (! function_exists('order_workspace_extras')) {
    function order_workspace_extras(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_extras')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getResultArray();
    }
}

if (! function_exists('order_workspace_activities')) {
    function order_workspace_activities(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_activities')->where('order_id', $orderId)->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
    }
}

if (! function_exists('order_workspace_counts')) {
    function order_workspace_counts(array $orderIds): array
    {
        order_workspace_ensure_schema();

        $orderIds = array_values(array_unique(array_filter(array_map('intval', $orderIds))));
        $out = [];
        foreach ($orderIds as $id) {
            $out[$id] = ['tasks' => 0, 'tasks_done' => 0, 'extras' => 0, 'extras_pending' => 0, 'invoices' => 0];
        }
        if ($orderIds === []) {
            return $out;
        }

        $db = db_connect();
        try {
            $tasks = $db->table('order_tasks')->select('order_id, status')->whereIn('order_id', $orderIds)->get()->getResultArray();
            foreach ($tasks as $t) {
                $id = (int) ($t['order_id'] ?? 0);
                if (! isset($out[$id])) {
                    continue;
                }
                $out[$id]['tasks']++;
                if (order_workspace_status_key((string) ($t['status'] ?? '')) === 'completed') {
                    $out[$id]['tasks_done']++;
                }
            }

            $extras = $db->table('order_extras')->select('order_id, status')->whereIn('order_id', $orderIds)->get()->getResultArray();
            foreach ($extras as $e) {
                $id = (int) ($e['order_id'] ?? 0);
                if (! isset($out[$id])) {
                    continue;
                }
                $out[$id]['extras']++;
                if (order_workspace_status_key((string) ($e['status'] ?? '')) === 'pending') {
                    $out[$id]['extras_pending']++;
                }
            }

            $invoices = $db->table('order_invoices')->select('order_id')->whereIn('order_id', $orderIds)->get()->getResultArray();
            foreach ($invoices as $inv) {
                $id = (int) ($inv['order_id'] ?? 0);
                if (isset($out[$id])) {
                    $out[$id]['invoices']++;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'order_workspace_counts: ' . $e->getMessage());
        }

        return $out;
    }
}

if (! function_exists('order_workspace_add_task')) {
    function order_workspace_add_task(int $orderId, ?int $userId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Task title is required.'];
        }

        $status = order_workspace_status_key((string) ($data['status'] ?? 'pending'));
        if (! array_key_exists($status, order_workspace_task_statuses())) {
            $status = 'pending';
        }

        $due = trim((string) ($data['due_date'] ?? ''));
        if ($due !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
            $due = '';
        }

        $db = db_connect();
        $db->table('order_tasks')->insert([
            'order_id'    => $orderId,
            'user_id'     => $userId,
            'title'       => $title,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'status'      => $status,
            'created_by'  => $actorType === 'admin' ? 'admin' : 'user',
            'due_date'    => $due !== '' ? $due : null,
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'task_added',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' added task: ' . $title
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_task')) {
    function order_workspace_update_task(int $taskId, int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $db   = db_connect();
        $task = $db->table('order_tasks')->where('id', $taskId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $task) {
            return ['ok' => false, 'error' => 'Task not found.'];
        }

        $update = [];
        if (array_key_exists('title', $data)) {
            $title = trim((string) $data['title']);
            if ($title === '') {
                return ['ok' => false, 'error' => 'Task title is required.'];
            }
            $update['title'] = $title;
        }
        if (array_key_exists('description', $data)) {
            $update['description'] = trim((string) $data['description']) ?: null;
        }
        if (array_key_exists('status', $data)) {
            $status = order_workspace_status_key((string) $data['status']);
            if (! array_key_exists($status, order_workspace_task_statuses())) {
                return ['ok' => false, 'error' => 'Invalid task status.'];
            }
            $update['status'] = $status;
        }
        if (array_key_exists('due_date', $data)) {
            $due = trim((string) $data['due_date']);
            $update['due_date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) ? $due : null;
        }

        if ($update === []) {
            return ['ok' => false, 'error' => 'Nothing to update.'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('order_tasks')->where('id', $taskId)->where('order_id', $orderId)->update($update);

        $label = $update['title'] ?? $task['title'];
        $msg   = ($actorType === 'admin' ? 'Admin' : 'Customer') . ' updated task: ' . $label;
        if (isset($update['status'])) {
            $msg .= ' (' . order_workspace_status_label($update['status']) . ')';
        }
        order_workspace_log($orderId, $actorType, $actorId, $actorName, 'task_updated', $msg);

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_task')) {
    function order_workspace_delete_task(int $taskId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db   = db_connect();
        $task = $db->table('order_tasks')->where('id', $taskId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $task) {
            return ['ok' => false, 'error' => 'Task not found.'];
        }

        $db->table('order_tasks')->where('id', $taskId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'task_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted task: ' . $task['title']
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_add_extra')) {
    function order_workspace_add_extra(int $orderId, ?int $userId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Extra request title is required.'];
        }

        $price = 0.0;
        if (isset($data['price']) && $data['price'] !== '' && is_numeric($data['price'])) {
            $price = max(0.0, (float) $data['price']);
        }

        $db = db_connect();
        $db->table('order_extras')->insert([
            'order_id'    => $orderId,
            'user_id'     => $userId,
            'title'       => $title,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'price'       => $price,
            'status'      => 'pending',
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'extra_requested',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' requested extra: ' . $title . ($price > 0 ? ' (৳' . number_format($price, 0) . ')' : '')
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_extra')) {
    function order_workspace_update_extra(int $extraId, int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $db    = db_connect();
        $extra = $db->table('order_extras')->where('id', $extraId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $extra) {
            return ['ok' => false, 'error' => 'Extra request not found.'];
        }

        $update = [];
        if (isset($data['status'])) {
            $status = order_workspace_status_key((string) $data['status']);
            if (! array_key_exists($status, order_workspace_extra_statuses())) {
                return ['ok' => false, 'error' => 'Invalid extra status.'];
            }
            $update['status'] = $status;
        }
        if (array_key_exists('price', $data) && $data['price'] !== '' && is_numeric($data['price'])) {
            $update['price'] = max(0.0, (float) $data['price']);
        }
        if (array_key_exists('admin_note', $data)) {
            $update['admin_note'] = trim((string) $data['admin_note']) ?: null;
        }

        if ($update === []) {
            return ['ok' => false, 'error' => 'Nothing to update.'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('order_extras')->where('id', $extraId)->where('order_id', $orderId)->update($update);

        $status = $update['status'] ?? $extra['status'];
        $action = 'extra_updated';
        if ($status === 'approved') {
            $action = 'extra_approved';
        } elseif ($status === 'rejected') {
            $action = 'extra_rejected';
        } elseif ($status === 'completed') {
            $action = 'extra_completed';
        }

        $msg = 'Extra "' . $extra['title'] . '" marked ' . order_workspace_status_label((string) $status);
        if (isset($update['price']) && (float) $update['price'] > 0) {
            $msg .= ' — ৳' . number_format((float) $update['price'], 0);
        }
        if (! empty($update['admin_note'])) {
            $msg .= ' • Note: ' . $update['admin_note'];
        }

        order_workspace_log($orderId, $actorType, $actorId, $actorName, $action, $msg);

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_extra')) {
    function order_workspace_delete_extra(int $extraId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db    = db_connect();
        $extra = $db->table('order_extras')->where('id', $extraId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $extra) {
            return ['ok' => false, 'error' => 'Extra request not found.'];
        }

        if ($actorType === 'user' && ! in_array(order_workspace_status_key((string) $extra['status']), ['pending', 'rejected'], true)) {
            return ['ok' => false, 'error' => 'Approved or completed extras cannot be removed.'];
        }

        $db->table('order_extras')->where('id', $extraId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'extra_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' removed extra request: ' . $extra['title']
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_add_comment')) {
    function order_workspace_add_comment(int $orderId, string $actorType, ?int $actorId, string $actorName, string $message): array
    {
        order_workspace_ensure_schema();

        $message = trim($message);
        if ($message === '') {
            return ['ok' => false, 'error' => 'Message cannot be empty.'];
        }

        order_workspace_log($orderId, $actorType, $actorId, $actorName, 'comment', $message);

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_update_order_status')) {
    function order_workspace_update_order_status(int $orderId, string $status, string $actorType, ?int $actorId, string $actorName, string $note = ''): array
    {
        order_workspace_ensure_schema();

        $status = order_workspace_status_key($status);
        if (! array_key_exists($status, order_workspace_order_statuses())) {
            return ['ok' => false, 'error' => 'Invalid order status.'];
        }

        $db    = db_connect();
        $order = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            return ['ok' => false, 'error' => 'Order not found.'];
        }

        $old = order_workspace_status_key((string) ($order['order_status'] ?? 'pending'));
        if ($old === $status && trim($note) === '') {
            return ['ok' => true];
        }

        $db->table('service_orders')->where('id', $orderId)->update([
            'order_status' => $status,
            'status'       => $status,
            'updated_at'   => date('Y-m-d H:i:s'),
        ]);

        $msg = 'Order status changed from ' . order_workspace_status_label($old) . ' to ' . order_workspace_status_label($status);
        if (trim($note) !== '') {
            $msg .= ' — ' . trim($note);
        }
        order_workspace_log($orderId, $actorType, $actorId, $actorName, 'status_update', $msg);

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_update_payment')) {
    function order_workspace_update_payment(int $orderId, string $status, ?string $transactionId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $status = order_workspace_status_key($status);
        if (! array_key_exists($status, order_workspace_payment_statuses())) {
            return ['ok' => false, 'error' => 'Invalid payment status.'];
        }

        $db    = db_connect();
        $order = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
        if (! $order) {
            return ['ok' => false, 'error' => 'Order not found.'];
        }

        $update = [
            'payment_status' => $status,
            'updated_at'     => date('Y-m-d H:i:s'),
        ];
        if ($transactionId !== null) {
            $update['transaction_id'] = trim($transactionId);
        }

        $db->table('service_orders')->where('id', $orderId)->update($update);

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'payment_update',
            'Payment status changed from ' . order_workspace_status_label((string) ($order['payment_status'] ?? 'pending')) . ' to ' . order_workspace_status_label($status)
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_invoices')) {
    function order_workspace_invoices(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_invoices')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getResultArray();
    }
}

if (! function_exists('order_workspace_invoice')) {
    function order_workspace_invoice(int $orderId, int $invoiceId): ?array
    {
        order_workspace_ensure_schema();

        $row = db_connect()->table('order_invoices')
            ->where('id', $invoiceId)
            ->where('order_id', $orderId)
            ->get()
            ->getRowArray();

        return $row ?: null;
    }
}

if (! function_exists('order_workspace_next_invoice_number')) {
    function order_workspace_next_invoice_number(int $orderId): string
    {
        order_workspace_ensure_schema();

        $db     = db_connect();
        $count  = $db->table('order_invoices')->where('order_id', $orderId)->countAllResults();
        $seq    = $count + 1;
        $prefix = 'INV-' . date('Y') . '-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT) . '-';

        do {
            $number = $prefix . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
            $exists = $db->table('order_invoices')->where('invoice_number', $number)->countAllResults() > 0;
            if ($exists) {
                $seq++;
            }
        } while ($exists);

        return $number;
    }
}

if (! function_exists('order_workspace_ensure_order_invoice')) {
    /**
     * Guarantee every order has at least one base invoice (the initial bill).
     */
    function order_workspace_ensure_order_invoice(array $order): ?int
    {
        order_workspace_ensure_schema();

        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId <= 0) {
            return null;
        }

        $db = db_connect();
        if ($db->table('order_invoices')->where('order_id', $orderId)->countAllResults() > 0) {
            return null;
        }

        $price = (float) ($order['package_price'] ?? 0);
        if ($price <= 0) {
            return null;
        }

        $title = trim((string) ($order['service_name'] ?? 'Service Order'));
        $pkg   = trim((string) ($order['package_name'] ?? ''));
        $title .= $pkg !== '' ? ' — ' . $pkg . ' Package' : ' — Order Package';

        $payStatus = order_workspace_status_key((string) ($order['payment_status'] ?? 'unpaid'));
        $status    = in_array($payStatus, ['paid', 'refunded'], true) ? $payStatus : 'unpaid';

        $createdTs = ! empty($order['created_at']) ? strtotime((string) $order['created_at']) : false;
        $issueDate = $createdTs ? date('Y-m-d', $createdTs) : date('Y-m-d');
        $now       = date('Y-m-d H:i:s');

        $row = [
            'order_id'       => $orderId,
            'invoice_number' => order_workspace_next_invoice_number($orderId),
            'title'          => $title,
            'notes'          => 'Initial invoice for the base order package.',
            'amount'         => $price,
            'status'         => $status,
            'issue_date'     => $issueDate,
            'due_date'       => $issueDate,
            'created_by'     => 'system',
            'created_at'     => $now,
            'updated_at'     => $now,
        ];

        $db->table('order_invoices')->insert($row);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            'system',
            null,
            'System',
            'invoice_created',
            'Invoice ' . $row['invoice_number'] . ' generated for ' . $title . ' — ৳' . number_format($price, 0)
        );

        return $id;
    }
}

if (! function_exists('order_workspace_add_invoice')) {
    function order_workspace_add_invoice(int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Invoice title is required.'];
        }

        $amountRaw = $data['amount'] ?? '';
        if (! is_numeric($amountRaw) || (float) $amountRaw <= 0) {
            return ['ok' => false, 'error' => 'Invoice amount must be greater than 0.'];
        }
        $amount = round((float) $amountRaw, 2);

        $status = order_workspace_status_key((string) ($data['status'] ?? 'unpaid'));
        if (! array_key_exists($status, order_workspace_invoice_statuses())) {
            $status = 'unpaid';
        }

        $issueDate = trim((string) ($data['issue_date'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $issueDate)) {
            $issueDate = date('Y-m-d');
        }
        $dueDate = trim((string) ($data['due_date'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $dueDate)) {
            $dueDate = '';
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $row = [
            'order_id'       => $orderId,
            'invoice_number' => order_workspace_next_invoice_number($orderId),
            'title'          => $title,
            'notes'          => trim((string) ($data['notes'] ?? '')) ?: null,
            'amount'         => $amount,
            'status'         => $status,
            'issue_date'     => $issueDate,
            'due_date'       => $dueDate !== '' ? $dueDate : null,
            'created_by'     => $actorType === 'admin' ? 'admin' : 'user',
            'created_at'     => $now,
            'updated_at'     => $now,
        ];

        $db->table('order_invoices')->insert($row);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'invoice_created',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' created invoice ' . $row['invoice_number'] . ' — ৳' . number_format($amount, 0) . ' • ' . $title
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_invoice_status')) {
    function order_workspace_update_invoice_status(int $invoiceId, int $orderId, string $status, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db      = db_connect();
        $invoice = $db->table('order_invoices')->where('id', $invoiceId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $invoice) {
            return ['ok' => false, 'error' => 'Invoice not found.'];
        }

        $status = order_workspace_status_key($status);
        if (! array_key_exists($status, order_workspace_invoice_statuses())) {
            return ['ok' => false, 'error' => 'Invalid invoice status.'];
        }

        $old = order_workspace_status_key((string) ($invoice['status'] ?? 'unpaid'));
        if ($old === $status) {
            return ['ok' => true];
        }

        $db->table('order_invoices')->where('id', $invoiceId)->where('order_id', $orderId)->update([
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'invoice_updated',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' marked invoice ' . $invoice['invoice_number'] . ' as ' . order_workspace_status_label($status)
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_invoice')) {
    function order_workspace_delete_invoice(int $invoiceId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db      = db_connect();
        $invoice = $db->table('order_invoices')->where('id', $invoiceId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $invoice) {
            return ['ok' => false, 'error' => 'Invoice not found.'];
        }

        $db->table('order_invoices')->where('id', $invoiceId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'invoice_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted invoice ' . $invoice['invoice_number'] . ' (' . $invoice['title'] . ')'
        );

        return ['ok' => true];
    }
}


/* ==========================================================
 * Milestones
 * ========================================================== */
if (! function_exists('order_workspace_milestones')) {
    function order_workspace_milestones(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_milestones')
            ->where('order_id', $orderId)
            ->orderBy('due_date', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();
    }
}

if (! function_exists('order_workspace_add_milestone')) {
    function order_workspace_add_milestone(int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Milestone title is required.'];
        }

        $status = order_workspace_status_key((string) ($data['status'] ?? 'pending'));
        if (! array_key_exists($status, order_workspace_milestone_statuses())) {
            $status = 'pending';
        }

        $due = trim((string) ($data['due_date'] ?? ''));
        if ($due !== '' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) {
            $due = '';
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_milestones')->insert([
            'order_id'    => $orderId,
            'title'       => $title,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'due_date'    => $due !== '' ? $due : null,
            'status'      => $status,
            'created_by'  => $actorType === 'admin' ? 'admin' : 'user',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'milestone_added',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' added milestone: ' . $title . ($due !== '' ? ' (due ' . $due . ')' : '')
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_milestone')) {
    function order_workspace_update_milestone(int $milestoneId, int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $db        = db_connect();
        $milestone = $db->table('order_milestones')->where('id', $milestoneId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $milestone) {
            return ['ok' => false, 'error' => 'Milestone not found.'];
        }

        $update = [];
        if (array_key_exists('title', $data)) {
            $title = trim((string) $data['title']);
            if ($title === '') {
                return ['ok' => false, 'error' => 'Milestone title is required.'];
            }
            $update['title'] = $title;
        }
        if (array_key_exists('description', $data)) {
            $update['description'] = trim((string) $data['description']) ?: null;
        }
        if (array_key_exists('due_date', $data)) {
            $due = trim((string) $data['due_date']);
            $update['due_date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $due) ? $due : null;
        }
        if (array_key_exists('status', $data)) {
            $status = order_workspace_status_key((string) $data['status']);
            if (! array_key_exists($status, order_workspace_milestone_statuses())) {
                return ['ok' => false, 'error' => 'Invalid milestone status.'];
            }
            $update['status'] = $status;
        }

        if ($update === []) {
            return ['ok' => false, 'error' => 'Nothing to update.'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('order_milestones')->where('id', $milestoneId)->where('order_id', $orderId)->update($update);

        $label = $update['title'] ?? $milestone['title'];
        $msg   = ($actorType === 'admin' ? 'Admin' : 'Customer') . ' updated milestone: ' . $label;
        if (isset($update['status'])) {
            $msg .= ' (' . order_workspace_status_label((string) $update['status']) . ')';
        }
        order_workspace_log($orderId, $actorType, $actorId, $actorName, 'milestone_updated', $msg);

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_milestone')) {
    function order_workspace_delete_milestone(int $milestoneId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db        = db_connect();
        $milestone = $db->table('order_milestones')->where('id', $milestoneId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $milestone) {
            return ['ok' => false, 'error' => 'Milestone not found.'];
        }

        $db->table('order_milestones')->where('id', $milestoneId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'milestone_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted milestone: ' . $milestone['title']
        );

        return ['ok' => true];
    }
}

/* ==========================================================
 * Notes
 * ========================================================== */
if (! function_exists('order_workspace_notes')) {
    function order_workspace_notes(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_notes')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getResultArray();
    }
}

if (! function_exists('order_workspace_add_note')) {
    function order_workspace_add_note(int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Note title is required.'];
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_notes')->insert([
            'order_id'   => $orderId,
            'title'      => $title,
            'body'       => trim((string) ($data['body'] ?? '')) ?: null,
            'created_by' => $actorType === 'admin' ? 'admin' : 'user',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'note_added',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' added note: ' . $title
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_note')) {
    function order_workspace_update_note(int $noteId, int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $db   = db_connect();
        $note = $db->table('order_notes')->where('id', $noteId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $note) {
            return ['ok' => false, 'error' => 'Note not found.'];
        }

        $update = [];
        if (array_key_exists('title', $data)) {
            $title = trim((string) $data['title']);
            if ($title === '') {
                return ['ok' => false, 'error' => 'Note title is required.'];
            }
            $update['title'] = $title;
        }
        if (array_key_exists('body', $data)) {
            $update['body'] = trim((string) $data['body']) ?: null;
        }

        if ($update === []) {
            return ['ok' => false, 'error' => 'Nothing to update.'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('order_notes')->where('id', $noteId)->where('order_id', $orderId)->update($update);

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'note_updated',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' updated note: ' . ($update['title'] ?? $note['title'])
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_note')) {
    function order_workspace_delete_note(int $noteId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db   = db_connect();
        $note = $db->table('order_notes')->where('id', $noteId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $note) {
            return ['ok' => false, 'error' => 'Note not found.'];
        }

        $db->table('order_notes')->where('id', $noteId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'note_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted note: ' . $note['title']
        );

        return ['ok' => true];
    }
}

/* ==========================================================
 * Files
 * ========================================================== */
if (! function_exists('order_workspace_files')) {
    function order_workspace_files(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_files')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getResultArray();
    }
}

if (! function_exists('order_workspace_file')) {
    function order_workspace_file(int $orderId, int $fileId): ?array
    {
        order_workspace_ensure_schema();

        $row = db_connect()->table('order_files')->where('id', $fileId)->where('order_id', $orderId)->get()->getRowArray();

        return $row ?: null;
    }
}

if (! function_exists('order_workspace_upload_file')) {
    function order_workspace_upload_file(int $orderId, $file, string $title, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        if (! is_object($file) || ! method_exists($file, 'isValid') || ! $file->isValid()) {
            $err = is_object($file) && method_exists($file, 'getError') ? (string) $file->getError() : '';
            if ($err === 'UPLOAD_ERR_NO_FILE' || $err === '4') {
                return ['ok' => false, 'error' => 'Please choose a file to upload.'];
            }
            return ['ok' => false, 'error' => 'File upload failed. Please try again.'];
        }

        $maxSize = 20 * 1024 * 1024;
        $size    = (int) $file->getSize();
        if ($size > $maxSize) {
            return ['ok' => false, 'error' => 'File is too large. Maximum allowed size is 20 MB.'];
        }

        $original = (string) $file->getClientName();
        $ext      = method_exists($file, 'getClientExtension') ? (string) $file->getClientExtension() : pathinfo($original, PATHINFO_EXTENSION);
        $ext      = strtolower(trim($ext));
        if ($ext === '' || ! in_array($ext, order_workspace_allowed_file_exts(), true)) {
            return ['ok' => false, 'error' => 'This file type is not allowed.'];
        }

        $tmpPath = method_exists($file, 'getTempName') ? (string) $file->getTempName() : '';
        $detectedMime = '';
        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $imageExts, true)) {
            $valErr = null;
            $validExt = security_validate_image_upload($tmpPath, $original, $maxSize, $valErr);
            if ($validExt === null) {
                return ['ok' => false, 'error' => $valErr ?: 'Invalid image file.'];
            }
            $detectedMime = (string) @mime_content_type($tmpPath);
        } else {
            if (function_exists('finfo_open') && $tmpPath !== '' && is_file($tmpPath)) {
                $fi = @finfo_open(FILEINFO_MIME_TYPE);
                if ($fi) {
                    $detectedMime = (string) @finfo_file($fi, $tmpPath);
                    @finfo_close($fi);
                }
            }
            $mimeLower = strtolower($detectedMime);
            if ($mimeLower !== '' && (
                str_contains($mimeLower, 'php')
                || str_contains($mimeLower, 'html')
                || str_contains($mimeLower, 'svg')
                || str_contains($mimeLower, 'javascript')
                || str_contains($mimeLower, 'x-sh')
            )) {
                return ['ok' => false, 'error' => 'This file type is not allowed.'];
            }
        }

        $dir = FCPATH . 'uploads/orders/' . $orderId . '/';
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
            return ['ok' => false, 'error' => 'Could not create the upload directory.'];
        }

        $newName = 'file_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        try {
            $file->move($dir, $newName);
        } catch (\Throwable $e) {
            log_message('error', 'order_workspace_upload_file: ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not save the uploaded file.'];
        }

        $displayTitle = trim($title) !== '' ? trim($title) : $original;
        $relPath      = 'uploads/orders/' . $orderId . '/' . $newName;
        $mime         = $detectedMime !== '' ? $detectedMime : (method_exists($file, 'getClientMimeType') ? (string) $file->getClientMimeType() : null);

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_files')->insert([
            'order_id'          => $orderId,
            'title'             => $displayTitle,
            'file_name'         => $original,
            'file_path'         => $relPath,
            'file_size'         => $size,
            'mime_type'         => $mime ?: null,
            'uploaded_by'       => $actorType === 'admin' ? 'admin' : 'user',
            'uploaded_by_name'  => $actorName,
            'created_at'        => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'file_uploaded',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' uploaded file: ' . $displayTitle
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_add_file_url')) {
    function order_workspace_add_file_url(int $orderId, string $url, string $title, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $url = trim($url);
        if ($url === '') {
            return ['ok' => false, 'error' => 'Please enter a file URL.'];
        }

        if (! preg_match('~^[a-z][a-z0-9+.-]*://~i', $url)) {
            $url = 'https://' . $url;
        }

        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
            return ['ok' => false, 'error' => 'Please enter a valid file URL (http:// or https://).'];
        }

        $host = (string) (parse_url($url, PHP_URL_HOST) ?: '');
        if ($host === '') {
            return ['ok' => false, 'error' => 'Please enter a valid file URL (http:// or https://).'];
        }

        $path     = (string) (parse_url($url, PHP_URL_PATH) ?: '');
        $baseName = rawurldecode(basename($path));
        if ($baseName === '' || $baseName === '.' || $baseName === '/' || $baseName === '\\') {
            $baseName = $host;
        }
        $fileName = mb_substr($baseName, 0, 200);

        $displayTitle = trim($title) !== '' ? trim($title) : $fileName;

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_files')->insert([
            'order_id'         => $orderId,
            'title'            => $displayTitle,
            'file_name'        => $fileName,
            'file_path'        => $url,
            'file_size'        => 0,
            'mime_type'        => 'url',
            'uploaded_by'      => $actorType === 'admin' ? 'admin' : 'user',
            'uploaded_by_name' => $actorName,
            'created_at'       => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'file_link_added',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' added file link: ' . $displayTitle
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_delete_file')) {
    function order_workspace_delete_file(int $fileId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db   = db_connect();
        $file = $db->table('order_files')->where('id', $fileId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $file) {
            return ['ok' => false, 'error' => 'File not found.'];
        }

        $rel = ltrim((string) ($file['file_path'] ?? ''), '/');
        if ($rel !== '' && str_starts_with($rel, 'uploads/orders/')) {
            $full = FCPATH . $rel;
            if (is_file($full)) {
                @unlink($full);
            }
        }

        $db->table('order_files')->where('id', $fileId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'file_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted file: ' . ($file['title'] ?: $file['file_name'])
        );

        return ['ok' => true];
    }
}

/* ==========================================================
 * Customer feedback
 * ========================================================== */
if (! function_exists('order_workspace_feedbacks')) {
    function order_workspace_feedbacks(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_feedback')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getResultArray();
    }
}

if (! function_exists('order_workspace_add_feedback')) {
    function order_workspace_add_feedback(int $orderId, ?int $userId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $rating = (int) ($data['rating'] ?? 0);
        if ($rating < 1 || $rating > 5) {
            return ['ok' => false, 'error' => 'Please select a rating between 1 and 5 stars.'];
        }

        $feedback = trim((string) ($data['feedback'] ?? ''));
        if ($feedback === '') {
            return ['ok' => false, 'error' => 'Please write your feedback.'];
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_feedback')->insert([
            'order_id'        => $orderId,
            'user_id'         => $userId,
            'rating'          => $rating,
            'feedback'        => $feedback,
            'created_by'      => $actorType === 'admin' ? 'admin' : 'user',
            'created_by_name' => $actorName,
            'created_at'      => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'feedback_added',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' submitted ' . $rating . '-star feedback: ' . mb_strimwidth($feedback, 0, 100, '...')
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_delete_feedback')) {
    function order_workspace_delete_feedback(int $feedbackId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db  = db_connect();
        $row = $db->table('order_feedback')->where('id', $feedbackId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $row) {
            return ['ok' => false, 'error' => 'Feedback not found.'];
        }

        $db->table('order_feedback')->where('id', $feedbackId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'feedback_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted a feedback entry'
        );

        return ['ok' => true];
    }
}

/* ==========================================================
 * Timesheets
 * ========================================================== */
if (! function_exists('order_workspace_timesheets')) {
    function order_workspace_timesheets(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_timesheets')
            ->where('order_id', $orderId)
            ->orderBy('work_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }
}

if (! function_exists('order_workspace_add_timesheet')) {
    function order_workspace_add_timesheet(int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $hoursRaw = $data['hours'] ?? '';
        if (! is_numeric($hoursRaw) || (float) $hoursRaw <= 0) {
            return ['ok' => false, 'error' => 'Hours must be greater than 0.'];
        }
        $hours = round(min(999.99, (float) $hoursRaw), 2);

        $rate = 0.0;
        if (isset($data['hourly_rate']) && $data['hourly_rate'] !== '' && is_numeric($data['hourly_rate'])) {
            $rate = max(0.0, round((float) $data['hourly_rate'], 2));
        }

        $workDate = trim((string) ($data['work_date'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
            $workDate = date('Y-m-d');
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_timesheets')->insert([
            'order_id'    => $orderId,
            'work_date'   => $workDate,
            'hours'       => $hours,
            'hourly_rate' => $rate,
            'billable'    => ! empty($data['billable']) && (string) $data['billable'] !== '0' ? 1 : 0,
            'description' => trim((string) ($data['description'] ?? '')) ?: null,
            'created_by'  => $actorType === 'admin' ? 'admin' : 'user',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'timesheet_added',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' logged ' . $hours . 'h on ' . $workDate . (trim((string) ($data['description'] ?? '')) !== '' ? ' — ' . trim((string) $data['description']) : '')
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_timesheet')) {
    function order_workspace_update_timesheet(int $timesheetId, int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $db = db_connect();
        $ts = $db->table('order_timesheets')->where('id', $timesheetId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $ts) {
            return ['ok' => false, 'error' => 'Timesheet entry not found.'];
        }

        $update = [];
        if (array_key_exists('work_date', $data)) {
            $workDate = trim((string) $data['work_date']);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $workDate)) {
                $update['work_date'] = $workDate;
            }
        }
        if (array_key_exists('hours', $data)) {
            if (! is_numeric($data['hours']) || (float) $data['hours'] <= 0) {
                return ['ok' => false, 'error' => 'Hours must be greater than 0.'];
            }
            $update['hours'] = round(min(999.99, (float) $data['hours']), 2);
        }
        if (array_key_exists('hourly_rate', $data)) {
            $update['hourly_rate'] = $data['hourly_rate'] !== '' && is_numeric($data['hourly_rate']) ? max(0.0, round((float) $data['hourly_rate'], 2)) : 0.0;
        }
        if (array_key_exists('billable', $data)) {
            $update['billable'] = ! empty($data['billable']) && (string) $data['billable'] !== '0' ? 1 : 0;
        }
        if (array_key_exists('description', $data)) {
            $update['description'] = trim((string) $data['description']) ?: null;
        }

        if ($update === []) {
            return ['ok' => false, 'error' => 'Nothing to update.'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('order_timesheets')->where('id', $timesheetId)->where('order_id', $orderId)->update($update);

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'timesheet_updated',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' updated timesheet entry #' . $timesheetId
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_timesheet')) {
    function order_workspace_delete_timesheet(int $timesheetId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db = db_connect();
        $ts = $db->table('order_timesheets')->where('id', $timesheetId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $ts) {
            return ['ok' => false, 'error' => 'Timesheet entry not found.'];
        }

        $db->table('order_timesheets')->where('id', $timesheetId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'timesheet_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted timesheet entry (' . $ts['hours'] . 'h on ' . $ts['work_date'] . ')'
        );

        return ['ok' => true];
    }
}

/* ==========================================================
 * Payments
 * ========================================================== */
if (! function_exists('order_workspace_payments')) {
    function order_workspace_payments(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_payments')
            ->where('order_id', $orderId)
            ->orderBy('payment_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }
}

if (! function_exists('order_workspace_ensure_order_payment')) {
    /**
     * Record the initial base payment for paid/refunded orders if no payment rows exist yet.
     */
    function order_workspace_ensure_order_payment(array $order): ?int
    {
        order_workspace_ensure_schema();

        $orderId = (int) ($order['id'] ?? 0);
        if ($orderId <= 0) {
            return null;
        }

        $db = db_connect();
        if ($db->table('order_payments')->where('order_id', $orderId)->countAllResults() > 0) {
            return null;
        }

        $price = (float) ($order['package_price'] ?? 0);
        if ($price <= 0) {
            return null;
        }

        $payStatus = order_workspace_status_key((string) ($order['payment_status'] ?? 'pending'));
        if (! in_array($payStatus, ['paid', 'refunded'], true)) {
            return null;
        }

        $createdTs   = ! empty($order['created_at']) ? strtotime((string) $order['created_at']) : false;
        $paymentDate = $createdTs ? date('Y-m-d', $createdTs) : date('Y-m-d');
        $now         = date('Y-m-d H:i:s');
        $status      = $payStatus === 'refunded' ? 'refunded' : 'completed';

        $db->table('order_payments')->insert([
            'order_id'       => $orderId,
            'amount'         => $price,
            'method'         => trim((string) ($order['payment_method'] ?? '')) ?: 'Manual',
            'transaction_id' => trim((string) ($order['transaction_id'] ?? '')) ?: null,
            'status'         => $status,
            'payment_date'   => $paymentDate,
            'notes'          => 'Initial payment recorded for the base order package.',
            'created_by'     => 'system',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            'system',
            null,
            'System',
            'payment_added',
            'Initial payment of ৳' . number_format($price, 0) . ' recorded (' . order_workspace_status_label($status) . ')'
        );

        return $id;
    }
}

if (! function_exists('order_workspace_add_payment')) {
    function order_workspace_add_payment(int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $amountRaw = $data['amount'] ?? '';
        if (! is_numeric($amountRaw) || (float) $amountRaw <= 0) {
            return ['ok' => false, 'error' => 'Payment amount must be greater than 0.'];
        }
        $amount = round((float) $amountRaw, 2);

        $status = order_workspace_status_key((string) ($data['status'] ?? 'completed'));
        if (! array_key_exists($status, order_workspace_payment_record_statuses())) {
            $status = 'completed';
        }

        $payDate = trim((string) ($data['payment_date'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $payDate)) {
            $payDate = date('Y-m-d');
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_payments')->insert([
            'order_id'       => $orderId,
            'amount'         => $amount,
            'method'         => trim((string) ($data['method'] ?? '')) ?: 'Manual',
            'transaction_id' => trim((string) ($data['transaction_id'] ?? '')) ?: null,
            'status'         => $status,
            'payment_date'   => $payDate,
            'notes'          => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_by'     => $actorType === 'admin' ? 'admin' : 'user',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'payment_added',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' recorded payment ৳' . number_format($amount, 0) . ' via ' . (trim((string) ($data['method'] ?? '')) ?: 'Manual') . ' (' . order_workspace_status_label($status) . ')'
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_payment_record')) {
    function order_workspace_update_payment_record(int $paymentId, int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $db      = db_connect();
        $payment = $db->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $payment) {
            return ['ok' => false, 'error' => 'Payment record not found.'];
        }

        $update = [];
        if (array_key_exists('amount', $data) && $data['amount'] !== '') {
            if (! is_numeric($data['amount']) || (float) $data['amount'] <= 0) {
                return ['ok' => false, 'error' => 'Payment amount must be greater than 0.'];
            }
            $update['amount'] = round((float) $data['amount'], 2);
        }
        if (array_key_exists('method', $data)) {
            $update['method'] = trim((string) $data['method']) ?: 'Manual';
        }
        if (array_key_exists('transaction_id', $data)) {
            $update['transaction_id'] = trim((string) $data['transaction_id']) ?: null;
        }
        if (array_key_exists('status', $data)) {
            $status = order_workspace_status_key((string) $data['status']);
            if (! array_key_exists($status, order_workspace_payment_record_statuses())) {
                return ['ok' => false, 'error' => 'Invalid payment status.'];
            }
            $update['status'] = $status;
        }
        if (array_key_exists('payment_date', $data)) {
            $payDate = trim((string) $data['payment_date']);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $payDate)) {
                $update['payment_date'] = $payDate;
            }
        }
        if (array_key_exists('notes', $data)) {
            $update['notes'] = trim((string) $data['notes']) ?: null;
        }

        if ($update === []) {
            return ['ok' => false, 'error' => 'Nothing to update.'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->update($update);

        $msg = ($actorType === 'admin' ? 'Admin' : 'Customer') . ' updated payment record #' . $paymentId;
        if (isset($update['status'])) {
            $msg .= ' (' . order_workspace_status_label((string) $update['status']) . ')';
        }
        order_workspace_log($orderId, $actorType, $actorId, $actorName, 'payment_updated', $msg);

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_payment_record')) {
    function order_workspace_delete_payment_record(int $paymentId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db      = db_connect();
        $payment = $db->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $payment) {
            return ['ok' => false, 'error' => 'Payment record not found.'];
        }

        $db->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'payment_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted payment record of ৳' . number_format((float) $payment['amount'], 0)
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_due_summary')) {
    /**
     * Bill summary for an order: total billed, paid and remaining due.
     *
     * @return array{total: float, paid: float, due: float, unpaid_invoices: array}
     */
    function order_workspace_due_summary(int $orderId): array
    {
        order_workspace_ensure_schema();

        $db       = db_connect();
        $invoices = $db->table('order_invoices')->where('order_id', $orderId)->orderBy('id', 'ASC')->get()->getResultArray();
        $payments = $db->table('order_payments')->where('order_id', $orderId)->get()->getResultArray();

        $totalBilled    = 0.0;
        $unpaidTotal    = 0.0;
        $unpaidInvoices = [];
        foreach ($invoices as $inv) {
            $st  = order_workspace_status_key((string) ($inv['status'] ?? 'unpaid'));
            $amt = (float) ($inv['amount'] ?? 0);
            if ($st === 'refunded') {
                continue;
            }
            $totalBilled += $amt;
            if ($st !== 'paid') {
                $unpaidTotal += $amt;
                $unpaidInvoices[] = $inv;
            }
        }

        $paid = 0.0;
        foreach ($payments as $pay) {
            if (order_workspace_status_key((string) ($pay['status'] ?? 'pending')) === 'completed') {
                $paid += (float) ($pay['amount'] ?? 0);
            }
        }

        if ($invoices === []) {
            $order = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
            if ($order) {
                $totalBilled = (float) ($order['package_price'] ?? 0);
                $unpaidTotal = max(0.0, $totalBilled - $paid);
            }
        }

        $remaining = max(0.0, $totalBilled - $paid);
        $due       = round(max(0.0, min($unpaidTotal, $remaining)), 2);

        return [
            'total'           => round($totalBilled, 2),
            'paid'            => round($paid, 2),
            'due'             => $due,
            'unpaid_invoices' => $unpaidInvoices,
        ];
    }
}

if (! function_exists('order_workspace_prepare_due_payment')) {
    /**
     * Reuse a matching pending payment row or create a new pending row for an online due payment.
     *
     * @return array{ok: bool, payment_id?: int, amount?: float, reused?: bool, error?: string}
     */
    function order_workspace_prepare_due_payment(int $orderId, float $amount): array
    {
        order_workspace_ensure_schema();

        if ($amount <= 0) {
            return ['ok' => false, 'error' => 'There is no due bill to pay for this order.'];
        }

        $db      = db_connect();
        $pending = $db->table('order_payments')
            ->where('order_id', $orderId)
            ->where('status', 'pending')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($pending as $pay) {
            if (abs((float) ($pay['amount'] ?? 0) - $amount) < 0.01) {
                return ['ok' => true, 'payment_id' => (int) $pay['id'], 'amount' => $amount, 'reused' => true];
            }
        }

        $now = date('Y-m-d H:i:s');
        $db->table('order_payments')->insert([
            'order_id'       => $orderId,
            'amount'         => $amount,
            'method'         => 'PipraPay',
            'transaction_id' => null,
            'status'         => 'pending',
            'payment_date'   => date('Y-m-d'),
            'notes'          => 'Online due bill payment via PipraPay (awaiting confirmation).',
            'created_by'     => 'user',
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);

        return ['ok' => true, 'payment_id' => (int) $db->insertID(), 'amount' => $amount, 'reused' => false];
    }
}

if (! function_exists('order_workspace_attach_due_payment_session')) {
    function order_workspace_attach_due_payment_session(int $paymentId, int $orderId, string $ppId, float $amount): void
    {
        order_workspace_ensure_schema();

        $ppId = trim($ppId);
        db_connect()->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->update([
            'amount'         => $amount,
            'method'         => 'PipraPay',
            'transaction_id' => $ppId !== '' ? $ppId : null,
            'status'         => 'pending',
            'notes'          => 'Online due bill payment via PipraPay (awaiting confirmation).',
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }
}

if (! function_exists('order_workspace_complete_due_payment')) {
    /**
     * Mark a due-bill payment as completed, settle unpaid invoices and update order payment status.
     */
    function order_workspace_complete_due_payment(int $orderId, int $paymentId, ?string $transactionId = null, ?string $actorName = null): array
    {
        order_workspace_ensure_schema();

        $db      = db_connect();
        $order   = $db->table('service_orders')->where('id', $orderId)->get()->getRowArray();
        $payment = $db->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->get()->getRowArray();

        if (! $order) {
            return ['ok' => false, 'error' => 'Order not found.'];
        }
        if (! $payment) {
            return ['ok' => false, 'error' => 'Payment record not found.'];
        }
        if (order_workspace_status_key((string) ($payment['status'] ?? 'pending')) === 'completed') {
            return ['ok' => true, 'already' => true];
        }

        $now = date('Y-m-d H:i:s');
        $trx = trim((string) $transactionId);
        if ($trx === '' || $trx === '--') {
            $trx = trim((string) ($payment['transaction_id'] ?? ''));
        }

        $db->table('order_payments')->where('id', $paymentId)->where('order_id', $orderId)->update([
            'status'         => 'completed',
            'method'         => 'PipraPay',
            'transaction_id' => $trx !== '' ? $trx : null,
            'payment_date'   => date('Y-m-d'),
            'notes'          => 'Due bill paid online via PipraPay.',
            'updated_at'     => $now,
        ]);

        $db->table('order_invoices')
            ->where('order_id', $orderId)
            ->where('status !=', 'paid')
            ->where('status !=', 'refunded')
            ->update(['status' => 'paid', 'updated_at' => $now]);

        $unpaidCount = $db->table('order_invoices')->where('order_id', $orderId)->where('status', 'unpaid')->countAllResults();
        if ($unpaidCount === 0) {
            $db->table('service_orders')->where('id', $orderId)->update([
                'payment_status' => 'paid',
                'updated_at'     => $now,
            ]);
        }

        $amount = (float) ($payment['amount'] ?? 0);
        order_workspace_log(
            $orderId,
            'system',
            null,
            'PipraPay',
            'payment_added',
            'Due bill of ৳' . number_format($amount, 0) . ' paid online via PipraPay' . ($trx !== '' ? ' (Txn: ' . $trx . ')' : '')
        );

        return ['ok' => true];
    }
}

/* ==========================================================
 * Expenses
 * ========================================================== */
if (! function_exists('order_workspace_expenses')) {
    function order_workspace_expenses(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_expenses')
            ->where('order_id', $orderId)
            ->orderBy('expense_date', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();
    }
}

if (! function_exists('order_workspace_add_expense')) {
    function order_workspace_add_expense(int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Expense title is required.'];
        }

        $amountRaw = $data['amount'] ?? '';
        if (! is_numeric($amountRaw) || (float) $amountRaw <= 0) {
            return ['ok' => false, 'error' => 'Expense amount must be greater than 0.'];
        }
        $amount = round((float) $amountRaw, 2);

        $expDate = trim((string) ($data['expense_date'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $expDate)) {
            $expDate = date('Y-m-d');
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_expenses')->insert([
            'order_id'     => $orderId,
            'title'        => $title,
            'category'     => trim((string) ($data['category'] ?? '')) ?: null,
            'amount'       => $amount,
            'expense_date' => $expDate,
            'notes'        => trim((string) ($data['notes'] ?? '')) ?: null,
            'created_by'   => $actorType === 'admin' ? 'admin' : 'user',
            'created_at'   => $now,
            'updated_at'   => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'expense_added',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' added expense: ' . $title . ' — ৳' . number_format($amount, 0)
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_expense')) {
    function order_workspace_update_expense(int $expenseId, int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $db      = db_connect();
        $expense = $db->table('order_expenses')->where('id', $expenseId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $expense) {
            return ['ok' => false, 'error' => 'Expense not found.'];
        }

        $update = [];
        if (array_key_exists('title', $data)) {
            $title = trim((string) $data['title']);
            if ($title === '') {
                return ['ok' => false, 'error' => 'Expense title is required.'];
            }
            $update['title'] = $title;
        }
        if (array_key_exists('category', $data)) {
            $update['category'] = trim((string) $data['category']) ?: null;
        }
        if (array_key_exists('amount', $data) && $data['amount'] !== '') {
            if (! is_numeric($data['amount']) || (float) $data['amount'] <= 0) {
                return ['ok' => false, 'error' => 'Expense amount must be greater than 0.'];
            }
            $update['amount'] = round((float) $data['amount'], 2);
        }
        if (array_key_exists('expense_date', $data)) {
            $expDate = trim((string) $data['expense_date']);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $expDate)) {
                $update['expense_date'] = $expDate;
            }
        }
        if (array_key_exists('notes', $data)) {
            $update['notes'] = trim((string) $data['notes']) ?: null;
        }

        if ($update === []) {
            return ['ok' => false, 'error' => 'Nothing to update.'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('order_expenses')->where('id', $expenseId)->where('order_id', $orderId)->update($update);

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'expense_updated',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' updated expense: ' . ($update['title'] ?? $expense['title'])
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_expense')) {
    function order_workspace_delete_expense(int $expenseId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db      = db_connect();
        $expense = $db->table('order_expenses')->where('id', $expenseId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $expense) {
            return ['ok' => false, 'error' => 'Expense not found.'];
        }

        $db->table('order_expenses')->where('id', $expenseId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'expense_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted expense: ' . $expense['title']
        );

        return ['ok' => true];
    }
}

/* ==========================================================
 * Contracts
 * ========================================================== */
if (! function_exists('order_workspace_contracts')) {
    function order_workspace_contracts(int $orderId): array
    {
        order_workspace_ensure_schema();

        return db_connect()->table('order_contracts')->where('order_id', $orderId)->orderBy('id', 'DESC')->get()->getResultArray();
    }
}

if (! function_exists('order_workspace_add_contract')) {
    function order_workspace_add_contract(int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            return ['ok' => false, 'error' => 'Contract title is required.'];
        }

        $status = order_workspace_status_key((string) ($data['status'] ?? 'draft'));
        if (! array_key_exists($status, order_workspace_contract_statuses())) {
            $status = 'draft';
        }

        $amount = 0.0;
        if (isset($data['amount']) && $data['amount'] !== '' && is_numeric($data['amount'])) {
            $amount = max(0.0, round((float) $data['amount'], 2));
        }

        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->table('order_contracts')->insert([
            'order_id'   => $orderId,
            'title'      => $title,
            'content'    => trim((string) ($data['content'] ?? '')) ?: null,
            'amount'     => $amount,
            'status'     => $status,
            'created_by' => $actorType === 'admin' ? 'admin' : 'user',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $id = (int) $db->insertID();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'contract_created',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' created contract: ' . $title
        );

        return ['ok' => true, 'id' => $id];
    }
}

if (! function_exists('order_workspace_update_contract')) {
    function order_workspace_update_contract(int $contractId, int $orderId, string $actorType, ?int $actorId, string $actorName, array $data): array
    {
        order_workspace_ensure_schema();

        $db       = db_connect();
        $contract = $db->table('order_contracts')->where('id', $contractId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $contract) {
            return ['ok' => false, 'error' => 'Contract not found.'];
        }

        $update = [];
        if (array_key_exists('title', $data)) {
            $title = trim((string) $data['title']);
            if ($title === '') {
                return ['ok' => false, 'error' => 'Contract title is required.'];
            }
            $update['title'] = $title;
        }
        if (array_key_exists('content', $data)) {
            $update['content'] = trim((string) $data['content']) ?: null;
        }
        if (array_key_exists('amount', $data) && $data['amount'] !== '' && is_numeric($data['amount'])) {
            $update['amount'] = max(0.0, round((float) $data['amount'], 2));
        }
        if (array_key_exists('status', $data)) {
            $status = order_workspace_status_key((string) $data['status']);
            if (! array_key_exists($status, order_workspace_contract_statuses())) {
                return ['ok' => false, 'error' => 'Invalid contract status.'];
            }
            $update['status'] = $status;
            if ($status === 'signed' && empty($contract['signed_at'])) {
                $update['signed_by'] = $actorName;
                $update['signed_at'] = date('Y-m-d H:i:s');
            }
        }

        if ($update === []) {
            return ['ok' => false, 'error' => 'Nothing to update.'];
        }

        $update['updated_at'] = date('Y-m-d H:i:s');
        $db->table('order_contracts')->where('id', $contractId)->where('order_id', $orderId)->update($update);

        $msg = ($actorType === 'admin' ? 'Admin' : 'Customer') . ' updated contract: ' . ($update['title'] ?? $contract['title']);
        if (isset($update['status'])) {
            $msg .= ' (' . order_workspace_status_label((string) $update['status']) . ')';
        }
        order_workspace_log($orderId, $actorType, $actorId, $actorName, 'contract_updated', $msg);

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_sign_contract')) {
    function order_workspace_sign_contract(int $contractId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db       = db_connect();
        $contract = $db->table('order_contracts')->where('id', $contractId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $contract) {
            return ['ok' => false, 'error' => 'Contract not found.'];
        }

        $status = order_workspace_status_key((string) ($contract['status'] ?? 'draft'));
        if ($status === 'signed') {
            return ['ok' => false, 'error' => 'This contract is already signed.'];
        }
        if ($status === 'cancelled') {
            return ['ok' => false, 'error' => 'This contract has been cancelled.'];
        }

        $now = date('Y-m-d H:i:s');
        $db->table('order_contracts')->where('id', $contractId)->where('order_id', $orderId)->update([
            'status'     => 'signed',
            'signed_by'  => $actorName,
            'signed_at'  => $now,
            'updated_at' => $now,
        ]);

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'contract_signed',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' signed contract: ' . $contract['title']
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_contract')) {
    function order_workspace_delete_contract(int $contractId, int $orderId, string $actorType, ?int $actorId, string $actorName): array
    {
        order_workspace_ensure_schema();

        $db       = db_connect();
        $contract = $db->table('order_contracts')->where('id', $contractId)->where('order_id', $orderId)->get()->getRowArray();
        if (! $contract) {
            return ['ok' => false, 'error' => 'Contract not found.'];
        }

        $db->table('order_contracts')->where('id', $contractId)->where('order_id', $orderId)->delete();

        order_workspace_log(
            $orderId,
            $actorType,
            $actorId,
            $actorName,
            'contract_deleted',
            ($actorType === 'admin' ? 'Admin' : 'Customer') . ' deleted contract: ' . $contract['title']
        );

        return ['ok' => true];
    }
}

if (! function_exists('order_workspace_delete_order_children')) {
    /**
     * Delete every child record (tasks, extras, invoices, milestones, notes, files, etc.)
     * belonging to an order. Used when an order is deleted from admin.
     */
    function order_workspace_delete_order_children(int $orderId): void
    {
        order_workspace_ensure_schema();

        $db = db_connect();

        try {
            $files = $db->table('order_files')->where('order_id', $orderId)->get()->getResultArray();
            foreach ($files as $f) {
                $rel = ltrim((string) ($f['file_path'] ?? ''), '/');
                if ($rel !== '' && str_starts_with($rel, 'uploads/orders/')) {
                    $full = FCPATH . $rel;
                    if (is_file($full)) {
                        @unlink($full);
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'order_workspace_delete_order_children files: ' . $e->getMessage());
        }

        foreach ([
            'order_tasks', 'order_extras', 'order_invoices', 'order_activities',
            'order_milestones', 'order_notes', 'order_files', 'order_feedback',
            'order_timesheets', 'order_payments', 'order_expenses', 'order_contracts',
        ] as $tbl) {
            if ($db->tableExists($tbl)) {
                $db->table($tbl)->where('order_id', $orderId)->delete();
            }
        }

        $dir = FCPATH . 'uploads/orders/' . $orderId;
        if (is_dir($dir)) {
            @array_map('unlink', glob($dir . '/*') ?: []);
            @rmdir($dir);
        }
    }
}
