<?php

namespace App\Controllers\Procurement;

use App\Services\procurement\ProcurementFileStorageService;

/**
 * Authenticated, brand-scoped document preview/download.
 * Never exposes absolute paths. Blocks path traversal via storage service.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementFileController extends ProcurementBaseController
{
    public function download($documentId = 0)
    {
        return $this->serve($documentId, false);
    }

    public function preview($documentId = 0)
    {
        return $this->serve($documentId, true);
    }

    public function meta($documentId = 0)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $storage = new ProcurementFileStorageService();
        $doc = $storage->getDocumentForBrand((int) $documentId, $brandId);
        if (empty($doc) || (string) ($doc['status'] ?? '') === 'deleted') {
            return $this->response->setStatusCode(404)->setJSON(array('success' => false, 'message' => 'Document not found.'));
        }
        return $this->response->setJSON(array('success' => true, 'data' => $storage->publicMeta($doc)));
    }

    public function listDocuments()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $db = \Config\Database::connect((new \Config\Procurement_Database())->procurement, false);
        $q = $db->table('proc_pm_documents')->where('brand_id', $brandId)->where('status !=', 'deleted');
        $type = trim((string) ($this->request->getGet('document_type') ?? ''));
        if ($type !== '') {
            $q->where('document_type', $type);
        }
        $rows = $q->orderBy('id', 'DESC')->get(200)->getResultArray();
        $storage = new ProcurementFileStorageService();
        $out = array();
        foreach ($rows as $row) {
            $out[] = $storage->publicMeta($row);
        }
        return $this->response->setJSON(array('success' => true, 'data' => $out));
    }

    private function serve($documentId, $inline)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedView();
        }

        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $storage = new ProcurementFileStorageService();
        $doc = $storage->getDocumentForBrand((int) $documentId, $brandId);
        if (empty($doc) || !in_array((string) ($doc['status'] ?? ''), array('active', 'archived'), true)) {
            return $this->response->setStatusCode(404)->setBody('Document not found.');
        }

        $abs = $storage->resolveAbsolutePath($doc);
        if ($abs === null || !is_file($abs)) {
            return $this->response->setStatusCode(404)->setBody('File missing.');
        }

        $mime = (string) ($doc['mime_type'] ?? '');
        if ($mime === '') {
            $mime = 'application/octet-stream';
        }
        $downloadName = (string) ($doc['original_name'] ?? $doc['file_name'] ?? 'document');
        $downloadName = str_replace(array('"', "\r", "\n"), '', $downloadName);

        $disposition = $inline ? 'inline' : 'attachment';

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $downloadName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setHeader('Cache-Control', 'private, no-store')
            ->setBody(file_get_contents($abs));
    }
}
