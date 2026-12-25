<?php
namespace Api\V1\HRMS\RecruitmentV2;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\RecruitmentV2\RecruitmentV2FoundationModel;
use App\Services\HRMS\RecruitmentV2\RecruitmentV2DocumentStorage;
use App\Services\HRMS\RecruitmentV2\RecruitmentV2CommunicationService;

class EmployeeCareersV2ApiController extends HRMSBaseController
{
    /** @var RecruitmentV2FoundationModel */
    private $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new RecruitmentV2FoundationModel();
    }

    public function data()
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) { return $login; }
        try {
            $data = $this->model->employeeCareers($this->getHrmsBrandId(), $this->getHrmsUserId());
            $settings = $data['settings'] ?? array();
            $data['public_careers_url'] = !empty($settings['careers_enabled']) && !empty($settings['careers_token'])
                ? site_url('hrms/public/recruitment-v2/careers/' . rawurlencode((string)$settings['careers_token'])) : '';
            foreach ($data['jobs'] as &$job) {
                $job['internal_detail_url'] = site_url('hrms/employee/recruitment-v2/job/' . (int)$job['id']);
            }
            unset($job);
            return $this->hrmsJsonSuccess($data, 'Employee careers loaded.');
        } catch (\Throwable $e) {
            log_message('error', 'Employee Careers V2: ' . $e->getMessage());
            return $this->hrmsJsonError('Careers could not be loaded. Please try again.', 500);
        }
    }

    public function job($jobId = 0)
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) { return $login; }
        try {
            $job = $this->model->employeeJobDetail($this->getHrmsBrandId(), max(0, (int)$jobId));
            if (empty($job)) {
                return $this->response->setStatusCode(404)->setBody(view('Hrms/public/recruitment-v2/unavailable'));
            }
            return view('Hrms/public/recruitment-v2/job', array(
                'job' => $job,
                'referral_token' => '',
                'source_type' => 'internal_careers',
                'internal_view' => true,
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Employee Careers V2 job: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setBody(view('Hrms/public/recruitment-v2/unavailable'));
        }
    }

    /** Optional shareable link: candidate completes their own application. */
    public function referralLink()
    {
        return $this->hrmsJsonError('The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.', 410);
        $login = $this->requireHrmsAjaxLogin();
        if ($login) { return $login; }
        $json = $this->request->getJSON(true);
        $data = is_array($json) ? $json : $this->request->getPost();
        $data = is_array($data) ? $data : array();
        try {
            $link = $this->model->createReferralLink($this->getHrmsBrandId(), $this->getHrmsUserId(), max(0, (int)($data['job_id'] ?? 0)));
            $link['url'] = site_url('hrms/public/recruitment-v2/job/' . rawurlencode((string)$link['job_token'])) . '?ref=' . rawurlencode((string)$link['token']);
            return $this->hrmsJsonSuccess($link, 'Referral link ready.');
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Employee referral link V2: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to create referral link.', 500);
        }
    }

    /** Direct employee referral: employee provides candidate details + resume. */
    public function referralSubmit()
    {
        return $this->hrmsJsonError('The legacy Recruitment V2 write workflow is retired. Use the current Recruitment module.', 410);
        $login = $this->requireHrmsAjaxLogin();
        if ($login) { return $login; }
        $data = $this->request->getPost();
        $data = is_array($data) ? $data : array();
        $jobId = max(0, (int)($data['job_id'] ?? 0));
        $resumeMeta = array();

        try {
            if ($jobId <= 0) { throw new \InvalidArgumentException('Choose an open role.'); }
            if (empty($data['candidate_consent'])) {
                throw new \InvalidArgumentException('Confirm that the candidate has agreed to be referred.');
            }
            $resume = $this->request->getFile('resume');
            if (!$resume) { throw new \InvalidArgumentException('Candidate resume is required.'); }

            $link = $this->model->createReferralLink($this->getHrmsBrandId(), $this->getHrmsUserId(), $jobId);
            $storage = new RecruitmentV2DocumentStorage();
            $resumeMeta = $storage->storeResume($this->getHrmsBrandId(), $resume);
            $data['source_name'] = 'Employee Referral';
            $data['source_reference'] = 'employee:' . $this->getHrmsUserId();
            if (isset($data['referral_note']) && empty($data['cover_note'])) {
                $data['cover_note'] = (string)$data['referral_note'];
            }

            $application = $this->model->createPublicApplication(
                $this->getHrmsBrandId(),
                $jobId,
                $data,
                $resumeMeta,
                (string)$link['token'],
                'employee_referral',
                $this->getHrmsUserId()
            );

            // Referral acknowledgement is informational and never rolls back the valid referral.
            $mail = new RecruitmentV2CommunicationService();
            $subject = 'You were referred — ' . (string)($application['job_title'] ?? 'Opportunity');
            try {
                $result = $mail->employeeReferralReceived($application);
                $mail->record(\App\Services\HRMS\FactorOrganizationKey::id($application['brand_id'] ?? ''), (int)$application['id'], 'employee_referral_received', (string)$application['candidate_email'], $subject, $result);
            } catch (\Throwable $mailError) {
                log_message('error', 'Recruitment V2 referral acknowledgement failed: ' . $mailError->getMessage());
                try {
                    $mail->record(\App\Services\HRMS\FactorOrganizationKey::id($application['brand_id'] ?? ''), (int)$application['id'], 'employee_referral_received', (string)$application['candidate_email'], $subject, array('success'=>false,'message'=>$mailError->getMessage()));
                } catch (\Throwable $ignore) {}
            }

            return $this->hrmsJsonSuccess($application, 'Candidate referred successfully.');
        } catch (\InvalidArgumentException $e) {
            if (!empty($resumeMeta)) { (new RecruitmentV2DocumentStorage())->remove($resumeMeta); }
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            if (!empty($resumeMeta)) { (new RecruitmentV2DocumentStorage())->remove($resumeMeta); }
            log_message('error', 'Employee referral submit V2: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to submit the referral.', 500);
        }
    }
}
