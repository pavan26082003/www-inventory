<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentBaseModel;
use App\Models\HRMS\Recruitment\RecruitmentReferralModel;

/**
 * Employee referral token, attribution and privacy-safe status workflow.
 * A referral is counted only after a candidate submits an application through a valid token.
 * PHP 7.4 compatible.
 */
class RecruitmentReferralService extends RecruitmentBaseModel
{
    /** @var RecruitmentReferralModel */
    private $referrals;

    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
        $this->referrals = new RecruitmentReferralModel($this->db);
    }

    public function overview($brandId, int $userId, array $permissions = array()): array
    {
        $employee = $this->referrals->getEmployee($brandId, $userId);
        if (empty($employee)) { throw new \InvalidArgumentException('Employee profile was not found.'); }
        $policy = $this->referrals->getPolicy($brandId);
        $eligibility = $this->employeeEligibility($employee, $policy, $permissions);
        $careers = $this->referrals->getCareersSettings($brandId);

        $careersToken = trim((string) ($careers['public_token'] ?? ''));
        $careersEnabled = !empty($careers['enabled']) && $careersToken !== '';
        $careersPage = array(
            'enabled' => $careersEnabled,
            'url' => $careersEnabled ? site_url('hrms/public/recruitment/careers/' . rawurlencode($careersToken)) : '',
        );

        $canRefer = !empty($policy['enabled']) && !empty($eligibility['eligible']);
        $careersShare = array();
        if ($canRefer && $careersEnabled) {
            $link = $this->ensureShareLink($brandId, $employee, null, 'careers');
            $careersShare = array(
                'link_id' => (int) ($link['id'] ?? 0),
                'url' => $careersPage['url'] . '?ref=' . rawurlencode((string) ($link['token'] ?? '')),
                'clicks' => (int) ($link['click_count'] ?? 0),
                'conversions' => (int) ($link['conversion_count'] ?? 0),
            );
        }

        // Public roles remain browseable by every authenticated employee.
        // Referral eligibility controls only the referral action, not role visibility.
        $jobs = array();
        foreach ($this->referrals->publicJobs($brandId) as $job) {
            $sourceToken = trim((string) ($job['source_token'] ?? ''));
            if ($sourceToken === '') { continue; }
            $job['public_detail_url'] = site_url('hrms/public/recruitment/job/' . rawurlencode($sourceToken));
            $job['referral_share_url'] = '';
            $job['referral_clicks'] = 0;
            $job['referral_conversions'] = 0;
            if ($canRefer) {
                $link = $this->ensureShareLink($brandId, $employee, (int) ($job['id'] ?? 0), 'job');
                $job['referral_share_url'] = $job['public_detail_url'] . '?ref=' . rawurlencode((string) ($link['token'] ?? ''));
                $job['referral_clicks'] = (int) ($link['click_count'] ?? 0);
                $job['referral_conversions'] = (int) ($link['conversion_count'] ?? 0);
            }
            $jobs[] = $job;
        }

        $myReferrals = $this->referrals->myReferrals($brandId, $userId, 150);
        $stats = $this->referrals->linkStats($brandId, $userId);
        $summary = array(
            'open_roles' => count($jobs),
            'shared_clicks' => (int) ($stats['clicks'] ?? 0),
            'applications' => count($myReferrals),
            'in_process' => 0,
            'hired' => 0,
        );
        foreach ($myReferrals as $row) {
            $safe = (string) ($row['employee_safe_status'] ?? 'application_received');
            if (in_array($safe, array('in_process','offer_stage'), true)) { $summary['in_process']++; }
            if ($safe === 'hired') { $summary['hired']++; }
        }

        return array(
            'program' => array(
                'enabled' => !empty($policy['enabled']),
                'eligible' => $eligibility['eligible'],
                'message' => $eligibility['message'],
                'terms' => (string) ($policy['terms'] ?? ''),
                'reward_enabled' => !empty($policy['reward_enabled']),
                'reward_note' => (string) ($policy['reward_note'] ?? ''),
                'duplicate_window_days' => (int) ($policy['duplicate_window_days'] ?? 180),
            ),
            'employee' => $employee,
            'careers_page' => $careersPage,
            'careers_share' => $careersShare,
            'jobs' => $jobs,
            'referrals' => $myReferrals,
            'summary' => $summary,
        );
    }

    public function resolvePublicLink(string $token, $brandId, int $jobId = 0): array
    {
        $token = trim($token);
        if ($token === '' || \App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') { return array(); }
        $link = $this->referrals->getActiveLinkByToken($token);
        if (empty($link) || \App\Services\HRMS\FactorOrganizationKey::id($link['brand_id'] ?? '') !== $brandId) { return array(); }
        if ((string) ($link['referrer_status'] ?? '') !== 'active') { return array(); }
        $policy = $this->referrals->getPolicy($brandId);
        if (empty($policy['enabled'])) { return array(); }
        $mode = (string) ($policy['eligibility'] ?? 'all_active_employees');
        if ($mode === 'selected_departments') {
            $eligibleDepartments = array_map('intval', is_array($policy['eligible_department_ids'] ?? null) ? $policy['eligible_department_ids'] : array());
            if (empty($eligibleDepartments) || !in_array((int) ($link['referrer_department_id'] ?? 0), $eligibleDepartments, true)) { return array(); }
        } elseif ($mode === 'hr_only' && !$this->referrals->userCanManageReferrals($brandId, (int) ($link['referrer_user_id'] ?? 0))) {
            return array();
        }

        $linkJobId = (int) ($link['job_id'] ?? 0);
        if ($linkJobId > 0 && $jobId > 0 && $linkJobId !== $jobId) { return array(); }
        if ($linkJobId > 0 && ((string) ($link['job_status'] ?? '') !== 'open' || (int) ($link['job_is_public'] ?? 0) !== 1)) { return array(); }

        return array(
            'referral_link_id' => (int) ($link['id'] ?? 0),
            'referral_token' => (string) ($link['token'] ?? ''),
            'referrer_user_id' => (int) ($link['referrer_user_id'] ?? 0),
            'referrer_employee_code' => $link['referrer_employee_code'] ?? null,
            'referrer_name' => (string) ($link['referrer_name'] ?? 'Employee'),
            'job_id' => $linkJobId,
            'link_type' => (string) ($link['link_type'] ?? 'careers'),
        );
    }

    public function trackPublicClick(array $context): void
    {
        $id = (int) ($context['referral_link_id'] ?? 0);
        if ($id > 0) { $this->referrals->trackClick($id); }
    }

    public function registerSubmittedReferral(array $form, int $submissionId, array $answers, array $context): array
    {
        if ($submissionId <= 0 || empty($context)) { return array(); }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? '');
        $jobId = 0;
        if (in_array((string) ($form['reference_type'] ?? ''), array('job','recruitment_job'), true)) {
            $jobId = (int) ($form['reference_id'] ?? 0);
        }
        if ($jobId <= 0) { $jobId = (int) ($answers['job_id'] ?? 0); }
        $linkJobId = (int) ($context['job_id'] ?? 0);
        if ($linkJobId > 0 && $jobId > 0 && $linkJobId !== $jobId) { return array(); }

        $policy = $this->referrals->getPolicy($brandId);
        $email = strtolower(trim((string) ($answers['email'] ?? '')));
        $mobile = preg_replace('/\D+/', '', (string) ($answers['mobile'] ?? ($answers['phone'] ?? '')));
        $employee = $this->referrals->getEmployee($brandId, (int) ($context['referrer_user_id'] ?? 0));
        $employeeMobile = preg_replace('/\D+/', '', (string) ($employee['mobile'] ?? ''));
        $selfReferral = ($email !== '' && (
            $email === strtolower(trim((string) ($employee['work_email'] ?? ''))) ||
            $email === strtolower(trim((string) ($employee['personal_email'] ?? '')))
        )) || ($mobile !== '' && $employeeMobile !== '' && $mobile === $employeeMobile);
        $eligibilityStatus = 'review_required';
        $eligibilityReason = null;
        if ($selfReferral && empty($policy['allow_self_referral'])) {
            $eligibilityStatus = 'ineligible';
            $eligibilityReason = 'Self-referral is not allowed by the current referral policy.';
        }

        $existing = $this->referrals->getReferralBySubmission($brandId, $submissionId);
        if (!empty($existing)) { return $existing; }
        $name = trim((string) ($answers['full_name'] ?? $answers['name'] ?? ''));
        if ($name === '') { $name = trim((string) ($answers['first_name'] ?? '') . ' ' . (string) ($answers['last_name'] ?? '')); }
        $created = $this->referrals->createSubmittedReferral(
            $brandId,
            (int) ($context['referral_link_id'] ?? 0),
            (int) ($context['referrer_user_id'] ?? 0),
            isset($context['referrer_employee_code']) ? (string) $context['referrer_employee_code'] : null,
            $submissionId,
            $jobId,
            array('name'=>$name,'email'=>$answers['email'] ?? null,'mobile'=>$answers['mobile'] ?? ($answers['phone'] ?? null)),
            $eligibilityStatus,
            $eligibilityReason
        );
        if (!empty($created)) { $this->referrals->incrementConversion((int) ($context['referral_link_id'] ?? 0)); }
        return $created;
    }

    public function finalizeSubmissionAttribution($brandId, array $submission, int $candidateId, array $application, array $answers, bool $applicationExistedBeforeConversion, int $actorUserId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $candidateId <= 0 || empty($application)) { return array(); }
        $submissionId = (int) ($submission['id'] ?? 0);
        $metadata = is_array($answers['_referral'] ?? null) ? $answers['_referral'] : array();
        $referral = $this->referrals->getReferralBySubmission($brandId, $submissionId);

        if (empty($referral) && !empty($metadata['referral_link_id'])) {
            $context = $this->resolvePublicLink((string) ($metadata['referral_token'] ?? ''), $brandId, (int) ($application['job_id'] ?? 0));
            if (!empty($context)) {
                $formContext = array(
                    'brand_id' => $brandId,
                    'reference_type' => 'job',
                    'reference_id' => (int) ($application['job_id'] ?? 0),
                );
                try { $referral = $this->registerSubmittedReferral($formContext, $submissionId, $answers, $context); } catch (\Throwable $e) { $referral = array(); }
            }
        }
        if (empty($referral)) { return array(); }

        $policy = $this->referrals->getPolicy($brandId);
        $eligibilityStatus = (string) ($referral['eligibility_status'] ?? 'review_required');
        $eligibilityReason = $referral['eligibility_reason'] ?? null;
        $applicationId = (int) ($application['id'] ?? 0);
        $existingApplicationReferral = $this->referrals->getReferralByApplication($brandId, $applicationId);
        $attachApplicationId = $applicationId;
        if (!empty($existingApplicationReferral) && (int) ($existingApplicationReferral['id'] ?? 0) !== (int) ($referral['id'] ?? 0)) {
            $eligibilityStatus = 'ineligible';
            $eligibilityReason = 'This application already has an employee referral attribution.';
            $attachApplicationId = 0;
        }

        if ($eligibilityStatus !== 'ineligible') {
            if ($applicationExistedBeforeConversion) {
                $appliedAt = strtotime((string) ($application['applied_at'] ?? '')) ?: 0;
                $submittedAt = strtotime((string) ($submission['created_at'] ?? '')) ?: 0;
                if ($appliedAt > 0 && $submittedAt > 0 && $appliedAt < $submittedAt) {
                    $eligibilityStatus = 'ineligible';
                    $eligibilityReason = 'The candidate already had an application for this job before this referral application was submitted.';
                }
            }
        }

        if ($eligibilityStatus !== 'ineligible') {
            $prior = $this->referrals->findPriorEligibleReferral(
                $brandId,
                $candidateId,
                (int) ($policy['duplicate_window_days'] ?? 180),
                (int) ($referral['id'] ?? 0)
            );
            if (!empty($prior) && (int) ($prior['referrer_user_id'] ?? 0) !== (int) ($referral['referrer_user_id'] ?? 0)) {
                $eligibilityStatus = 'ineligible';
                $eligibilityReason = 'Another employee already owns the valid referral attribution within the configured referral window.';
            }
        }

        if ($eligibilityStatus !== 'ineligible') {
            $eligibilityStatus = 'eligible';
            $eligibilityReason = null;
        }

        $status = $this->safeReferralStatus((string) ($application['application_status'] ?? 'applied'));
        $updated = $this->referrals->updateReferralConversion(
            $brandId,
            (int) ($referral['id'] ?? 0),
            $candidateId,
            $attachApplicationId,
            $status,
            $eligibilityStatus,
            $eligibilityReason
        );
        $this->createTimeline(
            $brandId,
            'application',
            $applicationId,
            'application.employee_referral_attributed',
            'Employee referral attribution recorded',
            $eligibilityStatus === 'eligible' ? 'Application was attributed to an eligible employee referral.' : 'Employee referral was recorded but is not eligible for referral ownership.',
            $actorUserId
        );
        return $updated;
    }

    private function ensureShareLink($brandId, array $employee, ?int $jobId, string $linkType): array
    {
        $userId = (int) ($employee['id'] ?? 0);
        $linkKey = $linkType === 'job' ? 'job:' . (int) $jobId : 'careers';
        $existing = $this->referrals->findShareLink($brandId, $userId, $linkKey);
        if (!empty($existing)) { return $existing; }
        return $this->referrals->createShareLink(
            $brandId,
            $userId,
            isset($employee['employee_code']) ? (string) $employee['employee_code'] : null,
            $jobId,
            $linkType,
            $linkKey,
            bin2hex(random_bytes(24))
        );
    }

    private function employeeEligibility(array $employee, array $policy, array $permissions): array
    {
        if (empty($policy['enabled'])) { return array('eligible'=>false,'message'=>'The employee referral program is currently disabled.'); }
        if ((string) ($employee['status'] ?? '') !== 'active' || (string) ($employee['employment_stage'] ?? '') === 'exited') { return array('eligible'=>false,'message'=>'Only active employees can use referral links.'); }
        $mode = (string) ($policy['eligibility'] ?? 'all_active_employees');
        if ($mode === 'hr_only') {
            $allowed = RecruitmentPermissionResolver::can($permissions, 'referrals.manage') || RecruitmentPermissionResolver::can($permissions, 'setup.manage');
            return array('eligible'=>$allowed,'message'=>$allowed?'You are eligible to use the referral program.':'The referral program is currently limited to HR users.');
        }
        if ($mode === 'selected_departments') {
            $ids = array_map('intval', is_array($policy['eligible_department_ids'] ?? null) ? $policy['eligible_department_ids'] : array());
            $eligible = !empty($ids) && in_array((int) ($employee['department_id'] ?? 0), $ids, true);
            return array('eligible'=>$eligible,'message'=>$eligible?'Your department is eligible for the referral program.':'Your department is not currently eligible for the referral program.');
        }
        return array('eligible'=>true,'message'=>'You are eligible to share referral links for open opportunities.');
    }

    private function safeReferralStatus(string $applicationStatus): string
    {
        if (in_array($applicationStatus, array('hired','onboarding'), true)) { return 'hired'; }
        if (in_array($applicationStatus, array('offered','offer_accepted','selected'), true)) { return 'offer_stage'; }
        if (in_array($applicationStatus, array('rejected','withdrawn'), true)) { return 'closed'; }
        return 'in_process';
    }
}
