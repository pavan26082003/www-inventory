<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSAppraisalsModel;
use App\Models\HRMS\HRMSPerformanceRulesModel;
use Throwable;

/**
 * HRMS Appraisals controller.
 * Current version: read-only performance leaderboard.
 * PHP 7.4.33 compatible.
 */
class HRMSAppraisalsApiController extends HRMSBaseController
{
    protected $appraisalsModel;

    public function __construct()
    {
        parent::__construct();
        $this->appraisalsModel = new HRMSAppraisalsModel();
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
            return $this->renderHrmsPartial('appraisals/approval-desk', $viewData);
        } catch (Throwable $e) {
            return $this->hrmsHtmlException('Unable to load Appraisal Approval Desk.', $e, 500);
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


    public function settings_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.settings.view', 'appraisals.settings.manage'),
            'Forbidden: your HRMS role does not have permission to view appraisal settings.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $data = $this->appraisalsModel->getSettingsPageData(
                $this->getHrmsBrandId(),
                $this->getHrmsContext()
            );

            return $this->hrmsJsonSuccess($data, 'Appraisal settings loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_settings()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.settings.manage'),
            'Forbidden: your HRMS role does not have permission to update appraisal settings.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $payload = $this->requestPayload();
            $agent = $this->request->getUserAgent();
            $saved = $this->appraisalsModel->saveWorkflowSettings(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $payload,
                array(
                    'ip_address' => $this->request->getIPAddress(),
                    'user_agent' => $agent ? $agent->getAgentString() : '',
                )
            );

