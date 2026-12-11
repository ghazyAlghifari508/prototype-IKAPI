/*
| Shared client context reader (B9).
|
| The server renders a minimal JSON identity context and a few named routes in every product shell
| (components/ikapi/session-context.blade.php).
|
| Safety rules:
|   - a missing context yields empty defaults instead of throwing;
|   - the context carries presentation data only, never authorization;
|   - nothing here writes to localStorage or changes identity.
*/

const DEFAULT_RUNTIME = Object.freeze({ routes: {} });

export function runtimeConfig() {
    if (window.IKAPI_RUNTIME && typeof window.IKAPI_RUNTIME === 'object') {
        return window.IKAPI_RUNTIME;
    }
    return DEFAULT_RUNTIME;
}

export function routeUrl(name) {
    const routes = runtimeConfig().routes || {};
    return typeof routes[name] === 'string' && routes[name] !== '' ? routes[name] : null;
}

/* Minimal presentation identity: { authenticated, role, name, initials, email, portal }. */
export function identityContext() {
    const el = document.getElementById('ikapi-identity-context');
    if (!el || !el.textContent) {
        return { authenticated: false, role: null, name: '', initials: '', email: '', portal: null };
    }

    try {
        const parsed = JSON.parse(el.textContent);
        return parsed && typeof parsed === 'object'
            ? parsed
            : { authenticated: false, role: null, name: '', initials: '', email: '', portal: null };
    } catch (e) {
        return { authenticated: false, role: null, name: '', initials: '', email: '', portal: null };
    }
}
