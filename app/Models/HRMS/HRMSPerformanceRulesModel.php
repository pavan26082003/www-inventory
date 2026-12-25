<?php

namespace App\Models\HRMS;

use Throwable;

/**
 * Brand-level performance scoring rules for Work Hive + Appraisals.
 * PHP 7.4 compatible.
 */
class HRMSPerformanceRulesModel extends HRMSBaseModel
{
    private $table = 'hrms_performance_rules';

    /** @var array<string, bool> */
    private $tableExistsCache = [];

    private $defaults = [
        'work_weight' => 0.60,
        'attendance_weight' => 0.40,
        'intern_conversion_min_combined' => 70,
        'probation_confirm_min_combined' => 65,
        'probation_extend_below' => 55,
        'promotion_min_combined' => 80,
        'probation_due_days' => 14,
        'intern_min_months' => 3,
        'default_appraisal_period_type' => 'monthly',
    ];

    public function tableReady(): bool
    {
        return $this->tableExists($this->table);
    }

    public function getDefaults(): array
    {
        return $this->defaults;
    }

    public function getRulesForBrand($brandId): array
    {
        $rules = $this->defaults;

        if (!$this->tableExists($this->table) || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return $rules;
        }

        try {
            $row = $this->fetchOne(
                "SELECT * FROM {$this->table} WHERE brand_id = ? LIMIT 1",
                [$brandId]
            );
        } catch (Throwable $e) {
            return $rules;
        }

        if (!is_array($row) || empty($row)) {
            return $rules;
        }

        foreach ($this->defaults as $key => $defaultValue) {
            if (!array_key_exists($key, $row) || $row[$key] === null || $row[$key] === '') {
                continue;
            }
            if ($key === 'default_appraisal_period_type') {
                $rules[$key] = strtolower(trim((string) $row[$key]));
                continue;
            }
            if ($key === 'probation_due_days' || $key === 'intern_min_months') {
                $rules[$key] = max(0, (int) $row[$key]);
                continue;
            }
            $rules[$key] = (float) $row[$key];
        }

        $rules = $this->normaliseWeights($rules);

        return $rules;
    }

    public function getPageData($brandId): array
    {
        $rules = $this->getRulesForBrand($brandId);

        return [
            'rules' => $rules,
            'defaults' => $this->defaults,
            'tables_ready' => $this->tableReady(),
            'period_type_options' => [
                'weekly' => 'Weekly',
                'monthly' => 'Monthly',
                'quarterly' => 'Quarterly',
                'half_yearly' => 'Half-Yearly',
                'yearly' => 'Yearly',
            ],
        ];
    }

