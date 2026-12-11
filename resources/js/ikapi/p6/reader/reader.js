// web_reader_desktop
// Ported verbatim from docs/design/prototype-copy/user/web_reader_desktop.html (inline <script>, 468 lines).
// Only this wrapper is new: the module runs once the DOM is ready and only on its own page.
import { onReady } from '../../shared.js';
import { requestJson } from '../../shared/http.js';

onReady(function () {
    if (!document.querySelector('#book-page')) return;

    // Non-authoritative preferences may stay in localStorage; the reading position may not.
        const SETTINGS_KEY = 'ikapi_reader_settings';

        const runtime = window.IKAPI_P6_DATA || {};
        const bookPagesData = runtime.bookPagesData || [];
        const progressEndpoints = runtime.endpoints || {};
        let totalBookPages = Math.max(1, Number(runtime.totalPages) || bookPagesData.length || 1);

        // State Variables
        let currentPageIndex = 0;
        let initialized = false;
        let saving = false;
        let pendingPosition = null;
        let autosaveTimer = null;
        let currentTheme = 'light';
        let currentFontFamily = 'serif';
        let currentFontSize = '18px';
        let currentLineHeight = '1.8';

        let bookmarksData = Array.isArray(runtime.bookmarksData) ? [...runtime.bookmarksData] : [];

        let toastTimer = null;
        function showToast(message, icon = 'info') {
          const toast = document.getElementById('reader-toast');
          const msg = document.getElementById('toast-message');
          const ic = document.getElementById('toast-icon');
          if (!toast || !msg) return;

          msg.textContent = message;
          if (ic) ic.textContent = icon;
          toast.classList.remove('-translate-y-6', 'opacity-0', 'pointer-events-none');
          toast.classList.add('translate-y-0', 'opacity-100');

          if (toastTimer) clearTimeout(toastTimer);
          toastTimer = setTimeout(() => {
            toast.classList.remove('translate-y-0', 'opacity-100');
            toast.classList.add('-translate-y-6', 'opacity-0', 'pointer-events-none');
          }, 2500);
        }

        // Render Current Reading Page
        function renderCurrentPage() {
          const data = bookPagesData[currentPageIndex];
          if (!data) return;

          const prose = document.getElementById('prose-content');
          if (prose) {
            prose.innerHTML = data.contentHtml;
            prose.style.fontSize = currentFontSize;
            prose.style.lineHeight = currentLineHeight;
          }

          // Update Running Chapter Label
          document.getElementById('running-chapter-label').textContent = data.chapter;
          document.getElementById('footer-chapter-name').textContent = `${data.chapter}: ${data.chapterTitle}`;
          document.getElementById('footer-page-number').textContent = `Hal ${data.pageNumber}`;

          // Progress comes from the backend-provided total pages, never a hardcoded count.
          const bookPercent = Math.min(100, Math.max(0, Math.round((data.pageNumber / totalBookPages) * 100)));
          const totalInChapter = bookPagesData.length;

          document.getElementById('page-indicator').textContent = `Halaman ${data.pageNumber} dari ${totalBookPages}`;
          document.getElementById('progress-percent').textContent = `(${bookPercent}% dari buku)`;

          document.getElementById('progress-bar-fill').style.width = `${bookPercent}%`;

          document.getElementById('progress-min-label').textContent = '1';
          document.getElementById('progress-max-label').textContent = String(totalBookPages);

          document.getElementById('bm-current-page').textContent = String(data.pageNumber);
          document.getElementById('bm-current-chapter').textContent = `${data.chapter}: ${data.chapterTitle}`;

          // Disabled button states
          document.getElementById('btn-prev-page').disabled = currentPageIndex === 0;
          document.getElementById('btn-next-page').disabled = currentPageIndex === totalInChapter - 1;

          if (initialized) scheduleAutosave();

          window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        /* ----------------------------------------------------------------- reading progress */
        function currentPosition() {
          const data = bookPagesData[currentPageIndex];

          return data ? Number(data.pageNumber) : 1;
        }

        function setSaveBusy(busy) {
          const button = document.getElementById('btn-save-progress');
          const label = document.getElementById('save-progress-label');
          const icon = document.getElementById('save-progress-icon');

          if (button) button.disabled = busy;
          if (label) label.textContent = busy ? 'Menyimpan...' : 'Simpan Progress';
          if (icon) icon.textContent = busy ? 'progress_activity' : 'save';
          if (icon) icon.classList.toggle('animate-spin', busy);
        }

        function applyProgressPayload(data) {
          if (!data) return;

          totalBookPages = Math.max(1, Number(data.total_pages) || totalBookPages);

          const percent = Math.min(100, Math.max(0, Number(data.progress_percent) || 0));
          const percentEl = document.getElementById('progress-percent');
          const fillEl = document.getElementById('progress-bar-fill');
          const maxEl = document.getElementById('progress-max-label');

          if (percentEl) percentEl.textContent = `(${percent}% dari buku)`;
          if (fillEl) fillEl.style.width = `${percent}%`;
          if (maxEl) maxEl.textContent = String(totalBookPages);
        }

        /**
         * Saves the latest position. Requests are serialized: while one is in flight, a newer
         * position is remembered and sent afterwards, so a stale response can never win.
         */
        async function persist(position) {
          if (!progressEndpoints.update) return null;

          if (saving) {
            pendingPosition = position;
            return null;
          }

          saving = true;

          try {
            return await requestJson(progressEndpoints.update, {
              method: 'PUT',
              body: { position: Number(position) },
            });
          } finally {
            saving = false;

            if (pendingPosition !== null) {
              const next = pendingPosition;
              pendingPosition = null;
              void persist(next);
            }
          }
        }

        function scheduleAutosave() {
          clearTimeout(autosaveTimer);
          autosaveTimer = setTimeout(() => {
            void persist(currentPosition()).catch(() => {});
          }, 1200);
        }

        /* Explicit save: flush pending position first, then confirm the latest page. */
        async function saveReadingProgress() {
          clearTimeout(autosaveTimer);
          setSaveBusy(true);

          try {
            const payload = await persist(currentPosition());
            const data = payload && payload.data;

            if (data) applyProgressPayload(data);
            showToast('Progress membaca berhasil disimpan.', 'check_circle');
          } catch (error) {
            showToast((error && error.message) || 'Progress belum dapat disimpan. Coba lagi.', 'error');
          } finally {
            setSaveBusy(false);
          }
        }

        function changePage(delta) {
          const nextIndex = currentPageIndex + delta;
          if (nextIndex >= 0 && nextIndex < bookPagesData.length) {
            currentPageIndex = nextIndex;
            renderCurrentPage();
          }
        }

        function goToPageNumber(pageNo) {
          const idx = bookPagesData.findIndex(p => p.pageNumber === pageNo);
          if (idx !== -1) {
            currentPageIndex = idx;
            renderCurrentPage();
            closeAllDrawers();
          }
        }

        function navigateToChapter(startPage) {
          goToPageNumber(startPage);
        }

        function handleScrub(e) {
          const rect = e.currentTarget.getBoundingClientRect();
          const clickX = e.clientX - rect.left;
          const ratio = Math.max(0, Math.min(1, clickX / rect.width));
          const targetIndex = Math.min(bookPagesData.length - 1, Math.floor(ratio * bookPagesData.length));
          currentPageIndex = targetIndex;
          renderCurrentPage();
        }

        // THEME HANDLING
        function setReaderTheme(theme) {
          currentTheme = theme;
          document.documentElement.setAttribute('data-reader-theme', theme);

          // Button states
          ['light', 'sepia', 'dark'].forEach(t => {
            const btn = document.getElementById('theme-btn-' + t);
            if (!btn) return;
            if (t === theme) {
              btn.classList.add('border-primary', 'shadow-xs');
              btn.classList.remove('border-transparent');
            } else {
              btn.classList.remove('border-primary', 'shadow-xs');
              btn.classList.add('border-transparent');
            }
          });
          saveSettings();
        }

        function setFontFamily(type) {
          currentFontFamily = type;
          const prose = document.getElementById('prose-content');
          const btnSerif = document.getElementById('font-family-serif');
          const btnSans = document.getElementById('font-family-sans');

          if (type === 'serif') {
            prose.classList.add('font-reading-serif');
            prose.classList.remove('font-reading-sans');
            btnSerif.className = "py-2.5 px-3 rounded-xl border border-primary bg-primary/10 text-primary font-bold text-[13px] font-reading-serif cursor-pointer";
            btnSans.className = "py-2.5 px-3 rounded-xl border theme-border text-ink-muted hover:theme-text font-semibold text-[13px] font-sans cursor-pointer";
          } else {
            prose.classList.remove('font-reading-serif');
            prose.classList.add('font-reading-sans');
            btnSans.className = "py-2.5 px-3 rounded-xl border border-primary bg-primary/10 text-primary font-bold text-[13px] font-sans cursor-pointer";
            btnSerif.className = "py-2.5 px-3 rounded-xl border theme-border text-ink-muted hover:theme-text font-semibold text-[13px] font-reading-serif cursor-pointer";
          }
          saveSettings();
        }

        function setTextSize(size) {
          currentFontSize = size;
          const prose = document.getElementById('prose-content');
          if (prose) prose.style.fontSize = size;

          ['btn-font-sm', 'btn-font-md', 'btn-font-lg'].forEach(id => {
            document.getElementById(id).className = "py-2 px-2.5 rounded-xl border theme-border text-[12px] font-medium theme-text hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer";
          });

          if (size === '16px') document.getElementById('btn-font-sm').className = "py-2 px-2.5 rounded-xl border border-primary bg-primary text-white text-[12px] font-bold shadow-xs cursor-pointer";
          if (size === '18px') document.getElementById('btn-font-md').className = "py-2 px-2.5 rounded-xl border border-primary bg-primary text-white text-[12px] font-bold shadow-xs cursor-pointer";
          if (size === '22px') document.getElementById('btn-font-lg').className = "py-2 px-2.5 rounded-xl border border-primary bg-primary text-white text-[12px] font-bold shadow-xs cursor-pointer";
          saveSettings();
        }

        function setLineHeight(val) {
          currentLineHeight = val;
          const prose = document.getElementById('prose-content');
          if (prose) prose.style.lineHeight = val;

          ['btn-line-normal', 'btn-line-relaxed', 'btn-line-loose'].forEach(id => {
            document.getElementById(id).className = "py-2 px-2 rounded-xl border theme-border text-[12px] font-medium theme-text hover:bg-black/5 dark:hover:bg-white/5 transition-colors cursor-pointer";
          });

          if (val === '1.6') document.getElementById('btn-line-normal').className = "py-2 px-2 rounded-xl border border-primary bg-primary text-white text-[12px] font-bold shadow-xs cursor-pointer";
          if (val === '1.8') document.getElementById('btn-line-relaxed').className = "py-2 px-2 rounded-xl border border-primary bg-primary text-white text-[12px] font-bold shadow-xs cursor-pointer";
          if (val === '2.0') document.getElementById('btn-line-loose').className = "py-2 px-2 rounded-xl border border-primary bg-primary text-white text-[12px] font-bold shadow-xs cursor-pointer";
          saveSettings();
        }

        function saveSettings() {
          try {
            localStorage.setItem(SETTINGS_KEY, JSON.stringify({
              theme: currentTheme,
              fontFamily: currentFontFamily,
              fontSize: currentFontSize,
              lineHeight: currentLineHeight
            }));
          } catch (e) {}
        }

        function loadSavedSettings() {
          try {
            const raw = localStorage.getItem(SETTINGS_KEY);
            if (raw) {
              const s = JSON.parse(raw);
              if (s.theme) setReaderTheme(s.theme);
              if (s.fontFamily) setFontFamily(s.fontFamily);
              if (s.fontSize) setTextSize(s.fontSize);
              if (s.lineHeight) setLineHeight(s.lineHeight);
            }
          } catch (e) {}
        }

        // BOOKMARKS ENGINE (server-backed: rows in `bookmarks`, readBook gate on every call)
        function escapeBookmarkText(value) {
          return String(value ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[ch]));
        }

        function renderBookmarksList() {
          const container = document.getElementById('bookmarks-list-container');
          const countHeader = document.getElementById('bm-count-heading');
          if (!container) return;

          countHeader.textContent = `${bookmarksData.length} penanda tersimpan`;

          if (bookmarksData.length === 0) {
            container.innerHTML = `
              <div class="py-8 text-center theme-muted text-[13px]">
                Belum ada penanda buku yang tersimpan.
              </div>
            `;
            return;
          }

          container.innerHTML = bookmarksData.map(bm => `
            <div class="p-3.5 rounded-2xl border theme-border hover:border-primary transition-all flex justify-between items-start gap-2 theme-paper">
              <button type="button" class="text-left flex-1 min-w-0 cursor-pointer" onclick="goToPageNumber(${bm.page})">
                <span class="text-[12px] font-bold text-primary block">Halaman ${bm.page}</span>
                <p class="text-[13px] font-bold theme-text truncate mt-0.5">${escapeBookmarkText(bm.chapter)}</p>
                <p class="text-[11px] theme-muted mt-1">${escapeBookmarkText(bm.time)}</p>
              </button>
              <button type="button" aria-label="Hapus Penanda" class="text-gray-400 hover:text-red-500 p-1 transition-colors cursor-pointer" onclick="removeBookmark(${bm.page})">
                <span class="material-symbols-outlined text-[18px]">delete</span>
              </button>
            </div>
          `).join('');
        }

        async function addCurrentBookmark() {
          const curPage = bookPagesData[currentPageIndex].pageNumber;
          const isExist = bookmarksData.some(b => b.page === curPage);

          if (isExist) {
            showToast('Halaman ini sudah ditandai.', 'info');
            return;
          }

          if (!progressEndpoints.bookmarks) {
            showToast('Penanda tidak tersedia.', 'info');
            return;
          }

          try {
            const response = await requestJson(progressEndpoints.bookmarks, {
              method: 'POST',
              body: { position: Number(curPage) },
            });

            if (Array.isArray(response?.data?.bookmarks)) {
              bookmarksData = response.data.bookmarks;
            }

            renderBookmarksList();
            showToast(`Halaman ${curPage} berhasil ditandai!`, 'bookmark_added');
          } catch (e) {
            showToast('Gagal menyimpan penanda. Coba lagi.', 'info');
          }
        }

        async function removeBookmark(pageNo) {
          if (!progressEndpoints.bookmarks) {
            showToast('Penanda tidak tersedia.', 'info');
            return;
          }

          try {
            const response = await requestJson(`${progressEndpoints.bookmarks}/${pageNo}`, {
              method: 'DELETE',
            });

            bookmarksData = Array.isArray(response?.data?.bookmarks)
              ? response.data.bookmarks
              : bookmarksData.filter(b => b.page !== pageNo);

            renderBookmarksList();
            showToast('Penanda buku dihapus.', 'delete');
          } catch (e) {
            showToast('Gagal menghapus penanda. Coba lagi.', 'info');
          }
        }

        // DRAWER & MODAL MANAGEMENT
        function openDrawer(drawerId) {
          closeAllDrawers();
          document.getElementById('drawer-backdrop')?.classList.remove('hidden');
          const drawer = document.getElementById(drawerId);
          if (drawer) {
            drawer.classList.remove('hidden', 'translate-x-full', '-translate-x-full');
          }
        }

        function closeAllDrawers() {
          document.getElementById('drawer-backdrop')?.classList.add('hidden');
          ['drawer-bookmarks', 'drawer-settings', 'drawer-toc'].forEach(id => {
            const el = document.getElementById(id);
            if (el) {
              el.classList.add('hidden');
              if (id === 'drawer-toc') el.classList.add('-translate-x-full');
              else el.classList.add('translate-x-full');
            }
          });
        }

        // FULLSCREEN HANDLER
        function toggleFullscreen() {
          const icon = document.getElementById('fullscreen-icon');
          if (!document.fullscreenElement) {
            document.documentElement.requestFullscreen().then(() => {
              if (icon) icon.textContent = 'fullscreen_exit';
            }).catch(() => {
              showToast('Mode layar penuh tidak didukung peramban ini.', 'info');
            });
          } else {
            document.exitFullscreen().then(() => {
              if (icon) icon.textContent = 'fullscreen';
            }).catch(() => {});
          }
        }

        document.addEventListener('fullscreenchange', () => {
          const icon = document.getElementById('fullscreen-icon');
          if (icon) {
            icon.textContent = document.fullscreenElement ? 'fullscreen_exit' : 'fullscreen';
          }
        });

        // Keyboard Navigation
        document.addEventListener('keydown', (e) => {
          if (['INPUT', 'TEXTAREA'].includes(document.activeElement?.tagName)) return;
          if (e.ctrlKey || e.altKey || e.metaKey) return;

          if (e.key === 'Escape') {
            closeAllDrawers();
          } else if (e.key === 'ArrowRight' || e.key === 'PageDown') {
            changePage(1);
          } else if (e.key === 'ArrowLeft' || e.key === 'PageUp') {
            changePage(-1);
          }
        });

        /* Start at the persisted position; the browser never decides it. */
        function applyInitialPosition() {
          const position = Math.max(1, Number(runtime.initialPosition) || 1);
          const idx = bookPagesData.findIndex(p => p.pageNumber >= position);

          currentPageIndex = idx === -1 ? Math.max(0, bookPagesData.length - 1) : idx;
        }

        // Initializer
        (() => {
          loadSavedSettings();
          applyInitialPosition();
          renderCurrentPage();
          renderBookmarksList();
          initialized = true;
        })();

        /* Flush the latest position before leaving the reader. */
        const backLink = document.querySelector('a[data-path="reader-library"]');
        if (backLink) {
          backLink.addEventListener('click', (event) => {
            event.preventDefault();
            const target = backLink.getAttribute('href') || progressEndpoints.library || '/akun/perpustakaan';
            clearTimeout(autosaveTimer);

            void persist(currentPosition())
              .catch(() => {})
              .finally(() => { window.location.href = target; });
          });
        }

        document.addEventListener('visibilitychange', () => {
          if (document.visibilityState === 'hidden' && initialized) {
            clearTimeout(autosaveTimer);
            void persist(currentPosition()).catch(() => {});
          }
        });

    // Prototype markup calls these from inline handlers; ES modules are scoped, so publish them.
    Object.assign(window, { addCurrentBookmark, changePage, closeAllDrawers, goToPageNumber, handleScrub, navigateToChapter, openDrawer, removeBookmark, saveReadingProgress, setFontFamily, setLineHeight, setReaderTheme, setTextSize, toggleFullscreen });
});
