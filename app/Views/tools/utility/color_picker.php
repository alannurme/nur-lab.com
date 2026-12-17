<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-eye-dropper text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Color & Palette</h4>
                        <p class="text-muted small mb-0">Design with perfect harmonies.</p>
                    </div>
                </div>

                <div class="row g-4">
                    <div class="col-md-5">
                        <label class="d-block text-muted small fw-bold text-uppercase mb-3">Main Color</label>
                        <div class="color-picker-box glass p-4 text-center rounded-4" style="border: 2px solid rgba(255,255,255,0.1);">
                            <input type="color" id="main-picker" value="#dc2626" class="p-0 border-0 bg-transparent mb-3" style="width: 120px; height: 120px; cursor: pointer;" oninput="updateColorDetails(this.value)">
                            <h4 id="hex-label" class="fw-bold mb-0">#DC2626</h4>
                        </div>
                    </div>
                    <div class="col-md-7">
                        <label class="d-block text-muted small fw-bold text-uppercase mb-3">Values</label>
                        <div class="d-flex flex-column gap-3">
                            <div class="input-group-glass">
                                <span>RGB</span>
                                <input type="text" id="rgb-val" readonly value="rgb(220, 38, 38)">
                                <button onclick="copyVal('rgb-val')"><i class="fas fa-copy"></i></button>
                            </div>
                            <div class="input-group-glass">
                                <span>HSL</span>
                                <input type="text" id="hsl-val" readonly value="hsl(0, 71%, 51%)">
                                <button onclick="copyVal('hsl-val')"><i class="fas fa-copy"></i></button>
                            </div>
                        </div>
                        <button onclick="generatePalette()" class="btn btn-primary-premium w-100 mt-4">
                            <i class="fas fa-palette me-2"></i> GENERATE PALETTE
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4">Harmony Discovery</h5>
                
                <div id="palette-container" class="d-flex flex-column gap-3 mb-5">
                    <!-- Palette items here -->
                </div>

                <div class="mt-auto p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                    <label class="text-muted small fw-bold d-block mb-3">Save Palette</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="record-title" class="form-control-premium" placeholder="e.g. Hero Section Colors" style="padding: 10px;">
                        <button onclick="saveColorRecord()" class="btn btn-secondary px-3" style="border-radius: 12px;"><i class="fas fa-save"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.input-group-glass { display: flex; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; overflow: hidden; }
.input-group-glass span { padding: 12px 15px; background: rgba(255,255,255,0.05); font-size: 0.75rem; font-weight: 800; color: var(--primary); width: 60px; text-align: center; }
.input-group-glass input { flex: 1; border: none; background: transparent; color: #fff; padding: 0 15px; font-size: 0.9rem; outline: none; }
.input-group-glass button { background: transparent; border: none; color: rgba(255,255,255,0.3); padding: 0 15px; transition: 0.2s; }
.input-group-glass button:hover { color: var(--primary); }

.palette-item { display: flex; align-items: center; gap: 15px; padding: 10px; background: rgba(255,255,255,0.03); border-radius: 12px; cursor: pointer; transition: 0.3s; }
.palette-item:hover { background: rgba(255,255,255,0.08); transform: translateX(5px); }
.palette-color { width: 45px; height: 45px; border-radius: 10px; border: 2px solid rgba(255,255,255,0.1); }

.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px 20px; border-radius: 15px; outline: none; }
.btn-primary-premium { background: linear-gradient(135deg, var(--primary), #991b1b); border: none; color: #fff; font-weight: 800; border-radius: 18px; box-shadow: 0 10px 25px rgba(var(--primary-rgb), 0.3); transition: 0.3s; }
</style>

<script>
function hexToRgb(hex) {
    let r = parseInt(hex.slice(1, 3), 16);
    let g = parseInt(hex.slice(3, 5), 16);
    let b = parseInt(hex.slice(5, 7), 16);
    return `rgb(${r}, ${g}, ${b})`;
}

function hexToHsl(hex) {
    let r = parseInt(hex.slice(1, 3), 16) / 255;
    let g = parseInt(hex.slice(3, 5), 16) / 255;
    let b = parseInt(hex.slice(5, 7), 16) / 255;
    let max = Math.max(r, g, b), min = Math.min(r, g, b);
    let h, s, l = (max + min) / 2;
    if (max == min) h = s = 0;
    else {
        let d = max - min;
        s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
        switch (max) {
            case r: h = (g - b) / d + (g < b ? 6 : 0); break;
            case g: h = (b - r) / d + 2; break;
            case b: h = (r - g) / d + 4; break;
        }
        h /= 6;
    }
    return `hsl(${Math.round(h * 360)}, ${Math.round(s * 100)}%, ${Math.round(l * 100)}%)`;
}

function updateColorDetails(hex) {
    document.getElementById('hex-label').innerText = hex.toUpperCase();
    document.getElementById('rgb-val').value = hexToRgb(hex);
    document.getElementById('hsl-val').value = hexToHsl(hex);
}

function generatePalette() {
    const container = document.getElementById('palette-container');
    container.innerHTML = "";
    
    for (let i = 0; i < 5; i++) {
        const color = '#' + Math.floor(Math.random()*16777215).toString(16).padStart(6, '0');
        const item = document.createElement('div');
        item.className = "palette-item";
        item.innerHTML = `
            <div class="palette-color" style="background: ${color}"></div>
            <div class="flex-grow-1 fw-bold text-uppercase">${color}</div>
            <i class="fas fa-copy text-muted"></i>
        `;
        item.onclick = () => {
            navigator.clipboard.writeText(color);
            alert("Copied " + color);
        };
        container.appendChild(item);
        
        if (typeof gsap !== 'undefined') {
            gsap.from(item, { x: -20, opacity: 0, delay: i * 0.1, duration: 0.4 });
        }
    }
}

function copyVal(id) {
    const el = document.getElementById(id);
    navigator.clipboard.writeText(el.value);
    alert("Copied: " + el.value);
}

function saveColorRecord() {
    var hex = document.getElementById('main-picker').value;
    var title = document.getElementById('record-title').value || "Color Palette";
    
    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify({ type: 'color', hex: hex }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', { method: 'POST', body: formData })
    .then(r => r.json()).then(d => { if(d.success) alert('Palette saved!'); });
}

generatePalette();
</script>
