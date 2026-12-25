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
                    'can_manage_acknowledgements' => RecruitmentPermissionResolver::can($permissions, 'onboarding.acknowledgements.manage'),
                    'can_manage_handovers' => RecruitmentPermissionResolver::can($permissions, 'onboarding.handovers.manage'),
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
        $guard = $this->guardIntent('onboarding.acknowledgements.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $row = $this->onboardingModel->saveOnboardingAcknowledgement(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->inputData()
            );

            return array('row' => $row);
        }, 'Acknowledgement generated.');
    }

public function updateOnboardingAcknowledgementStatus()
    {
        $payload = $this->inputData();
        $status = strtolower(trim((string) ($payload['status'] ?? '')));
        $guard = $this->guardIntent(in_array($status, array('waived','not_applicable'), true) ? 'onboarding.waive' : 'onboarding.acknowledgements.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () use ($payload) {
            $row = $this->onboardingModel->updateOnboardingAcknowledgementStatus(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $payload
            );

            return array('row' => $row);
        }, 'Acknowledgement status updated.');
    }

public function deleteOnboardingAcknowledgement()
    {
        $guard = $this->guardIntent('onboarding.acknowledgements.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $payload = $this->inputData();
            $this->onboardingModel->deleteOnboardingAcknowledgement(
                $this->getHrmsBrandId(),
                $this->payloadId($payload, array('acknowledgement_id', 'ack_id', 'id'))
            );
            return array('deleted' => true);
        }, 'Acknowledgement deleted.');
    }

public function createCandidateAcknowledgementLink()
    {
        $guard = $this->guardIntent('onboarding.acknowledgements.manage');
        if ($guard) { return $guard; }
        return $this->safeJson(function () {
            $payload = $this->inputData();
            $result = $this->onboardingModel->issueCandidateAcknowledgementToken(
                $this->getHrmsBrandId(),
                $this->getHrmsUserId(),
                $this->payloadId($payload, array('onboarding_id')),
                $this->payloadId($payload, array('acknowledgement_id','ack_id','id'))
            );
            $result['public_url'] = site_url('hrms/public/recruitment/acknowledgement/' . $result['token']);
            try {
                $title='Onboarding acknowledgement';
                foreach($this->onboardingModel->getOnboardingAcknowledgements($this->getHrmsBrandId(),$this->payloadId($payload,array('onboarding_id'))) as $ack){if((int)($ack['id'] ?? 0)===(int)($result['acknowledgement_id'] ?? 0)){$title=(string)($ack['title'] ?? $title);break;}}
                $outbox=new RecruitmentCommunicationOutboxService();
                $summary=$outbox->enqueueEvent(
                    $this->getHrmsBrandId(),'acknowledgement_request','onboarding',$this->payloadId($payload,array('onboarding_id')),
                    'ack:'.(int)($result['acknowledgement_id'] ?? 0).'|'.(string)($result['expires_at'] ?? ''),
                    array('acknowledgement_name'=>$title,'acknowledgement_link'=>'<p><a href="'.htmlspecialchars($result['public_url'],ENT_QUOTES,'UTF-8').'">Review and acknowledge</a></p>'),
                    $this->getHrmsUserId()
                );
                $result['communication_summary']=$summary;
                $result['communication_delivery']=$outbox->processOutboxIds((array)($summary['process_now_ids'] ?? array()));
            } catch (\Throwable $communicationError) {
                log_message('error','Acknowledgement link communication queue failed: '.$communicationError->getMessage());
                $result['communication_summary']=array('queued'=>0,'error'=>'Link created; communication requires retry.');
            }
            unset($result['token']);
            return $result;
        }, 'Secure candidate acknowledgement link created.');
    }

public function uploadSignedOnboardingAcknowledgement()
    {
        $guard = $this->guardIntent('onboarding.acknowledgements.manage');
        if ($guard) { return $guard; }

        return $this->safeJson(function () {
            $onboardingId = (int) ($this->request->getPost('onboarding_id') ?? 0);
            $ackId = (int) ($this->request->getPost('acknowledgement_id') ?? 0);
            $signedByName = trim((string) ($this->request->getPost('signed_by_name') ?? ''));
            if ($onboardingId <= 0 || $ackId <= 0) {
                throw new \InvalidArgumentException('Onboarding and acknowledgement IDs are required.');
            }
            if ($signedByName === '') {
                throw new \InvalidArgumentException('Record the employee or candidate name shown on the signed document.');
            }
            $storage = new \App\Services\HRMS\Recruitment\RecruitmentDocumentStorage();
            $stored = $storage->storeSignedAcknowledgement(
                $this->request->getFile('signed_file'),
                $this->getHrmsBrandId(),
                $onboardingId,
                $ackId
            );
            if (empty($stored['success'])) {
                throw new \InvalidArgumentException((string) ($stored['message'] ?? 'Unable to store the signed acknowledgement.'));
            }
            try {
                $row = $this->onboardingModel->saveSignedOnboardingAcknowledgement(
                    $this->getHrmsBrandId(),
                    $this->getHrmsUserId(),
                    $onboardingId,
                    $ackId,
                    $stored,
                    $signedByName
                );
            } catch (\Throwable $e) {
                $storage->deleteSignedAcknowledgement((string) ($stored['storage_path'] ?? ''));
                throw $e;
            }
            $previous = trim((string) ($row['_previous_signed_file_path'] ?? ''));
            unset($row['_previous_signed_file_path']);
            if ($previous !== '' && $previous !== (string) ($stored['storage_path'] ?? '')) {
                $storage->deleteSignedAcknowledgement($previous);
            }
            return array('row' => $row);
        }, 'Signed acknowledgement uploaded.');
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
