<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSOnboardingDocumentsModel;
use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

/** Central backend-enforced onboarding readiness evaluator. PHP 7.4 compatible. */
class RecruitmentReadinessService extends RecruitmentBaseModel
{
    public function evaluate($brandId, int $onboardingId): array
    {
        $record = $this->record($brandId, $onboardingId);
        if (empty($record)) {
            throw new \InvalidArgumentException('Onboarding case was not found for the current company.');
        }

        $rules = array();
        $schemaReady = $this->hasColumn('hrms_onboarding_records', 'handoff_id')
            && $this->hasColumn('hrms_onboarding_records', 'workforce_authority')
            && $this->hasColumn('hrms_recruitment_offers', 'workforce_authority')
            && $this->hasColumn('hrms_recruitment_offers', 'final_snapshot_hash');
        $rules[] = $this->rule(
            'schema',
            'Governed workflow schema',
            $schemaReady,
            'The reviewed Recruitment offer/onboarding migration is not applied.',
            'Check the four required offer/onboarding columns using docs/hrms/Recruitment/SCHEMA_PREFLIGHT_20261010.sql; apply the approved versioned migration for your database if any are missing. Never import the demo database dump.'
        );

        $offerAccepted = !empty($record['offer_id']) && (string) ($record['offer_status'] ?? '') === 'accepted';
        $rules[] = $this->rule(
            'accepted_offer',
            'Accepted final offer',
            $offerAccepted,
            'The onboarding case is not linked to an accepted active offer.',
            'Return to Selection & Offers and resolve the offer state.',
            (int) ($record['offer_id'] ?? 0)
        );

        $lineageOk = (int) ($record['candidate_id'] ?? 0) > 0
            && (int) ($record['application_id'] ?? 0) > 0
            && (int) ($record['offer_candidate_id'] ?? 0) === (int) ($record['candidate_id'] ?? 0)
            && (int) ($record['offer_application_id'] ?? 0) === (int) ($record['application_id'] ?? 0)
            && (int) ($record['application_candidate_id'] ?? 0) === (int) ($record['candidate_id'] ?? 0)
            && (int) ($record['application_job_id'] ?? 0) === (int) ($record['offer_job_id'] ?? 0);
        $rules[] = $this->rule(
            'lineage',
            'Candidate/application/offer lineage',
            $lineageOk,
            'Candidate, application, job, or offer lineage is missing or mismatched.',
            'Resolve the Recruitment data exception; do not guess or rewrite lineage.'
        );

        $snapshotHash = trim((string) ($record['final_snapshot_hash'] ?? ''));
        $onboardingHash = trim((string) ($record['offer_snapshot_hash'] ?? ''));
        $snapshotOk = !$schemaReady || (preg_match('/^[a-f0-9]{64}$/', $snapshotHash)
            && hash_equals($snapshotHash, $onboardingHash));
        $rules[] = $this->rule(
            'offer_snapshot',
            'Immutable offer version',
            $snapshotOk,
            'The onboarding case does not match the accepted immutable offer version.',
            'Regenerate and resend through the governed offer workflow; do not edit finalized content.'
        );

        $candidateResponseHash = trim((string) ($record['candidate_response_snapshot_hash'] ?? ''));
        $candidateResponseOk = !$schemaReady || ($offerAccepted
            && preg_match('/^[a-f0-9]{64}$/', $candidateResponseHash)
            && hash_equals($snapshotHash, $candidateResponseHash));
        $rules[] = $this->rule(
            'candidate_response',
            'Candidate acknowledged exact offer version',
            $candidateResponseOk,
            'The accepted state is not backed by the secure candidate response for this immutable offer version.',
            'Ask the candidate to use the current secure offer link; do not manually substitute acceptance.'
        );

        $joiningDate = trim((string) ($record['joining_date'] ?? ''));
        $rules[] = $this->rule(
            'joining_date',
            'Approved joining date',
            $joiningDate !== '' && strtotime($joiningDate) !== false,
            'An approved joining date is missing.',
            'Set the joining date on the accepted Offer before Employee Master handoff.'
        );

        // Candidate identity/supporting documents are collected before the formal Offer.
        // Onboarding must reference that verified set instead of creating a second document checklist.
        $preOfferReady = false;
        $preOfferBlocker = 'Pre-offer document verification is not complete.';
        if ($this->tableExists('hrms_recruitment_pre_offer_cases') && $this->tableExists('hrms_recruitment_pre_offer_documents')) {
            $preOffer = $this->fetchOne(
                'SELECT * FROM hrms_recruitment_pre_offer_cases WHERE brand_id = ? AND application_id = ? LIMIT 1',
                array($brandId, (int) ($record['application_id'] ?? 0))
            );
            if (!empty($preOffer)) {
                $pending = $this->fetchOne(
                    "SELECT COUNT(*) total FROM hrms_recruitment_pre_offer_documents
                     WHERE brand_id = ? AND pre_offer_case_id = ? AND is_required = 1
                       AND COALESCE(status,'missing') NOT IN ('verified','not_applicable')",
                    array($brandId, (int) $preOffer['id'])
                );
                $pendingCount = (int) ($pending['total'] ?? 0);
                $preOfferReady = (string) ($preOffer['status'] ?? '') === 'verified' && $pendingCount === 0;
                if (!$preOfferReady) {
                    $preOfferBlocker = $pendingCount > 0
                        ? $pendingCount . ' required pre-offer document(s) are not verified.'
                        : 'The pre-offer verification case is not finalized.';
                }
            } else {
                // Backward compatibility for accepted historical Offers created before the
                // pre-offer workflow existed. New Phase 4 Offers cannot be sent without it.
                $preOfferReady = true;
                $preOfferBlocker = '';
            }
        }
        $rules[] = $this->rule(
            'pre_offer_documents',
            'Pre-offer documents verified',
            $preOfferReady,
            $preOfferBlocker,
            'Return to the candidate Pre-Offer Verification panel and complete document review.'
        );

        // Phase 5 deliberately removes generated acknowledgements, duplicate onboarding-document
        // rules, and asset-handover item records from conversion gates. HR can still upload final
        // joining / asset handover documents for recordkeeping, but those uploads are not generated
        // or independently acknowledged by HRMS.
        $factorUserId = (int) ($record['main_user_id'] ?? 0);
        $erpUserId = (int) ($record['erp_user_id'] ?? 0);
        $verifiedAt = trim((string) ($record['identity_verified_at'] ?? ''));
        $identityOk = $factorUserId > 0 && $erpUserId > 0
            && (!$this->hasColumn('hrms_onboarding_records', 'identity_verified_at') || $verifiedAt !== '');
        if ($identityOk) {
            try {
                $authoritativeIdentity = (new HRMSEmployeeModel())->verifyEfactorUser($brandId, array(
                    'factor_user_id' => $factorUserId,
                    'efactor_email' => (string) ($record['candidate_email'] ?? ''),
                    'efactor_mobile' => (string) ($record['candidate_mobile'] ?? ''),
                ), (int) ($record['converted_user_id'] ?? 0));
                $identityOk = !empty($authoritativeIdentity['found'])
                    && !empty($authoritativeIdentity['usable'])
                    && empty($authoritativeIdentity['duplicate']);
            } catch (\Throwable $e) {
                $identityOk = false;
            }
        }
        if ($identityOk) {
            $duplicate = $this->fetchOne(
                'SELECT id FROM hrms_users
                 WHERE factor_user_id = ? AND (brand_id <> ? OR id <> ?) LIMIT 1',
                array($factorUserId, $brandId, (int) ($record['converted_user_id'] ?? 0))
            );
            $identityOk = empty($duplicate);
        }
        $rules[] = array(
            'key' => 'identity',
            'label' => 'eFactor/ERP identity link',
            'state' => $identityOk ? 'pass' : 'optional',
            'blocker' => $identityOk ? '' : 'No verified eFactor/ERP identity is linked yet. The employee can be created provisionally without login access.',
            'recommended_action' => $identityOk ? '' : 'Verify and link the identity now when available, or complete it later from Employee Master.',
            'record_id' => null,
        );

        // Employee Master is the source of truth for Branch -> Department -> Designation
        // and for validating any selected Reporting Manager.
        // Older Recruitment records can carry a stale branch/department pairing even though the
        // same designation now resolves cleanly in the simplified Employee Master. Resolve the
        // placement against the current Employee Master hierarchy instead of re-applying the old
        // Recruitment-only strict join and creating a false conversion blocker.
        $authority = 'employee_master';
        $placement = $this->resolveEmployeeMasterPlacement($brandId, $record);
        $workforceOk = !empty($placement['ok']);
        $workforceRecordId = (int) ($placement['department_id'] ?? 0);
        $rules[] = $this->rule(
            'workforce_assignment',
            'Employee Master placement',
            $workforceOk,
            $workforceOk ? '' : 'A current active Branch, Department, Designation and valid Reporting Manager (when selected) could not be resolved for this candidate.',
            $workforceOk ? '' : 'Review the job/offer placement in Employee Master before creating the employee.',
            $workforceRecordId
        );

        $employeeId = (int) ($record['converted_user_id'] ?? ($record['user_id'] ?? 0));
        $rules[] = $this->rule(
            'not_converted',
            'No prior employee conversion',
            $employeeId <= 0,
            $employeeId > 0 ? 'Employee #' . $employeeId . ' is already linked to this onboarding case.' : '',
            $employeeId > 0 ? 'Open the existing employee; do not submit another conversion.' : '',
            $employeeId
        );

        $blockingException = trim((string) ($record['blocking_exception'] ?? ''));
        $rules[] = $this->rule(
            'exceptions',
            'No blocking exception',
            $blockingException === '',
            $blockingException,
            'Resolve and audit the blocking exception before conversion.'
        );

        $ready = true;
        $failed = 0;
        foreach ($rules as $rule) {
            if ((string) $rule['state'] === 'fail') {
                $ready = false;
                $failed++;
            }
        }
        $approvedAt = trim((string) ($record['readiness_approved_at'] ?? ''));
        $readinessApproved = $approvedAt !== '';

        return array(
            'onboarding_id' => $onboardingId,
            'workforce_authority' => $authority,
            'ready' => $ready,
            'readiness_approved' => $readinessApproved,
            // Readiness approval is retained for backward-compatible audit history, but it is
            // no longer a second manual gate. The simplified joining flow allows Employee creation
            // as soon as the mandatory system checks pass.
            'conversion_ready' => $ready,
            'failed_rule_count' => $failed,
            'rules' => $rules,
            'resolved_placement' => $placement,
            'record' => $record,
        );
    }

