<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Ensure user registration verification setting exists
try {
    $conn->exec("INSERT IGNORE INTO settings (setting_key, setting_value, setting_type, created_at) VALUES ('user_email_verification', '1', 'text', NOW())");
} catch (Exception $e) {
    // ignore
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Handle regular text settings (including paths from picker)
    foreach ($_POST as $key => $value) {
        if ($key !== 'submit' && $key !== 'csrf_test_name' && !is_array($value)) { // Ensure not array
             // If a file was uploaded for this key, skip updating from POST (upload logic handles it)
             if (isset($_FILES[$key]) && $_FILES[$key]['error'] === UPLOAD_ERR_OK) {
                 continue;
             }
            
            $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?");
            $stmt->execute([sanitize($value), $key]);
        }
    }

    // 2. Handle Direct File Uploads (Overwrites picker value if both present)
    $uploadDir = LEGACY_PUBLIC . '/assets/images/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }

    $imageFields = ['site_logo', 'site_favicon'];
    foreach ($imageFields as $field) {
        if (isset($_FILES[$field]) && $_FILES[$field]['error'] === UPLOAD_ERR_OK) {
            $tmpName = $_FILES[$field]['tmp_name'];

            $uploadError = null;
            $ext = security_validate_image_upload(
                (string) $tmpName,
                (string) $_FILES[$field]['name'],
                5 * 1024 * 1024,
                $uploadError,
                $field === 'site_favicon' ? ['ico'] : []
            );
            if ($ext !== null) {
                $filename = security_random_filename($field, $ext);
                $targetPath = $uploadDir . $filename;
                if (move_uploaded_file($tmpName, $targetPath)) {
                    // Update DB
                    $relativePath = 'assets/images/' . $filename;
                    $stmt = $conn->prepare("UPDATE settings SET setting_value = ?, updated_at = CURRENT_TIMESTAMP WHERE setting_key = ?");
                    $stmt->execute([$relativePath, $field]);
                } else {
                    $error = "Failed to upload $field.";
                }
            } else {
                $error = "File $field is not a valid image: " . htmlspecialchars((string) ($uploadError ?: ''), ENT_QUOTES, 'UTF-8');
            }
        }
    }

    if (!$error) {
        $message = 'Settings updated successfully!';
    }
}

// Get all settings
$stmt = $conn->query("SELECT * FROM settings ORDER BY setting_key");
$all_settings = $stmt->fetchAll(PDO::FETCH_ASSOC);
$settings = [];
foreach ($all_settings as $s) {
    $settings[$s['setting_key']] = $s;
}

include dirname(__DIR__) . '/includes/header.php';
?>

<script>
function openFileManager(fieldId) {
    window.open('file_manager.php?picker=true&field_id=' + fieldId, 'FileManager', 'width=800,height=600,scrollbars=yes');
}

function updateFileField(fieldId, relativePath, fullUrl) {
    document.getElementById(fieldId).value = relativePath;
    // Update Preview
    const previewId = fieldId + '_preview';
    const previewContainer = document.getElementById(previewId);
    if (previewContainer) {
        previewContainer.innerHTML = `<img src="${fullUrl}" style="max-height: 80px;">`;
        previewContainer.style.display = 'block';
    }
}
</script>

<style>
    .admin-card {
        background: var(--bg-card) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 10px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3) !important;
        padding: 2.5rem !important;
    }
    .form-group label {
        display: block;
        font-size: 0.68rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: var(--text-muted);
        margin-bottom: 6px;
    }
    .master-input {
        background: var(--bg-input) !important;
        border: 1px solid var(--border-color) !important;
        border-radius: 10px !important;
        padding: 8px 12px !important;
        color: #fff !important;
        width: 100%;
        outline: none;
        transition: all 0.2s ease;
        height: 38px;
        font-size: 0.88rem !important;
    }
    .master-input:focus {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2) !important;
    }
    .premium-btn {
        background: var(--primary) !important;
        border: 1px solid var(--primary) !important;
        color: #fff !important;
        padding: 10px 20px;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.88rem;
        cursor: pointer;
    }
    .premium-btn:hover {
        background: var(--primary-dark) !important;
        border-color: var(--primary-dark) !important;
        transform: translateY(-2px);
    }
    .premium-btn-secondary {
        background: var(--bg-input) !important;
        border: 1px solid var(--border-color) !important;
        color: #fff !important;
        padding: 8px 16px;
        border-radius: 10px;
        font-weight: 600;
        transition: all 0.2s ease;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.78rem;
        cursor: pointer;
        height: 38px;
    }
    .premium-btn-secondary:hover {
        background: rgba(255,255,255,0.05) !important;
        transform: translateY(-2px);
    }
</style>

