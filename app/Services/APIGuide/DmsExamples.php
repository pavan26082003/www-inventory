<?php

namespace App\Services\APIGuide;

/**
 * Documentation examples for DMS guide pages.
 * Batch 1 health, document library, and UI documents: 611-619.
 * Batch 2 dashboard and approvals: 620-625.
 * Batch 3 sharing, access, and context documents: 626-637.
 * Batch 4 module document store and upload helpers: 638-642.
 * Batch 5 confidential vault: 643-650.
 */
class DmsExamples
{
    public static function isGuidePage($endpointId)
    {
        $endpointId = (int) $endpointId;
        return $endpointId >= 611 && $endpointId <= 650;
    }

    public static function isDocumented($endpointId)
    {
        return in_array((int) $endpointId, array(611, 617, 620, 631, 632, 633, 634, 635, 636, 643, 645, 646), true);
    }

    public static function isMultiple($endpointId)
    {
        return in_array((int) $endpointId, array(625, 627, 628, 629, 630, 642, 644), true);
    }

    public static function isUnverified($endpointId)
    {
        return (int) $endpointId === 624;
    }

    public static function usesSimulator($endpointId)
    {
        return self::isGuidePage($endpointId)
            && !self::isDocumented($endpointId)
            && !self::isUnverified($endpointId);
    }

    public static function responseStatus($endpointId)
    {
        return self::isUnverified($endpointId) ? 404 : 200;
    }

    public static function failureJson($endpointId)
    {
        if (!self::isUnverified($endpointId)) {
            return '';
        }

        return self::encode(array(
            'success' => false,
            'message' => 'Approval not found.',
        ));
    }

