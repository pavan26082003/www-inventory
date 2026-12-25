<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\CsatModel;
use App\Models\CustomerSupport\CsatReportModel;

/**
 * Build 15 Customer Happiness reporting.
 *
 * Aggregation stays in SQL. Scope is the existing AuthorizationService
 * ticket data scope used by Build 13 reports.
 *
 * PHP 7.4.33 compatible.
 */
class CsatReportService
{
    const PAGE_SIZE = 25;

    /** @var CsatReportModel */
    protected $reportModel;

    /** @var CsatModel */
    protected $settingsModel;

    /** @var AuthorizationService */
    protected $authorizationService;

    public function __construct()
    {
        $this->reportModel = new CsatReportModel();
        $this->settingsModel = new CsatModel();
        $this->authorizationService = new AuthorizationService();
    }

    public function isReady()
    {
        return $this->reportModel->isReady();
    }

    public function normalizeFilters(array $input)
    {
        $filters = array();

        foreach (array('date_from', 'date_to') as $key) {
            if (empty($input[$key])) {
                continue;
            }

            $parsed = date_create((string) $input[$key]);
            if ($parsed) {
                $filters[$key] = $parsed->format('Y-m-d');
            }
        }

        foreach (array(
            'product_id',
            'team_id',
            'customer_company_id',
            'customer_id',
            'assigned_agent_id',
            'rating'
        ) as $key) {
            if (!empty($input[$key]) && (int) $input[$key] > 0) {
                $filters[$key] = (int) $input[$key];
            }
        }

        if (!empty($input['classification'])) {
            $class = strtoupper(trim((string) $input['classification']));
            if (in_array($class, array('HAPPY', 'NEUTRAL', 'UNHAPPY'), true)) {
                $filters['classification'] = $class;
            }
        }

        if (!empty($input['search'])) {
            $search = trim((string) $input['search']);
            if ($search !== '') {
                $filters['search'] = function_exists('mb_substr')
                    ? mb_substr($search, 0, 100)
                    : substr($search, 0, 100);
            }
        }

        if (!empty($input['agent_q'])) {
            $agentQuery = trim((string) $input['agent_q']);
            if ($agentQuery !== '') {
                $filters['agent_q'] = function_exists('mb_substr')
                    ? mb_substr($agentQuery, 0, 100)
                    : substr($agentQuery, 0, 100);
            }
        }

        if (!empty($input['team_q'])) {
            $teamQuery = trim((string) $input['team_q']);
            if ($teamQuery !== '') {
                $filters['team_q'] = function_exists('mb_substr')
                    ? mb_substr($teamQuery, 0, 100)
                    : substr($teamQuery, 0, 100);
            }
        }

        if (!empty($input['agent_level'])) {
            $level = strtolower(trim((string) $input['agent_level']));
            if (in_array($level, array('support_agent', 'support_specialist', 'product_expert', 'other'), true)) {
                $filters['agent_level'] = $level;
            }
        }

        if (!empty($input['branch_id']) && (int) $input['branch_id'] > 0) {
            $filters['branch_id'] = (int) $input['branch_id'];
        }

        if (empty($filters['date_from']) && empty($filters['date_to'])) {
            $filters['date_from'] = date('Y-m-01');
            $filters['date_to'] = date('Y-m-d');
        }

        if (!empty($input['follow_up']) && $input['follow_up'] === 'open') {
            $filters['follow_up'] = 'open';
        }

        $period = isset($input['period']) ? strtolower(trim((string) $input['period'])) : 'daily';
        if (!in_array($period, array('daily', 'weekly', 'monthly'), true)) {
            $period = 'daily';
        }
        $filters['period'] = $period;

        return $filters;
    }

