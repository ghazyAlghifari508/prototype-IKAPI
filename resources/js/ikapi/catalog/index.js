/*
| Catalog listing pipeline over the rows Blade rendered.
|
| The payload (`#catalog-data`) is the same server result the initial DOM was built from, so search,
| category/publisher filters, the price range, sorting and paging are real interactions on real books -
| there is no local dataset and no simulated state. Cards are re-rendered from that payload so the grid
| and the list view stay one source of truth; the cart button posts to the canonical endpoint.
*/
import { onReady } from '../shared.js';
import { showToast, addToCart, setCartBadge } from '../buyer/shared.js';
import '../buyer/toast.js';

onReady(function () {
    var dataEl = document.getElementById('catalog-data');
    if (!dataEl) return;

    var data = JSON.parse(dataEl.textContent);
    var defaults = data.defaults;
    var books = (data.books || []).map(function (book) {
        return Object.assign({}, book, { coverUrl: '/assets/ikapi/' + book.cover });
    });

    var state = {
        searchQuery: '',
        selectedCategories: [],
        selectedPublishers: [],
        minPrice: defaults.minPrice,
        maxPrice: defaults.maxPrice,
        sortBy: defaults.sort,
        viewMode: defaults.viewMode,
        pageSize: defaults.pageSize,
        page: 1,
    };

    var container = document.getElementById('catalog-products-container');
    var emptyState = document.getElementById('catalog-empty-state');
    var paginationBar = document.getElementById('catalog-pagination-bar');
    var paginationControls = document.getElementById('pagination-controls');
    var summaryText = document.getElementById('pagination-summary-text');
    var btnPrev = document.getElementById('btn-page-prev');
    var btnNext = document.getElementById('btn-page-next');

    function escapeHtml(value) {
        return String(value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function formatRupiah(number) {
        return 'Rp ' + Number(number).toLocaleString('id-ID');
    }

    function detailUrl(book) {
        return '/buku/' + book.slug;
    }

    function gridCard(book) {
        return `
          <article class="group bg-white rounded-2xl p-4 border border-border-subtle shadow-xs hover:shadow-md hover:border-[#673de666] transition-all flex flex-col justify-between">
            <div>
              <a href="${detailUrl(book)}" data-path="detail-buku" class="block">
                <div class="relative w-full aspect-[2/3] rounded-xl overflow-hidden bg-surface-neutral mb-3 border border-border-subtle shadow-xs">
                  <img src="${escapeHtml(book.coverUrl)}" alt="Sampul ${escapeHtml(book.title)}" class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" loading="lazy">
                  <div class="absolute top-2.5 right-2.5 px-2 py-0.5 rounded-md bg-[#ffffffe6] backdrop-blur-xs text-ink-body text-[10px] font-bold tracking-wide uppercase shadow-xs">
                    E-Book
                  </div>
                </div>
              </a>
              <div class="flex items-center justify-between gap-2 mb-1.5">
                <span class="px-2 py-0.5 rounded-md bg-surface-soft text-primary font-bold text-[11px] truncate">
                  ${escapeHtml(book.category)}
                </span>
                <span class="text-[12px] text-ink-muted truncate font-medium">
                  ${escapeHtml(book.publisher)}
                </span>
              </div>
              <a href="${detailUrl(book)}" data-path="detail-buku" class="block">
                <h3 class="text-[15px] font-bold text-ink-body leading-snug line-clamp-2 min-h-[2.6em] group-hover:text-primary transition-colors">
                  ${escapeHtml(book.title)}
                </h3>
              </a>
              <p class="text-[13px] text-ink-muted line-clamp-1 mt-0.5">${escapeHtml(book.author)}</p>
            </div>
            <div class="mt-4 pt-2.5 border-t border-border-subtle flex items-center justify-between">
              <div>
                <span class="block text-[10px] text-ink-muted uppercase font-bold tracking-wider">Harga Lisensi</span>
                <span class="text-[17px] text-ink-body font-bold font-sans">${formatRupiah(book.price)}</span>
              </div>
              <div class="flex items-center gap-1.5">
                <button class="btn-add-to-cart w-9 h-9 rounded-xl bg-surface-neutral hover:bg-surface-soft text-ink-muted hover:text-primary flex items-center justify-center transition-colors border border-border-subtle cursor-pointer" title="Tambah ke Keranjang" type="button" data-book-id="${escapeHtml(book.id)}" data-book-title="${escapeHtml(book.title)}">
                  <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                </button>
                <a href="${detailUrl(book)}" data-path="detail-buku" class="h-9 px-3.5 rounded-xl bg-primary hover:bg-primary-hover text-white text-[13px] font-bold flex items-center transition-colors shadow-xs">
                  Detail
                </a>
              </div>
            </div>
          </article>`;
    }

    function listCard(book) {
        return `
          <article class="group bg-white rounded-2xl p-4 border border-border-subtle shadow-xs hover:shadow-md hover:border-[#673de666] transition-all flex flex-col sm:flex-row items-start sm:items-center justify-between gap-5">
            <div class="flex items-center gap-4 min-w-0 flex-1">
              <a href="${detailUrl(book)}" data-path="detail-buku" class="shrink-0">
                <div class="w-20 aspect-[2/3] rounded-xl overflow-hidden bg-surface-neutral border border-border-subtle shadow-xs">
                  <img src="${escapeHtml(book.coverUrl)}" alt="Sampul ${escapeHtml(book.title)}" class="w-full h-full object-cover" loading="lazy">
                </div>
              </a>
              <div class="flex flex-col min-w-0">
                <div class="flex items-center gap-2 mb-1">
                  <span class="px-2 py-0.5 rounded-md bg-surface-soft text-primary font-bold text-[11px]">
                    ${escapeHtml(book.category)}
                  </span>
                  <span class="text-[12px] text-ink-muted truncate">
                    ${escapeHtml(book.publisher)} &middot; Terbit ${escapeHtml(book.year)}
                  </span>
                </div>
                <a href="${detailUrl(book)}" data-path="detail-buku" class="block">
                  <h3 class="text-[16px] font-bold text-ink-body leading-snug group-hover:text-primary transition-colors truncate">
                    ${escapeHtml(book.title)}
                  </h3>
                </a>
                <p class="text-[13px] text-ink-muted mt-0.5">${escapeHtml(book.author)}</p>
              </div>
            </div>
            <div class="flex sm:flex-col items-center sm:items-end justify-between w-full sm:w-auto gap-2 pt-2 sm:pt-0 border-t sm:border-t-0 border-border-subtle shrink-0">
              <span class="text-[17px] text-ink-body font-bold font-sans">${formatRupiah(book.price)}</span>
              <div class="flex items-center gap-2 mt-1">
                <button class="btn-add-to-cart w-9 h-9 rounded-xl bg-surface-neutral hover:bg-surface-soft text-ink-muted hover:text-primary flex items-center justify-center transition-colors border border-border-subtle cursor-pointer" title="Tambah ke Keranjang" type="button" data-book-id="${escapeHtml(book.id)}" data-book-title="${escapeHtml(book.title)}">
                  <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
                </button>
                <a href="${detailUrl(book)}" data-path="detail-buku" class="h-9 px-4 rounded-xl bg-primary hover:bg-primary-hover text-white text-[13px] font-bold flex items-center transition-colors shadow-xs">
                  Detail
                </a>
              </div>
            </div>
          </article>`;
    }

    var menu = { grid: gridCard, list: listCard };

    function cardMarkup(book) {
        return (menu[state.viewMode] || gridCard)(book);
    }

    function renderPagination(total) {
        var pageCount = Math.max(1, Math.ceil(total / state.pageSize));
        state.page = Math.min(Math.max(1, state.page), pageCount);

        if (btnPrev) btnPrev.disabled = state.page <= 1;
        if (btnNext) btnNext.disabled = state.page >= pageCount;

        if (!paginationControls) return;

        paginationControls.querySelectorAll('[data-catalog-page-number]').forEach(function (button) {
            button.remove();
        });

        for (var page = 1; page <= pageCount; page++) {
            var button = document.createElement('button');
            button.type = 'button';
            button.setAttribute('data-catalog-page-number', String(page));
            button.textContent = String(page);
            button.className = page === state.page
                ? 'w-9 h-9 rounded-xl bg-primary text-white font-bold text-[13.5px] flex items-center justify-center shadow-xs cursor-pointer'
                : 'w-9 h-9 rounded-xl bg-white text-ink-muted hover:text-ink-body hover:bg-surface-soft font-semibold text-[13.5px] flex items-center justify-center border border-border-subtle transition-colors cursor-pointer';
            button.addEventListener('click', function () { changeCatalogPage(Number(this.getAttribute('data-catalog-page-number'))); });
            if (btnNext) paginationControls.insertBefore(button, btnNext);
            else paginationControls.appendChild(button);
        }
    }

    function changeCatalogPage(page) {
        state.page = page;
        pipeline();
    }

    function render(filteredBooks) {
        if (!container || !emptyState) return;

        var totalCount = filteredBooks.length;

        if (totalCount === 0) {
            container.classList.add('hidden');
            if (paginationBar) paginationBar.classList.add('hidden');
            emptyState.classList.remove('hidden');
            emptyState.classList.add('flex');
            return;
        }

        emptyState.classList.add('hidden');
        emptyState.classList.remove('flex');
        container.classList.remove('hidden');
        if (paginationBar) paginationBar.classList.remove('hidden');

        renderPagination(totalCount);

        var start = (state.page - 1) * state.pageSize;
        var pageBooks = filteredBooks.slice(start, start + state.pageSize);

        if (summaryText) {
            summaryText.innerHTML = 'Menampilkan <strong class="text-ink-body font-bold">' + (start + 1) + ' – '
                + (start + pageBooks.length) + '</strong> dari <strong class="text-ink-body font-bold">'
                + totalCount + '</strong> buku';
        }

        if (state.viewMode === 'grid') {
            container.className = 'grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-6';
        } else {
            container.className = 'flex flex-col gap-4';
        }

        container.innerHTML = pageBooks.map(cardMarkup).join('');
        wireCartButtons();
    }

    function pipeline() {
        var result = books.slice();

        if (state.searchQuery) {
            var query = state.searchQuery.toLowerCase();
            result = result.filter(function (book) {
                return book.title.toLowerCase().indexOf(query) !== -1
                    || book.author.toLowerCase().indexOf(query) !== -1;
            });
        }

        if (state.selectedCategories.length > 0) {
            result = result.filter(function (book) {
                return state.selectedCategories.indexOf(book.category) !== -1;
            });
        }

        if (state.selectedPublishers.length > 0) {
            result = result.filter(function (book) {
                return state.selectedPublishers.indexOf(book.publisher) !== -1;
            });
        }

        result = result.filter(function (book) {
            return book.price >= state.minPrice && book.price <= state.maxPrice;
        });

        result.sort(function (a, b) {
            if (state.sortBy === 'az') return a.title.localeCompare(b.title);
            if (state.sortBy === 'za') return b.title.localeCompare(a.title);
            if (state.sortBy === 'newest') return b.year - a.year;
            if (state.sortBy === 'price_low') return a.price - b.price;
            if (state.sortBy === 'price_high') return b.price - a.price;
            return 0;
        });

        render(result);
    }

    function wireCartButtons() {
        if (!container) return;

        container.querySelectorAll('.btn-add-to-cart').forEach(function (btn) {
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
    }

    /* ---------------- filters ---------------- */
    var allCb = document.getElementById('cat-all');
    var categoryCbs = Array.prototype.slice.call(document.querySelectorAll('.cat-filter-checkbox'));
    var publisherCbs = Array.prototype.slice.call(document.querySelectorAll('.pub-filter-checkbox'));

    function cellsToState(cbs, attribute) {
        return cbs.filter(function (cb) { return cb.checked; }).map(function (cb) { return cb.getAttribute(attribute); });
    }

    function handleCategoryCheckbox(type) {
        if (type === 'all') {
            if (allCb && allCb.checked) {
                categoryCbs.forEach(function (cb) { cb.checked = false; });
                state.selectedCategories = [];
            }
        } else {
            var checked = cellsToState(categoryCbs, 'data-category');
            state.selectedCategories = checked;
            if (allCb) allCb.checked = checked.length === 0;
        }

        state.page = 1;
        pipeline();
    }

    function handlePublisherCheckbox() {
        state.selectedPublishers = cellsToState(publisherCbs, 'data-publisher');
        state.page = 1;
        pipeline();
    }

    function applyPriceFilter() {
        var minInput = document.getElementById('price-min-input');
        var maxInput = document.getElementById('price-max-input');
        var minValue = parseInt(minInput ? minInput.value : '', 10);
        var maxValue = parseInt(maxInput ? maxInput.value : '', 10);

        if (!Number.isFinite(minValue)) minValue = defaults.minPrice;
        if (!Number.isFinite(maxValue)) maxValue = defaults.maxPrice;

        if (maxValue < minValue) {
            showToast('Rentang harga tidak valid. Periksa nilai minimum dan maksimum.');
            return;
        }

        state.minPrice = minValue;
        state.maxPrice = maxValue;
        state.page = 1;
        pipeline();
        showToast('Rentang harga ' + formatRupiah(minValue) + ' – ' + formatRupiah(maxValue) + ' diterapkan');
    }

    function setViewMode(mode) {
        state.viewMode = mode;
        var btnGrid = document.getElementById('btn-view-grid');
        var btnList = document.getElementById('btn-view-list');

        if (btnGrid) btnGrid.className = 'w-9 h-9 rounded-lg flex items-center justify-center transition-colors cursor-pointer ' + (mode === 'grid' ? 'bg-primary text-white shadow-xs' : 'text-ink-muted hover:text-ink-body hover:bg-white');
        if (btnList) btnList.className = 'w-9 h-9 rounded-lg flex items-center justify-center transition-colors cursor-pointer ' + (mode === 'list' ? 'bg-primary text-white shadow-xs' : 'text-ink-muted hover:text-ink-body hover:bg-white');

        pipeline();
    }

    function resetAllFilters() {
        state.searchQuery = '';
        state.selectedCategories = [];
        state.selectedPublishers = [];
        state.minPrice = defaults.minPrice;
        state.maxPrice = defaults.maxPrice;
        state.sortBy = defaults.sort;
        state.page = 1;

        var searchInput = document.getElementById('catalog-search-input');
        if (searchInput) searchInput.value = '';

        if (allCb) allCb.checked = true;
        categoryCbs.forEach(function (cb) { cb.checked = false; });
        publisherCbs.forEach(function (cb) { cb.checked = false; });

        var minInput = document.getElementById('price-min-input');
        var maxInput = document.getElementById('price-max-input');
        if (minInput) minInput.value = String(defaults.minPrice);
        if (maxInput) maxInput.value = String(defaults.maxPrice);

        var sortSelect = document.getElementById('catalog-sort-select');
        if (sortSelect) sortSelect.value = defaults.sort;

        setViewMode(defaults.viewMode);
        showToast('Seluruh filter katalog dikembalikan ke awal');
    }

    /* ---------------- wiring ---------------- */
    if (allCb) allCb.addEventListener('change', function () { handleCategoryCheckbox('all'); });
    categoryCbs.forEach(function (cb) { cb.addEventListener('change', function () { handleCategoryCheckbox('specific'); }); });
    publisherCbs.forEach(function (cb) { cb.addEventListener('change', handlePublisherCheckbox); });

    document.querySelectorAll('[data-catalog-apply-price]').forEach(function (btn) { btn.addEventListener('click', applyPriceFilter); });
    document.querySelectorAll('[data-catalog-reset]').forEach(function (btn) { btn.addEventListener('click', resetAllFilters); });

    var sortSelect = document.getElementById('catalog-sort-select');
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            state.sortBy = sortSelect.value;
            state.page = 1;
            pipeline();
        });
    }

    document.querySelectorAll('[data-catalog-view]').forEach(function (btn) {
        btn.addEventListener('click', function () { setViewMode(btn.getAttribute('data-catalog-view')); });
    });

    var searchInput = document.getElementById('catalog-search-input');
    if (searchInput) {
        searchInput.addEventListener('input', function (event) {
            state.searchQuery = event.target.value.trim();
            state.page = 1;
            pipeline();
        });
    }

    if (btnPrev) btnPrev.addEventListener('click', function () { changeCatalogPage(state.page - 1); });
    if (btnNext) btnNext.addEventListener('click', function () { changeCatalogPage(state.page + 1); });

    /* First paint is the A-Z sorted first page, matching the server payload default. */
    if (sortSelect) sortSelect.value = defaults.sort;
    setViewMode(defaults.viewMode);
});
