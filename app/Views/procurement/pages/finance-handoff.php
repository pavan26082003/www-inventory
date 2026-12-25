<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$rows = isset($finance_handoffs) && is_array($finance_handoffs) ? $finance_handoffs : array();

if (!function_exists('fh_safe')) {
    function fh_safe($value)
    {
        if (function_exists('proc_safe')) {
            return proc_safe($value);
        }

        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('fh_money')) {
    function fh_money($value)
    {
        if (function_exists('proc_money')) {
            return proc_money($value);
        }

        return '₹' . number_format((float)$value, 2);
    }
}

if (!function_exists('fh_label')) {
    function fh_label($value)
    {
        if (function_exists('proc_label')) {
            return proc_label($value);
        }

        return ucwords(str_replace('_', ' ', (string)$value));
    }
}

if (!function_exists('fh_status_class')) {
    function fh_status_class($value)
    {
        $value = strtolower((string)$value);

        if (in_array($value, array('approved', 'accepted', 'completed', 'cleared', 'settled', 'paid', 'manual_approved', 'procurement_approved'), true)) {
            return 'approved';
        }

        if (in_array($value, array('rejected', 'declined', 'failed', 'failed_settlement', 'cancelled', 'blocked'), true)) {
            return 'rejected';
        }

        if (in_array($value, array('review', 'audit', 'auditing', 'pending_auditing', 'under_review'), true)) {
            return 'review';
        }

        return 'pending';
    }
}

if (!function_exists('fh_pick')) {
    function fh_pick($row, $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (isset($row[$key]) && $row[$key] !== '' && $row[$key] !== null) {
                return $row[$key];
            }
        }

        return $default;
    }
}

