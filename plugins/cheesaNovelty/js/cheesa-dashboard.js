/* CHEESA Theme — dashboard tema. Data awal: #cd-state. Tidak memakai pustaka luar. */
(function () {
  'use strict';
  var D = document, S = JSON.parse(D.getElementById('cd-state').textContent), app = D.getElementById('cd-app');
  var saved = S.values, cur = Object.assign({}, saved), token = S.token, section = null, busy = false, lost = false;
  var KEY = 'cheesaDash:' + S.journal.id + ':' + S.user;

  /* ---------- pembantu ---------- */
  function h(tag, at) {
    var e = D.createElement(tag), i;
    for (var k in at || {}) {
      var v = at[k];
      if (v == null || v === false) continue;
      if (k === 'on') for (var n in v) e.addEventListener(n, v[n]);
      else if (k === 'text') e.textContent = v;
      else if (k === 'value') e.value = v;
      else if (k === 'checked' || k === 'disabled' || k === 'selected' || k === 'hidden') e[k] = !!v;
      else e.setAttribute(k, v === true ? '' : v);
    }
    for (i = 2; i < arguments.length; i++) add(e, arguments[i]);
    return e;
  }
  function add(e, c) {
    if (c == null || c === false) return;
    if (Array.isArray(c)) c.forEach(function (x) { add(e, x); });
    else e.appendChild(c.nodeType ? c : D.createTextNode(c));
  }
  var P = {
    back: 'M19 12H5m6-6-6 6 6 6', color: 'M12 3a9 9 0 1 0 0 18c1.5 0 2-1 1.5-2.2-.6-1.4.3-2.8 1.8-2.8H18a3 3 0 0 0 3-3c0-5.5-4-10-9-10ZM7.500 12h.01M9.500 7.500h.01M14.500 7.500h.01',
    header: 'M3 5h18v14H3zM3 10h18M6 7.500h4', hero: 'M3 5h18v14H3zM6 9h7M6 12h5M15.500 9h2.500v5h-2.500z', footer: 'M3 5h18v14H3zM3 15h18', home: 'M4 11l8-7 8 7v9h-5v-6H9v6H4z',
    article: 'M12 6c-2-1.500-5-2-9-2v14c4 0 7 .5 9 2 2-1.500 5-2 9-2V4c-4 0-7 .5-9 2Zm0 0v14', side: 'M3 5h18v14H3zM9 5v14', page: 'M6 3h8l4 4v14H6zM14 3v4h4M9 12h6M9 16h6',
    link: 'M10 14a4 4 0 0 0 6 0l3-3a4 4 0 0 0-6-6l-1 1M14 10a4 4 0 0 0-6 0l-3 3a4 4 0 0 0 6 6l1-1', people: 'M9 11a3.500 3.500 0 1 0 0-7 3.500 3.500 0 0 0 0 7ZM2.500 20c0-3.500 2.900-6 6.500-6s6.500 2.500 6.500 6M16 4.500a3.500 3.500 0 0 1 0 6.200M18 14.500c2 .8 3.500 2.800 3.500 5.500',
    grid: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z', chart: 'M4 20h16M7 16v-5M12 16V6M17 16v-8',
    index: 'M4 6c0-1.700 3.600-3 8-3s8 1.300 8 3-3.600 3-8 3-8-1.300-8-3Zm0 0v12c0 1.700 3.600 3 8 3s8-1.300 8-3V6M4 12c0 1.700 3.600 3 8 3s8-1.300 8-3', code: 'M8 7l-5 5 5 5M16 7l5 5-5 5', copy: 'M12 4v11m-5-5 5 5 5-5M4 20h16', info: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 11v5M12 8h.01',
    up: 'M6 15l6-6 6 6', down: 'M6 9l6 6 6-6', trash: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5', plus: 'M12 5v14M5 12h14', grip: 'M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01',
    image: 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 5M15.500 9h.01', menu: 'M4 6h16M4 12h16M4 18h16', next: 'M9 6l6 6-6 6', prev: 'M15 6l-6 6 6 6',
    desktop: 'M3 5h18v11H3zM9 20h6M12 16v4', tablet: 'M6 3h12v18H6zM11 18h2', phone: 'M8 3h8v18H8zM11 18h2', out: 'M8 16 17 7M9 7h8v8', check: 'M5 12.500l4.500 4.500L19 7.500', eye: 'M2.500 12S6 5.500 12 5.500 21.500 12 21.500 12 18 18.500 12 18.500 2.500 12 2.500 12ZM12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z', x: 'M6 6l12 12M18 6 6 18'
  };
  function ico(n) {
    var s = D.createElementNS('http://www.w3.org/2000/svg', 'svg'), p = D.createElementNS(s.namespaceURI, 'path');
    s.setAttribute('viewBox', '0 0 24 24'); s.setAttribute('aria-hidden', 'true'); s.setAttribute('class', 'cd-i' + (n === 'grip' ? ' is-dots' : ''));
    p.setAttribute('d', P[n]); s.appendChild(p); return s;
  }
  function btn(label, fn, cls, icon) { return h('button', { type: 'button', class: 'cd-btn ' + (cls || ''), on: { click: fn } }, icon && ico(icon), label); }
  function ibtn(icon, label, fn, off) { return h('button', { type: 'button', class: 'cd-ib', title: label, 'aria-label': label, disabled: off, on: { click: fn } }, ico(icon)); }
  function b64(o) {
    var u = new TextEncoder().encode(JSON.stringify(o)), s = '';
    for (var i = 0; i < u.length; i += 8192) s += String.fromCharCode.apply(null, u.subarray(i, i + 8192));
    return btoa(s).replace(/\+/g, '-').replace(/\//g, '_');
  }
  function copyOf(o) { return JSON.parse(JSON.stringify(o)); }
  var uid = 0;

  /* ---------- server ----------
     Token OJS berganti setelah 1 jam. Bila ditolak, server mengirim token baru dan permintaan diulang otomatis.
     Bila benar-benar keluar dari akun, isian tetap di layar dan di browser sampai pengguna masuk lagi. */
  function fail(msg, code) { var e = new Error(msg); e.code = code; return e; }
  async function api(verb, data, again) {
    var opt = { credentials: 'same-origin', cache: 'no-store' }, r, t, j;
    if (data) { opt.method = 'POST'; opt.body = new URLSearchParams({ csrfToken: token, data: b64(data) }); }
    try { r = await fetch(S.urls.api.replace('VERB', verb), opt); t = await r.text(); } catch (e) { throw fail('The server cannot be reached. Check your internet connection and try again.', 'net'); }
    try { j = JSON.parse(t); } catch (e) { j = null; }
    if (j && j.ok) { if (j.token) token = j.token; if (lost) setLost(false); return j; }
    if (j && j.code === 'csrf' && !again) { token = j.token; return api(verb, data, true); }
    if (j && j.error && j.code !== 'auth') throw fail(j.error);
    if (r.status === 413) throw fail('The data is too large for this server (code 413).');
    if (r.status >= 400 && !(j && 'status' in j) && r.status !== 401) throw fail('The server refused this request (code ' + r.status + '). Your changes are not saved.');
    setLost(true);
    throw fail('You are signed out of OJS.', 'auth');
  }
  function setLost(v) { lost = v; paintBar(); }
  async function recheck() { if (lost) try { var j = await api('state'); if (j.user !== S.user) { location.reload(); return; } say('You are signed in again. You can save now.', 'ok'); refresh(); } catch (e) {} }
  window.addEventListener('focus', recheck);
  setInterval(function () { if (!lost && !D.hidden) api('state').catch(function () {}); }, 10 * 60 * 1000);

  /* ---------- nilai ---------- */
  function dirty() { var o = {}; for (var k in cur) if (cur[k] !== saved[k]) o[k] = cur[k]; return o; }
  function isDirty() { return Object.keys(dirty()).length > 0; }
  function set(k, v) {
    cur[k] = v; note = null; stash(); paintBar(); refresh();
  }
  function stash() { try { var d = dirty(); if (Object.keys(d).length) localStorage.setItem(KEY, JSON.stringify(d)); else localStorage.removeItem(KEY); } catch (e) {} }
  window.addEventListener('beforeunload', function (e) { if (isDirty() || (pageEd && pageEd.touched)) e.preventDefault(); });

  /* ---------- bilah simpan ---------- */
  var barMsg = h('div', { class: 'cd-msg', role: 'status' }), saveBtn = btn('Save', save, 'is-main'), undoBtn = btn('Discard changes', discard);
  var bar = h('div', { class: 'cd-bar' }, barMsg, undoBtn, saveBtn), note = null;
  function say(t, kind) { note = [t, kind]; paintBar(); }
  function paintBar() {
    var n = Object.keys(dirty()).length;
    barMsg.className = 'cd-msg'; barMsg.textContent = '';
    if (lost) {
      barMsg.classList.add('is-warn');
      add(barMsg, ['You are signed out of OJS. Your changes on this page are safe. ', h('a', { href: S.urls.login, target: '_blank', rel: 'opener', text: 'Sign in on a new tab' }), ', then come back here.']);
    } else if (note) { barMsg.classList.add('is-' + note[1]); barMsg.textContent = note[0]; }
    else if (n) barMsg.textContent = n + (n === 1 ? ' unsaved change' : ' unsaved changes');
    saveBtn.disabled = !n || busy; saveBtn.textContent = busy ? 'Saving…' : 'Save'; undoBtn.hidden = !n || busy || lost;
  }
  async function save() {
    var d = dirty(); if (!Object.keys(d).length || busy) return;
    busy = true; note = null; paintBar();
    try { await api('save', { set: d }); for (var k in d) saved[k] = d[k]; stash(); note = ['Saved', 'ok']; refresh(); }
    catch (e) { if (e.code !== 'auth') note = [e.message, 'bad']; }
    busy = false; paintBar();
  }
  function discard() {
    if (!confirm('Discard all unsaved changes?')) return;
    cur = Object.assign({}, saved); note = null; stash(); paintBar(); show(section, true); refresh();
  }
  D.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); if (pageEd) pageEd.save(); else save(); } });

  /* ---------- pratinjau ---------- */
  var frame = h('iframe', { title: 'Site preview', class: 'cd-frame' }), stage = h('div', { class: 'cd-stage' }, frame), W = { desktop: 1280, tablet: 820, phone: 390 }, dev = window.innerWidth < 700 ? 'phone' : 'desktop', timer, seq = 0, keepY = 0;
  var pick = h('select', { class: 'cd-in', 'aria-label': 'Page to preview', on: { change: function () { keepY = 0; go(pick.value); } } });
  var basePreviews = S.previews;
  function fillPick() {
    var v = pick.value, had = pick.options.length; S.previews = basePreviews.concat(S.pages.map(function (p) { return [p.title || p.path, p.url, 'page:' + p.path.toLowerCase()]; }));
    pick.textContent = ''; S.previews.forEach(function (p) { pick.appendChild(h('option', { value: p[1], text: p[0] })); });
    pick.appendChild(h('option', { value: '', text: 'Another page', hidden: true })); // halaman yang dibuka lewat tautan di pratinjau
    if (had) pick.value = v;
  }
  fillPick();
  var devs = h('div', { class: 'cd-devs', role: 'group', 'aria-label': 'Screen size' }, [['desktop', 'Desktop'], ['tablet', 'Tablet'], ['phone', 'Phone']].map(function (x) {
    return h('button', { type: 'button', 'aria-label': x[1], title: x[1], 'aria-pressed': x[0] === dev ? 'true' : 'false', on: { click: function () {
      dev = x[0]; [].forEach.call(devs.children, function (b) { b.setAttribute('aria-pressed', b === this ? 'true' : 'false'); }, this); fit();
    } } }, ico(x[0]));
  }));
  var pv = h('section', { class: 'cd-pv', 'aria-label': 'Preview' }, h('div', { class: 'cd-pvbar' }, pick, devs, h('a', { class: 'cd-site', href: S.urls.site, target: '_blank', rel: 'noopener' }, 'View the site', ico('out')), h('button', { type: 'button', class: 'cd-ib cd-pvx', 'aria-label': 'Close preview', on: { click: function () { app.classList.remove('is-pv'); } } }, ico('x'))), stage);
  function mark(u) { var x = new URL(u, location.href); x.searchParams.set('chpreview', '1'); return x.href; }
  function go(u) { stage.classList.add('is-load'); frame.contentWindow.location.replace(mark(u)); }
  function fit() {
    var w = stage.clientWidth, hh = stage.clientHeight; if (!w) return;
    var z = Math.min(1, w / W[dev]);
    frame.style.width = Math.max(W[dev], dev === 'desktop' ? w : 0) + 'px'; frame.style.height = hh / z + 'px'; frame.style.transform = 'scale(' + z + ')'; stage.classList.toggle('is-dev', dev !== 'desktop');
  }
  new ResizeObserver(fit).observe(stage);
  frame.addEventListener('load', function () {
    var d; stage.classList.remove('is-load');
    try { d = frame.contentDocument; if (!d || d.URL === 'about:blank') return; frame.contentWindow.scrollTo(0, keepY); } catch (e) { return; }
    readCols(d);
    [].forEach.call(d.querySelectorAll('.pkp_block .title'), function (t) { var s = t.textContent.replace(/\s+/g, ' ').trim(); if (s && blocks.indexOf(s) < 0) { blocks.push(s); paintBlocks(); } });
    d.addEventListener('click', function (e) {   // tetap di mode pratinjau saat tautan diklik
      var a = e.target.closest && e.target.closest('a[href]'); if (!a || e.defaultPrevented) return;
      var raw = a.getAttribute('href'); if (raw.charAt(0) === '#') return;
      e.preventDefault();
      if (a.origin !== location.origin || a.target === '_blank') { if (/^https?:/.test(a.href)) window.open(a.href, '_blank', 'noopener'); return; }
      keepY = 0; pick.value = ''; go(a.href);
    });
  });
  var blocks = [], dl = h('datalist', { id: 'cd-blocks' });
  function paintBlocks() { dl.textContent = ''; blocks.forEach(function (b) { dl.appendChild(h('option', { value: b })); }); }
  function refresh() { clearTimeout(timer); timer = setTimeout(push, 500); }
  async function push() {
    var me = ++seq;
    try { await api('draft', { set: dirty() }); } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); return; }
    if (me !== seq) return;
    var u = pick.value;
    try { var l = frame.contentWindow.location.href; if (/^http/.test(l)) { keepY = frame.contentWindow.scrollY; if (!pick.value) u = l; } } catch (e) {}
    go(u);
  }
  function previewOf(kind) {
    var i = S.previews.findIndex(function (p) { return p[2] === kind; });
    if (i < 0 || pick.selectedIndex === i) return;
    pick.selectedIndex = i; keepY = 0; go(pick.value);
  }

  /* ---------- isian ---------- */
  function row(label, help, ctl, id, wide) {
    return h('div', { class: 'cd-row' + (wide ? ' is-wide' : '') }, h('div', { class: 'cd-lab' }, label && h('label', id ? { for: id, text: label } : { text: label }), help && h('p', { id: id && id + '-h', text: help })), ctl);
  }
  function switchRow(label, help, on, fn) {
    var id = 'f' + (++uid), b = h('button', { type: 'button', role: 'switch', id: id, class: 'cd-sw', 'aria-checked': on ? 'true' : 'false', on: { click: function () { on = !on; b.setAttribute('aria-checked', on ? 'true' : 'false'); fn(on); } } });
    return h('div', { class: 'cd-row is-switch' }, h('div', { class: 'cd-lab' }, h('label', { for: id, text: label }), help && h('p', { text: help })), b);
  }
  function text(v, fn, at) { return h('input', Object.assign({ type: 'text', class: 'cd-in', value: v == null ? '' : v, on: { input: function () { fn(this.value); } } }, at)); }
  function area(v, fn, at) { return h('textarea', Object.assign({ class: 'cd-in', rows: 4, value: v || '', on: { input: function () { fn(this.value); } } }, at)); }
  function select(v, opts, fn, at) { return h('select', Object.assign({ class: 'cd-in', on: { change: function () { fn(this.value); } } }, at), opts.map(function (o) { return h('option', { value: o[0], text: o[1], selected: String(o[0]) === String(v) }); })); }
  function hex(v) { v = (v || '').trim(); if (/^#[0-9a-f]{3}$/i.test(v)) v = '#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3]; return /^#[0-9a-f]{6}$/i.test(v) ? v.toLowerCase() : ''; }
  function color(v, fn, id, empty) {
    var t = text(v, function (x) { var c = hex(x); t.setAttribute('aria-invalid', x && !c || !x && !empty ? 'true' : 'false'); if (c) { p.value = c; fn(x.trim()); } else if (!x && empty) fn(''); }, { id: id, spellcheck: 'false', placeholder: empty || '' });
    var p = h('input', { type: 'color', class: 'cd-col', 'aria-label': 'Pick a colour', value: hex(v) || '#030271', on: { input: function () { t.value = p.value; t.setAttribute('aria-invalid', 'false'); fn(p.value); } } });
    return h('div', { class: 'cd-two' }, p, t);
  }
  /** Gambar dikecilkan di browser dulu (maks. 480px) supaya folder server dan backup tidak membengkak. */
  function image(v, fn, big) {
    var ph = h('span', { class: 'cd-ph' }), f = h('input', { type: 'file', accept: 'image/png,image/jpeg,image/webp', hidden: true });
    var u = text(v, function (x) { fn(x.trim()); draw(x.trim()); }, { placeholder: 'https://…', 'aria-label': 'Image address' }), up = btn('Upload', function () { f.click(); });
    function draw(x) {
      ph.textContent = ''; if (!x) return;
      var m = x.match(/^https:\/\/drive\.google\.com\/(?:file\/d\/|open\?id=)([\w-]{10,})/);
      ph.appendChild(h('img', { src: m ? 'https://drive.google.com/thumbnail?id=' + m[1] + '&sz=w400' : x, alt: '', referrerpolicy: 'no-referrer' }));
    }
    f.addEventListener('change', async function () {
      var file = f.files[0]; f.value = ''; if (!file) return;
      up.disabled = true; up.textContent = 'Uploading…';
      try {
        var b = await createImageBitmap(file).catch(function () { throw fail('The image cannot be read. Use JPG, PNG or WebP.'); }), z = Math.min(1, (big || 480) / Math.max(b.width, b.height));
        var c = h('canvas', { width: Math.max(1, Math.round(b.width * z)), height: Math.max(1, Math.round(b.height * z)) }); c.getContext('2d').drawImage(b, 0, 0, c.width, c.height);
        var d = c.toDataURL('image/webp', .86); if (d.indexOf('data:image/webp')) d = c.toDataURL('image/png');
        var r = await api('upload', { image: d }); u.value = r.url; fn(r.url); draw(r.url);
      } catch (e) { say(e.message, 'bad'); }
      up.disabled = false; up.textContent = 'Upload';
    });
    draw(v);
    return h('div', { class: 'cd-img' }, ph, h('div', null, h('div', { class: 'cd-btns' }, up, btn('Clear', function () { u.value = ''; fn(''); draw(''); })), u, f));
  }

  /** Daftar yang bisa ditambah, dihapus, dan diurutkan (tombol panah atau seret pegangan). */
  function list(items, o) {
    var box = h('div', { class: 'cd-list' }), open = -1, drag = -1;
    function done(re) { o.change(items); if (re) draw(); }
    function move(a, b) { if (b < 0 || b >= items.length || a === b) return; var x = items.splice(a, 1)[0]; items.splice(b, 0, x); if (open === a) open = b; else if (open > -1) open = -1; done(true); }
    function draw(focus) {
      box.textContent = '';
      if (!items.length && o.empty) box.appendChild(h('p', { class: 'cd-empty', text: o.empty }));
      items.forEach(function (it, i) {
        var head = o.head ? o.head(it) : null, isOpen = open === i, el;
        var tools = [ibtn('up', 'Move up', function () { move(i, i - 1); }, i === 0), ibtn('down', 'Move down', function () { move(i, i + 1); }, i === items.length - 1),
          ibtn('trash', 'Delete', function () { if (o.confirm && !confirm(o.confirm(it))) return; items.splice(i, 1); open = -1; done(true); })];
        var grip = h('span', { class: 'cd-grip', draggable: 'true', title: 'Drag to reorder', on: { dragstart: function (e) { drag = i; e.dataTransfer.effectAllowed = 'move'; e.dataTransfer.setData('text/plain', ''); e.dataTransfer.setDragImage(el, 10, 10); }, dragend: function () { drag = -1; } } }, ico('grip'));
        el = h('div', { class: 'cd-item' + (isOpen ? ' is-open' : ''), on: { dragover: function (e) { if (drag > -1) { e.preventDefault(); el.classList.add('is-over'); } }, dragleave: function () { el.classList.remove('is-over'); }, drop: function (e) { if (drag < 0) return; e.preventDefault(); var d = drag; drag = -1; el.classList.remove('is-over'); move(d, i); } } });
        if (head) {
          var headBox = h('button', { type: 'button', class: 'cd-sum', 'aria-expanded': isOpen ? 'true' : 'false', on: { click: function () { open = isOpen ? -1 : i; draw(); } } }, head);
          add(el, h('div', { class: 'cd-line' }, grip, headBox, tools));
          if (isOpen) add(el, h('div', { class: 'cd-body' }, o.body(it, function () { o.change(items); headBox.textContent = ''; add(headBox, o.head(it)); })));
        } else add(el, h('div', { class: 'cd-line' }, grip, h('div', { class: 'cd-cells' }, o.body(it, function (v) { if (v !== undefined) items[i] = v; o.change(items); })), tools));
        box.appendChild(el);
      });
      box.appendChild(btn(o.add, function () { items.push(o.make()); if (o.head) open = items.length - 1; draw(true); }, 'is-add', 'plus'));
      if (focus) { var all = box.querySelectorAll('.cd-item'), f = all.length && all[all.length - 1].querySelector('input:not([type=file]):not([type=color]), select'); if (f) f.focus(); }
    }
    draw(); return box;
  }
  /** "a|b|c" per baris <-> daftar */
  function lines(k, cols, o) {
    var items = (cur[k] || '').split(/\r?\n/).filter(function (l) { return l.trim(); }).map(function (l) { var p = l.split('|').map(function (x) { return x.trim(); }); while (p.length < cols.length) p.push(''); return p; });
    return list(items, {
      add: o.add, empty: o.empty, make: function () { return cols.map(function () { return ''; }); },
      change: function (a) { set(k, a.filter(function (r) { return r.join(''); }).map(function (r) { return r.map(function (x) { return x.replace(/\|/g, ' ').trim(); }).join('|').replace(/\|+$/, ''); }).join('\n')); },
      body: function (r, ch) { return cols.map(function (c, j) { var fn = function (v) { r[j] = v; ch(); }; return h('div', { class: 'cd-cell' }, h('span', { class: 'cd-mini', text: c[0] }), c[1] === 'image' ? image(r[j], fn) : text(r[j], fn, { placeholder: c[1] || '', 'aria-label': c[0], list: c[2] })); }); }
    });
  }
  function regMenu(k) {
    var all = (cur[k] || '').split(/\r?\n/).filter(function (l) { return l.indexOf('|') > 0; }).map(function (l) { var kid = /^\s*-/.test(l), p = l.replace(/^[\s-]+/, '').split('|'); return { kid: kid, t: p[0].trim(), u: p.slice(1).join('|').trim() }; });
    var m = all.filter(function (x) { return !x.kid; })[0] || { t: '', u: '' }, kids = all.filter(function (x) { return x.kid; }).map(function (x) { return [x.t, x.u]; });
    function out() { var c = function (x) { return x.replace(/[|\n]/g, ' ').trim(); }; set(k, m.t.trim() ? [c(m.t) + '|' + m.u.trim()].concat(kids.filter(function (r) { return r[0].trim(); }).map(function (r) { return '- ' + c(r[0]) + '|' + r[1].trim(); })).join('\n') : ''); }
    return h('div', { class: 'cd-stack' }, h('div', { class: 'cd-cells' }, h('div', { class: 'cd-cell' }, h('span', { class: 'cd-mini', text: 'Button text' }), text(m.t, function (v) { m.t = v; out(); }, { 'aria-label': 'Button text', placeholder: 'Register' })), h('div', { class: 'cd-cell' }, h('span', { class: 'cd-mini', text: 'Address' }), text(m.u, function (v) { m.u = v; out(); }, { 'aria-label': 'Button address', placeholder: 'https://…' }))),
      h('span', { class: 'cd-mini', text: 'Dropdown items (optional)' }), list(kids, { add: 'Add a dropdown item', make: function () { return ['', '']; }, change: out, body: function (r, ch) { return [['Text', 'Author'], ['Address', 'https://…']].map(function (c, j) { return h('div', { class: 'cd-cell' }, h('span', { class: 'cd-mini', text: c[0] }), text(r[j], function (v) { r[j] = v; ch(); }, { placeholder: c[1], 'aria-label': c[0] })); }); } }));
  }
  /* ---------- dewan editor & reviewer ---------- */
  var people = 'chBoard';   // daftar yang sedang dibuka: chBoard (editor) atau chReviewers
  function readPeople(k) { try { var a = JSON.parse(cur[k] || '[]'); return Array.isArray(a) ? a : []; } catch (e) { return []; } }
  function board() {
    var items = readPeople(people), rev = people === 'chReviewers';
    var cc = [['', 'Choose a country']].concat(Object.keys(S.countries).map(function (c) { return [c, S.countries[c]]; }).sort(function (a, b) { return a[1].localeCompare(b[1]); }));
    function fld(label, ctl, help) { return row(label, help, ctl); }
    return list(items, {
      add: rev ? 'Add a reviewer' : 'Add an editor', empty: rev ? 'No reviewers yet.' : 'No editors yet. The first one gets the large card.', make: function () { return { name: '' }; },
      confirm: function (p) { return 'Remove ' + (p.name || 'this person') + ' from the list?'; },
      change: function (a) { set(people, JSON.stringify(a)); count(); },
      head: function (p) { return [h('span', { class: 'cd-ph is-sm' }, p.photo ? h('img', { src: p.photo, alt: '', loading: 'lazy', referrerpolicy: 'no-referrer' }) : (p.name || '?').charAt(0)), h('span', { class: 'cd-who' }, h('b', { text: p.name || 'No name yet' }), h('small', { text: p.role || (rev ? p.aff || '' : 'No role yet') }))]; },
      body: function (p, ch) {
        function t(k, ph) { return text(p[k], function (v) { p[k] = v; ch(); }, { placeholder: ph || '' }); }
        return [fld('Name', t('name')), fld('Role', t('role', rev ? '' : 'Editor in Chief'), rev ? 'Optional.' : 'People with the same role are shown together.'), fld('Institution', t('aff')), fld('Country', select(p.cc, cc, function (v) { p.cc = v; ch(); }), 'The flag is added automatically.'),
          fld('Photo', image(p.photo, function (v) { p.photo = v; ch(); }), 'Upload a photo, or paste a Google Drive link that anyone can view.'), fld('ORCID iD', t('orcid', '0000-0000-0000-0000')), fld('Google Scholar profile', t('scholar', 'https://…')), fld('Scopus profile', t('scopus', 'https://…')), fld('SINTA profile', t('sinta', 'https://…')),
          fld('Other profiles', area(p.other, function (v) { p.other = v; ch(); }, { rows: 3 }), 'One address per line, for example Web of Science or ResearchGate.')].map(function (r) { var l = r.querySelector('label'), c = r.querySelector('.cd-in'); if (l && c && !c.id) { c.id = 'f' + (++uid); l.htmlFor = c.id; } return r; })
          .concat(h('div', { class: 'cd-row' }, btn(rev ? 'Move to editors' : 'Move to reviewers', function () {
            var from = readPeople(people), n = items.indexOf(p), other = rev ? 'chBoard' : 'chReviewers', to = readPeople(other);
            to.push(from.splice(n, 1)[0]); cur[people] = JSON.stringify(from); set(other, JSON.stringify(to)); say((p.name || 'This person') + (rev ? ' moved to editors' : ' moved to reviewers'), 'ok'); show('board', true);
          })));
      }
    });
  }
  var tabBox = h('div', { class: 'cd-seg', role: 'group', 'aria-label': 'List' });
  function count() {
    tabBox.textContent = '';
    [['chBoard', 'Editors'], ['chReviewers', 'Reviewers']].forEach(function (x) { tabBox.appendChild(h('button', { type: 'button', 'aria-pressed': x[0] === people ? 'true' : 'false', on: { click: function () { if (people === x[0]) return; people = x[0]; show('board', true); boardPreview(); } } }, x[1] + ' (' + readPeople(x[0]).length + ')')); });
  }
  function boardPreview() { var k = cur[people === 'chBoard' ? 'chBoardPage' : 'chReviewersPage']; if (k || people === 'chBoard') previewOf(k ? 'page:' + k.toLowerCase() : 'team'); }
  function pageSelect(k, label, help) {
    var o = [['', 'None']].concat(S.pages.map(function (p) { return [p.path, p.title + ' (/' + p.path + ')']; }));
    if (cur[k] && !S.pages.some(function (p) { return p.path === cur[k]; })) o.push([cur[k], '/' + cur[k]]);
    var id = 'f' + (++uid);
    return row(label, help, select(cur[k], o, function (v) { set(k, v); boardPreview(); }, { id: id }), id);
  }
  function importer() {
    var rev = people === 'chReviewers', re = rev ? /review|mitra bestari/i : /editor|dewan/i, src = S.pages.map(function (p) { return [p.id, p.title + ' (/' + p.path + ')']; });
    if (!rev) src.push(['team', 'Editorial Team text from OJS (Settings > Journal)']);
    var hit = S.pages.filter(function (p) { return re.test(p.title + ' ' + p.path); }).sort(function (a, b) { return (/team|reviewer/i.test(b.title) ? 1 : 0) - (/team|reviewer/i.test(a.title) ? 1 : 0); })[0], from = hit ? hit.id : src.length ? src[0][0] : '';
    if (!src.length) return null;
    var go2 = btn('Import', async function () {
      go2.disabled = true;
      try {
        var pg = (await api('pageGet', { id: from })).page, html = pg.content[S.lang] || pg.content[Object.keys(pg.content)[0]] || '', found = findPeople(html), have = readPeople(people);
        if (!found.length) throw fail('No people were recognised on this page. Names need to be in bold, followed by the institution.');
        var names = {}; have.forEach(function (p) { names[(p.name || '').toLowerCase()] = 1; });
        var fresh = found.filter(function (p) { return !names[p.name.toLowerCase()]; });
        cur[people] = JSON.stringify(have.concat(fresh));
        var k = rev ? 'chReviewersPage' : 'chBoardPage'; if (pg.path) cur[k] = pg.path; else cur.chBoardTeam = 'on';
        set(people, cur[people]); show('board', true); boardPreview();
        say(fresh.length + (rev ? ' reviewers' : ' editors') + ' imported' + (found.length > fresh.length ? ', ' + (found.length - fresh.length) + ' were already in the list' : '') + '. Check the list, then click Save.', 'ok');
      } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
      go2.disabled = false;
    });
    return free('Import from a page', 'Reads the names, roles, institutions, photos and profile links from a page you already have. The text of that page is kept.', h('div', { class: 'cd-two' }, select(from, src, function (v) { from = v; }, { 'aria-label': 'Page to import from' }), go2));
  }
  var CC = { 'south korea': 'KR', 'republic of korea': 'KR', korea: 'KR', taiwan: 'TW', vietnam: 'VN', 'viet nam': 'VN', iran: 'IR', russia: 'RU', uk: 'GB', 'united kingdom': 'GB', england: 'GB', scotland: 'GB', usa: 'US', 'united states': 'US', 'united states of america': 'US', tanzania: 'TZ', 'brunei': 'BN', 'brunei darussalam': 'BN', turkey: 'TR', 'türkiye': 'TR', turkiye: 'TR', 'czech republic': 'CZ', 'hong kong': 'HK', macau: 'MO', syria: 'SY', laos: 'LA', bolivia: 'BO', venezuela: 'VE', moldova: 'MD', palestine: 'PS', 'ivory coast': 'CI', 'the netherlands': 'NL', uae: 'AE', 'p.r. china': 'CN', 'pr china': 'CN' };
  function ccOf(name) {
    var n = name.toLowerCase().replace(/[.\s]+$/, '').trim(); if (CC[n]) return CC[n];
    for (var c in S.countries) if (S.countries[c].toLowerCase() === n) return c;
    return '';
  }
  /** Baca daftar orang dari isi halaman: judul bagian = peran, teks tebal = nama, sisa baris = institusi & negara, tautan = profil. */
  function findPeople(html) {
    var doc = new DOMParser().parseFromString(html, 'text/html'), lines = [], L = null;
    function nl(x) { if (L && (L.t.trim() || L.a.length || L.img.length)) lines.push(L); L = { t: '', b: '', rest: '', a: [], img: [], h: false }; if (x) lines.push(x); }
    var BLOCK = /^(P|DIV|H[1-6]|LI|UL|OL|TABLE|TR|TD|TH|TBODY|SECTION|ARTICLE|FIGURE|BLOCKQUOTE)$/;
    (function walk(n, bold, link) {
      [].forEach.call(n.childNodes, function (c) {
        if (c.nodeType === 3) { var t = c.nodeValue.replace(/[\s\u00a0]+/g, ' '); L.t += t; if (link) return; if (bold && !L.rest.replace(/[\s,]/g, '')) L.b += t; else L.rest += t; return; }
        if (c.nodeType !== 1 || /^(SCRIPT|STYLE)$/.test(c.tagName)) return;
        if (c.tagName === 'BR') return nl();
        if (c.tagName === 'HR') return nl({ hr: true });
        if (c.tagName === 'IMG') { L.img.push([c.getAttribute('src') || '', !L.t.trim(), +c.getAttribute('width') || 0, c.getAttribute('alt') || '']); return; }
        if (c.tagName === 'A') { L.a.push([c.getAttribute('href') || '', c.textContent.trim()]); walk(c, bold, !bold); return; }
        var blk = BLOCK.test(c.tagName), hd = /^H[1-6]$/.test(c.tagName); if (blk) nl();
        if (hd) L.h = true;
        walk(c, bold || /^(B|STRONG)$/.test(c.tagName) || /font-weight:\s*(bold|[6-9]00)/i.test(c.getAttribute('style') || ''), link);
        if (blk) nl();
      });
    })((nl(), doc.body), false, false);
    nl();
    function prof(u) { return /orcid\.org|scholar\.google|scopus\.com|sinta\.|publons|webofscience|researcherid|researchgate|linkedin/i.test(u); }
    function clean(t) { return t.replace(/\s+/g, ' ').replace(/^[\s,;:.\-–|]+|[\s,;:\-–|]+$/g, '').trim(); }
    function abs(u) { try { var x = new URL(u, S.urls.site); return /^https?:$/.test(x.protocol) ? x.href : ''; } catch (e) { return ''; } }
    /** Tebal satu baris penuh: nama bila segera diikuti institusi/profil, judul bila langsung diikuti nama lain. */
    function isTitle(i) {
      if (/\b(editors?|editorial|advisory|reviewers?|board|members?|managing|dewan|redaksi|mitra bestari|pelaksana)\b/i.test(lines[i].b) && !/,/.test(lines[i].b) && !lines[i].a.length) return true;
      var n = lines[i + 1]; while (n && n.img && n.img.length && !n.t.trim()) n = lines[++i + 1];
      return !n || n.hr || n.h || (!!n.b.trim() && !n.a.length);
    }
    function place(p, t) {
      var a = clean(t).split(/\s*,\s*/).filter(Boolean); if (!a.length) return;
      var c = ccOf(a[a.length - 1]); if (c) { p.cc = c; a.pop(); }
      if (a.length) p.aff = p.aff ? p.aff : a.join(', ');
    }
    var out = [], role = '', photo = '', p = null;
    lines.forEach(function (l, i) {
      if (l.hr) { p = null; photo = ''; return; }
      var b = clean(l.b), rest = clean(l.rest), lead = l.img.filter(function (m) { return m[1] && !/orcid|scopus|scholar|sinta|icon|flag/i.test(m[0].split('/').pop() + m[3]) && !(m[2] && m[2] < 40); })[0];
      if (lead && (!l.t.trim() || b)) { photo = abs(lead[0]); }
      if (l.h && !l.a.some(function (a) { return prof(a[0]); }) && !/,/.test(l.t)) { if (clean(l.t)) role = clean(l.t); p = null; return; }
      if (b && b.length > 2 && !/^(scopus|orcid|sinta|google|email|h-?index)/i.test(b)) {
        if (!rest && !l.a.some(function (a) { return prof(a[0]); }) && isTitle(i)) { role = b.replace(/:$/, ''); p = null; return; }
        p = { name: b, role: role }; if (photo) { p.photo = photo; photo = ''; }
        place(p, rest); out.push(p);
      } else if (p && !l.a.length && rest && !p.aff && !/\bID\b|https?:/i.test(rest)) place(p, rest);
      if (!p) return;
      l.a.forEach(function (a) {
        var u = a[0], m;
        if (/orcid\.org/i.test(u)) { if ((m = (u + ' ' + a[1]).match(/\d{4}-\d{4}-\d{4}-\d{3}[\dX]/i))) p.orcid = p.orcid || 'https://orcid.org/' + m[0].toUpperCase(); }
        else if (/scholar\.google/i.test(u)) { if (/user=/.test(u)) p.scholar = p.scholar || abs(u); }
        else if (/scopus\.com/i.test(u)) { if (/\d{5}/.test(u)) p.scopus = p.scopus || abs(u); }
        else if (/sinta\./i.test(u)) { if (/\d/.test(u)) p.sinta = p.sinta || abs(u); }
        else if (/^https?:\/\/[^\/]+\/./i.test(u)) p.other = (p.other ? p.other + '\n' : '') + abs(u);
      });
      var id = !p.scopus && l.t.match(/scopus[^\d]{0,20}(\d{9,12})/i); if (id) p.scopus = 'https://www.scopus.com/authid/detail.uri?authorId=' + id[1];
    });
    return out;
  }
  function boardPanel() {
    count(); var rev = people === 'chReviewers';
    var none = !readPeople(people).length, imp = importer();
    return [tabBox, none && imp,
      rev ? group('Where the reviewers appear', '', pageSelect('chReviewersPage', 'Page', 'Cards replace the text of this page. Choose None to show the text again.')) :
        group('Where the editors appear', '', pageSelect('chBoardPage', 'Page', 'Cards replace the text of this page. Choose None to show the text again.'), ext('chBoardTeam', 'Cards on the OJS editorial team page', 'The page at /about/editorialTeam.', 'switch'), ext('chBoardHome', 'Cards on the home page', '', 'switch'), ext('chBoardTitle', 'Title on the home page'), ext('chBoardHomeCount', 'Number of people on the home page', '', 'select', [['1', '1'], ['3', '3'], ['4', '4'], ['5', '5'], ['7', '7'], ['9', '9'], ['0', 'All']]), w('editorialMax', 'Number of people in the Editorial Board widget', 'The first people in this list.', 'count')),
      !none && imp, free(rev ? 'Reviewers' : 'Editors', '', board())];
  }

  /** Isian otomatis dari opsi tema */
  function opt(k, label, help) {
    var o = S.options[k]; if (!o) return null;
    var id = 'f' + (++uid), v = cur[k]; label = label || o.label; help = help === undefined ? o.description : help;
    if (typeof o['default'] === 'boolean') return switchRow(label, help, v, function (x) { set(k, x); });
    if (o.options) {
      var vals = o.options.map(function (x) { return x.value; });
      if (vals.length === 2 && vals.indexOf('on') > -1 && vals.indexOf('off') > -1) return switchRow(label, help, v === 'on', function (x) { set(k, x ? 'on' : 'off'); });
      return row(label, help, select(v, o.options.map(function (x) { return [x.value, x.label]; }), function (x) { set(k, x); }, { id: id }), id);
    }
    if (/^#/.test(o['default'])) return row(label, help, color(v, function (x) { set(k, x); }, id), id);
    return row(label, help, text(v, function (x) { set(k, x); }, { id: id }), id);
  }
  function ext(k, label, help, kind, arg) {
    var id = 'f' + (++uid), v = cur[k], fn = function (x) { set(k, x); };
    if (kind === 'switch') return switchRow(label, help, v === 'on', function (x) { fn(x ? 'on' : 'off'); });
    if (kind === 'bool') return switchRow(label, help, !!v, fn);
    if (kind === 'count0') return row(label, help, text(v || '', function (x) { if (/^\d+$/.test(x) && +x > 0) fn(+x); }, { id: id, type: 'number', min: 1 }), id);
    if (kind === 'count') return row(label, help, text(v, function (x) { if (/^\d+$/.test(x) && +x > 0) fn(String(+x)); }, { id: id, type: 'number', min: 1 }), id);
    var c = kind === 'color' ? color(v, fn, id, arg) : kind === 'select' ? select(v, arg, fn, { id: id }) : kind === 'code' ? area(v, fn, { id: id, rows: arg || 12, class: 'cd-in is-code', spellcheck: 'false' }) : kind === 'area' ? area(v, fn, { id: id }) :
      kind === 'num' ? text(v, function (x) { fn(parseInt(x, 10) || 0); }, { id: id, type: 'number', min: 0 }) : kind === 'image' ? image(v, fn, 1600) : text(v, fn, { id: id });
    return row(label, help, c, id, kind === 'code');
  }
  /* ---------- isian Appearance > Setup / Advanced (nilai ctx.*) ---------- */
  var lang = S.lang, langKeys = Object.keys(S.langs);
  function at(k) { return k + (lang === S.lang ? '' : '@' + lang); }
  function langTabs() {
    return langKeys.length > 1 && h('div', { class: 'cd-tabs', role: 'group', 'aria-label': 'Language' }, langKeys.map(function (l) { return h('button', { type: 'button', 'aria-pressed': l === lang ? 'true' : 'false', on: { click: function () { lang = l; show(section, true); } } }, S.langs[l]); }));
  }
  function b64file(blob) { return new Promise(function (ok, no) { var f = new FileReader(); f.onload = function () { ok(f.result); }; f.onerror = function () { no(fail('The file cannot be read.')); }; f.readAsDataURL(blob); }); }
  /** Gambar kecil dikirim apa adanya; yang besar dikecilkan dulu di browser. */
  async function shrink(file, max, png) {
    var b = await createImageBitmap(file).catch(function () { return null; });
    if (!b) { if (file.size < 1400000) return b64file(file); throw fail('The image cannot be read. Use JPG, PNG or WebP.'); }
    if (Math.max(b.width, b.height) <= max && file.size <= (png ? 60000 : 350000)) return b64file(file);
    var z = Math.min(1, max / Math.max(b.width, b.height)), c = h('canvas', { width: Math.max(1, Math.round(b.width * z)), height: Math.max(1, Math.round(b.height * z)) });
    c.getContext('2d').drawImage(b, 0, 0, c.width, c.height);
    var d = png ? c.toDataURL('image/png') : c.toDataURL(file.type === 'image/jpeg' ? 'image/jpeg' : 'image/webp', .88);
    return d.length * .75 < file.size || z < 1 ? d : b64file(file);
  }
  function upBtn(accept, work) {
    var f = h('input', { type: 'file', accept: accept, hidden: true }), b = btn('Upload', function () { f.click(); });
    f.addEventListener('change', async function () {
      var file = f.files[0]; f.value = ''; if (!file) return;
      b.disabled = true; b.textContent = 'Uploading…';
      try { await work(file); } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
      b.disabled = false; b.textContent = 'Upload';
    });
    return [b, f];
  }
  function ctxImage(name, label, help, max, png) {
    var k = at('ctx.' + name), ka = at('ctx.' + name + '.alt'), ph = h('span', { class: 'cd-ph is-wide' }), rm = btn('Remove', function () { set(k, ''); draw(); }), info = h('div', { class: 'cd-mini' });
    var id = 'f' + (++uid), alt = h('div', null, h('label', { class: 'cd-mini', for: id, text: 'Alternative text' }), text(cur[ka], function (v) { set(ka, v); }, { id: id }));
    function draw() {
      ph.textContent = ''; ph.hidden = rm.hidden = !cur[k]; alt.hidden = !cur[k] || name === 'favicon'; info.textContent = cur[k] ? '' : 'No image yet';
      if (cur[k]) ph.appendChild(h('img', { src: S.urls.files + encodeURIComponent(cur[k]), alt: '', on: { load: function () { info.textContent = this.naturalWidth + ' × ' + this.naturalHeight + ' px'; } } }));
    }
    var up = upBtn(png ? 'image/png,image/gif,image/x-icon,image/webp,image/jpeg,.ico' : 'image/png,image/jpeg,image/webp,image/gif', async function (file) { set(k, (await api('upload', { 'for': name, file: await shrink(file, max, png) })).name); draw(); });
    draw();
    return row(label, help, h('div', { class: 'cd-stack' }, ph, h('div', { class: 'cd-btns' }, up, rm), info, alt));
  }
  function ctxHtml(name, label) { var k = at('ctx.' + name); return editor(cur[k] || '', function (v) { set(k, v); }, label); }
  function ctxText(name, label, help) { return ext(at('ctx.' + name), label, help); }
  function ctxFormat(name, label, help, opts) {
    var k = at('ctx.' + name), o = [['', 'OJS default']].concat(opts);
    if (cur[k] && !opts.some(function (x) { return x[0] === cur[k]; })) o.push([cur[k], cur[k]]);
    return ext(k, label, help, 'select', o);
  }
  function ctxPart(title, help, name) { return free(title, help, h('div', null, ctxHtml(name, title))); }
  function infoPanel() {
    return [langTabs(), group('Identity', '', ctxText('name', 'Journal title'), ctxText('acronym', 'Initials'), ext('ctx.onlineIssn', 'Online ISSN'), ext('ctx.printIssn', 'Print ISSN'), ext('ctx.publisherInstitution', 'Publisher'), ext('ctx.publisherUrl', 'Publisher link', 'A full address that starts with https://.')),
      ctxPart('Journal summary', 'A short description. The hero uses it when its own description is empty.', 'description'), ctxPart('About the journal', 'The text of the About page.', 'about')];
  }
  function textsPanel() {
    return [langTabs(), ctxPart('For readers', 'Shown in the Information block. Leave a text empty to hide its link.', 'readerInformation'), ctxPart('For authors', '', 'authorInformation'), ctxPart('For librarians', '', 'librarianInformation'), ctxPart('Privacy statement', '', 'privacyStatement')];
  }
  function newsPanel() {
    return [group('', '', ext('ctx.enableAnnouncements', 'Use announcements', 'Off: the announcement page and its links are hidden.', 'bool'), ext('ctx.numAnnouncementsHomepage', 'Announcements on the home page', '0 = none in the middle of the page.', 'num'),
        opt('chAnnView', 'Layout on the home page', ''), opt('chAnnAuto', 'The slider moves by itself', 'Every 12 seconds. It waits while a visitor points at it.')),
      h('div', { class: 'cd-btns' }, h('a', { class: 'cd-btn', href: S.urls.news, target: '_blank', rel: 'noopener', text: 'Write announcements in OJS' })), langTabs(), group('News widget', 'The short list in the sidebar.', w('newsMax', 'Announcements', '', 'count')), ctxPart('Introduction', 'Shown above the list of announcements.', 'announcementsIntroduction')];
  }
  function formatsPanel() {
    return [group('Lists', '', ext('ctx.itemsPerPage', 'Items per page', 'For example issues in the archive and search results.', 'count0'), ext('ctx.numPageLinks', 'Page links', 'How many page numbers are shown below a list.', 'count0')), langTabs(),
      group('Dates and times', '', ctxFormat('dateFormatLong', 'Long date', '', [['%B %e, %Y', 'January 5, 2027'], ['%B %e %Y', 'January 5 2027'], ['%e %B %Y', '5 January 2027'], ['%Y %B %e', '2027 January 5']]),
        ctxFormat('dateFormatShort', 'Short date', '', [['%Y-%m-%d', '2027-01-05'], ['%d-%m-%Y', '05-01-2027'], ['%m/%d/%Y', '01/05/2027'], ['%d.%m.%Y', '05.01.2027']]), ctxFormat('timeFormat', 'Time', '', [['%H:%M', '14:30'], ['%I:%M %p', '02:30 PM'], ['%l:%M%P', '2:30pm']]),
        ctxFormat('datetimeFormatLong', 'Long date with time', '', [['%B %e, %Y - %H:%M', 'January 5, 2027 - 14:30'], ['%B %e, %Y - %I:%M %p', 'January 5, 2027 - 02:30 PM'], ['%e %B %Y - %H:%M', '5 January 2027 - 14:30']]),
        ctxFormat('datetimeFormatShort', 'Short date with time', '', [['%Y-%m-%d %H:%M', '2027-01-05 14:30'], ['%Y-%m-%d %I:%M %p', '2027-01-05 02:30 PM'], ['%d-%m-%Y %H:%M', '05-01-2027 14:30']]))];
  }
  function codePanel() {
    if (!('code.header' in cur)) return null;
    return group('Custom Header plugin', 'Scripts and tags loaded on every public page. A mistake here can break the site, so check the preview first.', ext('code.header', 'Header content', 'Placed inside <head>.', 'code', 12), ext('code.footer', 'Footer content', 'Placed at the end of the page.', 'code', 12));
  }
  function ctxCss() {
    var box = h('div', { class: 'cd-stack' }), k = 'ctx.styleSheet';
    var up = upBtn('.css,text/css', async function (file) { if (!/\.css$/i.test(file.name)) throw fail('Choose a file that ends in .css.'); if (file.size > 1400000) throw fail('The file is too large.'); set(k, (await api('upload', { 'for': 'styleSheet', file: await b64file(file) })).name); draw(); });
    function draw() {
      box.textContent = '';
      add(box, [h('div', { class: 'cd-mini' }, cur[k] ? h('a', { href: S.urls.files + encodeURIComponent(cur[k]), target: '_blank', rel: 'noopener', text: cur[k] }) : 'No style sheet'), h('div', { class: 'cd-btns' }, up, cur[k] && btn('Remove', function () { set(k, ''); draw(); }))]);
    }
    draw(); return row('Journal style sheet', 'A .css file loaded after the theme.', box);
  }
  /** Semua blok dalam tiga daftar: kolom kiri, kolom kanan, dan yang mati.
      Journal Issue dan Quick Actions juga dibuat sendiri oleh tema bila bloknya belum dipasang; begitu susunan diubah, keduanya menjadi blok biasa. */
  var OWN = { journalwidgetissue: 'chCoverCard', journalwidgetactions: 'chQuick' };
  var GOTO = { journalwidgetactions: 'quick', journalwidgeteditorial: 'board', journalwidgetscholar: 'citations', journalwidgetscopus: 'citations', journalwidgetnews: 'news', journalwidgetpopular: 'rank' };
  var seen = null, drawCols = null;
  /** Susunan yang sedang tampil di beranda (pratinjau), dipakai selama kolom belum pernah diatur di sini. */
  function readCols(d) {
    if (!d.querySelector('.page_index_journal')) return;
    function names(sel, own, key) { var o = []; [].forEach.call(d.querySelectorAll(sel + ' > *'), function (x) { var n = x.matches(own) ? key : x.getAttribute('data-chb'); if (n && o.indexOf(n) < 0) o.push(n); }); return o; }
    var was = JSON.stringify(seen);
    seen = [names('.ch-sb-left', '.ch-cover-card', 'journalwidgetissue'), names('.ch-sb-right', '.ch-quick', 'journalwidgetactions')];
    if (drawCols && section === 'side' && !cur.chHomeCols && JSON.stringify(seen) !== was) drawCols();
  }
  function columnsNow() {
    var set0 = cur.chHomeCols.indexOf('|') > -1 ? cur.chHomeCols.split('|').map(function (x) { return x.split(',').filter(Boolean); }) : seen;
    if (!set0) return null;
    var on = cur['ctx.sidebar'].split(',').filter(Boolean);
    Object.keys(OWN).forEach(function (b) { if (S.blocks[b] && on.indexOf(b) < 0 && cur[OWN[b]] !== 'off' && seen && seen[0].concat(seen[1]).indexOf(b) > -1) on.push(b); });
    var c = set0.map(function (l) { return l.filter(function (b) { return on.indexOf(b) > -1; }); });
    on.forEach(function (b) { if (c[0].indexOf(b) < 0 && c[1].indexOf(b) < 0) c[1].push(b); });   // tidak tampil di beranda (mis. kosong) atau baru
    return c;
  }
  /* Blok buatan sendiri (plugin Custom Block Manager): judul, isi per bahasa, dan sakelar judul ikut Save dan pratinjau seperti isian lain. */
  var openBlock = '';
  function isCustom(b) { return !!S.custom && S.custom.indexOf(b) > -1; }
  function blockName(b) { return isCustom(b) ? new DOMParser().parseFromString(cur['cb.title.' + b] || '', 'text/html').body.textContent.trim() || b : S.blocks[b] || b; }
  function customBody(b, retitle) {
    var id = 'f' + (++uid), kt = at('cb.title.' + b), kc = at('cb.content.' + b);
    return h('div', { class: 'cd-body is-custom' }, langTabs(),
      row('Title', 'Rules under "Other pages" use this title. Change it there too if this block is in a rule.', text(cur[kt], function (v) { set(kt, v); retitle(); }, { id: id }), id),
      switchRow('Show the title', '', cur['cb.show.' + b], function (v) { set('cb.show.' + b, v); }),
      h('div', { class: 'cd-edbox' }, editor(cur[kc] || '', function (v) { set(kc, v); }, 'Block content')),
      h('div', { class: 'cd-row' }, btn('Delete this block', function () { removeBlock(b); }, '', 'trash')));
  }
  async function removeBlock(b) {
    if (!confirm('Permanently delete the block "' + blockName(b) + '"? Its content cannot be recovered. To only hide it, turn it off instead.')) return;
    try { await api('blockDelete', { name: b }); } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); return; }
    function drop(l) { return l.split(',').filter(function (x) { return x && x !== b; }).join(','); }
    [saved, cur].forEach(function (o) {
      for (var k in o) if (/^cb\./.test(k) && k.replace(/^cb\.\w+\./, '').replace(/@\w+$/, '') === b) delete o[k];
      o['ctx.sidebar'] = drop(o['ctx.sidebar']); if (o.chHomeCols.indexOf('|') > -1) o.chHomeCols = o.chHomeCols.split('|').map(drop).join('|');
    });
    S.custom.splice(S.custom.indexOf(b), 1); delete S.blocks[b]; openBlock = ''; stash(); show('side', true); say('Block deleted', 'ok'); refresh();
  }
  function newBlock() {
    if (!S.custom) return free('Custom blocks', '', h('p', { class: 'cd-gh' }, 'Your own blocks need the Custom Block Manager plugin. Turn it on under ', h('a', { href: S.urls.plugins, target: '_blank', rel: 'noopener', text: 'Plugins' }), ', then reload this page.'));
    var t = text('', function () {}, { 'aria-label': 'Title of the new block', placeholder: 'Title of the new block' }), b = btn('Add block', async function () {
      if (!t.value.trim()) { t.focus(); return; }
      b.disabled = true;
      try {
        var c = columnsNow(), j = await api('blockCreate', { title: t.value.trim() });
        S.custom.push(j.name); S.blocks[j.name] = j.name; Object.assign(saved, j.values); Object.assign(cur, j.values); openBlock = j.name;
        if (c) { c[1].unshift(j.name); putCols(c); }
        show('side', true); var el = main.querySelector('.cd-item.is-open'); if (el) el.scrollIntoView({ block: 'start' });
        say('Block added at the top of the right column. Fill it in, then click Save.', 'ok');
      } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
      b.disabled = false;
    }, '', 'plus');
    t.addEventListener('keydown', function (e) { if (e.key === 'Enter') b.click(); });
    return free('New custom block', 'Your own text, links or images. To change an existing block, click Edit below its name.', h('div', { class: 'cd-two' }, t, b));
  }
  function putCols(c) { cur.chHomeCols = c[0].join(',') + '|' + c[1].join(','); for (var b in OWN) cur[OWN[b]] = 'off'; set('ctx.sidebar', c[0].concat(c[1]).join(',')); }
  function sideBlocks() {
    var box = h('div');
    function draw() {
      var c = columnsNow(); box.textContent = '';
      if (!c) { box.appendChild(h('p', { class: 'cd-empty', text: 'Reading the current layout of the home page…' })); return; }
      function put() { putCols(c); draw(); }
      function line(b, n, i) {
        var name = blockName(b), l = c[n], on = n > -1, mine = isCustom(b), isOpen = mine && openBlock === b, nm = h('b', { text: name });
        return h('div', { class: 'cd-item' + (isOpen ? ' is-open' : '') }, h('div', { class: 'cd-line is-block' }, h('span', { class: 'cd-who' }, nm,
          mine && h('button', { type: 'button', class: 'cd-mini is-link', 'aria-expanded': isOpen ? 'true' : 'false', 'aria-label': (isOpen ? 'Close ' : 'Edit ') + name, on: { click: function () { openBlock = isOpen ? '' : b; draw(); } } }, isOpen ? 'Close' : 'Edit'), b.indexOf('journalwidget') === 0 && b !== 'journalwidgetissue' && h('a', { class: 'cd-mini', href: '#' + (GOTO[b] || 'widgets'), text: 'Settings' })),
          on && h('span', { class: 'cd-tools' }, ibtn('up', 'Move ' + name + ' up', function () { l.splice(i - 1, 0, l.splice(i, 1)[0]); put(); }, i === 0), ibtn('down', 'Move ' + name + ' down', function () { l.splice(i + 1, 0, l.splice(i, 1)[0]); put(); }, i === l.length - 1),
            ibtn(n ? 'prev' : 'next', 'Move ' + name + ' to the ' + (n ? 'left' : 'right') + ' column', function () { c[1 - n].push(l.splice(i, 1)[0]); put(); })),
          h('button', { type: 'button', role: 'switch', class: 'cd-sw', 'aria-label': name, 'aria-checked': on ? 'true' : 'false', on: { click: function () { if (on) l.splice(i, 1); else c[1].push(b); put(); } } })), isOpen && customBody(b, function () { nm.textContent = blockName(b); }));
      }
      var off = Object.keys(S.blocks).filter(function (b) { return c[0].indexOf(b) < 0 && c[1].indexOf(b) < 0; }).sort(function (a, b) { return blockName(a).localeCompare(blockName(b)); });
      add(box, [['Left column', 'From top to bottom, on the home page.', 0], ['Right column', 'From top to bottom, on the home page.', 1]].map(function (x) {
        return free(x[0], x[1], h('div', { class: 'cd-list' }, c[x[2]].length ? c[x[2]].map(function (b, i) { return line(b, x[2], i); }) : h('p', { class: 'cd-empty', text: 'This column has no blocks yet.' })));
      }));
      add(box, free('Off', 'Turn a block on to add it to the right column.', h('div', { class: 'cd-list' }, off.map(function (b) { return line(b, -1); }))));
    }
    drawCols = draw; draw(); return box;
  }

  /* ---------- isi widget ---------- */
  function w(k, l, help, kind, arg) { return ext('w.' + k, l, help, kind, arg); }
  /* ---------- peringkat artikel & Editorial Pick ---------- */
  function rankPanel() {
    var tabs = [['views', 'Most read'], ['downloads', 'Most downloaded'], ['total', 'Views and downloads'], ['rising', 'Rising']], has = function () { return cur.chRankTabs.split(','); };
    var nav = h('div', { class: 'cd-btns cd-group' }), mm = S.nav && S.nav.menus.filter(function (m) { return m.area === 'primary'; })[0];
    function inMenu() { return S.nav && Object.keys(S.nav.items).some(function (k) { var u = S.nav.items[k].url; return Object.keys(u).some(function (l) { return String(u[l]).replace(/\/$/, '') === S.urls.rank; }); }); }
    function drawNav() {
      nav.textContent = '';
      if (inMenu()) { nav.appendChild(h('p', { class: 'cd-gh' }, 'This page has a menu item. Move or rename it under ', h('a', { href: '#nav', text: 'Menu' }), '.')); return; }
      if (mm) nav.appendChild(btn('Add to the main menu', async function () {
        this.disabled = true; var t = {}, u = {}; langKeys.forEach(function (l) { t[l] = cur.chRankTitle || 'Article Rankings'; u[l] = S.urls.rank; });
        try { var j = await api('itemSave', { id: 0, title: t, url: u }); take(j); var m = S.nav.menus.filter(function (x) { return x.id === mm.id; })[0]; take(await api('navSave', { menu: m.id, tree: m.tree.concat({ id: j.item, kids: [] }) })); say('Added to the main menu', 'ok'); refresh(); } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
        drawNav();
      }, '', 'plus'));
    }
    drawNav();
    return [group('', '', ext('chRank', 'Article rankings page', 'Address: ' + S.urls.rank, 'switch'),
        ext('chRankLayout', 'Layout', '', 'select', [['table', 'Ranking table'], ['podium', 'Podium and list'], ['cards', 'Cards'], ['bars', 'Bar chart'], ['editorial', 'Editorial list']]),
        ext('chRankTitle', 'Page title', ''), ext('chRankIntro', 'Text above the list', 'Optional.', 'area'), ext('chRankCount', 'Articles in the list', '', 'select', ['10', '20', '50'].map(function (x) { return [x, x]; }))), nav,
      group('Rankings', 'Counted from the usage statistics of OJS. The Most Accessed widget uses the same numbers.', tabs.map(function (t) {
        return switchRow(t[1], t[0] === 'rising' ? 'Last 30 days compared with the 30 days before.' : '', has().indexOf(t[0]) > -1, function (on) { var l = has().filter(function (x) { return x && x !== t[0]; }); if (on) l.push(t[0]); if (!l.length) { say('At least one ranking has to stay on.', 'bad'); show('rank', true); return; } set('chRankTabs', tabs.map(function (x) { return x[0]; }).filter(function (x) { return l.indexOf(x) > -1; }).join(',')); });
      })),
      group('Shown first', '', ext('chRankBy', 'Ranking', '', 'select', tabs), ext('chRankPeriod', 'Period', '', 'select', PERIODS), ext('chRankFilters', 'Filters', 'Section, year and language. A filter with one choice is hidden.', 'switch')),
      group('Most Accessed widget', 'The short list in the sidebar.', w('popularBy', 'Count', '', 'select', [['views', 'Abstract views'], ['downloads', 'Downloads'], ['total', 'Views and downloads'], ['rising', 'Rising, last 30 days']]), w('popularPeriod', 'Period', '', 'select', PERIODS), w('popularMax', 'Articles', '', 'count'))];
  }
  var PERIODS = [['all', 'All time'], ['12', 'Last 12 months'], ['year', 'This year'], ['30', 'Last 30 days'], ['month', 'This month']];
  function pickPanel() {
    var box = h('div', { class: 'cd-list' }), res = h('div', { class: 'cd-list' }), info = {}, tm, seq = 0;
    function ids() { return cur.chPicks ? cur.chPicks.split(',').map(Number) : []; }
    function put(l) { set('chPicks', l.join(',')); draw(); }
    function line(a, tools) { return h('div', { class: 'cd-item' }, h('div', { class: 'cd-line is-nav' }, h('div', { class: 'cd-sum' }, h('span', { class: 'cd-who' }, h('b', { text: a[1] }), h('small', { text: a[2] }))), tools)); }
    function draw() {
      box.textContent = ''; var l = ids();
      l.forEach(function (id, i) { var a = info[id] || [id, 'Article ' + id, 'No longer published, so it is not shown.'];
        function swap(j) { var x = l.slice(); x.splice(j, 0, x.splice(i, 1)[0]); put(x); }
        box.appendChild(line(a, [ibtn('up', 'Move up', function () { swap(i - 1); }, i === 0), ibtn('down', 'Move down', function () { swap(i + 1); }, i === l.length - 1), ibtn('x', 'Remove', function () { put(l.filter(function (x) { return x !== id; })); })])); });
      if (!l.length) box.appendChild(h('p', { class: 'cd-empty', text: 'No articles chosen yet, so this part is hidden on the site.' }));
      if (found) paint(found);
    }
    var found = null;
    function paint(f) { found = f; res.textContent = ''; var l = ids(); f.forEach(function (a) { info[a[0]] = a; var on = l.indexOf(a[0]) > -1; res.appendChild(line(a, [btn(on ? 'Chosen' : 'Add', function () { if (ids().length > 19) { say('Choose at most 20 articles.', 'bad'); return; } put(ids().concat(a[0])); })])); if (on) res.lastChild.querySelector('button').disabled = true; }); if (!f.length) res.appendChild(h('p', { class: 'cd-empty', text: 'No published article matches.' })); }
    function look(q) { var me = ++seq; api('articles', { q: q }).then(function (j) { if (me === seq) paint(j.found); }, function (e) { if (e.code !== 'auth') say(e.message, 'bad'); }); }
    var out = [group('', '', ext('chPick', 'Show on the home page', 'If another plugin already shows an Editorial Pick, turn that plugin off so it does not appear twice.', 'switch'), ext('chPickTitle', 'Title', ''), ext('chPickPos', 'Place on the home page', 'The place of the indexing logos itself is set under Indexing.', 'select', [['index', 'Above the indexing logos'], ['info', 'Above the journal information, across the page'], ['news', 'Below the announcements'], ['issue', 'Below the current issue']]),
      row('Articles', '', select(cur.chPickFrom, [['manual', 'Chosen by hand'], ['latest', 'Newest articles'], ['read', 'Most read and downloaded, last 12 months']], function (v) { set('chPickFrom', v); show('pick', true); }, {}), ''),
      cur.chPickFrom !== 'manual' && ext('chPickCount', 'Number of articles', '', 'count'), ext('chPickView', 'Layout', '', 'select', [['slider', 'Slider'], ['grid', 'Grid']]))];
    if (cur.chPickFrom === 'manual') {
      out.push(free('Chosen articles', 'The order here is the order on the site.', box), free('Add an article', '', h('div', null, h('input', { type: 'search', class: 'cd-in', placeholder: 'Search by title or author', 'aria-label': 'Search by title or author', on: { input: function () { var v = this.value; clearTimeout(tm); tm = setTimeout(function () { look(v); }, 300); } } }), res)));
      draw(); var l = ids(); (l.length ? api('articles', { ids: l }).then(function (j) { j.found.forEach(function (a) { info[a[0]] = a; }); draw(); }, function () {}) : Promise.resolve()).then(function () { look(''); });
    }
    return out;
  }
  /* Kotak angka jurnal: angka di samping tiap sakelar dibaca langsung dari statistik OJS. */
  var figs = null;
  function figPanel() {
    var on = function () { return cur.chFigShow ? cur.chFigShow.split(',') : []; }, keys = Object.keys(S.figures), cells = {};
    function paint() { var f = figs && figs.filter(function (x) { return x.id === cur.chFigPeriod; })[0]; keys.forEach(function (k) { cells[k].textContent = !figs ? 'Reading the statistics…' : f && f.values[k] ? 'Now: ' + f.values[k] : 'No data in this period, so this box stays hidden.'; }); }
    var rows = keys.map(function (k) {
      var r = switchRow(S.figures[k], ' ', on().indexOf(k) > -1, function (x) { set('chFigShow', keys.filter(function (y) { return y === k ? x : on().indexOf(y) > -1; }).join(',')); });
      cells[k] = r.querySelector('p'); return r;
    });
    paint();
    api('figures', {}).then(function (j) { figs = j.figures; paint(); }, function (e) { keys.forEach(function (k) { cells[k].textContent = 'The statistics could not be read.'; }); if (e.code !== 'auth') say(e.message, 'bad'); });
    return [
      group('', '', ext('chFig', 'Show on the home page', 'Replaces the number boxes typed by hand in Additional content.', 'switch'),
        row('Period', 'Numbers follow the editorial statistics of OJS and are refreshed every 6 hours.', select(cur.chFigPeriod, [['last', 'Last year'], ['12', 'Last 12 months'], ['year', 'This year'], ['all', 'All time']], function (v) { set('chFigPeriod', v); paint(); }, { 'aria-label': 'Period' }), '')),
      group.apply(null, ['Numbers from OJS', 'As in OJS, days means the time within which 80% of the submissions got the decision.'].concat(rows)),
      free('Your own boxes', 'Shown before the numbers, for example an accreditation.', lines('chFigOwn', [['Large text', 'Sinta 1'], ['Small text', 'National accreditation'], ['Link (optional)', 'https://…']], { add: 'Add a box', empty: 'No boxes of your own yet.' }))
    ];
  }
  /* Hanya widget yang aktif dan pengaturannya tidak ada di menu lain. */
  function widgetsPanel() {
    var act = cur['ctx.sidebar'].split(','), on = function (id) { return act.indexOf('journalwidget' + id) > -1; }, off = [];
    function part(id, name, node) { if (on(id)) return node(); off.push(name); return null; }
    var out = [
      h('p', { class: 'cd-gh' }, 'Turn widgets on and change their order under ', h('a', { href: '#side', text: 'Sidebar' }), '.'),
      part('menu', 'Journal Menu', function () { return free('Journal Menu', 'Links with an icon. Icon names come from Font Awesome 4, for example fa-bullseye or fa-file-text. The address can be a full link or a page of this journal, such as about/submissions.', lines('w.menuItems', [['Icon', 'fa-bullseye'], ['Text', 'Focus & Scope'], ['Address', 'about']], { add: 'Add a link', empty: 'No links yet, so this widget is hidden.' })); }),
      part('volumes', 'Published Volumes', function () { return group('Published Volumes', '', w('volumesYears', 'Years', '', 'count')); }),
      part('diversity', 'Author Diversity', function () { return group('Author Diversity', 'Counted from the Country of the authors of published articles.', w('diversityMax', 'Rows', '', 'count'), w('diversityMore', 'Details link', 'Optional.')); }),
      part('keywords', 'Keywords Cloud', function () { return group('Keywords Cloud', '', w('keywordsMax', 'Keywords', '', 'count')); }),
      part('visitors', 'Visitors', function () { return group('Visitors', 'Needs Geo Location in the OJS Usage Statistics plugin.', w('visitorsMax', 'Countries', '', 'count')); }),
      part('poster', 'Poster / Flyer', function () { return group('Poster / Flyer', '', w('posterTitle', 'Title'), w('posterImg', 'Image', '', 'image'), w('posterAlt', 'Alternative text'), w('posterUrl', 'Link', 'Optional.')); }),
      group('Statistics', '', w('cacheHours', 'Recount every (hours)', 'For the article rankings, Editorial Pick, Keywords and Visitors. They are also recounted when an article or issue is published.', 'count'))
    ];
    if (off.length) out.push(h('p', { class: 'cd-gh', text: 'Turned off, so not listed here: ' + off.join(', ') + '.' }));
    out.push(free('Set in another menu', '', h('div', { class: 'cd-card cd-menu' }, [['news', 'News', 'Announcements'], ['rank', 'Most Accessed', 'Article rankings'], ['board', 'Editorial Board', 'Editors and reviewers'], ['citations', 'Google Scholar and Scopus Citation', 'Citations'], ['quick', 'Quick Actions', 'Buttons and social media']].map(function (x) { return h('a', { href: '#' + x[0] }, ico(ALL[x[0]][2]), h('span', null, h('b', { text: x[1] }), h('small', { text: x[2] })), ico('next')); }))));
    return out;
  }

  /* ---------- sitasi: Google Scholar & Scopus ---------- */
  function citationsPanel() {
    return [
      h('p', { class: 'cd-gh' }, 'Shown by the Google Scholar Citation and Scopus Citation widgets. Turn them on under ', h('a', { href: '#side', text: 'Sidebar' }), '.'),
      free('Scopus data from PDF', 'Use Print > Save as PDF on two Scopus pages: the document list of this journal (for the article table), and View cited by (for the citations and the chart per year). First set "Display results" at the bottom of the page so that every document is shown.', scopusBox()),
      group('Scopus numbers', 'These are not in the PDF. Empty numbers are hidden.', w('scopusCiteScore', 'CiteScore'), w('scopusCiteYear', 'CiteScore year'), w('scopusQuartile', 'Quartile'), w('scopusSjr', 'SJR'), w('scopusSnip', 'SNIP'), w('scopusH', 'h-index')),
      group('Scopus links', '', w('scopusDocsPdf', 'Document list (PDF on Google Drive)', 'Shown as "Source" below the article table.'), w('scopusCitedPdf', 'Cited by (PDF on Google Drive)'), w('scopusUrl', 'Scopus page', 'Used until the article list has been filled from a PDF.')),
      group('Google Scholar', 'Copy the numbers from the Google Scholar profile.', w('scholarUrl', 'Profile link'), w('scholarAll', 'Citations, all'), w('scholarAllSince', 'Citations, recent years'), w('scholarH', 'h-index, all'), w('scholarHSince', 'h-index, recent years'), w('scholarI10', 'i10-index, all'), w('scholarI10Since', 'i10-index, recent years'),
        w('scholarSince', 'Name of the recent years column', 'For example Since 2021. Leave empty for the last five years.'), w('scholarYears', 'Citations per year', 'For example 2023:20, 2024:31.'), w('scholarUpdated', 'Updated on'))
    ];
  }
  function script(u) { return new Promise(function (ok, no) { var s = h('script', { src: u, on: { load: ok, error: function () { no(fail('The PDF reader could not be loaded. Try again.')); } } }); D.head.appendChild(s); }); }
  var pdfReady;
  function pdfTools() {   // pembaca PDF (1,4 MB) hanya diambil saat dipakai
    if (!pdfReady) pdfReady = script(S.scopusJs[0]).then(function () { window.pdfjsLib.GlobalWorkerOptions.workerSrc = S.scopusJs[2]; return script(S.scopusJs[1]); }).catch(function (e) { pdfReady = null; throw e; });
    return pdfReady;
  }
  function pdfDate(raw, file) {
    var m = /^D:(\d{4})(\d\d)(\d\d)(\d\d)?(\d\d)?(\d\d)?(?:([+\-Z])(\d\d)?'?(\d\d)?)?/.exec(raw || ''), d = new Date(file.lastModified || Date.now());
    if (m) { var off = m[7] && m[7] !== 'Z' ? (m[7] === '-' ? -1 : 1) * ((+m[8] || 0) * 60 + (+m[9] || 0)) : 0; d = new Date(Date.UTC(+m[1], +m[2] - 1, +m[3], +m[4] || 0, +m[5] || 0, +m[6] || 0) - off * 60000); }
    return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
  }
  async function readPdf(file) {
    var doc; try { doc = await window.pdfjsLib.getDocument({ data: new Uint8Array(await file.arrayBuffer()), isEvalSupported: false }).promise; } catch (e) { return { name: file.name, date: '', result: { kind: '', rows: [], facet: {} } }; }
    var meta = await doc.getMetadata().catch(function () { return {}; }), pages = [];
    for (var n = 1; n <= doc.numPages; n++) {
      var pg = await doc.getPage(n), v = pg.getViewport({ scale: 1 }), c = await pg.getTextContent();
      pages.push({ width: v.width, height: v.height, items: c.items.map(function (i) { return { s: i.str, x: i.transform[4], y: i.transform[5], w: i.width, h: i.height }; }) });
    }
    doc.destroy();
    return { name: file.name, date: pdfDate(meta.info && meta.info.CreationDate, file), result: window.JwScopusParse.parse(pages) };
  }
  function scopusBox() {
    var status = h('p', { text: S.scopus }), out = h('div', { role: 'status' }), data = null;
    var f = h('input', { type: 'file', accept: 'application/pdf,.pdf', multiple: true, hidden: true }), pickB = btn('Choose PDF files', function () { f.click(); });
    var sv = btn('Save Scopus data', async function () {
      var p = {}; sv.disabled = true;
      if (data.docs && data.docs.rows.length) p.docs = { total: data.docs.total, date: data.docs.date, rows: data.docs.rows };
      if (data.citedby && data.citedby.total) p.citedby = { total: data.citedby.total, date: data.citedby.date, years: data.citedby.years };
      try { var j = await api('scopusSave', p); S.scopus = status.textContent = j.scopus; out.textContent = ''; sv.hidden = true; say('Scopus data saved', 'ok'); refresh(); } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
      sv.disabled = false;
    }, 'is-main');
    sv.hidden = true;
    function line(good, t) { out.appendChild(h('p', { class: good ? 'cd-good' : 'cd-warn', text: t })); }
    f.addEventListener('change', async function () {
      var files = [].slice.call(f.files); f.value = ''; if (!files.length) return;
      data = null; sv.hidden = true; pickB.disabled = true; out.textContent = 'Reading the PDF…';
      try {
        await pdfTools(); var all = []; for (var i = 0; i < files.length; i++) all.push(await readPdf(files[i]));
        var r = window.JwScopusParse.combine(all), ok = false; out.textContent = '';
        if (r.docs) { ok = r.docs.rows.length > 0; line(r.docs.complete, 'Article list: ' + r.docs.rows.length + ' of ' + r.docs.total + ' documents read, ' + r.docs.rows.reduce(function (n, x) { return n + x.cites; }, 0) + ' citations.' + (r.docs.complete ? '' : ' The table will be incomplete. Show every document in Scopus before printing, or choose the PDF of every page together.')); }
        if (r.citedby) {
          ok = ok || r.citedby.total > 0; line(true, 'Cited by: ' + r.citedby.total + ' citing documents.');
          if (r.citedby.years) line(true, 'Per year: ' + Object.keys(r.citedby.years).sort().map(function (y) { return y + ': ' + r.citedby.years[y]; }).join(', ') + '.');
          else line(false, 'The chart per year stays as it is, because this PDF has only ' + r.citedby.rows.length + ' of ' + r.citedby.total + ' documents. Show every document in Scopus before printing, or choose the PDF of every page together.');
          if (r.docs && r.citedby.selected && r.citedby.selected !== r.docs.total) line(false, 'The cited by PDF was made from ' + r.citedby.selected + ' documents, but the article list has ' + r.docs.total + '. Check that both come from the same search.');
        }
        r.unknown.forEach(function (n) { line(false, n + ' is not a PDF of a Scopus results page, so it is skipped.'); });
        data = r; sv.hidden = !ok;
      } catch (e) { out.textContent = ''; line(false, 'The PDF cannot be read: ' + (e && e.message || e)); }
      pickB.disabled = false;
    });
    return h('div', { class: 'cd-card cd-row' }, status, h('p', { class: 'cd-gh', text: 'The PDF is read in your browser and is not uploaded. Scopus data is stored as soon as you click Save Scopus data.' }), out, h('div', { class: 'cd-btns' }, pickB, sv, f));
  }

  function group(title, help) { return h('section', { class: 'cd-group' }, title && h('h2', { text: title }), help && h('p', { class: 'cd-gh', text: help }), h('div', { class: 'cd-card' }, [].slice.call(arguments, 2))); }
  function free(title, help, node) { return h('section', { class: 'cd-group' }, h('h2', { text: title }), help && h('p', { class: 'cd-gh', text: help }), node); }

  var PALETTES = [['CHEESA', '#030271', '#ed991f'], ['Ocean blue', '#0b3a5b', '#f2b630'], ['Dark green', '#0f4a3a', '#e0a030'], ['Maroon', '#6b1230', '#e8a33d'], ['Charcoal', '#1f2937', '#f59e0b']];
  function heroPanel() {
    function e(k, l, help, kind, arg) { return ext('hero.' + k, l, help, kind, arg); }
    return [
      group('', '', ext('chHero', 'Show the hero', 'The background, highlight colour and font follow the Colours and fonts section.', 'switch')),
      group('Look', '', e('style', 'Style', 'Carousel: title, highlights and issue covers. Profile: latest cover, journal facts, statistics and the submission card.', 'select', [['carousel', 'Carousel'], ['profile', 'Profile']]), e('pages', 'Show on', '', 'select', [['home', 'Home page only'], ['all', 'All pages']]), e('extraPages', 'Extra pages', 'With "Home page only", the hero also shows on these pages. Use the part of the address after the journal name, for example about, separated by commas.'),
        e('position', 'Position', '', 'select', [['beforeHeader', 'At the very top, above the header'], ['beforeMenu', 'Inside the header, above the menu'], ['afterHeader', 'Directly below the header and menu'], ['beforeContent', 'Just before the main content']]),
        e('layout', 'Width', '', 'select', [['boxed', 'Same width as the content'], ['full', 'Full screen width']]), e('boxWidth', 'Exact width (px)', '0 = same width as the content.', 'num'), e('size', 'Height', '', 'select', [['compact', 'Compact'], ['normal', 'Large']]),
        e('hideSiteName', 'Join the hero to the top of the page', 'Hides the site name or logo, and the elements below, on pages with the hero.', 'bool'), e('hideSelectors', 'Also hide (CSS selectors)', 'Separate with commas. .ch-issn > a = the ISSN links in the header.'), e('colorTitle', 'Title colour', 'White or a bright colour reads best on the dark background.', 'color'), e('colorRank', 'Accreditation label colour', '', 'color')),
      group('Content', 'Leave the title or description empty to use the journal data from OJS.', e('heroTitle', 'Title'), e('subtitle', 'Subtitle', 'Used by the Profile style.'), e('eyebrow', 'Small text above the title'), e('heroDescription', 'Description', '', 'area'), e('descriptionLength', 'Description length (characters)', '', 'num'),
        e('stats', 'Statistics', 'Used by the Profile style. Up to four lines, each as value | label, for example 38% | Acceptance rate.', 'area'), e('showSubmit', 'Submission card', 'Used by the Profile style.', 'bool'), e('showFeatures', 'Journal highlights', '', 'bool'), e('showStrip', 'Feature strip below the hero', '', 'bool')),
      group('Accreditation and ISSN', '', e('rankLabel', 'Accreditation label'), e('rankValue', 'Accreditation value'), e('rankUrl', 'Accreditation link'), e('showIssn', 'Show the ISSN', '', 'bool'), e('printIssnUrl', 'Print ISSN link'), e('onlineIssnUrl', 'Online ISSN link'), e('doiPrefix', 'DOI prefix', 'Leave empty to take it from the DOI plugin.'), e('license', 'Licence', 'Leave empty to take it from the journal licence.'), e('frequency', 'Publication frequency', 'For example 2 per year.')),
      group('Images', '', e('media', 'Image beside the text', '', 'select', [['carousel', 'Covers of several issues'], ['current', 'Cover of the latest issue'], ['logo', 'Journal logo'], ['image', 'Your own image'], ['none', 'No image']]), e('mediaUrl', 'Your own image', '', 'image'), e('mediaLink', 'Image link'), e('coverCount', 'Number of covers', '', 'num'), e('backgroundUrl', 'Hero background', '', 'image'), e('useHomepageImage', 'Use the OJS homepage image as background', '', 'bool'))
    ];
  }

  /* ---------- halaman statis ---------- */
  var pageEd = null, where = 'none';
  function take(j) { ['pages', 'parents', 'templates', 'hasMenu', 'locales', 'nav'].forEach(function (k) { if (k in j) S[k] = j[k]; }); fillPick(); }
  async function pageDo(verb, data, okMsg) { try { var j = await api(verb, data); take(j); say(typeof okMsg === 'function' ? okMsg(j) : okMsg, 'ok'); show('pages', true); return j; } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); } }
  function whereSel(v, fn) { return select(v, [['none', 'Do not add to the menu'], ['top', 'Top level of the main menu']].concat(S.parents.map(function (p) { return [p.id, 'Under "' + p.title + '"']; })), fn, { 'aria-label': 'Place in the main menu' }); }
  function pagesPanel() {
    var miss = S.templates.filter(function (t) { return !t.exists; });
    return [
      free('Pages of this journal', '', h('div', { class: 'cd-list' }, S.pages.length ? S.pages.map(function (p) {
        return h('div', { class: 'cd-item' }, h('div', { class: 'cd-line is-page' }, h('span', { class: 'cd-who' }, h('b', { text: p.title || p.path }), h('small', { text: '/' + p.path })), p.menu && h('span', { class: 'cd-tag', text: 'In the menu' }),
          h('span', { class: 'cd-acts' }, h('a', { class: 'cd-btn', href: p.url, target: '_blank', rel: 'noopener', text: 'Open' }), btn('Edit', function () { edit(p.id); }), ibtn('trash', 'Delete page', function () { if (confirm('Permanently delete the page "' + (p.title || p.path) + '"? Its content cannot be recovered.')) pageDo('pageDelete', { id: p.id }, 'Page deleted'); }))));
      }) : h('p', { class: 'cd-empty', text: 'There are no pages yet.' }), btn('New page', function () { edit(''); }, 'is-main', 'plus'))),
      free('Pages journals usually need', 'Each page starts with a draft text and can be opened at its address straight away. Complete the parts in [square brackets] before you add it to the menu.', h('div', { class: 'cd-stack' },
        S.hasMenu && h('div', { class: 'cd-half' }, h('span', { class: 'cd-mini', text: 'Place in the main menu' }), whereSel(where, function (v) { where = v; })),
        h('div', { class: 'cd-tpls' }, S.templates.map(function (t) { return h('div', { class: 'cd-tpl' }, h('span', { text: t.title }), t.exists ? h('span', { class: 'cd-ok', title: 'Already exists' }, ico('check')) : btn('Create', function () { pageDo('pageCreate', { keys: [t.key], menu: where }, t.title + ' created'); })); })),
        miss.length > 1 && h('div', null, btn('Create all missing pages', function () { if (confirm('Create ' + miss.length + ' pages with a draft text?')) pageDo('pageCreate', { keys: miss.map(function (t) { return t.key; }), menu: where }, function (j) { return j.made + (j.made === 1 ? ' page created' : ' pages created'); }); }))))
    ];
  }
  async function edit(id) {
    var p = { id: '', path: '', title: {}, content: {} };
    if (id) try { p = (await api('pageGet', { id: id })).page; } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); return; }
    var locs = Object.keys(S.locales), loc = S.primary, mine = S.pages.filter(function (x) { return x.id === id; })[0], menu = 'none', autoPath = !id;
    var box = h('div'), out = h('div', { class: 'cd-msg', role: 'status' }), sv = btn('Save page', doSave, 'is-main'), path = text(p.path, function (v) { p.path = v; autoPath = false; touch(); }, { id: 'cd-path', spellcheck: 'false' });
    var changed = {};
    function touch() { pageEd.touched = true; out.textContent = ''; }
    function close(force) { if (!force && pageEd.touched && !confirm('Close without saving this page?')) return false; pageEd = null; show('pages', true); return true; }
    async function doSave() {
      sv.disabled = true; out.className = 'cd-msg'; out.textContent = 'Saving…';
      var c = {}; for (var l in changed) c[l] = p.content[l] || '';
      try {
        var j = await api('pageSave', { id: p.id, path: p.path, title: p.title, content: c, menu: menu }); take(j); p.id = j.id; for (var bk in j.boardPages) if (cur[bk] === saved[bk]) cur[bk] = saved[bk] = j.boardPages[bk]; mine = S.pages.filter(function (x) { return x.id === j.id; })[0]; changed = {}; menu = 'none';
        if (pageEd) pageEd.touched = false; out.classList.add('is-ok'); out.textContent = 'Page saved'; draw();
      } catch (e) { out.classList.add('is-bad'); out.textContent = e.code === 'auth' ? 'You are signed out of OJS. Sign in on a new tab, then save again. Your text stays here.' : e.message; if (e.code === 'auth') add(out, [' ', h('a', { href: S.urls.login, target: '_blank', rel: 'opener', text: 'Sign in' })]); }
      sv.disabled = false;
    }
    function draw() {
      box.textContent = '';
      add(box, [locs.length > 1 && h('div', { class: 'cd-tabs' }, locs.map(function (l) { return h('button', { type: 'button', 'aria-pressed': l === loc ? 'true' : 'false', on: { click: function () { loc = l; draw(); } } }, S.locales[l]); })),
        h('div', { class: 'cd-card' }, row('Title', '', text(p.title[loc], function (v) { p.title[loc] = v; if (autoPath && loc === S.primary) { p.path = v.toLowerCase().normalize('NFD').replace(/[^a-z0-9]+/g, ''); path.value = p.path; } touch(); }, { id: 'cd-title' }), 'cd-title'), row('Address', 'The part after the journal name, for example authorguidelines.', path, 'cd-path'),
          S.hasMenu && (p.id && mine ? row('Main menu', mine.menu ? 'This page is in the menu.' : 'This page is not in the menu.', mine.menu ? btn('Remove from the menu', function () { menuDo({ id: p.id, remove: true }); }) : h('div', { class: 'cd-two' }, whereSel(menu, function (v) { menu = v; }), btn('Add', function () { if (menu !== 'none') menuDo({ id: p.id, menu: menu }); }))) : row('Main menu', '', whereSel(menu, function (v) { menu = v; })))),
        editor(p.content[loc] || '', function (v) { p.content[loc] = v; changed[loc] = true; touch(); })]);
    }
    async function menuDo(d) { try { take(await api('pageMenu', d)); mine = S.pages.filter(function (x) { return x.id === p.id; })[0]; menu = 'none'; draw(); } catch (e) { out.className = 'cd-msg is-bad'; out.textContent = e.message; } }
    pageEd = { touched: false, save: doSave, close: close };
    main.textContent = ''; main.scrollTop = 0; app.classList.add('is-full'); bar.hidden = true;
    add(main, h('div', { class: 'cd-in-main' }, btn('All pages', function () { close(); }, 'is-quiet', 'back'), h('h1', { text: id ? 'Edit page' : 'New page' }), box, h('div', { class: 'cd-bar is-page' }, out, id ? h('a', { class: 'cd-btn', href: mine.url, target: '_blank', rel: 'noopener', text: 'Open page' }) : null, sv)));
    draw();
  }
  /** Editor sederhana. Halaman berisi script, style, iframe, form, atau atribut on… hanya dibuka sebagai HTML supaya tidak rusak. */
  function editor(html, fn, name) {
    name = name || 'Page content';
    var complex = /<(script|style|iframe|form|object|embed|svg|canvas)\b|\son\w+\s*=|javascript:/i.test(html), code = complex, wrap = h('div', { class: 'cd-ed' });
    var ta = h('textarea', { class: 'cd-in is-code', rows: 22, spellcheck: 'false', 'aria-label': name + ' (HTML)', on: { input: function () { html = ta.value; fn(html); } } });
    var ed = h('div', { class: 'cd-rich', contenteditable: 'true', role: 'textbox', 'aria-multiline': 'true', 'aria-label': name, on: { input: function () { html = ed.innerHTML; fn(html); }, paste: function (e) { e.preventDefault(); D.execCommand('insertText', false, (e.clipboardData || window.clipboardData).getData('text/plain')); } } });
    function cmd(c, v) { ed.focus(); D.execCommand('styleWithCSS', false, false); D.execCommand(c, false, v); html = ed.innerHTML; fn(html); }
    function picture() {
      var s = getSelection(), r = s.rangeCount && ed.contains(s.anchorNode) ? s.getRangeAt(0) : null, f = h('input', { type: 'file', accept: 'image/png,image/jpeg,image/webp' });
      f.addEventListener('change', async function () {
        if (!f.files[0]) return;
        try { var u = (await api('upload', { image: await shrink(f.files[0], 1200) })).url; ed.focus(); if (r) { s.removeAllRanges(); s.addRange(r); } cmd('insertHTML', '<img src="' + u + '" alt="" style="max-width:100%;height:auto">'); } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
      });
      f.click();
    }
    function t(label, title, fn2) { return h('button', { type: 'button', title: title, 'aria-label': title, on: { mousedown: function (e) { e.preventDefault(); }, click: fn2 } }, label); }
    function draw() {
      wrap.textContent = '';
      var tools = h('div', { class: 'cd-tb' }, !code && [t(h('b', { text: 'B' }), 'Bold', function () { cmd('bold'); }), t(h('i', { text: 'I' }), 'Italic', function () { cmd('italic'); }), t('Heading', 'Section heading', function () { cmd('formatBlock', 'h2'); }), t('Subheading', 'Subheading', function () { cmd('formatBlock', 'h3'); }), t('Paragraph', 'Normal paragraph', function () { cmd('formatBlock', 'p'); }),
        t('• List', 'Bulleted list', function () { cmd('insertUnorderedList'); }), t('1. List', 'Numbered list', function () { cmd('insertOrderedList'); }), t('Link', 'Insert a link', function () { var u = prompt('Link address', 'https://'); if (u && /^(https?:\/\/|mailto:|\/|#)/i.test(u)) cmd('createLink', u); }), t('Image', 'Insert an image', picture), t('Undo', 'Undo', function () { cmd('undo'); })],
        h('button', { type: 'button', class: 'is-mode', disabled: complex && code, 'aria-pressed': code ? 'true' : 'false', on: { click: function () { if (!code) { code = true; } else if (/<(script|style|iframe|form|object|embed|svg|canvas)\b|\son\w+\s*=|javascript:/i.test(html)) { complex = true; } else code = false; draw(); } } }, 'HTML'));
      add(wrap, [tools, complex && h('p', { class: 'cd-gh', text: 'This text contains special code, so it can only be edited as HTML.' })]);
      if (code) { ta.value = html; wrap.appendChild(ta); } else { ed.innerHTML = html || '<p><br></p>'; wrap.appendChild(ed); }
    }
    draw(); return wrap;
  }

  /* ---------- susunan menu (Navigation) ---------- */
  var navMenu = 0;
  function navPanel() {
    var N = S.nav, M = N.menus.filter(function (m) { return m.id === navMenu; })[0] || N.menus[0];
    if (!M) return [h('p', { class: 'cd-empty', text: 'This journal has no menus yet. Create one in OJS under Website > Setup > Navigation.' })];
    navMenu = M.id; bar.hidden = true;
    var tree = copyOf(M.tree), openId = 0, box = h('div', { class: 'cd-list' }), rest = h('div', { class: 'cd-list' }), out = h('div', { class: 'cd-msg', role: 'status' }), sv = btn('Save menu', save2, 'is-main');
    pageEd = { touched: false, save: save2, nav: true }; sv.disabled = true;
    function ok(j, t) { take(j); pageEd.touched = false; sv.disabled = true; out.className = 'cd-msg is-ok'; out.textContent = t; refresh(); }
    function bad(e) { out.className = 'cd-msg is-bad'; out.textContent = e.code === 'auth' ? 'You are signed out of OJS. Sign in on a new tab, then save again.' : e.message; }
    async function save2() { if (!pageEd.touched) return; sv.disabled = true; try { ok(await api('navSave', { menu: M.id, tree: tree }), 'Menu saved'); } catch (e) { bad(e); sv.disabled = false; } }
    function touch() { pageEd.touched = true; sv.disabled = false; out.className = 'cd-msg'; out.textContent = 'Menu not saved yet'; draw(); }
    function used() { var u = {}; tree.forEach(function (t) { u[t.id] = 1; t.kids.forEach(function (k) { u[k] = 1; }); }); return u; }
    function sub(it) { return it.kind === 'page' ? '/' + it.path : it.kind === 'link' ? it.url[S.lang] || 'Link' : it.type; }
    function form(id, it, done) {
      var t = Object.assign({}, it.title), u = Object.assign({}, it.url), b = btn('Save item', async function () {
        b.disabled = true;
        try {
          var j = await api('itemSave', { id: id, title: t, url: u }); take(j); N = S.nav; openId = 0; out.className = 'cd-msg is-ok'; out.textContent = 'Item saved' + (pageEd.touched ? '. The menu order is not saved yet.' : ''); refresh(); if (done) done(j.item); draw();
        } catch (e) { bad(e); b.disabled = false; }
      }, 'is-main');
      return h('div', { class: 'cd-body' }, langKeys.map(function (l) {
        var more = langKeys.length > 1 ? ' (' + S.langs[l] + ')' : '', a = 'f' + (++uid), c = 'f' + (++uid);
        return [row('Title' + more, it.kind === 'ojs' ? 'Leave empty to use the OJS title.' : '', text(t[l], function (v) { t[l] = v; }, { id: a, placeholder: it.kind === 'ojs' ? it.label : '' }), a), it.kind === 'link' && row('Address' + more, '', text(u[l], function (v) { u[l] = v; }, { id: c, placeholder: 'https://…' }), c)];
      }), h('div', { class: 'cd-row' }, h('div', { class: 'cd-btns' }, b, it.kind === 'page' && btn('Edit page content', function () { if (pageEd.touched && !confirm('Close without saving the menu?')) return; pageEd = null; section = 'pages'; history.replaceState(null, '', '#pages'); show('pages'); edit('n' + id); }),
        it.kind === 'link' && id && btn('Delete link', async function () { if (!confirm('Delete "' + it.label + '" from every menu?')) return; try { take(await api('itemDelete', { id: id })); N = S.nav; openId = 0; tree = tree.reduce(function (a, x) { x.kids = x.kids.filter(function (k) { return k !== id; }); return a.concat(x.id === id ? x.kids.map(function (k) { return { id: k, kids: [] }; }) : [x]); }, []); refresh(); draw(); out.className = 'cd-msg is-ok'; out.textContent = 'Link deleted'; } catch (e) { bad(e); } }, 'is-danger'))));
    }
    function line(id, tools, kid) {
      var it = N.items[id], open = openId === id; if (!it) return null;
      return h('div', { class: 'cd-item' + (kid ? ' is-kid' : '') }, h('div', { class: 'cd-line is-nav' }, h('button', { type: 'button', class: 'cd-sum', 'aria-expanded': open ? 'true' : 'false', on: { click: function () { openId = open ? 0 : id; draw(); } } }, h('span', { class: 'cd-who' }, h('b', { text: it.label }), h('small', { text: sub(it) }))), h('span', { class: 'cd-tools' }, tools)), open && form(id, it));
    }
    function swap(a, i, j) { var x = a.splice(i, 1)[0]; a.splice(j, 0, x); touch(); }
    function draw() {
      box.textContent = ''; rest.textContent = '';
      tree.forEach(function (t, i) {
        add(box, line(t.id, [ibtn('up', 'Move up', function () { swap(tree, i, i - 1); }, i === 0), ibtn('down', 'Move down', function () { swap(tree, i, i + 1); }, i === tree.length - 1),
          ibtn('next', 'Make a submenu of the item above', function () { var up = tree[i - 1]; tree.splice(i, 1); up.kids = up.kids.concat(t.id, t.kids); touch(); }, i === 0), ibtn('x', 'Take out of the menu', function () { tree.splice.apply(tree, [i, 1].concat(t.kids.map(function (k) { return { id: k, kids: [] }; }))); touch(); })]));
        t.kids.forEach(function (k, n) {
          add(box, line(k, [ibtn('up', 'Move up', function () { swap(t.kids, n, n - 1); }, n === 0), ibtn('down', 'Move down', function () { swap(t.kids, n, n + 1); }, n === t.kids.length - 1),
            ibtn('prev', 'Move to the top level', function () { t.kids.splice(n, 1); tree.splice(i + 1, 0, { id: k, kids: [] }); touch(); }), ibtn('x', 'Take out of the menu', function () { t.kids.splice(n, 1); touch(); })], true));
        });
      });
      if (!tree.length) box.appendChild(h('p', { class: 'cd-empty', text: 'This menu is empty. Add items from the list below.' }));
      var u = used(), ids = Object.keys(N.items).map(Number).filter(function (x) { return !u[x]; }).sort(function (a, b) { return N.items[a].label.localeCompare(N.items[b].label); });
      ids.forEach(function (x) { add(rest, line(x, btn('Add', function () { tree.push({ id: x, kids: [] }); touch(); }))); });
      if (!ids.length) rest.appendChild(h('p', { class: 'cd-empty', text: 'Every item is in this menu.' }));
    }
    var fresh = h('div'), nb = btn('New link', function () { nb.hidden = true; fresh.appendChild(h('div', { class: 'cd-item' }, form(0, { kind: 'link', title: {}, url: {}, label: '' }, function (id) { fresh.textContent = ''; nb.hidden = false; tree.push({ id: id, kids: [] }); touch(); }))); }, 'is-add', 'plus');
    draw();
    return [N.menus.length > 1 && h('div', { class: 'cd-half cd-pick' }, select(M.id, N.menus.map(function (m) { return [m.id, m.title]; }), function (v) { if (pageEd.touched && !confirm('Close without saving the menu?')) { this.value = M.id; show('nav', true); return; } navMenu = +v; show('nav', true); }, { 'aria-label': 'Menu' })),
      free('Items in this menu', 'The order here is the order on the site. Click an item to rename it. Indented items appear in the dropdown.', box), h('div', { class: 'cd-list cd-group' }, fresh, nb, h('a', { class: 'cd-btn is-add', href: '#pages' }, ico('page'), 'New page')),
      free('Not in this menu', '', rest), h('div', { class: 'cd-bar is-page' }, out, btn('Preview', openPv, 'cd-pvopen', 'eye'), sv)];
  }

  /* ---------- salin & atur ulang ---------- */
  function copyPanel() {
    var f = h('input', { type: 'file', accept: '.json,application/json', hidden: true, on: { change: async function () {
      var file = f.files[0]; f.value = ''; if (!file) return;
      try {
        var j = JSON.parse(await file.text()); if (j.type !== 'cheesa-theme-settings' || !j.values) throw 0;
        var n = 0, own = j.journal === S.journal.path, file = /^ctx\.(pageHeaderLogoImage|journalThumbnail|homepageImage|favicon|styleSheet|name|acronym|onlineIssn|printIssn|publisher|description|about)/;
        for (var k in j.values) if (k in cur && typeof j.values[k] === typeof cur[k] && (own || !file.test(k))) { cur[k] = j.values[k]; n++; }   // berkas gambar dan identitas jurnal tidak ikut ke jurnal lain
        stash(); show('copy', true); refresh(); say(n + ' settings loaded. Check the preview, then click Save.', 'ok');
      } catch (e) { say('This file does not contain settings from the CHEESA theme dashboard.', 'bad'); }
    } } });
    return [h('div', { class: 'cd-card' },
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Save the settings as a file' }), h('p', { text: 'Contains every setting in this dashboard except pages and menus. Uploaded images stay on the server and are not in the file.' })), btn('Download settings', function () {
        var a = h('a', { href: URL.createObjectURL(new Blob([JSON.stringify({ type: 'cheesa-theme-settings', version: S.version, journal: S.journal.path, values: cur }, null, 1)], { type: 'application/json' })), download: 'cheesa-theme-' + S.journal.path + '-' + new Date().toISOString().slice(0, 10) + '.json' }); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
      })),
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Load settings from a file' }), h('p', { text: 'The result shows in the preview first. The site changes only after you click Save.' })), btn('Choose a file', function () { f.click(); }), f),
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Return to the theme defaults' }), h('p', { text: 'Logo, images, footer content, sidebar blocks, the hero, widgets, pages and menus stay as they are. The site changes only after you click Save.' })), btn('Reset everything', function () {
        if (!confirm('Reset all theme settings to the defaults? This also empties the lists of editors and reviewers.')) return;
        for (var k in S.defaults) if (k in cur && !/^(hero|w)\.|^chHero$/.test(k)) cur[k] = S.defaults[k];
        stash(); show('copy', true); refresh(); say('Defaults loaded. Click Save to apply them.', 'ok');
      }, 'is-danger')))];
  }

  /* ---------- daftar bagian ---------- */
  var NAV = [
    ['Look', [
      ['look', 'Colours and fonts', 'color', 'Base colours, the font and the page width.', 'home', function () {
        return [free('Ready-made palettes', '', h('div', { class: 'cd-pals' }, PALETTES.map(function (p) { return h('button', { type: 'button', on: { click: function () { cur.chNavy = p[1]; cur.chAccent = p[2]; cur.chHeaderAccent = p[2]; set('chNavy', p[1]); show('look', true); } } }, h('span', { style: 'background:linear-gradient(120deg,' + p[1] + ' 62%,' + p[2] + ' 62%)' }), p[0]); }))),
          group('Colours', '', opt('chNavy'), opt('chAccent'), opt('chHeaderAccent')), group('Font and width', '', ext('chFont', 'Site font', 'Some special text keeps its original font.', 'select', Object.keys(S.fonts).map(function (k) { return [k, S.fonts[k]]; })), opt('chLayout')),
          group('Base styles', 'From the OJS Default Theme. They apply where CHEESA has no style of its own.', opt('typography', 'Typography', ''), opt('baseColour', 'Base colour', ''))];
      }],
      ['brand', 'Logo and images', 'image', 'The logo, homepage image, thumbnail and browser icon.', 'home', function () { return [langTabs(), group('', '', ctxImage('pageHeaderLogoImage', 'Logo', 'Shown at the top of every page.', 1200), ctxImage('homepageImage', 'Homepage image', '', 1920), opt('useHomepageImageAsHeader', 'Use the homepage image behind the header', ''),
        ctxImage('journalThumbnail', 'Journal thumbnail', 'A small image for the list of journals on this site.', 600), opt('showDescriptionInJournalIndex', 'Journal summary in the list of journals', ''), ctxImage('favicon', 'Favicon', 'The icon on the browser tab. A square image works best.', 96, true))]; }],
      ['header', 'Header', 'header', 'The top of the site and the main menu.', 'home', function () { return [group('Colours', '', opt('chIssnColor', 'ISSN numbers'), opt('chMenuIconColor', 'Menu icons'), opt('chLoginBg', 'Login button background'), opt('chLoginText', 'Login button text'), opt('chSearchBg', 'Search button'), opt('chMenuLine', 'Line below the menu')), free('Register button', 'Shown to visitors who are not logged in. Leave the text empty to use only the OJS user menu.', regMenu('chRegisterMenu'))]; }],
      ['hero', 'Hero', 'hero', 'The large banner with the journal description.', 'home', heroPanel],
      ['footer', 'Footer', 'footer', 'The bottom of every page.', 'home', function () { return [group('Colours', '', ext('chFooterBg', 'Footer background', 'Leave empty to follow the main colour.', 'color', 'Same as the main colour'), ext('chFooterLine', 'Line above the footer', 'Leave empty to follow the accent colour.', 'color', 'Same as the accent colour')), free('Content', 'Scripts in this code run on the site, so edit it with care.', h('div', null, langTabs(), ctxHtml('pageFooter', 'Footer content')))]; }]
    ]],
    ['Pages', [
      ['home', 'Home page', 'home', 'What the middle of the front page shows.', 'home', function () { return [group('Home page sections', '', opt('chUpcoming', 'Upcoming Issue tab', 'The next issue and its scheduled articles.'), opt('chHomeArticles', 'Articles of the latest issue', 'Off: the home page shows only the issue details.')),
        h('p', { class: 'cd-gh' }, 'The blocks in the left and right columns are under ', h('a', { href: '#side', text: 'Sidebar' }), '. The layout of the announcements is under ', h('a', { href: '#news', text: 'Announcements' }), ', and the place of the indexing logos under ', h('a', { href: '#indexing', text: 'Indexing' }), '.'),
        free('Additional content', 'Text shown on the home page.', h('div', null, langTabs(), ctxHtml('additionalHomeContent', 'Additional content')))]; }],
      ['articles', 'Articles and archive', 'article', 'Article cards and the article page.', 'article', function () { return [group('Article cards', '', opt('chCardStats', 'Author countries and statistics'), opt('chCardCitations', 'Dimensions citation badge')), group('Article page', '', opt('chCorrEmail', 'Corresponding author'), opt('chArticleFacts', 'Process dates, editor and licence'))]; }],
      ['pick', 'Editorial Pick', 'article', 'Chosen articles on the home page.', 'home', pickPanel],
      ['figs', 'Journal figures', 'chart', 'Acceptance rate, days to decision and other numbers on the home page.', 'home', figPanel],
      ['rank', 'Article rankings', 'chart', 'The page with the most read and downloaded articles.', 'rankings', rankPanel],
      ['side', 'Sidebar', 'side', 'Which blocks are on, and in which column.', 'home', function () { return [newBlock(), sideBlocks(), free('Other pages', 'Other pages show only a left column. Choose its blocks here, by block title. Page = the part of the address after the journal name, for example article/view. An asterisk (*) means all other pages. Separate several with commas.', lines('chSidebarPages', [['Pages', 'about/submissions'], ['Blocks', 'Submission Menu, Actions']], { add: 'Add a rule', empty: 'No rules yet. The theme uses its default order.' }))]; }],
      ['formats', 'Lists and dates', 'index', 'How many items a list shows, and how dates are written.', 'archive', formatsPanel],
      ['widgets', 'Widgets', 'grid', 'What the widgets in the sidebar show.', 'home', widgetsPanel],
      ['pages', 'Pages', 'page', 'Pages made in OJS under Navigation or Static Pages. Changes are saved at once.', null, pagesPanel],
      ['nav', 'Menu', 'menu', 'The items of the site menus and their order. Visitors see changes after you click Save menu.', 'home', navPanel]
    ]],
    ['Journal', [
      ['info', 'Journal details', 'info', 'The title, ISSN, publisher and the About page.', 'about', infoPanel],
      ['texts', 'Information and privacy', 'page', 'Texts for readers, authors and librarians, and the privacy statement.', 'readers', textsPanel],
      ['news', 'Announcements', 'article', 'How announcements look on the home page, and the announcement page.', 'home', newsPanel],
      ['quick', 'Buttons and social media', 'link', 'The Quick Actions panel in the sidebar.', 'home', function () { return [group('Quick buttons', '', opt('chSubmitUrl', 'Submit Your Paper link'), opt('chReviewerUrl', 'Become a Reviewer link')), free('Social media', 'Names with an icon: Instagram, Whatsapp, Facebook, Twitter, X, Youtube, Linkedin, Telegram, Tiktok, Website, Email.', lines('chSocial', [['Name', 'Instagram'], ['Address', 'https://…']], { add: 'Add an account', empty: 'No accounts yet.' }))]; }],
      ['board', 'Editors and reviewers', 'people', 'Cards with photos and profile links, in two separate lists.', 'board', boardPanel],
      ['citations', 'Citations', 'chart', 'Numbers from Scopus and Google Scholar.', 'scopus', citationsPanel],
      ['indexing', 'Indexing', 'index', 'The moving strip of indexing logos on the home page.', 'home', function () { return [group('', '', opt('chIndexPos', 'Place on the home page', 'The journal information is the Additional content at the bottom of the home page.')), free('Logo', 'If empty, the list is made automatically from the "CHEESA Profiles" block.', lines('chIndexing', [['Name', 'Google Scholar'], ['Logo', 'image'], ['Link', 'https://…']], { add: 'Add a logo', empty: 'No logos yet.' }))]; }]
    ]],
    ['System', [
      ['advanced', 'Advanced', 'code', 'Settings for people who know CSS.', 'home', function () { return [group('', '', ctxCss(), ext('chCustomCss', 'Extra CSS', 'Loaded after the theme styles on every public page.', 'code', 14), opt('chLegacy', 'Load the older CHEESA code from the theme')), codePanel()]; }],
      ['copy', 'Copy and reset', 'copy', 'Back up the settings, take them to another journal, or start again.', 'home', copyPanel],
      ['plugins', 'Plugins and versions', 'info', 'CHEESA plugins installed on the server.', null, function () { return [h('div', { class: 'cd-card' }, S.plugins.map(function (p) { return h('div', { class: 'cd-row is-switch' }, h('div', { class: 'cd-lab' }, h('label', { text: p.name }), h('p', { text: p.version + (p.merged ? '. Now part of the theme, so this plugin can be deleted.' : '') })), h('span', { class: 'cd-tag' + (p.on ? '' : ' is-off'), text: p.on ? 'Enabled' : 'Disabled' })); })), h('div', { class: 'cd-btns' }, h('a', { class: 'cd-btn', href: S.urls.panel, text: 'Open CHEESA Control Panel' }), h('a', { class: 'cd-btn', href: S.urls.plugins, text: 'OJS plugin list' }))]; }]
    ]]
  ], ALL = {};
  /* ---------- kerangka ---------- */
  var main = h('main', { class: 'cd-main', tabindex: '-1' }), links = {};
  var nav = h('nav', { class: 'cd-nav', 'aria-label': 'Dashboard sections' }, NAV.map(function (g) { return [h('h3', { text: g[0] }), g[1].map(function (s) { ALL[s[0]] = s; return links[s[0]] = h('a', { href: '#' + s[0] }, ico(s[2]), h('span', { text: s[1] })); })]; }));
  var side = h('aside', { class: 'cd-side' }, h('a', { class: 'cd-back', href: S.urls.back }, ico('back'), 'Back to OJS'), h('div', { class: 'cd-brand' }, h('span', { class: 'cd-hex', text: S.journal.mark }), h('div', null, h('strong', { text: 'Theme dashboard' }), h('small', { text: S.journal.name }))), nav);
  // HP: halaman pertama adalah daftar semua bagian; tombol di kiri atas kembali ke daftar itu
  var small = window.matchMedia('(max-width: 760px)');
  function openPv() { app.classList.add('is-pv'); fit(); }
  var title = h('strong'), backTo = h('a', { class: 'cd-tb-back' }, ico('back'), h('span'));
  var mobile = h('div', { class: 'cd-top' }, backTo, title, btn('Preview', openPv, 'cd-pvopen', 'eye'));
  bar.insertBefore(btn('Preview', openPv, 'cd-pvopen', 'eye'), bar.firstChild);
  function menuPanel() {
    return NAV.map(function (g) { return h('section', { class: 'cd-group' }, h('h2', { text: g[0] }), h('div', { class: 'cd-card cd-menu' }, g[1].map(function (s) { return h('a', { href: '#' + s[0] }, ico(s[2]), h('span', null, h('b', { text: s[1] }), h('small', { text: s[3] })), ico('next')); }))); });
  }
  ALL.menu = ['menu', 'Theme dashboard', '', S.journal.name, 'home', menuPanel];
  function show(id, keep) {
    var s = ALL[id] || (small.matches ? ALL.menu : ALL.look), y = main.scrollTop; section = s[0]; pageEd = null;
    for (var k in links) if (k === section) links[k].setAttribute('aria-current', 'page'); else links[k].removeAttribute('aria-current');
    var top = section === 'menu';
    title.textContent = top ? 'Theme dashboard' : s[1]; backTo.href = top ? S.urls.back : '#menu'; backTo.lastChild.textContent = top ? 'OJS' : 'All settings'; app.classList.toggle('is-menu', top);
    app.classList.toggle('is-full', !s[4]); bar.hidden = false; main.textContent = '';
    add(main, h('div', { class: 'cd-in-main' }, h('h1', { text: s[1] }), h('p', { class: 'cd-lead', text: s[3] }), s[5]()));
    main.scrollTop = keep ? y : 0;
    if (!keep) { if (note && note[1] !== 'bad') note = null; paintBar(); if (s[4] === 'board') boardPreview(); else if (s[4]) previewOf(s[4]); }
  }
  window.addEventListener('hashchange', function () {
    var id = location.hash.slice(1);
    if (pageEd && pageEd.touched && !confirm(pageEd.nav ? 'Close without saving the menu?' : 'Close without saving this page?')) { history.replaceState(null, '', '#' + section); return; }
    show(id);
  });
  app.textContent = ''; add(app, [mobile, side, h('div', { class: 'cd-col1' }, main, bar), pv, dl]);
  links.pages.addEventListener('click', function () { if (section === 'pages' && pageEd) pageEd.close(); });

  try { var old = JSON.parse(localStorage.getItem(KEY) || 'null'); if (old) { for (var k in old) if (k in cur && typeof old[k] === typeof cur[k]) cur[k] = old[k]; if (isDirty()) note = ['Your unsaved changes were restored', 'ok']; } } catch (e) {}
  var first = note; show(location.hash.slice(1)); note = first; paintBar(); fit(); push();
})();
