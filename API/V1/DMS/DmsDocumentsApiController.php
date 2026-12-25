<?php
namespace APIs\V1\dms;

/**
 * Document library list/show via API.
 * Excludes confidential vault documents from index by default.
 * PHP 7.4 compatible.
 */
class DmsDocumentsApiController extends DmsBaseApiController
{
    private function model()
    {
        return new \App\Models\Dms\DocumentVaultModel();
    }

    public function index()
    {
        return $this->safeJson(function () {
            if ($denied = $this->guardPage('document-library')) {
                return $denied;
            }
            $excludeVault = trim((string) $this->request->getGet('exclude_vault')) !== '0';
            $filters = $this->actorFilters(array(
                'search' => trim((string) $this->request->getGet('search')),
                'module' => trim((string) $this->request->getGet('module')),
                'status' => trim((string) $this->request->getGet('status')),
                'document_type' => trim((string) $this->request->getGet('document_type')),
                'page_slug' => 'document-library',
            ));
            if ($excludeVault) {
                $filters['exclude_vault'] = 1;
            }
            $items = (new \App\Models\Dms\DmsWorkspaceModel())->getDocuments($filters, 100);
            return $this->jsonSuccess(array(
                'items' => $items,
                'documents' => $items,
                'total' => count($items),
            ), 200, 'Documents loaded.');
        });
    }

    public function show($id)
    {
        return $this->safeJson(function () use ($id) {
            if ($denied = $this->guardPermission('dms.documents.view', 'api_document_show')) {
                return $denied;
            }
            if ($denied = $this->guardDocument($id, 'view', 'api_document_show')) {
                return $denied;
            }
            return $this->jsonSuccess(array('document' => $this->model()->getDocumentById((int) $id)), 200, 'Document loaded.');
        });
    }

    public function passport($id)
    {
        return $this->safeJson(function () use ($id) {
            if ($denied = $this->guardPermission('dms.documents.view', 'api_document_passport')) {
                return $denied;
            }
            if ($denied = $this->guardDocument($id, 'view', 'api_document_passport')) {
                return $denied;
            }
            return $this->jsonSuccess($this->model()->getDocumentPassport((int) $id), 200, 'Passport loaded.');
        });
    }

    public function preview($id)
    {
        return $this->safeJson(function () use ($id) {
            if ($denied = $this->guardPermission('dms.documents.preview', 'api_document_preview')) {
                return $denied;
            }
            if ($denied = $this->guardDocument($id, 'preview', 'api_document_preview')) {
                return $denied;
            }
            return $this->jsonSuccess($this->model()->getDocumentPreview((int) $id), 200, 'Preview loaded.');
        });
    }

    public function workflow($id)
    {
        return $this->safeJson(function () use ($id) {
            if ($denied = $this->guardPermission('dms.documents.view', 'api_document_workflow')) {
                return $denied;
            }
            if ($denied = $this->guardDocument($id, 'view', 'api_document_workflow')) {
                return $denied;
            }
            return $this->jsonSuccess(array(
                'activity' => $this->model()->getActivityTimeline((int) $id),
                'versions' => $this->model()->getVersionHistory((int) $id),
            ), 200, 'Workflow loaded.');
        });
    }

    public function download($id)
    {
        return $this->safeJson(function () use ($id) {
            if ($denied = $this->guardPermission('dms.documents.download', 'api_document_download')) {
                return $denied;
            }
            if ($denied = $this->guardDocument($id, 'download', 'api_document_download')) {
                return $denied;
            }
            $result = $this->model()->getDocumentDownload((int) $id);
            return empty($result['success'])
                ? $this->jsonError($result['message'] ?? 'Download unavailable', 404)
                : $this->jsonSuccess($result, 200, 'Download metadata loaded.');
        });
    }
}
