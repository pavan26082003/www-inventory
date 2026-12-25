<?php

namespace App\Models\HRMS\Recruitment;

use App\Models\HRMS\HRMSBaseModel;

/** Canonical domain model generated from the reviewed mixed-model dependency closure. */
class RecruitmentApplicationFormModel extends HRMSBaseModel
{
public function getJobs($brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 60, 60, 150);
        $status = $this->safeString($filters['status'] ?? '');
        $q = $this->safeString($filters['q'] ?? ($filters['search'] ?? ''));

        $where = 'j.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND j.status = ?';
            $params[] = $status;
        }

        if ($q !== '') {
            $where .= ' AND (j.job_title LIKE ? OR j.job_code LIKE ? OR d.department_name LIKE ? OR des.designation_name LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT j.*, d.department_name AS department_name, des.designation_name AS designation_name,
                       b.branch_name AS branch_name,
                       hr.request_title AS source_request_title,
                       COALESCE(app_stats.total_applications, 0) AS applications_count,
                       COALESCE(app_stats.active_applications, 0) AS active_applications_count,
                       COALESCE(app_stats.interview_count, 0) AS interview_count,
                       COALESCE(app_stats.offered_count, 0) AS offered_count,
                       COALESCE(app_stats.hired_applications, 0) AS hired_applications,
                       COALESCE(form_stats.active_forms, 0) AS active_form_count,
                       COALESCE(form_stats.total_forms, 0) AS total_form_count,
                       COALESCE(form_stats.form_submissions, 0) AS form_submissions_count
                FROM hrms_recruitment_jobs j
                LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = j.branch_id AND b.brand_id = j.brand_id
                LEFT JOIN hrms_departments d ON d.id = j.department_id AND d.brand_id = j.brand_id
                LEFT JOIN hrms_designations des ON des.id = j.designation_id AND des.brand_id = j.brand_id
                LEFT JOIN hrms_hiring_requests hr ON hr.id = j.hiring_request_id AND hr.brand_id = j.brand_id
                LEFT JOIN (
                    SELECT job_id,
                           COUNT(*) AS total_applications,
                           SUM(CASE WHEN application_status NOT IN ('hired','rejected','withdrawn') THEN 1 ELSE 0 END) AS active_applications,
                           SUM(CASE WHEN application_status IN ('interview_scheduled','interview_completed') THEN 1 ELSE 0 END) AS interview_count,
                           SUM(CASE WHEN application_status IN ('offered','offer_accepted') THEN 1 ELSE 0 END) AS offered_count,
                           SUM(CASE WHEN application_status = 'hired' THEN 1 ELSE 0 END) AS hired_applications
                    FROM hrms_recruitment_applications
                    WHERE brand_id = ?
                    GROUP BY job_id
                ) app_stats ON app_stats.job_id = j.id
                LEFT JOIN (
                    SELECT reference_id,
                           COUNT(*) AS total_forms,
                           SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_forms,
                           SUM(COALESCE(submissions_count, 0)) AS form_submissions
                    FROM (
                        SELECT pfl.id, pfl.reference_id, pfl.status, COUNT(pfs.id) AS submissions_count
                        FROM hrms_public_form_links pfl
                        LEFT JOIN hrms_public_form_submissions pfs ON pfs.form_link_id = pfl.id AND pfs.brand_id = pfl.brand_id
                        WHERE pfl.brand_id = ? AND pfl.form_type = 'candidate_application' AND pfl.reference_type = 'job'
                        GROUP BY pfl.id, pfl.reference_id, pfl.status
                    ) form_rows
                    GROUP BY reference_id
                ) form_stats ON form_stats.reference_id = j.id
                WHERE {$where}
                ORDER BY FIELD(j.status, 'open','draft','paused','closed','cancelled'), j.created_at DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId, $brandId);

        $rows = $this->fetchAll($sql, $params);
        $sourceCounts = $this->getJobSourceLinkCounts($brandId, $rows);
        foreach ($rows as &$row) {
            $openings = (int) ($row['openings'] ?? 0);
            $hired = (int) ($row['hired_count'] ?? 0);
            $jobId = (int) ($row['id'] ?? 0);
            $row['remaining_count'] = max(0, $openings - $hired);
            $row['source_links_count'] = isset($sourceCounts[$jobId]) ? (int) $sourceCounts[$jobId] : 0;
        }
        unset($row);

        return $rows;
    }

public function getJobById($brandId, int $jobId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $jobId <= 0) {
            return array();
        }

        $rows = $this->getJobs($brandId, array('limit' => 150));
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $jobId) {
                return $row;
            }
        }

        return array();
    }

private function getJobSourceLinkCounts($brandId, array $jobs): array
    {
        if (!$this->tableExists('hrms_talent_job_source_links')) {
            return array();
        }
        $ids = array();
        foreach ($jobs as $job) {
            $id = (int) ($job['id'] ?? 0);
            if ($id > 0) { $ids[$id] = $id; }
        }
        if (empty($ids)) {
            return array();
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $params = array_merge(array($brandId), array_values($ids));
        $rows = $this->fetchAll(
            "SELECT job_id, COUNT(*) AS total
             FROM hrms_talent_job_source_links
             WHERE brand_id = ? AND status = 'active' AND job_id IN ({$placeholders})
             GROUP BY job_id",
            $params
        );
        $map = array();
        foreach ($rows as $row) {
            $map[(int) ($row['job_id'] ?? 0)] = (int) ($row['total'] ?? 0);
        }
        return $map;
    }

public function getPublicForms($brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 50, 50, 150);
        $status = $this->safeString($filters['status'] ?? '');

        $where = "pfl.brand_id = ? AND pfl.form_type = 'candidate_application'";
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND pfl.status = ?';
            $params[] = $status;
        }

        $titleColumn = $this->hasColumn('hrms_public_form_links', 'form_title') ? 'pfl.form_title' : "NULL AS form_title";
        $descriptionColumn = $this->hasColumn('hrms_public_form_links', 'form_description') ? 'pfl.form_description' : "NULL AS form_description";
        $schemaColumn = $this->hasColumn('hrms_public_form_links', 'form_schema_json') ? 'pfl.form_schema_json' : "NULL AS form_schema_json";
        $reusableColumn = $this->hasColumn('hrms_public_form_links', 'is_reusable') ? 'pfl.is_reusable' : "1 AS is_reusable";
        $maxColumn = $this->hasColumn('hrms_public_form_links', 'max_submissions') ? 'pfl.max_submissions' : "NULL AS max_submissions";

        $sql = "SELECT pfl.*, {$titleColumn}, {$descriptionColumn}, {$schemaColumn}, {$reusableColumn}, {$maxColumn},
                       j.job_title,
                       u.display_name AS employee_name,
                       COALESCE(sub_stats.submissions_count, 0) AS submissions_count,
                       COALESCE(sub_stats.pending_submissions, 0) AS pending_submissions
                FROM hrms_public_form_links pfl
                LEFT JOIN hrms_recruitment_jobs j ON j.id = pfl.reference_id AND j.brand_id = pfl.brand_id AND pfl.reference_type = 'job'
                LEFT JOIN hrms_users u ON u.id = pfl.reference_id AND u.brand_id = pfl.brand_id AND pfl.reference_type = 'employee'
                LEFT JOIN (
                    SELECT form_link_id,
                           COUNT(*) AS submissions_count,
                           SUM(CASE WHEN status IN ('submitted','under_review') THEN 1 ELSE 0 END) AS pending_submissions
                    FROM hrms_public_form_submissions
                    WHERE brand_id = ?
                    GROUP BY form_link_id
                ) sub_stats ON sub_stats.form_link_id = pfl.id
                WHERE {$where}
                ORDER BY FIELD(pfl.status, 'active','submitted','expired','cancelled'), pfl.created_at DESC
                LIMIT {$limit}";

        array_unshift($params, $brandId);
        $rows = $this->fetchAll($sql, $params);

        foreach ($rows as &$row) {
            $row['schema_summary'] = $this->summarizeFormSchema((string) ($row['form_schema_json'] ?? ''));
        }
        unset($row);

        return $rows;
    }

