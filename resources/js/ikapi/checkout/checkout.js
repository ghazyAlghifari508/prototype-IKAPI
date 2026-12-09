/*
| Checkout interaction layer - owner: Ghazy (UC-11..16, contracts C-08/C-09).
|
| The cart handoff is persisted through the existing G1/G2 endpoints before the
| payment modal opens. No frontend-generated order reference is used.
*/
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#cart-filled-view')) return;

    let currentSessionOrderId = '';
    let creating = false;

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

    function syncOrderIdLabels(reference) {
        if (!reference) return;

        ['snap-order-id-label', 'status-success-order-id', 'status-pending-order-id', 'status-failed-order-id', 'status-expired-order-id'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.textContent = `Order ID #${reference}`;
        });
    }

    function realOrderItems(order) {
        if (!order || !Array.isArray(order.items)) return [];
        return order.items;
    }

    function nextIdempotencyKey() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }

        return 'checkout-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
    }

    function setCheckoutButtonBusy(busy) {
        const button = document.getElementById('btn-checkout');
        if (!button) return;

        button.disabled = busy;
        button.classList.toggle('opacity-60', busy);
        button.classList.toggle('cursor-not-allowed', busy);
        button.classList.toggle('cursor-pointer', !busy);
    }

    async function beginCheckout(handoff) {
        const realOrder = window.IkapiCheckoutOrder;

        if (realOrder) {
            currentSessionOrderId = realOrder.reference || '';
            renderOrderDetails(realOrderItems(realOrder));
            syncOrderIdLabels(currentSessionOrderId);
            window.IkapiCheckoutPayment?.setOrderContext?.(realOrder);
            window.IkapiCheckoutPayment?.open?.(currentSessionOrderId);
            return;
        }

        if (creating) return;

        const items = handoff && Array.isArray(handoff.items)
            ? handoff.items
            : (window.IkapiCart ? window.IkapiCart.items() : []);

        if (items.length === 0) {
            toast('Keranjang Anda masih kosong', 'info');
            return;
        }

        const selected = items
            .map((item) => Number(item.id))
            .filter((id) => Number.isInteger(id) && id > 0);

        if (selected.length === 0) {
            toast('Buku di keranjang belum tersimpan di database demo.', 'info');
            return;
        }

        creating = true;
        setCheckoutButtonBusy(true);

        try {
            const preview = await requestJson('/keranjang/checkout/preview', {
                method: 'POST',
                body: { selected_book_ids: selected },
            });

            const order = await requestJson('/keranjang/checkout', {
                method: 'POST',
                body: {
                    quote_id: preview.data.quote_id,
                    idempotency_key: nextIdempotencyKey(),
                    selected_book_ids: selected,
                },
            });

            setOrderContext(order.data);
            window.IkapiCart?.recalculate();
        } catch (error) {
            const message = (error && error.message) || 'Pesanan belum dapat dibuat. Silakan coba lagi.';
            toast(message, 'error');
        } finally {
            creating = false;
            setCheckoutButtonBusy(false);
        }
    }

    /* Called by the real checkout response before opening the payment modal. */
    function setOrderContext(order) {
        if (!order || !order.order_id) return false;

        window.IkapiCheckoutOrder = order;
        currentSessionOrderId = order.reference || '';
        renderOrderDetails(realOrderItems(order));
        syncOrderIdLabels(currentSessionOrderId);
        window.IkapiCheckoutPayment?.setOrderContext?.(order);
        window.IkapiCheckoutPayment?.open?.(currentSessionOrderId);

        return true;
    }

    document.addEventListener('ikapi:cart:checkout-requested', (event) => {
        void beginCheckout(event.detail);
    });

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
