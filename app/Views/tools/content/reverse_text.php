<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-undo text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Reverse Text</h4>
                        <p class="text-muted small mb-0">Flip your words upside down.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Original Text</label>
                    <textarea id="rev-input" class="form-control-premium" rows="8" placeholder="Enter text to reverse..." oninput="reverseText()"></textarea>
                </div>

                <div class="row g-2 mb-4">
                    <div class="col-6">
                        <button onclick="setRevMode('all')" id="mode-all" class="btn btn-glass-modern w-100 active">Reverse All</button>
                    </div>
                    <div class="col-6">
                        <button onclick="setRevMode('words')" id="mode-words" class="btn btn-glass-modern w-100">Reverse Words</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Reversed Result</h5>
                    <button onclick="copyRev()" class="btn btn-sm btn-primary px-3"><i class="fas fa-copy ms-1"></i></button>
                </div>
                
                <textarea id="rev-output" class="form-control-premium font-monospace" rows="10" readonly style="background: rgba(0,0,0,0.4);"></textarea>

                <div class="mt-4 p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                    <label class="text-muted small fw-bold d-block mb-3">Save to History</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="record-title" class="form-control-premium" placeholder="Title..." style="padding: 10px;">
                        <button onclick="saveRevRecord()" class="btn btn-secondary px-3" style="border-radius: 12px;"><i class="fas fa-save"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 18px; border-radius: 12px; outline: none; transition: 0.3s; }
.btn-glass-modern { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); padding: 12px; border-radius: 12px; font-size: 0.85rem; }
.btn-glass-modern.active { background: var(--primary); border-color: var(--primary); }
</style>

<script>
let revMode = 'all';

function setRevMode(mode) {
    revMode = mode;
    document.querySelectorAll('.btn-glass-modern').forEach(b => b.classList.remove('active'));
    document.getElementById('mode-' + mode).classList.add('active');
    reverseText();
}

function reverseText() {
    const input = document.getElementById('rev-input').value;
    let output = "";
    
    if (revMode === 'all') {
        output = input.split("").reverse().join("");
    } else {
        output = input.split(/\s+/).reverse().join(" ");
    }
    
    document.getElementById('rev-output').value = output;
}

function copyRev() {
    const el = document.getElementById('rev-output');
    el.select();
    document.execCommand('copy');
    alert("Reversed text copied!");
}

function saveRevRecord() {
    var text = document.getElementById('rev-output').value;
    var title = document.getElementById('record-title').value || "Reverse Text";
    if (!text) return;

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify({ type: 'reverse', snippet: text.substring(0, 50) }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', { method: 'POST', body: formData })
    .then(r => r.json()).then(d => { if(d.success) alert('Saved!'); });
}
</script>
