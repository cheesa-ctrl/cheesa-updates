/* Journal Portal Widgets - urutkan tabel di halaman Scopus Citedness */
document.addEventListener('click', function (ev) {
  var btn = ev.target.closest && ev.target.closest('.jw-sp-table th button');
  if (!btn) return;
  var th = btn.parentNode, table = th.closest('table'), body = table.tBodies[0], col = th.cellIndex;
  var numeric = th.hasAttribute('data-num'), now = th.getAttribute('aria-sort');
  var dir = now ? (now === 'descending' ? 1 : -1) : (numeric ? -1 : 1);
  [].forEach.call(table.tHead.rows[0].cells, function (c) { c.removeAttribute('aria-sort'); });
  th.setAttribute('aria-sort', dir > 0 ? 'ascending' : 'descending');
  [].slice.call(body.rows).sort(function (a, b) {
    var x = a.cells[col].getAttribute('data-v'), y = b.cells[col].getAttribute('data-v');
    return dir * (numeric ? x - y : x.localeCompare(y));
  }).forEach(function (r) { body.appendChild(r); });
});
