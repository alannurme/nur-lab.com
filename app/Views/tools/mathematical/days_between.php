<div class="tool-premium-wrapper">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5 text-center" style="border-radius: 40px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center justify-content-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-calendar-alt text-primary"></i>
                    </div>
                    <div class="text-start">
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Date Difference</h4>
                        <p class="text-muted small mb-0">Calculate accurate time spans.</p>
                    </div>
                </div>

                <div class="row g-4 mb-5">
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold text-uppercase mb-2 d-block">Start Date</label>
                        <input type="date" id="date-start" class="form-control-premium text-center" onchange="calcDiff()">
                    </div>
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold text-uppercase mb-2 d-block">End Date</label>
                        <input type="date" id="date-end" class="form-control-premium text-center" onchange="calcDiff()">
                    </div>
                </div>

                <div id="diff-result" class="d-none">
                    <div class="display-3 fw-bold text-primary mb-2" id="res-days">0</div>
                    <div class="h5 text-muted text-uppercase fw-bold mb-4">Total Days</div>
                    
                    <div class="row g-3 justify-content-center">
                        <div class="col-md-4">
                            <div class="p-3 rounded-4 glass-card">
                                <span id="res-weeks" class="fw-bold fs-5">0</span>
                                <div class="text-muted xsmall">Weeks</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-3 rounded-4 glass-card">
                                <span id="res-months" class="fw-bold fs-5">0</span>
                                <div class="text-muted xsmall">Months</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
.glass-card { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); }
.xsmall { font-size: 0.7rem; }
input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(1); cursor: pointer; }
</style>

<script>
// Local time formatting for today
function setToday() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('date-start').value = today;
    document.getElementById('date-end').value = today;
}

function calcDiff() {
    const s = new Date(document.getElementById('date-start').value);
    const e = new Date(document.getElementById('date-end').value);
    
    if (isNaN(s.getTime()) || isNaN(e.getTime())) return;

    const diffTime = Math.abs(e - s);
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)); 
    
    document.getElementById('res-days').innerText = diffDays.toLocaleString();
    document.getElementById('res-weeks').innerText = (diffDays / 7).toFixed(1);
    document.getElementById('res-months').innerText = (diffDays / 30.44).toFixed(1);
    
    document.getElementById('diff-result').classList.remove('d-none');
    
    if (typeof gsap !== 'undefined') {
        gsap.from("#diff-result", { scale: 0.9, opacity: 0, duration: 0.4 });
    }
}
setToday();
</script>
