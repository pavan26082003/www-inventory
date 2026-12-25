<?php
/** Shared helpers for the public Careers pages (list, role, apply). PHP 7.4. */
if (!function_exists('cp_e')) {
    function cp_e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('cp_initials')) {
    function cp_initials($name)
    {
        $initials = '';
        foreach (preg_split('/\s+/', trim((string) $name)) as $part) {
            if ($part !== '') { $initials .= strtoupper(function_exists('mb_substr') ? mb_substr($part, 0, 1, 'UTF-8') : substr($part, 0, 1)); }
            if (strlen($initials) >= 2) { break; }
        }
        return $initials !== '' ? $initials : 'C';
    }
}
if (!function_exists('cp_label')) {
    function cp_label($value) { return ucwords(str_replace(array('_', '-'), ' ', trim((string) $value))); }
}
if (!function_exists('cp_excerpt')) {
    function cp_excerpt($value, $limit = 150)
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags((string) $value)));
        if ($text === '') { return ''; }
        if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $limit) { return rtrim(mb_substr($text, 0, $limit - 1, 'UTF-8')) . '…'; }
        return strlen($text) > $limit && !function_exists('mb_strlen') ? rtrim(substr($text, 0, $limit - 1)) . '…' : $text;
    }
}
if (!function_exists('cp_role_title')) {
    /** Candidate-facing role title: hide internal requisition codes such as RP1-… or TEST-… */
    function cp_role_title($title, $designation = '')
    {
        $title = trim((string) $title);
        $designation = trim((string) $designation);
        $internal = $title !== '' && preg_match('/^(RP\d*[-_ ]|REQ[-_ ]|TEST[-_ ]|CASE\d+[-_ ])|within\s+plan/i', $title);
        if ($designation !== '' && ($title === '' || $internal)) { return $designation; }
        return $title !== '' ? $title : ($designation !== '' ? $designation : 'Job Opening');
    }
}
if (!function_exists('cp_list_items')) {
    function cp_list_items($text, $max = 12)
    {
        $text = trim((string) $text);
        if ($text === '') { return array(); }
        $normalized = str_replace(array("\r\n", "\r"), "\n", $text);
        $parts = strpos($normalized, "\n") !== false ? preg_split('/\n+/', $normalized) : preg_split('/\s*[;,]\s*/', $normalized);
        $items = array();
        foreach ((array) $parts as $part) {
            $part = trim(strip_tags((string) $part), " \t\n\r\0\x0B.-•*");
            if ($part === '') { continue; }
            $items[] = $part;
            if (count($items) >= $max) { break; }
        }
        return $items;
    }
}
if (!function_exists('cp_company')) {
    /** Normalise the company profile handed in by the controller. */
    function cp_company($company)
    {
        $company = is_array($company) ? $company : array();
        $name = trim((string) ($company['company_name'] ?? ''));
        if ($name === '') { $name = 'Careers'; }
        $company['company_name'] = $name;
        $company['initials'] = cp_initials($name);
        $company['careers_url'] = (string) ($company['careers_url'] ?? '');
        $company['contact_email'] = trim((string) ($company['contact_email'] ?? ''));
        $company['website_url'] = trim((string) ($company['website_url'] ?? ''));
        $company['logo_url'] = trim((string) ($company['logo_url'] ?? ''));
        return $company;
    }
}

if (!function_exists('cp_brandmark')) {
    /** Company logo tile (synced from the HRMS/Factor brand logo) with an initials fallback. */
    function cp_brandmark($company, $size = '')
    {
        $company = cp_company($company);
        $has = $company['logo_url'] !== '';
        return '<span class="cp-brandmark' . ($size !== '' ? ' ' . $size : '') . ($has ? ' has-img' : '') . '" aria-hidden="true">'
            . ($has ? '<img src="' . cp_e($company['logo_url']) . '" alt="" data-cp-logo>' : '')
            . '<b>' . cp_e($company['initials']) . '</b></span>';
    }
}
