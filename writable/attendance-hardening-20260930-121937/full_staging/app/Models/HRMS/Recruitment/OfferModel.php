<?php

namespace App\Models\HRMS\Recruitment;

/** Governed Recruitment offer persistence. PHP 7.4 compatible. */
class OfferModel extends RecruitmentBaseModel
{
    public function listOffers(int $brandId, array $filters, string $scopeMode, int $actorUserId): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 120, 120, 300);
        $q = $this->safeString($filters['q'] ?? '');
        $status = $this->safeString($filters['status'] ?? '');
        $approval = $this->safeString($filters['approval_status'] ?? '');
        $params = array($brandId);
        $where = 'o.brand_id=?';
        if ($status !== '' && $status !== 'all') { $where .= ' AND o.offer_status=?'; $params[] = $status; }
        if ($approval !== '' && $approval !== 'all') { $where .= ' AND o.approval_status=?'; $params[] = $approval; }
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where .= ' AND (c.display_name LIKE ? OR c.email LIKE ? OR j.job_title LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        $where .= $this->scopeSql($scopeMode, $actorUserId, $params);
        $positionSelect = $this->hasColumn('hrms_recruitment_offers', 'offered_position_id')
            ? ',p.position_name,p.position_code,s.seat_code' : ',NULL position_name,NULL position_code,NULL seat_code';
        $positionJoin = $this->hasColumn('hrms_recruitment_offers', 'offered_position_id')
            ? ' LEFT JOIN hrms_positions p ON p.id=o.offered_position_id AND p.brand_id=o.brand_id
                LEFT JOIN hrms_position_seats s ON s.id=o.offered_seat_id AND s.brand_id=o.brand_id'
            : '';
        $deliverySelect = $this->tableExists('hrms_talent_email_logs')
            ? ", (SELECT l.send_status FROM hrms_talent_email_logs l WHERE l.brand_id=o.brand_id AND l.reference_type='recruitment_offer' AND l.reference_id=o.id ORDER BY l.id DESC LIMIT 1) latest_delivery_status,
                 (SELECT l.send_message FROM hrms_talent_email_logs l WHERE l.brand_id=o.brand_id AND l.reference_type='recruitment_offer' AND l.reference_id=o.id ORDER BY l.id DESC LIMIT 1) latest_delivery_message,
                 (SELECT l.created_at FROM hrms_talent_email_logs l WHERE l.brand_id=o.brand_id AND l.reference_type='recruitment_offer' AND l.reference_id=o.id ORDER BY l.id DESC LIMIT 1) latest_delivery_at"
            : ',NULL latest_delivery_status,NULL latest_delivery_message,NULL latest_delivery_at';
        $onboardingExpression = $this->hasColumn('hrms_recruitment_handoffs', 'onboarding_id')
            ? 'COALESCE(h.onboarding_id,h.downstream_reference_id)'
            : 'h.downstream_reference_id';
        return $this->fetchAll(
            "SELECT o.*,c.display_name candidate_name,c.email candidate_email,c.mobile candidate_mobile,
                    j.job_title,j.job_code,d.department_name,des.designation_name,b.branch_name,
                    creator.display_name created_by_name,approver.display_name approved_by_name,
                    (SELECT h.status FROM hrms_recruitment_handoffs h WHERE h.brand_id=o.brand_id AND h.offer_id=o.id ORDER BY h.id DESC LIMIT 1) handoff_status,
                    (SELECT {$onboardingExpression} FROM hrms_recruitment_handoffs h WHERE h.brand_id=o.brand_id AND h.offer_id=o.id ORDER BY h.id DESC LIMIT 1) onboarding_id
                    {$positionSelect}{$deliverySelect}
             FROM hrms_recruitment_offers o
             INNER JOIN hrms_recruitment_candidates c ON c.id=o.candidate_id AND c.brand_id=o.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id
             LEFT JOIN hrms_departments d ON d.id=o.offered_department_id AND d.brand_id=o.brand_id
             LEFT JOIN hrms_designations des ON des.id=o.offered_designation_id AND des.brand_id=o.brand_id
             LEFT JOIN hrms_branches b ON b.id=o.offered_branch_id AND b.brand_id=o.brand_id
             LEFT JOIN hrms_users creator ON creator.id=o.created_by_user_id AND creator.brand_id=o.brand_id
             LEFT JOIN hrms_users approver ON approver.id=o.approved_by_user_id AND approver.brand_id=o.brand_id
             {$positionJoin}
             WHERE {$where} ORDER BY o.updated_at DESC,o.id DESC LIMIT {$limit}",
            $params
        );
    }

    public function getById(int $brandId, int $offerId): array
    {
        $onboardingExpression = $this->hasColumn('hrms_recruitment_handoffs', 'onboarding_id')
            ? 'COALESCE(h.onboarding_id,h.downstream_reference_id)'
            : 'h.downstream_reference_id';
        $positionSelect = $this->hasColumn('hrms_recruitment_offers', 'offered_position_id')
            ? ',p.position_name,p.position_code,p.org_unit_id offered_org_unit_id,s.seat_code,s.control_status seat_control_status,manager.display_name reporting_manager_name'
            : ',NULL position_name,NULL position_code,NULL offered_org_unit_id,NULL seat_code,NULL seat_control_status,NULL reporting_manager_name';
        $positionJoin = $this->hasColumn('hrms_recruitment_offers', 'offered_position_id')
            ? ' LEFT JOIN hrms_positions p ON p.id=o.offered_position_id AND p.brand_id=o.brand_id
                LEFT JOIN hrms_position_seats s ON s.id=o.offered_seat_id AND s.brand_id=o.brand_id
                LEFT JOIN hrms_users manager ON manager.id=o.reporting_manager_user_id AND manager.brand_id=o.brand_id'
            : '';
        return $this->fetchOne(
            "SELECT o.*,c.display_name candidate_name,c.first_name candidate_first_name,c.last_name candidate_last_name,
                    c.email candidate_email,c.mobile candidate_mobile,j.job_title,j.job_code,
                    j.branch_id job_branch_id,j.department_id job_department_id,j.designation_id job_designation_id,
                    j.recruiter_user_id,j.hiring_manager_user_id,d.department_name,des.designation_name,b.branch_name,
                    sd.decision_status,sd.outcome_classification selection_outcome,br.brand_name,
                    approver.display_name approved_by_name,
                    (SELECT h.status FROM hrms_recruitment_handoffs h WHERE h.brand_id=o.brand_id AND h.offer_id=o.id ORDER BY h.id DESC LIMIT 1) handoff_status,
                    (SELECT {$onboardingExpression} FROM hrms_recruitment_handoffs h WHERE h.brand_id=o.brand_id AND h.offer_id=o.id ORDER BY h.id DESC LIMIT 1) onboarding_id
                    {$positionSelect}
             FROM hrms_recruitment_offers o
             INNER JOIN hrms_recruitment_candidates c ON c.id=o.candidate_id AND c.brand_id=o.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id
             LEFT JOIN hrms_departments d ON d.id=o.offered_department_id AND d.brand_id=o.brand_id
             LEFT JOIN hrms_designations des ON des.id=o.offered_designation_id AND des.brand_id=o.brand_id
             LEFT JOIN hrms_branches b ON b.id=o.offered_branch_id AND b.brand_id=o.brand_id
             LEFT JOIN hrms_brands br ON br.id=o.brand_id
             LEFT JOIN hrms_users approver ON approver.id=o.approved_by_user_id AND approver.brand_id=o.brand_id
             LEFT JOIN hrms_recruitment_selection_decisions sd ON sd.brand_id=o.brand_id AND sd.application_id=o.application_id
             {$positionJoin}
             WHERE o.brand_id=? AND o.id=? LIMIT 1",
            array($brandId, $offerId)
        );
    }

    public function eligibleApplications(int $brandId, string $scopeMode, int $actorUserId, int $limit = 160): array
    {
        $limit = $this->safeLimit($limit, 160, 300);
        $params = array($brandId);
        $where = "a.brand_id=? AND (a.application_status='selected' OR sd.decision_status='select')" . $this->scopeApplicationSql($scopeMode, $actorUserId, $params);
        return $this->eligibleQuery($where, $params, $limit);
    }

    public function overrideEligibleApplications(int $brandId, string $scopeMode, int $actorUserId, int $limit = 160): array
    {
        $limit = $this->safeLimit($limit, 160, 300);
        $params = array($brandId);
        $where = "a.brand_id=? AND a.application_status IN ('applied','screening','shortlisted','assessment','interview_scheduled','interview_completed','final_review','on_hold','selected')" . $this->scopeApplicationSql($scopeMode, $actorUserId, $params);
        return $this->eligibleQuery($where, $params, $limit);
    }

    private function eligibleQuery(string $where, array $params, int $limit): array
    {
        return $this->fetchAll(
            "SELECT a.id application_id,a.candidate_id,a.job_id,a.application_status,
                    c.display_name candidate_name,c.email candidate_email,j.job_title,j.job_code,
                    j.branch_id,j.department_id,j.designation_id,j.employment_type,sd.decision_status,
                    (SELECT COUNT(*) FROM hrms_recruitment_offers ox WHERE ox.brand_id=a.brand_id AND ox.application_id=a.id AND ox.offer_status IN ('draft','sent','accepted')) active_offer_count
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_recruitment_selection_decisions sd ON sd.brand_id=a.brand_id AND sd.application_id=a.id
             WHERE {$where} ORDER BY a.updated_at DESC,a.id DESC LIMIT {$limit}",
            $params
        );
    }

    /**
     * Recruitment consumes the brand authority selected by Employee Master.
     * A missing/unknown authority remains on the documented legacy mode; this
     * model never changes the authority row.
     */
    public function workforceAuthority(int $brandId): string
    {
        if ($brandId <= 0 || !$this->tableExists('hrms_workforce_authority')) {
            return 'legacy_headcount';
        }
        $row = $this->fetchOne(
            'SELECT authority_source FROM hrms_workforce_authority WHERE brand_id=? LIMIT 1',
            array($brandId)
        );
        return (string) ($row['authority_source'] ?? '') === 'positions'
            ? 'positions'
            : 'legacy_headcount';
    }

    /**
     * Critical persistence required for governed offer generation, delivery,
     * response and onboarding handoff. Write services use this to fail closed.
     */
    public function governedSchemaStatus(): array
    {
        $requirements = array(
            'hrms_recruitment_offers' => array(
                'currency_code', 'workforce_authority', 'offer_version',
                'approved_snapshot_json', 'approved_snapshot_hash', 'final_snapshot_hash',
                'offer_letter_path', 'response_token_hash', 'response_token_expires_at',
                'response_token_used_at', 'candidate_response_snapshot_hash',
                'last_delivery_status', 'last_delivery_attempt_id', 'delivery_in_progress_at',
                'candidate_visible_terms', 'approval_version', 'material_change_reason',
                'approval_decided_by_user_id', 'approval_decided_at',
                'direct_hire_authorized_by_user_id', 'direct_hire_authorized_at',
                'direct_hire_previous_state', 'offer_template_version', 'offer_letter_pdf_hash',
            ),
            'hrms_recruitment_handoffs' => array(
                'onboarding_id', 'workforce_authority', 'offer_snapshot_hash',
                'idempotency_key', 'employee_id', 'completed_at', 'last_error',
            ),
            'hrms_offer_letter_templates' => array(
                'description', 'version_no', 'approval_status', 'approved_by_user_id',
                'approved_at', 'branch_id', 'employment_types_json',
            ),
            'hrms_recruitment_offer_versions' => array(
                'template_version', 'template_name_snapshot', 'merge_values_json',
                'terms_snapshot_json', 'pdf_sha256',
            ),
        );
        $missing = array();
        foreach ($requirements as $table => $columns) {
            if (!$this->tableExists($table)) {
                $missing[] = $table;
                continue;
            }
            foreach ($columns as $column) {
                if (!$this->hasColumn($table, $column)) {
                    $missing[] = $table . '.' . $column;
                }
            }
        }
        return array(
            'ready' => empty($missing),
            'missing' => $missing,
            'message' => empty($missing)
                ? 'Governed offer schema is ready.'
                : 'Recruitment offer writes are unavailable until the reviewed governance migration is applied.',
        );
    }

    public function vacantSeats(int $brandId): array
    {
        if ($this->workforceAuthority($brandId) !== 'positions') {
            return array();
        }
        $offerClaimJoin = $this->hasColumn('hrms_recruitment_offers', 'offered_seat_id')
            ? " LEFT JOIN hrms_recruitment_offers reserved
                   ON reserved.brand_id=s.brand_id AND reserved.offered_seat_id=s.id
                  AND reserved.offer_status IN ('draft','sent','accepted')"
            : '';
        $offerClaimWhere = $offerClaimJoin !== '' ? ' AND reserved.id IS NULL' : '';
        return $this->fetchAll(
            "SELECT s.id seat_id,s.seat_code,s.position_id,p.position_code,p.position_name,p.org_unit_id,
                    p.branch_id,p.designation_id,p.employment_type,ou.name org_unit_name,
                    b.branch_name,d.designation_name
             FROM hrms_position_seats s
             INNER JOIN hrms_positions p ON p.id=s.position_id AND p.brand_id=s.brand_id
             LEFT JOIN hrms_org_units ou ON ou.id=p.org_unit_id AND ou.brand_id=p.brand_id
             LEFT JOIN hrms_branches b ON b.id=p.branch_id AND b.brand_id=p.brand_id
             LEFT JOIN hrms_designations d ON d.id=p.designation_id AND d.brand_id=p.brand_id
              LEFT JOIN hrms_employee_position_assignments a
                ON a.brand_id=s.brand_id AND a.seat_id=s.id AND a.status='active' AND a.is_primary=1
              {$offerClaimJoin}
              WHERE s.brand_id=? AND p.status='active' AND s.control_status IN ('active','future') AND a.id IS NULL{$offerClaimWhere}
              ORDER BY p.position_name,s.seat_code",
            array($brandId)
        );
    }

    public function assertWorkAssignment(int $brandId, int $positionId, int $seatId, int $excludeOfferId = 0): array
    {
        $authority = $this->workforceAuthority($brandId);
        if ($authority !== 'positions') {
            return array('authority_source' => 'legacy_headcount');
        }
        if (!$this->hasColumn('hrms_recruitment_offers', 'offered_position_id')
            || !$this->hasColumn('hrms_recruitment_offers', 'offered_seat_id')) {
            throw new \RuntimeException('Positions authority is active, but the reviewed Recruitment workforce migration is not installed.');
        }
        if ($positionId <= 0 || $seatId <= 0) {
            throw new \InvalidArgumentException('Select an approved vacant Employee Master position and seat.');
        }
        $row = $this->fetchOne(
            "SELECT s.id seat_id,s.position_id,s.seat_code,p.position_name,p.org_unit_id,p.branch_id,p.designation_id,p.employment_type,
                    ou.legacy_department_id,
                    (SELECT COUNT(*) FROM hrms_employee_position_assignments a WHERE a.brand_id=s.brand_id AND a.seat_id=s.id AND a.status='active' AND a.is_primary=1) occupant_count
             FROM hrms_position_seats s
             INNER JOIN hrms_positions p ON p.id=s.position_id AND p.brand_id=s.brand_id
             LEFT JOIN hrms_org_units ou ON ou.id=p.org_unit_id AND ou.brand_id=p.brand_id
             WHERE s.brand_id=? AND s.id=? AND p.id=? AND p.status='active' AND s.control_status IN ('active','future') LIMIT 1 FOR UPDATE",
            array($brandId, $seatId, $positionId)
        );
        if (empty($row) || (int) ($row['occupant_count'] ?? 0) > 0) {
            throw new \InvalidArgumentException('The selected Employee Master seat is not vacant and active for this company.');
        }
        $claimed = $this->fetchOne(
            "SELECT id FROM hrms_recruitment_offers
             WHERE brand_id=? AND offered_seat_id=? AND offer_status IN ('draft','sent','accepted') AND id<>? LIMIT 1",
            array($brandId, $seatId, max(0, $excludeOfferId))
        );
        if (!empty($claimed)) {
            throw new \InvalidArgumentException('The selected Employee Master seat is already reserved by another active offer.');
        }
        $row['authority_source'] = 'positions';
        return $row;
    }

    public function lockApplication(int $brandId, int $applicationId): void
    {
        $this->fetchOne('SELECT id FROM hrms_recruitment_applications WHERE brand_id=? AND id=? LIMIT 1 FOR UPDATE', array($brandId, $applicationId));
    }

    public function lockOffer(int $brandId, int $offerId): void
    {
        $this->fetchOne('SELECT id FROM hrms_recruitment_offers WHERE brand_id=? AND id=? LIMIT 1 FOR UPDATE', array($brandId, $offerId));
    }

    public function canAccessApplication(int $brandId, int $applicationId, string $scopeMode, int $actorUserId): bool
    {
        $params = array($brandId, $applicationId);
        $where = 'a.brand_id=? AND a.id=?' . $this->scopeApplicationSql($scopeMode, $actorUserId, $params);
        return !empty($this->fetchOne("SELECT a.id FROM hrms_recruitment_applications a INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id WHERE {$where} LIMIT 1", $params));
    }

    public function application(int $brandId, int $applicationId): array
    {
        return $this->fetchOne(
            "SELECT a.*,c.display_name candidate_name,c.email candidate_email,c.mobile candidate_mobile,
                    j.job_title,j.job_code,j.branch_id,j.department_id,j.designation_id,j.employment_type,
                    j.recruiter_user_id,j.hiring_manager_user_id,sd.decision_status,sd.outcome_classification,
                    b.branch_name,d.department_name,des.designation_name,br.brand_name
             FROM hrms_recruitment_applications a
             INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
             INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
             LEFT JOIN hrms_recruitment_selection_decisions sd ON sd.brand_id=a.brand_id AND sd.application_id=a.id
             LEFT JOIN hrms_branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN hrms_brands br ON br.id=a.brand_id
             WHERE a.brand_id=? AND a.id=? LIMIT 1",
            array($brandId, $applicationId)
        );
    }

    public function activeManager(int $brandId, int $userId): array
    {
        if ($brandId <= 0 || $userId <= 0) { return array(); }
        return $this->fetchOne(
            "SELECT id,display_name,work_email FROM hrms_users
             WHERE brand_id=? AND id=? AND status='active' LIMIT 1",
            array($brandId, $userId)
        );
    }

    public function activeOfferForApplication(int $brandId, int $applicationId): array
    {
        return $this->fetchOne("SELECT * FROM hrms_recruitment_offers WHERE brand_id=? AND application_id=? AND offer_status IN ('draft','sent','accepted') ORDER BY id DESC LIMIT 1", array($brandId, $applicationId));
    }

    public function createDraft(int $brandId, int $actorUserId, array $app, array $payload, bool $directOverride): array
    {
        $assignment = $this->assertWorkAssignment($brandId, (int) ($payload['offered_position_id'] ?? 0), (int) ($payload['offered_seat_id'] ?? 0), 0);
        $authority = (string) ($assignment['authority_source'] ?? $this->workforceAuthority($brandId));
        $data = array(
            'brand_id' => $brandId,
            'application_id' => (int) $app['id'],
            'candidate_id' => (int) $app['candidate_id'],
            'job_id' => (int) $app['job_id'],
            'offered_branch_id' => (int) ($assignment['branch_id'] ?? ($payload['offered_branch_id'] ?? $app['branch_id'] ?? 0)) ?: null,
            'offered_department_id' => (int) ($assignment['legacy_department_id'] ?? ($payload['offered_department_id'] ?? $app['department_id'] ?? 0)) ?: null,
            'offered_designation_id' => (int) ($assignment['designation_id'] ?? ($payload['offered_designation_id'] ?? $app['designation_id'] ?? 0)) ?: null,
            'offered_ctc' => $this->decimalOrNull($payload['offered_ctc'] ?? null),
            'joining_date' => $this->dateOrNull($payload['joining_date'] ?? null),
            'employment_type' => $this->pickValue($payload['employment_type'] ?? ($assignment['employment_type'] ?? $app['employment_type'] ?? 'full_time'), array('full_time','part_time','contract','intern','consultant'), 'full_time'),
            'initial_employment_stage' => $this->pickValue($payload['initial_employment_stage'] ?? 'probation', array('intern','trainee','probation','confirmed','contract_active'), 'probation'),
            'probation_months' => (int) ($payload['probation_months'] ?? 0) ?: null,
            'contract_months' => (int) ($payload['contract_months'] ?? 0) ?: null,
            'offer_status' => 'draft',
            'approval_status' => 'not_requested',
            'offer_template_id' => (int) ($payload['offer_template_id'] ?? 0) ?: null,
            'expires_on' => $this->dateOrNull($payload['expires_on'] ?? null),
            'direct_hire_override' => $directOverride ? 1 : 0,
            'direct_hire_reason' => $directOverride ? $this->nullIfEmpty($payload['direct_hire_reason'] ?? '') : null,
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ''),
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $this->optional($data, 'hrms_recruitment_offers', 'offered_position_id', (int) ($assignment['position_id'] ?? 0) ?: null);
        $this->optional($data, 'hrms_recruitment_offers', 'offered_seat_id', (int) ($assignment['seat_id'] ?? 0) ?: null);
        $this->optional($data, 'hrms_recruitment_offers', 'reporting_manager_user_id', (int) ($payload['reporting_manager_user_id'] ?? 0) ?: null);
        $this->optional($data, 'hrms_recruitment_offers', 'currency_code', $this->currency($payload['currency_code'] ?? 'INR'));
        $this->optional($data, 'hrms_recruitment_offers', 'workforce_authority', $authority);
        $this->optional($data, 'hrms_recruitment_offers', 'candidate_visible_terms', $this->nullIfEmpty($payload['candidate_visible_terms'] ?? ''));
        $this->optional($data, 'hrms_recruitment_offers', 'offer_template_version', max(1, (int) ($payload['_template_version'] ?? 1)));
        if ($directOverride) {
            $this->optional($data, 'hrms_recruitment_offers', 'direct_hire_authorized_by_user_id', $actorUserId > 0 ? $actorUserId : null);
            $this->optional($data, 'hrms_recruitment_offers', 'direct_hire_authorized_at', $this->now());
            $this->optional($data, 'hrms_recruitment_offers', 'direct_hire_previous_state', substr((string) ($app['decision_status'] ?? $app['application_status'] ?? 'unknown'), 0, 40));
        }
        $id = $this->insertRow('hrms_recruitment_offers', $data);
        if ($id <= 0) { throw new \RuntimeException('Unable to create offer draft.'); }
        return $this->getById($brandId, $id);
    }

    public function updateDraft(int $brandId, int $offerId, array $payload): array
    {
        $offer = $this->getById($brandId, $offerId);
        if (empty($offer)) { throw new \InvalidArgumentException('Offer was not found.'); }
        if ((string) $offer['offer_status'] !== 'draft') { throw new \InvalidArgumentException('Only draft offers can be edited.'); }
        if ((string) ($offer['approval_status'] ?? 'not_requested') === 'pending') { throw new \InvalidArgumentException('Offer is awaiting approval and cannot be edited.'); }
        $positionId = (int) ($payload['offered_position_id'] ?? ($offer['offered_position_id'] ?? 0));
        $seatId = (int) ($payload['offered_seat_id'] ?? ($offer['offered_seat_id'] ?? 0));
        $assignment = $this->assertWorkAssignment($brandId, $positionId, $seatId, $offerId);
        $authority = (string) ($assignment['authority_source'] ?? $this->workforceAuthority($brandId));
        $data = array(
            'offered_branch_id' => (int) ($assignment['branch_id'] ?? ($offer['offered_branch_id'] ?? 0)) ?: null,
            'offered_department_id' => (int) ($assignment['legacy_department_id'] ?? ($offer['offered_department_id'] ?? 0)) ?: null,
            'offered_designation_id' => (int) ($assignment['designation_id'] ?? ($offer['offered_designation_id'] ?? 0)) ?: null,
            'offered_ctc' => $this->decimalOrNull($payload['offered_ctc'] ?? $offer['offered_ctc']),
            'joining_date' => $this->dateOrNull($payload['joining_date'] ?? $offer['joining_date']),
            'employment_type' => $this->pickValue($payload['employment_type'] ?? $offer['employment_type'], array('full_time','part_time','contract','intern','consultant'), 'full_time'),
            'initial_employment_stage' => $this->pickValue($payload['initial_employment_stage'] ?? $offer['initial_employment_stage'], array('intern','trainee','probation','confirmed','contract_active'), 'probation'),
            'probation_months' => (int) ($payload['probation_months'] ?? ($offer['probation_months'] ?? 0)) ?: null,
            'contract_months' => (int) ($payload['contract_months'] ?? ($offer['contract_months'] ?? 0)) ?: null,
            'offer_template_id' => (int) ($payload['offer_template_id'] ?? ($offer['offer_template_id'] ?? 0)) ?: null,
            'expires_on' => $this->dateOrNull($payload['expires_on'] ?? $offer['expires_on']),
            'notes' => $this->nullIfEmpty($payload['notes'] ?? ($offer['notes'] ?? '')),
            'updated_at' => $this->now(),
        );
        $this->optional($data, 'hrms_recruitment_offers', 'offered_position_id', $authority === 'positions' ? ($positionId ?: null) : null);
        $this->optional($data, 'hrms_recruitment_offers', 'offered_seat_id', $authority === 'positions' ? ($seatId ?: null) : null);
        $this->optional($data, 'hrms_recruitment_offers', 'reporting_manager_user_id', (int) ($payload['reporting_manager_user_id'] ?? ($offer['reporting_manager_user_id'] ?? 0)) ?: null);
        $this->optional($data, 'hrms_recruitment_offers', 'currency_code', $this->currency($payload['currency_code'] ?? ($offer['currency_code'] ?? 'INR')));
        $this->optional($data, 'hrms_recruitment_offers', 'workforce_authority', $authority);
        $this->optional($data, 'hrms_recruitment_offers', 'candidate_visible_terms', $this->nullIfEmpty($payload['candidate_visible_terms'] ?? ($offer['candidate_visible_terms'] ?? '')));
        $this->optional($data, 'hrms_recruitment_offers', 'offer_template_version', max(1, (int) ($payload['_template_version'] ?? ($offer['offer_template_version'] ?? 1))));

        $candidate = array_merge($offer, $data);
        $before = $this->materialComparable($offer);
        $after = $this->materialComparable($candidate);
        $changed = array();
        foreach ($before as $field => $value) {
            if ($value !== ($after[$field] ?? null)) { $changed[] = $field; }
        }
        if (!empty($changed)) {
            $data['offer_letter_html'] = null;
            $data['offer_letter_generated_at'] = null;
            $data['approval_status'] = 'not_requested';
            $data['approval_reason'] = null;
            $data['approval_requested_by_user_id'] = null;
            $data['approval_requested_at'] = null;
            $data['approved_by_user_id'] = null;
            $data['approved_at'] = null;
            foreach (array('approval_decided_by_user_id','approval_decided_at','approved_snapshot_json','approved_snapshot_hash','final_snapshot_hash','offer_letter_path','offer_letter_pdf_hash','response_token_hash','response_token_expires_at','response_token_used_at') as $column) {
                $this->optional($data, 'hrms_recruitment_offers', $column, null);
            }
            $this->optional($data, 'hrms_recruitment_offers', 'material_change_reason', 'Approval invalidated by changes to: ' . implode(', ', $changed));
        }
        $this->updateRows('hrms_recruitment_offers', $data, array('brand_id' => $brandId, 'id' => $offerId));
        $row = $this->getById($brandId, $offerId);
        $row['_material_changed'] = !empty($changed);
        $row['_material_change_fields'] = $changed;
        return $row;
    }

    public function setApproval(int $brandId, int $offerId, string $status, int $actorUserId, string $reason = '', array $snapshot = array()): array
    {
        $data = array('approval_status' => $status, 'updated_at' => $this->now());
        if ($status === 'pending') {
            $data['approval_requested_at'] = $this->now();
            $data['approval_requested_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['approval_reason'] = null; $data['approved_by_user_id'] = null; $data['approved_at'] = null;
            $this->optional($data, 'hrms_recruitment_offers', 'approval_decided_by_user_id', null);
            $this->optional($data, 'hrms_recruitment_offers', 'approval_decided_at', null);
            $this->optional($data, 'hrms_recruitment_offers', 'approval_version', $this->nextApprovalVersion($brandId, $offerId));
        } elseif ($status === 'approved') {
            $data['approved_by_user_id'] = $actorUserId > 0 ? $actorUserId : null;
            $data['approved_at'] = $this->now();
            $data['approval_reason'] = $this->nullIfEmpty($reason);
            $this->optional($data, 'hrms_recruitment_offers', 'approval_decided_by_user_id', $actorUserId > 0 ? $actorUserId : null);
            $this->optional($data, 'hrms_recruitment_offers', 'approval_decided_at', $this->now());
            $this->optional($data, 'hrms_recruitment_offers', 'material_change_reason', null);
            if (!empty($snapshot)) {
                $this->optional($data, 'hrms_recruitment_offers', 'approved_snapshot_json', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                $this->optional($data, 'hrms_recruitment_offers', 'approved_snapshot_hash', hash('sha256', json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)));
            }
        } elseif ($status === 'rejected') {
            $data['approval_reason'] = $this->nullIfEmpty($reason);
            $data['approved_by_user_id'] = null;
            $data['approved_at'] = null;
            $this->optional($data, 'hrms_recruitment_offers', 'approval_decided_by_user_id', $actorUserId > 0 ? $actorUserId : null);
            $this->optional($data, 'hrms_recruitment_offers', 'approval_decided_at', $this->now());
        }
        $this->updateRows('hrms_recruitment_offers', $data, array('brand_id' => $brandId, 'id' => $offerId));
        return $this->getById($brandId, $offerId);
    }

    public function setLetter(int $brandId, int $offerId, string $html, int $templateId, string $hash = '', int $version = 1, string $path = '', int $actorUserId = 0, array $snapshot = array()): array
    {
        $data = array(
            'offer_letter_html' => $html,
            'offer_template_id' => $templateId > 0 ? $templateId : null,
            'offer_letter_generated_at' => $this->now(),
            'updated_at' => $this->now(),
        );
        $this->optional($data, 'hrms_recruitment_offers', 'final_snapshot_hash', $hash !== '' ? $hash : null);
        $this->optional($data, 'hrms_recruitment_offers', 'offer_version', max(1, $version));
        $this->optional($data, 'hrms_recruitment_offers', 'offer_letter_path', $path !== '' ? $path : null);
        $this->optional($data, 'hrms_recruitment_offers', 'offer_template_version', max(1, (int) ($snapshot['template_version'] ?? 1)));
        $this->optional($data, 'hrms_recruitment_offers', 'offer_letter_pdf_hash', $this->nullIfEmpty($snapshot['pdf_sha256'] ?? ''));
        $this->beginTransaction();
        try {
            $this->updateRows('hrms_recruitment_offers', $data, array('brand_id' => $brandId, 'id' => $offerId));
            if ($this->tableExists('hrms_recruitment_offer_versions')) {
                $versionData = array(
                    'brand_id' => $brandId,
                    'offer_id' => $offerId,
                    'version_no' => max(1, $version),
                    'template_id' => $templateId > 0 ? $templateId : null,
                    'final_snapshot_hash' => $hash,
                    'document_path' => $path !== '' ? $path : null,
                    'letter_html' => $html,
                    'generated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                    'created_at' => $this->now(),
                );
                $this->optional($versionData, 'hrms_recruitment_offer_versions', 'template_version', max(1, (int) ($snapshot['template_version'] ?? 1)));
                $this->optional($versionData, 'hrms_recruitment_offer_versions', 'template_name_snapshot', $this->nullIfEmpty($snapshot['template_name'] ?? ''));
                $this->optional($versionData, 'hrms_recruitment_offer_versions', 'merge_values_json', json_encode((array) ($snapshot['merge_values'] ?? array()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                $this->optional($versionData, 'hrms_recruitment_offer_versions', 'terms_snapshot_json', json_encode((array) ($snapshot['terms'] ?? array()), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                $this->optional($versionData, 'hrms_recruitment_offer_versions', 'pdf_sha256', $this->nullIfEmpty($snapshot['pdf_sha256'] ?? ''));
                $versionId = $this->insertRow('hrms_recruitment_offer_versions', $versionData);
                if ($versionId <= 0) {
                    throw new \RuntimeException('Unable to preserve the immutable offer version.');
                }
            }
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        return $this->getById($brandId, $offerId);
    }

    public function beginDelivery(int $brandId, int $offerId): bool
    {
        if (!$this->hasColumn('hrms_recruitment_offers', 'delivery_in_progress_at')) { return true; }
        $stmt = $this->db->prepare(
            "UPDATE hrms_recruitment_offers SET delivery_in_progress_at=NOW(),last_delivery_status='queued',updated_at=NOW()
             WHERE brand_id=? AND id=? AND (delivery_in_progress_at IS NULL OR delivery_in_progress_at < DATE_SUB(NOW(),INTERVAL 5 MINUTE))"
        );
        if (!$stmt) { return false; }
        $stmt->bind_param('ii', $brandId, $offerId);
        $stmt->execute();
        $locked = $stmt->affected_rows === 1;
        $stmt->close();
        return $locked;
    }

    public function finishDelivery(int $brandId, int $offerId, string $status, int $attemptId = 0): void
    {
        if (!$this->hasColumn('hrms_recruitment_offers', 'last_delivery_status')) { return; }
        $this->updateRows('hrms_recruitment_offers', array(
            'last_delivery_status' => $status,
            'last_delivery_attempt_id' => $attemptId > 0 ? $attemptId : null,
            'delivery_in_progress_at' => null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $offerId));
    }

    public function setResponseToken(int $brandId, int $offerId, string $tokenHash, string $expiresAt): void
    {
        if (!$this->hasColumn('hrms_recruitment_offers', 'response_token_hash')) { return; }
        $this->updateRows('hrms_recruitment_offers', array(
            'response_token_hash' => $tokenHash,
            'response_token_expires_at' => $expiresAt,
            'response_token_used_at' => null,
            'updated_at' => $this->now(),
        ), array('brand_id' => $brandId, 'id' => $offerId));
    }

    public function markSent(int $brandId, int $offerId, int $actorUserId, string $to): array
    {
        $data = array('offer_status' => 'sent','offer_sent_at' => $this->now(),'last_sent_to' => $to,'sent_by_user_id' => $actorUserId > 0 ? $actorUserId : null,'updated_at' => $this->now());
        $this->updateRows('hrms_recruitment_offers', $data, array('brand_id' => $brandId, 'id' => $offerId));
        return $this->getById($brandId, $offerId);
    }

    public function recordResponse(int $brandId, int $offerId, string $status, string $reason, bool $consumeToken = false, string $snapshotHash = ''): array
    {
        $data = array('offer_status' => $status,'response_reason' => $this->nullIfEmpty($reason),'updated_at' => $this->now());
        if ($status === 'accepted') { $data['accepted_at'] = $this->now(); }
        elseif ($status === 'rejected') { $data['rejected_at'] = $this->now(); }
        elseif (in_array($status, array('cancelled','withdrawn'), true)) { $data['cancelled_at'] = $this->now(); $this->optional($data, 'hrms_recruitment_offers', 'withdrawn_at', $this->now()); }
        if ($consumeToken) { $this->optional($data, 'hrms_recruitment_offers', 'response_token_used_at', $this->now()); }
        if (in_array($status, array('accepted','rejected'), true) && preg_match('/^[a-f0-9]{64}$/', $snapshotHash) === 1) {
            $this->optional($data, 'hrms_recruitment_offers', 'candidate_response_snapshot_hash', $snapshotHash);
        }
        $this->updateRows('hrms_recruitment_offers', $data, array('brand_id' => $brandId, 'id' => $offerId));
        return $this->getById($brandId, $offerId);
    }

    public function recordPublicResponse(int $brandId, int $offerId, string $tokenHash, string $status, string $reason, array $audit): array
    {
        if (!$this->hasColumn('hrms_recruitment_offers', 'response_token_hash')) { return array(); }
        $set = array('offer_status=?', 'response_reason=?', 'response_token_used_at=NOW()', 'updated_at=NOW()');
        $params = array($status, $this->nullIfEmpty($reason));
        $types = 'ss';
        if ($status === 'accepted') { $set[] = 'accepted_at=NOW()'; }
        if ($status === 'rejected') { $set[] = 'rejected_at=NOW()'; }
        if ($this->hasColumn('hrms_recruitment_offers', 'candidate_response_snapshot_hash')) {
            $set[] = 'candidate_response_snapshot_hash=?';
            $set[] = 'candidate_response_ip=?';
            $set[] = 'candidate_response_user_agent_hash=?';
            $params[] = $this->nullIfEmpty($audit['snapshot_hash'] ?? '');
            $params[] = $this->nullIfEmpty($audit['ip_address'] ?? '');
            $params[] = $this->nullIfEmpty($audit['user_agent_hash'] ?? '');
            $types .= 'sss';
        }
        $params[] = $brandId;
        $params[] = $offerId;
        $params[] = $tokenHash;
        $types .= 'iis';
        $sql = 'UPDATE hrms_recruitment_offers SET ' . implode(',', $set)
            . " WHERE brand_id=? AND id=? AND response_token_hash=? AND response_token_used_at IS NULL
                 AND offer_status='sent' AND response_token_expires_at>=NOW()
                 AND (expires_on IS NULL OR expires_on>=CURDATE())";
        $stmt = $this->db->prepare($sql);
        if (!$stmt) { return array(); }
        $stmt->bind_param($types, ...$params);
        if (!$stmt->execute()) { $stmt->close(); return array(); }
        $updated = $stmt->affected_rows === 1;
        $stmt->close();
        return $updated ? $this->getById($brandId, $offerId) : array();
    }

    public function findByResponseToken(string $tokenHash): array
    {
        if (!$this->hasColumn('hrms_recruitment_offers', 'response_token_hash')) { return array(); }
        $row = $this->fetchOne('SELECT brand_id,id FROM hrms_recruitment_offers WHERE response_token_hash=? LIMIT 1', array($tokenHash));
        return !empty($row) ? $this->getById((int) $row['brand_id'], (int) $row['id']) : array();
    }

    public function markViewed(int $brandId, int $offerId): void
    {
        if ($this->hasColumn('hrms_recruitment_offers', 'viewed_at')) {
            $this->db->query('UPDATE hrms_recruitment_offers SET viewed_at=COALESCE(viewed_at,NOW()),updated_at=NOW() WHERE brand_id=' . (int) $brandId . ' AND id=' . (int) $offerId);
        }
    }

    public function templates(int $brandId): array
    {
        if (!$this->tableExists('hrms_offer_letter_templates')) { return array(); }
        return $this->fetchAll(
            "SELECT id,template_name,template_type,description,version_no,approval_status,
                    approved_by_user_id,approved_at,branch_id,employment_types_json,is_default,status
             FROM hrms_offer_letter_templates
             WHERE brand_id=? AND status='active' AND approval_status='approved'
             ORDER BY is_default DESC,template_name ASC",
            array($brandId)
        );
    }

    public function template(int $brandId, int $templateId): array
    {
        if (!$this->tableExists('hrms_offer_letter_templates') || $templateId <= 0) { return array(); }
        return $this->fetchOne(
            "SELECT * FROM hrms_offer_letter_templates
             WHERE brand_id=? AND id=? AND status='active' AND approval_status='approved' LIMIT 1",
            array($brandId, $templateId)
        );
    }

    public function offerHistory(int $brandId, int $offerId): array
    {
        $offer = $this->getById($brandId, $offerId);
        if (empty($offer)) { return array(); }
        $versions = $this->tableExists('hrms_recruitment_offer_versions')
            ? $this->fetchAll(
                'SELECT id,version_no,template_id,template_version,template_name_snapshot,final_snapshot_hash,document_path,pdf_sha256,generated_by_user_id,created_at FROM hrms_recruitment_offer_versions WHERE brand_id=? AND offer_id=? ORDER BY version_no DESC,id DESC',
                array($brandId, $offerId)
            ) : array();
        $timeline = $this->tableExists('hrms_talent_activity_timeline')
            ? $this->fetchAll(
                "SELECT t.id,t.action_key,t.title,t.description,t.created_by_user_id,t.created_at,u.display_name actor_name
                 FROM hrms_talent_activity_timeline t
                 LEFT JOIN hrms_users u ON u.id=t.created_by_user_id AND u.brand_id=t.brand_id
                 WHERE t.brand_id=? AND t.entity_type='application' AND t.entity_id=?
                   AND (t.action_key LIKE 'offer.%' OR t.action_key='recruitment.handoff_created')
                 ORDER BY t.id DESC LIMIT 200",
                array($brandId, (int) $offer['application_id'])
            ) : array();
        $communications = $this->tableExists('hrms_recruitment_communication_outbox')
            ? $this->fetchAll(
                "SELECT o.id,o.event_type,o.event_version,o.recipient_type,o.recipient_email,o.template_id,
                        o.template_version,o.template_name_snapshot,o.subject_snapshot,o.body_html_snapshot,
                        o.status,o.scheduled_at,o.attempt_count,o.max_attempts,o.last_attempt_at,o.sent_at,
                        o.failure_reason,o.resend_of_id,o.is_manual,o.created_by_user_id,o.created_at
                 FROM hrms_recruitment_communication_outbox o
                 WHERE o.brand_id=? AND o.entity_type='offer' AND o.entity_id=?
                 ORDER BY o.id DESC LIMIT 200",
                array($brandId, $offerId)
            ) : array();
        $attempts = $this->tableExists('hrms_recruitment_communication_attempts')
            ? $this->fetchAll(
                "SELECT a.id,a.outbox_id,a.attempt_no,a.status,a.failure_reason,a.started_at,a.completed_at
                 FROM hrms_recruitment_communication_attempts a
                 INNER JOIN hrms_recruitment_communication_outbox o ON o.id=a.outbox_id AND o.brand_id=a.brand_id
                 WHERE a.brand_id=? AND o.entity_type='offer' AND o.entity_id=?
                 ORDER BY a.id DESC LIMIT 300",
                array($brandId, $offerId)
            ) : array();
        return array(
            'row' => $offer,
            'versions' => $versions,
            'timeline' => $timeline,
            'communications' => $communications,
            'communication_attempts' => $attempts,
        );
    }

    public function latestOfferCommunication(int $brandId, int $offerId): array
    {
        if (!$this->tableExists('hrms_recruitment_communication_outbox')) { return array(); }
        return $this->fetchOne(
            "SELECT * FROM hrms_recruitment_communication_outbox
             WHERE brand_id=? AND entity_type='offer' AND entity_id=? AND event_type='offer_sent'
             ORDER BY id DESC LIMIT 1",
            array($brandId, $offerId)
        );
    }

    public function createHandoff(int $brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $existing = $this->fetchOne('SELECT * FROM hrms_recruitment_handoffs WHERE brand_id=? AND offer_id=? LIMIT 1', array($brandId, $offerId));
        if (!empty($existing)) { return $existing; }
        $offer = $this->getById($brandId, $offerId);
        if (empty($offer)) { throw new \InvalidArgumentException('Offer was not found.'); }
        $data = array(
            'brand_id' => $brandId,'offer_id' => $offerId,'application_id' => (int) $offer['application_id'],
            'candidate_id' => (int) $offer['candidate_id'],'job_id' => (int) $offer['job_id'],'status' => 'pending',
            'joining_date' => $this->dateOrNull($offer['joining_date'] ?? null),'handoff_note' => $this->nullIfEmpty($payload['handoff_note'] ?? ''),
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,'created_at' => $this->now(),'updated_at' => $this->now(),
        );
        $this->optional($data, 'hrms_recruitment_handoffs', 'position_id', (int) ($offer['offered_position_id'] ?? 0) ?: null);
        $this->optional($data, 'hrms_recruitment_handoffs', 'seat_id', (int) ($offer['offered_seat_id'] ?? 0) ?: null);
        $this->optional($data, 'hrms_recruitment_handoffs', 'workforce_authority', (string) ($offer['workforce_authority'] ?? $this->workforceAuthority($brandId)));
        $this->optional($data, 'hrms_recruitment_handoffs', 'offer_snapshot_hash', $offer['final_snapshot_hash'] ?? null);
        $this->optional($data, 'hrms_recruitment_handoffs', 'idempotency_key', hash('sha256', $brandId . '|' . $offerId . '|' . (string) ($offer['final_snapshot_hash'] ?? '')));
        $id = $this->insertRow('hrms_recruitment_handoffs', $data);
        if ($id <= 0) { throw new \RuntimeException('Unable to create onboarding handoff.'); }
        return $this->fetchOne('SELECT * FROM hrms_recruitment_handoffs WHERE brand_id=? AND id=? LIMIT 1', array($brandId, $id));
    }

    public function canAccess(int $brandId, int $offerId, string $scopeMode, int $actorUserId): bool
    {
        $params = array($brandId, $offerId);
        $where = 'o.brand_id=? AND o.id=?' . $this->scopeSql($scopeMode, $actorUserId, $params);
        return !empty($this->fetchOne("SELECT o.id FROM hrms_recruitment_offers o INNER JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id WHERE {$where} LIMIT 1", $params));
    }

    public function updateApplicationStatus(int $brandId, int $applicationId, string $status, int $actorUserId, string $reason = ''): void
    {
        $data = array('application_status' => $status,'updated_at' => $this->now());
        if ($this->hasColumn('hrms_recruitment_applications', 'stage_changed_at')) { $data['stage_changed_at'] = $this->now(); }
        if ($this->hasColumn('hrms_recruitment_applications', 'stage_changed_by_user_id')) { $data['stage_changed_by_user_id'] = $actorUserId > 0 ? $actorUserId : null; }
        if ($reason !== '' && $this->hasColumn('hrms_recruitment_applications', 'disposition_reason')) { $data['disposition_reason'] = $reason; }
        $this->updateRows('hrms_recruitment_applications', $data, array('brand_id' => $brandId, 'id' => $applicationId));
    }

    private function optional(array &$data, string $table, string $column, $value): void
    {
        if ($this->hasColumn($table, $column)) { $data[$column] = $value; }
    }

    private function nextApprovalVersion(int $brandId, int $offerId): int
    {
        $row = $this->fetchOne(
            'SELECT approval_version FROM hrms_recruitment_offers WHERE brand_id=? AND id=? LIMIT 1',
            array($brandId, $offerId)
        );
        return max(1, (int) ($row['approval_version'] ?? 0) + 1);
    }

    /** @return array<string,string|null> */
    private function materialComparable(array $row): array
    {
        $keys = array(
            'offered_branch_id','offered_department_id','offered_designation_id',
            'offered_position_id','offered_seat_id','reporting_manager_user_id',
            'joining_date','expires_on','employment_type','initial_employment_stage',
            'probation_months','contract_months','offer_template_id','offer_template_version',
            'candidate_visible_terms',
        );
        $result = array();
        foreach ($keys as $key) {
            $value = $row[$key] ?? null;
            $result[$key] = $value === null || $value === '' ? null : trim((string) $value);
        }
        $amount = $row['offered_ctc'] ?? null;
        $result['offered_ctc'] = $amount === null || $amount === '' ? null : number_format((float) $amount, 2, '.', '');
        $currency = strtoupper(trim((string) ($row['currency_code'] ?? '')));
        $result['currency_code'] = $currency === '' ? null : $currency;
        return $result;
    }

    private function currency($value): string
    {
        $value = strtoupper(trim((string) $value));
        return preg_match('/^[A-Z]{3}$/', $value) ? $value : 'INR';
    }

    private function dateOrNull($value): ?string
    {
        $value = trim((string) $value);
        if ($value === '' || strtotime($value) === false) { return null; }
        return date('Y-m-d', strtotime($value));
    }

    private function decimalOrNull($value): ?float
    {
        if ($value === null || trim((string) $value) === '' || !is_numeric($value)) { return null; }
        return round((float) $value, 2);
    }

    private function scopeSql(string $scopeMode, int $actorUserId, array &$params): string
    {
        if ($scopeMode === 'all') { return ''; }
        if ($actorUserId <= 0) { return ' AND 1=0'; }
        if ($scopeMode === 'department') { $params[] = $actorUserId; return " AND j.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id=j.brand_id LIMIT 1)"; }
        $params[] = $actorUserId; $params[] = $actorUserId;
        return ' AND (j.recruiter_user_id=? OR j.hiring_manager_user_id=?)';
    }

    private function scopeApplicationSql(string $scopeMode, int $actorUserId, array &$params): string
    {
        if ($scopeMode === 'all') { return ''; }
        if ($actorUserId <= 0) { return ' AND 1=0'; }
        if ($scopeMode === 'department') { $params[] = $actorUserId; return " AND j.department_id=(SELECT hu.department_id FROM hrms_users hu WHERE hu.id=? AND hu.brand_id=j.brand_id LIMIT 1)"; }
        $params[] = $actorUserId; $params[] = $actorUserId;
        return ' AND (j.recruiter_user_id=? OR j.hiring_manager_user_id=?)';
    }
}
