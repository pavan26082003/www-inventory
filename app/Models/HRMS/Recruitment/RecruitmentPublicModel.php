<?php

namespace App\Models\HRMS\Recruitment;

/**
 * RecruitmentPublicModel
 * Public Recruitment careers and candidate-form data layer. No HRMS login required here.
 * PHP 7.4 compatible.
 */
class RecruitmentPublicModel extends \App\Models\HRMS\HRMSBaseModel
{
    public function getActiveFormByToken(string $token): array
    {
        $token = trim($token);
        if ($token === '') {
            return array();
        }

        $row = $this->fetchOne(
            "SELECT pfl.*, j.job_title, j.job_description
             FROM hrms_public_form_links pfl
             LEFT JOIN hrms_recruitment_jobs j ON j.id = pfl.reference_id
                AND j.brand_id = pfl.brand_id
                AND pfl.reference_type IN ('job', 'recruitment_job')
             WHERE pfl.token = ?
               AND pfl.status = 'active'
               AND (pfl.expires_at IS NULL OR pfl.expires_at >= NOW())
               AND (
                    pfl.form_type <> 'candidate_application'
                    OR pfl.reference_type NOT IN ('job', 'recruitment_job')
                    OR (j.id IS NOT NULL AND j.status = 'open')
               )
             LIMIT 1",
            array($token)
        );

        if (empty($row)) {
            return array();
        }

        $submissionLimit = $this->getSubmissionLimitStatus($row);
        if (!$submissionLimit['allowed']) {
            return array();
        }

        $row['form_schema'] = $this->decodeFormSchema($row);
        $row['submissions_count'] = $submissionLimit['submissions_count'];

        return $row;
    }

