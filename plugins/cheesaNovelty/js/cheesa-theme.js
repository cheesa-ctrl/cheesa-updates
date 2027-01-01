/* ==========================================================================
   CHEESA Theme — komponen tampilan
   1. Ikon menu utama + penanda menu aktif
   2. Kartu "Journal Issue" (cover terbitan) di kolom kiri beranda
   3. Panel tombol cepat (Submit Your Paper / Become a Reviewer / media sosial)
   4. Carousel logo indeksasi di beranda
   5. Tab Current Issue | Upcoming Issue
   6. Gambar pengganti (thumbnail) untuk kartu artikel tanpa cover
   7. Author Diversity: grafik batang bertumpuk + persentase
   Semua bagian aman dijalankan ulang (tidak membuat elemen ganda).
   ========================================================================== */
(function () {
  'use strict';
  var CFG = window.CHEESA_CFG || {};
  var D = document;
  D.documentElement.classList.add('ch-nv');

  function ready(fn) { if (D.readyState === 'loading') D.addEventListener('DOMContentLoaded', fn); else fn(); }
  function el(tag, cls, text) {
    var e = D.createElement(tag);
    if (cls) e.className = cls;
    if (text != null) e.textContent = text;
    return e;
  }
  function icon(name) { var i = el('i', 'fa ' + name); i.setAttribute('aria-hidden', 'true'); return i; }
  function base() {
    if (typeof window.chBase === 'function') return window.chBase();
    var m = location.pathname.match(/^(.*?\/index\.php\/[^\/]+)/);
    return location.origin + (m ? m[1] : '');
  }
  function safe(u) {
    try { var x = new URL(u, location.href); return /^(https?|mailto):$/.test(x.protocol) ? x.href : ''; } catch (e) { return ''; }
  }
  function isHome() {
    return D.body.classList.contains('pkp_page_index') || !!D.querySelector('.page_index_journal');
  }
  function isArticle() { return /\/article\/view\//.test(location.pathname); }
  function blockTitle(b) {
    var t = b.querySelector('.title');
    return (t ? t.textContent : '').replace(/\s+/g, ' ').trim().toLowerCase();
  }

  /* ---------- 1. Ikon menu + menu aktif ---------- */
  var NAV_ICONS = [
    [/home|beranda/i, 'fa-home'], [/regist|daftar/i, 'fa-user-plus'], [/author|penulis/i, 'fa-pencil-square-o'],
    [/current/i, 'fa-book'], [/issue|archive|arsip/i, 'fa-book'], [/editor|board|team|reviewer/i, 'fa-users'],
    [/announce|pengumuman|news/i, 'fa-bullhorn'], [/about|tentang/i, 'fa-info-circle'], [/contact|kontak/i, 'fa-envelope']
  ];
  function navIcons() {
    var here = location.href.split(/[?#]/)[0].replace(/\/$/, '');
    [].forEach.call(D.querySelectorAll('#navigationPrimary > li'), function (li) {
      var a = li.querySelector(':scope > a');
      if (!a) return;
      if (!a.querySelector('.fa, i, svg')) {
        var t = a.textContent.trim();
        for (var k = 0; k < NAV_ICONS.length; k++) {
          if (NAV_ICONS[k][0].test(t)) { a.insertBefore(icon(NAV_ICONS[k][1] + ' ch-nav-ico'), a.firstChild); break; }
        }
      }
      var hit = [].some.call(li.querySelectorAll('a[href]'), function (x) {
        var raw = (x.getAttribute('href') || '').trim();
        if (!raw || raw.charAt(0) === '#' || /^javascript:/i.test(raw)) return false;   // induk dropdown (href="#")
        return x.href.split(/[?#]/)[0].replace(/\/$/, '') === here;
      });
      if (!hit && /\/index$/.test(here) && /home|beranda/i.test(a.textContent)) hit = true;
      li.classList.toggle('ch-active', hit);
    });
  }

  /* ---------- kolom sidebar (dibuat script layout 3 kolom) ---------- */
  function columns() {
    var sb = D.querySelector('.pkp_structure_sidebar');
    return {
      sb: sb,
      left: D.querySelector('.ch-sb-left') || sb,
      right: D.querySelector('.ch-sb-right') || sb
    };
  }
  function makeBlock(cls, title) {
    var b = el('div', 'pkp_block ch-nv-block ' + cls);
    if (title) b.appendChild(el('h2', 'title', title));
    var c = el('div', 'content'); b.appendChild(c);
    return { block: b, content: c };
  }

  /* ---------- 2. Kartu "Journal Issue" (cover) ---------- */
  function coverCard() {
    if (CFG.coverCard === false) return;   // opsi tema: Kartu "Journal Issue" = Sembunyikan
    if (!isHome() || D.querySelector('.ch-cover-card, .jw-issue')) return;   // .jw-issue = widget Journal Issue sudah dipasang
    var img = D.querySelector('.current_issue .cover img, .current_issue .obj_issue_toc .cover img');
    var cols = columns();
    if (!img || !cols.left) return;
    var link = D.querySelector('.current_issue .cover a, .current_issue .heading a');
    var title = D.querySelector('.current_issue .current_issue_title') || D.querySelector('.current_issue .heading .title') ||
                D.querySelector('.current_issue .heading h2');
    var b = makeBlock('ch-cover-card ch-keep', 'Journal Issue');
    var a = el('a', 'ch-cc-img');
    a.href = link ? link.href : base() + '/issue/current';
    var im = el('img'); im.src = img.currentSrc || img.src; im.alt = 'Cover of the current issue'; im.loading = 'lazy';
    a.appendChild(im); b.content.appendChild(a);
    var t = title ? title.textContent.replace(/\s+/g, ' ').trim() : (img.getAttribute('alt') || '');
    if (t) b.content.appendChild(el('div', 'ch-cc-title', t.length > 70 ? t.slice(0, 70) + '…' : t));
    cols.left.insertBefore(b.block, cols.left.firstChild);
  }

  /* ---------- 3. Panel tombol cepat ---------- */
  var SOCIAL = {
    instagram: 'fa-instagram', whatsapp: 'fa-whatsapp', facebook: 'fa-facebook', twitter: 'fa-twitter', x: 'fa-twitter',
    youtube: 'fa-youtube-play', linkedin: 'fa-linkedin', telegram: 'fa-telegram', email: 'fa-envelope', mail: 'fa-envelope',
    tiktok: 'fa-music', website: 'fa-globe'
  };
  function quickPanel() {
    if (CFG.quick === false || D.querySelector('.ch-quick, .jw-actions') || isArticle()) return;   // .jw-actions = widget Quick Actions sudah dipasang
    var cols = columns();
    if (!cols.sb) return;
    var b = makeBlock('ch-quick ch-keep', null);
    var btns = [
      [CFG.submitUrl, 'fa-paper-plane', 'Submit Your Paper'],
      [CFG.reviewerUrl, 'fa-user-circle', 'Become a Reviewer']
    ];
    btns.forEach(function (x) {
      var u = x[0] && safe(x[0]); if (!u) return;   // kosong = tombol disembunyikan
      var a = el('a', 'ch-q-btn'); a.href = u;
      a.appendChild(icon(x[1])); a.appendChild(D.createTextNode(' ' + x[2]));
      b.content.appendChild(a);
    });
    var soc = (CFG.social || []).filter(function (s) { return s[0] && safe(s[1]); });
    if (soc.length) {
      var row = el('div', 'ch-q-social');
      soc.forEach(function (s) {
        var a = el('a'); a.href = safe(s[1]);
        if (!/^mailto:/i.test(a.href)) { a.target = '_blank'; a.rel = 'noopener'; }
        a.title = s[0]; a.setAttribute('aria-label', s[0]);
        a.appendChild(icon(SOCIAL[s[0].toLowerCase()] || 'fa-link'));
        row.appendChild(a);
      });
      b.content.appendChild(row);
    }
    if (isHome()) cols.right.insertBefore(b.block, cols.right.firstChild);
    else {
      // halaman lain: kolom kanan disembunyikan, panel ditaruh di kolom kiri setelah blok pertama
      var first = cols.left.firstElementChild;
      cols.left.insertBefore(b.block, first ? first.nextSibling : null);
    }
  }

  /* ---------- 4. Carousel logo indeksasi ---------- */
  function indexingItems() {
    var list = (CFG.indexing || []).filter(function (r) { return r[0] || r[1]; }).map(function (r) {
      return { name: r[0], img: safe(r[1]), href: safe(r[2]) };
    });
    if (list.length) return list;
    var blocks = D.querySelectorAll('.pkp_structure_sidebar .pkp_block');
    for (var i = 0; i < blocks.length; i++) {
      var t = blockTitle(blocks[i]);
      if (!/profile|index/.test(t)) continue;
      return [].map.call(blocks[i].querySelectorAll('.content a[href]'), function (a) {
        var im = a.querySelector('img');
        var name = (a.getAttribute('title') || a.textContent || (im && im.alt) || '').replace(/\s+/g, ' ').trim()
          .replace(/^.*?\bin\s+/i, '');
        return { name: name, img: im ? safe(im.getAttribute('src')) : '', href: safe(a.href) };
      }).filter(function (x) { return x.name || x.img; });
    }
    return [];
  }
  function indexingStrip() {
    if (!isHome() || D.querySelector('.ch-idx')) return;
    var items = indexingItems();
    var home = D.querySelector('.page_index_journal');
    if (!items.length || !home) return;
    var box = el('section', 'ch-idx');
    box.setAttribute('aria-label', 'Indexed and abstracted in');
    box.appendChild(el('div', 'ch-idx-h', 'Indexed & Abstracted in'));
    var vp = el('div', 'ch-idx-vp'), tr = el('div', 'ch-idx-track');
    function add(it, clone) {
      var a = el(it.href ? 'a' : 'span', 'ch-idx-item' + (it.img ? ' has-img' : ''));
      if (it.href) { a.href = it.href; a.target = '_blank'; a.rel = 'noopener'; }
      a.title = it.name;
      if (clone) { a.setAttribute('aria-hidden', 'true'); a.tabIndex = -1; }
      if (it.img) { var im = el('img'); im.src = it.img; im.alt = clone ? '' : it.name; im.loading = 'lazy'; a.appendChild(im); }
      else {
        var mark = el('span', 'ch-idx-mark', it.name.charAt(0).toUpperCase());
        a.appendChild(mark); a.appendChild(el('span', 'ch-idx-name', it.name));
      }
      tr.appendChild(a);
    }
    items.forEach(function (it) { add(it, false); });
    if (items.length > 3) items.forEach(function (it) { add(it, true); });   // salinan agar putaran mulus
    else box.classList.add('ch-idx-static');
    tr.style.setProperty('--ch-idx-dur', Math.max(20, items.length * 4) + 's');
    vp.appendChild(tr); box.appendChild(vp);
    placeIndexing(box, home);
  }
  /* Letak dipilih di dashboard: di atas informasi jurnal (selebar halaman), di bawah pengumuman, atau di bawah terbitan. */
  function placeIndexing(box, home) {
    var pos = CFG.indexPos || 'info', ann = home.querySelector('.ch-an') || home.querySelector('.cmp_announcements');
    var foot = D.querySelector('.ch-addl-full') || D.querySelector('.pkp_structure_footer_wrapper');
    if (pos === 'info' && foot) { box.classList.add('is-wide'); foot.parentNode.insertBefore(box, foot); }
    else if (pos === 'news') home.insertBefore(box, ann && ann.parentNode === home ? ann.nextSibling : home.firstChild);
    else home.appendChild(box);
  }

  /* ---------- 5. Tab Current Issue | Upcoming Issue ---------- */
  function issueTabs() {
    var cur = D.querySelector('.page_index_journal .current_issue');
    if (!cur || cur.closest('.ch-itabs')) return;
    var up = D.querySelector('.ch-upcoming');
    var box = el('div', 'ch-itabs');
    var nav = el('div', 'ch-itabs-nav'); nav.setAttribute('role', 'tablist');
    var panels = el('div', 'ch-itabs-panels');
    cur.parentNode.insertBefore(box, cur);
    box.appendChild(nav); box.appendChild(panels);
    var defs = [{ id: 'current', label: 'Current Issue', ico: 'fa-calendar-check-o', node: cur }];
    if (up && CFG.upcoming !== false) defs.push({ id: 'upcoming', label: 'Upcoming Issue', ico: 'fa-calendar', node: up });
    var btns = [];
    defs.forEach(function (d, i) {
      var b = el('button', 'ch-itab'); b.type = 'button'; b.id = 'ch-itab-' + d.id;
      b.setAttribute('role', 'tab'); b.setAttribute('aria-controls', 'ch-ipanel-' + d.id);
      b.appendChild(icon(d.ico)); b.appendChild(D.createTextNode(' ' + d.label));
      var p = el('div', 'ch-ipanel'); p.id = 'ch-ipanel-' + d.id;
      p.setAttribute('role', 'tabpanel'); p.setAttribute('aria-labelledby', b.id);
      d.node.hidden = false; p.appendChild(d.node);
      nav.appendChild(b); panels.appendChild(p); btns.push(b);
      b.addEventListener('click', function () { show(i); });
      b.addEventListener('keydown', function (e) {
        var k = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (k) { e.preventDefault(); var n = (i + k + btns.length) % btns.length; btns[n].focus(); show(n); }
      });
    });
    function show(n) {
      btns.forEach(function (b, j) {
        var on = j === n;
        b.setAttribute('aria-selected', on ? 'true' : 'false'); b.tabIndex = on ? 0 : -1;
        panels.children[j].hidden = !on;
      });
    }
    show(0);
    if (up && !up.parentNode.classList.contains('ch-ipanel')) up.parentNode.removeChild(up);
  }

  /* ---------- 6. Thumbnail pengganti pada kartu artikel ---------- */
  function thumbs() {
    [].forEach.call(D.querySelectorAll('.cmp_article_list .obj_article_summary, .ch-nv-cards .obj_article_summary'), function (card) {
      card.classList.add('ch-card');
      if (card.querySelector(':scope > .ch-thumb')) return;
      var pill = card.querySelector('.ch-pill');
      var sec = pill ? pill.textContent : (card.closest('.section') && card.closest('.section').querySelector('h2') || {}).textContent || '';
      var abbr = (sec || 'CHEESA').replace(/[^A-Za-z ]/g, ' ').trim().split(/\s+/).map(function (w) { return w.charAt(0); }).join('').slice(0, 3).toUpperCase() || 'CH';
      var a = el('a', 'ch-thumb');
      var link = card.querySelector('.title a');
      if (link) { a.href = link.href; a.tabIndex = -1; a.setAttribute('aria-hidden', 'true'); }
      a.appendChild(el('span', 'ch-thumb-t', abbr));
      var title = card.querySelector('.title');
      card.insertBefore(a, title || card.firstChild);
    });
  }

  /* ---------- 7. Author Diversity ---------- */
  var PALETTE = ['var(--nv-navy,#030271)', 'var(--nv-accent,#ed991f)', '#2f6fd6', '#c23b72', '#2a9d8f', '#8a8fa8'];
  function diversity(host) {
    var table = host.querySelector('table');
    if (!table || table.getAttribute('data-ch-dv')) return;
    table.setAttribute('data-ch-dv', '1');
    var rows = [].map.call(table.querySelectorAll('tbody tr'), function (tr) {
      var td = tr.querySelectorAll('td');
      return { tr: tr, name: td[1] ? td[1].textContent.trim() : '', n: td[2] ? parseInt(td[2].textContent, 10) || 0 : 0 };
    }).filter(function (r) { return r.name && r.n; });
    if (!rows.length) return;
    var total = rows.reduce(function (s, r) { return s + r.n; }, 0);
    var bar = el('div', 'ch-dv-bar'); bar.setAttribute('aria-hidden', 'true');
    var other = 0;
    rows.forEach(function (r, i) {
      var color = PALETTE[Math.min(i, PALETTE.length - 1)];
      if (i < PALETTE.length - 1) {
        var s = el('span'); s.style.width = (r.n / total * 100) + '%'; s.style.background = color; s.title = r.name;
        bar.appendChild(s);
      } else other += r.n;
      var nameCell = r.tr.querySelectorAll('td')[1];
      if (!nameCell.querySelector('.ch-dv-dot')) {
        var dot = el('span', 'ch-dv-dot'); dot.style.background = color;
        nameCell.insertBefore(dot, nameCell.firstChild);
        var f = window.chFlagFor && window.chFlagFor(r.name);
        if (f && /^https:\/\/flagcdn\.com\//.test(f.src)) {
          var img = el('img', 'ch-dv-flag'); img.src = f.src; img.alt = ''; img.loading = 'lazy';
          nameCell.insertBefore(img, dot.nextSibling);
        }
      }
      var pc = el('span', 'ch-dv-pct', Math.round(r.n / total * 100) + '%');
      r.tr.querySelectorAll('td')[2].appendChild(pc);
    });
    if (other) { var o = el('span'); o.style.width = (other / total * 100) + '%'; o.style.background = PALETTE[PALETTE.length - 1]; o.title = 'Other'; bar.appendChild(o); }
    table.parentNode.insertBefore(bar, table);
    var blk = host.closest('.pkp_block');
    var t = blk && blk.querySelector('.title');
    if (t) {
      var old = t.querySelector('.ch-dv-chip'); if (old) old.parentNode.removeChild(old);
      t.appendChild(el('span', 'ch-dv-chip', rows.length + (rows.length === 1 ? ' country' : ' countries')));
    }
  }
  function watchDiversity() {
    var host = D.getElementById('ch-country');
    if (!host) return;
    diversity(host);
    if (window.MutationObserver) new MutationObserver(function () { diversity(host); }).observe(host, { childList: true });
  }



  /* Ikon SVG untuk kartu artikel: tidak bergantung pada font FontAwesome / CSS lain di situs */
  var SVG_ICONS = {
    eye: 'M12 5C6.5 5 2.7 9.1 1.5 12c1.2 2.9 5 7 10.5 7s9.3-4.1 10.5-7C21.3 9.1 17.5 5 12 5zm0 11.5a4.5 4.5 0 1 1 0-9 4.5 4.5 0 0 1 0 9zm0-7a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5z',
    download: 'M11 3h2v9.2l3.3-3.3 1.4 1.4L12 16l-5.7-5.7 1.4-1.4 3.3 3.3V3zM4 18h16v2.5H4z',
    file: 'M6 2h8l5 5v15H6V2zm7 1.5V8h4.5L13 3.5zM8.5 11.5h8v1.6h-8zm0 3.5h8v1.6h-8zm0 3.5h5v1.6h-5z',
    calendar: 'M7 2h2v2h6V2h2v2h3v17H4V4h3V2zM6 9v10h12V9H6zm4.2 7.6L7.6 14l1.1-1.1 1.5 1.5 3.9-3.9 1.1 1.1-5 5z'
  };
  function svgIcon(name) {
    var ns = 'http://www.w3.org/2000/svg';
    var svg = D.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24'); svg.setAttribute('width', '14'); svg.setAttribute('height', '14');
    svg.setAttribute('aria-hidden', 'true'); svg.setAttribute('focusable', 'false'); svg.setAttribute('class', 'ch-ico');
    var path = D.createElementNS(ns, 'path');
    path.setAttribute('d', SVG_ICONS[name]); path.setAttribute('fill', 'currentColor'); path.setAttribute('fill-rule', 'evenodd');
    svg.appendChild(path);
    return svg;
  }

  /* ---------- 8. Kartu artikel: negara & statistik dari server ---------- */
  function richCards() {
    var needDim = false;
    [].forEach.call(D.querySelectorAll('.obj_article_summary'), function (card) {
      var src = card.querySelector('script.ch-sum-data');
      if (!src || card.classList.contains('ch-rich')) return;
      var d; try { d = JSON.parse(src.textContent); } catch (e) { return; }
      card.classList.add('ch-rich');
      card.setAttribute('data-ch-filled', '1'); card.setAttribute('data-ch-queued', '1');
      var title = card.querySelector('.title');
      var pages = card.querySelector('.pages');
      if (d.authors && d.authors.length) {
        var list = el('div', 'ch-au-list');
        d.authors.forEach(function (a) {
          var row = el('div', 'ch-au-row');
          row.appendChild(el('b', null, a.name));
          var place = [a.aff, a.country].filter(Boolean).join(', ');
          if (place) row.appendChild(D.createTextNode(', ' + place));
          if (a.cc && /^[A-Z]{2}$/.test(a.cc)) {
            var f = el('img', 'ch-cflag'); f.src = 'https://flagcdn.com/w40/' + a.cc.toLowerCase() + '.png';
            f.alt = a.country || a.cc; f.title = a.country || a.cc; f.loading = 'lazy'; row.appendChild(f);
          }
          if (a.orcid && safe(a.orcid)) row.appendChild(orcidLink(safe(a.orcid), a.name));
          list.appendChild(row);
        });
        card.insertBefore(list, title ? title.nextSibling : card.firstChild);
      }
      var st = el('div', 'ch-cstats');
      function item(ico, label, val) { var x = el('span'); x.appendChild(svgIcon(ico)); x.appendChild(D.createTextNode(' ' + label + ' ')); x.appendChild(el('b', null, String(val))); st.appendChild(x); }
      item('eye', 'Views', d.views || 0);
      item('download', 'Downloads', d.downloads || 0);
      // badge sitasi resmi Dimensions (gaya kotak kecil seperti BCREC), di kanan Downloads
      if (d.doi && CFG.cardCitations !== false) {
        var dw = el('span', 'ch-cdim');
        var db = el('span', '__dimensions_badge_embed__');
        db.setAttribute('data-doi', d.doi); db.setAttribute('data-style', 'small_rectangle'); db.setAttribute('data-legend', 'never');
        dw.appendChild(db); st.appendChild(dw);
        needDim = true;
      }
      // Pages tampil di samping label seksi (baris paling atas kartu); bila tidak ada seksi, tetap di deretan statistik
      var pg = pages && pages.textContent.trim();
      var secH = card.closest('.section') && card.closest('.section').querySelector(':scope > h2');
      var secName = secH ? secH.textContent.replace(/\s+/g, ' ').trim() : '';
      var oldPill = card.querySelector(':scope > .ch-pill');
      if (!secName && oldPill) secName = oldPill.textContent.trim();
      if (secName && !card.querySelector(':scope > .ch-card-top')) {
        var top = el('div', 'ch-card-top');
        top.appendChild(el('span', 'ch-sec-badge', secName));
        if (pg) { var pb = el('span', 'ch-pages-badge'); pb.appendChild(svgIcon('file')); pb.appendChild(D.createTextNode(' Pages ')); pb.appendChild(el('b', null, pg)); top.appendChild(pb); }
        card.insertBefore(top, title || card.firstChild);
        card.classList.add('ch-has-top');
      } else if (pg) item('file', 'Pages', pg);
      if (d.date) item('calendar', 'Published', d.date);
      if (d.doi) {
        var a = el('a', 'ch-cdoi'); a.href = 'https://doi.org/' + d.doi; a.target = '_blank'; a.rel = 'noopener';
        a.appendChild(el('span', 'ch-doi-ico', 'doi')); a.appendChild(D.createTextNode(' ' + d.doi)); st.appendChild(a);
      }
      var gl = card.querySelector('.galleys_links');
      card.insertBefore(st, gl || null);
    });
    if (needDim) { loadDimensions(); setTimeout(dimFallback, 5000); }
  }

  /* Bila badge resmi Dimensions tidak muncul (skrip terblokir / DOI belum dikenal badge), tampilkan kotak
     "Citations | N" dengan angka dari API metrik Dimensions — sama seperti Citations di Article Info. */
  function dimFallback() {
    [].forEach.call(D.querySelectorAll('.ch-cdim'), function (w) {
      if (w.querySelector('.ch-cite-box')) return;
      var b = w.querySelector('.__dimensions_badge_embed__');
      // badge resmi sudah tampil: Dimensions mengisi elemen embed (atau menambah elemen lain di wadah)
      if ((b && (b.children.length || b.textContent.trim())) || w.children.length > 1 || w.querySelector('a, img, svg, iframe')) return;
      var doi = b && b.getAttribute('data-doi');
      if (!doi) return;
      var box = el('a', 'ch-cite-box');
      box.href = 'https://badge.dimensions.ai/details/doi/' + encodeURIComponent(doi); box.target = '_blank'; box.rel = 'noopener';
      box.title = 'Citations in Dimensions';
      box.appendChild(el('span', 'ch-cite-l', 'Citations'));
      var n = el('span', 'ch-cite-n', '…'); box.appendChild(n);
      w.appendChild(box);
      fetch('https://metrics-api.dimensions.ai/doi/' + encodeURIComponent(doi))
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { n.textContent = j && typeof j.times_cited === 'number' ? String(j.times_cited) : '0'; })
        .catch(function () { n.textContent = '0'; });
    });
  }

  /* muat badge.js Dimensions sekali; bila sudah ada, minta Dimensions memproses badge baru */
  function loadDimensions() {
    if (!D.querySelector('script[src*="badge.dimensions.ai"]')) {
      var sc = el('script'); sc.async = true; sc.src = 'https://badge.dimensions.ai/badge.js'; D.head.appendChild(sc);
    } else if (window.__dimensions_embed && window.__dimensions_embed.addBadges) {
      window.__dimensions_embed.addBadges();
    }
  }

  /* ---------- 9. Pencarian: selalu menuju halaman search OJS ---------- */
  function fixSearch() {
    var action = CFG.searchUrl || (function () { var a = D.querySelector('.pkp_navigation_search_wrapper a[href]'); return a ? a.href : base() + '/search/search'; })();
    var forms = D.querySelectorAll('form.ch-search');
    if (!forms.length) {
      var right = D.querySelector('.ch-nav-right') || D.querySelector('.pkp_navigation_primary_row');
      if (!right) return;
      var f = el('form', 'ch-search'); f.setAttribute('role', 'search');
      var inp = el('input'); inp.type = 'search'; inp.name = 'query'; inp.placeholder = 'Search articles…'; inp.setAttribute('aria-label', 'Search articles');
      var b = el('button'); b.type = 'submit'; b.appendChild(icon('fa-search')); b.appendChild(el('span', null, 'Search'));
      f.appendChild(inp); f.appendChild(b); right.appendChild(f);
      if (right.classList.contains('ch-nav-right')) right.classList.add('ch-has-form');
      forms = [f];
    }
    [].forEach.call(forms, function (f) {
      if (f.getAttribute('data-ch-fixed')) return;
      f.setAttribute('data-ch-fixed', '1');
      f.method = 'get'; f.action = action;
      var inp = f.querySelector('input'); if (inp) inp.name = 'query';
      if (!f.querySelector('button')) { var bb = el('button'); bb.type = 'submit'; bb.appendChild(icon('fa-search')); bb.appendChild(el('span', null, 'Search')); f.appendChild(bb); }
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        var q = inp ? inp.value.trim() : '';
        location.href = action + (action.indexOf('?') > -1 ? '&' : '?') + 'query=' + encodeURIComponent(q);
      });
    });
  }

  /* ---------- 10. Menu Login / pengguna di kanan atas header (di samping ISSN) ----------
     Tautan dibuat dari data server (CFG.user), jadi selalu tampil walau menu pengguna bawaan OJS tersembunyi. */
  /* Tautan dari menu pengguna OJS (Settings > Website > Setup > Navigation Menus > User Navigation Menu),
     supaya perubahan di menu itu (mis. Register ke URL lain, item tambahan) ikut tampil. */
  function ojsUserLinks(loggedIn) {
    var nav = D.getElementById('navigationUser') || D.querySelector('.pkp_navigation_user');
    if (!nav) return null;
    var out = [];
    function item(a) {
      var t = (a.textContent || '').replace(/\s+/g, ' ').trim();
      var h = a.getAttribute('href') || '';
      return t ? [t.replace(/\s*\d+\s*$/, '') || t, /^javascript:/i.test(h) ? '' : a.href] : null;
    }
    try {
      if (loggedIn) {
        nav.querySelectorAll('li ul a').forEach(function (a) { var x = item(a); if (x && x[1]) out.push(x); });
      } else {
        // item utama + sub-item (mis. Register > Author, Editor/Reviewer) dari User Navigation Menu
        nav.querySelectorAll(':scope > li').forEach(function (li) {
          var a = li.querySelector(':scope > a'); if (!a) return;
          var x = item(a); if (!x) return;
          var kids = [];
          li.querySelectorAll(':scope > ul a').forEach(function (c) { var k = item(c); if (k && k[1]) kids.push(k); });
          if (kids.length) x[2] = kids;
          if (x[1] || kids.length) out.push(x);
        });
      }
    } catch (e) { return null; }
    return out.length ? out : null;
  }
  function userIcon(text, href) {
    var s = (text + ' ' + href).toLowerCase();
    if (/logout|sign ?out|signout|keluar/.test(s)) return 'fa-sign-out';
    if (/login|sign ?in|masuk/.test(s)) return 'fa-sign-in';
    var t = String(text).toLowerCase();
    if (/review|editor/.test(t)) return 'fa-users';
    if (/author|penulis/.test(t)) return 'fa-pencil-square-o';
    if (/regist|daftar|auth-reg|sign ?up/.test(s)) return 'fa-user-plus';
    if (/dashboard|submissions/.test(s)) return 'fa-tachometer';
    if (/profile|profil/.test(s)) return 'fa-id-card-o';
    if (/admin/.test(s)) return 'fa-cogs';
    return 'fa-angle-right';
  }

  /* daftar turun untuk tombol pengguna: klik untuk buka/tutup, Esc / klik di luar untuk menutup */
  function userDrop(li, btn, links) {
    var sub = el('ul', 'ch-user-sub'); sub.hidden = true;
    links.forEach(function (l) {
      var a = el('a'); a.href = l[1]; a.appendChild(icon(userIcon(l[0], l[1]))); a.appendChild(D.createTextNode(' ' + l[0]));
      var x = el('li'); x.appendChild(a); sub.appendChild(x);
    });
    function set(open) { sub.hidden = !open; btn.setAttribute('aria-expanded', open ? 'true' : 'false'); li.classList.toggle('is-open', open); }
    var hoverAt = 0;
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      if (!sub.hidden && Date.now() - hoverAt < 600) return;   // baru dibuka oleh hover: klik jangan menutupnya
      set(sub.hidden);
    });
    D.addEventListener('click', function (e) { if (!li.contains(e.target)) set(false); });
    D.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
    if (window.matchMedia && window.matchMedia('(hover: hover) and (min-width: 992px)').matches) {
      var t; li.addEventListener('mouseenter', function () { clearTimeout(t); if (sub.hidden) { hoverAt = Date.now(); set(true); } });
      li.addEventListener('mouseleave', function () { t = setTimeout(function () { set(false); }, 220); });
    }
    return sub;
  }

  function userBar() {
    var head = D.getElementById('headerNavigationContainer') || D.querySelector('.pkp_structure_head');
    if (!head || D.querySelector('.ch-userbar')) return;
    var u = CFG.user;
    if (u) {
      var fromMenu = ojsUserLinks(!!u.name);
      if (fromMenu) u = { name: u.name, links: fromMenu };
      // Tombol Register dari pengaturan tema (Appearance > Theme), bila menu OJS belum punya item Register
      if (!u.name && CFG.regMenu) {
        var isReg = function (l) { return /regist|daftar|auth-reg|sign ?up/i.test(l[0] + ' ' + l[1]); };
        var links = (u.links || []).filter(function (l) { return !(isReg(l) && !l[2] && /\/user\/register\b/.test(l[1])); }); // buang Register bawaan OJS (pendaftaran ditutup)
        if (!links.some(isReg)) links.unshift(CFG.regMenu);
        u = { name: '', links: links };
      }
    }
    var bar = el('div', 'ch-userbar');
    if (u && u.links && u.links.length) {
      var ul = el('ul', 'ch-user-menu');
      if (u.name) {
        // sudah login: tombol nama pengguna + daftar tautan
        var li = el('li', 'ch-user-drop');
        var btn = el('button', 'ch-user-btn'); btn.type = 'button'; btn.setAttribute('aria-expanded', 'false'); btn.setAttribute('aria-haspopup', 'true');
        btn.appendChild(icon('fa-user-circle')); btn.appendChild(D.createTextNode(' ' + u.name + ' ')); btn.appendChild(icon('fa-caret-down'));
        li.appendChild(btn); li.appendChild(userDrop(li, btn, u.links)); ul.appendChild(li);
      } else {
        u.links.forEach(function (l) {
          if (l[2] && l[2].length) {
            var g = el('li', 'ch-user-drop ch-user-group');
            var gb = el('button', 'ch-user-grp'); gb.type = 'button'; gb.setAttribute('aria-expanded', 'false'); gb.setAttribute('aria-haspopup', 'true');
            gb.appendChild(icon(userIcon(l[0], l[1]))); gb.appendChild(D.createTextNode(' ' + l[0] + ' ')); gb.appendChild(icon('fa-caret-down'));
            g.appendChild(gb); g.appendChild(userDrop(g, gb, l[2])); ul.appendChild(g);
            return;
          }
          var ic = userIcon(l[0], l[1]);
          var li2 = el('li'), a = el('a', ic === 'fa-sign-in' ? 'ch-user-login' : 'ch-user-reg');
          a.href = l[1]; a.appendChild(icon(ic)); a.appendChild(D.createTextNode(' ' + l[0]));
          li2.appendChild(a); ul.appendChild(li2);
        });
      }
      bar.appendChild(ul);
      D.body.classList.add('ch-has-userbar');   // menu pengguna bawaan disembunyikan agar tidak dobel
    } else {
      // cadangan: pindahkan menu pengguna bawaan OJS
      var user = D.getElementById('navigationUserWrapper') || D.querySelector('.pkp_navigation_user_wrapper');
      if (!user) return;
      bar.appendChild(user);
    }
    var issn = head.querySelector('.ch-issn');
    if (issn) { issn.appendChild(bar); topOfHeader(issn); }
    else { bar.classList.add('ch-userbar-solo'); head.insertBefore(bar, head.firstChild); }
    placeUserBar();
    if (window.matchMedia) {
      var mq = window.matchMedia('(min-width: 992px)');
      if (mq.addEventListener) mq.addEventListener('change', placeUserBar); else if (mq.addListener) mq.addListener(placeUserBar);
    }
  }
  /* di HP baris ISSN + Login tampil sebagai bilah tipis paling atas header */
  function topOfHeader(node) {
    var head = D.getElementById('headerNavigationContainer') || D.querySelector('.pkp_structure_head');
    if (head && node && head.firstElementChild !== node) head.insertBefore(node, head.firstChild);
  }
  /* baris ISSN bisa dibuat belakangan oleh script lain: pindahkan tombol ke sana */
  /* Layar lebar: tombol Login/pengguna di bar menu, sebelah kiri Home.
     HP/tablet: di bilah atas header (menu utama tersembunyi di balik tombol hamburger). */
  function placeUserBar() {
    var bar = D.querySelector('.ch-userbar');
    if (!bar) return;
    var wide = !window.matchMedia || window.matchMedia('(min-width: 992px)').matches;
    var left = D.querySelector('.ch-nav-left');
    var issn = D.querySelector('.ch-issn');
    if (wide && left) {
      if (bar.parentNode !== left) { left.appendChild(bar); }
      bar.classList.remove('ch-userbar-solo'); bar.classList.add('ch-userbar-nav');
    } else {
      bar.classList.remove('ch-userbar-nav');
      if (issn) { if (bar.parentNode !== issn) issn.appendChild(bar); bar.classList.remove('ch-userbar-solo'); topOfHeader(issn); }
      else { var head = D.getElementById('headerNavigationContainer') || D.querySelector('.pkp_structure_head'); if (head && bar.parentNode !== head) { bar.classList.add('ch-userbar-solo'); head.insertBefore(bar, head.firstChild); } }
    }
  }

  /* ---------- 11. Pengumuman beranda (isi & tampilannya dari templates/announcements.tpl) ---------- */
  function announcements() {
    var box = D.querySelector('.page_index_journal > .ch-an'); if (!box || box.classList.contains('ch-placed')) return;
    box.classList.add('ch-placed');
    var top = D.querySelectorAll('.page_index_journal > .homepage_image, .page_index_journal > .homepage_about');
    if (top.length) { top = top[top.length - 1]; top.parentNode.insertBefore(box, top.nextSibling); }
    var tr = box.querySelector('.ch-an-tr'); if (!tr) return;
    var vp = tr.parentNode, items = [].slice.call(tr.children), n = items.length, i = 0, timer = null, x0 = null;
    if (n < 2) return;
    var auto = box.hasAttribute('data-auto') && !(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches);
    function mk(cls, txt, label, fn) { var b = el('button', cls, txt); b.type = 'button'; b.setAttribute('aria-label', label); b.addEventListener('click', fn); return b; }
    var dots = el('div', 'ch-an-dots');
    items.forEach(function (x, k) { dots.appendChild(mk('ch-an-dot', '', 'Go to announcement ' + (k + 1), function () { go(k); start(); })); });
    function go(k) {
      i = (k + n) % n; tr.style.transform = 'translateX(' + (-100 * i) + '%)';
      items.forEach(function (x, j) { x.style.visibility = j === i ? '' : 'hidden'; dots.children[j].setAttribute('aria-current', j === i ? 'true' : 'false'); });
    }
    function stop() { clearInterval(timer); }
    function start() { stop(); if (auto) timer = setInterval(function () { go(i + 1); }, 12000); }
    var bar = el('div', 'ch-an-bar');
    bar.appendChild(mk('ch-an-btn', '\u2039', 'Previous announcement', function () { go(i - 1); start(); }));
    bar.appendChild(dots);
    bar.appendChild(mk('ch-an-btn', '\u203a', 'Next announcement', function () { go(i + 1); start(); }));
    vp.appendChild(bar); box.setAttribute('aria-roledescription', 'carousel');
    vp.addEventListener('mouseenter', stop); vp.addEventListener('mouseleave', start);
    vp.addEventListener('focusin', stop); vp.addEventListener('focusout', start);
    vp.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; stop(); }, { passive: true });
    vp.addEventListener('touchend', function (e) { var d = x0 === null ? 0 : e.changedTouches[0].clientX - x0; x0 = null; if (Math.abs(d) > 40) go(d < 0 ? i + 1 : i - 1); start(); });
    go(0); start();
  }

  /* Letak Editorial Pick dipilih di dashboard. 'index' mengikuti tempat strip indexing, tepat di atasnya. */
  function placePicks() {
    var box = D.querySelector('.ch-pick'), home = D.querySelector('.page_index_journal'); if (!box || !home) return;
    var pos = CFG.pickPos || 'index', idx = D.querySelector('.ch-idx'), ann = home.querySelector('.ch-an') || home.querySelector('.cmp_announcements');
    var foot = D.querySelector('.ch-addl-full') || D.querySelector('.pkp_structure_footer_wrapper');
    if (pos === 'index' && idx) { box.classList.toggle('is-wide', idx.classList.contains('is-wide')); idx.parentNode.insertBefore(box, idx); }
    else if ((pos === 'index' || pos === 'info') && foot) { box.classList.add('is-wide'); foot.parentNode.insertBefore(box, foot); }
    else if (pos === 'news') home.insertBefore(box, ann && ann.parentNode === home ? ann.nextSibling : home.firstChild);
    else home.appendChild(box);
  }

  /* ---------- 11b. Editorial Pick dan saringan /rankings ---------- */
  function articleLists() {
    var f = D.querySelector('.ch-ak-form');
    if (f) { D.documentElement.classList.add('ch-js'); f.addEventListener('change', function () { f.submit(); }); }
    var box = D.querySelector('.ch-pick:not(.is-grid)'), l = box && box.querySelector('.ch-pick-l');
    if (!l || box.querySelector('.ch-pick-b')) return;
    var nav = el('div', 'ch-pick-b');
    function mk(t, label, d) { var b = el('button', null, t); b.type = 'button'; b.setAttribute('aria-label', label); b.addEventListener('click', function () { l.scrollBy({ left: d * (l.firstElementChild.offsetWidth + 14), behavior: 'smooth' }); }); nav.appendChild(b); return b; }
    var a = mk('\u2039', 'Previous articles', -1), z = mk('\u203a', 'Next articles', 1);
    function upd() { a.disabled = l.scrollLeft < 4; z.disabled = l.scrollLeft + l.clientWidth > l.scrollWidth - 4; nav.style.visibility = a.disabled && z.disabled ? 'hidden' : ''; }
    l.addEventListener('scroll', upd, { passive: true }); window.addEventListener('resize', upd); box.querySelector('.ch-pick-h').appendChild(nav); upd();
  }

  /* ---------- 12. Published Volumes menggantikan Journal Archive ---------- */
  function archiveDedupe() {
    var vol = D.querySelector('.jw-volumes');
    if (!vol) return;
    [].forEach.call(D.querySelectorAll('#ch-archive'), function (a) {
      var blk = a.closest('.pkp_block') || a;
      if (blk.contains(vol)) return;
      if (blk.parentNode && blk.parentNode === vol.parentNode) blk.parentNode.removeChild(blk);
      else if (blk.parentNode) { blk.parentNode.replaceChild(vol, blk); }   // widget mengambil posisi Journal Archive
    });
    vol.classList.add('ch-keep');
  }

  /* ---------- 13. Blok sidebar kiri per halaman (opsi tema) ---------- */
  function blockKey(b) {
    var k = [];
    if (b.matches('.ch-art-info')) k.push('article info');
    if (b.matches('.ch-quick, .jw-actions')) k.push('actions');
    if (b.matches('.jw-volumes') || b.querySelector('#ch-archive, .ch-ar')) k.push('published volumes', 'journal archive');
    if (b.querySelector('a[href$="/focusscope"]')) k.push('additional information');
    if (b.querySelector('#ch-country, .ch-cs') || b.matches('.jw-diversity')) k.push('diversity of authors', 'author diversity');
    var t = b.querySelector(':scope > .title, :scope > h2');
    if (t) k.push(t.textContent.replace(/\s+/g, ' ').trim().toLowerCase());
    return k.join(' | ');
  }
  function pagePath() {
    var b = (CFG.base || '').replace(/\/index\/?$/, '');
    var p = location.href.split(/[?#]/)[0];
    if (b && p.indexOf(b) === 0) p = p.slice(b.length);
    else { var m = location.pathname.match(/\/index\.php\/[^\/]+\/(.*)$/); p = m ? m[1] : ''; }
    return p.replace(/^\/+|\/+$/g, '').toLowerCase();
  }
  function sidebarRules() {
    var rules = CFG.sidebarPages || [];
    if (!rules.length || isHome()) return;
    var left = D.querySelector('.ch-sb-left'), right = D.querySelector('.ch-sb-right');
    if (!left || !right) return;
    var path = pagePath(), best = null, bestLen = -1;
    rules.forEach(function (r) {
      r[0].forEach(function (pg) {
        var ok = pg === '*' || path === pg || path.indexOf(pg + '/') === 0;
        var len = pg === '*' ? 0 : pg.length;
        if (ok && len > bestLen) { best = r[1]; bestLen = len; }
      });
    });
    if (!best) return;
    var pool = [].slice.call(left.children).concat([].slice.call(right.children));
    var used = [];
    best.forEach(function (name) {
      for (var i = 0; i < pool.length; i++) {
        if (used.indexOf(pool[i]) > -1) continue;
        if (blockKey(pool[i]).indexOf(name) > -1) { used.push(pool[i]); break; }
      }
    });
    pool.forEach(function (b) { if (used.indexOf(b) < 0) { b.classList.remove('ch-keep'); right.appendChild(b); } });
    used.forEach(function (b) { b.classList.add('ch-keep'); left.appendChild(b); });
    D.body.classList.add('ch-sb-ruled');
  }

  /* ---------- 14. Halaman artikel: kepala (hero) modern ---------- */
  function metaVal(label) {
    var out = '';
    [].forEach.call(D.querySelectorAll('.ch-meta .ch-meta-item'), function (it) {
      var l = it.querySelector('.ch-meta-label'), v = it.querySelector('.ch-meta-val');
      if (l && v && l.textContent.trim().toLowerCase() === label) out = v.textContent.replace(/\s+/g, ' ').trim();
    });
    return out;
  }

  /* data penulis & DOI dari server (metadata OJS), bukan dari Author Biographies */
  function articleData() {
    if (articleData.d !== undefined) return articleData.d;
    var d = null;
    try { var j = D.getElementById('ch-article-data'); if (j) d = JSON.parse(j.textContent); } catch (e) {}
    articleData.d = d;
    return d;
  }
  function articleDoi() {
    var d = articleData();
    var doi = (d && d.doi) || '';
    if (!doi) { var m = D.querySelector('meta[name="citation_doi"]'); if (m) doi = m.getAttribute('content') || ''; }
    if (!doi) doi = metaVal('doi');
    return doi.replace(/^https?:\/\/(dx\.)?doi\.org\//i, '').trim();
  }
  function orcidLink(url, name) {
    var o = el('a', 'ch-orcid'); o.href = url; o.target = '_blank'; o.rel = 'noopener';
    o.title = 'ORCID: ' + url.replace(/^https?:\/\/(www\.)?orcid\.org\//, ''); o.setAttribute('aria-label', 'ORCID iD ' + name);
    var im = el('img'); im.src = 'https://orcid.org/assets/vectors/orcid.logo.icon.svg'; im.alt = 'ORCID iD'; im.width = 16; im.height = 16;
    im.onerror = function () { o.textContent = 'iD'; o.classList.add('ch-orcid-txt'); };
    o.appendChild(im); return o;
  }
  function flagImg(cc, name) {
    var f = el('img', 'ch-cflag'); f.src = 'https://flagcdn.com/w40/' + cc.toLowerCase() + '.png';
    f.alt = name || cc; f.title = name || cc; f.loading = 'lazy'; return f;
  }

  /* Article Info: Views, Downloads (statistik OJS) dan sitasi Dimensions */
  function metaCell(cls, ico, label, valNode) {
    var c = el('div', 'ch-meta-item ' + cls); c.appendChild(icon(ico));
    var b = el('div'); b.appendChild(el('span', 'ch-meta-label', label));
    var v = el('span', 'ch-meta-val'); v.appendChild(valNode); b.appendChild(v); c.appendChild(b);
    return c;
  }
  function articleMetrics(d) {
    var meta = D.querySelector('.ch-meta');
    if (!meta || meta.querySelector('.ch-meta-stats')) return;
    var row = el('div', 'ch-meta-stats');
    row.appendChild(metaCell('ch-m-views', 'fa-eye', 'Views', D.createTextNode(String(d.views || 0))));
    row.appendChild(metaCell('ch-m-dl', 'fa-download', 'Downloads', D.createTextNode(String(d.downloads || 0))));
    var doi = articleDoi();
    if (doi) {
      var link = el('a', 'ch-dim-link', '…');
      link.href = 'https://badge.dimensions.ai/details/doi/' + encodeURIComponent(doi); link.target = '_blank'; link.rel = 'noopener';
      link.title = 'Citations in Dimensions';
      row.appendChild(metaCell('ch-m-cite', 'fa-quote-right', 'Citations (Dimensions)', link));
      fetch('https://metrics-api.dimensions.ai/doi/' + encodeURIComponent(doi))
        .then(function (r) { return r.ok ? r.json() : null; })
        .then(function (j) { link.textContent = j && typeof j.times_cited === 'number' ? String(j.times_cited) : '0'; })
        .catch(function () {
          // cadangan: badge resmi Dimensions
          link.textContent = '';
          var sp = el('span', '__dimensions_badge_embed__'); sp.setAttribute('data-doi', doi); sp.setAttribute('data-style', 'small_rectangle');
          link.appendChild(sp);
          if (!D.querySelector('script[src*="badge.dimensions.ai"]')) { var sc = el('script'); sc.async = true; sc.src = 'https://badge.dimensions.ai/badge.js'; D.head.appendChild(sc); }
          else if (window.__dimensions_embed && window.__dimensions_embed.addBadges) window.__dimensions_embed.addBadges();
        });
    }
    meta.appendChild(row);
  }

  function articleAuthors(head) {
    var d = articleData();
    if (!d || !d.authors || !d.authors.length || head.getAttribute('data-ch-au')) return;
    head.setAttribute('data-ch-au', '1');
    var line = head.querySelector('.ch-authors'), affList = head.querySelector('.ch-affs');
    // email korespondensi yang sudah ditemukan script lama dipertahankan (dicocokkan lewat nama)
    var mails = {};
    if (line) [].forEach.call(line.querySelectorAll('.ch-au'), function (au) {
      var n = au.querySelector('.ch-au-name'), m = au.querySelector('.ch-au-mail');
      if (n && m) mails[n.textContent.trim().toLowerCase()] = m;
    });
    var affs = [];
    d.authors.forEach(function (a) {
      var key = [a.aff, a.country].filter(Boolean).join(', ');
      a._k = 0;
      if (key) { var i = affs.map(function (x) { return x.key; }).indexOf(key); if (i < 0) { affs.push({ key: key, cc: a.cc, country: a.country }); i = affs.length - 1; } a._k = i + 1; }
    });
    var multi = affs.length > 1;
    if (!line) { line = el('div', 'ch-authors'); head.insertBefore(line, head.firstChild); }
    line.innerHTML = '';
    d.authors.forEach(function (a, i) {
      var s = el('span', 'ch-au'); s.appendChild(el('span', 'ch-au-name', a.name));
      if (multi && a._k) s.appendChild(el('sup', null, String(a._k)));
      var m = mails[a.name.trim().toLowerCase()];
      if (a.corr) {
        // penanda penulis korespondensi (Primary Contact)
        var cm = el(a.email ? 'a' : 'span', 'ch-corr-mark');
        if (a.email) cm.href = 'mailto:' + a.email;
        cm.title = 'Corresponding author' + (a.email ? ': ' + a.email : '');
        cm.setAttribute('aria-label', cm.title);
        cm.appendChild(icon('fa-envelope'));
        s.appendChild(cm);
      } else if (m) s.appendChild(m);
      if (a.cc && /^[A-Z]{2}$/.test(a.cc)) s.appendChild(flagImg(a.cc, a.country));
      if (a.orcid && safe(a.orcid)) s.appendChild(orcidLink(safe(a.orcid), a.name));
      line.appendChild(s);
      if (i < d.authors.length - 1) line.appendChild(D.createTextNode(', '));
    });
    if (affs.length) {
      if (!affList) { affList = el('ol', 'ch-affs'); line.parentNode.insertBefore(affList, line.nextSibling); }
      affList.innerHTML = '';
      affs.forEach(function (x, i) {
        var li = el('li');
        if (multi) li.appendChild(el('b', null, String(i + 1)));
        var t = el('span', 'ch-aff-t', x.key); li.appendChild(t);
        if (x.cc && /^[A-Z]{2}$/.test(x.cc)) li.appendChild(flagImg(x.cc, x.country));
        affList.appendChild(li);
      });
    }
    // cukup ikon email di samping nama; baris "Corresponding author: ..." tidak ditampilkan
    var oldNote = head.querySelector('.ch-corr-note'); if (oldNote) oldNote.parentNode.removeChild(oldNote);
    articleMetrics(d);
    // DOI juga di panel Article Info bila belum ada
    var doi = articleDoi(), meta = D.querySelector('.ch-meta');
    if (doi && meta && !metaVal('doi')) {
      var c = el('div', 'ch-meta-item ch-meta-doi'); c.appendChild(icon('fa-link'));
      var b = el('div'); b.appendChild(el('span', 'ch-meta-label', 'DOI'));
      var v = el('span', 'ch-meta-val'), a = el('a', null, doi); a.href = 'https://doi.org/' + doi; a.target = '_blank'; a.rel = 'noopener';
      v.appendChild(a); b.appendChild(v); c.appendChild(b); meta.appendChild(c);
    }
  }


  /* tanggal proses, editor, hak cipta & lisensi di bawah kepala artikel */
  var CC_NAMES = { 'by': 'Attribution', 'by-sa': 'Attribution-ShareAlike', 'by-nd': 'Attribution-NoDerivatives', 'by-nc': 'Attribution-NonCommercial',
    'by-nc-sa': 'Attribution-NonCommercial-ShareAlike', 'by-nc-nd': 'Attribution-NonCommercial-NoDerivatives' };
  function licenseName(url) {
    var m = String(url || '').match(/creativecommons\.org\/licenses\/([a-z\-]+)\/(\d\.\d)/i);
    return m && CC_NAMES[m[1].toLowerCase()] ? 'Creative Commons ' + CC_NAMES[m[1].toLowerCase()] + ' ' + m[2] + ' International License' : '';
  }
  function articleFacts(hero) {
    var d = articleData(), f = d && d.facts;
    if (!f || D.querySelector('.ch-art-facts')) return;
    var box = el('section', 'ch-art-facts'); box.setAttribute('aria-label', 'Article history and license');
    var steps = [['Received', f.received], ['Revised', f.revised], ['Accepted', f.accepted], ['Available online', f.online],
                 ['Published', f.published]].filter(function (x) { return x[1]; });
    if (steps.length) {
      var tl = el('ol', 'ch-tl');
      steps.forEach(function (x) { var li = el('li'); li.appendChild(el('span', 'ch-tl-l', x[0])); li.appendChild(el('b', null, x[1])); tl.appendChild(li); });
      var r1 = el('div', 'ch-fact ch-fact-dates'); r1.appendChild(icon('fa-clock-o')); r1.appendChild(tl); box.appendChild(r1);
    }
    if (f.editors && f.editors.length) {
      var r2 = el('div', 'ch-fact'); r2.appendChild(icon('fa-user-circle-o'));
      var p2 = el('p'); p2.appendChild(el('span', 'ch-fact-l', 'Editor' + (f.editors.length > 1 ? 's' : '') + ': ')); p2.appendChild(D.createTextNode(f.editors.join(', ')));
      r2.appendChild(p2); box.appendChild(r2);
    }
    if (f.copyrightHolder || f.licenseUrl) {
      var r3 = el('div', 'ch-fact'); r3.appendChild(icon('fa-unlock-alt'));
      var p3 = el('p');
      if (f.copyrightHolder) p3.appendChild(D.createTextNode('Copyright © ' + (f.copyrightYear ? f.copyrightYear + ' ' : '') + f.copyrightHolder));
      var lic = safe(f.licenseUrl);
      if (lic) {
        if (f.copyrightHolder) p3.appendChild(el('br'));
        p3.appendChild(D.createTextNode('This work is licensed under a '));
        var la = el('a', null, licenseName(lic) || lic); la.href = lic; la.target = '_blank'; la.rel = 'license noopener';
        p3.appendChild(la); p3.appendChild(D.createTextNode('.'));
        var cc = String(lic).match(/licenses\/([a-z\-]+)\/(\d\.\d)/i);
        if (cc) { var bi = el('img', 'ch-cc-badge'); bi.src = 'https://i.creativecommons.org/l/' + cc[1].toLowerCase() + '/' + cc[2] + '/88x31.png'; bi.alt = 'CC ' + cc[1].toUpperCase(); bi.loading = 'lazy'; r3.appendChild(bi); }
      }
      r3.insertBefore(p3, r3.querySelector('.ch-cc-badge'));
      box.appendChild(r3);
    }
    if (box.children.length) hero.parentNode.insertBefore(box, hero.nextSibling);
  }
  /* afiliasi lebih dari 3: tampilkan 3, sisanya dibuka lewat tombol */
  function collapseAffs(head) {
    var list = head.querySelector('.ch-affs');
    if (!list || list.children.length <= 3 || head.querySelector('.ch-affs-toggle')) return;
    list.classList.add('ch-affs-collapsed');
    var b = el('button', 'ch-affs-toggle'); b.type = 'button'; b.setAttribute('aria-expanded', 'false');
    function label() { var open = !list.classList.contains('ch-affs-collapsed'); b.textContent = open ? 'View less affiliations ▴' : 'View all affiliations (' + list.children.length + ') ▾'; b.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    b.addEventListener('click', function () { list.classList.toggle('ch-affs-collapsed'); label(); });
    label(); list.parentNode.insertBefore(b, list.nextSibling);
  }

  function articleHero() {
    var art = D.querySelector('article.obj_article_details');
    var h1 = art && art.querySelector('.page_title');
    var head = art && art.querySelector('.ch-art-head');
    if (!h1 || !head || art.querySelector('.ch-art-hero')) return;
    var hero = el('header', 'ch-art-hero');
    var kick = el('div', 'ch-hero-kick');
    var sec = metaVal('section'), iss = metaVal('issue');
    if (sec) kick.appendChild(el('span', 'ch-hero-sec', sec));
    if (iss) kick.appendChild(el('span', 'ch-hero-iss', iss));
    hero.appendChild(kick);
    var cmk = art.querySelector('.cmk-wrap');
    if (cmk && cmk.getAttribute('data-position') !== 'details') { cmk.classList.add('ch-cmk'); kick.appendChild(cmk); }
    h1.parentNode.insertBefore(hero, h1);
    hero.appendChild(h1);
    hero.appendChild(head);
    articleAuthors(head);
    var chips = el('div', 'ch-hero-chips');
    var pub = metaVal('published'), doi = articleDoi();
    /* chip Published di bawah afiliasi dihapus: tanggal terbit tampil di kotak riwayat naskah */
    if (chips.children.length) hero.appendChild(chips);
    collapseAffs(head);
    articleFacts(hero);
  }

  /* ---------- 15. Halaman statis: kepala halaman + daftar isi ---------- */
  function staticPage() {
    if (isHome() || isArticle() || D.querySelector('.ch-page-hero')) return;
    var main = D.querySelector('.pkp_structure_main');
    var page = main && main.querySelector('.page, .page_rankings');
    if (!page || page.matches('.page_issue, .page_issue_archive, .page_search, .page_announcements, .page_submissions_list, .cft-page') ||
        page.querySelector('.obj_issue_toc, .issues_archive, .cmp_article_list')) return;
    var h1 = page.querySelector(':scope > h1, :scope > .page_title, :scope > .pkp_page_title');
    if (!h1) return;
    var plain = !!page.querySelector('.ch-ak');
    if (!plain) page.classList.add('ch-static');
    var hero = el('div', 'ch-page-hero');
    var bc = page.querySelector(':scope > .cmp_breadcrumbs');
    if (bc) hero.appendChild(bc);
    page.insertBefore(hero, page.firstChild);
    hero.appendChild(h1);
    if (plain) return;
    // judul bagian: h2/h3, atau paragraf yang isinya hanya teks tebal (mis. "1. General Author Guidelines")
    var heads = [].filter.call(page.querySelectorAll('h2, h3, p'), function (n) {
      if (hero.contains(n)) return false;
      if (/^H[23]$/.test(n.tagName)) return true;
      var s = n.querySelector(':scope > strong:only-child, :scope > b:only-child');
      return !!s && s.textContent.trim() === n.textContent.trim() && n.textContent.trim().length < 90;
    });
    heads.forEach(function (n, i) { n.classList.add('ch-sec-h'); if (!n.id) n.id = 'ch-sec-' + (i + 1); });
    if (heads.length >= 3) {
      var toc = el('nav', 'ch-page-toc'); toc.setAttribute('aria-label', 'On this page');
      toc.appendChild(el('span', 'ch-toc-label', 'On this page'));
      heads.forEach(function (n) {
        var a = el('a', null, n.textContent.replace(/\s+/g, ' ').trim().replace(/^\d+[\.\)]\s*/, ''));
        a.href = '#' + n.id; toc.appendChild(a);
      });
      hero.parentNode.insertBefore(toc, hero.nextSibling);
    }
  }


  /* ---------- 16. Ikon pada submenu dropdown ---------- */
  var SUB_ICONS = [
    [/about the journal|tentang jurnal/i, 'fa-info-circle'], [/submission/i, 'fa-paper-plane'], [/privacy/i, 'fa-shield'],
    [/contact|kontak/i, 'fa-envelope'], [/editorial|editor/i, 'fa-users'], [/reviewer/i, 'fa-user-circle'],
    [/current|terkini/i, 'fa-book'], [/archive|arsip/i, 'fa-archive'], [/guideline|pedoman/i, 'fa-file-text-o'],
    [/fee|biaya/i, 'fa-money'], [/copyright|license/i, 'fa-copyright'], [/regist|author$|penulis/i, 'fa-user-plus'],
    [/credit/i, 'fa-id-badge'], [/graphical|abstract/i, 'fa-picture-o'], [/template/i, 'fa-download'],
    [/announce/i, 'fa-bullhorn'], [/statistic/i, 'fa-bar-chart'], [/policy|kebijakan/i, 'fa-gavel']
  ];
  function subIcons() {
    [].forEach.call(D.querySelectorAll('#navigationPrimary ul a'), function (a) {
      if (a.querySelector('.ch-sub-ico')) return;
      var t = a.textContent.trim(), cls = 'fa-angle-right';
      for (var k = 0; k < SUB_ICONS.length; k++) if (SUB_ICONS[k][0].test(t)) { cls = SUB_ICONS[k][1]; break; }
      var w = el('span', 'ch-sub-ico'); w.appendChild(icon(cls));
      a.insertBefore(w, a.firstChild);
      a.classList.add('ch-sub-link');
    });
  }


  /* ---------- 17. Additional Content beranda: bagian selebar halaman di atas footer ---------- */
  /* ---------- 16b. Kotak angka jurnal dari statistik OJS: menggantikan kotak lama di Additional Content ---------- */
  function figures() {
    var f = D.querySelector('.ch-figs[hidden]'), home = D.querySelector('.page_index_journal'); if (!f || !home) return;
    var addl = home.querySelector('.additional_content'), old = addl ? addl.querySelectorAll('.journal-stats-grid') : [];
    if (!addl) { addl = el('div', 'additional_content'); home.appendChild(addl); }
    if (old.length) { old[0].parentNode.insertBefore(f, old[0]); [].forEach.call(old, function (o) { o.parentNode.removeChild(o); }); } else addl.appendChild(f);
    f.hidden = false;
  }

  function addlFull() {
    if (!isHome() || D.querySelector('.ch-addl-full')) return;
    var addl = D.querySelector('.page_index_journal .additional_content');
    var foot = D.querySelector('.pkp_structure_footer_wrapper');
    if (!addl || !foot || !addl.textContent.replace(/\s+/g, '') && !addl.querySelector('img, canvas, svg, iframe, table')) return;
    var band = el('section', 'ch-addl-full'); band.setAttribute('aria-label', 'Journal highlights');
    var inner = el('div', 'ch-addl-inner');
    inner.appendChild(addl); band.appendChild(inner);
    foot.parentNode.insertBefore(band, foot);
    // grafik yang digambar script perlu menyesuaikan lebar baru
    setTimeout(function () { try { window.dispatchEvent(new Event('resize')); } catch (e) {} }, 50);
  }

  /* ---------- 18. Dewan editor di beranda + tombol dashboard ---------- */
  function homeBoard() {
    var b = D.querySelector('.ch-board-home'), home = D.querySelector('.page_index_journal');
    if (!b || !home || b.classList.contains('ch-placed')) return;
    b.classList.add('ch-placed');
    var tabs = home.querySelector('.ch-itabs') || home.querySelector('.current_issue');
    if (tabs) tabs.parentNode.insertBefore(b, tabs.nextSibling); else home.appendChild(b);
  }
  function dashButton() {
    if (!CFG.dash || window.top !== window.self || D.querySelector('.ch-dash-btn')) return;
    var a = el('a', 'ch-dash-btn'); a.href = CFG.dash;
    a.appendChild(icon('fa-sliders')); a.appendChild(D.createTextNode('Theme dashboard'));
    D.body.appendChild(a);
  }

  /* ---------- jalankan ---------- */
  function run() {
    userBar();
    fixSearch();
    navIcons();
    subIcons();
    issueTabs();
    announcements();
    articleLists();
    thumbs();
    coverCard();
    quickPanel();
    watchDiversity();
    richCards();
    archiveDedupe();
    sidebarRules();
    articleHero();
    staticPage();
    figures();
    addlFull();
    homeBoard();
    indexingStrip();
    placePicks();
    dashButton();
    D.documentElement.classList.add('ch-nv-ready');
  }
  ready(function () {
    run();
    // kartu artikel & label seksi dibuat bertahap oleh script lain
    setTimeout(thumbs, 1300); setTimeout(thumbs, 3200);
    // panel Article Info & kepala artikel dibuat bertahap oleh script lain
    [600, 1800, 4000].forEach(function (t) { setTimeout(function () { archiveDedupe(); sidebarRules(); articleHero(); placeUserBar(); }, t); });
  });
})();

/* =====================================================================
   1.11.5 — Halaman kebijakan (Static Page) ditata otomatis bergaya "Peer Review Process":
   teks tebal yang berdiri sendiri -> judul bagian bernomor, "Istilah: penjelasan" -> kartu,
   paragraf pertama -> kotak pembuka, daftar & tabel bergaya CHEESA. Isi halaman di server tidak diubah.
   Tambah slug lain di POLICY_PAGES, atau beri <div class="cx-auto"> di isi halaman untuk ikut ditata.
   ===================================================================== */
(function () {
  var POLICY_PAGES = ['focusscope', 'ethics', 'malpracticespolicy', 'openaccesspolicy', 'aipolicy', 'plagiarism',
    'crossmark_cheesa', 'history', 'fees', 'copyrightnotice', 'indexing', 'authorguidelines'];
  // halaman statis lain yang namanya menunjukkan pedoman/kebijakan ikut otomatis
  var POLICY_RE = /guideline|policy|policies|ethic|process|instruction|template|procedure/i;
  var D = document;

  function slug() { var m = location.pathname.replace(/\/+$/, '').match(/\/([^\/]+)$/); return m ? m[1].toLowerCase() : ''; }
  function isBlankText(n) { return n && n.nodeType === 3 && !n.nodeValue.replace(/[\s\u00a0]+/g, ''); }
  function prevSig(n) { var p = n.previousSibling; while (p && isBlankText(p)) p = p.previousSibling; return p; }
  function nextSig(n) { var p = n.nextSibling; while (p && isBlankText(p)) p = p.nextSibling; return p; }
  function isBr(n) { return n && n.nodeType === 1 && n.tagName === 'BR'; }
  function txt(n) { return (n.textContent || '').replace(/[\s\u00a0]+/g, ' ').trim(); }

  /* teks tebal yang berdiri di barisnya sendiri (awal paragraf / setelah <br>, diikuti <br> / akhir) */
  function lineHeading(s, p) {
    if (!/^(STRONG|B)$/.test(s.tagName) || s.parentNode !== p) return false;
    var t = txt(s); if (!t || t.length > 110 || /[.;]$/.test(t) && !/^\d+\.\s*$/.test(t)) return false;
    var pv = prevSig(s), nx = nextSig(s);
    // nomor/huruf di luar teks tebal, mis. "a." <strong>Judul</strong>
    if (pv && pv.nodeType === 3 && /^\s*([a-z]|\d+|[ivx]+)[.)]\s*$/i.test(pv.nodeValue)) { var pp = prevSig(pv); if (pp && !isBr(pp)) return false; }
    else if (pv && !isBr(pv)) return false;
    return !nx || isBr(nx);
  }

  function makeHeading(text, level) {
    var h = D.createElement(level === 3 ? 'h3' : 'h2');
    var m = text.match(/^(\d+)[.)]\s*(.+)$/), sub = text.match(/^([a-z]|[ivx]+)[.)]\s*(.+)$/i);
    if (level === 3) { h.className = 'cx-rp-sub'; h.textContent = sub ? sub[2] : text; if (sub) h.setAttribute('data-mark', sub[1]); return h; }
    h.className = 'cx-rp-h';
    var no = D.createElement('span'); no.className = 'cx-rp-no';
    if (m) { no.textContent = m[1]; text = m[2]; } else no.setAttribute('data-auto', '1');
    h.appendChild(no); h.appendChild(D.createTextNode(' ' + text.replace(/:$/, '')));
    return h;
  }

  /* pecah paragraf pada judul-judul di dalamnya */
  /* <strong>Judul A<br>1. Judul B<br></strong> -> pecah menjadi <strong> per baris dengan <br> di luar */
  function explodeStrong(p) {
    [].slice.call(p.children).forEach(function (s) {
      if (!/^(STRONG|B)$/.test(s.tagName) || !s.querySelector('br') || s.querySelector('a,img')) return;
      var lines = [''];
      (function walk(n) { [].forEach.call(n.childNodes, function (c) { if (isBr(c)) lines.push(''); else if (c.nodeType === 3) lines[lines.length - 1] += c.nodeValue; else if (c.nodeType === 1) walk(c); }); })(s);
      var frag = D.createDocumentFragment();
      lines.forEach(function (l, i) {
        l = l.replace(/[\s\u00a0]+/g, ' ').trim();
        if (l) { var b = D.createElement('strong'); b.textContent = l; frag.appendChild(b); }
        if (i < lines.length - 1) frag.appendChild(D.createElement('br'));
      });
      p.replaceChild(frag, s);
    });
  }

  function splitParagraph(p) {
    explodeStrong(p);
    var heads = [].filter.call(p.children, function (c) { return lineHeading(c, p); });
    if (!heads.length) return;
    var parent = p.parentNode, frag = D.createDocumentFragment(), cur = D.createElement('p');
    function flush() { if (txt(cur) || cur.querySelector('img,a,iframe')) { while (cur.lastChild && (isBr(cur.lastChild) || isBlankText(cur.lastChild))) cur.removeChild(cur.lastChild); while (cur.firstChild && (isBr(cur.firstChild) || isBlankText(cur.firstChild))) cur.removeChild(cur.firstChild); if (txt(cur) || cur.querySelector('img,a,iframe')) frag.appendChild(cur); } cur = D.createElement('p'); }
    [].slice.call(p.childNodes).forEach(function (n) {
      if (heads.indexOf(n) > -1) {
        var mark = '';
        var lastText = cur.lastChild;
        if (lastText && lastText.nodeType === 3 && /^\s*([a-z]|[ivx]+|\d+)[.)]\s*$/i.test(lastText.nodeValue)) { mark = lastText.nodeValue.trim(); cur.removeChild(lastText); }
        flush();
        var t = (mark ? mark + ' ' : '') + txt(n);
        var level = /^([a-z]|[ivx]+)[.)]\s/i.test(t) ? 3 : 2;
        frag.appendChild(makeHeading(t, level));
        var nb = nextSig(n); if (isBr(nb)) nb.setAttribute('data-skip', '1');
        return;
      }
      if (n.nodeType === 1 && n.getAttribute && n.getAttribute('data-skip')) return;
      cur.appendChild(n);
    });
    flush();
    parent.replaceChild(frag, p);
  }

  /* "Istilah: penjelasan" -> kartu */
  function termCard(p) {
    var f = p.firstChild; while (f && isBlankText(f)) f = f.nextSibling;
    if (!f || f.nodeType !== 1 || !/^(STRONG|B)$/.test(f.tagName)) return;
    var label = txt(f); if (!/:$/.test(label) && !(f.nextSibling && /^\s*:/.test(f.nextSibling.nodeValue || ''))) return;
    if (label.length > 90 || txt(p).length <= label.length + 3) return;
    // beberapa "Nama: ..." dalam satu paragraf (mis. contoh pernyataan) bukan kartu istilah
    if ([].filter.call(p.querySelectorAll('strong, b'), function (b) { var n = b.nextSibling; return /:$/.test(txt(b)) || (n && n.nodeType === 3 && /^\s*:/.test(n.nodeValue)); }).length > 1) return;
    p.classList.add('cx-rp-item');
    var lab = D.createElement('span'); lab.className = 'cx-rp-item-h'; lab.textContent = label.replace(/:$/, '');
    p.replaceChild(lab, f);
    var n = lab.nextSibling; if (n && n.nodeType === 3) n.nodeValue = n.nodeValue.replace(/^\s*:\s*/, '');
    while (lab.nextSibling && isBr(lab.nextSibling)) p.removeChild(lab.nextSibling);
  }

  function run() {
    var page = D.querySelector('.pkp_structure_main .page');
    if (!page || page.querySelector('.cx-rp') || page.getAttribute('data-cx-done')) return;
    // semua halaman statis (menu buatan sendiri) ikut otomatis; halaman bawaan OJS (class page_*), formulir, galeri foto tidak
    var plainStatic = page.classList.contains('ch-static') && ![].some.call(page.classList, function (c) { return /^page_/.test(c); });
    var risky = page.querySelector('form, .cx-off') || page.querySelectorAll('img').length > 6;
    var on = page.querySelector('.cx-auto') || (!page.querySelector('.cx-off') && (POLICY_PAGES.indexOf(slug()) > -1 || (!risky && (plainStatic || POLICY_RE.test(slug())))));
    if (!on) return;
    page.setAttribute('data-cx-done', '1');
    var keep = page.querySelector(':scope > .ch-page-hero, :scope > h1, :scope > .page_title');
    var box = D.createElement('div'); box.className = 'cx-rp cx-rp-auto';
    [].slice.call(page.childNodes).forEach(function (n) {
      if (n.nodeType === 1 && n.matches('.ch-page-toc')) { n.remove(); return; }   // daftar isi lama diganti daftar isi baru
      if (n === keep || (n.nodeType === 1 && (n.matches('.ch-page-hero, h1, .page_title, .cmp_breadcrumbs, script, style')))) return;
      box.appendChild(n);
    });
    page.appendChild(box);
    // satukan div pembungkus TinyMCE yang hanya berisi paragraf
    function foreign(el) { return !el.className || !/(^|\s)(cx-|ch-|cmp_|pkp_|obj_)/.test(el.className); }
    function unwrapDivs(root) {
      [].slice.call(root.querySelectorAll('div')).forEach(function (d) {
        if (!foreign(d) || d.getAttribute('style') && /grid|flex|float/.test(d.getAttribute('style')) || d.querySelector('iframe, table, img + img')) return;
        while (d.firstChild) d.parentNode.insertBefore(d.firstChild, d); d.remove();
      });
    }
    unwrapDivs(box);
    // kelas sisa salinan dari situs lain dibuang supaya gaya tema berlaku
    [].forEach.call(box.querySelectorAll('p[class], ul[class], ol[class], li[class], span[class]'), function (e) { if (foreign(e)) e.removeAttribute('class'); });
    function paras() { return [].filter.call(box.querySelectorAll('p'), function (q) { return !q.closest('table'); }); }
    paras().forEach(splitParagraph);
    paras().forEach(function (q) { if (!q.closest('li')) termCard(q); });
    // judul bernomor di bawah judul tanpa nomor = sub-judul (mis. "Before Publication Policy" > "1. Manuscript Withdrawal")
    var h2s = box.querySelectorAll('h2.cx-rp-h');
    var hasAuto = [].some.call(h2s, function (h) { return h.querySelector('.cx-rp-no[data-auto]'); });
    var hasNum = [].some.call(h2s, function (h) { return h.querySelector('.cx-rp-no:not([data-auto])'); });
    if (hasAuto && hasNum && box.querySelector('h2.cx-rp-h') && box.querySelector('h2.cx-rp-h .cx-rp-no[data-auto]') === box.querySelector('h2.cx-rp-h .cx-rp-no')) {
      [].forEach.call(h2s, function (h) {
        var no = h.querySelector('.cx-rp-no'); if (no.getAttribute('data-auto')) return;
        var h3 = D.createElement('h3'); h3.className = 'cx-rp-sub'; h3.setAttribute('data-mark', no.textContent);
        h3.textContent = txt(h).replace(/^\d+\s*/, ''); h.parentNode.replaceChild(h3, h);
      });
    }
    // semua judul bernomor: nomor yang kembali ke 1 = sub-bagian (selama urutannya naik); judul utama dinomori ulang bila urutan sumber loncat
    var allH = [].slice.call(box.querySelectorAll('h2.cx-rp-h'));
    function isAuto(h) { return !!h.querySelector('.cx-rp-no[data-auto]'); }
    if (allH.length > 2 && !isAuto(allH[0])) {
      var topN = 0, subN = -1, tops = [];
      allH.forEach(function (h) {
        var no = h.querySelector('.cx-rp-no'), auto = isAuto(h), k = auto ? 0 : (parseInt(no.textContent, 10) || 0);
        if (subN >= 0) {
          if (auto) { subN++; toSub(h, 0); return; }   // judul tanpa nomor dihitung sebagai nomor berikutnya
          if (k > subN) { subN = k; toSub(h, k); return; }
          subN = -1;
        }
        if (!auto && topN > 0 && k === 1) { subN = 1; toSub(h, k); return; }
        if (!auto) topN = k; tops.push(no);
      });
      var bad = tops.some(function (no, i) { return no.hasAttribute('data-auto') || (parseInt(no.textContent, 10) || 0) !== i + 1; });
      if (bad) tops.forEach(function (no, i) { no.removeAttribute('data-auto'); no.textContent = i + 1; });
    }
    function toSub(h, k) { var h3 = D.createElement('h3'); h3.className = 'cx-rp-sub'; if (k) h3.setAttribute('data-mark', String(k)); h3.textContent = txt(h).replace(/^\d+\s*/, ''); h.parentNode.replaceChild(h3, h); }
    // nomor otomatis untuk judul tanpa nomor
    var n = 0; [].forEach.call(box.querySelectorAll('h2.cx-rp-h .cx-rp-no'), function (s) { if (s.getAttribute('data-auto')) s.textContent = ++n; else n = parseInt(s.textContent, 10) || n; });
    // paragraf pertama -> kotak pembuka
    // hanya 1-2 judul tak bernomor: tampil sebagai sub-judul, bukan kotak nomor
    var autoH = box.querySelectorAll('h2.cx-rp-h');
    if (autoH.length && autoH.length < 3 && [].every.call(autoH, function (h) { return h.querySelector('.cx-rp-no[data-auto]'); }))
      [].forEach.call(autoH, function (h) { var h3 = D.createElement('h3'); h3.className = 'cx-rp-sub'; h3.textContent = txt(h).replace(/^\d+\s*/, ''); h.parentNode.replaceChild(h3, h); });
    // daftar "Istilah: penjelasan" -> kartu
    [].forEach.call(box.querySelectorAll('ul, ol'), function (u) {
      var lis = [].filter.call(u.children, function (li) { return li.tagName === 'LI'; }), hit = [];
      lis.forEach(function (li) {
        var b = li.querySelector('strong, b'); if (!b) return;
        var lt = txt(li), bt = txt(b).replace(/:$/, '');
        if (bt.length < 60 && lt.indexOf(bt) === 0 && /^\s*:/.test(lt.slice(bt.length).replace(/^:/, ':'))) hit.push([li, b]);
      });
      if (lis.length < 3 || hit.length < lis.length * 0.6) return;
      u.className = 'cx-rp-terms';
      hit.forEach(function (x) {
        var li = x[0], b = x[1], lab = D.createElement('span'); lab.className = 'cx-rp-item-h'; lab.textContent = txt(b).replace(/:$/, '');
        var nx = b.nextSibling; b.parentNode.replaceChild(lab, b);
        if (nx && nx.nodeType === 3) nx.nodeValue = nx.nodeValue.replace(/^\s*:\s*/, '');
      });
    });
    var first = box.firstElementChild;
    if (first && first.tagName === 'P' && txt(first).length > 80 && !first.classList.contains('cx-rp-item')) first.classList.add('cx-rp-lead');
    [].forEach.call(box.querySelectorAll('ul'), function (u) { if (!u.className) u.className = 'cx-rp-list'; });
    [].forEach.call(box.querySelectorAll('ol'), function (o) { if (!o.className) o.className = 'cx-rp-ol'; });
    [].forEach.call(box.querySelectorAll('table'), function (t) {
      if (t.closest('.cx-rp-tablewrap') || t.querySelector('img') && !t.querySelector('th')) return;   // tabel tata letak logo dibiarkan
      t.classList.add('cx-rp-table', 'cx-rp-plain');
      // tanpa <th>: baris pertama yang seluruhnya tebal dijadikan kepala tabel
      var r0 = t.rows[0];
      if (r0 && !t.querySelector('th') && t.rows.length > 1 && [].every.call(r0.cells, function (c) { var b = c.querySelector('strong,b'); return !txt(c) || (b && txt(b).length >= txt(c).length - 1); })) r0.classList.add('cx-rp-headrow');
      var w = D.createElement('div'); w.className = 'cx-rp-tablewrap'; t.parentNode.insertBefore(w, t); w.appendChild(t);
    });
  }
  if (D.readyState === 'loading') D.addEventListener('DOMContentLoaded', run); else run();
})();

