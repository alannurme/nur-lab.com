<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$page_title = "Theme Settings";
$current_page = "theme_settings.php";

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

if (isset($_POST['save_theme'])) {
    $theme_settings = [
        'theme_primary_color' => $_POST['theme_primary_color'],
        'theme_secondary_color' => $_POST['theme_secondary_color'],
        'theme_accent_color' => $_POST['theme_accent_color'],
        'theme_border_radius' => $_POST['theme_border_radius'],
        'theme_glass_opacity' => $_POST['theme_glass_opacity'],
        'theme_font_family' => $_POST['theme_font_family']
    ];

    try {
        foreach ($theme_settings as $key => $value) {
            $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value");
            $stmt->execute([$key, $value]);
        }
        $message = "Theme settings updated successfully.";
    } catch (PDOException $e) {
        $error = "Error updating theme: " . $e->getMessage();
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <div class="menu-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Site Aesthetics</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Theme Personalization</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Define your brand's visual identity. Control colors, typography, and structural styles across the entire platform.</p>
        </div>
        <div>
             <div class="style-badge" style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 10px 18px; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-wand-magic-sparkles text-primary" style="font-size: 0.95rem;"></i>
                <span style="font-size: 0.7rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Live CSS Injection Active</span>
             </div>
        </div>
    </div>

    <?php if ($message || $error): ?>
    <div style="margin-bottom: 1.5rem;" class="reveal">
        <?php if ($message): ?>
            <div style="background: rgba(var(--success-rgb),0.1); color: var(--success); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--success-rgb),0.15); font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div style="background: rgba(var(--danger-rgb),0.1); color: var(--danger); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--danger-rgb),0.15); font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <form method="POST">
        <div class="corona-layout-grid">
            <!-- Color Palette -->
            <div class="corona-layout-col">
                <div class="corona-card" style="display: flex; flex-direction: column; min-height: 480px;">
                    <div class="panel-head" style="display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                        <div class="icon-circle shadow-primary" style="width: 32px; height: 32px; border-radius: 10px; background: rgba(var(--primary-rgb),0.1); border: 1px solid rgba(var(--primary-rgb),0.15); display: flex; align-items: center; justify-content: center; color: var(--primary);">
                            <i class="fas fa-palette" style="font-size: 0.9rem;"></i>
                        </div>
                        <h4 style="font-size: 1rem; font-weight: 700; color: #fff; margin: 0; text-transform: uppercase; letter-spacing: 0.5px;">Brand Identity</h4>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <div>
                            <label class="input-label">Primary Brand Color</label>
                            <div style="display: flex; gap: 15px; align-items: center; background: var(--bg-darker); padding: 12px; rounded: 4px; border: 1px solid var(--border-color); border-radius: 10px;">
                                <div class="color-preview-box" style="width: 44px; height: 44px; border-radius: 10px; overflow: hidden; border: 1px solid var(--border-color); flex-shrink: 0; position: relative;">
                                    <input type="color" name="theme_primary_color" class="color-picker-input" value="<?php echo getSetting('theme_primary_color', '#dc2626'); ?>" style="position: absolute; inset: -10px; width: 150%; height: 150%; cursor: pointer;">
                                </div>
                                <div style="flex-grow: 1; min-width: 0;">
                                    <input type="text" class="form-control-minimal" value="<?php echo getSetting('theme_primary_color', '#dc2626'); ?>" readonly style="background: transparent; border: none; color: #fff; font-family: monospace; font-size: 0.95rem; width: 100%; outline: none;">
                                    <small class="text-muted-xs" style="display: block; font-size: 0.72rem; color: var(--text-muted); margin-top: 2px;">Main accent for buttons & links</small>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="input-label">Secondary / Dark Shade</label>
                            <div style="display: flex; gap: 15px; align-items: center; background: var(--bg-darker); padding: 12px; rounded: 4px; border: 1px solid var(--border-color); border-radius: 10px;">
                                <div class="color-preview-box" style="width: 44px; height: 44px; border-radius: 10px; overflow: hidden; border: 1px solid var(--border-color); flex-shrink: 0; position: relative;">
                                    <input type="color" name="theme_secondary_color" class="color-picker-input" value="<?php echo getSetting('theme_secondary_color', '#1e1e2d'); ?>" style="position: absolute; inset: -10px; width: 150%; height: 150%; cursor: pointer;">
                                </div>
                                <div style="flex-grow: 1; min-width: 0;">
                                    <input type="text" class="form-control-minimal" value="<?php echo getSetting('theme_secondary_color', '#1e1e2d'); ?>" readonly style="background: transparent; border: none; color: #fff; font-family: monospace; font-size: 0.95rem; width: 100%; outline: none;">
                                    <small class="text-muted-xs" style="display: block; font-size: 0.72rem; color: var(--text-muted); margin-top: 2px;">Background variations & elements</small>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="input-label">Interface Glow Color</label>
                            <div style="display: flex; gap: 15px; align-items: center; background: var(--bg-darker); padding: 12px; rounded: 4px; border: 1px solid var(--border-color); border-radius: 10px;">
                                <div class="color-preview-box" style="width: 44px; height: 44px; border-radius: 10px; overflow: hidden; border: 1px solid var(--border-color); flex-shrink: 0; position: relative;">
                                    <input type="color" name="theme_accent_color" class="color-picker-input" value="<?php echo getSetting('theme_accent_color', '#ef4444'); ?>" style="position: absolute; inset: -10px; width: 150%; height: 150%; cursor: pointer;">
                                </div>
                                <div style="flex-grow: 1; min-width: 0;">
                                    <input type="text" class="form-control-minimal" value="<?php echo getSetting('theme_accent_color', '#ef4444'); ?>" readonly style="background: transparent; border: none; color: #fff; font-family: monospace; font-size: 0.95rem; width: 100%; outline: none;">
                                    <small class="text-muted-xs" style="display: block; font-size: 0.72rem; color: var(--text-muted); margin-top: 2px;">Used for neon effects & shadows</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Typography & Layout -->
            <div class="corona-layout-col">
                <div class="corona-card" style="display: flex; flex-direction: column; min-height: 480px;">
                    <div class="panel-head" style="display: flex; align-items: center; gap: 10px; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1.5rem;">
                        <div class="icon-circle shadow-danger" style="width: 32px; height: 32px; border-radius: 10px; background: rgba(var(--success-rgb),0.1); border: 1px solid rgba(var(--success-rgb),0.15); display: flex; align-items: center; justify-content: center; color: var(--success);">
                            <i class="fas fa-layer-group" style="font-size: 0.9rem;"></i>
                        </div>
                        <h4 style="font-size: 1rem; font-weight: 700; color: #fff; margin: 0; text-transform: uppercase; letter-spacing: 0.5px;">Structural UI Style</h4>
                    </div>
                    
                    <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                        <div style="background: var(--bg-darker); padding: 15px; border-radius: 10px; border: 1px solid var(--border-color);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <label class="input-label" style="margin-bottom: 0;">Border Softness (Radius)</label>
                                <span class="badge bg-primary" style="font-size: 0.75rem; border-radius: 8px; padding: 4px 8px; font-weight: 600;"><span id="radius-val"><?php echo getSetting('theme_border_radius', '12'); ?></span>px</span>
                            </div>
                            <input type="range" name="theme_border_radius" class="premium-range" min="0" max="30" value="<?php echo getSetting('theme_border_radius', '12'); ?>" oninput="document.getElementById('radius-val').innerText = this.value">
                            <div style="display: flex; justify-content: space-between; margin-top: 8px; font-size: 0.65rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                                <span>Sharp</span>
                                <span>Extra Soft</span>
                            </div>
                        </div>

                        <div style="background: var(--bg-darker); padding: 15px; border-radius: 10px; border: 1px solid var(--border-color);">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <label class="input-label" style="margin-bottom: 0;">Glassmorphism Intensity</label>
                                <span class="badge bg-primary" style="font-size: 0.75rem; border-radius: 8px; padding: 4px 8px; font-weight: 600;"><span id="opacity-val"><?php echo getSetting('theme_glass_opacity', '10'); ?></span>%</span>
                            </div>
                            <input type="range" name="theme_glass_opacity" class="premium-range" min="0" max="100" value="<?php echo getSetting('theme_glass_opacity', '10'); ?>" oninput="document.getElementById('opacity-val').innerText = this.value">
                            <div style="display: flex; justify-content: space-between; margin-top: 8px; font-size: 0.65rem; color: var(--text-muted); font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;">
                                <span>Transparent</span>
                                <span>Opaque</span>
                            </div>
                        </div>

                        <div>
                            <label class="input-label">Global Typography</label>
                            <div style="position: relative; display: flex; align-items: center;">
                                <i class="fas fa-font" style="position: absolute; left: 15px; color: var(--text-muted); font-size: 0.95rem; pointer-events: none;"></i>
                                <select name="theme_font_family" class="corona-select" style="padding-left: 42px !important; cursor: pointer;">
                                    <option value="'Inter', sans-serif" <?php echo getSetting('theme_font_family') == "'Inter', sans-serif" ? 'selected' : ''; ?>>Inter (Modern Sans)</option>
                                    <option value="'Outfit', sans-serif" <?php echo getSetting('theme_font_family') == "'Outfit', sans-serif" ? 'selected' : ''; ?>>Outfit (Futuristic / Geometric)</option>
                                    <option value="'Roboto', sans-serif" <?php echo getSetting('theme_font_family') == "'Roboto', sans-serif" ? 'selected' : ''; ?>>Roboto (Standard Clarity)</option>
                                    <option value="'Poppins', sans-serif" <?php echo getSetting('theme_font_family') == "'Poppins', sans-serif" ? 'selected' : ''; ?>>Poppins (Soft & Friendly)</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Submit Column -->
            <div class="corona-layout-full">
                <div class="corona-card" style="padding: 1.25rem; text-align: center; background: var(--bg-card);">
                    <button type="submit" name="save_theme" class="btn btn-primary corona-btn-primary" style="font-weight: 600; font-size: 0.9rem; padding: 12px 40px; border-radius: 10px; min-width: 240px; display: inline-flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-magic"></i> Propagate Theme Styles
                    </button>
                    <p style="color: var(--text-muted); font-size: 0.72rem; margin-top: 10px; margin-bottom: 0; font-weight: 700; letter-spacing: 0.5px; text-transform: uppercase;">Styles are dynamically injected into the frontend :root scope</p>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- Styling Tokens override -->
