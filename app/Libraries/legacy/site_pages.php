<?php

/**
 * Designed site pages library.
 *
 * The 5 core informational pages (About, Contact, Privacy Policy, Terms &
 * Conditions, Refund Policy) are designed in code. This library stores only
 * their editable text content in the `site_pages` table so the admin can edit
 * text and enable/disable each page without touching HTML or layout.
 */

if (! function_exists('site_pages_pdo')) {
    function site_pages_pdo(): PDO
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

if (! function_exists('site_pages_defaults')) {
    function site_pages_defaults(): array
    {
        return [
            'about' => [
                'title'            => 'About Us',
                'subtitle'         => 'Transforming businesses through innovation and excellence',
                'meta_description' => 'Learn about NUR LAB — our story, mission, vision, and core values. We help businesses grow with web development, digital marketing, and consulting.',
                'meta_keywords'    => 'about nur lab, digital agency, web development, digital marketing, business consulting',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## Who We Are
NUR LAB is a full-service digital agency specializing in web development, digital marketing, and business consulting. Founded with a vision to empower businesses through technology, we have grown into a trusted partner for companies of all sizes.

Our team of experienced professionals combines creativity with technical expertise to deliver solutions that drive real results. We believe in building long-term partnerships with our clients, understanding their unique challenges, and crafting strategies that lead to sustainable growth.

## Our Mission
To empower businesses with innovative technology solutions that drive growth, enhance efficiency, and create lasting value. We strive to be the catalyst for our clients' digital transformation journey.

## Our Vision
To be the world's most trusted technology partner, recognized for delivering exceptional solutions, fostering innovation, and creating positive impact for businesses and communities worldwide.

## Our Core Values
- **Innovation** — We constantly push boundaries and explore new technologies to deliver cutting-edge solutions.
- **Integrity** — We build trust through transparency, honesty, and ethical business practices in all our dealings.
- **Collaboration** — We believe in teamwork and partnership, working closely with clients to achieve shared success.
- **Excellence** — We maintain the highest standards of quality in every project, never settling for mediocrity.
- **Customer Focus** — Our clients' success is our success; we go above and beyond to exceed expectations.
- **Agility** — We adapt quickly to changing needs and market dynamics to deliver timely solutions.
TXT,
            ],
            'contact' => [
                'title'            => 'Contact Us',
                'subtitle'         => "Let's talk about your next project — we usually reply within one business day.",
                'meta_description' => 'Contact NUR LAB for web development, digital marketing, consulting, tools, and SaaS solutions. Email, phone, WhatsApp, and office address.',
                'meta_keywords'    => 'contact nur lab, web development contact, digital agency contact, whatsapp, email',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## How Can We Help?
Whether you need a new website, a digital marketing campaign, a custom tool, or a SaaS solution, our team is ready to help. Reach out through any of the contact channels on this page and tell us a little about your project, timeline, and goals.

## What Happens Next?
1. We review your message and get back to you within one business day.
2. We schedule a short discovery call to understand your requirements.
3. We send you a clear proposal with scope, timeline, and pricing.
4. Once approved, we start working on your project right away.

## Business Hours
- Saturday to Thursday: 10:00 AM – 7:00 PM (GMT+6)
- Friday: Closed
- Email and WhatsApp messages are monitored outside business hours and answered on the next working day.

## Before You Write
- Include a short description of your project or the service you need.
- Share any reference links, brand guidelines, or examples you like.
- Mention your preferred deadline and budget range if you have one.
TXT,
            ],
            'privacy-policy' => [
                'title'            => 'Privacy Policy',
                'subtitle'         => 'How NUR LAB collects, uses, and protects your personal information.',
                'meta_description' => 'Read the NUR LAB Privacy Policy to learn what information we collect, how we use it, and how we protect your data.',
                'meta_keywords'    => 'privacy policy, data protection, nur lab privacy, cookies, personal data',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## Overview
This Privacy Policy explains how NUR LAB ("we", "us", or "our") collects, uses, stores, and protects your information when you visit our website, use our tools and services, or place an order with us. By using our website, you agree to the practices described in this policy.

## Information We Collect
- **Account information** — your name, email address, phone number, and address when you register or update your profile.
- **Order information** — project details, package selection, reference links, and payment status for services you order.
- **Communication data** — messages you send through our contact channels, chat widget, or support requests.
- **Usage data** — pages visited, browser type, device information, and approximate location collected through cookies and analytics.

## How We Use Your Information
- To create and manage your account and provide the services you request.
- To process orders, deliver projects, and send order-related updates.
- To respond to your questions, support requests, and chat messages.
- To improve our website, tools, and customer experience.
- To send service updates or promotional messages where you have opted in.

## Cookies and Analytics
We use cookies and similar technologies to keep you signed in, remember your theme preference, and understand how visitors use our website. You can disable or clear cookies in your browser settings, although some features may stop working properly.

## Data Sharing and Security
We do not sell or rent your personal information. We share data only with trusted service providers who help us operate our website, process payments, deliver email, or host our applications, and only to the extent necessary. We use reasonable technical and organizational measures to protect your data, but no method of transmission over the internet is completely secure.

## Your Rights
You may request access to, correction of, or deletion of your personal information at any time. You can also ask us to stop sending promotional messages. To exercise these rights, contact us using the details below.

## Third-Party Links
Our website may link to third-party websites, tools, or payment providers. We are not responsible for the privacy practices of those third parties, and we encourage you to review their policies.

## Children's Privacy
Our services are not directed to children under 13, and we do not knowingly collect personal information from children.

## Changes to This Policy
We may update this Privacy Policy from time to time. Changes take effect when posted on this page, and the updated date will be shown on the page.

## Contact Us
If you have any questions about this Privacy Policy or how your data is handled, please contact us at admin@nur-lab.com or +8801621520890.
TXT,
            ],
            'terms-conditions' => [
                'title'            => 'Terms & Conditions',
                'subtitle'         => 'The terms and guidelines for using NUR LAB services and this website.',
                'meta_description' => 'Read the NUR LAB Terms & Conditions covering services, orders, payments, intellectual property, revisions, and liability.',
                'meta_keywords'    => 'terms and conditions, service terms, payment terms, nur lab terms',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## Acceptance of Terms
By accessing this website or placing an order with NUR LAB, you agree to be bound by these Terms & Conditions. If you do not agree with any part of these terms, please do not use our website or services.

## Services and Orders
NUR LAB provides web development, digital marketing, business consulting, software tools, and SaaS services. All orders are subject to availability, confirmation, and payment. We reserve the right to refuse or cancel any order if the request is unlawful, incomplete, or cannot be delivered as described.

## Payments and Billing
- All prices are displayed in the currency shown on the service page and may change without prior notice.
- Orders must be paid through the available payment methods before work begins, unless a separate written agreement states otherwise.
- You are responsible for providing accurate billing information and for any taxes applicable in your region.

## Client Responsibilities
- Provide clear project requirements, content, access, and feedback in a timely manner.
- Ensure that any materials you share do not infringe the rights of third parties.
- Review deliverables and respond to approval requests within a reasonable time.

## Intellectual Property
Upon full payment, you receive ownership of the final deliverables created specifically for your project, unless otherwise agreed in writing. NUR LAB retains ownership of its pre-existing tools, frameworks, templates, and internal code. We may showcase completed work in our portfolio unless you request otherwise.

## Revisions and Approvals
Each service includes the number of revisions stated on its service page or proposal. Additional changes beyond the included revisions may require extra fees and time. Work is considered approved once you confirm it or after 7 days without feedback.

## Limitation of Liability
NUR LAB is not liable for indirect, incidental, or consequential damages, including lost profits, lost data, or business interruption. Our total liability for any claim is limited to the amount you paid for the specific service in question.

## Account and Acceptable Use
You are responsible for keeping your account credentials secure. You agree not to misuse our website, attempt unauthorized access, upload malicious code, or use our services for illegal or harmful activities.

## Termination
We may suspend or terminate access to our website or services if these terms are violated. You may stop using our services at any time, subject to any active project agreements.

## Governing Law
These terms are governed by the laws of Bangladesh. Any dispute will be subject to the jurisdiction of the courts of Bangladesh.

## Changes to These Terms
We may update these Terms & Conditions from time to time. Continued use of our website or services after changes are posted means you accept the updated terms.

## Contact Us
For questions about these Terms & Conditions, contact us at admin@nur-lab.com or +8801621520890.
TXT,
            ],
            'refund-policy' => [
                'title'            => 'Refund Policy',
                'subtitle'         => 'Clear and transparent refund rules for every NUR LAB service and product.',
                'meta_description' => 'Read the NUR LAB Refund Policy to understand refund eligibility, non-refundable items, request process, and processing times.',
                'meta_keywords'    => 'refund policy, cancellation policy, money back, nur lab refund',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## Overview
We want every client to feel confident when working with NUR LAB. This Refund Policy explains when you are eligible for a refund, how refund requests are processed, and which situations are not eligible for a refund.

## Eligibility for Refund
- **Before work begins** — if you cancel an order before we have started work, you are eligible for a full refund.
- **After work begins** — if work has started but the first deliverable has not been approved, you may receive a partial refund based on the work completed.
- **Service not delivered** — if we fail to deliver the agreed service and cannot resolve the issue, you may request a full or partial refund.
- **Duplicate or incorrect payment** — accidental duplicate charges or incorrect amounts will be refunded after verification.

## Non-Refundable Items
- Deliverables that have been completed, approved, or accepted by the client.
- Custom work where significant time, design, development, or third-party costs have already been incurred.
- Domain registration, hosting, licenses, plugins, or third-party subscriptions purchased on your behalf.
- Services affected by delays or issues caused by missing client content, access, or feedback.
- Change of mind after the final deliverable has been approved.

## How to Request a Refund
To request a refund, email us at admin@nur-lab.com with your order ID, payment details, and the reason for the request. Our team will review your request and respond within 3 business days. Please do not open a payment dispute or chargeback before contacting us — we will always try to resolve the issue directly.

## Refund Processing Time
Approved refunds are processed to the original payment method within 7–10 business days. The exact time depends on your bank or payment provider. Any payment gateway fees charged at the time of payment may be deducted from the refund amount.

## Cancellations and Chargebacks
You may cancel an order at any time before work begins by contacting us. If a chargeback is filed without contacting us first, we may pause the project and provide evidence of delivered work to the payment provider.

## Exceptions and Discretion
In special circumstances, we may approve a refund outside the standard rules at our sole discretion. Each case is reviewed individually based on the work completed, communication history, and project status.

## Contact Us
If you have any questions about this Refund Policy or need help with a refund request, contact us at admin@nur-lab.com or +8801621520890.
TXT,
            ],
            'faq' => [
                'title'            => 'Frequently Asked Questions',
                'subtitle'         => 'Quick answers about our services, ordering process, payments, and support.',
                'meta_description' => 'Find answers to common questions about NUR LAB services, ordering, payments, revisions, delivery, and support.',
                'meta_keywords'    => 'faq, nur lab faq, service questions, payment questions, support',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## How do I place an order?
Browse our Services page, open the service you need, choose a package, and submit your project details. You will be asked to log in or create an account before confirming the order and completing payment.

## What information should I provide before starting?
Share a clear description of your project, your goals, any reference links or examples you like, your preferred deadline, and the content or access we will need. The more details you provide, the faster we can start.

## How long does a project take?
Delivery time depends on the service and package you choose. Most standard projects are completed within 3 to 14 business days after we receive all required content and confirm the order. The exact timeline is shown on each service page and in your proposal.

## What payment methods do you accept?
We accept online payments through our secure payment gateway, PipraPay. All orders must be paid before work begins unless a separate written agreement states otherwise.

## Do you offer revisions?
Yes. Each service includes the number of revisions stated on its service page or proposal. Additional revisions beyond the included rounds may require extra fees and time.

## Can I add extra features later?
Absolutely. You can request extra features or an additional scope at any time. We will review the request and send you a separate quote or invoice for the additional work.

## How do I get support after delivery?
You can reach us by email, phone, or WhatsApp using the details on our Contact page. Registered users can also manage orders and communicate with our team from the User Panel.

## Do you sign contracts or NDAs?
Yes. For larger projects we provide a written service agreement covering scope, timeline, payment, revisions, and ownership. If you need a Non-Disclosure Agreement, contact us before sharing sensitive information.

## Can I cancel an order?
You can cancel an order before work begins by contacting us. Refunds are handled according to our Refund Policy, which explains eligibility, non-refundable items, and processing times.

## Do you offer custom solutions for large projects?
Yes. If our standard packages do not fit your needs, contact us with your requirements and we will prepare a custom proposal with scope, timeline, and pricing.
TXT,
            ],
            'cookie-policy' => [
                'title'            => 'Cookie Policy',
                'subtitle'         => 'How NUR LAB uses cookies and similar technologies on this website.',
                'meta_description' => 'Learn how NUR LAB uses cookies, what types of cookies we set, and how you can manage your cookie preferences.',
                'meta_keywords'    => 'cookie policy, cookies, tracking, analytics, nur lab cookies',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## What Are Cookies?
Cookies are small text files stored on your device when you visit a website. They help websites remember your preferences, keep you signed in, and understand how visitors use the site.

## How We Use Cookies
NUR LAB uses cookies and similar technologies to provide core website features, remember your theme and language preferences, keep your account session secure, and measure website performance so we can improve your experience.

## Types of Cookies We Use
- **Essential cookies** — required for login sessions, security, and basic website functionality. These cannot be disabled.
- **Preference cookies** — remember settings such as dark or light theme and other display choices.
- **Analytics cookies** — help us understand which pages are visited and how users interact with our tools and services.
- **Marketing cookies** — may be used to measure the effectiveness of our campaigns where permitted by law.

## Third-Party Cookies
Some features on our website rely on trusted third-party services, such as payment processing, analytics, embedded content, or live chat. These providers may set their own cookies, and their use is governed by their respective privacy and cookie policies.

## Managing Cookies
You can control or delete cookies through your browser settings. Most browsers allow you to block cookies or clear existing ones. Please note that disabling essential cookies may prevent some parts of the website, such as logging in or placing an order, from working properly.

## Changes to This Policy
We may update this Cookie Policy from time to time. Changes take effect when posted on this page, and the updated date will be shown on the page.

## Contact Us
If you have questions about this Cookie Policy or how we use cookies, contact us at admin@nur-lab.com or +8801621520890.
TXT,
            ],
            'disclaimer' => [
                'title'            => 'Disclaimer',
                'subtitle'         => 'Important information about the content, tools, and services provided by NUR LAB.',
                'meta_description' => 'Read the NUR LAB Disclaimer regarding website content, tools, external links, and professional advice.',
                'meta_keywords'    => 'disclaimer, website disclaimer, nur lab disclaimer, liability',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## General Information
The information and materials on this website are provided by NUR LAB for general informational purposes only. While we try to keep all content accurate and up to date, we make no warranties of any kind about the completeness, accuracy, reliability, or availability of the information.

## No Professional Advice
Content on this website, including blog posts, tool outputs, guides, and service descriptions, does not constitute legal, financial, medical, or other professional advice. You should consult a qualified professional before making decisions based on the information provided.

## Accuracy of Information
We may update, change, or remove content at any time without prior notice. Prices, packages, features, and availability of services may change. Any reliance you place on the information on this website is strictly at your own risk.

## External Links
This website may contain links to third-party websites, tools, or resources. NUR LAB does not control and is not responsible for the content, privacy practices, or availability of those external sites. Including a link does not imply endorsement.

## Tools and SaaS Products
Our free tools and SaaS products are provided on an "as is" and "as available" basis. We do not guarantee uninterrupted availability or that results generated by our tools will be error-free or suitable for every purpose. Always review outputs before using them in production.

## Limitation of Liability
NUR LAB will not be liable for any loss or damage, including indirect or consequential loss, arising from the use of this website, our tools, or reliance on any information provided. Your use of the website and services is at your own risk.

## Intellectual Property
All content, logos, designs, and materials on this website are the property of NUR LAB unless otherwise stated. You may not copy, reproduce, or redistribute our content without written permission.

## Changes to This Disclaimer
We may update this Disclaimer from time to time. Changes take effect when posted on this page, and the updated date will be shown on the page.

## Contact Us
If you have any questions about this Disclaimer, contact us at admin@nur-lab.com or +8801621520890.
TXT,
            ],
            'acceptable-use-policy' => [
                'title'            => 'Acceptable Use Policy',
                'subtitle'         => 'Rules for using NUR LAB websites, tools, SaaS products, and services responsibly.',
                'meta_description' => 'Read the NUR LAB Acceptable Use Policy covering prohibited activities, account security, content rules, and enforcement.',
                'meta_keywords'    => 'acceptable use policy, terms of use, account rules, nur lab policy',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## Overview
This Acceptable Use Policy explains what you may and may not do when using NUR LAB websites, tools, SaaS products, and services. By using our platform, you agree to follow these rules along with our Terms & Conditions.

## Prohibited Activities
- Using our website or services for any illegal, fraudulent, or harmful purpose.
- Attempting to gain unauthorized access to accounts, servers, databases, or other users' data.
- Uploading or distributing viruses, malware, spyware, or any malicious code.
- Sending spam, phishing messages, or unsolicited bulk communications through our tools.
- Scraping, copying, or reselling our content, tools, or services without permission.
- Interfering with the normal operation, security, or performance of our website.
- Harassing, threatening, or infringing the rights of other users or third parties.

## Account Security
You are responsible for maintaining the confidentiality of your login credentials and for all activity that occurs under your account. Use a strong password, do not share your account, and notify us immediately if you suspect unauthorized access.

## User Content
You retain ownership of the content you upload or submit. By submitting content, you confirm that you have the right to use it and that it does not violate any law or third-party rights. We may remove content that is unlawful, abusive, or otherwise violates this policy.

## Tools and SaaS Usage
Our tools and SaaS products are intended for normal business and personal use. You may not use automated scripts to overload our systems, bypass usage limits, reverse engineer our software, or resell access without a written agreement.

## Enforcement
We may investigate suspected violations and take appropriate action, including warning the user, suspending or terminating accounts, removing content, or reporting illegal activity to the relevant authorities. We may also restrict access to our services without prior notice when necessary to protect our platform and users.

## Reporting Violations
If you become aware of any misuse of our website or services, please report it to us at admin@nur-lab.com with enough detail for us to investigate.

## Changes to This Policy
We may update this Acceptable Use Policy from time to time. Changes take effect when posted on this page, and continued use of our services means you accept the updated policy.

## Contact Us
If you have questions about this Acceptable Use Policy, contact us at admin@nur-lab.com or +8801621520890.
TXT,
            ],
            'careers' => [
                'title'            => 'Careers',
                'subtitle'         => 'Join our team and help businesses grow with technology, design, and innovation.',
                'meta_description' => 'Explore career opportunities at NUR LAB. See what we look for, how to apply, and grow your career with our team.',
                'meta_keywords'    => 'careers, jobs at nur lab, web developer jobs, digital marketing careers, apply',
                'status'           => 'enabled',
                'content'          => <<<'TXT'
## Why Work With NUR LAB?
At NUR LAB we work on real products and client projects across web development, digital marketing, design, and SaaS. You will collaborate with a supportive team, learn new technologies, and see your work make a visible impact for businesses.

## Who We Are Looking For
- People who take ownership of their work and care about quality.
- Curious learners who enjoy solving problems and trying new tools.
- Team players who communicate clearly with clients and colleagues.
- Professionals who can manage deadlines and deliver reliable results.

## Current Opportunities
- **Web Developer** — PHP, CodeIgniter, JavaScript, MySQL, and modern frontend frameworks.
- **UI/UX Designer** — Figma, design systems, responsive layouts, and user-centered thinking.
- **Digital Marketing Specialist** — SEO, social media, content marketing, and paid campaigns.
- **Content Writer** — Clear, engaging English and Bengali content for blogs and service pages.
- **Project Manager** — Client communication, planning, task tracking, and on-time delivery.

## How to Apply
Send your CV, portfolio, or work samples to admin@nur-lab.com with the position title in the subject line. Shortlisted candidates will be invited for an interview. We review every application carefully and usually respond within 5 business days.

## Equal Opportunity
NUR LAB is an equal opportunity workplace. We welcome applicants regardless of gender, age, religion, background, or disability, and we evaluate every candidate based on skills, attitude, and potential.
TXT,
            ],
        ];
    }
}

if (! function_exists('site_pages_ensure_table')) {
    function site_pages_ensure_table(?PDO $conn = null): void
    {
        static $ensured = [];

        $conn = $conn ?: site_pages_pdo();
        $key  = spl_object_id($conn);
        if (! empty($ensured[$key])) {
            return;
        }

        if (function_exists('site_schema_checked') && site_schema_checked('site_pages_v1')) {
            $ensured[$key] = true;

            return;
        }

        $conn->exec("CREATE TABLE IF NOT EXISTS site_pages (
            id INT NOT NULL AUTO_INCREMENT,
            slug VARCHAR(100) NOT NULL,
            title VARCHAR(255) NOT NULL,
            subtitle VARCHAR(500) NULL,
            content MEDIUMTEXT NULL,
            meta_description TEXT NULL,
            meta_keywords TEXT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'enabled',
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $existing = [];
        try {
            $existing = $conn->query('SELECT slug FROM site_pages')->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            $existing = [];
        }
        $existingMap = [];
        foreach ($existing as $slug) {
            $existingMap[(string) $slug] = true;
        }

        $insert = $conn->prepare('INSERT IGNORE INTO site_pages (slug, title, subtitle, content, meta_description, meta_keywords, status, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())');
        $order  = 0;
        foreach (site_pages_defaults() as $slug => $default) {
            $order++;
            if (isset($existingMap[$slug])) {
                continue;
            }
            $insert->execute([
                $slug,
                $default['title'],
                $default['subtitle'],
                $default['content'],
                $default['meta_description'],
                $default['meta_keywords'],
                $default['status'],
                $order,
            ]);
        }

        $ensured[$key] = true;

        if (function_exists('site_schema_mark_checked')) {
            site_schema_mark_checked('site_pages_v1');
        }
    }
}

if (! function_exists('site_pages_all')) {
    function site_pages_all(?PDO $conn = null, bool $refresh = false): array
    {
        static $cache = null;

        if ($cache !== null && ! $refresh) {
            return $cache;
        }

        try {
            $conn = $conn ?: site_pages_pdo();
            site_pages_ensure_table($conn);
            $cache = $conn->query('SELECT * FROM site_pages ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $cache = [];
        }

        return $cache;
    }
}

if (! function_exists('site_pages_get')) {
    function site_pages_get(string $slug, ?PDO $conn = null, bool $refresh = false): ?array
    {
        $slug = trim($slug);
        if ($slug === '') {
            return null;
        }

        foreach (site_pages_all($conn, $refresh) as $page) {
            if ((string) ($page['slug'] ?? '') === $slug) {
                return $page;
            }
        }

        return null;
    }
}

if (! function_exists('site_pages_enabled')) {
    function site_pages_enabled(string $slug, ?PDO $conn = null): bool
    {
        $page = site_pages_get($slug, $conn);

        return $page !== null && (string) ($page['status'] ?? '') === 'enabled';
    }
}

if (! function_exists('site_pages_path')) {
    function site_pages_path(string $slug): string
    {
        return '/pages/' . ltrim($slug, '/');
    }
}

if (! function_exists('site_pages_url')) {
    function site_pages_url(string $slug): string
    {
        $path = site_pages_path($slug);

        if (function_exists('site_url')) {
            try {
                return site_url(ltrim($path, '/'));
            } catch (Throwable $e) {
                // fall through
            }
        }
        if (defined('SITE_URL') && trim((string) SITE_URL) !== '') {
            return rtrim((string) SITE_URL, '/') . $path;
        }

        $scheme = (! empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
        $host   = trim((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));

        return $scheme . '://' . ($host !== '' ? $host : 'localhost') . $path;
    }
}

if (! function_exists('site_pages_slugify')) {
    function site_pages_slugify(string $text): string
    {
        $slug = strtolower(trim($text));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim((string) $slug, '-');

        return $slug !== '' ? $slug : 'section';
    }
}

if (! function_exists('site_pages_inline')) {
    function site_pages_inline(string $text): string
    {
        $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');

        // Bold: **text**
        $escaped = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $escaped);

        return (string) $escaped;
    }
}

if (! function_exists('site_pages_parse_blocks')) {
    function site_pages_parse_blocks(string $content): array
    {
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $lines   = explode("\n", $content);

        $blocks    = [];
        $paragraph = [];
        $listType  = null;
        $listItems = [];
        $usedIds   = [];

        $flushParagraph = static function () use (&$paragraph, &$blocks): void {
            if ($paragraph !== []) {
                $blocks[]  = ['type' => 'p', 'text' => implode(' ', $paragraph)];
                $paragraph = [];
            }
        };

        $flushList = static function () use (&$listType, &$listItems, &$blocks): void {
            if ($listType !== null && $listItems !== []) {
                $blocks[]  = ['type' => $listType, 'items' => $listItems];
                $listType  = null;
                $listItems = [];
            }
        };

        foreach ($lines as $rawLine) {
            $trim = trim($rawLine);

            if ($trim === '') {
                $flushParagraph();
                $flushList();
                continue;
            }

            if (preg_match('/^(#{2,3})\s+(.+)$/', $trim, $m)) {
                $flushParagraph();
                $flushList();
                $level = strlen($m[1]);
                $text  = trim($m[2]);
                $id    = site_pages_slugify($text);
                $base  = $id;
                $n     = 2;
                while (isset($usedIds[$id])) {
                    $id = $base . '-' . $n++;
                }
                $usedIds[$id] = true;
                $blocks[]     = ['type' => $level === 2 ? 'h2' : 'h3', 'text' => $text, 'id' => $id];
                continue;
            }

            if (preg_match('/^[-*]\s+(.+)$/', $trim, $m)) {
                $flushParagraph();
                if ($listType !== 'ul') {
                    $flushList();
                    $listType = 'ul';
                }
                $listItems[] = trim($m[1]);
                continue;
            }

            if (preg_match('/^\d+[.)]\s+(.+)$/', $trim, $m)) {
                $flushParagraph();
                if ($listType !== 'ol') {
                    $flushList();
                    $listType = 'ol';
                }
                $listItems[] = trim($m[1]);
                continue;
            }

            $flushList();
            $paragraph[] = $trim;
        }

        $flushParagraph();
        $flushList();

        return $blocks;
    }
}

if (! function_exists('site_pages_render_blocks')) {
    function site_pages_render_blocks(array $blocks): string
    {
        $html = '';

        foreach ($blocks as $block) {
            $type = $block['type'];

            if ($type === 'h2' || $type === 'h3') {
                $id    = htmlspecialchars((string) $block['id'], ENT_QUOTES, 'UTF-8');
                $text  = site_pages_inline((string) $block['text']);
                $html .= '<' . $type . ' id="' . $id . '">' . $text . '</' . $type . '>';
                continue;
            }

            if ($type === 'p') {
                $html .= '<p>' . site_pages_inline((string) $block['text']) . '</p>';
                continue;
            }

            if ($type === 'ul' || $type === 'ol') {
                $html .= '<' . $type . '>';
                foreach ($block['items'] as $item) {
                    $html .= '<li>' . site_pages_inline((string) $item) . '</li>';
                }
                $html .= '</' . $type . '>';
            }
        }

        return $html;
    }
}

if (! function_exists('site_pages_render_content')) {
    function site_pages_render_content(string $content): string
    {
        return site_pages_render_blocks(site_pages_parse_blocks($content));
    }
}

if (! function_exists('site_pages_sections')) {
    function site_pages_sections(string $content): array
    {
        $blocks     = site_pages_parse_blocks($content);
        $intro      = [];
        $sections   = [];
        $current    = null;

        foreach ($blocks as $block) {
            if ($block['type'] === 'h2') {
                if ($current !== null) {
                    $sections[] = $current;
                }
                $current = [
                    'id'     => (string) $block['id'],
                    'title'  => (string) $block['text'],
                    'blocks' => [],
                ];
                continue;
            }

            if ($current === null) {
                $intro[] = $block;
            } else {
                $current['blocks'][] = $block;
            }
        }

        if ($current !== null) {
            $sections[] = $current;
        }

        foreach ($sections as &$section) {
            $section['html'] = site_pages_render_blocks($section['blocks']);
            unset($section['blocks']);
        }
        unset($section);

        return [
            'introHtml' => site_pages_render_blocks($intro),
            'sections'  => $sections,
        ];
    }
}

if (! function_exists('site_pages_toc')) {
    function site_pages_toc(string $content): array
    {
        $toc = [];

        foreach (site_pages_parse_blocks($content) as $block) {
            if ($block['type'] === 'h2' || $block['type'] === 'h3') {
                $toc[] = [
                    'id'    => (string) $block['id'],
                    'text'  => (string) $block['text'],
                    'level' => $block['type'] === 'h2' ? 2 : 3,
                ];
            }
        }

        return $toc;
    }
}
