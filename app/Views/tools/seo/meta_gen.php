<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-tags text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Meta Tag Generator</h4>
                        <p class="text-muted small mb-0">Optimize your SEO in seconds.</p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Site Title</label>
                        <input type="text" id="meta-title" class="form-control-premium" placeholder="My Awesome Website" oninput="generateMeta()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Meta Description</label>
                        <textarea id="meta-desc" class="form-control-premium" rows="3" placeholder="Explain what your site is about..." oninput="generateMeta()"></textarea>
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Keywords (Comma separated)</label>
                        <input type="text" id="meta-keys" class="form-control-premium" placeholder="seo, business, design" oninput="generateMeta()">
                    </div>
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Author</label>
                        <input type="text" id="meta-author" class="form-control-premium" placeholder="John Doe" oninput="generateMeta()">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Meta Tags Preview</h5>
                    <button onclick="copyMeta()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy me-2"></i> COPY CODE</button>
                </div>
                
                <textarea id="meta-output" class="form-control-premium font-monospace" rows="15" readonly style="font-size: 0.8rem; background: rgba(0,0,0,0.4); line-height: 1.5;"></textarea>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 18px; border-radius: 12px; outline: none; transition: 0.3s; }
.btn-glass-modern { background: rgba(255,255,255,0.1); color: #fff; border: none; padding: 8px 15px; border-radius: 8px; }
</style>

<script>
function generateMeta() {
    const title = document.getElementById('meta-title').value;
    const desc = document.getElementById('meta-desc').value;
    const keys = document.getElementById('meta-keys').value;
    const author = document.getElementById('meta-author').value;

    let output = "<!-- Primary Meta Tags -->\n";
    if(title) output += `<title>${title}</title>\n`;
    output += `<meta name="title" content="${title || ''}">\n`;
    output += `<meta name="description" content="${desc || ''}">\n`;
    if(keys) output += `<meta name="keywords" content="${keys}">\n`;
    if(author) output += `<meta name="author" content="${author}">\n`;
    
    output += "\n<!-- Open Graph / Facebook -->\n";
    output += `<meta property="og:type" content="website">\n`;
    output += `<meta property="og:title" content="${title || ''}">\n`;
    output += `<meta property="og:description" content="${desc || ''}">\n`;

    output += "\n<!-- Twitter -->\n";
    output += `<meta property="twitter:card" content="summary_large_image">\n`;
    output += `<meta property="twitter:title" content="${title || ''}">\n`;
    output += `<meta property="twitter:description" content="${desc || ''}">\n`;

    document.getElementById('meta-output').value = output;
}

function copyMeta() {
    const el = document.getElementById('meta-output');
    el.select();
    document.execCommand('copy');
    alert("Meta tags copied!");
}

generateMeta();
</script>
