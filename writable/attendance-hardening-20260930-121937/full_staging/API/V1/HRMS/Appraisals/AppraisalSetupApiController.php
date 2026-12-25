<?php

namespace Api\V1\HRMS\Appraisals;

use App\Models\HRMS\Appraisals\AppraisalConfigurationModel;
use App\Models\HRMS\Appraisals\AppraisalTemplateModel;
use App\Services\HRMS\Appraisals\AppraisalCycleService;
use Throwable;

/**
 * Appraisal Setup workspace API controller.
 * Phase 2B-4: configuration/template/cycle data are domain-owned and all cycle
 * lifecycle orchestration now runs through AppraisalCycleService. Route and
 * response contracts remain unchanged.
 */
class AppraisalSetupApiController extends AppraisalsBaseApiController
{
    /** @var AppraisalCycleService */
    protected $cycleService;

    /** @var AppraisalTemplateModel */
    protected $templateModel;

    /** @var AppraisalConfigurationModel */
    protected $configurationModel;

    public function __construct()
    {
        parent::__construct();

        // Cycle data and lifecycle orchestration now share one service/model
        // instance so transaction state and reviewer/eligibility reads stay aligned.
        $this->cycleService = new AppraisalCycleService();
        $this->templateModel = new AppraisalTemplateModel();
        $this->configurationModel = new AppraisalConfigurationModel();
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
            $data = $this->configurationModel->getSettingsPageData(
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
            $saved = $this->configurationModel->saveWorkflowSettings(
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
                'cards' => $this->configurationModel->getSettingsPageData($this->getHrmsBrandId(), $this->getHrmsContext())['cards'] ?? array(),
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
            $data = $this->templateModel->getTemplatePageData(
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
            array('appraisals.templates.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal templates.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $template = $this->templateModel->saveTemplate(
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
            array('appraisals.templates.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal template questions.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $template = $this->templateModel->saveTemplateQuestion(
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
            array('appraisals.templates.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal template questions.'
        );
        if ($permissionError) {
            return $permissionError;
        }

        try {
            $template = $this->templateModel->deleteTemplateQuestion(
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
            array('appraisals.templates.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal question bank.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $item = $this->templateModel->saveQuestionBankItem(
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
            array('appraisals.templates.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal templates.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $template = $this->templateModel->addQuestionBankToTemplate(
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
            array('appraisals.templates.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal template sections.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $template = $this->templateModel->saveTemplateSection(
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
            array('appraisals.templates.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal KRA library.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $kra = $this->templateModel->saveKraLibraryItem(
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
            array('appraisals.templates.manage', 'appraisals.manage'),
            'Forbidden: your HRMS role does not have permission to manage appraisal templates.'
        );
        if ($permissionError) { return $permissionError; }
        try {
            $template = $this->templateModel->addKraToTemplate(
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
        try { return $this->hrmsJsonSuccess($this->cycleService->getPageData($this->getHrmsBrandId(), $this->cycleFilters(), $this->getHrmsContext()), 'Appraisal cycles loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to manage appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try { $cycle = $this->cycleService->save($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function publish_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to publish appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try { $cycle = $this->cycleService->publish($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta()); return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle published and assignments prepared.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function close_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage'), 'Forbidden: your HRMS role cannot close appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->cycleService->close($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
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
            $result = $this->cycleService->forceClose($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess($result, 'Appraisal cycle force-closed. Incomplete workflow was audited.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function reopen_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage'), 'Forbidden: your HRMS role cannot reopen appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->cycleService->reopen($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle reopened.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function cancel_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage'), 'Forbidden: your HRMS role cannot cancel appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->cycleService->cancel($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle cancelled. Submitted reviews were preserved.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function archive_cycle()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage'), 'Forbidden: your HRMS role cannot archive appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->cycleService->archive($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('cycle' => $cycle), 'Appraisal cycle archived.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function reopen_assignment()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage', 'appraisals.manage', 'appraisals.calibration.manage'), 'Forbidden: your HRMS role cannot reopen assignments.');
        if ($permissionError) { return $permissionError; }
        try {
            $row = $this->cycleService->reopenAssignment($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->getHrmsContext(), $this->requestMeta());
            return $this->hrmsJsonSuccess($row, 'Appraisal assignment reopened.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_cycle_reviewer()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to manage cycle reviewers.');
        if ($permissionError) { return $permissionError; }
        try {
            $cycle = $this->cycleService->saveReviewer(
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
            $payload = $this->cycleService->getSetupWorkspaceData(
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

    public function clone_template()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.templates.manage', 'appraisals.manage'), 'Forbidden: your HRMS role does not have permission to clone appraisal templates.');
        if ($permissionError) { return $permissionError; }
        try {
            $template = $this->templateModel->cloneTemplate($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta());
            return $this->hrmsJsonSuccess(array('template' => $template), 'Template cloned. The new version is editable.');
        } catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function appraisal_configuration_data()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.settings.view', 'appraisals.settings.manage', 'appraisals.cycles.view', 'appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to view appraisal configuration versions.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->configurationModel->getAppraisalConfigurationCatalog($this->getHrmsBrandId()), 'Appraisal configuration versions loaded.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_rating_scale()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.settings.manage'), 'Forbidden: your HRMS role does not have permission to manage appraisal rating scales.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess(array('rating_scale' => $this->configurationModel->saveRatingScale($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta())), 'Rating scale version saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function clone_rating_scale()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.settings.manage'), 'Forbidden: your HRMS role does not have permission to clone appraisal rating scales.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess(array('rating_scale' => $this->configurationModel->cloneRatingScale($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta())), 'Rating scale cloned.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_weight_profile()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.settings.manage'), 'Forbidden: your HRMS role does not have permission to manage appraisal weight profiles.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess(array('weight_profile' => $this->configurationModel->saveWeightProfile($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta())), 'Weight profile version saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function clone_weight_profile()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.settings.manage'), 'Forbidden: your HRMS role does not have permission to clone appraisal weight profiles.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess(array('weight_profile' => $this->configurationModel->cloneWeightProfile($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta())), 'Weight profile cloned.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_cycle_wizard()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to create appraisal cycles.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess(array('cycle' => $this->cycleService->saveWizard($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta())), 'Cycle wizard saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

    public function save_cycle_reviewers_batch()
    {
        if ($blocked = $this->requireHrmsAjaxLogin()) { return $blocked; }
        $permissionError = $this->requireAnyHrmsPermission(array('appraisals.cycles.manage'), 'Forbidden: your HRMS role does not have permission to assign appraisal reviewers.');
        if ($permissionError) { return $permissionError; }
        try { return $this->hrmsJsonSuccess($this->cycleService->saveReviewersBatch($this->getHrmsBrandId(), $this->getHrmsUserId(), $this->requestPayload(), $this->requestMeta()), 'Cycle reviewer mappings saved.'); }
        catch (Throwable $e) { return $this->hrmsJsonError($e->getMessage(), 400); }
    }

}
