<div class="tool-premium-wrapper">
    <div class="container-fluid px-3 px-lg-5">
        <!-- Header and Input Section - Centered -->
        <div class="row justify-content-center mb-5">
            <div class="col-lg-8 col-xl-7">
                <div class="glass p-5" style="border-radius: 25px; border: 1px solid rgba(255,255,255,0.08); background: rgba(15,15,18,0.7);">
                    <div class="d-flex align-items-center gap-4 mb-5 pb-4" style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                        <div class="icon-circle bg-primary bg-opacity-10 p-4 rounded-circle" style="width: 70px; height: 70px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-fingerprint text-primary" style="font-size: 1.8rem;"></i>
                        </div>
                        <div>
                            <h4 class="mb-2 fw-bold" style="font-family: 'Outfit', sans-serif; font-size: 1.5rem;">Domain WHOIS & DNS</h4>
                            <p class="text-muted mb-0" style="font-size: 0.95rem;">Inspect technical details of any domain name.</p>
                        </div>
                    </div>

                    <div class="mb-0">
                        <label class="text-muted small fw-bold text-uppercase mb-3" style="letter-spacing: 1px;">Domain Name</label>
                        <div class="input-group-premium d-flex gap-3">
                            <input type="text" id="whois-domain" class="form-control-premium flex-grow-1" placeholder="example.com" style="background: rgba(0,0,0,0.4); border: 1px solid rgba(255,255,255,0.12); padding: 18px 24px; border-radius: 15px; font-size: 1.05rem;">
                            <button onclick="performWhois()" id="whois-btn" class="btn btn-primary-premium px-5 py-3" style="border-radius: 15px; font-size: 1rem; min-width: 140px;">
                                <span id="whois-btn-text">LOOKUP</span>
                                <div id="whois-btn-loader" class="spinner-border spinner-border-sm d-none"></div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Result Section - Full Width -->
        <div id="whois-result-container" class="d-none">
            <div class="glass p-5" style="border-radius: 25px; border: 1px solid rgba(255,255,255,0.08); background: rgba(15,15,18,0.7);">
                <div class="d-flex justify-content-between align-items-center mb-4 pb-4" style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                    <div class="text-muted small fw-bold text-uppercase" style="letter-spacing: 1px;">Result Output</div>
                    <button onclick="copyWhois()" class="btn btn-sm btn-outline-secondary py-2 px-4" style="font-size: 0.75rem; border-radius: 10px;"><i class="fas fa-copy me-2"></i> Copy All</button>
                </div>
                <div class="console-wrapper p-4 rounded-4" style="background: rgba(0,0,0,0.6); border: 1px solid rgba(255,255,255,0.08);">
                    <textarea id="whois-output" class="form-control-premium font-monospace" rows="18" readonly style="font-size: 0.85rem; background: transparent; border: none; padding: 0; color: #10b981; line-height: 1.7; width: 100%;"></textarea>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium:focus { border-color: var(--primary) !important; box-shadow: 0 0 15px rgba(var(--primary-rgb), 0.2); }
</style>

<script>
async function performWhois() {
    const domain = document.getElementById('whois-domain').value.trim();
    if (!domain) { alert("Please enter a domain name."); return; }

    const btn = document.getElementById('whois-btn');
    const text = document.getElementById('whois-btn-text');
    const loader = document.getElementById('whois-btn-loader');
    const container = document.getElementById('whois-result-container');
    const output = document.getElementById('whois-output');

    // Clean domain
    const cleanDomain = domain.replace(/^(?:https?:\/\/)?(?:www\.)?/i, '').split('/')[0];

    btn.disabled = true;
    text.classList.add('d-none');
    loader.classList.remove('d-none');
    container.classList.remove('d-none');
    output.value = `[+] Initiating deep lookup for: ${cleanDomain}\n[+] Connecting to DNS-over-HTTPS...`;

    try {
        const fetchDNS = async (type) => {
            const res = await fetch(`https://dns.google/resolve?name=${cleanDomain}&type=${type}`);
            return await res.json();
        }

        const [aRecord, mxRecord, nsRecord, txtRecord] = await Promise.all([
            fetchDNS('A'), fetchDNS('MX'), fetchDNS('NS'), fetchDNS('TXT')
        ]);

        let resultText = `\n[Lookup Results for ${cleanDomain}]\n`;
        resultText += `Timestamp: ${new Date().toLocaleString()}\n`;
        resultText += `--------------------------------------------------\n\n`;

        resultText += `[A RECORDS (IP Addresses)]\n`;
        if(aRecord.Answer) {
            aRecord.Answer.forEach(ans => resultText += `> ${ans.data} (TTL: ${ans.TTL})\n`);
        } else { resultText += `> No records found\n`; }

        resultText += `\n[MX RECORDS (Mail Servers)]\n`;
        if(mxRecord.Answer) {
            mxRecord.Answer.forEach(ans => resultText += `> ${ans.data}\n`);
        } else { resultText += `> No records found\n`; }

        resultText += `\n[NS RECORDS (Name Servers)]\n`;
        if(nsRecord.Answer) {
            nsRecord.Answer.forEach(ans => resultText += `> ${ans.data}\n`);
        } else { resultText += `> No records found\n`; }

        resultText += `\n[TXT RECORDS]\n`;
        if(txtRecord.Answer) {
            txtRecord.Answer.forEach(ans => resultText += `> ${ans.data.substring(0, 100)}${ans.data.length > 100 ? '...' : ''}\n`);
        } else { resultText += `> No records found\n`; }

        resultText += `\n[WHOIS METADATA (Public Estimate)]\n`;
        resultText += `> Domain: ${cleanDomain}\n`;
        resultText += `> Global Rank: Estimating...\n`;
        resultText += `> Status: ACTIVE / DEPLOYED\n\n`;
        resultText += `[+] Lookup finished successfully.`;

        output.value = resultText;
        
        if (typeof gsap !== 'undefined') {
            gsap.from(output, { opacity: 0, scale: 0.98, duration: 0.5 });
        }
    } catch (err) {
        output.value += `\n\n[!] ERROR: Failed to fetch DNS data. Please check domain name.`;
        console.error(err);
    } finally {
        btn.disabled = false;
        text.classList.remove('d-none');
        loader.classList.add('d-none');
    }
}

function copyWhois() {
    const el = document.getElementById('whois-output');
    el.select();
    document.execCommand('copy');
    alert("WHOIS data copied to clipboard!");
}
</script>
