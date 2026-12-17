<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <!-- Input Column -->
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-file-image text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Image Converter</h4>
                        <p class="text-muted small mb-0">Transform images to Base64 code.</p>
                    </div>
                </div>

                <div class="upload-zone mb-4" id="drop-zone" onclick="document.getElementById('file-input').click()">
                    <input type="file" id="file-input" class="d-none" accept="image/*">
                    <div class="pulse-icon mb-3">
                        <i class="fas fa-cloud-upload-alt" style="font-size: 3.5rem; color: var(--primary);"></i>
                    </div>
                    <h5 class="mb-2">Drop your image here</h5>
                    <p class="text-muted small">or click to browse files</p>
                    <div class="mt-3 d-flex justify-content-center gap-2">
                        <span class="badge rounded-pill bg-dark border border-secondary px-3">PNG</span>
                        <span class="badge rounded-pill bg-dark border border-secondary px-3">JPG</span>
                        <span class="badge rounded-pill bg-dark border border-secondary px-3">WEBP</span>
                    </div>
                </div>

                <div id="image-preview-container" class="mb-4 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="text-muted small fw-bold text-uppercase">Preview</label>
                        <button onclick="removeImage()" class="btn btn-sm text-danger p-0"><i class="fas fa-times me-1"></i> Remove</button>
                    </div>
                    <div class="preview-box glass p-3 rounded-4 text-center" style="background: rgba(0,0,0,0.2);">
                        <img id="image-preview" src="" style="max-width: 100%; max-height: 250px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
                        <div id="file-info" class="mt-3 text-muted small"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Output Column -->
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Data URI / Base64</h5>
                    <div class="d-flex gap-2">
                        <button onclick="copyBase64()" class="btn btn-sm btn-glass-modern" id="copy-btn">
                            <i class="fas fa-copy me-1"></i> COPY
                        </button>
                    </div>
                </div>
                
                <textarea id="base64-output" class="form-control-premium font-monospace mb-4" rows="12" readonly placeholder="Base64 code will appear here after upload..." style="font-size: 0.75rem; background: rgba(0,0,0,0.4); line-height: 1.5;"></textarea>
                
                <div class="d-grid gap-3">
                    <button onclick="downloadBase64Txt()" class="btn btn-primary-premium py-3">
                        <i class="fas fa-file-download me-2"></i> DOWNLOAD TXT FILE
                    </button>
                    
                    <div class="mt-4 p-4 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05);">
                        <label class="d-block text-muted small fw-bold text-uppercase mb-3">Save Result</label>
                        <div class="d-flex gap-2">
                            <input type="text" id="record-title" class="form-control-premium" placeholder="Title..." style="padding: 10px 15px;">
                            <button type="button" id="record-save-btn" onclick="saveImageRecord()" class="btn btn-secondary px-4" style="border-radius: 12px; white-space: nowrap;">
                                <i class="fas fa-save"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.upload-zone {
    border: 2px dashed rgba(255,255,255,0.15);
    border-radius: 25px;
    padding: 60px 40px;
    text-align: center;
    cursor: pointer;
    transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
    background: rgba(255,255,255,0.02);
}
.upload-zone:hover, .upload-zone.dragover {
    border-color: var(--primary);
    background: rgba(var(--primary-rgb), 0.08);
    transform: scale(1.02);
}
.pulse-icon { animation: pulse 2s infinite; }
@keyframes pulse {
    0% { transform: scale(1); opacity: 1; }
    50% { transform: scale(1.1); opacity: 0.7; }
    100% { transform: scale(1); opacity: 1; }
}

.form-control-premium {
    width: 100%;
    background: rgba(0,0,0,0.3);
    border: 1px solid rgba(255,255,255,0.1);
    color: #fff;
    padding: 15px 20px;
    border-radius: 15px;
    outline: none;
}

.btn-glass-modern {
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.1);
    color: #fff;
    padding: 8px 20px;
    border-radius: 12px;
    font-weight: 600;
    transition: 0.3s;
}
.btn-glass-modern:hover { background: var(--primary); border-color: var(--primary); }

.btn-primary-premium {
    background: linear-gradient(135deg, var(--primary), #991b1b);
    border: none;
    color: #fff;
    font-weight: 700;
    border-radius: 15px;
    box-shadow: 0 10px 25px rgba(var(--primary-rgb), 0.3);
    transition: 0.3s;
}
.btn-primary-premium:hover { transform: translateY(-3px); box-shadow: 0 15px 30px rgba(var(--primary-rgb), 0.4); }

.d-none { display: none !important; }
</style>

<script>
var currentBase64 = "";

document.getElementById('file-input').addEventListener('change', function(e) {
    if (e.target.files.length) handleFile(e.target.files[0]);
});

var dropZone = document.getElementById('drop-zone');
dropZone.addEventListener('dragover', function(e) { e.preventDefault(); this.classList.add('dragover'); });
dropZone.addEventListener('dragleave', function() { this.classList.remove('dragover'); });
dropZone.addEventListener('drop', function(e) {
    e.preventDefault();
    this.classList.remove('dragover');
    if (e.dataTransfer.files.length) handleFile(e.dataTransfer.files[0]);
});

function handleFile(file) {
    if (!file.type.startsWith('image/')) {
        alert("Please upload a valid image file!");
        return;
    }

    var reader = new FileReader();
    reader.onload = function(e) {
        currentBase64 = e.target.result;
        document.getElementById('base64-output').value = currentBase64;
        document.getElementById('image-preview').src = currentBase64;
        document.getElementById('image-preview-container').classList.remove('d-none');
        document.getElementById('file-info').innerText = file.name + ' (' + Math.round(file.size / 1024) + ' KB)';
        
        if (typeof gsap !== 'undefined') {
            gsap.from("#image-preview-container", { y: 30, opacity: 0, duration: 0.6, ease: "back.out" });
        }
    };
    reader.readAsDataURL(file);
}

function removeImage() {
    currentBase64 = "";
    document.getElementById('base64-output').value = "";
    document.getElementById('image-preview-container').classList.add('d-none');
    document.getElementById('file-input').value = "";
}

function copyBase64() {
    var output = document.getElementById('base64-output');
    if(!output.value) return;
    output.select();
    document.execCommand('copy');
    
    var btn = document.getElementById('copy-btn');
    var original = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check me-1"></i> COPIED!';
    setTimeout(() => { btn.innerHTML = original; }, 2000);
}

function downloadBase64Txt() {
    if (!currentBase64) {
        alert("Please convert an image first!");
        return;
    }
    var blob = new Blob([currentBase64], { type: "text/plain" });
    var link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "image_base64_data.txt";
    link.click();
}

function saveImageRecord() {
    var title = document.getElementById('record-title').value || "Image Base64 Record";
    if (!currentBase64) {
        alert("Please upload an image first!");
        return;
    }

    var saveBtn = document.getElementById('record-save-btn');
    var originalHTML = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify({ type: 'image_base64', length: currentBase64.length, preview: 'Image converted to Base64' }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            saveBtn.innerHTML = '<i class="fas fa-check"></i>';
            saveBtn.classList.remove('btn-secondary');
            saveBtn.classList.add('btn-success');
            setTimeout(() => {
                saveBtn.innerHTML = originalHTML;
                saveBtn.classList.remove('btn-success');
                saveBtn.classList.add('btn-secondary');
                saveBtn.disabled = false;
            }, 2000);
        } else {
            alert("Error: " + data.message);
            saveBtn.innerHTML = originalHTML;
            saveBtn.disabled = false;
        }
    });
}
</script>
