/*
| Cart page interactions - owner: Falih (UC-07/09/10, contract C-07/C-08).
|
| Split out of the former p6/checkout/cart.js (B9 Task H) so the cart and the checkout/payment
| simulation are not one shared module. Every function below is the prototype behavior moved, not
| rewritten: selectors, ids, classes, timing and toast copy are unchanged.
|
| This module owns ONLY presentation/interaction state:
|   - the cart line list, remove and favorite interactions;
|   - subtotal/total/count presentation recalculated from data-price attributes;
|   - the checkout handoff (selected item identifiers + presentation titles/prices).
|
| It is NOT authoritative. Server-side cart persistence (C-07/C-08) is Falih's implementation; a
| browser price is display only until the server recomputes it during checkout (C-09).
|
| Handoff: document event `ikapi:cart:checkout-requested`
|   detail: { items: [{ id, title, price }], selected_book_ids: [id, ...] }
|           (presentation values, never a purchase amount; ids are what the server acts on)
|   publisher: this module.  consumer: resources/js/ikapi/checkout/checkout.js
*/
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#cart-filled-view')) return;

    const ITEM_SELECTOR = '#cart-filled-view article.cart-item';
    let toastTimer = null;

    function showToast(message, icon = 'check_circle') {
        const toast = document.getElementById('cart-toast');
        const toastMsg = document.getElementById('toast-msg');
        const toastIcon = document.getElementById('toast-icon');
        if (!toast || !toastMsg) return;

        toastMsg.textContent = message;
        if (toastIcon) toastIcon.textContent = icon;
        toast.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
        toast.classList.add('translate-y-0', 'opacity-100');

        if (toastTimer) clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
            toast.classList.remove('translate-y-0', 'opacity-100');
        }, 2500);
    }

    function formatRupiah(number) {
        return 'Rp ' + number.toLocaleString('id-ID');
    }

    function items() {
        // Lines flagged unavailable by the server stay visible but are never handed to checkout.
        return Array.from(document.querySelectorAll(ITEM_SELECTOR))
            .filter((item) => item.getAttribute('data-unavailable') !== 'true')
            .map((item) => ({
            id: item.getAttribute('data-id') || item.id,
            title: item.getAttribute('data-title') || '',
            price: parseInt(item.getAttribute('data-price') || '0', 10),
        }));
    }

    function recalculateCart() {
        const lines = document.querySelectorAll(ITEM_SELECTOR);
        let total = 0;
        lines.forEach((item) => {
            total += parseInt(item.getAttribute('data-price') || '0', 10);
        });

        const count = lines.length;
        const countDisplay = document.getElementById('cart-item-count');
        const badgeDisplay = document.getElementById('header-cart-badge');
        const subtotalDisplay = document.getElementById('summary-subtotal');
        const totalDisplay = document.getElementById('summary-total');
        const snapTotal = document.getElementById('snap-total-display');
        const orderDetailsTotal = document.getElementById('order-details-total');
        const statusBerhasilTotal = document.getElementById('status-berhasil-total');
        const statusMenungguTotal = document.getElementById('status-menunggu-total');

        if (countDisplay) countDisplay.textContent = `${count} buku`;
        if (badgeDisplay) badgeDisplay.textContent = count;
        if (subtotalDisplay) subtotalDisplay.textContent = formatRupiah(total);
        if (totalDisplay) totalDisplay.textContent = formatRupiah(total);
        if (snapTotal) snapTotal.textContent = formatRupiah(total);
        if (orderDetailsTotal) orderDetailsTotal.textContent = formatRupiah(total);
        if (statusBerhasilTotal) statusBerhasilTotal.textContent = formatRupiah(total);
        if (statusMenungguTotal) statusMenungguTotal.textContent = formatRupiah(total);

        if (count === 0) {
            document.getElementById('cart-filled-view')?.classList.add('hidden');
            document.getElementById('cart-empty-view')?.classList.remove('hidden');
        }
    }

    /* The server cart (C-07) is authoritative: the line leaves the DOM only after the server confirms
       the removal. Removal is idempotent server-side, so a retry by the user is safe. */
    async function removeCartItem(id) {
        const itemEl = document.getElementById('cart-item-' + id);
        if (!itemEl || itemEl.dataset.removing === 'true') return;

        itemEl.dataset.removing = 'true';
        try {
            await requestJson('/keranjang/item/' + encodeURIComponent(id), { method: 'DELETE' });
        } catch (error) {
            delete itemEl.dataset.removing;
            showToast(error?.message || 'Gagal menghapus buku dari keranjang', 'error');
            return;
        }

        itemEl.style.transition = 'all 0.25s ease';
        itemEl.style.opacity = '0';
        itemEl.style.transform = 'translateX(-20px)';
        setTimeout(() => {
            itemEl.remove();
            recalculateCart();
            showToast('Buku dihapus dari keranjang belanja', 'delete');
        }, 250);
    }

    function toggleFavorite(id, btn) {
        const icon = btn.querySelector('.material-symbols-outlined');
        const itemEl = document.getElementById('cart-item-' + id);
        const title = itemEl?.getAttribute('data-title') || 'Buku';

        const isFav = btn.getAttribute('data-fav') === 'true';
        if (!isFav) {
            btn.setAttribute('data-fav', 'true');
            btn.classList.remove('text-ink-muted');
            btn.classList.add('text-red-600', 'bg-red-50');
            if (icon) icon.textContent = 'favorite';
            showToast(`"${title}" ditambahkan ke favorit`, 'favorite');
        } else {
            btn.setAttribute('data-fav', 'false');
            btn.classList.remove('text-red-600', 'bg-red-50');
            btn.classList.add('text-ink-muted');
            if (icon) icon.textContent = 'favorite_border';
            showToast(`"${title}" dihapus dari favorit`, 'favorite_border');
        }
    }

    /* Publish the selected line identifiers. Never a purchase amount: checkout must re-read prices
       from the server (C-08/C-09). */
    function requestCheckout() {
        const selected = items();

        if (selected.length === 0) {
            showToast('Keranjang Anda masih kosong', 'info');
            return selected;
        }

        // `items` keeps the original handoff shape for existing consumers. `selected_book_ids` is the
        // authoritative selection: the consumer sends only these ids to the server, which re-reads
        // prices and availability itself (C-08/C-09). Titles/prices here are presentation only.
        document.dispatchEvent(new CustomEvent('ikapi:cart:checkout-requested', {
            detail: {
                items: selected,
                selected_book_ids: selected.map((item) => parseInt(item.id, 10)).filter(Number.isInteger),
            },
        }));

        return selected;
    }

    document.addEventListener('ikapi:checkout:closed', recalculateCart);

    // Prototype markup calls these from inline handlers; ES modules are scoped, so publish them.
    Object.assign(window, { removeCartItem, toggleFavorite });

    window.IkapiCart = {
        items,
        recalculate: recalculateCart,
        removeItem: removeCartItem,
        toggleFavorite,
        requestCheckout,
        formatRupiah,
        showToast,
    };

    recalculateCart();
});
