<?php

namespace Api\V1\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\ApplicationModel;
use App\Models\HRMS\Recruitment\PreOfferModel;
use App\Services\HRMS\Recruitment\PreOfferWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\RecruitmentScopeResolver;

/** Recruitment Pre-Offer HR API: preparation, send, and secure HR document access. */
class PreOfferApiController extends RecruitmentBaseApiController
{
    /** @var ApplicationModel */
    private $applications;
    /** @var PreOfferModel */
    private $preOffers;

    public function __construct()
    {
        parent::__construct();
        $this->applications = new ApplicationModel();
        $this->preOffers = new PreOfferModel();
    }

    public function detail()
    {
        $guard = $this->guardAny(array('offers.view','offers.manage','decisions.manage'));
        if ($guard) { return $guard; }

        $applicationId = (int)($this->request->getGet('application_id') ?? 0);
        if (!$this->canAccessApplication($applicationId)) {
            return $this->hrmsJsonError('Candidate application was not found.', 404);
        }

        return $this->preOfferJson(function () use ($applicationId) {
            return (new PreOfferWorkflowService())->detail($this->getHrmsBrandId(), $applicationId);
        }, 'Pre-offer preparation loaded.');
    }

    public function save()
    {
        $guard = $this->guardIntent('offers.manage');
        if ($guard) { return $guard; }

        $applicationId = (int)($this->request->getPost('application_id') ?? 0);
        if ($applicationId <= 0) {
            $json = $this->request->getJSON(true);
            $applicationId = is_array($json) ? (int)($json['application_id'] ?? 0) : 0;
        }
        if (!$this->canAccessApplication($applicationId)) {
            return $this->hrmsJsonError('Candidate application was not found.', 404);
        }

        $payload = $this->request->getPost();
        if (!is_array($payload) || empty($payload)) {
            $payload = $this->inputData();
        }
        $file = $this->request->getFile('loi_file');
        if ($file && method_exists($file, 'getError') && (int)$file->getError() === UPLOAD_ERR_NO_FILE) {
            $file = null;
        }

        return $this->preOfferJson(function () use ($applicationId, $payload, $file) {
            return (new PreOfferWorkflowService())->savePreparation(
                $this->getHrmsBrandId(),
                $applicationId,
                $this->getHrmsUserId(),
                $payload,
                $file
            );
        }, 'Pre-offer preparation saved.');
    }

    public function send()
    {
        $guard = $this->guardIntent('offers.manage');
        if ($guard) { return $guard; }
        $payload = $this->inputData();
        $applicationId = (int)($payload['application_id'] ?? $this->request->getPost('application_id') ?? 0);
        if (!$this->canAccessApplication($applicationId)) {
            return $this->hrmsJsonError('Candidate application was not found.', 404);
        }
        return $this->preOfferJson(function () use ($applicationId) {
            return (new PreOfferWorkflowService())->sendLoiDocumentRequest(
                $this->getHrmsBrandId(),
                $applicationId,
                $this->getHrmsUserId()
            );
        }, 'LOI and secure document request queued for delivery.');
    }

    public function resend()
    {
        $guard = $this->guardIntent('offers.manage');
        if ($guard) { return $guard; }
        $payload = $this->inputData();
        $applicationId = (int)($payload['application_id'] ?? $this->request->getPost('application_id') ?? 0);
        if (!$this->canAccessApplication($applicationId)) {
            return $this->hrmsJsonError('Candidate application was not found.', 404);
        }
        return $this->preOfferJson(function () use ($applicationId) {
            return (new PreOfferWorkflowService())->sendLoiDocumentRequest(
                $this->getHrmsBrandId(),
                $applicationId,
                $this->getHrmsUserId(),
                true
            );
        }, 'LOI and document request resent.');
    }

    public function reviewDocument()
    {
        $guard = $this->guardIntent('offers.manage');
        if ($guard) { return $guard; }
        $payload = $this->inputData();
        $applicationId = (int)($payload['application_id'] ?? 0);
        $documentId = (int)($payload['document_id'] ?? 0);
        if (!$this->canAccessApplication($applicationId)) {
            return $this->hrmsJsonError('Candidate application was not found.', 404);
        }
        return $this->preOfferJson(function () use ($applicationId, $documentId, $payload) {
            return (new PreOfferWorkflowService())->reviewDocument(
                $this->getHrmsBrandId(),
                $applicationId,
                $documentId,
                $this->getHrmsUserId(),
                $payload
            );
        }, 'Candidate document review updated.');
    }

