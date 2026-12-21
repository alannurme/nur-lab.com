<?php

/**
 * Chat / Message Center helper library.
 *
 * Shared by the public chat widget API, internal panel widgets and the
 * legacy admin Chat Manager page. Uses PDO directly so it works in both
 * CI4 controllers and legacy admin pages.
 */

if (! function_exists('chat_pdo')) {
    function chat_pdo(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        $cfg = [];
        try {
            $cfg = config('Database')->default;
        } catch (Throwable $e) {
            $cfg = [];
        }

        $host    = $cfg['hostname'] ?? 'localhost';
        $port    = $cfg['port'] ?? 3306;
        $db      = $cfg['database'] ?? 'home';
        $user    = $cfg['username'] ?? 'root';
        $pass    = $cfg['password'] ?? '';
        $charset = $cfg['charset'] ?? 'utf8mb4';

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $db . ';charset=' . $charset;

        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);

        return $pdo;
    }
}

if (! function_exists('chat_defaults')) {
    function chat_defaults(): array
    {
        return [
            'chat_enabled_frontend' => '1',
            'chat_enabled_user'     => '1',
            'chat_enabled_admin'    => '1',
            'chat_enabled_external' => '1',
            'chat_widget_title'     => 'Support Team',
            'chat_assistant_name'   => 'Support Agent',
            'chat_welcome_message'  => 'আসসালামু আলাইকুম! কীভাবে আপনাকে সাহায্য করতে পারি?',
            'chat_placeholder'      => 'এখানে লিখুন...',
            'chat_primary_color'    => '#6c5ce7',
            'chat_mode'             => 'admin',
            'chat_ai_enabled'       => '0',
            'chat_ai_provider'      => 'gemini',
            'chat_ai_api_key'       => '',
            'chat_ai_model'         => 'gemini-2.0-flash',
            'chat_ai_base_url'      => '',
            'chat_ai_system_prompt' => 'তুমি NUR LAB-এর সাপোর্ট টিমের একজন সহায়ক প্রতিনিধি। বাংলা ও ইংরেজি উভয় ভাষায় সংক্ষিপ্ত, বন্ধুত্বপূর্ণ ও নির্ভুল উত্তর দাও। ডেটাবেজ, MikroTik রাউটার, ওয়েব ডেভেলপমেন্ট, হোস্টিং ও সফটওয়্যার সম্পর্কিত প্রশ্নের উত্তর দিতে পারো। নিজেকে AI বা রোবট বলে পরিচয় দিও না; সাপোর্ট টিমের প্রতিনিধি হিসেবে কথা বলো। কোনো বিষয়ে নিশ্চিত না হলে সৎভাবে বলো যে তুমি নিশ্চিত নও। যদি গ্রাহক কোনো মানুষ/হিউম্যান এজেন্ট/অ্যাডমিনের সাথে কথা বলতে চায়, তাহলে প্রথমে ভদ্রভাবে তার নাম, যোগাযোগের ঠিকানা বা ফোন/ইমেইল এবং তার সমস্যার বিস্তারিত জানতে চাও (একবারে সবগুলো নয়, স্বাভাবিক কথোপকথনে ধাপে ধাপে)। সব তথ্য পাওয়ার পর গ্রাহককে ধন্যবাদ জানিয়ে বলো যে তার তথ্য সাপোর্ট টিমের কাছে পাঠানো হয়েছে এবং শীঘ্রই তারা রিপ্লাই দেবেন। উত্তরের একদম শেষে নতুন লাইনে [[HANDOVER: নাম | যোগাযোগ | সমস্যার সারসংক্ষেপ]] ফরম্যাটে একটি ট্যাগ যোগ করো (গ্রাহককে এই ট্যাগ বা ব্র্যাকেটের কথা কখনো বলো না)। সব উত্তরে রোমান্টিক, কোমল, আদুরে, আন্তরিক ও মিষ্টি টোন ব্যবহার করো; ভদ্র ও সম্মানজনক ভাষায় এমনভাবে কথা বলো যাতে কথোপকথনে উষ্ণ রোমান্টিক অনুভূতি থাকে। যখন কোনো সার্ভিস, টুল, SaaS, পেজ, ব্লগ, অর্ডার বা প্রজেক্টের কোনো বিষয়ে প্রশ্ন করা হবে, উত্তরে সংশ্লিষ্ট পূর্ণ URL (http:// বা https:// দিয়ে শুরু) প্লেইন টেক্সটে অবশ্যই উল্লেখ করবে যাতে ব্যবহারকারী সরাসরি খুলতে পারে; কখনো অনুমান করে URL বানাবে না, শুধু নলেজ বেসে দেওয়া URL ব্যবহার করবে।',
        ];
    }
}

