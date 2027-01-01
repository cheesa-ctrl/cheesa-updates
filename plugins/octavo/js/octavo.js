/* Octavo Theme: search by year on the home page. */
(function () {
  var f = document.querySelector('.oc-search'), y = f && f.querySelector('#oc-year');
  if (!y) return;
  f.addEventListener('submit', function () {
    [].forEach.call(f.querySelectorAll('input[type=hidden]'), function (i) { i.remove(); });
    if (!y.value) return;
    var v = { dateFromYear: y.value, dateFromMonth: 1, dateFromDay: 1, dateToYear: y.value, dateToMonth: 12, dateToDay: 31 };
    for (var k in v) { var i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v[k]; f.appendChild(i); }
  });
})();