if (!function_exists('fh_payload')) {
    function fh_payload($row)
    {
        if (isset($row['finance_payload']) && is_array($row['finance_payload']) && !empty($row['finance_payload'])) {
            return $row['finance_payload'];
        }

        $payloadKeys = array('finance_payload_json', 'request_payload_json', 'request_payload', 'erp_request_payload', 'payload_json');

        foreach ($payloadKeys as $key) {
            if (!isset($row[$key]) || $row[$key] === '' || $row[$key] === null) {
                continue;
            }

            if (is_array($row[$key])) {
                return $row[$key];
            }

            $decoded = json_decode((string)$row[$key], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        if (isset($row['erp_finance_bridge']) && is_array($row['erp_finance_bridge'])) {
            foreach (array('outbound_mir', 'inbound_mir') as $mirKey) {
                if (empty($row['erp_finance_bridge'][$mirKey]['payload_json'])) {
                    continue;
                }

                $decoded = json_decode((string) $row['erp_finance_bridge'][$mirKey]['payload_json'], true);
                if (is_array($decoded) && !empty($decoded)) {
                    return $decoded;
                }
            }
        }

        if (isset($row['erp_status']) && is_array($row['erp_status']) && isset($row['erp_status']['request_payload_json'])) {
            $decoded = json_decode((string)$row['erp_status']['request_payload_json'], true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return array();
    }
}

if (!function_exists('fh_line_item')) {
    function fh_line_item(array $item)
    {
        $qty = 0;
        foreach (array('quoted_qty', 'qty', 'quantity', 'requested_qty', 'procurement_qty', 'shortage_qty') as $key) {
            if (isset($item[$key]) && is_numeric($item[$key]) && (float) $item[$key] > 0) {
                $qty = (float) $item[$key];
                break;
            }
        }

        $unitPrice = 0;
        foreach (array('unit_price', 'quoted_unit_price', 'estimated_unit_price', 'budget_unit_price') as $key) {
            if (isset($item[$key]) && is_numeric($item[$key]) && (float) $item[$key] > 0) {
                $unitPrice = (float) $item[$key];
                break;
            }
        }

        $lineTotal = 0;
        foreach (array('line_total', 'estimated_total', 'budget_total', 'quoted_total') as $key) {
            if (isset($item[$key]) && is_numeric($item[$key]) && (float) $item[$key] > 0) {
                $lineTotal = (float) $item[$key];
                break;
            }
        }

        if ($lineTotal <= 0 && $qty > 0 && $unitPrice > 0) {
            $lineTotal = $qty * $unitPrice;
        }

        $description = isset($item['description']) ? $item['description'] : '';
        if ($description === '' && isset($item['item_name'])) {
            $description = $item['item_name'];
        }
        if ($description === '' && isset($item['item_description'])) {
            $description = $item['item_description'];
        }

        return array(
            'line_no' => isset($item['line_no']) ? $item['line_no'] : 0,
            'description' => $description !== '' ? $description : 'Financial line item',
            'qty' => $qty > 0 ? $qty : '-',
            'unit_price' => $unitPrice,
            'line_total' => $lineTotal,
            'uom' => isset($item['uom']) ? $item['uom'] : 'Nos',
        );
    }
}

if (!function_exists('fh_payload_pick')) {
    function fh_payload_pick($payload, $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (isset($payload[$key]) && $payload[$key] !== '' && $payload[$key] !== null) {
                return $payload[$key];
            }
        }

        return $default;
    }
}

if (!function_exists('fh_date')) {
    function fh_date($value)
    {
        if ($value === '' || $value === null || $value === '-') {
            return '-';
        }

        $time = strtotime((string)$value);
        if (!$time) {
            return fh_safe($value);
        }

        return date('d M Y', $time);
    }
}

if (!function_exists('fh_datetime')) {
    function fh_datetime($value)
    {
        if ($value === '' || $value === null || $value === '-') {
            return '-';
        }

        $time = strtotime((string)$value);
        if (!$time) {
            return fh_safe($value);
        }

        return date('d M Y, h:i A', $time);
    }
}

if (!function_exists('fh_currency')) {
    function fh_currency($row, $payload = array())
    {
        $currency = fh_pick($row, array('currency_code', 'currency', 'base_currency', 'quotation_currency'), '');
        if ($currency === '') {
            $currency = fh_payload_pick($payload, array('currency_code', 'currency', 'base_currency'), 'INR');
        }

        return strtoupper((string)$currency);
    }
}

if (!function_exists('fh_risk_level')) {
    function fh_risk_level($amount, $status, $payload = array())
    {
        $manualRisk = fh_payload_pick($payload, array('risk_level', 'approval_risk', 'finance_risk'), '');
        if ($manualRisk !== '') {
            return strtolower((string)$manualRisk);
        }

        $status = strtolower((string)$status);
        if (in_array($status, array('rejected', 'declined', 'failed', 'failed_settlement', 'blocked'), true)) {
            return 'high';
        }

        if ((float)$amount >= 1000000) {
            return 'high';
        }

        if ((float)$amount >= 250000) {
            return 'medium';
        }

        return 'standard';
    }
}

if (!function_exists('fh_risk_class')) {
    function fh_risk_class($risk)
    {
        $risk = strtolower((string)$risk);
        if (in_array($risk, array('high', 'critical', 'blocked'), true)) {
            return 'high';
        }

        if (in_array($risk, array('medium', 'moderate', 'review'), true)) {
            return 'medium';
        }

        return 'standard';
    }
}

$metrics = array(
    'total_count' => count($rows),
    'total_value' => 0,
    'pending_value' => 0,
    'approved_value' => 0,
    'failed_value' => 0,
    'pending_count' => 0,
    'approved_count' => 0,
    'failed_count' => 0,
    'review_count' => 0
);

foreach ($rows as $row) {
    $payload = fh_payload($row);
    $status = strtolower((string)fh_pick($row, array('finance_status', 'payment_status', 'approval_status'), 'pending'));
    $amount = (float)fh_pick($row, array('amount', 'total_amount', 'quotation_total_amount', 'financial_value'), fh_payload_pick($payload, array('amount', 'total_amount', 'financial_value'), 0));

    $metrics['total_value'] += $amount;

    if (in_array($status, array('approved', 'accepted', 'completed', 'cleared', 'settled', 'paid', 'manual_approved', 'procurement_approved'), true)) {
        $metrics['approved_count']++;
        $metrics['approved_value'] += $amount;
    } elseif (in_array($status, array('rejected', 'declined', 'failed', 'failed_settlement', 'cancelled', 'blocked'), true)) {
        $metrics['failed_count']++;
        $metrics['failed_value'] += $amount;
    } elseif (in_array($status, array('review', 'audit', 'auditing', 'pending_auditing', 'under_review'), true)) {
        $metrics['review_count']++;
        $metrics['pending_value'] += $amount;
    } else {
        $metrics['pending_count']++;
        $metrics['pending_value'] += $amount;
    }
}
?>

<style>
.fh-page,
.fh-page * {
    box-sizing: border-box;
}

.fh-page {
    --fh-surface: var(--card, #ffffff);
    --fh-surface-soft: color-mix(in srgb, var(--card, #ffffff) 94%, var(--bg, #f6f8fb));
    --fh-bg-soft: color-mix(in srgb, var(--bg, #f6f8fb) 70%, var(--card, #ffffff));
    --fh-text: var(--text, #0f172a);
    --fh-muted: var(--muted, #64748b);
    --fh-line: var(--line, #e2e8f0);
    --fh-brand: var(--brand, #25346f);
    --fh-brand-2: var(--brand2, #0ea5e9);
    --fh-green: var(--green, #16a34a);
    --fh-red: var(--red, #dc2626);
    --fh-amber: var(--amber, #d97706);
    --fh-shadow: var(--shadow, 0 14px 36px rgba(15, 23, 42, .055));
    width: min(1440px, 100%);
    max-width: 100%;
    min-width: 0;
    margin: 0 auto;
    display: grid;
    gap: 14px;
    overflow-x: hidden;
    padding: 22px;
    color: var(--fh-text);
    background: transparent;
}

.fh-finance-shell {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    display: grid;
    gap: 14px;
    overflow: hidden;
}

.fh-hero {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 14px;
    align-items: center;
}

.fh-eyebrow {
    display: none;
}

.fh-eyebrow:before {
    display: none;
}

.fh-hero h2 {
    margin: 0;
    color: var(--fh-text);
    font-size: clamp(20px, 2.2vw, 26px);
    line-height: 1.18;
    font-weight: 650;
    letter-spacing: -.025em;
}

.fh-hero p {
    margin: 5px 0 0;
    max-width: 760px;
    color: var(--fh-muted);
    font-size: 12.5px;
    line-height: 1.5;
    font-weight: 500;
}

.fh-actions {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 9px;
    min-width: 0;
}

.fh-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 40px;
    min-width: 0;
    padding: 10px 14px;
    border-radius: 6px;
    border: 1px solid var(--fh-line);
    background: var(--fh-surface);
    color: var(--fh-text);
    cursor: pointer;
    text-decoration: none;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.1;
    white-space: nowrap;
    box-shadow: none;
    transition: background .14s ease, border-color .14s ease, box-shadow .14s ease, transform .14s ease, opacity .14s ease;
}

.fh-btn:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--fh-brand) 28%, var(--fh-line));
    background: color-mix(in srgb, var(--fh-brand) 5%, var(--fh-surface));
}

.fh-btn:focus-visible,
.fh-tab:focus-visible,
.fh-input:focus-visible,
.fh-select:focus-visible {
    outline: 3px solid color-mix(in srgb, var(--fh-brand-2) 25%, transparent);
    outline-offset: 2px;
}

.fh-btn.primary,
.fh-btn.dark {
    background: var(--fh-brand);
    color: #ffffff;
    border-color: var(--fh-brand);
}

html[data-proc-theme="dark"] .fh-btn.primary,
html[data-proc-theme="dark"] .fh-btn.dark {
    color: #111111;
}

.fh-btn.primary:hover,
.fh-btn.dark:hover {
    background: color-mix(in srgb, var(--fh-brand) 86%, var(--fh-brand-2));
    border-color: color-mix(in srgb, var(--fh-brand) 86%, var(--fh-brand-2));
}

.fh-btn.is-disabled,
.fh-btn:disabled {
    opacity: .58;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.fh-metrics {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 12px;
    width: 100%;
    max-width: 100%;
    min-width: 0;
}

.fh-metric {
    min-width: 0;
    padding: 15px;
    border: 1px solid var(--fh-line);
    border-radius: 8px;
    background: var(--fh-surface);
    box-shadow: var(--fh-shadow);
}

.fh-metric span {
    display: block;
    color: var(--fh-muted);
    font-size: 11px;
    font-weight: 550;
    letter-spacing: .05em;
    text-transform: uppercase;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.fh-metric strong {
    display: block;
    margin-top: 9px;
    color: var(--fh-text);
    font-size: clamp(18px, 2vw, 23px);
    line-height: 1.12;
    font-weight: 650;
    letter-spacing: -.025em;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.fh-metric small {
    display: block;
    margin-top: 7px;
    color: var(--fh-muted);
    font-size: 12px;
    line-height: 1.35;
    font-weight: 450;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.fh-toolbar {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(270px, auto);
    gap: 12px;
    align-items: center;
    width: 100%;
    max-width: 100%;
    min-width: 0;
    padding: 12px;
    border: 1px solid var(--fh-line);
    border-radius: 8px 8px 0 0;
    background: var(--fh-surface);
    box-shadow: none;
}

.fh-tabs {
    display: flex;
    gap: 8px;
    align-items: center;
    flex-wrap: wrap;
    min-width: 0;
}

.fh-tab[data-fh-tab="review"] {
    display: none;
}

.fh-tab {
    min-height: 36px;
    max-width: 100%;
    padding: 8px 12px;
    border-radius: 6px;
    border: 1px solid var(--fh-line);
    background: var(--fh-surface);
    color: var(--fh-muted);
    font-size: 12.5px;
    font-weight: 550;
    cursor: pointer;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    box-shadow: none;
    transition: background .14s ease, color .14s ease, border-color .14s ease, transform .14s ease;
}

.fh-tab:hover {
    transform: translateY(-1px);
    border-color: color-mix(in srgb, var(--fh-brand) 25%, var(--fh-line));
    color: var(--fh-brand);
    background: color-mix(in srgb, var(--fh-brand) 5%, var(--fh-surface));
}

.fh-tab.active {
    background: color-mix(in srgb, var(--fh-brand) 9%, var(--fh-surface));
    border-color: color-mix(in srgb, var(--fh-brand) 26%, var(--fh-line));
    color: var(--fh-brand);
}

.fh-filters {
    display: grid;
    grid-template-columns: minmax(180px, 320px) minmax(130px, 172px);
    align-items: center;
    justify-content: end;
    gap: 9px;
    min-width: 0;
}

.fh-input,
.fh-select {
    width: 100%;
    height: 38px;
    min-width: 0;
    border: 1px solid var(--fh-line);
    border-radius: 6px;
    background: var(--fh-surface);
    color: var(--fh-text);
    padding: 0 12px;
    font-size: 13px;
    font-weight: 500;
    outline: none;
    box-shadow: none;
}

.fh-input::placeholder {
    color: color-mix(in srgb, var(--fh-muted) 78%, transparent);
}

.fh-input:focus,
.fh-select:focus {
    border-color: color-mix(in srgb, var(--fh-brand) 42%, var(--fh-line));
    box-shadow: 0 0 0 3px color-mix(in srgb, var(--fh-brand) 12%, transparent);
}

.fh-panel {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    border: 1px solid var(--fh-line);
    border-top: 0;
    border-radius: 0 0 8px 8px;
    background: var(--fh-surface);
    overflow: hidden;
    box-shadow: var(--fh-shadow);
}

.fh-panel-head {
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 12px;
    align-items: center;
    padding: 14px 16px;
    border-bottom: 1px solid var(--fh-line);
    background: var(--fh-surface-soft);
}

.fh-panel-head strong {
    display: block;
    color: var(--fh-text);
    font-size: 15px;
    font-weight: 600;
    letter-spacing: -.01em;
}

.fh-panel-head span {
    display: block;
    margin-top: 4px;
    color: var(--fh-muted);
    font-size: 12px;
    line-height: 1.45;
    font-weight: 450;
}

.fh-panel-head div span + span {
    display: none;
}

.fh-table-wrap {
    width: 100%;
    max-width: 100%;
    min-width: 0;
    overflow-x: auto;
    -webkit-overflow-scrolling: touch;
}

.fh-table {
    width: 100%;
    min-width: 780px;
    border-collapse: separate;
    border-spacing: 0;
    table-layout: fixed;
}

.fh-table th {
    height: 42px;
    padding: 0 14px;
    text-align: left;
    border-bottom: 1px solid var(--fh-line);
    background: var(--fh-bg-soft);
    color: var(--fh-muted);
    font-size: 11px;
    font-weight: 550;
    letter-spacing: .055em;
    text-transform: uppercase;
    white-space: nowrap;
}

.fh-table td {
    height: 66px;
    padding: 12px 14px;
    border-bottom: 1px solid var(--fh-line);
    color: var(--fh-text);
    font-size: 13px;
    font-weight: 550;
    vertical-align: middle;
    min-width: 0;
}

.fh-table tr:last-child td {
    border-bottom: 0;
}

.fh-table tbody tr[data-fh-row] {
    transition: background .14s ease, box-shadow .14s ease;
    cursor: pointer;
}

.fh-table tbody tr[data-fh-row]:hover {
    background: color-mix(in srgb, var(--fh-brand) 3%, var(--fh-surface));
}

.fh-id-cell {
    display: grid;
    gap: 5px;
    min-width: 0;
}

.fh-id-cell strong,
.fh-money,
.fh-table td > strong {
    display: block;
    color: var(--fh-text);
    font-size: 13px;
    line-height: 1.25;
    font-weight: 600;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.fh-id-cell span,
.fh-muted {
    display: block;
    margin-top: 4px;
    color: var(--fh-muted);
    font-size: 11.5px;
    line-height: 1.32;
    font-weight: 450;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.fh-status {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: fit-content;
    max-width: 100%;
    min-height: 26px;
    padding: 6px 10px;
    border-radius: 999px;
    border: 1px solid var(--fh-line);
    background: var(--fh-surface);
    color: var(--fh-muted);
    font-size: 11.5px;
    line-height: 1.1;
    font-weight: 600;
    white-space: nowrap;
}

.fh-status.pending {
    color: var(--fh-amber);
    border-color: color-mix(in srgb, var(--fh-amber) 32%, var(--fh-line));
    background: color-mix(in srgb, var(--fh-amber) 10%, transparent);
}

.fh-status.review {
    color: var(--fh-brand);
    border-color: color-mix(in srgb, var(--fh-brand) 28%, var(--fh-line));
    background: color-mix(in srgb, var(--fh-brand) 9%, transparent);
}

.fh-status.approved {
    color: var(--fh-green);
    border-color: color-mix(in srgb, var(--fh-green) 30%, var(--fh-line));
    background: color-mix(in srgb, var(--fh-green) 10%, transparent);
}

.fh-status.rejected {
    color: var(--fh-red);
    border-color: color-mix(in srgb, var(--fh-red) 30%, var(--fh-line));
    background: color-mix(in srgb, var(--fh-red) 9%, transparent);
}

.fh-risk {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    color: var(--fh-text);
    font-size: 12px;
    font-weight: 550;
    white-space: nowrap;
}

.fh-risk:before {
    content: "";
    width: 7px;
    height: 7px;
    flex: 0 0 7px;
    border-radius: 50%;
    background: var(--fh-green);
}

.fh-risk.medium:before {
    background: var(--fh-amber);
}

.fh-risk.high:before {
    background: var(--fh-red);
}

.fh-open-link {
    display: inline-flex;
    margin-top: 7px;
    color: var(--fh-brand);
    font-size: 11.5px;
    font-weight: 600;
    text-decoration: none;
}

.fh-empty {
    margin: 14px;
    padding: 24px 18px;
    border: 1px dashed var(--fh-line);
    border-radius: 8px;
    text-align: center;
    background: var(--fh-bg-soft);
}

.fh-empty strong {
    display: block;
    color: var(--fh-text);
    font-size: 14px;
    font-weight: 600;
}

.fh-empty span {
    display: block;
    margin-top: 6px;
    color: var(--fh-muted);
    font-size: 12px;
    line-height: 1.5;
    font-weight: 450;
}

.fh-hidden,
.fh-table tr.fh-hidden {
    display: none;
}

.fh-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    place-items: center;
    padding: 18px;
    background: rgba(15, 23, 42, .72);
}

.fh-modal-backdrop.show {
    display: grid;
}

.fh-modal {
    width: min(1080px, calc(100vw - 36px));
    max-height: calc(100vh - 36px);
    height: min(900px, calc(100vh - 36px));
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border: 1px solid var(--fh-line);
    border-radius: 8px;
    background: #ffffff;
    box-shadow: 0 28px 80px rgba(15, 23, 42, .28);
}

.fh-modal-head {
    flex: 0 0 auto;
    display: grid;
    grid-template-columns: minmax(0, 1fr) auto;
    gap: 12px;
    align-items: center;
    padding: 16px 18px;
    border-bottom: 1px solid var(--fh-line);
    background: #f8fafc;
}

.fh-modal-head h3 {
    margin: 0;
    color: var(--fh-text);
    font-size: 18px;
    line-height: 1.22;
    font-weight: 650;
    letter-spacing: -.015em;
}

.fh-modal-head p {
    margin: 5px 0 0;
    color: var(--fh-muted);
    font-size: 12px;
    line-height: 1.45;
    font-weight: 450;
}

.fh-modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow: auto;
    padding: 14px;
    display: block;
    background: #f6f8fb;
}

.fh-section {
    min-width: 0;
    border: 1px solid var(--fh-line);
    border-radius: 8px;
    background: var(--fh-surface);
    overflow: hidden;
    box-shadow: none;
}

.fh-section-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 13px 14px;
    border-bottom: 1px solid var(--fh-line);
    background: var(--fh-surface);
}

.fh-section-head strong {
    color: var(--fh-text);
    font-size: 13.5px;
    font-weight: 600;
    letter-spacing: -.01em;
}

.fh-section-head span {
    color: var(--fh-muted);
    font-size: 11.5px;
    font-weight: 500;
    white-space: nowrap;
}

.fh-detail-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0;
}

.fh-detail-card {
    min-width: 0;
    padding: 14px;
    border-right: 1px solid var(--fh-line);
    border-bottom: 1px solid var(--fh-line);
    background: var(--fh-surface);
}

.fh-detail-card:nth-child(4n) {
    border-right: 0;
}

.fh-detail-card span {
    display: block;
    color: var(--fh-muted);
    font-size: 10.5px;
    font-weight: 550;
    letter-spacing: .055em;
    text-transform: uppercase;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.fh-detail-card strong {
    display: block;
    margin-top: 7px;
    color: var(--fh-text);
    font-size: 13px;
    line-height: 1.35;
    font-weight: 600;
    word-break: break-word;
}

.fh-ledger {
    width: 100%;
    min-width: 680px;
    border-collapse: collapse;
    table-layout: fixed;
}

.fh-section .fh-ledger {
    display: table;
}

.fh-ledger th {
    padding: 10px 12px;
    text-align: left;
    border-bottom: 1px solid var(--fh-line);
    color: var(--fh-muted);
    font-size: 10.5px;
    font-weight: 550;
    letter-spacing: .055em;
    text-transform: uppercase;
    background: var(--fh-bg-soft);
}

.fh-ledger td {
    padding: 11px 12px;
    border-bottom: 1px solid var(--fh-line);
    color: var(--fh-text);
    font-size: 12.5px;
    font-weight: 500;
    vertical-align: top;
    word-break: break-word;
}

.fh-ledger tr:last-child td {
    border-bottom: 0;
}

.fh-ledger .amount {
    text-align: right;
    color: var(--fh-text);
    font-weight: 600;
    white-space: nowrap;
}

.fh-timeline {
    display: grid;
    padding: 12px 14px 14px;
    gap: 10px;
}

.fh-timeline-item {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 4px;
    align-items: start;
    padding: 0 0 0 12px;
    border-left: 2px solid var(--fh-line);
}

.fh-timeline-dot {
    display: none;
}

.fh-timeline-item strong {
    display: block;
    color: var(--fh-text);
    font-size: 12.5px;
    font-weight: 600;
}

.fh-timeline-item span {
    display: block;
    margin-top: 3px;
    color: var(--fh-muted);
    font-size: 12px;
    line-height: 1.45;
    font-weight: 450;
}

.fh-toast-host {
    position: fixed;
    z-index: 10020;
    top: 18px;
    right: 18px;
    display: grid;
    gap: 8px;
    width: min(360px, calc(100vw - 36px));
    pointer-events: none;
}

.fh-toast {
    border: 1px solid var(--fh-line);
    border-left: 4px solid var(--fh-brand);
    border-radius: 8px;
    background: var(--fh-surface);
    color: var(--fh-text);
    padding: 11px 12px;
    box-shadow: 0 16px 34px rgba(15, 23, 42, .14);
    font-size: 13px;
    line-height: 1.45;
    font-weight: 550;
    pointer-events: auto;
}

.fh-toast.success {
    border-left-color: var(--fh-green);
}

.fh-toast.error {
    border-left-color: var(--fh-red);
}

html[data-proc-theme="dark"] .fh-page {
    --fh-surface-soft: #2a2a2a;
    --fh-bg-soft: #2a2a2a;
}

html[data-proc-theme="dark"] .fh-modal-backdrop {
    background: rgba(0, 0, 0, .56);
}

html[data-proc-theme="dark"] .fh-modal {
    box-shadow: none;
}

html[data-proc-theme="dark"] .fh-btn.primary,
html[data-proc-theme="dark"] .fh-btn.dark {
    background: #ececec;
    border-color: #ececec;
    color: #111111;
}

@media (max-width: 1180px) {
    .fh-page {
        padding: 18px;
    }

    .fh-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .fh-detail-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .fh-detail-card:nth-child(4n) {
        border-right: 1px solid var(--fh-line);
    }

    .fh-detail-card:nth-child(2n) {
        border-right: 0;
    }
}

@media (max-width: 980px) {
    .fh-hero,
    .fh-toolbar,
    .fh-panel-head,
    .fh-modal-head {
        grid-template-columns: 1fr;
    }

    .fh-actions,
    .fh-filters {
        justify-content: stretch;
    }

    .fh-filters {
        grid-template-columns: minmax(0, 1fr) minmax(130px, 180px);
    }

    .fh-panel-head span {
        display: none;
    }

    .fh-table-wrap {
        overflow: visible;
        padding: 12px;
        background: var(--fh-bg-soft);
    }

    .fh-table,
    .fh-table colgroup,
    .fh-table thead,
    .fh-table tbody,
    .fh-table tr,
    .fh-table td {
        display: block;
        width: 100%;
        min-width: 0;
    }

    .fh-table colgroup,
    .fh-table thead {
        display: none;
    }

    .fh-table tbody {
        display: grid;
        gap: 10px;
    }

    .fh-table tbody tr[data-fh-row] {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 12px;
        min-width: 0;
        padding: 12px;
        border: 1px solid var(--fh-line);
        border-radius: 8px;
        background: var(--fh-surface);
    }

    .fh-table tbody tr[data-fh-row]:hover {
        box-shadow: inset 3px 0 0 var(--fh-brand);
    }

    .fh-table tbody tr[data-fh-row] td {
        height: auto;
        min-height: 0;
        padding: 0;
        border-bottom: 0;
        display: grid;
        gap: 5px;
        align-content: start;
    }

    .fh-table tbody tr[data-fh-row] td::before {
        display: block;
        color: var(--fh-muted);
        font-size: 10px;
        line-height: 1.2;
        font-weight: 600;
        letter-spacing: .05em;
        text-transform: uppercase;
    }

    .fh-table tbody tr[data-fh-row] td:nth-child(1)::before { content: "Request ID"; }
    .fh-table tbody tr[data-fh-row] td:nth-child(2)::before { content: "Date"; }
    .fh-table tbody tr[data-fh-row] td:nth-child(3)::before { content: "Financial Value"; }
    .fh-table tbody tr[data-fh-row] td:nth-child(4)::before { content: "Currency"; }
    .fh-table tbody tr[data-fh-row] td:nth-child(5)::before { content: "Risk / Approval"; }

    .fh-table tbody tr[data-fh-row] td:nth-child(1),
    .fh-table tbody tr[data-fh-row] td:nth-child(3),
    .fh-table tbody tr[data-fh-row] td:nth-child(5) {
        grid-column: span 2;
    }

    .fh-id-cell strong,
    .fh-id-cell span,
    .fh-money,
    .fh-muted,
    .fh-table td > strong {
        white-space: normal;
    }

    .fh-table tr.fh-hidden {
        display: none;
    }
}

@media (max-width: 720px) {
    .fh-page {
        padding: 14px;
        gap: 12px;
    }

    .fh-hero {
        gap: 10px;
    }

    .fh-hero p {
        display: none;
    }

    .fh-metrics,
    .fh-filters,
    .fh-detail-grid {
        grid-template-columns: 1fr;
    }

    .fh-actions,
    .fh-btn,
    .fh-filters {
        width: 100%;
    }

    .fh-tabs {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
    }

    .fh-tab {
        width: 100%;
        text-align: center;
    }

    .fh-table tbody tr[data-fh-row] {
        grid-template-columns: 1fr;
    }

    .fh-table tbody tr[data-fh-row] td:nth-child(1),
    .fh-table tbody tr[data-fh-row] td:nth-child(3) {
        grid-column: auto;
    }

    .fh-modal-backdrop {
        padding: 8px;
    }

    .fh-modal {
        width: calc(100vw - 16px);
        height: calc(100dvh - 16px);
        max-height: calc(100dvh - 16px);
        border-radius: 8px;
    }

    .fh-modal-head {
        padding: 13px;
    }

    .fh-modal-body {
        padding: 10px;
    }

    .fh-section-head {
        display: grid;
        align-items: start;
    }

    .fh-section-head span {
        white-space: normal;
    }

    .fh-detail-card,
    .fh-detail-card:nth-child(2n),
    .fh-detail-card:nth-child(4n) {
        border-right: 0;
    }

    .fh-section {
        overflow-x: auto;
    }

    .fh-ledger {
        min-width: 620px;
    }
}

@media (max-width: 480px) {
    .fh-page {
        padding: 12px 10px;
    }

    .fh-toolbar,
    .fh-panel-head,
    .fh-table-wrap {
        padding: 10px;
    }

    .fh-tabs {
        grid-template-columns: 1fr;
    }

    .fh-metric {
        padding: 13px;
    }

    .fh-table tbody tr[data-fh-row] {
        padding: 11px;
    }

    .fh-modal-head h3 {
        font-size: 16px;
    }

    .fh-modal-head p {
        display: none;
    }
}


/* Final safe responsive fix: preserve table alignment, prevent word clipping, and keep all scroll inside the page/popup containers. */
.fh-page,
.fh-finance-shell,
.fh-panel,
.fh-toolbar,
.fh-panel-head,
.fh-modal,
.fh-modal * {
    min-width: 0;
    max-width: 100%;
}

.fh-page,
.fh-finance-shell,
.fh-panel {
    overflow-x: hidden;
}

.fh-table-wrap {
    width: 100%;
    max-width: 100%;
    overflow-x: auto !important;
    overflow-y: hidden;
    -webkit-overflow-scrolling: touch;
    scrollbar-gutter: stable;
}

.fh-table {
    min-width: 960px !important;
    width: 100%;
    max-width: none;
    table-layout: fixed;
}

.fh-table th,
.fh-table td {
    overflow: visible !important;
    text-overflow: clip !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
}

.fh-table th,
.fh-status,
.fh-risk,
.fh-open-link,
.fh-money {
    white-space: nowrap !important;
}

.fh-id-cell strong,
.fh-id-cell span,
.fh-muted,
.fh-table td > strong {
    overflow: visible !important;
    text-overflow: clip !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
}

.fh-modal-backdrop {
    overflow: hidden;
    padding: clamp(8px, 2vw, 18px);
}

.fh-modal {
    width: min(1080px, calc(100vw - 24px));
    max-width: calc(100vw - 24px);
    max-height: calc(100vh - 24px);
    height: min(900px, calc(100vh - 24px));
    display: flex;
    flex-direction: column;
    overflow: hidden;
}

.fh-modal-head {
    grid-template-columns: minmax(0, 1fr) auto;
}

.fh-modal-head .fh-btn {
    width: auto !important;
    min-width: 76px;
    max-width: 140px;
    flex: 0 0 auto;
    white-space: nowrap !important;
}

.fh-modal-body {
    flex: 1 1 auto;
    min-height: 0;
    overflow-y: auto !important;
    overflow-x: auto !important;
    overscroll-behavior: contain;
}

#fhModalBody {
    width: 100%;
    min-width: 0;
    max-width: 100%;
    display: block;
}

#fhModalBody .fh-section {
    width: 100%;
    max-width: 100%;
    overflow-x: auto !important;
    overflow-y: visible;
    -webkit-overflow-scrolling: touch;
    scrollbar-gutter: stable;
}

#fhModalBody .fh-section-head,
#fhModalBody .fh-detail-grid,
#fhModalBody .fh-timeline {
    min-width: 0;
    max-width: 100%;
}

#fhModalBody .fh-section-head strong,
#fhModalBody .fh-section-head span,
.fh-modal-head h3,
.fh-modal-head p,
#fhModalBody .fh-detail-card span,
#fhModalBody .fh-detail-card strong,
#fhModalBody .fh-timeline-item strong,
#fhModalBody .fh-timeline-item span {
    white-space: normal !important;
    overflow: visible !important;
    text-overflow: clip !important;
    word-break: normal !important;
    overflow-wrap: break-word !important;
}

#fhModalBody .fh-status,
#fhModalBody .fh-risk,
#fhModalBody .fh-money,
#fhModalBody .fh-ledger .amount {
    white-space: nowrap !important;
    overflow: visible !important;
    text-overflow: clip !important;
    word-break: normal !important;
    overflow-wrap: normal !important;
}

#fhModalBody .fh-ledger {
    width: 100%;
    min-width: 760px;
    max-width: none;
    table-layout: fixed;
}

#fhModalBody .fh-ledger th,
#fhModalBody .fh-ledger td {
    white-space: normal !important;
    overflow: visible !important;
    text-overflow: clip !important;
    word-break: normal !important;
    overflow-wrap: break-word !important;
    vertical-align: top;
}

#fhModalBody .fh-ledger .amount {
    text-align: right;
}

@media (max-width: 980px) {
    .fh-table-wrap {
        overflow-x: auto !important;
        overflow-y: hidden;
        padding-left: 0;
        padding-right: 0;
    }

    .fh-table {
        min-width: 960px !important;
        width: 960px;
        table-layout: fixed;
    }

    .fh-table colgroup {
        display: table-column-group;
    }

    .fh-table thead {
        display: table-header-group;
    }

    .fh-table tbody {
        display: table-row-group;
    }

    .fh-table tr {
        display: table-row;
    }

    .fh-table th,
    .fh-table td {
        display: table-cell;
        height: auto;
        min-width: 0;
        vertical-align: top;
    }

    .fh-table th {
        padding: 8px 10px;
        font-size: 9.5px;
        line-height: 1.25;
        white-space: nowrap !important;
    }

    .fh-table td {
        padding: 10px;
        font-size: 12px;
        line-height: 1.34;
    }

    .fh-id-cell strong,
    .fh-id-cell span,
    .fh-muted,
    .fh-table td > strong {
        white-space: normal !important;
    }

    .fh-money,
    .fh-status,
    .fh-risk,
    .fh-open-link {
        white-space: nowrap !important;
    }

    .fh-modal-head {
        grid-template-columns: minmax(0, 1fr) auto;
    }
}

@media (max-width: 720px) {
    .fh-modal-backdrop {
        padding: 8px;
        place-items: center;
    }

    .fh-modal {
        width: calc(100vw - 16px);
        height: calc(100dvh - 16px);
        max-height: calc(100dvh - 16px);
        border-radius: 8px;
    }

    .fh-modal-head {
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 10px;
        padding: 12px;
    }

    .fh-modal-head .fh-btn {
        min-width: 70px;
        min-height: 36px;
        padding: 8px 10px;
        font-size: 12px;
    }

    .fh-modal-head p {
        display: block;
        font-size: 11px;
        line-height: 1.35;
    }

    .fh-modal-body {
        padding: 10px;
        gap: 10px;
    }

    #fhModalBody {
        gap: 10px;
    }

    #fhModalBody .fh-detail-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    #fhModalBody .fh-detail-card:nth-child(2n) {
        border-right: 0;
    }

    #fhModalBody .fh-detail-card:nth-child(4n) {
        border-right: 0;
    }

    #fhModalBody .fh-ledger {
        min-width: 720px;
    }

    #fhModalBody .fh-ledger th,
    #fhModalBody .fh-ledger td {
        padding: 9px 8px;
        font-size: 11px;
        line-height: 1.35;
    }
}

@media (max-width: 520px) {
    .fh-table {
        min-width: 930px !important;
        width: 930px;
    }

    .fh-table th {
        padding: 7px 8px;
        font-size: 8.75px;
        letter-spacing: .025em;
    }

    .fh-table td {
        padding: 9px 8px;
        font-size: 11px;
    }

    .fh-modal-head h3 {
        font-size: 15px;
        line-height: 1.22;
    }

    .fh-modal-head p {
        display: none;
    }

    #fhModalBody .fh-detail-grid {
        grid-template-columns: 1fr;
    }

    #fhModalBody .fh-detail-card,
    #fhModalBody .fh-detail-card:nth-child(2n),
    #fhModalBody .fh-detail-card:nth-child(4n) {
        border-right: 0;
    }

    #fhModalBody .fh-ledger {
        min-width: 680px;
    }

    #fhModalBody .fh-ledger th,
    #fhModalBody .fh-ledger td {
        padding: 8px 7px;
        font-size: 10.5px;
    }
}

