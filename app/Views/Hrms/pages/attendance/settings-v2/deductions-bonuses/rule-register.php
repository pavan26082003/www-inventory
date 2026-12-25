<?php
$av2Records = array();
$av2CanManageRules = !empty($can_manage_organization_rules) && !empty($av2_defaults_manage);
$otDefaults = \App\Services\HRMS\Attendance\AttendanceStandardPolicies::overtime();
$otFields = array();
foreach (array(
    'minimum_overtime_minutes' => 'Minimum eligible overtime (minutes)',
    'rounding_interval_minutes' => 'Rounding interval (minutes; 0 = none)',
    'max_overtime_minutes_per_day' => 'Daily maximum (minutes; 0 = no cap)',
    'full_day_min_minutes' => 'Full-day minimum work (minutes)',
) as $k => $label) {
    $otFields[] = $av2Field($k, $label, 'number', (int) $otDefaults[$k], array('min' => $k === 'full_day_min_minutes' ? 1 : 0, 'max' => 1440, 'step' => 1, 'required' => true, 'when' => array('kind' => array('Overtime'))));
}
foreach (array('hourly_multiplier' => 'Hourly multiplier', 'full_day_multiplier' => 'Full-day multiplier') as $k => $label) {
    $otFields[] = $av2Field($k, $label, 'number', (float) $otDefaults[$k], array('min' => 1, 'max' => 100, 'step' => 0.01, 'required' => true, 'when' => array('kind' => array('Overtime'))));
}
$otFields[] = $av2Field('rounding_method', 'Rounding method', 'select', 'down', array(
    'when' => array('kind' => array('Overtime')),
    'options' => array(
        array('value' => 'down', 'label' => 'Round down'),
        array('value' => 'nearest', 'label' => 'Nearest'),
        array('value' => 'up', 'label' => 'Round up'),
    ),
));
foreach (array(
    'overtime_enabled' => 'Enable overtime',
    'full_day_allow_week_off' => 'Full-day overtime on weekly off',
    'full_day_allow_holiday' => 'Full-day overtime on holidays',
    'retroactive_requests_allowed' => 'Allow retrospective overtime requests',
) as $k => $label) {
    $otFields[] = $av2Field($k, $label, 'checkbox', !empty($otDefaults[$k]), array('when' => array('kind' => array('Overtime'))));
}
$metricOptions = array(
    array('value' => 'late_count', 'label' => 'Late count'),
    array('value' => 'late_minutes', 'label' => 'Late minutes'),
    array('value' => 'early_count', 'label' => 'Early exit count'),
    array('value' => 'early_minutes', 'label' => 'Early exit minutes'),
    array('value' => 'shortfall_minutes', 'label' => 'Shortfall minutes'),
    array('value' => 'half_day_count', 'label' => 'Half-day count'),
    array('value' => 'absence_count', 'label' => 'Absence count'),
    array('value' => 'attendance_pct', 'label' => 'Attendance percentage'),
    array('value' => 'approved_ot_minutes', 'label' => 'Approved OT minutes'),
);
$operatorOptions = array(
    array('value' => 'gt', 'label' => 'Greater than'),
    array('value' => 'gte', 'label' => 'At least'),
    array('value' => 'eq', 'label' => 'Equal to'),
    array('value' => 'lte', 'label' => 'At most'),
    array('value' => 'lt', 'label' => 'Less than'),
);
$methodOptions = array(
    array('value' => 'fixed', 'label' => 'Fixed amount'),
    array('value' => 'per_excess', 'label' => 'Per excess occurrence'),
    array('value' => 'hourly', 'label' => 'Hourly rate'),
    array('value' => 'minute', 'label' => 'Per minute'),
    array('value' => 'daily', 'label' => 'Daily rate'),
    array('value' => 'salary_pct', 'label' => 'Salary percentage'),
);
$monetaryWhen = array('kind' => array('Deduction', 'Bonus'));
$financialFields = array(
    $av2Field('kind', 'Rule kind', 'select', 'Deduction', array('options' => array(
        array('value' => 'Deduction', 'label' => 'Deduction'),
        array('value' => 'Bonus', 'label' => 'Bonus'),
        array('value' => 'Overtime', 'label' => 'Overtime'),
    ))),
    $av2Field('metric', 'Metric', 'select', 'late_count', array('options' => $metricOptions, 'when' => $monetaryWhen)),
    $av2Field('operator', 'Operator', 'select', 'gte', array('options' => $operatorOptions, 'when' => $monetaryWhen)),
    $av2Field('threshold', 'Threshold', 'number', 0, array('min' => 0, 'max' => 1000000, 'step' => 0.01, 'when' => $monetaryWhen)),
    $av2Field('join', 'Second condition', 'select', 'AND', array(
        'when' => $monetaryWhen,
        'options' => array(
            array('value' => 'AND', 'label' => 'AND'),
            array('value' => 'OR', 'label' => 'OR'),
            array('value' => 'NONE', 'label' => 'None'),
        ),
    )),
    $av2Field('metric2', 'Second metric', 'select', '', array('options' => array_merge(array(array('value' => '', 'label' => 'Not used')), $metricOptions), 'when' => array('kind' => array('Deduction', 'Bonus'), 'join' => array('AND', 'OR')))),
    $av2Field('operator2', 'Second operator', 'select', 'gte', array('options' => $operatorOptions, 'when' => array('kind' => array('Deduction', 'Bonus'), 'join' => array('AND', 'OR')))),
    $av2Field('threshold2', 'Second threshold', 'number', 0, array('min' => 0, 'max' => 1000000, 'step' => 0.01, 'when' => array('kind' => array('Deduction', 'Bonus'), 'join' => array('AND', 'OR')))),
    $av2Field('period', 'Evaluation period', 'select', 'monthly', array(
        'when' => $monetaryWhen,
        'options' => array(
            array('value' => 'daily', 'label' => 'Daily'),
            array('value' => 'weekly', 'label' => 'Weekly'),
            array('value' => 'monthly', 'label' => 'Monthly'),
        ),
    )),
    $av2Field('method', 'Calculation method', 'select', 'fixed', array('options' => $methodOptions, 'when' => $monetaryWhen)),
    $av2Field('amount', 'Amount / rate / percentage', 'number', 0, array('min' => 0, 'max' => 1000000, 'step' => 0.01, 'when' => $monetaryWhen)),
    $av2Field('salary_basis', 'Salary basis', 'select', 'none', array(
        'when' => array('kind' => array('Deduction', 'Bonus'), 'method' => array('salary_pct')),
        'options' => array(
            array('value' => 'none', 'label' => 'Not selected'),
            array('value' => 'basic', 'label' => 'Basic salary'),
            array('value' => 'gross', 'label' => 'Gross salary'),
        ),
    )),
    $av2Field('max_adjustment', 'Maximum adjustment (0 = no cap)', 'number', 0, array('min' => 0, 'max' => 1000000, 'step' => 0.01, 'when' => $monetaryWhen)),
    $av2Field('requires_approval', 'Proposed amounts require approval before payroll', 'checkbox', true, array('when' => $monetaryWhen)),
    $av2Field('priority', 'Priority (lower runs first)', 'number', 50, array('min' => 0, 'max' => 999, 'step' => 1, 'when' => $monetaryWhen)),
    $av2Field('conflict_behavior', 'When employee has loss of pay', 'select', 'skip_if_lop', array(
        'when' => $monetaryWhen,
        'options' => array(
            array('value' => 'skip_if_lop', 'label' => 'Skip rule'),
            array('value' => 'apply', 'label' => 'Apply anyway'),
        ),
    )),
    $av2Field('enabled', 'Rule enabled for payroll evaluation', 'checkbox', false, array('when' => $monetaryWhen)),
    $av2Field('active', 'Active (draft rules never generate payroll)', 'checkbox', true),
);
$mapFinancial = static function (array $c): array {
    $join = strtoupper(trim((string) ($c['join'] ?? 'AND')));
    if ($join === 'NONE' || trim((string) ($c['metric2'] ?? '')) === '') {
        $join = 'NONE';
    }
    return array(
        'metric' => (string) ($c['metric'] ?? 'late_count'),
        'operator' => (string) ($c['operator'] ?? 'gte'),
        'threshold' => (float) ($c['threshold'] ?? 0),
        'join' => $join,
        'metric2' => (string) ($c['metric2'] ?? ''),
        'operator2' => (string) ($c['operator2'] ?? 'gte'),
        'threshold2' => (float) ($c['threshold2'] ?? 0),
        'period' => (string) ($c['period'] ?? 'monthly'),
        'method' => (string) ($c['method'] ?? 'fixed'),
        'amount' => (float) ($c['amount'] ?? 0),
        'salary_basis' => (string) ($c['salary_basis'] ?? 'none'),
        'max_adjustment' => (float) ($c['max_adjustment'] ?? 0),
        'requires_approval' => !empty($c['requires_approval']),
        'priority' => (int) ($c['priority'] ?? 50),
        'conflict_behavior' => (string) ($c['conflict_behavior'] ?? 'skip_if_lop'),
        'enabled' => !empty($c['enabled']),
    );
};
foreach (($rules ?? array()) as $row) {
    $type = (string) ($row['rule_type'] ?? '');
    if (!in_array($type, array('overtime_policy', 'attendance_deduction_rule', 'attendance_bonus_rule'), true)) {
        continue;
    }
    $rec = $av2ScopeRecord($row, $av2Sets[(int) $row['rule_set_id']] ?? array());
    $raw = is_array($row['config'] ?? null) ? $row['config'] : array();
    if ($type === 'overtime_policy') {
        $c = \App\Models\HRMS\HRMSOrganizationModel::normalizeOvertimePolicyConfig($raw);
        foreach ($otFields as $field) {
            $key = $field['key'];
            $v = $c[$key] ?? $field['default'];
            $rec[$key] = $field['type'] === 'checkbox' ? !empty($v) : ($field['type'] === 'number' ? (float) $v : (string) $v);
        }
        $rec['kind'] = 'Overtime';
        $rec['read_only'] = $rec['read_only'] || !$av2CanManageRules;
    } else {
        $c = $mapFinancial($raw);
        foreach ($financialFields as $field) {
            $key = $field['key'];
            if ($key === 'kind' || $key === 'active') {
                continue;
            }
            $v = $c[$key] ?? $field['default'];
            if ($field['type'] === 'checkbox') {
                $rec[$key] = !empty($v);
            } elseif ($field['type'] === 'number') {
                $rec[$key] = (float) $v;
            } else {
                $rec[$key] = (string) $v;
            }
        }
        $rec['kind'] = $type === 'attendance_bonus_rule' ? 'Bonus' : 'Deduction';
        $rec['read_only'] = $rec['read_only'] || empty($av2_defaults_manage) || $rec['rule_status'] !== 'draft';
        if ($rec['rule_status'] === 'draft') {
            $rec['active'] = false;
        }
    }
    $av2Records[] = $rec;
}
$av2Definition = $av2DefinitionBase(
    'financial-rules',
    'Rule Register',
    'Deductions, bonuses and overtime policies.',
    'wallet',
    array(
        $av2Section('Effective dates', $av2ScopeFields),
        $av2Section('Rule definition', $financialFields),
        $av2Section('Overtime eligibility & calculation', $otFields),
    ),
    $av2Records,
    array(
        'filter' => true,
        'preview' => 'financial',
        'can_manage' => $av2CanManageRules,
        'shared_policy' => false,
        'note' => 'Deduction and bonus rules can be reviewed and saved as disabled drafts only. Payroll execution is unavailable in this release. Overtime continues through the existing approved-hours workflow.',
    )
);
require __DIR__ . '/../partials/workspace.php';