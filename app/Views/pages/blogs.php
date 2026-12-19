<?php
/**
 * Blogs listing page — Editorial Feed.
 *
 * @var array $blogs
 * @var array $categories
 * @var int|null $category_id
 * @var array $categoryCounts
 * @var int $totalBlogs
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');

$categoryCounts = $categoryCounts ?? [];
$totalBlogs = $totalBlogs ?? count($blogs);
$totalCategories = count($categories);

$activeCategory = null;
if ($category_id) {
    foreach ($categories as $cat) {
        if ((int) $cat['id'] === (int) $category_id) {
            $activeCategory = $cat;
            break;
        }
    }
}

$makeExcerpt = static function (array $blog, int $limit = 170): string {
    $text = trim(strip_tags((string) ($blog['excerpt'] ?? '')));
    if ($text === '') {
        $text = trim(strip_tags((string) ($blog['content'] ?? '')));
    }
    $text = trim((string) preg_replace('/\s+/', ' ', $text));
    if ($text === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        if (mb_strlen($text) > $limit) {
            return rtrim(mb_substr($text, 0, $limit)) . '…';
        }
        return $text;
    }
    if (strlen($text) > $limit) {
        return rtrim(substr($text, 0, $limit)) . '…';
    }
    return $text;
};

$formatDate = static function (array $blog): string {
    $ts = ! empty($blog['created_at']) ? strtotime((string) $blog['created_at']) : false;
    return $ts ? date('M d, Y', $ts) : '';
};

$blogUrl = static fn (array $blog): string => site_url('pages/blog/' . ($blog['slug'] ?? ''));
$blogsUrl = site_url('pages/blogs');

$featured = $blogs[0] ?? null;
$restBlogs = array_slice($blogs, 1);
$visibleCount = count($blogs);
?>

<div class="blg-page">
    <section class="blg-hero">
        <div class="container">
            <span class="blg-hero-pill"><i class="fas fa-feather-pointed"></i> Stories &amp; Innovations</span>
            <h1 class="blg-hero-title">Editorial <span>Feed</span></h1>
            <p class="blg-hero-sub">
                Deep dives, product updates and practical guides from the <?= $h($siteName) ?> team — curated across <?= $totalCategories ?> topic<?= $totalCategories === 1 ? '' : 's' ?>.
            </p>
            <div class="blg-hero-stats" aria-label="Blog statistics">
                <div class="blg-hero-stat">
                    <strong><?= (int) $totalBlogs ?></strong>
                    <span>Articles</span>
                </div>
                <span class="blg-hero-stat-sep" aria-hidden="true"></span>
                <div class="blg-hero-stat">
                    <strong><?= (int) $totalCategories ?></strong>
                    <span>Categories</span>
                </div>
            </div>
        </div>
    </section>

    <div class="container blg-shell">
        <div class="blg-toolbar">
            <div class="blg-search">
                <i class="fas fa-search"></i>
                <input type="text" id="blgSearchInput" placeholder="Search articles, topics..." autocomplete="off" aria-label="Search articles">
                <button type="button" class="blg-search-clear" id="blgSearchClear" aria-label="Clear search" hidden>
                    <i class="fas fa-xmark"></i>
                </button>
            </div>

            <div class="blg-cats" role="navigation" aria-label="Blog categories">
                <a href="<?= $h($blogsUrl) ?>" class="blg-cat-pill <?= ! $category_id ? 'is-active' : '' ?>">
                    <i class="fas fa-layer-group"></i> All <span><?= (int) $totalBlogs ?></span>
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="<?= $h($blogsUrl . '?category=' . (int) $cat['id']) ?>" class="blg-cat-pill <?= (int) $category_id === (int) $cat['id'] ? 'is-active' : '' ?>">
                        <?= $h($cat['name']) ?> <span><?= (int) ($categoryCounts[(int) $cat['id']] ?? 0) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="blg-result-bar">
            <p id="blgResultCount">Showing <strong><?= (int) $visibleCount ?></strong> <?= $visibleCount === 1 ? 'article' : 'articles' ?></p>
            <?php if ($activeCategory): ?>
                <span class="blg-filter-note"><i class="fas fa-folder-open"></i> Category: <?= $h($activeCategory['name']) ?></span>
            <?php else: ?>
                <span class="blg-filter-note"><i class="fas fa-wand-magic-sparkles"></i> Fresh perspectives from our journal</span>
            <?php endif; ?>
        </div>

        <?php if (empty($blogs)): ?>
            <div class="blg-empty">
                <span class="blg-empty-icon"><i class="fas fa-feather"></i></span>
                <h2>No articles found</h2>
                <p>
                    <?php if ($activeCategory): ?>
                        There are no articles in “<?= $h($activeCategory['name']) ?>” yet. Explore other topics or check back soon.
                    <?php else: ?>
                        We are preparing new stories for you. Please check back soon for fresh articles and insights.
                    <?php endif; ?>
                </p>
                <?php if ($category_id): ?>
                    <a href="<?= $h($blogsUrl) ?>" class="blg-empty-btn"><i class="fas fa-arrow-left"></i> View all articles</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php if ($featured):
                $fImg = media_url($featured['featured_image'] ?? $featured['image'] ?? '');
                $fCat = trim((string) ($featured['category_name'] ?? '')) ?: 'Uncategorized';
                $fDate = $formatDate($featured);
                $fExcerpt = $makeExcerpt($featured, 230);
                $fUrl = $blogUrl($featured);
                $fSearch = strtolower(trim(($featured['title'] ?? '') . ' ' . $fCat . ' ' . $fExcerpt . ' ' . ($featured['slug'] ?? '')));
            ?>
            <article class="blg-featured blg-filter-item" data-search="<?= $h($fSearch) ?>">
                <a href="<?= $h($fUrl) ?>" class="blg-featured-media" aria-label="<?= $h($featured['title'] ?? '') ?>">
                    <?php if ($fImg !== ''): ?>
                        <img src="<?= $h($fImg) ?>" alt="<?= $h($featured['title'] ?? 'Featured article') ?>">
                    <?php else: ?>
                        <span class="blg-thumb-placeholder"><i class="fas fa-feather"></i></span>
                    <?php endif; ?>
                    <span class="blg-featured-badge"><i class="fas fa-star"></i> Featured</span>
                </a>
                <div class="blg-featured-body">
                    <div class="blg-meta">
                        <span class="blg-cat-tag"><i class="fas fa-folder"></i> <?= $h($fCat) ?></span>
                        <?php if ($fDate !== ''): ?>
                            <span class="blg-date"><i class="far fa-calendar"></i> <?= $h($fDate) ?></span>
                        <?php endif; ?>
                    </div>
                    <h2 class="blg-featured-title">
                        <a href="<?= $h($fUrl) ?>"><?= $h($featured['title'] ?? '') ?></a>
                    </h2>
                    <?php if ($fExcerpt !== ''): ?>
                        <p class="blg-featured-excerpt"><?= $h($fExcerpt) ?></p>
                    <?php endif; ?>
                    <a href="<?= $h($fUrl) ?>" class="blg-read-btn">
                        Read Article <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </article>
            <?php endif; ?>

            <?php if (! empty($restBlogs)): ?>
                <div class="blg-grid" id="blgGrid">
                    <?php foreach ($restBlogs as $blog):
                        $img = media_url($blog['featured_image'] ?? $blog['image'] ?? '');
                        $catName = trim((string) ($blog['category_name'] ?? '')) ?: 'Uncategorized';
                        $date = $formatDate($blog);
                        $excerpt = $makeExcerpt($blog, 170);
                        $url = $blogUrl($blog);
                        $search = strtolower(trim(($blog['title'] ?? '') . ' ' . $catName . ' ' . $excerpt . ' ' . ($blog['slug'] ?? '')));
                    ?>
                    <article class="blg-card blg-filter-item" data-search="<?= $h($search) ?>">
                        <a href="<?= $h($url) ?>" class="blg-card-media" aria-label="<?= $h($blog['title'] ?? '') ?>">
                            <?php if ($img !== ''): ?>
                                <img src="<?= $h($img) ?>" alt="<?= $h($blog['title'] ?? 'Article image') ?>" loading="lazy">
                            <?php else: ?>
                                <span class="blg-thumb-placeholder"><i class="fas fa-feather"></i></span>
                            <?php endif; ?>
                            <span class="blg-card-cat"><?= $h($catName) ?></span>
                        </a>
                        <div class="blg-card-body">
                            <div class="blg-meta">
                                <?php if ($date !== ''): ?>
                                    <span class="blg-date"><i class="far fa-calendar"></i> <?= $h($date) ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 class="blg-card-title">
                                <a href="<?= $h($url) ?>"><?= $h($blog['title'] ?? '') ?></a>
                            </h3>
                            <?php if ($excerpt !== ''): ?>
                                <p class="blg-card-excerpt"><?= $h($excerpt) ?></p>
                            <?php endif; ?>
                            <div class="blg-card-foot">
                                <a href="<?= $h($url) ?>" class="blg-read-link">
                                    Read Article <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <div class="blg-no-results" id="blgNoResults" hidden>
                <span class="blg-empty-icon"><i class="fas fa-magnifying-glass"></i></span>
                <h3>No matching articles</h3>
                <p>We couldn't find any articles matching your search. Try a different keyword or clear the search to see all stories.</p>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var input = document.getElementById('blgSearchInput');
    var clearBtn = document.getElementById('blgSearchClear');
    var items = Array.prototype.slice.call(document.querySelectorAll('.blg-filter-item'));
    var countEl = document.getElementById('blgResultCount');
    var noResults = document.getElementById('blgNoResults');
    var grid = document.getElementById('blgGrid');
    if (!input || !items.length) return;

    function applyFilter() {
        var q = (input.value || '').trim().toLowerCase();
        var visible = 0;
        var visibleGrid = 0;

        items.forEach(function (item) {
            var hay = item.getAttribute('data-search') || '';
            var show = q === '' || hay.indexOf(q) !== -1;
            item.style.display = show ? '' : 'none';
            if (show) {
                visible++;
                if (item.classList.contains('blg-card')) visibleGrid++;
            }
        });

        if (grid) {
            grid.style.display = visibleGrid > 0 ? '' : 'none';
        }
        if (countEl) {
            countEl.innerHTML = 'Showing <strong>' + visible + '</strong> ' + (visible === 1 ? 'article' : 'articles');
        }
        if (noResults) {
            noResults.hidden = visible !== 0;
        }
        if (clearBtn) {
            clearBtn.hidden = q === '';
        }
    }

    input.addEventListener('input', applyFilter);
    if (clearBtn) {
        clearBtn.addEventListener('click', function () {
            input.value = '';
            applyFilter();
            input.focus();
        });
    }
})();
</script>
