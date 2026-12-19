<?php

/**
 * Google AdSense placement manager helper library.
 *
 * Shared by the admin Ads Manager page and the frontend layout to control
 * which pages and positions display Google AdSense ad units.
 */

if (! function_exists('adsense_pdo')) {
    function adsense_pdo(): PDO
    {
        static $pdo = null;

        if ($pdo instanceof PDO) {
            return $pdo;
        }

        if (function_exists('gmeet_pdo')) {
            $pdo = gmeet_pdo();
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

if (! function_exists('adsense_ensure_tables')) {
    function adsense_ensure_tables(?PDO $conn = null): void
    {
        $conn = $conn ?: adsense_pdo();

        $conn->exec("CREATE TABLE IF NOT EXISTS adsense_placements (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(180) NOT NULL,
            page_keys TEXT NULL,
            position VARCHAR(50) NOT NULL DEFAULT 'below_header',
            ad_slot VARCHAR(64) NOT NULL DEFAULT '',
            custom_code TEXT NULL,
            status TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_adsense_status (status),
            KEY idx_adsense_position (position)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
}

if (! function_exists('adsense_page_options')) {
    function adsense_page_options(): array
    {
        $options = [
            'all'            => 'All Pages',
            'home'           => 'Home',
            'services'       => 'Services (List)',
            'service-detail' => 'Service Detail',
            'tools'          => 'Tools (List)',
            'tool-detail'    => 'Tool Detail',
            'blogs'          => 'Blogs (List)',
            'blog-detail'    => 'Blog Detail',
            'about'          => 'About Us',
            'pricing'        => 'Pricing',
            'team'           => 'Our Team',
            'saas-service'   => 'SaaS Service',
            'dynamic'        => 'All Dynamic Pages',
            'sitemap'        => 'Sitemap',
            'other'          => 'Other Pages',
        ];

        try {
            $conn = adsense_pdo();
            $rows = $conn->query("SELECT title, slug, status FROM dynamic_pages ORDER BY title ASC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $slug = trim((string) ($row['slug'] ?? ''));
                if ($slug === '') {
                    continue;
                }
                $title = trim((string) ($row['title'] ?? '')) ?: $slug;
                $label = 'Dynamic: ' . $title . ' (/' . $slug . ')';
                if (($row['status'] ?? '') !== 'Published') {
                    $label .= ' [Draft]';
                }
                $options['dynamic:' . $slug] = $label;
            }
        } catch (Throwable $e) {
            // dynamic_pages table may not exist yet
        }

        return $options;
    }
}

if (! function_exists('adsense_position_options')) {
    function adsense_position_options(): array
    {
        return [
            'below_header'   => 'Below Header (Top Banner)',
            'middle_content' => 'Middle of Content',
            'before_footer'  => 'Below Content (Before Footer)',
            'after_footer'   => 'Bottom of Page (After Footer)',
        ];
    }
}

if (! function_exists('adsense_current_page_key')) {
    function adsense_current_page_key(string $page = '', ?string $uri = null): string
    {
        $page = strtolower(trim($page));
        $path = strtolower((string) parse_url((string) ($uri ?? ($_SERVER['REQUEST_URI'] ?? '')), PHP_URL_PATH));

        if ($page === 'home' || $path === '' || preg_match('#/(index\.php)?$#', $path)) {
            return 'home';
        }

        if ($page === 'services') {
            if (str_contains($path, 'service_detail.php') || preg_match('#/service/[^/]+#', $path)) {
                return 'service-detail';
            }
            return 'services';
        }

        if ($page === 'tools') {
            if (str_contains($path, 'tool_detail.php') || preg_match('#/tool/[^/]+#', $path)) {
                return 'tool-detail';
            }
            return 'tools';
        }

        if ($page === 'blogs') {
            if (str_contains($path, 'blog-single.php') || str_contains($path, 'blog_detail.php') || preg_match('#/blog/[^/]+#', $path)) {
                return 'blog-detail';
            }
            return 'blogs';
        }

        if (in_array($page, ['about', 'pricing', 'team', 'saas-service', 'sitemap'], true)) {
            return $page;
        }

        if ($page === 'dynamic') {
            $slug = '';
            if (preg_match('#/page/([^/]+)#', $path, $m)) {
                $slug = urldecode($m[1]);
            } elseif (! empty($_GET['slug'])) {
                $slug = (string) $_GET['slug'];
            }
            $slug = preg_replace('/[^A-Za-z0-9\-_]/', '', $slug);
            return $slug !== '' ? 'dynamic:' . $slug : 'dynamic';
        }

        return $page !== '' ? $page : 'other';
    }
}

if (! function_exists('adsense_get_placements')) {
    function adsense_get_placements(?PDO $conn = null, bool $activeOnly = false): array
    {
        $conn = $conn ?: adsense_pdo();
        adsense_ensure_tables($conn);

        $sql = 'SELECT * FROM adsense_placements';
        if ($activeOnly) {
            $sql .= ' WHERE status = 1';
        }
        $sql .= ' ORDER BY id ASC';

        $rows = $conn->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $decoded = json_decode((string) ($row['page_keys'] ?? ''), true);
            if (! is_array($decoded)) {
                $decoded = array_filter(array_map('trim', explode(',', (string) ($row['page_keys'] ?? ''))));
            }
            $row['page_keys_array'] = array_values(array_unique(array_map('strval', $decoded)));
        }
        unset($row);

        return $rows;
    }
}

if (! function_exists('adsense_placement_matches')) {
    function adsense_placement_matches(array $placement, string $pageKey): bool
    {
        $keys = $placement['page_keys_array'] ?? [];
        if (in_array('all', $keys, true) || in_array('*', $keys, true)) {
            return true;
        }

        if (in_array($pageKey, $keys, true)) {
            return true;
        }

        if (str_starts_with($pageKey, 'dynamic:') && in_array('dynamic', $keys, true)) {
            return true;
        }

        return false;
    }
}

if (! function_exists('adsense_page_has_active_placement')) {
    function adsense_page_has_active_placement(string $pageKey): bool
    {
        try {
            $publisherId = trim((string) setting('seo_google_adsense', ''));
            if ($publisherId === '') {
                return false;
            }
            foreach (adsense_get_placements(null, true) as $placement) {
                if (adsense_placement_matches($placement, $pageKey) && adsense_ad_html($placement, $publisherId) !== '') {
                    return true;
                }
            }
        } catch (Throwable $e) {
            return false;
        }

        return false;
    }
}

if (! function_exists('adsense_ad_html')) {
    function adsense_ad_html(array $placement, string $publisherId): string
    {
        $custom = trim((string) ($placement['custom_code'] ?? ''));
        if ($custom !== '') {
            return $custom;
        }

        $publisherId = trim($publisherId);
        if ($publisherId === '') {
            return '';
        }

        $slot = preg_replace('/[^0-9]/', '', (string) ($placement['ad_slot'] ?? ''));
        if ($slot === '') {
            return '';
        }

        $name   = htmlspecialchars((string) ($placement['name'] ?? ''), ENT_QUOTES, 'UTF-8');
        $client = htmlspecialchars($publisherId, ENT_QUOTES, 'UTF-8');

        return '<div class="adsense-slot" data-adsense-placement="' . $name . '" style="margin: 1.25rem auto; max-width: 970px; text-align: center;">'
            . '<ins class="adsbygoogle" style="display:block" data-ad-client="' . $client . '" data-ad-slot="' . $slot . '" data-ad-format="auto" data-full-width-responsive="true"></ins>'
            . '<script>(adsbygoogle = window.adsbygoogle || []).push({});</script>'
            . '</div>';
    }
}

if (! function_exists('adsense_inject_middle')) {
    function adsense_inject_middle(string $html, string $adHtml): string
    {
        if ($adHtml === '' || trim($html) === '') {
            return $html;
        }

        foreach (['~</section>~i', '~</article>~i', '~</p>~i'] as $pattern) {
            $count = preg_match_all($pattern, $html, $matches, PREG_OFFSET_CAPTURE);
            if ($count > 0) {
                $idx = (int) floor(($count - 1) / 2);
                $pos = $matches[0][$idx][1] + strlen($matches[0][$idx][0]);
                return substr($html, 0, $pos) . "\n" . $adHtml . "\n" . substr($html, $pos);
            }
        }

        return $html . "\n" . $adHtml;
    }
}

if (! function_exists('adsense_render_position')) {
    function adsense_render_position(string $position, string $pageKey, string $contentHtml = ''): string
    {
        static $placements = null;

        if ($placements === null) {
            try {
                $placements = adsense_get_placements(null, true);
            } catch (Throwable $e) {
                $placements = [];
            }
        }

        $publisherId = '';
        try {
            $publisherId = trim((string) setting('seo_google_adsense', ''));
        } catch (Throwable $e) {
            $publisherId = '';
        }

        if ($publisherId === '') {
            return '';
        }

        $out = [];
        foreach ($placements as $placement) {
            if ((string) ($placement['position'] ?? '') !== $position) {
                continue;
            }
            if (! adsense_placement_matches($placement, $pageKey)) {
                continue;
            }
            $html = adsense_ad_html($placement, $publisherId);
            if ($html !== '') {
                $out[] = $html;
            }
        }

        return implode("\n", $out);
    }
}
