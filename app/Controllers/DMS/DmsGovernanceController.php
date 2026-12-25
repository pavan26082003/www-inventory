<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsGovernanceModel;

/**
 * Governance controller for DMS governance pages.
 *
 * Handles Shared Documents, Expiry & Retention, Archive, Trash and Audit Logs.
 * Access checks, audit helpers and notifications remain controller-owned.
 * PHP 7.4.33 compatible.
 */
class DmsGovernanceController extends DmsBaseController
{
    /** @var DmsGovernanceModel */
    protected $governanceModel;

    protected function governanceModel()
    {
        if (!$this->governanceModel) {
            $this->governanceModel = new DmsGovernanceModel();
        }
        return $this->governanceModel;
    }

    public function sharedDocuments()
    {
        return $this->renderGovernancePage('shared-documents', 'shared_documents', 'Shared Documents');
    }

    public function expiryRetention()
    {
        return $this->renderGovernancePage('expiry-retention', 'expiry_retention', 'Expiry & Retention');
    }

    public function archive()
    {
        return $this->renderGovernancePage('archive', 'archive', 'Archive');
    }

    public function trash()
    {
        return $this->renderGovernancePage('trash', 'trash', 'Trash');
    }

    public function auditLogs()
    {
        return $this->renderGovernancePage('audit-logs', 'audit_logs', 'Audit Logs');
    }

    public function sharedDocumentsData()
    {
        return $this->governanceData('shared-documents');
    }

    public function expiryRetentionData()
    {
        return $this->governanceData('expiry-retention');
    }

    public function archiveData()
    {
        return $this->governanceData('archive');
    }

    public function trashData()
    {
        return $this->governanceData('trash');
    }

    public function auditLogsData()
    {
        return $this->governanceData('audit-logs');
    }

    public function sharedDocumentsStats()
    {
        return $this->governanceStats('shared-documents');
    }

    public function expiryRetentionStats()
    {
        return $this->governanceStats('expiry-retention');
    }

    public function archiveStats()
    {
        return $this->governanceStats('archive');
    }

    public function trashStats()
    {
        return $this->governanceStats('trash');
    }

    public function auditLogsStats()
    {
        return $this->governanceStats('audit-logs');
    }

