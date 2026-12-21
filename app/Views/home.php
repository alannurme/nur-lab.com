<?php
/**
 * Homepage view - ported 1:1 from legacy index.php.
 *
 * @var array $heroSlides
 * @var array $services
 * @var array $recentBlogs
 * @var array $homeTeamMembers
 * @var array $homeTestimonials
 * @var array $homeTools
 */
?>
<!-- Swiper bundle CSS & JS -->
<link rel="preload" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
<noscript><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css"></noscript>
<style>
.heroSwiperV7:not(.swiper-initialized) { overflow: hidden; }
.heroSwiperV7:not(.swiper-initialized) .swiper-slide:not(:first-child) { display: none; }
</style>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js" defer></script>

<section class="hero-v7">
    <div class="v7-aurora-wrapper">
        <div class="v7-aurora-blob v7-blob-1"></div>
        <div class="v7-aurora-blob v7-blob-2"></div>
        <div class="v7-aurora-blob v7-blob-3"></div>
        <div class="v7-aurora-grid"></div>
    </div>

    <div class="v7-crystals">
        <div class="v7-crystal crystal-1"></div>
        <div class="v7-crystal crystal-2"></div>
        <div class="v7-crystal crystal-3"></div>
    </div>

    <div class="swiper heroSwiperV7">
        <div class="swiper-wrapper">
            <?php foreach ($heroSlides as $slide): ?>
                <div class="swiper-slide">
                    <div class="container hero-container-v7">
                        <div class="hero-content-v7">
                            <div class="v7-tagline-glass">
                                <span class="v7-dot" style="background: <?= esc($slide['accent_color'] ?: '#3b82f6', 'attr') ?>; box-shadow: 0 0 10px <?= esc($slide['accent_color'] ?: '#3b82f6', 'attr') ?>;"></span>
                                <span class="v7-tag-text"><?= esc($slide['tagline'] ?: 'CORE INNOVATION') ?></span>
                            </div>

                            <h1 class="v7-title">
                                <span class="v7-reveal-wrapper">
                                    <span class="v7-word-highlight"><?= esc($slide['title_highlight'] ?? '') ?></span>
                                </span>
                                <span class="v7-reveal-wrapper">
                                    <span class="v7-word-gradient" style="--accent-color: <?= esc($slide['accent_color'] ?: '#00f2ff', 'attr') ?>"><?= esc($slide['title_gradient'] ?? '') ?></span>
                                </span>
                            </h1>

                            <p class="v7-subtitle"><?= esc($slide['subtitle'] ?? '') ?></p>

                            <div class="v7-cta-group">
                                <?php
                                $btn1Url = trim((string) ($slide['btn1_url'] ?? '#'));
                                if ($btn1Url !== '' && $btn1Url !== '#' && ! preg_match('#^(https?:)?//#i', $btn1Url)) {
                                    $btn1Url = site_url(preg_replace('#\.php$#', '', ltrim($btn1Url, '/')));
                                }
                                ?>
                                <a href="<?= esc($btn1Url, 'attr') ?>" class="v7-btn-premium">
                                    <span class="btn-text"><?= esc($slide['btn1_text'] ?: 'EXPLORE SOLUTIONS') ?></span>
                                    <span class="btn-icon"><i class="fas fa-arrow-right"></i></span>
                                    <div class="btn-aura"></div>
                                </a>
                                <?php if (! empty($slide['btn2_text'])): ?>
                                    <a href="<?= esc($slide['btn2_url'] ?? '#', 'attr') ?>" class="v7-btn-secondary">
                                        <span><?= esc($slide['btn2_text']) ?></span>
                                    </a>
                                <?php endif ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>

        <div class="v7-controls">
            <div class="v7-pagination"></div>
            <div class="v7-nav-group">
                <button class="v7-nav-btn v7-prev" type="button" aria-label="Previous slide"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
                <button class="v7-nav-btn v7-next" type="button" aria-label="Next slide"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const isMobile = window.innerWidth < 768;

        if (typeof Swiper !== 'undefined') {
            new Swiper('.heroSwiperV7', {
                loop: true,
                speed: isMobile ? 600 : 1200,
                autoplay: {
                    delay: 6000,
                    disableOnInteraction: false,
                },
                keyboard: { enabled: true },
                pagination: {
                    el: '.v7-pagination',
                    clickable: true,
                    renderBullet: function (index, className) {
                        return '<span class="' + className + '">0' + (index + 1) + '</span>';
                    },
                },
                navigation: {
                    nextEl: '.v7-next',
                    prevEl: '.v7-prev',
                },
            });
        }

        if (!isMobile && typeof gsap !== 'undefined') {
            let ticking = false;
            document.addEventListener('mousemove', (e) => {
                if (ticking) return;
                ticking = true;
                requestAnimationFrame(() => {
                    const x = (e.clientX / window.innerWidth - 0.5) * 30;
                    const y = (e.clientY / window.innerHeight - 0.5) * 30;
                    gsap.to('.v7-crystals', { x: x, y: y, duration: 1.6, ease: 'power2.out', overwrite: 'auto' });
                    gsap.to('.v7-aurora-blob', { x: -x * 0.5, y: -y * 0.5, duration: 2.2, ease: 'power1.out', overwrite: 'auto' });
                    ticking = false;
                });
            }, { passive: true });
        }
    });
    </script>