public function getPublicFormSubmissions($brandId, array $filters = array()): array
    {
        $limit = $this->safeLimit($filters['limit'] ?? 40, 40, 120);
        $status = $this->safeString($filters['status'] ?? '');

        $where = "pfs.brand_id = ? AND COALESCE(pfs.form_type, pfl.form_type) = 'candidate_application'";
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND pfs.status = ?';
            $params[] = $status;
        }

        $titleColumn = $this->hasColumn('hrms_public_form_links', 'form_title') ? 'pfl.form_title' : "NULL AS form_title";

        $sql = "SELECT pfs.*, {$titleColumn}, pfl.form_type AS link_form_type, pfl.reference_type AS link_reference_type,
                       j.job_title,
                       u.display_name AS employee_name
                FROM hrms_public_form_submissions pfs
                LEFT JOIN hrms_public_form_links pfl ON pfl.id = pfs.form_link_id AND pfl.brand_id = pfs.brand_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = COALESCE(pfs.reference_id, pfl.reference_id) AND j.brand_id = pfs.brand_id AND COALESCE(pfs.reference_type, pfl.reference_type) = 'job'
                LEFT JOIN hrms_users u ON u.id = COALESCE(pfs.reference_id, pfl.reference_id) AND u.brand_id = pfs.brand_id AND COALESCE(pfs.reference_type, pfl.reference_type) = 'employee'
                WHERE {$where}
                ORDER BY pfs.created_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, $params);
    }

public function createPublicFormLink($brandId, int $actorUserId, array $payload): array
    {
        $formType = $this->pickValue($payload['form_type'] ?? 'candidate_application', array('candidate_application','employee_intake','employee_profile_sync','onboarding_details','exit_details'), 'candidate_application');
        $relationMode = $this->pickValue($payload['relation_mode'] ?? 'single_job', array('single_job','multi_job','general','employee'), 'single_job');
        $referenceType = $this->safeString($payload['reference_type'] ?? '');
        $referenceId = (int) ($payload['reference_id'] ?? 0);
        $jobIds = $this->normalizeIdList($payload['job_ids'] ?? array());

        if ($formType === 'candidate_application') {
            if ($relationMode === 'multi_job') {
                if (empty($jobIds)) {
                    throw new \InvalidArgumentException('Select at least one job opening for a multi-job candidate form.');
                }
                $referenceType = 'job_group';
                $referenceId = 0;
            } elseif ($relationMode === 'general') {
                $referenceType = 'general';
                $referenceId = 0;
            } else {
                $referenceType = 'job';
                if ($referenceId <= 0 && !empty($jobIds)) {
                    $referenceId = (int) $jobIds[0];
                }
                if ($referenceId <= 0) {
                    throw new \InvalidArgumentException('Select a job opening for this candidate form.');
                }
                $jobIds = array($referenceId);
            }
        } elseif ($formType === 'employee_profile_sync') {
            $referenceType = 'employee';
            if ($referenceId <= 0) {
                throw new \InvalidArgumentException('Select an employee for employee verification form.');
            }
        } elseif ($formType === 'employee_intake') {
            $referenceType = 'employee_intake';
            $referenceId = 0;
            $relationMode = 'general';

            $prefillEmail = trim((string) ($payload['prefill_email'] ?? ($payload['email'] ?? '')));
            $prefillMobile = trim((string) ($payload['prefill_mobile'] ?? ($payload['mobile'] ?? '')));
            $intendedBranchId = \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['intended_branch_id'] ?? '');
            $intendedDepartmentId = (int) ($payload['intended_department_id'] ?? 0);
            $intendedDesignationId = (int) ($payload['intended_designation_id'] ?? 0);
            $intendedJoiningDate = $this->dateOrNull($payload['intended_joining_date'] ?? null);

            if ($prefillEmail === '') {
                throw new \InvalidArgumentException('Enter the employee eFactor registered email before generating the intake link.');
            }
            if (!filter_var($prefillEmail, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('Enter a valid employee email.');
            }
            if ($intendedBranchId === '' || $intendedDepartmentId <= 0 || $intendedDesignationId <= 0 || $intendedJoiningDate === null) {
                throw new \InvalidArgumentException('Select branch, department, designation, and expected joining date before generating the intake link.');
            }

            $employeeModel = new HRMSEmployeeModel();
            $efactorCheck = $employeeModel->verifyEfactorUser($brandId, array(
                'email' => $prefillEmail,
                'mobile' => $prefillMobile,
                'factor_user_id' => (int) ($payload['factor_user_id'] ?? ($payload['efactor_user_id'] ?? 0)),
            ));

            if (empty($efactorCheck['found'])) {
                throw new \InvalidArgumentException('This person is not registered in eFactor yet. Register them in eFactor first, then generate the employee intake form link.');
            }
            if (empty($efactorCheck['usable'])) {
                throw new \InvalidArgumentException('The matched eFactor user is inactive, deleted, or login-disabled. Activate the eFactor user before creating an intake link.');
            }
            if (!empty($efactorCheck['duplicate'])) {
                throw new \InvalidArgumentException('This eFactor user is already linked to an HRMS employee. Use Employee List instead of creating a new intake link.');
            }

            $payload['verified_factor_user_id'] = (int) ($efactorCheck['user']['id'] ?? 0);
            $payload['verified_factor_email'] = (string) ($efactorCheck['user']['email'] ?? $prefillEmail);
            $payload['verified_factor_mobile'] = (string) ($efactorCheck['user']['phone'] ?? $prefillMobile);
        } else {
            $referenceType = $referenceType !== '' ? $referenceType : 'general';
        }

        $token = bin2hex(random_bytes(32));
        $now = $this->now();

        $schema = $payload['form_schema'] ?? null;
        if (!is_array($schema)) {
            $schema = $this->getDefaultFormSchema($formType);
        }

        if ($formType === 'candidate_application') {
            $schema['mode'] = $relationMode;
            $schema['job_ids'] = $jobIds;
            $schema['allow_candidate_job_selection'] = ($relationMode === 'multi_job');
            if ($relationMode === 'multi_job') {
                $schema['fields'] = $this->prependJobSelectionField($brandId, $jobIds, $schema['fields'] ?? array());
            }
        }

        if ($formType === 'employee_intake') {
            $schema['intake_context'] = array(
                'factor_user_id' => !empty($payload['verified_factor_user_id']) ? (int) $payload['verified_factor_user_id'] : null,
                'prefill_email' => $this->nullIfEmpty($payload['verified_factor_email'] ?? ($payload['prefill_email'] ?? '')),
                'prefill_mobile' => $this->nullIfEmpty($payload['verified_factor_mobile'] ?? ($payload['prefill_mobile'] ?? '')),
                'intended_branch_id' => \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['intended_branch_id'] ?? '') ?: null,
                'intended_department_id' => !empty($payload['intended_department_id']) ? (int) $payload['intended_department_id'] : null,
                'intended_designation_id' => !empty($payload['intended_designation_id']) ? (int) $payload['intended_designation_id'] : null,
                'intended_joining_date' => $this->dateOrNull($payload['intended_joining_date'] ?? null),
                'efactor_verified_before_link' => true,
            );
        }

        $expiresAt = $this->dateTimeOrNull($payload['expires_at'] ?? null);
        if ($expiresAt === null) {
            if ($formType === 'employee_intake') {
                throw new \InvalidArgumentException('Select an expiry date before generating the employee intake link.');
            }
            $expiresAt = date('Y-m-d H:i:s', strtotime('+30 days'));
        }

        $data = array(
            'brand_id' => $brandId,
            'form_type' => $formType,
            'reference_type' => $referenceType !== '' ? $referenceType : null,
            'reference_id' => $referenceId > 0 ? $referenceId : null,
            'token' => $token,
            'status' => 'active',
            'expires_at' => $expiresAt,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $now,
            'updated_at' => $now,
        );

        if ($this->hasColumn('hrms_public_form_links', 'form_title')) {
            $data['form_title'] = $this->valueOrFallback($payload['form_title'] ?? '', $this->defaultFormTitle($formType));
        }
        if ($this->hasColumn('hrms_public_form_links', 'form_description')) {
            $data['form_description'] = $this->nullIfEmpty($payload['form_description'] ?? '');
        }
        if ($this->hasColumn('hrms_public_form_links', 'form_schema_json')) {
            $data['form_schema_json'] = json_encode($schema);
        }
        if ($this->hasColumn('hrms_public_form_links', 'is_reusable')) {
            $data['is_reusable'] = in_array($formType, array('employee_profile_sync', 'employee_intake'), true) ? 0 : (isset($payload['is_reusable']) ? (int) !empty($payload['is_reusable']) : 1);
        }
        if ($this->hasColumn('hrms_public_form_links', 'max_submissions')) {
            $data['max_submissions'] = !empty($payload['max_submissions']) ? (int) $payload['max_submissions'] : null;
        }

        $id = $this->insertRow('hrms_public_form_links', $data);
        if ($id <= 0) {
            throw new \RuntimeException('Unable to generate public form link.');
        }

        return array(
            'id' => $id,
            'token' => $token,
            'form_type' => $formType,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'job_ids' => $jobIds,
            'form_schema' => $schema,
        );
    }

