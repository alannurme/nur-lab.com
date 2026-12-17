<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-expand-arrows-alt text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Image Resizer</h4>
                        <p class="text-muted small mb-0">Fast, local browser-based resizing.</p>
                    </div>
                </div>

                <div class="upload-zone mb-4" id="drop-zone" onclick="document.getElementById('file-input').click()">
                    <input type="file" id="file-input" class="d-none" accept="image/*" onchange="loadFile(event)">
                    <i class="fas fa-image mb-3" style="font-size: 3rem; color: var(--primary);"></i>
                    <p class="mb-1">Select Image to Resize</p>
                </div>

                <div id="resize-controls" class="d-none">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="text-muted small fw-bold text-uppercase mb-2">Width (px)</label>
                            <input type="number" id="res-w" class="form-control-premium" oninput="resizeImage()">
                        </div>
                        <div class="col-6">
                            <label class="text-muted small fw-bold text-uppercase mb-2">Height (px)</label>
                            <input type="number" id="res-h" class="form-control-premium" oninput="resizeImage()">
                        </div>
                    </div>
                    <button onclick="downloadResized()" class="btn btn-primary-premium w-100 py-3 mt-4">
                        <i class="fas fa-download me-2"></i> DOWNLOAD RESIZED
                    </button>
                </div>
            </div>
        </div>

        <div class="col-lg-6 text-center">
            <div class="glass p-4 h-100 d-flex align-items-center justify-content-center" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <canvas id="res-canvas" class="d-none" style="max-width: 100%; max-height: 500px; border-radius: 15px;"></canvas>
                <div id="res-placeholder" class="opacity-25">Preview will appear here...</div>
            </div>
        </div>
    </div>
</div>

<style>
.upload-zone { border: 2px dashed rgba(255,255,255,0.1); padding: 40px; border-radius: 20px; text-align: center; cursor: pointer; transition: 0.3s; }
.upload-zone:hover { border-color: var(--primary); background: rgba(255,255,255,0.03); }
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px; border-radius: 12px; outline: none; }
</style>

<script>
let originalImg = null;

function loadFile(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    const reader = new FileReader();
    reader.onload = function(event) {
        originalImg = new Image();
        originalImg.onload = function() {
            document.getElementById('res-w').value = originalImg.width;
            document.getElementById('res-h').value = originalImg.height;
            document.getElementById('resize-controls').classList.remove('d-none');
            document.getElementById('res-placeholder').classList.add('d-none');
            document.getElementById('res-canvas').classList.remove('d-none');
            resizeImage();
        };
        originalImg.src = event.target.result;
    };
    reader.readAsDataURL(file);
}

function resizeImage() {
    if(!originalImg) return;
    const w = parseInt(document.getElementById('res-w').value) || 1;
    const h = parseInt(document.getElementById('res-h').value) || 1;
    const canvas = document.getElementById('res-canvas');
    const ctx = canvas.getContext('2d');
    
    canvas.width = w;
    canvas.height = h;
    ctx.drawImage(originalImg, 0, 0, w, h);
}

function downloadResized() {
    const canvas = document.getElementById('res-canvas');
    const link = document.createElement('a');
    link.download = 'resized-image.png';
    link.href = canvas.toDataURL();
    link.click();
}
</script>
