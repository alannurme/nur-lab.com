<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Services";
$current_page = "services.php";

$db = new Database();
$conn = $db->getConnection();

// Ensure optional Fiverr-style columns exist (tags, faqs, extras, requirements, etc.)
$serviceCols = [];
try {
    $serviceCols = $conn->query('SHOW COLUMNS FROM services')->fetchAll(PDO::FETCH_COLUMN);
    if (! in_array('tags', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN tags TEXT NULL AFTER features');
        $serviceCols[] = 'tags';
    }
    if (! in_array('faqs', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN faqs TEXT NULL AFTER tags');
        $serviceCols[] = 'faqs';
    }
    if (! in_array('subcategory', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN subcategory VARCHAR(150) NULL AFTER category');
        $serviceCols[] = 'subcategory';
    }
    if (! in_array('attributes', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN attributes TEXT NULL AFTER subcategory');
        $serviceCols[] = 'attributes';
    }
    if (! in_array('video_url', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN video_url VARCHAR(500) NULL AFTER image');
        $serviceCols[] = 'video_url';
    }
    if (! in_array('documents', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN documents TEXT NULL AFTER video_url');
        $serviceCols[] = 'documents';
    }
    if (! in_array('extras', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN extras TEXT NULL AFTER packages');
        $serviceCols[] = 'extras';
    }
    if (! in_array('requirements', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN requirements TEXT NULL AFTER extras');
        $serviceCols[] = 'requirements';
    }
    if (! in_array('meta_title', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN meta_title VARCHAR(255) NULL AFTER requirements');
        $serviceCols[] = 'meta_title';
    }
    if (! in_array('meta_description', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN meta_description TEXT NULL AFTER meta_title');
        $serviceCols[] = 'meta_description';
    }
    if (! in_array('meta_keywords', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN meta_keywords VARCHAR(500) NULL AFTER meta_description');
        $serviceCols[] = 'meta_keywords';
    }
    if (! in_array('meta_robots', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN meta_robots VARCHAR(100) NULL AFTER meta_keywords');
        $serviceCols[] = 'meta_robots';
    }
    if (! in_array('og_image', $serviceCols, true)) {
        $conn->exec('ALTER TABLE services ADD COLUMN og_image VARCHAR(500) NULL AFTER meta_robots');
        $serviceCols[] = 'og_image';
    }
} catch (Throwable $e) {
    // ignore schema check failures
}

$message = '';
$error = '';
$action = isset($_GET['action']) ? (string) $_GET['action'] : 'list';
$edit_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// List filters (GET)
$filterQ = trim((string) ($_GET['q'] ?? ''));
$filterCategory = trim((string) ($_GET['category'] ?? ''));
$filterService = (int) ($_GET['service'] ?? 0);
$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterType = trim((string) ($_GET['type'] ?? ''));
$filterSort = trim((string) ($_GET['sort'] ?? 'default'));
if (! in_array($filterStatus, ['active', 'inactive', 'draft'], true)) {
    $filterStatus = '';
}
if (! in_array($filterType, ['packages', 'external', 'none'], true)) {
    $filterType = '';
}
if (! in_array($filterSort, ['default', 'newest', 'oldest', 'price_asc', 'price_desc', 'title_asc'], true)) {
    $filterSort = 'default';
}
$listFilters = [];
if ($filterQ !== '') {
    $listFilters['q'] = $filterQ;
}
if ($filterCategory !== '') {
    $listFilters['category'] = $filterCategory;
}
if ($filterService > 0) {
    $listFilters['service'] = $filterService;
}
if ($filterStatus !== '') {
    $listFilters['status'] = $filterStatus;
}
if ($filterType !== '') {
    $listFilters['type'] = $filterType;
}
if ($filterSort !== 'default') {
    $listFilters['sort'] = $filterSort;
}
$filterQuery = http_build_query($listFilters);
$hasActiveFilters = ! empty($listFilters);

function svcGigSlugify(string $text): string
{
    $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $text), '-'));
    return $slug !== '' ? $slug : 'service';
}

function svcGigUniqueSlug(PDO $conn, string $base, int $ignoreId = 0): string
{
    $slug = $base;
    $suffix = 2;
    while (true) {
        $stmt = $conn->prepare('SELECT id FROM services WHERE slug = ? AND id != ? LIMIT 1');
        $stmt->execute([$slug, $ignoreId]);
        if (! $stmt->fetch()) {
            return $slug;
        }
        $slug = $base . '-' . $suffix;
        $suffix++;
    }
}

function svcGigUploadImage(array $file, string &$err): ?string
{
    if (! isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $err = 'Image upload failed. Please try again.';
        return null;
    }
    $valErr = null;
    $ext = security_validate_image_upload((string) ($file['tmp_name'] ?? ''), (string) ($file['name'] ?? ''), 5 * 1024 * 1024, $valErr);
    if ($ext === null) {
        $err = $valErr ?: 'Only JPG, PNG, WEBP, or GIF images are allowed.';
        return null;
    }
    $dir = LEGACY_PUBLIC . 'uploads/services/';
    if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
        $err = 'Could not create the upload directory.';
        return null;
    }
    $filename = 'service_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (! move_uploaded_file($file['tmp_name'], $dir . $filename)) {
        $err = 'Could not save the uploaded image.';
        return null;
    }
    return 'uploads/services/' . $filename;
}

function svcGigNormalizeImageUrl(string $url): ?string
{
    $url = trim($url);
    if ($url === '') {
        return null;
    }
    if (preg_match('#^https?://#i', $url) && filter_var($url, FILTER_VALIDATE_URL)) {
        return $url;
    }
    if (str_starts_with($url, '/') || str_starts_with($url, 'uploads/')) {
        return $url;
    }
    return null;
}

function svcGigDefaultPackages(): array
{
    return [
        [
            'name' => 'Basic',
            'price' => '',
            'delivery' => 3,
            'revisions' => '1',
            'description' => '',
            'features' => [''],
            'is_popular' => false,
        ],
        [
            'name' => 'Standard',
            'price' => '',
            'delivery' => 5,
            'revisions' => '2',
            'description' => '',
            'features' => [''],
            'is_popular' => false,
        ],
        [
            'name' => 'Premium',
            'price' => '',
            'delivery' => 7,
            'revisions' => '3',
            'description' => '',
            'features' => [''],
            'is_popular' => false,
        ],
    ];
}

function svcGigPackageStats(array $svc): array
{
    $pkgs = ! empty($svc['packages']) ? json_decode((string) $svc['packages'], true) : [];
    if (! is_array($pkgs)) {
        $pkgs = [];
    }
    $minPrice = (float) ($svc['price'] ?? 0);
    if ($minPrice <= 0 && ! empty($pkgs)) {
        $prices = array_map(static fn ($p) => (float) ($p['price'] ?? 0), $pkgs);
        $minPrice = ! empty($prices) ? min($prices) : 0;
    }
    return ['count' => count($pkgs), 'min_price' => $minPrice];
}

// Handle toggle / delete / bulk actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    $redirectWith = static function (array $params) use ($listFilters): void {
        header('Location: services.php?' . http_build_query(array_merge($listFilters, $params)));
        exit;
    };

    $bulkAction = (string) $_POST['bulk_action'];
    $targetId = (int) ($_POST['id'] ?? 0);
    $selectedIds = $_POST['ids'] ?? [];
    if (! is_array($selectedIds)) {
        $selectedIds = [];
    }
    $selectedIds = array_values(array_unique(array_filter(array_map('intval', $selectedIds), static fn ($v) => $v > 0)));

    if ($targetId > 0 && $bulkAction === 'toggle') {
        $stmt = $conn->prepare('SELECT status FROM services WHERE id = ?');
        $stmt->execute([$targetId]);
        $current = $stmt->fetchColumn();
        if ($current !== false) {
            $newStatus = $current === 'active' ? 'inactive' : 'active';
            $stmt = $conn->prepare('UPDATE services SET status = ?, updated_at = NOW() WHERE id = ?');
            $stmt->execute([$newStatus, $targetId]);
            $redirectWith(['msg' => 'Service status updated successfully.']);
        }
    } elseif ($targetId > 0 && $bulkAction === 'delete') {
        $stmt = $conn->prepare('DELETE FROM services WHERE id = ?');
        $stmt->execute([$targetId]);
        $redirectWith(['msg' => 'Service deleted successfully.']);
    } elseif (in_array($bulkAction, ['bulk_activate', 'bulk_deactivate', 'bulk_delete'], true)) {
        if (empty($selectedIds)) {
            $redirectWith(['err' => 'Please select at least one service first.']);
        }
        $placeholders = implode(', ', array_fill(0, count($selectedIds), '?'));
        if ($bulkAction === 'bulk_delete') {
            $stmt = $conn->prepare('DELETE FROM services WHERE id IN (' . $placeholders . ')');
            $stmt->execute($selectedIds);
            $affected = $stmt->rowCount();
            $redirectWith(['msg' => $affected . ' service' . ($affected === 1 ? '' : 's') . ' deleted successfully.']);
        } else {
            $newStatus = $bulkAction === 'bulk_activate' ? 'active' : 'inactive';
            $stmt = $conn->prepare('UPDATE services SET status = ?, updated_at = NOW() WHERE id IN (' . $placeholders . ')');
            $stmt->execute(array_merge([$newStatus], $selectedIds));
            $affected = $stmt->rowCount();
            $redirectWith(['msg' => $affected . ' service' . ($affected === 1 ? '' : 's') . ' updated successfully.']);
        }
    }
}

// Load categories
$categories = $conn->query('SELECT id, name, icon, is_active FROM service_categories ORDER BY display_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);

// Default form values
$form = [
    'title' => '',
    'slug' => '',
    'category_id' => '',
    'short_description' => '',
    'description' => '',
    'icon' => 'fa-briefcase',
    'image' => '',
    'gallery' => [],
    'gallery_urls' => '',
    'highlights' => [],
    'tags' => ['', '', '', '', ''],
    'faqs' => [],
    'packages' => svcGigDefaultPackages(),
    'popular_package' => -1,
    'external_url' => '',
    'status' => 'active',
    'display_order' => 0,
    'subcategory' => '',
    'attributes' => [],
    'video_url' => '',
    'documents' => [],
    'extras' => [],
    'requirements' => [],
    'meta_title' => '',
    'meta_description' => '',
    'meta_keywords' => '',
    'meta_robots' => 'index, follow',
    'og_image' => '',
];

$edit_service = null;
if ($action === 'edit' && $edit_id > 0) {
    $stmt = $conn->prepare('SELECT * FROM services WHERE id = ?');
    $stmt->execute([$edit_id]);
    $edit_service = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit_service) {
        $form['title'] = (string) $edit_service['title'];
        $form['slug'] = (string) $edit_service['slug'];
        $form['category_id'] = (string) ($edit_service['category_id'] ?? '');
        $form['short_description'] = (string) ($edit_service['short_description'] ?? '');
        $form['description'] = (string) ($edit_service['description'] ?? '');
        $form['icon'] = (string) ($edit_service['icon'] ?? 'fa-briefcase');
        $form['image'] = (string) ($edit_service['image'] ?? '');

        $galleryDecoded = ! empty($edit_service['featured_image']) ? json_decode((string) $edit_service['featured_image'], true) : [];
        $form['gallery'] = is_array($galleryDecoded) ? array_values(array_filter(array_map('strval', $galleryDecoded))) : [];

        $featuresDecoded = ! empty($edit_service['features']) ? json_decode((string) $edit_service['features'], true) : [];
        $form['highlights'] = is_array($featuresDecoded) ? array_values(array_map('strval', $featuresDecoded)) : [];

        $tagsDecoded = ! empty($edit_service['tags'] ?? '') ? json_decode((string) $edit_service['tags'], true) : [];
        $tagsDecoded = is_array($tagsDecoded) ? array_map('strval', $tagsDecoded) : [];
        $form['tags'] = array_pad(array_slice($tagsDecoded, 0, 5), 5, '');

        $faqsDecoded = ! empty($edit_service['faqs'] ?? '') ? json_decode((string) $edit_service['faqs'], true) : [];
        $form['faqs'] = [];
        if (is_array($faqsDecoded)) {
            foreach ($faqsDecoded as $faq) {
                if (! empty($faq['q']) || ! empty($faq['a'])) {
                    $form['faqs'][] = ['q' => (string) ($faq['q'] ?? ''), 'a' => (string) ($faq['a'] ?? '')];
                }
            }
        }

        $packagesDecoded = ! empty($edit_service['packages']) ? json_decode((string) $edit_service['packages'], true) : [];
        $defaults = svcGigDefaultPackages();
        $form['packages'] = $defaults;
        if (is_array($packagesDecoded) && ! empty($packagesDecoded)) {
            foreach (array_values($packagesDecoded) as $i => $pkg) {
                if ($i > 2) {
                    break;
                }
                $form['packages'][$i] = [
                    'name' => (string) ($pkg['name'] ?? $defaults[$i]['name']),
                    'price' => isset($pkg['price']) && $pkg['price'] !== '' ? (string) $pkg['price'] : '',
                    'delivery' => isset($pkg['delivery']) && $pkg['delivery'] !== '' ? (int) $pkg['delivery'] : $defaults[$i]['delivery'],
                    'revisions' => isset($pkg['revisions']) ? (string) $pkg['revisions'] : (string) $defaults[$i]['revisions'],
                    'description' => (string) ($pkg['description'] ?? ''),
                    'features' => ! empty($pkg['features']) && is_array($pkg['features']) ? array_values(array_map('strval', $pkg['features'])) : [''],
                    'is_popular' => ! empty($pkg['is_popular']),
                ];
                if (! empty($pkg['is_popular'])) {
                    $form['popular_package'] = $i;
                }
            }
        } elseif (! empty($edit_service['price']) && (float) $edit_service['price'] > 0) {
            $form['packages'][0]['price'] = (string) $edit_service['price'];
        }

        $form['external_url'] = (string) ($edit_service['external_url'] ?? '');
        $form['status'] = (string) ($edit_service['status'] ?? 'active') === 'active' ? 'active' : 'inactive';
        $form['display_order'] = (int) ($edit_service['display_order'] ?? 0);

        $form['subcategory'] = (string) ($edit_service['subcategory'] ?? '');
        $form['video_url'] = (string) ($edit_service['video_url'] ?? '');

        $attrsDecoded = ! empty($edit_service['attributes'] ?? '') ? json_decode((string) $edit_service['attributes'], true) : [];
        $form['attributes'] = [];
        if (is_array($attrsDecoded)) {
            foreach ($attrsDecoded as $attr) {
                if (! empty($attr['name']) || ! empty($attr['value'])) {
                    $form['attributes'][] = ['name' => (string) ($attr['name'] ?? ''), 'value' => (string) ($attr['value'] ?? '')];
                }
            }
        }

        $docsDecoded = ! empty($edit_service['documents'] ?? '') ? json_decode((string) $edit_service['documents'], true) : [];
        $form['documents'] = [];
        if (is_array($docsDecoded)) {
            foreach ($docsDecoded as $doc) {
                if (! empty($doc['url'])) {
                    $form['documents'][] = ['title' => (string) ($doc['title'] ?? ''), 'url' => (string) ($doc['url'] ?? '')];
                }
            }
        }

        $extrasDecoded = ! empty($edit_service['extras'] ?? '') ? json_decode((string) $edit_service['extras'], true) : [];
        $form['extras'] = [];
        if (is_array($extrasDecoded)) {
            foreach ($extrasDecoded as $extra) {
                if (! empty($extra['name'])) {
                    $form['extras'][] = [
                        'name' => (string) ($extra['name'] ?? ''),
                        'price' => isset($extra['price']) ? (string) $extra['price'] : '',
                        'delivery' => isset($extra['delivery']) ? (string) $extra['delivery'] : '',
                        'description' => (string) ($extra['description'] ?? ''),
                    ];
                }
            }
        }

        $reqsDecoded = ! empty($edit_service['requirements'] ?? '') ? json_decode((string) $edit_service['requirements'], true) : [];
        $form['requirements'] = [];
        if (is_array($reqsDecoded)) {
            foreach ($reqsDecoded as $req) {
                if (! empty($req['question'])) {
                    $form['requirements'][] = [
                        'question' => (string) ($req['question'] ?? ''),
                        'type' => in_array((string) ($req['type'] ?? 'text'), ['text', 'choice', 'file'], true) ? (string) $req['type'] : 'text',
                        'options' => is_array($req['options'] ?? null) ? implode(', ', array_map('strval', $req['options'])) : (string) ($req['options'] ?? ''),
                        'required' => ! empty($req['required']),
                    ];
                }
            }
        }

        $form['meta_title'] = (string) ($edit_service['meta_title'] ?? '');
        $form['meta_description'] = (string) ($edit_service['meta_description'] ?? '');
        $form['meta_keywords'] = (string) ($edit_service['meta_keywords'] ?? '');
        $robotsVal = (string) ($edit_service['meta_robots'] ?? '');
        $form['meta_robots'] = in_array($robotsVal, ['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'], true) ? $robotsVal : 'index, follow';
        $form['og_image'] = (string) ($edit_service['og_image'] ?? '');

        $statusVal = (string) ($edit_service['status'] ?? 'active');
        $form['status'] = in_array($statusVal, ['active', 'inactive', 'draft'], true) ? $statusVal : 'inactive';
        $form['display_order'] = (int) ($edit_service['display_order'] ?? 0);
    } else {
        $action = 'list';
        $edit_id = 0;
    }
}

// Handle save
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_service'])) {
    $title = trim((string) ($_POST['title'] ?? ''));
    $slugInput = trim((string) ($_POST['slug'] ?? ''));
    $categoryId = (int) ($_POST['category_id'] ?? 0);
    $shortDescription = trim((string) ($_POST['short_description'] ?? ''));
    $description = trim((string) ($_POST['description'] ?? ''));
    $icon = trim((string) ($_POST['icon'] ?? ''));
    $externalUrl = trim((string) ($_POST['external_url'] ?? ''));
    $statusRaw = (string) ($_POST['status'] ?? 'active');
    $status = in_array($statusRaw, ['active', 'inactive', 'draft'], true) ? $statusRaw : 'active';
    $displayOrder = (int) ($_POST['display_order'] ?? 0);
    $existingImage = trim((string) ($_POST['existing_image'] ?? ''));
    $imageUrl = trim((string) ($_POST['image_url'] ?? ''));
    $galleryUrlsRaw = trim((string) ($_POST['gallery_urls'] ?? ''));
    $removeGallery = array_map('intval', (array) ($_POST['remove_gallery'] ?? []));
    $popularIndex = isset($_POST['popular_package']) && $_POST['popular_package'] !== '' ? (int) $_POST['popular_package'] : -1;
    $subcategory = trim((string) ($_POST['subcategory'] ?? ''));
    $videoUrl = trim((string) ($_POST['video_url'] ?? ''));
    $metaTitle = trim((string) ($_POST['meta_title'] ?? ''));
    $metaDescription = trim((string) ($_POST['meta_description'] ?? ''));
    $metaKeywords = trim((string) ($_POST['meta_keywords'] ?? ''));
    $metaRobotsRaw = trim((string) ($_POST['meta_robots'] ?? 'index, follow'));
    $metaRobots = in_array($metaRobotsRaw, ['index, follow', 'noindex, follow', 'index, nofollow', 'noindex, nofollow'], true) ? $metaRobotsRaw : 'index, follow';
    $ogImage = trim((string) ($_POST['og_image'] ?? ''));

    // Gig attributes / specifications
    $attributesInput = (array) ($_POST['attributes'] ?? []);
    $attributes = [];
    $formAttributes = [];
    foreach ($attributesInput as $attr) {
        if (! is_array($attr)) {
            continue;
        }
        $aName = trim((string) ($attr['name'] ?? ''));
        $aValue = trim((string) ($attr['value'] ?? ''));
        if ($aName === '' && $aValue === '') {
            continue;
        }
        $formAttributes[] = ['name' => $aName, 'value' => $aValue];
        if ($aName !== '' && $aValue !== '') {
            $attributes[] = ['name' => mb_substr($aName, 0, 80), 'value' => mb_substr($aValue, 0, 200)];
        }
    }

    // Portfolio documents
    $documentsInput = (array) ($_POST['documents'] ?? []);
    $documents = [];
    $formDocuments = [];
    foreach ($documentsInput as $doc) {
        if (! is_array($doc)) {
            continue;
        }
        $dTitle = trim((string) ($doc['title'] ?? ''));
        $dUrl = trim((string) ($doc['url'] ?? ''));
        if ($dTitle === '' && $dUrl === '') {
            continue;
        }
        $formDocuments[] = ['title' => $dTitle, 'url' => $dUrl];
        if ($dUrl !== '') {
            $documents[] = ['title' => $dTitle !== '' ? mb_substr($dTitle, 0, 100) : 'Document', 'url' => $dUrl];
        }
    }

    // Gig extras / add-ons
    $extrasInput = (array) ($_POST['extras'] ?? []);
    $extras = [];
    $formExtras = [];
    foreach ($extrasInput as $extra) {
        if (! is_array($extra)) {
            continue;
        }
        $eName = trim((string) ($extra['name'] ?? ''));
        $ePriceRaw = trim((string) ($extra['price'] ?? ''));
        $eDeliveryRaw = trim((string) ($extra['delivery'] ?? ''));
        $eDesc = trim((string) ($extra['description'] ?? ''));
        if ($eName === '' && $ePriceRaw === '' && $eDesc === '') {
            continue;
        }
        $formExtras[] = ['name' => $eName, 'price' => $ePriceRaw, 'delivery' => $eDeliveryRaw, 'description' => $eDesc];
        if ($eName !== '' && $ePriceRaw !== '' && is_numeric($ePriceRaw)) {
            $extras[] = [
                'name' => mb_substr($eName, 0, 100),
                'price' => (float) $ePriceRaw,
                'delivery' => $eDeliveryRaw !== '' ? max(0, (int) $eDeliveryRaw) : 0,
                'description' => mb_substr($eDesc, 0, 300),
            ];
        }
    }

    // Buyer requirements
    $requirementsInput = (array) ($_POST['requirements'] ?? []);
    $requirements = [];
    $formRequirements = [];
    foreach ($requirementsInput as $req) {
        if (! is_array($req)) {
            continue;
        }
        $rQuestion = trim((string) ($req['question'] ?? ''));
        $rType = (string) ($req['type'] ?? 'text');
        if (! in_array($rType, ['text', 'choice', 'file'], true)) {
            $rType = 'text';
        }
        $rOptionsRaw = trim((string) ($req['options'] ?? ''));
        $rRequired = ! empty($req['required']);
        if ($rQuestion === '' && $rOptionsRaw === '') {
            continue;
        }
        $formRequirements[] = ['question' => $rQuestion, 'type' => $rType, 'options' => $rOptionsRaw, 'required' => $rRequired];
        if ($rQuestion !== '') {
            $rOptions = [];
            if ($rType === 'choice') {
                foreach (preg_split('/\r\n|\r|\n|,/', $rOptionsRaw) as $opt) {
                    $opt = trim($opt);
                    if ($opt !== '') {
                        $rOptions[] = mb_substr($opt, 0, 100);
                    }
                }
            }
            $requirements[] = [
                'question' => mb_substr($rQuestion, 0, 200),
                'type' => $rType,
                'options' => $rOptions,
                'required' => $rRequired,
            ];
        }
    }

    $categoryName = '';
    $categoryIdVal = null;
    foreach ($categories as $cat) {
        if ((int) $cat['id'] === $categoryId) {
            $categoryName = (string) $cat['name'];
            $categoryIdVal = $categoryId;
            break;
        }
    }

    $highlightsRaw = $_POST['highlights'] ?? [];
    $highlights = [];
    $formHighlights = [];
    if (is_array($highlightsRaw)) {
        foreach ($highlightsRaw as $h) {
            $h = trim((string) $h);
            $formHighlights[] = $h;
            if ($h !== '') {
                $highlights[] = $h;
            }
        }
    } else {
        foreach (preg_split('/\r\n|\r|\n/', (string) $highlightsRaw) as $line) {
            $line = trim($line);
            $formHighlights[] = $line;
            if ($line !== '') {
                $highlights[] = $line;
            }
        }
    }

    $tagsRaw = (array) ($_POST['tags'] ?? []);
    $tags = [];
    $formTags = [];
    for ($i = 0; $i < 5; $i++) {
        $t = trim((string) ($tagsRaw[$i] ?? ''));
        $formTags[] = $t;
        if ($t !== '') {
            $tags[] = mb_substr($t, 0, 20);
        }
    }

    $faqQ = (array) ($_POST['faq_q'] ?? []);
    $faqA = (array) ($_POST['faq_a'] ?? []);
    $faqs = [];
    $formFaqs = [];
    foreach ($faqQ as $i => $qRaw) {
        $q = trim((string) $qRaw);
        $a = trim((string) ($faqA[$i] ?? ''));
        if ($q !== '' || $a !== '') {
            $formFaqs[] = ['q' => $q, 'a' => $a];
        }
        if ($q !== '' && $a !== '') {
            $faqs[] = ['q' => $q, 'a' => $a];
        }
    }
    $faqs = array_slice($faqs, 0, 10);
    $formFaqs = array_slice($formFaqs, 0, 10);

    $packagesInput = (array) ($_POST['packages'] ?? []);
    $packages = [];
    $formPackages = svcGigDefaultPackages();
    foreach ($packagesInput as $idx => $pkg) {
        $idx = (int) $idx;
        if ($idx < 0 || $idx > 2 || ! is_array($pkg)) {
            continue;
        }
        $pName = trim((string) ($pkg['name'] ?? ''));
        $pPriceRaw = trim((string) ($pkg['price'] ?? ''));
        $pDeliveryRaw = trim((string) ($pkg['delivery'] ?? ''));
        $pDelivery = $pDeliveryRaw !== '' ? (int) $pDeliveryRaw : 0;
        $pRevisions = trim((string) ($pkg['revisions'] ?? ''));
        $pRevisionsNorm = '';
        if (strtolower($pRevisions) === 'unlimited') {
            $pRevisionsNorm = 'Unlimited';
        } elseif ($pRevisions !== '' && is_numeric($pRevisions)) {
            $pRevisionsNorm = (string) max(0, (int) $pRevisions);
        }
        $pDesc = trim((string) ($pkg['description'] ?? ''));
        $pFeatures = [];
        foreach ((array) ($pkg['features'] ?? []) as $f) {
            $f = trim((string) $f);
            if ($f !== '') {
                $pFeatures[] = $f;
            }
        }
        $formPackages[$idx] = [
            'name' => $pName,
            'price' => $pPriceRaw,
            'delivery' => $pDeliveryRaw,
            'revisions' => $pRevisionsNorm,
            'description' => $pDesc,
            'features' => ! empty($pFeatures) ? $pFeatures : [''],
            'is_popular' => ($idx === $popularIndex),
        ];
        if ($pName !== '' && $pPriceRaw !== '' && is_numeric($pPriceRaw)) {
            $packages[] = [
                'name' => $pName,
                'price' => (float) $pPriceRaw,
                'delivery' => $pDelivery,
                'revisions' => $pRevisionsNorm !== '' ? $pRevisionsNorm : '0',
                'description' => $pDesc,
                'features' => $pFeatures,
                'is_popular' => ($idx === $popularIndex),
            ];
        }
    }
    ksort($formPackages);
    $formPackages = array_values($formPackages);

    if ($title === '') {
        $error = 'Gig title is required.';
    } elseif (mb_strlen($title) > 80) {
        $error = 'Gig title must be 80 characters or fewer.';
    } elseif ($categoryIdVal === null) {
        $error = 'Please select a category for this gig.';
    } elseif ($description === '') {
        $error = 'Full description is required.';
    } elseif (mb_strlen($description) > 1200) {
        $error = 'Full description must be 1,200 characters or fewer.';
    } elseif ($externalUrl !== '' && ! filter_var($externalUrl, FILTER_VALIDATE_URL)) {
        $error = 'External URL must be a valid URL (e.g. https://example.com).';
    } elseif ($videoUrl !== '' && ! filter_var($videoUrl, FILTER_VALIDATE_URL)) {
        $error = 'Gig video URL must be a valid URL (e.g. https://www.youtube.com/watch?v=...).';
    } elseif (mb_strlen($metaTitle) > 255) {
        $error = 'SEO meta title must be 255 characters or fewer.';
    } elseif (mb_strlen($metaDescription) > 500) {
        $error = 'SEO meta description must be 500 characters or fewer.';
    } elseif (mb_strlen($metaKeywords) > 500) {
        $error = 'SEO keywords must be 500 characters or fewer.';
    } elseif ($ogImage !== '' && svcGigNormalizeImageUrl($ogImage) === null) {
        $error = 'OG image URL is invalid. Use http(s):// or uploads/ path.';
    } elseif ($externalUrl === '' && empty($packages)) {
        $error = 'Please add at least the Basic package with a name and price (or set an external URL).';
    }

    if ($error === '' && ! empty($documents)) {
        foreach ($documents as $doc) {
            $dUrl = $doc['url'];
            if (! filter_var($dUrl, FILTER_VALIDATE_URL) && ! str_starts_with($dUrl, '/') && ! str_starts_with($dUrl, 'uploads/')) {
                $error = 'Invalid document URL: ' . $dUrl;
                break;
            }
        }
    }

    if ($error === '' && ! empty($packages)) {
        foreach ($packages as $pkg) {
            if ((int) $pkg['delivery'] <= 0) {
                $error = 'Delivery time (days) is required for each included package.';
                break;
            }
        }
    }

    $image = $existingImage;
    $gallery = [];
    if ($error === '') {
        if (! empty($_POST['remove_image'])) {
            $image = '';
        }
        $uploaded = svcGigUploadImage($_FILES['image_file'] ?? [], $error);
        if ($uploaded !== null) {
            $image = $uploaded;
        } elseif ($error === '' && $imageUrl !== '') {
            $norm = svcGigNormalizeImageUrl($imageUrl);
            if ($norm === null) {
                $error = 'Cover image URL is invalid. Use http(s):// or uploads/ path.';
            } else {
                $image = $norm;
            }
        }
    }

    if ($error === '') {
        $existingGallery = json_decode((string) ($_POST['existing_gallery'] ?? '[]'), true);
        if (! is_array($existingGallery)) {
            $existingGallery = [];
        }
        foreach ($existingGallery as $gi => $g) {
            if (in_array((int) $gi, $removeGallery, true)) {
                continue;
            }
            $g = trim((string) $g);
            if ($g !== '') {
                $gallery[] = $g;
            }
        }
        if ($galleryUrlsRaw !== '') {
            foreach (preg_split('/\r\n|\r|\n/', $galleryUrlsRaw) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $norm = svcGigNormalizeImageUrl($line);
                if ($norm === null) {
                    $error = 'Invalid gallery image URL: ' . $line;
                    break;
                }
                $gallery[] = $norm;
            }
        }
    }

    if ($error === '' && ! empty($_FILES['gallery_files']) && is_array($_FILES['gallery_files']['name'] ?? null)) {
        $files = $_FILES['gallery_files'];
        $fileCount = count($files['name']);
        for ($fi = 0; $fi < $fileCount; $fi++) {
            if (($files['error'][$fi] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $single = [
                'name' => $files['name'][$fi],
                'type' => $files['type'][$fi] ?? '',
                'tmp_name' => $files['tmp_name'][$fi] ?? '',
                'error' => $files['error'][$fi] ?? UPLOAD_ERR_NO_FILE,
                'size' => $files['size'][$fi] ?? 0,
            ];
            $up = svcGigUploadImage($single, $error);
            if ($up === null) {
                break;
            }
            $gallery[] = $up;
        }
    }

    $gallery = array_values(array_unique(array_filter($gallery)));
    if (count($gallery) > 10) {
        $gallery = array_slice($gallery, 0, 10);
    }

    $form['title'] = $title;
    $form['slug'] = $slugInput;
    $form['category_id'] = $categoryIdVal !== null ? (string) $categoryIdVal : '';
    $form['short_description'] = $shortDescription;
    $form['description'] = $description;
    $form['icon'] = $icon;
    $form['image'] = $image;
    $form['gallery'] = $gallery;
    $form['gallery_urls'] = $galleryUrlsRaw;
    $form['highlights'] = $formHighlights;
    $form['tags'] = $formTags;
    $form['faqs'] = $formFaqs;
    $form['packages'] = $formPackages;
    $form['popular_package'] = $popularIndex;
    $form['external_url'] = $externalUrl;
    $form['status'] = $status;
    $form['display_order'] = $displayOrder;
    $form['subcategory'] = $subcategory;
    $form['attributes'] = $formAttributes;
    $form['video_url'] = $videoUrl;
    $form['documents'] = $formDocuments;
    $form['extras'] = $formExtras;
    $form['requirements'] = $formRequirements;
    $form['meta_title'] = $metaTitle;
    $form['meta_description'] = $metaDescription;
    $form['meta_keywords'] = $metaKeywords;
    $form['meta_robots'] = $metaRobots;
    $form['og_image'] = $ogImage;

    if ($error === '') {
        $baseSlug = svcGigSlugify($slugInput !== '' ? $slugInput : $title);
        $slug = svcGigUniqueSlug($conn, $baseSlug, $edit_id);
        $minPrice = 0;
        if (! empty($packages)) {
            $minPrice = min(array_map(static fn ($p) => (float) $p['price'], $packages));
        }

        $data = [
            'title' => $title,
            'slug' => $slug,
            'description' => $description,
            'short_description' => $shortDescription,
            'featured_image' => ! empty($gallery) ? json_encode($gallery, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
            'icon' => $icon,
            'image' => $image,
            'category_id' => $categoryIdVal,
            'price' => $minPrice,
            'status' => $status,
            'display_order' => $displayOrder,
            'features' => ! empty($highlights) ? json_encode($highlights, JSON_UNESCAPED_UNICODE) : null,
            'packages' => ! empty($packages) ? json_encode($packages, JSON_UNESCAPED_UNICODE) : null,
            'external_url' => $externalUrl !== '' ? $externalUrl : null,
            'category' => $categoryName !== '' ? $categoryName : null,
        ];
        if (in_array('tags', $serviceCols, true)) {
            $data['tags'] = ! empty($tags) ? json_encode($tags, JSON_UNESCAPED_UNICODE) : null;
        }
        if (in_array('faqs', $serviceCols, true)) {
            $data['faqs'] = ! empty($faqs) ? json_encode($faqs, JSON_UNESCAPED_UNICODE) : null;
        }
        if (in_array('subcategory', $serviceCols, true)) {
            $data['subcategory'] = $subcategory !== '' ? $subcategory : null;
        }
        if (in_array('attributes', $serviceCols, true)) {
            $data['attributes'] = ! empty($attributes) ? json_encode($attributes, JSON_UNESCAPED_UNICODE) : null;
        }
        if (in_array('video_url', $serviceCols, true)) {
            $data['video_url'] = $videoUrl !== '' ? $videoUrl : null;
        }
        if (in_array('documents', $serviceCols, true)) {
            $data['documents'] = ! empty($documents) ? json_encode($documents, JSON_UNESCAPED_UNICODE) : null;
        }
        if (in_array('extras', $serviceCols, true)) {
            $data['extras'] = ! empty($extras) ? json_encode($extras, JSON_UNESCAPED_UNICODE) : null;
        }
        if (in_array('requirements', $serviceCols, true)) {
            $data['requirements'] = ! empty($requirements) ? json_encode($requirements, JSON_UNESCAPED_UNICODE) : null;
        }
        if (in_array('meta_title', $serviceCols, true)) {
            $data['meta_title'] = $metaTitle !== '' ? mb_substr($metaTitle, 0, 255) : null;
        }
        if (in_array('meta_description', $serviceCols, true)) {
            $data['meta_description'] = $metaDescription !== '' ? mb_substr($metaDescription, 0, 500) : null;
        }
        if (in_array('meta_keywords', $serviceCols, true)) {
            $data['meta_keywords'] = $metaKeywords !== '' ? mb_substr($metaKeywords, 0, 500) : null;
        }
        if (in_array('meta_robots', $serviceCols, true)) {
            $data['meta_robots'] = $metaRobots;
        }
        if (in_array('og_image', $serviceCols, true)) {
            $ogImageNorm = $ogImage !== '' ? (svcGigNormalizeImageUrl($ogImage) ?? '') : '';
            $data['og_image'] = $ogImageNorm !== '' ? mb_substr($ogImageNorm, 0, 500) : null;
        }

        try {
            if ($edit_id > 0) {
                $setSql = implode(', ', array_map(static fn ($k) => $k . ' = ?', array_keys($data)));
                $stmt = $conn->prepare('UPDATE services SET ' . $setSql . ', updated_at = NOW() WHERE id = ?');
                $params = array_values($data);
                $params[] = $edit_id;
                $stmt->execute($params);
                header('Location: services.php?msg=' . urlencode('Service updated successfully.'));
                exit;
            } else {
                $cols = array_keys($data);
                $sql = 'INSERT INTO services (' . implode(', ', $cols) . ', created_at, updated_at) VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ', NOW(), NOW())';
                $stmt = $conn->prepare($sql);
                $stmt->execute(array_values($data));
                header('Location: services.php?msg=' . urlencode('Service created successfully.'));
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Could not save service: ' . $e->getMessage();
        }
    }
}

if (isset($_GET['msg'])) {
    $message = (string) $_GET['msg'];
}
if (isset($_GET['err'])) {
    $error = (string) $_GET['err'];
}

$services = $conn->query('SELECT * FROM services ORDER BY display_order ASC, id DESC')->fetchAll(PDO::FETCH_ASSOC);
$allServices = $services;
$totalServices = count($allServices);
$activeServices = count(array_filter($allServices, static fn ($s) => ($s['status'] ?? '') === 'active'));
$inactiveServices = $totalServices - $activeServices;
$totalCategories = count($categories);
$isBuilder = ($action === 'add' || $action === 'edit');

// Category filter options (from categories table + any categories used by services)
$categoryOptions = [];
foreach ($categories as $cat) {
    $name = trim((string) ($cat['name'] ?? ''));
    if ($name !== '') {
        $categoryOptions[mb_strtolower($name)] = $name;
    }
}
$hasUncategorized = false;
foreach ($allServices as $svc) {
    $name = trim((string) ($svc['category'] ?? ''));
    if ($name === '') {
        $hasUncategorized = true;
        continue;
    }
    $key = mb_strtolower($name);
    if (! isset($categoryOptions[$key])) {
        $categoryOptions[$key] = $name;
    }
}
if ($filterCategory !== '' && $filterCategory !== '__uncategorized__' && ! isset($categoryOptions[mb_strtolower($filterCategory)])) {
    $categoryOptions[mb_strtolower($filterCategory)] = $filterCategory;
}
asort($categoryOptions);

// Service filter options (all services, alphabetical)
$serviceOptions = $allServices;
usort($serviceOptions, static fn ($a, $b) => strcasecmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? '')));

// Apply list filters
$filteredServices = array_values(array_filter($allServices, static function (array $svc) use ($filterQ, $filterCategory, $filterService, $filterStatus, $filterType): bool {
    if ($filterService > 0 && (int) $svc['id'] !== $filterService) {
        return false;
    }
    $svcCategory = trim((string) ($svc['category'] ?? ''));
    if ($filterCategory !== '') {
        if ($filterCategory === '__uncategorized__') {
            if ($svcCategory !== '') {
                return false;
            }
        } elseif (mb_strtolower($svcCategory) !== mb_strtolower($filterCategory)) {
            return false;
        }
    }
    if ($filterStatus !== '' && (string) ($svc['status'] ?? '') !== $filterStatus) {
        return false;
    }
    if ($filterType !== '') {
        $hasExternal = ! empty($svc['external_url']);
        $stats = svcGigPackageStats($svc);
        if ($filterType === 'external' && ! $hasExternal) {
            return false;
        }
        if ($filterType === 'packages' && ($hasExternal || $stats['count'] === 0)) {
            return false;
        }
        if ($filterType === 'none' && ($hasExternal || $stats['count'] > 0)) {
            return false;
        }
    }
    if ($filterQ !== '') {
        $haystack = mb_strtolower(implode(' ', [
            (string) ($svc['title'] ?? ''),
            (string) ($svc['slug'] ?? ''),
            (string) ($svc['category'] ?? ''),
            (string) ($svc['subcategory'] ?? ''),
            (string) ($svc['short_description'] ?? ''),
            (string) ($svc['description'] ?? ''),
            (string) ($svc['tags'] ?? ''),
        ]));
        if (mb_strpos($haystack, mb_strtolower($filterQ)) === false) {
            return false;
        }
    }
    return true;
}));

if ($filterSort === 'newest') {
    usort($filteredServices, static fn ($a, $b) => (int) $b['id'] <=> (int) $a['id']);
} elseif ($filterSort === 'oldest') {
    usort($filteredServices, static fn ($a, $b) => (int) $a['id'] <=> (int) $b['id']);
} elseif ($filterSort === 'price_asc' || $filterSort === 'price_desc') {
    usort($filteredServices, static function ($a, $b) use ($filterSort) {
        $pa = svcGigPackageStats($a)['min_price'];
        $pb = svcGigPackageStats($b)['min_price'];
        $aHas = empty($a['external_url']) && $pa > 0;
        $bHas = empty($b['external_url']) && $pb > 0;
        if (! $aHas && ! $bHas) {
            return (int) $a['id'] <=> (int) $b['id'];
        }
        if (! $aHas) {
            return 1;
        }
        if (! $bHas) {
            return -1;
        }
        return $filterSort === 'price_asc' ? $pa <=> $pb : $pb <=> $pa;
    });
} elseif ($filterSort === 'title_asc') {
    usort($filteredServices, static fn ($a, $b) => strcasecmp((string) ($a['title'] ?? ''), (string) ($b['title'] ?? '')));
}
$filteredCount = count($filteredServices);

require_once dirname(__DIR__) . '/includes/header.php';
?>
<link rel="stylesheet" href="<?php echo ADMIN_URL; ?>/css/services-admin.css?v=<?php echo time(); ?>">
<script src="<?php echo ADMIN_URL; ?>/js/services-media.js?v=<?php echo time(); ?>"></script>
<script src="<?php echo ADMIN_URL; ?>/js/services-icon-picker.js?v=<?php echo time(); ?>"></script>

<?php if (! $isBuilder): ?>
<div class="main-content">
    <div class="svc-head">
        <div>
            <div class="svc-eyebrow">Services</div>
            <h1 class="svc-title">All Services</h1>
            <p class="svc-subtitle">Create and manage Fiverr-style gigs with packages, delivery times, revisions, gallery and FAQs.</p>
        </div>
        <div class="svc-head-actions">
            <a href="service_categories.php" class="corona-btn corona-btn-secondary"><i class="fas fa-layer-group"></i> Service Categories</a>
            <a href="services.php?action=add" class="corona-btn corona-btn-primary"><i class="fas fa-plus"></i> Add New Service</a>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="svc-alert is-success">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($message); ?></span>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="svc-alert is-error">
        <i class="fas fa-exclamation-triangle"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
    <?php endif; ?>

    <div class="svc-stats">
        <div class="corona-card svc-stat">
            <div class="svc-stat-icon"><i class="fas fa-briefcase"></i></div>
            <div>
                <div class="svc-stat-num"><?php echo $totalServices; ?></div>
                <div class="svc-stat-label">Total Services</div>
            </div>
        </div>
        <div class="corona-card svc-stat is-success">
            <div class="svc-stat-icon"><i class="fas fa-circle-check"></i></div>
            <div>
                <div class="svc-stat-num"><?php echo $activeServices; ?></div>
                <div class="svc-stat-label">Active</div>
            </div>
        </div>
        <div class="corona-card svc-stat is-muted">
            <div class="svc-stat-icon"><i class="fas fa-eye-slash"></i></div>
            <div>
                <div class="svc-stat-num"><?php echo $inactiveServices; ?></div>
                <div class="svc-stat-label">Inactive</div>
            </div>
        </div>
        <div class="corona-card svc-stat is-accent">
            <div class="svc-stat-icon"><i class="fas fa-layer-group"></i></div>
            <div>
                <div class="svc-stat-num"><?php echo $totalCategories; ?></div>
                <div class="svc-stat-label">Categories</div>
            </div>
        </div>
    </div>

    <div class="corona-card svc-list-card">
        <div class="svc-card-head">
            <h2><i class="fas fa-list"></i> Services <span class="svc-count-pill"><?php echo $filteredCount; ?><?php if ($hasActiveFilters): ?> / <?php echo $totalServices; ?><?php endif; ?></span></h2>
        </div>

        <form method="GET" action="services.php" class="svc-filter-bar">
            <div class="svc-filter-search">
                <i class="fas fa-search"></i>
                <input type="text" name="q" value="<?php echo htmlspecialchars($filterQ); ?>" placeholder="Search services..." autocomplete="off">
            </div>
            <select name="category" class="svc-filter-select" aria-label="Filter by category">
                <option value="">All Categories</option>
                <?php foreach ($categoryOptions as $catOption): ?>
                <option value="<?php echo htmlspecialchars($catOption); ?>" <?php echo $filterCategory !== '' && $filterCategory !== '__uncategorized__' && mb_strtolower($filterCategory) === mb_strtolower($catOption) ? 'selected' : ''; ?>><?php echo htmlspecialchars($catOption); ?></option>
                <?php endforeach; ?>
                <?php if ($hasUncategorized): ?>
                <option value="__uncategorized__" <?php echo $filterCategory === '__uncategorized__' ? 'selected' : ''; ?>>Uncategorized</option>
                <?php endif; ?>
            </select>
            <select name="service" class="svc-filter-select" aria-label="Filter by service">
                <option value="">All Services</option>
                <?php foreach ($serviceOptions as $svcOpt): ?>
                <option value="<?php echo (int) $svcOpt['id']; ?>" <?php echo $filterService === (int) $svcOpt['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($svcOpt['title']); ?></option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="svc-filter-select" aria-label="Filter by status">
                <option value="">All Status</option>
                <option value="active" <?php echo $filterStatus === 'active' ? 'selected' : ''; ?>>Active</option>
                <option value="inactive" <?php echo $filterStatus === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                <option value="draft" <?php echo $filterStatus === 'draft' ? 'selected' : ''; ?>>Draft</option>
            </select>
            <select name="type" class="svc-filter-select" aria-label="Filter by type">
                <option value="">All Types</option>
                <option value="packages" <?php echo $filterType === 'packages' ? 'selected' : ''; ?>>With Packages</option>
                <option value="external" <?php echo $filterType === 'external' ? 'selected' : ''; ?>>External Link</option>
                <option value="none" <?php echo $filterType === 'none' ? 'selected' : ''; ?>>No Packages</option>
            </select>
            <select name="sort" class="svc-filter-select" aria-label="Sort services">
                <option value="default" <?php echo $filterSort === 'default' ? 'selected' : ''; ?>>Default Order</option>
                <option value="newest" <?php echo $filterSort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                <option value="oldest" <?php echo $filterSort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                <option value="price_asc" <?php echo $filterSort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                <option value="price_desc" <?php echo $filterSort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                <option value="title_asc" <?php echo $filterSort === 'title_asc' ? 'selected' : ''; ?>>Title A–Z</option>
            </select>
            <div class="svc-filter-actions">
                <button type="submit" class="corona-btn corona-btn-primary"><i class="fas fa-filter"></i> Filter</button>
                <?php if ($hasActiveFilters): ?>
                <a href="services.php" class="corona-btn corona-btn-secondary"><i class="fas fa-rotate-left"></i> Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <form method="POST" action="services.php<?php echo $filterQuery !== '' ? '?' . htmlspecialchars($filterQuery) : ''; ?>" id="svcBulkForm" class="svc-bulk-bar">
            <div class="svc-bulk-info">
                <span class="svc-bulk-count" id="svcSelectedCount">0 selected</span>
                <button type="button" class="svc-bulk-clear" id="svcClearSelection" hidden>Clear selection</button>
            </div>
            <div class="svc-bulk-actions">
                <button type="submit" name="bulk_action" value="bulk_activate" class="corona-btn corona-btn-secondary svc-bulk-btn" disabled><i class="fas fa-eye"></i> Activate</button>
                <button type="submit" name="bulk_action" value="bulk_deactivate" class="corona-btn corona-btn-secondary svc-bulk-btn" disabled><i class="fas fa-eye-slash"></i> Deactivate</button>
                <button type="submit" name="bulk_action" value="bulk_delete" class="corona-btn corona-btn-danger svc-bulk-btn" disabled><i class="fas fa-trash"></i> Delete Selected</button>
            </div>
        </form>

        <div class="svc-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="svc-check-col">
                            <input type="checkbox" id="svcSelectAll" class="svc-check-input" aria-label="Select all services">
                        </th>
                        <th>Gig</th>
                        <th>Category</th>
                        <th>Pricing</th>
                        <th>Order</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($filteredServices)): ?>
                    <tr>
                        <td colspan="7">
                            <?php if ($totalServices === 0): ?>
                            <div class="svc-empty">
                                <i class="fas fa-briefcase"></i>
                                <h3>No services yet</h3>
                                <p>Create your first Fiverr-style gig with Basic, Standard and Premium packages.</p>
                                <div class="svc-empty-actions">
                                    <a href="services.php?action=add" class="corona-btn corona-btn-primary"><i class="fas fa-plus"></i> Add New Service</a>
                                    <?php if (empty($categories)): ?>
                                    <a href="service_categories.php?action=add" class="corona-btn corona-btn-secondary"><i class="fas fa-layer-group"></i> Create Category First</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="svc-empty">
                                <i class="fas fa-search"></i>
                                <h3>No services match your filters</h3>
                                <p>Try adjusting or clearing your filters to see more services.</p>
                                <div class="svc-empty-actions">
                                    <a href="services.php" class="corona-btn corona-btn-secondary"><i class="fas fa-rotate-left"></i> Reset Filters</a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php else: ?>
                        <?php foreach ($filteredServices as $svc): ?>
                            <?php
                            $pkgs = ! empty($svc['packages']) ? json_decode((string) $svc['packages'], true) : [];
                            $pkgCount = is_array($pkgs) ? count($pkgs) : 0;
                            $minPrice = (float) ($svc['price'] ?? 0);
                            if ($minPrice <= 0 && is_array($pkgs) && ! empty($pkgs)) {
                                $prices = array_map(static fn ($p) => (float) ($p['price'] ?? 0), $pkgs);
                                $minPrice = ! empty($prices) ? min($prices) : 0;
                            }
                            $isActive = ($svc['status'] ?? '') === 'active';
                            $isDraft = ($svc['status'] ?? '') === 'draft';
                            $viewUrl = SITE_URL . '/service/' . rawurlencode((string) ($svc['slug'] ?: $svc['id']));
                            ?>
                        <tr class="svc-row">
                            <td class="svc-check-col">
                                <input type="checkbox" class="svc-check-input svc-row-check" name="ids[]" value="<?php echo (int) $svc['id']; ?>" form="svcBulkForm" aria-label="Select <?php echo htmlspecialchars($svc['title']); ?>">
                            </td>
                            <td>
                                <div class="svc-gig-cell">
                                    <span class="svc-gig-thumb">
                                        <?php if (! empty($svc['image'])): ?>
                                            <img src="<?php echo htmlspecialchars(media_url($svc['image'])); ?>" alt="">
                                        <?php else: ?>
                                            <i class="<?php echo htmlspecialchars(fa_icon($svc['icon'] ?? '', 'fas fa-briefcase')); ?>"></i>
                                        <?php endif; ?>
                                    </span>
                                    <div>
                                        <div class="svc-gig-title"><?php echo htmlspecialchars($svc['title']); ?></div>
                                        <div class="svc-gig-meta">
                                            <code class="svc-slug"><?php echo htmlspecialchars($svc['slug']); ?></code>
                                            <?php if (! empty($svc['short_description'])): ?>
                                            <span class="svc-gig-excerpt"><?php echo htmlspecialchars(mb_strimwidth((string) $svc['short_description'], 0, 60, '...')); ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="svc-cat-pill"><?php echo htmlspecialchars($svc['category'] ?: 'Uncategorized'); ?></span></td>
                            <td>
                                <?php if (! empty($svc['external_url'])): ?>
                                    <span class="svc-price-note"><i class="fas fa-link"></i> External Link</span>
                                <?php elseif ($pkgCount > 0): ?>
                                    <div class="svc-price-main">৳<?php echo number_format($minPrice); ?></div>
                                    <div class="svc-price-note"><?php echo $pkgCount; ?> package<?php echo $pkgCount > 1 ? 's' : ''; ?></div>
                                <?php else: ?>
                                    <span class="svc-price-note">No packages</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo (int) ($svc['display_order'] ?? 0); ?></td>
                            <td>
                                <span class="svc-badge <?php echo $isActive ? 'is-active' : ($isDraft ? 'is-draft' : 'is-inactive'); ?>">
                                    <span class="svc-dot"></span> <?php echo $isActive ? 'Active' : ($isDraft ? 'Draft' : 'Inactive'); ?>
                                </span>
                            </td>
                            <td>
                                <div class="svc-row-actions">
                                    <a href="<?php echo htmlspecialchars($viewUrl); ?>" target="_blank" class="svc-icon-btn" title="View on website"><i class="fas fa-arrow-up-right-from-square"></i></a>
                                    <a href="services.php?action=edit&id=<?php echo (int) $svc['id']; ?>" class="svc-icon-btn" title="Edit"><i class="fas fa-pen"></i></a>
                                    <form method="POST" action="services.php<?php echo $filterQuery !== '' ? '?' . htmlspecialchars($filterQuery) : ''; ?>" style="display:inline;">
                                        <input type="hidden" name="bulk_action" value="toggle">
                                        <input type="hidden" name="id" value="<?php echo (int) $svc['id']; ?>">
                                        <button type="submit" class="svc-icon-btn" title="<?php echo $isActive ? 'Deactivate' : 'Activate'; ?>"><i class="fas <?php echo $isActive ? 'fa-eye-slash' : 'fa-eye'; ?>"></i></button>
                                    </form>
                                    <form method="POST" action="services.php<?php echo $filterQuery !== '' ? '?' . htmlspecialchars($filterQuery) : ''; ?>" style="display:inline;" onsubmit="return confirm('Delete this service? This cannot be undone.');">
                                        <input type="hidden" name="bulk_action" value="delete">
                                        <input type="hidden" name="id" value="<?php echo (int) $svc['id']; ?>">
                                        <button type="submit" class="svc-icon-btn is-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<script>
(function() {
    var form = document.getElementById('svcBulkForm');
    if (!form) return;

    var selectAll = document.getElementById('svcSelectAll');
    var checks = Array.prototype.slice.call(document.querySelectorAll('.svc-row-check'));
    var countEl = document.getElementById('svcSelectedCount');
    var clearBtn = document.getElementById('svcClearSelection');
    var actionBtns = Array.prototype.slice.call(form.querySelectorAll('.svc-bulk-btn'));
    var deleteBtn = form.querySelector('button[value="bulk_delete"]');

    function getSelected() {
        return checks.filter(function(cb) { return cb.checked; });
    }

    function updateState() {
        var selected = getSelected();
        var n = selected.length;

        if (countEl) {
            countEl.textContent = n + ' selected';
        }
        if (clearBtn) {
            clearBtn.hidden = n === 0;
        }
        actionBtns.forEach(function(btn) {
            btn.disabled = n === 0;
        });
        checks.forEach(function(cb) {
            var row = cb.closest('tr');
            if (row) {
                row.classList.toggle('is-selected', cb.checked);
            }
        });
        if (selectAll) {
            selectAll.checked = checks.length > 0 && n === checks.length;
            selectAll.indeterminate = n > 0 && n < checks.length;
        }
    }

    if (selectAll) {
        selectAll.addEventListener('change', function() {
            checks.forEach(function(cb) { cb.checked = selectAll.checked; });
            updateState();
        });
    }

    checks.forEach(function(cb) {
        cb.addEventListener('change', updateState);
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', function() {
            checks.forEach(function(cb) { cb.checked = false; });
            updateState();
        });
    }

    form.addEventListener('submit', function(e) {
        if (getSelected().length === 0) {
            e.preventDefault();
            alert('Please select at least one service first.');
        }
    });

    if (deleteBtn) {
        deleteBtn.addEventListener('click', async function(e) {
            var n = getSelected().length;
            if (n === 0) return;
            e.preventDefault();
            if (!(await window.NurDialog.confirm('Delete ' + n + ' selected service' + (n === 1 ? '' : 's') + '? This cannot be undone.', { danger: true, confirmLabel: 'Delete' }))) {
                return;
            }
            if (window.nurLabCsrf && window.nurLabCsrf.injectAllForms) {
                window.nurLabCsrf.injectAllForms(form);
            }
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(deleteBtn);
            } else {
                var hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = 'bulk_action';
                hidden.value = 'bulk_delete';
                form.appendChild(hidden);
                HTMLFormElement.prototype.submit.call(form);
            }
        });
    }

    updateState();
})();
</script>
<?php else: ?>
<div class="main-content">
    <div class="svc-head">
        <div>
            <div class="svc-eyebrow">Services / Gig Builder</div>
            <h1 class="svc-title"><?php echo $edit_service ? 'Edit Service Gig' : 'Create a New Gig'; ?></h1>
            <p class="svc-subtitle">Build your gig like Fiverr: overview, three packages, gallery, description, tags and FAQ.</p>
        </div>
        <div class="svc-head-actions">
            <a href="services.php" class="corona-btn corona-btn-secondary"><i class="fas fa-arrow-left"></i> Back to Services</a>
            <?php if ($edit_service): ?>
            <a href="<?php echo htmlspecialchars(SITE_URL . '/service/' . rawurlencode((string) ($edit_service['slug'] ?: $edit_service['id']))); ?>" target="_blank" class="corona-btn corona-btn-secondary"><i class="fas fa-arrow-up-right-from-square"></i> Preview</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="svc-alert is-success">
        <i class="fas fa-check-circle"></i>
        <span><?php echo htmlspecialchars($message); ?></span>
    </div>
    <?php endif; ?>

    <?php if ($error): ?>
    <div class="svc-alert is-error">
        <i class="fas fa-exclamation-triangle"></i>
        <span><?php echo htmlspecialchars($error); ?></span>
    </div>
    <?php endif; ?>

    <?php if (empty($categories)): ?>
    <div class="svc-notice">
        <i class="fas fa-circle-info"></i>
        <div>No service categories exist yet. <a href="service_categories.php?action=add">Create a category</a> first so you can publish gigs.</div>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" action="services.php<?php echo $edit_service ? '?action=edit&id=' . (int) $edit_service['id'] : '?action=add'; ?>" id="gigForm">
        <div class="svc-builder-grid">
            <div class="corona-card svc-steps">
                <div class="svc-steps-head">
                    <div class="svc-steps-title">Gig Setup</div>
                    <div class="svc-steps-footer">
                        <button type="submit" name="save_service" value="1" class="corona-btn corona-btn-primary svc-save-btn"><i class="fas fa-floppy-disk"></i> <?php echo $edit_service ? 'Update Gig' : 'Publish Gig'; ?></button>
                        <a href="services.php" class="corona-btn corona-btn-secondary svc-cancel-btn">Cancel</a>
                    </div>
                </div>
                <div class="svc-steps-nav">
                    <button type="button" class="svc-step-btn is-active" data-step="overview">
                        <span class="svc-step-num">1</span>
                        <span><strong>Overview</strong><small>Title, category &amp; highlights</small></span>
                    </button>
                    <button type="button" class="svc-step-btn" data-step="pricing">
                        <span class="svc-step-num">2</span>
                        <span><strong>Scope &amp; Pricing</strong><small>Packages &amp; extras</small></span>
                    </button>
                    <button type="button" class="svc-step-btn" data-step="gallery">
                        <span class="svc-step-num">3</span>
                        <span><strong>Gallery</strong><small>Cover, gallery, video &amp; docs</small></span>
                    </button>
                    <button type="button" class="svc-step-btn" data-step="description">
                        <span class="svc-step-num">4</span>
                        <span><strong>Description &amp; FAQ</strong><small>Details, tags &amp; questions</small></span>
                    </button>
                    <button type="button" class="svc-step-btn" data-step="requirements">
                        <span class="svc-step-num">5</span>
                        <span><strong>Requirements</strong><small>What buyers must provide</small></span>
                    </button>
                    <button type="button" class="svc-step-btn" data-step="seo">
                        <span class="svc-step-num">6</span>
                        <span><strong>SEO</strong><small>Google search &amp; social preview</small></span>
                    </button>
                    <button type="button" class="svc-step-btn" data-step="publish">
                        <span class="svc-step-num">7</span>
                        <span><strong>Publish</strong><small>Status &amp; visibility</small></span>
                    </button>
                </div>
            </div>

            <div class="svc-panels">
                <!-- Step 1: Overview -->
                <section class="corona-card svc-panel is-active" data-panel="overview">
                    <div class="svc-panel-head">
                        <h2><i class="fas fa-circle-info"></i> Overview</h2>
                        <p>Start with a clear title and category so clients understand your gig instantly.</p>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_title">Gig Title *</label>
                        <input type="text" id="gig_title" name="title" class="corona-input" required maxlength="80" placeholder="I will design a modern responsive website" value="<?php echo htmlspecialchars($form['title']); ?>">
                        <div class="svc-field-foot">
                            <small class="svc-hint">Max 80 characters. Start with a clear action.</small>
                            <small class="svc-counter" id="titleCounter">0 / 80</small>
                        </div>
                    </div>

                    <div class="svc-two-col">
                        <div class="svc-field">
                            <label class="input-label" for="gig_category">Category *</label>
                            <select id="gig_category" name="category_id" class="corona-input" required>
                                <option value="">Select category</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo (int) $cat['id']; ?>" <?php echo (string) $form['category_id'] === (string) $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?><?php echo empty($cat['is_active']) ? ' (Inactive)' : ''; ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="svc-hint">Shown in the Services menu. <a href="service_categories.php" target="_blank">Manage categories</a></small>
                        </div>
                        <div class="svc-field">
                            <label class="input-label" for="gig_icon">Menu Icon (Font Awesome)</label>
                            <div class="svc-icon-row">
                                <input type="text" id="gig_icon" name="icon" class="corona-input" maxlength="100" placeholder="fa-briefcase" value="<?php echo htmlspecialchars($form['icon']); ?>">
                                <button type="button" class="svc-icon-preview" id="gigIconPreview" data-icon-picker data-icon-input="gig_icon" title="Click to choose icon"><i class="<?php echo htmlspecialchars(fa_icon($form['icon'], 'fas fa-briefcase')); ?>"></i></button>
                            </div>
                            <small class="svc-hint">Click the icon box to choose from the icon library, or type a class like fa-laptop-code, fa-bullhorn.</small>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_subcategory">Subcategory (optional)</label>
                        <input type="text" id="gig_subcategory" name="subcategory" class="corona-input" maxlength="150" placeholder="e.g. Website Development" value="<?php echo htmlspecialchars($form['subcategory']); ?>">
                        <small class="svc-hint">Shown alongside the category on the gig page.</small>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_short">Short Description</label>
                        <textarea id="gig_short" name="short_description" class="corona-input" rows="2" maxlength="160" placeholder="A short summary shown on service cards..."><?php echo htmlspecialchars($form['short_description']); ?></textarea>
                    </div>

                    <div class="svc-field">
                        <label class="input-label">Service Highlights</label>
                        <?php $highlightRows = ! empty($form['highlights']) ? $form['highlights'] : ['']; ?>
                        <div class="svc-highlight-list" id="highlightList">
                            <?php foreach ($highlightRows as $hi => $highlight): ?>
                            <div class="svc-highlight-row">
                                <input type="text" name="highlights[<?php echo (int) $hi; ?>]" class="corona-input" placeholder="e.g. Fast Delivery" value="<?php echo htmlspecialchars((string) $highlight); ?>">
                                <button type="button" class="svc-remove-row" title="Remove highlight" onclick="removeHighlightRow(this)"><i class="fas fa-xmark"></i></button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="svc-add-row" onclick="addHighlightRow()"><i class="fas fa-plus"></i> Add highlight</button>
                        <small class="svc-hint">First 3 highlights appear on the gig hero card.</small>
                    </div>

                    <div class="svc-field">
                        <label class="input-label">Gig Attributes / Specifications</label>
                        <?php $attrRows = ! empty($form['attributes']) ? $form['attributes'] : [['name' => '', 'value' => '']]; ?>
                        <div class="svc-attr-list" id="attrList">
                            <?php foreach ($attrRows as $ai => $attr): ?>
                            <div class="svc-attr-row">
                                <input type="text" name="attributes[<?php echo (int) $ai; ?>][name]" class="corona-input" placeholder="Attribute (e.g. Framework)" value="<?php echo htmlspecialchars((string) ($attr['name'] ?? '')); ?>">
                                <input type="text" name="attributes[<?php echo (int) $ai; ?>][value]" class="corona-input" placeholder="Value (e.g. Laravel)" value="<?php echo htmlspecialchars((string) ($attr['value'] ?? '')); ?>">
                                <button type="button" class="svc-remove-row" title="Remove attribute" onclick="removeAttrRow(this)"><i class="fas fa-xmark"></i></button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="svc-add-row" onclick="addAttrRow()"><i class="fas fa-plus"></i> Add attribute</button>
                        <small class="svc-hint">Category-specific specs shown on the gig page (e.g. Programming Language → PHP).</small>
                    </div>
                </section>

                <!-- Step 2: Scope & Pricing -->
                <section class="corona-card svc-panel" data-panel="pricing">
                    <div class="svc-panel-head">
                        <h2><i class="fas fa-tags"></i> Scope &amp; Pricing</h2>
                        <p>Create up to three packages (leave Standard/Premium price empty for a single package) and add optional extras.</p>
                    </div>

                    <div class="svc-pkg-grid">
                        <?php foreach ($form['packages'] as $idx => $pkg): ?>
                            <?php $label = ['Basic', 'Standard', 'Premium'][$idx] ?? ('Package ' . ($idx + 1)); ?>
                        <div class="svc-pkg-card <?php echo ((int) $form['popular_package'] === (int) $idx) ? 'is-popular' : ''; ?>" data-pkg-index="<?php echo (int) $idx; ?>">
                            <div class="svc-pkg-head">
                                <span class="svc-pkg-tag"><?php echo htmlspecialchars($label); ?></span>
                                <label class="svc-popular-toggle">
                                    <input type="radio" name="popular_package" value="<?php echo (int) $idx; ?>" <?php echo ((int) $form['popular_package'] === (int) $idx) ? 'checked' : ''; ?>>
                                    <span>Best Value</span>
                                </label>
                            </div>

                            <div class="svc-field">
                                <label class="input-label">Package Name</label>
                                <input type="text" name="packages[<?php echo (int) $idx; ?>][name]" class="corona-input" value="<?php echo htmlspecialchars((string) $pkg['name']); ?>" placeholder="<?php echo htmlspecialchars($label); ?>">
                            </div>

                            <div class="svc-two-col svc-two-col-tight">
                                <div class="svc-field">
                                    <label class="input-label">Price (৳)</label>
                                    <input type="number" name="packages[<?php echo (int) $idx; ?>][price]" class="corona-input" min="0" step="1" value="<?php echo htmlspecialchars((string) $pkg['price']); ?>" placeholder="0">
                                </div>
                                <div class="svc-field">
                                    <label class="input-label">Delivery (days)</label>
                                    <input type="number" name="packages[<?php echo (int) $idx; ?>][delivery]" class="corona-input" min="1" step="1" value="<?php echo htmlspecialchars((string) $pkg['delivery']); ?>" placeholder="3">
                                </div>
                            </div>

                            <div class="svc-field">
                                <label class="input-label">Revisions</label>
                                <input type="text" name="packages[<?php echo (int) $idx; ?>][revisions]" class="corona-input" maxlength="10" value="<?php echo htmlspecialchars((string) $pkg['revisions']); ?>" placeholder="e.g. 2 or Unlimited">
                                <small class="svc-hint">Enter a number or “Unlimited”.</small>
                            </div>

                            <div class="svc-field">
                                <label class="input-label">Package Description</label>
                                <textarea name="packages[<?php echo (int) $idx; ?>][description]" class="corona-input" rows="2" placeholder="What is included in this package?"><?php echo htmlspecialchars((string) $pkg['description']); ?></textarea>
                            </div>

                            <div class="svc-field">
                                <label class="input-label">Features</label>
                                <div class="svc-feature-list" data-feature-list="<?php echo (int) $idx; ?>">
                                    <?php foreach ($pkg['features'] as $feat): ?>
                                    <div class="svc-feature-row">
                                        <input type="text" name="packages[<?php echo (int) $idx; ?>][features][]" class="corona-input" value="<?php echo htmlspecialchars((string) $feat); ?>" placeholder="e.g. 5 Page Website">
                                        <button type="button" class="svc-remove-row" title="Remove feature" onclick="removeFeatureRow(this)"><i class="fas fa-xmark"></i></button>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="svc-add-row" onclick="addFeatureRow(<?php echo (int) $idx; ?>)"><i class="fas fa-plus"></i> Add feature</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="svc-note">
                        <i class="fas fa-circle-info"></i>
                        <span>If an External URL is set in the Publish step, the frontend shows an external resource card instead of these packages.</span>
                    </div>

                    <div class="svc-divider"></div>

                    <div class="svc-panel-head svc-panel-head-sub">
                        <h2><i class="fas fa-puzzle-piece"></i> Gig Extras / Add-ons</h2>
                        <p>Optional upgrades buyers can add (e.g. Extra Fast Delivery, Source File, Additional Revisions).</p>
                    </div>

                    <div class="svc-extra-head">
                        <span>Extra Name</span>
                        <span>Price (৳)</span>
                        <span>+ Days</span>
                        <span>Description</span>
                        <span></span>
                    </div>
                    <div class="svc-extra-list" id="extraList">
                        <?php foreach ($form['extras'] as $ei => $extra): ?>
                        <div class="svc-extra-row">
                            <input type="text" name="extras[<?php echo (int) $ei; ?>][name]" class="corona-input" placeholder="Extra name (e.g. Source File)" value="<?php echo htmlspecialchars((string) ($extra['name'] ?? '')); ?>">
                            <input type="number" name="extras[<?php echo (int) $ei; ?>][price]" class="corona-input" min="0" step="1" placeholder="Price (৳)" value="<?php echo htmlspecialchars((string) ($extra['price'] ?? '')); ?>">
                            <input type="number" name="extras[<?php echo (int) $ei; ?>][delivery]" class="corona-input" min="0" step="1" placeholder="+ Days" value="<?php echo htmlspecialchars((string) ($extra['delivery'] ?? '')); ?>">
                            <input type="text" name="extras[<?php echo (int) $ei; ?>][description]" class="corona-input" placeholder="Short description (optional)" value="<?php echo htmlspecialchars((string) ($extra['description'] ?? '')); ?>">
                            <button type="button" class="svc-remove-row" title="Remove extra" onclick="removeExtraRow(this)"><i class="fas fa-xmark"></i></button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="svc-add-row" onclick="addExtraRow()"><i class="fas fa-plus"></i> Add extra</button>
                </section>

                <!-- Step 3: Gallery -->
                <section class="corona-card svc-panel" data-panel="gallery">
                    <div class="svc-panel-head">
                        <h2><i class="fas fa-images"></i> Gallery</h2>
                        <p>Upload a strong cover image and additional showcase images for your gig.</p>
                    </div>

                    <div class="svc-field">
                        <label class="input-label">Cover Image</label>
                        <div class="svc-media" data-media-field data-media-mode="single" data-media-id="svc_cover" data-media-base="<?php echo htmlspecialchars(SITE_URL . '/'); ?>">
                            <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($form['image']); ?>" data-media-existing>
                            <input type="file" name="image_file" accept="image/jpeg,image/png,image/webp,image/gif" class="svc-media-file" data-media-input>
                            <div class="svc-dropzone" data-media-dropzone tabindex="0" role="button" aria-label="Upload cover image">
                                <i class="fas fa-cloud-arrow-up"></i>
                                <div>
                                    <strong>Drag &amp; drop cover image here</strong>
                                    <span>Click to browse, paste (Ctrl+V), or pick from File Manager</span>
                                </div>
                            </div>
                            <div class="svc-media-actions">
                                <button type="button" class="svc-media-btn" data-media-browse><i class="fas fa-upload"></i> Local Upload</button>
                                <button type="button" class="svc-media-btn" data-media-fm><i class="fas fa-folder-open"></i> File Manager</button>
                                <button type="button" class="svc-media-btn is-danger" data-media-clear><i class="fas fa-xmark"></i> Remove</button>
                            </div>
                            <div class="svc-media-preview" data-media-preview></div>
                            <div class="svc-media-msg" data-media-msg style="display:none;"></div>
                            <div class="svc-or"><span>or use image URL</span></div>
                            <input type="text" name="image_url" class="corona-input" placeholder="https://example.com/cover.jpg" value="" data-media-url>
                            <small class="svc-hint">JPG, PNG, WEBP or GIF, up to 5MB. Recommended: 1280×720px.</small>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label class="input-label">Additional Gallery Images</label>
                        <div class="svc-media" data-media-field data-media-mode="gallery" data-media-id="svc_gallery" data-media-base="<?php echo htmlspecialchars(SITE_URL . '/'); ?>">
                            <input type="hidden" name="existing_gallery" value="<?php echo htmlspecialchars(json_encode($form['gallery'])); ?>" data-media-gallery-existing>
                            <input type="file" name="gallery_files[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="svc-media-file" data-media-input>
                            <div class="svc-gallery-existing" data-media-gallery-list style="display:none;"></div>
                            <div class="svc-gallery-queue" data-media-gallery-queue style="display:none;"></div>
                            <div class="svc-dropzone" data-media-dropzone tabindex="0" role="button" aria-label="Upload gallery images">
                                <i class="fas fa-cloud-arrow-up"></i>
                                <div>
                                    <strong>Drag &amp; drop gallery images here</strong>
                                    <span>Click to browse, paste (Ctrl+V), or pick from File Manager (multiple allowed)</span>
                                </div>
                            </div>
                            <div class="svc-media-actions">
                                <button type="button" class="svc-media-btn" data-media-browse><i class="fas fa-upload"></i> Local Upload</button>
                                <button type="button" class="svc-media-btn" data-media-fm><i class="fas fa-folder-open"></i> File Manager</button>
                            </div>
                            <div class="svc-media-msg" data-media-msg style="display:none;"></div>
                            <div class="svc-or"><span>or add image URLs (one per line)</span></div>
                            <textarea name="gallery_urls" class="corona-input" rows="3" placeholder="https://example.com/work-1.jpg&#10;https://example.com/work-2.jpg"><?php echo htmlspecialchars($form['gallery_urls']); ?></textarea>
                            <small class="svc-hint">Up to 10 additional gallery images. Use the arrows on each thumbnail to reorder.</small>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_video">Gig Video URL (optional)</label>
                        <input type="url" id="gig_video" name="video_url" class="corona-input" maxlength="500" placeholder="https://www.youtube.com/watch?v=..." value="<?php echo htmlspecialchars($form['video_url']); ?>">
                        <small class="svc-hint">YouTube, Vimeo or direct MP4 link. Shown in the gig gallery on the frontend.</small>
                    </div>

                    <div class="svc-field">
                        <label class="input-label">Portfolio Documents (PDF links)</label>
                        <div class="svc-doc-list" id="docList">
                            <?php foreach ($form['documents'] as $di => $doc): ?>
                            <div class="svc-doc-row">
                                <input type="text" name="documents[<?php echo (int) $di; ?>][title]" class="corona-input" placeholder="Title (e.g. Portfolio PDF)" value="<?php echo htmlspecialchars((string) ($doc['title'] ?? '')); ?>">
                                <input type="url" name="documents[<?php echo (int) $di; ?>][url]" class="corona-input" placeholder="https://example.com/portfolio.pdf" value="<?php echo htmlspecialchars((string) ($doc['url'] ?? '')); ?>">
                                <button type="button" class="svc-remove-row" title="Remove document" onclick="removeDocRow(this)"><i class="fas fa-xmark"></i></button>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="svc-add-row" onclick="addDocRow()"><i class="fas fa-plus"></i> Add document</button>
                        <small class="svc-hint">Add PDF or portfolio links to showcase your past work.</small>
                    </div>
                </section>

                <!-- Step 4: Description & FAQ -->
                <section class="corona-card svc-panel" data-panel="description">
                    <div class="svc-panel-head">
                        <h2><i class="fas fa-align-left"></i> Description &amp; FAQ</h2>
                        <p>Explain your service in detail, add search tags and answer common questions.</p>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_description">Full Description *</label>
                        <textarea id="gig_description" name="description" class="corona-input" rows="7" required maxlength="1200" placeholder="Describe what you offer, your process, and what clients will receive..."><?php echo htmlspecialchars($form['description']); ?></textarea>
                        <div class="svc-field-foot">
                            <small class="svc-hint">Up to 1,200 characters.</small>
                            <small class="svc-counter" id="descCounter">0 / 1200</small>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label class="input-label">Search Tags (up to 5, max 20 characters each)</label>
                        <div class="svc-tags-grid">
                            <?php for ($ti = 0; $ti < 5; $ti++): ?>
                            <input type="text" name="tags[]" class="corona-input" maxlength="20" placeholder="Tag <?php echo $ti + 1; ?>" value="<?php echo htmlspecialchars((string) ($form['tags'][$ti] ?? '')); ?>">
                            <?php endfor; ?>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label class="input-label">Frequently Asked Questions</label>
                        <div class="svc-faq-list" id="faqList">
                            <?php if (! empty($form['faqs'])): ?>
                                <?php foreach ($form['faqs'] as $faq): ?>
                                <div class="svc-faq-row">
                                    <input type="text" name="faq_q[]" class="corona-input" placeholder="Question" value="<?php echo htmlspecialchars((string) ($faq['q'] ?? '')); ?>">
                                    <textarea name="faq_a[]" class="corona-input" rows="2" placeholder="Answer"><?php echo htmlspecialchars((string) ($faq['a'] ?? '')); ?></textarea>
                                    <button type="button" class="svc-remove-row" title="Remove FAQ" onclick="removeFaqRow(this)"><i class="fas fa-xmark"></i></button>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                        <button type="button" class="svc-add-row" onclick="addFaqRow()"><i class="fas fa-plus"></i> Add FAQ</button>
                        <div class="svc-field-foot">
                            <small class="svc-hint">Up to 10 questions.</small>
                            <small class="svc-counter" id="faqCounter">0 / 10</small>
                        </div>
                    </div>
                </section>

                <!-- Step 5: Requirements -->
                <section class="corona-card svc-panel" data-panel="requirements">
                    <div class="svc-panel-head">
                        <h2><i class="fas fa-clipboard-list"></i> Requirements</h2>
                        <p>Questions buyers must answer before the order starts. Choose free text, multiple choice or file attachment.</p>
                    </div>

                    <div class="svc-req-list" id="reqList">
                        <?php foreach ($form['requirements'] as $ri => $req): ?>
                        <?php $reqType = (string) ($req['type'] ?? 'text'); ?>
                        <div class="svc-req-row">
                            <div class="svc-req-main">
                                <input type="text" name="requirements[<?php echo (int) $ri; ?>][question]" class="corona-input" placeholder="Question (e.g. Please share your brand guidelines)" value="<?php echo htmlspecialchars((string) ($req['question'] ?? '')); ?>">
                                <select name="requirements[<?php echo (int) $ri; ?>][type]" class="corona-input svc-req-type" onchange="toggleReqOptions(this)">
                                    <option value="text" <?php echo $reqType === 'text' ? 'selected' : ''; ?>>Free text</option>
                                    <option value="choice" <?php echo $reqType === 'choice' ? 'selected' : ''; ?>>Multiple choice</option>
                                    <option value="file" <?php echo $reqType === 'file' ? 'selected' : ''; ?>>File attachment</option>
                                </select>
                                <button type="button" class="svc-remove-row" title="Remove requirement" onclick="removeReqRow(this)"><i class="fas fa-xmark"></i></button>
                            </div>
                            <div class="svc-req-options" style="<?php echo $reqType === 'choice' ? '' : 'display:none;'; ?>">
                                <span class="svc-req-options-label">Options (comma separated)</span>
                                <input type="text" name="requirements[<?php echo (int) $ri; ?>][options]" class="corona-input" placeholder="Options separated by comma (e.g. Minimal, Corporate, Vintage)" value="<?php echo htmlspecialchars((string) ($req['options'] ?? '')); ?>">
                            </div>
                            <label class="svc-req-required">
                                <input type="checkbox" name="requirements[<?php echo (int) $ri; ?>][required]" value="1" <?php echo ! empty($req['required']) ? 'checked' : ''; ?>>
                                <span>Mandatory before order starts</span>
                            </label>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="svc-add-row" onclick="addReqRow()"><i class="fas fa-plus"></i> Add requirement</button>
                    <div class="svc-note">
                        <i class="fas fa-circle-info"></i>
                        <span>Buyers will see these questions before the order begins. Mark important ones as mandatory.</span>
                    </div>
                </section>

                <!-- Step 6: SEO -->
                <?php
                $seoPreviewTitle = $form['meta_title'] !== '' ? $form['meta_title'] : ($form['title'] !== '' ? $form['title'] : 'Your service title');
                $seoPreviewDesc = $form['meta_description'] !== '' ? $form['meta_description'] : ($form['short_description'] !== '' ? $form['short_description'] : 'Your service description will appear here.');
                $seoPreviewSlug = $form['slug'] !== '' ? $form['slug'] : 'your-slug';
                ?>
                <section class="corona-card svc-panel" data-panel="seo">
                    <div class="svc-panel-head">
                        <h2><i class="fas fa-magnifying-glass-chart"></i> SEO Settings</h2>
                        <p>Optimize how this gig appears on Google search and social media. Leave a field empty to use the gig's default title, short description and cover image.</p>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_meta_title">Meta Title</label>
                        <input type="text" id="gig_meta_title" name="meta_title" class="corona-input" maxlength="255" placeholder="e.g. Professional Website Design Services | NUR LAB" value="<?php echo htmlspecialchars($form['meta_title']); ?>">
                        <div class="svc-field-foot">
                            <small class="svc-hint">Shown as the blue headline in Google. Ideal length: 50–60 characters.</small>
                            <small class="svc-counter" id="seoTitleCounter">0 / 60</small>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_meta_description">Meta Description</label>
                        <textarea id="gig_meta_description" name="meta_description" class="corona-input" rows="3" maxlength="500" placeholder="Describe this service in 1–2 sentences for Google search results..."><?php echo htmlspecialchars($form['meta_description']); ?></textarea>
                        <div class="svc-field-foot">
                            <small class="svc-hint">The snippet shown below the title in Google. Ideal length: 120–160 characters.</small>
                            <small class="svc-counter" id="seoDescCounter">0 / 160</small>
                        </div>
                    </div>

                    <div class="svc-two-col">
                        <div class="svc-field">
                            <label class="input-label" for="gig_meta_keywords">Focus Keywords</label>
                            <input type="text" id="gig_meta_keywords" name="meta_keywords" class="corona-input" maxlength="500" placeholder="website design, responsive website, web developer" value="<?php echo htmlspecialchars($form['meta_keywords']); ?>">
                            <small class="svc-hint">Comma-separated keywords related to this service.</small>
                        </div>
                        <div class="svc-field">
                            <label class="input-label" for="gig_meta_robots">Search Engine Visibility (Robots)</label>
                            <select id="gig_meta_robots" name="meta_robots" class="corona-input">
                                <option value="index, follow" <?php echo $form['meta_robots'] === 'index, follow' ? 'selected' : ''; ?>>Index, Follow (recommended)</option>
                                <option value="noindex, follow" <?php echo $form['meta_robots'] === 'noindex, follow' ? 'selected' : ''; ?>>No Index, Follow</option>
                                <option value="index, nofollow" <?php echo $form['meta_robots'] === 'index, nofollow' ? 'selected' : ''; ?>>Index, No Follow</option>
                                <option value="noindex, nofollow" <?php echo $form['meta_robots'] === 'noindex, nofollow' ? 'selected' : ''; ?>>No Index, No Follow</option>
                            </select>
                            <small class="svc-hint">Choose whether Google should index this page and follow its links.</small>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_og_image">Social Share Image (OG Image) URL</label>
                        <input type="text" id="gig_og_image" name="og_image" class="corona-input" maxlength="500" placeholder="https://example.com/share-image.jpg" value="<?php echo htmlspecialchars($form['og_image']); ?>">
                        <small class="svc-hint">Image shown when this gig is shared on Facebook, WhatsApp or LinkedIn. Recommended: 1200×630px. Leave empty to use the cover image.</small>
                    </div>

                    <div class="svc-field">
                        <label class="input-label">Google Search Preview</label>
                        <div class="svc-seo-preview">
                            <div class="svc-seo-preview-top">
                                <span class="svc-seo-preview-favicon"><i class="fas fa-globe"></i></span>
                                <span class="svc-seo-preview-site"><?php echo htmlspecialchars((string) setting('site_name', 'NUR LAB')); ?></span>
                            </div>
                            <div class="svc-seo-preview-url"><?php echo htmlspecialchars(SITE_URL); ?>/service/<span id="seoPreviewSlug"><?php echo htmlspecialchars($seoPreviewSlug); ?></span></div>
                            <div class="svc-seo-preview-title" id="seoPreviewTitle"><?php echo htmlspecialchars($seoPreviewTitle); ?></div>
                            <div class="svc-seo-preview-desc" id="seoPreviewDesc"><?php echo htmlspecialchars($seoPreviewDesc); ?></div>
                        </div>
                    </div>

                    <div class="svc-note">
                        <i class="fas fa-lightbulb"></i>
                        <span>Tip: Use your main keyword in the Meta Title and Meta Description, and keep the title under 60 characters for the best visibility on Google.</span>
                    </div>
                </section>

                <!-- Step 7: Publish -->
                <section class="corona-card svc-panel" data-panel="publish">
                    <div class="svc-panel-head">
                        <h2><i class="fas fa-rocket"></i> Publish</h2>
                        <p>Control visibility, ordering and optional external link for this gig.</p>
                    </div>

                    <div class="svc-two-col">
                        <div class="svc-field">
                            <label class="input-label" for="gig_status">Status</label>
                            <select id="gig_status" name="status" class="corona-input">
                                <option value="active" <?php echo $form['status'] === 'active' ? 'selected' : ''; ?>>Active (visible on website)</option>
                                <option value="draft" <?php echo $form['status'] === 'draft' ? 'selected' : ''; ?>>Draft (work in progress, hidden)</option>
                                <option value="inactive" <?php echo $form['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive (hidden)</option>
                            </select>
                        </div>
                        <div class="svc-field">
                            <label class="input-label" for="gig_order">Display Order</label>
                            <input type="number" id="gig_order" name="display_order" class="corona-input" value="<?php echo (int) $form['display_order']; ?>">
                            <small class="svc-hint">Lower numbers appear first.</small>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_slug">Slug (optional)</label>
                        <input type="text" id="gig_slug" name="slug" class="corona-input" maxlength="255" placeholder="Auto-generated from title" value="<?php echo htmlspecialchars($form['slug']); ?>">
                        <small class="svc-hint">Public URL: <?php echo htmlspecialchars(SITE_URL); ?>/service/<em>your-slug</em></small>
                    </div>

                    <div class="svc-field">
                        <label class="input-label" for="gig_external">External URL (optional)</label>
                        <input type="url" id="gig_external" name="external_url" class="corona-input" placeholder="https://example.com/resource" value="<?php echo htmlspecialchars($form['external_url']); ?>">
                        <small class="svc-hint">If set, the gig behaves as an external resource and packages are hidden on the frontend.</small>
                    </div>

                    <div class="svc-publish-summary">
                        <div class="svc-publish-icon"><i class="fas fa-circle-check"></i></div>
                        <div>
                            <strong>Ready to publish?</strong>
                            <p>Review your gig details, then click <em><?php echo $edit_service ? 'Update Gig' : 'Publish Gig'; ?></em>. You can edit it anytime from All Services.</p>
                        </div>
                    </div>

                    <div class="svc-panel-actions">
                        <button type="submit" name="save_service" value="1" class="corona-btn corona-btn-primary"><i class="fas fa-floppy-disk"></i> <?php echo $edit_service ? 'Update Gig' : 'Publish Gig'; ?></button>
                        <a href="services.php" class="corona-btn corona-btn-secondary">Cancel</a>
                    </div>
                </section>
            </div>
        </div>
                </form>
</div>
<?php endif; ?>

<script>
(function () {
    var form = document.getElementById('gigForm');
    if (!form) { return; }

    function activateStep(step) {
        document.querySelectorAll('.svc-step-btn').forEach(function (btn) {
            btn.classList.toggle('is-active', btn.getAttribute('data-step') === step);
        });
        document.querySelectorAll('.svc-panel').forEach(function (panel) {
            panel.classList.toggle('is-active', panel.getAttribute('data-panel') === step);
        });
    }

    document.querySelectorAll('.svc-step-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            activateStep(btn.getAttribute('data-step'));
        });
    });

    // Title character counter
    var titleInput = document.getElementById('gig_title');
    var titleCounter = document.getElementById('titleCounter');
    function updateCounter() {
        if (titleInput && titleCounter) {
            titleCounter.textContent = titleInput.value.length + ' / 80';
        }
    }
    if (titleInput) {
        titleInput.addEventListener('input', updateCounter);
        updateCounter();
    }

    // Description character counter
    var descInput = document.getElementById('gig_description');
    var descCounter = document.getElementById('descCounter');
    function updateDescCounter() {
        if (descInput && descCounter) {
            descCounter.textContent = descInput.value.length + ' / 1200';
        }
    }
    if (descInput) {
        descInput.addEventListener('input', updateDescCounter);
        updateDescCounter();
    }

    // SEO character counters + live Google search preview
    var seoTitleInput = document.getElementById('gig_meta_title');
    var seoDescInput = document.getElementById('gig_meta_description');
    var seoTitleCounter = document.getElementById('seoTitleCounter');
    var seoDescCounter = document.getElementById('seoDescCounter');
    var seoPreviewTitle = document.getElementById('seoPreviewTitle');
    var seoPreviewDesc = document.getElementById('seoPreviewDesc');
    var seoPreviewSlug = document.getElementById('seoPreviewSlug');
    var slugInput = document.getElementById('gig_slug');
    var shortInput = document.getElementById('gig_short');
    function slugifyPreview(text) {
        return String(text || '').toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '') || 'your-slug';
    }
    function updateSeoPreview() {
        if (seoTitleInput && seoTitleCounter) {
            seoTitleCounter.textContent = seoTitleInput.value.length + ' / 60';
            seoTitleCounter.classList.toggle('is-over', seoTitleInput.value.length > 60);
        }
        if (seoDescInput && seoDescCounter) {
            seoDescCounter.textContent = seoDescInput.value.length + ' / 160';
            seoDescCounter.classList.toggle('is-over', seoDescInput.value.length > 160);
        }
        var previewTitle = seoTitleInput ? seoTitleInput.value.trim() : '';
        if (previewTitle === '' && titleInput) { previewTitle = titleInput.value.trim(); }
        if (seoPreviewTitle) { seoPreviewTitle.textContent = previewTitle !== '' ? previewTitle : 'Your service title'; }
        var previewDesc = seoDescInput ? seoDescInput.value.trim() : '';
        if (previewDesc === '' && shortInput) { previewDesc = shortInput.value.trim(); }
        if (seoPreviewDesc) { seoPreviewDesc.textContent = previewDesc !== '' ? previewDesc : 'Your service description will appear here.'; }
        var previewSlug = slugInput ? slugInput.value.trim() : '';
        if (previewSlug === '' && titleInput) { previewSlug = titleInput.value.trim(); }
        if (seoPreviewSlug) { seoPreviewSlug.textContent = previewSlug !== '' ? slugifyPreview(previewSlug) : 'your-slug'; }
    }
    [seoTitleInput, seoDescInput, titleInput, shortInput, slugInput].forEach(function (el) {
        if (el) { el.addEventListener('input', updateSeoPreview); }
    });
    updateSeoPreview();

    // Icon preview
    var iconInput = document.getElementById('gig_icon');
    var iconPreview = document.querySelector('#gigIconPreview i');
    if (iconInput && iconPreview) {
        iconInput.addEventListener('input', function () {
            var val = iconInput.value.trim();
            if (val === '') { val = 'fa-briefcase'; }
            if (val.indexOf('fas ') === -1 && val.indexOf('fab ') === -1 && val.indexOf('far ') === -1) {
                val = 'fas ' + val;
            }
            iconPreview.className = val;
        });
    }

    // Popular package highlight
    document.querySelectorAll('input[name="popular_package"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.svc-pkg-card').forEach(function (card) {
                card.classList.remove('is-popular');
            });
            var card = radio.closest('.svc-pkg-card');
            if (card) { card.classList.add('is-popular'); }
        });
    });

    // Feature rows
    window.addFeatureRow = function (idx) {
        var list = document.querySelector('.svc-feature-list[data-feature-list="' + idx + '"]');
        if (!list) { return; }
        var row = document.createElement('div');
        row.className = 'svc-feature-row';
        row.innerHTML = '<input type="text" name="packages[' + idx + '][features][]" class="corona-input" placeholder="e.g. 5 Page Website">' +
            '<button type="button" class="svc-remove-row" title="Remove feature" onclick="removeFeatureRow(this)"><i class="fas fa-xmark"></i></button>';
        list.appendChild(row);
        var input = row.querySelector('input');
        if (input) { input.focus(); }
    };

    window.removeFeatureRow = function (btn) {
        var row = btn.closest('.svc-feature-row');
        if (!row) { return; }
        var list = row.parentElement;
        if (list && list.querySelectorAll('.svc-feature-row').length > 1) {
            row.remove();
        } else {
            var input = row.querySelector('input');
            if (input) { input.value = ''; }
        }
    };

    // FAQ rows
    function updateFaqCounter() {
        var list = document.getElementById('faqList');
        var counter = document.getElementById('faqCounter');
        if (list && counter) {
            counter.textContent = list.querySelectorAll('.svc-faq-row').length + ' / 10';
        }
    }
    window.addFaqRow = function () {
        var list = document.getElementById('faqList');
        if (!list) { return; }
        if (list.querySelectorAll('.svc-faq-row').length >= 10) {
            alert('You can add up to 10 FAQs.');
            return;
        }
        var row = document.createElement('div');
        row.className = 'svc-faq-row';
        row.innerHTML = '<input type="text" name="faq_q[]" class="corona-input" placeholder="Question">' +
            '<textarea name="faq_a[]" class="corona-input" rows="2" placeholder="Answer"></textarea>' +
            '<button type="button" class="svc-remove-row" title="Remove FAQ" onclick="removeFaqRow(this)"><i class="fas fa-xmark"></i></button>';
        list.appendChild(row);
        var input = row.querySelector('input');
        if (input) { input.focus(); }
        updateFaqCounter();
    };

    window.removeFaqRow = function (btn) {
        var row = btn.closest('.svc-faq-row');
        if (row) { row.remove(); updateFaqCounter(); }
    };
    updateFaqCounter();

    // Gig attributes
    var attrIndex = <?php echo isset($attrRows) ? max(1, count($attrRows)) : 1; ?>;
    window.addAttrRow = function () {
        var list = document.getElementById('attrList');
        if (!list) { return; }
        var idx = attrIndex++;
        var row = document.createElement('div');
        row.className = 'svc-attr-row';
        row.innerHTML = '<input type="text" name="attributes[' + idx + '][name]" class="corona-input" placeholder="Attribute (e.g. Framework)">' +
            '<input type="text" name="attributes[' + idx + '][value]" class="corona-input" placeholder="Value (e.g. Laravel)">' +
            '<button type="button" class="svc-remove-row" title="Remove attribute" onclick="removeAttrRow(this)"><i class="fas fa-xmark"></i></button>';
        list.appendChild(row);
        var input = row.querySelector('input');
        if (input) { input.focus(); }
    };
    window.removeAttrRow = function (btn) {
        var row = btn.closest('.svc-attr-row');
        if (row) { row.remove(); }
    };

    // Service highlights
    var highlightIndex = <?php echo max(1, count($form['highlights'])); ?>;
    window.addHighlightRow = function () {
        var list = document.getElementById('highlightList');
        if (!list) { return; }
        var idx = highlightIndex++;
        var row = document.createElement('div');
        row.className = 'svc-highlight-row';
        row.innerHTML = '<input type="text" name="highlights[' + idx + ']" class="corona-input" placeholder="e.g. Fast Delivery">' +
            '<button type="button" class="svc-remove-row" title="Remove highlight" onclick="removeHighlightRow(this)"><i class="fas fa-xmark"></i></button>';
        list.appendChild(row);
        var input = row.querySelector('input');
        if (input) { input.focus(); }
    };
    window.removeHighlightRow = function (btn) {
        var row = btn.closest('.svc-highlight-row');
        if (!row) { return; }
        var list = row.parentElement;
        if (list && list.querySelectorAll('.svc-highlight-row').length > 1) {
            row.remove();
        } else {
            var input = row.querySelector('input');
            if (input) { input.value = ''; }
        }
    };

    // Gig extras
    var extraIndex = <?php echo count($form['extras']); ?>;
    window.addExtraRow = function () {
        var list = document.getElementById('extraList');
        if (!list) { return; }
        var idx = extraIndex++;
        var row = document.createElement('div');
        row.className = 'svc-extra-row';
        row.innerHTML = '<input type="text" name="extras[' + idx + '][name]" class="corona-input" placeholder="Extra name (e.g. Source File)">' +
            '<input type="number" name="extras[' + idx + '][price]" class="corona-input" min="0" step="1" placeholder="Price (৳)">' +
            '<input type="number" name="extras[' + idx + '][delivery]" class="corona-input" min="0" step="1" placeholder="+ Days">' +
            '<input type="text" name="extras[' + idx + '][description]" class="corona-input" placeholder="Short description (optional)">' +
            '<button type="button" class="svc-remove-row" title="Remove extra" onclick="removeExtraRow(this)"><i class="fas fa-xmark"></i></button>';
        list.appendChild(row);
        var input = row.querySelector('input');
        if (input) { input.focus(); }
    };
    window.removeExtraRow = function (btn) {
        var row = btn.closest('.svc-extra-row');
        if (row) { row.remove(); }
    };

    // Portfolio documents
    var docIndex = <?php echo count($form['documents']); ?>;
    window.addDocRow = function () {
        var list = document.getElementById('docList');
        if (!list) { return; }
        var idx = docIndex++;
        var row = document.createElement('div');
        row.className = 'svc-doc-row';
        row.innerHTML = '<input type="text" name="documents[' + idx + '][title]" class="corona-input" placeholder="Title (e.g. Portfolio PDF)">' +
            '<input type="url" name="documents[' + idx + '][url]" class="corona-input" placeholder="https://example.com/portfolio.pdf">' +
            '<button type="button" class="svc-remove-row" title="Remove document" onclick="removeDocRow(this)"><i class="fas fa-xmark"></i></button>';
        list.appendChild(row);
        var input = row.querySelector('input');
        if (input) { input.focus(); }
    };
    window.removeDocRow = function (btn) {
        var row = btn.closest('.svc-doc-row');
        if (row) { row.remove(); }
    };

    // Buyer requirements
    var reqIndex = <?php echo count($form['requirements']); ?>;
    window.toggleReqOptions = function (sel) {
        var row = sel.closest('.svc-req-row');
        if (!row) { return; }
        var wrap = row.querySelector('.svc-req-options');
        if (wrap) { wrap.style.display = sel.value === 'choice' ? '' : 'none'; }
    };
    window.addReqRow = function () {
        var list = document.getElementById('reqList');
        if (!list) { return; }
        var idx = reqIndex++;
        var row = document.createElement('div');
        row.className = 'svc-req-row';
        row.innerHTML = '<div class="svc-req-main">' +
            '<input type="text" name="requirements[' + idx + '][question]" class="corona-input" placeholder="Question (e.g. Please share your brand guidelines)">' +
            '<select name="requirements[' + idx + '][type]" class="corona-input svc-req-type" onchange="toggleReqOptions(this)">' +
                '<option value="text">Free text</option><option value="choice">Multiple choice</option><option value="file">File attachment</option>' +
            '</select>' +
            '<button type="button" class="svc-remove-row" title="Remove requirement" onclick="removeReqRow(this)"><i class="fas fa-xmark"></i></button>' +
            '</div>' +
            '<div class="svc-req-options" style="display:none;">' +
                '<span class="svc-req-options-label">Options (comma separated)</span>' +
                '<input type="text" name="requirements[' + idx + '][options]" class="corona-input" placeholder="Options separated by comma (e.g. Minimal, Corporate, Vintage)">' +
            '</div>' +
            '<label class="svc-req-required"><input type="checkbox" name="requirements[' + idx + '][required]" value="1" checked><span>Mandatory before order starts</span></label>';
        list.appendChild(row);
        var input = row.querySelector('input');
        if (input) { input.focus(); }
    };
    window.removeReqRow = function (btn) {
        var row = btn.closest('.svc-req-row');
        if (row) { row.remove(); }
    };

    // Make sure hidden required fields become visible before native validation focuses them
    form.addEventListener('invalid', function (e) {
        var panel = e.target.closest ? e.target.closest('.svc-panel') : null;
        if (panel) {
            activateStep(panel.getAttribute('data-panel'));
        }
    }, true);

    form.addEventListener('submit', function (e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            var firstInvalid = form.querySelector(':invalid');
            if (firstInvalid) {
                var panel = firstInvalid.closest('.svc-panel');
                if (panel) { activateStep(panel.getAttribute('data-panel')); }
                firstInvalid.focus();
            }
        }
    });
})();
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
