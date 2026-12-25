<?php

if (!function_exists('sales_e')) {
    function sales_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('sales_initials')) {
    function sales_initials($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return 'A';
        }
        $parts = preg_split('/\s+/', $name);
        $out = strtoupper(substr($parts[0], 0, 1));
        if (isset($parts[1])) {
            $out .= strtoupper(substr($parts[1], 0, 1));
        }
        return $out;
    }
}

if (!function_exists('sales_tone')) {
    function sales_tone($name)
    {
        $tones = array('blue', 'green', 'purple', 'orange', 'cyan');
        $idx = abs(crc32((string) $name)) % count($tones);
        return $tones[$idx];
    }
}

if (!function_exists('sales_row_attrs')) {
    function sales_row_attrs(array $row)
    {
        $keys = array('id', 'name', 'company', 'email', 'phone', 'stage', 'owner', 'amount', 'city', 'source', 'subtitle');
        $html = '';
        $search = array();
        foreach ($keys as $key) {
            $val = (string) ($row[$key] ?? '');
            $html .= ' data-' . $key . '="' . sales_e($val) . '"';
            $search[] = $val;
        }
        $html .= ' data-search="' . sales_e(implode(' ', $search)) . '"';
        return $html;
    }
}
