<?php

namespace App\Services\HRMS\Recruitment;

use App\Models\HRMS\Recruitment\RecruitmentBaseModel;
use App\Services\HRMS\Support\RichTextSanitizer;

/** Recruitment outbound email transport using the canonical HRMS Recruitment SMTP configuration. */
class RecruitmentCommunicationService extends RecruitmentBaseModel
{
    public function __construct(?\mysqli $connection = null)
    {
        parent::__construct($connection);
    }

    /** Deliver an already-rendered immutable outbox snapshot. */
    public function deliverSnapshot(string $to, string $subject, string $body, array $cc = array(), array $bcc = array(), array $attachments = array()): array
    {
        return $this->sendHtmlEmail($to, $subject, $body, $cc, $bcc, $attachments);
    }

    /** Persist the compatibility email log used by existing Recruitment detail views. */
    public function recordDelivery($brandId, int $actorUserId, string $referenceType, int $referenceId, string $to, string $subject, array $result, array $context): int
    {
        return $this->logEmail($brandId, $actorUserId, $referenceType, $referenceId, $to, $subject, $result, $context);
    }

    public function sendOfferEmail($brandId, int $actorUserId, array $offer, string $actionUrl = ''): array
    {
        $to = trim((string)($offer['candidate_email'] ?? ''));
        if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Candidate email is missing or invalid.');
        }

        $candidate = trim((string)($offer['candidate_name'] ?? 'Candidate'));
        $job = trim((string)($offer['job_title'] ?? 'Position'));
        $generatedOfferLetter = (string)($offer['offer_letter_html'] ?? '');
        if (trim($generatedOfferLetter) === '') {
            throw new \InvalidArgumentException('Generate the offer letter before sending it.');
        }

        $actionBlock = '';
        if ($actionUrl !== '') {
            $safeActionUrl = htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8');
            $actionBlock = '<p style="margin:24px 0"><a href="' . $safeActionUrl
                . '" style="display:inline-block;padding:10px 16px;background:#4f46e5;color:#ffffff;text-decoration:none;border-radius:6px">Review and respond to offer</a></p>'
                . '<p style="font-size:12px">This secure link is personal, expiring, and can be used only for this offer version.</p>';
        }
        $template = $this->resolveCommunicationTemplate(
            $brandId,
            'offer_sent',
            'Offer Letter — ' . $job,
            '{{offer_letter}}{{offer_action}}',
            array(
                'candidate_name' => $candidate,
                'job_title' => $job,
                'joining_date' => (string)($offer['joining_date'] ?? ''),
                'offer_letter' => $generatedOfferLetter,
                'offer_action' => $actionBlock,
            ),
            array('offer_letter','offer_action')
        );
        $subject = $template['subject'];
        $body = $template['body_html'];

