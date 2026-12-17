<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <!-- Input Area -->
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-code text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Base64 Engine</h4>
                        <p class="text-muted small mb-0">Decode and Encode any string instantly.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Input Data</label>
                    <textarea id="base64-input" class="form-control-premium" rows="12" placeholder="Enter text to encode or decode..." oninput="autoProcess()"></textarea>
                </div>

                <div class="d-flex gap-2">
                    <button onclick="processBase64('encode')" class="btn btn-primary flex-grow-1 py-3 fw-bold" style="border-radius: 12px;">
                        <i class="fas fa-lock me-2"></i> Encode
                    </button>
                    <button onclick="processBase64('decode')" class="btn btn-secondary flex-grow-1 py-3 fw-bold" style="border-radius: 12px; background: rgba(255,255,255,0.05);">
                        <i class="fas fa-unlock me-2"></i> Decode
                    </button>
                </div>
            </div>
        </div>

        <!-- Output Area -->
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <label class="text-muted small fw-bold text-uppercase">Resulting Output</label>
                    <div class="d-flex gap-2">
                        <button onclick="copyBase64()" class="btn btn-primary-lite btn-sm" title="Copy"><i class="fas fa-copy"></i></button>
                        <button onclick="clearAll()" class="btn btn-secondary btn-sm" style="background: rgba(255,255,255,0.05);"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </div>
                
                <textarea id="base64-output" class="form-control-premium font-monospace" rows="15" readonly style="background: rgba(0,0,0,0.4); font-size: 0.85rem; color: #a855f7; border-color: rgba(168, 85, 247, 0.2);"></textarea>
                
                <div class="mt-4 p-3 rounded-3" id="status-box" style="display:none; background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.2); color: #10b981; font-size: 0.85rem;">
                    <i class="fas fa-check-circle me-1"></i> Processing complete.
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
</style>

<script>
function processBase64(mode) {
    const input = document.getElementById('base64-input').value;
    const output = document.getElementById('base64-output');
    const statusBox = document.getElementById('status-box');

    if (!input) return;

    try {
        if (mode === 'encode') {
            output.value = btoa(unescape(encodeURIComponent(input)));
        } else {
            output.value = decodeURIComponent(escape(atob(input)));
        }
        statusBox.style.display = 'block';
        statusBox.innerHTML = `<i class="fas fa-check-circle me-1"></i> Success: Data ${mode}d.`;
        statusBox.style.background = 'rgba(16, 185, 129, 0.1)';
        statusBox.style.color = '#10b981';
    } catch (e) {
        output.value = "";
        statusBox.style.display = 'block';
        statusBox.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i> Error: Invalid Base64 string for decoding.';
        statusBox.style.background = 'rgba(239, 68, 68, 0.1)';
        statusBox.style.color = '#f87171';
    }
}

function autoProcess() {
    // Optional: add real-time encoding if requested, but decoding requires a full string
}

function copyBase64() {
    const el = document.getElementById('base64-output');
    if(!el.value) return;
    el.select();
    document.execCommand('copy');
    alert("Result copied to clipboard!");
}

function clearAll() {
    document.getElementById('base64-input').value = "";
    document.getElementById('base64-output').value = "";
    document.getElementById('status-box').style.display = 'none';
}
</script>
