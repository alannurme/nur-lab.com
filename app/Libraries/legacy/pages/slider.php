<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Hero Slider Settings";
$current_page = "slider.php";

// Initialize DB connection
$db = new Database();
$conn = $db->getConnection();

$message = '';
$error = '';

// Create Slide
if (isset($_POST['create_slide'])) {
    $title = trim($_POST['title']);
    $subtitle = trim($_POST['subtitle']);
    $button_text = trim($_POST['button_text']);
    $button_url = trim($_POST['button_url']);
    
    // Image Upload
    $image_url = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = LEGACY_PUBLIC . '/uploads/sliders/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $filename = uniqid() . '_' . basename($_FILES['image']['name']);
        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . $filename)) {
            $image_url = 'uploads/sliders/' . $filename;
        }
    }

    if (!empty($title) && !empty($image_url)) {
        try {
            $stmt = $conn->prepare("INSERT INTO sliders (title, subtitle, image_url, button_text, button_url) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$title, $subtitle, $image_url, $button_text, $button_url]);
            $message = "Slide created successfully.";
        } catch (PDOException $e) {
            $error = "Error creating slide: " . $e->getMessage();
        }
    } else {
        $error = "Title and Image are required.";
    }
}

// Delete Slide
if (isset($_GET['action']) && $_GET['action'] === 'delete_slide') {
    $id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM sliders WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: slider.php");
    exit;
}

// Fetch Sliders
$sliders = $conn->query("SELECT * FROM sliders ORDER BY display_order ASC, created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>

<?php require_once dirname(__DIR__) . '/includes/header.php'; ?>

<div class="main-content">
    
    <div class="d-flex justify-content-between align-items-end mb-5">
        <div>
            <h6 class="text-uppercase text-danger mb-2" style="letter-spacing: 2px; font-size: 0.75rem;">Site Content</h6>
            <h1 class="display-5 fw-bold text-white mb-2">Hero Slider</h1>
            <p class="text-muted mb-0" style="max-width: 500px;">Manage the sliding images and text on your homepage hero section.</p>
        </div>
        <button class="btn btn-primary" onclick="openModal('createSlideModal')">
            <i class="fas fa-plus me-2"></i> Add New Slide
        </button>
    </div>

    <?php if ($message): ?>
        <div class="alert alert-success"><i class="fas fa-check-circle me-2"></i> <?php echo $message; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i> <?php echo $error; ?></div>
    <?php endif; ?>

    <!-- Sliders Grid -->
    <div class="glass-card p-4">
        <div class="row g-4">
            <?php if (empty($sliders)): ?>
                <div class="col-12 text-center py-5">
                    <i class="fas fa-images fa-3x text-muted mb-3 opacity-50"></i>
                    <p class="text-muted">No slides found. Create one to get started.</p>
                </div>
            <?php else: ?>
                <?php foreach ($sliders as $slide): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="glass-card h-100 overflow-hidden" style="border: 1px solid rgba(255,255,255,0.1);">
                        <div class="position-relative" style="height: 180px;">
                            <img src="<?php echo SITE_URL . '/' . $slide['image_url']; ?>" class="w-100 h-100" style="object-fit: cover;">
                            <div class="position-absolute top-0 end-0 p-2">
                                <a href="slider.php?action=delete_slide&id=<?php echo $slide['id']; ?>" class="btn btn-sm btn-danger icon-btn" onclick="return confirm('Delete this slide?')"><i class="fas fa-trash"></i></a>
                            </div>
                        </div>
                        <div class="p-3">
                            <h5 class="text-white mb-1"><?php echo htmlspecialchars($slide['title']); ?></h5>
                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($slide['subtitle'] ?? ''); ?></p>
                            <?php if ($slide['button_text']): ?>
                                <span class="badge bg-primary"><?php echo htmlspecialchars($slide['button_text']); ?></span>
                            <?php endif; ?>
                            <div class="mt-2 text-muted text-xs">
                                <i class="fas fa-link me-1"></i> <?php echo htmlspecialchars($slide['button_url'] ?? '#'); ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- MODAL: CREATE SLIDE -->
    <div id="createSlideModal" class="modal-overlay" style="display: none;">
        <div class="glass-card p-0" style="width: 100%; max-width: 500px;">
            <div class="p-4 border-bottom border-secondary bg-gradient-dark">
                <h4 class="mb-0 text-white">Add New Slide</h4>
            </div>
            <div class="p-4">
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group mb-3">
                        <label class="text-white mb-2">Slide Image *</label>
                        <input type="file" name="image" class="form-control" required accept="image/*">
                    </div>
                    <div class="form-group mb-3">
                        <label class="text-white mb-2">Title *</label>
                        <input type="text" name="title" class="form-control" required placeholder="e.g. Welcome to Nur Lab">
                    </div>
                    <div class="form-group mb-3">
                        <label class="text-white mb-2">Subtitle</label>
                        <textarea name="subtitle" class="form-control" rows="2" placeholder="Short description..."></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="text-white mb-2">Button Text</label>
                            <input type="text" name="button_text" class="form-control" placeholder="e.g. Learn More">
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="text-white mb-2">Button URL</label>
                            <input type="text" name="button_url" class="form-control" placeholder="e.g. services.php">
                        </div>
                    </div>
                    <div class="d-flex justify-content-end gap-3 mt-3">
                        <button type="button" class="btn btn-outline-light" onclick="closeModal('createSlideModal')">Cancel</button>
                        <button type="submit" name="create_slide" class="btn btn-primary">Create Slide</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div>

<script>
function openModal(id) { document.getElementById(id).style.display = 'flex'; }
function closeModal(id) { document.getElementById(id).style.display = 'none'; }
</script>

<style>
.modal-overlay {
    position: fixed; inset: 0; 
    background: rgba(0,0,0,0.85); 
    backdrop-filter: blur(5px);
    z-index: 1000; 
    display: flex; align-items: center; justify-content: center;
}
.glass-card {
    background: #18181b; 
    border: 1px solid rgba(255,255,255,0.05);
    border-radius: 14px;
}
</style>
