<?php

namespace Api\V1\HRMS\Recruitment;

use App\Models\HRMS\HRMSEmployeeModel;
use App\Models\HRMS\HRMSOnboardingChecklistModel;
use App\Models\HRMS\HRMSOnboardingDocumentsModel;
use App\Models\HRMS\Recruitment\RecruitmentOnboardingModel;
use App\Services\HRMS\Recruitment\RecruitmentOnboardingWorkflowService;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;
use App\Services\HRMS\Recruitment\RecruitmentCommunicationOutboxService;

/** Canonical Recruitment pre-joining onboarding API. PHP 7.4 compatible. */
class RecruitmentOnboardingApiController extends RecruitmentBaseApiController
{
    /** @var RecruitmentOnboardingModel */
    protected $onboardingModel;
    /** @var HRMSOnboardingDocumentsModel|null */
    protected $onboardingDocumentsModel;
    /** @var HRMSOnboardingChecklistModel|null */
    protected $onboardingChecklistModel;
    /** @var HRMSEmployeeModel */
    protected $employeeModel;

    public function __construct()
    {
        parent::__construct();
        $this->onboardingModel = new RecruitmentOnboardingModel();
        $this->employeeModel = new HRMSEmployeeModel();
        try { $this->onboardingDocumentsModel = new HRMSOnboardingDocumentsModel(); }
        catch (\Throwable $e) { log_message('error', 'Recruitment onboarding documents unavailable: ' . $e->getMessage()); $this->onboardingDocumentsModel = null; }
        try { $this->onboardingChecklistModel = new HRMSOnboardingChecklistModel(); }
        catch (\Throwable $e) { log_message('error', 'Recruitment onboarding checklist unavailable: ' . $e->getMessage()); $this->onboardingChecklistModel = null; }
    }
protected function docsModel()
    {
        if ($this->onboardingDocumentsModel === null) {
            throw new \InvalidArgumentException(
                'Onboarding documents module is unavailable on this server. Deploy HRMSOnboardingDocumentsModel (and optional DocumentVault files for DMS uploads).'
            );
        }

        return $this->onboardingDocumentsModel;
    }

protected function onboardingTaskChecklistModel()
    {
        if ($this->onboardingChecklistModel === null) {
            throw new \InvalidArgumentException(
                'Onboarding checklist templates are unavailable. Deploy HRMSOnboardingChecklistModel and run hrms_checklist_templates.sql.'
            );
        }

        return $this->onboardingChecklistModel;
    }

public function onboarding()
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $permissions = $this->getHrmsPermissions();
            return array(
                'rows' => $this->onboardingModel->getOnboardingRecords($this->getHrmsBrandId(), $this->request->getGet()),
                'capabilities' => array(
                    'can_manage' => RecruitmentPermissionResolver::can($permissions, 'onboarding.manage'),
                    'can_verify_documents' => RecruitmentPermissionResolver::can($permissions, 'onboarding.documents.verify'),
                    'can_verify_identity' => RecruitmentPermissionResolver::can($permissions, 'onboarding.identity.verify'),
                    'can_manage_acknowledgements' => false, // legacy generated-letter flow is retired from the active UI
                    'can_manage_handovers' => false, // asset handover is now a simple HR document upload
                    'can_approve_readiness' => RecruitmentPermissionResolver::can($permissions, 'onboarding.readiness.approve'),
                    'can_convert' => RecruitmentPermissionResolver::can($permissions, 'onboarding.convert'),
                    'can_waive' => RecruitmentPermissionResolver::can($permissions, 'onboarding.waive'),
                ),
            );
        }, 'Onboarding loaded.');
    }

public function onboardingTasks($onboardingId = 0)
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($onboardingId) {
            return array('rows' => $this->onboardingModel->getOnboardingTasks(
                $this->getHrmsBrandId(),
                (int) $onboardingId,
                $this->getHrmsUserId()
            ));
        }, 'Onboarding tasks loaded.');
    }

