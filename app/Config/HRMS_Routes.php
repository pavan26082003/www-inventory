<?php

defined('SYSTEMPATH') || exit('No direct script access allowed');

/*
|--------------------------------------------------------------------------
| HRMS Module Routes
|--------------------------------------------------------------------------
| Page routes return HTML.
| Legacy/admin routes keep existing HRMS UI working.
| API routes return JSON using the new ERP-style /api/v1/hrms pattern.
| PHP 7.4.33 compatible.
|--------------------------------------------------------------------------
*/

/** @var \CodeIgniter\Router\RouteCollection $routes */

// -----------------------------------------------------------------------------
// HRMS / EMS Admin Routes
// -----------------------------------------------------------------------------

$routes->get('hrms/admin', 'HRMS\HRMSController::index');
$routes->get('hrms/admin/companies', 'HRMS\HRMSController::companies');
$routes->post('hrms/admin/grid-sync/continue', 'HRMS\HRMSController::gridSyncContinue');
$routes->get('hrms/admin/grid-sync/status', 'HRMS\HRMSController::gridSyncStatus');
$routes->post('hrms/admin/grid-sync/retry', 'HRMS\HRMSController::gridSyncRetry');
// Performance Management V2 workspace.
// Legacy Appraisals remains separate, installed and routable.
$routes->get('hrms/admin/page/performance', 'HRMS\Performance\PerformanceController::overview');
$routes->get('hrms/admin/page/performance-overview', 'HRMS\Performance\PerformanceController::overview');
$routes->get('hrms/admin/page/performance-objectives', 'HRMS\Performance\PerformanceController::krasKpis');
$routes->get('hrms/admin/page/performance-team', 'HRMS\Performance\PerformanceController::team');
$routes->get('hrms/admin/page/performance-quarterly', 'HRMS\Performance\PerformanceController::workspace/quarterly');
$routes->get('hrms/admin/page/performance-reviewer-task', 'HRMS\Performance\PerformanceController::reviewerTask');
$routes->get('hrms/admin/page/performance-reviewer-task/(:num)', 'HRMS\Performance\PerformanceController::reviewerTask/$1');
$routes->get('hrms/admin/page/performance-appraisals', 'HRMS\Performance\PerformanceController::appraisals');
$routes->get('hrms/admin/page/performance-reviews', 'HRMS\Performance\PerformanceController::appraisals');
$routes->get('hrms/admin/page/performance-outcomes', 'HRMS\Performance\PerformanceController::workspace/outcomes');
$routes->get('hrms/admin/page/performance-workbench', 'HRMS\Performance\PerformanceController::workbench');
$routes->get('hrms/admin/page/performance-settings', 'HRMS\Performance\PerformanceController::settings/overview');
$routes->get('hrms/admin/page/performance-settings-appraisal', 'HRMS\Performance\PerformanceController::settings/appraisal-setup');
$routes->get('hrms/admin/page/performance-settings-kra-kpi', 'HRMS\Performance\PerformanceController::settings/kra-kpi-rules');
$routes->get('hrms/admin/page/performance-settings-recommendations', 'HRMS\Performance\PerformanceController::settings/recommendation-rules');
$routes->get('hrms/admin/page/performance-settings-general', 'HRMS\Performance\PerformanceController::settings/general');
$routes->get('hrms/admin/page/performance-employee', 'HRMS\Performance\PerformanceController::employeePerformance');
$routes->get('hrms/admin/page/performance-employee/(:num)', 'HRMS\Performance\PerformanceController::employeePerformance/$1');
$routes->get('hrms/admin/page/performance-appraisal-detail', 'HRMS\Performance\PerformanceController::appraisalDetail');
$routes->get('hrms/admin/page/performance-appraisal-detail/(:num)', 'HRMS\Performance\PerformanceController::appraisalDetail/$1');
$routes->get('hrms/admin/page/performance-workbench-detail', 'HRMS\Performance\PerformanceController::workbenchDetail');
$routes->get('hrms/admin/page/performance-workbench-detail/(:segment)/(:num)', 'HRMS\Performance\PerformanceController::workbenchDetail/$1/$2');

// -----------------------------------------------------------------------------
// Dashboard - DB driven
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/page/dashboard', '\Api\V1\HRMS\HRMSDashboardApiController::dashboard');
$routes->get('hrms/admin/dashboard/data', '\Api\V1\HRMS\HRMSDashboardApiController::data');
$routes->get('hrms/admin/summary', '\Api\V1\HRMS\HRMSDashboardApiController::summary');


// -----------------------------------------------------------------------------
// HRMS Requests module routes
// Keep these before the generic hrms/admin/page/(:segment) route.
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/page/requests', '\Api\V1\HRMS\HRMSRequestsApiController::requests');

// Requests read/lookups
$routes->get('hrms/admin/requests/data',    '\Api\V1\HRMS\HRMSRequestsApiController::data');
$routes->get('hrms/admin/requests/lookups', '\Api\V1\HRMS\HRMSRequestsApiController::lookups');

// Requests create/action endpoints
$routes->post('hrms/admin/requests/store', '\Api\V1\HRMS\HRMSRequestsApiController::store');

$routes->post('hrms/admin/requests/approve/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::approve/$1');
$routes->post('hrms/admin/requests/approve',        '\Api\V1\HRMS\HRMSRequestsApiController::approve');

$routes->post('hrms/admin/requests/reject/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::reject/$1');
$routes->post('hrms/admin/requests/reject',        '\Api\V1\HRMS\HRMSRequestsApiController::reject');

$routes->post('hrms/admin/requests/cancel/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::cancel/$1');
$routes->post('hrms/admin/requests/cancel',        '\Api\V1\HRMS\HRMSRequestsApiController::cancel');

$routes->post('hrms/admin/requests/convert-to-exit/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::convertToExit/$1');
$routes->post('hrms/admin/requests/convert-to-exit',        '\Api\V1\HRMS\HRMSRequestsApiController::convertToExit');
$routes->post('hrms/admin/requests/return-for-information/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::returnForInformation/$1');
$routes->post('hrms/admin/requests/return-for-information',        '\Api\V1\HRMS\HRMSRequestsApiController::returnForInformation');
$routes->post('hrms/admin/requests/convert-to-hr-case/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::convertToHrCase/$1');
$routes->post('hrms/admin/requests/convert-to-hr-case',        '\Api\V1\HRMS\HRMSRequestsApiController::convertToHrCase');
$routes->post('hrms/admin/requests/open-employee-relations/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::openEmployeeRelationsFromExitRequest/$1');
$routes->post('hrms/admin/requests/open-employee-relations',        '\Api\V1\HRMS\HRMSRequestsApiController::openEmployeeRelationsFromExitRequest');



// HRMS-controlled employee records in separate attendance_db.
$routes->get('hrms/admin/attendance/db-health', '\Api\V1\HRMS\AttendanceEmployeeApiController::health');
// Bulk directory / sync-all MUST be registered before (:num) employee routes.
$routes->get('hrms/admin/attendance/employees', '\Api\V1\HRMS\AttendanceEmployeeApiController::employees');
$routes->post('hrms/admin/attendance/employees/sync-all', '\Api\V1\HRMS\AttendanceEmployeeApiController::syncAll');
$routes->get('hrms/admin/attendance/employees/(:num)/status', '\Api\V1\HRMS\AttendanceEmployeeApiController::status/$1');
$routes->get('hrms/admin/attendance/employees/(:num)/directory', '\Api\V1\HRMS\AttendanceEmployeeApiController::directory/$1');
$routes->post('hrms/admin/attendance/employees/(:num)/register', '\Api\V1\HRMS\AttendanceEmployeeApiController::register/$1');
$routes->get('hrms/admin/attendance/employees/(:num)/photo', '\Api\V1\HRMS\AttendanceEmployeeApiController::photo/$1');
$routes->post('hrms/admin/attendance/employees/(:num)/photo', '\Api\V1\HRMS\AttendanceEmployeeApiController::uploadPhoto/$1');
$routes->delete('hrms/admin/attendance/employees/(:num)/photo', '\Api\V1\HRMS\AttendanceEmployeeApiController::removePhoto/$1');
$routes->get('hrms/admin/attendance/employees/(:num)/face', '\Api\V1\HRMS\AttendanceEmployeeApiController::faceMetadata/$1');
$routes->post('hrms/admin/attendance/employees/(:num)/face', '\Api\V1\HRMS\AttendanceEmployeeApiController::enrollFace/$1');
$routes->post('hrms/admin/attendance/employees/(:num)/face-recognition', '\Api\V1\HRMS\AttendanceEmployeeApiController::recognizeFace/$1');
$routes->get('hrms/admin/attendance/employees/(:num)/face-duplicate-review/(:num)', '\Api\V1\HRMS\AttendanceEmployeeApiController::reviewFaceDuplicateDetail/$1/$2');
$routes->post('hrms/admin/attendance/employees/(:num)/face-duplicate-review', '\Api\V1\HRMS\AttendanceEmployeeApiController::reviewFaceDuplicate/$1');
$routes->delete('hrms/admin/attendance/employees/(:num)/face', '\Api\V1\HRMS\AttendanceEmployeeApiController::revokeFace/$1');
$routes->get('hrms/admin/attendance/employees/(:num)/face-image/(:num)', '\Api\V1\HRMS\AttendanceEmployeeApiController::faceImage/$1/$2');
$routes->get('hrms/admin/attendance/face-templates/sync', '\Api\V1\HRMS\AttendanceEmployeeApiController::syncFaceTemplates');

// Attendance V3.1 device provisioning (HRMS session + admin permissions). Secrets never returned on GET.
$routes->get('hrms/admin/attendance/devices', '\Api\V1\HRMS\AttendanceEmployeeApiController::devices');
$routes->post('hrms/admin/attendance/devices', '\Api\V1\HRMS\AttendanceEmployeeApiController::provisionDevice');
$routes->post('hrms/admin/attendance/devices/(:num)/rotate-credential', '\Api\V1\HRMS\AttendanceEmployeeApiController::rotateDeviceCredential/$1');
$routes->post('hrms/admin/attendance/devices/(:num)/revoke', '\Api\V1\HRMS\AttendanceEmployeeApiController::revokeDevice/$1');

// Restricted local/staging HRMS face attendance terminal.

// Attendance V3.1 secure device client APIs (device credentials; no admin cookies).
$routes->get('api/v1/hrms/attendance/device/employees', '\Api\V1\HRMS\AttendanceDeviceApiController::employees');
$routes->post('api/v1/hrms/attendance/device/verify', '\Api\V1\HRMS\AttendanceDeviceApiController::verify');
$routes->post('api/v1/hrms/attendance/device/punch', '\Api\V1\HRMS\AttendanceDeviceApiController::punch');
$routes->get('api/v1/hrms/attendance/device/punches', '\Api\V1\HRMS\AttendanceDeviceApiController::punches');

// Attendance external Face app. Bearer and brand/branch checks run in
// AttendanceExternalAuthGuard. Do not attach a route-filter alias here:
// production Filters.php is shared and does not register one.
$routes->get('api/v1/hrms/attendance/scopes', '\Api\V1\HRMS\AttendanceExternalApiController::scopes');
$routes->get('api/v1/hrms/attendance/employees', '\Api\V1\HRMS\AttendanceExternalApiController::employees');
$routes->get('api/v1/hrms/attendance/employees/(:num)', '\Api\V1\HRMS\AttendanceExternalApiController::employee/$1');
$routes->post('api/v1/hrms/attendance/employees/(:num)/register', '\Api\V1\HRMS\AttendanceExternalApiController::register/$1');
$routes->get('api/v1/hrms/attendance/employees/(:num)/photo', '\Api\V1\HRMS\AttendanceExternalApiController::photo/$1');
$routes->get('api/v1/hrms/attendance/employees/(:num)/face', '\Api\V1\HRMS\AttendanceExternalApiController::face/$1');
$routes->post('api/v1/hrms/attendance/employees/(:num)/face', '\Api\V1\HRMS\AttendanceExternalApiController::enrollFace/$1');
$routes->delete('api/v1/hrms/attendance/employees/(:num)/face', '\Api\V1\HRMS\AttendanceExternalApiController::revokeFace/$1');
$routes->get('api/v1/hrms/attendance/employees/(:num)/face-images', '\Api\V1\HRMS\AttendanceExternalApiController::faceImages/$1');
$routes->get('api/v1/hrms/attendance/employees/(:num)/face-images/(:num)', '\Api\V1\HRMS\AttendanceExternalApiController::faceImage/$1/$2');
$routes->post('api/v1/hrms/attendance/face/verify', '\Api\V1\HRMS\AttendanceExternalApiController::verify');
$routes->post('api/v1/hrms/attendance/punch', '\Api\V1\HRMS\AttendanceExternalApiController::punch');
$routes->post('api/v1/hrms/attendance/punches/bulk', '\Api\V1\HRMS\AttendanceExternalApiController::punchesBulk');
$routes->post('api/v1/hrms/attendance/punches/process', '\Api\V1\HRMS\AttendanceExternalApiController::processPunches');
$routes->get('api/v1/hrms/attendance/records', '\Api\V1\HRMS\AttendanceExternalApiController::records');
$routes->get('api/v1/hrms/attendance/punches', '\Api\V1\HRMS\AttendanceExternalApiController::punches');

// -----------------------------------------------------------------------------
// Employee module pages
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/page/employee-list', '\Api\V1\HRMS\HRMSEmployeesApiController::employee_list');
$routes->get('hrms/admin/page/employee-details', '\Api\V1\HRMS\HRMSEmployeesApiController::employee_details');
$routes->get('hrms/admin/page/departments', '\Api\V1\HRMS\HRMSEmployeesApiController::departments');
$routes->get('hrms/admin/page/designations', '\Api\V1\HRMS\HRMSEmployeesApiController::designations');
$routes->get('hrms/admin/page/department-details', '\Api\V1\HRMS\HRMSEmployeesApiController::department_details');
$routes->get('hrms/admin/page/designation-details', '\Api\V1\HRMS\HRMSEmployeesApiController::designation_details');