@media (max-width: 380px) {
    .fh-modal {
        width: calc(100vw - 10px);
        height: calc(100dvh - 10px);
        max-height: calc(100dvh - 10px);
    }

    .fh-modal-backdrop {
        padding: 5px;
    }

    .fh-modal-head {
        padding: 10px;
        gap: 8px;
    }

    .fh-modal-head .fh-btn {
        min-width: 62px;
        min-height: 34px;
        padding: 7px 8px;
        font-size: 11px;
    }

    .fh-modal-body {
        padding: 7px;
    }

    #fhModalBody .fh-ledger {
        min-width: 640px;
    }
}


/* --------------------------------------------------------------------------
   Final enterprise responsive correction
   - KPI cards stay consistent: 4 in one row on desktop, 2 x 2 on smaller screens.
   - Main list remains a real table on mobile, with wrapping instead of clipping.
   - Modal uses a fixed viewport-safe shell with a clearly visible vertical scrollbar.
-------------------------------------------------------------------------- */
.fh-page,
.fh-page * {
    box-sizing: border-box;
}

.fh-page {
    width: min(100%, 90rem);
    max-width: 100%;
    min-width: 0;
    overflow-x: hidden;
}

.fh-finance-shell,
.fh-metrics,
.fh-toolbar,
.fh-tabs,
.fh-filters,
.fh-panel,
.fh-panel-head,
.fh-table-wrap,
.fh-table,
.fh-modal,
.fh-modal-body,
.fh-section,
.fh-detail-grid,
.fh-ledger {
    max-width: 100%;
    min-width: 0;
}

