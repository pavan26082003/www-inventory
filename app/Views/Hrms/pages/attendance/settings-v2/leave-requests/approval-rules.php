<?php
$av2Records = array();
$av2CanManageApproval = !empty($av2_defaults_manage);
$requestTypes = array(
    array('value' => 'leave', 'label' => 'Leave'),
    array('value' => 'wfh', 'label' => 'Work from home'),
    array('value' => 'missing_punch', 'label' => 'Missing punch'),
    array('value' => 'attendance_correction', 'label' => 'Attendance correction'),
    array('value' => 'overtime', 'label' => 'Overtime'),
    array('value' => 'self_attendance_review', 'label' => 'Self attendance review'),
);
$reviewerRoles = array(
    array('value' => 'reporting_manager', 'label' => 'Reporting manager'),
    array('value' => 'department_head', 'label' => 'Department head'),
    array('value' => 'hr_admin', 'label' => 'HR administrator'),
);
$approvalFields = array(
    $av2Field('request_type', 'Request type', 'select', 'leave', array('options' => $requestTypes, 'required' => true)),
    $av2Field('reviewer_role', 'Primary reviewer role', 'select', 'reporting_manager', array('options' => $reviewerRoles, 'required' => true)),
    $av2Field('fallback_reviewer_role', 'Fallback reviewer role', 'select', 'hr_admin', array('options' => $reviewerRoles, 'required' => true)),
    $av2Field('approval_levels', 'Approval levels', 'select', '1', array(
        'options' => array(
            array('value' => '1', 'label' => '1 level'),
            array('value' => '2', 'label' => '2 levels'),
        ),
    )),
    $av2Field('require_reason', 'Require a reason', 'checkbox', true),
    $av2Field('require_evidence', 'Require supporting evidence', 'checkbox', false),
    $av2Field('minimum_notice_days', 'Minimum notice (days)', 'number', 0, array('min' => 0, 'max' => 366, 'step' => 1)),
    $av2Field('maximum_retroactive_days', 'Maximum retroactive days', 'number', 30, array('min' => 0, 'max' => 366, 'step' => 1)),
    $av2Field('allow_self_approval', 'Allow self-approval', 'checkbox', false),
    $av2Field('action_after_approval', 'Action after approval', 'select', 'apply_attendance', array(
        'options' => array(
            array('value' => 'apply_attendance', 'label' => 'Apply to attendance'),
            array('value' => 'notify_only', 'label' => 'Notify only'),
        ),
    )),
    $av2Field('active', 'Active', 'checkbox', true),
);
foreach (($rules ?? array()) as $row) {
    if (($row['rule_type'] ?? '') !== 'request_approval_policy') {
        continue;
    }
    $rec = $av2ScopeRecord($row, $av2Sets[(int) $row['rule_set_id']] ?? array());
    $c = is_array($row['config'] ?? null) ? $row['config'] : array();
    foreach ($approvalFields as $field) {
        $key = $field['key'];
        $v = $c[$key] ?? $field['default'];
        if ($key === 'approval_levels') {
            $rec[$key] = (string) max(1, min(2, (int) $v));
        } elseif ($field['type'] === 'checkbox') {
            $rec[$key] = !empty($v);
        } elseif ($field['type'] === 'number') {
            $rec[$key] = (int) $v;
        } else {
            $rec[$key] = (string) $v;
        }
    }
    if ($rec['rule_status'] === 'draft') {
        $rec['active'] = false;
    }
    $rec['read_only'] = $rec['read_only'] || !$av2CanManageApproval || $rec['rule_status'] !== 'draft';
    $av2Records[] = $rec;
}
$av2Definition = $av2DefinitionBase(
    'approval-rules',
    'Request & Approval Rules',
    'Reviewer routing and request constraints by type.',
    'clipboard-check',
    array(
        $av2Section('Effective dates', $av2ScopeFields),
        $av2Section('Request governance', $approvalFields),
    ),
    $av2Records,
    array(
        'can_manage' => $av2CanManageApproval,
        'note' => 'Review and edit draft approval configurations. Custom reviewer routing is not available for activation; existing Requests and Attendance Workbench approvals remain in use.',
    )
);
require __DIR__ . '/../partials/workspace.php';