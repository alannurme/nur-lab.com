<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <!-- Configuration Column -->
        <div class="col-lg-5">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-magic text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">AI BG Remover</h4>
                        <p class="text-muted small mb-0">Professional background removal in seconds.</p>
                    </div>
                </div>

                <!-- Browser Check -->
                <div id="sab-warning" class="alert alert-warning d-none border-0 bg-warning bg-opacity-10 text-warning mb-4" style="border-radius: 15px; font-size: 0.85rem;">
                    <i class="fas fa-exclamation-triangle me-2"></i> 
                    <strong>Localhost Note:</strong> High-speed AI requires a secure context. If it fails, try using Chrome/Edge on an HTTPS connection or check console for CORS errors.
                </div>

                <!-- Input Image -->
                <div class="mb-5">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Upload Image</label>
                    <div class="upload-zone" id="bg-drop-zone" onclick="triggerFileInput()">
                        <input type="file" id="bg-input" class="d-none" accept="image/*" onchange="previewImage(event)">
                        <div id="bg-placeholder">
                            <i class="fas fa-image mb-3" style="font-size: 2.5rem; opacity: 0.3;"></i>
                            <p class="mb-0 opacity-50">Drop your image here or click</p>
                        </div>
                        <div id="bg-preview-box" class="d-none position-relative">
                            <img id="bg-preview-src" class="img-fluid rounded-4 shadow-sm" style="max-height: 200px;">
                            <button onclick="removeSelectedImage(event)" class="btn btn-sm btn-danger rounded-circle position-absolute" style="top: -10px; right: -10px; z-index: 10;"><i class="fas fa-times"></i></button>
                        </div>
                    </div>
                </div>

                <div id="processing-status" class="alert alert-info d-none border-0 bg-info bg-opacity-10 text-info" style="border-radius: 15px;">
                    <div class="d-flex align-items-center gap-3">
                        <div class="spinner-border spinner-border-sm" role="status"></div>
                        <span class="small fw-bold" id="status-text">Initializing AI Engine...</span>
                    </div>
                </div>

                <button id="bg-remove-btn" onclick="startBackgroundRemoval()" class="btn btn-primary-premium w-100 py-3" disabled>
                    <span><i class="fas fa-eraser me-2"></i> REMOVE BACKGROUND</span>
                </button>
                
                <p class="text-muted mt-4 small text-center"><i class="fas fa-info-circle me-1"></i> Processing happens privately in your browser.</p>
            </div>
        </div>

        <!-- Result Column -->
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 h-100 flex-column d-flex align-items-center justify-content-center text-center" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02); min-height: 500px;">
                <div id="bg-result-placeholder" class="opacity-20 py-5">
                    <div class="mb-4" style="font-size: 6rem; position: relative; display: inline-block;">
                        <i class="fas fa-image"></i>
                        <i class="fas fa-slash position-absolute" style="top: 0; left: 0; transform: scale(0.8);"></i>
                    </div>
                    <p class="h5 fw-bold">Clean & Transparent</p>
                    <p class="small text-muted">A clear, transparent background will appear here.</p>
                </div>
                
                <div id="bg-result-container" class="d-none w-100">
                    <div class="transparent-checkerboard p-3 rounded-4 mb-4 shadow-lg border border-white border-opacity-10">
                        <img id="bg-result-img" class="img-fluid rounded-3 w-100" style="max-height: 600px; object-fit: contain;">
                    </div>
                    <div class="d-flex gap-3 justify-content-center">
                        <button onclick="downloadBgResult()" class="btn btn-primary-lite px-5 py-3 fw-bold"><i class="fas fa-download me-2"></i> DOWNLOAD PNG</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.upload-zone { border: 2px dashed rgba(255,255,255,0.1); padding: 40px 20px; border-radius: 24px; text-align: center; cursor: pointer; transition: 0.3s; background: rgba(0,0,0,0.2); }
