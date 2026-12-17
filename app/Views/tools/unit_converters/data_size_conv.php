<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-hdd text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Data Size Converter</h4>
                        <p class="text-muted small mb-0">Convert between KB, MB, GB & more.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Value to Convert</label>
                    <div class="d-flex gap-2">
                        <input type="number" id="data-val" class="form-control-premium" value="1" oninput="convertData()">
                        <select id="data-from" class="form-control-premium" style="width: 120px;" onchange="convertData()">
                            <option value="b">Bytes</option>
                            <option value="kb" selected>KB</option>
                            <option value="mb">MB</option>
                            <option value="gb">GB</option>
                            <option value="tb">TB</option>
                        </select>
                    </div>
                </div>

                <div id="data-results" class="row g-3">
                    <!-- Results here -->
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4">Standard Base-1024</h5>
                <div class="d-flex flex-column gap-3">
                    <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.03);">
                        <div class="text-muted small">1 GB equals to</div>
                        <div class="fw-bold mt-1">1024 MB</div>
                    </div>
                    <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.03);">
                        <div class="text-muted small">1 MB equals to</div>
                        <div class="fw-bold mt-1">1024 KB</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px; border-radius: 12px; outline: none; }
.data-box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 15px; border: 1px solid rgba(255,255,255,0.05); }
</style>

<script>
const dataFactors = {
    b: 1,
    kb: 1024,
    mb: 1024 * 1024,
    gb: 1024 * 1024 * 1024,
    tb: 1024 * 1024 * 1024 * 1024
};

function convertData() {
    const val = parseFloat(document.getElementById('data-val').value) || 0;
    const from = document.getElementById('data-from').value;
    const container = document.getElementById('data-results');
    container.innerHTML = "";

    const baseValue = val * dataFactors[from];

    for (const [unit, factor] of Object.entries(dataFactors)) {
        if (unit === from) continue;
        const converted = (baseValue / factor).toLocaleString(undefined, { maximumFractionDigits: 6 });
        
        const el = document.createElement('div');
        el.className = "col-6";
        el.innerHTML = `
            <div class="data-box h-100">
                <div class="text-muted small fw-bold text-uppercase mb-1">${unit}</div>
                <div class="fw-bold text-primary" style="word-break: break-all;">${converted}</div>
            </div>
        `;
        container.appendChild(el);
    }
}
convertData();
</script>
