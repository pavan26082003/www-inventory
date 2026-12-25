<?php

namespace App\Models\Procurement;

use App\Models\ERP\ERPProcurementIntakePolicy;
use Config\Database;

class ProcurementIncomingModel extends ProcurementBaseModel
{
    protected $table = 'proc_pm_sourcing_requests';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    private $columnsCache = array();
    private $erpDb = null;
    /** @var ERPProcurementIntakePolicy|null */
    private $intakePolicy = null;

    public function __construct()
    {
        parent::__construct();
        $this->erpDb = $this->connectErpDb();
    }

    private function connectErpDb()
    {
        try {
            $cfg = new \Config\Procurement_Database();
            if (isset($cfg->erp_core)) {
                return Database::connect($cfg->erp_core, false);
            }
        } catch (\Throwable $e) {
        }

        try {
            return Database::connect('erp', false);
        } catch (\Throwable $e) {
        }

        try {
            return Database::connect('default', false);
        } catch (\Throwable $e) {
            return $this->db;
        }
    }

    private function tableColumns($table, $erp = false)
    {
        $key = ($erp ? 'erp:' : 'proc:') . $table;

        if (isset($this->columnsCache[$key])) {
            return $this->columnsCache[$key];
        }

        try {
            $db = $erp ? $this->erpDb : $this->db;
            $this->columnsCache[$key] = $db->getFieldNames($table);
        } catch (\Throwable $e) {
            $this->columnsCache[$key] = array();
        }

        return $this->columnsCache[$key];
    }

    private function tableExists($table, $erp = false)
    {
        return count($this->tableColumns($table, $erp)) > 0;
    }

