/* DOi PC Admin: loading indicators + noticeable success/error messages.
   Progressive enhancement: if this file fails to load, the normal inline alerts still show. */
(function () {
  'use strict';
  var doc = document;
  function make(tag, cls, html) { var n = doc.createElement(tag); if (cls) n.className = cls; if (html != null) n.innerHTML = html; return n; }

  /* ---------- Loading: top progress bar + upload overlay ---------- */
  var bar = make('div', 'adm-topbar', '<span></span>');
  var overlay = make('div', 'adm-overlay',
    '<div class="adm-overlay-card" role="status" aria-live="polite"><div class="adm-spinner"></div>' +
    '<strong class="adm-overlay-title">Working…</strong><span class="adm-overlay-sub">Please keep this page open.</span></div>');
  overlay.hidden = true;
  var stack = make('div', 'adm-toasts'); stack.setAttribute('aria-live', 'polite');
  function mount() { doc.body.appendChild(bar); doc.body.appendChild(overlay); doc.body.appendChild(stack); }

  var slowTimer;
  function reset() {
    clearTimeout(slowTimer);
    bar.classList.remove('on'); overlay.hidden = true;
    doc.querySelectorAll('.btn.loading').forEach(function (b) { b.classList.remove('loading'); b.removeAttribute('aria-busy'); });
  }
  function busy(message, sub) {
    bar.classList.add('on');
    if (message) {
      overlay.querySelector('.adm-overlay-title').textContent = message;
      overlay.querySelector('.adm-overlay-sub').textContent = sub || 'Please keep this page open.';
      overlay.hidden = false;
    }
  }

  /* ---------- Toasts ---------- */
  var ICON = { success: '✓', danger: '!', warning: '!', info: 'i' };
  var TITLE = { success: 'Success', danger: 'Something went wrong', warning: 'Heads up', info: 'Notice' };
  var AUTO_MS = { success: 6500, info: 6500 }; // errors and warnings stay until closed

  function toast(type, message, title) {
    type = ICON[type] ? type : 'info';
    var t = make('div', 'adm-toast adm-toast-' + type);
    t.setAttribute('role', type === 'danger' ? 'alert' : 'status');
    var ic = make('span', 'adm-toast-ic'); ic.textContent = ICON[type];
    var body = make('div', 'adm-toast-body');
    var h = make('strong'); h.textContent = title || TITLE[type];
    var p = make('span'); p.textContent = message;
    body.appendChild(h); body.appendChild(p);
    var x = make('button', 'adm-toast-x'); x.type = 'button'; x.setAttribute('aria-label', 'Dismiss message'); x.innerHTML = '&times;';
    t.appendChild(ic); t.appendChild(body); t.appendChild(x);
    var timer;
    function close() {
      clearTimeout(timer);
      if (t.classList.contains('out')) return;
      t.classList.add('out');
      setTimeout(function () { if (t.parentNode) t.parentNode.removeChild(t); }, 320);
    }
    x.addEventListener('click', close);
    if (AUTO_MS[type]) {
      var time = make('i', 'adm-toast-time'); time.style.animationDuration = AUTO_MS[type] + 'ms'; t.appendChild(time);
      timer = setTimeout(close, AUTO_MS[type]);
      t.addEventListener('mouseenter', function () { clearTimeout(timer); time.style.animationPlayState = 'paused'; });
      t.addEventListener('mouseleave', function () { time.style.animationPlayState = 'running'; timer = setTimeout(close, 2500); });
    }
    stack.appendChild(t);
    return t;
  }

  /* Turn the page's own alerts (PHP messages) into toasts; the inline copy is hidden only once the toast exists. */
  function upgradeAlerts() {
    doc.querySelectorAll('.alert').forEach(function (a) {
      var type = a.classList.contains('alert-success') ? 'success'
               : a.classList.contains('alert-danger') ? 'danger'
               : a.classList.contains('alert-warning') ? 'warning'
               : a.classList.contains('alert-info') ? 'info' : null;
      if (!type) return;
      var c = a.cloneNode(true);
      c.querySelectorAll('.btn-close').forEach(function (b) { b.remove(); });
      var msg = c.textContent.replace(/\s+/g, ' ').trim().replace(/^[^\p{L}\p{N}]+/u, ''); // toast has its own icon; drop a leading emoji
      if (!msg) return;
      toast(type, msg);
      a.classList.add('adm-alert-hidden');
    });
  }

  /* ---------- Hook up forms and navigation ---------- */
  doc.addEventListener('submit', function (e) {
    var f = e.target;
    if (!f || f.tagName !== 'FORM' || e.defaultPrevented) return; // e.g. "Delete?" confirm was cancelled
    var btn = e.submitter || f.querySelector('button[type="submit"], input[type="submit"]');
    // do NOT disable the button: that would drop its name/value from the POST
    if (btn && btn.classList) { btn.classList.add('loading'); btn.setAttribute('aria-busy', 'true'); }
    var hasFiles = Array.prototype.some.call(f.querySelectorAll('input[type="file"]'), function (i) { return i.files && i.files.length; });
    if (hasFiles) busy('Uploading…', 'Large photos can take a moment. Please keep this page open.');
    else { busy(); slowTimer = setTimeout(function () { busy('Working…', 'This will only take a moment.'); }, 700); } // overlay only if it's slow
  });

  doc.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || e.defaultPrevented || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey || e.button) return;
    var href = a.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || /^javascript:/i.test(href) || a.target === '_blank' || a.hasAttribute('data-bs-toggle') || a.hasAttribute('download')) return;
    if (a.origin !== location.origin) return;
    bar.classList.add('on');
  });

  window.addEventListener('pageshow', reset);   // back button / bfcache
  window.AdminUI = { toast: toast, busy: busy, reset: reset };

  function init() { mount(); upgradeAlerts(); }
  if (doc.readyState === 'loading') doc.addEventListener('DOMContentLoaded', init); else init();
})();
