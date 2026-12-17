<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <!-- Configuration Column -->
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-qrcode text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Smart QR Generator</h4>
                        <p class="text-muted small mb-0">Create custom QR codes effortlessly.</p>
                    </div>
                </div>

                <!-- Type Selector -->
                <div class="qr-types d-flex gap-2 mb-4 overflow-auto pb-2" style="scrollbar-width: none;">
                    <button type="button" class="qr-type-btn active" onclick="switchQRType('text', this)"><i class="fas fa-font me-2"></i>Text</button>
                    <button type="button" class="qr-type-btn" onclick="switchQRType('url', this)"><i class="fas fa-link me-2"></i>URL</button>
                    <button type="button" class="qr-type-btn" onclick="switchQRType('wifi', this)"><i class="fas fa-wifi me-2"></i>WiFi</button>
                    <button type="button" class="qr-type-btn" onclick="switchQRType('vcard', this)"><i class="fas fa-contact-card me-2"></i>VCard</button>
                </div>

                <!-- Dynamic Inputs -->
                <div id="qr-inputs-area" class="mb-4">
                    <div class="input-group-custom" id="input-text">
                        <label class="d-block text-muted small fw-bold text-uppercase mb-2">Content</label>
                        <textarea id="qr-content" class="form-control-premium" rows="5" placeholder="Enter text here..."></textarea>
                    </div>

                    <div class="input-group-custom d-none" id="input-wifi">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Network Name (SSID)</label>
                                <input type="text" id="wifi-ssid" class="form-control-premium" placeholder="Home WiFi">
                            </div>
                            <div class="col-md-6">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Security</label>
                                <select id="wifi-enc" class="form-control-premium">
                                    <option value="WPA">WPA/WPA2</option>
                                    <option value="WEP">WEP</option>
                                    <option value="nopass">None</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Password</label>
                                <input type="text" id="wifi-pass" class="form-control-premium" placeholder="WiFi Password">
                            </div>
                        </div>
                    </div>

                    <div class="input-group-custom d-none" id="input-vcard">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Full Name</label>
                                <input type="text" id="vcard-name" class="form-control-premium" placeholder="John Doe">
                            </div>
                            <div class="col-md-6">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Phone</label>
                                <input type="text" id="vcard-phone" class="form-control-premium" placeholder="+880 1xxx">
                            </div>
                            <div class="col-md-6">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Email</label>
                                <input type="email" id="vcard-email" class="form-control-premium" placeholder="mail@example.com">
                            </div>
                            <div class="col-md-6">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Website</label>
                                <input type="text" id="vcard-url" class="form-control-premium" placeholder="https://">
                            </div>
                            <div class="col-md-6">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Company</label>
                                <input type="text" id="vcard-org" class="form-control-premium" placeholder="Organization">
                            </div>
                            <div class="col-md-6">
                                <label class="d-block text-muted small fw-bold text-uppercase mb-2">Title</label>
                                <input type="text" id="vcard-title" class="form-control-premium" placeholder="Position">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Customization Accordion -->
                <div class="accordion-custom mb-4">
                    <div class="accordion-item-premium">
                        <div class="accordion-header-premium" onclick="this.parentElement.classList.toggle('active')">
                            <span><i class="fas fa-palette me-2"></i> Design & Colors</span>
                            <i class="fas fa-chevron-down ms-auto"></i>
                        </div>
                        <div class="accordion-body-premium p-4">
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="text-muted small fw-bold mb-2 d-block">Dots Color</label>
                                    <input type="color" id="qr-color-dots" class="form-control-color-premium" value="#000000">
                                </div>
                                <div class="col-6">
                                    <label class="text-muted small fw-bold mb-2 d-block">Background</label>
                                    <input type="color" id="qr-color-bg" class="form-control-color-premium" value="#ffffff">
                                </div>
                                <div class="col-12">
                                    <label class="text-muted small fw-bold mb-2 d-block">Error Correction</label>
                                    <select id="qr-error" class="form-control-premium">
                                        <option value="L">Low (7%)</option>
                                        <option value="M" selected>Medium (15%)</option>
                                        <option value="Q">Quartile (25%)</option>
                                        <option value="H">High (30%)</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" onclick="handleQRGeneration()" class="btn btn-primary-premium w-100 py-3">
                    <i class="fas fa-bolt me-2"></i> GENERATE MAGIC
                </button>
            </div>
        </div>

        <!-- Preview Column -->
        <div class="col-lg-5 text-center">
            <div class="sticky-top" style="top: 120px; z-index: 5;">
                <div class="qr-preview-card glass p-4 p-md-5 mb-4" style="border-radius: 40px; background: rgba(255,255,255,0.03); display: inline-block; min-width: 300px;">
                    <div id="qr-code-placeholder" style="opacity: 0.2; padding: 40px 0;">
                        <i class="fas fa-qrcode" style="font-size: 8rem;"></i>
                        <p class="mt-4 mb-0 fw-bold">Live Preview</p>
                    </div>
                    <div id="qr-code-result" style="display: none; background: #fff; padding: 20px; border-radius: 20px; box-shadow: 0 20px 50px rgba(0,0,0,0.4);">
                        <!-- QR Code goes here -->
                    </div>
                </div>
                
                <div id="qr-download-group" class="d-none mt-2">
                    <div class="d-grid gap-2 mb-4">
                        <div class="d-flex gap-2">
                            <button onclick="downloadSmartQR('png')" class="btn btn-glass-modern flex-grow-1"><i class="fas fa-image me-2"></i>PNG</button>
                            <button onclick="downloadSmartQR('jpg')" class="btn btn-glass-modern flex-grow-1"><i class="fas fa-file-image me-2"></i>JPG</button>
                        </div>
                    </div>

                    <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08);">
                        <label class="d-block text-muted small fw-bold text-uppercase mb-3">Save to History</label>
                        <div class="d-flex gap-2">
                            <input type="text" id="qr-record-title" class="form-control-premium" placeholder="Title..." style="padding: 10px;">
                            <button type="button" id="qr-save-btn" onclick="saveQRRecord()" class="btn btn-secondary px-3" style="border-radius: 12px;">
                                <i class="fas fa-save"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.d-none { display: none !important; }
