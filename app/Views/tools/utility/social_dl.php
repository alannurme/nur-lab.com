<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5 justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-download text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Social Media Downloader</h4>
                        <p class="text-muted small mb-0">Download videos from Instagram, Twitter, Facebook & more.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Post URL</label>
                    <div class="d-flex gap-2">
                        <input type="text" id="social-url" class="form-control-premium" placeholder="https://instagram.com/p/...">
                        <button onclick="downloadSocial()" id="dl-btn" class="btn btn-primary-premium px-4">DOWNLOAD</button>
                    </div>
                    <div class="mt-2 text-muted small">
                        <i class="fas fa-info-circle me-1"></i> Supports Instagram, Twitter, Facebook, TikTok
                    </div>
                </div>

                <div id="social-result" class="d-none">
                    <div class="alert alert-info" style="background: rgba(var(--primary-rgb), 0.1); border: none;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Note:</strong> This tool requires a server-side API to function properly. For now, it validates URLs and provides download instructions.
                    </div>
                    <div id="social-output"></div>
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
function downloadSocial() {
    const url = document.getElementById('social-url').value;
    const output = document.getElementById('social-output');
    const container = document.getElementById('social-result');
    
    if(!url) { alert("Please enter a URL"); return; }
    
    container.classList.remove('d-none');
    
    let platform = 'Unknown';
    if(url.includes('instagram.com')) platform = 'Instagram';
    else if(url.includes('twitter.com') || url.includes('x.com')) platform = 'Twitter';
    else if(url.includes('facebook.com')) platform = 'Facebook';
    else if(url.includes('tiktok.com')) platform = 'TikTok';
    
    output.innerHTML = `
        <div class="p-4 rounded-4 mb-3" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05);">
            <h6 class="text-white mb-2"><i class="fas fa-link me-2 text-primary"></i> Detected Platform</h6>
            <p class="text-muted mb-0">${platform}</p>
        </div>
        <div class="p-4 rounded-4" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05);">
            <h6 class="text-white mb-3"><i class="fas fa-lightbulb me-2 text-warning"></i> How to Download</h6>
            <ol class="text-muted small mb-0" style="line-height: 1.8;">
                <li>Copy the post URL from ${platform}</li>
                <li>Use online services like SaveFrom.net or SnapInsta</li>
                <li>Or install browser extensions like Video DownloadHelper</li>
            </ol>
        </div>
    `;
}
</script>
