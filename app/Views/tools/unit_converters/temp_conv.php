<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5 text-center justify-content-center">
        <div class="col-lg-10">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center justify-content-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-thermometer-half text-primary"></i>
                    </div>
                    <div class="text-start">
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Temperature Hub</h4>
                        <p class="text-muted small mb-0">Precise Thermal Conversions.</p>
                    </div>
                </div>

                <div class="row g-4 align-items-center justify-content-center">
                    <div class="col-md-4">
                        <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                            <label class="text-muted small fw-bold text-uppercase mb-3 d-block">Celsius (°C)</label>
                            <input type="number" id="temp-c" class="form-control-premium text-center fs-4 fw-bold" value="0" oninput="convFrom('c')">
                        </div>
                    </div>
                    <div class="col-md-1 fs-3 opacity-25">⇌</div>
                    <div class="col-md-4">
                        <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03);">
                            <label class="text-muted small fw-bold text-uppercase mb-3 d-block">Fahrenheit (°F)</label>
                            <input type="number" id="temp-f" class="form-control-premium text-center fs-4 fw-bold" value="32" oninput="convFrom('f')">
                        </div>
                    </div>
                </div>

                <div class="row mt-4 justify-content-center">
                    <div class="col-md-4">
                        <div class="p-4 rounded-4" style="background: rgba(var(--primary-rgb), 0.05); border: 1px solid rgba(var(--primary-rgb), 0.1);">
                            <label class="text-muted small fw-bold text-uppercase mb-2 d-block">Kelvin (K)</label>
                            <div id="temp-k" class="fs-3 fw-bold text-primary">273.15</div>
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
function convFrom(unit) {
    const c = document.getElementById('temp-c');
    const f = document.getElementById('temp-f');
    const k = document.getElementById('temp-k');

    if (unit === 'c') {
        let val = parseFloat(c.value);
        if(isNaN(val)) return;
        f.value = ((val * 9/5) + 32).toFixed(2);
        k.innerText = (val + 273.15).toFixed(2);
    } else if (unit === 'f') {
        let val = parseFloat(f.value);
        if(isNaN(val)) return;
        let cVal = (val - 32) * 5/9;
        c.value = cVal.toFixed(2);
        k.innerText = (cVal + 273.15).toFixed(2);
    }
}
</script>
