<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-12">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-exchange-alt text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Binary Converter</h4>
                        <p class="text-muted small mb-0">Switch between 0s/1s and Text.</p>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold text-uppercase mb-2">Text Content</label>
                        <textarea id="bin-text" class="form-control-premium" rows="10" placeholder="Type text here..." oninput="handleText()"></textarea>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="text-muted small fw-bold text-uppercase">Binary Result</label>
                            <button onclick="copyBin()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy"></i></button>
                        </div>
                        <textarea id="bin-binary" class="form-control-premium font-monospace" rows="10" placeholder="01001000 01101001" oninput="handleBinary()"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
.btn-glass-modern { background: rgba(255,255,255,0.1); border: none; padding: 8px 15px; border-radius: 8px; color: #fff; }
</style>

<script>
function handleText() {
    const text = document.getElementById('bin-text').value;
    const bin = document.getElementById('bin-binary');
    if(!text) { bin.value = ""; return; }
    
    bin.value = text.split('').map(char => {
        return char.charCodeAt(0).toString(2).padStart(8, '0');
    }).join(' ');
}

function handleBinary() {
    const bin = document.getElementById('bin-binary').value.trim();
    const text = document.getElementById('bin-text');
    if(!bin) { text.value = ""; return; }

    try {
        const decoded = bin.split(' ').map(b => String.fromCharCode(parseInt(b, 2))).join('');
        text.value = decoded;
    } catch (e) {
        // Silent error while typing
    }
}

function copyBin() {
    const el = document.getElementById('bin-binary');
    el.select();
    document.execCommand('copy');
    alert("Binary copied!");
}
</script>
