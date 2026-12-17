<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-unlock text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Base64 Decoder</h4>
                        <p class="text-muted small mb-0">Decode data strings back to text.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Base64 Input</label>
                    <textarea id="decode-input" class="form-control-premium font-monospace" rows="12" placeholder="SGVsbG8gV29ybGQ=" oninput="handleDecode()"></textarea>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Decoded Text</h5>
                    <button onclick="copyDecoded()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy"></i></button>
                </div>
                
                <textarea id="decode-output" class="form-control-premium font-monospace" rows="12" readonly style="background: rgba(0,0,0,0.4); color: #10b981;"></textarea>
                
                <div id="decode-error" class="mt-3 text-danger small d-none">
                    <i class="fas fa-exclamation-triangle me-1"></i> Invalid Base64 string detected.
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
.btn-glass-modern { background: rgba(255,255,255,0.1); color: #fff; border: none; padding: 8px 15px; border-radius: 8px; }
</style>

<script>
function handleDecode() {
    const input = document.getElementById('decode-input').value.trim();
    const output = document.getElementById('decode-output');
    const error = document.getElementById('decode-error');
    
    if(!input) {
        output.value = "";
        error.classList.add('d-none');
        return;
    }

    try {
        output.value = atob(input);
        error.classList.add('d-none');
        output.style.borderColor = "rgba(255,255,255,0.1)";
    } catch (e) {
        output.value = "";
        error.classList.remove('d-none');
        output.style.borderColor = "#ef4444";
    }
}

function copyDecoded() {
    const el = document.getElementById('decode-output');
    if(!el.value) return;
    el.select();
    document.execCommand('copy');
    alert("Decoded text copied!");
}
</script>
