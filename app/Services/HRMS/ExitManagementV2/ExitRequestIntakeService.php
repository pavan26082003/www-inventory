<?php

namespace App\Services\HRMS\ExitManagementV2;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\ExitManagementV2\ExitManagementV2Model;

/**
 * Request -> Exit Management V2 intake boundary.
 *
 * Requests own employee submission/routing. Exit V2 owns the separation lifecycle
 * after HR explicitly takes a resignation request into Exit Management.
 * PHP 7.4 compatible.
 */
class ExitRequestIntakeService extends HRMSBaseModel
{
    /** @var ExitManagementV2Model */
    private $exitModel;

    public function __construct(?ExitManagementV2Model $exitModel = null)
    {
        parent::__construct();
        $this->exitModel = $exitModel ?: new ExitManagementV2Model();
    }

    public function assertEmployeeMaySubmitExitRequest($brandId, int $employeeId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $employeeId <= 0) {
            throw new \InvalidArgumentException('Invalid employee context.');
        }

        $activeV2 = $this->fetchOne(
            "SELECT id,case_number,status FROM hrms_exit_v2_cases
             WHERE brand_id=? AND employee_id=? AND status IN ('draft','submitted','offboarding','on_hold')
             ORDER BY id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        if (!empty($activeV2['id'])) {
            throw new \LogicException('Your resignation is already being handled in Exit Management.');
        }

        $openRequest = $this->fetchOne(
            "SELECT id FROM hrms_requests WHERE brand_id=? AND user_id=? AND request_type='exit_request'
             AND status IN ('pending','under_intake_review','returned_for_information') ORDER BY id DESC LIMIT 1",
            array($brandId, $employeeId)
        );
        if (!empty($openRequest['id'])) {
            throw new \LogicException('You already have an active resignation request.');
        }

        // Preserve protection for any still-active V1 cases while V2 is rolled out.
        $hasV1 = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_exit_records'",
            array()
        );
        if ((int) ($hasV1['total'] ?? 0) > 0) {
            $activeV1 = $this->fetchOne(
                "SELECT id FROM hrms_exit_records WHERE brand_id=? AND user_id=?
                 AND status NOT IN ('completed','rejected','cancelled','withdrawn','reversed') LIMIT 1",
                array($brandId, $employeeId)
            );
            if (!empty($activeV1['id'])) {
                throw new \LogicException('Your resignation is already being handled in Exit Management.');
            }
        }
    }

    public function listOpen($brandId, int $limit = 50): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }
        $limit = $this->safeLimit($limit, 50, 100);
        $rows = $this->fetchAll(
            "SELECT r.id,r.brand_id,r.branch_id,r.department_id,r.user_id,r.request_code,r.title,r.description,
                    r.from_date,r.to_date,r.request_payload,r.status,r.requested_by_user_id,r.assigned_to_type,
                    r.assigned_to_user_id,r.assigned_to_role_key,r.created_at,r.updated_at,
                    u.display_name AS employee_name,u.employee_code,u.work_email,u.mobile,
                    d.department_name,des.designation_name,
                    assigned.display_name AS assigned_to_name
             FROM hrms_requests r
             INNER JOIN hrms_users u ON u.id=r.user_id AND u.brand_id=r.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=r.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=r.brand_id
             LEFT JOIN hrms_users assigned ON assigned.id=r.assigned_to_user_id AND assigned.brand_id=r.brand_id
             WHERE r.brand_id=? AND r.request_type='exit_request'
               AND r.status IN ('pending','under_intake_review','returned_for_information')
             ORDER BY FIELD(r.status,'pending','under_intake_review','returned_for_information'), r.created_at ASC
             LIMIT {$limit}",
            array($brandId)
        );

        $out = array();
        foreach ($rows as $row) {
            $out[] = $this->normalizeRequest($row);
        }
        return $out;
    }

    public function getRequest($brandId, int $requestId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            "SELECT r.*,
                    u.display_name AS employee_name,u.employee_code,u.work_email,u.mobile,u.status AS employee_status,
                    d.department_name,des.designation_name,
                    assigned.display_name AS assigned_to_name
             FROM hrms_requests r
             INNER JOIN hrms_users u ON u.id=r.user_id AND u.brand_id=r.brand_id
             LEFT JOIN hrms_departments d ON d.id=u.department_id AND d.brand_id=r.brand_id
             LEFT JOIN hrms_designations des ON des.id=u.designation_id AND des.brand_id=r.brand_id
             LEFT JOIN hrms_users assigned ON assigned.id=r.assigned_to_user_id AND assigned.brand_id=r.brand_id
             WHERE r.brand_id=? AND r.id=? AND r.request_type='exit_request' LIMIT 1",
            array($brandId, $requestId)
        );
        return empty($row) ? array() : $this->normalizeRequest($row);
    }

    public function takeIntoExit(array $context, int $requestId, string $note = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $actorId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        return $this->exitModel->createSubmittedFromRequest($brandId, $requestId, $actorId, $note);
    }

    public function returnForInformation(array $context, int $requestId, string $note): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $actorId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        $note = trim($note);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorId <= 0 || $requestId <= 0) {
            throw new \InvalidArgumentException('Invalid Exit request intake context.');
        }
        if ($note === '') {
            throw new \InvalidArgumentException('Explain what information is required from the employee.');
        }
        $request = $this->requireOpenRequest($brandId, $requestId);
        if ((int) ($request['user_id'] ?? 0) === $actorId) {
            throw new \LogicException('You cannot review your own resignation request.');
        }
        $now = $this->now();
        $this->updateRows('hrms_requests', array(
            'status' => 'returned_for_information',
            'reviewed_by_user_id' => $actorId,
            'reviewed_at' => $now,
            'admin_note' => $note,
            'updated_at' => $now,
        ), array('id' => $requestId, 'brand_id' => $brandId));
        $this->addRequestNote($requestId, $brandId, $actorId, 'admin', 'Returned for information: ' . $note);
        return $this->getRequest($brandId, $requestId);
    }

    public function rejectRequest(array $context, int $requestId, string $reason): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $actorId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        $reason = trim($reason);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorId <= 0 || $requestId <= 0) {
            throw new \InvalidArgumentException('Invalid Exit request intake context.');
        }
        if ($reason === '') {
            throw new \InvalidArgumentException('Rejection reason is required.');
        }
        $request = $this->requireOpenRequest($brandId, $requestId);
        if ((int) ($request['user_id'] ?? 0) === $actorId) {
            throw new \LogicException('You cannot review your own resignation request.');
        }
        $now = $this->now();
        $this->updateRows('hrms_requests', array(
            'status' => 'rejected',
            'reviewed_by_user_id' => $actorId,
            'reviewed_at' => $now,
            'admin_note' => $reason,
            'updated_at' => $now,
        ), array('id' => $requestId, 'brand_id' => $brandId));
        $this->addRequestNote($requestId, $brandId, $actorId, 'admin', 'Resignation request closed: ' . $reason);
        return $this->getRequest($brandId, $requestId);
    }

    private function requireOpenRequest($brandId, int $requestId): array
    {
        $row = $this->fetchOne(
            "SELECT * FROM hrms_requests WHERE brand_id=? AND id=? AND request_type='exit_request' LIMIT 1",
            array($brandId, $requestId)
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('Exit request was not found.');
        }
        if (!in_array((string) ($row['status'] ?? ''), array('pending','under_intake_review','returned_for_information'), true)) {
            throw new \LogicException('This Exit request is no longer available for intake review.');
        }
        if ((int) ($row['linked_record_id'] ?? 0) > 0) {
            throw new \LogicException('This Exit request is already linked to an Exit case.');
        }
        return $row;
    }

    private function normalizeRequest(array $row): array
    {
        $payload = $this->decodePayload($row['request_payload'] ?? null);
        $requestedLwd = trim((string) ($payload['requested_last_working_date'] ?? ($row['to_date'] ?? ($row['from_date'] ?? ''))));
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
            'employee_id' => (int) ($payload['employee_id'] ?? ($row['user_id'] ?? 0)),
            'employee_name' => (string) ($row['employee_name'] ?? ''),
            'employee_code' => (string) ($row['employee_code'] ?? ''),
            'work_email' => (string) ($row['work_email'] ?? ''),
            'mobile' => (string) ($row['mobile'] ?? ''),
            'department_name' => (string) ($row['department_name'] ?? ''),
            'designation_name' => (string) ($row['designation_name'] ?? ''),
            'request_code' => (string) ($row['request_code'] ?? ''),
            'title' => (string) ($row['title'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'status' => (string) ($row['status'] ?? 'pending'),
            'exit_type' => (string) ($payload['exit_type'] ?? 'resignation'),
            'requested_last_working_date' => $requestedLwd,
            'created_at' => (string) ($row['created_at'] ?? ''),
            'assigned_to_type' => (string) ($row['assigned_to_type'] ?? ''),
            'assigned_to_name' => (string) ($row['assigned_to_name'] ?? ''),
            'assigned_to_role_key' => (string) ($row['assigned_to_role_key'] ?? ''),
            'payload' => $payload,
        );
    }

    private function decodePayload($value): array
    {
        if (is_array($value)) {
            return $value;
        }
        $value = trim((string) $value);
        if ($value === '') {
            return array();
        }
        $decoded = json_decode($value, true);
        return is_array($decoded) ? $decoded : array();
    }

    private function addRequestNote(int $requestId, $brandId, int $actorId, string $type, string $text): void
    {
        $exists = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='hrms_request_notes'",
            array()
        );
        if ((int) ($exists['total'] ?? 0) <= 0) {
            return;
        }
        $this->insertRow('hrms_request_notes', array(
            'request_id' => $requestId,
            'brand_id' => $brandId,
            'user_id' => $actorId > 0 ? $actorId : null,
            'note_type' => $type,
            'note_text' => $text,
            'created_at' => $this->now(),
        ));
    }
}
