<?php
/**
 * Employees → Organization
 * Premium Organization workspace built on Organization Management V1.
 *
 * UX principles:
 * - Same hrms_org_units hierarchy remains authoritative.
 * - Structure is a split workspace: compact hierarchy navigator + focused unit detail.
 * - Org Chart is a visualization of the same hierarchy, never a second data source.
 * - Reporting shows organization-head coverage only until position reporting is authoritative.
 * - All mutations continue to use the existing Organization V1 APIs and brand/security rules.
 *
 * PHP 7.4 compatible.
 */
if (!function_exists('esc')) {
    function esc($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$counts = isset($counts) && is_array($counts) ? $counts : array();
$branches = isset($branches) && is_array($branches) ? $branches : array();
$unitTypes = isset($unit_types) && is_array($unit_types)
    ? $unit_types
    : array('company', 'business_unit', 'division', 'department', 'team', 'custom');
$bootstrap = isset($bootstrap) && is_array($bootstrap) ? $bootstrap : array();
$ownershipNote = isset($ownership_note) ? (string) $ownership_note : '';
$apiBase = isset($api_base)
    ? (string) $api_base
    : (function_exists('site_url') ? site_url('hrms/admin/employees/organization') : '/hrms/admin/employees/organization');
$employeesUrl = function_exists('site_url')
    ? site_url('hrms/admin/employees-data')
    : '/hrms/admin/employees-data';
$positionsUrl = function_exists('site_url')
    ? site_url('hrms/admin/employees/positions-workforce/positions')
    : '/hrms/admin/employees/positions-workforce/positions';

$typeLabels = array(
    'company' => 'Company',
    'business_unit' => 'Business Unit',
    'division' => 'Division',
    'department' => 'Department',
    'team' => 'Team',
    'custom' => 'Custom Unit',
);
?>
<section
    class="erp-page employees-organization-page"
    data-org-page
    data-api-base="<?= esc($apiBase); ?>"
    data-employees-url="<?= esc($employeesUrl); ?>"
    data-positions-url="<?= esc($positionsUrl); ?>"
>
    <style>
        .employees-organization-page {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            display: grid;
            gap: 1rem;
            overflow-x: clip;
            color: var(--ems-text);
            font-family: "Outfit", sans-serif;
        }
        .employees-organization-page *,
        .employees-organization-page *::before,
        .employees-organization-page *::after {
            min-width: 0;
            box-sizing: border-box;
        }
        .employees-organization-page button,
        .employees-organization-page input,
        .employees-organization-page select,
        .employees-organization-page textarea {
            font: inherit;
        }
        .employees-organization-page button {
            -webkit-tap-highlight-color: transparent;
        }
        .employees-organization-page i[data-lucide],
        .employees-organization-page svg {
            width: 16px;
            height: 16px;
            stroke-width: 2;
            flex: 0 0 auto;
        }
        .employees-organization-page .org-hero {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
        }
        .employees-organization-page .org-hero-copy {
            display: flex;
            align-items: flex-start;
            gap: .875rem;
            max-width: 52rem;
        }
        .employees-organization-page .org-hero-icon {
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-purple);
            background: var(--ems-purple-soft);
            flex: 0 0 auto;
        }
        .employees-organization-page .org-hero-icon svg {
            width: 20px;
            height: 20px;
        }
        .employees-organization-page .org-hero-text {
            display: grid;
            gap: .3rem;
        }
        .employees-organization-page .org-title {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: clamp(1.25rem, 2vw, 1.55rem);
            font-weight: 600;
            line-height: 1.2;
            letter-spacing: -.02em;
        }
        .employees-organization-page .org-subtitle {
            margin: 0;
            max-width: 48rem;
            color: var(--ems-muted);
            font-size: .79rem;
            font-weight: 500;
            line-height: 1.5;
        }
        .employees-organization-page .org-hero-actions {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .5rem;
            flex-wrap: wrap;
        }
        .employees-organization-page .org-btn {
            min-height: 36px;
            padding: 0 .75rem;
            border: 1px solid var(--ems-border-control);
            border-radius: 6px;
            background: var(--ems-control-bg);
            color: var(--ems-text-control);
            font-size: .78rem;
            font-weight: 500;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .42rem;
            cursor: pointer;
            transition: border-color .15s ease, background .15s ease, color .15s ease, box-shadow .15s ease;
        }
        .employees-organization-page .org-btn:hover {
            border-color: var(--ems-border-control-hover);
            background: var(--ems-control-hover-bg);
            color: var(--ems-text-deep);
        }
        .employees-organization-page .org-btn:focus-visible,
        .employees-organization-page .org-tab:focus-visible,
        .employees-organization-page .org-unit-row:focus-visible,
        .employees-organization-page .org-chart-card:focus-visible {
            outline: 0;
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
        }
        .employees-organization-page .org-btn-primary {
            border-color: var(--ems-primary);
            background: var(--ems-primary-gradient);
            color: var(--ems-surface);
        }
        .employees-organization-page .org-btn-primary:hover {
            border-color: var(--ems-primary-dark);
            background: var(--ems-primary-gradient);
            color: var(--ems-surface);
        }
        .employees-organization-page .org-btn-danger {
            border-color: var(--ems-red);
            color: var(--ems-red);
            background: var(--ems-red-soft);
        }
        .employees-organization-page .org-btn-icon {
            width: 36px;
            padding: 0;
        }
        .employees-organization-page .org-kpis {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: .75rem;
        }
        .employees-organization-page .org-kpi {
            min-height: 5.4rem;
            padding: .8rem .9rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            grid-template-rows: auto auto;
            gap: .42rem .7rem;
            align-items: start;
        }
        .employees-organization-page .org-kpi-copy {
            display: grid;
            gap: .35rem;
        }
        .employees-organization-page .org-kpi-label {
            color: var(--ems-muted);
            font-size: .67rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
            line-height: 1.2;
        }
        .employees-organization-page .org-kpi-value {
            color: var(--ems-text-deep);
            font-size: 1.42rem;
            font-weight: 600;
            line-height: 1;
            letter-spacing: -.03em;
        }
        .employees-organization-page .org-kpi-note {
            grid-column: 1 / -1;
            color: var(--ems-muted);
            font-size: .7rem;
            font-weight: 500;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .employees-organization-page .org-kpi-icon {
            width: 2.1rem;
            height: 2.1rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
        }
        .employees-organization-page .org-kpi-icon.purple { color: var(--ems-purple); background: var(--ems-purple-soft); }
        .employees-organization-page .org-kpi-icon.blue { color: var(--ems-blue); background: var(--ems-blue-soft); }
        .employees-organization-page .org-kpi-icon.green { color: var(--ems-green); background: var(--ems-green-soft); }
        .employees-organization-page .org-kpi-icon.orange { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .employees-organization-page .org-kpi-icon.cyan { color: var(--ems-cyan); background: var(--ems-cyan-soft); }

        .employees-organization-page .org-health {
            min-height: 3.6rem;
            padding: .72rem .85rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .85rem;
        }
        .employees-organization-page .org-health.is-warning {
            border-color: var(--ems-orange);
            background: var(--ems-warning-soft);
        }
        .employees-organization-page .org-health.is-ready {
            border-color: var(--ems-green);
            background: var(--ems-success-soft);
        }
        .employees-organization-page .org-health-copy {
            display: flex;
            align-items: flex-start;
            gap: .65rem;
        }
        .employees-organization-page .org-health-icon {
            width: 2rem;
            height: 2rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-orange);
            background: var(--ems-surface);
            flex: 0 0 auto;
        }
        .employees-organization-page .org-health.is-ready .org-health-icon {
            color: var(--ems-green);
        }
        .employees-organization-page .org-health strong {
            display: block;
            margin-bottom: .15rem;
            color: var(--ems-text-deep);
            font-size: .8rem;
            font-weight: 600;
        }
        .employees-organization-page .org-health p {
            margin: 0;
            color: var(--ems-muted);
            font-size: .72rem;
            font-weight: 500;
            line-height: 1.45;
        }
        .employees-organization-page .org-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 6px;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }
        .employees-organization-page .org-tab {
            min-height: 34px;
            padding: 0 .75rem;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: var(--ems-muted);
            font-size: .78rem;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            cursor: pointer;
            transition: background .15s ease, color .15s ease;
        }
        .employees-organization-page .org-tab:hover {
            background: var(--ems-control-hover-bg);
            color: var(--ems-text-deep);
        }
        .employees-organization-page .org-tab.is-active {
            background: var(--ems-primary-gradient);
            color: var(--ems-surface);
        }
        .employees-organization-page .org-panel[hidden] {
            display: none !important;
        }
        .employees-organization-page .org-card {
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            overflow: hidden;
        }
        .employees-organization-page .org-card-head {
            min-height: 3.5rem;
            padding: .75rem .85rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
        }
        .employees-organization-page .org-card-title-wrap {
            display: flex;
            align-items: center;
            gap: .6rem;
        }
        .employees-organization-page .org-card-icon {
            width: 2rem;
            height: 2rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-purple);
            background: var(--ems-purple-soft);
            flex: 0 0 auto;
        }
        .employees-organization-page .org-card-title {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: .86rem;
            font-weight: 600;
            line-height: 1.2;
        }
        .employees-organization-page .org-card-subtitle {
            margin: .15rem 0 0;
            color: var(--ems-muted);
            font-size: .69rem;
            font-weight: 500;
            line-height: 1.35;
        }
        .employees-organization-page .org-count-chip,
        .employees-organization-page .org-chip {
            min-height: 23px;
            padding: 0 .48rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 5px;
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            font-size: .67rem;
            font-weight: 600;
            line-height: 1;
            display: inline-flex;
            align-items: center;
            gap: .3rem;
            white-space: nowrap;
        }
        .employees-organization-page .org-chip.is-active {
            color: var(--ems-green);
            border-color: var(--ems-green);
            background: var(--ems-green-soft);
        }
        .employees-organization-page .org-chip.is-inactive {
            color: var(--ems-muted);
            background: var(--ems-slate-soft);
        }
        .employees-organization-page .org-chip.is-warning {
            color: var(--ems-orange);
            border-color: var(--ems-orange);
            background: var(--ems-orange-soft);
        }
        .employees-organization-page .org-structure-workspace {
            display: grid;
            grid-template-columns: minmax(300px, .78fr) minmax(0, 1.42fr);
            gap: .875rem;
            align-items: stretch;
        }
        .employees-organization-page .org-navigator-card,
        .employees-organization-page .org-detail-card {
            min-height: 34rem;
            max-height: 42rem;
            display: flex;
            flex-direction: column;
        }
        .employees-organization-page .org-navigator-tools {
            padding: .75rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: grid;
            gap: .55rem;
        }
        .employees-organization-page .org-search-wrap {
            position: relative;
        }
        .employees-organization-page .org-search-wrap > svg,
        .employees-organization-page .org-search-wrap > i[data-lucide] {
            position: absolute;
            left: .68rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ems-muted);
            pointer-events: none;
        }
        .employees-organization-page .org-search,
        .employees-organization-page .org-select,
        .employees-organization-page .org-input,
        .employees-organization-page .org-textarea {
            width: 100%;
            min-height: 36px;
            border: 1px solid var(--ems-border-control);
            border-radius: 6px;
            background: var(--ems-control-bg);
            color: var(--ems-text-control);
            font-size: .76rem;
            font-weight: 500;
            outline: 0;
            transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
        }
        .employees-organization-page .org-search,
        .employees-organization-page .org-input,
        .employees-organization-page .org-textarea {
            padding: .5rem .68rem;
        }
        .employees-organization-page .org-search {
            padding-left: 2.1rem;
        }
        .employees-organization-page .org-select {
            padding: 0 .6rem;
        }
        .employees-organization-page .org-textarea {
            min-height: 5.5rem;
            resize: vertical;
            line-height: 1.45;
        }
        .employees-organization-page .org-search:focus,
        .employees-organization-page .org-select:focus,
        .employees-organization-page .org-input:focus,
        .employees-organization-page .org-textarea:focus {
            border-color: var(--ems-border-focus);
            box-shadow: var(--ems-shadow-focus);
            background: var(--ems-surface);
        }
        .employees-organization-page .org-filter-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .45rem;
        }
        .employees-organization-page .org-unit-list {
            flex: 1;
            min-height: 0;
            padding: .65rem;
            display: grid;
            align-content: start;
            gap: .42rem;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
            overscroll-behavior: contain;
        }
        .employees-organization-page .org-unit-list::-webkit-scrollbar,
        .employees-organization-page .org-detail-scroll::-webkit-scrollbar,
        .employees-organization-page .org-chart-stage::-webkit-scrollbar,
        .employees-organization-page .org-report-table-wrap::-webkit-scrollbar {
            width: 5px;
            height: 5px;
        }
        .employees-organization-page .org-unit-list::-webkit-scrollbar-track,
        .employees-organization-page .org-detail-scroll::-webkit-scrollbar-track,
        .employees-organization-page .org-chart-stage::-webkit-scrollbar-track,
        .employees-organization-page .org-report-table-wrap::-webkit-scrollbar-track {
            background: transparent;
        }
        .employees-organization-page .org-unit-list::-webkit-scrollbar-thumb,
        .employees-organization-page .org-detail-scroll::-webkit-scrollbar-thumb,
        .employees-organization-page .org-chart-stage::-webkit-scrollbar-thumb,
        .employees-organization-page .org-report-table-wrap::-webkit-scrollbar-thumb {
            border-radius: 8px;
            background: var(--ems-border-control-hover);
        }
        .employees-organization-page .org-unit-row {
            width: 100%;
            padding: .68rem .7rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            color: var(--ems-text-deep);
            text-align: left;
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            gap: .62rem;
            align-items: center;
            cursor: pointer;
            transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
        }
        .employees-organization-page .org-unit-row:hover,
        .employees-organization-page .org-unit-row.is-active {
            border-color: var(--ems-border-focus);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }
        .employees-organization-page .org-unit-row.depth-1 { margin-left: .7rem; width: calc(100% - .7rem); }
        .employees-organization-page .org-unit-row.depth-2 { margin-left: 1.4rem; width: calc(100% - 1.4rem); }
        .employees-organization-page .org-unit-row.depth-3 { margin-left: 2.1rem; width: calc(100% - 2.1rem); }
        .employees-organization-page .org-unit-row.depth-4,
        .employees-organization-page .org-unit-row.depth-5,
        .employees-organization-page .org-unit-row.depth-6,
        .employees-organization-page .org-unit-row.depth-7,
        .employees-organization-page .org-unit-row.depth-8 { margin-left: 2.8rem; width: calc(100% - 2.8rem); }
        .employees-organization-page .org-unit-icon,
        .employees-organization-page .org-detail-icon,
        .employees-organization-page .org-chart-icon {
            width: 2rem;
            height: 2rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            flex: 0 0 auto;
            color: var(--ems-purple);
            background: var(--ems-purple-soft);
        }
        .employees-organization-page .org-unit-icon.is-company,
        .employees-organization-page .org-detail-icon.is-company,
        .employees-organization-page .org-chart-icon.is-company { color: var(--ems-purple); background: var(--ems-purple-soft); }
        .employees-organization-page .org-unit-icon.is-business_unit,
        .employees-organization-page .org-detail-icon.is-business_unit,
        .employees-organization-page .org-chart-icon.is-business_unit { color: var(--ems-blue); background: var(--ems-blue-soft); }
        .employees-organization-page .org-unit-icon.is-division,
        .employees-organization-page .org-detail-icon.is-division,
        .employees-organization-page .org-chart-icon.is-division { color: var(--ems-cyan); background: var(--ems-cyan-soft); }
        .employees-organization-page .org-unit-icon.is-department,
        .employees-organization-page .org-detail-icon.is-department,
        .employees-organization-page .org-chart-icon.is-department { color: var(--ems-green); background: var(--ems-green-soft); }
        .employees-organization-page .org-unit-icon.is-team,
        .employees-organization-page .org-detail-icon.is-team,
        .employees-organization-page .org-chart-icon.is-team { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .employees-organization-page .org-unit-icon.is-custom,
        .employees-organization-page .org-detail-icon.is-custom,
        .employees-organization-page .org-chart-icon.is-custom { color: var(--ems-muted); background: var(--ems-slate-soft); }
        .employees-organization-page .org-unit-main {
            display: grid;
            gap: .16rem;
        }
        .employees-organization-page .org-unit-name {
            color: var(--ems-text-deep);
            font-size: .79rem;
            font-weight: 600;
            line-height: 1.25;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .employees-organization-page .org-unit-meta {
            color: var(--ems-muted);
            font-size: .67rem;
            font-weight: 500;
            line-height: 1.35;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .employees-organization-page .org-unit-side {
            display: grid;
            justify-items: end;
            gap: .28rem;
        }
        .employees-organization-page .org-people-count {
            color: var(--ems-muted);
            font-size: .65rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: .25rem;
        }
        .employees-organization-page .org-detail-scroll {
            flex: 1;
            min-height: 0;
            padding: .85rem;
            display: grid;
            align-content: start;
            gap: .75rem;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }
        .employees-organization-page .org-detail-profile {
            padding: .85rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: flex;
            align-items: flex-start;
            gap: .75rem;
        }
        .employees-organization-page .org-detail-icon {
            width: 2.65rem;
            height: 2.65rem;
        }
        .employees-organization-page .org-detail-icon svg {
            width: 19px;
            height: 19px;
        }
        .employees-organization-page .org-detail-main {
            flex: 1;
            display: grid;
            gap: .22rem;
        }
        .employees-organization-page .org-detail-main h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 1rem;
            font-weight: 600;
            line-height: 1.25;
        }
        .employees-organization-page .org-detail-main p {
            margin: 0;
            color: var(--ems-muted);
            font-size: .72rem;
            font-weight: 500;
            line-height: 1.4;
        }
        .employees-organization-page .org-detail-actions {
            display: flex;
            gap: .4rem;
            flex-wrap: wrap;
        }
        .employees-organization-page .org-metric-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .5rem;
        }
        .employees-organization-page .org-metric {
            min-height: 4.35rem;
            padding: .62rem .68rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface);
            display: grid;
            align-content: start;
            gap: .28rem;
        }
        .employees-organization-page .org-metric span {
            color: var(--ems-muted);
            font-size: .63rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .employees-organization-page .org-metric strong {
            color: var(--ems-text-deep);
            font-size: .77rem;
            font-weight: 600;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }
        .employees-organization-page .org-detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .65rem;
        }
        .employees-organization-page .org-info-panel {
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface);
            overflow: hidden;
        }
        .employees-organization-page .org-inline-note {
            display: flex;
            align-items: flex-start;
            gap: .5rem;
            padding: .65rem .75rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-2, var(--ems-surface));
            color: var(--ems-text);
            font-size: .72rem;
            line-height: 1.45;
        }
        .employees-organization-page .org-inline-note i {
            width: .95rem;
            height: .95rem;
            flex: 0 0 auto;
            margin-top: .1rem;
            color: var(--ems-muted);
        }
        .employees-organization-page .org-inline-note.is-warning {
            border-color: color-mix(in srgb, var(--ems-warning, #c47d1a) 35%, var(--ems-border-light));
            background: color-mix(in srgb, var(--ems-warning, #c47d1a) 10%, var(--ems-surface));
        }
        .employees-organization-page .org-inline-note.is-warning i {
            color: var(--ems-warning, #c47d1a);
        }
        .employees-organization-page .org-detail-actions .org-btn:disabled {
            opacity: .55;
            cursor: not-allowed;
        }
        .employees-organization-page .org-info-head {
            min-height: 2.8rem;
            padding: .62rem .7rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .5rem;
        }
        .employees-organization-page .org-info-head h4 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: .76rem;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: .38rem;
        }
        .employees-organization-page .org-info-body {
            padding: .7rem;
            display: grid;
            gap: .55rem;
        }
        .employees-organization-page .org-info-row {
            display: grid;
            grid-template-columns: minmax(7rem, .75fr) minmax(0, 1.25fr);
            gap: .65rem;
            align-items: start;
        }
        .employees-organization-page .org-info-row span {
            color: var(--ems-muted);
            font-size: .68rem;
            font-weight: 500;
        }
        .employees-organization-page .org-info-row strong {
            color: var(--ems-text-deep);
            font-size: .7rem;
            font-weight: 600;
            text-align: right;
            overflow-wrap: anywhere;
        }
        .employees-organization-page .org-description {
            margin: 0;
            color: var(--ems-muted);
            font-size: .72rem;
            font-weight: 500;
            line-height: 1.55;
        }
        .employees-organization-page .org-empty {
            min-height: 12rem;
            padding: 1.25rem;
            display: grid;
            place-items: center;
            text-align: center;
            color: var(--ems-muted);
            font-size: .75rem;
            font-weight: 500;
            line-height: 1.5;
        }
        .employees-organization-page .org-empty-compact {
            min-height: 5rem;
        }
        .employees-organization-page .org-empty-inner {
            max-width: 24rem;
            display: grid;
            justify-items: center;
            gap: .55rem;
        }
        .employees-organization-page .org-empty-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-purple);
            background: var(--ems-purple-soft);
        }

        .employees-organization-page .org-chart-card-shell,
        .employees-organization-page .org-report-card-shell {
            min-height: 34rem;
            max-height: 44rem;
            display: flex;
            flex-direction: column;
        }
        .employees-organization-page .org-toolbar {
            padding: .7rem .8rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: grid;
            grid-template-columns: minmax(220px, 1fr) minmax(145px, .35fr) minmax(145px, .35fr) auto;
            gap: .5rem;
            align-items: center;
        }
        .employees-organization-page .org-toolbar-actions {
            display: flex;
            gap: .4rem;
            justify-content: flex-end;
        }
        .employees-organization-page .org-position-list { display: grid; gap: .42rem; }
        .employees-organization-page .org-position-row {
            display: grid;
            grid-template-columns: minmax(0, 1.7fr) repeat(3, minmax(4.4rem, .55fr));
            gap: .55rem;
            align-items: center;
            min-height: 2.8rem;
            padding: .48rem .55rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 6px;
            background: var(--ems-surface-soft);
        }
        .employees-organization-page .org-position-main { display: grid; gap: .12rem; }
        .employees-organization-page .org-position-main strong { color: var(--ems-text-deep); font-size: .72rem; font-weight: 600; }
        .employees-organization-page .org-position-main span,
        .employees-organization-page .org-position-stat span { color: var(--ems-muted); font-size: .61rem; font-weight: 500; }
        .employees-organization-page .org-position-stat { display: grid; gap: .1rem; text-align: right; }
        .employees-organization-page .org-position-stat strong { color: var(--ems-text-deep); font-size: .72rem; font-weight: 600; }
        .employees-organization-page .org-chart-canvas { transform-origin: top center; transition: transform .16s ease; }
        .employees-organization-page .org-chart-canvas[data-scale="65"] { transform: scale(.65); }
        .employees-organization-page .org-chart-canvas[data-scale="70"] { transform: scale(.70); }
        .employees-organization-page .org-chart-canvas[data-scale="80"] { transform: scale(.80); }
        .employees-organization-page .org-chart-canvas[data-scale="90"] { transform: scale(.90); }
        .employees-organization-page .org-chart-canvas[data-scale="100"] { transform: scale(1); }
        .employees-organization-page .org-chart-canvas[data-scale="110"] { transform: scale(1.10); }
        .employees-organization-page .org-chart-canvas[data-scale="120"] { transform: scale(1.20); }
        .employees-organization-page .org-chart-canvas[data-scale="130"] { transform: scale(1.30); }
        .employees-organization-page .org-chart-canvas[data-scale="135"] { transform: scale(1.35); }
        .employees-organization-page .org-chart-workspace {
            flex: 1;
            min-height: 0;
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            transition: grid-template-columns .16s ease;
        }
        .employees-organization-page .org-chart-workspace.is-inspector-open {
            grid-template-columns: minmax(0, 1fr) 300px;
        }
        .employees-organization-page .org-chart-stage {
            min-height: 0; padding: 1rem; overflow: auto; scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent; background: var(--ems-surface-soft);
        }
        .employees-organization-page .org-chart-canvas {
            min-width: max-content; padding: .35rem 1rem 1.25rem; display: flex; justify-content: center;
        }
        .employees-organization-page .org-tree,
        .employees-organization-page .org-tree ul {
            margin: 0; padding: 1.2rem 0 0; display: flex; justify-content: center; position: relative;
        }
        .employees-organization-page .org-tree { padding-top: 0; }
        .employees-organization-page .org-tree li { list-style: none; position: relative; padding: 1.2rem .42rem 0; text-align: center; }
        .employees-organization-page .org-tree > li { padding-top: 0; }
        .employees-organization-page .org-tree li::before,
        .employees-organization-page .org-tree li::after {
            content: ''; position: absolute; top: 0; right: 50%; width: 50%; height: 1.2rem;
            border-top: 1px solid var(--ems-border-control-hover);
        }
        .employees-organization-page .org-tree li::after { right: auto; left: 50%; border-left: 1px solid var(--ems-border-control-hover); }
        .employees-organization-page .org-tree li:only-child::before,
        .employees-organization-page .org-tree li:only-child::after,
        .employees-organization-page .org-tree > li::before,
        .employees-organization-page .org-tree > li::after { display: none; }
        .employees-organization-page .org-tree li:first-child::before,
        .employees-organization-page .org-tree li:last-child::after { border: 0; }
        .employees-organization-page .org-tree li:last-child::before { border-right: 1px solid var(--ems-border-control-hover); border-radius: 0 6px 0 0; }
        .employees-organization-page .org-tree li:first-child::after { border-radius: 6px 0 0 0; }
        .employees-organization-page .org-tree ul::before {
            content: ''; position: absolute; top: 0; left: 50%; height: 1.2rem; border-left: 1px solid var(--ems-border-control-hover);
        }
        .employees-organization-page .org-tree ul[hidden] { display: none !important; }
        .employees-organization-page .org-chart-node-shell { position: relative; display: inline-grid; justify-items: center; gap: .38rem; }
        .employees-organization-page .org-chart-card {
            width: 210px; min-height: 92px; padding: .68rem .72rem; border: 1px solid var(--ems-border-light);
            border-radius: 8px; background: var(--ems-surface); color: var(--ems-text-deep); display: grid;
            grid-template-columns: auto minmax(0, 1fr); gap: .58rem; align-items: start; text-align: left; cursor: pointer;
            box-shadow: var(--ems-shadow-card); transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
        }
        .employees-organization-page .org-chart-card:hover,
        .employees-organization-page .org-chart-card.is-selected { border-color: var(--ems-border-focus); box-shadow: var(--ems-shadow-card-hover); }
        .employees-organization-page .org-chart-copy { display: grid; gap: .16rem; }
        .employees-organization-page .org-chart-copy strong { color: var(--ems-text-deep); font-size: .76rem; font-weight: 600; line-height: 1.25; }
        .employees-organization-page .org-chart-copy span { color: var(--ems-muted); font-size: .63rem; font-weight: 500; line-height: 1.32; }
        .employees-organization-page .org-chart-meta {
            grid-column: 1 / -1; display: flex; align-items: center; justify-content: space-between; gap: .45rem;
            padding-top: .35rem; border-top: 1px solid var(--ems-border-light);
        }
        .employees-organization-page .org-chart-toggle {
            min-height: 26px; padding: 0 .48rem; border: 1px solid var(--ems-border-light); border-radius: 6px;
            background: var(--ems-surface-soft); color: var(--ems-muted); display: inline-flex; align-items: center; justify-content: center;
            gap: .25rem; font-size: .61rem; font-weight: 600; cursor: pointer;
        }
        .employees-organization-page .org-chart-virtual {
            width: 230px; min-height: 82px; padding: .72rem .78rem; border: 1px dashed var(--ems-border-focus); border-radius: 8px;
            background: var(--ems-purple-soft); display: grid; gap: .18rem; align-content: center; text-align: center;
        }
        .employees-organization-page .org-chart-virtual strong { color: var(--ems-text-deep); font-size: .8rem; font-weight: 600; }
        .employees-organization-page .org-chart-virtual span { color: var(--ems-muted); font-size: .63rem; font-weight: 500; line-height: 1.35; }
        .employees-organization-page .org-chart-inspector {
            min-height: 0; border-left: 1px solid var(--ems-border-light); background: var(--ems-surface); display: flex; flex-direction: column;
        }
        .employees-organization-page .org-chart-inspector[hidden] {
            display: none !important;
        }
        .employees-organization-page .org-chart-inspector-head {
            padding: .75rem .8rem; border-bottom: 1px solid var(--ems-border-light); display: flex; align-items: center; justify-content: space-between; gap: .5rem;
        }
        .employees-organization-page .org-chart-inspector-head h4 { margin: 0; color: var(--ems-text-deep); font-size: .76rem; font-weight: 600; }
        .employees-organization-page .org-chart-inspector-controls {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .4rem;
        }
        .employees-organization-page .org-chart-inspector-body {
            flex: 1; min-height: 0; overflow: auto; padding: .8rem; display: grid; align-content: start; gap: .7rem;
        }
        .employees-organization-page .org-chart-inspector-unit { display: grid; grid-template-columns: auto minmax(0, 1fr); gap: .58rem; align-items: center; }
        .employees-organization-page .org-chart-inspector-unit strong { display: block; color: var(--ems-text-deep); font-size: .85rem; font-weight: 600; }
        .employees-organization-page .org-chart-inspector-unit span { display: block; margin-top: .1rem; color: var(--ems-muted); font-size: .64rem; font-weight: 500; }
        .employees-organization-page .org-chart-inspector-actions { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .45rem; }

        .employees-organization-page .org-report-head-tools {
            width: min(28rem, 100%);
            display: grid;
            grid-template-columns: minmax(180px, 1fr) minmax(140px, .55fr);
            gap: .45rem;
        }
        .employees-organization-page .org-report-summary {
            padding: .75rem .8rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .5rem;
        }
        .employees-organization-page .org-report-stat {
            padding: .58rem .65rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: grid;
            gap: .18rem;
        }
        .employees-organization-page .org-report-stat span {
            color: var(--ems-muted);
            font-size: .63rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .employees-organization-page .org-report-stat strong {
            color: var(--ems-text-deep);
            font-size: 1rem;
            font-weight: 600;
        }
        .employees-organization-page .org-report-note {
            margin: 0;
            padding: .65rem .8rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-purple-soft);
            color: var(--ems-muted);
            font-size: .7rem;
            font-weight: 500;
            line-height: 1.5;
        }
        .employees-organization-page .org-report-table-wrap {
            flex: 1;
            min-height: 0;
            overflow: auto;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }
        .employees-organization-page .org-report-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            min-width: 720px;
        }
        .employees-organization-page .org-report-table th,
        .employees-organization-page .org-report-table td {
            padding: .68rem .75rem;
            border-bottom: 1px solid var(--ems-border-light);
            text-align: left;
            vertical-align: middle;
        }
        .employees-organization-page .org-report-table th {
            position: sticky;
            top: 0;
            z-index: 1;
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            font-size: .65rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .04em;
        }
        .employees-organization-page .org-report-table td {
            color: var(--ems-text);
            font-size: .72rem;
            font-weight: 500;
        }
        .employees-organization-page .org-report-unit {
            display: grid;
            gap: .12rem;
        }
        .employees-organization-page .org-report-unit strong {
            color: var(--ems-text-deep);
            font-size: .75rem;
            font-weight: 600;
        }
        .employees-organization-page .org-report-unit span {
            color: var(--ems-muted);
            font-size: .65rem;
        }

        .employees-organization-page .org-drawer-backdrop,
        .employees-organization-page .org-modal-backdrop {
            position: fixed;
            inset: 0;
            z-index: calc(var(--ems-drawer-z) - 1);
            background: var(--ems-backdrop-bg);
        }
        .employees-organization-page .org-drawer-backdrop[hidden],
        .employees-organization-page .org-modal-backdrop[hidden] {
            display: none !important;
        }
        .employees-organization-page .org-drawer {
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            z-index: var(--ems-drawer-z);
            width: min(440px, 100vw);
            height: 100dvh;
            max-height: 100dvh;
            overflow: hidden;
            border-left: 1px solid var(--ems-border-card);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-sidebar-mobile);
            display: flex;
            flex-direction: column;
        }
        .employees-organization-page .org-drawer[hidden] {
            display: none !important;
        }
        .employees-organization-page .org-drawer-head {
            min-height: 4rem;
            padding: .8rem .9rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
            flex: 0 0 auto;
        }
        .employees-organization-page .org-drawer-title-wrap {
            display: flex;
            align-items: flex-start;
            gap: .62rem;
        }
        .employees-organization-page .org-drawer-title-icon {
            width: 2.2rem;
            height: 2.2rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-purple);
            background: var(--ems-purple-soft);
            flex: 0 0 auto;
        }
        .employees-organization-page .org-drawer-head h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: .93rem;
            font-weight: 600;
            line-height: 1.3;
        }
        .employees-organization-page .org-drawer-head p {
            margin: .15rem 0 0;
            color: var(--ems-muted);
            font-size: .68rem;
            font-weight: 500;
            line-height: 1.4;
        }
        .employees-organization-page .org-drawer-steps {
            padding: .55rem .9rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface);
            display: flex;
            align-items: center;
            gap: .35rem;
            overflow-x: auto;
            overflow-y: hidden;
            flex: 0 0 auto;
            scrollbar-width: none;
        }
        .employees-organization-page .org-drawer-steps::-webkit-scrollbar { display: none; }
        .employees-organization-page .org-drawer-step {
            min-width: max-content;
            border: 1px solid var(--ems-border-control);
            border-radius: 6px;
            background: var(--ems-surface);
            color: var(--ems-muted);
            padding: .42rem .58rem;
            font: inherit;
            font-size: .64rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            cursor: pointer;
        }
        .employees-organization-page .org-drawer-step:hover {
            border-color: var(--ems-border-control-hover);
            color: var(--ems-text);
        }
        .employees-organization-page .org-drawer-step.is-active {
            border-color: var(--ems-purple);
            background: var(--ems-purple-soft);
            color: var(--ems-purple);
        }
        .employees-organization-page .org-drawer-step-index {
            width: 1.15rem;
            height: 1.15rem;
            border-radius: 5px;
            display: grid;
            place-items: center;
            background: var(--ems-surface-soft);
            color: currentColor;
            font-size: .58rem;
        }
        .employees-organization-page .org-drawer-step.is-active .org-drawer-step-index {
            background: var(--ems-surface);
        }
        .employees-organization-page .org-drawer-form {
            flex: 1 1 0;
            min-height: 0;
            max-height: 100%;
            overflow-x: hidden;
            overflow-y: auto;
            overscroll-behavior: contain;
            scrollbar-gutter: stable;
            -webkit-overflow-scrolling: touch;
            padding: .85rem .9rem 1rem;
            display: grid;
            align-content: start;
            gap: .75rem;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control-hover) transparent;
        }
        .employees-organization-page .org-drawer-form::-webkit-scrollbar {
            width: .42rem;
        }
        .employees-organization-page .org-drawer-form::-webkit-scrollbar-track {
            background: transparent;
        }
        .employees-organization-page .org-drawer-form::-webkit-scrollbar-thumb {
            border-radius: 5px;
            background: var(--ems-border-control-hover);
        }
        .employees-organization-page .org-form-section {
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface);
            overflow: hidden;
        }
        .employees-organization-page .org-form-section[hidden] {
            display: none !important;
        }
        .employees-organization-page .org-form-section-head {
            padding: .62rem .7rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface-soft);
        }
        .employees-organization-page .org-form-section-head h4 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: .74rem;
            font-weight: 600;
        }
        .employees-organization-page .org-form-section-head p {
            margin: .14rem 0 0;
            color: var(--ems-muted);
            font-size: .65rem;
            font-weight: 500;
            line-height: 1.4;
        }
        .employees-organization-page .org-form-fields {
            padding: .7rem;
            display: grid;
            gap: .65rem;
        }
        .employees-organization-page .org-form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .6rem;
        }
        .employees-organization-page .org-field {
            display: grid;
            gap: .32rem;
        }
        .employees-organization-page .org-field > span {
            color: var(--ems-muted);
            font-size: .66rem;
            font-weight: 600;
        }
        .employees-organization-page .org-field small {
            color: var(--ems-muted);
            font-size: .61rem;
            font-weight: 500;
            line-height: 1.35;
        }
        .employees-organization-page .org-drawer-footer {
            padding: .75rem .9rem;
            border-top: 1px solid var(--ems-border-light);
            background: var(--ems-surface);
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: .5rem;
            flex: 0 0 auto;
        }
        .employees-organization-page .org-modal {
            position: fixed;
            top: 50%;
            left: 50%;
            z-index: var(--ems-drawer-z);
            width: min(430px, calc(100vw - 2rem));
            transform: translate(-50%, -50%);
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card-hover);
            overflow: hidden;
        }
        .employees-organization-page .org-modal[hidden] {
            display: none !important;
        }
        .employees-organization-page .org-modal-head {
            padding: .8rem .85rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: flex;
            align-items: flex-start;
            gap: .62rem;
        }
        .employees-organization-page .org-modal-head-icon {
            width: 2.15rem;
            height: 2.15rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-orange);
            background: var(--ems-orange-soft);
            flex: 0 0 auto;
        }
        .employees-organization-page .org-modal-head h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: .86rem;
            font-weight: 600;
        }
        .employees-organization-page .org-modal-head p {
            margin: .16rem 0 0;
            color: var(--ems-muted);
            font-size: .69rem;
            font-weight: 500;
            line-height: 1.45;
        }
        .employees-organization-page .org-modal-body {
            padding: .8rem .85rem;
        }
        .employees-organization-page .org-modal-actions {
            padding: .7rem .85rem;
            border-top: 1px solid var(--ems-border-light);
            display: flex;
            justify-content: flex-end;
            gap: .5rem;
        }
        .employees-organization-page .org-toast {
            position: fixed;
            right: 1rem;
            bottom: 1rem;
            z-index: var(--ems-toast-z);
            max-width: min(26rem, calc(100vw - 2rem));
            padding: .72rem .8rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            color: var(--ems-text-deep);
            box-shadow: var(--ems-shadow-card-hover);
            font-size: .73rem;
            font-weight: 500;
            line-height: 1.45;
            opacity: 0;
            visibility: hidden;
            transform: translateY(.5rem);
            transition: opacity .16s ease, transform .16s ease, visibility .16s ease;
        }
        .employees-organization-page .org-toast.is-visible {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .employees-organization-page .org-toast.is-error {
            color: var(--ems-red);
            border-color: var(--ems-red);
            background: var(--ems-red-soft);
        }
        .employees-organization-page .org-loading {
            position: relative;
            overflow: hidden;
        }
        .employees-organization-page .org-loading::after {
            content: "";
            position: absolute;
            inset: 0;
            background: var(--ems-surface-soft);
            opacity: .55;
            pointer-events: none;
        }
        @media (max-width: 1180px) {
            .employees-organization-page .org-kpis { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .employees-organization-page .org-position-row { grid-template-columns: minmax(0, 1fr) repeat(3, minmax(3.7rem, .45fr)); }
            .employees-organization-page .org-chart-workspace,
            .employees-organization-page .org-chart-workspace.is-inspector-open { grid-template-columns: 1fr; }
            .employees-organization-page .org-chart-inspector { border-left: 0; border-top: 1px solid var(--ems-border-light); max-height: 19rem; }
            .employees-organization-page .org-structure-workspace { grid-template-columns: minmax(280px, .9fr) minmax(0, 1.1fr); }
            .employees-organization-page .org-metric-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 920px) {
            .employees-organization-page .org-kpis { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .employees-organization-page .org-structure-workspace { grid-template-columns: 1fr; }
            .employees-organization-page .org-navigator-card,
            .employees-organization-page .org-detail-card { min-height: 28rem; max-height: none; }
            .employees-organization-page .org-unit-list { max-height: 27rem; }
            .employees-organization-page .org-detail-grid { grid-template-columns: 1fr; }
            .employees-organization-page .org-toolbar { grid-template-columns: 1fr 1fr; }
            .employees-organization-page .org-toolbar-actions { grid-column: 1 / -1; justify-content: flex-start; }
        }
        @media (max-width: 680px) {
            .employees-organization-page { gap: .8rem; }
            .employees-organization-page .org-hero { flex-direction: column; }
            .employees-organization-page .org-hero-actions { width: 100%; justify-content: flex-start; }
            .employees-organization-page .org-kpis { grid-template-columns: 1fr; }
            .employees-organization-page .org-health { align-items: flex-start; flex-direction: column; }
            .employees-organization-page .org-tabs { display: grid; grid-template-columns: 1fr; }
            .employees-organization-page .org-filter-grid,
            .employees-organization-page .org-form-grid,
            .employees-organization-page .org-metric-grid,
            .employees-organization-page .org-report-summary { grid-template-columns: 1fr; }
            .employees-organization-page .org-toolbar { grid-template-columns: 1fr; }
            .employees-organization-page .org-toolbar-actions { grid-column: auto; }
            .employees-organization-page .org-detail-profile { flex-wrap: wrap; }
            .employees-organization-page .org-detail-actions { width: 100%; }
            .employees-organization-page .org-info-row { grid-template-columns: 1fr; gap: .15rem; }
            .employees-organization-page .org-info-row strong { text-align: left; }
            .employees-organization-page .org-unit-row.depth-1,
            .employees-organization-page .org-unit-row.depth-2,
            .employees-organization-page .org-unit-row.depth-3,
            .employees-organization-page .org-unit-row.depth-4,
            .employees-organization-page .org-unit-row.depth-5,
            .employees-organization-page .org-unit-row.depth-6,
            .employees-organization-page .org-unit-row.depth-7,
            .employees-organization-page .org-unit-row.depth-8 { margin-left: .55rem; width: calc(100% - .55rem); }
        }
    </style>

    <header class="org-hero">
        <div class="org-hero-copy">
            <span class="org-hero-icon"><i data-lucide="network"></i></span>
            <div class="org-hero-text">
                <h2 class="org-title">Organization</h2>
                <p class="org-subtitle">
                    Build the company hierarchy, place organization heads, and keep structure changes controlled from one workspace.
                </p>
            </div>
        </div>
        <div class="org-hero-actions">
            <button type="button" class="org-btn" id="orgSyncBtn" title="Preview department-to-organization mappings (writes require explicit confirm)">
                <i data-lucide="search"></i><span>Review master sync</span>
            </button>
            <button type="button" class="org-btn org-btn-primary" id="orgAddRootBtn">
                <i data-lucide="plus"></i><span>Add organization unit</span>
            </button>
        </div>
    </header>

    <section class="org-kpis" aria-label="Organization summary">
        <article class="org-kpi">
            <div class="org-kpi-copy">
                <span class="org-kpi-label">Organization Units</span>
                <strong class="org-kpi-value" data-org-kpi="total"><?= (int) ($counts['org_units'] ?? 0); ?></strong>
            </div>
            <span class="org-kpi-icon purple"><i data-lucide="blocks"></i></span>
            <span class="org-kpi-note">All structural units in the current brand</span>
        </article>
        <article class="org-kpi">
            <div class="org-kpi-copy">
                <span class="org-kpi-label">Active Units</span>
                <strong class="org-kpi-value" data-org-kpi="active"><?= (int) ($counts['org_units_active'] ?? 0); ?></strong>
            </div>
            <span class="org-kpi-icon green"><i data-lucide="badge-check"></i></span>
            <span class="org-kpi-note">Available for current organization use</span>
        </article>
        <article class="org-kpi">
            <div class="org-kpi-copy">
                <span class="org-kpi-label">Mapped People</span>
                <strong class="org-kpi-value" data-org-kpi="people">—</strong>
            </div>
            <span class="org-kpi-icon blue"><i data-lucide="users"></i></span>
            <span class="org-kpi-note">People counted through mapped department units</span>
        </article>
        <article class="org-kpi">
            <div class="org-kpi-copy">
                <span class="org-kpi-label">Active Top-Level Units</span>
                <strong class="org-kpi-value" data-org-kpi="roots">—</strong>
            </div>
            <span class="org-kpi-icon cyan"><i data-lucide="git-fork"></i></span>
            <span class="org-kpi-note">Active roots currently anchoring the hierarchy</span>
        </article>
        <article class="org-kpi">
            <div class="org-kpi-copy">
                <span class="org-kpi-label">Unmapped Masters</span>
                <strong class="org-kpi-value" data-org-kpi="unmapped"><?= (int) ($bootstrap['unmapped_count'] ?? 0); ?></strong>
            </div>
            <span class="org-kpi-icon orange"><i data-lucide="circle-alert"></i></span>
            <span class="org-kpi-note" data-org-bootstrap-note>
                <?= (int) ($bootstrap['mapped_count'] ?? 0); ?> of <?= (int) ($bootstrap['department_count'] ?? 0); ?> departments mapped
            </span>
        </article>
    </section>

    <section class="org-health" id="orgHealth" aria-live="polite">
        <div class="org-health-copy">
            <span class="org-health-icon"><i data-lucide="waypoints"></i></span>
            <div>
                <strong id="orgHealthTitle">Checking organization structure…</strong>
                <p id="orgHealthText">The hierarchy health check will appear after organization data loads.</p>
            </div>
        </div>
        <button type="button" class="org-btn" id="orgHealthAction" hidden>
            <i data-lucide="plus"></i><span>Create company root</span>
        </button>
    </section>

    <nav class="org-tabs" aria-label="Organization workspace" role="tablist">
        <button type="button" class="org-tab is-active" data-org-tab="structure" role="tab" aria-selected="true">
            <i data-lucide="list-tree"></i><span>Structure</span>
        </button>
        <button type="button" class="org-tab" data-org-tab="chart" role="tab" aria-selected="false">
            <i data-lucide="network"></i><span>Org Chart</span>
        </button>
        <button type="button" class="org-tab" data-org-tab="reporting" role="tab" aria-selected="false">
            <i data-lucide="user-round-cog"></i><span>Reporting</span>
        </button>
    </nav>

    <section class="org-panel" data-org-panel="structure">
        <div class="org-structure-workspace">
            <aside class="org-card org-navigator-card" aria-label="Organization hierarchy navigator">
                <header class="org-card-head">
                    <div class="org-card-title-wrap">
                        <span class="org-card-icon"><i data-lucide="folder-tree"></i></span>
                        <div>
                            <h3 class="org-card-title">Organization structure</h3>
                            <p class="org-card-subtitle">Select a unit to work with its structure and leadership.</p>
                        </div>
                    </div>
                    <span class="org-count-chip" id="orgVisibleCount">0 units</span>
                </header>
                <div class="org-navigator-tools">
                    <label class="org-search-wrap">
                        <i data-lucide="search"></i>
                        <input type="search" class="org-search" id="orgSearch" placeholder="Search unit, code, head…" autocomplete="off">
                    </label>
                    <div class="org-filter-grid">
                        <select class="org-select" id="orgFilterType" aria-label="Filter by unit type">
                            <option value="">All types</option>
                            <?php foreach ($unitTypes as $type): ?>
                                <option value="<?= esc($type); ?>"><?= esc($typeLabels[$type] ?? ucwords(str_replace('_', ' ', $type))); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select class="org-select" id="orgFilterBranch" aria-label="Filter by branch">
                            <option value="">All branches</option>
                            <?php foreach ($branches as $branch): ?>
                                <?php if (!is_array($branch)) { continue; } ?>
                                <option value="<?= esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')); ?>"><?= esc($branch['branch_name'] ?? 'Branch'); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <select class="org-select" id="orgFilterStatus" aria-label="Filter by status">
                            <option value="active" selected>Active</option>
                            <option value="planned">Planned</option>
                            <option value="inactive">Inactive / legacy</option>
                            <option value="">All statuses</option>
                        </select>
                    </div>
                </div>
                <div class="org-unit-list" id="orgUnitList">
                    <div class="org-empty org-empty-compact">Loading organization structure…</div>
                </div>
            </aside>

            <article class="org-card org-detail-card" aria-label="Selected organization unit">
                <header class="org-card-head">
                    <div class="org-card-title-wrap">
                        <span class="org-card-icon"><i data-lucide="panel-right"></i></span>
                        <div>
                            <h3 class="org-card-title">Unit workspace</h3>
                            <p class="org-card-subtitle">Focused details and actions for the selected organization unit.</p>
                        </div>
                    </div>
                    <button type="button" class="org-btn org-btn-icon" id="orgRefreshBtn" title="Reload organization data">
                        <i data-lucide="rotate-cw"></i>
                    </button>
                </header>
                <div class="org-detail-scroll" id="orgUnitDetail">
                    <div class="org-empty">
                        <div class="org-empty-inner">
                            <span class="org-empty-icon"><i data-lucide="mouse-pointer-click"></i></span>
                            <strong>Select an organization unit</strong>
                            <span>Choose a unit from the hierarchy to review its placement, leadership and available actions.</span>
                        </div>
                    </div>
                </div>
            </article>
        </div>
    </section>

    <section class="org-panel" data-org-panel="chart" hidden>
        <article class="org-card org-chart-card-shell">
            <header class="org-card-head">
                <div class="org-card-title-wrap">
                    <span class="org-card-icon"><i data-lucide="network"></i></span>
                    <div>
                        <h3 class="org-card-title">Org Chart</h3>
                        <p class="org-card-subtitle">A live visualization of the same authoritative organization-unit hierarchy.</p>
                    </div>
                </div>
                <span class="org-count-chip" id="orgChartCount">0 units</span>
            </header>
            <div class="org-toolbar">
                <label class="org-search-wrap">
                    <i data-lucide="search"></i>
                    <input type="search" class="org-search" id="orgChartSearch" placeholder="Find a unit in the chart…" autocomplete="off">
                </label>
                <select class="org-select" id="orgChartBranch" aria-label="Filter chart by branch">
                    <option value="">All branches</option>
                    <?php foreach ($branches as $branch): ?>
                        <?php if (!is_array($branch)) { continue; } ?>
                        <option value="<?= esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')); ?>"><?= esc($branch['branch_name'] ?? 'Branch'); ?></option>
                    <?php endforeach; ?>
                </select>
                <select class="org-select" id="orgChartStatus" aria-label="Filter chart by status">
                    <option value="active" selected>Active units</option>
                    <option value="planned">Planned units</option>
                    <option value="inactive">Inactive / legacy units</option>
                    <option value="">All units</option>
                </select>
                <div class="org-toolbar-actions">
                    <button type="button" class="org-btn org-btn-icon" id="orgChartZoomOut" title="Zoom out" aria-label="Zoom out"><i data-lucide="zoom-out"></i></button>
                    <button type="button" class="org-btn" id="orgChartFit"><i data-lucide="maximize-2"></i><span>Fit</span></button>
                    <button type="button" class="org-btn org-btn-icon" id="orgChartZoomIn" title="Zoom in" aria-label="Zoom in"><i data-lucide="zoom-in"></i></button>
                    <button type="button" class="org-btn" id="orgChartExpand"><i data-lucide="unfold-vertical"></i><span>Expand</span></button>
                    <button type="button" class="org-btn" id="orgChartCollapse"><i data-lucide="fold-vertical"></i><span>Collapse</span></button>
                </div>
            </div>
            <div class="org-chart-workspace" id="orgChartWorkspace">
                <div class="org-chart-stage" id="orgChartStage">
                    <div class="org-empty">Loading organization chart…</div>
                </div>
                <aside class="org-chart-inspector" id="orgChartInspectorPanel" aria-label="Selected organization unit details" hidden>
                    <header class="org-chart-inspector-head">
                        <h4>Selected unit</h4>
                        <div class="org-chart-inspector-controls">
                            <span class="org-count-chip" id="orgChartSelectionState">None</span>
                            <button type="button" class="org-btn org-btn-icon" id="orgChartInspectorClose" title="Close selected unit" aria-label="Close selected unit"><i data-lucide="x"></i></button>
                        </div>
                    </header>
                    <div class="org-chart-inspector-body" id="orgChartInspector"></div>
                </aside>
            </div>
        </article>
    </section>

    <section class="org-panel" data-org-panel="reporting" hidden>
        <article class="org-card org-report-card-shell">
            <header class="org-card-head">
                <div class="org-card-title-wrap">
                    <span class="org-card-icon"><i data-lucide="user-round-cog"></i></span>
                    <div>
                        <h3 class="org-card-title">Leadership coverage</h3>
                        <p class="org-card-subtitle">Organization heads by unit. Position-based employee reporting remains a later authority.</p>
                    </div>
                </div>
                <div class="org-report-head-tools">
                    <label class="org-search-wrap">
                        <i data-lucide="search"></i>
                        <input type="search" class="org-search" id="orgReportingSearch" placeholder="Search reporting…" autocomplete="off">
                    </label>
                    <select class="org-select" id="orgReportingStatus" aria-label="Filter reporting by status">
                        <option value="active" selected>Active units</option>
                        <option value="planned">Planned units</option>
                        <option value="inactive">Inactive / legacy</option>
                        <option value="">All units</option>
                    </select>
                </div>
            </header>
            <div class="org-report-summary">
                <div class="org-report-stat"><span>Total units</span><strong data-report-stat="total">0</strong></div>
                <div class="org-report-stat"><span>Head assigned</span><strong data-report-stat="assigned">0</strong></div>
                <div class="org-report-stat"><span>Needs head</span><strong data-report-stat="unassigned">0</strong></div>
            </div>
            <p class="org-report-note" id="orgReportingNote">
                Organization heads are structural owners only. Individual manager reporting will become authoritative through Positions and assignments.
            </p>
            <div class="org-report-table-wrap">
                <table class="org-report-table">
                    <thead>
                        <tr>
                            <th>Organization Unit</th>
                            <th>Parent</th>
                            <th>Organization Head</th>
                            <th>Branch</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody id="orgReportingBody">
                        <tr><td colspan="5">Loading reporting coverage…</td></tr>
                    </tbody>
                </table>
            </div>
        </article>
    </section>

    <div class="org-drawer-backdrop" id="orgDrawerBackdrop" hidden></div>
    <aside class="org-drawer" id="orgDrawer" hidden aria-hidden="true" aria-labelledby="orgDrawerTitle">
        <header class="org-drawer-head">
            <div class="org-drawer-title-wrap">
                <span class="org-drawer-title-icon"><i data-lucide="building-2"></i></span>
                <div>
                    <h3 id="orgDrawerTitle">Organization unit</h3>
                    <p id="orgDrawerSubtitle">Manage organization structure.</p>
                </div>
            </div>
            <button type="button" class="org-btn org-btn-icon" id="orgDrawerClose" aria-label="Close drawer"><i data-lucide="x"></i></button>
        </header>

        <nav class="org-drawer-steps" id="orgDrawerSteps" aria-label="Organization form steps" hidden></nav>

        <form id="orgDrawerForm" class="org-drawer-form">
            <input type="hidden" id="orgFieldMode" value="create">
            <input type="hidden" id="orgFieldUnitId" value="">

            <section class="org-form-section" data-form-section="identity">
                <div class="org-form-section-head">
                    <h4>Unit details</h4>
                    <p>Define the organization unit without changing its structural parent later through Edit.</p>
                </div>
                <div class="org-form-fields">
                    <div class="org-form-grid">
                        <label class="org-field">
                            <span>Unit code *</span>
                            <input type="text" class="org-input" id="orgFieldCode" maxlength="80" required autocomplete="off">
                        </label>
                        <label class="org-field">
                            <span>Unit type *</span>
                            <select class="org-select" id="orgFieldType">
                                <?php foreach ($unitTypes as $type): ?>
                                    <option value="<?= esc($type); ?>"><?= esc($typeLabels[$type] ?? ucwords(str_replace('_', ' ', $type))); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                    </div>
                    <label class="org-field">
                        <span>Unit name *</span>
                        <input type="text" class="org-input" id="orgFieldName" maxlength="180" required autocomplete="off">
                    </label>
                    <label class="org-field">
                        <span>Status</span>
                        <select class="org-select" id="orgFieldStatus">
                            <option value="active">Active</option>
                            <option value="planned">Planned</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </label>
                </div>
            </section>

            <section class="org-form-section" data-form-section="placement">
                <div class="org-form-section-head">
                    <h4>Placement</h4>
                    <p>Choose where this unit belongs. Existing units are moved through the controlled Move action.</p>
                </div>
                <div class="org-form-fields">
                    <label class="org-field">
                        <span>Find parent unit</span>
                        <input type="search" class="org-input" id="orgParentSearch" placeholder="Search available parent units…" autocomplete="off">
                    </label>
                    <label class="org-field">
                        <span>Parent unit</span>
                        <select class="org-select" id="orgFieldParent">
                            <option value="">No parent — top level</option>
                        </select>
                    </label>
                    <label class="org-field">
                        <span>Branch</span>
                        <select class="org-select" id="orgFieldBranch">
                            <option value="">No branch restriction</option>
                            <?php foreach ($branches as $branch): ?>
                                <?php if (!is_array($branch)) { continue; } ?>
                                <option value="<?= esc(\App\Services\HRMS\Authorization\FactorBranchId::normalize($branch['id'] ?? '')); ?>"><?= esc($branch['branch_name'] ?? 'Branch'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>
            </section>

            <section class="org-form-section" data-form-section="leadership">
                <div class="org-form-section-head">
                    <h4>Organization head</h4>
                    <p>This is the structural owner of the unit, not yet the authoritative individual manager relationship.</p>
                </div>
                <div class="org-form-fields">
                    <label class="org-field">
                        <span>Find employee</span>
                        <input type="search" class="org-input" id="orgHeadSearch" placeholder="Search employee name or code…" autocomplete="off">
                    </label>
                    <label class="org-field">
                        <span>Organization head</span>
                        <select class="org-select" id="orgFieldHead">
                            <option value="">No head assigned</option>
                        </select>
                    </label>
                    <label class="org-field" data-head-reason hidden>
                        <span>Reason / note</span>
                        <input type="text" class="org-input" id="orgFieldHeadReason" maxlength="240" placeholder="Optional note for the head change">
                    </label>
                </div>
            </section>

            <section class="org-form-section" data-form-section="description">
                <div class="org-form-section-head">
                    <h4>Description</h4>
                    <p>Keep the purpose or responsibility of the unit clear for HR users.</p>
                </div>
                <div class="org-form-fields">
                    <label class="org-field">
                        <span>Description</span>
                        <textarea class="org-textarea" id="orgFieldDesc" rows="4" placeholder="What does this unit own or represent?"></textarea>
                    </label>
                </div>
            </section>

            <section class="org-form-section" data-form-section="move" hidden>
                <div class="org-form-section-head">
                    <h4>Move organization unit</h4>
                    <p>Structural moves are audited and validated against cycles and cross-brand relationships.</p>
                </div>
                <div class="org-form-fields">
                    <div class="org-info-panel">
                        <div class="org-info-body">
                            <div class="org-info-row"><span>Unit</span><strong id="orgMoveUnitName">—</strong></div>
                            <div class="org-info-row"><span>Current parent</span><strong id="orgMoveCurrentParent">—</strong></div>
                        </div>
                    </div>
                    <label class="org-field">
                        <span>Find new parent</span>
                        <input type="search" class="org-input" id="orgMoveParentSearch" placeholder="Search available parent units…" autocomplete="off">
                    </label>
                    <label class="org-field">
                        <span>New parent</span>
                        <select class="org-select" id="orgMoveParent">
                            <option value="">No parent — move to top level</option>
                        </select>
                    </label>
                    <label class="org-field">
                        <span>Effective from</span>
                        <input type="date" class="org-input" id="orgFieldEffective">
                    </label>
                    <label class="org-field">
                        <span>Reason *</span>
                        <textarea class="org-textarea" id="orgFieldReason" rows="3" placeholder="Why is this unit being moved?"></textarea>
                    </label>
                </div>
            </section>
        </form>

        <footer class="org-drawer-footer">
            <button type="button" class="org-btn" id="orgDrawerCancel">Cancel</button>
            <button type="button" class="org-btn" id="orgDrawerBack" hidden><i data-lucide="arrow-left"></i><span>Back</span></button>
            <button type="button" class="org-btn org-btn-primary" id="orgDrawerSubmit">
                <i data-lucide="check"></i><span>Save unit</span>
            </button>
        </footer>
    </aside>

    <div class="org-modal-backdrop" id="orgModalBackdrop" hidden></div>
    <section class="org-modal" id="orgConfirmModal" hidden role="dialog" aria-modal="true" aria-labelledby="orgConfirmTitle">
        <header class="org-modal-head">
            <span class="org-modal-head-icon"><i data-lucide="triangle-alert"></i></span>
            <div>
                <h3 id="orgConfirmTitle">Confirm action</h3>
                <p id="orgConfirmText">Review this action before continuing.</p>
            </div>
        </header>
        <div class="org-modal-body">
            <label class="org-field" id="orgConfirmReasonWrap" hidden>
                <span>Reason</span>
                <textarea class="org-textarea" id="orgConfirmReason" rows="3" placeholder="Optional reason or note"></textarea>
            </label>
        </div>
        <footer class="org-modal-actions">
            <button type="button" class="org-btn" id="orgConfirmCancel">Cancel</button>
            <button type="button" class="org-btn org-btn-primary" id="orgConfirmAction">Continue</button>
        </footer>
    </section>

    <div class="org-toast" id="orgToast" role="status" aria-live="polite"></div>

    <script>
    (function () {
        'use strict';

        var page = document.querySelector('[data-org-page]');
        if (!page) return;

        var apiBase = page.getAttribute('data-api-base') || '';
        var employeesUrl = page.getAttribute('data-employees-url') || '';
        var positionsUrl = page.getAttribute('data-positions-url') || '';
        var allTree = [];
        var allUnits = [];
        var employeeOptions = [];
        var positionOptions = [];
        var positionsByUnit = {};
        var positionContextAvailable = false;
        var selectedUnitId = 0;
        var chartSelectedUnitId = 0;
        var chartCollapsed = {};
        var chartScale = 1;
        var chartInspectorOpen = false;
        var chartInitialFitDone = false;
        var confirmCallback = null;
        var toastTimer = null;
        var reportingNote = 'Organization heads are structural owners only. Individual manager reporting will become authoritative through Positions and assignments.';
        var bootstrapState = {
            mapped_count: <?= (int) ($bootstrap['mapped_count'] ?? 0); ?>,
            department_count: <?= (int) ($bootstrap['department_count'] ?? 0); ?>,
            unmapped_count: <?= (int) ($bootstrap['unmapped_count'] ?? 0); ?>
        };

        var typeLabels = {
            company: 'Company',
            business_unit: 'Business Unit',
            division: 'Division',
            department: 'Department',
            team: 'Team',
            custom: 'Custom Unit'
        };
        var typeIcons = {
            company: 'building-2',
            business_unit: 'landmark',
            division: 'git-branch',
            department: 'layers-3',
            team: 'users-round',
            custom: 'box'
        };

        function el(id) { return document.getElementById(id); }
        function qsa(selector) { return Array.prototype.slice.call(page.querySelectorAll(selector)); }
        function esc(value) {
            return String(value == null ? '' : value).replace(/[&<>"']/g, function (char) {
                return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' })[char];
            });
        }
        function labelType(type) {
            return typeLabels[type] || String(type || 'custom').replace(/_/g, ' ').replace(/\b\w/g, function (c) { return c.toUpperCase(); });
        }
        function iconForType(type) { return typeIcons[type] || typeIcons.custom; }
        function refreshIcons() {
            if (window.lucide && typeof window.lucide.createIcons === 'function') {
                window.lucide.createIcons();
            }
        }
        function authUrl(url) {
            try {
                // Authentication and brand scope are resolved from the server session.
                // Never replay identity/brand values from the browser location into API calls.
                return new URL(url, window.location.origin).toString();
            } catch (error) {
                return url;
            }
        }
        function endpoint(path) {
            return authUrl(apiBase.replace(/\/$/, '') + path);
        }
        function api(method, path, payload) {
            var options = {
                method: method,
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            };
            if (payload != null) {
                options.headers['Content-Type'] = 'application/json';
                options.body = JSON.stringify(payload);
            }
            return fetch(endpoint(path), options).then(function (response) {
                return response.text().then(function (text) {
                    var json = {};
                    try { json = text ? JSON.parse(text) : {}; } catch (error) { json = { success: false, message: text || 'Unexpected response.' }; }
                    return { ok: response.ok, status: response.status, json: json };
                });
            });
        }
        function showToast(message, isError) {
            var toast = el('orgToast');
            if (!toast) return;
            window.clearTimeout(toastTimer);
            toast.textContent = message || '';
            toast.classList.toggle('is-error', !!isError);
            toast.classList.add('is-visible');
            toastTimer = window.setTimeout(function () { toast.classList.remove('is-visible'); }, 3200);
        }
        function setLoading(isLoading) {
            page.classList.toggle('org-loading', !!isLoading);
        }

        function flattenTree(nodes, depth, out) {
            out = out || [];
            (nodes || []).forEach(function (node) {
                out.push({ unit: node, depth: depth || 0 });
                if (node.children && node.children.length) flattenTree(node.children, (depth || 0) + 1, out);
            });
            return out;
        }
        function unitById(id) {
            id = String(id || '');
            for (var i = 0; i < allUnits.length; i++) {
                if (String(allUnits[i].id) === id) return allUnits[i];
            }
            return null;
        }
        function childUnits(id) {
            return allUnits.filter(function (unit) { return String(unit.parent_id || '') === String(id || ''); });
        }
        function descendantIds(id) {
            var output = [];
            var queue = [String(id || '')];
            while (queue.length) {
                var current = queue.shift();
                allUnits.forEach(function (unit) {
                    if (String(unit.parent_id || '') === current) {
                        var childId = String(unit.id || '');
                        if (output.indexOf(childId) === -1) {
                            output.push(childId);
                            queue.push(childId);
                        }
                    }
                });
            }
            return output;
        }
        function pathForUnit(unit) {
            if (!unit) return '';
            var parts = [];
            var current = unit;
            var guard = 0;
            while (current && guard < 30) {
                parts.unshift(current.name || current.code || 'Unit');
                current = current.parent_id ? unitById(current.parent_id) : null;
                guard++;
            }
            return parts.join(' / ');
        }
        function peopleTotal() {
            return allUnits.reduce(function (sum, unit) {
                if (String(unit.status || '') !== 'active') return sum;
                return sum + Number(unit.people_count || 0);
            }, 0);
        }
        function rootUnits(statuses) {
            var allowed = Array.isArray(statuses) ? statuses : [];
            return allUnits.filter(function (unit) {
                if (unit.parent_id) return false;
                return !allowed.length || allowed.indexOf(String(unit.status || '')) >= 0;
            });
        }

        function updateSummary() {
            var total = allUnits.length;
            var active = allUnits.filter(function (unit) { return String(unit.status || '') === 'active'; }).length;
            var roots = rootUnits(['active']).length;
            var people = peopleTotal();
            var values = {
                total: total,
                active: active,
                people: people,
                roots: roots,
                unmapped: Number(bootstrapState.unmapped_count || 0)
            };
            Object.keys(values).forEach(function (key) {
                var target = page.querySelector('[data-org-kpi="' + key + '"]');
                if (target) target.textContent = String(values[key]);
            });
            var bootstrapNote = page.querySelector('[data-org-bootstrap-note]');
            if (bootstrapNote) {
                bootstrapNote.textContent = String(bootstrapState.mapped_count || 0) + ' of ' + String(bootstrapState.department_count || 0) + ' departments mapped';
            }
            updateHealth(roots, active);
        }
        function updateHealth(rootCount, total) {
            var health = el('orgHealth');
            var title = el('orgHealthTitle');
            var text = el('orgHealthText');
            var action = el('orgHealthAction');
            if (!health || !title || !text || !action) return;
            health.classList.remove('is-warning', 'is-ready');
            action.hidden = true;

            if (!total) {
                health.classList.add('is-warning');
                title.textContent = 'Start the organization structure';
                text.textContent = 'Create a company or another top-level unit, then add departments, divisions and teams beneath it.';
                action.hidden = false;
                return;
            }
            if (rootCount > 1) {
                health.classList.add('is-warning');
                title.textContent = rootCount + ' top-level units need hierarchy review';
                text.textContent = 'Multiple roots are valid when intentional, but a company structure is usually easier to understand when departments are placed beneath an approved top-level organization.';
                action.hidden = false;
                return;
            }
            health.classList.add('is-ready');
            var root = rootUnits(['active'])[0];
            title.textContent = 'Organization hierarchy is anchored';
            text.textContent = root ? ('Top-level structure is anchored under ' + (root.name || root.code || 'the root unit') + '. Continue refining child units as the organization evolves.') : 'Organization hierarchy is ready.';
        }

        function currentFilters() {
            return {
                q: String(el('orgSearch').value || '').trim().toLowerCase(),
                unit_type: String(el('orgFilterType').value || ''),
                branch_id: String(el('orgFilterBranch').value || ''),
                status: String(el('orgFilterStatus').value || '')
            };
        }
        function unitMatches(unit, filters) {
            if (filters.unit_type && String(unit.unit_type || '') !== filters.unit_type) return false;
            if (filters.branch_id && String(unit.branch_id || '') !== filters.branch_id) return false;
            if (filters.status && String(unit.status || '') !== filters.status) return false;
            if (!filters.q) return true;
            var haystack = [
                unit.name,
                unit.code,
                unit.head_display_name,
                unit.head_employee_code,
                unit.branch_name,
                unit.parent_name,
                labelType(unit.unit_type)
            ].join(' ').toLowerCase();
            return haystack.indexOf(filters.q) >= 0;
        }
        function filterTree(nodes, filters) {
            var output = [];
            (nodes || []).forEach(function (node) {
                var children = filterTree(node.children || [], filters);
                if (unitMatches(node, filters)) {
                    var copy = Object.assign({}, node);
                    copy.children = children;
                    output.push(copy);
                } else if (children.length) {
                    // Status/type filters used to keep non-matching ancestors visible,
                    // which made inactive parents look like part of the Active list.
                    // Lift matching descendants instead so the filter means what it says.
                    children.forEach(function (child) { output.push(child); });
                }
            });
            return output;
        }

        function renderNavigator() {
            var filters = currentFilters();
            var filteredTree = filterTree(allTree, filters);
            var rows = flattenTree(filteredTree, 0, []);
            var host = el('orgUnitList');
            var count = el('orgVisibleCount');
            if (count) count.textContent = rows.length + (rows.length === 1 ? ' unit' : ' units');
            if (!rows.length) {
                host.innerHTML = '<div class="org-empty org-empty-compact"><div class="org-empty-inner"><span class="org-empty-icon"><i data-lucide="search-x"></i></span><strong>No matching units</strong><span>Adjust the search or filters to see more of the organization.</span></div></div>';
                refreshIcons();
                return;
            }
            host.innerHTML = rows.map(function (item) {
                var unit = item.unit;
                var depth = Math.min(Number(item.depth || 0), 8);
                var activeClass = String(unit.id) === String(selectedUnitId) ? ' is-active' : '';
                var statusClass = String(unit.status || '') === 'active' ? 'is-active' : (String(unit.status || '') === 'planned' ? 'is-warning' : 'is-inactive');
                var secondary = unit.company_head_label
                    ? (String(unit.company_head_label) + ': ' + (unit.head_display_name || 'Not assigned'))
                    : (unit.head_display_name ? ('Head: ' + unit.head_display_name + (unit.branch_name ? ' · ' + unit.branch_name : '')) : (unit.branch_name || 'No organization head assigned'));
                return '<button type="button" class="org-unit-row depth-' + depth + activeClass + '" data-unit-select="' + esc(unit.id) + '">' +
                    '<span class="org-unit-icon is-' + esc(unit.unit_type || 'custom') + '"><i data-lucide="' + esc(iconForType(unit.unit_type)) + '"></i></span>' +
                    '<span class="org-unit-main"><span class="org-unit-name">' + esc(unit.name || 'Organization unit') + '</span><span class="org-unit-meta">' + esc(labelType(unit.unit_type)) + ' · ' + esc(unit.code || 'No code') + '</span><span class="org-unit-meta">' + esc(secondary) + '</span></span>' +
                    '<span class="org-unit-side"><span class="org-chip ' + statusClass + '">' + esc(unit.status || 'active') + '</span><span class="org-people-count" title="People with an active seat in this unit"><i data-lucide="users"></i>' + esc(unit.people_count || 0) + '</span></span>' +
                '</button>';
            }).join('');
            refreshIcons();
        }

        function alignStructureSelectionToFilters() {
            var rows = flattenTree(filterTree(allTree, currentFilters()), 0, []);
            var visibleIds = rows.map(function (item) { return String(item.unit.id || ''); });
            if (!selectedUnitId || visibleIds.indexOf(String(selectedUnitId)) < 0) {
                selectedUnitId = rows.length ? Number(rows[0].unit.id || 0) : 0;
            }
            renderNavigator();
            renderDetail();
        }

        function renderDetail() {
            var host = el('orgUnitDetail');
            var unit = unitById(selectedUnitId);
            if (!unit) {
                host.innerHTML = '<div class="org-empty"><div class="org-empty-inner"><span class="org-empty-icon"><i data-lucide="mouse-pointer-click"></i></span><strong>Select an organization unit</strong><span>Choose a unit from the hierarchy to review its placement, leadership and available actions.</span></div></div>';
                refreshIcons();
                return;
            }
            var children = childUnits(unit.id);
            var parent = unit.parent_id ? unitById(unit.parent_id) : null;
            var statusClass = String(unit.status || '') === 'active' ? 'is-active' : (String(unit.status || '') === 'planned' ? 'is-warning' : 'is-inactive');
            var mappedDepartment = unit.legacy_department_name || (unit.legacy_department_id ? ('Department ' + unit.legacy_department_id) : 'Not mapped');
            var description = String(unit.description || '').trim() || 'No description has been added for this organization unit yet.';
            var headLabel = unit.company_head_label
                ? (String(unit.company_head_label) + ' — ' + (unit.head_display_name || 'Not assigned'))
                : (unit.head_display_name || 'Not assigned');
            var headMeta = unit.company_head_label
                ? 'Head of Arctic Fox IoT Technologies (brand_admin; not an employee seat)'
                : (unit.head_employee_code ? ('Employee code ' + unit.head_employee_code) : (unit.head_employee_id ? 'Assigned employee' : 'Assign a structural owner for this unit'));
            var assignedPeople = Array.isArray(unit.assigned_employees) ? unit.assigned_employees : [];
            var assignedRows = assignedPeople.length
                ? assignedPeople.map(function (person) {
                    return '<div class="org-info-row"><span>' + esc(person.display_name || ('Employee ' + person.employee_id)) + '</span><strong>' + esc(person.position_name || 'Position') + (person.seat_code ? ' · ' + person.seat_code : '') + '</strong></div>';
                }).join('')
                : '<div class="org-info-row"><span>Assigned employees</span><strong>None</strong></div>';
            var unitPositions = positionsForUnit(unit.id);
            var workforce = positionMetrics(unit.id);
            var positionRows = !workforce.available
                ? '<div class="org-empty org-empty-compact"><div class="org-empty-inner"><span class="org-empty-icon"><i data-lucide="shield-alert"></i></span><strong>Position context unavailable</strong><span>This account can view Organization but does not currently have access to workforce position data.</span></div></div>'
                : unitPositions.length ? unitPositions.slice(0, 5).map(function (position) {
                return '<div class="org-position-row">' +
                    '<div class="org-position-main"><strong>' + esc(position.position_name || 'Position') + '</strong><span>' + esc(position.position_code || 'No code') + (position.designation_name ? ' · ' + esc(position.designation_name) : '') + '</span></div>' +
                    '<div class="org-position-stat"><span>Approved</span><strong>' + esc(position.approved_headcount || 0) + '</strong></div>' +
                    '<div class="org-position-stat"><span>Filled</span><strong>' + esc(position.filled_count || 0) + '</strong></div>' +
                    '<div class="org-position-stat"><span>Vacant</span><strong>' + esc(position.vacant_count || 0) + '</strong></div>' +
                '</div>';
            }).join('') : '<div class="org-empty org-empty-compact"><div class="org-empty-inner"><span class="org-empty-icon"><i data-lucide="briefcase-business"></i></span><strong>No positions defined in this unit</strong><span>Positions remain managed in Positions & Workforce.</span></div></div>';

            var canAddChild = String(unit.status || '') === 'active';
            var headWithoutSeat = !!(unit.head_employee_id) && !unit.company_head_label && Number(unit.people_count || 0) === 0 && !assignedPeople.some(function (p) { return Number(p.employee_id || 0) === Number(unit.head_employee_id || 0); });
            host.innerHTML =
                '<section class="org-detail-profile">' +
                    '<span class="org-detail-icon is-' + esc(unit.unit_type || 'custom') + '"><i data-lucide="' + esc(iconForType(unit.unit_type)) + '"></i></span>' +
                    '<div class="org-detail-main"><h3>' + esc(unit.name || 'Organization unit') + '</h3><p>' + esc(labelType(unit.unit_type)) + ' · ' + esc(unit.code || 'No code') + '</p><p>' + esc(pathForUnit(unit)) + '</p></div>' +
                    '<span class="org-chip ' + statusClass + '">' + esc(unit.status || 'active') + '</span>' +
                '</section>' +
                (headWithoutSeat
                    ? '<div class="org-inline-note is-warning"><i data-lucide="shield-alert"></i><span>This unit has a structural head, but that person does not hold an active seat here. Assign them in Positions &amp; Workforce (or clear the head) so Organization and Employee Master stay aligned.</span></div>'
                    : '') +
                (!canAddChild
                    ? '<div class="org-inline-note"><i data-lucide="info"></i><span>Activate this unit before adding child units. Nested active children under an inactive parent create confusing hierarchy.</span></div>'
                    : '') +
                '<div class="org-detail-actions">' +
                    '<button type="button" class="org-btn org-btn-primary" data-detail-act="child"' + (canAddChild ? '' : ' disabled title="Activate the unit before adding children"') + '><i data-lucide="plus"></i><span>Add child</span></button>' +
                    '<button type="button" class="org-btn" data-detail-act="edit"><i data-lucide="pencil"></i><span>Edit</span></button>' +
                    '<button type="button" class="org-btn" data-detail-act="move"><i data-lucide="move"></i><span>Move</span></button>' +
                    '<button type="button" class="org-btn" data-detail-act="head"><i data-lucide="user-round-cog"></i><span>Assign head</span></button>' +
                    (String(unit.status || '') === 'active'
                        ? '<button type="button" class="org-btn org-btn-danger" data-detail-act="deactivate"><i data-lucide="circle-pause"></i><span>Deactivate</span></button>'
                        : '<button type="button" class="org-btn" data-detail-act="activate"><i data-lucide="circle-play"></i><span>Activate</span></button>') +
                '</div>' +
                '<div class="org-metric-grid">' +
                    '<div class="org-metric"><span>People</span><strong>' + esc(unit.people_count || 0) + ' assigned</strong></div>' +
                    '<div class="org-metric"><span>Positions</span><strong>' + esc(workforce.available ? workforce.positions : '—') + '</strong></div>' +
                    '<div class="org-metric"><span>Approved seats</span><strong>' + esc(workforce.available ? workforce.approved : '—') + '</strong></div>' +
                    '<div class="org-metric"><span>Vacancies</span><strong>' + esc(workforce.available ? workforce.vacant : '—') + '</strong></div>' +
                '</div>' +
                '<div class="org-detail-grid">' +
                    '<section class="org-info-panel"><header class="org-info-head"><h4><i data-lucide="user-round"></i>Leadership</h4></header><div class="org-info-body">' +
                        '<div class="org-info-row"><span>Organization head</span><strong>' + esc(headLabel) + '</strong></div>' +
                        '<div class="org-info-row"><span>Head reference</span><strong>' + esc(headMeta) + '</strong></div>' +
                    '</div></section>' +
                    '<section class="org-info-panel"><header class="org-info-head"><h4><i data-lucide="waypoints"></i>Structure</h4></header><div class="org-info-body">' +
                        '<div class="org-info-row"><span>Parent unit</span><strong>' + esc(parent ? parent.name : 'Top level') + '</strong></div>' +
                        '<div class="org-info-row"><span>Mapped department</span><strong>' + esc(mappedDepartment) + '</strong></div>' +
                        '<div class="org-info-row"><span>Hierarchy path</span><strong>' + esc(pathForUnit(unit)) + '</strong></div>' +
                    '</div></section>' +
                '</div>' +
                '<section class="org-info-panel"><header class="org-info-head"><h4><i data-lucide="users"></i>Assigned people</h4><span class="org-count-chip">' + esc(assignedPeople.length) + '</span></header><div class="org-info-body">' + assignedRows + '</div></section>' +
                '<section class="org-info-panel"><header class="org-info-head"><h4><i data-lucide="briefcase-business"></i>Positions & capacity</h4><span class="org-count-chip">' + esc(workforce.available ? (workforce.positions + ' positions') : 'Restricted') + '</span></header><div class="org-info-body"><div class="org-position-list">' + positionRows + '</div></div></section>' +
                '<section class="org-info-panel"><header class="org-info-head"><h4><i data-lucide="file-text"></i>Purpose & notes</h4></header><div class="org-info-body"><p class="org-description">' + esc(description) + '</p></div></section>' +
                (children.length
                    ? '<section class="org-info-panel"><header class="org-info-head"><h4><i data-lucide="folder-tree"></i>Direct child units</h4><span class="org-count-chip">' + children.length + '</span></header><div class="org-info-body">' + children.slice(0, 5).map(function (child) { return '<button type="button" class="org-btn" data-jump-unit="' + esc(child.id) + '"><i data-lucide="corner-down-right"></i><span>' + esc(child.name || child.code) + '</span></button>'; }).join('') + '</div></section>'
                    : '') ;
            refreshIcons();
        }

        function selectUnit(id, options) {
            options = options || {};
            var unit = unitById(id);
            if (!unit) return;
            selectedUnitId = Number(unit.id || 0);
            renderNavigator();
            renderDetail();
            if (options.switchToStructure) switchTab('structure');
        }

        function positionsForUnit(unitId) {
            return (positionsByUnit[String(unitId || '')] || []).filter(function (row) {
                return ['active', 'frozen'].indexOf(String(row.status || 'active')) >= 0;
            });
        }
        function positionMetrics(unitId) {
            if (!positionContextAvailable) return { available: false, positions: 0, approved: 0, filled: 0, vacant: 0 };
            var rows = positionsForUnit(unitId);
            var out = rows.reduce(function (result, row) {
                result.positions += 1;
                result.approved += Number(row.approved_headcount || 0);
                result.filled += Number(row.filled_count || 0);
                result.vacant += Number(row.vacant_count || 0);
                return result;
            }, { available: true, positions: 0, approved: 0, filled: 0, vacant: 0 });
            return out;
        }

        function chartFilters() {
            return {
                q: String(el('orgChartSearch').value || '').trim().toLowerCase(),
                branch_id: String(el('orgChartBranch').value || ''),
                status: String(el('orgChartStatus').value || '')
            };
        }
        function chartMatch(unit, filters) {
            if (filters.branch_id && String(unit.branch_id || '') !== filters.branch_id) return false;
            if (filters.status && String(unit.status || '') !== filters.status) return false;
            if (!filters.q) return true;
            return [unit.name, unit.code, unit.head_display_name, unit.branch_name, labelType(unit.unit_type)].join(' ').toLowerCase().indexOf(filters.q) >= 0;
        }
        function filterChartTree(nodes, filters) {
            var output = [];
            (nodes || []).forEach(function (node) {
                var children = filterChartTree(node.children || [], filters);
                if (chartMatch(node, filters)) {
                    var copy = Object.assign({}, node);
                    copy.children = children;
                    output.push(copy);
                } else if (children.length) {
                    children.forEach(function (child) { output.push(child); });
                }
            });
            return output;
        }
        function renderChartNode(unit) {
            var children = unit.children || [];
            var collapsed = !!chartCollapsed[unit.id];
            var head = unit.head_display_name || 'Head not assigned';
            var isSelected = String(chartSelectedUnitId || '') === String(unit.id || '');
            return '<li data-chart-node="' + esc(unit.id) + '">' +
                '<div class="org-chart-node-shell">' +
                    '<button type="button" class="org-chart-card' + (isSelected ? ' is-selected' : '') + '" data-chart-open="' + esc(unit.id) + '">' +
                        '<span class="org-chart-icon is-' + esc(unit.unit_type || 'custom') + '"><i data-lucide="' + esc(iconForType(unit.unit_type)) + '"></i></span>' +
                        '<span class="org-chart-copy"><strong>' + esc(unit.name || 'Organization unit') + '</strong><span>' + esc(labelType(unit.unit_type)) + ' · ' + esc(unit.code || 'No code') + '</span><span>' + esc(head) + '</span></span>' +
                        '<span class="org-chart-meta"><span class="org-chip ' + (String(unit.status || '') === 'active' ? 'is-active' : (String(unit.status || '') === 'planned' ? 'is-warning' : 'is-inactive')) + '">' + esc(unit.status || 'active') + '</span><span class="org-people-count"><i data-lucide="users"></i>' + esc(unit.people_count || 0) + '</span></span>' +
                    '</button>' +
                    (children.length ? '<button type="button" class="org-chart-toggle" data-chart-toggle="' + esc(unit.id) + '" aria-label="Toggle child units"><i data-lucide="' + (collapsed ? 'chevron-right' : 'chevron-down') + '"></i><span>' + esc(children.length) + '</span></button>' : '') +
                '</div>' +
                (children.length ? '<ul ' + (collapsed ? 'hidden' : '') + '>' + children.map(renderChartNode).join('') + '</ul>' : '') +
            '</li>';
        }
        function captureChartViewport() {
            var stage = el('orgChartStage');
            if (!stage) return null;
            var maxLeft = Math.max(1, stage.scrollWidth - stage.clientWidth);
            var maxTop = Math.max(1, stage.scrollHeight - stage.clientHeight);
            return {
                x: maxLeft > 1 ? stage.scrollLeft / maxLeft : 0.5,
                y: maxTop > 1 ? stage.scrollTop / maxTop : 0
            };
        }
        function restoreChartViewport(viewport) {
            if (!viewport) return;
            var stage = el('orgChartStage');
            if (!stage) return;
            stage.scrollLeft = Math.max(0, (stage.scrollWidth - stage.clientWidth) * viewport.x);
            stage.scrollTop = Math.max(0, (stage.scrollHeight - stage.clientHeight) * viewport.y);
        }
        function updateChartSelectionClasses() {
            qsa('[data-chart-open]').forEach(function (button) {
                button.classList.toggle('is-selected', String(button.getAttribute('data-chart-open') || '') === String(chartSelectedUnitId || ''));
            });
        }
        function setChartInspectorOpen(open) {
            var workspace = el('orgChartWorkspace');
            var panel = el('orgChartInspectorPanel');
            if (!workspace || !panel) return;
            var viewport = captureChartViewport();
            chartInspectorOpen = !!open;
            workspace.classList.toggle('is-inspector-open', chartInspectorOpen);
            panel.hidden = !chartInspectorOpen;
            requestAnimationFrame(function () {
                restoreChartViewport(viewport);
                refreshIcons();
            });
        }
        function selectChartUnit(unitId) {
            var unit = unitById(unitId);
            if (!unit) return;
            chartSelectedUnitId = Number(unit.id || 0);
            setChartInspectorOpen(true);
            updateChartSelectionClasses();
            renderChartInspector();
        }
        function closeChartInspector() {
            chartSelectedUnitId = 0;
            updateChartSelectionClasses();
            setChartInspectorOpen(false);
            var state = el('orgChartSelectionState');
            var host = el('orgChartInspector');
            if (state) state.textContent = 'None';
            if (host) host.innerHTML = '';
        }
        function renderChartInspector() {
            var host = el('orgChartInspector');
            var state = el('orgChartSelectionState');
            if (!host || !state) return;
            var unit = chartSelectedUnitId ? unitById(chartSelectedUnitId) : null;
            if (!unit) {
                closeChartInspector();
                return;
            }
            setChartInspectorOpen(true);
            state.textContent = unit.code || 'Selected';
            var children = childUnits(unit.id).length;
            var workforce = positionMetrics(unit.id);
            host.innerHTML =
                '<div class="org-chart-inspector-unit"><span class="org-chart-icon is-' + esc(unit.unit_type || 'custom') + '"><i data-lucide="' + esc(iconForType(unit.unit_type)) + '"></i></span><div><strong>' + esc(unit.name || 'Organization unit') + '</strong><span>' + esc(labelType(unit.unit_type)) + ' · ' + esc(unit.code || 'No code') + '</span></div></div>' +
                '<div class="org-info-panel"><div class="org-info-body">' +
                    '<div class="org-info-row"><span>Parent</span><strong>' + esc(unit.parent_name || 'Top level') + '</strong></div>' +
                    '<div class="org-info-row"><span>Branch</span><strong>' + esc(unit.branch_name || 'Not assigned') + '</strong></div>' +
                    '<div class="org-info-row"><span>Organization head</span><strong>' + esc(unit.head_display_name || 'Not assigned') + '</strong></div>' +
                    '<div class="org-info-row"><span>People</span><strong>' + esc(unit.people_count || 0) + '</strong></div>' +
                    '<div class="org-info-row"><span>Positions</span><strong>' + esc(workforce.available ? workforce.positions : '—') + '</strong></div>' +
                    '<div class="org-info-row"><span>Approved seats</span><strong>' + esc(workforce.available ? workforce.approved : '—') + '</strong></div>' +
                    '<div class="org-info-row"><span>Filled / Vacant</span><strong>' + esc(workforce.available ? (workforce.filled + ' / ' + workforce.vacant) : '—') + '</strong></div>' +
                    '<div class="org-info-row"><span>Child units</span><strong>' + esc(children) + '</strong></div>' +
                    '<div class="org-info-row"><span>Status</span><strong>' + esc(unit.status || 'active') + '</strong></div>' +
                '</div></div>' +
                '<div class="org-chart-inspector-actions"><button type="button" class="org-btn" data-chart-action="structure" data-unit-id="' + esc(unit.id) + '"><i data-lucide="list-tree"></i><span>Open structure</span></button><button type="button" class="org-btn" data-chart-action="edit" data-unit-id="' + esc(unit.id) + '"><i data-lucide="pencil"></i><span>Edit unit</span></button></div>';
            refreshIcons();
        }
        function renderChart(options) {
            options = options || {};
            var stage = el('orgChartStage');
            var filters = chartFilters();
            var tree = filterChartTree(allTree, filters);
            var rows = flattenTree(tree, 0, []);
            var visibleIds = rows.map(function (item) { return String(item.unit.id || ''); });
            if (chartSelectedUnitId && visibleIds.indexOf(String(chartSelectedUnitId)) < 0) {
                closeChartInspector();
            }
            el('orgChartCount').textContent = rows.length + (rows.length === 1 ? ' unit' : ' units');
            if (!tree.length) {
                stage.innerHTML = '<div class="org-empty"><div class="org-empty-inner"><span class="org-empty-icon"><i data-lucide="search-x"></i></span><strong>No units match this chart view</strong><span>Change the search, branch or status filter to restore the hierarchy.</span></div></div>';
                closeChartInspector();
                refreshIcons();
                return;
            }
            var treeHtml = tree.map(renderChartNode).join('');
            if (tree.length > 1) {
                treeHtml = '<li><div class="org-chart-virtual"><strong>Current organization</strong><span>Display root · ' + esc(tree.length) + ' top-level units in this filtered view.</span></div><ul>' + treeHtml + '</ul></li>';
            }
            stage.innerHTML = '<div class="org-chart-canvas"><ul class="org-tree">' + treeHtml + '</ul></div>';
            applyChartScale();
            if (chartSelectedUnitId) renderChartInspector();
            else setChartInspectorOpen(false);
            refreshIcons();
            var chartPanel = page.querySelector('[data-org-panel="chart"]');
            if ((options.fit || !chartInitialFitDone) && chartPanel && !chartPanel.hidden) {
                requestAnimationFrame(function () {
                    fitChart();
                    chartInitialFitDone = true;
                });
            }
        }

        function applyChartScale() {
            var canvas = page.querySelector('.org-chart-canvas');
            if (!canvas) return;
            var key = Math.round(chartScale * 100);
            var allowed = [65, 70, 80, 90, 100, 110, 120, 130, 135];
            var nearest = allowed.reduce(function (best, value) {
                return Math.abs(value - key) < Math.abs(best - key) ? value : best;
            }, 100);
            chartScale = nearest / 100;
            canvas.setAttribute('data-scale', String(nearest));
        }
        function setChartScale(next) {
            chartScale = Math.max(0.65, Math.min(1.35, Number(next) || 1));
            applyChartScale();
        }
        function fitChart() {
            var stage = el('orgChartStage');
            var canvas = page.querySelector('.org-chart-canvas');
            if (!stage || !canvas) return;
            canvas.setAttribute('data-scale', '100');
            var width = Math.max(canvas.scrollWidth || canvas.offsetWidth || 1, 1);
            var available = Math.max((stage.clientWidth || 1) - 28, 1);
            setChartScale(Math.min(1, available / width));
            stage.scrollLeft = Math.max(0, (stage.scrollWidth - stage.clientWidth) / 2);
        }

        function renderReporting() {
            var host = el('orgReportingBody');
            var search = String(el('orgReportingSearch').value || '').trim().toLowerCase();
            var status = String(el('orgReportingStatus').value || '');
            var rows = allUnits.filter(function (unit) {
                if (status && String(unit.status || '') !== status) return false;
                if (!search) return true;
                return [unit.name, unit.code, unit.parent_name, unit.head_display_name, unit.branch_name].join(' ').toLowerCase().indexOf(search) >= 0;
            });
            var assigned = allUnits.filter(function (unit) { return Number(unit.head_employee_id || 0) > 0; }).length;
            var total = allUnits.length;
            var stats = { total: total, assigned: assigned, unassigned: Math.max(0, total - assigned) };
            Object.keys(stats).forEach(function (key) {
                var target = page.querySelector('[data-report-stat="' + key + '"]');
                if (target) target.textContent = String(stats[key]);
            });
            el('orgReportingNote').textContent = reportingNote;
            if (!rows.length) {
                host.innerHTML = '<tr><td colspan="5">No reporting rows match the current search.</td></tr>';
                return;
            }
            host.innerHTML = rows.map(function (unit) {
                var statusClass = String(unit.status || '') === 'active' ? 'is-active' : (String(unit.status || '') === 'planned' ? 'is-warning' : 'is-inactive');
                return '<tr data-report-unit="' + esc(unit.id) + '">' +
                    '<td><div class="org-report-unit"><strong>' + esc(unit.name || 'Organization unit') + '</strong><span>' + esc(labelType(unit.unit_type)) + ' · ' + esc(unit.code || 'No code') + '</span></div></td>' +
                    '<td>' + esc(unit.parent_name || 'Top level') + '</td>' +
                    '<td>' + (unit.head_display_name ? esc(unit.head_display_name) + (unit.head_employee_code ? '<div class="org-unit-meta">' + esc(unit.head_employee_code) + '</div>' : '') : '<span class="org-chip is-warning">Not assigned</span>') + '</td>' +
                    '<td>' + esc(unit.branch_name || '—') + '</td>' +
                    '<td><span class="org-chip ' + statusClass + '">' + esc(unit.status || 'active') + '</span></td>' +
                '</tr>';
            }).join('');
        }

        function switchTab(name) {
            qsa('[data-org-tab]').forEach(function (button) {
                var active = button.getAttribute('data-org-tab') === name;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            qsa('[data-org-panel]').forEach(function (panel) {
                var active = panel.getAttribute('data-org-panel') === name;
                panel.hidden = !active;
            });
            if (name === 'chart') renderChart({ fit: !chartInitialFitDone });
            if (name === 'reporting') renderReporting();
        }

        function loadEmployees() {
            if (!employeesUrl) return Promise.resolve();
            return fetch(authUrl(employeesUrl), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) { return response.text(); }).then(function (text) {
                var json = {};
                try { json = text ? JSON.parse(text) : {}; } catch (error) { json = {}; }
                var data = json && json.data ? json.data : json || {};
                employeeOptions = data.employees || (data.page_data && data.page_data.employees) || [];
                refreshHeadOptions('', '');
            }).catch(function () { employeeOptions = []; });
        }

        function loadPositionsContext() {
            if (!positionsUrl) return Promise.resolve();
            return fetch(authUrl(positionsUrl), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).then(function (response) { return response.text(); }).then(function (text) {
                var json = {};
                try { json = text ? JSON.parse(text) : {}; } catch (error) { json = {}; }
                var data = json && json.data ? json.data : {};
                if (!response.ok || !json || json.success === false) {
                    positionContextAvailable = false;
                    positionOptions = [];
                    positionsByUnit = {};
                    return;
                }
                positionContextAvailable = true;
                positionOptions = Array.isArray(data.positions) ? data.positions : [];
                positionsByUnit = {};
                positionOptions.forEach(function (row) {
                    var key = String(row.org_unit_id || '');
                    if (!key) return;
                    if (!positionsByUnit[key]) positionsByUnit[key] = [];
                    positionsByUnit[key].push(row);
                });
            }).catch(function () { positionContextAvailable = false; positionOptions = []; positionsByUnit = {}; });
        }

        function loadReportingNote() {
            return api('GET', '/reporting').then(function (response) {
                if (!response.ok || !response.json || !response.json.success) return;
                var data = response.json.data || {};
                if (data.note) reportingNote = String(data.note);
            }).catch(function () {});
        }

        function loadOrganization(options) {
            options = options || {};
            setLoading(true);
            return api('GET', '/tree').then(function (response) {
                if (!response.ok || !response.json || !response.json.success) {
                    throw new Error((response.json && response.json.message) || 'Unable to load organization structure.');
                }
                var data = response.json.data || {};
                allTree = Array.isArray(data.tree) ? data.tree : [];
                allUnits = Array.isArray(data.flat) ? data.flat : [];
                updateSummary();
                if (!selectedUnitId || !unitById(selectedUnitId)) {
                    var visibleStructureRows = flattenTree(filterTree(allTree, currentFilters()), 0, []);
                    selectedUnitId = visibleStructureRows.length ? Number(visibleStructureRows[0].unit.id || 0) : 0;
                }
                refreshParentOptions('', '');
                renderNavigator();
                renderDetail();
                renderChart();
                renderReporting();
                if (!options.silent) showToast('Organization structure refreshed.', false);
            }).catch(function (error) {
                showToast(error.message || 'Organization request failed.', true);
                // The HRMS shell can replace this page while its request is still in
                // flight. Do not write into elements that no longer belong to the DOM.
                var listHost = el('orgUnitList');
                var detailHost = el('orgUnitDetail');
                if (listHost) listHost.innerHTML = '<div class="org-empty org-empty-compact">Unable to load organization structure.</div>';
                if (detailHost) detailHost.innerHTML = '<div class="org-empty">Unable to load the selected unit workspace.</div>';
            }).finally(function () {
                setLoading(false);
                refreshIcons();
            });
        }

        function parentOptions(currentUnitId, search) {
            var blocked = currentUnitId ? descendantIds(currentUnitId).concat([String(currentUnitId)]) : [];
            var query = String(search || '').trim().toLowerCase();
            return allUnits.filter(function (unit) {
                if (blocked.indexOf(String(unit.id)) >= 0) return false;
                // Only active/planned parents are valid placement targets.
                if (['active', 'planned'].indexOf(String(unit.status || '')) < 0) return false;
                if (!query) return true;
                return [unit.name, unit.code, unit.parent_name, labelType(unit.unit_type)].join(' ').toLowerCase().indexOf(query) >= 0;
            });
        }
        function refreshParentSelect(selectId, selectedId, currentUnitId, search) {
            var select = el(selectId);
            if (!select) return;
            var options = parentOptions(currentUnitId, search);
            var html = '<option value="">No parent — top level</option>';
            options.forEach(function (unit) {
                html += '<option value="' + esc(unit.id) + '">' + esc((unit.code ? unit.code + ' — ' : '') + (unit.name || 'Organization unit')) + '</option>';
            });
            select.innerHTML = html;
            if (selectedId && options.some(function (unit) { return String(unit.id) === String(selectedId); })) select.value = String(selectedId);
            else if (!selectedId) select.value = '';
        }
        function refreshParentOptions(selectedId, currentUnitId) {
            refreshParentSelect('orgFieldParent', selectedId, currentUnitId, el('orgParentSearch').value || '');
            refreshParentSelect('orgMoveParent', selectedId, currentUnitId, el('orgMoveParentSearch').value || '');
        }
        function employeeId(row) { return Number(row.employee_id || row.id || row.user_id || 0); }
        function employeeLabel(row) {
            var id = employeeId(row);
            var name = row.display_name || row.full_name || [row.first_name || '', row.last_name || ''].join(' ').trim() || ('Employee ' + id);
            var meta = [row.employee_code || '', row.department_name || '', row.designation_name || ''].filter(Boolean).join(' · ');
            return name + (meta ? ' — ' + meta : '');
        }
        function refreshHeadOptions(selectedId, search) {
            var select = el('orgFieldHead');
            if (!select) return;
            var query = String(search || '').trim().toLowerCase();
            var rows = employeeOptions.filter(function (row) { return !query || employeeLabel(row).toLowerCase().indexOf(query) >= 0; });
            var html = '<option value="">No head assigned</option>';
            rows.forEach(function (row) {
                var id = employeeId(row);
                if (!id) return;
                html += '<option value="' + esc(id) + '">' + esc(employeeLabel(row)) + '</option>';
            });
            select.innerHTML = html;
            if (selectedId && rows.some(function (row) { return String(employeeId(row)) === String(selectedId); })) select.value = String(selectedId);
            else if (!selectedId) select.value = '';
        }

        var drawerStepKeys = [];
        var drawerStepIndex = 0;
        var drawerSectionMap = {
            identity: { label: 'Basics' },
            placement: { label: 'Placement' },
            leadership: { label: 'Leadership' },
            description: { label: 'Description' },
            move: { label: 'Move' }
        };

        function drawerSections() {
            return {
                identity: page.querySelector('[data-form-section="identity"]'),
                placement: page.querySelector('[data-form-section="placement"]'),
                leadership: page.querySelector('[data-form-section="leadership"]'),
                description: page.querySelector('[data-form-section="description"]'),
                move: page.querySelector('[data-form-section="move"]')
            };
        }

        function renderDrawerSteps() {
            var nav = el('orgDrawerSteps');
            if (!nav) return;
            if (drawerStepKeys.length <= 1) { nav.hidden = true; nav.innerHTML = ''; return; }
            nav.hidden = false;
            nav.innerHTML = drawerStepKeys.map(function (key, index) {
                var meta = drawerSectionMap[key] || { label: key };
                return '<button type="button" class="org-drawer-step' + (index === drawerStepIndex ? ' is-active' : '') + '" data-drawer-step="' + esc(index) + '">' +
                    '<span class="org-drawer-step-index">' + esc(index + 1) + '</span>' +
                    '<span>' + esc(meta.label) + '</span></button>';
            }).join('');
        }

        function showDrawerStep(index) {
            if (!drawerStepKeys.length) return;
            drawerStepIndex = Math.max(0, Math.min(Number(index) || 0, drawerStepKeys.length - 1));
            var sections = drawerSections();
            Object.keys(sections).forEach(function (key) { sections[key].hidden = drawerStepKeys.indexOf(key) < 0 || key !== drawerStepKeys[drawerStepIndex]; });
            renderDrawerSteps();
            var back = el('orgDrawerBack');
            if (back) back.hidden = drawerStepKeys.length <= 1 || drawerStepIndex === 0;
            var submit = el('orgDrawerSubmit');
            var mode = el('orgFieldMode').value;
            var finalStep = drawerStepIndex === drawerStepKeys.length - 1;
            if ((mode === 'create' || mode === 'edit') && !finalStep) {
                submit.innerHTML = '<span>Next</span><i data-lucide="arrow-right"></i>';
            } else if (mode === 'create') {
                submit.innerHTML = '<i data-lucide="plus"></i><span>Create unit</span>';
            } else if (mode === 'edit') {
                submit.innerHTML = '<i data-lucide="save"></i><span>Save changes</span>';
            } else if (mode === 'move') {
                submit.innerHTML = '<i data-lucide="move"></i><span>Move unit</span>';
            } else if (mode === 'head') {
                submit.innerHTML = '<i data-lucide="user-round-check"></i><span>Update head</span>';
            }
            var form = el('orgDrawerForm');
            if (form) form.scrollTop = 0;
            refreshIcons();
        }

        function validateDrawerStep() {
            var key = drawerStepKeys[drawerStepIndex];
            if (key === 'identity') {
                if (!el('orgFieldCode').value.trim() || !el('orgFieldName').value.trim()) {
                    showToast('Unit code and name are required before continuing.', true);
                    return false;
                }
            }
            return true;
        }

        function setDrawerMode(mode, unit) {
            var sections = drawerSections();
            var title = el('orgDrawerTitle');
            var subtitle = el('orgDrawerSubtitle');
            Object.keys(sections).forEach(function (key) { sections[key].hidden = true; });
            page.querySelector('[data-head-reason]').hidden = true;

            if (mode === 'create') {
                drawerStepKeys = ['identity', 'placement', 'leadership', 'description'];
                title.textContent = unit && unit.parent_id ? 'Add child unit' : 'Add organization unit';
                subtitle.textContent = unit && unit.parent_id ? 'Create a new unit beneath the selected parent.' : 'Create a new top-level or nested organization unit.';
            } else if (mode === 'edit') {
                drawerStepKeys = ['identity', 'leadership', 'description'];
                title.textContent = 'Edit organization unit';
                subtitle.textContent = 'Update the unit details without changing its structural parent.';
            } else if (mode === 'move') {
                drawerStepKeys = ['move'];
                title.textContent = 'Move organization unit';
                subtitle.textContent = 'Change the structural parent with an audited reason.';
            } else if (mode === 'head') {
                drawerStepKeys = ['leadership'];
                title.textContent = 'Assign organization head';
                subtitle.textContent = 'Choose the structural owner for this organization unit.';
                page.querySelector('[data-head-reason]').hidden = false;
            } else {
                drawerStepKeys = ['identity'];
            }
            drawerStepIndex = 0;
            showDrawerStep(0);
        }

        function openDrawer(mode, seed) {
            var unit = seed && seed.id ? unitById(seed.id) || seed : seed || {};
            el('orgFieldMode').value = mode;
            el('orgFieldUnitId').value = unit.id || '';
            el('orgFieldCode').value = unit.code || '';
            el('orgFieldName').value = unit.name || '';
            el('orgFieldType').value = unit.unit_type || (mode === 'create' && unit.parent_id ? 'team' : 'company');
            el('orgFieldBranch').value = unit.branch_id || '';
            el('orgFieldStatus').value = unit.status || 'active';
            el('orgFieldDesc').value = unit.description || '';
            el('orgParentSearch').value = '';
            el('orgMoveParentSearch').value = '';
            el('orgHeadSearch').value = '';
            el('orgFieldHeadReason').value = '';
            el('orgFieldReason').value = '';
            el('orgFieldEffective').value = '';

            var parentId = unit.parent_id || '';
            refreshParentSelect('orgFieldParent', parentId, unit.id || '', '');
            refreshParentSelect('orgMoveParent', parentId, unit.id || '', '');
            refreshHeadOptions(unit.head_employee_id || '', '');
            el('orgMoveUnitName').textContent = unit.name || 'Organization unit';
            el('orgMoveCurrentParent').textContent = unit.parent_name || 'Top level';
            setDrawerMode(mode, unit);

            el('orgDrawer').hidden = false;
            el('orgDrawer').setAttribute('aria-hidden', 'false');
            el('orgDrawerBackdrop').hidden = false;
            document.body.classList.add('drawer-open');
        }
        function closeDrawer() {
            el('orgDrawer').hidden = true;
            el('orgDrawer').setAttribute('aria-hidden', 'true');
            el('orgDrawerBackdrop').hidden = true;
            document.body.classList.remove('drawer-open');
        }

        function openConfirm(config) {
            config = config || {};
            confirmCallback = typeof config.onConfirm === 'function' ? config.onConfirm : null;
            el('orgConfirmTitle').textContent = config.title || 'Confirm action';
            el('orgConfirmText').textContent = config.message || 'Review this action before continuing.';
            el('orgConfirmAction').textContent = config.confirmLabel || 'Continue';
            el('orgConfirmReason').value = '';
            el('orgConfirmReasonWrap').hidden = !config.showReason;
            el('orgConfirmModal').hidden = false;
            el('orgModalBackdrop').hidden = false;
        }
        function closeConfirm() {
            el('orgConfirmModal').hidden = true;
            el('orgModalBackdrop').hidden = true;
            confirmCallback = null;
        }

        function saveDrawer() {
            var mode = el('orgFieldMode').value;
            var unitId = Number(el('orgFieldUnitId').value || 0);
            var payload = {
                code: el('orgFieldCode').value.trim(),
                name: el('orgFieldName').value.trim(),
                unit_type: el('orgFieldType').value,
                parent_id: el('orgFieldParent').value || null,
                branch_id: el('orgFieldBranch').value || null,
                head_employee_id: el('orgFieldHead').value || null,
                status: el('orgFieldStatus').value,
                description: el('orgFieldDesc').value.trim()
            };
            var request;
            if (mode === 'create') {
                if (!payload.code || !payload.name) { showToast('Unit code and name are required.', true); return; }
                request = api('POST', '/units/store', payload);
            } else if (mode === 'edit') {
                if (!unitId || !payload.code || !payload.name) { showToast('Unit code and name are required.', true); return; }
                request = api('POST', '/units/update/' + unitId, payload);
            } else if (mode === 'move') {
                var reason = el('orgFieldReason').value.trim();
                if (!unitId || !reason) { showToast('A reason is required to move an organization unit.', true); return; }
                request = api('POST', '/units/move/' + unitId, {
                    parent_id: el('orgMoveParent').value || null,
                    effective_from: el('orgFieldEffective').value || null,
                    reason: reason
                });
            } else if (mode === 'head') {
                if (!unitId) return;
                request = api('POST', '/units/head/' + unitId, {
                    head_employee_id: el('orgFieldHead').value || 0,
                    reason: el('orgFieldHeadReason').value.trim()
                });
            } else {
                return;
            }

            setLoading(true);
            request.then(function (response) {
                if (!response.ok || !response.json || !response.json.success) {
                    throw new Error((response.json && response.json.message) || 'Unable to save organization changes.');
                }
                var result = response.json.data || {};
                if (result.unit_id) selectedUnitId = Number(result.unit_id);
                closeDrawer();
                showToast(response.json.message || 'Organization updated.', false);
                return loadOrganization({ silent: true });
            }).catch(function (error) {
                showToast(error.message || 'Organization update failed.', true);
            }).finally(function () { setLoading(false); });
        }

        function updateUnitStatus(unit, action, reason) {
            if (!unit) return;
            setLoading(true);
            api('POST', '/units/' + action + '/' + unit.id, { reason: reason || '' }).then(function (response) {
                if (!response.ok || !response.json || !response.json.success) {
                    throw new Error((response.json && response.json.message) || 'Status update failed.');
                }
                showToast(response.json.message || 'Status updated.', false);
                return loadOrganization({ silent: true });
            }).catch(function (error) {
                showToast(error.message || 'Status update failed.', true);
            }).finally(function () { setLoading(false); });
        }

        function syncDepartmentMasters(applyWrite) {
            setLoading(true);
            var payload = applyWrite ? { confirm_apply: 1 } : {};
            api('POST', '/bootstrap-departments', payload).then(function (response) {
                if (!response.ok || !response.json || !response.json.success) {
                    throw new Error((response.json && response.json.message) || 'Unable to review department masters.');
                }
                var data = response.json.data || {};
                var status = data.status || {};
                bootstrapState.mapped_count = Number(status.mapped_count || bootstrapState.mapped_count || 0);
                bootstrapState.department_count = Number(status.department_count || bootstrapState.department_count || 0);
                bootstrapState.unmapped_count = Number(status.unmapped_count || 0);
                var msg = response.json.message || 'Department master review complete.';
                if (data.warning) {
                    msg += ' ' + data.warning;
                }
                if (data.preview && Number(data.would_create || 0) > 0) {
                    openConfirm({
                        title: 'Apply department master sync?',
                        message: 'Preview found ' + String(data.would_create) + ' unmapped department(s). Applying will create organization units. Demo/E2E departments may be imported. This changes organization data.',
                        confirmLabel: 'Apply sync',
                        showReason: false,
                        onConfirm: function () { syncDepartmentMasters(true); }
                    });
                }
                showToast(msg, false);
                return loadOrganization({ silent: true });
            }).catch(function (error) {
                showToast(error.message || 'Department master review failed.', true);
            }).finally(function () { setLoading(false); });
        }

        page.addEventListener('click', function (event) {
            var tab = event.target.closest('[data-org-tab]');
            if (tab) {
                switchTab(tab.getAttribute('data-org-tab'));
                return;
            }
            var row = event.target.closest('[data-unit-select]');
            if (row) {
                selectUnit(row.getAttribute('data-unit-select'));
                return;
            }
            var jump = event.target.closest('[data-jump-unit]');
            if (jump) {
                selectUnit(jump.getAttribute('data-jump-unit'));
                return;
            }
            var detailAction = event.target.closest('[data-detail-act]');
            if (detailAction) {
                var unit = unitById(selectedUnitId);
                if (!unit) return;
                var action = detailAction.getAttribute('data-detail-act');
                if (action === 'child') {
                    if (String(unit.status || '') !== 'active') {
                        showToast('Activate this unit before adding child units.', true);
                        return;
                    }
                    openDrawer('create', { parent_id: unit.id, branch_id: unit.branch_id || '', unit_type: 'department', status: 'active' });
                }
                if (action === 'edit') openDrawer('edit', unit);
                if (action === 'move') openDrawer('move', unit);
                if (action === 'head') openDrawer('head', unit);
                if (action === 'deactivate') {
                    var activeKids = childUnits(unit.id).filter(function (c) { return String(c.status || '') === 'active'; }).length;
                    openConfirm({
                        title: 'Deactivate ' + (unit.name || 'organization unit') + '?',
                        message: activeKids
                            ? ('This unit still has ' + activeKids + ' active child unit(s). Deactivate or move those children first — the server will refuse this action until the hierarchy is clean.')
                            : 'The unit remains in history but will no longer appear in the Active filter. Existing employee seat assignments are not deleted. Prefer Positions & Workforce for people moves.',
                        confirmLabel: 'Deactivate unit',
                        showReason: true,
                        onConfirm: function (reason) { updateUnitStatus(unit, 'deactivate', reason); }
                    });
                }
                if (action === 'activate') {
                    openConfirm({
                        title: 'Activate ' + (unit.name || 'organization unit') + '?',
                        message: 'This unit will become available again for current organization use.',
                        confirmLabel: 'Activate unit',
                        showReason: true,
                        onConfirm: function (reason) { updateUnitStatus(unit, 'activate', reason); }
                    });
                }
                return;
            }
            var chartOpen = event.target.closest('[data-chart-open]');
            if (chartOpen) {
                selectChartUnit(chartOpen.getAttribute('data-chart-open'));
                return;
            }
            var chartAction = event.target.closest('[data-chart-action]');
            if (chartAction) {
                var chartUnitId = Number(chartAction.getAttribute('data-unit-id') || 0);
                var chartUnit = unitById(chartUnitId);
                if (!chartUnit) return;
                if (chartAction.getAttribute('data-chart-action') === 'structure') {
                    selectUnit(chartUnitId, { switchToStructure: true });
                } else if (chartAction.getAttribute('data-chart-action') === 'edit') {
                    openDrawer('edit', chartUnit);
                }
                return;
            }
            var chartToggle = event.target.closest('[data-chart-toggle]');
            if (chartToggle) {
                event.preventDefault();
                event.stopPropagation();
                var chartId = chartToggle.getAttribute('data-chart-toggle');
                chartCollapsed[chartId] = !chartCollapsed[chartId];
                renderChart();
                return;
            }
            var reportRow = event.target.closest('[data-report-unit]');
            if (reportRow) {
                selectUnit(reportRow.getAttribute('data-report-unit'), { switchToStructure: true });
            }
        });

        el('orgSearch').addEventListener('input', renderNavigator);
        el('orgFilterType').addEventListener('change', alignStructureSelectionToFilters);
        el('orgFilterBranch').addEventListener('change', alignStructureSelectionToFilters);
        el('orgFilterStatus').addEventListener('change', alignStructureSelectionToFilters);
        el('orgChartSearch').addEventListener('input', renderChart);
        el('orgChartBranch').addEventListener('change', renderChart);
        el('orgChartStatus').addEventListener('change', function () { renderChart({ fit: true }); });
        el('orgReportingSearch').addEventListener('input', renderReporting);
        el('orgReportingStatus').addEventListener('change', renderReporting);
        el('orgParentSearch').addEventListener('input', function () {
            refreshParentSelect('orgFieldParent', el('orgFieldParent').value || '', el('orgFieldUnitId').value || '', this.value || '');
        });
        el('orgMoveParentSearch').addEventListener('input', function () {
            refreshParentSelect('orgMoveParent', el('orgMoveParent').value || '', el('orgFieldUnitId').value || '', this.value || '');
        });
        el('orgHeadSearch').addEventListener('input', function () {
            refreshHeadOptions(el('orgFieldHead').value || '', this.value || '');
        });

        el('orgAddRootBtn').addEventListener('click', function () { openDrawer('create', { unit_type: 'company', status: 'active' }); });
        el('orgHealthAction').addEventListener('click', function () { openDrawer('create', { unit_type: 'company', status: 'active' }); });
        el('orgRefreshBtn').addEventListener('click', function () { Promise.all([loadPositionsContext(), loadOrganization()]).then(function () { renderDetail(); renderChart(); }); });
        el('orgSyncBtn').addEventListener('click', function () {
            openConfirm({
                title: 'Review department master sync?',
                message: 'This first runs a preview. No organization units are created until you explicitly confirm Apply. Prefer the approved Arctic Fox hierarchy over bulk department import.',
                confirmLabel: 'Run preview',
                showReason: false,
                onConfirm: function () { syncDepartmentMasters(false); }
            });
        });
        el('orgChartExpand').addEventListener('click', function () { chartCollapsed = {}; renderChart(); });
        el('orgChartCollapse').addEventListener('click', function () {
            chartCollapsed = {};
            allUnits.forEach(function (unit) { if (childUnits(unit.id).length) chartCollapsed[unit.id] = true; });
            renderChart();
        });
        el('orgChartZoomOut').addEventListener('click', function () { setChartScale(chartScale - 0.1); });
        el('orgChartZoomIn').addEventListener('click', function () { setChartScale(chartScale + 0.1); });
        el('orgChartFit').addEventListener('click', fitChart);
        el('orgChartInspectorClose').addEventListener('click', closeChartInspector);

        el('orgDrawerClose').addEventListener('click', closeDrawer);
        el('orgDrawerCancel').addEventListener('click', closeDrawer);
        el('orgDrawerBackdrop').addEventListener('click', closeDrawer);
        el('orgDrawerBack').addEventListener('click', function () { showDrawerStep(drawerStepIndex - 1); });
        el('orgDrawerSubmit').addEventListener('click', function () {
            var mode = el('orgFieldMode').value;
            var isWizard = mode === 'create' || mode === 'edit';
            var isFinal = drawerStepIndex === drawerStepKeys.length - 1;
            if (isWizard && !isFinal) {
                if (!validateDrawerStep()) return;
                showDrawerStep(drawerStepIndex + 1);
                return;
            }
            saveDrawer();
        });
        el('orgDrawerSteps').addEventListener('click', function (event) {
            var step = event.target.closest('[data-drawer-step]');
            if (!step) return;
            var targetIndex = Number(step.getAttribute('data-drawer-step') || 0);
            if (targetIndex > drawerStepIndex && !validateDrawerStep()) return;
            showDrawerStep(targetIndex);
        });
        el('orgDrawerForm').addEventListener('submit', function (event) {
            event.preventDefault();
            el('orgDrawerSubmit').click();
        });

        el('orgConfirmCancel').addEventListener('click', closeConfirm);
        el('orgModalBackdrop').addEventListener('click', closeConfirm);
        el('orgConfirmAction').addEventListener('click', function () {
            var callback = confirmCallback;
            var reason = el('orgConfirmReason').value.trim();
            closeConfirm();
            if (callback) callback(reason);
        });

        document.addEventListener('keydown', function (event) {
            if (event.key !== 'Escape') return;
            if (!el('orgConfirmModal').hidden) closeConfirm();
            else if (!el('orgDrawer').hidden) closeDrawer();
        });

        Promise.all([loadEmployees(), loadPositionsContext(), loadReportingNote()]).then(function () {
            return loadOrganization({ silent: true });
        }).then(function () {
            refreshIcons();
        });
    })();
    </script>
</section>
