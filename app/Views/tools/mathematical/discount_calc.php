<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <!-- Discount Section -->
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-success bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-tag text-success"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Discount Calc</h4>
                        <p class="text-muted small mb-0">Calculate savings instantly.</p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Original Price</label>
                        <input type="number" id="disc-price" class="form-control-premium" value="100" oninput="calcDiscount()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Discount (%)</label>
                        <input type="number" id="disc-perc" class="form-control-premium" value="20" oninput="calcDiscount()">
                    </div>
                </div>

                <div class="p-4 rounded-4 text-center mt-5" style="background: rgba(0,0,0,0.2);">
                    <div class="text-muted small mb-1">FINAL PRICE</div>
                    <div id="res-final-price" class="display-5 fw-bold text-success mb-5">80.00</div>
                    <div class="text-muted small">You save: <span id="res-savings" class="fw-bold">20.00</span></div>
                </div>
            </div>
        </div>

        <!-- Sales Tax Section -->
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-warning bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-hand-holding-usd text-warning"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Sales Tax Calc</h4>
                        <p class="text-muted small mb-0">Add taxes to your price.</p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Base Amount</label>
                        <input type="number" id="tax-price" class="form-control-premium" value="100" oninput="calcTax()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Tax Rate (%)</label>
                        <input type="number" id="tax-perc" class="form-control-premium" value="15" oninput="calcTax()">
                    </div>
                </div>

                <div class="p-4 rounded-4 text-center mt-5" style="background: rgba(0,0,0,0.2);">
                    <div class="text-muted small mb-1">TOTAL WITH TAX</div>
                    <div id="res-total-tax" class="display-5 fw-bold text-warning mb-5">115.00</div>
                    <div class="text-muted small">Tax amount: <span id="res-tax-amt" class="fw-bold">15.00</span></div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px; border-radius: 12px; outline: none; }
</style>

<script>
function calcDiscount() {
    const p = parseFloat(document.getElementById('disc-price').value) || 0;
    const d = parseFloat(document.getElementById('disc-perc').value) || 0;
    const savings = p * (d / 100);
    const final = p - savings;
    document.getElementById('res-final-price').innerText = final.toFixed(2);
    document.getElementById('res-savings').innerText = savings.toFixed(2);
}

function calcTax() {
    const p = parseFloat(document.getElementById('tax-price').value) || 0;
    const t = parseFloat(document.getElementById('tax-perc').value) || 0;
    const amt = p * (t / 100);
    const total = p + amt;
    document.getElementById('res-total-tax').innerText = total.toFixed(2);
    document.getElementById('res-tax-amt').innerText = amt.toFixed(2);
}

calcDiscount();
calcTax();
</script>
