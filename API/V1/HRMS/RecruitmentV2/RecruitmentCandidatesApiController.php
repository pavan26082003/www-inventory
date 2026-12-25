<?php
namespace Api\V1\HRMS\RecruitmentV2;

use App\Services\HRMS\RecruitmentV2\RecruitmentV2CommunicationService;
use App\Services\HRMS\RecruitmentV2\RecruitmentV2DocumentStorage;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;

class RecruitmentCandidatesApiController extends RecruitmentV2BaseApiController
{
    public function applications()
    {
        if ($e = $this->guard('applications.view')) { return $e; }
        $filters = array(
            'job_id' => max(0, (int)$this->request->getGet('job_id')),
            'stage' => (string)($this->request->getGet('stage') ?? ''),
            'source' => (string)($this->request->getGet('source') ?? ''),
            'status' => (string)($this->request->getGet('status') ?? ''),
            'search' => (string)($this->request->getGet('search') ?? ''),
        );
        return $this->ok(function () use ($filters) {
            return array('applications' => $this->model->applications($this->getHrmsBrandId(), $filters));
        }, 'Applications loaded.');
    }

    public function detail()
    {
        if ($e = $this->guard('applications.view')) { return $e; }
        $id = max(0, (int)$this->request->getGet('id'));
        return $this->ok(function () use ($id) {
            $detail = $this->model->applicationDetail($this->getHrmsBrandId(), $id);
            if (empty($detail)) { throw new \InvalidArgumentException('Application was not found.'); }
            return $detail;
        }, 'Application loaded.');
    }

    public function create()
    {
        return $this->hrmsJsonError('The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.', 410);
        if ($e = $this->guard('applications.manage')) { return $e; }
        $data = $this->request->getPost();
        $data = is_array($data) ? $data : array();
        $stored = array();
        try {
            $file = $this->request->getFile('resume');
            if (!$file) { throw new \InvalidArgumentException('Resume is required.'); }
            $storage = new RecruitmentV2DocumentStorage();
            $stored = $storage->storeResume($this->getHrmsBrandId(), $file);
            $application = $this->model->createManualApplication($this->getHrmsBrandId(), $this->getHrmsUserId(), $data, $stored);
            return $this->hrmsJsonSuccess($application, 'Candidate added to the Recruitment pipeline.');
        } catch (\InvalidArgumentException $e) {
            if (!empty($stored)) { (new RecruitmentV2DocumentStorage())->remove($stored); }
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            if (!empty($stored)) { (new RecruitmentV2DocumentStorage())->remove($stored); }
            log_message('error', 'Recruitment V2 manual candidate create failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to add the candidate.', 500);
        }
    }

    public function action($action = '')
    {
        return $this->hrmsJsonError('The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.', 410);
        if ($e = $this->guard('applications.manage')) { return $e; }
        $data = $this->input();
        $id = $this->id($data, 'application_id');
        $reason = trim((string)($data['reason'] ?? ''));
        try {
            $application = $this->model->applicationAction($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), (string)$action, $reason);
            if (in_array((string)$action, array('shortlist','reject'), true)) {
                $this->sendMilestone((string)$action, $application);
            }
            return $this->hrmsJsonSuccess($application, 'Candidate workflow updated.');
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment V2 candidate action failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to update the candidate workflow.', 500);
        }
    }

    public function resume($applicationId = 0)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) { return $login; }
        if (!RecruitmentPermissionResolver::can($this->getHrmsPermissions(), 'applications.view')) {
            return $this->hrmsJsonError('You do not have permission to access candidate resumes.', 403);
        }
        $applicationId = max(0, (int)$applicationId);
        try {
            $application = $this->model->applicationDetail($this->getHrmsBrandId(), $applicationId);
            if (empty($application) || empty($application['resume_path'])) {
                return $this->hrmsJsonError('Resume was not found.', 404);
            }
            $file = (new RecruitmentV2DocumentStorage())->resolveResume($this->getHrmsBrandId(), (string)$application['resume_path']);
            $binary = @file_get_contents((string)$file['absolute_path']);
            if ($binary === false) { return $this->hrmsJsonError('Resume was not found.', 404); }
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string)($application['resume_original_name'] ?? 'resume.pdf'));
            $mime = trim((string)($application['resume_mime'] ?? 'application/octet-stream'));
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', $mime !== '' ? $mime : 'application/octet-stream')
                ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($binary);
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment V2 resume stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Resume was not found.', 404);
        }
    }

    // Interview / selection / offer actions are intentionally added in later V2 phases.
    public function move(){return $this->retired();}
    public function review(){return $this->retired();}
    public function scheduleInterview(){return $this->retired();}
    public function interviewAction($action=''){return $this->retired();}
    public function scorecard(){return $this->retired();}
    public function advanceDecision(){return $this->retired();}
    public function decision(){return $this->retired();}
    public function saveOffer(){return $this->retired();}
    public function offerAction($action=''){return $this->retired();}

    private function sendMilestone(string $action, array $application): void
    {
        try {
            $mail = new RecruitmentV2CommunicationService();
            if ($action === 'shortlist') {
                $result = $mail->shortlisted($application);
                $event = 'shortlisted';
                $subject = 'You have been shortlisted — ' . (string)($application['job_title'] ?? 'Position');
            } else {
                $result = $mail->rejected($application);
                $event = 'rejected';
                $subject = 'Update on your application — ' . (string)($application['job_title'] ?? 'Position');
            }
            $mail->record($this->getHrmsBrandId(), (int)($application['id'] ?? 0), $event, (string)($application['candidate_email'] ?? ''), $subject, $result);
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment V2 milestone email failed: ' . $e->getMessage());
        }
    }

    private function retired()
    {
        return $this->hrmsJsonError('This Recruitment V2 workflow action is not available in the current phase.', 410);
    }
}
