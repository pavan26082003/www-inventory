<?php
$setupToday = date('Y-m-d');
$setupPendingDocs = 0;
foreach ($documents as $setupDocument) {
    $setupDocStatus = strtolower(trim((string) ($setupDocument['verification_status'] ?? 'pending')));
    if (!in_array($setupDocStatus, array('verified', 'rejected'), true)) {
        $setupPendingDocs++;
    }
}
$setupDestination = null;
foreach ($bankAccounts as $setupBank) {
    if (!empty($setupBank['is_primary_payroll'])) {
        $setupDestination = $setupBank;
        break;
    }
}
$setupBankSelected = is_array($setupDestination);
$setupBankVerified = $setupBankSelected && strtolower((string) ($setupDestination['verification_status'] ?? '')) === 'verified';
$setupStatutoryStatus = strtolower((string) ($statutoryProfile['status'] ?? 'not_configured'));
$setupStatutoryReady = in_array($setupStatutoryStatus, array('ready', 'active'), true);
$setupActiveSalary = null;
$setupDraftSalary = null;
foreach ($salaryStructures as $setupStructure) {
    $setupFrom = (string) ($setupStructure['effective_from'] ?? '');
    $setupTo = (string) ($setupStructure['effective_to'] ?? '');
    if (($setupStructure['status'] ?? '') === 'draft' && !$setupDraftSalary) {
        $setupDraftSalary = $setupStructure;
    }
    if (($setupStructure['status'] ?? '') === 'active' && $setupFrom !== '' && $setupFrom <= $setupToday && ($setupTo === '' || $setupTo >= $setupToday)) {
        $setupActiveSalary = $setupStructure;
        break;
    }
}
$setupSections = array();
$factorDocumentsAvailable = !isset($factorDocumentsAvailable) ? true : !empty($factorDocumentsAvailable);
$factorBankAvailable = !isset($factorBankAvailable) ? true : !empty($factorBankAvailable);
$factorStatutoryAvailable = !isset($factorStatutoryAvailable) ? true : !empty($factorStatutoryAvailable);
$factorDocumentsMessage = isset($factorDocumentsMessage) ? (string) $factorDocumentsMessage : '';
$factorBankMessage = isset($factorBankMessage) ? (string) $factorBankMessage : '';
$factorStatutoryMessage = isset($factorStatutoryMessage) ? (string) $factorStatutoryMessage : '';

