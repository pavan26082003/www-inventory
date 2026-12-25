<?php

namespace App\Services\HRMS\Recruitment;

use App\Services\HRMS\Support\RichTextSanitizer;

/**
 * Governed onboarding acknowledgement template sanitizer and renderer.
 * PHP 7.4 compatible.
 */
class OnboardingAcknowledgementTemplateRenderer
{
    /** @return array<string,string> */
    public function supportedFields(): array
    {
        return array(
            'candidate_name' => 'Candidate full name',
            'employee_name' => 'Employee name (candidate name before conversion)',
            'candidate_email' => 'Candidate email',
            'candidate_mobile' => 'Candidate mobile',
            'job_title' => 'Approved job / position title',
            'department_name' => 'Approved department',
            'designation_name' => 'Designation title',
            'branch_name' => 'Joining branch / work location',
            'joining_date' => 'Approved joining date',
            'reporting_manager' => 'Reporting manager',
            'employment_type' => 'Employment type',
            'company_name' => 'Company name',
            'asset_items' => 'Governed asset and access handover list',
            'asset_list' => 'Governed asset and access handover list',
            'asset_acknowledgement_date' => 'Asset acknowledgement generation date',
            'today' => 'Generation date',
        );
    }

    public function sanitize(string $html): string
    {
        return (new RichTextSanitizer())->sanitize(
            $html,
            array_keys($this->supportedFields()),
            array(
                'max_length' => 500000,
                'required_message' => 'Onboarding letter content is required.',
            )
        );
    }

    /**
     * @param array<string,mixed> $context
     */
    public function render(string $html, array $context): string
    {
        $html = $this->sanitize($html);
        $assetItems = isset($context['asset_items_html'])
            ? (string) $context['asset_items_html']
            : '<p>No asset or access handover items are recorded.</p>';
        $assetItems = (new RichTextSanitizer())->sanitize(
            $assetItems,
            array(),
            array('required_message' => 'Asset handover content is unavailable.')
        );

        $values = array(
            'candidate_name' => $context['candidate_name'] ?? '',
            'employee_name' => $context['employee_name'] ?? ($context['candidate_name'] ?? ''),
            'candidate_email' => $context['candidate_email'] ?? '',
            'candidate_mobile' => $context['candidate_mobile'] ?? '',
            'job_title' => $context['job_title'] ?? '',
            'department_name' => $context['department_name'] ?? ($context['department'] ?? ''),
            'designation_name' => $context['designation_name'] ?? '',
            'branch_name' => $context['branch_name'] ?? '',
            'joining_date' => $context['joining_date'] ?? '',
            'reporting_manager' => $context['reporting_manager'] ?? ($context['reporting_manager_name'] ?? ''),
            'employment_type' => str_replace('_', ' ', (string) ($context['employment_type'] ?? '')),
            'company_name' => $context['company_name'] ?? ($context['brand_name'] ?? ''),
            'today' => $context['today'] ?? date('Y-m-d'),
            'asset_acknowledgement_date' => $context['asset_acknowledgement_date'] ?? ($context['today'] ?? date('Y-m-d')),
        );
        foreach ($values as $key => $value) {
            $html = preg_replace(
                '/\{\{\s*' . preg_quote($key, '/') . '\s*\}\}/',
                htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'),
                $html
            );
        }
        $html = preg_replace('/\{\{\s*asset_items\s*\}\}/', $assetItems, $html);
        $html = preg_replace('/\{\{\s*asset_list\s*\}\}/', $assetItems, $html);
        if (preg_match('/\{\{\s*[a-zA-Z0-9_]+\s*\}\}/', $html, $match)) {
            throw new \InvalidArgumentException('Onboarding letter contains an unresolved merge field: ' . $match[0] . '.');
        }
        return $html;
    }
}
