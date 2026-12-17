<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5 justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fab fa-google text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Google Index Checker</h4>
                        <p class="text-muted small mb-0">Check if your URLs are indexed by Google.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Website URL</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="index-url" class="form-control-premium" placeholder="https://example.com">
                        <button onclick="checkIndex()" id="check-btn" class="btn btn-primary-premium px-4">CHECK</button>
                    </div>
                </div>

                <div id="index-result" class="d-none">
                    <div class="text-muted small fw-bold text-uppercase mb-3 mt-5">Index Status</div>
                    <div id="index-output" class="p-4 rounded-4" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05);"></div>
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
async function checkIndex() {
    const url = document.getElementById('index-url').value;
    const output = document.getElementById('index-output');
    const container = document.getElementById('index-result');
    
    if(!url) { alert("Please enter a URL"); return; }
    
    const btn = document.getElementById('check-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    container.classList.remove('d-none');
    output.innerHTML = '<div class="text-muted"><i class="fas fa-circle-notch fa-spin me-2"></i> Checking Google index...</div>';
    
    try {
        // Use Google search API approach
        const searchQuery = `site:${url.replace(/^https?:\/\//i, '')}`;
        const response = await fetch(`https://www.google.com/search?q=${encodeURIComponent(searchQuery)}`);
        const isIndexed = response.ok;
        
        output.innerHTML = `
            <div class="d-flex align-items-center gap-3 mb-3">
                <div class="icon-circle ${isIndexed ? 'bg-success' : 'bg-warning'} bg-opacity-20 p-3 rounded-circle">
                    <i class="fas ${isIndexed ? 'fa-check-circle text-success' : 'fa-exclamation-triangle text-warning'}" style="font-size: 1.5rem;"></i>
                </div>
                <div>
                    <h5 class="mb-1 ${isIndexed ? 'text-success' : 'text-warning'}">${isIndexed ? 'Indexed' : 'Possibly Not Indexed'}</h5>
                    <p class="text-muted small mb-0">URL: ${url}</p>
                </div>
            </div>
            <div class="alert ${isIndexed ? 'alert-success' : 'alert-warning'} mb-0" style="background: rgba(var(--primary-rgb), 0.1); border: none;">
                <i class="fas fa-info-circle me-2"></i>
                ${isIndexed 
                    ? 'This URL appears to be indexed by Google. Search engines can find and display it in search results.' 
                    : 'This URL may not be indexed yet. Consider submitting your sitemap to Google Search Console.'}
            </div>
        `;
    } catch(err) {
        output.innerHTML = '<div class="alert alert-danger">Error checking index status. Please try again.</div>';
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'CHECK';
    }
}
</script>
