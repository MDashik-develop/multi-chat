const BARS = 36;
const MAX_BYTES = 4 * 1024 * 1024;
let playing = null;

const clock = (seconds) => `${Math.floor(seconds / 60)}:${String(Math.floor(seconds % 60)).padStart(2, '0')}`;

const watcher = new IntersectionObserver((entries) => {
    entries.filter((entry) => entry.isIntersecting).forEach(({ target }) => {
        watcher.unobserve(target);
        target.loadShape();
    });
});

/** Turns every new [data-voice] block inside root into a player. */
export function setupVoices(root) {
    root.querySelectorAll('[data-voice]').forEach((element) => {
        if (element.loadShape) return;

        const audio = element.querySelector('audio');
        const button = element.querySelector('button');
        const slider = element.querySelector('input');
        const time = element.querySelector('.voice-time');
        const bars = Array.from({ length: BARS }, () => document.createElement('i'));
        slider.before(...bars);
        let length = 0;

        const duration = () => (Number.isFinite(audio.duration) && audio.duration) || length;
        const show = () => {
            const part = duration() ? audio.currentTime / duration() : 0;
            bars.forEach((bar, i) => bar.classList.toggle('on', i < part * BARS));
            slider.value = part * 100;
            slider.setAttribute('aria-valuetext', clock(audio.currentTime));
            time.textContent = duration() ? clock(audio.currentTime || duration()) : '';
        };

        element.loadShape = async () => {
            try {
                const response = await fetch(audio.src);
                if (!response.ok || Number(response.headers.get('Content-Length')) > MAX_BYTES) return;
                const sound = await new OfflineAudioContext(1, 1, 44100).decodeAudioData(await response.arrayBuffer());
                const samples = sound.getChannelData(0);
                const size = Math.max(1, Math.floor(samples.length / BARS));
                const peaks = bars.map((_, i) => {
                    let peak = 0;
                    for (let j = i * size; j < (i + 1) * size; j += 16) peak = Math.max(peak, Math.abs(samples[j] ?? 0));
                    return peak;
                });
                const loudest = Math.max(...peaks) || 1;
                bars.forEach((bar, i) => (bar.style.height = `${Math.round((peaks[i] / loudest) * 100)}%`));
                length = sound.duration;
                show();
            } catch {
                // The browser cannot read this format's shape. Flat bars still work as a seek line.
            }
        };

        button.addEventListener('click', () => {
            if (!audio.paused) return audio.pause();
            if (playing && playing !== audio) playing.pause();
            playing = audio;
            audio.play().catch(() => (time.textContent = 'চলছে না'));
        });
        slider.addEventListener('input', () => {
            if (duration()) audio.currentTime = (slider.value / 100) * duration();
            show();
        });
        audio.addEventListener('play', () => element.classList.add('playing'));
        audio.addEventListener('pause', () => element.classList.remove('playing'));
        ['play', 'pause'].forEach((name) => audio.addEventListener(name, () => button.setAttribute('aria-label', audio.paused ? 'ভয়েস চালান' : 'ভয়েস থামান')));
        audio.addEventListener('timeupdate', show);
        audio.addEventListener('ended', () => {
            audio.currentTime = 0;
            show();
        });
        watcher.observe(element);
    });
}
