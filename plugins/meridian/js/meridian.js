/* Meridian Theme: gives lists of links in the sidebar the look of the theme, lets wide tables scroll, marks the open page in the menu, and search by year on the home page. */
(function () {
  function bare(el) { var c = el.cloneNode(true); [].forEach.call(c.querySelectorAll('a, style, script'), function (x) { x.remove(); }); return c.textContent.replace(/[\s\u00a0|\u2022\u00b7\u203a\u00bb>-]+/g, ''); }
  function kids(el, tag) { return [].filter.call(el.children, function (x) { return tag.test(x.tagName); }); }
  function menu(ul) {
    var li = kids(ul, /^LI$/); if (!li.length || ul.querySelector('a img') || bare(ul).length > 12 || !li.every(function (x) { return x.querySelector('a'); })) return false;
    ul.classList.add('md-links');
    [].forEach.call(ul.querySelectorAll('li'), function (x) {
      var sub = kids(x, /^(UL|OL)$/)[0], a = x.querySelector('a');
      [].forEach.call(kids(x, /^INPUT$/), function (i) { i.classList.add('md-hide'); i.tabIndex = -1; });
      if (!sub || sub.contains(a)) return;
      x.classList.add('has-sub');
      var b = document.createElement('button'); b.type = 'button'; b.className = 'md-more'; b.setAttribute('aria-label', a.textContent.trim()); b.setAttribute('aria-expanded', 'false');
      function flip(e) { if (e) { e.preventDefault(); e.stopPropagation(); } b.setAttribute('aria-expanded', x.classList.toggle('is-open') ? 'true' : 'false'); }
      b.addEventListener('click', flip); x.insertBefore(b, sub);
      if (/^(#.*|javascript:.*|)$/i.test(a.getAttribute('href') || '')) a.addEventListener('click', flip);
      if ([].some.call(sub.querySelectorAll('a[href]'), function (s) { return s.href.split(/[?#]/)[0] === location.href.split(/[?#]/)[0] && !/^#/.test(s.getAttribute('href')); })) flip();
    });
    return true;
  }
  [].forEach.call(document.querySelectorAll('.pkp_structure_sidebar .block_custom .content'), function (c) {
    if (c.querySelector('style, table, form, iframe')) return;
    var done = 0; [].forEach.call(c.querySelectorAll('ul, ol'), function (u) { if (!u.parentNode.closest('ul, ol') && menu(u)) done++; });
    if (!done && !c.querySelector('ul, ol, img, [style*="background"]') && c.querySelectorAll('a').length > 2 && bare(c).length < 12) { var d = document.createElement('div'); d.className = 'md-loose'; while (c.firstChild) d.appendChild(c.firstChild); c.appendChild(d); }
  });
})();
(function () {
  // only the menu row stays in view when the name has its own row
  var h = document.querySelector('.md-masthead.md-sticky .pkp_structure_head'), r = h && h.querySelector('.pkp_navigation_primary_row');
  function up() { h.style.setProperty('--md-up', -Math.max(0, r.offsetTop) + 'px'); }
  if (r) { up(); window.addEventListener('load', up); window.addEventListener('resize', up); }
})();
(function () {
  function fit() {
    [].forEach.call(document.querySelectorAll('.pkp_structure_main table, .block_custom table, .pkp_footer_content table'), function (t) {
      var box = t.parentNode; if (t.parentNode.closest('table, .md-scroll, .mw-page') || t.offsetWidth <= box.clientWidth + 1 || getComputedStyle(box).overflowX !== 'visible') return;
      var d = document.createElement('div'); d.className = 'md-scroll'; d.tabIndex = 0; box.insertBefore(d, t); d.appendChild(t);
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', fit); else fit();
  window.addEventListener('load', fit); window.addEventListener('resize', fit);
})();
(function () {
  function p(u) { return u.replace(/[?#].*$/, '').replace(/\/(index)?$/, ''); }
  [].forEach.call(document.querySelectorAll('.pkp_navigation_primary > li > a[href]'), function (a) { if (a.getAttribute('href').charAt(0) !== '#' && p(a.href) === p(location.href)) a.setAttribute('aria-current', 'page'); });
})();
(function () {
  var f = document.querySelector('.md-search'), y = f && f.querySelector('#md-year');
  if (!y) return;
  f.addEventListener('submit', function () {
    [].forEach.call(f.querySelectorAll('input[type=hidden]'), function (i) { i.remove(); });
    if (!y.value) return;
    var v = { dateFromYear: y.value, dateFromMonth: 1, dateFromDay: 1, dateToYear: y.value, dateToMonth: 12, dateToDay: 31 };
    for (var k in v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v[k]; f.appendChild(i); }
  });
})();
