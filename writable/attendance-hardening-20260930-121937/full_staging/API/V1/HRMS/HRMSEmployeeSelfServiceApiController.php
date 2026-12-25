<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSRequestModel;

/**
 * Employee-owned profile actions.
 *
 * The employee target and eFactor identity are always resolved from the
 * authenticated HRMS context. Browser-supplied employee/factor IDs are ignored.
 * PHP 7.4 compatible.
 */
class HRMSEmployeeSelfServiceApiController extends HRMSBaseController
{
    /** @var HRMSEmployeeModel */
    protected $employeeModel;

    /** @var HRMSRequestModel */
    protected $requestModel;

    public function __construct()
    {
        parent::__construct();
        $this->employeeModel = new HRMSEmployeeModel();
        $this->requestModel = new HRMSRequestModel();
    }

    public function requestProfileUpdate()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $employee = $this->ownEmployee();
            if (empty($employee)) {
                return $this->hrmsJsonError('A normal employee profile is required for self-service updates.', 403);
            }

            $input = $this->requestData();
            $lengthError = $this->validateTextLengths($input, array(
                'personal_email' => array(190, 'Personal email'),
                'mobile' => array(30, 'Mobile'),
                'current_address' => array(1000, 'Current address'),
                'permanent_address' => array(1000, 'Permanent address'),
                'city' => array(120, 'City'),
                'state' => array(120, 'State'),
                'postal_code' => array(20, 'Postal code'),
                'emergency_contact_name' => array(190, 'Emergency contact name'),
                'emergency_contact_relationship' => array(100, 'Emergency contact relationship'),
                'emergency_contact_phone' => array(30, 'Emergency contact phone'),
                'reason' => array(1000, 'Reason'),
            ));
            if ($lengthError !== '') {
                return $this->hrmsJsonError($lengthError, 422);
            }
            $allowed = array(
                'personal_email',
                'mobile',
                'current_address',
                'permanent_address',
                'city',
                'state',
                'postal_code',
                'emergency_contact_name',
                'emergency_contact_relationship',
                'emergency_contact_phone',
            );
            $changes = array();

            foreach ($allowed as $field) {
                if (!array_key_exists($field, $input)) {
                    continue;
                }
                $value = trim((string) $input[$field]);
                if ($value !== '') {
                    $changes[$field] = $value;
                }
            }

            if (empty($changes)) {
                return $this->hrmsJsonError('Enter at least one contact, address, or emergency-contact change.', 422);
            }

            if (!empty($changes['personal_email']) && !filter_var($changes['personal_email'], FILTER_VALIDATE_EMAIL)) {
                return $this->hrmsJsonError('Enter a valid personal email address.', 422);
            }

            foreach (array('mobile', 'emergency_contact_phone') as $phoneField) {
                if (empty($changes[$phoneField])) {
                    continue;
                }
                $digits = preg_replace('/\D+/', '', $changes[$phoneField]);
                if (strlen($digits) < 7 || strlen($digits) > 15) {
                    return $this->hrmsJsonError('Enter a valid phone number.', 422);
                }
            }

