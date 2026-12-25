<?php

namespace Api\V1\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalEvidenceModel;
use App\Models\HRMS\Appraisals\AppraisalEmployeeResultModel;
use App\Models\HRMS\Appraisals\AppraisalHistoryModel;
use App\Services\HRMS\Appraisals\AppraisalEmployeeResultService;
use App\Services\HRMS\Appraisals\AppraisalReviewService;
use Throwable;

/**
 * MyAppraisal  workspace API controller.
 * Extracted from HRMSAppraisalsApiController without changing method bodies.
 */
class MyAppraisalApiController extends AppraisalsBaseApiController
{
    /** @var AppraisalReviewService */
    protected $reviewService;

    /** @var AppraisalEvidenceModel */
    protected $evidenceModel;

    /** @var AppraisalEmployeeResultModel */
    protected $employeeResultModel;

    /** @var AppraisalEmployeeResultService */
    protected $employeeResultService;

    /** @var AppraisalHistoryModel */
    protected $historyModel;

    public function __construct()
    {
        parent::__construct();
        $this->reviewService = new AppraisalReviewService();
        $this->evidenceModel = new AppraisalEvidenceModel();
        $this->employeeResultModel = new AppraisalEmployeeResultModel();
        $this->employeeResultService = new AppraisalEmployeeResultService();
        $this->historyModel = new AppraisalHistoryModel();
    }

    public function self_review_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.self_review.view', 'appraisals.self_review.save_draft', 'appraisals.self_review.submit'), 'Forbidden: your HRMS role does not have permission to view self reviews.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->reviewService->getSelfReviewPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->selfReviewFilters(), $this->getHrmsContext()), 'Self review loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_self_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.self_review.save_draft', 'appraisals.self_review.submit'), 'Forbidden: your HRMS role does not have permission to save self reviews.');
        if ($permissionError) { return $permissionError; }
        try {
            $meta = $this->requestMeta();
            $meta['viewer_context'] = $this->getHrmsContext();
            $review = $this->reviewService->saveSelfReviewDraft($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $meta);
            return $this->hrmsJsonSuccess(array('selected_assignment' => $review), 'Self review draft saved.');
        }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function submit_self_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.self_review.submit'), 'Forbidden: your HRMS role does not have permission to submit self reviews.');
        if ($permissionError) { return $permissionError; }
        try {
            $meta = $this->requestMeta();
            $meta['viewer_context'] = $this->getHrmsContext();
            $review = $this->reviewService->submitSelfReview($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $meta);
            return $this->hrmsJsonSuccess(array('selected_assignment' => $review), 'Self review submitted to your reviewer.');
        }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function upload_self_review_evidence()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.self_review.save_draft', 'appraisals.self_review.submit'),
            'Forbidden: your HRMS role does not have permission to upload self-review evidence.'
        );
        if ($permissionError) { return $permissionError; }

        try {
            $payload = $this->requestPayload();
            $file = $this->request->getFile('evidence_file');
            $result = $this->evidenceModel->uploadSelfReviewEvidenceFile(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $payload,
                $file,
                $this->requestMeta()
            );

            return $this->hrmsJsonSuccess($result, 'Evidence file uploaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function history_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.overview.view', 'appraisals.manage'), 'Forbidden: your HRMS role does not have permission to view appraisal history.');
        if ($permissionError) { return $permissionError; }
        try {
            return $this->hrmsJsonSuccess($this->historyModel->getEmployeeAppraisalHistory($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->request->getGet(), $this->getHrmsContext()), 'Appraisal history loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function my_results_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.results.view_own', 'appraisals.results.view', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to view your appraisal results.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $data = $this->employeeResultModel->getMyResultsPageData(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->hrmsJsonSuccess($data, 'My appraisal results loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function export_my_results()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) { return $loginResult; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.results.view_own', 'appraisals.results.view', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to export your appraisal results.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $export = $this->employeeResultModel->buildMyResultsExportCsv(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . (string) ($export['filename'] ?? 'my-appraisal-results.csv') . '"')
                ->setBody((string) ($export['content'] ?? ''));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to export appraisal results.', $e, 400);
        }
    }

    public function my_appraisal_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        // Same intended boundary as sibling My Appraisal endpoints (union by tab).
        $permissionError = $this->requireAnyHrmsPermission(
            array(
                'appraisals.self_review.view',
                'appraisals.self_review.save_draft',
                'appraisals.self_review.submit',
                'appraisals.results.view_own',
                'appraisals.results.view',
                'appraisals.results.view_team',
                'appraisals.results.view_all',
                'appraisals.overview.view',
                'appraisals.manage',
            ),
            'Forbidden: your HRMS role does not have permission to view My Appraisal.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'current')));
            $filters = $this->request->getGet();
            $context = $this->getHrmsContext();
            $payload = array('workspace' => 'my-appraisal', 'tab' => $tab, 'current' => null, 'result' => null, 'history' => null);
            if ($tab === 'result') {
                $payload['result'] = $this->employeeResultModel->getMyResultsPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $context);
            } elseif ($tab === 'history') {
                $payload['history'] = $this->historyModel->getEmployeeAppraisalHistory($this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $context);
            } else {
                $payload['current'] = $this->reviewService->getSelfReviewPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $context);
                $payload['tab'] = 'current';
            }
            return $this->hrmsJsonSuccess($payload, 'My appraisal data loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function acknowledge_final_result()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.view_own', 'appraisals.results.view', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to acknowledge appraisal results.');
        if ($permissionError) { return $permissionError; }
        try { $result = $this->employeeResultService->acknowledgeFinalResult($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_result' => $result), 'Appraisal result acknowledged.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

}
