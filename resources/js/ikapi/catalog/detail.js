/*
| Detail Buku (book detail page) - real add-to-cart only.
|
| Every button carrying `data-book-id` posts to the canonical cart endpoint through the shared helper,
| then repaints the header badge from the server summary and confirms with this page's toast. The server
| owns the cart: nothing is kept on the client and no state is simulated.
*/
import { onReady } from '../shared.js';
import { showToast, addToCart, setCartBadge } from '../buyer/shared.js';
import '../buyer/toast.js';

onReady(function () {
    if (!document.getElementById('book-detail')) return;

    function titleOf(btn) {
        var card = btn.closest('article');
        var heading = card ? card.querySelector('h3') : null;
        var pageTitle = document.querySelector('#book-detail h1');
        var label = btn.getAttribute('data-book-title')
            || (heading && heading.textContent)
            || (pageTitle && pageTitle.textContent)
            || '';

        return label.replace(/\s+/g, ' ').trim() || 'Buku';
    }

    async function submit(btn) {
        var bookId = btn.getAttribute('data-book-id');
        if (!bookId) return;

        var title = titleOf(btn);
        var label = btn.id === 'btnAddToCart' ? document.getElementById('btnAddToCartText') : null;
        var originalLabel = label ? label.textContent : '';

        btn.disabled = true;
        btn.classList.add('opacity-60', 'cursor-not-allowed');

        try {
            var payload = await addToCart(bookId);
            if (!payload) return; // not signed in: the browser is already navigating to the login page

            setCartBadge(payload.data.count);

            if (label) {
                label.textContent = payload.created ? 'Ditambahkan' : 'Sudah di Keranjang';
                window.setTimeout(function () { label.textContent = originalLabel; }, 1500);
            }

            showToast(payload.created
                ? '"' + title + '" berhasil ditambahkan ke keranjang'
                : '"' + title + '" sudah ada di keranjang');
        } catch (error) {
            showToast((error && error.message) || 'Buku belum dapat ditambahkan ke keranjang');
        } finally {
            btn.disabled = false;
            btn.classList.remove('opacity-60', 'cursor-not-allowed');
        }
    }

    document.querySelectorAll('.btn-add-to-cart[data-book-id], #btnAddToCart[data-book-id]').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.preventDefault();
            void submit(btn);
        });
    });
});
