<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-file-contract text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Legal Gen</h4>
                        <p class="text-muted small mb-0">Create Policies & Terms instantly.</p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-5">
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Company Name</label>
                        <input type="text" id="leg-company" class="form-control-premium" placeholder="e.g. NUR LAB">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Website URL</label>
                        <input type="text" id="leg-url" class="form-control-premium" placeholder="https://example.com">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Contact Email</label>
                        <input type="email" id="leg-email" class="form-control-premium" placeholder="support@domain.com">
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button onclick="generateLegal('privacy')" class="btn btn-primary-premium flex-grow-1 py-3" style="font-size: 0.85rem;">PRIVACY POLICY</button>
                    <button onclick="generateLegal('terms')" class="btn btn-glass-modern flex-grow-1 py-3" style="font-size: 0.85rem;">TERMS & COND.</button>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Generated Document</h5>
                    <button onclick="copyLegal()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy"></i></button>
                </div>
                
                <div id="legal-output" class="p-4 rounded-4 text-muted small overflow-auto" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); min-height: 400px; max-height: 600px; line-height: 1.8; white-space: pre-wrap;">
                    <p class="opacity-25">Select a document type to generate...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px; border-radius: 12px; outline: none; }
.btn-glass-modern { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; }
.btn-primary-premium { background: var(--primary); color: #fff; border: none; border-radius: 12px; font-weight: 700; }
</style>

<script>
function generateLegal(type) {
    const company = document.getElementById('leg-company').value || "[Company Name]";
    const url = document.getElementById('leg-url').value || "[Website URL]";
    const email = document.getElementById('leg-email').value || "[Contact Email]";
    const output = document.getElementById('legal-output');

    let content = "";
    if (type === 'privacy') {
        content = `PRIVACY POLICY\n\nLast updated: ${new Date().toLocaleDateString()}\n\nAt ${company}, accessible from ${url}, one of our main priorities is the privacy of our visitors. This Privacy Policy document contains types of information that is collected and recorded by ${company} and how we use it.\n\nInformation we collect:\n- Personal identification information (Name, email address, phone number, etc.)\n- Log Files\n- Cookies and Web Beacons\n\nHow we use your information:\nWe use the information we collect in various ways, including to:\n- Provide, operate, and maintain our website\n- Improve, personalize, and expand our website\n- Understand and analyze how you use our website\n- Communicate with you, either directly or through one of our partners.\n\nContact Us:\nIf you have additional questions or require more information about our Privacy Policy, do not hesitate to contact us at ${email}.`;
    } else {
        content = `TERMS AND CONDITIONS\n\nWelcome to ${company}!\n\nThese terms and conditions outline the rules and regulations for the use of ${company}'s Website, located at ${url}.\n\nBy accessing this website we assume you accept these terms and conditions. Do not continue to use ${company} if you do not agree to take all of the terms and conditions stated on this page.\n\nCookies:\nWe employ the use of cookies. By accessing ${company}, you agreed to use cookies in agreement with the ${company}'s Privacy Policy.\n\nLicense:\nUnless otherwise stated, ${company} and/or its licensors own the intellectual property rights for all material on ${company}. All intellectual property rights are reserved.\n\nContact Us:\nIf you have any queries regarding any of our terms, please contact us at ${email}.`;
    }

    output.innerText = content;
    if (typeof gsap !== 'undefined') {
        gsap.from(output, { y: 20, opacity: 0, duration: 0.5 });
    }
}

function copyLegal() {
    const res = document.getElementById('legal-output').innerText;
    navigator.clipboard.writeText(res);
    alert("Document copied!");
}
</script>
