/*
| Beranda interactions - real page behaviour only.
|
|   - hero carousel: 3 slides, 6s autoplay, prev/next/dots, pauses on hover/focus, honours reduced motion
|   - add to cart on the shelf cards: the canonical endpoint, then repaint the header badge from the
|     server summary and confirm with the page toast
|
| The slides come from the server payload Blade rendered; nothing is stored on the client.
*/
import { onReady } from '../shared.js';
import { showToast, addToCart, setCartBadge } from '../buyer/shared.js';
import '../buyer/toast.js';

onReady(function () {
    /* ---------------- Hero carousel ---------------- */
    var carousel = document.getElementById('hero-carousel');
    var slides = Array.prototype.slice.call(document.querySelectorAll('.carousel-slide'));
    var dots = Array.prototype.slice.call(document.querySelectorAll('.carousel-dot'));
    var prev = document.getElementById('carousel-prev');
    var next = document.getElementById('carousel-next');
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var current = 0;
    var autoplay = null;

    function updateSlide(index) {
        if (!slides.length) return;
        current = (index + slides.length) % slides.length;

        slides.forEach(function (slide, i) {
            var active = i === current;
            slide.classList.toggle('opacity-100', active);
            slide.classList.toggle('z-10', active);
            slide.classList.toggle('opacity-0', !active);
            slide.classList.toggle('z-0', !active);
            slide.classList.toggle('pointer-events-none', !active);
            slide.setAttribute('aria-hidden', active ? 'false' : 'true');
        });

        dots.forEach(function (dot, i) {
            var active = i === current;
            dot.classList.toggle('w-7', active);
            dot.classList.toggle('bg-primary', active);
            dot.classList.toggle('w-2', !active);
            dot.classList.toggle('bg-[#ffffffb3]', !active);
            dot.classList.toggle('hover:bg-white', !active);
            dot.setAttribute('aria-selected', active ? 'true' : 'false');
        });
    }

    function startAutoplay() {
        if (reduced || !slides.length) return;
        stopAutoplay();
        autoplay = window.setInterval(function () { updateSlide(current + 1); }, 6000);
    }

    function stopAutoplay() {
        if (autoplay) {
            window.clearInterval(autoplay);
            autoplay = null;
        }
    }

    if (carousel && slides.length) {
        if (next) next.addEventListener('click', function () { updateSlide(current + 1); });
        if (prev) prev.addEventListener('click', function () { updateSlide(current - 1); });
        dots.forEach(function (dot) {
            dot.addEventListener('click', function () { updateSlide(Number(dot.getAttribute('data-dot')) || 0); });
        });
        carousel.addEventListener('mouseenter', stopAutoplay);
        carousel.addEventListener('mouseleave', startAutoplay);
        carousel.addEventListener('focusin', stopAutoplay);
        carousel.addEventListener('focusout', startAutoplay);
        document.addEventListener('keydown', function (event) {
            if (!document.activeElement || !carousel.contains(document.activeElement)) return;
            if (event.key === 'ArrowLeft') updateSlide(current - 1);
            if (event.key === 'ArrowRight') updateSlide(current + 1);
        });
        startAutoplay();
    }

    /* ---------------- Add to cart (shelf cards) ---------------- */
    document.querySelectorAll('.btn-add-to-cart[data-book-id]').forEach(function (btn) {
        btn.addEventListener('click', async function (event) {
            event.preventDefault();

            var bookId = btn.getAttribute('data-book-id');
            var title = btn.getAttribute('data-book-title') || 'Buku';
            if (!bookId) return;

            btn.disabled = true;
            btn.classList.add('opacity-60', 'cursor-not-allowed');

            try {
                var payload = await addToCart(bookId);
                if (!payload) return;

                setCartBadge(payload.data.count);
                showToast(payload.created
                    ? '"' + title + '" berhasil ditambahkan ke keranjang'
                    : '"' + title + '" sudah ada di keranjang');
            } catch (error) {
                showToast((error && error.message) || 'Buku belum dapat ditambahkan ke keranjang');
            } finally {
                btn.disabled = false;
                btn.classList.remove('opacity-60', 'cursor-not-allowed');
            }
        });
    });
});