<?php

namespace App\Controllers;

use App\Models\BlogModel;
use App\Models\CategoryModel;
use App\Models\ServiceModel;
use App\Models\SaasServiceModel;
use App\Models\TeamModel;
use App\Models\ToolModel;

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

                if ($customerName === '' || $customerEmail === '' || $customerPhone === '') {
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
                                order_workspace_log((int) $newOrderId, 'user', $userId, $profile['name'] ?: (string) ($currentUser['username'] ?? 'Customer'), 'order_placed', 'Order placed for ' . $service['title'] . ' (' . (string) $this->request->getPost('package_name') . ')');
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
        ]));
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
        ]), 'saas-service.css');
    }

    public function blogs(): string
    {
        $blogModel  = new BlogModel();
        $categoryId = $this->request->getGet('category') ? (int) $this->request->getGet('category') : null;

        $blogs = $blogModel->allWithCategory();
        if ($categoryId) {
            $blogs = array_values(array_filter($blogs, static fn ($b) => (int) ($b['category_id'] ?? 0) === $categoryId));
        }
        $categories = $blogModel->categories();

        return $this->render('blogs', 'Editorial Feed', view('pages/blogs', [
            'blogs'       => $blogs,
            'categories'  => $categories,
            'category_id' => $categoryId,
        ]));
    }

    public function blog(string $slug): string
    {
        $blog = (new BlogModel())->findBySlugWithCategory($slug);
        if (! $blog) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return $this->render('blogs', (string) $blog['title'], view('pages/blog_detail', [
            'blog' => $blog,
        ]));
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
        return $this->render('about', 'About Us', view('pages/about'));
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
        $services     = (new ServiceModel())->active(200);
        $tools        = (new ToolModel())->active(200);
        $blogs        = (new BlogModel())->allWithCategory();
        $dynamicPages = db_connect()->table('dynamic_pages')->where('status', 'Published')->get()->getResultArray();

        return $this->render('sitemap', 'Sitemap', view('pages/sitemap', [
            'services'     => $services,
            'tools'        => $tools,
            'blogs'        => $blogs,
            'dynamicPages' => $dynamicPages,
        ]));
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
            $email = $this->request->getPost('email') ?? '';
            if (! empty($email)) {
                $db   = new \Database();
                $conn = $db->getConnection();

                $stmt = $conn->prepare('SELECT id, full_name FROM users WHERE email = ?');
                $stmt->execute([$email]);
                $user = $stmt->fetch(\PDO::FETCH_ASSOC);

                if ($user) {
                    $token   = bin2hex(random_bytes(32));
                    $expires = date('Y-m-d H:i:s', strtotime('+1 hour'));

                    $stmt = $conn->prepare('UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?');
                    if ($stmt->execute([$token, $expires, $user['id']])) {
                        $resetLink = SITE_URL . '/pages/reset_password.php?token=' . $token;
                        $mailer    = \Mailer::getInstance();
                        if ($mailer->sendPasswordReset($email, $resetLink)) {
                            $message = 'A password reset link has been sent to your email.';
                        } else {
                            $error = 'Failed to send email. Please try again later.';
                        }
                    }
                } else {
                    $message = 'If that email exists in our system, a reset link has been sent.';
                }
            } else {
                $error = 'Please enter your email address.';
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

        $stmt = $conn->prepare('SELECT id FROM users WHERE reset_token = ? AND reset_expires > CURRENT_TIMESTAMP');
        $stmt->execute([$token]);
        $user = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (! $user) {
            $error = 'This password reset link is invalid or has expired.';
        }

        if ($this->request->getMethod() === 'POST' && $user) {
            $password         = $this->request->getPost('password') ?? '';
            $confirm_password = $this->request->getPost('confirm_password') ?? '';

            if (! empty($password) && $password === $confirm_password) {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);

                $stmt = $conn->prepare('UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE id = ?');
                if ($stmt->execute([$password_hash, $user['id']])) {
                    $message = "Your password has been successfully reset. <a href='" . site_url('admin/login') . "'>Login here</a>";
                } else {
                    $error = 'Failed to update password. Please try again.';
                }
            } else {
                $error = 'Passwords do not match or are empty.';
            }
        }

        return $this->render('reset_password', 'Reset Password', view('pages/reset_password', [
            'message' => $message,
            'error'   => $error,
            'user'    => $user,
        ]));
    }

    private function render(string $page, string $title, string $content, string $pageCss = '', array $seo = []): string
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