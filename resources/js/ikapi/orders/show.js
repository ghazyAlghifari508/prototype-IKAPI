/*
| Rincian Pesanan interactions: accessible star state, multi-book inline forms,
| and verified review submission. Real routes and CSRF; no demo/localStorage state.
*/
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';
import { notify } from '../shared/notifications.js';

onReady(function () {
    if (!document.querySelector('[data-review-form]')) return;

    function paint(group) {
        var inputs = group.querySelectorAll('.review-rating-input');
        var upTo = 0;

        inputs.forEach(function (input) {
            if (input.checked) upTo = parseInt(input.value, 10);
        });

        inputs.forEach(function (input) {
            var star = input.parentElement.querySelector('.star-icon');
            if (!star) return;
            star.classList.toggle('text-amber-400', parseInt(input.value, 10) <= upTo);
            star.classList.toggle('text-[#d1d5db]', parseInt(input.value, 10) > upTo);
        });
    }

    document.querySelectorAll('[data-star-group]').forEach(function (group) {
        var inputs = group.querySelectorAll('.review-rating-input');

        inputs.forEach(function (input) {
            input.addEventListener('change', function () {
                paint(group);
                var form = group.closest('[data-review-form]');
                var submit = form ? form.querySelector('[data-review-submit]') : null;
                if (submit) submit.disabled = false;
            });

            input.parentElement.addEventListener('mouseenter', function () {
                var hoverValue = parseInt(input.value, 10);
                inputs.forEach(function (candidate) {
                    var star = candidate.parentElement.querySelector('.star-icon');
                    if (!star) return;
                    star.classList.toggle('text-amber-400', parseInt(candidate.value, 10) <= hoverValue);
                    star.classList.toggle('text-[#d1d5db]', parseInt(candidate.value, 10) > hoverValue);
                });
            });

            input.parentElement.addEventListener('mouseleave', function () {
                paint(group);
            });
        });

        paint(group);
    });

    document.querySelectorAll('[data-review-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            var item = button.closest('[data-review-item]');
            var panel = item ? item.querySelector('[data-review-panel]') : null;
            if (!panel) return;
            panel.classList.toggle('hidden');
            button.textContent = panel.classList.contains('hidden') ? 'Beri Ulasan' : 'Tutup Form';
        });
    });

    document.querySelectorAll('[data-review-form]').forEach(function (form) {
        form.addEventListener('submit', async function (event) {
            event.preventDefault();

            var submit = form.querySelector('[data-review-submit]');
            var errorBox = form.querySelector('[data-review-error]');
            var successBox = form.querySelector('[data-review-success]');
            var rating = form.querySelector('.review-rating-input:checked');

            if (errorBox) {
                errorBox.classList.add('hidden');
                errorBox.textContent = '';
            }

            if (!rating) {
                if (errorBox) {
                    errorBox.textContent = 'Pilih penilaian bintang terlebih dahulu.';
                    errorBox.classList.remove('hidden');
                }
                return;
            }

            if (submit) {
                submit.disabled = true;
                submit.dataset.label = submit.textContent;
                submit.textContent = 'Mengirim...';
            }

            try {
                await requestJson(form.action, {
                    method: 'POST',
                    body: new FormData(form),
                });

                if (successBox) successBox.classList.remove('hidden');
                notify('Ulasan berhasil dikirim.');

                var target = window.location.href.split('#')[0] + '#ulasan-pembelian';
                window.setTimeout(function () { window.location.href = target; }, 400);
            } catch (error) {
                var message = (error && error.message) || 'Ulasan belum dapat dikirim. Silakan coba lagi.';
                var errors = error && error.errors;

                if (errors) {
                    var first = Object.keys(errors)[0];
                    if (first && Array.isArray(errors[first]) && errors[first].length > 0) {
                        message = errors[first][0];
                    }
                }

                if (errorBox) {
                    errorBox.textContent = message;
                    errorBox.classList.remove('hidden');
                }
                notify(message, 'error');
            } finally {
                if (submit) {
                    submit.textContent = submit.dataset.label || 'Kirim Ulasan';
                    submit.disabled = form.querySelector('.review-rating-input:checked') === null;
                }
            }
        });
    });
});