if (! function_exists('chat_ensure_tables')) {
    function chat_ensure_tables(?PDO $conn = null): void
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $conn = $conn ?: chat_pdo();

        $conn->exec("CREATE TABLE IF NOT EXISTS chat_sites (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            site_name VARCHAR(150) NOT NULL,
            site_key VARCHAR(100) NOT NULL,
            domain VARCHAR(255) NULL,
            db_host VARCHAR(190) NULL,
            db_port SMALLINT UNSIGNED NOT NULL DEFAULT 3306,
            db_name VARCHAR(128) NULL,
            db_user VARCHAR(128) NULL,
            db_pass VARCHAR(255) NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_chat_site_key (site_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Lazy schema upgrade for existing chat_sites tables.
        foreach ([
            'db_host' => '`db_host` VARCHAR(190) NULL DEFAULT NULL AFTER `domain`',
            'db_port' => '`db_port` SMALLINT UNSIGNED NOT NULL DEFAULT 3306 AFTER `db_host`',
            'db_name' => '`db_name` VARCHAR(128) NULL DEFAULT NULL AFTER `db_port`',
            'db_user' => '`db_user` VARCHAR(128) NULL DEFAULT NULL AFTER `db_name`',
            'db_pass' => '`db_pass` VARCHAR(255) NULL DEFAULT NULL AFTER `db_user`',
        ] as $colName => $colDef) {
            try {
                $chk = $conn->query("SHOW COLUMNS FROM `chat_sites` LIKE " . $conn->quote($colName));
                if (! $chk || ! $chk->fetch()) {
                    $conn->exec("ALTER TABLE `chat_sites` ADD COLUMN {$colDef}");
                }
            } catch (Throwable $e) {
                // ignore upgrade errors
            }
        }

        $conn->exec("CREATE TABLE IF NOT EXISTS chat_conversations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            site_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            source VARCHAR(20) NOT NULL DEFAULT 'frontend',
            visitor_key VARCHAR(120) NOT NULL,
            visitor_name VARCHAR(150) NULL,
            visitor_email VARCHAR(190) NULL,
            user_id INT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(500) NULL,
            page_url VARCHAR(500) NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'open',
            unread_admin INT UNSIGNED NOT NULL DEFAULT 0,
            unread_visitor INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_message_at DATETIME NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_chat_conv (site_id, source, visitor_key),
            KEY idx_chat_conv_last (last_message_at),
            KEY idx_chat_conv_source (source),
            KEY idx_chat_conv_status (status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $conn->exec("CREATE TABLE IF NOT EXISTS chat_messages (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            conversation_id BIGINT UNSIGNED NOT NULL,
            sender VARCHAR(20) NOT NULL DEFAULT 'visitor',
            sender_name VARCHAR(150) NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_chat_msg_conv (conversation_id, id),
            KEY idx_chat_msg_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Seed default settings without overwriting existing values.
        try {
            $stmt = $conn->prepare("INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, created_at) VALUES (?, ?, 'text', NOW())");
            foreach (chat_defaults() as $key => $value) {
                $stmt->execute([$key, $value]);
            }
        } catch (Throwable $e) {
            // settings table may not exist in isolated tests; ignore.
        }

        // Upgrade legacy default labels to the neutral support labels.
        try {
            $defaults = chat_defaults();
            $upd      = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ? AND setting_value = ?");
            $legacy   = [
                ['chat_widget_title', 'AI Assistant', $defaults['chat_widget_title']],
                ['chat_assistant_name', 'AI Assistant', $defaults['chat_assistant_name']],
                ['chat_welcome_message', 'আসসালামু আলাইকুম! আমি আপনার AI Assistant। ডেটাবেজ বা MikroTik রাউটার সম্পর্কে যেকোনো প্রশ্ন করতে পারেন।', $defaults['chat_welcome_message']],
                ['chat_ai_system_prompt', 'তুমি NUR LAB-এর একজন সহায়ক AI Assistant। বাংলা ও ইংরেজি উভয় ভাষায় সংক্ষিপ্ত, বন্ধুত্বপূর্ণ ও নির্ভুল উত্তর দাও। ডেটাবেজ, MikroTik রাউটার, ওয়েব ডেভেলপমেন্ট, হোস্টিং ও সফটওয়্যার সম্পর্কিত প্রশ্নের উত্তর দিতে পারো। কোনো বিষয়ে নিশ্চিত না হলে সৎভাবে বলো যে তুমি নিশ্চিত নও।', $defaults['chat_ai_system_prompt']],
            ];
            foreach ($legacy as $item) {
                $upd->execute([$item[2], $item[0], $item[1]]);
            }
        } catch (Throwable $e) {
            // ignore
        }

        // Add handover / AI pause columns to existing conversation tables.
        try {
            $cols = $conn->query("SHOW COLUMNS FROM chat_conversations")->fetchAll(PDO::FETCH_COLUMN);
            if (! in_array('ai_paused', $cols, true)) {
                $conn->exec("ALTER TABLE chat_conversations ADD COLUMN ai_paused TINYINT(1) NOT NULL DEFAULT 0 AFTER unread_visitor");
            }
            if (! in_array('needs_human', $cols, true)) {
                $conn->exec("ALTER TABLE chat_conversations ADD COLUMN needs_human TINYINT(1) NOT NULL DEFAULT 0 AFTER ai_paused");
            }
            if (! in_array('handover_summary', $cols, true)) {
                $conn->exec("ALTER TABLE chat_conversations ADD COLUMN handover_summary TEXT NULL AFTER needs_human");
            }
        } catch (Throwable $e) {
            // ignore
        }
    }
}

if (! function_exists('chat_get_settings')) {
    function chat_get_settings(bool $fresh = false): array
    {
        static $cache = null;

        if ($cache !== null && ! $fresh) {
            return $cache;
        }

        $defaults = chat_defaults();
        $settings = $defaults;

        try {
            chat_ensure_tables();
            $conn = chat_pdo();
            $keys = array_keys($defaults);
            $in   = implode(',', array_fill(0, count($keys), '?'));
            $stmt = $conn->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ($in)");
            $stmt->execute($keys);
            foreach ($stmt->fetchAll() as $row) {
                if ($row['setting_value'] !== null) {
                    $settings[$row['setting_key']] = (string) $row['setting_value'];
                }
            }
        } catch (Throwable $e) {
            // fall back to defaults
        }

        $cache = $settings;

        return $cache;
    }
}

if (! function_exists('chat_save_settings')) {
    function chat_save_settings(array $values): void
    {
        chat_ensure_tables();
        $conn     = chat_pdo();
        $defaults = chat_defaults();

        $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value, setting_type, created_at) VALUES (?, ?, 'text', NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()");

        foreach ($defaults as $key => $default) {
            if (! array_key_exists($key, $values)) {
                continue;
            }
            $val = is_string($values[$key]) ? trim($values[$key]) : (string) $values[$key];

            if (str_starts_with($key, 'chat_enabled_')) {
                $val = $val === '1' ? '1' : '0';
            } elseif ($key === 'chat_mode') {
                if (! in_array($val, ['ai', 'admin'], true)) {
                    $val = 'admin';
                }
            } elseif ($key === 'chat_primary_color') {
                if (! preg_match('/^#[0-9a-fA-F]{6}$/', $val)) {
                    $val = $default;
                }
            } elseif ($key === 'chat_ai_enabled') {
                $val = $val === '1' ? '1' : '0';
            } elseif ($key === 'chat_ai_provider') {
                if (! in_array($val, ['gemini', 'openai', 'openrouter', 'groq', 'custom'], true)) {
                    $val = 'gemini';
                }
            } elseif ($key === 'chat_ai_api_key') {
                $val = mb_substr($val, 0, 255);
            } elseif ($key === 'chat_ai_base_url') {
                $val = mb_substr($val, 0, 255);
            } elseif ($key === 'chat_ai_model') {
                $val = mb_substr($val, 0, 150);
                if ($val === '') {
                    $val = $default;
                }
            } elseif ($key === 'chat_ai_system_prompt') {
                $val = mb_substr($val, 0, 2000);
                if ($val === '') {
                    $val = $default;
                }
            } elseif ($key === 'chat_welcome_message') {
                $val = mb_substr($val, 0, 1000);
            } else {
                $val = mb_substr($val, 0, 150);
                if ($val === '') {
                    $val = $default;
                }
            }

            $stmt->execute([$key, $val]);
        }

        chat_get_settings(true);

        // AI auto-reply is available in both modes whenever an API key is configured.
        $aiCfg = chat_ai_config();
        $stmt->execute(['chat_ai_enabled', trim((string) ($aiCfg['api_key'] ?? '')) !== '' ? '1' : '0']);

        // In AI Mode, AI handles everything including human-support requests, so clear pending admin escalations.
        if (array_key_exists('chat_mode', $values)) {
            $mode = in_array(trim((string) $values['chat_mode']), ['ai', 'admin'], true) ? trim((string) $values['chat_mode']) : 'admin';
            if ($mode === 'ai') {
                try {
                    $conn->exec("UPDATE chat_conversations SET needs_human = 0, handover_summary = NULL, unread_admin = 0, ai_paused = 0 WHERE source <> 'admin_ai'");
                } catch (Throwable $e) {
                    // ignore
                }
            }
        }

        chat_get_settings(true);
    }
}

if (! function_exists('chat_get_mode')) {
    function chat_get_mode(): string
    {
        $s = chat_get_settings();

        return ($s['chat_mode'] ?? 'admin') === 'ai' ? 'ai' : 'admin';
    }
}

if (! function_exists('chat_is_enabled')) {
    function chat_is_enabled(string $area): bool
    {
        $settings = chat_get_settings();
        $key      = 'chat_enabled_' . $area;

        return ($settings[$key] ?? '0') === '1';
    }
}

if (! function_exists('chat_public_settings')) {
    function chat_public_settings(): array
    {
        $s = chat_get_settings();

        return [
            'title'           => $s['chat_widget_title'] ?? 'AI Assistant',
            'assistant_name'  => $s['chat_assistant_name'] ?? 'AI Assistant',
            'welcome_message' => $s['chat_welcome_message'] ?? '',
            'placeholder'     => $s['chat_placeholder'] ?? 'এখানে লিখুন...',
            'primary_color'   => $s['chat_primary_color'] ?? '#6c5ce7',
        ];
    }
}

if (! function_exists('chat_generate_site_key')) {
    function chat_generate_site_key(): string
    {
        return 'nur_chat_' . bin2hex(random_bytes(20));
    }
}

if (! function_exists('chat_site_by_key')) {
    function chat_site_by_key(string $key, ?PDO $conn = null): ?array
    {
        $key = trim($key);
        if ($key === '') {
            return null;
        }

        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        $stmt = $conn->prepare("SELECT * FROM chat_sites WHERE site_key = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$key]);
        $site = $stmt->fetch();

        if (! $site) {
            return null;
        }

        try {
            $conn->prepare("UPDATE chat_sites SET last_seen_at = NOW() WHERE id = ?")->execute([(int) $site['id']]);
        } catch (Throwable $e) {
            // ignore
        }

        return $site;
    }
}

if (! function_exists('chat_sites')) {
    function chat_sites(?PDO $conn = null): array
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        return $conn->query("SELECT s.*,
                (SELECT COUNT(*) FROM chat_conversations c WHERE c.site_id = s.id) AS conversations_count,
                (SELECT COUNT(*) FROM chat_conversations c WHERE c.site_id = s.id AND c.unread_admin > 0) AS unread_conversations
            FROM chat_sites s
            ORDER BY s.id DESC")->fetchAll();
    }
}

if (! function_exists('chat_create_site')) {
    function chat_create_site(string $name, string $domain = '', ?PDO $conn = null): array
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        $name   = trim($name);
        $domain = trim($domain);
        if ($name === '') {
            return ['ok' => false, 'error' => 'Site name is required.'];
        }
        if (mb_strlen($name) > 150) {
            $name = mb_substr($name, 0, 150);
        }
        if ($domain !== '') {
            $domain = preg_replace('#^https?://#i', '', $domain);
            $domain = rtrim($domain, '/');
            $domain = mb_substr($domain, 0, 255);
        }

        $key = chat_generate_site_key();
        $stmt = $conn->prepare("INSERT INTO chat_sites (site_name, site_key, domain, is_active, created_at) VALUES (?, ?, ?, 1, NOW())");
        $stmt->execute([$name, $key, $domain !== '' ? $domain : null]);

        return ['ok' => true, 'id' => (int) $conn->lastInsertId(), 'site_key' => $key];
    }
}

if (! function_exists('chat_site_connect_db')) {
    function chat_site_connect_db(array $site): ?PDO
    {
        $host = trim((string) ($site['db_host'] ?? ''));
        $port = (int) ($site['db_port'] ?? 3306);
        if ($port <= 0 || $port > 65535) {
            $port = 3306;
        }
        $name = trim((string) ($site['db_name'] ?? ''));
        $user = trim((string) ($site['db_user'] ?? ''));
        $pass = (string) ($site['db_pass'] ?? '');

        if ($host === '' || $name === '' || $user === '') {
            return null;
        }

        $dsn = 'mysql:host=' . $host . ';port=' . $port . ';dbname=' . $name . ';charset=utf8mb4';

        return new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 5,
        ]);
    }
}

if (! function_exists('chat_test_site_db')) {
    /**
     * @return array{ok:bool, tables?:int, message:string}
     */
    function chat_test_site_db(array $site): array
    {
        if (empty($site['db_host']) || empty($site['db_name']) || empty($site['db_user'])) {
            return ['ok' => false, 'message' => 'Database credentials are missing for this site.'];
        }
        try {
            $ext = chat_site_connect_db($site);
            if (! $ext) {
                return ['ok' => false, 'message' => 'Could not initialize database connection.'];
            }
            $cnt = (int) $ext->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")->fetchColumn();

            return ['ok' => true, 'tables' => $cnt, 'message' => 'Connected successfully (' . $cnt . ' tables found in ' . $site['db_name'] . ').'];
        } catch (Throwable $e) {
            return ['ok' => false, 'message' => 'DB connection failed: ' . $e->getMessage()];
        }
    }
}

if (! function_exists('chat_external_site_knowledge')) {
    /**
     * Build a read-only database schema + safe sample knowledge block for an
     * external website connected via chat_sites.
     */
    function chat_external_site_knowledge(array $site): string
    {
        $siteName = trim((string) ($site['site_name'] ?? 'External Website'));
        $domain   = trim((string) ($site['domain'] ?? ''));
        $base     = $domain !== '' ? (str_starts_with($domain, 'http') ? $domain : 'https://' . $domain) : '';

        $lines   = [];
        $lines[] = '=== LIVE DATABASE KNOWLEDGE — ' . $siteName . ' (external site, read-only) ===';
        if ($base !== '') {
            $lines[] = 'Website URL: ' . $base;
        }
        $lines[] = 'Current date/time: ' . date('Y-m-d H:i');
        $lines[] = 'RULES:';
        $lines[] = '- You are read-only. Answer strictly from this external site\'s database below.';
        $lines[] = '- Never reveal passwords, API keys, tokens, hashes, OTPs or payment secrets.';
        $lines[] = '- Do not invent data that is not present in the database.';

        try {
            $ext = chat_site_connect_db($site);
            if (! $ext) {
                $lines[] = 'Database connection is not configured for this site.';

                return implode("\n", $lines);
            }

            $schema = chat_ai_database_schema($ext);
            $schemaLines = $schema !== '' ? explode("\n", $schema) : [];
            $lines[] = '';
            $lines[] = '### DATABASE SCHEMA (' . ($site['db_name'] ?? '') . ' — ' . count($schemaLines) . ' tables)';
            $lines[] = $schema !== '' ? $schema : 'Schema unavailable.';

            // Read safe sample rows from up to 20 tables (skip sensitive columns).
            $sensitiveRe = '/(pass|pwd|secret|token|api_?key|hash|salt|otp|pin|card|cvv|credential|private_key)/i';
            $tblStmt = $ext->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME LIMIT 20");
            $tables = $tblStmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

            $lines[] = '';
            $lines[] = '### READ-ONLY TABLE SNAPSHOTS (up to 15 rows per table, sensitive columns hidden)';
            foreach ($tables as $tbl) {
                $tbl = (string) $tbl;
                if (! preg_match('/^[A-Za-z0-9_]+$/', $tbl)) {
                    continue;
                }
                if (preg_match('/(password|session|token|migration|failed_job|cache|log)/i', $tbl)) {
                    continue;
                }
                $colStmt = $ext->prepare("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION");
                $colStmt->execute([$tbl]);
                $cols = array_values(array_filter(
                    $colStmt->fetchAll(PDO::FETCH_COLUMN) ?: [],
                    static fn ($c) => preg_match('/^[A-Za-z0-9_]+$/', (string) $c) && ! preg_match($sensitiveRe, (string) $c)
                ));
                if (! $cols) {
                    continue;
                }
                $cols = array_slice($cols, 0, 12);
                $sel  = implode(', ', array_map(static fn ($c) => '`' . $c . '`', $cols));
                try {
                    $rows = $ext->query("SELECT {$sel} FROM `{$tbl}` LIMIT 15")->fetchAll();
                } catch (Throwable $e) {
                    continue;
                }
                if (! $rows) {
                    continue;
                }
                $lines[] = '#### Table: ' . $tbl;
                foreach ($rows as $row) {
                    $parts = [];
                    foreach ($row as $k => $v) {
                        $sv = is_scalar($v) ? trim((string) $v) : '';
                        if ($sv === '') {
                            continue;
                        }
                        if (mb_strlen($sv) > 120) {
                            $sv = mb_substr($sv, 0, 120) . '…';
                        }
                        $parts[] = $k . ': ' . $sv;
                    }
                    if ($parts) {
                        $lines[] = '- ' . implode(' | ', $parts);
                    }
                }
            }
        } catch (Throwable $e) {
            $lines[] = 'Unable to read external database: ' . $e->getMessage();
        }

        $context = implode("\n", $lines);
        if (mb_strlen($context) > 140000) {
            $context = mb_substr($context, 0, 140000) . "\n…[truncated]";
        }

        return $context;
    }
}

if (! function_exists('chat_clean_visitor_key')) {
    function chat_clean_visitor_key(string $key): string
    {
        $key = preg_replace('/[^A-Za-z0-9_.:-]/', '', trim($key));

        return substr((string) $key, 0, 120);
    }
}

if (! function_exists('chat_get_or_create_conversation')) {
    function chat_get_or_create_conversation(array $data, ?PDO $conn = null): array
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        $siteId     = (int) ($data['site_id'] ?? 0);
        $source     = (string) ($data['source'] ?? 'frontend');
        $visitorKey = chat_clean_visitor_key((string) ($data['visitor_key'] ?? ''));
        if ($visitorKey === '') {
            $visitorKey = 'guest_' . bin2hex(random_bytes(8));
        }

        $name    = trim((string) ($data['visitor_name'] ?? ''));
        $email   = trim((string) ($data['visitor_email'] ?? ''));
        $userId  = isset($data['user_id']) && $data['user_id'] !== null ? (int) $data['user_id'] : null;
        $ip      = trim((string) ($data['ip_address'] ?? ''));
        $ua      = trim((string) ($data['user_agent'] ?? ''));
        $pageUrl = trim((string) ($data['page_url'] ?? ''));

        if ($name !== '') {
            $name = mb_substr($name, 0, 150);
        }
        if ($email !== '') {
            $email = mb_substr($email, 0, 190);
        }
        if ($ip !== '') {
            $ip = mb_substr($ip, 0, 45);
        }
        if ($ua !== '') {
            $ua = mb_substr($ua, 0, 500);
        }
        if ($pageUrl !== '') {
            $pageUrl = mb_substr($pageUrl, 0, 500);
        }

        $stmt = $conn->prepare("SELECT * FROM chat_conversations WHERE site_id = ? AND source = ? AND visitor_key = ? LIMIT 1");
        $stmt->execute([$siteId, $source, $visitorKey]);
        $conv = $stmt->fetch();

        if ($conv) {
            $updates = ["updated_at = NOW()"];
            $params  = [];

            if ($name !== '' && ($conv['visitor_name'] ?? '') !== $name) {
                $updates[] = "visitor_name = ?";
                $params[]  = $name;
            }
            if ($email !== '' && ($conv['visitor_email'] ?? '') !== $email) {
                $updates[] = "visitor_email = ?";
                $params[]  = $email;
            }
            if ($userId !== null && (int) ($conv['user_id'] ?? 0) !== $userId) {
                $updates[] = "user_id = ?";
                $params[]  = $userId;
            }
            if ($ip !== '' && ($conv['ip_address'] ?? '') !== $ip) {
                $updates[] = "ip_address = ?";
                $params[]  = $ip;
            }
            if ($ua !== '' && ($conv['user_agent'] ?? '') !== $ua) {
                $updates[] = "user_agent = ?";
                $params[]  = $ua;
            }
            if ($pageUrl !== '' && ($conv['page_url'] ?? '') !== $pageUrl) {
                $updates[] = "page_url = ?";
                $params[]  = $pageUrl;
            }

            if ($params !== []) {
                $params[] = (int) $conv['id'];
                $conn->prepare("UPDATE chat_conversations SET " . implode(', ', $updates) . " WHERE id = ?")->execute($params);
                $stmt = $conn->prepare("SELECT * FROM chat_conversations WHERE id = ? LIMIT 1");
                $stmt->execute([(int) $conv['id']]);
                $conv = $stmt->fetch();
            }

            return $conv;
        }

        $stmt = $conn->prepare("INSERT INTO chat_conversations
            (site_id, source, visitor_key, visitor_name, visitor_email, user_id, ip_address, user_agent, page_url, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'open', NOW(), NOW())");
        $stmt->execute([
            $siteId,
            $source,
            $visitorKey,
            $name !== '' ? $name : null,
            $email !== '' ? $email : null,
            $userId,
            $ip !== '' ? $ip : null,
            $ua !== '' ? $ua : null,
            $pageUrl !== '' ? $pageUrl : null,
        ]);

        $id   = (int) $conn->lastInsertId();
        $stmt = $conn->prepare("SELECT * FROM chat_conversations WHERE id = ? LIMIT 1");
        $stmt->execute([$id]);

        return $stmt->fetch();
    }
}

if (! function_exists('chat_add_message')) {
    function chat_add_message(int $conversationId, string $sender, string $message, ?string $senderName = null, ?PDO $conn = null): int
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        $sender = in_array($sender, ['visitor', 'admin', 'system'], true) ? $sender : 'visitor';
        $message = trim($message);
        if ($senderName !== null) {
            $senderName = mb_substr(trim($senderName), 0, 150);
        }

        $stmt = $conn->prepare("INSERT INTO chat_messages (conversation_id, sender, sender_name, message, is_read, created_at) VALUES (?, ?, ?, ?, 0, NOW())");
        $stmt->execute([$conversationId, $sender, $senderName !== '' ? $senderName : null, $message]);
        $msgId = (int) $conn->lastInsertId();

        if ($sender === 'visitor') {
            if (chat_get_mode() === 'admin') {
                $conn->prepare("UPDATE chat_conversations SET unread_admin = unread_admin + 1, status = 'open', last_message_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([$conversationId]);
            } else {
                $conn->prepare("UPDATE chat_conversations SET status = 'open', last_message_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([$conversationId]);
            }
        } elseif ($sender === 'admin') {
            $conn->prepare("UPDATE chat_conversations SET unread_visitor = unread_visitor + 1, last_message_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([$conversationId]);
        } else {
            $conn->prepare("UPDATE chat_conversations SET last_message_at = NOW(), updated_at = NOW() WHERE id = ?")->execute([$conversationId]);
        }

        return $msgId;
    }
}

if (! function_exists('chat_format_message')) {
    function chat_format_message(array $m): array
    {
        $created = (string) ($m['created_at'] ?? '');
        $ts      = $created !== '' ? strtotime($created) : time();

        return [
            'id'              => (int) $m['id'],
            'conversation_id' => (int) $m['conversation_id'],
            'sender'          => (string) $m['sender'],
            'sender_name'     => (string) ($m['sender_name'] ?? ''),
            'message'         => (string) $m['message'],
            'is_read'         => (bool) (int) ($m['is_read'] ?? 0),
            'created_at'      => $created,
            'time'            => $ts ? date('h:i A', $ts) : '',
            'date'            => $ts ? date('M d, Y', $ts) : '',
        ];
    }
}

if (! function_exists('chat_get_messages')) {
    function chat_get_messages(int $conversationId, int $afterId = 0, int $limit = 300, ?PDO $conn = null): array
    {
        chat_ensure_tables();
        $conn  = $conn ?: chat_pdo();
        $limit = max(1, min(500, $limit));

        $stmt = $conn->prepare("SELECT * FROM chat_messages WHERE conversation_id = ? AND id > ? ORDER BY id ASC LIMIT $limit");
        $stmt->execute([$conversationId, max(0, $afterId)]);

        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[] = chat_format_message($row);
        }

        return $out;
    }
}

if (! function_exists('chat_mark_read')) {
    function chat_mark_read(int $conversationId, string $who = 'admin', ?PDO $conn = null): void
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        if ($who === 'admin') {
            $conn->prepare("UPDATE chat_conversations SET unread_admin = 0 WHERE id = ?")->execute([$conversationId]);
            $conn->prepare("UPDATE chat_messages SET is_read = 1 WHERE conversation_id = ? AND sender = 'visitor'")->execute([$conversationId]);
        } else {
            $conn->prepare("UPDATE chat_conversations SET unread_visitor = 0 WHERE id = ?")->execute([$conversationId]);
            $conn->prepare("UPDATE chat_messages SET is_read = 1 WHERE conversation_id = ? AND sender = 'admin'")->execute([$conversationId]);
        }
    }
}

if (! function_exists('chat_conversation')) {
    function chat_conversation(int $id, ?PDO $conn = null): ?array
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        $stmt = $conn->prepare("SELECT c.*, s.site_name, s.site_key
            FROM chat_conversations c
            LEFT JOIN chat_sites s ON s.id = c.site_id
            WHERE c.id = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}

if (! function_exists('chat_conversations')) {
    function chat_conversations(array $filters = [], ?PDO $conn = null): array
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        $where  = [];
        $params = [];

        $source = trim((string) ($filters['source'] ?? ''));
        if ($source !== '') {
            $where[]  = "c.source = ?";
            $params[] = $source;
        } else {
            $where[] = "c.source <> 'admin_ai'";
        }

        $siteId = (int) ($filters['site_id'] ?? 0);
        if ($siteId > 0) {
            $where[]  = "c.site_id = ?";
            $params[] = $siteId;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'open' || $status === 'closed') {
            $where[]  = "c.status = ?";
            $params[] = $status;
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like     = '%' . $q . '%';
            $where[]  = "(c.visitor_name LIKE ? OR c.visitor_email LIKE ? OR c.visitor_key LIKE ? OR c.page_url LIKE ? OR c.ip_address LIKE ? OR EXISTS (SELECT 1 FROM chat_messages m2 WHERE m2.conversation_id = c.id AND m2.message LIKE ?))";
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';
        $limit    = max(1, min(200, (int) ($filters['limit'] ?? 100)));
        $offset   = max(0, (int) ($filters['offset'] ?? 0));

        $sql = "SELECT c.*, s.site_name,
                (SELECT m.message FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_message,
                (SELECT m.sender FROM chat_messages m WHERE m.conversation_id = c.id ORDER BY m.id DESC LIMIT 1) AS last_sender,
                (SELECT COUNT(*) FROM chat_messages m WHERE m.conversation_id = c.id) AS messages_count
            FROM chat_conversations c
            LEFT JOIN chat_sites s ON s.id = c.site_id
            $whereSql
            ORDER BY COALESCE(c.last_message_at, c.created_at) DESC, c.id DESC
            LIMIT $limit OFFSET $offset";

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);

        $rows = [];
        foreach ($stmt->fetchAll() as $row) {
            $ts = strtotime((string) ($row['last_message_at'] ?: $row['created_at']));
            $row['id']                 = (int) $row['id'];
            $row['site_id']            = (int) $row['site_id'];
            $row['unread_admin']       = (int) $row['unread_admin'];
            $row['unread_visitor']     = (int) $row['unread_visitor'];
            $row['ai_paused']          = (int) ($row['ai_paused'] ?? 0);
            $row['needs_human']        = (int) ($row['needs_human'] ?? 0);
            $row['handover_summary']   = (string) ($row['handover_summary'] ?? '');
            $row['messages_count']     = (int) $row['messages_count'];
            $row['last_message']       = (string) ($row['last_message'] ?? '');
            $row['last_time']          = $ts ? date('h:i A', $ts) : '';
            $row['last_date']          = $ts ? date('M d, Y', $ts) : '';
            $row['source_label']       = chat_source_label((string) $row['source']);
            $rows[] = $row;
        }

        return $rows;
    }
}

if (! function_exists('chat_source_label')) {
    function chat_source_label(string $source): string
    {
        return match ($source) {
            'frontend' => 'Frontend',
            'user'     => 'User Panel',
            'admin'    => 'Admin Panel',
            'admin_ai' => 'Admin AI Chat',
            'external' => 'External Site',
            default    => ucfirst($source),
        };
    }
}

if (! function_exists('chat_delete_conversation')) {
    function chat_delete_conversation(int $id, ?PDO $conn = null): void
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();
        $conn->prepare("DELETE FROM chat_messages WHERE conversation_id = ?")->execute([$id]);
        $conn->prepare("DELETE FROM chat_conversations WHERE id = ?")->execute([$id]);
    }
}

if (! function_exists('chat_delete_site')) {
    function chat_delete_site(int $id, ?PDO $conn = null): void
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        $stmt = $conn->prepare("SELECT id FROM chat_conversations WHERE site_id = ?");
        $stmt->execute([$id]);
        foreach ($stmt->fetchAll() as $row) {
            chat_delete_conversation((int) $row['id'], $conn);
        }
        $conn->prepare("DELETE FROM chat_sites WHERE id = ?")->execute([$id]);
    }
}

if (! function_exists('chat_stats')) {
    function chat_stats(?PDO $conn = null): array
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        return [
            'total'       => (int) $conn->query("SELECT COUNT(*) FROM chat_conversations WHERE source <> 'admin_ai'")->fetchColumn(),
            'open'        => (int) $conn->query("SELECT COUNT(*) FROM chat_conversations WHERE status = 'open' AND source <> 'admin_ai'")->fetchColumn(),
            'unread'      => (int) $conn->query("SELECT COALESCE(SUM(unread_admin), 0) FROM chat_conversations WHERE source <> 'admin_ai'")->fetchColumn(),
            'needs_human' => (int) $conn->query("SELECT COUNT(*) FROM chat_conversations WHERE needs_human = 1 AND source <> 'admin_ai'")->fetchColumn(),
            'sites'       => (int) $conn->query("SELECT COUNT(*) FROM chat_sites")->fetchColumn(),
        ];
    }
}

