<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\SlaMetricsModel;

/**
 * Shared Analytics filter normalizer.
 *
 * Date presets, allowed filters and RBAC ticket scope live here so every
 * Build 16 report interprets the same request the same way. Filter values
 * never replace authorization.
 *
 * PHP 7.4.33 compatible.
 */
class AnalyticsFilterService
{
    const PRESET_TODAY = 'today';
    const PRESET_YESTERDAY = 'yesterday';
    const PRESET_LAST_7 = 'last_7';
    const PRESET_LAST_30 = 'last_30';
    const PRESET_THIS_MONTH = 'this_month';
    const PRESET_LAST_MONTH = 'last_month';
    const PRESET_THIS_QUARTER = 'this_quarter';
    const PRESET_THIS_YEAR = 'this_year';
    const PRESET_CUSTOM = 'custom';

    const PRIORITIES = array('Critical', 'High', 'Medium', 'Low');

    const STATUSES = array(
        TicketLifecycleService::STATUS_NEW,
        TicketLifecycleService::STATUS_OPEN,
        TicketLifecycleService::STATUS_IN_PROGRESS,
        TicketLifecycleService::STATUS_PENDING_CUSTOMER,
        TicketLifecycleService::STATUS_RESOLVED,
        TicketLifecycleService::STATUS_CLOSED
    );

    const UNRESOLVED = array(
        TicketLifecycleService::STATUS_NEW,
        TicketLifecycleService::STATUS_OPEN,
        TicketLifecycleService::STATUS_IN_PROGRESS,
        TicketLifecycleService::STATUS_PENDING_CUSTOMER
    );

    /** @var AuthorizationService */
    protected $authorizationService;

    public function __construct()
    {
        $this->authorizationService = new AuthorizationService();
    }

    public static function presets()
    {
        return array(
            self::PRESET_TODAY => 'Today',
            self::PRESET_YESTERDAY => 'Yesterday',
            self::PRESET_LAST_7 => 'Last 7 days',
            self::PRESET_LAST_30 => 'Last 30 days',
            self::PRESET_THIS_MONTH => 'This month',
            self::PRESET_LAST_MONTH => 'Last month',
            self::PRESET_THIS_QUARTER => 'This quarter',
            self::PRESET_THIS_YEAR => 'This year',
            self::PRESET_CUSTOM => 'Custom range'
        );
    }

    /**
     * @param array $input GET/POST
     * @return array
     */
    public function normalize(array $input)
    {
        $preset = isset($input['preset']) ? strtolower(trim((string) $input['preset'])) : self::PRESET_LAST_30;
        $presetLabels = self::presets();
        if (!isset($presetLabels[$preset])) {
            $preset = self::PRESET_LAST_30;
        }

        $range = $this->presetRange($preset, $input);

        $filters = array(
            'preset' => $preset,
            'date_from' => $range['from'],
            'date_to' => $range['to'],
            'date_from_sql' => $range['from'] . ' 00:00:00',
            'date_to_sql' => $range['to'] . ' 23:59:59',
            'group_grain' => $this->groupGrain($range['from'], $range['to'])
        );

        foreach (array(
            'product_id',
            'team_id',
            'assigned_person_id',
            'customer_id',
            'customer_company_id',
            'sla_policy_id',
            'rating',
            'branch_id'
        ) as $key) {
            if (!empty($input[$key]) && (int) $input[$key] > 0) {
                $filters[$key] = (int) $input[$key];
            }
        }

        /*
         * Branch filter must belong to the active brand and be authorized.
         * Never accept a raw branch_id for another brand.
         */
        if (!empty($filters['branch_id'])) {
            try {
                $brandId = BrandContext::current()->getBrandId();
                $actorId = $this->authorizationService->getCurrentActorId();
                $auth = (new ErpBranchAccessService())->authorizeBranchForUser(
                    $actorId,
                    $brandId,
                    (int) $filters['branch_id']
                );
                if (empty($auth['ok'])) {
                    unset($filters['branch_id']);
                }
            } catch (\Throwable $e) {
                unset($filters['branch_id']);
                log_message(
                    'warning',
                    'Customer Support analytics branch filter rejected: ' . $e->getMessage()
                );
            }
        }

        if (!empty($input['priority'])) {
            $priority = trim((string) $input['priority']);
            if (in_array($priority, self::PRIORITIES, true)) {
                $filters['priority'] = $priority;
            }
        }

        if (!empty($input['status'])) {
            $status = trim((string) $input['status']);
            if (in_array($status, self::STATUSES, true)) {
                $filters['status'] = $status;
            }
        }

        if (!empty($input['source'])) {
            $source = trim((string) $input['source']);
            if (function_exists('mb_substr')) {
                $source = mb_substr($source, 0, 40);
            } else {
                $source = substr($source, 0, 40);
            }
            if ($source !== '') {
                $filters['source'] = $source;
            }
        }

        if (!empty($input['source_module'])) {
            $module = strtoupper(trim((string) $input['source_module']));
            if (function_exists('mb_substr')) {
                $module = mb_substr($module, 0, 40);
            } else {
                $module = substr($module, 0, 40);
            }
            if ($module !== '') {
                $filters['source_module'] = $module;
            }
        }

        if (!empty($input['category'])) {
            $category = trim((string) $input['category']);
            if ($category !== '') {
                $filters['category'] = function_exists('mb_substr') ? mb_substr($category, 0, 80) : substr($category, 0, 80);
            }
        }

        if (!empty($input['subcategory'])) {
            $sub = trim((string) $input['subcategory']);
            if ($sub !== '') {
                $filters['subcategory'] = function_exists('mb_substr') ? mb_substr($sub, 0, 80) : substr($sub, 0, 80);
            }
        }

        if (!empty($input['sla_state'])) {
            $state = strtoupper(trim((string) $input['sla_state']));
            if (in_array($state, SlaMetricsModel::states(), true)) {
                $filters['sla_state'] = $state;
            }
        }

        if (!empty($input['classification'])) {
            $class = strtoupper(trim((string) $input['classification']));
            if (in_array($class, array('HAPPY', 'NEUTRAL', 'UNHAPPY'), true)) {
                $filters['classification'] = $class;
            }
        }

        $filters['scope'] = $this->scopeContext();

        return $filters;
    }

