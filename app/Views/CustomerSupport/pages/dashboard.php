<?php

$dashboard = isset($dashboard)
    ? $dashboard
    : array();


$summary = isset($dashboard['summary'])
    ? $dashboard['summary']
    : array();


$teamWorkload = isset($dashboard['team_workload'])
    ? $dashboard['team_workload']
    : array();


$recentTickets = isset($dashboard['recent_tickets'])
    ? $dashboard['recent_tickets']
    : array();


$unassignedTickets = isset($dashboard['unassigned_tickets'])
    ? $dashboard['unassigned_tickets']
    : array();


$slaAlerts = isset($dashboard['sla_alerts'])
    ? $dashboard['sla_alerts']
    : array();


$operationalSnapshot = isset($dashboard['operational_snapshot'])
    ? $dashboard['operational_snapshot']
    : array();

$dashFilters = isset($dashboard['filters']) && is_array($dashboard['filters'])
    ? $dashboard['filters']
    : array('range' => 'all', 'team' => '', 'source' => '', 'status' => '', 'agent' => '', 'from' => '', 'to' => '', 'range_label' => 'All time');
$dashOptions = isset($dashboard['filter_options']) && is_array($dashboard['filter_options'])
    ? $dashboard['filter_options']
    : array('teams' => array(), 'agents' => array(), 'sources' => array(), 'statuses' => array());
$sourceBoard = isset($dashboard['sources']) && is_array($dashboard['sources'])
    ? $dashboard['sources']
    : array('cards' => array(), 'other' => array(), 'range_label' => 'All time', 'bucket' => 'month');
$supportPerformance = isset($dashboard['support_performance']) && is_array($dashboard['support_performance'])
    ? $dashboard['support_performance']
    : array();
$csDashJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';

if (!function_exists('csDashboardTrendSvg')) {
    function csDashboardTrendSvg(array $points)
    {
        $width = 280;
        $height = 78;
        $count = count($points);
        if ($count < 1) {
            return '';
        }
        $max = 0;
        foreach ($points as $point) {
            $max = max($max, isset($point['count']) ? (int) $point['count'] : 0);
        }
        if ($max < 1) {
            return '';
        }
        $step = $count > 1 ? $width / ($count - 1) : 0;
        $coords = array();
        foreach ($points as $index => $point) {
            $value = isset($point['count']) ? (int) $point['count'] : 0;
            $x = $count > 1 ? round($index * $step, 1) : $width / 2;
            $y = round($height - 8 - (($value / $max) * ($height - 16)), 1);
            $coords[] = $x . ',' . $y;
        }
        $line = implode(' ', $coords);
        $area = '0,' . $height . ' ' . $line . ' ' . $width . ',' . $height;

        return '<svg class="cs-dash-chart" viewBox="0 0 ' . $width . ' ' . $height . '" role="img" aria-label="Tickets created">'
            . '<polygon points="' . $area . '" class="cs-dash-chart-area"></polygon>'
            . '<polyline points="' . $line . '" class="cs-dash-chart-line"></polyline>'
            . '</svg>';
    }
}

?>


<style>

/* =========================================================
   CUSTOMER SUPPORT DASHBOARD
   ========================================================= */

.dashboard-page {
    width: 100%;
    min-width: 0;
}


/* =========================================================
   DASHBOARD HEADER
   ========================================================= */

.dashboard-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 26px;
}


.dashboard-title {
    margin: 0;
    color: var(--cs-text);
    font-size: 28px;
    line-height: 1.2;
    font-weight: 700;
}


.dashboard-description {
    margin: 7px 0 0;
    color: var(--cs-text-muted);
    font-size: 14px;
}


.dashboard-actions {
    display: flex;
    align-items: center;
    gap: 9px;
}


.dashboard-button {
    height: 36px;
    padding: 0 14px;
    border: 1px solid #d3dbe8;
    border-radius: 10px;
    background: var(--cs-surface);
    color: #334155;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
}


.dashboard-button:hover {
    background: #f8fafc;
}


.dashboard-button.primary {
    border-color: var(--cs-brand);
    background: var(--cs-brand);
    color: #ffffff;
}


.dashboard-button.primary:hover {
    background: var(--cs-brand-strong);
}


/* =========================================================
   KPI CARDS
   ========================================================= */

.summary-grid {
    display: grid;
    grid-template-columns:
        repeat(6, minmax(0, 1fr));

    gap: 13px;

    margin-bottom: 18px;
}


.summary-card {
    min-width: 0;
    height: 100%;
    display: flex;
    flex-direction: column;
    padding: 14px 16px;
    border: 1px solid var(--cs-border);
    border-radius: var(--cs-radius-sm);
    background: var(--cs-surface);
    box-shadow: var(--cs-shadow-sm);
}


.summary-card-top {
    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 8px;
}


.summary-label {
    min-width: 0;
    color: var(--cs-text-muted);
    font-size: 13px;
    font-weight: 600;
    line-height: 1.2;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}


.summary-icon {
    width: 28px;

    height: 28px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 8px;
    flex: 0 0 auto;
    background: var(--cs-surface-2);
    color: var(--cs-text-muted);

    font-size: 13.5px;

    font-weight: 700;
}


.summary-value {
    margin-top: 14px;
    color: var(--cs-text);
    font-size: 26px;
    line-height: 1;
    font-weight: 700;
}


.summary-note {
    margin-top: 2px;
    min-height: 1.3em;
    color: var(--cs-text-muted);
    font-size: 12px;
    line-height: 1.3;
}
.summary-delta{display:flex;align-items:center;gap:4px;margin-top:auto;padding-top:8px;min-height:1.3em;font-size:12.5px;font-weight:700;line-height:1.2}
.summary-delta.tone-good{color:var(--cs-success)}
.summary-delta.tone-bad{color:var(--cs-danger)}
.summary-delta.tone-neutral{color:var(--cs-brand)}
.summary-delta.tone-flat{color:var(--cs-text-muted);font-weight:600}
.summary-icon.tone-brand{background:var(--cs-brand-soft);color:var(--cs-brand)}
.summary-icon.tone-warn{background:color-mix(in srgb, var(--cs-warning) 16%, var(--cs-surface));color:var(--cs-warning)}
.summary-icon.tone-bad{background:color-mix(in srgb, var(--cs-danger) 14%, var(--cs-surface));color:var(--cs-danger)}
.summary-icon.tone-good{background:color-mix(in srgb, var(--cs-success) 16%, var(--cs-surface));color:var(--cs-success)}


.summary-card.warning .summary-value {
    color: var(--cs-warning);
}


.summary-card.danger .summary-value {
    color: var(--cs-danger);
}


.summary-card.success .summary-value {
    color: var(--cs-success);
}


/* =========================================================
   PANELS
   ========================================================= */

.dashboard-grid {

    display: grid;

    grid-template-columns:
        minmax(0, 1.35fr)
        minmax(300px, .65fr);

    gap: 18px;

    margin-bottom: 18px;
}


.dashboard-panel {
    overflow: hidden;
    border: 1px solid var(--cs-border);
    border-radius: var(--cs-radius-sm);
    background: var(--cs-surface);
    box-shadow: var(--cs-shadow-sm);
}


.panel-header {

    min-height: 55px;

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;

    padding:
        0 18px;

    border-bottom: 1px solid var(--cs-border);
}


.panel-title {

    margin: 0;

    color: var(--cs-text);

    font-size: 14px;

    font-weight: 700;
}


