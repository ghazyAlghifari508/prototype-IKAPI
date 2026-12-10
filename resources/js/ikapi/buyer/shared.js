/*
| Shared buyer-page helpers (toast, cart badge, canonical cart calls).
|
| The cart lives in MySQL: every add/remove goes through the backend routes and the badge is
| painted from the server summary. There is no client-side cart counter anymore.
*/
import { requestJson, HttpError } from '../shared/http.js';

export { onReady } from '../shared.js';

export function showToast(message) {
    if (window.IkapiBuyerToast) return window.IkapiBuyerToast.show(message);
    return false;
}

/* Paint every header badge from the authoritative count returned by the server. */
export function setCartBadge(count) {
    var badges = document.querySelectorAll('.ikapi-cart-badge');
    if (!badges.length) return null;

    var safe = Math.max(0, parseInt(count, 10) || 0);

    badges.forEach(function (badge) {
        badge.textContent = String(safe);
        badge.classList.add('scale-125');
        window.setTimeout(function () { badge.classList.remove('scale-125'); }, 200);
    });

    return safe;
}

function loginUrl() {
    var routes = (window.IKAPI_RUNTIME && window.IKAPI_RUNTIME.routes) || {};

    return typeof routes.login === 'string' && routes.login !== '' ? routes.login : '/masuk';
}

function redirectToLogin() {
    window.location.href = loginUrl();
}

/**
 * POST /keranjang/items -> { ok, created, message, data: summary }.
 * Returns null when the visitor is not signed in (the browser navigates to the login page).
 */
export async function addToCart(bookId) {
    try {
        return await requestJson('/keranjang/items', {
            method: 'POST',
            body: { book_id: Number(bookId) },
        });
    } catch (error) {
        if (error instanceof HttpError && (error.status === 401 || error.status === 419)) {
            redirectToLogin();
            return null;
        }
        throw error;
    }
}

/**
 * DELETE /keranjang/items/{book} -> { ok, removed, message, data: summary }.
 */
export async function removeFromCart(bookId) {
    try {
        return await requestJson('/keranjang/items/' + Number(bookId), { method: 'DELETE' });
    } catch (error) {
        if (error instanceof HttpError && (error.status === 401 || error.status === 419)) {
            redirectToLogin();
            return null;
        }
        throw error;
    }
}
