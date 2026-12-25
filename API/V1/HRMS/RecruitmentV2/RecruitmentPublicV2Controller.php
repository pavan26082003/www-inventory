<?php
namespace Api\V1\HRMS\RecruitmentV2;

use CodeIgniter\Controller;
use App\Models\HRMS\RecruitmentV2\RecruitmentV2FoundationModel;
use App\Services\HRMS\RecruitmentV2\RecruitmentV2DocumentStorage;
use App\Services\HRMS\RecruitmentV2\RecruitmentV2CommunicationService;

class RecruitmentPublicV2Controller extends Controller
{
    /** @var RecruitmentV2FoundationModel */
    private $model;

    public function __construct()
    {
        $this->model = new RecruitmentV2FoundationModel();
    }

    public function careers($token = '')
    {
        return $this->response->setStatusCode(410)->setContentType('text/html', 'UTF-8')->setBody('<h1>Application link expired</h1><p>Please request the current careers link from the hiring team.</p>');
        $settings = $this->model->publicCareersByToken(trim((string)$token));
        if (empty($settings)) {
            return $this->response->setStatusCode(404)->setBody(view('Hrms/public/recruitment-v2/unavailable'));
        }
        return view('Hrms/public/recruitment-v2/careers', array(
            'settings' => $settings,
            'jobs' => $this->model->publicJobs(\App\Services\HRMS\FactorOrganizationKey::id($settings['brand_id'] ?? '')),
        ));
    }

    public function job($token = '')
    {
        return $this->response->setStatusCode(410)->setContentType('text/html', 'UTF-8')->setBody('<h1>Application link expired</h1><p>Please request the current careers link from the hiring team.</p>');
        $ref = trim((string)$this->request->getGet('ref'));
        $job = $this->model->publicJobByToken(trim((string)$token), $ref);
        if (empty($job)) {
            return $this->response->setStatusCode(404)->setBody(view('Hrms/public/recruitment-v2/unavailable'));
        }
        return view('Hrms/public/recruitment-v2/job', array(
            'job' => $job,
            'referral_token' => $ref,
            'source_type' => $this->sourceTypeFromRequest(),
        ));
    }

    public function apply($token = '')
    {
        return $this->response->setStatusCode(410)->setContentType('text/html', 'UTF-8')->setBody('<h1>Application link expired</h1><p>Please request the current careers link from the hiring team.</p>');
        $ref = trim((string)($this->request->getGet('ref') ?? $this->request->getPost('referral_token') ?? ''));
        $job = $this->model->publicJobByToken(trim((string)$token), $ref);
        if (empty($job)) {
            return $this->response->setStatusCode(404)->setBody(view('Hrms/public/recruitment-v2/unavailable'));
        }
        $values = array();
        $error = '';
        if (strtoupper((string)$this->request->getMethod()) === 'POST') {
            if (!$this->allowApplicationRequest(\App\Services\HRMS\FactorOrganizationKey::id($job['brand_id'] ?? ''), (int)$job['id'])) {
                $error = 'Too many application attempts. Please wait a minute and try again.';
                return view('Hrms/public/recruitment-v2/apply', array(
                    'job' => $job, 'error' => $error, 'values' => array(), 'referral_token' => $ref,
                    'source_type' => $this->sourceTypeFromRequest(),
                ));
            }
            $values = $this->request->getPost();
            $values = is_array($values) ? $values : array();
            $resumeMeta = array();
            try {
                $resume = $this->request->getFile('resume');
                if (!$resume) {
                    throw new \InvalidArgumentException('Resume is required.');
                }
                $storage = new RecruitmentV2DocumentStorage();
                $resumeMeta = $storage->storeResume(\App\Services\HRMS\FactorOrganizationKey::id($job['brand_id'] ?? ''), $resume);
                $sourceType = $this->sourceTypeFromRequest((string)($values['source_type'] ?? ''));
                $application = $this->model->createPublicApplication(
                    \App\Services\HRMS\FactorOrganizationKey::id($job['brand_id'] ?? ''),
                    (int)$job['id'],
                    $values,
                    $resumeMeta,
                    $ref,
                    $sourceType
                );

                // A valid application is never rolled back because mail transport is down.
                $mailService = new RecruitmentV2CommunicationService();
                $subject = 'Application received — ' . (string)($application['job_title'] ?? 'Position');
                try {
                    $result = $mailService->applicationReceived($application);
                    $mailService->record(\App\Services\HRMS\FactorOrganizationKey::id($job['brand_id'] ?? ''), (int)$application['id'], 'application_received', (string)$application['candidate_email'], $subject, $result);
                } catch (\Throwable $mailError) {
                    log_message('error', 'Recruitment V2 application receipt email failed: ' . $mailError->getMessage());
                    try {
                        $mailService->record(\App\Services\HRMS\FactorOrganizationKey::id($job['brand_id'] ?? ''), (int)$application['id'], 'application_received', (string)$application['candidate_email'], $subject, array('success'=>false,'message'=>$mailError->getMessage()));
                    } catch (\Throwable $ignore) {}
                }

                return view('Hrms/public/recruitment-v2/application-success', array('job' => $job, 'application' => $application));
            } catch (\InvalidArgumentException $e) {
                if (!empty($resumeMeta)) { (new RecruitmentV2DocumentStorage())->remove($resumeMeta); }
                $error = $e->getMessage();
            } catch (\Throwable $e) {
                if (!empty($resumeMeta)) { (new RecruitmentV2DocumentStorage())->remove($resumeMeta); }
                log_message('error', 'Recruitment V2 public apply failed: ' . $e->getMessage());
                $error = 'We could not submit your application. Please try again.';
            }
        }
        return view('Hrms/public/recruitment-v2/apply', array(
            'job' => $job,
            'error' => $error,
            'values' => $values,
            'referral_token' => $ref,
            'source_type' => $this->sourceTypeFromRequest((string)($values['source_type'] ?? '')),
        ));
    }

    private function allowApplicationRequest($brandId, int $jobId): bool
    {
        try {
            $throttler = \Config\Services::throttler();
            $ip = (string)$this->request->getIPAddress();
            return $throttler->check('recruit-v2-apply-' . hash('sha256', $brandId . '|' . $jobId . '|' . $ip), 8, 60);
        } catch (\Throwable $e) {
            return true;
        }
    }

    private function sourceTypeFromRequest(string $fallback = ''): string
    {
        $source = strtolower(trim((string)($this->request->getGet('src') ?? $fallback)));
        $allowed = array('public_careers','internal_careers','direct_link','linkedin','naukri','indeed','whatsapp','other');
        return in_array($source, $allowed, true) ? $source : 'public_careers';
    }
}
