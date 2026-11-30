/*
| Checkout interaction layer - owner: Ghazy (UC-11..16, contracts C-08/C-09).
|
| Consumes the cart handoff and renders the checkout/payment modal. Real orders come from G2
| (`POST /keranjang/checkout`); the legacy demo reference is used only when the server-controlled
| demo preview is enabled and no real order context exists.
*/
import { onReady } from '../shared.js';
import { demoPreviewEnabled } from '../shared/session-context.js';

onReady(function () {
    if (!document.querySelector('#cart-filled-view')) return;

    const previewEnabled = demoPreviewEnabled();
    let currentSessionOrderId = '';

    function formatRupiah(number) {
        return window.IkapiCart ? window.IkapiCart.formatRupiah(number) : 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function toast(message, icon = 'check_circle') {
        if (window.IkapiCart && window.IkapiCart.showToast) return window.IkapiCart.showToast(message, icon);
        return false;
    }

    /* Safe rendering: textContent only, never innerHTML with database titles. */
    function renderOrderDetails(items) {
        const container = document.getElementById('order-details-items-list');
        if (!container) return;

        container.replaceChildren();

        items.forEach((item) => {
            const row = document.createElement('div');
            row.className = 'flex items-center justify-between text-ink-body';

            const title = document.createElement('span');
            title.className = 'truncate pr-2';
            title.textContent = item.book_title || item.title || '';

            const price = document.createElement('span');
            price.className = 'font-mono font-bold shrink-0';
            price.textContent = formatRupiah(item.subtotal ?? item.price ?? 0);

            row.append(title, price);
            container.append(row);
        });
    }

    function syncOrderIdLabels() {
        if (!currentSessionOrderId) return;

        ['snap-order-id-label', 'status-success-order-id', 'status-pending-order-id', 'status-failed-order-id', 'status-expired-order-id'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.textContent = `Order ID #${currentSessionOrderId}`;
        });
    }

    function nextDemoReference() {
        return `IKP-20261116-${Math.floor(100 + Math.random() * 900)}`;
    }

    function realOrderItems(order) {
        if (!order || !Array.isArray(order.items)) return [];
        return order.items;
    }

    function beginCheckout(handoff) {
        const realOrder = window.IkapiCheckoutOrder;
        const items = realOrder
            ? realOrderItems(realOrder)
            : (handoff && Array.isArray(handoff.items)
                ? handoff.items
                : (window.IkapiCart ? window.IkapiCart.items() : []));

        if (items.length === 0) {
            toast('Keranjang Anda masih kosong', 'info');
            return;
        }

        if (realOrder) {
            currentSessionOrderId = realOrder.reference || '';
            renderOrderDetails(items);
            syncOrderIdLabels();
            window.IkapiCheckoutPayment?.setOrderContext?.(realOrder);
        } else {
            if (!previewEnabled) {
                toast('Checkout belum terhubung ke keranjang tersimpan.', 'info');
                return;
            }
            currentSessionOrderId = nextDemoReference();
            renderOrderDetails(items);
            syncOrderIdLabels();
        }

        window.IkapiCart?.recalculate();

        if (window.IkapiCheckoutPayment && window.IkapiCheckoutPayment.open) {
            window.IkapiCheckoutPayment.open(currentSessionOrderId);
        }
    }

    /* Called by the real checkout flow (G2 response) before opening the payment modal. */
    function setOrderContext(order) {
        if (!order || !order.order_id) return false;

        window.IkapiCheckoutOrder = order;
        currentSessionOrderId = order.reference || '';
        renderOrderDetails(realOrderItems(order));
        syncOrderIdLabels();
        window.IkapiCheckoutPayment?.setOrderContext?.(order);
        window.IkapiCheckoutPayment?.open?.(currentSessionOrderId);

        return true;
    }

    document.addEventListener('ikapi:cart:checkout-requested', (event) => beginCheckout(event.detail));

    Object.assign(window, {
        triggerDirectPaymentModal: () => {
            if (window.IkapiCart && window.IkapiCart.requestCheckout) return window.IkapiCart.requestCheckout();
            return [];
        },
    });

    window.IkapiCheckout = {
        currentReference: () => currentSessionOrderId,
        beginCheckout,
        setOrderContext,
    };
});
