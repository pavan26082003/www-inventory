<?php

namespace Api\V1\HRMS;

use CodeIgniter\Controller;
use App\Models\HRMS\HRMSPublicTalentModel;

/**
 * HRMSPublicTalentApiController
 * Public token-based forms. This intentionally does not extend HRMS_BaseController/Security_Controller.
 * PHP 7.4 compatible.
 */
class HRMSPublicTalentApiController extends Controller
{
    protected HRMSPublicTalentModel $publicTalentModel;

    public function __construct()
    {
        $this->publicTalentModel = new HRMSPublicTalentModel();
    }

    public function showForm($token = '')
    {
        $form = $this->publicTalentModel->getActiveFormByToken((string) $token);

        if (empty($form)) {
            return view('Hrms/public/form-expired', array(
                'message' => 'This form link is invalid, expired, or already submitted.',
            ));
        }

        $sourceToken = trim((string) $this->request->getGet('source_token'));
        $sourceContext = $this->publicTalentModel->resolveSourceContext(
            (int) ($form['brand_id'] ?? 0),
            (int) ($form['id'] ?? 0),
            $sourceToken
        );

        return view('Hrms/public/talent-public-form', array(
            'token' => $token,
            'form' => $form,
            'schema' => $form['form_schema'] ?? array('fields' => array()),
            'sourceToken' => $sourceToken,
            'sourceContext' => $sourceContext,
        ));
    }


    public function showCareerJob($sourceToken = '')
    {
        $source = $this->publicTalentModel->getActiveJobSourceByToken((string) $sourceToken);

        if (empty($source)) {
            return view('Hrms/public/form-expired', array(
                'message' => 'This job link is invalid, expired, or no longer accepting applications.',
            ));
        }

        $this->publicTalentModel->trackJobSourceClick($source, array(
            'ip_address' => $this->request->getIPAddress(),
            'user_agent' => (string) $this->request->getUserAgent(),
        ));

        return view('Hrms/public/talent-career-job', array(
            'source' => $source,
            'sourceToken' => $sourceToken,
            'applyUrl' => site_url('hrms/public/talent/form/' . $source['form_token'] . '?source_token=' . rawurlencode((string) $sourceToken)),
        ));
    }

    public function submitForm($token = '')
    {
        $form = $this->publicTalentModel->getActiveFormByToken((string) $token);

        if (empty($form)) {
            return $this->response->setStatusCode(404)->setJSON(array(
                'success' => false,
                'message' => 'This form link is invalid, expired, or already submitted.',
            ));
        }

        $schema = $form['form_schema'] ?? array('fields' => array());
        $answers = $this->collectAnswers($schema);
        $uploadedFiles = $this->saveUploadedFiles($form, $schema);

        $errors = $this->publicTalentModel->validateAnswers($schema, $answers, $uploadedFiles);
        if (!empty($errors)) {
            return $this->response->setStatusCode(422)->setJSON(array(
                'success' => false,
                'message' => 'Please correct the highlighted fields.',
                'errors' => $errors,
            ));
        }

        $sourceToken = trim((string) ($this->request->getPost('source_token') ?: $this->request->getGet('source_token')));
        $sourceContext = $this->publicTalentModel->resolveSourceContext(
            (int) ($form['brand_id'] ?? 0),
            (int) ($form['id'] ?? 0),
            $sourceToken
        );

        try {
            $id = $this->publicTalentModel->saveSubmission($form, $answers, $uploadedFiles, $sourceContext);
            if ($id <= 0) {
                throw new \RuntimeException('Submission insert failed.');
            }

            return $this->response->setJSON(array(
                'success' => true,
                'message' => 'Your details were submitted successfully.',
                'submission_id' => $id,
            ));
        } catch (\Throwable $e) {
            log_message('error', 'Public talent form submission failed: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON(array(
                'success' => false,
                'message' => 'Unable to submit the form right now.',
            ));
        }
    }

    private function collectAnswers(array $schema): array
    {
        $answers = array();
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : array();

        foreach ($fields as $field) {
            $key = trim((string) ($field['key'] ?? ''));
            if ($key === '') {
                continue;
            }

            if (($field['type'] ?? '') === 'file') {
                continue;
            }

            $answers[$key] = $this->request->getPost($key);
        }

        return $answers;
    }

    private function saveUploadedFiles(array $form, array $schema): array
    {
        $saved = array();
        $fields = is_array($schema['fields'] ?? null) ? $schema['fields'] : array();

        foreach ($fields as $field) {
            $key = trim((string) ($field['key'] ?? ''));
            if ($key === '' || ($field['type'] ?? '') !== 'file') {
                continue;
            }

            $file = $this->request->getFile($key);
            if (!$file || !$file->isValid() || $file->hasMoved()) {
                continue;
            }

            if ($file->getSize() > 10 * 1024 * 1024) {
                continue;
            }

            $brandId = (int) ($form['brand_id'] ?? 0);
            $formId = (int) ($form['id'] ?? 0);
            $folder = 'uploads/hrms/public_forms/' . $brandId . '/' . $formId;
            $target = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $folder);

            if (!is_dir($target)) {
                @mkdir($target, 0755, true);
            }

            $newName = $file->getRandomName();
            $file->move($target, $newName);

            $saved[$key] = array(
                'original_name' => $file->getClientName(),
                'file_name' => $newName,
                'file_path' => $folder . '/' . $newName,
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $file->getSize(),
            );
        }

        return $saved;
    }
}
