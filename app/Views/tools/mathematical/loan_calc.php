<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-money-bill-wave text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Finance Planner</h4>
                        <p class="text-muted small mb-0">EMI & Loan Interest Calculator.</p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Loan Amount</label>
                        <input type="number" id="loan-amt" class="form-control-premium" value="100000" oninput="calcLoan()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Interest Rate (%)</label>
                        <input type="number" id="loan-rate" class="form-control-premium" value="7.5" oninput="calcLoan()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Tenure (Years)</label>
                        <input type="number" id="loan-years" class="form-control-premium" value="5" oninput="calcLoan()">
                    </div>
                </div>

                <div class="mt-auto p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                    <label class="text-muted small fw-bold d-block mb-3">Save Calculation</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="record-title" class="form-control-premium" placeholder="e.g. Home Loan" style="padding: 10px;">
                        <button onclick="saveLoanRecord()" class="btn btn-secondary px-3" style="border-radius: 12px;"><i class="fas fa-save"></i></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100 text-center" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-5">Repayment Summary</h5>
                
                <div class="mb-5">
                    <div class="text-muted small fw-bold text-uppercase mb-2">Monthly EMI</div>
                    <div id="res-emi" class="display-4 fw-bold text-primary">0.00</div>
                </div>

                <div class="row g-3">
                    <div class="col-6">
                        <div class="p-4 rounded-4" style="background: rgba(0,0,0,0.2);">
                            <div class="text-muted small mb-1">Total Interest</div>
                            <div id="res-interest" class="fw-bold">0.00</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-4 rounded-4" style="background: rgba(0,0,0,0.2);">
                            <div class="text-muted small mb-1">Total Payment</div>
                            <div id="res-total" class="fw-bold">0.00</div>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <div class="p-4 rounded-5" style="background: linear-gradient(135deg, rgba(var(--primary-rgb), 0.1), transparent); border: 1px solid rgba(var(--primary-rgb), 0.1);">
                        <i class="fas fa-info-circle text-primary mb-2"></i>
                        <p class="text-muted small mb-0">Plan your finances better with our precise compounding algorithms.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px; border-radius: 12px; outline: none; transition: 0.3s; }
.form-control-premium:focus { border-color: var(--primary); }
</style>

<script>
function calcLoan() {
    const P = parseFloat(document.getElementById('loan-amt').value);
    const R = (parseFloat(document.getElementById('loan-rate').value) / 100) / 12;
    const N = parseFloat(document.getElementById('loan-years').value) * 12;

    if (P > 0 && R > 0 && N > 0) {
        // EMI = [P x R x (1+R)^N]/[(1+R)^N-1]
        const emi = (P * R * Math.pow(1 + R, N)) / (Math.pow(1 + R, N) - 1);
        const total = emi * N;
        const interest = total - P;

        document.getElementById('res-emi').innerText = emi.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('res-interest').innerText = interest.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('res-total').innerText = total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        
        if (typeof gsap !== 'undefined') {
            gsap.from("#res-emi", { scale: 0.8, opacity: 0, duration: 0.4 });
        }
    }
}

function saveLoanRecord() {
    const emi = document.getElementById('res-emi').innerText;
    const title = document.getElementById('record-title').value || "Loan Report";
    if (emi == "0.00") return;

    var formData = new FormData();
    formData.append('tool_id', '<?= (int) $tool['id'] ?>');
    formData.append('title', title);
    formData.append('data', JSON.stringify({ type: 'loan', emi: emi }));

    fetch('<?= rtrim(site_url(), '/') ?>/admin/api/save_tool_record.php', { method: 'POST', body: formData })
    .then(r => r.json()).then(d => { if(d.success) alert('Saved!'); });
}
calcLoan();
</script>
