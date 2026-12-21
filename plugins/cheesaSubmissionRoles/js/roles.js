/**
 * CHEESA Submission Roles — label peran (Editor / Reviewer / Author / Assistant) di setiap baris
 * daftar Submissions (dasbor OJS 3.3) + tombol filter per peran. Hanya tampilan; tidak mengubah data.
 */
(function () {
  var D = document, ROLE = { 16: 'editor', 17: 'editor', 4097: 'assistant', 65536: 'author' };
  var LABEL = { editor: 'Editor', reviewer: 'Reviewer', author: 'Author', assistant: 'Assistant' };
  var ORDER = ['editor', 'reviewer', 'author', 'assistant'];

  function rolesOf(it) {
    var r = {};
    (it.reviewAssignments || []).forEach(function (ra) { if (ra && ra.isCurrentUserAssigned) r.reviewer = 1; });
    (it.stages || []).forEach(function (st) { (st.currentUserAssignedRoles || []).forEach(function (id) { if (ROLE[id]) r[ROLE[id]] = 1; }); });
    return ORDER.filter(function (k) { return r[k]; });
  }
  function items() {
    var out = [];
    [].forEach.call(D.querySelectorAll('.listPanel__item, .listPanel__item *'), function (e) {
      var v = e.__vue__;
      if (v && v.item && v.item.id && v.$options && /SubmissionsListItem/i.test(v.$options.name || '') && out.indexOf(v) < 0) out.push(v);
    });
    return out;
  }
  function decorate() {
    var panels = {};
    items().forEach(function (v) {
      var li = v.$el.closest ? v.$el.closest('.listPanel__item') : null; if (!li) return;
      var roles = rolesOf(v.item), key = roles.join(',') || 'none';
      if (li.getAttribute('data-cx-roles') === key && li.querySelector('.cx-roles')) { mark(li, panels); return; }
      li.setAttribute('data-cx-roles', key);
      var old = li.querySelector('.cx-roles'); if (old) old.remove();
      if (roles.length) {
        var box = D.createElement('span'); box.className = 'cx-roles';
        roles.forEach(function (k) { var b = D.createElement('span'); b.className = 'cx-role cx-role-' + k; b.textContent = LABEL[k]; box.appendChild(b); });
        var host = li.querySelector('.listPanel--submissions__item__id') || li.querySelector('.listPanel__itemIdentity') || li.firstElementChild;
        host.appendChild(box);
      }
      mark(li, panels);
    });
    Object.keys(panels).forEach(function (k) { bar(panels[k]); });
  }
  function mark(li, panels) {
    var p = li.closest('.listPanel'); if (!p) return;
    if (!p.id) p.id = 'cxlp' + Math.random().toString(36).slice(2, 8);
    panels[p.id] = p;
  }
  // tombol filter di atas daftar (berlaku untuk halaman daftar yang sedang tampil)
  function bar(panel) {
    var lis = [].slice.call(panel.querySelectorAll('.listPanel__item'));
    var count = { all: lis.length }; ORDER.forEach(function (k) { count[k] = 0; });
    lis.forEach(function (li) { (li.getAttribute('data-cx-roles') || '').split(',').forEach(function (k) { if (count[k] != null) count[k]++; }); });
    var b = panel.querySelector('.cx-rolebar');
    if (!b) {
      b = D.createElement('div'); b.className = 'cx-rolebar'; b.setAttribute('role', 'group'); b.setAttribute('aria-label', 'Filter by my role');
      var head = panel.querySelector('.listPanel__header') || panel.firstElementChild;
      head.parentNode.insertBefore(b, head.nextSibling);
      b.addEventListener('click', function (e) {
        var t = e.target.closest('button'); if (!t) return;
        panel.setAttribute('data-cx-filter', t.getAttribute('data-k'));
        bar(panel);
      });
    }
    var cur = panel.getAttribute('data-cx-filter') || 'all';
    if (cur !== 'all' && !count[cur]) cur = 'all';
    var html = '<span class="cx-rolebar-l">My role:</span>';
    ['all'].concat(ORDER).forEach(function (k) {
      if (k !== 'all' && !count[k]) return;
      html += '<button type="button" data-k="' + k + '" class="' + (k === cur ? 'on ' : '') + 'cx-rb-' + k + '">' + (k === 'all' ? 'All' : LABEL[k]) + ' <b>' + count[k] + '</b></button>';
    });
    if (b.innerHTML !== html) b.innerHTML = html;
    b.hidden = ORDER.every(function (k) { return !count[k]; });   // tak ada peran yang tercatat: sembunyikan
    lis.forEach(function (li) {
      var r = (li.getAttribute('data-cx-roles') || '').split(',');
      li.style.display = cur === 'all' || r.indexOf(cur) > -1 ? '' : 'none';
    });
  }
  var t = null;
  function soon() { clearTimeout(t); t = setTimeout(decorate, 120); }
  function start() {
    decorate();
    new MutationObserver(function (m) {
      for (var i = 0; i < m.length; i++) { var n = m[i].target; if (n.closest && n.closest('.cx-rolebar, .cx-roles')) continue; soon(); return; }
    }).observe(D.body, { childList: true, subtree: true });
  }
  if (D.readyState === 'loading') D.addEventListener('DOMContentLoaded', start); else start();
})();