public function getPublicFormEmailInvites($brandId, array $filters = array()): array
    {
        if (!$this->tableExists('hrms_public_form_email_invites')) {
            return array();
        }

        $limit = $this->safeLimit($filters['limit'] ?? 60, 60, 150);
        $status = $this->safeString($filters['mail_status'] ?? ($filters['status'] ?? ''));
        $q = $this->safeString($filters['q'] ?? '');

        $where = 'i.brand_id = ?';
        $params = array($brandId);

        if ($status !== '') {
            $where .= ' AND i.mail_status = ?';
            $params[] = $status;
        }

        if ($q !== '') {
            $where .= ' AND (i.recipient_name LIKE ? OR i.recipient_email LIKE ? OR j.job_title LIKE ? OR pfl.form_title LIKE ?)';
            $like = '%' . $q . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql = "SELECT i.*, pfl.token, pfl.status AS form_link_status, pfl.form_type, pfl.form_title, pfl.expires_at AS link_expires_at,
                       j.job_title,
                       c.display_name AS candidate_name
                FROM hrms_public_form_email_invites i
                LEFT JOIN hrms_public_form_links pfl ON pfl.id = i.form_link_id AND pfl.brand_id = i.brand_id
                LEFT JOIN hrms_recruitment_jobs j ON j.id = i.job_id AND j.brand_id = i.brand_id
                LEFT JOIN hrms_recruitment_candidates c ON c.id = i.candidate_id AND c.brand_id = i.brand_id
                WHERE {$where}
                ORDER BY FIELD(i.mail_status, 'failed','pending','queued','sent','reminded','submitted','expired','cancelled'), i.created_at DESC
                LIMIT {$limit}";

        return $this->fetchAll($sql, $params);
    }

public function sendPublicFormEmailInvite($brandId, int $actorUserId, array $payload): array
    {
        if (!$this->tableExists('hrms_public_form_email_invites')) {
            throw new \InvalidArgumentException('Email invite table is missing. Run hrms_talent_form_email_patch.sql first.');
        }

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $actorUserId <= 0) {
            throw new \InvalidArgumentException('Invalid HRMS login context.');
        }

        $recipientEmail = trim((string) ($payload['recipient_email'] ?? ($payload['email'] ?? '')));
        $recipientName = $this->valueOrFallback($payload['recipient_name'] ?? ($payload['candidate_name'] ?? ''), 'Candidate');
        $recipientMobile = $this->nullIfEmpty($payload['recipient_mobile'] ?? ($payload['mobile'] ?? ''));
        $formType = 'candidate_application';
        $jobId = (int) ($payload['job_id'] ?? ($payload['reference_id'] ?? 0));
        $candidateId = (int) ($payload['candidate_id'] ?? 0);

        if ($recipientEmail === '' || !filter_var($recipientEmail, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Enter a valid candidate email address.');
        }

        $cfg = new \Config\HRMSRecruitmentEmail();
        $expiresAt = $this->dateTimeOrNull($payload['expires_at'] ?? null);
        if ($expiresAt === null) {
            $days = isset($cfg->candidateFormLinkDays) ? max(1, (int) $cfg->candidateFormLinkDays) : 7;
            $expiresAt = date('Y-m-d H:i:s', strtotime('+' . $days . ' days'));
        }

        $job = array();
        if ($jobId > 0) {
            $job = $this->getJobById($brandId, $jobId);
            if (empty($job)) {
                throw new \InvalidArgumentException('Selected job opening was not found.');
            }
        }

        $formTitle = $this->valueOrFallback(
            $payload['form_title'] ?? '',
            $formType === 'candidate_application'
                ? (($job['job_title'] ?? '') !== '' ? (($job['job_title'] ?? '') . ' Application') : 'Candidate Application Form')
                : $this->defaultFormTitle($formType)
        );

        $formDescription = $this->valueOrFallback(
            $payload['form_description'] ?? '',
            $formType === 'candidate_application'
                ? 'Please complete this secure candidate form. HR will review your submitted details.'
                : 'Please complete this secure HR form. HR will review your submitted details.'
        );

        $formSchema = $payload['form_schema'] ?? null;
        if (!is_array($formSchema)) {
            $template = $this->getCandidateFormTemplate($brandId);
            $formSchema = is_array($template['schema'] ?? null) ? $template['schema'] : $this->getDefaultFormSchema('candidate_application');
        }

        $linkPayload = array(
            'form_type' => 'candidate_application',
            'relation_mode' => $jobId > 0 ? 'single_job' : 'general',
            'reference_type' => $jobId > 0 ? 'job' : 'general',
            'reference_id' => $jobId > 0 ? $jobId : 0,
            'job_ids' => $jobId > 0 ? array($jobId) : array(),
            'form_title' => $formTitle,
            'form_description' => $formDescription,
            'expires_at' => $expiresAt,
            'max_submissions' => 1,
            'is_reusable' => 0,
            'form_schema' => $formSchema,
        );

        $link = $this->createPublicFormLink($brandId, $actorUserId, $linkPayload);
        $formLinkId = (int) ($link['id'] ?? 0);
        $token = (string) ($link['token'] ?? '');
        if ($formLinkId <= 0 || $token === '') {
            throw new \RuntimeException('Unable to generate public candidate form link.');
        }

        $publicUrl = $this->publicRecruitmentFormUrl($token);
        $subject = $this->normalizeRecruitmentFormEmailSubject(
            $payload['email_subject'] ?? '',
            $formType,
            (string) ($job['job_title'] ?? '')
        );

        $bodyHtml = $this->buildRecruitmentFormEmailBody(array(
            'recipient_name' => $recipientName,
            'recipient_email' => $recipientEmail,
            'job_title' => (string) ($job['job_title'] ?? ''),
            'form_title' => $formTitle,
            'form_description' => $formDescription,
            'public_url' => $publicUrl,
            'expires_at' => $expiresAt,
            'custom_note' => $payload['email_note'] ?? '',
        ));

        $now = $this->now();
        $inviteId = $this->insertRow('hrms_public_form_email_invites', array(
            'brand_id' => $brandId,
            'form_link_id' => $formLinkId,
            'candidate_id' => $candidateId > 0 ? $candidateId : null,
            'job_id' => $jobId > 0 ? $jobId : null,
            'reference_type' => $jobId > 0 ? 'job' : 'general',
            'reference_id' => $jobId > 0 ? $jobId : null,
            'recipient_name' => $recipientName,
            'recipient_email' => $recipientEmail,
            'recipient_mobile' => $recipientMobile,
            'email_subject' => $subject,
            'email_body_html' => $bodyHtml,
            'public_url' => $publicUrl,
            'mail_status' => 'pending',
            'send_attempts' => 0,
            'expires_at' => $expiresAt,
            'created_by_user_id' => $actorUserId,
            'created_at' => $now,
            'updated_at' => $now,
        ));

        if ($inviteId <= 0) {
            throw new \RuntimeException('Unable to create email invite tracking row.');
        }

        $sent = $this->sendRecruitmentEmail($recipientEmail, $recipientName, $subject, $bodyHtml, $publicUrl, array(
            'brand_id' => $brandId,
            'reference_type' => 'public_form_email_invite',
            'reference_id' => $formLinkId,
            'invite_id' => $inviteId,
            'actor_user_id' => $actorUserId,
        ));
        $mailStatus = !empty($sent['success']) ? 'sent' : 'failed';
        $updateData = $this->emailInviteUpdateData($sent, $mailStatus, $now);
        $updateData['send_attempts'] = 1;
        $this->updateRows('hrms_public_form_email_invites', $updateData, array('id' => $inviteId, 'brand_id' => $brandId));

        $this->createTimeline(
            $brandId,
            'public_form_email_invite',
            $inviteId,
            !empty($sent['success']) ? 'public_form.email_sent' : 'public_form.email_failed',
            !empty($sent['success']) ? 'Candidate form email sent' : 'Candidate form email failed',
            'Public form invitation email for ' . $recipientEmail . (!empty($job['job_title']) ? (' · ' . $job['job_title']) : '') . '.',
            $actorUserId
        );

        $invite = $this->getPublicFormEmailInviteById($brandId, $inviteId);
        $invite['send_result'] = $sent;
        return $invite;
    }

public function resendPublicFormEmailInvite($brandId, int $inviteId, int $actorUserId): array
    {
        $invite = $this->requirePublicFormEmailInvite($brandId, $inviteId);
        $status = (string) ($invite['mail_status'] ?? '');

        if (in_array($status, array('submitted','cancelled','expired'), true)) {
            throw new \InvalidArgumentException('This invite is already ' . str_replace('_', ' ', $status) . ' and cannot be resent.');
        }

        if ((string) ($invite['form_link_status'] ?? '') !== 'active') {
            throw new \InvalidArgumentException('The linked public form is not active. Generate a new invite.');
        }

        $publicUrl = trim((string) ($invite['public_url'] ?? ''));
        if ($publicUrl === '' && !empty($invite['token'])) {
            $publicUrl = $this->publicRecruitmentFormUrl((string) $invite['token']);
        }

        $formType = (string) ($invite['form_type'] ?? 'candidate_application');
        $subject = $this->normalizeRecruitmentFormEmailSubject(
            $invite['email_subject'] ?? '',
            $formType,
            (string) ($invite['job_title'] ?? '')
        );
        $body = $this->buildRecruitmentFormEmailBody(array(
            'recipient_name' => $invite['recipient_name'] ?? 'Candidate',
            'recipient_email' => $invite['recipient_email'] ?? '',
            'job_title' => $invite['job_title'] ?? '',
            'form_title' => $invite['form_title'] ?? 'Candidate Form',
            'form_description' => 'Please complete this candidate form. HR will review your submitted details.',
            'public_url' => $publicUrl,
            'expires_at' => $invite['expires_at'] ?? ($invite['link_expires_at'] ?? ''),
            'custom_note' => '',
        ));

        $sent = $this->sendRecruitmentEmail(
            (string) ($invite['recipient_email'] ?? ''),
            (string) ($invite['recipient_name'] ?? 'Candidate'),
            $subject,
            $body,
            $publicUrl,
            array(
                'brand_id' => $brandId,
                'reference_type' => 'public_form_email_invite_resend',
                'reference_id' => (int) ($invite['form_link_id'] ?? 0),
                'invite_id' => $inviteId,
                'actor_user_id' => $actorUserId,
            )
        );

        $attempts = (int) ($invite['send_attempts'] ?? 0) + 1;
        $resendNow = $this->now();
        $updateData = $this->emailInviteUpdateData($sent, !empty($sent['success']) ? 'sent' : 'failed', $resendNow);
        $updateData['send_attempts'] = $attempts;
        $updateData['email_subject'] = $subject;
        $updateData['email_body_html'] = $body;
        if (empty($sent['success'])) {
            $updateData['sent_at'] = $invite['sent_at'] ?? null;
        }
        $this->updateRows('hrms_public_form_email_invites', $updateData, array('id' => $inviteId, 'brand_id' => $brandId));

        $this->createTimeline(
            $brandId,
            'public_form_email_invite',
            $inviteId,
            !empty($sent['success']) ? 'public_form.email_resent' : 'public_form.email_resend_failed',
            !empty($sent['success']) ? 'Candidate form email resent' : 'Candidate form resend failed',
            'Public form invitation email resent to ' . (string) ($invite['recipient_email'] ?? '') . '.',
            $actorUserId
        );

        $row = $this->getPublicFormEmailInviteById($brandId, $inviteId);
        $row['send_result'] = $sent;
        return $row;
    }

public function cancelPublicFormEmailInvite($brandId, int $inviteId, int $actorUserId): array
    {
        $invite = $this->requirePublicFormEmailInvite($brandId, $inviteId);
        if ((string) ($invite['mail_status'] ?? '') === 'submitted') {
            throw new \InvalidArgumentException('Submitted invites cannot be cancelled.');
        }

        $now = $this->now();
        $this->updateRows('hrms_public_form_email_invites', array(
            'mail_status' => 'cancelled',
            'cancelled_at' => $now,
            'updated_at' => $now,
        ), array('id' => $inviteId, 'brand_id' => $brandId));

        $formLinkId = (int) ($invite['form_link_id'] ?? 0);
        if ($formLinkId > 0) {
            $this->updateRows('hrms_public_form_links', array(
                'status' => 'cancelled',
                'updated_at' => $now,
            ), array('id' => $formLinkId, 'brand_id' => $brandId, 'status' => 'active'));
        }

        $this->createTimeline(
            $brandId,
            'public_form_email_invite',
            $inviteId,
            'public_form.email_invite_cancelled',
            'Candidate form email invite cancelled',
            'Public form invitation email cancelled for ' . (string) ($invite['recipient_email'] ?? '') . '.',
            $actorUserId
        );

        return $this->getPublicFormEmailInviteById($brandId, $inviteId);
    }

public function getPublicFormEmailInviteById($brandId, int $inviteId): array
    {
        if (!$this->tableExists('hrms_public_form_email_invites') || $inviteId <= 0) {
            return array();
        }

        return $this->fetchOne(
            "SELECT i.*, pfl.token, pfl.status AS form_link_status, pfl.form_type, pfl.form_title, pfl.expires_at AS link_expires_at,
                    j.job_title, c.display_name AS candidate_name
             FROM hrms_public_form_email_invites i
             LEFT JOIN hrms_public_form_links pfl ON pfl.id = i.form_link_id AND pfl.brand_id = i.brand_id
             LEFT JOIN hrms_recruitment_jobs j ON j.id = i.job_id AND j.brand_id = i.brand_id
             LEFT JOIN hrms_recruitment_candidates c ON c.id = i.candidate_id AND c.brand_id = i.brand_id
             WHERE i.brand_id = ? AND i.id = ?
             LIMIT 1",
            array($brandId, $inviteId)
        );
    }

private function requirePublicFormEmailInvite($brandId, int $inviteId): array
    {
        $row = $this->getPublicFormEmailInviteById($brandId, $inviteId);
        if (empty($row)) {
            throw new \InvalidArgumentException('Email invite was not found.');
        }
        return $row;
    }

private function publicRecruitmentFormUrl(string $token): string
    {
        if (function_exists('site_url')) {
            return site_url('hrms/public/recruitment/form/' . rawurlencode($token));
        }
        $cfg = new \Config\HRMSRecruitmentEmail();
        $base = trim((string) ($cfg->publicBaseUrl ?? ''));
        if ($base === '') {
            $base = 'http://localhost/index.php';
        }
        return rtrim($base, '/') . '/hrms/public/recruitment/form/' . rawurlencode($token);
    }

private function recruitmentEmailTransportConfig(): array
    {
        $cfg = new \Config\HRMSRecruitmentEmail();
        $keys = array(
            'protocol','SMTPHost','SMTPUser','SMTPPass','SMTPPort','SMTPTimeout','SMTPKeepAlive','SMTPCrypto',
            'mailType','charset','wordWrap','wrapChars','validate','priority','CRLF','newline','BCCBatchMode','BCCBatchSize','SMTPOptions'
        );
        $config = array();
        foreach ($keys as $key) {
            if (isset($cfg->{$key})) {
                $config[$key] = $cfg->{$key};
            }
        }
        return $config;
    }

private function sendRecruitmentEmail(string $to, string $toName, string $subject, string $bodyHtml, string $publicUrl = '', array $context = array()): array
    {
        $to = trim($to);
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Recipient email is missing or invalid.');
        }

        $cfg = new \Config\HRMSRecruitmentEmail();
        $fromEmail = trim((string) ($cfg->fromEmail ?? ''));
        $fromName = trim((string) ($cfg->fromName ?? 'HR Team'));
        $replyToEmail = trim((string) ($cfg->replyToEmail ?? $fromEmail));
        $replyToName = trim((string) ($cfg->replyToName ?? $fromName));
        $transportSource = 'codeigniter_email_smtp';

        if ($fromEmail === '' || trim((string) ($cfg->SMTPUser ?? '')) === '' || trim((string) ($cfg->SMTPPass ?? '')) === '') {
            $result = array(
                'success' => false,
                'message' => 'Recruitment email SMTP configuration is incomplete.',
                'from_email' => $fromEmail,
                'reply_to_email' => $replyToEmail,
                'transport_source' => $transportSource,
                'smtp_debug' => 'Missing fromEmail, SMTPUser, or SMTPPass in Config\\HRMSRecruitmentEmail.',
            );
            $this->logRecruitmentEmailAttempt($context, $to, $subject, $result);
            return $result;
        }

        try {
            $email = \Config\Services::email(null, false);
            $email->initialize($this->recruitmentEmailTransportConfig());
            $email->clear(true);

            if (method_exists($email, 'setNewline')) {
                $email->setNewline("\r\n");
            }
            if (method_exists($email, 'setCRLF')) {
                $email->setCRLF("\r\n");
            }

            $email->setFrom($fromEmail, $fromName !== '' ? $fromName : 'HR Team');
            $email->setReplyTo($replyToEmail !== '' ? $replyToEmail : $fromEmail, $replyToName !== '' ? $replyToName : $fromName);
            $email->setTo($to);
            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage($bodyHtml);

            if (method_exists($email, 'setAltMessage')) {
                $plain = trim(strip_tags(str_replace(array('<br>', '<br/>', '<br />'), "\n", $bodyHtml)));
                if ($publicUrl !== '') {
                    $plain .= "\n\nSecure form link:\n" . $publicUrl;
                }
                $email->setAltMessage($plain);
            }

            if (!$email->send(false)) {
                $debug = $this->cleanEmailDebug((string) $email->printDebugger(array('headers', 'subject')));
                if ($debug === '') {
                    $debug = 'Email send failed. Check SMTP credentials, Gmail app password, TLS/587 access, sender username, and outbound SMTP access.';
                }
                $result = array(
                    'success' => false,
                    'message' => substr($debug, 0, 900),
                    'from_email' => $fromEmail,
                    'reply_to_email' => $replyToEmail,
                    'transport_source' => $transportSource,
                    'smtp_debug' => substr($debug, 0, 5000),
                );
                $this->logRecruitmentEmailAttempt($context, $to, $subject, $result);
                return $result;
            }

            $debug = $this->cleanEmailDebug((string) $email->printDebugger(array('headers', 'subject')));
            $email->clear(true);

            $result = array(
                'success' => true,
                'message' => 'Email accepted by SMTP transport.',
                'from_email' => $fromEmail,
                'reply_to_email' => $replyToEmail,
                'transport_source' => $transportSource,
                'smtp_debug' => substr($debug !== '' ? $debug : 'SMTP transport returned success. Delivery inbox placement is controlled by the recipient mail provider.', 0, 5000),
            );
            $this->logRecruitmentEmailAttempt($context, $to, $subject, $result);
            return $result;
        } catch (\Throwable $e) {
            $result = array(
                'success' => false,
                'message' => $e->getMessage(),
                'from_email' => $fromEmail,
                'reply_to_email' => $replyToEmail,
                'transport_source' => $transportSource,
                'smtp_debug' => $e->getMessage(),
            );
            $this->logRecruitmentEmailAttempt($context, $to, $subject, $result);
            return $result;
        }
    }

