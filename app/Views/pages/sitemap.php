<?php
/**
 * HTML sitemap - ported from legacy sitemap.php with dynamic data.
 *
 * @var array $services
 * @var array $tools
 * @var array $blogs
 * @var array $dynamicPages
 */
$linkStyle = "color: var(--text-muted); text-decoration: none; transition: color 0.3s;";
?>
<main class="container" style="padding: 160px 0 100px;">
    <div class="text-center mb-5">
        <h6 style="text-transform: uppercase; letter-spacing: 4px; color: var(--primary); font-weight: 700; font-size: 0.8rem; margin-bottom: 10px;">Navigation // Sitemap</h6>
        <h1 class="glitch-text" data-text="Site Directory" style="font-size: 3rem; font-weight: 800; color: #fff;">Site Directory</h1>
        <p class="text-muted mt-2" style="max-width: 600px; margin: 0 auto;">Direct navigation indexes for all dynamic pages, services, tools, and news blogs.</p>
    </div>

    <div class="row mt-5">
        <!-- Main Pages -->
        <div class="col-md-4 mb-4">
            <div class="glass" style="padding: 2.2rem; border-radius: 16px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.01); height: 100%;">
                <h3 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1.5rem;"><i class="fas fa-link me-2 text-primary"></i> Main Directory</h3>
                <ul class="list-unstyled" style="line-height: 2.4; font-size: 0.95rem;">
                    <li><a href="<?= site_url('/') ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> Home</a></li>
                    <li><a href="<?= site_url('pages/about') ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> About Us</a></li>
                    <li><a href="<?= site_url('services') ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> Services</a></li>
                    <li><a href="<?= site_url('pages/blogs') ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> Blogs &amp; Insights</a></li>
                    <li><a href="<?= site_url('pages/pricing') ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> Pricing Plans</a></li>
                    <li><a href="<?= site_url('pages/team') ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> Our Team</a></li>
                    <li><a href="<?= site_url('pages/tools') ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> Tools</a></li>
                    <li><a href="<?= site_url('pages/contact') ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> Contact</a></li>
                    <?php foreach ($dynamicPages as $dp): ?>
                    <li><a href="<?= site_url('pages/page/' . $dp['slug']) ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> <?= esc($dp['title']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <!-- Services -->
        <div class="col-md-4 mb-4">
            <div class="glass" style="padding: 2.2rem; border-radius: 16px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.01); height: 100%;">
                <h3 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1.5rem;"><i class="fas fa-cogs me-2 text-primary"></i> Services</h3>
                <ul class="list-unstyled" style="line-height: 2.4; font-size: 0.95rem;">
                    <?php if (empty($services)): ?>
                    <li style="color: var(--text-muted);">No services available.</li>
                    <?php else: ?>
                    <?php foreach ($services as $row): ?>
                    <li><a href="<?= site_url('service/' . ($row['slug'] ?: $row['id'])) ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-angle-right me-2 text-primary"></i> <?= esc($row['title']) ?></a></li>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>

        <!-- Tools & Blogs -->
        <div class="col-md-4 mb-4">
            <div class="glass" style="padding: 2.2rem; border-radius: 16px; border: 1px solid var(--glass-border); background: rgba(255,255,255,0.01); height: 100%;">
                <h3 style="font-size: 1.3rem; font-weight: 700; color: #fff; margin-bottom: 1.5rem;"><i class="fas fa-compass me-2 text-primary"></i> Explore More</h3>
                <ul class="list-unstyled" style="line-height: 2.4; font-size: 0.95rem;">
                    <?php if (empty($tools) && empty($blogs)): ?>
                    <li style="color: var(--text-muted);">No tools or blogs configured yet.</li>
                    <?php else: ?>
                    <?php foreach ($tools as $row): ?>
                    <li><a href="<?= ! empty($row['external_url']) ? esc($row['external_url'], 'attr') : site_url('pages/tool/' . $row['slug']) ?>" <?= ! empty($row['external_url']) ? 'target="_blank"' : '' ?> style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-screwdriver-wrench me-2 text-primary"></i> [Tool] <?= esc($row['title']) ?></a></li>
                    <?php endforeach; ?>
                    <?php foreach ($blogs as $row): ?>
                    <li><a href="<?= site_url('pages/blog/' . $row['slug']) ?>" style="<?= $linkStyle ?>" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--text-muted)'"><i class="fas fa-newspaper me-2 text-primary"></i> [Blog] <?= esc($row['title']) ?></a></li>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</main>