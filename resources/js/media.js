const MAX_EDGE = 1600;

/** Shrinks large photos before upload. Falls back to the original if that fails or does not help. */
export async function compressImage(file) {
    if (file.size < 300 * 1024) return file;
    try {
        const bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        const scale = Math.min(1, MAX_EDGE / Math.max(bitmap.width, bitmap.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bitmap.width * scale);
        canvas.height = Math.round(bitmap.height * scale);
        const context = canvas.getContext('2d');
        context.fillStyle = '#fff'; // JPEG has no transparency
        context.fillRect(0, 0, canvas.width, canvas.height);
        context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
        const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.82));
        return blob && blob.size < file.size ? new File([blob], 'photo.jpg', { type: 'image/jpeg' }) : file;
    } catch {
        return file;
    }
}

/** Records the microphone. Browsers record in formats Meta may refuse, so the result is re-encoded. */
export async function startRecording(format) {
    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
    const recorder = new MediaRecorder(stream);
    const chunks = [];
    recorder.addEventListener('dataavailable', (event) => chunks.push(event.data));
    recorder.start();

    const release = () => stream.getTracks().forEach((track) => track.stop());
    return {
        cancel() {
            recorder.stop();
            release();
        },
        async finish() {
            const stopped = new Promise((resolve) => recorder.addEventListener('stop', resolve, { once: true }));
            recorder.stop();
            await stopped;
            release();
            return encode(new Blob(chunks, { type: recorder.mimeType }), format);
        },
    };
}

async function encode(blob, format) {
    const rate = format === 'wav' ? 16000 : 24000;
    const reader = new AudioContext();
    const decoded = await reader.decodeAudioData(await blob.arrayBuffer());
    reader.close();

    // Rendering offline mixes to mono and resamples in one go.
    const offline = new OfflineAudioContext(1, Math.ceil(decoded.duration * rate), rate);
    const source = offline.createBufferSource();
    source.buffer = decoded;
    source.connect(offline.destination);
    source.start();
    const samples = (await offline.startRendering()).getChannelData(0);
    const pcm = Int16Array.from(samples, (sample) => Math.max(-1, Math.min(1, sample)) * 32767);

    return format === 'wav'
        ? new File([wavHeader(pcm.byteLength, rate), pcm], 'voice.wav', { type: 'audio/wav' })
        : new File(await mp3(pcm, rate), 'voice.mp3', { type: 'audio/mpeg' });
}

async function mp3(pcm, rate) {
    const { Mp3Encoder } = await import('@breezystack/lamejs');
    const encoder = new Mp3Encoder(1, rate, 48);
    const parts = [];
    for (let i = 0; i < pcm.length; i += 1152) {
        parts.push(encoder.encodeBuffer(pcm.subarray(i, i + 1152)));
    }
    parts.push(encoder.flush());
    return parts;
}

function wavHeader(length, rate) {
    const view = new DataView(new ArrayBuffer(44));
    const text = (offset, value) => [...value].forEach((letter, i) => view.setUint8(offset + i, letter.charCodeAt(0)));
    text(0, 'RIFF');
    view.setUint32(4, 36 + length, true);
    text(8, 'WAVEfmt ');
    view.setUint32(16, 16, true);
    view.setUint16(20, 1, true); // PCM
    view.setUint16(22, 1, true); // mono
    view.setUint32(24, rate, true);
    view.setUint32(28, rate * 2, true);
    view.setUint16(32, 2, true);
    view.setUint16(34, 16, true);
    text(36, 'data');
    view.setUint32(40, length, true);
    return view;
}
