// reviews - Portal Penerbit
// Ported verbatim from docs/design/prototype-copy/penerbit/ulasan_pembeli_desktop.html (inline <script>, 448 lines).
// Only this wrapper is new: module scope and the app route names.
import { onReady } from '../shared.js';
import { requestJson } from '../shared/http.js';

onReady(function () {
    if (!document.querySelector('#review-list')) return;

    (function () {
      'use strict';

      var $ = function (id) { return document.getElementById(id); };

      /* Real reviews are rendered from the server payload. */
      var SERVER = window.IKAPI_P8_DATA || {};
      var endpoints = SERVER.endpoints || {};

      var BASE_REVIEWS = SERVER.reviews || [];

      var reviews = BASE_REVIEWS.map(function (r) { return Object.assign({}, r); });
      var ui = { query: '', filter: 'all' };
      var editorOpenFor = null;
      var draftReply = {};
      var sendingFor = null;

      /* ---------- helpers ---------- */
      function hasReply(r) { return !!(r.reply && r.reply.content); }
      function counts() {
        var replied = reviews.filter(hasReply).length;
        var total = reviews.length;
        return {
          total: total,
          replied: replied,
          unreplied: total - replied,
          rate: total ? Math.round((replied / total) * 100) : null
        };
      }
      function showToast(msg) {
        $('toast-text').textContent = msg;
        $('toast').classList.remove('hidden');
        window.clearTimeout(showToast.t);
        showToast.t = window.setTimeout(function () { $('toast').classList.add('hidden'); }, 2800);
      }
      function paintSummary() {
        var c = counts();
        var rateText = c.rate === null ? 'belum ada data' : c.rate + '% respons';
        $('review-summary').textContent = c.total + ' ulasan, ' + c.unreplied + ' belum dibalas, ' + rateText;

        document.querySelectorAll('.filter-btn').forEach(function (btn) {
          var f = btn.getAttribute('data-filter');
          var n = f === 'all' ? c.total : (f === 'replied' ? c.replied : c.unreplied);
          btn.querySelector('.filter-count').textContent = '(' + n + ')';
          var on = f === ui.filter;
          btn.setAttribute('aria-pressed', on ? 'true' : 'false');
          btn.className = 'filter-btn focus-ring rounded-lg px-3 py-1.5 text-[12.5px] ' +
            (on ? 'bg-white font-bold text-primary shadow-sm' : 'font-semibold text-muted hover:text-ink');
        });
      }

      function visibleReviews() {
        var q = ui.query.trim().toLowerCase();
        return reviews.filter(function (r) {
          var okSearch = !q || r.book.toLowerCase().indexOf(q) !== -1 ||
            r.reviewer.toLowerCase().indexOf(q) !== -1 ||
            r.content.toLowerCase().indexOf(q) !== -1;
          var okStatus = ui.filter === 'all' ||
            (ui.filter === 'replied' ? hasReply(r) : !hasReply(r));
          return okSearch && okStatus;
        });
      }

      /* ---------- rendering ---------- */
      function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
      }

      function statusChip(r) {
        var span = el('span', hasReply(r)
          ? 'text-[12px] font-semibold text-[#0F7B4F]'
          : 'text-[12px] font-semibold text-muted',
          hasReply(r) ? 'Sudah Dibalas' : 'Belum Dibalas');
        return span;
      }

      function buildCard(r) {
        var article = el('article', 'rounded-2xl border border-border bg-white p-5');
        article.setAttribute('data-review-id', String(r.id));
        article.setAttribute('data-status', hasReply(r) ? 'replied' : 'unreplied');

        /* book identity */
        var head = el('div', 'flex items-start gap-3');
        var cover = el('img', 'h-14 w-10 shrink-0 rounded border border-border object-cover');
        cover.src = r.cover;
        cover.alt = 'Sampul ' + r.book;
        var bookBox = el('div', 'min-w-0 flex-1');
        bookBox.appendChild(el('p', 'line-clamp-2 text-[15px] font-semibold leading-snug text-ink', r.book));
        bookBox.appendChild(el('p', 'mt-0.5 text-[12.5px] text-muted', r.bookAuthor));
        head.appendChild(cover);
        head.appendChild(bookBox);
        article.appendChild(head);

        /* reviewer + status */
        var body = el('div', 'mt-4 border-t border-divider pt-4');
        var meta = el('div', 'flex flex-wrap items-start justify-between gap-2');
        var metaLeft = el('div', 'min-w-0');
        metaLeft.appendChild(el('p', 'text-[13.5px] font-semibold text-ink', r.reviewer));
        metaLeft.appendChild(el('p', 'mt-0.5 text-[12px] text-muted', r.date));
        meta.appendChild(metaLeft);
        meta.appendChild(statusChip(r));
        body.appendChild(meta);

        var text = el('p', 'review-text mt-3 text-[14px] leading-relaxed text-ink', r.content);
        body.appendChild(text);

        /* reply block */
        if (hasReply(r)) {
          var replyBox = el('div', 'mt-4 rounded-xl border border-border bg-neutral/60 p-3.5');
          replyBox.appendChild(el('p', 'text-[11px] font-bold uppercase tracking-[0.08em] text-muted', 'Balasan Penerbit'));
          replyBox.appendChild(el('p', 'mt-0.5 text-[12px] text-muted', r.reply.date));
          replyBox.appendChild(el('p', 'review-text mt-2 text-[13.5px] leading-relaxed text-ink', r.reply.content));
          body.appendChild(replyBox);
        }

        /* actions */
        var actions = el('div', 'mt-3 flex items-center justify-end gap-2');
        if (!hasReply(r)) {
          var replyBtn = el('button', 'focus-ring inline-flex h-9 items-center rounded-xl border border-border px-3.5 text-[13px] font-semibold text-ink transition-colors hover:bg-neutral', 'Balas Ulasan');
          replyBtn.type = 'button';
          replyBtn.setAttribute('data-reply', String(r.id));
          actions.appendChild(replyBtn);
        }
        if (actions.childElementCount) body.appendChild(actions);

        /* inline editor */
        var editor = el('div', 'mt-4 hidden rounded-xl border border-border p-3.5');
        editor.setAttribute('data-editor', String(r.id));
        editor.appendChild(el('p', 'text-[13px] font-semibold text-ink', 'Balasan Penerbit'));
        var ta = el('textarea', 'mt-2 w-full rounded-xl border border-border bg-white px-3 py-2.5 text-[13.5px] leading-relaxed text-ink outline-none placeholder:text-muted focus:border-primary focus:ring-2 focus:ring-primary/15');
        ta.rows = 3;
        ta.placeholder = 'Tulis tanggapan kepada pembaca...';
        ta.setAttribute('data-textarea', String(r.id));
        ta.setAttribute('aria-label', 'Balasan untuk ulasan ' + r.book);
        editor.appendChild(ta);
        var err = el('p', 'mt-1 hidden text-[12px] text-[#B42318]', 'Balasan tidak boleh kosong.');
        err.setAttribute('data-error', String(r.id));
        editor.appendChild(err);
        var editActions = el('div', 'mt-3 flex items-center justify-end gap-2');
        var cancel = el('button', 'focus-ring inline-flex h-9 items-center rounded-xl border border-border px-3.5 text-[13px] font-semibold text-ink hover:bg-neutral', 'Batal');
        cancel.type = 'button';
        cancel.setAttribute('data-cancel', String(r.id));
        var send = el('button', 'focus-ring inline-flex h-9 items-center rounded-xl bg-primary px-3.5 text-[13px] font-semibold text-white transition-colors hover:bg-primary-hover disabled:cursor-not-allowed disabled:opacity-60', 'Kirim Balasan');
        send.type = 'button';
        send.setAttribute('data-send', String(r.id));
        editActions.appendChild(cancel);
        editActions.appendChild(send);
        editor.appendChild(editActions);
        body.appendChild(editor);

        article.appendChild(body);
        return article;
      }

      function render() {
        var list = visibleReviews();
        var container = $('review-list');
        container.innerHTML = '';

        list.forEach(function (r) { container.appendChild(buildCard(r)); });

        var datasetEmpty = reviews.length === 0;
        $('state-empty').classList.toggle('hidden', !datasetEmpty);
        $('state-noresults').classList.toggle('hidden', !(!datasetEmpty && list.length === 0));
        $('btn-clear-search').classList.toggle('hidden', !ui.query);
        $('btn-clear-search').classList.toggle('grid', !!ui.query);

        paintSummary();

        /* restore open editor / pending state after re-render */
        if (editorOpenFor) {
          var ed = container.querySelector('[data-editor="' + editorOpenFor + '"]');
          if (ed) {
            ed.classList.remove('hidden');
            var ta = ed.querySelector('[data-textarea]');
            if (ta) {
              ta.value = draftReply[editorOpenFor] || '';
              if (sendingFor === editorOpenFor) {
                var sendBtn = ed.querySelector('[data-send]');
                sendBtn.disabled = true;
                sendBtn.textContent = 'Mengirim...';
              }
            }
          }
        }
      }

      /* ---------- interactions ---------- */
      document.addEventListener('click', function (e) {
        var reply = e.target.closest('[data-reply]');
        if (reply) {
          var id = Number(reply.getAttribute('data-reply'));
          editorOpenFor = (editorOpenFor === id) ? null : id;
          if (!editorOpenFor) draftReply = {};
          render();
          var ta = document.querySelector('[data-textarea="' + id + '"]');
          if (ta && editorOpenFor) ta.focus();
          return;
        }

        var cancel = e.target.closest('[data-cancel]');
        if (cancel) {
          var cid = Number(cancel.getAttribute('data-cancel'));
          editorOpenFor = null;
          delete draftReply[cid];
          render();
          var trigger = document.querySelector('[data-reply="' + cid + '"]');
          if (trigger) trigger.focus();
          return;
        }

        var send = e.target.closest('[data-send]');
        if (send) { submitReply(Number(send.getAttribute('data-send'))); return; }
      });

      document.addEventListener('input', function (e) {
        var ta = e.target.closest('[data-textarea]');
        if (!ta) return;
        var id = Number(ta.getAttribute('data-textarea'));
        draftReply[id] = ta.value;
        var err = document.querySelector('[data-error="' + id + '"]');
        if (err && ta.value.trim()) err.classList.add('hidden');
      });

      function submitReply(id) {
        if (sendingFor !== null) return;
        var review = reviews.filter(function (r) { return r.id === id; })[0];
        if (!review) return;

        var ta = document.querySelector('[data-textarea="' + id + '"]');
        var value = ta ? ta.value.trim() : '';
        var err = document.querySelector('[data-error="' + id + '"]');

        if (!value) {
          if (err) { err.classList.remove('hidden'); err.textContent = 'Balasan tidak boleh kosong.'; }
          if (ta) ta.focus();
          return;
        }
        if (err) err.classList.add('hidden');

        sendingFor = id;
        editorOpenFor = id;
        render();

        postReply(id, value);
      }

      /* Persist the reply for real; the server keeps exactly one reply per review. */
      function postReply(id, value) {
        var url = String(endpoints.reply || '').replace('__ID__', id);

        requestJson(url, { method: 'POST', body: { body: value } })
          .then(function (payload) {
            sendingFor = null;

            var data = (payload && payload.data && payload.data.reply) || {};
            var target = reviews.filter(function (r) { return r.id === id; })[0];
            if (target) {
              target.reply = {
                content: data.content || data.body || value,
                date: data.date || ''
              };
            }

            delete draftReply[id];
            editorOpenFor = null;
            render();
            showToast((payload && payload.message) || 'Balasan tersimpan.');
          })
          .catch(function (error) {
            sendingFor = null;
            editorOpenFor = id;
            draftReply[id] = value;
            render();

            var err = document.querySelector('[data-error="' + id + '"]');
            if (err) {
              err.textContent = replyErrorMessage(error);
              err.classList.remove('hidden');
            }
          });
      }

      function replyErrorMessage(error) {
        var errors = (error && error.errors) || {};
        var first = errors.body && errors.body[0];
        return first || (error && error.message) || 'Balasan belum dapat disimpan.';
      }

      $('btn-clear-search').addEventListener('click', function () {
        ui.query = '';
        $('review-search').value = '';
        render();
      });
      $('review-search').addEventListener('input', function (e) {
        ui.query = e.target.value;
        render();
      });
      document.querySelectorAll('.filter-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
          ui.filter = btn.getAttribute('data-filter');
          render();
        });
      });
      $('btn-reset-filter').addEventListener('click', function () {
        ui.query = '';
        ui.filter = 'all';
        $('review-search').value = '';
        render();
      });

      /* ---------- notifications / sidebar / keyboard ---------- */
      var notifBtn = $('btn-notif'), notifPanel = $('notif-panel');
      notifBtn.addEventListener('click', function () {
        var open = notifPanel.classList.contains('hidden');
        notifPanel.classList.toggle('hidden', !open);
        notifBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
      document.addEventListener('click', function (e) {
        if (!notifPanel.contains(e.target) && !notifBtn.contains(e.target)) {
          notifPanel.classList.add('hidden');
          notifBtn.setAttribute('aria-expanded', 'false');
        }
      });

      document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        notifPanel.classList.add('hidden');
        notifBtn.setAttribute('aria-expanded', 'false');
        if (editorOpenFor) {
          var id = editorOpenFor;
          editorOpenFor = null;
          delete draftReply[id];
          render();
          return;
        }
        closeSidebar();
      });

      var sidebar = $('publisher-sidebar'), scrim = $('sidebar-scrim'), toggle = $('sidebar-toggle');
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

      /* ---------- init ---------- */
      render();
    })();});