private function cleanEmailDebug(string $debug): string
    {
        $debug = strip_tags($debug);
        $debug = preg_replace('/\s+/', ' ', $debug);
        return trim((string) $debug);
    }

private function logRecruitmentEmailAttempt(array $context, string $to, string $subject, array $result): void
    {
        if (!$this->tableExists('hrms_talent_email_logs')) {
            return;
        }

        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($context['brand_id'] ?? '');
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return;
        }

        $this->insertRow('hrms_talent_email_logs', array(
            'brand_id' => $brandId,
            'reference_type' => $context['reference_type'] ?? null,
            'reference_id' => !empty($context['reference_id']) ? (int) $context['reference_id'] : null,
            'invite_id' => !empty($context['invite_id']) ? (int) $context['invite_id'] : null,
            'recipient_email' => $to,
            'email_subject' => $subject,
            'from_email' => $result['from_email'] ?? null,
            'reply_to_email' => $result['reply_to_email'] ?? null,
            'transport_source' => $result['transport_source'] ?? null,
            'send_status' => !empty($result['success']) ? 'success' : 'failed',
            'send_message' => substr((string) ($result['message'] ?? ''), 0, 600),
            'smtp_debug' => substr((string) ($result['smtp_debug'] ?? ''), 0, 5000),
            'context_json' => json_encode($context),
            'created_by_user_id' => !empty($context['actor_user_id']) ? (int) $context['actor_user_id'] : null,
            'created_at' => $this->now(),
        ));
    }

