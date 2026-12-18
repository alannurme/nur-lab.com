<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <!-- Control Column -->
        <div class="col-lg-12">
            <div class="glass p-4 p-md-5 mb-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-magic text-primary"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">AI Style Editor</h4>
                            <p class="text-muted small mb-0">Merge styles and content from multiple images.</p>
                        </div>
                    </div>
                    
                    <div class="flex-grow-1 mx-md-4">
                        <textarea id="style-prompt" class="form-control-premium" rows="2" placeholder="Describe how to combine images (e.g. Apply the artistic style of Image 2 to the car in Image 1)"></textarea>
                    </div>

                    <div style="min-width: 200px;">
                        <button id="style-btn" onclick="generateStyleEdit()" class="btn btn-primary-premium w-100 py-3" <?= empty($geminiKey) ? 'disabled' : '' ?>>
                            <span id="style-btn-text"><i class="fas fa-wand-magic-sparkles me-2"></i> GENERATE</span>
                            <div id="style-btn-loader" class="spinner-border spinner-border-sm d-none" role="status"></div>
                        </button>
                    </div>
                </div>
                
                <div class="mt-3 d-flex gap-2 flex-wrap justify-content-center">
                    <span class="text-muted small">Try:</span>
                    <button class="btn btn-sm btn-outline-secondary py-0 px-2 rounded-pill" style="font-size: 0.7rem;" onclick="document.getElementById('style-prompt').value = 'Place person from Image 1 into background of Image 2'">Composite</button>
                    <button class="btn btn-sm btn-outline-secondary py-0 px-2 rounded-pill" style="font-size: 0.7rem;" onclick="document.getElementById('style-prompt').value = 'Apply the texture from Image 2 to the objects in Image 1'">Retexture</button>
                    <button class="btn btn-sm btn-outline-secondary py-0 px-2 rounded-pill" style="font-size: 0.7rem;" onclick="document.getElementById('style-prompt').value = 'Merge the artistic styles of Image 2 and 3 onto Image 1'">Cross-Style</button>
                </div>
            </div>
        </div>

        <!-- Image Upload Grid -->
        <div class="col-lg-8">
            <div class="row g-3">
                <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="col-6">
                    <div class="upload-zone-style" id="zone-<?= $i ?>" onclick="document.getElementById('file-<?= $i ?>').click()">
                        <input type="file" id="file-<?= $i ?>" class="d-none" accept="image/*" onchange="loadStyleImage(event, <?= $i ?>)">
                        <div id="placeholder-<?= $i ?>">
                            <i class="fas fa-image opacity-25 mb-2" style="font-size: 1.5rem;"></i>
                            <p class="small mb-0 fw-bold text-uppercase" style="letter-spacing: 1px; font-size: 0.65rem;">Image <?= $i . ($i === 1 ? ' (Required)' : ' (Style/Ref)') ?></p>
                        </div>
                        <div id="preview-box-<?= $i ?>" class="d-none w-100 h-100 position-relative">
                            <img id="img-src-<?= $i ?>" class="w-100 h-100 rounded-3 shadow-sm" style="object-fit: cover;">
                            <button onclick="removeStyleImage(event, <?= $i ?>)" class="btn btn-sm btn-danger rounded-circle position-absolute" style="top: -5px; right: -5px; width: 20px; height: 20px; padding: 0; font-size: 0.6rem;"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                </div>
                <?php endfor; ?>
            </div>
        </div>

        <!-- Result Preview -->
        <div class="col-lg-4">
            <div class="glass p-3 h-100 d-flex flex-column align-items-center justify-content-center text-center" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02); min-height: 350px;">
                <div id="style-result-placeholder" class="opacity-20">
                    <i class="fas fa-sparkles mb-3" style="font-size: 3rem;"></i>
                    <p class="small fw-bold text-uppercase">Result Preview</p>
                </div>
                
                <div id="style-result-container" class="d-none w-100">
                    <img id="style-result-img" class="img-fluid rounded-4 shadow-lg mb-3 w-100" style="max-height: 400px; object-fit: contain;">
                    <button onclick="downloadStyleResult()" class="btn btn-glass-modern w-100 py-3"><i class="fas fa-download me-2"></i> Download Result</button>
                </div>
            </div>
        </div>
    </div>

    <?php if (empty($geminiKey)): ?>
    <div class="alert alert-warning small mt-4 py-3 border-0 bg-warning bg-opacity-10 text-warning text-center" style="border-radius: 12px;">
        <i class="fas fa-key me-2"></i> Google Gemini API Key is missing. Please configure it in <b>Admin > Settings</b>.
    </div>
    <?php endif; ?>