    public function getOverview(array $filters = array())
    {
        $settings = $this->settingsModel->getSettings();
        $scope = $this->scopeContext();
        $happyMin = (int) $settings['happy_min_rating'];

        $overview = $this->reportModel->getOverview($filters, $scope, $happyMin);
        $overview['ready'] = $this->isReady();
        $overview['distribution'] = $this->reportModel->getRatingDistribution($filters, $scope);
        $period = isset($filters['period']) ? $filters['period'] : 'daily';
        $overview['trend'] = $this->decorateTrend(
            $this->reportModel->getTrend($filters, $scope, $period, $happyMin),
            $happyMin
        );
        $overview['channels'] = $this->reportModel->getChannelMix($filters, $scope, $happyMin);
        $overview['teams'] = $this->decorateGroup($this->reportModel->groupByDimension('team', $filters, $scope, $happyMin));
        $overview['agents'] = $this->decorateGroup($this->reportModel->getAgentPerformance($filters, $scope, $happyMin));
        $overview['team_sparks'] = $this->reportModel->weeklySparklines('s.team_id', $filters, $scope, $happyMin);
        $overview['agent_sparks'] = $this->reportModel->weeklySparklines('s.assigned_agent_id', $filters, $scope, $happyMin);
        $overview['recent'] = $this->reportModel->listFeedback($filters, $scope, 5, 0);
        $overview['resolved_tickets'] = $this->reportModel->countResolvedTickets($filters, $scope);
        $overview['comparison'] = $this->previousComparison(
            $filters,
            $scope,
            $happyMin,
            isset($overview['csat_percent']) ? (float) $overview['csat_percent'] : 0
        );
        $overview['low_follow_up'] = $this->reportModel->listLowFollowUp($filters, $scope, 10);

        return $overview;
    }

    public function getTeamBoard(array $filters)
    {
        $settings = $this->settingsModel->getSettings();
        $scope = $this->scopeContext();
        $happyMin = (int) $settings['happy_min_rating'];
        $filters['require_team'] = true;
        if (!empty($filters['team_q'])) {
            $filters['team_ids'] = $this->reportModel->findTeamIdsByName($filters['team_q']);
        }

        $overview = $this->reportModel->getOverview($filters, $scope, $happyMin);
        $teams = $this->ratedTeams(
            $this->decorateGroup($this->reportModel->groupByDimension('team', $filters, $scope, $happyMin))
        );
        $comparison = $this->teamPeriodComparison($filters, $scope, $happyMin, $overview, $teams);

        return array(
            'overview' => $overview,
            'teams' => $teams,
            'sparks' => $this->reportModel->weeklySparklines('s.team_id', $filters, $scope, $happyMin),
            'distribution' => $this->reportModel->getRatingDistribution($filters, $scope),
            'resolved_by_team' => $this->reportModel->countResolvedByTeam($filters, $scope),
            'contributors' => $this->reportModel->listTeamContributors($filters, $scope),
            'feedback' => $this->reportModel->listTeamFeedbackSnippets($filters, $scope),
            'team_trend' => $this->dualTrendSeries(
                $this->reportModel->getTeamPeriodRows(
                    $filters,
                    $scope,
                    isset($filters['period']) ? $filters['period'] : 'daily',
                    $happyMin
                ),
                'team_average_csat'
            ),
            'comparison' => $comparison
        );
    }

    public function getAgentBoard(array $filters)
    {
        $settings = $this->settingsModel->getSettings();
        $scope = $this->scopeContext();
        $happyMin = (int) $settings['happy_min_rating'];

        $overview = $this->reportModel->getOverview($filters, $scope, $happyMin);

        return array(
            'overview' => $overview,
            'agents' => $this->decorateGroup($this->reportModel->getAgentPerformance($filters, $scope, $happyMin)),
            'sparks' => $this->reportModel->weeklySparklines('s.assigned_agent_id', $filters, $scope, $happyMin),
            'distribution' => $this->reportModel->getRatingDistribution($filters, $scope),
            'teams' => $this->decorateGroup($this->reportModel->groupByDimension('team', $filters, $scope, $happyMin)),
            'levels' => $this->reportModel->getAgentLevelMix($filters, $scope),
            'active_agents' => $this->reportModel->countActiveAgents(),
            'resolved_by_agent' => $this->reportModel->countResolvedByAgent($filters, $scope),
            'agent_trend' => $this->dualTrendSeries(
                $this->reportModel->getAgentPeriodRows($filters, $scope, isset($filters['period']) ? $filters['period'] : 'daily', $happyMin),
                'agent_average_csat'
            ),
            'comparison' => $this->previousComparison(
                $filters,
                $scope,
                $happyMin,
                isset($overview['csat_percent']) ? (float) $overview['csat_percent'] : 0
            ),
            'trend' => $this->decorateTrend(
                $this->reportModel->getTrend($filters, $scope, isset($filters['period']) ? $filters['period'] : 'daily', $happyMin),
                $happyMin
            )
        );
    }