</section>

<!-- Stats Grid -->
<section class="stats-section reveal">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-item">
                <span class="stat-number">500+</span>
                <span class="stat-label">Projects Built</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">250+</span>
                <span class="stat-label">Happy Clients</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">15+</span>
                <span class="stat-label">Expert Engineers</span>
            </div>
            <div class="stat-item">
                <span class="stat-number">10+</span>
                <span class="stat-label">Global Awards</span>
            </div>
        </div>
    </div>
</section>

<!-- Services Grid -->
<section class="services-section">
    <div class="container">
        <div class="section-header reveal">
            <h2 class="title-premium">Our Core <span class="text-gradient">Services</span></h2>
            <p class="subtitle-premium">Specialized solutions crafted with precision and creativity.</p>
        </div>

        <?php if (! empty($services)): ?>
        <div class="svc-gig-grid home-services-grid">
            <?php foreach ($services as $service):
                $isExt  = ! empty($service['external_url']);
                $link   = $isExt ? (string) $service['external_url'] : site_url('service/' . ($service['slug'] ?: $service['id']));
                $target = $isExt ? ' target="_blank" rel="noopener"' : '';
                $img    = ! empty($service['image']) ? media_url($service['image']) : 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';
                $catName = trim((string) ($service['category'] ?? '')) ?: 'Other Services';

                $packages = ! empty($service['packages']) ? json_decode((string) $service['packages'], true) : [];
                if (! is_array($packages)) {
                    $packages = [];
                }

                $minPrice    = null;
                $minDelivery = null;
                foreach ($packages as $pkg) {
                    if (isset($pkg['price']) && is_numeric($pkg['price'])) {
                        $p = (float) $pkg['price'];
                        if ($minPrice === null || $p < $minPrice) {
                            $minPrice = $p;
                        }
                    }
                    if (! empty($pkg['delivery']) && (int) $pkg['delivery'] > 0) {
                        $d = (int) $pkg['delivery'];
                        if ($minDelivery === null || $d < $minDelivery) {
                            $minDelivery = $d;
                        }
                    }
                }
                if ($minPrice === null && ! empty($service['price']) && (float) $service['price'] > 0) {
                    $minPrice = (float) $service['price'];
                }

                if ($isExt) {
                    $priceLabel   = 'External Resource';
                    $priceDisplay = 'Visit Site';
                } else {
                    $priceLabel   = 'From';
                    $priceDisplay = $minPrice !== null ? '৳' . number_format($minPrice) : 'Free';
                }
            ?>
            <div class="svc-gig-card reveal">
                <a href="<?= esc($link, 'attr') ?>"<?= $target ?> class="svc-gig-thumb">
                    <img src="<?= esc($img, 'attr') ?>" alt="<?= esc($service['title'], 'attr') ?>" width="400" height="250" loading="lazy" decoding="async">
                    <span class="svc-gig-cat-badge"><?= esc($catName) ?></span>
                </a>

                <div class="svc-gig-body">
                    <div class="svc-gig-seller">
                        <span class="svc-gig-avatar"><img src="<?= esc(media_url(setting('site_avatar', 'assets/images/site-avatar.png')), 'attr') ?>" alt="<?= esc(setting('site_name', 'NUR LAB'), 'attr') ?>" width="24" height="24" loading="lazy" decoding="async"></span>
                        <span class="svc-gig-seller-name"><?= esc(setting('site_name', 'NUR LAB')) ?></span>
                        <span class="svc-gig-level">Pro</span>
                    </div>

                    <a href="<?= esc($link, 'attr') ?>"<?= $target ?> class="svc-gig-title"><?= esc($service['title']) ?></a>
                    <p class="svc-gig-desc"><?= esc($service['short_description'] ?: ($service['description'] ?? '')) ?></p>

                    <div class="svc-gig-footer">
                        <div class="svc-gig-price">
                            <span><?= esc($priceLabel) ?></span>
                            <strong><?= esc($priceDisplay) ?></strong>
                        </div>
                        <div class="svc-gig-delivery">
                            <?php if ($isExt): ?>
                                <i class="fas fa-external-link-alt"></i> External Link
                            <?php elseif ($minDelivery !== null): ?>
                                <i class="fas fa-clock"></i> <?= (int) $minDelivery ?> Days Delivery
                            <?php else: ?>
                                <i class="fas fa-bolt"></i> Fast Delivery
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach ?>
        </div>
        <?php else: ?>
            <p style="text-align: center; color: var(--text-muted);">No services available right now.</p>
        <?php endif ?>

        <div style="text-align: center; margin-top: 4rem;" class="reveal">
            <a href="<?= site_url('services') ?>" class="v7-btn-premium">
                <span class="btn-text">VIEW ALL SERVICES</span>
                <span class="btn-icon"><i class="fas fa-th-large"></i></span>
                <div class="btn-aura"></div>
            </a>
        </div>
    </div>
