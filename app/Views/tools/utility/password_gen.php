<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-key text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Password Generator</h4>
                        <p class="text-muted small mb-0">Secure, random, and unhackable.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <label class="text-muted small fw-bold text-uppercase">Password Length: <span id="len-val" class="text-primary">16</span></label>
                    </div>
                    <input type="range" class="form-range" id="pass-length" min="8" max="64" value="16" oninput="document.getElementById('len-val').innerText = this.value">
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <div class="p-3 rounded-4 glass-check" onclick="toggleCheck(this)">
                            <input type="checkbox" id="inc-upper" checked class="d-none">
                            <i class="fas fa-check-circle me-2"></i> Uppercase
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-4 glass-check" onclick="toggleCheck(this)">
                            <input type="checkbox" id="inc-lower" checked class="d-none">
                            <i class="fas fa-check-circle me-2"></i> Lowercase
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-4 glass-check" onclick="toggleCheck(this)">
                            <input type="checkbox" id="inc-numbers" checked class="d-none">
                            <i class="fas fa-check-circle me-2"></i> Numbers
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-4 glass-check" onclick="toggleCheck(this)">
                            <input type="checkbox" id="inc-symbols" checked class="d-none">
                            <i class="fas fa-check-circle me-2"></i> Symbols
                        </div>
                    </div>
                </div>

                <button type="button" onclick="generateSecurePassword()" class="btn btn-primary-premium w-100 py-3">
                    <i class="fas fa-sync me-2"></i> GENERATE PASSWORD
                </button>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4">Generated Result</h5>
                
                <div class="mb-4 position-relative">
                    <input type="text" id="pass-output" class="form-control-premium py-3 text-center fw-bold" readonly style="font-size: 1.2rem; letter-spacing: 2px;">
                    <button onclick="copyPass()" class="btn btn-sm btn-primary" style="position: absolute; right: 10px; top: 10px; border-radius: 8px;">
                        <i class="fas fa-copy"></i>
                    </button>
                </div>

                <div id="strength-meter" class="mb-4 d-none">
                    <label class="text-muted small fw-bold mb-2 d-block">Strength: <span id="strength-text"></span></label>
                    <div class="progress" style="height: 6px; background: rgba(255,255,255,0.05);">
                        <div id="strength-bar" class="progress-bar" role="progressbar"></div>
                    </div>
                </div>

                <div class="mt-auto p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                    <label class="text-muted small fw-bold d-block mb-3">Save to Log</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="record-title" class="form-control-premium" placeholder="Title..." style="padding: 10px;">
                        <button onclick="savePassRecord()" class="btn btn-secondary px-3" style="border-radius: 12px;"><i class="fas fa-save"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.glass-check { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); cursor: pointer; transition: 0.3s; color: rgba(255,255,255,0.4); text-align: center; font-weight: 600; font-size: 0.9rem; }
.glass-check:hover { background: rgba(255,255,255,0.08); }
.glass-check.active { background: rgba(var(--primary-rgb), 0.1); border-color: var(--primary); color: #fff; }
.glass-check.active i { color: var(--primary); }

.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px 20px; border-radius: 15px; outline: none; transition: 0.3s; }
.btn-primary-premium { background: linear-gradient(135deg, var(--primary), #991b1b); border: none; color: #fff; font-weight: 800; border-radius: 18px; box-shadow: 0 10px 25px rgba(var(--primary-rgb), 0.3); transition: 0.3s; }
.btn-primary-premium:hover { transform: translateY(-3px); box-shadow: 0 15px 35px rgba(var(--primary-rgb), 0.4); }
</style>

<script>
function toggleCheck(el) {
    el.classList.toggle('active');
    let input = el.querySelector('input');
    input.checked = !input.checked;
}

// Initial state
document.querySelectorAll('.glass-check input[checked]').forEach(i => i.parentElement.classList.add('active'));

function generateSecurePassword() {
    const length = document.getElementById('pass-length').value;
    const upper = document.getElementById('inc-upper').checked;
    const lower = document.getElementById('inc-lower').checked;
    const numbers = document.getElementById('inc-numbers').checked;
    const symbols = document.getElementById('inc-symbols').checked;

    let chars = "";
    if (upper) chars += "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
    if (lower) chars += "abcdefghijklmnopqrstuvwxyz";
    if (numbers) chars += "0123456789";
    if (symbols) chars += "!@#$%^&*()_+~`|}{[]:;?><,./-=";

    if (!chars) { alert("Select at least one option!"); return; }

    let password = "";
    for (let i = 0; i < length; i++) {
        password += chars.charAt(Math.floor(Math.random() * chars.length));
    }

    const output = document.getElementById('pass-output');
    output.value = password;
    
    // Strength meter
    let strength = 0;
    if (length >= 12) strength++;
    if (length >= 20) strength++;
    if (upper && lower) strength++;
    if (numbers && symbols) strength++;

    const meter = document.getElementById('strength-meter');
    const bar = document.getElementById('strength-bar');
    const text = document.getElementById('strength-text');
    meter.classList.remove('d-none');
    
    const colors = ['#ef4444', '#f59e0b', '#10b981', '#06b6d4'];
    const labels = ['Weak', 'Moderate', 'Strong', 'Ultra Secure'];
    
    bar.style.width = (strength + 1) * 25 + '%';
    bar.style.backgroundColor = colors[strength];
    text.innerText = labels[strength];
    text.style.color = colors[strength];

    if (typeof gsap !== 'undefined') {
        gsap.from(output, { scale: 0.9, opacity: 0, duration: 0.4, ease: "back.out" });
    }
}

function copyPass() {
    var output = document.getElementById('pass-output');
    if(!output.value) return;
    output.select();
    document.execCommand('copy');
    alert("Password copied!");
}

function savePassRecord() {
    var pass = document.getElementById('pass-output').value;
    var title = document.getElementById('record-title').value || "Generated Password";
    if (!pass) return;

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify({ type: 'password', length: pass.length, snippet: '**** (Hidden for security)' }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', { method: 'POST', body: formData })
    .then(r => r.json()).then(d => { if(d.success) alert('Record saved!'); });
}
</script>