    public function record($brandId, int $onboardingId): array
    {
        $authoritySelect = $this->hasColumn('hrms_recruitment_offers', 'workforce_authority')
            && $this->hasColumn('hrms_onboarding_records', 'workforce_authority')
            ? 'COALESCE(n.workforce_authority,o.workforce_authority) workforce_authority'
            : "'legacy_headcount' workforce_authority";
        $managerSelect = $this->hasColumn('hrms_recruitment_offers', 'reporting_manager_user_id')
            ? 'o.reporting_manager_user_id'
            : 'NULL reporting_manager_user_id';
        return $this->fetchOne(
            "SELECT n.*,
                    o.offer_status, o.approval_status, o.candidate_id offer_candidate_id,
                    o.application_id offer_application_id, o.job_id offer_job_id,
                    o.offered_branch_id,o.offered_department_id,o.offered_designation_id,
                    {$managerSelect},
                    {$authoritySelect},
                    " . ($this->hasColumn('hrms_recruitment_offers', 'final_snapshot_hash') ? 'o.final_snapshot_hash,o.candidate_response_snapshot_hash' : 'NULL final_snapshot_hash,NULL candidate_response_snapshot_hash') . ",
                    a.candidate_id application_candidate_id, a.job_id application_job_id,
                    c.display_name candidate_name, c.first_name candidate_first_name,
                    c.last_name candidate_last_name, c.email candidate_email, c.mobile candidate_mobile,
                    j.job_title, j.employment_type offer_employment_type,
                    j.branch_id job_branch_id,j.department_id job_department_id,j.designation_id job_designation_id,
                    h.id canonical_handoff_id, h.status handoff_status,
                    hu.factor_user_id converted_factor_user_id, hu.factor_user_id converted_erp_user_id
             FROM hrms_onboarding_records n
             LEFT JOIN hrms_recruitment_offers o ON o.id = n.offer_id AND o.brand_id = n.brand_id
             LEFT JOIN hrms_recruitment_applications a ON a.id = n.application_id AND a.brand_id = n.brand_id
             LEFT JOIN hrms_recruitment_candidates c ON c.id = n.candidate_id AND c.brand_id = n.brand_id
             LEFT JOIN hrms_recruitment_jobs j ON j.id = o.job_id AND j.brand_id = n.brand_id
             LEFT JOIN hrms_recruitment_handoffs h ON h.offer_id = n.offer_id AND h.brand_id = n.brand_id
             LEFT JOIN hrms_users hu ON hu.id = COALESCE(n.converted_user_id,n.user_id) AND hu.brand_id = n.brand_id
             WHERE n.brand_id = ? AND n.id = ? LIMIT 1",
            array($brandId, $onboardingId)
        );
    }

