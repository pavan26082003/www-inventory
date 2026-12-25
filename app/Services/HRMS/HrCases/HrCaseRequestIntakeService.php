<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HrCases\HrCaseModel;
use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HRMSRequestModel;
use Config\HRMS_Database;
use RuntimeException;
use Throwable;

/**
 * Authoritative Request → HR Case conversion boundary.
 * PHP 7.4 compatible.
 */
class HrCaseRequestIntakeService extends HRMSBaseModel
{
    public const SOURCE_MODULE = 'hrms_requests';

    public static function supportedRequestTypes(): array
    {
        return array('hr_case_request', 'grievance_request', 'complaint_request');
    }

    public static function openIntakeStatuses(): array
    {
        return array('pending', 'under_intake_review', 'returned_for_information');
    }

    /**
     * Convert a pending HR Case / grievance / complaint request into a governed HR Case.
     * Idempotent via source_request_id unique index.
     */
    public function convertRequestToHrCase(array $context, int $requestId, string $note = ''): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        $actorId = (int) ($context['hrms_user_id'] ?? ($context['user_id'] ?? 0));
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorId <= 0 || $requestId <= 0) {
            throw new \InvalidArgumentException('Invalid conversion context.');
        }

        $request = $this->fetchOne(
            'SELECT * FROM hrms_requests WHERE id = ? AND brand_id = ? LIMIT 1',
            array($requestId, $brandId)
        );
        if (empty($request)) {
            throw new \InvalidArgumentException('Request was not found.');
        }

        $requestType = (string) ($request['request_type'] ?? '');
        if (!in_array($requestType, self::supportedRequestTypes(), true)) {
            throw new \InvalidArgumentException('Only HR Case / grievance / complaint requests can be converted.');
        }

        $existingCaseId = $this->resolveLinkedCaseId($brandId, $request);
        if ($existingCaseId > 0) {
            $existing = $this->fetchOne(
                'SELECT * FROM hrms_hr_cases WHERE brand_id = ? AND id = ? LIMIT 1',
                array($brandId, $existingCaseId)
            );
            $convertedStatus = $this->convertedStatusValue();
            if ((string) ($request['status'] ?? '') !== $convertedStatus) {
                $this->markRequestConverted($brandId, $requestId, $actorId, $existingCaseId, $note, false);
            }
            return array(
                'idempotent' => true,
                'request_id' => $requestId,
                'case_id' => $existingCaseId,
                'case_number' => (string) ($existing['case_number'] ?? ''),
                'status' => $convertedStatus,
                'case' => $existing,
            );
        }

        $status = (string) ($request['status'] ?? '');
        if (!in_array($status, self::openIntakeStatuses(), true)) {
            throw new \LogicException('This request cannot be converted from its current status.');
        }
        if ((int) ($request['user_id'] ?? 0) === $actorId) {
            throw new \LogicException('You cannot convert your own HR Case request.');
        }

        $payload = $this->decodeJson($request['request_payload'] ?? null);
        $requesterId = (int) ($request['user_id'] ?? 0);
        $reporterId = (int) ($payload['reporter_user_id'] ?? $requesterId);
        if ($reporterId <= 0) {
            $reporterId = $requesterId;
        }

        // Employee-submitted HR concerns, grievances and complaints are presumed to
        // affect the requester unless intake explicitly identifies another affected
        // employee. This keeps Reporter and Affected as separate governed roles while
        // allowing the same employee to hold both roles for a self-filed concern.
        $affectedId = (int) ($payload['primary_affected_user_id'] ?? ($payload['affected_user_id'] ?? 0));
        if ($affectedId <= 0) {
            $affectedId = $requesterId > 0 ? $requesterId : $reporterId;
        }

        $caseTypeKey = trim((string) ($payload['case_type_key'] ?? ''));
        if ($caseTypeKey === '') {
            if ($requestType === 'grievance_request') {
                $caseTypeKey = 'grievance';
            } elseif ($requestType === 'complaint_request') {
                $caseTypeKey = 'misconduct';
            } else {
                $caseTypeKey = 'other_hr_concern';
            }
        }

        $title = trim((string) ($payload['title'] ?? ($request['title'] ?? '')));
        if ($title === '') {
            $title = 'HR Case from request ' . (string) ($request['request_code'] ?? $requestId);
        }
        $allegation = trim((string) ($payload['allegation'] ?? ($request['description'] ?? '')));
        if ($allegation === '') {
            $allegation = $title;
        }

        $db = HRMS_Database::connect();
        $db->begin_transaction();
        try {
            $locked = $this->fetchOne(
                'SELECT id, status, linked_record_id, request_code FROM hrms_requests WHERE id = ? AND brand_id = ? LIMIT 1 FOR UPDATE',
                array($requestId, $brandId)
            );
            if (empty($locked)) {
                throw new \InvalidArgumentException('Request was not found.');
            }
            $raceCaseId = $this->resolveLinkedCaseId($brandId, array_merge($request, $locked));
            if ($raceCaseId > 0) {
                $db->commit();
                $existing = $this->fetchOne(
                    'SELECT * FROM hrms_hr_cases WHERE brand_id = ? AND id = ? LIMIT 1',
                    array($brandId, $raceCaseId)
                );
                return array(
                    'idempotent' => true,
                    'request_id' => $requestId,
                    'case_id' => $raceCaseId,
                    'case_number' => (string) ($existing['case_number'] ?? ''),
                    'status' => $this->convertedStatusValue(),
                    'case' => $existing,
                );
            }

            $model = new HrCaseModel();
            $case = $model->createCase($brandId, $actorId, array(
                'case_type_key' => $caseTypeKey,
                'title' => $title,
                'summary' => $this->nullIfEmpty($payload['summary'] ?? ''),
                'allegation' => $allegation,
                'status' => 'submitted',
                'severity' => $payload['severity'] ?? null,
                'confidentiality' => $payload['confidentiality'] ?? null,
                'priority' => $payload['priority'] ?? 'normal',
                'reporter_user_id' => $reporterId,
                'primary_subject_user_id' => (int) ($payload['primary_subject_user_id'] ?? ($payload['subject_user_id'] ?? 0)),
                'primary_affected_user_id' => $affectedId,
                'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['branch_id'] ?? ($request['branch_id'] ?? '')),
                'department_id' => (int) ($payload['department_id'] ?? 0),
                'source_module' => self::SOURCE_MODULE,
                'source_reference' => (string) ($locked['request_code'] ?? ('REQ-' . $requestId)),
                'source_request_id' => $requestId,
            ));
            $caseId = (int) ($case['id'] ?? 0);
            if ($caseId <= 0) {
                throw new RuntimeException('HR Case creation failed.');
            }

            $this->markRequestConverted($brandId, $requestId, $actorId, $caseId, $note, true);

            (new HrCaseAuditService())->record(
                $brandId,
                $caseId,
                'hr_case.created_from_request',
                'HR Case created from Request',
                $actorId,
                array(
                    'description' => 'HR Case created from intake request #' . $requestId . '.',
                    'actor_role' => 'hr',
                    'visibility' => 'internal',
                    'metadata' => array(
                        'source_request_id' => $requestId,
                        'request_code' => (string) ($locked['request_code'] ?? ''),
                        'request_type' => $requestType,
                        'initial_state' => (string) ($case['status'] ?? 'submitted'),
                        'reporter_user_id' => $reporterId,
                        'primary_affected_user_id' => $affectedId,
                        'conversion_note' => $note,
                        'converted_status' => $this->convertedStatusValue(),
                    ),
                )
            );

            $db->commit();

            return array(
                'idempotent' => false,
                'request_id' => $requestId,
                'case_id' => $caseId,
                'case_number' => (string) ($case['case_number'] ?? ''),
                'status' => $this->convertedStatusValue(),
                'case' => $case,
            );
        } catch (Throwable $e) {
            $db->rollback();
            throw $e;
        }
    }

    /**
     * Prefer converted_to_hr_case when enum supports it; otherwise approved + linked_module=hr_cases.
     */
    public function convertedStatusValue(): string
    {
        if ($this->statusEnumSupports('converted_to_hr_case')) {
            return 'converted_to_hr_case';
        }
        return 'approved';
    }

    private function markRequestConverted($brandId, int $requestId, int $actorId, int $caseId, string $note, bool $writeNote): void
    {
        $convertedStatus = $this->convertedStatusValue();
        $data = array(
            'status' => $convertedStatus,
            'reviewed_by_user_id' => $actorId,
            'reviewed_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'linked_module' => 'hr_cases',
            'linked_record_id' => $caseId,
        );
        if (trim($note) !== '') {
            $data['admin_note'] = trim($note);
        }
        // When falling back to approved, document the conversion path in admin_note.
        if ($convertedStatus === 'approved') {
            $fallbackNote = 'Converted to HR Cases (linked_module=hr_cases). Enum lacks converted_to_hr_case; apply database/hr_cases/03-request-status.sql.';
            $data['admin_note'] = trim(($data['admin_note'] ?? '') . ' ' . $fallbackNote);
        }
        $this->updateRows('hrms_requests', $data, array('id' => $requestId, 'brand_id' => $brandId));

        if ($writeNote) {
            $requestModel = new HRMSRequestModel();
            $requestModel->addPublicNote(
                $requestId,
                $brandId,
                $actorId,
                'system',
                'Request converted to HR Cases (case id ' . $caseId . ', status ' . $convertedStatus . ').'
            );
        }
    }

    private function resolveLinkedCaseId($brandId, array $request): int
    {
        $linked = (int) ($request['linked_record_id'] ?? 0);
        if ($linked > 0 && (string) ($request['linked_module'] ?? '') === 'hr_cases') {
            $row = $this->fetchOne(
                'SELECT id FROM hrms_hr_cases WHERE brand_id = ? AND id = ? LIMIT 1',
                array($brandId, $linked)
            );
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }

        $requestId = (int) ($request['id'] ?? 0);
        if ($requestId > 0) {
            $row = $this->fetchOne(
                'SELECT id FROM hrms_hr_cases WHERE brand_id = ? AND source_request_id = ? LIMIT 1',
                array($brandId, $requestId)
            );
            if (!empty($row['id'])) {
                return (int) $row['id'];
            }
        }
        return 0;
    }

    private function statusEnumSupports(string $value): bool
    {
        $row = $this->fetchOne(
            "SELECT COLUMN_TYPE AS column_type
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = 'hrms_requests'
               AND COLUMN_NAME = 'status'
             LIMIT 1"
        );
        $type = (string) ($row['column_type'] ?? '');
        return $type !== '' && stripos($type, "'" . $value . "'") !== false;
    }

    private function decodeJson($value): array
    {
        if (empty($value)) {
            return array();
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? $decoded : array();
    }
}
