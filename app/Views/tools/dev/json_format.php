<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-12">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center justify-content-between mb-5">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-brackets-curly text-primary"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">JSON Formatter</h4>
                            <p class="text-muted small mb-0">Beautify and validate your data.</p>
                        </div>
                    </div>
                    <div class="d-flex gap-2">
                        <select id="json-indent" class="form-control-premium p-2 px-3" style="width: auto; height: auto;" onchange="formatJSON()">
                            <option value="2">2 Spaces</option>
                            <option value="4" selected>4 Spaces</option>
                            <option value="\t">Tab</option>
                        </select>
                        <button onclick="formatJSON()" class="btn btn-primary-premium px-4"><i class="fas fa-magic me-2"></i>FORMAT</button>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold text-uppercase mb-2">Input JSON</label>
                        <textarea id="json-input" class="form-control-premium font-monospace" rows="18" placeholder='{ "id": 1, "name": "Smart Tool" }' style="font-size: 0.85rem; background: rgba(0,0,0,0.4);"></textarea>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="text-muted small fw-bold text-uppercase">Formatted Result</label>
                            <div class="d-flex gap-2">
                                <button onclick="copyJSON()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy"></i></button>
                            </div>
                        </div>
                        <textarea id="json-output" class="form-control-premium font-monospace" rows="18" readonly style="font-size: 0.85rem; background: rgba(0,0,0,0.6); color: #10b981;"></textarea>
                    </div>
                </div>

                <div class="mt-4 p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <label class="text-muted small fw-bold d-block mb-2">Save Record</label>
                            <input type="text" id="record-title" class="form-control-premium" placeholder="e.g. User API Response" style="padding: 10px;">
                        </div>
                        <div class="col-md-4 mt-3 mt-md-0">
                            <button onclick="saveJSONRecord()" class="btn btn-secondary w-100 py-3" style="border-radius: 12px;"><i class="fas fa-save me-2"></i>SAVE HISTORY</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 18px; border-radius: 12px; outline: none; }
.btn-glass-modern { background: rgba(255,255,255,0.1); color: #fff; border: none; padding: 5px 15px; border-radius: 8px; }
.btn-primary-premium { background: var(--primary); color: #fff; border: none; border-radius: 8px; font-weight: 700; font-size: 0.9rem; }
</style>

<script>
function formatJSON() {
    const input = document.getElementById('json-input').value;
    const output = document.getElementById('json-output');
    const indent = document.getElementById('json-indent').value;
    const space = indent === '\\t' ? '\t' : parseInt(indent);

    try {
        if (!input.trim()) return;
        const obj = JSON.parse(input);
        output.value = JSON.stringify(obj, null, space);
        output.style.color = "#10b981";
    } catch (e) {
        output.value = "Invalid JSON: " + e.message;
        output.style.color = "#ef4444";
    }
}

function copyJSON() {
    const el = document.getElementById('json-output');
    el.select();
    document.execCommand('copy');
    alert("JSON copied!");
}

function saveJSONRecord() {
    var content = document.getElementById('json-output').value;
    var title = document.getElementById('record-title').value || "JSON Config";
    if (!content || content.startsWith('Invalid')) return;

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify({ type: 'json', length: content.length, snippet: content.substring(0, 50) }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', { method: 'POST', body: formData })
    .then(r => r.json()).then(d => { if(d.success) alert('Saved!'); });
}
</script>
