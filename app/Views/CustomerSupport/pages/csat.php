<?php

$tab = isset($csatTab) ? (string) $csatTab : 'overview';
$ready = !empty($csatReady);
$settings = isset($csatSettings) && is_array($csatSettings) ? $csatSettings : array();
$filters = isset($csatFilters) && is_array($csatFilters) ? $csatFilters : array();
$overview = isset($csatOverview) && is_array($csatOverview) ? $csatOverview : array();
$feedback = isset($csatFeedback) && is_array($csatFeedback) ? $csatFeedback : array();
$reports = isset($csatReports) && is_array($csatReports) ? $csatReports : array();
$teams = isset($csatTeams) && is_array($csatTeams) ? $csatTeams : array();
$branches = isset($csatBranches) && is_array($csatBranches) ? $csatBranches : array();
$triggerRules = isset($csatTriggerRules) && is_array($csatTriggerRules) ? $csatTriggerRules : array();
$canManage = !empty($csatCanManage);
$canFollowUp = !empty($csatCanFollowUp);
$csCsatJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csCsatJson !== '') {
    $csCsatAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
    $csCsatPerms = isset($csCsatAuth['permissions']) && is_array($csCsatAuth['permissions']) ? $csCsatAuth['permissions'] : array();
    $csCsatAll = !empty($csCsatAuth['compatibility_mode']) || !empty($csCsatPerms['__all__']);
    $canManage = $csCsatAll || !empty($csCsatPerms['csat.manage']);
    $canFollowUp = $csCsatAll || !empty($csCsatPerms['csat.follow_up']);
    $csCsatQuery = parse_url($csCsatJson, PHP_URL_QUERY);
    $csCsatParams = array();
    if (is_string($csCsatQuery)) {
        parse_str($csCsatQuery, $csCsatParams);
    }
    if (isset($csCsatParams['tab']) && in_array($csCsatParams['tab'], array('overview', 'team', 'agent', 'feedback', 'settings'), true)) {
        $tab = $csCsatParams['tab'];
    }
    $ready = true;
}
$labels = isset($settings['rating_labels']) && is_array($settings['rating_labels'])
    ? $settings['rating_labels']
    : array(1 => 'Very Dissatisfied', 2 => 'Dissatisfied', 3 => 'Neutral', 4 => 'Satisfied', 5 => 'Very Satisfied');
$success = isset($customer_support_success) ? $customer_support_success : '';
$error = isset($customer_support_error) ? $customer_support_error : '';

$tabs = array(
    'overview' => 'Overview',
    'team' => 'Team Performance',
    'agent' => 'Agent Performance',
    'feedback' => 'Feedback',
    'settings' => 'Survey Settings'
);

