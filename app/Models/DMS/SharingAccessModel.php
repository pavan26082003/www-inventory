<?php

namespace App\Models\Dms;

/**
 * DMS Sharing & Access data provider.
 * PHP 7.4.33 compatible.
 */
class SharingAccessModel extends DmsBaseModel
{
    /**
     * @return array
     */
    public function getSharingData()
    {
        return array(
            'source' => $this->hasSharingTables() ? 'database' : 'mock',
            'internal' => $this->getInternalShares(),
            'external' => $this->getExternalShares(),
            'access_requests' => $this->getAccessRequests(),
            'permission_levels' => array('Viewer', 'Commenter', 'Editor', 'Manager'),
            'expiry_options' => array('24 hours', '7 days', '30 days', '90 days', 'No expiry'),
            'share_targets' => array('user', 'role', 'team', 'department', 'module', 'external'),
        );
    }

    /**
     * @return array
     */
    public function getInternalShares()
    {
        if ($this->tableExists('dms_document_shares') && !$this->isTableEmpty('dms_document_shares')) {
            try {
                $builder = $this->dmsDb()->table('dms_document_shares s')
                    ->select('s.*, d.document_title, d.file_name, d.module_name, d.security_level, d.document_scope, d.restricted_access_policy')
                    ->join('dms_documents d', 'd.id = s.document_id', 'left')
                    ->where('s.external_link_enabled', 0);
                $this->scopeBuilderToActorDocuments($builder, 's.document_id');
                $rows = $builder->orderBy('s.created_at', 'DESC')->limit(50)->get()->getResultArray();

                if (!empty($rows)) {
                    $shares = array();
                    foreach ($rows as $row) {
                        $shares[] = $this->formatShareRow($row, false);
                    }
                    return array('source' => 'database', 'shares' => $shares, 'total' => count($shares));
                }
            } catch (\Throwable $e) {
                log_message('error', 'SharingAccessModel::getInternalShares failed: ' . $e->getMessage());
            }
        }

        if ($this->hasAuthenticatedActor()) {
            return array('source' => 'database', 'shares' => array(), 'total' => 0);
        }

        return array(
            'source' => 'mock',
            'total' => 4,
            'shares' => array(
                $this->formatShareRow(array(
                    'id' => 1, 'document_id' => 1, 'title' => 'Q2 Financial Report.pdf',
                    'module_name' => 'Finance', 'shared_with_name' => 'Finance Team',
                    'shared_with_type' => 'department', 'permission' => 'View',
                    'shared_by_name' => 'CFO', 'expires_at' => '', 'status' => 'Active',
                    'created_at' => '2025-06-22 10:00:00',
                ), false),
                $this->formatShareRow(array(
                    'id' => 2, 'document_id' => 3, 'title' => 'Employee Handbook v2.1.pdf',
                    'module_name' => 'HRMS', 'shared_with_name' => 'All Employees',
                    'shared_with_type' => 'group', 'permission' => 'View',
                    'shared_by_name' => 'HR Admin', 'expires_at' => '', 'status' => 'Active',
                    'created_at' => '2025-06-20 14:00:00',
                ), false),
                $this->formatShareRow(array(
                    'id' => 3, 'document_id' => 4, 'title' => 'PO-2025-1456.pdf',
                    'module_name' => 'Procurement', 'shared_with_name' => 'Store Manager',
                    'shared_with_type' => 'user', 'permission' => 'Comment',
                    'shared_by_name' => 'Procurement Lead', 'expires_at' => '2025-07-19',
                    'status' => 'Active', 'created_at' => '2025-06-19 09:00:00',
                ), false),
                $this->formatShareRow(array(
                    'id' => 4, 'document_id' => 5, 'title' => 'Sales Quotation SQ-2025-118.pdf',
                    'module_name' => 'Sales', 'shared_with_name' => 'Sales Managers',
                    'shared_with_type' => 'role', 'permission' => 'Edit',
                    'shared_by_name' => 'Sales Rep', 'expires_at' => '2025-07-18',
                    'status' => 'Active', 'created_at' => '2025-06-18 11:00:00',
                ), false),
            ),
        );
    }

    /**
     * @return array
     */
    public function getExternalShares()
    {
        if ($this->tableExists('dms_document_shares') && !$this->isTableEmpty('dms_document_shares')) {
            try {
                $builder = $this->dmsDb()->table('dms_document_shares s')
                    ->select('s.*, d.document_title, d.file_name, d.module_name, d.security_level, d.document_scope, d.restricted_access_policy')
                    ->join('dms_documents d', 'd.id = s.document_id', 'left')
                    ->where('s.external_link_enabled', 1);
                $this->scopeBuilderToActorDocuments($builder, 's.document_id');
                $rows = $builder->orderBy('s.created_at', 'DESC')->limit(50)->get()->getResultArray();

                if (!empty($rows)) {
                    $shares = array();
                    foreach ($rows as $row) {
                        $shares[] = $this->formatShareRow($row, true);
                    }
                    return array('source' => 'database', 'shares' => $shares, 'total' => count($shares));
                }
            } catch (\Throwable $e) {
                log_message('error', 'SharingAccessModel::getExternalShares failed: ' . $e->getMessage());
            }
        }

        if ($this->hasAuthenticatedActor()) {
            return array('source' => 'database', 'shares' => array(), 'total' => 0);
        }

        return array(
            'source' => 'mock',
            'total' => 3,
            'shares' => array(
                $this->formatShareRow(array(
                    'id' => 10, 'document_id' => 2, 'title' => 'Vendor Contract - ABC Ltd.docx',
                    'module_name' => 'Procurement', 'shared_with_name' => 'director@abcltd.com',
                    'shared_with_email' => 'director@abcltd.com', 'permission' => 'View',
                    'shared_by_name' => 'Procurement Lead', 'expires_at' => '2025-07-21',
                    'status' => 'Active', 'access_code' => 'ABC-7842', 'created_at' => '2025-06-21 16:00:00',
                ), true),
                $this->formatShareRow(array(
                    'id' => 11, 'document_id' => 7, 'title' => 'NDA - Partner Corp.docx',
                    'module_name' => 'Legal', 'shared_with_name' => 'legal@partnercorp.com',
                    'shared_with_email' => 'legal@partnercorp.com', 'permission' => 'View',
                    'shared_by_name' => 'Legal Head', 'expires_at' => '2025-06-30',
                    'status' => 'Active', 'access_code' => 'NDA-3391', 'created_at' => '2025-06-16 10:00:00',
                ), true),
                $this->formatShareRow(array(
                    'id' => 12, 'document_id' => 5, 'title' => 'Sales Quotation SQ-2025-118.pdf',
                    'module_name' => 'Sales', 'shared_with_name' => 'buyer@acmecorp.com',
                    'shared_with_email' => 'buyer@acmecorp.com', 'permission' => 'View',
                    'shared_by_name' => 'Sales Rep', 'expires_at' => '2025-07-15',
                    'status' => 'Expired', 'access_code' => 'SQ-1188', 'created_at' => '2025-06-10 09:00:00',
                ), true),
            ),
        );
    }

