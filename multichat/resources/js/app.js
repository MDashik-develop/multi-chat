import '@fontsource/hind-siliguri/bengali-400.css';
import '@fontsource/hind-siliguri/bengali-600.css';
import '@fontsource/hind-siliguri/latin-400.css';
import '@fontsource/hind-siliguri/latin-600.css';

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

    // Redraw only what changed, so text selection and playing audio survive.
    const draw = (id, html) => {
        const element = document.getElementById(id);
        if (!element || html === null || last[id] === html) return false;
        const first = last[id] === undefined;
        last[id] = html;
        if (first && element.innerHTML.trim() === html.trim()) return false;
        element.innerHTML = html;
        return true;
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

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (button.disabled || (!body.value.trim() && !image.files.length)) return;

        button.disabled = true;
        error.textContent = '';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { Accept: 'application/json' },
            });
            if (response.ok) {
                form.reset();
                picked.textContent = '';
                await refresh();
                toBottom();
            } else if (response.status === 419 || response.status === 401) {
                error.textContent = 'লগইনের মেয়াদ শেষ। লেখাটা কপি করে পেজ রিফ্রেশ করুন।';
            } else {
                error.textContent = (await response.json()).message ?? 'মেসেজ পাঠানো যায়নি।';
            }
        } catch {
            error.textContent = 'ইন্টারনেট সংযোগ নেই। আবার পাঠানোর আগে দেখে নিন মেসেজটা গেছে কি না।';
        } finally {
            button.disabled = false;
            body.focus();
        }
    });
}
