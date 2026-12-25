<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\OfferModel;
use App\Models\HRMS\Recruitment\RecruitmentBaseModel;

/** Governed offer lifecycle and Recruitment -> authoritative Onboarding handoff. */
class OfferWorkflowService extends RecruitmentBaseModel
{
    /** @var OfferModel */
    private $offers;
    /** @var OfferTemplateRenderer */
    private $renderer;
    /** @var OfferDocumentService */
    private $documents;

    public function __construct()
    {
        parent::__construct();
        $this->offers = new OfferModel($this->db);
        $this->renderer = new OfferTemplateRenderer();
        $this->documents = new OfferDocumentService();
    }

    public function create($brandId, int $actorUserId, array $payload, bool $allowDirectOverride = false): array
    {
        $this->requireGovernedSchema();
        $applicationId = (int) ($payload['application_id'] ?? 0);
        if ($applicationId <= 0) {
            throw new OfferValidationException(array('application_id' => 'Select a candidate application.'));
        }
        try {
            (new PreOfferWorkflowService())->assertOfferReady($brandId, $applicationId);
        } catch (\InvalidArgumentException $e) {
            throw new OfferValidationException(array('application_id' => $e->getMessage()));
        }
        try {
            $this->beginTransaction();
            $this->offers->lockApplication($brandId, $applicationId);
            $application = $this->offers->application($brandId, $applicationId);
            if (empty($application)) { throw new OfferValidationException(array('application_id' => 'Select a valid same-company candidate application.')); }
            $validated = $this->validatedDraftPayload($brandId, $payload, $application, $allowDirectOverride);
            $payload = $validated['payload'];
            $override = (bool) $validated['direct_override'];
            if (!empty($this->offers->activeOfferForApplication($brandId, $applicationId))) {
                throw new OfferValidationException(array('application_id' => 'This application already has an active offer. Use its governed withdrawal or reissue flow.'));
            }
            $row = $this->offers->createDraft($brandId, $actorUserId, $application, $payload, $override);
            $description = 'A governed offer draft recorded the approved Branch, Department and Designation against shared headcount.';
            $this->createTimeline($brandId, 'application', $applicationId, 'offer.created', 'Offer draft created', $description, $actorUserId);
            if ($override) {
                $this->createTimeline($brandId, 'application', $applicationId, 'offer.direct_override', 'Direct-offer exception authorized', 'Previous selection state: ' . (string) ($application['decision_status'] ?? $application['application_status'] ?? 'unknown') . '. Reason: ' . trim((string) $payload['direct_hire_reason']), $actorUserId);
            }
            $this->commitTransaction();
            return $row;
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
    }

    public function update($brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $this->requireGovernedSchema();
        try {
            $this->beginTransaction();
            $this->offers->lockOffer($brandId, $offerId);
            $offer = $this->requireOffer($brandId, $offerId);
            $application = $this->offers->application($brandId, (int) $offer['application_id']);
            $merged = array_merge($offer, $payload, array('application_id' => (int) $offer['application_id']));
            if (!empty($offer['direct_hire_override'])) {
                $merged['direct_override'] = 1;
                $merged['direct_hire_reason'] = (string) ($offer['direct_hire_reason'] ?? '');
            }
            $validated = $this->validatedDraftPayload($brandId, $merged, $application, !empty($offer['direct_hire_override']), $offer);
            $row = $this->offers->updateDraft($brandId, $offerId, $validated['payload']);
            $materialChanged = !empty($row['_material_changed']);
            $changedFields = (array) ($row['_material_change_fields'] ?? array());
            $this->createTimeline(
                $brandId,
                'application',
                (int) $row['application_id'],
                $materialChanged ? 'offer.material_terms_changed' : 'offer.notes_updated',
                $materialChanged ? 'Offer material terms changed' : 'Offer internal notes updated',
                $materialChanged
                    ? 'The previously uploaded final Offer Letter was invalidated because material terms changed. Changed fields: ' . implode(', ', $changedFields) . '.'
                    : 'Non-material internal notes changed; approval and immutable versions were preserved.',
                $actorUserId
            );
            $this->commitTransaction();
            return $row;
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
    }

    public function previewDraft($brandId, int $actorUserId, array $payload, bool $allowDirectOverride = false): array
    {
        $this->requireGovernedSchema();
        $applicationId = (int) ($payload['application_id'] ?? 0);
        if ($applicationId <= 0) { throw new OfferValidationException(array('application_id' => 'Select a candidate application.')); }
        $application = $this->offers->application($brandId, $applicationId);
        if (empty($application)) { throw new OfferValidationException(array('application_id' => 'Select a valid same-company candidate application.')); }
        $offerId = (int) ($payload['offer_id'] ?? 0);
        $existing = $offerId > 0 ? $this->offers->getById($brandId, $offerId) : array();
        if ($offerId <= 0) {
            try { (new PreOfferWorkflowService())->assertOfferReady($brandId, $applicationId); }
            catch (\InvalidArgumentException $e) { throw new OfferValidationException(array('application_id' => $e->getMessage())); }
        }
        if ($offerId > 0 && (empty($existing) || (int) ($existing['application_id'] ?? 0) !== $applicationId)) {
            throw new OfferValidationException(array('application_id' => 'The offer and application do not match.'));
        }
        $merged = !empty($existing) ? array_merge($existing, $payload) : $payload;
        if (!empty($existing['direct_hire_override'])) {
            $merged['direct_override'] = 1;
            $merged['direct_hire_reason'] = (string) ($existing['direct_hire_reason'] ?? '');
            $allowDirectOverride = true;
        }
        $validated = $this->validatedDraftPayload($brandId, $merged, $application, $allowDirectOverride, $existing);
        $normalized = $validated['payload'];
        $active = $this->offers->activeOfferForApplication($brandId, $applicationId);
        if (!empty($active) && (int) ($active['id'] ?? 0) !== $offerId) {
            throw new OfferValidationException(array('application_id' => 'This application already has an active offer.'));
        }
        return array(
            'summary' => array(
                'candidate_name' => (string) ($application['candidate_name'] ?? ''),
                'job_title' => (string) ($application['job_title'] ?? ''),
                'offered_ctc' => (string) ($normalized['offered_ctc'] ?? ''),
                'currency_code' => (string) ($normalized['currency_code'] ?? ''),
                'joining_date' => (string) ($normalized['joining_date'] ?? ''),
                'expires_on' => (string) ($normalized['expires_on'] ?? ''),
                'reporting_manager_name' => (string) ($validated['manager']['display_name'] ?? ''),
                'direct_hire_override' => $validated['direct_override'] ? 1 : 0,
            ),
            'message' => 'Offer details are valid. Upload the final HR-prepared PDF after saving the draft.',
        );
    }

    public function detail($brandId, int $offerId): array
    {
        $detail = $this->offers->offerHistory($brandId, $offerId);
        if (empty($detail)) { throw new \InvalidArgumentException('Offer was not found.'); }
        return $detail;
    }

    public function resend($brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $offer = $this->requireOffer($brandId, $offerId);
        if ((string) ($offer['offer_status'] ?? '') !== 'sent') {
            throw new \InvalidArgumentException('Only a sent offer can be resent.');
        }
        if (trim((string) ($offer['offer_letter_path'] ?? '')) === '' || !$this->finalLetterIntegrityValid($offer)) {
            throw new \InvalidArgumentException('The immutable offer snapshot failed its integrity check.');
        }
        $outbox = new RecruitmentCommunicationOutboxService($this->db);
        $this->beginTransaction();
        try {
            $token = bin2hex(random_bytes(32));
            $expiresAt = $this->responseExpiry($offer);
            $this->offers->setResponseToken($brandId, $offerId, hash('sha256', $token), $expiresAt);
            $actionUrl = site_url('hrms/public/recruitment/offer/' . rawurlencode($token));
            $eventPayload = array_merge($offer, array(
                'offer_link' => $actionUrl,
                'offer_action' => $this->offerActionHtml($actionUrl),
                'offer_letter' => 'Your final Offer Letter PDF is attached to this email.',
                'attachments' => array(array(
                    'kind' => 'manual_offer_pdf',
                    'storage_path' => (string) ($offer['offer_letter_path'] ?? ''),
                    'name' => 'Offer-Letter-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($offer['candidate_name'] ?? 'Candidate')) . '.pdf',
                    'mime' => 'application/pdf',
                    'sha256' => (string) ($offer['offer_letter_pdf_hash'] ?? $offer['final_snapshot_hash'] ?? ''),
                    'version' => max(1, (int) ($offer['offer_version'] ?? 1)),
                )),
            ));
            $version = 'offer:' . (int) ($offer['offer_version'] ?? 1) . '|' . (string) ($offer['final_snapshot_hash'] ?? '') . '|resend:' . date('YmdHis');
            $communication = $outbox->enqueueEvent($brandId, 'offer_sent', 'offer', $offerId, $version, $eventPayload, $actorUserId);
            $this->createTimeline($brandId, 'application', (int) $offer['application_id'], 'offer.communication_resent', 'Offer letter resent', 'The final Offer Letter PDF and a new secure Accept/Decline link were sent again.', $actorUserId);
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
        $delivery = $this->dispatchAfterCommit($outbox, $communication);
        $row = $this->offers->getById($brandId, $offerId);
        $row['communication_summary'] = $communication;
        $row['communication_delivery'] = $delivery;
        return $row;
    }

    public function requestApproval($brandId, int $offerId, int $actorUserId): array
    {
        $this->requireGovernedSchema();
        $offer = $this->requireOffer($brandId, $offerId);
        if ((string) $offer['offer_status'] !== 'draft') { throw new \InvalidArgumentException('Only draft offers can be submitted for approval.'); }
        $this->assertMaterialTerms($brandId, $offer);
        $template = $this->templateForOffer($brandId, $offer);
        $this->renderer->assertKnownMergeFields((string) $template['template_html']);
        $readiness = $this->renderer->readiness((string) $template['template_html'], $offer);
        if (!$readiness['ready']) {
            throw new OfferValidationException(array('offer_template_id' => $this->mergeReadinessMessage($readiness)));
        }
        $row = $this->offers->setApproval($brandId, $offerId, 'pending', $actorUserId);
        $this->createTimeline($brandId, 'application', (int) $row['application_id'], 'offer.approval_requested', 'Offer approval requested', 'Offer terms and template submitted for approval.', $actorUserId);
        return $row;
    }

    public function approve($brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $this->requireGovernedSchema();
        $offer = $this->requireOffer($brandId, $offerId);
        if ((string) ($offer['approval_status'] ?? '') !== 'pending') { throw new \InvalidArgumentException('Offer is not awaiting approval.'); }
        $this->assertMaterialTerms($brandId, $offer);
        $template = $this->templateForOffer($brandId, $offer);
        $cleanTemplate = $this->renderer->sanitize((string) $template['template_html']);
        $snapshot = array(
            'template_id' => (int) ($template['id'] ?? 0),
            'template_name' => (string) ($template['template_name'] ?? 'Default offer template'),
            'template_type' => (string) ($template['template_type'] ?? 'general'),
            'template_version' => max(1, (int) ($template['version_no'] ?? 1)),
            'template_html' => $cleanTemplate,
            'terms' => $this->materialSnapshot($offer),
            'merge_values' => $this->renderer->mergeValues($offer),
            'approved_by_user_id' => $actorUserId,
            'approved_at' => $this->now(),
        );
        // Rendering at approval catches missing/invalid merge data before finalization.
        $offer['approved_by_name'] = (string) ($offer['approved_by_name'] ?? 'HR Team');
        $this->renderer->render($cleanTemplate, $offer);
        $this->beginTransaction();
        try{
        $row = $this->offers->setApproval($brandId, $offerId, 'approved', $actorUserId, trim((string) ($payload['reason'] ?? '')), $snapshot);
        $this->createTimeline($brandId, 'application', (int) $row['application_id'], 'offer.approved', 'Offer approved', 'Offer terms and reusable template version were snapshotted.', $actorUserId);
        $communication=$this->combineCommunicationSummaries(array());
        $this->commitTransaction();
        }catch(\Throwable $e){$this->rollbackTransaction();throw $e;}
        $row['communication_summary']=$communication;
        $row['communication_delivery']=array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0);
        return $row;
    }

    public function rejectApproval($brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $this->requireGovernedSchema();
        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') { throw new \InvalidArgumentException('Approval rejection reason is required.'); }
        $offer = $this->requireOffer($brandId, $offerId);
        if ((string) ($offer['approval_status'] ?? '') !== 'pending') { throw new \InvalidArgumentException('Offer is not awaiting approval.'); }
        $row = $this->offers->setApproval($brandId, $offerId, 'rejected', $actorUserId, $reason);
        $this->createTimeline($brandId, 'application', (int) $row['application_id'], 'offer.approval_rejected', 'Offer approval rejected', $reason, $actorUserId);
        return $row;
    }

    public function generateLetter($brandId, int $offerId, int $actorUserId): array
    {
        throw new \InvalidArgumentException('Generated Offer Letters are no longer used. Upload the final HR-prepared Offer Letter PDF instead.');
    }

    /** @param object $uploadedFile CodeIgniter UploadedFile */
    public function uploadLetter($brandId, int $offerId, int $actorUserId, $uploadedFile): array
    {
        $this->requireGovernedSchema();
        $offer = $this->requireOffer($brandId, $offerId);
        if ((string) ($offer['offer_status'] ?? '') !== 'draft') {
            throw new \InvalidArgumentException('Only a draft offer can receive a final Offer Letter.');
        }
        try { (new PreOfferWorkflowService())->assertOfferReady($brandId, (int) $offer['application_id']); }
        catch (\InvalidArgumentException $e) { throw new \InvalidArgumentException($e->getMessage()); }
        $this->assertMaterialTerms($brandId, $offer);
        $version = max(1, (int) ($offer['offer_version'] ?? 0) + 1);
        $stored = $this->documents->storeUploaded($uploadedFile, $offer, $version);
        $snapshot = array(
            'source' => 'hr_uploaded_pdf',
            'terms' => $this->materialSnapshot($offer),
            'file_name' => (string) ($stored['file_name'] ?? 'Offer-Letter.pdf'),
            'size_bytes' => (int) ($stored['size_bytes'] ?? 0),
            'pdf_sha256' => (string) ($stored['sha256'] ?? ''),
            'uploaded_by_user_id' => $actorUserId,
            'uploaded_at' => $this->now(),
        );
        // The HR-uploaded final PDF is the immutable candidate-facing offer version.
        // No separate template/approval workflow is required in the simplified flow.
        $row = $this->offers->setLetter(
            $brandId,
            $offerId,
            '',
            0,
            (string) $stored['sha256'],
            $version,
            (string) $stored['relative_path'],
            $actorUserId,
            $snapshot
        );
        $this->createTimeline($brandId, 'application', (int) $row['application_id'], 'offer.letter_uploaded', 'Final Offer Letter uploaded', 'HR uploaded immutable Offer Letter PDF version ' . $version . '.', $actorUserId);
        return $row;
    }

    public function send($brandId, int $offerId, int $actorUserId): array
    {
        $this->requireGovernedSchema();
        $offer = $this->requireOffer($brandId, $offerId);
        if ((string) ($offer['offer_status'] ?? '') === 'sent' && $this->finalLetterIntegrityValid($offer)) {
            $offer['_idempotent'] = true;
            return $offer;
        }
        if ((string) $offer['offer_status'] !== 'draft') { throw new \InvalidArgumentException('This offer was already queued. Use resend for the immutable version.'); }
        if (trim((string) ($offer['offer_letter_path'] ?? '')) === '' || !$this->finalLetterIntegrityValid($offer)) {
            throw new \InvalidArgumentException('Upload the final HR-prepared Offer Letter PDF before sending.');
        }
        try { (new PreOfferWorkflowService())->assertOfferReady($brandId, (int) $offer['application_id']); }
        catch (\InvalidArgumentException $e) { throw new \InvalidArgumentException($e->getMessage()); }
        $outbox = new RecruitmentCommunicationOutboxService($this->db);
        $this->beginTransaction();
        try {
            if (!$this->offers->beginDelivery($brandId, $offerId)) { throw new \InvalidArgumentException('An offer delivery attempt is already in progress.'); }
            $token = bin2hex(random_bytes(32));
            $expiresAt = $this->responseExpiry($offer);
            $this->offers->setResponseToken($brandId, $offerId, hash('sha256', $token), $expiresAt);
            $actionUrl = site_url('hrms/public/recruitment/offer/' . rawurlencode($token));
            $eventPayload = array_merge($offer, array(
                'offer_link' => $actionUrl,
                'offer_action' => $this->offerActionHtml($actionUrl),
                'offer_letter' => 'Your final Offer Letter PDF is attached to this email.',
                'attachments' => array(array(
                    'kind' => 'manual_offer_pdf',
                    'storage_path' => (string) ($offer['offer_letter_path'] ?? ''),
                    'name' => 'Offer-Letter-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($offer['candidate_name'] ?? 'Candidate')) . '.pdf',
                    'mime' => 'application/pdf',
                    'sha256' => (string) ($offer['offer_letter_pdf_hash'] ?? $offer['final_snapshot_hash'] ?? ''),
                    'version' => max(1, (int) ($offer['offer_version'] ?? 1)),
                )),
            ));
            $version = 'offer:' . (int) ($offer['offer_version'] ?? 1) . '|' . (string) ($offer['final_snapshot_hash'] ?? '');
            $summaries = array($outbox->enqueueEvent($brandId, 'offer_sent', 'offer', $offerId, $version, $eventPayload, $actorUserId));
            $expiryTime = strtotime((string) ($offer['expires_on'] ?? ''));
            if ($expiryTime !== false) {
                $expiryPayload = $eventPayload;
                unset($expiryPayload['attachments']);
                $expiryPayload['offer_expiry_date'] = (string) $offer['expires_on'];
                $expiryPayload['_scheduled_at'] = date('Y-m-d H:i:s', $expiryTime - 86400);
                $summaries[] = $outbox->enqueueEvent($brandId, 'offer_expiring', 'offer', $offerId, $version . '|expiry', $expiryPayload, $actorUserId);
            }
            $communication = $this->combineCommunicationSummaries($summaries);
            $this->offers->finishDelivery($brandId, $offerId, 'queued', (int) ($communication['outbox_ids'][0] ?? 0));
            $row = $this->offers->markSent($brandId, $offerId, $actorUserId, (string) $offer['candidate_email']);
            $this->offers->updateApplicationStatus($brandId, (int) $row['application_id'], 'offered', $actorUserId);
            $this->createTimeline($brandId, 'application', (int) $row['application_id'], 'offer.sent', 'Offer sent', 'Final HR-prepared Offer Letter PDF and secure Accept/Decline link were queued.', $actorUserId);
            $this->commitTransaction();
        } catch (\Throwable $e) { $this->rollbackTransaction(); throw $e; }
        $delivery = $this->dispatchAfterCommit($outbox, $communication);
        $deliveryStatus = (int) ($delivery['sent'] ?? 0) > 0 ? 'sent' : ((int) ($delivery['retrying'] ?? 0) > 0 ? 'retrying' : ((int) ($delivery['failed'] ?? 0) > 0 ? 'failed' : 'queued'));
        $this->offers->finishDelivery($brandId, $offerId, $deliveryStatus, (int) ($communication['outbox_ids'][0] ?? 0));
        $row = $this->offers->getById($brandId, $offerId);
        $row['communication_summary'] = $communication;
        $row['communication_delivery'] = $delivery;
        return $row;
    }

    public function response($brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $this->requireGovernedSchema();
        $offer = $this->requireOffer($brandId, $offerId);
        if ((string) $offer['offer_status'] !== 'sent') { throw new \InvalidArgumentException('Only a sent offer can receive a response.'); }
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        $errors = array();
        if (!in_array($status, array('accepted','rejected'), true)) { $errors['status'] = 'Choose Accepted or Declined.'; }
        $reason = trim((string) ($payload['reason'] ?? ''));
        if (strlen($reason) < 10) { $errors['reason'] = 'Record how and when the candidate confirmed their response (at least 10 characters).'; }
        elseif (strlen($reason) > 1000) { $errors['reason'] = 'Keep the response evidence within 1,000 characters.'; }
        if (!empty($errors)) { throw new OfferValidationException($errors); }
        if (!$this->finalLetterIntegrityValid($offer)) {
            throw new \InvalidArgumentException('The final Offer Letter failed its integrity check. Re-upload the approved PDF before recording a response.');
        }
        return $this->completeResponse($brandId, $offer, $status, $reason, $actorUserId, true);
    }

    public function publicOffer(string $token, bool $markViewed = true): array
    {
        $token = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) { return $this->publicState('invalid'); }
        $offer = $this->offers->findByResponseToken(hash('sha256', $token));
        if (empty($offer)) { return $this->publicState('invalid'); }
        if (!$this->finalLetterIntegrityValid($offer)) {
            log_message('error', 'Public Recruitment offer PDF integrity failed for offer #' . (int) ($offer['id'] ?? 0));
            return $this->publicState('invalid');
        }
        $state = $this->candidateLinkState($offer);
        if ($state !== 'active') { return $this->publicState($state); }
        if ($markViewed) { $this->offers->markViewed(\App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? ''), (int) $offer['id']); }
        return array(
            'state' => 'active',
            'candidate_name' => (string) ($offer['candidate_name'] ?? 'Candidate'),
            'job_title' => (string) ($offer['job_title'] ?? 'Position'),
            'company_name' => (string) ($offer['brand_name'] ?? ''),
            'employment_type' => (string) ($offer['employment_type'] ?? ''),
            'offered_ctc' => (string) ($offer['offered_ctc'] ?? ''),
            'currency_code' => (string) ($offer['currency_code'] ?? ''),
            'joining_date' => (string) ($offer['joining_date'] ?? ''),
            'expires_on' => (string) ($offer['expires_on'] ?? ''),
            'candidate_visible_terms' => (string) ($offer['candidate_visible_terms'] ?? ''),
            'document_available' => trim((string) ($offer['offer_letter_path'] ?? '')) !== '',
            'offer_version' => max(1, (int) ($offer['offer_version'] ?? 1)),
        );
    }

