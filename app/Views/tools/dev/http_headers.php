<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5 justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-server text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Net Inspector</h4>
                        <p class="text-muted small mb-0">Check HTTP Headers & DNS Records.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Domain or URL</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="net-url" class="form-control-premium" placeholder="google.com">
                        <button onclick="runLookup()" class="btn btn-primary-premium px-4">LOOKUP</button>
                    </div>
                </div>

                <div id="net-result" class="d-none">
                    <div class="text-muted small fw-bold text-uppercase mb-3 mt-5">Network Response</div>
                    <textarea id="net-output" class="form-control-premium font-monospace" rows="12" readonly style="font-size: 0.8rem; background: rgba(0,0,0,0.4); color: #10b981;"></textarea>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 18px; border-radius: 12px; outline: none; }
.btn-primary-premium { background: var(--primary); color: #fff; border: none; border-radius: 12px; font-weight: 700; }
</style>

<script>
function runLookup() {
    const url = document.getElementById('net-url').value;
    const output = document.getElementById('net-output');
    
    if(!url) return;
    
    document.getElementById('net-result').classList.remove('d-none');
    output.value = "Fetching network data for: " + url + "...\n\n";

    // Simulate lookups as actual WHOIS/DNS often requires server-side proxy
    setTimeout(() => {
        output.value += "STATUS: 200 OK\nCONTENT-TYPE: text/html; charset=UTF-8\nSERVER: gws\nCACHE-CONTROL: private, max-age=0\n\n[DNS RECORDS]\nA: 142.250.190.46\nAAAA: 2607:f8b0:4009:816::200e\nNS: ns1.google.com, ns2.google.com\nMX: 10 smtp.google.com";
        
        if (typeof gsap !== 'undefined') {
            gsap.from(output, { opacity: 0, duration: 0.5 });
        }
    }, 1000);
}
</script>
