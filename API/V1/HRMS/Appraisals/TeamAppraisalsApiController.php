<?php

namespace Api\V1\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalTeamResultModel;
use App\Services\HRMS\Appraisals\AppraisalManagerReviewService;
use Throwable;

/**
 * Team Appraisals workspace API controller.
 *
 * Phase 4A routes manager review operations to the manager-review domain and
 * team result reads to a dedicated read-only, team-scoped result model.
 */
class TeamAppraisalsApiController extends AppraisalsBaseApiController
{
    /** @var AppraisalManagerReviewService */
    protected $managerReviewService;

    /** @var AppraisalTeamResultModel */
    protected $teamResultModel;

    public function __construct()
    {
        parent::__construct();
        $this->managerReviewService = new AppraisalManagerReviewService();
        $this->teamResultModel = new AppraisalTeamResultModel();
    }

    public function team_reviews_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage'), 'Forbidden: your HRMS role does not have permission to view team reviews.');
        if ($permissionError) { return $permissionError; }
        try {
            return $this->hrmsJsonSuccess(
                $this->managerReviewService->getTeamReviewPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->teamReviewFilters(), $this->getHrmsContext()),
                'Team reviews loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_team_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.team_reviews.manage', 'appraisals.team_reviews.save_draft'), 'Forbidden: your HRMS role does not have permission to save team reviews.');
        if ($permissionError) { return $permissionError; }
        try {
            $review = $this->managerReviewService->saveTeamReviewDraft($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('selected_assignment' => $review), 'Team review draft saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function submit_team_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.team_reviews.manage', 'appraisals.team_reviews.submit_to_hr'), 'Forbidden: your HRMS role does not have permission to submit team reviews.');
        if ($permissionError) { return $permissionError; }
        try {
            $review = $this->managerReviewService->submitTeamReview($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('selected_assignment' => $review), 'Team review submitted to the next appraisal stage.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function send_back_team_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.team_reviews.manage', 'appraisals.team_reviews.send_back'), 'Forbidden: your HRMS role does not have permission to send team reviews back.');
        if ($permissionError) { return $permissionError; }
        try {
            $payload = $this->requestPayload();
            $review = $this->managerReviewService->sendBackTeamReview($this->getHrmsBrandId(), $this->getHrmsUserId(), $payload, $this->getHrmsContext(), $this->requestMeta());
            $destination = strtolower(trim((string) ($payload['send_back_to'] ?? 'employee')));
            $message = $destination === 'manager' ? 'Manager review reopened as draft.' : 'Self review sent back to employee.';
            return $this->hrmsJsonSuccess(array('selected_assignment' => $review), $message);
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function team_results_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.results.view_team', 'appraisals.team_reviews.view', 'appraisals.team_reviews.manage', 'appraisals.results.view_all', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to view team appraisal results.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $data = $this->teamResultModel->getTeamResultsPageData(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->hrmsJsonSuccess($data, 'Team appraisal results loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function export_team_results()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) { return $loginResult; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.results.view_team', 'appraisals.team_reviews.view', 'appraisals.team_reviews.manage', 'appraisals.results.view_all', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to export team appraisal results.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $export = $this->teamResultModel->buildTeamResultsExportCsv(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . (string) ($export['filename'] ?? 'team-appraisal-results.csv') . '"')
                ->setBody((string) ($export['content'] ?? ''));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to export team appraisal results.', $e, 400);
        }
    }

    public function team_appraisals_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to view team appraisals.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'queue')));
            $filters = $this->request->getGet();
            $context = $this->getHrmsContext();
            $payload = array('workspace' => 'team-appraisals', 'tab' => $tab, 'queue' => null, 'results' => null);
            if ($tab === 'results') {
                $payload['results'] = $this->teamResultModel->getTeamResultsPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $context);
            } else {
                $payload['queue'] = $this->managerReviewService->getTeamReviewPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $context);
                $payload['tab'] = 'queue';
            }
            return $this->hrmsJsonSuccess($payload, 'Team appraisals data loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }
}
