/* Octavo Theme: gives lists of links in the sidebar the look of the theme, lets wide tables scroll, marks the open page in the menu, and search by year on the home page. */
(function () {
  function bare(el) { var c = el.cloneNode(true); [].forEach.call(c.querySelectorAll('a, style, script'), function (x) { x.remove(); }); return c.textContent.replace(/[\s\u00a0|\u2022\u00b7\u203a\u00bb>-]+/g, ''); }
  function kids(el, tag) { return [].filter.call(el.children, function (x) { return tag.test(x.tagName); }); }
  // sub-items open beside the block, where there is room, and below the item on small screens
  var mouse = false, W = 250;
  function show(x, on) {
    x.classList.toggle('is-open', on); var b = x.querySelector('.oc-more'), u = kids(x, /^(UL|OL)$/)[0]; if (b) b.setAttribute('aria-expanded', on ? 'true' : 'false');
    u.style.top = ''; if (!on || !x.classList.contains('is-fly')) return;
    var r = u.getBoundingClientRect(), up = Math.min(r.bottom + 12 - window.innerHeight, r.top - 90); if (up > 0) u.style.top = -up + 'px';
  }
  function place(x) {
    var c = (x.closest('.pkp_block') || x).getBoundingClientRect(), w = document.documentElement.clientWidth, r = w >= 768 && w - c.right >= W + 4, l = w >= 768 && !r && c.left >= W + 4;
    x.classList.toggle('is-fly', r || l); x.classList.toggle('is-left', l); return r || l;
  }
  function fly(x, sub) {
    var t; place(x);
    x.addEventListener('pointerenter', function (e) { mouse = e.pointerType === 'mouse'; clearTimeout(t); if (mouse && place(x)) show(x, true); });
    x.addEventListener('pointerleave', function (e) { if (e.pointerType === 'mouse' && x.classList.contains('is-fly')) t = setTimeout(function () { show(x, false); }, 220); });
    x.addEventListener('focusout', function (e) { if (x.classList.contains('is-fly') && e.relatedTarget && !x.contains(e.relatedTarget)) show(x, false); });
    x.addEventListener('keydown', function (e) { if (e.key === 'Escape' && x.classList.contains('is-fly') && x.classList.contains('is-open')) { show(x, false); x.querySelector('.oc-more').focus(); } });
    document.addEventListener('click', function (e) { if (x.classList.contains('is-fly') && !x.contains(e.target)) show(x, false); });
    window.addEventListener('resize', function () { var was = x.classList.contains('is-fly'); if (place(x) !== was) show(x, false); });
  }
  function menu(ul) {
    var li = kids(ul, /^LI$/); if (!li.length || ul.querySelector('a img') || bare(ul).length > 12 || !li.every(function (x) { return x.querySelector('a'); })) return false;
    // class names of an older theme would hide the sub-items or float them outside the block
    ul.removeAttribute('class'); ul.removeAttribute('style'); [].forEach.call(ul.querySelectorAll('ul, ol, li'), function (y) { y.removeAttribute('class'); y.removeAttribute('style'); });
    ul.classList.add('oc-links');
    [].forEach.call(ul.querySelectorAll('li'), function (x) {
      var sub = kids(x, /^(UL|OL)$/)[0], a = x.querySelector('a');
      [].forEach.call(kids(x, /^INPUT$/), function (i) { i.classList.add('oc-hide'); i.tabIndex = -1; });
      if (!sub || sub.contains(a)) return;
      x.classList.add('has-sub');
      var b = document.createElement('button'); b.type = 'button'; b.className = 'oc-more'; b.setAttribute('aria-label', a.textContent.trim()); b.setAttribute('aria-expanded', 'false');
      function flip(e) { if (e) { e.preventDefault(); e.stopPropagation(); } show(x, x.classList.contains('is-fly') && mouse && e && e.detail ? true : !x.classList.contains('is-open')); }
      b.addEventListener('click', flip); x.insertBefore(b, sub);
      if (/^(#.*|javascript:.*|)$/i.test(a.getAttribute('href') || '')) a.addEventListener('click', flip);
      if ([].some.call(sub.querySelectorAll('a[href]'), function (s) { return s.href.split(/[?#]/)[0] === location.href.split(/[?#]/)[0] && !/^#/.test(s.getAttribute('href')); })) { x.classList.add('has-now'); if (x.parentNode !== ul || !place(x)) flip(); }
      if (x.parentNode === ul) fly(x, sub);
    });
    return true;
  }
  [].forEach.call(document.querySelectorAll('.pkp_structure_sidebar .block_custom .content'), function (c) {
    if (!c.textContent.trim() && !c.querySelector('img, svg, canvas, iframe, video, object, embed, input, button')) { var k = c.closest('.pkp_block'); setTimeout(function () { if (!c.textContent.trim() && !c.querySelector('img, svg, canvas, iframe, video, object')) k.hidden = true; }, c.querySelector('[id]') ? 1500 : 0); return; }
    if (c.querySelector('style, table, form, iframe')) return;
    var done = 0; [].forEach.call(c.querySelectorAll('ul, ol'), function (u) { if (!u.parentNode.closest('ul, ol') && menu(u)) done++; });
    if (!done && !c.querySelector('ul, ol, img, [style*="background"]') && c.querySelectorAll('a').length > 2 && bare(c).length < 12) { var d = document.createElement('div'); d.className = 'oc-loose'; while (c.firstChild) d.appendChild(c.firstChild); c.appendChild(d); }
  });
})();
(function () {
  // only the menu row stays in view when the name has its own row
  var h = document.querySelector('.oc-masthead.oc-sticky .pkp_structure_head'), r = h && h.querySelector('.pkp_navigation_primary_row');
  function up() { h.style.setProperty('--oc-up', -Math.max(0, r.offsetTop) + 'px'); }
  if (r) { up(); window.addEventListener('load', up); window.addEventListener('resize', up); }
})();
(function () {
  function fit() {
    [].forEach.call(document.querySelectorAll('.pkp_structure_main table, .block_custom table, .pkp_footer_content table'), function (t) {
      var box = t.parentNode; if (t.parentNode.closest('table, .oc-scroll, .ow-page') || t.offsetWidth <= box.clientWidth + 1 || getComputedStyle(box).overflowX !== 'visible') return;
      var d = document.createElement('div'); d.className = 'oc-scroll'; d.tabIndex = 0; box.insertBefore(d, t); d.appendChild(t);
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
  // cards or a list; the choice of the reader is kept in this browser
  var box = document.querySelector('.oc-arts'), v = box && box.querySelector('.oc-views'), K = 'octavo-view';
  if (!v) return;
  function set(x) { box.classList.toggle('is-list', x === 'list'); box.classList.toggle('is-grid', x !== 'list'); [].forEach.call(v.children, function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-view') === x ? 'true' : 'false'); }); }
  v.hidden = false;
  try { if (!/[?&]ocpreview=/.test(location.search) && localStorage.getItem(K)) set(localStorage.getItem(K)); } catch (e) {}
  v.addEventListener('click', function (e) { var b = e.target.closest('button'); if (!b) return; set(b.getAttribute('data-view')); try { localStorage.setItem(K, b.getAttribute('data-view')); } catch (x) {} });
})();