</section>

<!-- Resources Grid -->
<section class="services-section" style="padding-top: 0;">
    <div class="container">
        <div class="section-header reveal">
            <h2 class="title-premium">Premium <span class="text-gradient">Resources</span></h2>
            <p class="subtitle-premium">Ready-to-use digital products, scripts and templates — with optional license keys.</p>
        </div>

        <?php if (! empty($homeResources)): ?>
        <div class="svc-gig-grid home-resources-grid">
            <?php foreach ($homeResources as $resource):
                $rLink  = site_url('resource/' . ($resource['slug'] ?: $resource['id']));
                $rImg   = ! empty($resource['image']) ? media_url($resource['image']) : 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';
                $rCat   = trim((string) ($resource['category'] ?? '')) ?: 'General';
                $rPrice = (float) ($resource['price'] ?? 0);
                $rLic   = (int) ($resource['license_enabled'] ?? 0) === 1;
            ?>
            <div class="svc-gig-card reveal">
                <a href="<?= esc($rLink, 'attr') ?>" class="svc-gig-thumb">
                    <img src="<?= esc($rImg, 'attr') ?>" alt="<?= esc($resource['title'], 'attr') ?>" width="400" height="250" loading="lazy" decoding="async">
                    <span class="svc-gig-cat-badge"><?= esc($rCat) ?></span>
                </a>

                <div class="svc-gig-body">
                    <div class="svc-gig-seller">
                        <span class="svc-gig-avatar"><img src="<?= esc(media_url(setting('site_avatar', 'assets/images/site-avatar.png')), 'attr') ?>" alt="<?= esc(setting('site_name', 'NUR LAB'), 'attr') ?>" width="24" height="24" loading="lazy" decoding="async"></span>
                        <span class="svc-gig-seller-name"><?= esc(setting('site_name', 'NUR LAB')) ?></span>
                        <span class="svc-gig-level">Pro</span>
                    </div>

                    <a href="<?= esc($rLink, 'attr') ?>" class="svc-gig-title"><?= esc($resource['title']) ?></a>
                    <p class="svc-gig-desc"><?= esc($resource['short_description'] ?: ($resource['description'] ?? '')) ?></p>

                    <div class="svc-gig-footer">
                        <div class="svc-gig-price">
                            <span>Price</span>
                            <strong><?= $rPrice > 0 ? '৳' . number_format($rPrice) : 'Free' ?></strong>
                        </div>
                        <div class="svc-gig-delivery">
                            <?php if ($rLic): ?>
                                <i class="fas fa-key"></i> License Included
                            <?php else: ?>
                                <i class="fas fa-lock-open"></i> No License
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach ?>
        </div>
        <?php else: ?>
        <div class="svc-empty-card">
            <i class="fas fa-cubes"></i>
            <p>New premium resources are coming soon.<br>Visit the resources page to see everything available.</p>
        </div>
        <?php endif ?>

        <div style="text-align: center; margin-top: 4rem;" class="reveal">
            <a href="<?= site_url('resources') ?>" class="v7-btn-premium">
                <span class="btn-text">VIEW ALL RESOURCES</span>
                <span class="btn-icon"><i class="fas fa-cubes"></i></span>
                <div class="btn-aura"></div>
            </a>
        </div>
    </div>
