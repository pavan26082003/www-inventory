<?php

namespace App\Models\HRMS;

use App\Services\HRMS\FactorAssetContext;
use App\Services\HRMS\FactorAssetHttpClient;

/** HRMS access to Factor bank and documents through Factor services. PHP 7.4.33. */
trait HRMSFactorAssetApi
{
    public function getFactorDocumentTypes(): array
    {
        $client = new FactorAssetHttpClient();
        $result = $client->documentTypes(FactorAssetContext::actorUserId(), FactorAssetContext::brandId());
        $types = $result['data']['types'] ?? array();
        if (!empty($result['success']) && is_array($types) && $types) {
            return $types;
        }
        return array(
            array('id' => 0, 'document_type_code' => 'aadhaar', 'document_type_name' => 'Aadhaar Card', 'document_category' => 'identity'),
            array('id' => 0, 'document_type_code' => 'pan', 'document_type_name' => 'PAN Card', 'document_category' => 'identity'),
            array('id' => 0, 'document_type_code' => 'cancelled_cheque', 'document_type_name' => 'Cancelled Cheque', 'document_category' => 'bank'),
            array('id' => 0, 'document_type_code' => 'experience_letter', 'document_type_name' => 'Experience Letter', 'document_category' => 'employment'),
            array('id' => 0, 'document_type_code' => 'custom', 'document_type_name' => 'Custom Document', 'document_category' => 'custom'),
        );
    }

    public function getFactorUserDocuments(int $factorUserId): array
    {
        if ($factorUserId <= 0) {
            return array();
        }
        $result = (new FactorAssetHttpClient())->documentList($factorUserId, FactorAssetContext::actorUserId(), FactorAssetContext::brandId());
        $rows = $result['data']['documents'] ?? array();
        return (!empty($result['success']) && is_array($rows)) ? $rows : array();
    }

    public function getFactorUserDocumentFile(int $factorUserId, int $documentId, int $fileId): array
    {
        if ($factorUserId <= 0 || $documentId <= 0 || $fileId <= 0) {
            return array();
        }
        $result = (new FactorAssetHttpClient())->documentFile($factorUserId, FactorAssetContext::actorUserId(), FactorAssetContext::brandId(), $documentId, $fileId);
        $file = $result['data']['file'] ?? array();
        return (!empty($result['success']) && is_array($file)) ? $file : array();
    }

