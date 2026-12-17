<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-ruler text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Length Converter</h4>
                        <p class="text-muted small mb-0">Switch between units instantly.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">From Value</label>
                    <div class="d-flex gap-2">
                        <input type="number" id="unit-val" class="form-control-premium" value="1" oninput="convertUnits()">
                        <select id="unit-from" class="form-control-premium" style="width: 140px;" onchange="convertUnits()">
                            <option value="m">Meters (m)</option>
                            <option value="km">Kilometers (km)</option>
                            <option value="mi">Miles (mi)</option>
                            <option value="ft">Feet (ft)</option>
                            <option value="in">Inches (in)</option>
                        </select>
                    </div>
                </div>
                
                <hr class="my-4 opacity-10">
                
                <div id="unit-results" class="row g-3">
                    <!-- Results appended here -->
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4">Quick Reference</h5>
                <div class="d-flex flex-column gap-3">
                    <div class="p-3 rounded-4 glass-card-mini">
                        <div class="text-muted small mb-1">1 Mile equals to</div>
                        <div class="fw-bold fs-5">1.60934 Kilometers</div>
                    </div>
                    <div class="p-3 rounded-4 glass-card-mini">
                        <div class="text-muted small mb-1">1 Meter equals to</div>
                        <div class="fw-bold fs-5">3.28084 Feet</div>
                    </div>
                    <div class="p-3 rounded-4 glass-card-mini">
                        <div class="text-muted small mb-1">1 Kilometer equals to</div>
                        <div class="fw-bold fs-5">0.621371 Miles</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 18px; border-radius: 12px; outline: none; }
.unit-out-box { background: rgba(255,255,255,0.05); padding: 15px; border-radius: 15px; border: 1px solid rgba(255,255,255,0.05); }
.glass-card-mini { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); }
</style>

<script>
const factors = {
    m: 1,
    km: 1000,
    mi: 1609.34,
    ft: 0.3048,
    in: 0.0254
};

function convertUnits() {
    const val = parseFloat(document.getElementById('unit-val').value) || 0;
    const from = document.getElementById('unit-from').value;
    const container = document.getElementById('unit-results');
    container.innerHTML = "";

    const baseValue = val * factors[from];

    for (const [unit, factor] of Object.entries(factors)) {
        if (unit === from) continue;
        
        const converted = (baseValue / factor).toFixed(from === 'km' && unit === 'mi' ? 4 : 2);
        const name = {m:'Meters', km:'Kilometers', mi:'Miles', ft:'Feet', in:'Inches'}[unit];
        
        const el = document.createElement('div');
        el.className = "col-6";
        el.innerHTML = `
            <div class="unit-out-box">
                <div class="text-muted small fw-bold text-uppercase mb-1">${name}</div>
                <div class="fw-bold fs-5 text-primary">${converted}</div>
            </div>
        `;
        container.appendChild(el);
    }
}

convertUnits();
</script>
