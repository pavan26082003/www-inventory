<?php

namespace Api\V1\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalResultModel;
use App\Services\HRMS\Appraisals\AppraisalResultService;
use App\Services\HRMS\Appraisals\AppraisalLetterService;
use Throwable;
use App\Models\HRMS\Appraisals\AppraisalWorkflowModel;
use App\Models\HRMS\Appraisals\AppraisalCalibrationModel;
use App\Models\HRMS\Appraisals\AppraisalOutcomeModel;
use App\Services\HRMS\Appraisals\AppraisalWorkflowService;
use App\Services\HRMS\Appraisals\AppraisalCalibrationService;
use App\Services\HRMS\Appraisals\AppraisalOutcomeService;

/**
 * ReviewFinalize workspace API controller.
 * Extracted from HRMSAppraisalsApiController without changing method bodies.
 */
class ReviewFinalizeApiController extends AppraisalsBaseApiController
{
    /** @var AppraisalWorkflowModel */
    protected $workflowModel;
    /** @var AppraisalWorkflowService */
    protected $workflowService;
    /** @var AppraisalCalibrationModel */
    protected $calibrationModel;
    /** @var AppraisalCalibrationService */
    protected $calibrationService;
    /** @var AppraisalResultModel */
    protected $resultModel;
    /** @var AppraisalResultService */
    protected $resultService;
    /** @var AppraisalLetterService */
    protected $letterService;
    /** @var AppraisalOutcomeModel */
    protected $outcomeModel;
    /** @var AppraisalOutcomeService */
    protected $outcomeService;

