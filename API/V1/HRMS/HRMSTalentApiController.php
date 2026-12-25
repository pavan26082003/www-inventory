<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSTalentModel;
use App\Models\HRMS\HRMSOnboardingDocumentsModel;
use App\Models\HRMS\HRMSOnboardingChecklistModel;
use App\Models\HRMS\HRMSExitChecklistModel;
use App\Models\HRMS\HRMSEmployeeModel;

/**
 * HRMSTalentApiController
 * Internal logged-in Talent Management API controller.
 * PHP 7.4 compatible.
 */
class HRMSTalentApiController extends HRMSBaseController
{
    protected HRMSTalentModel $talentModel;
    /** @var HRMSOnboardingDocumentsModel|null */
    protected $onboardingDocumentsModel = null;
    /** @var HRMSOnboardingChecklistModel|null */
    protected $onboardingChecklistModel = null;
    /** @var HRMSExitChecklistModel|null */
    protected $exitChecklistModel = null;
    protected HRMSEmployeeModel $employeeModel;

    public function __construct()
    {
        parent::__construct();
        $this->talentModel = new HRMSTalentModel();
        $this->employeeModel = new HRMSEmployeeModel();

        // Soft-load optional Talent helpers so a missing DMS/checklist deploy
        // does not take down overview / hiring / exit APIs.
        try {
            $this->onboardingDocumentsModel = new HRMSOnboardingDocumentsModel();
        } catch (\Throwable $e) {
            log_message('error', 'Talent onboarding documents model unavailable: ' . $e->getMessage());
            $this->onboardingDocumentsModel = null;
        }

        try {
            if (class_exists(HRMSOnboardingChecklistModel::class)) {
                $this->onboardingChecklistModel = new HRMSOnboardingChecklistModel();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Talent onboarding checklist model unavailable: ' . $e->getMessage());
            $this->onboardingChecklistModel = null;
        }

        try {
            if (class_exists(HRMSExitChecklistModel::class)) {
                $this->exitChecklistModel = new HRMSExitChecklistModel();
            }
        } catch (\Throwable $e) {
            log_message('error', 'Talent exit checklist model unavailable: ' . $e->getMessage());
            $this->exitChecklistModel = null;
        }
    }

    /**
     * @return HRMSOnboardingDocumentsModel
     */
    protected function docsModel()
    {
        if ($this->onboardingDocumentsModel === null) {
            throw new \InvalidArgumentException(
                'Onboarding documents module is unavailable on this server. Deploy HRMSOnboardingDocumentsModel (and optional DocumentVault files for DMS uploads).'
            );
        }

        return $this->onboardingDocumentsModel;
    }

    /**
     * @return HRMSOnboardingChecklistModel
     */
    protected function onboardingTaskChecklistModel()
    {
        if ($this->onboardingChecklistModel === null) {
            throw new \InvalidArgumentException(
                'Onboarding checklist templates are unavailable. Deploy HRMSOnboardingChecklistModel and run hrms_checklist_templates.sql.'
            );
        }

        return $this->onboardingChecklistModel;
    }

    /**
     * @return HRMSExitChecklistModel
     */
    protected function exitTaskChecklistModel()
    {
        if ($this->exitChecklistModel === null) {
            throw new \InvalidArgumentException(
                'Exit checklist templates are unavailable. Deploy HRMSExitChecklistModel and run hrms_checklist_templates.sql.'
            );
        }

        return $this->exitChecklistModel;
    }

    public function overview()
    {
        $guard = $this->guard(array('talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return $this->talentModel->getOverviewSummary($this->getHrmsBrandId());
        }, 'Talent overview loaded.');
    }

    public function hiringRequests()
    {
        $guard = $this->guard(array('talent.hiring_requests.view', 'talent.hiring_requests.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array('rows' => $this->talentModel->getHiringRequests($this->getHrmsBrandId(), $this->request->getGet()));
        }, 'Hiring requests loaded.');
    }

    public function createHiringRequest()
    {
        $guard = $this->guard(array('talent.hiring_requests.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $created = $this->talentModel->createHiringRequest(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'hiring_request',
                (int) ($created['id'] ?? 0),
                'hiring_request.created',
                'Hiring request created',
                'A hiring request was created from Talent Management.',
                $this->getHrmsUserId()
            );

            return array('row' => $created);
        }, 'Hiring request created.');
    }

