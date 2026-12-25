<?php
/**
 * Shared presentation helpers for API Guide documentation pages.
 * PHP 7.4.33 compatible.
 */

if (!function_exists('ag_docs_esc')) {
    function ag_docs_esc($value)
    {
        if (function_exists('esc')) {
            return esc($value);
        }
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('ag_docs_url')) {
    function ag_docs_url($slug)
    {
        if (function_exists('site_url')) {
            return site_url('api-guide/docs/' . rawurlencode((string) $slug));
        }
        return '?page=' . rawurlencode((string) $slug);
    }
}
?>
<style>
.ag-docs-page{max-width:980px;margin:0 auto;color:var(--ag-text,#27133f);}
.ag-docs-eyebrow{font-size:12px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--theme-primary);margin-bottom:10px;}
.ag-docs-page h1{font-size:34px;line-height:1.1;letter-spacing:-.025em;margin:0 0 12px;color:var(--ag-text,#25113d);}
.ag-docs-lead{font-size:16px;line-height:1.75;color:var(--ag-muted,#6b5b7d);margin:0 0 24px;max-width:820px;}
.ag-docs-page h2{font-size:21px;margin:30px 0 10px;color:var(--ag-text,#28133f);}
.ag-docs-page h3{font-size:16px;margin:22px 0 8px;color:var(--ag-text,#28133f);}
.ag-docs-page p,.ag-docs-page li{font-size:14px;line-height:1.75;color:var(--ag-muted,#63556f);}
.ag-docs-page ul,.ag-docs-page ol{padding-left:22px;}
.ag-docs-page li{margin:5px 0;}
.ag-docs-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px;margin:18px 0 26px;}
.ag-docs-card{border:1px solid var(--ag-border,#e6deef);border-radius:14px;padding:18px;background:var(--ag-panel,#fff);}
.ag-docs-card h3{margin:0 0 7px;font-size:15px;}
.ag-docs-card p{margin:0;font-size:13px;}
.ag-docs-code{background:#2b1248;color:#f6efff;border-radius:12px;padding:15px 17px;overflow:auto;font:12px/1.65 Consolas,"SFMono-Regular",monospace;margin:12px 0 18px;white-space:pre;}
.ag-docs-inline{font:12px Consolas,"SFMono-Regular",monospace;background:var(--theme-soft-bg-2);color:var(--theme-soft-text);border-radius:6px;padding:2px 6px;}
html[data-theme="dark"] .ag-docs-inline{background:var(--theme-soft-bg-2);color:var(--theme-soft-text);}
.ag-docs-callout{border:1px solid var(--theme-soft-border);background:var(--theme-soft-bg);border-left:4px solid var(--theme-primary);border-radius:10px;padding:14px 16px;margin:18px 0;}
html[data-theme="dark"] .ag-docs-callout{background:var(--theme-soft-bg);border-color:var(--theme-soft-border);}
.ag-docs-callout strong{display:block;margin-bottom:4px;color:var(--ag-text,#28133f);}
.ag-docs-table-wrap{overflow:auto;border:1px solid var(--ag-border,#e7deef);border-radius:12px;margin:14px 0 22px;}
.ag-docs-table{width:100%;border-collapse:collapse;min-width:620px;}
.ag-docs-table th{background:var(--ag-panel-soft,#faf7fd);font-size:11px;text-transform:uppercase;letter-spacing:.045em;color:#735f85;text-align:left;padding:11px 13px;border-bottom:1px solid var(--ag-border,#e7deef);}
.ag-docs-table td{font-size:13px;line-height:1.55;color:var(--ag-muted,#65566f);padding:12px 13px;border-bottom:1px solid var(--ag-border,#eee6f2);vertical-align:top;}
.ag-docs-table tr:last-child td{border-bottom:0;}
.ag-docs-flow{display:flex;gap:8px;align-items:center;flex-wrap:wrap;margin:14px 0 24px;}
.ag-docs-step{border:1px solid #dfd3ed;background:var(--ag-panel,#fff);border-radius:10px;padding:9px 12px;font-size:12px;font-weight:700;color:var(--ag-text,#28133f);}
.ag-docs-arrow{color:var(--theme-primary);font-weight:800;}
.ag-docs-next{display:flex;gap:10px;flex-wrap:wrap;margin-top:26px;padding-top:22px;border-top:1px solid var(--ag-border,#eadff0);}
.ag-docs-next a{display:inline-flex;align-items:center;min-height:38px;padding:0 13px;border:1px solid var(--theme-soft-border);border-radius:10px;color:var(--theme-soft-text);text-decoration:none;font-weight:700;font-size:13px;background:var(--ag-panel,#fff);}
.ag-docs-next a:hover{background:#f8f3ff;}
.ag-docs-badge{display:inline-flex;align-items:center;border-radius:999px;padding:4px 9px;font-size:11px;font-weight:800;margin-right:6px;}
.ag-docs-badge-active{background:#e9f9f0;color:#138a4f;}
.ag-docs-badge-beta{background:var(--theme-soft-bg-2);color:var(--theme-soft-text);}
.ag-docs-kicker{color:var(--theme-primary);font-weight:700;}
@media(max-width:760px){.ag-docs-grid{grid-template-columns:1fr}.ag-docs-page h1{font-size:29px}.ag-docs-lead{font-size:15px}}
</style>
