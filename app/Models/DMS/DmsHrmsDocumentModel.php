<?php

namespace App\Models\Dms;

/**
 * Backward-compatible HRMS document registry wrapper.
 *
 * DMS is multi-module again. This wrapper keeps old HRMS endpoints working,
 * while the generic DmsModuleDocumentModel handles the actual storage,
 * versioning, preview, audit and access-control behavior.
 * PHP 7.4.33 compatible.
 */
class DmsHrmsDocumentModel extends DmsModuleDocumentModel
{
    public function getRegistryData(array $filters = array())
    {
        $filters['module'] = 'HRMS';
        $data = parent::getRegistryData($filters);
        $data['module'] = 'HRMS';
        $data['usage']['save_endpoint'] = 'POST /dms/hrms-documents/save';
        $data['usage']['preview_endpoint'] = 'GET /dms/hrms-documents/preview/{document_id}';
        $data['usage']['download_endpoint'] = 'GET /dms/hrms-documents/download/{document_id}';
        return $data;
    }

    public function getDocuments(array $filters = array(), $limit = 100)
    {
        $filters['module'] = 'HRMS';
        return parent::getDocuments($filters, $limit);
    }

    public function getDocument($documentId)
    {
        $document = parent::getDocument($documentId);
        if (empty($document)) { return array(); }
        return strtoupper((string) ($document['module_name'] ?? '')) === 'HRMS' ? $document : array();
    }

    public function saveFromHrms(array $payload, $file = null)
    {
        $payload['module_name'] = 'HRMS';
        $payload['source_module'] = 'HRMS';
        return $this->saveFromModule($payload, $file);
    }
}
