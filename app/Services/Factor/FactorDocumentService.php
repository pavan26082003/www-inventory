<?php

namespace App\Services\Factor;

use App\Models\Factor\FactorDocumentModel;

/** Document metadata with actor scope. PHP 7.4.33 */
class FactorDocumentService
{
    /** @var FactorDocumentModel */
    protected $documents;
    /** @var FactorBankService */
    protected $auth;

    public function __construct(FactorDocumentModel $documents = null, FactorBankService $auth = null)
    {
        $this->documents = $documents ?: new FactorDocumentModel();
        $this->auth = $auth ?: new FactorBankService();
    }

    public function maskRow(array $row)
    {
        $last4 = (string) ($row['document_number_last4'] ?? '');
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'document_uuid' => (string) ($row['document_uuid'] ?? ''),
            'user_id' => (int) ($row['user_id'] ?? 0),
            'document_type_code' => (string) ($row['document_type_code'] ?? ''),
            'document_type_name' => (string) ($row['document_type_name'] ?? ''),
            'document_category' => (string) ($row['document_category'] ?? ''),
            'document_number_last4' => $last4,
            'document_number_masked' => $last4 !== '' ? ('XXXX' . $last4) : '',
            'verification_status' => (string) ($row['verification_status'] ?? ''),
            'status' => (string) ($row['status'] ?? ''),
            'brand_id' => (string) ($row['brand_id'] ?? ''),
            'visibility_scope' => (string) ($row['visibility_scope'] ?? 'personal'),
            'sensitive_masked' => 1,
            'retrieval' => array('allowed' => true, 'mode' => 'authorized_api'),
        );
    }

    public function listForUser($userId, $actorUserId, $brandId = '', $category = '')
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'documents.read');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $includePersonal = ((int) $actorUserId === (int) $userId) ? 1 : 0;
        $rows = $this->documents->listAuthorized((int) $userId, strtoupper(trim((string) $brandId)), $includePersonal);
        if ($category !== '') {
            $filtered = array();
            foreach ($rows as $row) {
                if (strtolower((string) ($row['document_category'] ?? '')) === $category) {
                    $filtered[] = $row;
                }
            }
            $rows = $filtered;
        }
        $out = array();
        foreach ($rows as $row) {
            $masked = $this->maskRow($row);
            $files = array();
            foreach ($this->documents->filesForDocument((int) $row['id']) as $file) {
                $files[] = array(
                    'id' => (int) ($file['id'] ?? 0),
                    'original_name' => (string) ($file['original_name'] ?? ''),
                    'mime_type' => (string) ($file['mime_type'] ?? ''),
                    'is_current' => (int) ($file['is_current'] ?? 0),
                    'version_no' => (int) ($file['version_no'] ?? 0),
                );
            }
            $masked['files'] = $files;
            $out[] = $masked;
        }
        return array('ok' => true, 'user_id' => (int) $userId, 'brand_id' => strtoupper(trim((string) $brandId)), 'documents' => $out, 'count' => count($out));
    }

    public function types($actorUserId, $brandId)
    {
        $auth = $this->auth->assertActor($actorUserId, $actorUserId, $brandId, 'documents.read');
        if (empty($auth['ok'])) {
            return $auth;
        }
        return array('ok' => true, 'types' => $this->documents->listTypes());
    }

    public function saveMetadata($userId, $actorUserId, $brandId, array $data)
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'documents.upload');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $scope = strtolower(trim((string) ($data['visibility_scope'] ?? 'company')));
        if (!in_array($scope, array('personal', 'company'), true)) {
            $scope = 'company';
        }
        $brand = strtoupper(trim((string) ($auth['brand_id'] ?? $brandId)));
        if ($scope === 'company' && !preg_match('/^BR[A-Z0-9]+$/', $brand)) {
            return array('ok' => false, 'denial_reason' => 'validation_failed', 'message' => 'A canonical brand id is required for a company document.');
        }
        $code = strtolower(preg_replace('/[^a-z0-9_]/', '', (string) ($data['document_type_code'] ?? '')));
        if ($code === '') {
            return array('ok' => false, 'message' => 'Document type is required.');
        }
        $number = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($data['document_number'] ?? '')));
        $numberEncrypted = null;
        $numberHash = null;
        $numberLast4 = null;
        if ($number !== '') {
            $numberEncrypted = FactorSensitiveCipher::encrypt($number);
            if ($numberEncrypted === null) {
                return array('ok' => false, 'message' => 'Document number could not be protected.');
            }
            $numberHash = hash('sha256', $number);
            $numberLast4 = substr($number, -4);
        }
        $now = date('Y-m-d H:i:s');
        $documentId = (int) ($data['document_id'] ?? ($data['id'] ?? 0));
        if ($documentId > 0) {
            $existing = $this->documents->findById($documentId);
            if (empty($existing) || (int) ($existing['user_id'] ?? 0) !== (int) $userId) {
                return array('ok' => false, 'message' => 'Document was not found.');
            }
            if (!$this->canReadRow($existing, $brand, (int) $actorUserId, (int) $userId)) {
                return array('ok' => false, 'message' => 'Document is outside this company scope.');
            }
            $update = array(
                'document_type_name' => trim((string) ($data['document_type_name'] ?? $code)),
                'document_category' => trim((string) ($data['document_category'] ?? 'employment')) ?: 'employment',
                'document_number_last4' => $numberLast4 !== null ? $numberLast4 : ($existing['document_number_last4'] ?? null),
                'issue_date' => $this->dateOrNull($data['issue_date'] ?? null),
                'expiry_date' => $this->dateOrNull($data['expiry_date'] ?? null),
                'issue_country' => $this->textOrNull($data['issue_country'] ?? null, 100),
                'issue_state' => $this->textOrNull($data['issue_state'] ?? null, 120),
                'verification_status' => 'pending',
                'updated_by_user_id' => (int) $actorUserId,
                'updated_at' => $now,
            );
            if ($numberEncrypted !== null) {
                $update['document_number_encrypted'] = $numberEncrypted;
                $update['document_number_hash'] = $numberHash;
            }
            $this->documents->updateDocument($documentId, (int) $userId, $update);
        } else {
            $documentId = $this->documents->insertDocument(array(
                'document_uuid' => $this->uuid(),
                'user_id' => (int) $userId,
                'brand_id' => $scope === 'company' ? $brand : '',
                'visibility_scope' => $scope,
                'hrms_user_id' => (int) ($data['hrms_user_id'] ?? 0),
                'document_type_code' => $code,
                'document_type_name' => trim((string) ($data['document_type_name'] ?? $code)),
                'document_category' => trim((string) ($data['document_category'] ?? 'employment')) ?: 'employment',
                'document_number_encrypted' => $numberEncrypted,
                'document_number_hash' => $numberHash,
                'document_number_last4' => $numberLast4,
                'issue_date' => $this->dateOrNull($data['issue_date'] ?? null),
                'expiry_date' => $this->dateOrNull($data['expiry_date'] ?? null),
                'issue_country' => $this->textOrNull($data['issue_country'] ?? null, 100),
                'issue_state' => $this->textOrNull($data['issue_state'] ?? null, 120),
                'source_module' => trim((string) ($data['source_module'] ?? 'hrms')) ?: 'hrms',
                'source_reference_type' => trim((string) ($data['source_reference_type'] ?? '')) ?: null,
                'source_reference_id' => trim((string) ($data['source_reference_id'] ?? '')) ?: null,
                'actor_user_id' => (int) $actorUserId,
                'now' => $now,
            ));
        }
        if ($documentId <= 0) {
            return array('ok' => false, 'message' => 'Unable to save document.');
        }
        return array('ok' => true, 'document_id' => $documentId, 'documents' => ($this->listForUser($userId, $actorUserId, $brand)['documents'] ?? array()));
    }

    public function storeFile($userId, $actorUserId, $brandId, $documentId, array $file)
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'documents.upload');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $document = $this->documents->findById((int) $documentId);
        if (empty($document) || (int) ($document['user_id'] ?? 0) !== (int) $userId) {
            return array('ok' => false, 'message' => 'Document was not found.');
        }
        if (!$this->canReadRow($document, strtoupper(trim((string) $brandId)), (int) $actorUserId, (int) $userId)) {
            return array('ok' => false, 'message' => 'Document is outside this company scope.');
        }
        $binary = (string) ($file['bytes'] ?? '');
        if ($binary === '' || strlen($binary) < 8) {
            return array('ok' => false, 'denial_reason' => 'validation_failed', 'message' => 'The document file is empty or incomplete.');
        }
        if (strlen($binary) > 8388608) {
            return array('ok' => false, 'denial_reason' => 'validation_failed', 'message' => 'The document file exceeds the 8 MB limit.');
        }
        $extension = strtolower(preg_replace('/[^a-z0-9]/', '', (string) ($file['extension'] ?? '')));
        // Prefer magic-byte detection when the client sends a compound name like file.zip.pdf.
        $detected = $this->detectExtension($binary);
        if ($detected !== '') {
            $extension = $detected;
        }
        if (!$this->bytesMatch($binary, $extension)) {
            return array('ok' => false, 'message' => 'Only valid PDF or image files (JPG, PNG, WEBP) are accepted.');
        }
        $mime = array('pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp');
        $scope = (string) ($document['visibility_scope'] ?? 'company') === 'personal' ? 'personal' : 'company';
        $brandFolder = $scope === 'company' ? (string) ($document['brand_id'] ?? 'brand') : 'personal';
        $relative = 'files/factor/documents/' . $scope . '/' . $brandFolder . '/' . (int) $userId . '/' . (string) $document['document_uuid'];
        $root = $this->storageRoot();
        if ($root === '') {
            return array('ok' => false, 'message' => 'Document storage path is not configured.');
        }
        $dir = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            return array('ok' => false, 'denial_reason' => 'storage_failed', 'message' => 'Document storage is not writable.');
        }
        $this->writeShield($dir);
        $label = preg_replace('/[^a-z0-9_]/', '', strtolower((string) ($file['label'] ?? 'file'))) ?: 'file';
        $version = $this->documents->nextVersion((int) $documentId, $label);
        $stored = $label . '_' . date('YmdHis') . '_' . substr(bin2hex(random_bytes(4)), 0, 8) . '.' . $extension . '.php';
        $absolute = $dir . DIRECTORY_SEPARATOR . $stored;
        $payload = "<?php http_response_code(403); exit; ?>\n" . $binary;
        if (@file_put_contents($absolute, $payload) === false) {
            return array('ok' => false, 'denial_reason' => 'storage_failed', 'message' => 'Unable to store the document file.');
        }
        $fileId = $this->documents->insertFile(array(
            'document_id' => (int) $documentId,
            'file_uuid' => $this->uuid(),
            'file_label' => $label,
            'original_name' => substr((string) ($file['original_name'] ?? ('document.' . $extension)), 0, 180),
            'stored_name' => $stored,
            'file_path' => $relative . '/' . $stored,
            'mime_type' => $mime[$extension],
            'extension' => $extension,
            'size_bytes' => strlen($binary),
            'file_hash' => hash('sha256', $binary),
            'version_no' => $version,
            'uploaded_by_user_id' => (int) $actorUserId,
            'uploaded_at' => date('Y-m-d H:i:s'),
        ));
        if ($fileId <= 0) {
            return array('ok' => false, 'message' => 'Unable to record the document file.');
        }
        return array('ok' => true, 'document_id' => (int) $documentId, 'file_id' => $fileId, 'files' => array(array('id' => $fileId, 'file_id' => $fileId, 'original_name' => (string) ($file['original_name'] ?? ''))));
    }

    public function readFile($userId, $actorUserId, $brandId, $documentId, $fileId)
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'documents.read');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $document = $this->documents->findById((int) $documentId);
        if (empty($document) || (int) ($document['user_id'] ?? 0) !== (int) $userId) {
            return array('ok' => false, 'message' => 'Document was not found.');
        }
        if (!$this->canReadRow($document, strtoupper(trim((string) $brandId)), (int) $actorUserId, (int) $userId)) {
            return array('ok' => false, 'message' => 'Document is outside this company scope.');
        }
        $file = $this->documents->findFile((int) $documentId, (int) $fileId);
        if (empty($file)) {
            return array('ok' => false, 'message' => 'Document file was not found.');
        }
        $relative = str_replace('\\', '/', (string) ($file['file_path'] ?? ''));
        if ($relative === '' || strpos($relative, '..') !== false || strpos($relative, 'files/factor/documents/') !== 0) {
            return array('ok' => false, 'message' => 'Document file was not found.');
        }
        $root = $this->storageRoot();
        if ($root === '') {
            return array('ok' => false, 'message' => 'Document storage path is not configured.');
        }
        $absolute = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (!is_file($absolute)) {
            return array('ok' => false, 'message' => 'Document file was not found.');
        }
        $raw = (string) file_get_contents($absolute);
        $shield = "<?php http_response_code(403); exit; ?>\n";
        if (strpos($raw, $shield) === 0) {
            $raw = substr($raw, strlen($shield));
        }
        $extension = strtolower((string) ($file['extension'] ?? ''));
        if (!$this->bytesMatch($raw, $extension)) {
            return array('ok' => false, 'message' => 'Document file failed content checks.');
        }
        return array(
            'ok' => true,
            'file' => array(
                'id' => (int) $file['id'],
                'original_name' => (string) ($file['original_name'] ?? 'document'),
                'mime_type' => (string) ($file['mime_type'] ?? ''),
                'content_base64' => base64_encode($raw),
            ),
        );
    }

    public function setVerification($userId, $actorUserId, $brandId, $documentId, $status, $reason = '')
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'documents.verify');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $status = strtolower(trim((string) $status));
        if (!in_array($status, array('pending', 'verified', 'rejected'), true)) {
            return array('ok' => false, 'message' => 'Invalid verification status.');
        }
        $document = $this->documents->findById((int) $documentId);
        if (empty($document) || (int) ($document['user_id'] ?? 0) !== (int) $userId || !$this->canReadRow($document, strtoupper(trim((string) $brandId)), (int) $actorUserId, (int) $userId)) {
            return array('ok' => false, 'message' => 'Document was not found.');
        }
        $this->documents->updateDocument((int) $documentId, (int) $userId, array(
            'verification_status' => $status,
            'verified_by_user_id' => $status === 'verified' ? (int) $actorUserId : null,
            'verified_at' => $status === 'verified' ? date('Y-m-d H:i:s') : null,
            'rejection_reason' => $status === 'rejected' ? (trim((string) $reason) ?: 'Rejected') : null,
            'updated_by_user_id' => (int) $actorUserId,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return array('ok' => true, 'document_id' => (int) $documentId, 'verification_status' => $status);
    }

    public function archive($userId, $actorUserId, $brandId, $documentId)
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'documents.verify');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $document = $this->documents->findById((int) $documentId);
        if (empty($document) || (int) ($document['user_id'] ?? 0) !== (int) $userId || !$this->canReadRow($document, strtoupper(trim((string) $brandId)), (int) $actorUserId, (int) $userId)) {
            return array('ok' => false, 'message' => 'Document was not found.');
        }
        $this->documents->updateDocument((int) $documentId, (int) $userId, array(
            'status' => 'deleted',
            'deleted' => 1,
            'updated_by_user_id' => (int) $actorUserId,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return array('ok' => true, 'document_id' => (int) $documentId);
    }

    /**
     * Remove a document that was saved but never received a file.
     * Authorized by the same upload operation that created it.
     */
    public function discardIncomplete($userId, $actorUserId, $brandId, $documentId)
    {
        $auth = $this->auth->assertActor($userId, $actorUserId, $brandId, 'documents.upload');
        if (empty($auth['ok'])) {
            return $auth;
        }
        $document = $this->documents->findById((int) $documentId);
        if (empty($document) || (int) ($document['user_id'] ?? 0) !== (int) $userId || !$this->canReadRow($document, strtoupper(trim((string) ($auth['brand_id'] ?? $brandId))), (int) $actorUserId, (int) $userId)) {
            return array('ok' => false, 'message' => 'Document was not found.');
        }
        if ($this->documents->filesForDocument((int) $documentId)) {
            return array('ok' => false, 'message' => 'A document that already has a file cannot be discarded this way.');
        }
        $this->documents->updateDocument((int) $documentId, (int) $userId, array(
            'status' => 'deleted',
            'deleted' => 1,
            'updated_by_user_id' => (int) $actorUserId,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
        return array('ok' => true, 'document_id' => (int) $documentId);
    }

    private function canReadRow(array $row, $brandId, $actorUserId, $targetUserId)
    {
        $scope = (string) ($row['visibility_scope'] ?? 'personal');
        if ($scope === 'personal') {
            return (int) $actorUserId === (int) $targetUserId;
        }
        return strtoupper((string) ($row['brand_id'] ?? '')) === strtoupper((string) $brandId);
    }

    private function textOrNull($value, $maxLen = 120)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, (int) $maxLen);
        }
        return substr($value, 0, (int) $maxLen);
    }

    private function dateOrNull($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return $value;
        }
        // Accept common UI formats (mm/dd/yyyy or dd-mm-yyyy).
        if (preg_match('/^(\d{1,2})[\/\-.](\d{1,2})[\/\-.](\d{4})$/', $value, $m)) {
            $a = (int) $m[1];
            $b = (int) $m[2];
            $y = (int) $m[3];
            // Prefer unambiguous ISO when day > 12; otherwise treat as mm/dd/yyyy (HTML locale display).
            if ($a > 12 && $b >= 1 && $b <= 12) {
                $day = $a;
                $month = $b;
            } else {
                $month = $a;
                $day = $b;
            }
            if (checkdate($month, $day, $y)) {
                return sprintf('%04d-%02d-%02d', $y, $month, $day);
            }
        }
        return null;
    }

    private function detectExtension($binary)
    {
        if (!is_string($binary) || strlen($binary) < 8) {
            return '';
        }
        if (strncmp($binary, '%PDF', 4) === 0) {
            return 'pdf';
        }
        if (substr($binary, 0, 3) === "\xFF\xD8\xFF") {
            return 'jpg';
        }
        if (substr($binary, 0, 8) === "\x89PNG\r\n\x1A\n") {
            return 'png';
        }
        if (substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP') {
            return 'webp';
        }
        return '';
    }

    private function bytesMatch($binary, $extension)
    {
        $extension = strtolower((string) $extension);
        if (!in_array($extension, array('pdf', 'jpg', 'jpeg', 'png', 'webp'), true)) {
            return false;
        }
        if (!is_string($binary) || strlen($binary) < 8 || strlen($binary) > 8388608) {
            return false;
        }
        if ($extension === 'pdf') {
            return strncmp($binary, '%PDF', 4) === 0;
        }
        if ($extension === 'jpg' || $extension === 'jpeg') {
            return substr($binary, 0, 3) === "\xFF\xD8\xFF";
        }
        if ($extension === 'png') {
            return substr($binary, 0, 8) === "\x89PNG\r\n\x1A\n";
        }
        return substr($binary, 0, 4) === 'RIFF' && substr($binary, 8, 4) === 'WEBP';
    }

    private function storageRoot()
    {
        if (defined('FCPATH') && FCPATH !== '') {
            return rtrim((string) FCPATH, '/\\');
        }
        if (defined('ROOTPATH') && ROOTPATH !== '') {
            return rtrim((string) ROOTPATH, '/\\');
        }
        // Factor API may run without FCPATH in some entrypoints — resolve from this file.
        $guess = realpath(dirname(__DIR__, 3));
        return is_string($guess) ? $guess : '';
    }

    private function writeShield($dir)
    {
        $ht = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\nDeny from all\n");
        }
    }

    private function uuid()
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);
        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20, 12);
    }
}
