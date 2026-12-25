<?php

namespace App\Services\CustomerSupport;

/**
 * Customer Support Dashboard Service
 *
 * Build 10C stabilization:
 * - removes all controlled/sample dashboard data
 * - derives dashboard metrics from the current central support workspace
 * - respects the same ticket RBAC/data scope as the Tickets page
 *
 * PHP 7.4.33 compatible.
 */
class DashboardService
{
    /** @var TicketService */
    protected $ticketService;

    public function __construct()
    {
        $this->ticketService = new TicketService();
    }

    /**
     * Return dashboard data for the current internal support workspace.
     *
     * Time range filters cs_tickets.created_at. Status figures are the
     * ticket's current status, not a daily historical snapshot.
     *
     * @param array $requestFilters
     * @return array
     */
    public function getDashboardData(array $requestFilters = array())
    {
        $scope = $this->ticketService->authorizationScope();
        $branchId = 0;
        try {
            $current = BranchScopeContext::current()->getBranchId();
            $branchId = $current !== null ? (int) $current : 0;
        } catch (\Throwable $e) {
            $branchId = 0;
        }

        $filters = $this->normalizeDashboardFilters($requestFilters);
        $listFilters = array(
            'team' => $filters['team'],
            'source' => $filters['source'],
            'status' => $filters['status'],
            'agent' => $filters['agent'],
            'created_from' => $filters['created_from'],
            'created_to' => $filters['created_to'],
            'trend_month' => $filters['trend_month'] ? 1 : 0
        );

        $model = new \App\Models\CustomerSupport\TicketModel();
        $board = $model->dashboardBoard($scope, $branchId > 0 ? $branchId : null, $listFilters);
        $summary = $board['summary'];

        $pageFilters = $listFilters;
        unset($pageFilters['trend_month']);
        $recentPage = $this->ticketService->getTicketPage($pageFilters + array(
            'page' => 1,
            'per_page' => 10,
            'sort' => 'updated_at',
            'dir' => 'desc'
        ));
        $unassignedPage = $this->ticketService->getTicketPage($pageFilters + array(
            'page' => 1,
            'per_page' => 10,
            'unassigned_only' => 1,
            'sort' => 'updated_at',
            'dir' => 'desc'
        ));

        $recentTickets = array();
        foreach ($recentPage['tickets'] as $ticket) {
            if (count($recentTickets) >= 5) {
                break;
            }
            $recentTickets[] = $this->dashboardTicketCard($ticket);
        }

        $unassignedTickets = array();
        foreach ($unassignedPage['tickets'] as $ticket) {
            if (count($unassignedTickets) >= 5) {
                break;
            }
            $card = $this->dashboardTicketCard($ticket);
            $card['age'] = isset($ticket['updated']) ? $ticket['updated'] : '';
            $unassignedTickets[] = $card;
        }

        $slaAlerts = array();
        $now = time();
        foreach ($board['sla_alerts'] as $row) {
            $when = $this->slaAlertWhen($row, $now);
            $slaAlerts[] = array(
                'ticket' => isset($row['ticket_number']) ? $row['ticket_number'] : '',
                'subject' => isset($row['subject']) ? $row['subject'] : '',
                'priority' => isset($row['priority']) ? $row['priority'] : '',
                'type' => $when['kind'] === 'breached' ? 'Breach' : 'Warning',
                'time' => $when['label']
            );
        }

        $teamWorkload = array();
        foreach ($board['teams'] as $bucket) {
            $name = isset($bucket['name']) ? trim((string) $bucket['name']) : '';
            if ($name === '' || strcasecmp($name, 'Unassigned') === 0) {
                continue;
            }
            $teamWorkload[] = array(
                'name' => $name,
                'tickets' => isset($bucket['tickets']) ? (int) $bucket['tickets'] : 0,
                'agents' => isset($bucket['agents']) ? (int) $bucket['agents'] : 0,
                'open' => isset($bucket['open_count']) ? (int) $bucket['open_count'] : 0,
                'pending' => isset($bucket['pending_count']) ? (int) $bucket['pending_count'] : 0
            );
        }

        $performance = isset($board['performance']) ? $board['performance'] : array();
        $csat = $this->dashboardCsat($scope, $branchId, $filters);

        return array(
            'summary' => $summary,
            'team_workload' => $teamWorkload,
            'recent_tickets' => $recentTickets,
            'unassigned_tickets' => $unassignedTickets,
            'sla_alerts' => $slaAlerts,
            'operational_snapshot' => array(
                'active_teams' => count($teamWorkload),
                'active_agents' => isset($board['active_agents']) ? (int) $board['active_agents'] : 0,
                'average_first_response' => $this->formatDuration(
                    isset($performance['first_response_seconds']) ? $performance['first_response_seconds'] : null,
                    isset($performance['first_response_samples']) ? (int) $performance['first_response_samples'] : 0
                ),
                'average_resolution' => $this->formatDuration(
                    isset($performance['resolution_seconds']) ? $performance['resolution_seconds'] : null,
                    isset($performance['resolution_samples']) ? (int) $performance['resolution_samples'] : 0
                )
            ),
            'support_performance' => array(
                'average_first_response' => $this->formatDuration(
                    isset($performance['first_response_seconds']) ? $performance['first_response_seconds'] : null,
                    isset($performance['first_response_samples']) ? (int) $performance['first_response_samples'] : 0
                ),
                'first_response_samples' => isset($performance['first_response_samples'])
                    ? (int) $performance['first_response_samples'] : 0,
                'average_resolution' => $this->formatDuration(
                    isset($performance['resolution_seconds']) ? $performance['resolution_seconds'] : null,
                    isset($performance['resolution_samples']) ? (int) $performance['resolution_samples'] : 0
                ),
                'resolution_samples' => isset($performance['resolution_samples'])
                    ? (int) $performance['resolution_samples'] : 0,
                'csat' => $csat
            ),
            'sources' => $this->shapeSourceCards($board, $filters),
            'comparisons' => $this->buildComparisons($model, $scope, $branchId, $filters, $summary),
            'filters' => $filters,
            'filter_options' => $this->dashboardFilterOptions($board, $scope, $branchId)
        );
    }


