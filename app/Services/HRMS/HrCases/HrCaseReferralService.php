<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;

/**
 * Cross-module referrals from HR Cases (PIP coordination + Exit handoff).
 * PHP 7.4 compatible. Does not invent a PIP module.
 */
class HrCaseReferralService extends HRMSBaseModel
{
    public function referToPip($brandId, int $caseId, int $actorUserId, array $payload = array()): array
    {
        $case = $this->requireCase($brandId, $caseId);
        $this->assertTypeAllows($brandId, (string) ($case['case_type_key'] ?? ''), 'pip');

        $existing = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_links
             WHERE brand_id=? AND case_id=? AND linked_entity_type='pip_referral' AND link_role='pip_referral'
             LIMIT 1",
            array($brandId, $caseId)
        );
        if (!empty($existing['id'])) {
            return array(
                'idempotent' => true,
                'link' => $existing,
                'status' => 'coordination_pending',
                'message' => 'PIP referral link already exists. No PIP module is active; coordination remains pending.',
            );
        }

        $notes = 'status=coordination_pending';
        $extra = trim((string) ($payload['notes'] ?? ''));
        if ($extra !== '') {
            $notes .= '; ' . $extra;
        }

        // Truthful placeholder: no PIP module — entity id is 0 until a real PIP record exists.
        $link = $this->linkRequest($brandId, $caseId, $actorUserId, array(
            'linked_entity_type' => 'pip_referral',
            'linked_entity_id' => 0,
            'link_role' => 'pip_referral',
            'notes' => $notes,
        ));

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.referral.pip',
            'PIP referral recorded (coordination pending)',
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'description' => 'PIP referral link created. No PIP module is installed; status remains coordination_pending.',
                'metadata' => array(
                    'link_id' => (int) ($link['id'] ?? 0),
                    'status' => 'coordination_pending',
                ),
            )
        );

        return array(
            'idempotent' => false,
            'link' => $link,
            'status' => 'coordination_pending',
            'message' => 'PIP referral recorded as coordination_pending. No PIP module is active.',
        );
    }

    public function referToExit($brandId, int $caseId, int $actorUserId, array $payload = array()): array
    {
        // Exit Management V1 was retired. Separation referrals start from Employee Relations V2 (Start exit process),
        // which creates an Exit Management V2 case. This legacy HR Cases path no longer writes Exit V1 records.
        throw new \LogicException('Exit referral from legacy HR Cases is retired. Open the case in Employee Relations and use Start exit process.');
    }

    public function linkExitCase($brandId, int $caseId, int $exitId, int $actorUserId, array $options = array()): array
    {
        if ($exitId <= 0) {
            throw new \InvalidArgumentException('Exit id is required.');
        }
        $existing = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_links
             WHERE case_id=? AND linked_entity_type='exit' AND linked_entity_id=? AND link_role='exit_referral'
             LIMIT 1",
            array($caseId, $exitId)
        );
        if (!empty($existing['id'])) {
            return $existing;
        }
        return $this->linkRequest($brandId, $caseId, $actorUserId, array(
            'linked_entity_type' => 'exit',
            'linked_entity_id' => $exitId,
            'link_role' => 'exit_referral',
            'notes' => $options['notes'] ?? 'Exit referral',
        ));
    }

    public function linkRequest($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $type = trim((string) ($payload['linked_entity_type'] ?? ''));
        $entityId = (int) ($payload['linked_entity_id'] ?? 0);
        $role = trim((string) ($payload['link_role'] ?? 'related'));
        if ($type === '' || $role === '') {
            throw new \InvalidArgumentException('Link type and role are required.');
        }
        // Allow entity id 0 for truthful PIP placeholder referrals only.
        if ($entityId < 0 || ($entityId === 0 && $type !== 'pip_referral')) {
            throw new \InvalidArgumentException('Linked entity id is required.');
        }

        $existing = $this->fetchOne(
            'SELECT * FROM hrms_hr_case_links
             WHERE case_id=? AND linked_entity_type=? AND linked_entity_id=? AND link_role=?
             LIMIT 1',
            array($caseId, $type, $entityId, $role)
        );
        if (!empty($existing['id'])) {
            return $existing;
        }

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'linked_entity_type' => $type,
            'linked_entity_id' => $entityId,
            'link_role' => $role,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        );
        $id = $this->insertRow('hrms_hr_case_links', $row);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to create case link.');
        }
        $row['id'] = $id;
        return $row;
    }

    /**
     * Create an HR Case from Exit interview / resignation context without stopping Exit.
     */
    public function createFromExit($brandId, int $exitId, int $actorUserId, array $payload = array()): array
    {
        $exit = $this->fetchOne(
            'SELECT id, brand_id, user_id, case_number, reason, status FROM hrms_exit_records WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $exitId)
        );
        if (empty($exit)) {
            throw new \InvalidArgumentException('Exit case was not found.');
        }

        // Serialize referrals for one Exit. Without this lock, two near-simultaneous
        // clicks can both pass the idempotent lookup and create two HR Cases because
        // the existing link uniqueness is scoped by case_id, not by Exit source.
        $lockName = 'hrms_hrcase_from_exit_' . $brandId . '_' . $exitId;
        $lock = $this->fetchOne('SELECT GET_LOCK(?, 5) AS acquired', array($lockName));
        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            throw new \LogicException('Employee Relations referral is already being created for this Exit. Reload and try again.');
        }

        $transactionOpen = false;
        try {
            // Reuse any non-cancelled referral. A cancelled intake must not
            // permanently trap the Exit: HR may create one replacement case while
            // preserving the cancelled case as immutable history.
            $existing = $this->fetchOne(
                "SELECT c.* FROM hrms_hr_case_links l
                 INNER JOIN hrms_hr_cases c ON c.id=l.case_id AND c.brand_id=l.brand_id
                 WHERE l.brand_id=? AND l.linked_entity_type='exit_case'
                   AND l.linked_entity_id=? AND l.link_role='from_exit'
                   AND c.status<>'cancelled'
                 ORDER BY c.id DESC LIMIT 1",
                array($brandId, $exitId)
            );
            if (!empty($existing['id'])) {
                return array('idempotent' => true, 'case' => $existing);
            }

            $priorCancelled = $this->fetchOne(
                "SELECT c.id,c.case_number FROM hrms_hr_case_links l
                 INNER JOIN hrms_hr_cases c ON c.id=l.case_id AND c.brand_id=l.brand_id
                 WHERE l.brand_id=? AND l.linked_entity_type='exit_case'
                   AND l.linked_entity_id=? AND l.link_role='from_exit'
                   AND c.status='cancelled'
                 ORDER BY c.id DESC LIMIT 1",
                array($brandId, $exitId)
            );

            if (!$this->beginTransaction()) {
                throw new \RuntimeException('Unable to begin the Employee Relations referral transaction.');
            }
            $transactionOpen = true;

            $subjectId = (int) ($payload['subject_user_id'] ?? 0);
            $typeKey = trim((string) ($payload['case_type_key'] ?? 'workplace_conflict'));
            $title = trim((string) ($payload['title'] ?? ('ER follow-up from ' . (string) ($exit['case_number'] ?? ('EXIT-' . $exitId)))));
            $allegation = trim((string) ($payload['allegation'] ?? ''));
            if ($allegation === '') {
                $allegation = 'Employee Relations concern identified from Exit case '
                    . (string) ($exit['case_number'] ?? $exitId)
                    . '. High-level Exit context only; confidential investigation details stay in Employee Relations.';
            }

            $caseModel = new \App\Models\HRMS\HrCases\HrCaseModel();
            $case = $caseModel->createCase($brandId, $actorUserId, array(
                'case_type_key' => $typeKey,
                'title' => $title,
                'allegation' => $allegation,
                'summary' => $this->nullIfEmpty($payload['summary'] ?? ''),
                // Exit-originated Employee Relations is HR intake, not proof that
                // the exiting employee formally complained. Keep them as affected;
                // the HR actor opening the matter is the intake reporter.
                'reporter_user_id' => (int) ($payload['reporter_user_id'] ?? $actorUserId),
                'primary_affected_user_id' => (int) ($exit['user_id'] ?? 0),
                'primary_subject_user_id' => $subjectId > 0 ? $subjectId : null,
                'confidentiality' => $payload['confidentiality'] ?? 'restricted',
                'severity' => $payload['severity'] ?? 'high',
                'source_module' => 'exit_management',
                'source_reference' => (string) ($exit['case_number'] ?? ''),
                'status' => 'submitted',
            ));
            $caseId = (int) ($case['id'] ?? 0);
            if ($caseId <= 0) {
                throw new \RuntimeException('Employee Relations case was not created.');
            }

            $link = $this->linkRequest($brandId, $caseId, $actorUserId, array(
                'linked_entity_type' => 'exit_case',
                'linked_entity_id' => $exitId,
                'link_role' => 'from_exit',
                'notes' => 'Created from Exit without interrupting separation workflow.',
            ));
            if (empty($link['id'])) {
                throw new \RuntimeException('Employee Relations case was created but the Exit link could not be persisted.');
            }

            (new HrCaseAuditService())->record(
                $brandId,
                $caseId,
                'hr_case.created_from_exit',
                'HR Case created from Exit',
                $actorUserId,
                array(
                    'actor_role' => 'hr',
                    'description' => 'Parallel ER case opened from Exit ' . (string) ($exit['case_number'] ?? $exitId) . '.',
                    'metadata' => array(
                        'exit_id' => $exitId,
                        'affected_user_id' => (int) ($exit['user_id'] ?? 0),
                        'intake_reporter_user_id' => $actorUserId,
                        'replaces_cancelled_case_id' => (int) ($priorCancelled['id'] ?? 0),
                    ),
                )
            );

            // High-level trace only. No allegation, subject, evidence, witness or
            // finding data is copied back into Exit Management.
            $eventId = $this->insertRow('hrms_exit_case_events', array(
                'brand_id' => $brandId,
                'exit_record_id' => $exitId,
                'employee_id' => (int) ($exit['user_id'] ?? 0) > 0 ? (int) $exit['user_id'] : null,
                'event_key' => 'exit.employee_relations.linked',
                'title' => 'Employee Relations case opened',
                'description' => 'A separate Employee Relations case was opened for confidential follow-up. The Exit continues independently.',
                'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'actor_role' => 'hr',
                'visibility' => 'internal',
                'metadata_json' => json_encode(array(
                    'hr_case_id' => $caseId,
                    'hr_case_number' => (string) ($case['case_number'] ?? ''),
                    'replaces_cancelled_case_id' => (int) ($priorCancelled['id'] ?? 0),
                ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'source_module' => 'employee_relations',
                'source_reference' => (string) ($case['case_number'] ?? ''),
                'created_at' => $this->now(),
            ));
            if ($eventId <= 0) {
                throw new \RuntimeException('Employee Relations case was created but the Exit trace event could not be persisted.');
            }

            if (!$this->commitTransaction()) {
                throw new \RuntimeException('Unable to commit the Employee Relations referral transaction.');
            }
            $transactionOpen = false;

            return array(
                'idempotent' => false,
                'case' => $case,
                'replaces_cancelled_case_id' => (int) ($priorCancelled['id'] ?? 0),
            );
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                $this->rollbackTransaction();
                $transactionOpen = false;
            }
            throw $e;
        } finally {
            try {
                $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($lockName));
            } catch (\Throwable $releaseError) {
                log_message('error', 'Unable to release Exit→Employee Relations referral lock for Exit ' . $exitId . ': ' . $releaseError->getMessage());
            }
        }
    }

    /**
     * Open a confidential Employee Relations case from a resignation Request
     * without converting or replacing the resignation intake itself.
     *
     * The Request remains an Exit/Resignation request. Exit Management and
     * Employee Relations are independent downstream records. The resigning
     * employee is the affected employee; the HR actor is the intake reporter;
     * subject identification is optional and may happen later in triage.
     */
    public function createFromResignationRequest($brandId, int $requestId, int $actorUserId, array $payload = array()): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId <= 0 || $actorUserId <= 0) {
            throw new \InvalidArgumentException('Invalid resignation Employee Relations referral context.');
        }

        $request = $this->fetchOne(
            'SELECT * FROM hrms_requests WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $requestId)
        );
        if (empty($request)) {
            throw new \InvalidArgumentException('Resignation request was not found.');
        }
        if ((string) ($request['request_type'] ?? '') !== 'exit_request') {
            throw new \InvalidArgumentException('Employee Relations referral from Requests is available only for Exit / Resignation requests.');
        }
        if ((int) ($request['user_id'] ?? 0) === $actorUserId) {
            throw new \LogicException('You cannot open an Employee Relations case from your own resignation request.');
        }
        $requestStatus = (string) ($request['status'] ?? '');
        if (!in_array($requestStatus, array('pending', 'under_intake_review', 'returned_for_information', 'converted_to_exit', 'approved'), true)) {
            throw new \LogicException('This resignation request is not available for Employee Relations referral from its current status.');
        }

        $lockName = 'hrms_hrcase_from_resignation_request_' . $brandId . '_' . $requestId;
        $lock = $this->fetchOne('SELECT GET_LOCK(?, 5) AS acquired', array($lockName));
        if ((int) ($lock['acquired'] ?? 0) !== 1) {
            throw new \LogicException('Employee Relations referral is already being created for this resignation request. Reload and try again.');
        }

        $transactionOpen = false;
        try {
            $existing = $this->fetchOne(
                "SELECT c.* FROM hrms_hr_case_links l
                 INNER JOIN hrms_hr_cases c ON c.id=l.case_id AND c.brand_id=l.brand_id
                 WHERE l.brand_id=? AND l.linked_entity_type='request'
                   AND l.linked_entity_id=? AND l.link_role='from_resignation_request'
                   AND c.status<>'cancelled'
                 ORDER BY c.id DESC LIMIT 1",
                array($brandId, $requestId)
            );
            if (!empty($existing['id'])) {
                return array('idempotent' => true, 'case' => $existing, 'request_id' => $requestId);
            }

            $priorCancelled = $this->fetchOne(
                "SELECT c.id,c.case_number FROM hrms_hr_case_links l
                 INNER JOIN hrms_hr_cases c ON c.id=l.case_id AND c.brand_id=l.brand_id
                 WHERE l.brand_id=? AND l.linked_entity_type='request'
                   AND l.linked_entity_id=? AND l.link_role='from_resignation_request'
                   AND c.status='cancelled'
                 ORDER BY c.id DESC LIMIT 1",
                array($brandId, $requestId)
            );

            if (!$this->beginTransaction()) {
                throw new \RuntimeException('Unable to begin the resignation Employee Relations referral transaction.');
            }
            $transactionOpen = true;

            $typeKey = trim((string) ($payload['case_type_key'] ?? 'workplace_environment'));
            if ($typeKey === '') {
                $typeKey = 'workplace_environment';
            }
            $requestCode = (string) ($request['request_code'] ?? ('REQ-' . $requestId));
            $title = trim((string) ($payload['title'] ?? ''));
            if ($title === '') {
                $title = 'Employee Relations follow-up from resignation ' . $requestCode;
            }
            $allegation = trim((string) ($payload['allegation'] ?? ($payload['note'] ?? '')));
            if ($allegation === '') {
                $allegation = 'HR identified a potential workplace or employee-relations concern during resignation intake. Further confidential review is required.';
            }
            $subjectId = (int) ($payload['subject_user_id'] ?? 0);

            $caseModel = new \App\Models\HRMS\HrCases\HrCaseModel();
            $case = $caseModel->createCase($brandId, $actorUserId, array(
                'case_type_key' => $typeKey,
                'title' => $title,
                'summary' => $this->nullIfEmpty($payload['summary'] ?? ''),
                'allegation' => $allegation,
                'status' => 'submitted',
                // The employee resigned; they did not necessarily make a formal
                // complaint. HR is the intake reporter and the employee is affected.
                'reporter_user_id' => $actorUserId,
                'primary_affected_user_id' => (int) ($request['user_id'] ?? 0),
                'primary_subject_user_id' => $subjectId > 0 ? $subjectId : null,
                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($request['branch_id'] ?? ''),
                'department_id' => (int) ($request['department_id'] ?? 0),
                'source_module' => 'hrms_requests',
                'source_reference' => $requestCode,
                // Intentionally do NOT set source_request_id. That field is unique
                // and belongs to direct HR-concern conversion. Dual routing keeps
                // the resignation Request independently linkable to Exit + ER.
            ));
            $caseId = (int) ($case['id'] ?? 0);
            if ($caseId <= 0) {
                throw new \RuntimeException('Employee Relations case was not created.');
            }

            $requestLink = $this->linkRequest($brandId, $caseId, $actorUserId, array(
                'linked_entity_type' => 'request',
                'linked_entity_id' => $requestId,
                'link_role' => 'from_resignation_request',
                'notes' => 'Created by HR from resignation intake without replacing the Exit workflow.',
            ));

            $exit = $this->fetchOne(
                'SELECT id,case_number,user_id,status FROM hrms_exit_records WHERE brand_id=? AND source_request_id=? LIMIT 1',
                array($brandId, $requestId)
            );
            $exitId = (int) ($exit['id'] ?? 0);
            if ($exitId > 0) {
                $this->linkRequest($brandId, $caseId, $actorUserId, array(
                    'linked_entity_type' => 'exit_case',
                    'linked_entity_id' => $exitId,
                    'link_role' => 'from_exit',
                    'notes' => 'Linked from the originating resignation Request. Exit continues independently.',
                ));
                $this->recordExitErTrace($brandId, $exitId, $case, $actorUserId, (int) ($priorCancelled['id'] ?? 0));
            }

            (new HrCaseAuditService())->record(
                $brandId,
                $caseId,
                'hr_case.created_from_resignation_request',
                'HR Case opened from resignation intake',
                $actorUserId,
                array(
                    'actor_role' => 'hr',
                    'description' => 'A separate Employee Relations case was opened from resignation request ' . $requestCode . '. The resignation/Exit workflow continues independently.',
                    'visibility' => 'internal',
                    'metadata' => array(
                        'request_id' => $requestId,
                        'request_code' => $requestCode,
                        'request_link_id' => (int) ($requestLink['id'] ?? 0),
                        'affected_user_id' => (int) ($request['user_id'] ?? 0),
                        'linked_exit_id' => $exitId,
                        'replaces_cancelled_case_id' => (int) ($priorCancelled['id'] ?? 0),
                    ),
                )
            );

            if (!$this->commitTransaction()) {
                throw new \RuntimeException('Unable to commit the resignation Employee Relations referral transaction.');
            }
            $transactionOpen = false;

            return array(
                'idempotent' => false,
                'case' => $case,
                'request_id' => $requestId,
                'linked_exit_id' => $exitId,
                'replaces_cancelled_case_id' => (int) ($priorCancelled['id'] ?? 0),
            );
        } catch (\Throwable $e) {
            if ($transactionOpen) {
                $this->rollbackTransaction();
            }
            throw $e;
        } finally {
            try {
                $this->fetchOne('SELECT RELEASE_LOCK(?) AS released', array($lockName));
            } catch (\Throwable $releaseError) {
                log_message('error', 'Unable to release resignation Request→ER referral lock for Request ' . $requestId . ': ' . $releaseError->getMessage());
            }
        }
    }

    /**
     * When a resignation Request is converted after ER was already opened,
     * attach the active Request-origin HR Case to the new Exit so both
     * workspaces show the same governed relationship.
     */
    public function linkRequestOriginCaseToExit($brandId, int $requestId, int $exitId, int $actorUserId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $requestId <= 0 || $exitId <= 0) {
            return array();
        }
        $case = $this->fetchOne(
            "SELECT c.* FROM hrms_hr_case_links l
             INNER JOIN hrms_hr_cases c ON c.id=l.case_id AND c.brand_id=l.brand_id
             WHERE l.brand_id=? AND l.linked_entity_type='request'
               AND l.linked_entity_id=? AND l.link_role='from_resignation_request'
               AND c.status<>'cancelled'
             ORDER BY c.id DESC LIMIT 1",
            array($brandId, $requestId)
        );
        if (empty($case['id'])) {
            return array();
        }

        $existing = $this->fetchOne(
            "SELECT id FROM hrms_hr_case_links
             WHERE brand_id=? AND case_id=? AND linked_entity_type='exit_case'
               AND linked_entity_id=? AND link_role='from_exit' LIMIT 1",
            array($brandId, (int) $case['id'], $exitId)
        );
        if (empty($existing['id'])) {
            $this->linkRequest($brandId, (int) $case['id'], $actorUserId, array(
                'linked_entity_type' => 'exit_case',
                'linked_entity_id' => $exitId,
                'link_role' => 'from_exit',
                'notes' => 'Linked when the originating resignation Request entered Exit Management.',
            ));
            $this->recordExitErTrace($brandId, $exitId, $case, $actorUserId, 0);
        }
        return $case;
    }

    private function recordExitErTrace($brandId, int $exitId, array $case, int $actorUserId, int $replacesCancelledCaseId = 0): void
    {
        $exit = $this->fetchOne('SELECT user_id FROM hrms_exit_records WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $exitId));
        $this->insertRow('hrms_exit_case_events', array(
            'brand_id' => $brandId,
            'exit_record_id' => $exitId,
            'employee_id' => (int) ($exit['user_id'] ?? 0) > 0 ? (int) $exit['user_id'] : null,
            'event_key' => 'exit.employee_relations.linked',
            'title' => 'Employee Relations case opened',
            'description' => 'A separate Employee Relations case was opened for confidential follow-up. The Exit continues independently.',
            'actor_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'actor_role' => 'hr',
            'visibility' => 'internal',
            'metadata_json' => json_encode(array(
                'hr_case_id' => (int) ($case['id'] ?? 0),
                'hr_case_number' => (string) ($case['case_number'] ?? ''),
                'replaces_cancelled_case_id' => $replacesCancelledCaseId,
            ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'source_module' => 'employee_relations',
            'source_reference' => (string) ($case['case_number'] ?? ''),
            'created_at' => $this->now(),
        ));
    }

    private function assertTypeAllows($brandId, string $typeKey, string $kind): void
    {
        if ($typeKey === '') {
            return;
        }
        $type = $this->fetchOne(
            'SELECT allows_pip_referral, allows_exit_referral FROM hrms_hr_case_types
             WHERE (brand_id=? OR brand_id=0) AND type_key=? AND status=\'active\'
             ORDER BY brand_id DESC LIMIT 1',
            array($brandId, $typeKey)
        );
        if (empty($type)) {
            return;
        }
        if ($kind === 'pip' && empty($type['allows_pip_referral'])) {
            throw new \LogicException('This case type does not allow PIP referral.');
        }
        if ($kind === 'exit' && empty($type['allows_exit_referral'])) {
            throw new \LogicException('This case type does not allow Exit referral.');
        }
    }

    private function pickExitType($value): string
    {
        $value = strtolower(trim((string) $value));
        if ($value === 'dismissal' || $value === 'end_of_contract') {
            $value = $value === 'end_of_contract' ? 'contract_completion' : 'termination';
        }
        $allowed = array(
            'termination', 'absconding', 'redundancy', 'mutual_separation',
            'resignation', 'management_separation', 'contract_completion',
        );
        return in_array($value, $allowed, true) ? $value : 'termination';
    }

    private function requireCase($brandId, int $caseId): array
    {
        $case = $this->fetchOne(
            'SELECT * FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }
        return $case;
    }
}