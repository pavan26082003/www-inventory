<?php

namespace App\Services\HRMS\Recruitment;

use App\Services\HRMS\Support\RichTextSanitizer;

/**
 * Safe offer-letter template validation, sanitization and merge rendering.
 * PHP 7.4 compatible.
 */
class OfferTemplateRenderer
{
    /** @return array<string,string> */
    public function supportedFields(): array
    {
        return array(
            'candidate_name' => 'Candidate full name',
            'today' => 'Offer generation date',
            'job_title' => 'Approved job / position title',
            'department_name' => 'Department',
            'designation_name' => 'Designation',
            'branch_name' => 'Work location / branch',
            'employment_type' => 'Employment type',
            'initial_employment_stage' => 'Initial employment stage',
            'reporting_manager' => 'Reporting manager',
            'joining_date' => 'Approved joining date',
            'offered_ctc' => 'Approved compensation',
            'currency_code' => 'Compensation currency',
            'probation_months' => 'Probation period in months',
            'expires_on' => 'Offer expiry date',
            'candidate_visible_terms' => 'Additional candidate-visible terms',
            'company_name' => 'Current brand / company name',
            'authorized_signatory' => 'Approving HR user',
        );
    }

    public function sanitize(string $html): string
    {
        return (new RichTextSanitizer())->sanitize(
            $html,
            array_keys($this->supportedFields()),
            array(
                'max_length' => 500000,
                'required_message' => 'Offer template content is required.',
            )
        );
    }

    public function assertKnownMergeFields(string $html): void
    {
        (new RichTextSanitizer())->assertKnownMergeFields($html, array_keys($this->supportedFields()));
    }

    /** @return array<string,string> */
    public function mergeValues(array $offer): array
    {
        return array(
            'candidate_name' => (string) ($offer['candidate_name'] ?? ''),
            'today' => date('Y-m-d'),
            'job_title' => trim((string) ($offer['position_name'] ?? '')) !== ''
                ? (string) $offer['position_name']
                : (string) ($offer['job_title'] ?? ''),
            'department_name' => (string) ($offer['department_name'] ?? ''),
            'designation_name' => (string) ($offer['designation_name'] ?? ''),
            'branch_name' => (string) ($offer['branch_name'] ?? ''),
            'employment_type' => str_replace('_', ' ', (string) ($offer['employment_type'] ?? '')),
            'initial_employment_stage' => ucwords(str_replace('_', ' ', (string) ($offer['initial_employment_stage'] ?? ''))),
            'reporting_manager' => (string) ($offer['reporting_manager_name'] ?? ''),
            'joining_date' => (string) ($offer['joining_date'] ?? ''),
            'offered_ctc' => (string) ($offer['offered_ctc'] ?? ''),
            'currency_code' => (string) ($offer['currency_code'] ?? ''),
            'probation_months' => (string) ($offer['probation_months'] ?? ''),
            'expires_on' => (string) ($offer['expires_on'] ?? ''),
            'candidate_visible_terms' => (string) ($offer['candidate_visible_terms'] ?? ''),
            'company_name' => (string) ($offer['brand_name'] ?? ''),
            'authorized_signatory' => (string) ($offer['approved_by_name'] ?? 'HR approver'),
        );
    }

    /**
     * Report exactly which fields a template uses and which values are missing.
     *
     * @return array{used:array<int,string>,missing:array<int,string>,unknown:array<int,string>,ready:bool}
     */
    public function readiness(string $html, array $offer): array
    {
        preg_match_all('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', $html, $matches);
        $used = array_values(array_unique((array) ($matches[1] ?? array())));
        $supported = $this->supportedFields();
        $values = $this->mergeValues($offer);
        $missing = array();
        $unknown = array();
        foreach ($used as $field) {
            if (!array_key_exists($field, $supported)) {
                $unknown[] = $field;
                continue;
            }
            if (trim((string) ($values[$field] ?? '')) === '') {
                $missing[] = $field;
            }
        }
        return array(
            'used' => $used,
            'missing' => $missing,
            'unknown' => $unknown,
            'ready' => empty($missing) && empty($unknown),
        );
    }

    public function render(string $html, array $offer): string
    {
        $html = $this->sanitize($html);
        $values = $this->mergeValues($offer);
        foreach ($values as $key => $value) {
            $html = preg_replace(
                '/\{\{\s*' . preg_quote($key, '/') . '\s*\}\}/',
                htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'),
                $html
            );
        }
        if (preg_match('/\{\{\s*[a-zA-Z0-9_]+\s*\}\}/', $html, $match)) {
            throw new \InvalidArgumentException('Offer letter contains an unresolved merge field: ' . $match[0] . '.');
        }
        return $html;
    }

}
