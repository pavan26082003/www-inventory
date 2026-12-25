<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$summary = isset($proc_summary) && is_array($proc_summary) ? $proc_summary : array();
$dashboard = isset($proc_dashboard) && is_array($proc_dashboard) ? $proc_dashboard : array();
$counts = isset($dashboard['counts']) && is_array($dashboard['counts']) ? $dashboard['counts'] : array();
$amounts = isset($dashboard['amounts']) && is_array($dashboard['amounts']) ? $dashboard['amounts'] : array();
$rates = isset($dashboard['rates']) && is_array($dashboard['rates']) ? $dashboard['rates'] : array();
$vendorHealth = isset($dashboard['vendor_health']) && is_array($dashboard['vendor_health']) ? $dashboard['vendor_health'] : array();
$vendorPerformance = isset($dashboard['vendor_performance']) && is_array($dashboard['vendor_performance']) ? $dashboard['vendor_performance'] : array();
$pipeline = isset($dashboard['pipeline']) && is_array($dashboard['pipeline']) ? $dashboard['pipeline'] : array();
$queue = isset($dashboard['action_queue']) && is_array($dashboard['action_queue']) ? $dashboard['action_queue'] : array();
$charts = isset($dashboard['charts']) && is_array($dashboard['charts']) ? $dashboard['charts'] : array();
$tables = isset($dashboard['tables']) && is_array($dashboard['tables']) ? $dashboard['tables'] : array();
$timeline = isset($active_timeline) && is_array($active_timeline) ? $active_timeline : array();
$recentPos = isset($dashboard['recent_pos']) && is_array($dashboard['recent_pos']) ? $dashboard['recent_pos'] : array();
$recentQuotations = isset($dashboard['recent_quotations']) && is_array($dashboard['recent_quotations']) ? $dashboard['recent_quotations'] : array();
$bestQuote = isset($dashboard['best_quote']) && is_array($dashboard['best_quote']) ? $dashboard['best_quote'] : array();
$dashFilters = isset($dashboard['filters']) && is_array($dashboard['filters']) ? $dashboard['filters'] : array();
$healthSummary = isset($dashboard['health_summary']) ? (string) $dashboard['health_summary'] : 'Procurement analytics overview.';

// Resolve subscription caps early so pipeline/KPI filtering can use them.
$hasInventory = !empty($has_inventory);
$hasFinance = !empty($has_finance);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}
if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
}

$filteredPipeline = array();
foreach ($pipeline as $stage) {
    $page = strtolower((string) ($stage['page'] ?? ''));
    $label = strtolower((string) ($stage['label'] ?? ''));
    if (!$hasInventory && ($page === 'incoming-requests' || (strpos($label, 'incoming') !== false && $page !== 'return-requests' && $page !== 'prn-queue'))) {
        $stage['label'] = 'Open Requests';
        $stage['page'] = 'incoming-requests';
        $stage['count'] = (int) ($dashboard['counts']['open_sourcing'] ?? ($summary['sourcing'] ?? ($stage['count'] ?? 0)));
        $filteredPipeline[] = $stage;
        continue;
    }
    if (!$hasFinance && ($page === 'finance-handoff' || strpos($label, 'finance') !== false)) {
        continue;
    }
    $filteredPipeline[] = $stage;
}
$pipeline = $filteredPipeline;

if (!function_exists('proc_dash_pct')) {
    function proc_dash_pct($value)
    {
        $num = is_numeric($value) ? (float) $value : 0;
        if ($num < 0) {
            $num = 0;
        }
        if ($num > 100) {
            $num = 100;
        }
        return number_format($num, 1) . '%';
    }
}

if (!function_exists('proc_dash_width')) {
    function proc_dash_width($value)
    {
        $num = is_numeric($value) ? (float) $value : 0;
        if ($num < 0) {
            $num = 0;
        }
        if ($num > 100) {
            $num = 100;
        }
        return number_format($num, 1, '.', '');
    }
}

if (!function_exists('proc_dash_share')) {
    function proc_dash_share($value, $total)
    {
        $total = (float) $total;
        if ($total <= 0) {
            return 0;
        }
        return ((float) $value / $total) * 100;
    }
}

if (!function_exists('proc_dash_deg')) {
    function proc_dash_deg($value, $total)
    {
        return number_format(proc_dash_share($value, $total) * 3.6, 2, '.', '');
    }
}

if (!function_exists('proc_dash_date')) {
    function proc_dash_date($value)
    {
        if (empty($value)) {
            return '-';
        }
        $time = strtotime((string) $value);
        return $time ? date('d M Y', $time) : (string) $value;
    }
}

$emailPendingFailed = (int) ($counts['po_email_pending'] ?? 0) + (int) ($counts['po_email_failed'] ?? 0);

$kpiCards = array(
    array(
        'label' => $hasInventory ? 'Incoming' : 'Open Requests',
        'value' => $hasInventory
            ? (int) ($counts['incoming'] ?? ($summary['incoming'] ?? 0))
            : (int) ($counts['open_sourcing'] ?? ($summary['sourcing'] ?? 0)),
        'note' => $hasInventory ? 'Inventory requests' : 'Created in Procurement',
        'page' => 'incoming-requests',
        'tone' => 'amber'
    ),
    array('label' => 'Open Sourcing', 'value' => (int) ($counts['open_sourcing'] ?? 0), 'note' => (int) ($counts['overdue_sourcing'] ?? 0) . ' overdue', 'page' => 'sourcing', 'tone' => ((int) ($counts['overdue_sourcing'] ?? 0) > 0 ? 'red' : 'blue')),
    array('label' => 'RFQs', 'value' => (int) ($counts['rfqs'] ?? ($summary['rfq_sent'] ?? 0)), 'note' => (int) ($counts['rfqs_without_quotes'] ?? 0) . ' waiting quotes', 'page' => 'rfq', 'tone' => 'blue'),
    array('label' => 'Quotations', 'value' => (int) ($counts['quotations'] ?? ($summary['quotation_received'] ?? 0)), 'note' => proc_money($amounts['quotation_total'] ?? 0), 'page' => 'quotations', 'tone' => 'purple'),
);
if ($hasFinance) {
    $kpiCards[] = array('label' => 'Finance Pending', 'value' => (int) ($counts['finance_pending'] ?? ($summary['finance_pending'] ?? 0)), 'note' => proc_money($amounts['finance_pending_total'] ?? 0), 'page' => 'finance-handoff', 'tone' => ((int) ($counts['finance_pending'] ?? 0) > 0 ? 'amber' : 'green'));
}
$kpiCards[] = array('label' => 'POs', 'value' => (int) ($counts['purchase_orders'] ?? ($summary['po_generated'] ?? 0)), 'note' => proc_money($amounts['po_total'] ?? 0), 'page' => 'purchase-orders', 'tone' => 'green');
$kpiCards[] = array('label' => 'Email Issues', 'value' => $emailPendingFailed, 'note' => (int) ($counts['po_email_failed'] ?? 0) . ' failed', 'page' => 'purchase-orders', 'tone' => ($emailPendingFailed > 0 ? 'red' : 'green'));
$kpiCards[] = array(
    'label' => 'Returns',
    'value' => (int) ($counts['returns_pending'] ?? ($summary['purchase_returns'] ?? 0)),
    'note' => $hasInventory
        ? ((int) ($counts['incoming_returns'] ?? ($summary['incoming_returns'] ?? 0)) . ' incoming requests')
        : 'Purchase returns',
    'page' => 'return-requests',
    'tone' => 'amber'
);