</section>

<?php if (! empty($homeSaasServices)): ?>
<!-- SaaS Services Section -->
<section class="home-saas-section saas-service-page reveal" style="padding: 0 0 4rem;">
    <div class="container">
        <div class="section-header">
            <h2 class="title-premium">Our <span class="text-gradient">SaaS Products</span></h2>
            <p class="subtitle-premium">Ready-to-use SaaS solutions for your business. Click any product to open its website.</p>
        </div>

        <div class="saas-home-grid">
            <?php foreach ($homeSaasServices as $saasItem):
                $saasUrl = trim((string) ($saasItem['website_url'] ?? ''));
                if ($saasUrl === '') {
                    continue;
                }
                $saasImage = trim((string) ($saasItem['image'] ?? ''));
                $saasIcon  = trim((string) ($saasItem['icon'] ?? '')) ?: 'fas fa-rocket';
                if (! str_contains($saasIcon, 'fas ') && ! str_contains($saasIcon, 'fab ') && ! str_contains($saasIcon, 'far ')) {
                    $saasIcon = 'fas ' . $saasIcon;
                }
                $saasPlan = trim((string) ($saasItem['price_label'] ?? ''));
                $saasDesc = trim((string) ($saasItem['short_description'] ?? ''));
                if ($saasDesc === '') {
                    $saasDesc = 'External SaaS service. Click to open the website.';
                }
                $saasCat = trim((string) ($saasItem['category'] ?? '')) ?: 'SaaS Service';
            ?>
            <div class="saas-home-col">
                <div class="service-card-home reveal">
                    <div class="card-thumb-home">
                        <span class="card-badge-home"><?= esc($saasCat) ?></span>
                        <a href="<?= esc($saasUrl, 'attr') ?>" target="_blank" rel="noopener" class="sw-thumb-link" title="Open <?= esc($saasItem['title'] ?? '', 'attr') ?>">
                            <?php if ($saasImage !== ''): ?>
                                <img src="<?= esc(media_url($saasImage), 'attr') ?>" alt="<?= esc($saasItem['title'] ?? '', 'attr') ?>" width="400" height="250" loading="lazy" decoding="async">
                            <?php else: ?>
                                <span class="sw-thumb-placeholder"><i class="<?= esc($saasIcon, 'attr') ?>"></i></span>
                            <?php endif ?>
                        </a>
                    </div>

                    <div class="card-body-home">
                        <h3 class="card-title-home">
                            <a href="<?= esc($saasUrl, 'attr') ?>" target="_blank" rel="noopener" class="sw-card-title-link"><?= esc($saasItem['title'] ?? '') ?></a>
                        </h3>
                        <p class="card-desc-home"><?= esc($saasDesc) ?></p>

                        <div class="card-footer-home">
                            <?php if ($saasPlan !== ''): ?>
                                <span class="sw-plan-pill"><i class="fas fa-tag"></i> <?= esc($saasPlan) ?></span>
                            <?php else: ?>
                                <span class="sw-plan-pill"><i class="fas fa-globe"></i> External SaaS Service</span>
                            <?php endif ?>
                            <a href="<?= esc($saasUrl, 'attr') ?>" target="_blank" rel="noopener" class="sw-visit-btn">
                                Visit Website <i class="fas fa-external-link-alt"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach ?>
        </div>

        <div style="text-align: center; margin-top: 3rem;" class="reveal">
            <a href="<?= site_url('saas-service') ?>" class="v7-btn-premium">
                <span class="btn-text">VIEW ALL SAAS SERVICES</span>
                <span class="btn-icon"><i class="fas fa-th-large"></i></span>
                <div class="btn-aura"></div>
            </a>
        </div>
    </div>
