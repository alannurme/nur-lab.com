<?php
/**
 * Tools listing page - ported 1:1 from legacy pages/tools.php.
 *
 * @var array $groupedTools
 * @var array $catIcons
 */
?>
<div class="page-header glass" style="padding: 120px 0 80px; position: relative; overflow: hidden;">
    <div class="absolute-blur" style="position: absolute; top: -10%; right: -5%; width: 400px; height: 400px; background: rgba(var(--primary-rgb), 0.15); filter: blur(100px); border-radius: 50%; z-index: 0;"></div>
    <div class="container text-center" style="position: relative; z-index: 1;">
        <span class="badge bg-primary mb-3 px-3 py-2" style="border-radius: 100px; font-weight: 700; letter-spacing: 1px; font-size: 0.75rem; text-transform: uppercase;">Digital Tools Hub</span>
        <h1 class="display-3 fw-bold mb-3" style="font-family: 'Outfit', sans-serif;">Explore <span class="text-gradient">Digital Tools</span></h1>
        <p class="lead" style="max-width: 700px; margin: 0 auto; color: #f1f5f9; font-weight: 500; opacity: 0.9;">Professional-grade utilities and curated digital resources. Fast, precise, and completely accessible.</p>
    </div>
</div>

<section class="tools-categories py-5">
    <div class="container">
        <?php if (!empty($groupedTools)): ?>
            <?php foreach ($groupedTools as $category => $category_tools): ?>
                <div class="category-block mb-5" id="<?php echo strtolower(str_replace(' ', '-', $category)); ?>">
                    <div class="d-flex align-items-center mb-4 pb-3 border-bottom border-white-10">
                        <div class="cat-icon-wrapper me-3" style="width: 50px; height: 50px; background: rgba(var(--primary-rgb), 0.1); border-radius: 12px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(var(--primary-rgb), 0.2);">
                            <?php 
                            $c_icon = $catIcons[$category] ?? 'fa-layer-group';
                            if (!str_contains($c_icon, 'fas ') && !str_contains($c_icon, 'fab ') && !str_contains($c_icon, 'far ') && !str_contains($c_icon, 'fa-')) $c_icon = 'fas ' . $c_icon;
                            elseif (str_starts_with($c_icon, 'fa-') && !str_contains($c_icon, 'fas ') && !str_contains($c_icon, 'fab ') && !str_contains($c_icon, 'far ')) $c_icon = 'fas ' . $c_icon;
                            ?>
                            <i class="<?php echo $c_icon; ?>" style="font-size: 1.4rem; color: var(--primary);"></i>
                        </div>
                        <h2 class="h3 fw-bold mb-0" style="font-family: 'Outfit', sans-serif; color: #fff;"><?php echo htmlspecialchars($category); ?></h2>
                        <span class="ms-3 badge rounded-pill bg-dark" style="border: 1px solid rgba(255,255,255,0.1); font-weight: 500;"><?php echo count($category_tools); ?> Tools</span>
                    </div>

                    <div class="row g-4">
                        <?php foreach ($category_tools as $tool): 
                            $tool_url = !empty($tool['external_url']) ? $tool['external_url'] : (!empty($tool['page_slug']) ? site_url(ltrim($tool['page_slug'], '/')) : site_url('pages/tool/' . $tool['slug']));
                            $is_external = !empty($tool['external_url']);
                        ?>
                        <div class="col-lg-4 col-md-6">
                            <div class="service-card-home reveal">
                                <div class="card-thumb-home">
                                    <span class="card-badge-home">Tool</span>
                                    <?php if (!empty($tool['image'])): ?>
                                        <img src="<?= esc(media_url($tool['image']), 'attr') ?>" alt="<?php echo htmlspecialchars($tool['title']); ?>">
                                    <?php else: ?>
                                        <div class="thumb-icon-placeholder">
                                            <?php 
                                            $t_icon = $tool['icon'] ?? 'fa-tools';
                                            if (!str_contains($t_icon, 'fas ') && !str_contains($t_icon, 'fab ') && !str_contains($t_icon, 'far ') && !str_contains($t_icon, 'fa-')) $t_icon = 'fas ' . $t_icon;
                                            elseif (str_starts_with($t_icon, 'fa-') && !str_contains($t_icon, 'fas ') && !str_contains($t_icon, 'fab ') && !str_contains($t_icon, 'far ')) $t_icon = 'fas ' . $t_icon;
                                            ?>
                                            <i class="<?php echo $t_icon; ?>"></i>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="card-body-home">
                                    <h3 class="card-title-home"><?php echo htmlspecialchars($tool['title']); ?></h3>
                                    <p class="card-desc-home"><?php echo htmlspecialchars($tool['short_description'] ?? 'Professional-grade digital tool.'); ?></p>
                                    
                                    <div class="card-footer-home">
                                        <div class="d-flex gap-2">
                                            <a href="<?php echo $tool_url; ?>" <?php echo $is_external ? 'target="_blank"' : ''; ?> class="card-btn-home" title="Open Tool">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5">
                <div class="glass p-5" style="border-radius: 30px; border: 1px dashed rgba(255,255,255,0.1);">
                    <i class="fas fa-toolbox mb-4" style="font-size: 4rem; color: var(--primary); opacity: 0.2;"></i>
                    <h2 class="h3 fw-bold text-white">No Tools Found</h2>
                    <p class="text-muted">We are currently expanding our toolbox. Please check back later!</p>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<style>
