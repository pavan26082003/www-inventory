/**
 * admin-dashboard.js
 * Operational Admin Dashboard. Single fetch: dashboard/admin/stats.
 */
(function () {
  'use strict';

  let apiRef = null;
  let lastData = null;

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;',
  }[c]));
  const label = (v) => String(v || '').replace(/[_-]+/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const n = (v) => Number(v || 0);
  const fmt = (v) => {
    const x = n(v);
    return Number.isFinite(x) ? x.toLocaleString() : '0';
  };

  const COLORS = {
    teal: '#0b675b',
    amber: '#a96508',
    green: '#167853',
    red: '#b63c36',
    slate: '#64716c',
    soft: ['#0b675b', '#356c72', '#167853', '#a96508', '#64716c', '#8a7760', '#4f7b68', '#8b5f54'],
  };

  function themeStroke() {
    return document.documentElement.getAttribute('data-ams-theme') === 'dark' ? '#34413c' : '#d4dcd8';
  }

  function wireJumps(api) {
    document.querySelectorAll('#ams-dashboard-root [data-page-jump]').forEach((btn) => {
      if (btn.dataset.amsBound === '1') return;
      btn.dataset.amsBound = '1';
      btn.addEventListener('click', () => {
        const page = btn.getAttribute('data-page-jump');
        if (page && typeof api.loadPage === 'function') api.loadPage(page);
      });
    });
  }

  function emptyHtml(title, detail) {
    return `<div class="ams-ad-empty"><strong>${esc(title)}</strong><span>${esc(detail)}</span></div>`;
  }

  function errorHtml(message) {
    return `<div class="ams-ad-error" role="alert"><strong>Unable to load this panel</strong><span>${esc(message || 'Please try Refresh.')}</span></div>`;
  }

  function relativeTime(value) {
    const raw = String(value || '').replace(' ', 'T');
    const date = new Date(raw);
    if (Number.isNaN(date.getTime())) return String(value || '—');
    const sec = Math.max(0, Math.floor((Date.now() - date.getTime()) / 1000));
    if (sec < 60) return 'Just now';
    if (sec < 3600) return `${Math.floor(sec / 60)}m ago`;
    if (sec < 86400) return `${Math.floor(sec / 3600)}h ago`;
    if (sec < 604800) return `${Math.floor(sec / 86400)}d ago`;
    return date.toLocaleDateString();
  }

  function prefersReducedMotion() {
    if (apiRef && typeof apiRef.prefersReducedMotion === 'function') {
      return !!apiRef.prefersReducedMotion();
    }
    try {
      return !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
    } catch (e) {
      return false;
    }
  }

  function setKpis(kpis, animate) {
    const map = {
      total_assets: { value: kpis.total_assets, meta: 'Registered portfolio' },
      assigned_assets: { value: kpis.assigned_assets, meta: 'In custody' },
      available_assets: { value: kpis.available_assets, meta: 'Ready to assign' },
      attention: { value: kpis.attention, meta: 'Actionable signals' },
      open_requests: { value: kpis.open_requests, meta: 'Pending / in progress' },
      active_incidents: { value: kpis.active_incidents, meta: 'Unresolved cases' },
    };
    Object.keys(map).forEach((key, index) => {
      const card = document.querySelector(`#ams-ad-kpis [data-kpi="${key}"]`);
      if (!card) return;
      const strong = card.querySelector('strong');
      const meta = card.querySelector('.ams-ad-kpi-meta');
      const value = n(map[key].value);
      if (strong) {
        if (animate && !prefersReducedMotion() && apiRef && typeof apiRef.countUp === 'function') {
          strong.textContent = '0';
          setTimeout(() => apiRef.countUp(strong, value, { duration: 480 + index * 20 }), index * 40);
        } else if (animate && !prefersReducedMotion()) {
          strong.textContent = '0';
          // Local fallback if shared helper is unavailable.
          const duration = 520;
          const start = performance.now();
          const tick = (now) => {
            const t = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - t, 3);
            strong.textContent = Math.round(value * eased).toLocaleString();
            if (t < 1) requestAnimationFrame(tick);
            else strong.textContent = fmt(value);
          };
          requestAnimationFrame(tick);
        } else {
          strong.textContent = fmt(value);
        }
      }
      if (meta) meta.textContent = map[key].meta;
      if (animate && !prefersReducedMotion()) {
        card.classList.remove('ams-ad-enter');
        void card.offsetWidth;
        card.style.setProperty('--ams-ad-delay', `${40 + index * 45}ms`);
        card.classList.add('ams-ad-enter');
      }
    });
  }

  function donutSvg(segments, size) {
    const total = segments.reduce((s, x) => s + n(x.value), 0);
    const r = 42;
    const c = 2 * Math.PI * r;
    if (total <= 0) {
      return `<svg viewBox="0 0 120 120" class="ams-ad-donut" aria-hidden="true"><circle cx="60" cy="60" r="${r}" fill="none" stroke="${themeStroke()}" stroke-width="14"/></svg>`;
    }
    let offset = 0;
    const animate = !prefersReducedMotion();
    const arcs = segments.filter((x) => n(x.value) > 0).map((seg, i) => {
      const val = n(seg.value);
      const len = (val / total) * c;
      const color = seg.color || COLORS.soft[i % COLORS.soft.length];
      const dash = animate
        ? `stroke-dasharray="${c} ${c}" stroke-dashoffset="${c}" data-ams-arc="${len.toFixed(3)}" data-ams-gap="${(c - len).toFixed(3)}" data-ams-offset="${(-offset).toFixed(3)}"`
        : `stroke-dasharray="${len} ${c - len}" stroke-dashoffset="${-offset}"`;
      const el = `<circle class="ams-ad-donut-arc" cx="60" cy="60" r="${r}" fill="none" stroke="${color}" stroke-width="14" ${dash} transform="rotate(-90 60 60)"><title>${esc(seg.label)}: ${fmt(val)}</title></circle>`;
      offset += len;
      return el;
    }).join('');
    return `<svg viewBox="0 0 120 120" class="ams-ad-donut${animate ? ' ams-ad-donut-animate' : ''}" width="${size || 120}" height="${size || 120}" role="img" aria-label="Distribution chart">${arcs}<text x="60" y="58" text-anchor="middle" class="ams-ad-donut-total">${fmt(total)}</text><text x="60" y="74" text-anchor="middle" class="ams-ad-donut-sub">total</text></svg>`;
  }

  function legendHtml(segments) {
    return `<ul class="ams-ad-legend">${segments.map((seg, i) => {
      const color = seg.color || COLORS.soft[i % COLORS.soft.length];
      return `<li><i style="background:${color}"></i><span>${esc(seg.label)}</span><strong>${fmt(seg.value)}</strong></li>`;
    }).join('')}</ul>`;
  }

  function barsHtml(rows, maxHint) {
    const max = Math.max(maxHint || 0, ...rows.map((r) => n(r.count)), 1);
    if (!rows.length) return emptyHtml('No distribution data', 'Lifecycle counts will appear when assets are registered.');
    const animate = !prefersReducedMotion();
    return `<div class="ams-ad-bars">${rows.map((row, i) => {
      const pct = Math.max(2, Math.round((n(row.count) / max) * 100));
      const style = animate
        ? `width:0%;--ams-bar-to:${pct}%;--ams-bar-delay:${80 + i * 40}ms`
        : `width:${pct}%`;
      return `<div class="ams-ad-bar-row" title="${esc(label(row.name))}: ${fmt(row.count)}"><span class="ams-ad-bar-label">${esc(label(row.name))}</span><div class="ams-ad-bar-track"><span class="${animate ? 'ams-ad-bar-grow' : ''}" style="${style}"></span></div><strong>${fmt(row.count)}</strong></div>`;
    }).join('')}</div>`;
  }

  function playChartEntrance(root) {
    if (!root || prefersReducedMotion()) return;
    root.querySelectorAll('.ams-ad-donut-arc[data-ams-arc]').forEach((circle, i) => {
      const len = Number(circle.getAttribute('data-ams-arc') || 0);
      const gap = Number(circle.getAttribute('data-ams-gap') || 0);
      const offset = Number(circle.getAttribute('data-ams-offset') || 0);
      circle.style.strokeDasharray = `${len} ${gap}`;
      circle.style.strokeDashoffset = String(len);
      circle.style.transition = 'none';
      void circle.getBoundingClientRect();
      requestAnimationFrame(() => {
        circle.style.transition = `stroke-dashoffset ${560 + i * 35}ms cubic-bezier(0,0,.2,1) ${i * 30}ms`;
        circle.style.strokeDashoffset = String(offset);
      });
    });
    root.querySelectorAll('.ams-ad-bar-grow').forEach((bar) => {
      const to = bar.style.getPropertyValue('--ams-bar-to') || '0%';
      const delay = bar.style.getPropertyValue('--ams-bar-delay') || '0ms';
      bar.style.width = '0%';
      requestAnimationFrame(() => {
        bar.style.transition = `width 520ms cubic-bezier(0,0,.2,1) ${delay}`;
        bar.style.width = to;
      });
    });
    root.querySelectorAll('.ams-ad-work-bar > span').forEach((bar, i) => {
      const to = bar.style.width || bar.dataset.amsTo || '0%';
      bar.dataset.amsTo = to;
      bar.style.width = '0%';
      requestAnimationFrame(() => {
        bar.style.transition = `width 480ms cubic-bezier(0,0,.2,1) ${100 + i * 35}ms`;
        bar.style.width = to;
      });
    });
  }

  function playPanelEntrance(root) {
    if (!root || prefersReducedMotion()) return;
    const panels = root.querySelectorAll('.ams-ad-panel, .ams-ad-attention-item, .ams-ad-activity-row');
    panels.forEach((el, i) => {
      el.classList.remove('ams-ad-enter');
      el.style.setProperty('--ams-ad-delay', `${180 + Math.min(i, 10) * 45}ms`);
      void el.offsetWidth;
      el.classList.add('ams-ad-enter');
    });
  }

  function renderPortfolio(data) {
    const el = document.getElementById('ams-ad-portfolio');
    if (!el) return;
    try {
      const p = data.portfolio || {};
      const nature = [
        { label: 'Physical', value: n(p.nature?.physical), color: COLORS.teal },
        { label: 'Digital', value: n(p.nature?.digital), color: COLORS.amber },
      ];
      const avail = [
        { label: 'Assigned', value: n(p.availability?.assigned), color: COLORS.teal },
        { label: 'Available', value: n(p.availability?.available), color: COLORS.green },
        { label: 'Maintenance', value: n(p.availability?.maintenance), color: COLORS.amber },
        { label: 'Disposed', value: n(p.availability?.disposed), color: COLORS.slate },
        { label: 'Other', value: n(p.availability?.other), color: '#98a39e' },
      ].filter((x) => x.value > 0);
      const cats = (p.categories || []).map((c, i) => ({
        name: c.name, count: c.count, color: COLORS.soft[i % COLORS.soft.length],
      }));

      if (!n(p.summary?.total)) {
        el.innerHTML = emptyHtml('No registered assets', 'Register assets to populate portfolio analytics.');
        return;
      }

      el.innerHTML = `
        <div class="ams-ad-portfolio-grid">
          <div class="ams-ad-chart-block">
            <h3>Physical vs Digital</h3>
            <div class="ams-ad-chart-row">${donutSvg(nature)}${legendHtml(nature)}</div>
          </div>
          <div class="ams-ad-chart-block">
            <h3>Availability</h3>
            <div class="ams-ad-chart-row">${donutSvg(avail.length ? avail : nature)}${legendHtml(avail.length ? avail : nature)}</div>
          </div>
          <div class="ams-ad-chart-block ams-ad-chart-wide">
            <h3>Top categories</h3>
            ${barsHtml(cats.map((c) => ({ name: c.name, count: c.count })))}
          </div>
        </div>`;
    } catch (e) {
      el.innerHTML = errorHtml(e.message);
    }
  }

  function renderWorkload(data) {
    const el = document.getElementById('ams-ad-workload');
    if (!el) return;
    try {
      const rows = Array.isArray(data.workload) ? data.workload : [];
      if (!rows.length) {
        el.innerHTML = emptyHtml('No workload data', 'Operational tickets will appear here when created.');
        return;
      }
      el.innerHTML = `
        <div class="ams-ad-table-wrap">
          <table class="ams-ad-table">
            <thead><tr><th>Workflow</th><th>Open</th><th>Total</th><th>Workload</th></tr></thead>
            <tbody>
              ${rows.map((row) => {
                const pct = Math.max(0, Math.min(100, n(row.pct)));
                const tone = n(row.open) > 0 ? (pct >= 50 ? 'crit' : 'warn') : 'ok';
                return `<tr class="ams-ad-clickable" data-page-jump="${esc(row.page)}" tabindex="0">
                  <td><strong>${esc(row.label)}</strong></td>
                  <td>${fmt(row.open)}</td>
                  <td>${fmt(row.total)}</td>
                  <td><div class="ams-ad-work-bar" aria-label="${esc(row.label)} ${fmt(row.open)} open of ${fmt(row.total)}"><span class="${tone}" style="width:${Math.max(pct, n(row.open) > 0 ? 4 : 0)}%"></span></div></td>
                </tr>`;
              }).join('')}
            </tbody>
          </table>
        </div>`;
      wireJumps(apiRef);
    } catch (e) {
      el.innerHTML = errorHtml(e.message);
    }
  }

  function renderLifecycle(data) {
    const el = document.getElementById('ams-ad-lifecycle');
    if (!el) return;
    try {
      const rows = Array.isArray(data.lifecycle) ? data.lifecycle : [];
      el.innerHTML = barsHtml(rows);
    } catch (e) {
      el.innerHTML = errorHtml(e.message);
    }
  }

  function renderAttention(data, animate) {
    const el = document.getElementById('ams-ad-attention');
    if (!el) return;
    try {
      const items = Array.isArray(data.attention_items) ? data.attention_items : [];
      if (!items.length) {
        el.innerHTML = emptyHtml('All clear', 'No actionable attention items from current AMS signals.');
        return;
      }
      const canFlash = !!animate && !prefersReducedMotion();
      el.innerHTML = `<div class="ams-ad-attention-list">${items.map((item, index) => `
        <button type="button" class="ams-ad-attention-item ${esc(item.level || 'info')}${canFlash && (item.level === 'crit' || item.level === 'warn') && index < 2 ? ' ams-attention-flash' : ''}" data-page-jump="${esc(item.page || 'dashboard')}">
          <span class="ams-ad-attention-icon"><span data-icon="${esc(dashboardIcon(item.icon || 'shield-alert'))}"></span></span>
          <span class="ams-ad-attention-copy">
            <strong>${esc(item.title)}</strong>
            <small>${esc(item.detail || '')}</small>
          </span>
          <span class="ams-ad-attention-count">${fmt(item.count)}</span>
          <span class="ams-ad-attention-go">View</span>
        </button>`).join('')}</div>`;
      wireJumps(apiRef);
    } catch (e) {
      el.innerHTML = errorHtml(e.message);
    }
  }

  function renderUpcoming(data) {
    const el = document.getElementById('ams-ad-upcoming');
    if (!el) return;
    try {
      const u = data.upcoming || {};
      const buckets = [
        { key: 'overdue', title: 'Overdue', tone: 'crit', rows: u.overdue || [] },
        { key: 'due_soon', title: 'Due soon', tone: 'warn', rows: u.due_soon || [] },
        { key: 'upcoming', title: 'Upcoming', tone: 'info', rows: u.upcoming || [] },
      ];
      const hasAny = buckets.some((b) => b.rows.length);
      if (!hasAny) {
        el.innerHTML = emptyHtml('No upcoming due items', 'Maintenance and renewal dates will appear when schedules exist.');
        return;
      }
      el.innerHTML = `<div class="ams-ad-upcoming-grid">${buckets.map((b) => `
        <div class="ams-ad-upcoming-col">
          <h3><span class="ams-ad-pill ${b.tone}">${esc(b.title)}</span> <em>${fmt((u.counts && u.counts[b.key]) || b.rows.length)}</em></h3>
          ${b.rows.length ? `<ul>${b.rows.map((row) => `
            <li class="ams-ad-clickable" data-page-jump="${esc(row.page || 'maintenance')}" tabindex="0">
              <div><strong>${esc(row.asset_name || row.asset_id || 'Asset')}</strong><small>${esc(row.asset_id || '')}${row.signal ? ' · ' + esc(label(row.signal)) : ''}</small></div>
              <span>${row.date ? esc(String(row.date).slice(0, 10)) : '—'}${row.days != null ? ` · ${row.days < 0 ? Math.abs(row.days) + 'd late' : row.days + 'd'}` : ''}</span>
            </li>`).join('')}</ul>` : '<div class="ams-ad-empty-inline">None</div>'}
        </div>`).join('')}</div>`;
      wireJumps(apiRef);
    } catch (e) {
      el.innerHTML = errorHtml(e.message);
    }
  }

  function dashboardIcon(name) {
    return ({
      'alert-triangle': 'shield-alert',
      'triangle-alert': 'shield-alert',
      'alarm-clock': 'shield-alert',
      'flame': 'shield-alert',
      'file-input': 'inbox',
      'badge-plus': 'barcode',
      'badge-check': 'user-check',
      'package-open': 'box',
      'archive': 'trash-2',
      'settings-2': 'wrench',
      'landmark': 'building-2',
      'activity': 'boxes',
      'info': 'inbox',
    }[String(name || '').toLowerCase()] || String(name || 'boxes'));
  }

  function activityIcon(source) {
    return ({
      assignment: 'user-check',
      registration: 'barcode',
      maintenance: 'wrench',
      renewal: 'refresh-cw',
      incident: 'shield-alert',
      disposal: 'trash-2',
      request: 'inbox',
      finance: 'building-2',
      audit: 'clipboard-check',
      transfer: 'arrow-left-right',
    }[String(source || '').toLowerCase()] || 'boxes');
  }

  function renderActivity(data) {
    const el = document.getElementById('ams-ad-activity');
    if (!el) return;
    try {
      const rows = (Array.isArray(data.activity) ? data.activity : []).slice(0, 12);
      if (!rows.length) {
        el.innerHTML = emptyHtml('No recent activity', 'Immutable asset events will appear as operations complete.');
        return;
      }
      el.innerHTML = `<div class="ams-ad-activity-list">${rows.map((row) => `
        <article class="ams-ad-activity-row">
          <span class="ams-ad-activity-icon"><span data-icon="${esc(activityIcon(row.source))}"></span></span>
          <div class="ams-ad-activity-copy">
            <strong>${esc(row.reference || row.asset_id || row.event_label || 'Event')}</strong>
            <small>${esc(row.event_label || label(row.event_type))} · ${esc(row.actor_name || 'System')}</small>
          </div>
          <div class="ams-ad-activity-meta">
            <span class="ams-ad-status">${esc(label(row.status || row.risk || 'logged'))}</span>
            <time>${esc(relativeTime(row.created_at))}</time>
          </div>
        </article>`).join('')}</div>`;
    } catch (e) {
      el.innerHTML = errorHtml(e.message);
    }
  }

  function renderAll(data, opts) {
    const animate = !(opts && opts.soft);
    lastData = data || {};
    setKpis(lastData.kpis || {}, animate);
    renderPortfolio(lastData);
    renderWorkload(lastData);
    renderLifecycle(lastData);
    renderAttention(lastData, animate);
    renderUpcoming(lastData);
    renderActivity(lastData);
    if (apiRef && apiRef.icons) apiRef.icons();
    const root = document.getElementById('ams-dashboard-root');
    if (animate && root && !prefersReducedMotion()) {
      playPanelEntrance(root);
      requestAnimationFrame(() => playChartEntrance(root));
    }
  }

  async function load(api, soft) {
    const root = document.getElementById('ams-dashboard-root');
    if (!root) return;
    root.setAttribute('aria-busy', 'true');
    const refreshBtn = document.getElementById('ams-ad-refresh');
    if (refreshBtn) {
      if (api.setButtonBusy) api.setButtonBusy(refreshBtn, true, 'Refreshing…');
      else refreshBtn.disabled = true;
    }
    try {
      const stats = await api.get('dashboard/admin/stats');
      renderAll(stats, { soft: !!soft });
    } catch (e) {
      if (!soft) {
        ['ams-ad-portfolio', 'ams-ad-workload', 'ams-ad-lifecycle', 'ams-ad-attention', 'ams-ad-upcoming', 'ams-ad-activity']
          .forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.innerHTML = errorHtml(e.message || 'Dashboard stats unavailable.');
          });
      }
      if (api.toast) api.toast(e.message || 'Unable to load dashboard stats.', true);
    } finally {
      root.setAttribute('aria-busy', 'false');
      if (refreshBtn) {
        if (api.setButtonBusy) api.setButtonBusy(refreshBtn, false);
        else refreshBtn.disabled = false;
      }
      if (api.icons) api.icons();
    }
  }

  async function init(api) {
    const root = document.getElementById('ams-dashboard-root');
    if (!root || root.dataset.amsRole !== 'admin') return;
    apiRef = api;
    wireJumps(api);

    const refreshBtn = document.getElementById('ams-ad-refresh');
    if (refreshBtn && refreshBtn.dataset.amsBound !== '1') {
      refreshBtn.dataset.amsBound = '1';
      refreshBtn.addEventListener('click', () => load(api, false));
    }

    if (!root.dataset.amsThemeBound) {
      root.dataset.amsThemeBound = '1';
      document.addEventListener('ams:theme-changed', () => {
        if (lastData) renderAll(lastData, { soft: true });
      });
    }

    await load(api, false);
  }

  window.AMSAdminDashboard = { init };
})();
