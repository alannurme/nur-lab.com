<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-fingerprint text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Advanced Multi-Hasher</h4>
                        <p class="text-muted small mb-0">Secure SHA-1, SHA-256, SHA-512 & MD5.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Input String</label>
                    <textarea id="hash-input" class="form-control-premium" rows="10" placeholder="Enter text to hash..." oninput="generateHashes()"></textarea>
                </div>
                
                <div class="p-3 rounded-3" style="background: rgba(255,255,255,0.02); border: 1px solid rgba(255,255,255,0.05);">
                    <small class="text-muted d-block mb-1"><i class="fas fa-info-circle me-1"></i> Security Note</small>
                    <p class="mb-0" style="font-size: 0.8rem; color: #94a3b8;">Hashing is a one-way process. It is used to verify data integrity and secure passwords (with salt).</p>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                
                <!-- MD5 -->
                <div class="mb-4 pb-4 border-bottom border-white border-opacity-10">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="text-muted small fw-bold text-uppercase">MD5 (Legacy)</label>
                        <button onclick="copyHash('md5-out')" class="btn btn-sm text-primary p-0"><i class="fas fa-copy"></i></button>
                    </div>
                    <textarea id="md5-out" class="form-control-premium font-monospace" rows="1" readonly style="background: rgba(0,0,0,0.4); font-size: 0.85rem; color: #10b981; border-color: rgba(16, 185, 129, 0.2);"></textarea>
                </div>

                <!-- SHA1 -->
                <div class="mb-4 pb-4 border-bottom border-white border-opacity-10">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="text-muted small fw-bold text-uppercase">SHA-1</label>
                        <button onclick="copyHash('sha1-out')" class="btn btn-sm text-primary p-0"><i class="fas fa-copy"></i></button>
                    </div>
                    <textarea id="sha1-out" class="form-control-premium font-monospace" rows="1" readonly style="background: rgba(0,0,0,0.4); font-size: 0.85rem; color: #3b82f6; border-color: rgba(59, 130, 246, 0.2);"></textarea>
                </div>

                <!-- SHA256 -->
                <div class="mb-4 pb-4 border-bottom border-white border-opacity-10">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="text-muted small fw-bold text-uppercase">SHA-256 (Secure)</label>
                        <button onclick="copyHash('sha256-out')" class="btn btn-sm text-primary p-0"><i class="fas fa-copy"></i></button>
                    </div>
                    <textarea id="sha256-out" class="form-control-premium font-monospace" rows="2" readonly style="background: rgba(0,0,0,0.4); font-size: 0.85rem; color: #a855f7; border-color: rgba(168, 85, 247, 0.2);"></textarea>
                </div>

                <!-- SHA512 -->
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <label class="text-muted small fw-bold text-uppercase">SHA-512 (Ultra-Secure)</label>
                        <button onclick="copyHash('sha512-out')" class="btn btn-sm text-primary p-0"><i class="fas fa-copy"></i></button>
                    </div>
                    <textarea id="sha512-out" class="form-control-premium font-monospace" rows="3" readonly style="background: rgba(0,0,0,0.4); font-size: 0.85rem; color: #f59e0b; border-color: rgba(245, 158, 11, 0.2);"></textarea>
                </div>

            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; transition: 0.3s; }
.form-control-premium:focus { border-color: var(--primary); }
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/crypto-js/4.1.1/crypto-js.min.js"></script>
<script>
function generateHashes() {
    const input = document.getElementById('hash-input').value;
    const outputs = {
        'md5': 'md5-out',
        'sha1': 'sha1-out',
        'sha256': 'sha256-out',
        'sha512': 'sha512-out'
    };

    if(!input) {
        Object.values(outputs).forEach(id => document.getElementById(id).value = "");
        return;
    }

    document.getElementById(outputs['md5']).value = CryptoJS.MD5(input).toString();
    document.getElementById(outputs['sha1']).value = CryptoJS.SHA1(input).toString();
    document.getElementById(outputs['sha256']).value = CryptoJS.SHA256(input).toString();
    document.getElementById(outputs['sha512']).value = CryptoJS.SHA512(input).toString();
}

function copyHash(id) {
    const el = document.getElementById(id);
    if(!el.value) return;
    el.select();
    document.execCommand('copy');
    
    // Feedback
    const btn = event.currentTarget;
    const originalContent = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i>';
    btn.style.color = "#10b981";
    setTimeout(() => {
        btn.innerHTML = originalContent;
        btn.style.color = "";
    }, 1500);
}
</script>
