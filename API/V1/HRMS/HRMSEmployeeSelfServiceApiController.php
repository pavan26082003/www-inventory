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

        /*
         * Employee Master documents are HR/manager-controlled records.
         * Self-service upload/replacement is intentionally disabled.
         */
        return $this->hrmsJsonError(
            'Employee documents can only be managed by authorized HR users.',
            403
        );
    }

    public function saveBankChange()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        /*
         * Bank details are maintained by authorized HR/payroll administrators.
         * Employees cannot submit or replace bank data from Employee Master.
         */
        return $this->hrmsJsonError(
            'Bank details can only be managed by authorized HR/payroll users.',
            403
        );
    }

    private function ownEmployee(): array
    {
        $brandId = $this->getHrmsBrandId();
        $employeeId = $this->getHrmsUserId();
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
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