</div>

<style>
.upload-zone-style { 
    height: 180px;
    border: 2px dashed rgba(255,255,255,0.1); 
    padding: 10px; 
    border-radius: 20px; 
    text-align: center; 
    cursor: pointer; 
    transition: 0.3s; 
    background: rgba(0,0,0,0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
}
.upload-zone-style:hover { border-color: var(--primary); background: rgba(var(--primary-rgb), 0.05); }
.btn-glass-modern { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 15px; font-weight: 700; transform: translateY(0); transition: 0.3s; }
.btn-glass-modern:hover { background: rgba(255,255,255,0.1); transform: translateY(-3px); }
</style>

<script>
const styleImages = [null, null, null, null, null]; // 1-indexed

function loadStyleImage(e, index) {
    const file = e.target.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = function(event) {
        styleImages[index] = event.target.result;
        document.getElementById('img-src-' + index).src = styleImages[index];
        document.getElementById('placeholder-' + index).classList.add('d-none');
        document.getElementById('preview-box-' + index).classList.remove('d-none');
    };
    reader.readAsDataURL(file);
}

function removeStyleImage(e, index) {
    if(e) e.stopPropagation();
    styleImages[index] = null;
    document.getElementById('file-' + index).value = "";
    document.getElementById('placeholder-' + index).classList.remove('d-none');
    document.getElementById('preview-box-' + index).classList.add('d-none');
}

async function generateStyleEdit() {
    const prompt = document.getElementById('style-prompt').value;
    const btn = document.getElementById('style-btn');
    const text = document.getElementById('style-btn-text');
    const loader = document.getElementById('style-btn-loader');
    
    const validImages = styleImages.filter(img => img !== null);
    
    if(validImages.length < 2) { alert("Please upload at least 2 images to combine styles."); return; }
    if(!prompt.trim()) { alert("Please describe how to merge the styles."); return; }

    btn.disabled = true;
    text.classList.add('d-none');
    loader.classList.remove('d-none');

    try {
        var formData = new FormData();
        formData.append('prompt', prompt);
        formData.append('type', 'style_edit');
        
        // Append all images
        for(let i=1; i<=4; i++) {
            if(styleImages[i]) formData.append('images[]', styleImages[i]);
        }

        const res = await fetch('<?= rtrim(site_url(), '/') ?>/api/gemini_proxy.php', {
            method: 'POST',
            body: formData
        });

        const data = await res.json();

        if (data.success && data.imageUrl) {
            document.getElementById('style-result-placeholder').classList.add('d-none');
            document.getElementById('style-result-container').classList.remove('d-none');
            document.getElementById('style-result-img').src = data.imageUrl;
            
            if (typeof gsap !== 'undefined') {
                gsap.from("#style-result-container", { y: 20, opacity: 0, duration: 0.6 });
            }
        } else {
            alert("Generation failed: " + (data.error || "Unknown error"));
        }
    } catch (err) {
        console.error(err);
        alert("An error occurred during generation.");
    } finally {
        btn.disabled = false;
        text.classList.remove('d-none');
        loader.classList.add('d-none');
    }
}

function downloadStyleResult() {
    const src = document.getElementById('style-result-img').src;
    const link = document.createElement('a');
    link.href = src;
    link.download = `ai-style-edit-${Date.now()}.png`;
    link.click();
}
</script>
