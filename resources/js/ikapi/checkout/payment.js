/*
| Payment presentation + real Sandbox initiation - owner: Ghazy (UC-11..16).
|
| Real path: POST /keranjang/pembayaran -> Midtrans Snap.js with the server token.
| Snap callbacks never mark an order paid; onSuccess shows "verification needed".
|
| Authority boundary: the server owns amounts, order state and payment state.
*/
import { onReady } from '../shared.js';
import { notifyInfo } from '../shared/notifications.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#cart-filled-view')) return;

    let selectedPaymentMethodName = 'GoPay / QRIS';
    let realOrder = null;
    let realPayment = null;
    let initiating = false;
    let countdownTimer = null;

    function notify(message, icon = 'info') {
        if (window.IkapiCart && window.IkapiCart.showToast) return window.IkapiCart.showToast(message, icon);
        return notifyInfo(message);
    }

    function formatRupiah(number) {
        return 'Rp ' + Number(number || 0).toLocaleString('id-ID');
    }

    function resetAccordions() {
        document.getElementById('va-sublist')?.classList.add('hidden');
        document.getElementById('va-chevron')?.classList.remove('rotate-180');
        document.getElementById('va-sublist')?.previousElementSibling?.setAttribute('aria-expanded', 'false');
        document.getElementById('order-details-drawer')?.classList.add('hidden');
        document.getElementById('detail-chevron')?.classList.remove('rotate-180');
        document.getElementById('btn-toggle-order-details')?.setAttribute('aria-expanded', 'false');
        document.querySelector('#snap-selection-view details')?.removeAttribute('open');
    }

    function resetPaymentUi() {
        resetAccordions();

        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }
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
        resetPaymentUi();
        const snap = document.getElementById('snap-overlay');
        if (snap) {
            snap.classList.add('hidden');
            snap.classList.remove('flex');
            document.body.style.overflow = '';
        }
        document.dispatchEvent(new CustomEvent('ikapi:checkout:closed'));
    }

    function openSnap(reference) {
        resetAccordions();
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
        const button = document.getElementById('btn-toggle-order-details');
        if (!drawer) return;

        const isHidden = drawer.classList.contains('hidden');
        drawer.classList.toggle('hidden', !isHidden);
        chevron?.classList.toggle('rotate-180', isHidden);
        button?.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    }

    function toggleVaAccordion() {
        const sublist = document.getElementById('va-sublist');
        const chevron = document.getElementById('va-chevron');
        const button = sublist?.previousElementSibling;
        if (!sublist) return;

        const isHidden = sublist.classList.contains('hidden');
        sublist.classList.toggle('hidden', !isHidden);
        chevron?.classList.toggle('rotate-180', isHidden);
        button?.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    }

    function uiMethodToInternal(code) {
        return {
            qris: 'qris',
            'va-bca': 'va_bca',
            'va-mandiri': 'va_mandiri',
            'va-bni': 'va_bni',
            'va-bri': 'va_bri',
            shopeepay: 'shopeepay',
            credit_card: 'credit_card',
        }[code] || null;
    }

    function setTotals(amount) {
        ['snap-total-display', 'order-details-total', 'status-berhasil-total', 'status-menunggu-total'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.textContent = formatRupiah(amount);
        });
    }

    function startCountdown(expiresAtIso, serverTimeIso) {
        if (countdownTimer) {
            clearInterval(countdownTimer);
            countdownTimer = null;
        }

        const label = document.getElementById('snap-countdown-timer');
        if (!label) return;

        const expiresAt = Date.parse(expiresAtIso || '');
        if (!Number.isFinite(expiresAt)) {
            label.textContent = 'Batas waktu pembayaran';
            return;
        }

        const serverNow = Date.parse(serverTimeIso || '');
        const offset = Number.isFinite(serverNow) ? serverNow - Date.now() : 0;

        const tick = () => {
            const remaining = Math.max(0, expiresAt - (Date.now() + offset));
            if (remaining <= 0) {
                label.textContent = 'Batas waktu pembayaran telah berakhir';
                clearInterval(countdownTimer);
                countdownTimer = null;
                return;
            }
            const totalSeconds = Math.floor(remaining / 1000);
            const hours = String(Math.floor(totalSeconds / 3600)).padStart(2, '0');
            const minutes = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
            const seconds = String(totalSeconds % 60).padStart(2, '0');
            label.textContent = `Selesaikan dalam ${hours}:${minutes}:${seconds}`;
        };

        tick();
        countdownTimer = setInterval(tick, 1000);
    }

    function applyOrderContext(order) {
        realOrder = order || null;
        if (!realOrder) return;

        const reference = realOrder.reference || realOrder.order_reference || '';
        const label = document.getElementById('snap-order-id-label');
        if (label) label.textContent = `Order ID #${reference}`;

        setTotals(realOrder.total ?? realOrder.amount);

        const subtotalEl = document.getElementById('order-details-subtotal');
        if (subtotalEl && realOrder.subtotal !== undefined && realOrder.subtotal !== null) {
            subtotalEl.textContent = formatRupiah(realOrder.subtotal);
        }

        const feeEl = document.getElementById('order-details-service-fee');
        if (feeEl) {
            feeEl.textContent = Number(realOrder.service_fee || 0) > 0 ? formatRupiah(realOrder.service_fee) : 'Gratis';
        }
        startCountdown(realOrder.order_payment_expires_at || realOrder.payment_expires_at, realOrder.server_time);

        ['status-success-order-id', 'status-pending-order-id', 'status-failed-order-id', 'status-expired-order-id'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.textContent = `Order ID #${reference}`;
        });
    }

    function snapCallbacks() {
        return {
            onSuccess() {
                // Snap callback is provider evidence only; verified finalization is backend-owned.
                hideAllSnapSubviews();
                document.getElementById('status-menunggu')?.classList.remove('hidden');
                notify('Pembayaran sedang diverifikasi. Silakan periksa kembali status pembayaran Anda.', 'info');
            },
            onPending() {
                hideAllSnapSubviews();
                document.getElementById('status-menunggu')?.classList.remove('hidden');
                notify('Pembayaran menunggu diselesaikan.', 'sync');
            },
            onError() {
                hideAllSnapSubviews();
                document.getElementById('status-gagal')?.classList.remove('hidden');
                notify('Terjadi kendala pada pembayaran. Silakan coba lagi.', 'error');
            },
            onClose() {
                // Closing the popup never cancels the persisted attempt.
                notify('Sesi pembayaran disimpan. Anda dapat melanjutkan pembayaran ini.', 'info');
            },
        };
    }

    function openSnapToken(token) {
        if (!window.snap || typeof window.snap.pay !== 'function') {
            notify('Snap pembayaran gagal dimuat. Muat ulang halaman untuk melanjutkan.', 'error');
            return;
        }

        window.snap.pay(token, snapCallbacks());
    }

    async function initiateRealPayment(uiCode, name) {
        if (!realOrder || initiating) return true;

        const method = uiMethodToInternal(uiCode);
        if (!method) {
            notify('Metode pembayaran belum didukung.', 'info');
            return true;
        }

        if (realPayment && realPayment.session && realPayment.session.available
            && realPayment.method === method && realPayment.session.token) {
            openSnapToken(realPayment.session.token);
            return true;
        }

        initiating = true;
        selectedPaymentMethodName = name || selectedPaymentMethodName;
        notify(`Menghubungkan ke ${name}...`, 'sync');

        try {
            const payload = await requestJson('/keranjang/pembayaran', {
                method: 'POST',
                body: { order_id: realOrder.order_id || realOrder.id, method },
            });

            realPayment = payload.data || null;
            const methodLabel = document.getElementById('status-pending-method');
            if (methodLabel) methodLabel.textContent = name || method;

            if (realPayment?.session?.available && realPayment.session.token) {
                openSnapToken(realPayment.session.token);
            } else {
                showPending(realPayment);
                notify('Pembayaran menunggu diselesaikan. Tekan Cek Status Transaksi.', 'sync');
            }
        } catch (error) {
            const code = error && error.code;
            const message = (error && error.message)
                || 'Pesanan belum dapat dibayar. Silakan coba lagi.';
            hideAllSnapSubviews();
            if (code === 'order_not_payable') {
                document.getElementById('status-kedaluwarsa')?.classList.remove('hidden');
            } else {
                document.getElementById('status-gagal')?.classList.remove('hidden');
            }
            notify(message, 'error');
        } finally {
            initiating = false;
        }

        return true;
    }

    function methodLabel(method) {
        return {
            qris: 'GoPay / QRIS',
            va_bca: 'BCA Virtual Account',
            va_mandiri: 'Mandiri Bill Payment',
            va_bni: 'BNI Virtual Account',
            va_bri: 'BRI Virtual Account',
            shopeepay: 'ShopeePay',
            credit_card: 'Kartu Kredit / Debit',
        }[method] || method || selectedPaymentMethodName;
    }

    function formatPaidAt(iso) {
        const date = new Date(iso || '');
        if (Number.isNaN(date.getTime())) return '-';
        return date.toLocaleString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' WIB';
    }

    function showSuccess(data) {
        hideAllSnapSubviews();
        document.getElementById('status-berhasil')?.classList.remove('hidden');
        setTotals(data.amount ?? realPayment?.amount);
        const method = document.getElementById('status-berhasil-method');
        if (method) method.textContent = methodLabel(data.payment_method ?? data.method);
        const paidAt = document.getElementById('status-berhasil-paid-at');
        if (paidAt) paidAt.textContent = formatPaidAt(data.paid_at);
    }

    function showPending(data) {
        hideAllSnapSubviews();
        document.getElementById('status-menunggu')?.classList.remove('hidden');
        const method = document.getElementById('status-pending-method');
        if (method) method.textContent = methodLabel(data?.method ?? realPayment?.method);
    }

    /* Real order available -> backend initiation. No frontend-only payment success. */
    function selectPaymentMethod(code, name) {
        if (realOrder) {
            void initiateRealPayment(code, name);
            return;
        }

        notify('Pilih metode setelah pesanan berhasil dibuat.', 'info');
    }

    async function checkPaymentStatus() {
        if (!realPayment) {
            notify('Belum ada transaksi untuk diperiksa.', 'info');
            return;
        }

        try {
            const payload = await requestJson(`/keranjang/pembayaran/${realPayment.payment_id}/refresh`, { method: 'POST' });
            realPayment = payload.data || realPayment;

            if (realPayment.payment_status === 'paid' && realPayment.order_status === 'paid') {
                showSuccess(realPayment);
                notify('Pembayaran berhasil. E-book Anda sudah tersedia di perpustakaan.', 'check_circle');
            } else if (realPayment.payment_status === 'pending') {
                showPending(realPayment);
                notify('Status tersimpan: menunggu pembayaran.', 'sync');
            } else if (realPayment.payment_status === 'failed') {
                hideAllSnapSubviews();
                document.getElementById('status-gagal')?.classList.remove('hidden');
                notify('Pembayaran sebelumnya gagal.', 'error');
            } else {
                hideAllSnapSubviews();
                document.getElementById('status-kedaluwarsa')?.classList.remove('hidden');
                notify('Sesi pembayaran sudah tidak aktif.', 'info');
            }
        } catch (error) {
            notify((error && error.message) || 'Status pembayaran belum dapat dimuat.', 'error');
        }
    }

    async function resumePayment(paymentId) {
        try {
            const payload = await requestJson(`/keranjang/pembayaran/${paymentId}`, { method: 'GET' });
            const data = payload.data;
            realPayment = data;
            realOrder = {
                order_id: data.order_id,
                reference: data.order_reference,
                total: data.amount,
                currency: data.currency,
                order_payment_expires_at: data.order_payment_expires_at,
                server_time: data.server_time,
            };
            applyOrderContext(realOrder);
            openSnap(data.order_reference);

            if (data.payment_status === 'paid' && data.order_status === 'paid') {
                showSuccess(data);
            } else if (data.payment_status === 'pending') {
                showPending(data);
                notify('Sesi pembayaran ditemukan. Tekan Cek Status Transaksi untuk melanjutkan.', 'info');
            } else {
                hideAllSnapSubviews();
                document.getElementById('status-kedaluwarsa')?.classList.remove('hidden');
            }
        } catch (error) {
            notify('Sesi pembayaran tidak ditemukan atau bukan milik akun ini.', 'error');
        }
    }

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeSnapOverlay();
        }
    });

    document.getElementById('snap-overlay')?.addEventListener('click', (e) => {
        if (e.target.id === 'snap-overlay') closeSnapOverlay();
    });

    Object.assign(window, {
        backToSnapSelector,
        checkPaymentStatus,
        closeSnapOverlay,
        selectPaymentMethod,
        toggleOrderDetailsDrawer,
        toggleVaAccordion,
    });

    window.IkapiCheckoutPayment = {
        open: openSnap,
        close: closeSnapOverlay,
        selectMethod: selectPaymentMethod,
        setOrderContext: applyOrderContext,
        setPaymentContext: (payment) => { realPayment = payment || null; },
        resume: resumePayment,
        initiate: initiateRealPayment,
    };

    window.IkapiCheckoutOrder = null;

    const resumeId = new URLSearchParams(window.location.search).get('payment');
    if (resumeId) {
        void resumePayment(resumeId);
    }
});