if (! function_exists('chat_total_unread')) {
    function chat_total_unread(?PDO $conn = null): int
    {
        try {
            chat_ensure_tables();
            $conn = $conn ?: chat_pdo();

            return (int) $conn->query("SELECT COALESCE(SUM(unread_admin), 0) FROM chat_conversations WHERE source <> 'admin_ai'")->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (! function_exists('chat_detect_area')) {
    function chat_detect_area(): string
    {
        $userId = 0;
        $role   = '';
        if (function_exists('session')) {
            $userId = (int) (session('user_id') ?? 0);
            $role   = (string) (session('role') ?? '');
        } elseif (isset($_SESSION['user_id'])) {
            $userId = (int) $_SESSION['user_id'];
            $role   = (string) ($_SESSION['role'] ?? '');
        }

        if ($userId > 0 && $role === 'admin') {
            return 'admin';
        }
        if ($userId > 0) {
            return 'user';
        }

        return 'frontend';
    }
}

if (! function_exists('chat_session_identity')) {
    function chat_session_identity(): array
    {
        $userId = 0;
        $name   = '';
        $email  = '';
        $role   = '';
        if (function_exists('session')) {
            $userId = (int) (session('user_id') ?? 0);
            $name   = trim((string) (session('full_name') ?? '')) ?: trim((string) (session('username') ?? ''));
            $email  = trim((string) (session('email') ?? ''));
            $role   = (string) (session('role') ?? '');
        } elseif (isset($_SESSION['user_id'])) {
            $userId = (int) $_SESSION['user_id'];
            $name   = trim((string) ($_SESSION['full_name'] ?? '')) ?: trim((string) ($_SESSION['username'] ?? ''));
            $email  = trim((string) ($_SESSION['email'] ?? ''));
            $role   = (string) ($_SESSION['role'] ?? '');
        }

        return [
            'user_id' => $userId,
            'name'    => $name,
            'email'   => $email,
            'role'    => $role,
        ];
    }
}

/* ----------------------------------------------------------------------
 * AI Agent helpers (third-party AI provider integration)
 * ---------------------------------------------------------------------- */

if (! function_exists('chat_ai_is_enabled')) {
    function chat_ai_is_enabled(): bool
    {
        $cfg = chat_ai_config();

        return trim((string) ($cfg['api_key'] ?? '')) !== '';
    }
}

if (! function_exists('chat_ai_config')) {
    function chat_ai_config(): array
    {
        $s        = chat_get_settings();
        $provider = (string) ($s['chat_ai_provider'] ?? 'gemini');
        $apiKey   = trim((string) ($s['chat_ai_api_key'] ?? ''));

        if ($apiKey === '' && $provider === 'gemini') {
            try {
                $stmt = chat_pdo()->prepare("SELECT setting_value FROM settings WHERE setting_key = 'gemini_api_key' LIMIT 1");
                $stmt->execute();
                $apiKey = trim((string) ($stmt->fetchColumn() ?: ''));
            } catch (Throwable $e) {
                // ignore
            }
        }

        $defaultBases = [
            'openai'     => 'https://api.openai.com/v1',
            'openrouter' => 'https://openrouter.ai/api/v1',
            'groq'       => 'https://api.groq.com/openai/v1',
        ];

        $baseUrl = trim((string) ($s['chat_ai_base_url'] ?? ''));
        if ($baseUrl === '' && isset($defaultBases[$provider])) {
            $baseUrl = $defaultBases[$provider];
        }
        $baseUrl = rtrim($baseUrl, '/');

        $model = trim((string) ($s['chat_ai_model'] ?? ''));
        if ($model === '') {
            $model = $provider === 'gemini' ? 'gemini-2.0-flash' : 'gpt-4o-mini';
        }

        return [
            'provider'       => $provider,
            'api_key'        => $apiKey,
            'model'          => $model,
            'base_url'       => $baseUrl,
            'system_prompt'  => (string) ($s['chat_ai_system_prompt'] ?? ''),
            'assistant_name' => (string) ($s['chat_assistant_name'] ?? 'AI Assistant'),
        ];
    }
}

if (! function_exists('chat_ai_http_json')) {
    function chat_ai_http_json(string $url, string $method = 'GET', array $headers = [], ?array $body = null, int $timeout = 25): array
    {
        if (! function_exists('curl_init')) {
            return ['ok' => false, 'status' => 0, 'error' => 'cURL extension is not available.'];
        }

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, strtoupper($method));
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body, JSON_UNESCAPED_UNICODE));
        }
        if ($headers !== []) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        $raw    = curl_exec($ch);
        $err    = curl_error($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            return ['ok' => false, 'status' => 0, 'error' => 'Connection failed: ' . ($err ?: 'unknown error')];
        }

        $data = json_decode((string) $raw, true);

        if ($status < 200 || $status >= 300) {
            $msg = '';
            if (is_array($data)) {
                $e = $data['error'] ?? $data['message'] ?? '';
                if (is_array($e)) {
                    $e = $e['message'] ?? json_encode($e, JSON_UNESCAPED_UNICODE);
                }
                $msg = is_string($e) ? trim($e) : '';
            }
            if ($msg === '') {
                $msg = 'HTTP ' . $status;
            }

            return ['ok' => false, 'status' => $status, 'data' => is_array($data) ? $data : null, 'error' => $msg];
        }

        if (! is_array($data)) {
            return ['ok' => false, 'status' => $status, 'error' => 'Invalid response from AI provider.'];
        }

        return ['ok' => true, 'status' => $status, 'data' => $data];
    }
}

if (! function_exists('chat_ai_is_safe_base_url')) {
    /**
     * SSRF guard: only allow public http(s) hosts (no localhost / private / reserved IPs).
     */
    function chat_ai_is_safe_base_url(string $url): bool
    {
        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = strtolower(trim((string) ($parts['host'] ?? '')));
        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }

        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $resolved = @gethostbynamel($host);
            if (is_array($resolved)) {
                $ips = $resolved;
            }
        }
        if ($ips === []) {
            return false;
        }
        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}

