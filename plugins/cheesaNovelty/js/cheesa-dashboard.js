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
    index: 'M4 6c0-1.700 3.600-3 8-3s8 1.300 8 3-3.600 3-8 3-8-1.300-8-3Zm0 0v12c0 1.700 3.600 3 8 3s8-1.300 8-3V6M4 12c0 1.700 3.600 3 8 3s8-1.300 8-3', code: 'M8 7l-5 5 5 5M16 7l5 5-5 5', copy: 'M12 4v11m-5-5 5 5 5-5M4 20h16', info: 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 11v5M12 8h.01',
    up: 'M6 15l6-6 6 6', down: 'M6 9l6 6 6-6', trash: 'M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v5M14 11v5', plus: 'M12 5v14M5 12h14', grip: 'M9 6h.01M15 6h.01M9 12h.01M15 12h.01M9 18h.01M15 18h.01',
    image: 'M3 5h18v14H3zM3 16l5-5 4 4 3-3 6 5M15.500 9h.01', menu: 'M4 6h16M4 12h16M4 18h16', next: 'M9 6l6 6-6 6',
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
  S.previews.forEach(function (p) { pick.appendChild(h('option', { value: p[1], text: p[0] })); });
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
    [].forEach.call(d.querySelectorAll('.pkp_block .title'), function (t) { var s = t.textContent.replace(/\s+/g, ' ').trim(); if (s && blocks.indexOf(s) < 0) { blocks.push(s); paintBlocks(); } });
    d.addEventListener('click', function (e) {   // tetap di mode pratinjau saat tautan diklik
      var a = e.target.closest && e.target.closest('a[href]'); if (!a || e.defaultPrevented) return;
      var raw = a.getAttribute('href'); if (raw.charAt(0) === '#') return;
      e.preventDefault();
      if (a.origin !== location.origin || a.target === '_blank') { if (/^https?:/.test(a.href)) window.open(a.href, '_blank', 'noopener'); return; }
      keepY = 0; pick.selectedIndex = -1; go(a.href);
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
    try { var l = frame.contentWindow.location.href; if (/^http/.test(l)) { keepY = frame.contentWindow.scrollY; if (pick.selectedIndex < 0) u = l; } } catch (e) {}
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
  function blockList(k) {
    return list((cur[k] || '').split(',').map(function (x) { return x.trim(); }).filter(Boolean), {
      add: 'Add a block', empty: 'This column has no blocks yet.', make: function () { return ''; },
      change: function (a) { set(k, a.map(function (x) { return x.replace(/,/g, ' ').trim(); }).filter(Boolean).join(', ')); },
      body: function (v, ch) { return h('div', { class: 'cd-cell' }, text(v, ch, { 'aria-label': 'Block title', placeholder: 'Block title', list: 'cd-blocks' })); }
    });
  }
  function regMenu(k) {
    var all = (cur[k] || '').split(/\r?\n/).filter(function (l) { return l.indexOf('|') > 0; }).map(function (l) { var kid = /^\s*-/.test(l), p = l.replace(/^[\s-]+/, '').split('|'); return { kid: kid, t: p[0].trim(), u: p.slice(1).join('|').trim() }; });
    var m = all.filter(function (x) { return !x.kid; })[0] || { t: '', u: '' }, kids = all.filter(function (x) { return x.kid; }).map(function (x) { return [x.t, x.u]; });
    function out() { var c = function (x) { return x.replace(/[|\n]/g, ' ').trim(); }; set(k, m.t.trim() ? [c(m.t) + '|' + m.u.trim()].concat(kids.filter(function (r) { return r[0].trim(); }).map(function (r) { return '- ' + c(r[0]) + '|' + r[1].trim(); })).join('\n') : ''); }
    return h('div', { class: 'cd-stack' }, h('div', { class: 'cd-cells' }, h('div', { class: 'cd-cell' }, h('span', { class: 'cd-mini', text: 'Button text' }), text(m.t, function (v) { m.t = v; out(); }, { 'aria-label': 'Button text', placeholder: 'Register' })), h('div', { class: 'cd-cell' }, h('span', { class: 'cd-mini', text: 'Address' }), text(m.u, function (v) { m.u = v; out(); }, { 'aria-label': 'Button address', placeholder: 'https://…' }))),
      h('span', { class: 'cd-mini', text: 'Dropdown items (optional)' }), list(kids, { add: 'Add a dropdown item', make: function () { return ['', '']; }, change: out, body: function (r, ch) { return [['Text', 'Author'], ['Address', 'https://…']].map(function (c, j) { return h('div', { class: 'cd-cell' }, h('span', { class: 'cd-mini', text: c[0] }), text(r[j], function (v) { r[j] = v; ch(); }, { placeholder: c[1], 'aria-label': c[0] })); }); } }));
  }
  function board() {
    var items = []; try { items = JSON.parse(cur.chBoard || '[]'); } catch (e) {}
    var cc = [['', 'Choose a country']].concat(Object.keys(S.countries).map(function (c) { return [c, S.countries[c]]; }).sort(function (a, b) { return a[1].localeCompare(b[1]); }));
    function fld(label, ctl, help) { return row(label, help, ctl); }
    return list(items, {
      add: 'Add a person', empty: 'No people yet. The first one gets the large card.', make: function () { return { name: '', role: '', aff: '', cc: '', photo: '', orcid: '', scholar: '', scopus: '', sinta: '', other: '' }; },
      confirm: function (p) { return 'Remove ' + (p.name || 'this person') + ' from the list?'; },
      change: function (a) { set('chBoard', JSON.stringify(a)); },
      head: function (p) { return [h('span', { class: 'cd-ph is-sm' }, p.photo ? h('img', { src: p.photo, alt: '', referrerpolicy: 'no-referrer' }) : (p.name || '?').charAt(0)), h('span', { class: 'cd-who' }, h('b', { text: p.name || 'No name yet' }), h('small', { text: p.role || 'No role yet' }))]; },
      body: function (p, ch) {
        function t(k, ph) { return text(p[k], function (v) { p[k] = v; ch(); }, { placeholder: ph || '' }); }
        return [fld('Name', t('name')), fld('Role', t('role', 'Editor in Chief')), fld('Institution', t('aff')), fld('Country', select(p.cc, cc, function (v) { p.cc = v; ch(); }), 'The flag is added automatically.'),
          fld('Photo', image(p.photo, function (v) { p.photo = v; ch(); }), 'Upload a photo, or paste a Google Drive link that anyone can view.'), fld('ORCID iD', t('orcid', '0000-0000-0000-0000')), fld('Google Scholar profile', t('scholar', 'https://…')), fld('Scopus profile', t('scopus', 'https://…')), fld('SINTA profile', t('sinta', 'https://…')),
          fld('Other profiles', area(p.other, function (v) { p.other = v; ch(); }, { rows: 3 }), 'One address per line, for example Web of Science or ResearchGate.')].map(function (r) { var l = r.querySelector('label'), c = r.querySelector('.cd-in'); if (l && c && !c.id) { c.id = 'f' + (++uid); l.htmlFor = c.id; } return r; });
      }
    });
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
  function ctxCss() {
    var box = h('div', { class: 'cd-stack' }), k = 'ctx.styleSheet';
    var up = upBtn('.css,text/css', async function (file) { if (!/\.css$/i.test(file.name)) throw fail('Choose a file that ends in .css.'); if (file.size > 1400000) throw fail('The file is too large.'); set(k, (await api('upload', { 'for': 'styleSheet', file: await b64file(file) })).name); draw(); });
    function draw() {
      box.textContent = '';
      add(box, [h('div', { class: 'cd-mini' }, cur[k] ? h('a', { href: S.urls.files + encodeURIComponent(cur[k]), target: '_blank', rel: 'noopener', text: cur[k] }) : 'No style sheet'), h('div', { class: 'cd-btns' }, up, cur[k] && btn('Remove', function () { set(k, ''); draw(); }))]);
    }
    draw(); return row('Journal style sheet', 'A .css file loaded after the theme.', box);
  }
  /** Blok sidebar: yang aktif di atas sesuai urutan, sisanya di bawah. */
  function sideBlocks() {
    var k = 'ctx.sidebar', box = h('div', { class: 'cd-list' });
    function draw() {
      var on = cur[k].split(',').filter(Boolean), off = Object.keys(S.blocks).filter(function (b) { return on.indexOf(b) < 0; }).sort(function (a, b) { return S.blocks[a].localeCompare(S.blocks[b]); });
      function put(a) { set(k, a.join(',')); draw(); }
      function move(i, j) { var a = on.slice(), x = a.splice(i, 1)[0]; a.splice(j, 0, x); put(a); }
      box.textContent = '';
      on.concat(off).forEach(function (b, i) {
        var act = i < on.length, name = S.blocks[b] || b;
        box.appendChild(h('div', { class: 'cd-item' }, h('div', { class: 'cd-line is-block' }, h('span', { class: 'cd-who' }, h('b', { text: name })),
          act && [ibtn('up', 'Move ' + name + ' up', function () { move(i, i - 1); }, i === 0), ibtn('down', 'Move ' + name + ' down', function () { move(i, i + 1); }, i === on.length - 1)],
          h('button', { type: 'button', role: 'switch', class: 'cd-sw', 'aria-label': name, 'aria-checked': act ? 'true' : 'false', on: { click: function () { put(act ? on.filter(function (x) { return x !== b; }) : on.concat(b)); } } }))));
      });
    }
    draw(); return box;
  }
  function group(title, help) { return h('section', { class: 'cd-group' }, title && h('h2', { text: title }), help && h('p', { class: 'cd-gh', text: help }), h('div', { class: 'cd-card' }, [].slice.call(arguments, 2))); }
  function free(title, help, node) { return h('section', { class: 'cd-group' }, h('h2', { text: title }), help && h('p', { class: 'cd-gh', text: help }), node); }

  var PALETTES = [['CHEESA', '#030271', '#ed991f'], ['Ocean blue', '#0b3a5b', '#f2b630'], ['Dark green', '#0f4a3a', '#e0a030'], ['Maroon', '#6b1230', '#e8a33d'], ['Charcoal', '#1f2937', '#f59e0b']];
  function heroPanel() {
    if (!S.hero) return [h('p', { class: 'cd-empty', text: 'The hero comes from the Journal Hero plugin. Install and enable that plugin, then reload this page.' })];
    function e(k, l, help, kind, arg) { return ext('hero.' + k, l, help, kind, arg); }
    return [
      group('Look', '', e('style', 'Style', 'Carousel: title, highlights and issue covers. Profile: latest cover, journal facts, statistics and the submission card.', 'select', [['carousel', 'Carousel'], ['profile', 'Profile']]), e('pages', 'Show on', '', 'select', [['home', 'Home page only'], ['all', 'All pages']]),
        e('position', 'Position', '', 'select', [['beforeHeader', 'At the very top, above the header'], ['beforeMenu', 'Inside the header, above the menu'], ['afterHeader', 'Directly below the header and menu'], ['beforeContent', 'Just before the main content']]),
        e('layout', 'Width', '', 'select', [['boxed', 'Same width as the content'], ['full', 'Full screen width']]), e('size', 'Height', '', 'select', [['compact', 'Compact'], ['normal', 'Large']]),
        e('font', 'Font', '', 'select', [['inter', 'Inter'], ['interSerif', 'Inter with a serif title'], ['jakarta', 'Plus Jakarta Sans'], ['outfit', 'Outfit'], ['theme', 'Same as the theme']]), e('colorPrimary', 'Main colour', '', 'color'), e('colorAccent', 'Accent colour', '', 'color'), e('colorRank', 'Accreditation label colour', '', 'color')),
      group('Content', 'Leave the title or description empty to use the journal data from OJS.', e('heroTitle', 'Title'), e('subtitle', 'Subtitle', 'Used by the Profile style.'), e('eyebrow', 'Small text above the title'), e('heroDescription', 'Description', '', 'area'), e('descriptionLength', 'Description length (characters)', '', 'num'),
        e('stats', 'Statistics', 'Used by the Profile style. One statistic per line, in the same format as in the Journal Hero settings.', 'area'), e('showSubmit', 'Submission card', 'Used by the Profile style.', 'bool'), e('showFeatures', 'Journal highlights', '', 'bool'), e('showStrip', 'Feature strip below the hero', '', 'bool')),
      group('Accreditation and ISSN', '', e('rankLabel', 'Accreditation label'), e('rankValue', 'Accreditation value'), e('rankUrl', 'Accreditation link'), e('showIssn', 'Show the ISSN', '', 'bool'), e('printIssnUrl', 'Print ISSN link'), e('onlineIssnUrl', 'Online ISSN link'), e('doiPrefix', 'DOI prefix'), e('license', 'Licence'), e('frequency', 'Publication frequency')),
      group('Images', '', e('media', 'Image beside the text', '', 'select', [['carousel', 'Covers of several issues'], ['current', 'Cover of the latest issue'], ['logo', 'Journal logo'], ['image', 'Your own image'], ['none', 'No image']]), e('mediaUrl', 'Your own image', '', 'image'), e('mediaLink', 'Image link'), e('coverCount', 'Number of covers', '', 'num'), e('backgroundUrl', 'Hero background', '', 'image'), e('useHomepageImage', 'Use the OJS homepage image as background', '', 'bool'))
    ];
  }

  /* ---------- halaman statis ---------- */
  var pageEd = null, where = 'none';
  function take(j) { ['pages', 'parents', 'templates', 'pagesOn', 'hasMenu', 'locales'].forEach(function (k) { if (k in j) S[k] = j[k]; }); }
  async function pageDo(verb, data, okMsg) { try { var j = await api(verb, data); take(j); say(typeof okMsg === 'function' ? okMsg(j) : okMsg, 'ok'); show('pages', true); return j; } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); } }
  function whereSel(v, fn) { return select(v, [['none', 'Do not add to the menu'], ['top', 'Top level of the main menu']].concat(S.parents.map(function (p) { return [p.id, 'Under "' + p.title + '"']; })), fn, { 'aria-label': 'Place in the main menu' }); }
  function pagesPanel() {
    if (!S.pagesOn) return [h('p', { class: 'cd-empty' }, 'Static pages use the "Static Pages Plugin" that comes with OJS. ', h('a', { href: S.urls.plugins, text: 'Enable it in the plugin list' }), ', then reload this page.')];
    var miss = S.templates.filter(function (t) { return !t.exists; });
    return [
      free('Pages of this journal', '', h('div', { class: 'cd-list' }, S.pages.length ? S.pages.map(function (p) {
        return h('div', { class: 'cd-item' }, h('div', { class: 'cd-line is-page' }, h('span', { class: 'cd-who' }, h('b', { text: p.title || p.path }), h('small', { text: '/' + p.path })), p.menu && h('span', { class: 'cd-tag', text: 'In the menu' }),
          h('a', { class: 'cd-btn', href: p.url, target: '_blank', rel: 'noopener', text: 'Open' }), btn('Edit', function () { edit(p.id); }), ibtn('trash', 'Delete page', function () { if (confirm('Permanently delete the page "' + (p.title || p.path) + '"? Its content cannot be recovered.')) pageDo('pageDelete', { id: p.id }, 'Page deleted'); })));
      }) : h('p', { class: 'cd-empty', text: 'There are no static pages yet.' }), btn('New page', function () { edit(0); }, 'is-main', 'plus'))),
      free('Pages journals usually need', 'Each page starts with a draft text and can be opened at its address straight away. Complete the parts in [square brackets] before you add it to the menu.', h('div', { class: 'cd-stack' },
        S.hasMenu && h('div', { class: 'cd-half' }, h('span', { class: 'cd-mini', text: 'Place in the main menu' }), whereSel(where, function (v) { where = v; })),
        h('div', { class: 'cd-tpls' }, S.templates.map(function (t) { return h('div', { class: 'cd-tpl' }, h('span', { text: t.title }), t.exists ? h('span', { class: 'cd-ok', title: 'Already exists' }, ico('check')) : btn('Create', function () { pageDo('pageCreate', { keys: [t.key], menu: where }, t.title + ' created'); })); })),
        miss.length > 1 && h('div', null, btn('Create all missing pages', function () { if (confirm('Create ' + miss.length + ' pages with a draft text?')) pageDo('pageCreate', { keys: miss.map(function (t) { return t.key; }), menu: where }, function (j) { return j.made + (j.made === 1 ? ' page created' : ' pages created'); }); }))))
    ];
  }
  async function edit(id) {
    var p = { id: 0, path: '', title: {}, content: {} };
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
        var j = await api('pageSave', { id: p.id, path: p.path, title: p.title, content: c, menu: menu }); take(j); p.id = j.id; mine = S.pages.filter(function (x) { return x.id === j.id; })[0]; changed = {}; menu = 'none';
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
    function t(label, title, fn2) { return h('button', { type: 'button', title: title, 'aria-label': title, on: { mousedown: function (e) { e.preventDefault(); }, click: fn2 } }, label); }
    function draw() {
      wrap.textContent = '';
      var tools = h('div', { class: 'cd-tb' }, !code && [t(h('b', { text: 'B' }), 'Bold', function () { cmd('bold'); }), t(h('i', { text: 'I' }), 'Italic', function () { cmd('italic'); }), t('Heading', 'Section heading', function () { cmd('formatBlock', 'h2'); }), t('Subheading', 'Subheading', function () { cmd('formatBlock', 'h3'); }), t('Paragraph', 'Normal paragraph', function () { cmd('formatBlock', 'p'); }),
        t('• List', 'Bulleted list', function () { cmd('insertUnorderedList'); }), t('1. List', 'Numbered list', function () { cmd('insertOrderedList'); }), t('Link', 'Insert a link', function () { var u = prompt('Link address', 'https://'); if (u && /^(https?:\/\/|mailto:|\/|#)/i.test(u)) cmd('createLink', u); }), t('Undo', 'Undo', function () { cmd('undo'); })],
        h('button', { type: 'button', class: 'is-mode', disabled: complex && code, 'aria-pressed': code ? 'true' : 'false', on: { click: function () { if (!code) { code = true; } else if (/<(script|style|iframe|form|object|embed|svg|canvas)\b|\son\w+\s*=|javascript:/i.test(html)) { complex = true; } else code = false; draw(); } } }, 'HTML'));
      add(wrap, [tools, complex && h('p', { class: 'cd-gh', text: 'This text contains special code, so it can only be edited as HTML.' })]);
      if (code) { ta.value = html; wrap.appendChild(ta); } else { ed.innerHTML = html || '<p><br></p>'; wrap.appendChild(ed); }
    }
    draw(); return wrap;
  }

  /* ---------- salin & atur ulang ---------- */
  function copyPanel() {
    var f = h('input', { type: 'file', accept: '.json,application/json', hidden: true, on: { change: async function () {
      var file = f.files[0]; f.value = ''; if (!file) return;
      try {
        var j = JSON.parse(await file.text()); if (j.type !== 'cheesa-theme-settings' || !j.values) throw 0;
        var n = 0, own = j.journal === S.journal.path, file = /^ctx\.(pageHeaderLogoImage|journalThumbnail|homepageImage|favicon|styleSheet)/;
        for (var k in j.values) if (k in cur && typeof j.values[k] === typeof cur[k] && (own || !file.test(k))) { cur[k] = j.values[k]; n++; }   // berkas gambar tidak ikut ke jurnal lain
        stash(); show('copy', true); refresh(); say(n + ' settings loaded. Check the preview, then click Save.', 'ok');
      } catch (e) { say('This file does not contain settings from the CHEESA theme dashboard.', 'bad'); }
    } } });
    return [h('div', { class: 'cd-card' },
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Save the settings as a file' }), h('p', { text: 'Contains every setting in this dashboard except static pages. Uploaded images stay on the server and are not in the file.' })), btn('Download settings', function () {
        var a = h('a', { href: URL.createObjectURL(new Blob([JSON.stringify({ type: 'cheesa-theme-settings', version: S.version, journal: S.journal.path, values: cur }, null, 1)], { type: 'application/json' })), download: 'cheesa-theme-' + S.journal.path + '-' + new Date().toISOString().slice(0, 10) + '.json' }); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
      })),
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Load settings from a file' }), h('p', { text: 'The result shows in the preview first. The site changes only after you click Save.' })), btn('Choose a file', function () { f.click(); }), f),
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Return to the theme defaults' }), h('p', { text: 'Logo, images, footer content, sidebar blocks, the hero and static pages stay as they are. The site changes only after you click Save.' })), btn('Reset everything', function () {
        if (!confirm('Reset all theme settings to the defaults? This also empties the editorial board.')) return;
        for (var k in S.defaults) if (k in cur && k.indexOf('hero.')) cur[k] = S.defaults[k];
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
      ['hero', 'Hero', 'hero', 'The large banner on the home page, from the Journal Hero plugin.', 'home', heroPanel],
      ['footer', 'Footer', 'footer', 'The bottom of every page.', 'home', function () { return [group('Colours', '', ext('chFooterBg', 'Footer background', 'Leave empty to follow the main colour.', 'color', 'Same as the main colour'), ext('chFooterLine', 'Line above the footer', 'Leave empty to follow the accent colour.', 'color', 'Same as the accent colour')), free('Content', 'Scripts in this code run on the site, so edit it with care.', h('div', null, langTabs(), ctxHtml('pageFooter', 'Footer content')))]; }]
    ]],
    ['Pages', [
      ['home', 'Home page', 'home', 'What the front page shows, and in which order.', 'home', function () { return [group('Home page sections', '', opt('chCoverCard', 'Journal Issue card', 'Cover of the latest issue in the left column.'), opt('chUpcoming', 'Upcoming Issue tab', 'The next issue and its scheduled articles.'), opt('chHomeArticles', 'Articles of the latest issue', 'Off: the home page shows only the issue details.')),
        free('Left column', 'From top to bottom. Use the titles of sidebar blocks.', blockList('chLeftBlocks')), free('Right column', 'Blocks that are in neither list go to the bottom of this column.', blockList('chRightBlocks')),
        free('Additional content', 'Text shown on the home page.', h('div', null, langTabs(), ctxHtml('additionalHomeContent', 'Additional content')))]; }],
      ['articles', 'Articles and archive', 'article', 'Article cards and the article page.', 'article', function () { return [group('Article cards', '', opt('chCardStats', 'Author countries and statistics'), opt('chCardCitations', 'Dimensions citation badge')), group('Article page', '', opt('chCorrEmail', 'Corresponding author'), opt('chArticleFacts', 'Process dates, editor and licence'))]; }],
      ['side', 'Sidebar', 'side', 'Which blocks are on, and where they appear.', 'about', function () { return [free('Blocks', 'Turn a block on to show it on the site.', sideBlocks()), free('Left column by page', 'For pages other than the home page. Page = the part of the address after the journal name, for example article/view. An asterisk (*) means all other pages. Separate several with commas.', lines('chSidebarPages', [['Pages', 'about/submissions'], ['Blocks', 'Submission Menu, Actions']], { add: 'Add a rule', empty: 'No rules yet. The theme uses its default order.' }))]; }],
      ['pages', 'Static pages', 'page', 'Create and edit guidelines and policies. Changes to pages are saved at once.', null, pagesPanel]
    ]],
    ['Journal', [
      ['quick', 'Buttons and social media', 'link', 'The quick button panel in the sidebar.', 'home', function () { return [group('Quick buttons', '', opt('chSubmitUrl', 'Submit Your Paper link'), opt('chReviewerUrl', 'Become a Reviewer link')), free('Social media', 'Names with an icon: Instagram, Whatsapp, Facebook, Twitter, X, Youtube, Linkedin, Telegram, Tiktok, Website, Email.', lines('chSocial', [['Name', 'Instagram'], ['Address', 'https://…']], { add: 'Add an account', empty: 'No accounts yet.' }))]; }],
      ['board', 'Editorial board', 'people', 'Cards for the home page and the editorial team page. The first person gets the large card.', 'team', function () { return [group('', '', ext('chBoardTeam', 'Cards on the editorial team page', 'Off: the page shows the Editorial Team text from OJS.', 'switch'), ext('chBoardHome', 'Cards on the home page', '', 'switch'), ext('chBoardTitle', 'Title on the home page'), ext('chBoardHomeCount', 'Number of people on the home page', '', 'select', [['1', '1'], ['3', '3'], ['4', '4'], ['5', '5'], ['7', '7'], ['9', '9'], ['0', 'All']])), free('People', '', board())]; }],
      ['indexing', 'Indexing', 'index', 'The moving strip of indexing logos on the home page.', 'home', function () { return [free('Logo', 'If empty, the list is made automatically from the "CHEESA Profiles" block.', lines('chIndexing', [['Name', 'Google Scholar'], ['Logo', 'image'], ['Link', 'https://…']], { add: 'Add a logo', empty: 'No logos yet.' }))]; }]
    ]],
    ['System', [
      ['advanced', 'Advanced', 'code', 'Settings for people who know CSS.', 'home', function () { return [group('', '', ctxCss(), ext('chCustomCss', 'Extra CSS', 'Loaded after the theme styles on every public page.', 'code', 14), opt('chLegacy', 'Load the older CHEESA code from the theme'))]; }],
      ['copy', 'Copy and reset', 'copy', 'Back up the settings, take them to another journal, or start again.', 'home', copyPanel],
      ['plugins', 'Plugins and versions', 'info', 'CHEESA plugins installed on the server.', null, function () { return [h('div', { class: 'cd-card' }, S.plugins.map(function (p) { return h('div', { class: 'cd-row is-switch' }, h('div', { class: 'cd-lab' }, h('label', { text: p.name }), h('p', { text: p.version })), h('span', { class: 'cd-tag' + (p.on ? '' : ' is-off'), text: p.on ? 'Enabled' : 'Disabled' })); })), h('div', { class: 'cd-btns' }, h('a', { class: 'cd-btn', href: S.urls.panel, text: 'Open CHEESA Control Panel' }), h('a', { class: 'cd-btn', href: S.urls.plugins, text: 'OJS plugin list' }))]; }]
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
    if (!keep) { if (note && note[1] !== 'bad') note = null; paintBar(); if (s[4]) previewOf(s[4]); }
  }
  window.addEventListener('hashchange', function () {
    var id = location.hash.slice(1);
    if (pageEd && pageEd.touched && !confirm('Close without saving this page?')) { history.replaceState(null, '', '#pages'); return; }
    show(id);
  });
  app.textContent = ''; add(app, [mobile, side, h('div', { class: 'cd-col1' }, main, bar), pv, dl]);
  links.pages.addEventListener('click', function () { if (section === 'pages' && pageEd) pageEd.close(); });

  try { var old = JSON.parse(localStorage.getItem(KEY) || 'null'); if (old) { for (var k in old) if (k in cur && typeof old[k] === typeof cur[k]) cur[k] = old[k]; if (isDirty()) note = ['Your unsaved changes were restored', 'ok']; } } catch (e) {}
  var first = note; show(location.hash.slice(1)); note = first; paintBar(); fit(); push();
})();