.upload-zone:hover { border-color: var(--primary); background: rgba(99, 102, 241, 0.05); }
.transparent-checkerboard { 
    background-image: 
        linear-gradient(45deg, rgba(255,255,255,0.05) 25%, transparent 25%), 
        linear-gradient(-45deg, rgba(255,255,255,0.05) 25%, transparent 25%), 
        linear-gradient(45deg, transparent 75%, rgba(255,255,255,0.05) 75%), 
        linear-gradient(-45deg, transparent 75%, rgba(255,255,255,0.05) 75%);
    background-size: 20px 20px;
    background-position: 0 0, 0 10px, 10px -10px, -10px 0px;
    background-color: rgba(0,0,0,0.2);
}
</style>

<script>
// Check for SharedArrayBuffer (Localhost issue)
if (!window.SharedArrayBuffer) {
    document.getElementById('sab-warning').classList.remove('d-none');
}

let currentBgFile = null;
let bgRemovalEngine = null;

function triggerFileInput() {
    document.getElementById('bg-input').click();
}

function previewImage(e) {
    const file = e.target.files[0];
    if (!file) return;
    
    currentBgFile = file;
    const reader = new FileReader();
    reader.onload = function(event) {
        document.getElementById('bg-preview-src').src = event.target.result;
        document.getElementById('bg-placeholder').classList.add('d-none');
        document.getElementById('bg-preview-box').classList.remove('d-none');
        document.getElementById('bg-remove-btn').disabled = false;
        
        // Reset results
        document.getElementById('bg-result-placeholder').classList.remove('d-none');
        document.getElementById('bg-result-container').classList.add('d-none');
    };
    reader.readAsDataURL(file);
}

function removeSelectedImage(e) {
    if(e) e.stopPropagation();
    currentBgFile = null;
    document.getElementById('bg-input').value = "";
    document.getElementById('bg-placeholder').classList.remove('d-none');
    document.getElementById('bg-preview-box').classList.add('d-none');
    document.getElementById('bg-remove-btn').disabled = true;
}

function downloadBgResult() {
    const src = document.getElementById('bg-result-img').src;
    if(!src) return;
    const link = document.createElement('a');
    link.href = src;
    link.download = `no-bg-${Date.now()}.png`;
    link.click();
}

async function startBackgroundRemoval() {
    if (!currentBgFile) return;

    const btn = document.getElementById('bg-remove-btn');
    const status = document.getElementById('processing-status');
    const resultContainer = document.getElementById('bg-result-container');
    const resultPlaceholder = document.getElementById('bg-result-placeholder');
    const resultImg = document.getElementById('bg-result-img');
    const statusText = document.getElementById('status-text');

    btn.disabled = true;
    status.classList.remove('d-none');

    try {
        if (!bgRemovalEngine) {
            statusText.innerText = "Downloading AI Engine (20MB+)...";
            const module = await import('https://cdn.jsdelivr.net/npm/@imgly/background-removal@1.4.5/+esm');
            bgRemovalEngine = module.default;
        }

        statusText.innerText = "Slicing through pixels... Please wait.";
        
        const blob = await bgRemovalEngine(currentBgFile, {
            debug: false,
            model: 'small',
            proxyToWorker: false, // Force main thread to avoid SharedArrayBuffer issues on localhost
            publicPath: 'https://cdn.jsdelivr.net/npm/@imgly/background-removal@1.4.5/dist/'
        });
        
        const url = URL.createObjectURL(blob);
        resultImg.src = url;
        
        resultPlaceholder.classList.add('d-none');
        resultContainer.classList.remove('d-none');
        
        if (typeof gsap !== 'undefined') {
            gsap.from("#bg-result-container", { scale: 0.95, opacity: 0, duration: 0.8, ease: "back.out(1.7)" });
        }

    } catch (error) {
        console.error("BG Removal Error:", error);
        let errorMsg = error.message || "Unknown AI error";
        alert("AI Processing Error: " + errorMsg + "\n\nTry using Chrome/Edge or ensuring HTTPS if on localhost.");
    } finally {
        btn.disabled = false;
        status.classList.add('d-none');
    }
}
</script>