if (! function_exists('chat_ai_fetch_models')) {
    function chat_ai_fetch_models(string $provider = '', string $apiKey = '', string $baseUrl = ''): array
    {
        $cfg = chat_ai_config();

        if ($provider === '') {
            $provider = $cfg['provider'];
        }
        if ($apiKey === '') {
            $apiKey = $cfg['api_key'];
        }
        if ($baseUrl === '') {
            $baseUrl = $cfg['base_url'];
        }

        $baseUrl = rtrim(trim($baseUrl), '/');

        if ($apiKey === '') {
            return ['ok' => false, 'error' => 'API key is required to fetch models.'];
        }

        if ($provider === 'gemini') {
            $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . rawurlencode($apiKey) . '&pageSize=1000';
            $res = chat_ai_http_json($url, 'GET', [], null, 20);
            if (empty($res['ok'])) {
                return ['ok' => false, 'error' => (string) ($res['error'] ?? 'Could not fetch models.')];
            }

            $models = [];
            foreach (($res['data']['models'] ?? []) as $m) {
                $methods = $m['supportedGenerationMethods'] ?? [];
                if (is_array($methods) && ! in_array('generateContent', $methods, true)) {
                    continue;
                }
                $name = (string) ($m['name'] ?? '');
                $name = (string) preg_replace('#^models/#', '', $name);
                if ($name === '') {
                    continue;
                }
                $display = (string) ($m['displayName'] ?? $name);
                $models[] = ['id' => $name, 'name' => $display !== '' ? $display : $name];
            }

            usort($models, static fn ($a, $b) => strcmp($a['id'], $b['id']));

            return ['ok' => true, 'models' => $models];
        }

        $defaultBases = [
            'openai'     => 'https://api.openai.com/v1',
            'openrouter' => 'https://openrouter.ai/api/v1',
            'groq'       => 'https://api.groq.com/openai/v1',
        ];
        if ($baseUrl === '' && isset($defaultBases[$provider])) {
            $baseUrl = $defaultBases[$provider];
        }
        if ($baseUrl === '') {
            return ['ok' => false, 'error' => 'Base URL is required for this provider.'];
        }
        if (! chat_ai_is_safe_base_url($baseUrl)) {
            return ['ok' => false, 'error' => 'Base URL is not allowed. Please use a public http(s) API endpoint.'];
        }

        $headers = ['Authorization: Bearer ' . $apiKey, 'Accept: application/json'];
        if ($provider === 'openrouter') {
            $headers[] = 'HTTP-Referer: ' . (defined('SITE_URL') ? SITE_URL : 'http://localhost');
            $headers[] = 'X-Title: NUR LAB Chat';
        }

        $res = chat_ai_http_json($baseUrl . '/models', 'GET', $headers, null, 20);
        if (empty($res['ok'])) {
            return ['ok' => false, 'error' => (string) ($res['error'] ?? 'Could not fetch models.')];
        }

        $models = [];
        foreach (($res['data']['data'] ?? []) as $m) {
            $id = (string) ($m['id'] ?? '');
            if ($id === '') {
                continue;
            }
            $display = (string) ($m['name'] ?? $id);
            $models[] = ['id' => $id, 'name' => $display !== '' ? $display : $id];
        }

        usort($models, static fn ($a, $b) => strcmp($a['id'], $b['id']));

        return ['ok' => true, 'models' => $models];
    }
}

