<?php
/**
 * Single blog post page — Editorial article view.
 *
 * @var array $blog
 * @var array $relatedBlogs
 */
$h = static fn ($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$siteName = (string) setting('site_name', 'NUR LAB');
$relatedBlogs = $relatedBlogs ?? [];

$title = (string) ($blog['title'] ?? '');
$categoryName = trim((string) ($blog['category_name'] ?? '')) ?: 'Uncategorized';
$categoryId = (int) ($blog['category_id'] ?? 0);

$createdTs = ! empty($blog['created_at']) ? strtotime((string) $blog['created_at']) : false;
$dateLong = $createdTs ? date('F d, Y', $createdTs) : '';

$featuredImg = media_url($blog['featured_image'] ?? $blog['image'] ?? '');

$plainText = trim(strip_tags((string) ($blog['content'] ?? '')));
$wordCount = $plainText === '' ? 0 : count(preg_split('/\s+/u', $plainText));
$readMinutes = max(1, (int) ceil($wordCount / 200));

$blogsUrl = site_url('pages/blogs');
$blogUrl = site_url('pages/blog/' . ($blog['slug'] ?? ''));
$categoryUrl = $categoryId > 0 ? $blogsUrl . '?category=' . $categoryId : $blogsUrl;

$shareLink = rawurlencode($blogUrl);
$shareTitle = rawurlencode($title);
$fbShare = 'https://www.facebook.com/sharer/sharer.php?u=' . $shareLink;
$xShare = 'https://twitter.com/intent/tweet?url=' . $shareLink . '&text=' . $shareTitle;
$waShare = 'https://wa.me/?text=' . rawurlencode($title . ' ' . $blogUrl);

$makeExcerpt = static function (array $item, int $limit = 120): string {
    $text = trim(strip_tags((string) ($item['excerpt'] ?? '')));
    if ($text === '') {
        $text = trim(strip_tags((string) ($item['content'] ?? '')));
    }
    $text = trim((string) preg_replace('/\s+/', ' ', $text));
    if ($text === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($text) > $limit ? rtrim(mb_substr($text, 0, $limit)) . '…' : $text;
    }
    return strlen($text) > $limit ? rtrim(substr($text, 0, $limit)) . '…' : $text;
};
?>

<div class="bld-page">
    <div class="bld-progress" aria-hidden="true"><span id="bldProgressBar"></span></div>

    <header class="bld-hero">
        <div class="container">
            <nav class="bld-crumbs" aria-label="Breadcrumb">
                <a href="<?= $h(site_url('/')) ?>"><i class="fas fa-house"></i> Home</a>
                <span class="bld-crumb-sep" aria-hidden="true"><i class="fas fa-chevron-right"></i></span>
                <a href="<?= $h($blogsUrl) ?>">Blogs</a>
                <span class="bld-crumb-sep" aria-hidden="true"><i class="fas fa-chevron-right"></i></span>
                <a href="<?= $h($categoryUrl) ?>" class="is-current"><?= $h($categoryName) ?></a>
            </nav>

            <div class="bld-hero-meta">
                <a href="<?= $h($categoryUrl) ?>" class="bld-cat-pill"><i class="fas fa-folder"></i> <?= $h($categoryName) ?></a>
                <?php if ($dateLong !== ''): ?>
                    <span class="bld-meta-item"><i class="far fa-calendar"></i> <?= $h($dateLong) ?></span>
                <?php endif; ?>
                <span class="bld-meta-item"><i class="far fa-clock"></i> <?= (int) $readMinutes ?> min read</span>
            </div>

            <h1 class="bld-title"><?= $h($title) ?></h1>

            <div class="bld-byline">
                <span class="bld-avatar"><i class="fas fa-feather-pointed"></i></span>
                <div class="bld-byline-text">
                    <strong><?= $h($siteName) ?></strong>
                    <span>Editorial Team</span>
                </div>
            </div>
        </div>
    </header>

    <?php if ($featuredImg !== ''): ?>
        <div class="bld-cover-wrap">
            <figure class="bld-cover">
                <img src="<?= $h($featuredImg) ?>" alt="<?= $h($title) ?>">
            </figure>
        </div>
    <?php endif; ?>

    <div class="bld-layout">
        <article class="bld-article">
            <?php if ($featuredImg === ''): ?>
                <div class="bld-cover-placeholder"><i class="fas fa-feather"></i></div>
            <?php endif; ?>

            <div class="bld-content">
                <?= $blog['content'] ?? '' ?>
            </div>

            <?php if (! empty($blog['download_url'])): ?>
                <div class="bld-download">
                    <div>
                        <h3>Ready to download the files?</h3>
                        <p>Get the complete assets and resources used in this article.</p>
                    </div>
                    <a href="<?= $h($blog['download_url']) ?>" target="_blank" rel="noopener" class="bld-download-btn">
                        <i class="fas fa-cloud-arrow-down"></i> Download Assets
                    </a>
                </div>
            <?php endif; ?>

            <div class="bld-article-foot">
                <div class="bld-foot-tags">
                    <a href="<?= $h($categoryUrl) ?>" class="bld-tag"><i class="fas fa-folder"></i> <?= $h($categoryName) ?></a>
                    <?php if ($dateLong !== ''): ?>
                        <span class="bld-tag"><i class="far fa-calendar"></i> <?= $h($dateLong) ?></span>
                    <?php endif; ?>
                </div>

                <div class="bld-share">
                    <span class="bld-share-label">Share</span>
                    <a href="<?= $h($fbShare) ?>" target="_blank" rel="noopener" class="bld-share-btn" aria-label="Share on Facebook" title="Share on Facebook">
                        <i class="fab fa-facebook-f"></i>
                    </a>
                    <a href="<?= $h($xShare) ?>" target="_blank" rel="noopener" class="bld-share-btn" aria-label="Share on X" title="Share on X">
                        <i class="fab fa-x-twitter"></i>
                    </a>
                    <a href="<?= $h($waShare) ?>" target="_blank" rel="noopener" class="bld-share-btn" aria-label="Share on WhatsApp" title="Share on WhatsApp">
                        <i class="fab fa-whatsapp"></i>
                    </a>
                    <button type="button" class="bld-share-btn" id="bldCopyLink" data-url="<?= $h($blogUrl) ?>" aria-label="Copy article link" title="Copy link">
                        <i class="fas fa-link"></i>
                    </button>
                </div>
            </div>

            <div class="bld-back-row">
                <a href="<?= $h($blogsUrl) ?>" class="bld-back-btn">
                    <i class="fas fa-arrow-left"></i> Back to Editorial Feed
                </a>
            </div>
        </article>
    </div>

    <?php if (! empty($relatedBlogs)): ?>
        <section class="bld-related">
            <div class="container">
                <div class="bld-related-head">
                    <div>
                        <span class="bld-eyebrow">Keep Reading</span>
                        <h2>Related Articles</h2>
                    </div>
                    <a href="<?= $h($blogsUrl) ?>" class="bld-related-all">View all <i class="fas fa-arrow-right"></i></a>
                </div>

                <div class="bld-related-grid">
                    <?php foreach ($relatedBlogs as $item):
                        $itemUrl = site_url('pages/blog/' . ($item['slug'] ?? ''));
                        $itemImg = media_url($item['featured_image'] ?? $item['image'] ?? '');
                        $itemCat = trim((string) ($item['category_name'] ?? '')) ?: 'Uncategorized';
                        $itemTs = ! empty($item['created_at']) ? strtotime((string) $item['created_at']) : false;
                        $itemDate = $itemTs ? date('M d, Y', $itemTs) : '';
                    ?>
                    <article class="bld-rel-card">
                        <a href="<?= $h($itemUrl) ?>" class="bld-rel-media" aria-label="<?= $h($item['title'] ?? '') ?>">
                            <?php if ($itemImg !== ''): ?>
                                <img src="<?= $h($itemImg) ?>" alt="<?= $h($item['title'] ?? 'Related article') ?>" loading="lazy">
                            <?php else: ?>
                                <span class="bld-rel-placeholder"><i class="fas fa-feather"></i></span>
                            <?php endif; ?>
                            <span class="bld-rel-cat"><?= $h($itemCat) ?></span>
                        </a>
                        <div class="bld-rel-body">
                            <?php if ($itemDate !== ''): ?>
                                <span class="bld-rel-date"><i class="far fa-calendar"></i> <?= $h($itemDate) ?></span>
                            <?php endif; ?>
                            <h3 class="bld-rel-title">
                                <a href="<?= $h($itemUrl) ?>"><?= $h($item['title'] ?? '') ?></a>
                            </h3>
                            <a href="<?= $h($itemUrl) ?>" class="bld-rel-link">
                                Read Article <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
(function () {
    var bar = document.getElementById('bldProgressBar');
    if (bar) {
        var updateProgress = function () {
            var doc = document.documentElement;
            var max = doc.scrollHeight - window.innerHeight;
            var pct = max > 0 ? Math.min(100, Math.max(0, (window.scrollY / max) * 100)) : 0;
            bar.style.width = pct + '%';
        };
        window.addEventListener('scroll', updateProgress, { passive: true });
        window.addEventListener('resize', updateProgress);
        updateProgress();
    }

    var copyBtn = document.getElementById('bldCopyLink');
    if (copyBtn) {
        copyBtn.addEventListener('click', function () {
            var url = copyBtn.getAttribute('data-url') || window.location.href;
            var icon = copyBtn.querySelector('i');

            var showCopied = function () {
                copyBtn.classList.add('is-copied');
                if (icon) icon.className = 'fas fa-check';
                setTimeout(function () {
                    copyBtn.classList.remove('is-copied');
                    if (icon) icon.className = 'fas fa-link';
                }, 1800);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(url).then(showCopied).catch(function () {});
            } else {
                var ta = document.createElement('textarea');
                ta.value = url;
                ta.style.position = 'fixed';
                ta.style.opacity = '0';
                document.body.appendChild(ta);
                ta.select();
                try {
                    document.execCommand('copy');
                    showCopied();
                } catch (e) {}
                document.body.removeChild(ta);
            }
        });
    }
})();
</script>
