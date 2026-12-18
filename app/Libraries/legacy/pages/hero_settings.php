<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireLogin();

$page_title = "Hero Control Center";
$current_page = "hero_settings.php";

$db = new Database();
$conn = $db->getConnection();

// Self-healing: check and add seo_keywords column to hero_slides table if missing
try {
    $check = $conn->query("SHOW COLUMNS FROM hero_slides LIKE 'seo_keywords'");
    if (!$check->fetch()) {
        $conn->exec("ALTER TABLE hero_slides ADD COLUMN seo_keywords TEXT DEFAULT NULL");
    }
} catch (Exception $e) {}

$message = '';
$error = '';

// Add or Update Slide
if (isset($_POST['action']) && $_POST['action'] === 'update_order' && isset($_POST['order'])) {
    header('Content-Type: application/json');
    $order = $_POST['order'];
    try {
        $stmt = $conn->prepare("UPDATE hero_slides SET order_index = ? WHERE id = ?");
        foreach ($order as $index => $id) {
            $stmt->execute([$index, $id]);
        }
        echo json_encode(['status' => 'success', 'message' => 'Sequence reordered successfully.']);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// Add or Update Slide
if (isset($_POST['save_slide'])) {
    $id = isset($_POST['slide_id']) ? (int)$_POST['slide_id'] : 0;
    $t1 = $_POST['title_highlight'];
    $t2 = $_POST['title_gradient'];
    $tag = $_POST['tagline'];
    $sub = $_POST['subtitle'];
    $b1t = $_POST['btn1_text'];
    $b1u = $_POST['btn1_url'];
    $b2t = $_POST['btn2_text'];
    $b2u = $_POST['btn2_url'];
    $color = $_POST['accent_color'];
    $keywords = trim($_POST['seo_keywords'] ?? '');

    // Auto-generate keywords from titles, tagline & subtitle if empty
    if (empty($keywords)) {
        $combined_text = "$t1 $t2 $tag $sub";
        
        // Clean and split words, supporting both English and Bengali characters
        $clean_text = strtolower(preg_replace('/[^\p{L}\p{N}\s,]/u', ' ', $combined_text));
        $words = preg_split('/\s+/', $clean_text);
        
        // Common stop words in English and Bengali to filter out
        $stop_words = [
            'and', 'the', 'for', 'our', 'your', 'with', 'this', 'that', 'from', 'get', 'started', 
            'fast', 'secure', 'reliable', 'easy', 'all', 'one', 'solution', 'solutions', 'system', 
            'platform', 'এর', 'এবং', 'ও', 'জন্য', 'একটি', 'করে', 'হয়', 'করেছেন', 'করা', 'হবে'
        ];
        
        $keywords_arr = [];
        foreach ($words as $word) {
            $word = trim($word);
            // Minimum word length of 3
            if (mb_strlen($word) > 2 && !in_array($word, $stop_words) && !is_numeric($word)) {
                $keywords_arr[] = $word;
            }
        }
        $keywords_arr = array_unique($keywords_arr);
        $keywords = implode(', ', array_slice($keywords_arr, 0, 10));
    }

    try {
        if ($id > 0) {
            $stmt = $conn->prepare("UPDATE hero_slides SET title_highlight = ?, title_gradient = ?, tagline = ?, subtitle = ?, btn1_text = ?, btn1_url = ?, btn2_text = ?, btn2_url = ?, accent_color = ?, seo_keywords = ? WHERE id = ?");
            $stmt->execute([$t1, $t2, $tag, $sub, $b1t, $b1u, $b2t, $b2u, $color, sanitize($keywords), $id]);
            $message = "Masterpiece updated successfully.";
        } else {
            $stmt = $conn->prepare("INSERT INTO hero_slides (title_highlight, title_gradient, tagline, subtitle, btn1_text, btn1_url, btn2_text, btn2_url, accent_color, seo_keywords) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$t1, $t2, $tag, $sub, $b1t, $b1u, $b2t, $b2u, $color, sanitize($keywords)]);
            $message = "New cinematic sequence added.";
        }
    } catch (PDOException $e) {
        $error = "System Error: " . $e->getMessage();
    }
}

// Delete Slide
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $conn->prepare("DELETE FROM hero_slides WHERE id = ?");
        $stmt->execute([$id]);
        $message = "Sequence removed from registry.";
    } catch (PDOException $e) {
        $error = "Deletion Error: " . $e->getMessage();
    }
}

// Fetch All Slides
$slides = $conn->query("SELECT * FROM hero_slides ORDER BY order_index ASC, created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="main-content">
    <!-- Header Section -->
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div class="header-content">
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Engine // V7 Aura</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">Hero Control Center</h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">Architect the first impression of your digital empire with cinematic precision.</p>
        </div>
        <div class="header-actions">
            <button class="btn btn-primary corona-btn-primary" onclick="resetForm(true)" style="padding: 0.65rem 1.25rem; border-radius: 10px; font-size: 0.85rem; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus"></i> Initialize New Sequence
            </button>
        </div>
    </div>

    <?php if ($message || $error): ?>
    <div class="v7-status-tray reveal" style="margin-bottom: 1.5rem;">
        <?php if ($message): ?>
            <div class="v7-alert v7-alert-success" style="background: rgba(var(--success-rgb),0.1); color: var(--success); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--success-rgb),0.15); font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-check-circle"></i> <?php echo $message; ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="v7-alert v7-alert-error" style="background: rgba(var(--danger-rgb),0.1); color: var(--danger); padding: 0.85rem 1rem; border-radius: 10px; border: 1px solid rgba(var(--danger-rgb),0.15); font-size: 0.9rem; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="corona-layout-grid">
        <!-- Left: Slide Manager -->
        <div class="corona-layout-sidebar-wide">
            <div class="corona-card" style="display: flex; flex-direction: column; min-height: 520px;">
                <div class="panel-head" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1rem;">
                    <h3 style="font-size: 1rem; font-weight: 700; color: #fff; margin: 0; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-layer-group me-2 text-primary"></i> Active Registry</h3>
                    <span class="badge-v7"><?php echo count($slides); ?> Active</span>
                </div>
                
                <div class="v7-slide-scroller" style="flex: 1;" class="custom-scroll">
                    <?php if (empty($slides)): ?>
                        <div class="v7-empty-state" style="padding: 5rem 1rem; text-align: center;">
                            <i class="fas fa-film fa-3x" style="color: var(--text-muted); margin-bottom: 1rem; opacity: 0.3;"></i>
                            <p style="color: var(--text-muted); font-size: 0.9rem;">No sequences found in the registry.</p>
                        </div>
                    <?php else: ?>
                        <div class="v7-slides-list">
                            <?php foreach ($slides as $index => $slide): ?>
                                <div class="v7-mini-card" id="card-<?php echo $slide['id']; ?>">
                                    <div class="drag-handle" style="cursor: grab; padding: 0 8px; color: var(--text-muted); display: flex; align-items: center;">
                                        <i class="fas fa-grip-vertical"></i>
                                    </div>
                                    <div class="card-visual" style="border-left: 3px solid <?php echo $slide['accent_color'] ?: 'var(--primary)'; ?>; flex: 1; padding-left: 12px; min-width: 0;">
                                        <div class="card-info" style="min-width: 0;">
                                            <span class="card-num" style="display: block; font-size: 0.65rem; color: var(--text-muted); font-weight: 700; letter-spacing: 1px;">SEQUENCE #0<?php echo $index + 1; ?></span>
                                            <h4 class="card-title" style="color: #fff; margin: 2px 0; font-size: 0.95rem; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo htmlspecialchars($slide['title_highlight'] . ' ' . $slide['title_gradient']); ?></h4>
                                            <p class="card-subtitle" style="color: var(--text-muted); font-size: 0.78rem; margin: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;"><?php echo htmlspecialchars($slide['tagline'] ?: 'No Tagline'); ?></p>
                                        </div>
                                    </div>
                                    <div class="card-meta" style="margin-right: 1rem; flex-shrink: 0;" class="desktop-only-flex">
                                        <span class="badge" style="background: var(--bg-input); color: #fff; font-size: 0.7rem; border: 1px solid var(--border-color); padding: 4px 8px; border-radius: 8px;">
                                            <i class="fas fa-link me-1" style="font-size: 0.65rem;"></i> <?php echo $slide['btn1_text'] ?: 'No CTA'; ?>
                                        </span>
                                    </div>
                                    <div class="card-actions" style="display: flex; gap: 6px; flex-shrink: 0; z-index: 10;">
                                        <button class="btn-mini edit" onclick='editSlide(<?php echo htmlspecialchars(json_encode($slide), ENT_QUOTES, 'UTF-8'); ?>)' title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <a href="hero_settings.php?action=delete&id=<?php echo $slide['id']; ?>" class="btn-mini delete" onclick="return confirm('Archive this sequence?')" title="Delete">
                                            <i class="fas fa-trash-can"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Right: Editor & Preview -->
        <div class="corona-layout-main-narrow">
            <div class="corona-card sticky-panel" style="display: flex; flex-direction: column;">
                <div class="panel-head" style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 1rem; margin-bottom: 1rem;">
                    <h3 id="panel-title" style="font-size: 1rem; font-weight: 700; color: #fff; margin: 0; text-transform: uppercase; letter-spacing: 0.5px;"><i class="fas fa-sliders-h me-2 text-primary"></i> Sequence Editor</h3>
                    <button class="btn-link-v7" id="cancel-edit" style="display:none;" onclick="resetForm()">Cancel Edit</button>
                </div>

                <div class="v7-editor-container">
                    <!-- Live Preview Mockup -->
                    <div class="v7-preview-mockup" style="background: radial-gradient(circle at center, rgba(var(--primary-rgb), 0.1) 0%, var(--bg-darker) 100%); border-radius: 10px; border: 1px solid var(--border-color); overflow: hidden; margin-bottom: 1.5rem;">
                        <div class="mockup-header" style="background: var(--bg-darker); padding: 8px 12px; display: flex; align-items: center; gap: 6px; border-bottom: 1px solid var(--border-color);">
                            <span class="dot" style="background: var(--danger); width: 8px; height: 8px; border-radius: 50%;"></span>
                            <span class="dot" style="background: var(--warning); width: 8px; height: 8px; border-radius: 50%;"></span>
                            <span class="dot" style="background: var(--success); width: 8px; height: 8px; border-radius: 50%;"></span>
                            <span class="title" style="font-size: 0.6rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 1px; margin-left: auto;">Visualizer Sync</span>
                        </div>
                        <div class="mockup-body" id="live-preview-box" style="height: 160px; display: flex; align-items: center; justify-content: center; position: relative;">
                            <div class="preview-content" style="text-align: center; padding: 1rem;">
                                <div class="preview-tag" id="p-tag" style="font-size: 0.58rem; font-weight: 700; color: var(--primary); letter-spacing: 2px; margin-bottom: 6px; text-transform: uppercase;">[ TAGLINE PREVIEW ]</div>
                                <div class="preview-title" style="color: #fff; font-family: 'Outfit', sans-serif; font-size: 1.5rem; font-weight: 900; line-height: 1.2;">
                                    <span id="p-title-1" style="display: block;">CINEMATIC</span>
                                    <span id="p-title-2" class="gradient-text" style="display: block; background: linear-gradient(to right, #fff, var(--primary)); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">POTENTIAL</span>
                                </div>
                                <div class="preview-btn" id="p-btn" style="display: inline-block; margin-top: 10px; padding: 5px 12px; background: #fff; color: #000; border-radius: 10px; font-weight: 700; font-size: 0.65rem; box-shadow: 0 4px 10px rgba(255,255,255,0.15);">Explore</div>
                            </div>
                        </div>
                    </div>

                    <form method="POST" id="slideForm" class="v7-form">
                        <input type="hidden" name="slide_id" id="slideId" value="0">
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; width: 100%;">
                            <div class="col-span-1">
                                <div class="input-v7-group">
                                    <label class="input-label">Highlight Title</label>
                                    <input type="text" name="title_highlight" required placeholder="Word 1" oninput="updatePreview()" class="corona-input">
                                </div>
                            </div>
                            <div class="col-span-1">
                                <div class="input-v7-group">
                                    <label class="input-label">Gradient Title</label>
                                    <input type="text" name="title_gradient" required placeholder="Word 2" oninput="updatePreview()" class="corona-input">
                                </div>
                            </div>
                            <div class="col-span-2">
                                <div class="input-v7-group">
                                    <label class="input-label">Aura Tagline (Badge)</label>
                                    <input type="text" name="tagline" placeholder="Short Label" oninput="updatePreview()" class="corona-input">
                                </div>
                            </div>
                            <div class="col-span-2">
                                <div class="input-v7-group">
                                    <label class="input-label">Narrative Subtitle</label>
                                    <textarea name="subtitle" rows="2" placeholder="Describe the vision..." oninput="updatePreview()" class="corona-input" style="height: auto; min-height: 60px;"></textarea>
                                </div>
                            </div>
                            <div class="col-span-1">
                                <div class="input-v7-group">
                                    <label class="input-label">Button Label</label>
                                    <input type="text" name="btn1_text" placeholder="CTA Text" oninput="updatePreview()" class="corona-input">
                                </div>
                            </div>
                            <div class="col-span-1">
                                <div class="input-v7-group">
                                    <label class="input-label">Button Target</label>
                                    <input type="text" name="btn1_url" placeholder="URL" class="corona-input">
                                </div>
                            </div>
                            <div class="col-span-1">
                                <div class="input-v7-group">
                                    <label class="input-label">Secondary CTA Label</label>
                                    <input type="text" name="btn2_text" placeholder="Optional" class="corona-input">
                                </div>
                            </div>
                            <div class="col-span-1">
                                <div class="input-v7-group">
                                    <label class="input-label">Secondary CTA URL</label>
                                    <input type="text" name="btn2_url" placeholder="Optional" class="corona-input">
                                </div>
                            </div>
                            <div class="col-span-2">
                                <div class="input-v7-group">
                                    <label class="input-label">Chroma Accent Color</label>
                                    <div class="color-picker-v7" style="display: flex; align-items: center; gap: 12px;">
                                        <input type="color" name="accent_color" value="#0090e7" style="border-radius: 10px; border: 1px solid var(--border-color); cursor: pointer; width: 50px; height: 38px; padding: 2px; background: var(--bg-input);" oninput="updatePreview()">
                                        <span class="color-val" style="font-family: monospace; font-weight: 700; color: #fff; font-size: 0.85rem;">#0090e7</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-span-2">
                                <div class="input-v7-group">
                                    <label class="input-label">SEO Keywords (This Slide)</label>
                                    <input type="text" name="seo_keywords" placeholder="keyword1, keyword2, keyword3" class="corona-input">
                                    <small style="color: var(--text-muted); display: block; margin-top: 0.25rem; font-size: 0.72rem; line-height: 1.3;">Keywords specific to this slide. They will automatically append to the homepage SEO keywords.</small>
                                </div>
                            </div>
                            
                            <div class="col-span-2" style="margin-top: 0.5rem;">
                                <button type="submit" name="save_slide" class="btn btn-primary corona-btn-primary w-100 py-2" style="font-weight: 600; font-size: 0.9rem; border-radius: 10px;">
                                    <span id="submit-btn-text">Push Sequence to Registry</span>
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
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
textarea.corona-input {
    height: auto !important;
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

.badge-v7 {
    background: rgba(var(--primary-rgb), 0.1);
    color: var(--primary);
    padding: 6px 12px;
    border-radius: 10px;
    font-size: 0.75rem;
    font-weight: 700;
}

/* Scroll settings */
.v7-slide-scroller {
    max-height: 600px;
    overflow-y: auto;
    padding-right: 6px;
}
.v7-slide-scroller::-webkit-scrollbar {
    width: 5px;
}
.v7-slide-scroller::-webkit-scrollbar-track {
    background: var(--bg-darker);
}
.v7-slide-scroller::-webkit-scrollbar-thumb {
    background: var(--border-color);
    border-radius: 8px;
}
.v7-slide-scroller::-webkit-scrollbar-thumb:hover {
    background: var(--primary);
}

/* Mini Cards */
.v7-mini-card {
    background: var(--bg-darker);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 10px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.75rem;
    transition: all 0.25s ease;
}
.v7-mini-card:hover {
    border-color: var(--primary);
    background: #13161c;
}

.btn-mini {
    width: 30px;
    height: 30px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--border-color);
    background: var(--bg-input);
    color: var(--text-muted);
    transition: all 0.2s;
    cursor: pointer;
}
.btn-mini.edit:hover { background: var(--primary); border-color: var(--primary); color: #fff; }
.btn-mini.delete:hover { background: var(--danger); border-color: var(--danger); color: #fff; }

.sticky-panel {
    position: sticky;
    top: 1.5rem;
}

.btn-link-v7 {
    background: transparent;
    border: none;
    color: var(--danger);
    font-size: 0.8rem;
    font-weight: 700;
    cursor: pointer;
    text-transform: uppercase;
}

.sortable-ghost {
    opacity: 0.3;
    background: rgba(var(--primary-rgb), 0.05) !important;
    border: 1px dashed var(--primary) !important;
}

/* Grid Layout definitions */
.corona-layout-grid {
    display: grid;
    grid-template-columns: repeat(12, 1fr);
    gap: 1.5rem;
    width: 100%;
}
.corona-layout-sidebar-wide {
    grid-column: span 7;
}
.corona-layout-main-narrow {
    grid-column: span 5;
}

/* Form layouts helper */
.col-span-1 { grid-column: span 1; }
.col-span-2 { grid-column: span 2; }

@media (max-width: 1200px) {
    .corona-layout-sidebar-wide {
        grid-column: span 6;
    }
    .corona-layout-main-narrow {
        grid-column: span 6;
    }
}

@media (max-width: 991px) {
    .corona-layout-grid {
        grid-template-columns: 1fr;
        gap: 1.25rem;
    }
    .corona-layout-sidebar-wide, .corona-layout-main-narrow {
        grid-column: span 12;
    }
    .sticky-panel {
        position: relative;
        top: 0;
    }
}

@media (max-width: 576px) {
    .v7-mini-card {
        padding: 8px;
    }
    .desktop-only-flex {
        display: none !important;
    }
    #slideForm style {
        grid-template-columns: 1fr !important;
    }
    .col-span-1, .col-span-2 {
        grid-column: span 2 !important;
    }
    #slideForm > div {
        grid-template-columns: 1fr !important;
    }
}
</style>

<script>
function updatePreview() {
    const form = document.getElementById('slideForm');
    const h1 = form.querySelector('[name="title_highlight"]').value || 'CINEMATIC';
    const h2 = form.querySelector('[name="title_gradient"]').value || 'POTENTIAL';
    const tag = form.querySelector('[name="tagline"]').value || 'CORE INNOVATION';
    const btn = form.querySelector('[name="btn1_text"]').value || 'Explore';
    const color = form.querySelector('[name="accent_color"]').value;

    document.getElementById('p-title-1').innerText = h1;
    document.getElementById('p-title-2').innerText = h2;
    document.getElementById('p-tag').innerText = tag;
    document.getElementById('p-btn').innerText = btn;
    
    document.querySelector('.color-val').innerText = color;
    
    // Live color sync
    const box = document.getElementById('live-preview-box');
    box.style.setProperty('--accent-color', color);
    
    const gradText = box.querySelector('.gradient-text');
    gradText.style.background = `linear-gradient(to right, #fff, ${color})`;
    gradText.style.webkitBackgroundClip = 'text';
    gradText.style.webkitTextFillColor = 'transparent';

    box.querySelector('.preview-tag').style.color = color;
}

function editSlide(slide) {
    document.getElementById('panel-title').innerText = 'Modify Sequence // ' + slide.id;
    document.getElementById('slideId').value = slide.id;
    document.getElementById('submit-btn-text').innerText = 'Update Registry Entry';
    document.getElementById('cancel-edit').style.display = 'block';
    
    const form = document.getElementById('slideForm');
    form.querySelector('[name="title_highlight"]').value = slide.title_highlight;
    form.querySelector('[name="title_gradient"]').value = slide.title_gradient;
    form.querySelector('[name="tagline"]').value = slide.tagline || '';
    form.querySelector('[name="subtitle"]').value = slide.subtitle;
    form.querySelector('[name="btn1_text"]').value = slide.btn1_text;
    form.querySelector('[name="btn1_url"]').value = slide.btn1_url;
    form.querySelector('[name="btn2_text"]').value = slide.btn2_text;
    form.querySelector('[name="btn2_url"]').value = slide.btn2_url;
    form.querySelector('[name="accent_color"]').value = slide.accent_color || '#0090e7';
    form.querySelector('[name="seo_keywords"]').value = slide.seo_keywords || '';
    
    // Highlight Card
    document.querySelectorAll('.v7-mini-card').forEach(c => c.style.borderColor = '#2c2e33');
    const card = document.getElementById('card-' + slide.id);
    if(card) card.style.borderColor = '#0090e7';
    
    updatePreview();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetForm(isNew = false) {
    document.getElementById('panel-title').innerText = 'Sequence Editor';
    document.getElementById('slideId').value = '0';
    document.getElementById('submit-btn-text').innerText = 'Push Sequence to Registry';
    document.getElementById('cancel-edit').style.display = 'none';
    document.getElementById('slideForm').reset();
    document.querySelectorAll('.v7-mini-card').forEach(c => c.style.borderColor = '#2c2e33');
    updatePreview();
    
    if(isNew) {
        document.querySelector('.v7-editor-container').scrollIntoView({ behavior: 'smooth' });
    }
}

// Init Preview
document.addEventListener('DOMContentLoaded', () => {
    updatePreview();
    
    // Initialize SortableJS
    const el = document.querySelector('.v7-slides-list');
    if (el) {
        new Sortable(el, {
            handle: '.drag-handle',
            animation: 150,
            ghostClass: 'sortable-ghost',
            onEnd: function (evt) {
                const order = [];
                document.querySelectorAll('.v7-mini-card').forEach((card) => {
                    order.push(card.id.replace('card-', ''));
                });
                
                // Send new order to server
                fetch('hero_settings.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=update_order&order[]=' + order.join('&order[]=')
                })
                .then(response => response.json())
                .then(data => {
                    if (data.status === 'success') {
                        // Create a temporary alert
                        const alertDiv = document.createElement('div');
                        alertDiv.className = 'v7-alert v7-alert-success';
                        alertDiv.style.background = 'rgba(0,210,91,0.1)';
                        alertDiv.style.color = '#00d25b';
                        alertDiv.style.border = '1px solid rgba(0,210,91,0.15)';
                        alertDiv.style.padding = '0.85rem 1rem';
                        alertDiv.style.borderRadius = '4px';
                        alertDiv.innerHTML = '<i class="fas fa-check-circle"></i> ' + data.message;
                        const tray = document.querySelector('.v7-status-tray') || createStatusTray();
                        tray.innerHTML = ''; // Clear previous
                        tray.appendChild(alertDiv);
                        setTimeout(() => alertDiv.remove(), 3000);
                    }
                })
                .catch(error => console.error('Error:', error));
            }
        });
    }
});

function createStatusTray() {
    let tray = document.querySelector('.v7-status-tray');
    if (!tray) {
        tray = document.createElement('div');
        tray.className = 'v7-status-tray';
        const header = document.querySelector('.v7-admin-header') || document.querySelector('.header-flex');
        header.parentNode.insertBefore(tray, header.nextSibling);
    }
    return tray;
}
</script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