    protected function renderGovernancePage($pageSlug, $viewSlug, $title)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }

        $pageData = $this->governanceModel()->getPageData($pageSlug, $this->collectGovernanceFilters());
        $demo = $this->contextualDemoData();
        $ui = $this->dmsUiDataService();
        $ctx = $this->userContext();

        // Expiry & Retention must use the same authoritative actor-scoped
        // document list as the Document Library. The governance model has its
        // own legacy actor filter and may legitimately return an empty list even
        // when contextualDemoData() already contains visible database records.
        // Hydrate/enrich those visible records instead of replacing them with an
        // empty secondary query result.
        if ($pageSlug === 'expiry-retention') {
            $pageData = $this->hydrateExpiryRetentionPageData($pageData, $demo);
        } elseif ($pageSlug === 'archive' || $pageSlug === 'trash') {
            $pageData = $this->hydrateLifecyclePageData($pageSlug, $pageData);
        } elseif ($pageSlug === 'audit-logs') {
            $pageData = $this->hydrateAuditPageData($pageData);
        }

        if ($pageSlug === 'shared-documents') {
            $ctxUserId = (int) ($ctx['user_id'] ?? 0);
            $ctxEmail = (string) ($ctx['email'] ?? '');
            $governanceShares = isset($pageData['shares']) && is_array($pageData['shares']) ? $pageData['shares'] : array();
            $contextualShares = isset($demo['shares']) && is_array($demo['shares']) ? $demo['shares'] : array();
            // Prefer the actor-scoped contextual list (joined titles + direction).
            // Fall back to governance-model rows, then normalize once so doc_id /
            // document_id / expiry / recipient email stay intact for Open + Edit.
            $sourceShares = !empty($contextualShares) ? $contextualShares : $governanceShares;
            if (empty($sourceShares) && !empty($governanceShares)) {
                $sourceShares = $governanceShares;
            }
            $demo['shares'] = $ui->normalizeShareRows($sourceShares, $ctxUserId, $ctxEmail);
            $pageData['shares'] = $demo['shares'];
            $pageData['internal_shares'] = $demo['shares'];
        } elseif ($pageSlug === 'expiry-retention') {
            $normalizedDocuments = isset($pageData['documents']) && is_array($pageData['documents'])
                ? $pageData['documents']
                : array();
            $normalizedRules = isset($pageData['retention_rules']) && is_array($pageData['retention_rules'])
                ? $pageData['retention_rules']
                : array();
            $demo['documents'] = $normalizedDocuments;
            $demo['categories'] = $normalizedRules;
            $demo['departments'] = $this->governanceDepartments($normalizedDocuments);
        } elseif ($pageSlug === 'archive') {
            $normalizedDocuments = $ui->normalizeDocumentRows(
                isset($pageData['documents']) && is_array($pageData['documents']) ? $pageData['documents'] : array()
            );
            $demo['archived_documents'] = $normalizedDocuments;
            $demo['departments'] = $this->governanceDepartments($normalizedDocuments);
            $pageData['documents'] = $normalizedDocuments;
        } elseif ($pageSlug === 'trash') {
            $normalizedDocuments = $ui->normalizeDocumentRows(
                isset($pageData['documents']) && is_array($pageData['documents']) ? $pageData['documents'] : array()
            );
            $demo['trash_documents'] = $normalizedDocuments;
            $pageData['documents'] = $normalizedDocuments;
        } elseif ($pageSlug === 'audit-logs') {
            $demo['audit_logs'] = $this->normalizeAuditLogsForView(
                isset($pageData['logs']) && is_array($pageData['logs']) ? $pageData['logs'] : array()
            );
        }

        $data = array(
            'page_slug' => $pageSlug,
            'page_title' => $title,
            'module_group' => 'Governance',
            'demo' => $demo,
            'governance_page_data' => $pageData,
        );
        if ($pageSlug === 'audit-logs') {
            $data['audit_rows'] = isset($pageData['logs']) && is_array($pageData['logs']) ? $pageData['logs'] : array();
            $data['audit_stats'] = isset($pageData['stats']) ? $pageData['stats'] : array();
        }

        return $this->renderPagePartial('dms/pages/' . $viewSlug, $data);
    }

    /**
     * @param array<int,array<string,mixed>> $documents
     * @return array<int,string>
     */
    protected function governanceDepartments(array $documents)
    {
        $departments = array();
        foreach ($documents as $document) {
            $name = trim((string) ($document['department'] ?? $document['department_name'] ?? ''));
            if ($name !== '') { $departments[$name] = true; }
        }
        $items = array_keys($departments);
        natcasesort($items);
        return array_values($items);
    }

    protected function normalizeAuditLogsForView(array $rows)
    {
        $logs = array();
        foreach ($rows as $row) {
            $logs[] = array(
                'time' => (string) ($row['created_at'] ?? $row['event_time'] ?? $row['updated_at'] ?? ''),
                'user' => (string) ($row['user_name'] ?? $row['created_by_name'] ?? 'System'),
                'action' => (string) ($row['action'] ?? $row['event_type'] ?? 'activity'),
                'doc' => (string) ($row['document_no'] ?? $row['document_title'] ?? ('Document #' . (string) ($row['document_id'] ?? ''))),
                'module' => (string) ($row['module_name'] ?? $row['module'] ?? 'DMS'),
                'ref' => (string) ($row['reference_no'] ?? $row['document_id'] ?? $row['id'] ?? ''),
                'status' => (string) ($row['status'] ?? 'Success'),
                'severity' => (string) ($row['severity'] ?? 'info'),
                'description' => (string) ($row['description'] ?? $row['action_reason'] ?? ''),
            );
        }
        return $logs;
    }

    protected function governanceData($pageSlug)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () use ($pageSlug) {
            $ctx = $this->userContext();
            $demo = $this->contextualDemoData();
            $data = $this->governanceModel()->getPageData($pageSlug, $this->collectGovernanceFilters());
            if ($pageSlug === 'expiry-retention') {
                $data = $this->hydrateExpiryRetentionPageData($data, $demo);
            } elseif ($pageSlug === 'archive' || $pageSlug === 'trash') {
                $data = $this->hydrateLifecyclePageData($pageSlug, $data);
            } elseif ($pageSlug === 'audit-logs') {
                $data = $this->hydrateAuditPageData($data);
            } elseif ($pageSlug === 'shared-documents') {
                $ui = $this->dmsUiDataService();
                $sourceShares = !empty($demo['shares']) && is_array($demo['shares'])
                    ? $demo['shares']
                    : (isset($data['shares']) && is_array($data['shares']) ? $data['shares'] : array());
                $normalized = $ui->normalizeShareRows(
                    $sourceShares,
                    (int) ($ctx['user_id'] ?? 0),
                    (string) ($ctx['email'] ?? '')
                );
                $data['shares'] = $normalized;
                $data['internal_shares'] = $normalized;
            }
            return $this->jsonSuccess($data, 200, 'Governance data loaded.');
        });
    }

    protected function governanceStats($pageSlug)
    {
        $denied = $this->requireDmsPageAccess($pageSlug);
        if ($denied !== null) { return $denied; }
        return $this->safeJson(function () use ($pageSlug) {
            if ($pageSlug === 'expiry-retention') {
                $data = $this->governanceModel()->getPageData($pageSlug, $this->collectGovernanceFilters());
                $data = $this->hydrateExpiryRetentionPageData($data, $this->contextualDemoData());
                $stats = isset($data['stats']) && is_array($data['stats']) ? $data['stats'] : array();
            } elseif ($pageSlug === 'archive' || $pageSlug === 'trash') {
                $data = $this->governanceModel()->getPageData($pageSlug, $this->collectGovernanceFilters());
                $data = $this->hydrateLifecyclePageData($pageSlug, $data);
                $stats = isset($data['stats']) && is_array($data['stats']) ? $data['stats'] : array();
            } elseif ($pageSlug === 'audit-logs') {
                $data = $this->hydrateAuditPageData(array());
                $stats = isset($data['stats']) && is_array($data['stats']) ? $data['stats'] : array();
            } else {
                $stats = $this->governanceModel()->getStatsOnly($pageSlug, $this->collectGovernanceFilters());
            }
            return $this->jsonSuccess($stats, 200, 'Governance stats loaded.');
        });
    }


    public function applyRetentionRule()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->applyRetentionRuleAction($payload);
        }, 'dms.retention.manage', 'apply_retention_rule');
    }

    public function placeLegalHold()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->placeLegalHoldAction($payload);
        }, 'dms.retention.legal_hold', 'place_legal_hold');
    }

    public function releaseLegalHold()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->releaseLegalHoldAction($payload);
        }, 'dms.retention.legal_hold', 'release_legal_hold');
    }

    public function archiveDocument()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->archiveRetentionAction($payload);
        }, 'dms.retention.archive', 'archive_document');
    }

    public function restoreDocument()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->restoreRetentionAction($payload);
        }, 'dms.retention.archive', 'restore_document');
    }

    public function requestDisposal()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->requestDisposalAction($payload);
        }, 'dms.retention.dispose', 'request_disposal');
    }

    public function approveDisposal()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->approveDisposalAction($payload);
        }, 'dms.retention.dispose', 'approve_disposal');
    }

    public function rejectDisposal()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->rejectDisposalAction($payload);
        }, 'dms.retention.dispose', 'reject_disposal');
    }

    public function completeDisposal()
    {
        return $this->handleGovernanceAction(function (array $payload) {
            return $this->governanceModel()->completeDisposalAction($payload);
        }, 'dms.retention.dispose', 'complete_disposal');
    }

    protected function handleGovernanceAction(callable $handler, $permissionKey = 'dms.retention.manage', $actionLabel = 'retention_governance')
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }

        return $this->safeJson(function () use ($handler) {
            $payload = $this->collectPostPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            if ($documentId <= 0) {
                return $this->jsonError('Document ID is required.');
            }
            $denied = $this->requireDmsPermission($permissionKey, $actionLabel, $documentId);
            if ($denied !== null) { return $denied; }
            $denied = $this->requireDocumentPermission($documentId, 'manage', $actionLabel);
            if ($denied !== null) { return $denied; }
            $result = $handler($payload);
            return $this->respondModelResult($result);
        });
    }


    /**
     * Archive and Trash must use the same authoritative permission resolver as
     * Document Library. The legacy governance actor query can return an empty
     * result for managers/admins who can legitimately see the document through
     * role/module rules. Query the requested lifecycle state through the base
     * controller's visibility scope and then normalize it for the page.
     *
     * @param string $pageSlug
     * @param array<string,mixed> $pageData
     * @return array<string,mixed>
     */
    protected function hydrateLifecyclePageData($pageSlug, array $pageData)
    {
        $pageSlug = strtolower(trim((string) $pageSlug));
        $scope = $pageSlug === 'trash' ? 'trash' : 'archive';
        $ui = $this->dmsUiDataService();
        $documents = $ui->normalizeDocumentRows(
            $this->databaseLifecycleDocumentsForUi($scope, 250)
        );

        $pageData['documents'] = $documents;
        if ($scope === 'archive') {
            $view = $ui->archiveView(array('archived_documents' => $documents));
            $pageData['stats'] = array_merge(
                isset($pageData['stats']) && is_array($pageData['stats']) ? $pageData['stats'] : array(),
                array(
                    'documents' => (int) $view['count'],
                    'archived_documents' => (int) $view['count'],
                    'storage_used' => (string) $view['total_size'],
                )
            );
        } else {
            $view = $ui->trashView(array('trash_documents' => $documents));
            $pageData['stats'] = array_merge(
                isset($pageData['stats']) && is_array($pageData['stats']) ? $pageData['stats'] : array(),
                array(
                    'documents' => count($documents),
                    'items_in_trash' => count($documents),
                )
            );
        }

        return $pageData;
    }

    /**
     * Build audit rows from the same tenant and document visibility resolver used
     * by Document Library. This replaces the legacy governance actor scope that
     * could return zero rows for valid users and fixes the AJAX/page mismatch.
     *
     * @param array<string,mixed> $pageData
     * @return array<string,mixed>
     */
    protected function hydrateAuditPageData(array $pageData)
    {
        $logs = $this->databaseAuditLogsForUi($this->collectGovernanceFilters(), 250);
        $stats = array(
            'total_events' => count($logs),
            'warnings' => 0,
            'failed' => 0,
            'success' => 0,
        );
        foreach ($logs as $log) {
            $severity = strtolower((string) ($log['severity'] ?? 'info'));
            $status = strtolower((string) ($log['status'] ?? 'success'));
            if (in_array($severity, array('warning', 'high', 'critical', 'danger'), true)) {
                $stats['warnings']++;
            }
            if (strpos($status, 'fail') !== false || strpos($status, 'denied') !== false || strpos($status, 'reject') !== false) {
                $stats['failed']++;
            } else {
                $stats['success']++;
            }
        }
        $pageData['logs'] = $logs;
        $pageData['audit_logs'] = $logs;
        $pageData['stats'] = $stats;
        $pageData['data_source'] = 'database';
        return $pageData;
    }

    /**
     * Build Expiry & Retention data from the same permission-scoped database
     * documents already used by the main DMS library, then enrich matching rows
     * with governance-specific fields when the secondary query returns them.
     *
     * @param array<string,mixed> $pageData
     * @param array<string,mixed> $contextData
     * @return array<string,mixed>
     */
    protected function hydrateExpiryRetentionPageData(array $pageData, array $contextData)
    {
        $ui = $this->dmsUiDataService();
        $visibleDocuments = isset($contextData['documents']) && is_array($contextData['documents'])
            ? $contextData['documents']
            : array();
        if (empty($visibleDocuments)) {
            $visibleDocuments = $ui->normalizeDocumentRows($this->databaseLifecycleDocumentsForUi('active', 1000));
        }
        $governanceDocuments = $ui->normalizeDocumentRows(
            isset($pageData['documents']) && is_array($pageData['documents'])
                ? $pageData['documents']
                : array()
        );

        $documents = $this->mergeVisibleGovernanceDocuments($visibleDocuments, $governanceDocuments);
        $rules = $ui->normalizeRetentionRules(
            isset($pageData['retention_rules']) && is_array($pageData['retention_rules'])
                ? $pageData['retention_rules']
                : array()
        );

        $pageData['documents'] = $documents;
        $pageData['retention_rules'] = $rules;

        $view = $ui->expiryRetentionView(array(
            'documents' => $documents,
            'categories' => $rules,
        ), 60);
        $existingStats = isset($pageData['stats']) && is_array($pageData['stats']) ? $pageData['stats'] : array();
        $pageData['stats'] = array_merge($existingStats, array(
            'expiring_soon' => count($view['expiringSoon']),
            'expired' => count($view['expired']),
            'no_expiry_set' => (int) $view['noExpiryCount'],
            'retention_policies' => count($rules),
            'documents' => count($documents),
        ));

        return $pageData;
    }

    /**
     * Keep the library's authoritative visibility set. Governance rows may only
     * enrich matching documents; they must never broaden access or erase the
     * visible list merely because a secondary query returned zero rows.
     *
     * @param array<int,array<string,mixed>> $visibleDocuments
     * @param array<int,array<string,mixed>> $governanceDocuments
     * @return array<int,array<string,mixed>>
     */
    protected function mergeVisibleGovernanceDocuments(array $visibleDocuments, array $governanceDocuments)
    {
        if (empty($visibleDocuments)) {
            return $governanceDocuments;
        }
        if (empty($governanceDocuments)) {
            return array_values($visibleDocuments);
        }

        $governanceById = array();
        foreach ($governanceDocuments as $document) {
            if (!is_array($document)) { continue; }
            $id = (int) ($document['db_id'] ?? $document['id'] ?? 0);
            if ($id > 0) { $governanceById[$id] = $document; }
        }

        $merged = array();
        foreach ($visibleDocuments as $document) {
            if (!is_array($document)) { continue; }
            $id = (int) ($document['db_id'] ?? $document['id'] ?? 0);
            if ($id > 0 && isset($governanceById[$id])) {
                // Base/library values establish visibility and normalized labels;
                // governance values add the latest retention lifecycle fields.
                $document = array_merge($document, $governanceById[$id]);
            }
            $merged[] = $document;
        }
        return array_values($merged);
    }

    protected function collectGovernanceFilters()
    {
        $ctx = $this->userContext();
        return array(
            'search' => trim((string) $this->request->getGet('search')),
            'module' => trim((string) $this->request->getGet('module')),
            'status' => trim((string) $this->request->getGet('status')),
            'document_type' => trim((string) $this->request->getGet('document_type')),
            'severity' => trim((string) $this->request->getGet('severity')),
            'action' => trim((string) $this->request->getGet('action')),
            'document_id' => (int) $this->request->getGet('document_id'),
            'retention_status' => trim((string) $this->request->getGet('retention_status')),
            'disposal_approval_status' => trim((string) $this->request->getGet('disposal_approval_status')),
            'from_date' => trim((string) $this->request->getGet('from_date')),
            'to_date' => trim((string) $this->request->getGet('to_date')),
            // Actor and tenant identity are server-derived. Request parameters may not
            // impersonate another ERP user or select an unauthorized company/branch.
            'user_id' => (int) ($ctx['user_id'] ?? 0),
            'brand_id' => (int) ($ctx['brand_id'] ?? 0),
            'branch_id' => (int) ($ctx['branch_id'] ?? 0),
            'department_id' => (int) ($ctx['department_id'] ?? 0),
            'actor_role' => (string) ($ctx['role_key'] ?? 'employee'),
            'actor_is_admin' => !empty($ctx['is_admin']) ? 1 : 0,
            'department_name' => (string) ($ctx['department_name'] ?? ''),
            'actor_email' => (string) ($ctx['email'] ?? ''),
            'role_keys' => (array) ($ctx['role_keys'] ?? array()),
            'module_codes' => (array) ($ctx['module_codes'] ?? $ctx['allowed_modules'] ?? array()),
            'team_ids' => (array) ($ctx['team_ids'] ?? array()),
            'team_names' => (array) ($ctx['team_names'] ?? array()),
            'strict_actor_scope' => 1,
        );
    }
}
