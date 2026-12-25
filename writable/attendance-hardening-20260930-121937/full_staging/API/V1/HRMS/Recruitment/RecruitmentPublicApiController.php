<?php

namespace Api\V1\HRMS\Recruitment;

use CodeIgniter\Controller;
use App\Models\HRMS\Recruitment\RecruitmentPublicModel;
use App\Services\HRMS\Recruitment\RecruitmentDocumentStorage;
use App\Services\HRMS\Recruitment\RecruitmentReferralService;
use App\Services\HRMS\Recruitment\OfferWorkflowService;
use App\Models\HRMS\Recruitment\RecruitmentOnboardingModel;

/** Public Recruitment forms and careers endpoints. No HRMS login required. PHP 7.4 compatible. */
class RecruitmentPublicApiController extends Controller
{
    /** @var RecruitmentPublicModel */
    protected $publicModel;
    /** @var RecruitmentReferralService */
    protected $referralService;

    public function __construct()
    {
        $this->publicModel = new RecruitmentPublicModel();
        $this->referralService = new RecruitmentReferralService();
    }

    public function showCareers($token = '')
    {
        $settings = $this->publicModel->getCareersByToken((string) $token);
        if (empty($settings)) {
            return view('Hrms/public/form-expired', array('message' => 'This careers page is unavailable.'));
        }
        $brandId = (int) ($settings['brand_id'] ?? 0);
        $referralToken = trim((string) $this->request->getGet('ref'));
        $referralContext = $this->referralService->resolvePublicLink($referralToken, $brandId, 0);
        if (!empty($referralContext)) { $this->referralService->trackPublicClick($referralContext); }
        $jobs = $this->publicModel->getPublicCareerJobs($brandId);
        if (!empty($referralContext)) {
            foreach ($jobs as &$job) {
                if (!empty($job['detail_url'])) { $job['detail_url'] = $this->appendReferral((string) $job['detail_url'], $referralToken); }
                if (!empty($job['apply_url'])) { $job['apply_url'] = $this->appendReferral((string) $job['apply_url'], $referralToken); }
            }
            unset($job);
        }
        return view('Hrms/public/recruitment-careers', array(
            'settings' => $settings,
            'jobs' => $jobs,
            'referralContext' => $referralContext,
        ));
    }

    public function showForm($token = '')
    {
        $form = $this->publicModel->getActiveFormByToken((string) $token);
        if (empty($form)) {
            return view('Hrms/public/form-expired', array('message' => 'This form link is invalid, expired, or already submitted.'));
        }
        $sourceToken = trim((string) $this->request->getGet('source_token'));
        $sourceContext = $this->publicModel->resolveSourceContext((int) ($form['brand_id'] ?? 0),(int) ($form['id'] ?? 0),$sourceToken);
        $jobId = in_array((string) ($form['reference_type'] ?? ''), array('job','recruitment_job'), true) ? (int) ($form['reference_id'] ?? 0) : 0;
        $referralToken = trim((string) $this->request->getGet('ref'));
        $referralContext = $this->referralService->resolvePublicLink($referralToken, (int) ($form['brand_id'] ?? 0), $jobId);
        return view('Hrms/public/recruitment-public-form', array(
            'token'=>$token,'form'=>$form,'schema'=>$form['form_schema'] ?? array('fields'=>array()),'sourceToken'=>$sourceToken,'sourceContext'=>$sourceContext,
            'referralToken'=>$referralToken,'referralContext'=>$referralContext,
        ));
    }

    public function showJob($sourceToken = '')
    {
        $source = $this->publicModel->getActiveJobSourceByToken((string) $sourceToken);
        if (empty($source)) {
            return view('Hrms/public/form-expired', array('message' => 'This job link is invalid, expired, or no longer accepting applications.'));
        }
        $this->publicModel->trackJobSourceClick($source,array('ip_address'=>$this->request->getIPAddress(),'user_agent'=>(string)$this->request->getUserAgent()));
        $referralToken = trim((string) $this->request->getGet('ref'));
        $referralContext = $this->referralService->resolvePublicLink($referralToken, (int) ($source['brand_id'] ?? 0), (int) ($source['job_id'] ?? 0));
        if (!empty($referralContext)) { $this->referralService->trackPublicClick($referralContext); }
        $applyUrl = site_url('hrms/public/recruitment/form/'.$source['form_token'].'?source_token='.rawurlencode((string)$sourceToken));
        if (!empty($referralContext)) { $applyUrl = $this->appendReferral($applyUrl, $referralToken); }
        return view('Hrms/public/recruitment-career-job', array(
            'source'=>$source,'sourceToken'=>$sourceToken,'applyUrl'=>$applyUrl,'referralContext'=>$referralContext,
        ));
    }