.panel-link {

    padding: 0;

    border: 0;

    background: transparent;

    color: var(--cs-brand);

    font-size: 13px;

    font-weight: 600;

    cursor: pointer;

    text-decoration: none;
}


.panel-link:hover {

    text-decoration: underline;
}


/* =========================================================
   TEAM WORKLOAD
   ========================================================= */

.team-row {

    padding:
        15px 18px;

    border-bottom:
        1px solid #f1f5f9;
}


.team-row:last-child {

    border-bottom: 0;
}


.team-row-top {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;

    margin-bottom: 9px;
}


.team-name {

    color: #334155;

    font-size: 13.5px;

    font-weight: 600;
}


.team-total {

    color: var(--cs-text-muted);

    font-size: 13px;
}


.team-progress {

    height: 6px;

    overflow: hidden;

    border-radius: 999px;

    background: #eef1f7;
}


.team-progress-bar {

    height: 100%;

    min-width: 4px;

    border-radius: 999px;

    background: var(--cs-brand);
}


.team-meta {

    display: flex;

    justify-content: space-between;

    gap: 15px;

    margin-top: 8px;

    color: #94a3b8;

    font-size: 12.5px;
}


/* =========================================================
   SLA
   ========================================================= */

.sla-list {

    padding: 0;
}


.sla-item {

    display: flex;

    gap: 11px;

    padding:
        15px 18px;

    border-bottom:
        1px solid #f1f5f9;
}


.sla-item:last-child {

    border-bottom: 0;
}


.sla-indicator {

    width: 7px;

    height: 7px;

    margin-top: 5px;

    flex-shrink: 0;

    border-radius: 50%;

    background: #f59e0b;
}


.sla-indicator.breach {

    background: #dc2626;
}


.sla-content {

    min-width: 0;
}


.sla-ticket {

    color: var(--cs-text-muted);

    font-size: 12.5px;

    font-weight: 700;
}


.sla-subject {

    max-width: 250px;

    margin-top: 3px;

    overflow: hidden;

    color: #334155;

    font-size: 13px;

    font-weight: 600;

    text-overflow: ellipsis;

    white-space: nowrap;
}


.sla-time {

    margin-top: 4px;

    color: #94a3b8;

    font-size: 12.5px;
}


/* =========================================================
   RECENT TICKETS
   ========================================================= */

.ticket-table-wrapper {

    width: 100%;

    overflow-x: auto;
}


.ticket-table {

    width: 100%;

    min-width: 850px;

    border-collapse: collapse;
}


.ticket-table th {

    padding:
        11px 16px;

    background: #f8fafc;

    color: #94a3b8;

    font-size: 12px;

    font-weight: 700;

    letter-spacing: .04em;

    text-align: left;

    text-transform: uppercase;

    white-space: nowrap;
}


.ticket-table td {

    padding:
        13px 16px;

    border-top:
        1px solid #f1f5f9;

    color: #475569;

    font-size: 13px;

    white-space: nowrap;
}


.ticket-table tbody tr:hover {

    background: #fafcff;
}


.ticket-id {

    color: var(--cs-brand);

    font-size: 12.5px;

    font-weight: 700;
}


.ticket-subject {

    max-width: 230px;

    overflow: hidden;

    color: #1e293b;

    font-weight: 600;

    text-overflow: ellipsis;

    white-space: nowrap;
}


.ticket-customer {

    color: var(--cs-text-muted);
}


/* =========================================================
   BADGES
   ========================================================= */

.status-badge,
.priority-badge {

    display: inline-flex;

    align-items: center;

    border-radius: 999px;

    padding:
        4px 7px;

    font-size: 12px;

    font-weight: 700;
}


.status-open {

    background: var(--cs-brand-soft);

    color: var(--cs-brand-strong);
}


.status-progress {

    background: var(--cs-brand-soft);

    color: var(--cs-brand);
}


.status-pending {

    background: #fff7ed;

    color: #c2410c;
}


.status-resolved {

    background: #ecfdf5;

    color: #047857;
}


.priority-critical {

    background: #fef2f2;

    color: #b91c1c;
}


.priority-high {

    background: #fff7ed;

    color: #c2410c;
}


.priority-medium {

    background: #fefce8;

    color: #a16207;
}


.priority-low {

    background: #f1f5f9;

    color: var(--cs-text-muted);
}


/* =========================================================
   LOWER GRID
   ========================================================= */

.lower-grid {

    display: grid;

    grid-template-columns:
        minmax(0, 1fr)
        minmax(0, 1fr);

    gap: 18px;
}


.unassigned-item {

    display: flex;

    align-items: center;

    justify-content: space-between;

    gap: 15px;

    padding:
        14px 18px;

    border-bottom:
        1px solid #f1f5f9;
}


.unassigned-item:last-child {

    border-bottom: 0;
}


.unassigned-main {

    min-width: 0;
}


.unassigned-id {

    color: var(--cs-brand);

    font-size: 12.5px;

    font-weight: 700;
}


.unassigned-subject {

    max-width: 350px;

    margin-top: 4px;

    overflow: hidden;

    color: #334155;

    font-size: 13px;

    font-weight: 600;

    text-overflow: ellipsis;

    white-space: nowrap;
}


.unassigned-customer {

    margin-top: 3px;

    color: #94a3b8;

    font-size: 12.5px;
}


.unassigned-side {

    flex-shrink: 0;

    text-align: right;
}


.unassigned-age {

    margin-top: 4px;

    color: #94a3b8;

    font-size: 12px;
}


/* =========================================================
   SNAPSHOT
   ========================================================= */

.snapshot-grid {

    display: grid;

    grid-template-columns:
        repeat(2, minmax(0, 1fr));

    gap: 11px;

    padding: 17px;
}


.snapshot-card {

    padding: 14px;

    border:
        1px solid #eef1f7;

    border-radius: 12px;
}


.snapshot-label {

    color: #94a3b8;

    font-size: 12.5px;
}


.snapshot-value {

    margin-top: 6px;

    color: var(--cs-text);

    font-size: 22px;

    font-weight: 700;
}