private function emailInviteUpdateData(array $sent, string $status, ?string $sentAt): array
    {
        $data = array(
            'mail_status' => $status,
            'mail_error' => !empty($sent['success']) ? null : substr((string) ($sent['message'] ?? 'Email send failed.'), 0, 1000),
            'sent_at' => !empty($sent['success']) ? $sentAt : null,
            'updated_at' => $this->now(),
        );

        $optional = array(
            'from_email' => $sent['from_email'] ?? null,
            'reply_to_email' => $sent['reply_to_email'] ?? null,
            'transport_source' => $sent['transport_source'] ?? null,
            'smtp_debug' => $sent['smtp_debug'] ?? null,
            'last_send_message' => $sent['message'] ?? null,
            'last_debug_at' => $this->now(),
        );

        foreach ($optional as $column => $value) {
            if ($this->hasColumn('hrms_public_form_email_invites', $column)) {
                $data[$column] = $value;
            }
        }

        return $data;
    }

private function normalizeRecruitmentFormEmailSubject($input, string $formType, string $jobTitle = ''): string
    {
        $subject = trim((string) $input);
        $jobTitle = trim($jobTitle);
        $default = $formType === 'candidate_application'
            ? 'Complete your application form' . ($jobTitle !== '' ? ' for ' . $jobTitle : '')
            : 'Complete your HR details form';

        $lower = strtolower($subject);
        $weakSubjects = array('test','testing','sdf','asdf','dfg','mail','email','form','candidate','candidate form','hello','hi','sample');
        $hasMeaningfulText = (bool) preg_match('/[a-zA-Z]{3,}/', $subject);

        if ($subject === '' || strlen($subject) < 12 || in_array($lower, $weakSubjects, true) || !$hasMeaningfulText) {
            return $default;
        }

        return substr($subject, 0, 180);
    }