.fh-metrics {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    grid-auto-rows: 1fr;
    align-items: stretch;
    gap: clamp(.625rem, 1vw, .875rem);
}

.fh-metric {
    display: grid;
    grid-template-rows: auto auto 1fr;
    align-content: start;
    min-height: clamp(6.25rem, 8vw, 7.25rem);
    height: 100%;
    padding: clamp(.7rem, 1vw, .95rem);
}

.fh-metric span,
.fh-metric strong,
.fh-metric small {
    max-width: 100%;
    min-width: 0;
    white-space: normal;
    overflow: visible;
    text-overflow: clip;
    overflow-wrap: anywhere;
    word-break: normal;
}

.fh-metric span {
    line-height: 1.25;
}

.fh-metric strong {
    font-size: clamp(1rem, 1.6vw, 1.35rem);
    line-height: 1.12;
}

.fh-metric small {
    align-self: end;
    line-height: 1.35;
}

.fh-table-wrap {
    width: 100%;
    overflow-x: hidden !important;
}

.fh-table {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    table-layout: fixed !important;
    border-collapse: separate;
    border-spacing: 0;
}

.fh-table th,
.fh-table td,
.fh-table td *,
.fh-id-cell,
.fh-id-cell strong,
.fh-id-cell span,
.fh-money,
.fh-muted,
.fh-status,
.fh-risk,
.fh-open-link {
    max-width: 100%;
    min-width: 0;
    white-space: normal;
    overflow-wrap: anywhere;
    word-break: normal;
    hyphens: auto;
}

.fh-status,
.fh-risk {
    width: fit-content;
    max-width: 100%;
}

.fh-modal-backdrop {
    position: fixed;
    inset: 0;
    z-index: 9999;
    padding: clamp(.5rem, 1.8vw, 1.125rem);
    place-items: center;
    overflow: hidden !important;
    background: rgba(15, 23, 42, .72);
}

.fh-modal-backdrop.show {
    display: grid;
}

.fh-modal {
    width: min(100%, 70rem);
    height: min(54rem, calc(100vh - 2rem));
    max-height: calc(100vh - 2rem);
    display: flex;
    flex-direction: column;
    overflow: hidden !important;
    border-radius: 8px;
    background: #fff;
}

.fh-modal-head {
    min-width: 0;
    flex: 0 0 auto;
}

.fh-modal-head > div {
    min-width: 0;
}

.fh-modal-head h3,
.fh-modal-head p {
    max-width: 100%;
    overflow-wrap: anywhere;
}

.fh-modal-body {
    flex: 1 1 auto;
    min-height: 0 !important;
    overflow-x: auto !important;
    overflow-y: auto !important;
    overscroll-behavior: contain;
    padding: 14px;
    background: #f6f8fb;
}

.fh-detail-grid {
    grid-auto-rows: 1fr;
}

.fh-detail-card {
    display: grid;
    align-content: start;
    min-height: 5.25rem;
}

.fh-detail-card span,
.fh-detail-card strong,
.fh-ledger th,
.fh-ledger td,
.fh-timeline-item,
.fh-timeline-item * {
    max-width: 100%;
    min-width: 0;
    overflow-wrap: anywhere;
    word-break: normal;
    white-space: normal;
}

@media (max-width: 64rem) {
    .fh-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
}

@media (max-width: 48rem) {
    .fh-page {
        width: 100%;
        padding: .5rem;
        overflow-x: hidden;
    }

    .fh-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: .5rem;
    }

    .fh-metric {
        min-height: 5.85rem;
        padding: .65rem;
        border-radius: 8px;
    }

    .fh-metric span {
        font-size: .58rem;
        letter-spacing: .035em;
    }

    .fh-metric strong {
        margin-top: .38rem;
        font-size: clamp(.9rem, 5vw, 1.12rem);
    }

    .fh-metric small {
        margin-top: .35rem;
        font-size: .62rem;
    }

    .fh-toolbar,
    .fh-panel-head {
        grid-template-columns: minmax(0, 1fr) !important;
    }

    .fh-tabs {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }

    .fh-tab {
        min-width: 0;
        width: 100%;
        white-space: normal;
        text-align: center;
    }

    .fh-table colgroup col:nth-child(1) { width: 30% !important; }
    .fh-table colgroup col:nth-child(2) { width: 18% !important; }
    .fh-table colgroup col:nth-child(3) { width: 22% !important; }
    .fh-table colgroup col:nth-child(4) { width: 12% !important; }
    .fh-table colgroup col:nth-child(5) { width: 18% !important; }

    .fh-table {
        display: table !important;
    }

    .fh-table thead {
        display: table-header-group !important;
    }

    .fh-table tbody {
        display: table-row-group !important;
    }

    .fh-table tr,
    .fh-table tbody tr[data-fh-row] {
        display: table-row !important;
    }

    .fh-table th,
    .fh-table td,
    .fh-table tbody tr[data-fh-row] td {
        display: table-cell !important;
        width: auto !important;
        padding: .46rem .24rem !important;
        vertical-align: top;
        border-bottom: 1px solid var(--fh-line);
    }

    .fh-table th {
        font-size: .46rem !important;
        line-height: 1.15;
        letter-spacing: 0;
    }

    .fh-table td,
    .fh-id-cell strong,
    .fh-money,
    .fh-table td > strong {
        font-size: .55rem !important;
        line-height: 1.2;
    }

    .fh-id-cell span,
    .fh-muted,
    .fh-status,
    .fh-risk,
    .fh-open-link {
        font-size: .46rem !important;
        line-height: 1.15;
    }

    .fh-status {
        min-height: 1.05rem;
        padding: .12rem .16rem;
    }

    .fh-risk {
        gap: .16rem;
    }

    .fh-risk::before {
        width: .28rem;
        height: .28rem;
        flex-basis: .28rem;
    }

    .fh-modal-backdrop {
        place-items: center;
        padding: .5rem;
    }

    .fh-modal {
        width: 100%;
        height: calc(100dvh - 1rem) !important;
        max-height: calc(100dvh - 1rem) !important;
    }

    .fh-modal-head {
        grid-template-columns: minmax(0, 1fr) auto !important;
        padding: .75rem;
        gap: .5rem;
    }

    .fh-modal-head h3 {
        font-size: .95rem;
    }

    .fh-modal-head p {
        font-size: .66rem;
    }

    .fh-modal-head .fh-btn {
        width: auto !important;
        min-height: 2rem;
        padding: .4rem .55rem;
        font-size: .68rem;
    }

    .fh-modal-body {
        padding: .65rem .75rem .75rem .65rem !important;
        gap: .65rem;
    }

    .fh-detail-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        padding: .6rem !important;
        gap: .5rem !important;
    }

    .fh-detail-card {
        min-height: 4.6rem;
        padding: .6rem;
    }

    .fh-detail-card span {
        font-size: .52rem;
        letter-spacing: .035em;
    }

    .fh-detail-card strong {
        font-size: .66rem;
        line-height: 1.25;
    }

}

