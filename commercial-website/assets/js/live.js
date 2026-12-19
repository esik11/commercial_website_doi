// Live updates: checks every 90s whether the admin changed bundles, stock, gallery or settings.
// If so, the page reloads itself, but only when it is safe (no popup open, nobody typing in the quote form).
(function () {
  var URL_ = 'backend/version.php', INTERVAL = 90000, last = null, pending = false;

  // After an automatic reload, return to where the visitor was.
  try {
    var y = sessionStorage.getItem('liveY');
    if (y !== null) { sessionStorage.removeItem('liveY'); window.addEventListener('load', function () { setTimeout(function () { window.scrollTo({ top: +y, behavior: 'instant' }); }, 100); }); }
  } catch (e) {}

  function safe() {
    if (document.querySelector('.modal.show')) return false;
    var f = document.getElementById('quoteForm');
    if (!f) return true;
    var a = document.activeElement;
    if (a && f.contains(a) && /^(INPUT|TEXTAREA|SELECT)$/.test(a.tagName)) return false;
    var typed = Array.prototype.some.call(f.querySelectorAll('input:not([type=hidden]):not([name=website]), textarea'), function (i) { return i.value.trim() !== ''; });
    return !typed;
  }

  function check() {
    if (document.visibilityState !== 'visible') return;
    fetch(URL_, { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
      if (!d || !d.v) return;
      var now = d.v + '|' + d.site;
      if (last === null) { last = now; return; }
      if (now !== last) pending = true;
      if (pending && safe()) {
        try { sessionStorage.setItem('liveY', String(window.scrollY)); } catch (e) {}
        if (window.showToast) window.showToast('Updating with the latest changes...', 'info');
        setTimeout(function () { location.reload(); }, 900);
      }
    }).catch(function () {});
  }

  check();
  setInterval(check, INTERVAL);
  document.addEventListener('visibilitychange', check);
})();