        $result = $this->sendHtmlEmail($to, $subject, $body);
        $attemptId = $this->logEmail($brandId, $actorUserId, 'recruitment_offer', (int)($offer['id'] ?? 0), $to, $subject, $result, array(
            'candidate_name' => $candidate,
            'job_title' => $job,
            'offer_version' => (int) ($offer['offer_version'] ?? 0),
            'snapshot_hash' => (string) ($offer['final_snapshot_hash'] ?? ''),
        ));
        $result['attempt_id'] = $attemptId;
        return $result;
    }

    /**
     * Best-effort interview notifications. Scheduling remains valid if mail transport
     * fails; each failure is written to hrms_talent_email_logs for follow-up.
     */
    public function sendInterviewNotifications($brandId, int $actorUserId, array $interview, string $eventType, string $onlyRecipient = ''): array
    {
        $eventType = strtolower(trim($eventType));
        if (!in_array($eventType, array('scheduled', 'rescheduled', 'cancelled'), true)) {
            $eventType = 'scheduled';
        }

        $candidateName = trim((string)($interview['candidate_name'] ?? 'Candidate'));
        $jobTitle = trim((string)($interview['job_title'] ?? 'Position'));
        $round = trim((string)($interview['round_name'] ?? 'Interview'));
        $when = trim((string)($interview['interview_at'] ?? ''));
        $endsAt = trim((string)($interview['interview_end_at'] ?? ''));
        $timezone = trim((string)($interview['timezone'] ?? 'Asia/Kolkata'));
        $mode = trim((string)($interview['mode'] ?? 'online'));
        $meetingLink = trim((string)($interview['meeting_link'] ?? ''));
        $location = trim((string)($interview['location'] ?? ''));
        $cancelReason = trim((string)($interview['cancel_reason'] ?? ''));

        $verb = $eventType === 'cancelled' ? 'Cancelled' : ($eventType === 'rescheduled' ? 'Rescheduled' : 'Scheduled');
        $subject = 'Interview ' . $verb . ' — ' . $jobTitle . ' — ' . $round;

        $details = '<p><strong>Candidate:</strong> ' . $this->e($candidateName) . '<br>'
            . '<strong>Position:</strong> ' . $this->e($jobTitle) . '<br>'
            . '<strong>Round:</strong> ' . $this->e($round) . '<br>'
            . '<strong>Starts:</strong> ' . $this->e($when ?: 'To be confirmed') . '<br>'
            . '<strong>Ends:</strong> ' . $this->e($endsAt ?: 'To be confirmed') . '<br>'
            . '<strong>Time zone:</strong> ' . $this->e($timezone) . '<br>'
            . '<strong>Mode:</strong> ' . $this->e(ucfirst($mode)) . '</p>';
        if ($meetingLink !== '') {
            $details .= '<p><strong>Meeting link:</strong> ' . $this->e($meetingLink) . '</p>';
        }
        if ($location !== '') {
            $details .= '<p><strong>Location:</strong> ' . $this->e($location) . '</p>';
        }
        if ($eventType === 'cancelled' && $cancelReason !== '') {
            $details .= '<p><strong>Cancellation reason:</strong> ' . nl2br($this->e($cancelReason)) . '</p>';
        }

        $candidateFallbackBody = '<div><p>Dear ' . $this->e($candidateName) . ',</p><p>Your interview has been <strong>'
            . strtolower($verb) . '</strong>.</p>' . $details . '<p>Regards,<br>HR Team</p></div>';
        $candidateTemplate = $this->resolveCommunicationTemplate(
            $brandId,
            'interview_' . $eventType,
            $subject,
            $candidateFallbackBody,
            array(
                'candidate_name' => $candidateName,
                'job_title' => $jobTitle,
                'round_name' => $round,
                'interview_at' => $when ?: 'To be confirmed',
                'interview_end_at' => $endsAt ?: 'To be confirmed',
                'timezone' => $timezone,
                'mode' => ucfirst($mode),
                'meeting_link' => $meetingLink,
                'location' => $location,
                'cancel_reason' => $cancelReason,
            )
        );
        $candidateSubject = $candidateTemplate['subject'];
        $candidateBody = $candidateTemplate['body_html'];
        $panelBody = '<div><p>Hello,</p><p>The following recruitment interview has been <strong>'
            . strtolower($verb) . '</strong>.</p>' . $details . '<p>Please use the HRMS interview workspace for the latest status and your scorecard.</p><p>Regards,<br>HR Team</p></div>';

        $recipients = array();
        $candidateEmail = trim((string)($interview['candidate_email'] ?? ''));
        if ($candidateEmail !== '' && filter_var($candidateEmail, FILTER_VALIDATE_EMAIL)) {
            $recipients[$candidateEmail] = array('type' => 'candidate', 'body' => $candidateBody, 'subject' => $candidateSubject);
        }
        foreach ((array)($interview['panelists'] ?? array()) as $panelist) {
            $email = trim((string)($panelist['work_email'] ?? ''));
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $recipients[$email] = array('type' => 'panelist', 'body' => $panelBody, 'subject' => $subject);
            }
        }
        $onlyRecipient = strtolower(trim($onlyRecipient));
        if ($onlyRecipient !== '') {
            foreach (array_keys($recipients) as $email) {
                if (strtolower($email) !== $onlyRecipient) {
                    unset($recipients[$email]);
                }
            }
        }

        $results = array();
        foreach ($recipients as $email => $meta) {
            try {
                $mailSubject = (string)($meta['subject'] ?? $subject);
                $result = $this->sendHtmlEmail($email, $mailSubject, (string)$meta['body']);
            } catch (\Throwable $e) {
                $result = array(
                    'success' => false,
                    'message' => $e->getMessage(),
                    'from_email' => null,
                    'reply_to_email' => null,
                    'transport_source' => 'codeigniter_email_smtp',
                    'smtp_debug' => $e->getMessage(),
                );
            }
            $mailSubject = (string)($meta['subject'] ?? $subject);
            $this->logEmail($brandId, $actorUserId, 'recruitment_interview', (int)($interview['id'] ?? 0), $email, $mailSubject, $result, array(
                'event_type' => $eventType,
                'recipient_type' => $meta['type'],
                'candidate_name' => $candidateName,
                'job_title' => $jobTitle,
                'round_name' => $round,
            ));
            $results[] = array(
                'recipient' => $email,
                'recipient_type' => $meta['type'],
                'success' => !empty($result['success']),
                'message' => (string)($result['message'] ?? ''),
            );
        }

        $sent = 0;
        foreach ($results as $result) {
            if (!empty($result['success'])) {
                $sent++;
            }
        }
        return array(
            'attempted' => count($results),
            'sent' => $sent,
            'failed' => count($results) - $sent,
            'results' => $results,
        );
    }

    public function sendApplicationStatusEmail($brandId, int $actorUserId, array $application, string $eventType, string $note = ''): array
    {
        $eventType = strtolower(trim($eventType));
        $labels = array(
            'shortlisted' => 'Application Shortlisted',
            'next_round' => 'Next Recruitment Step',
            'selected' => 'Selection Update',
            'rejected' => 'Application Update',
        );
        if (!isset($labels[$eventType])) {
            throw new \InvalidArgumentException('Choose shortlisted, next round, selected, or rejected communication.');
        }
        $status = (string) ($application['application_status'] ?? '');
        $allowedStatus = array(
            'shortlisted' => array('shortlisted','assessment','interview_scheduled','interview_completed','final_review','selected'),
            'next_round' => array('assessment','interview_scheduled','interview_completed','final_review'),
            'selected' => array('selected','offered','offer_accepted','onboarding','hired'),
            'rejected' => array('rejected'),
        );
        if (!in_array($status, $allowedStatus[$eventType], true)) {
            throw new \InvalidArgumentException('The application stage does not support this candidate communication.');
        }
        $to = trim((string) ($application['email'] ?? $application['candidate_email'] ?? ''));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Candidate email is missing or invalid.');
        }
        $candidate = trim((string) ($application['candidate_name'] ?? 'Candidate'));
        $job = trim((string) ($application['job_title'] ?? 'Position'));
        $note = trim($note);
        $defaultMessages = array(
            'shortlisted' => 'Your application has been shortlisted for the next stage of our recruitment process.',
            'next_round' => 'Your application is progressing to the next recruitment step. Our team will share or confirm the schedule separately.',
            'selected' => 'We are pleased to confirm that your application has been selected. Formal offer details remain governed by the HRMS offer workflow.',
            'rejected' => 'Thank you for your interest and time. We will not be progressing this application further.',
        );
        $message = $note !== '' ? $note : $defaultMessages[$eventType];
        $fallbackBody = '<div><p>Dear ' . $this->e($candidate) . ',</p><p>' . nl2br($this->e($message))
            . '</p><p><strong>Position:</strong> ' . $this->e($job) . '</p><p>Regards,<br>HR Team</p></div>';
        $template = $this->resolveCommunicationTemplate(
            $brandId,
            'application_' . $eventType,
            $labels[$eventType] . ' — ' . $job,
            $fallbackBody,
            array('candidate_name' => $candidate, 'job_title' => $job, 'message' => $message)
        );
        $result = $this->sendHtmlEmail($to, $template['subject'], $template['body_html']);
        $attemptId = $this->logEmail(
            $brandId,
            $actorUserId,
            'recruitment_application',
            (int) ($application['id'] ?? 0),
            $to,
            $template['subject'],
            $result,
            array('event_type' => $eventType, 'application_status' => $status, 'candidate_name' => $candidate, 'job_title' => $job, 'message_override' => $note)
        );
        return array(
            'success' => !empty($result['success']),
            'attempt_id' => $attemptId,
            'recipient' => $to,
            'event_type' => $eventType,
            'message' => (string) ($result['message'] ?? ''),
        );
    }


    /**
     * Resolve the active default Recruitment communication template for an event.
     * Falls back to the workflow-provided subject/body when Setup has no template.
     * Template placeholders use {{token_name}} syntax.
     */
    private function resolveCommunicationTemplate(
        $brandId,
        string $eventKey,
        string $fallbackSubject,
        string $fallbackBody,
        array $tokens,
        array $rawHtmlKeys = array()
    ): array {
        $eventKey = strtolower(trim($eventKey));
        $registry = new RecruitmentTemplateFieldRegistry();
        $allowedFields = array_keys($registry->communicationFields($eventKey));
        foreach ($rawHtmlKeys as $rawField) {
            if (!in_array((string) $rawField, $allowedFields, true)) {
                $allowedFields[] = (string) $rawField;
            }
        }

        $subject = $fallbackSubject;
        $body = $fallbackBody;
        $configured = false;

        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) !== '' && $eventKey !== '' && $this->tableExists('hrms_recruitment_communication_templates')) {
            $row = $this->fetchOne(
                "SELECT subject, body_html
                 FROM hrms_recruitment_communication_templates
                 WHERE brand_id = ? AND event_key = ? AND status = 'active'
                 ORDER BY is_default DESC, id DESC
                 LIMIT 1",
                array($brandId, $eventKey)
            );
            if (!empty($row)) {
                if (trim((string) ($row['subject'] ?? '')) !== '') {
                    $subject = (string) $row['subject'];
                }
                if (trim((string) ($row['body_html'] ?? '')) !== '') {
                    $body = (string) $row['body_html'];
                }
                $configured = true;
            }
        }

        $sanitizer = new RichTextSanitizer();
        try {
            $subject = $sanitizer->sanitizeSubject($subject, $allowedFields, 240);
            $body = $sanitizer->sanitize(
                $body,
                $allowedFields,
                array('max_length' => 300000, 'required_message' => 'Communication template body is required.')
            );
        } catch (\Throwable $templateError) {
            // A bad configured template must not invalidate an already-approved
            // interview, selection or offer workflow. Fall back to the governed
            // workflow content; Setup will still reject the same template on save.
            if (!$configured) {
                throw $templateError;
            }
            $subject = $sanitizer->sanitizeSubject($fallbackSubject, $allowedFields, 240);
            $body = $sanitizer->sanitize(
                $fallbackBody,
                $allowedFields,
                array('max_length' => 300000, 'required_message' => 'Communication fallback body is required.')
            );
        }

        foreach ($tokens as $key => $value) {
            $token = '{{' . $key . '}}';
            $raw = in_array((string) $key, $rawHtmlKeys, true);
            $bodyValue = $raw ? (string) $value : $this->e((string) $value);
            $body = str_replace($token, $bodyValue, $body);
            $subject = str_replace($token, trim(strip_tags((string) $value)), $subject);
        }

        return array(
            'subject' => trim($subject) !== '' ? trim($subject) : $fallbackSubject,
            'body_html' => trim($body) !== '' ? $body : $fallbackBody,
        );
    }

    private function sendHtmlEmail(string $to, string $subject, string $body, array $cc = array(), array $bcc = array(), array $attachments = array()): array
    {
        $cfg = new \Config\HRMSRecruitmentEmail();
        $fromEmail = trim((string)($cfg->fromEmail ?? ''));
        $fromName = trim((string)($cfg->fromName ?? 'HR Team'));
        $replyEmail = trim((string)($cfg->replyToEmail ?? $fromEmail));
        $replyName = trim((string)($cfg->replyToName ?? $fromName));
        if ($fromEmail === '' || trim((string)($cfg->SMTPUser ?? '')) === '' || trim((string)($cfg->SMTPPass ?? '')) === '') {
            return array(
                'success' => false,
                'message' => 'Recruitment email SMTP configuration is incomplete.',
                'from_email' => $fromEmail,
                'reply_to_email' => $replyEmail,
                'transport_source' => 'codeigniter_email_smtp',
                'smtp_debug' => 'Recruitment email SMTP configuration is incomplete.',
            );
        }

        $keys = array('protocol','SMTPHost','SMTPUser','SMTPPass','SMTPPort','SMTPTimeout','SMTPKeepAlive','SMTPCrypto','mailType','charset','wordWrap','wrapChars','validate','priority','CRLF','newline','BCCBatchMode','BCCBatchSize','SMTPOptions');
        $config = array();
        foreach ($keys as $key) {
            if (isset($cfg->{$key})) {
                $config[$key] = $cfg->{$key};
            }
        }

        try {
            $email = \Config\Services::email(null, false);
            $email->initialize($config);
            $email->clear(true);
            if (method_exists($email, 'setNewline')) {
                $email->setNewline("\r\n");
            }
            if (method_exists($email, 'setCRLF')) {
                $email->setCRLF("\r\n");
            }
            $email->setFrom($fromEmail, $fromName ?: 'HR Team');
            $email->setReplyTo($replyEmail ?: $fromEmail, $replyName ?: $fromName);
            $email->setTo($to);
            if (!empty($cc)) { $email->setCC($cc); }
            if (!empty($bcc)) { $email->setBCC($bcc); }
            $email->setSubject($subject);
            $email->setMailType('html');
            $email->setMessage($body);
            foreach ($attachments as $attachment) {
                if (!is_array($attachment)) {
                    continue;
                }
                $path = (string) ($attachment['path'] ?? '');
                if ($path === '' || !is_file($path)) {
                    return array(
                        'success' => false,
                        'message' => 'Required email attachment is unavailable.',
                        'from_email' => $fromEmail,
                        'reply_to_email' => $replyEmail,
                        'transport_source' => 'codeigniter_email_smtp',
                        'smtp_debug' => 'Required email attachment is unavailable.',
                    );
                }
                $email->attach(
                    $path,
                    'attachment',
                    (string) ($attachment['name'] ?? basename($path)),
                    (string) ($attachment['mime'] ?? 'application/octet-stream')
                );
            }
            if (method_exists($email, 'setAltMessage')) {
                $email->setAltMessage(trim(strip_tags(str_replace(array('<br>','<br/>','<br />'), "\n", $body))));
            }
            $ok = $email->send(false);
            $debug = method_exists($email, 'printDebugger') ? (string)$email->printDebugger(array('headers','subject')) : '';
            $result = array(
                'success' => $ok,
                'message' => $ok ? 'Email accepted by SMTP transport.' : (trim(strip_tags($debug)) ?: 'Email send failed.'),
                'from_email' => $fromEmail,
                'reply_to_email' => $replyEmail,
                'transport_source' => 'codeigniter_email_smtp',
                'smtp_debug' => substr(strip_tags($debug), 0, 5000),
            );
            $email->clear(true);
            return $result;
        } catch (\Throwable $e) {
            return array(
                'success' => false,
                'message' => $e->getMessage(),
                'from_email' => $fromEmail,
                'reply_to_email' => $replyEmail,
                'transport_source' => 'codeigniter_email_smtp',
                'smtp_debug' => $e->getMessage(),
            );
        }
    }

    private function logEmail($brandId, int $actorUserId, string $referenceType, int $referenceId, string $to, string $subject, array $result, array $context): int
    {
        if (!$this->tableExists('hrms_talent_email_logs')) {
            return 0;
        }
        return $this->insertRow('hrms_talent_email_logs', array(
            'brand_id' => $brandId,
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'recipient_email' => $to,
            'email_subject' => $subject,
            'send_status' => !empty($result['success']) ? 'success' : 'failed',
            'send_message' => substr((string)($result['message'] ?? ''), 0, 600),
            'smtp_debug' => substr((string)($result['smtp_debug'] ?? ''), 0, 5000),
            'context_json' => json_encode($context),
            'from_email' => $result['from_email'] ?? null,
            'reply_to_email' => $result['reply_to_email'] ?? null,
            'transport_source' => $result['transport_source'] ?? null,
            'created_by_user_id' => $actorUserId > 0 ? $actorUserId : null,
            'created_at' => $this->now(),
        ));
    }

    private function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