@media (max-width: 30rem) {
    .fh-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }

    .fh-metric {
        min-height: 5.65rem;
        padding: .55rem;
    }

    .fh-metric span {
        font-size: .52rem;
    }

    .fh-metric strong {
        font-size: .95rem;
    }

    .fh-metric small {
        font-size: .55rem;
    }

    .fh-table colgroup col:nth-child(1) { width: 30% !important; }
    .fh-table colgroup col:nth-child(2) { width: 18% !important; }
    .fh-table colgroup col:nth-child(3) { width: 22% !important; }
    .fh-table colgroup col:nth-child(4) { width: 12% !important; }
    .fh-table colgroup col:nth-child(5) { width: 18% !important; }

    .fh-table th,
    .fh-table td,
    .fh-table tbody tr[data-fh-row] td {
        padding: .38rem .18rem !important;
    }

    .fh-table th {
        font-size: .41rem !important;
    }

    .fh-table td,
    .fh-id-cell strong,
    .fh-money,
    .fh-table td > strong {
        font-size: .5rem !important;
    }

    .fh-id-cell span,
    .fh-muted,
    .fh-status,
    .fh-risk,
    .fh-open-link {
        font-size: .42rem !important;
    }

    .fh-modal-backdrop {
        padding: .375rem;
    }

    .fh-modal {
        height: calc(100dvh - .75rem) !important;
        max-height: calc(100dvh - .75rem) !important;
    }

    .fh-modal-head {
        padding: .65rem;
    }

    .fh-modal-body {
        padding: .55rem .65rem .65rem .55rem !important;
    }

    .fh-detail-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        padding: .5rem !important;
    }

    .fh-detail-card {
        padding: .5rem;
    }
}
/* ==========================================================
   FINAL RESPONSIVE CONSISTENCY PATCH - Finance Handoff
   Keep KPI + filters + list consistent across all screens
   No horizontal overflow, no text cutting, modal uses tabs
   ========================================================== */

.fh-page,
.fh-page *,
.fh-modal-backdrop,
.fh-modal-backdrop * {
    box-sizing: border-box !important;
}

html,
body {
    max-width: 100% !important;
    overflow-x: hidden !important;
}

.fh-page {
    width: 100% !important;
    max-width: 90rem !important;
    min-width: 0 !important;
    margin: 0 auto !important;
    padding: clamp(.5rem, 1vw, 1rem) !important;
    overflow-x: hidden !important;
}

.fh-finance-shell,
.fh-panel,
.fh-toolbar,
.fh-tabs,
.fh-filters,
.fh-table-wrap,
.fh-table,
.fh-modal,
.fh-modal-body,
.fh-section,
.fh-detail-grid,
.fh-ledger {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
}

/* =========================
   KPI CARDS - CONSISTENT
   ========================= */

.fh-metrics {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: clamp(.5rem, .9vw, .875rem) !important;
    align-items: stretch !important;
}

.fh-metric {
    min-width: 0 !important;
    min-height: 6.25rem !important;
    padding: clamp(.7rem, 1vw, .95rem) !important;
    border-radius: 8px !important;
    display: flex !important;
    flex-direction: column !important;
    justify-content: space-between !important;
    overflow: hidden !important;
}

.fh-metric span,
.fh-metric strong,
.fh-metric small {
    max-width: 100% !important;
    min-width: 0 !important;
    white-space: normal !important;
    overflow: visible !important;
    text-overflow: clip !important;
    overflow-wrap: anywhere !important;
    word-break: normal !important;
}

.fh-metric span {
    font-size: clamp(.62rem, .72vw, .72rem) !important;
    line-height: 1.25 !important;
    letter-spacing: .035em !important;
}

.fh-metric strong {
    margin-top: .45rem !important;
    font-size: clamp(1rem, 1.45vw, 1.35rem) !important;
    line-height: 1.15 !important;
}

.fh-metric small {
    margin-top: .45rem !important;
    font-size: clamp(.64rem, .8vw, .76rem) !important;
    line-height: 1.3 !important;
}

/* =========================
   FILTERS / TABS - CONSISTENT
   ========================= */

.fh-toolbar {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) minmax(12rem, 22rem) !important;
    gap: clamp(.5rem, .9vw, .75rem) !important;
    align-items: center !important;
    padding: clamp(.6rem, 1vw, .8rem) !important;
    overflow: hidden !important;
}

.fh-tabs {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: clamp(.3rem, .55vw, .5rem) !important;
    overflow: hidden !important;
}

.fh-tab[data-fh-tab="review"] {
    display: none !important;
}

.fh-tab {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    min-height: 2.25rem !important;
    padding: .45rem .5rem !important;
    border-radius: 6px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    text-align: center !important;
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    word-break: normal !important;
    line-height: 1.15 !important;
    font-size: clamp(.62rem, .78vw, .76rem) !important;
}

.fh-filters {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) !important;
    width: 100% !important;
}

.fh-input,
.fh-select {
    width: 100% !important;
    max-width: 100% !important;
    min-width: 0 !important;
    height: 2.35rem !important;
    border-radius: 6px !important;
    font-size: clamp(.72rem, .85vw, .82rem) !important;
}

/* =========================
   LIST TABLE - SAME STRUCTURE
   ========================= */

.fh-table-wrap {
    width: 100% !important;
    max-width: 100% !important;
    overflow-x: hidden !important;
}

.fh-table {
    width: 100% !important;
    min-width: 0 !important;
    table-layout: fixed !important;
    border-collapse: separate !important;
    border-spacing: 0 !important;
}

.fh-table colgroup col:nth-child(1) { width: 30% !important; }
.fh-table colgroup col:nth-child(2) { width: 18% !important; }
.fh-table colgroup col:nth-child(3) { width: 22% !important; }
.fh-table colgroup col:nth-child(4) { width: 12% !important; }
.fh-table colgroup col:nth-child(5) { width: 18% !important; }

.fh-table th,
.fh-table td {
    min-width: 0 !important;
    max-width: 100% !important;
    white-space: normal !important;
    overflow: visible !important;
    text-overflow: clip !important;
    overflow-wrap: anywhere !important;
    word-break: normal !important;
    vertical-align: top !important;
}

.fh-table th {
    padding: .65rem .55rem !important;
    font-size: clamp(.52rem, .7vw, .68rem) !important;
    line-height: 1.2 !important;
    letter-spacing: .035em !important;
}

.fh-table td {
    padding: .7rem .55rem !important;
    font-size: clamp(.64rem, .82vw, .82rem) !important;
    line-height: 1.3 !important;
}

.fh-id-cell,
.fh-id-cell strong,
.fh-id-cell span,
.fh-money,
.fh-muted,
.fh-status,
.fh-risk,
.fh-open-link,
.fh-table td > strong {
    max-width: 100% !important;
    min-width: 0 !important;
    white-space: normal !important;
    overflow: visible !important;
    text-overflow: clip !important;
    overflow-wrap: anywhere !important;
    word-break: normal !important;
}

.fh-status,
.fh-risk {
    width: fit-content !important;
    max-width: 100% !important;
}

/* =========================
   MODAL / POPUP
   ========================= */

html.fh-modal-locked,
body.fh-modal-locked {
    overflow: hidden !important;
    height: 100% !important;
}

.fh-modal-backdrop {
    position: fixed !important;
    inset: 0 !important;
    z-index: 9999 !important;
    display: none !important;
    place-items: center !important;
    padding: clamp(.5rem, 1.2vw, 1rem) !important;
    overflow: hidden !important;
    background: rgba(15, 23, 42, .72) !important;
    backdrop-filter: none !important;
}

.fh-modal-backdrop.show {
    display: grid !important;
}

.fh-modal {
    width: min(96vw, 72rem) !important;
    height: min(90vh, 48rem) !important;
    max-width: calc(100vw - 1rem) !important;
    max-height: calc(100vh - 1rem) !important;
    min-width: 0 !important;
    min-height: 0 !important;
    display: flex !important;
    flex-direction: column !important;
    overflow: hidden !important;
    border-radius: 8px !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    box-shadow: 0 24px 64px rgba(15, 23, 42, .35) !important;
}

html[data-proc-theme="dark"] .fh-modal {
    background: #1f1f1f !important;
    border-color: #3a3a3a !important;
}

.fh-modal-head {
    flex: 0 0 auto !important;
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) auto !important;
    gap: .75rem !important;
    align-items: center !important;
    padding: clamp(.7rem, 1vw, 1rem) !important;
    background: #f8fafc !important;
    border-bottom: 1px solid #e2e8f0 !important;
}

html[data-proc-theme="dark"] .fh-modal-head {
    background: #2a2a2a !important;
    border-bottom-color: #3a3a3a !important;
}

.fh-modal-head h3,
.fh-modal-head p {
    max-width: 100% !important;
    min-width: 0 !important;
    overflow-wrap: anywhere !important;
}

.fh-modal-head h3 {
    font-size: clamp(1rem, 1.2vw, 1.18rem) !important;
    line-height: 1.2 !important;
}

.fh-modal-head p {
    font-size: clamp(.68rem, .82vw, .78rem) !important;
    line-height: 1.35 !important;
}

.fh-modal-head .fh-btn {
    width: auto !important;
    min-width: max-content !important;
    white-space: nowrap !important;
}

.fh-modal-body,
#fhModalBody {
    flex: 1 1 auto !important;
    min-height: 0 !important;
    overflow-y: auto !important;
    overflow-x: auto !important;
    padding: clamp(.65rem, 1vw, 1rem) !important;
    display: block !important;
    background: #f6f8fb !important;
    -webkit-overflow-scrolling: touch !important;
}

html[data-proc-theme="dark"] .fh-modal-body,
html[data-proc-theme="dark"] #fhModalBody {
    background: #1a1a1a !important;
}

#fhModalBody .fh-section {
    background: #ffffff !important;
    overflow: visible !important;
}

