<?php
/**
 * One Arctic Fox candidate through the live recruitment services:
 * application, shortlist, select, LOI, candidate documents, offer PDF,
 * candidate accept, onboarding, Employee Master.
 *
 * Email stays queued. This script does not claim SMTP delivery.
 * PHP 7.4 compatible.
 */
define('FCPATH', dirname(__DIR__, 2) . DIRECTORY_SEPARATOR);
require FCPATH . 'app/Config/Paths.php';
$paths = new Config\Paths();
$app = require rtrim($paths->systemDirectory, '\\/ ') . DIRECTORY_SEPARATOR . 'bootstrap.php';
$app->initialize();

use App\Services\HRMS\Recruitment\CandidateApplicationService;
use App\Services\HRMS\Recruitment\OfferWorkflowService;
use App\Services\HRMS\Recruitment\PreOfferWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentOnboardingWorkflowService;
use App\Services\HRMS\Recruitment\SelectionDecisionService;

$brandId = 1;
$actorId = 1;
$jobId = 78;
$managerId = 3;
$stamp = date('YmdHis');
$email = 'lifecycle.candidate.' . $stamp . '@example.test';
$mobile = '989' . substr($stamp, -7);

function step($name)
{
    echo PHP_EOL . '== ' . $name . ' ==' . PHP_EOL;
}

function fail($message)
{
    fwrite(STDERR, 'FAIL ' . $message . PHP_EOL);
    exit(1);
}

function explain($e)
{
    $text = $e->getMessage();
    if ($e instanceof App\Services\HRMS\Recruitment\OfferValidationException) {
        $text .= ' ' . json_encode($e->errors());
    }
    return $text;
}

class RecruitmentPdfUpload
{
    private $path;
    private $name;
    private $moved = false;

    public function __construct($path, $name)
    {
        $this->path = $path;
        $this->name = $name;
    }

    public function isValid()
    {
        return is_file($this->path) && filesize($this->path) > 0;
    }

    public function hasMoved()
    {
        return $this->moved;
    }

    public function getClientName()
    {
        return $this->name;
    }

    public function getSize()
    {
        return (int) filesize($this->path);
    }

    public function getMimeType()
    {
        return 'application/pdf';
    }

    public function move($directory, $name, $overwrite = false)
    {
        $target = rtrim((string) $directory, '\\/') . DIRECTORY_SEPARATOR . $name;
        if (!@copy($this->path, $target)) {
            throw new RuntimeException('Unable to store ' . $this->name);
        }
        $this->moved = true;
    }
}

function makePdf($path)
{
    $pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 1/Kids[3 0 R]>>endobj\n3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 300 144]/Contents 4 0 R>>endobj\n4 0 obj<</Length 44>>stream\nBT /F1 12 Tf 36 72 Td (Recruitment test) Tj ET\nendstream\nendobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
    if (file_put_contents($path, $pdf) === false) {
        fail('Could not write the test PDF.');
    }
}

function db()
{
    $mysqli = new mysqli('127.0.0.1', 'root', 'mysql', 'hrms_db', 3306);
    if ($mysqli->connect_errno) {
        fail($mysqli->connect_error);
    }
    $mysqli->set_charset('utf8mb4');
    return $mysqli;
}

