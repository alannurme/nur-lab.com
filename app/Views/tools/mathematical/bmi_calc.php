<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-heartbeat text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">BMI Calculator</h4>
                        <p class="text-muted small mb-0">Check your health status.</p>
                    </div>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-6">
                        <label class="text-muted small fw-bold text-uppercase mb-2">Weight (kg)</label>
                        <input type="number" id="bmi-weight" class="form-control-premium" placeholder="e.g. 70" oninput="calculateBMI()">
                    </div>
                    <div class="col-6">
                        <label class="text-muted small fw-bold text-uppercase mb-2">Height (cm)</label>
                        <input type="number" id="bmi-height" class="form-control-premium" placeholder="e.g. 175" oninput="calculateBMI()">
                    </div>
                </div>

                <div class="mt-auto p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                    <label class="text-muted small fw-bold d-block mb-3">Save Result</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="record-title" class="form-control-premium" placeholder="My BMI" style="padding: 10px;">
                        <button onclick="saveBMIRecord()" class="btn btn-secondary px-3" style="border-radius: 12px;"><i class="fas fa-save"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100 text-center" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-5">Your BMI Result</h5>
                
                <div id="bmi-placeholder" class="py-5" style="opacity: 0.3;">
                    <i class="fas fa-stethoscope" style="font-size: 5rem;"></i>
                    <p class="mt-4">Enter details to see result</p>
                </div>

                <div id="bmi-result-area" class="d-none animate__animated animate__zoomIn">
                    <div id="bmi-value" class="display-3 fw-bold mb-2">0.0</div>
                    <div id="bmi-status" class="h4 fw-bold mb-4" style="color: #10b981;">Normal Weight</div>
                    
                    <div class="p-4 rounded-5" style="background: rgba(0,0,0,0.2);">
                        <div class="text-muted small mb-3">Standard Classifications:</div>
                        <div class="d-flex justify-content-between px-3 small opacity-50 mb-1">
                            <span>Underweight</span> <span>< 18.5</span>
                        </div>
                        <div class="d-flex justify-content-between px-3 small mb-1 fw-bold text-success">
                            <span>Normal</span> <span>18.5 - 24.9</span>
                        </div>
                        <div class="d-flex justify-content-between px-3 small opacity-50 mb-1">
                            <span>Overweight</span> <span>25 - 29.9</span>
                        </div>
                        <div class="d-flex justify-content-between px-3 small opacity-50">
                            <span>Obese</span> <span>> 30</span>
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
function calculateBMI() {
    const w = parseFloat(document.getElementById('bmi-weight').value);
    const h = parseFloat(document.getElementById('bmi-height').value) / 100;
    
    if (w > 0 && h > 0) {
        const bmi = (w / (h * h)).toFixed(1);
        document.getElementById('bmi-value').innerText = bmi;
        
        const status = document.getElementById('bmi-status');
        document.getElementById('bmi-placeholder').classList.add('d-none');
        document.getElementById('bmi-result-area').classList.remove('d-none');

        if (bmi < 18.5) {
            status.innerText = "Underweight";
            status.style.color = "#3b82f6";
        } else if (bmi < 25) {
            status.innerText = "Normal Weight";
            status.style.color = "#10b981";
        } else if (bmi < 30) {
            status.innerText = "Overweight";
            status.style.color = "#f59e0b";
        } else {
            status.innerText = "Obese";
            status.style.color = "#ef4444";
        }
        
        if (typeof gsap !== 'undefined') {
            gsap.from("#bmi-value", { scale: 0.5, opacity: 0, duration: 0.5, ease: "back.out" });
        }
    }
}

function saveBMIRecord() {
    const bmi = document.getElementById('bmi-value').innerText;
    const status = document.getElementById('bmi-status').innerText;
    const title = document.getElementById('record-title').value || "BMI Report";
    if (bmi === "0.0") return;

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify({ type: 'bmi', value: bmi, status: status }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', { method: 'POST', body: formData })
    .then(r => r.json()).then(d => { if(d.success) alert('Saved!'); });
}
</script>