    public function saveRules($brandId, int $userId, array $input): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            throw new \RuntimeException('Brand is required.');
        }

        if (!$this->tableExists($this->table)) {
            throw new \RuntimeException('Performance rules table is missing. Run database/hrms_performance_rules_schema.sql on hrms_db.');
        }

        $rules = $this->normaliseWeights([
            'work_weight' => $this->floatInput($input, 'work_weight', $this->defaults['work_weight']),
            'attendance_weight' => $this->floatInput($input, 'attendance_weight', $this->defaults['attendance_weight']),
            'intern_conversion_min_combined' => $this->boundedScore($input, 'intern_conversion_min_combined', $this->defaults['intern_conversion_min_combined']),
            'probation_confirm_min_combined' => $this->boundedScore($input, 'probation_confirm_min_combined', $this->defaults['probation_confirm_min_combined']),
            'probation_extend_below' => $this->boundedScore($input, 'probation_extend_below', $this->defaults['probation_extend_below']),
            'promotion_min_combined' => $this->boundedScore($input, 'promotion_min_combined', $this->defaults['promotion_min_combined']),
            'probation_due_days' => max(1, min(90, (int) ($input['probation_due_days'] ?? $this->defaults['probation_due_days']))),
            'intern_min_months' => max(1, min(36, (int) ($input['intern_min_months'] ?? $this->defaults['intern_min_months']))),
            'default_appraisal_period_type' => $this->periodTypeInput($input),
        ]);

        $now = $this->now();
        $existing = $this->fetchOne(
            "SELECT id FROM {$this->table} WHERE brand_id = ? LIMIT 1",
            [$brandId]
        );

        $payload = array_merge($rules, [
            'brand_id' => $brandId,
            'updated_by' => $userId > 0 ? $userId : null,
            'updated_at' => $now,
        ]);

        if (!empty($existing['id'])) {
            $this->updateRows($this->table, $payload, [
                'id' => (int) $existing['id'],
                'brand_id' => $brandId,
            ]);
        } else {
            $payload['created_at'] = $now;
            $this->insertRow($this->table, $payload);
        }

        return $rules;
    }

    public function combinedScore(float $workScore, float $attendanceScore, array $rules): float
    {
        $workWeight = (float) ($rules['work_weight'] ?? $this->defaults['work_weight']);
        $attendanceWeight = (float) ($rules['attendance_weight'] ?? $this->defaults['attendance_weight']);

        return round(($workScore * $workWeight) + ($attendanceScore * $attendanceWeight), 2);
    }

    public function scoreWeightLabels(array $rules): array
    {
        $workPct = (int) round(((float) ($rules['work_weight'] ?? 0.60)) * 100);
        $attPct = (int) round(((float) ($rules['attendance_weight'] ?? 0.40)) * 100);

        return [
            ['label' => 'Work Hive progress', 'points' => $workPct],
            ['label' => 'Attendance composite', 'points' => $attPct],
            ['label' => 'Attendance regularity', 'points' => 30],
            ['label' => 'Punctuality', 'points' => 15],
            ['label' => 'No absence / LOP', 'points' => 15],
            ['label' => 'Leave discipline', 'points' => 10],
            ['label' => 'Overtime support', 'points' => 10],
            ['label' => 'Sunday / weekly-off support', 'points' => 10],
            ['label' => 'No missed punches', 'points' => 5],
            ['label' => 'No manual correction dependency', 'points' => 5],
        ];
    }

    private function normaliseWeights(array $rules): array
    {
        $work = max(0, min(1, (float) ($rules['work_weight'] ?? $this->defaults['work_weight'])));
        $attendance = max(0, min(1, (float) ($rules['attendance_weight'] ?? $this->defaults['attendance_weight'])));
        $sum = $work + $attendance;

        if ($sum <= 0) {
            $rules['work_weight'] = $this->defaults['work_weight'];
            $rules['attendance_weight'] = $this->defaults['attendance_weight'];
            return $rules;
        }

        if (abs($sum - 1.0) > 0.0001) {
            $rules['work_weight'] = round($work / $sum, 4);
            $rules['attendance_weight'] = round($attendance / $sum, 4);
        } else {
            $rules['work_weight'] = round($work, 4);
            $rules['attendance_weight'] = round($attendance, 4);
        }

        return $rules;
    }

    private function floatInput(array $input, string $key, float $default): float
    {
        if (!isset($input[$key]) || $input[$key] === '') {
            return $default;
        }

        return (float) $input[$key];
    }

    private function boundedScore(array $input, string $key, float $default): float
    {
        $value = $this->floatInput($input, $key, $default);
        return max(0, min(100, round($value, 2)));
    }

    private function periodTypeInput(array $input): string
    {
        $allowed = ['weekly', 'monthly', 'quarterly', 'half_yearly', 'yearly'];
        $type = strtolower(trim((string) ($input['default_appraisal_period_type'] ?? $this->defaults['default_appraisal_period_type'])));

        return in_array($type, $allowed, true) ? $type : $this->defaults['default_appraisal_period_type'];
    }

    private function tableExists(string $table): bool
    {
        if (isset($this->tableExistsCache[$table])) {
            return $this->tableExistsCache[$table];
        }

        $safe = $this->db->real_escape_string($table);
        $result = $this->db->query("SHOW TABLES LIKE '{$safe}'");
        $exists = $result && $result->num_rows > 0;
        if ($result) {
            $result->free();
        }

        $this->tableExistsCache[$table] = $exists;

        return $exists;
    }
}
