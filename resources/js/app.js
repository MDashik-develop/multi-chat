import '@fontsource/hind-siliguri/bengali-400.css';
import '@fontsource/hind-siliguri/bengali-600.css';
import '@fontsource/hind-siliguri/latin-400.css';
import '@fontsource/hind-siliguri/latin-600.css';

import { compressImage, startRecording } from './media';
import { setupApiForm, setupFieldRows } from './api-form';
import { setupVoices } from './voice';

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

const page = document.documentElement;
const remember = (key, value) => {
    try {
        localStorage[key] = value;
    } catch {
        // Private windows may refuse storage; the choice then lasts for this page only.
    }
};

$('#theme')?.addEventListener('click', () => {
    const dark = page.dataset.theme !== 'dark';
    if (dark) page.dataset.theme = 'dark';
    else delete page.dataset.theme;
    $('[name=theme-color]').content = dark ? '#202b27' : '#fafcfa';
    remember('theme', dark ? 'dark' : 'light');
});

const menu = $('#menu');
if (menu) {
    const wide = matchMedia('(width >= 48rem)');
    const drawer = (open) => {
        document.body.classList.toggle('drawer-open', open);
        menu.setAttribute('aria-expanded', open);
    };
    const sync = () => {
        drawer(false);
        if (wide.matches) menu.setAttribute('aria-expanded', page.dataset.sidebar !== 'collapsed');
    };
    sync();
    wide.addEventListener('change', sync);
    menu.addEventListener('click', () => {
        if (!wide.matches) {
            drawer(true);
            $('#sidebar a').focus();
            return;
        }
        const collapse = page.dataset.sidebar !== 'collapsed';
        if (collapse) page.dataset.sidebar = 'collapsed';
        else delete page.dataset.sidebar;
        remember('sidebar', collapse ? 'collapsed' : 'open');
        sync();
    });
    $('#scrim').addEventListener('click', () => drawer(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && document.body.classList.contains('drawer-open')) {
            drawer(false);
            menu.focus();
        }
    });
}

document.querySelectorAll('[data-toggle]').forEach((button) => {
    button.addEventListener('click', () => {
        const panel = document.getElementById(button.dataset.toggle);
        panel.hidden = !panel.hidden;
        document.querySelectorAll(`[data-toggle="${button.dataset.toggle}"][aria-expanded]`).forEach((b) => b.setAttribute('aria-expanded', !panel.hidden));
    });
});

if ($('#api-form')) {
    setupApiForm();
    setupFieldRows();
}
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
    // Photos have no height until they load; stay at the newest message meanwhile.
    let settling = true;
    setTimeout(() => (settling = false), 3000);
    scroller?.addEventListener('wheel', () => (settling = false), { passive: true, once: true });
    scroller?.addEventListener('touchmove', () => (settling = false), { passive: true, once: true });
    scroller?.addEventListener('load', () => settling && toBottom(), true);

    // Replace only the rows that changed, so playing audio and selected text survive.
    const sources = new WeakMap();
    // Note the server's HTML before the voice players add to it.
    document.querySelectorAll('#list > *, #thread > *, #window > *').forEach((row) => sources.set(row, row.outerHTML));
    if (scroller) setupVoices(scroller);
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
        setupVoices(element);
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
            const badge = $('#unread');
            badge.textContent = data.unread;
            badge.hidden = !data.unread;
            document.querySelectorAll('[data-unread]').forEach((count) => {
                const number = count.dataset.unread ? (data.unreadBy[count.dataset.unread] ?? 0) : data.unread;
                count.textContent = number;
                count.hidden = !number;
            });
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

    const showPicked = () => {
        const file = image.files[0];
        const preview = picked.querySelector('img');
        URL.revokeObjectURL(preview.src);
        picked.hidden = !file;
        if (!file) return preview.removeAttribute('src');
        preview.src = URL.createObjectURL(file);
        picked.querySelector('span').textContent = file.name;
    };
    image.addEventListener('change', showPicked);
    picked.querySelector('button').addEventListener('click', () => {
        image.value = '';
        showPicked();
    });

    $('#thread').addEventListener('click', async (event) => {
        const choice = event.target.closest('[data-react]');
        if (!choice) return;
        choice.closest('details').open = false;
        error.textContent = '';
        try {
            const response = await fetch(choice.dataset.react, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': form.elements._token.value, 'Content-Type': 'application/json', Accept: 'application/json' },
                body: JSON.stringify({ emoji: choice.dataset.emoji || null }),
            });
            if (!response.ok) error.textContent = (await response.json()).message ?? 'রিঅ্যাকশন দেওয়া যায়নি।';
            await refresh();
        } catch {
            error.textContent = 'ইন্টারনেট সংযোগ নেই, রিঅ্যাকশন যায়নি।';
        }
    });
    document.addEventListener('click', (event) => {
        document.querySelectorAll('#thread details[open]').forEach((menu) => menu.contains(event.target) || (menu.open = false));
    });

    // The channels show "typing" for about twenty seconds, so repeat it while the writing goes on.
    let lastTyping = 0;
    const tellTyping = () => {
        if (Date.now() - lastTyping < 15000) return;
        lastTyping = Date.now();
        fetch(form.dataset.typing, { method: 'POST', headers: { 'X-CSRF-TOKEN': form.elements._token.value, Accept: 'application/json' } }).catch(() => {});
    };
    body.addEventListener('input', () => body.value.trim() && tellTyping());

    body.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    // Shown at once; the next refresh swaps it for the saved message.
    const showPending = (text, file) => {
        const row = document.createElement('article');
        row.className = 'flex flex-col items-end gap-1 opacity-60';
        if (file?.type.startsWith('image/')) {
            const preview = new Image();
            preview.className = 'max-h-80 max-w-[85%] rounded-2xl sm:max-w-[70%]';
            preview.alt = 'পাঠানো হচ্ছে এমন ছবি';
            preview.onload = toBottom;
            preview.src = URL.createObjectURL(file);
            row.append(preview);
        }
        if (text) {
            const bubble = document.createElement('p');
            bubble.className = 'bubble bubble-mine whitespace-pre-wrap';
            bubble.textContent = text;
            row.append(bubble);
        }
        const state = document.createElement('p');
        state.className = 'px-1 text-xs text-soft';
        state.textContent = file?.type.startsWith('audio/') ? 'ভয়েস পাঠানো হচ্ছে' : 'পাঠানো হচ্ছে';
        row.append(state);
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
                lastTyping = 0; // sending ended the indicator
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
        showPicked();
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

        tellTyping();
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
