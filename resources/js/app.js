/*
| Vite entry (B9).
|
| Three groups:
|   1. Shared infrastructure always loads: shell interactions, modal, toast, flash alerts and the
|      reusable HTTP / form / notification / session-context helpers.
|   2. Page modules (account flows, buyer flows, publisher portal, administrator portal) load in
|      every environment. They are server-backed presentation modules: each one boots only on its
|      own page and reads its data from the Blade-injected payload plus the JSON endpoints.
|   3. The prototype demo layer (localStorage identity, simulated payment success, demo stores)
|      loads ONLY when the server-rendered runtime flag says the development preview is enabled
|      (config/frontend-transition.php). Production is hard-disabled, so a legacy identity can
|      never start there. A missing context is treated as disabled (fail-safe).
|
| Every page module is loaded through `start()` / `startAwait()`. A module that throws while it boot
| (a missing element on a page it does not own) is contained: an ES static import would abort the
| whole entry, taking shared infrastructure and every later module with it.
*/

/* 1. Shared infrastructure - present in every environment. */
import './ikapi/shared.js';
import './ikapi/shell.js';
import './ikapi/modal.js';
import './ikapi/toast.js';
import './ikapi/shared/session-context.js';
import './ikapi/shared/http.js';
import './ikapi/shared/form-errors.js';
import './ikapi/shared/notifications.js';
import './ikapi/shared/flash.js';
import './ikapi/shared/auth-swap.js';

/* 2. Page modules - isolated loader. */
function start(label, load) {
    void load().catch(function (error) {
        console.error('[ikapi] modul ' + label + ' gagal dijalankan:', error);
    });
}

async function startAwait(label, load) {
    try {
        await load();
    } catch (error) {
        console.error('[ikapi] modul ' + label + ' gagal dijalankan:', error);
    }
}

/* Real (server-backed) flows: no simulated state, each module runs only on its own page. */
start('orders/show', () => import('./ikapi/orders/show.js'));
start('p6/auth/login', () => import('./ikapi/p6/auth/login.js'));
start('p6/auth/register', () => import('./ikapi/p6/auth/register.js'));
start('p6/auth/onboarding', () => import('./ikapi/p6/auth/onboarding.js'));
start('p6/auth/forgot-password', () => import('./ikapi/p6/auth/forgot-password.js'));
start('p6/auth/reset-password', () => import('./ikapi/p6/auth/reset-password.js'));
start('p6/auth/google-link', () => import('./ikapi/p6/auth/google-link.js'));
start('p9/login', () => import('./ikapi/p9/login.js'));
start('p6/account/profile', () => import('./ikapi/p6/account/profile.js'));
start('p6/account/device', () => import('./ikapi/p6/account/device.js'));

/* Publisher portal (P08) and administrator portal (P09): server-backed pages. */
start('p8/dashboard', () => import('./ikapi/p8/dashboard.js'));
start('p8/books', () => import('./ikapi/p8/books.js'));
start('p8/orders', () => import('./ikapi/p8/orders.js'));
start('p8/finance', () => import('./ikapi/p8/finance.js'));
start('p8/reviews', () => import('./ikapi/p8/reviews.js'));
start('p8/settings', () => import('./ikapi/p8/settings.js'));
start('p8/invoice', () => import('./ikapi/p8/invoice.js'));
start('p9/dashboard', () => import('./ikapi/p9/dashboard.js'));
start('p9/users', () => import('./ikapi/p9/users.js'));
start('p9/catalog', () => import('./ikapi/p9/catalog.js'));
start('p9/review-moderation', () => import('./ikapi/p9/review-moderation.js'));
start('p9/monitoring', () => import('./ikapi/p9/monitoring.js'));
start('p9/payouts', () => import('./ikapi/p9/payouts.js'));
start('p9/communities', () => import('./ikapi/p9/communities.js'));
start('p9/discussion-moderation', () => import('./ikapi/p9/discussion-moderation.js'));
start('p9/audit-log', () => import('./ikapi/p9/audit-log.js'));

/* 3. Prototype demo layer - development preview only. */
const runtime = window.IKAPI_RUNTIME || {};

async function bootDemoPreview() {
    /* Demo state layer + shared prototype helpers. */
    await startAwait('demo/state', () => import('./ikapi/demo/state.js'));
    await startAwait('demo/session', () => import('./ikapi/demo/session.js'));
    await startAwait('demo/notice', () => import('./ikapi/demo/notice.js'));
    await startAwait('buyer/toast', () => import('./ikapi/buyer/toast.js'));
    await startAwait('buyer/home', () => import('./ikapi/buyer/home.js'));
    await startAwait('buyer/catalog', () => import('./ikapi/buyer/catalog.js'));
    await startAwait('buyer/detail', () => import('./ikapi/buyer/detail.js'));
    await startAwait('buyer/preview', () => import('./ikapi/buyer/preview.js'));

    /* P06 group A - simulated auth screens still on the prototype (each module only runs on its own page). */
    await startAwait('p6/auth/verify-email', () => import('./ikapi/p6/auth/verify-email.js'));

    /* P06 groups B-E - account, checkout, orders, library, reader, reviews, agenda, help/chatbot. */
    await startAwait('p6/account/settings', () => import('./ikapi/p6/account/settings.js'));
    await startAwait('p6/account/help', () => import('./ikapi/p6/account/help.js'));
    await startAwait('cart/cart', () => import('./ikapi/cart/cart.js'));
    await startAwait('checkout/checkout', () => import('./ikapi/checkout/checkout.js'));
    await startAwait('checkout/payment', () => import('./ikapi/checkout/payment.js'));
    await startAwait('p6/library/index', () => import('./ikapi/p6/library/index.js'));
    await startAwait('p6/reader/reader', () => import('./ikapi/p6/reader/reader.js'));
    await startAwait('p6/reviews/index', () => import('./ikapi/p6/reviews/index.js'));
    await startAwait('p6/agenda/index', () => import('./ikapi/p6/agenda/index.js'));
    await startAwait('p6/agenda/show', () => import('./ikapi/p6/agenda/show.js'));
    await startAwait('p6/help/chatbot', () => import('./ikapi/p6/help/chatbot.js'));

    /* P07 - Community Literasi (one shared core + one thin boot per page). */
    await startAwait('p7/directory', () => import('./ikapi/p7/directory.js'));
    await startAwait('p7/profile', () => import('./ikapi/p7/profile.js'));
    await startAwait('p7/discussion', () => import('./ikapi/p7/discussion.js'));
    await startAwait('p7/topic', () => import('./ikapi/p7/topic.js'));
    await startAwait('p7/reply', () => import('./ikapi/p7/reply.js'));
}

if (runtime.demoPreview === true) {
    // Fire-and-forget: demo modules keep their own DOM-ready guards; a failure in the preview
    // must not stop the shared infrastructure loaded above.
    void bootDemoPreview();
}