.cs-dash-filters{display:flex;flex-wrap:wrap;gap:10px 12px;align-items:flex-end;margin:0 0 12px;padding:12px;background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:var(--cs-radius-sm);box-shadow:var(--cs-shadow-sm)}
.cs-dash-filters label{display:flex;flex-direction:column;gap:4px;flex:1 1 140px;min-width:0;margin:0;color:var(--cs-text-muted);font-size:12px;font-weight:600}
.cs-dash-filters select,.cs-dash-filters input,.cs-dash-filters .dashboard-button{width:100%;height:34px;box-sizing:border-box;border:1px solid var(--cs-border);border-radius:6px;background-color:var(--cs-surface);color:var(--cs-text);padding:0 8px;font:inherit}
.cs-dash-reset{height:34px;display:inline-flex;align-items:center;flex:0 0 auto;color:var(--cs-brand);font-size:13px;font-weight:650;text-decoration:none;white-space:nowrap}
.cs-dash-note{margin:0 0 14px;color:var(--cs-text-muted);font-size:12px;line-height:1.4}
.cs-dash-sources,.cs-dash-ops{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:14px;align-items:stretch}
.cs-dash-card{min-width:0;height:100%;min-height:292px;display:flex;flex-direction:column;background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:var(--cs-radius-sm);box-shadow:var(--cs-shadow-sm);padding:14px 16px}
.cs-dash-card h2{margin:0;font-size:15px;line-height:1.25;color:var(--cs-text);min-height:2.5em}
.cs-dash-card .cs-dash-sub{margin:2px 0 0;min-height:2.6em;color:var(--cs-text-muted);font-size:12px;line-height:1.3}
.cs-dash-head{display:flex;gap:10px;align-items:flex-start;min-height:58px}
.cs-dash-icon{width:36px;height:36px;border-radius:10px;display:flex;align-items:center;justify-content:center;background:var(--cs-brand-soft);color:var(--cs-brand);flex:0 0 auto}
.cs-dash-statuses{margin:8px 0;min-height:52px}
.cs-mini-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:6px}
.cs-mini{min-width:0;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);padding:6px 4px;text-align:center}
.cs-mini b{display:block;color:var(--cs-text);font-size:16px;line-height:1.1;font-weight:700}
.cs-mini span{display:flex;align-items:center;justify-content:center;gap:4px;margin-top:4px;color:var(--cs-text-muted);font-size:10px;font-weight:650;line-height:1.2}
.cs-mini i{display:block;width:6px;height:6px;border-radius:99px;flex:0 0 auto}
@media (max-width:560px){.cs-mini-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
.cs-dash-status{font-size:12px;color:var(--cs-text);font-weight:600;white-space:nowrap}
.cs-dash-status i{display:inline-block;width:8px;height:8px;border-radius:99px;margin-right:4px}
.cs-st-new{background:#3b82f6}.cs-st-open{background:var(--cs-warning)}.cs-st-progress{background:var(--cs-warning)}.cs-st-pending{background:#a855f7}.cs-st-unassigned{background:var(--cs-text-muted)}.cs-st-resolved{background:var(--cs-success)}.cs-st-closed{background:var(--cs-text-muted)}.cs-st-other{background:var(--cs-text-muted)}
.cs-dash-chart-slot{height:86px;flex:0 0 86px;display:flex;flex-direction:column;justify-content:flex-end}
.cs-dash-chart{width:100%;height:64px;display:block}
.cs-dash-chart-line{fill:none;stroke:var(--cs-brand);stroke-width:2}
.cs-dash-chart-area{fill:var(--cs-brand);opacity:.16}
.cs-dash-empty{margin:0;color:var(--cs-text-muted);font-size:12.5px}
.cs-dash-legend{margin-top:4px;font-size:11.5px;line-height:1.3;color:var(--cs-text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cs-dash-foot{margin-top:auto;padding-top:8px}
.cs-dash-ops>.dashboard-panel{height:320px;display:flex;flex-direction:column;min-width:0}
.cs-dash-scroll{flex:1 1 auto;min-height:0;overflow:auto;padding:12px 16px 14px}
.cs-dash-ops .team-row{padding:8px 0;border-bottom:1px solid var(--cs-border)}
.cs-dash-ops .team-name{color:var(--cs-text)}
.cs-dash-ops .team-progress{background:var(--cs-surface-2)}
.cs-dash-ops .team-meta,.cs-dash-ops .sla-time,.cs-dash-ops .sla-subject{color:var(--cs-text-muted)}
.cs-dash-ops .sla-ticket a{color:var(--cs-brand);font-weight:650;text-decoration:none}
.snapshot-card{border-color:var(--cs-border);background:var(--cs-surface-2)}
.snapshot-label{color:var(--cs-text-muted)}
.cs-dash-ops .sla-item{padding:8px 0;border-bottom:1px solid var(--cs-border)}
.cs-perf{display:flex;flex-direction:column;gap:10px}
.cs-perf-row{display:flex;align-items:center;gap:10px;padding:8px 0;border-bottom:1px solid var(--cs-border)}
.cs-perf-row > div span{display:block;color:var(--cs-text-muted);font-size:12px}
.cs-perf-row strong{display:block;margin-top:2px;color:var(--cs-text);font-size:18px;line-height:1.2}
.cs-dash-legend.cs-perf-note{white-space:normal;margin-top:10px}
@media (max-width:1180px){
    .summary-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
    .cs-dash-sources,.cs-dash-ops{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media (max-width:760px){
    .summary-grid,.cs-dash-sources,.cs-dash-ops{grid-template-columns:1fr}
    .cs-dash-ops>.dashboard-panel{height:300px}
}

/* =========================================================
   RESPONSIVE
   ========================================================= */

@media (max-width: 1250px) {

    .summary-grid {

        grid-template-columns:
            repeat(3, minmax(0, 1fr));

    }

}


@media (max-width: 950px) {

    .dashboard-grid,
    .lower-grid {

        grid-template-columns: 1fr;

    }

}


@media (max-width: 700px) {

    .dashboard-header {

        flex-direction: column;

    }


    .dashboard-actions {

        width: 100%;

    }


    .dashboard-button {

        flex: 1;

    }


    .summary-grid,
    .cs-dash-sources,
    .cs-dash-ops {

        grid-template-columns: 1fr;

    }

}


@media (max-width: 430px) {

    .summary-grid {

        grid-template-columns: 1fr;

    }


    .snapshot-grid {

        grid-template-columns: 1fr;

    }


    .dashboard-title {

        font-size: 24px;

    }

}

</style>


<div class="dashboard-page">


    <!-- =====================================================
         DASHBOARD HEADER
    ====================================================== -->

    <div class="dashboard-header">


        <div>

            <h1 class="dashboard-title">
                Dashboard
            </h1>


            <p class="dashboard-description">
                Monitor customer support operations,
                workload and service performance.
            </p>

        </div>


        <div class="dashboard-actions">


            <button
                type="button"
                class="dashboard-button"
                onclick="refreshSupportDashboard()"
            >
                Refresh
            </button>


            <button
                type="button"
                class="dashboard-button primary"
                onclick="createSupportTicket()"
            >
                + New Ticket
            </button>


        </div>


    </div>


    <!-- =====================================================
         KPI SUMMARY
    ====================================================== -->

    <?php
    $kpiComparisons = isset($dashboard['comparisons']) && is_array($dashboard['comparisons'])
        ? $dashboard['comparisons']
        : array();
    $kpiCards = array(
        array('key' => 'total_tickets', 'label' => 'Total Tickets', 'note' => 'All support tickets', 'tone' => 'tone-brand', 'icon' => '<path d="M3 8.6V6.5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v2.1a2.4 2.4 0 0 0 0 6.8v2.1a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-2.1a2.4 2.4 0 0 0 0-6.8Z"/><path d="M9.5 9v6"/>'),
        array('key' => 'new_tickets', 'label' => 'New Tickets', 'note' => 'Awaiting action', 'tone' => 'tone-brand', 'icon' => '<circle cx="12" cy="12" r="8.6"/><path d="M12 8.2v7.6M8.2 12h7.6"/>'),
        array('key' => 'open_tickets', 'label' => 'Open Tickets', 'note' => 'Currently active', 'tone' => 'tone-brand', 'icon' => '<path d="M4 7.5a2 2 0 0 1 2-2h3.4l1.8 2.2H18a2 2 0 0 1 2 2v1.1"/><path d="M3.4 12.4h17.2l-1.5 5.6a2 2 0 0 1-1.9 1.5H6.8a2 2 0 0 1-1.9-1.5L3.4 12.4Z"/>'),
        array('key' => 'pending_assignment', 'label' => 'Unassigned', 'note' => 'Need assignment', 'tone' => 'tone-warn', 'icon' => '<circle cx="10" cy="8.4" r="3.4"/><path d="M4 20v-.8a4.4 4.4 0 0 1 4.4-4.4h3.2"/><path d="M16.5 14.5v3.2M16.5 20.2h.01"/>'),
        array('key' => 'sla_breached', 'label' => 'SLA Breached', 'note' => 'Open tickets currently breached', 'tone' => 'tone-bad', 'icon' => '<path d="M12 4.4 3.1 19.6h17.8L12 4.4Z"/><path d="M12 10.2v3.9M12 16.8h.01"/>'),
        array('key' => 'resolved_tickets', 'label' => 'Resolved', 'note' => 'Successfully resolved', 'tone' => 'tone-good', 'icon' => '<circle cx="12" cy="12" r="8.6"/><path d="m8.2 12.4 2.6 2.6 5-5.5"/>')
    );
    ?>
    <div class="summary-grid">
        <?php foreach ($kpiCards as $kpi): ?>
            <?php
            $change = isset($kpiComparisons[$kpi['key']]) ? $kpiComparisons[$kpi['key']] : array('show' => false);
            $arrow = '';
            if (!empty($change['show']) && isset($change['direction']) && $change['direction'] === 'up') {
                $arrow = '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M6 14l6-6 6 6"/></svg>';
            } elseif (!empty($change['show']) && isset($change['direction']) && $change['direction'] === 'down') {
                $arrow = '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M6 10l6 6 6-6"/></svg>';
            }
            ?>
            <div class="summary-card">
                <div class="summary-card-top">
                    <span class="summary-label"><?= esc($kpi['label']) ?></span>
                    <span class="summary-icon <?= esc($kpi['tone']) ?>"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $kpi['icon'] ?></svg></span>
                </div>
                <div class="summary-value"<?= $csDashJson !== '' ? ' data-cs-kpi="' . esc($kpi['key'], 'attr') . '"' : '' ?>><?= $csDashJson !== '' ? '…' : number_format((int) (isset($summary[$kpi['key']]) ? $summary[$kpi['key']] : 0)) ?></div>
                <?php if (!empty($change['show']) && empty($change['unavailable']) && $change['text'] !== ''): ?>
                    <div class="summary-delta tone-<?= esc(isset($change['tone']) ? $change['tone'] : 'flat') ?>"><?= $arrow ?><?= esc($change['text']) ?></div>
                    <div class="summary-note"><?= esc($change['label']) ?></div>
                <?php elseif (!empty($change['show'])): ?>
                    <div class="summary-delta tone-flat"></div>
                    <div class="summary-note"><?= esc($change['label']) ?></div>
                <?php else: ?>
                    <div class="summary-delta tone-flat" data-cs-delta="<?= esc($kpi['key'], 'attr') ?>"></div>
                    <div class="summary-note" data-cs-note="<?= esc($kpi['key'], 'attr') ?>" data-cs-note-default="<?= esc($kpi['note'], 'attr') ?>"><?= esc($kpi['note']) ?></div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <form class="cs-dash-filters" method="get" action="<?= esc(site_url('customer-support/dashboard')) ?>">
        <label>Team
            <select name="team" id="csDashTeam" onchange="this.form.submit()">
                <option value="">All Teams</option>
                <?php foreach ($dashOptions['teams'] as $teamName): ?>
                    <option value="<?= esc($teamName, 'attr') ?>"<?= (isset($dashFilters['team']) && $dashFilters['team'] === $teamName) ? ' selected' : '' ?>><?= esc($teamName) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Source
            <select name="source" id="csDashSource" onchange="this.form.submit()">
                <option value="">All Sources</option>
                <?php foreach ($dashOptions['sources'] as $sourceName): ?>
                    <?php $sourceLabel = $sourceName === 'Portal' ? 'Customer Portal' : $sourceName; ?>
                    <option value="<?= esc($sourceName, 'attr') ?>"<?= (isset($dashFilters['source']) && $dashFilters['source'] === $sourceName) ? ' selected' : '' ?>><?= esc($sourceLabel) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Status
            <select name="status" id="csDashStatus" onchange="this.form.submit()">
                <option value="">All Statuses</option>
                <?php foreach ($dashOptions['statuses'] as $statusName): ?>
                    <option value="<?= esc($statusName, 'attr') ?>"<?= (isset($dashFilters['status']) && $dashFilters['status'] === $statusName) ? ' selected' : '' ?>><?= esc($statusName) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Assignee
            <select name="agent" id="csDashAgent" onchange="this.form.submit()">
                <option value="">All Assignees</option>
                <?php foreach ($dashOptions['agents'] as $agentName): ?>
                    <option value="<?= esc($agentName, 'attr') ?>"<?= (isset($dashFilters['agent']) && $dashFilters['agent'] === $agentName) ? ' selected' : '' ?>><?= esc($agentName) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>Time Range
            <select name="range" onchange="this.form.submit()">
                <?php
                $rangeOptions = array(
                    'all' => 'All Time',
                    'today' => 'Today',
                    '7d' => 'Last 7 Days',
                    '30d' => 'Last 30 Days',
                    'month' => 'This Month',
                    'custom' => 'Custom Range'
                );
                $selectedRange = isset($dashFilters['range']) ? $dashFilters['range'] : 'all';
                foreach ($rangeOptions as $rangeKey => $rangeText):
                ?>
                    <option value="<?= esc($rangeKey, 'attr') ?>"<?= $selectedRange === $rangeKey ? ' selected' : '' ?>><?= esc($rangeText) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="cs-dash-custom"<?= $selectedRange === 'custom' ? '' : ' hidden' ?>>From
            <input type="date" name="from" value="<?= esc(isset($dashFilters['from']) ? $dashFilters['from'] : '', 'attr') ?>">
        </label>
        <label class="cs-dash-custom"<?= $selectedRange === 'custom' ? '' : ' hidden' ?>>To
            <input type="date" name="to" value="<?= esc(isset($dashFilters['to']) ? $dashFilters['to'] : '', 'attr') ?>">
        </label>
        <?php if ($selectedRange === 'custom'): ?>
            <button class="dashboard-button" type="submit">Apply</button>
        <?php endif; ?>
        <a class="cs-dash-reset" href="<?= esc(site_url('customer-support/dashboard')) ?>">Reset Filters</a>
    </form>
    <p class="cs-dash-note" id="csDashRangeNote">Time range limits tickets by created date (<span id="csDashRangeLabel"><?= esc(isset($dashFilters['range_label']) ? $dashFilters['range_label'] : 'All time') ?></span>). Status counts are each ticket’s current status. Unassigned is an assignment count and is not added to those status totals.</p>

    <div class="cs-dash-sources" id="csDashSources">
        <?php if ($csDashJson !== ''): ?>
            <p class="cs-dash-empty">Loading source breakdown…</p>
        <?php else: ?>
        <?php
        $sourceIcons = array(
            'Internal' => '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h5"/>',
            'Portal' => '<circle cx="12" cy="12" r="8"/><path d="M4 12h16M12 4c2.2 2.4 3.3 5.1 3.3 8S14.2 17.6 12 20c-2.2-2.4-3.3-5.1-3.3-8S9.8 6.4 12 4Z"/>',
            'Email' => '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/>'
        );
        foreach ($sourceBoard['cards'] as $card):
            $ticketQuery = array('source' => $card['source']);
            if (!empty($dashFilters['team'])) {
                $ticketQuery['team'] = $dashFilters['team'];
            }
            if (!empty($dashFilters['agent'])) {
                $ticketQuery['agent'] = $dashFilters['agent'];
            }
            if (!empty($dashFilters['status'])) {
                $ticketQuery['status'] = $dashFilters['status'];
            }
        ?>
        <section class="cs-dash-card">
            <div class="cs-dash-head">
                <span class="cs-dash-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><?= $sourceIcons[$card['source']] ?></svg></span>
                <div>
                    <h2><?= esc($card['title']) ?></h2>
                    <p class="cs-dash-sub"><?= esc($card['description']) ?></p>
                </div>
            </div>
            <?php
            $boxes = isset($card['boxes']) && is_array($card['boxes']) ? $card['boxes'] : array();
            $miniCards = array(
                array('key' => 'new', 'label' => 'New', 'dot' => 'cs-st-new'),
                array('key' => 'open', 'label' => 'Open', 'dot' => 'cs-st-open'),
                array('key' => 'pending', 'label' => 'Pending', 'dot' => 'cs-st-pending'),
                array('key' => 'unassigned', 'label' => 'Unassigned', 'dot' => 'cs-st-unassigned'),
                array('key' => 'resolved', 'label' => 'Resolved', 'dot' => 'cs-st-resolved')
            );
            ?>
            <div class="cs-dash-statuses">
                <div class="cs-mini-grid">
                    <?php foreach ($miniCards as $mini): ?>
                        <div class="cs-mini">
                            <b><?= (int) (isset($boxes[$mini['key']]) ? $boxes[$mini['key']] : 0) ?></b>
                            <span><i class="<?= esc($mini['dot']) ?>"></i><?= esc($mini['label']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="cs-dash-chart-slot">
                <?php $chart = csDashboardTrendSvg($card['trend']); ?>
                <?php if ($chart === ''): ?>
                    <p class="cs-dash-empty">No created-ticket trend for this range.</p>
                <?php else: ?>
                    <?= $chart ?>
                    <div class="cs-dash-legend">Tickets created<?= $sourceBoard['bucket'] === 'month' ? ' by month' : ' by day' ?>. <?= esc($card['trend'][0]['label']) ?> – <?= esc($card['trend'][count($card['trend']) - 1]['label']) ?></div>
                <?php endif; ?>
            </div>
            <div class="cs-dash-foot"><a class="panel-link" href="<?= esc(site_url('customer-support/tickets?' . http_build_query($ticketQuery))) ?>">Open matching tickets</a></div>
        </section>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <p class="cs-dash-note" id="csDashOther"<?= ($csDashJson !== '' || empty($sourceBoard['other'])) ? ' hidden' : '' ?>>
        <?php if ($csDashJson === '' && !empty($sourceBoard['other'])): ?>
        Other sources stay in the totals and are not folded into Internal, Portal, or Email:
            <?php
            $otherBits = array();
            foreach ($sourceBoard['other'] as $otherSource => $otherCount) {
                $otherBits[] = $otherSource . ' ' . (int) $otherCount;
            }
            echo esc(implode(', ', $otherBits));
            ?>.
        <?php endif; ?>
    </p>

    <!-- =====================================================
         TEAM WORKLOAD + SLA + PERFORMANCE
    ====================================================== -->

    <div class="cs-dash-ops">


        <section class="dashboard-panel">


            <div class="panel-header">

                <h2 class="panel-title">
                    Team Workload
                </h2>


                <a
                    href="<?= site_url(
                        'customer-support/teams'
                    ) ?>"
                    class="panel-link"
                >
                    View Teams
                </a>

            </div>


            <div class="cs-dash-scroll" id="csDashWorkload">
                <?php if ($csDashJson !== ''): ?>
                    <p class="cs-dash-empty" id="csDashWorkloadState">Loading team workload…</p>
                <?php else: ?>
                <?php
                $maxOpen = 1;
                foreach ($teamWorkload as $teamScale) {
                    $maxOpen = max($maxOpen, (int) $teamScale['open']);
                }
                ?>
                <?php if (empty($teamWorkload)): ?>
                    <p class="cs-dash-empty">No team workload for the selected filters.</p>
                <?php endif; ?>

                <?php foreach ($teamWorkload as $team): ?>


                    <?php

                    $tickets =
                        (int) $team['tickets'];

                    $open =
                        (int) $team['open'];

                    $percentage =
                        $maxOpen > 0
                            ? round(
                                ($open / $maxOpen) * 100
                            )
                            : 0;

                    ?>


                    <div class="team-row">


                        <div class="team-row-top">


                            <span class="team-name">
                                <?= esc($team['name']) ?>
                            </span>


                            <span class="team-total">
                                <?= $tickets ?>
                                tickets
                            </span>


                        </div>


                        <div class="team-progress">


                            <div
                                class="team-progress-bar"
                                style="
                                    width:
                                    <?= $percentage ?>%;
                                "
                            ></div>


                        </div>


                        <div class="team-meta">


                            <span>
                                <?= (int) $team['agents'] ?>
                                agents
                            </span>


                            <span>

                                <?= $open ?>
                                open

                                ·

                                <?= (int) $team['pending'] ?>
                                pending

                            </span>


                        </div>


                    </div>


                <?php endforeach; ?>
                <?php endif; ?>


            </div>


        </section>


        <!-- SLA -->

        <section class="dashboard-panel">


            <div class="panel-header">


                <h2 class="panel-title">
                    SLA Alerts
                </h2>


                <a
                    class="panel-link"
                    href="<?= esc(site_url('customer-support/sla')) ?>"
                >
                    View SLA
                </a>


            </div>


            <div class="sla-list cs-dash-scroll" id="csDashSla">
                <?php if ($csDashJson !== ''): ?>
                    <p class="cs-dash-empty">Loading SLA alerts…</p>
                <?php else: ?>

                <?php foreach ($slaAlerts as $alert): ?>


                    <div class="sla-item">


                        <div
                            class="
                                sla-indicator
                                <?= $alert['type'] === 'Breach'
                                    ? 'breach'
                                    : '' ?>
                            "
                        ></div>


                        <div class="sla-content">


                            <div class="sla-ticket">
                                <a href="<?= esc(site_url('customer-support/tickets/' . rawurlencode((string) $alert['ticket']))) ?>"><?= esc($alert['ticket']) ?></a>
                            </div>


                            <div class="sla-subject">
                                <?= esc(
                                    $alert['subject']
                                ) ?>
                            </div>


                            <div class="sla-time">
                                <?= esc(isset($alert['priority']) ? $alert['priority'] : '') ?>
                                ·
                                <?= esc($alert['time']) ?>
                            </div>


                        </div>


                    </div>


                <?php endforeach; ?>
                <?php if (empty($slaAlerts)): ?>
                    <p class="cs-dash-empty">No open SLA breaches or tickets due within 4 hours.</p>
                <?php endif; ?>
                <?php endif; ?>


            </div>


        </section>

        <section class="dashboard-panel">
            <div class="panel-header">
                <h2 class="panel-title">Support Performance</h2>
            </div>
            <div class="cs-dash-scroll">
                <div class="cs-perf">
                    <div class="cs-perf-row">
                        <span class="cs-dash-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="8"/><path d="M12 8v5l3 2"/></svg></span>
                        <div><span>Average first response</span><strong data-cs-perf="average_first_response"><?= $csDashJson !== '' ? '…' : esc(isset($supportPerformance['average_first_response']) ? $supportPerformance['average_first_response'] : '—') ?></strong></div>
                    </div>
                    <div class="cs-perf-row">
                        <span class="cs-dash-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 12h14"/><path d="m13 6 6 6-6 6"/></svg></span>
                        <div><span>Average resolution</span><strong data-cs-perf="average_resolution"><?= $csDashJson !== '' ? '…' : esc(isset($supportPerformance['average_resolution']) ? $supportPerformance['average_resolution'] : '—') ?></strong></div>
                    </div>
                    <div class="cs-perf-row">
                        <span class="cs-dash-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 3.5 14.1 9l5.9.5-4.5 3.8 1.4 5.7L12 16.8 7.1 19l1.4-5.7L4 9.5 9.9 9 12 3.5Z"/></svg></span>
                        <div><span>Customer satisfaction</span><strong data-cs-perf="csat"><?= $csDashJson !== '' ? '…' : esc(isset($supportPerformance['csat']['label']) ? $supportPerformance['csat']['label'] : 'No data yet') ?></strong></div>
                    </div>
                </div>
                <p class="cs-dash-legend cs-perf-note">First response is created time to the recorded first response. Resolution is created time to resolution on resolved or closed tickets.</p>
            </div>
        </section>


    </div>


    <!-- =====================================================
         RECENT TICKETS
    ====================================================== -->

    <section
        class="dashboard-panel"
        style="margin-bottom:18px;"
    >


        <div class="panel-header">


            <h2 class="panel-title">
                Recent Tickets
            </h2>


            <a
                href="<?= site_url(
                    'customer-support/tickets'
                ) ?>"
                class="panel-link"
            >
                View All Tickets
            </a>


        </div>


        <div class="ticket-table-wrapper">


            <table class="ticket-table">


                <thead>

                    <tr>

                        <th>
                            Ticket
                        </th>

                        <th>
                            Subject
                        </th>

                        <th>
                            Customer
                        </th>

                        <th>
                            Product
                        </th>

                        <th>
                            Priority
                        </th>

                        <th>
                            Status
                        </th>

                        <th>
                            Agent
                        </th>

                        <th>
                            Updated
                        </th>

                    </tr>

                </thead>


                <tbody id="csDashRecentBody">


                <?php if ($csDashJson !== ''): ?>
                    <tr><td colspan="8">Loading recent tickets…</td></tr>
                <?php else: ?>
                <?php foreach ($recentTickets as $ticket): ?>


                    <?php

                    $statusClass =
                        'status-open';


                    if (
                        $ticket['status']
                        === 'In Progress'
                    ) {

                        $statusClass =
                            'status-progress';

                    }


                    if (
                        $ticket['status']
                        === 'Pending Customer'
                    ) {

                        $statusClass =
                            'status-pending';

                    }


                    if (
                        $ticket['status']
                        === 'Resolved'
                    ) {

                        $statusClass =
                            'status-resolved';

                    }


                    $priorityClass =
                        'priority-low';


                    if (
                        $ticket['priority']
                        === 'Critical'
                    ) {

                        $priorityClass =
                            'priority-critical';

                    }


                    if (
                        $ticket['priority']
                        === 'High'
                    ) {

                        $priorityClass =
                            'priority-high';

                    }


                    if (
                        $ticket['priority']
                        === 'Medium'
                    ) {

                        $priorityClass =
                            'priority-medium';

                    }

                    ?>


                    <tr>


                        <td>

                            <a
                                href="<?= site_url(
                                    'customer-support/tickets/'
                                    . $ticket['id']
                                ) ?>"
                                class="ticket-id"
                                style="text-decoration:none;"
                            >
                                <?= esc(
                                    $ticket['id']
                                ) ?>
                            </a>

                        </td>


                        <td>

                            <div
                                class="ticket-subject"
                                title="<?= esc(
                                    $ticket['subject']
                                ) ?>"
                            >
                                <?= esc(
                                    $ticket['subject']
                                ) ?>
                            </div>

                        </td>


                        <td>

                            <span
                                class="ticket-customer"
                            >
                                <?= esc(
                                    $ticket['customer']
                                ) ?>
                            </span>

                        </td>


                        <td>
                            <?= esc(
                                $ticket['product']
                            ) ?>
                        </td>


                        <td>

                            <span
                                class="
                                    priority-badge
                                    <?= $priorityClass ?>
                                "
                            >
                                <?= esc(
                                    $ticket['priority']
                                ) ?>
                            </span>

                        </td>


                        <td>

                            <span
                                class="
                                    status-badge
                                    <?= $statusClass ?>
                                "
                            >
                                <?= esc(
                                    $ticket['status']
                                ) ?>
                            </span>

                        </td>


                        <td>
                            <?= esc(
                                $ticket['agent']
                            ) ?>
                        </td>


                        <td>
                            <?= esc(
                                $ticket['updated']
                            ) ?>
                        </td>


                    </tr>


                <?php endforeach; ?>
                <?php endif; ?>


                </tbody>


            </table>


        </div>


    </section>


    <!-- =====================================================
         LOWER GRID
    ====================================================== -->

    <div class="lower-grid">


        <!-- Unassigned -->

        <section class="dashboard-panel">


            <div class="panel-header">


                <h2 class="panel-title">
                    Unassigned Tickets
                </h2>


                <a
                    href="<?= site_url(
                        'customer-support/tickets'
                    ) ?>"
                    class="panel-link"
                >
                    Open Queue
                </a>


            </div>


            <div id="csDashUnassigned">


                <?php if ($csDashJson !== ''): ?>
                    <p class="cs-dash-empty">Loading unassigned tickets…</p>
                <?php else: ?>
                <?php foreach ($unassignedTickets as $ticket): ?>


                    <div class="unassigned-item">


                        <div class="unassigned-main">


                            <div class="unassigned-id">

                                <a
                                    href="<?= site_url(
                                        'customer-support/tickets/'
                                        . $ticket['id']
                                    ) ?>"
                                    style="
                                        color:inherit;
                                        text-decoration:none;
                                    "
                                >
                                    <?= esc(
                                        $ticket['id']
                                    ) ?>
                                </a>

                            </div>


                            <div
                                class="unassigned-subject"
                                title="<?= esc(
                                    $ticket['subject']
                                ) ?>"
                            >
                                <?= esc(
                                    $ticket['subject']
                                ) ?>
                            </div>


                            <div class="unassigned-customer">

                                <?= esc(
                                    $ticket['customer']
                                ) ?>

                                ·

                                <?= esc(
                                    $ticket['product']
                                ) ?>

                            </div>


                        </div>


                        <div class="unassigned-side">


                            <?php

                            $priorityClass =
                                'priority-low';


                            if (
                                $ticket['priority']
                                === 'High'
                            ) {

                                $priorityClass =
                                    'priority-high';

                            }


                            if (
                                $ticket['priority']
                                === 'Medium'
                            ) {

                                $priorityClass =
                                    'priority-medium';

                            }

                            ?>


                            <span
                                class="
                                    priority-badge
                                    <?= $priorityClass ?>
                                "
                            >
                                <?= esc(
                                    $ticket['priority']
                                ) ?>
                            </span>


                            <div class="unassigned-age">
                                <?= esc(
                                    $ticket['age']
                                ) ?>
                            </div>


                        </div>


                    </div>


                <?php endforeach; ?>
                <?php endif; ?>


            </div>


        </section>


        <!-- Operational Snapshot -->

        <section class="dashboard-panel">


            <div class="panel-header">


                <h2 class="panel-title">
                    Operational Snapshot
                </h2>


            </div>


            <div class="snapshot-grid">


                <div class="snapshot-card">

                    <div class="snapshot-label">
                        Active Teams
                    </div>


                    <div class="snapshot-value" data-cs-snap="active_teams">
                        <?= $csDashJson !== '' ? '…' : (int) (
                            $operationalSnapshot[
                                'active_teams'
                            ] ?? 0
                        ) ?>
                    </div>

                </div>


                <div class="snapshot-card">

                    <div class="snapshot-label">
                        Active Agents
                    </div>


                    <div class="snapshot-value" data-cs-snap="active_agents">
                        <?= $csDashJson !== '' ? '…' : (int) (
                            $operationalSnapshot[
                                'active_agents'
                            ] ?? 0
                        ) ?>
                    </div>

                </div>


            </div>


        </section>


    </div>


