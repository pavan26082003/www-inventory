<?php

namespace App\Models\HRMS;

/**
 * HRMSPublicTalentModel
 * Public token form data layer. No HRMS login required here.
 * PHP 7.4 compatible.
 */
class HRMSPublicTalentModel extends HRMSBaseModel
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
             LEFT JOIN hrms_recruitment_jobs j ON j.id = pfl.reference_id AND pfl.reference_type IN ('job', 'recruitment_job')
             WHERE pfl.token = ?
               AND pfl.status = 'active'
               AND (pfl.expires_at IS NULL OR pfl.expires_at >= NOW())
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

    public function saveSubmission(array $form, array $answers, array $uploadedFiles = array()): int
    {
        $now = $this->now();
        $submissionJson = $answers;

        if (!empty($uploadedFiles)) {
            $submissionJson['_files'] = $uploadedFiles;
        }

        $submissionData = array(
            'brand_id' => (int) $form['brand_id'],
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

        $id = $this->insertRow('hrms_public_form_submissions', $submissionData);

        if ($id > 0 && $this->shouldCloseAfterSubmit($form)) {
            $this->updateRows('hrms_public_form_links', array(
                'status' => 'submitted',
                'submitted_at' => $now,
                'updated_at' => $now,
            ), array('id' => (int) $form['id']));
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

    private function hasColumn(string $table, string $column): bool
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?",
            array($table, $column)
        );

        return (int) ($row['total'] ?? 0) > 0;
    }
}
