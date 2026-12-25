<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\PreOfferModel;
use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

/**
 * Recruitment Pre-Offer workflow.
 * Phase 1: HR prepares LOI + required-document checklist.
 * Phase 2: HR sends LOI + secure link; candidate uploads/submits requested documents.
 * Phase 3: HR verifies/rejects documents, requests corrections, and unlocks Offer preparation.
 */
class PreOfferWorkflowService extends RecruitmentBaseModel
{
    /** @var PreOfferModel */
    private $model;
    /** @var PreOfferDocumentStorage */
    private $storage;

    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
        $this->model = new PreOfferModel($this->db);
        $this->storage = new PreOfferDocumentStorage();
    }

    public function standardRequirements(): array
    {
        return array(
            'id_proof' => 'Other Identity Proof',
            'aadhaar' => 'Aadhaar Card',
            'resume' => 'Updated Resume / CV',
            'pan' => 'PAN Card',
            'address_proof' => 'Address Proof',
            'education_certificate' => 'Educational Certificate(s)',
            'experience_relieving' => 'Experience / Relieving Letter',
            'salary_proof' => 'Previous Salary Proof',
            'photograph' => 'Passport-size Photograph',
            'bank_proof' => 'Bank Proof / Cancelled Cheque',
            'other' => 'Other Supporting Document',
        );
    }

    public function detail($brandId, int $applicationId): array
    {
        $this->requireSchema();
        $application = $this->requireApplication($brandId, $applicationId);
        $case = $this->model->getCaseByApplication($brandId, $applicationId);
        $requirements = !empty($case) ? $this->model->requirements($brandId, (int)$case['id']) : array();
        return $this->formatDetail($application, $case, $requirements);
    }

    /** @param object|null $uploadedFile CodeIgniter UploadedFile */
    public function savePreparation($brandId, int $applicationId, int $actorUserId, array $payload, $uploadedFile = null): array
    {
        $this->requireSchema();
        $application = $this->requireSelectedApplication($brandId, $applicationId);
        $case = $this->model->ensureCase($application, $actorUserId);
        if (in_array((string)($case['status'] ?? ''), array('sent','candidate_submitted','correction_requested','verified'), true)) {
            throw new \InvalidArgumentException('This pre-offer request has already been sent. The sent LOI and document checklist are frozen for candidate access.');
        }

        $deadline = trim((string)($payload['submission_deadline'] ?? ''));
        if ($deadline !== '') {
            $deadlineTs = strtotime($deadline . ' 23:59:59');
            if ($deadlineTs === false) { throw new \InvalidArgumentException('Choose a valid document submission deadline.'); }
            if ($deadlineTs < strtotime(date('Y-m-d') . ' 00:00:00')) {
                throw new \InvalidArgumentException('Document submission deadline cannot be in the past.');
            }
        }

        $instructions = trim((string)($payload['instructions'] ?? ''));
        if (strlen($instructions) > 2000) {
            throw new \InvalidArgumentException('Instructions must be 2000 characters or less.');
        }

        $requirements = $this->normalizeRequirements($payload);
        if (empty($requirements)) {
            throw new \InvalidArgumentException('Choose at least one required candidate document.');
        }

        $this->db->begin_transaction();
        try {
            $this->model->updatePreparation(
                $brandId,
                (int)$case['id'],
                $deadline !== '' ? $deadline : null,
                $instructions !== '' ? $instructions : null
            );
            $this->model->replaceRequirements($brandId, (int)$case['id'], $requirements);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        if ($uploadedFile && is_object($uploadedFile)) {
            $stored = $this->storage->storeLoi($uploadedFile, $brandId, $applicationId, (int)$case['id']);
            if (empty($stored['success'])) {
                throw new \InvalidArgumentException((string)($stored['message'] ?? 'Unable to store the LOI PDF.'));
            }
            $this->model->setLoi($brandId, (int)$case['id'], $stored, $actorUserId);
        }

        $detail = $this->detail($brandId, $applicationId);
        $prepared = !empty($detail['summary']['prepared']);
        $this->model->setStatus($brandId, (int)$case['id'], $prepared ? 'prepared' : 'draft');

        $this->createTimeline(
            $brandId,
            'application',
            $applicationId,
            'pre_offer.preparation_saved',
            'Pre-offer preparation saved',
            $prepared
                ? 'LOI, deadline and required document checklist are prepared for the selected candidate.'
                : 'Pre-offer preparation was saved as a draft.',
            $actorUserId
        );

        return $this->detail($brandId, $applicationId);
    }

    public function sendLoiDocumentRequest($brandId, int $applicationId, int $actorUserId, bool $resend = false): array
    {
        $this->requirePhase2Schema();
        $application = $resend ? $this->requireApplication($brandId, $applicationId) : $this->requireSelectedApplication($brandId, $applicationId);
        if ($resend && !in_array((string)($application['application_status'] ?? ''), array('selected','offered','offer_accepted'), true)) {
            throw new \InvalidArgumentException('The LOI can be resent while the candidate is selected, offered, or has accepted the offer.');
        }
        $case = $this->model->getCaseByApplication($brandId, $applicationId);
        if (empty($case)) { throw new \InvalidArgumentException('Prepare the pre-offer request before sending it.'); }
        $requirements = $this->model->requirements($brandId, (int)$case['id']);
        $detail = $this->formatDetail($application, $case, $requirements);
        if (empty($detail['summary']['prepared'])) {
            throw new \InvalidArgumentException('Upload the LOI, choose required documents, and set the deadline before sending.');
        }
        if ($resend && empty($detail['summary']['sent'])) {
            throw new \InvalidArgumentException('Send the LOI before resending it.');
        }
        $email = strtolower(trim((string)($application['candidate_email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Candidate email is missing or invalid.');
        }

        try {
            $rawToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        } catch (\Throwable $e) {
            throw new \RuntimeException('Unable to create a secure candidate upload link.');
        }
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = $this->tokenExpiry((string)($case['submission_deadline'] ?? ''));
        $publicUrl = site_url('hrms/public/recruitment/pre-offer/' . rawurlencode($rawToken));
        $outbox = new RecruitmentCommunicationOutboxService($this->db);

        $this->db->begin_transaction();
        try {
            $this->model->revokeActiveTokens($brandId, (int)$case['id']);
            $tokenId = $this->model->createToken($brandId, (int)$case['id'], $application, $case, $tokenHash, $expiresAt, $actorUserId);
            if ($tokenId <= 0) { throw new \RuntimeException('Unable to create the candidate upload link.'); }
            $queue = $outbox->enqueuePreOfferLoiRequest($brandId, $application, $case, $requirements, $publicUrl, $actorUserId);
            $outboxIds = array_values(array_filter(array_map('intval', (array)($queue['outbox_ids'] ?? array()))));
            if (empty($outboxIds)) { throw new \RuntimeException('Unable to queue the LOI email.'); }
            $this->model->setTokenOutboxId($tokenId, $outboxIds[0]);
            $this->model->markSent($brandId, (int)$case['id'], $actorUserId);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        $delivery = array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'results'=>array());
        $processNowIds = array_values(array_filter(array_map('intval', (array)($queue['process_now_ids'] ?? array()))));
        if (!empty($processNowIds)) {
            try { $delivery = $outbox->processOutboxIds($processNowIds); }
            catch (\Throwable $e) { log_message('error', 'Immediate LOI email delivery failed: ' . $e->getMessage()); }
        }

        $this->createTimeline(
            $brandId,
            'application',
            $applicationId,
            $resend ? 'pre_offer.loi_resent' : 'pre_offer.loi_sent',
            $resend ? 'LOI and document request resent' : 'LOI and document request sent',
            $resend
                ? 'The HR-prepared LOI and a new secure document-upload link were sent again.'
                : 'The candidate was sent the HR-prepared LOI and a secure document-upload link.',
            $actorUserId
        );

        $result = $this->detail($brandId, $applicationId);
        $result['communication'] = array('queue'=>$queue,'delivery'=>$delivery);
        return $result;
    }

    public function reviewDocument($brandId, int $applicationId, int $documentId, int $actorUserId, array $payload): array
    {
        $this->requirePhase3Schema();
        $application = $this->requireApplication($brandId, $applicationId);
        $case = $this->model->getCaseByApplication($brandId, $applicationId);
        if (empty($case)) { throw new \InvalidArgumentException('Pre-offer verification was not found.'); }
        if ((string)($case['status'] ?? '') !== 'candidate_submitted') {
            throw new \InvalidArgumentException('Wait until the candidate submits the document set before reviewing it.');
        }
        $status = strtolower(trim((string)($payload['status'] ?? '')));
        $note = trim((string)($payload['note'] ?? $payload['review_note'] ?? ''));
        $row = $this->model->reviewDocument($brandId, (int)$case['id'], $documentId, $status, $note, $actorUserId);
        $this->createTimeline(
            $brandId,
            'application',
            $applicationId,
            'pre_offer.document_' . $status,
            'Pre-offer document ' . str_replace('_',' ', $status),
            (string)($row['document_label'] ?? 'Document') . ($note !== '' ? ': ' . $note : ''),
            $actorUserId
        );
        if ($this->model->requirementsReady($brandId, (int)$case['id'])) {
            $this->model->setCaseStatus($brandId, (int)$case['id'], 'verified', $actorUserId);
            $this->createTimeline(
                $brandId,
                'application',
                $applicationId,
                'pre_offer.verified',
                'Pre-offer verification complete',
                'All required candidate documents are verified. Formal Offer preparation is now unlocked.',
                $actorUserId
            );
        }
        return $this->detail($brandId, $applicationId);
    }

    public function requestCorrection($brandId, int $applicationId, int $actorUserId, array $payload = array()): array
    {
        $this->requirePhase3Schema();
        $application = $this->requireApplication($brandId, $applicationId);
        $case = $this->model->getCaseByApplication($brandId, $applicationId);
        if (empty($case)) { throw new \InvalidArgumentException('Pre-offer verification was not found.'); }
        $requirements = $this->model->requirements($brandId, (int)$case['id']);
        $needs = array_values(array_filter($requirements, function ($row) {
            return in_array((string)($row['status'] ?? ''), array('rejected','missing'), true);
        }));
        if (empty($needs)) { throw new \InvalidArgumentException('Reject at least one document before requesting a correction.'); }
        $email = strtolower(trim((string)($application['candidate_email'] ?? '')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { throw new \InvalidArgumentException('Candidate email is missing or invalid.'); }

        try { $rawToken = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '='); }
        catch (\Throwable $e) { throw new \RuntimeException('Unable to create a secure correction link.'); }
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = $this->tokenExpiry((string)($case['submission_deadline'] ?? ''));
        $publicUrl = site_url('hrms/public/recruitment/pre-offer/' . rawurlencode($rawToken));
        $outbox = new RecruitmentCommunicationOutboxService($this->db);
        $queue = array();

        $this->db->begin_transaction();
        try {
            $this->model->revokeActiveTokens($brandId, (int)$case['id']);
            $tokenId = $this->model->createToken($brandId, (int)$case['id'], $application, $case, $tokenHash, $expiresAt, $actorUserId);
            if ($tokenId <= 0) { throw new \RuntimeException('Unable to create the correction upload link.'); }
            $queue = $outbox->enqueuePreOfferCorrectionRequest(
                $brandId,
                $application,
                $case,
                $needs,
                $publicUrl,
                trim((string)($payload['note'] ?? '')),
                $actorUserId
            );
            $outboxIds = array_values(array_filter(array_map('intval', (array)($queue['outbox_ids'] ?? array()))));
            if (empty($outboxIds)) { throw new \RuntimeException('Unable to queue the correction email.'); }
            $this->model->setTokenOutboxId($tokenId, $outboxIds[0]);
            $this->model->setCaseStatus($brandId, (int)$case['id'], 'correction_requested', 0);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollback();
            throw $e;
        }

        $delivery = array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'results'=>array());
        $processNowIds = array_values(array_filter(array_map('intval', (array)($queue['process_now_ids'] ?? array()))));
        if (!empty($processNowIds)) {
            try { $delivery = $outbox->processOutboxIds($processNowIds); }
            catch (\Throwable $e) { log_message('error', 'Immediate correction email delivery failed: ' . $e->getMessage()); }
        }
        $this->createTimeline(
            $brandId,
            'application',
            $applicationId,
            'pre_offer.correction_requested',
            'Document correction requested',
            count($needs) . ' document(s) require candidate correction.',
            $actorUserId
        );
        $result = $this->detail($brandId, $applicationId);
        $result['communication'] = array('queue'=>$queue,'delivery'=>$delivery);
        return $result;
    }

    /**
     * A new formal offer is permitted only after an LOI was queued, the candidate
     * submitted the requested documents, and HR verified every required item.
     * This is the authoritative server-side gate, not merely a disabled button.
     */
    public function assertOfferReady($brandId, int $applicationId): void
    {
        $this->requirePhase3Schema();
        $case = $this->model->getCaseByApplication($brandId, $applicationId);
        if (empty($case)) {
            throw new \InvalidArgumentException('Send the LOI and required document request before preparing the formal Offer.');
        }
        if (trim((string)($case['loi_storage_path'] ?? '')) === '' || empty($case['loi_sent_at'])) {
            throw new \InvalidArgumentException('Upload and send the LOI to the candidate before preparing the formal Offer.');
        }
        if ((string)($case['status'] ?? '') !== 'verified'
            || !$this->model->requirementsReady($brandId, (int)$case['id'])) {
            throw new \InvalidArgumentException('Wait for candidate document submission and verify all required documents before preparing the formal Offer.');
        }
    }

    public function loiFile($brandId, int $caseId): array
    {
        $this->requireSchema();
        $case = $this->model->getCaseById($brandId, $caseId);
        if (empty($case) || trim((string)($case['loi_storage_path'] ?? '')) === '') {
            throw new \InvalidArgumentException('LOI file was not found.');
        }
        $absolute = $this->storage->resolve((string)$case['loi_storage_path']);
        if ($absolute === '' || !is_file($absolute)) {
            throw new \InvalidArgumentException('LOI file was not found.');
        }
        return array(
            'absolute_path'=>$absolute,
            'name'=>(string)($case['loi_original_name'] ?? 'Letter-of-Intent.pdf'),
            'mime'=>'application/pdf',
        );
    }

    public function publicAccessFromToken(string $rawToken): array
    {
        $this->requirePhase2Schema();
        $token = $this->model->resolveToken($rawToken, true);
        if (empty($token)) { throw new \InvalidArgumentException('This document-upload link is invalid or expired.'); }
        return $this->publicDetailFromTokenRow($token);
    }

    public function publicAccessFromTokenId(int $tokenId, bool $touch = false): array
    {
        $this->requirePhase2Schema();
        $token = $this->model->tokenById($tokenId, $touch);
        if (empty($token)) { throw new \InvalidArgumentException('This document-upload session is invalid or expired.'); }
        return $this->publicDetailFromTokenRow($token);
    }

    /** @param object $uploadedFile CodeIgniter UploadedFile */
    public function uploadCandidateDocument(int $tokenId, int $documentId, $uploadedFile): array
    {
        $detail = $this->publicAccessFromTokenId($tokenId, true);
        $token = $detail['token'];
        $caseId = (int)$token['pre_offer_case_id'];
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($token['brand_id'] ?? '');
        $caseStatus = (string)($token['case_status'] ?? '');
        if (!in_array($caseStatus, array('sent','correction_requested'), true)) {
            throw new \InvalidArgumentException($caseStatus === 'verified' ? 'HR has completed verification. No further uploads are required.' : 'Your documents are already with HR for review. Wait for HR feedback before replacing files.');
        }
        $document = $this->model->getRequirementById($brandId, $caseId, $documentId);
        if (empty($document)) { throw new \InvalidArgumentException('This requested document was not found.'); }
        if (in_array((string)($document['status'] ?? ''), array('verified','not_applicable'), true)) {
            throw new \InvalidArgumentException('This document has already been finalized by HR.');
        }
        if ($caseStatus === 'correction_requested' && (string)($document['status'] ?? '') !== 'rejected' && trim((string)($document['candidate_storage_path'] ?? '')) !== '') {
            throw new \InvalidArgumentException('Only rejected or missing documents can be replaced during correction.');
        }
        $stored = $this->storage->storeCandidateDocument(
            $uploadedFile,
            $brandId,
            (int)$token['application_id'],
            $caseId,
            $documentId,
            (string)($document['document_key'] ?? 'document')
        );
        if (empty($stored['success'])) {
            throw new \InvalidArgumentException((string)($stored['message'] ?? 'Unable to upload this document.'));
        }
        $this->model->markCandidateDocumentUploaded($brandId, $caseId, $documentId, $stored);
        $this->createTimeline(
            $brandId,
            'application',
            (int)$token['application_id'],
            'pre_offer.document_uploaded',
            'Candidate document uploaded',
            'Candidate uploaded ' . (string)($document['document_label'] ?? 'a requested document') . '.',
            0
        );
        return $this->publicAccessFromTokenId($tokenId, false);
    }

    public function submitCandidateDocuments(int $tokenId): array
    {
        $detail = $this->publicAccessFromTokenId($tokenId, true);
        $token = $detail['token'];
        $caseStatus = (string)($token['case_status'] ?? '');
        if (!in_array($caseStatus, array('sent','correction_requested'), true)) {
            throw new \InvalidArgumentException($caseStatus === 'verified' ? 'HR has already completed verification.' : 'Your document set is already submitted for HR review.');
        }
        $missing = array();
        foreach ((array)$detail['requirements'] as $row) {
            if (!empty($row['is_required']) && trim((string)($row['candidate_storage_path'] ?? '')) === '') {
                $missing[] = (string)($row['document_label'] ?? 'Required document');
            }
        }
        if (!empty($missing)) {
            throw new \InvalidArgumentException('Upload all required documents before submitting: ' . implode(', ', $missing));
        }
        $this->model->markCandidateSubmitted(\App\Services\HRMS\FactorOrganizationKey::id($token['brand_id'] ?? ''), (int)$token['pre_offer_case_id']);
        $this->createTimeline(
            \App\Services\HRMS\FactorOrganizationKey::id($token['brand_id'] ?? ''),
            'application',
            (int)$token['application_id'],
            'pre_offer.documents_submitted',
            'Candidate documents submitted',
            'The candidate submitted all requested pre-offer documents for HR review.',
            0
        );
        return $this->publicAccessFromTokenId($tokenId, false);
    }

    public function publicLoiFile(int $tokenId): array
    {
        $detail = $this->publicAccessFromTokenId($tokenId, true);
        $token = $detail['token'];
        $absolute = $this->storage->resolve((string)($token['loi_storage_path'] ?? ''));
        if ($absolute === '' || !is_file($absolute)) { throw new \InvalidArgumentException('LOI file was not found.'); }
        return array(
            'absolute_path'=>$absolute,
            'name'=>(string)($token['loi_original_name'] ?? 'Letter-of-Intent.pdf'),
            'mime'=>'application/pdf',
        );
    }

    public function candidateDocumentFile($brandId, int $documentId): array
    {
        $this->requirePhase2Schema();
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $documentId <= 0) { throw new \InvalidArgumentException('Candidate document was not found.'); }
        $row = $this->fetchOne(
            "SELECT d.*,c.application_id FROM hrms_recruitment_pre_offer_documents d
             INNER JOIN hrms_recruitment_pre_offer_cases c ON c.id=d.pre_offer_case_id AND c.brand_id=d.brand_id
             WHERE d.brand_id=? AND d.id=? LIMIT 1",
            array($brandId,$documentId)
        );
        if (empty($row) || trim((string)($row['candidate_storage_path'] ?? '')) === '') {
            throw new \InvalidArgumentException('Candidate document was not found.');
        }
        $absolute = $this->storage->resolveCandidateDocument(
            (string)$row['candidate_storage_path'],
            $brandId,
            (int)($row['application_id'] ?? 0),
            (int)($row['pre_offer_case_id'] ?? 0),
            $documentId
        );
        if ($absolute === '' || !is_file($absolute)) { throw new \InvalidArgumentException('Candidate document was not found.'); }
        return array(
            'row'=>$row,
            'absolute_path'=>$absolute,
            'name'=>(string)($row['candidate_original_name'] ?? 'candidate-document'),
            'mime'=>(string)($row['candidate_mime_type'] ?? 'application/octet-stream'),
        );
    }

    private function publicDetailFromTokenRow(array $token): array
    {
        $requirements = $this->model->requirements(\App\Services\HRMS\FactorOrganizationKey::id($token['brand_id'] ?? ''), (int)$token['pre_offer_case_id']);
        $uploaded = 0; $submitted = 0; $verified = 0; $rejected = 0; $required = 0; $satisfied = 0;
        foreach ($requirements as $row) {
            if (!empty($row['is_required'])) { $required++; }
            $hasFile = trim((string)($row['candidate_storage_path'] ?? '')) !== '';
            if ($hasFile) { $uploaded++; }
            if (!empty($row['is_required']) && ($hasFile || in_array((string)($row['status'] ?? ''), array('verified','not_applicable'), true))) { $satisfied++; }
            if ((string)($row['status'] ?? '') === 'submitted') { $submitted++; }
            if (in_array((string)($row['status'] ?? ''), array('verified','not_applicable'), true)) { $verified++; }
            if ((string)($row['status'] ?? '') === 'rejected') { $rejected++; }
        }
        $caseStatus = (string)($token['case_status'] ?? '');
        return array(
            'token'=>$token,
            'requirements'=>$requirements,
            'summary'=>array(
                'required'=>$required,
                'uploaded'=>$uploaded,
                'submitted'=>$submitted,
                'verified'=>$verified,
                'rejected'=>$rejected,
                'all_uploaded'=>$required > 0 && $satisfied >= $required,
                'candidate_submitted'=>!empty($token['candidate_submitted_at']) || in_array($caseStatus,array('candidate_submitted','verified'),true),
                'correction_requested'=>$caseStatus === 'correction_requested',
                'offer_ready'=>$caseStatus === 'verified',
            ),
            'phase'=>3,
        );
    }

    private function normalizeRequirements(array $payload): array
    {
        $raw = $payload['requirements'] ?? $payload['requirement_keys'] ?? array();
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : preg_split('/\s*,\s*/', trim($raw), -1, PREG_SPLIT_NO_EMPTY);
        }
        if (!is_array($raw)) { $raw = array(); }

        $catalog = $this->standardRequirements();
        $otherLabel = trim((string)($payload['other_document_label'] ?? ''));
        $result = array();

        foreach ($raw as $item) {
            $key = is_array($item)
                ? strtolower(trim((string)($item['key'] ?? $item['document_key'] ?? '')))
                : strtolower(trim((string)$item));
            if ($key === '' || !isset($catalog[$key])) { continue; }

            $label = $catalog[$key];
            if ($key === 'other' && $otherLabel !== '') {
                $label = $otherLabel;
            } elseif (is_array($item) && trim((string)($item['label'] ?? '')) !== '') {
                $label = trim((string)$item['label']);
            }
            if (strlen($label) > 180) {
                throw new \InvalidArgumentException('Document labels must be 180 characters or less.');
            }
            $result[$key] = array('key'=>$key, 'label'=>$label, 'is_required'=>1);
        }

        return array_values($result);
    }

    private function requireApplication($brandId, int $applicationId): array
    {
        $row = $this->model->applicationContext($brandId, $applicationId);
        if (empty($row)) { throw new \InvalidArgumentException('Candidate application was not found.'); }
        return $row;
    }

    private function requireSelectedApplication($brandId, int $applicationId): array
    {
        $row = $this->requireApplication($brandId, $applicationId);
        if ((string)($row['application_status'] ?? '') !== 'selected') {
            throw new \InvalidArgumentException('Pre-offer preparation starts only after the candidate is selected.');
        }
        return $row;
    }

    private function formatDetail(array $application, array $case, array $requirements): array
    {
        $hasLoi = !empty($case) && trim((string)($case['loi_storage_path'] ?? '')) !== '';
        $hasDeadline = !empty($case) && trim((string)($case['submission_deadline'] ?? '')) !== '';
        $prepared = $hasLoi && $hasDeadline && count($requirements) > 0;
        $uploaded = 0; $submitted = 0; $verified = 0; $rejected = 0; $required = 0;
        foreach ($requirements as $row) {
            if (!empty($row['is_required'])) { $required++; }
            if (trim((string)($row['candidate_storage_path'] ?? '')) !== '') { $uploaded++; }
            if ((string)($row['status'] ?? '') === 'submitted') { $submitted++; }
            if (in_array((string)($row['status'] ?? ''), array('verified','not_applicable'), true)) { $verified++; }
            if ((string)($row['status'] ?? '') === 'rejected') { $rejected++; }
        }
        $status = (string)($case['status'] ?? 'draft');
        $sent = in_array($status,array('sent','candidate_submitted','correction_requested','verified'),true) || !empty($case['loi_sent_at']);
        $offerReady = !empty($case) && $this->model->phase3SchemaReady() && $this->model->offerReady(\App\Services\HRMS\FactorOrganizationKey::id($application['brand_id'] ?? ''), (int)$application['application_id']);
        return array(
            'application'=>$application,
            'case'=>$case,
            'requirements'=>$requirements,
            'catalog'=>$this->standardRequirements(),
            'summary'=>array(
                'required'=>$required,
                'uploaded'=>$uploaded,
                'submitted'=>$submitted,
                'verified'=>$verified,
                'rejected'=>$rejected,
                'loi_uploaded'=>$hasLoi,
                'deadline_set'=>$hasDeadline,
                'prepared'=>$prepared,
                'sent'=>$sent,
                'candidate_submitted'=>in_array($status,array('candidate_submitted','verified'),true) || !empty($case['candidate_submitted_at']),
                'correction_requested'=>$status === 'correction_requested',
                'allow_edit'=>!$sent,
                'can_send'=>$prepared && !$sent,
                'can_review'=>$status === 'candidate_submitted',
                'can_request_correction'=>$status === 'candidate_submitted' && $rejected > 0,
                'offer_ready'=>$offerReady,
                'offer_locked'=>!$offerReady,
            ),
            'phase'=>3,
        );
    }

    private function tokenExpiry(string $deadline): string
    {
        $now = time();
        $candidate = $deadline !== '' && strtotime($deadline . ' 23:59:59') !== false
            ? strtotime($deadline . ' 23:59:59 +14 days')
            : strtotime('+30 days', $now);
        $min = strtotime('+7 days', $now);
        $max = strtotime('+90 days', $now);
        $candidate = max($min, min($max, (int)$candidate));
        return date('Y-m-d H:i:s', $candidate);
    }

    private function requireSchema(): void
    {
        if (!$this->model->schemaReady()) {
            throw new \RuntimeException('Pre-offer Phase 1 database migration is not installed.');
        }
    }

    private function requirePhase2Schema(): void
    {
        if (!$this->model->phase2SchemaReady()) {
            throw new \RuntimeException('Pre-offer Phase 2 database migration is not installed.');
        }
    }

    private function requirePhase3Schema(): void
    {
        if (!$this->model->phase3SchemaReady()) {
            throw new \RuntimeException('Pre-offer Phase 3 database migration is not installed.');
        }
    }
}
