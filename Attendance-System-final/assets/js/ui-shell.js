/* Shared, presentation-only navigation and theme controls. No API requests or domain logic. */
(() => {
  'use strict';
  const root = document.documentElement;
  const body = document.body;
  const sidebar = document.getElementById('appSidebar');
  const toggle = document.getElementById('sidebarToggle');
  const closeButton = document.getElementById('sidebarClose');
  const backdrop = document.getElementById('sidebarBackdrop');
  const theme = document.getElementById('themeToggle');
  const media = window.matchMedia('(max-width: 760px)');
  const mobile = () => media.matches;
  let lastMode = mobile();

  function isOpen() {
    return mobile() ? body.classList.contains('mobile-nav-open') : !root.classList.contains('sidebar-collapsed');
  }
  function syncSidebar() {
    const opened = isOpen();
    if (toggle) {
      const label = mobile() ? (opened ? 'Close menu' : 'Open menu') : (opened ? 'Collapse sidebar' : 'Expand sidebar');
      toggle.setAttribute('aria-label', label);
      toggle.setAttribute('title', label);
      toggle.setAttribute('aria-expanded', String(opened));
    }
    if (backdrop) backdrop.hidden = !mobile() || !opened;
    if (closeButton) closeButton.hidden = !mobile();
    if (sidebar) {
      sidebar.toggleAttribute('inert', mobile() && !opened);
      sidebar.setAttribute('aria-hidden', String(mobile() && !opened));
    }
    body.classList.toggle('sidebar-modal-open', mobile() && opened);
  }
  function setMobileOpen(open, restoreFocus = false) {
    body.classList.toggle('mobile-nav-open', open);
    syncSidebar();
    if (open) closeButton?.focus();
    else if (restoreFocus) toggle?.focus();
  }
  function onToggle() {
    if (mobile()) {
      setMobileOpen(!body.classList.contains('mobile-nav-open'), true);
    } else {
      root.classList.toggle('sidebar-collapsed');
      try {
        localStorage.setItem('efactor-attendance-sidebar', root.classList.contains('sidebar-collapsed') ? 'collapsed' : 'open');
      } catch (e) { /* localStorage may be blocked */ }
      syncSidebar();
    }
  }
  toggle?.addEventListener('click', onToggle);
  closeButton?.addEventListener('click', () => setMobileOpen(false, true));
  backdrop?.addEventListener('click', () => setMobileOpen(false, true));
  sidebar?.querySelectorAll('.sidebar-nav a').forEach(link => {
    link.addEventListener('click', () => { if (mobile()) setMobileOpen(false); });
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && mobile() && body.classList.contains('mobile-nav-open')) setMobileOpen(false, true);
    if (e.key === 'Tab' && mobile() && body.classList.contains('mobile-nav-open') && sidebar) {
      const elements = [...sidebar.querySelectorAll('a[href], button:not([disabled]):not([hidden])')]
        .filter(el => el.getClientRects().length > 0);
      if (!elements.length) return;
      const first = elements[0], last = elements[elements.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    }
  });
  function onResize() {
    const nextMode = mobile();
    if (lastMode !== nextMode) {
      body.classList.remove('mobile-nav-open');
      lastMode = nextMode;
    }
    syncSidebar();
  }
  window.addEventListener('resize', onResize);
  if (media.addEventListener) media.addEventListener('change', onResize);
  else if (media.addListener) media.addListener(onResize);
  theme?.addEventListener('click', () => {
    const t = root.dataset.theme === 'dark' ? 'light' : 'dark';
    root.dataset.theme = t;
    try { localStorage.setItem('efactor-attendance-theme', t); } catch (e) {}
    theme.setAttribute('aria-label', t === 'dark' ? 'Switch to light theme' : 'Switch to dark theme');
  });
  syncSidebar();
  if (window.lucide?.createIcons) window.lucide.createIcons();
  else window.addEventListener('load', () => window.lucide?.createIcons?.(), {once:true});
})();
