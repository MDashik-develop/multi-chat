import '@fontsource/hind-siliguri/bengali-400.css';
import '@fontsource/hind-siliguri/bengali-600.css';
import '@fontsource/hind-siliguri/latin-400.css';
import '@fontsource/hind-siliguri/latin-600.css';

import { compressImage, startRecording } from './media';

const $ = (selector) => document.querySelector(selector);
const inbox = $('[data-poll]');

document.querySelectorAll('[data-copy]').forEach((button) => {
    button.addEventListener('click', async () => {
        await navigator.clipboard.writeText(button.dataset.copy);
        button.textContent = 'কপি হয়েছে';
    });
});

document.querySelectorAll('[data-autosubmit]').forEach((field) => {
    field.addEventListener('change', () => field.form.submit());
});

document.querySelectorAll('[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
        if (!confirm(form.dataset.confirm)) event.preventDefault();
    });
});

if (inbox) startInbox();

function startInbox() {
    const scroller = $('#scroller');
    const form = $('#reply');
    const error = $('#reply-error');
    const offline = $('#offline');
    const title = document.title;
    const last = {};
    let running = false;
    let again = false;

    const toBottom = () => scroller && (scroller.scrollTop = scroller.scrollHeight);
    toBottom();

    // Replace only the rows that changed, so playing audio and selected text survive.
    const sources = new WeakMap();
    const draw = (id, html) => {
        const element = document.getElementById(id);
        if (!element || html === null || last[id] === html) return false;
        last[id] = html;

        const template = document.createElement('template');
        template.innerHTML = html;
        const source = (node) => sources.get(node) ?? node.outerHTML;
        let cursor = element.firstElementChild;
        let changed = false;
        const removeCursor = () => {
            const next = cursor.nextElementSibling;
            cursor.remove();
            cursor = next;
            changed = true;
        };

        for (const row of [...template.content.children]) {
            const wanted = row.outerHTML;
            let match = cursor;
            while (match && source(match) !== wanted) match = match.nextElementSibling;

            if (match) {
                while (cursor !== match) removeCursor();
                cursor = match.nextElementSibling;
            } else {
                sources.set(row, wanted);
                element.insertBefore(row, cursor);
                changed = true;
            }
        }
        while (cursor) removeCursor();
        return changed;
    };

    async function refresh() {
        if (running) {
            again = true;
            return;
        }
        running = true;
        try {
            const url = new URL(inbox.dataset.poll, location.origin);
            url.searchParams.set('visible', document.hidden ? 0 : 1);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (response.status === 401 || response.redirected) return location.reload();
            if (!response.ok) throw new Error(response.status);
            const data = await response.json();

            const atBottom = scroller && scroller.scrollHeight - scroller.scrollTop - scroller.clientHeight < 80;
            draw('list', data.list);
            draw('window', data.window);
            if (draw('thread', data.thread) && atBottom) toBottom();
            if (form) form.querySelector('fieldset').disabled = !data.canReply;
            document.title = data.unread ? `(${data.unread}) ${title}` : title;
            offline.hidden = true;
        } catch {
            offline.hidden = false;
        } finally {
            running = false;
            if (again) {
                again = false;
                refresh();
            }
        }
    }

    setInterval(() => document.hidden || refresh(), 4000);
    // Keep the unread count in the tab title going, just less often.
    setInterval(() => document.hidden && refresh(), 20000);
    document.addEventListener('visibilitychange', () => document.hidden || refresh());

    if (!form) return;

    const body = form.elements.body;
    const image = form.elements.image;
    const button = form.querySelector('[type=submit]');
    const picked = $('#picked');

    image.addEventListener('change', () => {
        picked.textContent = image.files[0]?.name ?? '';
    });

    body.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    // Shown at once; the next refresh swaps it for the saved message.
    const showPending = (text, file) => {
        const row = document.createElement('article');
        row.className = 'flex flex-col items-end opacity-60';
        const bubble = document.createElement('div');
        bubble.className = 'max-w-[80%] rounded-lg bg-brand px-3 py-2 whitespace-pre-wrap text-white wrap-anywhere';
        if (file?.type.startsWith('image/')) {
            const preview = new Image();
            preview.className = 'max-h-72 rounded';
            preview.onload = toBottom;
            preview.src = URL.createObjectURL(file);
            bubble.append(preview);
        } else if (file) {
            bubble.append('🎤 ভয়েস');
        }
        if (text) bubble.append(text);
        const state = document.createElement('p');
        state.className = 'mt-0.5 text-xs text-soft';
        state.textContent = 'পাঠানো হচ্ছে';
        row.append(bubble, state);
        $('#thread').append(row);
        toBottom();
        return row;
    };

    async function send(text, field, file) {
        if (button.disabled) return false;
        button.disabled = true;
        error.textContent = '';
        const pending = showPending(text, file);
        const fail = (message) => {
            pending.remove();
            error.textContent = message;
            return false;
        };

        try {
            const data = new FormData();
            data.set('_token', form.elements._token.value);
            if (text) data.set('body', text);
            if (file) data.set(field, file, file.name ?? field);

            const response = await fetch(form.action, { method: 'POST', body: data, headers: { Accept: 'application/json' } });
            if (response.ok) {
                await refresh();
                toBottom();
                return true;
            }
            if (response.status === 419 || response.status === 401) return fail('লগইনের মেয়াদ শেষ। লেখাটা কপি করে পেজ রিফ্রেশ করুন।');
            if (response.status === 413) return fail('ফাইলটা সার্ভারের সীমার চেয়ে বড়।');
            return fail((await response.json()).message ?? 'মেসেজ পাঠানো যায়নি।');
        } catch {
            return fail('ইন্টারনেট সংযোগ নেই। আবার পাঠানোর আগে দেখে নিন মেসেজটা গেছে কি না।');
        } finally {
            button.disabled = false;
        }
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const text = body.value.trim();
        const original = image.files[0];
        if (button.disabled || (!text && !original)) return;

        const file = original && (await compressImage(original));
        // Clear at once so the next message can be typed while this one is sent.
        body.value = '';
        image.value = '';
        picked.textContent = '';
        body.focus();
        if (!(await send(text, 'image', file)) && !body.value) {
            body.value = text;
        }
    });

    const recordButton = $('#record');
    const fieldset = form.querySelector('fieldset');
    const panel = $('#recording');
    const clock = $('#record-time');
    const sendVoice = $('#record-send');
    let recording = null;
    let timer = null;

    const closeRecorder = () => {
        clearInterval(timer);
        recording = null;
        panel.hidden = true;
        fieldset.hidden = false;
    };

    recordButton.addEventListener('click', async () => {
        error.textContent = '';
        recordButton.disabled = true;
        try {
            recording = await startRecording(recordButton.dataset.format);
        } catch (problem) {
            error.textContent = !window.isSecureContext
                ? 'ভয়েস রেকর্ড করতে সাইটটা https:// দিয়ে খুলুন।'
                : problem.name === 'NotAllowedError'
                  ? 'ব্রাউজারে মাইক্রোফোনের অনুমতি দিন।'
                  : 'মাইক্রোফোন পাওয়া যায়নি।';
            return;
        } finally {
            recordButton.disabled = false;
        }

        const started = Date.now();
        clock.textContent = '0:00';
        fieldset.hidden = true;
        panel.hidden = false;
        sendVoice.disabled = false;
        timer = setInterval(() => {
            const seconds = Math.floor((Date.now() - started) / 1000);
            clock.textContent = `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`;
            if (seconds >= 120) sendVoice.click(); // two minutes keeps uploads small
        }, 250);
    });

    $('#record-cancel').addEventListener('click', () => {
        recording?.cancel();
        closeRecorder();
    });

    sendVoice.addEventListener('click', async () => {
        if (!recording || sendVoice.disabled) return;
        sendVoice.disabled = true;
        clearInterval(timer);
        try {
            const file = await recording.finish();
            closeRecorder();
            await send('', 'audio', file);
        } catch {
            closeRecorder();
            error.textContent = 'ভয়েসটা তৈরি করা যায়নি। আবার রেকর্ড করুন।';
        }
    });
}
