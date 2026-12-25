<?php
/**
 * CRM view helpers (server-side markers / legacy partials).
 * Live UI is the Workspace SPA (#crm/...).
 */
if (!function_exists('crm_page_banner')) {
    function crm_page_banner(string $title, string $hash, string $blurb = ''): string
    {
        $t = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $h = htmlspecialchars($hash, ENT_QUOTES, 'UTF-8');
        $b = htmlspecialchars($blurb, ENT_QUOTES, 'UTF-8');
        return '<section class="crm-page-marker" data-crm-hash="' . $h . '">'
            . '<h1>' . $t . '</h1>'
            . ($b !== '' ? '<p>' . $b . '</p>' : '')
            . '<p class="page-sub">SPA route: <code>' . $h . '</code> · API: <code>/api/v1/crm/</code></p>'
            . '</section>';
    }
}
