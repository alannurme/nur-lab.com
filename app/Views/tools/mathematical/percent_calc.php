<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-percent text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Percentage Hub</h4>
                        <p class="text-muted small mb-0">Solve all percentage problems easily.</p>
                    </div>
                </div>

                <!-- Mode 1 -->
                <div class="p-4 rounded-4 mb-3" style="background: rgba(255,255,255,0.03);">
                    <div class="text-muted small fw-bold mb-3">WHAT IS X% OF Y?</div>
                    <div class="row g-2 align-items-center">
                        <div class="col-3"><input type="number" id="p1-x" class="form-control-premium text-center" placeholder="X" oninput="calcP1()"></div>
                        <div class="col-2 text-center">% of</div>
                        <div class="col-3"><input type="number" id="p1-y" class="form-control-premium text-center" placeholder="Y" oninput="calcP1()"></div>
                        <div class="col-1 text-center">=</div>
                        <div class="col-3"><input type="text" id="p1-res" class="form-control-premium text-center fw-bold text-primary" readonly></div>
                    </div>
                </div>

                <!-- Mode 2 -->
                <div class="p-4 rounded-4 mb-3" style="background: rgba(255,255,255,0.03);">
                    <div class="text-muted small fw-bold mb-3">X IS WHAT % OF Y?</div>
                    <div class="row g-2 align-items-center">
                        <div class="col-3"><input type="number" id="p2-x" class="form-control-premium text-center" placeholder="X" oninput="calcP2()"></div>
                        <div class="col-2 text-center">is what % of</div>
                        <div class="col-3"><input type="number" id="p2-y" class="form-control-premium text-center" placeholder="Y" oninput="calcP2()"></div>
                        <div class="col-1 text-center">=</div>
                        <div class="col-3"><input type="text" id="p2-res" class="form-control-premium text-center fw-bold text-primary" readonly></div>
                    </div>
                </div>

                <button onclick="clearAllCalcs()" class="btn btn-sm btn-outline-danger mt-3 px-4">CLEAR ALL</button>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4">Percentage Increase/Decrease</h5>
                <div class="p-4 rounded-4 mb-3" style="background: rgba(var(--primary-rgb), 0.05); border: 1px solid rgba(var(--primary-rgb), 0.1);">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="text-muted small fw-bold text-uppercase mb-2">Initial Value</label>
                            <input type="number" id="p3-x" class="form-control-premium" value="100" oninput="calcP3()">
                        </div>
                        <div class="col-6">
                            <label class="text-muted small fw-bold text-uppercase mb-2">Final Value</label>
                            <input type="number" id="p3-y" class="form-control-premium" value="150" oninput="calcP3()">
                        </div>
                        <div class="col-12">
                            <div class="p-3 bg-dark bg-opacity-50 rounded-3 text-center">
                                <span class="text-muted small me-2">Result:</span>
                                <span id="p3-res" class="fw-bold text-success fs-4">+50% Increase</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 10px; border-radius: 12px; outline: none; }
</style>

<script>
function calcP1() {
    const x = parseFloat(document.getElementById('p1-x').value);
    const y = parseFloat(document.getElementById('p1-y').value);
    if(x && y) document.getElementById('p1-res').value = (x * y / 100).toFixed(2);
}
function calcP2() {
    const x = parseFloat(document.getElementById('p2-x').value);
    const y = parseFloat(document.getElementById('p2-y').value);
    if(x && y) document.getElementById('p2-res').value = (x / y * 100).toFixed(2) + "%";
}
function calcP3() {
    const x = parseFloat(document.getElementById('p3-x').value);
    const y = parseFloat(document.getElementById('p3-y').value);
    const res = document.getElementById('p3-res');
    if(x && y) {
        const diff = y - x;
        const perc = (diff / x * 100).toFixed(2);
        const isInc = diff >= 0;
        res.className = "fw-bold fs-4 " + (isInc ? "text-success" : "text-danger");
        res.innerText = (isInc ? "+" : "") + perc + "% " + (isInc ? "Increase" : "Decrease");
    }
}
function clearAllCalcs() {
    document.querySelectorAll('input').forEach(i => i.value = "");
}
calcP3();
</script>
