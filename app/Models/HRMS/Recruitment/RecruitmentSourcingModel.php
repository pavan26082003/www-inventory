<?php

namespace App\Models\HRMS\Recruitment;

use App\Models\HRMS\HRMSBaseModel;

/** Canonical domain model generated from the reviewed mixed-model dependency closure. */
class RecruitmentSourcingModel extends HRMSBaseModel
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

public function getOrCreateJobSourceLinks($brandId, int $jobId, int $actorUserId, array $payload = array()): array
    {
        if (!$this->tableExists('hrms_talent_job_source_links')) {
            throw new \InvalidArgumentException('External apply source table is missing. Run the source links SQL first.');
        }

        $job = $this->getJobById($brandId, $jobId);
        if (empty($job)) {
            throw new \InvalidArgumentException('Job opening was not found.');
        }
        if ((string) ($job['status'] ?? '') !== 'open') {
            throw new \InvalidArgumentException('Open the job before generating public sourcing links.');
        }

        $channels = is_array($payload['channels'] ?? null) && !empty($payload['channels'])
            ? $payload['channels']
            : array_keys($this->defaultJobSourceChannels());

        $allowed = $this->defaultJobSourceChannels();
        $result = array();
        foreach ($channels as $channel) {
            $channel = $this->safeSourceChannel((string) $channel);
            if ($channel === '' || !isset($allowed[$channel])) {
                continue;
            }
            $result[] = $this->ensureJobSourceLink($brandId, $job, $channel, $actorUserId, (string) ($payload['campaign_name'] ?? ''));
        }

        // Publishing source links must make the job visible on Careers / employee referrals.
        // Without is_public=1, open jobs never appear on public or referral surfaces.
        if (!empty($result) && $this->hasColumn('hrms_recruitment_jobs', 'is_public')) {
            $this->updateRows('hrms_recruitment_jobs', array(
                'is_public' => 1,
                'updated_at' => $this->now(),
            ), array('id' => $jobId, 'brand_id' => $brandId));
        }

        return $result;
    }

public function getJobSourceLinks($brandId, int $jobId): array
    {
        if (!$this->tableExists('hrms_talent_job_source_links') || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $jobId <= 0) {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT sl.*, pfl.token AS form_token, pfl.status AS form_status, pfl.expires_at AS form_expires_at,
                    j.job_title, j.job_code, j.status AS job_status
             FROM hrms_talent_job_source_links sl
             LEFT JOIN hrms_public_form_links pfl ON pfl.id = sl.form_link_id AND pfl.brand_id = sl.brand_id
             LEFT JOIN hrms_recruitment_jobs j ON j.id = sl.job_id AND j.brand_id = sl.brand_id
             WHERE sl.brand_id = ? AND sl.job_id = ? AND sl.status <> 'deleted'
             ORDER BY FIELD(sl.source_channel, 'careers','linkedin','naukri','indeed','whatsapp','custom'), sl.id ASC",
            array($brandId, $jobId)
        );

        foreach ($rows as &$row) {
            $row = $this->formatJobSourceLinkRow($row);
        }
        unset($row);

        return $rows;
    }

