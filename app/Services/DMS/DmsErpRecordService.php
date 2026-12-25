<?php

namespace App\Services\Dms;

/**
 * Safe ERP record lookup service for DMS.
 *
 * This service intentionally avoids hard dependencies on HRMS/Finance/
 * Procurement/Inventory/AMSERP tables. It first tries common shared ERP
 * request tables and otherwise returns deterministic placeholders so the DMS
 * attachment panel can run even when a client has only the DMS module enabled.
 *
 * PHP 7.4 compatible.
 */
class DmsErpRecordService
{
    /** @var \CodeIgniter\Database\BaseConnection|null */
    private $db;

    /**
     * @return \CodeIgniter\Database\BaseConnection
     */
    private function db()
    {
        if ($this->db !== null) {
            return $this->db;
        }

        try {
            if (class_exists('\\Config\\DmsDatabase')) {
                $this->db = \Config\DmsDatabase::ci();
            } else {
                $this->db = \Config\Database::connect();
            }
            if (method_exists($this->db, 'initialize')) {
                $this->db->initialize();
            }
            return $this->db;
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP record DB connection failed: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * @param string $table
     * @return bool
     */
    private function tableExists($table)
    {
        try {
            return $this->db()->tableExists($table);
        } catch (\Throwable $e) {
            return false;
        }
    }

    /**
     * @param string $module
     * @param string $recordNo
     * @param string $recordType
     * @return array
     */
    public function getRecordSummary($module, $recordNo, $recordType = '')
    {
        $module = $this->normalizeModule($module);
        $recordNo = trim((string) $recordNo);
        $recordType = trim((string) $recordType);

        if ($recordNo === '') {
            return array('found' => false, 'module' => $module, 'record_no' => '', 'record_type' => $recordType, 'source' => 'empty');
        }

        $fromRequests = $this->lookupSharedErpRequest($module, $recordNo, $recordType);
        if (!empty($fromRequests['found'])) {
            return $fromRequests;
        }

        return $this->mockRecordSummary($module, $recordNo, $recordType);
    }

    /**
     * @param string $module
     * @param string $query
     * @param int    $limit
     * @return array
     */
    public function searchRecords($module, $query, $limit = 20)
    {
        $module = $this->normalizeModule($module);
        $query = trim((string) $query);
        $limit = max(1, min(50, (int) $limit));
        $records = array();

        if ($this->tableExists('erp_requests')) {
            try {
                $builder = $this->db()->table('erp_requests')
                    ->select('*')
                    ->limit($limit)
                    ->orderBy('id', 'DESC');
                if ($module !== '') {
                    $builder->groupStart()
                        ->where('source_module', $module)
                        ->orWhere('target_module', $module)
                        ->groupEnd();
                }
                if ($query !== '') {
                    $builder->groupStart()
                        ->like('request_no', $query)
                        ->orLike('request_type', $query)
                        ->orLike('purpose', $query)
                        ->groupEnd();
                }
                $rows = $builder->get()->getResultArray();
                foreach ($rows as $row) {
                    $records[] = $this->formatErpRequestRow($row, $module);
                }
            } catch (\Throwable $e) {
                log_message('error', 'DMS ERP search failed: ' . $e->getMessage());
            }
        }

        if (!empty($records)) {
            return array('source' => 'erp_requests', 'records' => $records, 'total' => count($records));
        }

        $samples = $this->sampleRecords($module);
        if ($query !== '') {
            $filtered = array();
            foreach ($samples as $item) {
                $hay = strtolower(implode(' ', array_values($item)));
                if (strpos($hay, strtolower($query)) !== false) {
                    $filtered[] = $item;
                }
            }
            $samples = $filtered;
        }

        return array('source' => 'mock', 'records' => array_slice($samples, 0, $limit), 'total' => count($samples));
    }

    /**
     * @param string $module
     * @param int    $limit
     * @return array
     */
    public function listRecordContexts($module = '', $limit = 50)
    {
        $module = $this->normalizeModule($module);
        $search = $this->searchRecords($module, '', $limit);

        return array(
            'module' => $module,
            'contexts' => $search['records'],
            'source' => $search['source'],
            'total' => $search['total'],
        );
    }

    /**
     * @param string $templateKey
     * @param string $recordId
     * @param string $module
     * @return array
     */
    public function getTemplateFields($templateKey, $recordId = '', $module = '')
    {
        $templateKey = trim((string) $templateKey);
        $module = $this->normalizeModule($module);
        if ($module === '') {
            $module = (stripos($templateKey, 'offer') !== false || stripos($templateKey, 'appointment') !== false) ? 'HRMS' : 'DMS';
        }

        $summary = $recordId !== '' ? $this->getRecordSummary($module, $recordId, $templateKey) : array('found' => false);
        $fields = array(
            'company_name' => getenv('DMS_COMPANY_NAME') ?: 'Karate Infinity',
            'current_date' => date('d M Y'),
            'document_date' => date('d M Y'),
            'module_name' => $module,
            'record_no' => (string) ($summary['record_no'] ?? $recordId),
            'record_type' => (string) ($summary['record_type'] ?? $templateKey),
            'status' => (string) ($summary['status'] ?? 'Draft'),
        );

        foreach ($summary as $key => $value) {
            if (is_scalar($value) && !isset($fields[$key])) {
                $fields[$key] = (string) $value;
            }
        }

        return array(
            'fields' => $fields,
            'fields_filled_from_erp' => $fields,
            'record_summary' => $summary,
            'source' => (string) ($summary['source'] ?? 'template'),
        );
    }

    /**
     * @param string $module
     * @return string
     */
    private function normalizeModule($module)
    {
        $module = trim((string) $module);
        $lower = strtolower($module);
        $map = array(
            'asset' => 'AMSERP',
            'assets' => 'AMSERP',
            'asset management' => 'AMSERP',
            'amserp' => 'AMSERP',
            'hr' => 'HRMS',
            'hrms' => 'HRMS',
            'finance' => 'Finance',
            'procurement' => 'Procurement',
            'inventory' => 'Inventory',
        );

        return isset($map[$lower]) ? $map[$lower] : $module;
    }

    /**
     * @param string $module
     * @param string $recordNo
     * @param string $recordType
     * @return array
     */
    private function lookupSharedErpRequest($module, $recordNo, $recordType)
    {
        if (!$this->tableExists('erp_requests')) {
            return array('found' => false);
        }

        try {
            $row = $this->db()->table('erp_requests')
                ->groupStart()
                    ->where('request_no', $recordNo)
                    ->orWhere('id', ctype_digit($recordNo) ? (int) $recordNo : -1)
                ->groupEnd()
                ->groupStart()
                    ->where('source_module', $module)
                    ->orWhere('target_module', $module)
                    ->orWhere('source_module', strtolower($module))
                    ->orWhere('target_module', strtolower($module))
                ->groupEnd()
                ->orderBy('id', 'DESC')
                ->get()
                ->getRowArray();

            if (!empty($row)) {
                return $this->formatErpRequestRow($row, $module);
            }
        } catch (\Throwable $e) {
            log_message('error', 'DMS ERP record summary failed: ' . $e->getMessage());
        }

        return array('found' => false);
    }

    /**
     * @param array  $row
     * @param string $module
     * @return array
     */
    private function formatErpRequestRow(array $row, $module)
    {
        $payload = array();
        if (!empty($row['request_payload_json'])) {
            $decoded = json_decode((string) $row['request_payload_json'], true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        return array_merge(array(
            'found' => true,
            'source' => 'erp_requests',
            'module' => $module,
            'record_id' => (string) ($row['id'] ?? ''),
            'record_no' => (string) ($row['request_no'] ?? $row['id'] ?? ''),
            'record_type' => (string) ($row['request_type'] ?? ''),
            'record_title' => (string) ($row['purpose'] ?? $row['request_no'] ?? 'ERP Request'),
            'status' => (string) ($row['request_status'] ?? ''),
            'approval_status' => (string) ($row['approval_status'] ?? ''),
            'fulfillment_status' => (string) ($row['fulfillment_status'] ?? ''),
            'amount' => (string) ($row['total_estimated_amount'] ?? ''),
            'created_at' => (string) ($row['created_at'] ?? ''),
        ), $payload);
    }

    /**
     * @param string $module
     * @param string $recordNo
     * @param string $recordType
     * @return array
     */
    private function mockRecordSummary($module, $recordNo, $recordType)
    {
        $module = $module !== '' ? $module : 'DMS';
        $defaults = array(
            'HRMS' => array('record_type' => 'Employee', 'record_title' => 'Employee Record', 'employee_name' => 'Sample Employee', 'employee_id' => $recordNo, 'designation' => 'Software Engineer', 'department' => 'Technology', 'joining_date' => date('Y-m-d', strtotime('+15 days'))),
            'Finance' => array('record_type' => 'Vendor Invoice', 'record_title' => 'Vendor Invoice', 'vendor_name' => 'Sample Vendor', 'invoice_number' => $recordNo, 'amount' => '0.00', 'payment_terms' => 'As per finance record'),
            'Procurement' => array('record_type' => 'Purchase Order', 'record_title' => 'Purchase Order', 'vendor_name' => 'Sample Vendor', 'po_number' => $recordNo, 'amount' => '0.00'),
            'Inventory' => array('record_type' => 'GRN', 'record_title' => 'Goods Receipt', 'grn_number' => $recordNo, 'warehouse' => 'Main Warehouse'),
            'AMSERP' => array('record_type' => 'Asset', 'record_title' => 'Asset Record', 'asset_code' => $recordNo, 'asset_name' => 'Sample Asset'),
        );
        $base = isset($defaults[$module]) ? $defaults[$module] : array('record_type' => $recordType ?: 'ERP Record', 'record_title' => $module . ' Record');

        return array_merge($base, array(
            'found' => false,
            'source' => 'mock',
            'module' => $module,
            'record_id' => $recordNo,
            'record_no' => $recordNo,
            'record_type' => $recordType !== '' ? $recordType : (string) ($base['record_type'] ?? 'ERP Record'),
            'status' => 'Active',
        ));
    }

    /**
     * @param string $module
     * @return array
     */
    private function sampleRecords($module)
    {
        $module = $module !== '' ? $module : 'HRMS';
        $map = array(
            'HRMS' => array(
                array('module' => 'HRMS', 'record_type' => 'Employee', 'record_no' => 'EMP001', 'record_id' => 'EMP001', 'record_title' => 'Sample Employee - EMP001', 'status' => 'Active'),
                array('module' => 'HRMS', 'record_type' => 'Candidate', 'record_no' => 'CAND-001', 'record_id' => 'CAND-001', 'record_title' => 'Candidate Offer - CAND-001', 'status' => 'Offer Pending'),
            ),
            'Finance' => array(
                array('module' => 'Finance', 'record_type' => 'Vendor Invoice', 'record_no' => 'INV-2026-0188', 'record_id' => 'INV-2026-0188', 'record_title' => 'Vendor Invoice INV-2026-0188', 'status' => 'Pending'),
                array('module' => 'Finance', 'record_type' => 'Voucher', 'record_no' => 'VCH-2026-0007', 'record_id' => 'VCH-2026-0007', 'record_title' => 'Payment Voucher VCH-2026-0007', 'status' => 'Draft'),
            ),
            'Procurement' => array(
                array('module' => 'Procurement', 'record_type' => 'Purchase Order', 'record_no' => 'PO-2026-0042', 'record_id' => 'PO-2026-0042', 'record_title' => 'Purchase Order PO-2026-0042', 'status' => 'Approved'),
                array('module' => 'Procurement', 'record_type' => 'RFQ', 'record_no' => 'RFQ-2026-0011', 'record_id' => 'RFQ-2026-0011', 'record_title' => 'RFQ RFQ-2026-0011', 'status' => 'Open'),
            ),
            'Inventory' => array(
                array('module' => 'Inventory', 'record_type' => 'GRN', 'record_no' => 'GRN-2026-0091', 'record_id' => 'GRN-2026-0091', 'record_title' => 'Goods Receipt GRN-2026-0091', 'status' => 'Posted'),
                array('module' => 'Inventory', 'record_type' => 'Stock Transfer', 'record_no' => 'STN-2026-0015', 'record_id' => 'STN-2026-0015', 'record_title' => 'Stock Transfer STN-2026-0015', 'status' => 'In Transit'),
            ),
            'AMSERP' => array(
                array('module' => 'AMSERP', 'record_type' => 'Asset', 'record_no' => 'AST-2026-0001', 'record_id' => 'AST-2026-0001', 'record_title' => 'Asset AST-2026-0001', 'status' => 'Assigned'),
                array('module' => 'AMSERP', 'record_type' => 'Maintenance', 'record_no' => 'AMSWO-2026-0008', 'record_id' => 'AMSWO-2026-0008', 'record_title' => 'Maintenance Work Order', 'status' => 'Open'),
            ),
        );

        return isset($map[$module]) ? $map[$module] : array(array('module' => $module, 'record_type' => 'ERP Record', 'record_no' => $module . '-REC-001', 'record_id' => $module . '-REC-001', 'record_title' => $module . ' Record', 'status' => 'Active'));
    }
}
