<?php
/**
 * Blogs listing page - ported 1:1 from legacy pages/blogs.php.
 *
 * @var array $blogs
 * @var array $categories
 * @var int|null $category_id
 */
?>
<style>
@import url('https://fonts.googleapis.com/css2?family=Outfit:wght@800;900&display=swap');

.blogs-hero {
    padding: 180px 0 100px;
    background: radial-gradient(circle at 50% -20%, #1a1a1a 0%, #000 60%);
    text-align: center;
}

.blogs-title {
    font-family: 'Outfit', sans-serif;
    font-size: clamp(3rem, 10vw, 6rem);
    font-weight: 900;
    letter-spacing: -3px;
    text-transform: uppercase;
    margin-bottom: 2rem;
    background: linear-gradient(to bottom, #fff 40%, rgba(255, 255, 255, 0.2) 100%);
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;
}

.category-pill-container {
    display: flex;
    justify-content: center;
    gap: 15px;
    margin-bottom: 4rem;
    flex-wrap: wrap;
}

.cat-pill {
    padding: 10px 25px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 50px;
    color: rgba(255, 255, 255, 0.5);
    text-decoration: none;
    font-weight: 700;
    font-size: 0.8rem;
    text-transform: uppercase;
    letter-spacing: 1px;
    transition: all 0.3s ease;
}

.cat-pill:hover, .cat-pill.active {
    background: var(--primary);
    color: #fff;
    border-color: var(--primary);
    box-shadow: 0 10px 20px rgba(var(--primary-rgb), 0.3);
}

.blog-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 3rem;
    padding-bottom: 100px;
}

.blog-card {
    background: rgba(255, 255, 255, 0.02);
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 25px;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    display: flex;
    flex-direction: column;
}

.blog-card:hover {
    transform: translateY(-10px);
    background: rgba(255, 255, 255, 0.04);
    border-color: var(--primary);
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
}

.blog-image {
    height: 250px;
    background: #111;
    overflow: hidden;
    position: relative;
}

.blog-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s ease;
}

.blog-card:hover .blog-image img {
    transform: scale(1.1);
}

.blog-content {
    padding: 2.5rem;
    display: flex;
    flex-direction: column;
    flex-grow: 1;
}

.blog-meta {
    font-size: 0.75rem;
    text-transform: uppercase;
    letter-spacing: 2px;
    font-weight: 800;
    color: var(--primary);
    margin-bottom: 1rem;
    display: flex;
    justify-content: space-between;
}

.blog-card h3 {
    font-size: 1.6rem;
    font-weight: 800;
    line-height: 1.3;
    margin-bottom: 1.5rem;
    color: #fff;
}

.blog-card p {
    color: rgba(255, 255, 255, 0.4);
    line-height: 1.8;
    margin-bottom: 2rem;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.read-more {
    margin-top: auto;
    color: #fff;
    text-decoration: none;
    font-weight: 800;
    font-size: 0.85rem;
    display: flex;
    align-items: center;
    gap: 10px;
    text-transform: uppercase;
    letter-spacing: 1px;
}

.read-more i {
    font-size: 0.8rem;
    transition: transform 0.3s ease;
}

.blog-card:hover .read-more i {
    transform: translateX(5px);
}
</style>

<div class="blogs-hero">
    <div class="container">
        <h6 class="text-uppercase text-danger fw-bold mb-3" style="letter-spacing: 5px; font-size: 0.8rem;">Stories & Innovations</h6>
        <h1 class="blogs-title">EDITORIAL FEED</h1>
        
        <div class="category-pill-container">
            <a href="<?= site_url('pages/blogs') ?>" class="cat-pill <?php echo !$category_id ? 'active' : ''; ?>">All Mastery</a>
            <?php foreach ($categories as $cat): ?>
                <a href="?category=<?php echo $cat['id']; ?>" class="cat-pill <?php echo $category_id == $cat['id'] ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat['name']); ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<div class="container">
    <div class="blog-grid">
        <?php if (empty($blogs)): ?>
            <div class="text-center py-5 w-100" style="grid-column: 1 / -1;">
                <h3 class="opacity-20 text-uppercase" style="letter-spacing: 5px;">No fragments found</h3>
            </div>
        <?php else: ?>
            <?php foreach ($blogs as $blog): ?>
            <div class="blog-card reveal">
                <div class="blog-image">
                    <?php if (! empty($blog['featured_image']) || ! empty($blog['image'])): ?>
                        <img src="<?= esc(media_url($blog['featured_image'] ?? $blog['image'] ?? ''), 'attr') ?>" alt="Post Image">
                    <?php else: ?>
                        <div class="d-flex align-items-center justify-content-center h-100 opacity-10"><i class="fas fa-feather fa-4x"></i></div>
                    <?php endif; ?>
                </div>
                <div class="blog-content">
                    <div class="blog-meta">
                        <span><?= esc($blog['category_name'] ?? 'Uncategorized') ?></span>
                        <span class="opacity-50"><?php echo date('M d, Y', strtotime($blog['created_at'])); ?></span>
                    </div>
                    <h3><?php echo htmlspecialchars($blog['title']); ?></h3>
                    <p><?= esc(strip_tags((string) ($blog['content'] ?? ''))) ?></p>
                    <a href="<?= site_url('pages/blog/' . $blog['slug']) ?>" class="read-more">
                        Decipher Post <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
