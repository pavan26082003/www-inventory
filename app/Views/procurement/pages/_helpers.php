<?php
if (!function_exists('proc_money')) {
    function proc_money($amount) { return '₹' . number_format((float)$amount, 2); }
}
if (!function_exists('proc_label')) {
    function proc_label($value) { return ucwords(str_replace('_', ' ', (string)$value)); }
}
if (!function_exists('proc_tone')) {
    function proc_tone($value) {
        $v = strtolower((string)$value);
        if (in_array($v, array('urgent','critical','rejected','finance_rejected','failed','cancelled'), true)) return 'red';
        if (in_array($v, array('pending','finance_pending','rfq_sent','quotation_received','quotation_compared','processing'), true)) return 'amber';
        if (in_array($v, array('accepted','approved','finance_approved','po_generated','generated','sent','selected','quotation_selected'), true)) return 'green';
        return 'blue';
    }
}
if (!function_exists('proc_safe')) {
    function proc_safe($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
}

if (!function_exists('proc_professional_title')) {
    /**
     * Hide internal brand labels from UI titles (e.g. "Brand 1 — …").
     */
    function proc_professional_title($title, $fallback = 'Procurement request')
    {
        $title = trim((string) $title);
        if ($title === '') {
            return $fallback;
        }

        // Fix broken encoders that turn em dashes into ???
        $title = str_replace(array('???', "\xE2\x80\x94", 'â€”'), '—', $title);

        // Strip prefixes like "Brand 1 —", "Brand 2 -", "Brand 1:"
        $cleaned = preg_replace('/^Brand\s+\d+\s*[—:\-]*\s*/iu', '', $title);
        $cleaned = trim((string) $cleaned);

        return $cleaned !== '' ? $cleaned : $fallback;
    }
}

if (!function_exists('proc_professional_request_no')) {
    /**
     * Hide embedded brand tokens like -B1- from display only.
     * Stored tracking IDs are unchanged.
     */
    function proc_professional_request_no($requestNo)
    {
        $requestNo = trim((string) $requestNo);
        if ($requestNo === '') {
            return '-';
        }

        // INV-20260714-B1-0001 → INV-20260714-0001
        $cleaned = preg_replace('/-B\d+-/i', '-', $requestNo);
        // INV-B1-STOCK-20260709 → INV-STOCK-20260709
        $cleaned = preg_replace('/^([A-Z]+)-B\d+-/i', '$1-', (string) $cleaned);
        $cleaned = preg_replace('/--+/', '-', (string) $cleaned);
        $cleaned = trim((string) $cleaned, '-');

        return $cleaned !== '' ? $cleaned : $requestNo;
    }
}
?>
