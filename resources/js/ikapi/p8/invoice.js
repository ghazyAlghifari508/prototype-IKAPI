// invoice - Portal Penerbit
// Ported verbatim from docs/design/prototype-copy/penerbit/invoice_penjualan_pdf_portal_penerbit.html (inline <script>).
// Server-backed: the sheet renders the invoice payload injected by publisher/invoice.blade.php; the demo
// transaction below is only the fallback for a page where window.IKAPI_P8_DATA is absent.
import { onReady } from '../shared.js';

onReady(function () {
    if (!document.getElementById('invoice-sheet') && !document.querySelector('.invoice-sheet')) return;

    (function () {
      'use strict';

      var SERVER = window.IKAPI_P8_DATA || null;
      var FALLBACK_ILLUSTRATION = '/assets/ikapi/ilustration/notfoundil.png';

      /* Single source of truth for this document (demo transaction data from the project). */
      var INVOICE = {
        number: 'INV/2026/11/041-0082',
        order: 'ORD-2026-11082',
        paidAt: '2026-11-14T14:30:00+07:00',
        method: 'QRIS',
        status: 'Lunas',
        feeRate: 0.10,
        publisher: {
          name: 'PT Kiblat Buku Utama',
          memberNo: '041/JBA/2020',
          address: 'Jl. Lengkong Besar No. 127, Bandung 40261',
          email: 'redaksi@kiblatbuku.co.id'
        },
        items: [
          { title: 'Laskar Aksara Pasundan', author: 'Ayi R. Kurnia', qty: 1, unitPrice: 45000 },
          { title: 'Pendidikan Karakter Sunda', author: 'Dr. Cecep Hidayat', qty: 1, unitPrice: 52000 },
          { title: 'Bumi Parahyangan: Jejak Purba', author: 'T. Bachtiar', qty: 1, unitPrice: 65000 },
          { title: 'Flora Priangan: Arsip Hayati', author: 'Dr. Encep Kosasih', qty: 1, unitPrice: 48000 },
          { title: 'Tata Bahasa & Morfologi Sunda Modern', author: 'Prof. Dr. Iskandar', qty: 1, unitPrice: 58000 }
        ]
      };

      var rupiah = function (n) {
        return 'Rp ' + Math.round(n).toLocaleString('id-ID');
      };

      function formatPaidAt(iso) {
        var d = new Date(iso);
        var date = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(d);
        var time = new Intl.DateTimeFormat('en-GB', { hour: '2-digit', minute: '2-digit', hour12: false, timeZone: 'Asia/Jakarta' }).format(d);
        return date + ', ' + time + ' WIB';
      }

      function setText(id, value) {
        var el = document.getElementById(id);
        if (el) el.textContent = value;
      }

      /* Empty server values must never fall back to the demo placeholders. */
      function put(id, value) {
        setText(id, value === null || value === undefined || value === '' ? '\u2014' : value);
      }

      function demoModel() {
        var gross = INVOICE.items.reduce(function (sum, item) { return sum + item.qty * item.unitPrice; }, 0);
        var fee = gross * INVOICE.feeRate;

        return {
          number: INVOICE.number,
          order: INVOICE.order,
          paidAt: INVOICE.paidAt,
          method: INVOICE.method,
          status: INVOICE.status,
          gross: gross,
          fee: fee,
          net: gross - fee,
          publisher: INVOICE.publisher,
          items: INVOICE.items
        };
      }

      function serverModel(payload) {
        return {
          number: payload.number,
          order: payload.order,
          paidAt: payload.paidAt,
          method: payload.method,
          status: payload.status,
          gross: Number(payload.gross) || 0,
          fee: Number(payload.fee) || 0,
          net: Number(payload.net) || 0,
          publisher: payload.publisher || {},
          items: (payload.items || []).map(function (item) {
            return {
              title: item.title,
              author: item.author,
              qty: Number(item.qty) || 0,
              unitPrice: Number(item.unitPrice) || 0,
              subtotal: item.subtotal === null || item.subtotal === undefined ? null : Number(item.subtotal)
            };
          })
        };
      }

      function render(data) {
        put('doc-number', data.number);
        put('meta-order', data.order);
        put('meta-paid', data.paidAt ? formatPaidAt(data.paidAt) : null);
        put('meta-method', data.method);
        put('meta-status', data.status);
        put('meta-items', data.items.length + ' e-book');
        put('pub-name', data.publisher.name);
        put('pub-member', data.publisher.memberNo);
        put('pub-address', data.publisher.address);
        put('pub-email', data.publisher.email);

        put('doc-status', data.status);

        var tbody = document.getElementById('item-rows');
        tbody.innerHTML = '';

        data.items.forEach(function (item) {
          var lineTotal = item.subtotal === null || item.subtotal === undefined ? item.qty * item.unitPrice : item.subtotal;

          var tr = document.createElement('tr');
          tr.className = 'border-b border-border align-top';

          var tdBook = document.createElement('td');
          tdBook.className = 'py-3 pr-3';
          var title = document.createElement('span');
          title.className = 'block font-semibold text-ink';
          title.textContent = item.title;
          var sub = document.createElement('span');
          sub.className = 'block text-[12px] text-muted';
          sub.textContent = (item.author ? item.author + ', ' : '') + 'E-Book';
          tdBook.appendChild(title);
          tdBook.appendChild(sub);

          var tdQty = document.createElement('td');
          tdQty.className = 'num py-3 px-3 text-center text-ink';
          tdQty.textContent = String(item.qty);

          var tdUnit = document.createElement('td');
          tdUnit.className = 'num py-3 px-3 text-right text-ink';
          tdUnit.textContent = rupiah(item.unitPrice);

          var tdTotal = document.createElement('td');
          tdTotal.className = 'num py-3 pl-3 text-right font-semibold text-ink';
          tdTotal.textContent = rupiah(lineTotal);

          tr.appendChild(tdBook);
          tr.appendChild(tdQty);
          tr.appendChild(tdUnit);
          tr.appendChild(tdTotal);
          tbody.appendChild(tr);
        });

        put('sum-gross', rupiah(data.gross));
        put('sum-fee', '\u2212 ' + rupiah(data.fee));
        put('sum-net', rupiah(data.net));
      }

      /* The publisher sold nothing yet: an explicit empty state instead of the demo sheet. */
      function renderEmpty() {
        var sheet = document.getElementById('invoice-sheet');
        if (sheet) sheet.classList.add('hidden');

        var print = document.getElementById('btn-print');
        if (print) {
          print.disabled = true;
          print.classList.add('hidden');
        }

        var main = document.querySelector('main');
        if (!main || document.getElementById('invoice-empty')) return;

        var box = document.createElement('div');
        box.id = 'invoice-empty';
        box.className = 'w-full max-w-[420px] px-6 py-20 text-center';

        var img = document.createElement('img');
        img.src = (SERVER && SERVER.emptyIllustration) || FALLBACK_ILLUSTRATION;
        img.alt = '';
        img.className = 'mx-auto h-28 w-auto';

        var title = document.createElement('p');
        title.className = 'text-[15px] font-semibold text-ink';
        title.textContent = 'Belum Ada Invoice';

        var desc = document.createElement('p');
        desc.className = 'mx-auto mt-1.5 max-w-sm text-[13px] leading-relaxed text-muted';
        desc.textContent = 'Invoice muncul setelah ada pesanan yang dibayar untuk buku penerbit Anda.';

        box.appendChild(img);
        box.appendChild(title);
        box.appendChild(desc);
        main.appendChild(box);
      }

      document.getElementById('btn-print').addEventListener('click', function () {
        window.print();
      });

      if (SERVER) {
        if (SERVER.invoice) {
          render(serverModel(SERVER.invoice));
        } else {
          renderEmpty();
        }
      } else {
        render(demoModel());
      }
    })();
});
