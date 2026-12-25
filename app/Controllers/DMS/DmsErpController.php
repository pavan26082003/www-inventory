<?php

namespace App\Controllers\Dms;

use App\Services\Dms\DmsErpRecordService;

/** ERP record proxy for DMS. */
class DmsErpController extends DmsBaseController
{
    /** @var DmsErpRecordService|null */
    private $erpService;

    /**
     * @return DmsErpRecordService
     */
    private function erpService()
    {
        if ($this->erpService === null) {
            $this->erpService = new DmsErpRecordService();
        }

        return $this->erpService;
    }

    public function recordSummary()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'erp_record_lookup');
            if ($denied !== null) { return $denied; }
            $module = trim((string) $this->request->getGet('module'));
            $recordNo = trim((string) $this->request->getGet('record_no'));
            $recordType = trim((string) $this->request->getGet('record_type'));
            $summary = $this->erpService()->getRecordSummary($module, $recordNo, $recordType);

            return $this->jsonSuccess($summary, 200, 'ERP record summary loaded.');
        });
    }

    public function searchRecords()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'erp_record_lookup');
            if ($denied !== null) { return $denied; }
            $module = trim((string) $this->request->getGet('module'));
            $query = trim((string) $this->request->getGet('q'));
            $limit = (int) ($this->request->getGet('limit') ?: 20);
            $result = $this->erpService()->searchRecords($module, $query, $limit);

            return $this->jsonSuccess(array(
                'items' => isset($result['records']) ? $result['records'] : array(),
                'records' => isset($result['records']) ? $result['records'] : array(),
                'total' => (int) ($result['total'] ?? 0),
                'source' => (string) ($result['source'] ?? 'none'),
            ), 200, 'ERP records loaded.');
        });
    }

    public function recordContexts()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'erp_record_lookup');
            if ($denied !== null) { return $denied; }
            $module = trim((string) $this->request->getGet('module'));
            $limit = (int) ($this->request->getGet('limit') ?: 50);
            $result = $this->erpService()->listRecordContexts($module, $limit);

            return $this->jsonSuccess($result, 200, 'ERP contexts loaded.');
        });
    }

    public function templateFields()
    {
        return $this->safeJson(function () {
            $denied = $this->requireDmsPermission('dms.documents.upload', 'erp_record_lookup');
            if ($denied !== null) { return $denied; }
            $template = trim((string) $this->request->getGet('template_key'));
            $recordId = trim((string) $this->request->getGet('record_id'));
            $module = trim((string) $this->request->getGet('module'));
            $result = $this->erpService()->getTemplateFields($template, $recordId, $module);

            return $this->jsonSuccess($result, 200, 'Template fields loaded.');
        });
    }
}