private function buildRecruitmentFormEmailBody(array $data): string
    {
        $candidateName = htmlspecialchars((string) ($data['recipient_name'] ?? 'Candidate'), ENT_QUOTES, 'UTF-8');
        $jobTitleRaw = trim((string) ($data['job_title'] ?? ''));
        $jobTitle = htmlspecialchars($jobTitleRaw, ENT_QUOTES, 'UTF-8');
        $formTitle = htmlspecialchars((string) ($data['form_title'] ?? 'Candidate Form'), ENT_QUOTES, 'UTF-8');
        $publicUrlRaw = trim((string) ($data['public_url'] ?? ''));
        $publicUrl = htmlspecialchars($publicUrlRaw, ENT_QUOTES, 'UTF-8');
        $expiresAt = htmlspecialchars((string) ($data['expires_at'] ?? ''), ENT_QUOTES, 'UTF-8');
        $customNoteRaw = trim((string) ($data['custom_note'] ?? ''));
        $isLocalUrl = (bool) preg_match('#^https?://(localhost|127\.0\.0\.1|\[::1\])#i', $publicUrlRaw);

        // Keep the normal candidate email close to the known-working diagnostic email.
        // Rich CTA buttons/gradient templates can be reintroduced after delivery is stable.
        $customNoteHtml = '';
        if ($customNoteRaw !== '' && strlen($customNoteRaw) >= 10) {
            $customNoteHtml = '<p style="margin:12px 0 0;color:#475569;font-size:14px;line-height:1.7;">HR note: ' . nl2br(htmlspecialchars($customNoteRaw, ENT_QUOTES, 'UTF-8')) . '</p>';
        }

        $positionLine = $jobTitle !== ''
            ? '<p style="margin:10px 0 0;color:#475569;font-size:14px;line-height:1.7;">Position: <strong style="font-weight:600;color:#0f172a;">' . $jobTitle . '</strong></p>'
            : '';

        $linkBlock = '';
        if ($publicUrl !== '') {
            $localNote = $isLocalUrl
                ? '<span style="display:block;margin-top:8px;color:#64748b;font-size:12px;line-height:1.6;">Local testing note: this button/link opens only on the HRMS machine where localhost is running.</span>'
                : '';

            // Keep the template simple for Gmail delivery, but use a real CTA button.
            // A visible fallback link is kept because some email clients block buttons.
            $linkBlock = '<div style="margin:18px 0 0;padding:14px;border:1px solid #d8e7dd;border-radius:8px;background:#f8fafc;">'
                . '<a href="' . $publicUrl . '" target="_blank" rel="noopener" style="display:inline-block;padding:10px 14px;border-radius:6px;background:#00966c;color:#ffffff;text-decoration:none;font-size:14px;font-weight:600;line-height:1.2;">Open Form</a>'
                . '<span style="display:block;margin-top:12px;color:#64748b;font-size:12px;line-height:1.6;">If the button does not open, copy and paste this link into your browser:</span>'
                . '<span style="display:block;margin-top:5px;word-break:break-all;color:#334155;font-size:13px;line-height:1.7;">' . $publicUrl . '</span>'
                . $localNote
                . '</div>';
        }

        $expiryLine = $expiresAt !== ''
            ? '<p style="margin:12px 0 0;color:#64748b;font-size:12px;line-height:1.6;">This link expires on: ' . $expiresAt . '</p>'
            : '';

        return '<div style="margin:0;padding:0;background:#f6fbf8;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
            . '<div style="max-width:620px;margin:0 auto;padding:24px 16px;">'
            . '<div style="background:#ffffff;border:1px solid #d8e7dd;border-radius:8px;padding:22px;">'
            . '<h1 style="margin:0 0 10px;font-size:20px;line-height:1.25;font-weight:600;color:#071812;">' . $formTitle . '</h1>'
            . '<p style="margin:0;color:#475569;font-size:14px;line-height:1.7;">Hello ' . $candidateName . ',</p>'
            . '<p style="margin:12px 0 0;color:#475569;font-size:14px;line-height:1.7;">HR has shared a candidate form with you. Please complete the details using the form link below.</p>'
            . $positionLine
            . $customNoteHtml
            . $linkBlock
            . $expiryLine
            . '<p style="margin:18px 0 0;color:#0f172a;font-size:13px;line-height:1.6;">Regards,<br><strong style="font-weight:600;">Efactor HR Team</strong></p>'
            . '</div></div></div>';
    }

