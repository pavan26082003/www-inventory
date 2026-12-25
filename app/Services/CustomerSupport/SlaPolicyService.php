<?php

namespace App\Services\CustomerSupport;

use App\Models\CustomerSupport\BusinessCalendarModel;
use App\Models\CustomerSupport\SlaPolicyModel;

/**
 * Build 13 SLA policy matching and configuration.
 *
 * There is exactly ONE policy matcher. Every SLA metric (first response,
 * next response, resolution) is resolved from the single policy this service
 * selects for a ticket.
 *
 * ---------------------------------------------------------------------------
 * MATCHING ALGORITHM (deterministic, never database return order)
 * ---------------------------------------------------------------------------
 * 1. Candidates are Active, not soft-deleted policies whose brand_id is the
 *    current support brand or NULL (global).
 * 2. Each policy exposes scope dimensions from cs_sla_policy_scopes. The
 *    existing cs_sla_policies.priority column is honoured as an implicit
 *    PRIORITY scope, so pre-Build-13 policies keep matching exactly as before.
 * 3. A policy is eligible only when EVERY dimension it configures matches the
 *    ticket. A policy with no dimensions is the catch-all default.
 * 4. Specificity score is the sum of matched dimension weights:
 *       CUSTOMER 16, CUSTOMER_COMPANY 8, PRODUCT 4, TEAM 2, PRIORITY 1
 *    Higher score wins, so "High + HRMS" beats "High".
 * 5. Ties are broken by administrator priority_order (lower first), then a
 *    brand-specific policy before a global one, then the lowest policy id.
 *
 * PHP 7.4.33 compatible.
 */
class SlaPolicyService
{
    /** @var SlaPolicyModel */
    protected $policyModel;

    /** @var BusinessCalendarModel */
    protected $calendarModel;

    /** @var array */
    protected $candidateCache = null;

    public function __construct()
    {
        $this->policyModel = new SlaPolicyModel();
        $this->calendarModel = new BusinessCalendarModel();
    }

    public function isReady()
    {
        return $this->policyModel->isReady();
    }

    public function listPolicies($activeOnly = false)
    {
        return $this->policyModel->listPolicies($activeOnly);
    }

    public function getPolicy($policyId)
    {
        return $this->policyModel->getPolicy($policyId);
    }

    public function savePolicy(array $data, array $targets, array $scopes, $actorId = null)
    {
        $this->candidateCache = null;

        return $this->policyModel->savePolicy($data, $targets, $scopes, $actorId);
    }

    public function deletePolicy($policyId, $actorId = null)
    {
        $this->candidateCache = null;

        return $this->policyModel->softDeletePolicy($policyId, $actorId);
    }

    /**
     * Select the single most specific policy for a ticket row.
     *
     * @param array $ticket ticket row / summary containing priority,
     *                      product_id, customer_id, customer_company_id, team_id
     * @return array|null policy row decorated with settings/targets/scopes
     */
    public function matchPolicyForTicket(array $ticket)
    {
        $candidates = $this->candidates();

        if (empty($candidates)) {
            return null;
        }

        $weights = SlaPolicyModel::scopeWeights();
        $best = null;
        $bestScore = -1;
        $bestOrder = null;
        $bestBrand = -1;
        $bestId = 0;

        foreach ($candidates as $policy) {
            $dimensions = $this->effectiveScopes($policy);
            $score = 0;
            $eligible = true;

            foreach ($dimensions as $type => $values) {
                $actual = $this->ticketScopeValue($type, $ticket);

                if ($actual === null || !in_array($actual, $values, true)) {
                    $eligible = false;
                    break;
                }

                $score += isset($weights[$type]) ? (int) $weights[$type] : 0;
            }

            if (!$eligible) {
                continue;
            }

            $order = isset($policy['settings']['priority_order'])
                ? (int) $policy['settings']['priority_order']
                : 100;
            $brand = empty($policy['support_brand_id']) ? 0 : 1;
            $policyId = (int) $policy['id'];

            if ($this->outranks(
                $score,
                $order,
                $brand,
                $policyId,
                $bestScore,
                $bestOrder,
                $bestBrand,
                $bestId
            )) {
                $best = $policy;
                $bestScore = $score;
                $bestOrder = $order;
                $bestBrand = $brand;
                $bestId = $policyId;
            }
        }

        if ($best === null) {
            return null;
        }

        $best['match_score'] = $bestScore;

        return $best;
    }

    protected function outranks(
        $score,
        $order,
        $brand,
        $policyId,
        $bestScore,
        $bestOrder,
        $bestBrand,
        $bestId
    ) {
        if ($bestOrder === null) {
            return true;
        }

        if ($score !== $bestScore) {
            return $score > $bestScore;
        }

        if ($order !== $bestOrder) {
            return $order < $bestOrder;
        }

        if ($brand !== $bestBrand) {
            return $brand > $bestBrand;
        }

        return $policyId < $bestId;
    }

