/*
| Shared flash alerts.
|
| Server messages (session status/info/error) are rendered by <x-ikapi.flash>; this module wires their close
| button and auto-dismiss, and exposes window.IkapiFlash.show(message, type) so scripts can raise an alert with
| exactly the same look (e.g. a rejected file or a failed request).
|
|   type: 'success' | 'info' | 'error'   (errors stay until closed; the others dismiss themselves)
*/
import { onReady } from '../shared.js';

const AUTO_DISMISS_MS = { success: 6000, info: 6000 };

const STYLES = {
    success: { box: 'border-green-200 bg-green-50 text-green-800', icon: 'check_circle' },
    info: { box: 'border-border-subtle bg-white text-ink-body', icon: 'info' },
    error: { box: 'border-red-200 bg-red-50 text-red-700', icon: 'error' },
};

function region() {
    let el = document.querySelector('[data-ikapi-flash-region]');
    if (!el) {
        el = document.createElement('div');
        el.setAttribute('data-ikapi-flash-region', '');
        el.setAttribute('aria-live', 'polite');
        el.className = 'pointer-events-none fixed inset-x-0 top-4 z-[100] flex flex-col items-center gap-2 px-4 sm:items-end sm:px-6';
        document.body.appendChild(el);
    }
    return el;
}

function dismiss(node) {
    if (!node || !node.parentNode) return;
    node.parentNode.removeChild(node);
}

function arm(node) {
    const type = node.getAttribute('data-ikapi-flash') || 'info';
    const close = node.querySelector('[data-ikapi-flash-close]');
    if (close) close.addEventListener('click', () => dismiss(node));
    if (AUTO_DISMISS_MS[type]) window.setTimeout(() => dismiss(node), AUTO_DISMISS_MS[type]);
}

export function showFlash(message, type = 'info') {
    if (typeof message !== 'string' || message === '') return false;

    const kind = STYLES[type] ? type : 'info';
    const style = STYLES[kind];
    const node = document.createElement('div');

    node.setAttribute('data-ikapi-flash', kind);
    node.setAttribute('role', kind === 'error' ? 'alert' : 'status');
    node.className = 'pointer-events-auto flex w-full max-w-md items-start gap-2.5 rounded-xl border p-3.5 shadow-[0_12px_32px_rgba(34,34,37,0.14)] ' + style.box;

    const icon = document.createElement('span');
    icon.className = 'material-symbols-outlined mt-0.5 shrink-0 text-[20px]';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = style.icon;

    const text = document.createElement('p');
    text.className = 'flex-1 text-[13px] font-semibold leading-relaxed';
    text.setAttribute('data-ikapi-flash-text', '');
    text.textContent = message; // textContent: messages are never interpreted as HTML

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'focus-ring shrink-0 rounded text-ink-muted hover:text-ink-body';
    close.setAttribute('data-ikapi-flash-close', '');
    close.setAttribute('aria-label', 'Tutup pesan');
    const closeIcon = document.createElement('span');
    closeIcon.className = 'material-symbols-outlined text-[18px]';
    closeIcon.setAttribute('aria-hidden', 'true');
    closeIcon.textContent = 'close';
    close.appendChild(closeIcon);

    node.append(icon, text, close);
    region().appendChild(node);
    arm(node);

    return true;
}

window.IkapiFlash = { show: showFlash };

onReady(() => {
    document.querySelectorAll('[data-ikapi-flash]').forEach(arm);
});