    public function __construct()
    {
        parent::__construct();
        $this->workflowModel = new AppraisalWorkflowModel();
        $this->workflowService = new AppraisalWorkflowService();
        $this->calibrationModel = new AppraisalCalibrationModel();
        $this->calibrationService = new AppraisalCalibrationService();
        $this->resultModel = new AppraisalResultModel();
        $this->resultService = new AppraisalResultService();
        $this->letterService = new AppraisalLetterService();
        $this->outcomeModel = new AppraisalOutcomeModel();
        $this->outcomeService = new AppraisalOutcomeService();
    }
    public function approval_desk()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array(
                'appraisals.approvals.view',
                'appraisals.approvals.manage',
                'appraisals.approvals.department.manage',
                'appraisals.approvals.management.manage',
                'appraisals.calibration.view',
                'appraisals.results.manage',
                'appraisals.results.publish',
            ),
            'Forbidden: your HRMS role does not have permission to view appraisal approvals.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $viewData = $this->getHrmsBaseViewData(array(
                'page_title' => 'Appraisal Approval Desk',
                'active_page' => 'appraisal-approval-desk',
                'module_key' => 'appraisals',
            ));
            return $this->renderHrmsPartial('appraisal-approval-desk', $viewData);
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Appraisal Approval Desk.', $e, 500);
        }
    }

    public function calibration_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.calibration.view', 'appraisals.calibration.manage', 'appraisals.calibration.adjust_rating'), 'Forbidden: your HRMS role does not have permission to view HR calibration.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->calibrationModel->getCalibrationPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->calibrationFilters(), $this->getHrmsContext()), 'HR calibration loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_calibration()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.calibration.manage', 'appraisals.calibration.adjust_rating'), 'Forbidden: your HRMS role does not have permission to save HR calibration.');
        if ($permissionError) { return $permissionError; }
        try { $calibration = $this->calibrationService->saveCalibrationDraft($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_calibration' => $calibration), 'Calibration draft saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function finalize_calibration()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.calibration.manage', 'appraisals.calibration.adjust_rating'), 'Forbidden: your HRMS role does not have permission to finalize HR calibration.');
        if ($permissionError) { return $permissionError; }
        try { $calibration = $this->calibrationService->finalizeCalibration($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_calibration' => $calibration), 'Calibration finalized and final result prepared.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function calibration_adjustment_history()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.calibration.view', 'appraisals.calibration.manage', 'appraisals.calibration.adjust_rating'),
            'Forbidden: your HRMS role does not have permission to view calibration adjustment history.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $filters = array('calibration_id' => (int) ($this->request->getGet('calibration_id') ?? 0));
            return $this->hrmsJsonSuccess(
                $this->calibrationModel->getCalibrationAdjustmentHistory(
                    $this->getHrmsBrandId(),
                    $this->getHrmsUserId(),
                    $filters,
                    $this->getHrmsContext()
                ),
                'Calibration adjustment history loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function propose_calibration_adjustment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.calibration.manage', 'appraisals.calibration.adjust_rating'),
            'Forbidden: your HRMS role does not have permission to propose calibration adjustments.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $data = $this->calibrationService->proposeCalibrationAdjustment(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->getHrmsContext(),
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess($data, 'Score adjustment proposed.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function approval_desk_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array(
                'appraisals.approvals.view',
                'appraisals.approvals.manage',
                'appraisals.approvals.department.manage',
                'appraisals.approvals.management.manage',
                'appraisals.calibration.view',
                'appraisals.results.manage',
                'appraisals.results.publish',
            ),
            'Forbidden: your HRMS role does not have permission to view appraisal approvals.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            return $this->hrmsJsonSuccess(
                $this->workflowModel->getApprovalDeskPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->approvalDeskFilters(), $this->getHrmsContext()),
                'Appraisal approval desk loaded.'
            );
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function backfill_approval_desk()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array(
                'appraisals.approvals.manage',
                'appraisals.approvals.department.manage',
                'appraisals.approvals.management.manage',
                'appraisals.results.manage',
                'appraisals.results.publish',
                'appraisals.calibration.manage',
            ),
            'Forbidden: your HRMS role does not have permission to build appraisal approval queue.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $payload = $this->requestPayload();
            $filters = array(
                'assignment_id' => isset($payload['assignment_id']) ? (int) $payload['assignment_id'] : 0,
                'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
            );
            $result = $this->workflowService->backfillApprovalDeskQueue(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->getHrmsContext(),
                $filters,
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess($result, 'Approval queue built successfully.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_approval_action()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array(
                'appraisals.approvals.manage',
                'appraisals.approvals.department.manage',
                'appraisals.approvals.management.manage',
                'appraisals.results.manage',
                'appraisals.results.publish',
                'appraisals.calibration.manage',
            ),
            'Forbidden: your HRMS role does not have permission to manage appraisal approvals.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $result = $this->workflowService->saveApprovalDeskAction(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->getHrmsContext(),
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess($result, 'Approval action saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function final_results_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.view', 'appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.results.manage', 'appraisals.results.publish'), 'Forbidden: your HRMS role does not have permission to view appraisal final results.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->resultModel->getFinalResultsPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->finalResultsFilters(), $this->getHrmsContext()), 'Final results loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function mark_appraisal_notification_read()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.view', 'appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.results.manage', 'appraisals.results.publish', 'appraisals.approvals.view', 'appraisals.approvals.manage'), 'Forbidden: your HRMS role does not have permission to update appraisal notifications.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->appraisalsModel->markAppraisalNotificationsRead($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext()), 'Appraisal notification updated.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function export_final_results()
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) { return $loginResult; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.view', 'appraisals.results.view_own', 'appraisals.results.view_team', 'appraisals.results.view_all', 'appraisals.results.manage', 'appraisals.results.publish'), 'Forbidden: your HRMS role does not have permission to export appraisal final results.');
        if ($permissionError) { return $permissionError; }
        try {
            $export = $this->resultModel->buildFinalResultsExportCsv($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->finalResultsFilters(), $this->getHrmsContext());
            $filename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($export['filename'] ?? ('appraisal-final-results-' . date('Ymd-His') . '.csv')));
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->setBody((string) ($export['content'] ?? ''));
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to export appraisal final results.', $e, 500);
        }
    }

    public function publish_final_result()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to publish appraisal results.');
        if ($permissionError) { return $permissionError; }
        try { $result = $this->resultService->publishFinalResult($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_result' => $result), 'Final result published.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

public function publish_final_results_bulk()
{
    if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
    $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to bulk publish appraisal results.');
    if ($permissionError) { return $permissionError; }
    try {
        $data = $this->resultService->publishFinalResultsBulk($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
        $message = !empty($data['failed_count']) ? 'Bulk publish completed with partial outcomes.' : 'Selected final results published.';
        return $this->hrmsJsonSuccess($data, $message);
    } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
}



    public function lock_final_result()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to lock appraisal results.');
        if ($permissionError) { return $permissionError; }
        try { $result = $this->resultService->lockFinalResult($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_result' => $result), 'Final result locked.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function generate_final_result_letter()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to generate appraisal letters.');
        if ($permissionError) { return $permissionError; }
        try { $data = $this->letterService->generateFinalResultLetter($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess($data, 'Appraisal letter generated.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

public function generate_final_result_letters_bulk()
{
    if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
    $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to generate appraisal letters.');
    if ($permissionError) { return $permissionError; }
    try {
        $data = $this->letterService->generateFinalResultLettersBulk($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
        $message = !empty($data['failed_count']) ? 'Bulk letter generation completed with partial outcomes.' : 'Letters generated for selected results.';
        return $this->hrmsJsonSuccess($data, $message);
    } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
}



    public function preview_letter($id = 0)
    {
        return $this->stream_letter($id, 'inline');
    }

    public function download_letter($id = 0)
    {
        return $this->stream_letter($id, 'attachment');
    }

    private function stream_letter($id = 0, string $disposition = 'inline')
    {
        $loginResult = $this->requireHrmsLogin();
        if ($loginResult !== true) {
            return $loginResult;
        }
        $permissionError = $this->requireAnyHrmsPermission(array(
            'appraisals.results.view_own',
            'appraisals.results.view_team',
            'appraisals.results.view_all',
            'appraisals.results.view',
            'appraisals.results.publish',
            'appraisals.results.manage',
            'appraisals.manage',
        ), 'Forbidden: your HRMS role does not have permission to access appraisal letters.');
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $stream = $this->letterService->streamAppraisalLetterFile(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                (int) $id,
                $this->getHrmsContext(),
                $disposition,
                $this->requestMeta()
            );
            $safeName = preg_replace('/[^A-Za-z0-9._\-]+/', '_', (string) ($stream['download_name'] ?? 'appraisal-letter.pdf'));
            $headers = array(
                'Content-Type' => (string) ($stream['mime'] ?? 'application/pdf'),
                'Content-Disposition' => ($disposition === 'attachment' ? 'attachment' : 'inline') . '; filename="' . $safeName . '"',
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
            );
            $binary = @file_get_contents((string) $stream['absolute_path']);
            if ($binary === false) {
                return $this->hrmsJsonError('Letter file not found.', 404);
            }
            $response = $this->response->setStatusCode(200)->setBody($binary);
            foreach ($headers as $key => $value) {
                $response->setHeader($key, $value);
            }
            return $response;
        } catch (Throwable $e) {
            $message = $e->getMessage();
            $status = (stripos($message, 'permission') !== false) ? 403 : 404;
            return $this->hrmsJsonError($message, $status);
        }
    }

    public function outcome_actions_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array(
            'appraisals.manage','appraisals.results.manage','appraisals.results.view_all','appraisals.calibration.manage',
            'appraisals.outcomes.manage','appraisals.outcomes.apply_salary','appraisals.outcomes.apply_job'
        ), 'Forbidden: your HRMS role does not have permission to view appraisal outcome actions.');
        if ($permissionError) { return $permissionError; }
        try {
            $filters = is_array($this->request->getGet()) ? $this->request->getGet() : array();
            return $this->hrmsJsonSuccess($this->outcomeModel->getOutcomeActionsPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $this->getHrmsContext()), 'Outcome actions loaded.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function sync_outcome_actions()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.manage','appraisals.results.manage','appraisals.calibration.manage','appraisals.outcomes.manage'), 'Forbidden: your HRMS role does not have permission to synchronize outcome actions.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->outcomeService->syncApprovedOutcomes($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()), 'Approved appraisal outcomes synchronized.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_outcome_preparation()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.manage','appraisals.results.manage','appraisals.calibration.manage','appraisals.outcomes.manage'), 'Forbidden: your HRMS role does not have permission to prepare appraisal outcomes.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess(array('selected_package' => $this->outcomeService->saveOutcomePreparation($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta())), 'Outcome preparation saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function apply_outcome_item()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array(
            'appraisals.manage','appraisals.results.manage','appraisals.calibration.manage','appraisals.outcomes.manage',
            'appraisals.outcomes.apply_salary','appraisals.outcomes.apply_job',
            'hrms.payroll.manage','hrms.payroll.salary.manage','payroll.manage','users.manage','employees.manage'
        ), 'Forbidden: your HRMS role does not have permission to apply appraisal outcomes.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess(array('selected_package' => $this->outcomeService->applyOutcomeItem($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta())), 'Outcome applied.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function record_outcome_item()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.manage','appraisals.results.manage','appraisals.calibration.manage','appraisals.outcomes.manage'), 'Forbidden: your HRMS role does not have permission to record appraisal outcome completion.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess(array('selected_package' => $this->outcomeService->recordOutcomeItemCompleted($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta())), 'Outcome completion recorded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function review_finalize_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array(
                'appraisals.approvals.view',
                'appraisals.approvals.manage',
                'appraisals.approvals.department.manage',
                'appraisals.approvals.management.manage',
                'appraisals.calibration.view',
                'appraisals.calibration.manage',
                'appraisals.results.publish',
                'appraisals.results.manage',
                'appraisals.results.view_all',
                'appraisals.outcomes.manage',
                'appraisals.outcomes.apply_salary',
                'appraisals.outcomes.apply_job',
                'appraisals.manage',
            ),
            'Forbidden: your HRMS role does not have permission to view review and finalize.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? $this->request->getGet('stage') ?? 'approval')));
            $filters = is_array($this->request->getGet()) ? $this->request->getGet() : array();
            $payload = array('workspace' => 'review-finalize', 'tab' => $tab, 'approval' => null, 'calibration' => null, 'results' => null, 'outcomes' => null);
            if ($tab === 'calibration') {
                $payload['calibration'] = $this->calibrationModel->getCalibrationPageData(
                    $this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $this->getHrmsContext()
                );
            } elseif ($tab === 'results') {
                $payload['results'] = $this->resultModel->getFinalResultsPageData(
                    $this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $this->getHrmsContext()
                );
            } elseif ($tab === 'outcomes') {
                $payload['outcomes'] = $this->outcomeModel->getOutcomeActionsPageData(
                    $this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $this->getHrmsContext()
                );
            } else {
                $payload['approval'] = $this->workflowModel->getApprovalDeskPageData(
                    $this->getHrmsBrandId(), $this->getHrmsUserId(), $filters, $this->getHrmsContext()
                );
                $payload['tab'] = 'approval';
            }
            return $this->hrmsJsonSuccess($payload, 'Review and finalize data loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

}
