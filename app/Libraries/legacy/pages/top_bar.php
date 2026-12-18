<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Top Bar Settings";
$current_page = "top_bar.php";

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

if (isset($_POST['save_settings'])) {
    $settings = [
        'top_bar_phone' => $_POST['top_bar_phone'] ?? '',
        'top_bar_email' => $_POST['top_bar_email'] ?? '',
        'top_bar_fb' => $_POST['top_bar_fb'] ?? '',
        'top_bar_ig' => $_POST['top_bar_ig'] ?? '',
        'top_bar_wa' => $_POST['top_bar_wa'] ?? '',
        'top_bar_text' => $_POST['top_bar_text'] ?? '',
        'top_bar_active' => isset($_POST['top_bar_active']) ? '1' : '0'
    ];

    try {
        $stmt = $conn->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                                ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        foreach ($settings as $key => $value) {
            $stmt->execute([$key, $value]);
        }
        $message = "Top Bar settings updated successfully.";
    } catch (PDOException $e) {
        $error = "Error updating settings: " . $e->getMessage();
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    
    <!-- Premium Header -->
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Appearance // UI Extras</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Top Bar Settings</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Toggle visibility, adjust welcome text announcements, phone details and social profiles.</p>
        </div>
        <div>
            <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: 10px; padding: 10px 18px; display: flex; align-items: center; gap: 10px;">
                <span style="font-size: 0.7rem; font-weight: 800; color: var(--text-muted); text-transform: uppercase; letter-spacing: 0.5px;">Engine Status</span>
                <span class="badge <?php echo getSetting('top_bar_active') == '1' ? 'bg-success' : 'bg-secondary'; ?>" style="font-size: 0.75rem; border-radius: 8px; padding: 5px 10px; font-weight: 600; text-transform: uppercase;">
                    <?php echo getSetting('top_bar_active') == '1' ? 'Active' : 'Disabled'; ?>
                </span>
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

    <form method="POST" action="">
        <div class="corona-layout-grid">
            
            <!-- Left Pane: Settings form -->
            <div class="corona-layout-main">
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    
                    <!-- Master Visibility Controller -->
                    <div class="corona-card" style="padding: 1.25rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1.5rem;">
                            <div style="display: flex; align-items: center; gap: 1rem;">
                                <div style="width: 40px; height: 40px; border-radius: 10px; background: rgba(var(--primary-rgb),0.1); display: flex; align-items: center; justify-content: center; color: var(--primary); border: 1px solid rgba(var(--primary-rgb),0.15); flex-shrink: 0;">
                                    <i class="fas fa-eye" style="font-size: 1.1rem;"></i>
                                </div>
                                <div>
                                    <h4 style="font-size: 1rem; font-weight: 700; color: #fff; margin: 0;">Display Top Header Bar</h4>
                                    <p style="color: var(--text-muted); font-size: 0.8rem; margin: 2px 0 0 0;">Toggle whether this ribbon displays at the absolute top of the frontend pages.</p>
                                </div>
                            </div>
                            <div style="display: flex; align-items: center;">
                                <label class="checkbox-container">
                                    <input type="checkbox" name="top_bar_active" id="top_bar_active" value="1" <?php echo getSetting('top_bar_active') == '1' ? 'checked' : ''; ?>>
                                    <span class="checkmark" style="position: relative; display: block; margin: 0; width: 22px; height: 22px;"></span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <!-- Info Details Card -->
                    <div class="corona-card" style="padding: 1.5rem;">
                        <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-address-book text-primary me-2"></i> Info & Details Configuration</h3>
                        
                        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; width: 100%;" class="grid-col-1-mobile">
                                <div class="form-group">
                                    <label class="input-label">Phone Number</label>
                                    <div style="position: relative; display: flex; align-items: center;">
                                        <i class="fas fa-phone-alt" style="position: absolute; left: 15px; color: var(--primary); font-size: 0.85rem;"></i>
                                        <input type="text" name="top_bar_phone" value="<?php echo htmlspecialchars(getSetting('top_bar_phone')); ?>" placeholder="+1 234 567 890" class="corona-input" style="padding-left: 42px !important;">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label class="input-label">Email Address</label>
                                    <div style="position: relative; display: flex; align-items: center;">
                                        <i class="fas fa-envelope" style="position: absolute; left: 15px; color: var(--primary); font-size: 0.85rem;"></i>
                                        <input type="email" name="top_bar_email" value="<?php echo htmlspecialchars(getSetting('top_bar_email')); ?>" placeholder="contact@nur-lab.com" class="corona-input" style="padding-left: 42px !important;">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="input-label">Welcome Text / Announcement Banner</label>
                                <div style="position: relative; display: flex; align-items: center;">
                                    <i class="fas fa-bullhorn" style="position: absolute; left: 15px; color: var(--primary); font-size: 0.85rem;"></i>
                                    <input type="text" name="top_bar_text" value="<?php echo htmlspecialchars(getSetting('top_bar_text')); ?>" placeholder="E.g. Get 20% discount on all custom analytics packages!" class="corona-input" style="padding-left: 42px !important;">
                                </div>
                                <small style="font-size: 0.72rem; color: var(--text-muted); margin-top: 5px; display: block; line-height: 1.3;">This text will scroll or display centered on the top bar ribbon.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Pane: Social Links & Apply actions -->
            <div class="corona-layout-sidebar">
                <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                    
                    <!-- Social Channels -->
                    <div class="corona-card" style="padding: 1.5rem;">
                        <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin-bottom: 1.25rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-share-nodes text-primary me-2"></i> Social Links</h3>
                        
                        <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                            <div class="form-group">
                                <label class="input-label">Facebook URL</label>
                                <div style="position: relative; display: flex; align-items: center;">
                                    <i class="fab fa-facebook-f" style="position: absolute; left: 15px; color: #1877f2; font-size: 0.9rem;"></i>
                                    <input type="text" name="top_bar_fb" value="<?php echo htmlspecialchars(getSetting('top_bar_fb')); ?>" placeholder="https://facebook.com/nurlab" class="corona-input" style="padding-left: 42px !important;">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="input-label">Instagram URL</label>
                                <div style="position: relative; display: flex; align-items: center;">
                                    <i class="fab fa-instagram" style="position: absolute; left: 15px; color: #e1306c; font-size: 0.9rem;"></i>
                                    <input type="text" name="top_bar_ig" value="<?php echo htmlspecialchars(getSetting('top_bar_ig')); ?>" placeholder="https://instagram.com/nurlab" class="corona-input" style="padding-left: 42px !important;">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="input-label">WhatsApp Number</label>
                                <div style="position: relative; display: flex; align-items: center;">
                                    <i class="fab fa-whatsapp" style="position: absolute; left: 15px; color: #25d366; font-size: 0.9rem;"></i>
                                    <input type="text" name="top_bar_wa" value="<?php echo htmlspecialchars(getSetting('top_bar_wa')); ?>" placeholder="e.g. +8801700000000" class="corona-input" style="padding-left: 42px !important;">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Submit Card -->
                    <div class="corona-card" style="padding: 1.25rem;">
                        <button type="submit" name="save_settings" class="btn btn-primary corona-btn-primary w-100 py-2.5" style="font-weight: 600; font-size: 0.9rem; border-radius: 10px; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                        <p style="color: var(--text-muted); font-size: 0.72rem; text-align: center; margin-top: 10px; margin-bottom: 0; line-height: 1.3;">Changes will apply instantly across all frontend header bars.</p>
                    </div>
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

/* Corona Inputs */
.corona-input {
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
.corona-input:focus {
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

/* Custom Checkbox Design */
.checkbox-container {
    display: block;
    position: relative;
    cursor: pointer;
    user-select: none;
}
.checkbox-container input {
    position: absolute;
    opacity: 0;
    cursor: pointer;
    height: 0; width: 0;
}
.checkmark {
    background-color: var(--bg-input);
    border: 1px solid var(--border-color);
    border-radius: 8px;
    transition: all 0.2s;
}
.checkbox-container:hover input ~ .checkmark {
    border-color: var(--primary);
}
.checkbox-container input:checked ~ .checkmark {
    background-color: var(--primary);
    border-color: var(--primary);
}
.checkmark:after {
    content: "";
    position: absolute;
    display: none;
}
.checkbox-container input:checked ~ .checkmark:after {
    display: block;
}
.checkbox-container .checkmark:after {
    left: 8px;
    top: 4px;
    width: 5px;
    height: 10px;
    border: solid white;
    border-width: 0 2px 2px 0;
    transform: rotate(45deg);
}

/* Grid Layout definitions */
.corona-layout-grid {
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 1.5rem;
    width: 100%;
}
.corona-layout-main {
    grid-column: span 8;
}
.corona-layout-sidebar {
    grid-column: span 4;
}

@media (max-width: 1200px) {
    .corona-layout-main {
        grid-column: span 7;
    }
    .corona-layout-sidebar {
        grid-column: span 5;
    }
}

@media (max-width: 991px) {
    .corona-layout-grid {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    .corona-layout-main, .corona-layout-sidebar {
        grid-column: span 12;
    }
}

@media (max-width: 576px) {
    .grid-col-1-mobile {
        grid-template-columns: 1fr !important;
    }
}
</style>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