public function onboardingDocuments($onboardingId = 0)
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($onboardingId) {
            $brandId = $this->getHrmsBrandId();
            $onboardingId = (int) $onboardingId;
            $record = $this->onboardingModel->getOnboardingRecordById($brandId, $onboardingId);
            if (empty($record)) {
                throw new \InvalidArgumentException('Onboarding record not found.');
            }

            $this->docsModel()->ensureChecklistRows(
                $brandId,
                $onboardingId,
                (int) ($record['candidate_id'] ?? 0),
                $record
            );

            $docs = $this->docsModel();
            $vaultAvailable = $docs->isVaultAvailable();
            $uploadDriver = $docs->isSecureLocalAvailable()
                ? 'secure_local'
                : ($vaultAvailable ? 'dms' : '');

            return array(
                'rows' => $docs->getChecklistWithDocuments($brandId, $onboardingId),
                'onboarding_id' => $onboardingId,
                'vault_available' => $vaultAvailable,
                'upload_driver' => $uploadDriver,
            );
        }, 'Onboarding documents loaded.');
    }

public function uploadOnboardingLocalDocument()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $onboardingId = $this->payloadId($payload, array('onboarding_id'));
            $checklistId = $this->payloadId($payload, array('checklist_id'));
            if (empty($this->onboardingModel->getOnboardingRecordById($this->getHrmsBrandId(), $onboardingId))) {
                throw new \InvalidArgumentException('Onboarding record was not found.');
            }
            $storage = new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $stored = $storage->storeOnboardingFile(
                $this->request->getFile('file'),
                $this->getHrmsBrandId(),
                $onboardingId,
                $checklistId
            );
            if (empty($stored['success'])) {
                throw new \InvalidArgumentException((string) ($stored['message'] ?? 'Unable to store the onboarding document.'));
            }
            try {
                $row = $this->docsModel()->attachLocalDocument(
                    $this->getHrmsBrandId(),
                    $onboardingId,
                    $checklistId,
                    $this->getHrmsUserId(),
                    $stored
                );
            } catch (\Throwable $e) {
                $storage->deleteOnboardingFile((string) ($stored['storage_path'] ?? ''));
                throw $e;
            }
            return array('row' => $row, 'storage_driver' => 'secure_local');
        }, 'Onboarding document uploaded.');
    }

public function previewOnboardingLocalDocument($checklistId = 0)
    {
        return $this->streamOnboardingLocalDocument((int) $checklistId, 'inline');
    }

public function downloadOnboardingLocalDocument($checklistId = 0)
    {
        return $this->streamOnboardingLocalDocument((int) $checklistId, 'attachment');
    }

public function verifyOnboardingLocalDocument($checklistId = 0)
    {
        $guard = $this->guardIntent('onboarding.documents.verify');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($checklistId) {
            $payload = $this->inputData();
            return array('row' => $this->docsModel()->reviewLocalDocument(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id')),
                (int) $checklistId,
                $this->getHrmsUserId(),
                'verified'
            ));
        }, 'Onboarding document verified.');
    }

public function rejectOnboardingLocalDocument($checklistId = 0)
    {
        $guard = $this->guardIntent('onboarding.documents.verify');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($checklistId) {
            $payload = $this->inputData();
            return array('row' => $this->docsModel()->reviewLocalDocument(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id')),
                (int) $checklistId,
                $this->getHrmsUserId(),
                'rejected',
                trim((string) ($payload['rejected_reason'] ?? $payload['reason'] ?? ''))
            ));
        }, 'Onboarding document rejected.');
    }

