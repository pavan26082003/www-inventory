<?php

namespace App\Models\Dms;

/**
 * Internal ERP e-sign workflow.
 *
 * Phase 1 supports signature profile setup, signature requests, signer consent,
 * evidence capture, signed-version generation, and certificate creation. The
 * implementation is intentionally dependency-light for PHP 7.4.33. If Dompdf is
 * installed it creates a richer stamped PDF; otherwise it falls back to a valid
 * pure-PHP text PDF containing the signature stamp and evidence summary.
 */
class DmsSignatureModel extends DmsBaseModel
{
    /** @return array */
    public function centerData()
    {
        return array(
            'profile' => $this->getCurrentSignatureProfile(),
            'pending_for_me' => $this->getPendingSignatureRequests(array('for_current_user' => true), 25),
            'recent_requests' => $this->getPendingSignatureRequests(array(), 50),
            'stats' => $this->stats(),
        );
    }

    /** @return array */
    public function getCurrentSignatureProfile()
    {
        return $this->resolveSignatureProfile(array());
    }

    /**
     * Resolve the active signature profile for the current signer.
     *
     * Profiles are resolved only for the authenticated ERP user or the signer
     * explicitly assigned to the request. A profile belonging to another user is
     * never used as a fallback.
     *
     * @param array $request
     * @return array
     */
    private function resolveSignatureProfile(array $request)
    {
        if (!$this->tableExists('dms_signature_profiles')) {
            return array();
        }

        try {
            $db = $this->dmsDb();
            $candidateIds = array();
            $currentUserId = (int) $this->currentUserId();
            if ($currentUserId > 0) { $candidateIds[] = $currentUserId; }
            if (!empty($request['signer_user_id'])) { $candidateIds[] = (int) $request['signer_user_id']; }
            $candidateIds = array_values(array_unique(array_filter($candidateIds, function ($id) { return (int) $id > 0; })));

            $candidateNames = array();
            $currentUserName = trim((string) $this->currentUserName());
            if ($currentUserName !== '') { $candidateNames[] = $currentUserName; }
            foreach (array('signer_name', 'user_name', 'name') as $key) {
                $value = trim((string) ($request[$key] ?? ''));
                if ($value !== '') { $candidateNames[] = $value; }
            }
            $candidateNames = array_values(array_unique(array_filter($candidateNames)));

            $row = array();
            if (!empty($candidateIds)) {
                $row = $db->table('dms_signature_profiles')
                    ->whereIn('user_id', $candidateIds)
                    ->where('status', 'active')
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getRowArray() ?: array();
            }

            if (empty($row) && !empty($candidateNames)) {
                $builder = $db->table('dms_signature_profiles')->where('status', 'active')->groupStart();
                foreach ($candidateNames as $idx => $name) {
                    if ($idx === 0) { $builder->where('user_name', $name); }
                    else { $builder->orWhere('user_name', $name); }
                    if ($this->tableHasColumn('dms_signature_profiles', 'signer_name')) { $builder->orWhere('signer_name', $name); }
                    if ($this->tableHasColumn('dms_signature_profiles', 'name')) { $builder->orWhere('name', $name); }
                }
                $row = $builder->groupEnd()->orderBy('is_default', 'DESC')->orderBy('id', 'DESC')->get()->getRowArray() ?: array();
            }

            return $this->normalizeSignatureProfileRow($row);
        } catch (\Throwable $e) {
            log_message('error', 'DMS signature profile read failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array $row
     * @return array
     */
    private function normalizeSignatureProfileRow(array $row)
    {
        if (empty($row)) { return array(); }
        if (empty($row['signature_image_path'])) {
            foreach (array('signature_path', 'signature_file_path', 'file_path', 'image_path') as $pathKey) {
                if (!empty($row[$pathKey])) { $row['signature_image_path'] = $row[$pathKey]; break; }
            }
        }
        if (empty($row['signature_text'])) {
            foreach (array('typed_signature', 'user_name', 'signer_name', 'name') as $textKey) {
                if (!empty($row[$textKey])) { $row['signature_text'] = $row[$textKey]; break; }
            }
        }
        if (empty($row['user_name'])) {
            foreach (array('signer_name', 'name') as $nameKey) {
                if (!empty($row[$nameKey])) { $row['user_name'] = $row[$nameKey]; break; }
            }
        }
        if (empty($row['user_role'])) {
            foreach (array('signer_role', 'role') as $roleKey) {
                if (!empty($row[$roleKey])) { $row['user_role'] = $row[$roleKey]; break; }
            }
        }
        if (!empty($row['signature_image_path']) && strpos((string) $row['signature_image_path'], 'db://') !== 0) {
            $row['signature_url'] = $this->resolveDmsPublicUrl((string) $row['signature_image_path']);
        }
        return $row;
    }

    /**
     * @param array $payload
     * @param mixed $uploadedFile
     * @return array
     */
    public function saveSignatureProfile(array $payload, $uploadedFile = null)
    {
        if (!$this->tableExists('dms_signature_profiles')) {
            return array('success' => false, 'message' => 'Signature profile table is missing. Run the e-sign implementation SQL patch first.');
        }
        $userId = $this->currentUserId();
        if ($userId <= 0) {
            return array('success' => false, 'message' => 'An authenticated DMS user is required to save a signature profile.');
        }

        $signerName = trim((string) ($payload['signer_name'] ?? $this->currentUserName()));
        $signerRole = trim((string) ($payload['signer_role'] ?? ($payload['role'] ?? 'Authorized Signer')));
        $signerEmail = trim((string) ($payload['signer_email'] ?? ''));
        $signaturePath = '';

        try {
            if ($uploadedFile && method_exists($uploadedFile, 'isValid') && $uploadedFile->isValid()) {
                $signaturePath = $this->storeUploadedSignatureImage($uploadedFile, $userId);
            }
            if ($signaturePath === '' && !empty($payload['signature_data_url'])) {
                $signaturePath = $this->storeSignatureDataUrl((string) $payload['signature_data_url'], $userId);
            }
            if ($signaturePath === '' && !empty($payload['typed_signature'])) {
                $signaturePath = $this->storeTypedSignatureImage((string) $payload['typed_signature'], $userId);
            }
            $stampStyle = strtolower(trim((string) ($payload['stamp_style'] ?? $payload['signature_style'] ?? 'name')));
            if (!in_array($stampStyle, array('name', 'company_stamp', 'company', 'seal'), true)) {
                $stampStyle = 'name';
            }
            if ($stampStyle === 'company' || $stampStyle === 'seal') {
                $stampStyle = 'company_stamp';
            }
            // Company stamp / typed name can stand alone without an uploaded image.
            if ($signaturePath === '' && ($stampStyle === 'company_stamp' || !empty($payload['typed_signature']) || $signerName !== '')) {
                $nameForSig = trim((string) ($payload['typed_signature'] ?? $signerName));
                if ($nameForSig === '') {
                    $nameForSig = $this->currentUserName();
                }
                $signaturePath = $this->storeTypedSignatureImage($nameForSig, $userId);
            }
            if ($signaturePath === '') {
                return array('success' => false, 'message' => 'Upload, draw, or type a signature before saving.');
            }

            $now = $this->nowDateTime();
            $db = $this->dmsDb();
            $db->table('dms_signature_profiles')
                ->where('user_id', $userId)
                ->update($this->filterExistingColumns('dms_signature_profiles', array('is_default' => 0, 'updated_at' => $now)));

            $absolute = $this->resolveDmsAbsolutePath($signaturePath);
            $typed = trim((string) ($payload['typed_signature'] ?? $signerName));
            $row = array(
                'user_id' => $userId,
                'user_name' => $signerName !== '' ? $signerName : $this->currentUserName(),
                'user_role' => $signerRole !== '' ? $signerRole : 'Authorized Signatory',
                'user_email' => $signerEmail,
                'signature_label' => (string) ($payload['signature_label'] ?? ($stampStyle === 'company_stamp' ? 'Company Stamp' : 'Approver Name')),
                'signature_image_path' => $signaturePath,
                'signature_hash' => ($absolute !== '' && is_file($absolute)) ? hash_file('sha256', $absolute) : hash('sha256', $signaturePath . microtime(true)),
                'verification_method' => (string) ($payload['verification_method'] ?? 'session_password'),
                'verified_at' => $now,
                'verified_by' => $userId,
                'verified_by_name' => $this->currentUserName(),
                'is_default' => 1,
                'status' => 'active',
                'created_by' => $userId,
                'created_by_name' => $this->currentUserName(),
                'created_at' => $now,
                'updated_at' => $now,
                'signature_text' => $typed !== '' ? $typed : $signerName,
                'typed_signature' => $typed !== '' ? $typed : $signerName,
                'signature_type' => $stampStyle,
                'signature_method' => $stampStyle === 'company_stamp' ? 'company_stamp' : 'approver_name',
                'signer_name' => $signerName !== '' ? $signerName : $this->currentUserName(),
                'signer_role' => $signerRole !== '' ? $signerRole : 'Authorized Signatory',
                'name' => $signerName !== '' ? $signerName : $this->currentUserName(),
                'role' => $signerRole !== '' ? $signerRole : 'Authorized Signatory',
            );
            $db->table('dms_signature_profiles')->insert($this->filterExistingColumns('dms_signature_profiles', $row));
            $profileId = (int) $db->insertID();

            $this->writeAuditLog(array(
                'action' => 'signature_profile_saved',
                'module_name' => 'DMS',
                'description' => 'Signature profile saved for ' . ($signerName !== '' ? $signerName : $this->currentUserName()) . '.',
                'severity' => 'info',
                'new_value_json' => array('profile_id' => $profileId, 'signature_path' => $signaturePath),
            ));

            return array('success' => true, 'message' => 'Signature profile saved.', 'profile_id' => $profileId, 'profile' => $this->getCurrentSignatureProfile());
        } catch (\Throwable $e) {
            log_message('error', 'DMS signature profile save failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to save signature profile.');
        }
    }

    /**
     * @param array $payload
     * @return array
     */
    public function requestSignature(array $payload)
    {
        $documentId = (int) ($payload['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        if (!$this->tableExists('dms_documents') || !$this->tableExists('dms_esign_requests')) {
            return array('success' => false, 'message' => 'DMS e-sign tables are missing. Run the e-sign implementation SQL patch first.');
        }

        try {
            $db = $this->dmsDb();
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }
            $now = $this->nowDateTime();
            $signerUserId = (int) ($payload['signer_user_id'] ?? 0);
            $signerName = trim((string) ($payload['signer_name'] ?? ''));
            $signerRole = trim((string) ($payload['signer_role'] ?? $payload['signer_type'] ?? 'Authorized Signer'));
            $signerEmail = trim((string) ($payload['signer_email'] ?? ''));
            if ($signerUserId <= 0 && $signerName === '') {
                return array('success' => false, 'message' => 'Select signer user ID or enter signer name.');
            }
            $requestNo = 'ESG-' . date('Ymd') . '-' . strtoupper(substr(hash('sha1', $documentId . microtime(true) . mt_rand()), 0, 8));
            $row = array(
                'document_id' => $documentId,
                'esign_no' => $requestNo,
                'request_no' => $requestNo,
                'signer_type' => $signerRole,
                'signer_role' => $signerRole,
                'signer_user_id' => $signerUserId > 0 ? $signerUserId : null,
                'signer_name' => $signerName !== '' ? $signerName : ('User #' . $signerUserId),
                'signer_email' => $signerEmail,
                'esign_status' => 'Pending',
                'request_status' => 'pending',
                'evidence_status' => 'pending',
                'certificate_status' => 'not_generated',
                'esign_method' => 'internal_erp_esign',
                'signature_method' => 'internal_erp_esign',
                'provider' => 'internal_erp',
                'provider_key' => 'internal_erp',
                'signature_placement' => (string) ($payload['signature_placement'] ?? 'bottom_right_last_page'),
                'reason' => (string) ($payload['reason'] ?? $payload['purpose'] ?? 'Signature requested from DMS'),
                'due_date' => !empty($payload['due_date']) ? (string) $payload['due_date'] : null,
                'requested_by_user_id' => $this->currentUserId(),
                'requested_by_name' => $this->currentUserName(),
                'requested_at' => $now,
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $now,
                'updated_at' => $now,
            );
            $db->table('dms_esign_requests')->insert($this->filterExistingColumns('dms_esign_requests', $row));
            $requestId = (int) $db->insertID();

            if ($this->tableHasColumn('dms_documents', 'esign_status')) {
                $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array('esign_status' => 'Pending Signature', 'updated_at' => $now)));
            }

            $this->insertEsignEvent(array(
                'document_id' => $documentId,
                'esign_request_id' => $requestId,
                'signer_user_id' => $signerUserId,
                'signer_name' => $signerName,
                'signer_email' => $signerEmail,
                'action' => 'signature_requested',
                'event_title' => 'Signature requested',
                'event_description' => 'Signature requested by ' . $this->currentUserName(),
                'created_at' => $now,
            ));
            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'signature_requested',
                'module_name' => (string) ($doc['module_name'] ?? 'DMS'),
                'description' => 'Signature requested from ' . ($signerName !== '' ? $signerName : ('User #' . $signerUserId)) . '.',
                'severity' => 'info',
                'new_value_json' => array('request_id' => $requestId, 'request_no' => $requestNo, 'signer_user_id' => $signerUserId, 'signer_name' => $signerName),
            ));
            $this->createSignatureNotification($documentId, $requestId, $row, $doc);

            return array('success' => true, 'message' => 'Signature request created.', 'request_id' => $requestId, 'request_no' => $requestNo);
        } catch (\Throwable $e) {
            log_message('error', 'DMS signature request failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to create signature request.');
        }
    }

    /**
     * @param array $filters
     * @param int $limit
     * @return array
     */
    public function getPendingSignatureRequests(array $filters = array(), $limit = 25)
    {
        if (!$this->tableExists('dms_esign_requests')) {
            return array();
        }
        try {
            $builder = $this->dmsDb()->table('dms_esign_requests e')
                ->select('e.*, d.document_no, d.document_title, d.title, d.file_name, d.module_name, d.document_type, d.current_version, d.version_no')
                ->join('dms_documents d', 'd.id = e.document_id', 'left')
                ->orderBy('e.updated_at', 'DESC')
                ->limit((int) $limit);
            if (!empty($filters['for_current_user'])) {
                $userId = $this->currentUserId();
                $userName = $this->currentUserName();
                $builder->groupStart();
                if ($userId > 0) {
                    $builder->where('e.signer_user_id', $userId);
                } else {
                    $builder->where('e.id', 0);
                }
                if ($userName !== '') {
                    $builder->orWhere('e.signer_name', $userName);
                }
                $builder->groupEnd();
            }
            if (!empty($filters['status'])) {
                $builder->where('e.esign_status', (string) $filters['status']);
            }
            return $builder->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DMS pending signature read failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array $payload
     * @return array
     */
    public function signDocument(array $payload)
    {
        $requestId = (int) ($payload['request_id'] ?? 0);
        $documentId = (int) ($payload['document_id'] ?? 0);
        if ($requestId <= 0 && $documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID or signature request ID is required.');
        }
        if (empty($payload['consent_confirmed'])) {
            return array('success' => false, 'message' => 'Signer consent is required before signing.');
        }
        if (!$this->tableExists('dms_documents') || !$this->tableExists('dms_esign_requests')) {
            return array('success' => false, 'message' => 'DMS e-sign tables are missing.');
        }

        try {
            $db = $this->dmsDb();
            $request = array();
            if ($requestId > 0) {
                $request = $db->table('dms_esign_requests')->where('id', $requestId)->get()->getRowArray() ?: array();
                $documentId = (int) ($request['document_id'] ?? $documentId);
            }
            if ($documentId <= 0) {
                return array('success' => false, 'message' => 'Document ID could not be resolved.');
            }
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }
            if (empty($request)) {
                $request = $this->resolveOrCreateSelfRequest($documentId, $payload, $doc);
                $requestId = (int) ($request['id'] ?? 0);
            }

            $profile = $this->resolveSignatureProfile($request);
            if (empty($profile)) {
                return array('success' => false, 'message' => 'Create your signature profile first in Settings → E-Sign Evidence. If you just saved it, refresh once and check that dms_signature_profiles has an active row.');
            }

            $pinCheck = $this->verifySigningPassword($profile, $payload);
            if (empty($pinCheck['success'])) {
                return $pinCheck;
            }

            $now = $this->nowDateTime();
            $sourcePath = (string) ($doc['file_path'] ?? $doc['storage_path'] ?? $doc['generated_pdf_path'] ?? '');
            $sourceAbsolute = $this->resolveDmsAbsolutePath($sourcePath);
            $hashBefore = ($sourceAbsolute !== '' && is_file($sourceAbsolute)) ? hash_file('sha256', $sourceAbsolute) : hash('sha256', json_encode($doc));

            $signed = $this->writeSignedVersionPdf($doc, $request, $profile, $payload, $hashBefore, $now);
            if (empty($signed['success'])) {
                return $signed;
            }
            $signedAbsolute = $this->resolveDmsAbsolutePath((string) $signed['file_path']);
            $hashAfter = ($signedAbsolute !== '' && is_file($signedAbsolute)) ? hash_file('sha256', $signedAbsolute) : (string) ($signed['file_hash'] ?? '');
            $versionNo = $this->nextVersionNo($documentId);

            $this->markOldVersionsNotCurrent($documentId);
            $this->insertSignedVersion($documentId, $versionNo, $signed, $request, $profile, $hashBefore, $hashAfter);
            $this->updateDocumentAsSigned($documentId, $doc, $versionNo, $signed, $hashAfter, $now);

            $updateReq = array(
                'esign_status' => 'Signed',
                'request_status' => 'signed',
                'evidence_status' => 'complete',
                'signed_at' => $now,
                'signed_ip' => $this->requestIpAddress(),
                'signed_user_agent' => $this->requestUserAgent(),
                'signed_file_path' => (string) $signed['file_path'],
                'document_hash_before' => $hashBefore,
                'document_hash_after' => $hashAfter,
                'consent_text' => (string) ($payload['consent_text'] ?? 'I agree to electronically sign this document.'),
                'consent_captured' => 1,
                'otp_verified' => !empty($payload['otp_code']) ? 1 : 0,
                'identity_verified' => 1,
                'verification_score' => 100,
                'updated_at' => $now,
            );
            if ($requestId > 0) {
                $db->table('dms_esign_requests')->where('id', $requestId)->update($this->filterExistingColumns('dms_esign_requests', $updateReq));
            }

            $eventId = $this->insertEsignEvent(array(
                'document_id' => $documentId,
                'esign_request_id' => $requestId,
                'signer_user_id' => (int) ($profile['user_id'] ?? $this->currentUserId()),
                'signer_name' => (string) ($profile['user_name'] ?? $this->currentUserName()),
                'signer_email' => (string) ($profile['user_email'] ?? ''),
                'action' => 'signed',
                'event_title' => 'Document signed',
                'event_description' => 'Internal ERP e-sign completed and saved as version ' . $versionNo,
                'auth_method' => !empty($payload['otp_code']) ? 'password_otp' : 'session_password',
                'otp_verified' => !empty($payload['otp_code']) ? 1 : 0,
                'consent_captured' => 1,
                'document_hash_before' => $hashBefore,
                'document_hash_after' => $hashAfter,
                'event_hash' => hash('sha256', $documentId . $requestId . $hashAfter . $now),
                'created_at' => $now,
            ));

            // Reuse existing evidence/certificate center. It will no-op gracefully when optional tables are absent.
            try {
                $evidence = new DmsEsignEvidenceModel();
                $certResult = $evidence->captureSignedDocument($documentId, array(
                    'esign_id' => $requestId,
                    'signer_user_id' => (int) ($profile['user_id'] ?? $this->currentUserId()),
                    'signer_name' => (string) ($profile['user_name'] ?? $this->currentUserName()),
                    'signer_email' => (string) ($profile['user_email'] ?? ''),
                    'authentication_method' => !empty($payload['otp_code']) ? 'password_otp' : 'session_password',
                    'otp_verified' => !empty($payload['otp_code']) ? 1 : 0,
                    'consent_captured' => 1,
                    'identity_verified' => 1,
                    'signature_method' => 'internal_erp_esign',
                    'provider_key' => 'internal_erp',
                    'signed_file_path' => (string) $signed['file_path'],
                ));
            } catch (\Throwable $ignore) {
                $certResult = array('success' => false);
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'document_signed',
                'module_name' => (string) ($doc['module_name'] ?? 'DMS'),
                'description' => 'Document signed by ' . (string) ($profile['user_name'] ?? $this->currentUserName()) . ' and saved as v' . $versionNo . '.',
                'severity' => 'info',
                'new_value_json' => array('version_no' => $versionNo, 'signed_file_path' => (string) $signed['file_path'], 'hash_before' => $hashBefore, 'hash_after' => $hashAfter, 'event_id' => $eventId),
            ));

            return array(
                'success' => true,
                'message' => 'Document signed and saved as new version.',
                'document_id' => $documentId,
                'request_id' => $requestId,
                'version_no' => $versionNo,
                'signed_file_path' => (string) $signed['file_path'],
                'hash_before' => $hashBefore,
                'hash_after' => $hashAfter,
                'certificate' => $certResult,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DMS document sign failed: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $hint = trim((string) $e->getMessage());
            if ($hint !== '' && (
                stripos($hint, 'brand') !== false
                || stripos($hint, 'company') !== false
                || stripos($hint, 'owner user') !== false
                || stripos($hint, 'artifact path') !== false
                || stripos($hint, 'signature profile') !== false
                || stripos($hint, 'password') !== false
            )) {
                return array('success' => false, 'message' => $hint);
            }
            return array('success' => false, 'message' => 'Failed to sign document. Check DMS logs for details.');
        }
    }

    /**
     * Validate the signing password against the signature profile PIN when one is configured.
     *
     * @param array $profile
     * @param array $payload
     * @return array
     */
    private function verifySigningPassword(array $profile, array $payload)
    {
        $hash = trim((string) ($profile['verification_pin_hash'] ?? $profile['signing_password_hash'] ?? ''));
        $password = trim((string) ($payload['sign_password'] ?? $payload['verification_pin'] ?? $payload['signing_password'] ?? ''));

        // No PIN configured on the profile — consent alone is enough.
        if ($hash === '') {
            return array('success' => true);
        }

        if ($password === '' || strlen($password) < 4) {
            return array('success' => false, 'message' => 'Enter the signing password from your signature profile (min 4 characters).');
        }
        if (!password_verify($password, $hash)) {
            return array('success' => false, 'message' => 'Signing password is incorrect. Use the PIN saved in Settings → E-Sign Evidence.');
        }
        return array('success' => true);
    }

    /** @return array */
    private function stats()
    {
        $stats = array('profiles' => 0, 'pending' => 0, 'signed' => 0, 'my_pending' => 0);
        try {
            if ($this->tableExists('dms_signature_profiles')) {
                $stats['profiles'] = (int) $this->dmsDb()->table('dms_signature_profiles')->where('status', 'active')->countAllResults();
            }
            if ($this->tableExists('dms_esign_requests')) {
                $stats['pending'] = (int) $this->dmsDb()->table('dms_esign_requests')->whereIn('esign_status', array('Pending', 'Pending Approval', 'awaiting_signature'))->countAllResults();
                $stats['signed'] = (int) $this->dmsDb()->table('dms_esign_requests')->whereIn('esign_status', array('Signed', 'signed'))->countAllResults();
                $userId = $this->currentUserId();
                $stats['my_pending'] = (int) $this->dmsDb()->table('dms_esign_requests')
                    ->whereIn('esign_status', array('Pending', 'Pending Approval', 'awaiting_signature'))
                    ->groupStart()->where('signer_user_id', $userId)->orWhere('signer_name', $this->currentUserName())->groupEnd()
                    ->countAllResults();
            }
        } catch (\Throwable $e) { /* ignore */ }
        return $stats;
    }

    /** @param mixed $uploadedFile @param int $userId @return string */
    private function storeUploadedSignatureImage($uploadedFile, $userId)
    {
        $extension = strtolower((string) ($uploadedFile->getClientExtension() ?: $uploadedFile->guessExtension() ?: 'png'));
        if (!in_array($extension, array('png', 'jpg', 'jpeg', 'webp'), true)) {
            $extension = 'png';
        }
        $safeName = 'signature_' . (int) $userId . '_' . date('YmdHis') . '_' . strtoupper(substr(sha1(microtime(true)), 0, 6)) . '.' . $extension;
        $relative = $this->buildDmsArtifactRelativePath('signatures', $safeName, array('user_id' => (int) $userId));
        $dir = $this->ensureDmsStorageDirectory($relative);
        $uploadedFile->move($dir, $safeName, true);
        return $relative;
    }

    /** @param string $dataUrl @param int $userId @return string */
    private function storeSignatureDataUrl($dataUrl, $userId)
    {
        if (strpos($dataUrl, 'base64,') === false) {
            return '';
        }
        $mime = 'image/png';
        if (preg_match('/^data:([^;]+);base64,/', $dataUrl, $m)) {
            $mime = strtolower((string) $m[1]);
        }
        $ext = $mime === 'image/jpeg' || $mime === 'image/jpg' ? 'jpg' : 'png';
        $encoded = substr($dataUrl, strpos($dataUrl, 'base64,') + 7);
        $binary = base64_decode($encoded, true);
        if ($binary === false || strlen($binary) < 20) {
            return '';
        }
        $safeName = 'signature_' . (int) $userId . '_' . date('YmdHis') . '_' . strtoupper(substr(sha1($binary), 0, 6)) . '.' . $ext;
        $relative = $this->buildDmsArtifactRelativePath('signatures', $safeName, array('user_id' => (int) $userId));
        $dir = $this->ensureDmsStorageDirectory($relative);
        file_put_contents($dir . DIRECTORY_SEPARATOR . $safeName, $binary);
        return $relative;
    }

    /** @param string $typed @param int $userId @return string */
    private function storeTypedSignatureImage($typed, $userId)
    {
        // Dependency-free script-style signature SVG (Adobe/DocuSign-like name mark).
        $typed = trim((string) $typed);
        if ($typed === '') { return ''; }
        $safeText = htmlspecialchars($typed, ENT_QUOTES, 'UTF-8');
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="560" height="160" viewBox="0 0 560 160">'
            . '<rect width="560" height="160" fill="white" fill-opacity="0"/>'
            . '<text x="18" y="98" font-family="Segoe Script,Brush Script MT,Apple Chancery,cursive,Georgia,serif" '
            . 'font-size="52" font-style="italic" fill="#0f172a">' . $safeText . '</text>'
            . '<line x1="18" y1="118" x2="420" y2="118" stroke="#94a3b8" stroke-width="1"/>'
            . '</svg>';
        $safeName = 'signature_' . (int) $userId . '_' . date('YmdHis') . '.svg';
        $relative = $this->buildDmsArtifactRelativePath('signatures', $safeName, array('user_id' => (int) $userId));
        $dir = $this->ensureDmsStorageDirectory($relative);
        file_put_contents($dir . DIRECTORY_SEPARATOR . $safeName, $svg);
        return $relative;
    }

    /** @param array $payload @return int */
    private function insertEsignEvent(array $payload)
    {
        if (!$this->tableExists('dms_esign_events')) { return 0; }
        try {
            $row = array_merge(array(
                'ip_address' => $this->requestIpAddress(),
                'user_agent' => $this->requestUserAgent(),
                'created_at' => $this->nowDateTime(),
            ), $payload);
            $this->dmsDb()->table('dms_esign_events')->insert($this->filterExistingColumns('dms_esign_events', $row));
            return (int) $this->dmsDb()->insertID();
        } catch (\Throwable $e) {
            log_message('error', 'DMS e-sign event insert failed: ' . $e->getMessage());
            return 0;
        }
    }

    /** @param int $documentId @return string */
    private function nextVersionNo($documentId)
    {
        if (!$this->tableExists('dms_document_versions')) { return '1.1'; }
        try {
            $row = $this->dmsDb()->table('dms_document_versions')->where('document_id', (int) $documentId)->orderBy('id', 'DESC')->get()->getRowArray();
            $last = (string) ($row['version_no'] ?? '1.0');
            if (preg_match('/^(\d+)\.(\d+)$/', $last, $m)) {
                return $m[1] . '.' . ((int) $m[2] + 1);
            }
        } catch (\Throwable $e) { /* ignore */ }
        return '1.1';
    }

    /** @param int $documentId @return void */
    private function markOldVersionsNotCurrent($documentId)
    {
        if ($this->tableExists('dms_document_versions') && $this->tableHasColumn('dms_document_versions', 'is_current')) {
            try { $this->dmsDb()->table('dms_document_versions')->where('document_id', (int) $documentId)->update(array('is_current' => 0)); } catch (\Throwable $e) { /* ignore */ }
        }
    }

    private function insertSignedVersion($documentId, $versionNo, array $signed, array $request, array $profile, $hashBefore, $hashAfter)
    {
        if (!$this->tableExists('dms_document_versions')) { return 0; }
        try {
            $row = array(
                'document_id' => (int) $documentId,
                'version_no' => (string) $versionNo,
                'file_name' => (string) ($signed['file_name'] ?? ''),
                'original_file_name' => (string) ($signed['file_name'] ?? ''),
                'safe_file_name' => (string) ($signed['file_name'] ?? ''),
                'file_path' => (string) ($signed['file_path'] ?? ''),
                'storage_path' => (string) ($signed['file_path'] ?? ''),
                'mime_type' => 'application/pdf',
                'file_size' => (int) ($signed['file_size'] ?? 0),
                'file_hash' => (string) $hashAfter,
                'version_status' => 'signed',
                'change_reason' => 'Signed internally by ' . (string) ($profile['user_name'] ?? $this->currentUserName()),
                'is_current' => 1,
                'uploaded_by' => $this->currentUserId(),
                'uploaded_by_name' => $this->currentUserName(),
                'uploaded_at' => $this->nowDateTime(),
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
                'status' => 'Signed',
                'metadata_json' => json_encode(array('esign_request_id' => (int) ($request['id'] ?? 0), 'hash_before' => $hashBefore, 'hash_after' => $hashAfter), JSON_UNESCAPED_SLASHES),
            );
            $this->dmsDb()->table('dms_document_versions')->insert($this->filterExistingColumns('dms_document_versions', $row));
            return (int) $this->dmsDb()->insertID();
        } catch (\Throwable $e) {
            log_message('error', 'DMS signed version insert failed: ' . $e->getMessage());
            return 0;
        }
    }

    private function updateDocumentAsSigned($documentId, array $doc, $versionNo, array $signed, $hashAfter, $now)
    {
        $update = array(
            'file_name' => (string) ($signed['file_name'] ?? ''),
            'safe_file_name' => (string) ($signed['file_name'] ?? ''),
            'file_path' => (string) ($signed['file_path'] ?? ''),
            'storage_path' => (string) ($signed['file_path'] ?? ''),
            'mime_type' => 'application/pdf',
            'file_type' => 'pdf',
            'file_size' => (int) ($signed['file_size'] ?? 0),
            'file_hash' => (string) $hashAfter,
            'current_version' => (string) $versionNo,
            'version_no' => (string) $versionNo,
            'version_status' => 'signed',
            'esign_status' => 'Signed',
            'signature_evidence_status' => 'complete',
            'signed_at' => $now,
            'final_integrity_hash' => (string) $hashAfter,
            'updated_by' => $this->currentUserId(),
            'updated_by_name' => $this->currentUserName(),
            'updated_at' => $now,
        );

        // Backfill missing company/brand so later e-sign / storage ops do not fail.
        if ((int) ($doc['brand_id'] ?? 0) <= 0 || (int) ($doc['company_id'] ?? 0) <= 0) {
            $pathCtx = $this->resolveSignedArtifactPathContext($doc);
            if (!empty($pathCtx['success'])) {
                if ((int) ($doc['brand_id'] ?? 0) <= 0) {
                    $update['brand_id'] = (int) $pathCtx['data']['brand_id'];
                }
                if ((int) ($doc['company_id'] ?? 0) <= 0) {
                    $update['company_id'] = (int) $pathCtx['data']['company_id'];
                }
            }
        }

        $this->dmsDb()->table('dms_documents')->where('id', (int) $documentId)->update($this->filterExistingColumns('dms_documents', $update));
    }

    private function writeSignedVersionPdf(array $doc, array $request, array $profile, array $payload, $hashBefore, $signedAt)
    {
        $safeBase = preg_replace('/[^a-zA-Z0-9._-]+/', '_', strtolower((string) ($doc['document_no'] ?? ('doc_' . ($doc['id'] ?? '')))));
        $fileName = trim($safeBase, '._-') . '_signed_' . date('Ymd_His') . '.pdf';

        $pathCtx = $this->resolveSignedArtifactPathContext($doc);
        if (empty($pathCtx['success'])) {
            return $pathCtx;
        }

        try {
            $relative = $this->buildDmsArtifactRelativePath(
                'esign/signed/' . date('Ym'),
                $fileName,
                $pathCtx['data']
            );
        } catch (\Throwable $e) {
            log_message('error', 'DMS signed PDF path failed: ' . $e->getMessage());
            return array('success' => false, 'message' => $e->getMessage());
        }

        $dir = $this->ensureDmsStorageDirectory($relative);
        $absolute = $dir . DIRECTORY_SEPARATOR . $fileName;

        $sourcePath = (string) ($doc['file_path'] ?? $doc['storage_path'] ?? $doc['generated_pdf_path'] ?? '');
        $sourceAbsolute = $this->resolveDmsAbsolutePath($sourcePath);
        $sourceMime = strtolower((string) ($doc['mime_type'] ?? $doc['file_type'] ?? ''));
        $isPdf = ($sourceAbsolute !== '' && is_file($sourceAbsolute) && (strpos($sourceMime, 'pdf') !== false || strtolower(pathinfo($sourceAbsolute, PATHINFO_EXTENSION)) === 'pdf'));

        if ($isPdf) {
            $stamped = $this->appendSignatureStampToExistingPdf($sourceAbsolute, $absolute, $doc, $request, $profile, $payload, $hashBefore, $signedAt);
            if (!$stamped) {
                // Fallback must still preserve the original file, never replace it with a raw evidence page.
                log_message('warning', 'DMS e-sign stamp failed for document ' . (int) ($doc['id'] ?? 0) . '; preserving unstamped PDF copy. Viewer will show signed badge.');
                if (!@copy($sourceAbsolute, $absolute)) {
                    return array('success' => false, 'message' => 'Could not write signed PDF copy to storage.');
                }
            }
        } else {
            // Non-PDF files cannot be stamped safely without conversion. Create a clean evidence PDF.
            $html = $this->buildSignedHtml($doc, $request, $profile, $payload, $hashBefore, $signedAt);
            if (class_exists('\\Dompdf\\Dompdf')) {
                $dompdf = new \Dompdf\Dompdf();
                $dompdf->loadHtml($html);
                $dompdf->setPaper('A4', 'portrait');
                $dompdf->render();
                file_put_contents($absolute, $dompdf->output());
            } else {
                $this->writeSimplePdf($absolute, 'Signed Document Evidence - ' . (string) ($doc['document_title'] ?? $doc['title'] ?? 'Document'), $html);
            }
        }

        if (!is_file($absolute) || filesize($absolute) <= 0) {
            return array('success' => false, 'message' => 'Signed PDF could not be generated.');
        }
        return array('success' => true, 'file_path' => $relative, 'file_name' => $fileName, 'file_size' => filesize($absolute), 'file_hash' => hash_file('sha256', $absolute));
    }

    /**
     * Resolve owner + brand/company for signed artifact storage without throwing.
     *
     * @param array $doc
     * @return array
     */
    private function resolveSignedArtifactPathContext(array $doc)
    {
        $userId = (int) ($doc['owner_user_id'] ?? 0);
        if ($userId <= 0) {
            $userId = (int) $this->currentUserId();
        }
        if ($userId <= 0) {
            return array('success' => false, 'message' => 'Cannot sign: authenticated user ID is missing. Sign in again and retry.');
        }

        $companyId = (int) ($doc['company_id'] ?? $doc['brand_id'] ?? 0);
        if ($companyId <= 0) {
            try {
                $ctx = $this->currentDmsContext();
                $companyId = (int) ($ctx['brand_id'] ?? $ctx['company_id'] ?? 0);
            } catch (\Throwable $e) {
                $companyId = 0;
            }
        }

        // Last resort: derive brand from the existing file path (files/user/{uid}/{brand}/...).
        if ($companyId <= 0) {
            $existing = (string) ($doc['file_path'] ?? $doc['storage_path'] ?? '');
            if (preg_match('#files/user/\d+/(\d+)/#', str_replace('\\', '/', $existing), $m)) {
                $companyId = (int) $m[1];
            }
        }

        if ($companyId <= 0) {
            return array(
                'success' => false,
                'message' => 'Cannot sign: document has no company/brand. Open the document, set company context in the top bar, then try again.',
            );
        }

        return array(
            'success' => true,
            'data' => array(
                'user_id' => $userId,
                'owner_user_id' => $userId,
                'brand_id' => $companyId,
                'company_id' => $companyId,
            ),
        );
    }

    /**
     * Preserve the uploaded/source PDF and stamp the signature on the last page using
     * a PDF incremental update. Uses built-in Helvetica so the stamp always paints
     * even when the source page has no font resources. If a complex PDF cannot be
     * patched, returns false and the caller keeps the original PDF bytes.
     */
    private function appendSignatureStampToExistingPdf($sourceAbsolute, $targetAbsolute, array $doc, array $request, array $profile, array $payload, $hashBefore, $signedAt)
    {
        $pdf = @file_get_contents((string) $sourceAbsolute);
        if ($pdf === false || strpos($pdf, '%PDF-') !== 0) { return false; }

        if (!preg_match('/startxref\s+(\d+)\s+%%EOF\s*$/s', $pdf, $sx)) { return false; }
        $prevXref = (int) $sx[1];
        if (!preg_match('/\/Root\s+(\d+)\s+0\s+R/s', $pdf, $rootMatch)) { return false; }
        $rootObj = (int) $rootMatch[1];

        preg_match_all('/(\d+)\s+0\s+obj\s*(.*?)\s*endobj/s', $pdf, $objects, PREG_SET_ORDER);
        if (empty($objects)) { return false; }

        $maxObj = 0;
        $pageObjNo = 0;
        $pageBody = '';
        $pageWidth = 595.0;
        $pageHeight = 842.0;

        foreach ($objects as $obj) {
            $num = (int) $obj[1];
            $body = (string) $obj[2];
            if ($num > $maxObj) { $maxObj = $num; }
            if (preg_match('/\/Type\s*\/Page\b/s', $body) && !preg_match('/\/Type\s*\/Pages\b/s', $body)) {
                $pageObjNo = $num;
                $pageBody = $body;
            }
        }
        if ($pageObjNo <= 0 || $pageBody === '') { return false; }

        if (preg_match('/\/MediaBox\s*\[\s*([-0-9.]+)\s+([-0-9.]+)\s+([-0-9.]+)\s+([-0-9.]+)\s*\]/s', $pageBody, $mb)) {
            $pageWidth = max(300.0, abs((float) $mb[3] - (float) $mb[1]));
            $pageHeight = max(300.0, abs((float) $mb[4] - (float) $mb[2]));
        }

        $fontName = 'Helv';
        $streamObjNo = $maxObj + 1;
        $stampStream = $this->buildPdfSignatureStampStream($doc, $request, $profile, $payload, $hashBefore, $signedAt, $fontName, $pageWidth, $pageHeight);

        $updatedPageBody = $this->injectPdfPageFontResource($pageBody, $fontName);
        if (preg_match('/\/Contents\s+([0-9]+\s+0\s+R)/s', $updatedPageBody, $cm)) {
            $updatedPageBody = preg_replace('/\/Contents\s+[0-9]+\s+0\s+R/s', '/Contents [ ' . $cm[1] . ' ' . $streamObjNo . ' 0 R ]', $updatedPageBody, 1);
        } elseif (preg_match('/\/Contents\s*\[(.*?)\]/s', $updatedPageBody, $cm)) {
            $updatedPageBody = preg_replace('/\/Contents\s*\[(.*?)\]/s', '/Contents [ ' . trim($cm[1]) . ' ' . $streamObjNo . ' 0 R ]', $updatedPageBody, 1);
        } else {
            $updatedPageBody = preg_replace('/\/Type\s*\/Page\b/s', '/Contents ' . $streamObjNo . ' 0 R /Type /Page', $updatedPageBody, 1);
        }

        $append = "\n";
        $offsetPage = strlen($pdf . $append);
        $append .= $pageObjNo . " 0 obj\n" . trim($updatedPageBody) . "\nendobj\n";
        $offsetStream = strlen($pdf . $append);
        $append .= $streamObjNo . " 0 obj\n<< /Length " . strlen($stampStream) . " >>\nstream\n" . $stampStream . "\nendstream\nendobj\n";
        $xrefOffset = strlen($pdf . $append);
        $append .= "xref\n";
        $append .= $pageObjNo . " 1\n" . sprintf('%010d 00000 n ', $offsetPage) . "\n";
        $append .= $streamObjNo . " 1\n" . sprintf('%010d 00000 n ', $offsetStream) . "\n";
        $append .= "trailer\n<< /Size " . ($streamObjNo + 1) . " /Root " . $rootObj . " 0 R /Prev " . $prevXref . " >>\n";
        $append .= "startxref\n" . $xrefOffset . "\n%%EOF";

        $ok = @file_put_contents((string) $targetAbsolute, $pdf . $append) !== false;
        if ($ok) {
            log_message('info', 'DMS e-sign stamp applied to PDF for document ' . (int) ($doc['id'] ?? 0));
        }
        return $ok;
    }

    /**
     * Ensure the page Resources dictionary includes a built-in Helvetica font.
     *
     * @param string $pageBody
     * @param string $fontName
     * @return string
     */
    private function injectPdfPageFontResource($pageBody, $fontName = 'Helv')
    {
        $fontName = preg_replace('/[^A-Za-z0-9_]/', '', (string) $fontName);
        if ($fontName === '') { $fontName = 'Helv'; }
        $fontDict = '/' . $fontName . ' << /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';

        if (preg_match('/\/Resources\s*<<(.*?)>>/s', $pageBody, $rm)) {
            $inner = (string) $rm[1];
            if (preg_match('/\/Font\s*<<(.*?)>>/s', $inner)) {
                $inner = preg_replace('/\/Font\s*<<\s*/s', '/Font << ' . $fontDict . ' ', $inner, 1);
            } else {
                $inner .= ' /Font << ' . $fontDict . ' >>';
            }
            return preg_replace('/\/Resources\s*<<.*?>>/s', '/Resources <<' . $inner . '>>', $pageBody, 1);
        }

        return preg_replace(
            '/\/Type\s*\/Page\b/s',
            '/Resources << /Font << ' . $fontDict . ' >> >> /Type /Page',
            $pageBody,
            1
        );
    }

    private function buildPdfSignatureStampStream(array $doc, array $request, array $profile, array $payload, $hashBefore, $signedAt, $fontName, $pageWidth, $pageHeight)
    {
        $signerName = trim((string) ($profile['user_name'] ?? $profile['signer_name'] ?? $this->currentUserName()));
        $signatureText = trim((string) ($profile['signature_text'] ?? $profile['typed_signature'] ?? ''));
        if ($signatureText === '') { $signatureText = $signerName; }
        if ($signerName === '') { $signerName = $signatureText !== '' ? $signatureText : 'Authorized Signatory'; }

        $role = trim((string) ($profile['user_role'] ?? $profile['signer_role'] ?? 'Authorized Signatory'));
        $stampStyle = strtolower(trim((string) ($payload['stamp_style'] ?? $profile['signature_type'] ?? $profile['signature_method'] ?? 'name')));
        if (in_array($stampStyle, array('company', 'seal', 'company_stamp'), true)) {
            $stampStyle = 'company_stamp';
        } else {
            $stampStyle = 'name';
        }

        $company = $this->resolveCompanyStampLabel($doc, $profile);
        $cert = trim((string) ($request['certificate_no'] ?? $request['certificate_id'] ?? ('DMS-CERT-' . date('Ymd-His'))));
        $shortHash = substr((string) $hashBefore, 0, 10);
        $signedAtText = date('d M Y H:i', strtotime((string) $signedAt));
        $font = preg_replace('/[^A-Za-z0-9_]/', '', (string) $fontName);
        if ($font === '') { $font = 'F1'; }

        if ($stampStyle === 'company_stamp') {
            return $this->buildCompanySealStampStream($font, $pageWidth, $pageHeight, $company, $signerName, $role, $signedAtText, $cert, $shortHash);
        }

        return $this->buildApproverNameStampStream($font, $pageWidth, $pageHeight, $signatureText, $signerName, $role, $company, $signedAtText, $cert, $shortHash);
    }

    /**
     * Resolve company/brand label for e-sign company stamps.
     *
     * @param array $doc
     * @param array $profile
     * @return string
     */
    private function resolveCompanyStampLabel(array $doc, array $profile = array())
    {
        foreach (array(
            $profile['company_name'] ?? '',
            $doc['company_name'] ?? '',
            $doc['brand_name'] ?? '',
        ) as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        try {
            $ctx = $this->currentDmsContext();
            $fromCtx = trim((string) ($ctx['brand_name'] ?? $ctx['company_name'] ?? ''));
            if ($fromCtx !== '') {
                return $fromCtx;
            }
        } catch (\Throwable $e) { /* ignore */ }

        $brandId = (int) ($doc['brand_id'] ?? $doc['company_id'] ?? 0);
        if ($brandId <= 0) {
            try {
                $ctx = $this->currentDmsContext();
                $brandId = (int) ($ctx['brand_id'] ?? $ctx['company_id'] ?? 0);
            } catch (\Throwable $e) {
                $brandId = 0;
            }
        }

        if ($brandId > 0) {
            try {
                if (class_exists('\\Config\\ERP_Database')) {
                    $erp = \Config\ERP_Database::connect();
                    $res = $erp->query('SELECT brand_name, legal_name FROM erp_brands WHERE id = ' . (int) $brandId . ' LIMIT 1');
                    if ($res && ($row = $res->fetch_assoc())) {
                        if (!empty($row['legal_name'])) {
                            return (string) $row['legal_name'];
                        }
                        if (!empty($row['brand_name'])) {
                            return (string) $row['brand_name'];
                        }
                    }
                }
            } catch (\Throwable $e) { /* ignore */ }
        }

        return 'Efactor EMS';
    }

    /**
     * Minimal enterprise signature block:
     *   Signed by:
     *   [Signer Name]
     *   Digital sign
     */
    private function buildApproverNameStampStream($font, $pageWidth, $pageHeight, $signatureText, $signerName, $role, $company, $signedAtText, $cert, $shortHash)
    {
        $boxW = 168;
        $boxH = 46;
        $x = max(28, (float) $pageWidth - $boxW - 28);
        $y = 28;

        $sigLine = $signatureText !== '' ? $signatureText : $signerName;
        if ($sigLine === '') { $sigLine = 'Authorized Signatory'; }
        if (strlen($sigLine) > 28) { $sigLine = substr($sigLine, 0, 25) . '...'; }

        $stream = "q\n";
        // Soft label
        $stream .= "0.42 0.46 0.52 rg\nBT\n/" . $font . " 7 Tf\n";
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $x) . ' ' . sprintf('%.2F', $y + 34) . " Tm (" . $this->pdfEscape('Signed by:') . ") Tj\n";

        // Signer name — primary plain text
        $stream .= "0.07 0.10 0.16 rg\n/" . $font . " 12 Tf\n";
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $x) . ' ' . sprintf('%.2F', $y + 18) . " Tm (" . $this->pdfEscape($sigLine) . ") Tj\n";
        $stream .= "ET\n";

        // Thin rule under name
        $stream .= "0.70 0.74 0.80 RG\n0.55 w\n";
        $stream .= sprintf('%.2F %.2F m %.2F %.2F l S' . "\n", $x, $y + 12, $x + $boxW, $y + 12);

        // Tiny check icon + “Digital sign”
        $stream .= "0.45 0.50 0.58 RG\n0.9 w\n";
        $stream .= sprintf('%.2F %.2F m %.2F %.2F l %.2F %.2F l S' . "\n", $x, $y + 3.2, $x + 2.2, $y + 1.0, $x + 5.5, $y + 5.2);
        $stream .= "0.55 0.59 0.66 rg\nBT\n/" . $font . " 5.5 Tf\n";
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $x + 8) . ' ' . sprintf('%.2F', $y + 1.5) . " Tm (" . $this->pdfEscape('Digital sign') . ") Tj\n";
        $stream .= "ET\nQ";
        return $stream;
    }

    /**
     * Company seal-style stamp: round-seal inspired box used on Indian corporate docs.
     */
    private function buildCompanySealStampStream($font, $pageWidth, $pageHeight, $company, $signerName, $role, $signedAtText, $cert, $shortHash)
    {
        $boxW = 168;
        $boxH = 168;
        $x = max(24, (float) $pageWidth - $boxW - 24);
        $y = 24;
        $cx = $x + ($boxW / 2);
        $cy = $y + ($boxH / 2);
        $rOuter = 74;
        $rInner = 58;

        $companyShort = $company !== '' ? strtoupper($company) : 'COMPANY';
        if (strlen($companyShort) > 22) { $companyShort = substr($companyShort, 0, 19) . '...'; }
        $signerShort = $signerName !== '' ? $signerName : 'Authorized Signatory';
        if (strlen($signerShort) > 22) { $signerShort = substr($signerShort, 0, 19) . '...'; }
        $roleShort = $role !== '' ? $role : 'Authorized Signatory';
        if (strlen($roleShort) > 24) { $roleShort = substr($roleShort, 0, 21) . '...'; }

        // Approximate circle with many short line segments (no bezier dependency).
        $circle = function ($radius, $strokeRgb, $width) use ($cx, $cy) {
            $parts = '';
            $parts .= $strokeRgb . " RG\n" . $width . " w\n";
            $steps = 48;
            for ($i = 0; $i <= $steps; $i++) {
                $a = ($i / $steps) * 2 * M_PI;
                $px = $cx + ($radius * cos($a));
                $py = $cy + ($radius * sin($a));
                $parts .= sprintf('%.2F %.2F %s ', $px, $py, $i === 0 ? 'm' : 'l');
            }
            $parts .= "S\n";
            return $parts;
        };

        $stream = "q\n";
        $stream .= "0.98 0.99 1.00 rg\n0.15 0.35 0.65 RG\n1.1 w\n";
        $stream .= sprintf('%.2F %.2F %.2F %.2F re B' . "\n", $x, $y, $boxW, $boxH);
        $stream .= $circle($rOuter, '0.12 0.30 0.58', '1.6');
        $stream .= $circle($rInner, '0.12 0.30 0.58', '0.9');

        $stream .= "BT\n0.12 0.30 0.58 rg\n/" . $font . " 7 Tf\n";
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $cx - 46) . ' ' . sprintf('%.2F', $cy + 34) . " Tm (" . $this->pdfEscape('FOR') . ") Tj\n";
        $stream .= "/" . $font . " 8.5 Tf\n";
        $companyWidthGuess = strlen($companyShort) * 4.2;
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $cx - ($companyWidthGuess / 2)) . ' ' . sprintf('%.2F', $cy + 18) . " Tm (" . $this->pdfEscape($companyShort) . ") Tj\n";

        $stream .= "0.08 0.12 0.20 rg\n/" . $font . " 9.5 Tf\n";
        $nameWidthGuess = strlen($signerShort) * 4.6;
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $cx - ($nameWidthGuess / 2)) . ' ' . sprintf('%.2F', $cy - 2) . " Tm (" . $this->pdfEscape($signerShort) . ") Tj\n";

        $stream .= "0.25 0.32 0.45 rg\n/" . $font . " 6 Tf\n";
        $roleWidthGuess = strlen($roleShort) * 3.4;
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $cx - ($roleWidthGuess / 2)) . ' ' . sprintf('%.2F', $cy - 16) . " Tm (" . $this->pdfEscape($roleShort) . ") Tj\n";
        $stream .= "/" . $font . " 5.2 Tf\n";
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $cx - 40) . ' ' . sprintf('%.2F', $cy - 30) . " Tm (" . $this->pdfEscape($signedAtText) . ") Tj\n";
        $stream .= '1 0 0 1 ' . sprintf('%.2F', $cx - 36) . ' ' . sprintf('%.2F', $cy - 40) . " Tm (" . $this->pdfEscape(substr($cert, 0, 18)) . ") Tj\n";
        $stream .= "ET\nQ";
        return $stream;
    }

    private function buildSignedHtml(array $doc, array $request, array $profile, array $payload, $hashBefore, $signedAt)
    {
        $title = htmlspecialchars((string) ($doc['document_title'] ?? $doc['title'] ?? $doc['file_name'] ?? 'Document'), ENT_QUOTES, 'UTF-8');
        $docNo = htmlspecialchars((string) ($doc['document_no'] ?? ('DOC-' . ($doc['id'] ?? ''))), ENT_QUOTES, 'UTF-8');
        $signer = htmlspecialchars((string) ($profile['user_name'] ?? $this->currentUserName()), ENT_QUOTES, 'UTF-8');
        $role = htmlspecialchars((string) ($profile['user_role'] ?? 'Authorized Signer'), ENT_QUOTES, 'UTF-8');
        $sourcePath = htmlspecialchars((string) ($doc['file_path'] ?? ''), ENT_QUOTES, 'UTF-8');
        $hashBeforeEsc = htmlspecialchars((string) $hashBefore, ENT_QUOTES, 'UTF-8');
        $consent = htmlspecialchars((string) ($payload['consent_text'] ?? 'I agree to electronically sign this document.'), ENT_QUOTES, 'UTF-8');
        $ip = htmlspecialchars($this->requestIpAddress(), ENT_QUOTES, 'UTF-8');
        $ua = htmlspecialchars(substr($this->requestUserAgent(), 0, 180), ENT_QUOTES, 'UTF-8');
        $sigUrl = '';
        if (!empty($profile['signature_image_path'])) {
            $absolute = $this->resolveDmsAbsolutePath((string) $profile['signature_image_path']);
            if ($absolute !== '' && is_file($absolute)) {
                $ext = strtolower(pathinfo($absolute, PATHINFO_EXTENSION));
                $mime = $ext === 'jpg' || $ext === 'jpeg' ? 'image/jpeg' : ($ext === 'svg' ? 'image/svg+xml' : 'image/png');
                $sigUrl = 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absolute));
            }
        }
        $sigImg = $sigUrl !== '' ? '<img src="' . $sigUrl . '" alt="Signature" style="height:64px;max-width:260px;object-fit:contain;margin:4px 0 6px;">' : '<div style="font-family:Georgia,serif;font-size:32px;margin:10px 0;">' . $signer . '</div>';

        return '<!doctype html><html><head><meta charset="utf-8"><style>body{font-family:Arial,Helvetica,sans-serif;color:#111827;margin:0;padding:42px;background:#fff}.doc{max-width:760px;margin:0 auto}.head{border-bottom:1px solid #d7dce5;padding-bottom:16px;margin-bottom:26px}.label{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:#64748b}.value{font-size:13px;font-weight:700;word-break:break-all}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin:18px 0}.box{border:1px solid #e5e7eb;border-radius:8px;padding:12px}.stamp{margin-top:28px;border:2px solid #111827;border-radius:10px;padding:18px;background:#f8fafc}.hash{font-family:Consolas,monospace;font-size:10px;line-height:1.4}.note{font-size:12px;color:#475569;line-height:1.6}.watermark{position:fixed;top:48%;left:18%;font-size:72px;color:#e5e7eb;transform:rotate(-24deg);z-index:-1}</style></head><body><div class="watermark">SIGNED</div><div class="doc"><div class="head"><div class="label">Internal ERP E-Sign</div><h1>Signed Document Evidence</h1><p class="note">This signed version records the signer stamp, consent, audit evidence, and source document identity. The original file remains preserved in the previous version history.</p></div><div class="grid"><div class="box"><div class="label">Document</div><div class="value">' . $title . '</div></div><div class="box"><div class="label">Document No</div><div class="value">' . $docNo . '</div></div><div class="box"><div class="label">Source File</div><div class="value">' . $sourcePath . '</div></div><div class="box"><div class="label">Signed At</div><div class="value">' . htmlspecialchars((string) $signedAt, ENT_QUOTES, 'UTF-8') . '</div></div></div><div class="stamp"><div class="label">Digitally signed internally by</div>' . $sigImg . '<div class="value">' . $signer . '</div><div class="note">Role: ' . $role . '<br>Method: Internal ERP E-Sign · Consent captured · Session/OTP evidence retained</div></div><div class="grid"><div class="box"><div class="label">Consent</div><div class="note">' . $consent . '</div></div><div class="box"><div class="label">IP / Device</div><div class="note">' . $ip . '<br>' . $ua . '</div></div></div><div class="box"><div class="label">Source Document SHA-256 Before Signing</div><div class="value hash">' . $hashBeforeEsc . '</div></div><p class="note">This is an internal ERP e-sign evidence version. For DSC/Aadhaar/eIDAS-level legal signing, integrate an approved external signing provider later.</p></div></body></html>';
    }

    private function writeSimplePdf($absolutePath, $title, $html)
    {
        $html = preg_replace('/<style\b[^>]*>.*?<\/style>/is', '', (string) $html);
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', (string) $html);
        $text = html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>/i', "\n", (string) $html)), ENT_QUOTES, 'UTF-8');
        $text = preg_replace('/[ \t]+/', ' ', $text);
        $text = preg_replace('/\n{3,}/', "\n\n", $text);
        $lines = array();
        $lines[] = (string) $title;
        $lines[] = str_repeat('=', min(72, max(8, strlen((string) $title))));
        foreach (explode("\n", $text) as $line) {
            $line = trim($line);
            if ($line === '') { $lines[] = ''; continue; }
            $chunks = str_split($line, 92);
            foreach ($chunks as $chunk) { $lines[] = $chunk; }
        }
        $pages = array_chunk($lines, 46);
        $this->writePdfObjects($absolutePath, $pages);
    }

    private function writePdfObjects($absolutePath, array $pages)
    {
        if (empty($pages)) { $pages = array(array('Signed Document')); }
        $objects = array();
        $pagesObjNo = 2;
        $fontObjNo = 3;
        $contentStart = 4;
        $kids = array();
        foreach ($pages as $idx => $lines) {
            $pageObj = $contentStart + ($idx * 2);
            $contentObj = $pageObj + 1;
            $kids[] = $pageObj . ' 0 R';
            $objects[$pageObj] = '<< /Type /Page /Parent ' . $pagesObjNo . ' 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 ' . $fontObjNo . ' 0 R >> >> /Contents ' . $contentObj . ' 0 R >>';
            $stream = $this->pdfPageStream($lines);
            $objects[$contentObj] = '<< /Length ' . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream";
        }
        $objects[1] = '<< /Type /Catalog /Pages ' . $pagesObjNo . ' 0 R >>';
        $objects[$pagesObjNo] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $objects[$fontObjNo] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = array(0);
        foreach ($objects as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= sprintf('%010d 00000 n ', isset($offsets[$i]) ? $offsets[$i] : 0) . "\n";
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        file_put_contents($absolutePath, $pdf);
    }

    private function pdfPageStream(array $lines)
    {
        $y = 800;
        $ops = "BT\n/F1 10 Tf\n14 TL\n";
        foreach ($lines as $line) {
            $ops .= '1 0 0 1 48 ' . $y . ' Tm (' . $this->pdfEscape((string) $line) . ") Tj\n";
            $y -= 15;
        }
        return $ops . "ET";
    }

    private function pdfEscape($text)
    {
        $text = str_replace(array("\r", "\n", "\t"), ' ', (string) $text);
        $text = preg_replace('/[^\x20-\x7E]/', '?', $text);
        return str_replace(array('\\', '(', ')'), array('\\\\', '\\(', '\\)'), $text);
    }

    private function resolveOrCreateSelfRequest($documentId, array $payload, array $doc)
    {
        try {
            $existing = $this->dmsDb()->table('dms_esign_requests')
                ->where('document_id', $documentId)
                ->whereIn('esign_status', array('Pending', 'Pending Approval', 'awaiting_signature'))
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
            if (!empty($existing)) { return $existing; }
        } catch (\Throwable $e) { /* ignore */ }
        $res = $this->requestSignature(array('document_id' => $documentId, 'signer_user_id' => $this->currentUserId(), 'signer_name' => $this->currentUserName(), 'signer_role' => 'Self Signer', 'reason' => 'Self signature request'));
        if (!empty($res['request_id'])) {
            return $this->dmsDb()->table('dms_esign_requests')->where('id', (int) $res['request_id'])->get()->getRowArray() ?: array();
        }
        return array('id' => 0, 'document_id' => $documentId, 'signer_name' => $this->currentUserName());
    }

    private function createSignatureNotification($documentId, $requestId, array $request, array $doc)
    {
        if (!$this->tableExists('dms_notifications')) { return; }
        try {
            $now = $this->nowDateTime();
            $this->dmsDb()->table('dms_notifications')->insert($this->filterExistingColumns('dms_notifications', array(
                'module_name' => 'DMS',
                'target_user_id' => !empty($request['signer_user_id']) ? (int) $request['signer_user_id'] : null,
                'document_id' => (int) $documentId,
                'notification_type' => 'signature_request',
                'title' => 'Document signature requested',
                'message' => 'Please review and sign: ' . (string) ($doc['document_title'] ?? $doc['title'] ?? $doc['file_name'] ?? 'Document'),
                'action_url' => 'dms#document-library',
                'priority' => 'high',
                'status' => 'unread',
                'created_at' => $now,
                'updated_at' => $now,
            )));
        } catch (\Throwable $e) { /* ignore */ }
    }
}
