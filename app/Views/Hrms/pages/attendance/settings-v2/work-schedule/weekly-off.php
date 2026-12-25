<?php
$av2Records = [];
$av2MapWeeklyOffs = static function (array $items): ?array {
    // Promote simple weekly_offs[] into primary + Saturday pattern when safe.
    $days = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            return null;
        }
        $day = strtolower(trim((string) ($item['day'] ?? '')));
        if ($day === '') {
            return null;
        }
        $week = $item['week'] ?? 'all';
        if (is_array($week)) {
            $nums = array_values(array_unique(array_map('intval', $week)));
            sort($nums);
            if ($nums === [1, 3]) {
                $week = '1_3';
            } elseif ($nums === [2, 4]) {
                $week = '2_4';
            } elseif ($nums === [1, 2, 3, 4, 5] || $nums === [1, 2, 3, 4]) {
                $week = 'all';
            } else {
                return null;
            }
        } else {
            $week = strtolower(trim((string) $week));
            if ($week === '*' || $week === '' || $week === null) {
                $week = 'all';
            }
            if (!in_array($week, ['all', '1_3', '2_4'], true)) {
                return null;
            }
        }
        if (isset($days[$day])) {
            return null;
        }
        $days[$day] = $week;
    }
    if (!$days) {
        return null;
    }
    $primary = null;
    $saturday = 'none';
    foreach ($days as $day => $week) {
        if ($day === 'saturday') {
            if ($week === 'all') {
                // Saturday-all can be primary (if alone) or saturday_rule.
                continue;
            }
            if (!in_array($week, ['1_3', '2_4'], true)) {
                return null;
            }
            $saturday = $week;
            continue;
        }
        if ($week !== 'all') {
            return null;
        }
        if ($primary !== null) {
            return null;
        }
        $primary = $day;
    }
    if (isset($days['saturday']) && $days['saturday'] === 'all') {
        if ($primary === null) {
            $primary = 'saturday';
        } elseif ($saturday === 'none') {
            $saturday = 'all';
        } else {
            return null;
        }
    }
    if ($primary === null) {
        return null;
    }
    return ['primary' => $primary, 'saturday' => $saturday];
};
$av2SummarizeWeeklyOffs = static function (array $items): string {
    $parts = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }
        $day = ucfirst(strtolower(trim((string) ($item['day'] ?? 'day'))));
        $week = $item['week'] ?? 'all';
        if (is_array($week)) {
            $week = implode(',', array_map('strval', $week));
        }
        $week = strtolower(trim((string) $week));
        if ($week === '' || $week === '*' || $week === 'all') {
            $parts[] = $day . ' (all weeks)';
        } else {
            $parts[] = $day . ' (weeks ' . $week . ')';
        }
    }
    return $parts ? implode('; ', $parts) : 'Custom weekly_offs pattern';
};
foreach (($rules ?? []) as $row) {
    if ($row['rule_type'] !== 'weekly_off_policy') continue;
    $c = $row['config'] ?? []; $rec = $av2ScopeRecord($row,$av2Sets[(int)$row['rule_set_id']] ?? []);
    $rec['custom_weekly_draft'] = !empty($c['_custom_weekly_draft']);
    $rec['primary'] = (string)($c['primary_weekly_off'] ?? 'sunday'); $rec['saturday'] = (string)($c['saturday_rule'] ?? 'none'); $rec['paid'] = !array_key_exists('paid_weekly_off',$c) || !empty($c['paid_weekly_off']);
    if (!empty($c['weekly_offs']) && is_array($c['weekly_offs'])) {
        $mapped = $av2MapWeeklyOffs($c['weekly_offs']);
        if ($mapped) {
            $rec['primary'] = $mapped['primary'];
            $rec['saturday'] = $mapped['saturday'];
            $rec['legacy_promoted'] = true;
            $rec['legacy_note'] = 'This policy used the richer weekly_offs contract. It matches the simplified editor, so saving here will store the primary day + Saturday pattern going forward.';
        } else {
            $rec['read_only'] = true;
            $rec['legacy_note'] = 'Read-only richer weekly_offs pattern: ' . $av2SummarizeWeeklyOffs($c['weekly_offs']) . '. Create a new simplified policy with a later effective date if you need to change rest days here.';
        }
    }
    $av2Records[] = $rec;
}
$av2Definition = $av2DefinitionBase('weekly-off','Weekly Off','Manage weekly rest and Saturday patterns.','calendar-days',[
    $av2Section('Effective dates',$av2ScopeFields),
    $av2Section('Weekly schedule',[
        $av2Field('name','Policy name','text','Weekly Off Policy',['required'=>true,'when'=>['rule_status'=>['draft']]]),
        $av2Field('primary','Primary weekly off','select','sunday',['options'=>['monday','tuesday','wednesday','thursday','friday','saturday','sunday']]),
        $av2Field('saturday','Saturday pattern','select','none',['options'=>[['value'=>'none','label'=>'No additional Saturday off'],['value'=>'all','label'=>'All Saturdays'],['value'=>'2_4','label'=>'2nd and 4th Saturday'],['value'=>'1_3','label'=>'1st and 3rd Saturday']]]),
        $av2Field('paid','Paid weekly off','checkbox',true),
    ]),
],$av2Records,['note'=>'Standard patterns are saved as editable configurations. Save Draft does not change attendance. Activate a reviewed pattern with a new effective date; complex legacy rotations remain protected.']);
require __DIR__.'/../partials/workspace.php';
