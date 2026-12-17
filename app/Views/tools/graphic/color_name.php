<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5 justify-content-center">
        <div class="col-lg-6">
            <div class="glass p-4 p-md-5 text-center" style="border-radius: 40px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center justify-content-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-tint text-primary"></i>
                    </div>
                    <div class="text-start">
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Color Finder</h4>
                        <p class="text-muted small mb-0">Identify colors by their names.</p>
                    </div>
                </div>

                <div class="mb-5 mx-auto" style="max-width: 200px;">
                    <label class="text-muted small fw-bold text-uppercase mb-3 d-block">Pick or Enter HEX</label>
                    <input type="color" id="cn-picker" class="p-0 border-0 bg-transparent w-100" value="#dc2626" style="height: 100px; cursor: pointer;" oninput="findColorName(this.value)">
                </div>

                <div class="mb-4">
                    <div id="res-color-name" class="display-5 fw-bold text-white mb-2">Alizarin Crimson</div>
                    <div id="res-hex" class="h5 text-muted opacity-50">#DC2626</div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// A very simplified color library for demonstration
const colorLibrary = {
    "#000000": "Black",
    "#FFFFFF": "White",
    "#FF0000": "Red",
    "#00FF00": "Lime",
    "#0000FF": "Blue",
    "#FFFF00": "Yellow",
    "#DC2626": "Brand Red",
    "#008000": "Green",
    "#800080": "Purple",
    "#FFA500": "Orange"
};

function findColorName(hex) {
    hex = hex.toUpperCase();
    const name = colorLibrary[hex] || "Custom Color";
    document.getElementById('res-color-name').innerText = name;
    document.getElementById('res-hex').innerText = hex;
    
    if (typeof gsap !== 'undefined') {
        gsap.from("#res-color-name", { scale: 0.9, opacity: 0.8, duration: 0.3 });
    }
}
</script>