$financeBreakdown = isset($charts['finance_breakdown']) && is_array($charts['finance_breakdown']) ? $charts['finance_breakdown'] : array();
$financePie = array(
    array('label' => 'Pending', 'value' => (int) ($financeBreakdown['pending'] ?? ($counts['finance_pending'] ?? 0))),
    array('label' => 'Approved', 'value' => (int) ($financeBreakdown['approved'] ?? ($counts['finance_approved'] ?? 0))),
    array('label' => 'Rejected', 'value' => (int) ($financeBreakdown['rejected'] ?? ($counts['finance_rejected'] ?? 0)))
);
$financeTotal = 0;
foreach ($financePie as $seg) {
    $financeTotal += (int) $seg['value'];
}
$financeD1 = proc_dash_deg($financePie[0]['value'], $financeTotal);
$financeD2 = proc_dash_deg($financePie[0]['value'] + $financePie[1]['value'], $financeTotal);

$emailStatus = isset($charts['vendor_email_status']) && is_array($charts['vendor_email_status']) ? $charts['vendor_email_status'] : array();
$emailPie = array(
    array('label' => 'Sent', 'value' => (int) ($emailStatus['sent'] ?? ($counts['po_email_sent'] ?? 0))),
    array('label' => 'Pending', 'value' => (int) ($emailStatus['pending'] ?? ($counts['po_email_pending'] ?? 0))),
    array('label' => 'Failed', 'value' => (int) ($emailStatus['failed'] ?? ($counts['po_email_failed'] ?? 0)))
);
$emailTotal = 0;
foreach ($emailPie as $seg) {
    $emailTotal += (int) $seg['value'];
}
$emailD1 = proc_dash_deg($emailPie[0]['value'], $emailTotal);
$emailD2 = proc_dash_deg($emailPie[0]['value'] + $emailPie[1]['value'], $emailTotal);

$totalPipeline = 0;
foreach ($pipeline as $stage) {
    $totalPipeline += (int) ($stage['count'] ?? 0);
}
$totalPipeline = $totalPipeline > 0 ? $totalPipeline : 1;

$rateCards = array(
    array('label' => 'RFQ Response', 'value' => $rates['quote_response'] ?? 0),
    array('label' => 'Quote Selection', 'value' => $rates['selection'] ?? 0),
);
if ($hasFinance) {
    $rateCards[] = array('label' => 'Finance Approval', 'value' => $rates['finance_approval'] ?? 0);
}
$rateCards[] = array('label' => 'PO Completion', 'value' => $rates['po_completion'] ?? 0);
$rateCards[] = array('label' => 'Vendor Compliance', 'value' => $rates['vendor_compliance'] ?? 0);

$tableLatestPos = isset($tables['latest_pos']) && is_array($tables['latest_pos']) ? $tables['latest_pos'] : $recentPos;
$tableLatestQuotes = isset($tables['latest_quotations']) && is_array($tables['latest_quotations']) ? $tables['latest_quotations'] : $recentQuotations;
$tablePendingFinance = isset($tables['pending_finance']) && is_array($tables['pending_finance']) ? $tables['pending_finance'] : array();
$tableInventoryPending = isset($tables['inventory_pending']) && is_array($tables['inventory_pending']) ? $tables['inventory_pending'] : array();

// Guided next steps when action queue is empty — avoids blank enterprise panels.
$guidedSteps = array();
if ($hasInventory) {
    $incomingCount = (int) ($counts['incoming'] ?? ($summary['incoming'] ?? 0));
    if ($incomingCount > 0) {
        $guidedSteps[] = array('label' => 'Review incoming inventory requests', 'count' => $incomingCount, 'page' => 'incoming-requests', 'tone' => 'amber');
    } else {
        $guidedSteps[] = array('label' => 'Monitor inventory purchase intake', 'count' => 0, 'page' => 'incoming-requests', 'tone' => 'blue');
    }
} else {
    $openReq = (int) ($counts['open_sourcing'] ?? ($summary['sourcing'] ?? 0));
    if ($openReq > 0) {
        $guidedSteps[] = array('label' => 'Continue open purchase requests', 'count' => $openReq, 'page' => 'incoming-requests', 'tone' => 'amber');
    } else {
        $guidedSteps[] = array('label' => 'Create a purchase request', 'count' => 0, 'page' => 'incoming-requests', 'tone' => 'blue');
    }
}
$guidedSteps[] = array(
    'label' => ((int) ($counts['open_sourcing'] ?? 0) > 0) ? 'Advance sourcing workspace' : 'Open sourcing workspace',
    'count' => (int) ($counts['open_sourcing'] ?? 0),
    'page' => 'sourcing',
    'tone' => 'blue'
);
if ((int) ($counts['rfqs_without_quotes'] ?? 0) > 0) {
    $guidedSteps[] = array('label' => 'Follow up RFQs waiting for quotes', 'count' => (int) ($counts['rfqs_without_quotes'] ?? 0), 'page' => 'rfq', 'tone' => 'amber');
} else {
    $guidedSteps[] = array('label' => 'Issue RFQs to shortlisted vendors', 'count' => (int) ($counts['rfqs'] ?? 0), 'page' => 'rfq', 'tone' => 'blue');
}
if ((int) ($counts['quotations'] ?? 0) > 0) {
    $guidedSteps[] = array(
        'label' => $hasFinance ? 'Compare quotations and send for approval' : 'Compare quotations and approve award',
        'count' => (int) ($counts['quotations'] ?? 0),
        'page' => 'quotations',
        'tone' => 'purple'
    );
} else {
    $guidedSteps[] = array('label' => 'Track vendor quotation responses', 'count' => 0, 'page' => 'quotations', 'tone' => 'blue');
}
$guidedSteps[] = array(
    'label' => ((int) ($vendorHealth['active'] ?? 0) > 0) ? 'Maintain vendor master data' : 'Add vendors to begin sourcing',
    'count' => (int) ($vendorHealth['active'] ?? ($summary['vendors'] ?? 0)),
    'page' => 'vendors',
    'tone' => 'green'
);