    protected function dualTrendSeries(array $rows, $averageField)
    {
        $buckets = array();
        foreach ($rows as $row) {
            $bucket = isset($row['bucket']) ? (string) $row['bucket'] : '';
            if ($bucket === '') {
                continue;
            }
            if (!isset($buckets[$bucket])) {
                $buckets[$bucket] = array(
                    'responses' => 0,
                    'satisfied' => 0,
                    'percents' => array()
                );
            }
            $responses = isset($row['response_count']) ? (int) $row['response_count'] : 0;
            $satisfied = isset($row['satisfied_count']) ? (int) $row['satisfied_count'] : 0;
            if ($responses <= 0) {
                continue;
            }
            $buckets[$bucket]['responses'] += $responses;
            $buckets[$bucket]['satisfied'] += $satisfied;
            $buckets[$bucket]['percents'][] = ($satisfied / $responses) * 100;
        }

        $out = array();
        foreach ($buckets as $bucket => $data) {
            $groupCount = count($data['percents']);
            $out[] = array(
                'bucket' => $bucket,
                'response_count' => $data['responses'],
                'satisfied_count' => $data['satisfied'],
                'overall_csat' => $data['responses'] > 0
                    ? round(($data['satisfied'] / $data['responses']) * 100, 1)
                    : null,
                $averageField => $groupCount > 0
                    ? round(array_sum($data['percents']) / $groupCount, 1)
                    : null
            );
        }

        return $out;
    }

    protected function ratedTeams(array $teams)
    {
        $rated = array();
        foreach ($teams as $team) {
            if ((int) $team['group_id'] > 0 && (int) $team['response_count'] > 0) {
                $rated[] = $team;
            }
        }

        return $rated;
    }

    protected function teamPeriodComparison(array $filters, array $scope, $happyMin, array $currentOverview, array $currentTeams)
    {
        $empty = array(
            'available' => false,
            'improvement' => null
        );
        if (empty($filters['date_from']) || empty($filters['date_to'])) {
            return $empty;
        }

        $from = strtotime($filters['date_from'] . ' 00:00:00');
        $to = strtotime($filters['date_to'] . ' 00:00:00');
        if ($from === false || $to === false || $to < $from) {
            return $empty;
        }

        $days = (int) (($to - $from) / 86400) + 1;
        $prevTo = date('Y-m-d', strtotime($filters['date_from'] . ' -1 day'));
        $prevFrom = date('Y-m-d', strtotime($prevTo . ' -' . ($days - 1) . ' days'));
        $previousFilters = $filters;
        $previousFilters['date_from'] = $prevFrom;
        $previousFilters['date_to'] = $prevTo;
        $previous = $this->reportModel->getOverview($previousFilters, $scope, $happyMin);
        $previousTeams = $this->ratedTeams(
            $this->decorateGroup($this->reportModel->groupByDimension('team', $previousFilters, $scope, $happyMin))
        );

        $currentRated = isset($currentOverview['rated_count']) ? (int) $currentOverview['rated_count'] : 0;
        $previousRated = isset($previous['rated_count']) ? (int) $previous['rated_count'] : 0;
        $currentTeamCount = count($currentTeams);
        $previousTeamCount = count($previousTeams);
        $currentAverage = $currentTeamCount > 0 ? round($currentRated / $currentTeamCount, 1) : null;
        $previousAverage = $previousTeamCount > 0 ? round($previousRated / $previousTeamCount, 1) : null;

        $previousById = array();
        foreach ($previousTeams as $team) {
            $previousById[(int) $team['group_id']] = $team;
        }

        $improvement = null;
        foreach ($currentTeams as $team) {
            $id = (int) $team['group_id'];
            if (!isset($previousById[$id]) || (int) $previousById[$id]['response_count'] <= 0) {
                continue;
            }
            $delta = round((float) $team['csat_percent'] - (float) $previousById[$id]['csat_percent'], 1);
            if ($delta <= 0) {
                continue;
            }
            if ($improvement === null || $delta > (float) $improvement['delta_points']) {
                $improvement = array(
                    'team_name' => $team['group_label'],
                    'delta_points' => $delta,
                    'response_count' => (int) $team['response_count']
                );
            }
        }

        if ($previousRated <= 0) {
            return array(
                'available' => false,
                'previous_from' => $prevFrom,
                'previous_to' => $prevTo,
                'improvement' => $improvement
            );
        }

        return array(
            'available' => true,
            'previous_from' => $prevFrom,
            'previous_to' => $prevTo,
            'delta_points' => round((float) $currentOverview['csat_percent'] - (float) $previous['csat_percent'], 1),
            'delta_responses' => $currentRated - $previousRated,
            'delta_teams' => $currentTeamCount - $previousTeamCount,
            'delta_average' => $currentAverage !== null && $previousAverage !== null
                ? round($currentAverage - $previousAverage, 1)
                : null,
            'improvement' => $improvement
        );
    }