<div class="main-content">
    <!-- Header -->
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Settings // Core</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Site Settings</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Modify core metadata, logo files, social linkages, and contact information.</p>
        </div>
    </div>
    
    <?php if ($message): ?>
    <div style="background: rgba(var(--success-rgb), 0.1); border: 1px solid rgba(var(--success-rgb), 0.15); color: var(--success); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
    </div>
    <?php elseif ($error): ?>
    <div style="background: rgba(var(--danger-rgb), 0.1); border: 1px solid rgba(var(--danger-rgb), 0.15); color: var(--danger); padding: 1rem; border-radius: 10px; margin-bottom: 2rem;">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <!-- Site Identity Section -->
        <div class="admin-card" style="margin-bottom: 2rem;">
            <h2 style="font-size: 1.15rem; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
                <i class="fas fa-id-card me-2"></i>Site Identity
            </h2>
            <div style="display: grid; gap: 1.5rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                    <!-- Site Logo -->
                    <div class="form-group">
                        <label>Site Logo</label>
                        <div id="site_logo_preview" style="margin-bottom: 0.5rem; padding: 1rem; background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: 10px; text-align: center; <?php echo empty($settings['site_logo']['setting_value']) ? 'display:none' : ''; ?>">
                            <?php if (!empty($settings['site_logo']['setting_value'])): ?>
                                <img src="<?php echo SITE_URL . '/' . $settings['site_logo']['setting_value']; ?>" alt="Logo" style="max-height: 80px;">
                            <?php endif; ?>
                        </div>

                         <!-- Hidden input for path -->
                        <input type="text" name="site_logo" id="site_logo" value="<?php echo htmlspecialchars($settings['site_logo']['setting_value'] ?? ''); ?>" class="master-input" style="margin-bottom: 0.5rem; display:none;">
                        
                        <div style="display: flex; gap: 0.5rem;">
                            <button type="button" class="premium-btn-secondary" onclick="openFileManager('site_logo')">
                                <i class="fas fa-images"></i> Choose from Library
                            </button>
                            <label class="premium-btn-secondary" style="cursor: pointer; display: inline-flex; align-items: center; box-sizing: border-box;">
                                <i class="fas fa-upload" style="margin-right: 0.5rem;"></i> Upload New
                                <input type="file" name="site_logo" style="display: none;" onchange="document.getElementById('site_logo').value = '';"> 
                            </label>
                        </div>
                        <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">Recommended size: 200x60px. PNG or SVG.</small>
                    </div>
                    
                    <!-- Favicon -->
                    <div class="form-group">
                        <label>Favicon</label>
                        <div id="site_favicon_preview" style="margin-bottom: 0.5rem; padding: 1rem; background: rgba(255,255,255,0.02); border: 1px solid var(--border-color); border-radius: 10px; text-align: center; <?php echo empty($settings['site_favicon']['setting_value']) ? 'display:none' : ''; ?>">
                            <?php if (!empty($settings['site_favicon']['setting_value'])): ?>
                                <img src="<?php echo SITE_URL . '/' . $settings['site_favicon']['setting_value']; ?>" alt="Favicon" style="max-height: 32px;">
                            <?php endif; ?>
                        </div>

                         <!-- Hidden input for path -->
                        <input type="text" name="site_favicon" id="site_favicon" value="<?php echo htmlspecialchars($settings['site_favicon']['setting_value'] ?? ''); ?>" class="master-input" style="margin-bottom: 0.5rem; display:none;">
                        
                        <div style="display: flex; gap: 0.5rem;">
                            <button type="button" class="premium-btn-secondary" onclick="openFileManager('site_favicon')">
                                <i class="fas fa-images"></i> Choose from Library
                            </button>
                            <label class="premium-btn-secondary" style="cursor: pointer; display: inline-flex; align-items: center; box-sizing: border-box;">
                                <i class="fas fa-upload" style="margin-right: 0.5rem;"></i> Upload New
                                <input type="file" name="site_favicon" style="display: none;" onchange="document.getElementById('site_favicon').value = '';">
                            </label>
                        </div>
                        <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">Recommended size: 32x32px. ICO or PNG.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label>Site Name</label>
                    <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']['setting_value'] ?? ''); ?>" class="master-input">
                </div>
                
                <div class="form-group">
                    <label>Site Tagline</label>
                    <input type="text" name="site_tagline" value="<?php echo htmlspecialchars($settings['site_tagline']['setting_value'] ?? ''); ?>" class="master-input">
                </div>

                <div class="form-group">
                    <label>Copyright Text</label>
                    <input type="text" name="footer_copyright" value="<?php echo htmlspecialchars($settings['footer_copyright']['setting_value'] ?? ''); ?>" class="master-input">
                </div>
            </div>
        </div>

        <!-- User Registration -->
        <div class="admin-card" style="margin-bottom: 2rem;">
            <h2 style="font-size: 1.15rem; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
                <i class="fas fa-user-shield me-2"></i>User Registration
            </h2>
            <div style="display: grid; gap: 1.5rem;">
                <div class="form-group">
                    <label>Email Verification</label>
                    <select name="user_email_verification" class="master-input">
                        <option value="1" <?php echo ($settings['user_email_verification']['setting_value'] ?? '1') === '1' ? 'selected' : ''; ?>>Enabled — send verification code by email</option>
                        <option value="0" <?php echo ($settings['user_email_verification']['setting_value'] ?? '1') === '0' ? 'selected' : ''; ?>>Disabled — allow registration without verification</option>
                    </select>
                    <small style="color: var(--text-muted); display: block; margin-top: 0.5rem;">When enabled, new users receive a 6-digit verification code by email and must verify it before accessing their account. When disabled, users can register and sign in immediately without verification.</small>
                </div>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="admin-card" style="margin-bottom: 2rem;">
            <h2 style="font-size: 1.15rem; margin-bottom: 1.5rem; padding-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); font-weight: 700;">
                <i class="fas fa-address-book me-2"></i>Contact Info
            </h2>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem;">
                 <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="site_email" value="<?php echo htmlspecialchars($settings['site_email']['setting_value'] ?? ''); ?>" class="master-input">
                </div>
                <div class="form-group">
                    <label>Phone Number</label>
                    <input type="text" name="site_phone" value="<?php echo htmlspecialchars($settings['site_phone']['setting_value'] ?? ''); ?>" class="master-input">
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label>Address</label>
                    <input type="text" name="site_address" value="<?php echo htmlspecialchars($settings['site_address']['setting_value'] ?? ''); ?>" class="master-input">
                </div>
            </div>
        </div>

        <div style="margin-top: 2rem; padding-bottom: 4rem;">
            <button type="submit" name="submit" class="premium-btn">
                <i class="fas fa-save"></i> Save All Settings
            </button>
        </div>
    </form>
</div>
<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
