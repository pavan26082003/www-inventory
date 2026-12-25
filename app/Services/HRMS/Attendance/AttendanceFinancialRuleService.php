<?php

namespace App\Services\HRMS\Attendance;

use App\Models\HRMS\HRMSOrganizationModel;
use App\Models\HRMS\HRMSPayrollModel;

/**
 * Attendance-linked deductions, bonuses and overtime policy administration.
 */
class AttendanceFinancialRuleService extends HRMSOrganizationModel
{
    private static $operators = array('gt', 'gte', 'lt', 'lte', 'eq');
    private static $methods = array('fixed', 'per_excess', 'hourly', 'minute', 'daily', 'salary_pct');
    private static $metrics = array(
        'late_count', 'late_minutes', 'early_count', 'early_minutes', 'shortfall_minutes',
        'half_day_count', 'absence_count', 'attendance_pct', 'approved_ot_minutes',
    );

    /**
     * @return array<int,array<string,mixed>>
     */
    public function listRules($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $types = array('attendance_deduction_rule', 'attendance_bonus_rule', 'overtime_policy');
        $rows = $this->getRules($brandId, $types);
        $out = array();
        foreach ($rows as $row) {
            $type = (string) ($row['rule_type'] ?? '');
            $kind = 'Overtime';
            if ($type === 'attendance_deduction_rule') {
                $kind = 'Deduction';
            } elseif ($type === 'attendance_bonus_rule') {
                $kind = 'Bonus';
            }
            $row['kind'] = $kind;
            $out[] = $row;
        }
        return $out;
    }

    /**
     * @param array<string,mixed> $payload
     * @return array<string,mixed>
     */
    public function saveFinancialRule($brandId, array $payload, int $actorId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $ruleType = strtolower(trim((string) ($payload['rule_type'] ?? '')));
        if ($ruleType === 'overtime_policy') throw new \RuntimeException('Use the existing overtime policy editor.');
        if (!in_array($ruleType, array('attendance_deduction_rule', 'attendance_bonus_rule'), true)) {
            throw new \RuntimeException('Unsupported financial rule type.');
        }
        $config = $this->normalizeFinancialConfig($payload['config'] ?? $payload);
        $this->validateFinancialConfig($config);
        $ruleId = (int) ($payload['id'] ?? ($payload['rule_id'] ?? 0));
        $status = 'draft';
        if (!empty($config['enabled']) || ($payload['status'] ?? '') === 'active') throw new \RuntimeException('Custom monetary rules may only be saved as disabled drafts in this release.');
        $config['enabled'] = 0;
        $ruleSetId = 0;
        if ($ruleId > 0) {
            $existing = $this->getRuleById($brandId, $ruleId);
            if (empty($existing) || ($existing['rule_type'] ?? '') !== $ruleType || ($existing['status'] ?? '') !== 'draft') throw new \RuntimeException('Select an existing draft of the same rule type.');
            $ruleSetId = (int) $existing['rule_set_id'];
            $set = $this->getRuleSetById($brandId, $ruleSetId);
            if (($set['scope_type'] ?? '') !== 'company' || ($set['status'] ?? '') !== 'draft') throw new \RuntimeException('Only company draft rules can be edited in this release.');
            $old = $this->decodeJson($existing['config_json'] ?? '{}');
            if (!empty($old['_template_id'])) $config['_template_id'] = $old['_template_id'];
            $config['_origin'] = 'customized';
            $payload['rule_code'] = $existing['rule_code'];
        }
        if ($ruleSetId <= 0) {
            $ruleSetId = $this->saveRuleSet($brandId, array(
                'rule_set_name' => $this->safeString($payload['rule_name'] ?? 'Attendance Financial Rule') . ' · Company',
                'scope_type' => 'company',
                'effective_from' => date('Y-m-d'),
                'status' => $status === 'active' ? 'active' : 'draft',
            ), $actorId);
        }
        $savedId = parent::saveRule($brandId, array(
            'id' => $ruleId,
            'rule_set_id' => $ruleSetId,
            'rule_type' => $ruleType,
            'rule_name' => $this->safeString($payload['rule_name'] ?? 'Attendance rule'),
            'rule_code' => $this->safeString($payload['rule_code'] ?? ''),
            'config' => $config,
            'status' => $status,
        ), $actorId);
        if ($savedId <= 0) {
            throw new \RuntimeException('Unable to save attendance financial rule.');
        }
        return array('rule_id' => $savedId, 'rule_set_id' => $ruleSetId);
    }

