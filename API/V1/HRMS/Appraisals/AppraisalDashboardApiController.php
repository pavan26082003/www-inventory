<?php

namespace Api\V1\HRMS\Appraisals;

use Throwable;
use App\Models\HRMS\Appraisals\AppraisalDashboardModel;

/**
 * Appraisal Dashboard workspace API controller.
 * Extracted from HRMSAppraisalsApiController without changing method bodies.
 */

class AppraisalDashboardApiController extends AppraisalsBaseApiController
{
    public function __construct()
    {
        parent::__construct();
        $this->appraisalsModel = new AppraisalDashboardModel();
    }

    public function appraisals()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireAppraisalsAccess();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $filters = $this->leaderboardFilters();
            $data = $this->appraisalsModel->getLeaderboardPageData(
                $brandId,
                $filters,
                $this->getHrmsContext()
            );

            return $this->renderHrmsPartial('appraisals', $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Appraisals leaderboard.', $e, 500);
        }
    }

    public function leaderboard_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireAppraisalsAccess();
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $brandId = $this->getHrmsBrandId();
            $filters = $this->leaderboardFilters();
            $data = $this->appraisalsModel->getLeaderboardPageData(
                $brandId,
                $filters,
                $this->getHrmsContext()
            );

            return $this->hrmsJsonSuccess($data, 'Appraisals leaderboard loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function overview_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.overview.view', 'appraisals.self_review.view', 'appraisals.team_reviews.view', 'appraisals.cycles.view', 'appraisals.results.view', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to view appraisal overview.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->appraisalsModel->getOverviewPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->getHrmsContext(), array('cycle_id' => (int) ($this->request->getGet('cycle_id') ?? 0))), 'Appraisal overview loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function reports_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.cycles.view', 'appraisals.manage'), 'Forbidden: your HRMS role does not have permission to view appraisal reports.');
        if ($permissionError) { return $permissionError; }
        try {
            return $this->hrmsJsonSuccess($this->appraisalsModel->getAppraisalReportsData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->request->getGet(), $this->getHrmsContext()), 'Appraisal reports loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function dashboard_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.overview.view', 'appraisals.self_review.view', 'appraisals.team_reviews.view', 'appraisals.cycles.view', 'appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to view the appraisal dashboard.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'overview')));
            $payload = $this->appraisalsModel->getAppraisalDashboardWorkspaceData(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $tab,
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->hrmsJsonSuccess($payload, 'Appraisal dashboard data loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function export_reports()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) { return $loginResult; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.view_all', 'appraisals.results.publish', 'appraisals.manage'), 'Forbidden: your HRMS role does not have permission to export appraisal reports.');
        if ($permissionError) { return $permissionError; }
        try {
            $export = $this->appraisalsModel->exportAppraisalReportsCsv($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->request->getGet(), $this->getHrmsContext());
            $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($export['filename'] ?? ('appraisal-reports-' . date('Ymd-His') . '.csv')));
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->setBody((string) ($export['content'] ?? ''));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to export appraisal reports.', $e, 500);
        }
    }

}
