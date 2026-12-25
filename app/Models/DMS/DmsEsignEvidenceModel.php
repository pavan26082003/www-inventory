<?php

namespace App\Models\Dms;

/**
 * DMS Step 16: Digital Signature / E-Sign Evidence + Certificate Center.
 * PHP 7.4.33 compatible.
 */
class DmsEsignEvidenceModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getEvidenceCenterData()
    {
        return array(
            'stats' => $this->getEvidenceStats(),
            'policies' => $this->getPolicies(),
            'pending_requests' => $this->getSignatureEvidenceRequests(),
            'certificates' => $this->getCertificates(),
            'recent_events' => $this->getRecentEvents(),
            'verification_logs' => $this->getVerificationLogs(),
        );
    }

    /**
     * @return array
     */
    public function getEvidenceStats()
    {
        $stats = array(
            'signed_documents' => 0,
            'evidence_complete' => 0,
            'certificates_valid' => 0,
            'certificates_revoked' => 0,
            'pending_evidence' => 0,
            'verifications_today' => 0,
        );

        try {
            if ($this->tableExists('dms_esign_requests')) {
                $stats['signed_documents'] = (int) $this->dmsDb()->table('dms_esign_requests')->whereIn('esign_status', array('Signed', 'signed'))->countAllResults();
                $stats['pending_evidence'] = (int) $this->dmsDb()->table('dms_esign_requests')->whereIn('evidence_status', array('pending', 'failed'))->countAllResults();
                $stats['evidence_complete'] = (int) $this->dmsDb()->table('dms_esign_requests')->where('evidence_status', 'complete')->countAllResults();
            }
            if ($this->tableExists('dms_esign_certificates')) {
                $stats['certificates_valid'] = (int) $this->dmsDb()->table('dms_esign_certificates')->where('certificate_status', 'valid')->countAllResults();
                $stats['certificates_revoked'] = (int) $this->dmsDb()->table('dms_esign_certificates')->where('certificate_status', 'revoked')->countAllResults();
            }
            if ($this->tableExists('dms_esign_certificate_verifications')) {
                $stats['verifications_today'] = (int) $this->dmsDb()->table('dms_esign_certificate_verifications')
                    ->where('DATE(created_at)', date('Y-m-d'))
                    ->countAllResults();
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::getEvidenceStats failed: ' . $e->getMessage());
        }

        return $stats;
    }

    /**
     * @return array
     */
    public function getPolicies()
    {
        if (!$this->tableExists('dms_esign_policies')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_esign_policies')->orderBy('id', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::getPolicies failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @return array
     */
    public function getSignatureEvidenceRequests()
    {
        if (!$this->tableExists('dms_esign_requests')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_esign_requests e')
                ->select('e.*, d.document_title, d.file_name, d.module_name, d.document_type, d.security_level, d.signature_certificate_no')
                ->join('dms_documents d', 'd.id = e.document_id', 'left')
                ->whereIn('e.esign_status', array('Signed', 'signed', 'Pending', 'Pending Approval', 'awaiting_signature'))
                ->orderBy('e.updated_at', 'DESC')
                ->limit(50)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::getSignatureEvidenceRequests failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @return array
     */
    public function getCertificates()
    {
        if (!$this->tableExists('dms_esign_certificates')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_esign_certificates c')
                ->select('c.*, d.document_title, d.file_name, d.module_name, d.document_type')
                ->join('dms_documents d', 'd.id = c.document_id', 'left')
                ->orderBy('c.issued_at', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::getCertificates failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @return array
     */
    public function getRecentEvents()
    {
        if (!$this->tableExists('dms_esign_events')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_esign_events e')
                ->select('e.*, d.document_title, d.file_name')
                ->join('dms_documents d', 'd.id = e.document_id', 'left')
                ->orderBy('e.created_at', 'DESC')
                ->limit(100)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::getRecentEvents failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @return array
     */
    public function getVerificationLogs()
    {
        if (!$this->tableExists('dms_esign_certificate_verifications')) {
            return array();
        }
        try {
            return $this->dmsDb()->table('dms_esign_certificate_verifications')
                ->orderBy('created_at', 'DESC')
                ->limit(50)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::getVerificationLogs failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param int $documentId
     * @return array
     */
    public function getDocumentEvidence($documentId)
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('events' => array(), 'certificates' => array(), 'hashes' => array(), 'identity' => array());
        }

        $data = array('events' => array(), 'certificates' => array(), 'hashes' => array(), 'identity' => array());
        try {
            if ($this->tableExists('dms_esign_events')) {
                $data['events'] = $this->dmsDb()->table('dms_esign_events')->where('document_id', $documentId)->orderBy('created_at', 'DESC')->limit(20)->get()->getResultArray();
            }
            if ($this->tableExists('dms_esign_certificates')) {
                $data['certificates'] = $this->dmsDb()->table('dms_esign_certificates')->where('document_id', $documentId)->orderBy('issued_at', 'DESC')->limit(10)->get()->getResultArray();
            }
            if ($this->tableExists('dms_document_hashes')) {
                $data['hashes'] = $this->dmsDb()->table('dms_document_hashes')->where('document_id', $documentId)->orderBy('created_at', 'DESC')->limit(10)->get()->getResultArray();
            }
            if ($this->tableExists('dms_esign_identity_evidence')) {
                $data['identity'] = $this->dmsDb()->table('dms_esign_identity_evidence')->where('document_id', $documentId)->orderBy('created_at', 'DESC')->limit(10)->get()->getResultArray();
            }
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::getDocumentEvidence failed: ' . $e->getMessage());
        }
        return $data;
    }

    /**
     * Capture evidence after an e-sign action and generate certificate when policy allows.
     *
     * @param int   $documentId
     * @param array $data
     * @return array
     */
    public function captureSignedDocument($documentId, array $data = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        if (!$this->tableExists('dms_documents')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'dms_documents table is missing. Demo e-sign evidence success is disabled.',
            );
        }

        try {
            $db = $this->dmsDb();
            $now = $this->nowDateTime();
            $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $esignId = (int) ($data['esign_id'] ?? 0);
            if ($esignId <= 0 && $this->tableExists('dms_esign_requests')) {
                $req = $db->table('dms_esign_requests')->where('document_id', $documentId)->orderBy('id', 'DESC')->get()->getRowArray();
                $esignId = (int) ($req['id'] ?? 0);
                $data = array_merge(is_array($req) ? $req : array(), $data);
            }

            $hashBefore = $this->documentIntegrityHash($doc, 'before');
            $evidencePayload = array(
                'document_id' => $documentId,
                'document_title' => (string) ($doc['document_title'] ?? $doc['file_name'] ?? ''),
                'esign_request_id' => $esignId > 0 ? $esignId : null,
                'signer_user_id' => (int) ($data['signer_user_id'] ?? $this->currentUserId()),
                'signer_name' => (string) ($data['signer_name'] ?? $this->currentUserName()),
                'signer_email' => (string) ($data['signer_email'] ?? ''),
                'action' => (string) ($data['action'] ?? 'signed'),
                'ip_address' => $this->requestIpAddress(),
                'user_agent' => $this->requestUserAgent(),
                'auth_method' => (string) ($data['authentication_method'] ?? $data['auth_method'] ?? 'session_otp'),
                'otp_verified' => !empty($data['otp_verified']) ? 1 : 0,
                'consent_captured' => array_key_exists('consent_captured', $data) ? (!empty($data['consent_captured']) ? 1 : 0) : 1,
                'identity_verified' => array_key_exists('identity_verified', $data) ? (!empty($data['identity_verified']) ? 1 : 0) : 1,
                'document_hash_before' => $hashBefore,
                'signed_at' => $now,
            );
            $evidenceHash = hash('sha256', json_encode($evidencePayload, JSON_UNESCAPED_SLASHES) . microtime(true));
            $evidencePayload['document_hash_after'] = $evidenceHash;
            $evidencePayload['event_hash'] = $evidenceHash;
            $eventId = $this->insertEvidenceEvent($evidencePayload);
            $identityId = $this->insertIdentityEvidence($evidencePayload, $data, $evidenceHash);
            $this->insertDocumentHash($documentId, 'pre_signature_sha256', $hashBefore, $doc);
            $this->insertDocumentHash($documentId, 'esign_evidence_sha256', $evidenceHash, $doc);

            $certificate = array('success' => false, 'message' => 'Certificate not generated.');
            $policy = $this->resolvePolicyForDocument($doc);
            if (!empty($policy['auto_generate_certificate'])) {
                $certificate = $this->generateCertificate(array(
                    'document_id' => $documentId,
                    'esign_request_id' => $esignId,
                    'signer_name' => (string) $evidencePayload['signer_name'],
                    'signer_email' => (string) $evidencePayload['signer_email'],
                    'signer_user_id' => (int) $evidencePayload['signer_user_id'],
                    'signature_method' => (string) ($data['signature_method'] ?? $data['esign_method'] ?? $policy['signature_method'] ?? 'internal_esign'),
                    'provider_key' => (string) ($data['provider_key'] ?? $data['provider'] ?? $policy['provider_key'] ?? 'internal_mock'),
                    'document_hash' => $evidenceHash,
                    'evidence_event_id' => $eventId,
                    'identity_evidence_id' => $identityId,
                    'signed_at' => $now,
                    'ip_address' => $this->requestIpAddress(),
                    'user_agent' => $this->requestUserAgent(),
                ));
            }

            $requestUpdate = array(
                'evidence_status' => 'complete',
                'certificate_status' => !empty($certificate['success']) ? 'generated' : 'not_generated',
                'certificate_no' => (string) ($certificate['certificate_no'] ?? ''),
                'certificate_hash' => (string) ($certificate['certificate_hash'] ?? ''),
                'document_hash_before' => $hashBefore,
                'document_hash_after' => $evidenceHash,
                'signed_ip' => $this->requestIpAddress(),
                'signed_user_agent' => $this->requestUserAgent(),
                'consent_captured' => 1,
                'identity_verified' => 1,
                'otp_verified' => !empty($data['otp_verified']) ? 1 : 0,
                'verification_score' => 100,
                'updated_at' => $now,
            );
            if ($esignId > 0 && $this->tableExists('dms_esign_requests')) {
                $db->table('dms_esign_requests')->where('id', $esignId)->update($this->filterExistingColumns('dms_esign_requests', $requestUpdate));
            }

            $docUpdate = array(
                'signature_evidence_status' => 'complete',
                'signature_certificate_no' => (string) ($certificate['certificate_no'] ?? ''),
                'signature_certificate_hash' => (string) ($certificate['certificate_hash'] ?? ''),
                'signed_at' => $now,
                'final_integrity_hash' => $evidenceHash,
                'updated_at' => $now,
            );
            if (!empty($policy['auto_lock_after_signature'])) {
                $docUpdate['locked_after_signature'] = 1;
                $docUpdate['status'] = 'Locked';
                $docUpdate['lifecycle_status'] = 'locked';
                $docUpdate['version_status'] = 'locked';
            }
            $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', $docUpdate));

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'esign_evidence_captured',
                'description' => 'E-sign evidence captured and certificate center updated.',
                'severity' => 'info',
                'created_at' => $now,
            ));

            return array(
                'success' => true,
                'message' => 'E-sign evidence captured.',
                'evidence_hash' => $evidenceHash,
                'event_id' => $eventId,
                'identity_evidence_id' => $identityId,
                'certificate' => $certificate,
            );
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::captureSignedDocument failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to capture e-sign evidence.');
        }
    }

    /**
     * @param array $payload
     * @return array
     */
    public function generateCertificate(array $payload)
    {
        $documentId = (int) ($payload['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        if (!$this->tableExists('dms_esign_certificates')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'E-sign certificate table is missing. Demo certificate success is disabled.',
            );
        }

        try {
            $db = $this->dmsDb();
            $now = $this->nowDateTime();
            $doc = $this->tableExists('dms_documents') ? ($db->table('dms_documents')->where('id', $documentId)->get()->getRowArray() ?: array()) : array();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $existing = $db->table('dms_esign_certificates')
                ->where('document_id', $documentId)
                ->where('certificate_status', 'valid')
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();
            if (!empty($existing) && empty($payload['force_new'])) {
                return array(
                    'success' => true,
                    'message' => 'Existing valid certificate found.',
                    'certificate_no' => (string) ($existing['certificate_no'] ?? ''),
                    'certificate_hash' => (string) ($existing['certificate_hash'] ?? ''),
                    'certificate' => $existing,
                );
            }

            $certificateNo = $this->nextCertificateNo($documentId);
            $docHash = (string) ($payload['document_hash'] ?? $this->documentIntegrityHash($doc, 'certificate'));
            $certificateHash = hash('sha256', json_encode(array(
                'certificate_no' => $certificateNo,
                'document_id' => $documentId,
                'document_hash' => $docHash,
                'signer_name' => (string) ($payload['signer_name'] ?? $this->currentUserName()),
                'signed_at' => (string) ($payload['signed_at'] ?? $now),
                'issued_at' => $now,
            ), JSON_UNESCAPED_SLASHES));

            $html = $this->buildCertificateHtml($certificateNo, $doc, $payload, $certificateHash, $docHash);
            $fileInfo = $this->writeCertificateHtml($certificateNo, $html);

            $row = array(
                'certificate_no' => $certificateNo,
                'document_id' => $documentId,
                'esign_request_id' => !empty($payload['esign_request_id']) ? (int) $payload['esign_request_id'] : null,
                'certificate_type' => 'esign_completion',
                'certificate_status' => 'valid',
                'certificate_hash' => $certificateHash,
                'document_hash' => $docHash,
                'signer_name' => (string) ($payload['signer_name'] ?? $this->currentUserName()),
                'signer_email' => (string) ($payload['signer_email'] ?? ''),
                'signer_user_id' => !empty($payload['signer_user_id']) ? (int) $payload['signer_user_id'] : $this->currentUserId(),
                'signature_method' => (string) ($payload['signature_method'] ?? 'internal_esign'),
                'provider_key' => (string) ($payload['provider_key'] ?? 'internal_mock'),
                'signed_at' => (string) ($payload['signed_at'] ?? $now),
                'issued_at' => $now,
                'ip_address' => (string) ($payload['ip_address'] ?? $this->requestIpAddress()),
                'user_agent' => (string) ($payload['user_agent'] ?? $this->requestUserAgent()),
                'certificate_path' => (string) ($fileInfo['path'] ?? ''),
                'certificate_public_url' => (string) ($fileInfo['url'] ?? ''),
                'evidence_event_id' => !empty($payload['evidence_event_id']) ? (int) $payload['evidence_event_id'] : null,
                'evidence_json' => json_encode($payload, JSON_UNESCAPED_SLASHES),
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $now,
                'updated_at' => $now,
            );

            $db->table('dms_esign_certificates')->insert($this->filterExistingColumns('dms_esign_certificates', $row));
            $certificateId = (int) $db->insertID();

            if ($this->tableExists('dms_documents')) {
                $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array(
                    'signature_evidence_status' => 'complete',
                    'signature_certificate_no' => $certificateNo,
                    'signature_certificate_hash' => $certificateHash,
                    'final_integrity_hash' => $docHash,
                    'updated_at' => $now,
                )));
            }
            if (!empty($payload['esign_request_id']) && $this->tableExists('dms_esign_requests')) {
                $db->table('dms_esign_requests')->where('id', (int) $payload['esign_request_id'])->update($this->filterExistingColumns('dms_esign_requests', array(
                    'certificate_status' => 'generated',
                    'certificate_no' => $certificateNo,
                    'certificate_hash' => $certificateHash,
                    'document_hash_after' => $docHash,
                    'updated_at' => $now,
                )));
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'esign_certificate_generated',
                'description' => 'E-sign completion certificate generated: ' . $certificateNo,
                'severity' => 'info',
                'created_at' => $now,
            ));

            return array(
                'success' => true,
                'message' => 'Certificate generated.',
                'certificate_id' => $certificateId,
                'certificate_no' => $certificateNo,
                'certificate_hash' => $certificateHash,
                'certificate_path' => (string) ($fileInfo['path'] ?? ''),
                'certificate_public_url' => (string) ($fileInfo['url'] ?? ''),
            );
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::generateCertificate failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to generate certificate.');
        }
    }

    /**
     * @param array $payload
     * @return array
     */
    public function verifyCertificate(array $payload)
    {
        $certificateNo = trim((string) ($payload['certificate_no'] ?? ''));
        $certificateHash = trim((string) ($payload['certificate_hash'] ?? ''));
        if ($certificateNo === '' && $certificateHash === '') {
            return array('success' => false, 'message' => 'Certificate number or hash is required.');
        }

        $status = 'not_found';
        $message = 'Certificate not found.';
        $cert = array();
        try {
            if ($this->tableExists('dms_esign_certificates')) {
                $builder = $this->dmsDb()->table('dms_esign_certificates');
                if ($certificateNo !== '') {
                    $builder->where('certificate_no', $certificateNo);
                }
                if ($certificateHash !== '') {
                    $builder->where('certificate_hash', $certificateHash);
                }
                $cert = $builder->orderBy('id', 'DESC')->get()->getRowArray() ?: array();
                if (!empty($cert)) {
                    if ((string) ($cert['certificate_status'] ?? '') === 'revoked') {
                        $status = 'revoked';
                        $message = 'Certificate was revoked.';
                    } elseif ($certificateHash !== '' && hash_equals((string) ($cert['certificate_hash'] ?? ''), $certificateHash) === false) {
                        $status = 'mismatch';
                        $message = 'Certificate hash mismatch.';
                    } else {
                        $status = 'valid';
                        $message = 'Certificate is valid.';
                    }
                }
            }
            $this->logCertificateVerification($cert, $certificateNo, $certificateHash, $status, $message, $payload);
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::verifyCertificate failed: ' . $e->getMessage());
            $status = 'error';
            $message = 'Verification failed.';
        }

        return array('success' => true, 'status' => $status, 'message' => $message, 'certificate' => $cert);
    }

    /**
     * @param array $payload
     * @return array
     */
    public function revokeCertificate(array $payload)
    {
        $certificateId = (int) ($payload['certificate_id'] ?? 0);
        $certificateNo = trim((string) ($payload['certificate_no'] ?? ''));
        $reason = trim((string) ($payload['reason'] ?? 'Revoked by DMS admin'));
        if ($certificateId <= 0 && $certificateNo === '') {
            return array('success' => false, 'message' => 'Certificate ID or certificate number is required.');
        }
        if (!$this->tableExists('dms_esign_certificates')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'E-sign certificate table is missing. Demo revoke success is disabled.',
            );
        }

        try {
            $db = $this->dmsDb();
            $builder = $db->table('dms_esign_certificates');
            if ($certificateId > 0) {
                $builder->where('id', $certificateId);
            } else {
                $builder->where('certificate_no', $certificateNo);
            }
            $cert = $builder->get()->getRowArray();
            if (empty($cert)) {
                return array('success' => false, 'message' => 'Certificate not found.');
            }
            $now = $this->nowDateTime();
            $update = array(
                'certificate_status' => 'revoked',
                'revoked_at' => $now,
                'revoked_by' => $this->currentUserId(),
                'revoked_by_name' => $this->currentUserName(),
                'revocation_reason' => $reason,
                'updated_at' => $now,
            );
            $db->table('dms_esign_certificates')->where('id', (int) $cert['id'])->update($this->filterExistingColumns('dms_esign_certificates', $update));

            $documentId = (int) ($cert['document_id'] ?? 0);
            if ($documentId > 0 && $this->tableExists('dms_documents')) {
                $db->table('dms_documents')->where('id', $documentId)->update($this->filterExistingColumns('dms_documents', array(
                    'signature_evidence_status' => 'certificate_revoked',
                    'updated_at' => $now,
                )));
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId > 0 ? $documentId : null,
                'action' => 'esign_certificate_revoked',
                'description' => 'E-sign certificate revoked: ' . (string) ($cert['certificate_no'] ?? '') . '. Reason: ' . $reason,
                'severity' => 'warning',
                'created_at' => $now,
            ));

            return array('success' => true, 'message' => 'Certificate revoked.', 'certificate_no' => (string) ($cert['certificate_no'] ?? ''));
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::revokeCertificate failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to revoke certificate.');
        }
    }

    /**
     * @param array $payload
     * @return array
     */
    public function rebuildDocumentEvidence(array $payload)
    {
        $documentId = (int) ($payload['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        return $this->captureSignedDocument($documentId, array_merge($payload, array('action' => 'evidence_rebuilt')));
    }

    /**
     * @param string $certificateNo
     * @return array
     */
    public function getCertificateForDisplay($certificateNo)
    {
        $certificateNo = trim((string) $certificateNo);
        if ($certificateNo === '' || !$this->tableExists('dms_esign_certificates')) {
            return array();
        }
        try {
            $row = $this->dmsDb()->table('dms_esign_certificates c')
                ->select('c.*, d.document_title, d.file_name, d.module_name, d.document_type, d.document_no')
                ->join('dms_documents d', 'd.id = c.document_id', 'left')
                ->where('c.certificate_no', $certificateNo)
                ->get()
                ->getRowArray();
            return is_array($row) ? $row : array();
        } catch (\Throwable $e) {
            log_message('error', 'DmsEsignEvidenceModel::getCertificateForDisplay failed: ' . $e->getMessage());
            return array();
        }
    }

    /**
     * @param array $doc
     * @return array
     */
    private function resolvePolicyForDocument(array $doc)
    {
        $default = array('auto_generate_certificate' => 1, 'auto_lock_after_signature' => 0, 'signature_method' => 'internal_esign', 'provider_key' => 'internal_mock');
        if (!$this->tableExists('dms_esign_policies')) {
            return $default;
        }
        try {
            $scope = strtolower((string) ($doc['document_scope'] ?? ''));
            $security = strtolower((string) ($doc['security_level'] ?? ''));
            $row = $this->dmsDb()->table('dms_esign_policies')
                ->where('status', 'active')
                ->groupStart()
                    ->where('applies_to_document_scope', $scope)
                    ->orWhere('applies_to_document_scope', 'all')
                ->groupEnd()
                ->groupStart()
                    ->where('applies_to_security_level', $security)
                    ->orWhere('applies_to_security_level', 'all')
                ->groupEnd()
                ->orderBy('applies_to_security_level = "all"', 'ASC', false)
                ->orderBy('applies_to_document_scope = "all"', 'ASC', false)
                ->orderBy('id', 'ASC')
                ->get()
                ->getRowArray();
            return !empty($row) ? array_merge($default, $row) : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * @param array  $doc
     * @param string $salt
     * @return string
     */
    private function documentIntegrityHash(array $doc, $salt = '')
    {
        $path = (string) ($doc['file_path'] ?? $doc['generated_html_path'] ?? $doc['generated_pdf_path'] ?? '');
        $absolute = $this->resolveDmsAbsolutePath($path);
        if ($absolute !== '' && is_file($absolute)) {
            return hash_file('sha256', $absolute);
        }
        return hash('sha256', json_encode(array(
            'id' => (int) ($doc['id'] ?? 0),
            'title' => (string) ($doc['document_title'] ?? $doc['file_name'] ?? ''),
            'file_path' => $path,
            'file_hash' => (string) ($doc['file_hash'] ?? ''),
            'updated_at' => (string) ($doc['updated_at'] ?? ''),
            'salt' => $salt,
        ), JSON_UNESCAPED_SLASHES));
    }

    /**
     * @param array $payload
     * @return int
     */
    private function insertEvidenceEvent(array $payload)
    {
        if (!$this->tableExists('dms_esign_events')) {
            return 0;
        }
        try {
            $last = $this->dmsDb()->table('dms_esign_events')->select('event_hash')->orderBy('id', 'DESC')->limit(1)->get()->getRowArray();
            $previous = (string) ($last['event_hash'] ?? '');
            $row = array(
                'document_id' => (int) $payload['document_id'],
                'esign_request_id' => !empty($payload['esign_request_id']) ? (int) $payload['esign_request_id'] : null,
                'signer_user_id' => !empty($payload['signer_user_id']) ? (int) $payload['signer_user_id'] : null,
                'signer_name' => (string) ($payload['signer_name'] ?? ''),
                'signer_email' => (string) ($payload['signer_email'] ?? ''),
                'action' => (string) ($payload['action'] ?? 'signed'),
                'event_title' => 'E-sign evidence captured',
                'event_description' => 'Identity, consent, IP, device, and document hash evidence captured.',
                'ip_address' => (string) ($payload['ip_address'] ?? ''),
                'user_agent' => (string) ($payload['user_agent'] ?? ''),
                'auth_method' => (string) ($payload['auth_method'] ?? ''),
                'otp_verified' => !empty($payload['otp_verified']) ? 1 : 0,
                'consent_captured' => !empty($payload['consent_captured']) ? 1 : 0,
                'identity_verified' => !empty($payload['identity_verified']) ? 1 : 0,
                'document_hash_before' => (string) ($payload['document_hash_before'] ?? ''),
                'document_hash_after' => (string) ($payload['document_hash_after'] ?? ''),
                'event_hash' => (string) ($payload['event_hash'] ?? ''),
                'previous_event_hash' => $previous !== '' ? $previous : null,
                'evidence_json' => json_encode($payload, JSON_UNESCAPED_SLASHES),
                'created_at' => $this->nowDateTime(),
            );
            $this->dmsDb()->table('dms_esign_events')->insert($this->filterExistingColumns('dms_esign_events', $row));
            return (int) $this->dmsDb()->insertID();
        } catch (\Throwable $e) {
            log_message('error', 'DMS insertEvidenceEvent failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * @param array $payload
     * @param array $data
     * @param string $evidenceHash
     * @return int
     */
    private function insertIdentityEvidence(array $payload, array $data, $evidenceHash)
    {
        if (!$this->tableExists('dms_esign_identity_evidence')) {
            return 0;
        }
        try {
            $row = array(
                'document_id' => (int) $payload['document_id'],
                'esign_request_id' => !empty($payload['esign_request_id']) ? (int) $payload['esign_request_id'] : null,
                'signer_user_id' => !empty($payload['signer_user_id']) ? (int) $payload['signer_user_id'] : null,
                'signer_name' => (string) ($payload['signer_name'] ?? ''),
                'signer_email' => (string) ($payload['signer_email'] ?? ''),
                'signer_mobile' => (string) ($data['signer_mobile'] ?? ''),
                'signer_role' => (string) ($data['signer_role'] ?? $data['signer_type'] ?? ''),
                'signer_organization' => (string) ($data['signer_organization'] ?? ''),
                'identity_method' => (string) ($payload['auth_method'] ?? 'session_otp'),
                'identity_provider' => (string) ($data['provider_key'] ?? $data['provider'] ?? 'internal_mock'),
                'verification_status' => 'verified',
                'verification_score' => 100,
                'otp_verified' => !empty($payload['otp_verified']) ? 1 : 0,
                'consent_text' => (string) ($data['consent_text'] ?? 'I agree to electronically sign this document and understand that evidence will be retained for audit.'),
                'consent_captured' => !empty($payload['consent_captured']) ? 1 : 0,
                'ip_address' => (string) ($payload['ip_address'] ?? ''),
                'user_agent' => (string) ($payload['user_agent'] ?? ''),
                'evidence_hash' => (string) $evidenceHash,
                'evidence_json' => json_encode(array('payload' => $payload, 'data' => $data), JSON_UNESCAPED_SLASHES),
                'verified_at' => $this->nowDateTime(),
                'created_at' => $this->nowDateTime(),
            );
            $this->dmsDb()->table('dms_esign_identity_evidence')->insert($this->filterExistingColumns('dms_esign_identity_evidence', $row));
            return (int) $this->dmsDb()->insertID();
        } catch (\Throwable $e) {
            log_message('error', 'DMS insertIdentityEvidence failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * @param int    $documentId
     * @param string $hashType
     * @param string $hashValue
     * @param array  $doc
     * @return int
     */
    private function insertDocumentHash($documentId, $hashType, $hashValue, array $doc)
    {
        if (!$this->tableExists('dms_document_hashes') || $hashValue === '') {
            return 0;
        }
        try {
            $path = (string) ($doc['file_path'] ?? $doc['generated_html_path'] ?? $doc['generated_pdf_path'] ?? '');
            $absolute = $this->resolveDmsAbsolutePath($path);
            $row = array(
                'document_id' => (int) $documentId,
                'hash_type' => (string) $hashType,
                'hash_value' => (string) $hashValue,
                'source_path' => $path,
                'source_size_bytes' => ($absolute !== '' && is_file($absolute)) ? (int) filesize($absolute) : null,
                'hash_status' => 'active',
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $this->nowDateTime(),
            );
            $this->dmsDb()->table('dms_document_hashes')->insert($this->filterExistingColumns('dms_document_hashes', $row));
            return (int) $this->dmsDb()->insertID();
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * @param int $documentId
     * @return string
     */
    private function nextCertificateNo($documentId)
    {
        return 'DMS-CERT-' . date('Ymd') . '-' . str_pad((string) ((int) $documentId), 5, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(sha1(microtime(true) . mt_rand()), 0, 5));
    }

    /**
     * @param string $certificateNo
     * @param array  $doc
     * @param array  $payload
     * @param string $certificateHash
     * @param string $docHash
     * @return string
     */
    private function buildCertificateHtml($certificateNo, array $doc, array $payload, $certificateHash, $docHash)
    {
        $title = htmlspecialchars((string) ($doc['document_title'] ?? $doc['file_name'] ?? 'Document'), ENT_QUOTES, 'UTF-8');
        $signer = htmlspecialchars((string) ($payload['signer_name'] ?? $this->currentUserName()), ENT_QUOTES, 'UTF-8');
        $email = htmlspecialchars((string) ($payload['signer_email'] ?? ''), ENT_QUOTES, 'UTF-8');
        $module = htmlspecialchars((string) ($doc['module_name'] ?? 'DMS'), ENT_QUOTES, 'UTF-8');
        $method = htmlspecialchars((string) ($payload['signature_method'] ?? 'internal_esign'), ENT_QUOTES, 'UTF-8');
        $provider = htmlspecialchars((string) ($payload['provider_key'] ?? 'internal_mock'), ENT_QUOTES, 'UTF-8');
        $signedAt = htmlspecialchars((string) ($payload['signed_at'] ?? $this->nowDateTime()), ENT_QUOTES, 'UTF-8');
        $ip = htmlspecialchars((string) ($payload['ip_address'] ?? $this->requestIpAddress()), ENT_QUOTES, 'UTF-8');
        $ua = htmlspecialchars(substr((string) ($payload['user_agent'] ?? $this->requestUserAgent()), 0, 220), ENT_QUOTES, 'UTF-8');
        $certHashEsc = htmlspecialchars((string) $certificateHash, ENT_QUOTES, 'UTF-8');
        $docHashEsc = htmlspecialchars((string) $docHash, ENT_QUOTES, 'UTF-8');
        $certNoEsc = htmlspecialchars((string) $certificateNo, ENT_QUOTES, 'UTF-8');
        $issuedAt = htmlspecialchars($this->nowDateTime(), ENT_QUOTES, 'UTF-8');

        return '<!doctype html><html><head><meta charset="utf-8"><title>E-Sign Certificate ' . $certNoEsc . '</title>'
            . '<style>body{font-family:Arial,Helvetica,sans-serif;background:#f5f7fb;margin:0;padding:32px;color:#111827}.cert{max-width:920px;margin:0 auto;background:#fff;border:1px solid #d7dce5;border-radius:8px;padding:34px;box-shadow:0 10px 30px rgba(15,23,42,.08)}.head{border-bottom:2px solid #111827;padding-bottom:18px;margin-bottom:24px}.label{font-size:11px;text-transform:uppercase;letter-spacing:.08em;color:#6b7280}.value{font-size:14px;font-weight:700;color:#111827;word-break:break-all}.grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin:22px 0}.box{border:1px solid #e5e7eb;border-radius:8px;padding:14px}.hash{font-family:Consolas,monospace;font-size:11px;line-height:1.4}.seal{margin-top:28px;padding:16px;border:1px dashed #9ca3af;border-radius:8px;background:#f9fafb}.footer{font-size:11px;color:#6b7280;margin-top:22px}</style></head><body><div class="cert">'
            . '<div class="head"><div class="label">Document Management System</div><h1>Certificate of E-Sign Completion</h1><p>This certificate records the signature evidence captured for the document below.</p></div>'
            . '<div class="grid"><div class="box"><div class="label">Certificate No</div><div class="value">' . $certNoEsc . '</div></div><div class="box"><div class="label">Issued At</div><div class="value">' . $issuedAt . '</div></div>'
            . '<div class="box"><div class="label">Document</div><div class="value">' . $title . '</div></div><div class="box"><div class="label">Module</div><div class="value">' . $module . '</div></div>'
            . '<div class="box"><div class="label">Signer</div><div class="value">' . $signer . '<br>' . $email . '</div></div><div class="box"><div class="label">Signed At</div><div class="value">' . $signedAt . '</div></div>'
            . '<div class="box"><div class="label">Signature Method</div><div class="value">' . $method . '</div></div><div class="box"><div class="label">Provider</div><div class="value">' . $provider . '</div></div>'
            . '<div class="box"><div class="label">IP Address</div><div class="value">' . $ip . '</div></div><div class="box"><div class="label">Device</div><div class="value">' . $ua . '</div></div></div>'
            . '<div class="seal"><div class="label">Certificate Hash</div><div class="value hash">' . $certHashEsc . '</div><br><div class="label">Document / Evidence Hash</div><div class="value hash">' . $docHashEsc . '</div></div>'
            . '<div class="footer">Generated by DMS Certificate Center. Verify this certificate using the certificate number and hash in the DMS E-Sign Evidence tab.</div></div></body></html>';
    }

    /**
     * @param string $certificateNo
     * @param string $html
     * @return array
     */
    private function writeCertificateHtml($certificateNo, $html)
    {
        try {
            $safe = strtolower(preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $certificateNo));
            $relative = $this->buildDmsArtifactRelativePath('certificates/' . date('Ym'), $safe . '.html', array(
                'user_id' => $this->currentUserId(),
                'brand_id' => (int) ($this->currentBrandId() ?: 0),
                'company_id' => (int) ($this->currentBrandId() ?: 0),
            ));
            $absoluteDir = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, dirname($relative));
            if (!is_dir($absoluteDir)) {
                mkdir($absoluteDir, 0755, true);
            }
            $absolute = FCPATH . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            file_put_contents($absolute, $html);
            return array('path' => $relative, 'url' => $this->resolveDmsPublicUrl($relative));
        } catch (\Throwable $e) {
            log_message('error', 'DMS certificate file write failed: ' . $e->getMessage());
            return array('path' => '', 'url' => '');
        }
    }

    /**
     * @param array  $cert
     * @param string $certificateNo
     * @param string $certificateHash
     * @param string $status
     * @param string $message
     * @param array  $payload
     * @return void
     */
    private function logCertificateVerification(array $cert, $certificateNo, $certificateHash, $status, $message, array $payload)
    {
        if (!$this->tableExists('dms_esign_certificate_verifications')) {
            return;
        }
        try {
            $row = array(
                'certificate_id' => !empty($cert['id']) ? (int) $cert['id'] : null,
                'certificate_no' => $certificateNo !== '' ? $certificateNo : (string) ($cert['certificate_no'] ?? ''),
                'certificate_hash' => $certificateHash !== '' ? $certificateHash : (string) ($cert['certificate_hash'] ?? ''),
                'document_id' => !empty($cert['document_id']) ? (int) $cert['document_id'] : null,
                'verification_status' => (string) $status,
                'verification_result' => (string) $message,
                'verified_by' => $this->currentUserId(),
                'verified_by_name' => $this->currentUserName(),
                'verifier_email' => (string) ($payload['verifier_email'] ?? ''),
                'ip_address' => $this->requestIpAddress(),
                'user_agent' => $this->requestUserAgent(),
                'verification_json' => json_encode($payload, JSON_UNESCAPED_SLASHES),
                'created_at' => $this->nowDateTime(),
            );
            $this->dmsDb()->table('dms_esign_certificate_verifications')->insert($this->filterExistingColumns('dms_esign_certificate_verifications', $row));
        } catch (\Throwable $e) {
            log_message('error', 'DMS certificate verification log failed: ' . $e->getMessage());
        }
    }
}