if (!empty($canViewDocuments)) {
    if (!$factorIdentityLinked) {
        $setupDocState = 'Identity Linking Required';
        $setupDocReady = false;
        $setupDocApplicable = false;
        $setupDocSummary = 'Link a verified Factor identity before uploading documents';
    } elseif (!empty($factorDocumentsDenied)) {
        $setupDocState = function_exists('er1_factor_failure_label') ? er1_factor_failure_label($factorDocumentsMessage) : 'Access Restricted';
        $setupDocReady = false;
        $setupDocApplicable = true;
        $setupDocSummary = $factorDocumentsMessage !== '' ? $factorDocumentsMessage : 'You do not have permission to read this sensitive data.';
    } elseif (!$factorDocumentsAvailable) {
        $setupDocLabel = function_exists('er1_factor_failure_label') ? er1_factor_failure_label($factorDocumentsMessage) : 'Access Restricted';
        $setupDocState = $setupDocLabel !== 'Access Restricted' ? $setupDocLabel : 'Integration Unavailable';
        $setupDocReady = false;
        $setupDocApplicable = true;
        $setupDocSummary = $factorDocumentsMessage !== '' ? $factorDocumentsMessage : 'Factor documents API unavailable';
    } elseif (!$documents) {
        $setupDocState = 'Missing';
        $setupDocReady = false;
        $setupDocApplicable = true;
        $setupDocSummary = 'No employee documents uploaded';
    } elseif ($setupPendingDocs > 0) {
        $setupDocState = 'Needs Review';
        $setupDocReady = false;
        $setupDocApplicable = true;
        $setupDocSummary = count($documents) . ' documents · ' . $setupPendingDocs . ' pending verification';
    } else {
        $setupDocState = 'Ready';
        $setupDocReady = true;
        $setupDocApplicable = true;
        $setupDocSummary = count($documents) . ' documents';
    }
    $setupSections[] = array('key' => 'documents', 'title' => 'Documents', 'state' => $setupDocState, 'ready' => $setupDocReady, 'applicable' => $setupDocApplicable, 'summary' => $setupDocSummary);
}
if (!empty($canViewBank)) {
    if (!$factorIdentityLinked) {
        $setupBankState = 'Identity Linking Required';
        $setupBankReady = false;
        $setupBankApplicable = false;
        $setupBankSummary = 'Link a verified Factor identity before adding a bank account';
    } elseif (!empty($factorBankDenied)) {
        $setupBankState = function_exists('er1_factor_failure_label') ? er1_factor_failure_label($factorBankMessage) : 'Access Restricted';
        $setupBankReady = false;
        $setupBankApplicable = true;
        $setupBankSummary = $factorBankMessage !== '' ? $factorBankMessage : 'You do not have permission to read this sensitive data.';
    } elseif (!$factorBankAvailable) {
        $setupBankLabel = function_exists('er1_factor_failure_label') ? er1_factor_failure_label($factorBankMessage) : 'Access Restricted';
        $setupBankState = $setupBankLabel !== 'Access Restricted' ? $setupBankLabel : 'Integration Unavailable';
        $setupBankReady = false;
        $setupBankApplicable = true;
        $setupBankSummary = $factorBankMessage !== '' ? $factorBankMessage : 'Factor bank API unavailable';
    } elseif (!$setupBankSelected) {
        $setupBankState = 'Missing';
        $setupBankReady = false;
        $setupBankApplicable = true;
        $setupBankSummary = 'Payroll account not selected';
    } elseif (!$setupBankVerified) {
        $setupBankState = 'Needs Review';
        $setupBankReady = false;
        $setupBankApplicable = true;
        $setupBankSummary = 'Payroll account selected · verification pending';
    } else {
        $setupBankState = 'Ready';
        $setupBankReady = true;
        $setupBankApplicable = true;
        $setupBankSummary = 'Payroll account selected';
    }
    $setupSections[] = array('key' => 'bank', 'title' => 'Bank Details', 'state' => $setupBankState, 'ready' => $setupBankReady, 'applicable' => $setupBankApplicable, 'summary' => $setupBankSummary);
}
if (!empty($canViewStatutory)) {
    if ($factorIdentityLinked && !empty($factorStatutoryDenied)) {
        $setupTaxState = function_exists('er1_factor_failure_label') ? er1_factor_failure_label($factorStatutoryMessage) : 'Access Restricted';
        $setupTaxReady = false;
        $setupTaxSummary = $factorStatutoryMessage !== '' ? $factorStatutoryMessage : 'You do not have permission to read this sensitive data.';
    } elseif ($factorIdentityLinked && !$factorStatutoryAvailable && $factorStatutoryMessage !== '') {
        $setupTaxLabel = function_exists('er1_factor_failure_label') ? er1_factor_failure_label($factorStatutoryMessage) : 'Access Restricted';
        $setupTaxState = $setupTaxLabel !== 'Access Restricted' ? $setupTaxLabel : 'Integration Unavailable';
        $setupTaxReady = false;
        $setupTaxSummary = $factorStatutoryMessage;
    } elseif ($setupStatutoryReady) {
        $setupTaxState = 'Ready';
        $setupTaxReady = true;
        $setupTaxSummary = 'Statutory profile ready';
    } elseif ($setupStatutoryStatus === 'not_configured' || $setupStatutoryStatus === '') {
        $setupTaxState = 'Missing';
        $setupTaxReady = false;
        $setupTaxSummary = 'Statutory profile not configured';
    } else {
        $setupTaxState = 'Needs Review';
        $setupTaxReady = false;
        $setupTaxSummary = ucwords(str_replace('_', ' ', $setupStatutoryStatus));
    }
    $setupSections[] = array('key' => 'statutory', 'title' => 'Statutory & Tax', 'state' => $setupTaxState, 'ready' => $setupTaxReady, 'applicable' => true, 'summary' => $setupTaxSummary);
}
if (!empty($canViewSalary)) {
    if (!empty($salaryLoadFailed)) {
        $setupPayState = 'Integration Unavailable';
        $setupPayReady = false;
        $setupPaySummary = 'Salary structure could not be loaded.';
    } elseif ($setupActiveSalary) {
        $setupPayState = 'Ready';
        $setupPayReady = true;
        $setupPaySummary = 'Active from ' . (string) $setupActiveSalary['effective_from'];
    } elseif ($setupDraftSalary) {
        $setupPayState = 'Needs Review';
        $setupPayReady = false;
        $setupPaySummary = 'Draft saved, not activated';
    } else {
        $setupPayState = 'Missing';
        $setupPayReady = false;
        $setupPaySummary = 'Salary not assigned';
    }
    $setupSections[] = array('key' => 'salary', 'title' => 'Salary Structure', 'state' => $setupPayState, 'ready' => $setupPayReady, 'applicable' => true, 'summary' => $setupPaySummary);
}
$setupApplicableCount = 0;
$setupReadyCount = 0;
$setupNextKey = '';
foreach ($setupSections as $setupSection) {
    if (empty($setupSection['applicable'])) {
        continue;
    }
    $setupApplicableCount++;
    if (!empty($setupSection['ready'])) {
        $setupReadyCount++;
    } elseif ($setupNextKey === '') {
        $setupNextKey = (string) $setupSection['key'];
    }
}
$setupComplete = $setupApplicableCount > 0 && $setupReadyCount === $setupApplicableCount;
$canViewSetup = !empty($setupSections);
