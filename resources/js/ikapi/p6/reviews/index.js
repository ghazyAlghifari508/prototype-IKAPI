// riwayat_ulasan_desktop
// Ported from docs/design/prototype-copy/user/riwayat_ulasan_desktop.html (inline <script>, 332 lines).
// The rows come from the server payload; this module only sorts and renders them.
import { onReady } from '../../shared.js';

onReady(function () {
    if (!document.querySelector('#review-total-count')) return;

    // The server rendered every row from MySQL; this copy is the only source for the list.
    let userReviews = (window.IKAPI_P6_DATA.reviews || []).slice();
    let toastTimer = null;

    function showToast(msg, icon = 'check_circle') {
          const toast = document.getElementById('toast');
          const toastMsg = document.getElementById('toast-message');
          const toastIcon = document.getElementById('toast-icon');
          if (!toast || !toastMsg) return;

          toastMsg.textContent = msg;
          if (toastIcon) toastIcon.textContent = icon;
          toast.classList.remove('translate-y-20', 'opacity-0', 'pointer-events-none');
          toast.classList.add('translate-y-0', 'opacity-100');
          clearTimeout(toastTimer);
          toastTimer = setTimeout(() => {
            toast.classList.remove('translate-y-0', 'opacity-100');
            toast.classList.add('translate-y-20', 'opacity-0', 'pointer-events-none');
          }, 2500);
        }

        function renderReviewList() {
          const container = document.getElementById('reviews-list-container');
          const emptyState = document.getElementById('reviews-empty-state');
          const totalCount = document.getElementById('review-total-count');

          if (!container || !emptyState) return;

          if (totalCount) {
            totalCount.textContent = `${userReviews.length} Ulasan Ditulis`;
          }

          if (userReviews.length === 0) {
            container.classList.add('hidden');
            emptyState.classList.remove('hidden');
            emptyState.classList.add('flex');
            return;
          }

          emptyState.classList.add('hidden');
          emptyState.classList.remove('flex');
          container.classList.remove('hidden');

          container.innerHTML = userReviews.map(r => {
            let starsHtml = '';
            for (let i = 1; i <= 5; i++) {
              starsHtml += `<span class="material-symbols-outlined text-[18px] ${i <= r.rating ? 'text-amber-400' : 'text-gray-300'}">star</span>`;
            }

            return `
              <article class="bg-white rounded-3xl p-5 sm:p-6 border border-border-subtle shadow-xs hover:border-primary/40 transition-all flex flex-col gap-4">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                  <!-- Book Info Row -->
                  <div class="flex items-center gap-4 min-w-0">
                    <div class="w-16 sm:w-20 aspect-[2/3] rounded-2xl overflow-hidden bg-surface-neutral border border-border-subtle shrink-0 shadow-xs">
                      <img src="${r.cover}" alt="${r.title}" class="w-full h-full object-cover">
                    </div>
                    <div class="min-w-0">
                      <div class="flex items-center gap-1 mb-1">
                        ${starsHtml}
                        <span class="text-[12.5px] font-bold text-ink-body ml-1">${r.rating}.0 / 5.0</span>
                      </div>
                      <h3 class="text-[16px] font-bold text-ink-body leading-snug truncate">${r.title}</h3>
                      <p class="text-[13px] text-ink-muted mt-0.5">Penulis: ${r.author} • Diulas pada ${r.date}</p>
                    </div>
                  </div>

                  <!-- Actions on top right for desktop -->
                  <div class="flex items-center gap-2 self-end sm:self-auto shrink-0">
                    <a href="${r.url || '#'}" class="h-9 px-3.5 rounded-xl border border-border-subtle bg-white hover:bg-surface-neutral text-ink-body text-[13px] font-semibold flex items-center gap-1 transition-colors">
                      <span>Lihat Buku</span>
                      <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
                    </a>
                  </div>
                </div>

                <!-- Review Comment Body -->
                <div class="pt-3 border-t border-border-subtle bg-surface-neutral/60 p-4 rounded-2xl text-[14px] text-ink-body leading-relaxed">
                  <p>${r.comment || '<span class="text-ink-muted italic">Memberikan penilaian tanpa ulasan teks.</span>'}</p>
                </div>
              </article>
            `;
          }).join('');
        }

        function handleSortReviews() {
          const sortVal = document.getElementById('review-sort-select')?.value;
          if (sortVal === 'newest') {
            userReviews.sort((a, b) => b.timestamp - a.timestamp);
          } else if (sortVal === 'oldest') {
            userReviews.sort((a, b) => a.timestamp - b.timestamp);
          } else if (sortVal === 'rating_high') {
            userReviews.sort((a, b) => b.rating - a.rating);
          } else if (sortVal === 'rating_low') {
            userReviews.sort((a, b) => a.rating - b.rating);
          }
          renderReviewList();
        }

        // Account Dropdown & Identity
        (() => {
          renderReviewList();

          const toggleBtn = document.getElementById('toggle-dropdown-btn');
          const dropdownMenu = document.getElementById('header-user-dropdown');

          if (toggleBtn && dropdownMenu) {
            toggleBtn.addEventListener('click', (e) => {
              e.stopPropagation();
              const isHidden = dropdownMenu.classList.contains('hidden');
              if (isHidden) {
                dropdownMenu.classList.remove('hidden');
                toggleBtn.setAttribute('aria-expanded', 'true');
              } else {
                dropdownMenu.classList.add('hidden');
                toggleBtn.setAttribute('aria-expanded', 'false');
              }
            });

            document.addEventListener('click', (e) => {
              if (!dropdownMenu.contains(e.target) && !toggleBtn.contains(e.target)) {
                dropdownMenu.classList.add('hidden');
                toggleBtn?.setAttribute('aria-expanded', 'false');
              }
            });

            document.addEventListener('keydown', (e) => {
              if (e.key === 'Escape') {
                dropdownMenu.classList.add('hidden');
                toggleBtn?.setAttribute('aria-expanded', 'false');
              }
            });
          }
        })();

    // Prototype markup calls these from inline handlers; ES modules are scoped, so publish them.
    Object.assign(window, { handleSortReviews });
});