.service-card-home {
    background: #0d1117;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    overflow: hidden;
    transition: all 0.4s cubic-bezier(0.165, 0.84, 0.44, 1);
    display: flex;
    flex-direction: column;
    height: 100%;
    position: relative;
}

.service-card-home:hover {
    transform: translateY(-10px);
    border-color: var(--primary);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
}

.card-thumb-home {
    height: 200px;
    width: 100%;
    position: relative;
    overflow: hidden;
    background: #161b22;
    display: flex;
    align-items: center;
    justify-content: center;
}

.card-thumb-home img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s ease;
}

.service-card-home:hover .card-thumb-home img {
    transform: scale(1.05);
}

.card-badge-home {
    position: absolute;
    top: 15px;
    left: 15px;
    background: var(--primary);
    color: #fff;
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 0.65rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    z-index: 5;
}

.card-body-home {
    padding: 1.5rem;
    flex-grow: 1;
    display: flex;
    flex-direction: column;
}

.card-title-home {
    font-family: 'Outfit', sans-serif;
    font-size: 1.25rem;
    font-weight: 700;
    color: #fff;
    margin-bottom: 0.75rem;
    line-height: 1.4;
    text-transform: capitalize;
}

.card-desc-home {
    font-size: 0.875rem;
    color: #8b949e;
    line-height: 1.5;
    margin-bottom: 1.5rem;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.card-footer-home {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: auto;
    padding-top: 1.25rem;
    border-top: 1px solid rgba(255, 255, 255, 0.05);
}

.card-price-home {
    display: flex;
    flex-direction: column;
}

.price-label-home {
    font-size: 0.7rem;
    color: #8b949e;
    text-transform: uppercase;
    font-weight: 600;
}

.price-value-home {
    font-family: 'Outfit', sans-serif;
    font-size: 1.4rem;
    font-weight: 700;
    color: #fff;
}

.card-btn-home {
    background: var(--primary);
    color: #fff;
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
    font-size: 0.9rem;
}

.card-btn-home:hover {
    background: #fff;
    color: var(--primary);
    transform: scale(1.05);
}

.thumb-icon-placeholder {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #161b22 0%, #0d1117 100%);
    color: var(--primary);
}

.thumb-icon-placeholder i {
    font-size: 3.5rem;
    filter: drop-shadow(0 0 10px rgba(239, 68, 68, 0.3));
}

/* Original styles continued */
.tool-card {
    position: relative;
    z-index: 1;
}
.tool-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    border-radius: 24px;
    padding: 1px;
    background: linear-gradient(135deg, rgba(255,255,255,0.1), transparent, rgba(var(--primary-rgb), 0.2));
    mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
    mask-composite: exclude;
    -webkit-mask-composite: xor;
    pointer-events: none;
}
.tool-card:hover {
    transform: translateY(-8px);
    background: rgba(20, 20, 30, 0.8) !important;
    border-color: rgba(var(--primary-rgb), 0.3) !important;
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4), 0 0 20px rgba(var(--primary-rgb), 0.1);
}
.tool-card:hover .tool-icon {
    transform: scale(1.1) rotate(5deg);
    background: rgba(var(--primary-rgb), 0.1) !important;
    border-color: rgba(var(--primary-rgb), 0.3) !important;
}
.tool-card:hover h3 {
    color: var(--primary);
}
.card-glow {
    position: absolute;
    top: 0;
    right: 0;
    width: 100px;
    height: 100px;
    background: radial-gradient(circle at top right, rgba(var(--primary-rgb), 0.1), transparent 70%);
    pointer-events: none;
    z-index: -1;
}
.text-gradient {
    background: linear-gradient(135deg, #fff 0%, var(--primary) 100%);
    background-clip: text;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.border-white-10 {
    border-color: rgba(255,255,255,0.1) !important;
}
</style>
