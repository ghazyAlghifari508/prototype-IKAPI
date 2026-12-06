// Animated move between the auth pages (Masuk <-> Daftar <-> Lupa kata sandi ...).
//
// A link marked data-auth-swap="forward" | "back" slides the form panel out, then opens the page; the next page
// reads a one-time hint from sessionStorage and slides its own panel in from the same side. Purely visual:
// the link still points to the real URL, so without JavaScript (or with "reduce motion", a modified click, a new
// tab, ...) it is a normal link, and nothing here decides who may see a page.

const KEY = 'ikapi-auth-swap';
const LEAVE_MS = 240;
const HINT_TTL_MS = 5000;

const reduceMotion = () => window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

function readHint() {
    try {
        const raw = window.sessionStorage.getItem(KEY);
        window.sessionStorage.removeItem(KEY);
        const hint = raw ? JSON.parse(raw) : null;

        if (hint && (hint.dir === 'forward' || hint.dir === 'back') && Date.now() - hint.at < HINT_TTL_MS) return hint.dir;
    } catch (e) { /* storage blocked: the page simply appears without the entrance */ }

    return null;
}

function writeHint(dir) {
    try {
        window.sessionStorage.setItem(KEY, JSON.stringify({ dir: dir, at: Date.now() }));
    } catch (e) { /* ignore */ }
}

function ready(fn) {
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fn);
    else fn();
}

ready(function () {
    const panel = document.querySelector('[data-auth-panel]');
    if (!panel) return;

    const clear = () => panel.classList.remove('auth-leave-forward', 'auth-leave-back', 'auth-enter-forward', 'auth-enter-back');

    /* ---- entrance: only right after one of our animated links ---- */
    const arrived = readHint();
    if (arrived && !reduceMotion()) {
        panel.classList.add('auth-enter-' + arrived);
        panel.addEventListener('animationend', function done() {
            panel.classList.remove('auth-enter-' + arrived);
            panel.removeEventListener('animationend', done);
        });
    }

    /* Back/forward cache: never show a page frozen half way out. */
    window.addEventListener('pageshow', function (event) { if (event.persisted) clear(); });

    /* ---- exit ---- */
    let leaving = false;

    document.addEventListener('click', function (event) {
        const link = event.target instanceof Element ? event.target.closest('a[data-auth-swap]') : null;

        if (!link || event.defaultPrevented || leaving || reduceMotion()) return;
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (link.target && link.target !== '_self') return;
        if (link.hasAttribute('download')) return;

        const dir = link.getAttribute('data-auth-swap') === 'back' ? 'back' : 'forward';
        const url = new URL(link.href, window.location.href);

        if (url.origin !== window.location.origin || url.href === window.location.href) return;

        event.preventDefault();
        leaving = true;
        writeHint(dir);
        panel.classList.add('auth-leave-' + dir);

        // animationend can be skipped (tab in the background), so a timer guarantees the navigation happens
        window.setTimeout(function () { window.location.assign(url.href); }, LEAVE_MS);
    });
});