$qs = function (array $extra = array()) use ($filters) {
    $query = $filters;
    unset($query['page']);
    foreach ($extra as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    return site_url('customer-support/happiness?' . http_build_query($query));
};

$initials = function ($name) {
    $name = trim((string) $name);
    $parts = preg_split('/\s+/', $name);
    $out = '';
    if (is_array($parts)) {
        foreach ($parts as $part) {
            if ($part !== '') {
                $out .= strtoupper(substr($part, 0, 1));
            }
            if (strlen($out) >= 2) {
                break;
            }
        }
    }
    return $out !== '' ? $out : 'CS';
};

$stars = function ($rating) {
    $rating = max(0, min(5, (int) $rating));
    $html = '<span class="cs-hp-stars" aria-label="' . $rating . ' of 5">';
    for ($i = 1; $i <= 5; $i++) {
        $on = $i <= $rating ? ' on' : '';
        $html .= '<svg class="cs-hp-star' . $on . '" viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1L12 16.9 6.6 19.8l1-6.1L3.2 9.4l6.1-.9L12 3z"/></svg>';
    }
    $html .= '</span>';
    return $html;
};

$spark = function ($points) {
    if (!is_array($points) || count($points) < 2) {
        return '<span class="cs-hp-muted">—</span>';
    }
    $first = (float) $points[0];
    $last = (float) $points[count($points) - 1];
    $up = $last >= $first;
    $width = 72;
    $height = 22;
    $count = count($points);
    $coords = array();
    foreach ($points as $index => $point) {
        $x = $count === 1 ? 0 : ($index / ($count - 1)) * $width;
        $y = $height - ((max(0, min(100, (float) $point)) / 100) * ($height - 2)) - 1;
        $coords[] = round($x, 1) . ',' . round($y, 1);
    }
    $color = $up ? '#16a34a' : '#e11d48';
    return '<svg class="cs-hp-spark" viewBox="0 0 ' . $width . ' ' . $height . '" aria-hidden="true"><polyline fill="none" stroke="' . $color . '" stroke-width="1.8" points="' . implode(' ', $coords) . '"/></svg>';
};

$fmtDay = function ($value) {
    $time = strtotime((string) $value);
    return $time ? date('M j', $time) : (string) $value;
};

$fmtDateTime = function ($value) {
    $time = strtotime((string) $value);
    return $time ? date('d M Y, H:i', $time) : '—';
};

$dateLabel = '';
if (!empty($filters['date_from']) || !empty($filters['date_to'])) {
    $fromLabel = !empty($filters['date_from']) ? date('M d, Y', strtotime($filters['date_from'])) : 'Start';
    $toLabel = !empty($filters['date_to']) ? date('M d, Y', strtotime($filters['date_to'])) : 'Today';
    $dateLabel = $fromLabel . ' – ' . $toLabel;
}

$rated = isset($overview['rated_count']) ? (int) $overview['rated_count'] : 0;
$satisfied = isset($overview['satisfied_count']) ? (int) $overview['satisfied_count'] : 0;
$other = max(0, $rated - $satisfied);
$csatPercent = $rated > 0 ? round(($satisfied / $rated) * 100, 1) : null;
$positivePercent = $csatPercent;
$otherPercent = $rated > 0 ? round(($other / $rated) * 100, 1) : null;
$responseRate = isset($overview['response_rate']) ? $overview['response_rate'] : 0;
$sentCount = isset($overview['sent_count']) ? (int) $overview['sent_count'] : 0;
$resolvedTickets = isset($overview['resolved_tickets']) ? (int) $overview['resolved_tickets'] : 0;
$comparison = isset($overview['comparison']) && is_array($overview['comparison']) ? $overview['comparison'] : array();
$distribution = isset($overview['distribution']) && is_array($overview['distribution']) ? $overview['distribution'] : array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0);
$trend = isset($overview['trend']) && is_array($overview['trend']) ? $overview['trend'] : array();
$channels = isset($overview['channels']) && is_array($overview['channels']) ? $overview['channels'] : array();
$teamRows = isset($overview['teams']) && is_array($overview['teams']) ? array_slice($overview['teams'], 0, 5) : array();
$agentRows = isset($overview['agents']) && is_array($overview['agents']) ? array_slice($overview['agents'], 0, 5) : array();
$recent = isset($overview['recent']['rows']) && is_array($overview['recent']['rows']) ? $overview['recent']['rows'] : array();
$teamSparks = isset($overview['team_sparks']) && is_array($overview['team_sparks']) ? $overview['team_sparks'] : array();
$responseRows = isset($feedback['rows']) && is_array($feedback['rows']) ? $feedback['rows'] : array();
$period = isset($filters['period']) ? $filters['period'] : 'daily';
$channelColors = array('#7c3aed', '#3b82f6', '#84cc16', '#f97316', '#e11d48', '#0f766e');
$ratingColors = array(5 => '#22c55e', 4 => '#3b82f6', 3 => '#f59e0b', 2 => '#fb7185', 1 => '#ef4444');
$avatarColors = array('#fb923c', '#60a5fa', '#34d399', '#f472b6', '#a78bfa', '#facc15');
?>
<style>
.cs-hp{display:flex;flex-direction:column;gap:14px;color:var(--cs-text)}
.cs-hp-head{display:flex;justify-content:space-between;gap:16px;align-items:flex-start}
.cs-hp h1{margin:0;font-size:22px;font-weight:750;letter-spacing:-.02em}
.cs-hp-sub{margin:4px 0 0;color:var(--cs-text-muted);font-size:13px}
.cs-hp-filters{display:flex;gap:10px;align-items:center;flex-wrap:wrap}
html .cs-content .cs-hp-filters input.cs-hp-date,
html .cs-content .cs-hp-filters select.cs-hp-date,
html .cs-content .cs-hp-filters .cs-hp-btn{
    height:40px !important;
    min-height:40px !important;
    max-height:40px;
    box-sizing:border-box;
    border-radius:8px;
    font:13px inherit;
    line-height:38px;
    vertical-align:middle;
}
html .cs-content .cs-hp-filters input.cs-hp-date,
html .cs-content .cs-hp-filters select.cs-hp-date{
    margin:0;
    padding:0 12px !important;
    border:1px solid var(--cs-border);
    background-color:var(--cs-surface);
    color:var(--cs-text);
    box-shadow:none;
}
html .cs-content .cs-hp-filters input.cs-hp-date{padding-right:8px !important;width:158px}
html .cs-content .cs-hp-filters input.cs-hp-date::-webkit-datetime-edit{padding:0;line-height:38px}
html .cs-content .cs-hp-filters input.cs-hp-date::-webkit-calendar-picker-indicator{margin:0;cursor:pointer}
html .cs-content .cs-hp-filters select.cs-hp-date{
    width:auto;
    min-width:148px;
    padding-right:34px !important;
    appearance:none;
    background-image:url("data:image/svg+xml;charset=utf-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2355627a' stroke-width='1.9' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m6 9.5 6 6 6-6'/%3E%3C/svg%3E");
    background-repeat:no-repeat;
    background-position:right 10px center;
    background-size:16px 16px;
    cursor:pointer;
}
html .cs-content .cs-hp-filters input.cs-hp-date:focus,
html .cs-content .cs-hp-filters select.cs-hp-date:focus{outline:none;border-color:var(--cs-brand);box-shadow:0 0 0 3px var(--cs-brand-ring)}
html .cs-content .cs-hp-filters .cs-hp-btn{padding:0 16px !important;border:0}
html[data-cs-theme="dark"] .cs-hp-filters input.cs-hp-date::-webkit-calendar-picker-indicator{filter:invert(1)}
.cs-hp-control{height:36px;display:inline-flex;align-items:center;gap:8px;padding:0 10px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);font:13px inherit}
.cs-hp-control input,.cs-hp-control select{border:0;background:transparent;color:inherit;font:inherit;outline:none;height:32px}
.cs-hp-control svg{width:16px;height:16px;flex:0 0 16px;color:var(--cs-text-muted)}
.cs-hp-tabs{display:flex;gap:18px;border-bottom:1px solid var(--cs-border)}
.cs-hp-tab{display:inline-flex;align-items:center;height:36px;margin-bottom:-1px;border-bottom:2px solid transparent;color:var(--cs-text-muted);text-decoration:none;font-size:13.5px;font-weight:650}
.cs-hp-tab:hover{color:var(--cs-text)}
.cs-hp-tab.active{color:var(--cs-brand);border-bottom-color:var(--cs-brand)}
.cs-hp-kpis,.cs-hp-charts,.cs-hp-panels{display:grid;gap:12px}
.cs-hp-kpis{grid-template-columns:repeat(4,minmax(0,1fr))}
.cs-hp-charts{grid-template-columns:minmax(0,1.35fr) minmax(240px,.8fr) minmax(240px,.85fr)}
.cs-hp-panels{grid-template-columns:repeat(3,minmax(0,1fr))}
.cs-hp-card{background:var(--cs-surface);border:1px solid var(--cs-border);border-radius:8px;box-shadow:var(--cs-shadow-sm);padding:14px 16px;min-width:0}
.cs-hp-kpi{display:flex;gap:12px;align-items:flex-start;min-height:108px}
.cs-hp-tile{width:42px;height:42px;border-radius:8px;display:grid;place-items:center;flex:0 0 42px}
.cs-hp-tile svg{width:20px;height:20px;display:block}
.cs-hp-tile.purple{background:#ede9fe;color:#7c3aed}
.cs-hp-tile.blue{background:#dbeafe;color:#2563eb}
.cs-hp-tile.green{background:#dcfce7;color:#16a34a}
.cs-hp-tile.rose{background:#ffe4e6;color:#e11d48}
.cs-hp-tile.orange{background:#ffedd5;color:#ea580c}
.cs-hp-kpi-copy{min-width:0;flex:1}
.cs-hp-kpi-copy span{display:block;color:var(--cs-text-muted);font-size:12.5px}
.cs-hp-kpi-copy strong{display:block;margin-top:2px;font-size:28px;line-height:1.1;font-weight:750}
.cs-hp-kpi-copy em{display:block;margin-top:4px;color:var(--cs-text-muted);font-size:12px;font-style:normal}
.cs-hp-badge{margin-left:auto;align-self:flex-start;padding:3px 7px;border-radius:999px;font-size:11px;font-weight:750;white-space:nowrap}
.cs-hp-badge.up{background:#dcfce7;color:#15803d}
.cs-hp-badge.down{background:#ffe4e6;color:#be123c}
.cs-hp-badge.flat{background:var(--cs-surface-2);color:var(--cs-text-muted)}
.cs-hp-card-head{display:flex;align-items:flex-start;justify-content:space-between;gap:8px;margin-bottom:10px}
.cs-hp-card-head h2{margin:0;font-size:14px;font-weight:750}
.cs-hp-card-head p{margin:2px 0 0;color:var(--cs-text-muted);font-size:12px}
.cs-hp-card-title{display:flex;gap:10px;align-items:flex-start;min-width:0}
.cs-hp-link{border:0;background:transparent;color:var(--cs-brand);font:650 12px inherit;text-decoration:none;cursor:pointer}
.cs-hp-chart{height:210px}
.cs-hp-chart svg{width:100%;height:180px;display:block}
.cs-hp-axis{display:flex;justify-content:space-between;color:var(--cs-text-muted);font-size:11px}
.cs-hp-bars{display:flex;flex-direction:column;gap:10px}
.cs-hp-bar{display:grid;grid-template-columns:62px minmax(0,1fr) 72px;gap:8px;align-items:center;font-size:12px}
.cs-hp-track{height:8px;border-radius:999px;background:color-mix(in srgb,var(--cs-text) 8%,var(--cs-surface));overflow:hidden}
.cs-hp-fill{height:100%;border-radius:999px}
.cs-hp-donut{display:grid;grid-template-columns:150px minmax(0,1fr);gap:8px;align-items:center}
.cs-hp-donut svg{width:150px;height:150px}
.cs-hp-legend{display:flex;flex-direction:column;gap:8px;font-size:12px}
.cs-hp-legend div{display:grid;grid-template-columns:10px minmax(0,1fr) auto;gap:8px;align-items:center}
.cs-hp-dot{width:8px;height:8px;border-radius:99px}
.cs-hp-table-wrap{overflow:auto}
.cs-hp-table{width:100%;border-collapse:collapse;font-size:12.5px}
.cs-hp-table th{text-align:left;color:var(--cs-text-muted);font-weight:650;font-size:11.5px;padding:8px 6px;border-bottom:1px solid var(--cs-border);white-space:nowrap}
.cs-hp-table td{padding:8px 6px;border-bottom:1px solid var(--cs-border);vertical-align:middle}
.cs-hp-person{display:flex;align-items:center;gap:8px;min-width:0}
.cs-hp-avatar{width:28px;height:28px;border-radius:99px;display:grid;place-items:center;color:#fff;font-size:10px;font-weight:750;flex:0 0 28px}
.cs-hp-pill{display:inline-flex;min-width:42px;justify-content:center;padding:2px 7px;border-radius:999px;background:#dcfce7;color:#15803d;font-size:11px;font-weight:750}
.cs-hp-pill.mid{background:#fef3c7;color:#b45309}
.cs-hp-pill.low{background:#ffe4e6;color:#be123c}
.cs-hp-stars{display:inline-flex;gap:1px}
.cs-hp-star{width:13px;height:13px;fill:transparent;stroke:var(--cs-text-muted);stroke-width:1.6}
.cs-hp-star.on{fill:#f97316;stroke:#f97316}
.cs-hp-eye{width:30px;height:30px;display:grid;place-items:center;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);cursor:pointer}
.cs-hp-eye svg{width:15px;height:15px}
.cs-hp-search{position:relative}
.cs-hp-search svg{position:absolute;left:10px;top:0;bottom:0;margin:auto 0;width:15px;height:15px;color:var(--cs-text-muted)}
.cs-hp-search input{height:34px;width:190px;padding:0 10px 0 30px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);font:inherit}
.cs-hp-tools{display:flex;gap:8px;align-items:center;flex-wrap:wrap}
.cs-hp-tools select{height:34px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);padding:0 8px;font:inherit}
.cs-hp-muted{color:var(--cs-text-muted);font-size:12px}
.cs-hp-note{padding:10px 12px;border-radius:8px;background:var(--cs-surface-2);color:var(--cs-text-muted);font-size:12.5px}
.cs-hp-alert{padding:10px 12px;border-radius:8px;font-size:13px;font-weight:650}
.cs-hp-alert.ok{background:#dcfce7;color:#166534}
.cs-hp-alert.bad{background:#ffe4e6;color:#9f1239}
.cs-hp-form{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
.cs-hp-form label{display:block;margin-bottom:4px;font-size:12px;font-weight:650}
.cs-hp-form input,.cs-hp-form select,.cs-hp-form textarea{width:100%;box-sizing:border-box;height:36px;border:1px solid var(--cs-border);border-radius:8px;background:var(--cs-surface);color:var(--cs-text);padding:0 10px;font:inherit}
.cs-hp-form textarea{height:auto;padding:8px 10px}
.cs-hp-btn{height:36px;border:0;border-radius:8px;background:var(--cs-brand);color:#fff;padding:0 14px;font:750 13px inherit;cursor:pointer}
.cs-hp-pager{display:flex;gap:8px;align-items:center;justify-content:flex-end;margin-top:10px;font-size:12px}
.cs-hp-tip{position:fixed;z-index:30;display:none;max-width:220px;padding:8px 10px;border-radius:8px;background:#0f172a;color:#fff;font-size:12px;line-height:1.4;pointer-events:none}
.cs-hp-drawer{position:fixed;inset:0;z-index:40;display:none;background:rgba(15,23,42,.35)}
.cs-hp-drawer.open{display:block}
.cs-hp-drawer aside{position:absolute;top:0;right:0;width:min(420px,100%);height:100%;overflow:auto;background:var(--cs-surface);color:var(--cs-text);padding:18px;box-shadow:var(--cs-shadow-sm)}
.cs-hp-drawer dl{display:grid;grid-template-columns:130px 1fr;gap:8px 10px;font-size:13px}
.cs-hp-drawer dt{color:var(--cs-text-muted)}
.cs-hp-split,.cs-hp-duo{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(280px,.85fr);gap:12px}
.cs-hp-trio{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.cs-hp-highlights{display:grid;grid-template-columns:1fr 1fr;gap:10px}
.cs-hp-highlight{display:flex;align-items:center;gap:10px;min-height:68px;padding:10px;border:1px solid var(--cs-border);border-radius:8px}
.cs-hp-highlight-copy{min-width:0;flex:1}
.cs-hp-highlight-copy span{display:block;font-size:11px;color:var(--cs-text-muted)}
.cs-hp-highlight-copy strong{display:block;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.cs-hp-highlight em{font-style:normal;font-weight:750;font-size:13px;white-space:nowrap}
.cs-hp-team-icon{width:28px;height:28px;border-radius:8px;display:grid;place-items:center;color:#fff;flex:0 0 28px}
.cs-hp-team-icon svg{width:14px;height:14px}
.cs-hp-rank{display:grid;grid-template-columns:32px minmax(0,1fr);gap:8px;align-items:center;margin:0 0 12px}
.cs-hp-rank-meta{display:flex;justify-content:space-between;gap:8px;font-size:12px}
.cs-hp-rank-meta strong{font-size:12px}
.cs-hp-legend-row{display:flex;gap:14px;margin-top:6px;color:var(--cs-text-muted);font-size:12px}
.cs-hp-legend-row i{display:inline-block;width:16px;height:3px;border-radius:99px;margin-right:6px;vertical-align:middle}
.cs-hp-dist{display:flex;width:92px;height:8px;border-radius:99px;overflow:hidden;background:color-mix(in srgb,var(--cs-text) 8%,var(--cs-surface))}
.cs-hp-dist i{display:block;height:100%}
@media(max-width:1100px){.cs-hp-kpis,.cs-hp-panels,.cs-hp-trio{grid-template-columns:1fr 1fr}.cs-hp-charts,.cs-hp-split,.cs-hp-duo{grid-template-columns:1fr}}
@media(max-width:720px){.cs-hp-head,.cs-hp-kpis,.cs-hp-panels,.cs-hp-form,.cs-hp-highlights{display:flex;flex-direction:column}.cs-hp-search input{width:100%}}
</style>

<div class="cs-hp">
    <?php if ($success): ?><div class="cs-hp-alert ok"><?= esc($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="cs-hp-alert bad"><?= esc($error) ?></div><?php endif; ?>

    <div class="cs-hp-head">
        <div>
            <h1>Customer Satisfaction (CSAT)</h1>
            <p class="cs-hp-sub">Measure customer satisfaction and feedback across your support operations.</p>
        </div>
        <form class="cs-hp-filters" method="get" action="<?= esc(site_url('customer-support/happiness'), 'attr') ?>">
            <input type="hidden" name="tab" value="<?= esc($tab, 'attr') ?>">
            <?php if (!empty($filters['team_id'])): ?><input type="hidden" name="team_id" value="<?= (int) $filters['team_id'] ?>"><?php endif; ?>
            <?php if (!empty($filters['agent_q'])): ?><input type="hidden" name="agent_q" value="<?= esc($filters['agent_q'], 'attr') ?>"><?php endif; ?>
            <?php if (!empty($filters['agent_level'])): ?><input type="hidden" name="agent_level" value="<?= esc($filters['agent_level'], 'attr') ?>"><?php endif; ?>
            <?php if (!empty($filters['team_q'])): ?><input type="hidden" name="team_q" value="<?= esc($filters['team_q'], 'attr') ?>"><?php endif; ?>
            <?php if (!empty($filters['period'])): ?><input type="hidden" name="period" value="<?= esc($filters['period'], 'attr') ?>"><?php endif; ?>
            <input class="cs-hp-date" type="date" name="date_from" value="<?= esc(isset($filters['date_from']) ? $filters['date_from'] : '', 'attr') ?>" aria-label="From date">
            <input class="cs-hp-date" type="date" name="date_to" value="<?= esc(isset($filters['date_to']) ? $filters['date_to'] : '', 'attr') ?>" aria-label="To date">
            <select class="cs-hp-date" name="branch_id" aria-label="Branch" onchange="this.form.submit()">
                <option value="">All Branches</option>
                <?php foreach ($branches as $branch): ?>
                    <option value="<?= (int) $branch['id'] ?>" <?= !empty($filters['branch_id']) && (int) $filters['branch_id'] === (int) $branch['id'] ? 'selected' : '' ?>><?= esc($branch['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="cs-hp-btn" type="submit">Apply</button>
        </form>
    </div>

    <nav class="cs-hp-tabs" aria-label="Customer Satisfaction">
        <?php foreach ($tabs as $key => $label): ?>
            <?php if ($key === 'settings' && !$canManage) { continue; } ?>
            <a class="cs-hp-tab <?= $tab === $key ? 'active' : '' ?>" href="<?= esc($qs(array('tab' => $key)), 'attr') ?>"><?= esc($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (!$ready): ?>
        <div class="cs-hp-note">Customer Satisfaction tables are not available in this workspace yet.</div>
    <?php elseif ($tab === 'overview'): ?>

        <section class="cs-hp-kpis">
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1L12 16.9 6.6 19.8l1-6.1L3.2 9.4l6.1-.9L12 3z"/></svg></span>
                <div class="cs-hp-kpi-copy">
                    <span>Overall CSAT</span>
                    <strong id="csCsatOverall"><?= $csCsatJson !== '' ? '...' : ($csatPercent === null ? '—' : esc(rtrim(rtrim(number_format($csatPercent, 1), '0'), '.')) . '%') ?></strong>
                    <em><?= (int) $satisfied ?> satisfied out of <?= (int) $rated ?> responses</em>
                </div>
                <?php if (!empty($comparison['available'])): ?>
                    <?php $delta = (float) $comparison['delta_points']; ?>
                    <span class="cs-hp-badge <?= $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat') ?>"><?= $delta > 0 ? '↑' : ($delta < 0 ? '↓' : '') ?> <?= esc(number_format(abs($delta), 1)) ?> pp<br><span style="font-weight:500">vs previous period</span></span>
                <?php else: ?>
                    <span class="cs-hp-badge flat">No comparison</span>
                <?php endif; ?>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
                <div class="cs-hp-kpi-copy">
                    <span>Total Responses</span>
                    <strong id="csCsatResponses"><?= $csCsatJson !== '' ? '...' : (int) $rated ?></strong>
                    <em><?= (int) $sentCount ?> surveys sent · <?= (int) $resolvedTickets ?> tickets resolved in this period</em>
                </div>
                <span class="cs-hp-badge flat"><?= $sentCount > 0 ? esc(rtrim(rtrim(number_format((float) $responseRate, 1), '0'), '.')) . '%' : 'No surveys' ?><br><span style="font-weight:500">response rate</span></span>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M7 11v8a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1v-7a1 1 0 0 1 1-1h3zm0 0 4.2-6.2A2 2 0 0 1 14.8 6H17a2 2 0 0 1 2 2v1"/><path d="M7 11h10a2 2 0 0 1 2 2l-1 6a2 2 0 0 1-2 1H7"/></svg></span>
                <div class="cs-hp-kpi-copy">
                    <span>Positive Ratings</span>
                    <strong id="csCsatPositive"><?= $csCsatJson !== '' ? '...' : (int) $satisfied ?></strong>
                    <em>4–5 star ratings</em>
                </div>
                <span class="cs-hp-badge up"><?= $positivePercent === null ? '—' : esc(rtrim(rtrim(number_format($positivePercent, 1), '0'), '.')) . '%' ?></span>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile rose"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M17 13V5a1 1 0 0 0-1-1h-2a1 1 0 0 0-1 1v7m4 1-4.2 6.2A2 2 0 0 1 9.2 18H7a2 2 0 0 1-2-2v-1"/><path d="M17 13H7a2 2 0 0 0-2 2l1 6a2 2 0 0 0 2 1h10"/></svg></span>
                <div class="cs-hp-kpi-copy">
                    <span>Neutral / Negative</span>
                    <strong id="csCsatOther"><?= $csCsatJson !== '' ? '...' : (int) $other ?></strong>
                    <em>1–3 star ratings</em>
                </div>
                <span class="cs-hp-badge down"><?= $otherPercent === null ? '—' : esc(rtrim(rtrim(number_format($otherPercent, 1), '0'), '.')) . '%' ?></span>
            </article>
        </section>

        <section class="cs-hp-charts">
            <article class="cs-hp-card">
                <div class="cs-hp-card-head">
                    <h2>CSAT Trend</h2>
                    <form method="get" action="<?= esc(site_url('customer-support/happiness'), 'attr') ?>">
                        <input type="hidden" name="tab" value="overview">
                        <?php foreach (array('date_from', 'date_to', 'branch_id', 'team_id', 'assigned_agent_id', 'search', 'rating') as $keep): ?>
                            <?php if (!empty($filters[$keep])): ?><input type="hidden" name="<?= esc($keep, 'attr') ?>" value="<?= esc($filters[$keep], 'attr') ?>"><?php endif; ?>
                        <?php endforeach; ?>
                        <select class="cs-hp-control" name="period" aria-label="Trend grouping" onchange="this.form.submit()" style="height:32px">
                            <?php foreach (array('daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly') as $key => $label): ?>
                                <option value="<?= $key ?>" <?= $period === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <?php
                $plot = array();
                foreach ($trend as $point) {
                    if ((int) $point['response_count'] > 0 && $point['csat_percent'] !== null) {
                        $plot[] = $point;
                    }
                }
                ?>
                <?php if ($csCsatJson !== ''): ?>
                    <div id="csCsatTrend" class="cs-hp-note">Loading trend...</div>
                <?php elseif (count($plot) === 0): ?>
                    <div class="cs-hp-note">No rated responses in this period. Days without ratings are not drawn as 0%.</div>
                <?php else: ?>
                    <?php
                    $w = 320; $h = 150; $pad = 18;
                    $n = count($plot);
                    $pts = array();
                    foreach ($plot as $i => $point) {
                        $x = $n === 1 ? $w / 2 : $pad + ($i / ($n - 1)) * ($w - $pad * 2);
                        $y = $pad + (1 - ((float) $point['csat_percent'] / 100)) * ($h - $pad * 2);
                        $pts[] = array($x, $y, $point);
                    }
                    $line = '';
                    $area = 'M ' . $pts[0][0] . ' ' . ($h - 8);
                    foreach ($pts as $pt) {
                        $line .= ($line === '' ? 'M' : ' L') . ' ' . round($pt[0], 1) . ' ' . round($pt[1], 1);
                        $area .= ' L ' . round($pt[0], 1) . ' ' . round($pt[1], 1);
                    }
                    $area .= ' L ' . round($pts[$n - 1][0], 1) . ' ' . ($h - 8) . ' Z';
                    ?>
                    <div class="cs-hp-chart">
                        <svg viewBox="0 0 <?= $w ?> <?= $h ?>" role="img" aria-label="CSAT trend">
                            <?php for ($g = 0; $g <= 4; $g++): $gy = $pad + ($g / 4) * ($h - $pad * 2); ?>
                                <line x1="<?= $pad ?>" y1="<?= $gy ?>" x2="<?= $w - 8 ?>" y2="<?= $gy ?>" stroke="currentColor" stroke-opacity=".12"/>
                            <?php endfor; ?>
                            <path d="<?= esc($area, 'attr') ?>" fill="#fb923c" fill-opacity=".18"/>
                            <path d="<?= esc($line, 'attr') ?>" fill="none" stroke="#f97316" stroke-width="2"/>
                            <?php foreach ($pts as $pt): ?>
                                <circle cx="<?= round($pt[0], 1) ?>" cy="<?= round($pt[1], 1) ?>" r="3.2" fill="#f97316" data-tip="<?= esc($fmtDay($pt[2]['bucket']) . ' · ' . $pt[2]['csat_percent'] . '% · ' . (int) $pt[2]['satisfied_count'] . ' satisfied / ' . (int) $pt[2]['response_count'] . ' rated', 'attr') ?>"/>
                            <?php endforeach; ?>
                        </svg>
                        <div class="cs-hp-axis"><span>0%</span><span><?= esc($fmtDay($plot[0]['bucket'])) ?></span><span><?= esc($fmtDay($plot[$n - 1]['bucket'])) ?></span><span>100%</span></div>
                    </div>
                <?php endif; ?>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>Rating Breakdown</h2></div>
                <div class="cs-hp-bars" id="csCsatBars">
                    <?php if ($csCsatJson !== ''): ?>
                        <div class="cs-hp-note">Loading ratings...</div>
                    <?php else: for ($star = 5; $star >= 1; $star--): ?>
                        <?php $count = isset($distribution[$star]) ? (int) $distribution[$star] : 0; $share = $rated > 0 ? round(($count / $rated) * 100, 1) : 0; ?>
                        <div class="cs-hp-bar">
                            <span><?= $star ?> Star<?= $star === 1 ? '' : 's' ?></span>
                            <span class="cs-hp-track"><span class="cs-hp-fill" style="width:<?= $share ?>%;background:<?= $ratingColors[$star] ?>"></span></span>
                            <span><?= $count ?> (<?= esc(rtrim(rtrim(number_format($share, 1), '0'), '.')) ?>%)</span>
                        </div>
                    <?php endfor; endif; ?>
                </div>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>CSAT by Channel</h2></div>
                <?php if ($csCsatJson !== ''): ?>
                    <div id="csCsatDonut" class="cs-hp-note">Loading channels...</div>
                <?php elseif (empty($channels) || $rated <= 0): ?>
                    <div class="cs-hp-note">No channel split until customers submit ratings.</div>
                <?php else: ?>
                    <?php
                    $cx = 75; $cy = 75; $r = 48; $circ = 2 * pi() * $r; $offset = 0;
                    ?>
                    <div class="cs-hp-donut">
                        <svg viewBox="0 0 150 150" role="img" aria-label="Responses by channel">
                            <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="currentColor" stroke-opacity=".08" stroke-width="16"/>
                            <?php foreach ($channels as $index => $channel): ?>
                                <?php
                                $frac = $rated > 0 ? ((int) $channel['response_count'] / $rated) : 0;
                                $len = $frac * $circ;
                                $color = $channelColors[$index % count($channelColors)];
                                ?>
                                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="<?= $color ?>" stroke-width="16" stroke-dasharray="<?= round($len, 2) ?> <?= round($circ - $len, 2) ?>" stroke-dashoffset="<?= round(-$offset, 2) ?>" transform="rotate(-90 <?= $cx ?> <?= $cy ?>)" data-tip="<?= esc($channel['source'] . ' · ' . (int) $channel['response_count'] . ' ratings · ' . $channel['share_percent'] . '% of responses', 'attr') ?>"/>
                                <?php $offset += $len; ?>
                            <?php endforeach; ?>
                            <text x="75" y="72" text-anchor="middle" font-size="18" font-weight="700" fill="currentColor"><?= $csatPercent === null ? '—' : esc(rtrim(rtrim(number_format($csatPercent, 1), '0'), '.')) . '%' ?></text>
                            <text x="75" y="90" text-anchor="middle" font-size="11" fill="currentColor" opacity=".6">CSAT</text>
                        </svg>
                        <div class="cs-hp-legend">
                            <?php foreach ($channels as $index => $channel): ?>
                                <div><i class="cs-hp-dot" style="background:<?= $channelColors[$index % count($channelColors)] ?>"></i><span><?= esc($channel['source']) ?></span><strong><?= esc(rtrim(rtrim(number_format((float) $channel['share_percent'], 1), '0'), '.')) ?>%</strong></div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </article>
        </section>

        <section class="cs-hp-panels">
            <article class="cs-hp-card">
                <div class="cs-hp-card-head">
                    <div class="cs-hp-card-title"><span class="cs-hp-tile orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></span><div><h2>Team CSAT</h2><p>Customer satisfaction by support team.</p></div></div>
                    <a class="cs-hp-link" href="<?= esc($qs(array('tab' => 'team')), 'attr') ?>">View All</a>
                </div>
                <div class="cs-hp-table-wrap">
                    <table class="cs-hp-table">
                        <thead><tr><th>Team</th><th>Responses</th><th>CSAT</th><th>Trend</th></tr></thead>
                        <tbody id="csCsatTeamRows">
                        <?php if ($csCsatJson !== ''): ?><tr><td colspan="4" class="cs-hp-muted">Loading teams...</td></tr><?php elseif (empty($teamRows)): ?><tr><td colspan="4" class="cs-hp-muted">No team-attributed ratings in this period.</td></tr><?php endif; ?>
                        <?php foreach ($teamRows as $index => $row): ?>
                            <?php $tone = (float) $row['csat_percent'] >= 80 ? '' : ((float) $row['csat_percent'] >= 60 ? ' mid' : ' low'); ?>
                            <tr>
                                <td><a class="cs-hp-person" href="<?= esc($qs(array('tab' => 'team', 'team_id' => (int) $row['group_id'])), 'attr') ?>"><span class="cs-hp-avatar" style="background:<?= $avatarColors[$index % 6] ?>"><?= esc($initials($row['group_label'])) ?></span><?= esc($row['group_label']) ?></a></td>
                                <td><?= (int) $row['response_count'] ?></td>
                                <td><span class="cs-hp-pill<?= $tone ?>"><?= esc(rtrim(rtrim(number_format((float) $row['csat_percent'], 1), '0'), '.')) ?>%</span></td>
                                <td><?= $spark(isset($teamSparks[(int) $row['group_id']]) ? $teamSparks[(int) $row['group_id']] : array()) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head">
                    <div class="cs-hp-card-title"><span class="cs-hp-tile orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span><div><h2>Agent CSAT</h2><p>Individual employee performance.</p></div></div>
                    <a class="cs-hp-link" href="<?= esc($qs(array('tab' => 'agent')), 'attr') ?>">View All</a>
                </div>
                <div class="cs-hp-table-wrap">
                    <table class="cs-hp-table">
                        <thead><tr><th>Agent</th><th>Team</th><th>Responses</th><th>CSAT</th></tr></thead>
                        <tbody id="csCsatAgentRows">
                        <?php if ($csCsatJson !== ''): ?><tr><td colspan="4" class="cs-hp-muted">Loading agents...</td></tr><?php elseif (empty($agentRows)): ?><tr><td colspan="4" class="cs-hp-muted">No resolver-attributed ratings in this period.</td></tr><?php endif; ?>
                        <?php foreach ($agentRows as $index => $row): ?>
                            <?php $tone = (float) $row['csat_percent'] >= 80 ? '' : ((float) $row['csat_percent'] >= 60 ? ' mid' : ' low'); ?>
                            <tr>
                                <td><a class="cs-hp-person" href="<?= esc($qs(array('tab' => 'agent', 'assigned_agent_id' => (int) $row['group_id'])), 'attr') ?>"><span class="cs-hp-avatar" style="background:<?= $avatarColors[$index % 6] ?>"><?= esc($initials($row['group_label'])) ?></span><?= esc($row['group_label']) ?></a></td>
                                <td><?= esc($row['team_name'] !== '' ? $row['team_name'] : '—') ?></td>
                                <td><?= (int) $row['response_count'] ?></td>
                                <td><span class="cs-hp-pill<?= $tone ?>"><?= esc(rtrim(rtrim(number_format((float) $row['csat_percent'], 1), '0'), '.')) ?>%</span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head">
                    <div class="cs-hp-card-title"><span class="cs-hp-tile blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span><div><h2>Recent Feedback</h2><p>Latest customer ratings and comments.</p></div></div>
                    <a class="cs-hp-link" href="<?= esc($qs(array('tab' => 'feedback')), 'attr') ?>">View All</a>
                </div>
                <div class="cs-hp-table-wrap">
                    <table class="cs-hp-table">
                        <thead><tr><th>Customer</th><th>Ticket</th><th>Rating</th><th>Feedback</th><th>Date</th></tr></thead>
                        <tbody id="csCsatRecentRows">
                        <?php if ($csCsatJson !== ''): ?><tr><td colspan="5" class="cs-hp-muted">Loading feedback...</td></tr><?php elseif (empty($recent)): ?><tr><td colspan="5" class="cs-hp-muted">No customer comments in this period.</td></tr><?php endif; ?>
                        <?php foreach ($recent as $index => $row): ?>
                            <?php $who = !empty($row['company_name']) ? $row['company_name'] : (isset($row['customer_name']) ? $row['customer_name'] : 'Customer'); ?>
                            <tr>
                                <td><span class="cs-hp-person"><span class="cs-hp-avatar" style="background:<?= $avatarColors[$index % 6] ?>"><?= esc($initials($who)) ?></span><?= esc($who) ?></span></td>
                                <td><a href="<?= esc(site_url('customer-support/tickets/' . rawurlencode((string) $row['ticket_number'])), 'attr') ?>"><?= esc($row['ticket_number']) ?></a></td>
                                <td><?= $stars(isset($row['rating']) ? $row['rating'] : 0) ?></td>
                                <td title="<?= esc(isset($row['comment']) ? $row['comment'] : '', 'attr') ?>"><?= esc(function_exists('mb_strimwidth') ? mb_strimwidth((string) (isset($row['comment']) ? $row['comment'] : ''), 0, 32, '…') : substr((string) (isset($row['comment']) ? $row['comment'] : ''), 0, 32)) ?></td>
                                <td><?= esc($fmtDay(isset($row['submitted_at']) ? $row['submitted_at'] : '')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </article>
        </section>

        <?php
        $tableRows = $responseRows;
        $tableTitle = 'CSAT Responses';
        $tableSub = 'All customer satisfaction responses.';
        include __DIR__ . '/../partials/csat-response-table.php';
        ?>

    <?php elseif ($tab === 'team'): ?>
        <?php
        $teamBoard = isset($reports['overview']) && is_array($reports['overview']) ? $reports['overview'] : array();
        $teamRows = isset($reports['teams']) && is_array($reports['teams']) ? $reports['teams'] : array();
        $teamDist = isset($reports['distribution']) && is_array($reports['distribution']) ? $reports['distribution'] : array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0);
        $teamTrend = isset($reports['team_trend']) && is_array($reports['team_trend']) ? $reports['team_trend'] : array();
        $teamSparks = isset($reports['sparks']) && is_array($reports['sparks']) ? $reports['sparks'] : array();
        $resolvedTeams = isset($reports['resolved_by_team']) && is_array($reports['resolved_by_team']) ? $reports['resolved_by_team'] : array();
        $contributors = isset($reports['contributors']) && is_array($reports['contributors']) ? $reports['contributors'] : array();
        $teamFeedback = isset($reports['feedback']) && is_array($reports['feedback']) ? $reports['feedback'] : array();
        $teamCompare = isset($reports['comparison']) && is_array($reports['comparison']) ? $reports['comparison'] : array();
        $teamRated = isset($teamBoard['rated_count']) ? (int) $teamBoard['rated_count'] : 0;
        $teamSatisfied = isset($teamBoard['satisfied_count']) ? (int) $teamBoard['satisfied_count'] : 0;
        $teamCsat = $teamRated > 0 ? round(($teamSatisfied / $teamRated) * 100, 1) : null;
        $ratedTeamCount = count($teamRows);
        $avgPerTeam = $ratedTeamCount > 0 ? round($teamRated / $ratedTeamCount, 1) : null;
        $rankedTeams = $teamRows;
        usort($rankedTeams, function ($a, $b) {
            $csat = (float) $b['csat_percent'] - (float) $a['csat_percent'];
            if ($csat !== 0.0) {
                return $csat > 0 ? 1 : -1;
            }
            $count = (int) $b['response_count'] - (int) $a['response_count'];
            if ($count !== 0) {
                return $count;
            }
            return strcmp((string) $a['group_label'], (string) $b['group_label']);
        });
        $topTeams = array_slice($rankedTeams, 0, 5);
        $highestTeam = isset($rankedTeams[0]) ? $rankedTeams[0] : null;
        $lowestTeam = null;
        $mostTeam = null;
        foreach ($rankedTeams as $row) {
            if ($mostTeam === null || (int) $row['response_count'] > (int) $mostTeam['response_count']) {
                $mostTeam = $row;
            }
            if ($lowestTeam === null) {
                $lowestTeam = $row;
                continue;
            }
            $diff = (float) $row['csat_percent'] - (float) $lowestTeam['csat_percent'];
            if ($diff < 0 || ($diff == 0.0 && (int) $row['response_count'] > (int) $lowestTeam['response_count'])) {
                $lowestTeam = $row;
            }
        }
        $improvement = isset($teamCompare['improvement']) && is_array($teamCompare['improvement']) ? $teamCompare['improvement'] : null;
        $pctText = function ($value) {
            return rtrim(rtrim(number_format((float) $value, 1), '0'), '.');
        };
        $teamIcon = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="3"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        ?>
        <section class="cs-hp-kpis">
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile purple"><?= $teamIcon ?></span>
                <div class="cs-hp-kpi-copy"><span>Total Support Teams</span><strong><?= (int) $ratedTeamCount ?></strong><em>with CSAT responses</em></div>
                <?php if (!empty($teamCompare['available'])): ?>
                    <?php $delta = (float) $teamCompare['delta_teams']; ?>
                    <span class="cs-hp-badge <?= $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat') ?>"><?= $delta > 0 ? '↑' : ($delta < 0 ? '↓' : '') ?> <?= esc(number_format(abs($delta), 0)) ?></span>
                <?php else: ?>
                    <span class="cs-hp-badge flat">No comparison</span>
                <?php endif; ?>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
                <div class="cs-hp-kpi-copy"><span>Total CSAT Responses</span><strong><?= (int) $teamRated ?></strong><em>from <?= (int) $ratedTeamCount ?> teams</em></div>
                <?php if (!empty($teamCompare['available'])): ?>
                    <?php $delta = (float) $teamCompare['delta_responses']; ?>
                    <span class="cs-hp-badge <?= $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat') ?>"><?= $delta > 0 ? '↑' : ($delta < 0 ? '↓' : '') ?> <?= esc(number_format(abs($delta), 0)) ?></span>
                <?php else: ?>
                    <span class="cs-hp-badge flat">No comparison</span>
                <?php endif; ?>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1L12 16.9 6.6 19.8l1-6.1L3.2 9.4l6.1-.9L12 3z"/></svg></span>
                <div class="cs-hp-kpi-copy"><span>Overall Team CSAT</span><strong><?= $teamCsat === null ? '—' : esc($pctText($teamCsat)) . '%' ?></strong><em><?= (int) $teamSatisfied ?> satisfied out of <?= (int) $teamRated ?></em></div>
                <?php if (!empty($teamCompare['available'])): ?>
                    <?php $delta = (float) $teamCompare['delta_points']; ?>
                    <span class="cs-hp-badge <?= $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat') ?>"><?= $delta > 0 ? '↑' : ($delta < 0 ? '↓' : '') ?> <?= esc(number_format(abs($delta), 1)) ?> pp</span>
                <?php else: ?>
                    <span class="cs-hp-badge flat">No comparison</span>
                <?php endif; ?>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile rose"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 21V10M12 21V3M19 21v-6"/></svg></span>
                <div class="cs-hp-kpi-copy"><span>Average Responses per Team</span><strong><?= $avgPerTeam === null ? '—' : esc($pctText($avgPerTeam)) ?></strong><em>per team</em></div>
                <?php if (!empty($teamCompare['available']) && $teamCompare['delta_average'] !== null): ?>
                    <?php $delta = (float) $teamCompare['delta_average']; ?>
                    <span class="cs-hp-badge <?= $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat') ?>"><?= $delta > 0 ? '↑' : ($delta < 0 ? '↓' : '') ?> <?= esc(number_format(abs($delta), 1)) ?></span>
                <?php else: ?>
                    <span class="cs-hp-badge flat">No comparison</span>
                <?php endif; ?>
            </article>
        </section>

        <section class="cs-hp-split">
            <article class="cs-hp-card">
                <div class="cs-hp-card-head">
                    <h2>Team CSAT Trend</h2>
                    <form method="get" action="<?= esc(site_url('customer-support/happiness'), 'attr') ?>">
                        <input type="hidden" name="tab" value="team">
                        <?php foreach (array('date_from', 'date_to', 'branch_id', 'team_id', 'team_q') as $keep): ?>
                            <?php if (!empty($filters[$keep])): ?><input type="hidden" name="<?= esc($keep, 'attr') ?>" value="<?= esc($filters[$keep], 'attr') ?>"><?php endif; ?>
                        <?php endforeach; ?>
                        <select class="cs-hp-control" name="period" aria-label="Trend grouping" onchange="this.form.submit()" style="height:32px">
                            <?php foreach (array('daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly') as $key => $label): ?>
                                <option value="<?= $key ?>" <?= $period === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <?php if ($csCsatJson !== ''): ?>
                    <div id="csCsatTeamTrend" class="cs-hp-note">Loading team trend...</div>
                <?php elseif (empty($teamTrend)): ?>
                    <div class="cs-hp-chart">
                        <svg viewBox="0 0 320 150" role="img" aria-label="No team trend">
                            <?php for ($g = 0; $g <= 4; $g++): $gy = 18 + ($g / 4) * 114; ?>
                                <line x1="18" y1="<?= $gy ?>" x2="312" y2="<?= $gy ?>" stroke="currentColor" stroke-opacity=".12"/>
                            <?php endfor; ?>
                        </svg>
                        <div class="cs-hp-note">No CSAT responses for this period. Missing periods are not drawn as 0%.</div>
                    </div>
                <?php else: ?>
                    <?php
                    $w = 320; $h = 150; $pad = 18; $n = count($teamTrend);
                    $lineA = ''; $lineB = ''; $area = '';
                    foreach ($teamTrend as $i => $point) {
                        $x = $n === 1 ? $w / 2 : $pad + ($i / ($n - 1)) * ($w - $pad * 2);
                        $yA = $pad + (1 - ((float) $point['overall_csat'] / 100)) * ($h - $pad * 2);
                        $yB = $pad + (1 - ((float) $point['team_average_csat'] / 100)) * ($h - $pad * 2);
                        $lineA .= ($lineA === '' ? 'M' : ' L') . ' ' . round($x, 1) . ' ' . round($yA, 1);
                        $lineB .= ($lineB === '' ? 'M' : ' L') . ' ' . round($x, 1) . ' ' . round($yB, 1);
                        $area .= ($area === '' ? 'M' : ' L') . ' ' . round($x, 1) . ' ' . round($yA, 1);
                    }
                    $area .= ' L ' . round($n === 1 ? $w / 2 : $w - $pad, 1) . ' ' . ($h - $pad) . ' L ' . $pad . ' ' . ($h - $pad) . ' Z';
                    ?>
                    <div class="cs-hp-chart">
                        <svg viewBox="0 0 <?= $w ?> <?= $h ?>" role="img" aria-label="Team CSAT trend">
                            <?php for ($g = 0; $g <= 4; $g++): $gy = $pad + ($g / 4) * ($h - $pad * 2); ?>
                                <line x1="<?= $pad ?>" y1="<?= $gy ?>" x2="<?= $w - 8 ?>" y2="<?= $gy ?>" stroke="currentColor" stroke-opacity=".12"/>
                            <?php endfor; ?>
                            <path d="<?= esc($area, 'attr') ?>" fill="#f97316" fill-opacity=".14"/>
                            <path d="<?= esc($lineA, 'attr') ?>" fill="none" stroke="#f97316" stroke-width="2"/>
                            <path d="<?= esc($lineB, 'attr') ?>" fill="none" stroke="#7c3aed" stroke-width="2"/>
                            <?php foreach ($teamTrend as $i => $point): ?>
                                <?php $x = $n === 1 ? $w / 2 : $pad + ($i / ($n - 1)) * ($w - $pad * 2); ?>
                                <circle cx="<?= round($x, 1) ?>" cy="<?= round($pad + (1 - ((float) $point['overall_csat'] / 100)) * ($h - $pad * 2), 1) ?>" r="3" fill="#f97316" data-tip="<?= esc($fmtDay($point['bucket']) . ' · Overall ' . $point['overall_csat'] . '% · Team average ' . $point['team_average_csat'] . '% · ' . (int) $point['response_count'] . ' rated', 'attr') ?>"/>
                                <circle cx="<?= round($x, 1) ?>" cy="<?= round($pad + (1 - ((float) $point['team_average_csat'] / 100)) * ($h - $pad * 2), 1) ?>" r="3" fill="#7c3aed"/>
                            <?php endforeach; ?>
                        </svg>
                        <div class="cs-hp-legend-row"><span><i style="background:#f97316"></i>Overall CSAT</span><span><i style="background:#7c3aed"></i>Team Average CSAT</span></div>
                    </div>
                <?php endif; ?>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>Top 5 Teams by CSAT</h2></div>
                <?php if (empty($topTeams)): ?><div class="cs-hp-note">No CSAT responses for this period.</div><?php endif; ?>
                <?php foreach ($topTeams as $index => $row): ?>
                    <a class="cs-hp-rank" href="<?= esc($qs(array('tab' => 'team', 'team_id' => (int) $row['group_id'])), 'attr') ?>" style="text-decoration:none;color:inherit" title="<?= (int) $row['response_count'] ?> rated responses">
                        <span class="cs-hp-team-icon" style="background:<?= $avatarColors[$index % 6] ?>"><?= $teamIcon ?></span>
                        <div>
                            <div class="cs-hp-rank-meta"><span><?= esc($row['group_label']) ?></span><strong><?= esc($pctText($row['csat_percent'])) ?>% · <?= (int) $row['response_count'] ?></strong></div>
                            <span class="cs-hp-track"><span class="cs-hp-fill" style="width:<?= (float) $row['csat_percent'] ?>%;background:<?= $avatarColors[$index % 6] ?>"></span></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </article>
        </section>

        <section class="cs-hp-duo">
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>Team Rating Breakdown</h2></div>
                <div class="cs-hp-bars">
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <?php $count = isset($teamDist[$star]) ? (int) $teamDist[$star] : 0; $share = $teamRated > 0 ? round(($count / $teamRated) * 100, 1) : 0; ?>
                        <div class="cs-hp-bar">
                            <span><?= $star ?> Star<?= $star === 1 ? '' : 's' ?></span>
                            <span class="cs-hp-track"><span class="cs-hp-fill" style="width:<?= $share ?>%;background:<?= $ratingColors[$star] ?>"></span></span>
                            <span><?= $count ?> (<?= esc($pctText($share)) ?>%)</span>
                        </div>
                    <?php endfor; ?>
                </div>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>Team Highlights</h2></div>
                <div class="cs-hp-highlights">
                    <div class="cs-hp-highlight" title="<?= $highestTeam ? (int) $highestTeam['response_count'] . ' rated responses' : '' ?>">
                        <span class="cs-hp-tile green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M8 21h8M12 17v4M7 4h10v5a5 5 0 0 1-10 0V4zM17 5h3v3a3 3 0 0 1-3 3M7 5H4v3a3 3 0 0 0 3 3"/></svg></span>
                        <div class="cs-hp-highlight-copy"><span>Highest CSAT</span><strong><?= $highestTeam ? esc($highestTeam['group_label']) : 'Not available' ?></strong></div>
                        <em><?= $highestTeam ? esc($pctText($highestTeam['csat_percent'])) . '%' : '—' ?></em>
                    </div>
                    <div class="cs-hp-highlight" title="<?= $lowestTeam ? (int) $lowestTeam['response_count'] . ' rated responses' : '' ?>">
                        <span class="cs-hp-tile rose"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 17 13.5 8.5 8.5 13.5 2 7"/><polyline points="16 17 22 17 22 11"/></svg></span>
                        <div class="cs-hp-highlight-copy"><span>Lowest CSAT</span><strong><?= $lowestTeam ? esc($lowestTeam['group_label']) : 'Not available' ?></strong></div>
                        <em><?= $lowestTeam ? esc($pctText($lowestTeam['csat_percent'])) . '%' : '—' ?></em>
                    </div>
                    <div class="cs-hp-highlight">
                        <span class="cs-hp-tile blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
                        <div class="cs-hp-highlight-copy"><span>Most Responses</span><strong><?= $mostTeam ? esc($mostTeam['group_label']) : 'Not available' ?></strong></div>
                        <em><?= $mostTeam ? (int) $mostTeam['response_count'] : '—' ?></em>
                    </div>
                    <div class="cs-hp-highlight" title="<?= $improvement ? (int) $improvement['response_count'] . ' current rated responses' : '' ?>">
                        <span class="cs-hp-tile green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg></span>
                        <div class="cs-hp-highlight-copy"><span>Biggest Improvement</span><strong><?= $improvement ? esc($improvement['team_name']) : 'Not available' ?></strong></div>
                        <em><?= $improvement ? '+' . esc(number_format((float) $improvement['delta_points'], 1)) . ' pp' : '—' ?></em>
                    </div>
                </div>
            </article>
        </section>

        <article class="cs-hp-card">
            <div class="cs-hp-card-head">
                <div class="cs-hp-card-title">
                    <span class="cs-hp-tile orange"><?= $teamIcon ?></span>
                    <div><h2>Team Performance Details</h2><p>Team-wise CSAT performance and key metrics.</p></div>
                </div>
                <form class="cs-hp-tools" method="get" action="<?= esc(site_url('customer-support/happiness'), 'attr') ?>">
                    <input type="hidden" name="tab" value="team">
                    <input type="hidden" name="date_from" value="<?= esc(isset($filters['date_from']) ? $filters['date_from'] : '', 'attr') ?>">
                    <input type="hidden" name="date_to" value="<?= esc(isset($filters['date_to']) ? $filters['date_to'] : '', 'attr') ?>">
                    <input type="hidden" name="branch_id" value="<?= esc(isset($filters['branch_id']) ? $filters['branch_id'] : '', 'attr') ?>">
                    <input type="hidden" name="period" value="<?= esc($period, 'attr') ?>">
                    <label class="cs-hp-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input type="search" name="team_q" value="<?= esc(isset($filters['team_q']) ? $filters['team_q'] : '', 'attr') ?>" placeholder="Search Team"></label>
                </form>
            </div>
            <div class="cs-hp-table-wrap">
                <table class="cs-hp-table">
                    <thead><tr><th>Team</th><th>Level / Type</th><th>Resolved Tickets</th><th>CSAT Responses</th><th>Satisfied</th><th>CSAT</th><th>Rating Distribution</th><th>Trend</th><th>Actions</th></tr></thead>
                    <tbody id="csCsatTeamDetail">
                    <?php if ($csCsatJson !== ''): ?><tr><td colspan="9" class="cs-hp-muted">Loading team performance...</td></tr><?php elseif (empty($rankedTeams)): ?><tr><td colspan="9" class="cs-hp-muted">No CSAT responses for this period.</td></tr><?php endif; ?>
                    <?php foreach ($rankedTeams as $index => $row): ?>
                        <?php
                        $tone = (float) $row['csat_percent'] >= 80 ? '' : ((float) $row['csat_percent'] >= 60 ? ' mid' : ' low');
                        $resolvedCount = isset($resolvedTeams[(int) $row['group_id']]) ? (int) $resolvedTeams[(int) $row['group_id']] : 0;
                        $agentList = isset($contributors[(int) $row['group_id']]) ? implode(', ', $contributors[(int) $row['group_id']]) : '';
                        $feedbackList = isset($teamFeedback[(int) $row['group_id']]) ? implode(' | ', $teamFeedback[(int) $row['group_id']]) : '';
                        $detail = array(
                            'Team' => $row['group_label'],
                            'Level / Type' => 'Not classified',
                            'Resolved tickets' => (string) $resolvedCount,
                            'Responses' => (string) (int) $row['response_count'],
                            'Satisfied' => (string) (int) $row['satisfied_count'],
                            'CSAT' => $pctText($row['csat_percent']) . '%',
                            '5 stars' => (string) (int) $row['star_5'],
                            '4 stars' => (string) (int) $row['star_4'],
                            '3 stars' => (string) (int) $row['star_3'],
                            '2 stars' => (string) (int) $row['star_2'],
                            '1 star' => (string) (int) $row['star_1'],
                            'Contributing agents' => $agentList,
                            'Related feedback' => $feedbackList
                        );
                        ?>
                        <tr>
                            <td><span class="cs-hp-person"><span class="cs-hp-team-icon" style="background:<?= $avatarColors[$index % 6] ?>"><?= $teamIcon ?></span><?= esc($row['group_label']) ?></span></td>
                            <td>Not classified</td>
                            <td><?= (int) $resolvedCount ?></td>
                            <td><?= (int) $row['response_count'] ?></td>
                            <td><?= (int) $row['satisfied_count'] ?></td>
                            <td><span class="cs-hp-pill<?= $tone ?>"><?= esc($pctText($row['csat_percent'])) ?>%</span></td>
                            <td><span class="cs-hp-dist" title="5–1 stars"><?php foreach (array(5 => '#22c55e', 4 => '#3b82f6', 3 => '#f59e0b', 2 => '#fb7185', 1 => '#ef4444') as $star => $color): ?><?php $width = (int) $row['response_count'] > 0 ? round(((int) $row['star_' . $star] / (int) $row['response_count']) * 100, 2) : 0; ?><i style="width:<?= $width ?>%;background:<?= $color ?>"></i><?php endforeach; ?></span></td>
                            <td><?= $spark(isset($teamSparks[(int) $row['group_id']]) ? $teamSparks[(int) $row['group_id']] : array()) ?></td>
                            <td><button class="cs-hp-eye" type="button" aria-label="View team CSAT" data-csat-detail="<?= esc(json_encode($detail), 'attr') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>

    <?php elseif ($tab === 'agent'): ?>
        <?php
        $agentBoard = isset($reports['overview']) && is_array($reports['overview']) ? $reports['overview'] : array();
        $agentRows = isset($reports['agents']) && is_array($reports['agents']) ? $reports['agents'] : array();
        $agentDist = isset($reports['distribution']) && is_array($reports['distribution']) ? $reports['distribution'] : array(1 => 0, 2 => 0, 3 => 0, 4 => 0, 5 => 0);
        $agentLevels = isset($reports['levels']) && is_array($reports['levels']) ? $reports['levels'] : array();
        $agentTeams = isset($reports['teams']) && is_array($reports['teams']) ? $reports['teams'] : array();
        $agentTrend = isset($reports['agent_trend']) && is_array($reports['agent_trend']) ? $reports['agent_trend'] : array();
        $agentSparks = isset($reports['sparks']) && is_array($reports['sparks']) ? $reports['sparks'] : array();
        $resolvedMap = isset($reports['resolved_by_agent']) && is_array($reports['resolved_by_agent']) ? $reports['resolved_by_agent'] : array();
        $activeAgents = isset($reports['active_agents']) ? (int) $reports['active_agents'] : 0;
        $agentRated = isset($agentBoard['rated_count']) ? (int) $agentBoard['rated_count'] : 0;
        $agentSatisfied = isset($agentBoard['satisfied_count']) ? (int) $agentBoard['satisfied_count'] : 0;
        $agentCsat = $agentRated > 0 ? round(($agentSatisfied / $agentRated) * 100, 1) : null;
        $ratedAgents = 0;
        foreach ($agentRows as $row) {
            if ((int) $row['response_count'] > 0 && (int) $row['group_id'] > 0) {
                $ratedAgents++;
            }
        }
        $avgPerAgent = $ratedAgents > 0 ? round($agentRated / $ratedAgents, 1) : null;
        $agentCompare = isset($reports['comparison']) && is_array($reports['comparison']) ? $reports['comparison'] : array();
        $ranked = $agentRows;
        usort($ranked, function ($a, $b) {
            $csat = (float) $b['csat_percent'] - (float) $a['csat_percent'];
            if ($csat !== 0.0) {
                return $csat > 0 ? 1 : -1;
            }
            return (int) $b['response_count'] - (int) $a['response_count'];
        });
        $topAgents = array_slice($ranked, 0, 5);
        $levelColors = array('#7c3aed', '#3b82f6', '#84cc16', '#f97316');
        $levelTotal = 0;
        foreach ($agentLevels as $level) {
            $levelTotal += (int) $level['response_count'];
        }
        $pctText = function ($value) {
            return rtrim(rtrim(number_format((float) $value, 1), '0'), '.');
        };
        ?>
        <section class="cs-hp-kpis">
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile purple"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 21a6 6 0 0 0-12 0"/><circle cx="12" cy="8" r="4"/><path d="M22 21a5 5 0 0 0-4-4.9M16 3.1a4 4 0 0 1 0 7.8"/></svg></span>
                <div class="cs-hp-kpi-copy"><span>Total Rated Agents</span><strong><?= (int) $ratedAgents ?></strong><em>out of <?= (int) $activeAgents ?> active agents</em></div>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile blue"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
                <div class="cs-hp-kpi-copy"><span>Total CSAT Responses</span><strong><?= (int) $agentRated ?></strong><em>from <?= (int) $ratedAgents ?> agents</em></div>
                <span class="cs-hp-badge flat"><?= isset($agentBoard['sent_count']) && (int) $agentBoard['sent_count'] > 0 ? esc($pctText($agentBoard['response_rate'])) . '% rate' : 'No survey cohort' ?></span>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 2.7 5.5 6.1.9-4.4 4.3 1 6.1L12 16.9 6.6 19.8l1-6.1L3.2 9.4l6.1-.9L12 3z"/></svg></span>
                <div class="cs-hp-kpi-copy"><span>Overall Agent CSAT</span><strong><?= $agentCsat === null ? '—' : esc($pctText($agentCsat)) . '%' ?></strong><em><?= (int) $agentSatisfied ?> satisfied / <?= (int) $agentRated ?> rated</em></div>
                <?php if (!empty($agentCompare['available'])): ?>
                    <?php $delta = (float) $agentCompare['delta_points']; ?>
                    <span class="cs-hp-badge <?= $delta > 0 ? 'up' : ($delta < 0 ? 'down' : 'flat') ?>"><?= $delta > 0 ? '↑' : ($delta < 0 ? '↓' : '') ?> <?= esc(number_format(abs($delta), 1)) ?> pp</span>
                <?php else: ?>
                    <span class="cs-hp-badge flat">No comparison</span>
                <?php endif; ?>
            </article>
            <article class="cs-hp-card cs-hp-kpi">
                <span class="cs-hp-tile rose"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                <div class="cs-hp-kpi-copy"><span>Average Responses per Agent</span><strong><?= $avgPerAgent === null ? '—' : esc($pctText($avgPerAgent)) ?></strong><em><?= $ratedAgents > 0 ? 'Rated responses divided by rated agents.' : 'No rated agents in this period.' ?></em></div>
            </article>
        </section>

        <section class="cs-hp-split">
            <article class="cs-hp-card">
                <div class="cs-hp-card-head">
                    <h2>Agent CSAT Trend</h2>
                    <form method="get" action="<?= esc(site_url('customer-support/happiness'), 'attr') ?>">
                        <input type="hidden" name="tab" value="agent">
                        <?php foreach (array('date_from', 'date_to', 'branch_id', 'team_id', 'agent_q', 'agent_level', 'rating') as $keep): ?>
                            <?php if (!empty($filters[$keep])): ?><input type="hidden" name="<?= esc($keep, 'attr') ?>" value="<?= esc($filters[$keep], 'attr') ?>"><?php endif; ?>
                        <?php endforeach; ?>
                        <select class="cs-hp-control" name="period" aria-label="Trend grouping" onchange="this.form.submit()" style="height:32px">
                            <?php foreach (array('daily' => 'Daily', 'weekly' => 'Weekly', 'monthly' => 'Monthly') as $key => $label): ?>
                                <option value="<?= $key ?>" <?= $period === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>
                <?php if ($csCsatJson !== ''): ?>
                    <div id="csCsatAgentTrend" class="cs-hp-note">Loading agent trend...</div>
                <?php elseif (empty($agentTrend)): ?>
                    <div class="cs-hp-chart">
                        <svg viewBox="0 0 320 150" role="img" aria-label="No agent trend">
                            <?php for ($g = 0; $g <= 4; $g++): $gy = 18 + ($g / 4) * 114; ?>
                                <line x1="18" y1="<?= $gy ?>" x2="312" y2="<?= $gy ?>" stroke="currentColor" stroke-opacity=".12"/>
                            <?php endfor; ?>
                        </svg>
                        <div class="cs-hp-note">No agent-attributed ratings in this period. Missing days are not drawn as 0%.</div>
                    </div>
                <?php else: ?>
                    <?php
                    $w = 320; $h = 150; $pad = 18; $n = count($agentTrend);
                    $lineA = ''; $lineB = '';
                    foreach ($agentTrend as $i => $point) {
                        $x = $n === 1 ? $w / 2 : $pad + ($i / ($n - 1)) * ($w - $pad * 2);
                        $yA = $pad + (1 - ((float) $point['overall_csat'] / 100)) * ($h - $pad * 2);
                        $yB = $pad + (1 - ((float) $point['agent_average_csat'] / 100)) * ($h - $pad * 2);
                        $lineA .= ($lineA === '' ? 'M' : ' L') . ' ' . round($x, 1) . ' ' . round($yA, 1);
                        $lineB .= ($lineB === '' ? 'M' : ' L') . ' ' . round($x, 1) . ' ' . round($yB, 1);
                    }
                    ?>
                    <div class="cs-hp-chart">
                        <svg viewBox="0 0 <?= $w ?> <?= $h ?>" role="img" aria-label="Agent CSAT trend">
                            <?php for ($g = 0; $g <= 4; $g++): $gy = $pad + ($g / 4) * ($h - $pad * 2); ?>
                                <line x1="<?= $pad ?>" y1="<?= $gy ?>" x2="<?= $w - 8 ?>" y2="<?= $gy ?>" stroke="currentColor" stroke-opacity=".12"/>
                            <?php endfor; ?>
                            <path d="<?= esc($lineA, 'attr') ?>" fill="none" stroke="#f97316" stroke-width="2"/>
                            <path d="<?= esc($lineB, 'attr') ?>" fill="none" stroke="#7c3aed" stroke-width="2"/>
                            <?php foreach ($agentTrend as $i => $point): ?>
                                <?php $x = $n === 1 ? $w / 2 : $pad + ($i / ($n - 1)) * ($w - $pad * 2); ?>
                                <circle cx="<?= round($x, 1) ?>" cy="<?= round($pad + (1 - ((float) $point['overall_csat'] / 100)) * ($h - $pad * 2), 1) ?>" r="3" fill="#f97316" data-tip="<?= esc($fmtDay($point['bucket']) . ' · Overall ' . $point['overall_csat'] . '% · ' . (int) $point['satisfied_count'] . '/' . (int) $point['response_count'], 'attr') ?>"/>
                                <circle cx="<?= round($x, 1) ?>" cy="<?= round($pad + (1 - ((float) $point['agent_average_csat'] / 100)) * ($h - $pad * 2), 1) ?>" r="3" fill="#7c3aed" data-tip="<?= esc($fmtDay($point['bucket']) . ' · Agent average ' . $point['agent_average_csat'] . '%', 'attr') ?>"/>
                            <?php endforeach; ?>
                        </svg>
                        <div class="cs-hp-legend-row"><span><i style="background:#f97316"></i>Overall CSAT</span><span><i style="background:#7c3aed"></i>Agent Average CSAT</span></div>
                    </div>
                <?php endif; ?>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>Top 5 Agents by CSAT</h2></div>
                <?php if (empty($topAgents)): ?>
                    <div class="cs-hp-note">No agent ratings for this period.</div>
                <?php endif; ?>
                <?php foreach ($topAgents as $index => $row): ?>
                    <div class="cs-hp-rank">
                        <span class="cs-hp-avatar" style="background:<?= $avatarColors[$index % 6] ?>"><?= esc($initials($row['group_label'])) ?></span>
                        <div>
                            <div class="cs-hp-rank-meta"><span><?= esc($row['group_label']) ?><?= $row['team_name'] !== '' ? ' · ' . esc($row['team_name']) : '' ?></span><strong><?= esc($pctText($row['csat_percent'])) ?>% · <?= (int) $row['response_count'] ?></strong></div>
                            <span class="cs-hp-track"><span class="cs-hp-fill" style="width:<?= (float) $row['csat_percent'] ?>%;background:<?= $avatarColors[$index % 6] ?>"></span></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </article>
        </section>

        <section class="cs-hp-trio">
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>Agent Rating Breakdown</h2></div>
                <div class="cs-hp-bars">
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <?php $count = isset($agentDist[$star]) ? (int) $agentDist[$star] : 0; $share = $agentRated > 0 ? round(($count / $agentRated) * 100, 1) : 0; ?>
                        <div class="cs-hp-bar">
                            <span><?= $star ?> Star<?= $star === 1 ? '' : 's' ?></span>
                            <span class="cs-hp-track"><span class="cs-hp-fill" style="width:<?= $share ?>%;background:<?= $ratingColors[$star] ?>"></span></span>
                            <span><?= $count ?> (<?= esc($pctText($share)) ?>%)</span>
                        </div>
                    <?php endfor; ?>
                </div>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>Responses by Agent Level</h2></div>
                <div class="cs-hp-donut">
                    <?php $cx = 75; $cy = 75; $r = 48; $circ = 2 * pi() * $r; $offset = 0; ?>
                    <svg viewBox="0 0 150 150" role="img" aria-label="Responses by support role">
                        <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="currentColor" stroke-opacity=".08" stroke-width="16"/>
                        <?php if ($levelTotal > 0): ?>
                            <?php foreach ($agentLevels as $index => $level): ?>
                                <?php if ((int) $level['response_count'] <= 0) { continue; } ?>
                                <?php $len = ((int) $level['response_count'] / $levelTotal) * $circ; $color = $levelColors[$index % 4]; ?>
                                <circle cx="<?= $cx ?>" cy="<?= $cy ?>" r="<?= $r ?>" fill="none" stroke="<?= $color ?>" stroke-width="16" stroke-dasharray="<?= round($len, 2) ?> <?= round($circ - $len, 2) ?>" stroke-dashoffset="<?= round(-$offset, 2) ?>" transform="rotate(-90 <?= $cx ?> <?= $cy ?>)" data-tip="<?= esc($level['label'] . ' · ' . (int) $level['response_count'] . ' · ' . $level['share_percent'] . '%', 'attr') ?>"/>
                                <?php $offset += $len; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <text x="75" y="72" text-anchor="middle" font-size="18" font-weight="700" fill="currentColor"><?= (int) $levelTotal ?></text>
                        <text x="75" y="90" text-anchor="middle" font-size="11" fill="currentColor" opacity=".6">Responses</text>
                    </svg>
                    <div class="cs-hp-legend">
                        <?php foreach ($agentLevels as $index => $level): ?>
                            <div><i class="cs-hp-dot" style="background:<?= $levelColors[$index % 4] ?>"></i><span><?= esc($level['label']) ?></span><strong><?= esc($pctText($level['share_percent'])) ?>%</strong></div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php if ($levelTotal === 0): ?><div class="cs-hp-note" style="margin-top:8px">Levels use Support Agent, Support Specialist and Product Expert membership. No rated responses in this period.</div><?php endif; ?>
            </article>
            <article class="cs-hp-card">
                <div class="cs-hp-card-head"><h2>CSAT by Support Team</h2></div>
                <?php if (empty($agentTeams)): ?><div class="cs-hp-note">No team-attributed ratings for this period.</div><?php endif; ?>
                <div class="cs-hp-bars">
                    <?php foreach (array_slice($agentTeams, 0, 6) as $row): ?>
                        <div class="cs-hp-bar">
                            <span><?= esc($row['group_label']) ?></span>
                            <span class="cs-hp-track"><span class="cs-hp-fill" style="width:<?= (float) $row['csat_percent'] ?>%;background:#fb923c"></span></span>
                            <span><?= (int) $row['response_count'] > 0 ? esc($pctText($row['csat_percent'])) . '%' : '—' ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </article>
        </section>

        <article class="cs-hp-card">
            <div class="cs-hp-card-head">
                <div class="cs-hp-card-title">
                    <span class="cs-hp-tile orange"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/></svg></span>
                    <div><h2>Agent Performance Details</h2><p>Employee-wise CSAT performance and detailed metrics.</p></div>
                </div>
                <form class="cs-hp-tools" method="get" action="<?= esc(site_url('customer-support/happiness'), 'attr') ?>">
                    <input type="hidden" name="tab" value="agent">
                    <input type="hidden" name="date_from" value="<?= esc(isset($filters['date_from']) ? $filters['date_from'] : '', 'attr') ?>">
                    <input type="hidden" name="date_to" value="<?= esc(isset($filters['date_to']) ? $filters['date_to'] : '', 'attr') ?>">
                    <input type="hidden" name="branch_id" value="<?= esc(isset($filters['branch_id']) ? $filters['branch_id'] : '', 'attr') ?>">
                    <input type="hidden" name="period" value="<?= esc($period, 'attr') ?>">
                    <label class="cs-hp-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><input type="search" name="agent_q" value="<?= esc(isset($filters['agent_q']) ? $filters['agent_q'] : '', 'attr') ?>" placeholder="Search agent..."></label>
                    <select name="team_id" aria-label="Team" onchange="this.form.submit()"><option value="">All Teams</option><?php foreach ($teams as $team): ?><option value="<?= (int) $team['id'] ?>" <?= !empty($filters['team_id']) && (int) $filters['team_id'] === (int) $team['id'] ? 'selected' : '' ?>><?= esc($team['name']) ?></option><?php endforeach; ?></select>
                    <select name="agent_level" aria-label="Agent level" onchange="this.form.submit()">
                        <option value="">All Agent Levels</option>
                        <option value="support_agent" <?= isset($filters['agent_level']) && $filters['agent_level'] === 'support_agent' ? 'selected' : '' ?>>Support Agent</option>
                        <option value="support_specialist" <?= isset($filters['agent_level']) && $filters['agent_level'] === 'support_specialist' ? 'selected' : '' ?>>Support Specialist</option>
                        <option value="product_expert" <?= isset($filters['agent_level']) && $filters['agent_level'] === 'product_expert' ? 'selected' : '' ?>>Product Expert</option>
                        <option value="other" <?= isset($filters['agent_level']) && $filters['agent_level'] === 'other' ? 'selected' : '' ?>>Other</option>
                    </select>
                    <select name="rating" aria-label="Rating" onchange="this.form.submit()"><option value="">All Ratings</option><?php for ($star = 5; $star >= 1; $star--): ?><option value="<?= $star ?>" <?= !empty($filters['rating']) && (int) $filters['rating'] === $star ? 'selected' : '' ?>><?= $star ?> stars</option><?php endfor; ?></select>
                </form>
            </div>
            <div class="cs-hp-table-wrap">
                <table class="cs-hp-table">
                    <thead><tr><th>Agent</th><th>Team</th><th>Resolved Tickets</th><th>CSAT Responses</th><th>Satisfied</th><th>CSAT</th><th>Rating Distribution</th><th>Trend</th><th>Actions</th></tr></thead>
                    <tbody id="csCsatAgentDetail">
                    <?php if ($csCsatJson !== ''): ?><tr><td colspan="9" class="cs-hp-muted">Loading agent performance...</td></tr><?php elseif (empty($ranked)): ?><tr><td colspan="9" class="cs-hp-muted">No agent-attributed ratings match these filters.</td></tr><?php endif; ?>
                    <?php foreach ($ranked as $index => $row): ?>
                        <?php
                        $tone = (float) $row['csat_percent'] >= 80 ? '' : ((float) $row['csat_percent'] >= 60 ? ' mid' : ' low');
                        $resolvedCount = isset($resolvedMap[(int) $row['group_id']]) ? (int) $resolvedMap[(int) $row['group_id']] : 0;
                        $detail = array(
                            'Agent' => $row['group_label'],
                            'Team' => $row['team_name'],
                            'Level' => $row['agent_level'],
                            'Resolved tickets' => (string) $resolvedCount,
                            'Responses' => (string) (int) $row['response_count'],
                            'Satisfied' => (string) (int) $row['satisfied_count'],
                            'CSAT' => (int) $row['response_count'] > 0 ? $pctText($row['csat_percent']) . '%' : '—',
                            '5 stars' => (string) (int) $row['star_5'],
                            '4 stars' => (string) (int) $row['star_4'],
                            '3 stars' => (string) (int) $row['star_3'],
                            '2 stars' => (string) (int) $row['star_2'],
                            '1 star' => (string) (int) $row['star_1']
                        );
                        ?>
                        <tr>
                            <td><span class="cs-hp-person"><span class="cs-hp-avatar" style="background:<?= $avatarColors[$index % 6] ?>"><?= esc($initials($row['group_label'])) ?></span><?= esc($row['group_label']) ?></span></td>
                            <td><?= esc($row['team_name'] !== '' ? $row['team_name'] : '—') ?></td>
                            <td><?= (int) $resolvedCount ?></td>
                            <td><?= (int) $row['response_count'] ?></td>
                            <td><?= (int) $row['satisfied_count'] ?></td>
                            <td><?php if ((int) $row['response_count'] > 0): ?><span class="cs-hp-pill<?= $tone ?>"><?= esc($pctText($row['csat_percent'])) ?>%</span><?php else: ?>—<?php endif; ?></td>
                            <td><span class="cs-hp-dist" title="5–1 stars"><?php foreach (array(5 => '#22c55e', 4 => '#3b82f6', 3 => '#f59e0b', 2 => '#fb7185', 1 => '#ef4444') as $star => $color): ?><?php $width = (int) $row['response_count'] > 0 ? round(((int) $row['star_' . $star] / (int) $row['response_count']) * 100, 2) : 0; ?><i style="width:<?= $width ?>%;background:<?= $color ?>"></i><?php endforeach; ?></span></td>
                            <td><?= $spark(isset($agentSparks[(int) $row['group_id']]) ? $agentSparks[(int) $row['group_id']] : array()) ?></td>
                            <td><button class="cs-hp-eye" type="button" aria-label="View agent CSAT" data-csat-detail="<?= esc(json_encode($detail), 'attr') ?>"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </article>

    <?php elseif ($tab === 'feedback'): ?>
        <?php
        $tableRows = $responseRows;
        $tableTitle = 'Feedback';
        $tableSub = 'Customer comments from submitted surveys.';
        $showFollowUp = $canFollowUp;
        include __DIR__ . '/../partials/csat-response-table.php';
        ?>

    <?php elseif ($tab === 'settings' && $canManage): ?>
        <article class="cs-hp-card">
            <div class="cs-hp-card-head">
                <div><h2>Survey Settings</h2><p>Existing survey trigger, delivery and expiry. This does not create a second survey system.</p></div>
                <form method="post" action="<?= esc(site_url('customer-support/happiness/worker/run'), 'attr') ?>">
                    <?= csrf_field() ?>
                    <button class="cs-hp-btn" type="submit" style="background:var(--cs-surface);color:var(--cs-text);border:1px solid var(--cs-border)">Run survey worker</button>
                </form>
            </div>
            <form class="cs-hp-form" id="csCsatSettings" method="post" action="<?= esc(site_url('customer-support/happiness/settings'), 'attr') ?>">
                <?= csrf_field() ?>
                <div><label>Enable CSAT</label><select name="enabled"><option value="1" <?= !empty($settings['enabled']) ? 'selected' : '' ?>>Enabled</option><option value="0" <?= empty($settings['enabled']) ? 'selected' : '' ?>>Disabled</option></select></div>
                <div><label>Trigger</label><select name="trigger_rule"><?php foreach ($triggerRules as $key => $label): ?><option value="<?= esc($key, 'attr') ?>" <?= isset($settings['trigger_rule']) && $settings['trigger_rule'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option><?php endforeach; ?></select></div>
                <div><label>Survey delay (minutes)</label><input type="number" name="send_delay_minutes" min="0" max="10080" value="<?= (int) (isset($settings['send_delay_minutes']) ? $settings['send_delay_minutes'] : 0) ?>"></div>
                <div><label>Expiry (days)</label><input type="number" name="expires_after_days" min="1" max="90" value="<?= (int) (isset($settings['expires_after_days']) ? $settings['expires_after_days'] : 7) ?>"></div>
                <div><label>Low rating threshold</label><input type="number" name="low_rating_threshold" min="1" max="5" value="<?= (int) (isset($settings['low_rating_threshold']) ? $settings['low_rating_threshold'] : 2) ?>"></div>
                <div><label>Satisfied from</label><input type="number" name="happy_min_rating" min="3" max="5" value="<?= (int) (isset($settings['happy_min_rating']) ? $settings['happy_min_rating'] : 4) ?>"></div>
                <div><label>Comments</label><select name="comment_enabled"><option value="1" <?= !empty($settings['comment_enabled']) ? 'selected' : '' ?>>Enabled</option><option value="0" <?= empty($settings['comment_enabled']) ? 'selected' : '' ?>>Disabled</option></select></div>
                <div><label>Portal delivery</label><select name="portal_delivery_enabled"><option value="1" <?= !empty($settings['portal_delivery_enabled']) ? 'selected' : '' ?>>Enabled</option><option value="0" <?= empty($settings['portal_delivery_enabled']) ? 'selected' : '' ?>>Disabled</option></select></div>
                <div><label>Email delivery</label><select name="email_delivery_enabled"><option value="1" <?= !empty($settings['email_delivery_enabled']) ? 'selected' : '' ?>>Enabled</option><option value="0" <?= empty($settings['email_delivery_enabled']) ? 'selected' : '' ?>>Disabled</option></select></div>
                <div style="grid-column:1 / -1"><label>Thank-you message</label><textarea name="thank_you_message" rows="3" maxlength="500"><?= esc(isset($settings['thank_you_message']) ? $settings['thank_you_message'] : '') ?></textarea></div>
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <div><label><?= $i ?> star label</label><input type="text" name="rating_label_<?= $i ?>" maxlength="40" value="<?= esc(isset($labels[$i]) ? $labels[$i] : '', 'attr') ?>"></div>
                <?php endfor; ?>
                <div><button class="cs-hp-btn" type="submit" id="csCsatSave" <?= $csCsatJson !== '' ? 'disabled' : '' ?>>Save settings</button></div>
            </form>
        </article>
    <?php endif; ?>
</div>
<div class="cs-hp-tip" id="csHpTip"></div>
<div class="cs-hp-drawer" id="csHpDrawer">
    <aside>
        <button class="cs-hp-btn" type="button" id="csHpDrawerClose" style="background:var(--cs-surface);color:var(--cs-text);border:1px solid var(--cs-border)">Close</button>
        <h2 style="margin:14px 0">Response detail</h2>
        <dl id="csHpDetail"></dl>
    </aside>
</div>
<script>
(function () {
    var tip = document.getElementById('csHpTip');
    document.addEventListener('mouseover', function (event) {
        var node = event.target.closest('[data-tip]');
        if (!node || !tip) return;
        tip.textContent = node.getAttribute('data-tip');
        tip.style.display = 'block';
    });
    document.addEventListener('mousemove', function (event) {
        if (!tip || tip.style.display !== 'block') return;
        tip.style.left = (event.clientX + 12) + 'px';
        tip.style.top = (event.clientY + 12) + 'px';
    });
    document.addEventListener('mouseout', function (event) {
        if (event.target.closest && event.target.closest('[data-tip]') && tip) tip.style.display = 'none';
    });
    var drawer = document.getElementById('csHpDrawer');
    var detail = document.getElementById('csHpDetail');
    document.addEventListener('click', function (event) {
        var button = event.target.closest('[data-csat-detail]');
        if (button && drawer && detail) {
            var data = {};
            try { data = JSON.parse(button.getAttribute('data-csat-detail')); } catch (e) { data = {}; }
            detail.innerHTML = '';
            Object.keys(data).forEach(function (key) {
                var dt = document.createElement('dt');
                var dd = document.createElement('dd');
                dt.textContent = key;
                dd.textContent = data[key] || '—';
                detail.appendChild(dt);
                detail.appendChild(dd);
            });
            drawer.classList.add('open');
        }
        if (event.target === drawer || event.target.id === 'csHpDrawerClose') {
            drawer.classList.remove('open');
        }
    });
})();
</script>
<?php if ($csCsatJson !== ''): ?>
<script>
(function () {
    function setText(id, value) {
        var node = document.getElementById(id);
        if (node) node.textContent = value;
    }
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function pct(value) {
        var number = Number(value || 0);
        return String(Math.round(number * 10) / 10) + '%';
    }
    function tone(value) {
        var number = Number(value || 0);
        return number >= 80 ? '' : (number >= 60 ? ' mid' : ' low');
    }
    function initials(name) {
        var parts = String(name || '').trim().split(/\s+/);
        var out = '';
        parts.forEach(function (part) { if (part && out.length < 2) out += part.charAt(0).toUpperCase(); });
        return out || 'CS';
    }
    function stars(rating) {
        return text(String(parseInt(rating, 10) || 0) + ' / 5');
    }
    function spark(points) {
        if (!points || points.length < 2) return '<span class="cs-hp-muted">\u2014</span>';
        var first = Number(points[0]);
        var last = Number(points[points.length - 1]);
        var width = 72, height = 22, coords = [];
        points.forEach(function (point, index) {
            var x = points.length === 1 ? 0 : (index / (points.length - 1)) * width;
            var y = height - ((Math.max(0, Math.min(100, Number(point))) / 100) * (height - 2)) - 1;
            coords.push((Math.round(x * 10) / 10) + ',' + (Math.round(y * 10) / 10));
        });
        return '<svg class="cs-hp-spark" viewBox="0 0 ' + width + ' ' + height + '" aria-hidden="true"><polyline fill="none" stroke="' + (last >= first ? '#16a34a' : '#e11d48') + '" stroke-width="1.8" points="' + coords.join(' ') + '"/></svg>';
    }
    function trendSvg(points) {
        if (!points.length) return '<div class="cs-hp-note">No rated responses in this period. Days without ratings are not drawn as 0%.</div>';
        var w = 320, h = 150, pad = 18, n = points.length, pts = [];
        points.forEach(function (point, i) {
            var x = n === 1 ? w / 2 : pad + (i / (n - 1)) * (w - pad * 2);
            var y = pad + (1 - (Number(point.csat_percent) / 100)) * (h - pad * 2);
            pts.push([x, y, point]);
        });
        var line = '', area = 'M ' + pts[0][0] + ' ' + (h - 8);
        pts.forEach(function (pt) {
            line += (line === '' ? 'M' : ' L') + ' ' + (Math.round(pt[0] * 10) / 10) + ' ' + (Math.round(pt[1] * 10) / 10);
            area += ' L ' + (Math.round(pt[0] * 10) / 10) + ' ' + (Math.round(pt[1] * 10) / 10);
        });
        area += ' L ' + (Math.round(pts[n - 1][0] * 10) / 10) + ' ' + (h - 8) + ' Z';
        var grid = '';
        for (var g = 0; g <= 4; g++) {
            var gy = pad + (g / 4) * (h - pad * 2);
            grid += '<line x1="' + pad + '" y1="' + gy + '" x2="' + (w - 8) + '" y2="' + gy + '" stroke="currentColor" stroke-opacity=".12"/>';
        }
        var dots = pts.map(function (pt) {
            return '<circle cx="' + (Math.round(pt[0] * 10) / 10) + '" cy="' + (Math.round(pt[1] * 10) / 10) + '" r="3.2" fill="#f97316"/>';
        }).join('');
        return '<div class="cs-hp-chart"><svg viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="CSAT trend">' + grid + '<path d="' + area + '" fill="#fb923c" fill-opacity=".18"/><path d="' + line + '" fill="none" stroke="#f97316" stroke-width="2"/>' + dots + '</svg><div class="cs-hp-axis"><span>0%</span><span>' + text(points[0].bucket || '') + '</span><span>' + text(points[n - 1].bucket || '') + '</span><span>100%</span></div></div>';
    }
    function bindCsatTables(data) {
        var overview = data.csatOverview || {};
        var reports = data.csatReports || {};
        var teams = overview.teams || reports.teams || [];
        var agents = overview.agents || reports.agents || [];
        var recent = overview.recent || ((data.csatFeedback || {}).rows) || [];
        var colors = ['#7c3aed', '#2563eb', '#059669', '#d97706', '#e11d48', '#0891b2'];
        var teamBody = document.getElementById('csCsatTeamRows');
        if (teamBody) {
            var sparks = overview.team_sparks || reports.sparks || {};
            teamBody.innerHTML = teams.length ? teams.map(function (row, index) {
                var id = parseInt(row.group_id, 10) || 0;
                return '<tr><td><a class="cs-hp-person" href="<?= site_url('customer-support/happiness?tab=team&team_id=') ?>' + id + '"><span class="cs-hp-avatar" style="background:' + colors[index % 6] + '">' + initials(row.group_label) + '</span>' + text(row.group_label || '') + '</a></td><td>' + (parseInt(row.response_count, 10) || 0) + '</td><td><span class="cs-hp-pill' + tone(row.csat_percent) + '">' + pct(row.csat_percent) + '</span></td><td>' + spark(sparks[id] || sparks[String(id)] || []) + '</td></tr>';
            }).join('') : '<tr><td colspan="4" class="cs-hp-muted">No team-attributed ratings in this period.</td></tr>';
        }
        var agentBody = document.getElementById('csCsatAgentRows');
        if (agentBody) {
            agentBody.innerHTML = agents.length ? agents.map(function (row, index) {
                return '<tr><td><a class="cs-hp-person" href="<?= site_url('customer-support/happiness?tab=agent&assigned_agent_id=') ?>' + (parseInt(row.group_id, 10) || 0) + '"><span class="cs-hp-avatar" style="background:' + colors[index % 6] + '">' + initials(row.group_label) + '</span>' + text(row.group_label || '') + '</a></td><td>' + text(row.team_name || '\u2014') + '</td><td>' + (parseInt(row.response_count, 10) || 0) + '</td><td><span class="cs-hp-pill' + tone(row.csat_percent) + '">' + pct(row.csat_percent) + '</span></td></tr>';
            }).join('') : '<tr><td colspan="4" class="cs-hp-muted">No resolver-attributed ratings in this period.</td></tr>';
        }
        var recentBody = document.getElementById('csCsatRecentRows');
        if (recentBody) {
            recentBody.innerHTML = recent.length ? recent.slice(0, 5).map(function (row, index) {
                var who = row.company_name || row.customer_name || 'Customer';
                var comment = row.comment || '';
                return '<tr><td><span class="cs-hp-person"><span class="cs-hp-avatar" style="background:' + colors[index % 6] + '">' + initials(who) + '</span>' + text(who) + '</span></td><td><a href="<?= site_url('customer-support/tickets') ?>/' + encodeURIComponent(row.ticket_number || '') + '">' + text(row.ticket_number || '') + '</a></td><td>' + stars(row.rating) + '</td><td>' + text(comment.length > 32 ? comment.substr(0, 32) + '...' : comment) + '</td><td>' + text(row.submitted_at || '') + '</td></tr>';
            }).join('') : '<tr><td colspan="5" class="cs-hp-muted">No customer comments in this period.</td></tr>';
        }
        var detail = document.getElementById('csCsatTeamDetail');
        if (detail) {
            var resolved = reports.resolved_by_team || {};
            detail.innerHTML = teams.length ? teams.map(function (row) {
                var id = parseInt(row.group_id, 10) || 0;
                return '<tr><td>' + text(row.group_label || '') + '</td><td>Not classified</td><td>' + (resolved[id] || resolved[String(id)] || 0) + '</td><td>' + (parseInt(row.response_count, 10) || 0) + '</td><td>' + (parseInt(row.satisfied_count, 10) || 0) + '</td><td><span class="cs-hp-pill' + tone(row.csat_percent) + '">' + pct(row.csat_percent) + '</span></td><td></td><td>' + spark((reports.sparks || {})[id] || (reports.sparks || {})[String(id)] || []) + '</td><td></td></tr>';
            }).join('') : '<tr><td colspan="9" class="cs-hp-muted">No CSAT responses for this period.</td></tr>';
        }
        var agentDetail = document.getElementById('csCsatAgentDetail');
        if (agentDetail) {
            var resolvedAgents = reports.resolved_by_agent || {};
            agentDetail.innerHTML = agents.length ? agents.map(function (row) {
                var id = parseInt(row.group_id, 10) || 0;
                var sparks = reports.sparks || {};
                var responses = parseInt(row.response_count, 10) || 0;
                var dist = [5, 4, 3, 2, 1].map(function (star, index) {
                    var colors = ['#22c55e', '#3b82f6', '#f59e0b', '#fb7185', '#ef4444'];
                    var count = parseInt(row['star_' + star], 10) || 0;
                    var width = responses > 0 ? Math.round((count / responses) * 10000) / 100 : 0;
                    return '<i style="width:' + width + '%;background:' + colors[index] + '"></i>';
                }).join('');
                var eye = JSON.stringify({
                    Agent: row.group_label || '',
                    Team: row.team_name || '',
                    'Resolved tickets': String(resolvedAgents[id] || resolvedAgents[String(id)] || 0),
                    Responses: String(responses),
                    Satisfied: String(parseInt(row.satisfied_count, 10) || 0),
                    CSAT: responses > 0 ? pct(row.csat_percent) : '\u2014'
                }).replace(/"/g, '&quot;');
                return '<tr><td>' + text(row.group_label || '') + '</td><td>' + text(row.team_name || '\u2014') + '</td><td>' + (resolvedAgents[id] || resolvedAgents[String(id)] || 0) + '</td><td>' + responses + '</td><td>' + (parseInt(row.satisfied_count, 10) || 0) + '</td><td><span class="cs-hp-pill' + tone(row.csat_percent) + '">' + pct(row.csat_percent) + '</span></td><td><span class="cs-hp-dist" title="5-1 stars">' + dist + '</span></td><td>' + spark(sparks[id] || sparks[String(id)] || []) + '</td><td><button class="cs-hp-eye" type="button" aria-label="View agent CSAT" data-csat-detail="' + eye + '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></button></td></tr>';
            }).join('') : '<tr><td colspan="9" class="cs-hp-muted">No agent-attributed ratings match these filters.</td></tr>';
        }
        var feedbackBody = document.getElementById('csCsatFeedbackRows');
        if (feedbackBody && data.csatTab !== 'overview') {
            var rows = (data.csatFeedback || {}).rows || [];
            feedbackBody.innerHTML = rows.length ? rows.map(function (row) {
                var who = row.company_name || row.customer_name || 'Customer';
                var comment = row.comment || '';
                return '<tr><td><a href="<?= site_url('customer-support/tickets') ?>/' + encodeURIComponent(row.ticket_number || '') + '">' + text(row.ticket_number || '') + '</a></td><td>' + text(who) + '</td><td>' + text(row.agent_name || 'Unassigned') + '</td><td>' + text(row.team_name || '\u2014') + '</td><td>' + stars(row.rating) + '</td><td>' + text(comment.length > 42 ? comment.substr(0, 42) + '...' : comment) + '</td><td>' + text(row.submitted_at || '') + '</td><td></td></tr>';
            }).join('') : '<tr><td colspan="8" class="cs-hp-muted">No submitted responses match these filters.</td></tr>';
        } else if (feedbackBody && data.csatTab === 'overview') {
            var overviewRows = (data.csatFeedback || {}).rows || [];
            feedbackBody.innerHTML = overviewRows.length ? overviewRows.map(function (row) {
                var who = row.company_name || row.customer_name || 'Customer';
                var comment = row.comment || '';
                return '<tr><td><a href="<?= site_url('customer-support/tickets') ?>/' + encodeURIComponent(row.ticket_number || '') + '">' + text(row.ticket_number || '') + '</a></td><td>' + text(who) + '</td><td>' + text(row.agent_name || 'Unassigned') + '</td><td>' + text(row.team_name || '\u2014') + '</td><td>' + stars(row.rating) + '</td><td>' + text(comment.length > 42 ? comment.substr(0, 42) + '...' : comment) + '</td><td>' + text(row.submitted_at || '') + '</td><td></td></tr>';
            }).join('') : '<tr><td colspan="8" class="cs-hp-muted">No submitted responses match these filters.</td></tr>';
        }
        var trend = document.getElementById('csCsatTrend');
        if (trend) {
            var points = (overview.trend || []).filter(function (point) { return parseInt(point.response_count, 10) > 0 && point.csat_percent != null; });
            trend.outerHTML = trendSvg(points);
        }
        var teamTrend = document.getElementById('csCsatTeamTrend');
        if (teamTrend) {
            var teamPoints = (reports.team_trend || []).filter(function (point) { return parseInt(point.response_count, 10) > 0 && point.csat_percent != null; });
            teamTrend.outerHTML = trendSvg(teamPoints);
        }
        var agentTrend = document.getElementById('csCsatAgentTrend');
        if (agentTrend) {
            var agentPoints = (reports.agent_trend || []).filter(function (point) { return parseInt(point.response_count, 10) > 0 && point.csat_percent != null; });
            agentTrend.outerHTML = trendSvg(agentPoints);
        }
        var bars = document.getElementById('csCsatBars');
        if (bars) {
            var distribution = overview.distribution || reports.distribution || {};
            var rated = Number(overview.rated_count || (reports.overview || {}).rated_count || 0);
            var colorsByStar = {5: '#16a34a', 4: '#65a30d', 3: '#d97706', 2: '#ea580c', 1: '#e11d48'};
            var html = '';
            for (var star = 5; star >= 1; star--) {
                var count = Number(distribution[star] || distribution[String(star)] || 0);
                var share = rated > 0 ? Math.round((count / rated) * 1000) / 10 : 0;
                html += '<div class="cs-hp-bar"><span>' + star + ' Star' + (star === 1 ? '' : 's') + '</span><span class="cs-hp-track"><span class="cs-hp-fill" style="width:' + share + '%;background:' + (colorsByStar[star] || '#94a3b8') + '"></span></span><span>' + count + ' (' + pct(share) + ')</span></div>';
            }
            bars.innerHTML = html;
        }
        var donut = document.getElementById('csCsatDonut');
        if (donut) {
            var channels = overview.channels || [];
            var ratedCount = Number(overview.rated_count || 0);
            var satisfied = Number(overview.satisfied_count || 0);
            var overall = ratedCount > 0 ? Math.round((satisfied / ratedCount) * 1000) / 10 : null;
            if (!channels.length || ratedCount <= 0) {
                donut.className = 'cs-hp-note';
                donut.textContent = 'No channel split until customers submit ratings.';
            } else {
                var channelColors = ['#7c3aed', '#2563eb', '#059669', '#d97706', '#e11d48', '#0891b2'];
                var circ = 2 * Math.PI * 48, offset = 0, rings = '';
                channels.forEach(function (channel, index) {
                    var len = (Number(channel.response_count || 0) / ratedCount) * circ;
                    rings += '<circle cx="75" cy="75" r="48" fill="none" stroke="' + channelColors[index % channelColors.length] + '" stroke-width="16" stroke-dasharray="' + (Math.round(len * 100) / 100) + ' ' + (Math.round((circ - len) * 100) / 100) + '" stroke-dashoffset="' + (Math.round(-offset * 100) / 100) + '" transform="rotate(-90 75 75)"/>';
                    offset += len;
                });
                var legend = channels.map(function (channel, index) {
                    return '<div><i class="cs-hp-dot" style="background:' + channelColors[index % channelColors.length] + '"></i><span>' + text(channel.source || '') + '</span><strong>' + pct(channel.share_percent) + '</strong></div>';
                }).join('');
                donut.outerHTML = '<div class="cs-hp-donut"><svg viewBox="0 0 150 150" role="img" aria-label="Responses by channel"><circle cx="75" cy="75" r="48" fill="none" stroke="currentColor" stroke-opacity=".08" stroke-width="16"/>' + rings + '<text x="75" y="72" text-anchor="middle" font-size="18" font-weight="700" fill="currentColor">' + (overall == null ? '\u2014' : pct(overall)) + '</text><text x="75" y="90" text-anchor="middle" font-size="11" fill="currentColor" opacity=".6">CSAT</text></svg><div class="cs-hp-legend">' + legend + '</div></div>';
            }
        }
        function badge(node, delta, suffix, decimals) {
            if (!node) return;
            var value = Number(delta);
            var shown = Math.abs(value).toFixed(decimals == null ? 1 : decimals);
            node.className = 'cs-hp-badge ' + (value > 0 ? 'up' : (value < 0 ? 'down' : 'flat'));
            node.innerHTML = (value > 0 ? '\u2191 ' : (value < 0 ? '\u2193 ' : '')) + shown + (suffix || '');
        }
        var comparison = overview.comparison || {};
        var cards = document.querySelectorAll('.cs-hp-kpis .cs-hp-kpi');
        if (data.csatTab === 'overview' && cards.length >= 4) {
            var ratedCount = Number(overview.rated_count || overview.response_count || 0);
            var sentCount = Number(overview.sent_count || 0);
            var satisfied = Number(overview.satisfied_count || 0);
            var positive = ratedCount > 0 ? (satisfied / ratedCount) * 100 : null;
            var other = ratedCount > 0 ? ((ratedCount - satisfied) / ratedCount) * 100 : null;
            var rate = sentCount > 0 ? (ratedCount / sentCount) * 100 : null;
            var overallBadge = cards[0].querySelector('.cs-hp-badge');
            if (overallBadge) {
                if (!comparison.available) {
                    overallBadge.className = 'cs-hp-badge flat';
                    overallBadge.innerHTML = 'No comparison';
                } else {
                    badge(overallBadge, comparison.delta_points, ' pp');
                    overallBadge.innerHTML += '<br><span style="font-weight:500">vs previous period</span>';
                }
            }
            var rateBadge = cards[1].querySelector('.cs-hp-badge');
            if (rateBadge) {
                rateBadge.className = 'cs-hp-badge flat';
                rateBadge.innerHTML = (rate == null ? 'No surveys' : pct(rate)) + '<br><span style="font-weight:500">response rate</span>';
            }
            var positiveBadge = cards[2].querySelector('.cs-hp-badge');
            if (positiveBadge) {
                positiveBadge.className = 'cs-hp-badge up';
                positiveBadge.textContent = positive == null ? '\u2014' : pct(positive);
            }
            var otherBadge = cards[3].querySelector('.cs-hp-badge');
            if (otherBadge) {
                otherBadge.className = 'cs-hp-badge down';
                otherBadge.textContent = other == null ? '\u2014' : pct(other);
            }
        }
        var reportCompare = reports.comparison || {};
        if ((data.csatTab === 'team' || data.csatTab === 'agent') && cards.length) {
            var keys = data.csatTab === 'team'
                ? ['delta_teams', 'delta_responses', 'delta_points', 'delta_average']
                : ['delta_points'];
            cards.forEach(function (card, index) {
                var node = card.querySelector('.cs-hp-badge');
                var key = keys[index];
                if (!node || !key) return;
                if (!reportCompare.available || reportCompare[key] == null) {
                    node.className = 'cs-hp-badge flat';
                    node.textContent = 'No comparison';
                    return;
                }
                badge(node, reportCompare[key], key === 'delta_points' ? ' pp' : '', key === 'delta_teams' || key === 'delta_responses' ? 0 : 1);
            });
        }
        var branch = document.querySelector('select[name="branch_id"]');
        if (branch) {
            var selected = (data.csatFilters || {}).branch_id || '';
            var first = branch.options.length ? branch.options[0].outerHTML : '<option value="">All Branches</option>';
            branch.innerHTML = first;
            (data.csatBranches || []).forEach(function (row) {
                var option = document.createElement('option');
                option.value = row.id;
                option.textContent = row.name || '';
                if (String(selected) === String(row.id)) option.selected = true;
                branch.appendChild(option);
            });
        }
        document.querySelectorAll('select[name="team_id"]').forEach(function (select) {
            var selectedTeam = (data.csatFilters || {}).team_id || '';
            var keep = select.options.length ? select.options[0].outerHTML : '<option value="">All Teams</option>';
            select.innerHTML = keep;
            (data.csatTeams || []).forEach(function (row) {
                var option = document.createElement('option');
                option.value = row.id;
                option.textContent = row.name || '';
                if (String(selectedTeam) === String(row.id)) option.selected = true;
                select.appendChild(option);
            });
        });
    }
    function setNamed(name, value) {
        var node = document.querySelector('#csCsatSettings [name="' + name + '"]');
        if (node && value != null) node.value = value;
    }
    fetch(<?= json_encode($csCsatJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                setText('csCsatOverall', '\u2014');
                setText('csCsatResponses', '\u2014');
                return;
            }
            var data = result.body.data;
            if (!data.csatReady) {
                setText('csCsatOverall', '\u2014');
                setText('csCsatResponses', '\u2014');
                return;
            }
            var overview = data.csatOverview || {};
            var rated = Number(overview.rated_count || 0);
            var satisfied = Number(overview.satisfied_count || 0);
            setText('csCsatResponses', String(rated));
            setText('csCsatOverall', rated > 0 ? String(Math.round((satisfied / rated) * 1000) / 10) + '%' : '\u2014');
            setText('csCsatPositive', String(satisfied));
            setText('csCsatOther', String(Math.max(0, rated - satisfied)));
            bindCsatTables(data);
            var settings = data.csatSettings || {};
            setNamed('enabled', settings.enabled ? '1' : '0');
            setNamed('trigger_rule', settings.trigger_rule || '');
            setNamed('send_delay_minutes', settings.send_delay_minutes);
            setNamed('expires_after_days', settings.expires_after_days);
            setNamed('low_rating_threshold', settings.low_rating_threshold);
            setNamed('happy_min_rating', settings.happy_min_rating);
            setNamed('comment_enabled', settings.comment_enabled ? '1' : '0');
            setNamed('portal_delivery_enabled', settings.portal_delivery_enabled ? '1' : '0');
            setNamed('email_delivery_enabled', settings.email_delivery_enabled ? '1' : '0');
            setNamed('thank_you_message', settings.thank_you_message || '');
            var labels = settings.rating_labels || {};
            for (var i = 1; i <= 5; i++) setNamed('rating_label_' + i, labels[i] || labels[String(i)] || '');
            var save = document.getElementById('csCsatSave');
            if (save) save.disabled = false;
        })
        .catch(function () {
            setText('csCsatOverall', '\u2014');
            setText('csCsatResponses', '\u2014');
        });
})();
</script>
<?php endif; ?>
