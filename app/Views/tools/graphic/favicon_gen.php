<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-star text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Favicon Generator</h4>
                        <p class="text-muted small mb-0">Create favicons from any image.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Upload Image</label>
                    <input type="file" id="favicon-upload" accept="image/*" class="form-control-premium mb-3" onchange="loadFavicon()">
                    
                    <div class="row g-3 mt-3">
                        <div class="col-6">
                            <label class="text-muted small mb-2">Size</label>
                            <select id="favicon-size" class="form-control-premium">
                                <option value="16">16x16 (Browser)</option>
                                <option value="32" selected>32x32 (Standard)</option>
                                <option value="64">64x64 (HD)</option>
                                <option value="128">128x128 (Retina)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small mb-2">Format</label>
                            <select id="favicon-format" class="form-control-premium">
                                <option value="png">PNG</option>
                                <option value="ico">ICO</option>
                            </select>
                        </div>
                    </div>
                </div>

                <button onclick="generateFavicon()" id="gen-btn" class="btn btn-primary-premium w-100 py-3">
                    <i class="fas fa-magic me-2"></i> GENERATE FAVICON
                </button>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4">Preview</h5>
                
                <div id="favicon-preview" class="text-center p-5 rounded-4 mb-4" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); min-height: 300px; display: flex; align-items: center; justify-content: center;">
                    <div class="text-muted">
                        <i class="fas fa-image" style="font-size: 3rem; opacity: 0.3;"></i>
                        <p class="mt-3 mb-0">Upload an image to preview</p>
                    </div>
                </div>

                <button onclick="downloadFavicon()" id="dl-btn" class="btn btn-outline-primary w-100 py-3" disabled>
                    <i class="fas fa-download me-2"></i> DOWNLOAD FAVICON
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 18px; border-radius: 12px; outline: none; }
.btn-primary-premium { background: var(--primary); color: #fff; border: none; font-weight: 700; border-radius: 12px; }
</style>

<script>
let faviconCanvas = null;
let faviconDataURL = null;

function loadFavicon() {
    const file = document.getElementById('favicon-upload').files[0];
    if(!file) return;
    
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            const preview = document.getElementById('favicon-preview');
            preview.innerHTML = `<img src="${e.target.result}" style="max-width: 100%; max-height: 250px; border-radius: 15px;">`;
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function generateFavicon() {
    const file = document.getElementById('favicon-upload').files[0];
    if(!file) { alert("Please upload an image first"); return; }
    
    const size = parseInt(document.getElementById('favicon-size').value);
    const format = document.getElementById('favicon-format').value;
    
    const reader = new FileReader();
    reader.onload = function(e) {
        const img = new Image();
        img.onload = function() {
            const canvas = document.createElement('canvas');
            canvas.width = size;
            canvas.height = size;
            const ctx = canvas.getContext('2d');
            
            ctx.drawImage(img, 0, 0, size, size);
            
            faviconCanvas = canvas;
            faviconDataURL = canvas.toDataURL('image/' + (format === 'ico' ? 'png' : format));
            
            const preview = document.getElementById('favicon-preview');
            preview.innerHTML = `
                <div>
                    <img src="${faviconDataURL}" style="max-width: 200px; image-rendering: pixelated; border: 2px solid var(--primary); border-radius: 15px; box-shadow: 0 10px 30px rgba(var(--primary-rgb), 0.3);">
                    <p class="text-success mt-3 mb-0"><i class="fas fa-check-circle me-2"></i> Favicon Generated (${size}x${size})</p>
                </div>
            `;
            
            document.getElementById('dl-btn').disabled = false;
        };
        img.src = e.target.result;
    };
    reader.readAsDataURL(file);
}

function downloadFavicon() {
    if(!faviconDataURL) return;
    
    const format = document.getElementById('favicon-format').value;
    const link = document.createElement('a');
    link.download = 'favicon.' + format;
    link.href = faviconDataURL;
    link.click();
}
</script>