    /**
     * @param array $request
     * @return array
     */
    protected function normalizeDashboardFilters(array $request)
    {
        $range = isset($request['range']) ? trim((string) $request['range']) : 'all';
        $allowedRanges = array('all', 'today', '7d', '30d', 'month', 'custom');
        if (!in_array($range, $allowedRanges, true)) {
            $range = 'all';
        }

        $today = date('Y-m-d');
        $from = '';
        $to = '';
        if ($range === 'today') {
            $from = $today;
            $to = $today;
        } elseif ($range === '7d') {
            $from = date('Y-m-d', strtotime('-6 days'));
            $to = $today;
        } elseif ($range === '30d') {
            $from = date('Y-m-d', strtotime('-29 days'));
            $to = $today;
        } elseif ($range === 'month') {
            $from = date('Y-m-01');
            $to = $today;
        } elseif ($range === 'custom') {
            $from = isset($request['from']) ? trim((string) $request['from']) : '';
            $to = isset($request['to']) ? trim((string) $request['to']) : '';
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
                $from = $today;
            }
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
                $to = $today;
            }
            if ($from > $to) {
                $swap = $from;
                $from = $to;
                $to = $swap;
            }
        }

        $spanDays = 0;
        if ($from !== '' && $to !== '') {
            $spanDays = (int) floor((strtotime($to) - strtotime($from)) / 86400) + 1;
        }
        $previousFrom = '';
        $previousTo = '';
        $compareLabel = '';
        if ($range !== 'all' && $spanDays > 0) {
            $previousTo = date('Y-m-d', strtotime($from . ' -1 day'));
            $previousFrom = date('Y-m-d', strtotime($previousTo . ' -' . ($spanDays - 1) . ' days'));
            if ($range === 'today') {
                $compareLabel = 'vs. previous day';
            } elseif ($range === '7d') {
                $compareLabel = 'vs. previous 7 days';
            } elseif ($range === '30d') {
                $compareLabel = 'vs. previous 30 days';
            } elseif ($range === 'month') {
                $compareLabel = 'vs. previous month';
            } else {
                $compareLabel = 'vs. previous period';
            }
        }
        $trendMonth = $range === 'all' || $spanDays > 62;

        $statuses = array('New', 'Open', 'In Progress', 'Pending Customer', 'Resolved', 'Closed');
        $status = isset($request['status']) ? trim((string) $request['status']) : '';
        if ($status !== '' && !in_array($status, $statuses, true)) {
            $status = '';
        }

        $source = isset($request['source']) ? trim((string) $request['source']) : '';
        if ($source !== '' && !preg_match('/^[A-Za-z0-9 _-]{1,40}$/', $source)) {
            $source = '';
        }

        return array(
            'team' => isset($request['team']) ? trim((string) $request['team']) : '',
            'source' => $source,
            'status' => $status,
            'agent' => isset($request['agent']) ? trim((string) $request['agent']) : '',
            'range' => $range,
            'from' => $range === 'custom' ? $from : '',
            'to' => $range === 'custom' ? $to : '',
            'created_from' => $from,
            'created_to' => $to,
            'previous_from' => $previousFrom,
            'previous_to' => $previousTo,
            'compare' => $previousFrom !== '' && $previousTo !== '',
            'compare_label' => $compareLabel,
            'trend_month' => $trendMonth,
            'range_label' => $this->rangeLabel($range, $from, $to)
        );
    }


    /**
     * @param array $board
     * @param array|null $scope
     * @param int $branchId
     * @return array
     */
    protected function dashboardFilterOptions(array $board, array $scope = null, $branchId = 0)
    {
        $model = new \App\Models\CustomerSupport\TicketModel();
        $branch = $branchId > 0 ? $branchId : null;
        $teams = $model->distinctScopedValues($scope, 'team', $branch);
        $agents = $model->distinctScopedValues($scope, 'agent', $branch);
        array_unshift($agents, 'Unassigned');
        sort($teams);
        $sources = array();
        foreach ($board['sources'] as $row) {
            $value = isset($row['source']) ? trim((string) $row['source']) : '';
            if ($value !== '') {
                $sources[] = $value;
            }
        }
        $preferred = array('Internal', 'Portal', 'Email', 'API');
        $ordered = array();
        foreach ($preferred as $name) {
            if (in_array($name, $sources, true)) {
                $ordered[] = $name;
            }
        }
        foreach ($sources as $name) {
            if (!in_array($name, $ordered, true)) {
                $ordered[] = $name;
            }
        }

        return array(
            'teams' => $teams,
            'agents' => array_values(array_unique($agents)),
            'sources' => $ordered,
            'statuses' => array('New', 'Open', 'In Progress', 'Pending Customer', 'Resolved', 'Closed')
        );
    }


    /**
     * @param array $board
     * @param array $filters
     * @return array
     */
    protected function shapeSourceCards(array $board, array $filters)
    {
        $definitions = array(
            'Internal' => array(
                'key' => 'internal',
                'label' => 'Internal',
                'title' => 'Ticket Status — Internal',
                'description' => 'Tickets created through internal support.'
            ),
            'Portal' => array(
                'key' => 'portal',
                'label' => 'Customer Portal',
                'title' => 'Ticket Status — Customer Portal',
                'description' => 'Tickets created through the customer portal.'
            ),
            'Email' => array(
                'key' => 'email',
                'label' => 'Email',
                'title' => 'Ticket Status — Email',
                'description' => 'Tickets created through email.'
            )
        );
        $order = array('New', 'Open', 'In Progress', 'Pending Customer', 'Resolved', 'Closed');
        $cards = array();
        foreach ($definitions as $source => $meta) {
            $cards[$source] = $meta + array(
                'source' => $source,
                'total' => 0,
                'unassigned' => 0,
                'statuses' => array(),
                'trend' => array()
            );
        }

        $other = array();
        foreach ($board['source_status'] as $row) {
            $source = isset($row['source']) ? trim((string) $row['source']) : '';
            $status = isset($row['status']) ? trim((string) $row['status']) : 'New';
            $total = isset($row['total']) ? (int) $row['total'] : 0;
            if (isset($cards[$source])) {
                $cards[$source]['total'] += $total;
                if (!isset($cards[$source]['statuses'][$status])) {
                    $cards[$source]['statuses'][$status] = 0;
                }
                $cards[$source]['statuses'][$status] += $total;
            } elseif ($source !== '') {
                if (!isset($other[$source])) {
                    $other[$source] = 0;
                }
                $other[$source] += $total;
            }
        }
        foreach ($board['source_unassigned'] as $row) {
            $source = isset($row['source']) ? trim((string) $row['source']) : '';
            if (isset($cards[$source])) {
                $cards[$source]['unassigned'] = isset($row['total']) ? (int) $row['total'] : 0;
            }
        }

        $buckets = $this->trendBuckets($filters, $board['trend']);
        foreach ($cards as $source => $card) {
            $sorted = array();
            foreach ($order as $status) {
                if (isset($card['statuses'][$status])) {
                    $sorted[$status] = $card['statuses'][$status];
                }
            }
            foreach ($card['statuses'] as $status => $count) {
                if (!isset($sorted[$status])) {
                    $sorted[$status] = $count;
                }
            }
            $cards[$source]['statuses'] = $sorted;
            $cards[$source]['boxes'] = array(
                'new' => isset($sorted['New']) ? (int) $sorted['New'] : 0,
                'open' => (isset($sorted['Open']) ? (int) $sorted['Open'] : 0)
                    + (isset($sorted['In Progress']) ? (int) $sorted['In Progress'] : 0),
                'pending' => isset($sorted['Pending Customer']) ? (int) $sorted['Pending Customer'] : 0,
                'unassigned' => (int) $cards[$source]['unassigned'],
                'resolved' => (isset($sorted['Resolved']) ? (int) $sorted['Resolved'] : 0)
                    + (isset($sorted['Closed']) ? (int) $sorted['Closed'] : 0)
            );
            $series = array();
            foreach ($buckets as $bucket) {
                $series[] = array(
                    'label' => $bucket['label'],
                    'count' => isset($bucket['counts'][$source]) ? (int) $bucket['counts'][$source] : 0
                );
            }
            $cards[$source]['trend'] = $series;
        }

        return array(
            'cards' => array_values($cards),
            'other' => $other,
            'bucket' => $filters['trend_month'] ? 'month' : 'day',
            'range_label' => $filters['range_label']
        );
    }


    /**
     * @param array $filters
     * @param array $rows
     * @return array
     */
    protected function trendBuckets(array $filters, array $rows)
    {
        $indexed = array();
        foreach ($rows as $row) {
            $bucket = isset($row['bucket']) ? (string) $row['bucket'] : '';
            $source = isset($row['source']) ? trim((string) $row['source']) : '';
            if ($bucket === '' || $source === '') {
                continue;
            }
            if (!isset($indexed[$bucket])) {
                $indexed[$bucket] = array();
            }
            $indexed[$bucket][$source] = isset($row['total']) ? (int) $row['total'] : 0;
        }

        $keys = array();
        if (!$filters['trend_month'] && $filters['created_from'] !== '' && $filters['created_to'] !== '') {
            $cursor = strtotime($filters['created_from']);
            $end = strtotime($filters['created_to']);
            while ($cursor !== false && $end !== false && $cursor <= $end) {
                $keys[] = date('Y-m-d', $cursor);
                $cursor = strtotime('+1 day', $cursor);
            }
        } else {
            $keys = array_keys($indexed);
            sort($keys);
        }

        $buckets = array();
        foreach ($keys as $key) {
            $label = $filters['trend_month']
                ? date('M Y', strtotime($key . '-01'))
                : date('j M', strtotime($key));
            $buckets[] = array(
                'key' => $key,
                'label' => $label,
                'counts' => isset($indexed[$key]) ? $indexed[$key] : array()
            );
        }

        return $buckets;
    }


    /**
     * Compare the selected created-date window with the immediately preceding
     * window of the same length. All Time has no comparison.
     *
     * @param \App\Models\CustomerSupport\TicketModel $model
     * @param array|null $scope
     * @param int $branchId
     * @param array $filters
     * @param array $current
     * @return array
     */
    protected function buildComparisons($model, array $scope = null, $branchId = 0, array $filters = array(), array $current = array())
    {
        $keys = array(
            'total_tickets' => 'neutral',
            'new_tickets' => 'neutral',
            'open_tickets' => 'neutral',
            'pending_assignment' => 'bad',
            'sla_breached' => 'bad',
            'resolved_tickets' => 'good'
        );
        $empty = array();
        foreach ($keys as $key => $sense) {
            $empty[$key] = array(
                'show' => false,
                'text' => '',
                'direction' => 'flat',
                'tone' => 'flat',
                'label' => ''
            );
        }
        if (empty($filters['compare'])) {
            return $empty;
        }

        $previousFilters = array(
            'team' => $filters['team'],
            'source' => $filters['source'],
            'status' => $filters['status'],
            'agent' => $filters['agent'],
            'created_from' => $filters['previous_from'],
            'created_to' => $filters['previous_to']
        );
        $previous = $model->dashboardSummaryCounts(
            $scope,
            $branchId > 0 ? $branchId : null,
            $previousFilters
        );
        $periodLabel = isset($filters['compare_label']) && $filters['compare_label'] !== ''
            ? (string) $filters['compare_label']
            : 'vs. previous period';
        $label = $periodLabel . ' · tickets created';

        foreach ($keys as $key => $sense) {
            if ($key !== 'total_tickets') {
                $empty[$key] = array(
                    'show' => true,
                    'text' => '',
                    'direction' => 'none',
                    'tone' => 'flat',
                    'label' => 'Trend unavailable',
                    'unavailable' => true
                );
                continue;
            }
            $now = isset($current[$key]) ? (int) $current[$key] : 0;
            $then = isset($previous[$key]) ? (int) $previous[$key] : 0;
            $empty[$key] = $this->percentChange($now, $then, $sense, $label);
        }

        return $empty;
    }


    /**
     * @param int $current
     * @param int $previous
     * @param string $sense neutral|bad|good
     * @param string $label
     * @return array
     */
    protected function percentChange($current, $previous, $sense, $label)
    {
        $current = (int) $current;
        $previous = (int) $previous;
        if ($previous === 0 && $current === 0) {
            return array(
                'show' => true,
                'text' => '',
                'direction' => 'none',
                'tone' => 'flat',
                'label' => 'No change',
                'unavailable' => false
            );
        }
        if ($previous === 0) {
            return array(
                'show' => true,
                'text' => '',
                'direction' => 'none',
                'tone' => 'flat',
                'label' => 'New vs. previous period',
                'unavailable' => false
            );
        }

        $delta = (($current - $previous) / $previous) * 100;
        $rounded = round($delta, 1);
        if (abs($rounded) < 0.05) {
            $direction = 'flat';
            $text = '0%';
        } elseif ($rounded > 0) {
            $direction = 'up';
            $text = $this->formatPercent($rounded);
        } else {
            $direction = 'down';
            $text = $this->formatPercent(abs($rounded));
        }

        $tone = 'flat';
        if ($direction === 'up') {
            if ($sense === 'bad') {
                $tone = 'bad';
            } elseif ($sense === 'good') {
                $tone = 'good';
            } else {
                $tone = 'neutral';
            }
        } elseif ($direction === 'down') {
            if ($sense === 'bad') {
                $tone = 'good';
            } elseif ($sense === 'good') {
                $tone = 'bad';
            } else {
                $tone = 'neutral';
            }
        }

        return array(
            'show' => true,
            'text' => $text,
            'direction' => $direction,
            'tone' => $tone,
            'label' => $label
        );
    }


    /**
     * @param float $value
     * @return string
     */
    protected function formatPercent($value)
    {
        $value = abs((float) $value);
        if (abs($value - round($value)) < 0.05) {
            return (string) ((int) round($value)) . '%';
        }

        return number_format($value, 1) . '%';
    }


    /**
     * @param array|null $scope
     * @param int $branchId
     * @param array $filters
     * @return array
     */
    protected function dashboardCsat(array $scope = null, $branchId = 0, array $filters = array())
    {
        $empty = array(
            'available' => false,
            'label' => 'No data yet',
            'responses' => 0
        );
        try {
            $model = new \App\Models\CustomerSupport\CsatReportModel();
            if (!$model->isReady()) {
                return $empty;
            }
            $csatFilters = array();
            if ($branchId > 0) {
                $csatFilters['branch_id'] = $branchId;
            }
            if ($filters['created_from'] !== '') {
                $csatFilters['date_from'] = $filters['created_from'];
            }
            if ($filters['created_to'] !== '') {
                $csatFilters['date_to'] = $filters['created_to'];
            }
            $overview = $model->getOverview($csatFilters, $scope);
            $rated = isset($overview['rated_count']) ? (int) $overview['rated_count'] : 0;
            if ($rated < 1 || $overview['average_rating'] === null) {
                return $empty;
            }

            return array(
                'available' => true,
                'label' => number_format((float) $overview['average_rating'], 1) . ' / 5',
                'responses' => $rated
            );
        } catch (\Throwable $e) {
            return $empty;
        }
    }


    /**
     * @param array $row
     * @param int $now
     * @return array
     */
    protected function slaAlertWhen(array $row, $now)
    {
        $candidates = array();
        if (empty($row['first_response_at']) && !empty($row['first_response_due_at'])) {
            $candidates[] = strtotime((string) $row['first_response_due_at']);
        }
        if (empty($row['resolution_at']) && !empty($row['resolution_due_at'])) {
            $candidates[] = strtotime((string) $row['resolution_due_at']);
        }
        $due = null;
        foreach ($candidates as $stamp) {
            if ($stamp === false) {
                continue;
            }
            if ($due === null || $stamp < $due) {
                $due = $stamp;
            }
        }
        if ($due === null) {
            $breached = !empty($row['first_response_breached']) || !empty($row['resolution_breached']);
            return array(
                'kind' => $breached ? 'breached' : 'due',
                'label' => $breached ? 'Breached' : 'Due soon'
            );
        }
        $delta = $due - $now;
        if ($delta < 0) {
            return array(
                'kind' => 'breached',
                'label' => 'Breached ' . $this->compactDuration(abs($delta)) . ' ago'
            );
        }

        return array(
            'kind' => 'due',
            'label' => 'Due in ' . $this->compactDuration($delta)
        );
    }


    /**
     * @param int|null $seconds
     * @param int $samples
     * @return string
     */
    protected function formatDuration($seconds, $samples)
    {
        if ($samples < 1 || $seconds === null) {
            return '—';
        }

        return $this->compactDuration((int) $seconds);
    }


    /**
     * @param int $seconds
     * @return string
     */
    protected function compactDuration($seconds)
    {
        $seconds = max(0, (int) $seconds);
        if ($seconds < 60) {
            return $seconds . 's';
        }
        $minutes = (int) floor($seconds / 60);
        if ($minutes < 60) {
            return $minutes . 'm';
        }
        $hours = (int) floor($minutes / 60);
        $remain = $minutes % 60;
        if ($hours < 48) {
            return $remain > 0 ? $hours . 'h ' . $remain . 'm' : $hours . 'h';
        }
        $days = (int) floor($hours / 24);
        $remainHours = $hours % 24;

        return $remainHours > 0 ? $days . 'd ' . $remainHours . 'h' : $days . 'd';
    }


    /**
     * @param string $range
     * @param string $from
     * @param string $to
     * @return string
     */
    protected function rangeLabel($range, $from, $to)
    {
        if ($range === 'today') {
            return 'Today';
        }
        if ($range === '7d') {
            return 'Last 7 days';
        }
        if ($range === '30d') {
            return 'Last 30 days';
        }
        if ($range === 'month') {
            return 'This month';
        }
        if ($range === 'custom') {
            return $from . ' to ' . $to;
        }

        return 'All time';
    }


    /**
     * @param array $ticket
     * @return array
     */
    protected function dashboardTicketCard(array $ticket)
    {
        $team = isset($ticket['team']) ? trim((string) $ticket['team']) : 'Unassigned';
        $agent = isset($ticket['agent']) ? trim((string) $ticket['agent']) : 'Unassigned';
        $status = isset($ticket['status']) ? trim((string) $ticket['status']) : 'New';

        return array(
            'id' => isset($ticket['id']) ? $ticket['id'] : '',
            'subject' => isset($ticket['subject']) ? $ticket['subject'] : '',
            'customer' => isset($ticket['customer']) ? $ticket['customer'] : 'Unknown Customer',
            'product' => isset($ticket['product']) ? $ticket['product'] : 'Unmapped',
            'priority' => isset($ticket['priority']) ? $ticket['priority'] : 'Medium',
            'status' => $status !== '' ? $status : 'New',
            'team' => $team !== '' ? $team : 'Unassigned',
            'agent' => $agent !== '' ? $agent : 'Unassigned',
            'updated' => isset($ticket['updated']) ? $ticket['updated'] : ''
        );
    }


}
