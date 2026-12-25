<?php include __DIR__ . '/_helpers.php'; ?>

<?php
$hasInventory = !empty($has_inventory);
if (isset($integration_capabilities['inventory']['use_erp_bridge'])) {
    $hasInventory = !empty($integration_capabilities['inventory']['use_erp_bridge']);
}
$incoming = isset($incoming_requests) && is_array($incoming_requests) ? $incoming_requests : array();
$draftRequests = array();
$draftSource = isset($sourcing_requests) && is_array($sourcing_requests) ? $sourcing_requests : array();

/*
 * Fallback loader:
 * Some procurement shells render this page without passing $incoming_requests from the main page controller.
 * In that case, load the shared ERP inbox directly using the final Inventory → Procurement keyword standard:
 * request_type  = purchase_request
 * request_key   = inventory.purchase_request.procurement_requested
 * reference_type = purchase_request
 */
if (empty($incoming)) {
    try {
        $fallbackBrandId = 0;

        if (isset($brand_id) && (int) $brand_id > 0) {
            $fallbackBrandId = (int) $brand_id;
        } elseif (isset($brandId) && (int) $brandId > 0) {
            $fallbackBrandId = (int) $brandId;
        } elseif (isset($procurement_user) && is_array($procurement_user) && isset($procurement_user['brand_id']) && (int) $procurement_user['brand_id'] > 0) {
            $fallbackBrandId = (int) $procurement_user['brand_id'];
        } elseif (isset($procurementUser) && is_array($procurementUser) && isset($procurementUser['brand_id']) && (int) $procurementUser['brand_id'] > 0) {
            $fallbackBrandId = (int) $procurementUser['brand_id'];
        } elseif (isset($user) && is_array($user) && isset($user['brand_id']) && (int) $user['brand_id'] > 0) {
            $fallbackBrandId = (int) $user['brand_id'];
        } elseif (function_exists('session')) {
            $sessionBrandId = session()->get('procurement_brand_id');
            if ((int) $sessionBrandId <= 0) {
                $sessionBrandId = session()->get('brand_id');
            }
            if ((int) $sessionBrandId > 0) {
                $fallbackBrandId = (int) $sessionBrandId;
            }
        }

        if ($fallbackBrandId > 0 && class_exists('\App\Models\Procurement\ProcurementIncomingModel')) {
            $incomingFallbackModel = new \App\Models\Procurement\ProcurementIncomingModel();
            if (method_exists($incomingFallbackModel, 'incomingPurchaseRequests')) {
                $incoming = $incomingFallbackModel->incomingPurchaseRequests($fallbackBrandId);
            }
        }
    } catch (\Throwable $e) {
        $incoming = is_array($incoming) ? $incoming : array();
    }
}

if (!function_exists('epr_qty')) {
    function epr_qty($value)
    {
        $num = is_numeric($value) ? (float)$value : 0;
        if (floor($num) == $num) return number_format($num, 0);
        return rtrim(rtrim(number_format($num, 3), '0'), '.');
    }
}

if (!function_exists('epr_date')) {
    function epr_date($value)
    {
        if (empty($value)) return '-';
        $time = strtotime((string)$value);
        return $time ? date('d M Y', $time) : (string)$value;
    }
}

if (!function_exists('epr_datetime')) {
    function epr_datetime($value)
    {
        if (empty($value)) return '-';
        $time = strtotime((string)$value);
        return $time ? date('d M Y, h:i A', $time) : (string)$value;
    }
}

if (!function_exists('epr_payload')) {
    function epr_payload($value)
    {
        $decoded = json_decode((string)$value, true);
        return is_array($decoded) ? $decoded : array();
    }
}

if (!function_exists('epr_required_qty')) {
    function epr_required_qty($item)
    {
        $required = isset($item['required_qty']) ? (float)$item['required_qty'] : 0;
        $shortage = isset($item['shortage_qty']) ? (float)$item['shortage_qty'] : 0;
        $requested = isset($item['requested_qty']) ? (float)$item['requested_qty'] : 0;
        $qty = isset($item['quantity']) ? (float)$item['quantity'] : 0;

        if ($required > 0) return $required;
        if ($shortage > 0) return $shortage;
        if ($requested > 0) return $requested;
        return $qty;
    }
}

if (!function_exists('epr_label')) {
    function epr_label($value)
    {
        if (function_exists('proc_label')) return proc_label($value);
        return ucwords(str_replace('_', ' ', (string)$value));
    }
}