public function previewOnboardingPreOfferDocument($documentId = 0)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) { return $login; }
        if (!RecruitmentPermissionResolver::can($this->getHrmsPermissions(), 'onboarding.view')) {
            return $this->hrmsJsonError('You do not have permission to access onboarding documents.', 403);
        }
        try {
            $file = (new \App\Services\HRMS\Recruitment\PreOfferWorkflowService())
                ->candidateDocumentFile($this->getHrmsBrandId(), (int) $documentId);
            $applicationId = (int) ($file['row']['application_id'] ?? 0);
            if (empty($this->onboardingModel->getOnboardingByApplicationId($this->getHrmsBrandId(), $applicationId))) {
                return $this->hrmsJsonError('Candidate document was not found for onboarding.', 404);
            }
            $absolute = (string) ($file['absolute_path'] ?? '');
            if ($absolute === '' || !is_file($absolute)) {
                return $this->hrmsJsonError('Candidate document file was not found.', 404);
            }
            $binary = @file_get_contents($absolute);
            if ($binary === false) {
                return $this->hrmsJsonError('Candidate document file was not found.', 404);
            }
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) ($file['name'] ?? ('candidate-document-' . (int) $documentId)));
            $mime = (string) ($file['mime'] ?? 'application/octet-stream');
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', $mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . $name . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($binary);
        } catch (\Throwable $e) {
            log_message('error', 'Onboarding pre-offer document stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Candidate document was not found.', 404);
        }
    }

public function onboardingPreOfferDocuments($onboardingId = 0)
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($onboardingId) {
            return $this->onboardingModel->getPreOfferVerificationForOnboarding(
                $this->getHrmsBrandId(),
                (int) $onboardingId
            );
        }, 'Verified pre-offer documents loaded.');
    }

public function onboardingSimpleUploads($onboardingId = 0)
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($onboardingId) {
            return array('rows' => $this->onboardingModel->getSimpleOnboardingUploads(
                $this->getHrmsBrandId(),
                (int) $onboardingId
            ));
        }, 'Onboarding uploads loaded.');
    }

public function uploadSimpleOnboardingDocument()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $onboardingId = (int) ($this->request->getPost('onboarding_id') ?? 0);
            if ($onboardingId <= 0) {
                throw new \InvalidArgumentException('Onboarding record is required.');
            }
            if (empty($this->onboardingModel->getOnboardingRecordById($this->getHrmsBrandId(), $onboardingId))) {
                throw new \InvalidArgumentException('Onboarding record was not found.');
            }
            $payload = array(
                'category' => (string) ($this->request->getPost('category') ?? 'joining_document'),
                'document_label' => (string) ($this->request->getPost('document_label') ?? ''),
                'note' => (string) ($this->request->getPost('note') ?? ''),
            );
            $storage = new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $stored = $storage->storeSimpleOnboardingUpload(
                $this->request->getFile('file'),
                $this->getHrmsBrandId(),
                $onboardingId,
                $payload['category']
            );
            if (empty($stored['success'])) {
                throw new \InvalidArgumentException((string) ($stored['message'] ?? 'Unable to store the onboarding document.'));
            }
            try {
                $row = $this->onboardingModel->saveSimpleOnboardingUpload(
                    $this->getHrmsBrandId(),
                    $onboardingId,
                    $this->getHrmsUserId(),
                    $payload,
                    $stored
                );
            } catch (\Throwable $e) {
                $storage->deleteOnboardingFile((string) ($stored['storage_path'] ?? ''));
                throw $e;
            }
            return array('row' => $row);
        }, 'Onboarding document uploaded.');
    }

public function previewSimpleOnboardingDocument($uploadId = 0)
    {
        return $this->streamSimpleOnboardingDocument((int) $uploadId, 'inline');
    }

public function downloadSimpleOnboardingDocument($uploadId = 0)
    {
        return $this->streamSimpleOnboardingDocument((int) $uploadId, 'attachment');
    }

public function deleteSimpleOnboardingDocument()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            $uploadId = $this->payloadId($payload, array('upload_id','id'));
            $row = $this->onboardingModel->deleteSimpleOnboardingUpload($this->getHrmsBrandId(), $uploadId);
            $storage = new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $storage->deleteOnboardingFile((string) ($row['storage_path'] ?? ''));
            return array('deleted' => true);
        }, 'Onboarding document deleted.');
    }

