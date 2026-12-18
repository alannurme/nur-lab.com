<?php
/**
 * Dynamic page - ported 1:1 from legacy pages/dynamic.php.
 *
 * @var array $page
 */
?>
<main class="dynamic-page-wrap">
    <!-- Breadcrumbs / Hero Minimal -->
    <section class="page-hero">
        <div class="container">
            <div class="hero-content reveal">
                <span class="category-tag">Experience</span>
                <h1 class="glitch-text" data-text="<?php echo htmlspecialchars($page['title']); ?>">
                    <?php echo htmlspecialchars($page['title']); ?>
                </h1>
                <div class="breadcrumb">
                    <a href="<?= site_url('/') ?>">Home</a>
                    <i class="fas fa-chevron-right"></i>
                    <span><?php echo htmlspecialchars($page['title']); ?></span>
                </div>
            </div>
        </div>
        <div class="hero-bg-accent"></div>
    </section>

    <!-- Page Content -->
    <section class="content-section">
        <div class="container">
            <div class="glass-card content-card reveal">
                <div class="dynamic-content">
                    <?php echo $page['content']; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<style>
.dynamic-page-wrap { padding-top: 100px; min-height: 80vh; }

.page-hero {
    padding: 80px 0;
    position: relative;
    overflow: hidden;
    text-align: center;
}

.hero-content { position: relative; z-index: 2; }
.category-tag {
    display: inline-block;
    padding: 6px 20px;
    background: rgba(220, 38, 38, 0.1);
    color: var(--accent-red);
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 2px;
    margin-bottom: 20px;
    border: 1px solid rgba(220, 38, 38, 0.2);
}

.breadcrumb {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 15px;
    margin-top: 30px;
    color: rgba(255,255,255,0.4);
    font-size: 0.9rem;
}
.breadcrumb a { color: #fff; text-decoration: none; transition: 0.3s; }
.breadcrumb a:hover { color: var(--accent-red); }

.hero-bg-accent {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, rgba(220,38,38,0.05) 0%, transparent 70%);
    z-index: 1;
    pointer-events: none;
}

.content-section { padding-bottom: 100px; }
.content-card {
    padding: 60px;
    border-radius: 40px;
    max-width: 1000px;
    margin: 0 auto;
}

.dynamic-content {
    color: rgba(255,255,255,0.8);
    line-height: 1.8;
    font-size: 1.1rem;
}

.dynamic-content h1, .dynamic-content h2, .dynamic-content h3 {
    color: #fff;
    margin: 40px 0 20px;
}

.dynamic-content p { margin-bottom: 25px; }

.dynamic-content img {
    max-width: 100%;
    height: auto;
    border-radius: 20px;
    margin: 30px 0;
}
</style>
