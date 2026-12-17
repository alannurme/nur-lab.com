<div class="tool-premium-wrapper">
    <div class="row g-4 g-lg-5 justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5 text-center" style="border-radius: 40px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex justify-content-center gap-4 mb-5">
                    <button id="tab-sw" onclick="switchMode('sw')" class="btn btn-glass-modern active px-4">Stopwatch</button>
                    <button id="tab-tm" onclick="switchMode('tm')" class="btn btn-glass-modern px-4">Timer</button>
                </div>

                <div id="sw-area">
                    <div id="sw-display" class="display-1 fw-bold mb-5 font-monospace text-primary" style="letter-spacing: 5px;">00:00:00<span class="fs-4">.00</span></div>
                    
                    <div class="d-flex justify-content-center gap-3 mb-5">
                        <button id="sw-start" onclick="startSW()" class="btn btn-primary-premium px-5 py-3"><i class="fas fa-play me-2"></i>START</button>
                        <button id="sw-lap" onclick="addLap()" class="btn btn-glass-modern px-4" disabled><i class="fas fa-flag"></i></button>
                        <button onclick="resetSW()" class="btn btn-outline-danger px-4" style="border-radius: 15px;"><i class="fas fa-undo"></i></button>
                    </div>

                    <div id="laps-container" class="overflow-auto mt-4 mx-auto" style="max-height: 200px; max-width: 300px;">
                        <!-- Laps here -->
                    </div>
                </div>

                <div id="tm-area" class="d-none">
                    <div class="row g-2 justify-content-center mb-5">
                        <div class="col-3"><input type="number" id="tm-h" class="form-control-premium text-center fs-3" value="0" min="0"></div>
                        <div class="col-1 fs-3">:</div>
                        <div class="col-3"><input type="number" id="tm-m" class="form-control-premium text-center fs-3" value="5" min="0" max="59"></div>
                        <div class="col-1 fs-3">:</div>
                        <div class="col-3"><input type="number" id="tm-s" class="form-control-premium text-center fs-3" value="0" min="0" max="59"></div>
                    </div>
                    
                    <div class="d-flex justify-content-center gap-3">
                        <button id="tm-start" onclick="startTM()" class="btn btn-primary-premium px-5 py-3"><i class="fas fa-hourglass-start me-2"></i>START TIMER</button>
                        <button onclick="resetTM()" class="btn btn-outline-danger px-4" style="border-radius: 15px;"><i class="fas fa-undo"></i></button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.btn-glass-modern { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; transition: 0.3s; }
.btn-glass-modern.active { background: var(--primary); border-color: var(--primary); }
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; border-radius: 15px; outline: none; }
.lap-item { display: flex; justify-content: space-between; padding: 10px; border-bottom: 1px solid rgba(255,255,255,0.05); font-family: monospace; }
</style>

<script>
let swInterval, tmInterval;
let startTime, elapsedTime = 0;
let tmTotalSeconds = 0;

function switchMode(mode) {
    document.getElementById('sw-area').classList.toggle('d-none', mode === 'tm');
    document.getElementById('tm-area').classList.toggle('d-none', mode === 'sw');
    document.getElementById('tab-sw').classList.toggle('active', mode === 'sw');
    document.getElementById('tab-tm').classList.toggle('active', mode === 'tm');
}

function updateSWDisplay() {
    let now = Date.now();
    let diff = now - startTime + elapsedTime;
    let h = Math.floor(diff / 3600000);
    let m = Math.floor((diff % 3600000) / 60000);
    let s = Math.floor((diff % 60000) / 1000);
    let ms = Math.floor((diff % 1000) / 10);
    
    document.getElementById('sw-display').innerHTML = 
        `${h.toString().padStart(2,'0')}:${m.toString().padStart(2,'0')}:${s.toString().padStart(2,'0')}<span class="fs-4">.${ms.toString().padStart(2,'0')}</span>`;
}

function startSW() {
    let btn = document.getElementById('sw-start');
    if (swInterval) {
        clearInterval(swInterval);
        swInterval = null;
        elapsedTime += Date.now() - startTime;
        btn.innerHTML = '<i class="fas fa-play me-2"></i>RESUME';
        document.getElementById('sw-lap').disabled = true;
    } else {
        startTime = Date.now();
        swInterval = setInterval(updateSWDisplay, 10);
        btn.innerHTML = '<i class="fas fa-pause me-2"></i>PAUSE';
        document.getElementById('sw-lap').disabled = false;
    }
}

function resetSW() {
    clearInterval(swInterval);
    swInterval = null;
    elapsedTime = 0;
    document.getElementById('sw-display').innerHTML = '00:00:00<span class="fs-4">.00</span>';
    document.getElementById('sw-start').innerHTML = '<i class="fas fa-play me-2"></i>START';
    document.getElementById('laps-container').innerHTML = "";
    document.getElementById('sw-lap').disabled = true;
}

function addLap() {
    const lapTime = document.getElementById('sw-display').innerText;
    const container = document.getElementById('laps-container');
    const div = document.createElement('div');
    div.className = "lap-item";
    div.innerHTML = `<span>Lap ${container.children.length + 1}</span> <span>${lapTime}</span>`;
    container.prepend(div);
}

function startTM() {
    if (tmInterval) { clearInterval(tmInterval); tmInterval = null; return; }
    
    let h = parseInt(document.getElementById('tm-h').value) || 0;
    let m = parseInt(document.getElementById('tm-m').value) || 0;
    let s = parseInt(document.getElementById('tm-s').value) || 0;
    
    tmTotalSeconds = (h * 3600) + (m * 60) + s;
    if (tmTotalSeconds <= 0) return;

    document.getElementById('tm-start').innerHTML = '<i class="fas fa-stop me-2"></i>STOP';
    
    tmInterval = setInterval(() => {
        tmTotalSeconds--;
        if (tmTotalSeconds <= 0) {
            clearInterval(tmInterval);
            alert("Timer Finished!");
            resetTM();
        }
        let hh = Math.floor(tmTotalSeconds / 3600);
        let mm = Math.floor((tmTotalSeconds % 3600) / 60);
        let ss = tmTotalSeconds % 60;
        document.getElementById('tm-h').value = hh;
        document.getElementById('tm-m').value = mm;
        document.getElementById('tm-s').value = ss;
    }, 1000);
}

function resetTM() {
    clearInterval(tmInterval);
    tmInterval = null;
    document.getElementById('tm-start').innerHTML = '<i class="fas fa-hourglass-start me-2"></i>START TIMER';
}
</script>
