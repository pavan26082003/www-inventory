(function () {
  'use strict';

  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;' }[c]));
  const money = (n) => Number(n || 0).toLocaleString(undefined, { minimumFractionDigits: 0, maximumFractionDigits: 2 });

  let state = { api: null, rows: [] };

  function parseCost(asset) {
    const raw = asset.cost ?? asset.purchase_cost ?? asset.purchaseCost ?? asset.unit_cost ?? 0;
    const n = Number(String(raw).replace(/[^0-9.-]/g, ''));
    return Number.isFinite(n) ? n : 0;
  }

  function ageYears(asset) {
    const raw = asset.purchase_date || asset.purchaseDate || asset.acquired_at || asset.created_at || asset.warranty_start || '';
    if (!raw) return 0;
    const d = new Date(raw);
    if (Number.isNaN(d.getTime())) return 0;
    const ms = Date.now() - d.getTime();
    return Math.max(0, ms / (365.25 * 24 * 3600 * 1000));
  }

  function compute(rows, lifeYears) {
    const life = Math.max(1, Number(lifeYears) || 5);
    return rows.map((r) => {
      const cost = parseCost(r);
      const age = ageYears(r);
      const annual = cost / life;
      const accum = Math.min(cost, annual * age);
      const book = Math.max(0, cost - accum);
      return { ...r, _cost: cost, _age: age, _accum: accum, _book: book };
    }).filter((r) => r._cost > 0);
  }

  function summarize(rows) {
    return rows.reduce((acc, r) => {
      acc.count += 1;
      acc.cost += r._cost;
      acc.accum += r._accum;
      acc.book += r._book;
      return acc;
    }, { count: 0, cost: 0, accum: 0, book: 0 });
  }

  function render(rows) {
    const tbody = document.getElementById('ams-depr-rows');
    if (!tbody) return;
    if (!rows.length) {
      tbody.innerHTML = '<tr><td colspan="6" class="ams-empty">No assets with cost data found.</td></tr>';
      return;
    }
    tbody.innerHTML = rows.map((r) => `<tr>
      <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || r.asset_id)}</strong><small>${esc(r.asset_id || r.tag_id || '')}</small></div></td>
      <td>${esc(r.category || '—')}</td>
      <td>${esc(money(r._cost))}</td>
      <td>${esc(r._age.toFixed(1))}</td>
      <td>${esc(money(r._accum))}</td>
      <td>${esc(money(r._book))}</td>
    </tr>`).join('');
  }

  function apply() {
    const life = document.getElementById('ams-depr-life')?.value || '5';
    const search = (document.getElementById('ams-depr-search')?.value || '').trim().toLowerCase();
    let rows = compute(state.rows, life);
    if (search) {
      rows = rows.filter((r) => {
        const hay = `${r.asset_id || ''} ${r.asset_name || ''} ${r.category || ''}`.toLowerCase();
        return hay.includes(search);
      });
    }
    const s = summarize(rows);
    const set = (id, v) => { const el = document.getElementById(id); if (el) el.textContent = v; };
    set('ams-depr-count', String(s.count));
    set('ams-depr-cost', money(s.cost));
    set('ams-depr-accum', money(s.accum));
    set('ams-depr-book', money(s.book));
    render(rows);
  }

  async function load() {
    const data = await state.api.get('assets?limit=300');
    state.rows = Array.isArray(data) ? data : (data.rows || data.assets || []);
    apply();
  }

  async function init(api) {
    if (!document.getElementById('ams-depreciation-root')) return;
    state.api = api;
    document.getElementById('ams-depr-refresh')?.addEventListener('click', () => load().catch((e) => api.toast(e.message, true)));
    document.getElementById('ams-depr-life')?.addEventListener('change', apply);
    document.getElementById('ams-depr-search')?.addEventListener('input', () => {
      clearTimeout(state._t);
      state._t = setTimeout(apply, 250);
    });
    try {
      await load();
    } catch (e) {
      api.toast(e.message || 'Unable to load depreciation data.', true);
      render([]);
    }
    api.icons();
  }

  window.AMSDepreciation = { init };
})();
