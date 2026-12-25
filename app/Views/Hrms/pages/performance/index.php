<?php

// Compatibility dispatcher for old direct includes. Real controller routes now
// resolve to page-specific views; this file remains only for third-party/local
// extensions that still include the former entry point.
$section = isset($performance_initial_section) ? (string) $performance_initial_section : 'overview';
$map = array(
    'overview' => 'overview',
    'objectives' => 'kras_kpis',
    'team' => 'team_performance',
    'employee' => 'employee_performance',
    'reviews' => 'appraisals',
    'appraisal-detail' => 'appraisal_detail',
    'workbench' => 'workbench',
    'workbench-detail' => 'workbench_detail',
    'settings' => 'settings/overview',
);
$view = isset($map[$section]) ? $map[$section] : 'overview';
echo view('Hrms/pages/performance/' . $view, get_defined_vars());
