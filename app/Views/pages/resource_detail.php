<?php
/**
 * Resource detail & checkout page (CodeCanyon-style resource layout).
 *
 * @var array $resource
 * @var string $error_msg
 * @var array $profile
 * @var bool $is_logged_in
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');

$error_msg     = $error_msg ?? '';
$ppEnabled     = \App\Libraries\PipraPay::isEnabled();

$profile         = $profile ?? ['complete' => false, 'name' => '', 'email' => '', 'phone' => '', 'address' => ''];
$profileComplete = ! empty($profile['complete']);
$isLoggedIn      = ! empty($is_logged_in);
$resourceSlug    = (string) ($resource['slug'] ?: $resource['id']);
$loginUrl        = site_url('user/login') . '?redirect=' . rawurlencode('resource/' . $resourceSlug) . '&login_required=1';

$sessionName  = trim((string) ($profile['name'] ?? '')) ?: trim((string) (session('full_name') ?? session('username') ?? ''));
$sessionEmail = trim((string) ($profile['email'] ?? '')) ?: trim((string) (session('email') ?? ''));
$sessionPhone = trim((string) ($profile['phone'] ?? ''));

$price       = max(0.0, (float) ($resource['price'] ?? 0));
$licenseOn   = (int) ($resource['license_enabled'] ?? 0) === 1;
$licenseDays = (int) ($resource['license_days'] ?? 0);
$maxAct      = (int) ($resource['max_activations'] ?? 0);
$needsPayment = $price > 0;
$canSubmit    = ! $needsPayment || $ppEnabled;

$resourceTags = [];
if (! empty($resource['tags'])) {
    $resourceTags = array_values(array_filter(array_map('trim', explode(',', (string) $resource['tags']))));
}

$resourceFeatures = [];
if (! empty($resource['features'])) {
    $decodedFeatures = json_decode((string) $resource['features'], true);
    if (is_array($decodedFeatures)) {
        $resourceFeatures = array_values(array_filter(array_map('strval', $decodedFeatures)));
    }
}

$resourceGallery = [];
if (! empty($resource['gallery'])) {
    $decodedGallery = json_decode((string) $resource['gallery'], true);
    if (is_array($decodedGallery)) {
        $resourceGallery = array_values(array_unique(array_filter(array_map('strval', $decodedGallery))));
    }
}

$postedOrderDetails = ($error_msg !== '' && isset($_POST['order_details'])) ? (string) $_POST['order_details'] : '';
$priceDisplay       = $price > 0 ? '৳' . number_format($price) : 'Free';
$purchased          = ! empty($purchased);
$downloadUrl        = (string) ($download_url ?? '');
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
            <a href="<?= site_url('resources') ?>">Resources</a>
            <i class="fas fa-chevron-right"></i>
            <a href="<?= site_url('resources') ?>"><?= $h($resource['category'] ?: 'General') ?></a>
            <i class="fas fa-chevron-right"></i>
            <span><?= $h($resource['title']) ?></span>
        </div>

        <div class="svc-gig-detail">
            <div class="svc-gig-main">
                <h1 class="svc-gig-detail-title"><?= $h($resource['title']) ?></h1>

                <div class="svc-gig-detail-seller">
                    <span class="svc-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
                    <span class="svc-gig-seller-name"><?= $h($siteName) ?></span>
                    <span class="svc-gig-level">Pro</span>
                    <?php if (! empty($resource['version'])): ?>
                        <span class="svc-gig-detail-subcat">&bull; v<?= $h($resource['version']) ?></span>
                    <?php endif ?>
                </div>

                <?php if (! empty($resource['image'])): ?>
                    <div class="svc-gig-detail-image">
                        <img src="<?= $h(media_url($resource['image'])) ?>" alt="<?= $h($resource['title']) ?>">
                    </div>
                <?php endif ?>

                <?php if (! empty($resourceTags)): ?>
                    <div class="svc-detail-tags">
                        <?php foreach ($resourceTags as $tag): ?>
                            <span class="svc-detail-tag">#<?= $h($tag) ?></span>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>

                <div class="svc-gig-section">
                    <h2>About This Resource</h2>
                    <div class="svc-gig-text"><?= nl2br($h($resource['description'] ?? '')) ?></div>
                </div>

                <?php if (! empty($resourceFeatures)): ?>
                    <div class="svc-gig-section">
                        <h2>What's Included</h2>
                        <ul class="svc-detail-features">
                            <?php foreach ($resourceFeatures as $feat): ?>
                                <li><i class="fas fa-circle-check"></i> <?= $h($feat) ?></li>
                            <?php endforeach ?>
                        </ul>
                    </div>
                <?php endif ?>

                <?php if (! empty($resourceGallery)): ?>
                    <div class="svc-gig-section">
                        <h2>Gallery</h2>
                        <div class="svc-gallery-grid svc-gallery-grid--contain">
                            <?php foreach ($resourceGallery as $gimg): ?>
                                <a href="<?= $h(media_url($gimg)) ?>" target="_blank" rel="noopener">
                                    <img src="<?= $h(media_url($gimg)) ?>" alt="<?= $h($resource['title']) ?>" loading="lazy">
                                </a>
                            <?php endforeach ?>
                        </div>
                    </div>
                <?php endif ?>

                <div class="svc-gig-section">
                    <h2>License Information</h2>
                    <?php if ($licenseOn): ?>
                        <ul class="svc-detail-features">
                            <li><i class="fas fa-key"></i> A unique license key is generated automatically after purchase.</li>
                            <li><i class="fas fa-clock"></i> License validity: <?= $licenseDays > 0 ? (int) $licenseDays . ' days' : 'Lifetime' ?></li>
                            <li><i class="fas fa-globe"></i> Domain activations: <?= $maxAct > 0 ? (int) $maxAct . ' ' . ($maxAct === 1 ? 'domain' : 'domains') : 'Unlimited domains' ?></li>
                            <li><i class="fas fa-plug"></i> Activate and verify your license from your application using our License API.</li>
                        </ul>
                    <?php else: ?>
                        <div class="svc-gig-text">No license key is required for this resource. You get full access immediately after purchase.</div>
                    <?php endif ?>
                </div>

                <?php if (! empty($resource['demo_url'])): ?>
                    <div class="svc-gig-section">
                        <h2>Live Preview</h2>
                        <a href="<?= $h($resource['demo_url']) ?>" target="_blank" rel="noopener" class="svc-doc-link">
                            <i class="fas fa-external-link-alt"></i> View Demo
                        </a>
                    </div>
                <?php endif ?>
            </div>

            <aside class="svc-gig-sidebar">
                <div class="svc-pkg-box">
                    <div class="svc-pkg-panel active">
                        <div class="svc-pkg-panel-head">
                            <strong><?= $h($resource['title']) ?></strong>
                            <span class="svc-pkg-panel-price"><?= $h($priceDisplay) ?></span>
                        </div>

                        <?php if (! empty($resource['short_description'])): ?>
                            <p class="svc-pkg-desc"><?= $h($resource['short_description']) ?></p>
                        <?php endif ?>

                        <div class="svc-pkg-meta">
                            <span><i class="fas fa-layer-group"></i> <?= $h($resource['category'] ?: 'General') ?></span>
                            <span><i class="fas fa-code-branch"></i> v<?= $h($resource['version'] ?: '1.0.0') ?></span>
                            <?php if ($licenseOn): ?>
                                <span><i class="fas fa-key"></i> License Included</span>
                            <?php else: ?>
                                <span><i class="fas fa-lock-open"></i> No License</span>
                            <?php endif ?>
                        </div>

                        <?php if ($purchased): ?>
                            <div class="svc-payment-box" style="margin-bottom: 12px;">
                                <i class="fas fa-circle-check"></i>
                                <div>
                                    <strong>Purchased</strong>
                                    <span>You already own this resource.</span>
                                </div>
                            </div>
                            <?php if ($downloadUrl !== ''): ?>
                                <a href="<?= $h($downloadUrl) ?>" target="_blank" rel="noopener" class="svc-btn-primary" style="width: 100%;">
                                    <i class="fas fa-download"></i> Download Resource
                                </a>
                            <?php endif; ?>
                        <?php else: ?>
                            <button type="button" class="svc-btn-primary svc-order-btn" style="width: 100%;"
                                data-resource-title="<?= $h($resource['title']) ?>"
                                data-resource-price="<?= $h($price) ?>">
                                <?= $needsPayment ? 'Buy Now' : 'Get Free Resource' ?> <i class="fas fa-arrow-right"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="svc-gig-trust">
                    <i class="fas fa-shield-halved"></i>
                    <div>
                        <strong>Secure Checkout</strong>
                        <span>Pay with bKash, Nagad, Rocket or Card via PipraPay</span>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</div>

<!-- Order Modal -->
<div id="checkoutModal" class="svc-order-modal">
    <div class="svc-modal-card" role="dialog" aria-modal="true" aria-labelledby="svcModalTitle">
        <button class="svc-modal-close" onclick="closeModal()" aria-label="Close"><i class="fas fa-times"></i></button>

        <div class="svc-modal-info">
            <div style="margin-bottom: 2.5rem;">
                <h3 id="svcModalTitle" class="svc-modal-title">Complete Order</h3>
                <p class="svc-modal-subtitle">You're just one step away from downloading your resource.</p>
            </div>

            <div class="svc-modal-summary">
                <span>Selected Resource</span>
                <h4 id="modal_res_name"><?= $h($resource['title']) ?></h4>
                <div id="modal_res_price"><?= $h($priceDisplay) ?></div>
            </div>

            <div class="svc-modal-trust">
                <i class="fas fa-lock"></i>
                <span>Encrypted Checkout</span>
            </div>
        </div>

        <div class="svc-modal-form">
            <form method="POST" action="<?= $h(site_url('resource/' . $resourceSlug)) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="place_order" value="1">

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
                    <label for="svcOrderDetails">Order Notes (optional)</label>
                    <textarea id="svcOrderDetails" name="order_details" class="svc-input" rows="3" placeholder="Anything we should know about your order?"><?= $h($postedOrderDetails) ?></textarea>
                </div>

                <?php if ($needsPayment): ?>
                    <?php if ($ppEnabled): ?>
                        <input type="hidden" name="payment_method" value="PipraPay">
                        <div class="svc-payment-box">
                            <i class="fas fa-lock"></i>
                            <div>
                                <strong>Secure Online Payment (PipraPay)</strong>
                                <span>Pay securely with bKash, Nagad, Rocket or Card — you will be redirected to the payment gateway after submitting.<?= $licenseOn ? ' Your license key is generated automatically once payment is confirmed.' : '' ?></span>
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
                <?php else: ?>
                    <div class="svc-payment-box">
                        <i class="fas fa-gift"></i>
                        <div>
                            <strong>Free Resource — No Payment Required</strong>
                            <span>Your order will be confirmed instantly.<?= $licenseOn ? ' A license key will be generated automatically.' : '' ?></span>
                        </div>
                    </div>
                <?php endif ?>

                <button type="submit" class="svc-btn-primary" style="width: 100%; padding: 15px; <?= $canSubmit ? '' : 'opacity:.5;cursor:not-allowed;' ?>" <?= $canSubmit ? '' : 'disabled' ?>>
                    <?php if ($needsPayment): ?>
                        <?= $ppEnabled ? 'Pay Now &amp; Confirm Order' : 'Payment Unavailable' ?> <i class="fas fa-check"></i>
                    <?php else: ?>
                        Get Resource Now <i class="fas fa-check"></i>
                    <?php endif ?>
                </button>
            </form>
        </div>
    </div>
</div>

<script>
(function() {
    var modal = document.getElementById('checkoutModal');
    if (!modal) return;

    var isLoggedIn = <?= $isLoggedIn ? 'true' : 'false' ?>;
    var loginUrl = <?= json_encode($loginUrl) ?>;

    window.openModal = function() {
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
            window.openModal();
        });
    });

    modal.addEventListener('click', function(e) {
        if (e.target === modal) window.closeModal();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) window.closeModal();
    });

    <?php if ($error_msg !== ''): ?>
    window.openModal();
    <?php endif ?>
})();
</script>
<script src="<?= asset_url('assets/js/gallery-lightbox.js') ?>"></script>