public function getCandidateFormTemplate($brandId): array
    {
        $defaultSchema = $this->getDefaultFormSchema('candidate_application');

        if (!$this->tableExists('hrms_candidate_form_templates') || !$this->tableExists('hrms_candidate_form_template_fields')) {
            return array(
                'template' => array(
                    'id' => 0,
                    'template_name' => 'Default Candidate Application Form',
                    'description' => 'Default candidate application fields.',
                    'status' => 'active',
                ),
                'fields' => $defaultSchema['fields'],
                'schema' => $defaultSchema,
                'uses_default' => true,
            );
        }

        $template = $this->fetchOne(
            "SELECT * FROM hrms_candidate_form_templates WHERE brand_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1",
            array($brandId)
        );

        if (empty($template)) {
            $templateId = $this->insertRow('hrms_candidate_form_templates', array(
                'brand_id' => $brandId,
                'template_name' => 'Default Candidate Application Form',
                'description' => 'Default candidate application fields.',
                'status' => 'active',
                'created_by_user_id' => null,
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));

            if ($templateId > 0) {
                $sort = 10;
                foreach ($defaultSchema['fields'] as $field) {
                    $this->insertRow('hrms_candidate_form_template_fields', array(
                        'brand_id' => $brandId,
                        'template_id' => $templateId,
                        'field_key' => (string) ($field['key'] ?? ''),
                        'field_label' => (string) ($field['label'] ?? ''),
                        'field_type' => (string) ($field['type'] ?? 'text'),
                        'is_required' => !empty($field['required']) ? 1 : 0,
                        'options_json' => json_encode($field['options'] ?? array()),
                        'sort_order' => $sort,
                        'status' => 'active',
                        'created_at' => $this->now(),
                        'updated_at' => $this->now(),
                    ));
                    $sort += 10;
                }
            }

            $template = $templateId > 0 ? $this->fetchOne(
                "SELECT * FROM hrms_candidate_form_templates WHERE id = ? AND brand_id = ? LIMIT 1",
                array($templateId, $brandId)
            ) : array();
        }

        $fields = array();
        if (!empty($template)) {
            $rows = $this->fetchAll(
                "SELECT * FROM hrms_candidate_form_template_fields WHERE brand_id = ? AND template_id = ? AND status = 'active' ORDER BY sort_order ASC, id ASC",
                array($brandId, (int) ($template['id'] ?? 0))
            );

            foreach ($rows as $row) {
                $options = json_decode((string) ($row['options_json'] ?? '[]'), true);
                if (!is_array($options)) {
                    $options = array();
                }
                $fields[] = array(
                    'key' => (string) ($row['field_key'] ?? ''),
                    'label' => (string) ($row['field_label'] ?? ''),
                    'type' => (string) ($row['field_type'] ?? 'text'),
                    'required' => !empty($row['is_required']),
                    'options' => $options,
                    'sort_order' => (int) ($row['sort_order'] ?? 0),
                );
            }
        }

        if (empty($fields)) {
            $fields = $defaultSchema['fields'];
        }

        return array(
            'template' => $template,
            'fields' => $fields,
            'schema' => array('fields' => $fields),
            'uses_default' => empty($template),
        );
    }