    public function requestCorrection()
    {
        $guard = $this->guardIntent('offers.manage');
        if ($guard) { return $guard; }
        $payload = $this->inputData();
        $applicationId = (int)($payload['application_id'] ?? 0);
        if (!$this->canAccessApplication($applicationId)) {
            return $this->hrmsJsonError('Candidate application was not found.', 404);
        }
        return $this->preOfferJson(function () use ($applicationId, $payload) {
            return (new PreOfferWorkflowService())->requestCorrection(
                $this->getHrmsBrandId(),
                $applicationId,
                $this->getHrmsUserId(),
                $payload
            );
        }, 'Document correction request queued for delivery.');
    }

    public function loi($caseId = 0)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) { return $login; }
        $permissions = $this->getHrmsPermissions();
        if (!RecruitmentPermissionResolver::can($permissions, 'offers.view')
            && !RecruitmentPermissionResolver::can($permissions, 'offers.manage')
            && !RecruitmentPermissionResolver::can($permissions, 'decisions.manage')) {
            return $this->hrmsJsonError('You do not have permission to access this LOI.', 403);
        }

        $case = $this->preOffers->getCaseById($this->getHrmsBrandId(), (int)$caseId);
        if (empty($case) || !$this->canAccessApplication((int)($case['application_id'] ?? 0))) {
            return $this->hrmsJsonError('LOI was not found.', 404);
        }

        try {
            $file = (new PreOfferWorkflowService())->loiFile($this->getHrmsBrandId(), (int)$caseId);
            return $this->streamFile($file, true);
        } catch (\Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 404);
        }
    }

    public function candidateDocument($documentId = 0)
    {
        $guard = $this->guardAny(array('offers.view','offers.manage','decisions.manage'));
        if ($guard) { return $guard; }
        try {
            $file = (new PreOfferWorkflowService())->candidateDocumentFile($this->getHrmsBrandId(), (int)$documentId);
            $applicationId = (int)($file['row']['application_id'] ?? 0);
            if (!$this->canAccessApplication($applicationId)) {
                return $this->hrmsJsonError('Candidate document was not found.', 404);
            }
            return $this->streamFile($file, $this->inlineMime((string)($file['mime'] ?? '')));
        } catch (\Throwable $e) {
            return $this->hrmsJsonError($e->getMessage(), 404);
        }
    }

    private function streamFile(array $file, bool $inline = false)
    {
        $binary = @file_get_contents((string)($file['absolute_path'] ?? ''));
        if ($binary === false) { return $this->hrmsJsonError('File was not found.', 404); }
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string)($file['name'] ?? 'document'));
        $mime = trim((string)($file['mime'] ?? 'application/octet-stream')) ?: 'application/octet-stream';
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', ($inline ? 'inline' : 'attachment') . '; filename="' . $name . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody($binary);
    }

    private function inlineMime(string $mime): bool
    {
        return in_array(strtolower(trim($mime)), array('application/pdf','image/jpeg','image/png','image/webp'), true);
    }

    private function canAccessApplication(int $applicationId): bool
    {
        if ($applicationId <= 0) { return false; }
        return $this->applications->canAccessApplication(
            $this->getHrmsBrandId(),
            $applicationId,
            RecruitmentScopeResolver::selectionScopeMode($this->getHrmsPermissions()),
            $this->getHrmsUserId()
        );
    }

    private function preOfferJson(callable $callback, string $message)
    {
        try {
            $data = $callback();
            return $this->hrmsJsonSuccess(is_array($data) ? $data : array(), $message);
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            $text = (string)$e->getMessage();
            if (strpos($text, 'database migration is not installed') !== false) {
                return $this->hrmsJsonError($text, 409);
            }
            log_message('error', 'Recruitment Pre-Offer API failed: ' . $text);
            return $this->hrmsJsonError('Unable to complete the pre-offer action.', 500);
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment Pre-Offer API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete the pre-offer action.', 500);
        }
    }

    private function guardAny(array $intents)
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) { return $login; }
        foreach ($intents as $intent) {
            if (RecruitmentPermissionResolver::can($this->getHrmsPermissions(), $intent)) { return null; }
        }
        return $this->hrmsJsonError('You do not have permission to access pre-offer preparation.', 403);
    }
}