    public function approveHiringRequest()
    {
        $guard = $this->guard(array('talent.hiring_requests.approve', 'talent.hiring_requests.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->approveHiringRequest(
                $this->getHrmsBrandId(),
                (int) ($payload['id'] ?? $payload['request_id'] ?? 0),
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'hiring_request',
                (int) ($row['id'] ?? 0),
                'hiring_request.approved',
                'Hiring request approved',
                'A hiring request was approved.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Hiring request approved.');
    }

    public function rejectHiringRequest()
    {
        $guard = $this->guard(array('talent.hiring_requests.approve', 'talent.hiring_requests.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->rejectHiringRequest(
                $this->getHrmsBrandId(),
                (int) ($payload['id'] ?? $payload['request_id'] ?? 0),
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'hiring_request',
                (int) ($row['id'] ?? 0),
                'hiring_request.rejected',
                'Hiring request rejected',
                'A hiring request was rejected.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Hiring request rejected.');
    }

    public function reopenHiringRequest()
    {
        $guard = $this->guard(array('talent.hiring_requests.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->reopenHiringRequest(
                $this->getHrmsBrandId(),
                (int) ($payload['id'] ?? $payload['request_id'] ?? 0),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Hiring request reopened.');
    }

    public function convertHiringRequestToJob()
    {
        $guard = $this->guard(array('talent.jobs.manage', 'talent.hiring_requests.approve', 'talent.hiring_requests.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $converted = $this->talentModel->convertHiringRequestToJob(
                $this->getHrmsBrandId(),
                (int) ($payload['id'] ?? $payload['request_id'] ?? 0),
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'hiring_request',
                (int) ($payload['id'] ?? $payload['request_id'] ?? 0),
                'hiring_request.converted_to_job',
                'Hiring request converted',
                'An approved hiring request was converted to a job opening.',
                $this->getHrmsUserId()
            );

            return $converted;
        }, 'Hiring request converted to job opening.');
    }

    public function jobs()
    {
        $guard = $this->guard(array('talent.jobs.view', 'talent.jobs.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array('rows' => $this->talentModel->getJobs($this->getHrmsBrandId(), $this->request->getGet()));
        }, 'Job openings loaded.');
    }

    public function createJob()
    {
        $guard = $this->guard(array('talent.jobs.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->createJob(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'job_opening',
                (int) ($row['id'] ?? 0),
                'job.created',
                'Job opening created',
                'A job opening was created directly from Talent Management.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Job opening created.');
    }

    public function updateJob()
    {
        $guard = $this->guard(array('talent.jobs.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->updateJob(
                $this->getHrmsBrandId(),
                (int) ($payload['id'] ?? $payload['job_id'] ?? 0),
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'job_opening',
                (int) ($row['id'] ?? 0),
                'job.updated',
                'Job opening updated',
                'A job opening was updated.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Job opening updated.');
    }

    public function changeJobStatus()
    {
        $guard = $this->guard(array('talent.jobs.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->changeJobStatus(
                $this->getHrmsBrandId(),
                (int) ($payload['id'] ?? $payload['job_id'] ?? 0),
                (string) ($payload['status'] ?? ''),
                $this->getHrmsUserId()
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'job_opening',
                (int) ($row['id'] ?? 0),
                'job.status_changed',
                'Job opening status changed',
                'A job opening status was changed.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Job status updated.');
    }


    public function jobSourceLinks()
    {
        $guard = $this->guard(array('talent.jobs.view', 'talent.jobs.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $jobId = $this->payloadId($payload, array('job_id', 'id'));
            $links = $this->talentModel->getOrCreateJobSourceLinks(
                $this->getHrmsBrandId(),
                $jobId,
                $this->getHrmsUserId(),
                $payload
            );

            return array(
                'job_id' => $jobId,
                'links' => $links,
            );
        }, 'External apply links loaded.');
    }

    public function candidates()
    {
        $guard = $this->guard(array('talent.candidates.view', 'talent.candidates.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array('rows' => $this->talentModel->getCandidates($this->getHrmsBrandId(), $this->request->getGet()));
        }, 'Candidates loaded.');
    }

    public function createCandidate()
    {
        $guard = $this->guard(array('talent.candidates.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->createCandidate(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'candidate',
                (int) ($row['id'] ?? 0),
                'candidate.created',
                'Candidate created',
                'A candidate was added from Talent Management.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Candidate created.');
    }

    public function moveCandidateStage()
    {
        $guard = $this->guard(array('talent.candidates.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $candidateId = (int) ($payload['id'] ?? $payload['candidate_id'] ?? 0);
            $stage = (string) ($payload['status'] ?? $payload['candidate_status'] ?? '');
            $jobId = (int) ($payload['job_id'] ?? 0);

            $row = $this->talentModel->moveCandidateStage(
                $this->getHrmsBrandId(),
                $candidateId,
                $stage,
                $this->getHrmsUserId(),
                $jobId
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'candidate',
                (int) ($row['id'] ?? 0),
                'candidate.stage_changed',
                'Candidate stage updated',
                'Candidate moved to ' . (string) ($row['candidate_status'] ?? $stage) . '.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Candidate stage updated.');
    }

    public function rejectCandidate()
    {
        $guard = $this->guard(array('talent.candidates.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $candidateId = (int) ($payload['id'] ?? $payload['candidate_id'] ?? 0);

            $row = $this->talentModel->rejectCandidate(
                $this->getHrmsBrandId(),
                $candidateId,
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'candidate',
                (int) ($row['id'] ?? 0),
                'candidate.rejected',
                'Candidate rejected',
                'A candidate was rejected.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Candidate rejected.');
    }

    public function interviews()
    {
        $guard = $this->guard(array('talent.interviews.view', 'talent.interviews.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $brandId = $this->getHrmsBrandId();
            return array(
                'rows' => $this->talentModel->getInterviews($brandId, $this->request->getGet()),
                'awaiting_schedule' => $this->talentModel->getCandidatesAwaitingInterviewSchedule($brandId),
            );
        }, 'Interviews loaded.');
    }



    public function scheduleInterview()
    {
        $guard = $this->guard(array('talent.interviews.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->scheduleInterview(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );
            return array('row' => $row);
        }, 'Interview scheduled.');
    }

    public function updateInterview()
    {
        $guard = $this->guard(array('talent.interviews.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->updateInterview(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('interview_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );
            return array('row' => $row);
        }, 'Interview updated.');
    }

    public function saveInterviewFeedback()
    {
        $guard = $this->guard(array('talent.interviews.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->saveInterviewFeedback(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('interview_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );
            return array('row' => $row);
        }, 'Interview feedback saved.');
    }

    public function cancelInterview()
    {
        $guard = $this->guard(array('talent.interviews.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->cancelInterview(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('interview_id', 'id')),
                $this->getHrmsUserId()
            );
            return array('row' => $row);
        }, 'Interview cancelled.');
    }

    public function offers()
    {
        $guard = $this->guard(array('talent.offers.view', 'talent.offers.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $brandId = $this->getHrmsBrandId();
            return array(
                'rows' => $this->talentModel->getOffers($brandId, $this->request->getGet()),
                'awaiting_offer' => $this->talentModel->getCandidatesAwaitingOfferRecord($brandId),
                'templates' => $this->talentModel->getOfferLetterTemplates($brandId),
                'jobs' => $this->talentModel->getJobs($brandId, array('limit' => 120)),
                'candidates' => $this->talentModel->getOfferEligibleCandidates($brandId, 150),
                'lookups' => $this->talentModel->getLookups($brandId),
            );
        }, 'Offers loaded.');
    }

    public function createOffer()
    {
        $guard = $this->guard(array('talent.offers.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->createOffer(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'offer',
                (int) ($row['id'] ?? 0),
                'offer.created',
                'Offer created',
                'An offer was created from Talent Management.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Offer created.');
    }

    public function updateOffer()
    {
        $guard = $this->guard(array('talent.offers.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->updateOffer(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('offer_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Offer updated.');
    }

    public function changeOfferStatus()
    {
        $guard = $this->guard(array('talent.offers.manage', 'talent.offers.approve', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->changeOfferStatus(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('offer_id', 'id')),
                (string) ($payload['status'] ?? $payload['offer_status'] ?? ''),
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Offer status updated.');
    }

    public function generateOfferLetter()
    {
        $guard = $this->guard(array('talent.offers.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->generateOfferLetter(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('offer_id', 'id')),
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Offer letter generated.');
    }

    public function startOnboardingFromOffer()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.offers.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->startOnboardingFromOffer(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('offer_id', 'id')),
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Onboarding started.');
    }

    public function createOfferTemplate()
    {
        $guard = $this->guard(array('talent.offers.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->createOfferTemplate(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('row' => $row);
        }, 'Offer template saved.');
    }

    public function onboarding()
    {
        $guard = $this->guard(array('talent.onboarding.view', 'talent.onboarding.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array('rows' => $this->talentModel->getOnboardingRecords($this->getHrmsBrandId(), $this->request->getGet()));
        }, 'Onboarding loaded.');
    }

    public function onboardingTasks($onboardingId = 0)
    {
        $guard = $this->guard(array('talent.onboarding.view', 'talent.onboarding.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($onboardingId) {
            return array('rows' => $this->talentModel->getOnboardingTasks(
                $this->getHrmsBrandId(),
                (int) $onboardingId,
                $this->getHrmsUserId()
            ));
        }, 'Onboarding tasks loaded.');
    }

    public function onboardingDocuments($onboardingId = 0)
    {
        $guard = $this->guard(array('talent.onboarding.view', 'talent.onboarding.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($onboardingId) {
            $brandId = $this->getHrmsBrandId();
            $onboardingId = (int) $onboardingId;
            $record = $this->talentModel->getOnboardingRecordById($brandId, $onboardingId);
            if (empty($record)) {
                throw new \InvalidArgumentException('Onboarding record not found.');
            }

            $this->docsModel()->ensureChecklistRows(
                $brandId,
                $onboardingId,
                (int) ($record['candidate_id'] ?? 0),
                $record
            );

            return array(
                'rows' => $this->docsModel()->getChecklistWithDocuments($brandId, $onboardingId),
                'onboarding_id' => $onboardingId,
                'vault_available' => $this->docsModel()->isVaultAvailable(),
            );
        }, 'Onboarding documents loaded.');
    }


    public function onboardingAssets($onboardingId = 0)
    {
        $guard = $this->guard(array('talent.onboarding.view', 'talent.onboarding.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($onboardingId) {
            return array(
                'rows' => $this->talentModel->getOnboardingAssetHandovers(
                    $this->getHrmsBrandId(),
                    (int) $onboardingId
                ),
            );
        }, 'Onboarding asset handovers loaded.');
    }

    public function saveOnboardingAsset()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->saveOnboardingAssetHandover(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('row' => $row);
        }, 'Asset / access handover saved.');
    }

    public function updateOnboardingAssetStatus()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->updateOnboardingAssetHandoverStatus(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('row' => $row);
        }, 'Asset / access handover status updated.');
    }

    public function deleteOnboardingAsset()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->talentModel->deleteOnboardingAssetHandover(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('handover_id', 'asset_handover_id', 'id'))
            );
            return array('deleted' => true);
        }, 'Asset / access handover deleted.');
    }

    public function onboardingAcknowledgements($onboardingId = 0)
    {
        $guard = $this->guard(array('talent.onboarding.view', 'talent.onboarding.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($onboardingId) {
            return $this->talentModel->getOnboardingAcknowledgementBundle(
                $this->getHrmsBrandId(),
                (int) $onboardingId
            );
        }, 'Onboarding acknowledgements loaded.');
    }

    public function saveOnboardingAcknowledgement()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->saveOnboardingAcknowledgement(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('row' => $row);
        }, 'Acknowledgement generated.');
    }

    public function updateOnboardingAcknowledgementStatus()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->updateOnboardingAcknowledgementStatus(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('row' => $row);
        }, 'Acknowledgement status updated.');
    }

    public function deleteOnboardingAcknowledgement()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->talentModel->deleteOnboardingAcknowledgement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('acknowledgement_id', 'ack_id', 'id'))
            );
            return array('deleted' => true);
        }, 'Acknowledgement deleted.');
    }


    public function onboardingFactorDocumentTypes()
    {
        $guard = $this->guard(array('talent.onboarding.view', 'talent.onboarding.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array(
                'document_types' => $this->employeeModel->getFactorDocumentTypes(),
            );
        }, 'eFactor personal document types loaded.');
    }

    public function onboardingFactorDocuments($factorUserId = 0)
    {
        $guard = $this->guard(array('talent.onboarding.view', 'talent.onboarding.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($factorUserId) {
            $factorUserId = (int) $factorUserId;
            if ($factorUserId <= 0) {
                throw new \InvalidArgumentException('Verify eFactor registration before loading personal documents.');
            }

            return array(
                'factor_user_id' => $factorUserId,
                'documents' => $this->employeeModel->getFactorUserDocuments($factorUserId),
            );
        }, 'eFactor personal documents loaded.');
    }

    public function saveOnboardingFactorDocument($factorUserId = 0)
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        try {
            $data = $this->inputData();
            $brandId = $this->getHrmsBrandId();
            $onboardingId = $this->payloadId($data, array('onboarding_id', 'id'));
            if ($onboardingId <= 0) {
                return $this->hrmsJsonError('Onboarding record is required before saving personal documents.', 422);
            }

            $record = $this->talentModel->getOnboardingRecordById($brandId, $onboardingId);
            if (empty($record)) {
                return $this->hrmsJsonError('Onboarding record not found.', 404);
            }

            $verifiedFactorUserId = (int) ($record['main_user_id'] ?? 0);
            if ($verifiedFactorUserId <= 0) {
                return $this->hrmsJsonError('Verify eFactor registration before saving personal documents.', 422);
            }

            $factorUserId = (int) $factorUserId;
            if ($factorUserId <= 0) {
                $factorUserId = (int) ($data['factor_user_id'] ?? $verifiedFactorUserId);
            }

            if ($factorUserId !== $verifiedFactorUserId) {
                return $this->hrmsJsonError('The selected eFactor user does not match this onboarding record.', 422);
            }

            $documentType = trim((string) ($data['document_type_code'] ?? ''));
            if ($documentType === '') {
                return $this->hrmsJsonError('Document type is required.', 422);
            }

            $files = $this->request->getFiles();
            $documentFiles = array();
            if (isset($files['document_files']) && is_array($files['document_files'])) {
                $documentFiles = $files['document_files'];
            }
            $singleFile = $this->request->getFile('document_file');
            if (is_object($singleFile)) {
                $documentFiles['single'] = $singleFile;
            }

            $data['factor_user_id'] = $factorUserId;
            $data['source_module'] = 'hrms';
            $data['source_reference_type'] = 'talent_onboarding';
            $data['source_reference_id'] = (string) $onboardingId;
            $data['onboarding_id'] = $onboardingId;
            $data['candidate_id'] = (int) ($record['candidate_id'] ?? 0);
            $data['brand_id'] = $this->getHrmsBrandId();

            $result = $this->employeeModel->saveFactorUserDocument(
                $factorUserId,
                $data,
                $documentFiles,
                $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                return $this->hrmsJsonError((string) ($result['message'] ?? 'Unable to save eFactor personal document.'), 422, $result);
            }

            return $this->hrmsJsonSuccess($result, 'eFactor personal document saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Talent onboarding factor document save failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save eFactor personal document: ' . $e->getMessage(), 500);
        }
    }

    public function onboardingDocumentRequirements()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array(
                'rows' => $this->docsModel()->listRequirements($this->getHrmsBrandId(), $this->request->getGet()),
            );
        }, 'Onboarding document requirements loaded.');
    }

    public function saveOnboardingDocumentRequirement()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $id = $this->docsModel()->saveRequirement($this->getHrmsBrandId(), $this->inputData());
            return array('id' => $id);
        }, 'Onboarding document requirement saved.');
    }

    public function deleteOnboardingDocumentRequirement()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->docsModel()->deleteRequirement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('id', 'requirement_id'))
            );
            return array('deleted' => true);
        }, 'Onboarding document requirement deleted.');
    }

    public function onboardingTaskRequirements()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array(
                'rows' => $this->onboardingTaskChecklistModel()->listRequirements($this->getHrmsBrandId(), $this->request->getGet()),
            );
        }, 'Onboarding task requirements loaded.');
    }

    public function saveOnboardingTaskRequirement()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $id = $this->onboardingTaskChecklistModel()->saveRequirement($this->getHrmsBrandId(), $this->inputData());
            return array('id' => $id);
        }, 'Onboarding task requirement saved.');
    }

    public function deleteOnboardingTaskRequirement()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->onboardingTaskChecklistModel()->deleteRequirement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('id', 'requirement_id'))
            );
            return array('deleted' => true);
        }, 'Onboarding task requirement deleted.');
    }

    public function updateOnboardingTask()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->updateOnboardingTask(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('task_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Onboarding task updated.');
    }

    public function markOnboardingReady()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->markOnboardingReady(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Onboarding marked ready.');
    }

    public function cancelOnboarding()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->cancelOnboarding(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Onboarding cancelled.');
    }



    public function verifyOnboardingEfactor()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->verifyOnboardingEfactorRegistration(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId()
            );
            return array('row' => $row);
        }, 'eFactor registration verified.');
    }

    public function convertOnboardingToEmployee()
    {
        $guard = $this->guard(array('talent.onboarding.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            return $this->talentModel->convertOnboardingToEmployee(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId()
            );
        }, 'Employee created from onboarding.');
    }

    public function employeeSync()
    {
        $guard = $this->guard(array('talent.employee_sync.view', 'talent.employee_sync.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array('rows' => $this->talentModel->getEmployeeSyncRows($this->getHrmsBrandId(), $this->request->getGet()));
        }, 'Employee sync data loaded.');
    }

    public function publicForms()
    {
        $guard = $this->guard(array('talent.public_forms.view', 'talent.public_forms.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $brandId = $this->getHrmsBrandId();
            $rows = $this->talentModel->getPublicForms($brandId, $this->request->getGet());
            foreach ($rows as &$row) {
                if (!empty($row['token'])) {
                    $row['public_url'] = site_url('hrms/public/talent/form/' . $row['token']);
                }
            }
            unset($row);

            $submissions = $this->talentModel->getPublicFormSubmissions($brandId, array('limit' => 40));
            $invites = $this->talentModel->getPublicFormEmailInvites($brandId, array('limit' => 80));
            foreach ($invites as &$invite) {
                if (empty($invite['public_url']) && !empty($invite['token'])) {
                    $invite['public_url'] = site_url('hrms/public/talent/form/' . $invite['token']);
                }
            }
            unset($invite);

            return array(
                'rows' => $rows,
                'submissions' => $submissions,
                'invites' => $invites,
                'summary' => $this->publicFormsSummary($rows, $submissions, $invites),
                'template' => $this->talentModel->getCandidateFormTemplate($brandId),
            );
        }, 'Public forms loaded.');
    }

    public function exits()
    {
        $guard = $this->guard(array('talent.exit.view', 'talent.exit.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array('rows' => $this->talentModel->getExitRecords($this->getHrmsBrandId(), $this->request->getGet()));
        }, 'Exit records loaded.');
    }

    public function exitChecklistRequirements()
    {
        $guard = $this->guard(array('talent.exit.manage', 'talent.exit.view', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array(
                'rows' => $this->exitTaskChecklistModel()->listRequirements($this->getHrmsBrandId(), $this->request->getGet()),
            );
        }, 'Exit checklist requirements loaded.');
    }

    public function saveExitChecklistRequirement()
    {
        $guard = $this->guard(array('talent.exit.manage', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $id = $this->exitTaskChecklistModel()->saveRequirement($this->getHrmsBrandId(), $this->inputData());
            return array('id' => $id);
        }, 'Exit checklist requirement saved.');
    }

    public function deleteExitChecklistRequirement()
    {
        $guard = $this->guard(array('talent.exit.manage', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->exitTaskChecklistModel()->deleteRequirement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('id', 'requirement_id'))
            );
            return array('deleted' => true);
        }, 'Exit checklist requirement deleted.');
    }

    public function createExitRecord()
    {
        $guard = $this->guard(array('talent.exit.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->createExitRecord(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'exit_record',
                (int) ($row['id'] ?? 0),
                'exit.created',
                'Exit record created',
                'An exit record was created from Talent Management.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Exit record created.');
    }

    public function approveExitRecord()
    {
        $guard = $this->guard(array('talent.exit.approve', 'talent.exit.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->approveExitRecord(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('exit_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'exit_record',
                (int) ($row['id'] ?? 0),
                'exit.approved',
                'Exit approved',
                'An employee exit was approved.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Exit approved.');
    }

    public function rejectExitRecord()
    {
        $guard = $this->guard(array('talent.exit.approve', 'talent.exit.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->rejectExitRecord(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('exit_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Exit rejected.');
    }

    public function startExitClearance()
    {
        $guard = $this->guard(array('talent.exit.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->startExitClearance(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('exit_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Exit clearance started.');
    }

    public function updateExitChecklistItem()
    {
        $guard = $this->guard(array('talent.exit.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->updateExitChecklistItem(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('item_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Checklist item updated.');
    }

    public function markExitSettlementPending()
    {
        $guard = $this->guard(array('talent.exit.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->markExitSettlementPending(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('exit_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Exit moved to final settlement.');
    }

    public function completeExitRecord()
    {
        $guard = $this->guard(array('talent.exit.approve', 'talent.exit.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->completeExitRecord(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('exit_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'exit_record',
                (int) ($row['id'] ?? 0),
                'exit.completed',
                'Exit completed',
                'An employee exit was completed and the local HRMS employee status was updated.',
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Exit completed.');
    }

    public function lookups()
    {
        $guard = $this->guard(array('talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return $this->talentModel->getLookups($this->getHrmsBrandId());
        }, 'Talent lookups loaded.');
    }

    public function createPublicFormLink()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $created = $this->talentModel->createPublicFormLink(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $payload
            );

            $created['public_url'] = site_url('hrms/public/talent/form/' . $created['token']);

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'public_form_link',
                (int) $created['id'],
                'public_form.created',
                'Public form link generated',
                'A token-based public form link was generated from Public Forms.',
                $this->getHrmsUserId()
            );

            return $created;
        }, 'Public form link generated.');
    }


    public function reviewPublicFormSubmission()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->reviewPublicFormSubmission(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('submission_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Public form submission reviewed.');
    }


    public function convertPublicFormSubmissionToCandidate()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $result = $this->talentModel->convertPublicFormSubmissionToCandidate(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('submission_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'candidate',
                (int) ($result['candidate_id'] ?? 0),
                'public_form.candidate_converted',
                'Candidate created from public form',
                'A public candidate application form was converted into a recruitment candidate record.',
                $this->getHrmsUserId()
            );

            return $result;
        }, 'Candidate created from submitted form.');
    }

    public function convertPublicFormSubmissionToEmployeeVerification()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.employee_sync.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $result = $this->talentModel->convertPublicFormSubmissionToEmployeeVerification(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('submission_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            $this->talentModel->createTimeline(
                $this->getHrmsBrandId(),
                'public_form_submission',
                (int) ($result['submission_id'] ?? 0),
                'public_form.employee_converted',
                'Employee created from intake form',
                'A public employee intake form was converted into an HRMS employee and ERP user mapping.',
                $this->getHrmsUserId()
            );

            return $result;
        }, 'Employee created from submitted form.');
    }


    public function sendPublicFormEmail()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->sendPublicFormEmailInvite(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            if (!empty($row['token'])) {
                $row['public_url'] = site_url('hrms/public/talent/form/' . $row['token']);
            }

            return array('row' => $row);
        }, 'Candidate form email processed.');
    }

    public function resendPublicFormEmail()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->resendPublicFormEmailInvite(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('invite_id', 'id')),
                $this->getHrmsUserId()
            );

            if (!empty($row['token'])) {
                $row['public_url'] = site_url('hrms/public/talent/form/' . $row['token']);
            }

            return array('row' => $row);
        }, 'Candidate form email resent.');
    }

    public function sendPublicFormTestEmail()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $result = $this->talentModel->sendTalentDiagnosticTestEmail(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('send_result' => $result);
        }, 'Talent SMTP test email processed.');
    }



    public function exportPublicFormSubmissions()
    {
        $guard = $this->guard(array('talent.public_forms.view', 'talent.public_forms.manage', 'talent.view', 'recruitment.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        $rows = $this->talentModel->getPublicFormSubmissions($this->getHrmsBrandId(), array('limit' => 500));
        $handle = fopen('php://temp', 'r+');
        fputcsv($handle, array('ID', 'Candidate Name', 'Email', 'Mobile', 'Job', 'Status', 'Submitted At', 'Reviewed At', 'Review Note'));
        foreach ($rows as $row) {
            fputcsv($handle, array(
                $row['id'] ?? '',
                $row['submitted_name'] ?? '',
                $row['submitted_email'] ?? '',
                $row['submitted_mobile'] ?? '',
                $row['job_title'] ?? ($row['form_title'] ?? ''),
                $row['status'] ?? '',
                $row['created_at'] ?? '',
                $row['reviewed_at'] ?? '',
                $row['review_note'] ?? '',
            ));
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="candidate-form-submissions.csv"')
            ->setBody($csv);
    }

    public function saveCandidateFormTemplate()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->talentModel->saveCandidateFormTemplate(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('template' => $row);
        }, 'Candidate form template saved.');
    }

    public function deletePublicFormEmailInvite()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            return $this->talentModel->deletePublicFormEmailInvite(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('invite_id', 'id')),
                $this->getHrmsUserId()
            );
        }, 'Candidate form invite deleted.');
    }

    public function deletePublicFormSubmission()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            return $this->talentModel->deletePublicFormSubmission(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('submission_id', 'id')),
                $this->getHrmsUserId()
            );
        }, 'Candidate form submission deleted.');
    }

    public function cancelPublicFormEmailInvite()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->cancelPublicFormEmailInvite(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('invite_id', 'id')),
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Candidate form email invite cancelled.');
    }

    public function cancelPublicFormLink()
    {
        $guard = $this->guard(array('talent.public_forms.manage', 'talent.view', 'recruitment.manage'));
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->talentModel->cancelPublicFormLink(
                $this->getHrmsBrandId(),
                (int) ($payload['id'] ?? $payload['form_link_id'] ?? 0),
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Public form link cancelled.');
    }


    private function publicFormsSummary(array $links, array $submissions, array $invites): array
    {
        $summary = array(
            'active_links' => 0,
            'submissions' => count($submissions),
            'pending_review' => 0,
            'converted' => 0,
            'closed_links' => 0,
            'email_invites' => count($invites),
            'email_failed' => 0,
        );

        foreach ($links as $row) {
            $status = (string) ($row['status'] ?? '');
            if ($status === 'active') {
                $summary['active_links']++;
            }
            if (in_array($status, array('expired', 'cancelled'), true)) {
                $summary['closed_links']++;
            }
        }

        foreach ($submissions as $row) {
            $status = (string) ($row['status'] ?? '');
            if (in_array($status, array('submitted', 'under_review'), true)) {
                $summary['pending_review']++;
            }
            if ($status === 'converted') {
                $summary['converted']++;
            }
        }

        foreach ($invites as $row) {
            if ((string) ($row['mail_status'] ?? '') === 'failed') {
                $summary['email_failed']++;
            }
        }

        return $summary;
    }

    private function guard(array $permissions)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        return $this->requireAnyHrmsPermission($permissions, 'You do not have permission to access Talent Management.');
    }

    private function safeJson(callable $callback, string $message)
    {
        try {
            $data = $callback();
            return $this->hrmsJsonSuccess(is_array($data) ? $data : array(), $message);
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Talent Management API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete Talent Management action.', 500);
        }
    }


    private function payloadId(array $payload, array $keys): int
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

    private function inputData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }
}
