<?php

namespace Api\V1\HRMS;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\HRMSRecruitmentModel;
use Throwable;

/**
 * HRMSRecruitmentApiController
 * Recruitment + onboarding module controller.
 * PHP 7.4 compatible.
 */
class HRMSRecruitmentApiController extends HRMSBaseController
{
    protected HRMSRecruitmentModel $recruitmentModel;

    public function __construct()
    {
        parent::__construct();
        $this->recruitmentModel = new HRMSRecruitmentModel();
    }

    /* ---------------------------------------------------------------------
     * Partial pages loaded by hrms.js hash routing.
     * ------------------------------------------------------------------ */

    public function dashboard()
    {
        return $this->renderRecruitmentPage('recruitment-dashboard', 'dashboard');
    }

    public function jobs()
    {
        return $this->renderRecruitmentPage('recruitment-jobs', 'jobs');
    }

    public function candidates()
    {
        return $this->renderRecruitmentPage('recruitment-candidates', 'candidates');
    }

    public function onboarding()
    {
        return $this->renderRecruitmentPage('onboarding', 'onboarding');
    }

    protected function renderRecruitmentPage(string $view, string $page)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $brandId = $this->currentBrandId();
            $data = array();

            switch ($page) {
                case 'jobs':
                    $data = $this->recruitmentModel->getJobsPageData($brandId);
                    break;
                case 'candidates':
                    $data = $this->recruitmentModel->getCandidatesPageData($brandId);
                    break;
                case 'onboarding':
                    $data = $this->recruitmentModel->getOnboardingPageData($brandId);
                    break;
                case 'dashboard':
                default:
                    $data = $this->recruitmentModel->getDashboardData($brandId);
                    break;
            }

            $data['endpoints'] = $this->recruitmentEndpoints();
            $data['page_key'] = $page;

