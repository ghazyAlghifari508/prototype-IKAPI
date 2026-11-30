/*
| Payment presentation and prototype simulation - owner: Ghazy (UC-11..16, contracts C-10/C-11).
|
| Split out of the former p6/checkout/cart.js (B9 Task H). Contains the payment method selector,
| order-details drawer, countdown label, and the four simulated status panels that shipped with the
| prototype. Midtrans is NOT implemented here: no Snap script, no token, no webhook, no status
| polling, no fulfillment.
|
| Authority boundary:
|   - every status shown by this module is a LOCAL DEMO state (`setDemoPaymentStatus`), never a
|     persisted payment/order status;
|   - it never calls a payment endpoint and never grants an entitlement or an invoice;
|   - when the server-controlled demo preview is disabled (production default), the simulation is
|     replaced by an honest "not available" message instead of a fake success.
|
| Interface published to other modules:
|   window.IkapiCheckoutPayment = { open(reference), close(), selectMethod(code, name) }
| The inline prototype handlers still call the global functions below (markup compatibility).
*/
import { onReady } from '../shared.js';
import { demoPreviewEnabled } from '../shared/session-context.js';
import { notifyInfo } from '../shared/notifications.js';

onReady(function () {
    if (!document.querySelector('#cart-filled-view')) return;

    const previewEnabled = demoPreviewEnabled();
    let selectedPaymentMethodName = 'GoPay / QRIS';

    function notify(message, icon = 'info') {
        if (window.IkapiCart && window.IkapiCart.showToast) return window.IkapiCart.showToast(message, icon);
        return notifyInfo(message);
    }

    function unavailable() {
        notify('Pembayaran belum tersedia pada versi ini.', 'info');
    }

    function hideAllSnapSubviews() {
        document.getElementById('snap-selection-view')?.classList.add('hidden');
        document.getElementById('status-berhasil')?.classList.add('hidden');
        document.getElementById('status-menunggu')?.classList.add('hidden');
        document.getElementById('status-gagal')?.classList.add('hidden');
        document.getElementById('status-kedaluwarsa')?.classList.add('hidden');
    }

    function backToSnapSelector() {
        hideAllSnapSubviews();
        document.getElementById('snap-selection-view')?.classList.remove('hidden');
    }

    function closeSnapOverlay() {
        const snap = document.getElementById('snap-overlay');
        if (snap) {
            snap.classList.add('hidden');
            snap.classList.remove('flex');
            document.body.style.overflow = '';
        }
        document.dispatchEvent(new CustomEvent('ikapi:checkout:closed'));
    }

    function openSnap(reference) {
        if (!previewEnabled) {
            unavailable();
            return;
        }

        const label = document.getElementById('snap-order-id-label');
        if (label && reference) label.textContent = `Order ID #${reference}`;

        const snap = document.getElementById('snap-overlay');
        if (snap) {
            snap.classList.remove('hidden');
            snap.classList.add('flex');
            document.body.style.overflow = 'hidden';
            backToSnapSelector();
        }
    }

    function toggleOrderDetailsDrawer() {
        const drawer = document.getElementById('order-details-drawer');
        const chevron = document.getElementById('detail-chevron');
        if (!drawer) return;

        const isHidden = drawer.classList.contains('hidden');
        if (isHidden) {
            drawer.classList.remove('hidden');
            chevron?.classList.add('rotate-180');
        } else {
            drawer.classList.add('hidden');
            chevron?.classList.remove('rotate-180');
        }
    }

    function toggleVaAccordion() {
        const sublist = document.getElementById('va-sublist');
        const chevron = document.getElementById('va-chevron');
        if (!sublist) return;

        const isHidden = sublist.classList.contains('hidden');
        if (isHidden) {
            sublist.classList.remove('hidden');
            chevron?.classList.add('rotate-180');
        } else {
            sublist.classList.add('hidden');
            chevron?.classList.remove('rotate-180');
        }
    }

    /* Select payment method -> current prototype behaviour is a pending-state simulation. Disabled
       preview: honest unavailable, no simulated transition. */
    function selectPaymentMethod(code, name) {
        if (!previewEnabled) {
            unavailable();
            return;
        }

        selectedPaymentMethodName = name;
        const methodLabel = document.getElementById('status-pending-method');
        if (methodLabel) methodLabel.textContent = name;

        notify(`Menghubungkan ke ${name}...`, 'sync');
        setTimeout(() => {
            setDemoPaymentStatus('menunggu');
        }, 400);
    }

    /* Explicit demo-only state switch used by the QA panel in the prototype markup. */
    function setDemoPaymentStatus(status) {
        if (!previewEnabled) {
            unavailable();
            return;
        }

        hideAllSnapSubviews();
        if (status === 'berhasil') {
            document.getElementById('status-berhasil')?.classList.remove('hidden');
            notify('Pembayaran berhasil dikonfirmasi!', 'check_circle');
        } else if (status === 'menunggu') {
            document.getElementById('status-menunggu')?.classList.remove('hidden');
        } else if (status === 'gagal') {
            document.getElementById('status-gagal')?.classList.remove('hidden');
        } else if (status === 'kedaluwarsa') {
            document.getElementById('status-kedaluwarsa')?.classList.remove('hidden');
        }
    }

    /* Does NOT make the payment successful: there is no verified gateway response in the prototype. */
    function checkPaymentStatus() {
        if (!previewEnabled) {
            unavailable();
            return;
        }

        notify('Memeriksa status transaksi ke gateway...', 'sync');
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSnapOverlay();
        }
    });

    document.getElementById('snap-overlay')?.addEventListener('click', (e) => {
        if (e.target.id === 'snap-overlay') closeSnapOverlay();
    });

    // The QA status panel is a development aid; hide it entirely when the preview is off.
    if (!previewEnabled) {
        const qaPanel = document.querySelector('#snap-selection-view details');
        if (qaPanel) qaPanel.classList.add('hidden');
    }

    // Prototype markup calls these from inline handlers; ES modules are scoped, so publish them.
    Object.assign(window, {
        backToSnapSelector,
        checkPaymentStatus,
        closeSnapOverlay,
        selectPaymentMethod,
        setDemoPaymentStatus,
        toggleOrderDetailsDrawer,
        toggleVaAccordion,
    });

    window.IkapiCheckoutPayment = {
        open: openSnap,
        close: closeSnapOverlay,
        selectMethod: selectPaymentMethod,
        previewEnabled,
    };
});