function one($mysqli, $sql, $types, $params)
{
    $stmt = $mysqli->prepare($sql);
    if (!$stmt) {
        fail($mysqli->error . ' :: ' . $sql);
    }
    if ($types !== '') {
        $bind = array($types);
        foreach ($params as $index => $value) {
            $params[$index] = $value;
            $bind[] = &$params[$index];
        }
        call_user_func_array(array($stmt, 'bind_param'), $bind);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result ? $result->fetch_assoc() : null;
    $stmt->close();
    return $row ? $row : array();
}

function tokenFromUrl($url)
{
    $path = (string) parse_url((string) $url, PHP_URL_PATH);
    $parts = explode('/', trim($path, '/'));
    return rawurldecode((string) end($parts));
}

$tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hrms-recruitment-' . $stamp;
if (!is_dir($tmp) && !mkdir($tmp, 0777, true) && !is_dir($tmp)) {
    fail('Could not create a temp directory.');
}
makePdf($tmp . DIRECTORY_SEPARATOR . 'loi.pdf');
makePdf($tmp . DIRECTORY_SEPARATOR . 'aadhaar.pdf');
makePdf($tmp . DIRECTORY_SEPARATOR . 'resume.pdf');
makePdf($tmp . DIRECTORY_SEPARATOR . 'offer.pdf');

$mysqli = db();
$guardBefore = one(
    $mysqli,
    "SELECT
        (SELECT COUNT(*) FROM hrms_recruitment_applications WHERE brand_id=2) b2_apps,
        (SELECT COUNT(*) FROM hrms_users WHERE id=92) u92,
        (SELECT COUNT(*) FROM hrms_users WHERE id=93) u93,
        (SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE brand_id=1) jobs",
    '',
    array()
);

try {
    step('Create application');
    $applications = new CandidateApplicationService();
    $created = $applications->createApplication($brandId, $actorId, array(
        'job_id' => $jobId,
        'first_name' => 'Lifecycle',
        'last_name' => 'Candidate',
        'email' => $email,
        'mobile' => $mobile,
    ));
    $applicationId = (int) ($created['application']['id'] ?? 0);
    $candidateId = (int) ($created['candidate']['id'] ?? 0);
    if ($applicationId <= 0 || $candidateId <= 0) {
        fail('Application was not created. ' . json_encode($created));
    }
    echo 'candidate ' . $candidateId . ' application ' . $applicationId . ' status ' . ($created['application']['application_status'] ?? '') . PHP_EOL;

    step('Shortlist');
    $shortlisted = $applications->moveStage($brandId, $applicationId, 'shortlisted', $actorId, array());
    $shortStatus = (string) ($shortlisted['application']['application_status'] ?? ($shortlisted['application_status'] ?? ''));
    if ($shortStatus === '') {
        $row = one($mysqli, 'SELECT application_status FROM hrms_recruitment_applications WHERE brand_id=? AND id=?', 'ii', array($brandId, $applicationId));
        $shortStatus = (string) ($row['application_status'] ?? '');
    }
    if ($shortStatus !== 'shortlisted') {
        fail('Shortlist did not land on shortlisted. ' . $shortStatus . ' ' . json_encode($shortlisted));
    }
    echo 'status shortlisted' . PHP_EOL;

    step('Select with reason');
    $decision = (new SelectionDecisionService())->decide($brandId, $applicationId, $actorId, array(
        'decision_status' => 'select',
        'decision_reason' => 'Selected for the IoT Software Engineer opening after application review. Interview was not required.',
        'outcome_classification' => 'selected',
    ));
    $selected = one($mysqli, 'SELECT application_status FROM hrms_recruitment_applications WHERE brand_id=? AND id=?', 'ii', array($brandId, $applicationId));
    if ((string) ($selected['application_status'] ?? '') !== 'selected') {
        fail('Selection did not mark the application selected. ' . json_encode($selected));
    }
    $delivery = isset($decision['communication_delivery']) ? $decision['communication_delivery'] : array();
    echo 'decision delivery ' . json_encode($delivery) . PHP_EOL;
    if (!empty($delivery['sent'])) {
        fail('Selection email was reported as sent. It must stay queued.');
    }

    step('Prepare and send LOI');
    $pre = new PreOfferWorkflowService();
    $prepared = $pre->savePreparation($brandId, $applicationId, $actorId, array(
        'submission_deadline' => '2026-10-20',
        'instructions' => 'Upload a clear PDF of each required document.',
        'requirements' => array('aadhaar', 'resume'),
    ), new RecruitmentPdfUpload($tmp . DIRECTORY_SEPARATOR . 'loi.pdf', 'Letter-of-Intent.pdf'));
    if (empty($prepared['summary']['prepared'])) {
        fail('LOI preparation was not complete. ' . json_encode($prepared['summary'] ?? array()));
    }
    $sentLoi = $pre->sendLoiDocumentRequest($brandId, $applicationId, $actorId);
    $loiDelivery = $sentLoi['communication']['delivery'] ?? array();
    echo 'loi delivery ' . json_encode($loiDelivery) . PHP_EOL;
    if (empty($loiDelivery['delivery_deferred']) || !empty($loiDelivery['sent'])) {
        fail('LOI email must stay deferred and must not be reported as delivered.');
    }
    $loiRow = one(
        $mysqli,
        "SELECT event_payload_json, status FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND event_type='loi_document_request' AND application_id=? ORDER BY id DESC LIMIT 1",
        'ii',
        array($brandId, $applicationId)
    );
    $loiPayload = json_decode((string) ($loiRow['event_payload_json'] ?? ''), true);
    $loiToken = tokenFromUrl($loiPayload['secure_upload_url'] ?? '');
    if ($loiToken === '') {
        fail('The queued LOI did not contain a candidate upload link.');
    }
    echo 'loi outbox ' . ($loiRow['status'] ?? '') . PHP_EOL;

    step('Candidate uploads required documents');
    $access = $pre->publicAccessFromToken($loiToken);
    $tokenId = (int) ($access['token']['id'] ?? 0);
    if ($tokenId <= 0) {
        fail('The candidate upload link did not resolve.');
    }
    $docIds = array();
    foreach ((array) ($access['requirements'] ?? array()) as $requirement) {
        $docIds[(string) ($requirement['document_key'] ?? '')] = (int) ($requirement['id'] ?? 0);
    }
    if (empty($docIds['aadhaar']) || empty($docIds['resume'])) {
        fail('Required document rows were missing.');
    }
    $pre->uploadCandidateDocument($tokenId, $docIds['aadhaar'], new RecruitmentPdfUpload($tmp . DIRECTORY_SEPARATOR . 'aadhaar.pdf', 'Aadhaar.pdf'));
    $pre->uploadCandidateDocument($tokenId, $docIds['resume'], new RecruitmentPdfUpload($tmp . DIRECTORY_SEPARATOR . 'resume.pdf', 'Resume.pdf'));
    $submitted = $pre->submitCandidateDocuments($tokenId);
    if (empty($submitted['summary']['candidate_submitted'])) {
        fail('Candidate document submission was not recorded.');
    }

    step('HR verifies documents');
    $verified = $pre->reviewDocument($brandId, $applicationId, $docIds['aadhaar'], $actorId, array('status' => 'verified', 'note' => 'Aadhaar copy is readable.'));
    $verified = $pre->reviewDocument($brandId, $applicationId, $docIds['resume'], $actorId, array('status' => 'verified', 'note' => 'Resume matches the application.'));
    if (empty($verified['summary']['offer_ready'])) {
        fail('Formal offer stayed locked after verification. ' . json_encode($verified['summary'] ?? array()));
    }
    echo 'offer_ready yes' . PHP_EOL;

    step('Create offer and upload final PDF');
    $offers = new OfferWorkflowService();
    $draft = $offers->create($brandId, $actorId, array(
        'application_id' => $applicationId,
        'offered_ctc' => '640000.00',
        'currency_code' => 'INR',
        'joining_date' => '2026-11-02',
        'expires_on' => '2026-10-24',
        'employment_type' => 'full_time',
        'initial_employment_stage' => 'probation',
        'probation_months' => 6,
        'reporting_manager_user_id' => $managerId,
        'offered_branch_id' => 1,
        'offered_department_id' => 67,
        'offered_designation_id' => 95,
        'candidate_visible_terms' => 'Full-time probation for six months. Final letter is the uploaded PDF.',
        'notes' => 'Lifecycle test offer for the IoT Software Engineer opening.',
    ));
    $offerId = (int) ($draft['id'] ?? 0);
    if ($offerId <= 0 || (string) ($draft['offer_status'] ?? '') !== 'draft') {
        fail('Offer draft was not created.');
    }
    $letter = $offers->uploadLetter($brandId, $offerId, $actorId, new RecruitmentPdfUpload($tmp . DIRECTORY_SEPARATOR . 'offer.pdf', 'Offer-Letter.pdf'));
    $hash = (string) ($letter['final_snapshot_hash'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $hash)) {
        fail('Uploaded offer did not store an immutable hash.');
    }
    echo 'offer ' . $offerId . ' hash ' . $hash . PHP_EOL;

    step('Send offer');
    $offerSent = $offers->send($brandId, $offerId, $actorId);
    if ((string) ($offerSent['offer_status'] ?? '') !== 'sent') {
        fail('Offer send did not mark the offer sent. ' . json_encode($offerSent));
    }
    $offerMail = one(
        $mysqli,
        "SELECT id, status, event_payload_json FROM hrms_recruitment_communication_outbox WHERE brand_id=? AND event_type='offer_sent' AND entity_id=? ORDER BY id DESC LIMIT 1",
        'ii',
        array($brandId, $offerId)
    );
    $offerPayload = json_decode((string) ($offerMail['event_payload_json'] ?? ''), true);
    $offerToken = tokenFromUrl($offerPayload['offer_link'] ?? '');
    if (!preg_match('/^[a-f0-9]{64}$/', $offerToken)) {
        fail('The offer email payload did not contain the candidate response token.');
    }
    if ((string) ($offerMail['status'] ?? '') === 'sent') {
        fail('Offer email is already marked sent. This run must leave it queued.');
    }
    echo 'offer outbox ' . ($offerMail['status'] ?? '') . ' id ' . ($offerMail['id'] ?? '') . PHP_EOL;

    step('Candidate accepts this offer version');
    $response = $offers->publicResponse($offerToken, 'accepted', '', array(
        'ip_address' => '127.0.0.1',
        'user_agent' => 'HRMS lifecycle test',
    ));
    if ((string) ($response['state'] ?? '') !== 'accepted') {
        fail('Candidate acceptance was not recorded.');
    }
    $accepted = one(
        $mysqli,
        'SELECT offer_status, final_snapshot_hash, candidate_response_snapshot_hash FROM hrms_recruitment_offers WHERE brand_id=? AND id=?',
        'ii',
        array($brandId, $offerId)
    );
    if ((string) ($accepted['offer_status'] ?? '') !== 'accepted'
        || !hash_equals((string) $accepted['final_snapshot_hash'], (string) $accepted['candidate_response_snapshot_hash'])
        || !hash_equals($hash, (string) $accepted['final_snapshot_hash'])) {
        fail('Accepted offer hash does not match the uploaded letter. ' . json_encode($accepted));
    }
    echo 'accepted exact version' . PHP_EOL;

    step('Start onboarding');
    $onboardingService = new RecruitmentOnboardingWorkflowService();
    $started = $onboardingService->startFromAcceptedOffer($brandId, $offerId, $actorId, array());
    $onboardingId = (int) ($started['onboarding']['id'] ?? 0);
    $onboardingStatus = (string) ($started['onboarding']['onboarding_status'] ?? '');
    if ($onboardingId <= 0 || $onboardingStatus === '') {
        fail('Onboarding did not start. ' . json_encode($started));
    }
    echo 'onboarding ' . $onboardingId . ' status ' . $onboardingStatus . PHP_EOL;

    step('Create employee');
    $evaluation = $onboardingService->evaluateReadiness($brandId, $onboardingId);
    if (empty($evaluation['conversion_ready'])) {
        $blockers = array();
        foreach ((array) ($evaluation['rules'] ?? array()) as $rule) {
            if ((string) ($rule['state'] ?? '') === 'fail') {
                $blockers[] = (string) ($rule['key'] ?? '') . ': ' . (string) ($rule['blocker'] ?? '');
            }
        }
        fail('Employee creation is blocked. ' . implode(' | ', $blockers));
    }
    $converted = $onboardingService->convertToEmployee($brandId, $onboardingId, $actorId);
    $employeeId = (int) ($converted['employee_id'] ?? 0);
    if ($employeeId <= 0) {
        fail('Employee was not created. ' . json_encode($converted));
    }
    $again = $onboardingService->convertToEmployee($brandId, $onboardingId, $actorId);
    $againId = (int) ($again['employee_id'] ?? 0);
    if ($againId !== $employeeId || empty($again['idempotent'])) {
        fail('A second conversion did not return the same employee. ' . json_encode($again));
    }
    $employee = one(
        $mysqli,
        "SELECT id, employee_code, display_name, status, user_type, recruited_from_candidate_id, can_login FROM hrms_users WHERE brand_id=? AND id=?",
        'ii',
        array($brandId, $employeeId)
    );
    $dupes = one(
        $mysqli,
        "SELECT COUNT(*) total FROM hrms_users WHERE brand_id=? AND user_type='employee' AND recruited_from_candidate_id=?",
        'ii',
        array($brandId, $candidateId)
    );
    if ((int) ($dupes['total'] ?? 0) !== 1) {
        fail('Employee count for this candidate is ' . ($dupes['total'] ?? '0'));
    }
    $guardAfter = one(
        $mysqli,
        "SELECT
            (SELECT COUNT(*) FROM hrms_recruitment_applications WHERE brand_id=2) b2_apps,
            (SELECT COUNT(*) FROM hrms_users WHERE id=92) u92,
            (SELECT COUNT(*) FROM hrms_users WHERE id=93) u93,
            (SELECT COUNT(*) FROM hrms_recruitment_jobs WHERE brand_id=1) jobs",
        '',
        array()
    );
    if ($guardAfter != $guardBefore) {
        fail('Protected records changed. ' . json_encode(array('before' => $guardBefore, 'after' => $guardAfter)));
    }
    $finalApp = one($mysqli, 'SELECT application_status FROM hrms_recruitment_applications WHERE id=?', 'i', array($applicationId));
    echo json_encode(array(
        'candidate_id' => $candidateId,
        'application_id' => $applicationId,
        'application_status' => $finalApp['application_status'] ?? '',
        'offer_id' => $offerId,
        'offer_hash' => $hash,
        'onboarding_id' => $onboardingId,
        'employee_id' => $employeeId,
        'employee_code' => $employee['employee_code'] ?? '',
        'employee_name' => $employee['display_name'] ?? '',
        'employee_status' => $employee['status'] ?? '',
        'can_login' => $employee['can_login'] ?? '',
        'loi_outbox_status' => $loiRow['status'] ?? '',
        'offer_outbox_status' => $offerMail['status'] ?? '',
        'second_convert_idempotent' => true,
    ), JSON_PRETTY_PRINT) . PHP_EOL;
    echo 'PASS' . PHP_EOL;
} catch (Throwable $e) {
    fail(explain($e));
}