    public function saveFactorUserDocument(int $factorUserId, array $data, $uploadedFiles = null, int $actorUserId = 0): array
    {
        unset($actorUserId);
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid eFactor user ID.');
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($data['brand_id'] ?? FactorAssetContext::brandId());
        if ($brandId === '') {
            return array('success' => false, 'message' => 'Company context is required before saving a document.');
        }
        $data['brand_id'] = $brandId;
        $data['visibility_scope'] = (($data['visibility_scope'] ?? 'company') === 'personal') ? 'personal' : 'company';

        $typeCode = strtolower(preg_replace('/[^a-z0-9_]/', '', (string) ($data['document_type_code'] ?? '')));
        if ($typeCode === '') {
            return array('success' => false, 'message' => 'Document type is required.');
        }
        $data['document_type_code'] = $typeCode;
        if (trim((string) ($data['document_type_name'] ?? '')) === '' || trim((string) ($data['document_category'] ?? '')) === '') {
            foreach ($this->getFactorDocumentTypes() as $type) {
                if (strtolower((string) ($type['document_type_code'] ?? '')) !== $typeCode) {
                    continue;
                }
                if (trim((string) ($data['document_type_name'] ?? '')) === '') {
                    $data['document_type_name'] = (string) ($type['document_type_name'] ?? $typeCode);
                }
                if (trim((string) ($data['document_category'] ?? '')) === '') {
                    $data['document_category'] = (string) ($type['document_category'] ?? 'employment');
                }
                break;
            }
        }
        if (trim((string) ($data['document_type_name'] ?? '')) === '') {
            $data['document_type_name'] = $typeCode;
        }
        if (trim((string) ($data['document_category'] ?? '')) === '') {
            $data['document_category'] = 'employment';
        }

        $isNew = (int) ($data['document_id'] ?? ($data['id'] ?? 0)) <= 0;
        $validUploads = array();
        if (is_array($uploadedFiles)) {
            foreach ($uploadedFiles as $label => $file) {
                if (!is_object($file) || !method_exists($file, 'isValid') || !$file->isValid()) {
                    continue;
                }
                $temp = method_exists($file, 'getTempName') ? (string) $file->getTempName() : '';
                $binary = ($temp !== '' && is_file($temp)) ? (string) file_get_contents($temp) : '';
                if ($binary === '') {
                    return array('success' => false, 'message' => 'The selected document file could not be read.');
                }
                $extension = strtolower((string) (method_exists($file, 'getClientExtension') ? $file->getClientExtension() : ''));
                if ($extension === '' && method_exists($file, 'getClientName')) {
                    $name = strtolower((string) $file->getClientName());
                    if (preg_match('/\.(pdf|jpe?g|png|webp)(?:\.php)?$/i', $name, $m)) {
                        $extension = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
                    }
                }
                $validUploads[] = array(
                    'label' => (string) $label,
                    'binary' => $binary,
                    'extension' => $extension,
                    'original_name' => method_exists($file, 'getClientName') ? (string) $file->getClientName() : ('document.' . $extension),
                );
            }
        }
        if ($isNew && !$validUploads) {
            return array('success' => false, 'message' => 'Choose a PDF or image file before uploading.');
        }

        $client = new FactorAssetHttpClient();
        $saved = $client->documentSave($factorUserId, FactorAssetContext::actorUserId(), $brandId, $data);
        if (empty($saved['success'])) {
            return array('success' => false, 'message' => (string) ($saved['message'] ?? 'Unable to save document.'));
        }
        $documentId = (int) ($saved['data']['document_id'] ?? 0);
        $files = array();
        foreach ($validUploads as $uploadItem) {
            $upload = $client->documentUpload(
                $factorUserId,
                FactorAssetContext::actorUserId(),
                $brandId,
                $documentId,
                $uploadItem['binary'],
                $uploadItem['extension'],
                $uploadItem['original_name'],
                $uploadItem['label']
            );
            if (empty($upload['success'])) {
                if ($isNew && $documentId > 0) {
                    $client->documentDiscard($factorUserId, FactorAssetContext::actorUserId(), $brandId, $documentId);
                }
                return array('success' => false, 'message' => (string) ($upload['message'] ?? 'Unable to store the document file.'));
            }
            foreach ((array) ($upload['data']['files'] ?? array()) as $stored) {
                $files[] = $stored;
            }
        }
        if (!empty($data['verification_status']) && in_array((string) $data['verification_status'], array('verified', 'rejected'), true)) {
            $client->documentVerify($factorUserId, FactorAssetContext::actorUserId(), $brandId, $documentId, (string) $data['verification_status'], (string) ($data['rejection_reason'] ?? ''));
        }
        return array(
            'success' => true,
            'factor_user_id' => $factorUserId,
            'document_id' => $documentId,
            'files' => $files,
            'documents' => $saved['data']['documents'] ?? $this->getFactorUserDocuments($factorUserId),
        );
    }

    public function archiveFactorUserDocument(int $factorUserId, int $documentId): array
    {
        if ($factorUserId <= 0 || $documentId <= 0) {
            return array('success' => false, 'message' => 'Invalid document archive request.');
        }
        $brandId = FactorAssetContext::brandId();
        $result = (new FactorAssetHttpClient())->documentArchive(
            $factorUserId,
            FactorAssetContext::actorUserId(),
            $brandId,
            $documentId
        );
        if (empty($result['success'])) {
            return array('success' => false, 'message' => (string) ($result['message'] ?? 'Unable to archive document.'));
        }
        return array(
            'success' => true,
            'factor_user_id' => $factorUserId,
            'document_id' => $documentId,
            'documents' => $result['data']['documents'] ?? $this->getFactorUserDocuments($factorUserId),
        );
    }

    public function getFactorUserBankAccounts(int $factorUserId): array
    {
        if ($factorUserId <= 0) {
            return array();
        }
        $result = (new FactorAssetHttpClient())->bankList($factorUserId, FactorAssetContext::actorUserId(), FactorAssetContext::brandId());
        $rows = $result['data']['accounts'] ?? array();
        return (!empty($result['success']) && is_array($rows)) ? $rows : array();
    }