</section>
<?php endif ?>

<!-- Process Section -->
<section class="process-section reveal">
    <div class="container">
        <div class="section-header">
            <h2 class="title-premium">Our <span class="text-gradient">Creation Process</span></h2>
            <p class="subtitle-premium">How we bring your boldest ideas to life.</p>
        </div>

        <div class="process-timeline">
            <div class="process-step">
                <div class="step-num">01</div>
                <div class="step-content">
                    <h3>Discovery</h3>
                    <p>Deep dive into your business goals and user needs.</p>
                </div>
            </div>
            <div class="process-line"></div>
            <div class="process-step">
                <div class="step-num">02</div>
                <div class="step-content">
                    <h3>3D Blueprint</h3>
                    <p>Crafting the structural and visual foundations.</p>
                </div>
            </div>
            <div class="process-line"></div>
            <div class="process-step">
                <div class="step-num">03</div>
                <div class="step-content">
                    <h3>Execution</h3>
                    <p>Full-scale development with iterative testing.</p>
                </div>
            </div>
            <div class="process-line"></div>
            <div class="process-step">
                <div class="step-num">04</div>
                <div class="step-content">
                    <h3>Ascension</h3>
                    <p>Deployment and continuous optimization.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php if ($homeTeamMembers !== []): ?>