private function streamSimpleOnboardingDocument(int $uploadId, string $disposition)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) { return $login; }
        $permissions = $this->getHrmsPermissions();
        if (!RecruitmentPermissionResolver::can($permissions, 'onboarding.view')) {
            return $this->hrmsJsonError('You do not have permission to access onboarding documents.', 403);
        }
        try {
            $row = $this->onboardingModel->getSimpleOnboardingUploadById($this->getHrmsBrandId(), $uploadId);
            if (empty($row)) {
                return $this->hrmsJsonError('Onboarding document was not found.', 404);
            }
            $storage = new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $absolute = $storage->resolveOnboardingFile((string) ($row['storage_path'] ?? ''));
            if ($absolute === '' || !is_file($absolute)) {
                return $this->hrmsJsonError('Onboarding document file was not found.', 404);
            }
            $actualHash = @hash_file('sha256', $absolute);
            $expectedHash = strtolower(trim((string) ($row['sha256'] ?? '')));
            if ($actualHash === false || $expectedHash === '' || !hash_equals($expectedHash, strtolower($actualHash))) {
                return $this->hrmsJsonError('Onboarding document integrity verification failed.', 409);
            }
            $binary = @file_get_contents($absolute);
            if ($binary === false) {
                return $this->hrmsJsonError('Onboarding document file was not found.', 404);
            }
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename((string) ($row['original_name'] ?? ('document-' . $uploadId))));
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', (string) ($row['mime_type'] ?? 'application/octet-stream'))
                ->setHeader('Content-Disposition', $disposition . '; filename="' . $name . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($binary);
        } catch (\Throwable $e) {
            log_message('error', 'Simple onboarding document stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Onboarding document file was not found.', 404);
        }
    }

public function onboardingAssets($onboardingId = 0)
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($onboardingId) {
            return array(
                'rows' => $this->onboardingModel->getOnboardingAssetHandovers(
                    $this->getHrmsBrandId(),
                    (int) $onboardingId
                ),
            );
        }, 'Onboarding asset handovers loaded.');
    }

public function saveOnboardingAsset()
    {
        $guard = $this->guardIntent('onboarding.handovers.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->onboardingModel->saveOnboardingAssetHandover(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('row' => $row);
        }, 'Asset / access handover saved.');
    }

public function updateOnboardingAssetStatus()
    {
        $payload = $this->inputData();
        $status = strtolower(trim((string) ($payload['issue_status'] ?? '')));
        $guard = $this->guardIntent((!empty($payload['defer']) || $status === 'not_applicable') ? 'onboarding.waive' : 'onboarding.handovers.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($payload) {
            $row = $this->onboardingModel->updateOnboardingAssetHandoverStatus(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Asset / access handover status updated.');
    }

public function deleteOnboardingAsset()
    {
        $guard = $this->guardIntent('onboarding.handovers.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->onboardingModel->deleteOnboardingAssetHandover(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('handover_id', 'asset_handover_id', 'id'))
            );
            return array('deleted' => true);
        }, 'Asset / access handover deleted.');
    }

public function onboardingAcknowledgements($onboardingId = 0)
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($onboardingId) {
            return $this->onboardingModel->getOnboardingAcknowledgementBundle(
                $this->getHrmsBrandId(),
                (int) $onboardingId
            );
        }, 'Onboarding acknowledgements loaded.');
    }

public function saveOnboardingAcknowledgement()
    {
        return $this->retiredRecruitmentMutation(
            'Onboarding acknowledgement letter generation is retired. Upload Joining / Asset handover documents in Onboarding instead. Historical acknowledgement rows remain untouched.'
        );
    }

public function updateOnboardingAcknowledgementStatus()
    {
        return $this->retiredRecruitmentMutation(
            'Onboarding acknowledgement status changes are retired. Historical acknowledgement rows remain untouched.'
        );
    }

