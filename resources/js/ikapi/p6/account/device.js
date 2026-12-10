// Account settings: "Perangkat yang sedang digunakan".
// The server already rendered a description from the User-Agent header. This module refines it with the browser's
// client hints, which is the only way to learn the phone model (Chromium on Android) and whether Windows is 10 or 11.
// Nothing is stored or sent anywhere: it only rewrites the text of the card.
import { onReady } from '../../shared.js';

onReady(function () {
    const card = document.querySelector('[data-device-card]');
    if (!card || !navigator.userAgentData || typeof navigator.userAgentData.getHighEntropyValues !== 'function') return;

    const set = (selector, text) => {
        const el = card.querySelector(selector);
        if (el && text) el.textContent = text;
    };

    navigator.userAgentData.getHighEntropyValues(['model', 'platform', 'platformVersion']).then(function (hints) {
        const platform = String(hints.platform || navigator.userAgentData.platform || '');
        const version = String(hints.platformVersion || '');
        const model = String(hints.model || '').trim();

        if (platform === 'Windows') {
            const major = parseInt(version.split('.')[0], 10);
            if (!Number.isNaN(major)) set('[data-device-os]', major >= 13 ? 'Windows 11' : 'Windows 10');
            if (!model) set('[data-device-name]', major >= 13 ? 'PC Windows 11' : 'PC Windows 10');
        } else if (platform === 'Android') {
            if (version) set('[data-device-os]', 'Android ' + version.split('.')[0]);
            if (model) {
                set('[data-device-name]', model);
                card.querySelector('[data-device-model-note]')?.classList.add('hidden');
            }
        } else if (platform === 'macOS') {
            set('[data-device-os]', 'macOS');
        }
    }).catch(function () { /* keep the server-rendered text */ });
});
