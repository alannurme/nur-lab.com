<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5 justify-content-center">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-danger bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fab fa-youtube text-danger"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">YouTube Thumbnail</h4>
                        <p class="text-muted small mb-0">Get HD thumbnails instantly.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">YouTube Video URL</label>
                    <input type="text" id="yt-url" class="form-control-premium" placeholder="https://www.youtube.com/watch?v=..." oninput="extractYTThumb()">
                </div>
                
                <div id="yt-preview-area" class="d-none">
                    <label class="text-muted small fw-bold text-uppercase mb-3 d-block">Thumbnail High Quality (MaxRes)</label>
                    <div class="preview-box glass p-2 rounded-4 mb-4">
                        <img id="yt-img" src="" class="img-fluid rounded-3 shadow-lg">
                    </div>
                    <button onclick="downloadThumb()" class="btn btn-primary-premium w-100 py-3">
                        <i class="fas fa-download me-2"></i> DOWNLOAD IMAGE
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
.btn-primary-premium { background: linear-gradient(135deg, #dc2626, #991b1b); border: none; color: #fff; font-weight: 800; border-radius: 15px; box-shadow: 0 10px 25px rgba(220, 38, 38, 0.3); transition: 0.3s; }
</style>

<script>
function extractYTThumb() {
    const url = document.getElementById('yt-url').value;
    const preview = document.getElementById('yt-preview-area');
    const img = document.getElementById('yt-img');
    
    let videoId = "";
    if (url.includes('v=')) videoId = url.split('v=')[1].split('&')[0];
    else if (url.includes('youtu.be/')) videoId = url.split('youtu.be/')[1].split('?')[0];

    if (videoId) {
        img.src = `https://img.youtube.com/vi/${videoId}/maxresdefault.jpg`;
        preview.classList.remove('d-none');
        
        if (typeof gsap !== 'undefined') {
            gsap.from(preview, { y: 20, opacity: 0, duration: 0.5 });
        }
    } else {
        preview.classList.add('d-none');
    }
}

function downloadThumb() {
    const src = document.getElementById('yt-img').src;
    const link = document.createElement('a');
    link.href = src;
    link.download = "youtube-thumbnail.jpg";
    link.target = "_blank"; // Since cross-origin canvas is tricky for a quick tool
    link.click();
}
</script>