    public function submitForm($token = '')
    {
        $form=$this->publicModel->getActiveFormByToken((string)$token);
        if(empty($form)){return $this->response->setStatusCode(404)->setJSON(array('success'=>false,'message'=>'This form link is invalid, expired, or already submitted.'));}
        $schema=$form['form_schema'] ?? array('fields'=>array());$answers=$this->collectAnswers($schema);$upload=$this->saveUploadedFiles($form,$schema);$files=$upload['files'];
        $errors=array_merge($this->publicModel->validateAnswers($schema,$answers,$files),$upload['errors']);if(!empty($errors)){$this->cleanupSavedFiles($files,(int)($form['brand_id'] ?? 0));return $this->response->setStatusCode(422)->setJSON(array('success'=>false,'message'=>'Please correct the highlighted fields.','errors'=>$errors));}
        $sourceToken=trim((string)($this->request->getPost('source_token') ?: $this->request->getGet('source_token')));$sourceContext=$this->publicModel->resolveSourceContext((int)($form['brand_id'] ?? 0),(int)($form['id'] ?? 0),$sourceToken);
        $jobId=in_array((string)($form['reference_type'] ?? ''),array('job','recruitment_job'),true)?(int)($form['reference_id'] ?? 0):0;
        $referralToken=trim((string)($this->request->getPost('referral_token') ?: $this->request->getGet('ref')));
        $referralContext=$this->referralService->resolvePublicLink($referralToken,(int)($form['brand_id'] ?? 0),$jobId);
        try{
            $id=$this->publicModel->saveSubmission($form,$answers,$files,$sourceContext,$referralContext);
            if($id<=0){throw new \RuntimeException('Submission insert failed.');}
            if(!empty($referralContext)){
                try{$this->referralService->registerSubmittedReferral($form,$id,$answers,$referralContext);}catch(\Throwable $refError){log_message('error','Referral attribution registration failed: '.$refError->getMessage());}
            }
            return $this->response->setJSON(array('success'=>true,'message'=>'Your application was submitted successfully.','submission_id'=>$id,'referral_attributed'=>!empty($referralContext)));
        }
        catch(\Throwable $e){$this->cleanupSavedFiles($files,(int)($form['brand_id'] ?? 0));log_message('error','Public recruitment form submission failed: '.$e->getMessage());return $this->response->setStatusCode(500)->setJSON(array('success'=>false,'message'=>'Unable to submit the form right now.'));}
    }

    public function showOffer($token = '')
    {
        try {
            $offer = (new OfferWorkflowService())->publicOffer((string) $token, true);
        } catch (\Throwable $e) {
            log_message('error', 'Public offer view failed: ' . $e->getMessage());
            $offer = array('state' => 'invalid', 'message' => 'This offer link is unavailable.');
        }
        return $this->secureOfferPage(view('Hrms/public/recruitment-offer-response', array(
            'token' => (string) $token,
            'offer' => $offer,
        )));
    }

    public function respondToOffer($token = '')
    {
        $status = strtolower(trim((string) $this->request->getPost('response')));
        $reason = trim((string) $this->request->getPost('reason'));
        if ($status === 'accepted' && (string) $this->request->getPost('acknowledge') !== '1') {
            return $this->response
                ->setStatusCode(422)
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->setJSON(array('success' => false, 'message' => 'Confirm that you reviewed the complete approved offer before accepting.'));
        }
        try {
            $result = (new OfferWorkflowService())->publicResponse((string) $token, $status, $reason, array(
                'ip_address' => (string) $this->request->getIPAddress(),
                'user_agent' => (string) $this->request->getUserAgent(),
            ));
            return $this->response
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setJSON(array('success' => true, 'message' => $status === 'accepted' ? 'Your acceptance has been recorded.' : 'Your response has been recorded.', 'data' => $result));
        } catch (\InvalidArgumentException $e) {
            return $this->response
                ->setStatusCode(422)
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->setJSON(array('success' => false, 'message' => $e->getMessage()));
        } catch (\Throwable $e) {
            log_message('error', 'Public offer response failed: ' . $e->getMessage());
            return $this->response
                ->setStatusCode(500)
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->setJSON(array('success' => false, 'message' => 'Your response could not be recorded right now. Please contact the hiring team.'));
        }
    }

