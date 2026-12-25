<?php

namespace App\Models\Dms;

/**
 * Smart signature routing for DMS uploads.
 * Detects from metadata whether a document needs approval/signature and routes it
 * into Approvals / E-Sign without showing manual Request Sign actions in the library.
 * PHP 7.4.33 compatible.
 */
class DmsSignatureRoutingModel extends DmsBaseModel
{
    /**
     * @param array $metadata
     * @return array
     */
    public function evaluate(array $metadata)
    {
        $meta = $this->normalizeMetadata($metadata);
        $rule = $this->matchDatabaseRule($meta);

        if (!empty($rule)) {
            return $this->decisionFromRule($meta, $rule);
        }

        return $this->fallbackDecision($meta);
    }

    /**
     * Called after upload. Routes only when user consent is present.
     * @param int   $documentId
     * @param array $payload
     * @param array $documentRow
     * @return array
     */
    public function evaluateAndRoute($documentId, array $payload, array $documentRow = array())
    {
        $documentId = (int) $documentId;
        $meta = array_merge($payload, $documentRow);
        $decision = $this->evaluate($meta);
        $decision['document_id'] = $documentId;

        $manualRequest = $this->truthy($payload['request_esign'] ?? $payload['manual_signature_request'] ?? $payload['force_signature_routing'] ?? '0');
        if ($documentId > 0 && $manualRequest && empty($decision['requires_signature'])) {
            $decision = $this->manualDecision($meta, $payload, 'Uploader requested signature manually.');
            $decision['document_id'] = $documentId;
        }

        if ($documentId <= 0 || empty($decision['requires_signature'])) {
            $this->logRoutingDecision($documentId, $decision, 'not_required', false);
            return $decision;
        }

        $consent = $this->truthy($payload['signature_routing_consent'] ?? $payload['auto_signature_routing_consent'] ?? $payload['confirm_signature_routing'] ?? '0');
        $autoDetect = $this->truthy($payload['signature_auto_detect'] ?? '1');

        if (!$autoDetect) {
            $decision['routed'] = false;
            $decision['status'] = 'disabled_by_uploader';
            $decision['message'] = 'Signature routing was not enabled for this upload.';
            $this->logRoutingDecision($documentId, $decision, 'disabled_by_uploader', false);
            return $decision;
        }

        if (!$consent) {
            $decision['routed'] = false;
            $decision['status'] = 'needs_uploader_consent';
            $decision['message'] = 'This document appears to need signature. Uploader confirmation is required before moving it to Approvals.';
            $this->logRoutingDecision($documentId, $decision, 'needs_consent', false);
            return $decision;
        }

        return $this->routeDocumentForSignature($documentId, $decision, $payload, $documentRow, true);
    }

