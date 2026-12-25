<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$quotes = isset($quotations) && is_array($quotations) ? $quotations : array();
$hasFinance = !empty($has_finance);
if (isset($integration_capabilities['finance']['use_erp_bridge'])) {
    $hasFinance = !empty($integration_capabilities['finance']['use_erp_bridge']);
}
$approveLabel = $hasFinance ? 'Send to Finance' : 'Approve Award';
$approveNavLabel = $hasFinance ? 'Finance Handoff' : 'Purchase Orders';
$approveNavPage = $hasFinance ? 'finance-handoff' : 'purchase-orders';
$approveEmptyHint = $hasFinance
    ? 'Requests already sent to Finance are moved out of this list. Check Finance Handoff for submitted records.'
    : 'Awarding a quotation creates the purchase order and emails the vendor automatically. Open Purchase Orders to track vendor Accept / Reject.';

if (!function_exists('qt_safe')) {
    function qt_safe($value)
    {
        if (function_exists('proc_safe')) {
            return proc_safe($value);
        }

        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('qt_money')) {
    function qt_money($value)
    {
        return '₹' . number_format((float)$value, 2);
    }
}

if (!function_exists('qt_label')) {
    function qt_label($value)
    {
        return ucwords(str_replace('_', ' ', (string)$value));
    }
}

$requests = array();

foreach ($quotes as $quote) {
    $requestId = isset($quote['sourcing_request_id']) ? (int)$quote['sourcing_request_id'] : 0;
    $sourcingStatus = strtolower(trim((string)(isset($quote['sourcing_status']) ? $quote['sourcing_status'] : '')));
    $financeStatus = strtolower(trim((string)(isset($quote['finance_status']) ? $quote['finance_status'] : '')));
    $hasFinanceHandoff = isset($quote['finance_handoff_id']) && (int)$quote['finance_handoff_id'] > 0;

    if ($requestId <= 0) {
        continue;
    }

    if ($hasFinanceHandoff || in_array($sourcingStatus, array('finance_pending', 'finance_approved', 'finance_rejected', 'po_generation_ready', 'po_created', 'po_sent', 'purchase_order_created', 'completed', 'po_generated', 'po_sent_to_vendor'), true) || in_array($financeStatus, array('pending', 'submitted', 'sent', 'approved', 'rejected'), true)) {
        continue;
    }

    if (!isset($requests[$requestId])) {
        $requests[$requestId] = array(
            'id' => $requestId,
            'request_no' => isset($quote['request_no']) ? $quote['request_no'] : '-',
            'title' => isset($quote['sourcing_title']) ? $quote['sourcing_title'] : 'Procurement Request',
            'rfq_no' => isset($quote['rfq_no']) ? $quote['rfq_no'] : '-',
            'quotes' => array(),
            'selected' => null,
            'awarded' => false,
            'award_complete' => false,
            'line_items' => array(),
            'best_score' => 0
        );
    }

    $score = isset($quote['comparison_score']) ? (float)$quote['comparison_score'] : 0;

    if ($score > $requests[$requestId]['best_score']) {
        $requests[$requestId]['best_score'] = $score;
    }

    $quoteHasAward = false;
    $items = isset($quote['items']) && is_array($quote['items']) ? $quote['items'] : array();
    foreach ($items as $it) {
        $sid = isset($it['sourcing_item_id']) ? (int)$it['sourcing_item_id'] : 0;
        if ($sid > 0 && !isset($requests[$requestId]['line_items'][$sid])) {
            $requests[$requestId]['line_items'][$sid] = array(
                'sourcing_item_id' => $sid,
                'item_code' => isset($it['item_code']) ? $it['item_code'] : '',
                'item_name' => isset($it['item_name']) ? $it['item_name'] : 'Item',
                'uom' => isset($it['uom']) ? $it['uom'] : '',
                'options' => array(),
                'awarded_quotation_item_id' => 0
            );
        }

        if ($sid > 0) {
            $requests[$requestId]['line_items'][$sid]['options'][] = array(
                'quotation_item_id' => isset($it['id']) ? (int)$it['id'] : 0,
                'quotation_id' => isset($quote['id']) ? (int)$quote['id'] : 0,
                'vendor_name' => isset($quote['vendor_name']) ? $quote['vendor_name'] : 'Vendor',
                'unit_price' => isset($it['unit_price']) ? (float)$it['unit_price'] : 0,
                'line_total' => isset($it['line_total']) ? (float)$it['line_total'] : 0,
                'quoted_qty' => isset($it['quoted_qty']) ? $it['quoted_qty'] : 0,
                'line_comparison_score' => isset($it['line_comparison_score']) ? (float)$it['line_comparison_score'] : 0,
                'line_recommended_flag' => !empty($it['line_recommended_flag']) && (int)$it['line_recommended_flag'] === 1 ? 1 : 0
            );

            if (!empty($it['awarded_flag']) && (int)$it['awarded_flag'] === 1) {
                $quoteHasAward = true;
                $requests[$requestId]['awarded'] = true;
                $requests[$requestId]['line_items'][$sid]['awarded_quotation_item_id'] = isset($it['id']) ? (int)$it['id'] : 0;
            }
        }
    }

    if ((isset($quote['selected_flag']) && (int)$quote['selected_flag'] === 1) || $quoteHasAward) {
        if ($requests[$requestId]['selected'] === null || $quoteHasAward) {
            $requests[$requestId]['selected'] = $quote;
        }
    }

    $requests[$requestId]['quotes'][] = $quote;
}

foreach ($requests as $rid => $reqRow) {
    $lines = isset($reqRow['line_items']) ? $reqRow['line_items'] : array();

    // Fill any sourcing items that exist but were never quoted (blocks incomplete award).
    if (isset($sourcing_requests) && is_array($sourcing_requests)) {
        foreach ($sourcing_requests as $sr) {
            if ((int)(isset($sr['id']) ? $sr['id'] : 0) !== (int)$rid) {
                continue;
            }
            $srItems = isset($sr['items']) && is_array($sr['items']) ? $sr['items'] : array();
            foreach ($srItems as $sri) {
                $sid = isset($sri['id']) ? (int)$sri['id'] : 0;
                if ($sid <= 0 || isset($lines[$sid])) {
                    continue;
                }
                $lines[$sid] = array(
                    'sourcing_item_id' => $sid,
                    'item_code' => isset($sri['item_code']) ? $sri['item_code'] : '',
                    'item_name' => isset($sri['item_name']) ? $sri['item_name'] : 'Item',
                    'uom' => isset($sri['uom']) ? $sri['uom'] : '',
                    'options' => array(),
                    'awarded_quotation_item_id' => 0
                );
            }
        }
    }

    $requests[$rid]['line_items'] = $lines;

    // Sort vendor options per item by line score (best first) and mark recommended vendor.
    foreach ($requests[$rid]['line_items'] as $sidKey => $lineRow) {
        $opts = isset($lineRow['options']) && is_array($lineRow['options']) ? $lineRow['options'] : array();
        usort($opts, function ($a, $b) {
            $sa = isset($a['line_comparison_score']) ? (float)$a['line_comparison_score'] : 0;
            $sb = isset($b['line_comparison_score']) ? (float)$b['line_comparison_score'] : 0;
            if ($sa === $sb) {
                $pa = isset($a['unit_price']) ? (float)$a['unit_price'] : 0;
                $pb = isset($b['unit_price']) ? (float)$b['unit_price'] : 0;
                return $pa <=> $pb;
            }
            return $sb <=> $sa;
        });

        $bestVendor = '';
        $bestScore = 0;
        foreach ($opts as $opt) {
            if (!empty($opt['line_recommended_flag'])) {
                $bestVendor = isset($opt['vendor_name']) ? $opt['vendor_name'] : '';
                $bestScore = isset($opt['line_comparison_score']) ? (float)$opt['line_comparison_score'] : 0;
                break;
            }
        }
        if ($bestVendor === '' && !empty($opts[0])) {
            $bestVendor = isset($opts[0]['vendor_name']) ? $opts[0]['vendor_name'] : '';
            $bestScore = isset($opts[0]['line_comparison_score']) ? (float)$opts[0]['line_comparison_score'] : 0;
        }

        $requests[$rid]['line_items'][$sidKey]['options'] = $opts;
        $requests[$rid]['line_items'][$sidKey]['best_vendor_name'] = $bestVendor;
        $requests[$rid]['line_items'][$sidKey]['best_score'] = $bestScore;
    }

    $complete = !empty($lines);
    foreach ($lines as $line) {
        if (empty($line['awarded_quotation_item_id']) || empty($line['options'])) {
            $complete = false;
            break;
        }
    }
    $requests[$rid]['award_complete'] = $complete && !empty($lines);
}

$qtSummary = array(
    'requests' => count($requests),
    'quotations' => 0,
    'selected' => 0,
    'pending' => 0
);

foreach ($requests as $summaryReq) {
    $qtSummary['quotations'] += isset($summaryReq['quotes']) && is_array($summaryReq['quotes']) ? count($summaryReq['quotes']) : 0;

    if (!empty($summaryReq['selected']) || !empty($summaryReq['award_complete'])) {
        $qtSummary['selected']++;
    } else {
        $qtSummary['pending']++;
    }
}
?>

<style>
    .qt-page,
    .qt-page * {
        box-sizing: border-box;
    }

    .qt-page {
        --qt-soft: color-mix(in srgb, var(--card) 94%, var(--bg));
        --qt-softer: color-mix(in srgb, var(--card) 88%, var(--bg));
        --qt-focus: color-mix(in srgb, var(--brand) 18%, transparent);
        width: 100%;
        max-width: 1440px;
        margin: 0 auto;
        display: grid;
        gap: 12px;
        overflow-x: hidden;
        padding-bottom: 8px;
        color: var(--text);
    }

    .qt-head {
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

    .qt-head h2 {
        margin: 0;
        color: var(--text);
        font-size: clamp(17px, 1.55vw, 21px);
        line-height: 1.18;
        font-weight: 650;
        letter-spacing: -.02em;
        overflow: visible;
        text-overflow: clip;
        white-space: normal;
        overflow-wrap: normal;
    }

    .qt-head p {
        max-width: 760px;
        margin: 5px 0 0;
        color: var(--muted);
        font-size: 12px;
        line-height: 1.45;
        font-weight: 400;
    }

    .qt-tools {
        display: flex;
        gap: 7px;
        align-items: center;
        justify-content: flex-end;
        flex-wrap: nowrap;
        min-width: 0;
        max-width: 100%;
    }

    .qt-tools .qt-btn {
        flex: 0 1 auto;
    }

    .qt-input,
    .qt-select {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        height: 34px;
        border: 1px solid var(--line);
        border-radius: 6px;
        background: var(--card);
        color: var(--text);
        padding: 0 10px;
        font-size: 12px;
        font-weight: 400;
        outline: none;
        transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }

    .qt-input:focus,
    .qt-select:focus {
        border-color: color-mix(in srgb, var(--brand) 38%, var(--line));
        box-shadow: 0 0 0 3px var(--qt-focus);
    }

    .qt-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 0;
        min-height: 32px;
        max-width: 100%;
        padding: 7px 10px;
        border-radius: 6px;
        border: 1px solid var(--line);
        background: var(--card);
        color: var(--text);
        text-decoration: none;
        cursor: pointer;
        font-size: 11.5px;
        line-height: 1.15;
        font-weight: 500;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        transition: background .15s ease, border-color .15s ease, color .15s ease, transform .15s ease;
    }

    .qt-btn:hover {
        transform: translateY(-1px);
        border-color: color-mix(in srgb, var(--brand) 28%, var(--line));
        background: color-mix(in srgb, var(--brand) 7%, var(--card));
        color: var(--brand);
    }

    .qt-btn.primary {
        background: var(--brand);
        border-color: var(--brand);
        color: var(--card);
    }

    .qt-btn.primary:hover {
        color: var(--card);
        background: color-mix(in srgb, var(--brand) 90%, var(--text));
    }

    .qt-btn.danger {
        color: var(--red);
        border-color: color-mix(in srgb, var(--red) 26%, var(--line));
        background: color-mix(in srgb, var(--red) 7%, var(--card));
    }

    .qt-btn:disabled,
    .qt-btn.is-disabled {
        opacity: .48;
        cursor: not-allowed;
        pointer-events: none;
        transform: none;
    }

    .qt-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
        min-width: 0;
    }

    .qt-summary-card {
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--card);
        padding: 11px 12px;
        box-shadow: var(--shadow);
    }

    .qt-summary-card span {
        display: block;
        color: var(--muted);
        font-size: 10px;
        font-weight: 500;
        letter-spacing: .045em;
        text-transform: uppercase;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .qt-summary-card strong {
        display: block;
        margin-top: 6px;
        color: var(--text);
        font-size: clamp(18px, 1.8vw, 22px);
        line-height: 1.05;
        font-weight: 620;
        letter-spacing: -.02em;
        overflow-wrap: anywhere;
    }

    .qt-panel {
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--card);
        box-shadow: var(--shadow);
        overflow: hidden;
    }

    .qt-panel-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        align-items: center;
        min-width: 0;
        padding: 12px 14px;
        border-bottom: 1px solid var(--line);
        background: var(--card);
    }

    .qt-panel-head strong {
        display: block;
        color: var(--text);
        font-size: 14px;
        line-height: 1.25;
        font-weight: 600;
    }

    .qt-panel-head span {
        display: block;
        margin-top: 3px;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.4;
        font-weight: 400;
    }

    .qt-filter-bar {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(132px, 210px);
        gap: 8px;
        align-items: center;
        min-width: 0;
        padding: 10px 14px;
        border-bottom: 1px solid var(--line);
        background: var(--qt-soft);
    }

    .qt-request-list {
        display: block;
        min-width: 0;
        max-width: 100%;
        overflow-x: hidden;
        background: var(--card);
    }

    .qt-request-head,
    .qt-request-row {
        display: grid;
        grid-template-columns: minmax(0, 1.15fr) minmax(0, .55fr) minmax(0, .45fr) minmax(0, .9fr);
        gap: 10px;
        align-items: center;
        min-width: 0;
        width: 100%;
    }

    .qt-request-head {
        min-height: 38px;
        padding: 0 14px;
        border-bottom: 1px solid var(--line);
        background: var(--qt-softer);
    }

    .qt-request-head span {
        color: var(--muted);
        font-size: 9.6px;
        line-height: 1.15;
        font-weight: 500;
        letter-spacing: .04em;
        text-transform: uppercase;
        overflow: visible;
        text-overflow: clip;
        white-space: normal;
        overflow-wrap: normal;
    }

    .qt-request-row {
        min-height: 62px;
        padding: 9px 14px;
        border-bottom: 1px solid var(--line);
        background: var(--card);
        cursor: pointer;
        transition: background .15s ease, opacity .18s ease, transform .18s ease;
    }

    .qt-request-row.is-removing {
        opacity: 0;
        transform: translateY(-5px);
        pointer-events: none;
    }

    .qt-request-row:last-of-type {
        border-bottom: 0;
    }

    .qt-request-row:hover {
        background: color-mix(in srgb, var(--brand) 5%, var(--card));
    }

    .qt-list-label {
        display: none;
    }

    .qt-request-no,
    .qt-meta-cell,
    .qt-status-cell {
        min-width: 0;
    }

    .qt-request-no strong,
    .qt-meta-cell strong {
        display: block;
        min-width: 0;
        color: var(--text);
        font-size: 12.5px;
        line-height: 1.25;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .qt-request-no strong {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
        letter-spacing: -.025em;
    }

    .qt-meta-cell span:not(.qt-list-label),
    .qt-request-no span:not(.qt-list-label) {
        display: block;
        margin-top: 2px;
        color: var(--muted);
        font-size: 10.8px;
        line-height: 1.3;
        font-weight: 400;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .qt-count-value {
        display: inline-flex;
        align-items: center;
        justify-content: flex-start;
        width: auto;
        min-width: 0;
        height: auto;
        padding: 0;
        border-radius: 0;
        border: 0;
        background: transparent;
        color: var(--text);
        font-size: 12.5px;
        line-height: 1.2;
        font-weight: 600;
    }

    .qt-status {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        max-width: 100%;
        padding: 5px 8px;
        border-radius: 999px;
        font-size: 10.6px;
        line-height: 1.1;
        font-weight: 500;
        color: var(--muted);
        border: 1px solid var(--line);
        background: var(--card);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .qt-status.selected {
        color: var(--green);
        border-color: color-mix(in srgb, var(--green) 28%, var(--line));
        background: color-mix(in srgb, var(--green) 8%, var(--card));
    }

    .qt-status.pending {
        color: var(--amber);
        border-color: color-mix(in srgb, var(--amber) 30%, var(--line));
        background: color-mix(in srgb, var(--amber) 9%, var(--card));
    }

    .qt-row-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 6px;
        flex-wrap: nowrap;
        min-width: 0;
    }

    .qt-row-actions .qt-btn {
        min-height: 30px;
        padding: 6px 9px;
        font-size: 11px;
        flex: 0 1 auto;
    }

    .qt-empty {
        margin: 12px 14px 14px;
        padding: 22px 16px;
        border: 1px dashed var(--line);
        border-radius: 8px;
        background: var(--qt-soft);
        text-align: center;
    }

    .qt-empty[hidden] {
        display: none;
    }

    .qt-empty strong {
        display: block;
        color: var(--text);
        font-size: 14px;
        font-weight: 600;
    }

    .qt-empty span {
        display: block;
        margin-top: 5px;
        color: var(--muted);
        font-size: 12px;
    }

    .qt-modal-backdrop {
        position: fixed;
        inset: 0;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 10px;
        background: color-mix(in srgb, var(--bg) 76%, transparent);
        backdrop-filter: blur(8px);
        z-index: 9999;
    }

    .qt-modal-backdrop.show {
        display: flex;
    }

    .qt-modal {
        width: min(1040px, calc(100vw - 20px));
        max-width: 100%;
        max-height: calc(100dvh - 20px);
        min-width: 0;
        display: grid;
        grid-template-rows: auto minmax(0, 1fr);
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--card);
        box-shadow: var(--shadow);
        overflow: hidden;
    }

    .qt-modal-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        align-items: center;
        min-width: 0;
        padding: 12px 14px;
        border-bottom: 1px solid var(--line);
        background: var(--card);
    }

    .qt-modal-head h3 {
        margin: 0;
        color: var(--text);
        font-size: 15px;
        line-height: 1.2;
        font-weight: 600;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .qt-modal-head p {
        margin: 3px 0 0;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.35;
        font-weight: 400;
    }

    .qt-modal-body {
        min-width: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 12px;
        background: var(--qt-soft);
    }

    .qt-quote-detail-list {
        display: grid;
        gap: 10px;
        min-width: 0;
    }

    .qt-quote-card {
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--card);
        padding: 12px;
        display: grid;
        gap: 10px;
        box-shadow: none;
    }

    .qt-quote-top {
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        align-items: start;
        min-width: 0;
    }

    .qt-quote-top h4 {
        margin: 0;
        color: var(--text);
        font-size: 13.5px;
        line-height: 1.3;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .qt-quote-top small {
        display: block;
        margin-top: 3px;
        color: var(--muted);
        font-size: 11px;
        line-height: 1.4;
        font-weight: 400;
    }

    .qt-fact-grid {
        display: grid;
        grid-template-columns: repeat(6, minmax(0, 1fr));
        gap: 7px;
        min-width: 0;
    }

    .qt-fact {
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 7px;
        background: var(--qt-soft);
        padding: 8px 9px;
    }

    .qt-fact span {
        display: block;
        color: var(--muted);
        font-size: 9px;
        font-weight: 500;
        letter-spacing: .045em;
        text-transform: uppercase;
    }

    .qt-fact strong {
        display: block;
        margin-top: 4px;
        color: var(--text);
        font-size: 11.3px;
        line-height: 1.25;
        font-weight: 600;
        overflow-wrap: anywhere;
    }

    .qt-item-table-wrap {
        min-width: 0;
        max-width: 100%;
        overflow-x: hidden;
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--card);
    }

    .qt-award-panel {
        display: grid;
        gap: 10px;
        margin-bottom: 14px;
        padding: 12px;
        border: 1px solid color-mix(in srgb, var(--brand) 28%, var(--line));
        border-radius: 12px;
        background: color-mix(in srgb, var(--brand) 6%, var(--card));
    }

    .qt-award-head {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: flex-start;
        justify-content: space-between;
    }

    .qt-award-head span {
        display: block;
        margin-top: 4px;
        font-size: 12px;
        color: color-mix(in srgb, var(--text) 70%, transparent);
        max-width: 52ch;
    }

    .qt-award-select {
        width: 100%;
        min-width: 180px;
        max-width: 100%;
        padding: 8px 10px;
        border-radius: 8px;
        border: 1px solid var(--line);
        background: var(--card);
        color: var(--text);
        font: inherit;
    }

    .qt-best-chip {
        display: inline-block;
        padding: 3px 8px;
        border-radius: 999px;
        background: color-mix(in srgb, var(--brand) 16%, var(--card));
        color: var(--brand);
        font-size: 11px;
        font-weight: 600;
    }

    .qt-item-name-cell {
        display: grid;
        gap: 6px;
        min-width: 0;
    }

    .qt-item-name-row {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        min-width: 0;
    }

    .qt-item-score-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 999px;
        border: 1px solid var(--line);
        background: color-mix(in srgb, var(--card) 88%, var(--bg));
        font-size: 11px;
        font-weight: 700;
        white-space: nowrap;
    }

    .qt-item-score-badge.is-best {
        border-color: color-mix(in srgb, var(--brand) 40%, var(--line));
        background: color-mix(in srgb, var(--brand) 14%, var(--card));
        color: var(--brand);
    }

    .qt-quote-item-row.is-best-line td {
        background: color-mix(in srgb, var(--brand) 7%, transparent);
    }

    .qt-quote-item-row.is-awarded-line td {
        background: color-mix(in srgb, #16a34a 8%, transparent);
    }

    .qt-item-table {
        width: 100%;
        min-width: 0;
        table-layout: fixed;
        border-collapse: collapse;
    }

    .qt-item-table th,
    .qt-item-table td {
        min-width: 0;
        padding: 8px 9px;
        border-bottom: 1px solid var(--line);
        text-align: left;
        font-size: 11.5px;
        line-height: 1.35;
        color: var(--text);
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .qt-item-table th {
        color: var(--muted);
        background: var(--qt-softer);
        font-size: 9.5px;
        font-weight: 500;
        text-transform: uppercase;
        letter-spacing: .045em;
    }

    .qt-item-table tr:last-child td {
        border-bottom: 0;
    }

    .qt-hidden-content {
        display: none;
    }

    .qt-toast-host {
        position: fixed;
        top: 14px;
        right: 14px;
        width: min(340px, calc(100vw - 24px));
        display: grid;
        gap: 8px;
        z-index: 10050;
        pointer-events: none;
    }

    .qt-toast {
        pointer-events: auto;
        border: 1px solid var(--line);
        border-radius: 8px;
        background: var(--card);
        color: var(--text);
        box-shadow: var(--shadow);
        padding: 10px 12px;
        font-size: 12px;
        line-height: 1.4;
        font-weight: 500;
        animation: qtToastIn .18s ease both;
    }

    .qt-toast.success {
        border-color: color-mix(in srgb, var(--green) 34%, var(--line));
    }

    .qt-toast.error {
        border-color: color-mix(in srgb, var(--red) 34%, var(--line));
    }

    .qt-toast.info {
        border-color: color-mix(in srgb, var(--brand) 34%, var(--line));
    }

    @keyframes qtToastIn {
        from {
            transform: translateY(-8px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    @media (max-width: 1120px) {
        .qt-fact-grid {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
    }

    @media (max-width: 860px) {
        .qt-page {
            gap: 10px;
        }

        .qt-summary-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        .qt-request-head,
        .qt-request-row {
            grid-template-columns: minmax(0, 1.05fr) minmax(0, .48fr) minmax(0, .45fr) minmax(0, .72fr);
            gap: 8px;
        }

        .qt-request-head,
        .qt-request-row,
        .qt-filter-bar,
        .qt-panel-head,
        .qt-modal-head {
            padding-left: 10px;
            padding-right: 10px;
        }

        .qt-request-no strong,
        .qt-meta-cell strong {
            font-size: 11.5px;
        }

        .qt-meta-cell span:not(.qt-list-label),
        .qt-request-no span:not(.qt-list-label) {
            font-size: 10px;
        }

        .qt-row-actions {
            gap: 5px;
        }

        .qt-row-actions .qt-btn {
            min-height: 28px;
            padding: 5px 7px;
            font-size: 10px;
        }

        .qt-quote-top {
            grid-template-columns: minmax(0, 1fr);
        }

        .qt-quote-top .qt-row-actions {
            justify-content: flex-start;
        }
    }

    @media (max-width: 640px) {
        .qt-head {
            grid-template-columns: minmax(128px, 1fr) minmax(0, auto);
            gap: 6px;
            align-items: center;
        }

        .qt-head h2 {
            font-size: clamp(15px, 4vw, 17px);
            line-height: 1.15;
        }

        .qt-tools {
            gap: 5px;
            justify-content: flex-end;
        }

        .qt-tools .qt-btn {
            max-width: 104px;
            min-height: 29px;
            padding: 6px 7px;
            font-size: 9.8px;
        }

        .qt-filter-bar {
            grid-template-columns: minmax(0, 1fr) minmax(108px, .42fr);
            gap: 6px;
            padding-top: 8px;
            padding-bottom: 8px;
        }

        .qt-input,
        .qt-select {
            height: 31px;
            padding: 0 8px;
            font-size: 11px;
        }

        .qt-request-head,
        .qt-request-row {
            grid-template-columns: minmax(0, 1fr) minmax(0, .4fr) minmax(0, .42fr) minmax(0, .58fr);
            gap: 6px;
        }

        .qt-request-head {
            min-height: 38px;
        }

        .qt-request-head span {
            font-size: 8.2px;
            line-height: 1.12;
            letter-spacing: .025em;
        }

        .qt-request-row {
            min-height: 58px;
            padding-top: 8px;
            padding-bottom: 8px;
        }

        .qt-row-actions {
            flex-direction: column;
            align-items: stretch;
            justify-content: center;
            gap: 4px;
        }

        .qt-row-actions .qt-btn {
            width: 100%;
            min-height: 25px;
            padding: 4px 5px;
            font-size: 9.2px;
        }

        .qt-count-value {
            min-width: 0;
            height: auto;
            padding: 0;
            font-size: 10.8px;
        }

        .qt-status {
            padding: 4px 5px;
            font-size: 9.4px;
        }

        .qt-fact-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .qt-modal {
            width: calc(100vw - 14px);
            max-height: calc(100dvh - 14px);
        }

        .qt-modal-body {
            padding: 8px;
        }

        .qt-item-table th,
        .qt-item-table td {
            padding: 7px 6px;
            font-size: 10.5px;
        }

        .qt-item-table th {
            font-size: 8.5px;
        }
    }

    @media (max-width: 420px) {
        .qt-page {
            gap: 8px;
        }

        .qt-head h2 {
            font-size: 14.5px;
            line-height: 1.12;
        }

        .qt-tools .qt-btn {
            max-width: 78px;
            min-height: 26px;
            padding: 4px 5px;
            font-size: 8.5px;
        }

        .qt-summary-card {
            padding: 9px 10px;
        }

        .qt-summary-card span {
            font-size: 8.8px;
        }

        .qt-summary-card strong {
            font-size: 18px;
        }

        .qt-request-head,
        .qt-request-row {
            grid-template-columns: minmax(0, 1.04fr) minmax(0, .44fr) minmax(0, .38fr) minmax(0, .5fr);
            gap: 5px;
            padding-left: 8px;
            padding-right: 8px;
        }

        .qt-request-no strong,
        .qt-meta-cell strong {
            font-size: 10.2px;
        }

        .qt-request-head span {
            font-size: 7.5px;
            line-height: 1.1;
        }

        .qt-meta-cell span:not(.qt-list-label),
        .qt-request-no span:not(.qt-list-label) {
            display: none;
        }

        .qt-row-actions .qt-btn {
            font-size: 8.4px;
            min-height: 23px;
        }

        .qt-toast-host {
            top: 10px;
            right: 10px;
            width: calc(100vw - 20px);
        }
    }
</style>


<div class="qt-page">
    <div class="qt-head">
        <div>
            <h2>Quotation Selection</h2>
        </div>

        <div class="qt-tools">
            <button class="qt-btn" type="button" data-proc-go-page="rfq">Create RFQ</button>
            <button class="qt-btn" type="button" data-proc-go-page="<?= qt_safe($approveNavPage); ?>"><?= qt_safe($approveNavLabel); ?></button>
        </div>
    </div>

    <div class="qt-summary-grid" aria-label="Quotation summary">
        <div class="qt-summary-card">
            <span>Requests</span>
            <strong><?= (int)$qtSummary['requests']; ?></strong>
        </div>
        <div class="qt-summary-card">
            <span>Quotations Received</span>
            <strong><?= (int)$qtSummary['quotations']; ?></strong>
        </div>
        <div class="qt-summary-card">
            <span>Selected Requests</span>
            <strong><?= (int)$qtSummary['selected']; ?></strong>
        </div>
        <div class="qt-summary-card">
            <span>Pending Selection</span>
            <strong><?= (int)$qtSummary['pending']; ?></strong>
        </div>
    </div>

    <section class="qt-panel">
        <header class="qt-panel-head">
            <div>
                <strong>Request-wise Quotations</strong>
                <span>Only the request number, received quotation count, status, and action buttons are shown in the main list.</span>
            </div>
        </header>

        <div class="qt-filter-bar">
            <input class="qt-input" id="qtSearch" placeholder="Search request number, RFQ, vendor or quotation">
            <select class="qt-select" id="qtStatusFilter" aria-label="Filter by status">
                <option value="">All status</option>
                <option value="pending">Pending selection</option>
                <option value="selected">Selected</option>
            </select>
        </div>

        <?php if (empty($requests)): ?>
            <div class="qt-empty">
                <strong>No quotation requests pending</strong>
                <span><?= qt_safe($approveEmptyHint); ?></span>
            </div>
        <?php else: ?>
            <div class="qt-request-list">
                <div class="qt-request-head" aria-hidden="true">
                    <span>Request No</span>
                    <span>Quotations Received</span>
                    <span>Status</span>
                    <span>Actions</span>
                </div>

                <?php foreach ($requests as $req): ?>
                    <?php
                    $selected = $req['selected'];
                    $selectedQuoteId = $selected && isset($selected['id']) ? (int)$selected['id'] : 0;
                    $awardComplete = !empty($req['award_complete']);
                    $quoteCount = count($req['quotes']);
                    $rowStatus = ($selectedQuoteId > 0 || $awardComplete) ? 'selected' : 'pending';
                    $lineItems = isset($req['line_items']) && is_array($req['line_items']) ? $req['line_items'] : array();
                    $searchParts = array($req['request_no'], $req['title'], $req['rfq_no']);

                    foreach ($req['quotes'] as $sq) {
                        $searchParts[] = isset($sq['vendor_name']) ? $sq['vendor_name'] : '';
                        $searchParts[] = isset($sq['quotation_no']) ? $sq['quotation_no'] : '';
                    }

                    $searchText = strtolower(implode(' ', $searchParts));
                    ?>
                    <article class="qt-request-row" data-request-row data-request-id="<?= (int)$req['id']; ?>" data-status="<?= qt_safe($rowStatus); ?>" data-search="<?= qt_safe($searchText); ?>">
                        <div class="qt-request-no">
                            <span class="qt-list-label">Request No</span>
                            <strong><?= qt_safe($req['request_no']); ?></strong>
                            <span>Procurement request</span>
                        </div>

                        <div class="qt-meta-cell">
                            <span class="qt-list-label">Quotations Received</span>
                            <strong class="qt-count-value"><?= (int)$quoteCount; ?></strong>
                        </div>

                        <div class="qt-status-cell">
                            <span class="qt-list-label">Status</span>
                            <?php if ($awardComplete): ?>
                                <span class="qt-status selected">Lines awarded</span>
                            <?php elseif ($selected): ?>
                                <span class="qt-status selected">Selected</span>
                            <?php else: ?>
                                <span class="qt-status pending">Pending</span>
                            <?php endif; ?>
                        </div>

                        <div class="qt-row-actions">
                            <button class="qt-btn" type="button" data-open-request="<?= (int)$req['id']; ?>"><?= ($selected || $awardComplete) ? 'Review' : 'Select Quotation'; ?></button>
                            <button class="qt-btn primary <?= !$awardComplete ? 'is-disabled' : ''; ?>" type="button" data-request-id="<?= (int)$req['id']; ?>" data-send-awarded-finance="<?= (int)$req['id']; ?>" <?= !$awardComplete ? 'disabled' : ''; ?>><?= qt_safe($approveLabel); ?></button>
                        </div>
                    </article>

                    <div class="qt-hidden-content" data-request-detail-content="<?= (int)$req['id']; ?>">
                        <?php if (!empty($lineItems)): ?>
                            <div class="qt-award-panel" data-award-panel="<?= (int)$req['id']; ?>">
                                <div class="qt-award-head">
                                    <div>
                                        <strong>Line awards</strong>
                                        <span>Each item is scored across vendors (price, delivery, quality, warranty). Pick the best vendor per line, or use Apply best scores.</span>
                                    </div>
                                    <div class="qt-row-actions">
                                        <button class="qt-btn" type="button" data-apply-best-awards="<?= (int)$req['id']; ?>">Apply best scores</button>
                                        <button class="qt-btn primary" type="button" data-save-awards="<?= (int)$req['id']; ?>">Save line awards</button>
                                    </div>
                                </div>
                                <div class="qt-item-table-wrap">
                                    <table class="qt-item-table qt-award-table">
                                        <thead>
                                            <tr>
                                                <th>Item</th>
                                                <th>Best score</th>
                                                <th>Award to</th>
                                                <th>Unit price</th>
                                                <th>Line total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($lineItems as $line): ?>
                                                <?php
                                                $sid = (int)$line['sourcing_item_id'];
                                                $awardedQi = isset($line['awarded_quotation_item_id']) ? (int)$line['awarded_quotation_item_id'] : 0;
                                                $options = isset($line['options']) && is_array($line['options']) ? $line['options'] : array();
                                                $bestVendor = isset($line['best_vendor_name']) ? $line['best_vendor_name'] : '';
                                                $bestScore = isset($line['best_score']) ? (float)$line['best_score'] : 0;
                                                ?>
                                                <tr data-award-row data-sourcing-item-id="<?= $sid; ?>">
                                                    <td data-label="Item">
                                                        <strong><?= qt_safe($line['item_name']); ?></strong>
                                                        <?php if (!empty($line['item_code'])): ?>
                                                            <div><small><?= qt_safe($line['item_code']); ?></small></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td data-label="Best score">
                                                        <?php if ($bestVendor !== ''): ?>
                                                            <span class="qt-best-chip">Best: <?= qt_safe($bestVendor); ?></span>
                                                            <div><small>Score <?= number_format($bestScore, 2); ?></small></div>
                                                        <?php else: ?>
                                                            <span>-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td data-label="Award to">
                                                        <select class="qt-award-select" data-award-select name="award_<?= $sid; ?>">
                                                            <option value="">Select vendor line…</option>
                                                            <?php foreach ($options as $opt): ?>
                                                                <?php
                                                                $qiId = isset($opt['quotation_item_id']) ? (int)$opt['quotation_item_id'] : 0;
                                                                $isBest = !empty($opt['line_recommended_flag']);
                                                                $scoreVal = isset($opt['line_comparison_score']) ? (float)$opt['line_comparison_score'] : 0;
                                                                $label = ($isBest ? '★ Best · ' : '')
                                                                    . (isset($opt['vendor_name']) ? $opt['vendor_name'] : 'Vendor')
                                                                    . ' · score ' . number_format($scoreVal, 2)
                                                                    . ' · ' . qt_money(isset($opt['unit_price']) ? $opt['unit_price'] : 0);
                                                                $selected = $awardedQi > 0
                                                                    ? ($awardedQi === $qiId)
                                                                    : $isBest;
                                                                ?>
                                                                <option
                                                                    value="<?= $qiId; ?>"
                                                                    data-unit-price="<?= qt_safe(isset($opt['unit_price']) ? $opt['unit_price'] : 0); ?>"
                                                                    data-line-total="<?= qt_safe(isset($opt['line_total']) ? $opt['line_total'] : 0); ?>"
                                                                    data-score="<?= qt_safe($scoreVal); ?>"
                                                                    data-best="<?= $isBest ? '1' : '0'; ?>"
                                                                    <?= $selected ? 'selected' : ''; ?>
                                                                ><?= qt_safe($label); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </td>
                                                    <td data-label="Unit price" data-award-unit>-</td>
                                                    <td data-label="Line total" data-award-total>-</td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="qt-quote-detail-list">
                            <?php foreach ($req['quotes'] as $q): ?>
                                <?php
                                $quoteId = isset($q['id']) ? (int)$q['id'] : 0;
                                $status = isset($q['quotation_status']) ? $q['quotation_status'] : 'received';
                                $isSelected = isset($q['selected_flag']) && (int)$q['selected_flag'] === 1;
                                $items = isset($q['items']) && is_array($q['items']) ? $q['items'] : array();
                                usort($items, function ($a, $b) {
                                    $sa = isset($a['line_comparison_score']) ? (float)$a['line_comparison_score'] : 0;
                                    $sb = isset($b['line_comparison_score']) ? (float)$b['line_comparison_score'] : 0;
                                    if ($sa === $sb) {
                                        $la = isset($a['line_no']) ? (int)$a['line_no'] : 0;
                                        $lb = isset($b['line_no']) ? (int)$b['line_no'] : 0;
                                        return $la <=> $lb;
                                    }
                                    return $sb <=> $sa;
                                });
                                $validUntil = !empty($q['valid_until']) ? $q['valid_until'] : '-';
                                $paymentTerms = !empty($q['payment_terms']) ? $q['payment_terms'] : '-';
                                $awardedLineCount = 0;
                                foreach ($items as $itCheck) {
                                    if (!empty($itCheck['awarded_flag']) && (int)$itCheck['awarded_flag'] === 1) {
                                        $awardedLineCount++;
                                    }
                                }
                                ?>
                                <article class="qt-quote-card" data-quote-id="<?= (int)$quoteId; ?>">
                                    <div class="qt-quote-top">
                                        <div>
                                            <h4><?= qt_safe(isset($q['vendor_name']) ? $q['vendor_name'] : 'Vendor'); ?> · <?= qt_safe(isset($q['quotation_no']) ? $q['quotation_no'] : 'Quotation'); ?></h4>
                                            <small>Status: <?= qt_safe(qt_label($status)); ?><?= $isSelected ? ' · Awarded vendor' : ''; ?><?= $awardedLineCount > 0 ? ' · ' . $awardedLineCount . ' awarded line(s)' : ''; ?></small>
                                        </div>

                                        <div class="qt-row-actions">
                                            <?php if ($isSelected && $awardComplete && count($req['quotes']) === 1): ?>
                                                <span class="qt-status selected">Selected</span>
                                            <?php else: ?>
                                                <button class="qt-btn" type="button" data-request-id="<?= (int)$req['id']; ?>" data-quote-select="<?= (int)$quoteId; ?>">Award all lines from this quotation</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div class="qt-fact-grid">
                                        <div class="qt-fact">
                                            <span>Total</span>
                                            <strong><?= qt_money(isset($q['total_amount']) ? $q['total_amount'] : 0); ?></strong>
                                        </div>

                                        <div class="qt-fact">
                                            <span>Delivery</span>
                                            <strong><?= isset($q['delivery_days']) && (int)$q['delivery_days'] > 0 ? (int)$q['delivery_days'] . ' days' : '-'; ?></strong>
                                        </div>

                                        <div class="qt-fact">
                                            <span>Quality</span>
                                            <strong><?= !empty($q['quality_grade']) ? qt_safe($q['quality_grade']) : '-'; ?></strong>
                                        </div>

                                        <div class="qt-fact">
                                            <span>Warranty</span>
                                            <strong><?= isset($q['warranty_months']) && (int)$q['warranty_months'] > 0 ? (int)$q['warranty_months'] . ' months' : '-'; ?></strong>
                                        </div>

                                        <div class="qt-fact">
                                            <span>Valid Until</span>
                                            <strong><?= qt_safe($validUntil); ?></strong>
                                        </div>

                                        <div class="qt-fact">
                                            <span>Score</span>
                                            <strong><?= number_format((float)(isset($q['comparison_score']) ? $q['comparison_score'] : 0), 2); ?></strong>
                                        </div>
                                    </div>

                                    <div class="qt-fact">
                                        <span>Payment Terms</span>
                                        <strong><?= qt_safe($paymentTerms); ?></strong>
                                    </div>

                                    <div class="qt-item-table-wrap">
                                        <table class="qt-item-table">
                                            <thead>
                                                <tr>
                                                    <th>Item</th>
                                                    <th>Qty</th>
                                                    <th>Unit Price</th>
                                                    <th>Total</th>
                                                    <th>Select</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php if (empty($items)): ?>
                                                    <tr>
                                                        <td data-label="Items" colspan="5">No item lines found.</td>
                                                    </tr>
                                                <?php else: ?>
                                                    <?php foreach ($items as $it): ?>
                                                        <?php
                                                        $qiId = isset($it['id']) ? (int)$it['id'] : 0;
                                                        $sid = isset($it['sourcing_item_id']) ? (int)$it['sourcing_item_id'] : 0;
                                                        $lineScore = isset($it['line_comparison_score']) ? (float)$it['line_comparison_score'] : 0;
                                                        $isBestLine = !empty($it['line_recommended_flag']) && (int)$it['line_recommended_flag'] === 1;
                                                        $isAwardedLine = !empty($it['awarded_flag']) && (int)$it['awarded_flag'] === 1;
                                                        $rowClass = 'qt-quote-item-row'
                                                            . ($isBestLine ? ' is-best-line' : '')
                                                            . ($isAwardedLine ? ' is-awarded-line' : '');
                                                        ?>
                                                        <tr class="<?= qt_safe($rowClass); ?>">
                                                            <td data-label="Item">
                                                                <div class="qt-item-name-cell">
                                                                    <div class="qt-item-name-row">
                                                                        <strong><?= qt_safe(isset($it['item_name']) ? $it['item_name'] : '-'); ?></strong>
                                                                        <span class="qt-item-score-badge <?= $isBestLine ? 'is-best' : ''; ?>" title="Item comparison score for this vendor line">
                                                                            Score <?= number_format($lineScore, 2); ?>
                                                                            <?php if ($isBestLine): ?> · Best<?php endif; ?>
                                                                        </span>
                                                                    </div>
                                                                    <?php if (!empty($it['item_code'])): ?>
                                                                        <small><?= qt_safe($it['item_code']); ?></small>
                                                                    <?php endif; ?>
                                                                    <?php if ($isAwardedLine): ?>
                                                                        <small>Currently awarded</small>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </td>
                                                            <td data-label="Qty"><?= qt_safe(isset($it['quoted_qty']) ? $it['quoted_qty'] : '0'); ?> <?= qt_safe(isset($it['uom']) ? $it['uom'] : ''); ?></td>
                                                            <td data-label="Unit Price"><?= qt_money(isset($it['unit_price']) ? $it['unit_price'] : 0); ?></td>
                                                            <td data-label="Total"><?= qt_money(isset($it['line_total']) ? $it['line_total'] : 0); ?></td>
                                                            <td data-label="Select">
                                                                <?php if ($sid > 0 && $qiId > 0): ?>
                                                                    <button
                                                                        class="qt-btn <?= $isBestLine ? 'primary' : ''; ?>"
                                                                        type="button"
                                                                        data-pick-line
                                                                        data-request-id="<?= (int)$req['id']; ?>"
                                                                        data-sourcing-item-id="<?= $sid; ?>"
                                                                        data-quotation-item-id="<?= $qiId; ?>"
                                                                    ><?= $isBestLine ? 'Select best' : 'Select item'; ?></button>
                                                                <?php else: ?>
                                                                    -
                                                                <?php endif; ?>
                                                            </td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="qt-empty" id="qtNoMatch" hidden>
                    <strong>No matching quotations</strong>
                    <span>Adjust the status filter or search keyword.</span>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="qt-modal-backdrop" id="qtModalBackdrop" aria-hidden="true">
    <section class="qt-modal" role="dialog" aria-modal="true">
        <header class="qt-modal-head">
            <div>
                <h3 id="qtModalTitle">Quotation Details</h3>
                <p id="qtModalSubtitle"><?= $hasFinance
                    ? 'Award lines per item (one vendor or a mix), save awards, then send to Finance. One PO is created per awarded vendor after finance approval.'
                    : 'Award lines per item (one vendor or a mix), save awards, then approve inside Procurement. One PO is created and emailed to each awarded vendor automatically.'; ?></p>
            </div>
            <button class="qt-btn danger" type="button" id="qtModalClose">Close</button>
        </header>

        <div class="qt-modal-body" id="qtModalBody"></div>
    </section>
</div>

<div class="qt-toast-host" id="qtToastHost" aria-live="polite" aria-atomic="true"></div>

<script>
    (function() {
        var modalOpenScroll = '';
        var inFlight = {};
        var activeRequestId = '';

        if (window.__procQuotationListCleanup) {
            try {
                window.__procQuotationListCleanup();
            } catch (cleanupError) {}
        }

        var handlers = {};

        function normalize(value) {
            return String(value || '').toLowerCase().trim();
        }

        function showToast(message, type) {
            var host = document.getElementById('qtToastHost');
            var toast = document.createElement('div');

            if (!host) {
                return;
            }

            toast.className = 'qt-toast ' + (type || 'info');
            toast.textContent = message || 'Updated successfully.';
            host.appendChild(toast);

            window.setTimeout(function() {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(-8px)';
                toast.style.transition = 'opacity .18s ease, transform .18s ease';
            }, 2600);

            window.setTimeout(function() {
                if (toast && toast.parentNode) {
                    toast.parentNode.removeChild(toast);
                }
            }, 2900);
        }

        function setBusy(button, isBusy, busyText) {
            if (!button) {
                return;
            }

            if (isBusy) {
                button.setAttribute('data-prev-label', button.textContent || '');
                button.textContent = busyText || 'Processing...';
                button.disabled = true;
                button.classList.add('is-disabled');
            } else {
                button.textContent = button.getAttribute('data-prev-label') || button.textContent || 'Submit';
                button.removeAttribute('data-prev-label');
                button.disabled = false;
                button.classList.remove('is-disabled');
            }
        }

        function post(url, payload) {
            var body = new FormData();

            Object.keys(payload || {}).forEach(function(key) {
                body.append(key, payload[key]);
            });

            return fetch(url, {
                method: 'POST',
                body: body,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function(res) {
                return res.text().then(function(text) {
                    var json = {};

                    try {
                        json = text ? JSON.parse(text) : {};
                    } catch (error) {
                        json = {
                            success: false,
                            message: 'Unexpected server response. Please refresh and try again.'
                        };
                    }

                    if (!res.ok && !json.message) {
                        json.message = 'Request failed. Please try again.';
                    }

                    if (typeof json.success === 'undefined') {
                        json.success = res.ok;
                    }

                    return json;
                });
            });
        }

        function bumpSummary(field, delta) {
            var map = {
                requests: 0,
                quotations: 1,
                selected: 2,
                pending: 3
            };
            var cards = document.querySelectorAll('.qt-summary-card strong');
            var index = map[field];

            if (typeof index === 'undefined' || !cards[index]) {
                return;
            }

            var next = Math.max(0, parseInt(cards[index].textContent || '0', 10) + (parseInt(delta, 10) || 0));
            cards[index].textContent = String(next);
        }

        function enableFinanceButton(row, requestId, quotationId) {
            if (!row) {
                return;
            }

            var financeBtn = row.querySelector('[data-send-awarded-finance], [data-send-selected-finance]');

            if (!financeBtn) {
                return;
            }

            financeBtn.setAttribute('data-request-id', String(requestId || ''));
            financeBtn.setAttribute('data-send-awarded-finance', String(requestId || '0'));
            financeBtn.disabled = !requestId || Number(requestId) <= 0;
            financeBtn.classList.toggle('is-disabled', financeBtn.disabled);
        }

        function moneyText(value) {
            var num = Number(value || 0);
            if (!isFinite(num)) {
                num = 0;
            }
            return '₹' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        function refreshAwardRow(row) {
            if (!row) {
                return;
            }
            var select = row.querySelector('[data-award-select]');
            var unitCell = row.querySelector('[data-award-unit]');
            var totalCell = row.querySelector('[data-award-total]');
            if (!select) {
                return;
            }
            var option = select.options[select.selectedIndex];
            if (!option || !option.value) {
                if (unitCell) unitCell.textContent = '-';
                if (totalCell) totalCell.textContent = '-';
                return;
            }
            if (unitCell) unitCell.textContent = moneyText(option.getAttribute('data-unit-price'));
            if (totalCell) totalCell.textContent = moneyText(option.getAttribute('data-line-total'));
        }

        function collectAwards(requestId) {
            var awards = [];
            var roots = [];
            var modalBody = document.getElementById('qtModalBody');

            if (modalBody && String(activeRequestId) === String(requestId) && modalBody.querySelector('[data-award-row]')) {
                roots.push(modalBody);
            } else {
                var panel = document.querySelector('[data-award-panel="' + requestId + '"]');
                var detail = document.querySelector('[data-request-detail-content="' + requestId + '"]');
                if (panel) {
                    roots.push(panel);
                } else if (detail) {
                    roots.push(detail);
                }
            }

            roots.forEach(function(root) {
                root.querySelectorAll('[data-award-row]').forEach(function(row) {
                    var sourcingItemId = row.getAttribute('data-sourcing-item-id');
                    var select = row.querySelector('[data-award-select]');
                    var quotationItemId = select ? select.value : '';
                    if (sourcingItemId && quotationItemId) {
                        awards.push({
                            sourcing_item_id: Number(sourcingItemId),
                            quotation_item_id: Number(quotationItemId)
                        });
                    }
                });
            });

            return awards;
        }

        function syncAwardDisplays(scope) {
            (scope || document).querySelectorAll('[data-award-row]').forEach(refreshAwardRow);
        }

        function updateDetailSelection(requestId, quotationId) {
            var detail = document.querySelector('[data-request-detail-content="' + requestId + '"]');

            if (!detail) {
                return;
            }

            detail.querySelectorAll('[data-quote-id]').forEach(function(card) {
                var cardQuoteId = card.getAttribute('data-quote-id');
                var actions = card.querySelector('.qt-row-actions');

                if (!actions) {
                    return;
                }

                if (String(cardQuoteId) === String(quotationId)) {
                    actions.innerHTML =
                        '<span class="qt-status selected">Awarded vendor</span>';
                } else {
                    actions.innerHTML =
                        '<button class="qt-btn" type="button" data-request-id="' + requestId + '" data-quote-select="' + cardQuoteId + '">Award all lines from this quotation</button>';
                }
            });
        }

        function markRequestSelected(requestId, quotationId) {
            requestId = String(requestId || '');
            quotationId = String(quotationId || '');

            if (!requestId) {
                return;
            }

            var row = document.querySelector('[data-request-row][data-request-id="' + requestId + '"]');

            if (row) {
                var wasPending = String(row.getAttribute('data-status') || '') === 'pending';
                row.setAttribute('data-status', 'selected');

                var statusCell = row.querySelector('.qt-status-cell .qt-status');
                if (statusCell) {
                    statusCell.className = 'qt-status selected';
                    statusCell.textContent = 'Lines awarded';
                }

                var openBtn = row.querySelector('[data-open-request]');
                if (openBtn) {
                    openBtn.textContent = 'Review';
                }

                enableFinanceButton(row, requestId, quotationId || requestId);

                if (wasPending) {
                    bumpSummary('selected', 1);
                    bumpSummary('pending', -1);
                }
            }

            if (quotationId) {
                updateDetailSelection(requestId, quotationId);
            }

            if (activeRequestId === requestId) {
                var modalBody = document.getElementById('qtModalBody');
                var source = document.querySelector('[data-request-detail-content="' + requestId + '"]');

                if (modalBody && source) {
                    modalBody.innerHTML = source.innerHTML;
                    syncAwardDisplays(modalBody);
                }
            }
        }

        function reloadQuotations() {
            if (typeof window.procurementLoadPage === 'function') {
                window.procurementLoadPage('quotations');
            }
        }

        function requestKey(prefix, value) {
            return String(prefix || 'request') + ':' + String(value || '0');
        }

        function removeRequestFromList(requestId) {
            requestId = String(requestId || '');

            if (!requestId) {
                return;
            }

            var row = document.querySelector('[data-request-row][data-request-id="' + requestId + '"]');
            var detail = document.querySelector('[data-request-detail-content="' + requestId + '"]');
            var wasSelected = row && String(row.getAttribute('data-status') || '') === 'selected';

            if (detail && detail.parentNode) {
                detail.parentNode.removeChild(detail);
            }

            if (row) {
                row.classList.add('is-removing');
                window.setTimeout(function() {
                    if (row && row.parentNode) {
                        row.parentNode.removeChild(row);
                    }
                    bumpSummary('requests', -1);
                    if (wasSelected) {
                        bumpSummary('selected', -1);
                    } else {
                        bumpSummary('pending', -1);
                    }
                    filterRows();
                }, 190);
            } else {
                filterRows();
            }
        }

        function filterRows() {
            var statusFilter = document.getElementById('qtStatusFilter');
            var searchInput = document.getElementById('qtSearch');
            var noMatch = document.getElementById('qtNoMatch');
            var status = statusFilter ? String(statusFilter.value || '') : '';
            var query = normalize(searchInput ? searchInput.value : '');
            var visibleCount = 0;

            document.querySelectorAll('[data-request-row]').forEach(function(row) {
                var rowStatus = String(row.getAttribute('data-status') || '');
                var searchText = normalize(row.getAttribute('data-search'));
                var matchStatus = !status || rowStatus === status;
                var matchSearch = !query || searchText.indexOf(query) !== -1;
                var isVisible = matchStatus && matchSearch;

                row.style.display = isVisible ? '' : 'none';

                if (isVisible) {
                    visibleCount++;
                }
            });

            if (noMatch) {
                noMatch.hidden = visibleCount !== 0;
            }
        }

        function openRequest(requestId) {
            var source = document.querySelector('[data-request-detail-content="' + requestId + '"]');
            var row = document.querySelector('[data-request-row][data-request-id="' + requestId + '"]');
            var modal = document.getElementById('qtModalBackdrop');
            var body = document.getElementById('qtModalBody');
            var title = document.getElementById('qtModalTitle');

            if (!source || !modal || !body) {
                return;
            }

            activeRequestId = String(requestId || '');
            body.innerHTML = source.innerHTML;
            syncAwardDisplays(body);

            if (title && row) {
                var strong = row.querySelector('.qt-request-no strong');
                title.textContent = strong ? strong.textContent + ' · Quotation Details' : 'Quotation Details';
            }

            modalOpenScroll = document.body.style.overflow || '';
            document.body.style.overflow = 'hidden';
            modal.classList.add('show');
            modal.setAttribute('aria-hidden', 'false');
        }

        function closeModal() {
            var modal = document.getElementById('qtModalBackdrop');
            var body = document.getElementById('qtModalBody');

            if (modal) {
                modal.classList.remove('show');
                modal.setAttribute('aria-hidden', 'true');
            }

            if (body) {
                body.innerHTML = '';
            }

            activeRequestId = '';
            document.body.style.overflow = modalOpenScroll;
        }

        handlers.change = function(event) {
            if (event.target && event.target.id === 'qtStatusFilter') {
                filterRows();
            }

            if (event.target && event.target.matches('[data-award-select]')) {
                refreshAwardRow(event.target.closest('[data-award-row]'));
            }
        };

        handlers.input = function(event) {
            if (event.target && event.target.id === 'qtSearch') {
                filterRows();
            }
        };

        handlers.click = function(event) {
            var openBtn = event.target.closest('[data-open-request]');
            var row = event.target.closest('[data-request-row]');
            var selectBtn = event.target.closest('[data-quote-select]');
            var saveAwardsBtn = event.target.closest('[data-save-awards]');
            var applyBestBtn = event.target.closest('[data-apply-best-awards]');
            var pickLineBtn = event.target.closest('[data-pick-line]');
            var financeBtn = event.target.closest('[data-send-awarded-finance], [data-send-selected-finance]');
            var closeBtn = event.target.closest('#qtModalClose');
            var modalBackdrop = event.target.id === 'qtModalBackdrop' ? event.target : null;

            if (closeBtn || modalBackdrop) {
                event.preventDefault();
                closeModal();
                return;
            }

            if (pickLineBtn) {
                event.preventDefault();
                var requestId = pickLineBtn.getAttribute('data-request-id') || activeRequestId || '';
                var sourcingItemId = pickLineBtn.getAttribute('data-sourcing-item-id') || '';
                var quotationItemId = pickLineBtn.getAttribute('data-quotation-item-id') || '';

                if (!requestId || !sourcingItemId || !quotationItemId) {
                    showToast('Unable to select this item line.', 'error');
                    return;
                }

                function setAwardSelect(root) {
                    if (!root) {
                        return false;
                    }
                    var row = root.querySelector('[data-award-row][data-sourcing-item-id="' + sourcingItemId + '"]');
                    if (!row) {
                        return false;
                    }
                    var select = row.querySelector('[data-award-select]');
                    if (!select) {
                        return false;
                    }
                    var found = false;
                    Array.prototype.forEach.call(select.options, function(opt) {
                        if (String(opt.value) === String(quotationItemId)) {
                            found = true;
                        }
                    });
                    if (!found) {
                        return false;
                    }
                    select.value = String(quotationItemId);
                    refreshAwardRow(row);
                    return true;
                }

                var modalBody = document.getElementById('qtModalBody');
                var panel = document.querySelector('[data-award-panel="' + requestId + '"]');
                var detail = document.querySelector('[data-request-detail-content="' + requestId + '"]');
                var updated = false;

                if (modalBody && String(activeRequestId) === String(requestId)) {
                    updated = setAwardSelect(modalBody) || updated;
                }
                updated = setAwardSelect(panel) || updated;
                updated = setAwardSelect(detail) || updated;

                if (updated) {
                    showToast('Item selected into line awards. Finish remaining items, then Save line awards.', 'success');
                } else {
                    showToast('This item line is not available in the award panel.', 'error');
                }
                return;
            }

            if (applyBestBtn) {
                event.preventDefault();
                var requestId = applyBestBtn.getAttribute('data-apply-best-awards') || activeRequestId || '';
                var root = (document.getElementById('qtModalBody') && String(activeRequestId) === String(requestId))
                    ? document.getElementById('qtModalBody')
                    : document.querySelector('[data-award-panel="' + requestId + '"]');

                if (!root) {
                    showToast('Open the request to apply best item scores.', 'error');
                    return;
                }

                var applied = 0;
                root.querySelectorAll('[data-award-row]').forEach(function(row) {
                    var select = row.querySelector('[data-award-select]');
                    if (!select) {
                        return;
                    }
                    var recommended = null;
                    var topScoreOpt = null;
                    var topScore = -1;
                    Array.prototype.forEach.call(select.options, function(opt) {
                        if (!opt.value) {
                            return;
                        }
                        if (opt.getAttribute('data-best') === '1') {
                            recommended = opt;
                        }
                        var score = Number(opt.getAttribute('data-score') || 0);
                        if (score > topScore) {
                            topScore = score;
                            topScoreOpt = opt;
                        }
                    });
                    var bestOption = recommended || topScoreOpt;
                    if (bestOption) {
                        select.value = bestOption.value;
                        refreshAwardRow(row);
                        applied++;
                    }
                });

                showToast(applied > 0
                    ? ('Applied best vendor for ' + applied + ' item(s). Review and Save line awards.')
                    : 'No item scores available yet. Wait for quotations / refresh comparison.', 'success');
                return;
            }

            if (saveAwardsBtn) {
                event.preventDefault();
                var requestId = saveAwardsBtn.getAttribute('data-save-awards') || activeRequestId || '';
                var awards = collectAwards(requestId);
                var awardKey = requestKey('award', requestId);
                var expectedRows = (document.getElementById('qtModalBody') && String(activeRequestId) === String(requestId)
                    ? document.getElementById('qtModalBody')
                    : document.querySelector('[data-request-detail-content="' + requestId + '"]'));
                var rowCount = expectedRows ? expectedRows.querySelectorAll('[data-award-row]').length : 0;

                if (!requestId) {
                    showToast('Request is missing.', 'error');
                    return;
                }

                if (rowCount > 0 && awards.length < rowCount) {
                    showToast('Award every request item before saving.', 'error');
                    return;
                }

                if (inFlight[awardKey]) {
                    return;
                }

                inFlight[awardKey] = true;
                setBusy(saveAwardsBtn, true, 'Saving...');

                post(window.PROC_QUOTE_AWARD_URL || '<?= site_url('procurement/quotations/award-lines'); ?>', {
                    sourcing_request_id: requestId,
                    selection_note: 'Line awards saved from quotation review.',
                    awards: JSON.stringify(awards)
                }).then(function(json) {
                    if (json.success) {
                        markRequestSelected(requestId, (json.data && json.data.quotation_ids && json.data.quotation_ids[0]) ? json.data.quotation_ids[0] : '');
                        showToast(json.message || 'Line awards saved.', 'success');
                        closeModal();
                        if (json.data && json.data.po_created && window.PROC_CAPS && !window.PROC_CAPS.has_finance) {
                            removeRequestFromList(requestId);
                            window.setTimeout(function() {
                                if (typeof loadPage === 'function') {
                                    loadPage('purchase-orders', typeof findNav === 'function' ? findNav('purchase-orders') : null);
                                } else {
                                    window.location.reload();
                                }
                            }, 700);
                        } else {
                            window.setTimeout(function() {
                                window.location.reload();
                            }, 700);
                        }
                    } else {
                        showToast(json.message || 'Unable to save line awards.', 'error');
                        setBusy(saveAwardsBtn, false);
                    }
                    inFlight[awardKey] = false;
                }).catch(function() {
                    showToast('Unable to save line awards. Please check your connection.', 'error');
                    setBusy(saveAwardsBtn, false);
                    inFlight[awardKey] = false;
                });
                return;
            }

            if (selectBtn) {
                event.preventDefault();
                var quotationId = selectBtn.getAttribute('data-quote-select');
                var requestId = selectBtn.getAttribute('data-request-id') || activeRequestId || '';
                var selectKey = requestKey('select', quotationId);

                if (inFlight[selectKey]) {
                    return;
                }

                inFlight[selectKey] = true;
                setBusy(selectBtn, true, 'Awarding...');

                post(window.PROC_QUOTE_CHOOSE_URL || '<?= site_url('procurement/quotations/choose'); ?>', {
                    quotation_id: quotationId,
                    selection_note: 'Awarded all lines from this quotation.'
                }).then(function(json) {
                    if (json.success) {
                        markRequestSelected(requestId, quotationId);
                        showToast(json.message || 'Quotation awarded successfully.', 'success');
                        closeModal();
                        if (json.data && json.data.po_created && window.PROC_CAPS && !window.PROC_CAPS.has_finance) {
                            removeRequestFromList(requestId);
                            window.setTimeout(function() {
                                if (typeof loadPage === 'function') {
                                    loadPage('purchase-orders', typeof findNav === 'function' ? findNav('purchase-orders') : null);
                                } else {
                                    window.location.reload();
                                }
                            }, 700);
                        } else {
                            window.setTimeout(function() {
                                window.location.reload();
                            }, 700);
                        }
                    } else {
                        showToast(json.message || 'Unable to award quotation. Use line awards for partial coverage.', 'error');
                        setBusy(selectBtn, false);
                    }
                    inFlight[selectKey] = false;
                }).catch(function() {
                    showToast('Unable to award quotation. Please check your connection.', 'error');
                    setBusy(selectBtn, false);
                    inFlight[selectKey] = false;
                });
                return;
            }

            if (financeBtn) {
                event.preventDefault();
                var requestId = financeBtn.getAttribute('data-send-awarded-finance')
                    || financeBtn.getAttribute('data-request-id')
                    || activeRequestId
                    || '';
                var qid = financeBtn.getAttribute('data-send-selected-finance');
                var financeKey = requestKey('finance', requestId || qid);

                if ((!requestId || Number(requestId) <= 0) && (!qid || Number(qid) <= 0)) {
                    showToast(window.PROC_CAPS && !window.PROC_CAPS.has_finance
                        ? 'Award all lines first, then approve the award.'
                        : 'Award all lines first, then send to Finance.', 'error');
                    return;
                }

                if (inFlight[financeKey]) {
                    return;
                }

                inFlight[financeKey] = true;
                setBusy(financeBtn, true, 'Sending...');

                var payload = {};
                if (requestId && Number(requestId) > 0) {
                    payload.sourcing_request_id = requestId;
                } else {
                    payload.quotation_id = qid;
                }

                post(window.PROC_QUOTE_SEND_FINANCE_URL || '<?= site_url('procurement/quotations/send-finance'); ?>', payload).then(function(json) {
                    if (json.success) {
                        if (!requestId && json.data && json.data.sourcing_request_id) {
                            requestId = json.data.sourcing_request_id;
                        }

                        var okMsg = json.message || ((window.PROC_CAPS && !window.PROC_CAPS.has_finance)
                            ? 'Award approved. Purchase order generated and emailed to the vendor.'
                            : 'Awarded quotation(s) sent to Finance.');
                        showToast(okMsg, 'success');
                        closeModal();
                        removeRequestFromList(requestId);
                        if (window.PROC_CAPS && !window.PROC_CAPS.has_finance && typeof loadPage === 'function') {
                            loadPage('purchase-orders', typeof findNav === 'function' ? findNav('purchase-orders') : null);
                        }
                    } else {
                        showToast(json.message || ((window.PROC_CAPS && !window.PROC_CAPS.has_finance)
                            ? 'Unable to approve awarded quotation(s).'
                            : 'Unable to send awarded quotation(s) to Finance.'), 'error');
                        setBusy(financeBtn, false);
                    }
                    inFlight[financeKey] = false;
                }).catch(function() {
                    showToast((window.PROC_CAPS && !window.PROC_CAPS.has_finance)
                        ? 'Unable to approve award. Please check your connection.'
                        : 'Unable to send to Finance. Please check your connection.', 'error');
                    setBusy(financeBtn, false);
                    inFlight[financeKey] = false;
                });
                return;
            }

            if (openBtn) {
                event.preventDefault();
                openRequest(openBtn.getAttribute('data-open-request'));
                return;
            }

            if (row && !event.target.closest('button') && !event.target.closest('a') && !event.target.closest('select') && !event.target.closest('input')) {
                openRequest(row.getAttribute('data-request-id'));
            }
        };

        handlers.keydown = function(event) {
            if (event.key === 'Escape') {
                closeModal();
            }
        };

        document.addEventListener('change', handlers.change);
        document.addEventListener('input', handlers.input);
        document.addEventListener('click', handlers.click);
        document.addEventListener('keydown', handlers.keydown);

        window.__procQuotationListCleanup = function() {
            document.removeEventListener('change', handlers.change);
            document.removeEventListener('input', handlers.input);
            document.removeEventListener('click', handlers.click);
            document.removeEventListener('keydown', handlers.keydown);
        };
    }());
</script>