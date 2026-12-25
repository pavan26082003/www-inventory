<?php

namespace App\Controllers\Dms;

use App\Services\Dms\DmsV1ApiClient;

/**
 * UI support endpoints — proxied to /api/v1/dms/ui/* (no direct DB in this controller).
 * PHP 7.4 compatible.
 */
class DmsUiController extends DmsBaseController
{
    /** @var DmsV1ApiClient|null */
    protected $v1;

    protected function v1()
    {
        if (!$this->v1) {
            $this->v1 = new DmsV1ApiClient();
        }
        return $this->v1;
    }

    protected function proxyV1($method, $path, array $query = array(), $body = null)
    {
        $result = $this->v1()->request($method, $path, $query, $body);
        $status = (int) ($result['status'] ?? 500);
        if ($status < 100) {
            $status = !empty($result['success']) ? 200 : 500;
        }
        $payload = $result['raw'];
        if (!is_array($payload) || $payload === array()) {
            $payload = array(
                'success' => !empty($result['success']),
                'message' => (string) ($result['message'] ?? 'DMS V1 API error'),
                'data' => $result['data'],
            );
            if (!empty($result['errors'])) {
                $payload['errors'] = $result['errors'];
            }
        }
        return $this->response->setStatusCode($status)->setJSON($payload);
    }

    public function documents()
    {
        return $this->proxyV1('GET', 'ui/documents');
    }

    public function document($id)
    {
        return $this->proxyV1('GET', 'ui/documents/' . (int) $id);
    }

    public function downloadInfo($id)
    {
        return $this->safeJson(function () use ($id) {
            $denied = $this->requireDocumentPermission((int) $id, 'download', 'download_document');
            if ($denied !== null) {
                return $denied;
            }
            $result = $this->v1()->get('documents/' . (int) $id . '/download');
            if (empty($result['success'])) {
                return $this->jsonError((string) ($result['message'] ?? 'No file is attached to this document.'), (int) ($result['status'] ?: 404), is_array($result['errors'] ?? null) ? $result['errors'] : array());
            }
            $data = is_array($result['data']) ? $result['data'] : array();
            $docResult = $this->v1()->get('ui/documents/' . (int) $id);
            $doc = is_array($docResult['data'] ?? null) ? $docResult['data'] : array();
            return $this->jsonSuccess(array(
                'document' => $doc,
                'download_allowed' => true,
                'file_name' => (string) ($data['file_name'] ?? $doc['file_name'] ?? ''),
                'download_url' => (string) ($data['download_url'] ?? ''),
                'view_url' => (string) ($data['view_url'] ?? base_url('index.php/dms/document-vault/view/' . (int) $id)),
            ), 200, 'Download metadata loaded.');
        });
    }

    public function demoFile($id)
    {
        $denied = $this->requireDmsPermission('dms.documents.preview', 'preview_document', (int) $id);
        if ($denied !== null) {
            return $denied;
        }
        $denied = $this->requireDocumentPermission((int) $id, 'preview', 'preview_document');
        if ($denied !== null) {
            return $denied;
        }
        return $this->response->setStatusCode(404)->setBody('No preview file available for this document.');
    }
}
