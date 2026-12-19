<?php
/**
 * User panel - Resource detail & checkout view (CodeCanyon-style layout).
 *
 * @var array $user
 * @var array $resource
 * @var string $error_msg
 * @var array $profile
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');

$error_msg = $error_msg ?? '';
$ppEnabled = \App\Libraries\PipraPay::isEnabled();

$profile         = $profile ?? ['complete' => false, 'name' => '', 'email' => '', 'phone' => '', 'address' => ''];
$profileComplete = ! empty($profile['complete']);

$sessionName  = trim((string) ($profile['name'] ?? '')) ?: trim((string) ($user['full_name'] ?? '')) ?: trim((string) ($user['username'] ?? ''));
$sessionEmail = trim((string) ($profile['email'] ?? '')) ?: trim((string) ($user['email'] ?? ''));
$sessionPhone = trim((string) ($profile['phone'] ?? ''));

$price        = max(0.0, (float) ($resource['price'] ?? 0));
$licenseOn    = (int) ($resource['license_enabled'] ?? 0) === 1;
$licenseDays  = (int) ($resource['license_days'] ?? 0);
$maxAct       = (int) ($resource['max_activations'] ?? 0);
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

$resourceSlug       = (string) ($resource['slug'] ?: $resource['id']);
$resourceAction     = site_url('user/resource/' . $resourceSlug);
$priceDisplay       = $price > 0 ? '৳' . number_format($price) : 'Free';
$postedOrderDetails = ($error_msg !== '' && isset($_POST['order_details'])) ? (string) $_POST['order_details'] : '';
$purchased          = ! empty($purchased);
$downloadUrl        = (string) ($download_url ?? '');
?>

<a href="<?= $h(site_url('user/resources')) ?>" class="up-btn ghost" style="margin-bottom: 16px;">
    <i class="fas fa-arrow-left"></i> Back to Resources
</a>

<div class="up-gig-detail">
    <div class="up-gig-main">
        <div class="up-gig-breadcrumb">
            <a href="<?= $h(site_url('user/resources')) ?>">Resources</a>
            <i class="fas fa-chevron-right"></i>
            <a href="<?= $h(site_url('user/resources')) ?>"><?= $h($resource['category'] ?: 'General') ?></a>
            <i class="fas fa-chevron-right"></i>
            <span><?= $h($resource['title']) ?></span>
        </div>

        <h1 class="up-gig-detail-title"><?= $h($resource['title']) ?></h1>

        <div class="up-gig-detail-seller">
            <span class="up-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
            <span class="up-gig-seller-name"><?= $h($siteName) ?></span>
            <span class="up-gig-level">Pro</span>
            <?php if (! empty($resource['version'])): ?>
                <span class="up-gig-detail-subcat">&bull; v<?= $h($resource['version']) ?></span>
            <?php endif ?>
        </div>

        <?php if (! empty($resource['image'])): ?>
            <div class="up-gig-detail-image">
                <img src="<?= $h(media_url($resource['image'])) ?>" alt="<?= $h($resource['title']) ?>">
            </div>
        <?php endif ?>

        <?php if (! empty($resourceTags)): ?>
            <div class="up-detail-tags">
                <?php foreach ($resourceTags as $tag): ?>
                    <span class="up-detail-tag">#<?= $h($tag) ?></span>
                <?php endforeach ?>
            </div>
        <?php endif ?>

        <div class="up-gig-section">
            <h2>About This Resource</h2>
            <div class="up-gig-text"><?= nl2br($h($resource['description'] ?? '')) ?></div>
        </div>

        <?php if (! empty($resourceFeatures)): ?>
            <div class="up-gig-section">
                <h2>What's Included</h2>
                <ul class="up-detail-features">
                    <?php foreach ($resourceFeatures as $feat): ?>
                        <li><i class="fas fa-circle-check"></i> <?= $h($feat) ?></li>
                    <?php endforeach ?>
                </ul>
            </div>
        <?php endif ?>

        <?php if (! empty($resourceGallery)): ?>
            <div class="up-gig-section">
                <h2>Gallery</h2>
                <div class="up-gallery-grid up-gallery-grid--contain">
                    <?php foreach ($resourceGallery as $gimg): ?>
                        <a href="<?= $h(media_url($gimg)) ?>" target="_blank" rel="noopener">
                            <img src="<?= $h(media_url($gimg)) ?>" alt="<?= $h($resource['title']) ?>" loading="lazy">
                        </a>
                    <?php endforeach ?>
                </div>
            </div>
        <?php endif ?>

        <div class="up-gig-section">
            <h2>License Information</h2>
            <?php if ($licenseOn): ?>
                <ul class="up-detail-features">
                    <li><i class="fas fa-key"></i> A unique license key is generated automatically after purchase.</li>
                    <li><i class="fas fa-clock"></i> License validity: <?= $licenseDays > 0 ? (int) $licenseDays . ' days' : 'Lifetime' ?></li>
                    <li><i class="fas fa-globe"></i> Domain activations: <?= $maxAct > 0 ? (int) $maxAct . ' ' . ($maxAct === 1 ? 'domain' : 'domains') : 'Unlimited domains' ?></li>
                    <li><i class="fas fa-plug"></i> Activate and verify your license from your application using our License API.</li>
                </ul>
            <?php else: ?>
                <div class="up-gig-text">No license key is required for this resource. You get full access immediately after purchase.</div>
            <?php endif ?>
        </div>

        <?php if (! empty($resource['demo_url'])): ?>
            <div class="up-gig-section">
                <h2>Live Preview</h2>
                <a href="<?= $h($resource['demo_url']) ?>" target="_blank" rel="noopener" class="up-item-link">
                    <i class="fas fa-external-link-alt"></i> View Demo
                </a>
            </div>
        <?php endif ?>
    </div>

    <aside class="up-gig-sidebar">
        <div class="up-pkg-box">
            <div class="up-pkg-panel active">
                <div class="up-pkg-panel-head">
                    <strong><?= $h($resource['title']) ?></strong>
                    <span class="up-pkg-panel-price"><?= $h($priceDisplay) ?></span>
                </div>

                <?php if (! empty($resource['short_description'])): ?>
                    <p class="up-pkg-desc"><?= $h($resource['short_description']) ?></p>
                <?php endif ?>

                <div class="up-pkg-meta">
                    <span><i class="fas fa-layer-group"></i> <?= $h($resource['category'] ?: 'General') ?></span>
                    <span><i class="fas fa-code-branch"></i> v<?= $h($resource['version'] ?: '1.0.0') ?></span>
                    <?php if ($licenseOn): ?>
                        <span><i class="fas fa-key"></i> License Included</span>
                    <?php else: ?>
                        <span><i class="fas fa-lock-open"></i> No License</span>
                    <?php endif ?>
                </div>

                <?php if ($purchased): ?>
                    <div class="up-payment-box" style="margin-bottom: 12px;">
                        <i class="fas fa-circle-check"></i>
                        <div>
                            <strong>Purchased</strong>
                            <span>You already own this resource.</span>
                        </div>
                    </div>
                    <?php if ($downloadUrl !== ''): ?>
                        <a href="<?= $h($downloadUrl) ?>" target="_blank" rel="noopener" class="up-btn" style="width: 100%;">
                            <i class="fas fa-download"></i> Download Resource
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <button type="button" class="up-btn up-order-btn" style="width: 100%;"
                        data-resource-title="<?= $h($resource['title']) ?>"
                        data-resource-price="<?= $h($price) ?>">
                        <?= $needsPayment ? 'Buy Now' : 'Get Free Resource' ?> <i class="fas fa-arrow-right"></i>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div class="up-gig-trust">
            <i class="fas fa-shield-halved"></i>
            <div>
                <strong>Secure Checkout</strong>
                <span>Pay with bKash, Nagad, Rocket or Card via PipraPay</span>
            </div>
        </div>
    </aside>
</div>

<!-- Order Modal -->
<div id="upOrderModal" class="up-modal" aria-hidden="true">
    <div class="up-modal-card" role="dialog" aria-modal="true" aria-labelledby="upOrderModalTitle">
        <div class="up-modal-head">
            <div>
                <h3 id="upOrderModalTitle">Complete Order</h3>
                <p>You're just one step away from downloading your resource.</p>
            </div>
            <button type="button" class="up-modal-close" id="upOrderModalClose" aria-label="Close">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="up-modal-body">
            <div class="up-pkg-summary">
                <span>Selected Resource</span>
                <strong id="upModalResName"><?= $h($resource['title']) ?></strong>
                <div id="upModalResPrice"><?= $h($priceDisplay) ?></div>
            </div>

            <form method="POST" action="<?= $h($resourceAction) ?>" class="up-form" style="max-width: none;">
                <?= csrf_field() ?>
                <input type="hidden" name="place_order" value="1">

                <?php if ($error_msg !== ''): ?>
                    <div class="up-alert error"><i class="fas fa-circle-exclamation"></i><span><?= $h($error_msg) ?></span></div>
                <?php endif ?>

                <?php if (! $profileComplete): ?>
                    <div class="up-alert info"><i class="fas fa-circle-info"></i><span>Some details are missing from your profile. Please complete them below, or update them in <a href="<?= $h(site_url('user/profile')) ?>" style="color: #fcd34d; text-decoration: underline;">Profile Settings</a>.</span></div>
                <?php endif ?>

                <div class="up-form-row">
                    <div class="up-field">
                        <label for="upCustomerName">Full Name</label>
                        <input type="text" id="upCustomerName" name="customer_name" value="<?= $h($sessionName) ?>" placeholder="John Doe" required>
                    </div>
                    <div class="up-field">
                        <label for="upCustomerEmail">Email Address</label>
                        <input type="email" id="upCustomerEmail" name="customer_email" value="<?= $h($sessionEmail) ?>" placeholder="john@example.com" required>
                    </div>
                </div>

                <div class="up-field">
                    <label for="upCustomerPhone">Phone Number</label>
                    <input type="tel" id="upCustomerPhone" name="customer_phone" value="<?= $h($sessionPhone) ?>" placeholder="+880" required>
                </div>

                <div class="up-field">
                    <label for="upOrderDetails">Order Notes (optional)</label>
                    <textarea id="upOrderDetails" name="order_details" rows="3" placeholder="Anything we should know about your order?"><?= $h($postedOrderDetails) ?></textarea>
                </div>

                <?php if ($needsPayment): ?>
                    <?php if ($ppEnabled): ?>
                        <input type="hidden" name="payment_method" value="PipraPay">
                        <div class="up-payment-box">
                            <i class="fas fa-lock"></i>
                            <div>
                                <strong>Secure Online Payment (PipraPay)</strong>
                                <span>Pay securely with bKash, Nagad, Rocket or Card — you will be redirected to the payment gateway after submitting.<?= $licenseOn ? ' Your license key is generated automatically once payment is confirmed.' : '' ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="up-payment-box is-unavailable">
                            <i class="fas fa-triangle-exclamation"></i>
                            <div>
                                <strong>Online Payment Unavailable</strong>
                                <span>The payment gateway is temporarily unavailable. Orders cannot be placed right now. Please try again later.</span>
                            </div>
                        </div>
                    <?php endif ?>
                <?php else: ?>
                    <div class="up-payment-box">
                        <i class="fas fa-gift"></i>
                        <div>
                            <strong>Free Resource — No Payment Required</strong>
                            <span>Your order will be confirmed instantly.<?= $licenseOn ? ' A license key will be generated automatically.' : '' ?></span>
                        </div>
                    </div>
                <?php endif ?>

                <button type="submit" class="up-btn" style="width: 100%; padding: 13px; <?= $canSubmit ? '' : 'opacity:.5;cursor:not-allowed;' ?>" <?= $canSubmit ? '' : 'disabled' ?>>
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
    var modal = document.getElementById('upOrderModal');
    var closeBtn = document.getElementById('upOrderModalClose');
    if (!modal) return;

    function openOrderModal() {
        modal.classList.add('active');
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
    }

    function closeOrderModal() {
        modal.classList.remove('active');
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.up-order-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            openOrderModal();
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeOrderModal);
    modal.addEventListener('click', function(e) {
        if (e.target === modal) closeOrderModal();
    });
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && modal.classList.contains('active')) closeOrderModal();
    });

    <?php if ($error_msg !== ''): ?>
    openOrderModal();
    <?php endif ?>
})();
</script>
<script src="<?= asset_url('assets/js/gallery-lightbox.js') ?>"></script>