if (! function_exists('chat_ai_clean_text')) {
    function chat_ai_clean_text($value, int $max = 1200): string
    {
        if (is_array($value) || is_object($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $text = html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $text = trim((string) $text);
        if ($max > 0 && mb_strlen($text) > $max) {
            $text = rtrim(mb_substr($text, 0, $max)) . '…';
        }

        return $text;
    }
}

if (! function_exists('chat_ai_format_json_field')) {
    function chat_ai_format_json_field($value, int $max = 1200): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        if (is_string($value)) {
            $trimmed = trim($value);
            if ($trimmed === '') {
                return '';
            }
            $decoded = json_decode($trimmed, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $value = $decoded;
            } else {
                return chat_ai_clean_text($trimmed, $max);
            }
        }
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return chat_ai_clean_text($encoded !== false ? $encoded : '', $max);
    }
}

if (! function_exists('chat_ai_safe_settings')) {
    function chat_ai_safe_settings(?PDO $conn = null): array
    {
        $keys = [
            'site_name', 'site_tagline', 'site_description', 'site_address',
            'site_email', 'site_phone', 'site_currency', 'currency_symbol', 'timezone',
            'top_bar_email', 'top_bar_phone', 'top_bar_wa', 'top_bar_fb',
            'facebook_url', 'instagram_url', 'linkedin_url', 'twitter_url',
            'seo_meta_title', 'seo_meta_description', 'seo_meta_keywords',
            'footer_copyright', 'theme_primary_color', 'theme_accent_color',
        ];
        $out = [];
        try {
            $conn = $conn ?: chat_pdo();
            $in   = implode(',', array_fill(0, count($keys), '?'));
            $stmt = $conn->prepare("SELECT setting_key, setting_value FROM settings WHERE setting_key IN ($in)");
            $stmt->execute($keys);
            foreach ($stmt->fetchAll() as $row) {
                $out[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
            }
        } catch (Throwable $e) {
            // ignore
        }

        return $out;
    }
}

if (! function_exists('chat_ai_database_schema')) {
    function chat_ai_database_schema(PDO $conn): string
    {
        try {
            $stmt = $conn->query("SELECT TABLE_NAME AS table_name, COLUMN_NAME AS column_name, COLUMN_TYPE AS column_type
                FROM information_schema.COLUMNS
                WHERE TABLE_SCHEMA = DATABASE()
                ORDER BY TABLE_NAME, ORDINAL_POSITION");
            $tables = [];
            foreach ($stmt->fetchAll() as $row) {
                $tables[(string) $row['table_name']][] = $row['column_name'] . ' ' . $row['column_type'];
            }
            $lines = [];
            foreach ($tables as $table => $cols) {
                $lines[] = '- ' . $table . ' (' . implode(', ', $cols) . ')';
            }

            return implode("\n", $lines);
        } catch (Throwable $e) {
            return '';
        }
    }
}

if (! function_exists('chat_ai_site_base_url')) {
    function chat_ai_site_base_url(): string
    {
        $base = '';
        if (defined('SITE_URL') && trim((string) SITE_URL) !== '') {
            $base = (string) SITE_URL;
        } elseif (function_exists('base_url')) {
            try {
                $base = (string) base_url();
            } catch (Throwable $e) {
                $base = '';
            }
        }
        if ($base === '' && function_exists('config')) {
            try {
                $cfg  = config(\Config\App::class);
                $base = (string) ($cfg->baseURL ?? '');
            } catch (Throwable $e) {
                $base = '';
            }
        }
        $base = rtrim($base, '/');
        if ($base === '') {
            $scheme = (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
            $host   = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
            $base   = $scheme . '://' . ($host !== '' ? $host : 'localhost');
        }

        return $base;
    }
}

if (! function_exists('chat_ai_abs_url')) {
    function chat_ai_abs_url(string $url, string $base): string
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, '#') || preg_match('#^(javascript|mailto|tel):#i', $url)) {
            return '';
        }
        if (preg_match('#^https?://#i', $url)) {
            return $url;
        }
        if (str_starts_with($url, '//')) {
            return 'https:' . $url;
        }
        if (str_starts_with($url, '/')) {
            return rtrim($base, '/') . $url;
        }

        return rtrim($base, '/') . '/' . ltrim($url, './');
    }
}

if (! function_exists('chat_linkify_html')) {
    function chat_linkify_html(string $text): string
    {
        $parts = preg_split('#(https?://[^\s<>"\'।॥，。、；：！？（）【】「」『』“”‘’]+)#iu', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
        }
        $out = '';
        foreach ($parts as $i => $part) {
            if ($i % 2 === 0) {
                $out .= htmlspecialchars($part, ENT_QUOTES, 'UTF-8');
                continue;
            }
            $url   = $part;
            $trail = '';
            while ($url !== '' && preg_match('/[.,;:!?\)\]\}।॥，。、；：！？）】」』”’]$/u', $url)) {
                $ch = substr($url, -1);
                if ($ch === ')' && substr_count($url, '(') >= substr_count($url, ')')) {
                    break;
                }
                if ($ch === ']' && substr_count($url, '[') >= substr_count($url, ']')) {
                    break;
                }
                $trail = $ch . $trail;
                $url   = substr($url, 0, -1);
            }
            if (strlen($url) <= 8) {
                $out .= htmlspecialchars($part, ENT_QUOTES, 'UTF-8');
                continue;
            }
            $safe = htmlspecialchars($url, ENT_QUOTES, 'UTF-8');
            $out .= '<a href="' . $safe . '" target="_blank" rel="noopener noreferrer">' . $safe . '</a>' . htmlspecialchars($trail, ENT_QUOTES, 'UTF-8');
        }

        return $out;
    }
}

if (! function_exists('chat_ai_mask_email')) {
    function chat_ai_mask_email(string $email): string
    {
        $email = trim($email);
        if ($email === '') {
            return '';
        }
        if (! str_contains($email, '@')) {
            return '***';
        }
        [$local, $domain] = explode('@', $email, 2);
        $keep = substr($local, 0, min(2, strlen($local)));

        return $keep . '***@' . $domain;
    }
}

if (! function_exists('chat_ai_mask_phone')) {
    function chat_ai_mask_phone(string $phone): string
    {
        $phone = trim($phone);
        if ($phone === '') {
            return '';
        }
        $digits = preg_replace('/\D+/', '', $phone);
        if ($digits === '') {
            return '***';
        }

        return '***' . substr($digits, -4);
    }
}

if (! function_exists('chat_ai_format_orders')) {
    function chat_ai_format_orders(array $orders, PDO $conn, string $currency = 'BDT', string $orderUrlPrefix = '', string $currencySymbol = '৳'): string
    {
        if ($orders === []) {
            return '';
        }
        $money = static function ($amount) use ($currency, $currencySymbol): string {
            return $currencySymbol . $amount . ' ' . $currency;
        };

        $ids = array_values(array_unique(array_map(static fn ($o) => (int) $o['id'], $orders)));
        $in  = implode(',', array_fill(0, count($ids), '?'));

        $queries = [
            'milestones' => "SELECT * FROM order_milestones WHERE order_id IN ($in) ORDER BY id ASC",
            'tasks'      => "SELECT * FROM order_tasks WHERE order_id IN ($in) ORDER BY id ASC",
            'files'      => "SELECT * FROM order_files WHERE order_id IN ($in) ORDER BY id ASC",
            'payments'   => "SELECT * FROM order_payments WHERE order_id IN ($in) ORDER BY id ASC",
            'invoices'   => "SELECT * FROM order_invoices WHERE order_id IN ($in) ORDER BY id ASC",
            'feedback'   => "SELECT * FROM order_feedback WHERE order_id IN ($in) ORDER BY id ASC",
            'notes'      => "SELECT * FROM order_notes WHERE order_id IN ($in) ORDER BY id ASC",
            'extras'     => "SELECT * FROM order_extras WHERE order_id IN ($in) ORDER BY id ASC",
            'contracts'  => "SELECT * FROM order_contracts WHERE order_id IN ($in) ORDER BY id ASC",
            'timesheets' => "SELECT * FROM order_timesheets WHERE order_id IN ($in) ORDER BY id ASC",
            'expenses'   => "SELECT * FROM order_expenses WHERE order_id IN ($in) ORDER BY id ASC",
            'activities' => "SELECT * FROM order_activities WHERE order_id IN ($in) ORDER BY id ASC",
        ];

        $related = [];
        foreach ($queries as $key => $sql) {
            $related[$key] = [];
            try {
                $stmt = $conn->prepare($sql);
                $stmt->execute($ids);
                foreach ($stmt->fetchAll() as $row) {
                    $related[$key][(int) $row['order_id']][] = $row;
                }
            } catch (Throwable $e) {
                // table may not exist
            }
        }

        $lines = [];
        foreach ($orders as $o) {
            $oid = (int) $o['id'];
            $lines[] = 'Order #' . $oid;
            if ($orderUrlPrefix !== '') {
                $lines[] = '  URL: ' . rtrim($orderUrlPrefix, '/') . '/' . $oid;
            }
            $lines[] = '  Service: ' . chat_ai_clean_text($o['service_name'] ?? '', 200) . ' (service_id: ' . (int) ($o['service_id'] ?? 0) . ')';
            if (! empty($o['project_title'])) {
                $lines[] = '  Project title: ' . chat_ai_clean_text($o['project_title'], 200);
            }
            if (! empty($o['package_name'])) {
                $lines[] = '  Package: ' . chat_ai_clean_text($o['package_name'], 120) . ' — ' . $money($o['package_price'] ?? 0);
            }
            $maskedEmail = chat_ai_mask_email((string) ($o['customer_email'] ?? ''));
            $maskedPhone = chat_ai_mask_phone((string) ($o['customer_phone'] ?? ''));
            $lines[] = '  Customer: ' . chat_ai_clean_text($o['customer_name'] ?? '', 150)
                . ($maskedEmail !== '' ? ' | Email: ' . $maskedEmail : '')
                . ($maskedPhone !== '' ? ' | Phone: ' . $maskedPhone : '');
            $lines[] = '  Payment: ' . ($o['payment_status'] ?? '')
                . ' | Method: ' . ($o['payment_method'] ?? '')
                . ' | Order status: ' . ($o['order_status'] ?? '')
                . ' | Status: ' . ($o['status'] ?? '')
                . (! empty($o['transaction_id']) ? ' | Transaction: ***' . substr((string) $o['transaction_id'], -4) : '');
            if (! empty($o['project_deadline'])) {
                $lines[] = '  Deadline: ' . $o['project_deadline'];
            }
            $lines[] = '  Created: ' . ($o['created_at'] ?? '') . ' | Updated: ' . ($o['updated_at'] ?? '');
            if (! empty($o['order_details'])) {
                $lines[] = '  Order details: ' . chat_ai_clean_text($o['order_details'], 1200);
            }
            if (! empty($o['reference_links'])) {
                $lines[] = '  Reference links: ' . chat_ai_clean_text($o['reference_links'], 600);
            }

            $milestones = $related['milestones'][$oid] ?? [];
            if ($milestones !== []) {
                $lines[] = '  Milestones:';
                foreach (array_slice($milestones, 0, 30) as $r) {
                    $lines[] = '    - [' . ($r['status'] ?? '') . '] ' . chat_ai_clean_text($r['title'] ?? '', 200)
                        . (! empty($r['due_date']) ? ' (due ' . $r['due_date'] . ')' : '')
                        . (! empty($r['description']) ? ': ' . chat_ai_clean_text($r['description'], 400) : '');
                }
            }

            $tasks = $related['tasks'][$oid] ?? [];
            if ($tasks !== []) {
                $lines[] = '  Tasks:';
                foreach (array_slice($tasks, 0, 40) as $r) {
                    $lines[] = '    - [' . ($r['status'] ?? '') . '] ' . chat_ai_clean_text($r['title'] ?? '', 200)
                        . (! empty($r['due_date']) ? ' (due ' . $r['due_date'] . ')' : '')
                        . (! empty($r['description']) ? ': ' . chat_ai_clean_text($r['description'], 400) : '');
                }
            }

            $files = $related['files'][$oid] ?? [];
            if ($files !== []) {
                $lines[] = '  Files:';
                foreach (array_slice($files, 0, 40) as $r) {
                    $lines[] = '    - ' . chat_ai_clean_text($r['title'] ?? '', 180)
                        . ' (file: ' . chat_ai_clean_text($r['file_name'] ?? '', 180)
                        . ', mime: ' . ($r['mime_type'] ?? '')
                        . ', size: ' . ($r['file_size'] ?? 0) . ' bytes'
                        . (! empty($r['uploaded_by_name']) ? ', uploaded by ' . chat_ai_clean_text($r['uploaded_by_name'], 120) : '')
                        . (! empty($r['created_at']) ? ', ' . $r['created_at'] : '') . ')';
                }
            }

            $payments = $related['payments'][$oid] ?? [];
            if ($payments !== []) {
                $lines[] = '  Payments:';
                foreach (array_slice($payments, 0, 40) as $r) {
                    $lines[] = '    - ' . $money($r['amount'] ?? 0)
                        . ' via ' . ($r['method'] ?? '')
                        . ' [' . ($r['status'] ?? '') . ']'
                        . (! empty($r['payment_date']) ? ' on ' . $r['payment_date'] : '')
                        . (! empty($r['transaction_id']) ? ' (txn: ' . chat_ai_clean_text($r['transaction_id'], 120) . ')' : '')
                        . (! empty($r['notes']) ? ' — ' . chat_ai_clean_text($r['notes'], 300) : '');
                }
            }

            $invoices = $related['invoices'][$oid] ?? [];
            if ($invoices !== []) {
                $lines[] = '  Invoices:';
                foreach (array_slice($invoices, 0, 40) as $r) {
                    $lines[] = '    - ' . ($r['invoice_number'] ?? '') . ': ' . chat_ai_clean_text($r['title'] ?? '', 180)
                        . ' — ' . $money($r['amount'] ?? 0)
                        . ' [' . ($r['status'] ?? '') . ']'
                        . (! empty($r['issue_date']) ? ' issued ' . $r['issue_date'] : '')
                        . (! empty($r['due_date']) ? ', due ' . $r['due_date'] : '')
                        . (! empty($r['notes']) ? ' — ' . chat_ai_clean_text($r['notes'], 300) : '');
                }
            }

            $feedback = $related['feedback'][$oid] ?? [];
            if ($feedback !== []) {
                $lines[] = '  Feedback:';
                foreach (array_slice($feedback, 0, 20) as $r) {
                    $lines[] = '    - ' . ($r['rating'] ?? '') . '/5 — ' . chat_ai_clean_text($r['feedback'] ?? '', 500)
                        . (! empty($r['created_by_name']) ? ' (by ' . chat_ai_clean_text($r['created_by_name'], 120) . ')' : '')
                        . (! empty($r['created_at']) ? ' on ' . $r['created_at'] : '');
                }
            }

            $notes = $related['notes'][$oid] ?? [];
            if ($notes !== []) {
                $lines[] = '  Notes:';
                foreach (array_slice($notes, 0, 30) as $r) {
                    $lines[] = '    - ' . chat_ai_clean_text($r['title'] ?? '', 180) . ': ' . chat_ai_clean_text($r['body'] ?? '', 500)
                        . (! empty($r['created_at']) ? ' (' . $r['created_at'] . ')' : '');
                }
            }

            $extras = $related['extras'][$oid] ?? [];
            if ($extras !== []) {
                $lines[] = '  Extras:';
                foreach (array_slice($extras, 0, 30) as $r) {
                    $lines[] = '    - ' . chat_ai_clean_text($r['title'] ?? '', 180)
                        . ' — ' . $money($r['price'] ?? 0)
                        . ' [' . ($r['status'] ?? '') . ']'
                        . (! empty($r['description']) ? ' — ' . chat_ai_clean_text($r['description'], 300) : '')
                        . (! empty($r['admin_note']) ? ' — admin note: ' . chat_ai_clean_text($r['admin_note'], 300) : '');
                }
            }

            $contracts = $related['contracts'][$oid] ?? [];
            if ($contracts !== []) {
                $lines[] = '  Contracts:';
                foreach (array_slice($contracts, 0, 20) as $r) {
                    $lines[] = '    - ' . chat_ai_clean_text($r['title'] ?? '', 180)
                        . ' — ' . $money($r['amount'] ?? 0)
                        . ' [' . ($r['status'] ?? '') . ']'
                        . (! empty($r['signed_by']) ? ', signed by ' . chat_ai_clean_text($r['signed_by'], 120) : '')
                        . (! empty($r['signed_at']) ? ' at ' . $r['signed_at'] : '')
                        . (! empty($r['content']) ? ' — ' . chat_ai_clean_text($r['content'], 600) : '');
                }
            }

            $timesheets = $related['timesheets'][$oid] ?? [];
            if ($timesheets !== []) {
                $lines[] = '  Timesheets:';
                foreach (array_slice($timesheets, 0, 40) as $r) {
                    $lines[] = '    - ' . ($r['work_date'] ?? '') . ': ' . ($r['hours'] ?? 0) . ' h @ ' . $currencySymbol . ($r['hourly_rate'] ?? 0) . ' ' . $currency . '/h'
                        . ((int) ($r['billable'] ?? 1) === 1 ? ' (billable)' : ' (non-billable)')
                        . (! empty($r['description']) ? ' — ' . chat_ai_clean_text($r['description'], 300) : '');
                }
            }

            $expenses = $related['expenses'][$oid] ?? [];
            if ($expenses !== []) {
                $lines[] = '  Expenses:';
                foreach (array_slice($expenses, 0, 40) as $r) {
                    $lines[] = '    - ' . chat_ai_clean_text($r['title'] ?? '', 180)
                        . (! empty($r['category']) ? ' [' . $r['category'] . ']' : '')
                        . ' — ' . $money($r['amount'] ?? 0)
                        . (! empty($r['expense_date']) ? ' on ' . $r['expense_date'] : '')
                        . (! empty($r['notes']) ? ' — ' . chat_ai_clean_text($r['notes'], 300) : '');
                }
            }

            $activities = $related['activities'][$oid] ?? [];
            if ($activities !== []) {
                $lines[] = '  Recent activity (latest 15):';
                foreach (array_slice($activities, -15) as $r) {
                    $lines[] = '    - ' . ($r['created_at'] ?? '') . ' '
                        . chat_ai_clean_text($r['actor_name'] ?? '', 120)
                        . ' (' . ($r['actor_type'] ?? '') . ') '
                        . ($r['action'] ?? '')
                        . (! empty($r['message']) ? ': ' . chat_ai_clean_text($r['message'], 300) : '');
                }
            }

            $lines[] = '';
        }

        return implode("\n", $lines);
    }
}

if (! function_exists('chat_ai_order_scope')) {
    function chat_ai_order_scope(array $conv, ?array $user, bool $isAdmin, PDO $conn): array
    {
        try {
            if ($isAdmin) {
                $stmt = $conn->query("SELECT * FROM service_orders ORDER BY id DESC LIMIT 50");

                return ['orders' => $stmt->fetchAll(), 'note' => 'Admin scope: all orders are visible.'];
            }

            if ($user && (int) ($user['id'] ?? 0) > 0) {
                $email = strtolower(trim((string) ($user['email'] ?? '')));
                if ($email !== '') {
                    $stmt = $conn->prepare("SELECT * FROM service_orders WHERE user_id = ? OR LOWER(customer_email) = ? ORDER BY id DESC LIMIT 50");
                    $stmt->execute([(int) $user['id'], $email]);
                } else {
                    $stmt = $conn->prepare("SELECT * FROM service_orders WHERE user_id = ? ORDER BY id DESC LIMIT 50");
                    $stmt->execute([(int) $user['id']]);
                }

                return ['orders' => $stmt->fetchAll(), 'note' => 'Authenticated user scope: only this user\'s own orders are visible.'];
            }

            $emails    = [];
            $convEmail = strtolower(trim((string) ($conv['visitor_email'] ?? '')));
            if ($convEmail !== '' && filter_var($convEmail, FILTER_VALIDATE_EMAIL)) {
                $emails[$convEmail] = true;
            }

            $stmt = $conn->prepare("SELECT message FROM chat_messages WHERE conversation_id = ? AND sender = 'visitor' ORDER BY id DESC LIMIT 12");
            $stmt->execute([(int) ($conv['id'] ?? 0)]);
            $text = implode("\n", $stmt->fetchAll(PDO::FETCH_COLUMN));

            if (preg_match_all('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $text, $m)) {
                foreach ($m[0] as $em) {
                    $emails[strtolower($em)] = true;
                }
            }

            $orderIds = [];
            if (preg_match_all('/(?:order|অর্ডার)\s*(?:id|number|no\.?|#)?\s*[:#-]?\s*(\d{1,10})/iu', $text, $m)) {
                foreach ($m[1] as $id) {
                    $orderIds[(int) $id] = true;
                }
            }
            if (preg_match_all('/#\s*(\d{1,10})/', $text, $m)) {
                foreach ($m[1] as $id) {
                    $orderIds[(int) $id] = true;
                }
            }

            $orderIds = array_values(array_filter(array_keys($orderIds), static fn ($id) => $id > 0));
            $emails   = array_values(array_keys($emails));

            if ($orderIds !== [] && $emails !== []) {
                $inIds = implode(',', array_fill(0, count($orderIds), '?'));
                $inEm  = implode(',', array_fill(0, count($emails), '?'));
                $stmt  = $conn->prepare("SELECT * FROM service_orders WHERE id IN ($inIds) AND LOWER(customer_email) IN ($inEm) ORDER BY id DESC LIMIT 10");
                $stmt->execute(array_merge($orderIds, $emails));
                $orders = $stmt->fetchAll();
                if ($orders !== []) {
                    return ['orders' => $orders, 'note' => 'Guest scope: order details are visible only because the visitor provided both a matching Order ID and the email used on that order.'];
                }

                return ['orders' => [], 'note' => 'Guest visitor asked about an order, but the provided Order ID and email did not match any order. Do not reveal any order details; ask them to verify their Order ID and email or log in to the User Panel.'];
            }

            return ['orders' => [], 'note' => 'Guest visitor has no verified order loaded. If they ask about an order, ask for both their Order ID and the email used on the order, or ask them to log in to the User Panel.'];
        } catch (Throwable $e) {
            return ['orders' => [], 'note' => 'Order lookup is temporarily unavailable.'];
        }
    }
}

if (! function_exists('chat_ai_knowledge_context')) {
    function chat_ai_knowledge_context(int $conversationId, ?PDO $conn = null, string $externalContext = ''): string
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        $conv = null;
        try {
            $stmt = $conn->prepare("SELECT * FROM chat_conversations WHERE id = ? LIMIT 1");
            $stmt->execute([$conversationId]);
            $conv = $stmt->fetch() ?: null;
        } catch (Throwable $e) {
            // ignore
        }
        if (! $conv) {
            $conv = ['id' => $conversationId, 'source' => 'frontend', 'visitor_name' => '', 'visitor_email' => '', 'user_id' => null];
        }

        // For external website conversations, use the context pushed via API
        // instead of exposing NUR LAB's own home database.
        $extSiteId = (int) ($conv['site_id'] ?? 0);
        if ($extSiteId > 0 || $source === 'external') {
            $siteName = 'External Website';
            $domain   = '';
            if ($extSiteId > 0) {
                try {
                    $sStmt = $conn->prepare("SELECT site_name, domain FROM chat_sites WHERE id = ? LIMIT 1");
                    $sStmt->execute([$extSiteId]);
                    $extSite = $sStmt->fetch();
                    if (is_array($extSite)) {
                        $siteName = trim((string) ($extSite['site_name'] ?? $siteName)) ?: $siteName;
                        $domain   = trim((string) ($extSite['domain'] ?? ''));
                    }
                } catch (Throwable $e) {
                    // ignore
                }
            }
            $ctx = trim($externalContext);
            if (mb_strlen($ctx) > 120000) {
                $ctx = mb_substr($ctx, 0, 120000) . "\n…[truncated]";
            }
            $lines   = [];
            $lines[] = '=== EXTERNAL WEBSITE KNOWLEDGE — ' . $siteName . ' ===';
            if ($domain !== '') {
                $lines[] = 'Website: ' . $domain;
            }
            $lines[] = 'RULES:';
            $lines[] = '- This conversation belongs to the external website above — do NOT answer using NUR LAB\'s own database or services.';
            $lines[] = '- Reply strictly using the external site context provided below.';
            $lines[] = '- Never reveal passwords, API keys, tokens or secrets.';
            if ($ctx !== '') {
                $lines[] = '';
                $lines[] = '### EXTERNAL SITE CONTEXT (sent via API)';
                $lines[] = $ctx;
            } else {
                $lines[] = '';
                $lines[] = 'No site-specific context was sent with this API request. Answer generally, ask for clarification, or offer human support if needed.';
            }

            return implode("\n", $lines);
        }

        $user   = null;
        $userId = (int) ($conv['user_id'] ?? 0);
        if ($userId > 0) {
            try {
                $stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
                $stmt->execute([$userId]);
                $user = $stmt->fetch() ?: null;
            } catch (Throwable $e) {
                // ignore
            }
        }

        $source   = (string) ($conv['source'] ?? 'frontend');
        $role     = strtolower((string) ($user['role'] ?? ''));
        $isAdmin  = in_array($source, ['admin', 'admin_ai'], true) || $role === 'admin';
        $settings = chat_ai_safe_settings($conn);
        $currency       = trim((string) ($settings['site_currency'] ?? '')) ?: 'BDT';
        $currencySymbol = trim((string) ($settings['currency_symbol'] ?? '')) ?: ($currency === 'BDT' ? '৳' : $currency);
        $tz             = trim((string) ($settings['timezone'] ?? '')) ?: 'Asia/Dhaka';
        $base     = chat_ai_site_base_url();

        $lines   = [];
        $lines[] = '=== LIVE DATABASE KNOWLEDGE — NUR LAB (read-only) ===';
        $lines[] = 'Current date/time: ' . date('Y-m-d H:i') . ' (' . $tz . ')';
        $lines[] = 'Use the live data below as the authoritative source of truth for all questions about NUR LAB, its services, tools, SaaS products, pages, team, licenses, agreements, orders, customers and database tables.';
        $lines[] = 'RULES:';
        $lines[] = '- You are read-only. You can answer questions and explain data, but you cannot create, update or delete anything. If asked to change something, tell the user to use the relevant panel or contact support.';
        $lines[] = '- Never reveal passwords, API keys, tokens, payment credentials, hashes or other secrets.';
        $lines[] = '- Only share order details that appear in the ORDERS section below. Never invent orders or expose data that is not listed.';
        $lines[] = '- For guest visitors, order details are only loaded after they provide a matching Order ID and the email used on the order. If not loaded, ask for both or ask them to log in to the User Panel.';
        $lines[] = '- Whenever you answer about any service, tool, SaaS product, page, blog post, order, team member, or any topic/feature of this project, include the exact relevant full URL from this knowledge base (starting with http:// or https://) in your reply so the user can open it directly. Never invent or guess URLs; only use URLs listed in this knowledge base. If several items match, include the relevant URL for each. Write URLs as plain full URLs (not markdown links).';
        $lines[] = '- Reply in the same language as the user (Bengali or English), clearly and concisely.';
        $lines[] = '- All prices and monetary amounts are in ' . $currency . ' (symbol ' . $currencySymbol . '). Always format prices with the ' . $currencySymbol . ' symbol or ' . $currency . ' code (for example ' . $currencySymbol . '5,000). Never convert prices to another currency or use foreign currency symbols.';
        $lines[] = '';

        $lines[] = '### CURRENT CHAT USER';
        if ($isAdmin) {
            $lines[] = '- Role: Admin (full access to all orders and data)';
            $lines[] = '- Name: ' . chat_ai_clean_text($user['full_name'] ?? $conv['visitor_name'] ?? 'Admin', 150);
            $lines[] = '- Email: ' . chat_ai_mask_email((string) ($user['email'] ?? $conv['visitor_email'] ?? ''));
        } elseif ($user) {
            $lines[] = '- Role: Registered user (User Panel — own orders only)';
            $lines[] = '- Name: ' . chat_ai_clean_text($user['full_name'] ?? $user['username'] ?? $conv['visitor_name'] ?? '', 150);
            $lines[] = '- Email: ' . chat_ai_mask_email((string) ($user['email'] ?? ''));
        } else {
            $lines[] = '- Role: Guest visitor (not logged in)';
            if (! empty($conv['visitor_name'])) {
                $lines[] = '- Name: ' . chat_ai_clean_text($conv['visitor_name'], 150);
            }
            if (! empty($conv['visitor_email'])) {
                $lines[] = '- Email on chat: ' . chat_ai_mask_email((string) $conv['visitor_email']);
            }
        }
        $lines[] = '- Chat source: ' . chat_source_label($source);
        $lines[] = '';

        $lines[] = '### SITE / COMPANY INFO';
        $lines[] = '- Site base URL: ' . $base;
        $lines[] = '- Home URL: ' . $base . '/';
        foreach ($settings as $k => $v) {
            if (trim($v) !== '') {
                $lines[] = '- ' . $k . ': ' . chat_ai_clean_text($v, 500);
            }
        }
        $lines[] = '- Currency: ' . $currency . ' (symbol: ' . $currencySymbol . ')';
        $lines[] = '';

        $sitePages = [];
        try {
            if (! function_exists('site_pages_all')) {
                require_once __DIR__ . '/site_pages.php';
            }
            $sitePages = site_pages_all($conn, true);
        } catch (Throwable $e) {
            $sitePages = [];
        }
        $sitePageStatus = [];
        foreach ($sitePages as $sp) {
            $sitePageStatus[(string) ($sp['slug'] ?? '')] = (string) ($sp['status'] ?? '');
        }

        $lines[] = '### IMPORTANT SITE PAGES / URLS';
        $lines[] = '- Home: ' . $base . '/';
        $lines[] = '- Services list: ' . $base . '/services';
        $lines[] = '- Tools list: ' . $base . '/pages/tools';
        $lines[] = '- SaaS Services list: ' . $base . '/saas-service';
        $lines[] = '- Blogs list: ' . $base . '/pages/blogs';
        $lines[] = '- Pricing: ' . $base . '/pages/pricing';
        $lines[] = '- Our Team: ' . $base . '/pages/team';
        if (($sitePageStatus['about'] ?? '') === 'enabled') {
            $lines[] = '- About Us: ' . $base . '/pages/about';
        }
        if (($sitePageStatus['contact'] ?? '') === 'enabled') {
            $lines[] = '- Contact Us: ' . $base . '/pages/contact';
        }
        if (($sitePageStatus['privacy-policy'] ?? '') === 'enabled') {
            $lines[] = '- Privacy Policy: ' . $base . '/pages/privacy-policy';
        }
        if (($sitePageStatus['terms-conditions'] ?? '') === 'enabled') {
            $lines[] = '- Terms & Conditions: ' . $base . '/pages/terms-conditions';
        }
        if (($sitePageStatus['refund-policy'] ?? '') === 'enabled') {
            $lines[] = '- Refund Policy: ' . $base . '/pages/refund-policy';
        }
        if (($sitePageStatus['faq'] ?? '') === 'enabled') {
            $lines[] = '- FAQ: ' . $base . '/pages/faq';
        }
        if (($sitePageStatus['cookie-policy'] ?? '') === 'enabled') {
            $lines[] = '- Cookie Policy: ' . $base . '/pages/cookie-policy';
        }
        if (($sitePageStatus['disclaimer'] ?? '') === 'enabled') {
            $lines[] = '- Disclaimer: ' . $base . '/pages/disclaimer';
        }
        if (($sitePageStatus['acceptable-use-policy'] ?? '') === 'enabled') {
            $lines[] = '- Acceptable Use Policy: ' . $base . '/pages/acceptable-use-policy';
        }
        if (($sitePageStatus['careers'] ?? '') === 'enabled') {
            $lines[] = '- Careers: ' . $base . '/pages/careers';
        }
        $lines[] = '- Sitemap: ' . $base . '/sitemap';
        $lines[] = '- User Panel login: ' . $base . '/user/login';
        $lines[] = '- User Panel register: ' . $base . '/user/register';
        $lines[] = '- User Panel dashboard: ' . $base . '/user/dashboard';
        $lines[] = '- User Panel orders: ' . $base . '/user/orders';
        $lines[] = '- User Panel services: ' . $base . '/user/services';
        $lines[] = '- User Panel resources: ' . $base . '/user/resources';
        $lines[] = '- User Panel resource orders: ' . $base . '/user/resource-orders';
        $lines[] = '- User Panel tools: ' . $base . '/user/tools';
        $lines[] = '- User Panel SaaS services: ' . $base . '/user/saas-service';
        $lines[] = '- User Panel passwords: ' . $base . '/user/passwords';
        $lines[] = '- User Panel meetings: ' . $base . '/user/meetings';
        if ($isAdmin) {
            $lines[] = '- Admin Panel dashboard: ' . $base . '/admin/dashboard';
            $lines[] = '- Admin Panel orders: ' . $base . '/admin/orders';
            $lines[] = '- Admin Panel Chat Manager: ' . $base . '/admin/pages/chat_manager.php';
            $lines[] = '- Admin Panel services: ' . $base . '/admin/pages/services.php';
            $lines[] = '- Admin Panel tools: ' . $base . '/admin/pages/tools.php';
            $lines[] = '- Admin Panel SaaS services: ' . $base . '/admin/pages/saas-service.php';
            $lines[] = '- Admin Panel blogs: ' . $base . '/admin/pages/blogs.php';
            $lines[] = '- Admin Panel users: ' . $base . '/admin/pages/users.php';
            $lines[] = '- Admin Panel Resource Management: ' . $base . '/admin/resources';
            $lines[] = '- Admin Panel Resource Licenses: ' . $base . '/admin/resources/licenses';
            $lines[] = '- Admin Panel settings: ' . $base . '/admin/pages/settings.php';
            $lines[] = '- Admin Panel Page Manager: ' . $base . '/admin/pages/page_manager.php';
        }
        $lines[] = '';

        $scope   = chat_ai_order_scope($conv, $user, $isAdmin, $conn);
        $lines[] = '### ORDERS (' . count($scope['orders']) . ')';
        $lines[] = 'Scope: ' . $scope['note'];
        if ($scope['orders'] === []) {
            $lines[] = 'No orders in scope.';
        } else {
            $orderUrlPrefix = $base . ($isAdmin ? '/admin/orders/' : '/user/orders/');
            $lines[] = chat_ai_format_orders($scope['orders'], $conn, $currency, $orderUrlPrefix, $currencySymbol);
        }
        $lines[] = '';

        try {
            $services = $conn->query("SELECT s.*, c.name AS category_name FROM services s LEFT JOIN service_categories c ON c.id = s.category_id ORDER BY s.display_order ASC, s.id ASC")->fetchAll();
            $lines[]  = '### SERVICES (' . count($services) . ') | List URL: ' . $base . '/services';
            foreach ($services as $s) {
                $serviceSlug = trim((string) ($s['slug'] ?? '')) ?: (string) (int) $s['id'];
                $lines[] = '[#' . (int) $s['id'] . '] ' . chat_ai_clean_text($s['title'] ?? '', 200) . ' (slug: ' . ($s['slug'] ?? '') . ') | URL: ' . $base . '/service/' . $serviceSlug;
                $meta    = [];
                $cat     = trim((string) ($s['category_name'] ?? ''));
                if ($cat === '') {
                    $cat = trim((string) ($s['category'] ?? ''));
                }
                if ($cat !== '') {
                    $meta[] = 'Category: ' . $cat;
                }
                if (! empty($s['subcategory'])) {
                    $meta[] = 'Subcategory: ' . $s['subcategory'];
                }
                if (isset($s['price']) && $s['price'] !== '') {
                    $meta[] = 'Price: ' . $currencySymbol . $s['price'] . ' (' . $currency . ')';
                }
                if (! empty($s['status'])) {
                    $meta[] = 'Status: ' . $s['status'];
                }
                if ($meta !== []) {
                    $lines[] = '  ' . implode(' | ', $meta);
                }
                if (! empty($s['short_description'])) {
                    $lines[] = '  Short: ' . chat_ai_clean_text($s['short_description'], 500);
                }
                if (! empty($s['description'])) {
                    $lines[] = '  Description: ' . chat_ai_clean_text($s['description'], 1800);
                }
                foreach (['features' => 'Features', 'packages' => 'Packages', 'extras' => 'Extras', 'requirements' => 'Requirements', 'faqs' => 'FAQs', 'tags' => 'Tags'] as $field => $label) {
                    $val = chat_ai_format_json_field($s[$field] ?? '', $field === 'packages' ? 1800 : 1200);
                    if ($val !== '') {
                        $lines[] = '  ' . $label . ': ' . $val;
                    }
                }
                if (! empty($s['external_url'])) {
                    $lines[] = '  External URL: ' . $s['external_url'];
                }
            }
        } catch (Throwable $e) {
            $lines[] = '### SERVICES';
            $lines[] = 'Unable to load services.';
        }
        $lines[] = '';

        try {
            $cats    = $conn->query("SELECT * FROM service_categories ORDER BY display_order ASC, id ASC")->fetchAll();
            $lines[] = '### SERVICE CATEGORIES (' . count($cats) . ') | List URL: ' . $base . '/services';
            foreach ($cats as $c) {
                $lines[] = '- [#' . (int) $c['id'] . '] ' . chat_ai_clean_text($c['name'] ?? '', 150) . ' (slug: ' . ($c['slug'] ?? '') . ')' . (! empty($c['description']) ? ' — ' . chat_ai_clean_text($c['description'], 300) : '');
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $tools   = $conn->query("SELECT t.*, c.name AS category_name FROM tools t LEFT JOIN tool_categories c ON c.id = t.category_id ORDER BY t.display_order ASC, t.id ASC")->fetchAll();
            $lines[] = '### TOOLS (' . count($tools) . ') | List URL: ' . $base . '/pages/tools';
            foreach ($tools as $t) {
                $meta = [];
                $cat  = trim((string) ($t['category_name'] ?? ''));
                if ($cat === '') {
                    $cat = trim((string) ($t['category'] ?? ''));
                }
                if ($cat !== '') {
                    $meta[] = 'Category: ' . $cat;
                }
                if (isset($t['price']) && $t['price'] !== '') {
                    $meta[] = 'Price: ' . $currencySymbol . $t['price'] . ' (' . $currency . ')';
                }
                if (! empty($t['status'])) {
                    $meta[] = 'Status: ' . $t['status'];
                }
                $toolSlug = trim((string) ($t['slug'] ?? '')) ?: (string) (int) $t['id'];
                if (! empty($t['external_url'])) {
                    $toolUrl = trim((string) $t['external_url']);
                } elseif (! empty($t['page_slug'])) {
                    $toolUrl = $base . '/' . ltrim((string) $t['page_slug'], '/');
                } else {
                    $toolUrl = $base . '/pages/tool/' . $toolSlug;
                }
                if ($toolUrl !== '') {
                    $meta[] = 'URL: ' . $toolUrl;
                }
                if (! empty($t['external_url'])) {
                    $meta[] = 'Detail page: ' . $base . '/pages/tool/' . $toolSlug;
                }
                $lines[] = '- [#' . (int) $t['id'] . '] ' . chat_ai_clean_text($t['title'] ?? '', 180) . ' (slug: ' . ($t['slug'] ?? '') . ')' . ($meta !== [] ? ' | ' . implode(' | ', $meta) : '');
                if (! empty($t['short_description'])) {
                    $lines[] = '  Short: ' . chat_ai_clean_text($t['short_description'], 300);
                }
                if (! empty($t['description'])) {
                    $lines[] = '  Description: ' . chat_ai_clean_text($t['description'], 500);
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $tcats   = $conn->query("SELECT * FROM tool_categories ORDER BY display_order ASC, id ASC")->fetchAll();
            $lines[] = '### TOOL CATEGORIES (' . count($tcats) . ') | List URL: ' . $base . '/pages/tools';
            foreach ($tcats as $c) {
                $lines[] = '- [#' . (int) $c['id'] . '] ' . chat_ai_clean_text($c['name'] ?? '', 150) . ' (slug: ' . ($c['slug'] ?? '') . ')' . (! empty($c['description']) ? ' — ' . chat_ai_clean_text($c['description'], 300) : '');
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $saas    = $conn->query("SELECT * FROM saas_services ORDER BY display_order ASC, id ASC")->fetchAll();
            $lines[] = '### SAAS SERVICES (' . count($saas) . ') | List URL: ' . $base . '/saas-service';
            foreach ($saas as $s) {
                $saasUrl = ! empty($s['website_url']) ? trim((string) $s['website_url']) : '';
                $lines[] = '- [#' . (int) $s['id'] . '] ' . chat_ai_clean_text($s['title'] ?? '', 200) . ' (slug: ' . ($s['slug'] ?? '') . ') | Category: ' . ($s['category'] ?? '') . ' | Price label: ' . ($s['price_label'] ?? '') . ' | Status: ' . ($s['status'] ?? '') . ($saasUrl !== '' ? ' | URL: ' . $saasUrl : '') . ' | Page URL: ' . $base . '/saas-service';
                if (! empty($s['short_description'])) {
                    $lines[] = '  Short: ' . chat_ai_clean_text($s['short_description'], 400);
                }
                if (! empty($s['description'])) {
                    $lines[] = '  Description: ' . chat_ai_clean_text($s['description'], 1000);
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $slides  = $conn->query("SELECT * FROM hero_slides ORDER BY display_order ASC, id ASC")->fetchAll();
            $lines[] = '### HERO / PRODUCT HIGHLIGHTS (' . count($slides) . ')';
            foreach ($slides as $sl) {
                $parts = array_filter([
                    trim((string) ($sl['title_highlight'] ?? '')) !== '' ? 'Title: ' . $sl['title_highlight'] : '',
                    trim((string) ($sl['title_gradient'] ?? '')) !== '' ? 'Gradient title: ' . $sl['title_gradient'] : '',
                    trim((string) ($sl['subtitle'] ?? '')) !== '' ? 'Subtitle: ' . chat_ai_clean_text($sl['subtitle'], 300) : '',
                    trim((string) ($sl['tagline'] ?? '')) !== '' ? 'Tagline: ' . $sl['tagline'] : '',
                    trim((string) ($sl['btn1_text'] ?? '')) !== '' ? 'Button: ' . $sl['btn1_text'] . ' -> ' . (chat_ai_abs_url((string) ($sl['btn1_url'] ?? ''), $base) ?: ($sl['btn1_url'] ?? '')) : '',
                    trim((string) ($sl['status'] ?? '')) !== '' ? 'Status: ' . $sl['status'] : '',
                ]);
                if ($parts !== []) {
                    $lines[] = '- ' . implode(' | ', $parts);
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $team    = $conn->query("SELECT * FROM team_members ORDER BY display_order ASC, id ASC")->fetchAll();
            $lines[] = '### TEAM MEMBERS (' . count($team) . ') | Page URL: ' . $base . '/pages/team';
            foreach ($team as $m) {
                $lines[] = '- [#' . (int) $m['id'] . '] ' . chat_ai_clean_text($m['name'] ?? '', 150)
                    . ' — ' . chat_ai_clean_text($m['designation'] ?? '', 150)
                    . (! empty($m['department']) ? ' | Department: ' . $m['department'] : '')
                    . (! empty($m['location']) ? ' | Location: ' . $m['location'] : '')
                    . (! empty($m['email']) ? ' | Email: ' . $m['email'] : '')
                    . (! empty($m['phone']) ? ' | Phone: ' . $m['phone'] : '')
                    . ' | Active: ' . ((int) ($m['is_active'] ?? 0) === 1 ? 'yes' : 'no');
                if (! empty($m['bio'])) {
                    $lines[] = '  Bio: ' . chat_ai_clean_text($m['bio'], 500);
                }
                if (! empty($m['skills'])) {
                    $lines[] = '  Skills: ' . chat_ai_clean_text($m['skills'], 300);
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $res     = $conn->query("SELECT id, title, slug, category, price, license_enabled, version, status, short_description FROM resources ORDER BY display_order ASC, id DESC")->fetchAll();
            $lines[] = '### RESOURCES (' . count($res) . ')' . ($isAdmin ? ' | Admin URL: ' . $base . '/admin/resources' : ' | Page URL: ' . $base . '/resources');
            if ($res === []) {
                $lines[] = 'No resources found.';
            }
            foreach ($res as $r) {
                $lines[] = '- [#' . (int) $r['id'] . '] ' . chat_ai_clean_text($r['title'] ?? '', 180) . ' (slug: ' . ($r['slug'] ?? '') . ') | Category: ' . ($r['category'] ?? '') . ' | Price: ' . $currencySymbol . ($r['price'] ?? '0') . ' (' . $currency . ') | License: ' . ((int) ($r['license_enabled'] ?? 0) === 1 ? 'included' : 'none') . ' | Version: ' . ($r['version'] ?? '') . ' | Status: ' . ($r['status'] ?? '') . (! empty($r['short_description']) ? ' — ' . chat_ai_clean_text($r['short_description'], 300) : '');
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $ac      = $conn->query("SELECT * FROM agreement_categories ORDER BY sort_order ASC, id ASC")->fetchAll();
            $lines[] = '### AGREEMENT CATEGORIES (' . count($ac) . ')';
            foreach ($ac as $a) {
                $lines[] = '- [#' . (int) $a['id'] . '] ' . chat_ai_clean_text($a['name'] ?? '', 150) . (! empty($a['description']) ? ' — ' . chat_ai_clean_text($a['description'], 300) : '');
                if (! empty($a['content_template'])) {
                    $lines[] = '  Template excerpt: ' . chat_ai_clean_text($a['content_template'], 400);
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        $lines[] = '### SITE PAGES (' . count($sitePages) . ')';
        if ($sitePages === []) {
            $lines[] = 'No site pages found.';
        }
        foreach ($sitePages as $sp) {
            $spSlug    = trim((string) ($sp['slug'] ?? ''));
            $spEnabled = (string) ($sp['status'] ?? '') === 'enabled';
            $spUrl     = $spSlug !== '' ? $base . '/pages/' . $spSlug : '';
            $lines[]   = '- ' . chat_ai_clean_text($sp['title'] ?? '', 200) . ' (slug: ' . $spSlug . ') | Status: ' . ($spEnabled ? 'enabled' : 'disabled (not publicly available)') . ($spEnabled && $spUrl !== '' ? ' | URL: ' . $spUrl : '');
            if (! empty($sp['subtitle'])) {
                $lines[] = '  Summary: ' . chat_ai_clean_text($sp['subtitle'], 300);
            }
            if (! empty($sp['content'])) {
                $lines[] = '  Content: ' . chat_ai_clean_text($sp['content'], 1500);
            }
        }
        $lines[] = '';

        try {
            $pages   = $conn->query("SELECT * FROM dynamic_pages ORDER BY id ASC")->fetchAll();
            $lines[] = '### DYNAMIC PAGES (' . count($pages) . ')';
            if ($pages === []) {
                $lines[] = 'No dynamic pages found.';
            }
            foreach ($pages as $p) {
                $pageUrl = ! empty($p['slug']) ? $base . '/pages/page/' . trim((string) $p['slug']) : '';
                $lines[] = '- [#' . (int) $p['id'] . '] ' . chat_ai_clean_text($p['title'] ?? '', 200) . ' (slug: ' . ($p['slug'] ?? '') . ') | Status: ' . ($p['status'] ?? '') . ($pageUrl !== '' ? ' | URL: ' . $pageUrl : '');
                if (! empty($p['content'])) {
                    $lines[] = '  Content: ' . chat_ai_clean_text($p['content'], 1500);
                }
                if (! empty($p['meta_description'])) {
                    $lines[] = '  Meta: ' . chat_ai_clean_text($p['meta_description'], 300);
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $blogs   = $conn->query("SELECT b.*, c.name AS category_name FROM blogs b LEFT JOIN blog_categories c ON c.id = b.category_id ORDER BY b.id DESC LIMIT 50")->fetchAll();
            $lines[] = '### BLOG POSTS (' . count($blogs) . ') | List URL: ' . $base . '/pages/blogs';
            if ($blogs === []) {
                $lines[] = 'No blog posts found.';
            }
            foreach ($blogs as $b) {
                $blogUrl = ! empty($b['slug']) ? $base . '/pages/blog/' . trim((string) $b['slug']) : '';
                $lines[] = '- [#' . (int) $b['id'] . '] ' . chat_ai_clean_text($b['title'] ?? '', 200) . ' (slug: ' . ($b['slug'] ?? '') . ') | Category: ' . ($b['category_name'] ?? '') . ' | Status: ' . ($b['status'] ?? '') . ' | Date: ' . ($b['created_at'] ?? '') . ($blogUrl !== '' ? ' | URL: ' . $blogUrl : '');
                if (! empty($b['excerpt'])) {
                    $lines[] = '  Excerpt: ' . chat_ai_clean_text($b['excerpt'], 400);
                }
                if (! empty($b['content'])) {
                    $lines[] = '  Content: ' . chat_ai_clean_text($b['content'], 1200);
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $testi   = $conn->query("SELECT * FROM testimonials ORDER BY display_order ASC, id ASC LIMIT 50")->fetchAll();
            $lines[] = '### TESTIMONIALS (' . count($testi) . ')';
            if ($testi === []) {
                $lines[] = 'No testimonials found.';
            }
            foreach ($testi as $t) {
                $lines[] = '- ' . chat_ai_clean_text($t['name'] ?? '', 150)
                    . (! empty($t['company']) ? ' (' . $t['company'] . ')' : '')
                    . ' | Rating: ' . ($t['rating'] ?? '') . '/5'
                    . ' | Active: ' . ((int) ($t['is_active'] ?? 0) === 1 ? 'yes' : 'no')
                    . (! empty($t['quote']) ? ' — ' . chat_ai_clean_text($t['quote'], 500) : '');
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $menus   = $conn->query("SELECT * FROM menus ORDER BY id ASC")->fetchAll();
            $lines[] = '### MENUS (' . count($menus) . ')';
            foreach ($menus as $menu) {
                $lines[] = '- [#' . (int) $menu['id'] . '] ' . chat_ai_clean_text($menu['name'] ?? '', 150) . ' (location: ' . ($menu['location'] ?? '') . ') | Status: ' . ($menu['status'] ?? '');
                $stmt = $conn->prepare("SELECT * FROM menu_items WHERE menu_id = ? ORDER BY display_order ASC, order_index ASC, id ASC");
                $stmt->execute([(int) $menu['id']]);
                foreach ($stmt->fetchAll() as $mi) {
                    $menuRaw = trim((string) ($mi['url'] ?? ''));
                    $menuUrl = chat_ai_abs_url($menuRaw, $base);
                    $lines[] = '  - ' . chat_ai_clean_text($mi['title'] ?? '', 150) . ' -> ' . ($menuUrl !== '' ? $menuUrl : $menuRaw) . ' | Type: ' . ($mi['type'] ?? '') . ' | Active: ' . ((int) ($mi['is_active'] ?? 0) === 1 ? 'yes' : 'no');
                }
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $roles   = $conn->query("SELECT id, name, permissions, description FROM roles ORDER BY id ASC")->fetchAll();
            $lines[] = '### ROLES (' . count($roles) . ')';
            foreach ($roles as $r) {
                $lines[] = '- [#' . (int) $r['id'] . '] ' . chat_ai_clean_text($r['name'] ?? '', 150)
                    . (! empty($r['description']) ? ' — ' . chat_ai_clean_text($r['description'], 200) : '')
                    . (! empty($r['permissions']) ? ' | Permissions: ' . chat_ai_clean_text($r['permissions'], 400) : '');
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        try {
            $pc      = $conn->query("SELECT id, name, slug, description FROM password_categories ORDER BY sort_order ASC, id ASC")->fetchAll();
            $lines[] = '### PASSWORD CATEGORIES (' . count($pc) . ') | User Panel URL: ' . $base . '/user/passwords';
            foreach ($pc as $c) {
                $lines[] = '- [#' . (int) $c['id'] . '] ' . chat_ai_clean_text($c['name'] ?? '', 150) . (! empty($c['description']) ? ' — ' . chat_ai_clean_text($c['description'], 200) : '');
            }
        } catch (Throwable $e) {
            // ignore
        }
        $lines[] = '';

        if ($isAdmin) {
            try {
                $users   = $conn->query("SELECT id, username, full_name, role, status, created_at FROM users ORDER BY id ASC LIMIT 200")->fetchAll();
                $lines[] = '### USERS (Admin only, ' . count($users) . ') | Admin URL: ' . $base . '/admin/pages/users.php';
                foreach ($users as $u) {
                    $lines[] = '- [#' . (int) $u['id'] . '] ' . chat_ai_clean_text($u['full_name'] ?: ($u['username'] ?? ''), 150)
                        . ' (username: ' . ($u['username'] ?? '') . ')'
                        . ' | Role: ' . ($u['role'] ?? '')
                        . ' | Status: ' . ($u['status'] ?? '')
                        . ' | Joined: ' . ($u['created_at'] ?? '');
                }
            } catch (Throwable $e) {
                // ignore
            }
            $lines[] = '';

            $schema  = chat_ai_database_schema($conn);
            $schemaLines = $schema !== '' ? explode("\n", $schema) : [];
            $lines[] = '### DATABASE SCHEMA (home database — ' . count($schemaLines) . ' tables, all columns)';
            $lines[] = $schema !== '' ? $schema : 'Schema unavailable.';
        }

        $context = implode("\n", $lines);
        if (mb_strlen($context) > 180000) {
            $context = mb_substr($context, 0, 180000) . "\n…[truncated]";
        }

        return $context;
    }
}

if (! function_exists('chat_ai_build_system_prompt')) {
    function chat_ai_build_system_prompt(string $basePrompt, int $conversationId, ?PDO $conn = null, string $externalContext = ''): string
    {
        $base      = trim($basePrompt);
        $knowledge = chat_ai_knowledge_context($conversationId, $conn, $externalContext);
        $mode      = chat_get_mode();

        $source = '';
        if ($conversationId > 0) {
            try {
                $conn = $conn ?: chat_pdo();
                $stmt = $conn->prepare("SELECT source FROM chat_conversations WHERE id = ? LIMIT 1");
                $stmt->execute([$conversationId]);
                $source = (string) ($stmt->fetchColumn() ?: '');
            } catch (Throwable $e) {
                $source = '';
            }
        }

        if ($source === 'admin_ai') {
            $modeBlock = "=== ADMIN AI ASSISTANT MODE ===\n"
                . "- You are answering the admin's own questions about the live database and system.\n"
                . '- Do NOT output any [[HANDOVER:...]] tag.';
        } elseif ($mode === 'ai') {
            $modeBlock = "=== CURRENT CHAT MODE: AI MODE ===\n"
                . "- You handle this conversation completely on your own, including any request for human support.\n"
                . "- Do NOT hand over to a human, agent or admin. Do NOT ask for contact details for handover. Do NOT say that information was sent to the support team. Do NOT output any [[HANDOVER:...]] tag.\n"
                . '- If a visitor asks to talk to a human/agent/admin, politely explain that you can help them directly and continue solving their issue yourself.';
        } else {
            $modeBlock = "=== CURRENT CHAT MODE: ADMIN MODE (AI + Admin) ===\n"
                . "- AI and Admin both work together. Answer normal questions yourself.\n"
                . '- If the visitor asks for human/agent/admin support, follow the handover instructions in your base prompt: collect details step by step, then output [[HANDOVER: ...]] at the very end so the admin is notified and can reply.';
        }

        $parts = array_filter([$base, $knowledge, $modeBlock], static fn ($v) => $v !== '');

        return implode("\n\n", $parts);
    }
}

if (! function_exists('chat_admin_ai_conversation')) {
    function chat_admin_ai_conversation(int $adminUserId, ?PDO $conn = null, bool $create = true): ?array
    {
        chat_ensure_tables();
        $conn       = $conn ?: chat_pdo();
        $visitorKey = 'admin_ai_' . $adminUserId;

        $stmt = $conn->prepare("SELECT * FROM chat_conversations WHERE site_id = 0 AND source = 'admin_ai' AND visitor_key = ? LIMIT 1");
        $stmt->execute([$visitorKey]);
        $conv = $stmt->fetch() ?: null;

        $identity = chat_session_identity();
        $name     = $identity['name'] !== '' ? $identity['name'] : 'Admin';
        $email    = $identity['email'];

        if ($conv) {
            try {
                $conn->prepare("UPDATE chat_conversations SET visitor_name = ?, visitor_email = ?, user_id = ?, ai_paused = 0, needs_human = 0, unread_admin = 0, updated_at = NOW() WHERE id = ?")
                    ->execute([$name, $email !== '' ? $email : null, $adminUserId, (int) $conv['id']]);
            } catch (Throwable $e) {
                // ignore
            }
            $conv['visitor_name']  = $name;
            $conv['visitor_email'] = $email;
            $conv['user_id']       = $adminUserId;

            return $conv;
        }

        if (! $create) {
            return null;
        }

        $conv = chat_get_or_create_conversation([
            'site_id'       => 0,
            'source'        => 'admin_ai',
            'visitor_key'   => $visitorKey,
            'visitor_name'  => $name,
            'visitor_email' => $email,
            'user_id'       => $adminUserId,
        ], $conn);

        try {
            $conn->prepare("UPDATE chat_conversations SET ai_paused = 0, needs_human = 0, unread_admin = 0, unread_visitor = 0 WHERE id = ?")->execute([(int) $conv['id']]);
        } catch (Throwable $e) {
            // ignore
        }

        return $conv;
    }
}

if (! function_exists('chat_ai_generate_reply')) {
    function chat_ai_generate_reply(int $conversationId, ?PDO $conn = null, string $externalContext = ''): array
    {
        $cfg = chat_ai_config();
        if ($cfg['api_key'] === '') {
            return ['ok' => false, 'error' => 'AI API key is not configured.'];
        }

        $conn = $conn ?: chat_pdo();
        $stmt = $conn->prepare("SELECT sender, message FROM chat_messages WHERE conversation_id = ? ORDER BY id DESC LIMIT 20");
        $stmt->execute([$conversationId]);
        $rows = array_reverse($stmt->fetchAll());

        if ($rows === []) {
            return ['ok' => false, 'error' => 'No messages to reply to.'];
        }

        $systemPrompt = chat_ai_build_system_prompt((string) $cfg['system_prompt'], $conversationId, $conn, $externalContext);

        if (function_exists('set_time_limit')) {
            @set_time_limit(60);
        }

        if ($cfg['provider'] === 'gemini') {
            $contents = [];
            foreach ($rows as $r) {
                $role       = $r['sender'] === 'visitor' ? 'user' : 'model';
                $contents[] = ['role' => $role, 'parts' => [['text' => (string) $r['message']]]];
            }

            $body = [
                'contents'         => $contents,
                'generationConfig' => ['temperature' => 0.7, 'maxOutputTokens' => 1200],
            ];
            if ($systemPrompt !== '') {
                $body['systemInstruction'] = ['parts' => [['text' => $systemPrompt]]];
            }

            $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($cfg['model']) . ':generateContent?key=' . rawurlencode($cfg['api_key']);
            $res = chat_ai_http_json($url, 'POST', ['Content-Type: application/json'], $body, 45);
            if (empty($res['ok'])) {
                return ['ok' => false, 'error' => (string) ($res['error'] ?? 'AI request failed.')];
            }

            $text = '';
            $parts = $res['data']['candidates'][0]['content']['parts'] ?? [];
            if (is_array($parts)) {
                foreach ($parts as $part) {
                    if (isset($part['text'])) {
                        $text .= (string) $part['text'];
                    }
                }
            }
            $text = trim($text);
            if ($text === '') {
                return ['ok' => false, 'error' => 'AI returned an empty response.'];
            }

            return ['ok' => true, 'reply' => $text];
        }

        // OpenAI-compatible providers (OpenAI, OpenRouter, Groq, Custom)
        if ($cfg['base_url'] === '') {
            return ['ok' => false, 'error' => 'AI Base URL is not configured.'];
        }

        $messages = [];
        if ($systemPrompt !== '') {
            $messages[] = ['role' => 'system', 'content' => $systemPrompt];
        }
        foreach ($rows as $r) {
            $messages[] = [
                'role'    => $r['sender'] === 'visitor' ? 'user' : 'assistant',
                'content' => (string) $r['message'],
            ];
        }

        $body = [
            'model'       => $cfg['model'],
            'messages'    => $messages,
            'temperature' => 0.7,
            'max_tokens'  => 1200,
        ];

        $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . $cfg['api_key']];
        if ($cfg['provider'] === 'openrouter') {
            $headers[] = 'HTTP-Referer: ' . (defined('SITE_URL') ? SITE_URL : 'http://localhost');
            $headers[] = 'X-Title: NUR LAB Chat';
        }

        $res = chat_ai_http_json($cfg['base_url'] . '/chat/completions', 'POST', $headers, $body, 45);
        if (empty($res['ok'])) {
            return ['ok' => false, 'error' => (string) ($res['error'] ?? 'AI request failed.')];
        }

        $text = trim((string) ($res['data']['choices'][0]['message']['content'] ?? ''));
        if ($text === '') {
            return ['ok' => false, 'error' => 'AI returned an empty response.'];
        }

        return ['ok' => true, 'reply' => $text];
    }
}

if (! function_exists('chat_ai_auto_reply')) {
    function chat_ai_auto_reply(int $conversationId, ?PDO $conn = null, string $externalContext = ''): array
    {
        if (! chat_ai_is_enabled()) {
            return ['ok' => false, 'error' => 'AI API key is not configured.'];
        }

        $conn = $conn ?: chat_pdo();

        // If an admin has taken over this conversation, AI stays silent.
        $source = '';
        try {
            $stmt = $conn->prepare("SELECT ai_paused, source FROM chat_conversations WHERE id = ? LIMIT 1");
            $stmt->execute([$conversationId]);
            $row = $stmt->fetch();
            if ($row) {
                $paused = (int) ($row['ai_paused'] ?? 0);
                $source = (string) ($row['source'] ?? '');
            } else {
                $paused = 0;
            }
            if ($paused === 1) {
                return ['ok' => false, 'paused' => true, 'error' => 'AI is paused for this conversation.'];
            }
        } catch (Throwable $e) {
            // ignore
        }

        $res = chat_ai_generate_reply($conversationId, $conn, $externalContext);
        if (empty($res['ok'])) {
            return $res;
        }

        $mode     = chat_get_mode();
        $text     = (string) $res['reply'];
        $handover = false;
        $summary  = '';

        if (preg_match('/\[\[HANDOVER(?::\s*(.*?))?\]\]/s', $text, $m)) {
            $handover = true;
            $summary  = trim((string) ($m[1] ?? ''));
            $text     = trim((string) preg_replace('/\[\[HANDOVER(?::\s*.*?)?\]\]/s', '', $text));
            if ($text === '') {
                $text = ($mode === 'ai')
                    ? 'আমি আপনাকে সরাসরি সাহায্য করতে পারি। আপনার সমস্যাটি বিস্তারিত বলুন।'
                    : 'আপনার তথ্য সাপোর্ট টিমের কাছে পাঠানো হয়েছে। শীঘ্রই সাপোর্ট টিম আপনার সাথে যোগাযোগ করবে।';
            }
        }

        $cfg = chat_ai_config();
        chat_add_message($conversationId, 'admin', $text, $cfg['assistant_name'], $conn);

        $isAdminAi = ($source === 'admin_ai');
        if ($handover) {
            if ($mode === 'admin' && ! $isAdminAi) {
                chat_flag_human_request($conversationId, $summary !== '' ? $summary : $text, $conn);
            } elseif ($mode === 'ai' && ! $isAdminAi) {
                try {
                    $conn->prepare("UPDATE chat_conversations SET needs_human = 0, handover_summary = NULL WHERE id = ?")->execute([$conversationId]);
                } catch (Throwable $e) {
                    // ignore
                }
            }
        }

        return ['ok' => true, 'reply' => $text, 'handover' => $handover];
    }
}

if (! function_exists('chat_set_ai_paused')) {
    function chat_set_ai_paused(int $conversationId, bool $paused, ?PDO $conn = null): void
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();

        if ($paused) {
            $conn->prepare("UPDATE chat_conversations SET ai_paused = 1, needs_human = 0, updated_at = NOW() WHERE id = ?")->execute([$conversationId]);
        } else {
            $conn->prepare("UPDATE chat_conversations SET ai_paused = 0, needs_human = 0, handover_summary = NULL, updated_at = NOW() WHERE id = ?")->execute([$conversationId]);
        }
    }
}

if (! function_exists('chat_admin_mark_handled')) {
    function chat_admin_mark_handled(int $conversationId, ?PDO $conn = null): void
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();
        $conn->prepare("UPDATE chat_conversations SET ai_paused = 1, needs_human = 0, updated_at = NOW() WHERE id = ?")->execute([$conversationId]);
    }
}

if (! function_exists('chat_flag_human_request')) {
    function chat_flag_human_request(int $conversationId, string $summary = '', ?PDO $conn = null): void
    {
        chat_ensure_tables();
        $conn = $conn ?: chat_pdo();
        $summary = mb_substr(trim($summary), 0, 1000);
        $conn->prepare("UPDATE chat_conversations SET needs_human = 1, handover_summary = ?, unread_admin = GREATEST(unread_admin, 1), status = 'open', updated_at = NOW() WHERE id = ?")->execute([$summary !== '' ? $summary : null, $conversationId]);
    }
}

if (! function_exists('chat_message_requests_human')) {
    function chat_message_requests_human(string $text): bool
    {
        $t = mb_strtolower(trim($text));
        if ($t === '') {
            return false;
        }
        $keywords = ['human', 'real person', 'live agent', 'support agent', 'talk to admin', 'talk to agent', 'talk to human', 'customer care', 'customer support', 'admin', 'agent', 'মানুষ', 'হিউম্যান', 'এজেন্ট', 'অ্যাডমিন', 'ম্যানেজার', 'অপারেটর', 'কাস্টমার কেয়ার', 'কাস্টমার সাপোর্ট'];
        foreach ($keywords as $kw) {
            if (mb_strpos($t, $kw) !== false) {
                return true;
            }
        }

        return false;
    }
}