    /**
     * Resolve the candidate placement against the CURRENT simplified Employee Master hierarchy.
     * A saved Joining correction is tried first, then the accepted Offer; the Recruitment Job
     * is a safe historical fallback.
     * Designation -> Department -> Branch relationships from Employee Master win over stale
     * duplicated ids carried on older Recruitment records.
     */
    public function resolveEmployeeMasterPlacement($brandId, array $record): array
    {
        $candidates = array(
            array(
                'source' => 'onboarding_override',
                'enabled' => array_key_exists('placement_updated_at', $record)
                    && trim((string) ($record['placement_updated_at'] ?? '')) !== '',
                'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($record['placement_branch_id'] ?? ''),
                'department_id' => (int) ($record['placement_department_id'] ?? 0),
                'designation_id' => (int) ($record['placement_designation_id'] ?? 0),
                'reporting_manager_user_id' => (int) ($record['placement_reporting_manager_id'] ?? 0),
            ),
            array(
                'source' => 'accepted_offer',
                'enabled' => true,
                'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($record['offered_branch_id'] ?? ''),
                'department_id' => (int) ($record['offered_department_id'] ?? 0),
                'designation_id' => (int) ($record['offered_designation_id'] ?? 0),
                'reporting_manager_user_id' => (int) ($record['reporting_manager_user_id'] ?? 0),
            ),
            array(
                'source' => 'recruitment_job',
                'enabled' => true,
                'branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($record['job_branch_id'] ?? ''),
                'department_id' => (int) ($record['job_department_id'] ?? 0),
                'designation_id' => (int) ($record['job_designation_id'] ?? 0),
                'reporting_manager_user_id' => (int) ($record['reporting_manager_user_id'] ?? 0),
            ),
        );

        foreach ($candidates as $candidate) {
            if (empty($candidate['enabled'])) {
                continue;
            }
            $designationId = (int) ($candidate['designation_id'] ?? 0);
            if ($designationId <= 0) {
                continue;
            }
            $designation = $this->fetchOne(
                "SELECT id,department_id,status FROM hrms_designations
                 WHERE brand_id=? AND id=? LIMIT 1",
                array($brandId, $designationId)
            );
            if (empty($designation['id']) || strtolower((string) ($designation['status'] ?? 'active')) !== 'active') {
                continue;
            }

            $departmentId = (int) ($designation['department_id'] ?? 0);
            if ($departmentId <= 0) {
                $departmentId = (int) ($candidate['department_id'] ?? 0);
            }
            if ($departmentId <= 0) {
                continue;
            }
            $department = $this->fetchOne(
                "SELECT id,branch_id,status FROM hrms_departments
                 WHERE brand_id=? AND id=? LIMIT 1",
                array($brandId, $departmentId)
            );
            if (empty($department['id']) || strtolower((string) ($department['status'] ?? 'active')) !== 'active') {
                continue;
            }

            $branchId = \App\Services\HRMS\FactorOrganizationKey::id($department['branch_id'] ?? '');
            if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) === '') {
                $branchId = \App\Services\HRMS\FactorOrganizationKey::id($candidate['branch_id'] ?? '');
            }
            if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) === '') {
                continue;
            }
            $branch = $this->fetchOne(
                "SELECT id,status FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches WHERE brand_id=? AND id=? LIMIT 1",
                array($brandId, $branchId)
            );
            if (empty($branch['id']) || strtolower((string) ($branch['status'] ?? 'active')) !== 'active') {
                continue;
            }

            $managerId = (int) ($candidate['reporting_manager_user_id'] ?? 0);
            if ($managerId > 0) {
                $manager = $this->fetchOne(
                    "SELECT id FROM hrms_users
                     WHERE brand_id=? AND id=? AND status='active' AND user_type='employee' LIMIT 1",
                    array($brandId, $managerId)
                );
                if (empty($manager['id'])) {
                    continue;
                }
            }

            return array(
                'ok' => true,
                'source' => (string) $candidate['source'],
                'branch_id' => $branchId,
                'department_id' => $departmentId,
                'designation_id' => $designationId,
                'reporting_manager_user_id' => $managerId,
                'normalized' => $branchId !== \App\Services\HRMS\FactorOrganizationKey::id($candidate['branch_id'] ?? '')
                    || $departmentId !== (int) ($candidate['department_id'] ?? 0),
            );
        }

        return array(
            'ok' => false,
            'source' => '',
            'branch_id' => 0,
            'department_id' => 0,
            'designation_id' => 0,
            'reporting_manager_user_id' => 0,
            'normalized' => false,
        );
    }

    private function pendingTasks($brandId, int $onboardingId): array
    {
        $where = "brand_id = ? AND onboarding_id = ?
                  AND COALESCE(task_key,'') NOT IN ('efactor_register','efactor_verify','create_employee')";
        if ($this->hasColumn('hrms_onboarding_tasks', 'is_required')) {
            $where .= ' AND is_required = 1 AND blocks_conversion = 1';
            $where .= " AND NOT (status = 'completed' OR (status = 'skipped' AND waived_at IS NOT NULL AND COALESCE(waiver_reason,'') <> ''))";
        } else {
            $where .= " AND status <> 'completed'";
        }
        return $this->fetchAll('SELECT id, task_title, status FROM hrms_onboarding_tasks WHERE ' . $where . ' ORDER BY id', array($brandId, $onboardingId));
    }

    private function pendingAcknowledgements($brandId, int $onboardingId): array
    {
        if (!$this->tableExists('hrms_onboarding_acknowledgements')) {
            return array(array('id' => 0, 'title' => 'Acknowledgement storage unavailable'));
        }
        $governed = $this->hasColumn('hrms_onboarding_acknowledgements', 'is_required');
        $select = $governed
            ? 'a.id,a.onboarding_id,a.candidate_id,a.title,a.body_html,a.status,a.template_id,a.template_version_no,a.merge_values_json,a.snapshot_schema_version,a.accepted_at,a.accepted_by_name,a.accepted_ip,a.accepted_recorded_by_user_id,a.accepted_user_agent,a.signed_file_path,a.signed_file_sha256,a.signed_uploaded_by_user_id,a.snapshot_hash,a.signature_method,a.evidence_hash,a.waived_by_user_id,a.waived_at,a.waiver_reason,a.is_required,a.blocks_conversion,t.template_key'
            : 'a.id,a.title,a.status,a.template_id,a.accepted_at,a.accepted_by_name,a.signed_file_path,NULL snapshot_hash,NULL waived_by_user_id,NULL waived_at,NULL waiver_reason,1 is_required,1 blocks_conversion,t.template_key';
        $rows = $this->fetchAll(
            'SELECT ' . $select . ' FROM hrms_onboarding_acknowledgements a
             LEFT JOIN hrms_onboarding_ack_templates t ON t.id = a.template_id
             WHERE a.brand_id = ? AND a.onboarding_id = ? ORDER BY a.id',
            array($brandId, $onboardingId)
        );
        $pending = array();
        $existingTemplateKeys = array();
        foreach ($rows as $row) {
            $templateKey = trim((string) ($row['template_key'] ?? ''));
            if ($templateKey !== '') {
                $existingTemplateKeys[$templateKey] = true;
            }
            if (empty($row['is_required']) || empty($row['blocks_conversion'])) {
                continue;
            }
            $status = (string) ($row['status'] ?? '');
            $snapshotOk = !$governed || preg_match('/^[a-f0-9]{64}$/', (string) ($row['snapshot_hash'] ?? ''));
            if ($snapshotOk && (int) ($row['snapshot_schema_version'] ?? 1) >= 2) {
                $mergeValues = json_decode((string) ($row['merge_values_json'] ?? ''), true);
                if (!is_array($mergeValues)) {
                    $mergeValues = array();
                    $snapshotOk = false;
                }
                if ($snapshotOk) {
                    $expectedSnapshot = (new OnboardingAcknowledgementEvidence())->snapshotHash(
                        (string) ($row['body_html'] ?? ''),
                        max(1, (int) ($row['template_version_no'] ?? 1)),
                        $mergeValues,
                        (int) ($row['candidate_id'] ?? 0),
                        (int) ($row['onboarding_id'] ?? 0)
                    );
                    $snapshotOk = hash_equals($expectedSnapshot, (string) ($row['snapshot_hash'] ?? ''));
                }
            }
            $resolved = false;
            if ($status === 'accepted') {
                $resolved = !empty($row['accepted_at']) && trim((string) ($row['accepted_by_name'] ?? '')) !== '';
                if ($resolved && (int) ($row['snapshot_schema_version'] ?? 1) >= 2) {
                    $method = (string) ($row['signature_method'] ?? '');
                    $evidence = array(
                        'method' => $method,
                        'signer' => (string) ($row['accepted_by_name'] ?? ''),
                        'accepted_at' => (string) ($row['accepted_at'] ?? ''),
                        'ip' => $row['accepted_ip'] ?? null,
                        'user_agent' => $row['accepted_user_agent'] ?? null,
                    );
                    if ($method === 'witnessed_acceptance') {
                        $evidence['recorded_by_user_id'] = !empty($row['accepted_recorded_by_user_id']) ? (int) $row['accepted_recorded_by_user_id'] : null;
                    }
                    $expectedEvidence = (new OnboardingAcknowledgementEvidence())->acceptanceHash((string) ($row['snapshot_hash'] ?? ''), $evidence);
                    $resolved = preg_match('/^[a-f0-9]{64}$/', (string) ($row['evidence_hash'] ?? ''))
                        && hash_equals($expectedEvidence, (string) $row['evidence_hash']);
                }
            } elseif ($status === 'signed_uploaded') {
                $resolved = !empty($row['accepted_at']) && $this->signedAcknowledgementExists((string) ($row['signed_file_path'] ?? ''));
                if ($resolved && (int) ($row['snapshot_schema_version'] ?? 1) >= 2
                    && !preg_match('/^[a-f0-9]{64}$/', (string) ($row['signed_file_sha256'] ?? ''))) {
                    $resolved = false;
                }
                if ($resolved && preg_match('/^[a-f0-9]{64}$/', (string) ($row['signed_file_sha256'] ?? ''))) {
                    $resolved = hash_equals(
                        (string) $row['signed_file_sha256'],
                        hash_file('sha256', (string) realpath((string) $row['signed_file_path']))
                    );
                }
                if ($resolved && (int) ($row['snapshot_schema_version'] ?? 1) >= 2) {
                    $expectedEvidence = (new OnboardingAcknowledgementEvidence())->acceptanceHash(
                        (string) ($row['snapshot_hash'] ?? ''),
                        array(
                            'method' => 'signed_upload',
                            'signer' => (string) ($row['accepted_by_name'] ?? ''),
                            'accepted_at' => (string) ($row['accepted_at'] ?? ''),
                            'ip' => $row['accepted_ip'] ?? null,
                            'user_agent' => $row['accepted_user_agent'] ?? null,
                            'file_sha256' => (string) ($row['signed_file_sha256'] ?? ''),
                            'uploaded_by_user_id' => !empty($row['signed_uploaded_by_user_id']) ? (int) $row['signed_uploaded_by_user_id'] : null,
                        )
                    );
                    $resolved = preg_match('/^[a-f0-9]{64}$/', (string) ($row['evidence_hash'] ?? ''))
                        && hash_equals($expectedEvidence, (string) $row['evidence_hash']);
                }
            } elseif (in_array($status, array('waived','not_applicable'), true)) {
                $resolved = !empty($row['waived_by_user_id']) && !empty($row['waived_at'])
                    && trim((string) ($row['waiver_reason'] ?? '')) !== '';
            }
            if (!$resolved || !$snapshotOk) {
                $pending[] = $row;
            }
        }

        if ($this->tableExists('hrms_onboarding_ack_templates')) {
            $templates = $this->fetchAll(
                "SELECT id,brand_id,template_key,template_name,is_required,blocks_conversion,effective_from,
                        applicable_employment_types_json,applicable_branch_ids_json
                 FROM hrms_onboarding_ack_templates
                 WHERE status = 'active' AND is_required=1 AND blocks_conversion=1 AND brand_id IN (0,?)
                 ORDER BY brand_id DESC,sort_order,id",
                array($brandId)
            );
            $context = $this->fetchOne(
                'SELECT COALESCE(o.employment_type,j.employment_type) employment_type,COALESCE(o.offered_branch_id,j.branch_id) branch_id
                 FROM hrms_onboarding_records n
                 LEFT JOIN hrms_recruitment_offers o ON o.id=n.offer_id AND o.brand_id=n.brand_id
                 LEFT JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=n.brand_id
                 WHERE n.brand_id=? AND n.id=? LIMIT 1',
                array($brandId,$onboardingId)
            );
            $expected = array();
            foreach ($templates as $template) {
                if (!$this->acknowledgementTemplateApplies($template,$context)) {
                    continue;
                }
                $key = trim((string) ($template['template_key'] ?? ''));
                if ($key !== '' && !isset($expected[$key])) {
                    $expected[$key] = $template;
                }
            }
            foreach ($expected as $key => $template) {
                if (!isset($existingTemplateKeys[$key])) {
                    $pending[] = array(
                        'id' => 0,
                        'title' => (string) ($template['template_name'] ?? 'Required acknowledgement'),
                        'status' => 'missing',
                        'template_id' => (int) ($template['id'] ?? 0),
                    );
                }
            }
        }
        return $pending;
    }

    private function pendingHandovers($brandId, int $onboardingId): array
    {
        if (!$this->tableExists('hrms_onboarding_asset_handovers')) {
            return array();
        }
        if (!$this->hasColumn('hrms_onboarding_asset_handovers', 'blocks_conversion')) {
            return array();
        }
        return $this->fetchAll(
            "SELECT id, asset_name, issue_status FROM hrms_onboarding_asset_handovers
             WHERE brand_id = ? AND onboarding_id = ? AND is_required = 1 AND blocks_conversion = 1
               AND NOT ((issue_status IN ('issued','activated','handed_over','not_applicable','returned')
                         AND responsible_user_id IS NOT NULL AND COALESCE(completion_evidence,'') <> '')
                    OR (may_defer = 1 AND deferred_by_user_id IS NOT NULL AND deferred_at IS NOT NULL
                        AND COALESCE(defer_reason,'') <> ''))
             ORDER BY id",
            array($brandId, $onboardingId)
        );
    }

    private function acknowledgementTemplateApplies(array $template, array $context): bool
    {
        $effectiveFrom = trim((string) ($template['effective_from'] ?? ''));
        if ($effectiveFrom !== '' && $effectiveFrom > date('Y-m-d')) {
            return false;
        }
        $employmentTypes = json_decode((string) ($template['applicable_employment_types_json'] ?? ''), true);
        if (is_array($employmentTypes) && !empty($employmentTypes)
            && !in_array((string) ($context['employment_type'] ?? ''), array_map('strval', $employmentTypes), true)) {
            return false;
        }
        $branchIds = json_decode((string) ($template['applicable_branch_ids_json'] ?? ''), true);
        $branchIds = is_array($branchIds) ? array_map(array(\App\Services\HRMS\Authorization\FactorBranchId::class, 'normalize'), $branchIds) : array();
        return empty($branchIds) || in_array(\App\Services\HRMS\FactorOrganizationKey::id($context['branch_id'] ?? ''), $branchIds, true);
    }

    private function signedAcknowledgementExists(string $path): bool
    {
        $path = trim($path);
        if ($path === '') {
            return false;
        }
        $root = realpath(WRITEPATH);
        $absolute = realpath($path);
        if ($root === false || $absolute === false || !is_file($absolute)) {
            return false;
        }
        $root = rtrim(str_replace('\\', '/', $root), '/') . '/';
        $absolute = str_replace('\\', '/', $absolute);
        return strpos($absolute, $root) === 0;
    }

    private function rule(string $key, string $label, bool $pass, string $blocker, string $action, int $recordId = 0): array
    {
        return array(
            'key' => $key,
            'label' => $label,
            'state' => $pass ? 'pass' : 'fail',
            'blocker' => $pass ? '' : $blocker,
            'recommended_action' => $pass ? '' : $action,
            'record_id' => $recordId > 0 ? $recordId : null,
        );
    }

    private function summarizeDocumentBlockers(array $items): string
    {
        if (empty($items)) {
            return '';
        }
        $labels = array();
        foreach (array_slice($items, 0, 3) as $item) {
            $labels[] = (string) ($item['document_name'] ?? 'Document') . ' (' . (string) ($item['reason'] ?? 'incomplete') . ')';
        }
        return 'Required onboarding documents are incomplete: ' . implode('; ', $labels) . (count($items) > 3 ? '; more.' : '.');
    }

    private function firstRecordId(array $rows, string $key): int
    {
        return !empty($rows[0][$key]) ? (int) $rows[0][$key] : 0;
    }
}
