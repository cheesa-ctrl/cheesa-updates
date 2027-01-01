/* Meridian Theme: dashboard. No outside libraries. */
(function () {
  'use strict';
  var D = document, S = JSON.parse(D.getElementById('cd-state').textContent), app = D.getElementById('cd-app');
  var saved = S.values, cur = Object.assign({}, saved), token = S.token, section = null, busy = false, lost = false;
  var KEY = 'meridianDash:' + S.journal.id + ':' + S.user;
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
  function fail(msg, code) { var e = new Error(msg); e.code = code; return e; }
  async function api(verb, data, again) {
    var opt = { credentials: 'same-origin', cache: 'no-store' }, r, t, j;
    if (data) { opt.method = 'POST'; opt.body = new URLSearchParams({ csrfToken: token, data: b64(data) }); }
    try { r = await fetch(S.urls.api.replace('VERB', 'md' + verb.charAt(0).toUpperCase() + verb.slice(1)), opt); t = await r.text(); } catch (e) { throw fail('The server cannot be reached. Check your internet connection and try again.', 'net'); }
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
  function dirty() { var o = {}; for (var k in cur) if (cur[k] !== saved[k]) o[k] = cur[k]; return o; }
  function isDirty() { return Object.keys(dirty()).length > 0; }
  function set(k, v) {
    cur[k] = v; note = null; stash(); paintBar(); refresh();
  }
  function stash() { try { var d = dirty(); if (Object.keys(d).length) localStorage.setItem(KEY, JSON.stringify(d)); else localStorage.removeItem(KEY); } catch (e) {} }
  window.addEventListener('beforeunload', function (e) { if (isDirty()) e.preventDefault(); });
  var barMsg = h('div', { class: 'cd-msg', role: 'status' }), saveBtn = btn('Save', save, 'is-main'), undoBtn = btn('Discard changes', discard);
  var bar = h('div', { class: 'cd-bar' }, barMsg, undoBtn, saveBtn), note = null;
  function say(t, kind) { note = [t, kind]; paintBar(); }
  // the dashboard wears the colours of the theme, also while they are being chosen
  function rgb(c) { c = c.slice(1); if (c.length === 3) c = c.replace(/./g, '$&$&'); return [0, 2, 4].map(function (i) { return parseInt(c.substr(i, 2), 16); }); }
  function lum(c) { var v = c.map(function (x) { x /= 255; return x <= .03928 ? x / 12.92 : Math.pow((x + .055) / 1.055, 2.4); }); return .2126 * v[0] + .7152 * v[1] + .0722 * v[2]; }
  function mix(a, b, t) { return a.map(function (x, i) { return Math.round(x * (1 - t) + b[i] * t); }); }
  function tint() {
    var K = ['primary', 'accent', 'background', 'ink'].map(function (k) { return cur['o.' + k]; }), WH = [255, 255, 255], BL = [0, 0, 0];
    if (!K.every(function (c) { return /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(c); })) return;
    K = K.map(rgb); var i, p = K[0], n = K[3], g = mix(K[2], WH, .4);
    for (i = 0; i < 20 && lum(p) > .13; i++) p = mix(p, BL, .1);
    for (i = 0; i < 20 && lum(n) > .07; i++) n = mix(n, BL, .12);
    for (i = 0; i < 20 && lum(g) < .82; i++) g = mix(g, WH, .2);
    var glow = K[1]; for (i = 0; i < 20 && (lum(glow) + .05) / (lum(p) + .05) < 4.6; i++) glow = mix(glow, WH, .15);
    var v = { navy: p, navy2: mix(p, lum(p) < .05 ? WH : BL, .16), or: K[1], 'on-or': lum(K[1]) > .2 ? [21, 18, 10] : WH, glow: glow, ink: n, mut: mix(n, WH, .24), line: mix(g, n, .12), bg: g };
    for (i in v) D.documentElement.style.setProperty('--' + i, 'rgb(' + v[i].join(',') + ')');
  }
  function paintBar() {
    tint();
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
  D.addEventListener('keydown', function (e) { if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 's') { e.preventDefault(); save(); } });
  var frame = h('iframe', { title: 'Site preview', class: 'cd-frame' }), stage = h('div', { class: 'cd-stage' }, frame), W = { desktop: 1280, tablet: 820, phone: 390 }, dev = window.innerWidth < 700 ? 'phone' : 'desktop', timer, seq = 0, keepY = 0;
  var pick = h('select', { class: 'cd-in', 'aria-label': 'Page to preview', on: { change: function () { keepY = 0; go(pick.value); } } });
  var basePreviews = S.previews;
  function fillPick() {
    var v = pick.value, had = pick.options.length; S.previews = basePreviews;
    pick.textContent = ''; S.previews.forEach(function (p) { pick.appendChild(h('option', { value: p[1], text: p[0] })); });
    pick.appendChild(h('option', { value: '', text: 'Another page', hidden: true })); // a page that was opened by a link in the preview
    if (had) pick.value = v;
  }
  fillPick();
  var devs = h('div', { class: 'cd-devs', role: 'group', 'aria-label': 'Screen size' }, [['desktop', 'Desktop'], ['tablet', 'Tablet'], ['phone', 'Phone']].map(function (x) {
    return h('button', { type: 'button', 'aria-label': x[1], title: x[1], 'aria-pressed': x[0] === dev ? 'true' : 'false', on: { click: function () {
      dev = x[0]; [].forEach.call(devs.children, function (b) { b.setAttribute('aria-pressed', b === this ? 'true' : 'false'); }, this); fit();
    } } }, ico(x[0]));
  }));
  var pv = h('section', { class: 'cd-pv', 'aria-label': 'Preview' }, h('div', { class: 'cd-pvbar' }, pick, devs, h('a', { class: 'cd-site', href: S.urls.site, target: '_blank', rel: 'noopener' }, 'View the site', ico('out')), h('button', { type: 'button', class: 'cd-ib cd-pvx', 'aria-label': 'Close preview', on: { click: function () { app.classList.remove('is-pv'); } } }, ico('x'))), stage);
  function mark(u) { var x = new URL(u, location.href); x.searchParams.set('mdpreview', '1'); return x.href; }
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
    d.addEventListener('click', function (e) {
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
    var p = h('input', { type: 'color', class: 'cd-col', 'aria-label': 'Pick a colour', value: hex(v) || '#163a26', on: { input: function () { t.value = p.value; t.setAttribute('aria-invalid', 'false'); fn(p.value); } } });
    return h('div', { class: 'cd-two' }, p, t);
  }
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
  function lines(k, cols, o) {
    var items = (cur[k] || '').split(/\r?\n/).filter(function (l) { return l.trim(); }).map(function (l) { var p = l.split('|').map(function (x) { return x.trim(); }); while (p.length < cols.length) p.push(''); return p; });
    return list(items, {
      add: o.add, empty: o.empty, make: function () { return cols.map(function () { return ''; }); },
      change: function (a) { set(k, a.filter(function (r) { return r.join(''); }).map(function (r) { return r.map(function (x) { return x.replace(/\|/g, ' ').trim(); }).join('|').replace(/\|+$/, ''); }).join('\n')); },
      body: function (r, ch) { return cols.map(function (c, j) { var fn = function (v) { r[j] = v; ch(); }; return h('div', { class: 'cd-cell' }, h('span', { class: 'cd-mini', text: c[0] }), c[1] === 'image' ? image(r[j], fn) : text(r[j], fn, { placeholder: c[1] || '', 'aria-label': c[0], list: c[2] })); }); }
    });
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
  var lang = S.lang, langKeys = Object.keys(S.langs);
  function at(k) { return k + (lang === S.lang ? '' : '@' + lang); }
  function langTabs() {
    return langKeys.length > 1 && h('div', { class: 'cd-tabs', role: 'group', 'aria-label': 'Language' }, langKeys.map(function (l) { return h('button', { type: 'button', 'aria-pressed': l === lang ? 'true' : 'false', on: { click: function () { lang = l; show(section, true); } } }, S.langs[l]); }));
  }
  function b64file(blob) { return new Promise(function (ok, no) { var f = new FileReader(); f.onload = function () { ok(f.result); }; f.onerror = function () { no(fail('The file cannot be read.')); }; f.readAsDataURL(blob); }); }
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
  function ctxCss() {
    var box = h('div', { class: 'cd-stack' }), k = 'ctx.styleSheet';
    var up = upBtn('.css,text/css', async function (file) { if (!/\.css$/i.test(file.name)) throw fail('Choose a file that ends in .css.'); if (file.size > 1400000) throw fail('The file is too large.'); set(k, (await api('upload', { 'for': 'styleSheet', file: await b64file(file) })).name); draw(); });
    function draw() {
      box.textContent = '';
      add(box, [h('div', { class: 'cd-mini' }, cur[k] ? h('a', { href: S.urls.files + encodeURIComponent(cur[k]), target: '_blank', rel: 'noopener', text: cur[k] }) : 'No style sheet'), h('div', { class: 'cd-btns' }, up, cur[k] && btn('Remove', function () { set(k, ''); draw(); }))]);
    }
    draw(); return row('Journal style sheet', 'A .css file loaded after the theme.', box);
  }
  var openBlock = '';
  function isCustom(b) { return !!S.custom && S.custom.indexOf(b) > -1; }
  function blockName(b) { return isCustom(b) ? new DOMParser().parseFromString(cur['cb.title.' + b] || '', 'text/html').body.textContent.trim() || b : S.blocks[b] || b; }
  function customBody(b, retitle) {
    var id = 'f' + (++uid), kt = at('cb.title.' + b), kc = at('cb.content.' + b);
    return h('div', { class: 'cd-body is-custom' }, langTabs(),
      row('Title', '', text(cur[kt], function (v) { set(kt, v); retitle(); }, { id: id }), id),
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
      o['ctx.sidebar'] = drop(o['ctx.sidebar']);
    });
    S.custom.splice(S.custom.indexOf(b), 1); delete S.blocks[b]; openBlock = ''; stash(); show('side', true); say('Block deleted', 'ok'); refresh();
  }
  function newBlock() {
    if (!S.custom) return free('Custom blocks', '', h('p', { class: 'cd-gh' }, 'Your own blocks need the Custom Block Manager plugin. Turn it on under ', h('a', { href: S.urls.plugins, target: '_blank', rel: 'noopener', text: 'Plugins' }), ', then reload this page.'));
    var t = text('', function () {}, { 'aria-label': 'Title of the new block', placeholder: 'Title of the new block' }), b = btn('Add block', async function () {
      if (!t.value.trim()) { t.focus(); return; }
      b.disabled = true;
      try {
        var j = await api('blockCreate', { title: t.value.trim() });
        S.custom.push(j.name); S.blocks[j.name] = j.name; Object.assign(saved, j.values); Object.assign(cur, j.values); openBlock = j.name;
        set('ctx.sidebar', [j.name].concat(sideNow()).join(','));
        show('side', true); var el = main.querySelector('.cd-item.is-open'); if (el) el.scrollIntoView({ block: 'start' });
        say('Block added at the top of the sidebar. Fill it in, then click Save.', 'ok');
      } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
      b.disabled = false;
    }, '', 'plus');
    t.addEventListener('keydown', function (e) { if (e.key === 'Enter') b.click(); });
    return free('New custom block', 'Your own text, links or images. To change an existing block, click Edit below its name.', h('div', { class: 'cd-two' }, t, b));
  }
  function group(title, help) { return h('section', { class: 'cd-group' }, title && h('h2', { text: title }), help && h('p', { class: 'cd-gh', text: help }), h('div', { class: 'cd-card' }, [].slice.call(arguments, 2))); }
  function free(title, help, node) { return h('section', { class: 'cd-group' }, h('h2', { text: title }), help && h('p', { class: 'cd-gh', text: help }), node); }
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
  function oo(n, label, help, kind, arg) { return ext(at('o.' + n), label, help, kind, arg); }
  function o1(n, label, help, kind, arg) { return ext('o.' + n, label, help, kind, arg); }
  function sideNow() { return cur['ctx.sidebar'].split(',').filter(Boolean); }
  function sideBlocks() {
    var box = h('div');
    function draw() {
      var on = sideNow(); box.textContent = '';
      function put() { set('ctx.sidebar', on.join(',')); draw(); }
      function line(b, i) {
        var name = blockName(b), live = i > -1, mine = isCustom(b), isOpen = mine && openBlock === b, nm = h('b', { text: name });
        return h('div', { class: 'cd-item' + (isOpen ? ' is-open' : '') }, h('div', { class: 'cd-line is-block' }, h('span', { class: 'cd-who' }, nm,
          mine && h('button', { type: 'button', class: 'cd-mini is-link', 'aria-expanded': isOpen ? 'true' : 'false', 'aria-label': (isOpen ? 'Close ' : 'Edit ') + name, on: { click: function () { openBlock = isOpen ? '' : b; draw(); } } }, isOpen ? 'Close' : 'Edit')),
          live && h('span', { class: 'cd-tools' }, ibtn('up', 'Move ' + name + ' up', function () { on.splice(i - 1, 0, on.splice(i, 1)[0]); put(); }, i === 0), ibtn('down', 'Move ' + name + ' down', function () { on.splice(i + 1, 0, on.splice(i, 1)[0]); put(); }, i === on.length - 1)),
          h('button', { type: 'button', role: 'switch', class: 'cd-sw', 'aria-label': name, 'aria-checked': live ? 'true' : 'false', on: { click: function () { if (live) on.splice(i, 1); else on.push(b); put(); } } })), isOpen && customBody(b, function () { nm.textContent = blockName(b); }));
      }
      var off = Object.keys(S.blocks).filter(function (b) { return on.indexOf(b) < 0; }).sort(function (a, b) { return blockName(a).localeCompare(blockName(b)); });
      add(box, free('Shown', 'From top to bottom. On phones they come after the page content.', h('div', { class: 'cd-list' }, on.length ? on.map(line) : h('p', { class: 'cd-empty', text: 'No blocks are on yet.' }))));
      if (off.length) add(box, free('Off', '', h('div', { class: 'cd-list' }, off.map(function (b) { return line(b, -1); }))));
    }
    draw(); return box;
  }


  /* ---------- editors and reviewers ---------- */
  var people = 'o.board';   // the list that is open
  function readPeople(k) { try { var a = JSON.parse(cur[k] || '[]'); return Array.isArray(a) ? a : []; } catch (e) { return []; } }
  function board() {
    var items = readPeople(people), rev = people === 'o.reviewers';
    var cc = [['', 'Choose a country']].concat(Object.keys(S.countries).map(function (c) { return [c, S.countries[c]]; }).sort(function (a, b) { return a[1].localeCompare(b[1]); }));
    function fld(label, ctl, help) { return row(label, help, ctl); }
    return list(items, {
      add: rev ? 'Add a reviewer' : 'Add an editor', empty: rev ? 'No reviewers yet.' : 'No editors yet.', make: function () { return { name: '' }; },
      confirm: function (p) { return 'Remove ' + (p.name || 'this person') + ' from the list?'; },
      change: function (a) { set(people, JSON.stringify(a)); count(); },
      head: function (p) { return [h('span', { class: 'cd-ph is-sm' }, p.photo ? h('img', { src: p.photo, alt: '', loading: 'lazy', referrerpolicy: 'no-referrer' }) : (p.name || '?').charAt(0)), h('span', { class: 'cd-who' }, h('b', { text: p.name || 'No name yet' }), h('small', { text: p.role || (rev ? p.aff || '' : 'No role yet') }))]; },
      body: function (p, ch) {
        function t(k, ph) { return text(p[k], function (v) { p[k] = v; ch(); }, { placeholder: ph || '' }); }
        return [fld('Name', t('name')), fld('Role', t('role', rev ? '' : 'Editor in Chief'), rev ? 'Optional.' : 'People with the same role are shown together.'), fld('Institution', t('aff')), fld('Country', select(p.cc, cc, function (v) { p.cc = v; ch(); }), 'The flag is added automatically.'),
          fld('Photo', image(p.photo, function (v) { p.photo = v; ch(); }), 'Upload a photo, or paste a Google Drive link that anyone can view.'), fld('ORCID iD', t('orcid', '0000-0000-0000-0000')), fld('Google Scholar profile', t('scholar', 'https://…')), fld('Scopus profile', t('scopus', 'https://…')), fld('SINTA profile', t('sinta', 'https://…')),
          fld('Other profiles', area(p.other, function (v) { p.other = v; ch(); }, { rows: 3 }), 'One address per line, for example Web of Science or ResearchGate.')].map(function (r) { var l = r.querySelector('label'), c = r.querySelector('.cd-in'); if (l && c && !c.id) { c.id = 'f' + (++uid); l.htmlFor = c.id; } return r; })
          .concat(h('div', { class: 'cd-row' }, btn(rev ? 'Move to editors' : 'Move to reviewers', function () {
            var from = readPeople(people), n = items.indexOf(p), other = rev ? 'o.board' : 'o.reviewers', to = readPeople(other);
            to.push(from.splice(n, 1)[0]); cur[people] = JSON.stringify(from); set(other, JSON.stringify(to)); say((p.name || 'This person') + (rev ? ' moved to editors' : ' moved to reviewers'), 'ok'); show('board', true);
          })));
      }
    });
  }
  var tabBox = h('div', { class: 'cd-seg', role: 'group', 'aria-label': 'List' });
  function count() {
    tabBox.textContent = '';
    [['o.board', 'Editors'], ['o.reviewers', 'Reviewers']].forEach(function (x) { tabBox.appendChild(h('button', { type: 'button', 'aria-pressed': x[0] === people ? 'true' : 'false', on: { click: function () { if (people === x[0]) return; people = x[0]; show('board', true); boardPreview(); } } }, x[1] + ' (' + readPeople(x[0]).length + ')')); });
  }
  function boardPreview() { var ed = people === 'o.board', k = cur[ed ? 'o.boardPage' : 'o.reviewersPage']; previewOf(k ? 'page:' + k.toLowerCase() : ed ? 'team' : 'reviewers'); }
  function pageSelect(k, label, help) {
    var o = [['', 'None']].concat(S.pages.map(function (p) { return [p.path, p.title + ' (/' + p.path + ')']; }));
    if (cur[k] && !S.pages.some(function (p) { return p.path === cur[k]; })) o.push([cur[k], '/' + cur[k]]);
    var id = 'f' + (++uid);
    return row(label, help, select(cur[k], o, function (v) { set(k, v); boardPreview(); }, { id: id }), id);
  }
  function importer() {
    var rev = people === 'o.reviewers', re = rev ? /review|mitra bestari/i : /editor|dewan/i, src = S.pages.map(function (p) { return [p.id, p.title + ' (/' + p.path + ')']; });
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
        var k = rev ? 'o.reviewersPage' : 'o.boardPage'; if (pg.path) cur[k] = pg.path; else cur['o.boardTeam'] = true;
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
  /** Reads people from the text of a page: heading = role, bold text = name, rest of the line = institution and country, links = profiles. */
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
    /** A line in bold is a name when an institution or profile follows, and a heading when another name follows. */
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
    count(); var rev = people === 'o.reviewers';
    var none = !readPeople(people).length, imp = importer();
    return [tabBox, langTabs(), none && imp,
      rev ? group('Where the reviewers appear', 'The cards have their own page: ' + S.urls.site.replace(/\/index\/?$/, '') + '/peerReviewers. Add it to your menu under Website > Setup > Navigation.', pageSelect('o.reviewersPage', 'Also on a page you have', 'Cards replace the text of this page. Choose None to show the text again.')) :
        group('Where the editors appear', '', o1('boardTeam', 'Cards on the editorial page of OJS', 'Editorial Team, or Editorial Masthead in OJS 3.5.', 'bool'), pageSelect('o.boardPage', 'Also on a page you have', 'Cards replace the text of this page. Choose None to show the text again.'), o1('boardHome', 'Cards on the home page', 'Above the indexing row.', 'bool'), oo('boardTitle', 'Title on the home page'), o1('boardCount', 'People on the home page', '', 'select', [['3', '3'], ['4', '4'], ['6', '6'], ['8', '8'], ['12', '12'], ['0', 'All']])),
      !none && imp, free(rev ? 'Reviewers' : 'Editors', '', board())];
  }

  /* ---------- widgets ---------- */
  function widgetsPanel() {
    return [langTabs(),
      h('p', { class: 'cd-gh' }, 'Turn widgets on and change their order under ', h('a', { href: '#side', text: 'Sidebar' }), '. Colours follow ', h('a', { href: '#look', text: 'Colours and type' }), '.'),
      free('Journal menu', 'Links with an icon. Icon names come from Font Awesome 4, for example fa-bullseye or fa-file-text. The address can be a full link or a page of this journal, such as about/submissions.', lines('o.wMenu', [['Icon', 'fa-bullseye'], ['Text', 'Focus and scope'], ['Address', 'about']], { add: 'Add a link', empty: 'No links yet, so this widget is hidden.' })),
      group('Automatic widgets', 'Filled from the data in OJS.', o1('wVolumes', 'Published volumes: years', '', 'count0'), o1('wDiversity', 'Author diversity: rows', 'Counted from the country of the authors of published articles.', 'count0'), o1('wDiversityMore', 'Author diversity: details link', 'Optional.'), o1('wNews', 'News: announcements', '', 'count0'),
        o1('wKeywords', 'Keywords cloud: keywords', '', 'count0'), o1('wPopular', 'Most accessed: articles', '', 'count0'), o1('wPopularPeriod', 'Most accessed: period', '', 'select', [['all', 'All time'], ['12', 'Last 12 months']]), o1('wVisitors', 'Visitors: countries', 'Needs geographic data in the usage statistics of OJS.', 'count0'),
        o1('wEditorial', 'Editorial board: people', 'The first people in the Editors list.', 'count0'), o1('wReviewerUrl', 'Quick actions: reviewer button', 'Empty: the registration page. The other button and the social media follow Header and Footer.'), o1('wCache', 'Recount every (hours)', 'For Keywords, Most accessed and Visitors. They are also recounted when an article or issue is published.', 'count0')),
      group('Poster or flyer', '', oo('wPosterTitle', 'Title'), o1('wPosterImg', 'Image', '', 'image'), oo('wPosterAlt', 'Alternative text'), o1('wPosterUrl', 'Link', 'Optional.'))
    ];
  }

  /* ---------- citations: Scopus and Google Scholar ---------- */
  function citationsPanel() {
    return [
      h('p', { class: 'cd-gh' }, 'Shown by the Google Scholar citations and Scopus citations widgets. Turn them on under ', h('a', { href: '#side', text: 'Sidebar' }), '.'),
      free('Scopus data from PDF', 'Use Print > Save as PDF on two Scopus pages: the document list of this journal (for the article table), and View cited by (for the citations and the chart per year). First set "Display results" at the bottom of the page so that every document is shown.', scopusBox()),
      group('Scopus numbers', 'These are not in the PDF. Empty numbers are hidden.', o1('scopusCiteScore', 'CiteScore'), o1('scopusCiteYear', 'CiteScore year'), o1('scopusQuartile', 'Quartile'), o1('scopusSjr', 'SJR'), o1('scopusSnip', 'SNIP'), o1('scopusH', 'h-index')),
      group('Scopus links', '', o1('scopusDocsPdf', 'Document list (PDF on Google Drive)', 'Shown as "Source" below the article table.'), o1('scopusCitedPdf', 'Cited by (PDF on Google Drive)'), o1('scopusUrl', 'Scopus page', 'Used until the article list has been filled from a PDF.')),
      group('Google Scholar', 'Copy the numbers from the Google Scholar profile.', o1('scholarUrl', 'Profile link'), o1('scholarAll', 'Citations, all'), o1('scholarAllSince', 'Citations, recent years'), o1('scholarH', 'h-index, all'), o1('scholarHSince', 'h-index, recent years'), o1('scholarI10', 'i10-index, all'), o1('scholarI10Since', 'i10-index, recent years'),
        o1('scholarSince', 'Name of the recent years column', 'For example Since 2021. Leave empty for the last five years.'), o1('scholarYears', 'Citations per year', 'For example 2023:20, 2024:31.'), o1('scholarUpdated', 'Updated on'))
    ];
  }
  function script(u) { return new Promise(function (ok, no) { var s = h('script', { src: u, on: { load: ok, error: function () { no(fail('The PDF reader could not be loaded. Try again.')); } } }); D.head.appendChild(s); }); }
  var pdfReady;
  function pdfTools() {   // the PDF reader (1.4 MB) is loaded only when it is used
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
    return { name: file.name, date: pdfDate(meta.info && meta.info.CreationDate, file), result: window.MeridianScopus.parse(pages) };
  }
  function scopusBox() {
    var status = h('p', { text: S.scopus }), out = h('div', { role: 'status' }), data = null;
    var f = h('input', { type: 'file', accept: 'application/pdf,.pdf', multiple: true, hidden: true }), pickB = btn('Choose PDF files', function () { f.click(); });
    var sv = btn('Save Scopus data', async function () {
      var p = {}; sv.disabled = true;
      if (data.docs && data.docs.rows.length) p.docs = { total: data.docs.total, date: data.docs.date, rows: data.docs.rows };
      if (data.citedby && data.citedby.total) p.citedby = { total: data.citedby.total, date: data.citedby.date, years: data.citedby.years };
      try { var j = await api('scopusSave', p); S.scopus = status.textContent = j.scopus; out.textContent = ''; sv.hidden = true; clr.hidden = false; say('Scopus data saved', 'ok'); refresh(); } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
      sv.disabled = false;
    }, 'is-main');
    sv.hidden = true;
    var clr = btn('Remove Scopus data', async function () {
      if (!confirm('Remove the article list and the citations that were read from PDF files?')) return;
      try { var j = await api('scopusClear', {}); S.scopus = status.textContent = j.scopus; clr.hidden = true; say('Scopus data removed', 'ok'); refresh(); } catch (e) { if (e.code !== 'auth') say(e.message, 'bad'); }
    });
    clr.hidden = S.scopus.indexOf('In use') !== 0;
    function line(good, t) { out.appendChild(h('p', { class: good ? 'cd-good' : 'cd-warn', text: t })); }
    f.addEventListener('change', async function () {
      var files = [].slice.call(f.files); f.value = ''; if (!files.length) return;
      data = null; sv.hidden = true; pickB.disabled = true; out.textContent = 'Reading the PDF…';
      try {
        await pdfTools(); var all = []; for (var i = 0; i < files.length; i++) all.push(await readPdf(files[i]));
        var r = window.MeridianScopus.combine(all), ok = false; out.textContent = '';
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
    return h('div', { class: 'cd-card cd-row' }, status, h('p', { class: 'cd-gh', text: 'The PDF is read in your browser and is not uploaded. Scopus data is stored as soon as you click Save Scopus data.' }), out, h('div', { class: 'cd-btns' }, pickB, sv, clr, f));
  }

  // settings of the Octavo theme: the content comes along, its look stays behind
  var LOOK = /^o\.(style|primary|accent|soft|background|ink|headFont|font|corners|width|ornament|headLayout|headMark|heroTitleColor|heroArt|footerBg|ctaOn|logoHeight)$/;
  function content(v) { var o = {}; for (var k in v) if (!LOOK.test(k)) o[k] = k === 'ctx.sidebar' ? String(v[k]).replace(/octavowidget/g, 'meridianwidget') : v[k]; return o; }
  function copyPanel() {
    var f = h('input', { type: 'file', accept: '.json,application/json', hidden: true, on: { change: async function () {
      var file = f.files[0]; f.value = ''; if (!file) return;
      try {
        var j = JSON.parse(await file.text()); var oct = j.type === 'octavo-theme-settings'; if (j.type !== 'meridian-theme-settings' && !oct || !j.values) throw 0;
        if (oct) j.values = content(j.values);
        var n = 0, own = j.journal === S.journal.path, file = /^ctx\.(pageHeaderLogoImage|journalThumbnail|homepageImage|favicon|styleSheet|name|acronym|onlineIssn|printIssn|publisher|description|about)/;
        for (var k in j.values) if (k in cur && typeof j.values[k] === typeof cur[k] && (own || !file.test(k))) { cur[k] = j.values[k]; n++; }
        stash(); show('copy', true); refresh(); say(n + ' settings loaded. Check the preview, then click Save.', 'ok');
      } catch (e) { say('This file does not contain settings from the Meridian theme dashboard.', 'bad'); }
    } } });
    var was = Object.keys(S.octavo || {}), old = was.length && h('div', { class: 'cd-card' }, h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Bring the content from Octavo Theme' }), h('p', { text: 'Texts, editors, reviewers, citations, widgets and links that you filled in there. Colours and fonts stay as they are here. The site changes only after you click Save.' })), btn('Bring the content', function () {
      var v = content(S.octavo), n = 0; for (var k in v) if (k in cur && typeof v[k] === typeof cur[k]) { cur[k] = v[k]; n++; }
      cur['ctx.sidebar'] = String(cur['ctx.sidebar'] || '').replace(/octavowidget/g, 'meridianwidget');
      stash(); show('copy', true); refresh(); say(n + ' settings loaded. Check the preview, then click Save.', 'ok');
    })));
    return [old, h('div', { class: 'cd-card' },
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Save the settings as a file' }), h('p', { text: 'Contains every setting in this dashboard. Uploaded images stay on the server and are not in the file.' })), btn('Download settings', function () {
        var a = h('a', { href: URL.createObjectURL(new Blob([JSON.stringify({ type: 'meridian-theme-settings', version: S.version, journal: S.journal.path, values: cur }, null, 1)], { type: 'application/json' })), download: 'meridian-' + S.journal.path + '-' + new Date().toISOString().slice(0, 10) + '.json' }); a.click(); setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
      })),
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Load settings from a file' }), h('p', { text: 'The result shows in the preview first. The site changes only after you click Save.' })), btn('Choose a file', function () { f.click(); }), f),
      h('div', { class: 'cd-row' }, h('div', { class: 'cd-lab' }, h('label', { text: 'Return to the theme defaults' }), h('p', { text: 'Logo, images, journal details, editors, reviewers and sidebar blocks stay as they are. The site changes only after you click Save.' })), btn('Reset everything', function () {
        if (!confirm('Reset all theme settings to the defaults? The texts of the banner and footer are emptied too.')) return;
        for (var k in S.defaults) if (k in cur && k !== 'o.board' && k !== 'o.reviewers') cur[k] = S.defaults[k];
        stash(); show('copy', true); refresh(); say('Defaults loaded. Click Save to apply them.', 'ok');
      }, 'is-danger')))];
  }
  // name, main, sea, accent, foam, background, text
  var PALETTES = [['Sea and sun', '#0a2232', '#1f8a9e', '#f2b127', '#8fd6d9', '#f8f3ec', '#122c3c'], ['Coral lagoon', '#10243f', '#2c7fb8', '#ff8f6b', '#a9d6ee', '#f6f4f1', '#16283d'], ['Northern fjord', '#12302b', '#2f8f78', '#f0c04a', '#a4dcc7', '#f3f5ee', '#17332d'], ['Evening tide', '#241a3d', '#7a5bb0', '#f5b350', '#c8b6e6', '#f7f3f6', '#2a2140'], ['Red harbour', '#33121a', '#b04a4f', '#f0b65a', '#eebfb8', '#f9f3ee', '#3a1a20'], ['Slate and lime', '#1b232b', '#4f6f86', '#b9d84b', '#b8cad6', '#f3f4f2', '#1f2931']];
  // the same order, for the journal portal
  var PORTAL = [['Indigo and raspberry', '#16205c', '#43308f', '#c21d5e', '#d3cdea', '#efeff2', '#1c1d26'], ['Royal blue', '#1d2f6f', '#2a55c5', '#ffb84d', '#c9d6f5', '#f0f1f5', '#1b1f2a'], ['Forest', '#17473a', '#1f7a5c', '#f2c14e', '#cfe6dc', '#f3f6f4', '#1a2420'], ['Burgundy', '#5b1a2e', '#a32b4e', '#f0b65a', '#f0d3db', '#f8f4f5', '#271a1e'], ['Plum', '#3d2465', '#6d44b8', '#ffc24a', '#ddd1f2', '#f6f4fa', '#221c2c'], ['Ocean', '#0b4a5e', '#0f7592', '#ff9f5a', '#c8e3ea', '#f2f6f7', '#16252b'], ['Graphite', '#23272e', '#3a5f8f', '#e9c13b', '#d5dbe3', '#f4f4f5', '#1d2025']];
  function portal() { return cur['o.style'] !== 'coast'; }
  /** Values that were never changed follow the new style. */
  function setStyle(to) {
    var was = cur['o.style']; if (was === to) return;
    for (var k in S.looks[to]) if (cur[k] === S.looks[was][k]) cur[k] = S.looks[to][k];
    set('o.style', to); show('look', true);
  }
  function styles() {
    return free('Style', 'The structure of the home page and the header. You can change back at any time; your texts stay.', h('div', { class: 'cd-styles' }, [['portal', 'Journal portal', 'Search in the header, a wide menu, a featured article and cards with the newest articles.'], ['coast', 'Sun and waves', 'A large banner with waves, links, steps and reasons to publish.']].map(function (x) {
      return h('button', { type: 'button', 'aria-pressed': (cur['o.style'] === x[0]) ? 'true' : 'false', on: { click: function () { setStyle(x[0]); } } }, h('span', { class: 'is-' + x[0], 'aria-hidden': 'true' }, [1, 2, 3, 4, 5].map(function () { return h('i'); })), h('b', { text: x[1] }), h('small', { text: x[2] }));
    })));
  }
  function lookPanel() {
    return [styles(), free('Ready-made palettes', '', h('div', { class: 'cd-pals' }, (portal() ? PORTAL : PALETTES).map(function (p) { return h('button', { type: 'button', on: { click: function () { cur['o.sea'] = p[2]; cur['o.accent'] = p[3]; cur['o.soft'] = p[4]; cur['o.background'] = p[5]; cur['o.ink'] = p[6]; set('o.primary', p[1]); show('look', true); } } }, h('span', { style: portal() ? 'background:linear-gradient(0deg,' + p[5] + ' 30%,transparent 30%),linear-gradient(90deg,' + p[1] + ' 62%,' + p[3] + ' 62% 74%,' + p[2] + ' 74%)' : 'background:radial-gradient(circle at 78% 30%,' + p[3] + ' 0 9px,transparent 10px),linear-gradient(0deg,' + p[1] + ' 34%,' + p[2] + ' 34% 62%,' + p[4] + ' 62% 76%,' + p[5] + ' 76%)' }), p[0]); }))),
      group('Colours', 'Text on these colours turns dark or light by itself.', o1('primary', 'Main colour', portal() ? 'The journal name, buttons and the footer.' : 'The deep water: dark sections, buttons and the footer.', 'color'), o1('sea', portal() ? 'Link colour' : 'Sea colour', portal() ? '' : 'Links, waves and the second half of the title.', 'color'), o1('accent', portal() ? 'Highlight colour' : 'Sun colour', portal() ? 'The line at the top, the submit button and the edges of boxes.' : 'The sun, the main button and small highlights.', 'color'), o1('soft', portal() ? 'Light colour' : 'Foam colour', portal() ? 'Soft tints, such as cards without an image.' : 'The light wave and icon tiles.', 'color'), o1('background', 'Page background', '', 'color'), o1('ink', 'Text colour', '', 'color')),
      !portal() && group('Decoration', 'Drawn by the theme, in your colours.', o1('ornament', 'Sun and waves', 'In the banner, below the header and above the footer.', 'select', [['tide', 'Sun and waves'], ['waves', 'Waves only'], ['sun', 'Sun only'], ['none', 'None']])),
      group('Shape and type', '', o1('headFont', 'Heading font', '', 'select', [['same', 'Same as the text']].concat(Object.keys(S.headFonts).map(function (k) { return [k, S.headFonts[k]]; }))), o1('font', 'Text font', '', 'select', Object.keys(S.fonts).map(function (k) { return [k, S.fonts[k]]; })), o1('corners', 'Corners', '', 'select', [['card', 'Rounded cards, square buttons'], ['round', 'Very round, pill buttons'], ['soft', 'Slightly rounded'], ['straight', 'Straight']]), o1('width', 'Page width (px)', 'From 900 to 1800.', 'num'))];
  }
  function featurePanel() {
    var src = cur['o.featSource'], own = src === 'article' || src === 'own';
    var pick = h('select', { class: 'cd-in', 'aria-label': 'Show', on: { change: function () { set('o.featSource', this.value); show('hero', true); } } }, [['latest', 'The newest article'], ['popular', 'The most read article'], ['article', 'An article I choose'], ['own', 'My own message']].map(function (o) { return h('option', { value: o[0], text: o[1], selected: o[0] === src }); }));
    return [langTabs(), group('', '', o1('featOn', 'Show the featured area', 'The large area at the top of the home page.', 'bool'), row('Show', src === 'popular' ? 'Without reading statistics, the newest article is shown.' : '', pick), oo('featLabel', 'Label', 'A small word above the title. Empty: hidden.')),
      src === 'article' && group('The article', '', o1('featId', 'Number or address', 'For example 12, or the full address of the article page.')),
      own && group(src === 'own' ? 'Your message' : 'Other text or image', src === 'own' ? '' : 'Empty fields use the article itself.', oo('featTitle', 'Title'), oo('featText', 'Text', '', 'area'), o1('featImage', 'Image', 'A wide image works best.', 'image'), src === 'own' && o1('featUrl', 'Address', 'A full link or a page of this journal, such as about/submissions.')),
      !own && h('p', { class: 'cd-gh', text: 'The image is the cover image of the article. Add it in the publication details of the article in OJS. Without an image, only the text is shown.' })].concat(linkCards('A row of cards below the featured area.'));
  }
  function linkCards(help) {
    return [group('Links', help, o1('quickOn', 'Show the row of links', '', 'bool'), oo('heroCardTitle', 'Title'), oo('heroCardText', 'Text', 'Optional.')),
      free('The links', 'Icon names come from Font Awesome 4, for example fa-book. Four links fit best.', lines(at('o.heroLinks'), [['Icon', 'fa-book'], ['Title', 'Read the current issue'], ['Small text', 'The latest articles'], ['Address', 'issue/current']], { add: 'Add a link', empty: 'No links yet, so the card is hidden.' }))];
  }
  function articlesPanel() {
    return [langTabs(), group('', '', o1('artOn', 'Show the article cards', '', 'bool'), oo('artTitle', 'Heading'), o1('artSource', 'Articles', 'The featured article is left out of the cards.', 'select', [['latest', 'The newest'], ['popular', 'The most read'], ['issue', 'The current issue']]), o1('artCount', 'How many', 'From 1 to 48.', 'count')),
      group('On each card', '', o1('artImages', 'Image', 'The cover image of the article. Automatic: no images when none of the articles has one.', 'select', [['auto', 'Automatic'], ['always', 'Always, with a letter when there is no image'], ['never', 'Never']]), o1('artText', 'Show the start of the abstract', '', 'bool'), o1('artAuthors', 'Show the authors', '', 'bool')),
      group('Current issue', '', o1('issueOn', 'Show the full table of contents too', 'The list of OJS, below the cards.', 'bool')),
      group('Topics', 'A row of links above the cards.', o1('topicsOn', 'Show the topics', '', 'bool'), oo('topicsTitle', 'Heading'), o1('topicsCount', 'How many keywords', 'Used when the list below is empty.', 'count')),
      free('Your own topics', 'Empty: the keywords that your articles use most. Without an address, the topic opens a search.', lines(at('o.topics'), [['Topic', 'Biomass energy'], ['Address', 'optional']], { add: 'Add a topic', empty: 'Using the keywords of the articles.' }))];
  }
  function promosPanel() {
    return [langTabs(), group('', 'This section is hidden until it has a card.', oo('promosTitle', 'Heading')), free('Cards', 'For special issues, calls for papers or events.', lines(at('o.promos'), [['Image', 'image'], ['Title', 'Call for papers: clean energy'], ['Text', 'Send your paper before 30 September.'], ['Address', 'announcement']], { add: 'Add a card', empty: 'No cards yet.' }))];
  }
  function megaPanel() {
    return [langTabs(), group('', 'A wide menu at the start of the navigation. Your own OJS menu follows it.', o1('megaOn', 'Show the wide menu', '', 'bool'), oo('megaLabel', 'Name in the navigation')),
      free('Links', 'Links with the same group stand in one column. Three groups fit best. They also fill the footer when it has no links of its own.', lines(at('o.megaLinks'), [['Group', 'Submissions'], ['Text', 'Author guidelines'], ['Address', 'about/submissions']], { add: 'Add a link', empty: 'No links yet, so the menu is hidden.' })),
      group('Invitation', 'Beside the links, with the submit button from the header.', oo('megaTitle', 'Title'), oo('megaText', 'Text', '', 'area'), oo('megaBtn', 'Other button', 'Empty: hidden.'), o1('megaBtnUrl', 'Address of the other button'))];
  }
  function heroPanel() {
    if (portal()) return featurePanel();
    return [langTabs(), group('', '', o1('heroOn', 'Show the banner', 'The large opening area on the home page.', 'bool')),
      group('Text', '', oo('heroBadge', 'Small line above the title', 'For example an accreditation or your city. Empty: hidden.'), oo('heroTitle', 'Title', 'Empty: the journal title.'), o1('heroTitleColor', 'Title colour', '', 'color', 'Text colour'), o1('heroTwoTone', 'Two colours in the title', 'The second half gets the sea colour.', 'bool'), oo('heroText', 'Text', 'Empty: the journal summary.', 'area'), oo('heroChecks', 'Short points', 'One per line. Each gets a tick.', 'area')),
      group('Buttons', 'The first button is the one in the header.', oo('heroBtn', 'Second button', 'Empty: no second button.'), o1('heroBtnUrl', 'Address of the second button', 'A full link or a page of this journal, such as issue/current.')),
      group('Beside the text', '', o1('heroArt', 'Show', 'The cover needs a cover image in the latest issue.', 'select', [['cover', 'Cover of the latest issue'], ['photo', 'A photo'], ['links', 'Card with links'], ['none', 'Nothing']]), o1('heroImage', 'Photo', 'Used when you choose a photo.', 'image'))].concat(linkCards('A row of cards below the banner, or a card beside the text.'));
  }
  function stepsPanel() {
    return [langTabs(), group('', '', o1('stepsOn', 'Show the steps', '', 'bool'), oo('stepsEyebrow', 'Small line above the title'), oo('stepsTitle', 'Title')),
      free('Steps', 'Two to four.', lines(at('o.heroSteps'), [['Title', 'Peer review'], ['Text', 'Reviewers read it and advise the editor.']], { add: 'Add a step', empty: 'No steps yet.' }))];
  }
  function whyPanel() {
    return [langTabs(), group('', 'This section is hidden until it has a card or a number.', oo('whyEyebrow', 'Small line above the title'), oo('whyTitle', 'Title'), oo('whyText', 'Text', '', 'area')),
      !cur[at('o.whyItems')] && !cur[at('o.whyStats')] && h('div', { class: 'cd-btns' }, btn('Fill in an example', function () {
        cur[at('o.whyEyebrow')] = 'Why publish with us'; cur[at('o.whyTitle')] = 'Careful review, open to every reader'; cur[at('o.whyItems')] = 'fa-unlock-alt|Open access|Every article is free to read.\nfa-users|Fair review|At least two reviewers read each manuscript.\nfa-clock-o|Clear schedule|You know when to expect a decision.\nfa-globe|Wide reach|Readers find the articles through indexing services.';
        set(at('o.whyStats'), '2|issues each year\n6 weeks|to the first decision\n10|countries in the last volume'); show('why', true); say('Example filled in. Change it to fit your journal before you save.', 'ok');
      })),
      free('Cards', 'Icon names come from Font Awesome 4.', lines(at('o.whyItems'), [['Icon', 'fa-unlock-alt'], ['Title', 'Open access'], ['Text', 'Every article is free to read.']], { add: 'Add a card', empty: 'No cards yet.' })),
      free('Numbers', '', lines(at('o.whyStats'), [['Number', '6 weeks'], ['Text', 'to the first decision']], { add: 'Add a number', empty: 'No numbers yet.' }))];
  }
  function faqPanel() {
    return [langTabs(), group('', 'This section is hidden until it has a question with an answer.', oo('faqEyebrow', 'Small line above the title'), oo('faqTitle', 'Title')),
      free('Questions', 'Visitors open an answer with a click.', lines(at('o.faqItems'), [['Question', 'How long does the review take?'], ['Answer', 'Most authors hear from us within six weeks.']], { add: 'Add a question', empty: 'No questions yet.' }))];
  }
  function closePanel() { return [langTabs(), group('', portal() ? 'A strip below the featured area. The first button is the one in the header.' : 'The first button is the one in the header.', o1('closeOn', 'Show the invitation', '', 'bool'), oo('closeTitle', 'Title'), oo('closeText', 'Text', '', 'area'), oo('closeBtn', 'Second button', 'Empty: no second button.'), o1('closeBtnUrl', 'Address of the second button', 'A full link or a page of this journal.'))]; }
  function searchPanel() { return [langTabs(), group('', '', o1('searchOn', 'Show the search bar', portal() ? 'In the header of every page.' : 'Search by word, author and year, below the banner.', 'bool'), oo('searchHint', 'Hint in the search field'))]; }
  function footerPanel() {
    return [langTabs(), group('Columns', 'Empty columns are hidden.', o1('footerBg', 'Background', '', 'color', 'Dark main colour'), oo('footerAbout', 'About', '', 'area'), oo('footerContact', 'Contact', 'Email addresses become links.', 'area')),
      free('Links', '', lines(at('o.footerLinks'), [['Text', 'Author guidelines'], ['Address', 'about/submissions']], { add: 'Add a link', empty: 'No links yet.' })),
      free('Social media', '', lines('o.social', [['Name', 'Instagram'], ['Address', 'https://…']], { add: 'Add an account', empty: 'No accounts yet.' })), portal() && group('', '', o1('socialSide', 'Show them in the sidebar too', 'A coloured block at the top of the sidebar.', 'bool'), oo('socialTitle', 'Heading of that block')),
      free('Extra footer content', 'The page footer of OJS. Scripts in this code run on the site, so edit it with care.', h('div', null, ctxHtml('pageFooter', 'Footer content'), group('', '', o1('footerHtml', 'Background of this content', 'Automatic: white when the content has its own colours or layout.', 'select', [['auto', 'Automatic'], ['dark', 'Same as the footer'], ['light', 'White panel']]))))];
  }
  function newsPanel() {
    return [group('', '', ext('ctx.enableAnnouncements', 'Use announcements', '', 'bool'), ext('ctx.numAnnouncementsHomepage', 'Announcements on the home page', '0 = none.', 'num')),
      h('div', { class: 'cd-btns' }, h('a', { class: 'cd-btn', href: S.urls.news, target: '_blank', rel: 'noopener', text: 'Write announcements in OJS' })), langTabs(), ctxPart('Introduction', 'Shown above the list of announcements.', 'announcementsIntroduction')];
  }
  var NAV = [
    ['Look', [
      ['look', 'Colours and type', 'color', 'Colours, font, corners and page width.', 'home', lookPanel],
      ['brand', 'Logo and images', 'image', 'The logo, homepage image, thumbnail and browser icon.', 'home', function () { return [langTabs(), group('', '', ctxImage('pageHeaderLogoImage', 'Logo', 'Shown in the white bar at the top, so choose one that reads on white.', 1200), ctxImage('homepageImage', 'Homepage image', '', 1920), ctxImage('journalThumbnail', 'Journal thumbnail', 'A small image for the list of journals on this site.', 600), ctxImage('favicon', 'Favicon', 'The icon on the browser tab. A square image works best.', 96, true))]; }],
      ['header', 'Header', 'header', 'The bar at the top of every page.', 'home', function () { return [langTabs(), group('Top bar', '', o1('topOn', 'Show the top bar', 'The thin dark bar above the menu.', 'bool'), oo('topText', 'Text on the left', 'Empty: the publisher.'), o1('showIssn', 'Show the ISSN', '', 'bool'), oo('topContact', 'Contact on the right', 'For example an email address. Empty: hidden.')), group('Journal name', 'Shown when there is no logo. A name such as "ABC: Journal of Everything" is set as a short name with the rest below it.', o1('headLayout', 'Layout', '', 'select', [['auto', 'Automatic'], ['bar', 'Everything in one bar'], ['masthead', 'Name above the menu']]), o1('headMark', 'Letter mark', 'A round sign with the first letter of the name.', 'bool'), oo('headTag', 'Line below the name', 'Empty: the second part of the journal name.'), o1('logoHeight', 'Logo height (px)', 'The logo itself is under Logo and images.', 'count0'), o1('headName', 'Show the name beside the logo', '', 'bool')), group('Menu bar', '', o1('sticky', 'Keep the bar in view', 'It stays at the top while visitors scroll.', 'bool'), oo('submitLabel', 'Button text', 'Empty: no button.'), o1('submitUrl', 'Button address', 'A full link or a page of this journal. Empty: the Submissions page.')), h('div', { class: 'cd-btns' }, h('a', { class: 'cd-btn', href: S.urls.nav, target: '_blank', rel: 'noopener', text: 'Edit the menu in OJS' }))]; }],
      ['hero', 'Banner', 'hero', 'The large opening area of the home page.', 'home', heroPanel],
      ['mega', 'Wide menu', 'menu', 'Links for authors in titled columns.', 'home', megaPanel],
      ['footer', 'Footer', 'footer', 'The bottom of every page.', 'home', footerPanel]
    ]],
    ['Home page and sidebar', [
      ['arts', 'Articles and topics', 'article', 'Cards with articles on the home page.', 'home', articlesPanel],
      ['promos', 'Collections', 'grid', 'Cards for special issues, calls and events.', 'home', promosPanel],
      ['steps', 'Steps to publication', 'menu', 'A short row of steps below the latest issue.', 'home', stepsPanel],
      ['why', 'Reasons and numbers', 'chart', 'The dark section of the home page.', 'home', whyPanel],
      ['faq', 'Questions and answers', 'info', 'Common questions from authors.', 'home', faqPanel],
      ['close', 'Invitation', 'link', 'A short call to authors on the home page.', 'home', closePanel],
      ['search', 'Search bar', 'index', 'Article search on the home page.', 'home', searchPanel],
      ['cta', 'Call for papers', 'link', 'The coloured card at the top of the sidebar.', 'home', function () { return [langTabs(), group('', 'The button is the same as the one in the header.', o1('ctaOn', 'Show the card', '', 'bool'), oo('ctaTitle', 'Title'), oo('ctaText', 'Text', '', 'area'))]; }],
      ['side', 'Sidebar', 'side', 'Which blocks are on, and their order.', 'home', function () { return [newBlock(), sideBlocks()]; }],
      ['widgets', 'Widgets', 'grid', 'What the widgets in the sidebar show.', 'home', widgetsPanel],
      ['logos', 'Indexing', 'grid', 'A row of indexing services above the footer.', 'home', function () { return [langTabs(), group('', '', oo('logosTitle', 'Heading')), free('Services', 'Without a logo, the name is shown as text.', lines('o.logos', [['Name', 'Google Scholar'], ['Logo', 'image'], ['Link', 'https://…']], { add: 'Add a service', empty: 'None yet, so this row is hidden.' }))]; }],
      ['extra', 'Additional content', 'home', 'Your own text below the latest issue.', 'home', function () { return [langTabs(), ctxPart('Text', 'Shown on the home page.', 'additionalHomeContent')]; }]
    ]],
    ['Journal', [
      ['info', 'Journal details', 'info', 'The title, ISSN, publisher and the About page.', 'about', function () {
        return [langTabs(), group('Identity', '', ctxText('name', 'Journal title'), ctxText('acronym', 'Initials'), ext('ctx.onlineIssn', 'Online ISSN'), ext('ctx.printIssn', 'Print ISSN'), ext('ctx.publisherInstitution', 'Publisher'), ext('ctx.publisherUrl', 'Publisher link', 'A full address that starts with https://.')), ctxPart('Journal summary', 'A short description. The banner uses it when its own text is empty.', 'description'), ctxPart('About the journal', 'The text of the About page.', 'about')];
      }],
      ['board', 'Editors and reviewers', 'people', 'Cards with photos and profile links, in two separate lists.', 'team', boardPanel],
      ['citations', 'Citations', 'chart', 'Numbers from Scopus and Google Scholar.', 'scopus', citationsPanel],
      ['texts', 'Information and privacy', 'page', 'Texts for readers, authors and librarians, and the privacy statement.', 'readers', function () { return [langTabs(), ctxPart('For readers', 'Shown in the Information block. Leave a text empty to hide its link.', 'readerInformation'), ctxPart('For authors', '', 'authorInformation'), ctxPart('For librarians', '', 'librarianInformation'), ctxPart('Privacy statement', '', 'privacyStatement')]; }],
      ['news', 'Announcements', 'article', 'The announcement page and its place on the home page.', 'news', newsPanel],
      ['lists', 'Lists', 'menu', 'How many items a list shows.', 'archive', function () { return [group('', '', ext('ctx.itemsPerPage', 'Items per page', 'For example issues in the archive and search results.', 'count0'), ext('ctx.numPageLinks', 'Page links', 'How many page numbers are shown below a list.', 'count0'))]; }]
    ]],
    ['System', [
      ['advanced', 'Advanced', 'code', 'Settings for people who know CSS.', 'home', function () { return [group('', '', o1('carry', 'Keep the look of pages made for another theme', 'Your pages and blocks may use styles of a theme you had before. Meridian finds them in the installed themes and shows them in your colours. Open each page once before you delete the old theme.', 'bool'), ctxCss(), o1('css', 'Extra CSS', 'Loaded after the theme styles on every public page.', 'code', 14))]; }],
      ['copy', 'Copy and reset', 'copy', 'Back up the settings, take them to another journal, or start again.', 'home', copyPanel]
    ]]
  ], ALL = {};
  var main = h('main', { class: 'cd-main', tabindex: '-1' }), links = {};
  var nav = h('nav', { class: 'cd-nav', 'aria-label': 'Dashboard sections' }, NAV.map(function (g) { return [h('h3', { text: g[0] }), g[1].map(function (s) { ALL[s[0]] = s; return links[s[0]] = h('a', { href: '#' + s[0] }, ico(s[2]), h('span', { text: s[1] })); })]; }));
  var side = h('aside', { class: 'cd-side' }, h('a', { class: 'cd-back', href: S.urls.back }, ico('back'), 'Back to OJS'), h('div', { class: 'cd-brand' }, h('span', { class: 'cd-hex', text: S.journal.mark }), h('div', null, h('strong', { text: 'Theme dashboard' }), h('small', { text: S.journal.name }))), nav);
  var small = window.matchMedia('(max-width: 760px)');
  function openPv() { app.classList.add('is-pv'); fit(); }
  var title = h('strong'), backTo = h('a', { class: 'cd-tb-back' }, ico('back'), h('span'));
  var mobile = h('div', { class: 'cd-top' }, backTo, title, btn('Preview', openPv, 'cd-pvopen', 'eye'));
  bar.insertBefore(btn('Preview', openPv, 'cd-pvopen', 'eye'), bar.firstChild);
  function menuPanel() {
    return NAV.map(function (g) { return h('section', { class: 'cd-group' }, h('h2', { text: g[0] }), h('div', { class: 'cd-card cd-menu' }, g[1].filter(function (s) { return !off(s[0]); }).map(function (s) { return h('a', { href: '#' + s[0] }, ico(s[2]), h('span', null, h('b', { text: s[1] }), h('small', { text: s[3] })), ico('next')); }))); });
  }
  ALL.menu = ['menu', 'Theme dashboard', '', S.journal.name, 'home', menuPanel];
  // only parts of the style in use
  function off(id) { return !portal() && /^(mega|arts|promos)$/.test(id); }
  function show(id, keep) {
    if (off(id)) id = 'look'; for (var q in links) links[q].hidden = off(q);
    var s = ALL[id] || (small.matches ? ALL.menu : ALL.look), y = main.scrollTop; section = s[0];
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
    show(id);
  });
  app.textContent = ''; add(app, [mobile, side, h('div', { class: 'cd-col1' }, main, bar), pv, dl]);

  try { var old = JSON.parse(localStorage.getItem(KEY) || 'null'); if (old) { for (var k in old) if (k in cur && typeof old[k] === typeof cur[k]) cur[k] = old[k]; if (isDirty()) note = ['Your unsaved changes were restored', 'ok']; } } catch (e) {}
  var first = note; show(location.hash.slice(1)); note = first; paintBar(); fit(); push();
})();