public function saveCandidateFormTemplate($brandId, int $actorUserId, array $payload): array
    {
        if (!$this->tableExists('hrms_candidate_form_templates') || !$this->tableExists('hrms_candidate_form_template_fields')) {
            throw new \InvalidArgumentException('Candidate form template tables are missing. Run candidate_forms_refactor_and_cleanup.sql first.');
        }

        $fields = $payload['fields'] ?? array();
        if (!is_array($fields)) {
            throw new \InvalidArgumentException('Form fields must be submitted as an array.');
        }

        $cleanFields = $this->sanitizeCandidateTemplateFields($fields);
        if (empty($cleanFields)) {
            throw new \InvalidArgumentException('Add at least one active candidate form field.');
        }

        $requiredKeys = array('full_name', 'email');
        foreach ($requiredKeys as $requiredKey) {
            $found = false;
            foreach ($cleanFields as $field) {
                if (($field['key'] ?? '') === $requiredKey) {
                    $found = true;
                    break;
                }
            }
            if (!$found) {
                throw new \InvalidArgumentException('Candidate form must include the ' . str_replace('_', ' ', $requiredKey) . ' field.');
            }
        }

        $template = $this->fetchOne(
            "SELECT * FROM hrms_candidate_form_templates WHERE brand_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1",
            array($brandId)
        );

        $now = $this->now();
        if (empty($template)) {
            $templateId = $this->insertRow('hrms_candidate_form_templates', array(
                'brand_id' => $brandId,
                'template_name' => $this->valueOrFallback($payload['template_name'] ?? '', 'Candidate Application Form'),
                'description' => $this->nullIfEmpty($payload['description'] ?? 'Candidate application form used for emailed candidate invites.'),
                'status' => 'active',
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $now,
                'updated_at' => $now,
            ));
            if ($templateId <= 0) {
                throw new \RuntimeException('Unable to create candidate form template.');
            }
        } else {
            $templateId = (int) ($template['id'] ?? 0);
            $this->updateRows('hrms_candidate_form_templates', array(
                'template_name' => $this->valueOrFallback($payload['template_name'] ?? ($template['template_name'] ?? ''), 'Candidate Application Form'),
                'description' => $this->nullIfEmpty($payload['description'] ?? ($template['description'] ?? '')),
                'updated_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'updated_at' => $now,
            ), array('id' => $templateId, 'brand_id' => $brandId));
        }

        $this->executeStatement('DELETE FROM hrms_candidate_form_template_fields WHERE brand_id = ? AND template_id = ?', array($brandId, $templateId));

        $sort = 10;
        foreach ($cleanFields as $field) {
            $this->insertRow('hrms_candidate_form_template_fields', array(
                'brand_id' => $brandId,
                'template_id' => $templateId,
                'field_key' => $field['key'],
                'field_label' => $field['label'],
                'field_type' => $field['type'],
                'is_required' => !empty($field['required']) ? 1 : 0,
                'options_json' => json_encode($field['options']),
                'sort_order' => $sort,
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $sort += 10;
        }

        return $this->getCandidateFormTemplate($brandId);
    }

public function deletePublicFormEmailInvite($brandId, int $inviteId, int $actorUserId): array
    {
        $invite = $this->requirePublicFormEmailInvite($brandId, $inviteId);
        $status = (string) ($invite['mail_status'] ?? '');
        $submittedAt = trim((string) ($invite['submitted_at'] ?? ''));

        if ($status === 'submitted' || $submittedAt !== '') {
            throw new \InvalidArgumentException('Submitted invites are kept for audit and cannot be deleted from this workspace.');
        }

        $allowed = in_array($status, array('pending','queued','failed','cancelled','expired','sent','reminded'), true);
        if (!$allowed) {
            throw new \InvalidArgumentException('This invite status cannot be deleted.');
        }

        $formLinkId = (int) ($invite['form_link_id'] ?? 0);
        $this->db->begin_transaction();
        try {
            $this->executeStatement('DELETE FROM hrms_public_form_email_invites WHERE id = ? AND brand_id = ?', array($inviteId, $brandId));
            if ($formLinkId > 0) {
                $submissionCount = $this->countSql('SELECT COUNT(*) AS total FROM hrms_public_form_submissions WHERE brand_id = ? AND form_link_id = ?', array($brandId, $formLinkId));
                if ($submissionCount === 0) {
                    $this->executeStatement('DELETE FROM hrms_public_form_links WHERE id = ? AND brand_id = ?', array($formLinkId, $brandId));
                }
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        $this->createTimeline(
            $brandId,
            'public_form_email_invite',
            $inviteId,
            'public_form.email_invite_deleted',
            'Candidate form email invite deleted',
            'A non-submitted candidate form invite was deleted from Candidate Forms.',
            $actorUserId
        );

        return array('deleted' => true, 'invite_id' => $inviteId, 'form_link_id' => $formLinkId);
    }

private function sanitizeCandidateTemplateFields(array $fields): array
    {
        $allowedTypes = array('text','email','number','date','textarea','select','file','checkbox','url');
        $clean = array();
        $usedKeys = array();

        foreach ($fields as $field) {
            if (!is_array($field)) {
                continue;
            }

            $label = $this->valueOrFallback($field['label'] ?? ($field['field_label'] ?? ''), '');
            $key = $this->safeString($field['key'] ?? ($field['field_key'] ?? ''));
            if ($key === '' && $label !== '') {
                $key = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '_', $label));
                $key = trim($key, '_');
            }
            $key = strtolower(preg_replace('/[^a-zA-Z0-9_]/', '', $key));
            if ($key === '' || isset($usedKeys[$key])) {
                continue;
            }

            $type = $this->pickValue($field['type'] ?? ($field['field_type'] ?? 'text'), $allowedTypes, 'text');
            $options = $field['options'] ?? array();
            if (is_string($options)) {
                $options = array_values(array_filter(array_map('trim', explode(',', $options)), 'strlen'));
            }
            if (!is_array($options)) {
                $options = array();
            }

            $clean[] = array(
                'key' => $key,
                'label' => $label !== '' ? $label : ucwords(str_replace('_', ' ', $key)),
                'type' => $type,
                'required' => !empty($field['required']) || !empty($field['is_required']),
                'options' => array_values($options),
            );
            $usedKeys[$key] = true;
        }

        return $clean;
    }

public function cancelPublicFormLink($brandId, int $formLinkId, int $actorUserId): array
    {
        if ($formLinkId <= 0) {
            throw new \InvalidArgumentException('Invalid form link.');
        }

        $ok = $this->updateRows('hrms_public_form_links', array(
            'status' => 'cancelled',
            'updated_at' => $this->now(),
        ), array('id' => $formLinkId, 'brand_id' => $brandId));

        if (!$ok) {
            throw new \RuntimeException('Unable to cancel public form link.');
        }

        $rows = $this->getPublicForms($brandId, array('limit' => 150));
        foreach ($rows as $row) {
            if ((int) ($row['id'] ?? 0) === $formLinkId) {
                return $row;
            }
        }

        return array('id' => $formLinkId, 'status' => 'cancelled');
    }

public function getDefaultFormSchema(string $formType): array
    {
        if (in_array($formType, array('employee_profile_sync', 'employee_intake'), true)) {
            return array(
                'fields' => array(
                    array('key' => 'full_name', 'label' => 'Full Name', 'type' => 'text', 'required' => true),
                    array('key' => 'email', 'label' => 'Email Address', 'type' => 'email', 'required' => true),
                    array('key' => 'mobile', 'label' => 'Mobile Number', 'type' => 'text', 'required' => true),
                    array('key' => 'dob', 'label' => 'Date of Birth', 'type' => 'date', 'required' => false),
                    array('key' => 'current_address', 'label' => 'Current Address', 'type' => 'textarea', 'required' => false),
                    array('key' => 'emergency_contact', 'label' => 'Emergency Contact', 'type' => 'text', 'required' => false),
                    array('key' => 'education_details', 'label' => 'Education Details', 'type' => 'textarea', 'required' => false),
                    array('key' => 'experience_details', 'label' => 'Experience Details', 'type' => 'textarea', 'required' => false),
                    array('key' => 'bank_details', 'label' => 'Bank Details', 'type' => 'textarea', 'required' => false),
                    array('key' => 'id_proof', 'label' => 'ID Proof', 'type' => 'file', 'required' => false),
                ),
            );
        }

        return array(
            'fields' => array(
                array('key' => 'full_name', 'label' => 'Full Name', 'type' => 'text', 'required' => true),
                array('key' => 'email', 'label' => 'Email Address', 'type' => 'email', 'required' => true),
                array('key' => 'mobile', 'label' => 'Mobile Number', 'type' => 'text', 'required' => true),
                array('key' => 'resume', 'label' => 'Resume', 'type' => 'file', 'required' => true),
                array('key' => 'total_experience_years', 'label' => 'Total Experience', 'type' => 'number', 'required' => false),
                array('key' => 'current_company', 'label' => 'Current Company', 'type' => 'text', 'required' => false),
                array('key' => 'expected_ctc', 'label' => 'Expected CTC', 'type' => 'number', 'required' => false),
                array('key' => 'notice_period_days', 'label' => 'Notice Period Days', 'type' => 'number', 'required' => false),
            ),
        );
    }

public function createTimeline($brandId, string $entityType, int $entityId, string $actionKey, string $title, string $description, int $actorUserId = 0): bool
    {
        if (!$this->tableExists('hrms_talent_activity_timeline')) {
            return true;
        }

        return $this->insertRow('hrms_talent_activity_timeline', array(
            'brand_id' => $brandId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action_key' => $actionKey,
            'title' => $title,
            'description' => $description,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        )) > 0;
    }

private function normalizeIdList($value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }
        if (!is_array($value)) {
            return array();
        }

        $ids = array();
        foreach ($value as $item) {
            $id = (int) $item;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }

        return $ids;
    }

private function dateTimeOrNull($value): ?string
    {
        $value = $this->safeString($value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return null;
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

private function prependJobSelectionField($brandId, array $jobIds, array $fields): array
    {
        $filtered = array();
        foreach ($fields as $field) {
            if (($field['key'] ?? '') !== 'job_id') {
                $filtered[] = $field;
            }
        }

        $options = array();
        if (!empty($jobIds)) {
            $placeholders = implode(',', array_fill(0, count($jobIds), '?'));
            $params = array_merge(array($brandId), $jobIds);
            $jobs = $this->fetchAll(
                "SELECT id, job_title FROM hrms_recruitment_jobs WHERE brand_id = ? AND id IN ({$placeholders}) ORDER BY job_title ASC",
                $params
            );
            foreach ($jobs as $job) {
                $options[] = array('value' => (string) $job['id'], 'label' => (string) $job['job_title']);
            }
        }

        array_unshift($filtered, array(
            'key' => 'job_id',
            'label' => 'Select Position',
            'type' => 'select',
            'required' => true,
            'options' => $options,
        ));

        return $filtered;
    }

private function summarizeFormSchema(string $json): array
    {
        $summary = array('field_count' => 0, 'job_count' => 0, 'mode' => 'standard');
        if ($json === '') {
            return $summary;
        }

        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return $summary;
        }

        $summary['field_count'] = is_array($decoded['fields'] ?? null) ? count($decoded['fields']) : 0;
        $summary['job_count'] = is_array($decoded['job_ids'] ?? null) ? count($decoded['job_ids']) : 0;
        $summary['mode'] = (string) ($decoded['mode'] ?? 'standard');

        return $summary;
    }

private function pickValue($value, array $allowed, string $fallback): string
    {
        $value = $this->safeString($value);
        return in_array($value, $allowed, true) ? $value : $fallback;
    }

private function dateOrNull($value): ?string
    {
        $value = $this->safeString($value);
        if ($value === '') {
            return null;
        }

        $timestamp = strtotime($value);
        if (!$timestamp) {
            return null;
        }

        return date('Y-m-d', $timestamp);
    }

private function countSql(string $sql, array $params): int
    {
        $row = $this->fetchOne($sql, $params);
        return (int) ($row['total'] ?? 0);
    }

private function defaultFormTitle(string $formType): string
    {
        if ($formType === 'employee_intake') {
            return 'Employee Intake Form';
        }

        if ($formType === 'employee_profile_sync') {
            return 'Employee Details Verification';
        }

        if ($formType === 'onboarding_details') {
            return 'Onboarding Details Form';
        }

        return 'Candidate Application Form';
    }

private function hasColumn(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            array($table, $column)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }
}