            return $this->renderHrmsPartial($view, $this->getHrmsBaseViewData($data));
        } catch (Throwable $e) {
            log_message('error', 'HRMS recruitment page failed: ' . $e->getMessage());
            return $this->hrmsHtmlError(
                ENVIRONMENT !== 'production'
                    ? 'Unable to load recruitment page: ' . $e->getMessage()
                    : 'Unable to load recruitment page.',
                500
            );
        }
    }

    /* ---------------------------------------------------------------------
     * JSON / POST actions
     * ------------------------------------------------------------------ */

    public function store_job()
    {
        return $this->handleAction(function () {
            $id = $this->recruitmentModel->storeJob(
                $this->currentBrandId(),
                $this->requestPayload(),
                $this->currentHrmsUserId()
            );
            return array('id' => $id);
        }, 'Job saved successfully.');
    }

    public function job_status($id = null)
    {
        return $this->handleAction(function () use ($id) {
            $payload = $this->requestPayload();
            $jobId = $this->positiveInt($id ?: ($payload['id'] ?? 0));
            if ($jobId <= 0) {
                throw new \RuntimeException('Job ID is required.');
            }
            $this->recruitmentModel->updateJobStatus(
                $this->currentBrandId(),
                $jobId,
                (string) ($payload['status'] ?? 'archived'),
                $this->currentHrmsUserId()
            );
            return array('id' => $jobId);
        }, 'Job status updated.');
    }

    public function store_candidate()
    {
        return $this->handleAction(function () {
            $id = $this->recruitmentModel->storeCandidate(
                $this->currentBrandId(),
                $this->requestPayload(),
                $this->currentHrmsUserId()
            );
            return array('id' => $id);
        }, 'Candidate saved successfully.');
    }

    public function candidate_stage($id = null)
    {
        return $this->handleAction(function () use ($id) {
            $payload = $this->requestPayload();
            $candidateId = $this->positiveInt($id ?: ($payload['id'] ?? $payload['candidate_id'] ?? 0));
            if ($candidateId <= 0) {
                throw new \RuntimeException('Candidate ID is required.');
            }
            $this->recruitmentModel->moveCandidateStage(
                $this->currentBrandId(),
                $candidateId,
                (string) ($payload['stage'] ?? 'screening'),
                $this->currentHrmsUserId()
            );
            return array('id' => $candidateId);
        }, 'Candidate stage updated.');
    }

    public function schedule_interview()
    {
        return $this->handleAction(function () {
            $id = $this->recruitmentModel->scheduleInterview(
                $this->currentBrandId(),
                $this->requestPayload(),
                $this->currentHrmsUserId()
            );
            return array('id' => $id);
        }, 'Interview scheduled.');
    }

    public function create_offer()
    {
        return $this->handleAction(function () {
            $id = $this->recruitmentModel->createOffer(
                $this->currentBrandId(),
                $this->requestPayload(),
                $this->currentHrmsUserId()
            );
            return array('id' => $id);
        }, 'Offer created.');
    }

    public function offer_status($id = null)
    {
        return $this->handleAction(function () use ($id) {
            $payload = $this->requestPayload();
            $offerId = $this->positiveInt($id ?: ($payload['id'] ?? $payload['offer_id'] ?? 0));
            if ($offerId <= 0) {
                throw new \RuntimeException('Offer ID is required.');
            }
            $this->recruitmentModel->updateOfferStatus(
                $this->currentBrandId(),
                $offerId,
                (string) ($payload['status'] ?? 'accepted'),
                $this->currentHrmsUserId()
            );
            return array('id' => $offerId);
        }, 'Offer status updated.');
    }

    public function start_onboarding($id = null)
    {
        return $this->handleAction(function () use ($id) {
            $payload = $this->requestPayload();
            $candidateId = $this->positiveInt($id ?: ($payload['id'] ?? $payload['candidate_id'] ?? 0));
            if ($candidateId <= 0) {
                throw new \RuntimeException('Candidate ID is required.');
            }
            $created = $this->recruitmentModel->startOnboarding(
                $this->currentBrandId(),
                $candidateId,
                $this->currentHrmsUserId()
            );
            return array('candidate_id' => $candidateId, 'tasks_created' => $created);
        }, 'Onboarding started.');
    }

    public function task_status($id = null)
    {
        return $this->handleAction(function () use ($id) {
            $payload = $this->requestPayload();
            $taskId = $this->positiveInt($id ?: ($payload['id'] ?? $payload['task_id'] ?? 0));
            if ($taskId <= 0) {
                throw new \RuntimeException('Task ID is required.');
            }
            $this->recruitmentModel->updateTaskStatus(
                $this->currentBrandId(),
                $taskId,
                (string) ($payload['status'] ?? 'completed'),
                $this->currentHrmsUserId()
            );
            return array('id' => $taskId);
        }, 'Onboarding task updated.');
    }

    public function store_document()
    {
        return $this->handleAction(function () {
            $id = $this->recruitmentModel->storeDocumentRecord(
                $this->currentBrandId(),
                $this->requestPayload(),
                $this->currentHrmsUserId()
            );
            return array('id' => $id);
        }, 'Document record saved.');
    }

    public function convert_candidate($id = null)
    {
        return $this->handleAction(function () use ($id) {
            $payload = $this->requestPayload();
            $candidateId = $this->positiveInt($id ?: ($payload['id'] ?? $payload['candidate_id'] ?? 0));
            if ($candidateId <= 0) {
                throw new \RuntimeException('Candidate ID is required.');
            }
            $userId = $this->recruitmentModel->convertCandidateToEmployee(
                $this->currentBrandId(),
                $candidateId,
                $payload,
                $this->currentHrmsUserId()
            );
            return array('candidate_id' => $candidateId, 'user_id' => $userId);
        }, 'Candidate converted to employee.');
    }

    public function save_probation_review()
    {
        return $this->handleAction(function () {
            $id = $this->recruitmentModel->saveProbationReview(
                $this->currentBrandId(),
                $this->requestPayload(),
                $this->currentHrmsUserId()
            );
            return array('id' => $id);
        }, 'Review saved.');
    }

    public function confirm_employee($id = null)
    {
        return $this->handleAction(function () use ($id) {
            $payload = $this->requestPayload();
            $userId = $this->positiveInt($id ?: ($payload['id'] ?? $payload['user_id'] ?? 0));
            if ($userId <= 0) {
                throw new \RuntimeException('Employee ID is required.');
            }
            $this->recruitmentModel->confirmEmployee(
                $this->currentBrandId(),
                $userId,
                $this->currentHrmsUserId()
            );
            return array('user_id' => $userId);
        }, 'Employee confirmed as permanent.');
    }

    protected function handleAction(callable $callback, string $successMessage)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }

        try {
            $data = $callback();
            return $this->hrmsJsonSuccess($data, $successMessage);
        } catch (Throwable $e) {
            log_message('error', 'HRMS recruitment action failed: ' . $e->getMessage());
            return $this->hrmsJsonError(
                ENVIRONMENT !== 'production'
                    ? $e->getMessage()
                    : 'Unable to process recruitment request.',
                500
            );
        }
    }

    protected function recruitmentEndpoints(): array
    {
        return array(
            'store_job' => site_url('hrms/admin/recruitment/jobs/store'),
            'job_status' => site_url('hrms/admin/recruitment/jobs/status'),
            'store_candidate' => site_url('hrms/admin/recruitment/candidates/store'),
            'candidate_stage' => site_url('hrms/admin/recruitment/candidates/stage'),
            'schedule_interview' => site_url('hrms/admin/recruitment/interviews/store'),
            'create_offer' => site_url('hrms/admin/recruitment/offers/store'),
            'offer_status' => site_url('hrms/admin/recruitment/offers/status'),
            'start_onboarding' => site_url('hrms/admin/recruitment/onboarding/start'),
            'task_status' => site_url('hrms/admin/recruitment/onboarding/tasks/status'),
            'store_document' => site_url('hrms/admin/recruitment/onboarding/documents/store'),
            'convert_candidate' => site_url('hrms/admin/recruitment/onboarding/convert'),
            'save_probation_review' => site_url('hrms/admin/recruitment/reviews/store'),
            'confirm_employee' => site_url('hrms/admin/recruitment/reviews/confirm'),
        );
    }

    protected function requestPayload(): array
    {
        $payload = array();

        $raw = $this->request->getBody();
        $contentType = (string) $this->request->getHeaderLine('Content-Type');

        if (stripos($contentType, 'application/json') !== false && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        if (empty($payload)) {
            $payload = $this->request->getPost();
            if (!is_array($payload)) {
                $payload = array();
            }
        }

        return $payload;
    }

    protected function currentBrandId(): int
    {
        $context = $this->getHrmsContext();
        return $this->positiveInt($context['brand_id'] ?? 0);
    }

    protected function currentHrmsUserId(): int
    {
        $context = $this->getHrmsContext();
        return $this->positiveInt($context['hrms_user_id'] ?? 0);
    }

    protected function positiveInt($value): int
    {
        $value = (int) $value;
        return $value > 0 ? $value : 0;
    }
}
