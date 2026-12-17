<div class="tool-premium-wrapper">
    <div class="row justify-content-center">
        <div class="col-lg-6">
            <div class="glass p-5 text-center" style="border-radius: 40px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center justify-content-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-map-marker-alt text-primary"></i>
                    </div>
                    <div class="text-start">
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">IP Identifier</h4>
                        <p class="text-muted small mb-0">Discover your public digital trace.</p>
                    </div>
                </div>

                <div class="mb-5">
                    <div id="ip-val" class="display-4 fw-bold text-white mb-2" style="font-family: monospace; text-shadow: 0 0 20px rgba(var(--primary-rgb), 0.3);">Loading...</div>
                    <div class="text-muted small fw-bold text-uppercase">Your Public IPv4</div>
                </div>

                <div id="ip-details" class="row g-3 d-none">
                    <div class="col-6">
                        <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.03);">
                            <div class="text-muted small mb-1">Country</div>
                            <div id="ip-country" class="fw-bold">...</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="p-3 rounded-4" style="background: rgba(255,255,255,0.03);">
                            <div class="text-muted small mb-1">City</div>
                            <div id="ip-city" class="fw-bold">...</div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="p-3 rounded-4" style="background: rgba(var(--primary-rgb), 0.05);">
                            <div class="text-muted small mb-1">ISP / Provider</div>
                            <div id="ip-isp" class="fw-bold text-primary">...</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
fetch('https://ipapi.co/json/')
    .then(r => r.json())
    .then(data => {
        document.getElementById('ip-val').innerText = data.ip;
        document.getElementById('ip-country').innerText = data.country_name;
        document.getElementById('ip-city').innerText = data.city;
        document.getElementById('ip-isp').innerText = data.org;
        document.getElementById('ip-details').classList.remove('d-none');
        
        if (typeof gsap !== 'undefined') {
            gsap.from("#ip-details", { y: 20, opacity: 0, duration: 0.6 });
        }
    })
    .catch(() => {
        document.getElementById('ip-val').innerText = "Unavailable";
    });
</script>