if (!function_exists('epr_safe')) {
    function epr_safe($value)
    {
        if (function_exists('proc_safe')) return proc_safe($value);
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('epr_tone')) {
    function epr_tone($value)
    {
        $value = strtolower((string)$value);
        if ($value === 'urgent') return 'urgent';
        if ($value === 'high') return 'high';
        if ($value === 'low') return 'low';
        return 'normal';
    }
}

if (!function_exists('epr_item_text')) {
    function epr_item_text($item, $keys, $default = '')
    {
        foreach ($keys as $key) {
            if (isset($item[$key]) && $item[$key] !== '' && $item[$key] !== null) return $item[$key];
        }
        return $default;
    }
}
?>

<style>
    .epr-page {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        overflow: hidden;
        display: grid;
        gap: 12px
    }

    .epr-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 14px
    }

    .epr-title h2 {
        margin: 0;
        color: var(--text);
        font-size: 25px;
        font-weight: bold;
        line-height: 1.2;
        letter-spacing: -.02em
    }

    .epr-title p {
        margin: 4px 0 0;
        color: var(--muted);
        font-size: 12px;
        font-weight: 500
    }

    .epr-count {
        min-width: 88px;
        padding: 9px 12px;
        border: 1px solid var(--line);
        border-radius: 14px;
        background: var(--card);
        text-align: center
    }

    .epr-count span {
        display: block;
        color: var(--muted);
        font-size: 10px;
        font-weight: 650;
        text-transform: uppercase;
        letter-spacing: .06em
    }

    .epr-count strong {
        display: block;
        margin-top: 3px;
        color: var(--text);
        font-size: 22px;
        line-height: 1;
        font-weight: 650
    }

    .epr-shell {
        width: 100%;
        max-width: 100%;
        overflow: hidden;
        border: 1px solid var(--line);
        border-radius: 18px;
        background: var(--card);
        box-shadow: 0 14px 36px rgba(15, 23, 42, .055)
    }

    .epr-toolbar {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 210px minmax(230px, 340px);
        gap: 10px;
        align-items: center;
        padding: 12px 14px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--card) 96%, var(--bg))
    }

    .epr-toolbar strong {
        display: block;
        color: var(--text);
        font-size: 14px;
        font-weight: 600
    }

    .epr-toolbar span {
        display: block;
        margin-top: 3px;
        color: var(--muted);
        font-size: 11.5px;
        font-weight: 500
    }

    .epr-input,
    .epr-select {
        width: 100%;
        height: 38px;
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--card);
        color: var(--text);
        outline: none;
        font-size: 13px;
        font-weight: 500
    }

    .epr-input {
        padding: 0 13px
    }

    .epr-select {
        padding: 0 34px 0 12px
    }

    .epr-input:focus,
    .epr-select:focus {
        border-color: color-mix(in srgb, var(--brand) 42%, var(--line));
        box-shadow: 0 0 0 3px color-mix(in srgb, var(--brand) 12%, transparent)
    }

    .epr-list {
        width: 100%;
        max-width: 100%;
        overflow: hidden
    }

    .epr-head,
    .epr-row {
        display: grid;
        grid-template-columns: minmax(150px, .9fr) minmax(260px, 1.55fr) minmax(210px, 1fr) minmax(104px, .52fr) minmax(96px, .48fr) 82px;
        gap: 12px;
        align-items: center
    }

    .epr-head {
        padding: 10px 14px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--bg) 72%, var(--card));
        color: var(--muted);
        font-size: 10.5px;
        font-weight: 650;
        text-transform: uppercase;
        letter-spacing: .055em
    }

    .epr-row {
        min-height: 74px;
        padding: 12px 14px;
        border-bottom: 1px solid var(--line);
        background: var(--card);
        cursor: pointer;
        transition: background .15s ease, box-shadow .15s ease
    }

    .epr-row:last-child {
        border-bottom: 0
    }

    .epr-row:hover {
        background: color-mix(in srgb, var(--brand) 3.2%, var(--card));
        box-shadow: inset 3px 0 0 var(--brand)
    }

    .epr-cell {
        min-width: 0
    }

    .epr-main {
        display: block;
        color: var(--text);
        font-size: 13.5px;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis
    }

    .epr-main.code {
        color: var(--brand);
        font-weight: 650
    }

    .epr-sub {
        display: block;
        margin-top: 5px;
        color: var(--muted);
        font-size: 11.5px;
        font-weight: 500;
        line-height: 1.3;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis
    }

    .epr-priority {
        display: inline-flex;
        align-items: center;
        width: max-content;
        max-width: 100%;
        padding: 6px 10px;
        border-radius: 999px;
        font-size: 11.5px;
        font-weight: 650;
        white-space: nowrap
    }

    .epr-priority.urgent {
      
        color: #dc2626
    }

    .epr-priority.high {
        
        color: #92400e
    }

    .epr-priority.normal {
        
        color: #1d4ed8
    }

    .epr-priority.low {
       
        color: #15803d
    }

    .epr-view {
        width: 72px;
        height: 35px;
        border: 1px solid color-mix(in srgb, var(--brand) 30%, var(--line));
        border-radius: 11px;
        background: color-mix(in srgb, var(--brand) 7%, var(--card));
        color: var(--brand);
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 650
    }

    .epr-view:hover {
        background: var(--brand);
        color: #fff
    }

    .epr-empty {
        margin: 14px;
        padding: 22px;
        border: 1px dashed var(--line);
        border-radius: 16px;
        background: color-mix(in srgb, var(--bg) 55%, var(--card));
        text-align: center
    }

    .epr-empty strong {
        display: block;
        color: var(--text);
        font-size: 14px;
        font-weight: 600
    }

    .epr-empty span {
        display: block;
        margin-top: 5px;
        color: var(--muted);
        font-size: 12px
    }

    /* Popup - aligned, scroll-safe, production layout */

    html.epr-modal-open,
    html.epr-modal-open body {
        overflow: hidden;
    }

    .epr-modal {
        position: fixed;
        inset: 0;
        z-index: 280;
        display: grid;
        place-items: center;
        padding: 18px;
    }

    .epr-modal[hidden] {
        display: none !important;
    }

    .epr-backdrop {
        position: absolute;
        inset: 0;
        background: rgba(15, 23, 42, .48);
        backdrop-filter: blur(8px);
    }

    .epr-dialog {
        position: relative;
        z-index: 1;
        width: min(1080px, calc(100vw - 36px));
        height: min(84vh, 760px);
        max-height: calc(100vh - 54px);
        display: grid;
        grid-template-rows: auto minmax(0, 1fr) auto;
        overflow: hidden;
        border: 1px solid color-mix(in srgb, var(--line) 88%, transparent);
        border-radius: 18px;
        background: var(--card);
        box-shadow: 0 30px 90px rgba(15, 23, 42, .34);
    }

    .epr-dialog-head {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 38px;
        gap: 14px;
        align-items: start;
        padding: 18px 20px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--card) 96%, var(--bg));
    }

    .epr-kicker {
        display: block;
        color: var(--brand);
        font-size: 10.5px;
        font-weight: 650;
        letter-spacing: .07em;
        text-transform: uppercase;
    }

    .epr-dialog-head h3 {
        margin: 6px 0 4px;
        color: var(--text);
        font-size: 21px;
        line-height: 1.12;
        font-weight: 650;
        letter-spacing: -.02em;
    }

    .epr-dialog-head p {
        margin: 0;
        color: var(--muted);
        font-size: 13px;
        line-height: 1.45;
    }

    .epr-close {
        width: 38px;
        height: 38px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: var(--card);
        color: var(--text);
        cursor: pointer;
        font-size: 24px;
        line-height: 1;
    }

    .epr-body {
        min-height: 0;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 14px 20px 18px;
        display: grid;
        align-content: start;
        gap: 12px;
        scrollbar-width: thin;
        scrollbar-color: color-mix(in srgb, var(--brand) 40%, var(--line)) transparent;
    }

    .epr-body::-webkit-scrollbar,
    .epr-items::-webkit-scrollbar {
        width: 8px;
        height: 8px;
    }

    .epr-body::-webkit-scrollbar-thumb,
    .epr-items::-webkit-scrollbar-thumb {
        background: color-mix(in srgb, var(--brand) 38%, var(--line));
        border-radius: 999px;
    }

    .epr-body::-webkit-scrollbar-track,
    .epr-items::-webkit-scrollbar-track {
        background: transparent;
    }

    .epr-meta {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 10px;
    }

    .epr-box {
        min-width: 0;
        padding: 12px 13px;
        border: 1px solid var(--line);
        border-radius: 13px;
        background: color-mix(in srgb, var(--bg) 54%, var(--card));
    }

    .epr-box span {
        display: block;
        color: var(--muted);
        font-size: 10px;
        font-weight: 650;
        text-transform: uppercase;
        letter-spacing: .06em;
    }

    .epr-box strong {
        display: block;
        margin-top: 6px;
        color: var(--text);
        font-size: 13px;
        line-height: 1.3;
        font-weight: 650;
        word-break: break-word;
    }

    .epr-section {
        min-width: 0;
        border: 1px solid var(--line);
        border-radius: 15px;
        background: var(--card);
        overflow: hidden;
    }

    .epr-section-title {
        padding: 11px 13px;
        border-bottom: 1px solid var(--line);
        background: color-mix(in srgb, var(--bg) 56%, var(--card));
        color: var(--text);
        font-size: 13px;
        font-weight: 650;
    }

    .epr-section-body {
        padding: 13px;
        min-width: 0;
    }

    .epr-purpose {
        margin: 0;
        color: var(--text);
        font-size: 13px;
        line-height: 1.6;
    }

    .epr-items {
        max-height: 300px;
        overflow-y: auto;
        overflow-x: auto;
        display: grid;
        gap: 8px;
        padding-right: 4px;
        scrollbar-width: thin;
        scrollbar-color: color-mix(in srgb, var(--brand) 40%, var(--line)) transparent;
    }

    .epr-item-head,
    .epr-item {
        display: grid;
        grid-template-columns: 42px minmax(240px, 1.25fr) 132px minmax(180px, .85fr) minmax(300px, 1.25fr);
        gap: 12px;
        align-items: center;
        min-width: 940px;
    }

    .epr-item-head {
        position: sticky;
        top: 0;
        z-index: 2;
        padding: 9px 12px;
        border: 1px solid var(--line);
        border-radius: 12px;
        background: color-mix(in srgb, var(--bg) 72%, var(--card));
        color: var(--muted);
        font-size: 10px;
        font-weight: 650;
        text-transform: uppercase;
        letter-spacing: .055em;
    }

    .epr-item {
        min-height: 64px;
        padding: 11px 12px;
        border: 1px solid color-mix(in srgb, var(--line) 84%, transparent);
        border-radius: 13px;
        background: color-mix(in srgb, var(--bg) 45%, var(--card));
    }

    .epr-line-no {
        color: var(--muted);
        font-size: 12px;
        font-weight: 650;
    }

    .epr-item-name {
        min-width: 0;
    }

    .epr-item-name strong {
        display: block;
        color: var(--text);
        font-size: 13.5px;
        font-weight: 650;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .epr-item-name small {
        display: block;
        margin-top: 4px;
        color: var(--muted);
        font-size: 11.5px;
        line-height: 1.35;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .epr-qty,
    .epr-place,
    .epr-address {
        min-width: 0;
        color: var(--text);
        font-size: 12.5px;
        font-weight: 600;
        line-height: 1.4;
    }

    .epr-qty {
        text-align: right;
        white-space: nowrap;
        font-weight: 650;
    }

    .epr-place,
    .epr-address {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .epr-address {
        color: var(--muted);
        font-weight: 500;
    }

    .epr-foot {
        display: flex;
        justify-content: flex-end;
        gap: 9px;
        padding: 13px 20px;
        border-top: 1px solid var(--line);
        background: color-mix(in srgb, var(--card) 98%, var(--bg));
    }

    .epr-danger,
    .epr-primary {
        height: 38px;
        padding: 0 15px;
        border: 0;
        border-radius: 11px;
        cursor: pointer;
        font-size: 12.5px;
        font-weight: 650;
        white-space: nowrap;
    }

    .epr-danger {
        background: #fee2e2;
        color: #dc2626;
    }

    .epr-primary {
        background: var(--brand);
        color: #fff;
    }

    @media(max-width:1180px) {
        .epr-head {
            display: none;
        }

        .epr-row {
            grid-template-columns: minmax(0, 1fr) 82px;
            gap: 7px 12px;
            align-items: start;
        }

        .epr-row .epr-cell:nth-child(1),
        .epr-row .epr-cell:nth-child(2),
        .epr-row .epr-cell:nth-child(3),
        .epr-row .epr-cell:nth-child(4),
        .epr-row .epr-cell:nth-child(5) {
            grid-column: 1;
        }

        .epr-row .epr-cell:nth-child(6) {
            grid-column: 2;
            grid-row: 1/span 5;
            align-self: center;
        }
    }

    @media(max-width:920px) {
        .epr-toolbar {
            grid-template-columns: 1fr;
        }

        .epr-meta {
            grid-template-columns: 1fr 1fr;
        }
    }

    @media(max-width:620px) {
        .epr-top {
            display: grid;
        }

        .epr-count {
            text-align: left;
        }

        .epr-row {
            grid-template-columns: 1fr;
        }

        .epr-row .epr-cell:nth-child(6) {
            grid-column: auto;
            grid-row: auto;
        }

        .epr-modal {
            padding: 10px;
        }

        .epr-dialog {
            width: calc(100vw - 20px);
            height: calc(100vh - 20px);
            max-height: calc(100vh - 20px);
            border-radius: 16px;
        }

        .epr-meta {
            grid-template-columns: 1fr;
        }

        .epr-foot {
            justify-content: stretch;
            flex-wrap: wrap;
        }

        .epr-danger,
        .epr-primary {
            flex: 1 1 100%;
        }
    }

    /* =========================================================
   FINAL FIX - Incoming Request Popup Alignment + Scroll
   Paste this at the END of the same <style> block.
   ========================================================= */

    .epr-modal {
        position: fixed !important;
        inset: 0 !important;
        z-index: 9999 !important;
        display: grid !important;
        place-items: center !important;
        padding: 16px !important;
    }

    .epr-modal[hidden] {
        display: none !important;
    }

    .epr-backdrop {
        position: absolute !important;
        inset: 0 !important;
        background: rgba(15, 23, 42, .50) !important;
        backdrop-filter: blur(8px) !important;
    }

    .epr-dialog {
        position: relative !important;
        z-index: 1 !important;
        width: min(1120px, calc(100vw - 40px)) !important;
        height: min(88vh, 820px) !important;
        max-height: calc(100vh - 32px) !important;
        display: grid !important;
        grid-template-rows: auto minmax(0, 1fr) auto !important;
        overflow: hidden !important;
        border: 1px solid var(--line) !important;
        border-radius: 18px !important;
        background: var(--card) !important;
        box-shadow: 0 30px 90px rgba(15, 23, 42, .34) !important;
    }

    .epr-dialog-head {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) 40px !important;
        gap: 16px !important;
        align-items: start !important;
        padding: 16px 20px !important;
        border-bottom: 1px solid var(--line) !important;
        background: color-mix(in srgb, var(--card) 96%, var(--bg)) !important;
    }

    .epr-dialog-head h3 {
        margin: 5px 0 3px !important;
        color: var(--text) !important;
        font-size: 21px !important;
        line-height: 1.15 !important;
        font-weight: 650 !important;
    }

    .epr-dialog-head p {
        margin: 0 !important;
        color: var(--muted) !important;
        font-size: 13px !important;
        line-height: 1.4 !important;
    }

    .epr-kicker {
        color: var(--brand) !important;
        font-size: 10.5px !important;
        font-weight: 650 !important;
        letter-spacing: .08em !important;
        text-transform: uppercase !important;
    }

    .epr-close {
        width: 38px !important;
        height: 38px !important;
        border: 1px solid var(--line) !important;
        border-radius: 12px !important;
        background: var(--card) !important;
        color: var(--text) !important;
        cursor: pointer !important;
        font-size: 24px !important;
        line-height: 1 !important;
    }

    .epr-body {
        min-height: 0 !important;
        overflow-y: auto !important;
        overflow-x: hidden !important;
        padding: 14px 20px !important;
        display: flex !important;
        flex-direction: column !important;
        gap: 12px !important;
        scrollbar-width: thin !important;
        scrollbar-color: color-mix(in srgb, var(--brand) 42%, var(--line)) transparent !important;
    }

    .epr-body::-webkit-scrollbar,
    .epr-items::-webkit-scrollbar {
        width: 8px !important;
        height: 8px !important;
    }

    .epr-body::-webkit-scrollbar-thumb,
    .epr-items::-webkit-scrollbar-thumb {
        background: color-mix(in srgb, var(--brand) 38%, var(--line)) !important;
        border-radius: 999px !important;
    }

    .epr-body::-webkit-scrollbar-track,
    .epr-items::-webkit-scrollbar-track {
        background: transparent !important;
    }

    .epr-meta {
        display: grid !important;
        grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
        gap: 10px !important;
        flex: 0 0 auto !important;
    }

    .epr-box {
        min-width: 0 !important;
        padding: 11px 13px !important;
        border: 1px solid var(--line) !important;
        border-radius: 13px !important;
        background: color-mix(in srgb, var(--bg) 54%, var(--card)) !important;
    }

    .epr-box span {
        display: block !important;
        color: var(--muted) !important;
        font-size: 10px !important;
        font-weight: 650 !important;
        text-transform: uppercase !important;
        letter-spacing: .06em !important;
    }

    .epr-box strong {
        display: block !important;
        margin-top: 6px !important;
        color: var(--text) !important;
        font-size: 13px !important;
        line-height: 1.3 !important;
        font-weight: 650 !important;
    }

    .epr-section {
        min-width: 0 !important;
        border: 1px solid var(--line) !important;
        border-radius: 15px !important;
        background: var(--card) !important;
        overflow: hidden !important;
        flex: 0 0 auto !important;
    }

    .epr-section-title {
        padding: 10px 13px !important;
        border-bottom: 1px solid var(--line) !important;
        background: color-mix(in srgb, var(--bg) 56%, var(--card)) !important;
        color: var(--text) !important;
        font-size: 13px !important;
        font-weight: 650 !important;
    }

    .epr-section-body {
        padding: 12px !important;
        min-width: 0 !important;
    }

    .epr-purpose {
        margin: 0 !important;
        color: var(--text) !important;
        font-size: 13px !important;
        line-height: 1.55 !important;
    }

    /* Make the Requested Items section use remaining modal space */
    .epr-body .epr-section:last-child {
        flex: 1 1 auto !important;
        min-height: 260px !important;
        display: flex !important;
        flex-direction: column !important;
    }

    .epr-body .epr-section:last-child .epr-section-body {
        flex: 1 1 auto !important;
        min-height: 0 !important;
        display: flex !important;
        flex-direction: column !important;
    }

    /* This is the actual item scroll area */
    .epr-items {
        flex: 1 1 auto !important;
        min-height: 220px !important;
        max-height: none !important;
        overflow-y: auto !important;
        overflow-x: auto !important;
        display: grid !important;
        align-content: start !important;
        gap: 8px !important;
        padding: 0 4px 4px 0 !important;
        scrollbar-width: thin !important;
        scrollbar-color: color-mix(in srgb, var(--brand) 42%, var(--line)) transparent !important;
    }

    .epr-item-head,
    .epr-item {
        display: grid !important;
        grid-template-columns: 42px minmax(260px, 1.25fr) 140px minmax(180px, .8fr) minmax(300px, 1.25fr) !important;
        gap: 12px !important;
        align-items: center !important;
        min-width: 980px !important;
    }

    .epr-item-head {
        position: sticky !important;
        top: 0 !important;
        z-index: 3 !important;
        padding: 9px 12px !important;
        border: 1px solid var(--line) !important;
        border-radius: 12px !important;
        background: color-mix(in srgb, var(--bg) 76%, var(--card)) !important;
        color: var(--muted) !important;
        font-size: 10px !important;
        font-weight: 650 !important;
        text-transform: uppercase !important;
        letter-spacing: .055em !important;
    }

    .epr-item {
        min-height: 66px !important;
        padding: 11px 12px !important;
        border: 1px solid color-mix(in srgb, var(--line) 84%, transparent) !important;
        border-radius: 13px !important;
        background: color-mix(in srgb, var(--bg) 45%, var(--card)) !important;
    }

    .epr-line-no {
        color: var(--muted) !important;
        font-size: 12px !important;
        font-weight: 650 !important;
    }

    .epr-item-name {
        min-width: 0 !important;
    }

    .epr-item-name strong {
        display: block !important;
        color: var(--text) !important;
        font-size: 13.5px !important;
        font-weight: 650 !important;
        line-height: 1.3 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    .epr-item-name small {
        display: block !important;
        margin-top: 4px !important;
        color: var(--muted) !important;
        font-size: 11.5px !important;
        line-height: 1.35 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    .epr-qty {
        min-width: 0 !important;
        color: var(--text) !important;
        font-size: 13px !important;
        font-weight: 650 !important;
        line-height: 1.4 !important;
        text-align: right !important;
        white-space: nowrap !important;
    }

    .epr-place {
        min-width: 0 !important;
        color: var(--text) !important;
        font-size: 12.5px !important;
        font-weight: 600 !important;
        line-height: 1.4 !important;
        white-space: nowrap !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    .epr-address {
        min-width: 0 !important;
        color: var(--muted) !important;
        font-size: 12.5px !important;
        font-weight: 500 !important;
        line-height: 1.45 !important;
        white-space: normal !important;
        overflow: hidden !important;
        display: -webkit-box !important;
        -webkit-line-clamp: 2 !important;
        -webkit-box-orient: vertical !important;
    }

    .epr-foot {
        display: flex !important;
        justify-content: flex-end !important;
        align-items: center !important;
        gap: 10px !important;
        padding: 13px 20px !important;
        border-top: 1px solid var(--line) !important;
        background: color-mix(in srgb, var(--card) 98%, var(--bg)) !important;
        flex: 0 0 auto !important;
    }

    .epr-danger,
    .epr-primary {
        height: 38px !important;
        padding: 0 16px !important;
        border: 0 !important;
        border-radius: 11px !important;
        cursor: pointer !important;
        font-size: 12.5px !important;
        font-weight: 650 !important;
        white-space: nowrap !important;
    }

    .epr-danger {
        background: #fee2e2 !important;
        color: #dc2626 !important;
    }

    .epr-primary {
        background: var(--brand) !important;
        color: #fff !important;
    }

    /* Responsive popup */
    @media (max-width: 980px) {
        .epr-dialog {
            width: calc(100vw - 24px) !important;
            height: calc(100vh - 24px) !important;
            max-height: calc(100vh - 24px) !important;
        }

        .epr-meta {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        }

        .epr-items {
            min-height: 260px !important;
        }
    }

    @media (max-width: 620px) {
        .epr-modal {
            padding: 8px !important;
        }

        .epr-dialog {
            width: calc(100vw - 16px) !important;
            height: calc(100vh - 16px) !important;
            border-radius: 15px !important;
        }

        .epr-dialog-head {
            padding: 14px !important;
        }

        .epr-body {
            padding: 12px !important;
        }

        .epr-meta {
            grid-template-columns: 1fr !important;
        }

        .epr-foot {
            padding: 12px !important;
            display: grid !important;
            grid-template-columns: 1fr !important;
        }

        .epr-danger,
        .epr-primary {
            width: 100% !important;
        }
    }


    /* =========================================================
       FINAL RESPONSIVE ALIGNMENT PATCH - no horizontal scroll
       Keeps filters and request list in the same view on all sizes.
       CSS-only: no IDs, JS hooks, PHP data, or handlers changed.
       ========================================================= */

    .epr-page,
    .epr-page *,
    .epr-page *::before,
    .epr-page *::after,
    .epr-modal,
    .epr-modal *,
    .epr-modal *::before,
    .epr-modal *::after {
        box-sizing: border-box;
    }

    .epr-page,
    .epr-shell,
    .epr-toolbar,
    .epr-list,
    .epr-head,
    .epr-row,
    .epr-cell {
        min-width: 0 !important;
        max-width: 100% !important;
        overflow-x: hidden !important;
    }

    .epr-toolbar {
        grid-template-columns: minmax(0, .78fr) minmax(118px, 150px) minmax(0, 1.05fr) !important;
        gap: 8px !important;
        align-items: center !important;
    }

    .epr-toolbar > div,
    .epr-toolbar strong,
    .epr-toolbar span,
    .epr-input,
    .epr-select {
        min-width: 0 !important;
        max-width: 100% !important;
    }

    .epr-toolbar strong,
    .epr-toolbar span,
    .epr-head > span,
    .epr-main,
    .epr-sub {
        overflow: hidden !important;
        text-overflow: ellipsis !important;
        white-space: nowrap !important;
    }

    .epr-head,
    .epr-row {
        display: grid !important;
        grid-template-columns: minmax(0, .88fr) minmax(0, 1.22fr) minmax(0, 1fr) minmax(0, .58fr) minmax(0, .55fr) 60px !important;
        gap: 8px !important;
        align-items: center !important;
    }

    .epr-row .epr-cell:nth-child(1),
    .epr-row .epr-cell:nth-child(2),
    .epr-row .epr-cell:nth-child(3),
    .epr-row .epr-cell:nth-child(4),
    .epr-row .epr-cell:nth-child(5),
    .epr-row .epr-cell:nth-child(6) {
        grid-column: auto !important;
        grid-row: auto !important;
        align-self: center !important;
    }

    .epr-priority {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
        justify-content: center !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    .epr-view {
        width: 100% !important;
        min-width: 0 !important;
        max-width: 100% !important;
        padding: 0 6px !important;
    }

    .epr-items {
        overflow-x: hidden !important;
        max-width: 100% !important;
    }

    .epr-item-head,
    .epr-item {
        min-width: 0 !important;
        max-width: 100% !important;
        grid-template-columns: 34px minmax(0, 1.36fr) minmax(0, .66fr) minmax(0, .82fr) minmax(0, 1.25fr) !important;
        gap: 9px !important;
    }

    .epr-item-head > span,
    .epr-line-no,
    .epr-item-name,
    .epr-qty,
    .epr-place,
    .epr-address {
        min-width: 0 !important;
        max-width: 100% !important;
        overflow: hidden !important;
        text-overflow: ellipsis !important;
    }

    .epr-item-head > span,
    .epr-line-no,
    .epr-qty,
    .epr-place {
        white-space: nowrap !important;
    }

    @media(max-width: 980px) {
        .epr-shell {
            border-radius: 14px !important;
        }

        .epr-toolbar {
            grid-template-columns: minmax(0, .65fr) minmax(96px, 118px) minmax(0, 1fr) !important;
            gap: 6px !important;
            padding: 10px !important;
        }

        .epr-toolbar strong {
            font-size: 12.5px !important;
        }

        .epr-toolbar span {
            display: none !important;
        }

        .epr-input,
        .epr-select {
            height: 34px !important;
            border-radius: 8px !important;
            font-size: 11.5px !important;
        }

        .epr-input {
            padding: 0 9px !important;
        }

        .epr-select {
            padding: 0 24px 0 8px !important;
        }

        .epr-head,
        .epr-row {
            grid-template-columns: minmax(0, .85fr) minmax(0, 1.16fr) minmax(0, .95fr) minmax(0, .58fr) minmax(0, .52fr) 52px !important;
            gap: 6px !important;
            padding-left: 9px !important;
            padding-right: 9px !important;
        }

        .epr-head {
            display: grid !important;
            font-size: 9px !important;
            letter-spacing: .035em !important;
        }

        .epr-row {
            min-height: 64px !important;
        }

        .epr-main {
            font-size: 11.5px !important;
        }

        .epr-sub {
            margin-top: 3px !important;
            font-size: 10px !important;
        }

        .epr-priority {
            padding: 4px 5px !important;
            font-size: 10px !important;
        }

        .epr-view {
            height: 30px !important;
            border-radius: 8px !important;
            font-size: 10.5px !important;
        }

        .epr-item-head,
        .epr-item {
            grid-template-columns: 28px minmax(0, 1.25fr) minmax(0, .62fr) minmax(0, .75fr) minmax(0, 1fr) !important;
            gap: 7px !important;
        }
    }

    @media(max-width: 620px) {
        .epr-page {
            gap: 9px !important;
        }

        .epr-top {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 8px !important;
        }

        .epr-title h2 {
            font-size: 18px !important;
        }

        .epr-count {
            min-width: 62px !important;
            padding: 6px 8px !important;
            border-radius: 10px !important;
            text-align: center !important;
        }

        .epr-count span {
            font-size: 8.5px !important;
        }

        .epr-count strong {
            font-size: 17px !important;
        }

        .epr-toolbar {
            grid-template-columns: minmax(0, .55fr) minmax(72px, .55fr) minmax(0, .9fr) !important;
            gap: 5px !important;
            padding: 8px !important;
        }

        .epr-toolbar strong {
            font-size: 10.5px !important;
            line-height: 1.15 !important;
        }

        .epr-input,
        .epr-select {
            height: 31px !important;
            border-radius: 7px !important;
            font-size: 10px !important;
        }

        .epr-input {
            padding: 0 7px !important;
        }

        .epr-select {
            padding: 0 20px 0 6px !important;
        }

        .epr-head,
        .epr-row {
            grid-template-columns: minmax(0, .9fr) minmax(0, 1.1fr) minmax(0, .95fr) minmax(0, .55fr) minmax(0, .52fr) 36px !important;
            gap: 4px !important;
            padding-left: 6px !important;
            padding-right: 6px !important;
        }

        .epr-head {
            padding-top: 8px !important;
            padding-bottom: 8px !important;
            font-size: 7.7px !important;
            letter-spacing: .015em !important;
        }

        .epr-row {
            min-height: 56px !important;
            padding-top: 8px !important;
            padding-bottom: 8px !important;
        }

        .epr-main {
            font-size: 9.8px !important;
            line-height: 1.25 !important;
        }

        .epr-sub {
            margin-top: 2px !important;
            font-size: 8.6px !important;
            line-height: 1.2 !important;
        }

        .epr-priority {
            padding: 3px 3px !important;
            border-radius: 7px !important;
            font-size: 8.4px !important;
            line-height: 1.1 !important;
        }

        .epr-view {
            height: 27px !important;
            border-radius: 7px !important;
            padding: 0 2px !important;
            font-size: 8.8px !important;
        }

        .epr-dialog-head,
        .epr-body,
        .epr-foot {
            max-width: 100% !important;
            overflow-x: hidden !important;
        }

        .epr-item-head,
        .epr-item {
            grid-template-columns: 22px minmax(0, 1.18fr) minmax(0, .6fr) minmax(0, .72fr) minmax(0, 1fr) !important;
            gap: 5px !important;
            padding-left: 7px !important;
            padding-right: 7px !important;
        }

        .epr-item-head {
            font-size: 7.5px !important;
        }

        .epr-item-name strong,
        .epr-qty,
        .epr-place,
        .epr-address {
            font-size: 9.4px !important;
        }

        .epr-item-name small {
            font-size: 8.4px !important;
        }
    }

</style>

<?php
// Build draft list (created in Procurement, RFQ not started yet) for Proc-only brands.
if (!$hasInventory) {
    if (empty($draftSource)) {
        try {
            $fallbackBrandId = 0;
            if (isset($brand_id) && (int) $brand_id > 0) {
                $fallbackBrandId = (int) $brand_id;
            } elseif (isset($procurement_user['brand_id'])) {
                $fallbackBrandId = (int) $procurement_user['brand_id'];
            }
            if ($fallbackBrandId > 0 && class_exists('\App\Models\Procurement\ProcurementSourcingModel')) {
                $sm = new \App\Models\Procurement\ProcurementSourcingModel();
                if (method_exists($sm, 'sourcingRequests')) {
                    $draftSource = $sm->sourcingRequests($fallbackBrandId);
                }
            }
        } catch (\Throwable $e) {
            $draftSource = array();
        }
    }
    $preRfqStatuses = array(
        '', 'accepted', 'started', 'pending', 'sourcing_started', 'budget_estimated',
        'budget_pending', 'ready_for_rfq', 'in_progress'
    );
    foreach ($draftSource as $dr) {
        $st = strtolower(trim((string) ($dr['sourcing_status'] ?? '')));
        if (in_array($st, $preRfqStatuses, true)) {
            $draftRequests[] = $dr;
        }
    }
}
?>

<?php if (!$hasInventory): ?>
<style>
    .epr-page.epr-create-mode {
        overflow: visible !important;
    }

    .epr-page.epr-create-mode,
    .epr-page.epr-create-mode .epr-shell,
    .epr-page.epr-create-mode .epr-toolbar,
    .epr-page.epr-create-mode .epr-list,
    .epr-page.epr-create-mode .epr-head,
    .epr-page.epr-create-mode .epr-row,
    .epr-page.epr-create-mode .epr-cell {
        overflow-x: visible !important;
        max-width: none !important;
    }

    .epr-page.epr-create-mode .epr-top {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 12px !important;
        flex-wrap: wrap !important;
        margin-bottom: 4px !important;
    }

    .epr-page.epr-create-mode .epr-top-actions {
        display: flex !important;
        align-items: center !important;
        gap: 10px !important;
        flex: 0 0 auto !important;
    }

    .epr-page.epr-create-mode .epr-count {
        min-width: 64px !important;
        padding: 8px 10px !important;
    }

    .epr-page.epr-create-mode .epr-create-btn {
        height: 38px !important;
        padding: 0 14px !important;
        border: 0 !important;
        border-radius: 12px !important;
        background: var(--brand) !important;
        color: #fff !important;
        font-size: 13px !important;
        font-weight: 600 !important;
        cursor: pointer !important;
        white-space: nowrap !important;
    }

    .epr-page.epr-create-mode .epr-toolbar {
        display: grid !important;
        grid-template-columns: minmax(0, 1.2fr) 140px minmax(160px, 1fr) auto !important;
        gap: 10px !important;
        align-items: center !important;
    }

    .epr-page.epr-create-mode .epr-head,
    .epr-page.epr-create-mode .epr-row {
        display: grid !important;
        grid-template-columns: minmax(0, 1fr) 72px 108px 92px 122px !important;
        column-gap: 12px !important;
        row-gap: 0 !important;
        align-items: center !important;
        width: 100% !important;
        box-sizing: border-box !important;
        padding-left: 14px !important;
        padding-right: 14px !important;
    }

    .epr-page.epr-create-mode .epr-head > span,
    .epr-page.epr-create-mode .epr-row > .epr-cell {
        min-width: 0 !important;
        max-width: none !important;
        overflow: hidden !important;
    }

    .epr-page.epr-create-mode .epr-row > .epr-cell:last-child {
        overflow: visible !important;
        display: flex !important;
        justify-content: flex-end !important;
        align-items: center !important;
    }

    .epr-page.epr-create-mode .epr-view {
        width: 118px !important;
        min-width: 118px !important;
        max-width: 118px !important;
        height: 32px !important;
        padding: 0 8px !important;
        white-space: nowrap !important;
    }

    .epr-page.epr-create-mode .epr-sub + .epr-sub {
        display: block !important;
        margin-top: 2px !important;
    }

    @media (max-width: 900px) {
        .epr-page.epr-create-mode .epr-toolbar {
            grid-template-columns: 1fr !important;
        }

        .epr-page.epr-create-mode .epr-head {
            display: none !important;
        }

        .epr-page.epr-create-mode .epr-row {
            grid-template-columns: 1fr !important;
            gap: 8px !important;
        }

        .epr-page.epr-create-mode .epr-row > .epr-cell:last-child {
            justify-content: flex-start !important;
        }
    }
</style>
<div class="epr-page epr-create-mode">
    <div class="epr-top">
        <div class="epr-title">
            <h2>Create Request</h2>
        </div>
        <div class="epr-top-actions">
            <div class="epr-count"><span>Open</span><strong><?= count($draftRequests); ?></strong></div>
        </div>
    </div>

    <section class="epr-shell">
        <div class="epr-toolbar">
            <div><strong>Requests not yet in sourcing</strong></div>
            <select class="epr-select" id="eprPriorityFilter">
                <option value="">All priorities</option>
                <option value="urgent">Urgent</option>
                <option value="high">High</option>
                <option value="normal">Normal</option>
                <option value="low">Low</option>
            </select>
            <input class="epr-input" id="procIncomingSearch" placeholder="Search request no, title">
            <button class="epr-create-btn" type="button" id="eprCreateRequestBtn">＋ Create Request</button>
        </div>

        <?php if (empty($draftRequests)): ?>
            <div class="epr-empty">
                <strong>No open requests</strong>
                <span>Create a purchase request to begin RFQ and vendor selection.</span>
                <div style="margin-top:12px;">
                    <button class="epr-create-btn" type="button" id="eprCreateRequestBtnEmpty">Create Request</button>
                </div>
            </div>
        <?php else: ?>
            <div class="epr-list">
                <div class="epr-head"><span>Request</span><span>Items</span><span>Need By</span><span>Priority</span><span>Action</span></div>
                <?php foreach ($draftRequests as $req): ?>
                    <?php
                    $requestNo = isset($req['request_no']) ? $req['request_no'] : '-';
                    $title = isset($req['title']) ? $req['title'] : 'Purchase request';
                    $title = function_exists('proc_professional_title') ? proc_professional_title($title, 'Purchase request') : $title;
                    $displayRequestNo = function_exists('proc_professional_request_no') ? proc_professional_request_no($requestNo) : $requestNo;
                    $priority = strtolower((string) (isset($req['priority']) ? $req['priority'] : 'normal'));
                    $tone = epr_tone($priority);
                    $requiredDate = isset($req['required_date']) ? $req['required_date'] : '';
                    $createdAt = isset($req['created_at']) ? $req['created_at'] : '';
                    $itemCount = isset($req['item_count']) ? (int) $req['item_count'] : (isset($req['items']) && is_array($req['items']) ? count($req['items']) : 0);
                    $searchText = strtolower($requestNo . ' ' . $title . ' ' . $priority);
                    ?>
                    <article class="epr-row" data-proc-incoming-row data-search="<?= epr_safe($searchText); ?>" data-priority="<?= epr_safe($priority); ?>">
                        <div class="epr-cell">
                            <strong class="epr-main code"><?= epr_safe($displayRequestNo); ?></strong>
                            <span class="epr-sub"><?= epr_safe($title); ?></span>
                            <span class="epr-sub">Ready for RFQ · <?= epr_safe(epr_datetime($createdAt)); ?></span>
                        </div>
                        <div class="epr-cell"><strong class="epr-main"><?= (int) $itemCount; ?></strong><span class="epr-sub">Item<?= $itemCount === 1 ? '' : 's'; ?></span></div>
                        <div class="epr-cell"><strong class="epr-main"><?= epr_safe(epr_date($requiredDate)); ?></strong></div>
                        <div class="epr-cell"><span class="epr-priority <?= epr_safe($tone); ?>"><?= epr_safe(epr_label($priority)); ?></span></div>
                        <div class="epr-cell"><button class="epr-view" type="button" data-proc-go-page="rfq">Start Sourcing</button></div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<div class="epr-modal" id="eprCreateRequestModal" hidden>
    <div class="epr-backdrop" data-epr-create-close></div>
    <section class="epr-dialog" role="dialog" aria-modal="true" style="max-width:720px;">
        <header class="epr-dialog-head">
            <div>
                <span class="epr-kicker">Procurement</span>
                <h3>Create purchase request</h3>
                <p>Creates a request inside Procurement. Start sourcing when you are ready for RFQ.</p>
            </div>
            <button class="epr-close" type="button" data-epr-create-close aria-label="Close">×</button>
        </header>
        <form id="eprCreateRequestForm" class="epr-body">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <label style="grid-column:1/-1;font-size:12px;color:#64748b;">Title *
                    <input required name="title" class="epr-input" style="width:100%;margin-top:4px;" placeholder="e.g. Office supplies for Q3">
                </label>
                <label style="font-size:12px;color:#64748b;">Priority
                    <select name="priority" class="epr-select" style="width:100%;margin-top:4px;">
                        <option value="normal">Normal</option>
                        <option value="low">Low</option>
                        <option value="high">High</option>
                        <option value="urgent">Urgent</option>
                    </select>
                </label>
                <label style="font-size:12px;color:#64748b;">Required date
                    <input type="date" name="required_date" class="epr-input" style="width:100%;margin-top:4px;" value="<?= htmlspecialchars(date('Y-m-d', strtotime('+14 days')), ENT_QUOTES, 'UTF-8'); ?>">
                </label>
                <label style="grid-column:1/-1;font-size:12px;color:#64748b;">Description
                    <textarea name="description" class="epr-input" rows="2" style="width:100%;margin-top:4px;" placeholder="Optional notes"></textarea>
                </label>
                <label style="font-size:12px;color:#64748b;">Warehouse / destination
                    <input name="delivery_warehouse_name" class="epr-input" style="width:100%;margin-top:4px;" value="Main Warehouse">
                </label>
                <label style="font-size:12px;color:#64748b;">Delivery address
                    <input name="delivery_address" class="epr-input" style="width:100%;margin-top:4px;">
                </label>
            </div>
            <div style="margin-top:14px;">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                    <strong style="font-size:13px;">Line items</strong>
                    <button type="button" class="epr-view" id="eprAddItemRow">Add item</button>
                </div>
                <div id="eprItemRows" style="display:grid;gap:8px;margin-top:8px;"></div>
            </div>
            <div id="eprCreateRequestMsg" style="display:none;margin-top:10px;font-size:12px;"></div>
        </form>
        <footer class="epr-foot">
            <button class="epr-danger" type="button" data-epr-create-close style="background:#fff;color:#475569;border:1px solid #cbd5e1;">Cancel</button>
            <button class="epr-primary" type="submit" form="eprCreateRequestForm" id="eprCreateRequestSubmit">Save Request</button>
        </footer>
    </section>
</div>

<script>
(function () {
    function normalize(value) { return String(value || '').toLowerCase().trim(); }
    function applyFilters() {
        var searchEl = document.getElementById('procIncomingSearch');
        var priorityEl = document.getElementById('eprPriorityFilter');
        var query = normalize(searchEl ? searchEl.value : '');
        var priority = normalize(priorityEl ? priorityEl.value : '');
        document.querySelectorAll('[data-proc-incoming-row]').forEach(function(row) {
            var rowText = normalize(row.getAttribute('data-search'));
            var rowPriority = normalize(row.getAttribute('data-priority'));
            row.style.display = (!query || rowText.indexOf(query) !== -1) && (!priority || rowPriority === priority) ? '' : 'none';
        });
    }
    document.addEventListener('input', function(event) {
        if (event.target && event.target.id === 'procIncomingSearch') applyFilters();
    });
    document.addEventListener('change', function(event) {
        if (event.target && event.target.id === 'eprPriorityFilter') applyFilters();
    });

    var modal = document.getElementById('eprCreateRequestModal');
    var form = document.getElementById('eprCreateRequestForm');
    var rows = document.getElementById('eprItemRows');
    var msg = document.getElementById('eprCreateRequestMsg');

    function openCreate() {
        if (!modal) return;
        modal.hidden = false;
        modal.classList.add('open');
        document.documentElement.classList.add('epr-modal-open');
        if (rows && !rows.children.length) addRow();
    }
    function closeCreate() {
        if (!modal) return;
        modal.hidden = true;
        modal.classList.remove('open');
        document.documentElement.classList.remove('epr-modal-open');
        if (msg) { msg.style.display = 'none'; msg.textContent = ''; }
    }
    function addRow() {
        if (!rows) return;
        var wrap = document.createElement('div');
        wrap.style.cssText = 'display:grid;grid-template-columns:1.6fr .7fr .55fr;gap:6px;';
        var uomOpts = ['Nos','Pcs','Kg','g','Litre','ml','Meter','cm','Box','Pack','Set','Pair','Dozen','Hour','Day','Roll','Bag','Carton'];
        var uomHtml = '<select class="epr-input" data-f="uom" aria-label="Unit">';
        uomOpts.forEach(function(u){ uomHtml += '<option value="'+u+'"'+(u==='Nos'?' selected':'')+'>'+u+'</option>'; });
        uomHtml += '</select>';
        wrap.innerHTML =
            '<input class="epr-input" data-f="item_name" placeholder="Item name *" required>' +
            '<input class="epr-input" data-f="qty" type="number" min="0.01" step="0.01" placeholder="Qty *" required value="1">' +
            uomHtml;
        rows.appendChild(wrap);
    }

    ['eprCreateRequestBtn', 'eprCreateRequestBtnEmpty'].forEach(function (id) {
        var btn = document.getElementById(id);
        if (btn) btn.addEventListener('click', openCreate);
    });
    document.querySelectorAll('[data-epr-create-close]').forEach(function (btn) {
        btn.addEventListener('click', closeCreate);
    });
    var addBtn = document.getElementById('eprAddItemRow');
    if (addBtn) addBtn.addEventListener('click', addRow);

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var items = [];
            Array.prototype.forEach.call(rows.querySelectorAll(':scope > div'), function (row) {
                var name = (row.querySelector('[data-f="item_name"]') || {}).value || '';
                var qty = (row.querySelector('[data-f="qty"]') || {}).value || '';
                var uom = (row.querySelector('[data-f="uom"]') || {}).value || 'Nos';
                if (String(name).trim() !== '' && Number(qty) > 0) {
                    items.push({ item_name: String(name).trim(), qty: Number(qty), uom: uom || 'Nos', unit_price: 0 });
                }
            });
            if (!items.length) {
                if (msg) { msg.style.display = 'block'; msg.style.color = '#dc2626'; msg.textContent = 'Add at least one item.'; }
                return;
            }
            var fd = new FormData(form);
            fd.set('items_json', JSON.stringify(items));
            var ctx = window.PROCUREMENT_COMPANY_CONTEXT || {};
            var auth = window.PROCUREMENT_AUTH_QUERY || {};
            Object.keys(auth).forEach(function (key) {
                if (auth[key] !== null && auth[key] !== undefined && String(auth[key]) !== '' && !fd.has(key)) {
                    fd.append(key, String(auth[key]));
                }
            });
            if (parseInt(ctx.brand_id || 0, 10) > 0 && !fd.has('brand_id')) {
                fd.append('brand_id', String(ctx.brand_id));
            }
            var submitBtn = document.getElementById('eprCreateRequestSubmit');
            if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving...'; }
            var url = window.PROC_SOURCING_CREATE_URL || '';
            if (typeof window.procAuthUrl === 'function') {
                url = window.procAuthUrl(url);
            } else if (window.location && window.location.search) {
                url += (String(url).indexOf('?') >= 0 ? '&' : '?') + String(window.location.search || '').replace(/^\?/, '');
            }
            if (!url) {
                if (msg) { msg.style.display = 'block'; msg.style.color = '#dc2626'; msg.textContent = 'Create URL missing. Reload the page.'; }
                if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Save Request'; }
                return;
            }
            fetch(url, {
                method: 'POST',
                body: fd,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (r) { return r.text().then(function (t) {
                    var j;
                    try { j = JSON.parse(t); } catch (e) { throw new Error(t.substring(0, 160) || 'Invalid response'); }
                    if (!r.ok) throw new Error((j && j.message) || ('HTTP ' + r.status));
                    return j;
                }); })
                .then(function (json) {
                    if (!json || !json.success) throw new Error((json && json.message) || 'Create failed');
                    if (typeof window.procShowToast === 'function') window.procShowToast(json.message || 'Request created');
                    closeCreate();
                    if (typeof loadPage === 'function') {
                        loadPage('incoming-requests', typeof findNav === 'function' ? findNav('incoming-requests') : null);
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function (err) {
                    if (msg) { msg.style.display = 'block'; msg.style.color = '#dc2626'; msg.textContent = err.message || 'Create failed'; }
                })
                .finally(function () {
                    if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Save Request'; }
                });
        });
    }
})();
</script>

<?php else: ?>
<div class="epr-page">
    <div class="epr-top">
        <div class="epr-title">
            <h2>Purchase Requests</h2>
        </div>
        <div class="epr-count"><span>Pending</span><strong><?= count($incoming); ?></strong></div>
    </div>

    <section class="epr-shell">
        <div class="epr-toolbar">
            <div><strong>Procurement Intake</strong></div>
            <select class="epr-select" id="eprPriorityFilter">
                <option value="">All priorities</option>
                <option value="urgent">Urgent</option>
                <option value="high">High</option>
                <option value="normal">Normal</option>
                <option value="low">Low</option>
            </select>
            <input class="epr-input" id="procIncomingSearch" placeholder="Search request no, item, warehouse">
        </div>

        <?php if (empty($incoming)): ?>
            <div class="epr-empty"><strong>No pending requests</strong><span>Inventory requests will appear here.</span></div>
        <?php else: ?>
            <div class="epr-list">
                <div class="epr-head"><span>Request</span><span>Items</span><span>Delivery Locations</span><span>Need By</span><span>Priority</span><span>Action</span></div>

                <?php foreach ($incoming as $req): ?>
                    <?php
                    $payload = epr_payload(isset($req['payload_json']) ? $req['payload_json'] : '');
                    $items = isset($req['items']) && is_array($req['items']) ? $req['items'] : array();
                    if (empty($items) && isset($payload['items']) && is_array($payload['items'])) $items = $payload['items'];

                    $integrationId = (int)(isset($req['integration_id']) ? $req['integration_id'] : 0);
                    $modalId = 'eprModal_' . $integrationId;
                    $requestNo = isset($req['request_no']) ? $req['request_no'] : '-';
                    $title = isset($req['request_title']) ? $req['request_title'] : 'Inventory request';
                    $title = function_exists('proc_professional_title') ? proc_professional_title($title, 'Inventory request') : $title;
                    $displayRequestNo = function_exists('proc_professional_request_no') ? proc_professional_request_no($requestNo) : $requestNo;
                    $description = isset($req['request_description']) ? $req['request_description'] : (isset($payload['purpose']) ? $payload['purpose'] : 'No purpose provided.');
                    $priority = strtolower((string)(isset($req['priority']) ? $req['priority'] : (isset($payload['priority']) ? $payload['priority'] : 'normal')));
                    $tone = epr_tone($priority);
                    $requiredDate = isset($req['required_date']) ? $req['required_date'] : (isset($payload['needed_by_date']) ? $payload['needed_by_date'] : '');
                    $createdAt = isset($req['integration_created_at']) ? $req['integration_created_at'] : (isset($req['created_at']) ? $req['created_at'] : '');

                    $itemNames = array();
                    $locations = array();
                    $searchParts = array($requestNo, $title, $priority);
                    $requestWarehouse = epr_item_text($req, array('delivery_warehouse_name', 'warehouse_name'), '');
                    if ($requestWarehouse === '') {
                        $requestWarehouse = epr_item_text($payload, array('delivery_warehouse_name', 'warehouse_name'), '');
                    }
                    $requestAddress = epr_item_text($req, array('delivery_address', 'warehouse_address'), '');
                    if ($requestAddress === '') {
                        $requestAddress = epr_item_text($payload, array('delivery_address', 'warehouse_address'), '');
                    }
                    foreach ($items as $it) {
                        $itemName = epr_item_text($it, array('item_name'), 'Material Item');
                        $itemCode = epr_item_text($it, array('item_code'), '');
                        $warehouse = epr_item_text($it, array('delivery_warehouse_name', 'warehouse_name'), '');
                        if ($warehouse === '') {
                            $warehouse = $requestWarehouse !== '' ? $requestWarehouse : 'Warehouse';
                        }
                        $address = epr_item_text($it, array('delivery_address', 'warehouse_address'), '');
                        if ($address === '') {
                            $address = $requestAddress;
                        }
                        $itemNames[] = $itemName;
                        $locations[$warehouse] = true;
                        $searchParts[] = $itemName . ' ' . $itemCode . ' ' . $warehouse . ' ' . $address;
                    }
                    $itemsLabel = count($items) . ' item' . (count($items) === 1 ? '' : 's');
                    $itemPreview = implode(', ', array_slice($itemNames, 0, 2));
                    if ($itemPreview === '') $itemPreview = 'Item details';
                    if (count($itemNames) > 2) $itemPreview .= ' +' . (count($itemNames) - 2) . ' more';
                    $locationNames = array_keys($locations);
                    $locationLabel = count($locationNames) . ' location' . (count($locationNames) === 1 ? '' : 's');
                    $locationPreview = implode(', ', array_slice($locationNames, 0, 2));
                    if ($locationPreview === '') $locationPreview = 'Delivery location';
                    if (count($locationNames) > 2) $locationPreview .= ' +' . (count($locationNames) - 2) . ' more';
                    $searchText = strtolower(implode(' ', $searchParts));
                    ?>

                    <article class="epr-row" data-proc-incoming-row data-epr-open="#<?= epr_safe($modalId); ?>" data-search="<?= epr_safe($searchText); ?>" data-priority="<?= epr_safe($priority); ?>" role="button" tabindex="0">
                        <div class="epr-cell"><strong class="epr-main code"><?= epr_safe($displayRequestNo); ?></strong><span class="epr-sub"><?= epr_safe(epr_datetime($createdAt)); ?></span></div>
                        <div class="epr-cell"><strong class="epr-main"><?= epr_safe($itemsLabel); ?></strong><span class="epr-sub"><?= epr_safe($itemPreview); ?></span></div>
                        <div class="epr-cell"><strong class="epr-main"><?= epr_safe($locationLabel); ?></strong><span class="epr-sub"><?= epr_safe($locationPreview); ?></span></div>
                        <div class="epr-cell"><strong class="epr-main"><?= epr_safe(epr_date($requiredDate)); ?></strong><span class="epr-sub">Inventory source</span></div>
                        <div class="epr-cell"><span class="epr-priority <?= epr_safe($tone); ?>"><?= epr_safe(epr_label($priority)); ?></span></div>
                        <div class="epr-cell"><button class="epr-view" type="button" data-epr-open="#<?= epr_safe($modalId); ?>">View</button></div>
                    </article>

                    <div class="epr-modal" id="<?= epr_safe($modalId); ?>" hidden>
                        <div class="epr-backdrop" data-epr-close></div>
                        <section class="epr-dialog" role="dialog" aria-modal="true">
                            <header class="epr-dialog-head">
                                <div><span class="epr-kicker">Inventory Request</span>
                                    <h3><?= epr_safe($displayRequestNo); ?></h3>
                                    <p><?= epr_safe($title); ?></p>
                                </div>
                                <button class="epr-close" type="button" data-epr-close aria-label="Close">×</button>
                            </header>

                            <div class="epr-body">
                                <div class="epr-meta">
                                    <div class="epr-box"><span>Source</span><strong>Inventory</strong></div>
                                    <div class="epr-box"><span>Requested Items</span><strong><?= count($items); ?></strong></div>
                                    <div class="epr-box"><span>Need By</span><strong><?= epr_safe(epr_date($requiredDate)); ?></strong></div>
                                    <div class="epr-box"><span>Priority</span><strong><?= epr_safe(epr_label($priority)); ?></strong></div>
                                </div>

                                <section class="epr-section">
                                    <div class="epr-section-title">Purpose</div>
                                    <div class="epr-section-body">
                                        <p class="epr-purpose"><?= epr_safe($description); ?></p>
                                    </div>
                                </section>

                                <section class="epr-section">
                                    <div class="epr-section-title">Requested Items & Delivery Locations</div>
                                    <div class="epr-section-body">
                                        <?php if (empty($items)): ?>
                                            <div class="epr-empty" style="margin:0;"><strong>No item details found</strong><span>This request cannot be accepted until item details are available.</span></div>
                                        <?php else: ?>
                                            <div class="epr-items">
                                                <div class="epr-item-head"><span>#</span><span>Item</span><span>Qty to Deliver</span><span>Deliver To</span><span>Delivery Address</span></div>
                                                <?php foreach ($items as $index => $item): ?>
                                                    <?php
                                                    $itemName = epr_item_text($item, array('item_name'), 'Material Item');
                                                    $itemCode = epr_item_text($item, array('item_code'), '-');
                                                    $uom = epr_item_text($item, array('uom', 'unit_name'), 'Nos');
                                                    $requiredQty = epr_required_qty($item);
                                                    $remarks = epr_item_text($item, array('specs_or_remarks', 'item_description'), '');
                                                    $warehouse = epr_item_text($item, array('delivery_warehouse_name', 'warehouse_name'), '');
                                                    if ($warehouse === '') {
                                                        $warehouse = $requestWarehouse !== '' ? $requestWarehouse : 'Warehouse';
                                                    }
                                                    $address = epr_item_text($item, array('delivery_address', 'warehouse_address'), '');
                                                    if ($address === '') {
                                                        $address = $requestAddress !== '' ? $requestAddress : 'Delivery address not provided';
                                                    }
                                                    ?>
                                                    <div class="epr-item">
                                                        <div class="epr-line-no"><?= $index + 1; ?></div>
                                                        <div class="epr-item-name"><strong><?= epr_safe($itemName); ?></strong><small><?= epr_safe($itemCode); ?><?= $remarks !== '' ? ' · ' . epr_safe($remarks) : ''; ?></small></div>
                                                        <div class="epr-qty"><?= epr_safe(epr_qty($requiredQty)); ?> <?= epr_safe($uom); ?></div>
                                                        <div class="epr-place"><?= epr_safe($warehouse); ?></div>
                                                        <div class="epr-address"><?= epr_safe($address); ?></div>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </section>
                            </div>

                            <footer class="epr-foot">
                                <button class="epr-danger" type="button" onclick="procRejectIncoming(this, <?= $integrationId; ?>)">Reject Request</button>
                                <button class="epr-primary" type="button" onclick="procAcceptIncoming(this, <?= $integrationId; ?>)">Accept & Start Sourcing</button>
                            </footer>
                        </section>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<script>
    (function() {
        if (window.__eprIncomingBound) return;
        window.__eprIncomingBound = true;

        function closest(el, selector) {
            if (!el) return null;
            if (el.closest) return el.closest(selector);
            while (el) {
                if (el.matches && el.matches(selector)) return el;
                el = el.parentElement;
            }
            return null;
        }

        function closeModal() {
            var modal = document.querySelector('.epr-modal.open');
            if (!modal) return;
            modal.classList.remove('open');
            modal.hidden = true;
            document.documentElement.classList.remove('epr-modal-open');
        }

        function openModal(selector) {
            var modal = document.querySelector(selector);
            if (!modal) return;
            closeModal();
            modal.hidden = false;
            modal.classList.add('open');
            document.documentElement.classList.add('epr-modal-open');
        }

        function normalize(value) {
            return String(value || '').toLowerCase().trim();
        }

        function applyFilters() {
            var searchEl = document.getElementById('procIncomingSearch');
            var priorityEl = document.getElementById('eprPriorityFilter');
            var query = normalize(searchEl ? searchEl.value : '');
            var priority = normalize(priorityEl ? priorityEl.value : '');
            document.querySelectorAll('[data-proc-incoming-row]').forEach(function(row) {
                var rowText = normalize(row.getAttribute('data-search'));
                var rowPriority = normalize(row.getAttribute('data-priority'));
                row.style.display = (!query || rowText.indexOf(query) !== -1) && (!priority || rowPriority === priority) ? '' : 'none';
            });
        }
        document.addEventListener('click', function(event) {
            var closeBtn = closest(event.target, '[data-epr-close]');
            var openBtn = closest(event.target, '[data-epr-open]');
            if (closeBtn) {
                event.preventDefault();
                closeModal();
                return;
            }
            if (!openBtn) return;
            if (event.target.tagName === 'BUTTON' && !event.target.hasAttribute('data-epr-open')) return;
            event.preventDefault();
            openModal(openBtn.getAttribute('data-epr-open'));
        }, true);
        document.addEventListener('keydown', function(event) {
            var row;
            if (event.key === 'Escape') {
                closeModal();
                return;
            }
            if (event.key === 'Enter') {
                row = closest(document.activeElement, '[data-epr-open]');
                if (row) {
                    event.preventDefault();
                    openModal(row.getAttribute('data-epr-open'));
                }
            }
        });
        document.addEventListener('input', function(event) {
            if (event.target && event.target.id === 'procIncomingSearch') applyFilters();
        });
        document.addEventListener('change', function(event) {
            if (event.target && event.target.id === 'eprPriorityFilter') applyFilters();
        });
    }());
</script>
<?php endif; ?>