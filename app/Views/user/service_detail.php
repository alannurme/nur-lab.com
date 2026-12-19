<?php
/**
 * User panel - Service detail & order view (Fiverr-style gig layout).
 *
 * @var array $user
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

$sessionName    = trim((string) ($profile['name'] ?? '')) ?: trim((string) ($user['full_name'] ?? '')) ?: trim((string) ($user['username'] ?? ''));
$sessionEmail   = trim((string) ($profile['email'] ?? '')) ?: trim((string) ($user['email'] ?? ''));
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
$serviceAction  = site_url('user/service/' . ($service['slug'] ?: $service['id']));
?>

<a href="<?= $h(site_url('user/services')) ?>" class="up-btn ghost" style="margin-bottom: 16px;">
    <i class="fas fa-arrow-left"></i> Back to Services
</a>

<?php if (! empty($service['external_url'])): ?>
    <div class="up-card" style="margin-top: 0;">
        <div class="up-detail-hero">
            <div>
                <span class="up-item-cat"><?= $h($service['category'] ?: 'Solutions') ?></span>
                <h2 style="font-size: 22px; color: var(--up-text); margin: 8px 0 12px;"><?= $h($service['title']) ?></h2>
                <p style="font-size: 13px; color: var(--up-muted); line-height: 1.7; margin-bottom: 18px;">
                    <?= nl2br($h($service['description'] ?? '')) ?>
                </p>
                <a href="<?= $h($service['external_url']) ?>" target="_blank" rel="noopener" class="up-btn">
                    Access Full Resource <i class="fas fa-external-link-alt"></i>
                </a>
            </div>
            <?php if (! empty($service['image'])): ?>
                <div class="up-detail-image">
                    <img src="<?= $h(media_url($service['image'])) ?>" alt="<?= $h($service['title']) ?>">
                </div>
            <?php endif ?>
        </div>
    </div>
<?php else: ?>
    <div class="up-gig-detail">
        <div class="up-gig-main">
            <div class="up-gig-breadcrumb">
                <a href="<?= $h(site_url('user/services')) ?>">Services</a>
                <i class="fas fa-chevron-right"></i>
                <a href="<?= $h(site_url('user/services')) ?>"><?= $h($service['category'] ?: 'Solutions') ?></a>
                <i class="fas fa-chevron-right"></i>
                <span><?= $h($service['title']) ?></span>
            </div>

            <h1 class="up-gig-detail-title"><?= $h($service['title']) ?></h1>

            <div class="up-gig-detail-seller">
                <span class="up-gig-avatar"><img src="<?= $h(media_url(setting('site_avatar', 'assets/images/site-avatar.png'))) ?>" alt="<?= $h($siteName) ?>" loading="lazy"></span>
                <span class="up-gig-seller-name"><?= $h($siteName) ?></span>
                <span class="up-gig-level">Pro</span>
                <?php if ($serviceSubcategory !== ''): ?>
                    <span class="up-gig-detail-subcat">&bull; <?= $h($serviceSubcategory) ?></span>
                <?php endif ?>
            </div>

            <?php if (! empty($service['image'])): ?>
                <div class="up-gig-detail-image">
                    <img src="<?= $h(media_url($service['image'])) ?>" alt="<?= $h($service['title']) ?>">
                </div>
            <?php endif ?>

            <?php if (! empty($serviceTags)): ?>
                <div class="up-detail-tags">
                    <?php foreach ($serviceTags as $tag): ?>
                        <span class="up-detail-tag">#<?= $h($tag) ?></span>
                    <?php endforeach ?>
                </div>
            <?php endif ?>

            <div class="up-gig-section">
                <h2>About This Gig</h2>
                <div class="up-gig-text"><?= nl2br($h($service['description'] ?? '')) ?></div>
            </div>

            <?php if (! empty($serviceFeatures)): ?>
                <div class="up-gig-section">
                    <h2>What's Included</h2>
                    <ul class="up-detail-features">
                        <?php foreach ($serviceFeatures as $feat): ?>
                            <li><i class="fas fa-circle-check"></i> <?= $h($feat) ?></li>
                        <?php endforeach ?>
                    </ul>
                </div>
            <?php endif ?>

            <?php if (count($galleryImages) > 1 || $serviceVideo !== '' || ! empty($serviceDocuments)): ?>
                <div class="up-gig-section">
                    <h2>Project Gallery</h2>

                    <?php if ($serviceVideo !== ''): ?>
                        <div class="up-video-wrap">
                            <?php if ($videoEmbed !== ''): ?>
                                <iframe src="<?= $h($videoEmbed) ?>" title="<?= $h($service['title']) ?> video" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                            <?php elseif ($videoIsDirect): ?>
                                <video controls preload="metadata" src="<?= $h($serviceVideo) ?>"></video>
                            <?php else: ?>
                                <a href="<?= $h($serviceVideo) ?>" target="_blank" rel="noopener" class="up-item-link"><i class="fas fa-play"></i> Watch Gig Video</a>
                            <?php endif ?>
                        </div>
                    <?php endif ?>

                    <?php if (count($galleryImages) > 1): ?>
                        <div class="up-gallery-grid">
                            <?php foreach ($galleryImages as $gimg): ?>
                                <a href="<?= $h(media_url($gimg)) ?>" target="_blank" rel="noopener">
                                    <img src="<?= $h(media_url($gimg)) ?>" alt="<?= $h($service['title']) ?>">
                                </a>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>

                    <?php if (! empty($serviceDocuments)): ?>
                        <div class="up-docs-list">
                            <?php foreach ($serviceDocuments as $doc): ?>
                                <a href="<?= $h($doc['url']) ?>" target="_blank" rel="noopener" class="up-item-link">
                                    <i class="fas fa-file-pdf"></i> <?= $h($doc['title']) ?>
                                </a>
                            <?php endforeach ?>
                        </div>
                    <?php endif ?>
                </div>
            <?php endif ?>

            <?php if (! empty($serviceAttributes)): ?>
                <div class="up-gig-section">
                    <h2>Gig Specifications</h2>
                    <div class="up-spec-grid">
                        <?php foreach ($serviceAttributes as $attr): ?>
                            <div class="up-spec-item">
                                <span class="up-spec-label"><?= $h($attr['name']) ?></span>
                                <span class="up-spec-value"><?= nl2br($h($attr['value'])) ?></span>
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php endif ?>

            <?php if (! empty($serviceRequirements)): ?>
                <div class="up-gig-section">
                    <h2>What I Need From You</h2>
                    <div class="up-req-list">
                        <?php foreach ($serviceRequirements as $req): ?>
                            <div class="up-req-item">
                                <div class="up-req-head">
                                    <span class="up-req-question"><?= $h($req['question']) ?></span>
                                    <span class="up-badge <?= $req['required'] ? 'cancelled' : '' ?>"><?= $req['required'] ? 'Required' : 'Optional' ?></span>
                                </div>
                                <div class="up-req-meta">
                                    <?= $req['type'] === 'choice' ? 'Multiple Choice' : ($req['type'] === 'file' ? 'File Attachment' : 'Free Text') ?>
                                </div>
                                <?php if ($req['type'] === 'choice' && ! empty($req['options'])): ?>
                                    <ul class="up-req-options">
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
                <div class="up-gig-section">
                    <h2>Frequently Asked Questions</h2>
                    <div class="up-faq-list">
                        <?php foreach ($serviceFaqs as $faq): ?>
                            <details class="up-faq-item">
                                <summary><?= $h($faq['q']) ?></summary>
                                <p><?= nl2br($h($faq['a'])) ?></p>
                            </details>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php endif ?>
        </div>

        <aside class="up-gig-sidebar">
            <div class="up-pkg-box">
                <?php if (empty($packages)): ?>
                    <div class="up-empty" style="padding: 28px 16px;">
                        <i class="fas fa-tags"></i>
                        No packages have been configured for this service yet.
                    </div>
                <?php else: ?>
                    <div class="up-pkg-tabs" role="tablist">
                        <?php foreach ($packages as $idx => $package): ?>
                            <button type="button" class="up-pkg-tab<?= $idx === 0 ? ' active' : '' ?>" data-pkg-tab="<?= (int) $idx ?>" role="tab">
                                <?= $h($package['name'] ?? 'Package') ?>
                            </button>
                        <?php endforeach ?>
                    </div>

                    <?php foreach ($packages as $idx => $package): ?>
                        <div class="up-pkg-panel<?= $idx === 0 ? ' active' : '' ?>" data-pkg-panel="<?= (int) $idx ?>">
                            <div class="up-pkg-panel-head">
                                <strong><?= $h($package['name'] ?? 'Package') ?></strong>
                                <span class="up-pkg-panel-price">৳<?= number_format((float) ($package['price'] ?? 0)) ?></span>
                            </div>

                            <?php if (! empty($package['description'])): ?>
                                <p class="up-pkg-desc"><?= $h($package['description']) ?></p>
                            <?php endif ?>

                            <?php if (! empty($package['delivery']) || (isset($package['revisions']) && $package['revisions'] !== '')): ?>
                                <div class="up-pkg-meta">
                                    <?php if (! empty($package['delivery'])): ?>
                                        <span><i class="fas fa-clock"></i> <?= (int) $package['delivery'] ?> Days Delivery</span>
                                    <?php endif ?>
                                    <?php if (isset($package['revisions']) && $package['revisions'] !== ''): ?>
                                        <span><i class="fas fa-rotate"></i> <?= strtolower((string) $package['revisions']) === 'unlimited' ? 'Unlimited' : (int) $package['revisions'] ?> Revisions</span>
                                    <?php endif ?>
                                </div>
                            <?php endif ?>

                            <ul class="up-pkg-features">
                                <?php if (! empty($package['features']) && is_array($package['features'])): ?>
                                    <?php foreach ($package['features'] as $feature): ?>
                                        <li><i class="fas fa-check"></i> <?= $h($feature) ?></li>
                                    <?php endforeach ?>
                                <?php endif ?>
                            </ul>

                            <button type="button" class="up-btn up-order-btn" style="width: 100%;"
                                data-pkg-name="<?= $h($package['name'] ?? 'Package') ?>"
                                data-pkg-price="<?= $h($package['price'] ?? 0) ?>">
                                Continue <i class="fas fa-arrow-right"></i>
                            </button>
                        </div>
                    <?php endforeach ?>
                <?php endif ?>
            </div>

            <?php if (! empty($serviceExtras)): ?>
                <div class="up-pkg-box">
                    <div style="padding: 14px 16px; border-bottom: 1px solid var(--up-border);">
                        <strong style="font-size: 13px; color: var(--up-text);">Gig Extras</strong>
                    </div>
                    <div style="padding: 12px 16px; display: flex; flex-direction: column; gap: 10px;">
                        <?php foreach ($serviceExtras as $extra): ?>
                            <div class="up-extra-card" style="padding: 10px 12px;">
                                <div class="up-extra-head">
                                    <strong><?= $h($extra['name']) ?></strong>
                                    <span>+৳<?= number_format($extra['price']) ?></span>
                                </div>
                                <?php if ($extra['description'] !== ''): ?>
                                    <p><?= nl2br($h($extra['description'])) ?></p>
                                <?php endif ?>
                                <?php if ($extra['delivery'] > 0): ?>
                                    <span class="up-item-meta"><i class="fas fa-clock"></i> +<?= (int) $extra['delivery'] ?> Days Extra Delivery</span>
                                <?php endif ?>
                            </div>
                        <?php endforeach ?>
                    </div>
                </div>
            <?php endif ?>

            <div class="up-gig-trust">
                <i class="fas fa-shield-halved"></i>
                <div>
                    <strong>Secure Payment</strong>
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
                    <p>You're just one step away from launching your project.</p>
                </div>
                <button type="button" class="up-modal-close" id="upOrderModalClose" aria-label="Close">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <div class="up-modal-body">
                <div class="up-pkg-summary">
                    <span>Selected Package</span>
                    <strong id="upModalPkgName"><?= $h($postedPkgName !== '' ? $postedPkgName : '-') ?></strong>
                    <div id="upModalPkgPrice">৳<?= ($postedPkgPrice !== '' && is_numeric($postedPkgPrice)) ? number_format((float) $postedPkgPrice) : '0' ?></div>
                </div>

                <form method="POST" action="<?= $h($serviceAction) ?>" class="up-form" style="max-width: none;">
                    <input type="hidden" name="place_order" value="1">
                    <input type="hidden" name="package_name" id="upHiddenPkgName" value="<?= $h($postedPkgName) ?>">
                    <input type="hidden" name="package_price" id="upHiddenPkgPrice" value="<?= $h($postedPkgPrice) ?>">
                    <input type="hidden" name="payment_method" value="PipraPay">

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
                        <label for="upCustomerAddress">Shipping / Billing Address</label>
                        <textarea id="upCustomerAddress" name="customer_address" rows="2" placeholder="Full address details..." required><?= $h($sessionAddress) ?></textarea>
                    </div>

                    <div class="up-section-title" style="margin-top: 18px;">Project Details</div>

                    <div class="up-form-row">
                        <div class="up-field">
                            <label for="upProjectTitle">Project Title</label>
                            <input type="text" id="upProjectTitle" name="project_title" value="<?= $h($postedProjectTitle) ?>" placeholder="e.g. Company Website Redesign">
                        </div>
                        <div class="up-field">
                            <label for="upProjectDeadline">Expected Deadline</label>
                            <input type="date" id="upProjectDeadline" name="project_deadline" value="<?= $h($postedProjectDeadline) ?>">
                        </div>
                    </div>

                    <div class="up-field">
                        <label for="upOrderDetails">Project Requirements / Brief <span style="color:#f87171;">*</span></label>
                        <textarea id="upOrderDetails" name="order_details" rows="4" placeholder="Describe your project goals, features, pages, branding, content and anything else our team needs to know..." required><?= $h($postedOrderDetails) ?></textarea>
                    </div>

                    <div class="up-field">
                        <label for="upReferenceLinks">Reference Links</label>
                        <textarea id="upReferenceLinks" name="reference_links" rows="2" placeholder="Paste reference URLs, competitor sites or design inspiration (one per line)..."><?= $h($postedReferenceLinks) ?></textarea>
                    </div>

                    <?php if ($ppEnabled): ?>
                        <div class="up-payment-box">
                            <i class="fas fa-lock"></i>
                            <div>
                                <strong>Secure Online Payment (PipraPay)</strong>
                                <span>Payment is required to confirm your order. Pay securely with bKash, Nagad, Rocket or Card — you will be redirected to the payment gateway after submitting.</span>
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

                    <button type="submit" class="up-btn" style="width: 100%; padding: 13px; <?= $ppEnabled ? '' : 'opacity:.5;cursor:not-allowed;' ?>" <?= $ppEnabled ? '' : 'disabled' ?>>
                        <?= $ppEnabled ? 'Pay Now &amp; Confirm Order' : 'Payment Unavailable' ?> <i class="fas fa-check"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>

    <form id="upDirectOrderForm" method="POST" action="<?= $h($serviceAction) ?>" style="display:none;">
        <input type="hidden" name="place_order" value="1">
        <input type="hidden" name="package_name" id="upDirectPkgName" value="">
        <input type="hidden" name="package_price" id="upDirectPkgPrice" value="">
        <?php if ($ppEnabled): ?>
            <input type="hidden" name="payment_method" value="PipraPay">
        <?php endif ?>
    </form>

    <script>
    (function() {
        var modal = document.getElementById('upOrderModal');
        var closeBtn = document.getElementById('upOrderModalClose');
        if (!modal) return;

        var profileComplete = <?= $profileComplete ? 'true' : 'false' ?>;
        var ppEnabled = <?= $ppEnabled ? 'true' : 'false' ?>;
        var directForm = document.getElementById('upDirectOrderForm');

        function openOrderModal(name, price) {
            document.getElementById('upModalPkgName').textContent = name;
            document.getElementById('upModalPkgPrice').textContent = '৳' + Number(price).toLocaleString();
            document.getElementById('upHiddenPkgName').value = name;
            document.getElementById('upHiddenPkgPrice').value = price;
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
                var name = btn.dataset.pkgName || '';
                var price = btn.dataset.pkgPrice || '0';
                openOrderModal(name, price);
            });
        });

        // Package tabs
        var tabs = Array.prototype.slice.call(document.querySelectorAll('.up-pkg-tab'));
        var panels = Array.prototype.slice.call(document.querySelectorAll('.up-pkg-panel'));
        tabs.forEach(function(tab) {
            tab.addEventListener('click', function() {
                var idx = tab.getAttribute('data-pkg-tab');
                tabs.forEach(function(t) { t.classList.remove('active'); });
                panels.forEach(function(p) { p.classList.remove('active'); });
                tab.classList.add('active');
                var panel = document.querySelector('.up-pkg-panel[data-pkg-panel="' + idx + '"]');
                if (panel) panel.classList.add('active');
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
        openOrderModal(
            <?= json_encode($postedPkgName !== '' ? $postedPkgName : '-') ?>,
            <?= json_encode($postedPkgPrice !== '' && is_numeric($postedPkgPrice) ? $postedPkgPrice : '0') ?>
        );
        <?php endif ?>
    })();
    </script>
    <script src="<?= asset_url('assets/js/gallery-lightbox.js') ?>"></script>
<?php endif ?>
