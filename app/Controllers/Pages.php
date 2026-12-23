<?php

namespace App\Controllers;

use App\Models\BlogModel;
use App\Models\CategoryModel;
use App\Models\ServiceModel;
use App\Models\SaasServiceModel;
use App\Models\TeamModel;
use App\Models\ToolModel;

require_once APPPATH . 'Libraries/legacy/site_pages.php';

class Pages extends BaseController
{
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

    public function services(): string
    {
        $allServices = (new ServiceModel())->active(200);
        $grouped     = [];
        foreach ($allServices as $service) {
            $cat = $service['category'] ?: 'Other Services';
            $grouped[$cat][] = $service;
        }

        return $this->render('services', 'Our Services', view('pages/services', [
            'groupedServices' => $grouped,
        ]), 'services.css');
    }

    public function servicesLegacyRedirect(): \CodeIgniter\HTTP\RedirectResponse
    {
        return redirect()->to(site_url('services'), 301);
    }

    public function serviceLegacyRedirect(string $slugOrId)
    {
        if ($this->request->getMethod() === 'POST') {
            return $this->service($slugOrId);
        }

        return redirect()->to(site_url('service/' . $slugOrId), 301);
    }

    public function service(string $slugOrId)
    {
        $service = (new ServiceModel())->findBySlugOrId($slugOrId);
        if (! $service) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $orderSuccess = false;
        $errorMsg     = '';

        $currentUser   = null;
        $sessionUserId = (int) (session('user_id') ?? 0);
        if ($sessionUserId > 0) {
            $currentUser = db_connect()->table('users')->where('id', $sessionUserId)->get()->getRowArray();
        }
        $profile = $this->profileStatus($currentUser);

        if ($this->request->getMethod() === 'POST' && $this->request->getPost('place_order')) {
            if (! $currentUser) {
                return redirect()->to(site_url('user/login') . '?redirect=' . rawurlencode('service/' . ($service['slug'] ?: $service['id'])) . '&login_required=1');
            }

            require_once APPPATH . 'Libraries/legacy/bootstrap.php';
            require_once APPPATH . 'Libraries/legacy/models/Order.php';
            helper('order_workspace');

            // Payment gateway is mandatory for every service/gig order.
            if (! \App\Libraries\PipraPay::isEnabled()) {
                $errorMsg = 'Online payment is currently unavailable. Orders cannot be placed right now. Please try again later.';
            } else {
                $orderModel = new \Order();
                $userId     = (int) $currentUser['id'];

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
                    if (trim((string) ($currentUser['full_name'] ?? '')) === '' && $customerName !== '') {
                        $fill['full_name'] = $customerName;
                    }
                    if (trim((string) ($currentUser['email'] ?? '')) === '' && $customerEmail !== '') {
                        $fill['email'] = $customerEmail;
                    }
                    if (trim((string) ($currentUser['phone'] ?? '')) === '' && $customerPhone !== '') {
                        $fill['phone'] = $customerPhone;
                    }
                    if (trim((string) ($currentUser['present_address'] ?? '')) === '' && trim((string) ($currentUser['address'] ?? '')) === '' && $customerAddress !== '') {
                        $fill['present_address'] = $customerAddress;
                    }
                    if ($fill !== []) {
                        $fill['updated_at'] = date('Y-m-d H:i:s');
                        db_connect()->table('users')->where('id', (int) $currentUser['id'])->update($fill);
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
                        'user_id'          => $userId,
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
                        // Every order must go through the online payment gateway.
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

                            if (function_exists('order_workspace_log')) {
                                order_workspace_log((int) $newOrderId, 'user', $userId, $profile['name'] ?: (string) ($currentUser['username'] ?? 'Customer'), 'order_placed', 'Order placed for ' . $service['title'] . ' (' . $resolvedPackage['name'] . ')');
                            }

                            return redirect()->to((string) $ppRes['data']['pp_url']);
                        }

                        // Payment session could not be created: remove the unpaid order.
                        db_connect()->table('service_orders')->where('id', (int) $newOrderId)->delete();

                        $ppError  = ! empty($ppRes['error']) ? (string) $ppRes['error'] : 'Please try again.';
                        $errorMsg = 'Could not start online payment. ' . $ppError;
                    } else {
                        $errorMsg = 'Failed to place order. Please try again.';
                    }
                }
            }

