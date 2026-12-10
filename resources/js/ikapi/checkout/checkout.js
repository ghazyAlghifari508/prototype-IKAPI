/*
| Checkout interaction layer - owner: Ghazy (UC-11..16, contracts C-08/C-09).
|
| The cart handoff is persisted through the existing G1/G2 endpoints before the
| payment modal opens. No frontend-generated order reference is used.
*/
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';
import { setCartBadge } from '../buyer/shared.js';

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

    /* Amounts always come from the persisted order payload, never from the DOM. */
    function renderOrderAmounts(order) {
        if (!order) return;

        const subtotal = document.getElementById('order-details-subtotal');
        const serviceFee = document.getElementById('order-details-service-fee');
        const total = document.getElementById('order-details-total');

        if (subtotal) subtotal.textContent = formatRupiah(order.subtotal ?? order.total ?? 0);
        if (total) total.textContent = formatRupiah(order.total ?? 0);

        if (serviceFee) {
            serviceFee.textContent = Number(order.service_fee || 0) > 0
                ? formatRupiah(order.service_fee)
                : 'Gratis';
        }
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

    /* Server reasons -> buyer-readable copy (never a raw exception). */
    function checkoutErrorMessage(error) {
        const code = error && error.code;

        if (code === 'cart_empty') return 'Keranjang belanja masih kosong.';
        if (code === 'invalid_items') return 'Buku sudah tidak tersedia dalam katalog.';
        if (code === 'price_changed') return 'Harga buku berubah. Silakan periksa kembali pesanan.';
        if (code === 'checkout_conflict') return (error && error.message) || 'Sesi checkout sudah tidak berlaku. Silakan muat ulang keranjang.';

        const errors = error && error.errors;
        if (errors) {
            const first = Object.keys(errors)[0];
            if (first && Array.isArray(errors[first]) && errors[first].length > 0) {
                return errors[first][0];
            }
        }

        return (error && error.message) || 'Pesanan belum dapat dibuat. Silakan coba lagi.';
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
            renderOrderAmounts(realOrder);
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

            const cartSummary = order.data && order.data.cart;
            if (cartSummary) {
                setCartBadge(cartSummary.count || 0);
                window.IkapiCart?.applySummary?.(cartSummary);
            }

            toast('Pesanan berhasil dibuat. Lanjutkan pembayaran.', 'check_circle');
        } catch (error) {
            toast(checkoutErrorMessage(error), 'error');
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
        renderOrderAmounts(order);
        syncOrderIdLabels(currentSessionOrderId);
        window.IkapiCheckoutPayment?.setOrderContext?.(order);
        window.IkapiCheckoutPayment?.open?.(currentSessionOrderId);

        return true;
    }

    document.addEventListener('ikapi:cart:checkout-requested', (event) => {
        void beginCheckout(event.detail);
    });

    /* Resume an existing pending order without creating a second one (?order=<id>). */
    async function resumeExistingOrder(orderId) {
        try {
            const payload = await requestJson('/akun/pesanan/' + Number(orderId));
            if (!setOrderContext(payload.data)) {
                toast('Pesanan tidak dapat dimuat.', 'error');
            }
        } catch (error) {
            toast(checkoutErrorMessage(error), 'error');
        }
    }

    const resumeOrderId = new URLSearchParams(window.location.search).get('order');
    if (resumeOrderId) {
        void resumeExistingOrder(resumeOrderId);
    }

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