public function deleteOnboardingAcknowledgement()
    {
        return $this->retiredRecruitmentMutation(
            'Onboarding acknowledgement deletion is retired. Historical acknowledgement rows remain untouched.'
        );
    }

public function createCandidateAcknowledgementLink()
    {
        return $this->retiredRecruitmentMutation(
            'Candidate acknowledgement links are retired. Use secure Offer / Pre-Offer document flows instead.'
        );
    }

public function uploadSignedOnboardingAcknowledgement()
    {
        return $this->retiredRecruitmentMutation(
            'Signed acknowledgement upload is retired. Upload Joining / Asset handover documents in Onboarding instead. Historical signed files remain readable where present.'
        );
    }

public function downloadSignedOnboardingAcknowledgement($ackId = 0)
    {
        $guard = $this->guardIntent('onboarding.acknowledgements.manage');
        if ($guard) { return $guard; }
        try {
            $row = $this->onboardingModel->getSignedOnboardingAcknowledgementFile(
                $this->getHrmsBrandId(),
                (int) $ackId
            );
            $storage = new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $absolute = $storage->resolveSignedAcknowledgement((string) ($row['signed_file_path'] ?? ''));
            if ($absolute === '') {
                return $this->hrmsJsonError('Signed acknowledgement file was not found.', 404);
            }
            $expectedHash = strtolower(trim((string) ($row['signed_file_sha256'] ?? '')));
            $actualHash = @hash_file('sha256', $absolute);
            if ($expectedHash === '' || $actualHash === false || !hash_equals($expectedHash, strtolower($actualHash))) {
                log_message('error', 'Signed onboarding acknowledgement integrity check failed for #' . (int) $ackId);
                return $this->hrmsJsonError('Signed acknowledgement integrity verification failed.', 409);
            }
            $binary = @file_get_contents($absolute);
            if ($binary === false) {
                return $this->hrmsJsonError('Signed acknowledgement file was not found.', 404);
            }
            $fallback = 'signed-acknowledgement-' . (int) $ackId;
            $name = preg_replace(
                '/[^A-Za-z0-9._-]+/',
                '_',
                basename((string) ($row['signed_file_original_name'] ?? $fallback))
            );
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', (string) ($row['signed_file_mime_type'] ?? 'application/octet-stream'))
                ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($binary);
        } catch (\Throwable $e) {
            log_message('error', 'Signed onboarding acknowledgement stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Signed acknowledgement file was not found.', 404);
        }
    }


public function onboardingFactorDocumentTypes()
    {
        $guard = $this->guardIntent('onboarding.documents.verify');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array(
                'document_types' => $this->employeeModel->getFactorDocumentTypes(),
            );
        }, 'eFactor personal document types loaded.');
    }

public function onboardingFactorDocuments($factorUserId = 0)
    {
        $guard = $this->guardIntent('onboarding.documents.verify');
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($factorUserId) {
            $factorUserId = (int) $factorUserId;
            if ($factorUserId <= 0) {
                throw new \InvalidArgumentException('Verify eFactor registration before loading personal documents.');
            }
            $onboardingId = (int) ($this->request->getGet('onboarding_id') ?? 0);
            $record = $this->onboardingModel->getOnboardingRecordById($this->getHrmsBrandId(), $onboardingId);
            if (empty($record) || (int) ($record['main_user_id'] ?? 0) !== $factorUserId) {
                throw new \InvalidArgumentException('The verified eFactor identity is not linked to this onboarding case.');
            }

            return array(
                'factor_user_id' => $factorUserId,
                'documents' => $this->employeeModel->getFactorUserDocuments($factorUserId),
            );
        }, 'eFactor personal documents loaded.');
    }

