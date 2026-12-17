<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fab fa-markdown text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Markdown Preview</h4>
                        <p class="text-muted small mb-0">Live GitHub-style rendering.</p>
                    </div>
                </div>
                <textarea id="md-input" class="form-control-premium font-monospace" rows="18" placeholder="# Hello World\n\nStart typing markdown..." oninput="previewMarkdown()"></textarea>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 h-100 overflow-auto" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02); max-height: 600px;">
                <h5 class="fw-bold mb-4">Live Preview</h5>
                <div id="md-preview-area" class="markdown-body text-muted" style="line-height:1.6;">
                    <!-- Rendered MD here -->
                    <p class="opacity-25">Preview will appear here...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
.markdown-body h1, .markdown-body h2 { color: #fff; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 5px; margin-top: 20px; }
.markdown-body code { background: rgba(255,255,255,0.1); padding: 2px 5px; border-radius: 4px; color: var(--primary); }
</style>

<script src="https://cdnjs.cloudflare.com/ajax/libs/marked/4.3.0/marked.min.js"></script>
<script>
function previewMarkdown() {
    const input = document.getElementById('md-input').value;
    const preview = document.getElementById('md-preview-area');
    
    if(!input.trim()) {
        preview.innerHTML = '<p class="opacity-25">Preview will appear here...</p>';
        return;
    }

    preview.innerHTML = marked.parse(input);
}
</script>
