<?php

namespace App\Services\HRMS\Recruitment;

/**
 * Recruitment template event and merge-field registry.
 *
 * Keeps the Setup editor, persistence validation and outbound communication
 * workflow aligned on the same event keys and supported tokens.
 * PHP 7.4 compatible.
 */
class RecruitmentTemplateFieldRegistry
{
    /** @return array<string,string> */
    public function communicationEvents(): array
    {
        // Only candidate-facing milestones that are part of the simplified Recruitment flow.
        // Historical template/outbox records for older events remain in the database for audit.
        return array(
            'application_received' => 'Application received',
            'shortlisted' => 'Shortlisted',
            'interview_scheduled' => 'Interview scheduled',
            'interview_rescheduled' => 'Interview rescheduled',
            'interview_cancelled' => 'Interview cancelled',
            'interview_reminder' => 'Interview reminder',
            'rejected' => 'Rejected',
            'offer_sent' => 'Offer sent',
            'offer_expiring' => 'Offer response reminder',
            'offer_accepted' => 'Offer accepted',
            'offer_declined' => 'Offer declined',
            'joining_reminder' => 'Joining reminder',
        );
    }

    /** @return array<string,string> */
    public function communicationFields(string $eventKey): array
    {
        $eventKey = strtolower(trim($eventKey));
        $commonCandidate = array(
            'candidate_name' => 'Candidate full name',
            'candidate_first_name' => 'Candidate first name',
            'job_title' => 'Approved job title',
            'department_name' => 'Department name',
            'company_name' => 'Company name',
            'application_stage' => 'Current application stage',
            'previous_stage' => 'Previous application stage',
            'recruiter_name' => 'Recruiter name',
            'recipient_name' => 'Recipient name',
        );

        if (in_array($eventKey, array('interview_scheduled','interview_rescheduled','interview_cancelled','interview_reminder'), true)) {
            return array_merge($commonCandidate, array(
                'round_name' => 'Interview round',
                'interview_at' => 'Interview start date and time',
                'interview_end_at' => 'Interview end date and time',
                'timezone' => 'Interview time zone',
                'mode' => 'Interview mode',
                'meeting_link' => 'Meeting link',
                'location' => 'Interview venue',
                'interview_date' => 'Interview date',
                'interview_time' => 'Interview time',
                'interview_timezone' => 'Interview time zone',
                'interview_mode' => 'Interview mode',
                'interview_location' => 'Meeting link or venue',
                'previous_interview_schedule' => 'Previous interview schedule',
                'cancel_reason' => 'Cancellation reason',
                'scorecard_link' => 'Interviewer scorecard workspace link',
                'scorecard_due_at' => 'Scorecard completion deadline',
            ));
        }

        if (in_array($eventKey, array('application_received','shortlisted','rejected'), true)) {
            return array_merge($commonCandidate, array(
                'message' => 'Recruiter-approved candidate message',
                'rejection_reason' => 'Candidate-safe rejection reason',
            ));
        }

        if (in_array($eventKey, array('offer_sent','offer_expiring','offer_accepted','offer_declined'), true)) {
            return array_merge($commonCandidate, array(
                'joining_date' => 'Approved joining date',
                'offer_letter' => 'Offer Letter attachment note',
                'offer_action' => 'Secure offer response action',
                'offer_link' => 'Secure offer response link',
                'offer_expiry_date' => 'Offer expiry date',
                'offer_response_reason' => 'Candidate response reason',
            ));
        }

        if ($eventKey === 'joining_reminder') {
            return array_merge($commonCandidate, array(
                'joining_date' => 'Approved joining date',
            ));
        }

        return $commonCandidate;
    }

    /** @return array<string,array<string,string>> */
    public function allCommunicationFields(): array
    {
        $result = array();
        foreach ($this->communicationEvents() as $eventKey => $label) {
            $result[$eventKey] = $this->communicationFields($eventKey);
        }
        return $result;
    }

    /** @return array<string,string> */
    public function sampleValues(string $eventKey): array
    {
        $defaults = array(
            'candidate_name' => 'Jordan Taylor',
            'candidate_first_name' => 'Jordan',
            'job_title' => 'Senior Analyst',
            'department_name' => 'Business Operations',
            'company_name' => 'Example Company',
            'application_stage' => 'Shortlisted',
            'previous_stage' => 'Screening',
            'recruiter_name' => 'Recruitment Team',
            'recipient_name' => 'Jordan Taylor',
            'round_name' => 'Technical Interview',
            'interview_at' => '15 August 2026, 10:30 AM',
            'interview_end_at' => '15 August 2026, 11:30 AM',
            'timezone' => 'Asia/Kolkata',
            'mode' => 'Online',
            'meeting_link' => 'Secure meeting link',
            'location' => 'Bengaluru Office',
            'cancel_reason' => 'Schedule conflict',
            'interview_date' => '15 August 2026',
            'interview_time' => '10:30 AM',
            'interview_timezone' => 'Asia/Kolkata',
            'interview_mode' => 'Online',
            'interview_location' => 'Secure meeting link',
            'previous_interview_schedule' => '14 August 2026, 10:30 AM',
            'scorecard_link' => 'HRMS interview workspace',
            'scorecard_due_at' => '15 August 2026, 6:00 PM',
            'message' => 'Your application is progressing to the next stage.',
            'joining_date' => '01 September 2026',
            'offer_letter' => '<div><strong>Approved offer letter content</strong></div>',
            'offer_action' => '<p><a href="#">Review and respond to offer</a></p>',
            'offer_link' => 'Secure offer link',
            'offer_expiry_date' => '25 August 2026',
            'offer_response_reason' => 'Candidate response note',
            'onboarding_link' => '<p><a href="#">Open onboarding</a></p>',
            'acknowledgement_name' => 'Code of Conduct',
            'acknowledgement_link' => '<p><a href="#">Review acknowledgement</a></p>',
            'document_names' => 'Identity proof, address proof',
            'employee_code' => 'EMP-1001',
            'rejection_reason' => 'Role requirements did not align at this time.',
        );
        $allowed = $this->communicationFields($eventKey);
        $values = array();
        foreach ($allowed as $key => $label) {
            $values[$key] = $defaults[$key] ?? '';
        }
        return $values;
    }
}
