/*
| Checkout interaction layer - owner: Ghazy (UC-11..16, contracts C-08/C-09).
|
| Split out of the former p6/checkout/cart.js (B9 Task H). It consumes the cart handoff and prepares
| the checkout summary; it never owns a second cart store and never treats a browser amount as the
| purchase amount.
|
| Consumes: document event `ikapi:cart:checkout-requested` (publisher: cart/cart.js).
| Delegates the payment overlay to resources/js/ikapi/checkout/payment.js.
|
| Every value shown here is presentation of seeded/demo state. The real order comes from
| POST /keranjang/checkout (proposed contract C-09, implemented by Ghazy) - not implemented in B9.
*/
import { onReady } from '../shared.js';

onReady(function () {
    if (!document.querySelector('#cart-filled-view')) return;

    let currentSessionOrderId = 'IKP-20261116-081';

    function formatRupiah(number) {
        return window.IkapiCart ? window.IkapiCart.formatRupiah(number) : 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function toast(message, icon = 'check_circle') {
        if (window.IkapiCart && window.IkapiCart.showToast) return window.IkapiCart.showToast(message, icon);
        return false;
    }

    function renderOrderDetails(items) {
        const container = document.getElementById('order-details-items-list');
        if (!container) return;

        let html = '';
        items.forEach((item) => {
            const title = item.title || '';
            const price = parseInt(item.price || '0', 10);
            html += `
                <div class="flex items-center justify-between text-ink-body">
                  <span class="truncate pr-2">${title}</span>
                  <span class="font-mono font-bold shrink-0">${formatRupiah(price)}</span>
                </div>
              `;
        });
        container.innerHTML = html;
    }

    function syncOrderIdLabels() {
        ['snap-order-id-label', 'status-success-order-id', 'status-pending-order-id', 'status-failed-order-id', 'status-expired-order-id'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.textContent = `Order ID #${currentSessionOrderId}`;
        });
    }

    /* Demo reference generator. Clearly a browser-side placeholder: the real reference is issued by
       the server (C-09) and must never be derived from a random number. */
    function nextDemoReference() {
        return `IKP-20261116-${Math.floor(100 + Math.random() * 900)}`;
    }

    function beginCheckout(handoff) {
        const items = handoff && Array.isArray(handoff.items)
            ? handoff.items
            : (window.IkapiCart ? window.IkapiCart.items() : []);

        if (items.length === 0) {
            toast('Keranjang Anda masih kosong', 'info');
            return;
        }

        currentSessionOrderId = nextDemoReference();
        renderOrderDetails(items);
        syncOrderIdLabels();
        window.IkapiCart?.recalculate();

        if (window.IkapiCheckoutPayment && window.IkapiCheckoutPayment.open) {
            window.IkapiCheckoutPayment.open(currentSessionOrderId);
        }
    }

    document.addEventListener('ikapi:cart:checkout-requested', (event) => beginCheckout(event.detail));

    /* Prototype markup calls triggerDirectPaymentModal() from the checkout button. The name is kept
       for markup compatibility, but the action now goes through the cart handoff. */
    Object.assign(window, {
        triggerDirectPaymentModal: () => {
            if (window.IkapiCart && window.IkapiCart.requestCheckout) return window.IkapiCart.requestCheckout();
            return [];
        },
    });

    window.IkapiCheckout = {
        currentReference: () => currentSessionOrderId,
        beginCheckout,
    };
});
