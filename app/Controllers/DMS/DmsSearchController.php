<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsSearchModel;

/**
 * DMS full indexed search API controller.
 * PHP 7.4.33 compatible.
 */
class DmsSearchController extends DmsBaseController
{
    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function data()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.view', 'search_documents');
            if ($denied !== null) { return $denied; }
            $model = new DmsSearchModel();
            return $this->jsonSuccess($model->search($this->collectSearchFilters()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function suggestions()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.view', 'search_suggestions');
            if ($denied !== null) { return $denied; }
            $term = trim((string) ($this->request->getGet('q') ?: $this->request->getGet('term')));
            $model = new DmsSearchModel();
            return $this->jsonSuccess(array('suggestions' => $model->suggestions($term, $this->collectSearchFilters())));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function rebuildIndex()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $payload = $this->collectPayload();
            $documentId = (int) ($payload['document_id'] ?? 0);
            $denied = $this->requireDmsPermission('dms.documents.manage', 'rebuild_search_index', $documentId);
            if ($denied !== null) { return $denied; }
            $model = new DmsSearchModel();
            return $this->respondModelResult($model->rebuildIndex($documentId));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function saveQuery()
    {
        if (strtolower($this->request->getMethod()) !== 'post') {
            return $this->jsonError('Invalid request method.', 405);
        }
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.view', 'save_search_query');
            if ($denied !== null) { return $denied; }
            $model = new DmsSearchModel();
            return $this->respondModelResult($model->saveQuery($this->collectPayload()));
        });
    }

    /**
     * @return \CodeIgniter\HTTP\ResponseInterface|mixed
     */
    public function savedQueries()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.view', 'view_saved_searches');
            if ($denied !== null) { return $denied; }
            $model = new DmsSearchModel();
            return $this->jsonSuccess(array('queries' => $model->savedQueries()));
        });
    }

    /**
     * @return array
     */
    protected function collectSearchFilters()
    {
        $keys = array(
            'q', 'search', 'module', 'module_name', 'document_type', 'type', 'document_scope', 'lifecycle_status',
            'workflow_status', 'approval_status', 'esign_status', 'version_status', 'retention_status', 'security_level',
            'ocr_status', 'company_document_type', 'compliance_area', 'related_record_type', 'related_record_no',
            'owner', 'department', 'date_from', 'date_to', 'expiry_from', 'expiry_to', 'exact_match', 'include_ocr',
            'include_metadata', 'include_versions', 'include_erp_context', 'sort', 'limit', 'offset'
        );
        $filters = array();
        foreach ($keys as $key) {
            $value = $this->request->getGet($key);
            if ($value !== null && $value !== '') {
                $filters[$key] = is_array($value) ? $value : trim((string) $value);
            }
        }
        $context = $this->userContext();
        $filters['accessible_document_ids'] = $this->visibleDmsDocumentIds();
        $filters['strict_actor_scope'] = true;
        $filters['actor_user_id'] = (int) ($context['user_id'] ?? 0);
        $filters['actor_is_admin'] = !empty($context['is_admin']);
        return $filters;
    }
}