$summaryTiles = array(
    array('label' => $hasInventory ? 'Incoming' : 'Open Requests', 'value' => $hasInventory
        ? (string) (int) ($counts['incoming'] ?? ($summary['incoming'] ?? 0))
        : (string) (int) ($counts['open_sourcing'] ?? ($summary['sourcing'] ?? 0))),
    array('label' => 'Open Sourcing', 'value' => (string) (int) ($counts['open_sourcing'] ?? 0)),
    array('label' => 'RFQs Sent', 'value' => (string) (int) ($counts['rfqs'] ?? ($summary['rfq_sent'] ?? 0))),
    array('label' => 'Quotations', 'value' => (string) (int) ($counts['quotations'] ?? ($summary['quotation_received'] ?? 0))),
    array('label' => 'Active Vendors', 'value' => (string) (int) ($vendorHealth['active'] ?? ($summary['vendors'] ?? 0))),
    array('label' => 'PO Conversion', 'value' => proc_dash_pct($rates['completion'] ?? 0)),
);
?>

<style>
    .pd-page,
    .pd-page * {
        box-sizing: border-box;
    }

    .pd-page {
        --pd-card: var(--card, #ffffff);
        --pd-bg: var(--bg, #f6f8fb);
        --pd-text: var(--text, #0f172a);
        --pd-muted: var(--muted, #64748b);
        --pd-line: var(--line, #e2e8f0);
        --pd-brand: var(--brand, #25346f);
        --pd-blue: var(--brand2, #0ea5e9);
        --pd-green: var(--green, #16a34a);
        --pd-amber: var(--amber, #d97706);
        --pd-red: var(--red, #dc2626);
        --pd-purple: var(--brand, #25346f);
        --pd-soft: color-mix(in srgb, var(--pd-card) 94%, var(--pd-bg));
        --pd-softer: color-mix(in srgb, var(--pd-card) 88%, var(--pd-bg));
        --pd-shadow: var(--shadow, 0 8px 24px rgba(15, 23, 42, .045));
        width: 100%;
        max-width: none;
        margin: 0;
        display: grid;
        gap: 12px;
        color: var(--pd-text);
        overflow-x: hidden;
        min-width: 0;
        padding-bottom: 8px;
    }

    .pd-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        align-items: center;
        min-width: 0;
        padding: 4px 2px 2px;
        background: transparent;
        border: 0;
        box-shadow: none;
    }

    .pd-title {
        min-width: 0;
    }

    .pd-eyebrow {
        display: none;
    }

    .pd-title h2 {
        margin: 0;
        color: var(--pd-text);
        font-size: clamp(17px, 1.55vw, 21px);
        line-height: 1.18;
        font-weight: 650;
        letter-spacing: -.02em;
        overflow-wrap: anywhere;
    }

    .pd-title p {
        max-width: 760px;
        margin: 5px 0 0;
        color: var(--pd-muted);
        font-size: 12px;
        line-height: 1.45;
        font-weight: 400;
        overflow-wrap: anywhere;
    }

    .pd-toolbar {
        display: flex;
        align-items: end;
        justify-content: flex-end;
        gap: 7px;
        min-width: 0;
        flex-wrap: nowrap;
    }

    .pd-filter {
        display: grid;
        gap: 3px;
        min-width: 122px;
    }

    .pd-filter span {
        color: var(--pd-muted);
        font-size: 9px;
        line-height: 1.1;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .pd-filter input {
        width: 100%;
        min-width: 0;
        height: 32px;
        border: 1px solid var(--pd-line);
        border-radius: 6px;
        background: var(--pd-card);
        color: var(--pd-text);
        padding: 0 9px;
        font-size: 11px;
        outline: none;
        transition: border-color .15s ease, box-shadow .15s ease;
    }

    .pd-filter input:focus {
        border-color: color-mix(in srgb, var(--pd-brand) 38%, var(--pd-line));
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--pd-brand) 14%, transparent);
    }

    .pd-summary-strip,
    .pd-kpis,
    .pd-analytics,
    .pd-split,
    .pd-table-grid {
        min-width: 0;
    }

    .pd-summary-strip {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 9px;
    }

    .pd-mini,
    .pd-kpi,
    .pd-card {
        min-width: 0;
        border: 1px solid var(--pd-line);
        border-radius: 8px;
        background: var(--pd-card);
        box-shadow: var(--pd-shadow);
    }

    .pd-mini {
        padding: 10px 11px;
        display: grid;
        gap: 4px;
        border-left: 3px solid color-mix(in srgb, var(--pd-brand) 55%, var(--pd-line));
    }

    .pd-mini span,
    .pd-kpi span,
    .pd-info-label {
        color: var(--pd-muted);
        font-size: 9.5px;
        line-height: 1.15;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
        overflow-wrap: anywhere;
    }

    .pd-mini strong {
        color: var(--pd-text);
        font-size: 12px;
        line-height: 1.2;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .pd-kpis {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(148px, 1fr));
        gap: 9px;
    }

    .pd-kpi {
        --pd-accent: var(--pd-brand);
        display: grid;
        gap: 4px;
        padding: 10px 11px;
        text-align: left;
        cursor: pointer;
        min-height: 84px;
        border-color: color-mix(in srgb, var(--pd-accent) 18%, var(--pd-line));
        background:
            linear-gradient(180deg, color-mix(in srgb, var(--pd-accent) 7%, var(--pd-card)), var(--pd-card) 58%),
            var(--pd-card);
        transition: border-color .15s ease, background .15s ease, transform .15s ease, box-shadow .15s ease;
        position: relative;
        overflow: hidden;
    }

    .pd-kpi::before {
        content: "";
        position: absolute;
        left: 0;
        top: 0;
        width: 3px;
        height: 100%;
        background: var(--pd-accent);
    }

    .pd-kpi.blue { --pd-accent: var(--pd-blue); }
    .pd-kpi.green { --pd-accent: var(--pd-green); }
    .pd-kpi.amber { --pd-accent: var(--pd-amber); }
    .pd-kpi.red { --pd-accent: var(--pd-red); }
    .pd-kpi.purple { --pd-accent: var(--pd-purple); }

    .pd-kpi:hover {
        transform: translateY(-1px);
        border-color: color-mix(in srgb, var(--pd-accent) 42%, var(--pd-line));
        box-shadow: 0 10px 26px color-mix(in srgb, var(--pd-accent) 10%, transparent);
    }

    .pd-kpi strong {
        color: var(--pd-text);
        font-size: clamp(18px, 2vw, 24px);
        line-height: 1;
        font-weight: 650;
        letter-spacing: -.02em;
        overflow-wrap: anywhere;
    }

    .pd-kpi em {
        color: var(--pd-muted);
        font-style: normal;
        font-size: 11px;
        line-height: 1.25;
        font-weight: 400;
        overflow-wrap: anywhere;
    }

    .pd-analytics {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .pd-card {
        overflow: hidden;
    }

    .pd-card-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
        align-items: center;
        padding: 12px 14px;
        border-bottom: 1px solid var(--pd-line);
        background: var(--pd-soft);
    }

    .pd-card-title {
        color: var(--pd-text);
        font-size: 14px;
        line-height: 1.2;
        font-weight: 620;
        overflow-wrap: anywhere;
    }

    .pd-card-subtitle {
        margin-top: 3px;
        color: var(--pd-muted);
        font-size: 11.5px;
        line-height: 1.35;
        font-weight: 400;
        overflow-wrap: anywhere;
    }

    .pd-pie-layout {
        --c1: var(--pd-blue);
        --c2: var(--pd-green);
        --c3: var(--pd-amber);
        display: grid;
        grid-template-columns: 164px minmax(0, 1fr);
        gap: 14px;
        align-items: center;
        padding: 14px;
        min-width: 0;
        background: linear-gradient(135deg, color-mix(in srgb, var(--c1) 5%, var(--pd-card)), var(--pd-card) 56%);
    }

    .pd-pie {
        --d1: 0deg;
        --d2: 0deg;
        width: 164px;
        height: 164px;
        border-radius: 50%;
        display: grid;
        place-items: center;
        background: conic-gradient(var(--c1) 0 var(--d1), var(--c2) var(--d1) var(--d2), var(--c3) var(--d2) 360deg);
        border: 1px solid color-mix(in srgb, var(--c1) 22%, var(--pd-line));
        box-shadow: 0 14px 32px color-mix(in srgb, var(--c1) 12%, transparent);
        flex: 0 0 auto;
    }

    .pd-pie.is-empty {
        background: var(--pd-soft);
        box-shadow: none;
    }

    .pd-pie span {
        width: 88px;
        height: 88px;
        border-radius: 50%;
        background: var(--pd-card);
        border: 1px solid var(--pd-line);
        display: grid;
        place-items: center;
        align-content: center;
        box-shadow: 0 8px 18px color-mix(in srgb, var(--pd-text) 8%, transparent);
    }

    .pd-pie strong {
        color: var(--pd-text);
        font-size: 21px;
        line-height: 1;
        font-weight: 650;
    }

    .pd-pie em {
        margin-top: 4px;
        color: var(--pd-muted);
        font-size: 9.5px;
        line-height: 1.1;
        font-style: normal;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: .04em;
    }

    .pd-legend {
        display: grid;
        gap: 8px;
        min-width: 0;
    }

    .pd-legend-row {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        gap: 8px;
        align-items: center;
        min-width: 0;
        padding: 8px 9px;
        border: 1px solid var(--pd-line);
        border-radius: 7px;
        background: color-mix(in srgb, var(--pd-card) 92%, var(--pd-bg));
    }

    .pd-dot {
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--c1);
    }

    .pd-dot.is-2 { background: var(--c2); }
    .pd-dot.is-3 { background: var(--c3); }

    .pd-legend-row span {
        color: var(--pd-text);
        font-size: 12px;
        line-height: 1.2;
        font-weight: 500;
        overflow-wrap: anywhere;
    }

    .pd-legend-row strong {
        color: var(--pd-text);
        font-size: 12px;
        line-height: 1.2;
        font-weight: 650;
        white-space: nowrap;
    }

    .pd-legend-row small {
        color: var(--pd-muted);
        font-size: 10.5px;
        font-weight: 500;
    }

    .pd-split {
        display: grid;
        grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
        gap: 10px;
    }

    .pd-body {
        padding: 12px;
        min-width: 0;
    }

    .pd-flow-list,
    .pd-action-list,
    .pd-score-list {
        display: grid;
        gap: 7px;
        min-width: 0;
    }

    .pd-flow-row,
    .pd-action-row,
    .pd-score-row {
        --pd-row-accent: var(--pd-brand);
        min-width: 0;
        border: 1px solid color-mix(in srgb, var(--pd-row-accent) 14%, var(--pd-line));
        border-radius: 7px;
        background: color-mix(in srgb, var(--pd-row-accent) 4%, var(--pd-card));
        padding: 9px 10px;
    }

    .pd-flow-row.blue,
    .pd-action-row.blue { --pd-row-accent: var(--pd-blue); }
    .pd-flow-row.green,
    .pd-action-row.green { --pd-row-accent: var(--pd-green); }
    .pd-flow-row.amber,
    .pd-action-row.amber { --pd-row-accent: var(--pd-amber); }
    .pd-flow-row.red,
    .pd-action-row.red { --pd-row-accent: var(--pd-red); }
    .pd-flow-row.purple,
    .pd-action-row.purple { --pd-row-accent: var(--pd-purple); }

    .pd-flow-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 9px;
        align-items: center;
        cursor: pointer;
    }

    .pd-flow-row span,
    .pd-action-row span,
    .pd-score-row span {
        color: var(--pd-text);
        font-size: 12px;
        line-height: 1.2;
        font-weight: 560;
        overflow-wrap: anywhere;
    }

    .pd-flow-row strong,
    .pd-action-row strong,
    .pd-score-row strong {
        color: var(--pd-text);
        font-size: 12px;
        line-height: 1.2;
        font-weight: 650;
        white-space: nowrap;
    }

    .pd-progress {
        grid-column: 1 / -1;
        display: block;
        width: 100%;
        height: 5px;
        border-radius: 999px;
        overflow: hidden;
        background: color-mix(in srgb, var(--pd-row-accent, var(--pd-brand)) 12%, var(--pd-softer));
    }

    .pd-progress b {
        display: block;
        height: 100%;
        border-radius: inherit;
        background: var(--pd-row-accent, var(--pd-brand));
    }

    .pd-action-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 8px;
        align-items: center;
        text-align: left;
        cursor: pointer;
    }

    .pd-score-row {
        display: grid;
        gap: 7px;
    }

    .pd-score-row > div {
        display: flex;
        justify-content: space-between;
        gap: 8px;
        min-width: 0;
    }

    .pd-insights {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .pd-info-card {
        border: 1px solid var(--pd-line);
        border-radius: 8px;
        background: var(--pd-card);
        box-shadow: var(--pd-shadow);
        padding: 12px;
        min-width: 0;
        display: grid;
        gap: 8px;
        border-top: 3px solid color-mix(in srgb, var(--pd-brand) 70%, var(--pd-line));
    }

    .pd-info-card strong {
        color: var(--pd-text);
        font-size: 13px;
        line-height: 1.25;
        font-weight: 620;
        overflow-wrap: anywhere;
    }

    .pd-info-card p {
        margin: 0;
        color: var(--pd-muted);
        font-size: 11.5px;
        line-height: 1.4;
        overflow-wrap: anywhere;
    }

    .pd-table-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }

    .pd-table-wrap {
        width: 100%;
        min-width: 0;
        overflow-x: hidden;
    }

    .pd-table-wrap::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    .pd-table-wrap::-webkit-scrollbar-thumb {
        background: color-mix(in srgb, var(--pd-text) 24%, transparent);
        border-radius: 999px;
    }

    .pd-table {
        width: 100%;
        min-width: 0;
        border-collapse: collapse;
        table-layout: fixed;
    }

    .pd-table th,
    .pd-table td {
        border-bottom: 1px solid var(--pd-line);
        padding: 8px 10px;
        text-align: left;
        vertical-align: top;
        color: var(--pd-text);
        font-size: 11.5px;
        line-height: 1.35;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .pd-table th {
        background: var(--pd-soft);
        color: var(--pd-muted);
        font-size: 9.5px;
        line-height: 1.15;
        font-weight: 600;
        letter-spacing: .04em;
        text-transform: uppercase;
    }

    .pd-table tr:last-child td {
        border-bottom: 0;
    }

    .pd-table td strong {
        display: block;
        color: var(--pd-text);
        font-size: 11.8px;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .pd-table td small {
        display: block;
        margin-top: 2px;
        color: var(--pd-muted);
        font-size: 10.5px;
        line-height: 1.25;
        overflow-wrap: anywhere;
    }

    .pd-status {
        display: inline-flex;
        max-width: 100%;
        min-height: 22px;
        align-items: center;
        border: 1px solid var(--pd-line);
        border-radius: 999px;
        background: var(--pd-soft);
        color: var(--pd-text);
        padding: 4px 7px;
        font-size: 10.5px;
        line-height: 1.1;
        font-weight: 520;
        white-space: normal;
        overflow-wrap: anywhere;
    }

    .pd-status.green {
        color: var(--pd-green);
        border-color: color-mix(in srgb, var(--pd-green) 26%, var(--pd-line));
        background: color-mix(in srgb, var(--pd-green) 8%, var(--pd-card));
    }

    .pd-status.amber,
    .pd-status.yellow,
    .pd-status.orange {
        color: var(--pd-amber);
        border-color: color-mix(in srgb, var(--pd-amber) 26%, var(--pd-line));
        background: color-mix(in srgb, var(--pd-amber) 8%, var(--pd-card));
    }

    .pd-status.red {
        color: var(--pd-red);
        border-color: color-mix(in srgb, var(--pd-red) 24%, var(--pd-line));
        background: color-mix(in srgb, var(--pd-red) 7%, var(--pd-card));
    }

    .pd-status.blue {
        color: var(--pd-blue);
        border-color: color-mix(in srgb, var(--pd-blue) 24%, var(--pd-line));
        background: color-mix(in srgb, var(--pd-blue) 7%, var(--pd-card));
    }

    .pd-empty {
        display: grid;
        gap: 6px;
        place-content: center;
        min-height: 132px;
        border: 1px dashed color-mix(in srgb, var(--pd-brand) 18%, var(--pd-line));
        border-radius: 8px;
        background: linear-gradient(180deg, color-mix(in srgb, var(--pd-brand) 4%, var(--pd-card)), var(--pd-card));
        padding: 18px 12px;
        text-align: center;
        color: var(--pd-muted);
        font-size: 12px;
        line-height: 1.4;
    }

    .pd-empty strong {
        display: block;
        color: var(--pd-text);
        font-size: 13px;
        font-weight: 650;
        margin-bottom: 0;
    }

    .pd-empty span {
        display: block;
        max-width: 320px;
        margin: 0 auto;
        color: var(--pd-muted);
        font-size: 12px;
        line-height: 1.45;
    }

    .pd-guide-list {
        display: grid;
        gap: 8px;
    }

    .pd-guide-row {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        align-items: center;
        width: 100%;
        text-align: left;
        border: 1px solid var(--pd-line);
        border-radius: 8px;
        background: var(--pd-soft);
        color: var(--pd-text);
        padding: 10px 12px;
        cursor: pointer;
        transition: border-color .15s ease, background .15s ease, transform .15s ease;
    }

    .pd-guide-row:hover {
        transform: translateY(-1px);
        border-color: color-mix(in srgb, var(--pd-brand) 28%, var(--pd-line));
        background: color-mix(in srgb, var(--pd-brand) 5%, var(--pd-card));
    }

    .pd-guide-row span {
        font-size: 12.5px;
        font-weight: 550;
        line-height: 1.35;
        overflow-wrap: anywhere;
    }

    .pd-guide-row strong {
        min-width: 28px;
        text-align: right;
        font-size: 13px;
        font-weight: 700;
        color: var(--pd-brand);
    }

    .pd-score-compact {
        display: grid;
        gap: 10px;
        padding: 2px 0;
    }

    .pd-refresh-icon {
        display: inline-block;
        width: 10px;
        height: 10px;
        border: 2px solid currentColor;
        border-left-color: transparent;
        border-radius: 50%;
        margin-right: 5px;
        vertical-align: -1px;
    }

    .pd-page.is-refreshing .pd-refresh-icon {
        animation: pdSpin .75s linear infinite;
    }

    @keyframes pdSpin {
        to { transform: rotate(360deg); }
    }

    @media (max-width: 1180px) {
        .pd-summary-strip {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }

        .pd-kpis {
            grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        }

        .pd-pie-layout {
            grid-template-columns: 144px minmax(0, 1fr);
        }

        .pd-pie {
            width: 144px;
            height: 144px;
        }
    }

    @media (max-width: 980px) {
        .pd-head,
        .pd-analytics,
        .pd-split,
        .pd-insights,
        .pd-table-grid {
            grid-template-columns: 1fr;
        }

        .pd-toolbar {
            justify-content: flex-start;
            flex-wrap: wrap;
        }

        .pd-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    @media (max-width: 640px) {
        .pd-page {
            gap: 10px;
        }

        .pd-title p {
            display: none;
        }

        .pd-summary-strip {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .pd-toolbar {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            width: 100%;
        }

        .pd-filter {
            min-width: 0;
        }

        .pd-toolbar .proc-secondary-btn,
        .pd-toolbar .proc-primary-btn {
            width: 100%;
            min-height: 31px;
            padding: 6px 8px;
            font-size: 11px;
        }

        .pd-kpis {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 7px;
        }

        .pd-kpi {
            min-height: 78px;
            padding: 9px 10px;
        }

        .pd-kpi strong {
            font-size: 18px;
        }

        .pd-pie-layout {
            grid-template-columns: 1fr;
            justify-items: center;
            padding: 12px;
        }

        .pd-legend {
            width: 100%;
        }

        .pd-card-head {
            grid-template-columns: 1fr;
            padding: 10px;
        }

        .pd-body {
            padding: 10px;
        }

        .pd-table th,
        .pd-table td {
            padding: 7px 8px;
            font-size: 10.8px;
        }
    }

    @media (max-width: 420px) {
        .pd-kpis {
            grid-template-columns: 1fr;
        }

        .pd-toolbar {
            grid-template-columns: 1fr;
        }
    }
</style>

<div id="procDashboardRoot" class="pd-page" data-proc-dashboard-loaded="1">
    <section class="pd-head">
        <div class="pd-title">
            <span class="pd-eyebrow">Procurement Analytics</span>
            <h2>Procurement Dashboard</h2>
            <p><?= proc_safe($healthSummary); ?> · Updated <?= proc_safe($dashboard['generated_at'] ?? date('Y-m-d H:i:s')); ?></p>
        </div>
        <div class="pd-toolbar">
            <label class="pd-filter">
                <span>From</span>
                <input type="date" id="procDashDateFrom" value="<?= proc_safe($dashFilters['date_from'] ?? ''); ?>">
            </label>
            <label class="pd-filter">
                <span>To</span>
                <input type="date" id="procDashDateTo" value="<?= proc_safe($dashFilters['date_to'] ?? ''); ?>">
            </label>
            <button class="proc-secondary-btn" type="button" id="procDashApplyFilter">Apply</button>
            <button class="proc-primary-btn" type="button" id="procDashRefresh" title="Refresh dashboard"><span class="pd-refresh-icon" aria-hidden="true"></span>Refresh</button>
        </div>
    </section>

    <section class="pd-summary-strip" aria-label="Dashboard summary">
        <?php foreach ($summaryTiles as $tile): ?>
            <div class="pd-mini"><span><?= proc_safe($tile['label']); ?></span><strong><?= proc_safe($tile['value']); ?></strong></div>
        <?php endforeach; ?>
    </section>

    <section class="pd-kpis" aria-label="Procurement KPIs">
        <?php foreach ($kpiCards as $metric): ?>
            <button class="pd-kpi <?= proc_safe($metric['tone'] ?? 'blue'); ?>" type="button" data-proc-go-page="<?= proc_safe($metric['page']); ?>">
                <span><?= proc_safe($metric['label']); ?></span>
                <strong><?= proc_safe($metric['value']); ?></strong>
                <em><?= proc_safe($metric['note']); ?></em>
            </button>
        <?php endforeach; ?>
    </section>

    <section class="pd-analytics" aria-label="Procurement analytics">
        <?php if ($hasFinance): ?>
        <article class="pd-card">
            <header class="pd-card-head">
                <div>
                    <div class="pd-card-title">Finance Handoff Status</div>
                    <div class="pd-card-subtitle">Pending, approved, and rejected finance decisions.</div>
                </div>
                <button class="proc-secondary-btn" type="button" data-proc-go-page="finance-handoff">Finance</button>
            </header>
            <div class="pd-pie-layout" style="--c1:var(--pd-amber);--c2:var(--pd-green);--c3:var(--pd-red);">
                <div class="pd-pie <?= $financeTotal <= 0 ? 'is-empty' : ''; ?>" style="--d1:<?= proc_safe($financeD1); ?>deg;--d2:<?= proc_safe($financeD2); ?>deg;">
                    <span><strong><?= (int) $financeTotal; ?></strong><em>Total</em></span>
                </div>
                <div class="pd-legend">
                    <?php foreach ($financePie as $i => $seg): ?>
                        <div class="pd-legend-row">
                            <i class="pd-dot is-<?= (int) ($i + 1); ?>"></i>
                            <span><?= proc_safe($seg['label']); ?> <small><?= proc_dash_pct(proc_dash_share($seg['value'], $financeTotal)); ?></small></span>
                            <strong><?= (int) $seg['value']; ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>
        <?php else: ?>
        <article class="pd-card">
            <header class="pd-card-head">
                <div>
                    <div class="pd-card-title">Workflow Conversion</div>
                    <div class="pd-card-subtitle">Operational rates across the procurement cycle.</div>
                </div>
                <button class="proc-secondary-btn" type="button" data-proc-go-page="sourcing">Workspace</button>
            </header>
            <div class="pd-body pd-score-compact">
                <?php foreach ($rateCards as $rate): ?>
                    <div class="pd-score-row">
                        <div><span><?= proc_safe($rate['label']); ?></span><strong><?= proc_dash_pct($rate['value']); ?></strong></div>
                        <i class="pd-progress"><b style="width:<?= proc_safe(proc_dash_width($rate['value'])); ?>%"></b></i>
                    </div>
                <?php endforeach; ?>
            </div>
        </article>
        <?php endif; ?>

        <article class="pd-card">
            <header class="pd-card-head">
                <div>
                    <div class="pd-card-title">Vendor Email Status</div>
                    <div class="pd-card-subtitle">Sent, pending, and failed PO email outcomes.</div>
                </div>
                <button class="proc-secondary-btn" type="button" data-proc-go-page="purchase-orders">POs</button>
            </header>
            <div class="pd-pie-layout" style="--c1:var(--pd-green);--c2:var(--pd-amber);--c3:var(--pd-red);">
                <div class="pd-pie <?= $emailTotal <= 0 ? 'is-empty' : ''; ?>" style="--d1:<?= proc_safe($emailD1); ?>deg;--d2:<?= proc_safe($emailD2); ?>deg;">
                    <span><strong><?= (int) $emailTotal; ?></strong><em>Total</em></span>
                </div>
                <div class="pd-legend">
                    <?php foreach ($emailPie as $i => $seg): ?>
                        <div class="pd-legend-row">
                            <i class="pd-dot is-<?= (int) ($i + 1); ?>"></i>
                            <span><?= proc_safe($seg['label']); ?> <small><?= proc_dash_pct(proc_dash_share($seg['value'], $emailTotal)); ?></small></span>
                            <strong><?= (int) $seg['value']; ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </article>
    </section>

    <section class="pd-split">
        <article class="pd-card">
            <header class="pd-card-head">
                <div>
                    <div class="pd-card-title">Procurement Pipeline</div>
                    <div class="pd-card-subtitle">Current flow distribution by stage.</div>
                </div>
                <button class="proc-secondary-btn" type="button" data-proc-go-page="sourcing">Workspace</button>
            </header>
            <div class="pd-body">
                <?php if (empty($pipeline)): ?>
                    <div class="pd-empty"><strong>No workflow data</strong><span>Records will appear after procurement activity starts.</span></div>
                <?php else: ?>
                    <div class="pd-flow-list">
                        <?php foreach ($pipeline as $stage): ?>
                            <?php $share = ((int) ($stage['count'] ?? 0) / $totalPipeline) * 100; ?>
                            <button type="button" class="pd-flow-row <?= proc_safe($stage['tone'] ?? 'blue'); ?>" data-proc-go-page="<?= proc_safe($stage['page'] ?? 'dashboard'); ?>">
                                <span><?= proc_safe($stage['label'] ?? '-'); ?></span>
                                <strong><?= (int) ($stage['count'] ?? 0); ?> · <?= proc_dash_pct($share); ?></strong>
                                <i class="pd-progress"><b style="width:<?= proc_safe(proc_dash_width($share)); ?>%"></b></i>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>

        <article class="pd-card">
            <header class="pd-card-head">
                <div>
                    <div class="pd-card-title"><?= empty($queue) ? 'Recommended Next Steps' : 'Action Required'; ?></div>
                    <div class="pd-card-subtitle"><?= empty($queue) ? 'Keep the procurement cycle moving.' : 'Items blocking the next step.'; ?></div>
                </div>
            </header>
            <div class="pd-body">
                <?php if (!empty($queue)): ?>
                    <div class="pd-action-list">
                        <?php foreach ($queue as $item): ?>
                            <button type="button" class="pd-action-row <?= proc_safe($item['tone'] ?? 'blue'); ?>" data-proc-go-page="<?= proc_safe($item['page'] ?? 'dashboard'); ?>">
                                <span><?= proc_safe($item['label'] ?? '-'); ?></span>
                                <strong><?= (int) ($item['count'] ?? 0); ?></strong>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="pd-guide-list">
                        <?php foreach ($guidedSteps as $item): ?>
                            <button type="button" class="pd-guide-row" data-proc-go-page="<?= proc_safe($item['page'] ?? 'dashboard'); ?>">
                                <span><?= proc_safe($item['label'] ?? '-'); ?></span>
                                <strong><?= (int) ($item['count'] ?? 0); ?></strong>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </article>
    </section>

    <section class="pd-insights">
        <article class="pd-info-card">
            <span class="pd-info-label">Vendor Performance</span>
            <strong><?= (int) ($vendorHealth['total'] ?? 0); ?> vendors · <?= proc_safe(number_format((float) ($vendorHealth['average_rating'] ?? 0), 1)); ?>/5 avg rating</strong>
            <p><?= (int) ($vendorHealth['compliant'] ?? 0); ?> compliant · <?= (int) ($vendorHealth['high_risk'] ?? 0); ?> high risk · response rate <?= proc_dash_pct($vendorPerformance['response_rate'] ?? 0); ?></p>
        </article>
        <article class="pd-info-card">
            <span class="pd-info-label">Best Quotation</span>
            <?php if (empty($bestQuote)): ?>
                <strong>No quotation received</strong>
                <p>Vendor submissions will appear after RFQ response.</p>
            <?php else: ?>
                <strong><?= proc_safe($bestQuote['vendor_name'] ?? 'Vendor'); ?> · <?= proc_money($bestQuote['total_amount'] ?? 0); ?></strong>
                <p><?= proc_safe($bestQuote['quotation_no'] ?? '-'); ?> · Score <?= proc_safe(number_format((float) ($bestQuote['comparison_score'] ?? 0), 1)); ?> · <?= (int) ($bestQuote['delivery_days'] ?? 0); ?> delivery days</p>
            <?php endif; ?>
        </article>
    </section>

    <?php if ($hasFinance): ?>
    <section class="pd-card">
        <header class="pd-card-head">
            <div>
                <div class="pd-card-title">Performance Scorecard</div>
                <div class="pd-card-subtitle">Operational rates from RFQ response to vendor compliance.</div>
            </div>
        </header>
        <div class="pd-body pd-score-list">
            <?php foreach ($rateCards as $rate): ?>
                <div class="pd-score-row">
                    <div><span><?= proc_safe($rate['label']); ?></span><strong><?= proc_dash_pct($rate['value']); ?></strong></div>
                    <i class="pd-progress"><b style="width:<?= proc_safe(proc_dash_width($rate['value'])); ?>%"></b></i>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <section class="pd-table-grid">
        <article class="pd-card">
            <header class="pd-card-head"><div><div class="pd-card-title">Latest Purchase Orders</div><div class="pd-card-subtitle">Recently generated POs.</div></div><button class="proc-secondary-btn" type="button" data-proc-go-page="purchase-orders">View All</button></header>
            <?php if (empty($tableLatestPos)): ?>
                <div class="pd-body"><div class="pd-empty"><strong>No purchase orders</strong><span><?= $hasFinance ? 'Approved finance handoffs generate PO records.' : 'Approved awards generate PO records.'; ?></span></div></div>
            <?php else: ?>
                <div class="pd-table-wrap"><table class="pd-table"><thead><tr><th>PO</th><th>Vendor</th><th>Amount</th><th>Status</th></tr></thead><tbody>
                    <?php foreach (array_slice($tableLatestPos, 0, 6) as $row): ?>
                        <tr>
                            <td><strong><?= proc_safe($row['po_no'] ?? '-'); ?></strong><small><?= proc_safe($row['request_no'] ?? ''); ?></small></td>
                            <td><?= proc_safe($row['vendor_name'] ?? 'Vendor'); ?></td>
                            <td><?= proc_money($row['total_amount'] ?? 0); ?></td>
                            <td><span class="pd-status <?= proc_safe(proc_tone($row['vendor_send_status'] ?? $row['po_status'] ?? 'pending')); ?>"><?= proc_safe(proc_label($row['vendor_send_status'] ?? $row['po_status'] ?? 'pending')); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </article>

        <article class="pd-card">
            <header class="pd-card-head"><div><div class="pd-card-title">Latest Quotations</div><div class="pd-card-subtitle">Recent vendor quote submissions.</div></div><button class="proc-secondary-btn" type="button" data-proc-go-page="quotations">View All</button></header>
            <?php if (empty($tableLatestQuotes)): ?>
                <div class="pd-body"><div class="pd-empty"><strong>No quotations</strong><span>Vendor quotes appear after RFQ responses.</span></div></div>
            <?php else: ?>
                <div class="pd-table-wrap"><table class="pd-table"><thead><tr><th>Quote</th><th>Vendor</th><th>Amount</th><th>Status</th></tr></thead><tbody>
                    <?php foreach (array_slice($tableLatestQuotes, 0, 6) as $row): ?>
                        <tr>
                            <td><strong><?= proc_safe($row['quotation_no'] ?? '-'); ?></strong><small><?= proc_safe($row['request_no'] ?? ''); ?></small></td>
                            <td><?= proc_safe($row['vendor_name'] ?? 'Vendor'); ?></td>
                            <td><?= proc_money($row['total_amount'] ?? 0); ?></td>
                            <td><span class="pd-status <?= proc_safe(proc_tone($row['quotation_status'] ?? 'received')); ?>"><?= proc_safe(proc_label($row['quotation_status'] ?? 'received')); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </article>

        <?php if ($hasFinance): ?>
        <article class="pd-card">
            <header class="pd-card-head"><div><div class="pd-card-title">Pending Finance Handoffs</div><div class="pd-card-subtitle">Quotations waiting on finance.</div></div><button class="proc-secondary-btn" type="button" data-proc-go-page="finance-handoff">Finance</button></header>
            <?php if (empty($tablePendingFinance)): ?>
                <div class="pd-body"><div class="pd-empty"><strong>No pending finance</strong><span>Selected quotations sent to finance appear here.</span></div></div>
            <?php else: ?>
                <div class="pd-table-wrap"><table class="pd-table"><thead><tr><th>Request</th><th>Vendor</th><th>Amount</th><th>Status</th></tr></thead><tbody>
                    <?php foreach (array_slice($tablePendingFinance, 0, 6) as $row): ?>
                        <tr>
                            <td><strong><?= proc_safe($row['request_no'] ?? '-'); ?></strong><small><?= proc_safe($row['handoff_no'] ?? ''); ?></small></td>
                            <td><?= proc_safe($row['vendor_name'] ?? 'Vendor'); ?></td>
                            <td><?= proc_money($row['amount'] ?? $row['quotation_total_amount'] ?? 0); ?></td>
                            <td><span class="pd-status <?= proc_safe(proc_tone($row['finance_status'] ?? 'pending')); ?>"><?= proc_safe(proc_label($row['finance_status'] ?? 'pending')); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </article>
        <?php endif; ?>

        <?php if ($hasInventory): ?>
        <article class="pd-card">
            <header class="pd-card-head"><div><div class="pd-card-title">Inventory Sync Pending</div><div class="pd-card-subtitle">POs waiting for inventory update.</div></div><button class="proc-secondary-btn" type="button" data-proc-go-page="purchase-orders">POs</button></header>
            <?php if (empty($tableInventoryPending)): ?>
                <div class="pd-body"><div class="pd-empty"><strong>All POs synced</strong><span>Purchase orders pending inventory sync appear here.</span></div></div>
            <?php else: ?>
                <div class="pd-table-wrap"><table class="pd-table"><thead><tr><th>PO</th><th>Request</th><th>Vendor</th><th>Status</th></tr></thead><tbody>
                    <?php foreach (array_slice($tableInventoryPending, 0, 6) as $row): ?>
                        <tr>
                            <td><strong><?= proc_safe($row['po_no'] ?? '-'); ?></strong></td>
                            <td><?= proc_safe($row['request_no'] ?? '-'); ?></td>
                            <td><?= proc_safe($row['vendor_name'] ?? 'Vendor'); ?></td>
                            <td><span class="pd-status <?= proc_safe(proc_tone($row['inventory_send_status'] ?? 'pending')); ?>"><?= proc_safe(proc_label($row['inventory_send_status'] ?? 'pending')); ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody></table></div>
            <?php endif; ?>
        </article>
        <?php endif; ?>
    </section>

    <section class="pd-card">
        <header class="pd-card-head">
            <div>
                <div class="pd-card-title">Recent Workflow Audit</div>
                <div class="pd-card-subtitle">Latest procurement activity log events.</div>
            </div>
        </header>
        <div class="pd-body">
            <?php if (empty($timeline)): ?>
                <div class="pd-empty"><strong>No activity yet</strong><span>Workflow events appear here automatically.</span></div>
            <?php else: ?>
                <div class="pd-flow-list">
                    <?php foreach (array_slice($timeline, 0, 8) as $row): ?>
                        <div class="pd-flow-row" style="cursor:default">
                            <span><?= proc_safe($row['event_title'] ?? 'Event'); ?><small style="display:block;color:var(--pd-muted);font-size:10.5px;margin-top:2px;"><?= proc_safe($row['request_no'] ?? ''); ?> · <?= proc_safe($row['event_note'] ?? ''); ?></small></span>
                            <strong><?= proc_safe(proc_dash_date($row['created_at'] ?? '')); ?></strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<script>
(function () {
    function syncDashUrl() {
        var from = document.getElementById('procDashDateFrom');
        var to = document.getElementById('procDashDateTo');
        var params;

        try {
            params = new URLSearchParams(window.location.search || '');
        } catch (e) {
            return;
        }

        if (from && from.value) {
            params.set('date_from', from.value);
        } else {
            params.delete('date_from');
        }

        if (to && to.value) {
            params.set('date_to', to.value);
        } else {
            params.delete('date_to');
        }

        var qs = params.toString();
        window.history.replaceState({}, '', window.location.pathname + (qs ? ('?' + qs) : ''));
    }

    function setDashRefreshing(on) {
        var root = document.getElementById('procDashboardRoot');
        var btn = document.getElementById('procDashRefresh');
        if (root) root.classList.toggle('is-refreshing', !!on);
        if (btn) btn.disabled = !!on;
    }

    function refreshDashboard() {
        syncDashUrl();
        setDashRefreshing(true);

        if (typeof window.procRefreshCurrentPage === 'function') {
            window.procRefreshCurrentPage()
                .catch(function () {})
                .finally(function () {
                    setDashRefreshing(false);
                });
            return;
        }

        setDashRefreshing(false);
    }

    var applyBtn = document.getElementById('procDashApplyFilter');
    var refreshBtn = document.getElementById('procDashRefresh');
    if (applyBtn) applyBtn.addEventListener('click', refreshDashboard);
    if (refreshBtn) refreshBtn.addEventListener('click', refreshDashboard);

    window.procInitDashboard = refreshDashboard;
})();
</script>