<!-- Team Section -->
<section class="team-section reveal" style="padding: 100px 0; background: linear-gradient(180deg, rgba(10,10,15,1) 0%, rgba(15,15,25,1) 100%);">
    <div class="container">
        <div class="section-header text-center mb-5">
            <h2 class="title-premium">Meet Our <span class="text-gradient">Team</span></h2>
            <p class="subtitle-premium">The talented people behind our success</p>
        </div>

        <div class="row g-4 justify-content-center">
            <?php foreach ($homeTeamMembers as $member): ?>
            <div class="col-lg-3 col-md-6">
                <div class="team-card-hover">
                    <div class="team-content">
                        <?php if (! empty($member['photo'])): ?>
                            <img src="<?= esc(media_url($member['photo']), 'attr') ?>"
                                 alt="<?= esc($member['name'], 'attr') ?>"
                                 width="120" height="120" loading="lazy" decoding="async"
                                 style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; margin-bottom: 1.5rem; border: 3px solid var(--primary); box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);">
                        <?php else: ?>
                            <div style="width: 120px; height: 120px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 0 auto 1.5rem; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: white; font-weight: 700; border: 3px solid var(--primary); box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);">
                                <?= esc(strtoupper(substr($member['name'] ?: 'T', 0, 1))) ?>
                            </div>
                        <?php endif ?>
                        <h3 style="color: #ffffff; font-size: 1.25rem; margin-bottom: 0.5rem;"><?= esc($member['name'] ?: 'Team Member') ?></h3>
                        <p style="color: var(--primary); font-weight: 600; margin-bottom: 0.5rem;"><?= esc($member['designation'] ?: 'Staff') ?></p>
                        <?php if (! empty($member['department'])): ?>
                            <p style="color: #64748b; font-size: 0.85rem;"><?= esc($member['department']) ?></p>
                        <?php endif ?>

                        <div class="team-details">
                            <?php if (! empty($member['bio'])): ?>
                                <p style="color: #cbd5e1; font-size: 0.9rem; margin-bottom: 1rem; line-height: 1.6;"><?= esc($member['bio']) ?></p>
                            <?php endif ?>
                            <?php if (! empty($member['skills'])): ?>
                                <div style="margin-bottom: 1rem;">
                                    <?php foreach (array_slice(explode(',', (string) $member['skills']), 0, 3) as $skill): ?>
                                        <span style="display: inline-block; background: rgba(102, 126, 234, 0.2); color: #a5b4fc; padding: 0.2rem 0.6rem; border-radius: 15px; font-size: 0.75rem; margin: 0.2rem;"><?= esc(trim($skill)) ?></span>
                                    <?php endforeach ?>
                                </div>
                            <?php endif ?>
                        </div>

                        <div class="team-social">
                            <?php if (! empty($member['linkedin']) || ! empty($member['twitter']) || ! empty($member['facebook']) || ! empty($member['instagram'])): ?>
                                <div style="display: flex; gap: 0.5rem; justify-content: center;">
                                    <?php if (! empty($member['linkedin'])): ?><a href="<?= esc($member['linkedin'], 'attr') ?>" target="_blank" class="social-link"><i class="fab fa-linkedin"></i></a><?php endif ?>
                                    <?php if (! empty($member['twitter'])): ?><a href="<?= esc($member['twitter'], 'attr') ?>" target="_blank" class="social-link"><i class="fab fa-twitter"></i></a><?php endif ?>
                                    <?php if (! empty($member['facebook'])): ?><a href="<?= esc($member['facebook'], 'attr') ?>" target="_blank" class="social-link"><i class="fab fa-facebook"></i></a><?php endif ?>
                                    <?php if (! empty($member['instagram'])): ?><a href="<?= esc($member['instagram'], 'attr') ?>" target="_blank" class="social-link"><i class="fab fa-instagram"></i></a><?php endif ?>
                                </div>
                            <?php endif ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach ?>
        </div>

        <div class="text-center mt-5">
            <a href="<?= site_url('pages/team') ?>" class="btn btn-outline" style="border-radius: 50px; padding: 1rem 2rem;">
                View All Team <i class="fas fa-arrow-right ms-2"></i>
            </a>
        </div>
    </div>
</section>
<?php endif ?>

<?php if ($homeTestimonials !== []): ?>
<!-- Testimonials Section -->
<section class="testimonials-section reveal">
    <div class="container">
        <div class="section-header">
            <h2 class="title-premium">Voices of <span class="text-gradient">Success</span></h2>
            <p class="subtitle-premium">Hear from global leaders who scaled with our 3D solutions.</p>
        </div>

        <div class="testimonials-grid">
            <?php foreach ($homeTestimonials as $testimonial): ?>
            <div class="testimonial-card glass">
                <div class="quote-icon"><i class="fas fa-quote-left"></i></div>
                <p>"<?= esc($testimonial['quote'] ?? '') ?>"</p>
                <div class="testimonial-user">
                    <img src="<?= esc(! empty($testimonial['photo']) ? media_url($testimonial['photo']) : 'https://i.pravatar.cc/150?u=' . urlencode((string) $testimonial['name']), 'attr') ?>" alt="<?= esc($testimonial['name'], 'attr') ?>" loading="lazy">
                    <div>
                        <h4><?= esc($testimonial['name']) ?></h4>
                        <span><?= esc(($testimonial['position'] ?? '') . (! empty($testimonial['company']) ? ' at ' . $testimonial['company'] : '')) ?></span>
                    </div>
                </div>
            </div>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>