public function saveOnboardingFactorDocument($factorUserId = 0)
    {
        $guard = $this->guardIntent('onboarding.documents.verify');
        if ($guard) { return $guard; }

        try {
            $data = $this->inputData();
            $brandId = $this->getHrmsBrandId();
            $onboardingId = $this->payloadId($data, array('onboarding_id', 'id'));
            if ($onboardingId <= 0) {
                return $this->hrmsJsonError('Onboarding record is required before saving personal documents.', 422);
            }

            $record = $this->onboardingModel->getOnboardingRecordById($brandId, $onboardingId);
            if (empty($record)) {
                return $this->hrmsJsonError('Onboarding record not found.', 404);
            }

            $verifiedFactorUserId = (int) ($record['main_user_id'] ?? 0);
            if ($verifiedFactorUserId <= 0) {
                return $this->hrmsJsonError('Verify eFactor registration before saving personal documents.', 422);
            }

            $factorUserId = (int) $factorUserId;
            if ($factorUserId <= 0) {
                $factorUserId = (int) ($data['factor_user_id'] ?? $verifiedFactorUserId);
            }

            if ($factorUserId !== $verifiedFactorUserId) {
                return $this->hrmsJsonError('The selected eFactor user does not match this onboarding record.', 422);
            }

            $documentType = trim((string) ($data['document_type_code'] ?? ''));
            if ($documentType === '') {
                return $this->hrmsJsonError('Document type is required.', 422);
            }

            $files = $this->request->getFiles();
            $documentFiles = array();
            if (isset($files['document_files']) && is_array($files['document_files'])) {
                $documentFiles = $files['document_files'];
            }
            $singleFile = $this->request->getFile('document_file');
            if (is_object($singleFile)) {
                $documentFiles['single'] = $singleFile;
            }

            $data['factor_user_id'] = $factorUserId;
            $data['source_module'] = 'hrms';
            $data['source_reference_type'] = 'recruitment_onboarding';
            $data['source_reference_id'] = (string) $onboardingId;
            $data['onboarding_id'] = $onboardingId;
            $data['candidate_id'] = (int) ($record['candidate_id'] ?? 0);
            $data['brand_id'] = $this->getHrmsBrandId();

            $result = $this->employeeModel->saveFactorUserDocument(
                $factorUserId,
                $data,
                $documentFiles,
                $this->getHrmsUserId()
            );

            if (empty($result['success'])) {
                log_message('error', 'Recruitment onboarding factor document save rejected: ' . (string) ($result['message'] ?? 'unknown error'));
                return $this->hrmsJsonError('The personal document could not be saved. Check the file and document details.', 422);
            }

            return $this->hrmsJsonSuccess($result, 'eFactor personal document saved.');
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment onboarding factor document save failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to save the eFactor personal document.', 500);
        }
    }

public function onboardingDocumentRequirements()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array(
                'rows' => $this->docsModel()->listRequirements($this->getHrmsBrandId(), $this->request->getGet()),
            );
        }, 'Onboarding document requirements loaded.');
    }

public function saveOnboardingDocumentRequirement()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $id = $this->docsModel()->saveRequirement($this->getHrmsBrandId(), $this->inputData());
            return array('id' => $id);
        }, 'Onboarding document requirement saved.');
    }

public function deleteOnboardingDocumentRequirement()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->docsModel()->deleteRequirement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('id', 'requirement_id'))
            );
            return array('deleted' => true);
        }, 'Onboarding document requirement deleted.');
    }

public function onboardingTaskRequirements()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            return array(
                'rows' => $this->onboardingTaskChecklistModel()->listRequirements($this->getHrmsBrandId(), $this->request->getGet()),
            );
        }, 'Onboarding task requirements loaded.');
    }

public function saveOnboardingTaskRequirement()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $id = $this->onboardingTaskChecklistModel()->saveRequirement($this->getHrmsBrandId(), $this->inputData());
            return array('id' => $id);
        }, 'Onboarding task requirement saved.');
    }

public function deleteOnboardingTaskRequirement()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->onboardingTaskChecklistModel()->deleteRequirement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('id', 'requirement_id'))
            );
            return array('deleted' => true);
        }, 'Onboarding task requirement deleted.');
    }