.qr-type-btn {
    background: rgba(255,255,255,0.04);
    border: 1px solid rgba(255,255,255,0.08);
    color: rgba(255,255,255,0.5);
    padding: 12px 20px;
    border-radius: 15px;
    white-space: nowrap;
    transition: 0.3s;
    font-weight: 600;
    font-size: 0.85rem;
}
.qr-type-btn.active {
    background: var(--primary) !important;
    color: #fff !important;
    border-color: var(--primary) !important;
    box-shadow: 0 8px 20px rgba(var(--primary-rgb), 0.3);
}

.form-control-premium {
    width: 100%;
    background: rgba(0,0,0,0.3);
    border: 1px solid rgba(255,255,255,0.1);
    color: #fff;
    padding: 15px 20px;
    border-radius: 15px;
    outline: none;
    transition: 0.3s;
}
.form-control-premium:focus { border-color: var(--primary); background: rgba(0,0,0,0.5); }

.form-control-color-premium {
    appearance: none;
    -webkit-appearance: none;
    width: 100%;
    height: 50px;
    border: none;
    border-radius: 12px;
    background: none;
    cursor: pointer;
}
.form-control-color-premium::-webkit-color-swatch { border-radius: 10px; border: 2px solid rgba(255,255,255,0.1); }

.accordion-header-premium {
    padding: 18px 25px;
    background: rgba(255,255,255,0.03);
    border: 1px solid rgba(255,255,255,0.08);
    border-radius: 18px;
    cursor: pointer;
    display: flex;
    font-weight: 600;
}
.accordion-body-premium { display: none; }
.accordion-item-premium.active .accordion-body-premium { display: block; }
.accordion-item-premium.active .fa-chevron-down { transform: rotate(180deg); }