    public function publicDocument(string $token): array
    {
        $token = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) { throw new \InvalidArgumentException('Offer document is unavailable.'); }
        $offer = $this->offers->findByResponseToken(hash('sha256', $token));
        if (empty($offer) || !$this->finalLetterIntegrityValid($offer)
            || $this->candidateLinkState($offer) !== 'active') {
            throw new \InvalidArgumentException('Offer document is unavailable.');
        }
        return $this->document(\App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? ''), (int) $offer['id']);
    }

    public function publicResponse(string $token, string $status, string $reason = '', array $audit = array()): array
    {
        $this->requireGovernedSchema();
        $token = trim($token);
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) { throw new \InvalidArgumentException('This offer link is invalid or expired.'); }
        $offer = $this->offers->findByResponseToken(hash('sha256', $token));
        if (empty($offer) || !$this->finalLetterIntegrityValid($offer) || $this->candidateLinkState($offer) !== 'active') { throw new \InvalidArgumentException('This offer link is no longer available.'); }
        $status = strtolower(trim($status));
        if (!in_array($status, array('accepted','rejected'), true)) { throw new \InvalidArgumentException('Choose Accept or Reject.'); }
        if ($status === 'rejected' && trim($reason) === '') { throw new \InvalidArgumentException('Please provide a brief rejection reason.'); }
        $audit['snapshot_hash'] = (string) ($offer['final_snapshot_hash'] ?? '');
        $audit['user_agent_hash'] = !empty($audit['user_agent']) ? hash('sha256', (string) $audit['user_agent']) : '';
        unset($audit['user_agent']);
        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $this->beginTransaction();
        try{
        $row = $this->offers->recordPublicResponse(
            \App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? ''),
            (int) $offer['id'],
            hash('sha256', $token),
            $status,
            trim($reason),
            $audit
        );
        if (empty($row)) {
            throw new \InvalidArgumentException('This offer response was already recorded or the link expired.');
        }
        $outbox->cancelPendingForEntityEvent(\App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? ''), 'offer', (int) $offer['id'], 'offer_expiring', 'Cancelled because the candidate responded.');
        $this->offers->updateApplicationStatus(\App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? ''), (int) $row['application_id'], $status === 'accepted' ? 'offer_accepted' : 'selected', 0, trim($reason));
        $this->createTimeline(\App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? ''), 'application', (int) $row['application_id'], 'offer.' . $status, 'Offer ' . ucfirst($status), 'Candidate securely responded to immutable offer version ' . (int) ($row['offer_version'] ?? 0) . '.', 0);
        $event=$status==='accepted'?'offer_accepted':'offer_declined';
        $communication=$outbox->enqueueEvent(\App\Services\HRMS\FactorOrganizationKey::id($offer['brand_id'] ?? ''),$event,'offer',(int)$offer['id'],$event.':'.(string)($row[$status==='accepted'?'accepted_at':'rejected_at'] ?? $this->now()),array_merge($row,array('offer_response_reason'=>trim($reason))),0);
        $this->commitTransaction();
        }catch(\Throwable $e){$this->rollbackTransaction();throw $e;}
        $this->dispatchAfterCommit($outbox,$communication);
        return array('state' => $status, 'responded_at' => (string) ($row[$status === 'accepted' ? 'accepted_at' : 'rejected_at'] ?? $this->now()));
    }

    public function createHandoff($brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $this->requireGovernedSchema();
        $result = (new RecruitmentOnboardingWorkflowService())->startFromAcceptedOffer($brandId, $offerId, $actorUserId, $payload);
        $offer = $this->offers->getById($brandId, $offerId);
        // RecruitmentOnboardingWorkflowService owns the stage/timeline transition so an
        // idempotent Start Onboarding action does not create duplicate application events.
        return array('offer' => $offer, 'handoff' => $result['handoff'], 'onboarding' => $result['onboarding'], 'idempotent' => $result['idempotent']);
    }

    public function expire($brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $this->requireGovernedSchema();
        $offer = $this->requireOffer($brandId, $offerId);
        if ((string) $offer['offer_status'] !== 'sent') { throw new \InvalidArgumentException('Only a sent offer can be marked expired.'); }
        $reason = trim((string) ($payload['reason'] ?? 'Offer validity expired.'));
        $row = $this->offers->recordResponse($brandId, $offerId, 'expired', $reason);
        (new RecruitmentCommunicationOutboxService($this->db))->cancelPendingForEntityEvent($brandId, 'offer', $offerId, 'offer_expiring', 'Cancelled because the offer expired.');
        $this->offers->updateApplicationStatus($brandId, (int) $row['application_id'], 'selected', $actorUserId, $reason);
        $this->createTimeline($brandId, 'application', (int) $row['application_id'], 'offer.expired', 'Offer expired', $reason, $actorUserId);
        return $row;
    }

    public function cancel($brandId, int $offerId, int $actorUserId, array $payload): array
    {
        $this->requireGovernedSchema();
        $offer = $this->requireOffer($brandId, $offerId);
        if (in_array((string) $offer['offer_status'], array('accepted','rejected','expired','cancelled','withdrawn','superseded'), true)) { throw new \InvalidArgumentException('This offer is already in a terminal state.'); }
        $reason = trim((string) ($payload['reason'] ?? ''));
        if ($reason === '') { throw new \InvalidArgumentException('Offer withdrawal reason is required.'); }
        $status = $this->hasColumn('hrms_recruitment_offers', 'withdrawn_at') ? 'withdrawn' : 'cancelled';
        $row = $this->offers->recordResponse($brandId, $offerId, $status, $reason);
        (new RecruitmentCommunicationOutboxService($this->db))->cancelPendingForEntityEvent($brandId, 'offer', $offerId, 'offer_expiring', 'Cancelled because the offer was withdrawn.');
        $this->offers->updateApplicationStatus($brandId, (int) $row['application_id'], 'selected', $actorUserId, $reason);
        $this->createTimeline($brandId, 'application', (int) $row['application_id'], 'offer.withdrawn', 'Offer withdrawn', $reason, $actorUserId);
        return $row;
    }

    public function document($brandId, int $offerId): array
    {
        $offer = $this->requireOffer($brandId, $offerId);
        $path = trim((string) ($offer['offer_letter_path'] ?? ''));
        if ($path === '') { throw new \InvalidArgumentException('Final offer PDF is not available.'); }
        $file = $this->documents->resolve($path);
        $file['download_name'] = 'offer-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($offer['candidate_name'] ?? $offerId)) . '.pdf';
        return $file;
    }

    private function completeResponse($brandId, array $offer, string $status, string $reason, int $actorUserId, bool $consumeToken): array
    {
        $outbox=new RecruitmentCommunicationOutboxService($this->db);
        $this->beginTransaction();
        try{
        $row = $this->offers->recordResponse(
            $brandId,
            (int) $offer['id'],
            $status,
            $reason,
            $consumeToken,
            (string) ($offer['final_snapshot_hash'] ?? '')
        );
        $outbox->cancelPendingForEntityEvent($brandId, 'offer', (int) $offer['id'], 'offer_expiring', 'Cancelled because the candidate response was recorded.');
        $this->offers->updateApplicationStatus($brandId, (int) $row['application_id'], $status === 'accepted' ? 'offer_accepted' : 'selected', $actorUserId, $reason);
        $this->createTimeline(
            $brandId,
            'application',
            (int) $row['application_id'],
            'offer.' . $status,
            'Offer ' . ucfirst($status) . ' recorded by HR',
            'Authorized HR user recorded the candidate confirmation against immutable offer version '
                . (int) ($row['offer_version'] ?? 0) . '. Evidence: ' . $reason,
            $actorUserId
        );
        $event=$status==='accepted'?'offer_accepted':'offer_declined';
        $communication=$outbox->enqueueEvent($brandId,$event,'offer',(int)$offer['id'],$event.':'.(string)($row[$status==='accepted'?'accepted_at':'rejected_at'] ?? $this->now()),array_merge($row,array('offer_response_reason'=>$reason,'response_recording_source'=>'hrms')),$actorUserId);
        $this->commitTransaction();
        }catch(\Throwable $e){$this->rollbackTransaction();throw $e;}
        $row['communication_summary']=$communication;$row['communication_delivery']=$this->dispatchAfterCommit($outbox,$communication);
        return $row;
    }

    private function dispatchAfterCommit(RecruitmentCommunicationOutboxService $outbox,array $summary): array
    {try{return $outbox->processOutboxIds((array)($summary['process_now_ids'] ?? array()));}catch(\Throwable $e){log_message('error','Post-commit offer communication dispatch failed: '.$e->getMessage());return array('processed'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'error'=>'Communication remains queued for retry.');}}

    private function combineCommunicationSummaries(array $summaries): array
    {$r=array('queued'=>0,'sent'=>0,'failed'=>0,'retrying'=>0,'skipped'=>0,'suppressed'=>0,'disabled'=>0,'duplicates'=>0,'outbox_ids'=>array(),'process_now_ids'=>array());foreach($summaries as $s){foreach(array('queued','sent','failed','retrying','skipped','suppressed','disabled','duplicates') as $k){$r[$k]+=(int)($s[$k] ?? 0);}$r['outbox_ids']=array_merge($r['outbox_ids'],(array)($s['outbox_ids'] ?? array()));$r['process_now_ids']=array_merge($r['process_now_ids'],(array)($s['process_now_ids'] ?? array()));}return $r;}

    private function offerActionHtml(string $actionUrl): string
    {
        $safe = htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8');
        return '<p style="margin:22px 0"><a href="' . $safe . '" style="display:inline-block;padding:11px 18px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:6px;font-weight:600">Accept or decline this offer</a></p>'
            . '<p style="font-size:12px;color:#6b7280">Use this secure link to record your response. A reply to this email is not recorded as acceptance.</p>';
    }

    private function candidateLinkState(array $offer): string
    {
        $status = (string) ($offer['offer_status'] ?? '');
        if ($status === 'accepted') { return 'accepted'; }
        if ($status === 'rejected') { return 'rejected'; }
        if (in_array($status, array('expired','cancelled','withdrawn','superseded'), true)) { return $status; }
        if ($status !== 'sent') { return 'invalid'; }
        if (!empty($offer['response_token_used_at'])) { return 'used'; }
        $tokenExpiry = strtotime((string) ($offer['response_token_expires_at'] ?? ''));
        $offerExpiry = strtotime((string) ($offer['expires_on'] ?? ''));
        if (($tokenExpiry && $tokenExpiry < time()) || ($offerExpiry && $offerExpiry < strtotime(date('Y-m-d')))) { return 'expired'; }
        return 'active';
    }

    private function finalLetterIntegrityValid(array $offer): bool
    {
        $path = trim((string) ($offer['offer_letter_path'] ?? ''));
        $pdfHash = strtolower(trim((string) ($offer['offer_letter_pdf_hash'] ?? '')));
        $finalHash = strtolower(trim((string) ($offer['final_snapshot_hash'] ?? '')));
        $html = (string) ($offer['offer_letter_html'] ?? '');

        // Simplified Phase 4: HR-uploaded final PDF. No generated HTML is stored.
        if ($html === '' && $path !== '' && preg_match('/^[a-f0-9]{64}$/', $pdfHash) === 1) {
            try {
                $document = $this->documents->resolve($path);
                $actual = strtolower((string) hash_file('sha256', (string) $document['absolute_path']));
                if (!hash_equals($pdfHash, $actual)) { return false; }
                return $finalHash === '' || (preg_match('/^[a-f0-9]{64}$/', $finalHash) === 1 && hash_equals($finalHash, $actual));
            } catch (\Throwable $e) {
                log_message('error', 'Recruitment offer PDF integrity check failed for offer #' . (int) ($offer['id'] ?? 0));
                return false;
            }
        }

        // Backward compatibility for historical generated offer versions.
        if ($html === '' || preg_match('/^[a-f0-9]{64}$/', $finalHash) !== 1 || !hash_equals($finalHash, hash('sha256', $html))) {
            return false;
        }
        if ($pdfHash === '') { return true; }
        if ($path === '' || preg_match('/^[a-f0-9]{64}$/', $pdfHash) !== 1) { return false; }
        try {
            $document = $this->documents->resolve($path);
            $actual = strtolower((string) hash_file('sha256', (string) $document['absolute_path']));
            return hash_equals($pdfHash, $actual);
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function publicState(string $state): array
    {
        $messages = array(
            'accepted' => 'This offer was already accepted.',
            'rejected' => 'This offer was already declined.',
            'expired' => 'This offer link has expired.',
            'withdrawn' => 'This offer was withdrawn by the employer.',
            'cancelled' => 'This offer is no longer available.',
            'superseded' => 'A newer offer version replaced this link.',
            'used' => 'This secure response link has already been used.',
            'invalid' => 'This offer link is invalid or unavailable.',
        );
        return array('state' => $state, 'message' => $messages[$state] ?? $messages['invalid']);
    }

    private function templateForOffer($brandId, array $offer): array
    {
        $template = $this->offers->template($brandId, (int) ($offer['offer_template_id'] ?? 0));
        if (empty($template)) {
            throw new OfferValidationException(array('offer_template_id' => 'Select an active, approved offer template for this company.'));
        }
        $this->assertTemplateApplicable($template, $offer);
        return $template;
    }

    private function assertMaterialTerms($brandId, array $offer): void
    {
        if ((float) ($offer['offered_ctc'] ?? 0) <= 0) { throw new \InvalidArgumentException('Offered CTC is required before uploading the final Offer Letter.'); }
        if (trim((string) ($offer['joining_date'] ?? '')) === '') { throw new \InvalidArgumentException('Joining date is required before uploading the final Offer Letter.'); }
        if (trim((string) ($offer['expires_on'] ?? '')) === '') { throw new \InvalidArgumentException('Response deadline is required before uploading the final Offer Letter.'); }
        if ((int) ($offer['reporting_manager_user_id'] ?? 0) <= 0 || empty($this->offers->activeManager($brandId, (int) $offer['reporting_manager_user_id'])) ) {
            throw new \InvalidArgumentException('Select an active reporting manager in this company.');
        }
        if (!empty($offer['expires_on']) && (string) $offer['expires_on'] < date('Y-m-d')) { throw new \InvalidArgumentException('Offer expiry cannot be in the past.'); }
        $this->offers->assertPlacementDimensions(
            $brandId,
            \App\Services\HRMS\Authorization\FactorBranchId::normalize($offer['offered_branch_id'] ?? ''),
            (int) ($offer['offered_department_id'] ?? 0),
            (int) ($offer['offered_designation_id'] ?? 0)
        );
    }

    private function materialSnapshot(array $offer): array
    {
        $keys = array('brand_id','application_id','candidate_id','job_id','workforce_authority','offered_branch_id','offered_department_id','offered_designation_id','reporting_manager_user_id','offered_ctc','currency_code','joining_date','expires_on','employment_type','initial_employment_stage','probation_months','contract_months','offer_template_id','offer_template_version','candidate_visible_terms','direct_hire_override','direct_hire_reason');
        $snapshot = array();
        foreach ($keys as $key) {
            $value = $offer[$key] ?? null;
            $snapshot[$key] = $value === null ? null : (string) $value;
        }
        return $snapshot;
    }

    private function responseExpiry(array $offer): string
    {
        $expires = strtotime((string) ($offer['expires_on'] ?? ''));
        if (!$expires) { $expires = strtotime('+7 days'); }
        return date('Y-m-d 23:59:59', $expires);
    }

    private function validatedDraftPayload($brandId, array $payload, array $application, bool $allowDirectOverride, array $existing = array()): array
    {
        $errors = array();
        $selected = (string) ($application['decision_status'] ?? '') === 'select'
            || (string) ($application['application_status'] ?? '') === 'selected';
        $requestedOverride = $this->truthy($payload['direct_override'] ?? false);
        $existingOverride = !empty($existing['direct_hire_override']);
        $override = $existingOverride;
        if ($requestedOverride && !$allowDirectOverride && !$existingOverride) {
            $errors['direct_override'] = 'You do not have permission to use a direct-offer exception.';
        }
        if (!$selected && !$existingOverride) {
            if (!$allowDirectOverride) {
                $errors['application_id'] = 'Offers can only be created for a selected application.';
            } elseif (!$requestedOverride) {
                $errors['direct_override'] = 'Confirm the authorized direct-offer exception for this non-selected application.';
            } else {
                $override = true;
            }
        }
        $directReason = trim((string) ($payload['direct_hire_reason'] ?? ($existing['direct_hire_reason'] ?? '')));
        if ($override && strlen($directReason) < 20) {
            $errors['direct_hire_reason'] = 'Enter a useful exception reason of at least 20 characters.';
        } elseif (strlen($directReason) > 1000) {
            $errors['direct_hire_reason'] = 'Keep the exception reason within 1,000 characters.';
        }

        $amount = $payload['offered_ctc'] ?? null;
        if ($amount === null || trim((string) $amount) === '' || !is_numeric($amount) || (float) $amount <= 0) {
            $errors['offered_ctc'] = 'Enter a valid compensation amount greater than zero.';
        } elseif ((float) $amount > 9999999999.99) {
            $errors['offered_ctc'] = 'Compensation exceeds the supported amount.';
        }
        $currency = strtoupper(trim((string) ($payload['currency_code'] ?? '')));
        if (!in_array($currency, $this->currencyCodes(), true)) {
            $errors['currency_code'] = 'Enter a supported three-letter ISO currency code.';
        }
        $joiningDate = trim((string) ($payload['joining_date'] ?? ''));
        $expiresOn = trim((string) ($payload['expires_on'] ?? ''));
        if (!$this->validDate($joiningDate)) { $errors['joining_date'] = 'Select a valid joining date.'; }
        if (!$this->validDate($expiresOn)) { $errors['expires_on'] = 'Select a valid response deadline.'; }
        if (!isset($errors['expires_on']) && $expiresOn < date('Y-m-d')) {
            $errors['expires_on'] = 'Response deadline cannot be in the past.';
        }
        if (!isset($errors['joining_date']) && !isset($errors['expires_on']) && $expiresOn > $joiningDate) {
            $errors['expires_on'] = 'Response deadline must not be after the joining date.';
            $errors['joining_date'] = 'Joining date must be on or after the response deadline.';
        }
        $employmentType = trim((string) ($payload['employment_type'] ?? ''));
        if (!in_array($employmentType, array('full_time','part_time','contract','intern','consultant'), true)) {
            $errors['employment_type'] = 'Select a supported employment type.';
        }
        $stage = trim((string) ($payload['initial_employment_stage'] ?? 'probation'));
        if (!in_array($stage, array('intern','trainee','probation','confirmed','contract_active'), true)) {
            $errors['initial_employment_stage'] = 'Select a supported initial employment stage.';
        }
        $probation = $payload['probation_months'] ?? '';
        if ($probation !== '' && $probation !== null
            && (!is_numeric($probation) || (string) (int) $probation !== trim((string) $probation)
                || (int) $probation < 0 || (int) $probation > 36)) {
            $errors['probation_months'] = 'Enter a whole number from 0 to 36.';
        }
        $managerId = (int) ($payload['reporting_manager_user_id'] ?? 0);
        $manager = $this->offers->activeManager($brandId, $managerId);
        if ($managerId <= 0 || empty($manager)) {
            $errors['reporting_manager_user_id'] = 'Select an active reporting manager in this company.';
        }
        $notes = trim((string) ($payload['notes'] ?? ''));
        if (strlen($notes) > 4000) { $errors['notes'] = 'Keep internal notes within 4,000 characters.'; }
        $candidateTerms = trim((string) ($payload['candidate_visible_terms'] ?? ''));
        if (strlen($candidateTerms) > 4000) { $errors['candidate_visible_terms'] = 'Keep candidate-visible terms within 4,000 characters.'; }

        $assignment = array('authority_source' => $this->offers->workforceAuthority($brandId));
        if (empty($errors)) {
            try {
                $assignment = array_merge($assignment, $this->offers->assertPlacementDimensions(
                    $brandId,
                    \App\Services\HRMS\Authorization\FactorBranchId::normalize($payload['offered_branch_id'] ?? ($existing['offered_branch_id'] ?? ($application['branch_id'] ?? ''))),
                    (int) ($payload['offered_department_id'] ?? ($existing['offered_department_id'] ?? ($application['department_id'] ?? 0))),
                    (int) ($payload['offered_designation_id'] ?? ($existing['offered_designation_id'] ?? ($application['designation_id'] ?? 0)))
                ));
            } catch (\InvalidArgumentException $e) {
                $errors['application_id'] = $e->getMessage();
            }
        }

        // Offer Letter content is prepared outside HRMS. No template is required here.
        $templateId = 0;
        $template = array();
        if (!empty($errors)) { throw new OfferValidationException($errors); }

        $payload['offered_ctc'] = number_format((float) $amount, 2, '.', '');
        $payload['currency_code'] = $currency;
        $payload['joining_date'] = $joiningDate;
        $payload['expires_on'] = $expiresOn;
        $payload['employment_type'] = $employmentType;
        $payload['initial_employment_stage'] = $stage;
        $payload['probation_months'] = $probation === '' || $probation === null ? null : (int) $probation;
        $payload['offered_branch_id'] = \App\Services\HRMS\Authorization\FactorBranchId::normalize($assignment['branch_id'] ?? ($existing['offered_branch_id'] ?? ($application['branch_id'] ?? '')));
        $payload['offered_department_id'] = (int) ($assignment['department_id'] ?? ($existing['offered_department_id'] ?? ($application['department_id'] ?? 0)));
        $payload['offered_designation_id'] = (int) ($assignment['designation_id'] ?? ($existing['offered_designation_id'] ?? ($application['designation_id'] ?? 0)));
        $payload['offered_position_id'] = null;
        $payload['offered_seat_id'] = null;
        $payload['reporting_manager_user_id'] = $managerId;
        $payload['offer_template_id'] = null;
        $payload['candidate_visible_terms'] = $candidateTerms;
        $payload['direct_hire_reason'] = $override ? $directReason : '';
        $payload['_template_version'] = 1;
        return array('payload' => $payload, 'direct_override' => $override, 'template' => array(), 'manager' => $manager, 'assignment' => $assignment);
    }

    private function assertTemplateApplicable(array $template, array $offer): void
    {
        $templateBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($template['branch_id'] ?? '');
        $offerBranch = \App\Services\HRMS\Authorization\FactorBranchId::normalize($offer['branch_id'] ?? ($offer['offered_branch_id'] ?? ''));
        if ($templateBranch !== '' && $templateBranch !== $offerBranch) {
            throw new OfferValidationException(array('offer_template_id' => 'The selected template does not apply to this branch.'));
        }
        $employmentType = (string) ($offer['employment_type'] ?? '');
        $templateType = (string) ($template['template_type'] ?? 'general');
        $stage = (string) ($offer['initial_employment_stage'] ?? '');
        if ($templateType !== 'general' && $templateType !== $employmentType && $templateType !== $stage) {
            throw new OfferValidationException(array('offer_template_id' => 'The selected template does not apply to this employment type.'));
        }
        $typesJson = trim((string) ($template['employment_types_json'] ?? ''));
        if ($typesJson !== '') {
            $types = json_decode($typesJson, true);
            if (!is_array($types) || !in_array($employmentType, $types, true)) {
                throw new OfferValidationException(array('offer_template_id' => 'The selected template is not approved for this employment type.'));
            }
        }
    }

    private function mergeReadinessMessage(array $readiness): string
    {
        if (!empty($readiness['unknown'])) {
            return 'Template contains unsupported merge fields: ' . implode(', ', (array) $readiness['unknown']) . '.';
        }
        if (!empty($readiness['missing'])) {
            return 'Template needs values for: ' . implode(', ', (array) $readiness['missing']) . '.';
        }
        return 'Template merge fields are not ready.';
    }

    private function validDate(string $value): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) { return false; }
        $date = \DateTime::createFromFormat('!Y-m-d', $value);
        return $date instanceof \DateTime && $date->format('Y-m-d') === $value;
    }

    private function truthy($value): bool
    {
        return in_array($value, array(true, 1, '1', 'true', 'on', 'yes'), true);
    }

    /** @return array<int,string> */
    private function currencyCodes(): array
    {
        return array('AED','AUD','BDT','BHD','BRL','CAD','CHF','CNY','CZK','DKK','EGP','EUR','GBP','GHS','HKD','HUF','IDR','ILS','INR','JPY','KES','KRW','KWD','LKR','MXN','MYR','NGN','NOK','NPR','NZD','OMR','PHP','PKR','PLN','QAR','RON','SAR','SEK','SGD','THB','TRY','USD','VND','ZAR');
    }

    private function requireOffer($brandId, int $offerId): array
    {
        $offer = $this->offers->getById($brandId, $offerId);
        if (empty($offer)) { throw new \InvalidArgumentException('Offer was not found.'); }
        return $offer;
    }

    private function requireGovernedSchema(): void
    {
        $status = $this->offers->governedSchemaStatus();
        if (empty($status['ready'])) {
            $missing = implode(', ', array_slice((array) ($status['missing'] ?? array()), 0, 5));
            log_message('error', 'Recruitment governed offer write blocked; missing schema: ' . $missing);
            throw new \RuntimeException((string) ($status['message'] ?? 'Recruitment offer writes are temporarily unavailable.'));
        }
    }

}
