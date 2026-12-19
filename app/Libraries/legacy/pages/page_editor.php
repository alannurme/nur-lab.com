<?php
require_once dirname(__DIR__) . '/bootstrap.php';
requireAdmin();

require_once dirname(__DIR__) . '/models/Page.php';
$pageModel = new Page();

$page_title = "Page Editor";
$current_page = "pages.php";

$message = '';
$error = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$edit_page = $id > 0 ? $pageModel->getPageById($id) : null;

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'title' => $_POST['title'],
        'slug' => $_POST['slug'] ?: strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $_POST['title']))),
        'content' => $_POST['content'],
        'meta_description' => $_POST['meta_description'],
        'meta_keywords' => $_POST['meta_keywords'],
        'status' => $_POST['status']
    ];

    if ($id > 0) {
        if ($pageModel->updatePage($id, $data)) {
            header("Location: pages.php?success=Page updated successfully");
            exit();
        } else {
            $error = "Failed to update page. Slug might already exist.";
        }
    } else {
        if ($pageModel->createPage($data)) {
            header("Location: pages.php?success=Page created successfully");
            exit();
        } else {
            $error = "Failed to create page. Slug might already exist.";
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Core Dependencies -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- Summernote Rich Text Editor -->
<link href="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/summernote@0.8.18/dist/summernote-lite.min.js"></script>

<!-- GrapesJS Builder -->
<link rel="stylesheet" href="https://unpkg.com/grapesjs/dist/css/grapes.min.css">
<script src="https://unpkg.com/grapesjs"></script>

<script>
$(document).ready(function() {
    // Summernote Init
    const initSummernote = () => {
        $('#page-content').summernote({
            placeholder: 'Design your architectural masterpiece here...',
            tabsize: 2,
            height: 600,
            toolbar: [
              ['style', ['style']],
              ['font', ['bold', 'underline', 'clear']],
              ['color', ['color']],
              ['para', ['ul', 'ol', 'paragraph']],
              ['table', ['table']],
              ['insert', ['link', 'picture', 'video']],
              ['view', ['fullscreen', 'codeview', 'help']]
            ],
            styleTags: ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'],
            theme: 'lite'
        });
    };

    // GrapesJS Init
    let editor;
    const initGrapesJS = () => {
        editor = grapesjs.init({
            container: '#gjs',
            fromElement: true,
            height: '700px',
            width: 'auto',
            storageManager: false,
            blockManager: {
                appendTo: '#blocks',
                blocks: [
                    {
                        id: 'section-hero',
                        label: 'Classic Hero',
                        category: 'Basic',
                        content: `<section style="padding: 100px 0; text-align: center; background: radial-gradient(circle, rgba(var(--primary-rgb),0.05) 0%, transparent 70%);">
                                    <h1 style="font-size: 4rem; margin-bottom: 20px; color: #fff; font-weight: 800; letter-spacing: -2px;">Innovating the Future</h1>
                                    <p style="font-size: 1.2rem; color: rgba(255,255,255,0.6); max-width: 600px; margin: 0 auto 30px;">Pushing the boundaries of what is possible with cinematic technology and design.</p>
                                    <a href="#" style="padding: 15px 40px; background: var(--danger); color: #fff; border-radius: 50px; text-decoration: none; font-weight: 800; display: inline-block;">Get Started</a>
                                  </section>`,
                    },
                    {
                        id: 'contact-form',
                        label: 'Contact Form',
                        category: 'Functional',
                        content: `<div class="contact-form" style="background: #fff; padding: 2.5rem; border-radius: 20px; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                                    <h2 style="margin-bottom: 1.5rem; color: var(--bg-darker);">Send Us a Message</h2>
                                    <form id="contactForm">
                                        <div style="margin-bottom: 1.5rem;">
                                            <label style="display: block; margin-bottom: 0.5rem; color: var(--bg-darker); font-weight: 600;">Full Name *</label>
                                            <input type="text" name="name" required placeholder="John Doe" style="width: 100%; padding: 1rem; border: 2px solid var(--text-secondary); border-radius: 12px; font-size: 1rem;">
                                        </div>
                                        <div style="margin-bottom: 1.5rem;">
                                            <label style="display: block; margin-bottom: 0.5rem; color: var(--bg-darker); font-weight: 600;">Email Address *</label>
                                            <input type="email" name="email" required placeholder="john@example.com" style="width: 100%; padding: 1rem; border: 2px solid var(--text-secondary); border-radius: 12px; font-size: 1rem;">
                                        </div>
                                        <div style="margin-bottom: 1.5rem;">
                                            <label style="display: block; margin-bottom: 0.5rem; color: var(--bg-darker); font-weight: 600;">Phone Number</label>
                                            <input type="tel" name="phone" placeholder="+1234567890" style="width: 100%; padding: 1rem; border: 2px solid var(--text-secondary); border-radius: 12px; font-size: 1rem;">
                                        </div>
                                        <div style="margin-bottom: 1.5rem;">
                                            <label style="display: block; margin-bottom: 0.5rem; color: var(--bg-darker); font-weight: 600;">Subject</label>
                                            <input type="text" name="subject" placeholder="How can we help?" style="width: 100%; padding: 1rem; border: 2px solid var(--text-secondary); border-radius: 12px; font-size: 1rem;">
                                        </div>
                                        <div style="margin-bottom: 1.5rem;">
                                            <label style="display: block; margin-bottom: 0.5rem; color: var(--bg-darker); font-weight: 600;">Message *</label>
                                            <textarea name="message" required placeholder="Tell us about your project or inquiry..." style="width: 100%; padding: 1rem; border: 2px solid var(--text-secondary); border-radius: 12px; font-size: 1rem; min-height: 150px;"></textarea>
                                        </div>
                                        <button type="submit" style="width: 100%; padding: 1rem; background: var(--danger); color: #fff; border: none; border-radius: 12px; font-weight: bold; font-size: 1.1rem; cursor: pointer;">Send Message</button>
                                    </form>
                                  </div>`,
                    },
                    {
                        id: 'cinema-banner',
                        label: 'Cinema Banner',
                        category: 'Premium',
                        content: `<section style="padding: 150px 0; position: relative; overflow: hidden; background: #050505; display: flex; align-items: center; justify-content: center;">
                                    <div style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: url('https://images.unsplash.com/photo-1618005182384-a83a8bd57fbe?auto=format&fit=crop&q=80&w=1920') center/cover; opacity: 0.3; filter: grayscale(1);"></div>
                                    <div style="position: relative; z-index: 2; text-align: center; padding: 0 20px;">
                                        <h2 style="font-size: 5rem; color: #fff; font-weight: 900; margin-bottom: 15px; text-transform: uppercase; letter-spacing: 10px;">MASTERPIECE</h2>
                                        <div style="width: 80px; height: 4px; background: var(--danger); margin: 0 auto;"></div>
                                    </div>
                                  </section>`,
                    },
                    {
                        id: 'glass-metrics',
                        label: 'Glass Metrics',
                        category: 'Premium',
                        content: `<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; padding: 50px 0;">
                                    <div style="background: rgba(255,255,255,0.02); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.05); padding: 30px; border-radius: 20px; text-align: center;">
                                        <h3 style="font-size: 2.5rem; color: var(--danger); margin-bottom: 5px; font-weight: 800;">120+</h3>
                                        <p style="font-size: 0.8rem; color: rgba(255,255,255,0.4); text-transform: uppercase;">Projects</p>
                                    </div>
                                    <div style="background: rgba(255,255,255,0.02); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.05); padding: 30px; border-radius: 20px; text-align: center;">
                                        <h3 style="font-size: 2.5rem; color: var(--danger); margin-bottom: 5px; font-weight: 800;">15+</h3>
                                        <p style="font-size: 0.8rem; color: rgba(255,255,255,0.4); text-transform: uppercase;">Awards</p>
                                    </div>
                                    <div style="background: rgba(255,255,255,0.02); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.05); padding: 30px; border-radius: 20px; text-align: center;">
                                        <h3 style="font-size: 2.5rem; color: var(--danger); margin-bottom: 5px; font-weight: 800;">99%</h3>
                                        <p style="font-size: 0.8rem; color: rgba(255,255,255,0.4); text-transform: uppercase;">Success</p>
                                    </div>
                                    <div style="background: rgba(255,255,255,0.02); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.05); padding: 30px; border-radius: 20px; text-align: center;">
                                        <h3 style="font-size: 2.5rem; color: var(--danger); margin-bottom: 5px; font-weight: 800;">24/7</h3>
                                        <p style="font-size: 0.8rem; color: rgba(255,255,255,0.4); text-transform: uppercase;">Support</p>
                                    </div>
                                  </div>`,
                    },
                    {
                        id: 'master-pricing',
                        label: 'Master Pricing',
                        category: 'Luxury',
                        content: `<div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 30px; padding: 80px 0;">
                                    <div style="background: var(--bg-darker); border: 1px solid rgba(255,255,255,0.05); border-radius: 30px; padding: 40px; text-align: center; transition: 0.3s;">
                                        <h4 style="color: rgba(255,255,255,0.5); font-size: 0.8rem; text-transform: uppercase;">Standard</h4>
                                        <h3 style="color: #fff; font-size: 3rem; margin: 15px 0;">$49</h3>
                                        <ul style="list-style: none; padding: 0; color: rgba(255,255,255,0.4); font-size: 0.9rem; margin-bottom: 30px;">
                                            <li style="margin-bottom: 10px;">Core Features</li>
                                            <li style="margin-bottom: 10px;">Limited Support</li>
                                        </ul>
                                        <a href="#" style="background: rgba(255,255,255,0.05); color: #fff; padding: 12px 30px; border-radius: 12px; text-decoration: none; display: block;">Select</a>
                                    </div>
                                    <div style="background: #000; border: 1px solid var(--danger); border-radius: 30px; padding: 40px; text-align: center; transform: scale(1.05); box-shadow: 0 10px 40px rgba(var(--primary-rgb),0.15);">
                                        <h4 style="color: var(--danger); font-size: 0.8rem; text-transform: uppercase;">Ultra Premium</h4>
                                        <h3 style="color: #fff; font-size: 3.5rem; margin: 15px 0;">$99</h3>
                                        <ul style="list-style: none; padding: 0; color: rgba(255,255,255,0.6); font-size: 0.9rem; margin-bottom: 30px;">
                                            <li style="margin-bottom: 10px;">All Global Access</li>
                                            <li style="margin-bottom: 10px;">24/7 Priority Support</li>
                                        </ul>
                                        <a href="#" style="background: var(--danger); color: #fff; padding: 12px 30px; border-radius: 12px; text-decoration: none; display: block; font-weight: 800;">Select Plan</a>
                                    </div>
                                    <div style="background: var(--bg-darker); border: 1px solid rgba(255,255,255,0.05); border-radius: 30px; padding: 40px; text-align: center;">
                                        <h4 style="color: rgba(255,255,255,0.5); font-size: 0.8rem; text-transform: uppercase;">Enterprise</h4>
                                        <h3 style="color: #fff; font-size: 3rem; margin: 15px 0;">Custom</h3>
                                        <ul style="list-style: none; padding: 0; color: rgba(255,255,255,0.4); font-size: 0.9rem; margin-bottom: 30px;">
                                            <li style="margin-bottom: 10px;">Unlimited Nodes</li>
                                            <li style="margin-bottom: 10px;">Managed Hosting</li>
                                        </ul>
                                        <a href="#" style="background: rgba(255,255,255,0.05); color: #fff; padding: 12px 30px; border-radius: 12px; text-decoration: none; display: block;">Contact Us</a>
                                    </div>
                                  </div>`,
                    },
                    {
                        id: 'luxury-card',
                        label: 'Luxury Card',
                        category: 'Components',
                        content: `<div style="background: #080808; border-left: 5px solid var(--danger); padding: 40px; border-radius: 0 30px 30px 0; margin-bottom: 30px;">
                                    <h3 style="color: #fff; font-size: 1.5rem; margin-bottom: 10px;">Artisan Architecture</h3>
                                    <p style="color: rgba(255,255,255,0.5);">Combining raw structural power with sophisticated digital aesthetics.</p>
                                  </div>`,
                    },
                    {
                        id: 'cinematic-spacer',
                        label: 'Cinematic Spacer',
                        category: 'Layout',
                        content: `<div style="height: 100px; width: 100%; position: relative; overflow: hidden;">
                                    <div style="position: absolute; top: 50%; left: 0; width: 100%; height: 1px; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.05), transparent);"></div>
                                  </div>`,
                    }
                ]
            },
            canvas: {
                styles: [
                    'https://fonts.googleapis.com/css2?family=Inter:wght@400;700;800&display=swap',
                    'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css'
                ]
            }
        });

        // Update form on change
        editor.on('update', () => {
            $('#page-content-raw').val(editor.getHtml() + '<style>' + editor.getCss() + '</style>');
        });
    };

    initSummernote();

    $('.editor-tab').click(function() {
        $('.editor-tab').removeClass('active');
        $(this).addClass('active');
        const mode = $(this).data('mode');
        
        if (mode === 'visual') {
            $('#summernote-wrap').hide();
            $('#builder-wrap').show();
            if (!editor) initGrapesJS();
        } else {
            $('#builder-wrap').hide();
            $('#summernote-wrap').show();
        }
    });

    // Handle form submit to sync Builder content back to content textarea
    $('#pageForm').submit(function() {
        if ($('.editor-tab[data-mode="visual"]').hasClass('active') && editor) {
            $('#page-content-raw').val(editor.getHtml() + '<style>' + editor.getCss() + '</style>');
        } else {
            $('#page-content-raw').val($('#page-content').summernote('code'));
        }
    });
});
</script>

<style>
/* Summernote Dark Aesthetic Fixes */
.note-editor.note-frame {
    border: 1px solid var(--border-color) !important;
    background: var(--bg-card) !important;
    border-radius: 10px !important;
    overflow: hidden;
}
.note-toolbar {
    background: var(--bg-darker) !important;
    border-bottom: 1px solid var(--border-color) !important;
    padding: 10px 15px !important;
}
.note-btn {
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    color: var(--text-muted) !important;
}
.note-btn:hover { background: var(--primary) !important; border-color: var(--primary) !important; color: #fff !important; }
.note-editable { background: transparent !important; color: #fff !important; padding: 30px !important; font-family: 'Inter', sans-serif !important; }

/* Editor UI Overhaul */
.editor-tabs { 
    display: flex; 
    gap: 5px; 
    margin-bottom: 1.5rem; 
    background: var(--bg-darker); 
    border: 1px solid var(--border-color);
    padding: 4px; 
    border-radius: 10px; 
    width: fit-content;
}
.editor-tab { 
    padding: 8px 20px; 
    border-radius: 10px; 
    cursor: pointer; 
    font-size: 0.85rem; 
    font-weight: 700; 
    transition: all 0.25s;
    color: var(--text-muted);
}
.editor-tab.active { 
    background: var(--primary); 
    color: #ffffff; 
    border: 1px solid var(--primary);
}

/* GrapesJS Layout */
#builder-wrap { display: none; }
.builder-layout { display: grid; grid-template-columns: 250px 1fr; gap: 20px; }
#blocks { 
    background: var(--bg-darker); 
    border: 1px solid var(--border-color); 
    border-radius: 10px; 
    padding: 15px;
    height: 700px;
    overflow-y: auto;
}
.gjs-block {
    width: 100% !important;
    height: auto !important;
    padding: 12px !important;
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    color: #fff !important;
    margin-bottom: 10px !important;
    border-radius: 10px !important;
    transition: all 0.25s !important;
}
.gjs-block:hover { background: var(--primary) !important; border-color: var(--primary) !important; }

#gjs {
    border: 1px solid var(--border-color);
    border-radius: 10px;
    overflow: hidden;
}

.editor-grid { display: grid; grid-template-columns: repeat(12, 1fr); gap: 1.5rem; width: 100% !important; }
.master-input {
    width: 100%;
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    border-radius: 10px !important;
    padding: 8px 12px !important;
    color: #fff !important;
    font-size: 0.88rem !important;
    margin-bottom: 1rem !important;
    transition: all 0.2s;
    height: 38px;
    outline: none;
}
.master-input:focus { border-color: var(--primary) !important; box-shadow: 0 0 0 2px rgba(var(--primary-rgb), 0.2) !important; }
.input-label { display: block; margin-bottom: 6px; color: var(--text-muted); font-weight: 700; font-size: 0.68rem; text-transform: uppercase; letter-spacing: 1px; }

.side-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 10px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}

.corona-btn-primary {
    background: var(--primary) !important;
    border: 1px solid var(--primary) !important;
    color: #fff !important;
    font-weight: 600 !important;
    padding: 10px 20px !important;
    border-radius: 10px !important;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 38px;
    cursor: pointer;
}
.corona-btn-primary:hover {
    background: var(--primary-dark) !important;
    border-color: var(--primary-dark) !important;
}

.corona-btn-secondary {
    background: var(--bg-input) !important;
    border: 1px solid var(--border-color) !important;
    color: #fff !important;
    font-weight: 600 !important;
    padding: 10px 20px !important;
    border-radius: 10px !important;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 38px;
    text-decoration: none;
}
.corona-btn-secondary:hover {
    background: #242930 !important;
}

@media (max-width: 768px) {
    .editor-grid {
        grid-template-columns: 1fr !important;
    }
    .editor-grid > div {
        grid-column: span 12 !important;
    }
    .builder-layout {
        grid-template-columns: 1fr;
    }
    #blocks {
        height: 200px;
    }
}
</style>

