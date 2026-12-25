/* Public Careers shared behaviour: theme toggle, mobile menu, icons. */
(function () {
  'use strict';
  var root = document.documentElement;
  function icons() { if (window.lucide && typeof window.lucide.createIcons === 'function') { window.lucide.createIcons(); } }
  window.cpIcons = icons;
  function setTheme(mode) {
    mode = mode === 'dark' ? 'dark' : 'light';
    root.setAttribute('data-theme', mode); root.setAttribute('data-ems-theme', mode);
    try { localStorage.setItem('hrms_theme_mode', mode); } catch (e) {}
    var btn = document.querySelector('[data-cp-theme]');
    if (btn) {
      btn.setAttribute('aria-label', mode === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
      var icon = btn.querySelector('[data-cp-theme-icon]');
      if (icon) { icon.setAttribute('data-lucide', mode === 'dark' ? 'sun' : 'moon'); }
    }
    icons();
  }
  var themeBtn = document.querySelector('[data-cp-theme]');
  if (themeBtn) { themeBtn.addEventListener('click', function () { setTheme(root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark'); }); }
  var nav = document.querySelector('[data-cp-nav]'), menu = document.querySelector('[data-cp-menu]');
  if (nav && menu) {
    menu.addEventListener('click', function () { var open = nav.classList.toggle('is-open'); menu.setAttribute('aria-expanded', open ? 'true' : 'false'); });
    nav.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('.cp-link')) { nav.classList.remove('is-open'); menu.setAttribute('aria-expanded', 'false'); } });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { nav.classList.remove('is-open'); menu.setAttribute('aria-expanded', 'false'); } });
  }
  document.querySelectorAll('[data-cp-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var url = btn.getAttribute('data-cp-copy') || window.location.href;
      var label = btn.querySelector('[data-cp-copy-label]');
      function ok() { if (label) { var old = label.textContent; label.textContent = 'Link copied'; setTimeout(function () { label.textContent = old; }, 1800); } }
      if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(url).then(ok, ok); }
      else { var t = document.createElement('textarea'); t.value = url; document.body.appendChild(t); t.select(); try { document.execCommand('copy'); } catch (e) {} document.body.removeChild(t); ok(); }
    });
  });
  // Company logo: fall back to the initials tile when the image cannot load.
  document.querySelectorAll('img[data-cp-logo]').forEach(function (img) {
    function drop() { var p = img.parentNode; if (p && p.classList) { p.classList.remove('has-img'); } if (img.parentNode) { img.parentNode.removeChild(img); } }
    if (img.complete && img.naturalWidth === 0) { drop(); } else { img.addEventListener('error', drop); }
  });
  setTheme(root.getAttribute('data-theme'));
})();