    /**
     * @param int   $documentId
     * @param array $payload
     * @return array
     */
    public function confirmRoute($documentId, array $payload = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'DMS documents table is missing.');
        }

        try {
            $doc = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }
            $decision = $this->evaluate(array_merge($doc, $payload));
            if (empty($decision['requires_signature'])) {
                return array('success' => true, 'message' => 'Signature is not required by current routing rules.', 'signature_routing' => $decision);
            }
            $payload['signature_routing_consent'] = '1';
            return $this->routeDocumentForSignature($documentId, $decision, $payload, $doc, true);
        } catch (\Throwable $e) {
            log_message('error', 'DMS confirm signature route failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to route document for signature.');
        }
    }

    /**
     * Manually sends a document for signature when auto-detection did not catch it.
     * @param int   $documentId
     * @param array $payload
     * @return array
     */
    public function manualRequest($documentId, array $payload = array())
    {
        $documentId = (int) $documentId;
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        if (!$this->tableExists('dms_documents')) {
            return array('success' => false, 'message' => 'DMS documents table is missing.');
        }

        try {
            $doc = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
            if (empty($doc)) {
                return array('success' => false, 'message' => 'Document not found.');
            }

            $payload['signature_routing_consent'] = '1';
            $payload['manual_signature_request'] = '1';
            $reason = trim((string) ($payload['reason'] ?? $payload['signature_reason'] ?? 'Manual signature request from Document Library.'));
            $decision = $this->manualDecision(array_merge($doc, $payload), $payload, $reason);
            return $this->routeDocumentForSignature($documentId, $decision, $payload, $doc, true);
        } catch (\Throwable $e) {
            log_message('error', 'DMS manual signature request failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to send document for signature.');
        }
    }

    /**
     * @param int   $documentId
     * @param array $decision
     * @param array $payload
     * @param array $documentRow
     * @param bool  $userConsent
     * @return array
     */
    private function routeDocumentForSignature($documentId, array $decision, array $payload, array $documentRow, $userConsent)
    {
        $documentId = (int) $documentId;
        $now = $this->nowDateTime();
        $db = $this->dmsDb();

        $signer = $this->resolveSigner($decision, $payload, $documentRow);
        $approvalId = 0;
        $signatureResult = array('success' => false, 'message' => 'Signature request was not created.');

        try {
            if (!empty($decision['requires_approval']) && $this->tableExists('dms_approvals')) {
                $existingApproval = $db->table('dms_approvals')
                    ->where('document_id', $documentId)
                    ->whereIn('approval_status', array('Pending Approval', 'Pending Signature', 'In Review', 'pending', 'in_review'))
                    ->get()
                    ->getRowArray();

                if (!empty($existingApproval)) {
                    $approvalId = (int) ($existingApproval['id'] ?? 0);
                } else {
                    $approvalNo = 'APR-SIGN-' . date('Ymd') . '-' . str_pad((string) $documentId, 4, '0', STR_PAD_LEFT);
                    $approval = array(
                        'document_id' => $documentId,
                        'approval_no' => $approvalNo,
                        'approval_stage' => 'Signature Review',
                        'step_type' => 'signature_required',
                        'approver_user_id' => (int) ($signer['user_id'] ?? 0),
                        'approver_name' => (string) ($signer['name'] ?? $signer['role'] ?? 'Authorized Signer'),
                        'approver_role' => (string) ($signer['role'] ?? 'Authorized Signer'),
                        'approval_status' => 'Pending Approval',
                        'comments' => (string) ($decision['reason'] ?? 'Signature required by metadata rule'),
                        'created_by' => $this->currentUserId(),
                        'created_at' => $now,
                        'updated_at' => $now,
                    );
                    $approval = $this->filterExistingColumns('dms_approvals', $approval);
                    $db->table('dms_approvals')->insert($approval);
                    $approvalId = (int) $db->insertID();
                }
            }

            if (class_exists('\\App\\Models\\Dms\\DmsSignatureModel')) {
                $signatureModel = new DmsSignatureModel();
                $signatureResult = $signatureModel->requestSignature(array(
                    'document_id' => $documentId,
                    'signer_user_id' => (int) ($signer['user_id'] ?? 0),
                    'signer_name' => (string) ($signer['name'] ?? ''),
                    'signer_role' => (string) ($signer['role'] ?? 'Authorized Signer'),
                    'signer_email' => (string) ($signer['email'] ?? ''),
                    'signature_placement' => (string) ($payload['signature_placement'] ?? $decision['signature_placement'] ?? 'bottom_right_last_page'),
                    'reason' => (string) ($decision['reason'] ?? 'Signature required by metadata rule'),
                ));
            } elseif ($this->tableExists('dms_esign_requests')) {
                $existingReq = $db->table('dms_esign_requests')
                    ->where('document_id', $documentId)
                    ->whereIn('esign_status', array('Pending', 'Pending Approval', 'awaiting_signature'))
                    ->get()
                    ->getRowArray();
                if (!empty($existingReq)) {
                    $signatureResult = array('success' => true, 'request_id' => (int) ($existingReq['id'] ?? 0), 'message' => 'Existing signature request found.');
                } else {
                    $reqNo = 'ESG-' . date('Ymd') . '-' . strtoupper(substr(hash('sha1', $documentId . microtime(true)), 0, 8));
                    $req = array(
                        'document_id' => $documentId,
                        'esign_no' => $reqNo,
                        'request_no' => $reqNo,
                        'signer_user_id' => (int) ($signer['user_id'] ?? 0),
                        'signer_name' => (string) ($signer['name'] ?? ''),
                        'signer_role' => (string) ($signer['role'] ?? 'Authorized Signer'),
                        'signer_email' => (string) ($signer['email'] ?? ''),
                        'esign_status' => 'Pending',
                        'request_status' => 'pending',
                        'evidence_status' => 'pending',
                        'certificate_status' => 'not_generated',
                        'esign_method' => 'internal_erp_esign',
                        'provider' => 'internal_erp',
                        'reason' => (string) ($decision['reason'] ?? 'Signature required by metadata rule'),
                        'requested_by_user_id' => $this->currentUserId(),
                        'requested_by_name' => $this->currentUserName(),
                        'requested_at' => $now,
                        'created_at' => $now,
                        'updated_at' => $now,
                    );
                    $db->table('dms_esign_requests')->insert($this->filterExistingColumns('dms_esign_requests', $req));
                    $signatureResult = array('success' => true, 'request_id' => (int) $db->insertID(), 'request_no' => $reqNo, 'message' => 'Signature request created.');
                }
            }

            $docUpdate = array(
                'status' => 'In Review',
                'approval_status' => 'pending',
                'esign_status' => 'Pending Signature',
                'workflow_status' => 'in_progress',
                'lifecycle_status' => 'under_review',
                'updated_at' => $now,
            );
            $docUpdate = $this->filterExistingColumns('dms_documents', $docUpdate);
            if (!empty($docUpdate)) {
                $db->table('dms_documents')->where('id', $documentId)->update($docUpdate);
            }

            $this->logRoutingDecision($documentId, $decision, 'routed_to_approvals', $userConsent, array(
                'approval_id' => $approvalId,
                'signature_request_id' => (int) ($signatureResult['request_id'] ?? 0),
                'signer' => $signer,
            ));

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'auto_signature_routed',
                'module_name' => (string) ($documentRow['module_name'] ?? $payload['module_name'] ?? 'DMS'),
                'description' => 'Metadata rule routed document to Approvals for signature. Rule: ' . (string) ($decision['rule_name'] ?? 'Fallback rule'),
                'severity' => 'info',
                'old_value_json' => array('status' => (string) ($documentRow['status'] ?? '')),
                'new_value_json' => array('status' => 'In Review', 'approval_id' => $approvalId, 'signature_request' => $signatureResult, 'decision' => $decision),
                'created_at' => $now,
            ));

            if (method_exists($this, 'notifyWorkflowEvent')) {
                $this->notifyWorkflowEvent('signature_requested', array(
                    'document_id' => $documentId,
                    'title' => 'Signature required',
                    'message' => 'Document routed to Approvals for signature: ' . $this->documentTitle($documentRow),
                    'queue_email' => false,
                ));
            }

            $decision['routed'] = true;
            $decision['status'] = 'routed_to_approvals';
            $decision['approval_id'] = $approvalId;
            $decision['signature_request'] = $signatureResult;
            $decision['signer'] = $signer;
            $decision['message'] = 'Document was moved to Approvals for signature.';
            return $decision;
        } catch (\Throwable $e) {
            log_message('error', 'DMS automatic signature routing failed: ' . $e->getMessage());
            $decision['routed'] = false;
            $decision['status'] = 'routing_failed';
            $decision['message'] = 'Signature was detected, but routing failed.';
            return $decision;
        }
    }

    /** @param array $metadata @return array */
    private function normalizeMetadata(array $metadata)
    {
        $module = (string) ($metadata['module_name'] ?? $metadata['module'] ?? $metadata['source_module'] ?? '');
        $type = (string) ($metadata['document_type'] ?? $metadata['type'] ?? '');
        $title = (string) ($metadata['document_title'] ?? $metadata['title'] ?? $metadata['file_name'] ?? '');
        $recordType = (string) ($metadata['related_record_type'] ?? $metadata['record_type'] ?? $metadata['linked_module'] ?? '');
        $recordNo = (string) ($metadata['related_record_no'] ?? $metadata['linked_record_id'] ?? $metadata['record_no'] ?? '');
        $security = (string) ($metadata['security_level'] ?? $metadata['confidentiality_level'] ?? $metadata['confidentiality'] ?? $metadata['classification'] ?? 'Internal');
        $scope = (string) ($metadata['document_scope'] ?? $metadata['scope'] ?? '');
        $department = (string) ($metadata['department'] ?? $metadata['department_name'] ?? '');

        return array(
            'module_name' => trim($module) !== '' ? trim($module) : 'DMS',
            'document_type' => trim($type) !== '' ? trim($type) : 'General',
            'title' => trim($title),
            'record_type' => trim($recordType),
            'record_no' => trim($recordNo),
            'security_level' => trim($security) !== '' ? trim($security) : 'Internal',
            'document_scope' => trim($scope),
            'department' => trim($department),
            'signature_required_explicit' => $this->truthy($metadata['signature_required'] ?? $metadata['requires_signature'] ?? '0'),
            'approval_required_explicit' => $this->truthy($metadata['approval_required'] ?? $metadata['send_approval'] ?? '0'),
        );
    }

    /** @param array $meta @return array */
    private function matchDatabaseRule(array $meta)
    {
        if (!$this->tableExists('dms_signature_routing_rules') || $this->isTableEmpty('dms_signature_routing_rules')) {
            return array();
        }
        try {
            $rows = $this->dmsDb()->table('dms_signature_routing_rules')
                ->where('status', 'active')
                ->orderBy('priority', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                if ($this->ruleMatches($row, $meta)) {
                    return $row;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS signature rule lookup failed: ' . $e->getMessage());
        }
        return array();
    }

    private function ruleMatches(array $rule, array $meta)
    {
        $checks = array(
            'module_name' => 'module_name',
            'document_type' => 'document_type',
            'security_level' => 'security_level',
            'document_scope' => 'document_scope',
        );
        foreach ($checks as $ruleKey => $metaKey) {
            $value = strtolower(trim((string) ($rule[$ruleKey] ?? '')));
            if ($value === '' || $value === '*' || $value === 'all') {
                continue;
            }
            $actual = strtolower(trim((string) ($meta[$metaKey] ?? '')));
            if ($actual === '') {
                return false;
            }
            if ($actual !== $value && strpos($actual, $value) === false && strpos($value, $actual) === false) {
                return false;
            }
        }
        $keyword = strtolower(trim((string) ($rule['keyword_match'] ?? '')));
        if ($keyword !== '') {
            $hay = strtolower($meta['title'] . ' ' . $meta['document_type'] . ' ' . $meta['record_type']);
            $matches = false;
            foreach (explode(',', $keyword) as $needle) {
                $needle = trim($needle);
                if ($needle !== '' && strpos($hay, $needle) !== false) { $matches = true; break; }
            }
            if (!$matches) { return false; }
        }
        return true;
    }

    private function decisionFromRule(array $meta, array $rule)
    {
        $requiresSignature = $this->truthy($rule['signature_required'] ?? '1');
        $requiresApproval = $this->truthy($rule['approval_required'] ?? '1') || $requiresSignature;
        $signer = $this->defaultSignerForModule($meta['module_name']);
        if (!empty($rule['default_signer_user_id'])) { $signer['user_id'] = (int) $rule['default_signer_user_id']; }
        if (!empty($rule['default_signer_name'])) { $signer['name'] = (string) $rule['default_signer_name']; }
        if (!empty($rule['default_signer_role'])) { $signer['role'] = (string) $rule['default_signer_role']; }
        if (!empty($rule['default_signer_email'])) { $signer['email'] = (string) $rule['default_signer_email']; }

        return array(
            'success' => true,
            'requires_signature' => $requiresSignature,
            'requires_approval' => $requiresApproval,
            'rule_key' => (string) ($rule['rule_key'] ?? ''),
            'rule_name' => (string) ($rule['rule_name'] ?? 'Signature Routing Rule'),
            'reason' => (string) ($rule['reason'] ?? 'Signature required by configured metadata rule'),
            'confidence' => 96,
            'signer' => $signer,
            'signature_placement' => (string) ($rule['signature_placement'] ?? 'bottom_right_last_page'),
            'routed' => false,
            'status' => 'detected',
            'metadata' => $meta,
        );
    }

    private function manualDecision(array $meta, array $payload = array(), $reason = 'Manual signature request')
    {
        $normalized = $this->normalizeMetadata($meta);
        $signer = $this->defaultSignerForModule($normalized['module_name']);
        if (!empty($payload['signer_user_id'])) { $signer['user_id'] = (int) $payload['signer_user_id']; }
        if (!empty($payload['signer_name'])) { $signer['name'] = (string) $payload['signer_name']; }
        if (!empty($payload['signer_role'])) { $signer['role'] = (string) $payload['signer_role']; }
        if (!empty($payload['signer_email'])) { $signer['email'] = (string) $payload['signer_email']; }

        return array(
            'success' => true,
            'requires_signature' => true,
            'requires_approval' => true,
            'rule_key' => 'manual_user_request',
            'rule_name' => 'Manual signature request',
            'reason' => (string) ($reason ?: 'Manual signature request'),
            'confidence' => 100,
            'signer' => $signer,
            'signature_placement' => (string) ($payload['signature_placement'] ?? 'bottom_right_last_page'),
            'routed' => false,
            'status' => 'manual_request',
            'metadata' => $normalized,
        );
    }

    private function fallbackDecision(array $meta)
    {
        $haystack = strtolower($meta['title'] . ' ' . $meta['document_type'] . ' ' . $meta['record_type'] . ' ' . $meta['module_name']);
        $keywords = array(
            'offer letter', 'appointment letter', 'employment agreement', 'employee agreement', 'nda',
            'contract', 'agreement', 'purchase order', 'po ', 'board resolution', 'resolution',
            'approval note', 'payment voucher', 'payment approval', 'asset handover', 'asset disposal',
            'policy acknowledgement', 'authorization', 'undertaking', 'vendor contract', 'customer contract'
        );
        $matched = '';
        foreach ($keywords as $kw) {
            if (strpos($haystack, $kw) !== false) { $matched = $kw; break; }
        }

        $security = strtolower($meta['security_level']);
        $restrictedNeedsApproval = in_array($security, array('restricted', 'confidential', 'highly confidential'), true);
        $requiresSignature = $meta['signature_required_explicit'] || $matched !== '';
        $requiresApproval = $meta['approval_required_explicit'] || $requiresSignature || $restrictedNeedsApproval;

        return array(
            'success' => true,
            'requires_signature' => $requiresSignature,
            'requires_approval' => $requiresApproval,
            'rule_key' => $matched !== '' ? 'fallback_keyword_' . preg_replace('/[^a-z0-9]+/', '_', $matched) : ($restrictedNeedsApproval ? 'fallback_restricted_review' : 'none'),
            'rule_name' => $matched !== '' ? 'Keyword signature detection' : ($restrictedNeedsApproval ? 'Restricted document review' : 'No signature required'),
            'reason' => $matched !== '' ? ('Detected signature keyword: ' . $matched) : ($restrictedNeedsApproval ? 'Restricted/confidential document should be reviewed.' : 'No configured signature rule matched.'),
            'confidence' => $matched !== '' ? 82 : ($restrictedNeedsApproval ? 65 : 20),
            'signer' => $this->defaultSignerForModule($meta['module_name']),
            'signature_placement' => 'bottom_right_last_page',
            'routed' => false,
            'status' => $requiresSignature ? 'detected' : ($requiresApproval ? 'approval_review_only' : 'not_required'),
            'metadata' => $meta,
        );
    }

    private function resolveSigner(array $decision, array $payload, array $doc)
    {
        $signer = isset($decision['signer']) && is_array($decision['signer']) ? $decision['signer'] : $this->defaultSignerForModule((string) ($doc['module_name'] ?? $payload['module_name'] ?? 'DMS'));
        if (!empty($payload['signer_user_id'])) { $signer['user_id'] = (int) $payload['signer_user_id']; }
        if (!empty($payload['signer_name'])) { $signer['name'] = (string) $payload['signer_name']; }
        if (!empty($payload['signer_role'])) { $signer['role'] = (string) $payload['signer_role']; }
        if (!empty($payload['signer_email'])) { $signer['email'] = (string) $payload['signer_email']; }
        if (empty($signer['user_id'])) { $signer['user_id'] = 0; }
        if (empty($signer['role'])) { $signer['role'] = 'DMS Approver'; }
        if (empty($signer['name'])) { $signer['name'] = (string) $signer['role']; }
        if (!isset($signer['email'])) { $signer['email'] = ''; }
        return $signer;
    }

    private function defaultSignerForModule($moduleName)
    {
        $m = strtolower(trim((string) $moduleName));
        $role = 'DMS Admin';
        $name = 'DMS Approver';
        if (strpos($m, 'hr') !== false) { $role = 'HR Manager'; $name = 'HR Manager'; }
        elseif (strpos($m, 'finance') !== false) { $role = 'Finance Manager'; $name = 'Finance Manager'; }
        elseif (strpos($m, 'procurement') !== false) { $role = 'Procurement Manager'; $name = 'Procurement Manager'; }
        elseif (strpos($m, 'inventory') !== false) { $role = 'Inventory Manager'; $name = 'Inventory Manager'; }
        elseif (strpos($m, 'asset') !== false || strpos($m, 'amserp') !== false) { $role = 'Asset Manager'; $name = 'Asset Manager'; }
        elseif (strpos($m, 'legal') !== false) { $role = 'Legal Head'; $name = 'Legal Head'; }
        return array('user_id' => 0, 'name' => $name, 'role' => $role, 'email' => '');
    }

    private function logRoutingDecision($documentId, array $decision, $status, $consent, array $extra = array())
    {
        if (!$this->tableExists('dms_signature_routing_decisions')) { return; }
        try {
            $now = $this->nowDateTime();
            $row = array(
                'document_id' => (int) $documentId,
                'rule_key' => (string) ($decision['rule_key'] ?? ''),
                'rule_name' => (string) ($decision['rule_name'] ?? ''),
                'requires_signature' => !empty($decision['requires_signature']) ? 1 : 0,
                'requires_approval' => !empty($decision['requires_approval']) ? 1 : 0,
                'confidence_score' => (int) ($decision['confidence'] ?? 0),
                'decision_status' => (string) $status,
                'user_consent' => $consent ? 1 : 0,
                'reason' => (string) ($decision['reason'] ?? ''),
                'decision_json' => json_encode(array('decision' => $decision, 'extra' => $extra)),
                'created_by' => $this->currentUserId(),
                'created_by_name' => $this->currentUserName(),
                'created_at' => $now,
                'updated_at' => $now,
            );
            $this->dmsDb()->table('dms_signature_routing_decisions')->insert($this->filterExistingColumns('dms_signature_routing_decisions', $row));
        } catch (\Throwable $e) {
            log_message('error', 'DMS signature routing decision log failed: ' . $e->getMessage());
        }
    }

    private function truthy($value)
    {
        $v = strtolower(trim((string) $value));
        return in_array($v, array('1', 'yes', 'true', 'on', 'required', 'enabled'), true);
    }
}