/* =====================================================================
   1.11.8 — daftar isi untuk halaman kebijakan yang panjang (.cx-rp)
   kotak Contents di awal + tombol biru "☰ Contents" di pojok -> laci "Jump to"
   ===================================================================== */
(function () {
  var D = document;
  function txt(n) { return (n.textContent || '').replace(/[\s\u00a0]+/g, ' ').trim(); }
  function topOffset() { var h = 0; [].forEach.call(D.querySelectorAll('header,.pkp_structure_head,.pkp_navigation_primary_row'), function (e) { var s = getComputedStyle(e); if ((s.position === 'fixed' || s.position === 'sticky') && e.getBoundingClientRect().top <= 0) h = Math.max(h, e.offsetHeight); }); return h + 14; }
  function goTo(el) { if (el) window.scrollTo({ top: el.getBoundingClientRect().top + window.scrollY - topOffset(), behavior: 'smooth' }); }
  function label(h) {
    var no = h.querySelector('.cx-rp-no'), t = txt(h);
    if (no) { var n = txt(no); t = t.replace(n, '').trim(); return n + '. ' + t; }
    var m = h.getAttribute('data-mark'); return (m && !/^\d+$/.test(m) ? m + '. ' : '') + t;
  }
  function build() {
    var box = D.querySelector('.pkp_structure_main .cx-rp');
    if (!box || box.getAttribute('data-toc')) return;
    var hs = [].filter.call(box.querySelectorAll('h2, h3.cx-rp-sub'), function (h) { return !h.closest('.cx-rp-card,.cx-rp-stat,.cx-rp-dec,.cx-rp-toc') && txt(h); });
    if (hs.filter(function (h) { return h.tagName === 'H2'; }).length < 3) return;
    box.setAttribute('data-toc', '1');
    var oldToc = D.querySelector('.ch-page-toc'); if (oldToc) oldToc.remove();   // daftar isi lama tema
    var items = hs.map(function (h, i) {
      if (!h.id) h.id = 'cx-s' + (i + 1);
      return '<li class="lv' + (h.tagName === 'H2' ? 2 : 3) + '"><a href="#' + h.id + '"></a></li>';
    }).join('');
    function list() { var ol = D.createElement('ol'); ol.innerHTML = items; [].forEach.call(ol.querySelectorAll('a'), function (a, i) { a.textContent = label(hs[i]); }); return ol; }

    // kotak Contents di awal halaman
    var inl = D.createElement('details'); inl.className = 'cx-rp-toc'; inl.open = true;
    inl.innerHTML = '<summary>Contents</summary>'; inl.appendChild(list());
    var first = hs[0], anchor = first.parentNode === box ? first : box.firstChild;
    box.insertBefore(inl, anchor);

    // tombol pojok + laci
    var btn = D.createElement('button'); btn.type = 'button'; btn.className = 'cx-tocb'; btn.innerHTML = '☰ Contents';
    var dr = D.createElement('nav'); dr.className = 'cx-tocd'; dr.setAttribute('aria-label', 'Contents');
    dr.innerHTML = '<p>Jump to</p>'; dr.appendChild(list());
    D.body.appendChild(dr); D.body.appendChild(btn);
    btn.onclick = function (e) { e.stopPropagation(); D.body.classList.toggle('cx-toc-open'); };
    D.addEventListener('click', function (e) { if (D.body.classList.contains('cx-toc-open') && !dr.contains(e.target)) D.body.classList.remove('cx-toc-open'); });
    D.addEventListener('keydown', function (e) { if (e.key === 'Escape') D.body.classList.remove('cx-toc-open'); });
    [].forEach.call(D.querySelectorAll('.cx-rp-toc a, .cx-tocd a'), function (a) {
      a.addEventListener('click', function (e) { e.preventDefault(); D.body.classList.remove('cx-toc-open'); goTo(D.getElementById(a.getAttribute('href').slice(1))); });
    });
    var dl = [].slice.call(dr.querySelectorAll('a'));
    function spy() {
      var y = window.scrollY + topOffset() + 20, best = -1;
      hs.forEach(function (h, i) { if (h.getBoundingClientRect().top + window.scrollY <= y) best = i; });
      dl.forEach(function (a, i) { a.classList.toggle('on', i === best); });
      var ir = inl.getBoundingClientRect(), br = box.getBoundingClientRect();
      btn.classList.toggle('on', ir.bottom < 0 && br.bottom > window.innerHeight * 0.3);
    }
    window.addEventListener('scroll', function () { requestAnimationFrame(spy); }, { passive: true });
    window.addEventListener('resize', spy); spy();
  }
  function later() { setTimeout(build, 0); }
  if (D.readyState === 'loading') D.addEventListener('DOMContentLoaded', later); else later();
})();

