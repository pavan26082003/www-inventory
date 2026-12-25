<?php

namespace App\Services\HRMS\HrCases;

use App\Models\HRMS\HRMSBaseModel;
use App\Models\HRMS\HrCases\HrCaseModel;

/** Investigation artifacts: evidence, statements, findings, contact attempts. PHP 7.4 compatible. */
class HrCaseInvestigationService extends HRMSBaseModel
{
    public function addEvidence($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $this->requireOpenCase($brandId, $caseId);
        $title = trim((string) ($payload['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Evidence title is required.');
        }

        $relatedParticipantId = !empty($payload['related_participant_id']) ? (int) $payload['related_participant_id'] : 0;
        if ($relatedParticipantId > 0) {
            $this->requireCaseParticipant($brandId, $caseId, $relatedParticipantId);
        }

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'evidence_type' => $this->pick($payload['evidence_type'] ?? 'document', array('document', 'note', 'email', 'screenshot', 'audio', 'video', 'other'), 'document'),
            'title' => $title,
            'description' => $this->nullIfEmpty($payload['description'] ?? ''),
            'source_label' => $this->nullIfEmpty($payload['source_label'] ?? ''),
            'reference_code' => $this->nullIfEmpty($payload['reference_code'] ?? ''),
            'document_id' => !empty($payload['document_id']) ? (int) $payload['document_id'] : null,
            'content_hash' => $this->nullIfEmpty($payload['content_hash'] ?? ''),
            'related_participant_id' => $relatedParticipantId > 0 ? $relatedParticipantId : null,
            'confidentiality' => $this->pick($payload['confidentiality'] ?? 'restricted', array('standard', 'restricted', 'highly_confidential'), 'restricted'),
            'uploaded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'status' => 'active',
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $id = $this->insertRow('hrms_hr_case_evidence', $row);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to add evidence.');
        }
        $row['id'] = $id;

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.evidence.added',
            'Evidence added',
            $actorUserId,
            array(
                'description' => $title,
                'actor_role' => (string) ($payload['actor_role'] ?? 'investigator'),
                'metadata' => array('evidence_id' => $id, 'evidence_type' => $row['evidence_type']),
            )
        );

