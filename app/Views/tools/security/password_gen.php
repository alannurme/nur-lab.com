<div class="tool-premium-wrapper">
    <div class="row g-4 justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-key text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Strong Password Generator</h4>
                        <p class="text-muted small mb-0">Create cryptographically secure passwords instantly.</p>
                    </div>
                </div>

                <!-- Password Output -->
                <div class="mb-4">
                    <div class="d-flex gap-2">
                        <input type="text" id="password-output" class="form-control-premium text-center fw-bold" readonly style="font-size: 1.5rem; letter-spacing: 2px; color: #a855f7; background: rgba(0,0,0,0.4);">
                        <button onclick="generatePassword()" class="btn btn-primary-lite" style="width: 60px; border-radius: 12px;"><i class="fas fa-sync-alt"></i></button>
                    </div>
                </div>

                <!-- Controls -->
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="mb-4">
                            <div class="d-flex justify-content-between mb-2">
                                <label class="text-muted small fw-bold">Length: <span id="length-val">16</span></label>
                            </div>
                            <input type="range" id="pass-length" min="8" max="64" value="16" class="w-100 accent-primary" oninput="updateLength(this.value)">
                        </div>
                        
                        <div class="d-grid gap-2">
                            <label class="d-flex align-items-center gap-2 cursor-pointer p-3 glass-check rounded-3">
                                <input type="checkbox" id="inc-upper" checked onchange="generatePassword()">
                                <span>Include Uppercase (A-Z)</span>
                            </label>
                            <label class="d-flex align-items-center gap-2 cursor-pointer p-3 glass-check rounded-3">
                                <input type="checkbox" id="inc-lower" checked onchange="generatePassword()">
                                <span>Include Lowercase (a-z)</span>
                            </label>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="d-grid gap-2 mt-md-0">
                             <label class="d-flex align-items-center gap-2 cursor-pointer p-3 glass-check rounded-3">
                                <input type="checkbox" id="inc-numbers" checked onchange="generatePassword()">
                                <span>Include Numbers (0-9)</span>
                            </label>
                            <label class="d-flex align-items-center gap-2 cursor-pointer p-3 glass-check rounded-3">
                                <input type="checkbox" id="inc-symbols" checked onchange="generatePassword()">
                                <span>Include Special symbols (!@#$%)</span>
                            </label>
                            
                            <button onclick="copyPassword()" class="btn btn-primary w-100 py-3 mt-3 fw-bold" style="border-radius: 14px;">
                                <i class="fas fa-copy me-2"></i> Copy Password
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
.glass-check { border: 1px solid rgba(255,255,255,0.05); background: rgba(255,255,255,0.02); transition: 0.3s; }
.glass-check:hover { background: rgba(255,255,255,0.05); border-color: var(--primary); }
.accent-primary { accent-color: var(--primary); }
</style>

<script>
function updateLength(val) {
    document.getElementById('length-val').innerText = val;
    generatePassword();
}

function generatePassword() {
    const length = document.getElementById('pass-length').value;
    const incUpper = document.getElementById('inc-upper').checked;
    const incLower = document.getElementById('inc-lower').checked;
    const incNumbers = document.getElementById('inc-numbers').checked;
    const incSymbols = document.getElementById('inc-symbols').checked;

    const upper = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    const lower = 'abcdefghijklmnopqrstuvwxyz';
    const numbers = '0123456789';
    const symbols = '!@#$%^&*()_+~`|}{[]:;?><,./-=';

    let charPool = '';
    if (incUpper) charPool += upper;
    if (incLower) charPool += lower;
    if (incNumbers) charPool += numbers;
    if (incSymbols) charPool += symbols;

    if (charPool === '') {
        document.getElementById('password-output').value = "Select Option";
        return;
    }

    let password = '';
    for (let i = 0; i < length; i++) {
        const randomIndex = Math.floor(Math.random() * charPool.length);
        password += charPool[randomIndex];
    }

    document.getElementById('password-output').value = password;
}

function copyPassword() {
    const el = document.getElementById('password-output');
    if(!el.value || el.value === "Select Option") return;
    el.select();
    document.execCommand('copy');
    
    const btn = event.currentTarget;
    const oldText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check me-2"></i> Copied!';
    btn.classList.replace('btn-primary', 'btn-success');
    
    setTimeout(() => {
        btn.innerHTML = oldText;
        btn.classList.replace('btn-success', 'btn-primary');
    }, 2000);
}

// Initial generate
generatePassword();
</script>