    public function saveFactorUserBankAccount(int $factorUserId, array $data, int $actorUserId = 0): array
    {
        unset($actorUserId);
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Invalid eFactor user ID.');
        }
        $brandId = \App\Services\HRMS\FactorOrganizationKey::id($data['brand_id'] ?? FactorAssetContext::brandId());
        $data['brand_id'] = $brandId;
        $client = new FactorAssetHttpClient();
        $saved = $client->bankSave($factorUserId, FactorAssetContext::actorUserId(), $brandId, $data);
        if (empty($saved['success'])) {
            return array('success' => false, 'message' => (string) ($saved['message'] ?? 'Unable to save bank account.'));
        }
        $accountId = (int) ($saved['data']['bank_account_id'] ?? 0);
        $status = strtolower(trim((string) ($data['verification_status'] ?? '')));
        if ($accountId > 0 && in_array($status, array('verified', 'rejected'), true)) {
            $verified = $client->bankVerify($factorUserId, FactorAssetContext::actorUserId(), $brandId, $accountId, $status, (string) ($data['rejection_reason'] ?? ''));
            if (empty($verified['success'])) {
                return array('success' => false, 'message' => (string) ($verified['message'] ?? 'Bank account was saved but verification was not updated.'), 'bank_account_id' => $accountId);
            }
        }
        return array(
            'success' => true,
            'factor_user_id' => $factorUserId,
            'bank_account_id' => $accountId,
            'bank_accounts' => $saved['data']['accounts'] ?? $this->getFactorUserBankAccounts($factorUserId),
        );
    }

    public function deleteFactorUserBankAccount(int $factorUserId, int $bankAccountId, int $actorUserId = 0): array
    {
        unset($actorUserId);
        if ($factorUserId <= 0 || $bankAccountId <= 0) {
            return array('success' => false, 'message' => 'Invalid bank account request.');
        }
        $brandId = FactorAssetContext::brandId();
        $result = (new FactorAssetHttpClient())->bankArchive($factorUserId, FactorAssetContext::actorUserId(), $brandId, $bankAccountId);
        if (empty($result['success'])) {
            return array('success' => false, 'message' => (string) ($result['message'] ?? 'Unable to delete bank account.'));
        }
        return array(
            'success' => true,
            'factor_user_id' => $factorUserId,
            'bank_account_id' => $bankAccountId,
            'bank_accounts' => $result['data']['accounts'] ?? array(),
        );
    }

    /**
     * @return array{success:bool,available?:bool,identifiers?:array,message?:string}
     */
    public function getFactorStatutoryIdentifiers(int $factorUserId, $reveal = false): array
    {
        if ($factorUserId <= 0) {
            return array('success' => false, 'available' => false, 'message' => 'Factor identity is not linked.');
        }
        $result = (new FactorAssetHttpClient())->statutoryGet(
            $factorUserId,
            FactorAssetContext::actorUserId(),
            FactorAssetContext::brandId(),
            (bool) $reveal
        );
        if (empty($result['success'])) {
            return array(
                'success' => false,
                'available' => false,
                'message' => (string) ($result['message'] ?? 'Factor statutory API unavailable.'),
                'http_status' => (int) ($result['http_status'] ?? 0),
            );
        }
        return array(
            'success' => true,
            'available' => true,
            'identifiers' => is_array($result['data']['identifiers'] ?? null) ? $result['data']['identifiers'] : array(),
            'configured' => !empty($result['data']['configured']),
        );
    }

    /**
     * @return array{success:bool,identifiers?:array,message?:string}
     */
    public function saveFactorStatutoryIdentifiers(int $factorUserId, array $data): array
    {
        if ($factorUserId <= 0) {
            return array('success' => false, 'message' => 'Factor identity is not linked.');
        }
        $brandId = FactorOrganizationKey::id($data['brand_id'] ?? FactorAssetContext::brandId());
        $result = (new FactorAssetHttpClient())->statutorySave(
            $factorUserId,
            FactorAssetContext::actorUserId(),
            $brandId,
            $data
        );
        if (empty($result['success'])) {
            return array('success' => false, 'message' => (string) ($result['message'] ?? 'Unable to save Factor statutory identifiers.'));
        }
        return array(
            'success' => true,
            'identifiers' => is_array($result['data']['identifiers'] ?? null) ? $result['data']['identifiers'] : array(),
        );
    }
}