/* =====================================================================
   1.12.0 — Flipbook untuk tampilan PDF (plugin PDF.JS PDF Viewer)
   PDF.js milik plugin + StPageFlip (js/vendor, MIT). Tombol ke tampilan Normal.
   ===================================================================== */
(function () {
  var D = document, W = window;
  function el(tag, cls, html) { var e = D.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; }
  function load(src) { return new Promise(function (ok, no) { var s = D.createElement('script'); s.src = src; s.onload = ok; s.onerror = no; D.head.appendChild(s); }); }
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }

  function init() {
    var hv = D.querySelector('header.header_view'), cont = D.getElementById('pdfCanvasContainer');
    var ifr = cont && cont.querySelector('iframe'), dl = hv && hv.querySelector('a.download');
    if (!hv || !ifr || !dl || D.getElementById('cxFb')) return;
    var base = null;
    [].some.call(D.scripts, function (s) { var m = !s.src && s.textContent.match(/urlBase\s*=\s*"([^"]+)"/); if (m) { base = m[1].replace(/\\\//g, '/').replace(/\/web\/viewer\.html.*$/, ''); } return !!m; });
    var me = [].filter.call(D.scripts, function (s) { return /cheesa-theme\.js/.test(s.src); })[0];
    if (!base || !me) return;
    var vdir = me.src.replace(/cheesa-theme\.js.*$/, 'vendor/'), vendor = vdir + 'page-flip.browser.js';
    var pdfLib = vdir + 'pdf.min.js', workerUrl = vdir + 'pdf.worker.min.js';   // PDF.js 2.6.347 versi ringkas (sama dengan versi plugin)
    var pdfUrl = dl.href, viewerSrc = base + '/web/viewer.html?file=' + encodeURIComponent(pdfUrl);

    // ---------- kerangka ----------
    var fb = el('div', 'cx-fb'); fb.id = 'cxFb';
    fb.innerHTML =
      '<div class="cx-fb-bar">' +
        '<button type="button" class="cx-fb-tocb" hidden>☰ Contents</button>' +
        '<div class="cx-fb-nav"><button type="button" class="cx-fb-prev" aria-label="Previous page">◀</button>' +
          '<label class="cx-fb-pg"><input type="number" min="1" value="1" aria-label="Page"><span class="cx-fb-of">/ …</span></label>' +
          '<button type="button" class="cx-fb-next" aria-label="Next page">▶</button></div>' +
        '<div class="cx-fb-tools"><button type="button" class="cx-fb-zo" aria-label="Zoom out">−</button><span class="cx-fb-zv">100%</span><button type="button" class="cx-fb-zi" aria-label="Zoom in">+</button>' +
          '<button type="button" class="cx-fb-fs" aria-label="Full screen">⛶</button></div>' +
      '</div>' +
      '<nav class="cx-fb-toc" aria-label="Contents"><p>Jump to</p><ol></ol></nav>' +
      '<div class="cx-fb-stage"><div class="cx-fb-zoom"><div class="cx-fb-book"></div></div><div class="cx-fb-load"><span></span>Loading pages…</div></div>';
    D.body.appendChild(fb);
    // pilihan mode di kepala halaman (biru) — selalu terlihat, baik di Flipbook maupun Normal
    var mt = el('div', 'cx-fb-mode', '<button type="button" data-m="flip" class="on">📖 Flipbook</button><button type="button" data-m="normal">Normal</button>');
    mt.setAttribute('role', 'group'); mt.setAttribute('aria-label', 'View mode');
    hv.insertBefore(mt, dl); hv.classList.add('cx-fb-hv');
    function fitHeader() { mt.style.marginRight = (Math.ceil(dl.getBoundingClientRect().width) + 10) + 'px'; }
    fitHeader();
    var stage = fb.querySelector('.cx-fb-stage'), zoomBox = fb.querySelector('.cx-fb-zoom'), bookHost = fb.querySelector('.cx-fb-book');
    var inp = fb.querySelector('.cx-fb-pg input'), ofEl = fb.querySelector('.cx-fb-of'), zv = fb.querySelector('.cx-fb-zv'), loadEl = fb.querySelector('.cx-fb-load');

    function place() {   // di bawah kepala halaman, di atas pita berita bawah
      var top = hv.getBoundingClientRect().bottom, tk = D.getElementById('newsTicker'), bot = 0;
      var note = cont.querySelector('.galley_view_notice'); if (note && note.offsetHeight) top = Math.max(top, note.getBoundingClientRect().bottom);
      if (tk && tk.offsetHeight && getComputedStyle(tk).display !== 'none') bot = tk.offsetHeight;
      fb.style.top = Math.max(0, top) + 'px'; fb.style.bottom = bot + 'px';
    }

    // ---------- mode ----------
    var started = false, frameUrl = '';
    // ganti isi iframe tanpa menambah riwayat browser (agar tombol Back keluar ke halaman artikel)
    function frameTo(u) {
      if (frameUrl === u) return; frameUrl = u;
      try { ifr.contentWindow.location.replace(u); } catch (e) { ifr.setAttribute('src', u); }
    }
    function setMode(m, keep, boot) {
      if (!keep) store('cxPdfMode', m);
      var flip = m !== 'normal';
      D.documentElement.classList.toggle('cx-fb-on', flip);
      [].forEach.call(mt.querySelectorAll('button'), function (b) { b.classList.toggle('on', b.getAttribute('data-m') === m); });
      if (flip) { if (boot) frameUrl = 'pending'; else frameTo('about:blank'); place(); if (!started) { started = true; start(); } else relayout(); }
      else if (boot) frameUrl = viewerSrc; else frameTo(viewerSrc);   // saat awal, plugin sendiri yang memuat penampil
    }
    [].forEach.call(mt.querySelectorAll('button'), function (b) { b.onclick = function () { setMode(b.getAttribute('data-m')); }; });

    // ---------- buku ----------
    var fbWorker = null, tocStarted = false, stopped = false, pdf, n = 0, ratio = 1.414, pf = null, pages = [], imgs = [], rendered = [], cur = 0, zoom = 1, pw = 0, ph = 0, busy = false, queue = [];
    function start() {
      // semua diunduh bersamaan: file PDF, worker, pdf.js, dan pustaka flip
      var worker = null; try { worker = fbWorker = new Worker(workerUrl); } catch (e) {}
      var bytes = fetch(pdfUrl, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw r.status; return r.arrayBuffer(); });
      var lib = load(pdfLib).catch(function () { worker = null; return load(base + '/build/pdf.js'); });
      Promise.all([lib, load(vendor), bytes]).then(function (r) {
        var L = W.pdfjsLib;
        if (worker) L.GlobalWorkerOptions.workerPort = worker; else L.GlobalWorkerOptions.workerSrc = base + '/build/pdf.worker.js';
        return L.getDocument({ data: new Uint8Array(r[2]) }).promise;
      }).then(function (doc) {
        pdf = doc; n = doc.numPages; ofEl.textContent = '/ ' + n; inp.max = n;
        return doc.getPage(1);
      }).then(function (p1) {
        var v = p1.getViewport({ scale: 1 }); ratio = v.height / v.width;
        for (var i = 0; i < n; i++) { imgs[i] = null; rendered[i] = 0; }
        build(0);
      }).catch(function () {   // gagal: kembali ke tampilan normal
        loadEl.innerHTML = 'Flipbook could not be loaded.'; setTimeout(function () { setMode('normal', true); }, 1200);
      });
    }
    function size() {
      var sw = stage.clientWidth - 24 - 18, sh = stage.clientHeight - 24, two = false;   // 18 px cadangan scrollbar   // satu halaman di semua ukuran layar
      // awal: selebar area baca (maks 900 px) agar teks langsung terbaca; gulir ke bawah untuk sisa halaman
      var w = Math.min(sw, 900) * zoom; pw = Math.max(120, Math.floor(w)); ph = Math.floor(pw * ratio);
      bookHost.style.width = (two ? pw * 2 : pw) + 'px'; bookHost.style.height = ph + 'px';
      return two;
    }
    function build(at) {
      if (pf) { try { pf.destroy(); } catch (e) {} pf = null; bookHost = el('div', 'cx-fb-book'); zoomBox.appendChild(bookHost); }
      var two = size();
      pages = [];
      for (var i = 0; i < n; i++) {
        var pg = el('div', 'cx-fb-page' + (i === 0 || i === n - 1 ? ' cx-fb-hard' : ''));
        if (imgs[i]) { var im = el('img'); im.src = imgs[i]; im.alt = 'Page ' + (i + 1); pg.appendChild(im); }
        else pg.appendChild(el('div', 'cx-fb-ph', '<span></span>' + (i + 1)));
        pg.setAttribute('data-density', i === 0 || i === n - 1 ? 'hard' : 'soft');
        bookHost.appendChild(pg); pages.push(pg);
      }
      pf = new W.St.PageFlip(bookHost, { width: pw, height: ph, minWidth: 100, maxWidth: 6000, minHeight: 100, maxHeight: 9000, size: 'fixed', showCover: true, usePortrait: !two, autoSize: false,
        maxShadowOpacity: 0.35, drawShadow: true, flippingTime: 650, mobileScrollSupport: true, startPage: Math.min(at, n - 1) });
      pf.loadFromHTML(pages);
      pf.on('flip', function (e) { cur = e.data; stage.scrollTop = 0; show(); });
      loadEl.style.display = 'none';
      cur = Math.min(at, n - 1); show();
    }
    function show() {
      var two = pf && pf.getOrientation && pf.getOrientation() === 'landscape';
      inp.value = cur + 1; if (typeof markToc === 'function' && toc) markToc();
      ofEl.textContent = (two && cur > 0 && cur < n - 1 ? '– ' + (cur % 2 ? cur + 2 : cur + 1) + ' ' : '') + '/ ' + n;
      want(cur);
    }
    // gambar halaman bertahap: sekitar posisi baca dulu, lalu sisanya
    function want(c) {
      var order = [];
      // hanya sekitar posisi baca (2 halaman ke belakang, 4 ke depan) — browser tidak sibuk menggambar semua halaman
      [0, 1, 2, -1, 3, -2, 4].forEach(function (d) { var i = c + d; if (i >= 0 && i < n && order.indexOf(i) < 0) order.push(i); });
      queue = order; pump();
    }
    function needScale() { var s = Math.min(2, Math.max(1.25, W.devicePixelRatio || 1)), cap = (W.innerWidth < 700 ? 1800 : 2600) / Math.max(1, ph); return Math.min(s, cap); }   // kerapatan piksel relatif terhadap ukuran halaman di layar
    function pump() {
      if (busy || stopped) return;
      var need = needScale(), i = -1;
      while (queue.length) { var k = queue.shift(); if (rendered[k] < ph * need * 0.9) { i = k; break; } }
      if (i < 0) return;
      busy = true;
      pdf.getPage(i + 1).then(function (p) {
        var v1 = p.getViewport({ scale: 1 }), sc = (ph * need) / v1.height, vp = p.getViewport({ scale: sc });
        var cv = D.createElement('canvas'); cv.width = Math.floor(vp.width); cv.height = Math.floor(vp.height);
        return p.render({ canvasContext: cv.getContext('2d'), viewport: vp }).promise.then(function () {
          return new Promise(function (ok) { cv.toBlob(function (b) { ok(b); }, 'image/jpeg', 0.9); });
        });
      }).then(function (blob) {
        if (imgs[i]) URL.revokeObjectURL(imgs[i]);
        imgs[i] = URL.createObjectURL(blob); rendered[i] = Math.floor(ph * need);
        if (!tocStarted) { tocStarted = true; (W.requestIdleCallback || function (f) { setTimeout(f, 800); })(makeToc, { timeout: 2500 }); }
        var pg = pages[i]; if (pg) { pg.innerHTML = ''; var im = el('img'); im.src = imgs[i]; im.alt = 'Page ' + (i + 1); pg.appendChild(im); }
      }).catch(function () {}).then(function () { busy = false; if (!stopped) setTimeout(pump, 40); });
    }
    function relayout() { if (!pf) return; build(cur); }

    // ---------- daftar isi: bookmark PDF bila ada; bila tidak, judul bab dibaca dari teks PDF ----------
    var toc = [], tocBtn = fb.querySelector('.cx-fb-tocb'), tocNav = fb.querySelector('.cx-fb-toc'), tocOl = tocNav.querySelector('ol');
    var KEY = /^(abstra(ct|k)|introduction|pendahuluan|latar belakang|(research |experimental )?methods?( and materials?)?|materials? and methods?|metode( penelitian)?|metodologi|bahan dan metode|(results?|hasil)( (and|dan) (discussions?|pembahasan))?|discussions?|pembahasan|conclusions?( and suggestions?)?|kesimpulan( dan saran)?|penutup|acknowledge?ments?|ucapan terima ?kasih|references|daftar pustaka|bibliography)\b/i;
    function pageOf(dest) {
      return (typeof dest === 'string' ? pdf.getDestination(dest) : Promise.resolve(dest)).then(function (d) {
        return d && d[0] != null ? (typeof d[0] === 'object' ? pdf.getPageIndex(d[0]) : d[0]) : null; });
    }
    function makeToc() {
      if (stopped || !pdf) return;
      pdf.getOutline().then(function (o) {
        if (!o || !o.length) return scanText();
        var items = []; o.forEach(function (it) { items.push([it, 2]); (it.items || []).forEach(function (c) { items.push([c, 3]); }); });
        return Promise.all(items.map(function (x) { return pageOf(x[0].dest).catch(function () { return null; }); })).then(function (pg) {
          toc = items.map(function (x, i) { return { t: x[0].title, p: pg[i], lv: x[1] }; }).filter(function (e) { return e.p != null; });
          drawToc();
        });
      }).catch(scanText);
    }
    function scanText() {
      var p = 1, top = 0, done = false;
      (function next() {
        if (stopped || done || p > n) { drawToc(); return; }
        var pi = p++;
        pdf.getPage(pi).then(function (pg) { return pg.getTextContent(); }).then(function (tc) {
          var lines = [], ln = null;
          tc.items.forEach(function (it) {
            var x = it.transform[4], y = it.transform[5];
            if (!ln || Math.abs(y - ln.y) > 2 || x < ln.x2 - 5) { ln = { y: y, x2: x, t: '' }; lines.push(ln); }
            ln.t += it.str; ln.x2 = x + (it.width || 0);
          });
          lines.forEach(function (l) {
            if (done) return;
            var t = l.t.replace(/\s+/g, ' ').trim(); if (!t || t.length > 80 || !/^[A-Z0-9IVX]/.test(t)) return;
            var m = t.match(/^(\d+)\.(\d+)?\.?\s+([A-Z].*)$/), kw = KEY.test(t) && t.length <= 45 && !/[.,;:]$/.test(t);
            if (t === t.toUpperCase() && /[A-Z]{3}/.test(t)) t = t.charAt(0) + t.slice(1).toLowerCase().replace(/^(\d+(\.\d+)*\.?\s+)([a-z])/, function (x, a, b, c) { return a + c.toUpperCase(); });   // HURUF BESAR -> Kalimat
            if (m && !/[.;:]$/.test(m[3])) {
              var a = +m[1];
              if (!m[2] && a === top + 1) { top = a; toc.push({ t: t, p: pi - 1, lv: 2 }); }
              else if (m[2] && a === top) toc.push({ t: t, p: pi - 1, lv: 3 });
              else return;
            } else if (kw && !m && !/^\d/.test(t)) toc.push({ t: t, p: pi - 1, lv: 2 });
            else return;
            if (/^(\d+\.?\s+)?(references|daftar pustaka|bibliography)$/i.test(t)) done = true;   // setelah daftar pustaka tidak dipindai lagi
          });
          drawToc(); setTimeout(next, 30);
        }).catch(function () { setTimeout(next, 30); });
      })();
    }
    function drawToc() {
      // judul ganda (mis. "Abstract" berulang) cukup sekali
      var seen = {}; toc = toc.filter(function (e) { var k = e.t.toLowerCase(); if (seen[k]) return false; seen[k] = 1; return true; });
      // urut per halaman; Abstract/Abstrak selalu di depan pada halamannya
      toc = toc.map(function (e, i) { e.o = i; return e; }).sort(function (a, b) {
        var ab = /^abstra/i.test(a.t) ? 0 : 1, bb = /^abstra/i.test(b.t) ? 0 : 1;
        return a.p - b.p || ab - bb || a.o - b.o; });
      tocBtn.hidden = !toc.length;
      tocOl.innerHTML = '';
      toc.forEach(function (e, i) {
        var li = el('li', 'lv' + e.lv), a = el('a'); a.href = '#'; a.setAttribute('data-i', i);
        a.appendChild(el('span', 't')).textContent = e.t; a.appendChild(el('span', 'p')).textContent = e.p + 1;
        a.onclick = function (ev) { ev.preventDefault(); fb.classList.remove('cx-fb-tocopen'); if (pf) { pf.turnToPage(e.p); cur = e.p; stage.scrollTop = 0; show(); } };
        li.appendChild(a); tocOl.appendChild(li);
      });
      markToc();
    }
    function markToc() {
      var best = -1; toc.forEach(function (e, i) { if (e.p <= cur) best = i; });
      [].forEach.call(tocOl.querySelectorAll('a'), function (a) { a.classList.toggle('on', +a.getAttribute('data-i') === best); });
    }
    tocBtn.onclick = function (e) { e.stopPropagation(); fb.classList.toggle('cx-fb-tocopen'); };
    fb.addEventListener('click', function (e) { if (fb.classList.contains('cx-fb-tocopen') && !tocNav.contains(e.target) && e.target !== tocBtn) fb.classList.remove('cx-fb-tocopen'); });

    // ---------- kontrol ----------
    fb.querySelector('.cx-fb-prev').onclick = function () { pf && pf.flipPrev(); };
    fb.querySelector('.cx-fb-next').onclick = function () { pf && pf.flipNext(); };
    inp.onchange = function () { var k = Math.max(1, Math.min(n, parseInt(inp.value, 10) || 1)) - 1; if (pf) { pf.turnToPage(k); cur = k; show(); } };
    function setZoom(z) {
      zoom = Math.max(0.5, Math.min(2.5, Math.round(z * 4) / 4)); zv.textContent = Math.round(zoom * 100) + '%';
      fb.classList.toggle('cx-fb-zoomed', zoom !== 1);
      relayout();   // buku digambar ulang lebih besar; area baca bisa digulir
    }
    fb.querySelector('.cx-fb-zi').onclick = function () { setZoom(zoom + 0.25); };
    fb.querySelector('.cx-fb-zo').onclick = function () { setZoom(zoom - 0.25); };
    fb.querySelector('.cx-fb-fs').onclick = function () {
      if (D.fullscreenElement) D.exitFullscreen(); else if (fb.requestFullscreen) fb.requestFullscreen();
    };
    D.addEventListener('fullscreenchange', function () { setTimeout(relayout, 150); });
    D.addEventListener('keydown', function (e) {
      if (!D.documentElement.classList.contains('cx-fb-on') || !pf || /INPUT|TEXTAREA/.test((e.target || {}).tagName || '')) return;
      if (e.key === 'ArrowRight' || e.key === 'PageDown') { pf.flipNext(); e.preventDefault(); }
      if (e.key === 'ArrowLeft' || e.key === 'PageUp') { pf.flipPrev(); e.preventDefault(); }
    });
    function stop() { stopped = true; queue = []; try { if (pdf) pdf.destroy(); } catch (e) {} try { if (fbWorker) fbWorker.terminate(); } catch (e) {} }
    [].forEach.call(hv.querySelectorAll('a.return, a.title'), function (a) { a.addEventListener('click', stop); });
    W.addEventListener('pagehide', stop);
    W.addEventListener('pageshow', function (e) { if (e.persisted && stopped) location.reload(); });   // kembali lewat tombol back: muat ulang bersih
    var rt; W.addEventListener('resize', function () { clearTimeout(rt); rt = setTimeout(function () { fitHeader(); place(); relayout(); }, 250); });

    setMode(store('cxPdfMode') === 'normal' ? 'normal' : 'flip', true, true);
    // plugin mengisi src iframe saat jQuery ready: tangkap seketika agar penampil bawaan tidak sempat memuat apa pun di mode flipbook
    function onPluginSrc() {
      if (!/viewer\.html/.test(ifr.getAttribute('src') || '')) return false;
      if (D.documentElement.classList.contains('cx-fb-on')) { frameUrl = ''; frameTo('about:blank'); } else frameUrl = viewerSrc;
      return true;
    }
    if (!onPluginSrc() && W.MutationObserver) {
      var mo = new MutationObserver(function () { if (onPluginSrc()) mo.disconnect(); });
      mo.observe(ifr, { attributes: true, attributeFilter: ['src'] });
      setTimeout(function () { mo.disconnect(); }, 8000);
    }
  }
  if (D.readyState === 'loading') D.addEventListener('DOMContentLoaded', init); else init();
})();
