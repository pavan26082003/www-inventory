<?php
$vcAuth = isset($finance_auth_query) ? (string) $finance_auth_query : '';
if ($vcAuth === '' && !empty($_GET['user_id'])) {
    $vcAuth = http_build_query(array(
        'user_id' => (int) ($_GET['user_id'] ?? 0),
        'appuser' => (string) ($_GET['appuser'] ?? ''),
        'company_id' => (int) ($_GET['company_id'] ?? 0),
    ));
}
$vcAuth = ltrim($vcAuth, '?');
$vcDeferLoad = !empty($defer_api_load);
?>
<div class="finance-page" id="vendorCreditsPage" data-module="vendor-credits">
  <style>
    #vendorCreditsPage .vc-muted{color:#64748b;font-size:.85rem}
    #vendorCreditsPage .vc-chip{display:inline-flex;align-items:center;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:650;background:#f1f5f9;color:#475569}
    #vendorCreditsPage .vc-chip.is-ok{background:#ecfdf5;color:#059669}
    #vendorCreditsPage .vc-chip.is-warn{background:#fff7ed;color:#c2410c}
    #vendorCreditsPage .vc-chip.is-bad{background:#fef2f2;color:#b91c1c}
    #vendorCreditsPage .vc-chip.is-done{background:#eff6ff;color:#2563eb}
    #vendorCreditsPage .vc-summary{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin:10px 0 14px}
    #vendorCreditsPage .vc-summary div{background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:10px 12px}
    #vendorCreditsPage .vc-summary small{display:block;color:#64748b;font-size:10px;font-weight:650;margin-bottom:4px}
    #vendorCreditsPage .vc-summary strong{display:block;font-size:14px;color:#0f172a}
    #vendorCreditsPage .vc-section-title{margin:14px 0 8px;font-size:12px;font-weight:700;color:#334155}
    #vendorCreditsPage .vc-alloc-table{width:100%;border-collapse:collapse;font-size:.88rem}
    #vendorCreditsPage .vc-alloc-table th,#vendorCreditsPage .vc-alloc-table td{padding:8px;border-bottom:1px solid #e2e8f0;text-align:left}
    #vendorCreditsPage .vc-alloc-table th{background:#f8fafc;color:#64748b;font-size:11px}
    #vendorCreditsPage .vc-form-row{display:flex;gap:10px;flex-wrap:wrap;margin-top:10px;align-items:flex-end}
    #vendorCreditsPage .vc-form-row label{font-size:.8rem;color:#475569}
    #vendorCreditsPage .vc-form-row input{display:block;margin-top:4px;padding:6px 8px;border:1px solid #e2e8f0;border-radius:6px;min-width:140px}
    #vendorCreditsPage .vc-btn{border:1px solid #e2e8f0;background:#fff;border-radius:6px;padding:6px 10px;cursor:pointer;font-size:.82rem}
    #vendorCreditsPage .vc-btn.primary{border:0;background:#5f27cd;color:#fff;padding:8px 12px}
    #vendorCreditsPage .vc-btn.success{border:0;background:#059669;color:#fff}
    #vendorCreditsPage .vc-net{margin-top:10px;padding:10px 12px;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;font-size:.85rem;color:#1e3a8a}
  </style>

  <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-wrap:wrap;gap:8px">
    <div>
      <h4 style="margin:0 0 4px">Vendor Credits</h4>
      <p class="vc-muted" style="margin:0">Allocate credits to future invoices. Invoice gross stays unchanged; only net payable is reduced.</p>
    </div>
    <button type="button" class="vc-btn" id="vcRefreshBtn">Refresh</button>
  </div>

  <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px">
    <label style="font-size:.8rem">Status
      <select id="vcStatusFilter" style="display:block;min-width:160px;margin-top:4px;padding:6px 8px;border:1px solid #e2e8f0;border-radius:6px">
        <option value="">All</option>
        <option value="pending_approval">Pending approval</option>
        <option value="approved">Approved</option>
        <option value="exhausted">Fully used</option>
        <option value="cancelled">Cancelled</option>
      </select>
    </label>
    <label style="font-size:.8rem">Vendor ID
      <input type="number" id="vcVendorFilter" placeholder="Optional" style="display:block;min-width:120px;margin-top:4px;padding:6px 8px;border:1px solid #e2e8f0;border-radius:6px">
    </label>
  </div>

  <div style="overflow:auto;border:1px solid #e2e8f0;border-radius:8px;margin-bottom:12px">
    <table style="width:100%;border-collapse:collapse;font-size:.9rem" id="vcTable">
      <thead>
        <tr style="background:#f8fafc">
          <th style="padding:8px;text-align:left">Credit #</th>
          <th style="padding:8px;text-align:left">Vendor</th>
          <th style="padding:8px;text-align:left">Total credit</th>
          <th style="padding:8px;text-align:left">Already used</th>
          <th style="padding:8px;text-align:left">Remaining</th>
          <th style="padding:8px;text-align:left">Status</th>
          <th style="padding:8px;text-align:left">From refund #</th>
          <th style="padding:8px;text-align:left">Actions</th>
        </tr>
      </thead>
      <tbody id="vcTableBody">
        <tr><td colspan="8" style="padding:20px;text-align:center;color:#64748b">Loading…</td></tr>
      </tbody>
    </table>
  </div>

  <div id="vcDetailCard" style="display:none;border:1px solid #e2e8f0;border-radius:8px;padding:14px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px">
      <div>
        <strong id="vcDetailTitle" style="display:block;font-size:15px">Credit detail</strong>
        <span id="vcDetailSubtitle" class="vc-muted"></span>
      </div>
      <button type="button" class="vc-btn" id="vcDetailClose">Close</button>
    </div>

    <div class="vc-summary" id="vcDetailSummary"></div>

    <div class="vc-section-title">Allocations to invoices</div>
    <div id="vcAllocationsWrap" style="overflow:auto;border:1px solid #e2e8f0;border-radius:8px">
      <table class="vc-alloc-table">
        <thead>
          <tr>
            <th>Invoice</th>
            <th>Amount applied</th>
            <th>Status</th>
            <th>Voucher</th>
          </tr>
        </thead>
        <tbody id="vcAllocationsBody">
          <tr><td colspan="4" class="vc-muted" style="padding:12px;text-align:center">No allocations yet.</td></tr>
        </tbody>
      </table>
    </div>

    <div class="vc-section-title">Apply this credit to an invoice</div>
    <p class="vc-muted" style="margin:0 0 6px">Enter the purchase invoice ID and how much of the remaining credit to use. Invoice total (gross) will not change.</p>
    <div class="vc-form-row">
      <label>Purchase invoice ID
        <input type="number" id="vcAllocInvoiceId" placeholder="e.g. 33" min="1">
      </label>
      <label>Amount to apply (₹)
        <input type="number" step="0.01" min="0.01" id="vcAllocAmount">
      </label>
      <button type="button" class="vc-btn primary" id="vcAllocBtn">Allocate to invoice</button>
    </div>
    <div id="vcNetPayment" class="vc-net" style="display:none"></div>
  </div>
