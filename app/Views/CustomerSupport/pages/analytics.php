<?php

/**
 * Build 16 - Analytics & Reports.
 *
 * Rendered inside the existing Customer Support shell.
 * PHP 7.4.33 compatible.
 */

use App\Services\CustomerSupport\AnalyticsService;

$tab = isset($analyticsTab) ? (string) $analyticsTab : 'overview';
$tabs = isset($analyticsTabs) && is_array($analyticsTabs) ? $analyticsTabs : array('overview');
$ready = !empty($analyticsReady);
$filters = isset($analyticsFilters) && is_array($analyticsFilters) ? $analyticsFilters : array();
$options = isset($analyticsOptions) && is_array($analyticsOptions) ? $analyticsOptions : array();
$modules = isset($analyticsModules) && is_array($analyticsModules) ? $analyticsModules : array();
$overview = isset($analyticsOverview) && is_array($analyticsOverview) ? $analyticsOverview : array();
$tickets = isset($analyticsTickets) && is_array($analyticsTickets) ? $analyticsTickets : array();
$agents = isset($analyticsAgents) && is_array($analyticsAgents) ? $analyticsAgents : array();
$teams = isset($analyticsTeams) && is_array($analyticsTeams) ? $analyticsTeams : array();
$sla = isset($analyticsSla) && is_array($analyticsSla) ? $analyticsSla : array();
$csat = isset($analyticsCsat) && is_array($analyticsCsat) ? $analyticsCsat : array();
$customers = isset($analyticsCustomers) && is_array($analyticsCustomers) ? $analyticsCustomers : array();
$products = isset($analyticsProducts) && is_array($analyticsProducts) ? $analyticsProducts : array();
$knowledge = isset($analyticsKnowledge) && is_array($analyticsKnowledge) ? $analyticsKnowledge : array();
$automation = isset($analyticsAutomation) && is_array($analyticsAutomation) ? $analyticsAutomation : array();
$channels = isset($analyticsChannels) && is_array($analyticsChannels) ? $analyticsChannels : array();
$custom = isset($analyticsCustom) && is_array($analyticsCustom) ? $analyticsCustom : array();
$definitions = isset($analyticsDefinitions) && is_array($analyticsDefinitions) ? $analyticsDefinitions : array();
$canExport = !empty($analyticsCanExport);
$canCustom = !empty($analyticsCanCustom);
$canAdmin = !empty($analyticsCanAdmin);
$csAnJson = isset($csJsonEndpoint) ? (string) $csJsonEndpoint : '';
if ($csAnJson !== '') {
    $csAnAuth = isset($authorization) && is_array($authorization) ? $authorization : array();
    $csAnPerms = isset($csAnAuth['permissions']) && is_array($csAnAuth['permissions']) ? $csAnAuth['permissions'] : array();
    $csAnAll = !empty($csAnAuth['compatibility_mode']) || !empty($csAnPerms['__all__']);
    $canExport = $csAnAll || !empty($csAnPerms['analytics.export']);
    $canCustom = $csAnAll || !empty($csAnPerms['analytics.custom_report']);
    $canAdmin = $csAnAll || !empty($csAnPerms['analytics.admin']);
    $csAnQuery = parse_url($csAnJson, PHP_URL_QUERY);
    $csAnParams = array();
    if (is_string($csAnQuery)) {
        parse_str($csAnQuery, $csAnParams);
    }
    if (isset($csAnParams['tab']) && $csAnParams['tab'] !== '') {
        $tab = (string) $csAnParams['tab'];
    }
    if (!in_array($tab, $tabs, true)) {
        $tabs[] = $tab;
    }
    $ready = true;
}

$success = isset($customer_support_success) ? $customer_support_success : session()->getFlashdata('customer_support_success');
$error = isset($customer_support_error) ? $customer_support_error : session()->getFlashdata('customer_support_error');

$tabLabels = array(
    'overview' => 'Overview',
    'tickets' => 'Tickets',
    'agents' => 'Agents',
    'teams' => 'Teams',
    'sla' => 'SLA',
    'csat' => 'CSAT',
    'customers' => 'Customers',
    'products' => 'Products',
    'knowledge' => 'Knowledge Base',
    'automation' => 'Automation',
    'channels' => 'Channels',
    'custom' => 'Custom Reports'
);

$qs = function (array $extra = array()) use ($filters) {
    $keep = $filters;
    unset($keep['scope'], $keep['date_from_sql'], $keep['date_to_sql'], $keep['group_grain']);
    $query = array_merge($keep, $extra);
    foreach ($query as $key => $value) {
        if ($value === '' || $value === null || is_array($value)) {
            unset($query[$key]);
        }
    }
    return site_url('customer-support/analytics?' . http_build_query($query));
};

$exportUrl = function () use ($qs, $tab) {
    $url = $qs(array('tab' => $tab));
    return str_replace('/customer-support/analytics?', '/customer-support/analytics/export?', $url);
};

$fmtMin = function ($minutes) use ($csAnJson) {
    if ($csAnJson !== '') {
        return '...';
    }
    return AnalyticsService::formatMinutes($minutes);
};

$fmtHours = function ($hours) use ($csAnJson) {
    if ($csAnJson !== '') {
        return '...';
    }
    return AnalyticsService::formatHours($hours);
};

$tip = function ($key) use ($definitions) {
    return isset($definitions[$key]) ? (string) $definitions[$key] : '';
};

$n = function ($value) use ($csAnJson) {
    if ($csAnJson !== '') {
        return '...';
    }
    return number_format((float) $value);
};

$pct = function ($value) use ($csAnJson) {
    if ($csAnJson !== '') {
        return '...';
    }
    return number_format((float) $value, 1) . '%';
};

$drill = function (array $extra = array()) use ($filters) {
    return (new \App\Services\CustomerSupport\AnalyticsFilterService())->ticketsDrillUrl($filters, $extra);
};

$maxVal = function (array $rows, $key) {
    $max = 0;
    foreach ($rows as $row) {
        $val = isset($row[$key]) ? (float) $row[$key] : 0;
        if ($val > $max) {
            $max = $val;
        }
    }
    return $max > 0 ? $max : 1;
};

$barRow = function ($label, $value, $max, $href = '') {
    $width = $max > 0 ? min(100, round(($value / $max) * 100, 1)) : 0;
    $text = htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8');
    $num = htmlspecialchars(number_format((float) $value), ENT_QUOTES, 'UTF-8');
    $bar = '<div class="cs-an-bar-row"><div class="cs-an-bar-label">' . $text . '</div>'
        . '<div class="cs-an-bar-track"><span style="width:' . $width . '%"></span></div>'
        . '<div class="cs-an-bar-val">' . $num . '</div></div>';
    if ($href !== '') {
        return '<a class="cs-an-bar-link" href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . $bar . '</a>';
    }
    return $bar;
};

$lineChart = function (array $rows) use ($csAnJson) {
    if ($csAnJson !== '') {
        return '<div class="cs-an-trend cs-an-empty">Loading chart...</div>';
    }
    if (empty($rows)) {
        return '<div class="cs-an-empty">No trend data in this range.</div>';
    }
    $w = 640;
    $h = 180;
    $pad = 24;
    $max = 1;
    foreach ($rows as $row) {
        $max = max($max, (int) $row['created'], (int) $row['resolved']);
    }
    $count = count($rows);
    $step = $count > 1 ? ($w - ($pad * 2)) / ($count - 1) : 0;
    $pointsCreated = array();
    $pointsResolved = array();
    foreach ($rows as $i => $row) {
        $x = $pad + ($i * $step);
        $yC = $h - $pad - (((int) $row['created'] / $max) * ($h - ($pad * 2)));
        $yR = $h - $pad - (((int) $row['resolved'] / $max) * ($h - ($pad * 2)));
        $pointsCreated[] = round($x, 1) . ',' . round($yC, 1);
        $pointsResolved[] = round($x, 1) . ',' . round($yR, 1);
    }
    $first = $rows[0]['bucket'];
    $last = $rows[$count - 1]['bucket'];
    return '<svg class="cs-an-line" viewBox="0 0 ' . $w . ' ' . $h . '" role="img" aria-label="Created versus resolved trend">'
        . '<polyline fill="none" stroke="var(--cs-brand)" stroke-width="2.4" points="' . implode(' ', $pointsCreated) . '"></polyline>'
        . '<polyline fill="none" stroke="#0f9f6e" stroke-width="2.4" points="' . implode(' ', $pointsResolved) . '"></polyline>'
        . '<text x="' . $pad . '" y="' . ($h - 6) . '" font-size="11" fill="var(--cs-text-muted)">' . htmlspecialchars((string) $first) . '</text>'
        . '<text x="' . ($w - 120) . '" y="' . ($h - 6) . '" font-size="11" fill="var(--cs-text-muted)">' . htmlspecialchars((string) $last) . '</text>'
        . '</svg>'
        . '<div class="cs-an-legend"><span class="dot created"></span> Created <span class="dot resolved"></span> Resolved</div>';
};