html[data-proc-theme="dark"] #fhModalBody .fh-section {
    background: #242424 !important;
}

/* Popup tabs */

.fh-popup-tabs {
    position: sticky !important;
    top: 0 !important;
    z-index: 5 !important;
    display: grid !important;
    grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
    gap: .45rem !important;
    padding: .45rem !important;
    margin-bottom: .75rem !important;
    border: 1px solid var(--fh-line) !important;
    border-radius: 8px !important;
    background: var(--fh-surface) !important;
}

.fh-popup-tab {
    width: 100% !important;
    min-width: 0 !important;
    border: 1px solid var(--fh-line) !important;
    border-radius: 6px !important;
    background: var(--fh-surface-soft) !important;
    color: var(--fh-muted) !important;
    padding: .55rem .5rem !important;
    font-size: clamp(.65rem, .82vw, .78rem) !important;
    font-weight: 600 !important;
    line-height: 1.15 !important;
    cursor: pointer !important;
    white-space: normal !important;
    overflow-wrap: anywhere !important;
}

.fh-popup-tab.active {
    color: var(--fh-brand) !important;
    border-color: color-mix(in srgb, var(--fh-brand) 35%, var(--fh-line)) !important;
    background: color-mix(in srgb, var(--fh-brand) 9%, var(--fh-surface)) !important;
}

.fh-modal-pane {
    display: none !important;
}

.fh-modal-pane.active {
    display: block !important;
}

/* Popup content */

.fh-section {
    width: 100% !important;
    min-width: 0 !important;
    overflow: hidden !important;
    border-radius: 8px !important;
    margin-bottom: .75rem !important;
}

.fh-section-head {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) auto !important;
    gap: .75rem !important;
    align-items: center !important;
}

.fh-section-head strong,
.fh-section-head span {
    max-width: 100% !important;
    min-width: 0 !important;
    overflow-wrap: anywhere !important;
}

.fh-detail-grid {
    display: grid !important;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
}

.fh-detail-card,
.fh-detail-card span,
.fh-detail-card strong {
    min-width: 0 !important;
    max-width: 100% !important;
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    word-break: normal !important;
}

.fh-ledger {
    width: 100% !important;
    min-width: 0 !important;
    max-width: 100% !important;
    table-layout: fixed !important;
}

.fh-ledger th,
.fh-ledger td {
    white-space: normal !important;
    overflow-wrap: anywhere !important;
    word-break: normal !important;
}

/* =========================
   RESPONSIVE BREAKPOINTS
   ========================= */

@media (max-width: 64rem) {
    .fh-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }

    .fh-toolbar {
        grid-template-columns: minmax(0, 1fr) minmax(10rem, 16rem) !important;
    }

    .fh-detail-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }
}

@media (max-width: 48rem) {
    .fh-page {
        padding: .5rem !important;
    }

    .fh-toolbar {
        grid-template-columns: minmax(0, 1fr) !important;
    }

    .fh-tabs {
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    }

    .fh-tab {
        min-height: 2rem !important;
        padding: .35rem .25rem !important;
        font-size: clamp(.5rem, 1.6vw, .62rem) !important;
        line-height: 1.12 !important;
    }

    .fh-table th {
        padding: .45rem .25rem !important;
        font-size: clamp(.4rem, 1.35vw, .52rem) !important;
        letter-spacing: 0 !important;
    }

    .fh-table td {
        padding: .5rem .25rem !important;
        font-size: clamp(.5rem, 1.45vw, .64rem) !important;
        line-height: 1.2 !important;
    }

    .fh-id-cell span,
    .fh-muted,
    .fh-open-link {
        font-size: clamp(.42rem, 1.2vw, .55rem) !important;
    }

    .fh-status,
    .fh-risk {
        font-size: clamp(.42rem, 1.2vw, .55rem) !important;
        line-height: 1.15 !important;
    }

    .fh-modal {
        width: calc(100vw - .75rem) !important;
        height: calc(100dvh - .75rem) !important;
        max-width: calc(100vw - .75rem) !important;
        max-height: calc(100dvh - .75rem) !important;
    }

    .fh-popup-tabs {
        grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
        gap: .3rem !important;
    }

    .fh-popup-tab {
        padding: .42rem .25rem !important;
        font-size: clamp(.5rem, 1.55vw, .62rem) !important;
    }

    .fh-detail-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    }

    .fh-ledger th,
    .fh-ledger td {
        padding: .42rem .25rem !important;
        font-size: clamp(.46rem, 1.35vw, .62rem) !important;
        line-height: 1.15 !important;
    }
}

@media (max-width: 30rem) {
    .fh-metrics {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: .45rem !important;
    }

    .fh-metric {
        min-height: 5.5rem !important;
        padding: .55rem !important;
    }

    .fh-metric span {
        font-size: .52rem !important;
    }

    .fh-metric strong {
        font-size: .92rem !important;
    }

    .fh-metric small {
        font-size: .55rem !important;
    }

    .fh-table th {
        font-size: .38rem !important;
        padding: .35rem .14rem !important;
    }

    .fh-table td {
        font-size: .46rem !important;
        padding: .38rem .14rem !important;
    }

    .fh-id-cell span,
    .fh-muted,
    .fh-open-link,
    .fh-status,
    .fh-risk {
        font-size: .36rem !important;
    }

    .fh-modal-head {
        padding: .5rem !important;
    }

    .fh-modal-head h3 {
        font-size: .78rem !important;
    }

    .fh-modal-head p {
        display: none !important;
    }

    .fh-popup-tab {
        font-size: .48rem !important;
        padding: .34rem .12rem !important;
    }
}

/* Keep dashboard table scrolling simple; do not constrain the panel awkwardly */
.fh-table-wrap {
    max-height: min(58vh, 36rem);
    overflow: auto !important;
}
</style>