    public function showAcknowledgement($token = '')
    {
        try {
            $acknowledgement = (new RecruitmentOnboardingModel())->publicCandidateAcknowledgement((string) $token);
        } catch (\Throwable $e) {
            log_message('error', 'Public onboarding acknowledgement view failed: ' . $e->getMessage());
            $acknowledgement = array('state' => 'invalid', 'message' => 'This acknowledgement link is unavailable.');
        }
        return $this->secureOfferPage(view('Hrms/public/recruitment-acknowledgement-response', array(
            'token' => (string) $token,
            'acknowledgement' => $acknowledgement,
        )));
    }

    public function respondToAcknowledgement($token = '')
    {
        if ((string) $this->request->getPost('acknowledge') !== '1') {
            return $this->response->setStatusCode(422)->setJSON(array(
                'success' => false,
                'message' => 'Confirm that you reviewed the complete acknowledgement before accepting.',
            ));
        }
        try {
            $result = (new RecruitmentOnboardingModel())->acceptCandidateAcknowledgement(
                (string) $token,
                trim((string) $this->request->getPost('signer_name')),
                array(
                    'ip' => (string) $this->request->getIPAddress(),
                    'user_agent' => (string) $this->request->getUserAgent(),
                )
            );
            return $this->response
                ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                ->setJSON(array('success' => true, 'message' => 'Your acknowledgement has been recorded.', 'data' => $result));
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON(array('success' => false, 'message' => $e->getMessage()));
        } catch (\Throwable $e) {
            log_message('error', 'Public onboarding acknowledgement response failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(array('success' => false, 'message' => 'Your acknowledgement could not be recorded right now.'));
        }
    }

    private function secureOfferPage(string $html)
    {
        return $this->response
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('X-Frame-Options', 'DENY')
            ->setHeader('Referrer-Policy', 'no-referrer')
            ->setHeader('Content-Security-Policy', "default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'")
            ->setBody($html);
    }

    private function appendReferral(string $url, string $token): string
    {
        if ($url === '' || $token === '') { return $url; }
        return $url . (strpos($url, '?') === false ? '?' : '&') . 'ref=' . rawurlencode($token);
    }

    private function collectAnswers(array $schema): array
    {
        $answers=array();$fields=is_array($schema['fields'] ?? null)?$schema['fields']:array();foreach($fields as $field){$key=trim((string)($field['key'] ?? ''));if($key===''||($field['type'] ?? '')==='file'){continue;}$answers[$key]=$this->request->getPost($key);}return $answers;
    }

    private function saveUploadedFiles(array $form, array $schema): array
    {
        $saved = array();
        $errors = array();
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : array();
        $storage = new RecruitmentDocumentStorage();
        $brandId = (int) ($form['brand_id'] ?? 0);
        $formId = (int) ($form['id'] ?? 0);

        foreach ($fields as $field) {
            $key = trim((string) ($field['key'] ?? ''));
            if ($key === '' || ($field['type'] ?? '') !== 'file') {
                continue;
            }
            $file = $this->request->getFile($key);
            if (!$file || (method_exists($file, 'getError') && (int) $file->getError() === UPLOAD_ERR_NO_FILE)) {
                continue;
            }
            if (!$file->isValid() || $file->hasMoved()) {
                $errors[$key] = 'Unable to read this upload. Please choose the file again.';
                continue;
            }
            $result = $storage->storePublicFormFile($file, $brandId, $formId, $key !== '' ? $key : 'document');
            if (empty($result['success'])) {
                log_message('error', 'Recruitment public form upload failed for field ' . $key . ': ' . (string) ($result['message'] ?? 'unknown'));
                $errors[$key] = (string) ($result['message'] ?? 'Unable to upload this file.');
                continue;
            }
            $saved[$key] = array(
                'original_name' => (string) ($result['original_name'] ?? ''),
                'file_name' => (string) ($result['file_name'] ?? ''),
                'file_path' => (string) ($result['file_path'] ?? ''),
                'file_url' => (string) ($result['file_url'] ?? ($result['file_path'] ?? '')),
                'mime_type' => $result['mime_type'] ?? null,
                'size_bytes' => isset($result['size_bytes']) ? (int) $result['size_bytes'] : null,
            );
        }

        return array('files' => $saved, 'errors' => $errors);
    }

    private function cleanupSavedFiles(array $files, int $brandId): void
    {
        if ($brandId <= 0 || empty($files)) { return; }
        $storage = new RecruitmentDocumentStorage();
        foreach ($files as $file) {
            if (!is_array($file)) { continue; }
            $path = trim((string) ($file['file_path'] ?? ''));
            if ($path !== '') { $storage->deletePublicFormFile($path, $brandId); }
        }
    }
}