    private function onlyColumns($table, $data, $erp = false)
    {
        $columns = $this->tableColumns($table, $erp);
        $clean = array();

        foreach ($data as $key => $value) {
            if (in_array($key, $columns, true)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private function decodeJson($json)
    {
        $json = trim((string) $json);

        if ($json === '') {
            return array();
        }

        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : array();
    }

    private function encodeJson($payload)
    {
        return json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function nowValue()
    {
        return date('Y-m-d H:i:s');
    }

    private function resolveBrandId($user)
    {
        return $this->brandId($user);
    }

    private function resolveUserId($user)
    {
        if (is_array($user)) {
            foreach (array('user_id', 'id', 'external_user_id', 'created_by_user_id') as $key) {
                if (isset($user[$key]) && (int) $user[$key] > 0) {
                    return (int) $user[$key];
                }
            }
        }

        return 0;
    }

    private function safeNumber($value)
    {
        return is_numeric($value) ? (float) $value : 0;
    }

    private function canonicalRequestNo($row, $payload = array(), $erpRequestId = 0, $integrationId = 0)
    {
        foreach (array('request_no', 'erp_request_no', 'source_reference_no', 'target_reference_no') as $key) {
            if (isset($row[$key]) && trim((string) $row[$key]) !== '') {
                return trim((string) $row[$key]);
            }
        }

        if (is_array($payload)) {
            foreach (array('request_no', 'erp_request_no', 'original_request_no', 'tracking_request_no') as $key) {
                if (isset($payload[$key]) && trim((string) $payload[$key]) !== '') {
                    return trim((string) $payload[$key]);
                }
            }
        }

        if ((int) $erpRequestId > 0) {
            return 'REQ-' . (int) $erpRequestId;
        }

        return 'REQ-IN-' . (int) $integrationId;
    }

    private function erpRequestSelectList($alias = 'r')
    {
        $alias = trim((string) $alias) !== '' ? trim((string) $alias) : 'r';
        $wanted = array(
            'id',
            'brand_id',
            'branch_id',
            'department_id',
            'request_no',
            'request_title',
            'request_description',
            'request_type',
            'request_category',
            'source_module',
            'source_reference_type',
            'source_reference_id',
            'source_reference_no',
            'target_module',
            'target_reference_type',
            'target_reference_id',
            'target_reference_no',
            'requested_by_user_id',
            'priority',
            'request_status',
            'approval_status',
            'fulfillment_status',
            'required_date',
            'delivery_warehouse_id',
            'delivery_warehouse_name',
            'delivery_address',
            'total_estimated_amount',
            'currency_code',
            'request_payload_json',
            'response_payload_json',
            'status',
            'created_at',
            'updated_at',
        );

        $available = $this->tableColumns('erp_requests', true);
        $parts = array();

        foreach ($wanted as $column) {
            if (!in_array($column, $available, true)) {
                continue;
            }

            if ($column === 'id') {
                $parts[] = $alias . '.id AS erp_request_id';
                continue;
            }

            $parts[] = $alias . '.' . $column;
        }

        return !empty($parts) ? implode(', ', $parts) : ($alias . '.id AS erp_request_id');
    }

    private function enrichIncomingRowFromPayload(array $row, array $payload = array())
    {
        foreach (array(
            'delivery_warehouse_id',
            'delivery_warehouse_name',
            'delivery_address',
            'warehouse_name',
            'warehouse_address',
        ) as $key) {
            if (!isset($row[$key]) || $row[$key] === '' || $row[$key] === null) {
                if (isset($payload[$key]) && $payload[$key] !== '' && $payload[$key] !== null) {
                    $row[$key] = $payload[$key];
                }
            }
        }

        return $row;
    }

    private function lookupInventoryWarehouseDelivery($brandId, $warehouseId)
    {
        $brandId = (int) $brandId;
        $warehouseId = (int) $warehouseId;

        if ($brandId <= 0 || $warehouseId <= 0) {
            return array();
        }

        static $cache = array();
        $cacheKey = $brandId . ':' . $warehouseId;

        if (isset($cache[$cacheKey])) {
            return $cache[$cacheKey];
        }

        try {
            $row = null;

            try {
                $db = \Config\Inventory_Database::ci();
                $row = $db->table('inventory_warehouses')
                    ->select('*')
                    ->where('brand_id', $brandId)
                    ->where('id', $warehouseId)
                    ->get(1)
                    ->getRowArray();
            } catch (\Throwable $e) {
                $row = null;
            }

            // Fallback via mysqli if Query Builder path fails.
            if (empty($row) && class_exists('\\Config\\Inventory_Database') && method_exists('\\Config\\Inventory_Database', 'connect')) {
                try {
                    $mysqli = \Config\Inventory_Database::connect();
                    $stmt = $mysqli->prepare('SELECT * FROM inventory_warehouses WHERE brand_id = ? AND id = ? LIMIT 1');
                    if ($stmt) {
                        $stmt->bind_param('ii', $brandId, $warehouseId);
                        $stmt->execute();
                        $result = $stmt->get_result();
                        $row = $result ? $result->fetch_assoc() : null;
                        $stmt->close();
                    }
                } catch (\Throwable $e) {
                    $row = null;
                }
            }

            if (empty($row)) {
                $cache[$cacheKey] = array();
                return array();
            }

            // Skip archived warehouses but still allow other statuses.
            $status = strtolower(trim((string) ($row['status'] ?? 'active')));
            if ($status === 'archived' || $status === 'deleted') {
                $cache[$cacheKey] = array();
                return array();
            }

            $parts = array();
            foreach (array('address_line1', 'address_line2', 'address', 'full_address', 'city', 'state', 'pincode', 'postal_code', 'country') as $key) {
                $value = trim((string) ($row[$key] ?? ''));
                if ($value !== '' && !in_array($value, $parts, true)) {
                    $parts[] = $value;
                }
            }

            $address = implode(', ', $parts);
            $name = trim((string) ($row['warehouse_name'] ?? ''));

            $cache[$cacheKey] = array(
                'delivery_warehouse_id' => (int) $row['id'],
                'preferred_warehouse_id' => (int) $row['id'],
                'warehouse_id' => (int) $row['id'],
                'delivery_warehouse_name' => $name,
                'warehouse_name' => $name,
                'warehouse_code' => trim((string) ($row['warehouse_code'] ?? '')),
                'delivery_address' => $address,
                'warehouse_address' => $address,
            );
        } catch (\Throwable $e) {
            $cache[$cacheKey] = array();
        }

        return $cache[$cacheKey];
    }

    private function normalizeIncomingRequestItem(array $row, $brandId = 0, array $payload = array())
    {
        $snapshot = $this->decodeJson(isset($row['item_snapshot_json']) ? $row['item_snapshot_json'] : '');

        if (is_array($snapshot)) {
            foreach ($snapshot as $key => $value) {
                if ($value === '' || $value === null) {
                    continue;
                }

                if (!isset($row[$key]) || $row[$key] === '' || $row[$key] === null) {
                    $row[$key] = $value;
                }
            }
        }

        // Lift request-level delivery fields from Inventory payload when line is blank.
        foreach (array(
            'delivery_warehouse_id' => array('delivery_warehouse_id', 'preferred_warehouse_id', 'warehouse_id'),
            'preferred_warehouse_id' => array('preferred_warehouse_id', 'delivery_warehouse_id', 'warehouse_id'),
            'warehouse_id' => array('warehouse_id', 'delivery_warehouse_id', 'preferred_warehouse_id'),
            'delivery_warehouse_name' => array('delivery_warehouse_name', 'warehouse_name'),
            'warehouse_name' => array('warehouse_name', 'delivery_warehouse_name'),
            'delivery_address' => array('delivery_address', 'warehouse_address'),
            'warehouse_address' => array('warehouse_address', 'delivery_address'),
        ) as $target => $sources) {
            if (isset($row[$target]) && $row[$target] !== '' && $row[$target] !== null) {
                continue;
            }

            foreach ($sources as $source) {
                if (isset($payload[$source]) && $payload[$source] !== '' && $payload[$source] !== null) {
                    $row[$target] = $payload[$source];
                    break;
                }
            }
        }

        if (empty($row['delivery_warehouse_name'])) {
            $row['delivery_warehouse_name'] = isset($row['warehouse_name']) ? $row['warehouse_name'] : '';
        }

        if (empty($row['warehouse_name'])) {
            $row['warehouse_name'] = isset($row['delivery_warehouse_name']) ? $row['delivery_warehouse_name'] : '';
        }

        if (empty($row['delivery_address'])) {
            $row['delivery_address'] = isset($row['warehouse_address']) ? $row['warehouse_address'] : '';
        }

        if (empty($row['warehouse_address'])) {
            $row['warehouse_address'] = isset($row['delivery_address']) ? $row['delivery_address'] : '';
        }

        $warehouseId = (int) ($row['delivery_warehouse_id'] ?? ($row['preferred_warehouse_id'] ?? ($row['warehouse_id'] ?? 0)));
        $needsLookup = $warehouseId > 0 && (
            trim((string) ($row['delivery_warehouse_name'] ?? '')) === ''
            || trim((string) ($row['delivery_address'] ?? '')) === ''
        );

        if ($needsLookup) {
            $resolvedBrandId = (int) $brandId;
            if ($resolvedBrandId <= 0) {
                $resolvedBrandId = (int) ($row['brand_id'] ?? ($payload['brand_id'] ?? 0));
            }

            $lookup = $this->lookupInventoryWarehouseDelivery($resolvedBrandId, $warehouseId);

            foreach ($lookup as $key => $value) {
                if ($value === null) {
                    continue;
                }

                if (!isset($row[$key]) || $row[$key] === '' || $row[$key] === null) {
                    $row[$key] = $value;
                }
            }
        }

        return $row;
    }

    private function intakePolicy()
    {
        if ($this->intakePolicy === null) {
            $this->intakePolicy = new ERPProcurementIntakePolicy();
        }

        return $this->intakePolicy;
    }

    private function incomingMirStatuses()
    {
        return $this->intakePolicy()->pendingMirStatuses();
    }

    private function applyIncomingBrandFilter($builder, $brandId)
    {
        $brandId = (int) $brandId;

        if (in_array('brand_id', $this->tableColumns('erp_module_integration_requests', true), true)) {
            $builder->groupStart()
                ->where('r.brand_id', $brandId)
                ->orWhere('mir.brand_id', $brandId)
                ->groupEnd();
        } else {
            $builder->where('r.brand_id', $brandId);
        }

        return $builder;
    }

    /**
     * Universal ERP filter: any module may target procurement.
     * Purchase/return types are separated by ERPProcurementIntakePolicy.
     */
    private function applyIncomingPurchaseRequestMatch($builder)
    {
        $policy = $this->intakePolicy();
        $returnTypes = $policy->returnIntakeRequestTypes();

        $builder->groupStart()
            ->whereIn('r.request_type', $policy->purchaseIntakeRequestTypes())
            ->orWhereIn('r.request_category', $policy->purchaseIntakeRequestCategories())
            ->orWhereIn('mir.request_key', $policy->purchaseIntakeRequestKeys())
            ->orWhereIn('mir.reference_type', $policy->purchaseIntakeReferenceTypes())
            ->groupEnd();

        if (!empty($returnTypes)) {
            $builder->whereNotIn('r.request_type', $returnTypes);
        }

        return $builder;
    }

    /**
     * Whether an inventory -> procurement purchase request is still waiting in the ERP inbox.
     * Cross-module status is read only from erp_requests + MIR, not procurement_db.
     */
    private function incomingPurchaseRequestPendingInErp(array $row)
    {
        $integrationStatus = strtolower(trim((string) (isset($row['integration_status']) ? $row['integration_status'] : '')));
        $requestStatus = strtolower(trim((string) (isset($row['request_status']) ? $row['request_status'] : '')));
        $fulfillmentStatus = strtolower(trim((string) (isset($row['fulfillment_status']) ? $row['fulfillment_status'] : '')));

        $integrationResponsePayload = $this->decodeJson(isset($row['integration_response_json']) ? $row['integration_response_json'] : '');
        $erpResponsePayload = $this->decodeJson(isset($row['response_payload_json']) ? $row['response_payload_json'] : '');

        $procurementStatus = '';
        if (isset($integrationResponsePayload['procurement_status'])) {
            $procurementStatus = strtolower(trim((string) $integrationResponsePayload['procurement_status']));
        } elseif (isset($erpResponsePayload['procurement_status'])) {
            $procurementStatus = strtolower(trim((string) $erpResponsePayload['procurement_status']));
        }

        if (in_array($procurementStatus, array('accepted', 'rejected'), true)) {
            return false;
        }

        if (in_array($integrationStatus, array('completed', 'approved', 'accepted', 'rejected', 'failed', 'cancelled'), true)) {
            return false;
        }

        if (in_array($requestStatus, array('completed', 'rejected', 'cancelled', 'closed'), true)) {
            return false;
        }

        $targetType = strtolower(trim((string) (isset($row['target_reference_type']) ? $row['target_reference_type'] : '')));
        $targetReferenceId = isset($row['target_reference_id']) ? (int) $row['target_reference_id'] : 0;

        if ($targetType === 'procurement_sourcing_request' && $targetReferenceId > 0) {
            return false;
        }

        if (in_array($fulfillmentStatus, array(
            'procurement_in_progress',
            'procurement_accepted',
            'accepted_by_procurement',
            'rejected_by_procurement'
        ), true)) {
            return false;
        }

        return true;
    }

    /**
     * Final incoming purchase request pull.
     * Procurement inbox should read from erp_module_integration_requests first,
     * then join erp_requests and load all connected details using erp_requests.id.
     */
    public function incomingPurchaseRequests($brandId = 0)
    {
        $brandId = (int) $brandId;
        $rows = array();

        if ($brandId <= 0) {
            return $rows;
        }

        $requests = array();

        try {
            $builder = $this->erpDb->table('erp_module_integration_requests mir')
                ->select('mir.id AS integration_id, mir.request_key, mir.reference_type, mir.request_status AS integration_status, mir.payload_json AS integration_payload_json, mir.response_json AS integration_response_json, mir.created_at AS integration_created_at, mir.processed_at AS integration_processed_at')
                ->select($this->erpRequestSelectList('r'), false)
                ->join('erp_requests r', 'r.id = mir.request_id', 'inner')
                ->where('mir.target_module', 'procurement')
                ->where('r.target_module', 'procurement')
                ->whereIn('mir.request_status', $this->incomingMirStatuses());

            $this->applyIncomingPurchaseRequestMatch($builder);
            $this->applyIncomingBrandFilter($builder, $brandId);

            if (in_array('status', $this->tableColumns('erp_requests', true), true)) {
                $builder->where('r.status', 'active');
            }

            $requests = $builder->orderBy('mir.id', 'DESC')->get()->getResultArray();
        } catch (\Throwable $e) {
            log_message('error', 'Procurement incoming ERP query failed: {message}', array('message' => $e->getMessage()));
            return array();
        }

        foreach ($requests as $i => $row) {
            try {
                $erpRequestId = (int) (isset($row['erp_request_id']) ? $row['erp_request_id'] : 0);
                $payload = $this->decodeJson(isset($row['request_payload_json']) ? $row['request_payload_json'] : '');
                $integrationPayload = $this->decodeJson(isset($row['integration_payload_json']) ? $row['integration_payload_json'] : '');

                $local = $this->localSourcingByErpRequest($erpRequestId);

                if (!$this->incomingPurchaseRequestPendingInErp($row)) {
                    continue;
                }

                $row = $this->enrichIncomingRowFromPayload($row, $payload);

                $row['id'] = $erpRequestId;
                $row['payload_json'] = isset($row['request_payload_json']) ? $row['request_payload_json'] : '';
                $row['payload'] = $payload;
                $row['integration_payload'] = $integrationPayload;
                $row['tracking_request_no'] = $this->canonicalRequestNo($row, $payload, $erpRequestId, isset($row['integration_id']) ? (int) $row['integration_id'] : 0);
                $row['items'] = $this->erpRequestItems($erpRequestId, array_merge($payload, array(
                    'brand_id' => isset($row['brand_id']) ? (int) $row['brand_id'] : 0,
                )));
                $row['documents'] = $this->erpRequestDocuments($erpRequestId, $payload);
                $row['events'] = $this->erpRequestEvents($erpRequestId);
                $row['already_accepted'] = !empty($local);
                $row['local_sourcing_id'] = !empty($local) ? (int) $local['id'] : 0;
                $row['title'] = isset($row['request_title']) ? $row['request_title'] : '';
                $row['purpose'] = isset($payload['purpose']) ? $payload['purpose'] : (isset($row['request_description']) ? $row['request_description'] : '');
                $row['intake_source_module'] = isset($row['source_module']) ? $row['source_module'] : 'erp';
                $row['intake_route_label'] = trim((string) ($row['intake_source_module'] ?? '')) !== ''
                    ? ucfirst((string) $row['intake_source_module']) . ' → Procurement'
                    : 'ERP → Procurement';

                $rows[] = $row;
            } catch (\Throwable $e) {
                log_message('error', 'Procurement incoming row enrich failed for request {id}: {message}', array(
                    'id' => isset($row['erp_request_id']) ? $row['erp_request_id'] : 0,
                    'message' => $e->getMessage(),
                ));
            }
        }

        return $rows;
    }

    public function incomingRequests($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }

    public function purchaseRequests($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }

    public function pendingPurchaseRequests($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }

    public function allIncoming($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }


    public function getIncomingRequests($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }

    public function getPendingIncomingRequests($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }

    public function inventoryIncomingRequests($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }

    public function incomingInventoryRequests($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }

    public function procurementIntakeQueue($brandId = 0)
    {
        return $this->incomingPurchaseRequests($brandId);
    }


    private function localSourcingByErpRequest($erpRequestId)
    {
        $erpRequestId = (int) $erpRequestId;

        if ($erpRequestId <= 0 || !$this->tableExists('proc_pm_sourcing_requests')) {
            return array();
        }

        $columns = $this->tableColumns('proc_pm_sourcing_requests');

        try {
            $builder = $this->db->table('proc_pm_sourcing_requests');

            if (in_array('erp_request_id', $columns, true)) {
                $builder->where('erp_request_id', $erpRequestId);
            } elseif (in_array('source_reference_id', $columns, true)) {
                $builder->where('source_reference_id', $erpRequestId);
            } else {
                return array();
            }

            if (in_array('status', $columns, true)) {
                $builder->where('status !=', 'deleted');
            }

            return $builder->get(1)->getRowArray() ?: array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * ERP may already show accepted/in-progress while the local sourcing row is missing.
     * Rebuild procurement_db workflow rows from erp_requests so Sourcing workspace can load them.
     */
    public function repairOrphanAcceptedSourcing($brandId)
    {
        $brandId = (int) $brandId;
        $repaired = 0;

        if ($brandId <= 0 || !$this->tableExists('proc_pm_sourcing_requests')) {
            return $repaired;
        }

        try {
            $builder = $this->erpDb->table('erp_module_integration_requests mir')
                ->select('mir.id AS integration_id, mir.request_status AS integration_status, mir.response_json AS integration_response_json')
                ->select($this->erpRequestSelectList('r'), false)
                ->join('erp_requests r', 'r.id = mir.request_id', 'inner')
                ->where('mir.target_module', 'procurement')
                ->where('r.target_module', 'procurement')
                ->where('r.brand_id', $brandId);

            $this->applyIncomingPurchaseRequestMatch($builder);

            if (in_array('status', $this->tableColumns('erp_requests', true), true)) {
                $builder->where('r.status', 'active');
            }

            $rows = $builder->orderBy('mir.id', 'DESC')->get()->getResultArray();

            foreach ($rows as $row) {
                $erpRequestId = (int) (isset($row['erp_request_id']) ? $row['erp_request_id'] : 0);

                if ($erpRequestId <= 0 || !empty($this->localSourcingByErpRequest($erpRequestId))) {
                    continue;
                }

                if (!$this->erpRowNeedsLocalSourcing($row)) {
                    continue;
                }

                $row['id'] = $erpRequestId;
                $integrationId = (int) (isset($row['integration_id']) ? $row['integration_id'] : 0);
                $payload = $this->decodeJson(isset($row['request_payload_json']) ? $row['request_payload_json'] : '');
                $items = $this->erpRequestItems($erpRequestId, $payload);
                $result = $this->createLocalSourcingFromErpRow($brandId, 0, $row, $integrationId, $payload, $items, false);

                if (!empty($result['sourcing_id'])) {
                    $local = array(
                        'id' => (int) $result['sourcing_id'],
                        'request_no' => isset($result['sourcing_no']) ? $result['sourcing_no'] : '',
                        'sourcing_no' => isset($result['sourcing_no']) ? $result['sourcing_no'] : ''
                    );
                    $this->markAcceptedInErp($row, $local, 0, 'Rebuilt local sourcing workspace from accepted ERP request.');
                    $repaired++;
                }
            }
        } catch (\Throwable $e) {
        }

        return $repaired;
    }

    private function erpRowNeedsLocalSourcing(array $row)
    {
        $fulfillmentStatus = strtolower(trim((string) (isset($row['fulfillment_status']) ? $row['fulfillment_status'] : '')));
        $targetType = strtolower(trim((string) (isset($row['target_reference_type']) ? $row['target_reference_type'] : '')));
        $targetReferenceId = isset($row['target_reference_id']) ? (int) $row['target_reference_id'] : 0;

        $integrationResponse = $this->decodeJson(isset($row['integration_response_json']) ? $row['integration_response_json'] : '');
        $erpResponse = $this->decodeJson(isset($row['response_payload_json']) ? $row['response_payload_json'] : '');

        $procurementStatus = '';
        if (isset($integrationResponse['procurement_status'])) {
            $procurementStatus = strtolower(trim((string) $integrationResponse['procurement_status']));
        } elseif (isset($erpResponse['procurement_status'])) {
            $procurementStatus = strtolower(trim((string) $erpResponse['procurement_status']));
        }

        if ($procurementStatus === 'accepted') {
            return true;
        }

        if ($fulfillmentStatus === 'procurement_in_progress') {
            return true;
        }

        if ($targetType === 'procurement_sourcing_request' && $targetReferenceId > 0) {
            return true;
        }

        return false;
    }

    private function resolveItemQtyFromErpItem(array $item)
    {
        $approvedQty = isset($item['approved_qty']) ? $this->safeNumber($item['approved_qty']) : 0;
        $requestedQty = isset($item['requested_qty']) ? $this->safeNumber($item['requested_qty']) : 0;
        $requiredQty = isset($item['required_qty']) ? $this->safeNumber($item['required_qty']) : 0;
        $shortageQty = isset($item['shortage_qty']) ? $this->safeNumber($item['shortage_qty']) : 0;
        $payloadQty = isset($item['qty']) ? $this->safeNumber($item['qty']) : (isset($item['quantity']) ? $this->safeNumber($item['quantity']) : 0);
        $requestedQuantity = isset($item['requested_quantity']) ? $this->safeNumber($item['requested_quantity']) : 0;
        $requiredQuantity = isset($item['required_quantity']) ? $this->safeNumber($item['required_quantity']) : 0;

        if ($approvedQty > 0) {
            return $approvedQty;
        }

        if ($requestedQty > 0) {
            return $requestedQty;
        }

        if ($requiredQty > 0) {
            return $requiredQty;
        }

        if ($requestedQuantity > 0) {
            return $requestedQuantity;
        }

        if ($requiredQuantity > 0) {
            return $requiredQuantity;
        }

        if ($payloadQty > 0) {
            return $payloadQty;
        }

        return $shortageQty;
    }

    private function createLocalSourcingFromErpRow($brandId, $userId, array $row, $integrationId, array $payload, array $items, $useTransaction = true)
    {
        $brandId = (int) $brandId;
        $userId = (int) $userId;
        $integrationId = (int) $integrationId;
        $erpRequestId = (int) (isset($row['id']) ? $row['id'] : 0);
        $now = $this->nowValue();
        $sourcingId = 0;
        $sourcingNo = $this->canonicalRequestNo($row, $payload, $erpRequestId, $integrationId);
        $sourceReferenceNo = isset($row['source_reference_no']) && trim((string) $row['source_reference_no']) !== ''
            ? trim((string) $row['source_reference_no'])
            : $sourcingNo;
        $estimatedAmount = $this->safeNumber(isset($row['total_estimated_amount']) ? $row['total_estimated_amount'] : 0);

        $payload['tracking_request_no'] = $sourcingNo;
        $payload['erp_request_id'] = $erpRequestId;
        $payload['erp_request_no'] = $sourcingNo;
        $payload['integration_request_id'] = $integrationId;

        // If request-level delivery fields are empty, hoist unanimous warehouse address from items.
        $headerWarehouseId = (int) ($row['delivery_warehouse_id'] ?? 0);
        $headerWarehouseName = trim((string) ($row['delivery_warehouse_name'] ?? ($row['warehouse_name'] ?? '')));
        $headerAddress = trim((string) ($row['delivery_address'] ?? ($row['warehouse_address'] ?? '')));
        if ($headerWarehouseId <= 0 || $headerWarehouseName === '' || $headerAddress === '') {
            $ids = array();
            $names = array();
            $addrs = array();
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                $wid = (int) ($item['delivery_warehouse_id'] ?? ($item['preferred_warehouse_id'] ?? ($item['warehouse_id'] ?? 0)));
                $wname = trim((string) ($item['delivery_warehouse_name'] ?? ($item['warehouse_name'] ?? '')));
                $waddr = trim((string) ($item['delivery_address'] ?? ($item['warehouse_address'] ?? '')));
                if ($wid > 0) {
                    $ids[$wid] = true;
                }
                if ($wname !== '') {
                    $names[$wname] = true;
                }
                if ($waddr !== '') {
                    $addrs[$waddr] = true;
                }
            }
            if ($headerWarehouseId <= 0 && count($ids) === 1) {
                $idKeys = array_keys($ids);
                $headerWarehouseId = (int) $idKeys[0];
                $row['delivery_warehouse_id'] = $headerWarehouseId;
            }
            if ($headerWarehouseName === '' && count($names) === 1) {
                $nameKeys = array_keys($names);
                $headerWarehouseName = (string) $nameKeys[0];
                $row['delivery_warehouse_name'] = $headerWarehouseName;
            }
            if ($headerAddress === '' && count($addrs) === 1) {
                $addrKeys = array_keys($addrs);
                $headerAddress = (string) $addrKeys[0];
                $row['delivery_address'] = $headerAddress;
                $row['warehouse_address'] = $headerAddress;
            }
        }

        if (!$this->tableExists('proc_pm_sourcing_requests')) {
            return array(
                'success' => false,
                'sourcing_id' => 0,
                'sourcing_no' => $sourcingNo,
                'message' => 'proc_pm_sourcing_requests table is missing in procurement_db.'
            );
        }

        if ($useTransaction) {
            $this->db->transStart();
        }

        $insert = $this->onlyColumns('proc_pm_sourcing_requests', array(
            'brand_id' => $brandId,
            'branch_id' => isset($row['branch_id']) ? (int) $row['branch_id'] : null,
            'department_id' => isset($row['department_id']) ? (int) $row['department_id'] : null,
            'integration_request_id' => $integrationId > 0 ? $integrationId : null,
            'erp_request_id' => $erpRequestId,
            'request_no' => $sourcingNo,
            'parent_request_no' => $sourceReferenceNo !== $sourcingNo ? $sourceReferenceNo : null,
            'title' => isset($row['request_title']) && trim((string) $row['request_title']) !== '' ? $row['request_title'] : 'Inventory purchase request',
            'description' => isset($row['request_description']) ? $row['request_description'] : '',
            'priority' => isset($row['priority']) && trim((string) $row['priority']) !== '' ? $row['priority'] : 'normal',
            'required_date' => isset($row['required_date']) ? $row['required_date'] : null,
            'delivery_warehouse_id' => isset($row['delivery_warehouse_id']) ? (int) $row['delivery_warehouse_id'] : null,
            'delivery_warehouse_name' => isset($row['delivery_warehouse_name']) ? $row['delivery_warehouse_name'] : null,
            'delivery_address' => isset($row['delivery_address']) ? $row['delivery_address'] : null,
            'estimated_amount' => $estimatedAmount,
            'budget_amount' => $estimatedAmount,
            'source_payload_json' => $this->encodeJson($payload),
            'sourcing_status' => 'accepted',
            'finance_status' => 'not_sent',
            'po_status' => 'not_started',
            'accepted_by_user_id' => $userId > 0 ? $userId : null,
            'accepted_at' => $now,
            'created_by_user_id' => $userId > 0 ? $userId : null,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now
        ));

        if (empty($insert)) {
            if ($useTransaction) {
                $this->db->transComplete();
            }

            return array(
                'success' => false,
                'sourcing_id' => 0,
                'sourcing_no' => $sourcingNo,
                'message' => 'No compatible columns found for proc_pm_sourcing_requests insert.'
            );
        }

        try {
            $this->db->table('proc_pm_sourcing_requests')->insert($insert);
            $sourcingId = (int) $this->db->insertID();
        } catch (\Throwable $e) {
            if ($useTransaction) {
                $this->db->transComplete();
            }

            return array(
                'success' => false,
                'sourcing_id' => 0,
                'sourcing_no' => $sourcingNo,
                'message' => 'Failed to create sourcing workspace row: ' . $e->getMessage()
            );
        }

        if ($sourcingId > 0 && $this->tableExists('proc_pm_sourcing_items')) {
            foreach ($items as $i => $item) {
                $qty = $this->resolveItemQtyFromErpItem($item);
                $unitPrice = $this->safeNumber(isset($item['estimated_unit_price']) ? $item['estimated_unit_price'] : (isset($item['unit_price']) ? $item['unit_price'] : 0));
                $lineTotal = $this->safeNumber(isset($item['estimated_total']) ? $item['estimated_total'] : (isset($item['line_total']) ? $item['line_total'] : 0));

                if ($lineTotal <= 0 && $qty > 0 && $unitPrice > 0) {
                    $lineTotal = $qty * $unitPrice;
                }

                $itemInsert = $this->onlyColumns('proc_pm_sourcing_items', array(
                    'sourcing_request_id' => $sourcingId,
                    'erp_request_item_id' => isset($item['id']) ? (int) $item['id'] : null,
                    'line_no' => isset($item['line_no']) ? (int) $item['line_no'] : $i + 1,
                    'item_code' => isset($item['item_code']) ? $item['item_code'] : '',
                    'item_name' => isset($item['item_name']) && trim((string) $item['item_name']) !== '' ? $item['item_name'] : 'Item',
                    'item_description' => isset($item['item_description']) ? $item['item_description'] : '',
                    'uom' => isset($item['unit_name']) ? $item['unit_name'] : (isset($item['uom']) ? $item['uom'] : 'Nos'),
                    'requested_qty' => $qty,
                    'shortage_qty' => isset($item['shortage_qty']) ? $this->safeNumber($item['shortage_qty']) : $qty,
                    'procurement_qty' => $qty,
                    'budget_unit_price' => $unitPrice,
                    'budget_total' => $lineTotal,
                    'delivery_warehouse_id' => isset($item['delivery_warehouse_id']) ? (int) $item['delivery_warehouse_id'] : null,
                    'delivery_warehouse_name' => isset($item['delivery_warehouse_name']) ? $item['delivery_warehouse_name'] : null,
                    'delivery_address' => isset($item['delivery_address']) ? $item['delivery_address'] : null,
                    'item_status' => 'accepted',
                    'created_at' => $now,
                    'updated_at' => $now
                ));

                if (!empty($itemInsert)) {
                    $this->db->table('proc_pm_sourcing_items')->insert($itemInsert);
                }
            }
        }

        if ($useTransaction) {
            $this->db->transComplete();

            if ($this->db->transStatus() === false || $sourcingId <= 0) {
                return array(
                    'success' => false,
                    'sourcing_id' => 0,
                    'sourcing_no' => $sourcingNo,
                    'message' => 'Unable to create Procurement sourcing request from Inventory purchase request.'
                );
            }
        }

        if ($sourcingId <= 0) {
            return array(
                'success' => false,
                'sourcing_id' => 0,
                'sourcing_no' => $sourcingNo,
                'message' => 'Sourcing workspace row was not created.'
            );
        }

        // Flag-gated immutable delivery-address snapshot (Phase 2).
        try {
            $addrService = new \App\Services\procurement\ProcurementAddressSnapshotService();
            if ($addrService->isEnabled($brandId)) {
                $address = $addrService->fromSourcingOrPayload($row, $payload);
                $snap = $addrService->createSnapshot($brandId, $address, array(
                    'source' => 'inventory',
                    'created_by' => $userId > 0 ? $userId : null,
                ));
                if (!empty($snap['success']) && !empty($snap['data']['id'])) {
                    $addrService->attachToEntity($brandId, 'proc_pm_sourcing_requests', $sourcingId, (int) $snap['data']['id']);
                }
            }
        } catch (\Throwable $e) {
            // Never block incoming acceptance on address snapshot failures.
        }

        return array(
            'success' => true,
            'sourcing_id' => $sourcingId,
            'sourcing_no' => $sourcingNo,
            'message' => 'Sourcing workspace row created.'
        );
    }

    public function erpRequestItems($erpRequestId, $payload = array())
    {
        $erpRequestId = (int) $erpRequestId;
        $rows = array();
        $brandId = (int) ($payload['brand_id'] ?? 0);

        try {
            if ($erpRequestId > 0 && $this->tableExists('erp_request_items', true)) {
                $builder = $this->erpDb->table('erp_request_items')
                    ->where('request_id', $erpRequestId);

                if (in_array('status', $this->tableColumns('erp_request_items', true), true)) {
                    $builder->where('status !=', 'deleted');
                }

                $rows = $builder->orderBy('line_no', 'ASC')->get()->getResultArray();
            }
        } catch (\Throwable $e) {
            $rows = array();
        }

        if (!empty($rows)) {
            $normalized = array();

            foreach ($rows as $row) {
                $normalized[] = $this->normalizeIncomingRequestItem($row, $brandId, $payload);
            }

            return $this->applyPayloadDeliveryFallbackToItems($normalized, $payload, $brandId);
        }

        if (isset($payload['items']) && is_array($payload['items'])) {
            $normalized = array();

            foreach ($payload['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $normalized[] = $this->normalizeIncomingRequestItem($item, $brandId, $payload);
            }

            return $this->applyPayloadDeliveryFallbackToItems($normalized, $payload, $brandId);
        }

        return array();
    }

    private function applyPayloadDeliveryFallbackToItems(array $items, array $payload = array(), $brandId = 0)
    {
        $headerName = trim((string) ($payload['delivery_warehouse_name'] ?? ($payload['warehouse_name'] ?? '')));
        $headerAddress = trim((string) ($payload['delivery_address'] ?? ($payload['warehouse_address'] ?? '')));
        $headerWarehouseId = (int) ($payload['delivery_warehouse_id'] ?? ($payload['preferred_warehouse_id'] ?? ($payload['warehouse_id'] ?? 0)));

        // If Inventory forgot warehouse id on lines, use brand default warehouse from inventory_db.
        if ($headerWarehouseId <= 0 && (int) $brandId > 0) {
            try {
                $db = \Config\Inventory_Database::ci();
                $default = $db->table('inventory_warehouses')
                    ->select('id')
                    ->where('brand_id', (int) $brandId)
                    ->where('status', 'active')
                    ->orderBy('is_default', 'DESC')
                    ->orderBy('id', 'ASC')
                    ->get(1)
                    ->getRowArray();
                $headerWarehouseId = (int) ($default['id'] ?? 0);
            } catch (\Throwable $e) {
                $headerWarehouseId = 0;
            }
        }

        foreach ($items as &$item) {
            if (!is_array($item)) {
                continue;
            }

            $lineWarehouseId = (int) ($item['delivery_warehouse_id'] ?? ($item['preferred_warehouse_id'] ?? ($item['warehouse_id'] ?? 0)));
            if ($lineWarehouseId <= 0 && $headerWarehouseId > 0) {
                $item['delivery_warehouse_id'] = $headerWarehouseId;
                $item['preferred_warehouse_id'] = $headerWarehouseId;
                $item['warehouse_id'] = $headerWarehouseId;
                $item = $this->normalizeIncomingRequestItem($item, $brandId, $payload);
            }

            if (trim((string) ($item['delivery_warehouse_name'] ?? '')) === '' && $headerName !== '') {
                $item['delivery_warehouse_name'] = $headerName;
                $item['warehouse_name'] = $headerName;
            }

            if (trim((string) ($item['delivery_address'] ?? '')) === '' && $headerAddress !== '') {
                $item['delivery_address'] = $headerAddress;
                $item['warehouse_address'] = $headerAddress;
            }

            // Final live lookup if still missing address but warehouse id is known.
            $wid = (int) ($item['delivery_warehouse_id'] ?? ($item['preferred_warehouse_id'] ?? ($item['warehouse_id'] ?? 0)));
            if ($wid > 0 && trim((string) ($item['delivery_address'] ?? '')) === '') {
                $lookup = $this->lookupInventoryWarehouseDelivery((int) $brandId, $wid);
                foreach ($lookup as $key => $value) {
                    if ($value === null || $value === '') {
                        continue;
                    }
                    if (!isset($item[$key]) || $item[$key] === '' || $item[$key] === null) {
                        $item[$key] = $value;
                    }
                }
            }
        }
        unset($item);

        return $items;
    }

    public function erpRequestDocuments($erpRequestId, $payload = array())
    {
        $erpRequestId = (int) $erpRequestId;
        $rows = array();

        try {
            if ($erpRequestId > 0 && $this->tableExists('erp_document_links', true) && $this->tableExists('erp_documents', true)) {
                $builder = $this->erpDb->table('erp_document_links dl')
                    ->select('dl.link_type, dl.module_key, dl.reference_type, dl.reference_id, d.*')
                    ->join('erp_documents d', 'd.id = dl.document_id', 'inner')
                    ->where('dl.reference_id', $erpRequestId);

                if (in_array('reference_type', $this->tableColumns('erp_document_links', true), true)) {
                    $builder->groupStart()
                        ->where('dl.reference_type', 'erp_request')
                        ->orWhere('dl.reference_type', 'request')
                        ->groupEnd();
                }

                if (in_array('status', $this->tableColumns('erp_documents', true), true)) {
                    $builder->where('d.status', 'active');
                }

                $rows = $builder->orderBy('dl.id', 'ASC')->get()->getResultArray();
            }
        } catch (\Throwable $e) {
            $rows = array();
        }

        if (!empty($rows)) {
            return $rows;
        }

        if (isset($payload['documents']) && is_array($payload['documents'])) {
            return $payload['documents'];
        }

        return array();
    }

    public function erpRequestEvents($erpRequestId)
    {
        $erpRequestId = (int) $erpRequestId;

        try {
            if ($erpRequestId <= 0 || !$this->tableExists('erp_request_events', true)) {
                return array();
            }

            $builder = $this->erpDb->table('erp_request_events')
                ->where('request_id', $erpRequestId);

            if (in_array('status', $this->tableColumns('erp_request_events', true), true)) {
                $builder->where('status', 'active');
            }

            return $builder->orderBy('id', 'ASC')->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function integrationWithRequest($integrationId, $brandId = 0)
    {
        $integrationId = (int) $integrationId;

        if ($integrationId <= 0 || $brandId <= 0) {
            return array();
        }

        try {
            $builder = $this->erpDb->table('erp_module_integration_requests mir')
                ->select('mir.id AS integration_id, mir.request_key, mir.reference_type, mir.request_status AS integration_status, mir.payload_json AS integration_payload_json, mir.response_json AS integration_response_json, mir.created_at AS integration_created_at, mir.processed_at AS integration_processed_at')
                ->select('r.*')
                ->join('erp_requests r', 'r.id = mir.request_id', 'inner')
                ->where('mir.id', $integrationId)
                ->where('mir.target_module', 'procurement')
                ->where('r.target_module', 'procurement');

            $this->applyIncomingBrandFilter($builder, (int) $brandId);

            if (in_array('status', $this->tableColumns('erp_requests', true), true)) {
                $builder->where('r.status', 'active');
            }

            return $builder->get(1)->getRowArray() ?: array();
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function acceptIncoming($user, $integrationId)
    {
        $brandId = $this->resolveBrandId($user);
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Company brand context is missing for this procurement user.');
        }

        $userId = $this->resolveUserId($user);
        $integrationId = (int) $integrationId;

        $row = $this->integrationWithRequest($integrationId, $brandId);

        if (empty($row)) {
            return array('success' => false, 'message' => 'Incoming purchase request not found. Check request_type, request_key, reference_type and pending queue status.');
        }

        $policy = $this->intakePolicy();
        if ($policy->isReturnIntakeRow($row, array(
            'request_key' => $row['request_key'] ?? '',
            'reference_type' => $row['reference_type'] ?? '',
        ))) {
            return array(
                'success' => false,
                'message' => 'This is a purchase return request. Review it under Procurement → Purchase Returns.',
            );
        }

        $erpRequestId = (int) (isset($row['id']) ? $row['id'] : 0);
        $row['integration_id'] = $integrationId;
        $payload = $this->decodeJson(isset($row['request_payload_json']) ? $row['request_payload_json'] : '');
        $payload['brand_id'] = isset($payload['brand_id']) ? (int) $payload['brand_id'] : (int) ($row['brand_id'] ?? $brandId);
        $row = $this->enrichIncomingRowFromPayload($row, $payload);
        $items = $this->erpRequestItems($erpRequestId, $payload);
        $local = $this->localSourcingByErpRequest($erpRequestId);

        if (!empty($local)) {
            $this->markAcceptedInErp($row, $local, $userId, 'Request already accepted by Procurement.');

            return array(
                'success' => true,
                'message' => 'Incoming purchase request is already accepted.',
                'data' => array(
                    'integration_id' => $integrationId,
                    'erp_request_id' => $erpRequestId,
                    'sourcing_request_id' => (int) $local['id'],
                    'sourcing_no' => isset($local['request_no']) ? $local['request_no'] : '',
                    'tracking_request_no' => isset($local['request_no']) ? $local['request_no'] : ''
                )
            );
        }

        $sourcingNo = $this->canonicalRequestNo($row, $payload, $erpRequestId, $integrationId);

        $payload['tracking_request_no'] = $sourcingNo;
        $payload['erp_request_id'] = $erpRequestId;
        $payload['erp_request_no'] = $sourcingNo;
        $payload['integration_request_id'] = $integrationId;

        $created = $this->createLocalSourcingFromErpRow($brandId, $userId, $row, $integrationId, $payload, $items, true);

        if (empty($created['success']) || (int) ($created['sourcing_id'] ?? 0) <= 0) {
            return array(
                'success' => false,
                'message' => isset($created['message']) ? $created['message'] : 'Unable to create Procurement sourcing request from Inventory purchase request.',
                'data' => array(
                    'integration_id' => $integrationId,
                    'erp_request_id' => $erpRequestId
                )
            );
        }

        $sourcingId = (int) $created['sourcing_id'];
        $sourcingNo = isset($created['sourcing_no']) ? $created['sourcing_no'] : $sourcingNo;
        $local = array('id' => $sourcingId, 'request_no' => $sourcingNo, 'sourcing_no' => $sourcingNo);
        $this->markAcceptedInErp($row, $local, $userId, 'Inventory purchase request accepted by Procurement.');

        return array(
            'success' => true,
            'message' => 'Incoming purchase request accepted.',
            'data' => array(
                'integration_id' => $integrationId,
                'erp_request_id' => $erpRequestId,
                'sourcing_request_id' => $sourcingId,
                'sourcing_no' => $sourcingNo,
                'tracking_request_no' => $sourcingNo
            )
        );
    }

    public function rejectIncoming($user, $integrationId, $reason = '')
    {
        $brandId = $this->resolveBrandId($user);
        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Company brand context is missing for this procurement user.');
        }

        $userId = $this->resolveUserId($user);
        $integrationId = (int) $integrationId;
        $now = $this->nowValue();
        $reason = trim((string) $reason);

        if ($reason === '') {
            $reason = 'Rejected by Procurement.';
        }

        $row = $this->integrationWithRequest($integrationId, $brandId);

        if (empty($row)) {
            return array('success' => false, 'message' => 'Incoming purchase request not found.');
        }

        $erpRequestId = (int) (isset($row['id']) ? $row['id'] : 0);
        $responsePayload = array(
            'source_module' => 'procurement',
            'target_module' => 'inventory',
            'procurement_status' => 'rejected',
            'rejected_by_user_id' => $userId,
            'rejection_reason' => $reason,
            'rejected_at' => $now
        );

        try {
            $this->erpDb->transStart();

            $this->erpDb->table('erp_module_integration_requests')
                ->where('id', $integrationId)
                ->update($this->onlyColumns('erp_module_integration_requests', array(
                    'request_status' => 'rejected',
                    'response_json' => $this->encodeJson($responsePayload),
                    'processed_at' => $now,
                    'error_message' => $reason
                ), true));

            $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->update($this->onlyColumns('erp_requests', array(
                    'request_status' => 'rejected',
                    'approval_status' => 'rejected',
                    'fulfillment_status' => 'rejected_by_procurement',
                    'response_payload_json' => $this->encodeJson($responsePayload),
                    'rejected_at' => $now,
                    'updated_by_user_id' => $userId,
                    'updated_at' => $now
                ), true));

            $this->insertErpEvent($erpRequestId, isset($row['brand_id']) ? (int) $row['brand_id'] : $brandId, 'procurement.purchase_request.rejected', 'Purchase request rejected by Procurement', $reason, $userId, array(
                'integration_id' => $integrationId,
                'rejection_reason' => $reason
            ));

            $this->erpDb->transComplete();

            if ($this->erpDb->transStatus() === false) {
                return array('success' => false, 'message' => 'Unable to reject incoming purchase request.');
            }
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }

        return array('success' => true, 'message' => 'Incoming purchase request rejected and Inventory was updated.');
    }

    private function markAcceptedInErp($row, $local, $userId, $message)
    {
        $now = $this->nowValue();
        $erpRequestId = (int) (isset($row['id']) ? $row['id'] : 0);
        $integrationId = (int) (isset($row['integration_id']) ? $row['integration_id'] : 0);
        $sourcingId = isset($local['id']) ? (int) $local['id'] : 0;
        $sourcingNo = isset($local['request_no']) ? $local['request_no'] : (isset($local['sourcing_no']) ? $local['sourcing_no'] : '');

        $responsePayload = array(
            'source_module' => 'procurement',
            'target_module' => 'inventory',
            'procurement_status' => 'accepted',
            'procurement_sourcing_request_id' => $sourcingId,
            'procurement_sourcing_request_no' => $sourcingNo,
            'tracking_request_no' => $sourcingNo,
            'original_request_no' => isset($row['request_no']) ? $row['request_no'] : $sourcingNo,
            'accepted_by_user_id' => $userId,
            'accepted_at' => $now,
            'next_step' => 'rfq_or_vendor_sourcing'
        );

        try {
            $this->erpDb->transStart();

            if ($integrationId > 0) {
                $this->erpDb->table('erp_module_integration_requests')
                    ->where('id', $integrationId)
                    ->update($this->onlyColumns('erp_module_integration_requests', array(
                        'request_status' => 'processing',
                        'response_json' => $this->encodeJson($responsePayload)
                    ), true));
            }

            if ($erpRequestId > 0) {
                $this->erpDb->table('erp_requests')
                    ->where('id', $erpRequestId)
                    ->update($this->onlyColumns('erp_requests', array(
                        'target_reference_type' => 'procurement_sourcing_request',
                        'target_reference_id' => $sourcingId > 0 ? $sourcingId : null,
                        'target_reference_no' => $sourcingNo !== '' ? $sourcingNo : null,
                        'request_status' => 'processing',
                        'approval_status' => 'approved',
                        'fulfillment_status' => 'procurement_in_progress',
                        'response_payload_json' => $this->encodeJson($responsePayload),
                        'updated_by_user_id' => $userId,
                        'updated_at' => $now
                    ), true));

                $this->insertErpEvent($erpRequestId, isset($row['brand_id']) ? (int) $row['brand_id'] : 0, 'procurement.purchase_request.accepted', 'Purchase request accepted by Procurement', $message, $userId, array(
                    'integration_id' => $integrationId,
                    'sourcing_request_id' => $sourcingId,
                    'sourcing_request_no' => $sourcingNo,
                    'tracking_request_no' => $sourcingNo
                ));
            }

            $this->erpDb->transComplete();
        } catch (\Throwable $e) {
        }
    }

    private function insertErpEvent($requestId, $brandId, $eventKey, $eventTitle, $eventNote, $userId, $payload = array())
    {
        try {
            if (!$this->tableExists('erp_request_events', true)) {
                return;
            }

            $this->erpDb->table('erp_request_events')->insert($this->onlyColumns('erp_request_events', array(
                'request_id' => (int) $requestId,
                'brand_id' => (int) $brandId,
                'event_key' => $eventKey,
                'event_title' => $eventTitle,
                'event_note' => $eventNote,
                'old_request_status' => null,
                'new_request_status' => null,
                'old_approval_status' => null,
                'new_approval_status' => null,
                'event_payload_json' => $this->encodeJson($payload),
                'created_by_module' => 'procurement',
                'created_by_user_id' => (int) $userId,
                'status' => 'active',
                'created_at' => $this->nowValue()
            ), true));
        } catch (\Throwable $e) {
        }
    }
}
