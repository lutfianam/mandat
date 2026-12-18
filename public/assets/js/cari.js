(function (w) {
  'use strict';
  var M = w.Mandat = w.Mandat || {};

  function norm(s) {
    return String(s == null ? '' : s).toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '')
      .replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
  }
  function urutan(q, t) {
    var i = 0; for (var j = 0; j < t.length && i < q.length; j++) { if (q.charAt(i) === t.charAt(j)) { i++; } }
    return i === q.length;
  }
  function jarak(a, b) {
    var p = [], i, j, c;
    for (j = 0; j <= b.length; j++) { p[j] = j; }
    for (i = 1; i <= a.length; i++) {
      var diag = p[0]; p[0] = i;
      for (j = 1; j <= b.length; j++) {
        c = p[j]; p[j] = Math.min(p[j] + 1, p[j - 1] + 1, diag + (a.charAt(i - 1) === b.charAt(j - 1) ? 0 : 1)); diag = c;
      }
    }
    return p[b.length];
  }
  function skorKata(q, t) {
    if (t === q) { return 4; }
    if (t.indexOf(q) === 0) { return 3; }
    if (t.indexOf(q) > 0) { return 2; }
    if (q.length >= 3 && q.charAt(0) === t.charAt(0) && urutan(q, t)) { return 1.5; }
    if (q.length >= 5 && Math.abs(q.length - t.length) <= 1 && jarak(q, t) <= 1) { return 1; }
    return 0;
  }
  M.norm = norm;
  M.skor = function (kueri, teks) {
    var qs = norm(kueri).split(' ').filter(Boolean);
    if (!qs.length) { return 1; }
    var ts = norm(teks).split(' ').filter(Boolean), total = 0;
    for (var a = 0; a < qs.length; a++) {
      var terbaik = 0;
      for (var b = 0; b < ts.length; b++) { terbaik = Math.max(terbaik, skorKata(qs[a], ts[b])); }
      if (!terbaik) { return 0; }
      total += terbaik;
    }
    return total / qs.length;
  };
})(window);
