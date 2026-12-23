/**
 * Journal Portal Widgets - pengisian data Scopus dari PDF (form Settings).
 * PDF dibaca di browser; hanya hasil bacaannya yang dikirim ke server, berkas PDF tidak disimpan.
 */
(function () {
  'use strict';

  function el(tag, text, cls) {
    var n = document.createElement(tag);
    if (text !== undefined && text !== null) n.textContent = text;
    if (cls) n.className = cls;
    return n;
  }

  /** "D:20261223070309+00'00'" -> tanggal lokal YYYY-MM-DD; bila tidak ada, tanggal berkas. */
  function pdfDate(raw, file) {
    var m = /^D:(\d{4})(\d\d)(\d\d)(\d\d)?(\d\d)?(\d\d)?(?:([+\-Z])(\d\d)?'?(\d\d)?)?/.exec(raw || ''), d;
    if (m) {
      var off = m[7] && m[7] !== 'Z' ? (m[7] === '-' ? -1 : 1) * ((+m[8] || 0) * 60 + (+m[9] || 0)) : 0;
      d = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4] || 0, +m[5] || 0, +m[6] || 0) - off * 60000);
    } else d = new Date(file.lastModified || Date.now());
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
  }

  function readFile(file) {
    var date;
    return file.arrayBuffer().then(function (buf) {
      return window.pdfjsLib.getDocument({ data: new Uint8Array(buf), isEvalSupported: false }).promise;
    }).then(function (doc) {
      return doc.getMetadata().catch(function () { return {}; }).then(function (meta) {
        date = pdfDate(meta.info && meta.info.CreationDate, file);
        var jobs = [];
        for (var n = 1; n <= doc.numPages; n++) {
          jobs.push(doc.getPage(n).then(function (page) {
            var v = page.getViewport({ scale: 1 });
            return page.getTextContent().then(function (c) {
              return { width: v.width, height: v.height, items: c.items.map(function (i) {
                return { s: i.str, x: i.transform[4], y: i.transform[5], w: i.width, h: i.height };
              }) };
            });
          }));
        }
        return Promise.all(jobs);
      }).then(function (pages) {
        doc.destroy();
        return { name: file.name, date: date, result: window.JwScopusParse.parse(pages) };
      });
    }, function () {
      return { name: file.name, date: '', result: { kind: '', rows: [], facet: {} } };
    });
  }

  function preview(box, r) {
    box.textContent = '';
    var ok = false;
    function line(good, text) { box.appendChild(el('p', (good ? '✓ ' : '⚠ ') + text, good ? 'jw-ok' : 'jw-warn')); }

    if (r.docs) {
      ok = r.docs.rows.length > 0;
      var cites = r.docs.rows.reduce(function (n, x) { return n + x.cites; }, 0);
      line(r.docs.complete, 'Daftar artikel: ' + r.docs.rows.length + ' dari ' + r.docs.total + ' dokumen terbaca, jumlah sitasi ' + cites + '.'
        + (r.docs.complete ? '' : ' Tabel akan tampil sebagian. Di Scopus, ubah "Display" agar semua dokumen tampil, atau pilih PDF tiap halaman sekaligus.'));
    }
    if (r.citedby) {
      ok = ok || r.citedby.total > 0;
      line(true, 'Cited by: ' + r.citedby.total + ' dokumen menyitir.');
      if (r.citedby.years) {
        line(true, 'Grafik per tahun: ' + Object.keys(r.citedby.years).sort().map(function (y) { return y + ': ' + r.citedby.years[y]; }).join(', ') + '.');
      } else {
        line(false, 'Grafik per tahun belum bisa diperbarui karena PDF "cited by" hanya memuat ' + r.citedby.rows.length + ' dari ' + r.citedby.total
          + ' dokumen. Grafik lama tetap dipakai. Di halaman cited by, ubah "Display 10 results" di bagian bawah agar semua dokumen tampil, lalu cetak ulang ke PDF. Bila lebih dari satu halaman, pilih semua PDF-nya sekaligus.');
      }
      if (r.docs && r.citedby.selected && r.citedby.selected !== r.docs.total) {
        line(false, 'PDF cited by dibuat dari ' + r.citedby.selected + ' dokumen, sedangkan daftar artikel memuat ' + r.docs.total + '. Pastikan keduanya dari pencarian yang sama.');
      }
    }
    r.unknown.forEach(function (name) { line(false, name + ' tidak dikenali sebagai PDF dari halaman pencarian Scopus, jadi diabaikan.'); });
    return ok;
  }

  window.JwScopusSettings = function (root) {
    var input = root.querySelector('.jw-pdf-input'), box = root.querySelector('.jw-pdf-preview'),
      save = root.querySelector('.jw-pdf-save'), status = root.querySelector('.jw-pdf-status'), data = null, turn = 0;
    window.pdfjsLib.GlobalWorkerOptions.workerSrc = root.getAttribute('data-worker');

    input.addEventListener('change', function () {
      var mine = ++turn;
      data = null;
      save.disabled = true;
      box.textContent = '';
      if (!input.files.length) return;
      box.appendChild(el('p', 'Membaca PDF…'));
      Promise.all([].map.call(input.files, readFile)).then(function (parsed) {
        if (mine !== turn) return;
        data = window.JwScopusParse.combine(parsed);
        save.disabled = !preview(box, data);
      }).catch(function (e) {
        if (mine !== turn) return;
        box.textContent = '';
        box.appendChild(el('p', '⚠ PDF tidak bisa dibaca: ' + (e && e.message || e), 'jw-warn'));
      });
    });

    save.addEventListener('click', function () {
      if (!data) return;
      var payload = {}, body = new FormData();
      if (data.docs && data.docs.rows.length) payload.docs = { total: data.docs.total, date: data.docs.date, rows: data.docs.rows };
      if (data.citedby && data.citedby.total) payload.citedby = { total: data.citedby.total, date: data.citedby.date, years: data.citedby.years };
      body.append('csrfToken', root.closest('form').querySelector('[name=csrfToken]').value);
      body.append('payload', JSON.stringify(payload));
      save.disabled = true;
      fetch(root.getAttribute('data-save'), { method: 'POST', body: body, credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j.status) throw new Error(typeof j.content === 'string' && j.content || 'ditolak server');
          status.textContent = j.content;
          box.textContent = '';
          box.appendChild(el('p', '✓ Data Scopus tersimpan.', 'jw-ok'));
          input.value = '';
          data = null;
        }).catch(function (e) {
          save.disabled = false;
          box.appendChild(el('p', '⚠ Gagal menyimpan: ' + e.message, 'jw-warn'));
        });
    });
  };
})();