            return $this->hrmsJsonSuccess(array(
                'settings' => $saved,
                'cards' => $this->appraisalsModel->getSettingsPageData($this->getHrmsBrandId(), $this->getHrmsContext())['cards'] ?? array(),
            ), 'Appraisal settings saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }



    public function templates_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.view', 'appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to view appraisal templates.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $data = $this->appraisalsModel->getTemplatePageData(
                $this->getHrmsBrandId(),
                $this->templateFilters(),
                $this->getHrmsContext()
            );

            return $this->hrmsJsonSuccess($data, 'Appraisal templates loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_template()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal templates.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $template = $this->appraisalsModel->saveTemplate(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );

            return $this->hrmsJsonSuccess(array('template' => $template), 'Template saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_template_question()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal template questions.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $template = $this->appraisalsModel->saveTemplateQuestion(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );

            return $this->hrmsJsonSuccess(array('template' => $template), 'Template question saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function delete_template_question()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) {
            return $blocked;
        }

        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal template questions.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $template = $this->appraisalsModel->deleteTemplateQuestion(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );

            return $this->hrmsJsonSuccess(array('template' => $template), 'Template question removed.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_question_bank()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal question bank.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $item = $this->appraisalsModel->saveQuestionBankItem(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess(array('question_bank_item' => $item), 'Question bank item saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function add_bank_question_to_template()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal templates.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $template = $this->appraisalsModel->addQuestionBankToTemplate(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess(array('template' => $template), 'Question bank item added to template.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_template_section()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal template sections.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $template = $this->appraisalsModel->saveTemplateSection(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess(array('template' => $template), 'Template section saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function save_kra_library()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal KRA library.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $kra = $this->appraisalsModel->saveKraLibraryItem(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess(array('kra_item' => $kra), 'KRA / goal item saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function add_kra_to_template()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.templates.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal templates.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $template = $this->appraisalsModel->addKraToTemplate(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess(array('template' => $template), 'KRA / goal added to template.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }




    public function cycles_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.view', 'appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to view appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->appraisalsModel->getCyclePageData($this->getHrmsBrandId(), $this->cycleFilters(), $this->getHrmsContext()), 'Appraisal cycles loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to manage appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try { $cycle = $this->appraisalsModel->saveCycle($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function publish_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to publish appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try { $cycle = $this->appraisalsModel->publishCycle($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle published and assignments prepared.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function close_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage'), 'Forbidden: your HRMS role cannot close appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->appraisalsModel->closeAppraisalCycle($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle closed.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function force_close_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        // Privileged: exact permission only — no coarse manage fallback.
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.force_close'), 'Forbidden: force-close requires appraisals.cycles.force_close.');
        if ($permissionError) { return $permissionError; }
        try {
            $result = $this->appraisalsModel->forceCloseAppraisalCycle($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess($result, 'Appraisal cycle force-closed. Incomplete workflow was audited.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function reopen_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage'), 'Forbidden: your HRMS role cannot reopen appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->appraisalsModel->reopenAppraisalCycle($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle reopened.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function cancel_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage'), 'Forbidden: your HRMS role cannot cancel appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->appraisalsModel->cancelAppraisalCycle($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle cancelled. Submitted reviews were preserved.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function archive_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage'), 'Forbidden: your HRMS role cannot archive appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->appraisalsModel->archiveAppraisalCycle($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle archived.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function reopen_assignment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage', 'appraisals.calibration.manage'), 'Forbidden: your HRMS role cannot reopen assignments.');
        if ($permissionError) { return $permissionError; }
        try {
            $row = $this->appraisalsModel->reopenAppraisalAssignment($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess($row, 'Appraisal assignment reopened.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_cycle_reviewer()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to manage cycle reviewers.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->appraisalsModel->saveCycleReviewerOverride(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->requestPayload(),
                $this->requestMeta()
            );
            return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Reviewer mapping saved.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }


    public function self_review_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.self_review.view', 'appraisals.self_review.save_draft', 'appraisals.self_review.submit'), 'Forbidden: your HRMS role does not have permission to view self reviews.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->appraisalsModel->getSelfReviewPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->selfReviewFilters(), $this->getHrmsContext()), 'Self review loaded.'); }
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
            $review = $this->appraisalsModel->saveSelfReviewDraft($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $meta);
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
            $review = $this->appraisalsModel->submitSelfReview($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $meta);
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
            $result = $this->appraisalsModel->uploadSelfReviewEvidenceFile(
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


    public function team_reviews_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.team_reviews.view', 'appraisals.team_reviews.manage'), 'Forbidden: your HRMS role does not have permission to view team reviews.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->appraisalsModel->getTeamReviewPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->teamReviewFilters(), $this->getHrmsContext()), 'Team reviews loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_team_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.team_reviews.manage', 'appraisals.team_reviews.save_draft'), 'Forbidden: your HRMS role does not have permission to save team reviews.');
        if ($permissionError) { return $permissionError; }
        try { $review = $this->appraisalsModel->saveTeamReviewDraft($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_assignment' => $review), 'Team review draft saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function submit_team_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.team_reviews.manage', 'appraisals.team_reviews.submit_to_hr'), 'Forbidden: your HRMS role does not have permission to submit team reviews.');
        if ($permissionError) { return $permissionError; }
        try { $review = $this->appraisalsModel->submitTeamReview($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_assignment' => $review), 'Team review submitted to HR.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function send_back_team_review()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.team_reviews.manage', 'appraisals.team_reviews.send_back'), 'Forbidden: your HRMS role does not have permission to send team reviews back.');
        if ($permissionError) { return $permissionError; }
        try { $review = $this->appraisalsModel->sendBackTeamReview($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_assignment' => $review), 'Self review sent back to employee.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }



    public function calibration_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.calibration.view', 'appraisals.calibration.manage', 'appraisals.calibration.adjust_rating'), 'Forbidden: your HRMS role does not have permission to view HR calibration.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->appraisalsModel->getCalibrationPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->calibrationFilters(), $this->getHrmsContext()), 'HR calibration loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_calibration()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.calibration.manage', 'appraisals.calibration.adjust_rating'), 'Forbidden: your HRMS role does not have permission to save HR calibration.');
        if ($permissionError) { return $permissionError; }
        try { $calibration = $this->appraisalsModel->saveCalibrationDraft($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_calibration' => $calibration), 'Calibration draft saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function finalize_calibration()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.calibration.manage', 'appraisals.calibration.adjust_rating'), 'Forbidden: your HRMS role does not have permission to finalize HR calibration.');
        if ($permissionError) { return $permissionError; }
        try { $calibration = $this->appraisalsModel->finalizeCalibration($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_calibration' => $calibration), 'Calibration finalized and final result prepared.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }


    public function overview_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.overview.view', 'appraisals.self_review.view', 'appraisals.team_reviews.view', 'appraisals.cycles.view', 'appraisals.results.view', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to view appraisal overview.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->appraisalsModel->getOverviewPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->getHrmsContext()), 'Appraisal overview loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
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
                $this->appraisalsModel->getApprovalDeskPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->approvalDeskFilters(), $this->getHrmsContext()),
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
            $result = $this->appraisalsModel->backfillApprovalDeskQueue(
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
            $result = $this->appraisalsModel->saveApprovalDeskAction(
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
        try { return $this->hrmsJsonSuccess($this->appraisalsModel->getFinalResultsPageData($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->finalResultsFilters(), $this->getHrmsContext()), 'Final results loaded.'); }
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
            $export = $this->appraisalsModel->buildFinalResultsExportCsv($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->finalResultsFilters(), $this->getHrmsContext());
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
        try { $result = $this->appraisalsModel->publishFinalResult($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_result' => $result), 'Final result published.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function lock_final_result()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to lock appraisal results.');
        if ($permissionError) { return $permissionError; }
        try { $result = $this->appraisalsModel->lockFinalResult($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_result' => $result), 'Final result locked.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function generate_final_result_letter()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to generate appraisal letters.');
        if ($permissionError) { return $permissionError; }
        try { $data = $this->appraisalsModel->generateFinalResultLetter($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess($data, 'Appraisal letter generated.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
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
            $stream = $this->appraisalsModel->streamAppraisalLetterFile(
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


    public function generate_final_result_action_requests()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to create appraisal action requests.');
        if ($permissionError) { return $permissionError; }
        try { $data = $this->appraisalsModel->generateFinalResultActionRequests($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess($data, 'Appraisal action requests created.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function process_final_result_action_requests()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.publish', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to process appraisal action requests.');
        if ($permissionError) { return $permissionError; }
        try {
            $data = $this->appraisalsModel->processFinalResultActionRequests($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess($data, 'Appraisal action requests processed.');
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
            return $this->hrmsJsonSuccess($this->appraisalsModel->getEmployeeAppraisalHistory($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->request->getGet(), $this->getHrmsContext()), 'Appraisal history loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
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

    /**
     * Aggregated read APIs for consolidated workspaces.
     * These reuse existing model methods and do not replace dedicated action endpoints.
     */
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

    public function my_appraisal_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        try {
            $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'current')));
            $payload = $this->appraisalsModel->getMyAppraisalWorkspaceData(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $tab,
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->hrmsJsonSuccess($payload, 'My appraisal data loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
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
            $payload = $this->appraisalsModel->getTeamAppraisalsWorkspaceData(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $tab,
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->hrmsJsonSuccess($payload, 'Team appraisals data loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
    }

    public function setup_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(
            array('appraisals.cycles.view', 'appraisals.cycles.manage', 'appraisals.templates.view', 'appraisals.templates.manage', 'appraisals.settings.view', 'appraisals.settings.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to view appraisal setup.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? 'cycles')));
            $payload = $this->appraisalsModel->getAppraisalSetupWorkspaceData(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $tab,
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->hrmsJsonSuccess($payload, 'Appraisal setup data loaded.');
        } catch (Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 400);
        }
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
                'appraisals.manage',
            ),
            'Forbidden: your HRMS role does not have permission to view review and finalize.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $tab = strtolower(trim((string) ($this->request->getGet('tab') ?? $this->request->getGet('stage') ?? 'approval')));
            $payload = $this->appraisalsModel->getReviewFinalizeWorkspaceData(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $tab,
                $this->request->getGet(),
                $this->getHrmsContext()
            );
            return $this->hrmsJsonSuccess($payload, 'Review and finalize data loaded.');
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


    public function acknowledge_final_result()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.results.view_own', 'appraisals.results.view', 'appraisals.results.manage'), 'Forbidden: your HRMS role does not have permission to acknowledge appraisal results.');
        if ($permissionError) { return $permissionError; }
        try { $result = $this->appraisalsModel->acknowledgeFinalResult($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('selected_result' => $result), 'Appraisal result acknowledged.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }


    private function approvalDeskFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array(
            'assignment_id' => isset($payload['assignment_id']) ? (int) $payload['assignment_id'] : 0,
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'level' => isset($payload['level']) ? trim((string) $payload['level']) : 'all',
            'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
        );
    }

    private function finalResultsFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array(
            'result_id' => isset($payload['result_id']) ? (int) $payload['result_id'] : 0,
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
        );
    }

    private function calibrationFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array(
            'calibration_id' => isset($payload['calibration_id']) ? (int) $payload['calibration_id'] : 0,
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
        );
    }

    private function teamReviewFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array(
            'assignment_id' => isset($payload['assignment_id']) ? (int) $payload['assignment_id'] : 0,
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0,
        );
    }

    private function selfReviewFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array('assignment_id' => isset($payload['assignment_id']) ? (int) $payload['assignment_id'] : 0);
    }


    private function cycleFilters(): array
    {
        $get = $this->request->getGet(); $payload = is_array($get) ? $get : array();
        return array('q' => isset($payload['q']) ? trim((string) $payload['q']) : '', 'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all', 'cycle_type' => isset($payload['cycle_type']) ? trim((string) $payload['cycle_type']) : 'all', 'cycle_id' => isset($payload['cycle_id']) ? (int) $payload['cycle_id'] : 0);
    }

    private function templateFilters(): array
    {
        $get = $this->request->getGet();
        $payload = is_array($get) ? $get : array();

        return array(
            'q' => isset($payload['q']) ? trim((string) $payload['q']) : '',
            'status' => isset($payload['status']) ? trim((string) $payload['status']) : 'all',
            'question_type' => isset($payload['question_type']) ? trim((string) $payload['question_type']) : 'all',
            'template_id' => isset($payload['template_id']) ? (int) $payload['template_id'] : 0,
        );
    }

    private function requestMeta(): array
    {
        $agent = $this->request->getUserAgent();
        return array(
            'ip_address' => $this->request->getIPAddress(),
            'user_agent' => $agent ? $agent->getAgentString() : '',
        );
    }

    private function requestPayload(): array
    {
        $post = $this->request->getPost();
        if (is_array($post) && !empty($post)) {
            return $post;
        }

        $raw = $this->request->getBody();
        $json = json_decode((string) $raw, true);
        if (is_array($json)) {
            return $json;
        }

        return array();
    }


    private function requireAppraisalsAccess()
    {
        if ($this->hasAnyHrmsPermission(array('appraisals.view', 'appraisals.manage', 'appreciation.view'))) {
            return null;
        }

        $context = $this->getHrmsContext();
        if ((int) ($context['hrms_user_id'] ?? 0) > 0) {
            return null;
        }

        return $this->requireAnyHrmsPermission(
            array('appraisals.view', 'appraisals.manage', 'appreciation.view'),
            'Forbidden: your HRMS role does not have permission to view appraisals.'
        );
    }

    private function leaderboardFilters()
    {
        $get = $this->request->getGet();
        $post = $this->request->getPost();
        $payload = is_array($get) ? $get : [];

        if (is_array($post) && !empty($post)) {
            $payload = array_merge($payload, $post);
        }

        if (empty($payload)) {
            $raw = $this->request->getBody();
            $json = json_decode((string) $raw, true);
            if (is_array($json)) {
                $payload = $json;
            }
        }

        $defaultMonth = isset($payload['period_month']) && $payload['period_month'] !== ''
            ? trim((string) $payload['period_month'])
            : $this->appraisalsModel->getLatestAvailableMonth($this->getHrmsBrandId());

        $rulesModel = new HRMSPerformanceRulesModel();
        $defaultPeriodType = (string) ($rulesModel->getRulesForBrand($this->getHrmsBrandId())['default_appraisal_period_type'] ?? 'monthly');

        return [
            'period_type' => isset($payload['period_type']) && $payload['period_type'] !== ''
                ? trim((string) $payload['period_type'])
                : $defaultPeriodType,
            'period_month' => $defaultMonth,
            'period_year' => isset($payload['period_year']) ? trim((string) $payload['period_year']) : date('Y'),
            'quarter' => isset($payload['quarter']) ? (int) $payload['quarter'] : 0,
            'half' => isset($payload['half']) ? (int) $payload['half'] : 0,
            'period_start' => isset($payload['period_start']) ? trim((string) $payload['period_start']) : '',
            'period_end' => isset($payload['period_end']) ? trim((string) $payload['period_end']) : '',
            'branch_id' => isset($payload['branch_id']) ? (int) $payload['branch_id'] : 0,
            'department_id' => isset($payload['department_id']) ? (int) $payload['department_id'] : 0,
            'designation_id' => isset($payload['designation_id']) ? (int) $payload['designation_id'] : 0,
            'category' => isset($payload['category']) ? trim((string) $payload['category']) : 'overall',
            'top_count' => isset($payload['top_count']) ? (int) $payload['top_count'] : 25,
        ];
    }
}