// -----------------------------------------------------------------------------
// JSON data endpoints
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/employees-data', '\Api\V1\HRMS\HRMSEmployeesApiController::employees_data');
$routes->get('hrms/admin/employees-quick-search', '\Api\V1\HRMS\HRMSEmployeesApiController::employeeQuickSearch');
$routes->get('hrms/admin/departments-data', '\Api\V1\HRMS\HRMSEmployeesApiController::departments_data');
$routes->get('hrms/admin/designations-data', '\Api\V1\HRMS\HRMSEmployeesApiController::designations_data');
$routes->get('hrms/admin/branches-data', '\Api\V1\HRMS\HRMSEmployeesApiController::branches_data');
$routes->get('hrms/admin/headcount-plan/data', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::workforcePlanData');
$routes->post('hrms/admin/headcount-plan/save', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::saveWorkforcePlan');
$routes->post('hrms/admin/headcount-plan/status', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::updateWorkforcePlanStatus');


// added this for user profile popup //start
$routes->get('hrms/admin/users/profile', '\Api\V1\HRMS\HRMSUserProfileApiController::show');
$routes->get('hrms/admin/users/profile/(:num)', '\Api\V1\HRMS\HRMSUserProfileApiController::show/$1');
// end

// -----------------------------------------------------------------------------
// Employee CRUD
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/page/settings-branches', '\Api\V1\HRMS\HRMSCompanySetupApiController::branchesPage');
$routes->get('hrms/admin/settings/branches/data', '\Api\V1\HRMS\HRMSCompanySetupApiController::branchData');
$routes->post('hrms/admin/settings/branches/sync', '\Api\V1\HRMS\HRMSCompanySetupApiController::syncBranches');
$routes->post('hrms/admin/settings/branches/status', '\Api\V1\HRMS\HRMSCompanySetupApiController::branchStatus');
$routes->post('hrms/admin/settings/branches/save', '\Api\V1\ERP\ErpBranchApiController::save');
$routes->post('hrms/admin/company-setup/sync-erp-branches', '\Api\V1\HRMS\HRMSCompanySetupApiController::syncCompanyBranches');
$routes->post('hrms/admin/company-setup/grant-hr-staff', '\Api\V1\HRMS\HRMSCompanySetupApiController::grantHrStaff');
$routes->post('hrms/admin/roles-permissions/grant-hr-staff', '\Api\V1\HRMS\HRMSCompanySetupApiController::grantHrStaff');
$routes->post('hrms/admin/employees/store', '\Api\V1\HRMS\HRMSEmployeesApiController::storeEmployee');
$routes->post('hrms/admin/employees/verify-efactor', '\Api\V1\HRMS\HRMSEmployeesApiController::verifyEfactorUser');
$routes->post('hrms/admin/employees/(:num)/link-efactor', '\Api\V1\HRMS\HRMSEmployeesApiController::linkEfactorIdentity/$1');
$routes->post('hrms/admin/employees/send-invitation', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::sendEmployeeInvitation');
$routes->get('hrms/admin/employees/(:num)/digital-status', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employeeDigitalStatus/$1');
$routes->post('hrms/admin/employees/(:num)/access', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::setEmployeeAccess/$1');
$routes->get('hrms/admin/employees/(:num)/access-check', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::checkEmployeeAccess/$1');
$routes->post('hrms/admin/employees/(:num)/access-repair', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::repairEmployeeAccess/$1');
$routes->post('hrms/admin/employees/(:num)/access-legacy-repair', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::repairLegacyEmployeeAccess/$1');
$routes->get('hrms/admin/employees/import/template', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employeeImportTemplate');
$routes->post('hrms/admin/employees/import/preview', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employeeImportPreview');
$routes->post('hrms/admin/employees/import/commit', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employeeImportCommit');
$routes->get('hrms/admin/employees/import/history', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employeeImportHistory');
$routes->get('hrms/admin/employees/import/(:num)/errors', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employeeImportErrors/$1');
$routes->post('hrms/admin/employees/export', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employeeExport');

// eFactor master personal document manager used from manual employee add/edit.
$routes->get('hrms/admin/employees/factor-assets/document-types', '\Api\V1\HRMS\HRMSEmployeesApiController::factorDocumentTypes');
$routes->get('hrms/admin/employees/factor-assets/(:num)/documents', '\Api\V1\HRMS\HRMSEmployeesApiController::factorDocuments/$1');
$routes->post('hrms/admin/employees/factor-assets/(:num)/documents/save', '\Api\V1\HRMS\HRMSEmployeesApiController::saveFactorDocument/$1');
$routes->post('hrms/admin/employees/factor-assets/(:num)/documents/(:num)/verify', '\Api\V1\HRMS\HRMSEmployeesApiController::verifyFactorDocument/$1/$2');
$routes->post('hrms/admin/employees/factor-assets/(:num)/documents/(:num)/archive', '\Api\V1\HRMS\HRMSEmployeesApiController::archiveFactorDocument/$1/$2');
$routes->get('hrms/admin/employees/factor-assets/(:num)/documents/(:num)/files/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::viewFactorDocumentFile/$1/$2/$3');
$routes->get('hrms/admin/employees/(:num)/documents/(:num)/files/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::viewEmployeeDocumentFile/$1/$2/$3');
$routes->get('hrms/admin/employees/factor-assets/(:num)/bank-accounts', '\Api\V1\HRMS\HRMSEmployeesApiController::factorBankAccounts/$1');
$routes->post('hrms/admin/employees/factor-assets/(:num)/bank-accounts/save', '\Api\V1\HRMS\HRMSEmployeesApiController::saveFactorBankAccount/$1');
$routes->post('hrms/admin/employees/factor-assets/(:num)/bank-accounts/delete/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::deleteFactorBankAccount/$1/$2');
$routes->post('hrms/admin/employees/(:num)/statutory/save', '\Api\V1\HRMS\HRMSEmployeesApiController::saveStatutoryProfile/$1');

// Employee-owned My Profile actions. Employee/factor identity is resolved server-side.
$routes->post('hrms/admin/employees/my-profile/update-request', '\Api\V1\HRMS\HRMSEmployeeSelfServiceApiController::requestProfileUpdate');
$routes->post('hrms/admin/employees/my-profile/correction-request', '\Api\V1\HRMS\HRMSEmployeeSelfServiceApiController::requestOrganizationCorrection');
$routes->post('hrms/admin/employees/my-profile/documents/save', '\Api\V1\HRMS\HRMSEmployeeSelfServiceApiController::saveDocument');
$routes->post('hrms/admin/employees/my-profile/bank-accounts/save', '\Api\V1\HRMS\HRMSEmployeeSelfServiceApiController::saveBankChange');

$routes->post('hrms/admin/employees/update/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::updateEmployee/$1');
$routes->post('hrms/admin/employees/update', '\Api\V1\HRMS\HRMSEmployeesApiController::updateEmployee');

// Employee Master employment changes are initiated from the employee record.
// The legacy standalone Employee Movements page remains hidden; only its JSON
// data/apply endpoints are exposed for the record-level workflow.
$routes->get('hrms/admin/employees/movements/data', '\Api\V1\HRMS\Employees\EmployeeMovementsApiController::data');
$routes->post('hrms/admin/employees/movements/apply', '\Api\V1\HRMS\Employees\EmployeeMovementsApiController::apply');
$routes->post('hrms/admin/employees/lifecycle/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::updateLifecycle/$1');
$routes->post('hrms/admin/employees/lifecycle', '\Api\V1\HRMS\HRMSEmployeesApiController::updateLifecycle');
$routes->post('hrms/admin/employees/attendance-mode', '\Api\V1\HRMS\HRMSEmployeesApiController::saveAttendanceMode');

$routes->post('hrms/admin/employees/deactivate/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::deactivateEmployee/$1');
$routes->post('hrms/admin/employees/deactivate', '\Api\V1\HRMS\HRMSEmployeesApiController::deactivateEmployee');

// -----------------------------------------------------------------------------
// Department CRUD
// -----------------------------------------------------------------------------
$routes->post('hrms/admin/departments/store', '\Api\V1\HRMS\HRMSEmployeesApiController::storeDepartment');

$routes->post('hrms/admin/departments/update/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::updateDepartment/$1');
$routes->post('hrms/admin/departments/update', '\Api\V1\HRMS\HRMSEmployeesApiController::updateDepartment');

$routes->post('hrms/admin/departments/delete/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::deleteDepartment/$1');
$routes->post('hrms/admin/departments/delete', '\Api\V1\HRMS\HRMSEmployeesApiController::deleteDepartment');
$routes->post('hrms/admin/departments/lifecycle/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::departmentLifecycle/$1');
$routes->post('hrms/admin/departments/lifecycle', '\Api\V1\HRMS\HRMSEmployeesApiController::departmentLifecycle');
$routes->get('hrms/admin/departments/reconciliation', '\Api\V1\HRMS\HRMSEmployeesApiController::departmentReconciliation');

// -----------------------------------------------------------------------------
// Designation CRUD
// -----------------------------------------------------------------------------
$routes->post('hrms/admin/designations/store', '\Api\V1\HRMS\HRMSEmployeesApiController::storeDesignation');

$routes->post('hrms/admin/designations/update/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::updateDesignation/$1');
$routes->post('hrms/admin/designations/update', '\Api\V1\HRMS\HRMSEmployeesApiController::updateDesignation');

$routes->post('hrms/admin/designations/delete/(:num)', '\Api\V1\HRMS\HRMSEmployeesApiController::deleteDesignation/$1');
$routes->post('hrms/admin/designations/delete', '\Api\V1\HRMS\HRMSEmployeesApiController::deleteDesignation');
/// -----------------------------------------------------------------------------
// Attendance module pages
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/page/daily-attendance', '\Api\V1\HRMS\HRMSAttendanceApiController::daily_attendance');
$routes->get('hrms/admin/page/monthly-attendance', '\Api\V1\HRMS\HRMSAttendanceApiController::monthly_attendance');
$routes->get('hrms/admin/page/manual-attendance', '\Api\V1\HRMS\HRMSAttendanceApiController::manual_attendance');
$routes->get('hrms/admin/page/attendance-workbench', '\Api\V1\HRMS\HRMSAttendanceApiController::attendance_workbench');
$routes->get('hrms/admin/page/attendance-corrections', '\Api\V1\HRMS\HRMSAttendanceApiController::attendance_corrections');


// -----------------------------------------------------------------------------
// Attendance JSON data endpoints
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/attendance/filters-data', '\Api\V1\HRMS\HRMSAttendanceApiController::filters_data');

$routes->get('hrms/admin/attendance/daily-data', '\Api\V1\HRMS\HRMSAttendanceApiController::daily_data');
$routes->get('hrms/admin/attendance/monthly-data', '\Api\V1\HRMS\HRMSAttendanceApiController::monthly_data');
$routes->post('hrms/admin/attendance/monthly/lock', '\Api\V1\HRMS\HRMSAttendanceApiController::monthly_lock');
$routes->post('hrms/admin/attendance/monthly/unlock', '\Api\V1\HRMS\HRMSAttendanceApiController::monthly_unlock');
$routes->get('hrms/admin/attendance/manual-data', '\Api\V1\HRMS\HRMSAttendanceApiController::manual_data');
$routes->get('hrms/admin/attendance/workbench/data', '\Api\V1\HRMS\HRMSAttendanceApiController::workbench_data');
$routes->post('hrms/admin/attendance/workbench/leave/decision', '\Api\V1\HRMS\HRMSAttendanceApiController::workbench_leave_decision');
$routes->post('hrms/admin/attendance/workbench/overtime/decision', '\Api\V1\HRMS\HRMSAttendanceApiController::workbench_overtime_decision');
$routes->post('hrms/admin/attendance/workbench/overtime/finalize', '\Api\V1\HRMS\HRMSAttendanceApiController::workbench_overtime_finalize');
$routes->post('hrms/admin/attendance/workbench/overtime/close-no-payable', '\Api\V1\HRMS\HRMSAttendanceApiController::workbench_overtime_close_no_payable');
$routes->get('hrms/admin/attendance/corrections-data', '\Api\V1\HRMS\HRMSAttendanceApiController::corrections_data');
$routes->get('hrms/admin/attendance/corrections/detail/(:num)', '\Api\V1\HRMS\HRMSAttendanceApiController::correction_detail/$1');
$routes->get('hrms/admin/attendance/corrections/detail', '\Api\V1\HRMS\HRMSAttendanceApiController::correction_detail');

// Employee-owned mobile/WFH attendance with GPS and live-camera evidence.
$routes->get('hrms/admin/attendance/self/context', '\Api\V1\HRMS\HRMSSelfAttendanceApiController::context');
$routes->post('hrms/admin/attendance/self/punch', '\Api\V1\HRMS\HRMSSelfAttendanceApiController::punch');
$routes->get('hrms/admin/attendance/self/evidence/(:num)', '\Api\V1\HRMS\HRMSSelfAttendanceApiController::evidencePhoto/$1');

// External Attendance integration.
// Preferred production path: HRMS consumes raw punches through HTTP.
$routes->post('hrms/admin/attendance/external-sync', '\Api\V1\HRMS\HRMSAttendanceApiController::sync_external_attendance');
$routes->get('hrms/admin/attendance/external-health', '\Api\V1\HRMS\HRMSAttendanceApiController::attendance_api_health');
$routes->get('hrms/admin/attendance/external-preview', '\Api\V1\HRMS\HRMSAttendanceApiController::attendance_api_preview');

// Transitional direct-DB fallback. Keep until the HTTP integration is proven
// in production and attendance_device_db credentials are removed from HRMS.
$routes->match(['get', 'post'], 'hrms/admin/attendance/device-db-sync', '\Api\V1\HRMS\HRMSAttendanceApiController::sync_device_db_attendance');
$routes->match(['get', 'post'], 'hrms/admin/attendance/face-sync/run', '\Api\V1\HRMS\HRMSAttendanceApiController::sync_device_db_attendance');
$routes->get('hrms/admin/attendance/face-sync/imports-data', '\Api\V1\HRMS\HRMSAttendanceApiController::face_imports_data');
$routes->match(['get', 'post'], 'hrms/admin/attendance/demo-device-sync', '\Api\V1\HRMS\HRMSAttendanceApiController::sync_device_db_attendance');

// -----------------------------------------------------------------------------
// HRMS API v1 aliases - refactor transition layer
// These mirror the working old HRMS URLs while the UI is being migrated module-by-module.
// -----------------------------------------------------------------------------
$routes->group('api/v1/hrms', ['namespace' => 'App\\Controllers'], static function ($routes) {
    $routes->get('employees/bootstrap', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employees_data');
    $routes->get('employees/list', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::employees_data');
    $routes->post('employees/verify-efactor', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::verifyEfactorUser');
    $routes->post('employees/(:num)/link-efactor', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::linkEfactorIdentity/$1');
    $routes->get('employees/factor-assets/document-types', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::factorDocumentTypes');
    $routes->get('employees/factor-assets/(:num)/documents', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::factorDocuments/$1');
    $routes->post('employees/factor-assets/(:num)/documents/save', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::saveFactorDocument/$1');
    $routes->post('employees/factor-assets/(:num)/documents/(:num)/verify', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::verifyFactorDocument/$1/$2');
    $routes->post('employees/factor-assets/(:num)/documents/(:num)/archive', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::archiveFactorDocument/$1/$2');
    $routes->get('employees/factor-assets/(:num)/documents/(:num)/files/(:num)', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::viewFactorDocumentFile/$1/$2/$3');
    $routes->get('employees/(:num)/documents/(:num)/files/(:num)', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::viewEmployeeDocumentFile/$1/$2/$3');
    $routes->get('employees/factor-assets/(:num)/bank-accounts', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::factorBankAccounts/$1');
    $routes->post('employees/factor-assets/(:num)/bank-accounts/save', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::saveFactorBankAccount/$1');
    $routes->post('employees/factor-assets/(:num)/bank-accounts/delete/(:num)', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::deleteFactorBankAccount/$1/$2');
    $routes->post('employees/(:num)/statutory/save', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::saveStatutoryProfile/$1');
    $routes->get('employees/departments', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::departments_data');
    $routes->get('employees/designations', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::designations_data');
    $routes->get('employees/branches', '\\Api\\V1\\HRMS\\HRMSEmployeesApiController::branches_data');
    $routes->get('employees/headcount-plan', '\\Api\\V1\\HRMS\\Recruitment\\HiringJobsApiController::workforcePlanData');
    $routes->post('employees/headcount-plan/save', '\\Api\\V1\\HRMS\\Recruitment\\HiringJobsApiController::saveWorkforcePlan');
    $routes->post('employees/headcount-plan/status', '\\Api\\V1\\HRMS\\Recruitment\\HiringJobsApiController::updateWorkforcePlanStatus');

    $routes->get('attendance/filters', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::filters_data');
    $routes->get('attendance/daily', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::daily_data');
    $routes->get('attendance/monthly', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::monthly_data');
    $routes->get('attendance/manual', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::manual_data');
    $routes->get('attendance/corrections', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::corrections_data');
    $routes->get('attendance/self/context', '\\Api\\V1\\HRMS\\HRMSSelfAttendanceApiController::context');
    $routes->post('attendance/self/punch', '\\Api\\V1\\HRMS\\HRMSSelfAttendanceApiController::punch');
    $routes->get('attendance/self/evidence/(:num)', '\\Api\\V1\\HRMS\\HRMSSelfAttendanceApiController::evidencePhoto/$1');
    $routes->post('attendance/external-sync', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::sync_external_attendance');
    $routes->get('attendance/external-health', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::attendance_api_health');
    $routes->get('attendance/external-preview', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::attendance_api_preview');
    $routes->match(['get', 'post'], 'attendance/device-db-sync', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::sync_device_db_attendance');
    $routes->match(['get', 'post'], 'attendance/face-sync/run', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::sync_device_db_attendance');
    $routes->get('attendance/face-sync/imports-data', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::face_imports_data');
    $routes->match(['get', 'post'], 'attendance/demo-device-sync', '\\Api\\V1\\HRMS\\HRMSAttendanceApiController::sync_device_db_attendance');
});




// -----------------------------------------------------------------------------
// HRMS API v1 aliases - Organization + Payroll transition layer
// Old hrms/admin URLs above remain working; these clean aliases are for the new ERP-style API pattern.
// -----------------------------------------------------------------------------
$routes->group('api/v1/hrms', ['namespace' => 'App\\Controllers'], static function ($routes) {
    $routes->get('organization/company', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::company_data');
    $routes->get('organization/attendance', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::attendance_data');
    $routes->get('organization/calendar', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::calendar_data');
    $routes->post('organization/rule-sets/store', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::store_rule_set');
    $routes->post('organization/attendance-policies/store', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::store_attendance_policy');
    $routes->post('organization/rule-sets/status/(:num)', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::rule_set_status/$1');
    $routes->post('organization/rules/store', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::store_rule');
    $routes->post('organization/rules/status/(:num)', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::rule_status/$1');
    $routes->post('organization/calendar-events/store', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::store_calendar_event');
    $routes->post('organization/calendar-events/status/(:num)', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::calendar_event_status/$1');
    $routes->post('organization/profiles/store', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::store_profile');
    $routes->post('organization/profiles/status/(:num)', '\\Api\\V1\\HRMS\\HRMSOrganizationApiController::profile_status/$1');

    $routes->get('payroll/overview', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payroll_overview');
    $routes->get('payroll/process', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::process_payroll');
    $routes->get('payroll/salary-structure', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::salary_structure');
    $routes->get('payroll/records', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payroll_records');
    $routes->get('payroll/review', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::process_payroll');
    $routes->post('payroll/salary-structure/save', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::save_salary_structure');
    $routes->post('payroll/components/save', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::save_component_definition');
    $routes->post('payroll/generate-draft', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::generate_draft');
    $routes->post('payroll/submit-approval', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::submit_for_approval');
    $routes->post('payroll/approve', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::approve_payroll');
    $routes->post('payroll/lock', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::lock_payroll');
    $routes->post('payroll/mark-payment-done', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::mark_payment_done');
    $routes->get('payroll/register-download/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::download_register/$1');
    $routes->post('payroll/send-mock-erp', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::send_mock_erp');
    $routes->post('payroll/retry-failed-erp', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::retry_failed_erp');
    $routes->post('payroll/generate-payslips', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::generate_payslips');
    $routes->post('payroll/release-payslips', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::release_payslips');
    $routes->post('payroll/payslip-template', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::save_payslip_template');
    $routes->get('payroll/payslip-preview', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payslip_preview');
    $routes->get('payroll/payslip-zip/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payslip_zip/$1');
    $routes->get('payroll/run-details/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::run_details/$1');
    $routes->get('payroll/payslip-details/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payslip_details/$1');
    $routes->get('payroll/payslip-download/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payslip_download/$1');
    $routes->get('payroll/my-payslip-details/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::my_payslip_details/$1');
    $routes->get('payroll/my-payslip-view/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::my_payslip_view/$1');
    $routes->get('payroll/my-payslip-download/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::my_payslip_download/$1');
    $routes->get('payroll/review/data', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payroll_review_data');
    $routes->post('payroll/review/lock/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payroll_review_lock/$1');
    $routes->post('payroll/review/send-erp/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payroll_review_send_erp/$1');
    $routes->post('payroll/review/send-finance/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payroll_review_send_finance/$1');
    $routes->get('payroll/review/finance-status/(:num)', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::payroll_review_finance_status/$1');
    $routes->post('payroll/finance-callback', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::finance_callback');
    $routes->post('payroll/demo-payment', '\\Api\\V1\\HRMS\\HRMSPayrollApiController::complete_demo_payment');
});

// -----------------------------------------------------------------------------
// Daily attendance actions
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/attendance/daily/export', '\Api\V1\HRMS\HRMSAttendanceApiController::export_daily_attendance');


// -----------------------------------------------------------------------------
// Monthly attendance actions
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/attendance/monthly/export', '\Api\V1\HRMS\HRMSAttendanceApiController::export_monthly_attendance');
$routes->get('hrms/admin/attendance/monthly/report', '\Api\V1\HRMS\HRMSAttendanceApiController::monthly_report');


// -----------------------------------------------------------------------------
// Manual attendance actions
// -----------------------------------------------------------------------------
$routes->post('hrms/admin/attendance/manual/save', '\Api\V1\HRMS\HRMSAttendanceApiController::save_manual_attendance');
$routes->post('hrms/admin/attendance/manual/bulk-save', '\Api\V1\HRMS\HRMSAttendanceApiController::bulk_save_manual_attendance');
$routes->post('hrms/admin/attendance/manual/import', '\Api\V1\HRMS\HRMSAttendanceApiController::import_manual_attendance');

$routes->get('hrms/admin/attendance/manual/sample-template', '\Api\V1\HRMS\HRMSAttendanceApiController::download_manual_sample_template');


// -----------------------------------------------------------------------------
// Attendance correction actions
// -----------------------------------------------------------------------------
$routes->post('hrms/admin/attendance/corrections/store', '\Api\V1\HRMS\HRMSAttendanceApiController::store_correction_request');

$routes->post('hrms/admin/attendance/corrections/approve/(:num)', '\Api\V1\HRMS\HRMSAttendanceApiController::approve_correction/$1');
$routes->post('hrms/admin/attendance/corrections/approve', '\Api\V1\HRMS\HRMSAttendanceApiController::approve_correction');

$routes->post('hrms/admin/attendance/corrections/reject/(:num)', '\Api\V1\HRMS\HRMSAttendanceApiController::reject_correction/$1');
$routes->post('hrms/admin/attendance/corrections/reject', '\Api\V1\HRMS\HRMSAttendanceApiController::reject_correction');

$routes->post('hrms/admin/attendance/corrections/note/(:num)', '\Api\V1\HRMS\HRMSAttendanceApiController::save_correction_note/$1');
$routes->post('hrms/admin/attendance/corrections/note', '\Api\V1\HRMS\HRMSAttendanceApiController::save_correction_note');

$routes->get('hrms/admin/attendance/corrections/export', '\Api\V1\HRMS\HRMSAttendanceApiController::export_corrections');


// -----------------------------------------------------------------------------
// Attendance debug routes
// Remove these later before production.
// -----------------------------------------------------------------------------
// Disabled for production/live testing: $routes->get('hrms/admin/attendance/debug-db', '\Api\V1\HRMS\HRMSAttendanceApiController::debug_db');
// Disabled for production/live testing: $routes->get('hrms/admin/attendance/debug-daily', '\Api\V1\HRMS\HRMSAttendanceApiController::debug_daily');
// Disabled for production/live testing: $routes->get('hrms/admin/attendance/debug-monthly', '\Api\V1\HRMS\HRMSAttendanceApiController::debug_monthly');
// Employee Master debug routes are intentionally not registered. Public
// diagnostics must not be reachable in production.
// Disabled: controller methods removed; routes caused HTTP 500 on live if hit directly.
// $routes->get('hrms/admin/debug-departments', '\Api\V1\HRMS\HRMSEmployeesApiController::debug_departments');
// $routes->get('hrms/admin/debug-designations', '\Api\V1\HRMS\HRMSEmployeesApiController::debug_designations');


// Organization rule pages loaded by hrms.js
$routes->get('hrms/admin/page/company-rules', '\Api\V1\HRMS\HRMSOrganizationApiController::company_rules');
$routes->get('hrms/admin/page/attendance-settings', '\Api\V1\HRMS\HRMSOrganizationApiController::attendance_settings');
$routes->get('hrms/admin/page/attendance-settings-v2', '\Api\V1\HRMS\HRMSOrganizationApiController::attendance_settings_v2');
$routes->get('hrms/admin/page/attendance-rules', '\Api\V1\HRMS\HRMSOrganizationApiController::attendance_rules');
$routes->get('hrms/admin/page/calendar-off-days', '\Api\V1\HRMS\HRMSOrganizationApiController::calendar_off_days');

// Organization read endpoints
$routes->get('hrms/admin/organization/company-data', '\Api\V1\HRMS\HRMSOrganizationApiController::company_data');
$routes->get('hrms/admin/organization/attendance-data', '\Api\V1\HRMS\HRMSOrganizationApiController::attendance_data');
$routes->get('hrms/admin/organization/calendar-data', '\Api\V1\HRMS\HRMSOrganizationApiController::calendar_data');
$routes->get('hrms/admin/organization/effective-attendance-setup', '\Api\V1\HRMS\HRMSOrganizationApiController::effective_attendance_setup');

// Rule set CRUD
$routes->post('hrms/admin/organization/rule-sets/store', '\Api\V1\HRMS\HRMSOrganizationApiController::store_rule_set');
$routes->post('hrms/admin/organization/v2-shared-policy/store', '\Api\V1\HRMS\HRMSOrganizationApiController::store_v2_shared_policy');
$routes->post('hrms/admin/organization/attendance-policies/store', '\Api\V1\HRMS\HRMSOrganizationApiController::store_attendance_policy');
$routes->post('hrms/admin/organization/rule-sets/status/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::rule_set_status/$1');

// Rule CRUD
$routes->post('hrms/admin/organization/rules/store', '\Api\V1\HRMS\HRMSOrganizationApiController::store_rule');
$routes->post('hrms/admin/organization/rules/status/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::rule_status/$1');

// Calendar event CRUD
$routes->post('hrms/admin/organization/calendar-events/store', '\Api\V1\HRMS\HRMSOrganizationApiController::store_calendar_event');
$routes->post('hrms/admin/organization/calendar-events/status/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::calendar_event_status/$1');

// Special employee attendance profiles
$routes->post('hrms/admin/organization/profiles/store', '\Api\V1\HRMS\HRMSOrganizationApiController::store_profile');
$routes->post('hrms/admin/organization/profiles/status/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::profile_status/$1');

// Employee Attendance Setup (Update 3B)
$routes->get('hrms/admin/organization/employee-setup/register', '\Api\V1\HRMS\HRMSOrganizationApiController::employee_setup_register');
$routes->get('hrms/admin/organization/employee-setup/employee', '\Api\V1\HRMS\HRMSOrganizationApiController::employee_setup_get');
$routes->post('hrms/admin/organization/employee-setup/save', '\Api\V1\HRMS\HRMSOrganizationApiController::employee_setup_save');
$routes->post('hrms/admin/organization/employee-setup/bulk-preview', '\Api\V1\HRMS\HRMSOrganizationApiController::employee_setup_bulk_preview');
$routes->post('hrms/admin/organization/employee-setup/bulk-apply', '\Api\V1\HRMS\HRMSOrganizationApiController::employee_setup_bulk_apply');
$routes->get('hrms/admin/organization/employee-setup/history', '\Api\V1\HRMS\HRMSOrganizationApiController::employee_setup_history');
$routes->get('hrms/admin/organization/attendance-presets', '\Api\V1\HRMS\HRMSOrganizationApiController::attendance_presets_list');
$routes->post('hrms/admin/organization/attendance-presets/store', '\Api\V1\HRMS\HRMSOrganizationApiController::attendance_presets_store');
$routes->post('hrms/admin/organization/attendance-presets/duplicate/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::attendance_presets_duplicate/$1');
$routes->post('hrms/admin/organization/attendance-policies/simulate', '\Api\V1\HRMS\HRMSOrganizationApiController::attendance_policy_simulate');
$routes->get('hrms/admin/organization/defaults-status', '\Api\V1\HRMS\HRMSOrganizationApiController::defaults_status');
$routes->post('hrms/admin/organization/defaults-initialize', '\Api\V1\HRMS\HRMSOrganizationApiController::defaults_initialize');
$routes->post('hrms/admin/organization/financial-rules/store', '\Api\V1\HRMS\HRMSOrganizationApiController::financial_rules_store');
$routes->post('hrms/admin/organization/financial-rules/preview', '\Api\V1\HRMS\HRMSOrganizationApiController::financial_rules_preview');
$routes->post('hrms/admin/organization/financial-adjustments/propose', '\Api\V1\HRMS\HRMSOrganizationApiController::financial_adjustments_propose');
$routes->post('hrms/admin/organization/financial-adjustments/evaluate-month', '\Api\V1\HRMS\HRMSOrganizationApiController::financial_adjustments_evaluate_month');
$routes->post('hrms/admin/organization/financial-adjustments/approve/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::financial_adjustments_approve/$1');
$routes->post('hrms/admin/organization/financial-adjustments/reject/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::financial_adjustments_reject/$1');
$routes->post('hrms/admin/organization/financial-adjustments/push-payroll/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::financial_adjustments_push_payroll/$1');
$routes->post('hrms/admin/organization/approval-rules/store', '\Api\V1\HRMS\HRMSOrganizationApiController::approval_rules_store');

// Named shifts and scoped shift inheritance
$routes->post('hrms/admin/organization/shifts/store', '\Api\V1\HRMS\HRMSOrganizationApiController::store_shift');
$routes->post('hrms/admin/organization/shifts/status/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::shift_status/$1');
$routes->post('hrms/admin/organization/shift-assignments/store', '\Api\V1\HRMS\HRMSOrganizationApiController::store_shift_assignment');
$routes->post('hrms/admin/organization/shift-assignments/status/(:num)', '\Api\V1\HRMS\HRMSOrganizationApiController::shift_assignment_status/$1');

// Disabled: recalculate_day() not implemented on HRMSAttendanceApiController.
// $routes->post('hrms/admin/attendance/recalculate-day', '\Api\V1\HRMS\HRMSAttendanceApiController::recalculate_day');

// Debug route - remove later before production
// Disabled for production/live testing: $routes->get('hrms/admin/organization/debug', '\Api\V1\HRMS\HRMSOrganizationApiController::debug_organization');


$routes->get('hrms/admin/page/payroll', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_workspace');
$routes->get('hrms/admin/page/payroll-company-settings', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_company_settings');
$routes->get('hrms/admin/page/payroll-overview', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_overview');
$routes->get('hrms/admin/page/process-payroll', '\Api\V1\HRMS\HRMSPayrollApiController::process_payroll');
// Isolated standalone preview: legacy Process Payroll remains available until validation.
$routes->get('hrms/admin/page/process-payroll-v2', '\Api\V1\HRMS\HRMSPayrollV2ApiController::page');
$routes->post('hrms/admin/payroll-v2/action', '\Api\V1\HRMS\HRMSPayrollV2ApiController::action');
$routes->get('hrms/admin/page/salary-structure', '\Api\V1\HRMS\HRMSPayrollApiController::salary_structure');
$routes->get('hrms/admin/page/payroll-records', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_records');
// -----------------------------------------------------------------------------
// HRMS Payroll JSON / action endpoints
// -----------------------------------------------------------------------------
$routes->post('hrms/admin/payroll/salary-structure/save', '\Api\V1\HRMS\HRMSPayrollApiController::save_salary_structure');
$routes->post('hrms/admin/payroll/components/apply-month', '\Api\V1\HRMS\HRMSPayrollApiController::apply_company_component');
$routes->post('hrms/admin/payroll/components/save', '\Api\V1\HRMS\HRMSPayrollApiController::save_component_definition');
$routes->post('hrms/admin/payroll/adjustments/save', '\Api\V1\HRMS\HRMSPayrollApiController::save_payroll_adjustment');

$routes->post('hrms/admin/payroll/generate-draft', '\Api\V1\HRMS\HRMSPayrollApiController::generate_draft');
$routes->post('hrms/admin/payroll/submit-approval', '\Api\V1\HRMS\HRMSPayrollApiController::submit_for_approval');
$routes->post('hrms/admin/payroll/approve', '\Api\V1\HRMS\HRMSPayrollApiController::approve_payroll');
$routes->post('hrms/admin/payroll/lock', '\Api\V1\HRMS\HRMSPayrollApiController::lock_payroll');
$routes->post('hrms/admin/payroll/mark-payment-done', '\Api\V1\HRMS\HRMSPayrollApiController::mark_payment_done');
$routes->get('hrms/admin/payroll/register-download/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::download_register/$1');

$routes->post('hrms/admin/payroll/send-mock-erp', '\Api\V1\HRMS\HRMSPayrollApiController::send_mock_erp');
$routes->post('hrms/admin/payroll/retry-failed-erp', '\Api\V1\HRMS\HRMSPayrollApiController::retry_failed_erp');

$routes->post('hrms/admin/payroll/generate-payslips', '\Api\V1\HRMS\HRMSPayrollApiController::generate_payslips');
$routes->post('hrms/admin/payroll/release-payslips', '\Api\V1\HRMS\HRMSPayrollApiController::release_payslips');
$routes->post('hrms/admin/payroll/payslip-template', '\Api\V1\HRMS\HRMSPayrollApiController::save_payslip_template');
$routes->get('hrms/admin/payroll/payslip-preview', '\Api\V1\HRMS\HRMSPayrollApiController::payslip_preview');
$routes->get('hrms/admin/payroll/payslip-zip/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::payslip_zip/$1');

$routes->get('hrms/admin/payroll/run-details/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::run_details/$1');
$routes->get('hrms/admin/payroll/payslip-details/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::payslip_details/$1');
$routes->get('hrms/admin/payroll/payslip-download/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::payslip_download/$1');
$routes->get('hrms/admin/payroll/my-payslip-details/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::my_payslip_details/$1');
$routes->get('hrms/admin/payroll/my-payslip-view/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::my_payslip_view/$1');
$routes->get('hrms/admin/payroll/my-payslip-download/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::my_payslip_download/$1');

$routes->get('hrms/admin/payroll/review/data', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_review_data');
$routes->post('hrms/admin/payroll/review/lock/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_review_lock/$1');
$routes->post('hrms/admin/payroll/review/send-erp/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_review_send_erp/$1');
$routes->post('hrms/admin/payroll/review/send-finance/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_review_send_finance/$1');
$routes->get('hrms/admin/payroll/review/finance-status/(:num)', '\Api\V1\HRMS\HRMSPayrollApiController::payroll_review_finance_status/$1');
$routes->post('api/v1/hrms/payroll/finance-callback', '\Api\V1\HRMS\HRMSPayrollApiController::finance_callback');

//demo payment
$routes->post('hrms/admin/payroll/demo-payment', '\Api\V1\HRMS\HRMSPayrollApiController::complete_demo_payment');

// -----------------------------------------------------------------------------
// Settings module
// -----------------------------------------------------------------------------
// Page partial loaded by HRMS Admin shell: /hrms/admin/page/settings
$routes->get('hrms/admin/page/settings', '\Api\V1\HRMS\HRMSSettingsApiController::settings');

// Settings JSON/debug endpoints
$routes->get('hrms/admin/settings/data', '\Api\V1\HRMS\HRMSSettingsApiController::settings_data');
$routes->get('hrms/admin/settings/debug-db', '\Api\V1\HRMS\HRMSSettingsApiController::debug_settings_db');

// Settings update endpoints
$routes->post('hrms/admin/settings/company/save', '\Api\V1\HRMS\HRMSSettingsApiController::save_company');
$routes->post('hrms/admin/settings/admin/save', '\Api\V1\HRMS\HRMSSettingsApiController::save_admin');
$routes->post('hrms/admin/settings/general/save', '\Api\V1\HRMS\HRMSSettingsApiController::save_general');

// Logo/profile upload endpoints
$routes->post('hrms/admin/settings/logo/upload', '\Api\V1\HRMS\HRMSSettingsApiController::upload_logo');
$routes->post('hrms/admin/settings/admin-photo/upload', '\Api\V1\HRMS\HRMSSettingsApiController::upload_admin_photo');

// Company Documents & Policies (Settings tab backend)
$routes->get('hrms/admin/settings/documents/list', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::list');
$routes->get('hrms/admin/settings/documents/summary', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::summary');
$routes->get('hrms/admin/settings/documents/(:num)', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::get/$1');
$routes->post('hrms/admin/settings/documents/create', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::create');
$routes->post('hrms/admin/settings/documents/(:num)/update', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::update_draft/$1');
$routes->post('hrms/admin/settings/documents/(:num)/publish', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::publish/$1');
$routes->post('hrms/admin/settings/documents/(:num)/new-version', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::new_version/$1');
$routes->post('hrms/admin/settings/documents/(:num)/archive', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::archive/$1');
$routes->post('hrms/admin/settings/documents/(:num)/delete', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::delete/$1');
$routes->get('hrms/admin/settings/documents/(:num)/versions', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::versions/$1');
$routes->get('hrms/admin/settings/documents/(:num)/acknowledgments', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::acknowledgments/$1');
$routes->get('hrms/admin/settings/documents/(:num)/acknowledgments/export', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::acknowledgments_export/$1');
$routes->get('hrms/admin/settings/documents/version/(:num)/file', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::stream_file/$1');

// Employee self-service company documents (My Profile)
$routes->get('hrms/admin/employees/company-documents/list', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::my_list');
$routes->get('hrms/admin/employees/company-documents/(:num)', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::my_get/$1');
$routes->post('hrms/admin/employees/company-documents/(:num)/view', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::my_view/$1');
$routes->post('hrms/admin/employees/company-documents/(:num)/acknowledge', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::my_acknowledge/$1');
$routes->get('hrms/admin/employees/company-documents/version/(:num)/file', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::my_stream/$1');
$routes->get('hrms/admin/employees/company-documents/notifications', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::my_notifications');
$routes->post('hrms/admin/employees/company-documents/notifications/(:num)/read', '\Api\V1\HRMS\HRMSCompanyDocumentsApiController::my_notification_read/$1');

// Performance rules (Work Hive + Appraisals scoring)
$routes->get('hrms/admin/page/performance-rules', '\Api\V1\HRMS\HRMSPerformanceRulesApiController::performance_rules');
$routes->get('hrms/admin/performance-rules/data', '\Api\V1\HRMS\HRMSPerformanceRulesApiController::data');
$routes->post('hrms/admin/performance-rules/save', '\Api\V1\HRMS\HRMSPerformanceRulesApiController::save');

// Logs & Monitoring
$routes->get('hrms/admin/page/face-logs', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::face_logs');
$routes->get('hrms/admin/page/device-logs', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::device_logs');
$routes->get('hrms/admin/page/sync-runs', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::sync_runs');
$routes->get('hrms/admin/page/activity-logs', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::activity_logs');
$routes->get('hrms/admin/logs/face/data', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::face_logs_data');
$routes->get('hrms/admin/logs/face/detail/(:num)', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::face_log_detail/$1');
$routes->post('hrms/admin/logs/face/approve/(:num)', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::approve_face_log/$1');
$routes->post('hrms/admin/logs/face/reject/(:num)', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::reject_face_log/$1');
$routes->get('hrms/admin/logs/device/data', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::device_logs_data');
$routes->get('hrms/admin/logs/device/detail/(:any)', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::device_log_detail/$1');
$routes->get('hrms/admin/logs/sync-runs/data', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::sync_runs_data');
$routes->get('hrms/admin/logs/sync-runs/detail/(:num)', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::sync_run_detail/$1');
$routes->get('hrms/admin/logs/activity/data', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::activity_logs_data');
$routes->get('hrms/admin/logs/activity/detail/(:num)', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::activity_log_detail/$1');
$routes->match(['get', 'post'], 'hrms/admin/logs/face/sync', '\Api\V1\HRMS\HRMSLogsMonitoringApiController::sync_face_attendance');


// -----------------------------------------------------------------------------
// Roles & Permissions module
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/page/roles-permissions', '\Api\V1\HRMS\HRMSRolesApiController::roles_permissions');
$routes->get('hrms/admin/roles-permissions/data', '\Api\V1\HRMS\HRMSRolesApiController::data');
$routes->post('hrms/admin/roles-permissions/roles/save', '\Api\V1\HRMS\HRMSRolesApiController::save_role');
$routes->post('hrms/admin/roles-permissions/roles/disable', '\Api\V1\HRMS\HRMSRolesApiController::disable_role');
$routes->post('hrms/admin/roles-permissions/role-permissions/save', '\Api\V1\HRMS\HRMSRolesApiController::save_role_permissions');
$routes->post('hrms/admin/roles-permissions/users/assign-role', '\Api\V1\HRMS\HRMSRolesApiController::assign_user_role');
$routes->post('hrms/admin/roles-permissions/users/permissions/save', '\Api\V1\HRMS\HRMSRolesApiController::save_user_permissions');
$routes->get('hrms/admin/roles-permissions/audit-logs', '\Api\V1\HRMS\HRMSRolesApiController::audit_logs');

// -----------------------------------------------------------------------------
// HRMS Messages API TEST
// Remove this after final testing.
// -----------------------------------------------------------------------------
$routes->get('hrms/messages/test', static function () {
    return 'HRMS message route is working';
});


// -----------------------------------------------------------------------------
// HRMS Messages API
// Fully namespaced to avoid controller-resolution 404.
// -----------------------------------------------------------------------------
$routes->get('hrms/messages/init', '\Api\V1\HRMS\HRMSMessagesApiController::init');
$routes->get('hrms/messages/users/search', '\Api\V1\HRMS\HRMSMessagesApiController::searchUsers');
$routes->get('hrms/messages/threads', '\Api\V1\HRMS\HRMSMessagesApiController::threads');
$routes->get('hrms/messages/thread/(:num)', '\Api\V1\HRMS\HRMSMessagesApiController::thread/$1');

$routes->post('hrms/messages/start-direct', '\Api\V1\HRMS\HRMSMessagesApiController::startDirect');
$routes->post('hrms/messages/start-group', '\Api\V1\HRMS\HRMSMessagesApiController::startGroup');
$routes->post('hrms/messages/thread/(:num)/accept', '\Api\V1\HRMS\HRMSMessagesApiController::acceptThread/$1');
$routes->post('hrms/messages/thread/(:num)/decline', '\Api\V1\HRMS\HRMSMessagesApiController::declineThread/$1');
$routes->get('hrms/messages/group/(:num)/members', '\Api\V1\HRMS\HRMSMessagesApiController::groupMembers/$1');
$routes->post('hrms/messages/send', '\Api\V1\HRMS\HRMSMessagesApiController::send');
$routes->post('hrms/messages/mark-read', '\Api\V1\HRMS\HRMSMessagesApiController::markRead');
$routes->post('hrms/messages/thread/(:num)/read', '\Api\V1\HRMS\HRMSMessagesApiController::threadRead/$1');
$routes->post('hrms/messages/(:num)/edit', '\Api\V1\HRMS\HRMSMessagesApiController::editMessage/$1');
$routes->post('hrms/messages/(:num)/delete', '\Api\V1\HRMS\HRMSMessagesApiController::deleteMessage/$1');
$routes->post('hrms/messages/(:num)/reaction', '\Api\V1\HRMS\HRMSMessagesApiController::toggleReaction/$1');
$routes->post('hrms/messages/thread/(:num)/flags', '\Api\V1\HRMS\HRMSMessagesApiController::updateThreadFlags/$1');
$routes->post('hrms/messages/group/(:num)/rename', '\Api\V1\HRMS\HRMSMessagesApiController::renameGroup/$1');
$routes->post('hrms/messages/group/(:num)/members/add', '\Api\V1\HRMS\HRMSMessagesApiController::addGroupMembers/$1');
$routes->post('hrms/messages/group/(:num)/members/remove', '\Api\V1\HRMS\HRMSMessagesApiController::removeGroupMember/$1');
$routes->post('hrms/messages/group/(:num)/leave', '\Api\V1\HRMS\HRMSMessagesApiController::leaveGroup/$1');
$routes->get('hrms/messages/search', '\Api\V1\HRMS\HRMSMessagesApiController::searchConversations');
$routes->get('hrms/messages/thread/(:num)/search', '\Api\V1\HRMS\HRMSMessagesApiController::searchInThread/$1');

$routes->get('hrms/messages/attachment/(:num)', '\Api\V1\HRMS\HRMSMessagesApiController::downloadAttachment/$1');
$routes->get('hrms/messages/attachments/(:num)', '\Api\V1\HRMS\HRMSMessagesApiController::downloadAttachment/$1');

$routes->get('hrms/announcements/init',       '\Api\V1\HRMS\HRMSAnnouncementsApiController::init');
$routes->get('hrms/announcements/list',       '\Api\V1\HRMS\HRMSAnnouncementsApiController::list');
$routes->get('hrms/announcements/counts',     '\Api\V1\HRMS\HRMSAnnouncementsApiController::counts');
$routes->get('hrms/announcements/scope-data', '\Api\V1\HRMS\HRMSAnnouncementsApiController::scopeData');
$routes->post('hrms/announcements/create',    '\Api\V1\HRMS\HRMSAnnouncementsApiController::create');
$routes->post('hrms/announcements/mark-read', '\Api\V1\HRMS\HRMSAnnouncementsApiController::markRead');





// -----------------------------------------------------------------------------
// HRMS API v1 aliases - Requests, Roles, Settings, Messages, Announcements, Profile
// Old hrms/admin and hrms/messages URLs remain working; these clean aliases are for the ERP-style API pattern.
// -----------------------------------------------------------------------------
$routes->group('api/v1/hrms', ['namespace' => 'App\\Controllers'], static function ($routes) {
    $routes->get('requests', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::data');
    $routes->get('requests/lookups', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::lookups');
    $routes->post('requests/store', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::store');
    $routes->post('requests/approve/(:num)', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::approve/$1');
    $routes->post('requests/reject/(:num)', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::reject/$1');
    $routes->post('requests/cancel/(:num)', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::cancel/$1');
    $routes->post('requests/convert-to-exit/(:num)', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::convertToExit/$1');
    $routes->post('requests/convert-to-exit', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::convertToExit');
    $routes->post('requests/return-for-information/(:num)', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::returnForInformation/$1');
    $routes->post('requests/return-for-information', '\\Api\\V1\\HRMS\\HRMSRequestsApiController::returnForInformation');
    $routes->post('requests/convert-to-hr-case/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::convertToHrCase/$1');
    $routes->post('requests/convert-to-hr-case', '\Api\V1\HRMS\HRMSRequestsApiController::convertToHrCase');
    $routes->post('requests/open-employee-relations/(:num)', '\Api\V1\HRMS\HRMSRequestsApiController::openEmployeeRelationsFromExitRequest/$1');
    $routes->post('requests/open-employee-relations', '\Api\V1\HRMS\HRMSRequestsApiController::openEmployeeRelationsFromExitRequest');

    $routes->get('settings', '\\Api\\V1\\HRMS\\HRMSSettingsApiController::settings_data');
    $routes->post('settings/company/save', '\\Api\\V1\\HRMS\\HRMSSettingsApiController::save_company');
    $routes->post('settings/admin/save', '\\Api\\V1\\HRMS\\HRMSSettingsApiController::save_admin');
    $routes->post('settings/general/save', '\\Api\\V1\\HRMS\\HRMSSettingsApiController::save_general');
    $routes->post('settings/logo/upload', '\\Api\\V1\\HRMS\\HRMSSettingsApiController::upload_logo');
    $routes->post('settings/admin-photo/upload', '\\Api\\V1\\HRMS\\HRMSSettingsApiController::upload_admin_photo');

    $routes->get('settings/documents/list', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::list');
    $routes->get('settings/documents/summary', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::summary');
    $routes->get('settings/documents/(:num)', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::get/$1');
    $routes->post('settings/documents/create', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::create');
    $routes->post('settings/documents/(:num)/update', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::update_draft/$1');
    $routes->post('settings/documents/(:num)/publish', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::publish/$1');
    $routes->post('settings/documents/(:num)/new-version', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::new_version/$1');
    $routes->post('settings/documents/(:num)/archive', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::archive/$1');
$routes->post('settings/documents/(:num)/delete', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::delete/$1');
    $routes->get('settings/documents/(:num)/versions', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::versions/$1');
    $routes->get('settings/documents/(:num)/acknowledgments', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::acknowledgments/$1');
    $routes->get('settings/documents/(:num)/acknowledgments/export', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::acknowledgments_export/$1');
    $routes->get('settings/documents/version/(:num)/file', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::stream_file/$1');

    $routes->get('employees/company-documents/list', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::my_list');
    $routes->get('employees/company-documents/(:num)', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::my_get/$1');
    $routes->post('employees/company-documents/(:num)/view', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::my_view/$1');
    $routes->post('employees/company-documents/(:num)/acknowledge', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::my_acknowledge/$1');
    $routes->get('employees/company-documents/version/(:num)/file', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::my_stream/$1');
    $routes->get('employees/company-documents/notifications', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::my_notifications');
    $routes->post('employees/company-documents/notifications/(:num)/read', '\\Api\\V1\\HRMS\\HRMSCompanyDocumentsApiController::my_notification_read/$1');

    $routes->get('performance-rules', '\\Api\\V1\\HRMS\\HRMSPerformanceRulesApiController::data');
    $routes->post('performance-rules/save', '\\Api\\V1\\HRMS\\HRMSPerformanceRulesApiController::save');

    $routes->get('roles-permissions', '\\Api\\V1\\HRMS\\HRMSRolesApiController::data');
    $routes->post('roles-permissions/roles/save', '\\Api\\V1\\HRMS\\HRMSRolesApiController::save_role');
    $routes->post('roles-permissions/roles/disable', '\\Api\\V1\\HRMS\\HRMSRolesApiController::disable_role');
    $routes->post('roles-permissions/role-permissions/save', '\\Api\\V1\\HRMS\\HRMSRolesApiController::save_role_permissions');
    $routes->post('roles-permissions/users/assign-role', '\\Api\\V1\\HRMS\\HRMSRolesApiController::assign_user_role');
    $routes->post('roles-permissions/users/permissions/save', '\\Api\\V1\\HRMS\\HRMSRolesApiController::save_user_permissions');
    $routes->get('roles-permissions/audit-logs', '\\Api\\V1\\HRMS\\HRMSRolesApiController::audit_logs');

    $routes->get('messages/init', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::init');
    $routes->get('messages/users/search', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::searchUsers');
    $routes->get('messages/threads', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::threads');
    $routes->get('messages/thread/(:num)', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::thread/$1');
    $routes->post('messages/start-direct', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::startDirect');
    $routes->post('messages/start-group', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::startGroup');
    $routes->post('messages/thread/(:num)/accept', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::acceptThread/$1');
    $routes->post('messages/thread/(:num)/decline', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::declineThread/$1');
    $routes->get('messages/group/(:num)/members', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::groupMembers/$1');
    $routes->post('messages/send', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::send');
    $routes->post('messages/mark-read', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::markRead');
    $routes->post('messages/thread/(:num)/read', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::threadRead/$1');
    $routes->post('messages/(:num)/edit', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::editMessage/$1');
    $routes->post('messages/(:num)/delete', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::deleteMessage/$1');
    $routes->post('messages/(:num)/reaction', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::toggleReaction/$1');
    $routes->post('messages/thread/(:num)/flags', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::updateThreadFlags/$1');
    $routes->post('messages/group/(:num)/rename', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::renameGroup/$1');
    $routes->post('messages/group/(:num)/members/add', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::addGroupMembers/$1');
    $routes->post('messages/group/(:num)/members/remove', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::removeGroupMember/$1');
    $routes->post('messages/group/(:num)/leave', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::leaveGroup/$1');
    $routes->get('messages/search', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::searchConversations');
    $routes->get('messages/thread/(:num)/search', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::searchInThread/$1');
    $routes->get('messages/attachment/(:num)', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::downloadAttachment/$1');
    $routes->get('messages/attachments/(:num)', '\\Api\\V1\\HRMS\\HRMSMessagesApiController::downloadAttachment/$1');

    $routes->get('announcements/init', '\\Api\\V1\\HRMS\\HRMSAnnouncementsApiController::init');
    $routes->get('announcements/list', '\\Api\\V1\\HRMS\\HRMSAnnouncementsApiController::list');
    $routes->get('announcements/counts', '\\Api\\V1\\HRMS\\HRMSAnnouncementsApiController::counts');
    $routes->get('announcements/scope-data', '\\Api\\V1\\HRMS\\HRMSAnnouncementsApiController::scopeData');
    $routes->post('announcements/create', '\\Api\\V1\\HRMS\\HRMSAnnouncementsApiController::create');
    $routes->post('announcements/mark-read', '\\Api\\V1\\HRMS\\HRMSAnnouncementsApiController::markRead');

    $routes->get('users/profile', '\\Api\\V1\\HRMS\\HRMSUserProfileApiController::show');
    $routes->get('users/profile/(:num)', '\\Api\\V1\\HRMS\\HRMSUserProfileApiController::show/$1');
});


// Recruitment, Exit & Appreciation pages.
$routes->get('hrms/admin/page/employee-careers', 'HRMS\HRMSController::page/employee-careers');
$routes->get('hrms/admin/page/my-interviews', 'HRMS\HRMSController::page/my-interviews');
$routes->get('hrms/admin/page/recruitment-dashboard', 'HRMS\HRMSController::page/recruitment-dashboard');
$routes->get('hrms/admin/page/recruitment-hiring-jobs', 'HRMS\HRMSController::page/recruitment-hiring-jobs');
$routes->get('hrms/admin/page/recruitment-job-details', 'HRMS\HRMSController::page/recruitment-job-details');
$routes->get('hrms/admin/page/recruitment-candidate-pipeline', 'HRMS\HRMSController::page/recruitment-candidate-pipeline');
$routes->get('hrms/admin/page/recruitment-selection-offers', 'HRMS\HRMSController::page/recruitment-selection-offers');
$routes->get('hrms/admin/page/recruitment-setup', 'HRMS\HRMSController::page/recruitment-setup');

// Browser-only compatibility: no database or mutation logic is retained here.
$routes->addRedirect('hrms/admin/page/talent-overview', 'hrms/admin/page/recruitment-dashboard', 302);
$routes->addRedirect('hrms/admin/page/talent-hiring-requests', 'hrms/admin/page/recruitment-hiring-jobs', 302);
$routes->addRedirect('hrms/admin/page/talent-job-openings', 'hrms/admin/page/recruitment-hiring-jobs', 302);
$routes->addRedirect('hrms/admin/page/talent-candidates', 'hrms/admin/page/recruitment-candidate-pipeline', 302);
$routes->addRedirect('hrms/admin/page/talent-interviews', 'hrms/admin/page/recruitment-selection-offers', 302);
$routes->addRedirect('hrms/admin/page/talent-offers', 'hrms/admin/page/recruitment-selection-offers', 302);
$routes->addRedirect('hrms/admin/page/talent-onboarding', 'hrms/admin/page/recruitment-onboarding', 302);
$routes->addRedirect('hrms/admin/page/talent-employee-sync', 'hrms/admin/page/employee-list', 302);
$routes->addRedirect('hrms/admin/page/talent-public-forms', 'hrms/admin/page/recruitment-setup', 302);
$routes->addRedirect('hrms/admin/page/talent-exit-management', 'hrms/admin/page/exit-management-v2', 302);

$routes->get('hrms/admin/page/recruitment-jobs',       'HRMS\HRMSController::page/recruitment-jobs');
$routes->get('hrms/admin/page/recruitment-candidates', 'HRMS\HRMSController::page/recruitment-candidates');
$routes->get('hrms/admin/page/recruitment-onboarding', 'HRMS\HRMSController::page/recruitment-onboarding');
$routes->get('hrms/admin/page/recruitment-onboarding-workspace', 'HRMS\HRMSController::page/recruitment-onboarding-workspace');
$routes->get('hrms/admin/page/appreciation',           'HRMS\HRMSController::page/appreciation');


// Retired Recruitment V2 browser routes stay as explicit compatibility redirects.
// This prevents stale bookmarks from reopening the superseded preview workflow.
$routes->addRedirect('hrms/admin/page/recruitment-v2-overview', 'hrms/admin/page/recruitment-dashboard', 302);
$routes->addRedirect('hrms/admin/page/recruitment-v2-hiring', 'hrms/admin/page/recruitment-hiring-jobs', 302);
$routes->addRedirect('hrms/admin/page/recruitment-v2-candidates', 'hrms/admin/page/recruitment-candidate-pipeline', 302);
$routes->addRedirect('hrms/admin/page/recruitment-v2-employee-careers', 'hrms/admin/page/employee-careers', 302);

// -----------------------------------------------------------------------------
// Recruitment canonical internal APIs
// New development uses /hrms/admin/recruitment/*.
// Legacy mutation APIs are intentionally absent; browser/public compatibility is declared explicitly.
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/recruitment/referrals/overview', '\Api\V1\HRMS\Recruitment\RecruitmentReferralApiController::overview');
$routes->get('hrms/admin/recruitment/dashboard/data', '\Api\V1\HRMS\Recruitment\RecruitmentDashboardApiController::data');
$routes->get('hrms/admin/recruitment/lookups', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::lookups');
$routes->get('hrms/admin/recruitment/jobs', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::jobs');
$routes->post('hrms/admin/recruitment/jobs/create', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::createJob');
$routes->post('hrms/admin/recruitment/jobs/create-from-capacity', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::createCapacityJob');
$routes->post('hrms/admin/recruitment/jobs/update', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::updateJob');
$routes->post('hrms/admin/recruitment/jobs/status', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::changeJobStatus');
$routes->get('hrms/admin/recruitment/jobs/source-links/view', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::jobSourceLinksView');
$routes->post('hrms/admin/recruitment/jobs/source-links', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::jobSourceLinks');
$routes->get('hrms/admin/recruitment/workforce-plan/data', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::workforcePlanData');
$routes->post('hrms/admin/recruitment/workforce-plan/save', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::saveWorkforcePlan');
$routes->post('hrms/admin/recruitment/workforce-plan/status', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::updateWorkforcePlanStatus');
$routes->post('hrms/admin/recruitment/workforce-plan/apply-increase', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::applyWorkforcePlanIncrease');

// Candidate Pipeline canonical APIs
$routes->get('hrms/admin/recruitment/candidate-pipeline/summary', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::summary');
$routes->get('hrms/admin/recruitment/candidate-pipeline/lookups', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::lookups');
$routes->get('hrms/admin/recruitment/applications', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::applications');
$routes->get('hrms/admin/recruitment/applications/inbox', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::inbox');
$routes->post('hrms/admin/recruitment/applications/create', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::createApplication');
$routes->post('hrms/admin/recruitment/applications/intake-submission', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::ingestPublicSubmission');
$routes->post('hrms/admin/recruitment/applications/stage', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::moveApplicationStage');
$routes->post('hrms/admin/recruitment/applications/reject', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::rejectApplication');
$routes->post('hrms/admin/recruitment/applications/hold', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::holdApplication');
$routes->get('hrms/admin/recruitment/applications/communications', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::communicationHistory');
$routes->post('hrms/admin/recruitment/applications/communications/retry', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::retryCommunication');
$routes->post('hrms/admin/recruitment/communications/process-due', '\Api\V1\HRMS\Recruitment\RecruitmentCommunicationsApiController::processDue');
$routes->get('hrms/admin/recruitment/communications/health', '\Api\V1\HRMS\Recruitment\RecruitmentCommunicationsApiController::health');
$routes->get('hrms/admin/recruitment/candidates', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::candidates');
$routes->get('hrms/admin/recruitment/candidates/detail', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::candidateDetail');
$routes->get('hrms/admin/recruitment/applications/workspace', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::workspace');
$routes->get('hrms/admin/recruitment/candidates/documents/(:num)/download', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::downloadCandidateDocument/$1');
$routes->get('hrms/admin/recruitment/applications/submissions/(:num)/file', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::downloadSubmissionFile/$1');
$routes->get('hrms/admin/recruitment/candidates/duplicates', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::duplicateCheck');
$routes->post('hrms/admin/recruitment/candidate-pool/update', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::updateCandidatePool');


// Selection & Offers canonical APIs
$routes->get('hrms/admin/recruitment/selection/lookups', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::lookups');
$routes->get('hrms/admin/recruitment/interviews', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::interviews');
$routes->get('hrms/admin/recruitment/interviews/detail', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::interviewDetail');
$routes->post('hrms/admin/recruitment/interviews/schedule', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::scheduleInterview');
$routes->post('hrms/admin/recruitment/interviews/reschedule', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::rescheduleInterview');
$routes->post('hrms/admin/recruitment/interviews/cancel', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::cancelInterview');
$routes->post('hrms/admin/recruitment/interviews/complete', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::completeInterview');
$routes->post('hrms/admin/recruitment/interviews/notifications/retry', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::retryInterviewNotification');
$routes->post('hrms/admin/recruitment/interviews/scorecard', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::submitScorecard');
$routes->get('hrms/admin/recruitment/decisions', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::decisions');
$routes->get('hrms/admin/recruitment/decisions/detail', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::decisionDetail');
$routes->post('hrms/admin/recruitment/decisions/save', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::saveDecision');
// Pre-Offer Phase 1: HR prepares LOI + required-document checklist. No candidate send/upload routes yet.
$routes->get('hrms/admin/recruitment/pre-offer', '\Api\V1\HRMS\Recruitment\PreOfferApiController::detail');
$routes->post('hrms/admin/recruitment/pre-offer/save', '\Api\V1\HRMS\Recruitment\PreOfferApiController::save');
$routes->post('hrms/admin/recruitment/pre-offer/send', '\Api\V1\HRMS\Recruitment\PreOfferApiController::send');
$routes->post('hrms/admin/recruitment/pre-offer/resend', '\Api\V1\HRMS\Recruitment\PreOfferApiController::resend');
$routes->post('hrms/admin/recruitment/pre-offer/review', '\Api\V1\HRMS\Recruitment\PreOfferApiController::reviewDocument');
$routes->post('hrms/admin/recruitment/pre-offer/request-correction', '\Api\V1\HRMS\Recruitment\PreOfferApiController::requestCorrection');
$routes->get('hrms/admin/recruitment/pre-offer/(:num)/loi', '\Api\V1\HRMS\Recruitment\PreOfferApiController::loi/$1');
$routes->get('hrms/admin/recruitment/pre-offer/document/(:num)/file', '\Api\V1\HRMS\Recruitment\PreOfferApiController::candidateDocument/$1');
$routes->get('hrms/admin/recruitment/offers', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::offers');
$routes->get('hrms/admin/recruitment/offers/detail', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::offerDetail');
$routes->post('hrms/admin/recruitment/offers/preview-draft', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::previewOfferDraft');
$routes->post('hrms/admin/recruitment/offers/resend', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::resendOffer');
$routes->post('hrms/admin/recruitment/offers/create', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::createOffer');
$routes->post('hrms/admin/recruitment/offers/update', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::updateOffer');
$routes->post('hrms/admin/recruitment/offers/upload-letter', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::uploadOfferLetter');
$routes->post('hrms/admin/recruitment/offers/send', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::sendOffer');
$routes->post('hrms/admin/recruitment/offers/response', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::recordOfferResponse');
$routes->post('hrms/admin/recruitment/offers/expire', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::expireOffer');
$routes->post('hrms/admin/recruitment/offers/cancel', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::cancelOffer');
$routes->post('hrms/admin/recruitment/offers/handoff', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::createHandoff');
$routes->get('hrms/admin/recruitment/offers/(:num)/preview', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::previewOfferLetter/$1');
$routes->get('hrms/admin/recruitment/offers/(:num)/download', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::downloadOfferLetter/$1');


// Recruitment Setup canonical APIs
$routes->get('hrms/admin/recruitment/setup/overview', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::overview');
$routes->post('hrms/admin/recruitment/setup/careers/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveCareers');
$routes->post('hrms/admin/recruitment/setup/workflow/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveWorkflow');
$routes->post('hrms/admin/recruitment/setup/interview-kit/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveInterviewKit');
$routes->post('hrms/admin/recruitment/setup/offer-template/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveOfferTemplate');
$routes->post('hrms/admin/recruitment/setup/communication/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveCommunication');
$routes->post('hrms/admin/recruitment/setup/onboarding-letter/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveOnboardingAcknowledgementTemplate');
$routes->post('hrms/admin/recruitment/setup/referral/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveReferralPolicy');
$routes->post('hrms/admin/recruitment/setup/source/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveSource');
$routes->post('hrms/admin/recruitment/setup/sla/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveSla');
$routes->post('hrms/admin/recruitment/setup/status', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::updateStatus');
$routes->get('hrms/admin/recruitment/setup/application-forms', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::applicationForms');
$routes->post('hrms/admin/recruitment/setup/application-forms/template/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveApplicationFormTemplate');
$routes->post('hrms/admin/recruitment/setup/application-forms/create-link', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::createApplicationFormLink');
$routes->post('hrms/admin/recruitment/setup/application-forms/send-email', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::sendApplicationFormInvite');
$routes->post('hrms/admin/recruitment/setup/application-forms/resend-email', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::resendApplicationFormInvite');
$routes->post('hrms/admin/recruitment/setup/application-forms/cancel-email', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::cancelApplicationFormInvite');
$routes->post('hrms/admin/recruitment/setup/application-forms/delete-email', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::deleteApplicationFormInvite');
$routes->post('hrms/admin/recruitment/setup/application-forms/cancel-link', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::cancelApplicationFormLink');

// Canonical Recruitment onboarding APIs.
$routes->get('hrms/admin/recruitment/onboarding', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboarding');
$routes->get('hrms/admin/recruitment/onboarding/tasks/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingTasks/$1');
$routes->post('hrms/admin/recruitment/onboarding/tasks/update', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::updateOnboardingTask');
$routes->post('hrms/admin/recruitment/onboarding/ready', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::markOnboardingReady');
$routes->post('hrms/admin/recruitment/onboarding/cancel', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::cancelOnboarding');
$routes->post('hrms/admin/recruitment/onboarding/verify-efactor', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::verifyOnboardingEfactor');
$routes->post('hrms/admin/recruitment/onboarding/convert-employee', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::convertOnboardingToEmployee');
$routes->get('hrms/admin/recruitment/onboarding/readiness/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingReadiness/$1');
$routes->get('hrms/admin/recruitment/onboarding/placement-options/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingPlacementOptions/$1');
$routes->post('hrms/admin/recruitment/onboarding/update-placement', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::updateOnboardingPlacement');
$routes->get('hrms/admin/recruitment/onboarding/pre-offer/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingPreOfferDocuments/$1');
$routes->get('hrms/admin/recruitment/onboarding/pre-offer/document/(:num)/file', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::previewOnboardingPreOfferDocument/$1');
$routes->get('hrms/admin/recruitment/onboarding/uploads/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingSimpleUploads/$1');
$routes->post('hrms/admin/recruitment/onboarding/uploads/upload', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::uploadSimpleOnboardingDocument');
$routes->get('hrms/admin/recruitment/onboarding/uploads/file/(:num)/preview', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::previewSimpleOnboardingDocument/$1');
$routes->get('hrms/admin/recruitment/onboarding/uploads/file/(:num)/download', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::downloadSimpleOnboardingDocument/$1');
$routes->post('hrms/admin/recruitment/onboarding/uploads/delete', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::deleteSimpleOnboardingDocument');
$routes->get('hrms/admin/recruitment/onboarding/documents/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingDocuments/$1');
$routes->post('hrms/admin/recruitment/onboarding/documents/local/upload', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::uploadOnboardingLocalDocument');
$routes->get('hrms/admin/recruitment/onboarding/documents/local/(:num)/preview', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::previewOnboardingLocalDocument/$1');
$routes->get('hrms/admin/recruitment/onboarding/documents/local/(:num)/download', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::downloadOnboardingLocalDocument/$1');
$routes->post('hrms/admin/recruitment/onboarding/documents/local/(:num)/verify', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::verifyOnboardingLocalDocument/$1');
$routes->post('hrms/admin/recruitment/onboarding/documents/local/(:num)/reject', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::rejectOnboardingLocalDocument/$1');
$routes->get('hrms/admin/recruitment/onboarding/assets/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingAssets/$1');
$routes->post('hrms/admin/recruitment/onboarding/assets/save', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::saveOnboardingAsset');
$routes->post('hrms/admin/recruitment/onboarding/assets/status', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::updateOnboardingAssetStatus');
$routes->post('hrms/admin/recruitment/onboarding/assets/delete', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::deleteOnboardingAsset');
$routes->get('hrms/admin/recruitment/onboarding/acknowledgements/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingAcknowledgements/$1');
$routes->post('hrms/admin/recruitment/onboarding/acknowledgements/save', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::saveOnboardingAcknowledgement');
$routes->post('hrms/admin/recruitment/onboarding/acknowledgements/status', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::updateOnboardingAcknowledgementStatus');
$routes->post('hrms/admin/recruitment/onboarding/acknowledgements/delete', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::deleteOnboardingAcknowledgement');
$routes->post('hrms/admin/recruitment/onboarding/acknowledgements/candidate-link', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::createCandidateAcknowledgementLink');
$routes->post('hrms/admin/recruitment/onboarding/acknowledgements/upload-signed', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::uploadSignedOnboardingAcknowledgement');
$routes->get('hrms/admin/recruitment/onboarding/acknowledgements/signed-file/(:num)', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::downloadSignedOnboardingAcknowledgement/$1');
$routes->get('hrms/admin/recruitment/onboarding/factor-assets/document-types', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingFactorDocumentTypes');
$routes->get('hrms/admin/recruitment/onboarding/factor-assets/(:num)/documents', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingFactorDocuments/$1');
$routes->post('hrms/admin/recruitment/onboarding/factor-assets/(:num)/documents/save', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::saveOnboardingFactorDocument/$1');
$routes->get('hrms/admin/recruitment/onboarding/document-requirements', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingDocumentRequirements');
$routes->post('hrms/admin/recruitment/onboarding/documents/requirements/save', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::saveOnboardingDocumentRequirement');
$routes->post('hrms/admin/recruitment/onboarding/documents/requirements/delete', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::deleteOnboardingDocumentRequirement');
$routes->get('hrms/admin/recruitment/onboarding/task-requirements', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::onboardingTaskRequirements');
$routes->post('hrms/admin/recruitment/onboarding/task-requirements/save', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::saveOnboardingTaskRequirement');
$routes->post('hrms/admin/recruitment/onboarding/task-requirements/delete', '\Api\V1\HRMS\Recruitment\RecruitmentOnboardingApiController::deleteOnboardingTaskRequirement');

// Exit Management V1 routes were retired on 2026-12-11; Exit Management V2 below is the only Exit workspace.
// Exit Management V2 — clean lifecycle.
$routes->get('hrms/admin/exit-v2/cases', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::cases');
$routes->get('hrms/admin/exit-v2/cases/(:num)', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::caseDetail/$1');
$routes->get('hrms/admin/exit-v2/employees', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::employees');
$routes->get('hrms/admin/exit-v2/requests', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::exitRequests');
$routes->get('hrms/admin/exit-v2/requests/(:num)', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::exitRequestDetail/$1');
$routes->post('hrms/admin/exit-v2/requests/(:num)/take', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::takeExitRequest/$1');
$routes->post('hrms/admin/exit-v2/requests/(:num)/return', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::returnExitRequest/$1');
$routes->post('hrms/admin/exit-v2/requests/(:num)/reject', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::rejectExitRequest/$1');
$routes->post('hrms/admin/exit-v2/cases/create', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::createCase');
$routes->post('hrms/admin/exit-v2/cases/(:num)/submit', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::submitCase/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/approve', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::approveCase/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/reject', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::rejectCase/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/hold', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::holdCase/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/resume', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::resumeCase/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/cancel', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::cancelCase/$1');
$routes->post('hrms/admin/exit-v2/tasks/(:num)/update', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::updateTask/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/tasks/create', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::createTask/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/tasks/approve-empty', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::approveEmptyChecklist/$1');
$routes->post('hrms/admin/exit-v2/tasks/(:num)/edit', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::editTask/$1');
$routes->post('hrms/admin/exit-v2/tasks/(:num)/proof', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::uploadTaskProof/$1');
$routes->get('hrms/admin/exit-v2/proof/(:num)/download', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::downloadTaskProof/$1');
$routes->get('hrms/admin/exit-v2/task-templates', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::templates');
$routes->post('hrms/admin/exit-v2/task-templates/create', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::createTemplate');
$routes->post('hrms/admin/exit-v2/task-templates/(:num)/update', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::updateTemplate/$1');
$routes->get('hrms/admin/exit-v2/cases/(:num)/readiness', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::readiness/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/complete', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::completeCase/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/withdrawal/request', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::requestWithdrawal/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/withdrawal/approve', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::approveWithdrawal/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/withdrawal/decline', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::declineWithdrawal/$1');
$routes->get('hrms/admin/exit-v2/cases/(:num)/settlement', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::settlement/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/settlement/ensure', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::settlementEnsure/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/settlement/recalculate', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::settlementRecalculate/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/settlement/ready', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::settlementMarkReady/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/settlement/finalize', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::settlementFinalize/$1');
$routes->post('hrms/admin/exit-v2/cases/(:num)/settlement/reopen', '\Api\V1\HRMS\ExitManagementV2\ExitManagementV2ApiController::settlementReopen/$1');


// Employee Relations V2 — simple Open -> Resolved -> Closed workflow.
$routes->get('hrms/admin/employee-relations-v2/cases', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::cases');
$routes->get('hrms/admin/employee-relations-v2/cases/(:num)', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::caseDetail/$1');
$routes->get('hrms/admin/employee-relations-v2/people', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::people');
$routes->get('hrms/admin/employee-relations-v2/requests', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::requests');
$routes->get('hrms/admin/employee-relations-v2/requests/(:num)', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::requestDetail/$1');
$routes->post('hrms/admin/employee-relations-v2/requests/(:num)/take', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::takeRequest/$1');
$routes->post('hrms/admin/employee-relations-v2/requests/(:num)/return', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::returnRequest/$1');
$routes->post('hrms/admin/employee-relations-v2/requests/(:num)/reject', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::rejectRequest/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/create', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::createCase');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/people', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::addPerson/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/entries', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::addEntry/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/resolution', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::saveResolution/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/actions', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::addAction/$1');
$routes->post('hrms/admin/employee-relations-v2/actions/(:num)/update', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::updateAction/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/resolve', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::resolveCase/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/close', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::closeCase/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/hold', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::holdCase/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/resume', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::resumeCase/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/cancel', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::cancelCase/$1');
$routes->post('hrms/admin/employee-relations-v2/cases/(:num)/start-exit', '\Api\V1\HRMS\EmployeeRelationsV2\EmployeeRelationsV2ApiController::startExitProcess/$1');

// Canonical HR Cases / Employee Relations APIs.
$routes->get('hrms/admin/hr-cases/dashboard', '\Api\V1\HRMS\HrCases\HrCasesApiController::pageDashboard');
$routes->get('hrms/admin/hr-cases/cases', '\Api\V1\HRMS\HrCases\HrCasesApiController::cases');
$routes->get('hrms/admin/hr-cases/people', '\Api\V1\HRMS\HrCases\HrCasesApiController::people');
$routes->get('hrms/admin/hr-cases/cases/(:num)', '\Api\V1\HRMS\HrCases\HrCasesApiController::caseWorkspace/$1');
$routes->post('hrms/admin/hr-cases/cases/create', '\Api\V1\HRMS\HrCases\HrCasesApiController::createCase');
$routes->post('hrms/admin/hr-cases/cases/triage', '\Api\V1\HRMS\HrCases\HrCasesApiController::triage');
$routes->post('hrms/admin/hr-cases/cases/start-review', '\Api\V1\HRMS\HrCases\HrCasesApiController::startReview');
$routes->post('hrms/admin/hr-cases/cases/assign', '\Api\V1\HRMS\HrCases\HrCasesApiController::assign');
$routes->post('hrms/admin/hr-cases/cases/transition', '\Api\V1\HRMS\HrCases\HrCasesApiController::transition');
$routes->post('hrms/admin/hr-cases/cases/participants/add', '\Api\V1\HRMS\HrCases\HrCasesApiController::addParticipant');
$routes->post('hrms/admin/hr-cases/cases/evidence/add', '\Api\V1\HRMS\HrCases\HrCasesApiController::addEvidence');
$routes->get('hrms/admin/hr-cases/cases/evidence/(:num)/file', '\Api\V1\HRMS\HrCases\HrCasesApiController::evidenceFile/$1');
$routes->post('hrms/admin/hr-cases/cases/statements/request', '\Api\V1\HRMS\HrCases\HrCasesApiController::requestStatement');
$routes->post('hrms/admin/hr-cases/cases/statements/record', '\Api\V1\HRMS\HrCases\HrCasesApiController::recordStatement');
$routes->get('hrms/admin/hr-cases/cases/statements/detail', '\Api\V1\HRMS\HrCases\HrCasesApiController::statementDetail');
$routes->post('hrms/admin/hr-cases/cases/statements/submit', '\Api\V1\HRMS\HrCases\HrCasesApiController::submitStatement');
$routes->post('hrms/admin/hr-cases/cases/findings/record', '\Api\V1\HRMS\HrCases\HrCasesApiController::recordFinding');
$routes->post('hrms/admin/hr-cases/cases/decisions/save', '\Api\V1\HRMS\HrCases\HrCasesApiController::saveDecision');
$routes->post('hrms/admin/hr-cases/cases/decisions/finalize', '\Api\V1\HRMS\HrCases\HrCasesApiController::finalizeDecision');
$routes->post('hrms/admin/hr-cases/cases/approvals/decide', '\Api\V1\HRMS\HrCases\HrCasesApiController::decideApproval');
$routes->post('hrms/admin/hr-cases/cases/actions/add', '\Api\V1\HRMS\HrCases\HrCasesApiController::addAction');
$routes->post('hrms/admin/hr-cases/cases/actions/update', '\Api\V1\HRMS\HrCases\HrCasesApiController::updateAction');
$routes->post('hrms/admin/hr-cases/cases/actions/warning/issue', '\Api\V1\HRMS\HrCases\HrCasesApiController::issueDisciplinaryWarning');
$routes->post('hrms/admin/hr-cases/cases/actions/warning/receipt', '\Api\V1\HRMS\HrCases\HrCasesApiController::recordDisciplinaryWarningReceipt');
$routes->post('hrms/admin/hr-cases/cases/actions/warning/acknowledge', '\Api\V1\HRMS\HrCases\HrCasesApiController::acknowledgeDisciplinaryWarning');
$routes->post('hrms/admin/hr-cases/cases/actions/retention-decision', '\Api\V1\HRMS\HrCases\HrCasesApiController::recordRetentionDecision');
$routes->post('hrms/admin/hr-cases/cases/contact-attempts/add', '\Api\V1\HRMS\HrCases\HrCasesApiController::addContactAttempt');
$routes->post('hrms/admin/hr-cases/cases/refer/pip', '\Api\V1\HRMS\HrCases\HrCasesApiController::referPip');
$routes->post('hrms/admin/hr-cases/cases/refer/exit', '\Api\V1\HRMS\HrCases\HrCasesApiController::referExit');
$routes->get('hrms/admin/hr-cases/insights', '\Api\V1\HRMS\HrCases\HrCasesApiController::insights');
$routes->get('hrms/admin/hr-cases/audit', '\Api\V1\HRMS\HrCases\HrCasesApiController::audit');
$routes->get('hrms/admin/hr-cases/types', '\Api\V1\HRMS\HrCases\HrCasesApiController::types');
$routes->get('hrms/admin/hr-cases/capabilities', '\Api\V1\HRMS\HrCases\HrCasesApiController::capabilities');
$routes->post('hrms/admin/hr-cases/escalations/evaluate', '\Api\V1\HRMS\HrCases\HrCasesApiController::evaluateEscalations');

// Canonical public Recruitment routes. Historical public URLs remain read/write aliases to the same canonical controller.
$routes->get('hrms/public/recruitment/careers/(:segment)', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::showCareers/$1');
$routes->get('hrms/public/recruitment/form/(:segment)', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::showForm/$1');
$routes->post('hrms/public/recruitment/form/(:segment)/submit', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::submitForm/$1');
$routes->get('hrms/public/recruitment/job/(:segment)', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::showJob/$1');
$routes->get('hrms/public/recruitment/pre-offer', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::showPreOfferDocuments');
$routes->post('hrms/public/recruitment/pre-offer/document/(:num)/upload', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::uploadPreOfferDocument/$1');
$routes->post('hrms/public/recruitment/pre-offer/submit', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::submitPreOfferDocuments');
$routes->get('hrms/public/recruitment/pre-offer/loi', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::downloadPreOfferLoi');
$routes->get('hrms/public/recruitment/pre-offer/(:segment)', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::openPreOffer/$1');
$routes->get('hrms/public/recruitment/offer/(:segment)', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::showOffer/$1');
$routes->post('hrms/public/recruitment/offer/(:segment)/respond', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::respondToOffer/$1');
$routes->get('hrms/public/recruitment/offer/(:segment)/document', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::downloadOffer/$1');
$routes->get('hrms/public/recruitment/acknowledgement/(:segment)', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::showAcknowledgement/$1');
$routes->post('hrms/public/recruitment/acknowledgement/(:segment)/respond', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::respondToAcknowledgement/$1');
$routes->get('hrms/public/talent/form/(:segment)', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::showForm/$1');
$routes->post('hrms/public/talent/form/(:segment)/submit', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::submitForm/$1');
$routes->get('hrms/public/careers/job/(:segment)', '\Api\V1\HRMS\Recruitment\RecruitmentPublicApiController::showJob/$1');

// -----------------------------------------------------------------------------
// Performance Management V1 foundation APIs
// Additive only; legacy Appraisals V1 remains independent.
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/performance/foundation-status', '\Api\V1\HRMS\Performance\PerformanceApiController::foundationStatus');
$routes->get('hrms/admin/performance/bootstrap', '\Api\V1\HRMS\Performance\PerformanceApiController::bootstrap');
$routes->get('hrms/admin/performance/team', '\Api\V1\HRMS\Performance\PerformanceApiController::team');
$routes->get('hrms/admin/performance/profile/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::profile/$1');
$routes->get('hrms/admin/performance/periods', '\Api\V1\HRMS\Performance\PerformanceApiController::periods');
$routes->post('hrms/admin/performance/periods/save', '\Api\V1\HRMS\Performance\PerformanceApiController::savePeriod');
$routes->get('hrms/admin/performance/employees', '\Api\V1\HRMS\Performance\PerformanceApiController::employees');
$routes->get('hrms/admin/performance/objectives', '\Api\V1\HRMS\Performance\PerformanceApiController::objectives');
$routes->post('hrms/admin/performance/objectives/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveObjective');
$routes->post('hrms/admin/performance/objectives/cancel', '\Api\V1\HRMS\Performance\PerformanceApiController::cancelObjective');
$routes->post('hrms/admin/performance/objectives/progress', '\Api\V1\HRMS\Performance\PerformanceApiController::updateProgress');
$routes->post('hrms/admin/performance/objectives/verify', '\Api\V1\HRMS\Performance\PerformanceApiController::verifyProgress');
$routes->get('hrms/admin/performance/objectives/(:num)/history', '\Api\V1\HRMS\Performance\PerformanceApiController::objectiveHistory/$1');
$routes->get('hrms/admin/performance/kras', '\Api\V1\HRMS\Performance\PerformanceApiController::kras');
$routes->post('hrms/admin/performance/kras/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveKra');
$routes->post('hrms/admin/performance/kras/save-with-kpis', '\Api\V1\HRMS\Performance\PerformanceApiController::saveKraWithKpis');
$routes->post('hrms/admin/performance/kras/complete', '\Api\V1\HRMS\Performance\PerformanceApiController::completeKra');
$routes->get('hrms/admin/performance/kpis', '\Api\V1\HRMS\Performance\PerformanceApiController::kpis');
$routes->post('hrms/admin/performance/kpis/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveKpi');
$routes->post('hrms/admin/performance/kpis/progress', '\Api\V1\HRMS\Performance\PerformanceApiController::updateKpiProgress');
$routes->post('hrms/admin/performance/kpis/evidence', '\Api\V1\HRMS\Performance\PerformanceApiController::addKpiEvidence');
$routes->post('hrms/admin/performance/kpis/evidence/upload', '\Api\V1\HRMS\Performance\PerformanceApiController::uploadKpiEvidence');
$routes->get('hrms/admin/performance/kpis/evidence/(:num)/download', '\Api\V1\HRMS\Performance\PerformanceApiController::downloadKpiEvidence/$1');
$routes->post('hrms/admin/performance/kpis/submit', '\Api\V1\HRMS\Performance\PerformanceApiController::submitKpi');
$routes->post('hrms/admin/performance/kpis/verify', '\Api\V1\HRMS\Performance\PerformanceApiController::verifyKpi');
$routes->get('hrms/admin/performance/kpis/(:num)/history', '\Api\V1\HRMS\Performance\PerformanceApiController::kpiHistory/$1');
$routes->get('hrms/admin/performance/frameworks', '\Api\V1\HRMS\Performance\PerformanceApiController::frameworks');
$routes->post('hrms/admin/performance/frameworks/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveFramework');
$routes->get('hrms/admin/performance/review-models', '\Api\V1\HRMS\Performance\PerformanceApiController::reviewModels');
$routes->post('hrms/admin/performance/review-models/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveReviewModel');
$routes->get('hrms/admin/performance/quarterly-reviews', '\Api\V1\HRMS\Performance\PerformanceApiController::quarterlyReviews');
$routes->post('hrms/admin/performance/quarterly-reviews/create', '\Api\V1\HRMS\Performance\PerformanceApiController::createQuarterlyReview');
$routes->post('hrms/admin/performance/quarterly-reviews/reviewer', '\Api\V1\HRMS\Performance\PerformanceApiController::assignQuarterlyReviewer');
$routes->post('hrms/admin/performance/quarterly-reviews/reviewer/remove', '\Api\V1\HRMS\Performance\PerformanceApiController::removeQuarterlyReviewer');
$routes->post('hrms/admin/performance/quarterly-reviews/rating', '\Api\V1\HRMS\Performance\PerformanceApiController::saveQuarterlyRating');
$routes->get('hrms/admin/performance/quarterly-reviews/(:num)/calculation', '\Api\V1\HRMS\Performance\PerformanceApiController::quarterlyCalculation/$1');
$routes->post('hrms/admin/performance/quarterly-reviews/complete', '\Api\V1\HRMS\Performance\PerformanceApiController::completeQuarterlyReview');
$routes->post('hrms/admin/performance/quarterly-reviews/finalize', '\Api\V1\HRMS\Performance\PerformanceApiController::finalizeQuarterlyReview');
$routes->get('hrms/admin/performance/annual-summary', '\Api\V1\HRMS\Performance\PerformanceApiController::annualSummary');
$routes->get('hrms/admin/performance/outcome-rules', '\Api\V1\HRMS\Performance\PerformanceApiController::outcomeRules');
$routes->post('hrms/admin/performance/outcome-rules/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveOutcomeRules');
$routes->get('hrms/admin/performance/achievement', '\Api\V1\HRMS\Performance\PerformanceApiController::achievement');
$routes->get('hrms/admin/performance/bands', '\Api\V1\HRMS\Performance\PerformanceApiController::bands');
$routes->post('hrms/admin/performance/bands/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveBand');
$routes->get('hrms/admin/performance/reviews', '\Api\V1\HRMS\Performance\PerformanceApiController::reviews');
$routes->get('hrms/admin/performance/reviews/launch-preview/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::appraisalReviewerLaunchPreview/$1');
$routes->get('hrms/admin/performance/reviews/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::review/$1');
$routes->post('hrms/admin/performance/reviews/create', '\Api\V1\HRMS\Performance\PerformanceApiController::createReview');
$routes->post('hrms/admin/performance/reviews/bulk-send', '\Api\V1\HRMS\Performance\PerformanceApiController::bulkCreateReviews');
$routes->post('hrms/admin/performance/reviews/self-submit', '\Api\V1\HRMS\Performance\PerformanceApiController::submitSelfReview');
$routes->post('hrms/admin/performance/reviews/manager-complete', '\Api\V1\HRMS\Performance\PerformanceApiController::completeManagerReview');
$routes->post('hrms/admin/performance/reviews/finalize', '\Api\V1\HRMS\Performance\PerformanceApiController::finalizeReview');
$routes->get('hrms/admin/performance/reviewer-tasks', '\Api\V1\HRMS\Performance\PerformanceApiController::reviewerTasks');
$routes->get('hrms/admin/performance/reviewer-tasks/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::reviewerTask/$1');
$routes->post('hrms/admin/performance/reviewer-tasks/(:num)/submit', '\Api\V1\HRMS\Performance\PerformanceApiController::submitReviewerTask/$1');
$routes->post('hrms/admin/performance/reviewer-tasks/(:num)/replace', '\Api\V1\HRMS\Performance\PerformanceApiController::replaceReviewerTask/$1');
$routes->post('hrms/admin/performance/reviewer-tasks/(:num)/hr-takeover', '\Api\V1\HRMS\Performance\PerformanceApiController::hrTakeoverReviewerTask/$1');
$routes->get('hrms/admin/performance/hr-verifiers', '\Api\V1\HRMS\Performance\PerformanceApiController::eligibleHrVerifiers');
$routes->get('hrms/admin/performance/hr-verifications', '\Api\V1\HRMS\Performance\PerformanceApiController::verificationQueue');
$routes->get('hrms/admin/performance/hr-verifications/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::verification/$1');
$routes->post('hrms/admin/performance/hr-verifications/(:num)/verify', '\Api\V1\HRMS\Performance\PerformanceApiController::verifyAppraisal/$1');
$routes->post('hrms/admin/performance/hr-verifications/(:num)/claim', '\Api\V1\HRMS\Performance\PerformanceApiController::claimHrVerification/$1');
$routes->post('hrms/admin/performance/hr-verifications/(:num)/reassign', '\Api\V1\HRMS\Performance\PerformanceApiController::reassignHrVerification/$1');
$routes->get('hrms/admin/performance/recommendations', '\Api\V1\HRMS\Performance\PerformanceApiController::recommendations');
$routes->post('hrms/admin/performance/recommendations/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveRecommendation');
$routes->post('hrms/admin/performance/recommendations/save-team', '\Api\V1\HRMS\Performance\PerformanceApiController::saveTeamRecommendation');
$routes->get('hrms/admin/performance/outcomes', '\Api\V1\HRMS\Performance\PerformanceApiController::outcomes');
$routes->post('hrms/admin/performance/outcomes/decide', '\Api\V1\HRMS\Performance\PerformanceApiController::decideOutcome');
$routes->post('hrms/admin/performance/outcomes/complete', '\Api\V1\HRMS\Performance\PerformanceApiController::completeOutcome');
$routes->get('hrms/admin/performance/checkins', '\Api\V1\HRMS\Performance\PerformanceApiController::checkins');
$routes->post('hrms/admin/performance/checkins/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveCheckin');
$routes->get('hrms/admin/performance/development', '\Api\V1\HRMS\Performance\PerformanceApiController::development');
$routes->post('hrms/admin/performance/development/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveDevelopment');
$routes->get('hrms/admin/performance/review-types', '\Api\V1\HRMS\Performance\PerformanceApiController::reviewTypes');
$routes->post('hrms/admin/performance/review-types/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveReviewType');
$routes->get('hrms/admin/performance/settings', '\Api\V1\HRMS\Performance\PerformanceApiController::settings');
$routes->post('hrms/admin/performance/settings/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveSettings');

// -----------------------------------------------------------------------------
// HRMS Appraisals module
// Keep these before the generic hrms/admin/page/(:segment) route.
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/page/appraisals', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::appraisals');
$routes->get('hrms/admin/appraisals/leaderboard-data', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::leaderboard_data');
$routes->get('hrms/admin/appraisals/settings-data', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::settings_data');
$routes->get('hrms/admin/appraisals/overview-data', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::overview_data');
$routes->post('hrms/admin/appraisals/settings/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_settings');
$routes->get('hrms/admin/appraisals/cycles-data', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::cycles_data');
$routes->post('hrms/admin/appraisals/cycles/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_cycle');
$routes->post('hrms/admin/appraisals/cycles/wizard-save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_cycle_wizard');
$routes->post('hrms/admin/appraisals/cycles/reviewers/batch-save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_cycle_reviewers_batch');
$routes->post('hrms/admin/appraisals/templates/clone', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::clone_template');
$routes->get('hrms/admin/appraisals/configuration-data', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::appraisal_configuration_data');
$routes->post('hrms/admin/appraisals/rating-scales/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_rating_scale');
$routes->post('hrms/admin/appraisals/rating-scales/clone', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::clone_rating_scale');
$routes->post('hrms/admin/appraisals/weight-profiles/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_weight_profile');
$routes->post('hrms/admin/appraisals/weight-profiles/clone', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::clone_weight_profile');
$routes->post('hrms/admin/appraisals/cycles/publish', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::publish_cycle');
$routes->post('hrms/admin/appraisals/cycles/close', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::close_cycle');
$routes->post('hrms/admin/appraisals/cycles/force-close', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::force_close_cycle');
$routes->post('hrms/admin/appraisals/cycles/reopen', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::reopen_cycle');
$routes->post('hrms/admin/appraisals/cycles/cancel', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::cancel_cycle');
$routes->post('hrms/admin/appraisals/cycles/archive', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::archive_cycle');
$routes->post('hrms/admin/appraisals/assignments/reopen', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::reopen_assignment');
$routes->post('hrms/admin/appraisals/cycles/reviewer/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_cycle_reviewer');
$routes->get('hrms/admin/appraisals/self-review-data', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::self_review_data');
$routes->post('hrms/admin/appraisals/self-review/save', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::save_self_review');
$routes->post('hrms/admin/appraisals/self-review/submit', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::submit_self_review');
$routes->post('hrms/admin/appraisals/self-review/evidence/upload', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::upload_self_review_evidence');
$routes->get('hrms/admin/appraisals/team-reviews-data', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::team_reviews_data');
$routes->post('hrms/admin/appraisals/team-reviews/save', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::save_team_review');
$routes->post('hrms/admin/appraisals/team-reviews/submit', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::submit_team_review');
$routes->post('hrms/admin/appraisals/team-reviews/send-back', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::send_back_team_review');
$routes->get('hrms/admin/appraisals/team-results-data', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::team_results_data');
$routes->get('hrms/admin/appraisals/team-results/export', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::export_team_results');
$routes->get('hrms/admin/appraisals/calibration-data', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::calibration_data');
$routes->post('hrms/admin/appraisals/calibration/save', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::save_calibration');
$routes->post('hrms/admin/appraisals/calibration/finalize', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::finalize_calibration');
$routes->get('hrms/admin/appraisals/calibration/adjustments/history', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::calibration_adjustment_history');
$routes->post('hrms/admin/appraisals/calibration/adjustments/propose', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::propose_calibration_adjustment');
// appraisal-approval-desk page HTML is served by HRMSController::page (workspace + embed compatible).
$routes->get('hrms/admin/appraisals/approval-desk-data', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::approval_desk_data');
$routes->post('hrms/admin/appraisals/approval-desk/action', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::save_approval_action');
$routes->post('hrms/admin/appraisals/approval-desk/backfill', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::backfill_approval_desk');
$routes->get('hrms/admin/appraisals/final-results-data', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::final_results_data');
$routes->get('hrms/admin/appraisals/my-results-data', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::my_results_data');
$routes->get('hrms/admin/appraisals/my-results/export', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::export_my_results');
$routes->get('hrms/admin/appraisals/final-results/export', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::export_final_results');
$routes->post('hrms/admin/appraisals/notifications/read', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::mark_appraisal_notification_read');
$routes->post('hrms/admin/appraisals/final-results/publish', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::publish_final_result');
$routes->post('hrms/admin/appraisals/final-results/publish-bulk', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::publish_final_results_bulk');
$routes->post('hrms/admin/appraisals/final-results/lock', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::lock_final_result');
$routes->post('hrms/admin/appraisals/final-results/letters/generate', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::generate_final_result_letter');
$routes->post('hrms/admin/appraisals/final-results/letters/generate-bulk', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::generate_final_result_letters_bulk');
$routes->get('hrms/admin/appraisals/letters/preview/(:num)', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::preview_letter/$1');
$routes->get('hrms/admin/appraisals/letters/download/(:num)', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::download_letter/$1');
$routes->post('hrms/admin/appraisals/final-results/acknowledge', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::acknowledge_final_result');
$routes->get('hrms/admin/appraisals/history-data', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::history_data');
$routes->get('hrms/admin/appraisals/reports-data', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::reports_data');
$routes->get('hrms/admin/appraisals/reports/export', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::export_reports');
$routes->get('hrms/admin/appraisals/dashboard-data', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::dashboard_data');
$routes->get('hrms/admin/appraisals/my-appraisal-data', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::my_appraisal_data');
$routes->get('hrms/admin/appraisals/team-appraisals-data', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::team_appraisals_data');
$routes->get('hrms/admin/appraisals/setup-data', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::setup_data');
$routes->get('hrms/admin/appraisals/outcome-actions-data', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::outcome_actions_data');
$routes->post('hrms/admin/appraisals/outcome-actions/sync', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::sync_outcome_actions');
$routes->post('hrms/admin/appraisals/outcome-actions/prepare', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::save_outcome_preparation');
$routes->post('hrms/admin/appraisals/outcome-actions/apply', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::apply_outcome_item');
$routes->post('hrms/admin/appraisals/outcome-actions/record', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::record_outcome_item');
$routes->get('hrms/admin/appraisals/review-finalize-data', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::review_finalize_data');
$routes->get('hrms/admin/appraisals/templates-data', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::templates_data');
$routes->post('hrms/admin/appraisals/templates/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_template');
$routes->post('hrms/admin/appraisals/templates/questions/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_template_question');
$routes->post('hrms/admin/appraisals/templates/questions/delete', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::delete_template_question');
$routes->post('hrms/admin/appraisals/templates/question-bank/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_question_bank');
$routes->post('hrms/admin/appraisals/templates/question-bank/add-to-template', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::add_bank_question_to_template');
$routes->post('hrms/admin/appraisals/templates/sections/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_template_section');
$routes->post('hrms/admin/appraisals/templates/kra-library/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_kra_library');
$routes->post('hrms/admin/appraisals/templates/kra-library/add-to-template', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::add_kra_to_template');

// -----------------------------------------------------------------------------
// HRMS Work Hive module
// -----------------------------------------------------------------------------

// HRMS Field Operations + Tracking bridge
$routes->get('hrms/admin/page/field-operations', '\Api\V1\HRMS\HRMSFieldOperationsApiController::field_operations');
// Field Operations workspace foundation. Keep the legacy page route above as
// a compatibility alias; dedicated pages let us redesign each workflow later.
$routes->get('hrms/admin/page/field-operations-overview', '\Api\V1\HRMS\HRMSFieldOperationsApiController::overview');
$routes->get('hrms/admin/page/field-operations-field-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::field_work');
$routes->get('hrms/admin/page/field-operations-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::work_detail');
$routes->get('hrms/admin/page/field-operations-new-assignment', '\Api\V1\HRMS\HRMSFieldOperationsApiController::new_assignment');
$routes->get('hrms/admin/page/field-operations-live-tracking', '\Api\V1\HRMS\HRMSFieldOperationsApiController::live_tracking');
$routes->get('hrms/admin/page/field-operations-travel-claims', '\Api\V1\HRMS\HRMSFieldOperationsApiController::travel_claims');
$routes->get('hrms/admin/page/field-operations-reviews', '\Api\V1\HRMS\HRMSFieldOperationsApiController::reviews');
$routes->get('hrms/admin/page/field-operations-records', '\Api\V1\HRMS\HRMSFieldOperationsApiController::records');
$routes->get('hrms/admin/page/field-operations-settings', '\Api\V1\HRMS\HRMSFieldOperationsApiController::settings');
$routes->get('hrms/admin/page/field-operations-my-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::my_work');
$routes->get('hrms/admin/page/field-operations-my-claims', '\Api\V1\HRMS\HRMSFieldOperationsApiController::my_claims');
$routes->get('hrms/admin/field-operations/data', '\Api\V1\HRMS\HRMSFieldOperationsApiController::data');
$routes->get('hrms/admin/field-operations/assignment-detail', '\Api\V1\HRMS\HRMSFieldOperationsApiController::assignment_detail');
$routes->post('hrms/admin/field-operations/assignment-detail', '\Api\V1\HRMS\HRMSFieldOperationsApiController::assignment_detail');
$routes->get('hrms/admin/field-operations/route-summary', '\Api\V1\HRMS\HRMSFieldOperationsApiController::route_summary');
$routes->post('hrms/admin/field-operations/route-summary', '\Api\V1\HRMS\HRMSFieldOperationsApiController::route_summary');
$routes->get('hrms/admin/field-operations/location-search', '\Api\V1\HRMS\HRMSFieldOperationsApiController::location_search');
$routes->get('hrms/admin/field-operations/location-reverse', '\Api\V1\HRMS\HRMSFieldOperationsApiController::location_reverse');
$routes->post('hrms/admin/field-operations/work-types/store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_work_type');
$routes->post('hrms/admin/field-operations/field-profiles/store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_field_profile');
$routes->post('hrms/admin/field-operations/field-profiles/status/(:num)', '\Api\V1\HRMS\HRMSFieldOperationsApiController::field_profile_status/$1');
$routes->post('hrms/admin/field-operations/assignments/store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_assignment');
$routes->post('hrms/admin/field-operations/assignments/status', '\Api\V1\HRMS\HRMSFieldOperationsApiController::status');
$routes->post('hrms/admin/field-operations/assignments/archive', '\Api\V1\HRMS\HRMSFieldOperationsApiController::archive_assignment');
$routes->post('hrms/admin/field-operations/assignments/restore', '\Api\V1\HRMS\HRMSFieldOperationsApiController::restore_assignment');
$routes->get('hrms/admin/field-operations/assignments/reassign-candidates', '\Api\V1\HRMS\HRMSFieldOperationsApiController::reassign_candidates');
$routes->post('hrms/admin/field-operations/assignments/reassign', '\Api\V1\HRMS\HRMSFieldOperationsApiController::reassign_assignment');
$routes->post('hrms/admin/field-operations/proof/uploaded', '\Api\V1\HRMS\HRMSFieldOperationsApiController::proof_uploaded');
$routes->post('hrms/admin/field-operations/proof/upload', '\Api\V1\HRMS\HRMSFieldOperationsApiController::upload_proof');
$routes->post('hrms/admin/field-operations/notes/save', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_notes');
$routes->get('hrms/admin/field-operations/tracking-proofs/download/(:num)', '\Api\V1\HRMS\HRMSFieldOperationsApiController::tracking_proof_download/$1');
$routes->post('hrms/admin/field-operations/review', '\Api\V1\HRMS\HRMSFieldOperationsApiController::review');

// Employee travel/check-in/work lifecycle, recovery, self-create and Field Team.
$routes->post('hrms/admin/field-operations/start-travel', '\Api\V1\HRMS\HRMSFieldOperationsApiController::start_travel');
$routes->post('hrms/admin/field-operations/check-in', '\Api\V1\HRMS\HRMSFieldOperationsApiController::check_in');
$routes->post('hrms/admin/field-operations/start-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::start_work');
$routes->post('hrms/admin/field-operations/end-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::end_work');
$routes->get('hrms/admin/field-operations/active-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::active_work');
$routes->post('hrms/admin/field-operations/assignments/self-store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_self_assignment');
$routes->post('hrms/admin/field-operations/tracking/link-secure', '\Api\V1\HRMS\HRMSFieldOperationsApiController::link_tracking_secure');
$routes->get('hrms/admin/field-operations/field-team', '\Api\V1\HRMS\HRMSFieldOperationsApiController::field_team');
$routes->get('hrms/admin/field-operations/employee-location', '\Api\V1\HRMS\HRMSFieldOperationsApiController::employee_location');
$routes->post('hrms/admin/field-operations/employee-location', '\Api\V1\HRMS\HRMSFieldOperationsApiController::employee_location');
$routes->get('hrms/admin/field-operations/expense-claims/csrf', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_csrf');
$routes->get('hrms/admin/field-operations/expense-claims/workspace', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_workspace');
$routes->get('hrms/admin/field-operations/expense-claims/detail', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_detail');
$routes->post('hrms/admin/field-operations/expense-claims/create', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_create');
$routes->post('hrms/admin/field-operations/expense-claims/update', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_update');
$routes->post('hrms/admin/field-operations/expense-claims/expenses/store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_expense_store');
$routes->post('hrms/admin/field-operations/expense-claims/expenses/remove', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_expense_remove');
$routes->post('hrms/admin/field-operations/expense-claims/submit', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_submit');
$routes->post('hrms/admin/field-operations/expense-claims/review', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_review');
$routes->get('hrms/admin/field-operations/expense-claims/proofs/download/(:num)', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_proof_download/$1');

$routes->get('hrms/admin/work-presence/policy', '\Api\V1\HRMS\HRMSWorkPresenceApiController::policy');
$routes->post('hrms/admin/work-presence/policy', '\Api\V1\HRMS\HRMSWorkPresenceApiController::policy');
$routes->get('hrms/admin/work-presence/status', '\Api\V1\HRMS\HRMSWorkPresenceApiController::status');
$routes->post('hrms/admin/work-presence/stop', '\Api\V1\HRMS\HRMSWorkPresenceApiController::stop');
$routes->post('hrms/admin/work-presence/pause', '\Api\V1\HRMS\HRMSWorkPresenceApiController::pause');
$routes->post('hrms/admin/work-presence/resume', '\Api\V1\HRMS\HRMSWorkPresenceApiController::resume');
$routes->post('hrms/admin/tracking/authorize', '\Api\V1\HRMS\HRMSTrackingGrantApiController::authorize');

$routes->get('hrms/admin/page/work-hive', '\Api\V1\HRMS\HRMSWorkHiveApiController::work_hive');
$routes->get('hrms/admin/work-hive/queue-data', '\Api\V1\HRMS\HRMSWorkHiveApiController::queue_data');
$routes->get('hrms/admin/work-hive/queue-detail', '\Api\V1\HRMS\HRMSWorkHiveApiController::queue_detail');
$routes->post('hrms/admin/work-hive/sync', '\Api\V1\HRMS\HRMSWorkHiveApiController::sync');
$routes->post('hrms/admin/work-hive/manual-transition', '\Api\V1\HRMS\HRMSWorkHiveApiController::create_manual');
$routes->post('hrms/admin/work-hive/approve', '\Api\V1\HRMS\HRMSWorkHiveApiController::approve');
$routes->post('hrms/admin/work-hive/approve/(:num)', '\Api\V1\HRMS\HRMSWorkHiveApiController::approve/$1');
$routes->post('hrms/admin/work-hive/reject', '\Api\V1\HRMS\HRMSWorkHiveApiController::reject');
$routes->post('hrms/admin/work-hive/reject/(:num)', '\Api\V1\HRMS\HRMSWorkHiveApiController::reject/$1');

// Generic HRMS page fallback
// Must stay after all concrete HRMS routes.
// -----------------------------------------------------------------------------

// -----------------------------------------------------------------------------
// HRMS Refactor Step 4 - New API-style dashboard/recruitment/appraisals routes
// Old hrms/admin routes above are preserved and routed to the same controllers.
// -----------------------------------------------------------------------------
$routes->group('api/v1/hrms', ['namespace' => 'App\Controllers'], function($routes) {
    $routes->get('dashboard/data', '\Api\V1\HRMS\HRMSDashboardApiController::data');
    $routes->get('dashboard/summary', '\Api\V1\HRMS\HRMSDashboardApiController::summary');

    // Recruitment canonical API aliases
    $routes->get('recruitment/referrals/overview', '\Api\V1\HRMS\Recruitment\RecruitmentReferralApiController::overview');
    $routes->get('recruitment/dashboard/data', '\Api\V1\HRMS\Recruitment\RecruitmentDashboardApiController::data');
    $routes->get('recruitment/lookups', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::lookups');
    $routes->get('recruitment/jobs', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::jobs');
    $routes->post('recruitment/jobs/create-from-capacity', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::createCapacityJob');
    $routes->post('recruitment/jobs/update', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::updateJob');
    $routes->post('recruitment/jobs/status', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::changeJobStatus');
    $routes->get('recruitment/jobs/source-links/view', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::jobSourceLinksView');
    $routes->post('recruitment/jobs/source-links', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::jobSourceLinks');
    $routes->get('recruitment/workforce-plan', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::workforcePlanData');
    $routes->post('recruitment/workforce-plan/save', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::saveWorkforcePlan');
    $routes->post('recruitment/workforce-plan/status', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::updateWorkforcePlanStatus');
    $routes->post('recruitment/workforce-plan/apply-increase', '\Api\V1\HRMS\Recruitment\HiringJobsApiController::applyWorkforcePlanIncrease');


    // Candidate Pipeline canonical APIs
    $routes->get('recruitment/candidate-pipeline/summary', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::summary');
    $routes->get('recruitment/candidate-pipeline/lookups', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::lookups');
    $routes->get('recruitment/applications', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::applications');
    $routes->get('recruitment/applications/inbox', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::inbox');
    $routes->post('recruitment/applications/create', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::createApplication');
    $routes->post('recruitment/applications/intake-submission', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::ingestPublicSubmission');
    $routes->post('recruitment/applications/stage', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::moveApplicationStage');
    $routes->post('recruitment/applications/reject', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::rejectApplication');
    $routes->post('recruitment/applications/hold', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::holdApplication');
    $routes->get('recruitment/candidates', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::candidates');
    $routes->get('recruitment/candidates/detail', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::candidateDetail');
    $routes->get('recruitment/candidates/documents/(:num)/download', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::downloadCandidateDocument/$1');
    $routes->get('recruitment/applications/submissions/(:num)/file', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::downloadSubmissionFile/$1');
    $routes->get('recruitment/candidates/duplicates', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::duplicateCheck');
    $routes->post('recruitment/candidate-pool/update', '\Api\V1\HRMS\Recruitment\CandidatePipelineApiController::updateCandidatePool');
    $routes->post('recruitment/communications/process-due', '\Api\V1\HRMS\Recruitment\RecruitmentCommunicationsApiController::processDue');
    $routes->get('recruitment/communications/health', '\Api\V1\HRMS\Recruitment\RecruitmentCommunicationsApiController::health');


    // Selection & Offers canonical APIs
    $routes->get('recruitment/selection/lookups', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::lookups');
    $routes->get('recruitment/interviews', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::interviews');
    $routes->get('recruitment/interviews/detail', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::interviewDetail');
    $routes->post('recruitment/interviews/schedule', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::scheduleInterview');
    $routes->post('recruitment/interviews/reschedule', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::rescheduleInterview');
    $routes->post('recruitment/interviews/cancel', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::cancelInterview');
    $routes->post('recruitment/interviews/complete', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::completeInterview');
    $routes->post('recruitment/interviews/notifications/retry', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::retryInterviewNotification');
    $routes->post('recruitment/interviews/scorecard', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::submitScorecard');
    $routes->get('recruitment/decisions', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::decisions');
    $routes->get('recruitment/decisions/detail', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::decisionDetail');
    $routes->post('recruitment/decisions/save', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::saveDecision');
    // Pre-Offer canonical API aliases.
    $routes->get('recruitment/pre-offer', '\Api\V1\HRMS\Recruitment\PreOfferApiController::detail');
    $routes->post('recruitment/pre-offer/save', '\Api\V1\HRMS\Recruitment\PreOfferApiController::save');
    $routes->post('recruitment/pre-offer/send', '\Api\V1\HRMS\Recruitment\PreOfferApiController::send');
    $routes->post('recruitment/pre-offer/resend', '\Api\V1\HRMS\Recruitment\PreOfferApiController::resend');
    $routes->post('recruitment/pre-offer/review', '\Api\V1\HRMS\Recruitment\PreOfferApiController::reviewDocument');
    $routes->post('recruitment/pre-offer/request-correction', '\Api\V1\HRMS\Recruitment\PreOfferApiController::requestCorrection');
    $routes->get('recruitment/pre-offer/(:num)/loi', '\Api\V1\HRMS\Recruitment\PreOfferApiController::loi/$1');
    $routes->get('recruitment/pre-offer/document/(:num)/file', '\Api\V1\HRMS\Recruitment\PreOfferApiController::candidateDocument/$1');
    $routes->get('recruitment/offers', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::offers');
    $routes->post('recruitment/offers/create', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::createOffer');
    $routes->post('recruitment/offers/update', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::updateOffer');
    $routes->post('recruitment/offers/upload-letter', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::uploadOfferLetter');
    $routes->post('recruitment/offers/send', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::sendOffer');
    $routes->post('recruitment/offers/response', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::recordOfferResponse');
    $routes->post('recruitment/offers/expire', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::expireOffer');
    $routes->post('recruitment/offers/cancel', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::cancelOffer');
    $routes->post('recruitment/offers/handoff', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::createHandoff');
    $routes->get('recruitment/offers/(:num)/preview', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::previewOfferLetter/$1');
    $routes->get('recruitment/offers/(:num)/download', '\Api\V1\HRMS\Recruitment\SelectionOffersApiController::downloadOfferLetter/$1');


    // Recruitment Setup canonical API aliases
    $routes->get('recruitment/setup/overview', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::overview');
    $routes->post('recruitment/setup/careers/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveCareers');
    $routes->post('recruitment/setup/workflow/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveWorkflow');
    $routes->post('recruitment/setup/interview-kit/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveInterviewKit');
    $routes->post('recruitment/setup/offer-template/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveOfferTemplate');
    $routes->post('recruitment/setup/communication/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveCommunication');
    $routes->post('recruitment/setup/onboarding-letter/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveOnboardingAcknowledgementTemplate');
    $routes->post('recruitment/setup/referral/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveReferralPolicy');
    $routes->post('recruitment/setup/source/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveSource');
    $routes->post('recruitment/setup/sla/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveSla');
    $routes->post('recruitment/setup/status', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::updateStatus');
    $routes->get('recruitment/setup/application-forms', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::applicationForms');
    $routes->post('recruitment/setup/application-forms/template/save', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::saveApplicationFormTemplate');
    $routes->post('recruitment/setup/application-forms/create-link', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::createApplicationFormLink');
    $routes->post('recruitment/setup/application-forms/send-email', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::sendApplicationFormInvite');
    $routes->post('recruitment/setup/application-forms/resend-email', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::resendApplicationFormInvite');
    $routes->post('recruitment/setup/application-forms/cancel-email', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::cancelApplicationFormInvite');
    $routes->post('recruitment/setup/application-forms/delete-email', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::deleteApplicationFormInvite');
    $routes->post('recruitment/setup/application-forms/cancel-link', '\Api\V1\HRMS\Recruitment\RecruitmentSetupApiController::cancelApplicationFormLink');

    // Performance Management V1 canonical API aliases
    $routes->get('performance/foundation-status', '\Api\V1\HRMS\Performance\PerformanceApiController::foundationStatus');
    $routes->get('performance/bootstrap', '\Api\V1\HRMS\Performance\PerformanceApiController::bootstrap');
    $routes->get('performance/team', '\Api\V1\HRMS\Performance\PerformanceApiController::team');
    $routes->get('performance/profile/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::profile/$1');
    $routes->get('performance/periods', '\Api\V1\HRMS\Performance\PerformanceApiController::periods');
    $routes->post('performance/periods/save', '\Api\V1\HRMS\Performance\PerformanceApiController::savePeriod');
    $routes->get('performance/employees', '\Api\V1\HRMS\Performance\PerformanceApiController::employees');
    $routes->get('performance/objectives', '\Api\V1\HRMS\Performance\PerformanceApiController::objectives');
    $routes->post('performance/objectives/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveObjective');
    $routes->post('performance/objectives/cancel', '\Api\V1\HRMS\Performance\PerformanceApiController::cancelObjective');
    $routes->post('performance/objectives/progress', '\Api\V1\HRMS\Performance\PerformanceApiController::updateProgress');
    $routes->post('performance/objectives/verify', '\Api\V1\HRMS\Performance\PerformanceApiController::verifyProgress');
    $routes->get('performance/objectives/(:num)/history', '\Api\V1\HRMS\Performance\PerformanceApiController::objectiveHistory/$1');
    $routes->get('performance/kras', '\Api\V1\HRMS\Performance\PerformanceApiController::kras');
    $routes->post('performance/kras/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveKra');
    $routes->post('performance/kras/save-with-kpis', '\Api\V1\HRMS\Performance\PerformanceApiController::saveKraWithKpis');
    $routes->post('performance/kras/complete', '\Api\V1\HRMS\Performance\PerformanceApiController::completeKra');
    $routes->get('performance/kpis', '\Api\V1\HRMS\Performance\PerformanceApiController::kpis');
    $routes->post('performance/kpis/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveKpi');
    $routes->post('performance/kpis/progress', '\Api\V1\HRMS\Performance\PerformanceApiController::updateKpiProgress');
    $routes->post('performance/kpis/evidence', '\Api\V1\HRMS\Performance\PerformanceApiController::addKpiEvidence');
    $routes->post('performance/kpis/evidence/upload', '\Api\V1\HRMS\Performance\PerformanceApiController::uploadKpiEvidence');
    $routes->get('performance/kpis/evidence/(:num)/download', '\Api\V1\HRMS\Performance\PerformanceApiController::downloadKpiEvidence/$1');
    $routes->post('performance/kpis/submit', '\Api\V1\HRMS\Performance\PerformanceApiController::submitKpi');
    $routes->post('performance/kpis/verify', '\Api\V1\HRMS\Performance\PerformanceApiController::verifyKpi');
    $routes->get('performance/kpis/(:num)/history', '\Api\V1\HRMS\Performance\PerformanceApiController::kpiHistory/$1');
    $routes->get('performance/frameworks', '\Api\V1\HRMS\Performance\PerformanceApiController::frameworks');
    $routes->post('performance/frameworks/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveFramework');
    $routes->get('performance/review-models', '\Api\V1\HRMS\Performance\PerformanceApiController::reviewModels');
    $routes->post('performance/review-models/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveReviewModel');
    $routes->get('performance/quarterly-reviews', '\Api\V1\HRMS\Performance\PerformanceApiController::quarterlyReviews');
    $routes->post('performance/quarterly-reviews/create', '\Api\V1\HRMS\Performance\PerformanceApiController::createQuarterlyReview');
    $routes->post('performance/quarterly-reviews/reviewer', '\Api\V1\HRMS\Performance\PerformanceApiController::assignQuarterlyReviewer');
    $routes->post('performance/quarterly-reviews/reviewer/remove', '\Api\V1\HRMS\Performance\PerformanceApiController::removeQuarterlyReviewer');
    $routes->post('performance/quarterly-reviews/rating', '\Api\V1\HRMS\Performance\PerformanceApiController::saveQuarterlyRating');
    $routes->get('performance/quarterly-reviews/(:num)/calculation', '\Api\V1\HRMS\Performance\PerformanceApiController::quarterlyCalculation/$1');
    $routes->post('performance/quarterly-reviews/complete', '\Api\V1\HRMS\Performance\PerformanceApiController::completeQuarterlyReview');
    $routes->post('performance/quarterly-reviews/finalize', '\Api\V1\HRMS\Performance\PerformanceApiController::finalizeQuarterlyReview');
    $routes->get('performance/annual-summary', '\Api\V1\HRMS\Performance\PerformanceApiController::annualSummary');
    $routes->get('performance/outcome-rules', '\Api\V1\HRMS\Performance\PerformanceApiController::outcomeRules');
    $routes->post('performance/outcome-rules/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveOutcomeRules');
    $routes->get('performance/achievement', '\Api\V1\HRMS\Performance\PerformanceApiController::achievement');
    $routes->get('performance/bands', '\Api\V1\HRMS\Performance\PerformanceApiController::bands');
    $routes->post('performance/bands/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveBand');
    $routes->get('performance/reviews', '\Api\V1\HRMS\Performance\PerformanceApiController::reviews');
    $routes->get('performance/reviews/launch-preview/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::appraisalReviewerLaunchPreview/$1');
    $routes->get('performance/reviews/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::review/$1');
    $routes->post('performance/reviews/create', '\Api\V1\HRMS\Performance\PerformanceApiController::createReview');
    $routes->post('performance/reviews/bulk-send', '\Api\V1\HRMS\Performance\PerformanceApiController::bulkCreateReviews');
    $routes->post('performance/reviews/self-submit', '\Api\V1\HRMS\Performance\PerformanceApiController::submitSelfReview');
    $routes->post('performance/reviews/manager-complete', '\Api\V1\HRMS\Performance\PerformanceApiController::completeManagerReview');
    $routes->post('performance/reviews/finalize', '\Api\V1\HRMS\Performance\PerformanceApiController::finalizeReview');
    $routes->get('performance/reviewer-tasks', '\Api\V1\HRMS\Performance\PerformanceApiController::reviewerTasks');
    $routes->get('performance/reviewer-tasks/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::reviewerTask/$1');
    $routes->post('performance/reviewer-tasks/(:num)/submit', '\Api\V1\HRMS\Performance\PerformanceApiController::submitReviewerTask/$1');
    $routes->post('performance/reviewer-tasks/(:num)/replace', '\Api\V1\HRMS\Performance\PerformanceApiController::replaceReviewerTask/$1');
$routes->post('performance/reviewer-tasks/(:num)/hr-takeover', '\Api\V1\HRMS\Performance\PerformanceApiController::hrTakeoverReviewerTask/$1');
    $routes->get('performance/hr-verifiers', '\Api\V1\HRMS\Performance\PerformanceApiController::eligibleHrVerifiers');
$routes->get('performance/hr-verifications', '\Api\V1\HRMS\Performance\PerformanceApiController::verificationQueue');
    $routes->get('performance/hr-verifications/(:num)', '\Api\V1\HRMS\Performance\PerformanceApiController::verification/$1');
    $routes->post('performance/hr-verifications/(:num)/verify', '\Api\V1\HRMS\Performance\PerformanceApiController::verifyAppraisal/$1');
$routes->post('performance/hr-verifications/(:num)/claim', '\Api\V1\HRMS\Performance\PerformanceApiController::claimHrVerification/$1');
$routes->post('performance/hr-verifications/(:num)/reassign', '\Api\V1\HRMS\Performance\PerformanceApiController::reassignHrVerification/$1');
    $routes->get('performance/recommendations', '\Api\V1\HRMS\Performance\PerformanceApiController::recommendations');
    $routes->post('performance/recommendations/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveRecommendation');
    $routes->post('performance/recommendations/save-team', '\Api\V1\HRMS\Performance\PerformanceApiController::saveTeamRecommendation');
    $routes->get('performance/outcomes', '\Api\V1\HRMS\Performance\PerformanceApiController::outcomes');
    $routes->post('performance/outcomes/decide', '\Api\V1\HRMS\Performance\PerformanceApiController::decideOutcome');
    $routes->post('performance/outcomes/complete', '\Api\V1\HRMS\Performance\PerformanceApiController::completeOutcome');
    $routes->get('performance/checkins', '\Api\V1\HRMS\Performance\PerformanceApiController::checkins');
    $routes->post('performance/checkins/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveCheckin');
    $routes->get('performance/development', '\Api\V1\HRMS\Performance\PerformanceApiController::development');
    $routes->post('performance/development/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveDevelopment');
    $routes->get('performance/review-types', '\Api\V1\HRMS\Performance\PerformanceApiController::reviewTypes');
    $routes->post('performance/review-types/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveReviewType');
    $routes->get('performance/settings', '\Api\V1\HRMS\Performance\PerformanceApiController::settings');
    $routes->post('performance/settings/save', '\Api\V1\HRMS\Performance\PerformanceApiController::saveSettings');

    $routes->get('appraisals/leaderboard-data', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::leaderboard_data');
    $routes->get('appraisals/settings', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::settings_data');
    $routes->get('appraisals/overview', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::overview_data');
    $routes->post('appraisals/settings/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_settings');
    $routes->get('appraisals/cycles', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::cycles_data');
    $routes->post('appraisals/cycles/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_cycle');
$routes->post('appraisals/cycles/wizard-save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_cycle_wizard');
$routes->post('appraisals/cycles/reviewers/batch-save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_cycle_reviewers_batch');
$routes->post('appraisals/templates/clone', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::clone_template');
$routes->get('appraisals/configuration', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::appraisal_configuration_data');
$routes->get('appraisals/configuration-data', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::appraisal_configuration_data');
$routes->post('appraisals/rating-scales/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_rating_scale');
$routes->post('appraisals/rating-scales/clone', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::clone_rating_scale');
$routes->post('appraisals/weight-profiles/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_weight_profile');
$routes->post('appraisals/weight-profiles/clone', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::clone_weight_profile');
    $routes->post('appraisals/cycles/publish', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::publish_cycle');
    $routes->post('appraisals/cycles/close', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::close_cycle');
    $routes->post('appraisals/cycles/force-close', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::force_close_cycle');
    $routes->post('appraisals/cycles/reopen', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::reopen_cycle');
    $routes->post('appraisals/cycles/cancel', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::cancel_cycle');
    $routes->post('appraisals/cycles/archive', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::archive_cycle');
    $routes->post('appraisals/assignments/reopen', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::reopen_assignment');
    $routes->post('appraisals/cycles/reviewer/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_cycle_reviewer');
    $routes->get('appraisals/self-review', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::self_review_data');
    $routes->post('appraisals/self-review/save', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::save_self_review');
    $routes->post('appraisals/self-review/submit', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::submit_self_review');
    $routes->post('appraisals/self-review/evidence/upload', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::upload_self_review_evidence');
    $routes->get('appraisals/team-reviews', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::team_reviews_data');
    $routes->post('appraisals/team-reviews/save', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::save_team_review');
    $routes->post('appraisals/team-reviews/submit', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::submit_team_review');
    $routes->post('appraisals/team-reviews/send-back', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::send_back_team_review');
    $routes->get('appraisals/team-results', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::team_results_data');
    $routes->get('appraisals/team-results/export', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::export_team_results');

    $routes->get('appraisals/calibration', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::calibration_data');
    $routes->post('appraisals/calibration/save', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::save_calibration');
    $routes->post('appraisals/calibration/finalize', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::finalize_calibration');
    $routes->get('appraisals/calibration/adjustments/history', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::calibration_adjustment_history');
    $routes->post('appraisals/calibration/adjustments/propose', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::propose_calibration_adjustment');
    $routes->get('appraisals/approval-desk', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::approval_desk_data');
    $routes->post('appraisals/approval-desk/action', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::save_approval_action');
    $routes->post('appraisals/approval-desk/backfill', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::backfill_approval_desk');
    $routes->get('appraisals/final-results', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::final_results_data');
    $routes->get('appraisals/final-results/export', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::export_final_results');
    $routes->post('appraisals/notifications/read', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::mark_appraisal_notification_read');
    $routes->post('appraisals/final-results/publish', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::publish_final_result');
    $routes->post('appraisals/final-results/publish-bulk', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::publish_final_results_bulk');
    $routes->post('appraisals/final-results/lock', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::lock_final_result');
    $routes->post('appraisals/final-results/letters/generate', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::generate_final_result_letter');
    $routes->post('appraisals/final-results/letters/generate-bulk', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::generate_final_result_letters_bulk');
    $routes->get('appraisals/letters/(:num)/preview', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::preview_letter/$1');
    $routes->get('appraisals/letters/(:num)/download', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::download_letter/$1');
    $routes->get('appraisals/my-results-data', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::my_results_data');
    $routes->get('appraisals/my-results/export', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::export_my_results');
    $routes->post('appraisals/final-results/acknowledge', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::acknowledge_final_result');
    $routes->get('appraisals/history', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::history_data');
    $routes->get('appraisals/reports', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::reports_data');
    $routes->get('appraisals/reports/export', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::export_reports');
    $routes->get('appraisals/dashboard-data', '\Api\V1\HRMS\Appraisals\AppraisalDashboardApiController::dashboard_data');
    $routes->get('appraisals/my-appraisal-data', '\Api\V1\HRMS\Appraisals\MyAppraisalApiController::my_appraisal_data');
    $routes->get('appraisals/team-appraisals-data', '\Api\V1\HRMS\Appraisals\TeamAppraisalsApiController::team_appraisals_data');
    $routes->get('appraisals/setup-data', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::setup_data');
    $routes->get('appraisals/outcome-actions-data', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::outcome_actions_data');
    $routes->post('appraisals/outcome-actions/sync', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::sync_outcome_actions');
    $routes->post('appraisals/outcome-actions/prepare', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::save_outcome_preparation');
    $routes->post('appraisals/outcome-actions/apply', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::apply_outcome_item');
    $routes->post('appraisals/outcome-actions/record', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::record_outcome_item');
    $routes->get('appraisals/review-finalize-data', '\Api\V1\HRMS\Appraisals\ReviewFinalizeApiController::review_finalize_data');
    $routes->get('appraisals/templates', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::templates_data');
    $routes->post('appraisals/templates/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_template');
    $routes->post('appraisals/templates/questions/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_template_question');
    $routes->post('appraisals/templates/questions/delete', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::delete_template_question');
    $routes->post('appraisals/templates/question-bank/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_question_bank');
    $routes->post('appraisals/templates/question-bank/add-to-template', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::add_bank_question_to_template');
    $routes->post('appraisals/templates/sections/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_template_section');
    $routes->post('appraisals/templates/kra-library/save', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::save_kra_library');
    $routes->post('appraisals/templates/kra-library/add-to-template', '\Api\V1\HRMS\Appraisals\AppraisalSetupApiController::add_kra_to_template');


    // Field Operations + Tracking bridge
    $routes->get('field-operations/data', '\Api\V1\HRMS\HRMSFieldOperationsApiController::data');
    $routes->get('field-operations/assignment-detail', '\Api\V1\HRMS\HRMSFieldOperationsApiController::assignment_detail');
    $routes->post('field-operations/assignment-detail', '\Api\V1\HRMS\HRMSFieldOperationsApiController::assignment_detail');
    $routes->get('field-operations/route-summary', '\Api\V1\HRMS\HRMSFieldOperationsApiController::route_summary');
    $routes->post('field-operations/route-summary', '\Api\V1\HRMS\HRMSFieldOperationsApiController::route_summary');
    $routes->get('field-operations/location-search', '\Api\V1\HRMS\HRMSFieldOperationsApiController::location_search');
    $routes->get('field-operations/location-reverse', '\Api\V1\HRMS\HRMSFieldOperationsApiController::location_reverse');
    $routes->post('field-operations/work-types/store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_work_type');
    $routes->post('field-operations/field-profiles/store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_field_profile');
    $routes->post('field-operations/field-profiles/status/(:num)', '\Api\V1\HRMS\HRMSFieldOperationsApiController::field_profile_status/$1');
    $routes->post('field-operations/assignments/store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_assignment');
    $routes->post('field-operations/assignments/status', '\Api\V1\HRMS\HRMSFieldOperationsApiController::status');
    $routes->post('field-operations/assignments/archive', '\Api\V1\HRMS\HRMSFieldOperationsApiController::archive_assignment');
    $routes->post('field-operations/assignments/restore', '\Api\V1\HRMS\HRMSFieldOperationsApiController::restore_assignment');
    $routes->get('field-operations/assignments/reassign-candidates', '\Api\V1\HRMS\HRMSFieldOperationsApiController::reassign_candidates');
    $routes->post('field-operations/assignments/reassign', '\Api\V1\HRMS\HRMSFieldOperationsApiController::reassign_assignment');
    $routes->post('field-operations/proof/uploaded', '\Api\V1\HRMS\HRMSFieldOperationsApiController::proof_uploaded');
    $routes->post('field-operations/proof/upload', '\Api\V1\HRMS\HRMSFieldOperationsApiController::upload_proof');
    $routes->post('field-operations/review', '\Api\V1\HRMS\HRMSFieldOperationsApiController::review');
    $routes->post('field-operations/start-travel', '\Api\V1\HRMS\HRMSFieldOperationsApiController::start_travel');
    $routes->post('field-operations/check-in', '\Api\V1\HRMS\HRMSFieldOperationsApiController::check_in');
    $routes->post('field-operations/start-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::start_work');
    $routes->post('field-operations/end-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::end_work');
    $routes->get('field-operations/active-work', '\Api\V1\HRMS\HRMSFieldOperationsApiController::active_work');
    $routes->post('field-operations/assignments/self-store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::save_self_assignment');
    $routes->post('field-operations/tracking/link-secure', '\Api\V1\HRMS\HRMSFieldOperationsApiController::link_tracking_secure');
    $routes->get('field-operations/field-team', '\Api\V1\HRMS\HRMSFieldOperationsApiController::field_team');
    $routes->get('field-operations/employee-location', '\Api\V1\HRMS\HRMSFieldOperationsApiController::employee_location');
    $routes->post('field-operations/employee-location', '\Api\V1\HRMS\HRMSFieldOperationsApiController::employee_location');
    $routes->get('field-operations/expense-claims/csrf', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_csrf');
    $routes->get('field-operations/expense-claims/workspace', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_workspace');
    $routes->get('field-operations/expense-claims/detail', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_detail');
    $routes->post('field-operations/expense-claims/create', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_create');
    $routes->post('field-operations/expense-claims/update', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_update');
    $routes->post('field-operations/expense-claims/expenses/store', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_expense_store');
    $routes->post('field-operations/expense-claims/expenses/remove', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_expense_remove');
    $routes->post('field-operations/expense-claims/submit', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_submit');
    $routes->post('field-operations/expense-claims/review', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_review');
    $routes->get('field-operations/expense-claims/proofs/download/(:num)', '\Api\V1\HRMS\HRMSFieldOperationsApiController::expense_claim_proof_download/$1');
    $routes->get('work-presence/policy', '\Api\V1\HRMS\HRMSWorkPresenceApiController::policy');
    $routes->post('work-presence/policy', '\Api\V1\HRMS\HRMSWorkPresenceApiController::policy');
    $routes->get('work-presence/status', '\Api\V1\HRMS\HRMSWorkPresenceApiController::status');
    $routes->post('work-presence/stop', '\Api\V1\HRMS\HRMSWorkPresenceApiController::stop');
    $routes->post('work-presence/pause', '\Api\V1\HRMS\HRMSWorkPresenceApiController::pause');
    $routes->post('work-presence/resume', '\Api\V1\HRMS\HRMSWorkPresenceApiController::resume');
    $routes->post('tracking/authorize', '\Api\V1\HRMS\HRMSTrackingGrantApiController::authorize');

    $routes->get('work-hive/queue-data', '\Api\V1\HRMS\HRMSWorkHiveApiController::queue_data');
    $routes->get('work-hive/queue-detail', '\Api\V1\HRMS\HRMSWorkHiveApiController::queue_detail');
    $routes->post('work-hive/sync', '\Api\V1\HRMS\HRMSWorkHiveApiController::sync');
    $routes->post('work-hive/manual-transition', '\Api\V1\HRMS\HRMSWorkHiveApiController::create_manual');
    $routes->post('work-hive/approve', '\Api\V1\HRMS\HRMSWorkHiveApiController::approve');
    $routes->post('work-hive/approve/(:num)', '\Api\V1\HRMS\HRMSWorkHiveApiController::approve/$1');
    $routes->post('work-hive/reject', '\Api\V1\HRMS\HRMSWorkHiveApiController::reject');
    $routes->post('work-hive/reject/(:num)', '\Api\V1\HRMS\HRMSWorkHiveApiController::reject/$1');
});

$routes->get('hrms/admin/page/(:segment)', 'HRMS\HRMSController::page/$1');

// Generic HRMS page fallback
// Must stay after all concrete hrms/admin/page/* routes


// -----------------------------------------------------------------------------
// Recruitment V2 — RETIRED. Historical read-only API endpoints remain available
// to inspect old records. All legacy write endpoints now respond with HTTP 410.
// No legacy endpoint may create new recruitment jobs, applications or referrals.
// New hiring and candidate submissions must use canonical Recruitment.
// -----------------------------------------------------------------------------
$routes->get('hrms/admin/recruitment-v2/schema', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentOverviewApiController::schema');
$routes->post('hrms/admin/recruitment-v2/setup/install', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredApi');
$routes->get('hrms/admin/recruitment-v2/overview', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentOverviewApiController::data');
$routes->get('hrms/admin/recruitment-v2/lookups', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentOverviewApiController::lookups');
$routes->get('hrms/admin/recruitment-v2/hiring/vacancies', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentHiringApiController::vacancies');
$routes->get('hrms/admin/recruitment-v2/hiring/jobs', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentHiringApiController::jobs');
$routes->get('hrms/admin/recruitment-v2/hiring/job-detail', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentHiringApiController::jobDetail');
$routes->post('hrms/admin/recruitment-v2/hiring/jobs/create', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredApi');
$routes->post('hrms/admin/recruitment-v2/hiring/jobs/update', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredApi');
$routes->post('hrms/admin/recruitment-v2/hiring/job/(:segment)', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredApi');

$routes->get('hrms/admin/recruitment-v2/candidates/applications', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentCandidatesApiController::applications');
$routes->get('hrms/admin/recruitment-v2/candidates/detail', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentCandidatesApiController::detail');
$routes->post('hrms/admin/recruitment-v2/candidates/create', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredApi');
$routes->post('hrms/admin/recruitment-v2/candidates/action/(:segment)', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredApi');
$routes->get('hrms/admin/recruitment-v2/candidates/resume/(:num)', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentCandidatesApiController::resume/$1');

// Employee self-service: interviews the signed-in employee is assigned to (panel membership decides access).
$routes->get('hrms/employee/recruitment/my-interviews', '\\Api\\V1\\HRMS\\Recruitment\\MyInterviewsApiController::index');
$routes->get('hrms/employee/recruitment/my-interviews/detail', '\\Api\\V1\\HRMS\\Recruitment\\MyInterviewsApiController::detail');
$routes->get('hrms/employee/recruitment/my-interviews/resume', '\\Api\\V1\\HRMS\\Recruitment\\MyInterviewsApiController::resume');
$routes->post('hrms/employee/recruitment/my-interviews/scorecard', '\\Api\\V1\\HRMS\\Recruitment\\MyInterviewsApiController::scorecard');

$routes->get('hrms/employee/recruitment-v2/careers', '\\Api\\V1\\HRMS\\RecruitmentV2\\EmployeeCareersV2ApiController::data');
$routes->get('hrms/employee/recruitment-v2/job/(:num)', '\\Api\\V1\\HRMS\\RecruitmentV2\\EmployeeCareersV2ApiController::job/$1');
$routes->post('hrms/employee/recruitment-v2/referral-link', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredApi');

$routes->get('hrms/public/recruitment-v2/careers/(:segment)', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredPublicApply');
$routes->get('hrms/public/recruitment-v2/job/(:segment)', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredPublicApply');
$routes->match(['get','post'], 'hrms/public/recruitment-v2/apply/(:segment)', '\\Api\\V1\\HRMS\\RecruitmentV2\\RecruitmentLegacyRetirementController::retiredPublicApply');

// -----------------------------------------------------------------------------
// Central Messaging API (Build 01)
// Messaging configs/routes live in Config/Messaging/ and are module-neutral.
// This require is the temporary HRMS bootstrap until the shared application
// Config/Routes.php loads Config/Messaging/Routes.php directly.
// -----------------------------------------------------------------------------
if (is_file(APPPATH . 'Config/Messaging/Routes.php')) {
    require APPPATH . 'Config/Messaging/Routes.php';
}