    public static function exampleJson($endpointId)
    {
        $endpointId = (int) $endpointId;
        if ($endpointId === 612) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'items' => array(self::libraryRow()),
                    'documents' => array(self::libraryRow()),
                    'total' => 1,
                ),
                'message' => 'Documents loaded.',
            ));
        }
        if ($endpointId === 613) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'document' => self::libraryRow(),
                ),
                'message' => 'Document loaded.',
            ));
        }
        if ($endpointId === 614) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'id' => 101,
                    'document_no' => 'DOC-1001',
                    'title' => 'Vendor Agreement',
                    'file_name' => 'vendor-agreement.pdf',
                    'linked_record' => array(
                        'module' => 'Procurement',
                        'record_type' => 'Purchase Order',
                        'record_id' => '44',
                        'record_no' => 'PO-1001',
                        'record_label' => 'PO-1001',
                    ),
                    'lifecycle' => array(
                        'lifecycle_status' => 'uploaded',
                        'workflow_status' => 'not_started',
                        'approval_status' => 'not_required',
                    ),
                    'recent_activity' => array(
                        'source' => 'database',
                        'timeline' => array(
                            array(
                                'id' => 7,
                                'action' => 'uploaded',
                                'actor' => 'Guide User',
                                'details' => 'Stored vendor agreement DOC-1001.',
                                'created_at' => '2026-10-01 09:00:00',
                            ),
                        ),
                    ),
                ),
                'message' => 'Passport loaded.',
            ));
        }
        if ($endpointId === 615) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'success' => true,
                    'document_id' => 101,
                    'title' => 'Vendor Agreement',
                    'file_name' => 'vendor-agreement.pdf',
                    'mime_type' => 'application/pdf',
                    'preview_mode' => 'pdf',
                    'preview_status' => 'ready',
                    'has_file' => true,
                    'view_url' => 'https://example.invalid/index.php/dms/document-vault/view/101',
                    'preview_url' => 'https://example.invalid/index.php/dms/document-vault/view/101',
                    'download_url' => 'https://example.invalid/index.php/dms/document-vault/file/101',
                    'storage_path' => 'synthetic/dms/vendor-agreement.pdf',
                    'content_text' => '',
                    'content_fields' => array(),
                    'fallback_message' => '',
                ),
                'message' => 'Preview loaded.',
            ));
        }
        if ($endpointId === 616) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'activity' => array(
                        'source' => 'database',
                        'timeline' => array(
                            array(
                                'id' => 7,
                                'action' => 'uploaded',
                                'actor' => 'Guide User',
                                'details' => 'Stored vendor agreement DOC-1001.',
                                'created_at' => '2026-10-01 09:00:00',
                            ),
                        ),
                    ),
                    'versions' => array(
                        'source' => 'database',
                        'versions' => array(
                            array(
                                'id' => 3,
                                'document_id' => 101,
                                'version_no' => '1.0',
                                'file_name' => 'vendor-agreement.pdf',
                                'is_current' => true,
                            ),
                        ),
                    ),
                ),
                'message' => 'Workflow loaded.',
            ));
        }
        if ($endpointId === 618) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'documents' => array(self::uiRow()),
                    'data_source' => 'database',
                    'total' => 1,
                ),
                'message' => 'DMS UI documents loaded.',
            ));
        }
        if ($endpointId === 619) {
            $row = self::uiRow();
            return self::encode(array(
                'success' => true,
                'data' => $row,
                'message' => 'Document loaded.',
            ));
        }
        if ($endpointId === 621) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'items' => array(self::uiRow()),
                    'documents' => array(self::uiRow()),
                ),
                'message' => 'Recent documents loaded.',
            ));
        }
        if ($endpointId === 622) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'stats' => self::statsMap(),
                    'documents' => array(self::uiRow()),
                    'recent_documents' => array(self::uiRow()),
                ),
                'message' => 'Dashboard bootstrap loaded.',
            ));
        }
        if ($endpointId === 623) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'items' => array(
                        array(
                            'id' => 301,
                            'document_id' => 101,
                            'document_title' => 'Vendor Agreement',
                            'approval_status' => 'Pending',
                        ),
                    ),
                    'esign_requests' => array(),
                    'stats' => array(
                        'pending' => 1,
                        'approved' => 0,
                        'rejected' => 0,
                        'overdue' => 0,
                        'esign_pending' => 0,
                        'signed' => 0,
                    ),
                ),
            ));
        }
        if ($endpointId === 625) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'success' => true,
                    'message' => 'Approval action saved.',
                    'status' => 'Approved',
                    'workflow' => array(
                        'success' => false,
                        'skipped' => true,
                        'message' => 'Workflow engine is not active.',
                    ),
                ),
            ));
        }
        if ($endpointId === 626) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'source' => 'database',
                    'internal' => array(
                        'source' => 'database',
                        'shares' => array(self::shareRow()),
                        'total' => 1,
                    ),
                    'external' => array(
                        'source' => 'database',
                        'shares' => array(),
                        'total' => 0,
                    ),
                    'access_requests' => array(
                        'source' => 'database',
                        'requests' => array(self::accessRequestRow()),
                        'total' => 1,
                    ),
                    'permission_levels' => array('Viewer', 'Commenter', 'Editor', 'Manager'),
                    'expiry_options' => array('24 hours', '7 days', '30 days', '90 days', 'No expiry'),
                    'share_targets' => array('user', 'role', 'team', 'department', 'module', 'external'),
                ),
                'message' => 'Sharing data loaded.',
            ));
        }
        if ($endpointId === 627 || $endpointId === 628) {
            return self::encode(self::shareSuccess('Share created successfully.', ''));
        }
        if ($endpointId === 629 || $endpointId === 630) {
            return self::encode(self::shareSuccess('Share created successfully.', 'share_demo_7f3a91'));
        }
        if ($endpointId === 638 || $endpointId === 639) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'success' => true,
                    'message' => 'Module document registered into DMS.',
                    'document_id' => 101,
                    'document_no' => 'DMS-SALES-1001',
                    'version' => 1,
                    'version_no' => '1.0',
                    'status' => 'stored',
                    'processing_status' => 'queued',
                    'processing' => array(
                        'document_id' => 101,
                        'processing_status' => 'queued',
                    ),
                    'module_name' => 'sales',
                    'source_module' => 'sales',
                    'target_module' => '',
                    'record_type' => 'invoice',
                    'record_no' => 'INV-1001',
                    'document_type' => 'Agreement',
                    'document_scope' => 'erp_record',
                    'confidentiality' => 'Internal',
                    'file_name' => 'vendor-agreement.pdf',
                ),
                'message' => 'Module document registered into DMS.',
            ));
        }
        if ($endpointId === 640) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'document' => array(
                        'id' => 101,
                        'document_no' => 'DOC-1001',
                        'title' => 'Vendor Agreement',
                        'document_title' => 'Vendor Agreement',
                        'module_name' => 'sales',
                        'file_name' => 'vendor-agreement.pdf',
                        'file_exists' => 1,
                    ),
                ),
                'message' => 'Document loaded.',
            ));
        }
        if ($endpointId === 641) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'items' => array(
                        'source' => 'catalog',
                        'templates' => array(
                            array(
                                'id' => 1,
                                'key' => 'vendor-agreement',
                                'name' => 'Vendor Agreement',
                                'module' => 'sales',
                                'document_type' => 'Agreement',
                                'status' => 'active',
                            ),
                        ),
                        'note' => 'DMS fills templates from ERP module data only. Business values are calculated by the source ERP module.',
                    ),
                ),
            ));
        }
        if ($endpointId === 642) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'found' => true,
                    'source' => 'database',
                    'module' => 'sales',
                    'record_id' => 'INV-1001',
                    'record_type' => 'invoice',
                    'record_label' => 'INV-1001',
                    'record_summary' => array('found' => true),
                    'erp_summary' => array('found' => true),
                    'existing_documents' => array(
                        array(
                            'id' => 101,
                            'title' => 'Vendor Agreement',
                            'status' => 'Approved',
                            'document_type' => 'Agreement',
                        ),
                    ),
                    'completeness' => array(),
                    'suggested_document_types' => array(),
                    'required_checklist' => array('items' => array()),
                ),
            ));
        }
        if ($endpointId === 644) {
            return self::encode(self::vaultEnvelope(
                'Vault code created. Vault is locked — enter the code to open confidential documents.',
                false
            ));
        }
        if ($endpointId === 647) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'documents' => array(self::vaultDocumentRow()),
                    'total' => 1,
                    'vault' => self::vaultStatus(true),
                ),
                'message' => 'Confidential documents loaded.',
            ));
        }
        if ($endpointId === 648) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'documents' => array(
                        array(
                            'id' => 102,
                            'title' => 'Vendor Agreement',
                            'document_no' => 'DOC-1002',
                            'department' => 'Sales',
                            'security_level' => 'internal',
                            'has_file' => true,
                        ),
                    ),
                    'total' => 1,
                    'vault' => self::vaultStatus(false),
                ),
                'message' => 'Vault add candidates loaded.',
            ));
        }
        if ($endpointId === 649) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'updated' => 1,
                    'skipped' => 0,
                    'documents' => array(self::vaultDocumentRow()),
                    'vault' => self::vaultStatus(true),
                ),
                'message' => '1 document(s) added to the confidential vault.',
            ));
        }
        if ($endpointId === 650) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'updated' => 1,
                    'skipped' => 0,
                    'documents' => array(),
                    'vault' => self::vaultStatus(true),
                ),
                'message' => '1 document(s) removed from the confidential vault.',
            ));
        }
        if ($endpointId === 637) {
            return self::encode(array(
                'success' => true,
                'data' => array(
                    'module' => 'sales',
                    'record_type' => 'invoice',
                    'record_id' => 'INV-1001',
                    'documents' => array(
                        array(
                            'document_id' => 101,
                            'document_no' => 'DOC-1001',
                            'title' => 'Vendor Agreement',
                            'document_type' => 'Agreement',
                            'source_module' => 'sales',
                            'relation_type' => 'related',
                            'mime_type' => 'application/pdf',
                            'status' => 'active',
                        ),
                    ),
                    'total' => 1,
                ),
                'message' => 'Context documents loaded.',
            ));
        }

        return '';
    }

    public static function responseIntro($endpointId)
    {
        $endpointId = (int) $endpointId;
        if ($endpointId === 615) {
            return 'Successful JSON preview response.';
        }
        if ($endpointId === 617) {
            return 'Successful download metadata response.';
        }
        if ($endpointId === 627 || $endpointId === 628) {
            return 'Successful internal share.';
        }
        if (self::isMultiple($endpointId)) {
            return 'Response may vary based on the request or action.';
        }
        if (self::isDocumented($endpointId)) {
            return 'Successful response.';
        }
        if ($endpointId === 624) {
            return 'Current source does not return approval details. The loaded object has document.id, and the controller requires document_id, so this call is HTTP 404 JSON: Approval not found.';
        }
        if (self::isGuidePage($endpointId)) {
            return 'Returned fields may vary based on available data.';
        }

        return '';
    }

    private static function vaultStatus($unlocked)
    {
        return array(
            'has_pin' => true,
            'unlocked' => $unlocked ? true : false,
            'user_bound' => true,
            'unlock_expires_at' => $unlocked ? '2026-10-01T16:44:00+05:30' : '',
            'unlock_remaining_seconds' => $unlocked ? 1200 : 0,
            'confidential_count' => 1,
        );
    }

    private static function vaultEnvelope($message, $unlocked)
    {
        return array(
            'success' => true,
            'data' => self::vaultStatus($unlocked),
            'message' => $message,
        );
    }

    private static function vaultDocumentRow()
    {
        return array(
            'id' => 101,
            'title' => 'Vendor Agreement',
            'document_no' => 'DOC-1001',
            'department' => 'Sales',
            'status' => 'Approved',
            'security_level' => 'confidential',
            'confidentiality' => 'Confidential',
            'updated_at' => '2026-10-01 09:00:00',
        );
    }

    private static function shareSuccess($message, $token)
    {
        $token = (string) $token;
        $link = $token !== '' ? 'https://example.invalid/index.php/dms/share/' . $token : '';

        return array(
            'success' => true,
            'data' => array(
                'success' => true,
                'message' => $message,
                'share_id' => 41,
                'access_code' => $token,
                'share_link' => $link,
                'share_token' => $token,
            ),
            'message' => $message,
        );
    }

    private static function shareRow()
    {
        return array(
            'id' => 15,
            'document_id' => 101,
            'title' => 'Vendor Agreement',
            'shared_with_name' => 'guide.recipient@example.com',
            'permission' => 'Viewer',
            'status' => 'Active',
        );
    }

    private static function accessRequestRow()
    {
        return array(
            'id' => 17,
            'document_id' => 101,
            'title' => 'Vendor Agreement',
            'requested_permission' => 'Viewer',
            'status' => 'Pending Approval',
        );
    }

    private static function statsMap()
    {
        return array(
            'total_documents' => 1,
            'pending_approvals' => 0,
            'expiring_soon' => 0,
            'published' => 1,
            'archived' => 0,
            'active_shares' => 0,
            'confidential' => 0,
            'draft' => 0,
            'company_documents' => 0,
            'company_expiring_soon' => 0,
            'company_expired' => 0,
            'mandatory_company_missing' => 0,
            'ocr_pending' => 0,
            'ocr_completed' => 0,
            'metadata_review' => 0,
        );
    }

    private static function libraryRow()
    {
        return array(
            'id' => 101,
            'document_no' => 'DOC-1001',
            'title' => 'Vendor Agreement',
            'file_name' => 'vendor-agreement.pdf',
            'module' => 'Procurement',
            'document_type' => 'Agreement',
            'status' => 'Approved',
            'version' => '1.0',
        );
    }

    private static function uiRow()
    {
        return array(
            'id' => '101',
            'db_id' => 101,
            'document_no' => 'DOC-1001',
            'title' => 'Vendor Agreement',
            'file_name' => 'vendor-agreement.pdf',
            'type' => 'Agreement',
            'module' => 'Procurement',
            'status' => 'Approved',
            'version' => '1.0',
            'source' => 'database',
        );
    }

    private static function encode(array $payload)
    {
        $json = json_encode(
            $payload,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );

        return $json === false ? '' : $json;
    }
}