<div class="main-content">
    
    <!-- Top Nav Action Header -->
    <div class="v7-admin-header reveal" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid var(--border-color); padding-bottom: 1.5rem; gap: 1.5rem; flex-wrap: wrap;">
        <div>
            <p style="font-size: 0.72rem; color: var(--primary); font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin: 0 0 4px 0;">Manager // Content</p>
            <h1 style="font-size: 1.8rem; font-weight: 700; color: #fff; margin: 0; letter-spacing: -0.5px;">
                <?php echo $edit_page ? 'Refine Page Layout' : 'Draft New Page'; ?>
            </h1>
            <p style="color: var(--text-muted); margin: 4px 0 0 0; font-size: 0.85rem;">
                <?php echo $edit_page ? 'Currently editing layout and routes of: ' . htmlspecialchars($edit_page['title']) : 'Publish a custom designed routing page onto your portal.'; ?>
            </p>
        </div>
        <div style="display: flex; gap: 8px;">
            <a href="pages.php" class="btn btn-secondary corona-btn-secondary">
                <i class="fas fa-times"></i> Discard
            </a>
            <button type="submit" form="pageForm" class="btn btn-primary corona-btn-primary">
                <i class="fas fa-save"></i> Save Page Settings
            </button>
        </div>
    </div>

    <?php if ($error): ?>
        <div style="padding: 12px 15px; border-radius: 10px; background: rgba(var(--danger-rgb), 0.15); color: var(--danger); border: 1px solid rgba(var(--danger-rgb), 0.2); display: flex; align-items: center; gap: 8px; font-weight: 600; margin-bottom: 2rem; font-size: 0.88rem;">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>

    <form id="pageForm" method="POST" class="editor-grid">
        <!-- Main Content Area -->
        <div style="grid-column: span 8; display: flex; flex-direction: column; gap: 1rem;" class="reveal">
            
            <!-- ALWAYS VISIBLE CORE CONFIGS -->
            <div class="side-card" style="padding: 1.5rem;">
                <h3 style="font-size: 0.82rem; font-weight: 700; color: var(--primary); margin: 0 0 1.25rem 0; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px;">
                    <i class="fas fa-file-signature me-2"></i> Core Page Configurations
                </h3>
                <div class="row" style="display: flex; flex-wrap: wrap; margin-right: -10px; margin-left: -10px;">
                    <div class="col-md-6 form-group" style="padding-right: 10px; padding-left: 10px; flex: 1; min-width: 250px; box-sizing: border-box;">
                        <label class="input-label">Page Title</label>
                        <input type="text" name="title" class="master-input" value="<?php echo $edit_page ? htmlspecialchars($edit_page['title']) : ''; ?>" placeholder="Enter page title..." required>
                    </div>
                    <div class="col-md-6 form-group" style="padding-right: 10px; padding-left: 10px; flex: 1; min-width: 250px; box-sizing: border-box;">
                        <label class="input-label">Custom URL Slug (Leave blank for auto-gen)</label>
                        <input type="text" name="slug" class="master-input" value="<?php echo $edit_page ? htmlspecialchars($edit_page['slug']) : ''; ?>" placeholder="e.g. custom-services">
                    </div>
                </div>
            </div>

            <!-- Editor Selection Tab Deck -->
            <div class="editor-tabs">
                <div class="editor-tab active" data-mode="classic"><i class="fas fa-feather me-1"></i> Classic Editor</div>
                <div class="editor-tab" data-mode="visual"><i class="fas fa-wand-magic-sparkles me-1"></i> Visual Builder</div>
            </div>

            <!-- Classic Rich Text -->
            <div id="summernote-wrap">
                <div class="side-card" style="padding: 10px; background: rgba(0,0,0,0.2);">
                    <textarea id="page-content"><?php echo $edit_page ? $edit_page['content'] : ''; ?></textarea>
                    <textarea name="content" id="page-content-raw" style="display:none;"></textarea>
                </div>
            </div>

            <!-- Visual Page Builder -->
            <div id="builder-wrap">
                <div class="builder-layout">
                    <div id="blocks">
                        <h4 style="font-size: 0.7rem; color: var(--text-muted); text-transform: uppercase; letter-spacing: 2px; margin-bottom: 15px; padding-left: 5px;">Architectural Blocks</h4>
                    </div>
                    <div id="gjs"><?php echo $edit_page ? $edit_page['content'] : ''; ?></div>
                </div>
            </div>
        </div>

        <!-- Sidebar Options -->
        <div style="grid-column: span 4; display: flex; flex-direction: column; gap: 1rem;" class="reveal">
            
            <div class="side-card">
                <h3 style="margin: 0 0 1.25rem 0; font-size: 0.82rem; font-weight: 700; color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px;">Publishing status</h3>
                <label class="input-label">Status</label>
                <select name="status" class="master-input" style="cursor: pointer; border-color: var(--border-color); background: var(--bg-input);">
                    <option value="Published" <?php echo $edit_page && $edit_page['status'] === 'Published' ? 'selected' : ''; ?>>Active Architecture</option>
                    <option value="Draft" <?php echo $edit_page && $edit_page['status'] === 'Draft' ? 'selected' : ''; ?>>Draft Module</option>
                </select>
            </div>

            <div class="side-card">
                <h3 style="margin: 0 0 1.25rem 0; font-size: 0.82rem; font-weight: 700; color: var(--primary); border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; text-transform: uppercase; letter-spacing: 0.5px;">SEO Metadata</h3>
                
                <label class="input-label">Meta Description</label>
                <textarea name="meta_description" class="master-input" rows="4" placeholder="Brief summary for search engines..." style="height: auto !important; min-height: 100px; resize: vertical;"><?php echo $edit_page ? htmlspecialchars($edit_page['meta_description'] ?? '') : ''; ?></textarea>
                
                <label class="input-label">Keywords</label>
                <input type="text" name="meta_keywords" class="master-input" value="<?php echo $edit_page ? htmlspecialchars($edit_page['meta_keywords'] ?? '') : ''; ?>" placeholder="e.g. tools, services, web">
            </div>

            <?php if ($edit_page): ?>
            <div class="side-card" style="background: rgba(255,255,255,0.01); border: 1px solid var(--border-color);">
                <p style="font-size: 0.8rem; color: var(--text-muted); line-height: 1.6; margin: 0;">
                    <i class="fas fa-calendar-days me-1"></i> Drafted: <?php echo date('M d, Y H:i', strtotime($edit_page['created_at'])); ?><br>
                    <i class="fas fa-clock-rotate-left me-1"></i> Last Refined: <?php echo date('M d, Y H:i', strtotime($edit_page['updated_at'])); ?>
                </p>
            </div>
            <?php endif; ?>
        </div>
    </form>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
