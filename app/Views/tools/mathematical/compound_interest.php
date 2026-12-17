<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-chart-area text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Interest Calc</h4>
                        <p class="text-muted small mb-0">Compound Growth Calculator.</p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Initial Deposit</label>
                        <input type="number" id="ci-p" class="form-control-premium" value="1000" oninput="calcCI()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Interest Rate (%)</label>
                        <input type="number" id="ci-r" class="form-control-premium" value="5" oninput="calcCI()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Time (Years)</label>
                        <input type="number" id="ci-t" class="form-control-premium" value="10" oninput="calcCI()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Compounding</label>
                        <select id="ci-n" class="form-control-premium" onchange="calcCI()">
                            <option value="1">Annually</option>
                            <option value="4">Quarterly</option>
                            <option value="12" selected>Monthly</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100 text-center" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-5">Future Balance</h5>
                
                <div class="mb-5">
                    <div id="res-ci-total" class="display-3 fw-bold text-primary mb-2">0.00</div>
                    <div class="text-muted small fw-bold text-uppercase">Projected Multiplier</div>
                </div>

                <div class="p-4 rounded-4" style="background: rgba(0,0,0,0.2);">
                    <div class="row g-3">
                        <div class="col-6 border-end border-white border-opacity-10">
                            <div class="text-muted small mb-1">Interest Earned</div>
                            <div id="res-ci-interest" class="fw-bold text-success">0.00</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small mb-1">Growth Percent</div>
                            <div id="res-ci-growth" class="fw-bold text-primary">0%</div>
                        </div>
                    </div>
                </div>

                <div class="mt-auto pt-5">
                    <button onclick="saveCIRecord()" class="btn btn-secondary w-100 py-3" style="border-radius: 12px; font-weight: 700;">
                        <i class="fas fa-save me-2"></i> SAVE ESTIMATE
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px; border-radius: 12px; outline: none; }
</style>

<script>
function calcCI() {
    const P = parseFloat(document.getElementById('ci-p').value) || 0;
    const R = (parseFloat(document.getElementById('ci-r').value) || 0) / 100;
    const T = parseFloat(document.getElementById('ci-t').value) || 0;
    const N = parseInt(document.getElementById('ci-n').value);

    // A = P(1 + r/n)^(nt)
    if (P > 0 && R >= 0 && T > 0) {
        const amount = P * Math.pow(1 + (R / N), N * T);
        const interest = amount - P;
        const growth = (interest / P * 100).toFixed(1);

        document.getElementById('res-ci-total').innerText = amount.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('res-ci-interest').innerText = interest.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('res-ci-growth').innerText = growth + "%";
        
        if (typeof gsap !== 'undefined') {
            gsap.from("#res-ci-total", { scale: 0.8, opacity: 0, duration: 0.4 });
        }
    }
}

function saveCIRecord() {
    const total = document.getElementById('res-ci-total').innerText;
    if (total == "0.00") return;

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', "Interest Estimate - " + total);
    formData.append('data', JSON.stringify({ type: 'comp_interest', amount: total }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', { method: 'POST', body: formData })
    .then(r => r.json()).then(d => { if(d.success) alert('Saved!'); });
}
calcCI();
</script>
