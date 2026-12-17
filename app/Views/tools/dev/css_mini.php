<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fab fa-css3-alt text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">CSS Minifier</h4>
                        <p class="text-muted small mb-0">Compress CSS for faster loading.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2 d-flex justify-content-between">
                        Raw CSS Content
                        <span id="raw-size" class="text-muted">0 KB</span>
                    </label>
                    <textarea id="css-input" class="form-control-premium font-monospace" rows="15" placeholder="Paste your CSS here..." oninput="minifyCSS()"></textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Minified Output</h5>
                    <div class="d-flex align-items-center gap-3">
                        <span id="mini-size" class="badge bg-success bg-opacity-10 text-success">0 KB</span>
                        <button onclick="copyCSS()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy"></i></button>
                    </div>
                </div>
                
                <textarea id="css-output" class="form-control-premium font-monospace" rows="15" readonly style="font-size: 0.8rem; background: rgba(0,0,0,0.4); line-height: 1.5; color: #10b981;"></textarea>

                <div class="mt-4">
                    <button onclick="downloadCSS()" class="btn btn-primary-premium w-100 py-3">
                        <i class="fas fa-download me-2"></i> DOWNLOAD MINI.CSS
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px 20px; border-radius: 12px; outline: none; transition: 0.3s; }
.btn-glass-modern { background: rgba(255,255,255,0.1); color: #fff; border: none; padding: 8px 15px; border-radius: 8px; }
.btn-primary-premium { background: var(--primary); color: #fff; border: none; font-weight: 700; border-radius: 12px; }
</style>

<script>
function minifyCSS() {
    const input = document.getElementById('css-input').value;
    const output = document.getElementById('css-output');
    
    let mini = input;
    mini = mini.replace(/\/\*[\s\S]*?\*\//g, '');  // Remove comments
    mini = mini.replace(/\s+/g, ' ');               // Collapse whitespace
    mini = mini.replace(/\s*{\s*/g, '{');          // Remove space around {
    mini = mini.replace(/\s*}\s*/g, '}');          // Remove space around }
    mini = mini.replace(/\s*:\s*/g, ':');          // Remove space around :
    mini = mini.replace(/\s*;\s*/g, ';');          // Remove space around ;
    mini = mini.replace(/;}/g, '}');               // Remove last semicolon
    mini = mini.trim();

    output.value = mini;
    
    document.getElementById('raw-size').innerText = (input.length / 1024).toFixed(2) + " KB";
    document.getElementById('mini-size').innerText = (mini.length / 1024).toFixed(2) + " KB";
}

function copyCSS() {
    const el = document.getElementById('css-output');
    el.select();
    document.execCommand('copy');
    alert("Minified CSS copied!");
}

function downloadCSS() {
    const content = document.getElementById('css-output').value;
    if(!content) return;
    const blob = new Blob([content], { type: "text/css" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "style.min.css";
    link.click();
}
</script>
