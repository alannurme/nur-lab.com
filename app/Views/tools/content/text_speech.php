<div class="tool-premium-wrapper">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="glass p-4 p-md-5" style="border-radius: 40px; border: 1px solid rgba(255,255,255,0.1); background: rgba(15,15,18,0.6);">
                <div class="d-flex align-items-center gap-3 mb-5">
                    <div class="icon-circle bg-primary bg-opacity-10 p-3 rounded-circle" style="width: 50px; height: 50px; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-volume-up text-primary"></i>
                    </div>
                    <div>
                        <h4 class="mb-0 fw-bold" style="font-family: 'Outfit', sans-serif;">Text to Speech</h4>
                        <p class="text-muted small mb-0">Professional AI voice narration.</p>
                    </div>
                </div>

                <div class="mb-4">
                    <textarea id="tts-input" class="form-control-premium" rows="8" placeholder="Type or paste text to speak..."></textarea>
                </div>

                <div class="row g-3 align-items-center">
                    <div class="col-md-8">
                        <select id="tts-voices" class="form-control-premium"></select>
                    </div>
                    <div class="col-md-4">
                        <div class="d-flex gap-2">
                            <button onclick="speakText()" class="btn btn-primary-premium flex-grow-1 py-3"><i class="fas fa-play"></i></button>
                            <button onclick="stopSpeech()" class="btn btn-outline-danger px-4" style="border-radius: 12px;"><i class="fas fa-stop"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.form-control-premium { width: 100%; background: rgba(0,0,0,0.3); border: 1px solid rgba(255,255,255,0.1); color: #fff; padding: 15px; border-radius: 12px; outline: none; }
</style>

<script>
let synth = window.speechSynthesis;
let voices = [];

function populateVoices() {
    voices = synth.getVoices();
    const voiceSelect = document.getElementById('tts-voices');
    voiceSelect.innerHTML = '';
    voices.forEach((voice, i) => {
        const option = document.createElement('option');
        option.textContent = `${voice.name} (${voice.lang})`;
        option.value = i;
        voiceSelect.appendChild(option);
    });
}

if (speechSynthesis.onvoiceschanged !== undefined) {
    speechSynthesis.onvoiceschanged = populateVoices;
}
populateVoices();

function speakText() {
    const text = document.getElementById('tts-input').value;
    if (text !== '') {
        const utter = new SpeechSynthesisUtterance(text);
        utter.voice = voices[document.getElementById('tts-voices').value];
        synth.speak(utter);
    }
}

function stopSpeech() {
    synth.cancel();
}
</script>
