<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <!-- Configuration Column -->
        <div class="col-lg-5">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-camera-retro text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">AI Photography</h4>
                        <p class="text-muted small mb-0">Transform product shots with AI.</p>
                    </div>
                </div>

                <!-- Reference Image -->
                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Reference Image (Optional)</label>
                    <div class="upload-zone" id="photography-drop" onclick="document.getElementById('photo-input').click()">
                        <input type="file" id="photo-input" class="d-none" accept="image/*" onchange="loadPhoto(event)">
                        <div id="photo-placeholder">
                            <i class="fas fa-cloud-upload-alt mb-3" style="font-size: 2rem; opacity: 0.3;"></i>
                            <p class="small mb-0 opacity-50">Upload or Drag Reference</p>
                        </div>
                        <div id="photo-preview-box" class="d-none position-relative">
                            <img id="photo-preview-src" class="img-fluid rounded-3 shadow-sm" style="max-height: 150px;">
                            <button onclick="removePhoto(event)" class="btn btn-sm btn-danger rounded-circle position-absolute" style="top: -10px; right: -10px;"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                </div>

                <!-- Dimensions -->
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="text-muted small fw-bold text-uppercase m-0">Target Dimensions</label>
                        <select id="photo-presets" class="form-control-premium py-1 px-2 mb-0" style="width: auto; font-size: 0.75rem;" onchange="applyPreset(this.value)">
                            <option value="1024x1024">Square (1:1)</option>
                            <option value="1280x720">Landscape (16:9)</option>
                            <option value="720x1280">Portrait (9:16)</option>
                        </select>
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="number" id="photo-w" class="form-control-premium" value="1024" placeholder="W">
                        </div>
                        <div class="col-6">
                            <input type="number" id="photo-h" class="form-control-premium" value="1024" placeholder="H">
                        </div>
                    </div>
                </div>

                <!-- Prompt -->
                <div class="mb-5">
                    <label class="text-muted small fw-bold text-uppercase mb-2">AI Command / Prompt</label>
                    <textarea id="photo-prompt" class="form-control-premium" rows="4" placeholder="e.g. A premium glass water bottle on a black marble table with soft studio lighting."></textarea>
                </div>

                <?php if (empty($geminiKey)): ?>
                <div class="alert alert-warning small mb-4 py-2 border-0 bg-warning bg-opacity-10 text-warning" style="border-radius: 12px;">
                    <i class="fas fa-key me-2"></i> Gemini API Key is not configured in settings.
                </div>
                <?php endif; ?>

                <button id="photo-btn" onclick="generateAIPhoto()" class="btn btn-primary-premium w-100 py-3" <?= empty($geminiKey) ? 'disabled' : '' ?>>
                    <span id="btn-text"><i class="fas fa-magic me-2"></i> GENERATE IMAGE</span>
                    <div id="btn-loader" class="spinner-border spinner-border-sm d-none" role="status"></div>
                </button>
            </div>
        </div>

        <!-- Preview Column -->
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 h-100 flex-column d-flex align-items-center justify-content-center text-center" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02); min-height: 500px;">
                <div id="result-placeholder" class="opacity-20 py-5">
                    <i class="fas fa-image mb-4" style="font-size: 5rem;"></i>
                    <p class="h5">Your AI Masterpiece</p>
                    <p class="small">Describe your product vision and let Gemini handle the rest.</p>
                </div>
                
                <div id="result-container" class="d-none w-100">
                    <div class="p-3 bg-black bg-opacity-30 rounded-4 mb-4">
                        <img id="result-img" class="img-fluid rounded-3 shadow-lg w-100" style="max-height: 600px; object-fit: contain;">
                    </div>
                    <div class="d-flex gap-3 justify-content-center">
                        <button onclick="downloadResult()" class="btn btn-glass-modern px-4"><i class="fas fa-download me-2"></i> Download</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.upload-zone { border: 2px dashed rgba(255,255,255,0.1); padding: 20px; border-radius: 15px; text-align: center; cursor: pointer; transition: 0.3s; background: rgba(0,0,0,0.2); }
.upload-zone:hover { border-color: var(--primary); background: rgba(var(--primary-rgb), 0.05); }
.btn-glass-modern { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; }
</style>

<script>
let sourceImageBase64 = null;

function loadPhoto(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = function(event) {
        sourceImageBase64 = event.target.result;
        document.getElementById('photo-preview-src').src = sourceImageBase64;
        document.getElementById('photo-placeholder').classList.add('d-none');
        document.getElementById('photo-preview-box').classList.remove('d-none');
        document.getElementById('photo-btn').innerHTML = '<i class="fas fa-edit me-2"></i> EDIT IMAGE';
    };
    reader.readAsDataURL(file);
}

function removePhoto(e) {
    if(e) e.stopPropagation();
    sourceImageBase64 = null;
    document.getElementById('photo-input').value = "";
    document.getElementById('photo-placeholder').classList.remove('d-none');
    document.getElementById('photo-preview-box').classList.add('d-none');
    document.getElementById('photo-btn').innerHTML = '<i class="fas fa-magic me-2"></i> GENERATE IMAGE';
}

function applyPreset(val) {
    const [w, h] = val.split('x');
    document.getElementById('photo-w').value = w;
    document.getElementById('photo-h').value = h;
}

async function generateAIPhoto() {
    const prompt = document.getElementById('photo-prompt').value;
    const btn = document.getElementById('photo-btn');
    const text = document.getElementById('btn-text');
    const loader = document.getElementById('btn-loader');
    
    if(!prompt.trim()) { alert("Please enter a prompt."); return; }

    btn.disabled = true;
    text.classList.add('d-none');
    loader.classList.remove('d-none');

    try {
        // Since we can't call Gemini directly from browser easily without exposing key,
        // and following the original app's logic, we should use a backend proxy.
        // For this implementation, I'll simulate a fetch to an API endpoint we'll create.
        
        var formData = new FormData();
        formData.append('prompt', prompt);
        formData.append('width', document.getElementById('photo-w').value);
        formData.append('height', document.getElementById('photo-h').value);
        if(sourceImageBase64) {
            formData.append('image', sourceImageBase64);
        }

        const res = await fetch('<?= rtrim(site_url(), '/') ?>/api/gemini_proxy.php', {
            method: 'POST',
            body: formData
        });

        const data = await res.json();

        if (data.success && data.imageUrl) {
            document.getElementById('result-placeholder').classList.add('d-none');
            document.getElementById('result-container').classList.remove('d-none');
            document.getElementById('result-img').src = data.imageUrl;
            
            if (typeof gsap !== 'undefined') {
                gsap.from("#result-container", { scale: 0.9, opacity: 0, duration: 0.6 });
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

function downloadResult() {
    const src = document.getElementById('result-img').src;
    const link = document.createElement('a');
    link.href = src;
    link.download = `ai-photography-${Date.now()}.png`;
    link.click();
}
</script>
