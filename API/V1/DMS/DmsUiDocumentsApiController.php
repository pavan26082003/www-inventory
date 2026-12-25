<?php

namespace APIs\V1\dms;

/**
 * Workspace UI document list API (library-safe, vault docs excluded by default).
 * PHP 7.4 compatible.
 */
class DmsUiDocumentsApiController extends DmsBaseApiController
{
    public function index()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPageAccess('document-library');
            if ($denied !== null) {
                return $denied;
            }
            // UI list: exclude vault documents so library modules stay independent of vault.
            $docs = $this->databaseDocumentsForUi(true);
            return $this->jsonSuccess(array(
                'documents' => $docs,
                'data_source' => 'database',
                'total' => count($docs),
            ), 200, 'DMS UI documents loaded.');
        });
    }

    public function show($id)
    {
        return $this->safeJson(function () use ($id) {
            $denied = $this->requireDmsPermission('dms.documents.view', 'view_document', (int) $id);
            if ($denied !== null) {
                return $denied;
            }
            $denied = $this->requireDocumentPermission((int) $id, 'view', 'view_document');
            if ($denied !== null) {
                return $denied;
            }
            $doc = $this->findUiDocument($id);
            if (empty($doc)) {
                return $this->jsonError('Document not found.', 404);
            }
            return $this->jsonSuccess($doc, 200, 'Document loaded.');
        });
    }
}
