<?php
$root = dirname(__DIR__, 2);
$files = array(
    $root . '/app/Models/HRMS/HRMSFieldTravelBudgetModel.php',
    $root . '/API/V1/HRMS/HRMSFieldOperationsApiController.php',
    $root . '/app/Views/Hrms/pages/field-operations-self.php',
    $root . '/app/Config/HRMS_Routes.php',
);
$text = implode("\n", array_map('file_get_contents', $files));
$checks = array('budget item table' => 'hrms_field_travel_budget_request_items', 'budget document table' => 'hrms_field_travel_budget_request_documents', 'server total recomputation' => 'normaliseBudgetItems', 'draft document ownership' => 'attachDraftDocuments', 'upload endpoint' => 'travel_budget_document_upload', 'remove endpoint' => 'travel_budget_document_remove', 'employee drawer items' => 'Estimated budget breakdown', 'employee upload control' => 'data-fo-self-budget-upload', 'claim separation' => 'Monthly Claims');
$failed = array(); foreach ($checks as $name => $needle) if (strpos($text, $needle) === false) $failed[] = $name;
echo 'Checks: ' . count($checks) . "\n"; if ($failed) { echo 'FAILED: ' . implode(', ', $failed) . "\n"; exit(1); } echo "PASS\n";
