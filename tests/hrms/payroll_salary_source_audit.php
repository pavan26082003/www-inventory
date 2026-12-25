<?php

/** Read-only inventory of possible approved salary sources for missing employees. */
declare(strict_types=1);

$root = dirname(__DIR__, 2);
define('FCPATH', $root . DIRECTORY_SEPARATOR);
chdir(FCPATH);
require_once FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';

$db = \Config\HRMS_Database::connect();
$brandId = max(1, (int) ($argv[1] ?? 1));
$payroll = new \App\Models\HRMS\HRMSPayrollModel();
$salaryPage = $payroll->getSalaryStructurePageData($brandId);
$employees = $payroll->getStandalonePayrollReadinessEmployees($brandId, '2026-10-01');
$missing = array_values(array_filter($employees, static function (array $row): bool {
    return (int) ($row['salary_structure_id'] ?? 0) <= 0;
}));
$columns = array();
$result = $db->query("SELECT TABLE_NAME, COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND (COLUMN_NAME LIKE '%salary%' OR COLUMN_NAME LIKE '%ctc%' OR COLUMN_NAME LIKE '%compensation%' OR COLUMN_NAME LIKE '%gross%' OR COLUMN_NAME LIKE '%offer_id%' OR COLUMN_NAME LIKE '%onboarding_id%') ORDER BY TABLE_NAME, ORDINAL_POSITION");
while ($result && ($row = $result->fetch_assoc())) {
    $columns[$row['TABLE_NAME']][] = $row['COLUMN_NAME'];
}
$tables = array();
foreach (array('hrms_salary_templates', 'hrms_recruitment_offers', 'hrms_recruitment_onboarding', 'hrms_recruitment_applications', 'hrms_recruitment_handoffs', 'hrms_rec_v2_offers', 'hrms_rec_v2_onboarding_cases', 'hrms_onboarding_records', 'hrms_users') as $table) {
    $result = $db->query("SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '" . $db->real_escape_string($table) . "' ORDER BY ORDINAL_POSITION");
    $tables[$table] = array();
    while ($result && ($row = $result->fetch_assoc())) {
        $tables[$table][] = $row['COLUMN_NAME'];
    }
}
$report = array(
    'database' => $db->query('SELECT DATABASE() name')->fetch_assoc()['name'] ?? '',
    'environment' => defined('ENVIRONMENT') ? ENVIRONMENT : 'unknown',
    'brand_id' => $brandId,
    'missing_count' => count($missing),
    'salary_page_stats' => $salaryPage['stats'] ?? array(),
    'missing_employees' => array_map(static function (array $row): array {
        return array('id' => (int) $row['employee_id'], 'code' => (string) $row['employee_code'], 'name' => (string) $row['display_name']);
    }, $missing),
    'potential_source_columns' => $columns,
    'relevant_table_columns' => $tables,
);
$result = $db->query('SELECT id, template_name, template_code, monthly_gross, status FROM hrms_salary_templates WHERE brand_id = ' . $brandId . ' ORDER BY id');
$report['salary_templates'] = array();
while ($result && ($row = $result->fetch_assoc())) {
    $report['salary_templates'][] = $row;
}
$ids = implode(',', array_map(static function (array $row): int { return (int) $row['employee_id']; }, $missing));
if ($ids !== '') {
    $result = $db->query('SELECT u.id, u.employee_code, u.recruited_from_candidate_id, u.joining_date, u.employment_type, u.status, u.department_id, u.designation_id FROM hrms_users u WHERE u.brand_id = ' . $brandId . ' AND u.id IN (' . $ids . ') ORDER BY u.id');
    $report['missing_user_links'] = array();
    while ($result && ($row = $result->fetch_assoc())) {
        $report['missing_user_links'][] = $row;
    }
    $candidateIds = array_values(array_filter(array_map(static function (array $row): int { return (int) $row['recruited_from_candidate_id']; }, $report['missing_user_links'])));
    if ($candidateIds) {
        $result = $db->query('SELECT id, candidate_id, offered_ctc, offer_status, approval_status, currency_code, joining_date FROM hrms_recruitment_offers WHERE brand_id = ' . $brandId . ' AND candidate_id IN (' . implode(',', $candidateIds) . ') ORDER BY candidate_id, id DESC');
        $report['linked_recruitment_offers'] = array();
        while ($result && ($row = $result->fetch_assoc())) {
            $report['linked_recruitment_offers'][] = $row;
        }
    }
    foreach (array(
        'hrms_recruitment_handoffs' => array('employee_id', 'id, employee_id, offer_id, status'),
        'hrms_rec_v2_onboarding_cases' => array('employee_user_id', 'id, employee_user_id, offer_id, status'),
        'hrms_onboarding_records' => array('converted_user_id', 'id, converted_user_id, offer_id, onboarding_status'),
    ) as $table => $definition) {
        list($column, $select) = $definition;
        $result = $db->query('SELECT ' . $select . ' FROM ' . $table . ' WHERE brand_id = ' . $brandId . ' AND ' . $column . ' IN (' . $ids . ')');
        $report['linked_' . $table] = array();
        while ($result && ($row = $result->fetch_assoc())) {
            $report['linked_' . $table][] = $row;
        }
    }
}
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL;