    public function scopeContext()
    {
        try {
            $scope = $this->authorizationService->getTicketScopeContext();
        } catch (\Throwable $e) {
            log_message('error', 'Customer Support Analytics scope error: ' . $e->getMessage());
            return array('scope_types' => array(), 'team_ids' => array());
        }

        return is_array($scope) ? $scope : array('scope_types' => array(), 'team_ids' => array());
    }

    public function queryString(array $filters, array $extra = array())
    {
        $keep = array(
            'preset', 'date_from', 'date_to', 'product_id', 'team_id',
            'assigned_person_id', 'customer_id', 'customer_company_id',
            'priority', 'status', 'source', 'source_module', 'category', 'subcategory',
            'sla_policy_id', 'sla_state', 'rating', 'classification', 'branch_id'
        );

        $query = array();
        foreach ($keep as $key) {
            if (isset($filters[$key]) && $filters[$key] !== '' && $filters[$key] !== null) {
                $query[$key] = $filters[$key];
            }
        }

        return http_build_query(array_merge($query, $extra));
    }

    public function ticketsDrillUrl(array $filters, array $extra = array())
    {
        $query = array();
        foreach (array('status', 'priority', 'product', 'team', 'agent', 'source') as $key) {
            if (!empty($extra[$key])) {
                $query[$key] = $extra[$key];
            } elseif (!empty($filters[$key])) {
                $query[$key] = $filters[$key];
            }
        }

        $qs = http_build_query($query);
        return site_url('customer-support/tickets' . ($qs !== '' ? '?' . $qs : ''));
    }

    protected function presetRange($preset, array $input)
    {
        $today = date('Y-m-d');
        $from = $today;
        $to = $today;

        switch ($preset) {
            case self::PRESET_YESTERDAY:
                $from = date('Y-m-d', strtotime('-1 day'));
                $to = $from;
                break;
            case self::PRESET_LAST_7:
                $from = date('Y-m-d', strtotime('-6 days'));
                break;
            case self::PRESET_LAST_30:
                $from = date('Y-m-d', strtotime('-29 days'));
                break;
            case self::PRESET_THIS_MONTH:
                $from = date('Y-m-01');
                break;
            case self::PRESET_LAST_MONTH:
                $from = date('Y-m-01', strtotime('first day of last month'));
                $to = date('Y-m-t', strtotime('last day of last month'));
                break;
            case self::PRESET_THIS_QUARTER:
                $month = (int) date('n');
                $quarterStart = (int) (floor(($month - 1) / 3) * 3) + 1;
                $from = date('Y-') . str_pad((string) $quarterStart, 2, '0', STR_PAD_LEFT) . '-01';
                break;
            case self::PRESET_THIS_YEAR:
                $from = date('Y-01-01');
                break;
            case self::PRESET_CUSTOM:
                $customFrom = $this->parseDate(isset($input['date_from']) ? $input['date_from'] : '');
                $customTo = $this->parseDate(isset($input['date_to']) ? $input['date_to'] : '');
                $from = $customFrom ? $customFrom : date('Y-m-d', strtotime('-29 days'));
                $to = $customTo ? $customTo : $today;
                break;
            case self::PRESET_TODAY:
            default:
                break;
        }

        if ($from > $to) {
            $swap = $from;
            $from = $to;
            $to = $swap;
        }

        return array('from' => $from, 'to' => $to);
    }

    protected function parseDate($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        $parsed = date_create($value);
        return $parsed ? $parsed->format('Y-m-d') : null;
    }

    protected function groupGrain($from, $to)
    {
        $days = (int) floor((strtotime($to . ' 00:00:00') - strtotime($from . ' 00:00:00')) / 86400) + 1;
        if ($days <= 2) {
            return 'hour';
        }
        if ($days <= 90) {
            return 'day';
        }
        if ($days <= 400) {
            return 'week';
        }
        return 'month';
    }
}