<div class="fh-page">
    <section class="fh-finance-shell">
        <header class="fh-hero">
            <div>
                <div class="fh-eyebrow">Finance Control Center</div>
                <h2>Financial Handoff</h2>
                <p>When Finance approves a request, the purchase order is generated automatically.</p>
            </div>
           
        </header>

        <section class="fh-metrics" aria-label="Financial request summary">
            <div class="fh-metric"><span>Total Financial Value</span><strong><?= fh_money($metrics['total_value']); ?></strong><small><?= (int)$metrics['total_count']; ?> financial requests tracked</small></div>
            <div class="fh-metric"><span>Pending Settlements</span><strong><?= fh_money($metrics['pending_value']); ?></strong><small><?= (int)($metrics['pending_count'] + $metrics['review_count']); ?> awaiting finance action</small></div>
            <div class="fh-metric"><span>Approved Volume</span><strong><?= fh_money($metrics['approved_value']); ?></strong><small><?= (int)$metrics['approved_count']; ?> cleared requests</small></div>
            <div class="fh-metric"><span>Failed / Rejected Value</span><strong><?= fh_money($metrics['failed_value']); ?></strong><small><?= (int)$metrics['failed_count']; ?> financial exceptions</small></div>
        </section>
    </section>

    <section class="fh-toolbar" aria-label="Financial request categories">
        <div class="fh-tabs" role="tablist">
            <button class="fh-tab active" type="button" data-fh-tab="">All Requests</button>
            <button class="fh-tab" type="button" data-fh-tab="pending">Pending Settlement</button>
            <button class="fh-tab" type="button" data-fh-tab="review">Pending Auditing</button>
            <button class="fh-tab" type="button" data-fh-tab="approved">Approved</button>
            <button class="fh-tab" type="button" data-fh-tab="rejected">Failed / Rejected</button>
        </div>
        <div class="fh-filters">
            <input class="fh-input" id="fhSearch" type="search" placeholder="Search request ID, amount, status">

        </div>
    </section>

    <section class="fh-panel">
        <header class="fh-panel-head">
            <div>
                <strong>Main Financial Requests Dashboard</strong>
                <span>Finance approval tracking: Request ID, Date, Financial Value, Currency, and Risk / Approval. Approved requests generate a PO automatically.</span>
            </div>
        </header>

        <?php if (empty($rows)): ?>
            <div class="fh-empty">
                <strong>No financial requests</strong>
                <span>Approved financial requests will appear here once they are submitted to the Finance queue.</span>
            </div>
        <?php else: ?>
            <div class="fh-table-wrap">
                <table class="fh-table">
                    <colgroup>
                        <col style="width:30%">
                        <col style="width:18%">
                        <col style="width:22%">
                        <col style="width:12%">
                        <col style="width:18%">
                    </colgroup>
                    <thead>
                        <tr>
                            <th>Request ID</th>
                            <th>Date</th>
                            <th>Financial Value</th>
                            <th>Currency</th>
                            <th>Risk / Approval</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $index => $r): ?>
                            <?php
                            $payload = fh_payload($r);
                            $erpStatus = isset($r['erp_status']) && is_array($r['erp_status']) ? $r['erp_status'] : array();
                            $financeStatus = strtolower((string)fh_pick($r, array('finance_status', 'payment_status'), fh_payload_pick($payload, array('finance_status', 'payment_status'), 'pending')));
                            $statusClass = fh_status_class($financeStatus);
                            $amount = (float)fh_pick($r, array('amount', 'total_amount', 'quotation_total_amount', 'financial_value'), fh_payload_pick($payload, array('amount', 'total_amount', 'financial_value'), 0));
                            $currency = fh_currency($r, $payload);
                            $requestId = fh_pick($r, array('handoff_no', 'finance_request_no', 'erp_request_no', 'request_no'), '-');
                            $erpRequestId = fh_pick($r, array('erp_finance_request_id', 'erp_request_id'), '-');
                            $date = fh_pick($r, array('sent_at', 'approved_at', 'reviewed_at', 'created_at', 'updated_at'), '-');
                            $approvalStatus = strtolower((string)fh_pick($r, array('approval_status'), isset($erpStatus['approval_status']) ? $erpStatus['approval_status'] : $financeStatus));
                            $fulfillmentStatus = strtolower((string)(isset($erpStatus['fulfillment_status']) ? $erpStatus['fulfillment_status'] : fh_payload_pick($payload, array('fulfillment_status'), 'finance_review_pending')));
                            $riskLevel = fh_risk_level($amount, $financeStatus, $payload);
                            $riskClass = fh_risk_class($riskLevel);
                            $taxAmount = fh_payload_pick($payload, array('tax_amount', 'gst_amount', 'total_tax'), fh_pick($r, array('tax_amount', 'gst_amount', 'total_tax'), ''));
                            if (($taxAmount === '' || (float) $taxAmount <= 0) && isset($payload['commercials']['tax_amount'])) {
                                $taxAmount = $payload['commercials']['tax_amount'];
                            }
                            $netAmount = $taxAmount !== '' ? max(0, $amount - (float)$taxAmount) : '';
                            $fxRate = fh_payload_pick($payload, array('fx_rate', 'conversion_rate', 'exchange_rate'), fh_pick($r, array('fx_rate', 'conversion_rate', 'exchange_rate'), '1.0000'));
                            $baseCurrency = fh_payload_pick($payload, array('base_currency'), $currency);
                            $dueDate = fh_payload_pick($payload, array('due_date', 'payment_due_date', 'settlement_due_date'), fh_pick($r, array('due_date', 'payment_due_date'), 'Not captured'));
                            $paymentTerms = fh_payload_pick($payload, array('payment_terms', 'billing_terms', 'terms'), fh_pick($r, array('payment_terms'), 'Not captured'));
                            if (($paymentTerms === '' || $paymentTerms === 'Not captured') && isset($payload['commercials']['payment_terms']) && trim((string) $payload['commercials']['payment_terms']) !== '') {
                                $paymentTerms = $payload['commercials']['payment_terms'];
                            }
                            $gateway = fh_payload_pick($payload, array('gateway', 'payment_gateway', 'payment_mode'), fh_pick($r, array('payment_mode', 'gateway'), 'Bank transfer / offline clearance'));
                            $bankDetails = fh_payload_pick($payload, array('bank_details', 'bank_account', 'beneficiary_bank'), fh_pick($r, array('bank_details'), 'Not captured'));
                            $invoiceStatus = fh_payload_pick($payload, array('invoice_status', 'billing_status'), fh_pick($r, array('invoice_status'), 'Pending billing review'));
                            $financeNote = fh_pick($r, array('finance_note', 'approval_note'), fh_payload_pick($payload, array('finance_note', 'approval_note'), '-'));
                            $reviewedAt = fh_pick($r, array('reviewed_at', 'approved_at'), '-');
                            $sentAt = fh_pick($r, array('sent_at', 'created_at'), '-');
                            $lineItems = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : array();
                            $ledgerEntries = isset($payload['ledger_entries']) && is_array($payload['ledger_entries']) ? $payload['ledger_entries'] : array();
                            $milestones = isset($payload['payment_milestones']) && is_array($payload['payment_milestones']) ? $payload['payment_milestones'] : (isset($payload['milestones']) && is_array($payload['milestones']) ? $payload['milestones'] : array());
                            $search = strtolower(trim(implode(' ', array($requestId, $erpRequestId, $amount, $currency, $financeStatus, $approvalStatus, $riskLevel, $date))));
                            $detailId = 'fh-financial-detail-' . (int)$index;
                            ?>
                            <tr data-fh-row data-status-class="<?= fh_safe($statusClass); ?>" data-risk="<?= fh_safe($riskClass); ?>" data-search="<?= fh_safe($search); ?>" data-fh-open="<?= fh_safe($detailId); ?>">
                                <td>
                                    <span class="fh-id-cell">
                                        <strong><?= fh_safe($requestId); ?></strong>
                                        <span>ERP Finance ID: <?= fh_safe($erpRequestId); ?></span>
                                    </span>
                                </td>
                                <td>
                                    <strong><?= fh_date($date); ?></strong>
                                    <span class="fh-muted"><?= fh_datetime($date); ?></span>
                                </td>
                                <td>
                                    <span class="fh-money"><?= fh_money($amount); ?></span>
                                    <span class="fh-muted">Tax: <?= $taxAmount !== '' ? fh_money($taxAmount) : 'Not captured'; ?></span>
                                </td>
                                <td><strong><?= fh_safe($currency); ?></strong><span class="fh-muted">Base: <?= fh_safe($baseCurrency); ?></span></td>
                                <td>
                                    <span class="fh-risk <?= fh_safe($riskClass); ?>"><?= fh_safe(fh_label($riskLevel)); ?></span>
                                    <span class="fh-muted"><?= fh_safe(fh_label($approvalStatus)); ?></span>
                                    <span class="fh-open-link">Open financial view</span>
                                </td>
                            </tr>

                            <tr class="fh-hidden">
                                <td colspan="5">
                                    <div id="<?= fh_safe($detailId); ?>">
                                        <section class="fh-section">
                                            <div class="fh-section-head">
                                                <strong>Section A · Financial Summary</strong>
                                                <span><?= fh_safe($requestId); ?></span>
                                            </div>
                                            <div class="fh-detail-grid">
                                                <div class="fh-detail-card"><span>Total Amount</span><strong><?= fh_money($amount); ?></strong></div>
                                                <div class="fh-detail-card"><span>Base Currency</span><strong><?= fh_safe($baseCurrency); ?></strong></div>
                                                <div class="fh-detail-card"><span>Transaction Currency</span><strong><?= fh_safe($currency); ?></strong></div>
                                                <div class="fh-detail-card"><span>Conversion Rate</span><strong><?= fh_safe($fxRate); ?></strong></div>
                                                <div class="fh-detail-card"><span>Net Amount</span><strong><?= $netAmount !== '' ? fh_money($netAmount) : 'Not captured'; ?></strong></div>
                                                <div class="fh-detail-card"><span>Tax Breakdown</span><strong><?= $taxAmount !== '' ? fh_money($taxAmount) : 'Not captured'; ?></strong></div>
                                                <div class="fh-detail-card"><span>Approval Status</span><strong><span class="fh-status <?= fh_safe($statusClass); ?>"><?= fh_safe(fh_label($financeStatus)); ?></span></strong></div>
                                                <div class="fh-detail-card"><span>Approval Risk</span><strong><span class="fh-risk <?= fh_safe($riskClass); ?>"><?= fh_safe(fh_label($riskLevel)); ?></span></strong></div>
                                            </div>
                                            <table class="fh-ledger" aria-label="Line item financial pricing">
                                                <thead>
                                                    <tr>
                                                        <th>Line</th>
                                                        <th>Financial Description</th>
                                                        <th class="amount">Qty / Units</th>
                                                        <th class="amount">Unit Price</th>
                                                        <th class="amount">Line Value</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (!empty($lineItems)): ?>
                                                        <?php foreach ($lineItems as $lineIndex => $item): ?>
                                                            <?php
                                                            if (!is_array($item)) {
                                                                continue;
                                                            }
                                                            $line = fh_line_item($item);
                                                            $lineNo = $line['line_no'] > 0 ? $line['line_no'] : ($lineIndex + 1);
                                                            ?>
                                                            <tr>
                                                                <td><?= fh_safe($lineNo); ?></td>
                                                                <td><?= fh_safe($line['description']); ?></td>
                                                                <td class="amount"><?= fh_safe($line['qty']); ?><?= $line['qty'] !== '-' ? ' ' . fh_safe($line['uom']) : ''; ?></td>
                                                                <td class="amount"><?= fh_money($line['unit_price']); ?></td>
                                                                <td class="amount"><?= fh_money($line['line_total']); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td>1</td>
                                                            <td>Consolidated financial request value</td>
                                                            <td class="amount">1</td>
                                                            <td class="amount"><?= fh_money($amount); ?></td>
                                                            <td class="amount"><?= fh_money($amount); ?></td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </section>

                                        <section class="fh-section">
                                            <div class="fh-section-head">
                                                <strong>Section B · Payment & Billing Terms</strong>
                                                <span>Settlement controls</span>
                                            </div>
                                            <div class="fh-detail-grid">
                                                <div class="fh-detail-card"><span>Payment Terms</span><strong><?= fh_safe($paymentTerms); ?></strong></div>
                                                <div class="fh-detail-card"><span>Due Date</span><strong><?= fh_safe($dueDate); ?></strong></div>
                                                <div class="fh-detail-card"><span>Billing / Invoice Status</span><strong><?= fh_safe(fh_label($invoiceStatus)); ?></strong></div>
                                                <div class="fh-detail-card"><span>Gateway / Mode</span><strong><?= fh_safe($gateway); ?></strong></div>
                                                <div class="fh-detail-card"><span>Bank Details</span><strong><?= fh_safe($bankDetails); ?></strong></div>
                                                <div class="fh-detail-card"><span>Settlement Amount</span><strong><?= fh_money($amount); ?></strong></div>
                                                <div class="fh-detail-card"><span>Pending Settlement</span><strong><?= $statusClass === 'approved' ? fh_money(0) : fh_money($amount); ?></strong></div>
                                                <div class="fh-detail-card"><span>Financial Note</span><strong><?= fh_safe($financeNote); ?></strong></div>
                                            </div>
                                            <table class="fh-ledger" aria-label="Milestone payment schedule">
                                                <thead>
                                                    <tr>
                                                        <th>Milestone</th>
                                                        <th>Billing Trigger</th>
                                                        <th>Due Date</th>
                                                        <th class="amount">Amount</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (!empty($milestones)): ?>
                                                        <?php foreach ($milestones as $milestoneIndex => $milestone): ?>
                                                            <tr>
                                                                <td><?= fh_safe(isset($milestone['title']) ? $milestone['title'] : 'Milestone ' . ($milestoneIndex + 1)); ?></td>
                                                                <td><?= fh_safe(isset($milestone['trigger']) ? $milestone['trigger'] : 'Finance clearance'); ?></td>
                                                                <td><?= fh_safe(isset($milestone['due_date']) ? $milestone['due_date'] : '-'); ?></td>
                                                                <td class="amount"><?= fh_money(isset($milestone['amount']) ? $milestone['amount'] : 0); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td>Single settlement</td>
                                                            <td>Finance approval and billing verification</td>
                                                            <td><?= fh_safe($dueDate); ?></td>
                                                            <td class="amount"><?= fh_money($amount); ?></td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </section>

                                        <section class="fh-section">
                                            <div class="fh-section-head">
                                                <strong>Section C · Audit Trail & Ledger Impact</strong>
                                                <span>Financial clearance record</span>
                                            </div>
                                            <table class="fh-ledger" aria-label="Ledger impact">
                                                <thead>
                                                    <tr>
                                                        <th>Account / Control</th>
                                                        <th>Entry Type</th>
                                                        <th>Reference</th>
                                                        <th class="amount">Debit</th>
                                                        <th class="amount">Credit</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (!empty($ledgerEntries)): ?>
                                                        <?php foreach ($ledgerEntries as $ledger): ?>
                                                            <tr>
                                                                <td><?= fh_safe(isset($ledger['account']) ? $ledger['account'] : 'Ledger account'); ?></td>
                                                                <td><?= fh_safe(isset($ledger['type']) ? fh_label($ledger['type']) : 'Financial posting'); ?></td>
                                                                <td><?= fh_safe(isset($ledger['reference']) ? $ledger['reference'] : $requestId); ?></td>
                                                                <td class="amount"><?= fh_money(isset($ledger['debit']) ? $ledger['debit'] : 0); ?></td>
                                                                <td class="amount"><?= fh_money(isset($ledger['credit']) ? $ledger['credit'] : 0); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td>Expense / Payable Control</td>
                                                            <td>Debit</td>
                                                            <td><?= fh_safe($requestId); ?></td>
                                                            <td class="amount"><?= fh_money($amount); ?></td>
                                                            <td class="amount"><?= fh_money(0); ?></td>
                                                        </tr>
                                                        <tr>
                                                            <td>Accounts Payable / Clearing</td>
                                                            <td>Credit</td>
                                                            <td><?= fh_safe($requestId); ?></td>
                                                            <td class="amount"><?= fh_money(0); ?></td>
                                                            <td class="amount"><?= fh_money($amount); ?></td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                            <div class="fh-timeline">
                                                <div class="fh-timeline-item">
                                                    <span class="fh-timeline-dot"></span>
                                                    <div><strong>Submitted for financial review</strong><span><?= fh_datetime($sentAt); ?> · Request entered the Finance approval queue.</span></div>
                                                </div>
                                                <div class="fh-timeline-item">
                                                    <span class="fh-timeline-dot"></span>
                                                    <div><strong>Approval status</strong><span><?= fh_safe(fh_label($approvalStatus)); ?> · <?= fh_safe(fh_label($fulfillmentStatus)); ?></span></div>
                                                </div>
                                                <div class="fh-timeline-item">
                                                    <span class="fh-timeline-dot"></span>
                                                    <div><strong>Financial clearance timestamp</strong><span><?= fh_datetime($reviewedAt); ?> · <?= fh_safe($financeNote); ?></span></div>
                                                </div>
                                            </div>
                                            <?php if (!in_array($financeStatus, array('approved', 'manual_approved', 'procurement_approved', 'rejected', 'cancelled'), true)): ?>
                                                <div class="fh-actions" style="margin-top:12px;">
                                                    <button class="fh-btn primary" type="button" data-fh-approve="<?= (int) ($r['id'] ?? 0); ?>">Approve in Procurement</button>
                                                    <button class="fh-btn" type="button" data-fh-reject="<?= (int) ($r['id'] ?? 0); ?>">Reject</button>
                                                    <button class="fh-btn" type="button" data-proc-go-page="purchase-orders">Go to PO</button>
                                                </div>
                                            <?php elseif (in_array($financeStatus, array('approved', 'manual_approved', 'procurement_approved'), true)): ?>
                                                <div class="fh-actions" style="margin-top:12px;">
                                                    <button class="fh-btn primary" type="button" data-proc-go-page="purchase-orders">Generate / View PO</button>
                                                </div>
                                            <?php endif; ?>
                                        </section>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="fh-empty" id="fhNoMatch" hidden>
                <strong>No matching financial requests</strong>
                <span>Adjust the category, risk filter, or search keyword.</span>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="fh-modal-backdrop" id="fhModalBackdrop" aria-hidden="true">
    <section class="fh-modal" role="dialog" aria-modal="true" aria-labelledby="fhModalTitle">
        <header class="fh-modal-head">
            <div>
                <h3 id="fhModalTitle">Focused Financial Request Detail</h3>
                <p>Finance-only dossier: amount, tax, payment terms, billing status, ledger impact, and audit trail.</p>
            </div>
            <button class="fh-btn" type="button" id="fhModalClose">Close</button>
        </header>
        <div class="fh-modal-body" id="fhModalBody" tabindex="-1"></div>
    </section>
