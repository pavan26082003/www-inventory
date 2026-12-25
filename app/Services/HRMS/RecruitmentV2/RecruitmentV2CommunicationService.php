<?php

namespace App\Services\HRMS\RecruitmentV2;

use App\Models\HRMS\RecruitmentV2\RecruitmentV2FoundationModel;
use App\Services\HRMS\Recruitment\RecruitmentCommunicationService;

/** Minimal milestone mail adapter for the clean V2 workflow. */
class RecruitmentV2CommunicationService
{
    public function applicationReceived(array $application): array
    {
        $to = strtolower(trim((string)($application['candidate_email'] ?? '')));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Candidate email is missing or invalid.');
        }
        $candidate = htmlspecialchars((string)($application['candidate_name'] ?? 'Candidate'), ENT_QUOTES, 'UTF-8');
        $job = htmlspecialchars((string)($application['job_title'] ?? 'Position'), ENT_QUOTES, 'UTF-8');
        $jobNo = htmlspecialchars((string)($application['job_no'] ?? ''), ENT_QUOTES, 'UTF-8');
        $subject = 'Application received — ' . strip_tags((string)($application['job_title'] ?? 'Position'));
        $body = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#172033">'
            . '<p>Dear ' . $candidate . ',</p>'
            . '<p>Thank you for applying for <strong>' . $job . '</strong>' . ($jobNo !== '' ? ' (' . $jobNo . ')' : '') . '.</p>'
            . '<p>We have received your application. Our recruitment team will review it and contact you when there is a meaningful update.</p>'
            . '<p>Regards,<br>HR Team</p></div>';
        return (new RecruitmentCommunicationService())->deliverSnapshot($to, $subject, $body);
    }

    public function shortlisted(array $application): array
    {
        $to = strtolower(trim((string)($application['candidate_email'] ?? '')));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Candidate email is missing or invalid.');
        }
        $candidate = htmlspecialchars((string)($application['candidate_name'] ?? 'Candidate'), ENT_QUOTES, 'UTF-8');
        $job = htmlspecialchars((string)($application['job_title'] ?? 'Position'), ENT_QUOTES, 'UTF-8');
        $subject = 'You have been shortlisted — ' . strip_tags((string)($application['job_title'] ?? 'Position'));
        $body = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#172033">'
            . '<p>Dear ' . $candidate . ',</p>'
            . '<p>Your application for <strong>' . $job . '</strong> has been shortlisted.</p>'
            . '<p>Our recruitment team will contact you with the next meaningful step when it is scheduled.</p>'
            . '<p>Regards,<br>HR Team</p></div>';
        return (new RecruitmentCommunicationService())->deliverSnapshot($to, $subject, $body);
    }

    public function rejected(array $application): array
    {
        $to = strtolower(trim((string)($application['candidate_email'] ?? '')));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return array('success' => false, 'message' => 'Candidate email is missing or invalid.');
        }
        $candidate = htmlspecialchars((string)($application['candidate_name'] ?? 'Candidate'), ENT_QUOTES, 'UTF-8');
        $job = htmlspecialchars((string)($application['job_title'] ?? 'Position'), ENT_QUOTES, 'UTF-8');
        $subject = 'Update on your application — ' . strip_tags((string)($application['job_title'] ?? 'Position'));
        $body = '<div style="font-family:Arial,sans-serif;line-height:1.6;color:#172033">'
            . '<p>Dear ' . $candidate . ',</p>'
            . '<p>Thank you for the time and interest you showed in <strong>' . $job . '</strong>.</p>'
            . '<p>We will not be progressing this application further at this time. We appreciate your interest in opportunities with us.</p>'
            . '<p>Regards,<br>HR Team</p></div>';
        return (new RecruitmentCommunicationService())->deliverSnapshot($to, $subject, $body);
    }

    public function record($brandId, int $applicationId, string $eventKey, string $recipient, string $subject, array $result): void
    {
        (new RecruitmentV2FoundationModel())->recordCommunication($brandId, $applicationId, $eventKey, $recipient, $subject, $result);
    }
}