    /**
     * @return array
     */
    public function getAccessRequests()
    {
        if ($this->tableExists('dms_access_requests') && !$this->isTableEmpty('dms_access_requests')) {
            try {
                $builder = $this->dmsDb()->table('dms_access_requests r')
                    ->select('r.*, d.document_title, d.file_name, d.module_name')
                    ->join('dms_documents d', 'd.id = r.document_id', 'left')
                    ->whereIn('r.status', array('Pending Approval', 'In Review', 'pending'));
                $this->scopeBuilderToActorDocuments($builder, 'r.document_id');
                $rows = $builder->orderBy('r.requested_at', 'DESC')->limit(30)->get()->getResultArray();

                if (!empty($rows)) {
                    $requests = array();
                    foreach ($rows as $row) {
                        $requests[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'document_id' => (int) ($row['document_id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'module' => (string) ($row['module_name'] ?? ''),
                            'requester_name' => (string) ($row['requester_name'] ?? ''),
                            'requester_email' => (string) ($row['requester_email'] ?? ''),
                            'requested_permission' => (string) ($row['requested_permission'] ?? 'View'),
                            'reason' => (string) ($row['reason'] ?? ''),
                            'status' => (string) ($row['status'] ?? 'Pending Approval'),
                            'requested_at' => (string) ($row['requested_at'] ?? $row['created_at'] ?? ''),
                        );
                    }
                    return array('source' => 'database', 'requests' => $requests, 'total' => count($requests));
                }
            } catch (\Throwable $e) {
                log_message('error', 'SharingAccessModel::getAccessRequests failed: ' . $e->getMessage());
            }
        }

        if ($this->hasAuthenticatedActor()) {
            return array('source' => 'database', 'requests' => array(), 'total' => 0);
        }

        return array(
            'source' => 'mock',
            'total' => 3,
            'requests' => array(
                array(
                    'id' => 1, 'document_id' => 1, 'title' => 'Q2 Financial Report.pdf',
                    'module' => 'Finance', 'requester_name' => 'Audit Intern',
                    'requester_email' => 'audit.intern@company.com', 'requested_permission' => 'View',
                    'reason' => 'Quarterly audit review', 'status' => 'Pending Approval',
                    'requested_at' => '2025-06-22 11:00:00',
                ),
                array(
                    'id' => 2, 'document_id' => 7, 'title' => 'NDA - Partner Corp.docx',
                    'module' => 'Legal', 'requester_name' => 'Sales Manager',
                    'requester_email' => 'sales.mgr@company.com', 'requested_permission' => 'View',
                    'reason' => 'Customer onboarding reference', 'status' => 'In Review',
                    'requested_at' => '2025-06-21 15:30:00',
                ),
                array(
                    'id' => 3, 'document_id' => 4, 'title' => 'PO-2025-1456.pdf',
                    'module' => 'Procurement', 'requester_name' => 'Warehouse Lead',
                    'requester_email' => 'warehouse@company.com', 'requested_permission' => 'Comment',
                    'reason' => 'GRN reconciliation', 'status' => 'Pending Approval',
                    'requested_at' => '2025-06-20 08:45:00',
                ),
            ),
        );
    }

    /**
     * @param array $data
     * @return array
     */
    public function saveShare(array $data)
    {
        $documentId = (int) ($data['document_id'] ?? 0);
        $shareType = (string) ($data['share_type'] ?? 'internal');
        $permission = (string) ($data['permission'] ?? $data['permission_level'] ?? 'Viewer');
        $access = new \App\Services\Dms\DocumentAccessService();
        $permission = ucfirst($access->normalizePermissionLevel($permission));
        // Viewer is strictly view-only: never enable download from the share form.
        if ($permission === 'Viewer') {
            $data['allow_download'] = 0;
        }

        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }

        if (!$this->tableExists('dms_document_shares')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'dms_document_shares table missing. Demo share success is disabled.',
            );
        }

        $docRow = array();
        if ($this->tableExists('dms_documents')) {
            try {
                $docRow = $this->dmsDb()->table('dms_documents')->where('id', $documentId)->get()->getRowArray() ?: array();
            } catch (\Throwable $e) { $docRow = array(); }
        }
        $securityPolicy = $this->getDocumentSecurityPolicy($docRow);
        $isExternalRequested = strtolower($shareType) === 'external' || !empty($data['external_link']) || !empty($data['shared_with_email']);
        $externalPolicy = $isExternalRequested ? $this->externalSharePolicyForDocument($docRow) : array();
        if (!empty($securityPolicy['is_confidential']) && $isExternalRequested && (int) ($docRow['is_external_share_allowed'] ?? 0) === 0) {
            $this->logDocumentSecurityEvent($documentId, 'restricted_external_share_blocked', 'External share blocked for confidential document', 'warning', 'denied', array(
                'permission_key' => 'share',
                'decision' => 'denied',
                'reason' => (string) ($data['share_reason'] ?? $data['message'] ?? ''),
            ));
            return array('success' => false, 'message' => 'External sharing is blocked for confidential/restricted documents.', 'status' => 403);
        }

        try {
            $now = $this->nowDateTime();
            $recipient = $this->normalizeShareRecipient($data);
            $sharedWithId = (int) ($recipient['shared_with_id'] ?? 0);
            $sharedWithEmail = (string) ($recipient['shared_with_email'] ?? '');
            $sharedWithName = (string) ($recipient['shared_with_name'] ?? '');
            $sharedWithType = (string) ($recipient['shared_with_type'] ?? 'User');

            // Internal share to a known Factor user/email is NOT an external public link.
            $wantsExternalLink = strtolower($shareType) === 'external' || !empty($data['external_link']);
            $isExternal = $wantsExternalLink ? 1 : 0;
            if (!$wantsExternalLink && ($sharedWithId > 0 || $sharedWithEmail !== '')) {
                $isExternal = 0;
                $sharedWithType = 'User';
            } elseif ($isExternal) {
                $sharedWithType = 'External';
            }

            // Peer policy: block employee ↔ employee User shares. Admin unrestricted.
            if (!$isExternal) {
                $actorCtx = array();
                try {
                    $actorCtx = method_exists($this, 'currentDmsContext') ? (array) $this->currentDmsContext() : array();
                } catch (\Throwable $e) {
                    $actorCtx = array();
                }
                if (empty($actorCtx['brand_id']) && !empty($docRow['brand_id'])) {
                    $actorCtx['brand_id'] = (int) $docRow['brand_id'];
                }
                $peer = (new \App\Services\Dms\SharePeerPolicy())->assertUserShareAllowed(
                    $actorCtx,
                    $sharedWithId,
                    $sharedWithEmail,
                    $sharedWithType
                );
                if (empty($peer['allowed'])) {
                    $this->logDocumentSecurityEvent($documentId, 'peer_share_blocked', (string) ($peer['message'] ?? 'Share not allowed'), 'warning', 'denied', array(
                        'permission_key' => 'share',
                        'decision' => 'denied',
                        'actor_tier' => (string) ($peer['actor_tier'] ?? ''),
                        'recipient_tier' => (string) ($peer['recipient_tier'] ?? ''),
                    ));
                    return array(
                        'success' => false,
                        'message' => (string) ($peer['message'] ?? 'Share not allowed between these roles.'),
                        'status' => 403,
                    );
                }
            }

            $plainToken = null;
            $tokenHash = null;
            if ($isExternal) {
                $plainToken = bin2hex(random_bytes(24));
                $tokenHash = hash('sha256', $plainToken);
            }
            $resolvedExpiry = $isExternal ? $this->resolveShareExpiry($data, $externalPolicy) : (!empty($data['expires_at']) ? (string) $data['expires_at'] : null);
            $requiresPassword = $isExternal && (!empty($externalPolicy['require_password']) || !empty($data['password_required']) || !empty($securityPolicy['is_confidential']));
            $requiresOtp = $isExternal && (!empty($externalPolicy['require_otp']) || !empty($data['otp_required']));
            $requiresApproval = $isExternal && (!empty($externalPolicy['require_approval']) || !empty($securityPolicy['is_restricted']));

            $insert = array(
                'document_id' => $documentId,
                'shared_with_type' => $sharedWithType,
                'shared_with_id' => $sharedWithId > 0 ? $sharedWithId : null,
                'shared_with_name' => $sharedWithName !== '' ? $sharedWithName : ($sharedWithEmail !== '' ? $sharedWithEmail : ''),
                'shared_with_email' => $sharedWithEmail,
                'permission_level' => $permission,
                'external_link_enabled' => $isExternal ? 1 : 0,
                // Store hash only. Plain token is returned once in the API response for the share URL.
                'share_token' => null,
                'token_hash' => $tokenHash,
                'expires_at' => $resolvedExpiry,
                'password_required' => $requiresPassword ? 1 : 0,
                'password_hash' => !empty($data['password']) ? password_hash((string) $data['password'], PASSWORD_DEFAULT) : ($requiresPassword && !empty($data['auto_password']) ? password_hash((string) $data['auto_password'], PASSWORD_DEFAULT) : null),
                'otp_required' => $requiresOtp ? 1 : 0,
                'require_email_verification' => $requiresOtp ? 1 : 0,
                'secure_link_mode' => $requiresOtp ? 'password_otp' : ($requiresPassword ? 'password' : 'token'),
                'max_downloads' => isset($data['max_downloads']) && $data['max_downloads'] !== '' ? (int) $data['max_downloads'] : (isset($externalPolicy['max_downloads']) ? (int) $externalPolicy['max_downloads'] : null),
                'max_views' => isset($data['max_views']) && $data['max_views'] !== '' ? (int) $data['max_views'] : (isset($externalPolicy['max_views']) ? (int) $externalPolicy['max_views'] : null),
                'allow_preview' => isset($externalPolicy['allow_preview']) ? (int) $externalPolicy['allow_preview'] : 1,
                'allow_download' => ($permission === 'Viewer')
                    ? 0
                    : (isset($data['allow_download']) ? (int) !empty($data['allow_download']) : (isset($externalPolicy['allow_download']) ? (int) $externalPolicy['allow_download'] : 1)),
                'allow_reshare' => isset($data['allow_reshare']) ? (int) !empty($data['allow_reshare']) : 0,
                'allow_print' => isset($data['allow_print']) ? (int) !empty($data['allow_print']) : (isset($externalPolicy['allow_print']) ? (int) $externalPolicy['allow_print'] : 0),
                'valid_from' => !empty($data['valid_from']) ? (string) $data['valid_from'] : null,
                'share_message' => (string) ($data['share_message'] ?? $data['message'] ?? ''),
                'is_restricted_share' => !empty($securityPolicy['is_confidential']) ? 1 : 0,
                'share_reason' => (string) ($data['share_reason'] ?? $data['message'] ?? ''),
                'requires_approval' => $requiresApproval ? 1 : 0,
                'download_count' => 0,
                'access_count' => 0,
                'share_status' => $requiresApproval ? 'pending_approval' : 'active',
                'created_by' => $this->currentUserId(),
                'created_at' => $now,
                'updated_at' => $now,
            );

            $db = $this->dmsDb();
            $insert = $this->filterExistingColumns('dms_document_shares', $insert);
            $db->table('dms_document_shares')->insert($insert);
            $shareId = (int) $db->insertID();

            if ($this->tableExists('dms_documents')) {
                $doc = $db->table('dms_documents')->where('id', $documentId)->get()->getRowArray();
                if (!in_array(strtolower((string) ($doc['lifecycle_status'] ?? '')), array('locked', 'archived'), true)) {
                    $shareUpdate = $this->filterExistingColumns('dms_documents', array(
                        'lifecycle_status' => 'shared',
                        'updated_at' => $now,
                    ));
                    $db->table('dms_documents')->where('id', $documentId)->update($shareUpdate);
                }
            }

            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'shared',
                'description' => 'Shared with ' . $insert['shared_with_name'] . ' (' . $permission . ')',
                'created_at' => $now,
            ));
            try {
                (new \App\Services\Dms\DocumentEventService())->emit('document.shared', array(
                    'document_id' => $documentId,
                    'share_id' => $shareId,
                    'permission_level' => $permission,
                    'target_type' => (string) ($insert['shared_with_type'] ?? ''),
                    'target_name' => (string) ($insert['shared_with_name'] ?? ''),
                    'external' => !empty($isExternal),
                ));
            } catch (\Throwable $e) { /* ignore */ }
            if (!empty($securityPolicy['is_confidential'])) {
                $this->logDocumentSecurityEvent($documentId, 'confidential_document_shared', 'Confidential document share created', 'warning', !empty($securityPolicy['is_restricted']) ? 'pending_approval' : 'allowed', array(
                    'permission_key' => 'share',
                    'decision' => !empty($securityPolicy['is_restricted']) ? 'pending_approval' : 'allowed',
                    'reason' => (string) ($data['share_reason'] ?? $data['message'] ?? ''),
                ));
            }