            $result = $this->requestModel->createRequest($this->getHrmsContext(), array(
                'request_type' => 'profile_update',
                'title' => 'Personal profile update',
                'description' => trim((string) ($input['reason'] ?? 'Please review and apply my updated personal profile information.')),
                'profile_field' => 'personal_contact',
                'profile_changes' => $changes,
                'submitted_from' => 'employee_details_my_profile',
                'assigned_to_type' => 'hr',
            ));

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to submit the profile update.'), 422);
            }

            return $this->hrmsJsonSuccess(
                is_array($result['data'] ?? null) ? $result['data'] : array(),
                'Profile update submitted to HR for verification.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee self profile update failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to submit the profile update.', 500);
        }
    }

    public function requestOrganizationCorrection()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $employee = $this->ownEmployee();
            if (empty($employee)) {
                return $this->hrmsJsonError('A normal employee profile is required for correction requests.', 403);
            }

            $input = $this->requestData();
            $lengthError = $this->validateTextLengths($input, array(
                'correction_area' => array(50, 'Correction area'),
                'current_value' => array(255, 'Current value'),
                'requested_value' => array(255, 'Requested value'),
                'reason' => array(1000, 'Reason'),
            ));
            if ($lengthError !== '') {
                return $this->hrmsJsonError($lengthError, 422);
            }
            $area = strtolower(trim((string) ($input['correction_area'] ?? '')));
            $allowedAreas = array(
                'organization_unit',
                'position',
                'seat',
                'reporting_manager',
                'branch',
                'designation',
                'work_arrangement',
                'attendance_schedule',
            );

            if (!in_array($area, $allowedAreas, true)) {
                return $this->hrmsJsonError('Choose the organization or work-assignment field that needs correction.', 422);
            }

            $requestedValue = trim((string) ($input['requested_value'] ?? ''));
            $reason = trim((string) ($input['reason'] ?? ''));
            if ($requestedValue === '' || $reason === '') {
                return $this->hrmsJsonError('Enter the requested value and explain why it should be corrected.', 422);
            }

            $result = $this->requestModel->createRequest($this->getHrmsContext(), array(
                'request_type' => 'profile_update',
                'title' => 'Organization assignment correction',
                'description' => $reason,
                'profile_field' => $area,
                'correction_area' => $area,
                'current_value' => trim((string) ($input['current_value'] ?? '')),
                'requested_value' => $requestedValue,
                'submitted_from' => 'employee_details_my_profile',
                'assigned_to_type' => 'hr',
            ));

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to submit the correction request.'), 422);
            }

            return $this->hrmsJsonSuccess(
                is_array($result['data'] ?? null) ? $result['data'] : array(),
                'Correction request submitted. Assignment data was not changed directly.'
            );
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee organization correction request failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to submit the correction request.', 500);
        }
    }

    public function saveDocument()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $employee = $this->ownEmployee();
            $factorUserId = (int) ($employee['factor_user_id'] ?? 0);
            if (empty($employee) || $factorUserId <= 0) {
                return $this->hrmsJsonError('Your verified eFactor identity is required before uploading personal documents.', 409);
            }

            $input = $this->requestData();
            $lengthError = $this->validateTextLengths($input, array(
                'document_type_code' => array(100, 'Document type'),
                'document_number' => array(120, 'Document number'),
                'issue_country' => array(100, 'Issue country'),
                'issue_state' => array(120, 'Issue state'),
            ));
            if ($lengthError !== '') {
                return $this->hrmsJsonError($lengthError, 422);
            }
            $documentType = strtolower(trim((string) ($input['document_type_code'] ?? '')));
            if ($documentType === '') {
                return $this->hrmsJsonError('Choose a document type.', 422);
            }

            $file = $this->request->getFile('document_file');
            if (!is_object($file) || !$file->isValid() || $file->hasMoved()) {
                return $this->hrmsJsonError('Choose a valid PDF or image document.', 422);
            }

            $input['source_module'] = 'hrms';
            $input['source_reference_type'] = 'employee_self_service';
            $input['source_reference_id'] = (string) $this->getHrmsUserId();
            $input['verification_status'] = 'pending';

            $result = $this->employeeModel->saveFactorUserDocument(
                $factorUserId,
                $input,
                array('single' => $file),
                $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to upload the document.'), 422);
            }

            $documents = $this->secureOwnDocumentUrls(
                $this->employeeModel->getFactorUserDocuments($factorUserId),
                (int) ($employee['id'] ?? 0)
            );

            return $this->hrmsJsonSuccess(array(
                'document_id' => (int) ($result['document_id'] ?? 0),
                'documents' => $documents,
            ), 'Document uploaded and marked pending HR verification.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee self document upload failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to upload the document.', 500);
        }
    }

    public function saveBankChange()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $employee = $this->ownEmployee();
            $factorUserId = (int) ($employee['factor_user_id'] ?? 0);
            if (empty($employee) || $factorUserId <= 0) {
                return $this->hrmsJsonError('Your verified eFactor identity is required before submitting bank details.', 409);
            }

            $input = $this->requestData();
            $lengthError = $this->validateTextLengths($input, array(
                'account_holder_name' => array(190, 'Account holder name'),
                'bank_name' => array(190, 'Bank name'),
                'branch_name' => array(190, 'Branch name'),
                'ifsc_code' => array(11, 'IFSC code'),
                'account_type' => array(30, 'Account type'),
                'account_number' => array(32, 'Account number'),
                'confirm_account_number' => array(32, 'Confirmed account number'),
            ));
            if ($lengthError !== '') {
                return $this->hrmsJsonError($lengthError, 422);
            }
            $input['verification_status'] = 'pending';
            $input['requested_primary_payroll'] = !empty($input['is_primary_payroll']) ? 1 : 0;
            $input['allow_payroll_credit'] = 0;
            $input['is_primary_payroll'] = 0;
            unset(
                $input['bank_account_id'],
                $input['id'],
                $input['verified_by_user_id'],
                $input['verified_at'],
                $input['rejection_reason']
            );

            $result = $this->employeeModel->saveFactorUserBankAccount(
                $factorUserId,
                $input,
                $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to submit bank details.'), 422);
            }

            return $this->hrmsJsonSuccess(array(
                'bank_account_id' => (int) ($result['bank_account_id'] ?? 0),
                'bank_accounts' => $this->employeeModel->getFactorUserBankAccounts($factorUserId),
            ), 'Bank details submitted for HR/payroll verification.');
        } catch (\Throwable $e) {
            log_message('error', 'HRMS employee self bank change failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to submit bank details.', 500);
        }
    }

    private function ownEmployee(): array
    {
        $brandId = $this->getHrmsBrandId();
        $employeeId = $this->getHrmsUserId();
        if ($brandId <= 0 || $employeeId <= 0) {
            return array();
        }

        $employee = $this->employeeModel->getEmployeeDetailsRecord($brandId, $employeeId);
        if (empty($employee) || (string) ($employee['user_type'] ?? '') !== 'employee') {
            return array();
        }

        return $employee;
    }

    private function secureOwnDocumentUrls(array $documents, int $employeeId): array
    {
        foreach ($documents as $documentIndex => $document) {
            $documentId = (int) ($document['id'] ?? 0);
            $files = is_array($document['files'] ?? null) ? $document['files'] : array();

            foreach ($files as $fileIndex => $file) {
                $fileId = (int) ($file['id'] ?? 0);
                $secureUrl = ($employeeId > 0 && $documentId > 0 && $fileId > 0)
                    ? $this->routeUrl(
                        'hrms/admin/employees/' . $employeeId . '/documents/' . $documentId . '/files/' . $fileId
                    )
                    : '';
                $files[$fileIndex]['file_url'] = $secureUrl;
                $files[$fileIndex]['file_path'] = $secureUrl;
                $files[$fileIndex]['download_url'] = $secureUrl !== '' ? ($secureUrl . '?download=1') : '';
                unset($files[$fileIndex]['file_hash'], $files[$fileIndex]['stored_name']);
            }

            $documents[$documentIndex]['files'] = $files;
        }

        return $documents;
    }

    private function requestData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    private function validateTextLengths(array $input, array $limits): string
    {
        foreach ($limits as $field => $rule) {
            if (!array_key_exists($field, $input) || is_array($input[$field]) || is_object($input[$field])) {
                continue;
            }
            $maximum = (int) ($rule[0] ?? 0);
            $label = (string) ($rule[1] ?? $field);
            if ($maximum > 0 && strlen((string) $input[$field]) > $maximum) {
                return $label . ' must be ' . $maximum . ' characters or fewer.';
            }
        }

        return '';
    }
}
