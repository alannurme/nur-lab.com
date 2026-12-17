<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-12">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center justify-content-between mb-5">
                    <div class="d-flex align-items-center gap-3">
                        <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                            <i class="fas fa-database text-primary"></i>
                        </div>
                        <div>
                            <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">SQL Formatter</h4>
                            <p class="text-muted small mb-0">Clean up your queries instantly.</p>
                        </div>
                    </div>
                    <button onclick="formatSQL()" class="btn btn-primary-premium px-4"><i class="fas fa-magic me-2"></i>FORMAT SQL</button>
                </div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <label class="text-muted small fw-bold text-uppercase mb-2">Raw Query</label>
                        <textarea id="sql-input" class="form-control-premium font-monospace" rows="18" placeholder="SELECT * FROM users WHERE id=1" style="font-size: 0.85rem; background: rgba(0,0,0,0.4); border-color: rgba(255,255,255,0.1);"></textarea>
                    </div>
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="text-muted small fw-bold text-uppercase">Prettified SQL</label>
                            <button onclick="copySQL()" class="btn btn-sm btn-glass-modern"><i class="fas fa-copy"></i></button>
                        </div>
                        <textarea id="sql-output" class="form-control-premium font-monospace" rows="18" readonly style="font-size: 0.85rem; background: rgba(0,0,0,0.6); color: #10b981;"></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
.btn-glass-modern { background: rgba(255,255,255,0.1); color: #fff; border: none; padding: 5px 15px; border-radius: 8px; }
</style>

<script>
function formatSQL() {
    const input = document.getElementById('sql-input').value;
    const output = document.getElementById('sql-output');
    
    if(!input.trim()) return;

    // Simplified SQL Formatting logic
    const keywords = ["SELECT", "FROM", "WHERE", "AND", "OR", "GROUP BY", "ORDER BY", "LIMIT", "INSERT INTO", "UPDATE", "DELETE", "JOIN", "LEFT JOIN", "RIGHT JOIN", "VALUES", "SET"];
    
    let formatted = input.trim();
    
    keywords.forEach(key => {
        const regex = new RegExp("\\b" + key + "\\b", "gi");
        formatted = formatted.replace(regex, "\n" + key);
    });

    output.value = formatted.trim();
    
    if (typeof gsap !== 'undefined') {
        gsap.from(output, { opacity: 0, y: 10, duration: 0.4 });
    }
}

function copySQL() {
    const el = document.getElementById('sql-output');
    el.select();
    document.execCommand('copy');
    alert("SQL copied!");
}
</script>
