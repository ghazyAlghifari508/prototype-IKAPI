/*
| Cart page interactions - owner: Falih (UC-07/09/10, contract C-07/C-08).
|
| The cart itself lives in MySQL. This module only:
|   - hands the selected book ids to the checkout layer;
|   - calls the canonical add/remove endpoints;
|   - repaints count/subtotal/total from the summary the server returns.
|
| No price or count is computed from DOM attributes.
|
| Handoff: document event `ikapi:cart:checkout-requested`
|   detail: { items: [{ id, title }] }   (book ids only; the server recomputes amounts)
*/
import { onReady } from '../shared.js';
import { removeFromCart, setCartBadge } from '../buyer/shared.js';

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

        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
            toast.classList.remove('translate-y-0', 'opacity-100');
        }, 2500);
    }

    function formatRupiah(number) {
        return 'Rp ' + Number(number || 0).toLocaleString('id-ID');
    }

    function items() {
        return Array.from(document.querySelectorAll(ITEM_SELECTOR)).map((item) => ({
            id: parseInt(item.getAttribute('data-book-id') || '0', 10),
            title: item.getAttribute('data-title') || (item.querySelector('h3') || {}).textContent || '',
        })).filter((item) => Number.isInteger(item.id) && item.id > 0);
    }

    function showEmptyState() {
        document.getElementById('cart-filled-view')?.classList.add('hidden');
        document.getElementById('cart-empty-view')?.classList.remove('hidden');
    }

    /* Single place that translates a server summary into the page. */
    function applySummary(summary) {
        if (!summary) return;

        const count = Number(summary.count || 0);

        const countDisplay = document.getElementById('cart-item-count');
        const subtotalDisplay = document.getElementById('summary-subtotal');
        const totalDisplay = document.getElementById('summary-total');

        if (countDisplay) countDisplay.textContent = count + ' buku';
        if (subtotalDisplay) subtotalDisplay.textContent = formatRupiah(summary.subtotal);
        if (totalDisplay) totalDisplay.textContent = formatRupiah(summary.total);

        setCartBadge(count);

        if (count === 0) showEmptyState();
    }

    async function removeCartItem(bookId) {
        const target = document.querySelector(ITEM_SELECTOR + '[data-book-id="' + bookId + '"]');

        if (target) {
            target.style.transition = 'all 0.25s ease';
            target.style.opacity = '0';
            target.style.transform = 'translateX(-20px)';
        }

        try {
            const payload = await removeFromCart(bookId);
            if (!payload) return;

            if (target) target.remove();
            applySummary(payload.data);
            showToast(payload.message || 'Buku dihapus dari keranjang belanja', 'delete');
        } catch (error) {
            if (target) {
                target.style.opacity = '1';
                target.style.transform = '';
            }
            showToast((error && error.message) || 'Buku belum dapat dihapus', 'error');
        }
    }

    /* Publish the selected book ids. Never a purchase amount: checkout re-reads prices server-side. */
    function requestCheckout() {
        const selected = items();

        if (selected.length === 0) {
            showToast('Keranjang Anda masih kosong', 'info');
            return selected;
        }

        document.dispatchEvent(new CustomEvent('ikapi:cart:checkout-requested', {
            detail: { items: selected },
        }));

        return selected;
    }

    Object.assign(window, {
        removeCartItem,
        toggleFavorite: function (id, btn) {
            const icon = btn.querySelector('.material-symbols-outlined');
            const card = btn.closest('article');
            const title = card?.querySelector('h3')?.textContent?.trim() || 'Buku';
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
        },
    });

    window.IkapiCart = {
        items,
        requestCheckout,
        removeItem: removeCartItem,
        applySummary,
        showToast,
        formatRupiah,
    };
});
