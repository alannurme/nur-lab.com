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
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css">
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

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
                <button class="v7-nav-btn v7-prev"><i class="fas fa-chevron-left"></i></button>
                <button class="v7-nav-btn v7-next"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', () => {
        const isMobile = window.innerWidth < 768;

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

        if (!isMobile && typeof gsap !== 'undefined') {
            let mouseX = 0, mouseY = 0;
            document.addEventListener('mousemove', (e) => {
                mouseX = e.clientX;
                mouseY = e.clientY;
            });

            let lastTime = 0;
            gsap.ticker.add(() => {
                const now = Date.now();
                if (now - lastTime < 50) return;
                lastTime = now;
                const x = (mouseX / window.innerWidth - 0.5) * 30;
                const y = (mouseY / window.innerHeight - 0.5) * 30;
                gsap.to('.v7-crystals', { x: x, y: y, duration: 2, ease: 'power2.out' });
                gsap.to('.v7-aurora-blob', { x: -x * 0.5, y: -y * 0.5, duration: 3, ease: 'power1.out' });
            });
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

        <div class="services-grid">
            <?php foreach ($services as $service):
                $isExt  = ! empty($service['external_url']);
                $link   = $isExt ? $service['external_url'] : site_url('pages/service/' . ($service['slug'] ?: $service['id']));
                $target = $isExt ? ' target="_blank" rel="noopener"' : '';
                $img    = ! empty($service['image']) ? media_url($service['image']) : 'https://images.unsplash.com/photo-1460925895917-afdab827c52f?auto=format&fit=crop&q=80&w=800';

                $priceLabel   = 'Starts from';
                $priceDisplay = '';
                if ($isExt) {
                    $priceLabel   = 'External Link';
                    $priceDisplay = 'Check Price';
                } elseif (! empty($service['price']) && (float) $service['price'] > 0) {
                    $priceDisplay = '৳' . number_format((float) $service['price']);
                } else {
                    $packages = ! empty($service['packages']) ? json_decode((string) $service['packages'], true) : [];
                    if (! empty($packages)) {
                        $prices       = array_column($packages, 'price');
                        $priceDisplay = '৳' . number_format((float) min($prices));
                    } else {
                        $priceDisplay = 'Free';
                    }
                }
            ?>
            <div class="service-card-home reveal">
                <div class="card-thumb-home">
                    <span class="card-badge-home">Featured</span>
                    <a href="<?= esc($link, 'attr') ?>"<?= $target ?> style="display: block; width: 100%; height: 100%;">
                        <img src="<?= esc($img, 'attr') ?>" alt="<?= esc($service['title'], 'attr') ?>">
                    </a>
                </div>

                <div class="card-body-home">
                    <h3 class="card-title-home">
                        <a href="<?= esc($link, 'attr') ?>"<?= $target ?> style="color: inherit; text-decoration: none;">
                            <?= esc($service['title']) ?>
                        </a>
                    </h3>
                    <p class="card-desc-home"><?= esc($service['short_description'] ?? '') ?></p>

                    <div class="card-footer-home">
                        <div class="card-price-home">
                            <span class="price-label-home"><?= esc($priceLabel) ?></span>
                            <span class="price-value-home" style="<?= $isExt ? 'font-size: 1.2rem;' : '' ?>"><?= esc($priceDisplay) ?></span>
                        </div>
                        <a href="<?= esc($link, 'attr') ?>"<?= $target ?> class="card-btn-home" title="View Details">
                            <i class="fas fa-shopping-bag"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach ?>
        </div>

        <div style="text-align: center; margin-top: 4rem;" class="reveal">
            <a href="<?= site_url('pages/services') ?>" class="v7-btn-premium">
                <span class="btn-text">VIEW ALL SERVICES</span>
                <span class="btn-icon"><i class="fas fa-th-large"></i></span>
                <div class="btn-aura"></div>
            </a>
        </div>
    </div>
</section>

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

        <div class="row g-4 justify-content-center">
            <?php foreach ($homeTools as $tool):
                $isExternal = ! empty($tool['external_url']);
                $toolUrl    = $isExternal ? $tool['external_url'] : site_url('pages/tool/' . ($tool['slug'] ?: $tool['id']));
            ?>
            <div class="col-lg-4 col-md-6">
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