</div>

<script>
(function () {
  var bakedAuth = <?= json_encode($vcAuth); ?>;
  var deferLoad = <?= $vcDeferLoad ? 'true' : 'false'; ?>;
  function resolveAuth() {
    var authQ = String(bakedAuth || '').replace(/^\?/, '');
    if (!authQ && typeof window.financeAuthQuery === 'string') {
      authQ = String(window.financeAuthQuery || '').replace(/^\?/, '');
    }
    if (!authQ) {
      try {
        var loc = new URLSearchParams(window.location.search || '');
        var parts = [];
        ['user_id', 'appuser', 'company_id', 'brand_id'].forEach(function (k) {
          if (loc.get(k)) parts.push(k + '=' + encodeURIComponent(loc.get(k)));
        });
        authQ = parts.join('&');
      } catch (e) {}
    }
    return authQ;
  }
  var base = (typeof site_url === 'function') ? site_url('') : (window.location.origin + '/index.php/');
  var selectedCreditId = 0;

  function withAuth(url) {
    var authQ = resolveAuth();
    if (!authQ) return url;
    return url + (url.indexOf('?') >= 0 ? '&' : '?') + authQ;
  }

  function api(path, opts) {
    opts = opts || {};
    var url = withAuth(base.replace(/\/$/, '') + '/' + path.replace(/^\//, ''));
    return fetch(url, {
      method: opts.method || 'GET',
      headers: Object.assign({ 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, opts.body ? { 'Content-Type': 'application/json' } : {}),
      body: opts.body ? JSON.stringify(opts.body) : undefined,
      credentials: 'same-origin'
    }).then(function (r) {
      return r.text().then(function (t) {
        try { return JSON.parse(t); }
        catch (e) { throw new Error('Server returned non-JSON (HTTP ' + r.status + '). Re-open Finance from the main launcher and try Refresh.'); }
      });
    });
  }

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c];
    });
  }

  function money(v) {
    return '₹' + Number(v || 0).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  function statusLabel(status) {
    var map = {
      pending_approval: 'Pending approval',
      approved: 'Approved — ready to use',
      exhausted: 'Fully used',
      cancelled: 'Cancelled'
    };
    return map[String(status || '').toLowerCase()] || String(status || '—');
  }

  function statusChip(status) {
    var s = String(status || '').toLowerCase();
    var cls = 'vc-chip';
    if (s === 'approved') cls += ' is-ok';
    else if (s === 'pending_approval') cls += ' is-warn';
    else if (s === 'cancelled') cls += ' is-bad';
    else if (s === 'exhausted') cls += ' is-done';
    return '<span class="' + cls + '">' + esc(statusLabel(s)) + '</span>';
  }

  function toast(message, type) {
    if (window.FinERP && typeof window.FinERP.showToast === 'function') {
      window.FinERP.showToast(message, type || 'info');
      return;
    }
    var host = document.getElementById('financeSoftToastHost');
    if (!host) {
      host = document.createElement('div');
      host.id = 'financeSoftToastHost';
      host.className = 'finance-toast-host';
      document.body.appendChild(host);
    }
    var el = document.createElement('div');
    el.className = 'finance-toast' + ((type === 'error' || type === 'danger') ? ' finance-toast-danger' : (type === 'success' ? ' finance-toast-success' : ''));
    el.textContent = String(message || '');
    host.appendChild(el);
    setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 2800);
  }

  function allocStatusLabel(status) {
    var s = String(status || '').toLowerCase();
    if (s === 'applied') return 'Applied';
    if (s === 'reversed') return 'Reversed';
    return status || '—';
  }

  function loadCredits() {
    var status = document.getElementById('vcStatusFilter').value;
    var vendorId = document.getElementById('vcVendorFilter').value;
    var extra = [];
    if (status) extra.push('status=' + encodeURIComponent(status));
    if (vendorId) extra.push('vendor_id=' + encodeURIComponent(vendorId));
    var path = 'finance/vendor-credits' + (extra.length ? ('?' + extra.join('&')) : '');
    api(path).then(function (res) {
      var items = (res.data && res.data.items) ? res.data.items : (res.items || []);
      var tbody = document.getElementById('vcTableBody');
      if (!items.length) {
        tbody.innerHTML = '<tr><td colspan="8" style="padding:20px;text-align:center;color:#64748b">No vendor credits yet.</td></tr>';
        return;
      }
      tbody.innerHTML = items.map(function (c) {
        var bal = Number(c.balance_amount != null ? c.balance_amount : (Number(c.total_amount || 0) - Number(c.allocated_amount || 0)));
        return '<tr>' +
          '<td style="padding:8px">' + esc(c.credit_no || ('#' + c.id)) + '</td>' +
          '<td style="padding:8px">' + esc(c.vendor_name || ('Vendor #' + (c.vendor_id || '—'))) + '</td>' +
          '<td style="padding:8px">' + money(c.total_amount) + '</td>' +
          '<td style="padding:8px">' + money(c.allocated_amount) + '</td>' +
          '<td style="padding:8px"><strong>' + money(bal) + '</strong></td>' +
          '<td style="padding:8px">' + statusChip(c.status) + '</td>' +
          '<td style="padding:8px">' + (c.source_refund_id ? ('#' + esc(c.source_refund_id)) : '—') + '</td>' +
          '<td style="padding:8px;white-space:nowrap">' +
            '<button type="button" class="vc-btn" data-act="view" data-id="' + c.id + '" style="margin-right:4px">View</button>' +
            (c.status === 'pending_approval' ? '<button type="button" class="vc-btn success" data-act="approve" data-id="' + c.id + '">Approve</button>' : '') +
          '</td></tr>';
      }).join('');
    }).catch(function (e) {
      document.getElementById('vcTableBody').innerHTML = '<tr><td colspan="8" style="padding:20px;text-align:center;color:#b91c1c">' + esc(e.message) + '</td></tr>';
    });
  }

  function renderDetail(data) {
    var credit = data.credit || {};
    var allocations = Array.isArray(data.allocations) ? data.allocations : [];
    var bal = Number(credit.balance_amount != null ? credit.balance_amount : (Number(credit.total_amount || 0) - Number(credit.allocated_amount || 0)));
    var creditNo = credit.credit_no || ('#' + (credit.id || selectedCreditId));

    document.getElementById('vcDetailTitle').textContent = 'Credit ' + creditNo;
    document.getElementById('vcDetailSubtitle').textContent =
      (credit.vendor_name ? credit.vendor_name : (credit.vendor_id ? ('Vendor #' + credit.vendor_id) : 'Vendor credit')) +
      ' · Invoice gross is never reduced';

    document.getElementById('vcDetailSummary').innerHTML =
      '<div><small>Status</small><strong>' + statusChip(credit.status) + '</strong></div>' +
      '<div><small>Total credit</small><strong>' + esc(money(credit.total_amount)) + '</strong></div>' +
      '<div><small>Already used</small><strong>' + esc(money(credit.allocated_amount)) + '</strong></div>' +
      '<div><small>Remaining to use</small><strong>' + esc(money(bal)) + '</strong></div>' +
      '<div><small>Currency</small><strong>' + esc(credit.currency_code || 'INR') + '</strong></div>' +
      '<div><small>From refund</small><strong>' + (credit.source_refund_id ? ('#' + esc(credit.source_refund_id)) : '—') + '</strong></div>';

    var body = document.getElementById('vcAllocationsBody');
    if (!allocations.length) {
      body.innerHTML = '<tr><td colspan="4" class="vc-muted" style="padding:12px;text-align:center">No invoices have used this credit yet.</td></tr>';
    } else {
      body.innerHTML = allocations.map(function (a) {
        return '<tr>' +
          '<td>' + esc(a.invoice_number || ('Invoice #' + a.invoice_id)) + '</td>' +
          '<td>' + money(a.allocated_amount) + '</td>' +
          '<td>' + esc(allocStatusLabel(a.status)) + '</td>' +
          '<td>' + esc(a.voucher_no || '—') + '</td>' +
          '</tr>';
      }).join('');
    }

    document.getElementById('vcAllocAmount').value = bal > 0 ? bal.toFixed(2) : '';
    document.getElementById('vcNetPayment').style.display = 'none';
    document.getElementById('vcNetPayment').textContent = '';
  }

  function showCredit(id) {
    selectedCreditId = id;
    api('finance/vendor-credits/' + id).then(function (res) {
      if (!res.success && !(res.data && res.data.credit)) {
        throw new Error(res.message || 'Unable to load credit.');
      }
      var data = res.data || res;
      document.getElementById('vcDetailCard').style.display = '';
      renderDetail(data);
    }).catch(function (e) {
      toast(e.message || 'Unable to load credit detail.', 'error');
    });
  }

  document.getElementById('vcTableBody').addEventListener('click', function (ev) {
    var btn = ev.target.closest('button[data-act]');
    if (!btn) return;
    var id = Number(btn.getAttribute('data-id'));
    var act = btn.getAttribute('data-act');
    if (act === 'view') showCredit(id);
    if (act === 'approve') {
      if (!confirm('Approve this vendor credit so it can be applied to invoices?')) return;
      api('finance/vendor-credits/' + id + '/approve', { method: 'POST', body: {} }).then(function (res) {
        toast(res.message || (res.data && res.data.message) || 'Credit approved.', 'success');
        loadCredits();
        if (selectedCreditId === id) showCredit(id);
      }).catch(function (e) {
        toast(e.message || 'Approve failed.', 'error');
      });
    }
  });

  document.getElementById('vcAllocBtn').addEventListener('click', function () {
    if (!selectedCreditId) return;
    var invoiceId = Number(document.getElementById('vcAllocInvoiceId').value || 0);
    var amount = Number(document.getElementById('vcAllocAmount').value || 0);
    if (invoiceId <= 0) {
      toast('Enter a valid purchase invoice ID.', 'error');
      return;
    }
    if (amount <= 0) {
      toast('Enter an amount greater than zero.', 'error');
      return;
    }
    api('finance/vendor-credits/' + selectedCreditId + '/allocate', {
      method: 'POST',
      body: { invoice_id: invoiceId, amount: amount }
    }).then(function (res) {
      if (!(res.success || (res.data && res.data.success))) {
        throw new Error(res.message || (res.data && res.data.message) || 'Allocation failed.');
      }
      toast(res.message || 'Credit applied to invoice.', 'success');
      showCredit(selectedCreditId);
      loadCredits();
      api('finance/ap-invoices/' + invoiceId + '/net-payment').then(function (np) {
        var d = np.data || np;
        var box = document.getElementById('vcNetPayment');
        box.style.display = '';
        box.innerHTML =
          '<strong>Invoice net payable</strong><br>' +
          esc(d.invoice_number || ('Invoice #' + invoiceId)) +
          ': Gross ' + money(d.gross_amount) +
          ' − Credits applied ' + money(d.credit_note_adjusted) +
          ' = <strong>Net to pay ' + money(d.net_payable) + '</strong>';
      }).catch(function () {});
    }).catch(function (e) {
      toast(e.message || 'Allocation failed.', 'error');
    });
  });

  document.getElementById('vcRefreshBtn').addEventListener('click', loadCredits);
  document.getElementById('vcStatusFilter').addEventListener('change', loadCredits);
  document.getElementById('vcDetailClose').addEventListener('click', function () {
    document.getElementById('vcDetailCard').style.display = 'none';
  });
  document.addEventListener('finance:reload-vendor-credits', loadCredits);

  if (!deferLoad) {
    loadCredits();
  } else {
    document.getElementById('vcTableBody').innerHTML = '<tr><td colspan="8" style="padding:20px;text-align:center;color:#64748b">Open this panel to load credits.</td></tr>';
  }
})();
</script>
