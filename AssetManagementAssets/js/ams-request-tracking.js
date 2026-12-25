(function () {
  'use strict';
  const states = new WeakMap();
  const esc = (v) => String(v == null ? '' : v).replace(/[&<>'"]/g, (c) => ({'&':'&amp;','<':'&lt;','>':'&gt;',"'":'&#39;','"':'&quot;'}[c]));
  const label = (v) => String(v || '').replace(/_/g, ' ').replace(/\b\w/g, (c) => c.toUpperCase());
  const dateText = (v) => { if (!v) return '—'; const d = new Date(String(v).replace(' ', 'T')); return Number.isNaN(d.getTime()) ? esc(v) : d.toLocaleString(); };
  const chip = (v) => ['approved','fulfilled','completed','issued','provisioned','paid','in_stock','received'].includes(String(v)) ? 'success' : ['rejected','cancelled','failed','out_of_stock'].includes(String(v)) ? 'danger' : ['submitted','processing','under_review','reserved','pending','pending_payment','awaiting_provisioning','procuring','sent'].includes(String(v)) ? 'warning' : 'info';

  function qs(root, s) { return root.querySelector(s); }
  function query(root, st) { const p = new URLSearchParams({ page: String(st.page), limit: '25' }); const search = qs(root,'[data-track-search]')?.value.trim(); const status = qs(root,'[data-track-status]')?.value; const approval = qs(root,'[data-track-approval]')?.value; if(search)p.set('search',search); if(status)p.set('status',status); if(approval)p.set('approval_status',approval); return p.toString(); }
  function setStats(root, s) { root.querySelectorAll('[data-track-stat]').forEach((el) => { el.textContent = Number(s[el.dataset.trackStat] || 0); }); }
  function emptyRow(title, hint) {
    return `<tr><td colspan="8" class="ams-empty-state"><strong>${esc(title)}</strong><span>${esc(hint)}</span></td></tr>`;
  }
  function renderRows(root, api, rows) {
    const tb = qs(root, '[data-track-rows]');
    const st = states.get(root);
    if (!tb) return;
    if (!rows?.length) {
      const hasFilters = !!(qs(root, '[data-track-search]')?.value.trim() || qs(root, '[data-track-status]')?.value || qs(root, '[data-track-approval]')?.value);
      tb.innerHTML = hasFilters
        ? emptyRow('No matching requests', 'Try clearing search or filters to see all routed requests.')
        : emptyRow(
            st?.target === 'finance' ? 'No Finance subscription requests yet' : 'No routed requests yet',
            st?.target === 'finance'
              ? 'Use Request Subscription to ask Finance to buy digital seats in advance. After purchase, register them, then assign manually or for a staff request.'
              : 'Requests routed to this module will appear here for tracking.'
          );
      return;
    }
    tb.innerHTML = rows.map((r) => {
      const fulfillment = r.fulfillment_status;
      const receive = r.can_mark_received
        ? `<button class="ams-btn ams-btn-primary ams-btn-sm" type="button" data-track-receive="${esc(r.id)}">Received</button>`
        : '';
      const manageId = Number(r.manage_asset_request_id || 0);
      const continuePurchase = r.can_continue_purchase_from_finance && manageId > 0
        ? `<button class="ams-btn ams-btn-primary ams-btn-sm" type="button" data-track-manage="${esc(manageId)}">Continue purchase</button>`
        : '';
      const kind = r.is_admin_advance_finance
        ? 'Admin purchase'
        : (String(r.request_type || '') === 'digital_finance_approval'
          ? (r.linked_asset_request_no ? ('Linked ' + r.linked_asset_request_no) : 'Finance request')
          : (r.priority ? label(r.priority) : ''));
      const amsApproval = st?.target === 'finance'
        ? 'approved'
        : (r.asset_management_approval_status || r.approval_status);
      const amsLabel = st?.target === 'finance' ? 'Approved' : label(amsApproval);
      return `<tr data-track-row="${esc(r.id)}" tabindex="0">
        <td><div class="ams-asset-cell"><strong>${esc(r.request_no)}</strong><small>${esc(kind)}</small></div></td>
        <td><div class="ams-asset-cell"><strong>${esc(r.requester_name || 'User')}</strong><small>${esc(r.employee_code || r.department_name || '')}</small></div></td>
        <td><div class="ams-asset-cell"><strong>${esc(r.asset_name || 'Asset request')}</strong><small>${esc(r.asset_category || '')} · ${esc(r.quantity || 1)} ${esc(r.uom || '')}</small></div></td>
        <td>${esc(dateText(r.submitted_at || r.created_at))}</td>
        <td><span class="ams-chip ${chip(amsApproval)}">${esc(amsLabel)}</span></td>
        <td><span class="ams-chip ${chip(r.approval_status || r.request_status)}">${esc(label(r.approval_status || r.request_status))}</span></td>
        <td><span class="ams-chip ${chip(fulfillment)}">${esc(label(fulfillment))}</span></td>
        <td><div class="ams-actions"><button class="ams-btn ams-btn-secondary ams-btn-sm" type="button" data-track-view="${esc(r.id)}">View</button>${continuePurchase}${receive}</div></td>
      </tr>`;
    }).join('');

    tb.querySelectorAll('[data-track-view]').forEach((b) => b.addEventListener('click', (e) => {
      e.stopPropagation();
      openDetail(root, api, Number(b.dataset.trackView));
    }));
    tb.querySelectorAll('[data-track-manage]').forEach((b) => b.addEventListener('click', (e) => {
      e.stopPropagation();
      openPurchaseWorkflow(Number(b.dataset.trackManage));
    }));
    tb.querySelectorAll('[data-track-receive]').forEach((b) => b.addEventListener('click', (e) => {
      e.stopPropagation();
      confirmReceived(root, api, Number(b.dataset.trackReceive));
    }));
    tb.querySelectorAll('[data-track-row]').forEach((row) => {
      const id = Number(row.dataset.trackRow);
      row.addEventListener('click', (e) => {
        if (e.target.closest('button,a,input,select,textarea,label')) return;
        openDetail(root, api, id);
      });
      row.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' || e.key === ' ') {
          e.preventDefault();
          openDetail(root, api, id);
        }
      });
    });
  }
  function openPurchaseWorkflow(assetRequestId) {
    const id = Number(assetRequestId || 0);
    if (!id) return;
    try { sessionStorage.setItem('ams_open_asset_request_id', String(id)); } catch (e) {}
    const nav = document.querySelector('.ams-nav [data-page="asset-requests"]');
    if (nav) {
      nav.click();
      return;
    }
    if (window.AMSAssetRequests?.openStatusById) {
      window.AMSAssetRequests.openStatusById(id);
    }
  }
  function renderPager(root,api,p){const st=states.get(root),count=qs(root,'[data-track-count]'),pager=qs(root,'[data-track-pager]'); if(count)count.textContent=`${Number(p.total||0)} request${Number(p.total||0)===1?'':'s'}`; if(!pager)return; const page=Number(p.page||1),pages=Number(p.pages||1); pager.innerHTML=`<button class="ams-btn ams-btn-secondary ams-btn-sm" type="button" data-prev ${page<=1?'disabled':''}>Previous</button><span class="ams-chip">Page ${page} of ${pages}</span><button class="ams-btn ams-btn-secondary ams-btn-sm" type="button" data-next ${page>=pages?'disabled':''}>Next</button>`; pager.querySelector('[data-prev]')?.addEventListener('click',()=>{if(page>1){st.page=page-1;load(root,api);}}); pager.querySelector('[data-next]')?.addEventListener('click',()=>{if(page<pages){st.page=page+1;load(root,api);}});}
  async function load(root,api){const st=states.get(root); const data=await api.get(`admin/request-tracking/${encodeURIComponent(st.target)}?${query(root,st)}`);setStats(root,data.summary||{});renderRows(root,api,data.rows||[]);renderPager(root,api,data.pagination||{});api.icons();}
  const detail=(k,v,full=false)=>`<div class="ams-meta${full?' full':''}"><span>${esc(k)}</span><strong>${esc(v||'—')}</strong></div>`;
  function timeline(events){if(!events?.length)return'<div class="ams-empty-inline">No request events have been written yet.</div>';return events.map((e)=>`<div class="ams-timeline-item"><span class="ams-timeline-dot"></span><div><strong>${esc(e.event_title||label(e.event_key))}</strong><p>${esc(e.event_note||'')}</p><small>${esc(e.created_by_module||e.actor_module||'system')} · ${esc(e.created_at||'')}</small></div></div>`).join('');}
  function links(rows){if(!rows?.length)return'<div class="ams-empty-inline">No downstream module reference has been linked yet.</div>';return rows.map((l)=>`<div class="ams-module-link"><span data-icon="link-2"></span><div><strong>${esc(label(l.module_key))} · ${esc(label(l.reference_type))}</strong><small>${esc(l.reference_no|| (l.reference_id ? '#'+l.reference_id : 'Reference pending'))} · ${esc(label(l.link_status))}</small></div></div>`).join('');}
  async function openDetail(root, api, id) {
    const st = states.get(root);
    try {
      const r = await api.get(`admin/request-tracking/${encodeURIComponent(st.target)}/${id}`);
      const title = qs(root, '[data-track-dialog-title]');
      const subtitle = qs(root, '[data-track-dialog-subtitle]');
      const banner = qs(root, '[data-track-route-banner]');
      const details = qs(root, '[data-track-details]');
      const timelineEl = qs(root, '[data-track-timeline]');
      const linksEl = qs(root, '[data-track-links]');
      if (!title || !subtitle || !banner || !details || !timelineEl || !linksEl) {
        throw new Error('Request detail panel is not available on this page.');
      }

      st.activeId = Number(r.id || id);
      title.textContent = r.request_no || 'Asset request';
      subtitle.textContent = `${r.requester_name || 'User'} · ${r.route_label || ''}`;

      const liveStatus = r.fulfillment_status;
      const displayTarget = st.target;
      const targetIcon = displayTarget === 'finance' ? 'landmark' : 'truck';
      const amsHandoff = st.target === 'finance' ? 'Approved' : label(r.asset_management_approval_status || r.approval_status);
      const financeApproval = st.target === 'finance' ? label(r.approval_status || r.request_status) : '';
      banner.innerHTML = `<div><span class="ams-route-chip ${displayTarget}"><span data-icon="${targetIcon}"></span>${esc(label(displayTarget))}</span><strong>${esc(label(liveStatus || r.request_status))}</strong></div><small>${st.target === 'finance'
        ? `AMS handoff: ${esc(amsHandoff)} · Finance: ${esc(financeApproval)}${r.linked_asset_request_no ? ' · Linked: ' + esc(r.linked_asset_request_no) : ''}${r.is_admin_advance_finance ? ' · Admin purchase' : ''}`
        : `AMS approval: ${esc(amsHandoff)} · Request: ${esc(label(r.request_status))}`}</small>`;

      details.innerHTML = [
        detail('Requested by', r.requester_name),
        detail('Employee / department', [r.employee_code, r.department_name].filter(Boolean).join(' · ')),
        detail('Asset / product', r.asset_name),
        detail('Category', r.asset_category),
        detail('Quantity / seats', r.quantity),
        detail('Required by', r.required_by),
        st.target === 'finance' ? detail('Duration', r.digital_duration) : detail('Usage / delivery location', r.usage_location),
        detail('Priority', label(r.priority)),
        ...(st.target === 'finance' && r.digital_finance_request_no ? [detail('Finance request', r.digital_finance_request_no)] : []),
        ...(st.target === 'finance' && r.linked_asset_request_no ? [detail('Linked asset request', r.linked_asset_request_no)] : []),
        ...(st.target === 'procurement' ? [detail('Procurement status', label(r.fulfillment_status))] : []),
        detail('Requirements / specifications', r.asset_details, true),
        detail('Business justification', r.business_justification, true)
      ].join('');

      timelineEl.innerHTML = timeline(r.events || []);
      linksEl.innerHTML = links(r.module_links || []);

      const receive = qs(root, '[data-track-received]');
      if (receive) receive.hidden = !r.can_mark_received;
      const help = qs(root, '[data-track-footer-help]');
      if (help) {
        help.textContent = r.can_mark_received
          ? 'The asset is marked as sent. Confirm Received only after it physically arrives.'
          : (st.target === 'procurement'
                  ? 'Procurement owns RFQ → quotation → PO → GRN. After goods receipt, register the asset in AMS then assign.'
                  : (r.is_admin_advance_finance
                    ? 'AMS already started this purchase. After Finance approves, use Continue purchase for payment → register → assign.'
                    : 'Finance reviews this FIN-DIG request. The linked staff Asset Request stays in Asset Requests.'));
      }

      let manageBtn = qs(root, '[data-track-manage-detail]');
      if (!manageBtn) {
        const footer = qs(root, '.ams-review-dialog-actions');
        if (footer) {
          manageBtn = document.createElement('button');
          manageBtn.type = 'button';
          manageBtn.className = 'ams-btn ams-btn-primary';
          manageBtn.setAttribute('data-track-manage-detail', '');
          manageBtn.innerHTML = '<span data-icon="arrow-right"></span>Continue purchase';
          const closeBtn = footer.querySelector('[data-track-close]');
          footer.insertBefore(manageBtn, closeBtn || null);
        }
      }
      if (manageBtn) {
        const manageId = Number(r.manage_asset_request_id || 0);
        const showManage = st.target === 'finance' && r.can_continue_purchase_from_finance && manageId > 0;
        manageBtn.hidden = !showManage;
        manageBtn.dataset.trackManageDetail = String(manageId || '');
        manageBtn.onclick = () => { if (manageId) openPurchaseWorkflow(manageId); };
      }

      const d = qs(root, '[data-track-dialog]');
      document.documentElement.classList.add('ams-modal-open');
      document.body.classList.add('ams-modal-open');
      if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', 'open');
      api.icons();
    } catch (e) {
      api.toast(e.message || 'Unable to load request tracking.', true);
    }
  }

  async function confirmReceived(root, api, id) {
    const st = states.get(root);
    const requestId = Number(id || st?.activeId || 0);
    if (!requestId) return;
    if (!window.confirm('Confirm that the delivered asset has been physically received?')) return;

    const btn = qs(root, '[data-track-received]');
    const original = btn?.innerHTML || '';
    try {
      if (btn) { btn.disabled = true; btn.textContent = 'Confirming…'; }
      await api.post(`admin/asset-requests/${requestId}/receive`, {});
      api.toast('Asset marked as received.');
      await load(root, api);
      if (st?.activeId === requestId) await openDetail(root, api, requestId);
    } catch (e) {
      api.toast(e.message || 'Unable to confirm receipt.', true);
    } finally {
      if (btn) { btn.disabled = false; btn.innerHTML = original; api.icons(); }
    }
  }

  function close(root){const d=qs(root,'[data-track-dialog]');if(!d)return;if(typeof d.close==='function'&&d.open)d.close();else d.removeAttribute('open');document.documentElement.classList.remove('ams-modal-open');document.body.classList.remove('ams-modal-open');const st=states.get(root);if(st)st.activeId=null;}

  function closeDigitalDialog() {
    const d = document.getElementById('ams-finance-digital-dialog');
    if (!d) return;
    if (typeof d.close === 'function' && d.open) d.close(); else d.removeAttribute('open');
    document.documentElement.classList.remove('ams-modal-open');
    document.body.classList.remove('ams-modal-open');
  }

  function openDigitalDialog() {
    const d = document.getElementById('ams-finance-digital-dialog');
    if (!d) return;
    document.getElementById('ams-finance-digital-form')?.reset();
    const seats = document.getElementById('ams-fin-dig-seats');
    if (seats) seats.value = '1';
    const currency = document.getElementById('ams-fin-dig-currency');
    if (currency) currency.value = 'INR';
    document.documentElement.classList.add('ams-modal-open');
    document.body.classList.add('ams-modal-open');
    if (typeof d.showModal === 'function') d.showModal(); else d.setAttribute('open', 'open');
  }

  async function submitDigitalFinance(root, api) {
    const btn = document.getElementById('ams-finance-digital-submit');
    const original = btn?.innerHTML || '';
    const payload = {
      finance_purpose: document.getElementById('ams-fin-dig-purpose-type')?.value || 'new',
      product_name: document.getElementById('ams-fin-dig-product')?.value?.trim(),
      digital_category: document.getElementById('ams-fin-dig-category')?.value?.trim(),
      plan_edition: document.getElementById('ams-fin-dig-plan')?.value?.trim(),
      seats: document.getElementById('ams-fin-dig-seats')?.value,
      grid_ids: '',
      emails: document.getElementById('ams-fin-dig-emails')?.value?.trim(),
      billing_frequency: document.getElementById('ams-fin-dig-billing')?.value,
      duration: document.getElementById('ams-fin-dig-duration')?.value,
      subscription_start_requirement: document.getElementById('ams-fin-dig-start')?.value,
      expected_renewal: document.getElementById('ams-fin-dig-renewal')?.value,
      auto_renewal: document.getElementById('ams-fin-dig-auto')?.checked ? 1 : 0,
      estimated_amount: document.getElementById('ams-fin-dig-amount')?.value,
      currency: document.getElementById('ams-fin-dig-currency')?.value,
      tax_amount: document.getElementById('ams-fin-dig-tax')?.value,
      vendor: document.getElementById('ams-fin-dig-vendor')?.value,
      department: document.getElementById('ams-fin-dig-department')?.value,
      cost_center: document.getElementById('ams-fin-dig-cost-center')?.value,
      payment_method_requirement: document.getElementById('ams-fin-dig-payment-method')?.value,
      business_purpose: document.getElementById('ams-fin-dig-purpose')?.value?.trim(),
      specifications: document.getElementById('ams-fin-dig-specs')?.value,
      notes: document.getElementById('ams-fin-dig-notes')?.value,
    };
    if (!payload.product_name || !payload.digital_category || !payload.plan_edition || !payload.emails || !payload.business_purpose) {
      api.toast('Product, category, plan, purchase account email(s), and business purpose are required.', true);
      return;
    }
    try {
      if (btn) { btn.disabled = true; btn.textContent = 'Sending…'; }
      const result = await api.post('admin/request-tracking/finance/digital', payload);
      api.toast(result?.finance_request_no
        ? `Created ${result.finance_request_no}` + (result.asset_request_no ? ` (linked ${result.asset_request_no})` : '')
        : 'Digital Finance request created.');
      closeDigitalDialog();
      await load(root, api);
    } catch (e) {
      api.toast(e.message || 'Unable to create digital Finance request.', true);
    } finally {
      if (btn) { btn.disabled = false; btn.innerHTML = original; api.icons(); }
    }
  }

  async function init(api) {
    const root = document.querySelector('.ams-tracking-page[data-request-target]');
    if (!root) return;
    const st = { target: root.dataset.requestTarget, page: 1, timer: null, activeId: null };
    states.set(root, st);

    qs(root, '[data-track-refresh]')?.addEventListener('click', () => load(root, api).catch((e) => api.toast(e.message, true)));
    qs(root, '[data-track-status]')?.addEventListener('change', () => { st.page = 1; load(root, api); });
    qs(root, '[data-track-approval]')?.addEventListener('change', () => { st.page = 1; load(root, api); });
    qs(root, '[data-track-search]')?.addEventListener('input', () => {
      clearTimeout(st.timer);
      st.timer = setTimeout(() => { st.page = 1; load(root, api).catch((e) => api.toast(e.message, true)); }, 300);
    });

    root.querySelectorAll('[data-track-close]').forEach((b) => b.addEventListener('click', () => close(root)));
    qs(root, '[data-track-received]')?.addEventListener('click', () => confirmReceived(root, api));

    const d = qs(root, '[data-track-dialog]');
    if (d) {
      d.addEventListener('close', () => {
        document.documentElement.classList.remove('ams-modal-open');
        document.body.classList.remove('ams-modal-open');
        st.activeId = null;
      });
      d.addEventListener('cancel', (e) => { e.preventDefault(); close(root); });
    }

    if (st.target === 'finance') {
      const requestButton = document.getElementById('ams-finance-request-digital');
      if (window.AMS?.financeUnknown && requestButton) {
        requestButton.disabled = true;
        requestButton.title = 'Finance integration status could not be verified. Retry.';
      }
      requestButton?.addEventListener('click', () => {
        if (window.AMS?.financeUnknown) {
          api.toast('Finance integration status could not be verified. Retry.', true);
          return;
        }
        openDigitalDialog();
        api.icons();
      });
      document.querySelectorAll('[data-finance-digital-close]').forEach((b) => b.addEventListener('click', closeDigitalDialog));
      const form = document.getElementById('ams-finance-digital-form');
      form?.addEventListener('submit', (e) => {
        e.preventDefault();
        submitDigitalFinance(root, api);
      });
      const digDialog = document.getElementById('ams-finance-digital-dialog');
      digDialog?.addEventListener('cancel', (e) => { e.preventDefault(); closeDigitalDialog(); });

    }

    try {
      await load(root, api);
    } catch (e) {
      api.toast(e.message || 'Unable to load request tracker.', true);
      const tb = qs(root, '[data-track-rows]');
      if (tb) tb.innerHTML = emptyRow('Unable to load requests', 'ERP did not return routed requests. Check connectivity and try Refresh.');
    }
  }

  window.AMSRequestTracking={init};
})();
