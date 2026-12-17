<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5 justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5" style="border-radius: 30px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-file-excel text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Excel to PDF Converter</h4>
                        <p class="text-muted small mb-0">Convert Excel spreadsheets to PDF format.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="text-muted small fw-bold text-uppercase mb-2">Upload Excel File</label>
                    <input type="file" id="excel-file" accept=".xls,.xlsx" class="form-control-premium" onchange="handleExcelUpload()">
                    <div class="mt-2 text-muted small">
                        <i class="fas fa-info-circle me-1"></i> Supported: .xls, .xlsx
                    </div>
                </div>

                <div id="conversion-result" class="d-none">
                    <div class="alert alert-warning" style="background: rgba(255, 193, 7, 0.1); border: none;">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <strong>Server-Side Processing Required:</strong> Excel to PDF conversion requires backend processing with libraries like PHPExcel or PhpSpreadsheet. This demo shows the upload interface.
                    </div>
                    <div id="file-info" class="p-4 rounded-4" style="background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.05);"></div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 12px 18px; border-radius: 12px; outline: none; }
</style>

<script>
function handleExcelUpload() {
    const file = document.getElementById('excel-file').files[0];
    const container = document.getElementById('conversion-result');
    const info = document.getElementById('file-info');
    
    if(!file) return;
    
    container.classList.remove('d-none');
    
    const sizeKB = (file.size / 1024).toFixed(2);
    
    info.innerHTML = `
        <div class="d-flex align-items-center gap-3 mb-3">
            <i class="fas fa-file-excel text-success" style="font-size: 2rem;"></i>
            <div>
                <h6 class="text-white mb-1">${file.name}</h6>
                <p class="text-muted small mb-0">Size: ${sizeKB} KB</p>
            </div>
        </div>
        <div class="mt-3">
            <button class="btn btn-primary w-100 py-3" disabled>
                <i class="fas fa-sync-alt me-2"></i> CONVERT TO PDF (Server Required)
            </button>
        </div>
    `;
}
</script>