    public function saveSubmission(array $form, array $answers, array $uploadedFiles = array(), array $sourceContext = array(), array $referralContext = array()): int
    {
        $now = $this->now();
        $submissionJson = $answers;

        if (!empty($uploadedFiles)) {
            $submissionJson['_files'] = $uploadedFiles;
        }
        if (!empty($sourceContext)) {
            $submissionJson['_source'] = array(
                'source_link_id' => !empty($sourceContext['source_link_id']) ? (int) $sourceContext['source_link_id'] : null,
                'source_channel' => $sourceContext['source_channel'] ?? null,
                'source_label' => $sourceContext['source_label'] ?? null,
                'source_campaign' => $sourceContext['source_campaign'] ?? null,
                'landing_url' => $sourceContext['landing_url'] ?? null,
            );
        }
        if (!empty($referralContext)) {
            $submissionJson['_referral'] = array(
                'referral_link_id' => (int) ($referralContext['referral_link_id'] ?? 0),
                'referral_token' => (string) ($referralContext['referral_token'] ?? ''),
                'referrer_user_id' => (int) ($referralContext['referrer_user_id'] ?? 0),
                'referrer_employee_code' => $referralContext['referrer_employee_code'] ?? null,
                'link_type' => (string) ($referralContext['link_type'] ?? 'careers'),
                'job_id' => (int) ($referralContext['job_id'] ?? 0),
            );
        }

        $submissionData = array(
            'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? ''),
            'form_link_id' => (int) $form['id'],
            'form_type' => (string) $form['form_type'],
            'reference_type' => $form['reference_type'] ?? null,
            'reference_id' => !empty($form['reference_id']) ? (int) $form['reference_id'] : null,
            'submitted_name' => $answers['full_name'] ?? ($answers['name'] ?? null),
            'submitted_email' => $answers['email'] ?? null,
            'submitted_mobile' => $answers['mobile'] ?? null,
            'submission_json' => json_encode($submissionJson),
            'status' => 'submitted',
            'created_at' => $now,
            'updated_at' => $now,
        );

        if ($this->hasColumn('hrms_public_form_submissions', 'efactor_check_status')) {
            $submissionData['efactor_check_status'] = 'not_checked';
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'conversion_status')) {
            $submissionData['conversion_status'] = 'submitted';
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'source_link_id')) {
            $submissionData['source_link_id'] = !empty($sourceContext['source_link_id']) ? (int) $sourceContext['source_link_id'] : null;
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'source_channel')) {
            $submissionData['source_channel'] = !empty($referralContext) ? 'employee_referral' : ($sourceContext['source_channel'] ?? null);
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'source_campaign')) {
            $submissionData['source_campaign'] = !empty($referralContext) ? 'employee_referral' : ($sourceContext['source_campaign'] ?? null);
        }
        if ($this->hasColumn('hrms_public_form_submissions', 'landing_url')) {
            $submissionData['landing_url'] = $sourceContext['landing_url'] ?? null;
        }

        $id = $this->insertRow('hrms_public_form_submissions', $submissionData);

        if ($id > 0 && $this->shouldCloseAfterSubmit($form)) {
            $this->updateRows('hrms_public_form_links', array(
                'status' => 'submitted',
                'submitted_at' => $now,
                'updated_at' => $now,
            ), array('id' => (int) $form['id']));
        }

        if ($id > 0) {
            $this->markEmailInviteSubmitted(\App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? ''), (int) $form['id'], $id);
        }

        return $id;
    }

    public function validateAnswers(array $schema, array $answers, array $files = array()): array
    {
        $errors = array();
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : array();

        foreach ($fields as $field) {
            $key = trim((string) ($field['key'] ?? ''));
            if ($key === '') {
                continue;
            }

            $required = !empty($field['required']);
            $type = (string) ($field['type'] ?? 'text');

            if ($type === 'file') {
                $hasFile = isset($files[$key]) && !empty($files[$key]);
                if ($required && !$hasFile) {
                    $errors[$key] = (($field['label'] ?? $key) . ' is required.');
                }
                continue;
            }

            $value = trim((string) ($answers[$key] ?? ''));
            if ($required && $value === '') {
                $errors[$key] = (($field['label'] ?? $key) . ' is required.');
                continue;
            }

            if ($type === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors[$key] = 'Please enter a valid email address.';
            }
        }

        return $errors;
    }

    private function decodeFormSchema(array $row): array
    {
        $json = (string) ($row['form_schema_json'] ?? '');
        if ($json !== '') {
            $decoded = json_decode($json, true);
            if (is_array($decoded) && !empty($decoded['fields']) && is_array($decoded['fields'])) {
                return $decoded;
            }
        }

        if (in_array(($row['form_type'] ?? ''), array('employee_profile_sync', 'employee_intake'), true)) {
            return array(
                'fields' => array(
                    array('key' => 'full_name', 'label' => 'Full Name', 'type' => 'text', 'required' => true),
                    array('key' => 'email', 'label' => 'Email Address', 'type' => 'email', 'required' => true),
                    array('key' => 'mobile', 'label' => 'Mobile Number', 'type' => 'text', 'required' => true),
                    array('key' => 'current_address', 'label' => 'Current Address', 'type' => 'textarea', 'required' => false),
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
                array('key' => 'expected_ctc', 'label' => 'Expected CTC', 'type' => 'number', 'required' => false),
                array('key' => 'notice_period_days', 'label' => 'Notice Period Days', 'type' => 'number', 'required' => false),
            ),
        );
    }

    private function shouldCloseAfterSubmit(array $form): bool
    {
        if (in_array(($form['form_type'] ?? ''), array('employee_profile_sync', 'employee_intake'), true)) {
            return true;
        }

        if (isset($form['is_reusable']) && (int) $form['is_reusable'] === 0) {
            return true;
        }

        return false;
    }

    private function getSubmissionLimitStatus(array $form): array
    {
        $count = $this->countSubmissions((int) ($form['id'] ?? 0));

        if (isset($form['max_submissions']) && $form['max_submissions'] !== null && $form['max_submissions'] !== '') {
            if ($count >= (int) $form['max_submissions']) {
                return array('allowed' => false, 'submissions_count' => $count);
            }
        }

        return array('allowed' => true, 'submissions_count' => $count);
    }

    private function countSubmissions(int $formLinkId): int
    {
        if ($formLinkId <= 0) {
            return 0;
        }

        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM hrms_public_form_submissions WHERE form_link_id = ?",
            array($formLinkId)
        );

        return (int) ($row['total'] ?? 0);
    }


    public function getActiveJobSourceByToken(string $sourceToken): array
    {
        $sourceToken = trim($sourceToken);
        if ($sourceToken === '' || !$this->tableExists('hrms_talent_job_source_links')) {
            return array();
        }

        $row = $this->fetchOne(
            "SELECT sl.*, pfl.token AS form_token, pfl.status AS form_status, pfl.expires_at AS form_expires_at,
                    pfl.form_title, pfl.form_description, pfl.form_schema_json,
                    j.job_title, j.job_code, j.job_description, j.requirements, j.openings, j.employment_type,
                    j.min_experience_years, j.max_experience_years, j.min_salary, j.max_salary, j.status AS job_status,
                    b.branch_name, d.department_name, des.designation_name
             FROM hrms_talent_job_source_links sl
             INNER JOIN hrms_recruitment_jobs j ON j.id = sl.job_id AND j.brand_id = sl.brand_id
             INNER JOIN hrms_public_form_links pfl ON pfl.id = sl.form_link_id AND pfl.brand_id = sl.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = j.branch_id AND b.brand_id = j.brand_id
             LEFT JOIN hrms_departments d ON d.id = j.department_id AND d.brand_id = j.brand_id
             LEFT JOIN hrms_designations des ON des.id = j.designation_id AND des.brand_id = j.brand_id
             WHERE sl.source_token = ?
               AND sl.status = 'active'
               AND pfl.status = 'active'
               AND (pfl.expires_at IS NULL OR pfl.expires_at >= NOW())
               AND j.status = 'open'
             LIMIT 1",
            array($sourceToken)
        );

        return is_array($row) ? $row : array();
    }

    public function resolveSourceContext($brandId, int $formLinkId, string $sourceToken): array
    {
        $sourceToken = trim($sourceToken);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $formLinkId <= 0 || $sourceToken === '' || !$this->tableExists('hrms_talent_job_source_links')) {
            return array();
        }

        $row = $this->fetchOne(
            "SELECT id, source_channel, source_label, campaign_name, source_token
             FROM hrms_talent_job_source_links
             WHERE brand_id = ? AND form_link_id = ? AND source_token = ? AND status = 'active'
             LIMIT 1",
            array($brandId, $formLinkId, $sourceToken)
        );
        if (empty($row)) {
            return array();
        }

        return array(
            'source_link_id' => (int) ($row['id'] ?? 0),
            'source_channel' => $row['source_channel'] ?? null,
            'source_label' => $row['source_label'] ?? null,
            'source_campaign' => $row['campaign_name'] ?? null,
            'landing_url' => current_url(true) ? (string) current_url(true) : '',
        );
    }

    public function trackJobSourceClick(array $sourceLink, array $requestMeta = array()): void
    {
        if (empty($sourceLink['id']) || !$this->tableExists('hrms_talent_job_source_clicks')) {
            return;
        }
        try {
            $this->insertRow('hrms_talent_job_source_clicks', array(
                'brand_id' => \App\Services\HRMS\FactorOrganizationKey::id($sourceLink['brand_id'] ?? ''),
                'source_link_id' => (int) ($sourceLink['id'] ?? 0),
                'job_id' => (int) ($sourceLink['job_id'] ?? 0),
                'source_channel' => (string) ($sourceLink['source_channel'] ?? ''),
                'ip_address' => $requestMeta['ip_address'] ?? null,
                'user_agent' => $requestMeta['user_agent'] ?? null,
                'created_at' => $this->now(),
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Unable to track job source click: ' . $e->getMessage());
        }
    }

    private function tableExists(string $table): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
            array($table)
        );
        return (int) ($row['total'] ?? 0) > 0;
    }

    private function hasColumn(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            array($table, $column)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }

    private function markEmailInviteSubmitted($brandId, int $formLinkId, int $submissionId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $formLinkId <= 0 || !$this->publicEmailInviteTableExists()) {
            return;
        }

        try {
            $this->updateRows('hrms_public_form_email_invites', array(
                'mail_status' => 'submitted',
                'submitted_at' => $this->now(),
                'submission_id' => $submissionId > 0 ? $submissionId : null,
                'updated_at' => $this->now(),
            ), array(
                'brand_id' => $brandId,
                'form_link_id' => $formLinkId,
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Unable to mark recruitment email invite as submitted: ' . $e->getMessage());
        }
    }

    private function publicEmailInviteTableExists(): bool
    {
        try {
            $row = $this->fetchOne(
                "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?",
                array('hrms_public_form_email_invites')
            );
            return (int) ($row['total'] ?? 0) > 0;
        } catch (\Throwable $e) {
            return false;
        }
    }


    public function getCareersByToken(string $token): array
    {
        $token = trim($token);
        if ($token === '' || !$this->tableExists('hrms_recruitment_settings')) {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT brand_id, value_json
             FROM hrms_recruitment_settings
             WHERE setting_group='careers' AND setting_key='page' AND status='active'"
        );

        foreach ($rows as $row) {
            $value = json_decode((string) ($row['value_json'] ?? '{}'), true);
            if (!is_array($value)) {
                continue;
            }
            if (hash_equals((string) ($value['public_token'] ?? ''), $token)) {
                if (array_key_exists('enabled', $value) && empty($value['enabled'])) {
                    return array();
                }
                $value['brand_id'] = \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? '');
                return $value;
            }
        }

        return array();
    }

    public function getPublicCareerJobs($brandId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') {
            return array();
        }

        $rows = $this->fetchAll(
            "SELECT j.id,j.job_title,j.job_code,j.openings,j.employment_type,j.min_experience_years,j.max_experience_years,
                    j.min_salary,j.max_salary,j.job_description,j.requirements,j.created_at,
                    d.department_name,b.branch_name,des.designation_name,
                    sl.source_token,pfl.token AS form_token
             FROM hrms_recruitment_jobs j
             LEFT JOIN hrms_departments d ON d.id=j.department_id AND d.brand_id=j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id=j.branch_id AND b.brand_id=j.brand_id
             LEFT JOIN hrms_designations des ON des.id=j.designation_id AND des.brand_id=j.brand_id
             LEFT JOIN hrms_talent_job_source_links sl
               ON sl.brand_id=j.brand_id AND sl.job_id=j.id AND sl.source_channel='careers' AND sl.status='active'
             LEFT JOIN hrms_public_form_links pfl
               ON pfl.brand_id=j.brand_id AND pfl.id=sl.form_link_id AND pfl.status='active'
             WHERE j.brand_id=? AND j.status='open' AND j.is_public=1
             ORDER BY j.created_at DESC,j.id DESC",
            array($brandId)
        );

        foreach ($rows as &$row) {
            $row['apply_url'] = !empty($row['form_token'])
                ? site_url('hrms/public/recruitment/form/' . rawurlencode((string) $row['form_token']) . (!empty($row['source_token']) ? '?source_token=' . rawurlencode((string) $row['source_token']) : ''))
                : '';
            $row['detail_url'] = !empty($row['source_token'])
                ? site_url('hrms/public/recruitment/job/' . rawurlencode((string) $row['source_token']))
                : '';
        }
        unset($row);

        return $rows;
    }

    /**
     * Candidate-facing company profile for a brand, used by every public Careers page.
     * Company name resolution: Careers settings → organisation (brands) record. Never hard-coded.
     */
    public function getCompanyProfile($brandId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        $profile = array('company_name' => '', 'headline' => '', 'intro' => '', 'contact_email' => '', 'website_url' => '', 'logo_url' => '', 'careers_url' => '', 'careers_enabled' => false);
        if ($brandId === '') {
            return $profile;
        }

        if ($this->tableExists('hrms_recruitment_settings')) {
            $row = $this->fetchOne(
                "SELECT value_json FROM hrms_recruitment_settings
                 WHERE brand_id = ? AND setting_group = 'careers' AND setting_key = 'page' AND status = 'active' LIMIT 1",
                array($brandId)
            );
            $value = json_decode((string) ($row['value_json'] ?? '{}'), true);
            if (is_array($value)) {
                $profile['company_name'] = trim((string) ($value['company_name'] ?? ''));
                $profile['headline'] = trim((string) ($value['headline'] ?? ''));
                $profile['intro'] = trim((string) ($value['intro'] ?? ''));
                $profile['contact_email'] = trim((string) ($value['contact_email'] ?? ''));
                $enabled = !array_key_exists('enabled', $value) || !empty($value['enabled']);
                $token = trim((string) ($value['public_token'] ?? ''));
                if ($enabled && $token !== '') {
                    $profile['careers_enabled'] = true;
                    $profile['careers_url'] = site_url('hrms/public/recruitment/careers/' . rawurlencode($token));
                }
            }
        }

        try {
            $brand = $this->fetchOne(
                "SELECT name, legal_name, website_url, contact_email, brandlogo, img_path FROM " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands WHERE brand_id = ? LIMIT 1",
                array($brandId)
            );
            if (is_array($brand) && !empty($brand)) {
                if ($profile['company_name'] === '') {
                    $profile['company_name'] = trim((string) (($brand['name'] ?? '') !== '' ? $brand['name'] : ($brand['legal_name'] ?? '')));
                }
                $website = trim((string) ($brand['website_url'] ?? ''));
                if ($website !== '' && preg_match('#^https?://#i', $website)) {
                    $profile['website_url'] = $website;
                }
                if ($profile['contact_email'] === '') {
                    $profile['contact_email'] = trim((string) ($brand['contact_email'] ?? ''));
                }
                $profile['logo_url'] = $this->resolveCompanyLogoUrl($brandId, (string) ($brand['brandlogo'] ?? ''), (string) ($brand['img_path'] ?? ''));
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Careers company profile lookup skipped: ' . $e->getMessage());
        }
        if ($profile['logo_url'] === '') {
            $profile['logo_url'] = $this->resolveCompanyLogoUrl($brandId, '', '');
        }

        return $profile;
    }

    /**
     * Company logo shared with the HRMS shell: Factor brandlogo, then img_path, then the HRMS company settings upload.
     * Returns an absolute URL only when the file exists in a public location.
     */
    private function resolveCompanyLogoUrl(string $brandId, string $brandLogo, string $imgPath): string
    {
        $settingsPath = '';
        if ($this->tableExists('hrms_brand_settings')) {
            $row = $this->fetchOne('SELECT logo_path FROM hrms_brand_settings WHERE brand_id = ? LIMIT 1', array($brandId));
            $settingsPath = trim((string) ($row['logo_path'] ?? ''));
        }
        foreach (array($brandLogo, $imgPath, $settingsPath) as $raw) {
            $raw = trim(str_replace('\\', '/', (string) $raw));
            if ($raw === '') {
                continue;
            }
            if (preg_match('#^https?://#i', $raw)) {
                $urlPath = parse_url($raw, PHP_URL_PATH);
                $raw = is_string($urlPath) ? $urlPath : '';
            }
            $raw = ltrim($raw, '/');
            if (strpos($raw, 'public/') === 0) {
                $raw = substr($raw, 7);
            }
            if ($raw === '' || strpos($raw, '..') !== false || !preg_match('/\.(png|jpe?g|gif|webp|svg)$/i', $raw)) {
                continue;
            }
            $candidates = array();
            if (strpos($raw, 'files/') === 0 || strpos($raw, 'uploads/') === 0) {
                $candidates[] = $raw;
            } elseif (stripos($raw, 'ControlCenter/') === 0) {
                $candidates[] = 'files/' . $raw;
            } elseif (preg_match('/^[A-Za-z0-9._-]+$/', $raw)) {
                $candidates[] = 'files/ControlCenter/brands/logos/' . $raw;
                $candidates[] = 'files/brand_logo/' . $raw;
            }
            foreach ($candidates as $candidate) {
                try {
                    $existing = (new \App\Services\HRMS\HRMSStorageService())->existingPublicPath($candidate);
                } catch (\Throwable $e) {
                    $existing = '';
                }
                if ($existing !== '') {
                    return rtrim(base_url(), '/') . '/' . ltrim($existing, '/');
                }
            }
        }
        return '';
    }

    /** Role facts shown beside the application form. */
    public function getPublicJobSummary($brandId, int $jobId): array
    {
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($brandId);
        if ($brandId === '' || $jobId <= 0) {
            return array();
        }
        $row = $this->fetchOne(
            "SELECT j.job_title, j.employment_type, j.openings, d.department_name, b.branch_name, des.designation_name
             FROM hrms_recruitment_jobs j
             LEFT JOIN hrms_departments d ON d.id = j.department_id AND d.brand_id = j.brand_id
             LEFT JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".branches b ON b.id = j.branch_id AND b.brand_id = j.brand_id
             LEFT JOIN hrms_designations des ON des.id = j.designation_id AND des.brand_id = j.brand_id
             WHERE j.brand_id = ? AND j.id = ? LIMIT 1",
            array($brandId, $jobId)
        );
        return is_array($row) ? $row : array();
    }
}
