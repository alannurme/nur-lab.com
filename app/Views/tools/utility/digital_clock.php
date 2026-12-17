<div class="tool-premium-wrapper">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-5 text-center" style="border-radius: 50px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.8); position: relative; overflow: hidden;">
                <!-- Decorative background pulse -->
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 300px; height: 300px; background: radial-gradient(circle, var(--primary) 0%, transparent 70%); opacity: 0.1; filter: blur(50px); pointer-events: none;"></div>
                
                <div id="clock-day" class="text-primary fw-bold text-uppercase mb-2" style="letter-spacing: 5px; font-size: 1.2rem;">Sunday</div>
                <div id="clock-time" class="display-1 fw-bold mb-3 font-monospace" style="font-size: 7rem; text-shadow: 0 0 30px rgba(var(--primary-rgb), 0.3);">00:00:00</div>
                <div id="clock-date" class="h4 text-muted mb-5">January 25, 2026</div>

                <div class="d-flex justify-content-center gap-3">
                    <button onclick="toggleFormat(12)" id="fmt-12" class="btn btn-glass-modern active px-4">12H</button>
                    <button onclick="toggleFormat(24)" id="fmt-24" class="btn btn-glass-modern px-4">24H</button>
                    <button onclick="toggleFullscreen()" class="btn btn-glass-modern px-4"><i class="fas fa-expand"></i></button>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.btn-glass-modern { background: rgba(255,255,255,0.05); color: #fff; border: 1px solid rgba(255,255,255,0.1); border-radius: 12px; transition: 0.3s; }
.btn-glass-modern.active { background: var(--primary); border-color: var(--primary); }
</style>

<script>
let timeFormat = 12;

function updateClock() {
    const now = new Date();
    const clock = document.getElementById('clock-time');
    const dateEl = document.getElementById('clock-date');
    const dayEl = document.getElementById('clock-day');

    let h = now.getHours();
    let m = now.getMinutes();
    let s = now.getSeconds();
    let ampm = h >= 12 ? ' PM' : ' AM';

    if (timeFormat === 12) {
        h = h % 12;
        h = h ? h : 12;
    }

    clock.innerText = h.toString().padStart(2, '0') + ":" + m.toString().padStart(2, '0') + ":" + s.toString().padStart(2, '0') + (timeFormat === 12 ? ampm : "");
    
    dateEl.innerText = now.toLocaleDateString(undefined, { month: 'long', day: 'numeric', year: 'numeric' });
    dayEl.innerText = now.toLocaleDateString(undefined, { weekday: 'long' });
}

function toggleFormat(fmt) {
    timeFormat = fmt;
    document.getElementById('fmt-12').classList.toggle('active', fmt === 12);
    document.getElementById('fmt-24').classList.toggle('active', fmt === 24);
}

function toggleFullscreen() {
    if (!document.fullscreenElement) {
        document.documentElement.requestFullscreen();
    } else {
        document.exitFullscreen();
    }
}

setInterval(updateClock, 1000);
updateClock();
</script>