</div>


<script>

function refreshSupportDashboard()
{
    window.location.reload();
}


function createSupportTicket()
{
    window.location.href =
        '<?= site_url(
            'customer-support/tickets'
        ) ?>';
}


function comingSoonDashboard(section)
{
    alert(
        section +
        ' will be implemented in its own development task.'
    );
}

</script>
<?php if ($csDashJson !== ''): ?>
<div id="csDashDataError" hidden class="cs-prod-empty" style="margin:12px 0;">
    <strong>Dashboard data could not be loaded.</strong>
    <p id="csDashDataErrorText">Statistics are unavailable. Navigation and the dashboard layout remain available.</p>
    <button type="button" class="dashboard-button" id="csDashRetry">Retry</button>
</div>
<script>
(function () {
    var endpoint = <?= json_encode($csDashJson) ?>;
    var errorBox = document.getElementById('csDashDataError');
    var errorText = document.getElementById('csDashDataErrorText');
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    var ticketBase = <?= json_encode(site_url('customer-support/tickets')) ?>;
    var upArrow = '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M6 14l6-6 6 6"/></svg>';
    var downArrow = '<svg viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M6 10l6 6 6-6"/></svg>';
    var sourceIcons = {
        Internal: '<rect x="4" y="4" width="16" height="16" rx="2"/><path d="M8 9h8M8 13h5"/>',
        Portal: '<circle cx="12" cy="12" r="8"/><path d="M4 12h16M12 4c2.2 2.4 3.3 5.1 3.3 8S14.2 17.6 12 20c-2.2-2.4-3.3-5.1-3.3-8S9.8 6.4 12 4Z"/>',
        Email: '<path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/>'
    };
    function ticketUrl(number) {
        return ticketBase + '/' + encodeURIComponent(number || '');
    }
    function fillSelect(id, values, selected, labelFor) {
        var select = document.getElementById(id);
        if (!select) {
            return;
        }
        var current = selected || '';
        var first = select.options.length ? select.options[0].cloneNode(true) : null;
        select.innerHTML = '';
        if (first) {
            select.appendChild(first);
        }
        (values || []).forEach(function (value) {
            var option = document.createElement('option');
            option.value = String(value);
            option.textContent = labelFor ? labelFor(value) : String(value);
            if (current !== '' && option.value === String(current)) {
                option.selected = true;
            }
            select.appendChild(option);
        });
    }
    function trendSvg(points) {
        var width = 280;
        var height = 78;
        var count = points.length;
        if (count < 1) {
            return '';
        }
        var max = 0;
        points.forEach(function (point) {
            max = Math.max(max, parseInt(point.count, 10) || 0);
        });
        if (max < 1) {
            return '';
        }
        var step = count > 1 ? width / (count - 1) : 0;
        var coords = points.map(function (point, index) {
            var value = parseInt(point.count, 10) || 0;
            var x = count > 1 ? Math.round(index * step * 10) / 10 : width / 2;
            var y = Math.round((height - 8 - ((value / max) * (height - 16))) * 10) / 10;
            return x + ',' + y;
        });
        var line = coords.join(' ');
        var area = '0,' + height + ' ' + line + ' ' + width + ',' + height;
        return '<svg class="cs-dash-chart" viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-label="Tickets created"><polygon points="' + area + '" class="cs-dash-chart-area"></polygon><polyline points="' + line + '" class="cs-dash-chart-line"></polyline></svg>';
    }
    function recentStatusClass(status) {
        if (status === 'In Progress') { return 'status-progress'; }
        if (status === 'Pending Customer') { return 'status-pending'; }
        if (status === 'Resolved') { return 'status-resolved'; }
        return 'status-open';
    }
    function recentPriorityClass(priority) {
        if (priority === 'Critical') { return 'priority-critical'; }
        if (priority === 'High') { return 'priority-high'; }
        if (priority === 'Medium') { return 'priority-medium'; }
        return 'priority-low';
    }
    function fill(data) {
        var summary = data.summary || {};
        var comparisons = data.comparisons || {};
        var filters = data.filters || {};
        var options = data.filter_options || {};
        Array.prototype.forEach.call(document.querySelectorAll('[data-cs-kpi]'), function (node) {
            var value = parseInt(summary[node.getAttribute('data-cs-kpi')], 10);
            node.textContent = isNaN(value) ? '0' : value.toLocaleString();
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-cs-delta]'), function (node) {
            var change = comparisons[node.getAttribute('data-cs-delta')] || {};
            node.className = 'summary-delta tone-' + (change.tone || 'flat');
            if (change.show && !change.unavailable && change.text) {
                node.innerHTML = (change.direction === 'up' ? upArrow : (change.direction === 'down' ? downArrow : '')) + text(change.text);
            } else {
                node.innerHTML = '';
            }
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-cs-note]'), function (node) {
            var change = comparisons[node.getAttribute('data-cs-note')] || {};
            node.textContent = (change.show && change.label) ? change.label : (node.getAttribute('data-cs-note-default') || '');
        });
        fillSelect('csDashTeam', options.teams || [], filters.team);
        fillSelect('csDashSource', options.sources || [], filters.source, function (value) {
            return value === 'Portal' ? 'Customer Portal' : value;
        });
        fillSelect('csDashStatus', options.statuses || [], filters.status);
        fillSelect('csDashAgent', options.agents || [], filters.agent);
        var rangeLabel = document.getElementById('csDashRangeLabel');
        if (rangeLabel) {
            rangeLabel.textContent = filters.range_label || 'All time';
        }
        var sources = document.getElementById('csDashSources');
        var sourceData = data.sources || {};
        if (sources) {
            var cards = sourceData.cards || [];
            sources.innerHTML = cards.map(function (card) {
                var boxes = card.boxes || {};
                var minis = [
                    ['new', 'New', 'cs-st-new'],
                    ['open', 'Open', 'cs-st-open'],
                    ['pending', 'Pending', 'cs-st-pending'],
                    ['unassigned', 'Unassigned', 'cs-st-unassigned'],
                    ['resolved', 'Resolved', 'cs-st-resolved']
                ];
                var query = { source: card.source || '' };
                ['team', 'agent', 'status'].forEach(function (key) {
                    if (filters[key]) { query[key] = filters[key]; }
                });
                var chart = trendSvg(card.trend || []);
                var legend = '';
                if (chart && card.trend && card.trend.length) {
                    legend = '<div class="cs-dash-legend">Tickets created' + (sourceData.bucket === 'month' ? ' by month' : ' by day') + '. ' + text(card.trend[0].label) + ' – ' + text(card.trend[card.trend.length - 1].label) + '</div>';
                }
                return '<section class="cs-dash-card"><div class="cs-dash-head"><span class="cs-dash-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">' + (sourceIcons[card.source] || '') + '</svg></span><div><h2>' + text(card.title || '') + '</h2><p class="cs-dash-sub">' + text(card.description || '') + '</p></div></div><div class="cs-dash-statuses"><div class="cs-mini-grid">' + minis.map(function (mini) {
                    return '<div class="cs-mini"><b>' + (parseInt(boxes[mini[0]], 10) || 0) + '</b><span><i class="' + mini[2] + '"></i>' + mini[1] + '</span></div>';
                }).join('') + '</div></div><div class="cs-dash-chart-slot">' + (chart || '<p class="cs-dash-empty">No created-ticket trend for this range.</p>') + legend + '</div><div class="cs-dash-foot"><a class="panel-link" href="' + text(ticketBase) + '?' + (new URLSearchParams(query)).toString() + '">Open matching tickets</a></div></section>';
            }).join('');
        }
        var other = document.getElementById('csDashOther');
        if (other) {
            var bits = [];
            Object.keys(sourceData.other || {}).forEach(function (name) {
                bits.push(name + ' ' + (parseInt(sourceData.other[name], 10) || 0));
            });
            if (bits.length) {
                other.hidden = false;
                other.textContent = 'Other sources stay in the totals and are not folded into Internal, Portal, or Email: ' + bits.join(', ') + '.';
            } else {
                other.hidden = true;
                other.textContent = '';
            }
        }
        var workload = document.getElementById('csDashWorkload');
        if (workload) {
            var teams = data.team_workload || [];
            var maxOpen = 1;
            teams.forEach(function (team) { maxOpen = Math.max(maxOpen, parseInt(team.open, 10) || 0); });
            workload.innerHTML = teams.length ? teams.map(function (team) {
                var open = parseInt(team.open, 10) || 0;
                var width = maxOpen > 0 ? Math.round((open / maxOpen) * 100) : 0;
                return '<div class="team-row"><div class="team-row-top"><span class="team-name">' + text(team.name || '') + '</span><span class="team-total">' + (parseInt(team.tickets, 10) || 0) + ' tickets</span></div><div class="team-progress"><div class="team-progress-bar" style="width:' + width + '%;"></div></div><div class="team-meta"><span>' + (parseInt(team.agents, 10) || 0) + ' agents</span><span>' + open + ' open · ' + (parseInt(team.pending, 10) || 0) + ' pending</span></div></div>';
            }).join('') : '<p class="cs-dash-empty">No team workload for the selected filters.</p>';
        }
        var sla = document.getElementById('csDashSla');
        if (sla) {
            var alerts = data.sla_alerts || [];
            sla.innerHTML = alerts.length ? alerts.map(function (alert) {
                return '<div class="sla-item"><div class="sla-indicator' + (alert.type === 'Breach' ? ' breach' : '') + '"></div><div class="sla-content"><div class="sla-ticket"><a href="' + text(ticketUrl(alert.ticket)) + '">' + text(alert.ticket || '') + '</a></div><div class="sla-subject">' + text(alert.subject || '') + '</div><div class="sla-time">' + text(alert.priority || '') + ' · ' + text(alert.time || '') + '</div></div></div>';
            }).join('') : '<p class="cs-dash-empty">No open SLA breaches or tickets due within 4 hours.</p>';
        }
        var performance = data.support_performance || {};
        Array.prototype.forEach.call(document.querySelectorAll('[data-cs-perf]'), function (node) {
            var key = node.getAttribute('data-cs-perf');
            if (key === 'csat') {
                node.textContent = (performance.csat && performance.csat.label) ? performance.csat.label : 'No data yet';
            } else {
                node.textContent = performance[key] || '—';
            }
        });
        var snapshot = data.operational_snapshot || {};
        Array.prototype.forEach.call(document.querySelectorAll('[data-cs-snap]'), function (node) {
            var value = parseInt(snapshot[node.getAttribute('data-cs-snap')], 10);
            node.textContent = isNaN(value) ? '0' : String(value);
        });
        var recent = document.getElementById('csDashRecentBody');
        if (recent) {
            var tickets = data.recent_tickets || [];
            recent.innerHTML = tickets.length ? tickets.map(function (ticket) {
                var number = ticket.id || '';
                return '<tr><td><a class="ticket-id" style="text-decoration:none;" href="' + text(ticketUrl(number)) + '">' + text(number) + '</a></td><td><div class="ticket-subject" title="' + text(ticket.subject || '') + '">' + text(ticket.subject || '') + '</div></td><td><span class="ticket-customer">' + text(ticket.customer || '') + '</span></td><td>' + text(ticket.product || '') + '</td><td><span class="priority-badge ' + recentPriorityClass(ticket.priority) + '">' + text(ticket.priority || '') + '</span></td><td><span class="status-badge ' + recentStatusClass(ticket.status) + '">' + text(ticket.status || '') + '</span></td><td>' + text(ticket.agent || '') + '</td><td>' + text(ticket.updated || '') + '</td></tr>';
            }).join('') : '<tr><td colspan="8">No recent tickets.</td></tr>';
        }
        var unassigned = document.getElementById('csDashUnassigned');
        if (unassigned) {
            var queue = data.unassigned_tickets || [];
            unassigned.innerHTML = queue.length ? queue.map(function (ticket) {
                var priority = ticket.priority || '';
                var priorityClass = priority === 'High' ? 'priority-high' : (priority === 'Medium' ? 'priority-medium' : 'priority-low');
                return '<div class="unassigned-item"><div class="unassigned-main"><div class="unassigned-id"><a href="' + text(ticketUrl(ticket.id)) + '" style="color:inherit;text-decoration:none;">' + text(ticket.id || '') + '</a></div><div class="unassigned-subject" title="' + text(ticket.subject || '') + '">' + text(ticket.subject || '') + '</div><div class="unassigned-customer">' + text(ticket.customer || '') + ' · ' + text(ticket.product || '') + '</div></div><div class="unassigned-side"><span class="priority-badge ' + priorityClass + '">' + text(priority) + '</span><div class="unassigned-age">' + text(ticket.age || '') + '</div></div></div>';
            }).join('') : '<p class="cs-dash-empty">No unassigned tickets.</p>';
        }
        if (errorBox) {
            errorBox.hidden = true;
        }
    }
    function sectionError(id, message) {
        var node = document.getElementById(id);
        if (!node) {
            return;
        }
        if (id === 'csDashRecentBody') {
            node.innerHTML = '<tr><td colspan="8">' + text(message) + '</td></tr>';
            return;
        }
        node.innerHTML = '<p class="cs-dash-empty">' + text(message) + '</p>';
    }
    function fail(message) {
        Array.prototype.forEach.call(document.querySelectorAll('[data-cs-kpi],[data-cs-perf],[data-cs-snap]'), function (node) {
            node.textContent = '—';
        });
        sectionError('csDashSources', message);
        sectionError('csDashWorkload', message);
        sectionError('csDashSla', message);
        sectionError('csDashRecentBody', message);
        sectionError('csDashUnassigned', message);
        if (errorText) {
            errorText.textContent = message;
        }
        if (errorBox) {
            errorBox.hidden = false;
        }
    }
    function load() {
        fetch(endpoint, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                if (response.status === 401) {
                    fail('Sign in again to load dashboard statistics.');
                    return null;
                }
                return response.json().then(function (payload) {
                    return { status: response.status, payload: payload };
                });
            })
            .then(function (result) {
                if (!result) {
                    return;
                }
                if (!result.payload || result.payload.success !== true || !result.payload.data) {
                    fail((result.payload && result.payload.message) || 'Dashboard statistics are unavailable.');
                    return;
                }
                fill(result.payload.data);
            })
            .catch(function () {
                fail('Dashboard statistics are unavailable. Navigation remains available.');
            });
    }
    var retry = document.getElementById('csDashRetry');
    if (retry) {
        retry.addEventListener('click', load);
    }
    load();
})();
</script>
<?php endif; ?>