<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-align-left text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Dummy Content</h4>
                        <p class="text-muted small mb-0">Generate perfect placeholders.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-3 d-block">Quantity</label>
                    <div class="input-group-glass">
                        <input type="number" id="lorem-count" value="3" min="1" max="50">
                        <select id="lorem-type">
                            <option value="paragraphs">Paragraphs</option>
                            <option value="sentences">Sentences</option>
                            <option value="words">Words</option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <div class="p-3 rounded-4 glass-check" onclick="toggleCheck(this)">
                        <input type="checkbox" id="inc-html" class="d-none">
                        <i class="fas fa-code me-2"></i> Include HTML Tags
                    </div>
                </div>

                <button onclick="generateLorem()" class="btn btn-primary-premium w-100 py-3">
                    <i class="fas fa-magic me-2"></i> RE-GENERATE
                </button>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="glass p-4 p-md-5 h-100" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="fw-bold mb-0">Generated Text</h5>
                    <button onclick="copyResult()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy me-2"></i> COPY</button>
                </div>
                
                <div id="lorem-result" class="p-4 rounded-4 text-muted small" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05); min-height: 300px; line-height: 1.8; white-space: pre-wrap;">
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.input-group-glass { display: flex; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; overflow: hidden; }
.input-group-glass input { flex: 1; border: none; background: transparent; color: #fff; padding: 12px 15px; outline: none; }
.input-group-glass select { background: rgba(255,255,255,0.05); border: none; color: #fff; padding: 0 15px; outline: none; cursor: pointer; }

.glass-check { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.05); cursor: pointer; transition: 0.3s; color: rgba(255,255,255,0.4); text-align: center; font-weight: 600; }
.glass-check.active { background: rgba(var(--primary-rgb), 0.1); border-color: var(--primary); color: #fff; }

.btn-glass-modern { background: rgba(255,255,255,0.1); color: #fff; border: none; padding: 8px 15px; border-radius: 8px; }
</style>

<script>
const words = ["lorem", "ipsum", "dolor", "sit", "amet", "consectetur", "adipiscing", "elit", "sed", "do", "eiusmod", "tempor", "incididunt", "ut", "labore", "et", "dolore", "magna", "aliqua", "enim", "ad", "minim", "veniam", "quis", "nostrud", "exercitation", "ullamco", "laboris", "nisi", "ut", "aliquip", "ex", "ea", "commodo", "consequat"];

function toggleCheck(el) {
    el.classList.toggle('active');
    let input = el.querySelector('input');
    input.checked = !input.checked;
    generateLorem();
}

function generateLorem() {
    const count = parseInt(document.getElementById('lorem-count').value);
    const type = document.getElementById('lorem-type').value;
    const html = document.getElementById('inc-html').checked;
    const result = document.getElementById('lorem-result');

    let output = "";

    if (type === 'words') {
        for(let i=0; i<count; i++) output += words[Math.floor(Math.random()*words.length)] + " ";
    } else if (type === 'sentences') {
        for(let i=0; i<count; i++) {
            let s = "";
            for(let j=0; j<8 + Math.floor(Math.random()*7); j++) s += words[Math.floor(Math.random()*words.length)] + " ";
            output += s.charAt(0).toUpperCase() + s.slice(1).trim() + ". ";
        }
    } else {
        for(let i=0; i<count; i++) {
            let p = "";
            for(let j=0; j<5; j++) {
                let s = "";
                for(let k=0; k<8+Math.floor(Math.random()*10); k++) s += words[Math.floor(Math.random()*words.length)] + " ";
                p += s.charAt(0).toUpperCase() + s.slice(1).trim() + ". ";
            }
            output += (html ? "<p>" : "") + p.trim() + (html ? "</p>\n\n" : "\n\n");
        }
    }

    result.innerText = output.trim();
    if (typeof gsap !== 'undefined') {
        gsap.from(result, { y: 10, opacity: 0, duration: 0.4 });
    }
}

function copyResult() {
    const res = document.getElementById('lorem-result').innerText;
    navigator.clipboard.writeText(res);
    alert("Copied!");
}

generateLorem();
</script>
