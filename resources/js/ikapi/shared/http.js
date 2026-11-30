/*
| Shared same-origin HTTP helper (B9).
|
| Scope: transport only. It knows nothing about carts, payments, entitlements, commissions or
| administrative workflows - those semantics belong to the owning PIC module.
|
| Contract (docs/backend/frontend-interaction/05-shared-form-and-http-contracts.md):
|   requestJson(url, { method, body, headers }) -> parsed success payload, or throws HttpError
|
| Rules implemented here:
|   - same-origin requests only; CSRF token from <meta name="csrf-token"> when present;
|   - JSON is only parsed when the response declares JSON, otherwise a safe error is produced;
|   - non-2xx responses become HttpError with { status, code, message, errors };
|   - network failure/timeout becomes HttpError code 'network_error';
|   - NEVER retries a mutation automatically.
*/

export class HttpError extends Error {
    constructor(message, { status = 0, code = 'http_error', errors = null } = {}) {
        super(message);
        this.name = 'HttpError';
        this.status = status;
        this.code = code;
        this.errors = errors;
    }
}

function csrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : null;
}

function classify(status) {
    if (status === 401) return 'unauthenticated';
    if (status === 403) return 'forbidden';
    if (status === 404) return 'not_found';
    if (status === 409) return 'conflict';
    if (status === 419) return 'session_expired';
    if (status === 422) return 'validation_failed';
    if (status === 429) return 'too_many_requests';
    if (status >= 500) return 'server_error';
    return 'http_error';
}

async function parseBody(response) {
    const type = response.headers.get('content-type') || '';
    if (!type.includes('json')) {
        return null;
    }
    try {
        return await response.json();
    } catch (e) {
        return null;
    }
}

export async function requestJson(url, options = {}) {
    const method = (options.method || 'GET').toUpperCase();
    const headers = Object.assign({ Accept: 'application/json' }, options.headers || {});
    const init = { method, headers, credentials: 'same-origin' };

    if (options.body !== undefined) {
        if (options.body instanceof FormData) {
            init.body = options.body;
        } else {
            headers['Content-Type'] = 'application/json';
            init.body = JSON.stringify(options.body);
        }
    }

    const token = csrfToken();
    if (token && method !== 'GET' && method !== 'HEAD') {
        headers['X-CSRF-TOKEN'] = token;
    }

    let response;
    try {
        response = await fetch(url, init);
    } catch (e) {
        throw new HttpError('Tidak dapat menghubungi server.', { code: 'network_error' });
    }

    const payload = await parseBody(response);

    if (!response.ok) {
        const body = payload && typeof payload === 'object' ? payload : {};
        throw new HttpError(
            typeof body.message === 'string' && body.message !== ''
                ? body.message
                : 'Permintaan tidak dapat diproses.',
            {
                status: response.status,
                code: typeof body.code === 'string' && body.code !== '' ? body.code : classify(response.status),
                errors: body.details && body.details.errors ? body.details.errors : (body.errors || null),
            },
        );
    }

    if (payload === null) {
        throw new HttpError('Respons server tidak dikenali.', { status: response.status, code: 'invalid_response' });
    }

    return payload;
}
