<div class="tool-premium-wrapper">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5 text-center" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center justify-content-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-birthday-cake text-primary"></i>
                    </div>
                    <div class="text-start">
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Age Calculator</h4>
                        <p class="text-muted small mb-0">Exact age in years, months, and days.</p>
                    </div>
                </div>

                <div class="mb-5 mx-auto" style="max-width: 400px;">
                    <label class="text-muted small fw-bold text-uppercase mb-3 d-block">Select Date of Birth</label>
                    <input type="date" id="dob-input" class="form-control-premium text-center" onchange="calculateAge()" style="font-size: 1.2rem;">
                </div>

                <div id="age-result" class="d-none animate__animated animate__zoomIn">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05);">
                                <div id="res-years" class="display-5 fw-bold text-primary">0</div>
                                <div class="text-muted small fw-bold text-uppercase mt-2">Years</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05);">
                                <div id="res-months" class="display-5 fw-bold text-primary">0</div>
                                <div class="text-muted small fw-bold text-uppercase mt-2">Months</div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="p-4 rounded-4" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05);">
                                <div id="res-days" class="display-5 fw-bold text-primary">0</div>
                                <div class="text-muted small fw-bold text-uppercase mt-2">Days</div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 p-3 rounded-4 bg-dark bg-opacity-25 border border-white border-opacity-10">
                        <span class="text-muted me-2">Total Life Span:</span>
                        <span id="res-total" class="fw-bold"></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
input[type="date"]::-webkit-calendar-picker-indicator { filter: invert(1); cursor: pointer; }
</style>

<script>
function calculateAge() {
    const dob = new Date(document.getElementById('dob-input').value);
    const today = new Date();
    
    if (isNaN(dob.getTime())) return;

    let years = today.getFullYear() - dob.getFullYear();
    let months = today.getMonth() - dob.getMonth();
    let days = today.getDate() - dob.getDate();

    if (days < 0) {
        months--;
        days += new Date(today.getFullYear(), today.getMonth(), 0).getDate();
    }
    if (months < 0) {
        years--;
        months += 12;
    }

    document.getElementById('res-years').innerText = years;
    document.getElementById('res-months').innerText = months;
    document.getElementById('res-days').innerText = days;
    
    // Total days approx
    const totalDays = Math.floor((today - dob) / (1000 * 60 * 60 * 24));
    document.getElementById('res-total').innerText = totalDays.toLocaleString() + " Days";

    document.getElementById('age-result').classList.remove('d-none');
    
    if (typeof gsap !== 'undefined') {
        gsap.from("#age-result .col-md-4", { y: 20, opacity: 0, stagger: 0.1, duration: 0.5 });
    }
}
</script>