    /**
     * @param array<string,mixed>|int $ruleConfigOrId
     * @param array<string,mixed> $scenario
     * @return array<string,mixed>
     */
    public function preview($brandId, $ruleConfigOrId, array $scenario): array
    {
        $config = $this->resolveRuleConfig($brandId, $ruleConfigOrId);
        $metrics = is_array($scenario['metrics'] ?? null) ? $scenario['metrics'] : $scenario;
        $matches = $this->evaluateMetrics($metrics, $config);
        $amount = $matches ? $this->calculateAmount($config, $scenario) : 0.0;

        $metric = (string) ($config['metric'] ?? '');
        $threshold = (float) ($config['threshold'] ?? 0);
        $actual = (float) ($metrics[$metric] ?? 0);
        $excess = max(0.0, $actual - $threshold);
        $enabled = !empty($config['enabled']);
        $payable = ($matches && $enabled) ? $amount : 0.0;
        $explanation = sprintf(
            'Metric %s: observed %s, threshold %s, excess %s. Method %s @ %s. Calculated %s before limits%s.',
            $metric,
            (string) $actual,
            (string) $threshold,
            (string) $excess,
            (string) ($config['method'] ?? 'fixed'),
            (string) ($config['amount'] ?? 0),
            (string) $amount,
            $enabled ? '' : ' (rule disabled — payable 0)'
        );

        return array(
            'matches' => $matches,
            'amount' => $amount,
            'payable_amount' => $payable,
            'excess' => $excess,
            'observed' => $actual,
            'threshold' => $threshold,
            'enabled' => $enabled,
            'explanation' => $explanation,
            'config' => $config,
        );
    }

    /**
     * @param array<string,mixed> $metrics
     * @param array<string,mixed> $config
     */
    public function evaluateMetrics(array $metrics, array $config): bool
    {
        $parts = array();
        $parts[] = $this->evaluateSingleMetric($metrics, (string) ($config['metric'] ?? ''), (string) ($config['operator'] ?? 'gte'), $config['threshold'] ?? 0);
        $metric2 = trim((string) ($config['metric2'] ?? ''));
        if ($metric2 !== '') {
            $parts[] = $this->evaluateSingleMetric($metrics, $metric2, (string) ($config['operator2'] ?? 'gte'), $config['threshold2'] ?? 0);
        }
        if (count($parts) === 1) {
            return $parts[0];
        }
        $join = strtoupper(trim((string) ($config['join'] ?? 'AND')));
        return $join === 'OR' ? ($parts[0] || $parts[1]) : ($parts[0] && $parts[1]);
    }

    /**
     * @param array<string,mixed> $config
     * @param array<string,mixed> $scenario
     */
    public function calculateAmount(array $config, array $scenario): float
    {
        $method = strtolower(trim((string) ($config['method'] ?? 'fixed')));
        $amount = (float) ($config['amount'] ?? 0);
        $metrics = is_array($scenario['metrics'] ?? null) ? $scenario['metrics'] : $scenario;
        $base = (float) ($scenario['salary_' . ($config['salary_basis'] ?? 'basic')] ?? ($scenario['salary_amount'] ?? 0));

        $computed = 0.0;
        if ($method === 'fixed') {
            $computed = $amount;
        } elseif ($method === 'per_excess') {
            $metric = (string) ($config['metric'] ?? '');
            $threshold = (float) ($config['threshold'] ?? 0);
            $actual = (float) ($metrics[$metric] ?? 0);
            $excess = max(0.0, $actual - $threshold);
            $computed = $excess * $amount;
        } elseif ($method === 'hourly') {
            $computed = ((float) ($metrics[(string) ($config['metric'] ?? 'shortfall_minutes')] ?? 0) / 60.0) * $amount;
        } elseif ($method === 'minute') {
            $computed = (float) ($metrics[(string) ($config['metric'] ?? 'shortfall_minutes')] ?? 0) * $amount;
        } elseif ($method === 'daily') {
            $computed = (float) ($metrics[(string) ($config['metric'] ?? 'absence_count')] ?? 0) * $amount;
        } elseif ($method === 'salary_pct') {
            $computed = $base * ($amount / 100.0);
        }

        $max = (float) ($config['max_adjustment'] ?? 0);
        if ($max > 0) {
            $computed = min($computed, $max);
        }
        return round(max(0.0, $computed), 2);
    }