<!-- Innovative Tools Showcase -->
<section class="tools-showcase py-5 reveal" style="padding: 100px 0; background: rgba(5,5,5,0.6);">
    <div class="container">
        <div class="section-header text-center mb-5">
            <h2 class="title-premium">Innovative <span class="text-gradient">Tools</span></h2>
            <p class="subtitle-premium">Free web tools and utilities to simplify your digital workflow.</p>
        </div>

        <div class="home-tools-grid">
            <?php foreach ($homeTools as $tool):
                $isExternal = ! empty($tool['external_url']);
                $toolUrl    = $isExternal ? $tool['external_url'] : site_url('pages/tool/' . ($tool['slug'] ?: $tool['id']));
            ?>
            <div class="home-tool-col">
                <div class="service-card-home reveal">
                    <div class="card-thumb-home" style="height: 200px;">
                        <span class="card-badge-home">Tool</span>
                        <?php if (! empty($tool['image'])): ?>
                            <img src="<?= esc(media_url($tool['image']), 'attr') ?>" alt="<?= esc($tool['title'], 'attr') ?>">
                        <?php else: ?>
                            <div class="thumb-icon-placeholder" style="background: #161b22;">
                                <i class="<?= esc(fa_icon($tool['icon'] ?? '', 'fas fa-tools'), 'attr') ?>" style="font-size: 3rem;"></i>
                            </div>
                        <?php endif ?>
                    </div>

                    <div class="card-body-home" style="padding: 1.5rem;">
                        <h3 class="card-title-home" style="font-size: 1.25rem;"><?= esc($tool['title']) ?></h3>
                        <p class="card-desc-home" style="font-size: 0.875rem; color: #8b949e; -webkit-line-clamp: 2; margin-bottom: 1.5rem;"><?= esc($tool['short_description'] ?? 'Professional-grade digital tool.') ?></p>

                        <div class="card-footer-home" style="padding-top: 1rem;">
                            <span style="font-size: 0.75rem; color: #8b949e; font-weight: 600; text-transform: uppercase;">Direct Access</span>
                            <a href="<?= esc($toolUrl, 'attr') ?>"<?= $isExternal ? ' target="_blank" rel="noopener"' : '' ?> class="card-btn-home" style="width: 40px; height: 40px; border-radius: 10px;">
                                <i class="fas fa-external-link-alt" style="font-size: 0.8rem;"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach ?>
        </div>

        <div class="text-center mt-5">
            <a href="<?= site_url('pages/tools') ?>" class="btn btn-primary-premium">View All Tools <i class="fas fa-th-large ms-2"></i></a>
        </div>
    </div>
</section>

<!-- Blog Section -->
<section class="blog-section reveal">
    <div class="container">
        <div class="section-header">
            <h2 class="title-premium">Insights & <span class="text-gradient">News</span></h2>
            <p class="subtitle-premium">Latest updates from the digital frontier.</p>
        </div>

        <?php if ($recentBlogs !== []): ?>
            <div class="blog-grid">
                <?php foreach ($recentBlogs as $blog): ?>
                <div class="blog-card glass-card">
                    <div class="blog-image" style="background: url('<?= esc(! empty($blog['featured_image']) ? media_url($blog['featured_image']) : 'https://images.unsplash.com/photo-1550751827-4bd374c3f58b?auto=format&fit=crop&q=80&w=800', 'attr') ?>') center/cover;"></div>
                    <div class="blog-content">
                        <span class="blog-category">Update</span>
                        <h3 class="blog-title"><?= esc($blog['title']) ?></h3>
                        <p class="blog-excerpt"><?= esc(mb_substr(strip_tags((string) $blog['content']), 0, 100)) ?>...</p>
                        <a href="<?= site_url('pages/blog/' . ($blog['slug'] ?: $blog['id'])) ?>" class="blog-link">Read Article <i class="fas fa-arrow-right"></i></a>
                    </div>
                </div>
                <?php endforeach ?>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: var(--text-muted);">No recent updates available.</p>
        <?php endif ?>
    </div>
</section>

<!-- Newsletter / CTA -->
<section class="newsletter-section reveal">
    <div class="container">
        <div class="newsletter-card glass">
            <h2>Ready to transform your <span class="text-gradient">Digital Vision?</span></h2>
            <p>Join over 250+ companies already scaling with our technology.</p>
            <div class="newsletter-form">
                <input type="email" placeholder="Enter your email address" class="glass-input">
                <a href="<?= site_url('pages/contact') ?>" class="btn btn-primary-premium">Get Started</a>
            </div>
        </div>
    </div>
</section>