    protected function previousComparison(array $filters, array $scope, $happyMin, $currentPercent)
    {
        if (empty($filters['date_from']) || empty($filters['date_to'])) {
            return array('available' => false);
        }

        $from = strtotime($filters['date_from'] . ' 00:00:00');
        $to = strtotime($filters['date_to'] . ' 00:00:00');
        if ($from === false || $to === false || $to < $from) {
            return array('available' => false);
        }

        $days = (int) (($to - $from) / 86400) + 1;
        $prevTo = date('Y-m-d', strtotime($filters['date_from'] . ' -1 day'));
        $prevFrom = date('Y-m-d', strtotime($prevTo . ' -' . ($days - 1) . ' days'));
        $previousFilters = $filters;
        $previousFilters['date_from'] = $prevFrom;
        $previousFilters['date_to'] = $prevTo;
        $previous = $this->reportModel->getOverview($previousFilters, $scope, $happyMin);

        if ((int) $previous['rated_count'] <= 0) {
            return array('available' => false, 'previous_from' => $prevFrom, 'previous_to' => $prevTo);
        }

        return array(
            'available' => true,
            'previous_from' => $prevFrom,
            'previous_to' => $prevTo,
            'previous_percent' => $previous['csat_percent'],
            'delta_points' => round((float) $currentPercent - (float) $previous['csat_percent'], 1)
        );
    }

    public function getFeedback(array $filters, $page = 1)
    {
        $page = max(1, (int) $page);
        $scope = $this->scopeContext();
        $result = $this->reportModel->listFeedback(
            $filters,
            $scope,
            self::PAGE_SIZE,
            ($page - 1) * self::PAGE_SIZE
        );

        $result['page'] = $page;
        $result['page_size'] = self::PAGE_SIZE;
        $result['pages'] = (int) ceil(((int) $result['total']) / self::PAGE_SIZE);

        return $result;
    }

    public function getReports(array $filters)
    {
        $settings = $this->settingsModel->getSettings();
        $scope = $this->scopeContext();
        $happyMin = (int) $settings['happy_min_rating'];
        $period = isset($filters['period']) ? $filters['period'] : 'daily';

        return array(
            'ready' => $this->isReady(),
            'filters' => $filters,
            'overview' => $this->reportModel->getOverview($filters, $scope, $happyMin),
            'trend' => $this->decorateTrend(
                $this->reportModel->getTrend($filters, $scope, $period, $happyMin),
                $happyMin
            ),
            'by_agent' => $this->decorateGroup($this->reportModel->groupByDimension('agent', $filters, $scope, $happyMin)),
            'by_team' => $this->decorateGroup($this->reportModel->groupByDimension('team', $filters, $scope, $happyMin)),
            'by_product' => $this->decorateGroup($this->reportModel->groupByDimension('product', $filters, $scope, $happyMin)),
            'by_customer' => $this->decorateGroup($this->reportModel->groupByDimension('customer', $filters, $scope, $happyMin)),
            'by_company' => $this->decorateGroup($this->reportModel->groupByDimension('company', $filters, $scope, $happyMin))
        );
    }

