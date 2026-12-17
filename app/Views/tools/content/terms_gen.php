<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-file-contract text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Terms Generator</h4>
                        <p class="text-muted small mb-0">Standard Terms of Service instantly.</p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-5">
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Company Name</label>
                        <input type="text" id="term-company" class="form-control-premium" placeholder="e.g. NUR LAB" oninput="generateTerms()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Website URL</label>
                        <input type="text" id="term-url" class="form-control-premium" placeholder="https://example.com" oninput="generateTerms()">
                    </div>
                </div>

                <button onclick="copyTerms()" class="btn btn-primary-premium w-100 py-3">
                    <i class="fas fa-copy me-2"></i> COPY TO CLIPBOARD
                </button>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4">Live Document Preview</h5>
                <div id="terms-output" class="p-4 rounded-4 text-muted small overflow-auto" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); min-height: 450px; line-height: 1.8; white-space: pre-wrap;">
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px; border-radius: 12px; outline: none; }
.btn-primary-premium { background: var(--primary); color: #fff; border: none; border-radius: 12px; font-weight: 700; }
</style>

<script>
function generateTerms() {
    const company = document.getElementById('term-company').value || "[Company Name]";
    const url = document.getElementById('term-url').value || "[Website URL]";
    const output = document.getElementById('terms-output');

    const content = `TERMS AND CONDITIONS\n\nWelcome to ${company}!\n\nThese terms and conditions outline the rules and regulations for the use of ${company}'s Website, located at ${url}.\n\nBy accessing this website we assume you accept these terms and conditions. Do not continue to use ${company} if you do not agree to take all of the terms and conditions stated on this page.\n\nCookies:\nWe employ the use of cookies. By accessing ${company}, you agreed to use cookies in agreement with the ${company}'s Privacy Policy.\n\nLicense:\nUnless otherwise stated, ${company} and/or its licensors own the intellectual property rights for all material on ${company}. All intellectual property rights are reserved. You may access this from ${company} for your own personal use subjected to restrictions set in these terms and conditions.\n\nYou must not:\n- Republish material from ${company}\n- Sell, rent or sub-license material from ${company}\n- Reproduce, duplicate or copy material from ${company}\n- Redistribute content from ${company}\n\nDisclaimer:\nTo the maximum extent permitted by applicable law, we exclude all representations, warranties and conditions relating to our website and the use of this website.`;

    output.innerText = content;
}

function copyTerms() {
    const res = document.getElementById('terms-output').innerText;
    navigator.clipboard.writeText(res);
    alert("Terms copied!");
}
generateTerms();
</script>