private function ensureJobSourceLink($brandId, array $job, string $channel, int $actorUserId, string $campaignName = ''): array
    {
        $jobId = (int) ($job['id'] ?? 0);
        $row = $this->fetchOne(
            "SELECT sl.*, pfl.token AS form_token, pfl.status AS form_status, pfl.expires_at AS form_expires_at
             FROM hrms_talent_job_source_links sl
             LEFT JOIN hrms_public_form_links pfl ON pfl.id = sl.form_link_id AND pfl.brand_id = sl.brand_id
             WHERE sl.brand_id = ? AND sl.job_id = ? AND sl.source_channel = ? AND sl.status <> 'deleted'
             ORDER BY sl.id DESC LIMIT 1",
            array($brandId, $jobId, $channel)
        );

        $formLinkId = (int) ($row['form_link_id'] ?? 0);
        $formToken = (string) ($row['form_token'] ?? '');
        $needsForm = $formLinkId <= 0 || $formToken === '' || (string) ($row['form_status'] ?? '') !== 'active';

        if ($needsForm) {
            $template = $this->getCandidateFormTemplate($brandId);
            $schema = is_array($template['schema'] ?? null) ? $template['schema'] : $this->getDefaultFormSchema('candidate_application');
            $form = $this->createPublicFormLink($brandId, $actorUserId, array(
                'form_type' => 'candidate_application',
                'relation_mode' => 'single_job',
                'reference_type' => 'job',
                'reference_id' => $jobId,
                'job_ids' => array($jobId),
                'form_title' => ((string) ($job['job_title'] ?? 'Job')) . ' Application',
                'form_description' => 'Complete this application form and upload your resume. HR will review your profile for this opening.',
                'expires_at' => date('Y-m-d H:i:s', strtotime('+365 days')),
                'max_submissions' => null,
                'is_reusable' => 1,
                'form_schema' => $schema,
            ));
            $formLinkId = (int) ($form['id'] ?? 0);
            $formToken = (string) ($form['token'] ?? '');
        }

        $sourceToken = (string) ($row['source_token'] ?? '');
        if ($sourceToken === '') {
            $sourceToken = bin2hex(random_bytes(24));
        }

        $label = $this->defaultJobSourceChannels()[$channel] ?? ucfirst($channel);
        $now = $this->now();
        $data = array(
            'brand_id' => $brandId,
            'job_id' => $jobId,
            'form_link_id' => $formLinkId,
            'source_channel' => $channel,
            'source_label' => $label,
            'source_token' => $sourceToken,
            'campaign_name' => $this->nullIfEmpty($campaignName),
            'status' => 'active',
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'updated_at' => $now,
        );

        if (!empty($row['id'])) {
            $this->updateRows('hrms_talent_job_source_links', $data, array('id' => (int) $row['id'], 'brand_id' => $brandId));
            $sourceId = (int) $row['id'];
        } else {
            $data['created_at'] = $now;
            $sourceId = $this->insertRow('hrms_talent_job_source_links', $data);
        }

        $fresh = $this->fetchOne(
            "SELECT sl.*, pfl.token AS form_token, pfl.status AS form_status, pfl.expires_at AS form_expires_at,
                    j.job_title, j.job_code, j.status AS job_status
             FROM hrms_talent_job_source_links sl
             LEFT JOIN hrms_public_form_links pfl ON pfl.id = sl.form_link_id AND pfl.brand_id = sl.brand_id
             LEFT JOIN hrms_recruitment_jobs j ON j.id = sl.job_id AND j.brand_id = sl.brand_id
             WHERE sl.brand_id = ? AND sl.id = ? LIMIT 1",
            array($brandId, $sourceId)
        );

        return $this->formatJobSourceLinkRow($fresh);
    }

private function formatJobSourceLinkRow(array $row): array
    {
        $sourceToken = (string) ($row['source_token'] ?? '');
        $formToken = (string) ($row['form_token'] ?? '');
        $careerUrl = $sourceToken !== '' ? $this->publicCareerJobUrl($sourceToken) : '';
        $applyUrl = $formToken !== '' ? $this->publicRecruitmentFormUrl($formToken) : '';
        if ($applyUrl !== '' && $sourceToken !== '') {
            $applyUrl .= '?source_token=' . rawurlencode($sourceToken);
        }
        $row['source_label'] = $this->valueOrFallback($row['source_label'] ?? '', $this->defaultJobSourceChannels()[(string) ($row['source_channel'] ?? '')] ?? 'External Source');
        $row['career_url'] = $careerUrl;
        $row['apply_url'] = $applyUrl;
        $row['share_url'] = $careerUrl !== '' ? $careerUrl : $applyUrl;
        $row['linkedin_post_text'] = $this->buildExternalJobPostText($row, 'linkedin');
        $row['whatsapp_text'] = $this->buildExternalJobPostText($row, 'whatsapp');
        return $row;
    }

private function buildExternalJobPostText(array $row, string $channel): string
    {
        $title = $this->valueOrFallback($row['job_title'] ?? '', 'Job Opening');
        $url = (string) ($row['share_url'] ?? '');
        $label = $this->valueOrFallback($row['source_label'] ?? '', 'Careers');
        $lines = array(
            'We are hiring: ' . $title,
            '',
            'Apply using our secure careers page:',
            $url,
        );
        if ($channel === 'linkedin') {
            array_unshift($lines, 'New opportunity from our HR team.');
        }
        if ($label !== '') {
            $lines[] = '';
            $lines[] = 'Source: ' . $label;
        }
        return trim(implode("\n", $lines));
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

private function safeSourceChannel(string $channel): string
    {
        $channel = strtolower(trim(preg_replace('/[^a-z0-9_\-]/', '', $channel)));
        $channel = str_replace('-', '_', $channel);
        return $channel;
    }

private function defaultJobSourceChannels(): array
    {
        return array(
            'careers' => 'Company Careers Page',
            'linkedin' => 'LinkedIn',
            'naukri' => 'Naukri',
            'indeed' => 'Indeed',
            'whatsapp' => 'WhatsApp',
        );
    }

private function publicCareerJobUrl(string $sourceToken): string
    {
        if (function_exists('site_url')) {
            return site_url('hrms/public/recruitment/job/' . rawurlencode($sourceToken));
        }
        $cfg = new \Config\HRMSRecruitmentEmail();
        $base = trim((string) ($cfg->publicBaseUrl ?? ''));
        if ($base === '') {
            $base = 'http://localhost/index.php';
        }
        return rtrim($base, '/') . '/hrms/public/recruitment/job/' . rawurlencode($sourceToken);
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