            if ($currentUser) {
                $freshUser = db_connect()->table('users')->where('id', (int) $currentUser['id'])->get()->getRowArray();
                if ($freshUser) {
                    $currentUser = $freshUser;
                    $profile     = $this->profileStatus($currentUser);
                }
            }
        }

        $packages = ! empty($service['packages']) ? json_decode((string) $service['packages'], true) : [];

        $serviceTitle = trim((string) ($service['title'] ?? ''));
        $metaTitle    = trim((string) ($service['meta_title'] ?? ''));
        $metaDesc     = trim((string) ($service['meta_description'] ?? ''));
        $metaKeywords = trim((string) ($service['meta_keywords'] ?? ''));
        $metaRobots   = trim((string) ($service['meta_robots'] ?? ''));
        $ogImageRaw   = trim((string) ($service['og_image'] ?? ''));
        if ($ogImageRaw === '') {
            $ogImageRaw = trim((string) ($service['image'] ?? ''));
        }
        if ($metaDesc === '') {
            $fallbackDesc = trim((string) ($service['short_description'] ?? ''));
            if ($fallbackDesc === '') {
                $fallbackDesc = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($service['description'] ?? ''))));
            }
            $metaDesc = mb_substr($fallbackDesc, 0, 160);
        }
        $canonicalUrl = site_url('service/' . ($service['slug'] ?: $service['id']));
        $ogImageUrl   = $ogImageRaw !== '' ? media_url($ogImageRaw) : '';
        if ($ogImageUrl !== '' && str_starts_with($ogImageUrl, '/') && ! str_starts_with($ogImageUrl, '//')) {
            $ogImageUrl = rtrim(base_url(), '/') . $ogImageUrl;
        }
        $seoSchema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Service',
            'name'        => $serviceTitle,
            'description' => $metaDesc,
            'url'         => $canonicalUrl,
            'serviceType' => $serviceTitle,
            'provider'    => [
                '@type' => 'Organization',
                'name'  => (string) setting('site_name', 'NUR LAB'),
                'url'   => base_url(),
            ],
        ];
        if ($ogImageUrl !== '') {
            $seoSchema['image'] = $ogImageUrl;
        }
        $minPrice = (float) ($service['price'] ?? 0);
        if ($minPrice > 0) {
            $seoSchema['offers'] = [
                '@type'         => 'Offer',
                'price'         => $minPrice,
                'priceCurrency' => 'BDT',
                'url'           => $canonicalUrl,
            ];
        }
        $seo = [
            'title'          => $metaTitle,
            'description'    => $metaDesc,
            'keywords'       => $metaKeywords,
            'robots'         => $metaRobots,
            'canonical'      => $canonicalUrl,
            'og_title'       => $metaTitle !== '' ? $metaTitle : $serviceTitle,
            'og_description' => $metaDesc,
            'og_image'       => $ogImageUrl,
            'json_ld'        => $seoSchema,
        ];

        return $this->render('services', (string) $service['title'], view('pages/service_detail', [
            'service'       => $service,
            'packages'      => is_array($packages) ? $packages : [],
            'order_success' => $orderSuccess,
            'error_msg'     => $errorMsg,
            'profile'       => $profile,
            'is_logged_in'  => $currentUser !== null,
        ]), 'services.css', $seo);
    }

    public function resources(): string
    {
        helper('resource');
        resource_ensure_schema();

        $all       = resource_all(true, 500);
        $grouped   = [];
        foreach ($all as $resource) {
            $cat = trim((string) ($resource['category'] ?? '')) ?: 'General';
            $grouped[$cat][] = $resource;
        }

        $seo = [
            'title'       => 'Resources - ' . setting('site_name', 'NUR LAB'),
            'description' => 'Browse ready-to-use digital resources, scripts, templates and software from ' . setting('site_name', 'NUR LAB') . '.',
            'canonical'   => site_url('resources'),
        ];

        return $this->render('resources', 'Resources', view('pages/resources', [
            'groupedResources' => $grouped,
        ]), 'services.css', $seo);
    }

    public function smsSubscription(): string
    {
        require_once APPPATH . 'Libraries/legacy/sms_manager.php';
        $packages = [];
        try {
            $conn = sms_pdo();
            sms_ensure_tables($conn);
            $packages = $conn->query("SELECT * FROM sms_packages WHERE status = 'active' ORDER BY display_order ASC, id ASC")->fetchAll();
        } catch (\Throwable $e) {
            log_message('error', 'SMS subscription packages load failed: ' . $e->getMessage());
        }

        $seo = [
            'description' => 'View all available SMS subscription packages and pricing.',
            'canonical'   => site_url('sms-subscription'),
        ];

        return $this->render('sms-subscription', 'SMS Subscription', view('pages/sms_subscription', [
            'packages' => $packages,
        ]), 'sms-subscription.css', $seo);
    }

    public function mosqueManagement(): string
    {
        require_once APPPATH . 'Libraries/legacy/mosque_manager.php';
        $packages = [];
        $apkInfo  = mosque_apk_info();
        try {
            $conn = mosque_pdo();
            mosque_ensure_tables($conn);
            $packages = mosque_active_packages($conn);
        } catch (\Throwable $e) {
            log_message('error', 'Mosque management packages load failed: ' . $e->getMessage());
        }

        $seo = [
            'description' => 'Download the Mosque Management Android app (APK) and view subscription packages.',
            'canonical'   => site_url('mosque-management'),
        ];

        return $this->render('mosque-management', 'Mosque Management', view('pages/mosque_management', [
            'packages' => $packages,
            'apkInfo'  => $apkInfo,
        ]), 'sms-subscription.css', $seo);
    }

    public function resource(string $slugOrId)
    {
        helper('resource');
        resource_ensure_schema();

        $resource = resource_find_by_slug_or_id($slugOrId, true);
        if (! $resource) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $errorMsg      = '';
        $currentUser   = null;
        $sessionUserId = (int) (session('user_id') ?? 0);
        if ($sessionUserId > 0) {
            $currentUser = db_connect()->table('users')->where('id', $sessionUserId)->get()->getRowArray();
        }
        $profile = $this->profileStatus($currentUser);

        $purchased   = false;
        $downloadUrl = '';
        if ($currentUser) {
            $purchased = resource_user_has_paid_order((int) ($currentUser['id'] ?? 0), (int) ($resource['id'] ?? 0));
            if ($purchased) {
                $downloadUrl = resource_download_url((string) ($resource['resource_url'] ?? ''));
            }
        }

        if ($this->request->getMethod() === 'POST' && $this->request->getPost('place_order')) {
            if (! $currentUser) {
                return redirect()->to(site_url('user/login') . '?redirect=' . rawurlencode('resource/' . ($resource['slug'] ?: $resource['id'])) . '&login_required=1');
            }

            $post = [
                'customer_name'  => $this->request->getPost('customer_name'),
                'customer_email' => $this->request->getPost('customer_email'),
                'customer_phone' => $this->request->getPost('customer_phone'),
                'order_details'  => $this->request->getPost('order_details'),
            ];

            $result = resource_place_order($resource, $currentUser, $post, $profile);
            if (! empty($result['ok']) && ! empty($result['redirect'])) {
                return redirect()->to((string) $result['redirect']);
            }
            $errorMsg = (string) ($result['error'] ?? 'Could not place the order. Please try again.');

            $freshUser = db_connect()->table('users')->where('id', (int) $currentUser['id'])->get()->getRowArray();
            if ($freshUser) {
                $currentUser = $freshUser;
                $profile     = $this->profileStatus($currentUser);
            }
        }

        $resTitle     = trim((string) ($resource['title'] ?? ''));
        $metaTitle    = trim((string) ($resource['meta_title'] ?? ''));
        $metaDesc     = trim((string) ($resource['meta_description'] ?? ''));
        $metaKeywords = trim((string) ($resource['meta_keywords'] ?? ''));
        $metaRobots   = trim((string) ($resource['meta_robots'] ?? ''));
        $ogImageRaw   = trim((string) ($resource['og_image'] ?? ''));
        if ($ogImageRaw === '') {
            $ogImageRaw = trim((string) ($resource['image'] ?? ''));
        }
        if ($metaDesc === '') {
            $fallbackDesc = trim((string) ($resource['short_description'] ?? ''));
            if ($fallbackDesc === '') {
                $fallbackDesc = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($resource['description'] ?? ''))));
            }
            $metaDesc = mb_substr($fallbackDesc, 0, 160);
        }
        if ($metaKeywords === '' && ! empty($resource['tags'])) {
            $metaKeywords = trim((string) $resource['tags']);
        }
        $canonicalUrl = site_url('resource/' . ($resource['slug'] ?: $resource['id']));
        $ogImageUrl   = $ogImageRaw !== '' ? media_url($ogImageRaw) : '';
        if ($ogImageUrl !== '' && str_starts_with($ogImageUrl, '/') && ! str_starts_with($ogImageUrl, '//')) {
            $ogImageUrl = rtrim(base_url(), '/') . $ogImageUrl;
        }
        $seoSchema = [
            '@context'    => 'https://schema.org',
            '@type'       => 'Product',
            'name'        => $resTitle,
            'description' => $metaDesc,
            'url'         => $canonicalUrl,
            'category'    => (string) ($resource['category'] ?? 'General'),
            'offers'      => [
                '@type'         => 'Offer',
                'price'         => (float) ($resource['price'] ?? 0),
                'priceCurrency' => 'BDT',
                'availability'  => 'https://schema.org/InStock',
                'url'           => $canonicalUrl,
            ],
        ];
        if ($ogImageUrl !== '') {
            $seoSchema['image'] = $ogImageUrl;
        }
        $seo = [
            'title'          => $metaTitle,
            'description'    => $metaDesc,
            'keywords'       => $metaKeywords,
            'robots'         => $metaRobots,
            'canonical'      => $canonicalUrl,
            'og_title'       => $metaTitle !== '' ? $metaTitle : $resTitle,
            'og_description' => $metaDesc,
            'og_image'       => $ogImageUrl,
            'json_ld'        => $seoSchema,
        ];

        return $this->render('resources', (string) $resource['title'], view('pages/resource_detail', [
            'resource'     => $resource,
            'error_msg'    => $errorMsg,
            'profile'      => $profile,
            'is_logged_in' => $currentUser !== null,
            'purchased'    => $purchased,
            'download_url' => $downloadUrl,
        ]), 'services.css', $seo);
    }

    public function tools(): string
    {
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

        return $this->render('tools', 'Free Tools', view('pages/tools', [
            'groupedTools' => $grouped,
            'catIcons'     => $catIcons,
        ]), 'services.css');
    }

    public function tool(string $slugOrId): string
    {
        $tool = (new ToolModel())->findBySlugOrId($slugOrId);
        if (! $tool) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('tools', (string) $tool['title'], view('pages/tool_detail', [
            'tool'      => $tool,
            'geminiKey' => (string) setting('gemini_api_key', ''),
        ]));
    }

    public function saasService(): string
    {
        $items   = (new SaasServiceModel())->active(200);
        $grouped = [];
        foreach ($items as $item) {
            $cat = trim((string) ($item['category'] ?? ''));
            if ($cat === '') {
                $cat = 'SaaS Service';
            }
            $grouped[$cat][] = $item;
        }

        return $this->render('saas-service', 'SaaS Service', view('pages/saas-service', [
            'groupedSaasServices' => $grouped,
            'saasServiceItems'    => $items,
        ]), 'services.css');
    }

    public function blogs(): string
    {
        $blogModel  = new BlogModel();
        $categoryId = $this->request->getGet('category') ? (int) $this->request->getGet('category') : null;

        $allBlogs = $blogModel->allWithCategory();
        $categoryCounts = [];
        foreach ($allBlogs as $blog) {
            $cid = (int) ($blog['category_id'] ?? 0);
            if ($cid > 0) {
                $categoryCounts[$cid] = ($categoryCounts[$cid] ?? 0) + 1;
            }
        }

        $blogs = $allBlogs;
        if ($categoryId) {
            $blogs = array_values(array_filter($blogs, static fn ($b) => (int) ($b['category_id'] ?? 0) === $categoryId));
        }
        $categories = $blogModel->categories();

        return $this->render('blogs', 'Editorial Feed', view('pages/blogs', [
            'blogs'          => $blogs,
            'categories'     => $categories,
            'category_id'    => $categoryId,
            'categoryCounts' => $categoryCounts,
            'totalBlogs'     => count($allBlogs),
        ]), 'blogs.css');
    }

    public function blog(string $slug): string
    {
        $blogModel = new BlogModel();
        $blog = $blogModel->findBySlugWithCategory($slug);
        if (! $blog) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $relatedBlogs = [];
        $categoryId = (int) ($blog['category_id'] ?? 0);
        if ($categoryId > 0) {
            foreach ($blogModel->allWithCategory() as $item) {
                if ((int) ($item['id'] ?? 0) === (int) ($blog['id'] ?? 0)) {
                    continue;
                }
                if ((int) ($item['category_id'] ?? 0) === $categoryId) {
                    $relatedBlogs[] = $item;
                    if (count($relatedBlogs) >= 3) {
                        break;
                    }
                }
            }
        }

        return $this->render('blogs', (string) $blog['title'], view('pages/blog_detail', [
            'blog'         => $blog,
            'relatedBlogs' => $relatedBlogs,
        ]), 'blog-detail.css');
    }

    public function team(): string
    {
        $members = (new TeamModel())->active(50);

        return $this->render('team', 'Our Team', view('pages/team', [
            'members' => $members,
        ]));
    }

    public function about(): string
    {
        $page = site_pages_get('about');
        if (! $page || ($page['status'] ?? '') !== 'enabled') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('about', (string) $page['title'], view('pages/about', [
            'page'           => $page,
            'contentHtml'    => site_pages_render_content((string) ($page['content'] ?? '')),
            'contactEnabled' => site_pages_enabled('contact'),
        ]), 'site-pages.css', $this->sitePageSeo($page));
    }

    public function contact(): string
    {
        $page = site_pages_get('contact');
        if (! $page || ($page['status'] ?? '') !== 'enabled') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('contact', (string) $page['title'], view('pages/contact', [
            'page'        => $page,
            'contentHtml' => site_pages_render_content((string) ($page['content'] ?? '')),
        ]), 'site-pages.css', $this->sitePageSeo($page));
    }

    public function sitePage(string $slug): string
    {
        $allowed = ['privacy-policy', 'terms-conditions', 'refund-policy', 'cookie-policy', 'disclaimer', 'acceptable-use-policy'];
        if (! in_array($slug, $allowed, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $page = site_pages_get($slug);
        if (! $page || ($page['status'] ?? '') !== 'enabled') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $content = (string) ($page['content'] ?? '');
        $otherPolicies = [];
        foreach (site_pages_all() as $sp) {
            $spSlug = (string) ($sp['slug'] ?? '');
            if (in_array($spSlug, $allowed, true) && $spSlug !== $slug && ($sp['status'] ?? '') === 'enabled') {
                $otherPolicies[] = $sp;
            }
        }

        return $this->render($slug, (string) $page['title'], view('pages/policy', [
            'page'           => $page,
            'contentHtml'    => site_pages_render_content($content),
            'toc'            => site_pages_toc($content),
            'contactEnabled' => site_pages_enabled('contact'),
            'otherPolicies'  => $otherPolicies,
        ]), 'site-pages.css', $this->sitePageSeo($page));
    }

    public function faq(): string
    {
        $page = site_pages_get('faq');
        if (! $page || ($page['status'] ?? '') !== 'enabled') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $content = (string) ($page['content'] ?? '');
        $parsed  = site_pages_sections($content);

        return $this->render('faq', (string) $page['title'], view('pages/faq', [
            'page'           => $page,
            'introHtml'      => $parsed['introHtml'],
            'sections'       => $parsed['sections'],
            'contactEnabled' => site_pages_enabled('contact'),
        ]), 'site-pages.css', $this->sitePageSeo($page));
    }

    public function careers(): string
    {
        $page = site_pages_get('careers');
        if (! $page || ($page['status'] ?? '') !== 'enabled') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('careers', (string) $page['title'], view('pages/careers', [
            'page'           => $page,
            'contentHtml'    => site_pages_render_content((string) ($page['content'] ?? '')),
            'contactEnabled' => site_pages_enabled('contact'),
        ]), 'site-pages.css', $this->sitePageSeo($page));
    }

    private function sitePageSeo(array $page): array
    {
        $title = trim((string) ($page['title'] ?? ''));
        $desc  = trim((string) ($page['meta_description'] ?? ''));
        if ($desc === '') {
            $desc = trim((string) ($page['subtitle'] ?? ''));
        }
        if ($desc === '') {
            $desc = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) ($page['content'] ?? ''))));
        }
        $desc = mb_substr($desc, 0, 160);

        $seo = [
            'title'       => $title,
            'description' => $desc,
            'keywords'    => trim((string) ($page['meta_keywords'] ?? '')),
        ];
        $slug = trim((string) ($page['slug'] ?? ''));
        if ($slug !== '') {
            $seo['canonical'] = site_url('pages/' . $slug);
        }

        return $seo;
    }

    public function pricing(): string
    {
        $services = (new ServiceModel())->active(50);

        return $this->render('pricing', 'Pricing', view('pages/pricing', [
            'services' => $services,
        ]));
    }

    public function sitemap(): string
    {
        helper('resource');
        resource_ensure_schema();
        $services     = (new ServiceModel())->active(200);
        $tools        = (new ToolModel())->active(200);
        $blogs        = (new BlogModel())->allWithCategory();
        $resources    = resource_all(true, 500);
        $dynamicPages = db_connect()->table('dynamic_pages')->where('status', 'Published')->get()->getResultArray();
        $sitePages    = array_values(array_filter(site_pages_all(), static fn ($p) => ($p['status'] ?? '') === 'enabled'));

        return $this->render('sitemap', 'Sitemap', view('pages/sitemap', [
            'services'     => $services,
            'tools'        => $tools,
            'blogs'        => $blogs,
            'resources'    => $resources,
            'dynamicPages' => $dynamicPages,
            'sitePages'    => $sitePages,
        ]));
    }

    public function sitemapXml()
    {
        helper('resource');
        resource_ensure_schema();
        $base = rtrim(site_url('/'), '/');
        $urls = [];
        $add  = static function (string $loc, string $lastmod = '', string $freq = 'weekly', string $prio = '0.8') use (&$urls): void {
            if ($loc === '' || isset($urls[$loc])) {
                return;
            }
            $d = $lastmod !== '' ? substr($lastmod, 0, 10) : date('Y-m-d');
            if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
                $d = date('Y-m-d');
            }
            $urls[$loc] = ['loc' => $loc, 'lastmod' => $d, 'changefreq' => $freq, 'priority' => $prio];
        };

        $add($base . '/', date('Y-m-d'), 'daily', '1.0');
        foreach (['services', 'resources', 'saas-service', 'sms-subscription', 'pages/about', 'pages/blogs', 'pages/pricing', 'pages/team', 'pages/tools', 'pages/contact'] as $p) {
            $add($base . '/' . $p, date('Y-m-d'), 'weekly', '0.8');
        }
        foreach ((new ServiceModel())->active(200) as $s) {
            $add($base . '/service/' . ($s['slug'] ?: $s['id']), (string) ($s['updated_at'] ?? ''), 'weekly', '0.8');
        }
        foreach (resource_all(true, 500) as $r) {
            $add($base . '/resource/' . ($r['slug'] ?: $r['id']), (string) ($r['updated_at'] ?? ''), 'weekly', '0.8');
        }
        foreach ((new ToolModel())->active(200) as $t) {
            if (empty($t['external_url'])) {
                $add($base . '/pages/tool/' . ($t['slug'] ?: $t['id']), (string) ($t['updated_at'] ?? ''), 'weekly', '0.7');
            }
        }
        foreach ((new BlogModel())->allWithCategory() as $b) {
            if (! empty($b['slug'])) {
                $add($base . '/pages/blog/' . $b['slug'], (string) ($b['updated_at'] ?? ''), 'monthly', '0.7');
            }
        }
        try {
            foreach (db_connect()->table('dynamic_pages')->where('status', 'Published')->get()->getResultArray() as $dp) {
                if (! empty($dp['slug'])) {
                    $add($base . '/pages/page/' . $dp['slug'], (string) ($dp['updated_at'] ?? ''), 'monthly', '0.6');
                }
            }
        } catch (\Throwable $e) {
        }

        $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
        $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n";
            $xml .= '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</loc>\n";
            $xml .= '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
            $xml .= '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
            $xml .= '    <priority>' . $u['priority'] . "</priority>\n";
            $xml .= "  </url>\n";
        }
        $xml .= "</urlset>\n";

        return $this->response->setContentType('application/xml')->setBody($xml);
    }

    public function dynamic(string $slug): string
    {
        $page = db_connect()->table('dynamic_pages')->where('slug', $slug)->get()->getRowArray();
        if (! $page || ($page['status'] ?? '') !== 'Published') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('dynamic', (string) $page['title'], view('pages/dynamic', [
            'page' => $page,
        ]));
    }

    public function dynamicQuery(): string
    {
        $slug = (string) ($this->request->getGet('slug') ?? '');
        if ($slug === '') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->dynamic($slug);
    }

    public function serviceQuery()
    {
        $id = (string) ($this->request->getGet('id') ?? '');
        if ($id === '' || ! (new ServiceModel())->findBySlugOrId($id)) {
            return redirect()->to(site_url('services'));
        }

        return $this->service($id);
    }

    public function toolQuery()
    {
        $slug = (string) ($this->request->getGet('slug') ?? '');
        if ($slug === '' || ! (new ToolModel())->findBySlugOrId($slug)) {
            return redirect()->to(site_url('pages/tools'));
        }

        return $this->tool($slug);
    }

    public function blogQuery()
    {
        $slug = (string) ($this->request->getGet('slug') ?? '');
        if ($slug === '' || ! (new BlogModel())->findBySlugWithCategory($slug)) {
            return redirect()->to(site_url('pages/blogs'));
        }

        return $this->blog($slug);
    }

    public function forgotPassword(): string
    {
        require_once APPPATH . 'Libraries/legacy/bootstrap.php';
        require_once APPPATH . 'Libraries/legacy/models/User.php';
        require_once APPPATH . 'Libraries/legacy/utils/Mailer.php';

        $message = '';
        $error   = '';

        if ($this->request->getMethod() === 'POST') {
            $email = trim((string) ($this->request->getPost('email') ?? ''));
            if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                $ipKey    = 'forgot_pw_ip_' . security_client_ip();
                $emailKey = 'forgot_pw_email_' . strtolower($email);
                if (! security_rate_limit($ipKey, 10, 900) || ! security_rate_limit($emailKey, 3, 900)) {
                    $error = 'Too many password reset requests. Please wait 15 minutes and try again.';
                } else {
                    $db   = new \Database();
                    $conn = $db->getConnection();

                    $stmt = $conn->prepare('SELECT id, full_name FROM users WHERE email = ?');
                    $stmt->execute([$email]);
                    $user = $stmt->fetch(\PDO::FETCH_ASSOC);

                    if ($user) {
                        $token   = bin2hex(random_bytes(32));
                        $tokenHash = hash('sha256', $token);
                        $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                        $stmt = $conn->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?');
                        if ($stmt->execute([$tokenHash, $expires, $user['id']])) {
                            $resetLink = SITE_URL . '/pages/reset_password.php?token=' . $token;
                            try {
                                $mailer = \Mailer::getInstance();
                                $mailer->sendPasswordReset($email, $resetLink);
                            } catch (\Throwable $e) {
                                log_message('error', 'Password reset mail failed: ' . $e->getMessage());
                            }
                        }
                    }

                    // Always show the same message to prevent account enumeration.
                    $message = 'If that email exists in our system, a reset link has been sent.';
                }
            }
        }

        return $this->render('forgot_password', 'Forgot Password', view('pages/forgot_password', [
            'message' => $message,
            'error'   => $error,
        ]));
    }

    public function resetPassword()
    {
        require_once APPPATH . 'Libraries/legacy/bootstrap.php';
        require_once APPPATH . 'Libraries/legacy/models/User.php';

        $message = '';
        $error   = '';
        $token   = (string) ($this->request->getGet('token') ?? '');

        if ($token === '') {
            return redirect()->to(site_url('admin/login'));
        }

        $db   = new \Database();
        $conn = $db->getConnection();

        $tokenHash = hash('sha256', $token);
        $stmt = $conn->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_expires > CURRENT_TIMESTAMP');
        $stmt->execute([$tokenHash]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (! $user) {
            $error = 'This password reset link is invalid or has expired.';
        }

        if ($this->request->getMethod() === 'POST' && $user) {
            $password         = $this->request->getPost('password') ?? '';
            $confirm_password = $this->request->getPost('confirm_password') ?? '';

            $rlKey = 'reset_pw_' . security_client_ip();
            if (! security_rate_limit($rlKey, 10, 900)) {
                $error = 'Too many attempts. Please wait 15 minutes and try again.';
            } elseif (! security_password_strong($password)) {
                $error = 'Password must be at least 8 characters and include letters and numbers.';
            } elseif ($password !== $confirm_password) {
                $error = 'Passwords do not match.';
            } else {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);

                $stmt = $conn->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?');
                if ($stmt->execute([$password_hash, $user['id']])) {
                    $message = "Your password has been successfully reset. <a href='" . site_url('admin/login') . "'>Login here</a>";
                } else {
                    $error = 'Failed to update password. Please try again.';
                }
            }
        }

        return $this->render('reset_password', 'Reset Password', view('pages/reset_password', [
            'message' => $message,
            'error'   => $error,
            'user'    => $user,
        ]));
    }

    private function render(string $page, string $title, string $content, string|array $pageCss = '', array $seo = []): string
    {
        return view('layouts/main', [
            'page'      => $page,
            'pageTitle' => $title,
            'pageCss'   => $pageCss,
            'content'   => $content,
            'seo'       => $seo,
        ]);
    }
}