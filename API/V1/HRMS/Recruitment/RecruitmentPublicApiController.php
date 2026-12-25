<?php

namespace Api\V1\HRMS\Recruitment;

use CodeIgniter\Controller;
use App\Models\HRMS\Recruitment\RecruitmentPublicModel;
use App\Services\HRMS\Recruitment\RecruitmentDocumentStorage;
use App\Services\HRMS\Recruitment\RecruitmentReferralService;
use App\Services\HRMS\Recruitment\OfferWorkflowService;
use App\Services\HRMS\Recruitment\PreOfferWorkflowService;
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
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($settings['brand_id'] ?? '');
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
        $company = $this->publicModel->getCompanyProfile($brandId);
        if (trim((string) ($settings['company_name'] ?? '')) !== '') { $company['company_name'] = trim((string) $settings['company_name']); }
        $company['careers_url'] = $this->careersUrlFor($company, $referralToken);
        return view('Hrms/public/recruitment-careers', array(
            'settings' => $settings,
            'jobs' => $jobs,
            'referralContext' => $referralContext,
            'company' => $company,
        ));
    }

    public function showForm($token = '')
    {
        $form = $this->publicModel->getActiveFormByToken((string) $token);
        if (empty($form)) {
            return view('Hrms/public/form-expired', array('message' => 'This form link is invalid, expired, or already submitted.'));
        }
        $sourceToken = trim((string) $this->request->getGet('source_token'));
        $sourceContext = $this->publicModel->resolveSourceContext(\App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? ''),(int) ($form['id'] ?? 0),$sourceToken);
        $jobId = in_array((string) ($form['reference_type'] ?? ''), array('job','recruitment_job'), true) ? (int) ($form['reference_id'] ?? 0) : 0;
        $referralToken = trim((string) $this->request->getGet('ref'));
        $referralContext = $this->referralService->resolvePublicLink($referralToken, \App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? ''), $jobId);
        $formBrandId = \App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? '');
        $company = $this->publicModel->getCompanyProfile($formBrandId);
        $company['careers_url'] = $this->careersUrlFor($company, $referralToken);
        $jobSummary = $jobId > 0 ? $this->publicModel->getPublicJobSummary($formBrandId, $jobId) : array();
        return view('Hrms/public/recruitment-public-form', array(
            'token'=>$token,'form'=>$form,'schema'=>$form['form_schema'] ?? array('fields'=>array()),'sourceToken'=>$sourceToken,'sourceContext'=>$sourceContext,
            'referralToken'=>$referralToken,'referralContext'=>$referralContext,
            'company'=>$company,'jobSummary'=>$jobSummary,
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
        $referralContext = $this->referralService->resolvePublicLink($referralToken, \App\Services\HRMS\FactorOrganizationKey::id($source['brand_id'] ?? ''), (int) ($source['job_id'] ?? 0));
        if (!empty($referralContext)) { $this->referralService->trackPublicClick($referralContext); }
        $applyUrl = site_url('hrms/public/recruitment/form/'.$source['form_token'].'?source_token='.rawurlencode((string)$sourceToken));
        if (!empty($referralContext)) { $applyUrl = $this->appendReferral($applyUrl, $referralToken); }
        $jobBrandId = \App\Services\HRMS\FactorOrganizationKey::id($source['brand_id'] ?? '');
        $company = $this->publicModel->getCompanyProfile($jobBrandId);
        $company['careers_url'] = $this->careersUrlFor($company, $referralToken);
        $moreJobs = array();
        foreach ($this->publicModel->getPublicCareerJobs($jobBrandId) as $candidate) {
            if ((int) ($candidate['id'] ?? 0) === (int) ($source['job_id'] ?? 0) || empty($candidate['detail_url'])) { continue; }
            if (!empty($referralContext)) { $candidate['detail_url'] = $this->appendReferral((string) $candidate['detail_url'], $referralToken); }
            $moreJobs[] = $candidate;
            if (count($moreJobs) >= 3) { break; }
        }
        return view('Hrms/public/recruitment-career-job', array(
            'source'=>$source,'sourceToken'=>$sourceToken,'applyUrl'=>$applyUrl,'referralContext'=>$referralContext,
            'company'=>$company,'moreJobs'=>$moreJobs,
        ));
    }

    public function submitForm($token = '')
    {
        $form=$this->publicModel->getActiveFormByToken((string)$token);
        if(empty($form)){return $this->response->setStatusCode(404)->setJSON(array('success'=>false,'message'=>'This form link is invalid, expired, or already submitted.'));}
        $oversized=$this->rejectOversizedPublicPost($form);
        if($oversized!==null){return $oversized;}
        $schema=$form['form_schema'] ?? array('fields'=>array());$answers=$this->collectAnswers($schema);$upload=$this->saveUploadedFiles($form,$schema);$files=$upload['files'];
        $errors=array_merge($this->publicModel->validateAnswers($schema,$answers,$files),$upload['errors']);if(!empty($errors)){$this->cleanupSavedFiles($files,\App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? ''));return $this->response->setStatusCode(422)->setJSON(array('success'=>false,'message'=>'Please correct the highlighted fields.','errors'=>$errors));}
        $sourceToken=trim((string)($this->request->getPost('source_token') ?: $this->request->getGet('source_token')));$sourceContext=$this->publicModel->resolveSourceContext(\App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? ''),(int)($form['id'] ?? 0),$sourceToken);
        $jobId=in_array((string)($form['reference_type'] ?? ''),array('job','recruitment_job'),true)?(int)($form['reference_id'] ?? 0):0;
        $referralToken=trim((string)($this->request->getPost('referral_token') ?: $this->request->getGet('ref')));
        $referralContext=$this->referralService->resolvePublicLink($referralToken,\App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? ''),$jobId);
        try{
            $id=$this->publicModel->saveSubmission($form,$answers,$files,$sourceContext,$referralContext);
            if($id<=0){throw new \RuntimeException('Submission insert failed.');}
            if(!empty($referralContext)){
                try{$this->referralService->registerSubmittedReferral($form,$id,$answers,$referralContext);}catch(\Throwable $refError){log_message('error','Referral attribution registration failed: '.$refError->getMessage());}
            }
            return $this->response->setJSON(array('success'=>true,'message'=>'Your application was submitted successfully.','submission_id'=>$id,'referral_attributed'=>!empty($referralContext)));
        }
        catch(\Throwable $e){$this->cleanupSavedFiles($files,\App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? ''));log_message('error','Public recruitment form submission failed: '.$e->getMessage());return $this->response->setStatusCode(500)->setJSON(array('success'=>false,'message'=>'Unable to submit the form right now.'));}
    }

    /** Exchange the raw email token for a normal server-side session and immediately remove it from the URL. */
    public function openPreOffer($token = '')
    {
        if (!$this->allowPublicPreOfferRequest(30)) {
            return $this->response->setStatusCode(429)->setBody('Too many requests. Please try again shortly.');
        }
        try {
            $detail = (new PreOfferWorkflowService())->publicAccessFromToken((string)$token);
            $tokenId = (int)($detail['token']['id'] ?? 0);
            if ($tokenId <= 0) { throw new \InvalidArgumentException('This document-upload link is invalid or expired.'); }
            session()->set('recruitment_pre_offer_token_id', $tokenId);
            session()->set('recruitment_pre_offer_application_id', (int)($detail['token']['application_id'] ?? 0));
            return redirect()->to(site_url('hrms/public/recruitment/pre-offer'));
        } catch (\Throwable $e) {
            return $this->secureOfferPage(view('Hrms/public/form-expired', array('message'=>'This document-upload link is invalid or expired.')));
        }
    }

    public function showPreOfferDocuments()
    {
        if (!$this->allowPublicPreOfferRequest(90)) {
            return $this->response->setStatusCode(429)->setBody('Too many requests. Please try again shortly.');
        }
        try {
            $detail = $this->currentPreOfferAccess(false);
        } catch (\Throwable $e) {
            return $this->secureOfferPage(view('Hrms/public/form-expired', array('message'=>'This document-upload session is invalid or expired. Please open the secure link from your email again.')));
        }
        return $this->secureOfferPage(view('Hrms/public/recruitment-pre-offer-documents', array('preOffer'=>$detail)));
    }

    public function uploadPreOfferDocument($documentId = 0)
    {
        if (!$this->allowPublicPreOfferRequest(45)) {
            return $this->response->setStatusCode(429)->setJSON(array('success'=>false,'message'=>'Too many upload requests. Please try again shortly.'));
        }
        try {
            $detail = $this->currentPreOfferAccess(false);
            $file = $this->request->getFile('document_file');
            if (!$file || (method_exists($file,'getError') && (int)$file->getError() === UPLOAD_ERR_NO_FILE)) {
                throw new \InvalidArgumentException('Choose a document to upload.');
            }
            $result = (new PreOfferWorkflowService())->uploadCandidateDocument((int)$detail['token']['id'], (int)$documentId, $file);
            return $this->publicPreOfferJson(array('success'=>true,'message'=>'Document uploaded successfully.','data'=>$result));
        } catch (\InvalidArgumentException $e) {
            return $this->publicPreOfferJson(array('success'=>false,'message'=>$e->getMessage()), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Public pre-offer document upload failed: ' . $e->getMessage());
            return $this->publicPreOfferJson(array('success'=>false,'message'=>'Unable to upload this document right now.'), 500);
        }
    }

    public function submitPreOfferDocuments()
    {
        if (!$this->allowPublicPreOfferRequest(30)) {
            return $this->response->setStatusCode(429)->setJSON(array('success'=>false,'message'=>'Too many requests. Please try again shortly.'));
        }
        try {
            $detail = $this->currentPreOfferAccess(false);
            $result = (new PreOfferWorkflowService())->submitCandidateDocuments((int)$detail['token']['id']);
            return $this->publicPreOfferJson(array('success'=>true,'message'=>'Your documents were submitted to HR successfully.','data'=>$result));
        } catch (\InvalidArgumentException $e) {
            return $this->publicPreOfferJson(array('success'=>false,'message'=>$e->getMessage()), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Public pre-offer document submission failed: ' . $e->getMessage());
            return $this->publicPreOfferJson(array('success'=>false,'message'=>'Unable to submit your documents right now.'), 500);
        }
    }

    public function downloadPreOfferLoi()
    {
        try {
            $detail = $this->currentPreOfferAccess(true);
            $file = (new PreOfferWorkflowService())->publicLoiFile((int)$detail['token']['id']);
            $binary = @file_get_contents((string)$file['absolute_path']);
            if ($binary === false) { throw new \InvalidArgumentException('LOI file was not found.'); }
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string)($file['name'] ?? 'Letter-of-Intent.pdf'));
            return $this->response
                ->setHeader('Content-Type','application/pdf')
                ->setHeader('Content-Disposition','inline; filename="'.$name.'"')
                ->setHeader('Cache-Control','private, no-store')
                ->setHeader('X-Content-Type-Options','nosniff')
                ->setBody($binary);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(404)->setBody('LOI file is unavailable.');
        }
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
        $reasonCode = trim((string) $this->request->getPost('reason_code'));
        $note = trim((string) $this->request->getPost('note'));
        $reason = trim((string) $this->request->getPost('reason'));
        if ($status === 'rejected') {
            $allowedReasons = array('compensation'=>'Compensation','joining_date'=>'Joining date','accepted_other_offer'=>'Accepted another offer','location'=>'Location','personal'=>'Personal reason','other'=>'Other');
            if (!isset($allowedReasons[$reasonCode])) {
                return $this->response->setStatusCode(422)->setJSON(array('success'=>false,'message'=>'Choose a reason for declining the offer.'));
            }
            $reason = $allowedReasons[$reasonCode] . ($note !== '' ? ': ' . $note : '');
        }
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

    public function downloadOffer($token = '')
    {
        try {
            $file = (new OfferWorkflowService())->publicDocument((string) $token);
            $binary = @file_get_contents((string) ($file['absolute_path'] ?? ''));
            if ($binary === false) {
                throw new \InvalidArgumentException('Offer document is unavailable.');
            }
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) ($file['download_name'] ?? 'Offer-Letter.pdf'));
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($binary);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(404)->setBody('Offer document is unavailable.');
        }
    }

    public function showAcknowledgement($token = '')
    {
        return $this->secureOfferPage(view('Hrms/public/recruitment-acknowledgement-response', array(
            'token' => (string) $token,
            'acknowledgement' => array(
                'state' => 'retired',
                'message' => 'Candidate acknowledgement letters are retired. Contact the hiring team if you need help with your onboarding documents.',
            ),
        )));
    }

    public function respondToAcknowledgement($token = '')
    {
        return $this->response->setStatusCode(410)->setJSON(array(
            'success' => false,
            'message' => 'Public acknowledgement responses are retired. Historical acknowledgement records remain unchanged.',
        ));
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

    private function currentPreOfferAccess(bool $touch = false): array
    {
        $tokenId = (int)(session()->get('recruitment_pre_offer_token_id') ?? 0);
        if ($tokenId <= 0) { throw new \InvalidArgumentException('Document-upload session not found.'); }
        return (new PreOfferWorkflowService())->publicAccessFromTokenId($tokenId, $touch);
    }

    private function allowPublicPreOfferRequest(int $capacity): bool
    {
        try {
            $throttler = \Config\Services::throttler();
            $ip = (string)$this->request->getIPAddress();
            return $throttler->check('recruit-preoffer-' . hash('sha256',$ip), max(5,$capacity), 60);
        } catch (\Throwable $e) {
            return true;
        }
    }

    private function publicPreOfferJson(array $payload, int $status = 200)
    {
        if (function_exists('csrf_token') && function_exists('csrf_hash')) {
            $payload['csrf'] = array('name'=>(string)csrf_token(),'hash'=>(string)csrf_hash());
        }
        return $this->response
            ->setStatusCode($status)
            ->setHeader('Cache-Control','no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('X-Content-Type-Options','nosniff')
            ->setHeader('Referrer-Policy','no-referrer')
            ->setJSON($payload);
    }

    /** Public careers home URL for a company (empty when the page is not enabled). Keeps the referral token. */
    private function careersUrlFor(array $company, string $referralToken = ''): string
    {
        $url = (string) ($company['careers_url'] ?? '');
        return ($url !== '' && $referralToken !== '') ? $this->appendReferral($url, $referralToken) : $url;
    }

    private function appendReferral(string $url, string $token): string
    {
        if ($url === '' || $token === '') { return $url; }
        return $url . (strpos($url, '?') === false ? '?' : '&') . 'ref=' . rawurlencode($token);
    }

    private function rejectOversizedPublicPost(array $form)
    {
        $length = (int) $this->request->getServer('CONTENT_LENGTH');
        if ($length <= (10 * 1024 * 1024) + (256 * 1024)) {
            return null;
        }
        $errors = array();
        $schema = is_array($form['form_schema'] ?? null) ? $form['form_schema'] : array();
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : array();
        foreach ($fields as $field) {
            $key = trim((string) ($field['key'] ?? ''));
            if ($key !== '' && ($field['type'] ?? '') === 'file') {
                $errors[$key] = 'Document must be between 1 byte and 10 MB.';
            }
        }
        if (empty($errors)) {
            $errors['resume'] = 'Document must be between 1 byte and 10 MB.';
        }
        return $this->response->setStatusCode(422)->setJSON(array(
            'success' => false,
            'message' => 'Please correct the highlighted fields.',
            'errors' => $errors,
        ));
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
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($form['brand_id'] ?? '');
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

    private function cleanupSavedFiles(array $files, $brandId): void
    {
        if (\App\Services\HRMS\FactorOrganizationKey::id($brandId) === '' || empty($files)) { return; }
        $storage = new RecruitmentDocumentStorage();
        foreach ($files as $file) {
            if (!is_array($file)) { continue; }
            $path = trim((string) ($file['file_path'] ?? ''));
            if ($path !== '') { $storage->deletePublicFormFile($path, $brandId); }
        }
    }
}
