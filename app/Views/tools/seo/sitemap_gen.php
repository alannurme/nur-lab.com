<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-sitemap text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Sitemap Builder</h4>
                        <p class="text-muted small mb-0">List your pages for Google.</p>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3 mb-4">
                    <div>
                        <label class="text-muted small fw-bold text-uppercase mb-2">Page URL</label>
                        <input type="text" id="sm-url" class="form-control-premium" placeholder="https://example.com/page">
                    </div>
                    <div class="row g-2">
                        <div class="col-6">
                            <label class="text-muted small fw-bold text-uppercase mb-2">Priority</label>
                            <select id="sm-priority" class="form-control-premium">
                                <option value="1.0">1.0 (Critical)</option>
                                <option value="0.8" selected>0.8 (Normal)</option>
                                <option value="0.5">0.5 (Low)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="text-muted small fw-bold text-uppercase mb-2">Freq</label>
                            <select id="sm-freq" class="form-control-premium">
                                <option value="daily">Daily</option>
                                <option value="weekly" selected>Weekly</option>
                                <option value="monthly">Monthly</option>
                            </select>
                        </div>
                    </div>
                </div>

                <button onclick="addSitemapUrl()" class="btn btn-primary-premium w-100 py-3 mb-3">
                    <i class="fas fa-plus me-2"></i> ADD TO LIST
                </button>
                
                <div id="sm-url-list" class="mt-4 overflow-auto" style="max-height: 200px;">
                    <!-- URL items here -->
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">XML Sitemap Preview</h5>
                    <div class="d-flex gap-2">
                        <button onclick="copySitemap()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy"></i></button>
                        <button onclick="downloadSitemap()" class="btn btn-sm btn-primary-premium px-3"><i class="fas fa-download me-2"></i>SAVE XML</button>
                    </div>
                </div>
                
                <textarea id="sitemap-output" class="form-control-premium font-monospace" rows="15" readonly style="font-size: 0.75rem; background: rgba(0,0,0,0.4); line-height: 1.5; color: #10b981;"></textarea>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 18px; border-radius: 12px; outline: none; }
.url-bubble { background: rgba(255,255,255,0.05); padding: 8px 15px; border-radius: 10px; margin-bottom: 5px; font-size: 0.8rem; display: flex; justify-content: space-between; }
.btn-glass-modern { background: rgba(255,255,255,0.1); color: #fff; border: none; padding: 8px 15px; border-radius: 8px; }
.btn-primary-premium { background: var(--primary); color: #fff; border: none; border-radius: 8px; font-weight: 600; font-size: 0.8rem; }
</style>

<script>
let sitemapUrls = [];

function addSitemapUrl() {
    const url = document.getElementById('sm-url').value;
    const priority = document.getElementById('sm-priority').value;
    const freq = document.getElementById('sm-freq').value;

    if (!url) return;

    sitemapUrls.push({ url, priority, freq });
    document.getElementById('sm-url').value = "";
    updateSitemapList();
    generateSitemapCode();
}

function updateSitemapList() {
    const container = document.getElementById('sm-url-list');
    container.innerHTML = "";
    sitemapUrls.forEach((item, index) => {
        const el = document.createElement('div');
        el.className = "url-bubble";
        el.innerHTML = `<span>${item.url}</span> <i class="fas fa-times cursor-pointer text-danger" onclick="removeUrl(${index})"></i>`;
        container.appendChild(el);
    });
}

function removeUrl(index) {
    sitemapUrls.splice(index, 1);
    updateSitemapList();
    generateSitemapCode();
}

function generateSitemapCode() {
    let output = "<?php echo '<?xml version=\"1.0\" encoding=\"UTF-8\"?>'; ?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    sitemapUrls.forEach(item => {
        output += `  <url>\n    <loc>${item.url}</loc>\n    <changefreq>${item.freq}</changefreq>\n    <priority>${item.priority}</priority>\n  </url>\n`;
    });
    output += `</urlset>`;
    document.getElementById('sitemap-output').value = output;
}

function copySitemap() {
    const el = document.getElementById('sitemap-output');
    el.select();
    document.execCommand('copy');
    alert("Sitemap code copied!");
}

function downloadSitemap() {
    const content = document.getElementById('sitemap-output').value;
    const blob = new Blob([content], { type: "text/xml" });
    const link = document.createElement("a");
    link.href = URL.createObjectURL(blob);
    link.download = "sitemap.xml";
    link.click();
}

generateSitemapCode();
</script>
