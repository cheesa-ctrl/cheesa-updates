/* CHEESA Full Text — daftar isi aktif, ukuran huruf, pratinjau referensi, rumus TeX */
(function () {
  'use strict';
  var D = document;

  function ready(fn) { if (D.readyState !== 'loading') fn(); else D.addEventListener('DOMContentLoaded', fn); }

  ready(function () {
    var roots = D.querySelectorAll('.cft');
    if (!roots.length) return;
    [].forEach.call(roots, init);
    if (D.querySelector('.cft[data-cft-tex]')) loadMathJax();
  });

  function init(root) {
    // ukuran huruf (diingat per pembaca bila browser mengizinkan)
    var size = 1;
    try { size = parseFloat(localStorage.getItem('cftSize')) || 1; } catch (e) {}
    apply(size);
    root.addEventListener('click', function (e) {
      var b = e.target.closest('.cft-size');
      if (!b) return;
      size = Math.min(1.4, Math.max(.85, Math.round((size + parseFloat(b.getAttribute('data-cft-size')) * .075) * 1000) / 1000));
      apply(size);
      try { localStorage.setItem('cftSize', size); } catch (e2) {}
    });
    function apply(s) { root.style.setProperty('--cft-size', s + 'rem'); }

    // tautan di dalam teks: gulir halus + sorot sasaran (juga saat berada di dalam tab)
    root.addEventListener('click', function (e) {
      var a = e.target.closest('a[href^="#"]');
      if (!a) return;
      var t = D.getElementById(a.getAttribute('href').slice(1));
      if (!t || !root.contains(t)) return;
      e.preventDefault();
      t.scrollIntoView({ behavior: 'smooth', block: 'start' });
      t.classList.remove('cft-flash'); void t.offsetWidth; t.classList.add('cft-flash');
      if (history.replaceState) history.replaceState(null, '', '#' + t.id);
    });

    refTips(root);
    activeToc(root);

    var sec = root.closest('[data-cft-inline]');
    if (sec) {
      promote(sec);
      // tema membangun tab setelah halaman siap; ulangi sebentar kemudian
      window.addEventListener('load', function () { setTimeout(function () { promote(sec); }, 300); setTimeout(function () { promote(sec); }, 1500); });
      pdfLink(root);
      figures(root);
      refLinks(root);
      plainCites(root);
      floatToc(root, sec);
    }
  }

  /* ================= teks lengkap langsung di halaman artikel (seperti PLOS) ================= */

  function txt(el) { return (el.textContent || '').replace(/\s+/g, ' ').trim(); }

  /** keluarkan bagian Full Text dari tab tema dan taruh di bawah kartu abstrak */
  function promote(sec) {
    var tab = null, all = D.querySelectorAll('[role=tab],button,a,li,span,div,label');
    for (var i = 0; i < all.length; i++) {
      var el = all[i];
      if (sec.contains(el) || el.contains(sec)) continue;
      if (!/^full\s*text$/i.test(txt(el))) continue;
      if (el.querySelector('[role=tab],button,a,li') && el.tagName !== 'LI') continue;
      tab = el.closest('[role=tab]') || el.closest('button,a') || el.closest('li') || el; break;
    }
    if (tab) {
      var bar = tab.parentElement, li = tab.closest('li');
      var wasActive = /\b(active|current|selected|on|is-active)\b/.test(tab.className + ' ' + (li ? li.className : '')) || tab.getAttribute('aria-selected') === 'true';
      // kartu tema = leluhur bersama bilah tab & bagian Full Text
      var root = bar;
      while (root && !root.contains(sec)) root = root.parentElement;
      if (root && root !== D.body && root !== D.documentElement && !sec.getAttribute('data-cft-moved')) {
        var holder = D.createElement('div'); holder.className = 'cft-inline-card';
        root.parentNode.insertBefore(holder, root.nextSibling);
        holder.appendChild(sec);
        sec.setAttribute('data-cft-moved', '1');
      }
      (li && li.parentElement === bar ? li : tab).remove();
      if (wasActive) { var first = bar && bar.querySelector('[role=tab],button,a'); if (first) first.click(); }
    }
    // pastikan terlihat walau tema sempat menyembunyikannya sebagai panel tab
    sec.hidden = false; sec.removeAttribute('aria-hidden'); sec.style.removeProperty('display');
    if (getComputedStyle(sec).display === 'none') sec.style.setProperty('display', 'block', 'important');
    sec.classList.add('cft-shown');
    var h = sec.querySelector('h2.cft-inline-h');
    if (h && sec.getAttribute('data-cft-moved')) {
      h.hidden = false; h.style.removeProperty('display');
      if (getComputedStyle(h).display === 'none') h.style.setProperty('display', 'block', 'important');
    }
  }

  /** tombol PDF kecil di bilah alat (sidebar ada di bawah pada layar ponsel) */
  function pdfLink(root) {
    var tools = root.querySelector('.cft-tools-r'); if (!tools || tools.querySelector('.cft-pdf')) return;
    var as = D.querySelectorAll('a');
    for (var i = 0; i < as.length; i++) {
      if (root.contains(as[i])) continue;
      if (/download\s*pdf/i.test(txt(as[i]))) {
        var a = D.createElement('a'); a.className = 'cft-pdf'; a.href = as[i].href; a.textContent = 'PDF';
        tools.appendChild(a); return;
      }
    }
  }

  /** deretan thumbnail gambar + lightbox */
  function figures(root) {
    var text = root.querySelector('.cft-text'); if (!text) return;
    var figs = [].filter.call(text.querySelectorAll('figure.cft-fig'), function (f) { return f.querySelector('img'); });
    if (!figs.length) return;
    var strip = D.createElement('div'); strip.className = 'cft-figstrip';
    strip.innerHTML = '<p class="cft-toc-h">Figures</p><div class="cft-figrow"></div>';
    var row = strip.querySelector('.cft-figrow');
    figs.forEach(function (f, i) {
      var img = f.querySelector('img'), lab = f.querySelector('figcaption b');
      var name = lab ? txt(lab).replace(/[.:]$/, '') : 'Figure ' + (i + 1);
      var b = D.createElement('button'); b.type = 'button';
      b.innerHTML = '<img alt="" loading="lazy"><span></span>';
      b.querySelector('img').src = img.getAttribute('src'); b.querySelector('span').textContent = name;
      b.addEventListener('click', function () { open(i); });
      row.appendChild(b);
      var z = img.closest('a') || img;
      z.addEventListener('click', function (e) { e.preventDefault(); open(i); });
      img.style.cursor = 'zoom-in';
      var cap = f.querySelector('figcaption'), dl = D.createElement('div'); dl.className = 'cft-figdl';
      dl.innerHTML = 'Download: <a target="_blank" rel="noopener">Full-size image</a>';
      dl.querySelector('a').href = img.getAttribute('src');
      (cap || f).appendChild(dl);
    });
    var toc = root.querySelector('.cft-toc');
    (toc ? toc.parentNode : text.parentNode).insertBefore(strip, toc ? toc.nextSibling : text);

    var lb = null, cur = 0;
    function build() {
      lb = D.createElement('div'); lb.className = 'cft-lb'; lb.hidden = true;
      lb.innerHTML = '<div class="cft-lb-top"><span class="cft-lb-t"></span><a class="cft-lb-b cft-lb-o" target="_blank" rel="noopener">Open original</a><button type="button" class="cft-lb-b cft-lb-x" aria-label="Close">✕</button></div>'
        + '<div class="cft-lb-img"><img alt=""></div><div class="cft-lb-cap"></div>'
        + '<button type="button" class="cft-lb-nav cft-lb-p" aria-label="Previous">‹</button><button type="button" class="cft-lb-nav cft-lb-n" aria-label="Next">›</button>';
      D.body.appendChild(lb);
      lb.querySelector('.cft-lb-x').onclick = close;
      lb.querySelector('.cft-lb-p').onclick = function () { open(cur - 1); };
      lb.querySelector('.cft-lb-n').onclick = function () { open(cur + 1); };
      lb.addEventListener('click', function (e) { if (e.target === lb || e.target.classList.contains('cft-lb-img')) close(); });
      D.addEventListener('keydown', function (e) {
        if (lb.hidden) return;
        if (e.key === 'Escape') close(); else if (e.key === 'ArrowLeft') open(cur - 1); else if (e.key === 'ArrowRight') open(cur + 1);
      });
    }
    function open(i) {
      if (!lb) build();
      cur = (i + figs.length) % figs.length;
      var f = figs[cur], img = f.querySelector('img'), cap = f.querySelector('figcaption'), lab = f.querySelector('figcaption b');
      lb.querySelector('.cft-lb-img img').src = img.getAttribute('src');
      lb.querySelector('.cft-lb-o').href = img.getAttribute('src');
      lb.querySelector('.cft-lb-t').textContent = (lab ? txt(lab) : 'Figure ' + (cur + 1)) + '  (' + (cur + 1) + '/' + figs.length + ')';
      var c = cap ? cap.cloneNode(true) : null; if (c) { var x = c.querySelector('.cft-figdl'); if (x) x.remove(); }
      lb.querySelector('.cft-lb-cap').innerHTML = c ? c.innerHTML : '';
      lb.querySelector('.cft-lb-p').hidden = lb.querySelector('.cft-lb-n').hidden = figs.length < 2;
      lb.hidden = false; D.documentElement.style.overflow = 'hidden';
    }
    function close() { lb.hidden = true; D.documentElement.style.overflow = ''; }
  }

  /** tautan View Article (DOI) & Google Scholar di tiap rujukan; rujukan kosong dibuang */
  function refLinks(root) {
    [].forEach.call(root.querySelectorAll('.cft-ref-list > li'), function (li) {
      if (!li.textContent.replace(/[\s\u00a0\u2000-\u200b\u2060\ufeff]+/g, '').replace(/^\[?\d+[\].)]?$/, '')) { li.remove(); return; }
      if (li.querySelector('.cft-refx')) return;
      var t = txt(li).replace(/^(\[\d+\]|\d+[.)])\s*/, ''), x = D.createElement('span'); x.className = 'cft-refx';
      var m = t.match(/\b(10\.\d{4,9}\/[^\s"<>]+[^\s"<>.,;)\]])/), has = li.querySelector('a[href*="doi.org"]');
      if (m && !has) x.innerHTML += '<a target="_blank" rel="noopener" href="https://doi.org/' + encodeURI(m[1]) + '">View Article</a>';
      x.innerHTML += '<a target="_blank" rel="noopener" href="https://scholar.google.com/scholar?q=' + encodeURIComponent(t.replace(/https?:\/\/\S+/g, '').slice(0, 250)) + '">Google Scholar</a>';
      li.appendChild(x);
    });
  }

  /** nomor [1], [2,3], [1–3] yang diketik biasa di teks -> tautan ke daftar pustaka + pratinjau */
  function plainCites(root) {
    var refs = root.querySelectorAll('.cft-ref-list > li'); if (!refs.length) return;
    var byNum = {};
    [].forEach.call(refs, function (li, i) { var l = li.querySelector('.cft-ref-label'), n = l ? parseInt(l.textContent.replace(/\D/g, ''), 10) : i + 1; byNum[n || i + 1] = li; });
    var text = root.querySelector('.cft-text'); if (!text) return;
    var w = D.createTreeWalker(text, NodeFilter.SHOW_TEXT, { acceptNode: function (n) {
      if (!/\[\s*\d/.test(n.nodeValue)) return NodeFilter.FILTER_REJECT;
      return n.parentNode.closest('.cft-refs,a,math,h2,h3,h4,h5') ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT; } });
    var nodes = []; while (w.nextNode()) nodes.push(w.currentNode);
    nodes.forEach(function (n) {
      var html = n.nodeValue.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/\[(\s*\d+(?:\s*[,;–—-]\s*\d+)*\s*)\]/g, function (all, inner) {
        var nums = [];
        inner.split(/[,;]/).forEach(function (p) {
          var r = p.split(/[–—-]/).map(function (s) { return parseInt(s, 10); });
          if (r.length === 2 && r[1] >= r[0] && r[1] - r[0] < 50) { for (var k = r[0]; k <= r[1]; k++) nums.push(k); } else nums.push(r[0]);
        });
        if (!nums.length || !nums.every(function (k) { return byNum[k]; })) return all;
        return '<a class="cft-xref cft-xref-bibr cft-cit" href="#' + byNum[nums[0]].id + '" data-refs="' + nums.join(',') + '">' + all + '</a>';
      });
      if (html.indexOf('cft-cit') < 0) return;
      var s = D.createElement('span'); s.innerHTML = html;
      var fr = D.createDocumentFragment(); while (s.firstChild) fr.appendChild(s.firstChild);
      n.parentNode.replaceChild(fr, n);
    });
    // pratinjau untuk rentang [1–3]: tampilkan semua rujukannya
    var tip = null;
    function hide() { if (tip) { tip.remove(); tip = null; } }
    text.addEventListener('mouseover', function (e) {
      var a = e.target.closest('a.cft-cit'); if (!a || a.getAttribute('data-refs').indexOf(',') < 0) return;
      setTimeout(function () {
        D.querySelectorAll('.cft-tip').forEach(function (t) { t.remove(); });
        hide(); tip = D.createElement('div'); tip.className = 'cft-tip';
        a.getAttribute('data-refs').split(',').forEach(function (k) {
          var c = byNum[k].cloneNode(true), x = c.querySelector('.cft-refx'); if (x) x.remove();
          var p = D.createElement('p'); p.style.margin = '0 0 .4em'; p.innerHTML = c.innerHTML; tip.appendChild(p);
        });
        D.body.appendChild(tip);
        var r = a.getBoundingClientRect(), wd = Math.min(400, window.innerWidth - 20); tip.style.width = wd + 'px';
        tip.style.left = Math.max(10, Math.min(window.innerWidth - wd - 10, r.left)) + window.scrollX + 'px';
        tip.style.top = (window.scrollY + r.bottom + 6) + 'px';
      }, 0);
    });
    text.addEventListener('mouseout', function (e) { if (e.target.closest('a.cft-cit')) hide(); });
    window.addEventListener('scroll', hide, { passive: true });
  }

  /** tombol "Contents" mengambang saat membaca teks lengkap */
  function floatToc(root, sec) {
    var toc = root.querySelector('.cft-toc'); if (!toc || !('IntersectionObserver' in window)) return;
    var btn = D.createElement('button'); btn.type = 'button'; btn.className = 'cft-fab'; btn.hidden = true;
    btn.innerHTML = '☰ <span>Contents</span>';
    var panel = D.createElement('nav'); panel.className = 'cft-drawer'; panel.hidden = true; panel.setAttribute('aria-label', 'Contents');
    panel.innerHTML = '<p class="cft-toc-h">Contents</p>' + toc.querySelector('ol').outerHTML;
    D.body.appendChild(btn); D.body.appendChild(panel);
    btn.addEventListener('click', function (e) { e.stopPropagation(); panel.hidden = !panel.hidden; });
    panel.addEventListener('click', function (e) {
      var a = e.target.closest('a'); if (!a) return;
      e.preventDefault(); panel.hidden = true;
      var t = D.getElementById(a.getAttribute('href').slice(1)); if (t) t.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
    D.addEventListener('click', function (e) { if (!panel.hidden && !panel.contains(e.target)) panel.hidden = true; });
    var inSec = false, tocVis = true;
    function upd() { btn.hidden = !(inSec && !tocVis); if (btn.hidden) panel.hidden = true; }
    new IntersectionObserver(function (es) { inSec = es[0].isIntersecting; upd(); }).observe(sec);
    new IntersectionObserver(function (es) { tocVis = es[0].isIntersecting; upd(); }).observe(toc);
  }

  /* pratinjau referensi saat kursor di atas [1] */
  function refTips(root) {
    var tip = null;
    function hide() { if (tip) { tip.remove(); tip = null; } }
    root.addEventListener('mouseover', function (e) {
      var a = e.target.closest('.cft-xref-bibr');
      if (!a) return;
      var ref = D.getElementById(a.getAttribute('href').slice(1));
      if (!ref) return;
      hide();
      tip = D.createElement('div'); tip.className = 'cft-tip'; tip.setAttribute('role', 'tooltip');
      tip.innerHTML = ref.innerHTML;   // isi referensi sudah disaring di server
      D.body.appendChild(tip);
      var r = a.getBoundingClientRect(), w = tip.offsetWidth;
      tip.style.left = Math.max(8, Math.min(window.scrollX + r.left, window.scrollX + D.documentElement.clientWidth - w - 8)) + 'px';
      tip.style.top = (window.scrollY + r.bottom + 6) + 'px';
    });
    root.addEventListener('mouseout', function (e) { if (e.target.closest('.cft-xref-bibr')) hide(); });
    window.addEventListener('scroll', hide, { passive: true });
  }

  /* tandai bagian yang sedang dibaca di daftar isi */
  function activeToc(root) {
    var links = root.querySelectorAll('.cft-toc a');
    if (!links.length || !('IntersectionObserver' in window)) return;
    var map = {};
    [].forEach.call(links, function (l) { map[l.getAttribute('href').slice(1)] = l; });
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (!en.isIntersecting) return;
        [].forEach.call(links, function (l) { l.classList.remove('is-active'); });
        var l = map[en.target.id]; if (l) l.classList.add('is-active');
      });
    }, { rootMargin: '0px 0px -70% 0px' });
    Object.keys(map).forEach(function (id) { var s = D.getElementById(id); if (s) io.observe(s); });
  }

  /* rumus TeX (bila ada) */
  function loadMathJax() {
    if (window.MathJax) return;
    window.MathJax = { tex: { inlineMath: [['\\(', '\\)']], displayMath: [['\\[', '\\]']] }, options: { processHtmlClass: 'cft' }, startup: { typeset: true } };
    var s = D.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/mathjax@3/es5/tex-chtml.js';
    s.async = true; s.id = 'cft-mathjax';
    D.head.appendChild(s);
  }
})();