    /**
     * @param array<string,mixed> $metrics
     * @return array<string,mixed>
     */
    public function proposeAdjustments($brandId, int $userId, string $payrollMonth, array $metrics, int $actorId): array
    {
        throw new \RuntimeException('Custom financial adjustment execution is unavailable in this release.');
    }

    public function approveAdjustment($brandId, int $adjustmentId, int $actorId): bool
    {
        throw new \RuntimeException('Custom financial adjustment execution is unavailable in this release.');
    }

    public function rejectAdjustment($brandId, int $adjustmentId, int $actorId): bool
    {
        throw new \RuntimeException('Custom financial adjustment execution is unavailable in this release.');
    }

    /**
     * @return array<string,mixed>
     */
    public function pushApprovedToPayroll($brandId, int $adjustmentId, int $actorId): array
    {
        throw new \RuntimeException('Custom financial adjustment execution is unavailable in this release.');
    }

    /**
     * @param array<string,mixed> $config
     * @return array<string,mixed>
     */
    private function normalizeFinancialConfig(array $config): array
    {
        return array(
            'metric' => strtolower(trim((string) ($config['metric'] ?? 'late_count'))),
            'operator' => strtolower(trim((string) ($config['operator'] ?? 'gte'))),
            'threshold' => (float) ($config['threshold'] ?? 0),
            'join' => strtoupper(trim((string) ($config['join'] ?? 'AND'))),
            'metric2' => strtolower(trim((string) ($config['metric2'] ?? ''))),
            'operator2' => strtolower(trim((string) ($config['operator2'] ?? 'gte'))),
            'threshold2' => (float) ($config['threshold2'] ?? 0),
            'period' => strtolower(trim((string) ($config['period'] ?? 'monthly'))),
            'method' => strtolower(trim((string) ($config['method'] ?? 'fixed'))),
            'amount' => (float) ($config['amount'] ?? 0),
            'salary_basis' => strtolower(trim((string) ($config['salary_basis'] ?? 'none'))),
            'max_adjustment' => (float) ($config['max_adjustment'] ?? 0),
            'requires_approval' => !empty($config['requires_approval']) ? 1 : 0,
            'priority' => (int) ($config['priority'] ?? 50),
            'conflict_behavior' => strtolower(trim((string) ($config['conflict_behavior'] ?? 'skip_if_lop'))),
            'enabled' => !empty($config['enabled']) ? 1 : 0,
        );
    }

    /**
     * @param array<string,mixed> $config
     */
    private function validateFinancialConfig(array $config): void
    {
        if (!in_array($config['metric'], self::$metrics, true)) {
            throw new \RuntimeException('Unsupported metric.');
        }
        if ($config['metric2'] !== '' && !in_array($config['metric2'], self::$metrics, true)) {
            throw new \RuntimeException('Unsupported secondary metric.');
        }
        if (!in_array($config['operator'], self::$operators, true)) {
            throw new \RuntimeException('Unsupported operator.');
        }
        if ($config['operator2'] !== '' && !in_array($config['operator2'], self::$operators, true)) {
            throw new \RuntimeException('Unsupported secondary operator.');
        }
        if (!in_array($config['method'], self::$methods, true)) {
            throw new \RuntimeException('Unsupported calculation method.');
        }
    }

    /**
     * @param array<string,mixed> $metrics
     */
    private function evaluateSingleMetric(array $metrics, string $metric, string $operator, $threshold): bool
    {
        if ($metric === '') {
            return true;
        }
        $left = (float) ($metrics[$metric] ?? 0);
        $right = (float) $threshold;
        switch ($operator) {
            case 'gt':
                return $left > $right;
            case 'gte':
                return $left >= $right;
            case 'lt':
                return $left < $right;
            case 'lte':
                return $left <= $right;
            case 'eq':
                return abs($left - $right) < 0.00001;
            default:
                return false;
        }
    }

