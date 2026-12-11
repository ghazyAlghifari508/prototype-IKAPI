/*
| Vite entry (B9).
|
| Two groups, no simulation layer:
|   1. Shared infrastructure always loads: shell interactions, modal, toast, flash alerts and the
|      reusable HTTP / form / notification / session-context helpers.
|   2. Page modules load in every environment. They are server-backed presentation modules: each one
|      boots only on its own page and reads its data from the Blade-injected payload plus the JSON
|      endpoints. There is no demo/simulation mode, no localStorage identity and no simulated payment.
|
| Every page module is loaded through `start()`. A module that throws while it boots (a missing element
| on a page it does not own) is contained: an ES static import would abort the whole entry, taking the
| shared infrastructure and every later module with it.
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

start('orders/show', () => import('./ikapi/orders/show.js'));

/* Account and auth pages. */
start('p6/auth/login', () => import('./ikapi/p6/auth/login.js'));
start('p6/auth/register', () => import('./ikapi/p6/auth/register.js'));
start('p6/auth/verify-email', () => import('./ikapi/p6/auth/verify-email.js'));
start('p6/auth/onboarding', () => import('./ikapi/p6/auth/onboarding.js'));
start('p6/auth/forgot-password', () => import('./ikapi/p6/auth/forgot-password.js'));
start('p6/auth/reset-password', () => import('./ikapi/p6/auth/reset-password.js'));
start('p6/auth/google-link', () => import('./ikapi/p6/auth/google-link.js'));
start('p9/login', () => import('./ikapi/p9/login.js'));
start('p6/account/profile', () => import('./ikapi/p6/account/profile.js'));
start('p6/account/device', () => import('./ikapi/p6/account/device.js'));
start('p6/account/settings', () => import('./ikapi/p6/account/settings.js'));
start('p6/account/help', () => import('./ikapi/p6/account/help.js'));

/* Buyer commerce, library, reader, reviews, agenda and help. */
start('catalog/home', () => import('./ikapi/catalog/home.js'));
start('catalog/index', () => import('./ikapi/catalog/index.js'));
start('catalog/detail', () => import('./ikapi/catalog/detail.js'));
start('catalog/preview', () => import('./ikapi/catalog/preview.js'));
start('cart/cart', () => import('./ikapi/cart/cart.js'));
start('checkout/checkout', () => import('./ikapi/checkout/checkout.js'));
start('checkout/payment', () => import('./ikapi/checkout/payment.js'));
start('p6/library/index', () => import('./ikapi/p6/library/index.js'));
start('p6/reader/reader', () => import('./ikapi/p6/reader/reader.js'));
start('p6/reviews/index', () => import('./ikapi/p6/reviews/index.js'));
start('p6/agenda/index', () => import('./ikapi/p6/agenda/index.js'));
start('p6/agenda/show', () => import('./ikapi/p6/agenda/show.js'));
start('p6/help/chatbot', () => import('./ikapi/p6/help/chatbot.js'));

/* Community Literasi (one shared core + one thin boot per page). */
start('p7/directory', () => import('./ikapi/p7/directory.js'));
start('p7/profile', () => import('./ikapi/p7/profile.js'));
start('p7/discussion', () => import('./ikapi/p7/discussion.js'));
start('p7/topic', () => import('./ikapi/p7/topic.js'));
start('p7/reply', () => import('./ikapi/p7/reply.js'));

/* Publisher portal (P08) and administrator portal (P09). */
start('p8/dashboard', () => import('./ikapi/p8/dashboard.js'));
start('p8/books', () => import('./ikapi/p8/books.js'));
start('p8/orders', () => import('./ikapi/p8/orders.js'));
start('p8/finance', () => import('./ikapi/p8/finance.js'));
start('p8/reviews', () => import('./ikapi/p8/reviews.js'));
start('p8/settings', () => import('./ikapi/p8/settings.js'));
start('p8/invoice', () => import('./ikapi/p8/invoice.js'));
start('p9/dashboard', () => import('./ikapi/p9/dashboard.js'));
start('p9/users', () => import('./ikapi/p9/users.js'));
start('p9/news', () => import('./ikapi/p9/news.js'));
start('p9/catalog', () => import('./ikapi/p9/catalog.js'));
start('p9/review-moderation', () => import('./ikapi/p9/review-moderation.js'));
start('p9/monitoring', () => import('./ikapi/p9/monitoring.js'));
start('p9/payouts', () => import('./ikapi/p9/payouts.js'));
start('p9/communities', () => import('./ikapi/p9/communities.js'));
start('p9/discussion-moderation', () => import('./ikapi/p9/discussion-moderation.js'));
start('p9/audit-log', () => import('./ikapi/p9/audit-log.js'));
