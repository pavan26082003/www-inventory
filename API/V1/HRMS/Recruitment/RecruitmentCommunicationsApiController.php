<?php

namespace Api\V1\HRMS\Recruitment;

use App\Services\HRMS\Recruitment\RecruitmentCommunicationOutboxService;

/**
 * Recruitment communication processing endpoint.
 *
 * Keeps scheduled candidate mail processing inside the existing Controller + Service
 * architecture instead of a separate CodeIgniter Spark command.
 *
 * Scheduler setup (external web cron / Task Scheduler):
 *   POST /hrms/admin/recruitment/communications/process-due
 *   Header: X-HRMS-Recruitment-Scheduler-Token: <env HRMS_RECRUITMENT_SCHEDULER_TOKEN>
 *   Body/query: brand_id (required for token auth), limit (optional, 1-500, default 100)
 *
 * Authenticated HR users with communications.manage may also invoke this endpoint
 * without the scheduler token (brand comes from the logged-in HRMS session).
 */
class RecruitmentCommunicationsApiController extends RecruitmentBaseApiController
{
    public function health()
    {
        $guard=$this->guardIntent('communications.manage');if($guard)return $guard;
        return $this->safeJson(function(){return (new RecruitmentCommunicationOutboxService())->health($this->getHrmsBrandId());},
            'Recruitment email queue health loaded.');
    }

    public function processDue()
    {
        $payload = $this->inputData();
        $limit = (int) ($payload['limit'] ?? $this->request->getGet('limit') ?? 100);
        $limit = max(1, min(500, $limit));

        $schedulerAuth = $this->authenticateSchedulerToken();
        if ($schedulerAuth === true) {
            $brandId = \App\Services\HRMS\FactorOrganizationKey::id($payload['brand_id'] ?? $this->request->getGet('brand_id') ?? '');
            if ($brandId === '') {
                return $this->hrmsJsonError('brand_id is required when using the Recruitment scheduler token.', 422);
            }

            return $this->safeJson(function () use ($brandId, $limit) {
                $result = (new RecruitmentCommunicationOutboxService())->processDue($brandId, $limit);
                return array(
                    'brand_id' => $brandId,
                    'processed' => (int) ($result['processed'] ?? 0),
                    'sent' => (int) ($result['sent'] ?? 0),
                    'failed' => (int) ($result['failed'] ?? 0),
                    'retrying' => (int) ($result['retrying'] ?? 0),
                    'delivery_outcome_unknown' => (int) ($result['delivery_outcome_unknown'] ?? 0),
                    'skipped' => (int) ($result['skipped'] ?? 0),
                    'mode' => 'scheduler_token',
                );
            }, 'Due Recruitment communications processed.');
        }

        if (is_object($schedulerAuth)) {
            return $schedulerAuth;
        }

        $guard = $this->guardIntent('communications.manage');
        if ($guard) {
            return $guard;
        }

        return $this->safeJson(function () use ($limit) {
            $result = (new RecruitmentCommunicationOutboxService())->processDue(
                $this->getHrmsBrandId(),
                $limit
            );

            return array(
                'processed' => (int) ($result['processed'] ?? 0),
                'sent' => (int) ($result['sent'] ?? 0),
                'failed' => (int) ($result['failed'] ?? 0),
                'retrying' => (int) ($result['retrying'] ?? 0),
                'delivery_outcome_unknown' => (int) ($result['delivery_outcome_unknown'] ?? 0),
                'skipped' => (int) ($result['skipped'] ?? 0),
                'mode' => 'authenticated_session',
            );
        }, 'Due Recruitment communications processed.');
    }

    /**
     * @return true|null|\CodeIgniter\HTTP\ResponseInterface true when token auth succeeds;
     *         Response on hard failure; null when no scheduler token was supplied.
     */
    private function authenticateSchedulerToken()
    {
        $provided = trim((string) $this->request->getHeaderLine('X-HRMS-Recruitment-Scheduler-Token'));
        if ($provided === '') {
            $provided = trim((string) ($this->request->getGet('scheduler_token') ?? $this->request->getPost('scheduler_token') ?? ''));
        }
        if ($provided === '') {
            return null;
        }

        $expected = trim((string) getenv('HRMS_RECRUITMENT_SCHEDULER_TOKEN'));
        if ($expected === '') {
            return $this->hrmsJsonError(
                'Recruitment scheduler token is not configured. Set HRMS_RECRUITMENT_SCHEDULER_TOKEN in the environment.',
                503
            );
        }

        $ok = function_exists('hash_equals') ? hash_equals($expected, $provided) : ($expected === $provided);
        if (!$ok) {
            return $this->hrmsJsonError('Invalid Recruitment scheduler token.', 403);
        }

        return true;
    }
}