    /**
     * @param array<string,mixed>|int $ruleConfigOrId
     * @return array<string,mixed>
     */
    private function resolveRuleConfig($brandId, $ruleConfigOrId): array
    {
        if (is_array($ruleConfigOrId)) {
            return $this->normalizeFinancialConfig($ruleConfigOrId);
        }
        $rule = $this->getRuleById($brandId, (int) $ruleConfigOrId);
        if (empty($rule)) {
            throw new \RuntimeException('Rule not found.');
        }
        return $this->normalizeFinancialConfig(is_array($rule['config'] ?? null) ? $rule['config'] : $this->decodeJson($rule['config_json'] ?? '{}'));
    }

    /**
     * @param array<string,mixed> $metrics
     */
    private function evaluationKey($brandId, int $userId, string $month, int $ruleId, array $metrics): string
    {
        $payload = json_encode(array(
            'brand_id' => $brandId,
            'user_id' => $userId,
            'payroll_month' => $month,
            'rule_id' => $ruleId,
            'metrics' => $metrics,
        ));
        return hash('sha256', (string) $payload);
    }

    /**
     * @param array<string,mixed> $data
     */
    private function upsertFinancialAdjustment($brandId, array $data): int
    {
        if (!$this->tableExists('hrms_attendance_financial_adjustments')) {
            return 0;
        }
        $existing = $this->fetchOne(
            'SELECT id FROM hrms_attendance_financial_adjustments
             WHERE brand_id = ? AND user_id = ? AND payroll_month = ? AND rule_id = ? AND evaluation_key = ?
             LIMIT 1',
            array($brandId, (int) $data['user_id'], $data['payroll_month'], (int) $data['rule_id'], $data['evaluation_key'])
        );
        if (!empty($existing['id'])) {
            $this->updateRows('hrms_attendance_financial_adjustments', array(
                'amount' => $data['amount'],
                'status' => $data['status'],
                'metrics_json' => $data['metrics_json'],
                'updated_at' => $this->now(),
            ), array('id' => (int) $existing['id']));
            return (int) $existing['id'];
        }
        return $this->insertRow('hrms_attendance_financial_adjustments', array(
            'brand_id' => $brandId,
            'user_id' => (int) $data['user_id'],
            'payroll_month' => $data['payroll_month'],
            'rule_id' => (int) $data['rule_id'],
            'evaluation_key' => $data['evaluation_key'],
            'adjustment_type' => $data['adjustment_type'],
            'amount' => $data['amount'],
            'status' => $data['status'],
            'metrics_json' => $data['metrics_json'],
            'created_by_user_id' => $data['created_by_user_id'],
            'created_at' => $this->now(),
        ));
    }

    private function setAdjustmentStatus($brandId, int $adjustmentId, string $status, int $actorId): bool
    {
        if (!$this->tableExists('hrms_attendance_financial_adjustments')) {
            return false;
        }
        return $this->updateRows('hrms_attendance_financial_adjustments', array(
            'status' => $status,
            'reviewed_by_user_id' => $actorId > 0 ? $actorId : null,
            'reviewed_at' => $this->now(),
            'updated_at' => $this->now(),
        ), array('id' => $adjustmentId, 'brand_id' => $brandId));
    }

    private function isPayrollMonthLocked($brandId, string $month): bool
    {
        $month = $this->monthStart($month);
        if ($month === '') {
            return false;
        }
        if (!$this->tableExists('hrms_payroll_runs')) {
            return false;
        }
        $row = $this->fetchOne(
            "SELECT id FROM hrms_payroll_runs WHERE brand_id = ? AND payroll_month = ?
             AND status IN ('locked','sent_to_erp','erp_processing','paid','partially_paid','completed')
             LIMIT 1",
            array($brandId, $month)
        );
        return !empty($row);
    }

    private function monthStart(string $month): string
    {
        $month = trim($month);
        if ($month === '') {
            return '';
        }
        $ts = strtotime($month . '-01');
        if ($ts === false) {
            $ts = strtotime($month);
        }
        return $ts ? date('Y-m-01', $ts) : '';
    }

    private function tableExists(string $table): bool
    {
        $row = parent::fetchOne(
            'SELECT COUNT(*) AS c FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            array($table)
        );
        return (int) ($row['c'] ?? 0) > 0;
    }
}