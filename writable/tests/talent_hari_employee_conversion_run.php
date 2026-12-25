<?php
/**
 * End-to-end talent workflow: Hari Kumar candidate → employee conversion.
 * Run: php writable/tests/talent_hari_employee_conversion_run.php
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'system/Test/bootstrap.php';

$pass = 0;
$fail = 0;
$brandId = 1;
$actorUserId = 1;
$candidateId = 25;
$jobId = 12;
$offerId = 0;
$onboardingId = 0;
$employeeId = 0;

function step(string $name, callable $fn): void
{
    global $pass, $fail;
    try {
        $detail = $fn();
        $pass++;
        echo "[PASS] {$name}" . ($detail !== '' ? " — {$detail}" : '') . "\n";
    } catch (Throwable $e) {
        $fail++;
        echo "[FAIL] {$name} — " . $e->getMessage() . "\n";
        throw $e;
    }
}

echo "Talent workflow: Hari Kumar → employee\n";
echo str_repeat('=', 50) . "\n";

try {
    $talent = new App\Models\HRMS\HRMSTalentModel();
    $db = Config\HRMS_Database::connect();

    step('Confirm Hari Kumar candidate and eFactor account', function () use ($db, $candidateId) {
        $cand = $db->query("SELECT id, display_name, email, candidate_status FROM hrms_recruitment_candidates WHERE id = {$candidateId}")->fetch_assoc();
        if (empty($cand)) {
            throw new RuntimeException('Candidate #25 not found.');
        }
        $factor = new mysqli('localhost', 'root', 'mysql', 'factor_db2');
        $ef = $factor->query("SELECT id, email, status, deleted FROM users WHERE email = 'ikjwala@gmail.com' LIMIT 1")->fetch_assoc();
        if (empty($ef) || (int) $ef['deleted'] === 1) {
            throw new RuntimeException('eFactor user for ikjwala@gmail.com not found or deleted.');
        }
        return ($cand['display_name'] ?? 'Hari') . ' (' . ($cand['candidate_status'] ?? '') . '), eFactor #' . ($ef['id'] ?? 0);
    });

    step('Ensure application exists for Production job', function () use ($talent, $brandId, $candidateId, $jobId) {
        $cand = $talent->getCandidateById($brandId, $candidateId);
        if (empty($cand['application_id']) || (int) ($cand['job_id'] ?? 0) !== $jobId) {
            $talent->moveCandidateStage($brandId, $candidateId, 'selected', 1, $jobId);
        }
        $cand = $talent->getCandidateById($brandId, $candidateId);
        if (empty($cand['application_id'])) {
            throw new RuntimeException('Application row missing for Hari Kumar.');
        }
        return 'application #' . $cand['application_id'];
    });

    step('Create and accept offer', function () use ($talent, $brandId, $actorUserId, $candidateId, $jobId, $db, &$offerId) {
        $existing = $db->query("SELECT id, offer_status FROM hrms_recruitment_offers WHERE brand_id = {$brandId} AND candidate_id = {$candidateId} ORDER BY id DESC LIMIT 1")->fetch_assoc();
        if (!empty($existing['id'])) {
            $offerId = (int) $existing['id'];
            if (($existing['offer_status'] ?? '') !== 'accepted') {
                $talent->changeOfferStatus($brandId, $offerId, 'accepted', $actorUserId);
            }
            return 'reused offer #' . $offerId;
        }

        $offer = $talent->createOffer($brandId, $actorUserId, array(
            'candidate_id' => $candidateId,
            'job_id' => $jobId,
            'offered_ctc' => 50000,
            'joining_date' => date('Y-m-d', strtotime('+14 days')),
            'employment_type' => 'full_time',
            'initial_employment_stage' => 'probation',
            'probation_months' => 3,
        ));
        $offerId = (int) ($offer['id'] ?? 0);
        if ($offerId <= 0) {
            throw new RuntimeException('Offer was not created.');
        }
        $talent->changeOfferStatus($brandId, $offerId, 'accepted', $actorUserId);
        return 'offer #' . $offerId . ' accepted';
    });

    step('Start onboarding from accepted offer', function () use ($talent, $brandId, $actorUserId, &$onboardingId, $offerId) {
        $record = $talent->startOnboardingFromOffer($brandId, $offerId, $actorUserId);
        $onboardingId = (int) ($record['id'] ?? 0);
        if ($onboardingId <= 0) {
            throw new RuntimeException('Onboarding record was not created.');
        }
        return 'onboarding #' . $onboardingId;
    });

    step('Complete non-account onboarding checklist', function () use ($talent, $brandId, $actorUserId, $onboardingId, $db) {
        $res = $db->query("SELECT id, task_type, task_title, status FROM hrms_onboarding_tasks WHERE brand_id = {$brandId} AND onboarding_id = {$onboardingId}");
        $done = 0;
        while ($task = $res->fetch_assoc()) {
            if (($task['task_type'] ?? '') === 'account') {
                continue;
            }
            if (($task['status'] ?? '') === 'completed') {
                continue;
            }
            $talent->updateOnboardingTask($brandId, (int) $task['id'], $actorUserId, array(
                'status' => 'completed',
                'notes' => 'Completed by talent workflow integration test.',
            ));
            $done++;
        }
        return $done . ' tasks marked completed';
    });

    step('Verify eFactor registration on onboarding', function () use ($talent, $brandId, $actorUserId, $onboardingId) {
        $record = $talent->verifyOnboardingEfactorRegistration($brandId, $onboardingId, $actorUserId);
        $factorUserId = (int) ($record['main_user_id'] ?? 0);
        if ($factorUserId <= 0) {
            throw new RuntimeException('eFactor user was not linked on onboarding record.');
        }
        return 'linked eFactor user #' . $factorUserId;
    });

    step('Convert onboarding to HRMS employee', function () use ($talent, $brandId, $actorUserId, $onboardingId, &$employeeId) {
        $result = $talent->convertOnboardingToEmployee($brandId, $onboardingId, $actorUserId);
        $employeeId = (int) ($result['employee_id'] ?? 0);
        if ($employeeId <= 0) {
            throw new RuntimeException('Employee conversion did not return an employee id.');
        }
        return 'employee #' . $employeeId . ', code ' . ($result['employee_code'] ?? 'n/a');
    });

    step('Verify employee master and candidate hired status', function () use ($db, $candidateId, $employeeId) {
        $emp = $db->query("SELECT id, employee_code, display_name, work_email, external_user_id, recruited_from_candidate_id FROM hrms_users WHERE id = {$employeeId}")->fetch_assoc();
        if (empty($emp)) {
            throw new RuntimeException('HRMS employee row missing.');
        }
        if ((int) ($emp['recruited_from_candidate_id'] ?? 0) !== $candidateId) {
            throw new RuntimeException('Employee is not linked to candidate #25.');
        }
        if (strtolower((string) ($emp['work_email'] ?? '')) !== 'ikjwala@gmail.com') {
            throw new RuntimeException('Employee work email mismatch.');
        }
        $cand = $db->query("SELECT candidate_status FROM hrms_recruitment_candidates WHERE id = {$candidateId}")->fetch_assoc();
        if (($cand['candidate_status'] ?? '') !== 'hired') {
            throw new RuntimeException('Candidate status is not hired after conversion.');
        }
        return ($emp['employee_code'] ?? '') . ' / ' . ($emp['display_name'] ?? '');
    });

    step('Schedule interview for Kiran awaiting schedule', function () use ($talent, $brandId, $actorUserId, $db) {
        $kiranId = 26;
        $awaiting = $talent->getCandidatesAwaitingInterviewSchedule($brandId);
        $found = false;
        foreach ($awaiting as $row) {
            if ((int) ($row['id'] ?? 0) === $kiranId) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $hasInterview = $db->query("SELECT id FROM hrms_recruitment_interviews WHERE candidate_id = {$kiranId} AND status IN ('scheduled','rescheduled','completed') LIMIT 1")->fetch_assoc();
            if (!empty($hasInterview['id'])) {
                return 'Kiran already has interview #' . $hasInterview['id'];
            }
            throw new RuntimeException('Kiran (#26) not in awaiting-schedule list.');
        }

        $interview = $talent->scheduleInterview($brandId, $actorUserId, array(
            'candidate_id' => $kiranId,
            'job_id' => 12,
            'round_name' => 'Round 1 - HR Discussion',
            'interview_at' => date('Y-m-d H:i:s', strtotime('+5 days 10:30')),
            'interviewer_user_id' => $actorUserId,
            'mode' => 'online',
        ));
        $interviewId = (int) ($interview['id'] ?? 0);
        if ($interviewId <= 0) {
            throw new RuntimeException('Failed to schedule Kiran interview.');
        }
        $awaitingAfter = $talent->getCandidatesAwaitingInterviewSchedule($brandId);
        foreach ($awaitingAfter as $row) {
            if ((int) ($row['id'] ?? 0) === $kiranId) {
                throw new RuntimeException('Kiran still appears in awaiting-schedule after scheduling.');
            }
        }
        return 'interview #' . $interviewId . ' scheduled';
    });
} catch (Throwable $e) {
    echo "\nAborted: " . $e->getMessage() . "\n";
}

echo str_repeat('-', 50) . "\n";
echo "Result: {$pass} passed, {$fail} failed\n";
exit($fail > 0 ? 1 : 0);