            $notify = $this;
            $notify->notifyWorkflowEvent('document_shared', array(
                'document_id' => $documentId,
                'title' => $isExternal ? 'Document shared externally' : 'Document shared internally',
                'message' => $isExternal ? 'External share link created.' : 'Internal document share created.',
                'queue_email' => false,
                'recipient_email' => (string) ($data['shared_with_email'] ?? ''),
            ));
            if ($isExternal && !$requiresApproval) {
                $delivery = new DmsEmailDeliveryModel();
                $delivery->queueExternalShareEmail($shareId, (string) ($plainToken ?? ''));
            }

            $shareLink = $plainToken !== null
                ? base_url('index.php/dms/share/' . $plainToken)
                : '';

            return array(
                'success' => true,
                'message' => $requiresApproval ? 'Restricted external share request created and marked pending approval.' : 'Share created successfully.',
                'share_id' => $shareId,
                'access_code' => (string) ($plainToken ?? ''),
                'share_link' => $shareLink,
                'share_token' => (string) ($plainToken ?? ''),
            );
        } catch (\Throwable $e) {
            log_message('error', 'SharingAccessModel::saveShare failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to create share.');
        }
    }

    /**
     * Normalize share recipient so employees can find shares by Factor user id or email.
     * Accepts shared_with / shared_with_name / shared_with_email / shared_with_id.
     *
     * @param array $data
     * @return array{shared_with_id:int,shared_with_email:string,shared_with_name:string,shared_with_type:string}
     */
    protected function normalizeShareRecipient(array $data)
    {
        $sharedWithId = (int) ($data['shared_with_id'] ?? $data['user_id'] ?? $data['factor_user_id'] ?? 0);
        $rawEmail = trim((string) ($data['shared_with_email'] ?? ''));
        $rawName = trim((string) ($data['shared_with_name'] ?? $data['shared_with'] ?? $data['recipient'] ?? ''));
        $rawType = trim((string) ($data['shared_with_type'] ?? 'User'));

        if ($rawEmail === '' && filter_var($rawName, FILTER_VALIDATE_EMAIL)) {
            $rawEmail = $rawName;
        }
        $rawEmail = strtolower(trim($rawEmail));

        // Resolve Factor user id from email when missing (same identity store as Finance).
        if ($sharedWithId <= 0 && $rawEmail !== '') {
            $sharedWithId = $this->resolveFactorUserIdByEmail($rawEmail);
        }

        $displayName = $rawName;
        if ($displayName === '' || filter_var($displayName, FILTER_VALIDATE_EMAIL)) {
            $displayName = $rawEmail !== '' ? $rawEmail : $rawName;
        }

        return array(
            'shared_with_id' => $sharedWithId,
            'shared_with_email' => $rawEmail,
            'shared_with_name' => $displayName,
            'shared_with_type' => $rawType !== '' ? $rawType : 'User',
        );
    }

    /**
     * @param string $email
     * @return int
     */
    protected function resolveFactorUserIdByEmail($email)
    {
        $email = strtolower(trim((string) $email));
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 0;
        }

        // Prefer erp_users (same bridge key as Factor id).
        try {
            $erp = \Config\Database::connect(array(
                'DSN' => '', 'hostname' => getenv('ERP_DB_HOST') ?: '127.0.0.1',
                'username' => getenv('ERP_DB_USERNAME') ?: 'root',
                'password' => getenv('ERP_DB_PASSWORD') !== false ? (string) getenv('ERP_DB_PASSWORD') : 'mysql',
                'database' => getenv('ERP_DB_DATABASE') ?: 'erp_db', 'DBDriver' => 'MySQLi',
                'DBPrefix' => '', 'pConnect' => false, 'DBDebug' => false, 'charset' => 'utf8mb4',
                'DBCollat' => 'utf8mb4_unicode_ci', 'swapPre' => '', 'encrypt' => false,
                'compress' => false, 'strictOn' => false, 'failover' => array(),
                'port' => (int) (getenv('ERP_DB_PORT') ?: 3306),
            ), false);
            if ($erp->tableExists('erp_users')) {
                $row = $erp->table('erp_users')->where('status', 'active')->groupStart()
                    ->where('email', $email)->orWhere('external_email', $email)
                    ->groupEnd()->orderBy('id', 'ASC')->get()->getRowArray();
                if (!empty($row)) {
                    $ext = (int) ($row['external_user_id'] ?? 0);
                    return $ext > 0 ? $ext : (int) ($row['id'] ?? 0);
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Share recipient ERP lookup failed: ' . $e->getMessage());
        }

        try {
            foreach (array('factor_db2', 'factor_db') as $database) {
                try {
                    $db = \Config\Database::connect(array(
                        'DSN' => '', 'hostname' => getenv('FACTOR_DB_HOST') ?: '127.0.0.1',
                        'username' => getenv('FACTOR_DB_USERNAME') ?: 'root',
                        'password' => getenv('FACTOR_DB_PASSWORD') !== false ? (string) getenv('FACTOR_DB_PASSWORD') : 'mysql',
                        'database' => $database, 'DBDriver' => 'MySQLi',
                        'DBPrefix' => '', 'pConnect' => false, 'DBDebug' => false, 'charset' => 'utf8mb4',
                        'DBCollat' => 'utf8mb4_unicode_ci', 'swapPre' => '', 'encrypt' => false,
                        'compress' => false, 'strictOn' => false, 'failover' => array(),
                        'port' => (int) (getenv('FACTOR_DB_PORT') ?: 3306),
                    ), false);
                    if (!$db->tableExists('users')) {
                        continue;
                    }
                    $row = $db->table('users')->groupStart()
                        ->where('email', $email)->orWhere('LOWER(email)', $email)
                        ->groupEnd()->limit(1)->get()->getRowArray();
                    if (!empty($row['id'])) {
                        return (int) $row['id'];
                    }
                } catch (\Throwable $e) {
                    continue;
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', 'Share recipient Factor lookup failed: ' . $e->getMessage());
        }

        return 0;
    }

    /**
     * @param array $data
     * @return array
     */
    public function updatePermission(array $data)
    {
        $shareId = (int) ($data['share_id'] ?? 0);
        $requestId = (int) ($data['request_id'] ?? 0);
        $permission = (string) ($data['permission'] ?? '');
        $action = strtolower(trim((string) ($data['action'] ?? 'update')));

        if ($permission === '' && $action === 'update'
            && !array_key_exists('expires_at', $data)
            && empty($data['shared_with_name'])
            && empty($data['shared_with_email'])
            && empty($data['shared_with'])) {
            return array('success' => false, 'message' => 'Permission level is required.');
        }

        if ($shareId <= 0 && $requestId <= 0) {
            return array('success' => false, 'message' => 'Share or request ID is required.');
        }

        if (!$this->tableExists('dms_document_shares')) {
            return array(
                'success' => false,
                'disabled' => true,
                'status' => 'not_configured',
                'message' => 'dms_document_shares table missing. Demo permission update is disabled.',
            );
        }

        try {
            $db = $this->dmsDb();
            $now = $this->nowDateTime();

            if ($shareId > 0) {
                $update = array('updated_at' => $now);
                if ($permission !== '') {
                    $access = new \App\Services\Dms\DocumentAccessService();
                    $permission = ucfirst($access->normalizePermissionLevel($permission));
                    $update['permission_level'] = $permission;
                    if ($permission === 'Viewer') {
                        $update['allow_download'] = 0;
                        $data['allow_download'] = 0;
                    }
                }
                if (array_key_exists('expires_at', $data)) {
                    $expires = trim((string) ($data['expires_at'] ?? ''));
                    $update['expires_at'] = $expires !== '' ? $expires : null;
                }
                if (!empty($data['shared_with_name']) || !empty($data['shared_with_email']) || !empty($data['shared_with'])) {
                    $recipient = $this->normalizeShareRecipient($data);
                    $actorCtx = array();
                    try {
                        $actorCtx = method_exists($this, 'currentDmsContext') ? (array) $this->currentDmsContext() : array();
                    } catch (\Throwable $e) {
                        $actorCtx = array();
                    }
                    $peer = (new \App\Services\Dms\SharePeerPolicy())->assertUserShareAllowed(
                        $actorCtx,
                        (int) ($recipient['shared_with_id'] ?? 0),
                        (string) ($recipient['shared_with_email'] ?? ''),
                        (string) ($recipient['shared_with_type'] ?? 'User')
                    );
                    if (empty($peer['allowed'])) {
                        return array(
                            'success' => false,
                            'message' => (string) ($peer['message'] ?? 'Share not allowed between these roles.'),
                            'status' => 403,
                        );
                    }
                    if (!empty($recipient['shared_with_name'])) {
                        $update['shared_with_name'] = $recipient['shared_with_name'];
                    }
                    if (array_key_exists('shared_with_email', $recipient)) {
                        $update['shared_with_email'] = $recipient['shared_with_email'];
                    }
                    if (!empty($recipient['shared_with_id'])) {
                        $update['shared_with_id'] = (int) $recipient['shared_with_id'];
                    }
                    if (!empty($recipient['shared_with_type'])) {
                        $update['shared_with_type'] = $recipient['shared_with_type'];
                    }
                }
                if (array_key_exists('allow_download', $data)) {
                    $normalizedPerm = strtolower((string) ($update['permission_level'] ?? $permission));
                    if ($normalizedPerm === 'viewer' || $normalizedPerm === 'view') {
                        $update['allow_download'] = 0;
                    } else {
                        $update['allow_download'] = (int) !empty($data['allow_download']);
                    }
                }
                if (array_key_exists('allow_reshare', $data)) {
                    $update['allow_reshare'] = (int) !empty($data['allow_reshare']);
                }
                if ($action === 'revoke') {
                    $update['expires_at'] = $now;
                    $update['revoked_at'] = $now;
                    $update['share_status'] = 'revoked';
                }
                $update = $this->filterExistingColumns('dms_document_shares', $update);
                $db->table('dms_document_shares')->where('id', $shareId)->update($update);

                if ($action === 'revoke') {
                    $shareRow = $db->table('dms_document_shares')->where('id', $shareId)->get()->getRowArray();
                    $this->writeAuditLog(array(
                        'document_id' => (int) ($shareRow['document_id'] ?? 0),
                        'action' => 'share_revoked',
                        'description' => 'External share revoked.',
                        'severity' => 'warning',
                    ));
                    $notify = $this;
                    $notify->createNotification(array(
                        'document_id' => (int) ($shareRow['document_id'] ?? 0),
                        'notification_type' => 'share_revoked',
                        'title' => 'Share link revoked',
                        'message' => 'External share access was revoked.',
                        'action_url' => 'dms#sharing-access',
                    ));
                }
            }

            return array(
                'success' => true,
                'message' => 'Permission updated successfully.',
            );
        } catch (\Throwable $e) {
            log_message('error', 'SharingAccessModel::updatePermission failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Failed to update permission.');
        }
    }

    /**
     * @return array
     */
    public function getShareLinks()
    {
        $external = $this->getExternalShares();
        $links = array();
        if (!empty($external['shares'])) {
            foreach ($external['shares'] as $share) {
                if (!empty($share['access_code']) || !empty($share['share_link'])) {
                    $links[] = $share;
                }
            }
        }
        return array('source' => $external['source'] ?? 'mock', 'links' => $links, 'total' => count($links));
    }

    /**
     * @return array
     */
    public function getShareableDocuments()
    {
        if ($this->tableExists('dms_documents') && !$this->isTableEmpty('dms_documents')) {
            try {
                $builder = $this->dmsDb()->table('dms_documents')
                    ->select('id, document_title, document_no, module_name, status, confidentiality, security_level, document_scope, is_external_share_allowed, is_download_allowed, restricted_access_policy');
                if ($this->tableHasColumn('dms_documents', 'is_archived')) { $builder->where('is_archived', 0); }
                if ($this->tableHasColumn('dms_documents', 'deleted_at')) { $builder->where('deleted_at', null); }
                $this->scopeBuilderToActorDocuments($builder, 'id');
                $rows = $builder->orderBy('updated_at', 'DESC')->limit(100)->get()->getResultArray();

                if (!empty($rows)) {
                    $docs = array();
                    foreach ($rows as $row) {
                        $docs[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'document_no' => (string) ($row['document_no'] ?? ''),
                            'module' => (string) ($row['module_name'] ?? ''),
                            'status' => (string) ($row['status'] ?? ''),
                            'confidentiality' => (string) ($row['confidentiality'] ?? ''),
                            'security_level' => (string) ($row['security_level'] ?? ''),
                            'document_scope' => (string) ($row['document_scope'] ?? ''),
                            'is_external_share_allowed' => isset($row['is_external_share_allowed']) ? (int) $row['is_external_share_allowed'] : 1,
                            'is_download_allowed' => isset($row['is_download_allowed']) ? (int) $row['is_download_allowed'] : 1,
                            'restricted_access_policy' => (string) ($row['restricted_access_policy'] ?? ''),
                        );
                    }
                    return array('source' => 'database', 'documents' => $docs, 'total' => count($docs));
                }
            } catch (\Throwable $e) {
                log_message('error', 'SharingAccessModel::getShareableDocuments failed: ' . $e->getMessage());
            }
        }

        if ($this->hasAuthenticatedActor()) {
            return array('source' => 'database', 'documents' => array(), 'total' => 0);
        }

        return array(
            'source' => 'mock',
            'total' => 3,
            'documents' => array(
                array('id' => 1, 'title' => 'Q2 Financial Report.pdf', 'document_no' => 'DOC-2025-0001', 'module' => 'Finance', 'status' => 'Approved'),
                array('id' => 3, 'title' => 'Employee Handbook v2.1.pdf', 'document_no' => 'DOC-2025-0003', 'module' => 'HRMS', 'status' => 'Approved'),
                array('id' => 4, 'title' => 'PO-2025-1456.pdf', 'document_no' => 'DOC-2025-0004', 'module' => 'Procurement', 'status' => 'In Review'),
            ),
        );
    }

    /**
     * @return array
     */
    public function getConfidentialDocuments()
    {
        if (!$this->isTableEmpty('dms_documents')) {
            try {
                $builder = $this->dmsDb()->table('dms_documents')
                    ->orderBy('updated_at', 'DESC')
                    ->limit(30);
                $this->scopeBuilderToActorDocuments($builder, 'id');
                $builder->groupStart()
                    ->whereIn('confidentiality', array('Confidential', 'Restricted', 'Top Secret'));
                if ($this->tableHasColumn('dms_documents', 'security_level')) {
                    $builder->orWhereIn('security_level', array('confidential', 'restricted'));
                }
                if ($this->tableHasColumn('dms_documents', 'document_scope')) {
                    $builder->orWhere('document_scope', 'confidential');
                }
                $builder->groupEnd();
                $rows = $builder->get()->getResultArray();

                if (!empty($rows)) {
                    $docs = array();
                    foreach ($rows as $row) {
                        $docs[] = array(
                            'id' => (int) ($row['id'] ?? 0),
                            'title' => $this->documentTitle($row),
                            'module' => (string) ($row['module_name'] ?? ''),
                            'confidentiality' => (string) ($row['confidentiality'] ?? 'Confidential'),
                            'security_level' => (string) ($row['security_level'] ?? $this->deriveSecurityLevel((string) ($row['confidentiality'] ?? 'Confidential'))),
                            'document_scope' => (string) ($row['document_scope'] ?? 'confidential'),
                            'policy' => (string) ($row['restricted_access_policy'] ?? ''),
                            'download_allowed' => isset($row['is_download_allowed']) ? (int) $row['is_download_allowed'] : 0,
                            'external_share_allowed' => isset($row['is_external_share_allowed']) ? (int) $row['is_external_share_allowed'] : 0,
                            'watermark_required' => isset($row['watermark_required']) ? (int) $row['watermark_required'] : 1,
                            'owner' => (string) ($row['owner_name'] ?? ''),
                            'status' => (string) ($row['status'] ?? ''),
                        );
                    }
                    return array('source' => 'database', 'documents' => $docs, 'total' => count($docs));
                }
            } catch (\Throwable $e) {
                log_message('error', 'SharingAccessModel::getConfidentialDocuments failed: ' . $e->getMessage());
            }
        }

        if ($this->hasAuthenticatedActor()) {
            return array('source' => 'database', 'documents' => array(), 'total' => 0);
        }

        return array(
            'source' => 'mock',
            'total' => 2,
            'documents' => array(
                array('id' => 7, 'title' => 'NDA - Partner Corp.docx', 'module' => 'Legal', 'confidentiality' => 'Confidential', 'owner' => 'Legal Head', 'status' => 'Locked'),
                array('id' => 1, 'title' => 'Q2 Financial Report.pdf', 'module' => 'Finance', 'confidentiality' => 'Restricted', 'owner' => 'CFO', 'status' => 'Approved'),
            ),
        );
    }

    protected function hasAuthenticatedActor()
    {
        $context = $this->actorContext();
        return !empty($context['can_login']) && (int) ($context['user_id'] ?? 0) > 0;
    }

    protected function actorContext()
    {
        try {
            $session = session();
            $context = $session ? $session->get('dms_context') : null;
            return is_array($context) ? $context : array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function actorIsPrivileged(array $context)
    {
        $role = strtolower((string) ($context['role_key'] ?? 'employee'));
        return !empty($context['is_admin']) || in_array($role, array('dms_admin', 'admin', 'owner', 'auditor'), true);
    }

    protected function scopeBuilderToActorDocuments($builder, $column)
    {
        $context = $this->actorContext();
        if (empty($context['can_login']) || $this->actorIsPrivileged($context)) { return; }
        $ids = $this->actorVisibleDocumentIds($context);
        $builder->whereIn($column, !empty($ids) ? $ids : array(0));
    }

    protected function actorVisibleDocumentIds(array $context)
    {
        $userId = (int) ($context['user_id'] ?? 0);
        if ($userId <= 0 || !$this->tableExists('dms_documents')) { return array(); }
        $ids = array();
        try {
            $builder = $this->dmsDb()->table('dms_documents')->select('id')->groupStart()
                ->where('owner_user_id', $userId)->orWhere('created_by', $userId)
                ->orWhere('restricted_owner_user_id', $userId)->orWhere('renewal_owner_user_id', $userId);
            $role = strtolower((string) ($context['role_key'] ?? 'employee'));
            if (in_array($role, array('dms_manager', 'manager'), true)) {
                $departmentId = (int) ($context['department_id'] ?? 0);
                $departmentName = trim((string) ($context['department_name'] ?? ''));
                if ($departmentId > 0 && $this->tableHasColumn('dms_documents', 'department_id')) { $builder->orWhere('department_id', $departmentId); }
                elseif ($departmentName !== '') {
                    if ($this->tableHasColumn('dms_documents', 'department_name')) { $builder->orWhere('department_name', $departmentName); }
                    if ($this->tableHasColumn('dms_documents', 'department')) { $builder->orWhere('department', $departmentName); }
                }
            }
            foreach ($builder->groupEnd()->get()->getResultArray() as $row) {
                if ((int) ($row['id'] ?? 0) > 0) { $ids[(int) $row['id']] = true; }
            }
        } catch (\Throwable $e) { /* fail closed */ }

        $email = strtolower(trim((string) ($context['email'] ?? '')));
        $tables = array(
            'dms_document_access' => array('user_id', ''),
            'dms_approvals' => array('approver_user_id', ''),
            'dms_esign_requests' => array('signer_user_id', 'signer_email'),
            'dms_document_shares' => array('shared_with_id', 'shared_with_email'),
        );
        foreach ($tables as $table => $columns) {
            if (!$this->tableExists($table) || !$this->tableHasColumn($table, 'document_id')) { continue; }
            try {
                $builder = $this->dmsDb()->table($table)->select('document_id')->groupStart()->where($columns[0], $userId);
                if ($columns[1] !== '' && $email !== '' && $this->tableHasColumn($table, $columns[1])) { $builder->orWhere($columns[1], $email); }
                $builder->groupEnd();
                if ($this->tableHasColumn($table, 'status')) { $builder->where('status', 'active'); }
                if ($this->tableHasColumn($table, 'share_status')) { $builder->where('share_status', 'active'); }
                if ($this->tableHasColumn($table, 'expires_at')) { $builder->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $this->nowDateTime())->groupEnd(); }
                foreach ($builder->get()->getResultArray() as $row) {
                    if ((int) ($row['document_id'] ?? 0) > 0) { $ids[(int) $row['document_id']] = true; }
                }
            } catch (\Throwable $e) { /* fail closed */ }
        }
        return array_values(array_map('intval', array_keys($ids)));
    }

    /**
     * @param int $shareId
     * @return array
     */
    public function revokeShare($shareId)
    {
        return $this->updatePermission(array(
            'share_id' => (int) $shareId,
            'action' => 'revoke',
        ));
    }

    /**
     * @param array $data
     * @return array
     */
    public function createShareLink(array $data)
    {
        $data['share_type'] = 'external';
        $data['external_link'] = 1;
        return $this->saveShare($data);
    }

    /**
     * @param string $token
     * @return array|null
     */
    public function getShareByToken($token)
    {
        $token = trim((string) $token);
        if ($token === '' || !$this->tableExists('dms_document_shares')) {
            return null;
        }

        try {
            $row = $this->findShareRowByToken($token);
            if (empty($row)) {
                return null;
            }

            $statusCheck = $this->validateShareRow($row);
            if (!empty($statusCheck['blocked'])) {
                return $statusCheck['payload'];
            }

            $now = $this->nowDateTime();
            $viewUpdate = $this->filterExistingColumns('dms_document_shares', array(
                'last_accessed_at' => $now,
                'access_count' => (int) ($row['access_count'] ?? 0) + 1,
                'last_access_ip' => $this->requestIpAddress(),
                'last_user_agent' => $this->requestUserAgent(),
            ));
            $this->dmsDb()->table('dms_document_shares')->where('id', (int) $row['id'])->update($viewUpdate);
            $this->logExternalShareAccess((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), 'view', 'allowed', '', (string) ($row['shared_with_email'] ?? $row['shared_with_name'] ?? ''));

            $this->writeAuditLog(array(
                'document_id' => (int) ($row['document_id'] ?? 0),
                'action' => 'viewed',
                'description' => 'External share link accessed for ' . (string) ($row['document_title'] ?? ''),
            ));

            $this->logSecurityEvent((int) ($row['document_id'] ?? 0), 'external_share_viewed', 'External share viewed');

            return array(
                'share' => $row,
                'document' => array(
                    'id' => (int) ($row['document_id'] ?? 0),
                    'title' => (string) ($row['document_title'] ?? ''),
                    'file_name' => (string) ($row['file_name'] ?? ''),
                    'module' => (string) ($row['module_name'] ?? ''),
                    'permission' => (string) ($row['permission_level'] ?? 'View'),
                    'status' => (string) ($row['document_status'] ?? ''),
                    'security_level' => (string) ($row['security_level'] ?? ''),
                ),
                'password_required' => !empty($row['password_required']),
                'otp_required' => !empty($row['otp_required']),
                'allow_preview' => isset($row['allow_preview']) ? (int) $row['allow_preview'] : 1,
                'allow_download' => isset($row['allow_download']) ? (int) $row['allow_download'] : 0,
                'allow_print' => isset($row['allow_print']) ? (int) $row['allow_print'] : 0,
                'download_url' => base_url('index.php/dms/share/' . rawurlencode($token) . '/download'),
            );
        } catch (\Throwable $e) {
            log_message('error', 'SharingAccessModel::getShareByToken failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * @param string $token
     * @param array  $data
     * @return array
     */
    public function verifyShareAccess($token, array $data = array())
    {
        $row = $this->findShareRowByToken($token);
        if (empty($row)) {
            return array('success' => false, 'message' => 'Share not found.');
        }

        $statusCheck = $this->validateShareRow($row);
        if (!empty($statusCheck['blocked'])) {
            $this->logExternalShareAccess((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), 'verify', 'denied', (string) ($statusCheck['payload']['message'] ?? 'Share unavailable.'), (string) ($data['email'] ?? ''));
            return array('success' => false, 'message' => (string) ($statusCheck['payload']['message'] ?? 'Share unavailable.'));
        }

        if (!empty($row['password_required'])) {
            $password = (string) ($data['password'] ?? '');
            $hash = (string) ($row['password_hash'] ?? '');
            if ($hash === '' || !password_verify($password, $hash)) {
                $this->logExternalShareAccess((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), 'verify_password', 'denied', 'Invalid share password', (string) ($data['email'] ?? ''));
                return array('success' => false, 'message' => 'Invalid share password.');
            }
        }

        if (!empty($row['otp_required'])) {
            $otp = trim((string) ($data['otp'] ?? $data['otp_code'] ?? ''));
            if ($otp === '') {
                $this->issueShareOtp($row, (string) ($data['email'] ?? $row['shared_with_email'] ?? $row['shared_with_name'] ?? ''));
                return array('success' => false, 'otp_required' => true, 'message' => 'OTP has been queued to the recipient email. Enter OTP to continue.');
            }
            if (!$this->verifyShareOtp((int) ($row['id'] ?? 0), $otp)) {
                $this->logExternalShareAccess((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), 'verify_otp', 'denied', 'Invalid or expired OTP', (string) ($data['email'] ?? ''));
                return array('success' => false, 'message' => 'Invalid or expired OTP.');
            }
        }

        $verificationToken = $this->createShareVerification((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), (string) ($data['email'] ?? $row['shared_with_email'] ?? $row['shared_with_name'] ?? ''), (!empty($row['otp_required']) ? 'password_otp' : 'password'));
        $this->dmsDb()->table('dms_document_shares')->where('id', (int) $row['id'])->update($this->filterExistingColumns('dms_document_shares', array('last_verified_at' => $this->nowDateTime(), 'updated_at' => $this->nowDateTime())));
        $this->logExternalShareAccess((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), 'verified', 'allowed', '', (string) ($data['email'] ?? ''));

        return array(
            'success' => true,
            'message' => 'Share verified.',
            'document_id' => (int) ($row['document_id'] ?? 0),
            'verification_token' => $verificationToken,
            'download_url' => base_url('index.php/dms/share/' . rawurlencode((string) $token) . '/download?v=' . rawurlencode($verificationToken)),
        );
    }

    /**
     * @param string $token
     * @return array
     */
    public function resolveShareForDownload($token, $verificationToken = '')
    {
        $row = $this->findShareRowByToken($token);
        if (empty($row)) {
            return array('success' => false, 'message' => 'Share not found.');
        }

        $statusCheck = $this->validateShareRow($row);
        if (!empty($statusCheck['blocked'])) {
            return array('success' => false, 'message' => (string) ($statusCheck['payload']['message'] ?? 'Share unavailable.'));
        }

        if (!empty($row['password_required']) || !empty($row['otp_required'])) {
            if (!$this->isValidShareVerification((int) ($row['id'] ?? 0), (string) $verificationToken)) {
                $this->logExternalShareAccess((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), 'download', 'denied', 'Missing or expired verification token', '');
                return array('success' => false, 'message' => 'Verify the share link before downloading.');
            }
        }

        if (!empty($row['is_restricted_share']) || strtolower((string) ($row['security_level'] ?? '')) === 'restricted') {
            if ((int) ($row['is_download_allowed'] ?? $row['allow_download'] ?? 0) === 0 || (int) ($row['allow_download'] ?? 0) === 0) {
                $this->logSecurityEvent((int) ($row['document_id'] ?? 0), 'restricted_share_download_blocked', 'Restricted external share download blocked');
                $this->logExternalShareAccess((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), 'download', 'denied', 'Download blocked by restricted policy', '');
                return array('success' => false, 'message' => 'Download is blocked for this restricted share.');
            }
        }

        $max = isset($row['max_downloads']) ? (int) $row['max_downloads'] : 0;
        $count = (int) ($row['download_count'] ?? 0);
        if ($max > 0 && $count >= $max) {
            return array('success' => false, 'message' => 'Download limit reached for this share link.');
        }

        $perm = strtolower((string) ($row['permission_level'] ?? 'view'));
        $downloadAllowed = (int) ($row['allow_download'] ?? 0) === 1 || strpos($perm, 'download') !== false || strpos($perm, 'manage') !== false || strpos($perm, 'admin') !== false;
        if (!$downloadAllowed) {
            $this->logExternalShareAccess((int) ($row['id'] ?? 0), (int) ($row['document_id'] ?? 0), 'download', 'denied', 'Download not allowed by share policy', '');
            return array('success' => false, 'message' => 'Download is not allowed for this share link.');
        }

        return array(
            'success' => true,
            'share_id' => (int) ($row['id'] ?? 0),
            'document_id' => (int) ($row['document_id'] ?? 0),
        );
    }

    /**
     * @param int $shareId
     * @param int $documentId
     * @return void
     */
    public function recordShareDownload($shareId, $documentId)
    {
        if ($shareId <= 0) {
            return;
        }

        try {
            $row = $this->dmsDb()->table('dms_document_shares')->where('id', $shareId)->get()->getRowArray();
            $count = (int) ($row['download_count'] ?? 0) + 1;
            $this->dmsDb()->table('dms_document_shares')->where('id', $shareId)->update(array(
                'download_count' => $count,
                'last_accessed_at' => $this->nowDateTime(),
            ));

            $this->writeAuditLog(array(
                'document_id' => (int) $documentId,
                'action' => 'downloaded',
                'description' => 'External share download',
                'severity' => 'info',
            ));
            $this->logSecurityEvent((int) $documentId, 'external_share_download', 'External share download');
            $this->logExternalShareAccess((int) $shareId, (int) $documentId, 'download', 'allowed', '', '');
        } catch (\Throwable $e) {
            log_message('error', 'SharingAccessModel::recordShareDownload failed: ' . $e->getMessage());
        }
    }

    /**
     * @param string $token
     * @return array|null
     */
    protected function findShareRowByToken($token)
    {
        $tokenHash = hash('sha256', (string) $token);
        $builder = $this->dmsDb()->table('dms_document_shares s')
            ->select('s.*, d.document_title, d.file_name, d.module_name, d.confidentiality, d.security_level, d.document_scope, d.is_download_allowed, d.is_external_share_allowed, d.restricted_access_policy, d.status AS document_status')
            ->join('dms_documents d', 'd.id = s.document_id', 'left')
            ->where('s.external_link_enabled', 1)
            ->groupStart()
                ->where('s.share_token', (string) $token)
                ->orWhere('s.token_hash', $tokenHash)
            ->groupEnd();

        return $builder->get()->getRowArray();
    }

    /**
     * @param array $row
     * @return array
     */
    protected function validateShareRow(array $row)
    {
        if (!empty($row['revoked_at']) || strtolower((string) ($row['share_status'] ?? '')) === 'revoked') {
            return array('blocked' => true, 'payload' => array('revoked' => true, 'message' => 'This share link has been revoked.'));
        }

        if (!empty($row['expires_at']) && strtotime((string) $row['expires_at']) < time()) {
            return array('blocked' => true, 'payload' => array('expired' => true, 'message' => 'This share link has expired.'));
        }

        if (strtolower((string) ($row['share_status'] ?? 'active')) === 'expired') {
            return array('blocked' => true, 'payload' => array('expired' => true, 'message' => 'This share link has expired.'));
        }
        if (strtolower((string) ($row['share_status'] ?? 'active')) === 'pending_approval' || (int) ($row['requires_approval'] ?? 0) === 1 && strtolower((string) ($row['share_status'] ?? '')) !== 'active') {
            return array('blocked' => true, 'payload' => array('pending_approval' => true, 'message' => 'This restricted share is pending approval.'));
        }
        if (strtolower((string) ($row['share_status'] ?? 'active')) === 'rejected') {
            return array('blocked' => true, 'payload' => array('rejected' => true, 'message' => 'This share request has been rejected.'));
        }
        $maxViews = isset($row['max_views']) ? (int) $row['max_views'] : 0;
        if ($maxViews > 0 && (int) ($row['access_count'] ?? 0) >= $maxViews) {
            return array('blocked' => true, 'payload' => array('expired' => true, 'message' => 'Share view limit reached.'));
        }
        $security = strtolower((string) ($row['security_level'] ?? $row['confidentiality'] ?? ''));
        $scope = strtolower((string) ($row['document_scope'] ?? ''));
        if (($security === 'restricted' || $scope === 'confidential') && empty($row['is_restricted_share'])) {
            return array('blocked' => true, 'payload' => array('restricted' => true, 'message' => 'This share is not authorized for a restricted document.'));
        }

        return array('blocked' => false);
    }

    /**
     * @param int    $documentId
     * @param string $eventType
     * @param string $title
     * @return void
     */
    protected function logSecurityEvent($documentId, $eventType, $title)
    {
        if (!$this->tableExists('dms_security_events')) {
            return;
        }

        try {
            $this->dmsDb()->table('dms_security_events')->insert(array(
                'document_id' => $documentId > 0 ? $documentId : null,
                'user_id' => $this->currentUserId(),
                'user_name' => $this->currentUserName(),
                'event_type' => $eventType,
                'event_title' => $title,
                'event_description' => $title,
                'severity' => 'info',
                'ip_address' => $this->requestIpAddress(),
                'device_info' => $this->requestUserAgent(),
                'status' => 'logged',
                'created_at' => $this->nowDateTime(),
            ));
        } catch (\Throwable $e) {
            /* ignore */
        }
    }

    /**
     * Create an access request for a document the actor cannot open.
     *
     * @param array $data
     * @return array
     */
    public function createAccessRequest(array $data)
    {
        $documentId = (int) ($data['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false, 'message' => 'Document ID is required.');
        }
        if (!$this->tableExists('dms_access_requests')) {
            return array('success' => false, 'message' => 'Access request storage is unavailable.');
        }

        $access = new \App\Services\Dms\DocumentAccessService();
        $requested = ucfirst($access->normalizePermissionLevel((string) ($data['requested_permission'] ?? $data['permission'] ?? 'Viewer')));
        $now = $this->nowDateTime();
        $insert = $this->filterExistingColumns('dms_access_requests', array(
            'document_id' => $documentId,
            'requester_user_id' => (int) ($data['requester_user_id'] ?? $this->currentUserId()),
            'requester_name' => (string) ($data['requester_name'] ?? $this->currentUserName()),
            'requester_email' => (string) ($data['requester_email'] ?? ''),
            'requester_module' => (string) ($data['requester_module'] ?? $data['module'] ?? ''),
            'requested_permission' => $requested,
            'reason' => (string) ($data['purpose'] ?? $data['reason'] ?? ''),
            'status' => 'Pending Approval',
            'requested_at' => $now,
            'expires_at' => !empty($data['expires_at']) ? (string) $data['expires_at'] : null,
            'brand_id' => (int) ($data['brand_id'] ?? 0) ?: null,
            'updated_at' => $now,
        ));

        try {
            $this->dmsDb()->table('dms_access_requests')->insert($insert);
            $requestId = (int) $this->dmsDb()->insertID();
            $this->writeAuditLog(array(
                'document_id' => $documentId,
                'action' => 'access_requested',
                'description' => 'Access requested (' . $requested . '): ' . (string) ($insert['reason'] ?? ''),
                'created_at' => $now,
            ));
            $this->notifyWorkflowEvent('access_requested', array(
                'document_id' => $documentId,
                'title' => 'Document access requested',
                'message' => (string) ($insert['requester_name'] ?? 'User') . ' requested ' . $requested . ' access.',
            ));
            try {
                (new \App\Services\Dms\DocumentEventService())->emit('document.access.requested', array(
                    'document_id' => $documentId,
                    'request_id' => $requestId,
                    'requested_permission' => $requested,
                    'requester_module' => (string) ($insert['requester_module'] ?? ''),
                ));
            } catch (\Throwable $e) { /* ignore */ }

            return array(
                'success' => true,
                'message' => 'Access request submitted.',
                'request_id' => $requestId,
                'status' => 'Pending Approval',
            );
        } catch (\Throwable $e) {
            log_message('error', 'SharingAccessModel::createAccessRequest failed: ' . $e->getMessage());
            return array('success' => false, 'message' => 'Unable to create access request.');
        }
    }

    /**
     * On approve: create an internal share grant for the requester.
     *
     * @param array $requestRow
     * @return array
     */
    protected function grantAccessFromRequest(array $requestRow)
    {
        $documentId = (int) ($requestRow['document_id'] ?? 0);
        if ($documentId <= 0) {
            return array('success' => false);
        }

        $result = $this->saveShare(array(
            'document_id' => $documentId,
            'share_type' => 'internal',
            'shared_with_type' => 'User',
            'shared_with_id' => (int) ($requestRow['requester_user_id'] ?? 0),
            'shared_with_name' => (string) ($requestRow['requester_name'] ?? ''),
            'shared_with_email' => (string) ($requestRow['requester_email'] ?? ''),
            'permission' => (string) ($requestRow['requested_permission'] ?? 'Viewer'),
            'allow_download' => 0,
            'expires_at' => !empty($requestRow['expires_at']) ? (string) $requestRow['expires_at'] : null,
            'message' => 'Granted via access request #' . (int) ($requestRow['id'] ?? 0),
        ));

        if (!empty($result['success']) && !empty($result['share_id']) && $this->hasColumn('dms_access_requests', 'granted_share_id')) {
            try {
                $this->dmsDb()->table('dms_access_requests')->where('id', (int) ($requestRow['id'] ?? 0))->update($this->filterExistingColumns('dms_access_requests', array(
                    'granted_share_id' => (int) $result['share_id'],
                    'decided_at' => $this->nowDateTime(),
                    'approver_user_id' => $this->currentUserId(),
                    'updated_at' => $this->nowDateTime(),
                )));
            } catch (\Throwable $e) { /* ignore */ }
        }

        // Also upsert dms_document_access when table exists
        if (!empty($result['success']) && $this->tableExists('dms_document_access')) {
            try {
                $now = $this->nowDateTime();
                $userId = (int) ($requestRow['requester_user_id'] ?? 0);
                $accessRow = $this->filterExistingColumns('dms_document_access', array(
                    'document_id' => $documentId,
                    'user_id' => $userId,
                    'can_view' => 1,
                    'can_download' => 1,
                    'can_share' => 0,
                    'can_edit' => stripos((string) ($requestRow['requested_permission'] ?? ''), 'edit') !== false
                        || stripos((string) ($requestRow['requested_permission'] ?? ''), 'manager') !== false ? 1 : 0,
                    'granted_by' => $this->currentUserId(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
                $existing = $this->dmsDb()->table('dms_document_access')
                    ->where('document_id', $documentId)
                    ->where('user_id', $userId)
                    ->get()->getRowArray();
                if (!empty($existing['id'])) {
                    $this->dmsDb()->table('dms_document_access')->where('id', (int) $existing['id'])->update($accessRow);
                } else {
                    $this->dmsDb()->table('dms_document_access')->insert($accessRow);
                }
            } catch (\Throwable $e) {
                log_message('warning', 'grantAccessFromRequest document_access upsert failed: ' . $e->getMessage());
            }
        }

        return $result;
    }

    /**
     * @param int $requestId
     * @param string $status
     * @return array
     */
    public function updateAccessRequest($requestId, $status)
    {
        $requestId = (int) $requestId;
        $status = trim((string) $status);

        if ($requestId <= 0 || $status === '') {
            return array('success' => false, 'message' => 'Invalid access request update.');
        }

        if (!$this->tableExists('dms_access_requests')) {
            return array('success' => false, 'disabled' => true, 'status' => 'not_configured', 'message' => 'dms_access_requests table missing. Demo access-request update is disabled.');
        }

        try {
            $now = $this->nowDateTime();
            $row = $this->dmsDb()->table('dms_access_requests')->where('id', $requestId)->get()->getRowArray();
            $this->dmsDb()->table('dms_access_requests')->where('id', $requestId)->update(array(
                'status' => $status,
                'updated_at' => $now,
            ));

            $this->writeAuditLog(array(
                'document_id' => (int) ($row['document_id'] ?? 0),
                'action' => 'access_request_' . strtolower($status),
                'description' => 'Access request #' . $requestId . ' marked ' . $status,
                'created_at' => $now,
            ));

            $notify = $this;
            $statusLower = strtolower($status);
            if ($statusLower === 'approved') {
                $grant = $this->grantAccessFromRequest($row);
                $notify->notifyWorkflowEvent('approval_completed', array(
                    'document_id' => (int) ($row['document_id'] ?? 0),
                    'title' => 'Access request approved',
                    'message' => (string) ($row['requester_name'] ?? 'User') . ' — access granted.',
                ));
                try {
                    (new \App\Services\Dms\DocumentEventService())->emit('document.permission.changed', array(
                        'document_id' => (int) ($row['document_id'] ?? 0),
                        'request_id' => $requestId,
                        'status' => 'Approved',
                        'granted_share_id' => (int) ($grant['share_id'] ?? 0),
                    ));
                } catch (\Throwable $e) { /* ignore */ }
                return array(
                    'success' => true,
                    'message' => 'Access request approved and permission granted.',
                    'status' => $status,
                    'share_id' => (int) ($grant['share_id'] ?? 0),
                );
            } elseif ($statusLower === 'rejected' || $statusLower === 'declined') {
                $notify->notifyWorkflowEvent('approval_completed', array(
                    'document_id' => (int) ($row['document_id'] ?? 0),
                    'title' => 'Access request rejected',
                    'message' => (string) ($row['requester_name'] ?? 'User') . ' — access denied.',
                ));
            } else {
                $notify->notifyWorkflowEvent('access_requested', array(
                    'document_id' => (int) ($row['document_id'] ?? 0),
                    'title' => 'Access request ' . $statusLower,
                    'message' => (string) ($row['requester_name'] ?? 'User') . ' — ' . $status,
                ));
            }

            return array('success' => true, 'message' => 'Access request updated.', 'status' => $status);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'Failed to update access request.');
        }
    }

    /**
     * @param array $data
     * @return bool
     */
    public function createAuditLog(array $data)
    {
        return $this->writeAuditLog($data);
    }

    /**
     * @param array $docRow
     * @return array
     */
    protected function externalSharePolicyForDocument(array $docRow)
    {
        $security = strtolower((string) ($docRow['security_level'] ?? $docRow['confidentiality'] ?? 'internal'));
        if (strpos($security, 'restricted') !== false) { $key = 'restricted_external_default'; }
        elseif (strpos($security, 'confidential') !== false) { $key = 'confidential_external_default'; }
        else { $key = 'internal_external_default'; }

        if ($this->tableExists('dms_external_share_policies')) {
            try {
                $row = $this->dmsDb()->table('dms_external_share_policies')->where('policy_key', $key)->where('status', 'active')->get()->getRowArray();
                if (!empty($row)) { return $row; }
            } catch (\Throwable $e) { /* fallback below */ }
        }

        if ($key === 'restricted_external_default') {
            return array('default_expiry_days' => 1, 'max_expiry_days' => 3, 'require_password' => 1, 'require_otp' => 1, 'require_approval' => 1, 'allow_preview' => 1, 'allow_download' => 0, 'allow_print' => 0, 'max_views' => 10, 'max_downloads' => 1);
        }
        if ($key === 'confidential_external_default') {
            return array('default_expiry_days' => 3, 'max_expiry_days' => 7, 'require_password' => 1, 'require_otp' => 0, 'require_approval' => 1, 'allow_preview' => 1, 'allow_download' => 0, 'allow_print' => 0, 'max_views' => 20, 'max_downloads' => 2);
        }
        return array('default_expiry_days' => 7, 'max_expiry_days' => 30, 'require_password' => 0, 'require_otp' => 0, 'require_approval' => 0, 'allow_preview' => 1, 'allow_download' => 0, 'allow_print' => 0, 'max_views' => 50, 'max_downloads' => 5);
    }

    /**
     * @param array $data
     * @param array $policy
     * @return string|null
     */
    protected function resolveShareExpiry(array $data, array $policy)
    {
        if (!empty($data['expires_at'])) {
            return (string) $data['expires_at'];
        }
        $expiry = strtolower(trim((string) ($data['expiry'] ?? '')));
        if (strpos($expiry, '24') !== false) { return date('Y-m-d H:i:s', strtotime('+1 day')); }
        if (strpos($expiry, '30') !== false) { $days = 30; }
        elseif (strpos($expiry, '90') !== false) { $days = 90; }
        elseif (strpos($expiry, 'no') !== false) { $days = (int) ($policy['max_expiry_days'] ?? 30); }
        else { $days = (int) ($policy['default_expiry_days'] ?? 7); }
        $max = (int) ($policy['max_expiry_days'] ?? $days);
        if ($max > 0 && $days > $max) { $days = $max; }
        return date('Y-m-d H:i:s', strtotime('+' . max(1, $days) . ' days'));
    }

    /**
     * @param int $shareId
     * @param int $documentId
     * @param string $email
     * @param string $type
     * @return string
     */
    protected function createShareVerification($shareId, $documentId, $email, $type = 'password')
    {
        $token = bin2hex(random_bytes(18));
        if ($this->tableExists('dms_share_verifications')) {
            try {
                $this->dmsDb()->table('dms_share_verifications')->insert(array(
                    'share_id' => (int) $shareId,
                    'document_id' => (int) $documentId > 0 ? (int) $documentId : null,
                    'verification_token_hash' => hash('sha256', $token),
                    'verification_type' => (string) $type,
                    'recipient_email' => (string) $email,
                    'ip_address' => $this->requestIpAddress(),
                    'user_agent' => $this->requestUserAgent(),
                    'verified_at' => $this->nowDateTime(),
                    'expires_at' => date('Y-m-d H:i:s', strtotime('+30 minutes')),
                    'status' => 'active',
                ));
            } catch (\Throwable $e) { /* ignore; token still returned for current request */ }
        }
        return $token;
    }

    /**
     * @param int $shareId
     * @param string $token
     * @return bool
     */
    protected function isValidShareVerification($shareId, $token)
    {
        $token = trim((string) $token);
        if ($token === '') { return false; }
        if (!$this->tableExists('dms_share_verifications')) { return false; }
        try {
            $row = $this->dmsDb()->table('dms_share_verifications')
                ->where('share_id', (int) $shareId)
                ->where('verification_token_hash', hash('sha256', $token))
                ->where('status', 'active')
                ->where('expires_at >=', $this->nowDateTime())
                ->get()->getRowArray();
            return !empty($row);
        } catch (\Throwable $e) { return false; }
    }

    /**
     * @param array $shareRow
     * @param string $email
     * @return void
     */
    protected function issueShareOtp(array $shareRow, $email)
    {
        if (!$this->tableExists('dms_share_otp_codes')) { return; }
        $email = trim((string) $email);
        if ($email === '' || strpos($email, '@') === false) { return; }
        try {
            $otp = (string) random_int(100000, 999999);
            $this->dmsDb()->table('dms_share_otp_codes')->insert(array(
                'share_id' => (int) ($shareRow['id'] ?? 0),
                'document_id' => (int) ($shareRow['document_id'] ?? 0),
                'recipient_email' => $email,
                'otp_hash' => password_hash($otp, PASSWORD_DEFAULT),
                'delivery_status' => 'queued',
                'attempts' => 0,
                'max_attempts' => 5,
                'expires_at' => date('Y-m-d H:i:s', strtotime('+10 minutes')),
                'created_at' => $this->nowDateTime(),
            ));
            $mail = new DmsEmailDeliveryModel();
            $mail->queueEmail(array(
                'document_id' => (int) ($shareRow['document_id'] ?? 0),
                'recipient_email' => $email,
                'subject' => 'DMS secure share OTP',
                'body' => 'Your DMS secure share OTP is: ' . $otp . '. It expires in 10 minutes.',
                'html_body' => '<p>Your DMS secure share OTP is: <strong>' . htmlspecialchars($otp, ENT_QUOTES, 'UTF-8') . '</strong></p><p>It expires in 10 minutes.</p>',
                'event_key' => 'external_share_otp',
                'priority' => 'high',
            ));
        } catch (\Throwable $e) { log_message('error', 'DMS share OTP issue failed: ' . $e->getMessage()); }
    }

    /**
     * @param int $shareId
     * @param string $otp
     * @return bool
     */
    protected function verifyShareOtp($shareId, $otp)
    {
        if (!$this->tableExists('dms_share_otp_codes')) { return false; }
        try {
            $row = $this->dmsDb()->table('dms_share_otp_codes')
                ->where('share_id', (int) $shareId)
                ->where('expires_at >=', $this->nowDateTime())
                ->where('verified_at', null)
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
            if (empty($row)) { return false; }
            $attempts = (int) ($row['attempts'] ?? 0) + 1;
            $valid = password_verify((string) $otp, (string) ($row['otp_hash'] ?? ''));
            $this->dmsDb()->table('dms_share_otp_codes')->where('id', (int) $row['id'])->update(array(
                'attempts' => $attempts,
                'delivery_status' => $valid ? 'verified' : 'failed',
                'verified_at' => $valid ? $this->nowDateTime() : null,
            ));
            return $valid;
        } catch (\Throwable $e) { return false; }
    }

    /**
     * @param int $shareId
     * @param int $documentId
     * @param string $eventType
     * @param string $status
     * @param string $reason
     * @param string $email
     * @return void
     */
    protected function logExternalShareAccess($shareId, $documentId, $eventType, $status, $reason = '', $email = '')
    {
        if (!$this->tableExists('dms_external_share_access_logs')) { return; }
        try {
            $this->dmsDb()->table('dms_external_share_access_logs')->insert(array(
                'share_id' => (int) $shareId > 0 ? (int) $shareId : null,
                'document_id' => (int) $documentId > 0 ? (int) $documentId : null,
                'event_type' => (string) $eventType,
                'access_email' => (string) $email,
                'access_status' => (string) $status,
                'failure_reason' => (string) $reason,
                'ip_address' => $this->requestIpAddress(),
                'user_agent' => $this->requestUserAgent(),
                'created_at' => $this->nowDateTime(),
            ));
        } catch (\Throwable $e) { /* ignore */ }
    }

    /**
     * @return bool
     */
    private function hasSharingTables()
    {
        return $this->tableExists('dms_document_shares');
    }

    /**
     * @param array $row
     * @param bool  $external
     * @return array
     */
    private function formatShareRow(array $row, $external)
    {
        $formatted = array(
            'id' => (int) ($row['id'] ?? 0),
            'document_id' => (int) ($row['document_id'] ?? 0),
            'title' => $this->documentTitle($row),
            'document_title' => $this->documentTitle($row),
            'module' => (string) ($row['module_name'] ?? 'Admin'),
            'shared_with' => (string) ($row['shared_with_name'] ?? ''),
            'shared_with_name' => (string) ($row['shared_with_name'] ?? ''),
            'shared_with_type' => (string) ($row['shared_with_type'] ?? ($external ? 'External' : 'User')),
            'permission' => (string) ($row['permission_level'] ?? $row['permission'] ?? 'View'),
            'shared_by' => (string) ($row['shared_by_name'] ?? ''),
            'shared_by_name' => (string) ($row['shared_by_name'] ?? ''),
            'expires_at' => (string) ($row['expires_at'] ?? ''),
            'status' => (string) ($row['share_status'] ?? (!empty($row['expires_at']) && strtotime($row['expires_at']) < time() ? 'Expired' : 'Active')),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'is_external' => $external,
            'is_restricted_share' => isset($row['is_restricted_share']) ? (int) $row['is_restricted_share'] : 0,
            'requires_approval' => isset($row['requires_approval']) ? (int) $row['requires_approval'] : 0,
            'share_reason' => (string) ($row['share_reason'] ?? ''),
            'security_level' => (string) ($row['security_level'] ?? ''),
            'document_scope' => (string) ($row['document_scope'] ?? ''),
            'restricted_access_policy' => (string) ($row['restricted_access_policy'] ?? ''),
            'allow_preview' => isset($row['allow_preview']) ? (int) $row['allow_preview'] : 1,
            'allow_download' => isset($row['allow_download']) ? (int) $row['allow_download'] : 0,
            'allow_print' => isset($row['allow_print']) ? (int) $row['allow_print'] : 0,
            'password_required' => isset($row['password_required']) ? (int) $row['password_required'] : 0,
            'otp_required' => isset($row['otp_required']) ? (int) $row['otp_required'] : 0,
            'access_count' => isset($row['access_count']) ? (int) $row['access_count'] : 0,
            'max_views' => isset($row['max_views']) ? (int) $row['max_views'] : null,
        );

        if ($external) {
            $formatted['email'] = (string) ($row['shared_with_name'] ?? '');
            $formatted['recipient_email'] = (string) ($row['shared_with_name'] ?? '');
            $token = (string) ($row['share_token'] ?? $row['access_code'] ?? '');
            $formatted['access_code'] = $token;
            $formatted['share_link'] = $token !== '';
        }

        return $formatted;
    }
}