    protected function decorateTrend(array $rows, $happyMin)
    {
        $happyMin = (int) $happyMin;
        $out = array();

        foreach ($rows as $row) {
            $responses = isset($row['response_count']) ? (int) $row['response_count'] : 0;
            $satisfied = isset($row['satisfied_count']) ? (int) $row['satisfied_count'] : 0;
            $sent = isset($row['sent_count']) ? (int) $row['sent_count'] : 0;

            $out[] = array(
                'bucket' => isset($row['bucket']) ? (string) $row['bucket'] : '',
                'survey_count' => isset($row['survey_count']) ? (int) $row['survey_count'] : 0,
                'response_count' => $responses,
                'satisfied_count' => $satisfied,
                'average_rating' => isset($row['average_rating']) && $row['average_rating'] !== null
                    ? round((float) $row['average_rating'], 2)
                    : 0,
                'csat_percent' => $responses > 0 ? round(($satisfied / $responses) * 100, 1) : 0,
                'response_rate' => $sent > 0 ? round(($responses / $sent) * 100, 1) : 0
            );
        }

        return $out;
    }

    protected function decorateGroup(array $rows)
    {
        $out = array();

        foreach ($rows as $row) {
            $responses = isset($row['response_count']) ? (int) $row['response_count'] : 0;
            $satisfied = isset($row['satisfied_count']) ? (int) $row['satisfied_count'] : 0;
            $sent = isset($row['sent_count']) ? (int) $row['sent_count'] : 0;

            $out[] = array(
                'group_id' => isset($row['group_id']) ? (int) $row['group_id'] : 0,
                'group_label' => isset($row['group_label']) ? (string) $row['group_label'] : '',
                'team_name' => isset($row['team_name']) ? (string) $row['team_name'] : '',
                'agent_level' => isset($row['agent_level']) ? (string) $row['agent_level'] : '',
                'star_5' => isset($row['star_5']) ? (int) $row['star_5'] : 0,
                'star_4' => isset($row['star_4']) ? (int) $row['star_4'] : 0,
                'star_3' => isset($row['star_3']) ? (int) $row['star_3'] : 0,
                'star_2' => isset($row['star_2']) ? (int) $row['star_2'] : 0,
                'star_1' => isset($row['star_1']) ? (int) $row['star_1'] : 0,
                'survey_count' => isset($row['survey_count']) ? (int) $row['survey_count'] : 0,
                'sent_count' => $sent,
                'response_count' => $responses,
                'satisfied_count' => $satisfied,
                'average_rating' => isset($row['average_rating']) && $row['average_rating'] !== null
                    ? round((float) $row['average_rating'], 2)
                    : 0,
                'csat_percent' => $responses > 0 ? round(($satisfied / $responses) * 100, 1) : 0,
                'response_rate' => $sent > 0 ? round(($responses / $sent) * 100, 1) : 0,
                'happy_count' => isset($row['happy_count']) ? (int) $row['happy_count'] : 0,
                'neutral_count' => isset($row['neutral_count']) ? (int) $row['neutral_count'] : 0,
                'unhappy_count' => isset($row['unhappy_count']) ? (int) $row['unhappy_count'] : 0,
                'latest_rating' => isset($row['latest_rating']) && $row['latest_rating'] !== null
                    ? (int) $row['latest_rating']
                    : null,
                'latest_submitted_at' => isset($row['latest_submitted_at']) ? $row['latest_submitted_at'] : null
            );
        }

        return $out;
    }

    protected function scopeContext()
    {
        try {
            $scope = $this->authorizationService->getTicketScopeContext();
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support CSAT report scope error: ' . $e->getMessage());
            return array('scope_types' => array(), 'team_ids' => array());
        }

        return is_array($scope) ? $scope : array('scope_types' => array(), 'team_ids' => array());
    }
}
