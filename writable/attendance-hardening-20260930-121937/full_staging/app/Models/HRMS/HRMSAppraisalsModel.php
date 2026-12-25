<?php

namespace App\Models\HRMS;

use App\Models\HRMS\Appraisals\AppraisalBaseModel;
use Throwable;

/**
 * Deprecated Appraisals compatibility facade.
 * PHP 7.4.33 compatible.
 *
 * Final Phase 7 cleanup: active workspace/domain models no longer inherit this class.
 * It remains only to preserve legacy/internal callers while delegating to dedicated
 * Appraisals models/services. Shared infrastructure now lives in AppraisalBaseModel.
 */
class HRMSAppraisalsModel extends AppraisalBaseModel
{
/** @deprecated Phase 6 compatibility adapter. Use AppraisalDashboardModel directly. */
public function getLeaderboardPageData($brandId, array $filters = array(), array $viewerContext = array())
{ return $this->appraisalDashboardDomainModel()->getLeaderboardPageData($brandId, $filters, $viewerContext); }
/** @deprecated Phase 6 compatibility adapter. */


/** @deprecated Phase 6 compatibility adapter. */


/** @deprecated Phase 6 compatibility adapter. */
public function getOverviewPageData(int $brandId, int $viewerUserId, array $viewerContext = array()): array
{ return $this->appraisalDashboardDomainModel()->getOverviewPageData($brandId, $viewerUserId, $viewerContext); }
/** @deprecated Phase 6 compatibility adapter. */
public function getAppraisalReportsData(int $brandId, int $viewerUserId, array $filters = array(), array $viewerContext = array()): array
{ return $this->appraisalDashboardDomainModel()->getAppraisalReportsData($brandId, $viewerUserId, $filters, $viewerContext); }
/** @deprecated Phase 6 compatibility adapter. */
public function exportAppraisalReportsCsv(int $brandId, int $viewerUserId, array $filters = array(), array $viewerContext = array()): array
{ return $this->appraisalDashboardDomainModel()->exportAppraisalReportsCsv($brandId, $viewerUserId, $filters, $viewerContext); }
/** @deprecated Phase 6 compatibility adapter. */
public function getAppraisalDashboardWorkspaceData(int $brandId, int $viewerUserId, string $tab, array $filters = array(), array $viewerContext = array()): array
{ return $this->appraisalDashboardDomainModel()->getAppraisalDashboardWorkspaceData($brandId, $viewerUserId, $tab, $filters, $viewerContext); }

/** @var \App\Models\HRMS\Appraisals\AppraisalWorkflowModel|null */
private $appraisalWorkflowDomainModel;
/** @var \App\Services\HRMS\Appraisals\AppraisalWorkflowService|null */
private $appraisalWorkflowService;
/** @var \App\Models\HRMS\Appraisals\AppraisalCalibrationModel|null */
private $appraisalCalibrationDomainModel;
/** @var \App\Services\HRMS\Appraisals\AppraisalCalibrationService|null */
private $appraisalCalibrationService;

private function appraisalWorkflowDomainModel(): \App\Models\HRMS\Appraisals\AppraisalWorkflowModel
{
    if ($this instanceof \App\Models\HRMS\Appraisals\AppraisalWorkflowModel) { return $this; }
    if (!$this->appraisalWorkflowDomainModel) { $this->appraisalWorkflowDomainModel = new \App\Models\HRMS\Appraisals\AppraisalWorkflowModel(); }
    return $this->appraisalWorkflowDomainModel;
}

private function appraisalWorkflowService(): \App\Services\HRMS\Appraisals\AppraisalWorkflowService
{
    if ($this instanceof \App\Services\HRMS\Appraisals\AppraisalWorkflowService) { return $this; }
    if (!$this->appraisalWorkflowService) { $this->appraisalWorkflowService = new \App\Services\HRMS\Appraisals\AppraisalWorkflowService(); }
    return $this->appraisalWorkflowService;
}

private function appraisalCalibrationDomainModel(): \App\Models\HRMS\Appraisals\AppraisalCalibrationModel
{
    if ($this instanceof \App\Models\HRMS\Appraisals\AppraisalCalibrationModel) { return $this; }
    if (!$this->appraisalCalibrationDomainModel) { $this->appraisalCalibrationDomainModel = new \App\Models\HRMS\Appraisals\AppraisalCalibrationModel(); }
    return $this->appraisalCalibrationDomainModel;
}

private function appraisalCalibrationService(): \App\Services\HRMS\Appraisals\AppraisalCalibrationService
{
    if ($this instanceof \App\Services\HRMS\Appraisals\AppraisalCalibrationService) { return $this; }
    if (!$this->appraisalCalibrationService) { $this->appraisalCalibrationService = new \App\Services\HRMS\Appraisals\AppraisalCalibrationService(); }
    return $this->appraisalCalibrationService;
}

/** @deprecated Transitional Phase 5A adapter. */
public function getApprovalDeskPageData(int $brandId, int $viewerUserId, array $filters = array(), array $viewerContext = array()): array
{ return $this->appraisalWorkflowDomainModel()->getApprovalDeskPageData($brandId, $viewerUserId, $filters, $viewerContext); }
/** @deprecated Transitional Phase 5A adapter. */
public function backfillApprovalDeskQueue(int $brandId, int $actorUserId, array $viewerContext = array(), array $filters = array(), array $meta = array()): array
{ return $this->appraisalWorkflowService()->backfillApprovalDeskQueue($brandId, $actorUserId, $viewerContext, $filters, $meta); }
/** @deprecated Transitional Phase 5A adapter. */
public function saveApprovalDeskAction(int $brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
{ return $this->appraisalWorkflowService()->saveApprovalDeskAction($brandId, $viewerUserId, $payload, $viewerContext, $meta); }
/** @deprecated Transitional Phase 5A adapter. */
public function getCalibrationPageData(int $brandId, int $viewerUserId, array $filters = array(), array $viewerContext = array()): array
{ return $this->appraisalCalibrationDomainModel()->getCalibrationPageData($brandId, $viewerUserId, $filters, $viewerContext); }
/** @deprecated Transitional Phase 5A adapter. */
public function saveCalibrationDraft(int $brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
{ return $this->appraisalCalibrationService()->saveCalibrationDraft($brandId, $viewerUserId, $payload, $viewerContext, $meta); }
/** @deprecated Transitional Phase 5A adapter. */
public function finalizeCalibration(int $brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
{ return $this->appraisalCalibrationService()->finalizeCalibration($brandId, $viewerUserId, $payload, $viewerContext, $meta); }

    /**
     * Run a callable inside a DB transaction when the connection supports it.
     *
     * @param callable $callback
     * @return mixed
     */


    /**
     * Transitional configuration-domain adapter.
     *
     * Phase 2B-1 physically moves settings/rating-scale/weight-profile logic to
     * AppraisalConfigurationModel while preserving legacy callers that still use
     * HRMSAppraisalsModel during the staged domain split.
     *
     * @var \App\Models\HRMS\Appraisals\AppraisalConfigurationModel|null
     */
public function saveRatingScale(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalConfigurationDomainModel()->saveRatingScale($brandId, $actorUserId, $payload, $meta);
    }

    public function cloneRatingScale(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalConfigurationDomainModel()->cloneRatingScale($brandId, $actorUserId, $payload, $meta);
    }

    public function saveWeightProfile(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalConfigurationDomainModel()->saveWeightProfile($brandId, $actorUserId, $payload, $meta);
    }

    public function cloneWeightProfile(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalConfigurationDomainModel()->cloneWeightProfile($brandId, $actorUserId, $payload, $meta);
    }





    public function saveWorkflowSettings(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalConfigurationDomainModel()->saveWorkflowSettings($brandId, $actorUserId, $payload, $meta);
    }

    /**
     * Transitional template-domain adapter.
     *
     * Phase 2B-2 physically moves template, question bank, KRA and template
     * versioning logic to AppraisalTemplateModel while preserving legacy callers
     * that still use HRMSAppraisalsModel during the staged domain split.
     *
     * @var \App\Models\HRMS\Appraisals\AppraisalTemplateModel|null
     */
public function cloneTemplate(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->cloneTemplate($brandId, $actorUserId, $payload, $meta);
    }





    public function saveTemplate(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->saveTemplate($brandId, $actorUserId, $payload, $meta);
    }

    public function saveTemplateQuestion(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->saveTemplateQuestion($brandId, $actorUserId, $payload, $meta);
    }

    public function deleteTemplateQuestion(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->deleteTemplateQuestion($brandId, $actorUserId, $payload, $meta);
    }

    public function saveQuestionBankItem(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->saveQuestionBankItem($brandId, $actorUserId, $payload, $meta);
    }

    public function addQuestionBankToTemplate(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->addQuestionBankToTemplate($brandId, $actorUserId, $payload, $meta);
    }

    public function saveTemplateSection(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->saveTemplateSection($brandId, $actorUserId, $payload, $meta);
    }

    public function saveKraLibraryItem(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->saveKraLibraryItem($brandId, $actorUserId, $payload, $meta);
    }

    public function addKraToTemplate(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalTemplateDomainModel()->addKraToTemplate($brandId, $actorUserId, $payload, $meta);
    }



    /**
     * Transitional cycle-domain adapter.
     *
     * Phase 2B-3 physically moves cycle CRUD/readiness, employee eligibility,
     * reviewer mapping and assignment-preview logic to AppraisalCycleModel.
     * Publish/close/reopen/cancel/archive orchestration intentionally remains in
     * this legacy workflow model until Phase 2B-4. Legacy callers keep working
     * through these thin adapters while routes and response contracts stay stable.
     *
     * @var \App\Models\HRMS\Appraisals\AppraisalCycleModel|null
     */
    private $appraisalCycleDomainModel;

    private function appraisalCycleDomainModel(): \App\Models\HRMS\Appraisals\AppraisalCycleModel
    {
        // When lifecycle orchestration is inherited by AppraisalCycleModel, reuse
        // the same instance/DB transaction instead of creating a second model.
        if ($this instanceof \App\Models\HRMS\Appraisals\AppraisalCycleModel) {
            return $this;
        }
        if (!$this->appraisalCycleDomainModel) {
            $this->appraisalCycleDomainModel = new \App\Models\HRMS\Appraisals\AppraisalCycleModel();
        }
        return $this->appraisalCycleDomainModel;
    }

    public function saveCycleWizard(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalCycleDomainModel()->saveCycleWizard($brandId, $actorUserId, $payload, $meta);
    }

    public function saveCycleReviewersBatch(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalCycleDomainModel()->saveCycleReviewersBatch($brandId, $actorUserId, $payload, $meta);
    }

    public function getCyclePageData(int $brandId, array $filters = array(), array $viewerContext = array()): array
    {
        return $this->appraisalCycleDomainModel()->getCyclePageData($brandId, $filters, $viewerContext);
    }

    public function getCycleDetail(int $brandId, int $cycleId): ?array
    {
        return $this->appraisalCycleDomainModel()->getCycleDetail($brandId, $cycleId);
    }

    public function saveCycle(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalCycleDomainModel()->saveCycle($brandId, $actorUserId, $payload, $meta);
    }

    public function saveCycleReviewerOverride(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalCycleDomainModel()->saveCycleReviewerOverride($brandId, $actorUserId, $payload, $meta);
    }

    public function getAppraisalSetupWorkspaceData(int $brandId, int $viewerUserId, string $tab, array $filters = array(), array $viewerContext = array()): array
    {
        return $this->appraisalCycleDomainModel()->getAppraisalSetupWorkspaceData($brandId, $viewerUserId, $tab, $filters, $viewerContext);
    }

    /**
     * Transitional lifecycle-service adapter.
     *
     * Phase 2B-4 moves cycle publication and lifecycle orchestration to
     * AppraisalCycleService. These methods preserve older internal callers until
     * the remaining appraisal domains are migrated away from this legacy model.
     *
     * @var \App\Services\HRMS\Appraisals\AppraisalCycleService|null
     */
    private $appraisalCycleLifecycleService;

    private function appraisalCycleLifecycleService(): \App\Services\HRMS\Appraisals\AppraisalCycleService
    {
        if (!$this->appraisalCycleLifecycleService) {
            $this->appraisalCycleLifecycleService = new \App\Services\HRMS\Appraisals\AppraisalCycleService();
        }
        return $this->appraisalCycleLifecycleService;
    }

    public function publishCycle(int $brandId, int $actorUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalCycleLifecycleService()->publish($brandId, $actorUserId, $payload, $meta);
    }

    public function closeAppraisalCycle(int $brandId, int $actorUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalCycleLifecycleService()->close($brandId, $actorUserId, $payload, $viewerContext, $meta);
    }

    public function forceCloseAppraisalCycle(int $brandId, int $actorUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalCycleLifecycleService()->forceClose($brandId, $actorUserId, $payload, $viewerContext, $meta);
    }

    public function buildCycleIncompleteInventory(int $brandId, int $cycleId): array
    {
        return $this->appraisalCycleLifecycleService()->buildIncompleteInventory($brandId, $cycleId);
    }

    public function reopenAppraisalCycle(int $brandId, int $actorUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalCycleLifecycleService()->reopen($brandId, $actorUserId, $payload, $viewerContext, $meta);
    }

    public function cancelAppraisalCycle(int $brandId, int $actorUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalCycleLifecycleService()->cancel($brandId, $actorUserId, $payload, $viewerContext, $meta);
    }

    public function archiveAppraisalCycle(int $brandId, int $actorUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalCycleLifecycleService()->archive($brandId, $actorUserId, $payload, $viewerContext, $meta);
    }

    public function reopenAppraisalAssignment(int $brandId, int $actorUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalCycleLifecycleService()->reopenAssignment($brandId, $actorUserId, $payload, $viewerContext, $meta);
    }


    // Private lifecycle compatibility seams. Different bridge names are required
    // because PHP resolves parent-private methods statically, even on child objects.











    /**
     * Central status transition map.
     *
     * @return array<string,array<string,array<int,string>>>
     */



    /**
     * @param string $entity
     * @param string $from
     * @param string $to
     * @param bool $allowSame
     */



    /**
     * Enforce self/manager review date windows from cycle milestone dates + settings.
     *
     * @param array $cycle
     * @param string $window self|manager
     * @param bool $isSubmit
     * @param array $viewerContext
     */












    /**
     * Filters used when loading attendance rows from the database.
     * Admin/HR/employee always load the full brand leaderboard by default.
     * Stale department_id values in the URL must not shrink this query.
     */






    /**
     * Keep the logged-in employee visible even when they have no monthly summary row yet.
     * Tries daily attendance for the viewer first, then falls back to a zero-score placeholder.
     */










    /**
     * Run a write SQL statement and return affected row count.
     * Named separately from parent HRMSBaseModel::executeStatement() (protected, bool)
     * so PHP visibility/return-type inheritance rules are not violated.
     */
















    /**
     * Production appraisal settings page data.
     * This is separate from the legacy leaderboard settings.
     */






















    /**
     * Form Templates page data.
     * Keeps the legacy leaderboard code separate from the production appraisal workflow.
     */

















    /**
     * My Self Review page data.
     * Employee-facing workflow for assigned appraisal cycles.
     */

    /**
     * Transitional My Appraisal self-review domain adapters.
     *
     * Phase 3A physically moves employee self-review page/detail, save/submit,
     * and upload-specific evidence logic to AppraisalReviewService /
     * AppraisalEvidenceModel. My Result, acknowledgement and history remain in
     * this legacy model until the next My Appraisal extraction phase.
     *
     * @var \App\Services\HRMS\Appraisals\AppraisalReviewService|null
     */
    private $appraisalSelfReviewService;

    private function appraisalSelfReviewService(): \App\Services\HRMS\Appraisals\AppraisalReviewService
    {
        if ($this instanceof \App\Services\HRMS\Appraisals\AppraisalReviewService) {
            return $this;
        }
        if (!$this->appraisalSelfReviewService) {
            $this->appraisalSelfReviewService = new \App\Services\HRMS\Appraisals\AppraisalReviewService();
        }
        return $this->appraisalSelfReviewService;
    }

    /**
     * @var \App\Models\HRMS\Appraisals\AppraisalEvidenceModel|null
     */
    private $appraisalEvidenceDomainModel;

    private function appraisalEvidenceDomainModel(): \App\Models\HRMS\Appraisals\AppraisalEvidenceModel
    {
        if ($this instanceof \App\Models\HRMS\Appraisals\AppraisalEvidenceModel) {
            return $this;
        }
        if (!$this->appraisalEvidenceDomainModel) {
            $this->appraisalEvidenceDomainModel = new \App\Models\HRMS\Appraisals\AppraisalEvidenceModel();
        }
        return $this->appraisalEvidenceDomainModel;
    }

    public function getSelfReviewPageData(int $brandId, int $viewerUserId, array $filters = array(), array $viewerContext = array()): array
    {
        return $this->appraisalSelfReviewService()->getSelfReviewPageData($brandId, $viewerUserId, $filters, $viewerContext);
    }

    public function saveSelfReviewDraft(int $brandId, int $viewerUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalSelfReviewService()->saveSelfReviewDraft($brandId, $viewerUserId, $payload, $meta);
    }

    public function submitSelfReview(int $brandId, int $viewerUserId, array $payload, array $meta = array()): array
    {
        return $this->appraisalSelfReviewService()->submitSelfReview($brandId, $viewerUserId, $payload, $meta);
    }

    public function uploadSelfReviewEvidenceFile(int $brandId, int $viewerUserId, array $payload, $uploadedFile, array $meta = array()): array
    {
        return $this->appraisalEvidenceDomainModel()->uploadSelfReviewEvidenceFile($brandId, $viewerUserId, $payload, $uploadedFile, $meta);
    }

    public function getSelfReviewDetail(int $brandId, int $viewerUserId, int $assignmentId): ?array
    {
        return $this->appraisalSelfReviewService()->getSelfReviewDetail($brandId, $viewerUserId, $assignmentId);
    }





/**
 * Transitional dashboard/self-assignment status helper.
 * The same rule is owned by AppraisalReviewModel; retained here only because
 * the unsplit Dashboard still formats self-review assignment rows.
 */



























    /**
     * Attach appraisal evidence files to every question in the rendered section payload.
     * This is used by both My Self Review and Team Reviews, so missing evidence helpers
     * must not break the data endpoints.
     */










    /**
     * Team Reviews page data.
     * Manager-facing workflow for reviewing submitted employee self reviews.
     */


    /**
     * Transitional Team Appraisals manager-review domain adapters.
     *
     * Phase 4A physically moves manager queue/detail and manager review writes to
     * AppraisalManagerReviewModel / AppraisalManagerReviewService. Older callers
     * remain compatible through these thin adapters until all appraisal domains
     * are fully migrated away from HRMSAppraisalsModel.
     *
     * @var \App\Services\HRMS\Appraisals\AppraisalManagerReviewService|null
     */
    private $appraisalManagerReviewService;

    private function appraisalManagerReviewService(): \App\Services\HRMS\Appraisals\AppraisalManagerReviewService
    {
        if ($this instanceof \App\Services\HRMS\Appraisals\AppraisalManagerReviewService) {
            return $this;
        }
        if (!$this->appraisalManagerReviewService) {
            $this->appraisalManagerReviewService = new \App\Services\HRMS\Appraisals\AppraisalManagerReviewService();
        }
        return $this->appraisalManagerReviewService;
    }

    public function getTeamReviewPageData(int $brandId, int $viewerUserId, array $filters = array(), array $viewerContext = array()): array
    {
        return $this->appraisalManagerReviewService()->getTeamReviewPageData($brandId, $viewerUserId, $filters, $viewerContext);
    }

    public function saveTeamReviewDraft(int $brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalManagerReviewService()->saveTeamReviewDraft($brandId, $viewerUserId, $payload, $viewerContext, $meta);
    }

    public function submitTeamReview(int $brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalManagerReviewService()->submitTeamReview($brandId, $viewerUserId, $payload, $viewerContext, $meta);
    }

    public function sendBackTeamReview(int $brandId, int $viewerUserId, array $payload, array $viewerContext = array(), array $meta = array()): array
    {
        return $this->appraisalManagerReviewService()->sendBackTeamReview($brandId, $viewerUserId, $payload, $viewerContext, $meta);
    }

    public function getTeamReviewDetail(int $brandId, int $viewerUserId, int $assignmentId, array $viewerContext = array()): ?array
    {
        return $this->appraisalManagerReviewService()->getTeamReviewDetail($brandId, $viewerUserId, $assignmentId, $viewerContext);
    }


/**
 * Transitional dashboard bridge for manager queue scoping.
 *
 * Phase 4A moved the implementation into AppraisalManagerReviewModel, but
 * Appraisal Dashboard still calls this shared predicate until Dashboard is
 * extracted in Phase 6.
 */


/**
 * Transitional dashboard bridge. The query itself remains owned by the
 * manager-review domain; Dashboard only consumes its rows.
 */











    /**
     * Build weighted score rows. When attendance is missing/disabled and exclude_when_missing is on,
     * attendance weight is redistributed proportionally across the other active components.
     */











    /**
     * Appraisal Overview page data.
     * Common landing dashboard visible to everyone with scoped workflow counts.
     * Important: overview score widgets now use finalized/published appraisal results.
     * Attendance remains evidence/context and is not treated as the final appraisal score.
     */


    /**
     * Final Results page data.
     * HR/admin sees all finalized/published results; managers/employees see published scoped results.
     */
















































/** @deprecated Use AppraisalResultModel directly. */
public function getFinalResultsPageData(int $brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
{
    return (new \App\Models\HRMS\Appraisals\AppraisalResultModel())->getFinalResultsPageData($brandId, $viewerUserId, $filters, $viewerContext);
}

/** @deprecated Use AppraisalResultModel directly. */
public function buildFinalResultsExportCsv(int $brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
{
    return (new \App\Models\HRMS\Appraisals\AppraisalResultModel())->buildFinalResultsExportCsv($brandId, $viewerUserId, $filters, $viewerContext);
}

/** @deprecated Use AppraisalResultService directly. */
public function publishFinalResult(int $brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
{
    return (new \App\Services\HRMS\Appraisals\AppraisalResultService())->publishFinalResult($brandId, $viewerUserId, $payload, $viewerContext, $meta);
}

/** @deprecated Use AppraisalResultService directly. */
public function lockFinalResult(int $brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
{
    return (new \App\Services\HRMS\Appraisals\AppraisalResultService())->lockFinalResult($brandId, $viewerUserId, $payload, $viewerContext, $meta);
}

/** @deprecated Use AppraisalLetterService directly. */
public function generateFinalResultLetter(int $brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
{
    return (new \App\Services\HRMS\Appraisals\AppraisalLetterService())->generateFinalResultLetter($brandId, $viewerUserId, $payload, $viewerContext, $meta);
}

/** @deprecated Use AppraisalLetterService directly. */
public function streamAppraisalLetterFile(int $brandId, int $viewerUserId, int $letterId, array $viewerContext = [], string $disposition = 'inline', array $meta = []): array
{
    return (new \App\Services\HRMS\Appraisals\AppraisalLetterService())->streamAppraisalLetterFile($brandId, $viewerUserId, $letterId, $viewerContext, $disposition, $meta);
}

/** @deprecated Use AppraisalActionService directly. */
public function generateFinalResultActionRequests(int $brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
{
    return (new \App\Services\HRMS\Appraisals\AppraisalActionService())->generateFinalResultActionRequests($brandId, $viewerUserId, $payload, $viewerContext, $meta);
}

/** @deprecated Use AppraisalActionService directly. */
public function processFinalResultActionRequests(int $brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
{
    return (new \App\Services\HRMS\Appraisals\AppraisalActionService())->processFinalResultActionRequests($brandId, $viewerUserId, $payload, $viewerContext, $meta);
}

/** @deprecated Use AppraisalActionService directly. */
public function reconcileFinalResultActionRequests(int $brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
{
    return (new \App\Services\HRMS\Appraisals\AppraisalActionService())->reconcileFinalResultActionRequests($brandId, $viewerUserId, $payload, $viewerContext, $meta);
}

/** Transitional bridge retained because Dashboard still reads final-result rows. */
protected function fetchFinalResultRows(int $brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
{
    return (new \App\Models\HRMS\Appraisals\AppraisalResultModel())->fetchFinalResultRowsShared($brandId, $viewerUserId, $filters, $viewerContext);
}

/** Transitional bridge for unsplit shared callers. */
protected function getFinalResultDetail(int $brandId, int $viewerUserId, int $resultId, array $viewerContext = []): ?array
{
    return (new \App\Models\HRMS\Appraisals\AppraisalResultModel())->getFinalResultDetailShared($brandId, $viewerUserId, $resultId, $viewerContext);
}

/** Transitional bridge retained because Calibration shows generated-letter count. */



    /** @deprecated Transitional compatibility adapter. Use AppraisalEmployeeResultService directly. */
    public function acknowledgeFinalResult(int $brandId, int $viewerUserId, array $payload, array $viewerContext = [], array $meta = []): array
    {
        $service = new \App\Services\HRMS\Appraisals\AppraisalEmployeeResultService();
        return $service->acknowledgeFinalResult($brandId, $viewerUserId, $payload, $viewerContext, $meta);
    }




    /**
     * Resolve letter file for authorized preview/download.
     *
     * @return array{letter:array,absolute_path:string,mime:string,download_name:string}
     */
































    /**
     * Safe attendance/performance insight data for the common Appraisal Overview.
     * Uses the legacy leaderboard engine as a read-only insight block, not as the new workflow engine.
     */



    /**
     * Attendance evidence for one appraisal assignment, calculated from daily attendance.
     * This makes attendance an evidence signal inside the review workflow.
     */












































    /**
     * Overview uses a workflow-specific ability name, while the Cycles page
     * already has the canonical permission checker. Keep this wrapper so the
     * overview page can load safely across all patch levels.
     */



    /** @deprecated Transitional compatibility adapter. Use AppraisalHistoryModel directly. */
    public function getEmployeeAppraisalHistory(int $brandId, int $viewerUserId, array $filters = [], array $viewerContext = []): array
    {
        $model = new \App\Models\HRMS\Appraisals\AppraisalHistoryModel();
        return $model->getEmployeeAppraisalHistory($brandId, $viewerUserId, $filters, $viewerContext);
    }



    /**
     * Cron/CLI: enqueue due/overdue appraisal reminders (deduped).
     */
    public function runAppraisalReminderJob(int $brandId = 0): array
    {
        $created = 0;
        $skipped = 0;
        $brands = array();
        if ($brandId > 0) {
            $brands[] = $brandId;
        } else {
            if (!$this->hasTable($this->tables['cycles'])) {
                return array('created' => 0, 'skipped' => 0, 'message' => 'Cycles table missing');
            }
            $rows = $this->fetchAll("SELECT DISTINCT brand_id FROM {$this->tables['cycles']} WHERE status NOT IN ('draft','cancelled','archived','closed') LIMIT 200", array());
            foreach ($rows as $row) {
                $brands[] = (int) ($row['brand_id'] ?? 0);
            }
        }

        foreach ($brands as $bId) {
            if ($bId <= 0) { continue; }
            $settings = array();
            try {
                $settings = $this->getWorkflowSettings($bId);
            } catch (\Throwable $e) {
                $settings = $this->defaultWorkflowSettings();
            }
            $rules = is_array($settings['reminder_rules'] ?? null) ? $settings['reminder_rules'] : array();
            $before = max(0, (int) ($rules['first_reminder_days_before_due'] ?? 3));
            $overdue = max(0, (int) ($rules['overdue_escalation_days'] ?? 2));
            $today = date('Y-m-d');

            $result = $this->dispatchCycleWindowReminders($bId, $today, $before, $overdue, 'self');
            $created += (int) ($result['created'] ?? 0);
            $skipped += (int) ($result['skipped'] ?? 0);
            $result = $this->dispatchCycleWindowReminders($bId, $today, $before, $overdue, 'manager');
            $created += (int) ($result['created'] ?? 0);
            $skipped += (int) ($result['skipped'] ?? 0);
        }

        return array('created' => $created, 'skipped' => $skipped, 'brands' => count($brands));
    }

    private function dispatchCycleWindowReminders(int $brandId, string $today, int $beforeDays, int $overdueDays, string $window): array
    {
        $created = 0;
        $skipped = 0;
        if (!$this->hasTable($this->tables['assignments']) || !$this->hasTable($this->tables['cycles'])) {
            return array('created' => 0, 'skipped' => 0);
        }
        $dueCol = $window === 'manager' ? 'manager_review_due' : 'self_review_due';
        $statusList = $window === 'manager'
            ? "'self_submitted','manager_draft'"
            : "'not_started','self_draft','sent_back_to_employee'";
        $targetCol = $window === 'manager' ? 'a.reviewer_user_id' : 'a.employee_user_id';
        $eventKey = $window === 'manager' ? 'manager_review_reminder' : 'self_review_reminder';

        $rows = $this->fetchAll(
            "SELECT a.id AS assignment_id, a.cycle_id, {$targetCol} AS target_user_id, c.cycle_name, c.{$dueCol} AS due_date
             FROM {$this->tables['assignments']} a
             INNER JOIN {$this->tables['cycles']} c ON c.id = a.cycle_id AND c.brand_id = a.brand_id
             WHERE a.brand_id = ? AND a.status IN ({$statusList})
               AND c.{$dueCol} IS NOT NULL AND c.{$dueCol} <> ''
               AND {$targetCol} IS NOT NULL AND {$targetCol} > 0
             LIMIT 500",
            array($brandId)
        );

        foreach ($rows as $row) {
            $due = (string) ($row['due_date'] ?? '');
            $dueTs = strtotime($due);
            if ($dueTs === false) { $skipped++; continue; }
            $days = (int) floor(($dueTs - strtotime($today)) / 86400);
            $kind = '';
            if ($days >= 0 && $days <= $beforeDays) {
                $kind = 'due_soon';
            } elseif ($days < 0 && abs($days) >= $overdueDays) {
                $kind = 'overdue';
            } else {
                $skipped++;
                continue;
            }

            $dedupeKey = $eventKey . ':' . $kind . ':' . (int) $row['assignment_id'] . ':' . $due;
            if ($this->hasRecentAppraisalNotification($brandId, (int) $row['target_user_id'], $dedupeKey)) {
                $skipped++;
                continue;
            }

            $title = $window === 'manager' ? 'Manager review reminder' : 'Self-review reminder';
            $body = ($kind === 'overdue' ? 'Overdue: ' : 'Due soon: ') . (string) ($row['cycle_name'] ?? 'Appraisal cycle') . ' (due ' . date('M d, Y', $dueTs) . ').';
            $this->createAppraisalNotification($brandId, (int) $row['target_user_id'], 0, $eventKey, $title, $body, array(
                'assignment_id' => (int) $row['assignment_id'],
                'cycle_id' => (int) $row['cycle_id'],
                'dedupe_key' => $dedupeKey,
                'kind' => $kind,
            ));
            $created++;
        }

        return array('created' => $created, 'skipped' => $skipped);
    }

    private function hasRecentAppraisalNotification(int $brandId, int $userId, string $dedupeKey): bool
    {
        if (!$this->hasTable($this->tables['notifications']) || $userId <= 0) {
            return false;
        }
        $table = $this->tables['notifications'];
        $row = $this->fetchOne(
            "SELECT id FROM {$table} WHERE brand_id = ? AND recipient_user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND payload_json LIKE ? LIMIT 1",
            array($brandId, $userId, '%"dedupe_key":"' . str_replace(array('%', '_'), array('\\%', '\\_'), $dedupeKey) . '"%')
        );
        return !empty($row);
    }

    /**
     * Aggregated workspace read helpers — compose existing page-data methods.
     * Frontend workspaces currently embed legacy pages; these endpoints support future lazy tabs.
     */


    /** @deprecated Transitional compatibility adapter. MyAppraisalApiController now composes workspace domains directly. */
    public function getMyAppraisalWorkspaceData(int $brandId, int $viewerUserId, string $tab, array $filters = [], array $viewerContext = []): array
    {
        $tab = strtolower(trim($tab));
        $out = array('workspace' => 'my-appraisal', 'tab' => $tab, 'current' => null, 'result' => null, 'history' => null);
        if ($tab === 'result') {
            $model = new \App\Models\HRMS\Appraisals\AppraisalEmployeeResultModel();
            $out['result'] = $model->getMyResultsPageData($brandId, $viewerUserId, $filters, $viewerContext);
        } elseif ($tab === 'history') {
            $model = new \App\Models\HRMS\Appraisals\AppraisalHistoryModel();
            $out['history'] = $model->getEmployeeAppraisalHistory($brandId, $viewerUserId, $filters, $viewerContext);
        } else {
            $out['current'] = $this->getSelfReviewPageData($brandId, $viewerUserId, $filters, $viewerContext);
            $out['tab'] = 'current';
        }
        return $out;
    }

    /** @deprecated Transitional compatibility adapter. TeamAppraisalsApiController now composes manager-review and team-result domains directly. */
    public function getTeamAppraisalsWorkspaceData(int $brandId, int $viewerUserId, string $tab, array $filters = [], array $viewerContext = []): array
    {
        $tab = strtolower(trim($tab));
        $out = array('workspace' => 'team-appraisals', 'tab' => $tab, 'queue' => null, 'results' => null);
        if ($tab === 'results') {
            $model = new \App\Models\HRMS\Appraisals\AppraisalTeamResultModel();
            $out['results'] = $model->getTeamResultsPageData($brandId, $viewerUserId, $filters, $viewerContext);
        } else {
            $out['queue'] = $this->getTeamReviewPageData($brandId, $viewerUserId, $filters, $viewerContext);
            $out['tab'] = 'queue';
        }
        return $out;
    }

    public function getReviewFinalizeWorkspaceData(int $brandId, int $viewerUserId, string $tab, array $filters = [], array $viewerContext = []): array
    {
        $tab = strtolower(trim($tab));
        $out = array('workspace' => 'review-finalize', 'tab' => $tab, 'approval' => null, 'calibration' => null, 'results' => null);
        if ($tab === 'calibration') {
            $out['calibration'] = $this->getCalibrationPageData($brandId, $viewerUserId, $filters, $viewerContext);
        } elseif ($tab === 'results') {
            $out['results'] = $this->getFinalResultsPageData($brandId, $viewerUserId, $filters, $viewerContext);
        } else {
            $out['approval'] = $this->getApprovalDeskPageData($brandId, $viewerUserId, $filters, $viewerContext);
            $out['tab'] = 'approval';
        }
        return $out;
    }

}