<?php
/**
 * Tool detail page - ported 1:1 from legacy pages/tool_detail.php.
 *
 * @var array $tool
 * @var string $geminiKey
 */
$geminiKey = $geminiKey ?? (string) setting('gemini_api_key', '');
?>
<div class="page-header glass" style="padding: 100px 0 40px;">
    <div class="container">
        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= site_url('/') ?>" class="text-muted">Home</a></li>
                <li class="breadcrumb-item"><a href="<?= site_url('pages/tools') ?>" class="text-muted">Tools</a></li>
                <li class="breadcrumb-item active text-primary" aria-current="page"><?php echo htmlspecialchars($tool['title']); ?></li>
            </ol>
        </nav>
        <div class="d-flex align-items-center gap-4">
            <div class="tool-icon" style="width: 80px; height: 80px; background: rgba(var(--primary-rgb), 0.1); border-radius: 20px; display: flex; align-items: center; justify-content: center;">
                <i class="<?php echo $tool['icon'] ?? 'fas fa-tools'; ?>" style="font-size: 2rem; color: var(--primary);"></i>
            </div>
            <div>
                <h1 class="display-6 fw-bold mb-1" style="font-family: 'Outfit', sans-serif;"><?php echo htmlspecialchars($tool['title']); ?></h1>
                <p class="text-muted mb-0"><?= esc((string) ($tool['description'] ?? '')) ?></p>
            </div>
        </div>
    </div>
</div>

<section class="tool-section py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-12">
                <div class="tool-container glass" style="border-radius: 30px; min-height: 400px; border: 1px solid rgba(255,255,255,0.1); overflow: hidden;">
                    <?php 
                    if (!empty($tool['component_name'])) {
                        $component_name = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $tool['component_name']);
                        $component_path = APPPATH . 'Views/tools/' . $component_name . '.php';
                        if ($component_name !== '' && file_exists($component_path)) {
                            include $component_path;
                        } else {
                            echo '<div class="alert alert-warning">Tool component not found.</div>';
                        }
                    } else {
                        echo security_clean_html((string) ($tool['content'] ?? ''));
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</section>

<style>
.breadcrumb-item + .breadcrumb-item::before {
    color: rgba(255,255,255,0.4);
}
.tool-container {
    background: rgba(10, 10, 12, 0.95) !important;
    backdrop-filter: blur(30px);
}
.tool-container * {
    color: inherit;
}
.tool-premium-wrapper h1, 
.tool-premium-wrapper h2, 
.tool-premium-wrapper h3, 
.tool-premium-wrapper h4, 
.tool-premium-wrapper h5, 
.tool-premium-wrapper h6 {
    color: #ffffff !important;
}
.tool-premium-wrapper label {
    color: #ffffff !important;
    font-weight: 700 !important;
}
.tool-premium-wrapper .text-muted {
    color: #e2e8f0 !important;
}
.tool-premium-wrapper select,
.tool-premium-wrapper input,
.tool-premium-wrapper textarea {
    color: #ffffff !important;
    background: rgba(0,0,0,0.5) !important;
    border: 1px solid rgba(255,255,255,0.2) !important;
}
</style>
