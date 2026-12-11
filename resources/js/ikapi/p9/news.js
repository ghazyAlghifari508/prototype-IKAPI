// news - Portal Administrator
// Server-backed: rows, counts and mutations come from window.IKAPI_P9_DATA (admin/news.blade.php,
// /admin/berita). There is no demo/localStorage dataset: without the payload the module renders its own
// empty state instead of fake rows.
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#news-rows')) return;

    (function () {
      'use strict';

      var $ = function (id) { return document.getElementById(id); };

      var SERVER = window.IKAPI_P9_DATA || null;
      var endpoints = (SERVER && SERVER.endpoints) || {};

      /* Local working copy of the server rows; every mutation is applied from the server response. */
      var articles = ((SERVER && SERVER.articles) || []).map(function (a) { return Object.assign({}, a); });
      var ui = { tab: 'all', query: '', sort: 'newest', page: 1, pageSize: 10 };
      var selectedId = null;
      var editingId = null;
      var lastTrigger = null;

      var CHIP = {
        published: 'text-[12px] font-semibold text-[#0F7B4F]',
        draft: 'text-[12px] font-semibold text-muted',
        archived: 'text-[12px] font-semibold text-primary'
      };

      /* ---------- helpers ---------- */
      function toast(message) {
        $('toast-text').textContent = message;
        $('toast').classList.remove('hidden');
        window.clearTimeout(toast.t);
        toast.t = window.setTimeout(function () { $('toast').classList.add('hidden'); }, 3000);
      }

      function errorMessage(error) {
        var message = (error && error.message) || 'Permintaan tidak dapat diproses.';
        var errors = error && error.errors;
        if (errors) {
          var parts = [];
          Object.keys(errors).forEach(function (key) {
            (errors[key] || []).forEach(function (text) { parts.push(text); });
          });
          if (parts.length) message = parts.join(' ');
        }
        return message;
      }

      function showError(id, error) {
        var el = $(id);
        el.textContent = errorMessage(error);
        el.classList.remove('hidden');
      }

      function hideError(id) {
        var el = $(id);
        el.textContent = '';
        el.classList.add('hidden');
      }

      function showFieldErrors(error) {
        var errors = (error && error.errors) || null;
        if (!errors) return;
        Object.keys(errors).forEach(function (key) {
          var p = document.querySelector('#news-form [data-error="' + key + '"]');
          if (!p) return;
          var texts = errors[key] || [];
          if (texts.length) p.textContent = texts[0];
          p.classList.remove('hidden');
        });
      }

      function clearFieldErrors() {
        document.querySelectorAll('#news-form [data-error]').forEach(function (p) { p.classList.add('hidden'); });
      }

      function byId(id) {
        return articles.filter(function (a) { return String(a.id) === String(id); })[0];
      }

      function isPublished(a) { return a.status === 'published'; }

      function openModal(id) { $(id).classList.remove('hidden'); }
      function closeModal(id) { $(id).classList.add('hidden'); }

      /* ---------- filtering / sorting ---------- */
      function inTab(a) {
        if (ui.tab === 'published') return isPublished(a);
        if (ui.tab === 'draft') return a.status === 'draft';
        return true;
      }

      function filtered() {
        var q = ui.query.trim().toLowerCase();
        var list = articles.filter(function (a) {
          if (!inTab(a)) return false;
          if (!q) return true;
          return (a.title + ' ' + a.excerpt + ' ' + a.author + ' ' + a.slug).toLowerCase().indexOf(q) !== -1;
        });

        /* 'newest' keeps the server order (created_at desc); a new article is unshifted on top. */
        if (ui.sort === 'oldest') list = list.slice().reverse();
        else if (ui.sort === 'title') list = list.slice().sort(function (a, b) { return a.title.localeCompare(b.title, 'id'); });

        return list;
      }

      function tabCounts() {
        var published = articles.filter(isPublished).length;
        var draft = articles.filter(function (a) { return a.status === 'draft'; }).length;
        return { all: articles.length, published: published, draft: draft };
      }

      function paintTabs() {
        var n = tabCounts();
        document.querySelectorAll('.tab-btn').forEach(function (btn) {
          var t = btn.getAttribute('data-tab');
          btn.querySelector('.tab-count').textContent = '(' + (n[t] || 0) + ')';
          var on = t === ui.tab;
          btn.setAttribute('aria-selected', on ? 'true' : 'false');
          btn.className = 'tab-btn focus-ring rounded-lg px-3 py-1.5 text-[12.5px] ' +
            (on ? 'bg-white font-bold text-primary shadow-sm' : 'font-semibold text-muted hover:text-ink');
        });
      }

      /* ---------- table ---------- */
      function actionButton(label, attribute, id, primary) {
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'focus-ring rounded-lg px-2.5 py-1.5 text-[12.5px] font-semibold ' +
          (primary ? 'text-primary hover:bg-soft' : 'text-muted hover:bg-neutral hover:text-ink');
        btn.textContent = label;
        btn.setAttribute(attribute, id);
        return btn;
      }

      function render() {
        var list = filtered();
        var pages = Math.max(1, Math.ceil(list.length / ui.pageSize));
        if (ui.page > pages) ui.page = pages;
        var start = (ui.page - 1) * ui.pageSize;
        var visible = list.slice(start, start + ui.pageSize);

        var tbody = $('news-rows');
        tbody.innerHTML = '';

        visible.forEach(function (a) {
          var tr = document.createElement('tr');
          tr.className = 'border-b border-divider align-middle transition-colors hover:bg-soft';
          tr.setAttribute('data-article', String(a.id));

          var tdTitle = document.createElement('td');
          tdTitle.className = 'px-5 py-3.5 lg:px-6';
          var title = document.createElement('p');
          title.className = 'line-clamp-2 text-[13.5px] font-semibold leading-snug text-ink';
          title.textContent = a.title;
          tdTitle.appendChild(title);
          if (a.excerpt) {
            var excerpt = document.createElement('p');
            excerpt.className = 'line-clamp-2 mt-0.5 text-[12px] leading-relaxed text-muted';
            excerpt.textContent = a.excerpt;
            tdTitle.appendChild(excerpt);
          }

          var tdStatus = document.createElement('td');
          tdStatus.className = 'px-4 py-3.5';
          var chip = document.createElement('span');
          chip.className = CHIP[a.status] || CHIP.draft;
          chip.textContent = a.statusLabel || (isPublished(a) ? 'Terbit' : 'Draft');
          tdStatus.appendChild(chip);

          var tdAuthor = document.createElement('td');
          tdAuthor.className = 'px-4 py-3.5 text-ink';
          tdAuthor.textContent = a.author;

          var tdDate = document.createElement('td');
          tdDate.className = 'num px-4 py-3.5 text-muted';
          tdDate.textContent = a.dateText;

          var tdActions = document.createElement('td');
          tdActions.className = 'px-4 py-3.5 pr-5 text-right lg:pr-6';
          var wrap = document.createElement('div');
          wrap.className = 'flex flex-wrap items-center justify-end gap-1';

          if (endpoints.preview) {
            var link = document.createElement('a');
            link.className = 'focus-ring inline-flex h-8 items-center rounded-lg px-2.5 text-[12.5px] font-semibold text-muted hover:bg-neutral hover:text-ink';
            link.href = String(endpoints.preview).replace('__ID__', a.id);
            link.target = '_blank';
            link.rel = 'noopener';
            link.textContent = 'Pratinjau';
            wrap.appendChild(link);
          }

          wrap.appendChild(actionButton('Edit', 'data-edit', a.id, false));
          if (isPublished(a)) wrap.appendChild(actionButton('Tarik', 'data-unpublish', a.id, true));
          else if (a.status === 'draft') wrap.appendChild(actionButton('Terbitkan', 'data-publish', a.id, true));
          wrap.appendChild(actionButton('Hapus', 'data-delete', a.id, false));
          tdActions.appendChild(wrap);

          tr.appendChild(tdTitle); tr.appendChild(tdStatus); tr.appendChild(tdAuthor);
          tr.appendChild(tdDate); tr.appendChild(tdActions);
          tbody.appendChild(tr);
        });

        var datasetEmpty = articles.length === 0;
        var noResults = !datasetEmpty && list.length === 0;

        tbody.closest('table').classList.toggle('hidden', visible.length === 0);
        $('state-empty').classList.toggle('hidden', !datasetEmpty);
        $('state-noresults').classList.toggle('hidden', !noResults);

        $('result-summary').textContent = 'Menampilkan ' + visible.length + ' dari ' + list.length + ' berita';
        $('page-current').textContent = String(ui.page);
        $('page-prev').disabled = ui.page <= 1;
        $('page-next').disabled = ui.page >= pages;

        $('btn-clear-search').classList.toggle('hidden', !ui.query);
        $('btn-clear-search').classList.toggle('grid', !!ui.query);

        paintTabs();
      }

      /* ---------- server mutations ---------- */
      function applyArticle(article) {
        if (!article) return;
        var existing = byId(article.id);
        if (existing) {
          Object.keys(article).forEach(function (key) { existing[key] = article[key]; });
          return;
        }
        articles.unshift(Object.assign({}, article));
      }

      function endpoint(name, id) {
        var url = endpoints[name];
        if (!url) {
          toast('Alamat layanan ' + name + ' tidak tersedia.');
          return null;
        }
        return String(url).replace('__ID__', id);
      }

      /* ---------- editor ---------- */
      var form = $('news-form');

      function paintCover(article) {
        var block = $('f-cover-current');
        var img = $('f-cover-preview');
        if (article && article.coverUrl) {
          img.src = article.coverUrl;
          block.classList.remove('hidden');
          block.classList.add('flex');
        } else {
          img.removeAttribute('src');
          block.classList.add('hidden');
          block.classList.remove('flex');
        }
      }

      function openEditor(id, trigger) {
        editingId = id;
        lastTrigger = trigger || null;
        var article = id ? byId(id) : null;

        $('editor-title').textContent = article ? 'Sunting Berita' : 'Tambah Berita';
        $('f-title').value = article ? article.title : '';
        $('f-excerpt').value = article ? article.excerpt : '';
        $('f-body').value = article ? article.body : '';
        $('f-cover').value = '';
        $('btn-save').textContent = article ? 'Simpan Perubahan' : 'Simpan Draft';
        paintCover(article);

        clearFieldErrors();
        hideError('editor-error');
        openModal('modal-editor');
        $('f-title').focus();
      }

      function closeEditor() {
        closeModal('modal-editor');
        if (lastTrigger && document.contains(lastTrigger)) lastTrigger.focus();
        lastTrigger = null;
      }

      /* Create/update through the API: FormData keeps the multipart cover upload possible. */
      function saveArticle() {
        var body = new FormData();
        body.append('title', $('f-title').value.trim());
        body.append('excerpt', $('f-excerpt').value.trim());
        body.append('body', $('f-body').value);

        var cover = $('f-cover');
        if (cover.files && cover.files.length) body.append('cover', cover.files[0]);

        var url = endpoints.store;
        if (editingId) {
          url = endpoint('update', editingId);
          body.append('_method', 'PUT');
        }
        if (!url) return;

        var button = $('btn-save');
        button.disabled = true;

        requestJson(url, { method: 'POST', body: body })
          .then(function (payload) {
            applyArticle(payload && payload.data && payload.data.article);
            closeEditor();
            render();
            toast((payload && payload.message) || 'Berita disimpan.');
          })
          .catch(function (error) {
            showError('editor-error', error);
            showFieldErrors(error);
          })
          .finally(function () { button.disabled = false; });
      }

      form.addEventListener('submit', function (e) {
        e.preventDefault();
        clearFieldErrors();
        hideError('editor-error');

        var ok = true;
        if ($('f-title').value.trim().length < 5) {
          document.querySelector('#news-form [data-error="title"]').classList.remove('hidden');
          ok = false;
        }
        if ($('f-body').value.trim().length < 40) {
          document.querySelector('#news-form [data-error="body"]').classList.remove('hidden');
          ok = false;
        }
        if (!ok) return;

        saveArticle();
      });

      /* ---------- publish / unpublish ---------- */
      function openPublish(article, action, trigger) {
        selectedId = String(article.id);
        lastTrigger = trigger || null;
        var toPublished = action === 'publish';

        $('publish-title').textContent = toPublished ? 'Terbitkan Berita?' : 'Tarik Berita dari Publikasi?';
        $('publish-text').textContent = toPublished
          ? 'Artikel akan tampil pada halaman berita publik dengan tanggal terbit sekarang.'
          : 'Artikel kembali menjadi draft dan tidak lagi tampil pada halaman berita publik.';
        $('publish-name').textContent = article.title;
        $('btn-confirm-publish').textContent = toPublished ? 'Terbitkan' : 'Tarik ke Draft';
        $('btn-confirm-publish').setAttribute('data-action', action);
        hideError('publish-error');
        openModal('modal-publish');
        $('btn-confirm-publish').focus();
      }

      function closePublish() {
        closeModal('modal-publish');
        if (lastTrigger && document.contains(lastTrigger)) lastTrigger.focus();
        lastTrigger = null;
      }

      $('btn-confirm-publish').addEventListener('click', function () {
        var article = byId(selectedId);
        if (!article) return;

        var action = $('btn-confirm-publish').getAttribute('data-action');
        var url = endpoint(action, article.id);
        if (!url) return;

        var button = $('btn-confirm-publish');
        button.disabled = true;

        requestJson(url, { method: 'POST' })
          .then(function (payload) {
            applyArticle(payload && payload.data && payload.data.article);
            closePublish();
            render();
            toast((payload && payload.message) || 'Status berita diperbarui.');
          })
          .catch(function (error) { showError('publish-error', error); })
          .finally(function () { button.disabled = false; });
      });

      /* ---------- delete ---------- */
      function openDelete(article, trigger) {
        selectedId = String(article.id);
        lastTrigger = trigger || null;
        $('delete-name').textContent = article.title;
        hideError('delete-error');
        openModal('modal-delete');
        $('btn-confirm-delete').focus();
      }

      function closeDelete() {
        closeModal('modal-delete');
        if (lastTrigger && document.contains(lastTrigger)) lastTrigger.focus();
        lastTrigger = null;
      }

      $('btn-confirm-delete').addEventListener('click', function () {
        var article = byId(selectedId);
        if (!article) return;

        var url = endpoint('destroy', article.id);
        if (!url) return;

        var button = $('btn-confirm-delete');
        button.disabled = true;

        requestJson(url, { method: 'DELETE' })
          .then(function (payload) {
            articles = articles.filter(function (a) { return String(a.id) !== String(article.id); });
            closeDelete();
            render();
            toast((payload && payload.message) || 'Berita dihapus.');
          })
          .catch(function (error) { showError('delete-error', error); })
          .finally(function () { button.disabled = false; });
      });

      /* ---------- delegated actions ---------- */
      document.addEventListener('click', function (e) {
        var el = e.target.closest('[data-add], [data-edit], [data-publish], [data-unpublish], [data-delete]');
        if (!el) return;

        if (el.hasAttribute('data-add')) { openEditor(null, el); return; }

        var article = el.hasAttribute('data-edit') ? byId(el.getAttribute('data-edit'))
          : el.hasAttribute('data-delete') ? byId(el.getAttribute('data-delete'))
            : byId(el.getAttribute('data-publish') || el.getAttribute('data-unpublish'));

        if (!article) return;

        if (el.hasAttribute('data-edit')) openEditor(String(article.id), el);
        else if (el.hasAttribute('data-delete')) openDelete(article, el);
        else openPublish(article, el.hasAttribute('data-publish') ? 'publish' : 'unpublish', el);
      });

      document.querySelectorAll('[data-close-editor]').forEach(function (el) {
        el.addEventListener('click', closeEditor);
      });
      document.querySelectorAll('[data-close-publish]').forEach(function (el) {
        el.addEventListener('click', closePublish);
      });
      document.querySelectorAll('[data-close-delete]').forEach(function (el) {
        el.addEventListener('click', closeDelete);
      });

      /* ---------- toolbar ---------- */
      document.querySelectorAll('.tab-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          ui.tab = btn.getAttribute('data-tab');
          ui.page = 1;
          render();
        });
      });

      $('news-search').addEventListener('input', function (e) {
        ui.query = e.target.value;
        ui.page = 1;
        render();
      });

      $('btn-clear-search').addEventListener('click', function () {
        ui.query = '';
        $('news-search').value = '';
        ui.page = 1;
        render();
      });

      $('sort-order').addEventListener('change', function (e) {
        ui.sort = e.target.value;
        ui.page = 1;
        render();
      });

      $('btn-reset-filter').addEventListener('click', function () {
        ui.query = '';
        ui.tab = 'all';
        ui.page = 1;
        $('news-search').value = '';
        render();
      });

      $('page-prev').addEventListener('click', function () { if (ui.page > 1) { ui.page--; render(); } });
      $('page-next').addEventListener('click', function () { ui.page++; render(); });

      /* ---------- notifications / sidebar ---------- */
      var notifBtn = $('btn-notif') || document.createElement('button');
      var notifPanel = $('notif-panel') || document.createElement('div');
      notifBtn.addEventListener('click', function () {
        var open = notifPanel.classList.contains('hidden');
        notifPanel.classList.toggle('hidden', !open);
        notifBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });

      var sidebar = $('publisher-sidebar') || document.createElement('aside');
      var scrim = $('sidebar-scrim') || document.createElement('div');
      var toggle = $('sidebar-toggle') || document.createElement('button');

      function openSidebar() {
        sidebar.classList.add('is-open');
        scrim.classList.remove('hidden');
        toggle.setAttribute('aria-expanded', 'true');
        document.body.style.overflow = 'hidden';
        var first = sidebar.querySelector('a');
        if (first) first.focus();
      }

      function closeSidebar() {
        if (!sidebar.classList.contains('is-open')) return;
        sidebar.classList.remove('is-open');
        scrim.classList.add('hidden');
        toggle.setAttribute('aria-expanded', 'false');
        document.body.style.overflow = '';
        toggle.focus();
      }

      toggle.addEventListener('click', function () {
        sidebar.classList.contains('is-open') ? closeSidebar() : openSidebar();
      });
      scrim.addEventListener('click', closeSidebar);
      sidebar.querySelectorAll('a').forEach(function (a) { a.addEventListener('click', closeSidebar); });

      document.addEventListener('click', function (e) {
        if (!notifPanel.contains(e.target) && !notifBtn.contains(e.target)) {
          notifPanel.classList.add('hidden');
          notifBtn.setAttribute('aria-expanded', 'false');
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        if (!$('modal-editor').classList.contains('hidden')) { closeEditor(); return; }
        if (!$('modal-publish').classList.contains('hidden')) { closePublish(); return; }
        if (!$('modal-delete').classList.contains('hidden')) { closeDelete(); return; }
        notifPanel.classList.add('hidden');
        notifBtn.setAttribute('aria-expanded', 'false');
        closeSidebar();
      });

      /* ---------- init ---------- */
      $('sort-order').value = ui.sort;
      render();
    })();});
