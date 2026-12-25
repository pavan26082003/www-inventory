<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSOnboardingChecklistModel;
use App\Models\HRMS\HRMSOnboardingDocumentsModel;
use App\Models\HRMS\Recruitment\OfferModel;
use App\Models\HRMS\Recruitment\RecruitmentBaseModel;
use App\Models\HRMS\Employees\EmployeeBaseModel;
use App\Services\HRMS\Employees\EmployeeJobAssignmentService;
use App\Services\HRMS\Employees\RecruitmentEmployeeHandoffService;

/** Authoritative Recruitment onboarding orchestration over hrms_onboarding_records. */
class RecruitmentOnboardingWorkflowService extends RecruitmentBaseModel
{
    /** @var OfferModel */
    private $offers;
    /** @var RecruitmentReadinessService */
    private $readiness;

    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
        $this->offers = new OfferModel($this->db);
        $this->readiness = new RecruitmentReadinessService($this->db);
    }

    /**
     * Return the current Employee Master placement and governed selector options.
     * Accepted Offer fields remain immutable; any correction is stored on onboarding.
     */
    public function placementOptions($brandId, int $onboardingId): array
    {
        $record = $this->readiness->record($brandId, $onboardingId);
        if (empty($record)) {
            throw new \InvalidArgumentException('Onboarding case was not found for the current company.');
        }

        $schemaReady = $this->placementSchemaReady();
        $placement = $this->readiness->resolveEmployeeMasterPlacement($brandId, $record);

        return array(
            'schema_ready' => $schemaReady,
            'current' => array(
                'resolved' => !empty($placement['ok']),
                'source' => (string) ($placement['source'] ?? ''),
                'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($placement['branch_id'] ?? ''),
                'department_id' => (int) ($placement['department_id'] ?? 0),
                'designation_id' => (int) ($placement['designation_id'] ?? 0),
                'reporting_manager_user_id' => (int) ($placement['reporting_manager_user_id'] ?? 0),
            ),
            'branches' => $this->fetchAll(
                "SELECT id,branch_name FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches
                 WHERE brand_id=? AND status='active' ORDER BY branch_name,id",
                array($brandId)
            ),
            'departments' => $this->fetchAll(
                "SELECT id,branch_id,department_name FROM hrms_departments
                 WHERE brand_id=? AND status='active' ORDER BY department_name,id",
                array($brandId)
            ),
            'designations' => $this->fetchAll(
                "SELECT id,department_id,designation_name FROM hrms_designations
                 WHERE brand_id=? AND status='active' ORDER BY designation_name,id",
                array($brandId)
            ),
            'managers' => $this->fetchAll(
                "SELECT id,display_name,employee_code,department_id,designation_id
                 FROM hrms_users
                 WHERE brand_id=? AND status='active' AND user_type='employee'
                 ORDER BY display_name,id LIMIT 1000",
                array($brandId)
            ),
        );
    }

    /** Save a Joining-only placement override without rewriting the accepted Offer. */
    public function updatePlacement($brandId, int $onboardingId, int $actorUserId, array $payload): array
    {
        if (!$this->placementSchemaReady()) {
            throw new \RuntimeException('Joining placement correction is not installed. Apply app/Databases/hrms_recruitment_onboarding_placement_20261003.sql.');
        }
        $record = $this->readiness->record($brandId, $onboardingId);
        if (empty($record)) {
            throw new \InvalidArgumentException('Onboarding case was not found for the current company.');
        }
        if ((int) ($record['converted_user_id'] ?? ($record['user_id'] ?? 0)) > 0) {
            throw new \InvalidArgumentException('Employee Master already completed this handoff. Update the employee record instead.');
        }

        $branchId = \App\Services\HRMS\FactorOrganizationKey::id($payload['branch_id'] ?? '');
        $departmentId = (int) ($payload['department_id'] ?? 0);
        $designationId = (int) ($payload['designation_id'] ?? 0);
        $managerId = (int) ($payload['reporting_manager_user_id'] ?? ($payload['reporting_manager_id'] ?? 0));
        if (\App\Services\HRMS\FactorOrganizationKey::id($branchId) === '' || $departmentId <= 0 || $designationId <= 0) {
            throw new \InvalidArgumentException('Branch, Department and Designation are required.');
        }

        $placement = $this->fetchOne(
            "SELECT des.id designation_id,d.id department_id,b.id branch_id
             FROM hrms_designations des
             INNER JOIN hrms_departments d
               ON d.id=des.department_id AND d.brand_id=des.brand_id AND d.status='active'
             INNER JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b
               ON b.id=d.branch_id AND b.brand_id=d.brand_id AND b.status='active'
             WHERE des.brand_id=? AND des.id=? AND des.status='active'
               AND d.id=? AND b.id=? LIMIT 1",
            array($brandId, $designationId, $departmentId, $branchId)
        );
        if (empty($placement)) {
            throw new \InvalidArgumentException('The selected Branch, Department and Designation do not form an active Employee Master placement.');
        }
        if ($managerId > 0) {
            $manager = $this->fetchOne(
                "SELECT id FROM hrms_users
                 WHERE brand_id=? AND id=? AND status='active' AND user_type='employee' LIMIT 1",
                array($brandId, $managerId)
            );
            if (empty($manager)) {
                throw new \InvalidArgumentException('Reporting Manager must be an active employee in the current company.');
            }
            $managerValidation = (new EmployeeJobAssignmentService(new EmployeeBaseModel($this->db)))
                ->validateManager($brandId, 0, $managerId);
            if (empty($managerValidation['ok'])) {
                throw new \InvalidArgumentException((string) ($managerValidation['message'] ?? 'Reporting Manager is not eligible for this placement.'));
            }
        }

        $updated = $this->updateRows('hrms_onboarding_records', array(
            'placement_branch_id' => $branchId,
            'placement_department_id' => $departmentId,
            'placement_designation_id' => $designationId,
            'placement_reporting_manager_id' => $managerId > 0 ? $managerId : null,
            'placement_updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'placement_updated_at' => $this->now(),
            'readiness_approved_by_user_id' => null,
            'readiness_approved_at' => null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $onboardingId));
        if (!$updated) {
            throw new \RuntimeException('Unable to save the Employee Master placement.');
        }

        $this->createTimeline(
            $brandId,
            'onboarding',
            $onboardingId,
            'onboarding.placement_updated',
            'Employee Master placement updated',
            'Joining placement was corrected without changing the accepted Offer.',
            $actorUserId
        );

        return array(
            'placement' => $this->placementOptions($brandId, $onboardingId),
            'readiness' => $this->readiness->evaluate($brandId, $onboardingId),
        );
    }

    private function placementSchemaReady(): bool
    {
        foreach (array(
            'placement_branch_id',
            'placement_department_id',
            'placement_designation_id',
            'placement_reporting_manager_id',
            'placement_updated_by_user_id',
            'placement_updated_at',
        ) as $column) {
            if (!$this->hasColumn('hrms_onboarding_records', $column)) {
                return false;
            }
        }
        return true;
    }

    public function startFromAcceptedOffer($brandId, int $offerId, int $actorUserId, array $payload = array()): array
    {
        $offer = $this->offers->getById($brandId, $offerId);
        if (empty($offer)) {
            throw new \InvalidArgumentException('Offer was not found for the current company.');
        }
        if ((string) ($offer['offer_status'] ?? '') !== 'accepted') {
            throw new \InvalidArgumentException('Only an accepted offer can start onboarding.');
        }
        $this->requireGovernedSchema();

        $authority = 'legacy_headcount';
        $snapshotHash = trim((string) ($offer['final_snapshot_hash'] ?? ''));
        $candidateResponseHash = trim((string) ($offer['candidate_response_snapshot_hash'] ?? ''));
        if (!preg_match('/^[a-f0-9]{64}$/', $snapshotHash)) {
            throw new \InvalidArgumentException('Accepted offer is missing its immutable final letter.');
        }
        if (\App\Services\HRMS\Authorization\FactorBranchId::normalize($offer['offered_branch_id'] ?? '') === ''
                || (int) ($offer['offered_department_id'] ?? 0) <= 0
                || (int) ($offer['offered_designation_id'] ?? 0) <= 0) {
            throw new \InvalidArgumentException('Accepted offer is missing its approved branch, department, or designation.');
        }
        if (!preg_match('/^[a-f0-9]{64}$/', $candidateResponseHash)
            || !hash_equals($snapshotHash, $candidateResponseHash)) {
            throw new \InvalidArgumentException('The candidate did not securely accept this exact immutable offer version.');
        }
        $existingOnboarding = $this->fetchOne(
            'SELECT * FROM hrms_onboarding_records WHERE brand_id = ? AND offer_id = ? LIMIT 1',
            array($brandId, $offerId)
        );
        if (!empty($existingOnboarding)) {
            if ((int) ($existingOnboarding['candidate_id'] ?? 0) !== (int) $offer['candidate_id']
                || (int) ($existingOnboarding['application_id'] ?? 0) !== (int) $offer['application_id']) {
                throw new \RuntimeException('Existing onboarding lineage does not match the accepted offer.');
            }
        }
        $handoff = array();
        $onboarding = array();
        $createdNew = false;
        $reactivated = false;
        $applicationMovedToOnboarding = false;
        $outbox = new RecruitmentCommunicationOutboxService($this->db);
        $communication = array();

        try {
            $this->beginTransaction();
            $handoff = $this->offers->createHandoff($brandId, $offerId, $actorUserId, $payload);
            $onboarding = $this->fetchOne(
                'SELECT * FROM hrms_onboarding_records WHERE brand_id = ? AND offer_id = ? LIMIT 1 FOR UPDATE',
                array($brandId, $offerId)
            );
            if (empty($onboarding)) {
                $data = array(
                    'brand_id' => $brandId,
                    'candidate_id' => (int) $offer['candidate_id'],
                    'application_id' => (int) $offer['application_id'],
                    'job_id' => (int) $offer['job_id'],
                    'offer_id' => $offerId,
                    'handoff_id' => (int) $handoff['id'],
                    'workforce_authority' => $authority,
                    'position_id' => null,
                    'seat_id' => null,
                    'user_id' => null,
                    'onboarding_type' => 'candidate_joining',
                    'onboarding_status' => 'in_progress',
                    'joining_date' => $this->dateOrNull($offer['joining_date'] ?? null),
                    'hr_owner_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    'offer_snapshot_hash' => $snapshotHash,
                    'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    'created_at' => $this->now(),
                    'updated_at' => $this->now(),
                );
                $onboardingId = $this->insertRow('hrms_onboarding_records', $data);
                if ($onboardingId <= 0) {
                    throw new \RuntimeException('Unable to create the authoritative onboarding case.');
                }
                $createdNew = true;
                $onboarding = $this->fetchOne(
                    'SELECT * FROM hrms_onboarding_records WHERE brand_id = ? AND id = ? LIMIT 1',
                    array($brandId, $onboardingId)
                );
            } else {
                $onboardingId = (int) $onboarding['id'];
                if ((int) ($onboarding['candidate_id'] ?? 0) !== (int) $offer['candidate_id']
                    || (int) ($onboarding['application_id'] ?? 0) !== (int) $offer['application_id']) {
                    throw new \RuntimeException('Existing onboarding lineage does not match the accepted offer.');
                }
                if ((string) ($onboarding['onboarding_status'] ?? '') === 'cancelled') {
                    $this->updateRows('hrms_onboarding_records', array(
                        'onboarding_status' => 'in_progress',
                        'readiness_approved_by_user_id' => null,
                        'readiness_approved_at' => null,
                        'blocking_exception' => null,
                        'updated_at' => $this->now(),
                    ), array('brand_id' => $brandId, 'id' => $onboardingId));
                    $onboarding = $this->fetchOne(
                        'SELECT * FROM hrms_onboarding_records WHERE brand_id = ? AND id = ? LIMIT 1',
                        array($brandId, $onboardingId)
                    );
                    $reactivated = true;
                }
            }

            // Starting the authoritative onboarding case is the actual application-stage
            // transition into Joining. Keep the application and compatibility candidate
            // summary synchronized so Candidate Pipeline and Hiring Board reflect it.
            $applicationState = $this->fetchOne(
                'SELECT application_status FROM hrms_recruitment_applications WHERE brand_id=? AND id=? LIMIT 1',
                array($brandId, (int) $offer['application_id'])
            );
            $currentApplicationStatus = (string) ($applicationState['application_status'] ?? '');
            if (in_array($currentApplicationStatus, array('rejected','withdrawn'), true)) {
                throw new \InvalidArgumentException('A closed application cannot start onboarding.');
            }
            if ($currentApplicationStatus !== 'hired' && $currentApplicationStatus !== 'onboarding') {
                $applicationUpdate = array('application_status' => 'onboarding', 'updated_at' => $this->now());
                if ($this->hasColumn('hrms_recruitment_applications', 'stage_changed_at')) {
                    $applicationUpdate['stage_changed_at'] = $this->now();
                }
                if ($this->hasColumn('hrms_recruitment_applications', 'stage_changed_by_user_id')) {
                    $applicationUpdate['stage_changed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
                }
                $this->updateRows(
                    'hrms_recruitment_applications',
                    $applicationUpdate,
                    array('brand_id' => $brandId, 'id' => (int) $offer['application_id'])
                );
                $this->syncCandidateLifecycleForApplication($brandId, (int) $offer['application_id']);
                $applicationMovedToOnboarding = true;
            }

            $this->updateRows('hrms_recruitment_handoffs', array(
                'status' => 'acknowledged',
                'downstream_reference_id' => $onboardingId,
                'onboarding_id' => $onboardingId,
                'acknowledged_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'acknowledged_at' => $this->now(),
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => (int) $handoff['id']));
            $eventVersion='onboarding:'.(string)($onboarding['created_at'] ?? $onboardingId);
            // Keep candidate mail limited to meaningful milestones. Starting an internal onboarding
            // case and initializing documents do not send separate candidate emails.
            $communicationEvents=array();
            $joiningTime=strtotime((string)($onboarding['joining_date'] ?? ''));
            if($joiningTime!==false){$joiningPayload=$onboarding;$joiningPayload['_scheduled_at']=date('Y-m-d H:i:s',$joiningTime-86400);$communicationEvents[]=$outbox->enqueueEvent($brandId,'joining_reminder','onboarding',$onboardingId,$eventVersion.'|joining-reminder',$joiningPayload,$actorUserId);}
            $communication=$this->combineCommunicationSummaries($communicationEvents);
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }

        // The ensure* operations are idempotent. Re-run them when opening an
        // existing case so a prior optional-service outage cannot leave the
        // authoritative onboarding permanently half-initialized.
        $this->initializeRequirements($brandId, (int) $onboarding['id'], $offer, $actorUserId);
        if ($createdNew || $reactivated) {
            $this->createTimeline(
                $brandId,
                'onboarding',
                (int) $onboarding['id'],
                $reactivated ? 'onboarding.restarted' : 'onboarding.started',
                $reactivated ? 'Onboarding restarted from accepted offer' : 'Onboarding started from accepted offer',
                $reactivated
                    ? 'The previously cancelled onboarding case was reopened against the same accepted offer.'
                    : 'Canonical Recruitment handoff was linked to the authoritative onboarding case.',
                $actorUserId
            );
        }
        if ($applicationMovedToOnboarding) {
            $this->createTimeline(
                $brandId,
                'application',
                (int) $offer['application_id'],
                'application.onboarding_started',
                'Candidate moved to Onboarding',
                'The accepted offer was handed off to the authoritative onboarding workflow.',
                $actorUserId
            );
        }
        $delivery=$this->dispatchAfterCommit($outbox,$communication);
        return array(
            'handoff' => $this->fetchOne('SELECT * FROM hrms_recruitment_handoffs WHERE brand_id = ? AND id = ? LIMIT 1', array($brandId, (int) $handoff['id'])),
            'onboarding' => $this->readiness->record($brandId, (int) $onboarding['id']),
            'idempotent' => !$createdNew,
            'communication_summary'=>$communication,
            'communication_delivery'=>$delivery,
        );
    }

    public function evaluateReadiness($brandId, int $onboardingId): array
    {
        return $this->readiness->evaluate($brandId, $onboardingId);
    }

    public function approveReadiness($brandId, int $onboardingId, int $actorUserId): array
    {
        $this->requireGovernedSchema();
        $evaluation = $this->readiness->evaluate($brandId, $onboardingId);
        if (empty($evaluation['ready'])) {
            throw new \InvalidArgumentException($this->firstBlocker($evaluation));
        }
        $this->updateRows('hrms_onboarding_records', array(
            'onboarding_status' => 'ready_to_join',
            'readiness_approved_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'readiness_approved_at' => $this->now(),
            'blocking_exception' => null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $onboardingId));
        $this->createTimeline($brandId, 'onboarding', $onboardingId, 'onboarding.readiness_approved', 'Joining readiness approved', 'All centralized pre-joining gates passed.', $actorUserId);
        return $this->readiness->evaluate($brandId, $onboardingId);
    }

    public function verifyIdentity($brandId, int $onboardingId, int $actorUserId, array $payload): array
    {
        $this->requireGovernedSchema();
        $record = $this->readiness->record($brandId, $onboardingId);
        if (empty($record)) {
            throw new \InvalidArgumentException('Onboarding case was not found for the current company.');
        }
        if ((int) ($record['converted_user_id'] ?? ($record['user_id'] ?? 0)) > 0) {
            throw new \InvalidArgumentException('This onboarding case is already converted to an employee.');
        }
        $factorUserId = (int) ($payload['factor_user_id'] ?? ($payload['efactor_user_id'] ?? 0));
        $email = trim((string) ($payload['efactor_email'] ?? ($payload['email'] ?? '')));
        $mobile = trim((string) ($payload['efactor_mobile'] ?? ($payload['mobile'] ?? '')));
        if ($factorUserId <= 0 || $email === '' || $mobile === '') {
            throw new \InvalidArgumentException('Enter the exact eFactor user ID, email, and mobile number.');
        }
        if (strcasecmp($email, trim((string) ($record['candidate_email'] ?? ''))) !== 0
            || $this->digits($mobile) !== $this->digits((string) ($record['candidate_mobile'] ?? ''))) {
            throw new \InvalidArgumentException('The verification email/mobile must match the candidate application identity.');
        }

        $factorIdentitySql = "SELECT id FROM hrms_users WHERE brand_id = ? AND user_type = 'employee' AND factor_user_id = ? LIMIT 1";
        $factorIdentityParams = array($brandId, $factorUserId);
        if (!empty($this->fetchOne($factorIdentitySql, $factorIdentityParams))) {
            throw new \InvalidArgumentException('This eFactor identity is already linked to an employee in this company.');
        }
        if (!empty($this->fetchOne(
            "SELECT id FROM hrms_onboarding_records WHERE brand_id <> ? AND main_user_id = ? AND onboarding_status <> 'cancelled' LIMIT 1",
            array($brandId, $factorUserId)
        ))) {
            throw new \InvalidArgumentException('This eFactor identity is already linked outside the current company.');
        }

        $employeeModel = new HRMSEmployeeModel();
        $identity = $employeeModel->prepareEfactorEmployeePayload($brandId, array(
            'factor_user_id' => $factorUserId,
            'efactor_email' => $email,
            'efactor_mobile' => $mobile,
            'work_email' => $email,
            'mobile' => $mobile,
            'can_login' => 1,
            'erp_access_required' => 1,
        ), 0, $actorUserId);
        if (empty($identity['success'])) {
            throw new \InvalidArgumentException((string) ($identity['message'] ?? 'The eFactor/ERP identity could not be verified.'));
        }
        $erpUserId = (int) ($identity['erp_user_id'] ?? 0);
        if ($erpUserId <= 0) {
            throw new \InvalidArgumentException('The eFactor identity is active, but a canonical ERP identity could not be resolved.');
        }
        $otherOnboarding = $this->fetchOne(
            'SELECT id FROM hrms_onboarding_records WHERE brand_id = ? AND main_user_id = ? AND id <> ? AND onboarding_status <> ? LIMIT 1',
            array($brandId, $factorUserId, $onboardingId, 'cancelled')
        );
        if (!empty($otherOnboarding)) {
            throw new \InvalidArgumentException('This eFactor identity is already linked to another onboarding case.');
        }

        $this->updateRows('hrms_onboarding_records', array(
            'main_user_id' => $factorUserId,
            'erp_user_id' => $erpUserId,
            'identity_verified_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'identity_verified_at' => $this->now(),
            'onboarding_status' => 'verification_pending',
            'readiness_approved_by_user_id' => null,
            'readiness_approved_at' => null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $onboardingId));
        $this->completeTask($brandId, $onboardingId, 'efactor_register', $actorUserId, 'Candidate registration confirmed.');
        $this->completeTask($brandId, $onboardingId, 'efactor_verify', $actorUserId, 'Verified eFactor user #' . $factorUserId . ' and ERP user #' . $erpUserId . '.');
        try {
            (new HRMSOnboardingDocumentsModel())->syncSubjectUserId($brandId, $onboardingId, $factorUserId);
        } catch (\Throwable $e) {
            log_message('error', 'Onboarding document identity sync failed: ' . $e->getMessage());
        }
        $this->createTimeline($brandId, 'onboarding', $onboardingId, 'onboarding.identity_verified', 'eFactor/ERP identity verified', 'Exact candidate ID, email, and mobile matched an active unique identity.', $actorUserId);
        return array('row' => $this->readiness->record($brandId, $onboardingId), 'readiness' => $this->readiness->evaluate($brandId, $onboardingId));
    }

    public function convertToEmployee($brandId, int $onboardingId, int $actorUserId): array
    {
        $this->requireGovernedSchema();
        $record = $this->readiness->record($brandId, $onboardingId);
        if (empty($record)) {
            throw new \InvalidArgumentException('Onboarding case was not found for the current company.');
        }
        $existingEmployeeId = (int) ($record['converted_user_id'] ?? ($record['user_id'] ?? 0));
        if ($existingEmployeeId > 0) {
            return array(
                'onboarding' => $record,
                'employee_id' => $existingEmployeeId,
                'factor_user_id' => (int) ($record['main_user_id'] ?? 0),
                'erp_user_id' => (int) ($record['erp_user_id'] ?? 0),
                'idempotent' => true,
            );
        }
        $evaluation = $this->readiness->evaluate($brandId, $onboardingId);
        if (empty($evaluation['conversion_ready'])) {
            throw new \InvalidArgumentException($this->firstBlocker($evaluation, false));
        }
        $placement = isset($evaluation['resolved_placement']) && is_array($evaluation['resolved_placement'])
            ? $evaluation['resolved_placement']
            : $this->readiness->resolveEmployeeMasterPlacement($brandId, $record);
        if (empty($placement['ok'])) {
            throw new \InvalidArgumentException('A valid Employee Master Branch, Department and Designation could not be resolved.');
        }
        $handoffId = (int) ($record['canonical_handoff_id'] ?? ($record['handoff_id'] ?? 0));
        $idempotencyKey = hash('sha256', implode('|', array(
            $brandId,
            (int) $record['candidate_id'],
            (int) $record['offer_id'],
            $onboardingId,
            $handoffId,
            'employee_master',
            \App\Services\HRMS\FactorOrganizationKey::id($placement['branch_id'] ?? ''),
            (int) ($placement['department_id'] ?? 0),
            (int) ($placement['designation_id'] ?? 0),
            (int) ($placement['reporting_manager_user_id'] ?? 0),
            (string) ($record['final_snapshot_hash'] ?? ''),
        )));
        $names = $this->names($record);
        $payload = array(
            'brand_id' => $brandId,
            'candidate_id' => (int) $record['candidate_id'],
            'application_id' => (int) $record['application_id'],
            'job_id' => (int) ($record['offer_job_id'] ?? 0),
            'offer_id' => (int) $record['offer_id'],
            'onboarding_id' => $onboardingId,
            'handoff_id' => $handoffId,
            'factor_user_id' => (int) ($record['main_user_id'] ?? 0),
            'erp_user_id' => (int) ($record['erp_user_id'] ?? 0),
            'workforce_authority' => 'employee_master',
            'branch_id' => \App\Services\HRMS\FactorOrganizationKey::id($placement['branch_id'] ?? ''),
            'department_id' => (int) ($placement['department_id'] ?? 0),
            'designation_id' => (int) ($placement['designation_id'] ?? 0),
            'reporting_manager_user_id' => (int) ($placement['reporting_manager_user_id'] ?? 0),
            'joining_date' => (string) ($record['joining_date'] ?? ''),
            'employment_type' => (string) ($record['offer_employment_type'] ?? 'full_time'),
            'employment_stage' => 'probation',
            'first_name' => $names['first_name'],
            'last_name' => $names['last_name'],
            'display_name' => $names['display_name'],
            'work_email' => (string) ($record['candidate_email'] ?? ''),
            'personal_email' => (string) ($record['candidate_email'] ?? ''),
            'mobile' => (string) ($record['candidate_mobile'] ?? ''),
            'efactor_email' => (string) ($record['candidate_email'] ?? ''),
            'efactor_mobile' => (string) ($record['candidate_mobile'] ?? ''),
            'idempotency_key' => $idempotencyKey,
        );

        $this->updateRows('hrms_onboarding_records', array(
            'conversion_idempotency_key' => $idempotencyKey,
            'conversion_attempted_at' => $this->now(),
            'blocking_exception' => null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $onboardingId));
        $result = (new RecruitmentEmployeeHandoffService())->createEmployeeFromRecruitment($brandId, $payload, $actorUserId);
        if (empty($result['success'])) {
            $error = substr((string) ($result['message'] ?? 'Employee Master rejected the handoff.'), 0, 600);
            $this->updateRows('hrms_onboarding_records', array('blocking_exception' => $error, 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $onboardingId));
            $this->updateRows('hrms_recruitment_handoffs', array('status' => 'failed', 'last_error' => $error, 'updated_at' => $this->now()), array('brand_id' => $brandId, 'id' => $handoffId));
            throw new \RuntimeException($error);
        }
        $employeeId = (int) $result['employee_id'];

        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $communication=array();
        try {
            $this->beginTransaction();
            $this->updateRows('hrms_onboarding_records', array(
                'user_id' => $employeeId,
                'converted_user_id' => $employeeId,
                'onboarding_status' => 'completed',
                'completed_at' => $this->now(),
                'blocking_exception' => null,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $onboardingId));
            $this->updateRows('hrms_recruitment_handoffs', array(
                'status' => 'completed',
                'employee_id' => $employeeId,
                'completed_at' => $this->now(),
                'last_error' => null,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => $handoffId));
            $this->updateRows('hrms_recruitment_candidates', array(
                'candidate_status' => 'hired',
                'matched_hrms_user_id' => $employeeId,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => (int) $record['candidate_id']));
            $this->updateRows('hrms_recruitment_applications', array(
                'application_status' => 'hired',
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => (int) $record['application_id']));
            $this->reconcileRecruitmentJobAfterHire($brandId, (int) ($record['offer_job_id'] ?? 0));
            $employee=$this->fetchOne('SELECT employee_code,display_name FROM hrms_users WHERE brand_id=? AND id=? LIMIT 1',array($brandId,$employeeId));
            // Employee creation is recorded in HRMS/timeline; it is not a candidate email milestone.
            $communication=$this->combineCommunicationSummaries(array());
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw new \RuntimeException('Employee Master completed the employee transaction, but Recruitment finalization must be retried.');
        }
        $completionNote = 'Employee Master created employee #' . $employeeId . ' using the current Employee Master Branch, Department and Designation.';
        $this->completeTask($brandId, $onboardingId, 'create_employee', $actorUserId, $completionNote);
        $this->createTimeline($brandId, 'onboarding', $onboardingId, 'onboarding.employee_created', 'Employee created by Employee Master', 'Recruitment recorded the Employee Master result and completed the handoff.', $actorUserId);
        $delivery=$this->dispatchAfterCommit($outbox,$communication);
        return array(
            'onboarding' => $this->readiness->record($brandId, $onboardingId),
            'employee_id' => $employeeId,
            'factor_user_id' => (int) $result['factor_user_id'],
            'erp_user_id' => (int) $result['erp_user_id'],
            'assignment_id' => (int) ($result['assignment_id'] ?? 0),
            'idempotent' => !empty($result['idempotent']),
            'communication_summary'=>$communication,
            'communication_delivery'=>$delivery,
        );
    }

    private function combineCommunicationSummaries(array $summaries): array
    {
        $r=array('queued'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'skipped'=>0,'suppressed'=>0,'disabled'=>0,'duplicates'=>0,'outbox_ids'=>array(),'process_now_ids'=>array());
        foreach($summaries as $s){foreach(array('queued','sent','failed','retrying','skipped','suppressed','disabled','duplicates') as $k){$r[$k]+=(int)($s[$k] ?? 0);}$r['outbox_ids']=array_merge($r['outbox_ids'],(array)($s['outbox_ids'] ?? array()));$r['process_now_ids']=array_merge($r['process_now_ids'],(array)($s['process_now_ids'] ?? array()));}
        return $r;
    }

    private function dispatchAfterCommit(RecruitmentCommunicationOutboxService $outbox,array $summary): array
    {try{return $outbox->processOutboxIds((array)($summary['process_now_ids'] ?? array()));}catch(\Throwable $e){log_message('error','Post-commit onboarding communication dispatch failed: '.$e->getMessage());return array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'error'=>'Communication remains queued for retry.');}}

    private function reconcileRecruitmentJobAfterHire($brandId, int $jobId): void
    {
        if ($jobId <= 0) {
            return;
        }
        $job = $this->fetchOne(
            'SELECT id,openings,status FROM hrms_recruitment_jobs WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId,$jobId)
        );
        if (empty($job)) {
            throw new \RuntimeException('The Recruitment job linked to this onboarding case is unavailable.');
        }
        $count = $this->fetchOne(
            "SELECT COUNT(*) total FROM hrms_recruitment_applications
             WHERE brand_id=? AND job_id=? AND application_status='hired'",
            array($brandId,$jobId)
        );
        $hiredCount = (int) ($count['total'] ?? 0);
        $status = (string) ($job['status'] ?? 'open');
        if ($hiredCount >= max(1, (int) ($job['openings'] ?? 1)) && in_array($status,array('open','paused'),true)) {
            $status = 'closed';
        }
        $this->updateRows('hrms_recruitment_jobs',array(
            'hired_count'=>$hiredCount,
            'status'=>$status,
            'updated_at'=>$this->now(),
        ),array('brand_id'=>$brandId,'id'=>$jobId));
    }

    private function initializeRequirements($brandId, int $onboardingId, array $offer, int $actorUserId): void
    {
        // Phase 5 simplification:
        // - candidate documents were already collected and verified before the formal Offer;
        // - onboarding acknowledgements / generated letters are no longer created;
        // - HR joining and asset-handover documents are simple uploads, not configured gates.
        // Historical checklist/document/acknowledgement rows remain untouched for audit.
        // No new generated requirements are created here. Existing historical rows are preserved
        // as audit data and are simply not part of the simplified active onboarding flow.
        return;
    }

    private function initializeAcknowledgements($brandId, int $onboardingId, array $offer, int $actorUserId): void
    {
        if (!$this->tableExists('hrms_onboarding_ack_templates') || !$this->tableExists('hrms_onboarding_acknowledgements')) {
            throw new \RuntimeException('Required onboarding acknowledgement storage is unavailable.');
        }
        $templates = $this->fetchAll(
            "SELECT * FROM hrms_onboarding_ack_templates
             WHERE status = 'active' AND brand_id IN (0,?)
             ORDER BY brand_id DESC, sort_order ASC, id ASC",
            array($brandId)
        );
        $seen = array();
        $existingTemplateKeys = array();
        $existingAcknowledgements = $this->fetchAll(
            'SELECT t.template_key FROM hrms_onboarding_acknowledgements a
             LEFT JOIN hrms_onboarding_ack_templates t ON t.id = a.template_id
             WHERE a.brand_id = ? AND a.onboarding_id = ?',
            array($brandId, $onboardingId)
        );
        foreach ($existingAcknowledgements as $existingAcknowledgement) {
            $existingKey = trim((string) ($existingAcknowledgement['template_key'] ?? ''));
            if ($existingKey !== '') {
                $existingTemplateKeys[$existingKey] = true;
            }
        }
        $renderer = new OnboardingAcknowledgementTemplateRenderer();
        foreach ($templates as $template) {
            if (!$this->acknowledgementTemplateApplies($template, $offer)) {
                continue;
            }
            $key = (string) ($template['template_key'] ?? $template['id']);
            if (isset($seen[$key]) || isset($existingTemplateKeys[$key])) {
                continue;
            }
            $seen[$key] = true;
            $existing = $this->fetchOne(
                'SELECT id FROM hrms_onboarding_acknowledgements WHERE brand_id = ? AND onboarding_id = ? AND template_id = ? LIMIT 1',
                array($brandId, $onboardingId, (int) $template['id'])
            );
            if (!empty($existing)) {
                continue;
            }
            try {
                $mergeValues = array(
                    'candidate_name' => (string) ($offer['candidate_name'] ?? ''),
                    'employee_name' => (string) ($offer['candidate_name'] ?? ''),
                    'candidate_email' => (string) ($offer['candidate_email'] ?? ''),
                    'candidate_mobile' => (string) ($offer['candidate_mobile'] ?? ''),
                    'job_title' => (string) ($offer['job_title'] ?? ''),
                    'department_name' => (string) ($offer['department_name'] ?? ''),
                    'designation_name' => (string) ($offer['designation_name'] ?? ''),
                    'branch_name' => (string) ($offer['branch_name'] ?? ''),
                    'joining_date' => (string) ($offer['joining_date'] ?? ''),
                    'reporting_manager' => (string) ($offer['reporting_manager_name'] ?? ''),
                    'employment_type' => (string) ($offer['employment_type'] ?? ''),
                    'company_name' => (string) ($offer['brand_name'] ?? ''),
                    'asset_items' => 'Governed onboarding handover register',
                    'asset_list' => 'Governed onboarding handover register',
                    'asset_acknowledgement_date' => date('Y-m-d'),
                    'today' => date('Y-m-d'),
                );
                $templateBody = preg_replace(
                    '/\{\{\s*department\s*\}\}/i',
                    '{{department_name}}',
                    (string) ($template['body_html'] ?? '')
                );
                $body = $renderer->render($templateBody, array_merge($offer, $mergeValues, array(
                    'asset_items_html' => '<p>Assets and access items are recorded in the governed onboarding handover register for this case.</p>',
                )));
            } catch (\Throwable $e) {
                throw new \RuntimeException('Active onboarding acknowledgement template #' . (int) $template['id'] . ' is invalid.', 0, $e);
            }
            $data = array(
                'brand_id' => $brandId,
                'onboarding_id' => $onboardingId,
                'candidate_id' => (int) $offer['candidate_id'],
                'template_id' => (int) $template['id'],
                'ack_type' => (string) ($template['template_type'] ?? 'general'),
                'title' => (string) ($template['template_name'] ?? 'Onboarding acknowledgement'),
                'body_html' => $body,
                'status' => 'generated',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            );
            if ($this->hasColumn('hrms_onboarding_acknowledgements', 'snapshot_hash')) {
                $versionNo = max(1, (int) ($template['version_no'] ?? 1));
                $data['template_version_no'] = $versionNo;
                $data['merge_values_json'] = json_encode($mergeValues, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
                $data['snapshot_schema_version'] = 2;
                $data['snapshot_hash'] = (new OnboardingAcknowledgementEvidence())->snapshotHash(
                    $body,
                    $versionNo,
                    $mergeValues,
                    (int) $offer['candidate_id'],
                    $onboardingId
                );
                $data['is_required'] = array_key_exists('is_required', $template) ? (!empty($template['is_required']) ? 1 : 0) : 1;
                $data['blocks_conversion'] = array_key_exists('blocks_conversion', $template) ? (!empty($template['blocks_conversion']) ? 1 : 0) : 1;
            }
            if ($this->hasColumn('hrms_onboarding_acknowledgements', 'signature_mode')) {
                $data['signature_mode'] = $this->pickValue(
                    $template['signature_mode'] ?? 'witnessed_acceptance',
                    array('candidate_portal','witnessed_acceptance','signed_upload','portal_or_upload','witnessed_or_upload','none'),
                    'witnessed_acceptance'
                );
            }
            if ($this->insertRow('hrms_onboarding_acknowledgements', $data) <= 0) {
                throw new \RuntimeException('Unable to initialize a required onboarding acknowledgement.');
            }
        }
    }

    private function acknowledgementTemplateApplies(array $template, array $offer): bool
    {
        $effectiveFrom = trim((string) ($template['effective_from'] ?? ''));
        if ($effectiveFrom !== '' && $effectiveFrom > date('Y-m-d')) {
            return false;
        }
        $employmentTypes = $this->jsonList($template['applicable_employment_types_json'] ?? null);
        $employmentType = trim((string) ($offer['employment_type'] ?? ''));
        if (!empty($employmentTypes) && !in_array($employmentType, array_map('strval', $employmentTypes), true)) {
            return false;
        }
        $branchIds = array_map(array(\App\Services\HRMS\Authorization\FactorBranchId::class, 'normalize'), $this->jsonList($template['applicable_branch_ids_json'] ?? null));
        $branchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($offer['offered_branch_id'] ?? ($offer['branch_id'] ?? ($offer['job_branch_id'] ?? '')));
        return empty($branchIds) || in_array($branchId, $branchIds, true);
    }

    /** @param mixed $value */
    private function jsonList($value): array
    {
        if (is_array($value)) {
            return array_values($value);
        }
        $decoded = json_decode((string) $value, true);
        return is_array($decoded) ? array_values($decoded) : array();
    }

    private function completeTask($brandId, int $onboardingId, string $taskKey, int $actorUserId, string $note): void
    {
        $task = $this->fetchOne(
            'SELECT id FROM hrms_onboarding_tasks WHERE brand_id = ? AND onboarding_id = ? AND task_key = ? LIMIT 1',
            array($brandId, $onboardingId, $taskKey)
        );
        if (!empty($task)) {
            $this->updateRows('hrms_onboarding_tasks', array(
                'status' => 'completed',
                'completed_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'completed_at' => $this->now(),
                'notes' => $note,
                'updated_at' => $this->now(),
            ), array('brand_id' => $brandId, 'id' => (int) $task['id']));
        }
    }

    private function requireGovernedSchema(): void
    {
        foreach (array(
            array('hrms_recruitment_offers','workforce_authority'),
            array('hrms_recruitment_offers','final_snapshot_hash'),
            array('hrms_recruitment_handoffs','onboarding_id'),
            array('hrms_recruitment_handoffs','workforce_authority'),
            array('hrms_onboarding_records','handoff_id'),
            array('hrms_onboarding_records','workforce_authority'),
            array('hrms_onboarding_records','erp_user_id'),
            array('hrms_onboarding_document_checklist','brand_id'),
            array('hrms_onboarding_document_checklist','requirement_id'),
            array('hrms_onboarding_document_checklist','is_required'),
            array('hrms_onboarding_document_checklist','blocks_conversion'),
            array('hrms_onboarding_document_checklist','storage_driver'),
            array('hrms_onboarding_document_checklist','local_current_version_id'),
        ) as $requirement) {
            if (!$this->hasColumn($requirement[0], $requirement[1])) {
                throw new \InvalidArgumentException('The reviewed Recruitment offer/onboarding migration must be applied before this governed action.');
            }
        }
        if (!$this->tableExists('hrms_onboarding_document_versions')) {
            throw new \InvalidArgumentException('The reviewed Recruitment offer/onboarding migration must be applied before this governed action.');
        }
    }

    private function firstBlocker(array $evaluation, bool $includeApproval = false): string
    {
        foreach ((array) ($evaluation['rules'] ?? array()) as $rule) {
            if ((string) ($rule['state'] ?? '') === 'fail') {
                return (string) ($rule['blocker'] ?? 'Onboarding readiness is blocked.');
            }
        }
        if ($includeApproval && empty($evaluation['readiness_approved'])) {
            return 'An authorized HR user must approve joining readiness before employee conversion.';
        }
        return 'Onboarding readiness is blocked.';
    }

    private function names(array $record): array
    {
        $display = trim((string) ($record['candidate_name'] ?? ''));
        $first = trim((string) ($record['candidate_first_name'] ?? ''));
        $last = trim((string) ($record['candidate_last_name'] ?? ''));
        if ($first === '' && $display !== '') {
            $parts = preg_split('/\s+/', $display, 2);
            $first = trim((string) ($parts[0] ?? ''));
            $last = $last !== '' ? $last : trim((string) ($parts[1] ?? ''));
        }
        if ($first === '') {
            throw new \InvalidArgumentException('Candidate name is missing.');
        }
        return array('first_name' => $first, 'last_name' => $last, 'display_name' => $display !== '' ? $display : trim($first . ' ' . $last));
    }

    private function digits(string $value): string
    {
        return preg_replace('/\D+/', '', $value) ?: '';
    }

    private function dateOrNull($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || strtotime($value) === false) {
            return null;
        }
        return date('Y-m-d', strtotime($value));
    }
}
