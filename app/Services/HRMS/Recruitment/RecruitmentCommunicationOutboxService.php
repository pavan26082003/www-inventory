<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentBaseModel;
use App\Services\HRMS\Support\RichTextSanitizer;

/**
 * Transactional Recruitment communication outbox.
 *
 * enqueueEvent() is deliberately transport-free so callers can invoke it inside
 * the same transaction as a stage/interview/offer/onboarding mutation. Delivery
 * happens only after commit through processOutboxIds() or processDue().
 * PHP 7.4 compatible.
 */
class RecruitmentCommunicationOutboxService extends RecruitmentBaseModel
{
    /** @var RecruitmentTemplateFieldRegistry */
    private $registry;

    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
        $this->registry = new RecruitmentTemplateFieldRegistry();
    }

    public function enqueueEvent(
        $brandId,
        string $eventType,
        string $entityType,
        int $entityId,
        string $eventVersion,
        array $payload,
        int $actorUserId = 0
    ): array {
        $this->requireSchema();
        $eventType = strtolower(trim($eventType));
        $entityType = strtolower(trim($entityType));
        $eventVersion = trim($eventVersion);
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $entityId <= 0 || $entityType === '' || $eventVersion === '') {
            throw new \InvalidArgumentException('Communication event identity is incomplete.');
        }
        if (!isset($this->registry->communicationEvents()[$eventType])) {
            throw new \InvalidArgumentException('Unsupported Recruitment communication event.');
        }

        $payload = $this->hydratePayload($brandId, $entityType, $entityId, $payload);
        $template = $this->templateForEvent($brandId, $eventType);
        $recipients = $this->recipients($template, $payload);
        $statusOverride = '';
        $failureReason = '';
        if (empty($template)) {
            $statusOverride = 'skipped';
            $failureReason = 'Skipped because no configured template exists for this event.';
            $recipients = array(array('type' => 'system', 'email' => ''));
        } elseif ((string)($template['status'] ?? '') !== 'active') {
            $statusOverride = 'disabled';
            $failureReason = 'Disabled by Recruitment Setup configuration.';
            $recipients = array(array('type' => 'system', 'email' => ''));
        } elseif (!$this->filtersMatch($template, $payload)) {
            $statusOverride = 'disabled';
            $failureReason = 'Disabled because the configured event filters did not match.';
            $recipients = array(array('type' => 'system', 'email' => ''));
        } elseif (empty($recipients)) {
            $channelEnabled = !empty($template['candidate_email_enabled'])
                || !empty($template['panel_email_enabled'])
                || !empty($template['recruiter_email_enabled']);
            $statusOverride = 'skipped';
            $failureReason = $channelEnabled
                ? 'Skipped because the enabled recipient has no valid email address.'
                : 'Disabled because no recipient channel is enabled.';
            if (!$channelEnabled) {
                $statusOverride = 'disabled';
            }
            $recipients = array(array('type' => 'system', 'email' => ''));
        }

        $ids = array();
        $processNow = array();
        $duplicates = 0;
        $statuses = array();
        foreach ($recipients as $recipient) {
            $email = strtolower(trim((string)($recipient['email'] ?? '')));
            $recipientType = (string)($recipient['type'] ?? 'candidate');
            $status = $statusOverride !== '' ? $statusOverride : 'pending';
            $reason = $failureReason;
            if ($status === 'pending' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $status = 'suppressed';
                $reason = $email === ''
                    ? 'Suppressed because the recipient has no email address.'
                    : 'Suppressed because the recipient email address is invalid.';
            }

            $snapshot = array('subject' => '', 'body_html' => '', 'missing_fields' => array());
            if (!empty($template)) {
                $recipientPayload = $payload;
                $recipientPayload['recipient_email'] = $email;
                $recipientPayload['recipient_type'] = $recipientType;
                $recipientPayload['recipient_name'] = (string)($recipient['name'] ?? '');
                $snapshot = $this->renderTemplate($template, $eventType, $recipientPayload);
                if ($recipientType === 'panelist' && in_array($eventType, array('interview_scheduled','interview_rescheduled','interview_cancelled','interview_reminder'), true)) {
                    // Interviewers get their own wording instead of the candidate-facing template text.
                    $snapshot = $this->renderPanelInterviewMessage($eventType, $recipientPayload);
                }
                if ($status === 'pending' && !empty($snapshot['missing_fields'])) {
                    $status = 'skipped';
                    $reason = 'Skipped because required merge fields were unresolved: ' . implode(', ', $snapshot['missing_fields']);
                }
            }

            $templateId = (int)($template['id'] ?? 0);
            $templateVersion = max(1, (int)($template['version_no'] ?? 1));
            $idempotencyKey = hash('sha256', implode('|', array(
                $brandId, $eventType, $entityType, $entityId, $eventVersion,
                $recipientType, $email, $templateId, $templateVersion,
            )));
            $existing = $this->fetchOne(
                'SELECT id,status FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND idempotency_key=? LIMIT 1',
                array($brandId, $idempotencyKey)
            );
            if (!empty($existing)) {
                $ids[] = (int)$existing['id'];
                $statuses[] = (string)$existing['status'];
                $duplicates++;
                continue;
            }

            $scheduledAt = $this->scheduledAt($template, $payload);
            $id = $this->insertRow('hrms_recruitment_communication_outbox', array(
                'brand_id' => $brandId,
                'event_type' => $eventType,
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'application_id' => (int)($payload['application_id'] ?? 0) > 0 ? (int)$payload['application_id'] : null,
                'candidate_id' => (int)($payload['candidate_id'] ?? 0) > 0 ? (int)$payload['candidate_id'] : null,
                'event_version' => $eventVersion,
                'recipient_type' => $recipientType,
                'recipient_email' => $email !== '' ? $email : null,
                'cc_json' => $this->validAddressJson($template['cc_rules_json'] ?? null),
                'bcc_json' => $this->validAddressJson($template['bcc_rules_json'] ?? null),
                'template_id' => $templateId > 0 ? $templateId : null,
                'template_version' => $templateVersion,
                'template_name_snapshot' => $template['template_name'] ?? null,
                'subject_snapshot' => $snapshot['subject'] !== '' ? $snapshot['subject'] : null,
                'body_html_snapshot' => $snapshot['body_html'] !== '' ? $snapshot['body_html'] : null,
                'event_payload_json' => json_encode($payload),
                'idempotency_key' => $idempotencyKey,
                'status' => $status,
                'scheduled_at' => $scheduledAt,
                'attempt_count' => 0,
                'max_attempts' => max(1, min(10, (int)($template['max_attempts'] ?? 3))),
                'retry_delay_minutes' => max(1, min(1440, (int)($template['retry_delay_minutes'] ?? 15))),
                'next_attempt_at' => $status === 'pending' ? $scheduledAt : null,
                'failure_reason' => $reason !== '' ? substr($reason, 0, 600) : null,
                'is_manual' => 0,
                'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
                'created_at' => $this->now(),
                'updated_at' => $this->now(),
            ));
            if ($id <= 0) {
                throw new \RuntimeException('Unable to create the Recruitment communication outbox record.');
            }
            $ids[] = $id;
            $statuses[] = $status;
            if ($status === 'pending' && !empty($template['send_immediately']) && $scheduledAt <= $this->now()) {
                $processNow[] = $id;
            }
        }

        return $this->summary($ids, $statuses, $processNow, $duplicates);
    }

    public function enqueueCustomApplicationMessage($brandId, int $applicationId, int $actorUserId, array $payload): array
    {
        $this->requireSchema();
        $application = $this->hydratePayload($brandId, 'application', $applicationId, array());
        if (empty($application['application_id'])) {
            throw new \InvalidArgumentException('Application was not found.');
        }
        $recipient = strtolower(trim((string)($payload['recipient_email'] ?? $application['candidate_email'] ?? '')));
        if ($recipient !== strtolower(trim((string)($application['candidate_email'] ?? '')))) {
            throw new \InvalidArgumentException('Custom candidate messages must use the current application email address.');
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Candidate email is missing or invalid.');
        }
        $sanitizer = new RichTextSanitizer();
        $subject = $sanitizer->sanitizeSubject((string)($payload['subject'] ?? ''), array(), 240);
        $body = $sanitizer->sanitize((string)($payload['body_html'] ?? $payload['message'] ?? ''), array(), array(
            'max_length' => 100000,
            'required_message' => 'Custom message is required.',
        ));
        $idempotencyKey = hash('sha256', implode('|', array($brandId, 'custom', $applicationId, $recipient, microtime(true), bin2hex(random_bytes(8)))));
        $id = $this->insertRow('hrms_recruitment_communication_outbox', array(
            'brand_id' => $brandId,
            'event_type' => 'custom_message',
            'entity_type' => 'application',
            'entity_id' => $applicationId,
            'application_id' => $applicationId,
            'candidate_id' => (int)($application['candidate_id'] ?? 0),
            'event_version' => 'custom:' . date('YmdHis'),
            'recipient_type' => 'custom',
            'recipient_email' => $recipient,
            'template_version' => 1,
            'template_name_snapshot' => 'Custom message',
            'subject_snapshot' => $subject,
            'body_html_snapshot' => $body,
            'event_payload_json' => json_encode($application),
            'idempotency_key' => $idempotencyKey,
            'status' => 'pending',
            'scheduled_at' => $this->now(),
            'next_attempt_at' => $this->now(),
            'max_attempts' => 3,
            'retry_delay_minutes' => 15,
            'is_manual' => 1,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ));
        if ($id <= 0) { throw new \RuntimeException('Unable to queue the custom message.'); }
        return $this->summary(array($id), array('pending'), array($id), 0);
    }

    /**
     * Queue the simplified Selected -> LOI + document request candidate milestone.
     * Uses an immutable snapshot rather than exposing another editable template workflow.
     */
    public function enqueuePreOfferLoiRequest(
        $brandId,
        array $application,
        array $case,
        array $requirements,
        string $secureUploadUrl,
        int $actorUserId = 0
    ): array {
        $this->requireSchema();
        $applicationId = (int)($application['application_id'] ?? 0);
        $candidateId = (int)($application['candidate_id'] ?? 0);
        $recipient = strtolower(trim((string)($application['candidate_email'] ?? '')));
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0 || $candidateId <= 0) {
            throw new \InvalidArgumentException('Pre-offer communication identity is incomplete.');
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Candidate email is missing or invalid.');
        }
        $secureUploadUrl = trim($secureUploadUrl);
        if ($secureUploadUrl === '') { throw new \InvalidArgumentException('Secure document-upload link is missing.'); }

        $candidateName = trim((string)($application['candidate_name'] ?? 'Candidate')) ?: 'Candidate';
        $jobTitle = trim((string)($application['job_title'] ?? 'Position')) ?: 'Position';
        $companyName = trim((string)($application['company_name'] ?? 'HR Team')) ?: 'HR Team';
        $deadline = trim((string)($case['submission_deadline'] ?? ''));
        $instructions = trim((string)($case['instructions'] ?? ''));
        $items = array();
        foreach ($requirements as $row) {
            $label = trim((string)($row['document_label'] ?? ''));
            if ($label !== '') { $items[] = $label; }
        }
        if (empty($items)) { throw new \InvalidArgumentException('No candidate documents were requested.'); }

        $esc = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
        $listHtml = '<ul style="margin:12px 0 18px;padding-left:20px">';
        foreach ($items as $item) { $listHtml .= '<li style="margin:5px 0">' . $esc($item) . '</li>'; }
        $listHtml .= '</ul>';
        $deadlineText = $deadline !== '' ? date('d M Y', strtotime($deadline)) : 'the requested date';
        $body = '<div style="font-family:Arial,sans-serif;color:#1f2937;line-height:1.6">'
            . '<p>Dear ' . $esc($candidateName) . ',</p>'
            . '<p>You have been selected to proceed to the pre-employment document verification stage for <strong>' . $esc($jobTitle) . '</strong>.</p>'
            . '<p>Your Letter of Intent is attached to this email. Please upload the documents listed below by <strong>' . $esc($deadlineText) . '</strong>:</p>'
            . $listHtml
            . ($instructions !== '' ? '<div style="padding:12px 14px;background:#f8fafc;border:1px solid #e5e7eb;border-radius:6px;margin:14px 0"><strong>HR instructions</strong><br>' . nl2br($esc($instructions)) . '</div>' : '')
            . '<p style="margin:22px 0"><a href="' . $esc($secureUploadUrl) . '" style="display:inline-block;padding:11px 18px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600">Upload Required Documents</a></p>'
            . '<p style="font-size:12px;color:#6b7280">This secure link is personal to your application. Do not forward it.</p>'
            . '<p>Regards,<br>' . $esc($companyName) . ' HR Team</p></div>';
        $subject = 'Letter of Intent & Document Request — ' . $jobTitle;
        $eventVersion = 'loi:' . (int)($case['id'] ?? 0) . ':v' . max(1,(int)($case['loi_version'] ?? 1)) . ':' . date('YmdHis');
        $payload = array(
            'application_id'=>$applicationId,
            'candidate_id'=>$candidateId,
            'candidate_name'=>$candidateName,
            'job_title'=>$jobTitle,
            'submission_deadline'=>$deadline,
            'required_documents'=>$items,
            'secure_upload_url'=>$secureUploadUrl,
            'attachments'=>array(array(
                'kind'=>'pre_offer_loi',
                'storage_path'=>(string)($case['loi_storage_path'] ?? ''),
                'name'=>(string)($case['loi_original_name'] ?? 'Letter-of-Intent.pdf'),
                'mime'=>(string)($case['loi_mime_type'] ?? 'application/pdf'),
                'sha256'=>(string)($case['loi_sha256'] ?? ''),
                'version'=>max(1,(int)($case['loi_version'] ?? 1)),
            )),
        );
        $key = hash('sha256', implode('|', array($brandId,'loi_document_request',$applicationId,$eventVersion,$recipient)));
        $id = $this->insertRow('hrms_recruitment_communication_outbox', array(
            'brand_id'=>$brandId,
            'event_type'=>'loi_document_request',
            'entity_type'=>'application',
            'entity_id'=>$applicationId,
            'application_id'=>$applicationId,
            'candidate_id'=>$candidateId,
            'event_version'=>$eventVersion,
            'recipient_type'=>'candidate',
            'recipient_email'=>$recipient,
            'template_version'=>1,
            'template_name_snapshot'=>'System — LOI & Document Request',
            'subject_snapshot'=>$subject,
            'body_html_snapshot'=>$body,
            'event_payload_json'=>json_encode($payload),
            'idempotency_key'=>$key,
            'status'=>'pending',
            'scheduled_at'=>$this->now(),
            'next_attempt_at'=>$this->now(),
            'attempt_count'=>0,
            'max_attempts'=>3,
            'retry_delay_minutes'=>15,
            'is_manual'=>0,
            'created_by_user_id'=>$actorUserId > 0 ? $actorUserId : null,
            'created_at'=>$this->now(),
            'updated_at'=>$this->now(),
        ));
        if ($id <= 0) { throw new \RuntimeException('Unable to queue the LOI and document request email.'); }
        return $this->summary(array($id), array('pending'), array($id), 0);
    }

    public function enqueuePreOfferCorrectionRequest(
        $brandId,
        array $application,
        array $case,
        array $requirements,
        string $secureUploadUrl,
        string $hrNote = '',
        int $actorUserId = 0
    ): array {
        $this->requireSchema();
        $applicationId = (int)($application['application_id'] ?? 0);
        $candidateId = (int)($application['candidate_id'] ?? 0);
        $recipient = strtolower(trim((string)($application['candidate_email'] ?? '')));
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $applicationId <= 0 || $candidateId <= 0) {
            throw new \InvalidArgumentException('Correction communication identity is incomplete.');
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Candidate email is missing or invalid.');
        }
        $candidateName = trim((string)($application['candidate_name'] ?? 'Candidate')) ?: 'Candidate';
        $jobTitle = trim((string)($application['job_title'] ?? 'Position')) ?: 'Position';
        $companyName = trim((string)($application['company_name'] ?? 'HR Team')) ?: 'HR Team';
        $esc = function ($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); };
        $listHtml = '<ul style="margin:12px 0 18px;padding-left:20px">';
        $items = array();
        foreach ($requirements as $row) {
            $label = trim((string)($row['document_label'] ?? 'Document')) ?: 'Document';
            $note = trim((string)($row['review_note'] ?? ''));
            $items[] = array('label'=>$label,'reason'=>$note);
            $listHtml .= '<li style="margin:7px 0"><strong>' . $esc($label) . '</strong>'
                . ($note !== '' ? '<br><span style="color:#6b7280">' . $esc($note) . '</span>' : '') . '</li>';
        }
        $listHtml .= '</ul>';
        $body = '<div style="font-family:Arial,sans-serif;color:#1f2937;line-height:1.6">'
            . '<p>Dear ' . $esc($candidateName) . ',</p>'
            . '<p>HR has reviewed your pre-offer documents for <strong>' . $esc($jobTitle) . '</strong> and needs an updated submission for the item(s) below:</p>'
            . $listHtml
            . ($hrNote !== '' ? '<div style="padding:12px 14px;background:#f8fafc;border:1px solid #e5e7eb;border-radius:6px;margin:14px 0"><strong>HR note</strong><br>' . nl2br($esc($hrNote)) . '</div>' : '')
            . '<p style="margin:22px 0"><a href="' . $esc($secureUploadUrl) . '" style="display:inline-block;padding:11px 18px;background:#4f46e5;color:#fff;text-decoration:none;border-radius:6px;font-weight:600">Update Documents</a></p>'
            . '<p>Please replace only the documents marked for correction and submit again for HR review.</p>'
            . '<p>Regards,<br>' . $esc($companyName) . ' HR Team</p></div>';
        $subject = 'Document Correction Required — ' . $jobTitle;
        $eventVersion = 'correction:' . (int)($case['id'] ?? 0) . ':' . date('YmdHis');
        $payload = array(
            'application_id'=>$applicationId,
            'candidate_id'=>$candidateId,
            'candidate_name'=>$candidateName,
            'job_title'=>$jobTitle,
            'secure_upload_url'=>$secureUploadUrl,
            'corrections'=>$items,
            'hr_note'=>$hrNote,
        );
        $key = hash('sha256', implode('|', array($brandId,'document_correction_required',$applicationId,$eventVersion,$recipient)));
        $id = $this->insertRow('hrms_recruitment_communication_outbox', array(
            'brand_id'=>$brandId,
            'event_type'=>'document_correction_required',
            'entity_type'=>'application',
            'entity_id'=>$applicationId,
            'application_id'=>$applicationId,
            'candidate_id'=>$candidateId,
            'event_version'=>$eventVersion,
            'recipient_type'=>'candidate',
            'recipient_email'=>$recipient,
            'template_version'=>1,
            'template_name_snapshot'=>'System — Document Correction Required',
            'subject_snapshot'=>$subject,
            'body_html_snapshot'=>$body,
            'event_payload_json'=>json_encode($payload),
            'idempotency_key'=>$key,
            'status'=>'pending',
            'scheduled_at'=>$this->now(),
            'next_attempt_at'=>$this->now(),
            'attempt_count'=>0,
            'max_attempts'=>3,
            'retry_delay_minutes'=>15,
            'is_manual'=>0,
            'created_by_user_id'=>$actorUserId > 0 ? $actorUserId : null,
            'created_at'=>$this->now(),
            'updated_at'=>$this->now(),
        ));
        if ($id <= 0) { throw new \RuntimeException('Unable to queue the document-correction email.'); }
        return $this->summary(array($id), array('pending'), array($id), 0);
    }

    public function retry($brandId, int $outboxId, int $actorUserId): array
    {
        $original = $this->get($brandId, $outboxId);
        if (empty($original)) { throw new \InvalidArgumentException('Communication attempt was not found.'); }
        if (!in_array((string)$original['status'], array('failed','suppressed','skipped','sent','cancelled'), true)) {
            throw new \InvalidArgumentException('Only completed, failed, skipped or suppressed communications can be resent.');
        }
        $recipient = strtolower(trim((string)($original['recipient_email'] ?? '')));
        if (!filter_var($recipient,FILTER_VALIDATE_EMAIL) && (string)($original['recipient_type'] ?? '')==='candidate' && (int)($original['application_id'] ?? 0)>0) {
            $current=$this->hydratePayload($brandId,'application',(int)$original['application_id'],array());
            $recipient=strtolower(trim((string)($current['candidate_email'] ?? '')));
        }
        if (!filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('The original recipient is missing or invalid. Update the candidate record before retrying.');
        }
        $key = hash('sha256', implode('|', array($brandId, 'resend', $outboxId, microtime(true), bin2hex(random_bytes(8)))));
        $id = $this->insertRow('hrms_recruitment_communication_outbox', array(
            'brand_id'=>$brandId,'event_type'=>(string)$original['event_type'],'entity_type'=>(string)$original['entity_type'],
            'entity_id'=>(int)$original['entity_id'],'application_id'=>$original['application_id'] ?: null,'candidate_id'=>$original['candidate_id'] ?: null,
            'event_version'=>'resend:' . $outboxId . ':' . date('YmdHis'),'recipient_type'=>(string)$original['recipient_type'],
            'recipient_email'=>$recipient,'cc_json'=>$original['cc_json'] ?: null,'bcc_json'=>$original['bcc_json'] ?: null,
            'template_id'=>$original['template_id'] ?: null,'template_version'=>(int)$original['template_version'],
            'template_name_snapshot'=>$original['template_name_snapshot'],'subject_snapshot'=>$original['subject_snapshot'],
            'body_html_snapshot'=>$original['body_html_snapshot'],'event_payload_json'=>$original['event_payload_json'],
            'idempotency_key'=>$key,'status'=>'pending','scheduled_at'=>$this->now(),'next_attempt_at'=>$this->now(),
            'max_attempts'=>max(1,(int)$original['max_attempts']),'retry_delay_minutes'=>max(1,(int)$original['retry_delay_minutes']),
            'resend_of_id'=>$outboxId,'is_manual'=>1,'created_by_user_id'=>$actorUserId>0?$actorUserId:null,
            'created_at'=>$this->now(),'updated_at'=>$this->now(),
        ));
        if ($id <= 0) { throw new \RuntimeException('Unable to queue the communication resend.'); }
        return $this->summary(array($id), array('pending'), array($id), 0);
    }

    public function processOutboxIds(array $ids): array
    {
        $results = array();
        foreach (array_values(array_unique(array_map('intval', $ids))) as $id) {
            if ($id <= 0) { continue; }
            $results[] = $this->processOne($id);
        }
        return $this->deliverySummary($results);
    }

    /** Brand-scoped queue diagnostics; no SMTP traffic and no sensitive message bodies. */
    public function health($brandId): array
    {
        $this->requireSchema();
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '') { throw new \InvalidArgumentException('A valid HRMS company is required.'); }
        $rows=$this->fetchAll('SELECT status,COUNT(*) total FROM hrms_recruitment_communication_outbox WHERE brand_id=? GROUP BY status',array($brandId));
        $counts=array('pending'=>0,'retrying'=>0,'sending'=>0,'sent'=>0,'failed'=>0,'skipped'=>0,'disabled'=>0,'suppressed'=>0,'cancelled'=>0);
        foreach ($rows as $r) { $counts[(string)$r['status']]=(int)$r['total']; }
        $last=$this->fetchOne('SELECT MAX(last_attempt_at) latest_attempt, MIN(CASE WHEN status IN (\'pending\',\'retrying\') THEN scheduled_at END) oldest_queued FROM hrms_recruitment_communication_outbox WHERE brand_id=?',array($brandId));
        $uncertain=$this->fetchOne("SELECT COUNT(*) total FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND status='failed' AND failure_reason LIKE 'Delivery outcome unknown:%'",array($brandId));
        $failures=$this->fetchAll("SELECT id,event_type,status,LEFT(COALESCE(failure_reason,''),350) failure_reason,updated_at FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND status IN ('failed','suppressed','disabled') ORDER BY updated_at DESC,id DESC LIMIT 8",array($brandId));
        return array('counts'=>$counts,'last_transport_attempt'=>$last['latest_attempt'] ?? null,
            'oldest_queued'=>$last['oldest_queued'] ?? null,
            'delivery_outcome_unknown'=>(int)($uncertain['total'] ?? 0),
            'recent_delivery_issues'=>$failures,
            'scheduler_token_configured'=>trim((string)getenv('HRMS_RECRUITMENT_SCHEDULER_TOKEN'))!=='',
            'worker_status'=>'Not verifiable from HTTP; check the external cron scheduler and host SMTP logs.');
    }

    public function processDue($brandId = 0, int $limit = 50): array
    {
        // Recover abandoned attempts before processing due work. Do not send again:
        // SMTP may have accepted the email immediately before the worker stopped.
        $recovered = $this->reconcileStaleSending($brandId);
        $limit = max(1, min(200, $limit));
        $params = array($this->now(), $this->now());
        $brandSql = '';
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '') { $brandSql = ' AND brand_id=?'; $params[] = $brandId; }
        $rows = $this->fetchAll(
            "SELECT id FROM hrms_recruitment_communication_outbox
             WHERE status IN ('pending','retrying') AND scheduled_at<=?
               AND (next_attempt_at IS NULL OR next_attempt_at<=?) {$brandSql}
             ORDER BY scheduled_at,id LIMIT {$limit}",
            $params
        );
        $ids = array(); foreach ($rows as $row) { $ids[] = (int)$row['id']; }
        $summary = $this->processOutboxIds($ids);
        $summary['delivery_outcome_unknown'] = $recovered;
        return $summary;
    }

    /**
     * A stopped worker can strand a row at "sending". Outcome is unknown, so
     * mark it failed for manual reconciliation, never silently requeue/resend.
     * The existing manual Resend action remains available after SMTP log review.
     */
    public function reconcileStaleSending($brandId = 0, int $ageMinutes = 30, int $limit = 200): int
    {
        $ageMinutes = max(30, $ageMinutes);
        $limit = max(1, min(200, $limit));
        $cutoff = date('Y-m-d H:i:s', time() - $ageMinutes * 60);
        $params = array($cutoff);
        $brandSql = '';
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '') { $brandSql = ' AND brand_id=?'; $params[] = $brandId; }
        $reason = 'Delivery outcome unknown: the SMTP worker stopped before confirmation. Check SMTP logs before manually resending; the email may already have been delivered.';
        $this->beginTransaction();
        try {
            $rows = $this->fetchAll(
                "SELECT id,brand_id,attempt_count FROM hrms_recruitment_communication_outbox
                 WHERE status='sending' AND COALESCE(last_attempt_at,updated_at,created_at)<=? {$brandSql}
                 ORDER BY COALESCE(last_attempt_at,updated_at,created_at),id LIMIT {$limit} FOR UPDATE",
                $params
            );
            foreach ($rows as $row) {
                $this->executeStatement(
                    "UPDATE hrms_recruitment_communication_attempts
                     SET status='failed',failure_reason=?,completed_at=?
                     WHERE brand_id=? AND outbox_id=? AND attempt_no=? AND status='sending'",
                    array($reason, $this->now(), \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''), (int)$row['id'], (int)$row['attempt_count'])
                );
                $this->updateRows('hrms_recruitment_communication_outbox', array(
                    'status'=>'failed','failure_reason'=>$reason,'next_attempt_at'=>null,'updated_at'=>$this->now(),
                ), array('brand_id'=>\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),'id'=>(int)$row['id'],'status'=>'sending'));
            }
            $this->commitTransaction();
            return count($rows);
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }
    }

    public function historyForApplication($brandId, int $applicationId): array
    {
        return $this->fetchAll(
            "SELECT o.*, (SELECT COUNT(*) FROM hrms_recruitment_communication_attempts a WHERE a.outbox_id=o.id) attempt_total
             FROM hrms_recruitment_communication_outbox o
             WHERE o.brand_id=? AND o.application_id=?
             ORDER BY o.created_at DESC,o.id DESC LIMIT 300",
            array($brandId, $applicationId)
        );
    }

    public function get($brandId, int $outboxId): array
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || $outboxId <= 0) { return array(); }
        $row = $this->fetchOne('SELECT * FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND id=? LIMIT 1', array($brandId,$outboxId));
        if (!empty($row)) {
            $row['attempts'] = $this->fetchAll('SELECT * FROM hrms_recruitment_communication_attempts WHERE brand_id=? AND outbox_id=? ORDER BY attempt_no,id', array($brandId,$outboxId));
        }
        return $row;
    }

    public function latestForEntityRecipient($brandId,string $entityType,int $entityId,string $recipient): array
    {
        return $this->fetchOne(
            'SELECT * FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND entity_type=? AND entity_id=? AND recipient_email=? ORDER BY id DESC LIMIT 1',
            array($brandId,$entityType,$entityId,strtolower(trim($recipient)))
        );
    }

    public function cancelPendingForEntityEvent($brandId, string $entityType, int $entityId, string $eventType, string $reason): void
    {
        $this->executeStatement(
            "UPDATE hrms_recruitment_communication_outbox SET status='cancelled',failure_reason=?,next_attempt_at=NULL,updated_at=?
             WHERE brand_id=? AND entity_type=? AND entity_id=? AND event_type=? AND status IN ('pending','retrying')",
            array(substr($reason,0,600),$this->now(),$brandId,$entityType,$entityId,$eventType)
        );
    }

    private function processOne(int $id): array
    {
        $this->beginTransaction();
        try {
            $row = $this->fetchOne('SELECT * FROM hrms_recruitment_communication_outbox WHERE id=? FOR UPDATE', array($id));
            if (empty($row) || !in_array((string)$row['status'], array('pending','retrying'), true)) {
                $this->commitTransaction();
                return array('id'=>$id,'status'=>(string)($row['status'] ?? 'missing'));
            }
            if ((string)$row['scheduled_at'] > $this->now() || (!empty($row['next_attempt_at']) && (string)$row['next_attempt_at'] > $this->now())) {
                $this->commitTransaction();
                return array('id'=>$id,'status'=>'scheduled');
            }
            if ($this->isDeprecatedCandidateEvent($row)) {
                $reason='Cancelled by the simplified Recruitment candidate milestone email policy.';
                $this->updateRows('hrms_recruitment_communication_outbox', array(
                    'status'=>'cancelled','next_attempt_at'=>null,'failure_reason'=>$reason,'updated_at'=>$this->now(),
                ), array('id'=>$id));
                $this->commitTransaction();
                return array('id'=>$id,'status'=>'cancelled','success'=>false,'message'=>$reason);
            }
            $attemptNo = (int)$row['attempt_count'] + 1;
            $this->updateRows('hrms_recruitment_communication_outbox', array('status'=>'sending','attempt_count'=>$attemptNo,'last_attempt_at'=>$this->now(),'updated_at'=>$this->now()), array('id'=>$id));
            $attemptId = $this->insertRow('hrms_recruitment_communication_attempts', array(
                'brand_id'=>\App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),'outbox_id'=>$id,'attempt_no'=>$attemptNo,'status'=>'sending',
                'started_at'=>$this->now(),'created_at'=>$this->now(),
            ));
            $this->commitTransaction();
        } catch (\Throwable $e) {
            $this->rollbackTransaction();
            throw $e;
        }

        $transport = new RecruitmentCommunicationService($this->db);
        try {
            $attachments = $this->snapshotAttachments($row);
            $result = $transport->deliverSnapshot(
                (string)$row['recipient_email'],
                (string)$row['subject_snapshot'],
                (string)$row['body_html_snapshot'],
                $this->decodeAddressJson($row['cc_json'] ?? null),
                $this->decodeAddressJson($row['bcc_json'] ?? null),
                $attachments
            );
        } catch (\Throwable $e) {
            $result = array(
                'success'=>false,
                'message'=>$e->getMessage(),
                'from_email'=>null,
                'reply_to_email'=>null,
                'transport_source'=>'codeigniter_email_smtp',
                'smtp_debug'=>$e->getMessage(),
            );
        }
        $success = !empty($result['success']);
        $message = substr((string)($result['message'] ?? ($success ? 'Sent.' : 'Delivery failed.')), 0, 600);
        $maxAttempts = max(1, (int)$row['max_attempts']);
        $attemptNo = (int)$row['attempt_count'] + 1;
        $status = $success ? 'sent' : ($attemptNo < $maxAttempts ? 'retrying' : 'failed');
        $next = $status === 'retrying' ? date('Y-m-d H:i:s', time() + max(1,(int)$row['retry_delay_minutes']) * 60) : null;
        $provider = json_encode(array(
            'transport_source'=>$result['transport_source'] ?? null,
            'from_email'=>$result['from_email'] ?? null,
            'reply_to_email'=>$result['reply_to_email'] ?? null,
            'message'=>$message,
        ));
        $this->updateRows('hrms_recruitment_communication_attempts', array(
            'status'=>$success?'sent':'failed','provider_response'=>$provider,'failure_reason'=>$success?null:$message,'completed_at'=>$this->now(),
        ), array('id'=>$attemptId,'outbox_id'=>$id));
        $this->updateRows('hrms_recruitment_communication_outbox', array(
            'status'=>$status,'next_attempt_at'=>$next,'sent_at'=>$success?$this->now():null,
            'failure_reason'=>$success?null:$message,'provider_response'=>$provider,'updated_at'=>$this->now(),
        ), array('id'=>$id));
        $transport->recordDelivery(
            \App\Services\HRMS\FactorOrganizationKey::id($row['brand_id'] ?? ''),
            (int)($row['created_by_user_id'] ?? 0),
            'recruitment_' . (string)$row['entity_type'],
            (int)$row['entity_id'],
            (string)$row['recipient_email'],
            (string)$row['subject_snapshot'],
            $result,
            array('outbox_id'=>$id,'event_type'=>$row['event_type'],'event_version'=>$row['event_version'],'recipient_type'=>$row['recipient_type'],'attempt_no'=>$attemptNo)
        );
        return array('id'=>$id,'status'=>$status,'success'=>$success,'message'=>$message);
    }

    private function snapshotAttachments(array $row): array
    {
        $payload = json_decode((string)($row['event_payload_json'] ?? ''), true);
        if (!is_array($payload) || empty($payload['attachments']) || !is_array($payload['attachments'])) {
            return array();
        }
        $resolved = array();
        $preOfferStorage = null;
        $offerStorage = null;
        foreach ($payload['attachments'] as $attachment) {
            if (!is_array($attachment)) { continue; }
            $kind = trim((string)($attachment['kind'] ?? ''));
            $storagePath = trim((string)($attachment['storage_path'] ?? ''));
            if ($storagePath === '') { continue; }
            $absolute = '';
            if ($kind === 'pre_offer_loi') {
                if (!$preOfferStorage) { $preOfferStorage = new PreOfferDocumentStorage(); }
                $absolute = $preOfferStorage->resolve($storagePath);
            } elseif ($kind === 'manual_offer_pdf') {
                if (!$offerStorage) { $offerStorage = new OfferDocumentService(); }
                try {
                    $file = $offerStorage->resolve($storagePath);
                    $absolute = (string) ($file['absolute_path'] ?? '');
                } catch (\Throwable $e) {
                    $absolute = '';
                }
            }
            if ($absolute === '' || !is_file($absolute)) {
                throw new \RuntimeException('Required email attachment is unavailable.');
            }
            $expectedHash = strtolower(trim((string)($attachment['sha256'] ?? '')));
            if ($expectedHash !== '') {
                $actualHash = strtolower((string)hash_file('sha256', $absolute));
                if (!hash_equals($expectedHash, $actualHash)) {
                    throw new \RuntimeException('Required email attachment failed integrity verification.');
                }
            }
            $resolved[] = array(
                'path'=>$absolute,
                'name'=>(string)($attachment['name'] ?? basename($absolute)),
                'mime'=>(string)($attachment['mime'] ?? 'application/octet-stream'),
            );
        }
        return $resolved;
    }

    private function isDeprecatedCandidateEvent(array $row): bool
    {
        if ((string)($row['recipient_type'] ?? '') !== 'candidate') {
            return false;
        }
        return in_array((string)($row['event_type'] ?? ''), array(
            'application_stage_changed',
            'screening_requested',
            'selected',
            'offer_approved',
            'onboarding_started',
            'document_request',
            'acknowledgement_request',
            'employee_created',
        ), true);
    }

    private function hydratePayload($brandId, string $entityType, int $entityId, array $payload): array
    {
        $base = array();
        if ($entityType === 'application') {
            $base = $this->fetchOne(
                "SELECT a.id application_id,a.candidate_id,a.job_id,a.application_status,c.display_name candidate_name,
                        c.first_name candidate_first_name,c.email candidate_email,c.mobile candidate_mobile,
                        j.job_title,j.branch_id,j.department_id,j.employment_type,b.name company_name,
                        rec.display_name recruiter_name,rec.work_email recruiter_email
                 FROM hrms_recruitment_applications a
                 INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
                 INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
                 INNER JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands b ON b.brand_id = a.brand_id
                 LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
                 WHERE a.brand_id=? AND a.id=? LIMIT 1",
                array($brandId,$entityId)
            );
        } elseif ($entityType === 'interview') {
            $base = $this->fetchOne(
                "SELECT i.*,i.id interview_id,a.id application_id,a.candidate_id,a.application_status,
                        c.display_name candidate_name,c.first_name candidate_first_name,c.email candidate_email,c.mobile candidate_mobile,
                        j.job_title,j.branch_id,j.department_id,j.employment_type,b.name company_name,
                        rec.display_name recruiter_name,rec.work_email recruiter_email
                 FROM hrms_recruitment_interviews i
                 INNER JOIN hrms_recruitment_applications a ON a.id=i.application_id AND a.brand_id=i.brand_id
                 INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
                 INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
                 INNER JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands b ON b.brand_id = i.brand_id
                 LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
                 WHERE i.brand_id=? AND i.id=? LIMIT 1",
                array($brandId,$entityId)
            );
            if (!isset($payload['panelists'])) {
                $payload['panelists'] = $this->fetchAll(
                    "SELECT u.id,u.display_name,u.work_email FROM hrms_recruitment_interview_panelists p
                     INNER JOIN hrms_users u ON u.id=p.user_id AND u.brand_id=p.brand_id
                     WHERE p.brand_id=? AND p.interview_id=? AND p.status<>'removed' ORDER BY p.id",
                    array($brandId,$entityId)
                );
            }
        } elseif ($entityType === 'offer') {
            $base = $this->fetchOne(
                "SELECT o.*,o.id offer_id,a.id application_id,a.candidate_id,c.display_name candidate_name,
                        c.first_name candidate_first_name,c.email candidate_email,c.mobile candidate_mobile,
                        j.job_title,j.branch_id,j.department_id,j.employment_type,b.name company_name,
                        rec.display_name recruiter_name,rec.work_email recruiter_email
                 FROM hrms_recruitment_offers o
                 INNER JOIN hrms_recruitment_applications a ON a.id=o.application_id AND a.brand_id=o.brand_id
                 INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
                 INNER JOIN hrms_recruitment_jobs j ON j.id=a.job_id AND j.brand_id=a.brand_id
                 INNER JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands b ON b.brand_id = o.brand_id
                 LEFT JOIN hrms_users rec ON rec.id=j.recruiter_user_id AND rec.brand_id=j.brand_id
                 WHERE o.brand_id=? AND o.id=? LIMIT 1",
                array($brandId,$entityId)
            );
        } elseif ($entityType === 'onboarding') {
            $base = $this->fetchOne(
                "SELECT o.*,o.id onboarding_id,a.id application_id,a.candidate_id,c.display_name candidate_name,
                        c.first_name candidate_first_name,c.email candidate_email,c.mobile candidate_mobile,
                        j.job_title,j.branch_id,j.department_id,j.employment_type,b.name company_name,
                        hr.display_name recruiter_name,hr.work_email recruiter_email
                 FROM hrms_onboarding_records o
                 INNER JOIN hrms_recruitment_applications a ON a.id=o.application_id AND a.brand_id=o.brand_id
                 INNER JOIN hrms_recruitment_candidates c ON c.id=a.candidate_id AND c.brand_id=a.brand_id
                 INNER JOIN hrms_recruitment_jobs j ON j.id=o.job_id AND j.brand_id=o.brand_id
                 INNER JOIN " . \App\Services\HRMS\Authorization\FactorSchema::name() . ".brands b ON b.brand_id = o.brand_id
                 LEFT JOIN hrms_users hr ON hr.id=o.hr_owner_user_id AND hr.brand_id=o.brand_id
                 WHERE o.brand_id=? AND o.id=? LIMIT 1",
                array($brandId,$entityId)
            );
        }
        $merged = array_merge($base, $payload);
        $merged['company_name'] = (string)($merged['company_name'] ?? 'HR Team');
        $merged['candidate_first_name'] = (string)($merged['candidate_first_name'] ?? strtok((string)($merged['candidate_name'] ?? 'Candidate'), ' '));
        $merged['application_stage'] = (string)($merged['application_stage'] ?? $merged['application_status'] ?? '');
        if (!empty($merged['interview_at'])) {
            $time = strtotime((string)$merged['interview_at']);
            if ($time !== false) {
                $merged['interview_date'] = $merged['interview_date'] ?? date('d M Y', $time);
                $merged['interview_time'] = $merged['interview_time'] ?? date('h:i A', $time);
            }
        }
        $merged['interview_timezone'] = (string)($merged['interview_timezone'] ?? $merged['timezone'] ?? 'Asia/Kolkata');
        $merged['interview_mode'] = (string)($merged['interview_mode'] ?? $merged['mode'] ?? '');
        $merged['interview_location'] = (string)($merged['interview_location'] ?? $merged['meeting_link'] ?? $merged['location'] ?? '');
        return $merged;
    }

    private function templateForEvent($brandId, string $eventType): array
    {
        return $this->fetchOne(
            "SELECT * FROM hrms_recruitment_communication_templates
             WHERE brand_id=? AND event_key=? AND status<>'archived'
             ORDER BY is_default DESC,id DESC LIMIT 1",
            array($brandId,$eventType)
        );
    }

    private function recipients(array $template, array $payload): array
    {
        if (empty($template)) { return array(); }
        $out = array();
        if (empty($template['internal_only']) && !empty($template['candidate_email_enabled'])) {
            $candidateEmail = (string)($payload['candidate_email'] ?? $payload['email'] ?? '');
            if (filter_var($candidateEmail, FILTER_VALIDATE_EMAIL)) {
                $out[] = array('type'=>'candidate','email'=>$candidateEmail,'name'=>(string)($payload['candidate_name'] ?? 'Candidate'));
            }
        }
        if (!empty($template['panel_email_enabled'])) {
            foreach ((array)($payload['panelists'] ?? array()) as $panelist) {
                $panelEmail = (string)($panelist['work_email'] ?? $panelist['email'] ?? '');
                if (filter_var($panelEmail, FILTER_VALIDATE_EMAIL)) {
                    $out[] = array('type'=>'panelist','email'=>$panelEmail,'name'=>(string)($panelist['display_name'] ?? 'Interviewer'));
                }
            }
        }
        if (!empty($template['recruiter_email_enabled'])) {
            $recruiterEmail = (string)($payload['recruiter_email'] ?? '');
            if (filter_var($recruiterEmail, FILTER_VALIDATE_EMAIL)) {
                $out[] = array('type'=>'recruiter','email'=>$recruiterEmail,'name'=>(string)($payload['recruiter_name'] ?? 'Recruiter'));
            }
        }
        $deduped = array();
        foreach ($out as $row) {
            $normalizedEmail = strtolower(trim((string)$row['email']));
            // One event/template snapshot must produce at most one message for a
            // mailbox, even when the same person is both panelist and recruiter.
            $key = $normalizedEmail !== '' ? $normalizedEmail : (string)$row['type'];
            $deduped[$key] = $row;
        }
        return array_values($deduped);
    }

    private function filtersMatch(array $template, array $payload): bool
    {
        $checks = array(
            'stage_filter_json' => (string)($payload['application_stage'] ?? $payload['application_status'] ?? ''),
            'job_filter_json' => (string)($payload['job_id'] ?? ''),
            'branch_filter_json' => (string)($payload['branch_id'] ?? ''),
            'employment_type_filter_json' => (string)($payload['employment_type'] ?? ''),
        );
        foreach ($checks as $field => $actual) {
            $raw = trim((string)($template[$field] ?? ''));
            if ($raw === '') { continue; }
            $allowed = json_decode($raw, true);
            if (!is_array($allowed)) { return false; }
            $values = array_map('strval', $allowed);
            if (!in_array($actual, $values, true)) { return false; }
        }
        return true;
    }

    /** Interviewer-facing interview email (assignment, change, cancellation, reminder). */
    private function renderPanelInterviewMessage(string $eventType, array $p): array
    {
        $e = function ($v) { return htmlspecialchars(trim((string)$v), ENT_QUOTES, 'UTF-8'); };
        $candidate = trim((string)($p['candidate_name'] ?? 'the candidate'));
        $job = trim((string)($p['job_title'] ?? 'the open role'));
        $round = trim((string)($p['round_name'] ?? 'Interview'));
        $when = trim(((string)($p['interview_date'] ?? '')) . ' ' . ((string)($p['interview_time'] ?? '')) . ' (' . ((string)($p['interview_timezone'] ?? '')) . ')');
        $mode = ucfirst(trim((string)($p['interview_mode'] ?? '')));
        $where = trim((string)($p['interview_location'] ?? ''));
        $whereHtml = $e($where);
        if (preg_match('#^https://#i', $where) && filter_var($where, FILTER_VALIDATE_URL)) {
            $whereHtml = '<a href="' . $e($where) . '">' . $e($where) . '</a>';
        }
        $link = function_exists('base_url') ? base_url('hrms/admin#my-interviews') : '';
        $name = trim((string)($p['recipient_name'] ?? '')) !== '' ? trim((string)$p['recipient_name']) : 'Interviewer';
        $intro = array(
            'interview_scheduled'   => 'You have been assigned as an interviewer for the following interview.',
            'interview_rescheduled' => 'An interview you are assigned to has been rescheduled. Please note the new time.',
            'interview_cancelled'   => 'An interview you were assigned to has been cancelled.',
            'interview_reminder'    => 'This is a reminder about an upcoming interview you are assigned to.',
        );
        $subjectPrefix = array(
            'interview_scheduled'   => 'Interview assigned',
            'interview_rescheduled' => 'Interview rescheduled',
            'interview_cancelled'   => 'Interview cancelled',
            'interview_reminder'    => 'Interview reminder',
        );
        $body = '<p>Dear ' . $e($name) . ',</p><p>' . $e($intro[$eventType]) . '</p>'
            . '<p><strong>' . $e($round) . '</strong> with <strong>' . $e($candidate) . '</strong> for ' . $e($job) . '</p>'
            . '<p>When: ' . $e($when) . '<br>Mode: ' . $e($mode) . ($where !== '' ? '<br>Link / location: ' . $whereHtml : '') . '</p>';
        if ($eventType === 'interview_cancelled' && trim((string)($p['cancel_reason'] ?? '')) !== '') {
            $body .= '<p>Reason: ' . $e($p['cancel_reason']) . '</p>';
        }
        if ($eventType !== 'interview_cancelled' && $link !== '') {
            $body .= '<p>After the interview, submit your feedback from <a href="' . $e($link) . '">My Interviews</a> in HRMS.</p>';
        }
        $body .= '<p>Regards,<br>' . $e($p['company_name'] ?? 'HR Team') . '</p>';
        return array(
            'subject' => $subjectPrefix[$eventType] . ' - ' . $candidate . ' (' . $job . ')',
            'body_html' => $body,
            'missing_fields' => array(),
        );
    }
    private function renderTemplate(array $template, string $eventType, array $payload): array
    {
        $allowed = array_keys($this->registry->communicationFields($eventType));
        $sanitizer = new RichTextSanitizer();
        $subject = $sanitizer->sanitizeSubject((string)($template['subject'] ?? ''), $allowed, 240);
        $body = $sanitizer->sanitize((string)($template['body_html'] ?? ''), $allowed, array('max_length'=>300000,'required_message'=>'Communication template body is required.'));
        $rawHtml = array('offer_letter','offer_action','onboarding_link','acknowledgement_link');
        foreach ($allowed as $field) {
            $value = (string)($payload[$field] ?? '');
            $bodyValue = in_array($field, $rawHtml, true) ? $value : htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            $body = str_replace('{{' . $field . '}}', $bodyValue, $body);
            $subject = str_replace('{{' . $field . '}}', trim(strip_tags($value)), $subject);
        }
        preg_match_all('/{{\s*([a-zA-Z0-9_]+)\s*}}/', $subject . '\n' . $body, $matches);
        return array('subject'=>trim($subject),'body_html'=>$body,'missing_fields'=>array_values(array_unique($matches[1] ?? array())));
    }

    private function scheduledAt(array $template, array $payload): string
    {
        $override = trim((string)($payload['_scheduled_at'] ?? ''));
        if ($override !== '' && strtotime($override) !== false) { return date('Y-m-d H:i:s', strtotime($override)); }
        $delay = max(0, min(525600, (int)($template['delay_minutes'] ?? 0)));
        return date('Y-m-d H:i:s', time() + $delay * 60);
    }

    private function validAddressJson($value): ?string
    {
        $addresses = $this->decodeAddressJson($value);
        return empty($addresses) ? null : json_encode($addresses);
    }

    private function decodeAddressJson($value): array
    {
        $raw = is_array($value) ? $value : json_decode((string)$value, true);
        if (!is_array($raw)) { return array(); }
        $out = array(); foreach ($raw as $address) { $address = strtolower(trim((string)$address)); if (filter_var($address,FILTER_VALIDATE_EMAIL)) { $out[$address]=true; } }
        return array_keys($out);
    }

    private function summary(array $ids, array $statuses, array $processNow, int $duplicates): array
    {
        $counts = array_count_values($statuses);
        return array(
            'queued'=>(int)($counts['pending'] ?? 0),'sent'=>(int)($counts['sent'] ?? 0),'failed'=>(int)($counts['failed'] ?? 0),
            'retrying'=>(int)($counts['retrying'] ?? 0),'skipped'=>(int)($counts['skipped'] ?? 0),
            'suppressed'=>(int)($counts['suppressed'] ?? 0),'disabled'=>(int)($counts['disabled'] ?? 0),
            'duplicates'=>$duplicates,'outbox_ids'=>$ids,'process_now_ids'=>$processNow,
        );
    }

    private function deliverySummary(array $results): array
    {
        $counts = array(); foreach ($results as $row) { $status=(string)($row['status'] ?? 'unknown'); $counts[$status]=(int)($counts[$status] ?? 0)+1; }
        return array('processed'=>count($results),'sent'=>(int)($counts['sent'] ?? 0),'failed'=>(int)($counts['failed'] ?? 0),'retrying'=>(int)($counts['retrying'] ?? 0),'results'=>$results);
    }

    private function requireSchema(): void
    {
        if (!$this->tableExists('hrms_recruitment_communication_outbox') || !$this->tableExists('hrms_recruitment_communication_attempts')) {
            throw new \RuntimeException('Recruitment communication outbox migration is not installed.');
        }
    }
}
