/*
| Vite entry (B9).
|
| Three groups:
|   1. Shared infrastructure always loads: shell interactions, modal, toast, flash alerts and the
|      reusable HTTP / form / notification / session-context helpers.
|   2. Real account flows (login, admin login, register, forgot/reset password, onboarding, profile) always load: they are server-backed
|      presentation modules with no simulated state and each only runs on its own page.
|   3. Prototype demo modules load ONLY when the server-rendered runtime flag says the development
|      preview is enabled (config/frontend-transition.php). Production is hard-disabled, so a legacy
|      localStorage identity or simulated payment success can never start there. A missing context is
|      treated as disabled (fail-safe).
|
| The demo group is imported dynamically (one literal import per module, so Vite can still bundle it).
| This is the single gate: feature modules do not each need their own environment check.
*/

/* Shared infrastructure - present in every environment. */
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

/* Real (server-backed) account flows: presentation only, no demo state. Each module runs only on its own page. */
import './ikapi/p6/auth/login.js';
import './ikapi/p6/auth/register.js';
import './ikapi/p6/auth/onboarding.js';
import './ikapi/p6/auth/forgot-password.js';
import './ikapi/p6/auth/reset-password.js';
import './ikapi/p6/auth/google-link.js';
import './ikapi/p9/login.js';
import './ikapi/p6/account/profile.js';
import './ikapi/p6/account/device.js';

const runtime = window.IKAPI_RUNTIME || {};
const demoPreview = runtime.demoPreview === true;

async function bootDemoPreview() {

    /* Demo state layer + shared prototype helpers. */
    await import('./ikapi/demo/state.js');
    await import('./ikapi/demo/session.js');
    await import('./ikapi/demo/notice.js');
    await import('./ikapi/buyer/toast.js');
    await import('./ikapi/buyer/home.js');
    await import('./ikapi/buyer/catalog.js');
    await import('./ikapi/buyer/detail.js');
    await import('./ikapi/buyer/preview.js');

    /* P06 group A - simulated auth screens still on the prototype (each module only runs on its own page). */
    await import('./ikapi/p6/auth/verify-email.js');

    /* P06 groups B-E - account, checkout, orders, library, reader, reviews, agenda, help/chatbot. */
    await import('./ikapi/p6/account/settings.js');
    await import('./ikapi/p6/account/help.js');
    await import('./ikapi/cart/cart.js');
    await import('./ikapi/checkout/checkout.js');
    await import('./ikapi/checkout/payment.js');
    await import('./ikapi/p6/orders/index.js');
    await import('./ikapi/p6/library/index.js');
    await import('./ikapi/p6/reader/reader.js');
    await import('./ikapi/p6/reviews/index.js');
    await import('./ikapi/p6/agenda/index.js');
    await import('./ikapi/p6/agenda/show.js');
    await import('./ikapi/p6/help/chatbot.js');

    /* P07 - Community Literasi (one shared core + one thin boot per page). */
    await import('./ikapi/p7/directory.js');
    await import('./ikapi/p7/profile.js');
    await import('./ikapi/p7/discussion.js');
    await import('./ikapi/p7/topic.js');
    await import('./ikapi/p7/reply.js');

    /* P08 - Portal Penerbit (publisher persona, own shell bindings). */
    await import('./ikapi/p8/dashboard.js');
    await import('./ikapi/p8/books.js');
    await import('./ikapi/p8/orders.js');
    await import('./ikapi/p8/finance.js');
    await import('./ikapi/p8/reviews.js');
    await import('./ikapi/p8/settings.js');
    await import('./ikapi/p8/invoice.js');

    /* P09 - Portal Administrator (own shell bindings, moderation reads the P07 demo store). */
    await import('./ikapi/p9/dashboard.js');
    await import('./ikapi/p9/users.js');
    await import('./ikapi/p9/catalog.js');
    await import('./ikapi/p9/review-moderation.js');
    await import('./ikapi/p9/monitoring.js');
    await import('./ikapi/p9/payouts.js');
    await import('./ikapi/p9/communities.js');
    await import('./ikapi/p9/discussion-moderation.js');
}

if (demoPreview) {
    // Fire-and-forget: demo modules keep their own DOM-ready guards; a failure in the preview
    // must not stop the shared infrastructure loaded above.
    void bootDemoPreview();
}
