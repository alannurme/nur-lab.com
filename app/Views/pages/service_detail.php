<?php
/**
 * Service detail & order page (Fiverr-style gig layout).
 *
 * @var array $service
 * @var array $packages
 * @var bool $order_success
 * @var string $error_msg
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');

$packages      = $packages ?? (! empty($service['packages']) ? json_decode((string) $service['packages'], true) : []);
$order_success = $order_success ?? false;
$error_msg     = $error_msg ?? '';
$ppEnabled     = \App\Libraries\PipraPay::isEnabled();

$profile         = $profile ?? ['complete' => false, 'name' => '', 'email' => '', 'phone' => '', 'address' => ''];
$profileComplete = ! empty($profile['complete']);
$isLoggedIn      = ! empty($is_logged_in);
$loginUrl        = site_url('user/login') . '?redirect=' . rawurlencode('service/' . ($service['slug'] ?: $service['id'])) . '&login_required=1';

$sessionName    = trim((string) ($profile['name'] ?? '')) ?: trim((string) (session('full_name') ?? session('username') ?? ''));
$sessionEmail   = trim((string) ($profile['email'] ?? '')) ?: trim((string) (session('email') ?? ''));
$sessionPhone   = trim((string) ($profile['phone'] ?? ''));
$sessionAddress = trim((string) ($profile['address'] ?? ''));

$serviceTags = [];
if (! empty($service['tags'])) {
    $decodedTags = json_decode((string) $service['tags'], true);
    if (is_array($decodedTags)) {
        $serviceTags = array_values(array_filter(array_map('strval', $decodedTags)));
    }
}

$serviceFaqs = [];
if (! empty($service['faqs'])) {
    $decodedFaqs = json_decode((string) $service['faqs'], true);
    if (is_array($decodedFaqs)) {
        foreach ($decodedFaqs as $faq) {
            if (! empty($faq['q']) && ! empty($faq['a'])) {
                $serviceFaqs[] = ['q' => (string) $faq['q'], 'a' => (string) $faq['a']];
            }
        }
    }
}

$galleryImages = [];
if (! empty($service['featured_image'])) {
    $decodedGallery = json_decode((string) $service['featured_image'], true);
    if (is_array($decodedGallery)) {
        $galleryImages = array_values(array_filter(array_map('strval', $decodedGallery)));
    }
}
if (! empty($service['image'])) {
    array_unshift($galleryImages, (string) $service['image']);
}
$galleryImages = array_values(array_unique($galleryImages));

$serviceSubcategory = trim((string) ($service['subcategory'] ?? ''));
$serviceVideo       = trim((string) ($service['video_url'] ?? ''));
$videoEmbed         = '';
$videoIsDirect      = false;
if ($serviceVideo !== '') {
    if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $serviceVideo, $vm)) {
        $videoEmbed = 'https://www.youtube.com/embed/' . $vm[1];
    } elseif (preg_match('~vimeo\.com/(?:video/)?(\d+)~', $serviceVideo, $vm)) {
        $videoEmbed = 'https://player.vimeo.com/video/' . $vm[1];
    } elseif (preg_match('~\.(mp4|webm|ogg)(\?.*)?$~i', $serviceVideo)) {
        $videoIsDirect = true;
    }
}

$serviceDocuments = [];
if (! empty($service['documents'])) {
    $decodedDocs = json_decode((string) $service['documents'], true);
    if (is_array($decodedDocs)) {
        foreach ($decodedDocs as $doc) {
            if (! empty($doc['url'])) {
                $serviceDocuments[] = [
                    'title' => ! empty($doc['title']) ? (string) $doc['title'] : 'Document',
                    'url'   => (string) $doc['url'],
                ];
            }
        }
    }
}

$serviceExtras = [];
if (! empty($service['extras'])) {
    $decodedExtras = json_decode((string) $service['extras'], true);
    if (is_array($decodedExtras)) {
        foreach ($decodedExtras as $extra) {
            if (! empty($extra['name'])) {
                $serviceExtras[] = [
                    'name'        => (string) $extra['name'],
                    'price'       => isset($extra['price']) ? (float) $extra['price'] : 0.0,
                    'delivery'    => isset($extra['delivery']) ? (int) $extra['delivery'] : 0,
                    'description' => isset($extra['description']) ? (string) $extra['description'] : '',
                ];
            }
        }
    }
}

$serviceRequirements = [];
if (! empty($service['requirements'])) {
    $decodedReqs = json_decode((string) $service['requirements'], true);
    if (is_array($decodedReqs)) {
        foreach ($decodedReqs as $req) {
            if (empty($req['question'])) {
                continue;
            }
            $reqType = in_array(($req['type'] ?? ''), ['text', 'choice', 'file'], true) ? (string) $req['type'] : 'text';
            $reqOptions = [];
            if ($reqType === 'choice' && ! empty($req['options'])) {
                if (is_array($req['options'])) {
                    $reqOptions = array_values(array_filter(array_map('strval', $req['options'])));
                } else {
                    $reqOptions = array_values(array_filter(array_map('trim', explode(',', (string) $req['options']))));
                }
            }
            $serviceRequirements[] = [
                'question' => (string) $req['question'],
                'type'     => $reqType,
                'options'  => $reqOptions,
                'required' => ! empty($req['required']),
            ];
        }
    }
}

$serviceAttributes = [];
if (! empty($service['attributes'])) {
    $decodedAttrs = json_decode((string) $service['attributes'], true);
    if (is_array($decodedAttrs)) {
        foreach ($decodedAttrs as $attr) {
            if (! empty($attr['name']) && isset($attr['value']) && trim((string) $attr['value']) !== '') {
                $serviceAttributes[] = ['name' => (string) $attr['name'], 'value' => (string) $attr['value']];
            }
        }
    }
}

$serviceFeatures = ! empty($service['features']) ? json_decode((string) $service['features'], true) : [];
if (! is_array($serviceFeatures)) {
    $serviceFeatures = [];
}

$postedPkgName  = ($error_msg !== '' && isset($_POST['package_name'])) ? (string) $_POST['package_name'] : '';
$postedPkgPrice = ($error_msg !== '' && isset($_POST['package_price'])) ? (string) $_POST['package_price'] : '';
$postedProjectTitle    = ($error_msg !== '' && isset($_POST['project_title'])) ? (string) $_POST['project_title'] : '';
$postedProjectDeadline = ($error_msg !== '' && isset($_POST['project_deadline'])) ? (string) $_POST['project_deadline'] : '';
$postedReferenceLinks  = ($error_msg !== '' && isset($_POST['reference_links'])) ? (string) $_POST['reference_links'] : '';
$postedOrderDetails    = ($error_msg !== '' && isset($_POST['order_details'])) ? (string) $_POST['order_details'] : '';
?>
<div class="service-detail-page">
    <div class="aurora-bg">
        <div class="aurora-blob blob-1"></div>
        <div class="aurora-blob blob-2"></div>
    </div>

    <div class="container svc-detail-shell">
        <div class="svc-gig-breadcrumb">
            <a href="<?= site_url('/') ?>">Home</a>
            <i class="fas fa-chevron-right"></i>
            <a href="<?= site_url('services') ?>">Services</a>
            <i class="fas fa-chevron-right"></i>
            <a href="<?= site_url('services') ?>"><?= $h($service['category'] ?: 'Solutions') ?></a>
            <i class="fas fa-chevron-right"></i>
            <span><?= $h($service['title']) ?></span>
        </div>

        <?php if (! empty($service['external_url'])): ?>
            <div class="svc-ext-card">
                <div class="svc-ext-content">
                    <span class="svc-gig-cat-badge svc-badge-static"><?= $h($service['category'] ?: 'Solutions') ?></span>
                    <h1 class="svc-gig-detail-title"><?= $h($service['title']) ?></h1>
                    <div class="svc-gig-text"><?= nl2br($h($service['description'] ?? '')) ?></div>
                    <a href="<?= $h($service['external_url']) ?>" target="_blank" rel="noopener" class="svc-btn-primary">
                        Access Full Resource <i class="fas fa-external-link-alt"></i>
                    </a>
                </div>
                <?php if (! empty($service['image'])): ?>
                    <div class="svc-gig-detail-image" style="margin-bottom: 0;">
                        <img src="<?= $h(media_url($service['image'])) ?>" alt="<?= $h($service['title']) ?>">
                    </div>
                <?php endif ?>
            </div>
        <?php else: ?>
            <div class="svc-gig-detail">
                <div class="svc-gig-main">
                    <h1 class="svc-gig-detail-title"><?= $h($service['title']) ?></h1>

                    <div class="svc-gig-detail-seller">
                        <span class="svc-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
                        <span class="svc-gig-seller-name"><?= $h($siteName) ?></span>
                        <span class="svc-gig-level">Pro</span>
                        <?php if ($serviceSubcategory !== ''): ?>
                            <span class="svc-gig-detail-subcat">&bull; <?= $h($serviceSubcategory) ?></span>
                        <?php endif ?>
                    </div>

                    <?php if (! empty($service['image'])): ?>
                        <div class="svc-gig-detail-image">
                            <img src="<?= $h(media_url($service['image'])) ?>" alt="<?= $h($service['title']) ?>">
                        </div>
                    <?php endif ?>

                    <?php if (! empty($serviceTags)): ?>
                        <div class="svc-detail-tags">
                            <?php foreach ($serviceTags as $tag): ?>
                                <span class="svc-detail-tag">#<?= $h($tag) ?></span>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>

                    <div class="svc-gig-section">
                        <h2>About This Gig</h2>
                        <div class="svc-gig-text"><?= nl2br($h($service['description'] ?? '')) ?></div>
                    </div>

                    <?php if (! empty($serviceFeatures)): ?>
                        <div class="svc-gig-section">
                            <h2>What's Included</h2>
                            <ul class="svc-detail-features">
                                <?php foreach ($serviceFeatures as $feat): ?>
                                    <li><i class="fas fa-circle-check"></i> <?= $h($feat) ?></li>
                                <?php endforeach ?>
                            </ul>
                        </div>
                    <?php endif ?>

                    <?php if (count($galleryImages) > 1 || $serviceVideo !== '' || ! empty($serviceDocuments)): ?>
                        <div class="svc-gig-section">
                            <h2>Project Gallery</h2>

                            <?php if ($serviceVideo !== ''): ?>
                                <div class="svc-video-wrap">
                                    <?php if ($videoEmbed !== ''): ?>
                                        <iframe src="<?= $h($videoEmbed) ?>" title="<?= $h($service['title']) ?> video" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                                    <?php elseif ($videoIsDirect): ?>
                                        <video controls preload="metadata" src="<?= $h($serviceVideo) ?>"></video>
                                    <?php else: ?>
                                        <a href="<?= $h($serviceVideo) ?>" target="_blank" rel="noopener" class="svc-doc-link"><i class="fas fa-play"></i> Watch Gig Video</a>
                                    <?php endif ?>
                                </div>
                            <?php endif ?>

                            <?php if (count($galleryImages) > 1): ?>
                                <div class="svc-gallery-grid">
                                    <?php foreach ($galleryImages as $gimg): ?>
                                        <a href="<?= $h(media_url($gimg)) ?>" target="_blank" rel="noopener">
                                            <img src="<?= $h(media_url($gimg)) ?>" alt="<?= $h($service['title']) ?>">
                                        </a>
                                    <?php endforeach ?>
                                </div>
                            <?php endif ?>

                            <?php if (! empty($serviceDocuments)): ?>
                                <div class="svc-docs-list">
                                    <?php foreach ($serviceDocuments as $doc): ?>
                                        <a href="<?= $h($doc['url']) ?>" target="_blank" rel="noopener" class="svc-doc-link">
                                            <i class="fas fa-file-pdf"></i> <?= $h($doc['title']) ?>
                                        </a>
                                    <?php endforeach ?>
                                </div>
                            <?php endif ?>
                        </div>
                    <?php endif ?>

                    <?php if (! empty($serviceAttributes)): ?>
                        <div class="svc-gig-section">
                            <h2>Gig Specifications</h2>
                            <div class="svc-spec-grid">
                                <?php foreach ($serviceAttributes as $attr): ?>
                                    <div class="svc-spec-item">
                                        <span class="svc-spec-label"><?= $h($attr['name']) ?></span>
                                        <span class="svc-spec-value"><?= nl2br($h($attr['value'])) ?></span>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php endif ?>

                    <?php if (! empty($serviceRequirements)): ?>
                        <div class="svc-gig-section">
                            <h2>What I Need From You</h2>
                            <div class="svc-req-list">
                                <?php foreach ($serviceRequirements as $req): ?>
                                    <div class="svc-req-item">
                                        <div class="svc-req-head">
                                            <span class="svc-req-question"><?= $h($req['question']) ?></span>
                                            <span class="svc-req-badge <?= $req['required'] ? 'is-required' : '' ?>"><?= $req['required'] ? 'Required' : 'Optional' ?></span>
                                        </div>
                                        <div class="svc-req-meta">
                                            <?= $req['type'] === 'choice' ? 'Multiple Choice' : ($req['type'] === 'file' ? 'File Attachment' : 'Free Text') ?>
                                        </div>
                                        <?php if ($req['type'] === 'choice' && ! empty($req['options'])): ?>
                                            <ul class="svc-req-options">
                                                <?php foreach ($req['options'] as $opt): ?>
                                                    <li><?= $h($opt) ?></li>
                                                <?php endforeach ?>
                                            </ul>
                                        <?php endif ?>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php endif ?>

                    <?php if (! empty($serviceFaqs)): ?>
                        <div class="svc-gig-section">
                            <h2>Frequently Asked Questions</h2>
                            <div class="svc-faq-list">
                                <?php foreach ($serviceFaqs as $faq): ?>
                                    <details class="svc-faq-item">
                                        <summary><?= $h($faq['q']) ?></summary>
                                        <p><?= nl2br($h($faq['a'])) ?></p>
                                    </details>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php endif ?>
                </div>

                <aside class="svc-gig-sidebar">
                    <div class="svc-pkg-box">
                        <?php if (empty($packages)): ?>
                            <div class="svc-empty-card" style="border: 0; background: transparent; margin: 0; padding: 28px 16px;">
                                <i class="fas fa-tags"></i>
                                <p>No packages have been configured for this service yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="svc-pkg-tabs" role="tablist">
                                <?php foreach ($packages as $idx => $package): ?>
                                    <button type="button" class="svc-pkg-tab<?= $idx === 0 ? ' active' : '' ?>" data-pkg-tab="<?= (int) $idx ?>" role="tab">
                                        <?= $h($package['name'] ?? 'Package') ?>
                                    </button>
                                <?php endforeach ?>
                            </div>

                            <?php foreach ($packages as $idx => $package): ?>
                                <div class="svc-pkg-panel<?= $idx === 0 ? ' active' : '' ?>" data-pkg-panel="<?= (int) $idx ?>">
                                    <div class="svc-pkg-panel-head">
                                        <strong><?= $h($package['name'] ?? 'Package') ?></strong>
                                        <span class="svc-pkg-panel-price">৳<?= number_format((float) ($package['price'] ?? 0)) ?></span>
                                    </div>

                                    <?php if (! empty($package['description'])): ?>
                                        <p class="svc-pkg-desc"><?= $h($package['description']) ?></p>
                                    <?php endif ?>

                                    <?php if (! empty($package['delivery']) || (isset($package['revisions']) && $package['revisions'] !== '')): ?>
                                        <div class="svc-pkg-meta">
                                            <?php if (! empty($package['delivery'])): ?>
                                                <span><i class="fas fa-clock"></i> <?= (int) $package['delivery'] ?> Days Delivery</span>
                                            <?php endif ?>
                                            <?php if (isset($package['revisions']) && $package['revisions'] !== ''): ?>
                                                <span><i class="fas fa-rotate"></i> <?= strtolower((string) $package['revisions']) === 'unlimited' ? 'Unlimited' : (int) $package['revisions'] ?> Revisions</span>
                                            <?php endif ?>
                                        </div>
                                    <?php endif ?>

                                    <ul class="svc-pkg-features">
                                        <?php if (! empty($package['features']) && is_array($package['features'])): ?>
                                            <?php foreach ($package['features'] as $feature): ?>
                                                <li><i class="fas fa-check"></i> <?= $h($feature) ?></li>
                                            <?php endforeach ?>
                                        <?php endif ?>
                                    </ul>

                                    <button type="button" class="svc-btn-primary svc-order-btn" style="width: 100%;"
                                        data-pkg-name="<?= $h($package['name'] ?? 'Package') ?>"
                                        data-pkg-price="<?= $h($package['price'] ?? 0) ?>">
                                        Continue <i class="fas fa-arrow-right"></i>
                                    </button>
                                </div>
                            <?php endforeach ?>
                        <?php endif ?>
                    </div>

                    <?php if (! empty($serviceExtras)): ?>
                        <div class="svc-pkg-box">
                            <div class="svc-box-head">
                                <strong>Gig Extras</strong>
                            </div>
                            <div class="svc-extras-body">
                                <?php foreach ($serviceExtras as $extra): ?>
                                    <div class="svc-extra-card">
                                        <div class="svc-extra-head">
                                            <strong><?= $h($extra['name']) ?></strong>
                                            <span>+৳<?= number_format($extra['price']) ?></span>
                                        </div>
                                        <?php if ($extra['description'] !== ''): ?>
                                            <p><?= nl2br($h($extra['description'])) ?></p>
                                        <?php endif ?>
                                        <?php if ($extra['delivery'] > 0): ?>
                                            <span class="svc-extra-meta"><i class="fas fa-clock"></i> +<?= (int) $extra['delivery'] ?> Days Extra Delivery</span>
                                        <?php endif ?>
                                    </div>
                                <?php endforeach ?>
                            </div>
                        </div>
                    <?php endif ?>

                    <div class="svc-gig-trust">
                        <i class="fas fa-shield-halved"></i>
                        <div>
                            <strong>Secure Payment</strong>
                            <span>Pay with bKash, Nagad, Rocket or Card via PipraPay</span>
                        </div>
                    </div>
                </aside>
            </div>
        <?php endif ?>
    </div>
</div>

<!-- Order Modal -->
<div id="checkoutModal" class="svc-order-modal">
    <div class="svc-modal-card" role="dialog" aria-modal="true" aria-labelledby="svcModalTitle">
        <button class="svc-modal-close" onclick="closeModal()" aria-label="Close"><i class="fas fa-times"></i></button>

        <div class="svc-modal-info">
            <div style="margin-bottom: 2.5rem;">
                <h3 id="svcModalTitle" class="svc-modal-title">
                    <?= $order_success ? 'Success!' : 'Complete Order' ?>
                </h3>
                <p class="svc-modal-subtitle">
                    <?= $order_success ? 'Your order has been placed successfully.' : "You're just one step away from launching your project." ?>
                </p>
            </div>

            <?php if (! $order_success): ?>
                <div class="svc-modal-summary">
                    <span>Selected Package</span>
                    <h4 id="modal_pkg_name"><?= $h($postedPkgName !== '' ? $postedPkgName : '-') ?></h4>
                    <div id="modal_pkg_price">৳<?= ($postedPkgPrice !== '' && is_numeric($postedPkgPrice)) ? number_format((float) $postedPkgPrice) : '0' ?></div>
                </div>
            <?php else: ?>
                <div class="svc-modal-success">
                    <i class="fas fa-check"></i>
                    <h4>Thank You!</h4>
                    <p>Our team will review your requirements and reach out within 24 hours.</p>
                </div>
            <?php endif ?>

            <div class="svc-modal-trust">
                <i class="fas fa-lock"></i>
                <span>Encrypted Checkout</span>
            </div>
        </div>

        <div class="svc-modal-form">
            <?php if ($order_success): ?>
                <div style="text-align: center; padding: 2rem;">
                    <i class="fas fa-check-circle" style="font-size: 4rem; color: #10b981; margin-bottom: 1.5rem;"></i>
                    <h2>Order Confirmed!</h2>
                    <p style="color: rgba(255,255,255,0.5); margin-bottom: 2rem;">We've received your request and will contact you shortly.</p>
                    <button onclick="closeModal()" class="svc-btn-primary">Close</button>
                </div>
            <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="place_order" value="1">
                    <input type="hidden" name="package_name" id="hidden_pkg_name" value="<?= $h($postedPkgName) ?>">
                    <input type="hidden" name="package_price" id="hidden_pkg_price" value="<?= $h($postedPkgPrice) ?>">

                    <?php if ($error_msg !== ''): ?>
                        <div class="svc-order-error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error_msg) ?></span></div>
                    <?php endif ?>

                    <?php if ($isLoggedIn && ! $profileComplete): ?>
                        <div class="svc-order-error is-info"><i class="fas fa-circle-info"></i><span>Some details are missing from your profile. Please complete them below to continue.</span></div>
                    <?php endif ?>

                    <div class="svc-field">
                        <label for="svcCustomerName">Full Name</label>
                        <input type="text" id="svcCustomerName" name="customer_name" class="svc-input" placeholder="John Doe" value="<?= $h($sessionName) ?>" required>
                    </div>

                    <div class="svc-field-row">
                        <div class="svc-field">
                            <label for="svcCustomerEmail">Email Address</label>
                            <input type="email" id="svcCustomerEmail" name="customer_email" class="svc-input" placeholder="john@example.com" value="<?= $h($sessionEmail) ?>" required>
                        </div>
                        <div class="svc-field">
                            <label for="svcCustomerPhone">Phone Number</label>
                            <input type="tel" id="svcCustomerPhone" name="customer_phone" class="svc-input" placeholder="+880" value="<?= $h($sessionPhone) ?>" required>
                        </div>
                    </div>

                    <div class="svc-field">
                        <label for="svcCustomerAddress">Shipping / Billing Address</label>
                        <textarea id="svcCustomerAddress" name="customer_address" class="svc-input" rows="2" placeholder="Full address details..." <?= $isLoggedIn ? 'required' : '' ?>><?= $h($sessionAddress) ?></textarea>
                    </div>

                    <div class="svc-field-row">
                        <div class="svc-field">
                            <label for="svcProjectTitle">Project Title</label>
                            <input type="text" id="svcProjectTitle" name="project_title" class="svc-input" placeholder="e.g. Company Website Redesign" value="<?= $h($postedProjectTitle) ?>">
                        </div>
                        <div class="svc-field">
                            <label for="svcProjectDeadline">Expected Deadline</label>
                            <input type="date" id="svcProjectDeadline" name="project_deadline" class="svc-input" value="<?= $h($postedProjectDeadline) ?>">
                        </div>
                    </div>

                    <div class="svc-field">
                        <label for="svcOrderDetails">Project Requirements / Brief <span style="color:#f87171;">*</span></label>
                        <textarea id="svcOrderDetails" name="order_details" class="svc-input" rows="4" placeholder="Describe your project goals, features, pages, branding, content and anything else our team needs to know..." required><?= $h($postedOrderDetails) ?></textarea>
                    </div>

                    <div class="svc-field">
                        <label for="svcReferenceLinks">Reference Links</label>
                        <textarea id="svcReferenceLinks" name="reference_links" class="svc-input" rows="2" placeholder="Paste reference URLs, competitor sites or design inspiration (one per line)..."><?= $h($postedReferenceLinks) ?></textarea>
                    </div>

                    <?php if ($ppEnabled): ?>
                        <input type="hidden" name="payment_method" value="PipraPay">
                        <div class="svc-payment-box">
                            <i class="fas fa-lock"></i>
                            <div>
                                <strong>Secure Online Payment (PipraPay)</strong>
                                <span>Payment is required to confirm your order. Pay securely with bKash, Nagad, Rocket or Card — you will be redirected to the payment gateway after submitting.</span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="svc-payment-box is-unavailable">
                            <i class="fas fa-triangle-exclamation"></i>
                            <div>
                                <strong>Online Payment Unavailable</strong>
                                <span>The payment gateway is temporarily unavailable. Orders cannot be placed right now. Please try again later.</span>
                            </div>
                        </div>
                    <?php endif ?>

                    <button type="submit" class="svc-btn-primary" style="width: 100%; padding: 15px; <?= $ppEnabled ? '' : 'opacity:.5;cursor:not-allowed;' ?>" <?= $ppEnabled ? '' : 'disabled' ?>>
                        <?= $ppEnabled ? 'Pay Now &amp; Confirm Order' : 'Payment Unavailable' ?> <i class="fas fa-check"></i>
                    </button>
                </form>
            <?php endif ?>
        </div>
    </div>
</div>

<form id="directOrderForm" method="POST" style="display:none;">
    <input type="hidden" name="place_order" value="1">
    <input type="hidden" name="package_name" id="directPkgName" value="">
    <input type="hidden" name="package_price" id="directPkgPrice" value="">
    <?php if ($ppEnabled): ?>
        <input type="hidden" name="payment_method" value="PipraPay">
    <?php endif ?>
</form>

<script>
(function() {
    var modal = document.getElementById('checkoutModal');
    if (!modal) return;

    var profileComplete = <?= $profileComplete ? 'true' : 'false' ?>;
    var ppEnabled = <?= $ppEnabled ? 'true' : 'false' ?>;
    var isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;
    var loginUrl = <?= json_encode($loginUrl) ?>;
    var directForm = document.getElementById('directOrderForm');

    window.openModal = function(name, price) {
        var nameEl = document.getElementById('modal_pkg_name');
        var priceEl = document.getElementById('modal_pkg_price');
        if (nameEl) nameEl.textContent = name;
        if (priceEl) priceEl.textContent = '৳' + Number(price).toLocaleString();
        var hiddenName = document.getElementById('hidden_pkg_name');
        var hiddenPrice = document.getElementById('hidden_pkg_price');
        if (hiddenName) hiddenName.value = name;
        if (hiddenPrice) hiddenPrice.value = price;
        modal.classList.add('active');
        document.body.style.overflow = 'hidden';
    };

    window.closeModal = function() {
        modal.classList.remove('active');
        document.body.style.overflow = '';
    };

    document.querySelectorAll('.svc-order-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!isLoggedIn) {
                window.location.href = loginUrl;
                return;
            }
            var name = btn.dataset.pkgName || '';
            var price = btn.dataset.pkgPrice || '0';
            window.openModal(name, price);
        });
    });

    // Package tabs
    var tabs = Array.prototype.slice.call(document.querySelectorAll('.svc-pkg-tab'));
    var panels = Array.prototype.slice.call(document.querySelectorAll('.svc-pkg-panel'));
    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            var idx = tab.getAttribute('data-pkg-tab');
            tabs.forEach(function(t) { t.classList.remove('active'); });
            panels.forEach(function(p) { p.classList.remove('active'); });
            tab.classList.add('active');
            var panel = document.querySelector('.svc-pkg-panel[data-pkg-panel="' + idx + '"]');
            if (panel) panel.classList.add('active');
        });
    });

    modal.addEventListener('click', function(e) {
        if (e.target === modal) window.closeModal();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) window.closeModal();
    });

    <?php if ($order_success || $error_msg !== ''): ?>
    window.openModal(
        <?= json_encode($postedPkgName !== '' ? $postedPkgName : '-') ?>,
        <?= json_encode($postedPkgPrice !== '' && is_numeric($postedPkgPrice) ? $postedPkgPrice : '0') ?>
    );
    <?php endif ?>
})();
</script>
<script src="<?= asset_url('assets/js/gallery-lightbox.js') ?>"></script>
