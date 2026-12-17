<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <!-- Input Column -->
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-font text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Text Case Converter</h4>
                        <p class="text-muted small mb-0">Switch between cases instantly.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="d-flex justify-content-between mb-2">
                        <label class="text-muted small fw-bold text-uppercase">Input Text</label>
                        <div class="text-muted small">
                            <span id="char-count" class="fw-bold text-primary">0</span> chars | <span id="word-count" class="fw-bold text-primary">0</span> words
                        </div>
                    </div>
                    <textarea id="converter-input" class="form-control-premium" rows="12" placeholder="Paste or type your text here..." oninput="updateStats()" style="font-size: 1rem; border-color: rgba(255,255,255,0.15);"></textarea>
                </div>

                <!-- Action Buttons Grid -->
                <div class="row g-3">
                    <div class="col-sm-4 col-6">
                        <button onclick="transformText('upper')" class="btn btn-glass-modern w-100">UPPERCASE</button>
                    </div>
                    <div class="col-sm-4 col-6">
                        <button onclick="transformText('lower')" class="btn btn-glass-modern w-100">lowercase</button>
                    </div>
                    <div class="col-sm-4 col-12">
                        <button onclick="transformText('title')" class="btn btn-glass-modern w-100">Title Case</button>
                    </div>
                    <div class="col-sm-4 col-6">
                        <button onclick="transformText('sentence')" class="btn btn-glass-modern w-100">Sentence Case</button>
                    </div>
                    <div class="col-sm-4 col-6">
                        <button onclick="transformText('slug')" class="btn btn-glass-modern w-100">Slug-ify</button>
                    </div>
                    <div class="col-sm-4 col-12">
                        <button onclick="transformText('clean')" class="btn btn-glass-modern w-100"><i class="fas fa-magic me-2"></i> Clean Spaces</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Actions -->
        <div class="col-lg-4">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4"><i class="fas fa-bolt text-warning me-2"></i> Quick Actions</h5>
                
                <div class="d-grid gap-3">
                    <button onclick="copyToClipboard()" class="btn btn-primary-premium py-3" style="font-size: 1rem;">
                        <i class="fas fa-copy me-2"></i> COPY TEXT
                    </button>
                    <button onclick="clearText()" class="btn btn-outline-danger py-3" style="border-radius: 15px; border-width: 2px;">
                        <i class="fas fa-undo me-2"></i> RESET
                    </button>
                </div>

                <div class="mt-5 p-4 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05);">
                    <label class="d-block text-muted small fw-bold text-uppercase mb-3">Save to History</label>
                    <input type="text" id="record-title" class="form-control-premium mb-3" placeholder="Record Title..." style="padding: 12px;">
                    <button type="button" id="record-save-btn" onclick="saveTextRecord()" class="btn btn-secondary w-100 py-2" style="border-radius: 12px;">
                        <i class="fas fa-save me-2"></i> SAVE RECORD
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium {
    width: 100%;
    background: rgba(0,0,0,0.3);
    border: 1px solid rgba(255,255,255,0.1);
    color: #fff;
    padding: 15px 20px;
    border-radius: 18px;
    outline: none;
    transition: 0.3s;
}
.form-control-premium:focus { background: rgba(0,0,0,0.5); border-color: var(--primary); box-shadow: 0 0 20px rgba(var(--primary-rgb), 0.15); }

.btn-glass-modern {
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    color: #fff;
    padding: 12px;
    border-radius: 15px;
    font-weight: 500;
    font-size: 0.9rem;
    transition: 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.btn-glass-modern:hover {
    background: var(--primary);
    border-color: var(--primary);
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(var(--primary-rgb), 0.2);
}

.btn-primary-premium {
    background: linear-gradient(135deg, var(--primary), #991b1b);
    border: none;
    color: #fff;
    font-weight: 700;
    border-radius: 15px;
    transition: 0.3s;
    box-shadow: 0 8px 25px rgba(var(--primary-rgb), 0.3);
}
.btn-primary-premium:hover { transform: translateY(-3px); box-shadow: 0 12px 30px rgba(var(--primary-rgb), 0.4); }
</style>

<script>
function updateStats() {
    var text = document.getElementById('converter-input').value;
    document.getElementById('char-count').innerText = text.length;
    document.getElementById('word-count').innerText = text.trim() ? text.trim().split(/\s+/).length : 0;
}

function transformText(mode) {
    var input = document.getElementById('converter-input');
    var text = input.value;
    if (!text) return;

    switch(mode) {
        case 'upper': text = text.toUpperCase(); break;
        case 'lower': text = text.toLowerCase(); break;
        case 'title':
            text = text.toLowerCase().split(' ').map(s => s.charAt(0).toUpperCase() + s.substring(1)).join(' ');
            break;
        case 'sentence':
            text = text.toLowerCase().replace(/(^\s*\w|[\.\!\?]\s*\w)/g, c => c.toUpperCase());
            break;
        case 'slug':
            text = text.toLowerCase().replace(/[^\w ]+/g, '').replace(/ +/g, '-');
            break;
        case 'clean':
            text = text.replace(/\s+/g, ' ').trim();
            break;
    }
    input.value = text;
    updateStats();
    
    if (typeof gsap !== 'undefined') {
        gsap.from(input, { scale: 0.99, opacity: 0.8, duration: 0.2, ease: "power2.out" });
    }
}

function copyToClipboard() {
    var input = document.getElementById('converter-input');
    if(!input.value) return;
    input.select();
    document.execCommand('copy');
    
    const btn = event.currentTarget;
    const oldHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check me-2"></i> COPIED!';
    setTimeout(() => btn.innerHTML = oldHtml, 2000);
}

function clearText() {
    if(confirm("Are you sure you want to clear all text?")) {
        document.getElementById('converter-input').value = "";
        updateStats();
    }
}

function saveTextRecord() {
    var text = document.getElementById('converter-input').value;
    var title = document.getElementById('record-title').value || "Text Export";
    if (!text) {
        alert("Enter some text first!");
        return;
    }

    var saveBtn = document.getElementById('record-save-btn');
    var originalHTML = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify({ type: 'text_conversion', length: text.length, snippet: text.substring(0, 100) + '...' }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            saveBtn.innerHTML = '<i class="fas fa-check"></i> SAVED';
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
