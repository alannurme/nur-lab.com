<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-chart-pie text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Keyword Density</h4>
                        <p class="text-muted small mb-0">Analyze your content for SEO.</p>
                    </div>
                </div>

                <textarea id="seo-input" class="form-control-premium" rows="12" placeholder="Paste your article or content here..." oninput="analyzeKeywords()"></textarea>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <h5 class="fw-bold mb-4">Top Keywords</h5>
                <div id="keyword-list" class="d-flex flex-column gap-2">
                    <div class="opacity-25 text-center py-5">Enter text to see analysis...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
.kw-item { background: rgba(255,255,255,0.03); padding: 10px 15px; border-radius: 10px; display: flex; justify-content: space-between; align-items: center; }
.kw-perc { color: var(--primary); font-weight: 700; font-size: 0.85rem; }
</style>

<script>
function analyzeKeywords() {
    const text = document.getElementById('seo-input').value;
    const container = document.getElementById('keyword-list');
    
    if(!text.trim()) {
        container.innerHTML = '<div class="opacity-25 text-center py-5">Enter text to see analysis...</div>';
        return;
    }

    const words = text.toLowerCase().match(/\b\w{3,}\b/g) || [];
    const countMap = {};
    words.forEach(w => countMap[w] = (countMap[w] || 0) + 1);

    const sorted = Object.entries(countMap).sort((a,b) => b[1] - a[1]).slice(0, 10);
    const total = words.length;

    container.innerHTML = "";
    sorted.forEach(([word, count]) => {
        const perc = ((count / total) * 100).toFixed(1);
        const el = document.createElement('div');
        el.className = "kw-item";
        el.innerHTML = `<span>${word}</span> <span class="kw-perc">${perc}% (${count})</span>`;
        container.appendChild(el);
    });
}
</script>