    /**
     * Configured scope dimensions, including the implicit PRIORITY dimension
     * carried by the existing cs_sla_policies.priority column.
     *
     * @return array map of scope_type => list of allowed values
     */
    public function effectiveScopes(array $policy)
    {
        $scopes = isset($policy['scopes']) && is_array($policy['scopes'])
            ? $policy['scopes']
            : array();

        $dimensions = array();

        foreach (SlaPolicyModel::scopeTypes() as $type) {
            if (!empty($scopes[$type]) && is_array($scopes[$type])) {
                $values = array();

                foreach ($scopes[$type] as $value) {
                    $value = trim((string) $value);

                    if ($value !== '') {
                        $values[] = $value;
                    }
                }

                if (!empty($values)) {
                    $dimensions[$type] = $values;
                }
            }
        }

        if (
            !isset($dimensions[SlaPolicyModel::SCOPE_PRIORITY])
            && !empty($policy['priority'])
        ) {
            $dimensions[SlaPolicyModel::SCOPE_PRIORITY] = array(
                trim((string) $policy['priority'])
            );
        }

        return $dimensions;
    }

    protected function ticketScopeValue($type, array $ticket)
    {
        switch ($type) {
            case SlaPolicyModel::SCOPE_PRIORITY:
                return isset($ticket['priority']) && trim((string) $ticket['priority']) !== ''
                    ? trim((string) $ticket['priority'])
                    : null;

            case SlaPolicyModel::SCOPE_PRODUCT:
                return !empty($ticket['product_id'])
                    ? (string) (int) $ticket['product_id']
                    : null;

            case SlaPolicyModel::SCOPE_CUSTOMER:
                return !empty($ticket['customer_id'])
                    ? (string) (int) $ticket['customer_id']
                    : null;

            case SlaPolicyModel::SCOPE_CUSTOMER_COMPANY:
                return !empty($ticket['customer_company_id'])
                    ? (string) (int) $ticket['customer_company_id']
                    : null;

            case SlaPolicyModel::SCOPE_TEAM:
                return !empty($ticket['team_id'])
                    ? (string) (int) $ticket['team_id']
                    : null;

            default:
                return null;
        }
    }

    protected function candidates()
    {
        if ($this->candidateCache !== null) {
            return $this->candidateCache;
        }

        try {
            $this->candidateCache = $this->policyModel->listPolicies(true);
        } catch (\Throwable $e) {
            log_message(
                'error',
                'Customer Support SLA policy candidate load error: ' . $e->getMessage()
            );
            $this->candidateCache = array();
        }

        return $this->candidateCache;
    }

    /**
     * Target minutes for one metric on a matched policy.
     *
     * @param array $policy
     * @param string $metric
     * @return int
     */
    public function targetMinutes(array $policy, $metric)
    {
        if (
            isset($policy['targets'][$metric]['target_minutes'])
        ) {
            return max(0, (int) $policy['targets'][$metric]['target_minutes']);
        }

        return 0;
    }

    /**
     * Warning threshold in working minutes before the deadline.
     * Metric-level threshold wins, then the policy setting, then 30 minutes.
     *
     * @param array $policy
     * @param string $metric
     * @return int
     */
    public function warningMinutes(array $policy, $metric)
    {
        if (
            isset($policy['targets'][$metric]['warning_minutes'])
            && $policy['targets'][$metric]['warning_minutes'] !== null
        ) {
            return max(0, (int) $policy['targets'][$metric]['warning_minutes']);
        }

        if (isset($policy['settings']['warning_minutes'])) {
            return max(0, (int) $policy['settings']['warning_minutes']);
        }

        return 30;
    }

    /**
     * Calendar id bound to the policy, or 0 for 24x7 timing.
     *
     * @param array $policy
     * @return int
     */
    public function calendarId(array $policy)
    {
        $timingMode = isset($policy['settings']['timing_mode'])
            ? (string) $policy['settings']['timing_mode']
            : '24X7';

        if ($timingMode !== 'BUSINESS_HOURS') {
            return 0;
        }

        return isset($policy['settings']['business_calendar_id'])
            ? (int) $policy['settings']['business_calendar_id']
            : 0;
    }

    /**
     * Scope summary string for the policy list UI.
     *
     * @param array $policy
     * @return string
     */
    public function describeScopes(array $policy)
    {
        $dimensions = $this->effectiveScopes($policy);

        if (empty($dimensions)) {
            return 'All tickets (default)';
        }

        $labels = array(
            SlaPolicyModel::SCOPE_PRIORITY => 'Priority',
            SlaPolicyModel::SCOPE_PRODUCT => 'Product',
            SlaPolicyModel::SCOPE_CUSTOMER => 'Customer',
            SlaPolicyModel::SCOPE_CUSTOMER_COMPANY => 'Company',
            SlaPolicyModel::SCOPE_TEAM => 'Team'
        );

        $parts = array();

        foreach ($dimensions as $type => $values) {
            $label = isset($labels[$type]) ? $labels[$type] : $type;
            $parts[] = $label . ': ' . implode(', ', $values);
        }

        return implode(' · ', $parts);
    }

    public function listCalendars($activeOnly = true)
    {
        return $this->calendarModel->listCalendars($activeOnly);
    }
}