public function updateOnboardingTask()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->onboardingModel->updateOnboardingTask(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('task_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Onboarding task updated.');
    }

public function markOnboardingReady()
    {
        $guard = $this->guardIntent('onboarding.readiness.approve');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $result = (new RecruitmentOnboardingWorkflowService())->approveReadiness(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId()
            );

            return array('row' => $result['record'], 'readiness' => $result);
        }, 'Onboarding marked ready.');
    }

public function cancelOnboarding()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $row = $this->onboardingModel->cancelOnboarding(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId()
            );

            return array('row' => $row);
        }, 'Onboarding cancelled.');
    }

public function verifyOnboardingEfactor()
    {
        $guard = $this->guardIntent('onboarding.identity.verify');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $result = (new RecruitmentOnboardingWorkflowService())->verifyIdentity(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );
            return $result;
        }, 'eFactor registration verified.');
    }

public function convertOnboardingToEmployee()
    {
        $guard = $this->guardIntent('onboarding.convert');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            return (new RecruitmentOnboardingWorkflowService())->convertToEmployee(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId()
            );
        }, 'Employee created from onboarding.');
    }

public function onboardingReadiness($onboardingId = 0)
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($onboardingId) {
            return (new RecruitmentOnboardingWorkflowService())->evaluateReadiness($this->getHrmsBrandId(), (int) $onboardingId);
        }, 'Onboarding readiness evaluated.');
    }

public function onboardingPlacementOptions($onboardingId = 0)
    {
        $guard = $this->guardIntent('onboarding.view');
        if ($guard) { return $guard; }
        return $this->safeJson(function () use ($onboardingId) {
            return (new RecruitmentOnboardingWorkflowService())->placementOptions(
                $this->getHrmsBrandId(),
                (int) $onboardingId
            );
        }, 'Employee Master placement options loaded.');
    }

public function updateOnboardingPlacement()
    {
        $guard = $this->guardIntent('onboarding.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            return (new RecruitmentOnboardingWorkflowService())->updatePlacement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('onboarding_id', 'id')),
                $this->getHrmsUserId(),
                $payload
            );
        }, 'Employee Master placement saved.');
    }

private function streamOnboardingLocalDocument(int $checklistId, string $disposition)
    {
        $login = $this->requireHrmsLogin();
        if ($login !== true) { return $login; }
        if (!RecruitmentPermissionResolver::can($this->getHrmsPermissions(), 'onboarding.view')) {
            return $this->hrmsJsonError('You do not have permission to access onboarding documents.', 403);
        }
        $onboardingId = (int) ($this->request->getGet('onboarding_id') ?? 0);
        try {
            $row = $this->docsModel()->localDocument($this->getHrmsBrandId(), $onboardingId, $checklistId);
            if (empty($row)) {
                return $this->hrmsJsonError('Onboarding document was not found.', 404);
            }
            $storage = new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $absolute = $storage->resolveOnboardingFile((string) ($row['storage_path'] ?? ''));
            if ($absolute === '') {
                return $this->hrmsJsonError('Onboarding document was not found.', 404);
            }
            $binary = @file_get_contents($absolute);
            if ($binary === false) {
                return $this->hrmsJsonError('Onboarding document was not found.', 404);
            }
            $name = preg_replace('/[^A-Za-z0-9._-]+/', '_', basename((string) ($row['original_name'] ?? 'onboarding-document')));
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', (string) ($row['mime_type'] ?? 'application/octet-stream'))
                ->setHeader('Content-Disposition', ($disposition === 'attachment' ? 'attachment' : 'inline') . '; filename="' . $name . '"')
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setHeader('Cache-Control', 'private, no-store')
                ->setBody($binary);
        } catch (\Throwable $e) {
            log_message('error', 'Secure onboarding document stream failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Onboarding document was not found.', 404);
        }
    }
}
