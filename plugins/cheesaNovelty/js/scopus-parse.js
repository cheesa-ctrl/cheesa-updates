/**
 * Journal Portal Widgets - pembaca PDF Scopus.
 *
 * PDF yang dikenali adalah hasil "Print > Save as PDF" dari halaman Scopus:
 *   - daftar dokumen CHEESA   -> kind "docs"    (judul, penulis, sumber, tahun, sitasi)
 *   - halaman "View cited by" -> kind "citedby" (dokumen yang menyitir, dihitung per tahun)
 *
 * Fungsi murni: menerima potongan teks beserta posisinya, tidak menyentuh DOM.
 */
(function (root, factory) {
  if (typeof module === 'object' && module.exports) module.exports = factory();
  else root.JwScopusParse = factory();
})(this, function () {
  'use strict';

  var HEAD = ['Document title', 'Authors', 'Source', 'Year', 'Citations'];
  var ACTIONS = /^(Show abstract|Hide abstract|View at Publisher|Related documents|Full text|Download PDF)(\s|$)/i;
  var END = /^(Previous\b|Display( \d+ results)?$|Back to top|About Scopus)/i;

  /** Gabungkan potongan teks pada satu baris; spasi disisipkan hanya bila ada jarak. */
  function joinItems(items) {
    var s = '', end = null;
    items.slice().sort(function (a, b) { return a.x - b.x; }).forEach(function (i) {
      if (end !== null && i.x - end > i.h * 0.12 && !/\s$/.test(s) && !/^\s/.test(i.s)) s += ' ';
      s += i.s;
      end = i.x + i.w;
    });
    return s.replace(/\s+/g, ' ').trim();
  }

  function toLines(items) {
    var lines = [];
    items.slice().sort(function (a, b) { return b.y - a.y; }).forEach(function (i) {
      var l = lines[lines.length - 1];
      if (l && Math.abs(l.y - i.y) <= Math.max(2, i.h * 0.45)) l.items.push(i);
      else lines.push({ y: i.y, items: [i] });
    });
    return lines;
  }

  /** Gabungkan baris-baris sel; kata yang terpotong tanda hubung disambung tanpa spasi. */
  function joinLines(parts) {
    return parts.filter(Boolean).reduce(function (s, p) {
      if (!s) return p;
      return s + (/[^\s\-]-$/.test(s) ? '' : ' ') + p;
    }, '').replace(/\s+([,;.])(?=\s|$)/g, '$1').replace(/\s+/g, ' ').trim();
  }

  function findHeader(lines) {
    for (var n = 0; n < lines.length; n++) {
      var x = HEAD.map(function (label) {
        var f = lines[n].items.filter(function (i) { return i.s.trim() === label; })[0];
        return f ? f.x : null;
      });
      if (x.indexOf(null) < 0) return { x: x, y: lines[n].y };
    }
    return null;
  }

  /** @param pages [{width,height,items:[{s,x,y,w,h}]}]  y dihitung dari bawah halaman */
  function parse(pages) {
    var out = { kind: '', total: null, selected: null, rows: [], facet: {} };
    var cols = null, row = null, inYear = false, ended = false, facetOpen = true;

    pages.forEach(function (page) {
      var items = page.items.filter(function (i) {
        if (!i.s.trim()) return false;
        var edge = i.y < page.height * 0.035 || i.y > page.height * 0.96;   // kepala/kaki halaman dari browser
        return !(edge && /^(https?:\/\/|\d+\/\d+$|Scopus\b|\d+[\/.\-]\d+[\/.\-]\d+)/.test(i.s.trim()));
      });
      var lines = toLines(items);
      var head = findHeader(lines);
      var lastY = null;
      if (head) cols = head.x;

      lines.forEach(function (line) {
        var text = joinItems(line.items), m;
        if (!head && !cols || head && line.y > head.y + 1 && !out.rows.length) {
          // bagian atas: jumlah hasil dan filter
          if ((m = /^Viewing citations for ([\d.,]+) /i.exec(text))) { out.kind = 'citedby'; out.selected = num(m[1]); }
          if ((m = /^([\d.,]+) (?:secondary )?documents? (?:found|results?)/i.exec(text))) out.total = num(m[1]);
          if (/^Year( Clear.*)?$/.test(text)) { inYear = facetOpen; return; }
          if (inYear) {
            if ((m = /^((?:19|20)\d\d) ([\d.,]+)$/.exec(text))) out.facet[m[1]] = num(m[2]);
            else if (/^(Subject area|Author name|Document type|Language|Keyword|Country\/territory|Source t(ype|itle)|Affiliation|Publication stage|Funding sponsor|Open access)( Clear.*)?$/.test(text)) { inYear = false; facetOpen = false; }
          }
          return;
        }
        if (ended || !cols || (head && Math.abs(line.y - head.y) <= 1)) return;
        if (END.test(text)) { ended = true; row = null; return; }

        var cell = [[], [], [], [], [], []];   // nomor, judul, penulis, sumber, tahun, sitasi
        line.items.forEach(function (i) {
          var c = 0;
          for (var k = 0; k < 5; k++) if (i.x >= cols[k] - 3) c = k + 1;
          cell[c].push(i);
        });
        var rank = joinItems(cell[0]), year = joinItems(cell[4]), cites = joinItems(cell[5]);
        if (/^\d+$/.test(rank) && /^(\d{4}|0?)$/.test(year) && /^[\d.,]+$/.test(cites)) {
          row = { n: +rank, year: +year || 0, cites: num(cites), h: tallest(line.items), t: [], a: [], s: [] };
          out.rows.push(row);
        } else {
          if (!row) return;
          if (tallest(line.items) < row.h * 0.93) { row = null; return; }   // label "Article", "Review" milik baris berikutnya
          if (ACTIONS.test(text)) return;
          if (rank || year || cites || (lastY !== null && lastY - line.y > row.h * 2.2)) { row = null; return; }
        }
        lastY = line.y;
        row.t.push(joinItems(cell[1]));
        row.a.push(joinItems(cell[2]));
        row.s.push(joinItems(cell[3]));
      });
    });

    if (!out.kind && out.total !== null && cols) out.kind = 'docs';
    out.rows = out.rows.map(function (r) {
      return {
        n: r.n, title: joinLines(r.t), authors: joinLines(r.a).replace(/\s*,\s*/g, ', ').replace(/,\s*$/, ''),
        source: joinLines(r.s), year: r.year, cites: r.cites
      };
    });
    return out;
  }

  function num(s) { return parseInt(String(s).replace(/\D/g, ''), 10) || 0; }
  function tallest(items) { return items.reduce(function (h, i) { return Math.max(h, i.h); }, 0); }

  function sum(o) { return Object.keys(o).reduce(function (n, k) { return n + o[k]; }, 0); }

  /**
   * Satukan hasil dari beberapa PDF (mis. halaman 1 dan 2 dari daftar yang sama).
   * @param parsed [{result: parse(), date: 'YYYY-MM-DD', name}]
   */
  function combine(parsed) {
    var out = { docs: null, citedby: null, unknown: [] };
    parsed.forEach(function (p) {
      var r = p.result;
      if (!r.kind) { out.unknown.push(p.name); return; }
      var g = out[r.kind] || (out[r.kind] = { total: 0, selected: null, rows: [], facet: {}, date: '', seen: {} });
      g.total = Math.max(g.total, r.total || 0);
      if (r.selected !== null) g.selected = r.selected;
      if (sum(r.facet) > sum(g.facet)) g.facet = r.facet;
      if (p.date > g.date) g.date = p.date;
      r.rows.forEach(function (row) {
        var key = [row.n, row.title, row.authors, row.source, row.year].join('|').toLowerCase();
        if (g.seen[key]) return;
        g.seen[key] = true;
        g.rows.push(row);
      });
    });
    ['docs', 'citedby'].forEach(function (k) {
      if (!out[k]) return;
      delete out[k].seen;
      out[k].complete = out[k].total > 0 && out[k].rows.length === out[k].total;
    });
    var c = out.citedby;
    if (c) {
      c.years = null;
      if (c.complete) {
        c.years = {};
        c.rows.forEach(function (r) { if (r.year) c.years[r.year] = (c.years[r.year] || 0) + 1; });
      } else if (c.total && sum(c.facet) === c.total) {
        c.years = c.facet;   // filter Year > Individual sudah memuat jumlah per tahun
      }
    }
    return out;
  }

  return { parse: parse, combine: combine };
});