$kpi = function ($label, $value, $hint = '', $href = '') {
    $title = $hint !== '' ? ' title="' . htmlspecialchars($hint, ENT_QUOTES, 'UTF-8') . '"' : '';
    $inner = '<div class="cs-an-kpi-label">' . htmlspecialchars($label) . '</div>'
        . '<div class="cs-an-kpi-value">' . htmlspecialchars((string) $value) . '</div>';
    if ($href !== '') {
        return '<a class="cs-an-kpi"' . $title . ' href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '">' . $inner . '</a>';
    }
    return '<div class="cs-an-kpi"' . $title . '>' . $inner . '</div>';
};
?>
<style>
.cs-an-wrap{max-width:1280px}
.cs-an-head{display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:14px;flex-wrap:wrap}
.cs-an-title{margin:0;font-size:1.45rem;color:var(--cs-text)}
.cs-an-sub{color:var(--cs-text-muted);font-size:.92rem;margin-top:4px;max-width:760px;line-height:1.5}
.cs-an-actions{display:flex;gap:8px;flex-wrap:wrap}
.cs-an-btn{display:inline-block;padding:8px 12px;border-radius:10px;background:var(--cs-brand);color:#fff;text-decoration:none;font-size:.86rem;font-weight:600;border:0;cursor:pointer}
.cs-an-btn.ghost{background:var(--cs-brand-soft);color:var(--cs-brand-deep)}
.cs-an-tabs{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px}
.cs-an-tab{display:inline-block;padding:8px 12px;border-radius:999px;background:#dfe5ee;color:#334155;text-decoration:none;font-size:.86rem;font-weight:600}
.cs-an-tab.active{background:var(--cs-brand);color:#fff}
.cs-an-card{background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:16px;margin-bottom:14px}
.cs-an-card h2{margin:0 0 12px;font-size:1.05rem;color:var(--cs-text)}
.cs-an-note{color:var(--cs-text-muted);font-size:.86rem;line-height:1.5;margin:0 0 12px}
.cs-an-filters{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px}
.cs-an-filters label{display:block;font-size:.78rem;color:var(--cs-text-muted);margin-bottom:4px;font-weight:600}
.cs-an-filters select,.cs-an-filters input{width:100%;border:1px solid #dfe5ee;border-radius:10px;padding:8px 10px;background:var(--cs-surface)}
.cs-an-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:14px}
.cs-an-kpi{display:block;background:var(--cs-surface);border:1px solid #dfe5ee;border-radius:16px;padding:14px;text-decoration:none;color:inherit}
.cs-an-kpi-label{font-size:.78rem;color:var(--cs-text-muted);font-weight:600}
.cs-an-kpi-value{font-size:1.35rem;font-weight:700;color:var(--cs-text);margin-top:4px}
.cs-an-grid{display:grid;grid-template-columns:1.2fr .8fr;gap:14px}
@media (max-width:980px){.cs-an-grid{grid-template-columns:1fr}}
.cs-an-table{width:100%;border-collapse:collapse;font-size:.86rem}
.cs-an-table-wrap{overflow-x:auto;max-width:100%}
.cs-an-table th,.cs-an-table td{text-align:left;padding:8px 6px;border-bottom:1px solid #edf1f6}
.cs-an-table th{color:var(--cs-text-muted);font-size:.75rem;text-transform:uppercase;letter-spacing:.04em}
.cs-an-table a{color:var(--cs-brand-deep);text-decoration:none;font-weight:600}
.cs-an-empty{color:var(--cs-text-muted);padding:18px 0}
.cs-an-bar-row{display:grid;grid-template-columns:140px 1fr 48px;gap:8px;align-items:center;margin-bottom:8px}
.cs-an-bar-label{font-size:.8rem;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.cs-an-bar-track{height:8px;background:var(--cs-brand-soft);border-radius:99px;overflow:hidden}
.cs-an-bar-track span{display:block;height:100%;background:var(--cs-brand);border-radius:99px}
.cs-an-bar-val{font-size:.8rem;color:var(--cs-text);text-align:right}
.cs-an-bar-link{text-decoration:none;color:inherit}
.cs-an-line{width:100%;height:auto;display:block}
.cs-an-legend{display:flex;gap:14px;align-items:center;color:var(--cs-text-muted);font-size:.8rem;margin-top:8px}
.cs-an-legend .dot{width:10px;height:10px;border-radius:99px;display:inline-block;margin-right:4px}
.cs-an-legend .created{background:var(--cs-brand)}
.cs-an-legend .resolved{background:#0f9f6e}
.cs-an-flash{padding:10px 12px;border-radius:12px;margin-bottom:12px}
.cs-an-flash.ok{background:#ecfdf3;color:#166534}
.cs-an-flash.err{background:#fef2f2;color:#991b1b}
.cs-an-form-row{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin-bottom:12px}
.cs-an-check{display:flex;flex-wrap:wrap;gap:8px}
.cs-an-check label{display:flex;gap:6px;align-items:center;font-size:.84rem;color:#334155}
</style>

<div class="cs-an-wrap">
    <div class="cs-an-head">
        <div>
            <h1 class="cs-an-title">Analytics & Reports</h1>
            <p class="cs-an-sub">Management reporting from live tickets, SLA, CSAT, knowledge and automation data. Filters never replace your data scope. Refresh reloads current numbers; there is no realtime stream.</p>
        </div>
        <div class="cs-an-actions">
            <a class="cs-an-btn ghost" href="<?= esc($qs(array('tab' => $tab))) ?>">Refresh</a>
            <?php if ($canExport): ?>
                <a class="cs-an-btn" href="<?= esc($exportUrl()) ?>">Export CSV</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($success): ?><div class="cs-an-flash ok"><?= esc($success) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="cs-an-flash err"><?= esc($error) ?></div><?php endif; ?>

    <form class="cs-an-card" method="get" action="<?= esc(site_url('customer-support/analytics')) ?>">
        <input type="hidden" name="tab" value="<?= esc($tab) ?>">
        <div class="cs-an-filters">
            <div>
                <label for="anPreset">Date range</label>
                <select id="anPreset" name="preset" onchange="this.form.submit()">
                    <?php foreach ((isset($options['presets']) ? $options['presets'] : array()) as $key => $label): ?>
                        <option value="<?= esc($key) ?>" <?= (!empty($filters['preset']) && $filters['preset'] === $key) ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anFrom">From</label>
                <input id="anFrom" type="date" name="date_from" value="<?= esc(isset($filters['date_from']) ? $filters['date_from'] : '') ?>">
            </div>
            <div>
                <label for="anTo">To</label>
                <input id="anTo" type="date" name="date_to" value="<?= esc(isset($filters['date_to']) ? $filters['date_to'] : '') ?>">
            </div>
            <div>
                <label for="anProduct">Product</label>
                <select id="anProduct" name="product_id">
                    <option value="">All products</option>
                    <?php foreach ((isset($options['products']) ? $options['products'] : array()) as $product): ?>
                        <option value="<?= (int) $product['id'] ?>" <?= !empty($filters['product_id']) && (int) $filters['product_id'] === (int) $product['id'] ? 'selected' : '' ?>><?= esc(isset($product['product_name']) ? $product['product_name'] : '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anTeam">Team</label>
                <select id="anTeam" name="team_id">
                    <option value="">All teams</option>
                    <?php foreach ((isset($options['teams']) ? $options['teams'] : array()) as $team): ?>
                        <option value="<?= (int) $team['id'] ?>" <?= !empty($filters['team_id']) && (int) $filters['team_id'] === (int) $team['id'] ? 'selected' : '' ?>><?= esc(isset($team['name']) ? $team['name'] : '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anAgent">Agent</label>
                <select id="anAgent" name="assigned_person_id">
                    <option value="">All agents</option>
                    <?php foreach ((isset($options['agents']) ? $options['agents'] : array()) as $agent): ?>
                        <option value="<?= (int) $agent['id'] ?>" <?= !empty($filters['assigned_person_id']) && (int) $filters['assigned_person_id'] === (int) $agent['id'] ? 'selected' : '' ?>><?= esc(isset($agent['display_name']) ? $agent['display_name'] : '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anStatus">Status</label>
                <select id="anStatus" name="status">
                    <option value="">All statuses</option>
                    <?php foreach ((isset($options['statuses']) ? $options['statuses'] : array()) as $status): ?>
                        <option value="<?= esc($status) ?>" <?= !empty($filters['status']) && $filters['status'] === $status ? 'selected' : '' ?>><?= esc($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anPriority">Priority</label>
                <select id="anPriority" name="priority">
                    <option value="">All priorities</option>
                    <?php foreach ((isset($options['priorities']) ? $options['priorities'] : array()) as $priority): ?>
                        <option value="<?= esc($priority) ?>" <?= !empty($filters['priority']) && $filters['priority'] === $priority ? 'selected' : '' ?>><?= esc($priority) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anSource">Source</label>
                <select id="anSource" name="source">
                    <option value="">All sources</option>
                    <?php foreach ((isset($options['sources']) ? $options['sources'] : array()) as $source): ?>
                        <option value="<?= esc($source) ?>" <?= !empty($filters['source']) && $filters['source'] === $source ? 'selected' : '' ?>><?= esc($source) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anSourceModule">Source module</label>
                <select id="anSourceModule" name="source_module">
                    <option value="">All modules</option>
                    <?php foreach ((isset($options['source_modules']) ? $options['source_modules'] : array()) as $module): ?>
                        <option value="<?= esc($module) ?>" <?= !empty($filters['source_module']) && $filters['source_module'] === $module ? 'selected' : '' ?>><?= esc($module) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anCompany">Company</label>
                <select id="anCompany" name="customer_company_id">
                    <option value="">All companies</option>
                    <?php foreach ((isset($options['companies']) ? $options['companies'] : array()) as $company): ?>
                        <option value="<?= (int) $company['id'] ?>" <?= !empty($filters['customer_company_id']) && (int) $filters['customer_company_id'] === (int) $company['id'] ? 'selected' : '' ?>><?= esc(isset($company['name']) ? $company['name'] : '') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (!empty($modules['sla'])): ?>
            <div>
                <label for="anPolicy">SLA policy</label>
                <select id="anPolicy" name="sla_policy_id">
                    <option value="">All policies</option>
                    <?php foreach ((isset($options['sla_policies']) ? $options['sla_policies'] : array()) as $policy): ?>
                        <option value="<?= (int) $policy['id'] ?>" <?= !empty($filters['sla_policy_id']) && (int) $filters['sla_policy_id'] === (int) $policy['id'] ? 'selected' : '' ?>><?= esc(isset($policy['name']) ? $policy['name'] : ('Policy #' . $policy['id'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="anSlaState">SLA state</label>
                <select id="anSlaState" name="sla_state">
                    <option value="">All states</option>
                    <?php foreach ((isset($options['sla_states']) ? $options['sla_states'] : array()) as $state): ?>
                        <option value="<?= esc($state) ?>" <?= !empty($filters['sla_state']) && $filters['sla_state'] === $state ? 'selected' : '' ?>><?= esc($state) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>
        </div>
        <div style="margin-top:12px">
            <button class="cs-an-btn" type="submit">Apply filters</button>
        </div>
    </form>

    <div class="cs-an-tabs">
        <?php foreach ($tabs as $key): ?>
            <a class="cs-an-tab <?= $tab === $key ? 'active' : '' ?>" href="<?= esc($qs(array('tab' => $key))) ?>"><?= esc(isset($tabLabels[$key]) ? $tabLabels[$key] : $key) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if (!$ready): ?>
        <div class="cs-an-card"><p class="cs-an-empty">Ticket data is not available.</p></div>
    <?php elseif ($tab === 'overview'):
        $summary = isset($overview['summary']) ? $overview['summary'] : array();
        $slaBlock = isset($overview['sla']) ? $overview['sla'] : array();
        $csatBlock = isset($overview['csat']) ? $overview['csat'] : array();
        $compliance = isset($slaBlock['compliance']['compliance_percent']) ? $slaBlock['compliance']['compliance_percent'] : 0;
        $atRisk = isset($slaBlock['stateDistribution']['AT_RISK']) ? (int) $slaBlock['stateDistribution']['AT_RISK'] : 0;
        $breached = isset($slaBlock['stateDistribution']['BREACHED']) ? (int) $slaBlock['stateDistribution']['BREACHED'] : (isset($slaBlock['compliance']['breached']) ? (int) $slaBlock['compliance']['breached'] : 0);
        ?>
        <div class="cs-an-kpis">
            <?= $kpi('Total tickets', $n(isset($summary['created']) ? $summary['created'] : 0), $tip('created'), $drill()) ?>
            <?= $kpi('Backlog', $n(isset($summary['backlog']) ? $summary['backlog'] : 0), $tip('backlog'), $drill()) ?>
            <?= $kpi('Open', $n(isset($summary['open']) ? $summary['open'] : 0), $tip('open'), $drill(array('status' => 'Open'))) ?>
            <?= $kpi('Pending', $n(isset($summary['pending']) ? $summary['pending'] : 0), $tip('pending'), $drill(array('status' => 'Pending Customer'))) ?>
            <?= $kpi('Resolved', $n(isset($summary['resolved']) ? $summary['resolved'] : 0), $tip('resolved'), $drill(array('status' => 'Resolved'))) ?>
            <?= $kpi('Closed', $n(isset($summary['closed']) ? $summary['closed'] : 0), $tip('closed'), $drill(array('status' => 'Closed'))) ?>
            <?= $kpi('Unassigned', $n(isset($summary['unassigned']) ? $summary['unassigned'] : 0), $tip('unassigned')) ?>
            <?= $kpi('Avg first response', $fmtMin(isset($summary['average_first_response_minutes']) ? $summary['average_first_response_minutes'] : 0), $tip('first_response')) ?>
            <?= $kpi('Avg resolution', $fmtMin(isset($summary['average_resolution_minutes']) ? $summary['average_resolution_minutes'] : 0), $tip('resolution')) ?>
            <?php if (!empty($modules['sla']) || $csAnJson !== ''): ?>
                <?= $kpi('SLA compliance', $pct($compliance), $tip('sla_compliance')) ?>
                <?= $kpi('SLA at risk', $n($atRisk), 'Current tickets in AT_RISK state.') ?>
                <?= $kpi('SLA breached', $n($breached), 'Tickets with a stored SLA breach.') ?>
            <?php endif; ?>
            <?php if (!empty($modules['csat']) || $csAnJson !== ''): ?>
                <?= $kpi('CSAT', $pct(isset($csatBlock['csat_percent']) ? $csatBlock['csat_percent'] : 0), $tip('csat')) ?>
                <?= $kpi('Avg CSAT rating', isset($csatBlock['average_rating']) ? number_format((float) $csatBlock['average_rating'], 2) : '—') ?>
                <?= $kpi('CSAT response rate', $pct(isset($csatBlock['response_rate']) ? $csatBlock['response_rate'] : 0)) ?>
            <?php endif; ?>
            <?= $kpi('Agent workload', $n(isset($overview['agent_workload']) ? $overview['agent_workload'] : 0), $tip('agent_history')) ?>
        </div>
        <div class="cs-an-grid">
            <div class="cs-an-card">
                <h2>Created vs resolved</h2>
                <?= $lineChart(isset($overview['trend']) ? $overview['trend'] : array()) ?>
            </div>
            <div class="cs-an-card">
                <h2>Status distribution</h2>
                <?php $max = $maxVal(isset($overview['status']) ? $overview['status'] : array(), 'total');
                foreach ((isset($overview['status']) ? $overview['status'] : array()) as $row) {
                    echo $barRow($row['label'], (int) $row['total'], $max, $drill(array('status' => $row['label'])));
                } ?>
            </div>
        </div>
        <div class="cs-an-grid">
            <div class="cs-an-card">
                <h2>Ticket source</h2>
                <?php $max = $maxVal(isset($overview['source']) ? $overview['source'] : array(), 'total');
                foreach ((isset($overview['source']) ? $overview['source'] : array()) as $row) {
                    echo $barRow($row['label'], (int) $row['total'], $max, $drill(array('source' => $row['label'])));
                } ?>
            </div>
            <div class="cs-an-card">
                <h2>Top products</h2>
                <table class="cs-an-table">
                    <thead><tr><th>Product</th><th>Tickets</th><th>Open</th></tr></thead>
                    <tbody>
                    <?php foreach ((isset($overview['products']) ? $overview['products'] : array()) as $row): ?>
                        <tr>
                            <td><a href="<?= esc($drill(array('product' => $row['group_label']))) ?>"><?= esc($row['group_label']) ?></a></td>
                            <td><?= $n($row['ticket_count']) ?></td>
                            <td><?= $n($row['open_count']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="cs-an-card">
            <h2>Top companies</h2>
            <table class="cs-an-table">
                <thead><tr><th>Company</th><th>Tickets</th><th>Open</th><th>Resolved</th></tr></thead>
                <tbody>
                <?php foreach ((isset($overview['companies']) ? $overview['companies'] : array()) as $row): ?>
                    <tr>
                        <td><?= esc($row['group_label']) ?></td>
                        <td><?= $n($row['ticket_count']) ?></td>
                        <td><?= $n($row['open_count']) ?></td>
                        <td><?= $n($row['resolved_count']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'tickets'):
        $summary = isset($tickets['summary']) ? $tickets['summary'] : array(); ?>
        <div class="cs-an-kpis">
            <?= $kpi('Created', $n(isset($summary['created']) ? $summary['created'] : 0), $tip('created')) ?>
            <?= $kpi('Resolved', $n(isset($summary['resolved']) ? $summary['resolved'] : 0), $tip('resolved')) ?>
            <?= $kpi('Closed', $n(isset($summary['closed']) ? $summary['closed'] : 0), $tip('closed')) ?>
            <?= $kpi('Open', $n(isset($summary['open']) ? $summary['open'] : 0), $tip('open')) ?>
            <?= $kpi('Pending', $n(isset($summary['pending']) ? $summary['pending'] : 0), $tip('pending')) ?>
            <?= $kpi('Unassigned', $n(isset($summary['unassigned']) ? $summary['unassigned'] : 0), $tip('unassigned')) ?>
            <?= $kpi('Backlog', $n(isset($summary['backlog']) ? $summary['backlog'] : 0), $tip('backlog')) ?>
            <?= $kpi('Reopened', $n(isset($summary['reopened']) ? $summary['reopened'] : 0), $tip('reopen')) ?>
            <?= $kpi('Reopen rate', $pct(isset($tickets['reopen_rate']) ? $tickets['reopen_rate'] : 0), $tip('reopen')) ?>
            <?= $kpi('Reassignments', $n(isset($summary['reassigned']) ? $summary['reassigned'] : 0)) ?>
            <?= $kpi('Avg ticket age', $fmtHours(isset($summary['average_age_hours']) ? $summary['average_age_hours'] : 0), $tip('backlog_age')) ?>
        </div>
        <div class="cs-an-card">
            <h2>Created vs resolved</h2>
            <?= $lineChart(isset($tickets['trend']) ? $tickets['trend'] : array()) ?>
        </div>
        <div class="cs-an-card">
            <h2>Backlog aging (calendar time)</h2>
            <p class="cs-an-note"><?= esc(isset($tickets['aging_note']) ? $tickets['aging_note'] : '') ?></p>
            <?php $aging = isset($tickets['aging']) ? $tickets['aging'] : array();
            $maxAge = max(1, (int) max($aging ?: array(1)));
            foreach ($aging as $bucket => $count) {
                echo $barRow($bucket, (int) $count, $maxAge);
            } ?>
        </div>
        <?php foreach (array('by_status' => 'Status', 'by_priority' => 'Priority', 'by_source' => 'Source', 'by_source_module' => 'Source module', 'by_product' => 'Product', 'by_category' => 'Category', 'by_company' => 'Company', 'by_team' => 'Team', 'by_agent' => 'Agent') as $key => $label): ?>
            <div class="cs-an-card">
                <h2>Volume by <?= esc($label) ?></h2>
                <table class="cs-an-table" data-an-key="<?= esc($key) ?>"><thead><tr><th><?= esc($label) ?></th><th>Tickets</th></tr></thead><tbody>
                <?php foreach ((isset($tickets[$key]) ? $tickets[$key] : array()) as $row):
                    $extra = array();
                    if ($key === 'by_status') { $extra['status'] = $row['label']; }
                    if ($key === 'by_priority') { $extra['priority'] = $row['label']; }
                    if ($key === 'by_source') { $extra['source'] = $row['label']; }
                    if ($key === 'by_source_module') { $extra['source_module'] = $row['label']; }
                    if ($key === 'by_product') { $extra['product'] = $row['label']; }
                    if ($key === 'by_team') { $extra['team'] = $row['label']; }
                    if ($key === 'by_agent') { $extra['agent'] = $row['label']; }
                    ?>
                    <tr>
                        <td><?= !empty($extra) ? '<a href="' . esc($drill($extra)) . '">' . esc($row['label']) . '</a>' : esc($row['label']) ?></td>
                        <td><?= $n($row['total']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endforeach; ?>

    <?php elseif ($tab === 'agents'): ?>
        <p class="cs-an-note"><?= esc(isset($agents['attribution_note']) ? $agents['attribution_note'] : '') ?></p>
        <div class="cs-an-kpis">
            <?= $kpi('Reassignments', $n(isset($agents['reassigned']) ? $agents['reassigned'] : 0)) ?>
            <?= $kpi('Reopened tickets', $n(isset($agents['reopened']) ? $agents['reopened'] : 0), $tip('reopen')) ?>
        </div>
        <div class="cs-an-card">
            <h2>Agent performance</h2>
            <table class="cs-an-table">
                <thead><tr><th>Agent</th><th>Assigned</th><th>Resolved</th><th>Open workload</th><th>Avg first response</th><th>Avg resolution</th><th>SLA %</th><th>SLA breached</th><?php if (!empty($modules['csat'])): ?><th>CSAT %</th><th>Avg CSAT</th><th>Rated</th><?php endif; ?></tr></thead>
                <tbody data-an-bind="agents">
                <?php foreach ((isset($agents['rows']) ? $agents['rows'] : array()) as $row): ?>
                    <tr>
                        <td><a href="<?= esc($drill(array('agent' => $row['group_label']))) ?>"><?= esc($row['group_label']) ?></a></td>
                        <td><?= $n($row['assigned_tickets']) ?></td>
                        <td><?= $n($row['resolved_tickets']) ?></td>
                        <td><?= $n($row['open_workload']) ?></td>
                        <td><?= esc($fmtMin($row['avg_first_response'])) ?></td>
                        <td><?= esc($fmtMin($row['avg_resolution'])) ?></td>
                        <td><?= $pct($row['sla_compliance']) ?></td>
                        <td><?= $n($row['sla_breached']) ?></td>
                        <?php if (!empty($modules['csat'])): ?>
                            <td><?= $row['csat_percent'] === null ? '—' : $pct($row['csat_percent']) ?></td>
                            <td><?= $row['csat_average'] === null ? '—' : number_format((float) $row['csat_average'], 2) ?></td>
                            <td><?= $n($row['csat_responses']) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'teams'): ?>
        <div class="cs-an-card">
            <h2>Created vs resolved</h2>
            <?= $lineChart(isset($teams['trend']) ? $teams['trend'] : array()) ?>
        </div>
        <div class="cs-an-card">
            <h2>Team performance</h2>
            <table class="cs-an-table">
                <thead><tr><th>Team</th><th>Incoming</th><th>Resolved</th><th>Backlog</th><th>Unassigned</th><th>Avg first response</th><th>Avg resolution</th><th>SLA %</th><th>SLA breached</th><?php if (!empty($modules['csat'])): ?><th>CSAT %</th><th>Response rate</th><?php endif; ?></tr></thead>
                <tbody data-an-bind="teams">
                <?php foreach ((isset($teams['rows']) ? $teams['rows'] : array()) as $row): ?>
                    <tr>
                        <td><a href="<?= esc($drill(array('team' => $row['group_label']))) ?>"><?= esc($row['group_label']) ?></a></td>
                        <td><?= $n($row['incoming']) ?></td>
                        <td><?= $n($row['resolved']) ?></td>
                        <td><?= $n($row['backlog']) ?></td>
                        <td><?= $n($row['unassigned']) ?></td>
                        <td><?= esc($fmtMin($row['avg_first_response'])) ?></td>
                        <td><?= esc($fmtMin($row['avg_resolution'])) ?></td>
                        <td><?= $pct($row['sla_compliance']) ?></td>
                        <td><?= $n($row['sla_breached']) ?></td>
                        <?php if (!empty($modules['csat'])): ?>
                            <td><?= $row['csat_percent'] === null ? '—' : $pct($row['csat_percent']) ?></td>
                            <td><?= $row['csat_response_rate'] === null ? '—' : $pct($row['csat_response_rate']) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'channels'): ?>
        <p class="cs-an-note"><?= esc(isset($channels['note']) ? $channels['note'] : '') ?></p>
        <div class="cs-an-card">
            <h2>Channel performance</h2>
            <table class="cs-an-table">
                <thead><tr><th>Source</th><th>Tickets</th><th>Avg first response</th><th>Avg resolution</th><th>SLA %</th><th>SLA breached</th><?php if (!empty($modules['csat'])): ?><th>CSAT %</th><?php endif; ?></tr></thead>
                <tbody data-an-bind="channels">
                <?php foreach ((isset($channels['rows']) ? $channels['rows'] : array()) as $row): ?>
                    <tr>
                        <td><a href="<?= esc($drill(array('source' => $row['source']))) ?>"><?= esc($row['source']) ?></a></td>
                        <td><?= $n($row['ticket_count']) ?></td>
                        <td><?= esc($fmtMin($row['avg_first_response'])) ?></td>
                        <td><?= esc($fmtMin($row['avg_resolution'])) ?></td>
                        <td><?= $pct($row['sla_compliance']) ?></td>
                        <td><?= $n($row['sla_breached']) ?></td>
                        <?php if (!empty($modules['csat'])): ?>
                            <td><?= $row['csat_percent'] === null ? '—' : $pct($row['csat_percent']) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'sla'):
        $fr = isset($sla['firstResponse']) ? $sla['firstResponse'] : array();
        $nr = isset($sla['nextResponse']) ? $sla['nextResponse'] : array();
        $res = isset($sla['resolution']) ? $sla['resolution'] : array();
        $states = isset($sla['stateDistribution']) ? $sla['stateDistribution'] : array();
        ?>
        <p class="cs-an-note"><?= esc(isset($sla['time_note']) ? $sla['time_note'] : '') ?></p>
        <div class="cs-an-kpis">
            <?= $kpi('First response applicable', $n(isset($fr['count']) ? $fr['count'] : 0)) ?>
            <?= $kpi('First response met', $n(isset($fr['met']) ? $fr['met'] : 0)) ?>
            <?= $kpi('First response breached', $n(isset($fr['breached']) ? $fr['breached'] : 0)) ?>
            <?= $kpi('First response %', $pct(isset($fr['met_percent']) ? $fr['met_percent'] : 0)) ?>
            <?= $kpi('Avg first response', $fmtMin(isset($fr['average_minutes']) ? $fr['average_minutes'] : 0)) ?>
            <?= $kpi('Next response applicable', $n(isset($nr['count']) ? $nr['count'] : 0)) ?>
            <?= $kpi('Next response met', $n(isset($nr['met']) ? $nr['met'] : 0)) ?>
            <?= $kpi('Next response breached', $n(isset($nr['breached']) ? $nr['breached'] : 0)) ?>
            <?= $kpi('Next response %', $pct(isset($nr['met_percent']) ? $nr['met_percent'] : 0)) ?>
            <?= $kpi('Avg next response', $fmtMin(isset($nr['average_minutes']) ? $nr['average_minutes'] : 0)) ?>
            <?= $kpi('Resolution applicable', $n(isset($res['count']) ? $res['count'] : 0)) ?>
            <?= $kpi('Resolution met', $n(isset($res['met']) ? $res['met'] : 0)) ?>
            <?= $kpi('Resolution breached', $n(isset($res['breached']) ? $res['breached'] : 0)) ?>
            <?= $kpi('Resolution %', $pct(isset($res['met_percent']) ? $res['met_percent'] : 0)) ?>
            <?= $kpi('Avg resolution', $fmtMin(isset($res['average_minutes']) ? $res['average_minutes'] : 0)) ?>
            <?= $kpi('On track', $n(isset($states['ON_TRACK']) ? $states['ON_TRACK'] : 0)) ?>
            <?= $kpi('At risk', $n(isset($states['AT_RISK']) ? $states['AT_RISK'] : 0)) ?>
            <?= $kpi('Breached', $n(isset($states['BREACHED']) ? $states['BREACHED'] : 0)) ?>
            <?= $kpi('Paused', $n(isset($states['PAUSED']) ? $states['PAUSED'] : 0)) ?>
            <?= $kpi('Completed', $n(isset($states['COMPLETED']) ? $states['COMPLETED'] : 0)) ?>
        </div>
        <?php foreach (array('by_policy' => 'Policy', 'by_priority' => 'Priority', 'by_product' => 'Product', 'by_team' => 'Team', 'by_agent' => 'Agent', 'by_company' => 'Company') as $key => $label): ?>
            <div class="cs-an-card">
                <h2>SLA by <?= esc($label) ?></h2>
                <table class="cs-an-table" data-an-bind="sla-<?= esc($key) ?>"><thead><tr><th><?= esc($label) ?></th><th>Evaluated</th><th>Met</th><th>Breached</th><th>Compliance</th><th>Avg first</th><th>Avg next</th><th>Avg resolution</th></tr></thead><tbody>
                <?php foreach ((isset($sla[$key]) ? $sla[$key] : array()) as $row): ?>
                    <tr>
                        <td><?= esc($row['group_label']) ?></td>
                        <td><?= $n($row['evaluated']) ?></td>
                        <td><?= $n($row['met']) ?></td>
                        <td><?= $n($row['breached']) ?></td>
                        <td><?= $pct($row['compliance']) ?></td>
                        <td><?= esc($fmtMin($row['avg_first_response'])) ?></td>
                        <td><?= esc($fmtMin($row['avg_next_response'])) ?></td>
                        <td><?= esc($fmtMin($row['avg_resolution'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endforeach; ?>

    <?php elseif ($tab === 'csat'):
        $ov = isset($csat['overview']) ? $csat['overview'] : array(); ?>
        <p class="cs-an-note">CSAT uses submitted ratings only. Unrated surveys are excluded from CSAT % and are not treated as negative feedback. Knowledge Base helpful votes are a separate metric.</p>
        <div class="cs-an-kpis">
            <?= $kpi('CSAT', $pct(isset($ov['csat_percent']) ? $ov['csat_percent'] : 0), $tip('csat')) ?>
            <?= $kpi('Average rating', isset($ov['average_rating']) ? number_format((float) $ov['average_rating'], 2) : '—') ?>
            <?= $kpi('Response rate', $pct(isset($ov['response_rate']) ? $ov['response_rate'] : 0)) ?>
            <?= $kpi('Rated responses', $n(isset($ov['rated_count']) ? $ov['rated_count'] : 0)) ?>
            <?= $kpi('Happy', $n(isset($ov['happy_count']) ? $ov['happy_count'] : 0)) ?>
            <?= $kpi('Neutral', $n(isset($ov['neutral_count']) ? $ov['neutral_count'] : 0)) ?>
            <?= $kpi('Unhappy', $n(isset($ov['unhappy_count']) ? $ov['unhappy_count'] : 0)) ?>
        </div>
        <div class="cs-an-card">
            <h2>Rating distribution</h2>
            <?php
            $dist = isset($csat['distribution']) ? $csat['distribution'] : array();
            $maxDist = 1;
            foreach ($dist as $count) {
                if ((int) $count > $maxDist) {
                    $maxDist = (int) $count;
                }
            }
            for ($star = 5; $star >= 1; $star--) {
                $count = isset($dist[$star]) ? (int) $dist[$star] : 0;
                echo $barRow($star . ' star', $count, $maxDist);
            }
            ?>
        </div>
        <?php foreach (array('by_agent' => 'Agent', 'by_team' => 'Team', 'by_product' => 'Product', 'by_company' => 'Company') as $key => $label): ?>
            <div class="cs-an-card">
                <h2>CSAT by <?= esc($label) ?></h2>
                <table class="cs-an-table" data-an-bind="csat-<?= esc($key) ?>"><thead><tr><th><?= esc($label) ?></th><th>Responses</th><th>Average</th><th>CSAT %</th><th>Happy</th><th>Neutral</th><th>Unhappy</th></tr></thead><tbody>
                <?php foreach ((isset($csat[$key]) ? $csat[$key] : array()) as $row): ?>
                    <tr>
                        <td><?= esc($row['group_label']) ?></td>
                        <td><?= $n($row['response_count']) ?></td>
                        <td><?= number_format((float) $row['average_rating'], 2) ?></td>
                        <td><?= $pct($row['csat_percent']) ?></td>
                        <td><?= $n($row['happy_count']) ?></td>
                        <td><?= $n($row['neutral_count']) ?></td>
                        <td><?= $n($row['unhappy_count']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table>
            </div>
        <?php endforeach; ?>

    <?php elseif ($tab === 'customers'): ?>
        <div class="cs-an-card">
            <h2>Created vs resolved</h2>
            <?= $lineChart(isset($customers['trend']) ? $customers['trend'] : array()) ?>
        </div>
        <div class="cs-an-card">
            <h2>Customer companies</h2>
            <table class="cs-an-table">
                <thead><tr><th>Company</th><th>Tickets</th><th>Open</th><th>Resolved</th><th>Avg resolution</th><th>SLA breached</th><?php if (!empty($modules['csat'])): ?><th>CSAT %</th><?php endif; ?></tr></thead>
                <tbody data-an-bind="customers">
                <?php foreach ((isset($customers['rows']) ? $customers['rows'] : array()) as $row): ?>
                    <tr>
                        <td><?= esc($row['group_label']) ?></td>
                        <td><?= $n($row['ticket_count']) ?></td>
                        <td><?= $n($row['open_count']) ?></td>
                        <td><?= $n($row['resolved_count']) ?></td>
                        <td><?= esc($fmtMin($row['avg_resolution'])) ?></td>
                        <td><?= $n($row['sla_breached']) ?></td>
                        <?php if (!empty($modules['csat'])): ?><td><?= $row['csat_percent'] === null ? '—' : $pct($row['csat_percent']) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="cs-an-card">
            <h2>Repeat issues</h2>
            <p class="cs-an-note"><?= esc(isset($customers['repeat_note']) ? $customers['repeat_note'] : '') ?></p>
            <table class="cs-an-table" data-an-bind="repeat"><thead><tr><th>Company</th><th>Product</th><th>Category</th><th>Tickets</th></tr></thead><tbody>
            <?php foreach ((isset($customers['repeat_issues']) ? $customers['repeat_issues'] : array()) as $row): ?>
                <tr>
                    <td><?= esc($row['company_name']) ?></td>
                    <td><?= esc($row['product_name']) ?></td>
                    <td><?= esc($row['category_name']) ?></td>
                    <td><?= $n($row['ticket_count']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>

    <?php elseif ($tab === 'products'): ?>
        <div class="cs-an-card">
            <h2>Products</h2>
            <table class="cs-an-table">
                <thead><tr><th>Product</th><th>Volume</th><th>Open</th><th>Resolved</th><th>Backlog</th><th>Avg response</th><th>Avg resolution</th><th>SLA %</th><th>Breaches</th><?php if (!empty($modules['csat'])): ?><th>CSAT %</th><?php endif; ?></tr></thead>
                <tbody data-an-bind="products">
                <?php foreach ((isset($products['rows']) ? $products['rows'] : array()) as $row): ?>
                    <tr>
                        <td><a href="<?= esc($drill(array('product' => $row['group_label']))) ?>"><?= esc($row['group_label']) ?></a></td>
                        <td><?= $n($row['ticket_count']) ?></td>
                        <td><?= $n($row['open_count']) ?></td>
                        <td><?= $n($row['resolved_count']) ?></td>
                        <td><?= $n($row['backlog']) ?></td>
                        <td><?= esc($fmtMin($row['avg_first_response'])) ?></td>
                        <td><?= esc($fmtMin($row['avg_resolution'])) ?></td>
                        <td><?= $pct($row['sla_compliance']) ?></td>
                        <td><?= $n($row['sla_breached']) ?></td>
                        <?php if (!empty($modules['csat'])): ?><td><?= $row['csat_percent'] === null ? '—' : $pct($row['csat_percent']) ?></td><?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="cs-an-card">
            <h2>Categories</h2>
            <table class="cs-an-table" data-an-bind="categories"><thead><tr><th>Category</th><th>Subcategory</th><th>Tickets</th><th>Open</th><th>Resolved</th><th>Avg resolution</th></tr></thead><tbody>
            <?php foreach ((isset($products['categories']) ? $products['categories'] : array()) as $row): ?>
                <tr>
                    <td><?= esc($row['category_name']) ?></td>
                    <td><?= esc($row['subcategory_name']) ?></td>
                    <td><?= $n($row['ticket_count']) ?></td>
                    <td><?= $n($row['open_count']) ?></td>
                    <td><?= $n($row['resolved_count']) ?></td>
                    <td><?= esc($fmtMin($row['avg_resolution'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>

    <?php elseif ($tab === 'knowledge'):
        $kb = isset($knowledge['overview']) ? $knowledge['overview'] : array();
        $helpful = isset($kb['helpful_votes']) ? (int) $kb['helpful_votes'] : 0;
        $notHelpful = isset($kb['not_helpful_votes']) ? (int) $kb['not_helpful_votes'] : 0;
        $votes = $helpful + $notHelpful;
        ?>
        <p class="cs-an-note"><?= esc($tip('kb_deflection')) ?> Knowledge helpful % is not CSAT.</p>
        <div class="cs-an-kpis">
            <?= $kpi('Published articles', $n(isset($kb['published']) ? $kb['published'] : 0)) ?>
            <?= $kpi('Article views', $n(isset($kb['total_views']) ? $kb['total_views'] : 0)) ?>
            <?= $kpi('Helpful %', $pct(isset($kb['helpful_percent']) ? $kb['helpful_percent'] : ($votes > 0 ? ($helpful / $votes) * 100 : 0))) ?>
            <?= $kpi('Not helpful %', $pct($votes > 0 ? ($notHelpful / $votes) * 100 : 0)) ?>
            <?= $kpi('Search volume', $n(isset($kb['searches']) ? $kb['searches'] : 0)) ?>
            <?= $kpi('Zero-result searches', $n(isset($kb['zero_result_searches']) ? $kb['zero_result_searches'] : 0)) ?>
            <?= $kpi('Article-assisted tickets', $n(isset($kb['agent_usage']) ? $kb['agent_usage'] : 0), 'Recorded agent article insertions on tickets. This is not a deflected-ticket count.') ?>
        </div>
        <div class="cs-an-card">
            <h2>Top articles</h2>
            <table class="cs-an-table" data-an-bind="kb-articles"><thead><tr><th>Article</th><th>Views</th></tr></thead><tbody>
            <?php foreach ((isset($knowledge['top_articles']) ? $knowledge['top_articles'] : array()) as $row): ?>
                <tr>
                    <td><?= esc(isset($row['title']) ? $row['title'] : (isset($row['article_title']) ? $row['article_title'] : '')) ?></td>
                    <td><?= $n(isset($row['view_count']) ? $row['view_count'] : (isset($row['views']) ? $row['views'] : 0)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="cs-an-card">
            <h2>Top search terms</h2>
            <table class="cs-an-table" data-an-bind="kb-searches"><thead><tr><th>Term</th><th>Searches</th></tr></thead><tbody>
            <?php foreach ((isset($knowledge['top_searches']) ? $knowledge['top_searches'] : array()) as $row): ?>
                <tr>
                    <td><?= esc(isset($row['query_text']) ? $row['query_text'] : (isset($row['term']) ? $row['term'] : '')) ?></td>
                    <td><?= $n(isset($row['search_count']) ? $row['search_count'] : (isset($row['total']) ? $row['total'] : 0)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="cs-an-card">
            <h2>Zero-result searches</h2>
            <table class="cs-an-table" data-an-bind="kb-zero"><thead><tr><th>Term</th><th>Count</th></tr></thead><tbody>
            <?php foreach ((isset($knowledge['zero_results']) ? $knowledge['zero_results'] : array()) as $row): ?>
                <tr>
                    <td><?= esc(isset($row['query_text']) ? $row['query_text'] : (isset($row['term']) ? $row['term'] : '')) ?></td>
                    <td><?= $n(isset($row['search_count']) ? $row['search_count'] : (isset($row['total']) ? $row['total'] : 0)) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>

    <?php elseif ($tab === 'automation'):
        $sum = isset($automation['summary']) ? $automation['summary'] : array(); ?>
        <div class="cs-an-kpis">
            <?= $kpi('Rules triggered', $n(isset($sum['triggered']) ? $sum['triggered'] : 0)) ?>
            <?= $kpi('Completed', $n(isset($sum['completed']) ? $sum['completed'] : 0)) ?>
            <?= $kpi('Failed', $n(isset($sum['failed']) ? $sum['failed'] : 0)) ?>
            <?= $kpi('Partially completed', $n(isset($sum['partial']) ? $sum['partial'] : 0)) ?>
            <?= $kpi('Skipped', $n(isset($sum['skipped']) ? $sum['skipped'] : 0)) ?>
        </div>
        <div class="cs-an-card">
            <h2>Top triggered rules</h2>
            <table class="cs-an-table" data-an-bind="auto-rules"><thead><tr><th>Rule</th><th>Event</th><th>Runs</th><th>Failed</th></tr></thead><tbody>
            <?php foreach ((isset($sum['top_rules']) ? $sum['top_rules'] : array()) as $row): ?>
                <tr>
                    <td><?= esc($row['rule_name']) ?></td>
                    <td><?= esc($row['event_key']) ?></td>
                    <td><?= $n($row['total']) ?></td>
                    <td><?= $n($row['failed']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="cs-an-card">
            <h2>Runs by event</h2>
            <table class="cs-an-table" data-an-bind="auto-events"><thead><tr><th>Event</th><th>Runs</th></tr></thead><tbody>
            <?php foreach ((isset($sum['by_event']) ? $sum['by_event'] : array()) as $row): ?>
                <tr><td><?= esc($row['event_key']) ?></td><td><?= $n($row['total']) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="cs-an-card">
            <h2>Failure reasons</h2>
            <table class="cs-an-table" data-an-bind="auto-failures"><thead><tr><th>Reason</th><th>Count</th></tr></thead><tbody>
            <?php foreach ((isset($sum['failures']) ? $sum['failures'] : array()) as $row): ?>
                <tr><td><?= esc($row['error_message']) ?></td><td><?= $n($row['total']) ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <div class="cs-an-card">
            <h2>Macro usage</h2>
            <p class="cs-an-note"><?= esc(isset($automation['macro_note']) ? $automation['macro_note'] : '') ?></p>
            <table class="cs-an-table" data-an-bind="auto-macros"><thead><tr><th>Macro</th><th>Uses</th><th>Agents</th><th>Tickets</th><th>Last used</th></tr></thead><tbody>
            <?php foreach ((isset($automation['macros']) ? $automation['macros'] : array()) as $row): ?>
                <tr>
                    <td><?= esc($row['macro_name']) ?></td>
                    <td><?= $n($row['usage_count']) ?></td>
                    <td><?= $n($row['agent_count']) ?></td>
                    <td><?= $n($row['ticket_count']) ?></td>
                    <td><?= esc($row['last_used_at']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>

    <?php elseif ($tab === 'custom'):
        $datasets = isset($custom['datasets']) ? $custom['datasets'] : array();
        $saved = isset($custom['saved']) ? $custom['saved'] : array();
        $selected = isset($custom['selected']) ? $custom['selected'] : null;
        $result = isset($custom['result']) ? $custom['result'] : array();
        $selectedDataset = $selected ? $selected['dataset'] : (isset($result['dataset']) ? $result['dataset'] : 'tickets');
        $selectedDef = array();
        if ($selected) {
            $decoded = json_decode((string) $selected['definition_json'], true);
            if (is_array($decoded)) {
                $selectedDef = $decoded;
            }
        }
        ?>
        <div class="cs-an-card">
            <h2>Saved reports</h2>
            <p class="cs-an-note">Opening a shared report still applies your own data scope. Definitions never contain SQL.</p>
            <table class="cs-an-table" data-an-bind="saved-reports"><thead><tr><th>Name</th><th>Dataset</th><th>Visibility</th><th></th></tr></thead><tbody>
            <?php foreach ($saved as $row): ?>
                <tr>
                    <td><a href="<?= esc($qs(array('tab' => 'custom', 'report_id' => $row['id']))) ?>"><?= esc($row['name']) ?></a></td>
                    <td><?= esc($row['dataset']) ?></td>
                    <td><?= esc($row['visibility']) ?></td>
                    <td>
                        <form method="post" action="<?= esc(site_url('customer-support/analytics/reports/' . (int) $row['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this saved report?');" style="display:inline">
                            <?= csrf_field() ?>
                            <button class="cs-an-btn ghost" type="submit">Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody></table>
        </div>
        <?php if ($canCustom): ?>
        <form class="cs-an-card" method="post" action="<?= esc(site_url('customer-support/analytics/reports/save')) ?>" id="anCustomForm">
            <?= csrf_field() ?>
            <h2><?= $selected ? 'Update report' : 'Custom report' ?></h2>
            <p class="cs-an-note">Name the report, choose a dataset, pick metrics and grouping, then preview or save. Date range and filters above are applied. Definitions never accept SQL. Shared reports still use the viewer’s data scope.</p>
            <?php if ($selected): ?><input type="hidden" name="id" value="<?= (int) $selected['id'] ?>"><?php endif; ?>
            <?php
            $persistKeys = array(
                'preset', 'date_from', 'date_to', 'product_id', 'team_id', 'assigned_person_id',
                'customer_id', 'customer_company_id', 'priority', 'status', 'source', 'category',
                'subcategory', 'sla_policy_id', 'sla_state', 'rating', 'classification'
            );
            foreach ($persistKeys as $persistKey) {
                if (isset($filters[$persistKey]) && $filters[$persistKey] !== '' && $filters[$persistKey] !== null && !is_array($filters[$persistKey])) {
                    echo '<input type="hidden" name="' . esc($persistKey, 'attr') . '" value="' . esc((string) $filters[$persistKey], 'attr') . '">';
                }
            }
            ?>
            <div class="cs-an-form-row">
                <div>
                    <label>Name</label>
                    <input type="text" name="name" required maxlength="190" value="<?= esc($selected ? $selected['name'] : '') ?>">
                </div>
                <div>
                    <label>Dataset</label>
                    <select name="dataset" id="anDataset">
                        <?php foreach ($datasets as $key => $meta): ?>
                            <option value="<?= esc($key) ?>" <?= $selectedDataset === $key ? 'selected' : '' ?>><?= esc($meta['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Group by</label>
                    <select name="group_by" id="anGroupBy">
                        <?php
                        $dim = isset($datasets[$selectedDataset]['dimensions']) ? $datasets[$selectedDataset]['dimensions'] : array();
                        $currentGroup = isset($selectedDef['group_by']) ? $selectedDef['group_by'] : (isset($result['group_by']) ? $result['group_by'] : '');
                        foreach ($dim as $key => $label): ?>
                            <option value="<?= esc($key) ?>" <?= $currentGroup === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Visibility</label>
                    <select name="visibility">
                        <?php foreach (array('PRIVATE' => 'Private', 'TEAM' => 'Team', 'SHARED' => 'Shared') as $key => $label): ?>
                            <option value="<?= esc($key) ?>" <?= $selected && $selected['visibility'] === $key ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="cs-an-check" id="anMetrics">
                <?php
                $mets = isset($datasets[$selectedDataset]['metrics']) ? $datasets[$selectedDataset]['metrics'] : array();
                $currentMetrics = isset($selectedDef['metrics']) ? $selectedDef['metrics'] : (isset($result['metrics']) ? $result['metrics'] : array());
                foreach ($mets as $key => $label): ?>
                    <label><input type="checkbox" name="metrics[]" value="<?= esc($key) ?>" <?= in_array($key, $currentMetrics, true) ? 'checked' : '' ?>> <?= esc($label) ?></label>
                <?php endforeach; ?>
            </div>
            <div style="margin-top:12px">
                <button class="cs-an-btn ghost" type="button" id="anPreviewBtn">Preview</button>
                <button class="cs-an-btn" type="submit">Save report</button>
            </div>
        </form>
        <script>
        (function () {
            var datasets = <?= json_encode($datasets) ?>;
            var datasetEl = document.getElementById('anDataset');
            var groupEl = document.getElementById('anGroupBy');
            var metricsEl = document.getElementById('anMetrics');
            var previewBtn = document.getElementById('anPreviewBtn');
            if (!datasetEl || !groupEl || !metricsEl) return;
            datasetEl.addEventListener('change', function () {
                var meta = datasets[datasetEl.value] || {dimensions: {}, metrics: {}};
                groupEl.innerHTML = '';
                Object.keys(meta.dimensions || {}).forEach(function (key) {
                    var opt = document.createElement('option');
                    opt.value = key;
                    opt.textContent = meta.dimensions[key];
                    groupEl.appendChild(opt);
                });
                metricsEl.innerHTML = '';
                Object.keys(meta.metrics || {}).forEach(function (key) {
                    var label = document.createElement('label');
                    var input = document.createElement('input');
                    input.type = 'checkbox';
                    input.name = 'metrics[]';
                    input.value = key;
                    label.appendChild(input);
                    label.appendChild(document.createTextNode(' ' + meta.metrics[key]));
                    metricsEl.appendChild(label);
                });
            });
            if (previewBtn) {
                previewBtn.addEventListener('click', function () {
                    var params = new URLSearchParams(window.location.search);
                    params.set('tab', 'custom');
                    params.set('dataset', datasetEl.value);
                    params.set('group_by', groupEl.value);
                    params.delete('metrics[]');
                    params.delete('metrics');
                    params.delete('report_id');
                    var boxes = metricsEl.querySelectorAll('input[name="metrics[]"]:checked');
                    for (var i = 0; i < boxes.length; i++) {
                        params.append('metrics[]', boxes[i].value);
                    }
                    window.location = <?= json_encode(site_url('customer-support/analytics')) ?> + '?' + params.toString();
                });
            }
        })();
        </script>
        <?php endif; ?>
        <div class="cs-an-card">
            <h2>Results</h2>
            <?php if (!empty($result['error'])): ?>
                <div class="cs-an-flash err"><?= esc($result['error']) ?></div>
            <?php elseif ($csAnJson !== '' || empty($result['rows'])): ?>
                <div id="csAnCustomResult" class="cs-an-empty"><?= $csAnJson !== '' ? 'Loading report...' : 'Choose a dataset and save or run a report. Output is grouped server-side and capped at 5,000 rows.' ?></div>
            <?php else: ?>
                <table class="cs-an-table">
                    <thead><tr>
                        <?php foreach ((isset($result['columns']) ? $result['columns'] : array()) as $col): ?>
                            <th><?= esc($col['label']) ?></th>
                        <?php endforeach; ?>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($result['rows'] as $row): ?>
                        <tr>
                            <?php foreach ($result['columns'] as $col): ?>
                                <td><?= esc(isset($row[$col['key']]) ? $row[$col['key']] : '') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php if ($csAnJson !== ''): ?>
<script>
(function () {
    function text(value) {
        var node = document.createElement('span');
        node.textContent = value == null ? '' : String(value);
        return node.innerHTML;
    }
    function num(value) {
        var n = Number(value || 0);
        return n.toLocaleString();
    }
    function pct(value) {
        if (value == null || value === '') return '\u2014';
        return Number(value).toFixed(1) + '%';
    }
    function fmtMin(minutes) {
        if (minutes == null || minutes === '') return '\u2014';
        minutes = Number(minutes);
        if (minutes <= 0) return '0m';
        if (minutes < 60) return Math.round(minutes) + 'm';
        var hours = Math.floor(minutes / 60);
        var remain = Math.round(minutes - (hours * 60));
        if (hours < 48) return remain > 0 ? (hours + 'h ' + remain + 'm') : (hours + 'h');
        var days = Math.floor(hours / 24);
        var hourRemain = hours % 24;
        return hourRemain > 0 ? (days + 'd ' + hourRemain + 'h') : (days + 'd');
    }
    function rowsOf(table, html, empty) {
        var body = table ? table.querySelector('tbody') : null;
        if (!body) return;
        body.innerHTML = html || '<tr><td colspan="12">' + text(empty || 'No rows in this range.') + '</td></tr>';
    }
    function bindAnalyticsTables(data) {
        var csatOn = !!(data.analyticsModules && data.analyticsModules.csat);
        function addHeads(bind, labels) {
            if (!csatOn) return;
            var row = document.querySelector('[data-an-bind="' + bind + '"] thead tr');
            if (!row || row.getAttribute('data-csat-head')) return;
            labels.forEach(function (label) {
                var cell = document.createElement('th');
                cell.textContent = label;
                row.appendChild(cell);
            });
            row.setAttribute('data-csat-head', '1');
        }
        addHeads('agents', ['CSAT %', 'Avg CSAT', 'Rated']);
        addHeads('teams', ['CSAT %', 'Response rate']);
        addHeads('channels', ['CSAT %']);
        addHeads('customers', ['CSAT %']);
        addHeads('products', ['CSAT %']);
        var agents = data.analyticsAgents || {};
        rowsOf(document.querySelector('[data-an-bind="agents"]'), (agents.rows || []).map(function (row) {
            return '<tr><td>' + text(row.group_label || '') + '</td><td>' + num(row.assigned_tickets) + '</td><td>' + num(row.resolved_tickets) + '</td><td>' + num(row.open_workload) + '</td><td>' + text(fmtMin(row.avg_first_response)) + '</td><td>' + text(fmtMin(row.avg_resolution)) + '</td><td>' + pct(row.sla_compliance) + '</td><td>' + num(row.sla_breached) + '</td>' + (csatOn ? '<td>' + (row.csat_percent == null ? '\u2014' : pct(row.csat_percent)) + '</td><td>' + (row.csat_average == null ? '\u2014' : Number(row.csat_average).toFixed(2)) + '</td><td>' + num(row.csat_responses) + '</td>' : '') + '</tr>';
        }).join(''));
        var teams = data.analyticsTeams || {};
        if (teams.trend) chart(teams.trend);
        rowsOf(document.querySelector('[data-an-bind="teams"]'), (teams.rows || []).map(function (row) {
            return '<tr><td>' + text(row.group_label || '') + '</td><td>' + num(row.incoming) + '</td><td>' + num(row.resolved) + '</td><td>' + num(row.backlog) + '</td><td>' + num(row.unassigned) + '</td><td>' + text(fmtMin(row.avg_first_response)) + '</td><td>' + text(fmtMin(row.avg_resolution)) + '</td><td>' + pct(row.sla_compliance) + '</td><td>' + num(row.sla_breached) + '</td>' + (csatOn ? '<td>' + (row.csat_percent == null ? '\u2014' : pct(row.csat_percent)) + '</td><td>' + (row.csat_response_rate == null ? '\u2014' : pct(row.csat_response_rate)) + '</td>' : '') + '</tr>';
        }).join(''));
        var channels = data.analyticsChannels || {};
        var note = document.querySelector('.cs-an-note');
        if (note && channels.note) note.textContent = channels.note;
        rowsOf(document.querySelector('[data-an-bind="channels"]'), (channels.rows || []).map(function (row) {
            return '<tr><td>' + text(row.source || '') + '</td><td>' + num(row.ticket_count) + '</td><td>' + text(fmtMin(row.avg_first_response)) + '</td><td>' + text(fmtMin(row.avg_resolution)) + '</td><td>' + pct(row.sla_compliance) + '</td><td>' + num(row.sla_breached) + '</td>' + (csatOn ? '<td>' + (row.csat_percent == null ? '\u2014' : pct(row.csat_percent)) + '</td>' : '') + '</tr>';
        }).join(''));
        var sla = data.analyticsSla || {};
        document.querySelectorAll('[data-an-bind^="sla-"]').forEach(function (table) {
            var key = table.getAttribute('data-an-bind').replace('sla-', '');
            rowsOf(table, (sla[key] || []).map(function (row) {
                return '<tr><td>' + text(row.group_label || '') + '</td><td>' + num(row.evaluated) + '</td><td>' + num(row.met) + '</td><td>' + num(row.breached) + '</td><td>' + pct(row.compliance) + '</td><td>' + text(fmtMin(row.avg_first_response)) + '</td><td>' + text(fmtMin(row.avg_next_response)) + '</td><td>' + text(fmtMin(row.avg_resolution)) + '</td></tr>';
            }).join(''));
        });
        var csat = data.analyticsCsat || {};
        document.querySelectorAll('[data-an-bind^="csat-"]').forEach(function (table) {
            var key = table.getAttribute('data-an-bind').replace('csat-', '');
            rowsOf(table, (csat[key] || []).map(function (row) {
                return '<tr><td>' + text(row.group_label || '') + '</td><td>' + num(row.response_count) + '</td><td>' + (row.average_rating == null ? '\u2014' : Number(row.average_rating).toFixed(2)) + '</td><td>' + pct(row.csat_percent) + '</td><td>' + num(row.happy_count) + '</td><td>' + num(row.neutral_count) + '</td><td>' + num(row.unhappy_count) + '</td></tr>';
            }).join(''));
        });
        var customers = data.analyticsCustomers || {};
        if (customers.trend) chart(customers.trend);
        rowsOf(document.querySelector('[data-an-bind="customers"]'), (customers.rows || []).map(function (row) {
            return '<tr><td>' + text(row.group_label || '') + '</td><td>' + num(row.ticket_count) + '</td><td>' + num(row.open_count) + '</td><td>' + num(row.resolved_count) + '</td><td>' + text(fmtMin(row.avg_resolution)) + '</td><td>' + num(row.sla_breached) + '</td>' + (csatOn ? '<td>' + (row.csat_percent == null ? '\u2014' : pct(row.csat_percent)) + '</td>' : '') + '</tr>';
        }).join(''));
        rowsOf(document.querySelector('[data-an-bind="repeat"]'), (customers.repeat_issues || []).map(function (row) {
            return '<tr><td>' + text(row.company_name || '') + '</td><td>' + text(row.product_name || '') + '</td><td>' + text(row.category_name || '') + '</td><td>' + num(row.ticket_count) + '</td></tr>';
        }).join(''));
        var products = data.analyticsProducts || {};
        rowsOf(document.querySelector('[data-an-bind="products"]'), (products.rows || []).map(function (row) {
            return '<tr><td>' + text(row.group_label || '') + '</td><td>' + num(row.ticket_count) + '</td><td>' + num(row.open_count) + '</td><td>' + num(row.resolved_count) + '</td><td>' + num(row.backlog) + '</td><td>' + text(fmtMin(row.avg_first_response)) + '</td><td>' + text(fmtMin(row.avg_resolution)) + '</td><td>' + pct(row.sla_compliance) + '</td><td>' + num(row.sla_breached) + '</td>' + (csatOn ? '<td>' + (row.csat_percent == null ? '\u2014' : pct(row.csat_percent)) + '</td>' : '') + '</tr>';
        }).join(''));
        rowsOf(document.querySelector('[data-an-bind="categories"]'), (products.categories || []).map(function (row) {
            return '<tr><td>' + text(row.category_name || row.group_label || '') + '</td><td>' + text(row.subcategory_name || '') + '</td><td>' + num(row.ticket_count) + '</td><td>' + num(row.open_count) + '</td><td>' + num(row.resolved_count) + '</td><td>' + text(fmtMin(row.avg_resolution)) + '</td></tr>';
        }).join(''));
        var knowledge = data.analyticsKnowledge || {};
        rowsOf(document.querySelector('[data-an-bind="kb-articles"]'), (knowledge.top_articles || []).map(function (row) {
            return '<tr><td>' + text(row.title || row.article_title || '') + '</td><td>' + num(row.view_count || row.views) + '</td></tr>';
        }).join(''));
        rowsOf(document.querySelector('[data-an-bind="kb-searches"]'), (knowledge.top_searches || []).map(function (row) {
            return '<tr><td>' + text(row.query_text || row.term || '') + '</td><td>' + num(row.search_count || row.total) + '</td></tr>';
        }).join(''));
        rowsOf(document.querySelector('[data-an-bind="kb-zero"]'), (knowledge.zero_results || []).map(function (row) {
            return '<tr><td>' + text(row.query_text || row.term || '') + '</td><td>' + num(row.search_count || row.total) + '</td></tr>';
        }).join(''));
        var automation = data.analyticsAutomation || {};
        var summary = automation.summary || {};
        rowsOf(document.querySelector('[data-an-bind="auto-rules"]'), (summary.top_rules || []).map(function (row) {
            return '<tr><td>' + text(row.rule_name || '') + '</td><td>' + text(row.event_key || '') + '</td><td>' + num(row.total) + '</td><td>' + num(row.failed) + '</td></tr>';
        }).join(''));
        rowsOf(document.querySelector('[data-an-bind="auto-events"]'), (summary.by_event || []).map(function (row) {
            return '<tr><td>' + text(row.event_key || '') + '</td><td>' + num(row.total) + '</td></tr>';
        }).join(''));
        rowsOf(document.querySelector('[data-an-bind="auto-failures"]'), (summary.failures || []).map(function (row) {
            return '<tr><td>' + text(row.error_message || '') + '</td><td>' + num(row.total) + '</td></tr>';
        }).join(''));
        rowsOf(document.querySelector('[data-an-bind="auto-macros"]'), (automation.macros || []).map(function (row) {
            return '<tr><td>' + text(row.macro_name || '') + '</td><td>' + num(row.usage_count) + '</td><td>' + num(row.agent_count) + '</td><td>' + num(row.ticket_count) + '</td><td>' + text(row.last_used_at || '') + '</td></tr>';
        }).join(''));
        var custom = data.analyticsCustom || {};
        var datasetSelect = document.getElementById('anDataset');
        if (datasetSelect && custom.datasets) {
            var currentDataset = datasetSelect.value || ((custom.selected || {}).dataset) || '';
            datasetSelect.innerHTML = '';
            Object.keys(custom.datasets).forEach(function (key) {
                var option = document.createElement('option');
                option.value = key;
                option.textContent = (custom.datasets[key] && custom.datasets[key].label) || key;
                if (key === currentDataset) option.selected = true;
                datasetSelect.appendChild(option);
            });
        }
        var csrf = <?= json_encode(csrf_field()) ?>;
        rowsOf(document.querySelector('[data-an-bind="saved-reports"]'), (custom.saved || []).map(function (row) {
            var id = parseInt(row.id, 10) || 0;
            return '<tr><td><a href="<?= site_url('customer-support/analytics?tab=custom&report_id=') ?>' + id + '">' + text(row.name || '') + '</a></td><td>' + text(row.dataset || '') + '</td><td>' + text(row.visibility || '') + '</td><td><form method="post" action="<?= site_url('customer-support/analytics/reports') ?>/' + id + '/delete" onsubmit="return confirm(\'Delete this saved report?\');" style="display:inline">' + csrf + '<button class="cs-an-btn ghost" type="submit">Delete</button></form></td></tr>';
        }).join(''), 'No saved reports.');
        var result = custom.result || {};
        var resultHost = document.getElementById('csAnCustomResult');
        if (resultHost) {
            if (result.error) {
                resultHost.className = 'cs-an-flash err';
                resultHost.textContent = result.error;
            } else if (result.columns && result.rows && result.rows.length) {
                resultHost.outerHTML = '<table class="cs-an-table"><thead><tr>' + result.columns.map(function (col) { return '<th>' + text(col.label || '') + '</th>'; }).join('') + '</tr></thead><tbody>' + result.rows.map(function (row) {
                    return '<tr>' + result.columns.map(function (col) { return '<td>' + text(row[col.key] == null ? '' : row[col.key]) + '</td>'; }).join('') + '</tr>';
                }).join('') + '</tbody></table>';
            } else {
                resultHost.textContent = 'Choose a dataset and save or run a report. Output is grouped server-side and capped at 5,000 rows.';
            }
        }
    }
    function chart(rows) {
        var host = document.querySelector('.cs-an-trend');
        if (!host) return;
        if (!rows || !rows.length) {
            host.textContent = 'No trend data in this range.';
            return;
        }
        var w = 640, h = 180, pad = 24, max = 1;
        rows.forEach(function (row) { max = Math.max(max, Number(row.created || 0), Number(row.resolved || 0)); });
        var step = rows.length > 1 ? (w - pad * 2) / (rows.length - 1) : 0;
        var created = [], resolved = [];
        rows.forEach(function (row, i) {
            var x = pad + i * step;
            created.push((Math.round(x * 10) / 10) + ',' + (Math.round((h - pad - ((Number(row.created || 0) / max) * (h - pad * 2))) * 10) / 10));
            resolved.push((Math.round(x * 10) / 10) + ',' + (Math.round((h - pad - ((Number(row.resolved || 0) / max) * (h - pad * 2))) * 10) / 10));
        });
        host.outerHTML = '<svg class="cs-an-line" viewBox="0 0 ' + w + ' ' + h + '" role="img" aria-label="Created versus resolved trend"><polyline fill="none" stroke="var(--cs-brand)" stroke-width="2.4" points="' + created.join(' ') + '"></polyline><polyline fill="none" stroke="#0f9f6e" stroke-width="2.4" points="' + resolved.join(' ') + '"></polyline><text x="' + pad + '" y="' + (h - 6) + '" font-size="11" fill="var(--cs-text-muted)">' + text(rows[0].bucket || '') + '</text><text x="' + (w - 120) + '" y="' + (h - 6) + '" font-size="11" fill="var(--cs-text-muted)">' + text(rows[rows.length - 1].bucket || '') + '</text></svg><div class="cs-an-legend"><span class="dot created"></span> Created <span class="dot resolved"></span> Resolved</div>';
    }
    function setValues(values) {
        var nodes = document.querySelectorAll('.cs-an-kpi-value');
        for (var i = 0; i < nodes.length && i < values.length; i++) nodes[i].textContent = values[i];
    }
    function fail(message) {
        document.querySelectorAll('.cs-an-kpi-value').forEach(function (node) { node.textContent = '\u2014'; });
        var trend = document.querySelector('.cs-an-trend');
        if (trend) trend.textContent = message;
    }
    function options(id, rows, selected, label) {
        var select = document.getElementById(id);
        if (!select) return;
        var first = select.options.length ? select.options[0].outerHTML : '';
        select.innerHTML = first;
        (rows || []).forEach(function (row) {
            var option = document.createElement('option');
            if (typeof row === 'string') {
                option.value = row;
                option.textContent = row;
                if (String(selected) === row) option.selected = true;
            } else {
                option.value = row.id;
                option.textContent = label(row);
                if (String(selected) === String(row.id)) option.selected = true;
            }
            select.appendChild(option);
        });
    }
    fetch(<?= json_encode($csAnJson) ?>, {headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, credentials: 'same-origin'})
        .then(function (response) { return response.json().then(function (body) { return {ok: response.ok, body: body}; }); })
        .then(function (result) {
            if (!result.ok || !result.body || !result.body.success || !result.body.data) {
                fail((result.body && result.body.message) || 'Unable to load analytics.');
                return;
            }
            var data = result.body.data;
            if (!data.analyticsReady) {
                fail('Ticket data is not available.');
                return;
            }
            var opts = data.analyticsOptions || {};
            var filters = data.analyticsFilters || {};
            options('anPriority', opts.priorities, filters.priority);
            options('anSource', opts.sources, filters.source);
            options('anSourceModule', opts.source_modules, filters.source_module);
            options('anCompany', opts.companies, filters.customer_company_id, function (row) { return row.name || ''; });
            var tab = data.analyticsTab || 'overview';
            var summary, values = [];
            function dropKpi(label) {
                document.querySelectorAll('.cs-an-kpi').forEach(function (card) {
                    var name = card.querySelector('.cs-an-kpi-label');
                    if (name && name.textContent === label && card.parentNode) card.parentNode.removeChild(card);
                });
            }
            if (tab === 'overview') {
                if (!(data.analyticsModules && data.analyticsModules.sla)) {
                    dropKpi('SLA compliance');
                    dropKpi('SLA at risk');
                    dropKpi('SLA breached');
                }
                if (!(data.analyticsModules && data.analyticsModules.csat)) {
                    dropKpi('CSAT');
                    dropKpi('Avg CSAT rating');
                    dropKpi('CSAT response rate');
                }
                var overview = data.analyticsOverview || {};
                summary = overview.summary || {};
                var sla = overview.sla || {};
                var csat = overview.csat || {};
                var compliance = sla.compliance || {};
                values = [num(summary.created), num(summary.backlog), num(summary.open), num(summary.pending), num(summary.resolved), num(summary.closed), num(summary.unassigned), fmtMin(summary.average_first_response_minutes), fmtMin(summary.average_resolution_minutes)];
                if (data.analyticsModules && data.analyticsModules.sla) {
                    values.push(pct(compliance.compliance_percent));
                    values.push(num(sla.stateDistribution && sla.stateDistribution.AT_RISK));
                    values.push(num(compliance.breached));
                }
                if (data.analyticsModules && data.analyticsModules.csat) {
                    values.push(pct(csat.csat_percent));
                    values.push(csat.average_rating == null ? '\u2014' : Number(csat.average_rating).toFixed(2));
                    values.push(pct(csat.response_rate));
                }
                values.push(num(overview.agent_workload));
                chart(overview.trend);
            } else if (tab === 'tickets') {
                var tickets = data.analyticsTickets || {};
                summary = tickets.summary || {};
                values = [num(summary.created), num(summary.resolved), num(summary.closed), num(summary.open), num(summary.pending), num(summary.unassigned), num(summary.backlog), num(summary.reopened), pct(tickets.reopen_rate), num(summary.reassigned), fmtMin(Number(summary.average_age_hours || 0) * 60)];
                chart(tickets.trend);
                document.querySelectorAll('table[data-an-key] tbody').forEach(function (body) {
                    var key = body.parentNode.getAttribute('data-an-key');
                    var list = tickets[key] || [];
                    body.innerHTML = list.length ? list.map(function (row) {
                        return '<tr><td>' + text(row.label || '') + '</td><td>' + num(row.total) + '</td></tr>';
                    }).join('') : '<tr><td colspan="2">No rows in this range.</td></tr>';
                });
            }
            if (tab === 'agents') {
                var agentBoard = data.analyticsAgents || {};
                values = [num(agentBoard.reassigned), num(agentBoard.reopened)];
            } else if (tab === 'sla') {
                var slaBoard = data.analyticsSla || {};
                var fr = slaBoard.firstResponse || {};
                var nr = slaBoard.nextResponse || {};
                var res = slaBoard.resolution || {};
                var states = slaBoard.stateDistribution || {};
                values = [num(fr.count), num(fr.met), num(fr.breached), pct(fr.met_percent), fmtMin(fr.average_minutes), num(nr.count), num(nr.met), num(nr.breached), pct(nr.met_percent), fmtMin(nr.average_minutes), num(res.count), num(res.met), num(res.breached), pct(res.met_percent), fmtMin(res.average_minutes), num(states.ON_TRACK), num(states.AT_RISK), num(states.BREACHED), num(states.PAUSED), num(states.COMPLETED)];
            } else if (tab === 'csat') {
                var ov = (data.analyticsCsat || {}).overview || {};
                values = [pct(ov.csat_percent), ov.average_rating == null ? '\u2014' : Number(ov.average_rating).toFixed(2), pct(ov.response_rate), num(ov.rated_count), num(ov.happy_count), num(ov.neutral_count), num(ov.unhappy_count)];
            } else if (tab === 'knowledge') {
                var kb = (data.analyticsKnowledge || {}).overview || {};
                var helpfulVotes = Number(kb.helpful_votes || 0);
                var notHelpful = Number(kb.not_helpful_votes || 0);
                var votes = helpfulVotes + notHelpful;
                values = [num(kb.published), num(kb.total_views), pct(kb.helpful_percent != null ? kb.helpful_percent : (votes > 0 ? (helpfulVotes / votes) * 100 : 0)), pct(votes > 0 ? (notHelpful / votes) * 100 : 0), num(kb.searches), num(kb.zero_result_searches), num(kb.agent_usage)];
            } else if (tab === 'automation') {
                var auto = (data.analyticsAutomation || {}).summary || {};
                values = [num(auto.triggered), num(auto.completed), num(auto.failed), num(auto.partial), num(auto.skipped)];
            }
            bindAnalyticsTables(data);
            setValues(values);
        })
        .catch(function () { fail('Unable to load analytics.'); });
})();
</script>
<?php endif; ?>
