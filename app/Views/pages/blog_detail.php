<?php
/**
 * Single blog page - ported 1:1 from legacy pages/blog-single.php.
 *
 * @var array $blog
 */
?>
<style>
.single-blog-hero {
    padding: 180px 0 100px;
    background: radial-gradient(circle at 50% -20%, rgba(var(--primary-rgb), 0.1) 0%, #000 60%);
    position: relative;
}

.blog-meta-top {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-bottom: 2rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 2px;
    font-size: 0.8rem;
}

.blog-cat-label { color: var(--primary); }
.blog-date-label { color: rgba(255,255,255,0.4); }

.single-blog-title {
    font-family: 'Outfit', sans-serif;
    font-size: clamp(2.5rem, 8vw, 5rem);
    font-weight: 900;
    letter-spacing: -2px;
    text-align: center;
    max-width: 1000px;
    margin: 0 auto 4rem;
    line-height: 1.1;
    color: #fff;
}

.blog-featured-image {
    width: 100%;
    max-width: 1100px;
    height: 600px;
    margin: 0 auto 5rem;
    border-radius: 30px;
    overflow: hidden;
    border: 1px solid rgba(255,255,255,0.1);
    background: #111;
}

.blog-featured-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.blog-main-content {
    max-width: 800px;
    margin: 0 auto 100px;
    font-size: 1.15rem;
    line-height: 2;
    color: rgba(255, 255, 255, 0.7);
}

.blog-main-content h2, .blog-main-content h3 {
    color: #fff;
    margin: 3rem 0 1.5rem;
    font-weight: 800;
}

.blog-footer {
    border-top: 1px solid rgba(255,255,255,0.1);
    padding: 4rem 0;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.back-to-feed {
    color: #fff;
    text-decoration: none;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 1px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.back-to-feed:hover { color: var(--primary); }

@media (max-width: 768px) {
    .blog-featured-image { height: 350px; }
}

.download-section {
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 25px;
    padding: 3rem;
    text-align: center;
    margin: 4rem 0;
    backdrop-filter: blur(10px);
}

.download-btn-premium {
    display: inline-flex;
    align-items: center;
    gap: 15px;
    background: var(--primary);
    color: #fff;
    padding: 18px 45px;
    border-radius: 50px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 2px;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 20px 40px rgba(var(--primary-rgb), 0.3);
}

.download-btn-premium:hover {
    transform: translateY(-5px);
    box-shadow: 0 30px 60px rgba(var(--primary-rgb), 0.4);
    color: #fff;
}
</style>

<div class="single-blog-hero">
    <div class="container">
        <div class="blog-meta-top">
            <span class="blog-cat-label"><?= esc($blog['category_name'] ?? 'Uncategorized') ?></span>
            <span class="blog-date-label"><?php echo date('F d, Y', strtotime($blog['created_at'])); ?></span>
        </div>
        <h1 class="single-blog-title"><?php echo htmlspecialchars($blog['title']); ?></h1>
        
        <?php if (! empty($blog['featured_image']) || ! empty($blog['image'])): ?>
        <div class="blog-featured-image">
            <img src="<?= esc(media_url($blog['featured_image'] ?? $blog['image'] ?? ''), 'attr') ?>" alt="Featured Image">
        </div>
        <?php endif; ?>

        <div class="blog-main-content">
            <?php echo $blog['content']; ?>

            <?php if (!empty($blog['download_url'])): ?>
                <div class="download-section">
                    <h4 style="color: #fff; margin-bottom: 1.5rem; font-weight: 800; letter-spacing: 1px;">Ready to download the files?</h4>
                    <a href="<?php echo htmlspecialchars($blog['download_url']); ?>" target="_blank" class="download-btn-premium">
                        <i class="fas fa-cloud-download-alt"></i> Download Assets
                    </a>
                </div>
            <?php endif; ?>
            
            <div class="blog-footer">
                <a href="<?= site_url('pages/blogs') ?>" class="back-to-feed">
                    <i class="fas fa-arrow-left"></i> Return to Feed
                </a>
                
                <div class="share-btns d-flex gap-3">
                    <a href="#" class="btn-circle"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" class="btn-circle"><i class="fab fa-x-twitter"></i></a>
                    <a href="#" class="btn-circle"><i class="fas fa-link"></i></a>
                </div>
            </div>
        </div>
    </div>
</div>