.btn-primary-premium {
    background: linear-gradient(135deg, var(--primary), #991b1b);
    border: none;
    color: #fff;
    font-weight: 800;
    border-radius: 18px;
    box-shadow: 0 10px 25px rgba(var(--primary-rgb), 0.3);
    transition: 0.3s;
}
.btn-primary-premium:hover { transform: translateY(-3px); box-shadow: 0 15px 35px rgba(var(--primary-rgb), 0.4); }

.btn-glass-modern {
    background: rgba(255,255,255,0.05);
    border: 1px solid rgba(255,255,255,0.1);
    color: #fff;
    padding: 12px 20px;
    border-radius: 15px;
    font-weight: 600;
}
.btn-glass-modern:hover { background: rgba(255,255,255,0.12); border-color: var(--primary); }
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
var currentQRType = 'text';

function switchQRType(type, btn) {
    currentQRType = type;
    var btns = document.querySelectorAll('.qr-type-btn');
    btns.forEach(function(b) { b.classList.remove('active'); });
    btn.classList.add('active');
    
    document.querySelectorAll('.input-group-custom').forEach(function(g) { g.classList.add('d-none'); });
    if (type === 'text' || type === 'url') {
        document.getElementById('input-text').classList.remove('d-none');
        document.getElementById('qr-content').placeholder = (type === 'url' ? 'https://example.com' : 'Enter text here...');
    } else if (type === 'wifi') {
        document.getElementById('input-wifi').classList.remove('d-none');
    } else if (type === 'vcard') {
        document.getElementById('input-vcard').classList.remove('d-none');
    }
}

function handleQRGeneration() {
    var content = "";
    if (currentQRType === 'text' || currentQRType === 'url') {
        content = document.getElementById('qr-content').value;
    } else if (currentQRType === 'wifi') {
        content = "WIFI:T:" + document.getElementById('wifi-enc').value + ";S:" + document.getElementById('wifi-ssid').value + ";P:" + document.getElementById('wifi-pass').value + ";;";
    } else if (currentQRType === 'vcard') {
        content = "BEGIN:VCARD\nVERSION:3.0\nFN:" + document.getElementById('vcard-name').value + "\nTEL:" + document.getElementById('vcard-phone').value + "\nEMAIL:" + document.getElementById('vcard-email').value + "\nORG:" + document.getElementById('vcard-org').value + "\nTITLE:" + document.getElementById('vcard-title').value + "\nURL:" + document.getElementById('vcard-url').value + "\nEND:VCARD";
    }

    if (!content.trim()) { alert("Please enter some content!"); return; }

    var result = document.getElementById('qr-code-result');
    var placeholder = document.getElementById('qr-code-placeholder');
    var download = document.getElementById('qr-download-group');
    
    result.innerHTML = "";
    result.style.display = "block";
    placeholder.style.display = "none";
    download.classList.remove('d-none');

    new QRCode(result, {
        text: content,
        width: 300,
        height: 300,
        colorDark: document.getElementById('qr-color-dots').value,
        colorLight: document.getElementById('qr-color-bg').value,
        correctLevel: QRCode.CorrectLevel[document.getElementById('qr-error').value]
    });
    
    if (typeof gsap !== 'undefined') {
        gsap.from(result, { scale: 0.6, opacity: 0, duration: 0.7, ease: "back.out(1.7)" });
    }
}

function downloadSmartQR(format) {
    var canvas = document.querySelector('#qr-code-result canvas');
    var img = document.querySelector('#qr-code-result img');
    var link = document.createElement('a');
    if (canvas) { link.href = canvas.toDataURL("image/" + format); }
    else if (img) { link.href = img.src; }
    link.download = "qr-code." + format;
    link.click();
}

function saveQRRecord() {
    var title = document.getElementById('qr-record-title').value || "QR Record";
    var rawData = { type: currentQRType };
    
    if (currentQRType === 'text' || currentQRType === 'url') rawData.content = document.getElementById('qr-content').value;
    else if (currentQRType === 'wifi') { rawData.ssid = document.getElementById('wifi-ssid').value; }
    else if (currentQRType === 'vcard') { rawData.name = document.getElementById('vcard-name').value; }

    var saveBtn = document.getElementById('qr-save-btn');
    var oldHtml = saveBtn.innerHTML;
    saveBtn.disabled = true;
    saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify(rawData));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', { method: 'POST', body: formData })
    .then(r => r.json())
    .then(d => {
        if (d.success) {
            saveBtn.innerHTML = '<i class="fas fa-check"></i>';
            saveBtn.classList.add('btn-success');
            setTimeout(() => { saveBtn.innerHTML = oldHtml; saveBtn.classList.remove('btn-success'); saveBtn.disabled = false; }, 2000);
        }
    });
}
</script>
