<?php
/**
 * Appraisal Dashboard — role-aware Overview + Analytics.
 * PHP 7.4.33 compatible.
 */
if (!function_exists('hrms_ad_e')) {
    function hrms_ad_e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

$workspace = isset($appraisal_workspace) && is_array($appraisal_workspace)
    ? $appraisal_workspace
    : array();
$tabs = isset($workspace['tabs']) && is_array($workspace['tabs'])
    ? $workspace['tabs']
    : array();
$activeTab = (string) ($workspace['active_tab'] ?? 'overview');
$allowedTabs = array();

foreach ($tabs as $tab) {
    if (!empty($tab['id'])) {
        $allowedTabs[(string) $tab['id']] = true;
    }
}

if (empty($allowedTabs)) {
    $allowedTabs = array('overview' => true, 'analytics' => true);
}

if ($activeTab === '' || empty($allowedTabs[$activeTab])) {
    $tabKeys = array_keys($allowedTabs);
    $activeTab = !empty($tabKeys[0]) ? (string) $tabKeys[0] : 'overview';
}

$tabLabels = array(
    'overview' => 'Overview',
    'analytics' => 'Analytics',
);
$tabIcons = array(
    'overview' => 'gauge',
    'analytics' => 'chart-column',
);
$baseUrl = rtrim(site_url(), '/');
$overviewEndpoint = $baseUrl . '/hrms/admin/appraisals/overview-data';
$analyticsEndpoints = array(
    'data' => $baseUrl . '/hrms/admin/appraisals/reports-data',
    'export' => $baseUrl . '/hrms/admin/appraisals/reports/export',
);
?>
<section
    class="erp-page appraisal-dashboard-page"
    data-ad-page
    data-ad-active="<?= hrms_ad_e($activeTab); ?>"
    data-ad-route="appraisal-dashboard"
>
    <style>
        .appraisal-dashboard-page {
            width: 100%;
            max-width: 1440px;
            margin: 0 auto;
            gap: 1rem;
            overflow-x: clip;
            color: var(--ems-text);
            font-family: "Outfit", var(--ems-font, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif);
        }
        .appraisal-dashboard-page *,
        .appraisal-dashboard-page *::before,
        .appraisal-dashboard-page *::after {
            min-width: 0;
            box-sizing: border-box;
        }
        .appraisal-dashboard-page i[data-lucide],
        .appraisal-dashboard-page svg {
            width: 16px;
            height: 16px;
            stroke-width: 2;
            flex: 0 0 auto;
        }
        .appraisal-dashboard-page .ad-hero-copy {
            display: flex;
            align-items: flex-start;
            gap: .875rem;
        }
        .appraisal-dashboard-page .ad-hero-icon {
            width: 2.5rem;
            height: 2.5rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-purple);
            background: var(--ems-purple-soft);
            flex: 0 0 auto;
        }
        .appraisal-dashboard-page .ad-tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 6px;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }
        .appraisal-dashboard-page .ad-tab {
            min-height: 34px;
            padding: 0 12px;
            border: 0;
            border-radius: 6px;
            background: transparent;
            color: var(--ems-muted);
            font: inherit;
            font-size: .8125rem;
            font-weight: 500;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .4rem;
            transition: background .16s ease, color .16s ease;
        }
        .appraisal-dashboard-page .ad-tab:hover {
            color: var(--ems-primary);
            background: var(--ems-control-hover-bg);
        }
        .appraisal-dashboard-page .ad-tab.is-active {
            color: var(--ems-surface);
            background: var(--ems-primary-gradient);
        }
        .appraisal-dashboard-page .ad-content {
            display: grid;
            gap: 1rem;
        }
        .appraisal-dashboard-page .ad-toast {
            position: fixed;
            right: 1rem;
            bottom: 1rem;
            z-index: 150;
            max-width: min(24rem, calc(100vw - 2rem));
            padding: .75rem .875rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            color: var(--ems-text-deep);
            box-shadow: var(--ems-shadow-card-hover);
            font-size: .78rem;
            font-weight: 500;
            line-height: 1.45;
            opacity: 0;
            visibility: hidden;
            transform: translateY(.5rem);
            transition: opacity .16s ease, transform .16s ease, visibility .16s ease;
        }
        .appraisal-dashboard-page .ad-toast.is-visible {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }
        .appraisal-dashboard-page .ad-toast.is-error {
            color: var(--ems-red);
            border-color: var(--ems-red);
            background: var(--ems-red-soft);
        }

        .appraisal-dashboard-page .ao-row-icon {
            width: 2.15rem;
            height: 2.15rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-blue);
            background: var(--ems-blue-soft);
            flex: 0 0 auto;
        }
        .appraisal-dashboard-page .ao-row-icon.is-green {
            color: var(--ems-green);
            background: var(--ems-green-soft);
        }
        .appraisal-dashboard-page .ao-row-icon.is-orange {
            color: var(--ems-orange);
            background: var(--ems-orange-soft);
        }
        .appraisal-dashboard-page .ao-row-icon.is-purple {
            color: var(--ems-purple);
            background: var(--ems-purple-soft);
        }
        .appraisal-dashboard-page .ao-primary-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(320px, .95fr);
            gap: 1rem;
            align-items: stretch;
        }
        .appraisal-dashboard-page .ao-panel {
            min-height: 27rem;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }
        .appraisal-dashboard-page .ao-panel-body {
            flex: 1;
            min-height: 0;
            padding: .85rem;
            display: flex;
            flex-direction: column;
            gap: .75rem;
        }
        .appraisal-dashboard-page .ao-scroll-list {
            flex: 1;
            min-height: 0;
            max-height: 22rem;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: .2rem;
            display: grid;
            gap: .55rem;
            align-content: start;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control) transparent;
            overscroll-behavior: contain;
        }
        .appraisal-dashboard-page .ao-scroll-list::-webkit-scrollbar {
            width: 5px;
        }
        .appraisal-dashboard-page .ao-scroll-list::-webkit-scrollbar-thumb {
            border-radius: 5px;
            background: var(--ems-border-control);
        }
        .appraisal-dashboard-page .ao-action-item,
        .appraisal-dashboard-page .ao-activity-item {
            width: 100%;
            padding: .78rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            color: var(--ems-text-deep);
            display: grid;
            grid-template-columns: auto minmax(0, 1fr) auto;
            align-items: start;
            gap: .65rem;
            text-align: left;
            font: inherit;
            text-decoration: none;
            cursor: pointer;
            transition: border-color .16s ease, background .16s ease, box-shadow .16s ease;
        }
        .appraisal-dashboard-page .ao-action-item:hover,
        .appraisal-dashboard-page .ao-action-item:focus-visible,
        .appraisal-dashboard-page .ao-activity-item:hover,
        .appraisal-dashboard-page .ao-activity-item:focus-visible {
            outline: 0;
            border-color: var(--ems-border-focus);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }
        .appraisal-dashboard-page .ao-row-copy {
            display: grid;
            gap: .18rem;
        }
        .appraisal-dashboard-page .ao-row-copy strong {
            color: var(--ems-text-deep);
            font-size: .82rem;
            font-weight: 600;
            line-height: 1.35;
        }
        .appraisal-dashboard-page .ao-row-copy span {
            color: var(--ems-muted);
            font-size: .72rem;
            font-weight: 500;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }
        .appraisal-dashboard-page .ao-row-arrow {
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 6px;
            display: grid;
            place-items: center;
            color: var(--ems-muted);
            background: var(--ems-surface);
            border: 1px solid var(--ems-border-light);
        }
        .appraisal-dashboard-page .ao-cycle-summary {
            padding: .85rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: grid;
            gap: .7rem;
        }
        .appraisal-dashboard-page .ao-cycle-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: .75rem;
        }
        .appraisal-dashboard-page .ao-cycle-head h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: .95rem;
            font-weight: 600;
            line-height: 1.3;
        }
        .appraisal-dashboard-page .ao-cycle-head p {
            margin: .2rem 0 0;
            color: var(--ems-muted);
            font-size: .72rem;
            font-weight: 500;
            line-height: 1.45;
        }
        .appraisal-dashboard-page .ao-cycle-metrics {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .5rem;
        }
        .appraisal-dashboard-page .ao-cycle-metric {
            padding: .62rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 6px;
            background: var(--ems-surface);
            display: grid;
            gap: .18rem;
        }
        .appraisal-dashboard-page .ao-cycle-metric span {
            color: var(--ems-muted);
            font-size: .65rem;
            font-weight: 600;
            letter-spacing: .03em;
            text-transform: uppercase;
        }
        .appraisal-dashboard-page .ao-cycle-metric strong {
            color: var(--ems-text-deep);
            font-size: .9rem;
            font-weight: 600;
            line-height: 1.25;
        }
        .appraisal-dashboard-page .ao-stage-list {
            display: grid;
            gap: .56rem;
        }
        .appraisal-dashboard-page .ao-stage-row {
            display: grid;
            gap: .3rem;
        }
        .appraisal-dashboard-page .ao-stage-copy {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: .75rem;
        }
        .appraisal-dashboard-page .ao-stage-copy strong,
        .appraisal-dashboard-page .ao-stage-copy span {
            font-size: .72rem;
            font-weight: 600;
        }
        .appraisal-dashboard-page .ao-stage-copy strong {
            color: var(--ems-text-deep);
        }
        .appraisal-dashboard-page .ao-stage-copy span {
            color: var(--ems-muted);
            white-space: nowrap;
        }
        .appraisal-dashboard-page .ao-stage-progress {
            width: 100%;
            height: .48rem;
            border: 0;
            border-radius: 5px;
            overflow: hidden;
            background: var(--ems-surface);
            accent-color: var(--ems-primary);
        }
        .appraisal-dashboard-page .ao-stage-progress::-webkit-progress-bar {
            border: 1px solid var(--ems-border-light);
            border-radius: 5px;
            background: var(--ems-surface);
        }
        .appraisal-dashboard-page .ao-stage-progress::-webkit-progress-value {
            border-radius: 5px;
            background: var(--ems-primary-gradient);
        }
        .appraisal-dashboard-page .ao-stage-progress::-moz-progress-bar {
            border-radius: 5px;
            background: var(--ems-primary);
        }
        .appraisal-dashboard-page .ao-activity-card {
            min-height: 22rem;
            overflow: hidden;
        }
        .appraisal-dashboard-page .ao-segments {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            padding: 6px;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
        }
        .appraisal-dashboard-page .ao-segment {
            min-height: 32px;
            padding: 0 10px;
            border: 1px solid transparent;
            border-radius: 6px;
            background: transparent;
            color: var(--ems-muted);
            font: inherit;
            font-size: .75rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: .35rem;
            transition: color .16s ease, background .16s ease, border-color .16s ease;
        }
        .appraisal-dashboard-page .ao-segment:hover {
            color: var(--ems-primary);
            background: var(--ems-control-hover-bg);
        }
        .appraisal-dashboard-page .ao-segment.is-active {
            color: var(--ems-primary);
            border-color: var(--ems-border-focus);
            background: var(--ems-blue-soft);
        }
        .appraisal-dashboard-page .ao-activity-body {
            padding: .85rem;
            display: grid;
            gap: .7rem;
        }
        .appraisal-dashboard-page .ao-activity-list {
            max-height: 18rem;
        }
        .appraisal-dashboard-page .ao-empty {
            min-height: 9rem;
            padding: 1.25rem;
            border: 1px dashed var(--ems-border-control);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            color: var(--ems-muted);
            display: grid;
            place-items: center;
            text-align: center;
            font-size: .78rem;
            font-weight: 500;
            line-height: 1.5;
        }

        .appraisal-dashboard-page .an-toolbar {
            display: grid;
            grid-template-columns: minmax(220px, 1fr) auto;
            gap: .65rem;
            align-items: end;
        }
        .appraisal-dashboard-page .an-pipeline {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: .75rem;
        }
        .appraisal-dashboard-page .an-pipeline-card {
            min-height: 5rem;
            padding: .85rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
            display: grid;
            gap: .25rem;
        }
        .appraisal-dashboard-page .an-pipeline-card span {
            color: var(--ems-muted);
            font-size: .7rem;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .appraisal-dashboard-page .an-pipeline-card strong {
            color: var(--ems-text-deep);
            font-size: 1.25rem;
            font-weight: 600;
            line-height: 1;
        }
        .appraisal-dashboard-page .an-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 1rem;
        }
        .appraisal-dashboard-page .an-grid .is-wide {
            grid-column: 1 / -1;
        }
        .appraisal-dashboard-page .an-table-wrap {
            width: 100%;
            max-height: 24rem;
            overflow: auto;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control) transparent;
        }
        .appraisal-dashboard-page .an-table {
            width: 100%;
            min-width: 420px;
            border-collapse: collapse;
        }
        .appraisal-dashboard-page .an-table th,
        .appraisal-dashboard-page .an-table td {
            padding: .68rem .75rem;
            border-bottom: 1px solid var(--ems-border-light);
            text-align: left;
            vertical-align: middle;
            color: var(--ems-text-soft);
            font-size: .76rem;
            font-weight: 500;
        }
        .appraisal-dashboard-page .an-table th {
            position: sticky;
            top: 0;
            z-index: 1;
            color: var(--ems-muted);
            background: var(--ems-surface-soft);
            font-size: .68rem;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .appraisal-dashboard-page .an-table tbody tr:last-child td {
            border-bottom: 0;
        }
        .appraisal-dashboard-page .an-table .is-number {
            text-align: right;
            font-variant-numeric: tabular-nums;
        }

        @media (max-width: 1180px) {
            .appraisal-dashboard-page .ao-primary-grid {
                grid-template-columns: 1fr;
            }
            .appraisal-dashboard-page .ao-panel {
                min-height: 24rem;
            }
        }
        @media (max-width: 820px) {
            .appraisal-dashboard-page .an-grid,
            .appraisal-dashboard-page .an-pipeline {
                grid-template-columns: 1fr;
            }
            .appraisal-dashboard-page .an-grid .is-wide {
                grid-column: auto;
            }
        }
        @media (max-width: 680px) {
            .appraisal-dashboard-page .erp-page-hero {
                align-items: stretch;
            }
            .appraisal-dashboard-page .erp-page-actions,
            .appraisal-dashboard-page .erp-page-actions .erp-btn {
                width: 100%;
            }
            .appraisal-dashboard-page .ad-tabs,
            .appraisal-dashboard-page .ao-cycle-metrics,
            .appraisal-dashboard-page .an-toolbar {
                grid-template-columns: 1fr;
            }
            .appraisal-dashboard-page .ad-tabs {
                display: grid;
            }
            .appraisal-dashboard-page .ad-tab {
                width: 100%;
            }
            .appraisal-dashboard-page .ao-action-item,
            .appraisal-dashboard-page .ao-activity-item {
                grid-template-columns: auto minmax(0, 1fr);
            }
            .appraisal-dashboard-page .ao-row-arrow {
                display: none;
            }
            .appraisal-dashboard-page .ao-panel {
                min-height: 22rem;
            }
        }
    
        .appraisal-dashboard-page .ao-leaderboard-card {
            overflow: hidden;
            border-color: var(--ems-border-focus);
        }
        .appraisal-dashboard-page .ao-leaderboard-card > .erp-card-head {
            align-items: center;
        }
        .appraisal-dashboard-page .ao-leaderboard-actions {
            display: flex;
            flex-wrap: wrap;
            gap: .5rem;
            justify-content: flex-end;
        }
        .appraisal-dashboard-page .ao-leaderboard-body {
            padding: .85rem;
            display: grid;
            gap: .75rem;
        }
        .appraisal-dashboard-page .ao-board-metrics {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .55rem;
        }
        .appraisal-dashboard-page .ao-board-metric {
            min-height: 4.25rem;
            padding: .65rem .7rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 6px;
            background: var(--ems-surface-soft);
            display: grid;
            gap: .18rem;
            align-content: center;
        }
        .appraisal-dashboard-page .ao-board-metric span {
            color: var(--ems-muted);
            font-size: .63rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .035em;
        }
        .appraisal-dashboard-page .ao-board-metric strong {
            color: var(--ems-text-deep);
            font-size: .86rem;
            font-weight: 600;
            line-height: 1.35;
            overflow-wrap: anywhere;
        }
        .appraisal-dashboard-page .ao-leaderboard-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.48fr) minmax(250px, .52fr);
            gap: .75rem;
            align-items: stretch;
        }
        .appraisal-dashboard-page .ao-rank-list {
            display: grid;
            gap: .45rem;
            max-height: 29rem;
            overflow-y: auto;
            overflow-x: hidden;
            padding-right: .15rem;
            align-content: start;
            scrollbar-width: thin;
            scrollbar-color: var(--ems-border-control) transparent;
        }
        .appraisal-dashboard-page .ao-rank-list::-webkit-scrollbar { width: 5px; }
        .appraisal-dashboard-page .ao-rank-list::-webkit-scrollbar-thumb {
            border-radius: 5px;
            background: var(--ems-border-control);
        }
        .appraisal-dashboard-page .ao-rank-row {
            min-height: 3.7rem;
            padding: .58rem .68rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: grid;
            grid-template-columns: 2.15rem 2rem minmax(0, 1fr) auto auto;
            gap: .62rem;
            align-items: center;
            transition: background .16s ease, border-color .16s ease, box-shadow .16s ease;
        }
        .appraisal-dashboard-page .ao-rank-row:hover {
            border-color: var(--ems-border-focus);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }
        .appraisal-dashboard-page .ao-rank-no {
            width: 2.15rem;
            height: 2.15rem;
            border-radius: 6px;
            display: grid;
            place-items: center;
            color: var(--ems-primary);
            background: var(--ems-blue-soft);
            font-size: .74rem;
            font-weight: 600;
        }
        .appraisal-dashboard-page .ao-rank-no.is-first { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .appraisal-dashboard-page .ao-rank-no.is-second { color: var(--ems-muted); background: var(--ems-surface); border: 1px solid var(--ems-border-control); }
        .appraisal-dashboard-page .ao-rank-no.is-third { color: var(--ems-purple); background: var(--ems-purple-soft); }
        .appraisal-dashboard-page .ao-rank-avatar {
            width: 2rem;
            height: 2rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-surface);
            background: var(--ems-primary-gradient);
            font-size: .7rem;
            font-weight: 600;
            overflow: hidden;
        }
        .appraisal-dashboard-page .ao-rank-person { display: grid; gap: .12rem; }
        .appraisal-dashboard-page .ao-rank-person strong {
            color: var(--ems-text-deep);
            font-size: .82rem;
            font-weight: 600;
            line-height: 1.3;
        }
        .appraisal-dashboard-page .ao-rank-person span {
            color: var(--ems-muted);
            font-size: .69rem;
            font-weight: 500;
            line-height: 1.35;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .appraisal-dashboard-page .ao-rank-score {
            color: var(--ems-text-deep);
            font-size: .94rem;
            font-weight: 600;
            white-space: nowrap;
        }
        .appraisal-dashboard-page .ao-my-rank {
            min-height: 100%;
            padding: .9rem;
            border: 1px solid var(--ems-border-card);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: grid;
            gap: .75rem;
            align-content: start;
        }
        .appraisal-dashboard-page .ao-my-rank-head {
            display: flex;
            align-items: center;
            gap: .55rem;
        }
        .appraisal-dashboard-page .ao-my-rank-head strong {
            color: var(--ems-text-deep);
            font-size: .88rem;
            font-weight: 600;
        }
        .appraisal-dashboard-page .ao-my-rank-score {
            padding: .75rem;
            border: 1px solid var(--ems-border-focus);
            border-radius: 8px;
            background: var(--ems-surface);
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: .75rem;
        }
        .appraisal-dashboard-page .ao-my-rank-score span {
            color: var(--ems-muted);
            font-size: .68rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .035em;
        }
        .appraisal-dashboard-page .ao-my-rank-score strong {
            display: block;
            margin-top: .2rem;
            color: var(--ems-text-deep);
            font-size: 1.65rem;
            font-weight: 600;
            line-height: 1;
        }
        .appraisal-dashboard-page .ao-my-rank-value {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: .5rem;
        }
        .appraisal-dashboard-page .ao-my-rank-stat {
            padding: .65rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 6px;
            background: var(--ems-surface);
            display: grid;
            gap: .2rem;
        }
        .appraisal-dashboard-page .ao-my-rank-stat span {
            color: var(--ems-muted);
            font-size: .64rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: .03em;
        }
        .appraisal-dashboard-page .ao-my-rank-stat strong {
            color: var(--ems-text-deep);
            font-size: .9rem;
            font-weight: 600;
        }
        .appraisal-dashboard-page .ao-board-empty {
            min-height: 18rem;
            padding: 1.5rem;
            border: 1px dashed var(--ems-border-control);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: grid;
            place-items: center;
            text-align: center;
        }
        .appraisal-dashboard-page .ao-board-empty-copy {
            max-width: 28rem;
            display: grid;
            justify-items: center;
            gap: .5rem;
        }
        .appraisal-dashboard-page .ao-board-empty-icon {
            width: 2.75rem;
            height: 2.75rem;
            border-radius: 8px;
            display: grid;
            place-items: center;
            color: var(--ems-purple);
            background: var(--ems-purple-soft);
        }
        .appraisal-dashboard-page .ao-board-empty strong {
            color: var(--ems-text-deep);
            font-size: .9rem;
            font-weight: 600;
        }
        .appraisal-dashboard-page .ao-board-empty p {
            margin: 0;
            color: var(--ems-muted);
            font-size: .75rem;
            font-weight: 500;
            line-height: 1.5;
        }
        .appraisal-dashboard-page .ao-board-drawer[hidden] { display: none; }
        .appraisal-dashboard-page .ao-board-drawer {
            position: fixed;
            inset: 0;
            z-index: 220;
            background: var(--ems-overlay);
            display: flex;
            justify-content: flex-end;
        }
        .appraisal-dashboard-page .ao-board-panel {
            width: min(680px, 100vw);
            height: 100%;
            border-left: 1px solid var(--ems-border-card);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-drawer, var(--ems-shadow-card-hover));
            display: flex;
            flex-direction: column;
        }
        .appraisal-dashboard-page .ao-board-panel-head {
            padding: .9rem 1rem;
            border-bottom: 1px solid var(--ems-border-light);
            background: var(--ems-surface-soft);
            display: flex;
            justify-content: space-between;
            gap: .75rem;
            align-items: flex-start;
        }
        .appraisal-dashboard-page .ao-board-panel-head h3 {
            margin: 0;
            color: var(--ems-text-deep);
            font-size: 1rem;
            font-weight: 600;
        }
        .appraisal-dashboard-page .ao-board-toolbar {
            padding: .75rem;
            border-bottom: 1px solid var(--ems-border-light);
            display: grid;
            grid-template-columns: minmax(0, 1fr) auto;
            gap: .55rem;
            align-items: end;
        }
        .appraisal-dashboard-page .ao-board-panel-body {
            min-height: 0;
            flex: 1;
            overflow-y: auto;
            padding: .85rem;
        }
        .appraisal-dashboard-page .ao-board-result-count {
            padding: 0 .85rem .6rem;
            color: var(--ems-muted);
            font-size: .72rem;
            font-weight: 600;
        }
        @media (max-width: 1050px) {
            .appraisal-dashboard-page .ao-board-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .appraisal-dashboard-page .ao-leaderboard-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 640px) {
            .appraisal-dashboard-page .ao-board-metrics,
            .appraisal-dashboard-page .ao-board-toolbar { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ao-leaderboard-actions,
            .appraisal-dashboard-page .ao-leaderboard-actions .erp-btn { width: 100%; }
            .appraisal-dashboard-page .ao-rank-row { grid-template-columns: 2.15rem 2rem minmax(0, 1fr) auto; }
            .appraisal-dashboard-page .ao-rank-row .erp-chip { display: none; }
            .appraisal-dashboard-page .ao-rank-person span { white-space: normal; }
        }


        /* Dashboard UI v2 — approved visual hierarchy */
        .appraisal-dashboard-page .ad-page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            padding: .15rem 0 .25rem;
        }
        .appraisal-dashboard-page .ad-page-heading { min-width: 0; display: grid; gap: .28rem; }
        .appraisal-dashboard-page .ad-page-header-actions,
        .appraisal-dashboard-page .ad-card-heading-actions { display: flex; align-items: center; justify-content: flex-end; gap: .5rem; flex-wrap: wrap; }
        .appraisal-dashboard-page .ad-overview-workspace { display: grid; gap: 1rem; }
        .appraisal-dashboard-page .ad-role-focus { order: 1; display: grid; gap: .75rem; }
        .appraisal-dashboard-page .ad-attention-card { order: 2; }
        .appraisal-dashboard-page .ad-dashboard-grid { order: 3; }
        .appraisal-dashboard-page .ad-leaderboard-card { order: 4; }
        .appraisal-dashboard-page .ad-personal-summary { order: 5; }
        .appraisal-dashboard-page .ao-board-drawer { order: 6; }
        .appraisal-dashboard-page .ad-role-focus-hero {
            padding: 1rem; border: 1px solid var(--ems-border-card); border-radius: 8px; background: var(--ems-surface); box-shadow: var(--ems-shadow-card);
            display: grid; grid-template-columns: minmax(0,1fr) auto; gap: 1rem; align-items: center;
        }
        .appraisal-dashboard-page .ad-role-focus-copy { display: grid; gap: .28rem; }
        .appraisal-dashboard-page .ad-role-focus-eyebrow { color: var(--ems-muted); font-size: .64rem; font-weight: 600; text-transform: uppercase; letter-spacing: .055em; }
        .appraisal-dashboard-page .ad-role-focus-title { margin: 0; color: var(--ems-text-deep); font-size: 1.02rem; font-weight: 600; line-height: 1.35; }
        .appraisal-dashboard-page .ad-role-focus-message { margin: 0; color: var(--ems-muted); font-size: .76rem; line-height: 1.5; }
        .appraisal-dashboard-page .ad-role-focus-meta { display: flex; flex-wrap: wrap; gap: .45rem; margin-top: .25rem; }
        .appraisal-dashboard-page .ad-role-focus-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: .45rem; }
        .appraisal-dashboard-page .ad-role-metrics { display: grid; grid-template-columns: repeat(4,minmax(0,1fr)); gap: .65rem; }
        .appraisal-dashboard-page .ad-role-metric {
            min-height: 5rem; padding: .72rem .78rem; border: 1px solid var(--ems-border-light); border-radius: 8px; background: var(--ems-surface);
            display: grid; gap: .16rem; align-content: center; box-shadow: var(--ems-shadow-card);
        }
        .appraisal-dashboard-page .ad-role-metric span { color: var(--ems-muted); font-size: .62rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
        .appraisal-dashboard-page .ad-role-metric strong { color: var(--ems-text-deep); font-size: 1.12rem; font-weight: 600; }
        .appraisal-dashboard-page .ad-role-metric small { color: var(--ems-muted); font-size: .65rem; line-height: 1.35; }
        .appraisal-dashboard-page .ad-role-metric.is-alert { border-color: var(--ems-border-focus); }
        .appraisal-dashboard-page .ad-card-heading { display: flex; align-items: flex-start; justify-content: space-between; gap: .8rem; flex-wrap: wrap; padding-bottom: .875rem; border-bottom: 1px solid var(--ems-border-light); }
        .appraisal-dashboard-page .ad-card-heading-copy { min-width: 0; display: flex; align-items: flex-start; gap: .65rem; }
        .appraisal-dashboard-page .ad-section-icon { width: 2.15rem; height: 2.15rem; border-radius: 8px; display: grid; place-items: center; flex: 0 0 auto; }
        .appraisal-dashboard-page .ad-section-icon-purple { color: var(--ems-purple); background: var(--ems-purple-soft); }
        .appraisal-dashboard-page .ad-section-icon-orange { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .appraisal-dashboard-page .ad-section-icon-blue { color: var(--ems-blue); background: var(--ems-blue-soft); }
        .appraisal-dashboard-page .ad-section-icon-green { color: var(--ems-green); background: var(--ems-green-soft); }
        .appraisal-dashboard-page .ad-leaderboard-card,
        .appraisal-dashboard-page .ad-attention-card,
        .appraisal-dashboard-page .ad-activity-card,
        .appraisal-dashboard-page .ad-cycle-card { padding: 1rem 1.125rem; }
        .appraisal-dashboard-page .ao-board-metrics { margin: .875rem 0; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .625rem; }
        .appraisal-dashboard-page .ao-board-metric { min-height: 4.6rem; padding: .72rem .8rem; border: 1px solid var(--ems-border-light); border-radius: 8px; background: var(--ems-surface-soft); box-shadow: none; }
        .appraisal-dashboard-page .ao-board-metric span { color: var(--ems-muted); font-size: .68rem; font-weight: 600; letter-spacing: .035em; text-transform: uppercase; }
        .appraisal-dashboard-page .ao-board-metric strong { margin-top: .28rem; color: var(--ems-text-deep); font-size: .98rem; font-weight: 600; line-height: 1.25; }
        .appraisal-dashboard-page .ad-table-wrap { width: 100%; overflow-x: auto; border: 1px solid var(--ems-border-light); border-radius: 8px; }
        .appraisal-dashboard-page .ad-leaderboard-table { width: 100%; min-width: 650px; border-collapse: collapse; }
        .appraisal-dashboard-page .ad-leaderboard-table th,
        .appraisal-dashboard-page .ad-leaderboard-table td { padding: .68rem .75rem; border-bottom: 1px solid var(--ems-border-light); text-align: left; vertical-align: middle; font-size: .79rem; font-weight: 500; }
        .appraisal-dashboard-page .ad-leaderboard-table th { background: var(--ems-surface-soft); color: var(--ems-muted); font-size: .66rem; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; }
        .appraisal-dashboard-page .ad-leaderboard-table tr:last-child td { border-bottom: 0; }
        .appraisal-dashboard-page .ad-leaderboard-table tbody tr:hover { background: var(--ems-control-hover-bg); }
        .appraisal-dashboard-page .ad-rank-col { width: 4.4rem; }
        .appraisal-dashboard-page .ad-number-col { text-align: right !important; }
        .appraisal-dashboard-page .ad-employee-cell { width: 100%; display: inline-flex; align-items: center; gap: .62rem; border: 0; background: transparent; color: inherit; text-align: left; cursor: pointer; }
        .appraisal-dashboard-page .ao-rank-avatar { width: 2rem; height: 2rem; border-radius: 8px; display: grid; place-items: center; background: var(--ems-primary-soft); color: var(--ems-text-deep); font-size: .68rem; font-weight: 600; flex: 0 0 auto; }
        .appraisal-dashboard-page .ao-rank-person { min-width: 0; display: grid; gap: .08rem; }
        .appraisal-dashboard-page .ao-rank-person strong { color: var(--ems-text-deep); font-size: .79rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .appraisal-dashboard-page .ao-rank-person span,
        .appraisal-dashboard-page .ad-table-muted { color: var(--ems-muted); font-size: .7rem; font-weight: 500; }
        .appraisal-dashboard-page .ao-rank-no { width: 2rem; min-height: 1.65rem; padding: 0 .35rem; border-radius: 5px; display: inline-flex; align-items: center; justify-content: center; background: var(--ems-slate-soft); color: var(--ems-text-soft); font-size: .7rem; font-weight: 600; }
        .appraisal-dashboard-page .ao-rank-no.is-first { color: var(--ems-orange); background: var(--ems-orange-soft); }
        .appraisal-dashboard-page .ao-rank-no.is-second { color: var(--ems-muted); background: var(--ems-surface-soft); border: 1px solid var(--ems-border-control); }
        .appraisal-dashboard-page .ao-rank-no.is-third { color: var(--ems-purple); background: var(--ems-purple-soft); }
        .appraisal-dashboard-page .ao-rank-score { color: var(--ems-text-deep); font-size: .82rem; font-weight: 600; }
        .appraisal-dashboard-page .ad-personal-summary { min-height: 5.8rem; padding: .9rem 1rem; border: 1px solid var(--ems-border-card); border-radius: 8px; background: var(--ems-surface); box-shadow: var(--ems-shadow-card); }
        .appraisal-dashboard-page .ad-personal-summary .ao-my-rank-head { margin-bottom: .6rem; }
        .appraisal-dashboard-page .ad-personal-summary .ao-my-rank-score,
        .appraisal-dashboard-page .ad-personal-summary .ao-my-rank-value { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .appraisal-dashboard-page .ad-summary-empty { min-height: 4rem; display: grid; grid-template-columns: auto minmax(0, 1fr) auto; align-items: center; gap: .75rem; }
        .appraisal-dashboard-page .ad-summary-empty strong { display: block; color: var(--ems-text-deep); font-size: .83rem; font-weight: 600; }
        .appraisal-dashboard-page .ad-summary-empty p { margin: .18rem 0 0; color: var(--ems-muted); font-size: .75rem; line-height: 1.45; }
        .appraisal-dashboard-page .ad-personal-summary .ao-board-empty { min-height: auto; }
        .appraisal-dashboard-page .ad-personal-row {
            min-height: 4rem;
            display: grid;
            grid-template-columns: minmax(220px, .9fr) minmax(440px, 1.5fr) auto;
            align-items: center;
            gap: 1rem;
        }
        .appraisal-dashboard-page .ad-personal-identity {
            min-width: 0;
            display: flex;
            align-items: center;
            gap: .7rem;
        }
        .appraisal-dashboard-page .ad-personal-identity div { min-width: 0; display: grid; gap: .15rem; }
        .appraisal-dashboard-page .ad-personal-identity span:not(.ad-section-icon) { color: var(--ems-muted); font-size: .7rem; font-weight: 500; }
        .appraisal-dashboard-page .ad-personal-identity strong { color: var(--ems-text-deep); font-size: .82rem; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .appraisal-dashboard-page .ad-personal-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: .55rem;
        }
        .appraisal-dashboard-page .ad-personal-stats > div {
            min-height: 3.25rem;
            padding: .55rem .65rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: grid;
            gap: .12rem;
        }
        .appraisal-dashboard-page .ad-personal-stats span { color: var(--ems-muted); font-size: .66rem; font-weight: 500; }
        .appraisal-dashboard-page .ad-personal-stats strong { color: var(--ems-text-deep); font-size: .82rem; font-weight: 600; }
        .appraisal-dashboard-page .ad-personal-stats small { color: var(--ems-muted); font-size: .68rem; font-weight: 500; }
        .appraisal-dashboard-page .ad-attention-list { max-height: 22rem; overflow-y: auto; padding-top: .75rem; display: grid; gap: .5rem; scrollbar-width: thin; scrollbar-color: var(--ems-border-control) transparent; }
        .appraisal-dashboard-page .ao-action-item { min-height: 4rem; padding: .72rem .78rem; border: 1px solid var(--ems-border-light); border-radius: 8px; background: var(--ems-surface-soft); grid-template-columns: auto minmax(0, 1fr) auto; }
        .appraisal-dashboard-page .ad-dashboard-grid { display: grid; grid-template-columns: minmax(0, 1.45fr) minmax(300px, .85fr); gap: 1rem; align-items: stretch; }
        .appraisal-dashboard-page .ad-activity-card,
        .appraisal-dashboard-page .ad-cycle-card { min-height: 28rem; display: flex; flex-direction: column; }
        .appraisal-dashboard-page .ad-activity-card .ao-activity-body,
        .appraisal-dashboard-page .ad-cycle-body { flex: 1; min-height: 0; padding-top: .75rem; }
        .appraisal-dashboard-page .ad-activity-card .ao-scroll-list { max-height: 21rem; }
        .appraisal-dashboard-page .ao-activity-item { border-radius: 8px; background: var(--ems-surface-soft); }
        .appraisal-dashboard-page .ao-cycle-summary { height: 100%; padding: 0; border: 0; background: transparent; }
        .appraisal-dashboard-page .ao-cycle-metrics { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .appraisal-dashboard-page .ao-stage-row { padding: .48rem 0; border-top: 1px solid var(--ems-border-light); }
        .appraisal-dashboard-page .ao-board-empty { min-height: 13rem; display: grid; place-items: center; padding: 1rem; }
        .appraisal-dashboard-page .ao-board-empty-copy { max-width: 31rem; text-align: center; display: grid; justify-items: center; gap: .42rem; }
        .appraisal-dashboard-page .ao-board-empty-copy p { margin: 0; color: var(--ems-muted); font-size: .76rem; line-height: 1.5; }
        .appraisal-dashboard-page .ao-board-drawer { background: var(--ems-backdrop-bg); }
        .appraisal-dashboard-page .ao-board-panel { width: min(760px, 100vw); border-radius: 0; }
        .appraisal-dashboard-page .ao-board-toolbar { grid-template-columns: minmax(0, 1fr) auto; }
        .appraisal-dashboard-page .ad-drawer-table-wrap { border-left: 0; border-right: 0; border-radius: 0; }
        .appraisal-dashboard-page .ad-full-board-table { min-width: 680px; }
        .appraisal-dashboard-page .erp-card:hover { transform: none; }

        @media (max-width: 1100px) {
            .appraisal-dashboard-page .ad-personal-row { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ad-personal-row > .erp-btn { justify-self: start; }
            .appraisal-dashboard-page .ad-dashboard-grid { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ad-role-metrics { grid-template-columns: repeat(2,minmax(0,1fr)); }
            .appraisal-dashboard-page .ad-role-focus-hero { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ad-role-focus-actions { justify-content: flex-start; }
            .appraisal-dashboard-page .ad-activity-card,
            .appraisal-dashboard-page .ad-cycle-card { min-height: auto; }
            .appraisal-dashboard-page .ao-board-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 760px) {
            .appraisal-dashboard-page .ad-page-header,
            .appraisal-dashboard-page .ad-card-heading { align-items: stretch; }
            .appraisal-dashboard-page .ad-page-header-actions,
            .appraisal-dashboard-page .ad-card-heading-actions { width: 100%; justify-content: flex-start; }
            .appraisal-dashboard-page .ad-page-header-actions .erp-btn,
            .appraisal-dashboard-page .ad-card-heading-actions .erp-btn { flex: 1 1 auto; }
            .appraisal-dashboard-page .ao-board-metrics { grid-template-columns: 1fr 1fr; }
            .appraisal-dashboard-page .ad-hide-tablet { display: none; }
            .appraisal-dashboard-page .ad-leaderboard-table { min-width: 520px; }
            .appraisal-dashboard-page .ad-personal-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .appraisal-dashboard-page .ad-summary-empty { grid-template-columns: auto minmax(0, 1fr); }
            .appraisal-dashboard-page .ad-summary-empty .erp-btn { grid-column: 1 / -1; width: 100%; }
            .appraisal-dashboard-page .ao-action-item { grid-template-columns: auto minmax(0, 1fr); }
            .appraisal-dashboard-page .ao-action-item .ao-row-arrow { display: none; }
            .appraisal-dashboard-page .ao-board-toolbar { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ao-board-toolbar .erp-btn { width: 100%; }
        }
        @media (max-width: 520px) {
            .appraisal-dashboard-page .ao-board-metrics { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ad-leaderboard-card,
            .appraisal-dashboard-page .ad-attention-card,
            .appraisal-dashboard-page .ad-activity-card,
            .appraisal-dashboard-page .ad-cycle-card { padding: .875rem; }
            .appraisal-dashboard-page .ad-personal-stats,
            .appraisal-dashboard-page .ad-personal-summary .ao-my-rank-score,
            .appraisal-dashboard-page .ad-personal-summary .ao-my-rank-value,
            .appraisal-dashboard-page .ao-cycle-metrics { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ao-segments { overflow-x: auto; flex-wrap: nowrap; }
            .appraisal-dashboard-page .ao-segment { flex: 0 0 auto; }
        }
        @media (max-width: 620px) {
            .appraisal-dashboard-page .ad-role-metrics { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ad-role-focus-actions,
            .appraisal-dashboard-page .ad-role-focus-actions .erp-btn { width: 100%; }
            .appraisal-dashboard-page .ad-leaderboard-cycle-field { width: 100%; min-width: 0; }
            .appraisal-dashboard-page .ad-leaderboard-cycle-field .erp-select { width: 100%; }
        }
        .appraisal-dashboard-page .ad-leaderboard-cycle-field {
            display: grid;
            gap: .28rem;
            min-width: 14rem;
            max-width: 22rem;
        }
        .appraisal-dashboard-page .ad-leaderboard-cycle-field > span {
            color: var(--ems-muted);
            font-size: .66rem;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }
        .appraisal-dashboard-page .ad-leaderboard-cycle-field .erp-select {
            min-height: 2.15rem;
            font-size: .78rem;
        }

        /* Dashboard UI v3 — phase-aware, current-cycle-first overview */
        .appraisal-dashboard-page .ad-overview-workspace {
            grid-template-columns: minmax(0, 1.45fr) minmax(300px, .75fr);
            align-items: start;
        }
        .appraisal-dashboard-page .ad-role-focus { order: 1; grid-column: 1 / -1; }
        .appraisal-dashboard-page .ad-dashboard-grid { display: contents; }
        .appraisal-dashboard-page .ad-cycle-card {
            order: 2;
            grid-column: 1 / -1;
            min-height: 0;
            display: block;
        }
        .appraisal-dashboard-page .ad-attention-card { order: 3; grid-column: 1 / -1; }
        .appraisal-dashboard-page .ad-leaderboard-card { order: 4; grid-column: 1; min-height: 20rem; }
        .appraisal-dashboard-page .ad-activity-card { order: 4; grid-column: 2; min-height: 20rem; display: flex; flex-direction: column; }
        .appraisal-dashboard-page .ad-personal-summary { order: 5; grid-column: 1; }
        .appraisal-dashboard-page .ao-board-drawer { order: 6; }
        .appraisal-dashboard-page .ad-cycle-card .ad-card-heading { padding-bottom: .72rem; }
        .appraisal-dashboard-page .ad-cycle-body { padding-top: .8rem; }
        .appraisal-dashboard-page .ao-cycle-summary { display: grid; gap: .8rem; height: auto; }
        .appraisal-dashboard-page .ao-cycle-kicker {
            display: block;
            margin-bottom: .18rem;
            color: var(--ems-muted);
            font-size: .64rem;
            font-weight: 600;
            letter-spacing: .045em;
            text-transform: uppercase;
        }
        .appraisal-dashboard-page .ao-cycle-head { display: flex; justify-content: space-between; align-items: flex-start; gap: .85rem; }
        .appraisal-dashboard-page .ao-cycle-head h3 { margin: 0; color: var(--ems-text-deep); font-size: 1rem; font-weight: 600; line-height: 1.3; }
        .appraisal-dashboard-page .ao-cycle-head p { margin: .2rem 0 0; color: var(--ems-muted); font-size: .72rem; line-height: 1.4; }
        .appraisal-dashboard-page .ao-cycle-head-status { display: flex; justify-content: flex-end; gap: .35rem; flex-wrap: wrap; }
        .appraisal-dashboard-page .ao-cycle-metrics { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .55rem; }
        .appraisal-dashboard-page .ao-cycle-metric {
            min-height: 4.35rem;
            padding: .65rem .7rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: grid;
            gap: .12rem;
            align-content: center;
        }
        .appraisal-dashboard-page .ao-cycle-metric span { color: var(--ems-muted); font-size: .64rem; font-weight: 600; text-transform: uppercase; letter-spacing: .035em; }
        .appraisal-dashboard-page .ao-cycle-metric strong { color: var(--ems-text-deep); font-size: 1rem; font-weight: 600; line-height: 1.2; }
        .appraisal-dashboard-page .ao-cycle-metric small { color: var(--ems-muted); font-size: .65rem; line-height: 1.3; }
        .appraisal-dashboard-page .ao-cycle-phase {
            padding: .7rem .75rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
            display: flex;
            align-items: flex-start;
            gap: .65rem;
        }
        .appraisal-dashboard-page .ao-cycle-phase strong { display: block; color: var(--ems-text-deep); font-size: .79rem; font-weight: 600; }
        .appraisal-dashboard-page .ao-cycle-phase p { margin: .14rem 0 0; color: var(--ems-muted); font-size: .71rem; line-height: 1.45; }
        .appraisal-dashboard-page .ao-stage-list { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: .5rem; }
        .appraisal-dashboard-page .ao-stage-row {
            padding: .62rem .68rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface);
            display: grid;
            gap: .38rem;
        }
        .appraisal-dashboard-page .ao-stage-row.is-current { border-color: var(--ems-border-focus); background: var(--ems-control-hover-bg); }
        .appraisal-dashboard-page .ao-stage-copy { display: flex; align-items: center; justify-content: space-between; gap: .55rem; }
        .appraisal-dashboard-page .ao-stage-copy strong { color: var(--ems-text-deep); font-size: .7rem; font-weight: 600; }
        .appraisal-dashboard-page .ao-stage-copy span,
        .appraisal-dashboard-page .ao-stage-row small { color: var(--ems-muted); font-size: .64rem; font-weight: 500; }
        .appraisal-dashboard-page .ao-stage-progress { width: 100%; height: .42rem; accent-color: var(--ems-primary); }
        .appraisal-dashboard-page .ad-attention-card.is-empty { padding-top: .8rem; padding-bottom: .8rem; }
        .appraisal-dashboard-page .ad-attention-card.is-empty .ad-card-heading { padding-bottom: .55rem; }
        .appraisal-dashboard-page .ad-attention-card.is-empty .ad-section-icon { color: var(--ems-green); background: var(--ems-green-soft); }
        .appraisal-dashboard-page .ad-attention-clear { min-height: 3.5rem; display: flex; align-items: center; gap: .7rem; padding-top: .55rem; }
        .appraisal-dashboard-page .ad-attention-clear strong { display: block; color: var(--ems-text-deep); font-size: .8rem; font-weight: 600; }
        .appraisal-dashboard-page .ad-attention-clear p { margin: .12rem 0 0; color: var(--ems-muted); font-size: .72rem; line-height: 1.4; }
        .appraisal-dashboard-page .ad-activity-card .ao-activity-body { display: flex; flex-direction: column; min-height: 0; flex: 1; }
        .appraisal-dashboard-page .ad-activity-card .ao-scroll-list { max-height: 18rem; min-height: 12rem; }
        .appraisal-dashboard-page .ad-leaderboard-card .ad-table-wrap { max-height: 20rem; overflow: auto; }
        .appraisal-dashboard-page .ad-leaderboard-card.is-empty { min-height: 0; }
        .appraisal-dashboard-page .ad-leaderboard-card.is-empty .ao-board-empty { min-height: 7rem; }
        .appraisal-dashboard-page .ad-leaderboard-card.is-empty .ad-table-wrap { max-height: none; }
        .appraisal-dashboard-page .ad-leaderboard-card.is-empty .ad-leaderboard-cycle-field { opacity: .78; }
        .appraisal-dashboard-page .ad-role-focus-title { font-size: 1rem; }
        .appraisal-dashboard-page .ad-role-metric { min-height: 4.6rem; }

        @media (max-width: 1100px) {
            .appraisal-dashboard-page .ad-overview-workspace { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ad-role-focus,
            .appraisal-dashboard-page .ad-cycle-card,
            .appraisal-dashboard-page .ad-attention-card,
            .appraisal-dashboard-page .ad-leaderboard-card,
            .appraisal-dashboard-page .ad-activity-card,
            .appraisal-dashboard-page .ad-personal-summary { grid-column: 1; }
            .appraisal-dashboard-page .ad-leaderboard-card { order: 4; }
            .appraisal-dashboard-page .ad-activity-card { order: 5; min-height: auto; }
            .appraisal-dashboard-page .ad-personal-summary { order: 6; }
            .appraisal-dashboard-page .ao-cycle-metrics { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .appraisal-dashboard-page .ao-stage-list { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        @media (max-width: 620px) {
            .appraisal-dashboard-page .ao-cycle-head { flex-direction: column; }
            .appraisal-dashboard-page .ao-cycle-head-status { justify-content: flex-start; }
            .appraisal-dashboard-page .ao-cycle-metrics,
            .appraisal-dashboard-page .ao-stage-list { grid-template-columns: 1fr; }
            .appraisal-dashboard-page .ad-attention-clear { align-items: flex-start; }
        }


        /* Dashboard UI v4 — refined operational hierarchy */
        .appraisal-dashboard-page .ad-page-header {
            padding: .35rem 0 .2rem;
            align-items: center;
        }
        .appraisal-dashboard-page .ad-page-heading {
            gap: .22rem;
        }
        .appraisal-dashboard-page .ad-page-heading .erp-page-title {
            font-size: 1.32rem;
            line-height: 1.2;
            font-weight: 600;
        }
        .appraisal-dashboard-page .ad-page-heading .erp-page-desc {
            max-width: 52rem;
            line-height: 1.45;
        }
        .appraisal-dashboard-page .ad-content {
            min-width: 0;
        }
        .appraisal-dashboard-page .ad-overview-workspace {
            gap: .875rem;
            grid-template-columns: minmax(0, 1.55fr) minmax(18.5rem, .72fr);
        }

        /* Admin context is a compact operational banner; cycle metrics live in Current Cycle. */
        .appraisal-dashboard-page .ad-role-focus.is-admin-operations {
            gap: 0;
        }
        .appraisal-dashboard-page .ad-role-focus.is-admin-operations .ad-role-focus-hero {
            min-height: 4.6rem;
            padding: .75rem .875rem;
            border-color: var(--ems-border-light);
            background: var(--ems-surface-soft);
            box-shadow: none;
        }
        .appraisal-dashboard-page .ad-role-focus.is-admin-operations .ad-role-focus-title {
            font-size: .9rem;
        }
        .appraisal-dashboard-page .ad-role-focus.is-admin-operations .ad-role-focus-message {
            max-width: 58rem;
            font-size: .72rem;
        }
        .appraisal-dashboard-page .ad-role-focus.is-admin-operations .ad-role-focus-meta {
            margin-top: .18rem;
        }
        .appraisal-dashboard-page .ad-role-focus.is-admin-operations .ad-role-metrics {
            display: none;
        }

        /* Current cycle is one unified operational card, not a pile of boxes. */
        .appraisal-dashboard-page .ad-cycle-card {
            padding: .9rem 1rem 1rem;
        }
        .appraisal-dashboard-page .ad-cycle-card .ad-card-heading {
            padding-bottom: .62rem;
        }
        .appraisal-dashboard-page .ad-cycle-body {
            padding-top: .7rem;
        }
        .appraisal-dashboard-page .ao-cycle-summary {
            gap: .7rem;
        }
        .appraisal-dashboard-page .ao-cycle-head {
            padding: .05rem 0 .1rem;
        }
        .appraisal-dashboard-page .ao-cycle-head h3 {
            font-size: 1.02rem;
        }
        .appraisal-dashboard-page .ao-cycle-metrics {
            gap: .45rem;
        }
        .appraisal-dashboard-page .ao-cycle-metric {
            min-height: 4rem;
            padding: .6rem .68rem;
            border-color: var(--ems-border-light);
            background: var(--ems-surface-soft);
            box-shadow: none;
        }
        .appraisal-dashboard-page .ao-cycle-metric strong {
            font-size: 1.05rem;
        }
        .appraisal-dashboard-page .ao-cycle-phase {
            min-height: 3.3rem;
            padding: .62rem .7rem;
            border-color: var(--ems-border-light);
            background: var(--ems-green-soft);
        }
        .appraisal-dashboard-page .ao-cycle-phase .ao-row-icon {
            width: 1.8rem;
            height: 1.8rem;
        }
        .appraisal-dashboard-page .ao-stage-list {
            grid-template-columns: repeat(6, minmax(0, 1fr));
            gap: .3rem;
            padding: .38rem;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
        }
        .appraisal-dashboard-page .ao-stage-row {
            min-height: 4.25rem;
            padding: .52rem .55rem;
            border: 0;
            border-radius: 6px;
            background: transparent;
            align-content: center;
        }
        .appraisal-dashboard-page .ao-stage-row.is-current {
            border: 1px solid var(--ems-border-focus);
            background: var(--ems-surface);
            box-shadow: var(--ems-shadow-card);
        }
        .appraisal-dashboard-page .ao-stage-copy {
            align-items: flex-start;
        }
        .appraisal-dashboard-page .ao-stage-copy strong {
            font-size: .68rem;
            line-height: 1.25;
        }
        .appraisal-dashboard-page .ao-stage-progress {
            height: .34rem;
        }

        /* Empty attention state collapses to a compact status block. */
        .appraisal-dashboard-page .ad-attention-card.is-empty {
            padding: .72rem .9rem;
        }
        .appraisal-dashboard-page .ad-attention-card.is-empty .ad-card-heading {
            padding-bottom: 0;
            border-bottom: 0;
            align-items: center;
        }
        .appraisal-dashboard-page .ad-attention-card.is-empty [data-ao-action-note] {
            display: none;
        }
        .appraisal-dashboard-page .ad-attention-card.is-empty .ad-attention-list {
            max-height: none;
            padding-top: .35rem;
            gap: 0;
        }
        .appraisal-dashboard-page .ad-attention-card.is-empty .ad-attention-clear {
            min-height: 0;
            padding: .35rem 0 0 2.8rem;
            margin-top: -.15rem;
        }
        .appraisal-dashboard-page .ad-attention-card.is-empty .ad-attention-clear .ao-row-icon {
            display: none;
        }

        /* Published leaderboard: one card with a compact summary strip. */
        .appraisal-dashboard-page .ad-leaderboard-card,
        .appraisal-dashboard-page .ad-activity-card {
            min-height: 23rem;
            max-height: 27rem;
        }
        .appraisal-dashboard-page .ad-leaderboard-card {
            display: flex;
            flex-direction: column;
            padding: .9rem 1rem;
        }
        .appraisal-dashboard-page .ad-leaderboard-card .ad-card-heading {
            flex: 0 0 auto;
            padding-bottom: .65rem;
        }
        .appraisal-dashboard-page .ad-leaderboard-card .ad-card-heading-actions {
            gap: .4rem;
        }
        .appraisal-dashboard-page .ad-leaderboard-card .ad-card-heading-actions > .erp-chip.emerald {
            display: none;
        }
        .appraisal-dashboard-page .ad-leaderboard-cycle-field {
            min-width: 15rem;
        }
        .appraisal-dashboard-page .ad-leaderboard-cycle-field > span {
            font-size: .62rem;
        }
        .appraisal-dashboard-page .ao-board-metrics {
            flex: 0 0 auto;
            margin: .65rem 0;
            padding: .55rem .65rem;
            gap: 0;
            border: 1px solid var(--ems-border-light);
            border-radius: 8px;
            background: var(--ems-surface-soft);
        }
        .appraisal-dashboard-page .ao-board-metric {
            min-height: 3.35rem;
            padding: .28rem .72rem;
            border: 0;
            border-left: 1px solid var(--ems-border-light);
            border-radius: 0;
            background: transparent;
            box-shadow: none;
        }
        .appraisal-dashboard-page .ao-board-metric:first-child {
            border-left: 0;
            padding-left: .15rem;
        }
        .appraisal-dashboard-page .ao-board-metric span {
            font-size: .6rem;
        }
        .appraisal-dashboard-page .ao-board-metric strong {
            margin-top: .18rem;
            font-size: .84rem;
        }
        .appraisal-dashboard-page .ad-leaderboard-card .ad-table-wrap {
            flex: 1 1 auto;
            min-height: 0;
            max-height: 15.5rem;
            overflow: auto;
        }
        .appraisal-dashboard-page .ad-personal-summary[hidden],
        .appraisal-dashboard-page .ad-personal-summary.is-hidden-by-role {
            display: none !important;
        }

        /* Activity is a dense feed, not a stack of mini cards. */
        .appraisal-dashboard-page .ad-activity-card {
            padding: .9rem 1rem;
            overflow: hidden;
        }
        .appraisal-dashboard-page .ad-activity-card .ad-card-heading {
            flex: 0 0 auto;
            padding-bottom: .65rem;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-activity-body {
            padding-top: .65rem;
            gap: .55rem;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-segments {
            flex: 0 0 auto;
            padding: 4px;
            gap: 3px;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-segment {
            min-height: 30px;
            padding: 0 8px;
            font-size: .7rem;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-scroll-list {
            flex: 1 1 auto;
            min-height: 0;
            max-height: 16.25rem;
            padding-right: .1rem;
            gap: 0;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-activity-item {
            min-height: 4.1rem;
            padding: .65rem .15rem;
            border: 0;
            border-bottom: 1px solid var(--ems-border-light);
            border-radius: 0;
            background: transparent;
            box-shadow: none;
            align-items: center;
            gap: .55rem;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-activity-item:last-child {
            border-bottom: 0;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-activity-item:hover,
        .appraisal-dashboard-page .ad-activity-card .ao-activity-item:focus-visible {
            border-color: var(--ems-border-light);
            background: var(--ems-control-hover-bg);
            box-shadow: none;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-row-icon {
            width: 1.95rem;
            height: 1.95rem;
            border-radius: 6px;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-row-copy strong {
            font-size: .76rem;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-row-copy span {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            font-size: .68rem;
            line-height: 1.35;
        }
        .appraisal-dashboard-page .ad-activity-card .ao-activity-status {
            align-self: start;
            margin-top: .05rem;
        }

        @media (max-width: 1180px) {
            .appraisal-dashboard-page .ao-stage-list {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            .appraisal-dashboard-page .ad-leaderboard-card,
            .appraisal-dashboard-page .ad-activity-card {
                min-height: 22rem;
                max-height: none;
            }
        }
        @media (max-width: 1100px) {
            .appraisal-dashboard-page .ad-overview-workspace {
                grid-template-columns: 1fr;
            }
            .appraisal-dashboard-page .ad-leaderboard-card,
            .appraisal-dashboard-page .ad-activity-card {
                min-height: auto;
            }
            .appraisal-dashboard-page .ad-leaderboard-card .ad-table-wrap,
            .appraisal-dashboard-page .ad-activity-card .ao-scroll-list {
                max-height: 20rem;
            }
        }
        @media (max-width: 760px) {
            .appraisal-dashboard-page .ad-role-focus.is-admin-operations .ad-role-focus-hero {
                grid-template-columns: 1fr;
            }
            .appraisal-dashboard-page .ad-role-focus.is-admin-operations .ad-role-focus-actions {
                justify-content: flex-start;
            }
            .appraisal-dashboard-page .ao-board-metrics {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: .45rem;
                padding: .5rem;
            }
            .appraisal-dashboard-page .ao-board-metric,
            .appraisal-dashboard-page .ao-board-metric:first-child {
                padding: .42rem .5rem;
                border-left: 0;
                border-radius: 6px;
                background: var(--ems-surface);
            }
            .appraisal-dashboard-page .ad-leaderboard-cycle-field {
                min-width: 0;
                width: 100%;
            }
        }
        @media (max-width: 620px) {
            .appraisal-dashboard-page .ao-stage-list,
            .appraisal-dashboard-page .ao-board-metrics {
                grid-template-columns: 1fr;
            }
            .appraisal-dashboard-page .ad-attention-card.is-empty .ad-attention-clear {
                padding-left: 0;
            }
            .appraisal-dashboard-page .ad-activity-card .ao-activity-status {
                display: none;
            }
        }

</style>

    <header class="ad-page-header">
        <div class="ad-page-heading">
            <span class="erp-page-eyebrow" data-ad-context>Appraisals · Current cycle</span>
            <h1 class="erp-page-title">Appraisal Dashboard</h1>
            <p class="erp-page-desc">Monitor the active appraisal cycle, priority actions, published outcomes, and recent activity from one operational workspace.</p>
        </div>
        <div class="ad-page-header-actions">
            <span class="erp-chip slate" data-ad-scope>Role-scoped view</span>
            <?php if ($activeTab === 'analytics'): ?>
                <a class="erp-btn" href="<?= hrms_ad_e($analyticsEndpoints['export']); ?>" data-an-export>
                    <i data-lucide="download"></i> Export CSV
                </a>
                <button class="erp-btn" type="button" data-an-reload>
                    <i data-lucide="refresh-cw"></i> Reload
                </button>
            <?php else: ?>
                <button class="erp-btn" type="button" data-ao-reload>
                    <i data-lucide="refresh-cw"></i> Reload
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?php if (count($allowedTabs) > 1): ?>
        <nav class="ad-tabs" role="tablist" aria-label="Appraisal dashboard sections">
            <?php foreach ($allowedTabs as $tabId => $_enabled): ?>
                <button
                    type="button"
                    class="ad-tab<?= $activeTab === $tabId ? ' is-active' : ''; ?>"
                    data-ws-switch-tab="<?= hrms_ad_e($tabId); ?>"
                    role="tab"
                    aria-selected="<?= $activeTab === $tabId ? 'true' : 'false'; ?>"
                >
                    <i data-lucide="<?= hrms_ad_e($tabIcons[$tabId] ?? 'circle'); ?>"></i>
                    <?= hrms_ad_e($tabLabels[$tabId] ?? $tabId); ?>
                </button>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <div class="ad-content">
        <?php if ($activeTab === 'analytics'): ?>
            <section
                data-an-page
                data-an-endpoints="<?= hrms_ad_e(json_encode($analyticsEndpoints)); ?>"
            >
                <form class="erp-toolbar an-toolbar" data-an-filters>
                    <label class="erp-field">
                        <span>Cycle</span>
                        <select class="erp-select" name="cycle_id" data-an-cycle>
                            <option value="0">All cycles</option>
                        </select>
                    </label>
                    <button type="submit" class="erp-btn primary">
                        <i data-lucide="filter"></i> Apply
                    </button>
                </form>

                <section class="an-pipeline" data-an-pipeline aria-live="polite">
                    <article class="an-pipeline-card"><span>Loading</span><strong>—</strong></article>
                </section>

                <section class="an-grid">
                    <article class="erp-card">
                        <div class="erp-card-head">
                            <div>
                                <h2 class="erp-card-title"><i data-lucide="badge-percent"></i> Grade distribution</h2>
                                <p class="erp-card-note">Final result count by grade band.</p>
                            </div>
                        </div>
                        <div class="erp-card-body">
                            <div class="an-table-wrap">
                                <table class="an-table">
                                    <thead><tr><th>Grade</th><th class="is-number">Count</th></tr></thead>
                                    <tbody data-an-grades><tr><td colspan="2">Loading analytics…</td></tr></tbody>
                                </table>
                            </div>
                        </div>
                    </article>

                    <article class="erp-card">
                        <div class="erp-card-head">
                            <div>
                                <h2 class="erp-card-title"><i data-lucide="list-checks"></i> Status distribution</h2>
                                <p class="erp-card-note">Assignment volume by workflow state.</p>
                            </div>
                        </div>
                        <div class="erp-card-body">
                            <div class="an-table-wrap">
                                <table class="an-table">
                                    <thead><tr><th>Status</th><th class="is-number">Count</th></tr></thead>
                                    <tbody data-an-status><tr><td colspan="2">Loading analytics…</td></tr></tbody>
                                </table>
                            </div>
                        </div>
                    </article>

                    <article class="erp-card is-wide">
                        <div class="erp-card-head">
                            <div>
                                <h2 class="erp-card-title"><i data-lucide="building-2"></i> Department averages</h2>
                                <p class="erp-card-note">Final score comparison across departments.</p>
                            </div>
                        </div>
                        <div class="erp-card-body">
                            <div class="an-table-wrap">
                                <table class="an-table">
                                    <thead>
                                        <tr>
                                            <th>Department</th>
                                            <th class="is-number">Employees</th>
                                            <th class="is-number">Average score</th>
                                        </tr>
                                    </thead>
                                    <tbody data-an-departments><tr><td colspan="3">Loading analytics…</td></tr></tbody>
                                </table>
                            </div>
                        </div>
                    </article>
                </section>
            </section>
        <?php else: ?>
            <section
                class="ad-overview-workspace"
                data-ao-page
                data-ao-endpoint="<?= hrms_ad_e($overviewEndpoint); ?>"
            >
                <section class="ad-role-focus" data-ao-role-focus aria-live="polite">
                    <div class="ad-role-focus-hero">
                        <div class="ad-role-focus-copy">
                            <span class="ad-role-focus-eyebrow">Your appraisal workspace</span>
                            <h2 class="ad-role-focus-title">Loading what needs your attention…</h2>
                            <p class="ad-role-focus-message">Your primary action and role-scoped workload will appear here.</p>
                        </div>
                    </div>
                </section>

                <article class="erp-card ad-leaderboard-card">
                    <div class="ad-card-heading">
                        <div class="ad-card-heading-copy">
                            <span class="ad-section-icon ad-section-icon-purple"><i data-lucide="trophy"></i></span>
                            <div>
                                <h2 class="erp-card-title">Top 10 Appraisal Leaderboard</h2>
                                <p class="erp-card-note" data-ao-leaderboard-note>Published appraisal results only.</p>
                            </div>
                        </div>
                        <div class="ad-card-heading-actions">
                            <label class="ad-leaderboard-cycle-field">
                                <span>Cycle</span>
                                <select class="erp-select" data-ao-leaderboard-cycle aria-label="Select appraisal cycle for leaderboard">
                                    <option value="">Loading cycles…</option>
                                </select>
                            </label>
                            <span class="erp-chip emerald"><i data-lucide="badge-check"></i> Published results</span>
                            <div class="ao-leaderboard-actions" data-ao-leaderboard-actions></div>
                        </div>
                    </div>

                    <section class="ao-board-metrics" data-ao-board-metrics aria-label="Leaderboard summary">
                        <article class="ao-board-metric"><span>Published cycle</span><strong>Loading…</strong></article>
                        <article class="ao-board-metric"><span>Ranked employees</span><strong>—</strong></article>
                        <article class="ao-board-metric"><span>Top 10 average</span><strong>—</strong></article>
                        <article class="ao-board-metric"><span>Latest publication</span><strong>—</strong></article>
                    </section>

                    <div class="ad-table-wrap">
                        <table class="ad-leaderboard-table">
                            <thead>
                                <tr>
                                    <th class="ad-rank-col">Rank</th>
                                    <th>Employee</th>
                                    <th class="ad-hide-tablet">Department</th>
                                    <th class="ad-number-col">Score</th>
                                    <th>Grade</th>
                                </tr>
                            </thead>
                            <tbody data-ao-leaderboard>
                                <tr><td colspan="5"><div class="ao-empty">Loading published appraisal leaderboard…</div></td></tr>
                            </tbody>
                        </table>
                    </div>
                </article>

                <section class="ad-personal-summary" data-ao-my-rank aria-live="polite">
                    <div class="ao-empty">Your result or leaderboard scope summary will appear here after publication.</div>
                </section>

                <article class="erp-card ad-attention-card">
                    <div class="ad-card-heading">
                        <div class="ad-card-heading-copy">
                            <span class="ad-section-icon ad-section-icon-orange"><i data-lucide="circle-alert"></i></span>
                            <div>
                                <h2 class="erp-card-title">Needs Your Attention</h2>
                                <p class="erp-card-note" data-ao-action-note>Priority work for your appraisal role.</p>
                            </div>
                        </div>
                        <span class="erp-chip orange" data-ao-action-count>0 items</span>
                    </div>
                    <div class="ad-attention-list" data-ao-actions>
                        <div class="ao-empty">Loading your appraisal actions…</div>
                    </div>
                </article>

                <section class="ad-dashboard-grid">
                    <article class="erp-card ad-activity-card">
                        <div class="ad-card-heading">
                            <div class="ad-card-heading-copy">
                                <span class="ad-section-icon ad-section-icon-blue"><i data-lucide="activity"></i></span>
                                <div>
                                    <h2 class="erp-card-title">Recent Activity</h2>
                                    <p class="erp-card-note" data-ao-activity-note>Recent appraisal records available within your role scope.</p>
                                </div>
                            </div>
                            <span class="erp-chip slate" data-ao-activity-count>0 shown</span>
                        </div>
                        <div class="ao-activity-body">
                            <nav class="ao-segments" data-ao-segments aria-label="Appraisal activity categories"></nav>
                            <div class="ao-scroll-list ao-activity-list" data-ao-activity-list>
                                <div class="ao-empty">Loading appraisal activity…</div>
                            </div>
                        </div>
                    </article>

                    <article class="erp-card ad-cycle-card">
                        <div class="ad-card-heading">
                            <div class="ad-card-heading-copy">
                                <span class="ad-section-icon ad-section-icon-green"><i data-lucide="workflow"></i></span>
                                <div>
                                    <h2 class="erp-card-title">Current Cycle</h2>
                                    <p class="erp-card-note" data-ao-cycle-note>Live lifecycle progress for the most relevant active cycle.</p>
                                </div>
                            </div>
                            <span class="erp-chip blue" data-ao-scope>Scoped view</span>
                        </div>
                        <div class="ad-cycle-body" data-ao-cycle>
                            <div class="ao-empty">Loading current cycle progress…</div>
                        </div>
                    </article>
                </section>

                <div class="ao-board-drawer" data-ao-board-drawer hidden>
                    <aside class="ao-board-panel" role="dialog" aria-modal="true" aria-labelledby="ao-board-title">
                        <div class="ao-board-panel-head">
                            <div>
                                <h3 id="ao-board-title">Full Appraisal Leaderboard</h3>
                                <p class="erp-card-note" data-ao-board-scope>Role-scoped published results.</p>
                            </div>
                            <button type="button" class="erp-icon-btn" data-ao-board-close aria-label="Close full leaderboard"><i data-lucide="x"></i></button>
                        </div>
                        <div class="ao-board-toolbar" data-ao-board-search-form>
                            <label class="erp-field">
                                <span>Search leaderboard</span>
                                <input class="erp-input" type="search" placeholder="Employee, code, department or grade" data-ao-board-search autocomplete="off">
                            </label>
                            <button type="button" class="erp-btn" data-ao-board-export disabled><i data-lucide="download"></i> Export CSV</button>
                        </div>
                        <div class="ao-board-result-count" data-ao-board-count>0 results</div>
                        <div class="ao-board-panel-body">
                            <div class="ad-table-wrap ad-drawer-table-wrap">
                                <table class="ad-leaderboard-table ad-full-board-table">
                                    <thead>
                                        <tr><th class="ad-rank-col">Rank</th><th>Employee</th><th>Department</th><th class="ad-number-col">Score</th><th>Grade</th></tr>
                                    </thead>
                                    <tbody data-ao-board-list></tbody>
                                </table>
                            </div>
                        </div>
                    </aside>
                </div>
            </section>
        <?php endif; ?>
    </div>

    <div class="ad-toast" data-ad-toast role="status" aria-live="polite"></div>

    <?php if ($activeTab === 'analytics'): ?>
        <script>
        (function () {
            'use strict';

            var page = document.querySelector('[data-an-page]');
            if (!page || page.dataset.ready === '1') { return; }
            page.dataset.ready = '1';

            var endpoints = {};
            try {
                endpoints = JSON.parse(page.getAttribute('data-an-endpoints') || '{}');
            } catch (error) {
                endpoints = {};
            }

            var state = { cycleId: 0, loading: false };
            var cycleSelect = page.querySelector('[data-an-cycle]');
            var pipeline = page.querySelector('[data-an-pipeline]');
            var exportLink = document.querySelector('[data-an-export]');

            function escapeHtml(value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;'
                    }[character];
                });
            }

            function label(value) {
                return String(value || '')
                    .replace(/_/g, ' ')
                    .replace(/\b\w/g, function (character) { return character.toUpperCase(); });
            }

            function authUrl(url) {
                var output = new URL(url || '', window.location.origin);
                var current = new URLSearchParams(window.location.search || '');
                current.forEach(function (value, key) {
                    if ((key === 'user_id' || key === 'appuser' || key === 'brand_id' || key === 'hrms_brand_id') && !output.searchParams.has(key)) {
                        output.searchParams.set(key, value);
                    }
                });
                return output;
            }

            function showToast(message, isError) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                    window.HRMS_ADMIN.showToast(message, isError ? 'error' : 'success');
                    return;
                }
                var toast = document.querySelector('[data-ad-toast]');
                if (!toast) { return; }
                toast.textContent = message || '';
                toast.classList.toggle('is-error', !!isError);
                toast.classList.add('is-visible');
                window.setTimeout(function () { toast.classList.remove('is-visible'); }, 3200);
            }

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === 'function') {
                    window.HRMS_ADMIN.refreshIcons();
                } else if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            function fetchJson(url) {
                return fetch(authUrl(url).toString(), {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(function (response) {
                    return response.text().then(function (text) {
                        var json = {};
                        try { json = text ? JSON.parse(text) : {}; } catch (error) { json = {}; }
                        if (!response.ok || json.success === false) {
                            throw new Error(json.message || ('Request failed with status ' + response.status));
                        }
                        return json.data || json;
                    });
                });
            }

            function renderPipeline(reports) {
                var values = reports.pipeline || {};
                var cards = [
                    ['Self review pending', values.self_pending || 0, 'user-pen'],
                    ['Manager review pending', values.manager_pending || 0, 'users-round'],
                    ['Calibration pending', values.calibration_pending || 0, 'scale']
                ];
                pipeline.innerHTML = cards.map(function (card) {
                    return '<article class="an-pipeline-card">' +
                        '<span>' + escapeHtml(card[0]) + '</span>' +
                        '<strong>' + escapeHtml(card[1]) + '</strong>' +
                        '</article>';
                }).join('');
            }

            function renderRows(selector, rows, columnCount, renderer) {
                var body = page.querySelector(selector);
                if (!body) { return; }
                if (!rows || !rows.length) {
                    body.innerHTML = '<tr><td colspan="' + columnCount + '">No data available for this selection.</td></tr>';
                    return;
                }
                body.innerHTML = rows.map(renderer).join('');
            }

            function updateExportUrl() {
                if (!exportLink || !endpoints.export) { return; }
                var url = authUrl(endpoints.export);
                if (state.cycleId > 0) {
                    url.searchParams.set('cycle_id', String(state.cycleId));
                } else {
                    url.searchParams.delete('cycle_id');
                }
                exportLink.href = url.toString();
            }

            function load() {
                if (state.loading || !endpoints.data) { return; }
                state.loading = true;
                var url = authUrl(endpoints.data);
                if (state.cycleId > 0) {
                    url.searchParams.set('cycle_id', String(state.cycleId));
                }

                fetchJson(url.toString()).then(function (data) {
                    var reports = data.reports || {};
                    var cycles = data.cycles || [];

                    if (cycleSelect && cycleSelect.dataset.filled !== '1') {
                        cycleSelect.innerHTML = '<option value="0">All cycles</option>' + cycles.map(function (cycle) {
                            return '<option value="' + escapeHtml(cycle.id) + '">' + escapeHtml(cycle.cycle_name || cycle.cycle_code || 'Cycle') + '</option>';
                        }).join('');
                        cycleSelect.dataset.filled = '1';
                    }

                    renderPipeline(reports);
                    renderRows('[data-an-grades]', reports.grade_distribution || [], 2, function (row) {
                        return '<tr><td>' + escapeHtml(row.bucket || 'Unassigned') + '</td><td class="is-number">' + escapeHtml(row.total || 0) + '</td></tr>';
                    });
                    renderRows('[data-an-status]', reports.status_distribution || [], 2, function (row) {
                        return '<tr><td>' + escapeHtml(label(row.bucket || 'unknown')) + '</td><td class="is-number">' + escapeHtml(row.total || 0) + '</td></tr>';
                    });
                    renderRows('[data-an-departments]', reports.department_averages || [], 3, function (row) {
                        var score = row.avg_score == null || row.avg_score === '' ? '—' : row.avg_score;
                        return '<tr><td>' + escapeHtml(row.bucket || 'No Department') + '</td><td class="is-number">' + escapeHtml(row.total || 0) + '</td><td class="is-number">' + escapeHtml(score) + '</td></tr>';
                    });
                    updateExportUrl();
                    refreshIcons();
                }).catch(function (error) {
                    pipeline.innerHTML = '<div class="ao-empty">Unable to load appraisal analytics.</div>';
                    showToast(error.message || 'Unable to load appraisal analytics.', true);
                }).finally(function () {
                    state.loading = false;
                });
            }

            page.querySelector('[data-an-filters]').addEventListener('submit', function (event) {
                event.preventDefault();
                state.cycleId = parseInt(cycleSelect ? cycleSelect.value : '0', 10) || 0;
                load();
            });

            var reloadButton = document.querySelector('[data-an-reload]');
            if (reloadButton) {
                reloadButton.addEventListener('click', load);
            }

            load();
        })();
        </script>
    <?php else: ?>
        <script>
        (function () {
            'use strict';

            var page = document.querySelector('[data-ao-page]');
            if (!page || page.dataset.ready === '1') { return; }
            page.dataset.ready = '1';

            var state = {
                data: null,
                loading: false,
                activeActivity: '',
                boardRows: [],
                boardQuery: '',
                leaderboardCycleId: 0
            };

            var endpoint = page.getAttribute('data-ao-endpoint') || '';
            var elements = {
                roleFocus: page.querySelector('[data-ao-role-focus]'),
                actions: page.querySelector('[data-ao-actions]'),
                actionCount: page.querySelector('[data-ao-action-count]'),
                actionNote: page.querySelector('[data-ao-action-note]'),
                cycle: page.querySelector('[data-ao-cycle]'),
                cycleNote: page.querySelector('[data-ao-cycle-note]'),
                scope: page.querySelector('[data-ao-scope]'),
                segments: page.querySelector('[data-ao-segments]'),
                activityList: page.querySelector('[data-ao-activity-list]'),
                activityCount: page.querySelector('[data-ao-activity-count]'),
                activityNote: page.querySelector('[data-ao-activity-note]'),
                leaderboard: page.querySelector('[data-ao-leaderboard]'),
                leaderboardNote: page.querySelector('[data-ao-leaderboard-note]'),
                leaderboardActions: page.querySelector('[data-ao-leaderboard-actions]'),
                leaderboardCycle: page.querySelector('[data-ao-leaderboard-cycle]'),
                boardMetrics: page.querySelector('[data-ao-board-metrics]'),
                myRank: page.querySelector('[data-ao-my-rank]'),
                boardDrawer: page.querySelector('[data-ao-board-drawer]'),
                boardList: page.querySelector('[data-ao-board-list]'),
                boardScope: page.querySelector('[data-ao-board-scope]'),
                boardSearch: page.querySelector('[data-ao-board-search]'),
                boardCount: page.querySelector('[data-ao-board-count]'),
                boardExport: page.querySelector('[data-ao-board-export]'),
                headerScope: document.querySelector('[data-ad-scope]'),
                headerContext: document.querySelector('[data-ad-context]')
            };

            function escapeHtml(value) {
                return String(value == null ? '' : value).replace(/[&<>"']/g, function (character) {
                    return {
                        '&': '&amp;',
                        '<': '&lt;',
                        '>': '&gt;',
                        '"': '&quot;',
                        "'": '&#039;'
                    }[character];
                });
            }

            function label(value) {
                return String(value || '')
                    .replace(/_/g, ' ')
                    .replace(/\b\w/g, function (character) { return character.toUpperCase(); });
            }

            function clampPercent(value) {
                var number = parseFloat(value || 0);
                if (isNaN(number)) { number = 0; }
                return Math.max(0, Math.min(100, Math.round(number)));
            }

            function authUrl(url) {
                var output = new URL(url || '', window.location.origin);
                var current = new URLSearchParams(window.location.search || '');
                current.forEach(function (value, key) {
                    if ((key === 'user_id' || key === 'appuser' || key === 'brand_id' || key === 'hrms_brand_id') && !output.searchParams.has(key)) {
                        output.searchParams.set(key, value);
                    }
                });
                return output;
            }

            function showToast(message, isError) {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.showToast === 'function') {
                    window.HRMS_ADMIN.showToast(message, isError ? 'error' : 'success');
                    return;
                }
                var toast = document.querySelector('[data-ad-toast]');
                if (!toast) { return; }
                toast.textContent = message || '';
                toast.classList.toggle('is-error', !!isError);
                toast.classList.add('is-visible');
                window.setTimeout(function () { toast.classList.remove('is-visible'); }, 3200);
            }

            function refreshIcons() {
                if (window.HRMS_ADMIN && typeof window.HRMS_ADMIN.refreshIcons === 'function') {
                    window.HRMS_ADMIN.refreshIcons();
                } else if (window.lucide && typeof window.lucide.createIcons === 'function') {
                    window.lucide.createIcons();
                }
            }

            function fetchJson(url) {
                return fetch(authUrl(url).toString(), {
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                }).then(function (response) {
                    return response.text().then(function (text) {
                        var json = {};
                        try { json = text ? JSON.parse(text) : {}; } catch (error) { json = {}; }
                        if (!response.ok || json.success === false) {
                            throw new Error(json.message || ('Request failed with status ' + response.status));
                        }
                        return json.data || json;
                    });
                });
            }

            function toneClass(tone) {
                if (tone === 'green') { return 'is-green'; }
                if (tone === 'orange') { return 'is-orange'; }
                if (tone === 'purple') { return 'is-purple'; }
                return '';
            }

            function numberValue(value, decimals) {
                var number = parseFloat(value);
                if (isNaN(number)) { return '—'; }
                var places = typeof decimals === 'number' ? decimals : 0;
                return number.toFixed(places).replace(/\.0+$/, '');
            }

            function initials(name) {
                var parts = String(name || 'Employee').trim().split(/\s+/).filter(Boolean);
                var first = (parts[0] || 'E').charAt(0).toUpperCase();
                var last = parts.length > 1 ? parts[parts.length - 1].charAt(0).toUpperCase() : '';
                return first + (last && last !== first ? last : '');
            }

            function dateLabel(value) {
                if (!value) { return 'Not published yet'; }
                var date = new Date(String(value).replace(' ', 'T'));
                if (isNaN(date.getTime())) { return String(value); }
                return date.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: 'numeric' });
            }

            function rankTone(rank) {
                rank = parseInt(rank, 10) || 0;
                if (rank === 1) { return ' is-first'; }
                if (rank === 2) { return ' is-second'; }
                if (rank === 3) { return ' is-third'; }
                return '';
            }

            function rankRowsHtml(rows) {
                return (rows || []).map(function (row) {
                    var name = row.display_name || row.employee_name || 'Employee';
                    var code = row.employee_code || 'Employee';
                    var department = row.department_name || row.designation_name || '—';
                    var score = row.final_score == null || row.final_score === '' ? '—' : numberValue(row.final_score, 1);
                    var audience = state.data && state.data.audience || 'employee';
                    var resultRoute = audience === 'employee' ? 'my-appraisal' : (audience === 'reviewer' ? 'team-appraisals' : 'review-finalize');
                    var resultTab = audience === 'employee' ? 'result' : (audience === 'reviewer' ? 'results' : 'results');
                    return '<tr>' +
                        '<td><span class="ao-rank-no' + rankTone(row.rank_no) + '">#' + escapeHtml(row.rank_no || '—') + '</span></td>' +
                        '<td><button type="button" class="ad-employee-cell"' + routeAttrs(resultRoute, resultTab, {result_id:row.id,assignment_id:row.assignment_id,cycle_id:row.cycle_id}) + '>' +
                            '<span class="ao-rank-avatar" aria-hidden="true">' + escapeHtml(initials(name)) + '</span>' +
                            '<span class="ao-rank-person"><strong>' + escapeHtml(name) + '</strong><span>' + escapeHtml(code) + '</span></span>' +
                        '</button></td>' +
                        '<td class="ad-hide-tablet"><span class="ad-table-muted">' + escapeHtml(department) + '</span></td>' +
                        '<td class="ad-number-col"><strong class="ao-rank-score">' + escapeHtml(score) + '</strong></td>' +
                        '<td><span class="erp-chip ' + (String(row.final_grade || '').indexOf('A') === 0 ? 'emerald' : 'blue') + '">' + escapeHtml(row.final_grade || '—') + '</span></td>' +
                    '</tr>';
                }).join('');
            }

            function leaderboardEmpty(message) {
                return '<tr><td colspan="5"><div class="ao-board-empty"><div class="ao-board-empty-copy">' +
                    '<span class="ao-board-empty-icon"><i data-lucide="trophy"></i></span>' +
                    '<strong>No published ranking yet</strong>' +
                    '<p>' + escapeHtml(message || 'The leaderboard will appear after appraisal results are published.') + '</p>' +
                '</div></div></td></tr>';
            }

            function normalizedLeaderboard(data) {
                var board = data.leaderboard || {};
                if ((!board.top_10 || !board.top_10.length) && data.workflow_insights && data.workflow_insights.score_leaderboard) {
                    var legacy = data.workflow_insights.score_leaderboard || [];
                    board = {
                        top_10: legacy.slice(0, 10),
                        rows: legacy,
                        total_ranked: legacy.length,
                        can_view_full: false,
                        full_scope: 'none',
                        my_rank: null,
                        available_cycles: board.available_cycles || [],
                        cycle: legacy[0] ? { cycle_id: legacy[0].cycle_id || 0, cycle_name: legacy[0].cycle_name || '', latest_result_at: legacy[0].published_at || '' } : null,
                        empty_message: 'The leaderboard will appear after appraisal results are published.'
                    };
                }
                if (!board.available_cycles) { board.available_cycles = []; }
                return board;
            }

            function filteredBoardRows() {
                var query = String(state.boardQuery || '').trim().toLowerCase();
                if (!query) { return state.boardRows.slice(); }
                return state.boardRows.filter(function (row) {
                    return [row.display_name, row.employee_name, row.employee_code, row.department_name, row.designation_name, row.final_grade]
                        .join(' ').toLowerCase().indexOf(query) !== -1;
                });
            }

            function renderFullBoard() {
                var rows = filteredBoardRows();
                if (elements.boardList) {
                    elements.boardList.innerHTML = rows.length ? rankRowsHtml(rows) : '<tr><td colspan="5"><div class="ao-empty">No leaderboard result matches this search.</div></td></tr>';
                }
                if (elements.boardCount) {
                    elements.boardCount.textContent = rows.length + (rows.length === 1 ? ' result' : ' results');
                }
                if (elements.boardExport) {
                    elements.boardExport.disabled = rows.length === 0;
                }
                refreshIcons();
            }

            function csvCell(value) {
                return '"' + String(value == null ? '' : value).replace(/"/g, '""') + '"';
            }

            function exportLeaderboard(rows, filename) {
                rows = rows || [];
                if (!rows.length) {
                    showToast('There are no published leaderboard rows to export.', true);
                    return;
                }
                var lines = [['Rank', 'Employee', 'Employee Code', 'Department', 'Designation', 'Final Score', 'Grade', 'Cycle']];
                rows.forEach(function (row) {
                    lines.push([
                        row.rank_no || '',
                        row.display_name || row.employee_name || '',
                        row.employee_code || '',
                        row.department_name || '',
                        row.designation_name || '',
                        row.final_score == null ? '' : row.final_score,
                        row.final_grade || '',
                        row.cycle_name || ''
                    ]);
                });
                var csv = lines.map(function (line) { return line.map(csvCell).join(','); }).join('\r\n');
                var blob = new Blob([csv], { type: 'text/csv;charset=utf-8' });
                var url = URL.createObjectURL(blob);
                var anchor = document.createElement('a');
                anchor.href = url;
                anchor.download = filename || 'appraisal-leaderboard.csv';
                document.body.appendChild(anchor);
                anchor.click();
                anchor.remove();
                URL.revokeObjectURL(url);
            }

            function routeAttrs(route, tab, row) {
                row = row || {};
                var attrs = ' data-ao-route="' + escapeHtml(route || '') + '"';
                if (tab) { attrs += ' data-ao-tab="' + escapeHtml(tab) + '"'; }
                ['assignment_id','cycle_id','calibration_id','result_id'].forEach(function (key) {
                    var value = parseInt(row[key] || 0, 10) || 0;
                    if (value > 0) { attrs += ' data-ao-' + key.replace(/_/g, '-') + '="' + escapeHtml(value) + '"'; }
                });
                if (row.workflow_stage) { attrs += ' data-ao-stage="' + escapeHtml(row.workflow_stage) + '"'; }
                return attrs;
            }

            function roleMetric(labelText, value, note, alert) {
                return '<article class="ad-role-metric' + (alert ? ' is-alert' : '') + '">' +
                    '<span>' + escapeHtml(labelText) + '</span><strong>' + escapeHtml(value) + '</strong><small>' + escapeHtml(note || '') + '</small>' +
                '</article>';
            }

            function currentCyclePhase(progress, cycle) {
                progress = progress || {};
                cycle = cycle || {};
                var total = parseInt(progress.total_assignments || 0, 10) || 0;
                var selfDone = parseInt(progress.self_done_count || 0, 10) || 0;
                var managerDone = parseInt(progress.manager_done_count || 0, 10) || 0;
                var deptDone = parseInt(progress.dept_approved_count || 0, 10) || 0;
                var hrDone = parseInt(progress.score_ready_count || 0, 10) || 0;
                var mgmtDone = parseInt(progress.management_approved_count || 0, 10) || 0;
                var published = parseInt(progress.published_count || 0, 10) || 0;
                var missingReviewers = parseInt(progress.missing_reviewer_count || 0, 10) || 0;

                if (!cycle.id) {
                    return { key: 'none', title: 'No active appraisal cycle', message: 'Create or publish a cycle to begin the appraisal workflow.', label: 'No active cycle' };
                }
                if (total <= 0) {
                    return { key: 'setup', title: 'Cycle is active but has no assignments', message: 'Open Cycle Setup and confirm employee scope and reviewer mappings before the workflow can begin.', label: 'Setup required' };
                }
                if (missingReviewers > 0) {
                    return { key: 'reviewers', title: 'Reviewer assignments need attention', message: missingReviewers + ' employee' + (missingReviewers === 1 ? '' : 's') + ' still need a valid reviewer before the review flow can progress cleanly.', label: 'Reviewer mapping' };
                }
                if (selfDone < total) {
                    return { key: 'self', title: selfDone === 0 ? 'Waiting for employee self-reviews' : 'Employee self-reviews are in progress', message: selfDone + ' of ' + total + ' employees have submitted. Manager review begins as each employee completes their self-review.', label: 'Self review' };
                }
                if (managerDone < total) {
                    return { key: 'manager', title: 'Manager reviews are in progress', message: managerDone + ' of ' + total + ' manager reviews are complete. The next milestone is department approval.', label: 'Manager review' };
                }
                if (deptDone < total) {
                    return { key: 'department', title: 'Department approvals are in progress', message: deptDone + ' of ' + total + ' employee appraisals have completed department approval.', label: 'Department approval' };
                }
                if (hrDone < total) {
                    return { key: 'calibration', title: 'HR calibration is in progress', message: hrDone + ' of ' + total + ' appraisal outcomes are finalized by HR and ready to move forward.', label: 'HR calibration' };
                }
                if (mgmtDone < total) {
                    return { key: 'management', title: 'Management approvals are in progress', message: mgmtDone + ' of ' + total + ' final appraisal decisions have management approval.', label: 'Management approval' };
                }
                if (published < total) {
                    return { key: 'publish', title: 'Approved results are ready to publish', message: published + ' of ' + total + ' results are published. Publish the remaining approved outcomes when ready.', label: 'Ready to publish' };
                }
                return { key: 'published', title: 'Current cycle results are published', message: 'All ' + total + ' assigned employee results have reached publication for this cycle.', label: 'Published' };
            }

            function renderRoleFocus(data) {
                if (!elements.roleFocus) { return; }
                var focus = data.viewer_focus || (data.workflow_insights && data.workflow_insights.viewer_focus) || data.audience || 'employee';
                elements.roleFocus.classList.toggle('is-admin-operations', focus === 'hr_admin');
                var summary = data.summary || {};
                var insights = data.workflow_insights || {};
                var cycle = insights.current_cycle || {};
                var my = insights.my_appraisal || {};
                var heroTitle = 'You are caught up';
                var heroMessage = 'No appraisal action is waiting for you right now.';
                var eyebrow = data.viewer_label || 'Appraisal workspace';
                var heroMeta = [];
                var heroAction = '';
                var metrics = [];

                if (focus === 'employee') {
                    var assignment = my.assignment || null;
                    if (!my.has_result && assignment) {
                        var status = String(assignment.status || '');
                        var returned = status === 'sent_back_to_employee';
                        heroTitle = returned ? 'Your self-review needs correction' : (status === 'not_started' || status === 'self_draft' ? 'Complete your self-review' : 'Your appraisal is moving through review');
                        heroMessage = returned ? 'Your review was returned for changes. Open it, address the feedback, and resubmit.' : (assignment.status_label || 'Open your current appraisal to see the next step.');
                        if (assignment.cycle_name) { heroMeta.push(assignment.cycle_name); }
                        if (assignment.self_review_due_label) { heroMeta.push('Due ' + assignment.self_review_due_label); }
                        heroAction = '<button type="button" class="erp-btn primary"' + routeAttrs('my-appraisal','current',{assignment_id:assignment.id,cycle_id:assignment.cycle_id}) + '><i data-lucide="file-pen-line"></i>' + (returned ? 'Resume Correction' : 'Open Current Review') + '</button>';
                    } else if (my.has_result) {
                        heroTitle = 'Your latest appraisal result is published';
                        heroMessage = 'Review your final outcome, feedback, documents, and acknowledgement status.';
                        if (my.cycle_name) { heroMeta.push(my.cycle_name); }
                        if (my.final_score != null) { heroMeta.push(numberValue(my.final_score,1) + '%'); }
                        if (my.final_grade) { heroMeta.push('Grade ' + my.final_grade); }
                        heroAction = '<button type="button" class="erp-btn primary"' + routeAttrs('my-appraisal','result',{result_id:my.id,assignment_id:my.assignment_id,cycle_id:my.cycle_id}) + '><i data-lucide="badge-check"></i>Open My Result</button>';
                    } else {
                        heroTitle = 'No employee action is waiting';
                        heroMessage = cycle.cycle_name ? ('Your current cycle is ' + cycle.cycle_name + '. We will surface an action here when you need to respond.') : 'You do not currently have an active appraisal assignment.';
                        heroAction = '<button type="button" class="erp-btn"' + routeAttrs('my-appraisal','current',{}) + '><i data-lucide="user-round"></i>Open My Appraisal</button>';
                    }
                    metrics = [
                        roleMetric('Needs action', summary.my_pending_reviews || 0, 'Current self-review tasks', (summary.my_pending_reviews || 0) > 0),
                        roleMetric('Returned', summary.my_sent_back_reviews || 0, 'Reviews needing correction', (summary.my_sent_back_reviews || 0) > 0),
                        roleMetric('Published results', summary.my_published_results || 0, 'Your available outcomes', false),
                        roleMetric('Evidence files', summary.my_evidence_files || 0, 'Files attached by you', false)
                    ];
                } else if (focus === 'reviewer') {
                    var queue = data.team_queue || [];
                    var first = queue[0] || null;
                    heroTitle = (summary.team_pending_reviews || 0) > 0 ? 'Manager reviews need your attention' : 'Your manager review queue is clear';
                    heroMessage = (summary.team_pending_reviews || 0) > 0 ? 'Open the highest-priority employee review, compare the self-review, and complete your manager assessment.' : 'There are no employee reviews currently ready for your action.';
                    if (cycle.cycle_name) { heroMeta.push(cycle.cycle_name); }
                    heroAction = '<button type="button" class="erp-btn primary"' + routeAttrs('team-appraisals','queue',first ? {assignment_id:first.id,cycle_id:first.cycle_id} : {}) + '><i data-lucide="users-round"></i>Open Review Queue</button>';
                    var overdue = queue.filter(function (row) { return String(row.due_state || '').toLowerCase() === 'overdue'; }).length;
                    metrics = [
                        roleMetric('Needs action', summary.team_pending_reviews || 0, 'Ready or draft manager reviews', (summary.team_pending_reviews || 0) > 0),
                        roleMetric('Overdue shown', overdue, 'Among priority queue items', overdue > 0),
                        roleMetric('Waiting on employee', summary.sent_back_reviews || 0, 'Returned self-reviews', false),
                        roleMetric('Active cycle', cycle.cycle_name || '—', cycle.status_label || 'No active cycle', false)
                    ];
                } else if (focus === 'management_approver') {
                    var mgmt = parseInt(summary.pending_management_approvals || 0,10) || 0;
                    heroTitle = mgmt ? 'Final approvals are waiting for management' : 'No management approvals are waiting';
                    heroMessage = mgmt ? 'Review the final HR-calibrated proposal and either approve it or return it to HR Calibration.' : 'You are caught up on final appraisal approvals.';
                    heroAction = '<button type="button" class="erp-btn primary"' + routeAttrs('review-finalize','queue',{}) + '><i data-lucide="shield-check"></i>Open Management Approvals</button>';
                    metrics = [
                        roleMetric('Management approvals', mgmt, 'Final decisions waiting', mgmt > 0),
                        roleMetric('Current cycle', cycle.cycle_name || '—', cycle.status_label || 'No active cycle', false),
                        roleMetric('Results published', summary.published_results || 0, 'Completed published outcomes', false),
                        roleMetric('Workflow progress', (insights.cycle_progress && insights.cycle_progress.workflow_progress_pct != null) ? numberValue(insights.cycle_progress.workflow_progress_pct,0) + '%' : '—', 'Current cycle completion', false)
                    ];
                } else if (focus === 'department_approver') {
                    var dept = parseInt(summary.pending_department_approvals || 0,10) || 0;
                    heroTitle = dept ? 'Department approvals need your decision' : 'No department approvals are waiting';
                    heroMessage = dept ? 'Review the manager recommendation and supporting appraisal evidence, then approve, return, or reject.' : 'You are caught up on department appraisal approvals.';
                    heroAction = '<button type="button" class="erp-btn primary"' + routeAttrs('review-finalize','queue',{}) + '><i data-lucide="user-check"></i>Open Department Approvals</button>';
                    metrics = [
                        roleMetric('Department approvals', dept, 'Decisions waiting', dept > 0),
                        roleMetric('Current cycle', cycle.cycle_name || '—', cycle.status_label || 'No active cycle', false),
                        roleMetric('Manager reviews done', insights.cycle_progress ? (insights.cycle_progress.manager_done_count || 0) : 0, 'Available for approval flow', false),
                        roleMetric('Workflow progress', (insights.cycle_progress && insights.cycle_progress.workflow_progress_pct != null) ? numberValue(insights.cycle_progress.workflow_progress_pct,0) + '%' : '—', 'Current cycle completion', false)
                    ];
                } else {
                    var progress = insights.cycle_progress || {};
                    var phase = currentCyclePhase(progress, cycle);
                    var actionCount = parseInt((insights.bottlenecks && insights.bottlenecks.total) || 0, 10) || 0;
                    var total = parseInt(progress.total_assignments || 0, 10) || 0;
                    var selfDone = parseInt(progress.self_done_count || 0, 10) || 0;
                    var managerDone = parseInt(progress.manager_done_count || 0, 10) || 0;
                    var downstreamPhase = total > 0 && selfDone >= total && managerDone >= total;

                    heroTitle = phase.title;
                    heroMessage = phase.message + (actionCount > 0 ? (' ' + actionCount + ' priority item' + (actionCount === 1 ? '' : 's') + ' also need attention.') : '');
                    if (cycle.cycle_name) { heroMeta.push(cycle.cycle_name); }
                    if (cycle.review_period_start_label && cycle.review_period_end_label) { heroMeta.push(cycle.review_period_start_label + ' – ' + cycle.review_period_end_label); }
                    heroMeta.push(phase.label);
                    heroAction = '<button type="button" class="erp-btn primary"' + routeAttrs('review-finalize','queue',{}) + '><i data-lucide="workflow"></i>Open Review & Finalize</button>' +
                        '<button type="button" class="erp-btn"' + routeAttrs('appraisal-setup','cycles',cycle.id ? {cycle_id:cycle.id} : {}) + '><i data-lucide="settings-2"></i>Open Cycle Setup</button>';

                    if (!downstreamPhase) {
                        metrics = [
                            roleMetric('Assigned', total, 'Employees in the current cycle', false),
                            roleMetric('Self submitted', selfDone + ' / ' + total, 'Employee self-reviews complete', total > 0 && selfDone < total),
                            roleMetric('Manager reviewed', managerDone + ' / ' + total, 'Manager reviews complete', selfDone >= total && managerDone < total),
                            roleMetric('Workflow', numberValue(progress.workflow_progress_pct || 0, 0) + '%', 'Overall current-cycle completion', false)
                        ];
                    } else {
                        var deptDone = parseInt(progress.dept_approved_count || 0, 10) || 0;
                        var hrDone = parseInt(progress.score_ready_count || 0, 10) || 0;
                        var mgmtDone = parseInt(progress.management_approved_count || 0, 10) || 0;
                        var publishedDone = parseInt(progress.published_count || 0, 10) || 0;
                        metrics = [
                            roleMetric('Department approved', deptDone + ' / ' + total, 'Department decisions complete', deptDone < total),
                            roleMetric('HR finalized', hrDone + ' / ' + total, 'Calibrated outcomes finalized', deptDone >= total && hrDone < total),
                            roleMetric('Management approved', mgmtDone + ' / ' + total, 'Final approvals complete', hrDone >= total && mgmtDone < total),
                            roleMetric('Published', publishedDone + ' / ' + total, 'Employee results released', mgmtDone >= total && publishedDone < total)
                        ];
                    }
                }

                elements.roleFocus.innerHTML = '<div class="ad-role-focus-hero"><div class="ad-role-focus-copy">' +
                    '<span class="ad-role-focus-eyebrow">' + escapeHtml(eyebrow) + '</span>' +
                    '<h2 class="ad-role-focus-title">' + escapeHtml(heroTitle) + '</h2>' +
                    '<p class="ad-role-focus-message">' + escapeHtml(heroMessage) + '</p>' +
                    (heroMeta.length ? '<div class="ad-role-focus-meta">' + heroMeta.map(function (item) { return '<span class="erp-chip slate">' + escapeHtml(item) + '</span>'; }).join('') + '</div>' : '') +
                    '</div><div class="ad-role-focus-actions">' + heroAction + '</div></div>' +
                    '<div class="ad-role-metrics">' + metrics.join('') + '</div>';
            }

            function renderLeaderboardCycleOptions(board) {
                if (!elements.leaderboardCycle) { return; }
                var cycles = board.available_cycles || [];
                var selectedId = parseInt((board.cycle && board.cycle.cycle_id) || state.leaderboardCycleId || 0, 10) || 0;
                if (!cycles.length) {
                    elements.leaderboardCycle.innerHTML = '<option value="">No published cycles</option>';
                    elements.leaderboardCycle.disabled = true;
                    state.leaderboardCycleId = 0;
                    return;
                }
                elements.leaderboardCycle.disabled = false;
                if (!selectedId || !cycles.some(function (row) { return parseInt(row.cycle_id, 10) === selectedId; })) {
                    selectedId = parseInt(cycles[0].cycle_id, 10) || 0;
                }
                state.leaderboardCycleId = selectedId;
                elements.leaderboardCycle.innerHTML = cycles.map(function (row) {
                    var id = parseInt(row.cycle_id, 10) || 0;
                    var labelText = row.cycle_name || ('Cycle #' + id);
                    if (row.cycle_code) { labelText += ' · ' + row.cycle_code; }
                    return '<option value="' + escapeHtml(id) + '"' + (id === selectedId ? ' selected' : '') + '>' + escapeHtml(labelText) + '</option>';
                }).join('');
            }

            function renderLeaderboard(data) {
                var board = normalizedLeaderboard(data);
                var top = board.top_10 || [];
                var cycle = board.cycle || {};
                var topAverage = 0;
                if (top.length) {
                    topAverage = top.reduce(function (total, row) { return total + (parseFloat(row.final_score) || 0); }, 0) / top.length;
                }

                renderLeaderboardCycleOptions(board);

                var hideDetachedSummary = data.audience === 'hr_admin';
                if (elements.myRank) {
                    elements.myRank.hidden = hideDetachedSummary;
                    elements.myRank.classList.toggle('is-hidden-by-role', hideDetachedSummary);
                    if (hideDetachedSummary) { elements.myRank.innerHTML = ''; }
                }

                var leaderboardCard = elements.leaderboard ? elements.leaderboard.closest('.ad-leaderboard-card') : null;
                if (leaderboardCard) { leaderboardCard.classList.toggle('is-empty', top.length === 0); }
                elements.leaderboardNote.textContent = top.length
                    ? ('Top 10 published results for ' + (cycle.cycle_name || 'the selected appraisal cycle') + '.')
                    : (board.empty_message || 'Leaderboard fills in once results are finalized and published.');
                elements.leaderboard.innerHTML = top.length ? rankRowsHtml(top) : leaderboardEmpty(board.empty_message);

                if (elements.boardMetrics) {
                    elements.boardMetrics.hidden = top.length === 0;
                    elements.boardMetrics.innerHTML = [
                        ['Cycle', cycle.cycle_name || 'No published cycle'],
                        ['Ranked employees', board.total_ranked || top.length || 0],
                        ['Top 10 average', top.length ? numberValue(topAverage, 1) + '%' : '—'],
                        ['Latest publication', dateLabel(cycle.latest_result_at || (top[0] && top[0].published_at))]
                    ].map(function (metric) {
                        return '<article class="ao-board-metric"><span>' + escapeHtml(metric[0]) + '</span><strong>' + escapeHtml(metric[1]) + '</strong></article>';
                    }).join('');
                }

                if (board.my_rank) {
                    var rank = parseInt(board.my_rank.rank_no, 10) || 0;
                    var total = parseInt(board.total_ranked, 10) || top.length || 0;
                    var percentile = rank > 0 && total > 0 ? Math.max(1, Math.round(((total - rank + 1) / total) * 100)) : 0;
                    elements.myRank.innerHTML = '<div class="ad-personal-row">' +
                        '<div class="ad-personal-identity"><span class="ad-section-icon ad-section-icon-purple"><i data-lucide="user-round"></i></span><div><span>Your published result</span><strong>' + escapeHtml(cycle.cycle_name || board.my_rank.cycle_name || 'Selected published cycle') + '</strong></div></div>' +
                        '<div class="ad-personal-stats">' +
                            '<div><span>Rank</span><strong>#' + escapeHtml(rank || '—') + ' <small>of ' + escapeHtml(total || '—') + '</small></strong></div>' +
                            '<div><span>Final score</span><strong>' + escapeHtml(board.my_rank.final_score == null ? '—' : numberValue(board.my_rank.final_score, 1) + '%') + '</strong></div>' +
                            '<div><span>Grade</span><strong>' + escapeHtml(board.my_rank.final_grade || '—') + '</strong></div>' +
                            '<div><span>Standing</span><strong>' + escapeHtml(percentile ? 'Top ' + Math.max(1, 101 - percentile) + '%' : '—') + '</strong></div>' +
                        '</div>' +
                        '<button type="button" class="erp-btn" data-ao-route="my-appraisal"><i data-lucide="file-badge"></i> Open My Result</button>' +
                    '</div>';
                } else if (top.length && data.audience === 'reviewer') {
                    elements.myRank.innerHTML = '<div class="ad-personal-row">' +
                        '<div class="ad-personal-identity"><span class="ad-section-icon ad-section-icon-purple"><i data-lucide="bar-chart-3"></i></span><div><span>Leaderboard scope</span><strong>' + escapeHtml(board.full_scope === 'team' ? 'Managed team results' : 'Organization results') + '</strong></div></div>' +
                        '<div class="ad-personal-stats">' +
                            '<div><span>Ranked employees</span><strong>' + escapeHtml(board.total_ranked || top.length) + '</strong></div>' +
                            '<div><span>Top score</span><strong>' + escapeHtml(top[0].final_score == null ? '—' : numberValue(top[0].final_score, 1) + '%') + '</strong></div>' +
                            '<div><span>Top grade</span><strong>' + escapeHtml(top[0].final_grade || '—') + '</strong></div>' +
                            '<div><span>Visibility</span><strong>Published only</strong></div>' +
                        '</div>' +
                    '</div>';
                } else if (top.length) {
                    elements.myRank.innerHTML = '<div class="ad-summary-empty"><span class="ad-section-icon ad-section-icon-purple"><i data-lucide="user-round-search"></i></span><div><strong>Your result is not published in this cycle</strong><p>You can view the public Top 10 now. Your personal rank will appear after your final result is published.</p></div><button type="button" class="erp-btn" data-ao-route="my-appraisal">Open My Appraisal</button></div>';
                } else {
                    if (data.audience === 'reviewer') {
                        elements.myRank.innerHTML = '<div class="ad-summary-empty"><span class="ad-section-icon ad-section-icon-purple"><i data-lucide="trophy"></i></span><div><strong>No published leaderboard yet</strong><p>Top performers will appear here automatically after the first appraisal results are published. Draft and finalized-but-unpublished outcomes remain private.</p></div></div>';
                    } else if (data.audience !== 'hr_admin') {
                        elements.myRank.innerHTML = '<div class="ad-summary-empty"><span class="ad-section-icon ad-section-icon-purple"><i data-lucide="award"></i></span><div><strong>Your result is not published yet</strong><p>Your personal rank and score will appear here when the final result is published.</p></div><button type="button" class="erp-btn" data-ao-route="my-appraisal">Open My Appraisal</button></div>';
                    }
                }

                var actions = [];
                if (top.length) {
                    actions.push('<button type="button" class="erp-btn" data-ao-top-export><i data-lucide="download"></i> Export Top 10</button>');
                }
                if (board.can_view_full) {
                    actions.push('<button type="button" class="erp-btn primary" data-ao-board-open><i data-lucide="list-ordered"></i> View full leaderboard</button>');
                }
                elements.leaderboardActions.innerHTML = actions.join('');

                state.boardRows = (board.rows || []).slice();
                state.boardQuery = '';
                if (elements.boardSearch) { elements.boardSearch.value = ''; }
                if (elements.boardScope) {
                    elements.boardScope.textContent = board.full_scope === 'organization'
                        ? 'Organization-wide published results for the selected cycle.'
                        : 'Published results for employees within your managed-team scope.';
                }
                renderFullBoard();
            }

            function routeForAction(type, focus) {
                if (type === 'employee_action') { return {route:'my-appraisal', tab:'current'}; }
                if (type === 'reviewer_action') { return {route:'team-appraisals', tab:'queue'}; }
                if (type === 'sent_back') {
                    if (focus === 'employee') { return {route:'my-appraisal', tab:'current'}; }
                    if (focus === 'reviewer') { return {route:'team-appraisals', tab:'queue'}; }
                    return {route:'review-finalize', tab:'queue'};
                }
                if (type === 'missing_reviewer') { return {route:'appraisal-setup', tab:'cycles'}; }
                if (type === 'publish_waiting') { return {route:'review-finalize', tab:'results'}; }
                return {route:'review-finalize', tab:'queue'};
            }

            function renderActions(data) {
                var insights = data.workflow_insights || {};
                var bottlenecks = insights.bottlenecks || {};
                var rows = bottlenecks.items || [];
                var audience = data.audience || 'employee';
                var focus = data.viewer_focus || insights.viewer_focus || audience;

                var attentionCard = elements.actions ? elements.actions.closest('.ad-attention-card') : null;
                if (attentionCard) { attentionCard.classList.toggle('is-empty', rows.length === 0); }
                elements.actionCount.textContent = rows.length + (rows.length === 1 ? ' item' : ' items');
                elements.actionNote.textContent = focus === 'hr_admin'
                    ? 'Approvals, calibration, publishing, and workflow blockers.'
                    : (focus === 'reviewer'
                        ? 'Self-review and manager-review work currently assigned to you.'
                        : 'Your current appraisal tasks and corrections.');

                if (!rows.length) {
                    elements.actions.innerHTML = '<div class="ad-attention-clear"><span class="ao-row-icon is-green"><i data-lucide="circle-check-big"></i></span><div><strong>No actions need your attention</strong><p>Nothing is currently blocked, overdue, or waiting for a decision in your role scope.</p></div></div>';
                    return;
                }

                elements.actions.innerHTML = rows.slice(0, 8).map(function (row) {
                    var destination = routeForAction(row.type || '', focus);
                    var tone = row.type === 'sent_back' ? 'orange' : (focus === 'hr_admin' || focus.indexOf('approver') >= 0 ? 'orange' : 'blue');
                    var targetTab = row.type === 'sent_back' ? destination.tab : (row.target_tab || destination.tab);
                    return '<button type="button" class="ao-action-item"' + routeAttrs(destination.route, targetTab, row) + '>' +
                        '<span class="ao-row-icon ' + toneClass(tone) + '"><i data-lucide="' + escapeHtml(row.icon || 'circle-alert') + '"></i></span>' +
                        '<span class="ao-row-copy"><strong>' + escapeHtml(row.title || 'Appraisal action') + '</strong><span>' + escapeHtml(row.message || '') + '</span></span>' +
                        '<span class="ao-row-arrow"><i data-lucide="arrow-right"></i></span>' +
                    '</button>';
                }).join('');
            }

            function renderCycle(data) {
                var insights = data.workflow_insights || {};
                var cycle = insights.current_cycle || null;
                var progress = insights.cycle_progress || {};
                var stages = insights.stages || [];

                elements.scope.textContent = data.viewer_label || insights.scope_label || 'Scoped view';

                if (!cycle || !cycle.id) {
                    elements.cycle.innerHTML = '<div class="ao-empty">No active appraisal cycle is available in your current scope.</div>';
                    elements.cycleNote.textContent = 'Cycle progress appears after a cycle is created and assigned.';
                    return;
                }

                var phase = currentCyclePhase(progress, cycle);
                elements.cycleNote.textContent = phase.message;

                var cycleMeta = [
                    cycle.review_period_start_label && cycle.review_period_end_label ? (cycle.review_period_start_label + ' – ' + cycle.review_period_end_label) : '',
                    cycle.template_name || ''
                ].filter(Boolean).join(' · ');

                var displayStages = stages.filter(function (stage) { return stage.key !== 'assigned'; });
                var stageHtml = displayStages.map(function (stage) {
                    var percentage = clampPercent(stage.pct || 0);
                    var isCurrent = false;
                    if (phase.key === 'self' && stage.key === 'self_done') { isCurrent = true; }
                    if (phase.key === 'manager' && stage.key === 'manager_done') { isCurrent = true; }
                    if (phase.key === 'department' && stage.key === 'dept_approved') { isCurrent = true; }
                    if (phase.key === 'calibration' && stage.key === 'score_ready') { isCurrent = true; }
                    if (phase.key === 'management' && stage.key === 'management_approved') { isCurrent = true; }
                    if ((phase.key === 'publish' || phase.key === 'published') && stage.key === 'published') { isCurrent = true; }
                    return '<div class="ao-stage-row' + (isCurrent ? ' is-current' : '') + '">' +
                        '<div class="ao-stage-copy"><strong>' + escapeHtml(stage.label || 'Stage') + '</strong><span>' + escapeHtml(stage.count || 0) + ' / ' + escapeHtml(stage.total || 0) + '</span></div>' +
                        '<progress class="ao-stage-progress" max="100" value="' + percentage + '" aria-label="' + escapeHtml(stage.label || 'Workflow stage') + ' ' + percentage + ' percent"></progress>' +
                        '<small>' + percentage + '% complete</small>' +
                    '</div>';
                }).join('');

                elements.cycle.innerHTML = '<div class="ao-cycle-summary">' +
                    '<div class="ao-cycle-head">' +
                        '<div><span class="ao-cycle-kicker">Current cycle</span><h3>' + escapeHtml(cycle.cycle_name || 'Appraisal cycle') + '</h3><p>' + escapeHtml(cycleMeta || 'Review period not configured') + '</p></div>' +
                        '<div class="ao-cycle-head-status"><span class="erp-chip blue">' + escapeHtml(cycle.status_label || label(cycle.status || 'active')) + '</span><span class="erp-chip slate">' + escapeHtml(phase.label) + '</span></div>' +
                    '</div>' +
                    '<div class="ao-cycle-metrics">' +
                        '<div class="ao-cycle-metric"><span>Assigned</span><strong>' + escapeHtml(progress.total_assignments || 0) + '</strong><small>Employee appraisals in scope</small></div>' +
                        '<div class="ao-cycle-metric"><span>Self submitted</span><strong>' + escapeHtml(progress.self_done_count || 0) + ' / ' + escapeHtml(progress.total_assignments || 0) + '</strong><small>Employee submissions complete</small></div>' +
                        '<div class="ao-cycle-metric"><span>Manager reviewed</span><strong>' + escapeHtml(progress.manager_done_count || 0) + ' / ' + escapeHtml(progress.total_assignments || 0) + '</strong><small>Manager reviews complete</small></div>' +
                        '<div class="ao-cycle-metric"><span>Overall workflow</span><strong>' + clampPercent(progress.workflow_progress_pct || 0) + '%</strong><small>Weighted lifecycle completion</small></div>' +
                    '</div>' +
                    '<div class="ao-cycle-phase"><span class="ao-row-icon is-green"><i data-lucide="route"></i></span><div><strong>' + escapeHtml(phase.title) + '</strong><p>' + escapeHtml(phase.message) + '</p></div></div>' +
                    '<div class="ao-stage-list">' + (stageHtml || '<div class="ao-empty">No workflow stage data is available.</div>') + '</div>' +
                '</div>';
            }

            function activityGroups(data) {
                var audience = data.audience || 'employee';
                var groups = [];

                if ((data.my_assignments || []).length || audience === 'employee' || audience === 'reviewer') {
                    groups.push({
                        id: 'my',
                        label: 'My reviews',
                        icon: 'clipboard-pen-line',
                        route: 'my-appraisal',
                        empty: 'No self-review assignment is visible.',
                        rows: data.my_assignments || [],
                        mapper: function (row) {
                            return {
                                title: row.cycle_name || 'Appraisal review',
                                meta: [row.review_period_start_label || '', row.review_period_end_label || '', row.self_review_due_label ? 'Due ' + row.self_review_due_label : ''].filter(Boolean).join(' · '),
                                status: row.status_label || label(row.status || ''),
                                icon: 'clipboard-check'
                            };
                        }
                    });
                }

                if ((data.team_queue || []).length || audience === 'reviewer') {
                    groups.push({
                        id: 'team',
                        label: 'Team queue',
                        icon: 'users-round',
                        route: 'team-appraisals',
                        empty: 'No team review is currently waiting.',
                        rows: data.team_queue || [],
                        mapper: function (row) {
                            return {
                                title: row.employee_name || 'Employee',
                                meta: [row.employee_code || '', row.cycle_name || ''].filter(Boolean).join(' · '),
                                status: row.status_label || label(row.status || ''),
                                icon: 'user-check'
                            };
                        }
                    });
                }

                groups.push({
                    id: 'cycles',
                    label: 'Active cycles',
                    icon: 'calendar-range',
                    route: audience === 'hr_admin' ? 'appraisal-setup' : 'my-appraisal',
                    empty: 'No active appraisal cycle is visible.',
                    rows: data.active_cycles || [],
                    mapper: function (row) {
                        var period = row.review_period_start_label && row.review_period_end_label
                            ? (row.review_period_start_label + ' – ' + row.review_period_end_label)
                            : (row.review_period_start_label || row.review_period_end_label || '');
                        return {
                            title: row.cycle_name || 'Appraisal cycle',
                            meta: [period, row.template_name || ''].filter(Boolean).join(' · '),
                            status: row.status_label || label(row.status || ''),
                            icon: 'calendar-days'
                        };
                    }
                });

                groups.push({
                    id: 'results',
                    label: 'Results',
                    icon: 'award',
                    route: audience === 'hr_admin' ? 'review-finalize' : (audience === 'reviewer' ? 'team-appraisals' : 'my-appraisal'),
                    empty: 'No final result is visible in your current scope.',
                    rows: data.final_results || [],
                    mapper: function (row) {
                        var score = row.final_score == null || row.final_score === '' ? 'Score pending' : 'Score ' + row.final_score + '%';
                        return {
                            title: row.employee_name || row.display_name || 'Employee result',
                            meta: [row.cycle_name || '', row.final_grade ? 'Grade ' + row.final_grade : '', score].filter(Boolean).join(' · '),
                            status: row.status_label || label(row.status || ''),
                            icon: 'file-badge'
                        };
                    }
                });

                return groups;
            }

            function renderActivity(data) {
                var groups = activityGroups(data);
                if (!groups.length) {
                    elements.segments.innerHTML = '';
                    elements.activityList.innerHTML = '<div class="ao-empty">No appraisal activity is visible.</div>';
                    elements.activityCount.textContent = '0 shown';
                    return;
                }

                if (!state.activeActivity || !groups.some(function (group) { return group.id === state.activeActivity; })) {
                    state.activeActivity = groups[0].id;
                }

                elements.segments.innerHTML = groups.map(function (group) {
                    return '<button type="button" class="ao-segment ' + (group.id === state.activeActivity ? 'is-active' : '') + '" data-ao-activity="' + escapeHtml(group.id) + '">' +
                        '<i data-lucide="' + escapeHtml(group.icon) + '"></i>' + escapeHtml(group.label) +
                    '</button>';
                }).join('');

                var selected = groups.filter(function (group) { return group.id === state.activeActivity; })[0] || groups[0];
                var rows = selected.rows || [];
                elements.activityCount.textContent = rows.length + ' shown';
                elements.activityNote.textContent = selected.label + ' available in your current role scope.';

                if (!rows.length) {
                    elements.activityList.innerHTML = '<div class="ao-empty">' + escapeHtml(selected.empty) + '</div>';
                    return;
                }

                elements.activityList.innerHTML = rows.slice(0, 6).map(function (row) {
                    var item = selected.mapper(row);
                    return '<button type="button" class="ao-activity-item" data-ao-route="' + escapeHtml(selected.route) + '">' +
                        '<span class="ao-row-icon"><i data-lucide="' + escapeHtml(item.icon || selected.icon) + '"></i></span>' +
                        '<span class="ao-row-copy"><strong>' + escapeHtml(item.title) + '</strong><span>' + escapeHtml(item.meta) + '</span></span>' +
                        '<span class="erp-chip blue ao-activity-status">' + escapeHtml(item.status || 'Open') + '</span>' +
                    '</button>';
                }).join('');
            }

            function render(data) {
                state.data = data;
                var insights = data.workflow_insights || {};
                var currentCycle = insights.current_cycle || {};
                if (elements.headerScope) { elements.headerScope.textContent = data.viewer_label || insights.scope_label || 'Role-scoped view'; }
                if (elements.headerContext) { elements.headerContext.textContent = currentCycle.cycle_name ? 'Appraisals · Current cycle' : 'Appraisals · No active cycle'; }
                renderRoleFocus(data);
                renderLeaderboard(data);
                renderActions(data);
                renderCycle(data);
                renderActivity(data);
                refreshIcons();
            }

            function renderError(message) {
                if (elements.roleFocus) { elements.roleFocus.innerHTML = '<div class="ao-empty">Unable to load your role-focused appraisal summary.</div>'; }
                if (elements.leaderboard) { elements.leaderboard.innerHTML = '<tr><td colspan="5"><div class="ao-empty">Unable to load appraisal leaderboard.</div></td></tr>'; }
                elements.actions.innerHTML = '<div class="ao-empty">Unable to load appraisal actions.</div>';
                elements.cycle.innerHTML = '<div class="ao-empty">Unable to load current cycle progress.</div>';
                elements.activityList.innerHTML = '<div class="ao-empty">Unable to load appraisal activity.</div>';
                showToast(message || 'Unable to load appraisal dashboard.', true);
            }

            function load() {
                if (state.loading || !endpoint) { return; }
                state.loading = true;
                var url = endpoint;
                if (state.leaderboardCycleId > 0) {
                    url += (url.indexOf('?') >= 0 ? '&' : '?') + 'cycle_id=' + encodeURIComponent(String(state.leaderboardCycleId));
                }
                fetchJson(url).then(render).catch(function (error) {
                    renderError(error.message || 'Unable to load appraisal dashboard.');
                }).finally(function () {
                    state.loading = false;
                });
            }

            page.addEventListener('click', function (event) {
                if (event.target.closest('[data-ao-top-export]')) {
                    var board = normalizedLeaderboard(state.data || {});
                    exportLeaderboard(board.top_10 || [], 'appraisal-leaderboard-top-10.csv');
                    return;
                }
                if (event.target.closest('[data-ao-board-open]')) {
                    if (elements.boardDrawer) {
                        elements.boardDrawer.hidden = false;
                        window.setTimeout(function () { if (elements.boardSearch) { elements.boardSearch.focus(); } }, 0);
                    }
                    return;
                }
                if (event.target.closest('[data-ao-board-close]') || event.target === elements.boardDrawer) {
                    if (elements.boardDrawer) { elements.boardDrawer.hidden = true; }
                    return;
                }
                if (event.target.closest('[data-ao-board-export]')) {
                    exportLeaderboard(filteredBoardRows(), 'appraisal-leaderboard-full.csv');
                    return;
                }

                var activityButton = event.target.closest('[data-ao-activity]');
                if (activityButton) {
                    state.activeActivity = activityButton.getAttribute('data-ao-activity') || '';
                    if (state.data) {
                        renderActivity(state.data);
                        refreshIcons();
                    }
                    return;
                }

                var routeButton = event.target.closest('[data-ao-route]');
                if (routeButton) {
                    var route = routeButton.getAttribute('data-ao-route');
                    if (route) {
                        var tab = routeButton.getAttribute('data-ao-tab') || '';
                        try {
                            if (tab) { sessionStorage.setItem('hrms_appraisal_pending_tab', tab); }
                        } catch (ignore) {}
                        var url = new URL(window.location.href);
                        ['cycle_id','assignment_id','calibration_id','result_id','workflow_stage','tab'].forEach(function (key) { url.searchParams.delete(key); });
                        [['cycle_id','data-ao-cycle-id'],['assignment_id','data-ao-assignment-id'],['calibration_id','data-ao-calibration-id'],['result_id','data-ao-result-id'],['workflow_stage','data-ao-stage']].forEach(function (pair) {
                            var value = routeButton.getAttribute(pair[1]);
                            if (value) { url.searchParams.set(pair[0], value); }
                        });
                        if (tab) { url.searchParams.set('tab', tab); }
                        url.hash = route;
                        window.location.href = url.toString();
                    }
                }
            });

            if (elements.leaderboardCycle) {
                elements.leaderboardCycle.addEventListener('change', function () {
                    state.leaderboardCycleId = parseInt(elements.leaderboardCycle.value || '0', 10) || 0;
                    load();
                });
            }

            if (elements.boardSearch) {
                elements.boardSearch.addEventListener('input', function () {
                    state.boardQuery = elements.boardSearch.value || '';
                    renderFullBoard();
                });
            }

            page.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && elements.boardDrawer && !elements.boardDrawer.hidden) {
                    elements.boardDrawer.hidden = true;
                }
            });

            var reloadButton = document.querySelector('[data-ao-reload]');
            if (reloadButton) {
                reloadButton.addEventListener('click', load);
            }

            load();
        })();
        </script>
    <?php endif; ?>
</section>