<style>
/* Corona Cards */
.corona-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    padding: 1.5rem;
}

/* Corona Selects */
.corona-select {
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    border-radius: 10px !important;
    padding: 8px 12px !important;
    color: #ffffff !important;
    font-size: 0.88rem !important;
    width: 100%;
    transition: border-color 0.25s, box-shadow 0.25s;
    height: 38px;
    outline: none;
}
.corona-select:focus {
    border-color: var(--primary) !important;
    box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2);
}

/* Accent Buttons */
.corona-btn-primary {
    background: var(--primary) !important;
    border: 1px solid var(--primary) !important;
    color: #fff !important;
    transition: all 0.25s;
}
.corona-btn-primary:hover {
    background: var(--primary-dark) !important;
    border-color: var(--primary-dark) !important;
}

/* Input label */
.input-label {
    display: block; font-size: 0.68rem; font-weight: 700; color: var(--text-muted);
    margin-bottom: 6px; text-transform: uppercase; letter-spacing: 1px;
}

/* Range Input Styling */
.premium-range {
    width: 100%;
    height: 6px;
    background: var(--bg-input);
    border-radius: 8px;
    outline: none;
    -webkit-appearance: none;
    appearance: none;
}
.premium-range::-webkit-slider-thumb {
    -webkit-appearance: none;
    width: 16px;
    height: 16px;
    background: var(--primary);
    border-radius: 50%;
    cursor: pointer;
    box-shadow: 0 0 8px rgba(var(--primary-rgb), 0.4);
    border: 2px solid #fff;
    transition: all 0.2s;
}
.premium-range::-webkit-slider-thumb:hover {
    transform: scale(1.25);
    box-shadow: 0 0 12px rgba(var(--primary-rgb), 0.6);
}

/* Grid Layout definitions */
.corona-layout-grid {
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 1.5rem;
    width: 100%;
}
.corona-layout-col {
    grid-column: span 6;
}
.corona-layout-full {
    grid-column: span 12;
}

@media (max-width: 991px) {
    .corona-layout-col {
        grid-column: span 12;
    }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
