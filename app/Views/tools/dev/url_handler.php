<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-12">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-link text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">URL Encoder & Decoder</h4>
                        <p class="text-muted small mb-0">Safe data handling for web URLs.</p>
                    </div>
                </div>

                <textarea id="url-input" class="form-control-premium mb-4" rows="6" placeholder="Enter URL or text here..." oninput="processURL()"></textarea>

                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <label class="text-muted small fw-bold text-uppercase">Encoded Result</label>
                                <button onclick="copyURL('url-encoded')" class="btn btn-sm text-primary p-0"><i class="fas fa-copy"></i></button>
                            </div>
                            <textarea id="url-encoded" class="form-control-premium font-monospace" rows="4" readonly style="background: rgba(0,0,0,0.4);"></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <label class="text-muted small fw-bold text-uppercase">Decoded Result</label>
                                <button onclick="copyURL('url-decoded')" class="btn btn-sm text-primary p-0"><i class="fas fa-copy"></i></button>
                            </div>
                            <textarea id="url-decoded" class="form-control-premium font-monospace" rows="4" readonly style="background: rgba(0,0,0,0.4);"></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
</style>

<script>
function processURL() {
    const input = document.getElementById('url-input').value;
    const encoded = document.getElementById('url-encoded');
    const decoded = document.getElementById('url-decoded');
    
    if(!input) {
        encoded.value = "";
        decoded.value = "";
        return;
    }

    encoded.value = encodeURIComponent(input);
    try {
        decoded.value = decodeURIComponent(input);
    } catch (e) {
        decoded.value = "Error: Invalid encoding.";
    }
}

function copyURL(id) {
    const el = document.getElementById(id);
    if(!el.value) return;
    el.select();
    document.execCommand('copy');
    alert("Copied!");
}
</script>
