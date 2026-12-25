<?php

namespace Api\V1\HRMS\Recruitment;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\Recruitment\HiringRequestModel;
use App\Services\HRMS\Recruitment\HiringRequestWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\RecruitmentCommunicationOutboxService;

/** Shared Recruitment API behavior. PHP 7.4 compatible. */
class RecruitmentBaseApiController extends HRMSBaseController
{
    /** @var HiringRequestModel */
    protected $hiringRequestModel;

    /** @var bool Avoid repeated due-mail checks within the same HTTP request. */
    private static $communicationTicked = false;

    public function __construct()
    {
        parent::__construct();
        $this->hiringRequestModel = new HiringRequestModel();
    }

    protected function guardIntent(string $intent)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        if (!RecruitmentPermissionResolver::can($this->getHrmsPermissions(), $intent)) {
            return $this->hrmsJsonError('You do not have permission to access this Recruitment action.', 403);
        }

        // No separate CLI command is required. Each normal Recruitment API request
        // opportunistically drains a small batch of due candidate communications.
        // A dedicated controller endpoint is also available for a web scheduler/manual trigger.
        $this->tickDueRecruitmentCommunications();

        return null;
    }

    /**
     * Process a small due-mail batch without making Recruitment depend on a separate Spark command.
     *
     * This is intentionally best-effort: mail delivery failure must never fail the HR action
     * the user is performing. The outbox keeps retry state/history for later processing.
     */
    protected function tickDueRecruitmentCommunications(int $limit = 5): void
    {
        if (self::$communicationTicked) {
            return;
        }
        self::$communicationTicked = true;

        $brandId = (int) $this->getHrmsBrandId();
        if ($brandId <= 0) {
            return;
        }

        try {
            (new RecruitmentCommunicationOutboxService())->processDue(
                $brandId,
                max(1, min(20, (int) $limit))
            );
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment due communication tick failed: ' . $e->getMessage());
        }
    }

    protected function loadHiringRequestWithAccess(int $requestId): array
    {
        if ($requestId <= 0) {
            return array(null, $this->hrmsJsonError('Hiring request ID is missing. Please refresh and try again.', 422));
        }

        $request = $this->hiringRequestModel->getHiringRequestById($this->getHrmsBrandId(), $requestId);
        if (empty($request)) {
            return array(null, $this->hrmsJsonError('Hiring request was not found for this company.', 404));
        }

        $scopeMode = RecruitmentPermissionResolver::hiringRequestScopeMode($this->getHrmsPermissions());
        try {
            (new HiringRequestWorkflowService())->assertCanAccessRequest($request, $this->getHrmsUserId(), $scopeMode);
        } catch (\Throwable $e) {
            return array(null, $this->hrmsJsonError($e->getMessage(), 403));
        }

        return array($request, null);
    }

    protected function safeJson(callable $callback, string $message)
    {
        try {
            $data = $callback();
            return $this->hrmsJsonSuccess(is_array($data) ? $data : array(), $message);
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete Recruitment action.', 500);
        }
    }

    /**
     * Soft-disable retired Recruitment mutating surfaces while keeping historical
     * tables/services readable. Prefer 410 over silent success.
     */
    protected function retiredRecruitmentMutation(string $message)
    {
        return $this->hrmsJsonError($message, 410);
    }

    protected function payloadId(array $payload, array $keys): int
    {
        foreach ($keys as $key) {
            if (!array_key_exists($key, $payload)) {
                continue;
            }
            $value = $payload[$key];
            if (is_int($value)) {
                return max(0, $value);
            }
            $value = trim((string) $value);
            if ($value !== '' && is_numeric($value)) {
                return max(0, (int) $value);
            }
        }
        return 0;
    }

    protected function inputData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }
}
