(function (window, document) {
  'use strict';

  if (window.HRMSErpScrollbars) return;

  var instances = new Map();
  var resizeObserver = null;
  var mutationObserver = null;
  var rafId = 0;
  var scanQueued = false;
  var refreshAllQueued = false;
  var MIN_OVERFLOW = 2;
  var MIN_TRACK = 18;
  var PRIMARY_SELECTOR = '[data-erp-scroll="main"], .content, .sidebar-nav';
  var EXCLUDE_SELECTOR = 'html, body, input, textarea, select, option, iframe, canvas, svg, [data-erp-scroll="off"], .erp-scroll-rail, .erp-scroll-thumb';
  var MODAL_SELECTOR = 'dialog[open], [aria-modal="true"]';
  var activeOverlayRoot = null;

  function number(value, fallback) {
    var parsed = parseFloat(value);
    return isFinite(parsed) ? parsed : fallback;
  }

  function cssVar(name, fallback) {
    try {
      var value = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
      return value ? number(value, fallback) : fallback;
    } catch (e) {
      return fallback;
    }
  }

  function isElement(node) {
    return !!node && node.nodeType === 1;
  }

  function isExcluded(el) {
    if (!isElement(el)) return true;
    if (el.matches(EXCLUDE_SELECTOR)) return true;
    if (el.closest('[data-erp-scroll="off"]')) return true;
    return false;
  }

  function isVisibleOverlay(el) {
    if (!isElement(el) || el.hidden || el.getAttribute('aria-hidden') === 'true') return false;
    var node = el;
    while (node && node !== document.documentElement) {
      if (node.hidden || node.getAttribute('aria-hidden') === 'true') return false;
      var style;
      try { style = getComputedStyle(node); } catch (e) { return false; }
      if (style.display === 'none' || style.visibility === 'hidden' || style.visibility === 'collapse' || number(style.opacity, 1) === 0) return false;
      node = node.parentElement;
    }
    var rects;
    try { rects = el.getClientRects(); } catch (e) { return false; }
    if (!rects || !rects.length) return false;
    var rect = el.getBoundingClientRect();
    var viewportWidth = window.innerWidth || document.documentElement.clientWidth;
    var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
    return rect.right > 0 && rect.bottom > 0 && rect.left < viewportWidth && rect.top < viewportHeight;
  }

  function findActiveOverlay() {
    var nodes;
    try { nodes = document.querySelectorAll(MODAL_SELECTOR); } catch (e) { nodes = []; }
    var selected = null;
    var selectedZ = -Infinity;
    for (var i = 0; i < nodes.length; i += 1) {
      var node = nodes[i];
      if (!isVisibleOverlay(node)) continue;
      var z = nearestStackZ(node);
      if (!selected || z >= selectedZ) {
        selected = node;
        selectedZ = z;
      }
    }
    return selected;
  }

  function syncOverlayScrollLock() {
    activeOverlayRoot = findActiveOverlay();
    if (document.body) {
      document.body.classList.toggle('hrms-overlay-scroll-locked', !!activeOverlayRoot);
    }
  }

  function overflowMode(el) {
    var style;
    try { style = getComputedStyle(el); } catch (e) { return { x: false, y: false }; }
    var ox = String(style.overflowX || style.overflow || '').toLowerCase();
    var oy = String(style.overflowY || style.overflow || '').toLowerCase();
    return {
      x: ox === 'auto' || ox === 'scroll' || ox === 'overlay',
      y: oy === 'auto' || oy === 'scroll' || oy === 'overlay'
    };
  }

  function candidate(el) {
    if (isExcluded(el)) return false;
    var explicit = el.hasAttribute('data-erp-scroll');
    return explicit || el.matches(PRIMARY_SELECTOR);
  }

  function createRail(axis, compact) {
    var rail = document.createElement('div');
    rail.className = 'erp-scroll-rail' + (compact ? ' is-compact' : '');
    rail.setAttribute('data-axis', axis);
    rail.setAttribute('aria-hidden', 'true');
    var thumb = document.createElement('div');
    thumb.className = 'erp-scroll-thumb';
    rail.appendChild(thumb);
    document.body.appendChild(rail);
    return { rail: rail, thumb: thumb };
  }

  function nearestStackZ(el) {
    var node = el;
    var max = 0;
    while (node && node !== document.documentElement) {
      if (node.nodeType === 1) {
        var style;
        try { style = getComputedStyle(node); } catch (e) { style = null; }
        if (style) {
          var z = parseInt(style.zIndex, 10);
          if (isFinite(z)) max = Math.max(max, z);
        }
      }
      node = node.parentElement;
    }
    return max > 0 ? max + 1 : 30;
  }

  function intersectRect(a, b) {
    var left = Math.max(a.left, b.left);
    var top = Math.max(a.top, b.top);
    var right = Math.min(a.right, b.right);
    var bottom = Math.min(a.bottom, b.bottom);
    return {
      left: left,
      top: top,
      right: right,
      bottom: bottom,
      width: Math.max(0, right - left),
      height: Math.max(0, bottom - top)
    };
  }

  function visibleRect(el) {
    var rect = el.getBoundingClientRect();
    var visible = {
      left: rect.left,
      top: rect.top,
      right: rect.right,
      bottom: rect.bottom,
      width: Math.max(0, rect.width),
      height: Math.max(0, rect.height)
    };
    visible = intersectRect(visible, {
      left: 0,
      top: 0,
      right: window.innerWidth || document.documentElement.clientWidth,
      bottom: window.innerHeight || document.documentElement.clientHeight
    });

    /* The HRMS navbar is a fixed sibling that visually covers the top of
       the primary content scroller. Keep the custom rail below it. */
    if (el.matches('.content, [data-erp-scroll="main"].content')) {
      var navbar = document.querySelector('.main-navbar');
      if (navbar) {
        var nr = navbar.getBoundingClientRect();
        if (nr.bottom > visible.top) {
          visible = intersectRect(visible, {
            left: visible.left,
            right: visible.right,
            top: nr.bottom,
            bottom: visible.bottom
          });
        }
      }
    }

    var parent = el.parentElement;
    while (parent && parent !== document.documentElement && visible.width > 0 && visible.height > 0) {
      var style;
      try { style = getComputedStyle(parent); } catch (e) { style = null; }
      if (style) {
        var ox = String(style.overflowX || style.overflow || '').toLowerCase();
        var oy = String(style.overflowY || style.overflow || '').toLowerCase();
        var clipsX = ox === 'hidden' || ox === 'clip' || ox === 'auto' || ox === 'scroll';
        var clipsY = oy === 'hidden' || oy === 'clip' || oy === 'auto' || oy === 'scroll';
        if (clipsX || clipsY) {
          var pr = parent.getBoundingClientRect();
          visible = intersectRect(visible, {
            left: clipsX ? pr.left : visible.left,
            right: clipsX ? pr.right : visible.right,
            top: clipsY ? pr.top : visible.top,
            bottom: clipsY ? pr.bottom : visible.bottom
          });
        }
      }
      parent = parent.parentElement;
    }
    return visible;
  }

  function axisMetrics(instance, axis, rect) {
    var el = instance.el;
    var gap = instance.isSidebar
      ? cssVar('--erp-scroll-sidebar-edge-gap', 3)
      : cssVar('--erp-scroll-edge-gap', 2);
    var minThumb = cssVar('--erp-scroll-thumb-min', 28);
    if (axis === 'y') {
      var inset = instance.isSidebar
        ? cssVar('--erp-scroll-sidebar-inset', 8)
        : gap;
      var track = Math.max(MIN_TRACK, rect.height - (inset * 2));
      var viewport = el.clientHeight;
      var full = el.scrollHeight;
      var maxScroll = Math.max(0, full - viewport);
      var thumb = Math.max(minThumb, track * (viewport / Math.max(full, 1)));

      /* The sidebar often only overflows by a small amount. A fully
         proportional thumb can then become almost the entire sidebar height
         and read as a colored border. Cap only the sidebar's visual thumb;
         scroll position/dragging still maps across the full scroll range. */
      if (instance.isSidebar) {
        var sidebarMaxPx = cssVar('--erp-scroll-sidebar-max-thumb', 132);
        var sidebarMaxRatio = cssVar('--erp-scroll-sidebar-max-thumb-ratio', 0.26);
        var sidebarCap = Math.min(sidebarMaxPx, track * sidebarMaxRatio);
        thumb = Math.min(thumb, Math.max(minThumb, sidebarCap));
      }

      thumb = Math.min(track, thumb);
      var travel = Math.max(0, track - thumb);
      return {
        overflow: full - viewport > MIN_OVERFLOW && rect.height > MIN_TRACK,
        track: track,
        thumb: thumb,
        travel: travel,
        maxScroll: maxScroll,
        pos: maxScroll > 0 ? travel * (el.scrollTop / maxScroll) : 0,
        gap: gap,
        inset: inset
      };
    }
    var xTrack = Math.max(MIN_TRACK, rect.width - (gap * 2));
    var xViewport = el.clientWidth;
    var xFull = el.scrollWidth;
    var xMaxScroll = Math.max(0, xFull - xViewport);
    var xThumb = Math.max(minThumb, xTrack * (xViewport / Math.max(xFull, 1)));
    xThumb = Math.min(xTrack, xThumb);
    var xTravel = Math.max(0, xTrack - xThumb);
    return {
      overflow: xFull - xViewport > MIN_OVERFLOW && rect.width > MIN_TRACK,
      track: xTrack,
      thumb: xThumb,
      travel: xTravel,
      maxScroll: xMaxScroll,
      pos: xMaxScroll > 0 ? xTravel * (el.scrollLeft / xMaxScroll) : 0,
      gap: gap
    };
  }

  function hideRail(part) {
    if (!part) return;
    part.rail.classList.remove('is-visible', 'is-dragging');
  }

  function render(instance) {
    if (!instance || !instance.el || !instance.el.isConnected) return;
    var el = instance.el;
    if (activeOverlayRoot && !activeOverlayRoot.contains(el)) {
      hideRail(instance.y);
      hideRail(instance.x);
      return;
    }
    if (el.hidden || el.offsetParent === null) {
      hideRail(instance.y);
      hideRail(instance.x);
      return;
    }

    /* A closed mobile sidebar is translated off-screen, but its scroll
       rail is position:fixed and would otherwise stay painted on the page. */
    if (instance.isSidebar && el.matches('.sidebar-nav')) {
      var sidebar = el.closest ? el.closest('.sidebar') : null;
      var mobileShell = false;
      try { mobileShell = window.matchMedia('(max-width: 980px)').matches; } catch (e) { mobileShell = false; }
      if (mobileShell && (!sidebar || !sidebar.classList.contains('open'))) {
        hideRail(instance.y);
        hideRail(instance.x);
        return;
      }
    }

    var rawRect = el.getBoundingClientRect();
    var viewportWidth = window.innerWidth || document.documentElement.clientWidth;
    var viewportHeight = window.innerHeight || document.documentElement.clientHeight;
    if (rawRect.right <= 1 || rawRect.bottom <= 1 || rawRect.left >= viewportWidth - 1 || rawRect.top >= viewportHeight - 1) {
      hideRail(instance.y);
      hideRail(instance.x);
      return;
    }

    var rect = visibleRect(el);
    if (rect.width <= 2 || rect.height <= 2) {
      hideRail(instance.y);
      hideRail(instance.x);
      return;
    }

    var mode = overflowMode(el);
    var explicit = el.hasAttribute('data-erp-scroll');
    var z = nearestStackZ(el);
    var y = axisMetrics(instance, 'y', rect);
    var x = axisMetrics(instance, 'x', rect);

    if (mode.y && y.overflow) {
      var yRail = instance.y.rail;
      var yThumb = instance.y.thumb;
      yRail.style.zIndex = String(z);
      yRail.style.left = Math.max(0, rect.right - y.gap - yRail.offsetWidth) + 'px';
      yRail.style.top = (rect.top + y.inset) + 'px';
      yRail.style.height = y.track + 'px';
      yThumb.style.height = y.thumb + 'px';
      yThumb.style.top = y.pos + 'px';
      yRail.classList.add('is-visible');
    } else {
      hideRail(instance.y);
    }

    if (mode.x && x.overflow) {
      var xRail = instance.x.rail;
      var xThumb = instance.x.thumb;
      xRail.style.zIndex = String(z);
      xRail.style.left = (rect.left + x.gap) + 'px';
      xRail.style.top = Math.max(0, rect.bottom - x.gap - xRail.offsetHeight) + 'px';
      xRail.style.width = x.track + 'px';
      xThumb.style.width = x.thumb + 'px';
      xThumb.style.left = x.pos + 'px';
      xRail.classList.add('is-visible');
    } else {
      hideRail(instance.x);
    }
  }

  function queueRender(instance) {
    if (instance) instance.dirty = true;
    if (rafId) return;
    rafId = window.requestAnimationFrame(function () {
      rafId = 0;
      instances.forEach(function (item) {
        if (item.dirty || refreshAllQueued) {
          item.dirty = false;
          render(item);
        }
      });
      refreshAllQueued = false;
    });
  }

  function queueAll() {
    refreshAllQueued = true;
    queueRender();
  }

  function setupAxisInteraction(instance, part, axis) {
    function scrollFromPointer(clientPos, centerThumb) {
      var railRect = part.rail.getBoundingClientRect();
      var metrics = axisMetrics(instance, axis, visibleRect(instance.el));
      if (!metrics.overflow || metrics.travel <= 0 || metrics.maxScroll <= 0) return;
      var origin = axis === 'y' ? railRect.top : railRect.left;
      var offset = clientPos - origin - (centerThumb ? metrics.thumb / 2 : 0);
      var clamped = Math.max(0, Math.min(metrics.travel, offset));
      var ratio = clamped / metrics.travel;
      if (axis === 'y') instance.el.scrollTop = ratio * metrics.maxScroll;
      else instance.el.scrollLeft = ratio * metrics.maxScroll;
      queueRender(instance);
    }

    part.rail.addEventListener('pointerdown', function (event) {
      if (event.button !== 0) return;
      if (event.target === part.thumb) return;
      event.preventDefault();
      scrollFromPointer(axis === 'y' ? event.clientY : event.clientX, true);
    });

    part.thumb.addEventListener('pointerdown', function (event) {
      if (event.button !== 0) return;
      event.preventDefault();
      event.stopPropagation();
      var startClient = axis === 'y' ? event.clientY : event.clientX;
      var startScroll = axis === 'y' ? instance.el.scrollTop : instance.el.scrollLeft;
      var metrics = axisMetrics(instance, axis, visibleRect(instance.el));
      if (!metrics.overflow || metrics.travel <= 0 || metrics.maxScroll <= 0) return;
      part.rail.classList.add('is-dragging');
      part.thumb.setPointerCapture(event.pointerId);

      function move(moveEvent) {
        var delta = (axis === 'y' ? moveEvent.clientY : moveEvent.clientX) - startClient;
        var next = startScroll + (delta / metrics.travel) * metrics.maxScroll;
        if (axis === 'y') instance.el.scrollTop = next;
        else instance.el.scrollLeft = next;
        queueRender(instance);
      }

      function end(endEvent) {
        part.rail.classList.remove('is-dragging');
        try { part.thumb.releasePointerCapture(endEvent.pointerId); } catch (e) {}
        part.thumb.removeEventListener('pointermove', move);
        part.thumb.removeEventListener('pointerup', end);
        part.thumb.removeEventListener('pointercancel', end);
      }

      part.thumb.addEventListener('pointermove', move);
      part.thumb.addEventListener('pointerup', end);
      part.thumb.addEventListener('pointercancel', end);
    });
  }

  function manage(el) {
    if (!candidate(el) || instances.has(el)) return;
    var compact = !el.matches(PRIMARY_SELECTOR) && el.getAttribute('data-erp-scroll') !== 'main';
    var isSidebar = el.matches('.sidebar-nav, .inv-nav, [data-erp-scroll="sidebar"]');
    var instance = {
      el: el,
      compact: compact,
      isSidebar: isSidebar,
      y: createRail('y', compact),
      x: createRail('x', compact),
      dirty: true
    };
    if (isSidebar) {
      instance.y.rail.classList.add('is-sidebar');
      instance.x.rail.classList.add('is-sidebar');
    }
    instances.set(el, instance);
    el.classList.add('erp-custom-scroll');
    setupAxisInteraction(instance, instance.y, 'y');
    setupAxisInteraction(instance, instance.x, 'x');
    if (resizeObserver) resizeObserver.observe(el);
    queueRender(instance);
  }

  function unmanage(el) {
    var instance = instances.get(el);
    if (!instance) return;
    try { if (resizeObserver) resizeObserver.unobserve(el); } catch (e) {}
    try { instance.y.rail.remove(); } catch (e) {}
    try { instance.x.rail.remove(); } catch (e) {}
    try { el.classList.remove('erp-custom-scroll'); } catch (e) {}
    instances.delete(el);
  }

  function inspect(root) {
    if (!root) return;
    if (isElement(root)) manage(root);
    var nodes;
    try { nodes = root.querySelectorAll ? root.querySelectorAll('*') : []; } catch (e) { nodes = []; }
    for (var i = 0; i < nodes.length; i += 1) {
      if (candidate(nodes[i])) manage(nodes[i]);
    }
  }

  function cleanupDisconnected() {
    instances.forEach(function (instance, el) {
      if (!el.isConnected || !candidate(el)) unmanage(el);
    });
  }

  function queueScan(root) {
    if (root) {
      if (!queueScan.roots) queueScan.roots = new Set();
      queueScan.roots.add(root);
    }
    if (scanQueued) return;
    scanQueued = true;
    window.requestAnimationFrame(function () {
      scanQueued = false;
      var roots = queueScan.roots ? Array.from(queueScan.roots) : [];
      queueScan.roots = new Set();
      if (!roots.length) roots = [document.body];
      for (var i = 0; i < roots.length; i += 1) inspect(roots[i]);
      cleanupDisconnected();
      queueAll();
    });
  }

  function onCapturedScroll(event) {
    var target = event.target;
    if (target === document || target === document.documentElement || target === document.body) {
      queueAll();
      return;
    }
    var direct = instances.get(target);
    if (direct) queueRender(direct);
    if (isElement(target)) {
      instances.forEach(function (instance) {
        if (instance.el !== target && target.contains(instance.el)) queueRender(instance);
      });
    }
  }

  function onViewportChange() {
    queueScan(document.body);
  }

  function init() {
    if (!document.body) return;

    if ('ResizeObserver' in window) {
      resizeObserver = new ResizeObserver(function (entries) {
        for (var i = 0; i < entries.length; i += 1) {
          var instance = instances.get(entries[i].target);
          if (instance) queueRender(instance);
        }
      });
    }

    syncOverlayScrollLock();
    inspect(document.body);

    mutationObserver = new MutationObserver(function (mutations) {
      syncOverlayScrollLock();
      var needsAll = false;
      for (var i = 0; i < mutations.length; i += 1) {
        var m = mutations[i];
        if (m.type === 'childList') {
          for (var j = 0; j < m.addedNodes.length; j += 1) {
            if (isElement(m.addedNodes[j]) && !m.addedNodes[j].matches('.erp-scroll-rail, .erp-scroll-thumb')) queueScan(m.addedNodes[j]);
          }
          if (m.removedNodes && m.removedNodes.length) needsAll = true;
        } else if (m.type === 'attributes') {
          if (isElement(m.target) && !m.target.matches('.erp-scroll-rail, .erp-scroll-thumb')) queueScan(m.target);
        }
      }
      if (needsAll) {
        cleanupDisconnected();
        queueAll();
      }
    });

    mutationObserver.observe(document.body, {
      childList: true,
      subtree: true,
      attributes: true,
      attributeFilter: ['class', 'style', 'hidden', 'open', 'aria-hidden']
    });

    window.addEventListener('resize', onViewportChange, { passive: true });
    window.addEventListener('orientationchange', onViewportChange, { passive: true });
    document.addEventListener('scroll', onCapturedScroll, true);
    document.addEventListener('load', queueAll, true);

    queueAll();
  }

  function destroy() {
    if (mutationObserver) mutationObserver.disconnect();
    if (resizeObserver) resizeObserver.disconnect();
    Array.from(instances.keys()).forEach(unmanage);
    window.removeEventListener('resize', onViewportChange);
    window.removeEventListener('orientationchange', onViewportChange);
    document.removeEventListener('scroll', onCapturedScroll, true);
    document.removeEventListener('load', queueAll, true);
    activeOverlayRoot = null;
    if (document.body) document.body.classList.remove('hrms-overlay-scroll-locked');
  }

  window.HRMSErpScrollbars = {
    init: init,
    refresh: queueAll,
    scan: queueScan,
    destroy: destroy
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init, { once: true });
  } else {
    init();
  }
})(window, document);
