<?php

namespace Api\V1\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\InterviewModel;
use App\Services\HRMS\Recruitment\InterviewWorkflowService;

/**
 * Employee self-service for interviewers ("My Interviews").
 * Access is decided by being assigned to the interview panel, not by a Recruitment role.
 * An interviewer only ever sees interviews they are assigned to, and never contact or pay details of the candidate.
 * PHP 7.4 compatible.
 */
class MyInterviewsApiController extends RecruitmentBaseApiController
{
    /** @var InterviewModel */
    private $interviews;

    public function __construct()
    {
        parent::__construct();
        $this->interviews = new InterviewModel();
    }

    public function index()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        return $this->safeJson(function () {
            $rows = $this->interviews->listForPanelist($this->getHrmsBrandId(), $this->getHrmsUserId());
            return array('rows' => $rows);
        }, 'My interviews loaded.');
    }

    public function detail()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $id = (int) ($this->request->getGet('id') ?? 0);
        $row = $this->interviews->detailForPanelist($this->getHrmsBrandId(), $id, $this->getHrmsUserId());
        if (empty($row)) {
            return $this->hrmsJsonError('You are not assigned to this interview.', 403);
        }
        return $this->hrmsJsonSuccess(array('row' => $row), 'Interview loaded.');
    }

    public function scorecard()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $payload = $this->inputData();
        $id = $this->payloadId($payload, array('interview_id', 'id'));
        if (!$this->interviews->isPanelist($this->getHrmsBrandId(), $id, $this->getHrmsUserId())) {
            return $this->hrmsJsonError('Only an assigned interviewer can submit a scorecard.', 403);
        }
        return $this->safeJson(function () use ($id, $payload) {
            (new InterviewWorkflowService())->submitScorecard($this->getHrmsBrandId(), $id, $this->getHrmsUserId(), $payload);
            return array('row' => $this->interviews->detailForPanelist($this->getHrmsBrandId(), $id, $this->getHrmsUserId()));
        }, 'Feedback submitted.');
    }

    public function resume()
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) {
            return $loginError;
        }
        $id = (int) ($this->request->getGet('id') ?? 0);
        $file = $this->interviews->resumeForPanelist($this->getHrmsBrandId(), $id, $this->getHrmsUserId());
        if (empty($file)) {
            return $this->hrmsJsonError('Resume was not found for this interview.', 404);
        }
        try {
            $storage = new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $absolute = $storage->resolvePublicFormFile((string) ($file['file_path'] ?? ''), $this->getHrmsBrandId());
            if ($absolute === '' || !is_file($absolute)) {
                return $this->hrmsJsonError('Resume was not found.', 404);
            }
            $binary = $storage->readAuthorizedBytes($absolute);
            if ($binary === '') {
                return $this->hrmsJsonError('Resume was not found.', 404);
            }
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename((string) ($file['file_name'] ?? 'resume')));
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', (string) ($file['mime_type'] ?? 'application/octet-stream'))
                ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($binary);
        } catch (\Throwable $e) {
            log_message('error', 'Interviewer resume stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Resume was not found.', 404);
        }
    }
}