</div>

<div class="fh-toast-host" id="fhToastHost" aria-live="polite" aria-atomic="true"></div>

<script>
(function () {
    var previous = window.__PROC_FINANCE_HANDOFF_PAGE || null;

    if (previous && previous.handlers) {
        if (previous.handlers.click) {
            document.removeEventListener('click', previous.handlers.click);
        }
        if (previous.handlers.input) {
            document.removeEventListener('input', previous.handlers.input);
        }
        if (previous.handlers.change) {
            document.removeEventListener('change', previous.handlers.change);
        }
        if (previous.handlers.keydown) {
            document.removeEventListener('keydown', previous.handlers.keydown);
        }
    }

    var page = {
        handlers: {},
        modalOpenScroll: '',
        lastToastKey: '',
        lastToastAt: 0,
        syncing: false,
        activeStatus: ''
    };

    window.__PROC_FINANCE_HANDOFF_PAGE = page;

    function normalize(value) {
        return String(value || '').toLowerCase().replace(/\s+/g, ' ').trim();
    }

    function showToast(message, type) {
        var host = document.getElementById('fhToastHost');

        if (!host) {
            return;
        }

        var text = message || 'Updated successfully.';
        var toastType = type || 'info';
        var key = toastType + '|' + text;
        var now = Date.now();

        if (page.lastToastKey === key && now - page.lastToastAt < 1400) {
            return;
        }

        page.lastToastKey = key;
        page.lastToastAt = now;

        var toast = document.createElement('div');
        toast.className = 'fh-toast ' + toastType;
        toast.textContent = text;
        host.appendChild(toast);

        window.setTimeout(function () {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-8px)';
            toast.style.transition = 'opacity .18s ease, transform .18s ease';
        }, 2500);

        window.setTimeout(function () {
            if (toast && toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 2800);
    }

    function setBusy(button, isBusy, label) {
        if (!button) {
            return;
        }

        if (isBusy) {
            button.setAttribute('data-prev-label', button.textContent || '');
            button.textContent = label || 'Processing...';
            button.disabled = true;
            button.classList.add('is-disabled');
        } else {
            button.textContent = button.getAttribute('data-prev-label') || button.textContent || 'Submit';
            button.removeAttribute('data-prev-label');
            button.disabled = false;
            button.classList.remove('is-disabled');
        }
    }

    function updateActiveTab(button) {
        document.querySelectorAll('[data-fh-tab]').forEach(function (tab) {
            tab.classList.remove('active');
        });

        if (button) {
            button.classList.add('active');
            page.activeStatus = String(button.getAttribute('data-fh-tab') || '');
        }
    }

    function filterRows() {
        var searchEl = document.getElementById('fhSearch');
        var riskEl = document.getElementById('fhRiskFilter');
        var noMatch = document.getElementById('fhNoMatch');
        var query = normalize(searchEl ? searchEl.value : '');
        var risk = riskEl ? String(riskEl.value || '') : '';
        var status = page.activeStatus || '';
        var visible = 0;

        document.querySelectorAll('[data-fh-row]').forEach(function (row) {
            var rowStatus = String(row.getAttribute('data-status-class') || '');
            var rowRisk = String(row.getAttribute('data-risk') || '');
            var text = normalize(row.getAttribute('data-search'));
            var show = (!status || rowStatus === status) && (!risk || rowRisk === risk) && (!query || text.indexOf(query) !== -1);
            row.style.display = show ? '' : 'none';

            if (show) {
                visible++;
            }
        });

        if (noMatch) {
            noMatch.hidden = visible !== 0;
        }
    }

    function openModal(detailId) {
        var detail = document.getElementById(detailId);
        var modal = document.getElementById('fhModalBackdrop');
        var body = document.getElementById('fhModalBody');

        if (!detail || !modal || !body) {
            return;
        }

        if (modal.parentNode !== document.body) {
            document.body.appendChild(modal);
        }

        body.innerHTML = detail.innerHTML;
        body.scrollTop = 0;
        page.modalOpenScroll = document.body.style.overflow || '';
        document.body.style.overflow = 'hidden';
        modal.classList.add('show');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal() {
        var modal = document.getElementById('fhModalBackdrop');
        var body = document.getElementById('fhModalBody');

        if (modal) {
            modal.classList.remove('show');
            modal.setAttribute('aria-hidden', 'true');
        }

        if (body) {
            body.innerHTML = '';
        }

        document.body.style.overflow = page.modalOpenScroll;
    }

    function syncFinance(button) {
        if (page.syncing) {
            return;
        }

        page.syncing = true;
        setBusy(button, true, 'Syncing...');

        fetch('<?= site_url('procurement/finance/sync'); ?>', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            return res.text().then(function (text) {
                var json = {};

                try {
                    json = text ? JSON.parse(text) : {};
                } catch (error) {
                    json = { success: false, message: 'Unexpected server response. Please refresh and try again.' };
                }

                if (typeof json.success === 'undefined') {
                    json.success = res.ok;
                }

                return json;
            });
        }).then(function (json) {
            showToast(json.message || 'Finance sync completed.', json.success ? 'success' : 'error');

            if (json.success) {
                window.setTimeout(function () {
                    if (window.procLoadPage) {
                        window.procLoadPage('finance-handoff');
                    } else {
                        location.reload();
                    }
                }, 500);
            } else {
                page.syncing = false;
                setBusy(button, false);
            }
        }).catch(function () {
            showToast('Unable to sync Finance status. Please check your connection.', 'error');
            page.syncing = false;
            setBusy(button, false);
        });
    }

    function decideHandoff(button, action) {
        var handoffId = button.getAttribute(action === 'approve' ? 'data-fh-approve' : 'data-fh-reject');
        if (!handoffId) return;
        var ask = (window.ErpDialog && ErpDialog.prompt)
            ? ErpDialog.prompt(
                action === 'approve' ? 'Approval note (optional):' : 'Rejection reason:',
                action === 'approve' ? 'Approved in Procurement' : 'Rejected in Procurement'
            )
            : Promise.resolve(window.prompt(
                action === 'approve' ? 'Approval note (optional):' : 'Rejection reason:',
                action === 'approve' ? 'Approved in Procurement' : 'Rejected in Procurement'
            ));
        ask.then(function (note) {
            if (note === null) return;
            if (action !== 'approve' && !note) note = 'Rejected in Procurement';
            setBusy(button, true, action === 'approve' ? 'Approving...' : 'Rejecting...');
            var fd = new FormData();
            fd.append('note', note || '');
            var url = (action === 'approve'
                ? (window.PROC_FINANCE_APPROVE_URL || '<?= site_url('procurement/finance/approve'); ?>')
                : (window.PROC_FINANCE_REJECT_URL || '<?= site_url('procurement/finance/reject'); ?>'));
            url = String(url).replace(/\/$/, '') + '/' + encodeURIComponent(handoffId);
            fetch(url, { method: 'POST', body: fd, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    showToast((json && json.message) || (action === 'approve' ? 'Approved' : 'Rejected'), json && json.success ? 'success' : 'error');
                    if (json && json.success) {
                        window.setTimeout(function () {
                            if (window.procLoadPage) window.procLoadPage('finance-handoff');
                            else if (typeof loadPage === 'function') loadPage('finance-handoff');
                            else location.reload();
                        }, 400);
                    } else {
                        setBusy(button, false);
                    }
                })
                .catch(function () {
                    showToast('Unable to update handoff.', 'error');
                    setBusy(button, false);
                });
        });
    }

    page.handlers.click = function (event) {
        var tab = event.target.closest('[data-fh-tab]');
        var row = event.target.closest('[data-fh-row]');
        var syncBtn = event.target.closest('#fhSyncBtn');
        var closeBtn = event.target.closest('#fhModalClose');
        var modalBackdrop = event.target.id === 'fhModalBackdrop' ? event.target : null;
        var approveBtn = event.target.closest('[data-fh-approve]');
        var rejectBtn = event.target.closest('[data-fh-reject]');

        if (approveBtn) {
            event.preventDefault();
            event.stopPropagation();
            decideHandoff(approveBtn, 'approve');
            return;
        }
        if (rejectBtn) {
            event.preventDefault();
            event.stopPropagation();
            decideHandoff(rejectBtn, 'reject');
            return;
        }

        if (syncBtn) {
            event.preventDefault();
            syncFinance(syncBtn);
            return;
        }

        if (tab) {
            event.preventDefault();
            updateActiveTab(tab);
            filterRows();
            return;
        }

        if (row) {
            event.preventDefault();
            openModal(row.getAttribute('data-fh-open'));
            return;
        }

        if (closeBtn || modalBackdrop) {
            event.preventDefault();
            closeModal();
        }
    };

    page.handlers.input = function (event) {
        if (event.target && event.target.id === 'fhSearch') {
            filterRows();
        }
    };

    page.handlers.change = function (event) {
        if (event.target && event.target.id === 'fhRiskFilter') {
            filterRows();
        }
    };

    page.handlers.keydown = function (event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    };

    document.addEventListener('click', page.handlers.click);
    document.addEventListener('input', page.handlers.input);
    document.addEventListener('change', page.handlers.change);
    document.addEventListener('keydown', page.handlers.keydown);
}());
</script>