        return $row;
    }

    public function requestStatement($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireOpenCase($brandId, $caseId);
        $caseStatus = (string) ($case['status'] ?? '');
        if (!in_array($caseStatus, array('investigation', 'awaiting_response'), true)) {
            throw new \LogicException('Start the investigation before requesting participant statements.');
        }

        $participantId = (int) ($payload['participant_id'] ?? 0);
        $participantUserId = (int) ($payload['participant_user_id'] ?? 0);
        $participant = $this->resolveStatementParticipant($brandId, $caseId, $participantId, $participantUserId);
        $participantId = (int) ($participant['id'] ?? 0);
        $participantUserId = (int) ($participant['user_id'] ?? 0);
        $statementType = $this->statementTypeForParticipantRole((string) ($participant['participant_role'] ?? ''));
        $dueAt = $this->nullIfEmpty($payload['due_at'] ?? '');

        $existing = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_statements
             WHERE brand_id=? AND case_id=? AND participant_id=? AND status IN ('requested','draft')
             ORDER BY id DESC LIMIT 1",
            array($brandId, $caseId, $participantId)
        );
        if (!empty($existing['id'])) {
            if (!empty($payload['mark_awaiting_response']) && $caseStatus === 'investigation') {
                try {
                    (new HrCaseStateMachineService())->transition(
                        $brandId,
                        $caseId,
                        $actorUserId,
                        'awaiting_response',
                        'Waiting for a requested participant statement.',
                        array(
                            'actor_role' => 'investigator',
                            'metadata' => array('statement_id' => (int) $existing['id'], 'participant_id' => $participantId),
                        )
                    );
                } catch (\Throwable $e) {
                    // Keep the existing request idempotent if the case moved concurrently.
                }
            }
            return $this->statementMetadata($existing);
        }

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'statement_type' => $statementType,
            'participant_user_id' => $participantUserId > 0 ? $participantUserId : null,
            'participant_id' => $participantId > 0 ? $participantId : null,
            'status' => 'requested',
            'requested_at' => $this->now(),
            'due_at' => $dueAt,
            'interviewer_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'summary' => $this->nullIfEmpty($payload['summary'] ?? ''),
            'confidentiality' => $this->pick($payload['confidentiality'] ?? 'restricted', array('standard', 'restricted', 'highly_confidential'), 'restricted'),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $id = $this->insertRow('hrms_hr_case_statements', $row);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to request statement.');
        }
        $row['id'] = $id;

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.statement.requested',
            'Statement requested',
            $actorUserId,
            array(
                'actor_role' => 'investigator',
                'metadata' => array(
                    'statement_id' => $id,
                    'statement_type' => $statementType,
                    'participant_role' => (string) ($participant['participant_role'] ?? ''),
                    'participant_user_id' => $participantUserId,
                ),
            )
        );

        if ($participantUserId > 0) {
            try {
                (new HrCaseNotificationService())->queueEvent(
                    $brandId,
                    $caseId,
                    'statement_requested',
                    array(array('user_id' => $participantUserId)),
                    array('actor_user_id' => $actorUserId)
                );
            } catch (\Throwable $e) {
                // best-effort
            }
        }

        if (!empty($payload['mark_awaiting_response']) && $caseStatus === 'investigation') {
            try {
                (new HrCaseStateMachineService())->transition(
                    $brandId,
                    $caseId,
                    $actorUserId,
                    'awaiting_response',
                    'Waiting for a requested participant statement.',
                    array(
                        'actor_role' => 'investigator',
                        'metadata' => array('statement_id' => $id, 'participant_id' => $participantId),
                    )
                );
            } catch (\Throwable $e) {
                // The statement request remains authoritative even if the convenience
                // state transition cannot be applied because another actor moved the case.
            }
        }

        return $this->statementMetadata($row);
    }

    public function submitStatement($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $this->requireOpenCase($brandId, $caseId);
        $statementId = (int) ($payload['statement_id'] ?? $payload['id'] ?? 0);
        if ($statementId <= 0) {
            throw new \InvalidArgumentException('Statement id is required.');
        }
        $stmt = $this->fetchOne(
            'SELECT * FROM hrms_hr_case_statements WHERE brand_id=? AND case_id=? AND id=? LIMIT 1',
            array($brandId, $caseId, $statementId)
        );
        if (empty($stmt)) {
            throw new \InvalidArgumentException('Statement was not found.');
        }
        if (!in_array((string) ($stmt['status'] ?? ''), array('requested', 'draft'), true)) {
            throw new \LogicException('This statement can no longer be submitted.');
        }
        $participantUserId = (int) ($stmt['participant_user_id'] ?? 0);
        if ($actorUserId <= 0 || $participantUserId <= 0 || $actorUserId !== $participantUserId) {
            throw new \LogicException('You can submit only a statement that was requested from you.');
        }

        $body = trim((string) ($payload['body_text'] ?? ''));
        if ($body === '') {
            throw new \InvalidArgumentException('Statement body is required.');
        }

        $updates = array(
            'status' => 'submitted',
            'body_text' => $body,
            'summary' => $this->nullIfEmpty($payload['summary'] ?? ($stmt['summary'] ?? '')),
            'submitted_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        if (!$this->updateRows('hrms_hr_case_statements', $updates, array('id' => $statementId, 'brand_id' => $brandId, 'case_id' => $caseId))) {
            throw new \RuntimeException('Unable to submit statement.');
        }

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.statement.submitted',
            'Statement submitted',
            $actorUserId,
            array(
                'actor_role' => 'participant',
                'metadata' => array('statement_id' => $statementId),
                'visibility' => 'restricted',
            )
        );

        $case = $this->fetchOne(
            'SELECT status FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if ((string) ($case['status'] ?? '') === 'awaiting_response') {
            $pending = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM hrms_hr_case_statements
                 WHERE brand_id=? AND case_id=? AND status IN ('requested','draft')",
                array($brandId, $caseId)
            );
            if ((int) ($pending['total'] ?? 0) === 0) {
                try {
                    (new HrCaseStateMachineService())->transition(
                        $brandId,
                        $caseId,
                        $actorUserId,
                        'investigation',
                        'All currently requested participant statements have been received.',
                        array('actor_role' => 'participant', 'metadata' => array('statement_id' => $statementId))
                    );
                } catch (\Throwable $e) {
                    // Statement submission must not fail if another actor changed the case state.
                }
            }
        }

        $merged = array_merge($stmt, $updates);
        return $this->statementMetadata($merged);
    }

    /**
     * Record a participant statement or response directly by HR.
     *
     * Simplified ER rule: participant self-service is optional. The authorised HR
     * owner can document what was said, a refusal, no response, or that a statement
     * was not required. None of these outcomes requires the participant to log in.
     */
    public function recordStatementByHr($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireOpenCase($brandId, $caseId);
        $caseStatus = (string) ($case['status'] ?? '');
        if (!in_array($caseStatus, array('investigation', 'awaiting_response', 'decision_pending'), true)) {
            throw new \LogicException('Statements can be recorded only during HR Review or before the HR decision is confirmed.');
        }

        $statementId = (int) ($payload['statement_id'] ?? $payload['id'] ?? 0);
        $existing = array();
        if ($statementId > 0) {
            $existing = $this->fetchOne(
                'SELECT * FROM hrms_hr_case_statements WHERE brand_id=? AND case_id=? AND id=? LIMIT 1',
                array($brandId, $caseId, $statementId)
            );
            if (empty($existing)) {
                throw new \InvalidArgumentException('Statement was not found.');
            }
            $existingCapture = $this->statementCaptureMetadata($brandId, $caseId, $statementId);
            if (empty($existingCapture['recorded_on_behalf'])) {
                throw new \LogicException('Only a statement recorded by HR can be edited here. Participant-submitted statements remain immutable.');
            }
        }

        $participantId = (int) ($payload['participant_id'] ?? ($existing['participant_id'] ?? 0));
        $participantUserId = (int) ($payload['participant_user_id'] ?? ($existing['participant_user_id'] ?? 0));
        if ($statementId > 0) {
            if ($participantId !== (int) ($existing['participant_id'] ?? 0)
                || $participantUserId !== (int) ($existing['participant_user_id'] ?? 0)) {
                throw new \LogicException('The participant on an existing statement cannot be changed. Add a separate statement instead.');
            }
        }
        if ($statementId <= 0 && $participantId <= 0 && $participantUserId <= 0) {
            $manualName = trim((string) ($payload['manual_person_name'] ?? ''));
            if ($manualName === '') {
                throw new \InvalidArgumentException('Choose a case participant or enter a person name.');
            }
            $manualRole = strtolower(trim((string) ($payload['manual_participant_role'] ?? 'other')));
            if ($manualRole === 'complainant') {
                $manualRole = 'reporter';
            }
            if (!in_array($manualRole, array('subject', 'reporter', 'witness', 'manager', 'affected', 'other'), true)) {
                throw new \InvalidArgumentException('Statement participant role is invalid.');
            }
            $participant = (new HrCaseModel())->addParticipant(
                $brandId,
                $caseId,
                $actorUserId,
                array(
                    'display_name' => $manualName,
                    'participant_role' => $manualRole,
                    'notes' => 'Manual participant recorded with an HR-authored statement.',
                )
            );
        } else {
            $participant = $this->resolveStatementParticipant($brandId, $caseId, $participantId, $participantUserId);
        }
        $participantId = (int) ($participant['id'] ?? 0);
        $participantUserId = (int) ($participant['user_id'] ?? 0);
        $statementType = $this->statementTypeForParticipantRole((string) ($participant['participant_role'] ?? ''));

        $outcome = strtolower(trim((string) ($payload['statement_outcome'] ?? 'recorded')));
        $allowedOutcomes = array('recorded', 'confirmed', 'declined', 'no_response', 'not_required');
        if (!in_array($outcome, $allowedOutcomes, true)) {
            throw new \InvalidArgumentException('Statement outcome is invalid.');
        }

        $body = trim((string) ($payload['body_text'] ?? ''));
        if (in_array($outcome, array('recorded', 'confirmed'), true) && $body === '') {
            throw new \InvalidArgumentException('Statement text is required when HR records or confirms a statement.');
        }

        $captureMethod = strtolower(trim((string) ($payload['capture_method'] ?? 'in_person')));
        $captureMethod = $this->pick(
            $captureMethod,
            array('in_person', 'phone', 'email', 'message', 'written', 'meeting_note', 'video_call', 'other'),
            'in_person'
        );
        $status = in_array($outcome, array('recorded', 'confirmed'), true) ? 'recorded' : $outcome;
        $summary = trim((string) ($payload['summary'] ?? ''));

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'statement_type' => $statementType,
            'participant_user_id' => $participantUserId > 0 ? $participantUserId : null,
            'participant_id' => $participantId > 0 ? $participantId : null,
            'status' => $status,
            'requested_at' => null,
            'due_at' => null,
            'submitted_at' => $this->now(),
            'interviewer_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'summary' => $this->nullIfEmpty($summary),
            'body_text' => $this->nullIfEmpty($body),
            'confidentiality' => $this->pick(
                $payload['confidentiality'] ?? 'restricted',
                array('standard', 'restricted', 'highly_confidential'),
                'restricted'
            ),
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $eventKey = 'hr_case.statement.recorded_by_hr';
        $eventTitle = 'Statement outcome recorded by HR';
        if ($statementId > 0) {
            unset($row['brand_id'], $row['case_id'], $row['created_at']);
            if (!$this->updateRows(
                'hrms_hr_case_statements',
                $row,
                array('id' => $statementId, 'brand_id' => $brandId, 'case_id' => $caseId)
            )) {
                throw new \RuntimeException('Unable to update statement.');
            }
            $id = $statementId;
            $eventKey = 'hr_case.statement.updated_by_hr';
            $eventTitle = 'Statement outcome updated by HR';
            $row = array_merge($existing, $row);
        } else {
            $id = $this->insertRow('hrms_hr_case_statements', $row);
            if ($id <= 0) {
                throw new \RuntimeException('Unable to record statement.');
            }
        }
        $row['id'] = $id;
        $row['participant_name'] = $this->participantDisplayLabel($participant);
        $row['participant_role'] = (string) ($participant['participant_role'] ?? '');

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            $eventKey,
            $eventTitle,
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'visibility' => 'restricted',
                'before' => $statementId > 0 ? array(
                    'status' => (string) ($existing['status'] ?? ''),
                    'summary' => $existing['summary'] ?? null,
                    'confidentiality' => (string) ($existing['confidentiality'] ?? 'restricted'),
                ) : array(),
                'after' => array(
                    'status' => $status,
                    'summary' => $row['summary'] ?? null,
                    'confidentiality' => (string) ($row['confidentiality'] ?? 'restricted'),
                ),
                'metadata' => array(
                    'statement_id' => $id,
                    'participant_id' => $participantId,
                    'participant_user_id' => $participantUserId,
                    'participant_role' => (string) ($participant['participant_role'] ?? ''),
                    'statement_outcome' => $outcome,
                    'capture_method' => $captureMethod,
                    'recorded_on_behalf' => 1,
                    'single_owner_flow' => 1,
                ),
            )
        );

        // A participant response is never a mandatory workflow gate in the
        // simplified model. If this case was parked in the legacy waiting state,
        // return it to HR Review immediately so HR can continue.
        if ($caseStatus === 'awaiting_response') {
            try {
                (new HrCaseStateMachineService())->transition(
                    $brandId,
                    $caseId,
                    $actorUserId,
                    'investigation',
                    'HR recorded the participant response outcome; review can continue.',
                    array(
                        'actor_role' => 'hr',
                        'metadata' => array('statement_id' => $id, 'single_owner_flow' => 1),
                    )
                );
            } catch (\Throwable $e) {
                // The statement remains authoritative if the case moved concurrently.
            }
        }

        return $this->statementMetadata($row, $this->statementCaptureMetadata($brandId, $caseId, $id));
    }

    public function getStatementDetail(
        $brandId,
        int $caseId,
        int $statementId,
        int $viewerUserId,
        bool $canReadInvestigation
    ): array {
        if ($statementId <= 0) {
            throw new \InvalidArgumentException('Statement id is required.');
        }
        $stmt = $this->fetchOne(
            "SELECT s.*, COALESCE(NULLIF(p.display_name,''), u.display_name) AS participant_name,
                    p.participant_role AS participant_role,
                    u.employee_code AS participant_employee_code
             FROM hrms_hr_case_statements s
             LEFT JOIN hrms_hr_case_participants p
               ON p.id=s.participant_id AND p.brand_id=s.brand_id AND p.case_id=s.case_id
             LEFT JOIN hrms_users u
               ON u.id=s.participant_user_id AND u.brand_id=s.brand_id
             WHERE s.brand_id=? AND s.case_id=? AND s.id=? LIMIT 1",
            array($brandId, $caseId, $statementId)
        );
        if (empty($stmt)) {
            throw new \InvalidArgumentException('Statement was not found.');
        }
        if (!$canReadInvestigation) {
            if ($viewerUserId <= 0 || (int) ($stmt['participant_user_id'] ?? 0) !== $viewerUserId) {
                throw new \InvalidArgumentException('Statement was not found.');
            }
        }

        $detail = $this->statementMetadata(
            $stmt,
            $this->statementCaptureMetadata($brandId, $caseId, $statementId)
        );
        $detail['body_text'] = (string) ($stmt['body_text'] ?? '');
        return $detail;
    }

    public function recordFinding($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireOpenCase($brandId, $caseId);
        $status = (string) ($case['status'] ?? '');
        if (!in_array($status, array('investigation', 'awaiting_response', 'decision_pending'), true)) {
            throw new \LogicException('Findings can be recorded only after the investigation has started.');
        }

        $code = HrCaseVocabularyService::normalizeFindingCode($payload['finding_code'] ?? '');
        $summary = trim((string) ($payload['finding_summary'] ?? ''));
        if ($code === '' || $summary === '') {
            throw new \InvalidArgumentException('Finding code and summary are required.');
        }

        $basis = $this->investigationMaterialSummary($brandId, $caseId);
        $materialCount = (int) ($basis['total'] ?? 0);
        $noAdditionalMaterialRequired = !empty($payload['no_additional_material_required']);
        $basisReason = trim((string) ($payload['basis_reason'] ?? ''));
        if ($materialCount <= 0) {
            if (!$noAdditionalMaterialRequired || $basisReason === '') {
                throw new \LogicException('Record a submitted statement, evidence reference, or contact attempt before recording a finding, or explicitly explain why no additional investigation material is required.');
            }
            (new HrCaseAuditService())->record(
                $brandId,
                $caseId,
                'hr_case.investigation.no_additional_material_required',
                'Investigation basis confirmed',
                $actorUserId,
                array(
                    'description' => $basisReason,
                    'actor_role' => 'investigator',
                    'visibility' => 'restricted',
                    'metadata' => array('finding_code' => $code),
                )
            );
        }

        $this->executeStatement(
            'UPDATE hrms_hr_case_findings SET is_current = 0 WHERE brand_id = ? AND case_id = ? AND is_current = 1',
            array($brandId, $caseId)
        );

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'finding_code' => $code,
            'finding_summary' => $summary,
            'details' => $this->nullIfEmpty($payload['details'] ?? ''),
            'recorded_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'is_current' => 1,
            'created_at' => $this->now(),
        );
        $id = $this->insertRow('hrms_hr_case_findings', $row);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to record finding.');
        }
        $row['id'] = $id;

        $this->updateRows(
            'hrms_hr_cases',
            array('finding_code' => $code, 'updated_at' => $this->now(), 'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null),
            array('brand_id' => $brandId, 'id' => $caseId)
        );

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.finding.recorded',
            'Finding recorded',
            $actorUserId,
            array(
                'actor_role' => 'hr',
                'metadata' => array(
                    'finding_id' => $id,
                    'finding_code' => $code,
                    'submitted_statements' => (int) ($basis['submitted_statements'] ?? 0),
                    'evidence_items' => (int) ($basis['evidence_items'] ?? 0),
                    'contact_attempts' => (int) ($basis['contact_attempts'] ?? 0),
                    'no_additional_material_required' => $materialCount <= 0 ? 1 : 0,
                    'single_owner_flow' => 1,
                ),
                'visibility' => 'restricted',
            )
        );

        // Recording the finding finishes the normal HR Review step and makes
        // the case ready for the same HR owner to confirm the decision.
        if (in_array($status, array('investigation', 'awaiting_response'), true)) {
            try {
                (new HrCaseStateMachineService())->transition(
                    $brandId,
                    $caseId,
                    $actorUserId,
                    'decision_pending',
                    'HR finding recorded; case ready for decision.',
                    array(
                        'actor_role' => 'hr',
                        'metadata' => array('finding_id' => $id, 'single_owner_flow' => 1),
                    )
                );
            } catch (\Throwable $e) {
                // Finding remains authoritative if the case moved concurrently.
            }
        }

        return $row;
    }

    public function addContactAttempt($brandId, int $caseId, int $actorUserId, array $payload): array
    {
        $case = $this->requireOpenCase($brandId, $caseId);
        if (!in_array((string) ($case['status'] ?? ''), array('investigation', 'awaiting_response'), true)) {
            throw new \LogicException('Start the investigation before recording contact attempts.');
        }
        $method = $this->pick(
            $payload['method'] ?? 'phone',
            array('phone', 'email', 'in_person', 'message', 'other'),
            'phone'
        );
        $attemptedAt = trim((string) ($payload['attempted_at'] ?? $this->now()));
        if ($attemptedAt === '') {
            $attemptedAt = $this->now();
        }

        $recipientParticipantId = (int) ($payload['recipient_participant_id'] ?? 0);
        $recipientLabel = trim((string) ($payload['recipient_label'] ?? ''));
        if ($recipientParticipantId > 0) {
            $participant = $this->requireCaseParticipant($brandId, $caseId, $recipientParticipantId);
            $recipientLabel = $this->participantDisplayLabel($participant);
        }
        if ($recipientLabel === '') {
            throw new \InvalidArgumentException('Choose a case participant or enter an external recipient.');
        }

        $evidenceId = !empty($payload['evidence_id']) ? (int) $payload['evidence_id'] : 0;
        if ($evidenceId > 0) {
            $this->requireCaseEvidence($brandId, $caseId, $evidenceId);
        }

        $row = array(
            'brand_id' => $brandId,
            'case_id' => $caseId,
            'attempted_at' => $attemptedAt,
            'method' => $method,
            'recipient_label' => $recipientLabel,
            'result_code' => $this->pick(
                $payload['result_code'] ?? 'no_response',
                array('reached', 'no_response', 'refused', 'left_message', 'wrong_contact', 'other'),
                'no_response'
            ),
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'evidence_id' => $evidenceId > 0 ? $evidenceId : null,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        );
        $id = $this->insertRow('hrms_hr_case_contact_attempts', $row);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to record contact attempt.');
        }
        $row['id'] = $id;

        (new HrCaseAuditService())->record(
            $brandId,
            $caseId,
            'hr_case.contact_attempt.recorded',
            'Contact attempt recorded',
            $actorUserId,
            array(
                'actor_role' => 'investigator',
                'metadata' => array(
                    'contact_attempt_id' => $id,
                    'method' => $method,
                    'result_code' => $row['result_code'],
                    'recipient_participant_id' => $recipientParticipantId > 0 ? $recipientParticipantId : null,
                    'recipient_label' => $recipientLabel,
                ),
            )
        );

        return $row;
    }

    public function statementMetadata(array $row, array $capture = array()): array
    {
        $status = (string) ($row['status'] ?? '');
        $outcome = (string) ($capture['statement_outcome'] ?? $status);
        $recordedOnBehalf = !empty($capture['recorded_on_behalf']);
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
            'case_id' => (int) ($row['case_id'] ?? 0),
            'statement_type' => (string) ($row['statement_type'] ?? ''),
            'participant_user_id' => isset($row['participant_user_id']) ? (int) $row['participant_user_id'] : null,
            'participant_id' => isset($row['participant_id']) ? (int) $row['participant_id'] : null,
            'participant_name' => $row['participant_name'] ?? null,
            'participant_employee_code' => $row['participant_employee_code'] ?? null,
            'participant_role' => (string) ($row['participant_role'] ?? ''),
            'status' => $status,
            'statement_outcome' => $outcome,
            'confirmation_state' => $outcome === 'confirmed' ? 'confirmed' : $outcome,
            'capture_method' => (string) ($capture['capture_method'] ?? ($status === 'submitted' ? 'self_service' : '')),
            'recorded_on_behalf' => $recordedOnBehalf ? 1 : 0,
            'recorded_by_user_id' => isset($capture['recorded_by_user_id']) ? (int) $capture['recorded_by_user_id'] : null,
            'recorded_by_name' => $capture['recorded_by_name'] ?? null,
            'recorded_by_employee_code' => $capture['recorded_by_employee_code'] ?? null,
            'recorded_at' => $capture['recorded_at'] ?? ($row['submitted_at'] ?? null),
            'source_label' => (string) ($capture['source_label'] ?? ($recordedOnBehalf ? 'Recorded by HR on behalf of participant' : 'Participant workflow')),
            'editable' => !empty($capture['editable']) ? 1 : 0,
            'requested_at' => $row['requested_at'] ?? null,
            'due_at' => $row['due_at'] ?? null,
            'submitted_at' => $row['submitted_at'] ?? null,
            'interviewer_user_id' => isset($row['interviewer_user_id']) ? (int) $row['interviewer_user_id'] : null,
            'summary' => $row['summary'] ?? null,
            'has_body' => trim((string) ($row['body_text'] ?? '')) !== '',
            'confidentiality' => (string) ($row['confidentiality'] ?? 'restricted'),
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        );
    }

    /**
     * Read the latest provenance for one statement from the append-only event ledger.
     * No statement body is copied into event metadata.
     */
    public function statementCaptureMetadata($brandId, int $caseId, int $statementId): array
    {
        if ($statementId <= 0) {
            return array();
        }
        $map = $this->statementCaptureMetadataMap($brandId, $caseId);
        return $map[$statementId] ?? array();
    }

    /** @return array<int,array<string,mixed>> */
    public function statementCaptureMetadataMap($brandId, int $caseId): array
    {
        $events = $this->fetchAll(
            "SELECT e.event_key,e.metadata_json,e.actor_user_id,e.created_at,
                    u.display_name AS actor_display_name,u.employee_code AS actor_employee_code
             FROM hrms_hr_case_events e
             LEFT JOIN hrms_users u ON u.id=e.actor_user_id AND u.brand_id=e.brand_id
             WHERE e.brand_id=? AND e.case_id=?
               AND e.event_key IN ('hr_case.statement.recorded_by_hr','hr_case.statement.updated_by_hr','hr_case.statement.submitted','hr_case.statement.requested')
             ORDER BY e.id DESC",
            array($brandId, $caseId)
        );
        $map = array();
        foreach ($events as $event) {
            $metadata = json_decode((string) ($event['metadata_json'] ?? ''), true);
            $statementId = is_array($metadata) ? (int) ($metadata['statement_id'] ?? 0) : 0;
            if ($statementId <= 0 || isset($map[$statementId])) {
                continue;
            }
            $eventKey = (string) ($event['event_key'] ?? '');
            $isHrRecord = in_array(
                $eventKey,
                array('hr_case.statement.recorded_by_hr', 'hr_case.statement.updated_by_hr'),
                true
            );
            $map[$statementId] = array(
                'statement_outcome' => (string) ($metadata['statement_outcome'] ?? ($eventKey === 'hr_case.statement.submitted' ? 'submitted' : 'requested')),
                'capture_method' => (string) ($metadata['capture_method'] ?? ($eventKey === 'hr_case.statement.submitted' ? 'self_service' : '')),
                'recorded_on_behalf' => $isHrRecord ? 1 : 0,
                'recorded_by_user_id' => isset($event['actor_user_id']) ? (int) $event['actor_user_id'] : null,
                'recorded_by_name' => $event['actor_display_name'] ?? null,
                'recorded_by_employee_code' => $event['actor_employee_code'] ?? null,
                'recorded_at' => $event['created_at'] ?? null,
                'source_label' => $isHrRecord ? 'Recorded by HR on behalf of participant' : ($eventKey === 'hr_case.statement.submitted' ? 'Submitted by participant' : 'Requested by HR'),
                'editable' => $isHrRecord ? 1 : 0,
            );
        }
        return $map;
    }

    private function resolveStatementParticipant(
        $brandId,
        int $caseId,
        int $participantId,
        int $participantUserId
    ): array {
        if ($participantId <= 0 && $participantUserId <= 0) {
            throw new \InvalidArgumentException('Choose a participant from this HR Case.');
        }

        if ($participantId > 0) {
            $participant = $this->requireCaseParticipant($brandId, $caseId, $participantId);
            if ($participantUserId > 0 && (int) ($participant['user_id'] ?? 0) !== $participantUserId) {
                throw new \LogicException('Statement participant does not match this HR Case participant.');
            }
            return $participant;
        }

        $participant = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_participants
             WHERE brand_id=? AND case_id=? AND user_id=? AND status='active'
             ORDER BY is_primary DESC, id ASC LIMIT 1",
            array($brandId, $caseId, $participantUserId)
        );
        if (empty($participant)) {
            throw new \InvalidArgumentException('Choose an active participant from this HR Case.');
        }
        return $participant;
    }

    private function statementTypeForParticipantRole(string $role): string
    {
        $role = trim($role);
        $map = array(
            'affected' => 'affected',
            'subject' => 'subject',
            'witness' => 'witness',
            'manager' => 'manager',
            'reporter' => 'reporter',
            'other' => 'other',
        );
        if (!isset($map[$role])) {
            throw new \LogicException('This participant role cannot receive an investigation statement request.');
        }
        return $map[$role];
    }

    private function participantDisplayLabel(array $participant): string
    {
        $name = trim((string) ($participant['display_name'] ?? ''));
        $userId = (int) ($participant['user_id'] ?? 0);
        if ($name === '' && $userId > 0) {
            $user = $this->fetchOne(
                'SELECT display_name, employee_code FROM hrms_users WHERE brand_id=? AND id=? LIMIT 1',
                array(\App\Services\HRMS\FactorOrganizationKey::id($participant['brand_id'] ?? ''), $userId)
            );
            $name = trim((string) ($user['display_name'] ?? ''));
            $code = trim((string) ($user['employee_code'] ?? ''));
            if ($name !== '' && $code !== '') {
                return $name . ' · ' . $code;
            }
        }
        if ($name !== '') {
            return $name;
        }
        return 'Case participant #' . (int) ($participant['id'] ?? 0);
    }

    private function investigationMaterialSummary($brandId, int $caseId): array
    {
        $statements = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_case_statements
             WHERE brand_id=? AND case_id=? AND status IN ('submitted','recorded','declined','no_response','not_required')",
            array($brandId, $caseId)
        );
        $evidence = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_hr_case_evidence
             WHERE brand_id=? AND case_id=? AND status='active'",
            array($brandId, $caseId)
        );
        $contacts = $this->fetchOne(
            'SELECT COUNT(*) AS total FROM hrms_hr_case_contact_attempts WHERE brand_id=? AND case_id=?',
            array($brandId, $caseId)
        );
        $submittedStatements = (int) ($statements['total'] ?? 0);
        $evidenceItems = (int) ($evidence['total'] ?? 0);
        $contactAttempts = (int) ($contacts['total'] ?? 0);
        return array(
            'submitted_statements' => $submittedStatements,
            'evidence_items' => $evidenceItems,
            'contact_attempts' => $contactAttempts,
            'total' => $submittedStatements + $evidenceItems + $contactAttempts,
        );
    }

    private function requireCaseParticipant($brandId, int $caseId, int $participantId): array
    {
        $participant = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_participants
             WHERE brand_id=? AND case_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $caseId, $participantId)
        );
        if (empty($participant)) {
            throw new \InvalidArgumentException('HR Case participant was not found.');
        }
        return $participant;
    }

    private function requireCaseEvidence($brandId, int $caseId, int $evidenceId): array
    {
        $evidence = $this->fetchOne(
            "SELECT * FROM hrms_hr_case_evidence
             WHERE brand_id=? AND case_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $caseId, $evidenceId)
        );
        if (empty($evidence)) {
            throw new \InvalidArgumentException('Evidence reference was not found in this HR Case.');
        }
        return $evidence;
    }

    private function requireOpenCase($brandId, int $caseId): array
    {
        $case = $this->fetchOne(
            'SELECT id, status FROM hrms_hr_cases WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $caseId)
        );
        if (empty($case)) {
            throw new \InvalidArgumentException('HR Case was not found.');
        }
        if (in_array((string) ($case['status'] ?? ''), array('closed', 'cancelled'), true)) {
            throw new \LogicException('Closed or cancelled cases cannot accept investigation updates.');
        }
        return $case;
    }

    private function pick($value, array $allowed, string $fallback): string
    {
        $value = trim((string) $value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }
}
