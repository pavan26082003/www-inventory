<?php
/**
 * Finance Requests Page
 * Central request center with Internal Requests, External / Bank Requests and Posting Requests tabs.
 * PHP 7.4.33 compatible.
 */

$endpoints = isset($endpoints) && is_array($endpoints) ? $endpoints : array();

if (!function_exists('fin_req_e')) {
    function fin_req_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$defaultEndpoints = array(
    'data' => site_url('finance/requests/data'),
    'show' => site_url('finance/requests/show'),
    'save' => site_url('finance/requests/save'),
    'incoming' => site_url('finance/requests/incoming'),
    'status' => site_url('finance/requests/status'),
    'notifications' => site_url('finance/requests/notifications'),
    'dismiss' => site_url('finance/requests/notifications/dismiss'),
    'postingStatus' => site_url('finance/requests/posting/status'),
    'postingList' => site_url('finance/requests/posting/list'),
    'postingShow' => site_url('finance/requests/posting/show'),
    'postingApprove' => site_url('finance/requests/posting/approve'),
    'postingReject' => site_url('finance/requests/posting/reject'),
    'postingPost' => site_url('finance/requests/posting/post'),
    'postingApprovePost' => site_url('finance/requests/posting/approve-and-post'),
    'bankCreateFromPosting' => site_url('finance/bank-payments/create-from-posting'),
    'bankCreateFromFinanceRequest' => site_url('finance/bank-payments/create-from-request')
);

$endpoints = array_merge($defaultEndpoints, $endpoints);
?>

<section class="finance-page fincore-req-page fin-requests-page"
    data-finance-requests-root
    data-endpoints='<?= fin_req_e(json_encode($endpoints)); ?>'>

    <style>
        .fincore-req-page {
            --req-card: var(--erp-surface, #ffffff);
            --req-soft: var(--erp-surface-soft, #f8fafc);
            --req-text: var(--erp-text, #162033);
            --req-muted: var(--erp-muted, #6b7280);
            --req-line: var(--erp-line, #e5eaf2);
            --req-blue: var(--erp-primary, #2563eb);
            --req-blue-soft: var(--erp-primary-soft, #eff6ff);
            --req-green: var(--erp-success, #059669);
            --req-orange: var(--erp-warning, #d97706);
            --req-red: var(--erp-danger, #dc2626);
            --req-purple: #7c3aed;
            width: 100%;
            min-width: 0;
            color: var(--req-text);
        }
        .fincore-req-page *, .fincore-req-page *::before, .fincore-req-page *::after { box-sizing: border-box; }
        .fincore-req-page button, .fincore-req-page input, .fincore-req-page select, .fincore-req-page textarea { font: inherit; }
        .fincore-req-page button { cursor: pointer; }

        .req-card { background: var(--req-card); border: 1px solid var(--req-line); border-radius: 22px; box-shadow: 0 10px 28px rgba(15, 23, 42, 0.055); }
        .req-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; margin-bottom: 12px; padding: 20px 22px; background: var(--req-card); border: 1px solid var(--req-line); border-radius: var(--erp-radius-md, 14px); box-shadow: var(--erp-shadow-sm, 0 1px 2px rgba(15,23,42,.05)); }
        .req-head h1 { margin: 0 0 4px; font-size: 26px; line-height: 1.1; font-weight: 600; letter-spacing: -0.01em; color: var(--req-text); }
        .req-head p { margin: 0; font-size: 13.5px; color: var(--req-muted); }
        .req-top-actions { display: flex; align-items: center; justify-content: flex-end; gap: 8px; flex-wrap: wrap; }

        .req-btn, .req-primary-btn, .req-icon-btn {
            border: 1px solid var(--req-line); background: #fff; color: var(--req-text);
            border-radius: 11px; min-height: 36px; padding: 8px 11px; font-size: 11px; font-weight: 650;
            display: inline-flex; align-items: center; justify-content: center; gap: 7px; white-space: nowrap; transition: .18s ease;
        }
        .req-btn:hover { background: var(--req-blue-soft); border-color: rgba(37, 99, 235, .35); color: var(--req-blue); }
        .req-primary-btn { background: var(--req-blue); border-color: var(--req-blue); color: #fff; box-shadow: 0 10px 22px rgba(37, 99, 235, .20); }
        .req-primary-btn:hover { transform: translateY(-1px); }
        .req-btn svg, .req-primary-btn svg { width: 15px; height: 15px; }

        .req-filters {
            display: grid; grid-template-columns: minmax(250px, 1.35fr) repeat(3, minmax(130px, .7fr));
            gap: 8px; align-items: center; margin-bottom: 12px; padding: 10px;
            background: linear-gradient(180deg, #ffffff 0%, #f8fbff 100%);
        }
        .req-search, .req-select, .req-control {
            width: 100%; min-height: 36px; border: 1px solid var(--req-line); border-radius: 11px;
            background: #fff; color: var(--req-text); outline: none; padding: 8px 10px; font-size: 11px; font-weight: 600;
        }
        .req-search-wrap { position: relative; }
        .req-search-wrap i { position: absolute; left: 10px; top: 50%; width: 15px; height: 15px; transform: translateY(-50%); color: var(--req-muted); }
        .req-search-wrap .req-search { padding-left: 32px; }

        .req-main-panel { min-width: 0; overflow: hidden; margin-bottom: 12px; }
        .req-panel-head { padding: 12px 14px 0; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 10px; }
        .req-section-title strong { display: block; color: #061329; font-size: 13px; font-weight: 650; }
        .req-section-title span { display: block; margin-top: 3px; color: var(--req-muted); font-size: 11px; font-weight: 550; line-height: 1.3; }
        .req-tabs { display: flex; gap: 7px; padding: 12px 14px 0; overflow-x: auto; scrollbar-width: thin; }
        .req-tab {
            flex: 0 0 auto; border: 1px solid var(--req-line); background: #fff; color: #334155;
            border-radius: 999px; padding: 8px 11px; font-size: 10.5px; font-weight: 650; white-space: nowrap; transition: .18s ease;
        }
        .req-tab:hover, .req-tab.is-active { background: var(--req-blue-soft); border-color: rgba(37, 99, 235, .35); color: var(--req-blue); }

        .req-table-wrap { width: 100%; overflow-x: auto; padding: 12px 14px 0; }
        .req-table { width: 100%; min-width: 1080px; border-collapse: separate; border-spacing: 0; }
        .req-table th, .req-table td { border-bottom: 1px solid var(--req-line); padding: 11px 9px; text-align: left; font-size: 12px; font-weight: 550; white-space: nowrap; vertical-align: middle; }
        .req-table th { position: sticky; top: 0; z-index: 1; color: #475569; background: var(--req-soft); font-weight: 650; text-transform: uppercase; letter-spacing: .04em; font-size: 10.5px; }
        .req-table tbody tr:hover td { background: rgba(37, 99, 235, .03); }
        .req-table .req-table-num { text-align: right; font-variant-numeric: tabular-nums; font-weight: 650; }

        .req-pagination { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 14px 14px; color: var(--req-muted); font-size: 11px; font-weight: 600; }
        .req-empty { padding: 28px 16px; text-align: center; color: var(--req-muted); font-size: 12px; font-weight: 600; }

        .req-badge { display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; padding: 4px 9px; font-size: 10.5px; font-weight: 650; background: var(--req-blue-soft); color: var(--req-blue); border: 0; }
        .req-badge.is-green { background: #ecfdf5; color: var(--req-green); }
        .req-badge.is-orange { background: #fff7ed; color: var(--req-orange); }
        .req-badge.is-red { background: #fef2f2; color: var(--req-red); }
        .req-badge.is-purple { background: rgba(124, 58, 237, .10); color: var(--req-purple); }
        .req-badge.is-muted { background: #f1f5f9; color: #64748b; }

        .req-mini-btn { border: 1px solid var(--req-line); background: #fff; color: var(--req-text); border-radius: 10px; min-height: 30px; padding: 0 9px; font-size: 11px; font-weight: 650; display: inline-flex; align-items: center; gap: 5px; }
        .req-mini-btn:hover { background: var(--req-blue-soft); color: var(--req-blue); }
        .req-mini-btn.success { color: var(--req-green); background: rgba(22, 163, 74, .08); }
        .req-mini-btn.danger { color: var(--req-red); background: rgba(220, 38, 38, .08); }
        .req-mini-btn.bank { color: var(--req-purple); background: rgba(124, 58, 237, .08); }
        .req-row-actions { display: inline-flex; align-items: center; gap: 6px; flex-wrap: wrap; }
        .req-main-title { font-weight: 650; margin-bottom: 2px; color: #061329; }
        .req-muted { color: var(--req-muted); font-size: 11px; }

        .req-drawer { position: fixed; inset: 0; z-index: 1500; display: none; justify-content: flex-end; background: rgba(15, 23, 42, .34); backdrop-filter: blur(3px); padding: 16px; }
        .req-drawer.is-open { display: flex; }
        .req-drawer-panel { width: min(720px, 100%); background: var(--req-card); border: 1px solid var(--req-line); border-radius: 22px; box-shadow: 0 24px 80px rgba(15, 23, 42, .22); overflow: auto; max-height: calc(100vh - 32px); }
        .req-drawer-head { padding: 18px; border-bottom: 1px solid var(--req-line); display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .req-drawer-head h2 { margin: 0; font-size: 20px; font-weight: 650; }
        .req-form-grid { padding: 18px; display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 14px; }
        .req-field { display: grid; gap: 7px; }
        .req-field label { color: var(--req-muted); font-size: 12px; font-weight: 650; }
        .req-field-full { grid-column: 1 / -1; }
        .req-form-actions { padding: 0 18px 18px; display: flex; justify-content: flex-end; gap: 10px; }
        .req-scope-help { grid-column: 1 / -1; padding: 12px; border: 1px dashed rgba(37, 99, 235, .25); border-radius: 14px; background: var(--req-blue-soft); color: var(--req-muted); font-size: 12px; line-height: 1.45; }
        textarea.req-control { min-height: 92px; padding-top: 11px; resize: vertical; }

        @media (max-width: 1320px) { }
        @media (max-width: 1080px) { .req-filters { grid-template-columns: repeat(2, minmax(0, 1fr)); } .req-search-wrap { grid-column: 1 / -1; } }
        @media (max-width: 760px) {
            .req-head { flex-direction: column; align-items: stretch; }
            .req-top-actions { justify-content: flex-start; }
            .req-filters, .req-form-grid { grid-template-columns: 1fr; }
            .req-pagination { flex-direction: column; align-items: flex-start; }
            .req-drawer { justify-content: center; padding: 10px; }
        }
    </style>

    <div class="req-head">
        <div class="req-title">
            <span class="req-eyebrow">Administration workspace</span>
            <h1>Finance Requests</h1>
            <p>Review staff and module requests, record decisions, and continue fulfillment from a single operational queue.</p>
        </div>
        <div class="req-top-actions">
            <button type="button" class="req-btn" data-fr-open-page="banking-cash" title="Open Banking & Cash payment queue">
                <i data-lucide="landmark"></i> Bank Queue
            </button>
            <button type="button" class="req-btn" data-fr-refresh>
                <i data-lucide="refresh-cw"></i> Refresh
            </button>
            <button type="button" class="req-primary-btn" data-fr-open-create>
                <i data-lucide="plus"></i> New request
            </button>
        </div>
    </div>

    <div class="dash-kpi-row req-kpi-row" data-fr-kpis></div>

    <div class="req-filters req-card">
        <label class="req-search-wrap" aria-label="Search finance requests">
            <i data-lucide="search"></i>
            <input type="search" class="req-search" placeholder="Search request code, title, reference, status..." data-fr-search>
        </label>
        <select class="req-select" data-fr-period-filter>
            <option value="all">All Periods</option>
            <option value="today">Today</option>
            <option value="week">This Week</option>
            <option value="month">This Month</option>
            <option value="year">This Year</option>
        </select>
        <select class="req-select" data-fr-status-filter>
            <option value="all">All Status</option>
            <option value="pending">Pending</option>
            <option value="in_review">In Review</option>
            <option value="approved">Approved</option>
            <option value="rejected">Rejected</option>
            <option value="completed">Completed / Sent</option>
        </select>
        <select class="req-select" data-fr-source-filter>
            <option value="all">All Sources</option>
            <option value="hrms">HRMS</option>
            <option value="procurement">Procurement</option>
            <option value="inventory">Inventory</option>
            <option value="sales_crm">Sales & CRM</option>
            <option value="asset_management">Asset Management</option>
            <option value="tax_management">Tax Management</option>
            <option value="banking">Banking</option>
            <option value="finance">Finance</option>
            <option value="manual">Manual</option>
        </select>
    </div>

    <article class="req-card req-main-panel">
        <div class="req-panel-head">
            <div class="req-section-title">
                <strong data-fr-table-title>All Finance Requests</strong>
                <span data-fr-table-subtitle>Finance-targeted requests from HRMS, Procurement, Inventory and internal Finance workflows.</span>
            </div>
            <div class="req-top-actions" style="margin:0;">
                <button type="button" class="req-btn" data-fr-refresh><i data-lucide="refresh-cw"></i> Refresh</button>
            </div>
        </div>

        <div class="req-tabs" aria-label="Finance request type tabs">
            <button type="button" class="req-tab is-active" data-fr-scope-tab="posting">Integration Inbox</button>
            <button type="button" class="req-tab" data-fr-scope-tab="internal">Approval Requests</button>
            <button type="button" class="req-tab" data-fr-scope-tab="external">Payment / Bank Requests</button>
            <button type="button" class="req-tab" data-fr-scope-tab="all">All Requests</button>
        </div>

        <div class="req-table-wrap">
            <table class="req-table">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Tab</th>
                        <th>Source</th>
                        <th>Type</th>
                        <th>Amount</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Bank</th>
                        <th>Reference</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody data-fr-rows>
                    <tr><td colspan="11"><div class="req-empty">Loading finance requests...</div></td></tr>
                </tbody>
            </table>
        </div>

        <div class="req-pagination" data-fr-pagination>
            <span data-fr-count>Loading...</span>
            <span>Page 1 of 1</span>
        </div>
    </article>

    <div class="req-drawer" data-fr-review-drawer>
        <div class="req-drawer-panel">
            <div class="req-drawer-head">
                <div>
                    <span class="req-eyebrow">Finance request</span>
                    <h2 data-fr-review-title>Request Review</h2>
                    <p class="req-muted" data-fr-review-subtitle>What this request is about</p>
                </div>
                <button type="button" class="req-btn" data-fr-close-review aria-label="Close">
                    <i data-lucide="x"></i>
                </button>
            </div>
            <div data-fr-review-body>
                <div class="req-empty">Loading request details...</div>
            </div>
            <div data-fr-review-actions></div>
        </div>
    </div>

    <div class="req-drawer" data-fr-drawer>
        <div class="req-drawer-panel">
            <div class="req-drawer-head">
                <div>
                    <span class="req-eyebrow">New request</span>
                    <h2>Create Finance Request</h2>
                    <p class="req-muted">Pick a request type. Approval types stay inside Finance; payment types show payee details and can move to Banking after voucher posting.</p>
                </div>
                <button type="button" class="req-btn" data-fr-close-create>
                    <i data-lucide="x"></i>
                </button>
            </div>

            <form data-fr-form>
                <div class="req-form-grid">
                    <div class="req-field">
                        <label>Request Purpose</label>
                        <select class="req-control" name="request_scope" data-fr-form-scope>
                            <option value="internal">Approval only</option>
                            <option value="external">Payment / Bank</option>
                        </select>
                    </div>

                    <div class="req-field">
                        <label>Source Module</label>
                        <select class="req-control" name="source_module">
                            <option value="finance">Finance</option>
                            <option value="hrms">HRMS</option>
                            <option value="procurement">Procurement</option>
                            <option value="inventory">Inventory</option>
                            <option value="sales_crm">Sales & CRM</option>
                            <option value="asset_management">Asset Management</option>
                            <option value="tax_management">Tax Management</option>
                            <option value="banking">Banking</option>
                            <option value="manual">Manual</option>
                        </select>
                    </div>

                    <div class="req-field req-field-full req-scope-help" data-fr-scope-help>
                        Approval-only requests stay inside Finance. Payment requests collect payee details and can be queued to Banking after the voucher is posted.
                    </div>

                    <div class="req-field">
                        <label>Request Type</label>
                        <select class="req-control" name="request_type" data-fr-type-select>
                            <option value="budget_approval">Budget Approval</option>
                            <option value="invoice_approval">Invoice Approval</option>
                            <option value="stock_write_off">Stock Write-off</option>
                            <option value="ledger_adjustment">Ledger Adjustment</option>
                            <option value="credit_note_approval">Credit Note Approval</option>
                            <option value="discount_approval">Discount Approval</option>
                            <option value="general">General</option>
                        </select>
                    </div>

                    <div class="req-field">
                        <label>Priority</label>
                        <select class="req-control" name="priority">
                            <option value="normal">Normal</option>
                            <option value="low">Low</option>
                            <option value="high">High</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>

                    <div class="req-field req-field-full">
                        <label>Title</label>
                        <input class="req-control" name="title" required placeholder="Example: Vendor payment required for approved RFQ">
                    </div>

                    <div class="req-field" data-fr-approval-field>
                        <label>Approval Focus</label>
                        <input class="req-control" name="approval_focus" placeholder="What needs approval or verification?">
                    </div>

                    <div class="req-field">
                        <label>Amount</label>
                        <input class="req-control" name="amount" type="number" step="0.01" min="0" placeholder="0.00" data-fr-amount-input>
                    </div>

                    <div class="req-field">
                        <label>Due Date</label>
                        <input class="req-control" name="due_date" type="date">
                    </div>

                    <div class="req-field" data-fr-payment-field>
                        <label>Beneficiary / Payee</label>
                        <input class="req-control" name="beneficiary_name" placeholder="Vendor / Employee / Tax department" data-fr-payee-input>
                    </div>

                    <div class="req-field" data-fr-payment-field>
                        <label>Payment Account / Bank Ref</label>
                        <input class="req-control" name="bank_account_ref" placeholder="HDFC Current Account / UPI / Bank ref">
                    </div>

                    <div class="req-field" data-fr-payment-field>
                        <label>Payment Mode</label>
                        <select class="req-control" name="payment_mode">
                            <option value="">Select mode</option>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="upi">UPI</option>
                            <option value="cheque">Cheque</option>
                            <option value="cash">Cash</option>
                            <option value="neft_rtgs">NEFT / RTGS</option>
                        </select>
                    </div>

                    <div class="req-field">
                        <label>Reference Type</label>
                        <input class="req-control" name="reference_type" placeholder="purchase_request / payroll_run / tax_period">
                    </div>

                    <div class="req-field">
                        <label>Reference ID</label>
                        <input class="req-control" name="reference_id" placeholder="PR-1001">
                    </div>

                    <div class="req-field req-field-full">
                        <label>Description</label>
                        <textarea class="req-control" name="description" placeholder="Explain what finance should review, approve or send to bank..." data-fr-description-input></textarea>
                    </div>
                </div>

                <div class="req-form-actions">
                    <button type="button" class="req-btn" data-fr-close-create>Cancel</button>
                    <button type="submit" class="req-primary-btn">
                        <i data-lucide="send"></i>
                        Submit Request
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            'use strict';

            var root = document.querySelector('[data-finance-requests-root]');
            if (!root) { return; }

            var endpoints = {};
            var state = {
                scope: 'posting',
                status: 'all',
                lifecycle: '',
                source: 'all', period: 'all',
                search: ''
            };
            try {
                var params = new URLSearchParams(window.location.search);
                var view = String(params.get('view') || '').toLowerCase();
                var life = String(params.get('lifecycle') || '').toLowerCase();
                if (view === 'inbox' || view === 'requests' || view === 'failed' || view === 'draft' || view === 'posted' || view === 'retry') {
                    state.scope = 'posting';
                }
                if (life) { state.lifecycle = life; }
                if (view === 'failed') { state.lifecycle = 'failed'; }
                if (view === 'draft') { state.lifecycle = 'draft_voucher_created'; }
                if (view === 'posted') { state.lifecycle = 'posted'; }
                if (view === 'retry') { state.lifecycle = 'retry_required'; }
            } catch (e) {}

            var internalTypes = [
                ['budget_approval', 'Budget Approval'],
                ['invoice_approval', 'Invoice Approval'],
                ['stock_write_off', 'Stock Write-off'],
                ['ledger_adjustment', 'Ledger Adjustment'],
                ['credit_note_approval', 'Credit Note Approval'],
                ['discount_approval', 'Discount Approval'],
                ['journal_approval', 'Journal Approval'],
                ['general', 'General']
            ];

            var externalTypes = [
                ['bank_payment', 'Bank Payment'],
                ['vendor_payment', 'Vendor Payment'],
                ['payroll_payment', 'Payroll Payment'],
                ['tax_payment', 'Tax Payment'],
                ['customer_refund', 'Customer Refund'],
                ['asset_purchase_payment', 'Asset Purchase Payment'],
                ['employee_reimbursement', 'Employee Reimbursement'],
                ['loan_emi_payment', 'Loan / EMI Payment'],
                ['fund_transfer', 'Fund Transfer']
            ];

            var paymentTypeKeys = externalTypes.map(function (item) { return item[0]; });

            function isPaymentRequestType(type) {
                return paymentTypeKeys.indexOf(String(type || '').toLowerCase()) >= 0;
            }

            try { endpoints = JSON.parse(root.getAttribute('data-endpoints') || '{}'); } catch (error) { endpoints = {}; }

            function qs(selector) { return root.querySelector(selector); }
            function qsa(selector) { return Array.prototype.slice.call(root.querySelectorAll(selector)); }

            function esc(value) {
                return String(value === null || value === undefined ? '' : value)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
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

            function refreshIcons() {
                if (window.FinERP && typeof window.FinERP.refreshIcons === 'function') {
                    window.FinERP.refreshIcons();
                    return;
                }
                if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            function money(value) {
                if (window.FinERP && typeof FinERP.formatMoney === 'function') {
                    return FinERP.formatMoney(value);
                }
                var number = parseFloat(value || 0);
                if (!isFinite(number)) { number = 0; }
                return '₹' + number.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function statusLabel(status) { return String(status || 'pending').replace(/_/g, ' '); }
            function sourceLabel(source) {
                var key = String(source || 'finance').toLowerCase();
                if (key === 'asset_management' || key === 'assets' || key === 'ams') return 'Asset Management';
                return key.replace(/_/g, ' ');
            }

            function api(url, options) {
                options = options || {};
                options.credentials = 'same-origin';
                options.headers = options.headers || {};
                options.headers['X-Requested-With'] = 'XMLHttpRequest';
                options.headers['Accept'] = 'application/json';
                if (options.body && !options.headers['Content-Type']) { options.headers['Content-Type'] = 'application/json'; }

                return fetch(url, options).then(function (response) {
                    return response.text().then(function (text) {
                        var json = null;
                        var raw = String(text || '').trim();
                        if (raw) {
                            try {
                                json = JSON.parse(raw);
                            } catch (parseErr) {
                                throw new Error(response.ok
                                    ? 'Server returned an invalid response.'
                                    : ('Request failed (' + response.status + ').'));
                            }
                        } else {
                            json = {};
                        }
                        if (!response.ok || !(json.status || json.success)) {
                            throw new Error((json && json.message) || ('Request failed' + (response.status ? ' (' + response.status + ')' : '') + '.'));
                        }
                        return json;
                    });
                });
            }

            function canPerm(moduleKey, actionKey) {
                if (window.FinCorePermissions && typeof window.FinCorePermissions.can === 'function') {
                    return window.FinCorePermissions.can(moduleKey, actionKey);
                }
                return true;
            }

            function applyPermissionUi() {
                var createBtn = root.querySelector('[data-fr-open-create]');
                if (createBtn) {
                    createBtn.hidden = !canPerm('requests', 'create');
                }
            }

            function buildDataUrl() {
                var params = new URLSearchParams();
                params.set('scope', state.scope);
                params.set('status', state.status);
                params.set('source', state.source);
                params.set('period', state.period);
                params.set('search', state.search);
                return endpoints.data + '?' + params.toString();
            }

            function buildPostingUrl() {
                var params = new URLSearchParams();
                if (state.status !== 'all') { params.set('status', state.status); }
                if (state.lifecycle) { params.set('lifecycle', state.lifecycle); }
                if (state.source !== 'all') { params.set('source_module', state.source); }
                params.set('period', state.period);
                params.set('search', state.search);
                return (endpoints.postingList || '') + '?' + params.toString();
            }

            function icon(name) {
                return '<i data-lucide="' + esc(name) + '"></i>';
            }

            function badgeClass(value) {
                value = String(value || '').toLowerCase();
                if (value.indexOf('approved') >= 0 || value.indexOf('completed') >= 0 || value.indexOf('posted') >= 0 || value.indexOf('paid') >= 0) { return 'is-green'; }
                if (value.indexOf('rejected') >= 0 || value.indexOf('failed') >= 0 || value.indexOf('urgent') >= 0) { return 'is-red'; }
                if (value.indexOf('pending') >= 0 || value.indexOf('review') >= 0 || value.indexOf('high') >= 0) { return 'is-orange'; }
                if (value.indexOf('external') >= 0 || value.indexOf('posting') >= 0) { return 'is-purple'; }
                return 'is-muted';
            }

            function syncFiltersFromDom() {
                state.search = (qs('[data-fr-search]') || {}).value || '';
                state.period = (qs('[data-fr-period-filter]') || {}).value || 'all';
                state.status = (qs('[data-fr-status-filter]') || {}).value || 'all';
                state.source = (qs('[data-fr-source-filter]') || {}).value || 'all';
            }

            function updateScopeTabs() {
                qsa('[data-fr-scope-tab]').forEach(function (btn) {
                    btn.classList.toggle('is-active', btn.getAttribute('data-fr-scope-tab') === state.scope);
                });

                var title = qs('[data-fr-table-title]');
                var subtitle = qs('[data-fr-table-subtitle]');
                if (title) {
                    title.textContent = state.scope === 'posting'
                        ? 'Integration Inbox'
                        : (state.scope === 'external'
                            ? 'Payment / Bank Request Queue'
                            : (state.scope === 'internal' ? 'Approval Request Inbox' : 'All Finance Requests'));
                }
                if (subtitle) {
                    subtitle.textContent = state.scope === 'posting'
                        ? 'Integration requests from Procurement, Inventory, HRMS and other modules. Draft vouchers appear in Accounting → Voucher Register. PO finance approval is a commitment, not a voucher.'
                        : (state.scope === 'external'
                            ? 'Payment requests with payee details. Banking queue is available after voucher posting.'
                            : (state.scope === 'internal'
                                ? 'Approval-only Finance requests (budget, invoice, write-off, ledger, etc.).'
                                : 'Finance-targeted requests from HRMS, Procurement, Inventory and internal Finance workflows.'));
                }
            }

            function renderKpis(stats) {
                stats = stats || {};
                var box = qs('[data-fr-kpis]');
                if (!box) { return; }

                var cards = [
                    { key: 'total', label: 'Total Requests', value: stats.total || 0, icon: 'inbox', note: 'All request records' },
                    { key: 'internal', label: 'Approval', value: stats.internal || 0, icon: 'shield-check', note: 'Approval workflow' },
                    { key: 'external', label: 'Payment / Bank', value: stats.external || 0, icon: 'landmark', note: 'Payment queue' },
                    { key: 'pending', label: 'Pending', value: stats.pending || 0, icon: 'clock', note: 'Awaiting action' },
                    { key: 'in_review', label: 'In Review', value: stats.in_review || 0, icon: 'eye', note: 'Under review' },
                    { key: 'urgent', label: 'Urgent', value: stats.urgent || 0, icon: 'flame', note: 'High priority' }
                ];

                if (window.FinCoreKpi) {
                    FinCoreKpi.renderRow(box, cards, {
                        cardClass: 'dash-kpi-card fc-kpi-card',
                        limit: 6,
                        valueHtml: function (kpi) { return esc(String(kpi.value)); },
                        emptyHtml: '<div class="fc-kpi-empty">No KPI data found.</div>',
                        afterRender: refreshIcons
                    });
                    return;
                }

                box.innerHTML = cards.map(function (kpi) {
                    var noteHtml = kpi.note ? '<span class="note">▲ ' + esc(kpi.note) + '</span>' : '';
                    return '<article class="dash-kpi-card fc-kpi-card">' +
                        '<span class="dash-kpi-icon fc-kpi-icon purple">' + icon(kpi.icon) + '</span>' +
                        '<span class="fc-kpi-copy dash-kpi-copy">' +
                            '<small>' + esc(kpi.label) + '</small>' +
                            '<strong>' + esc(String(kpi.value)) + '</strong>' +
                            noteHtml +
                        '</span>' +
                    '</article>';
                }).join('');
                refreshIcons();
            }

            function updatePagination(count) {
                count = parseInt(count, 10);
                if (!isFinite(count) || count < 0) { count = 0; }
                var countEl = qs('[data-fr-count]');
                var pagination = qs('[data-fr-pagination]');
                if (countEl) {
                    countEl.textContent = 'Showing ' + count + ' of ' + count + ' record' + (count === 1 ? '' : 's');
                }
                if (pagination) {
                    var spans = pagination.querySelectorAll('span');
                    if (spans.length > 1) {
                        spans[spans.length - 1].textContent = 'Page 1 of 1';
                    }
                }
            }

            function isExternal(row) { return (row.request_scope || 'internal') === 'external'; }
            function isApproveOnlyRow(row) {
                var type = String((row && row.request_type) || '').toLowerCase();
                var workflow = String((row && row.workflow_key) || '').toLowerCase();
                return workflow === 'approve_only'
                    || type === 'procurement_finance_approval'
                    || type.indexOf('finance_approval') >= 0
                    || type.indexOf('purchase_approval') >= 0;
            }
            function bankText(row) {
                if (isApproveOnlyRow(row)) {
                    return '<span class="req-badge is-muted">Approve only</span><div class="req-muted">No bank payment</div>';
                }
                var bankStatus = String(row.bank_payment_status || row.payment_status || 'pending').toLowerCase();
                var receiptNo = row.payment_receipt_no || row.receipt_no || '';
                var utrNo = row.utr_no || row.payment_utr_no || '';
                var refNo = row.bank_reference_no || '';

                if (bankStatus === 'paid') {
                    return '<span class="req-badge is-green">Payment paid</span>' +
                        (receiptNo ? '<div class="req-muted">Receipt: ' + esc(receiptNo) + '</div>' : '') +
                        (utrNo ? '<div class="req-muted">UTR: ' + esc(utrNo) + '</div>' : '') +
                        (!utrNo && refNo ? '<div class="req-muted">Bank Ref: ' + esc(refNo) + '</div>' : '');
                }

                if (bankStatus === 'rejected' || bankStatus === 'failed') {
                    return '<span class="req-badge is-red">Payment ' + esc(statusLabel(bankStatus)) + '</span>' +
                        (row.payment_failure_reason ? '<div class="req-muted">' + esc(row.payment_failure_reason) + '</div>' : '');
                }

                if (!isExternal(row)) { return '<span class="req-badge is-muted">No bank</span>'; }
                if (parseInt(row.bank_required || 0, 10) === 1) {
                    return '<span class="req-badge is-purple">Bank required</span><div class="req-muted">' + esc(statusLabel(row.bank_payment_status || 'pending')) + '</div>';
                }
                return '<span class="req-badge is-muted">No bank payment</span>';
            }

            function actionButtons(row) {
                var id = row.id || 0;
                var status = row.status || 'pending';
                var external = isExternal(row);
                var approveOnly = isApproveOnlyRow(row);
                var bankRequired = !approveOnly && parseInt(row.bank_required || 0, 10) === 1;
                var bankStatus = String(row.bank_payment_status || 'pending').toLowerCase();

                if (bankStatus === 'paid') {
                    var htmlPaid = '<span class="req-badge is-green">Closed</span>';
                    if (row.payment_receipt_no || row.receipt_no) {
                        htmlPaid += '<button class="req-mini-btn bank" data-fr-open-page="banking-cash"><i data-lucide="receipt"></i>Receipt</button>';
                    } else {
                        htmlPaid += '<button class="req-mini-btn bank" data-fr-open-page="banking-cash"><i data-lucide="landmark"></i>Banking</button>';
                    }
                    return htmlPaid;
                }

                if (!approveOnly && external && bankRequired && ['ready','sent_to_bank','processing','failed','rejected'].indexOf(bankStatus) >= 0) {
                    return '<button class="req-mini-btn bank" data-fr-open-page="banking-cash"><i data-lucide="landmark"></i>Bank Queue</button>';
                }

                if (status === 'approved' || (status === 'completed' && external && bankRequired)) {
                    if (row.voucher_id) {
                        return '<button class="req-mini-btn success" data-fr-open-voucher data-voucher-id="' + esc(row.voucher_id) + '" data-voucher-type="' + esc(row.voucher_type || '') + '"><i data-lucide="file-text"></i>Open Voucher</button>';
                    }
                    if (!approveOnly && external && bankRequired) {
                        return '<button class="req-mini-btn" data-fr-open-page="vouchers"><i data-lucide="file-text"></i>Create/Post Voucher</button>'; 
                    }
                    if (approveOnly) {
                        return '<span class="req-badge is-green">Approved</span>';
                    }
                    return '<button class="req-mini-btn" data-fr-status-action="' + id + '" data-status="completed">Complete</button>';
                }

                if (status === 'rejected' || status === 'completed') { return '<span class="req-muted">No action</span>'; }

                var html = '';
                if (canPerm('requests', 'edit') || canPerm('requests', 'view') || canPerm('requests', 'approve')) {
                    html += '<button class="req-mini-btn" data-fr-review-action="' + id + '">Review</button>';
                }
                if (canPerm('requests', 'approve')) {
                    html += '<button class="req-mini-btn success" data-fr-status-action="' + id + '" data-status="approved">Approve</button>';
                }
                if (canPerm('requests', 'reject')) {
                    html += '<button class="req-mini-btn danger" data-fr-status-action="' + id + '" data-status="rejected">Reject</button>';
                }

                return html || '<span class="req-muted">No action</span>';
            }


            function isPayablePostingEvent(row) {
                var eventType = String((row && (row.event_type || row.type)) || '').toLowerCase();
                return [
                    'procurement_vendor_invoice_approved','procurement_vendor_invoice','vendor_invoice','purchase_invoice',
                    'vendor_payment','procurement_advance_payment','payroll_payment','salary_disbursement',
                    'tax_payment_due','tax_payment','refund_to_customer','customer_refund','asset_purchase_payment','loan_emi_payment','payment'
                ].indexOf(eventType) >= 0;
            }

            function postingBankText(row) {
                if (row.bank_payment_id) {
                    return '<span class="req-badge is-purple">Bank request</span><div class="req-muted">' + esc(statusLabel(row.bank_payment_status || 'ready')) + '</div>';
                }
                if (isPayablePostingEvent(row)) {
                    return '<span class="req-badge is-purple">Payment required</span><div class="req-muted">After voucher posting</div>';
                }
                return '<span class="req-badge is-muted">Voucher only</span>';
            }

            function postingActions(row) {
                var id = row.id || 0;
                var status = String(row.status || 'pending').toLowerCase();
                var html = '';

                if (row.bank_payment_id) {
                    return '<button class="req-mini-btn bank" data-fr-open-page="banking-cash"><i data-lucide="landmark"></i>Bank Queue</button>';
                }

                if (status === 'pending' || status === 'failed') {
                    if (canPerm('requests', 'approve')) {
                        html += '<button class="req-mini-btn success" data-fr-posting-action="approve" data-id="' + id + '">Approve</button>';
                    }
                    if (canPerm('requests', 'reject')) {
                        html += '<button class="req-mini-btn danger" data-fr-posting-action="reject" data-id="' + id + '">Reject</button>';
                    }
                    if (canPerm('requests', 'approve') && canPerm('requests', 'post')) {
                        html += '<button class="req-mini-btn" data-fr-posting-action="approve_post" data-id="' + id + '">Approve & Post</button>';
                    }
                    return html || '<span class="req-muted">No action</span>';
                }

                if (status === 'approved') {
                    if (row.voucher_id && canPerm('requests', 'post')) {
                        return '<button class="req-mini-btn" data-fr-open-voucher data-voucher-id="' + esc(row.voucher_id) + '" data-voucher-type="' + esc(row.voucher_type || '') + '"><i data-lucide="file-text"></i>Open Draft</button>' +
                            '<button class="req-mini-btn success" data-fr-posting-action="post" data-id="' + id + '">Post Voucher</button>';
                    }
                    if (canPerm('requests', 'post')) {
                        return '<button class="req-mini-btn success" data-fr-posting-action="post" data-id="' + id + '">Post Voucher</button>';
                    }
                    return '<span class="req-muted">Voucher posting pending</span>';
                }

                if (status === 'posted') {
                    if (isPayablePostingEvent(row) && canPerm('banking-cash', 'create')) {
                        return (row.voucher_id ? '<button class="req-mini-btn" data-fr-open-voucher data-voucher-id="' + esc(row.voucher_id) + '" data-voucher-type="' + esc(row.voucher_type || '') + '"><i data-lucide="file-text"></i>Voucher</button>' : '') +
                            '<button class="req-mini-btn bank" data-fr-posting-action="create_bank" data-id="' + id + '"><i data-lucide="landmark"></i>Create Bank Payment</button>';
                    }
                    return row.voucher_id
                        ? '<button class="req-mini-btn" data-fr-open-voucher data-voucher-id="' + esc(row.voucher_id) + '" data-voucher-type="' + esc(row.voucher_type || '') + '"><i data-lucide="file-text"></i>' + esc(row.voucher_no || 'Voucher') + '</button>'
                        : '<span class="req-muted">Voucher ' + esc(row.voucher_no || '') + '</span>';
                }

                return '<span class="req-muted">No action</span>';
            }

            function renderPostingRows(rows) {
                var tbody = qs('[data-fr-rows]');
                rows = Array.isArray(rows) ? rows : [];
                updatePagination(rows.length);
                if (!tbody) { return; }
                if (!rows.length) {
                    tbody.innerHTML = '<tr><td colspan="11"><div class="req-empty">No posting requests found for this filter.</div></td></tr>';
                    return;
                }
                tbody.innerHTML = rows.map(function (row) {
                    var status = String(row.lifecycle_status || row.status || 'pending').toLowerCase();
                    var statusText = row.lifecycle_label || statusLabel(status);
                    var source = row.source_module || 'finance';
                    var type = row.event_type || row.type || 'posting';
                    var ref = row.source_ref_no || row.reference_no || ('#' + (row.id || ''));
                    var title = ref;
                    if (row.party_name) { title += '<div class="req-muted">Party: ' + esc(row.party_name) + '</div>'; }
                    if (row.voucher_no) { title += '<div class="req-muted">Finance voucher: ' + esc(row.voucher_no) + '</div>'; }
                    return '' +
                        '<tr>' +
                            '<td><div class="req-main-title">#' + esc(row.id || '-') + '</div><div>' + esc(ref) + '</div>' + title.replace(esc(ref), '') + '</td>' +
                            '<td><span class="req-badge is-purple">integration</span></td>' +
                            '<td><span class="req-badge is-muted">' + esc(sourceLabel(source)) + '</span></td>' +
                            '<td>' + esc(statusLabel(type)) + '</td>' +
                            '<td class="req-table-num"><strong>' + money(row.total_amount || row.amount) + '</strong><div class="req-muted">Tax: ' + money(row.tax_amount || 0) + '</div></td>' +
                            '<td><span class="req-badge is-muted">workflow</span></td>' +
                            '<td><span class="req-badge ' + badgeClass(status) + '">' + esc(statusText) + '</span></td>' +
                            '<td>' + postingBankText(row) + '</td>' +
                            '<td><div>' + esc(row.source_table || '-') + '</div><div class="req-muted">' + esc(row.source_id || '') + '</div></td>' +
                            '<td><span class="req-muted">' + esc(row.created_at || row.requested_at || row.event_date || '-') + '</span></td>' +
                            '<td><div class="req-row-actions">' + postingActions(row) + '</div></td>' +
                        '</tr>';
                }).join('');
            }

            function updatePostingStats(summary) {
                summary = summary || {};
                renderKpis({
                    total: summary.total || 0,
                    internal: 0,
                    external: summary.total || 0,
                    pending: summary.pending || 0,
                    in_review: summary.approved || 0,
                    urgent: summary.failed || 0
                });
            }

            function renderRows(rows) {
                var tbody = qs('[data-fr-rows]');
                rows = Array.isArray(rows) ? rows : [];
                updatePagination(rows.length);
                if (!tbody) { return; }

                if (!rows.length) {
                    tbody.innerHTML = '<tr><td colspan="11"><div class="req-empty">No ' + esc(state.scope === 'all' ? 'finance' : state.scope) + ' requests found for this filter.</div></td></tr>';
                    return;
                }

                tbody.innerHTML = rows.map(function (row) {
                    var priority = row.priority || 'normal';
                    var status = row.status || 'pending';
                    var scope = row.request_scope || 'internal';

                    var about = row.review_summary || row.description || '';
                    var typeLabel = row.workflow_label || statusLabel(row.request_type || 'general');
                    return '' +
                        '<tr>' +
                            '<td>' +
                                '<div class="req-main-title">' + esc(row.request_code || '-') + '</div>' +
                                '<div>' + esc(row.title || '-') + '</div>' +
                                '<div class="req-muted">' + esc(about) + '</div>' +
                            '</td>' +
                            '<td><span class="req-badge ' + badgeClass(scope) + '">' + esc(isApproveOnlyRow(row) ? 'internal' : scope) + '</span></td>' +
                            '<td><span class="req-badge is-muted">' + esc(sourceLabel(row.source_module || 'finance')) + '</span></td>' +
                            '<td>' + esc(typeLabel) + '</td>' +
                            '<td class="req-table-num"><strong>' + money(row.amount) + '</strong></td>' +
                            '<td><span class="req-badge ' + badgeClass(priority) + '">' + esc(priority) + '</span></td>' +
                            '<td><span class="req-badge ' + badgeClass(status) + '">' + esc(statusLabel(status)) + '</span></td>' +
                            '<td>' + bankText(row) + '</td>' +
                            '<td><div>' + esc(row.reference_type || '-') + '</div><div class="req-muted">' + esc(row.reference_id || '') + '</div></td>' +
                            '<td><span class="req-muted">' + esc(row.created_at || '-') + '</span></td>' +
                            '<td><div class="req-row-actions">' + actionButtons(row) + '</div></td>' +
                        '</tr>';
                }).join('');
            }

            function loadData() {
                var tbody = qs('[data-fr-rows]');
                updateScopeTabs();
                if (tbody) { tbody.innerHTML = '<tr><td colspan="11"><div class="req-empty">Loading finance requests...</div></td></tr>'; }
                updatePagination(0);
                if (qs('[data-fr-count]')) { qs('[data-fr-count]').textContent = 'Loading...'; }

                if (state.scope === 'posting') {
                    return api(buildPostingUrl())
                        .then(function (json) {
                            var data = json.data || {};
                            updatePostingStats(data.summary || data.stats || {});
                            renderPostingRows(data.rows || []);
                            refreshIcons();
                        })
                        .catch(function (error) {
                            updatePostingStats({});
                            renderPostingRows([]);
                            toast(error.message || 'Unable to load posting requests.', 'danger');
                        });
                }

                return api(buildDataUrl())
                    .then(function (json) {
                        var data = json.data || {};
                        renderKpis(data.stats || {});
                        renderRows(data.rows || []);
                        refreshIcons();
                    })
                    .catch(function (error) {
                        renderKpis({});
                        renderRows([]);
                        toast(error.message || 'Unable to load requests.', 'danger');
                    });
            }

            function openDrawer() {
                var drawer = qs('[data-fr-drawer]');
                var scopeSelect = qs('[data-fr-form-scope]');
                if (scopeSelect) { scopeSelect.value = state.scope === 'posting' || state.scope === 'external' ? 'external' : 'internal'; updateCreateFormScope(); }
                if (drawer) { drawer.classList.add('is-open'); }
                refreshIcons();
            }

            function closeDrawer() {
                var drawer = qs('[data-fr-drawer]');
                if (drawer) { drawer.classList.remove('is-open'); }
            }

            function closeReviewDrawer() {
                var drawer = qs('[data-fr-review-drawer]');
                if (drawer) { drawer.classList.remove('is-open'); }
            }

            function openReviewDetail(requestId) {
                var drawer = qs('[data-fr-review-drawer]');
                var body = qs('[data-fr-review-body]');
                var actions = qs('[data-fr-review-actions]');
                var titleEl = qs('[data-fr-review-title]');
                var subtitleEl = qs('[data-fr-review-subtitle]');
                if (!drawer || !body) { return; }
                drawer.classList.add('is-open');
                body.innerHTML = '<div class="finance-global-state" style="min-height:180px"><div class="finance-loader-ring"></div><strong>Loading request</strong><small>Preparing review details…</small></div>';
                if (actions) { actions.innerHTML = ''; }
                var showBase = endpoints.show || '';
                api(showBase + '/' + encodeURIComponent(requestId)).then(function (res) {
                    var row = (res && res.data && res.data.row) ? res.data.row : {};
                    var payload = row.payload || {};
                    var refs = Array.isArray(row.review_refs) ? row.review_refs : [];
                    var items = Array.isArray(row.items) ? row.items : [];
                    if (titleEl) { titleEl.textContent = row.request_code || ('Request #' + requestId); }
                    if (subtitleEl) { subtitleEl.textContent = row.workflow_label || statusLabel(row.request_type || 'general'); }

                    var refsHtml = refs.length
                        ? '<ul style="margin:6px 0 0;padding-left:18px;">' + refs.map(function (r) {
                            return '<li><strong>' + esc(r.label) + ':</strong> ' + esc(r.value) + '</li>';
                        }).join('') + '</ul>'
                        : '<div class="req-muted">No linked document numbers.</div>';

                    var receipt = row.payment_receipt || {};
                    var receiptHtml = '';
                    if (receipt && receipt.available) {
                        var receiptLabel = esc(receipt.file_name || 'Payment receipt');
                        var receiptLink = receipt.download_url
                            ? ' <a class="req-link" href="' + esc(receipt.download_url) + '" target="_blank" rel="noopener">Open / Download</a>'
                            : ' <span class="req-muted">Attached</span>';
                        receiptHtml = '<div class="req-field req-field-full"><label>Payment receipt</label><div><strong>' + receiptLabel + '</strong>' + receiptLink + '</div><div class="req-muted">Uploaded from Asset Management — review this evidence before approve / reject.</div></div>';
                    } else if (String(row.source_module || '').toLowerCase().indexOf('asset') >= 0) {
                        receiptHtml = '<div class="req-field req-field-full"><label>Payment receipt</label><div class="req-muted">No receipt file is linked on this Finance request yet. Ask AMS to re-send the handoff after uploading the receipt.</div></div>';
                    }

                    var itemsHtml = '';
                    if (items.length) {
                        itemsHtml = '<table class="req-table" style="margin-top:8px;"><thead><tr><th>Item</th><th>Qty</th><th>Rate</th><th>Amount</th></tr></thead><tbody>' +
                            items.slice(0, 20).map(function (it) {
                                return '<tr><td>' + esc(it.item_name || it.item_code || '-') + '</td><td>' +
                                    esc(it.quoted_qty || it.quantity || it.qty || '-') + '</td><td>' +
                                    money(it.unit_price || it.rate || 0) + '</td><td>' +
                                    money(it.line_total || it.amount || 0) + '</td></tr>';
                            }).join('') + '</tbody></table>';
                    }

                    body.innerHTML =
                        '<div class="req-review-grid ams-review-detail-grid">' +
                            '<div class="ams-meta req-field"><span>What this is</span><strong>' + esc(row.workflow_label || statusLabel(row.request_type || 'general')) + '</strong><small class="req-muted">' + esc(row.review_summary || row.description || '') + '</small></div>' +
                            '<div class="ams-meta req-field"><span>Source</span><strong>' + esc(sourceLabel(row.source_module || 'finance')) + '</strong></div>' +
                            '<div class="ams-meta req-field"><span>Vendor / Party</span><strong>' + esc(row.review_vendor || row.beneficiary_name || '-') + '</strong></div>' +
                            '<div class="ams-meta req-field"><span>Amount</span><strong>' + money(row.amount || payload.amount || 0) + ' ' + esc(payload.currency_code || 'INR') + '</strong></div>' +
                            '<div class="ams-meta req-field"><span>Status</span><strong><span class="req-badge ' + badgeClass(row.status || 'pending') + '">' + esc(statusLabel(row.status || 'pending')) + '</span></strong></div>' +
                            '<div class="ams-meta req-field"><span>Bank / Payment</span><strong>' + (isApproveOnlyRow(row) ? '<span class="req-badge is-muted">Not required (approve only)</span>' : bankText(row)) + '</strong></div>' +
                            (payload.asset_id ? '<div class="ams-meta req-field"><span>Asset</span><strong>' + esc(payload.asset_name || payload.asset_id) + '</strong><small class="req-muted">' + esc(payload.asset_id) + '</small></div>' : '') +
                            '<div class="ams-meta req-field req-field-full full"><span>Linked references</span>' + refsHtml + '</div>' +
                            receiptHtml +
                            (itemsHtml ? '<div class="req-field req-field-full full"><span>Lines</span>' + itemsHtml + '</div>' : '') +
                        '</div>';

                    if (actions) {
                        var status = String(row.status || 'pending').toLowerCase();
                        var html = '';
                        html += '<button class="req-btn" type="button" data-fr-close-review>Close</button>';
                        html += '<span class="req-review-help req-muted">Approve to continue the workflow, or reject with a reason.</span>';
                        if (status !== 'approved' && status !== 'rejected' && status !== 'completed') {
                            if (canPerm('requests', 'edit')) {
                                html += '<button class="req-btn" data-fr-status-action="' + esc(row.id || requestId) + '" data-status="in_review">Mark in review</button>';
                            }
                            if (canPerm('requests', 'reject')) {
                                html += '<button class="req-mini-btn danger" data-fr-status-action="' + esc(row.id || requestId) + '" data-status="rejected">Reject</button>';
                            }
                            if (canPerm('requests', 'approve')) {
                                html += '<button class="req-primary-btn" data-fr-status-action="' + esc(row.id || requestId) + '" data-status="approved">Approve</button>';
                            }
                        }
                        actions.innerHTML = html;
                    }
                    refreshIcons();
                }).catch(function (error) {
                    body.innerHTML = '<div class="req-empty">' + esc(error.message || 'Unable to load request details.') + '</div>';
                });
            }

            function setTypeOptions(scope, preferredType) {
                var select = qs('[data-fr-type-select]');
                if (!select) { return; }

                var current = preferredType || select.value || '';
                var html = '';
                html += '<optgroup label="Approval only">' + internalTypes.map(function (item) {
                    return '<option value="' + esc(item[0]) + '">' + esc(item[1]) + '</option>';
                }).join('') + '</optgroup>';
                html += '<optgroup label="Payment / Bank">' + externalTypes.map(function (item) {
                    return '<option value="' + esc(item[0]) + '">' + esc(item[1]) + '</option>';
                }).join('') + '</optgroup>';
                select.innerHTML = html;

                if (current && select.querySelector('option[value="' + current.replace(/"/g, '') + '"]')) {
                    select.value = current;
                } else if (scope === 'external') {
                    select.value = externalTypes[0][0];
                } else {
                    select.value = internalTypes[0][0];
                }
            }

            function syncPurposeFromType(type) {
                var scopeSelect = qs('[data-fr-form-scope]');
                if (!scopeSelect) { return isPaymentRequestType(type) ? 'external' : 'internal'; }
                scopeSelect.value = isPaymentRequestType(type) ? 'external' : 'internal';
                return scopeSelect.value;
            }

            function updateDynamicFormFields() {
                var typeSelect = qs('[data-fr-type-select]');
                var scopeSelect = qs('[data-fr-form-scope]');
                var help = qs('[data-fr-scope-help]');
                var type = typeSelect ? typeSelect.value : 'general';
                var isPayment = isPaymentRequestType(type);
                var scope = syncPurposeFromType(type);

                if (scopeSelect) {
                    scopeSelect.value = scope;
                }

                qsa('[data-fr-payment-field]').forEach(function (field) {
                    field.style.display = isPayment ? 'grid' : 'none';
                });
                qsa('[data-fr-approval-field]').forEach(function (field) {
                    field.style.display = isPayment ? 'none' : 'grid';
                });

                var payee = qs('[data-fr-payee-input]');
                if (payee) {
                    if (isPayment) {
                        payee.setAttribute('required', 'required');
                    } else {
                        payee.removeAttribute('required');
                        payee.value = '';
                    }
                }

                var amount = qs('[data-fr-amount-input]');
                if (amount) {
                    if (isPayment) {
                        amount.setAttribute('required', 'required');
                    } else {
                        amount.removeAttribute('required');
                    }
                }

                var description = qs('[data-fr-description-input]');
                if (description) {
                    description.placeholder = isPayment
                        ? 'Explain the payment purpose, invoice/payroll reference, and any bank instructions...'
                        : 'Explain what Finance should review, verify, or approve...';
                }

                if (help) {
                    help.textContent = isPayment
                        ? 'Payment request: enter payee and bank details. After Finance approval and voucher posting, this can be queued in Banking & Cash.'
                        : 'Approval-only request: stays inside Finance for review/approval. No bank payment is created from this request.';
                }
            }

            function updateCreateFormScope() {
                var scopeSelect = qs('[data-fr-form-scope]');
                var scope = scopeSelect ? scopeSelect.value : 'internal';
                var typeSelect = qs('[data-fr-type-select]');
                var currentType = typeSelect ? typeSelect.value : '';

                // Purpose change filters the suggested type list selection, but both groups stay available.
                setTypeOptions(scope, currentType);

                if (scope === 'external' && !isPaymentRequestType(typeSelect ? typeSelect.value : '')) {
                    if (typeSelect) { typeSelect.value = externalTypes[0][0]; }
                }
                if (scope === 'internal' && isPaymentRequestType(typeSelect ? typeSelect.value : '')) {
                    if (typeSelect) { typeSelect.value = internalTypes[0][0]; }
                }

                updateDynamicFormFields();
            }

            function formPayload(form) {
                var data = {};
                var fd = new FormData(form);
                fd.forEach(function (value, key) { data[key] = value; });

                var isPayment = isPaymentRequestType(data.request_type);
                data.request_scope = isPayment ? 'external' : 'internal';
                data.payment_required = isPayment ? 1 : 0;
                data.bank_required = isPayment ? 1 : 0;

                if (!isPayment) {
                    data.beneficiary_name = '';
                    data.bank_account_ref = '';
                    if (data.approval_focus) {
                        var focus = String(data.approval_focus).trim();
                        if (focus !== '') {
                            data.description = (data.description ? (String(data.description).trim() + '\n') : '') + 'Approval focus: ' + focus;
                        }
                    }
                } else if (data.payment_mode) {
                    var note = 'Payment mode: ' + data.payment_mode;
                    data.description = (data.description ? (String(data.description).trim() + '\n') : '') + note;
                }

                // UI-only fields — not finance_requests columns.
                delete data.payment_mode;
                delete data.approval_focus;

                return data;
            }

            root.addEventListener('click', function (event) {
                var scopeBtn = event.target.closest('[data-fr-scope-tab]');
                var openBtn = event.target.closest('[data-fr-open-create]');
                var closeBtn = event.target.closest('[data-fr-close-create]');
                var refreshBtn = event.target.closest('[data-fr-refresh]');
                var statusBtn = event.target.closest('[data-fr-status-action]');
                var reviewBtn = event.target.closest('[data-fr-review-action]');
                var closeReviewBtn = event.target.closest('[data-fr-close-review]');
                var postingBtn = event.target.closest('[data-fr-posting-action]');
                var bankBtn = event.target.closest('[data-fr-bank-action]');
                var openPageBtn = event.target.closest('[data-fr-open-page]');
                var openVoucherBtn = event.target.closest('[data-fr-open-voucher]');

                if (scopeBtn) {
                    event.preventDefault();
                    state.scope = scopeBtn.getAttribute('data-fr-scope-tab') || 'internal';
                    loadData();
                    return;
                }

                if (openBtn) { event.preventDefault(); openDrawer(); return; }
                if (closeBtn) { event.preventDefault(); closeDrawer(); return; }
                if (closeReviewBtn) { event.preventDefault(); closeReviewDrawer(); return; }
                if (reviewBtn) {
                    event.preventDefault();
                    openReviewDetail(reviewBtn.getAttribute('data-fr-review-action'));
                    return;
                }

                if (refreshBtn) {
                    event.preventDefault();
                    syncFiltersFromDom();
                    loadData();
                    return;
                }

                if (openVoucherBtn) {
                    event.preventDefault();
                    var voucherId = openVoucherBtn.getAttribute('data-voucher-id') || '';
                    var voucherType = openVoucherBtn.getAttribute('data-voucher-type') || '';
                    try {
                        window.sessionStorage.setItem('financeOpenVoucher', JSON.stringify({ voucherId: Number(voucherId || 0), voucherType: voucherType || 'all' }));
                    } catch (e) {}
                    if (window.FinERP && typeof window.FinERP.loadPage === 'function') {
                        window.FinERP.loadPage('vouchers', { view: 'register' });
                        return;
                    }
                    var params = new URLSearchParams(window.location.search || '');
                    params.set('module', 'vouchers');
                    params.set('voucher_id', voucherId);
                    if (voucherType) { params.set('voucher_type', voucherType); }
                    window.location.href = window.location.pathname + '?' + params.toString();
                    return;
                }

                if (openPageBtn) {
                    event.preventDefault();
                    var page = openPageBtn.getAttribute('data-fr-open-page') || '';
                    var nav = document.querySelector('[data-finance-route="' + page + '"]');
                    if (nav) { nav.click(); return; }
                    if (window.FinERP && typeof window.FinERP.loadPage === 'function') { window.FinERP.loadPage(page); return; }
                    toast('Open Banking & Cash from sidebar to view the Bank Payment Queue.', 'info');
                    return;
                }

                if (postingBtn) {
                    event.preventDefault();
                    var postId = postingBtn.getAttribute('data-id');
                    var action = postingBtn.getAttribute('data-fr-posting-action');
                    var url = '';
                    var body = {};
                    if (action === 'approve') { url = endpoints.postingApprove + '/' + encodeURIComponent(postId); }
                    if (action === 'reject') { url = endpoints.postingReject + '/' + encodeURIComponent(postId); }
                    if (action === 'post') { url = endpoints.postingPost + '/' + encodeURIComponent(postId); }
                    if (action === 'approve_post') { url = endpoints.postingApprovePost + '/' + encodeURIComponent(postId); }
                    if (action === 'create_bank') { url = endpoints.bankCreateFromPosting + '/' + encodeURIComponent(postId); }
                    if (!url) { return; }
                    var askReason = (action === 'reject')
                        ? ((window.ErpDialog && ErpDialog.prompt) ? ErpDialog.prompt('Reason for rejection?', '') : Promise.resolve(window.prompt('Reason for rejection?')))
                        : Promise.resolve('');
                    askReason.then(function (reason) {
                        if (action === 'reject' && reason === null) { return; }
                        if (action === 'reject') { body.reason = reason || ''; }
                        api(url, { method: 'POST', body: JSON.stringify(body) }).then(function (res) {
                            var msg = 'Posting request updated.';
                            if (action === 'create_bank') {
                                msg = 'Bank payment request created. Open Banking & Cash → Bank Payment Queue.';
                            } else if (action === 'approve') {
                                msg = 'Approved. Create/post the voucher next; bank queue will be created after voucher posting.';
                            } else if ((action === 'post' || action === 'approve_post') && res.data && res.data.bank_payment && res.data.bank_payment.created) {
                                msg = 'Voucher posted, related modules synced, and bank payment queued.';
                            } else if ((action === 'post' || action === 'approve_post') && res.data && res.data.bank_payment) {
                                msg = 'Voucher posted and related modules synced. Bank payment was already queued.';
                            }
                            toast(msg, 'success');
                            if (action === 'post' || action === 'approve_post' || action === 'create_bank') {
                                document.dispatchEvent(new CustomEvent('finance:bank-payment-refresh'));
                            }
                            loadData();
                        }).catch(function (error) {
                            toast(error.message || 'Unable to process posting request.', 'danger');
                        });
                    });
                    return;
                }

                if (bankBtn) {
                    event.preventDefault();
                    var requestId = bankBtn.getAttribute('data-id');
                    api(endpoints.bankCreateFromFinanceRequest + '/' + encodeURIComponent(requestId), {
                        method: 'POST',
                        body: JSON.stringify({})
                    }).then(function () {
                        toast('Bank payment request created. Open Banking & Cash → Bank Payment Queue.', 'success');
                        loadData();
                    }).catch(function (error) {
                        toast(error.message || 'Unable to create bank payment request.', 'danger');
                    });
                    return;
                }

                if (statusBtn) {
                    event.preventDefault();

                    var id = statusBtn.getAttribute('data-fr-status-action');
                    var status = statusBtn.getAttribute('data-status');
                    var action = statusBtn.getAttribute('data-action') || '';

                    var askNote = (status === 'rejected')
                        ? ((window.ErpDialog && ErpDialog.prompt) ? ErpDialog.prompt('Reason for rejection?', '') : Promise.resolve(window.prompt('Reason for rejection?')))
                        : Promise.resolve(action === 'send_to_bank' ? 'Approved request sent to bank payment queue after voucher posting.' : '');

                    askNote.then(function (note) {
                        if (status === 'rejected' && note === null) { return; }
                        if (status === 'rejected') { note = note || ''; }
                        if (action === 'send_to_bank' && status !== 'rejected') { note = 'Approved request sent to bank payment queue after voucher posting.'; }

                        api(endpoints.status + '/' + encodeURIComponent(id), {
                            method: 'POST',
                            body: JSON.stringify({ status: status, note: note, action: action })
                        }).then(function (res) {
                            var msg = (res && res.message) ? res.message : (action === 'send_to_bank' ? 'Post the voucher first; bank queue is created after voucher posting.' : 'Request status updated.');
                            if (res.data && res.data.approve_only) {
                                msg = status === 'rejected'
                                    ? 'Purchase approval rejected. Procurement notified. No bank payment created.'
                                    : 'Purchase approval recorded. Procurement notified. No voucher or bank payment created.';
                            } else if (res.data && res.data.voucher_draft && res.data.voucher_draft.success && !res.data.voucher_draft.skipped) {
                                msg = res.data.voucher_draft.duplicate
                                    ? 'Approved. Existing voucher draft is available in Vouchers.'
                                    : 'Approved. Voucher draft created in Vouchers.';
                            }
                            if (res.data && res.data.bank_payment && res.data.bank_payment.created) {
                                msg = 'Payment added to Bank Payment Queue.';
                            }
                            toast(msg, 'success');
                            if (res.data && res.data.bank_payment) {
                                document.dispatchEvent(new CustomEvent('finance:bank-payment-refresh'));
                            }
                            closeReviewDrawer();
                            loadData();
                            if (window.FinERP && typeof window.FinERP.loadNotifications === 'function') { window.FinERP.loadNotifications({ force: true }); }
                        }).catch(function (error) {
                            toast(error.message || 'Unable to update status.', 'danger');
                        });
                    });
                    return;
                }
            });

            root.addEventListener('change', function (event) {
                if (event.target && event.target.matches('[data-fr-form-scope]')) {
                    updateCreateFormScope();
                    return;
                }
                if (event.target && event.target.matches('[data-fr-type-select]')) {
                    updateDynamicFormFields();
                    return;
                }
                if (event.target && (
                    event.target.matches('[data-fr-period-filter]') ||
                    event.target.matches('[data-fr-status-filter]') ||
                    event.target.matches('[data-fr-source-filter]')
                )) {
                    syncFiltersFromDom();
                    loadData();
                }
            });

            root.addEventListener('submit', function (event) {
                var form = event.target.closest('[data-fr-form]');
                if (!form) { return; }
                event.preventDefault();

                var payload = formPayload(form);
                if (isPaymentRequestType(payload.request_type)) {
                    if (!payload.beneficiary_name || String(payload.beneficiary_name).trim() === '') {
                        toast('Beneficiary / Payee is required for payment requests.', 'danger');
                        return;
                    }
                    if (payload.amount === '' || payload.amount === null || Number(payload.amount) <= 0) {
                        toast('Amount is required for payment requests.', 'danger');
                        return;
                    }
                }

                api(endpoints.save, {
                    method: 'POST',
                    body: JSON.stringify(payload)
                }).then(function () {
                    form.reset();
                    closeDrawer();
                    toast('Request created successfully.', 'success');
                    loadData();
                    if (window.FinERP && typeof window.FinERP.loadNotifications === 'function') { window.FinERP.loadNotifications({ force: true }); }
                }).catch(function (error) {
                    toast(error.message || 'Unable to create request.', 'danger');
                });
            });

            var searchInput = qs('[data-fr-search]');
            var searchTimer = null;
            if (searchInput) {
                searchInput.addEventListener('input', function () {
                    if (searchTimer) { clearTimeout(searchTimer); }
                    searchTimer = setTimeout(function () {
                        syncFiltersFromDom();
                        loadData();
                    }, 350);
                });
                searchInput.addEventListener('keydown', function (event) {
                    if (event.key === 'Enter') {
                        event.preventDefault();
                        if (searchTimer) { clearTimeout(searchTimer); }
                        syncFiltersFromDom();
                        loadData();
                    }
                });
            }

            updateCreateFormScope();
            applyPermissionUi();
            loadData();
            refreshIcons();
        }());
    </script>
</section>
