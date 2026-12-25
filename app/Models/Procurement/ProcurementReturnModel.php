<?php

namespace App\Models\Procurement;

use Config\Database;

class ProcurementReturnModel extends ProcurementBaseModel
{
    protected $table = 'proc_pm_purchase_returns';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = array(
        'brand_id',
        'branch_id',
        'integration_request_id',
        'erp_request_id',
        'erp_request_no',
        'return_no',
        'return_date',
        'po_id',
        'po_no',
        'invoice_id',
        'vendor_id',
        'vendor_name',
        'vendor_email',
        'return_reason',
        'return_type',
        'return_value',
        'inventory_payload_json',
        'supplier_authorization_no',
        'return_status',
        'vendor_send_status',
        'vendor_accept_token',
        'vendor_accept_url',
        'vendor_reject_url',
        'vendor_accept_status',
        'vendor_accept_note',
        'vendor_accepted_at',
        'vendor_responded_at',
        'vendor_sent_at',
        'finance_send_status',
        'finance_sent_at',
        'finance_credit_erp_request_id',
        'finance_settlement_id',
        'inbound_delivery_id',
        'expected_resolution',
        'prn_status',
        'physical_return_status',
        'financial_settlement_status',
        'replacement_status',
        'vendor_rma_no',
        'inventory_status',
        'sent_back_to_inventory_at',
        'inventory_replacement_erp_request_id',
        'closure_note',
        'closed_by_user_id',
        'closed_at',
        'created_by_user_id',
        'status',
        'created_at',
        'updated_at'
    );

    private $columnsCache = array();
    private $erpDb = null;

    public function __construct()
    {
        parent::__construct();

        try {
            $cfg = new \Config\Procurement_Database();

            if (isset($cfg->erp_core)) {
                $this->erpDb = Database::connect($cfg->erp_core, false);
            }
        } catch (\Throwable $e) {
        }

        if (!$this->erpDb) {
            try {
                $this->erpDb = Database::connect('erp', false);
            } catch (\Throwable $e) {
                $this->erpDb = null;
            }
        }

        if (!$this->erpDb) {
            try {
                $this->erpDb = Database::connect('default', false);
            } catch (\Throwable $e) {
                $this->erpDb = $this->db;
            }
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

    protected function brandId($user = null)
    {
        return parent::brandId($user);
    }

    private function userId($user)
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

    private function numberValue($value)
    {
        return is_numeric($value) ? (float) $value : 0;
    }

    private function makeToken()
    {
        try {
            return bin2hex(random_bytes(24));
        } catch (\Throwable $e) {
            return sha1(uniqid('prn', true) . mt_rand(1000, 9999));
        }
    }

    private function publicBaseUrl()
    {
        try {
            $cfg = new \Config\ProcurementEmail();

            if (isset($cfg->publicBaseUrl) && trim((string) $cfg->publicBaseUrl) !== '') {
                return rtrim(trim((string) $cfg->publicBaseUrl), '/');
            }
        } catch (\Throwable $e) {
        }

        return rtrim(site_url(), '/');
    }

    private function normalizeReturnType($value)
    {
        $value = strtolower(trim((string) $value));

        if (in_array($value, array('replacement', 'replace', 'supplier_replacement', 'replacement_request', 'replace_goods'), true)) {
            return 'replacement';
        }

        return 'return_credit';
    }

    private function resolvePrnPoId(array $payload, array $erpRow = array())
    {
        $poId = (int) ($payload['po_id'] ?? $payload['purchase_order_id'] ?? $payload['poId'] ?? 0);

        if ($poId <= 0 && !empty($payload['return_details']) && is_array($payload['return_details'])) {
            $poId = (int) ($payload['return_details']['po_id'] ?? $payload['return_details']['purchase_order_id'] ?? 0);
        }

        if ($poId <= 0 && !empty($payload['items']) && is_array($payload['items'])) {
            foreach ($payload['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $itemPoId = (int) ($item['po_id'] ?? $item['purchase_order_id'] ?? 0);

                if ($itemPoId > 0) {
                    $poId = $itemPoId;
                    break;
                }
            }
        }

        if ($poId <= 0) {
            $refType = strtolower(trim((string) ($erpRow['target_reference_type'] ?? $erpRow['source_reference_type'] ?? '')));

            if (in_array($refType, array('proc_pm_purchase_order', 'purchase_order', 'po'), true)) {
                $poId = (int) ($erpRow['target_reference_id'] ?? $erpRow['source_reference_id'] ?? 0);
            }
        }

        if ($poId <= 0) {
            $inboundId = 0;
            if (!empty($payload['return_details']['inbound_delivery_id'])) {
                $inboundId = (int) $payload['return_details']['inbound_delivery_id'];
            } elseif (strtolower(trim((string) ($erpRow['source_reference_type'] ?? ''))) === 'inbound_delivery') {
                $inboundId = (int) ($erpRow['source_reference_id'] ?? 0);
            }
            if ($inboundId > 0) {
                $brandId = (int) ($erpRow['brand_id'] ?? ($payload['brand_id'] ?? 0));
                $poId = $this->resolvePoIdFromInboundDelivery($brandId, $inboundId);
            }
        }

        if ($poId <= 0 && !empty($payload)) {
            $poId = $this->resolvePoIdFromPrnPayload((int) ($erpRow['brand_id'] ?? ($payload['brand_id'] ?? 0)), $payload);
        }

        return $poId;
    }

    private function looksLikeInboundNo($value)
    {
        return (bool) preg_match('/^INB[-_]/i', trim((string) $value));
    }

    private function looksLikeGrnNo($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return false;
        }

        return (bool) preg_match('/^(INB|GRN|DN)[-_]/i', $value);
    }

    /**
     * Resolve GRN / inbound delivery number from Inventory payload or linked inbound.
     */
    private function resolveGrnNo(array $payload, array $return = array(), array $erpRow = array())
    {
        $details = (isset($payload['return_details']) && is_array($payload['return_details']))
            ? $payload['return_details']
            : array();

        $candidates = array(
            $payload['grn_no'] ?? '',
            $payload['grn_number'] ?? '',
            $payload['inbound_no'] ?? '',
            $payload['delivery_no'] ?? '',
            $payload['inbound_delivery_no'] ?? '',
            $details['grn_no'] ?? '',
            $details['grn_number'] ?? '',
            $details['inbound_no'] ?? '',
            $details['delivery_no'] ?? '',
            $details['inbound_delivery_no'] ?? '',
            $return['grn_no'] ?? '',
        );

        $sourceType = strtolower(trim((string) (
            $payload['source_reference_type']
            ?? $details['source_reference_type']
            ?? $erpRow['source_reference_type']
            ?? ''
        )));
        $sourceNo = trim((string) (
            $payload['source_reference_no']
            ?? $details['source_reference_no']
            ?? $erpRow['source_reference_no']
            ?? ''
        ));
        if ($sourceNo !== '' && (in_array($sourceType, array('inbound_delivery', 'grn', 'goods_receipt'), true) || $this->looksLikeGrnNo($sourceNo) || $this->looksLikeInboundNo($sourceNo))) {
            $candidates[] = $sourceNo;
        }

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);
            if ($candidate !== '') {
                return $candidate;
            }
        }

        $inboundId = (int) (
            $return['inbound_delivery_id']
            ?? $payload['inbound_delivery_id']
            ?? $details['inbound_delivery_id']
            ?? $payload['source_reference_id']
            ?? 0
        );
        if ($inboundId <= 0 && $sourceType === 'inbound_delivery') {
            $inboundId = (int) ($erpRow['source_reference_id'] ?? 0);
        }

        if ($inboundId > 0) {
            $fromInbound = $this->lookupInboundDeliveryNo(
                (int) ($return['brand_id'] ?? ($payload['brand_id'] ?? ($erpRow['brand_id'] ?? 0))),
                $inboundId
            );
            if ($fromInbound !== '') {
                return $fromInbound;
            }
        }

        // Last resort: Inventory inbound for this PO, then local Procurement GRN (Pro+Fin / Proc-only).
        $poId = (int) ($return['po_id'] ?? ($payload['po_id'] ?? 0));
        $brandId = (int) ($return['brand_id'] ?? ($payload['brand_id'] ?? ($erpRow['brand_id'] ?? 0)));
        if ($poId > 0 && $brandId > 0) {
            $fromPo = $this->lookupInboundDeliveryNoForPo($brandId, $poId);
            if ($fromPo !== '') {
                return $fromPo;
            }

            $local = $this->lookupLocalProcurementGrn($brandId, $poId);
            if (!empty($local['grn_no'])) {
                return (string) $local['grn_no'];
            }
        }

        return '';
    }

    /**
     * Local Procurement GRN (no Inventory) — header + line snapshot for PRN.
     */
    private function lookupLocalProcurementGrn($brandId, $poId)
    {
        try {
            $model = new ProcurementGoodsReceivedModel();
            return $model->grnContextForPo((int) $brandId, (int) $poId);
        } catch (\Throwable $e) {
            return array();
        }
    }

    /**
     * Unified GRN context for PRN: Inventory inbound/GRN first, else local Procurement GRN.
     */
    private function resolveGrnContextForPrn(array $payload, array $return = array(), array $erpRow = array())
    {
        $brandId = (int) ($return['brand_id'] ?? ($payload['brand_id'] ?? ($erpRow['brand_id'] ?? 0)));
        $poId = (int) ($return['po_id'] ?? ($payload['po_id'] ?? 0));
        $details = (isset($payload['return_details']) && is_array($payload['return_details']))
            ? $payload['return_details']
            : array();

        $grnNo = $this->resolveGrnNo($payload, $return, $erpRow);
        $context = array(
            'grn_no' => $grnNo,
            'grn_date' => trim((string) ($details['grn_date'] ?? ($payload['grn_date'] ?? ''))),
            'item_count' => (int) ($details['grn_item_count'] ?? ($payload['grn_item_count'] ?? 0)),
            'received_qty' => (float) ($details['grn_received_qty'] ?? ($payload['grn_received_qty'] ?? 0)),
            'po_no' => trim((string) ($return['po_no'] ?? ($payload['po_no'] ?? ''))),
            'source' => trim((string) ($details['grn_source'] ?? '')),
            'items' => (isset($details['grn_items']) && is_array($details['grn_items'])) ? $details['grn_items'] : array(),
        );

        if ($poId > 0 && $brandId > 0) {
            $local = $this->lookupLocalProcurementGrn($brandId, $poId);
            if (!empty($local['grn_no'])) {
                if ($context['grn_no'] === '' || strcasecmp($context['grn_no'], (string) $local['grn_no']) === 0) {
                    $context['grn_no'] = (string) $local['grn_no'];
                    $context['grn_date'] = (string) ($local['grn_date'] ?? $context['grn_date']);
                    $context['item_count'] = (int) ($local['item_count'] ?? $context['item_count']);
                    $context['received_qty'] = (float) ($local['received_qty'] ?? $context['received_qty']);
                    $context['po_no'] = (string) ($local['po_no'] ?? $context['po_no']);
                    $context['source'] = 'procurement';
                    $context['items'] = isset($local['items']) && is_array($local['items']) ? $local['items'] : array();
                }
            } elseif ($context['grn_no'] !== '' && $context['source'] === '') {
                $context['source'] = 'inventory';
            }
        }

        return $context;
    }

    /**
     * Stamp unified GRN details onto PRN payload (Inventory or local Procurement GRN).
     */
    private function applyGrnContextToPayload(array $payload, array $return = array(), array $erpRow = array())
    {
        $context = $this->resolveGrnContextForPrn($payload, $return, $erpRow);
        $grnNo = trim((string) ($context['grn_no'] ?? ''));
        if ($grnNo === '') {
            return $payload;
        }

        if (!isset($payload['return_details']) || !is_array($payload['return_details'])) {
            $payload['return_details'] = array();
        }

        $payload['grn_no'] = $grnNo;
        $payload['grn_item_count'] = (int) ($context['item_count'] ?? 0);
        $payload['grn_received_qty'] = (float) ($context['received_qty'] ?? 0);
        $payload['return_details']['grn_no'] = $grnNo;
        $payload['return_details']['grn_date'] = (string) ($context['grn_date'] ?? '');
        $payload['return_details']['grn_item_count'] = (int) ($context['item_count'] ?? 0);
        $payload['return_details']['grn_received_qty'] = (float) ($context['received_qty'] ?? 0);
        $payload['return_details']['grn_source'] = (string) ($context['source'] ?? '');
        $payload['return_details']['grn_po_no'] = (string) ($context['po_no'] ?? ($payload['po_no'] ?? ''));
        $payload['return_details']['grn_items'] = isset($context['items']) && is_array($context['items'])
            ? $context['items']
            : array();

        return $payload;
    }

    private function lookupInboundDeliveryNo($brandId, $inboundDeliveryId)
    {
        $brandId = (int) $brandId;
        $inboundDeliveryId = (int) $inboundDeliveryId;
        if ($inboundDeliveryId <= 0) {
            return '';
        }

        try {
            $inv = \Config\Inventory_Database::connect();
            $brandSql = $brandId > 0 ? " AND brand_id = {$brandId}" : '';
            $res = $inv->query(
                "SELECT delivery_no, grn_no, inbound_no
                 FROM inventory_inbound_deliveries
                 WHERE id = {$inboundDeliveryId}{$brandSql}
                 LIMIT 1"
            );
            if ($res && ($row = $res->fetch_assoc())) {
                foreach (array('grn_no', 'delivery_no', 'inbound_no') as $key) {
                    $val = trim((string) ($row[$key] ?? ''));
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return '';
    }

    private function lookupInboundDeliveryNoForPo($brandId, $poId)
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        if ($brandId <= 0 || $poId <= 0) {
            return '';
        }

        try {
            $inv = \Config\Inventory_Database::connect();
            $res = $inv->query(
                "SELECT delivery_no, grn_no, inbound_no
                 FROM inventory_inbound_deliveries
                 WHERE brand_id = {$brandId}
                   AND (
                        (reference_type IN ('purchase_order','po','proc_pm_purchase_order') AND reference_id = {$poId})
                        OR po_id = {$poId}
                   )
                 ORDER BY id DESC
                 LIMIT 1"
            );
            if ($res && ($row = $res->fetch_assoc())) {
                foreach (array('grn_no', 'delivery_no', 'inbound_no') as $key) {
                    $val = trim((string) ($row[$key] ?? ''));
                    if ($val !== '') {
                        return $val;
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return '';
    }

    private function resolveRequiredAction(array $return, array $payload = array())
    {
        $raw = strtolower(trim((string) (
            $return['expected_resolution']
            ?? $payload['expected_resolution']
            ?? ($payload['return_details']['expected_resolution'] ?? '')
            ?? ''
        )));
        if ($raw === '' && !empty($return['return_type'])) {
            $raw = strtolower(trim((string) $return['return_type']));
        }
        if (in_array($raw, array('replacement', 'replace'), true)) {
            return 'replacement';
        }
        if (in_array($raw, array('refund', 'return_refund'), true)) {
            return 'refund';
        }
        if (in_array($raw, array('credit_note', 'credit', 'return_credit'), true)) {
            return 'credit_note';
        }
        return $raw !== '' ? $raw : 'credit_note';
    }

    private function requiredActionLabel($action)
    {
        $map = array(
            'replacement' => 'Replacement',
            'credit_note' => 'Credit note',
            'refund' => 'Refund',
        );
        $action = strtolower(trim((string) $action));
        return $map[$action] ?? ucwords(str_replace('_', ' ', $action));
    }

    private function resolvePoIdFromPrnPayload($brandId, array $payload)
    {
        $brandId = (int) $brandId;
        $poId = (int) ($payload['po_id'] ?? $payload['purchase_order_id'] ?? 0);

        if ($poId <= 0 && !empty($payload['return_details']) && is_array($payload['return_details'])) {
            $details = $payload['return_details'];
            $poId = (int) ($details['po_id'] ?? $details['purchase_order_id'] ?? 0);
        }

        if ($poId > 0) {
            return $poId;
        }

        if ($brandId <= 0) {
            return 0;
        }

        $poNo = $this->resolvePrnPoNo($payload, array());

        if ($poNo === '') {
            return 0;
        }

        $context = $this->poContextForPrn($brandId, 0, $poNo);

        return (int) ($context['po']['id'] ?? 0);
    }

    private function resolvePoIdForReturn($brandId, array $return)
    {
        $brandId = (int) $brandId;
        $poId = (int) ($return['po_id'] ?? 0);

        if ($poId > 0) {
            return $poId;
        }

        $payload = $this->decodeJson($return['inventory_payload_json'] ?? '');

        if (is_array($payload)) {
            $poId = $this->resolvePoIdFromPrnPayload($brandId, $payload);

            if ($poId > 0) {
                return $poId;
            }
        }

        $inboundId = (int) ($return['inbound_delivery_id'] ?? 0);

        if ($inboundId > 0) {
            $poId = $this->resolvePoIdFromInboundDelivery($brandId, $inboundId);

            if ($poId > 0) {
                return $poId;
            }
        }

        return 0;
    }

    private function resolvePoIdFromInboundDelivery($brandId, $inboundDeliveryId)
    {
        $brandId = (int) $brandId;
        $inboundDeliveryId = (int) $inboundDeliveryId;

        if ($inboundDeliveryId <= 0) {
            return 0;
        }

        try {
            $inv = \Config\Inventory_Database::connect();
            $brandSql = $brandId > 0 ? " AND brand_id = {$brandId}" : '';
            $res = $inv->query(
                "SELECT reference_type, reference_id
                 FROM inventory_inbound_deliveries
                 WHERE id = {$inboundDeliveryId}{$brandSql}
                 LIMIT 1"
            );

            if (!$res || !($row = $res->fetch_assoc())) {
                return 0;
            }

            $refType = strtolower(trim((string) ($row['reference_type'] ?? '')));
            $refId = (int) ($row['reference_id'] ?? 0);

            if (in_array($refType, array('purchase_order', 'po', 'proc_pm_purchase_order'), true) && $refId > 0) {
                return $refId;
            }

            if ($refType === 'prn_replacement' && $refId > 0) {
                $parent = $this->db->table('proc_pm_purchase_returns')
                    ->select('po_id, inbound_delivery_id, inventory_payload_json')
                    ->where('id', $refId)
                    ->get(1)
                    ->getRowArray();

                if (!empty($parent['po_id'])) {
                    return (int) $parent['po_id'];
                }

                if (!empty($parent['inbound_delivery_id'])) {
                    return $this->resolvePoIdFromInboundDelivery($brandId, (int) $parent['inbound_delivery_id']);
                }

                if (!empty($parent['inventory_payload_json'])) {
                    $payload = $this->decodeJson($parent['inventory_payload_json']);

                    if (is_array($payload)) {
                        return $this->resolvePoIdFromPrnPayload($brandId, $payload);
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        return 0;
    }

    private function resolvePrnPoNo(array $payload, array $erpRow = array())
    {
        $candidates = array();

        if (!empty($payload['return_details']) && is_array($payload['return_details'])) {
            $details = $payload['return_details'];
            $candidates[] = isset($details['original_po_no']) ? $details['original_po_no'] : '';
            $candidates[] = isset($details['po_no']) ? $details['po_no'] : '';
        }

        $candidates[] = isset($payload['original_po_no']) ? $payload['original_po_no'] : '';
        $candidates[] = isset($payload['po_no']) ? $payload['po_no'] : '';
        $candidates[] = isset($erpRow['source_reference_no']) ? $erpRow['source_reference_no'] : '';
        $candidates[] = isset($erpRow['target_reference_no']) ? $erpRow['target_reference_no'] : '';

        if (!empty($payload['items']) && is_array($payload['items'])) {
            foreach ($payload['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                $candidates[] = isset($item['po_no']) ? $item['po_no'] : '';
                $candidates[] = isset($item['original_po_no']) ? $item['original_po_no'] : '';
            }
        }

        foreach ($candidates as $candidate) {
            $candidate = trim((string) $candidate);

            if ($candidate !== '' && !$this->looksLikeInboundNo($candidate)) {
                return $candidate;
            }
        }

        return '';
    }

    private function resolvePrnVendorHints(array $payload)
    {
        $vendorId = (int) ($payload['vendor_id'] ?? 0);
        $vendorName = trim((string) ($payload['vendor_name'] ?? ''));
        $vendorEmail = trim((string) ($payload['vendor_email'] ?? ''));

        if (!empty($payload['return_details']) && is_array($payload['return_details'])) {
            $details = $payload['return_details'];

            if ($vendorId <= 0 && !empty($details['vendor_id'])) {
                $vendorId = (int) $details['vendor_id'];
            }

            if ($vendorName === '' && !empty($details['vendor_name'])) {
                $vendorName = trim((string) $details['vendor_name']);
            }

            if ($vendorEmail === '' && !empty($details['vendor_email'])) {
                $vendorEmail = trim((string) $details['vendor_email']);
            }
        }

        if (!empty($payload['items']) && is_array($payload['items'])) {
            foreach ($payload['items'] as $item) {
                if (!is_array($item)) {
                    continue;
                }

                if ($vendorId <= 0 && !empty($item['vendor_id'])) {
                    $vendorId = (int) $item['vendor_id'];
                }

                if ($vendorName === '' && !empty($item['vendor_name'])) {
                    $vendorName = trim((string) $item['vendor_name']);
                }

                if ($vendorEmail === '' && !empty($item['vendor_email'])) {
                    $vendorEmail = trim((string) $item['vendor_email']);
                }

                if ($vendorId > 0 && $vendorName !== '' && $vendorEmail !== '') {
                    break;
                }
            }
        }

        return array(
            'vendor_id' => $vendorId,
            'vendor_name' => $vendorName,
            'vendor_email' => $vendorEmail
        );
    }

    private function lookupVendorRecord($brandId, $vendorId = 0, $vendorName = '')
    {
        $brandId = (int) $brandId;
        $vendorId = (int) $vendorId;
        $vendorName = trim((string) $vendorName);

        if ($brandId <= 0 || ($vendorId <= 0 && $vendorName === '')) {
            return array();
        }

        if (count($this->tableColumns('proc_vendors')) === 0) {
            return array();
        }

        try {
            if ($vendorId > 0) {
                $builder = $this->db->table('proc_vendors')->where('id', $vendorId);

                if (in_array('brand_id', $this->tableColumns('proc_vendors'), true)) {
                    $builder->where('brand_id', $brandId);
                }

                $row = $builder->get(1)->getRowArray();

                if (!empty($row)) {
                    return $row;
                }
            }

            if ($vendorName === '') {
                return array();
            }

            $builder = $this->db->table('proc_vendors');

            if (in_array('brand_id', $this->tableColumns('proc_vendors'), true)) {
                $builder->where('brand_id', $brandId);
            }

            if (in_array('status', $this->tableColumns('proc_vendors'), true)) {
                $builder->where('status !=', 'deleted');
            } elseif (in_array('vendor_status', $this->tableColumns('proc_vendors'), true)) {
                $builder->where('vendor_status !=', 'deleted');
            }

            $row = $builder->where('vendor_name', $vendorName)->get(1)->getRowArray();

            if (!empty($row)) {
                return $row;
            }

            if (in_array('legal_entity_name', $this->tableColumns('proc_vendors'), true)) {
                $row = $this->db->table('proc_vendors')
                    ->where('brand_id', $brandId)
                    ->where('legal_entity_name', $vendorName)
                    ->get(1)
                    ->getRowArray();

                if (!empty($row)) {
                    return $row;
                }
            }
        } catch (\Throwable $e) {
            return array();
        }

        return array();
    }

    private function enrichPrnVendorDetails(array $payload, $brandId, array $erpRow = array())
    {
        $hints = $this->resolvePrnVendorHints($payload);

        if ($hints['vendor_id'] > 0) {
            $payload['vendor_id'] = $hints['vendor_id'];
        }

        if ($hints['vendor_name'] !== '') {
            $payload['vendor_name'] = $hints['vendor_name'];
        }

        if ($hints['vendor_email'] !== '') {
            $payload['vendor_email'] = $hints['vendor_email'];
        }

        $poNo = $this->resolvePrnPoNo($payload, $erpRow);

        if ($poNo !== '') {
            $payload['po_no'] = $poNo;
        }

        if (!empty($payload['return_details']) && is_array($payload['return_details']) && empty($payload['po_id'])) {
            $detailsPoId = (int) ($payload['return_details']['po_id'] ?? $payload['return_details']['purchase_order_id'] ?? 0);

            if ($detailsPoId > 0) {
                $payload['po_id'] = $detailsPoId;
            }
        }

        $payload = $this->enrichPrnPayloadFromPo($payload, $brandId, $erpRow);

        $vendorId = (int) ($payload['vendor_id'] ?? 0);
        $vendorName = trim((string) ($payload['vendor_name'] ?? ''));
        $vendorEmail = trim((string) ($payload['vendor_email'] ?? ''));

        if ($vendorEmail === '' || $vendorName === '' || $vendorId <= 0) {
            $vendor = $this->lookupVendorRecord($brandId, $vendorId, $vendorName);

            if (!empty($vendor)) {
                if ($vendorId <= 0) {
                    $payload['vendor_id'] = (int) ($vendor['id'] ?? 0);
                }

                if ($vendorName === '') {
                    $payload['vendor_name'] = trim((string) ($vendor['vendor_name'] ?? ''));
                }

                if ($vendorEmail === '') {
                    $payload['vendor_email'] = trim((string) ($vendor['email'] ?? ''));
                }
            }
        }

        return $payload;
    }

    private function poContextForPrn($brandId, $poId = 0, $poNo = '')
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        $poNo = trim((string) $poNo);

        if ($brandId <= 0 || ($poId <= 0 && $poNo === '')) {
            return array();
        }

        if (count($this->tableColumns('proc_pm_purchase_orders')) === 0) {
            return array();
        }

        try {
            $vendorColumns = $this->tableColumns('proc_vendors');
            $select = array('po.*');

            if (count($vendorColumns) > 0) {
                if (in_array('vendor_name', $vendorColumns, true)) {
                    $select[] = 'v.vendor_name AS vendor_name_lookup';
                }
                if (in_array('email', $vendorColumns, true)) {
                    $select[] = 'v.email AS vendor_email_lookup';
                }
                if (in_array('phone', $vendorColumns, true)) {
                    $select[] = 'v.phone AS vendor_phone_lookup';
                }
                if (in_array('gstin', $vendorColumns, true)) {
                    $select[] = 'v.gstin AS vendor_gstin_lookup';
                }
                if (in_array('legal_entity_name', $vendorColumns, true)) {
                    $select[] = 'v.legal_entity_name AS vendor_legal_entity_lookup';
                }
            }

            $builder = $this->db->table('proc_pm_purchase_orders po')
                ->select(implode(', ', $select))
                ->where('po.brand_id', $brandId);

            if (count($vendorColumns) > 0) {
                $builder->join('proc_vendors v', 'v.id = po.vendor_id', 'left');
            }

            if ($poId > 0) {
                $builder->where('po.id', $poId);
            } else {
                $builder->where('po.po_no', $poNo);
            }

            $po = $builder->get(1)->getRowArray();

            if (empty($po)) {
                return array();
            }

            $items = array();

            if (count($this->tableColumns('proc_pm_purchase_order_items')) > 0) {
                $items = $this->db->table('proc_pm_purchase_order_items')
                    ->where('po_id', (int) ($po['id'] ?? 0))
                    ->orderBy('line_no', 'ASC')
                    ->get()
                    ->getResultArray();
            }

            return array(
                'po' => $po,
                'items' => $items
            );
        } catch (\Throwable $e) {
            return array();
        }
    }

    private function enrichPrnPayloadFromPo(array $payload, $brandId, array $erpRow = array())
    {
        $poId = $this->resolvePrnPoId($payload, $erpRow);
        $poNo = $this->resolvePrnPoNo($payload, $erpRow);

        if ($poId <= 0 && $poNo === '') {
            return $payload;
        }

        $context = $this->poContextForPrn($brandId, $poId, $poNo);

        if (empty($context['po'])) {
            if ($poId > 0) {
                $payload['po_id'] = $poId;
            }

            return $payload;
        }

        $po = $context['po'];

        $payload['po_id'] = (int) ($po['id'] ?? $poId);
        $payload['po_no'] = trim((string) ($po['po_no'] ?? $poNo));

        if (empty($payload['vendor_id']) && !empty($po['vendor_id'])) {
            $payload['vendor_id'] = (int) $po['vendor_id'];
        }

        if (empty(trim((string) ($payload['vendor_name'] ?? '')))) {
            $payload['vendor_name'] = trim((string) ($po['vendor_name'] ?? $po['vendor_name_lookup'] ?? ''));
        }

        if (empty(trim((string) ($payload['vendor_email'] ?? '')))) {
            $payload['vendor_email'] = trim((string) ($po['vendor_email_lookup'] ?? ''));
        }

        if (empty(trim((string) ($payload['vendor_phone'] ?? '')))) {
            $payload['vendor_phone'] = trim((string) ($po['vendor_phone_lookup'] ?? ''));
        }

        if (empty(trim((string) ($payload['vendor_gstin'] ?? '')))) {
            $payload['vendor_gstin'] = trim((string) ($po['vendor_gstin_lookup'] ?? ''));
        }

        $payload['po_details'] = array(
            'po_id' => (int) ($po['id'] ?? 0),
            'po_no' => $payload['po_no'],
            'po_date' => isset($po['po_date']) ? $po['po_date'] : '',
            'expected_delivery_date' => isset($po['expected_delivery_date']) ? $po['expected_delivery_date'] : '',
            'total_amount' => isset($po['total_amount']) ? (float) $po['total_amount'] : 0,
            'subtotal_amount' => isset($po['subtotal_amount']) ? (float) $po['subtotal_amount'] : 0,
            'tax_amount' => isset($po['tax_amount']) ? (float) $po['tax_amount'] : 0,
            'po_status' => isset($po['po_status']) ? $po['po_status'] : '',
            'vendor_accept_status' => isset($po['vendor_accept_status']) ? $po['vendor_accept_status'] : '',
            'inventory_send_status' => isset($po['inventory_send_status']) ? $po['inventory_send_status'] : '',
            'vendor_name' => trim((string) ($payload['vendor_name'] ?? '')),
            'vendor_email' => trim((string) ($payload['vendor_email'] ?? '')),
            'vendor_phone' => trim((string) ($payload['vendor_phone'] ?? '')),
            'vendor_gstin' => trim((string) ($payload['vendor_gstin'] ?? '')),
            'vendor_legal_entity_name' => trim((string) ($po['legal_entity_name'] ?? $po['vendor_legal_entity_lookup'] ?? ''))
        );

        if (!empty($context['items'])) {
            $payload['po_items'] = $context['items'];
        }

        return $payload;
    }

    private function applyPoContextToIncomingPrnRow(array $row, array $payload, $brandId)
    {
        $payload = $this->enrichPrnVendorDetails($payload, $brandId, $row);

        $row['po_id'] = (int) ($payload['po_id'] ?? $this->resolvePrnPoId($payload, $row));
        $row['po_no'] = isset($payload['po_no']) ? (string) $payload['po_no'] : (isset($row['po_no']) ? (string) $row['po_no'] : '');
        $row['vendor_id'] = (int) ($payload['vendor_id'] ?? ($row['vendor_id'] ?? 0));
        $row['vendor_name'] = isset($payload['vendor_name']) ? (string) $payload['vendor_name'] : (isset($row['vendor_name']) ? (string) $row['vendor_name'] : '');
        $row['vendor_email'] = isset($payload['vendor_email']) ? (string) $payload['vendor_email'] : (isset($row['vendor_email']) ? (string) $row['vendor_email'] : '');
        $row['vendor_phone'] = isset($payload['vendor_phone']) ? (string) $payload['vendor_phone'] : '';
        $row['vendor_gstin'] = isset($payload['vendor_gstin']) ? (string) $payload['vendor_gstin'] : '';

        if (!empty($payload['po_details']) && is_array($payload['po_details'])) {
            $row['po_details'] = $payload['po_details'];
        }

        if (!empty($payload['po_items']) && is_array($payload['po_items'])) {
            $row['po_items'] = $payload['po_items'];
        }

        $row['prn_payload'] = $payload;

        return $row;
    }

    private function extractItemsFromPayload($payload)
    {
        $items = isset($payload['items']) && is_array($payload['items']) ? $payload['items'] : array();
        $clean = array();

        foreach ($items as $i => $item) {
            $returnQty = $this->numberValue(isset($item['return_qty']) ? $item['return_qty'] : 0);
            $replacementQty = $this->numberValue(isset($item['replacement_qty']) ? $item['replacement_qty'] : 0);
            $rejectedQty = $this->numberValue(isset($item['rejected_qty']) ? $item['rejected_qty'] : 0);
            $damagedQty = $this->numberValue(isset($item['damaged_qty']) ? $item['damaged_qty'] : 0);

            if ($returnQty <= 0 && $replacementQty <= 0) {
                if ($rejectedQty > 0) {
                    $returnQty = $rejectedQty;
                    $replacementQty = $rejectedQty;
                } elseif ($damagedQty > 0) {
                    $returnQty = $damagedQty;
                    $replacementQty = $damagedQty;
                }
            }

            $qty = max($returnQty, $replacementQty);

            if ($qty <= 0) {
                continue;
            }

            // Inventory prefill sends estimated_unit_price / estimated_total; accept those too
            // so vendor-return valuation (refund / credit note default) is not zero.
            $unitPrice = $this->numberValue(
                isset($item['unit_price']) ? $item['unit_price']
                : (isset($item['unit_value']) ? $item['unit_value']
                : (isset($item['estimated_unit_price']) ? $item['estimated_unit_price'] : 0))
            );
            $lineTotal = $this->numberValue(
                isset($item['line_total']) ? $item['line_total']
                : (isset($item['line_value']) ? $item['line_value']
                : (isset($item['estimated_total']) ? $item['estimated_total'] : 0))
            );

            if ($lineTotal <= 0 && $unitPrice > 0) {
                $lineTotal = $qty * $unitPrice;
            }

            $clean[] = array(
                'line_no' => isset($item['line_no']) ? (int) $item['line_no'] : $i + 1,
                'item_id' => isset($item['item_id']) ? (int) $item['item_id'] : null,
                'po_item_id' => isset($item['po_item_id']) ? (int) $item['po_item_id'] : null,
                'erp_request_item_id' => isset($item['erp_request_item_id']) ? (int) $item['erp_request_item_id'] : null,
                'item_code' => isset($item['item_code']) ? $item['item_code'] : '',
                'item_name' => isset($item['item_name']) ? $item['item_name'] : 'Item',
                'item_description' => isset($item['item_description']) ? $item['item_description'] : '',
                'uom' => isset($item['uom']) ? $item['uom'] : 'Nos',
                'received_qty' => $this->numberValue(isset($item['received_qty']) ? $item['received_qty'] : 0),
                'return_qty' => $returnQty > 0 ? $returnQty : $qty,
                'replacement_qty' => $replacementQty,
                'unit_price' => $unitPrice,
                'line_total' => $lineTotal,
                'return_reason' => isset($item['return_reason']) ? $item['return_reason'] : (isset($item['reason']) ? $item['reason'] : '')
            );
        }

        return $clean;
    }

    private function findInventoryPrnErpRequest($erpRequestId, $brandId = null)
    {
        $erpRequestId = (int) $erpRequestId;

        if ($erpRequestId <= 0) {
            return array();
        }

        try {
            $builder = $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->where('source_module', 'inventory')
                ->where('target_module', 'procurement');

            if ($brandId !== null && (int) $brandId > 0) {
                $builder->where('brand_id', (int) $brandId);
            }

            $row = $builder->get(1)->getRowArray();

            if ($row) {
                return $row;
            }
        } catch (\Throwable $e) {
        }

        try {
            $row = $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->get(1)
                ->getRowArray();

            if (!$row) {
                return array();
            }

            if (strtolower((string) ($row['source_module'] ?? '')) !== 'inventory') {
                return array();
            }

            if (strtolower((string) ($row['target_module'] ?? '')) !== 'procurement') {
                return array();
            }

            return $row;
        } catch (\Throwable $e) {
            return array();
        }
    }

    public function incomingReturnRequests($brandId)
    {
        $brandId = (int) $brandId;
        $rows = array();

        if ($brandId <= 0) {
            return $rows;
        }

        $returnTypes = array(
            'purchase_return_request',
            'purchase_return',
            'purchase_return_note',
            'inventory_purchase_return_note',
            'inventory_prn_to_procurement',
            'purchase_return_note_to_procurement',
            'supplier_replacement_prn',
            'inventory_replacement_prn'
        );

        $returnKeys = array(
            'inventory.purchase_return_request.procurement_requested',
            'inventory.purchase_return.procurement_requested',
            'inventory.purchase_return_note.procurement_requested',
            'inventory.prn.procurement_requested'
        );

        $returnReferenceTypes = array(
            'purchase_return_request',
            'purchase_return',
            'purchase_return_note'
        );

        try {
            $builder = $this->erpDb->table('erp_module_integration_requests mir')
                ->select('er.*, mir.id AS integration_request_id, mir.request_key, mir.reference_type, mir.request_status AS integration_status, mir.payload_json AS integration_payload_json, mir.response_json AS integration_response_json, mir.created_at AS integration_created_at')
                ->join('erp_requests er', 'er.id = mir.request_id', 'inner')
                ->where('mir.source_module', 'inventory')
                ->where('mir.target_module', 'procurement')
                ->where('er.source_module', 'inventory')
                ->where('er.target_module', 'procurement')
                ->whereIn('mir.request_status', array('pending', 'processing', 'submitted'));

            $builder->groupStart()
                ->whereIn('er.request_type', $returnTypes)
                ->orWhereIn('mir.request_key', $returnKeys)
                ->orWhereIn('mir.reference_type', $returnReferenceTypes)
                ->groupEnd();

            if (in_array('brand_id', $this->tableColumns('erp_module_integration_requests', true), true)) {
                $builder->groupStart()
                    ->where('er.brand_id', $brandId)
                    ->orWhere('mir.brand_id', $brandId)
                    ->groupEnd();
            } else {
                $builder->where('er.brand_id', $brandId);
            }

            if (in_array('status', $this->tableColumns('erp_requests', true), true)) {
                $builder->where('er.status', 'active');
            }

            $requests = $builder->orderBy('mir.id', 'DESC')->get()->getResultArray();

            foreach ($requests as $row) {
                $requestId = (int) (isset($row['id']) ? $row['id'] : 0);
                $payload = $this->decodeJson(isset($row['request_payload_json']) ? $row['request_payload_json'] : '');
                $items = $this->extractItemsFromPayload($payload);

                if (empty($items)) {
                    $items = $this->extractReturnItemsFromErpRequestItems($requestId);
                }

                $localReturn = $this->db->table('proc_pm_purchase_returns')
                    ->where('erp_request_id', $requestId)
                    ->where('status !=', 'deleted')
                    ->get(1)
                    ->getRowArray();

                if (!$this->incomingReturnPendingInErp($row)) {
                    continue;
                }

                $returnType = isset($payload['return_type'])
                    ? $this->normalizeReturnType($payload['return_type'])
                    : (isset($payload['return_mode']) ? $this->normalizeReturnType($payload['return_mode']) : 'return_credit');

                if (strpos((string) (isset($row['request_type']) ? $row['request_type'] : ''), 'replacement') !== false) {
                    $returnType = 'replacement';
                }

                $row['items'] = $items;
                $row['already_reviewed'] = !empty($localReturn);
                $row['local_return_id'] = !empty($localReturn) ? (int) $localReturn['id'] : 0;
                $row['local_return_status'] = !empty($localReturn['return_status']) ? strtolower((string) $localReturn['return_status']) : '';
                $row['return_type'] = $returnType;
                $row['prn_no'] = !empty($payload['prn_no']) ? $payload['prn_no'] : (isset($row['request_no']) ? $row['request_no'] : 'PRN');
                $resolvedPoNo = $this->resolvePrnPoNo($payload, $row);
                $row['po_no'] = $resolvedPoNo !== ''
                    ? $resolvedPoNo
                    : (isset($payload['po_no']) ? $payload['po_no'] : (isset($row['source_reference_no']) ? $row['source_reference_no'] : ''));
                $row['vendor_id'] = isset($payload['vendor_id']) ? (int) $payload['vendor_id'] : 0;
                $row['vendor_name'] = isset($payload['vendor_name']) ? $payload['vendor_name'] : '';
                $row['vendor_email'] = isset($payload['vendor_email']) ? $payload['vendor_email'] : '';
                $row['return_reason'] = isset($payload['reason']) ? $payload['reason'] : (isset($payload['return_reason']) ? $payload['return_reason'] : '');
                $row['invoice_id'] = isset($payload['invoice_id']) ? (int) $payload['invoice_id'] : 0;
                $row['invoice_no'] = isset($payload['invoice_no']) ? (string) $payload['invoice_no'] : '';
                $row['invoice_date'] = isset($payload['invoice_date'])
                    ? (string) $payload['invoice_date']
                    : (isset($payload['return_details']['invoice_date']) ? (string) $payload['return_details']['invoice_date'] : '');
                $row['grn_no'] = $this->resolveGrnNo($payload, array('brand_id' => $brandId), $row);
                $row['source_reference_no'] = isset($row['source_reference_no'])
                    ? (string) $row['source_reference_no']
                    : (isset($payload['source_reference_no']) ? (string) $payload['source_reference_no'] : '');
                $row['parent_request_no'] = isset($payload['parent_request_no'])
                    ? (string) $payload['parent_request_no']
                    : (isset($payload['tracking_request_no']) ? (string) $payload['tracking_request_no'] : '');
                $row['expected_resolution'] = isset($payload['expected_resolution'])
                    ? (string) $payload['expected_resolution']
                    : (isset($payload['return_details']['expected_resolution']) ? (string) $payload['return_details']['expected_resolution'] : '');

                $row = $this->applyPoContextToIncomingPrnRow($row, $payload, $brandId);
                $payload = isset($row['prn_payload']) && is_array($row['prn_payload']) ? $row['prn_payload'] : $payload;

                $rows[] = $row;
            }
        } catch (\Throwable $e) {
            return array();
        }

        return $rows;
    }

    private function extractReturnItemsFromErpRequestItems($erpRequestId)
    {
        $erpRequestId = (int) $erpRequestId;
        $items = array();

        if ($erpRequestId <= 0) {
            return $items;
        }

        try {
            if (!in_array('request_id', $this->tableColumns('erp_request_items', true), true)) {
                return $items;
            }

            $builder = $this->erpDb->table('erp_request_items')
                ->where('request_id', $erpRequestId);

            if (in_array('status', $this->tableColumns('erp_request_items', true), true)) {
                $builder->where('status !=', 'deleted');
            }

            $rows = $builder->orderBy('line_no', 'ASC')->get()->getResultArray();

            foreach ($rows as $row) {
                $qty = $this->numberValue(isset($row['approved_qty']) ? $row['approved_qty'] : (isset($row['requested_qty']) ? $row['requested_qty'] : (isset($row['required_qty']) ? $row['required_qty'] : 0)));
                $unitPrice = $this->numberValue(isset($row['estimated_unit_price']) ? $row['estimated_unit_price'] : 0);
                $lineTotal = $this->numberValue(isset($row['estimated_total']) ? $row['estimated_total'] : 0);

                if ($lineTotal <= 0 && $qty > 0 && $unitPrice > 0) {
                    $lineTotal = $qty * $unitPrice;
                }

                $items[] = array(
                    'line_no' => isset($row['line_no']) ? (int) $row['line_no'] : count($items) + 1,
                    'item_id' => isset($row['item_reference_id']) ? (int) $row['item_reference_id'] : null,
                    'erp_request_item_id' => isset($row['id']) ? (int) $row['id'] : null,
                    'item_code' => isset($row['item_code']) ? $row['item_code'] : '',
                    'item_name' => isset($row['item_name']) ? $row['item_name'] : 'Item',
                    'item_description' => isset($row['item_description']) ? $row['item_description'] : '',
                    'uom' => isset($row['unit_name']) ? $row['unit_name'] : 'Nos',
                    'received_qty' => $qty,
                    'return_qty' => $qty,
                    'replacement_qty' => $qty,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'return_reason' => isset($row['item_status']) ? $row['item_status'] : ''
                );
            }
        } catch (\Throwable $e) {
            return array();
        }

        return $items;
    }

    /**
     * Brand module caps used to adapt PRN workflow (Proc-only / Inv / Fin / Full).
     */
    public function moduleCapsForUser($user)
    {
        try {
            return (new ProcurementDashboardModel())->moduleCaps($user);
        } catch (\Throwable $e) {
            return array('has_inventory' => false, 'has_finance' => false);
        }
    }

    /**
     * Controlled return_status transitions. Additive — keeps legacy statuses valid.
     */
    protected function assertAllowedPrnTransition($fromStatus, $toStatus)
    {
        $from = strtolower(trim((string) $fromStatus));
        $to = strtolower(trim((string) $toStatus));
        if ($from === '' || $from === $to) {
            return true;
        }

        $map = array(
            'under_procurement_review' => array('approved', 'rejected', 'cancelled', 'sent_to_vendor', 'returned_for_correction'),
            'returned_for_correction' => array('under_procurement_review', 'cancelled'),
            'approved' => array('sent_to_vendor', 'cancelled', 'rejected', 'returned_for_correction'),
            'rejected' => array(),
            'sent_to_vendor' => array('vendor_accepted', 'vendor_partially_accepted', 'vendor_rejected', 'vendor_info_requested', 'cancelled'),
            'vendor_info_requested' => array('sent_to_vendor', 'vendor_accepted', 'vendor_partially_accepted', 'vendor_rejected', 'cancelled'),
            'vendor_accepted' => array(
                'ready_for_dispatch',
                'sent_back_to_inventory',
                'material_dispatched',
                'finance_settlement_pending',
                'replacement_pending',
                'awaiting_replacement',
                'vendor_received',
                'closed',
            ),
            'vendor_partially_accepted' => array(
                'ready_for_dispatch',
                'sent_back_to_inventory',
                'material_dispatched',
                'finance_settlement_pending',
                'awaiting_credit_note_verify',
                'closed',
            ),
            'vendor_rejected' => array('under_procurement_review', 'cancelled', 'closed'),
            'ready_for_dispatch' => array('material_dispatched', 'sent_back_to_inventory', 'vendor_received'),
            'material_dispatched' => array('vendor_received', 'awaiting_credit_note_verify', 'awaiting_replacement', 'closed'),
            'sent_back_to_inventory' => array('vendor_received', 'material_dispatched', 'ready_for_dispatch', 'closed'),
            'vendor_received' => array('awaiting_credit_note_verify', 'credit_note_verified', 'finance_settlement_pending', 'awaiting_replacement', 'closed'),
            'awaiting_credit_note_verify' => array('credit_note_verified', 'finance_settlement_pending', 'closed'),
            'credit_note_verified' => array('finance_settlement_pending', 'sent_to_finance', 'refund_completed', 'credit_adjusted', 'closed'),
            'finance_settlement_pending' => array('sent_to_finance', 'refund_completed', 'credit_adjusted', 'closed', 'vendor_received', 'ready_for_dispatch'),
            'sent_to_finance' => array('refund_completed', 'credit_adjusted', 'closed'),
            'refund_completed' => array('closed'),
            'credit_adjusted' => array('closed'),
            'awaiting_replacement' => array('replacement_dispatched', 'replacement_pending', 'material_dispatched', 'closed'),
            'replacement_pending' => array('replacement_dispatched', 'replacement_received', 'replacement_grn_created', 'closed'),
            'replacement_dispatched' => array('replacement_received', 'replacement_grn_created', 'closed'),
            'replacement_received' => array('replacement_grn_created', 'closed'),
            'replacement_grn_created' => array('closed', 'awaiting_credit_note_verify', 'finance_settlement_pending'),
            'closed' => array(),
            'cancelled' => array(),
        );

        if (!isset($map[$from])) {
            // Unknown/legacy: allow forward change so older rows stay operable.
            return true;
        }

        return in_array($to, $map[$from], true);
    }

    protected function prnNeedsFinance(array $return)
    {
        $returnType = strtolower(trim((string) ($return['return_type'] ?? 'return_credit')));
        $resolution = strtolower(trim((string) ($return['expected_resolution'] ?? '')));
        $isReplacement = $returnType === 'replacement' || in_array($resolution, array('replacement', 'repair'), true);
        if ($isReplacement) {
            return false;
        }

        return in_array($resolution, array('refund', 'credit_note', 'return_credit'), true)
            || $returnType === 'return_credit';
    }

    protected function prnIsReplacement(array $return)
    {
        $returnType = strtolower(trim((string) ($return['return_type'] ?? 'return_credit')));
        $resolution = strtolower(trim((string) ($return['expected_resolution'] ?? '')));
        return $returnType === 'replacement' || in_array($resolution, array('replacement', 'repair'), true);
    }

    /**
     * Procurement Admin approves a local return (no separate Purchase Manager layer).
     * Idempotent when already approved. Generates/locks PRN number on first approve.
     */
    public function approvePrn($user, $returnId, array $options = array())
    {
        try {
            $brandId = $this->brandId($user);
            $userId = $this->userId($user);
            $returnId = (int) $returnId;
            $return = $this->returnById($returnId, $brandId);

            if (!$return) {
                return array('success' => false, 'message' => 'Purchase return not found.');
            }

            $status = strtolower(trim((string) ($return['return_status'] ?? '')));
            if (in_array($status, array('approved', 'sent_to_vendor', 'vendor_accepted', 'vendor_rejected', 'ready_for_dispatch', 'material_dispatched', 'sent_back_to_inventory', 'finance_settlement_pending', 'replacement_pending', 'replacement_received', 'vendor_received', 'closed'), true)) {
                return array(
                    'success' => true,
                    'message' => 'Purchase return already approved.',
                    'data' => array(
                        'return_id' => $returnId,
                        'return_no' => (string) ($return['return_no'] ?? ''),
                        'return_status' => $status,
                        'already_approved' => 1,
                    ),
                );
            }

            if (in_array($status, array('rejected', 'cancelled', 'deleted'), true)) {
                return array('success' => false, 'message' => 'A rejected or cancelled return cannot be approved.');
            }

            if ($status !== 'under_procurement_review' && !$this->assertAllowedPrnTransition($status, 'approved')) {
                return array('success' => false, 'message' => 'Invalid status transition to Approved.');
            }

            $items = $this->returnItems($returnId);
            if (empty($items)) {
                return array('success' => false, 'message' => 'Cannot approve a return with no line items.');
            }

            $reason = trim((string) ($return['return_reason'] ?? ''));
            if ($reason === '') {
                return array('success' => false, 'message' => 'Return reason is mandatory before approval.');
            }

            $returnNo = trim((string) ($return['return_no'] ?? ''));
            if ($returnNo === '') {
                $returnNo = $this->nextLocalPrnNo($brandId);
            }

            $now = $this->nowValue();
            $remarks = trim((string) ($options['remarks'] ?? ($options['note'] ?? '')));

            $payload = $this->decodeJson($return['inventory_payload_json'] ?? '');
            if (!is_array($payload)) {
                $payload = array();
            }
            $payload['procurement_approved_at'] = $now;
            $payload['procurement_approved_by'] = $userId;
            if ($remarks !== '') {
                $payload['procurement_approval_remarks'] = $remarks;
            }
            $payload['prn_no'] = $returnNo;

            // Auto-attach PO + linked vendor invoice for the returned items.
            $enriched = $this->enrichReturnDocuments($brandId, $return, $items, $payload);
            $return = array_merge($return, $enriched['fields']);
            $payload = $enriched['payload'];

            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->where('brand_id', $brandId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', array_merge($enriched['fields'], array(
                    'return_no' => $returnNo,
                    'return_status' => 'approved',
                    'prn_status' => 'approved',
                    'inventory_payload_json' => $this->encodeJson($payload),
                    'updated_at' => $now,
                ))));

            $erpRequestId = (int) ($return['erp_request_id'] ?? 0);
            if ($erpRequestId > 0) {
                $this->updateOriginalErpRequest($erpRequestId, array(
                    'procurement_status' => 'approved',
                    'prn_status' => 'approved',
                    'procurement_return_id' => $returnId,
                    'return_no' => $returnNo,
                    'approved_at' => $now,
                    'approved_by_user_id' => $userId,
                    'po_id' => (int) ($enriched['fields']['po_id'] ?? ($return['po_id'] ?? 0)),
                    'po_no' => (string) ($enriched['fields']['po_no'] ?? ($return['po_no'] ?? '')),
                    'invoice_id' => (int) ($enriched['fields']['invoice_id'] ?? ($return['invoice_id'] ?? 0)),
                ));
            }

            try {
                $settings = new ProcurementSettingsModel();
                $settings->notify(
                    $brandId,
                    'prn_approved',
                    'Purchase return approved',
                    'PRN ' . $returnNo . ' generated with PO / invoice / vendor tagged. Ready to send to vendor.',
                    array(
                        'link_page' => 'prn-queue',
                        'reference_type' => 'purchase_return',
                        'reference_id' => $returnId,
                        'user_id' => $userId,
                    )
                );
            } catch (\Throwable $e) {
            }

            try {
                (new ProcurementReturnDocumentModel())->syncReturnCaseDocuments($user, $returnId, 'approve');
            } catch (\Throwable $e) {
            }

            return array(
                'success' => true,
                'message' => 'Accepted. PRN ' . $returnNo . ' generated with PO, invoice, and vendor details. Manage it in the PRN queue.',
                'data' => array(
                    'return_id' => $returnId,
                    'return_no' => $returnNo,
                    'return_status' => 'approved',
                    'po_id' => (int) ($enriched['fields']['po_id'] ?? ($return['po_id'] ?? 0)),
                    'po_no' => (string) ($enriched['fields']['po_no'] ?? ($return['po_no'] ?? '')),
                    'invoice_id' => (int) ($enriched['fields']['invoice_id'] ?? ($return['invoice_id'] ?? 0)),
                    'vendor_id' => (int) ($enriched['fields']['vendor_id'] ?? ($return['vendor_id'] ?? 0)),
                    'vendor_name' => (string) ($enriched['fields']['vendor_name'] ?? ($return['vendor_name'] ?? '')),
                ),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * Link PO and vendor invoice onto a return from its items / existing refs.
     */
    protected function enrichReturnDocuments($brandId, array $return, array $items, array $payload)
    {
        $brandId = (int) $brandId;
        $fields = array();
        if (!is_array($payload)) {
            $payload = array();
        }

        $poId = (int) ($return['po_id'] ?? ($payload['po_id'] ?? 0));
        $poNo = trim((string) ($return['po_no'] ?? ''));
        if ($poNo === '' || $this->looksLikeInboundNo($poNo)) {
            $poNo = $this->resolvePrnPoNo($payload, array(
                'source_reference_no' => $return['erp_request_no'] ?? ($payload['source_reference_no'] ?? ''),
                'target_reference_no' => $payload['target_reference_no'] ?? '',
            ));
        }
        if ($poNo === '' && !empty($payload['po_no'])) {
            $poNo = trim((string) $payload['po_no']);
        }

        $invoiceId = (int) ($return['invoice_id'] ?? ($payload['invoice_id'] ?? 0));
        $vendorId = (int) ($return['vendor_id'] ?? ($payload['vendor_id'] ?? 0));
        $vendorName = trim((string) ($return['vendor_name'] ?? ($payload['vendor_name'] ?? '')));
        $vendorEmail = trim((string) ($return['vendor_email'] ?? ($payload['vendor_email'] ?? '')));

        // Primary path for Inventory-raised returns: resolve PO by the PO number in the request.
        if ($poId <= 0 && $poNo !== '' && !$this->looksLikeInboundNo($poNo)) {
            try {
                $poByNo = $this->db->table('proc_pm_purchase_orders')
                    ->where('brand_id', $brandId)
                    ->where('po_no', $poNo)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (empty($poByNo)) {
                    $poByNo = $this->db->table('proc_pm_purchase_orders')
                        ->where('brand_id', $brandId)
                        ->like('po_no', $poNo, 'both')
                        ->orderBy('id', 'DESC')
                        ->get(1)
                        ->getRowArray();
                }
                if (!empty($poByNo['id'])) {
                    $poId = (int) $poByNo['id'];
                    $poNo = trim((string) ($poByNo['po_no'] ?? $poNo));
                    if ($vendorId <= 0) {
                        $vendorId = (int) ($poByNo['vendor_id'] ?? 0);
                    }
                    if ($vendorName === '' && !empty($poByNo['vendor_name'])) {
                        $vendorName = trim((string) $poByNo['vendor_name']);
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        if ($poId <= 0) {
            foreach ($items as $it) {
                $linePoItemId = (int) ($it['po_item_id'] ?? 0);
                if ($linePoItemId <= 0) {
                    continue;
                }
                try {
                    $poi = $this->db->table('proc_pm_purchase_order_items poi')
                        ->select('poi.po_id, po.po_no, po.vendor_id, po.vendor_name')
                        ->join('proc_pm_purchase_orders po', 'po.id = poi.po_id', 'left')
                        ->where('poi.id', $linePoItemId)
                        ->where('po.brand_id', $brandId)
                        ->get(1)
                        ->getRowArray();
                    if (!empty($poi['po_id'])) {
                        $poId = (int) $poi['po_id'];
                        if ($poNo === '' || $this->looksLikeInboundNo($poNo)) {
                            $poNo = trim((string) ($poi['po_no'] ?? ''));
                        }
                        if ($vendorId <= 0) {
                            $vendorId = (int) ($poi['vendor_id'] ?? 0);
                        }
                        if ($vendorName === '' && !empty($poi['vendor_name'])) {
                            $vendorName = trim((string) $poi['vendor_name']);
                        }
                        break;
                    }
                } catch (\Throwable $e) {
                }
            }
        }

        if ($poId > 0) {
            try {
                $po = $this->db->table('proc_pm_purchase_orders')
                    ->where('id', $poId)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                if (!empty($po)) {
                    $fields['po_id'] = $poId;
                    $fields['po_no'] = trim((string) ($po['po_no'] ?? $poNo));
                    $fields['vendor_id'] = (int) ($po['vendor_id'] ?? $vendorId);
                    $vendorId = $fields['vendor_id'];
                    if ($vendorName === '' && !empty($po['vendor_name'])) {
                        $vendorName = trim((string) $po['vendor_name']);
                    }
                    if ($vendorName !== '') {
                        $fields['vendor_name'] = $vendorName;
                    }
                    $payload['po_id'] = $fields['po_id'];
                    $payload['po_no'] = $fields['po_no'];
                    $payload['vendor_id'] = $fields['vendor_id'];
                    if ($vendorName !== '') {
                        $payload['vendor_name'] = $vendorName;
                    }
                }
            } catch (\Throwable $e) {
            }
        } elseif ($poNo !== '' && !$this->looksLikeInboundNo($poNo)) {
            $fields['po_no'] = $poNo;
            $payload['po_no'] = $poNo;
        }

        if ($vendorId > 0 && ($vendorEmail === '' || $vendorName === '')) {
            try {
                $vendor = $this->db->table('proc_vendors')
                    ->where('id', $vendorId)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                if (!empty($vendor)) {
                    if ($vendorName === '') {
                        $vendorName = trim((string) ($vendor['vendor_name'] ?? ''));
                    }
                    if ($vendorEmail === '') {
                        $vendorEmail = trim((string) ($vendor['email'] ?? ($vendor['primary_contact_email'] ?? '')));
                    }
                }
            } catch (\Throwable $e) {
            }
        }
        if ($vendorId > 0) {
            $fields['vendor_id'] = $vendorId;
            $payload['vendor_id'] = $vendorId;
        }
        if ($vendorName !== '') {
            $fields['vendor_name'] = $vendorName;
            $payload['vendor_name'] = $vendorName;
        }
        if ($vendorEmail !== '') {
            $fields['vendor_email'] = $vendorEmail;
            $payload['vendor_email'] = $vendorEmail;
        }

        if ($invoiceId <= 0 && $poId > 0) {
            try {
                $inv = $this->db->table('proc_pm_vendor_invoices')
                    ->select('id, invoice_no, invoice_date')
                    ->where('po_id', $poId)
                    ->where('brand_id', $brandId)
                    ->where('status !=', 'deleted')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                if (!empty($inv['id'])) {
                    $invoiceId = (int) $inv['id'];
                    $fields['invoice_id'] = $invoiceId;
                    $payload['invoice_id'] = $invoiceId;
                    $payload['invoice_no'] = (string) ($inv['invoice_no'] ?? '');
                    if (!empty($inv['invoice_date'])) {
                        $payload['invoice_date'] = (string) $inv['invoice_date'];
                    }
                }
            } catch (\Throwable $e) {
            }
        } elseif ($invoiceId > 0) {
            $fields['invoice_id'] = $invoiceId;
            $payload['invoice_id'] = $invoiceId;
            try {
                $inv = $this->db->table('proc_pm_vendor_invoices')
                    ->select('invoice_no, invoice_date')
                    ->where('id', $invoiceId)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                if (!empty($inv['invoice_no'])) {
                    $payload['invoice_no'] = (string) $inv['invoice_no'];
                }
                if (!empty($inv['invoice_date'])) {
                    $payload['invoice_date'] = (string) $inv['invoice_date'];
                }
            } catch (\Throwable $e) {
            }
        }

        $payload = $this->applyGrnContextToPayload($payload, array_merge($return, array('brand_id' => $brandId, 'po_id' => $poId)), array(
            'brand_id' => $brandId,
            'source_reference_no' => $return['erp_request_no'] ?? ($payload['source_reference_no'] ?? ''),
            'source_reference_type' => $payload['source_reference_type'] ?? '',
            'source_reference_id' => $payload['source_reference_id'] ?? 0,
        ));

        $inboundId = (int) (
            $return['inbound_delivery_id']
            ?? $payload['inbound_delivery_id']
            ?? ($payload['return_details']['inbound_delivery_id'] ?? 0)
        );
        if ($inboundId > 0) {
            $fields['inbound_delivery_id'] = $inboundId;
            $payload['inbound_delivery_id'] = $inboundId;
        }

        return array('fields' => $fields, 'payload' => $payload);
    }

    /**
     * Reject a local return already in Procurement queue (mandatory remarks).
     */
    public function rejectLocalPrn($user, $returnId, $note = '')
    {
        try {
            $brandId = $this->brandId($user);
            $userId = $this->userId($user);
            $returnId = (int) $returnId;
            $note = trim((string) $note);

            if ($note === '') {
                return array('success' => false, 'message' => 'Rejection remarks are mandatory.');
            }

            $return = $this->returnById($returnId, $brandId);
            if (!$return) {
                return array('success' => false, 'message' => 'Purchase return not found.');
            }

            $status = strtolower(trim((string) ($return['return_status'] ?? '')));
            if (in_array($status, array('rejected', 'cancelled', 'closed', 'deleted'), true)) {
                return array('success' => true, 'message' => 'Purchase return already closed or rejected.', 'data' => array('return_id' => $returnId));
            }

            if (!in_array($status, array('under_procurement_review', 'approved'), true)) {
                return array('success' => false, 'message' => 'Only returns pending Procurement review (or newly approved, before vendor send) can be rejected.');
            }

            if (!$this->assertAllowedPrnTransition($status, 'rejected')) {
                return array('success' => false, 'message' => 'Invalid status transition to Rejected.');
            }

            $now = $this->nowValue();
            $payload = $this->decodeJson($return['inventory_payload_json'] ?? '');
            if (!is_array($payload)) {
                $payload = array();
            }
            $payload['procurement_rejected_at'] = $now;
            $payload['procurement_rejected_by'] = $userId;
            $payload['procurement_rejection_note'] = $note;

            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->where('brand_id', $brandId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                    'return_status' => 'rejected',
                    'prn_status' => 'rejected',
                    'closure_note' => $note,
                    'closed_by_user_id' => $userId,
                    'closed_at' => $now,
                    'inventory_payload_json' => $this->encodeJson($payload),
                    'updated_at' => $now,
                )));

            $erpRequestId = (int) ($return['erp_request_id'] ?? 0);
            if ($erpRequestId > 0) {
                $this->updateOriginalErpRequest($erpRequestId, array(
                    'procurement_status' => 'rejected_by_procurement',
                    'rejection_note' => $note,
                    'rejected_by_user_id' => $userId,
                    'rejected_at' => $now,
                ), true);
            }

            try {
                $settings = new ProcurementSettingsModel();
                $settings->notify(
                    $brandId,
                    'prn_rejected',
                    'Purchase return rejected',
                    'Return ' . (string) ($return['return_no'] ?? $returnId) . ' was rejected: ' . $note,
                    array(
                        'link_page' => 'return-requests',
                        'reference_type' => 'purchase_return',
                        'reference_id' => $returnId,
                        'user_id' => $userId,
                    )
                );
            } catch (\Throwable $e) {
            }

            return array('success' => true, 'message' => 'Purchase return rejected.', 'data' => array('return_id' => $returnId));
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * Create a local purchase return from an accepted PO (Proc-only / no Inventory intake).
     */
    public function createLocalReturnFromPo($user, array $input)
    {
        try {
            $brandId = $this->brandId($user);
            $userId = $this->userId($user);
            $poId = (int) ($input['po_id'] ?? 0);
            $returnReason = trim((string) ($input['return_reason'] ?? ($input['reason'] ?? '')));
            $resolution = strtolower(trim((string) ($input['expected_resolution'] ?? 'credit_note')));
            $allowedResolutions = array('replacement', 'repair', 'credit_note', 'refund');
            if (!in_array($resolution, $allowedResolutions, true)) {
                return array('success' => false, 'message' => 'Select a valid resolution: replacement, repair, credit note, or refund.');
            }
            // Keep the broad return_type coherent with the selected settlement path.
            // Repair follows the replacement/logistics workflow; credit/refund go to Finance.
            $returnType = in_array($resolution, array('replacement', 'repair'), true)
                ? 'replacement'
                : 'return_credit';
            $itemsIn = isset($input['items']) && is_array($input['items']) ? $input['items'] : array();

            if ($poId <= 0) {
                return array('success' => false, 'message' => 'Purchase order is required.');
            }
            if ($returnReason === '') {
                return array('success' => false, 'message' => 'Return reason is mandatory.');
            }
            if ($returnType === '') {
                return array('success' => false, 'message' => 'Return type is mandatory.');
            }

            $po = $this->db->table('proc_pm_purchase_orders')
                ->where('id', $poId)
                ->where('brand_id', $brandId)
                ->get(1)
                ->getRowArray();
            if (empty($po)) {
                return array('success' => false, 'message' => 'Purchase order not found for this brand.');
            }

            $vendorId = (int) ($po['vendor_id'] ?? 0);
            $inputVendorId = (int) ($input['vendor_id'] ?? 0);
            if ($inputVendorId > 0 && $vendorId > 0 && $inputVendorId !== $vendorId) {
                return array('success' => false, 'message' => 'Selected vendor does not match the purchase order vendor.');
            }

            $vendorName = trim((string) ($po['vendor_name'] ?? ''));
            $vendorEmail = '';
            if ($vendorId > 0) {
                try {
                    $vendor = $this->db->table('proc_vendors')->where('id', $vendorId)->where('brand_id', $brandId)->get(1)->getRowArray();
                    if (!empty($vendor)) {
                        if ($vendorName === '') {
                            $vendorName = trim((string) ($vendor['vendor_name'] ?? ''));
                        }
                        $vendorEmail = trim((string) ($vendor['email'] ?? ($vendor['primary_contact_email'] ?? '')));
                    }
                } catch (\Throwable $e) {
                }
            }

            $poItems = $this->db->table('proc_pm_purchase_order_items')
                ->where('po_id', $poId)
                ->orderBy('line_no', 'ASC')
                ->get()
                ->getResultArray();
            $poItemMap = array();
            foreach ($poItems as $pi) {
                $poItemMap[(int) ($pi['id'] ?? 0)] = $pi;
            }

            $cleanItems = array();
            $returnValue = 0.0;
            $lineNo = 0;
            foreach ($itemsIn as $raw) {
                if (!is_array($raw)) {
                    continue;
                }
                $poItemId = (int) ($raw['po_item_id'] ?? 0);
                $returnQty = $this->numberValue($raw['return_qty'] ?? ($raw['qty'] ?? 0));
                if ($returnQty <= 0) {
                    continue;
                }

                $poItem = $poItemId > 0 && isset($poItemMap[$poItemId]) ? $poItemMap[$poItemId] : null;
                $orderedQty = $poItem ? $this->numberValue($poItem['ordered_qty'] ?? ($poItem['qty'] ?? 0)) : $this->numberValue($raw['received_qty'] ?? $raw['ordered_qty'] ?? 0);
                if ($orderedQty > 0 && $returnQty > $orderedQty) {
                    return array('success' => false, 'message' => 'Return quantity cannot exceed ordered/received quantity for an item.');
                }

                $unitPrice = $poItem
                    ? $this->numberValue($poItem['unit_price'] ?? 0)
                    : $this->numberValue($raw['unit_price'] ?? 0);
                $lineTotal = $returnQty * $unitPrice;
                $returnValue += $lineTotal;
                $lineNo++;

                $cleanItems[] = array(
                    'po_item_id' => $poItemId > 0 ? $poItemId : null,
                    'erp_request_item_id' => null,
                    'item_id' => $poItem ? (int) ($poItem['item_id'] ?? 0) : (int) ($raw['item_id'] ?? 0),
                    'line_no' => $lineNo,
                    'item_code' => $poItem ? (string) ($poItem['item_code'] ?? '') : (string) ($raw['item_code'] ?? ''),
                    'item_name' => $poItem ? (string) ($poItem['item_name'] ?? '') : (string) ($raw['item_name'] ?? 'Item'),
                    'item_description' => $poItem ? (string) ($poItem['item_description'] ?? '') : (string) ($raw['item_description'] ?? ''),
                    'uom' => $poItem ? (string) ($poItem['uom'] ?? 'Nos') : (string) ($raw['uom'] ?? 'Nos'),
                    'received_qty' => $orderedQty,
                    'return_qty' => $returnQty,
                    'replacement_qty' => $returnType === 'replacement' ? $returnQty : 0,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                    'action_type' => $returnType,
                    'return_reason' => $returnReason,
                );
            }

            if (empty($cleanItems)) {
                return array('success' => false, 'message' => 'Add at least one return item with quantity.');
            }

            $invoiceId = 0;
            try {
                $invoiceRow = $this->db->table('proc_pm_vendor_invoices')
                    ->select('id')
                    ->where('po_id', $poId)
                    ->where('brand_id', $brandId)
                    ->where('status !=', 'deleted')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                $invoiceId = isset($invoiceRow['id']) ? (int) $invoiceRow['id'] : 0;
            } catch (\Throwable $e) {
            }

            $returnNo = $this->nextLocalPrnNo($brandId);
            $now = $this->nowValue();
            $grnNo = trim((string) ($input['grn_no'] ?? ($input['source_reference_no'] ?? '')));
            if ($grnNo === '') {
                $grnNo = 'GRN-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
            }

            $linkedErpRequestId = 0;
            try {
                $poRow = $this->db->table('proc_pm_purchase_orders')
                    ->select('sourcing_request_id')
                    ->where('id', $poId)
                    ->where('brand_id', $brandId)
                    ->get(1)
                    ->getRowArray();
                $srId = (int) ($poRow['sourcing_request_id'] ?? 0);
                if ($srId > 0) {
                    $sr = $this->db->table('proc_pm_sourcing_requests')
                        ->select('erp_request_id')
                        ->where('id', $srId)
                        ->get(1)
                        ->getRowArray();
                    $linkedErpRequestId = (int) ($sr['erp_request_id'] ?? 0);
                }
            } catch (\Throwable $e) {
            }

            $payload = array(
                'source' => 'procurement_local',
                'po_id' => $poId,
                'po_no' => (string) ($po['po_no'] ?? ''),
                'vendor_id' => $vendorId,
                'vendor_name' => $vendorName,
                'vendor_email' => $vendorEmail,
                'invoice_id' => $invoiceId,
                'return_reason' => $returnReason,
                'return_type' => $returnType,
                'expected_resolution' => $resolution,
                'prn_no' => $returnNo,
                'grn_no' => $grnNo,
                'source_reference_type' => 'inbound_delivery',
                'source_reference_no' => $grnNo,
                'goods_received' => true,
                'return_details' => array(
                    'grn_no' => $grnNo,
                    'expected_resolution' => $resolution,
                    'return_reason' => $returnReason,
                    'po_no' => (string) ($po['po_no'] ?? ''),
                ),
            );

            $this->db->transStart();
            $this->db->table('proc_pm_purchase_returns')->insert($this->onlyColumns('proc_pm_purchase_returns', array(
                'brand_id' => $brandId,
                'branch_id' => isset($po['branch_id']) ? (int) $po['branch_id'] : null,
                'return_no' => $returnNo,
                'return_date' => date('Y-m-d'),
                'po_id' => $poId,
                'po_no' => (string) ($po['po_no'] ?? ''),
                'invoice_id' => $invoiceId > 0 ? $invoiceId : null,
                'vendor_id' => $vendorId > 0 ? $vendorId : null,
                'vendor_name' => $vendorName,
                'vendor_email' => $vendorEmail,
                'return_reason' => $returnReason,
                'return_type' => $returnType,
                'expected_resolution' => $resolution,
                'return_value' => $returnValue,
                'erp_request_id' => $linkedErpRequestId > 0 ? $linkedErpRequestId : null,
                'inventory_payload_json' => $this->encodeJson($payload),
                'return_status' => 'under_procurement_review',
                'prn_status' => 'procurement_review',
                'physical_return_status' => 'pending_dispatch',
                'financial_settlement_status' => $this->prnNeedsFinance(array(
                    'return_type' => $returnType,
                    'expected_resolution' => $resolution,
                )) ? 'awaiting_vendor' : 'not_required',
                'replacement_status' => $returnType === 'replacement' ? 'pending' : 'not_required',
                'vendor_send_status' => 'pending',
                'vendor_accept_status' => 'pending',
                'inventory_status' => 'received_by_procurement',
                'status' => 'active',
                'created_by_user_id' => $userId,
                'created_at' => $now,
                'updated_at' => $now,
            )));
            $returnId = (int) $this->db->insertID();

            foreach ($cleanItems as $item) {
                $item['return_id'] = $returnId;
                $item['created_at'] = $now;
                $this->db->table('proc_pm_purchase_return_items')->insert($this->onlyColumns('proc_pm_purchase_return_items', $item));
            }
            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                return array('success' => false, 'message' => 'Unable to create purchase return.');
            }

            try {
                $settings = new ProcurementSettingsModel();
                $settings->notify(
                    $brandId,
                    'prn_created',
                    'Purchase return created',
                    'Return ' . $returnNo . ' is pending Procurement review.',
                    array(
                        'link_page' => 'return-requests',
                        'reference_type' => 'purchase_return',
                        'reference_id' => $returnId,
                        'user_id' => $userId,
                    )
                );
            } catch (\Throwable $e) {
            }

            return array(
                'success' => true,
                'message' => 'Purchase return ' . $returnNo . ' created and pending Procurement approval.',
                'data' => array('return_id' => $returnId, 'return_no' => $returnNo),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    protected function nextLocalPrnNo($brandId)
    {
        $brandId = (int) $brandId;
        $seq = 1;
        try {
            $row = $this->db->query(
                "SELECT return_no FROM proc_pm_purchase_returns
                 WHERE brand_id = ?
                   AND return_no REGEXP '^PRN-[0-9]+$'
                 ORDER BY CAST(SUBSTRING(return_no, 5) AS UNSIGNED) DESC
                 LIMIT 1",
                array($brandId)
            )->getRowArray();
            if (!empty($row['return_no']) && preg_match('/^PRN-(\d+)$/i', (string) $row['return_no'], $m)) {
                $seq = ((int) $m[1]) + 1;
            }
        } catch (\Throwable $e) {
            $seq = (int) (time() % 100000);
        }

        return 'PRN-' . $seq;
    }

    /**
     * Unique key (brand_id, return_no) includes soft-deleted rows.
     * Free the number from deleted rows, or suffix if still active.
     */
    protected function ensureUniqueReturnNo($brandId, $returnNo)
    {
        $brandId = (int) $brandId;
        $returnNo = trim((string) $returnNo);
        if ($brandId <= 0 || $returnNo === '') {
            return $returnNo !== '' ? $returnNo : ('PRN-' . date('YmdHis'));
        }

        try {
            $conflicts = $this->db->table('proc_pm_purchase_returns')
                ->select('id, status, return_no')
                ->where('brand_id', $brandId)
                ->where('return_no', $returnNo)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return $returnNo;
        }

        if (empty($conflicts)) {
            return $returnNo;
        }

        $hasActive = false;
        foreach ($conflicts as $row) {
            if (strtolower((string) ($row['status'] ?? '')) !== 'deleted') {
                $hasActive = true;
                break;
            }
        }

        if (!$hasActive) {
            $now = $this->nowValue();
            foreach ($conflicts as $row) {
                $oldId = (int) ($row['id'] ?? 0);
                if ($oldId <= 0) {
                    continue;
                }
                $freed = $returnNo . '-DEL-' . $oldId;
                try {
                    $this->db->table('proc_pm_purchase_returns')
                        ->where('id', $oldId)
                        ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                            'return_no' => $freed,
                            'updated_at' => $now,
                        )));
                } catch (\Throwable $e) {
                }
            }
            return $returnNo;
        }

        // Active conflict — allocate a non-colliding local PRN number.
        return $this->nextLocalPrnNo($brandId);
    }

    public function resolvePrnNextAction(array $return, $user = null)
    {
        $caps = is_array($user) ? $this->moduleCapsForUser($user) : array('has_inventory' => true, 'has_finance' => true);
        $hasInventory = !empty($caps['has_inventory']);
        $hasFinance = !empty($caps['has_finance']);

        $status = strtolower(trim((string) ($return['return_status'] ?? '')));
        $prnStatus = strtolower(trim((string) ($return['prn_status'] ?? '')));
        $vendor = strtolower(trim((string) ($return['vendor_accept_status'] ?? 'pending')));
        $isReplacement = $this->prnIsReplacement($return);
        $needsFinance = $this->prnNeedsFinance($return) || !empty($return['credit_note_required']);
        $replacementInboundId = (int) ($return['inventory_replacement_erp_request_id'] ?? 0);
        $replacementStatus = strtolower(trim((string) ($return['replacement_status'] ?? 'not_required')));
        $financeSent = in_array(strtolower(trim((string) ($return['finance_send_status'] ?? ''))), array('sent', 'recorded_local', 'recorded_external'), true);
        $inventorySent = !empty($return['inventory_update_erp_request_id'])
            || $status === 'sent_back_to_inventory'
            || strtolower(trim((string) ($return['inventory_status'] ?? ''))) === 'sent_back_to_inventory';
        $dispatched = !empty($return['dispatch_date']) || in_array($status, array('material_dispatched', 'vendor_received'), true);
        $vendorReceived = !empty($return['vendor_received_date']) || $status === 'vendor_received';
        $cnVerified = $status === 'credit_note_verified' || strtolower(trim((string) ($return['credit_note_status'] ?? ''))) === 'verified';
        $physical = strtolower(trim((string) ($return['physical_return_status'] ?? 'not_required')));

        if (in_array($status, array('closed', 'deleted', 'cancelled')) || $prnStatus === 'closed') {
            return array('key' => 'closed', 'label' => 'PRN closed', 'detail' => 'No further action required.', 'actor' => '');
        }

        if (in_array($status, array('rejected'), true) || $prnStatus === 'rejected') {
            return array('key' => 'rejected', 'label' => 'Rejected by Procurement', 'detail' => 'No PRN / challan generation. Return is closed for workflow.', 'actor' => '');
        }

        if ($status === 'returned_for_correction') {
            return array('key' => 'correction', 'label' => 'Returned for correction', 'detail' => 'Originator must update the request, then resubmit for Procurement review.', 'actor' => 'requestor');
        }

        if ($status === 'under_procurement_review' || $prnStatus === 'procurement_review') {
            return array('key' => 'approve_prn', 'label' => 'Approve, reject, or send back', 'detail' => 'Procurement Admin reviews PO, GRN, invoice, items, reason, and evidence.', 'actor' => 'procurement');
        }

        if ($status === 'approved') {
            return array('key' => 'send_vendor', 'label' => 'Send PRN to vendor', 'detail' => 'PRN is generated. Email the vendor for acknowledgement.', 'actor' => 'procurement');
        }

        if ($vendor === 'info_requested' || $status === 'vendor_info_requested') {
            return array('key' => 'vendor_info', 'label' => 'Vendor requested more information', 'detail' => 'Share details with the vendor, then re-record acknowledgement.', 'actor' => 'procurement');
        }

        if (($vendor === 'pending' || $vendor === '') && in_array($status, array('sent_to_vendor', 'approved'), true)) {
            $replWait = $isReplacement || strtolower((string) ($return['return_type'] ?? '')) === 'replacement';
            if ($replWait) {
                $detail = $hasInventory
                    ? 'Vendor must Accept from email and upload acknowledgement PDF. Document auto-stores in vendor activity and is sent to Inventory with the PRN.'
                    : 'Vendor must Accept from email and upload acknowledgement PDF. Document and PRN are stored in Procurement (Inventory not connected).';
            } else {
                if ($hasInventory && $hasFinance) {
                    $detail = 'Vendor must Accept from email and upload credit note. CN stores in vendor activity; PRN + CN go to Inventory and Finance.';
                } elseif ($hasInventory && !$hasFinance) {
                    $detail = 'Vendor must Accept from email and upload credit note. CN stores in vendor activity; PRN goes to Inventory. Settlement is recorded in Procurement.';
                } elseif (!$hasInventory && $hasFinance) {
                    $detail = 'Vendor must Accept from email and upload credit note. CN and PRN are stored in Procurement; CN goes to Finance.';
                } else {
                    $detail = 'Vendor must Accept from email and upload credit note. CN and PRN are stored in Procurement only (Inventory and Finance not connected).';
                }
            }
            return array(
                'key' => 'vendor_pending',
                'label' => 'Awaiting vendor acknowledgement',
                'detail' => $detail,
                'actor' => 'vendor',
            );
        }

        if ($vendor === 'rejected' || $status === 'vendor_rejected' || $prnStatus === 'disputed') {
            return array('key' => 'disputed', 'label' => 'Vendor disputed PRN', 'detail' => 'Review with vendor or close the dispute path.', 'actor' => 'procurement');
        }

        $vendorOk = in_array($vendor, array('accepted', 'partially_accepted'), true)
            || in_array($status, array('vendor_accepted', 'vendor_partially_accepted'), true);

        if ($vendorOk && $isReplacement) {
            if (!empty($return['replacement_grn_no']) || in_array($status, array('replacement_grn_created', 'replacement_received'), true)
                || in_array($replacementStatus, array('received', 'completed', 'closed'), true)) {
                if ($needsFinance && !$financeSent && !$cnVerified) {
                    return array('key' => 'value_difference', 'label' => 'Resolve value difference', 'detail' => 'Replacement received with financial remainder — record/verify CN then finance/external path.', 'actor' => 'procurement');
                }
                return array('key' => 'close_prn', 'label' => 'Close PRN', 'detail' => 'Replacement complete. Close the purchase return.', 'actor' => 'procurement');
            }
            if ($status === 'replacement_dispatched' || $status === 'awaiting_replacement') {
                return array(
                    'key' => 'receive_replacement',
                    'label' => $hasInventory ? 'Receive replacement / create GRN' : 'Record replacement receipt',
                    'detail' => $hasInventory
                        ? 'Inspect and receive replacement qty in Inventory, then create Replacement GRN.'
                        : 'Record replacement receipt in Procurement (no Inventory module).',
                    'actor' => $hasInventory ? 'inventory' : 'procurement',
                );
            }
            if (!$dispatched && !$inventorySent) {
                return array(
                    'key' => 'dispatch_defective',
                    'label' => $hasInventory ? 'Send / record dispatch of defective goods' : 'Record dispatch of defective goods',
                    'detail' => 'Dispatch returned material to the vendor before expecting replacement.',
                    'actor' => 'procurement',
                );
            }
            return array('key' => 'replacement_challan', 'label' => 'Record vendor replacement challan', 'detail' => 'Capture vendor delivery challan / tracking for inbound replacement.', 'actor' => 'procurement');
        }

        if ($vendorOk) {
            if (!$isReplacement) {
                return array(
                    'key' => 'handed_off',
                    'label' => 'Sent to Inventory · Sent to Finance',
                    'detail' => 'Vendor accepted with acknowledgement and credit note. Both are in vendor activity; PRN + CN were sent automatically to Inventory and Finance.',
                    'actor' => '',
                );
            }
            return array(
                'key' => 'handed_off',
                'label' => 'Sent to Inventory',
                'detail' => 'Vendor accepted with acknowledgement. Acknowledgement is in vendor activity; PRN + acknowledgement were sent automatically to Inventory.',
                'actor' => '',
            );
        }

        if ($vendor === 'accepted' && $hasInventory && !$inventorySent) {
            if (in_array($status, array('approved', 'vendor_accepted'), true) || $physical === 'pending_dispatch') {
                return array('key' => 'authorize_dispatch', 'label' => 'Authorize Inventory dispatch', 'detail' => 'Notify Inventory to block/deduct stock and dispatch returned material.', 'actor' => 'procurement');
            }
            return array('key' => 'update_inventory', 'label' => 'Confirm Inventory update', 'detail' => 'Push vendor response to Inventory if not already synced.', 'actor' => 'procurement');
        }

        return array('key' => 'review', 'label' => 'Review return', 'detail' => 'Check status and take the next workflow step.', 'actor' => 'procurement');
    }

    protected function vendorAcceptFieldMap(array $return, $decision)
    {
        $decision = $decision === 'accepted' ? 'accepted' : 'rejected';
        $returnType = strtolower(trim((string) ($return['return_type'] ?? 'return_credit')));
        $resolution = strtolower(trim((string) ($return['expected_resolution'] ?? '')));
        $isReplacement = $returnType === 'replacement' || in_array($resolution, array('replacement', 'repair'), true);
        $needsFinance = !$isReplacement && (
            $returnType === 'return_credit'
            || in_array($resolution, array('refund', 'credit_note', 'return_credit'), true)
        );
        $needsPhysicalReturn = false; // Physical receipt at vendor is not tracked in Procurement; Inventory owns movement.

        return array(
            'vendor_accept_status' => $decision,
            'return_status' => $decision === 'accepted' ? 'vendor_accepted' : 'vendor_rejected',
            'prn_status' => $decision === 'accepted' ? 'vendor_accepted' : 'disputed',
            'physical_return_status' => $decision === 'accepted'
                ? ($needsPhysicalReturn ? 'pending_dispatch' : 'not_required')
                : 'not_returnable',
            'replacement_status' => ($decision === 'accepted' && $isReplacement) ? 'expected' : 'not_required',
            'financial_settlement_status' => ($decision === 'accepted' && $needsFinance) ? 'pending' : 'not_required',
        );
    }

    public function purchaseReturns($brandId)
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0) {
            return array();
        }

        $rows = $this->db->table('proc_pm_purchase_returns')
            ->where('brand_id', (int) $brandId)
            ->where('status !=', 'deleted')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            $rows[$i] = $this->applyErpReturnOverlay($row);
            $items = $this->returnItems((int) $row['id']);
            $rows[$i]['items'] = $items;

            if (empty($rows[$i]['vendor_name']) || empty($rows[$i]['vendor_email']) || empty($rows[$i]['po_no']) || $this->looksLikeInboundNo($rows[$i]['po_no'] ?? '')) {
                $payload = $this->decodeJson($row['inventory_payload_json'] ?? '');

                $erpRow = array();

                if (!empty($row['erp_request_id'])) {
                    $erpRow = array(
                        'source_reference_no' => $row['po_no'] ?? '',
                        'target_reference_no' => $row['po_no'] ?? '',
                        'brand_id' => (int) $brandId,
                    );

                    if (!empty($row['po_id'])) {
                        $erpRow['target_reference_type'] = 'proc_pm_purchase_order';
                        $erpRow['target_reference_id'] = (int) $row['po_id'];
                    }
                }

                if (is_array($payload)) {
                    $payload = $this->enrichPrnPayloadFromPo($payload, $brandId, $erpRow);
                }

                if (!empty($row['po_id']) && empty($payload['po_id'])) {
                    $payload['po_id'] = (int) $row['po_id'];
                }

                if (!empty($row['po_no']) && empty($payload['po_no']) && !$this->looksLikeInboundNo($row['po_no'])) {
                    $payload['po_no'] = (string) $row['po_no'];
                }

                $payload = $this->enrichPrnVendorDetails($payload, $brandId, $erpRow);

                if (empty($rows[$i]['po_id']) && !empty($payload['po_id'])) {
                    $rows[$i]['po_id'] = (int) $payload['po_id'];
                }

                if ((empty($rows[$i]['po_no']) || $this->looksLikeInboundNo($rows[$i]['po_no'] ?? '')) && !empty($payload['po_no']) && !$this->looksLikeInboundNo($payload['po_no'])) {
                    $rows[$i]['po_no'] = (string) $payload['po_no'];
                }

                if (empty($rows[$i]['vendor_id']) && !empty($payload['vendor_id'])) {
                    $rows[$i]['vendor_id'] = (int) $payload['vendor_id'];
                }

                if (empty($rows[$i]['vendor_name']) && !empty($payload['vendor_name'])) {
                    $rows[$i]['vendor_name'] = $payload['vendor_name'];
                }

                if (empty($rows[$i]['vendor_email']) && !empty($payload['vendor_email'])) {
                    $rows[$i]['vendor_email'] = $payload['vendor_email'];
                }
            }

            $rows[$i]['next_action'] = $this->resolvePrnNextAction($rows[$i]);
        }

        return $rows;
    }

    public function purchaseReturnsForUser($user)
    {
        $brandId = $this->brandId($user);
        $rows = $this->purchaseReturns($brandId);
        foreach ($rows as $i => $row) {
            $rows[$i]['next_action'] = $this->resolvePrnNextAction($row, $user);
        }
        return $rows;
    }

    public function returnItems($returnId)
    {
        $rows = $this->db->table('proc_pm_purchase_return_items')
            ->where('return_id', (int) $returnId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            if (!isset($rows[$i]['received_qty'])) {
                $rows[$i]['received_qty'] = 0;
            }

            if (!isset($rows[$i]['replacement_qty'])) {
                $rows[$i]['replacement_qty'] = (($row['action_type'] ?? '') === 'replacement') ? ($row['return_qty'] ?? 0) : 0;
            }

            $rows[$i]['unit_value'] = $row['unit_price'] ?? 0;
            $rows[$i]['line_value'] = $row['line_total'] ?? 0;
        }

        return $rows;
    }

    public function reviewInventoryPrn($user, $erpRequestId)
    {
        try {
            $brandId = $this->brandId($user);
            $userId = $this->userId($user);
            $erpRequestId = (int) $erpRequestId;

            if ($erpRequestId <= 0) {
                return array('success' => false, 'message' => 'Invalid Inventory PRN request.');
            }

            // Resolve the actual ERP request first so stale rows (created before an
            // erp_requests cleanup re-used this id) can be detected by request_no mismatch.
            $erpRow = $this->findInventoryPrnErpRequest($erpRequestId, $brandId);
            $actualRequestNo = trim((string) ($erpRow['request_no'] ?? ''));

            $exists = $this->db->table('proc_pm_purchase_returns')
                ->where('erp_request_id', $erpRequestId)
                ->where('brand_id', $brandId)
                ->where('status !=', 'deleted')
                ->get(1)
                ->getRowArray();

            if ($exists) {
                $existingNo = trim((string) ($exists['erp_request_no'] ?? ''));
                $isStale = ($actualRequestNo !== '' && $existingNo !== '' && $existingNo !== $actualRequestNo);
                if (!$isStale && empty($this->returnItems((int) $exists['id']))) {
                    // Active return with zero lines can never be approved — re-register.
                    $isStale = true;
                }

                if (!$isStale) {
                    return array(
                        'success' => true,
                        'message' => 'PRN already reviewed in Procurement.',
                        'data' => array('return_id' => (int) $exists['id'])
                    );
                }

                // Detach the stale row from this ERP id so it cannot shadow the real request.
                $this->db->table('proc_pm_purchase_returns')
                    ->where('id', (int) $exists['id'])
                    ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                        'erp_request_id' => null,
                        'status' => 'deleted',
                        'return_status' => 'cancelled',
                        'closure_note' => 'Auto-detached: erp_request_id ' . $erpRequestId . ' now belongs to ' . $actualRequestNo . '.',
                        'updated_at' => $this->nowValue(),
                    )));
                log_message('warning', 'Stale PRN row ' . (int) $exists['id'] . ' detached from erp_request_id ' . $erpRequestId);
            }

            // Soft-deleted row for the same ERP request can be revived — but only when it
            // really belongs to this request (request_no matches) and still has line items.
            $deletedSameErp = $this->db->table('proc_pm_purchase_returns')
                ->where('erp_request_id', $erpRequestId)
                ->where('brand_id', $brandId)
                ->where('status', 'deleted')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();
            if (!empty($deletedSameErp['id'])) {
                $deletedNo = trim((string) ($deletedSameErp['erp_request_no'] ?? ''));
                $mismatch = ($actualRequestNo !== '' && $deletedNo !== '' && $deletedNo !== $actualRequestNo);
                if ($mismatch || empty($this->returnItems((int) $deletedSameErp['id']))) {
                    $this->db->table('proc_pm_purchase_returns')
                        ->where('id', (int) $deletedSameErp['id'])
                        ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                            'erp_request_id' => null,
                            'updated_at' => $this->nowValue(),
                        )));
                    $deletedSameErp = array();
                }
            }
            if (!empty($deletedSameErp['id'])) {
                $nowRevive = $this->nowValue();
                $this->db->table('proc_pm_purchase_returns')
                    ->where('id', (int) $deletedSameErp['id'])
                    ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                        'status' => 'active',
                        'return_status' => 'under_procurement_review',
                        'prn_status' => 'procurement_review',
                        'vendor_accept_status' => 'pending',
                        'vendor_send_status' => 'pending',
                        'closure_note' => null,
                        'closed_at' => null,
                        'closed_by_user_id' => null,
                        'updated_at' => $nowRevive,
                    )));
                return array(
                    'success' => true,
                    'message' => 'Inventory PRN re-opened for Procurement review.',
                    'data' => array('return_id' => (int) $deletedSameErp['id'])
                );
            }

            $erp = $erpRow ?: $this->findInventoryPrnErpRequest($erpRequestId, $brandId);

            if (!$erp) {
                return array('success' => false, 'message' => 'Inventory PRN not found in ERP request table.');
            }

            $payload = $this->decodeJson($erp['request_payload_json'] ?? '');
            $payload = $this->enrichPrnVendorDetails($payload, $brandId, $erp);
            $payload = $this->enrichPrnPayloadFromPo($payload, $brandId, $erp);
            $items = $this->extractItemsFromPayload($payload);

            if (empty($items)) {
                $items = $this->extractReturnItemsFromErpRequestItems($erpRequestId);
            }

            if (empty($items)) {
                return array('success' => false, 'message' => 'PRN must contain at least one product with return or replacement quantity.');
            }

            $returnType = isset($payload['return_type'])
                ? $this->normalizeReturnType($payload['return_type'])
                : (isset($payload['return_mode']) ? $this->normalizeReturnType($payload['return_mode']) : 'return_credit');

            if (strpos((string) ($erp['request_type'] ?? ''), 'replacement') !== false) {
                $returnType = 'replacement';
            }

            $expectedResolution = strtolower(trim((string) (
                $payload['return_details']['expected_resolution']
                ?? $payload['expected_resolution']
                ?? ''
            )));
            if ($returnType === 'return_credit' && in_array($expectedResolution, array('replacement', 'repair'), true)) {
                $returnType = 'replacement';
            }

            $returnValue = 0;

            foreach ($items as $item) {
                $returnValue += $this->numberValue($item['line_total']);
            }

            $returnNo = !empty($payload['prn_no']) ? trim((string) $payload['prn_no']) : ($erp['request_no'] ?? ('PRN-' . date('YmdHis')));
            $vendorId = isset($payload['vendor_id']) ? (int) $payload['vendor_id'] : 0;
            $vendorName = trim((string) ($payload['vendor_name'] ?? ''));
            $vendorEmail = trim((string) ($payload['vendor_email'] ?? ''));
            $poId = isset($payload['po_id']) ? (int) $payload['po_id'] : $this->resolvePrnPoId($payload, $erp);
            $poNo = trim((string) ($payload['po_no'] ?? $this->resolvePrnPoNo($payload, $erp)));
            $invoiceId = isset($payload['invoice_id']) ? (int) $payload['invoice_id'] : 0;
            if ($invoiceId <= 0 && $poId > 0) {
                try {
                    $invoiceRow = $this->db->table('proc_pm_vendor_invoices')
                        ->select('id')
                        ->where('po_id', $poId)
                        ->where('status !=', 'deleted')
                        ->orderBy('id', 'DESC')
                        ->get(1)
                        ->getRowArray();
                    $invoiceId = isset($invoiceRow['id']) ? (int) $invoiceRow['id'] : 0;
                } catch (\Throwable $e) {
                    $invoiceId = 0;
                }
            }

            if (($vendorEmail === '' || $vendorName === '') && $vendorId > 0) {
                try {
                    $vendor = $this->db->table('proc_vendors')->where('id', $vendorId)->get(1)->getRowArray();

                    if ($vendor) {
                        if ($vendorName === '') {
                            $vendorName = $vendor['vendor_name'] ?? '';
                        }

                        if ($vendorEmail === '') {
                            $vendorEmail = $vendor['email'] ?? '';
                        }
                    }
                } catch (\Throwable $e) {
                }
            }

            $now = $this->nowValue();
            $inboundDeliveryId = isset($payload['return_details']['inbound_delivery_id'])
                ? (int) $payload['return_details']['inbound_delivery_id']
                : (isset($payload['inbound_delivery_id'])
                    ? (int) $payload['inbound_delivery_id']
                    : (isset($payload['source_reference_id']) ? (int) $payload['source_reference_id'] : 0));
            $payload = $this->applyGrnContextToPayload($payload, array(
                'brand_id' => $brandId,
                'po_id' => $poId,
                'inbound_delivery_id' => $inboundDeliveryId,
            ), $erp);
            if ($invoiceId > 0 && empty($payload['invoice_date'])) {
                try {
                    $invDate = $this->db->table('proc_pm_vendor_invoices')
                        ->select('invoice_no, invoice_date')
                        ->where('id', $invoiceId)
                        ->get(1)
                        ->getRowArray();
                    if (!empty($invDate['invoice_no'])) {
                        $payload['invoice_no'] = (string) $invDate['invoice_no'];
                    }
                    if (!empty($invDate['invoice_date'])) {
                        $payload['invoice_date'] = (string) $invDate['invoice_date'];
                    }
                } catch (\Throwable $e) {
                }
            }

            // Keep PO number in payload (table has no po_no column).
            if ($poNo !== '') {
                $payload['po_no'] = $poNo;
            }

            // Unique (brand_id, return_no) still applies to soft-deleted rows — free the number first.
            $returnNo = $this->ensureUniqueReturnNo($brandId, $returnNo);

            $this->db->transStart();

            $insertOk = $this->db->table('proc_pm_purchase_returns')->insert($this->onlyColumns('proc_pm_purchase_returns', array(
                'brand_id' => $brandId,
                'branch_id' => isset($erp['branch_id']) ? (int) $erp['branch_id'] : null,
                'erp_request_id' => (int) $erp['id'],
                'erp_request_no' => $erp['request_no'] ?? null,
                'return_no' => $returnNo,
                'return_date' => date('Y-m-d'),
                'po_id' => $poId > 0 ? $poId : null,
                'invoice_id' => $invoiceId > 0 ? $invoiceId : null,
                'inbound_delivery_id' => $inboundDeliveryId > 0 ? $inboundDeliveryId : null,
                'vendor_id' => $vendorId > 0 ? $vendorId : null,
                'vendor_name' => $vendorName,
                'vendor_email' => $vendorEmail,
                'return_reason' => $payload['reason'] ?? ($payload['return_reason'] ?? ($payload['return_details']['return_reason'] ?? '')),
                'return_type' => $returnType,
                'expected_resolution' => $payload['return_details']['expected_resolution'] ?? ($payload['expected_resolution'] ?? ($returnType === 'replacement' ? 'replacement' : 'credit_note')),
                'return_value' => $returnValue,
                'inventory_payload_json' => $this->encodeJson($payload),
                'return_status' => 'under_procurement_review',
                'prn_status' => 'procurement_review',
                'physical_return_status' => 'pending_dispatch',
                'financial_settlement_status' => $returnType === 'return_credit' ? 'awaiting_vendor' : 'not_required',
                'replacement_status' => $returnType === 'replacement' ? 'pending' : 'not_required',
                'vendor_send_status' => 'pending',
                'vendor_accept_status' => 'pending',
                'inventory_status' => 'received_by_procurement',
                'status' => 'active',
                'created_by_user_id' => $userId,
                'created_at' => $now,
                'updated_at' => $now
            )));

            if ($insertOk === false) {
                $this->db->transRollback();
                $dbError = trim((string) $this->db->error()['message']);
                return array(
                    'success' => false,
                    'message' => $dbError !== ''
                        ? ('Unable to register Inventory PRN in Procurement: ' . $dbError)
                        : 'Unable to register Inventory PRN in Procurement.'
                );
            }

            $returnId = (int) $this->db->insertID();
            if ($returnId <= 0) {
                $this->db->transRollback();
                return array('success' => false, 'message' => 'Unable to register Inventory PRN in Procurement (no return id).');
            }

            foreach ($items as $item) {
                $itemOk = $this->db->table('proc_pm_purchase_return_items')->insert($this->onlyColumns('proc_pm_purchase_return_items', array(
                    'return_id' => $returnId,
                    'po_item_id' => $item['po_item_id'] ?? null,
                    'erp_request_item_id' => $item['erp_request_item_id'] ?? null,
                    'item_id' => $item['item_id'] ?? null,
                    'line_no' => (int) ($item['line_no'] ?? 1),
                    'item_code' => $item['item_code'] ?? '',
                    'item_name' => $item['item_name'] ?? 'Item',
                    'item_description' => $item['item_description'] ?? '',
                    'uom' => $item['uom'] ?? '',
                    'received_qty' => $item['received_qty'] ?? 0,
                    'return_qty' => $item['return_qty'] ?? 0,
                    'replacement_qty' => $returnType === 'replacement' ? (((float) ($item['replacement_qty'] ?? 0) > 0) ? $item['replacement_qty'] : $item['return_qty']) : 0,
                    'unit_price' => $item['unit_price'] ?? 0,
                    'line_total' => $item['line_total'] ?? 0,
                    'action_type' => $returnType,
                    'return_reason' => $item['return_reason'] ?? '',
                    'created_at' => $now
                )));
                if ($itemOk === false) {
                    $this->db->transRollback();
                    $dbError = trim((string) $this->db->error()['message']);
                    return array(
                        'success' => false,
                        'message' => $dbError !== ''
                            ? ('Unable to register PRN line items: ' . $dbError)
                            : 'Unable to register Inventory PRN line items in Procurement.'
                    );
                }
            }

            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                $dbError = trim((string) $this->db->error()['message']);
                return array(
                    'success' => false,
                    'message' => $dbError !== ''
                        ? ('Unable to register Inventory PRN in Procurement: ' . $dbError)
                        : 'Unable to register Inventory PRN in Procurement.'
                );
            }

            $this->updateOriginalErpRequest($erpRequestId, array(
                'procurement_status' => 'under_procurement_review',
                'procurement_return_id' => $returnId,
                'return_no' => $returnNo,
                'reviewed_at' => $now
            ));

            try {
                $settings = new ProcurementSettingsModel();
                $settings->notify(
                    $brandId,
                    'prn_received',
                    'PRN received',
                    'Purchase return ' . $returnNo . ' received from Inventory for review.',
                    array(
                        'link_page' => 'return-requests',
                        'reference_type' => 'purchase_return',
                        'reference_id' => $returnId,
                        'user_id' => $userId
                    )
                );
            } catch (\Throwable $e) {
            }

            return array(
                'success' => true,
                'message' => 'Inventory PRN registered for Procurement review.',
                'data' => array('return_id' => $returnId)
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function rejectInventoryPrn($user, $erpRequestId, $note = '')
    {
        try {
            $brandId = $this->brandId($user);
            $userId = $this->userId($user);
            $erpRequestId = (int) $erpRequestId;
            $note = trim((string) $note);

            if ($note === '') {
                return array('success' => false, 'message' => 'Reject reason is required.');
            }

            $erp = $this->findInventoryPrnErpRequest($erpRequestId, $brandId);

            if (!$erp) {
                return array('success' => false, 'message' => 'Inventory PRN not found in ERP request table.');
            }

            $payload = array(
                'procurement_status' => 'rejected_by_procurement',
                'rejected_by_user_id' => $userId,
                'rejection_note' => $note,
                'rejected_at' => $this->nowValue()
            );

            $this->updateOriginalErpRequest($erpRequestId, $payload, true);

            return array('success' => true, 'message' => 'Inventory PRN rejected and updated in ERP request table.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function sendPrnToVendor($user, $returnId, array $options = array())
    {
        try {
            $brandId = $this->brandId($user);
            $returnId = (int) $returnId;
            $return = $this->returnById($returnId, $brandId);

            if (!$return) {
                return array('success' => false, 'message' => 'PRN not found.');
            }

            $status = strtolower(trim((string) ($return['return_status'] ?? '')));
            if (in_array($status, array('rejected', 'cancelled', 'closed', 'deleted'), true)) {
                return array('success' => false, 'message' => 'Cannot send a rejected, cancelled, or closed return to the vendor.');
            }

            // Require Procurement approval before vendor acknowledgement. Auto-approve once if still pending.
            if ($status === 'under_procurement_review') {
                $approve = $this->approvePrn($user, $returnId, $options);
                if (empty($approve['success'])) {
                    return $approve;
                }
                $return = $this->returnById($returnId, $brandId);
                $status = strtolower(trim((string) ($return['return_status'] ?? '')));
            }

            if ($status !== 'approved' && $status !== 'sent_to_vendor') {
                if (!$this->assertAllowedPrnTransition($status, 'sent_to_vendor')) {
                    return array('success' => false, 'message' => 'Approve the return in Procurement before sending it to the vendor.');
                }
            }

            $erpRow = array();

            if (!empty($return['erp_request_id'])) {
                $erp = $this->findInventoryPrnErpRequest((int) $return['erp_request_id'], $brandId);

                if ($erp) {
                    $erpRow = $erp;
                }
            }

            if (empty($erpRow)) {
                $erpRow = array(
                    'source_reference_no' => $return['po_no'] ?? '',
                    'target_reference_no' => $return['po_no'] ?? ''
                );

                if (!empty($return['po_id'])) {
                    $erpRow['target_reference_type'] = 'proc_pm_purchase_order';
                    $erpRow['target_reference_id'] = (int) $return['po_id'];
                }
            }

            $payload = $this->decodeJson($return['inventory_payload_json'] ?? '');

            if (!empty($return['po_id']) && empty($payload['po_id'])) {
                $payload['po_id'] = (int) $return['po_id'];
            }

            if (!empty($return['po_no']) && empty($payload['po_no'])) {
                $payload['po_no'] = (string) $return['po_no'];
            }

            $payload = $this->enrichPrnVendorDetails($payload, $brandId, $erpRow);

            $vendorId = (int) ($payload['vendor_id'] ?? ($return['vendor_id'] ?? 0));
            $vendorEmail = trim((string) ($payload['vendor_email'] ?? ($return['vendor_email'] ?? '')));
            $vendorName = trim((string) ($payload['vendor_name'] ?? ($return['vendor_name'] ?? '')));
            $poId = (int) ($payload['po_id'] ?? ($return['po_id'] ?? 0));
            $poNo = trim((string) ($payload['po_no'] ?? ($return['po_no'] ?? '')));

            if ($vendorEmail === '' || $vendorName === '' || $vendorId <= 0) {
                $vendor = $this->lookupVendorRecord($brandId, $vendorId, $vendorName);

                if (!empty($vendor)) {
                    if ($vendorId <= 0) {
                        $vendorId = (int) ($vendor['id'] ?? 0);
                    }

                    if ($vendorName === '') {
                        $vendorName = trim((string) ($vendor['vendor_name'] ?? ''));
                    }

                    if ($vendorEmail === '') {
                        $vendorEmail = trim((string) ($vendor['email'] ?? ''));
                    }
                }
            }

            if ($vendorEmail === '' && !empty($payload['vendor_email'])) {
                $vendorEmail = trim((string) $payload['vendor_email']);
            }

            $overrideEmail = trim((string) ($options['vendor_email'] ?? ($options['vendor_email_override'] ?? '')));
            if ($overrideEmail !== '' && filter_var($overrideEmail, FILTER_VALIDATE_EMAIL)) {
                $vendorEmail = $overrideEmail;
            }

            if ($vendorName === '' && !empty($payload['vendor_name'])) {
                $vendorName = trim((string) $payload['vendor_name']);
            }

            if ($vendorName === '') {
                $vendorName = 'Vendor';
            }

            $token = !empty($return['vendor_accept_token']) ? $return['vendor_accept_token'] : $this->makeToken();
            $acceptUrl = $this->publicBaseUrl() . '/procurement/returns/vendor/accept/' . $token;
            $rejectUrl = $this->publicBaseUrl() . '/procurement/returns/vendor/reject/' . $token;
            $now = $this->nowValue();

            $payload = $this->applyGrnContextToPayload($payload, array_merge($return, array(
                'brand_id' => $brandId,
                'po_id' => $poId,
            )), $erpRow);
            $grnNo = trim((string) ($payload['grn_no'] ?? ''));
            if ($poId > 0 || !empty($return['invoice_id']) || !empty($payload['invoice_id'])) {
                $invoiceIdForDate = (int) ($payload['invoice_id'] ?? ($return['invoice_id'] ?? 0));
                if ($invoiceIdForDate > 0 && empty($payload['invoice_date'])) {
                    try {
                        $invDate = $this->db->table('proc_pm_vendor_invoices')
                            ->select('invoice_no, invoice_date')
                            ->where('id', $invoiceIdForDate)
                            ->get(1)
                            ->getRowArray();
                        if (!empty($invDate['invoice_no'])) {
                            $payload['invoice_no'] = (string) $invDate['invoice_no'];
                        }
                        if (!empty($invDate['invoice_date'])) {
                            $payload['invoice_date'] = (string) $invDate['invoice_date'];
                        }
                    } catch (\Throwable $e) {
                    }
                }
            }

            // Persist PO number in payload only (table may not have po_no column).
            if ($poNo !== '') {
                $payload['po_no'] = $poNo;
            }

            $returnForMail = $return;
            $returnForMail['brand_id'] = $brandId;
            $returnForMail['vendor_name'] = $vendorName;
            $returnForMail['vendor_email'] = $vendorEmail;
            $returnForMail['vendor_accept_url'] = $acceptUrl;
            $returnForMail['vendor_reject_url'] = $rejectUrl;
            $returnForMail['vendor_accept_status'] = 'pending';
            $returnForMail['inventory_payload_json'] = $this->encodeJson($payload);
            $returnForMail['po_no'] = $poNo !== '' ? $poNo : (string) ($return['po_no'] ?? ($payload['po_no'] ?? ''));
            $returnForMail['grn_no'] = $grnNo;
            $returnForMail['invoice_no'] = (string) ($payload['invoice_no'] ?? '');
            $returnForMail['invoice_date'] = (string) ($payload['invoice_date'] ?? '');
            $returnForMail['expected_resolution'] = (string) ($return['expected_resolution'] ?? ($payload['expected_resolution'] ?? ''));

            $emailSent = false;
            $emailMessage = 'Vendor email missing. Accept/Reject links were generated.';
            $vendorSendStatus = 'pending';

            if ($vendorEmail === '' || !filter_var($vendorEmail, FILTER_VALIDATE_EMAIL)) {
                $this->db->table('proc_pm_purchase_returns')
                    ->where('id', $returnId)
                    ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                        'po_id' => $poId > 0 ? $poId : null,
                        'vendor_id' => $vendorId > 0 ? $vendorId : null,
                        'vendor_name' => $vendorName,
                        'vendor_email' => $vendorEmail,
                        'inventory_payload_json' => $this->encodeJson($payload),
                        'vendor_accept_token' => $token,
                        'vendor_accept_url' => $acceptUrl,
                        'vendor_reject_url' => $rejectUrl,
                        'vendor_send_status' => 'failed',
                        'updated_at' => $now,
                    )));

                return array(
                    'success' => false,
                    'message' => 'Vendor email is missing or invalid. Update the vendor profile email, then send again.',
                    'data' => array(
                        'return_id' => $returnId,
                        'accept_url' => $acceptUrl,
                        'reject_url' => $rejectUrl,
                        'email_sent' => false,
                    ),
                );
            }

            try {
                $contact = new \App\Services\procurement\ProcurementVendorContactService();
                $contact->syncEmptyVendorEmailsInstance($brandId, $vendorId);
                $resolved = $contact->resolveVendorEmailContact($brandId, $vendorId, $vendorEmail);
                if (!empty($resolved['email'])) {
                    $vendorEmail = trim((string) $resolved['email']);
                    $returnForMail['vendor_email'] = $vendorEmail;
                }
            } catch (\Throwable $e) {
            }

            $emailResult = $this->sendVendorEmail($returnForMail, $this->returnItems($returnId), $options);
            $emailSent = !empty($emailResult['success']);
            $emailMessage = (string) ($emailResult['message'] ?? '');
            $vendorSendStatus = $emailSent ? 'sent' : 'failed';

            // Only move to sent_to_vendor after a successful mail (or keep status for resend when failed).
            $update = array(
                'po_id' => $poId > 0 ? $poId : null,
                'vendor_id' => $vendorId > 0 ? $vendorId : null,
                'vendor_name' => $vendorName,
                'vendor_email' => $vendorEmail,
                'inventory_payload_json' => $this->encodeJson($payload),
                'vendor_accept_token' => $token,
                'vendor_accept_url' => $acceptUrl,
                'vendor_reject_url' => $rejectUrl,
                'vendor_accept_status' => 'pending',
                'vendor_send_status' => $vendorSendStatus,
                'updated_at' => $now,
            );
            if ($emailSent) {
                $update['return_status'] = 'sent_to_vendor';
                $update['vendor_sent_at'] = $now;
            }

            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', $update));

            if ($emailSent) {
                $this->updateOriginalErpRequest((int) ($return['erp_request_id'] ?? 0), array(
                    'procurement_status' => 'sent_to_vendor',
                    'procurement_return_id' => $returnId,
                    'return_no' => $return['return_no'] ?? '',
                    'vendor_name' => $vendorName,
                    'vendor_email' => $vendorEmail,
                    'vendor_accept_url' => $acceptUrl,
                    'vendor_reject_url' => $rejectUrl,
                    'email_sent' => true,
                    'email_message' => $emailMessage,
                    'sent_to_vendor_at' => $now,
                ));

                try {
                    (new ProcurementReturnDocumentModel())->syncReturnCaseDocuments($user, $returnId, 'send_vendor');
                } catch (\Throwable $e) {
                }

                return array(
                    'success' => true,
                    'message' => $emailMessage !== '' ? $emailMessage : 'PRN sent to vendor successfully.',
                    'data' => array(
                        'return_id' => $returnId,
                        'accept_url' => $acceptUrl,
                        'reject_url' => $rejectUrl,
                        'email_sent' => true,
                    ),
                );
            }

            $friendly = $emailMessage !== '' ? $emailMessage : 'Vendor email could not be sent.';
            try {
                $friendly = (new ProcurementSettingsModel())->friendlySmtpError($emailMessage);
            } catch (\Throwable $e) {
            }

            return array(
                'success' => false,
                'message' => 'PRN email was not sent to the vendor. ' . $friendly,
                'data' => array(
                    'return_id' => $returnId,
                    'accept_url' => $acceptUrl,
                    'reject_url' => $rejectUrl,
                    'email_sent' => false,
                    'vendor_send_status' => 'failed',
                ),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    private function sendVendorEmail($return, $items, array $options = array())
    {
        try {
            $brandId = (int)($return['brand_id'] ?? 0);
            $settings = new ProcurementSettingsModel();
            $preflight = $settings->mailPreflight($brandId);
            if (empty($preflight['success'])) {
                return array('success' => false, 'message' => $preflight['message'] ?? 'SMTP configuration incomplete.');
            }

            $vendorEmail = trim((string) ($return['vendor_email'] ?? ''));
            $routing = \App\Services\procurement\ProcurementVendorContactService::resolveOutboundRecipients($vendorEmail, $options);
            $toEmail = trim((string) ($routing['to'] ?? ''));
            if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                return array('success' => false, 'message' => 'Vendor email missing or invalid.');
            }

            $identity = $settings->resolvedMailIdentity($brandId);
            $email = \Config\Services::email(null, false);
            $email->initialize($settings->mailTransportConfig($brandId));

            $email->clear(true);
            $email->setFrom($identity['from_email'], $identity['from_name']);
            $email->setReplyTo($identity['reply_to_email'], $identity['reply_to_name']);
            $email->setTo($toEmail);
            if (!empty($routing['cc']) && is_array($routing['cc'])) {
                $email->setCC($routing['cc']);
            }
            $email->setSubject('Purchase Return Note - ' . $return['return_no']);
            $email->setMailType('html');
            $body = $this->vendorEmailBody($return, $items);
            if (!empty($routing['routed_via_test'])) {
                $body = '<p style="background:#fef3c7;padding:8px 10px;border-radius:6px;font-size:13px;"><strong>Test routing:</strong> Primary recipient is your test inbox. Vendor '
                    . htmlspecialchars((string) ($return['vendor_name'] ?? 'Vendor'), ENT_QUOTES, 'UTF-8')
                    . ' &lt;' . htmlspecialchars((string) ($routing['vendor_email_original'] ?? $vendorEmail), ENT_QUOTES, 'UTF-8')
                    . '&gt; is CC’d on this email.</p>' . $body;
            }
            $email->setMessage($body);

            if (!$email->send(false)) {
                $debug = strip_tags((string) $email->printDebugger(array('headers', 'subject')));
                $debug = trim(preg_replace('/\s+/', ' ', $debug));
                return array('success' => false, 'message' => $debug !== '' ? substr($debug, 0, 700) : 'Email failed.');
            }

            $email->clear(true);
            $message = 'Vendor email sent.';
            if (!empty($routing['routed_via_test'])) {
                $message = 'PRN email sent to test inbox ' . $toEmail . ' (vendor CC: ' . ($routing['vendor_email_original'] ?? $vendorEmail) . ').';
            }
            if (!empty($identity['identity_warning'])) {
                $message .= ' ' . $identity['identity_warning'];
            }
            return array('success' => true, 'message' => $message);
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    private function vendorEmailBody($return, $items)
    {
        $payload = $this->decodeJson($return['inventory_payload_json'] ?? '');
        if (!is_array($payload)) {
            $payload = array();
        }

        $prnNo = trim((string) ($return['return_no'] ?? ($payload['prn_no'] ?? '')));
        $prnDate = trim((string) ($return['return_date'] ?? date('Y-m-d')));
        $poNo = trim((string) ($return['po_no'] ?? ($payload['po_no'] ?? '')));
        $invoiceNo = trim((string) ($return['invoice_no'] ?? ($payload['invoice_no'] ?? '')));
        $invoiceDate = trim((string) ($return['invoice_date'] ?? ($payload['invoice_date'] ?? '')));
        $grnNo = trim((string) ($return['grn_no'] ?? $this->resolveGrnNo($payload, $return)));
        $details = (isset($payload['return_details']) && is_array($payload['return_details'])) ? $payload['return_details'] : array();
        $grnItemCount = (int) ($details['grn_item_count'] ?? ($payload['grn_item_count'] ?? 0));
        $grnReceivedQty = (float) ($details['grn_received_qty'] ?? ($payload['grn_received_qty'] ?? 0));
        $grnPoNo = trim((string) ($details['grn_po_no'] ?? $poNo));
        $grnSource = trim((string) ($details['grn_source'] ?? ''));
        $grnItems = (isset($details['grn_items']) && is_array($details['grn_items'])) ? $details['grn_items'] : array();
        $grnSummary = '—';
        if ($grnNo !== '') {
            $grnSummary = $grnNo;
            if ($grnPoNo !== '') {
                $grnSummary .= ' · PO ' . $grnPoNo;
            }
            if ($grnItemCount > 0 || $grnReceivedQty > 0) {
                $grnSummary .= ' · ' . $grnItemCount . ' item' . ($grnItemCount === 1 ? '' : 's')
                    . ' · qty ' . rtrim(rtrim(number_format($grnReceivedQty, 3, '.', ''), '0'), '.');
            }
            if ($grnSource !== '') {
                $grnSummary .= ' (' . $grnSource . ')';
            }
        }
        $reason = trim((string) ($return['return_reason'] ?? ($payload['return_reason'] ?? ($payload['reason'] ?? ''))));
        $requiredAction = $this->resolveRequiredAction($return, $payload);
        $actionLabel = $this->requiredActionLabel($requiredAction);
        $isReplacementMail = strtolower((string) ($return['return_type'] ?? '')) === 'replacement'
            || in_array(strtolower((string) ($return['expected_resolution'] ?? '')), array('replacement', 'repair'), true)
            || $requiredAction === 'replacement';

        $rows = '';
        foreach ($items as $item) {
            $qty = (float) ($item['return_qty'] ?? 0);
            if (($return['return_type'] ?? '') === 'replacement' && (float) ($item['replacement_qty'] ?? 0) > 0) {
                $qty = (float) $item['replacement_qty'];
            }
            $lineReason = trim((string) ($item['return_reason'] ?? $reason));
            $rows .= '<tr>';
            $rows .= '<td style="padding:10px;border-bottom:1px solid #e5e7eb;"><b>' . htmlspecialchars((string) ($item['item_name'] ?? 'Item'), ENT_QUOTES, 'UTF-8') . '</b><br><span style="color:#64748b;font-size:12px;">' . htmlspecialchars((string) ($item['item_code'] ?? ''), ENT_QUOTES, 'UTF-8') . '</span></td>';
            $rows .= '<td style="padding:10px;border-bottom:1px solid #e5e7eb;text-align:right;">' . htmlspecialchars((string) $qty, ENT_QUOTES, 'UTF-8') . ' ' . htmlspecialchars((string) ($item['uom'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>';
            $rows .= '<td style="padding:10px;border-bottom:1px solid #e5e7eb;">' . htmlspecialchars($lineReason !== '' ? $lineReason : '—', ENT_QUOTES, 'UTF-8') . '</td>';
            $rows .= '</tr>';
        }
        if ($rows === '') {
            $rows = '<tr><td colspan="3" style="padding:10px;">No return lines listed.</td></tr>';
        }

        $grnLinesHtml = '';
        if (!empty($grnItems)) {
            foreach ($grnItems as $gItem) {
                $grnLinesHtml .= '<tr>'
                    . '<td style="padding:8px 10px;border-bottom:1px solid #e5e7eb;">' . htmlspecialchars((string) ($gItem['item_name'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>'
                    . '<td style="padding:8px 10px;border-bottom:1px solid #e5e7eb;text-align:right;">' . htmlspecialchars((string) ($gItem['received_qty'] ?? ($gItem['ordered_qty'] ?? '0')), ENT_QUOTES, 'UTF-8') . '</td>'
                    . '<td style="padding:8px 10px;border-bottom:1px solid #e5e7eb;">' . htmlspecialchars((string) ($gItem['uom'] ?? 'Nos'), ENT_QUOTES, 'UTF-8') . '</td>'
                    . '</tr>';
            }
        }

        $meta = array(
            array('PRN number', $prnNo !== '' ? $prnNo : '—'),
            array('PRN date', $prnDate !== '' ? $prnDate : '—'),
            array('Purchase Order number', $poNo !== '' ? $poNo : '—'),
            array('Vendor invoice number', $invoiceNo !== '' ? $invoiceNo : '—'),
            array('Invoice date', $invoiceDate !== '' ? $invoiceDate : '—'),
            array('GRN / goods received', $grnSummary),
            array('Reason for return', $reason !== '' ? $reason : '—'),
            array('Required action', $actionLabel),
        );
        $metaHtml = '';
        foreach ($meta as $row) {
            $metaHtml .= '<tr>';
            $metaHtml .= '<td style="padding:8px 10px;border-bottom:1px solid #e5e7eb;color:#64748b;width:38%;">' . htmlspecialchars($row[0], ENT_QUOTES, 'UTF-8') . '</td>';
            $metaHtml .= '<td style="padding:8px 10px;border-bottom:1px solid #e5e7eb;font-weight:700;">' . htmlspecialchars($row[1], ENT_QUOTES, 'UTF-8') . '</td>';
            $metaHtml .= '</tr>';
        }

        $grnTable = '';
        if ($grnLinesHtml !== '') {
            $grnTable = '
                    <h3 style="margin:18px 0 8px;font-size:15px;">Goods received against PO (GRN)</h3>
                    <table style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb;margin:0 0 16px;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th align="left" style="padding:10px;">Item</th>
                                <th align="right" style="padding:10px;">Received qty</th>
                                <th align="left" style="padding:10px;">UOM</th>
                            </tr>
                        </thead>
                        <tbody>' . $grnLinesHtml . '</tbody>
                    </table>';
        }

        return '
        <div style="background:#f4f7fb;padding:24px;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">
            <div style="max-width:760px;margin:auto;background:#fff;border:1px solid #e5e7eb;border-radius:18px;overflow:hidden;">
                <div style="background:#1f2a44;color:#fff;padding:20px 24px;">
                    <div style="font-size:11px;letter-spacing:.12em;text-transform:uppercase;font-weight:700;">Purchase Return Note</div>
                    <h2 style="margin:8px 0 0;">' . htmlspecialchars($prnNo, ENT_QUOTES, 'UTF-8') . '</h2>
                    <p style="margin:6px 0 0;color:#dbeafe;">Required action: ' . htmlspecialchars($actionLabel, ENT_QUOTES, 'UTF-8') . '</p>
                </div>
                <div style="padding:22px;">
                    <p>Dear <b>' . htmlspecialchars((string) ($return['vendor_name'] ?? 'Vendor'), ENT_QUOTES, 'UTF-8') . '</b>,</p>
                    <p style="line-height:1.7;color:#334155;">Please review this Purchase Return Note. Click <b>Accept PRN</b> to open the response page'
            . ($isReplacementMail
                ? ' and upload your acknowledgement PDF'
                : ' and upload the credit note for this return')
            . ', or <b>Reject PRN</b> to decline. Your response is recorded only through these links.</p>
                    <p style="margin:0 0 12px;"><a href="' . htmlspecialchars(site_url('procurement/returns/pdf/' . (int) ($return['id'] ?? 0)), ENT_QUOTES, 'UTF-8') . '" style="color:#1d4ed8;font-weight:700;">Open printable PRN</a></p>
                    <table style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb;margin:16px 0;">
                        <tbody>' . $metaHtml . '</tbody>
                    </table>
                    ' . $grnTable . '
                    <h3 style="margin:18px 0 8px;font-size:15px;">Return items</h3>
                    <table style="width:100%;border-collapse:collapse;border:1px solid #e5e7eb;margin:0 0 16px;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th align="left" style="padding:10px;">Item name / code</th>
                                <th align="right" style="padding:10px;">Return quantity</th>
                                <th align="left" style="padding:10px;">Reason</th>
                            </tr>
                        </thead>
                        <tbody>' . $rows . '</tbody>
                    </table>
                    <div style="margin-top:18px;">
                        <a href="' . htmlspecialchars((string) ($return['vendor_accept_url'] ?? ''), ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#16a34a;color:#fff;text-decoration:none;padding:12px 16px;border-radius:10px;font-weight:800;margin-right:8px;">Accept PRN</a>
                        <a href="' . htmlspecialchars((string) ($return['vendor_reject_url'] ?? ''), ENT_QUOTES, 'UTF-8') . '" style="display:inline-block;background:#dc2626;color:#fff;text-decoration:none;padding:12px 16px;border-radius:10px;font-weight:800;">Reject PRN</a>
                    </div>
                </div>
            </div>
        </div>';
    }

    /**
     * Load PRN context for the public vendor accept/reject form.
     */
    public function vendorTokenContext($token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return array('success' => false, 'message' => 'PRN link is invalid or expired.');
        }
        try {
            $return = $this->db->table('proc_pm_purchase_returns')
                ->where('vendor_accept_token', $token)
                ->where('status', 'active')
                ->get(1)
                ->getRowArray();
            if (!$return) {
                return array('success' => false, 'message' => 'PRN link is invalid or expired.');
            }
            $vendorStatus = strtolower((string) ($return['vendor_accept_status'] ?? 'pending'));
            $returnType = strtolower((string) ($return['return_type'] ?? ''));
            $resolution = strtolower((string) ($return['expected_resolution'] ?? ''));
            $isReplacement = $returnType === 'replacement'
                || in_array($resolution, array('replacement', 'repair'), true);
            return array(
                'success' => true,
                'message' => 'OK',
                'data' => array(
                    'return_id' => (int) ($return['id'] ?? 0),
                    'return_no' => (string) ($return['return_no'] ?? ''),
                    'po_no' => (string) ($return['po_no'] ?? ''),
                    'vendor_name' => (string) ($return['vendor_name'] ?? ''),
                    'return_type' => (string) ($return['return_type'] ?? ''),
                    'expected_resolution' => (string) ($return['expected_resolution'] ?? ''),
                    'return_value' => (float) ($return['return_value'] ?? 0),
                    'is_replacement' => $isReplacement ? 1 : 0,
                    'vendor_accept_status' => $vendorStatus,
                    'already_responded' => in_array($vendorStatus, array('accepted', 'partially_accepted', 'rejected'), true),
                    'brand_id' => (int) ($return['brand_id'] ?? 0),
                    'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                ),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function vendorDecision($token, $decision, $file = null, array $options = array())
    {
        try {
            $token = trim((string) $token);
            $decision = $decision === 'accepted' ? 'accepted' : 'rejected';

            $return = $this->db->table('proc_pm_purchase_returns')
                ->where('vendor_accept_token', $token)
                ->where('status', 'active')
                ->get(1)
                ->getRowArray();

            if (!$return) {
                return array('success' => false, 'message' => 'PRN link is invalid or expired.');
            }

            if (in_array((string) $return['vendor_accept_status'], array('accepted', 'rejected', 'partially_accepted'), true)) {
                return array(
                    'success' => true,
                    'message' => 'Vendor response is already recorded.',
                    'data' => array('return_no' => $return['return_no'])
                );
            }

            $returnId = (int) $return['id'];
            $brandId = (int) ($return['brand_id'] ?? 0);
            $systemUser = array('brand_id' => $brandId);
            $remarks = trim((string) ($options['remarks'] ?? ($options['note'] ?? '')));
            $isRepl = strtolower((string) ($return['return_type'] ?? '')) === 'replacement'
                || in_array(strtolower((string) ($return['expected_resolution'] ?? '')), array('replacement', 'repair'), true);
            $docs = new ProcurementReturnDocumentModel();
            $cnSave = array();
            $cnFile = isset($options['_cn_file']) ? $options['_cn_file'] : null;
            $evidenceFile = isset($options['_evidence_file']) ? $options['_evidence_file'] : ($file && $decision === 'rejected' ? $file : null);

            // Phase 4: strict rejection when dispute workflow enabled (portal path).
            if ($decision === 'rejected') {
                $disputeSvc = new \App\Services\procurement\ProcurementPrnDisputeService();
                $strict = $disputeSvc->validateRejection($brandId, $options, $evidenceFile);
                if (empty($strict['success'])) {
                    return array_merge($strict, array(
                        'data' => array('return_no' => $return['return_no'], 'needs_reject_form' => 1),
                    ));
                }
            }

            if ($decision === 'accepted') {
                // Acknowledgement is always required (replacement and return).
                if (!$file || !is_object($file) || !method_exists($file, 'isValid') || !$file->isValid()) {
                    return array(
                        'success' => false,
                        'message' => 'Please upload the acknowledgement PDF before accepting.',
                        'data' => array('return_no' => $return['return_no'], 'needs_upload' => 1),
                    );
                }
                $ackUpload = $docs->uploadAndLink($systemUser, array(
                    'brand_id' => $brandId,
                    'document_type' => 'vendor_acknowledgement',
                    'document_no' => (string) ($return['return_no'] ?? ('PRN-' . $returnId)) . '-ACK',
                    'entity_type' => 'purchase_return',
                    'entity_id' => $returnId,
                    'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                ), $file);
                if (empty($ackUpload['success'])) {
                    return array(
                        'success' => false,
                        'message' => (string) ($ackUpload['message'] ?? 'Unable to save acknowledgement document.'),
                        'data' => array('return_no' => $return['return_no'], 'needs_upload' => 1),
                    );
                }

                // Return also requires credit note (stored + sent to Finance with PRN).
                if (!$isRepl) {
                    if (!$cnFile || !is_object($cnFile) || !method_exists($cnFile, 'isValid') || !$cnFile->isValid()) {
                        return array(
                            'success' => false,
                            'message' => 'Please upload the credit note PDF for this return.',
                            'data' => array('return_no' => $return['return_no'], 'needs_upload' => 1),
                        );
                    }
                    $cnNo = trim((string) ($options['credit_note_no'] ?? ($options['cn_number'] ?? '')));
                    if ($cnNo === '') {
                        $cnNo = 'CN-' . (string) ($return['return_no'] ?? $returnId);
                    }
                    $cnUpload = $docs->uploadAndLink($systemUser, array(
                        'brand_id' => $brandId,
                        'document_type' => 'credit_note',
                        'document_no' => $cnNo,
                        'entity_type' => 'purchase_return',
                        'entity_id' => $returnId,
                        'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                    ), $cnFile);
                    if (empty($cnUpload['success'])) {
                        return array(
                            'success' => false,
                            'message' => (string) ($cnUpload['message'] ?? 'Unable to save credit note document.'),
                            'data' => array('return_no' => $return['return_no'], 'needs_upload' => 1),
                        );
                    }
                    $cnInput = array(
                        'credit_note_no' => $cnNo,
                        'credit_note_date' => trim((string) ($options['credit_note_date'] ?? ($options['cn_date'] ?? ''))) ?: date('Y-m-d'),
                        'amount' => $options['amount'] ?? ($options['total_credit_amount'] ?? ($return['return_value'] ?? 0)),
                        'remarks' => $remarks,
                        'document_path' => (string) ($cnUpload['data']['file_path'] ?? ''),
                        'document_original_name' => (string) ($cnUpload['data']['original_name'] ?? ''),
                    );
                    $cnSave = (new ProcurementReturnCaseModel())->saveCreditNote($systemUser, $returnId, $cnInput);
                    if (empty($cnSave['success'])) {
                        return array(
                            'success' => false,
                            'message' => (string) ($cnSave['message'] ?? 'Unable to record credit note.'),
                            'data' => array('return_no' => $return['return_no'], 'needs_upload' => 1),
                        );
                    }
                }
            }

            $now = $this->nowValue();
            $returnStatus = $decision === 'accepted' ? 'vendor_accepted' : 'vendor_rejected';
            $fieldMap = $this->vendorAcceptFieldMap($return, $decision);
            if ($decision === 'accepted') {
                $note = $remarks !== ''
                    ? $remarks
                    : ($isRepl
                        ? 'Accepted by vendor with acknowledgement document.'
                        : 'Accepted by vendor with acknowledgement and credit note.');
            } else {
                $note = $remarks !== '' ? $remarks : 'Rejected by vendor.';
            }

            $extraUpdate = array(
                'vendor_accept_note' => $note,
                'vendor_accepted_at' => $decision === 'accepted' ? $now : null,
                'vendor_responded_at' => $now,
                'updated_at' => $now,
            );
            if ($decision === 'accepted' && $isRepl) {
                $extraUpdate['replacement_ack_no'] = 'ACK-' . (string) ($return['return_no'] ?? $returnId);
                $extraUpdate['replacement_ack_date'] = date('Y-m-d');
                $extraUpdate['replacement_status'] = 'acknowledged';
                $extraUpdate['return_status'] = 'awaiting_replacement';
                $returnStatus = 'awaiting_replacement';
            }
            if ($decision === 'accepted' && !$isRepl) {
                $extraUpdate['credit_note_required'] = 1;
                $extraUpdate['expected_resolution'] = 'credit_note';
            }

            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', array_merge($fieldMap, $extraUpdate)));

            if ($decision === 'rejected') {
                try {
                    $disputeSvc = new \App\Services\procurement\ProcurementPrnDisputeService();
                    $freshForDispute = $this->returnById($returnId, $brandId);
                    $disputeResult = $disputeSvc->onVendorRejected(
                        $systemUser,
                        is_array($freshForDispute) ? $freshForDispute : $return,
                        $options,
                        $evidenceFile
                    );
                    if (isset($disputeResult['success']) && empty($disputeResult['success']) && empty($disputeResult['skipped'])) {
                        return $disputeResult;
                    }
                } catch (\Throwable $e) {
                    log_message('warning', 'PRN dispute portal onVendorRejected failed: ' . $e->getMessage());
                }
            }

            $this->updateOriginalErpRequest((int) $return['erp_request_id'], array(
                'procurement_status' => $returnStatus,
                'vendor_status' => $decision,
                'return_no' => $return['return_no'],
                'procurement_return_id' => $returnId,
                'vendor_responded_at' => $now
            ));

            try {
                if ($decision === 'accepted') {
                    $docs->syncReturnCaseDocuments($systemUser, $returnId, $isRepl ? 'replacement_ack' : 'vendor_ack');
                    if (!$isRepl) {
                        $docs->syncReturnCaseDocuments($systemUser, $returnId, 'credit_note');
                    }
                } else {
                    $docs->syncReturnCaseDocuments($systemUser, $returnId, 'prn');
                }
            } catch (\Throwable $e) {
            }

            $caps = $this->moduleCapsForUser($systemUser);
            $hasInv = !empty($caps['has_inventory']);
            $hasFin = !empty($caps['has_finance']);

            $inv = array('success' => true, 'message' => 'Skipped', 'data' => array('skipped' => 1));
            $fin = array();
            if ($decision === 'accepted' || ($decision === 'rejected' && $hasInv)) {
                // Accepted: store locally or send to Inventory. Rejected: ERP update only when Inventory is connected.
                $inv = $this->sendUpdatedPrnToInventory($systemUser, $returnId);
            }
            if ($decision === 'accepted' && !$isRepl) {
                // Store local finance note when Finance missing; real send only when connected.
                $fin = $this->sendPrnToFinanceSettlement($systemUser, $returnId, array(
                    'expected_resolution' => 'credit_note',
                    'credit_note_provided' => 1,
                    'credit_note_amount' => $options['amount'] ?? ($options['total_credit_amount'] ?? ($return['return_value'] ?? 0)),
                    'remarks' => $remarks,
                ));
            }

            $invLocal = !empty($inv['data']['local_only']) || !$hasInv;

            $message = 'PRN rejected.';
            if ($decision === 'accepted') {
                if ($isRepl) {
                    $message = $invLocal
                        ? 'PRN accepted. Acknowledgement stored in Procurement (Inventory not connected).'
                        : (!empty($inv['success'])
                            ? 'PRN accepted. Acknowledgement recorded. Sent to Inventory.'
                            : ('PRN accepted and acknowledgement recorded. Inventory: ' . (string) ($inv['message'] ?? 'pending')));
                } else {
                    $parts = array('PRN accepted. Acknowledgement and credit note recorded in vendor activity.');
                    if ($hasInv) {
                        $parts[] = !empty($inv['success']) ? 'Sent to Inventory.' : ('Inventory: ' . (string) ($inv['message'] ?? 'pending'));
                    } else {
                        $parts[] = 'Dispatch details stored in Procurement (Inventory not connected).';
                    }
                    if ($hasFin) {
                        $parts[] = !empty($fin['success']) ? 'Sent to Finance.' : ('Finance: ' . (string) ($fin['message'] ?? 'pending'));
                    } else {
                        $parts[] = 'Settlement recorded in Procurement (Finance not connected).';
                    }
                    $message = implode(' ', $parts);
                }
            } elseif ($hasInv && !empty($inv['success'])) {
                $message = 'PRN rejected. Updated PRN sent back to Inventory.';
            } elseif (!$hasInv) {
                $message = 'PRN rejected. Status stored in Procurement (Inventory not connected).';
            } else {
                $message = 'PRN rejected. Inventory handoff: ' . (string) ($inv['message'] ?? 'pending');
            }

            if ($decision === 'rejected') {
                try {
                    $disputeSvc = new \App\Services\procurement\ProcurementPrnDisputeService();
                    if ($disputeSvc->isEnabled($brandId)) {
                        $message = 'Vendor Rejected – Procurement Review Required';
                    }
                } catch (\Throwable $e) {
                }
            }

            return array(
                'success' => true,
                'message' => $message,
                'data' => array(
                    'return_no' => $return['return_no'],
                    'inventory' => $inv,
                    'finance' => $fin,
                    'credit_note' => $cnSave,
                )
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * Resolve / create an ERP request id for a PRN so Inventory handoff can proceed.
     * Order: existing return.erp_request_id → PO sourcing erp_request_id → create purchase_return_note request.
     */
    private function ensureReturnErpRequestId(array $return)
    {
        $returnId = (int) ($return['id'] ?? 0);
        $brandId = (int) ($return['brand_id'] ?? 0);
        $erpRequestId = (int) ($return['erp_request_id'] ?? 0);
        if ($erpRequestId > 0) {
            return array('erp_request_id' => $erpRequestId, 'created' => false);
        }

        $poId = (int) ($return['po_id'] ?? 0);
        if ($poId > 0) {
            try {
                $poBuilder = $this->db->table('proc_pm_purchase_orders')
                    ->select('id, sourcing_request_id, po_no, brand_id')
                    ->where('id', $poId);
                if ($brandId > 0) {
                    $poBuilder->where('brand_id', $brandId);
                }
                $po = $poBuilder->get(1)->getRowArray();
                if (!empty($po['brand_id']) && $brandId <= 0) {
                    $brandId = (int) $po['brand_id'];
                }
                $srId = (int) ($po['sourcing_request_id'] ?? 0);
                if ($srId > 0) {
                    $sr = $this->db->table('proc_pm_sourcing_requests')
                        ->select('erp_request_id, request_no')
                        ->where('id', $srId)
                        ->get(1)
                        ->getRowArray();
                    $erpRequestId = (int) ($sr['erp_request_id'] ?? 0);
                }
            } catch (\Throwable $e) {
            }
        }

        // If we only found the original purchase request, still bind the PRN to it for Inventory linkage.
        if ($erpRequestId > 0 && $returnId > 0) {
            try {
                $this->db->table('proc_pm_purchase_returns')->where('id', $returnId)->update($this->onlyColumns('proc_pm_purchase_returns', array(
                    'erp_request_id' => $erpRequestId,
                    'updated_at' => $this->nowValue(),
                )));
            } catch (\Throwable $e) {
            }
            return array('erp_request_id' => $erpRequestId, 'created' => false, 'source' => 'sourcing');
        }

        // Create a dedicated purchase-return ERP request for local PRNs.
        if (!$this->erpDb || $brandId <= 0 || $returnId <= 0) {
            return array('erp_request_id' => 0, 'created' => false);
        }

        try {
            $now = $this->nowValue();
            $prnNo = (string) ($return['return_no'] ?? ('PRN-' . $returnId));
            $payload = array(
                'source' => 'procurement_local_prn',
                'procurement_return_id' => $returnId,
                'prn_no' => $prnNo,
                'po_id' => $poId,
                'po_no' => (string) ($return['po_no'] ?? ''),
                'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                'return_type' => (string) ($return['return_type'] ?? ''),
                'grn_no' => (string) ($return['grn_no'] ?? ''),
            );
            $insert = $this->onlyColumns('erp_requests', array(
                'brand_id' => $brandId,
                'branch_id' => isset($return['branch_id']) ? (int) $return['branch_id'] : null,
                'request_no' => $prnNo,
                'request_title' => 'PRN ' . $prnNo . ' from Procurement',
                'request_type' => 'purchase_return_note',
                'source_module' => 'procurement',
                'target_module' => 'inventory',
                'status' => 'active',
                'request_status' => 'pending',
                'priority' => 'normal',
                'source_reference_no' => $prnNo,
                'target_reference_no' => (string) ($return['po_no'] ?? ''),
                'request_payload_json' => $this->encodeJson($payload),
                'created_at' => $now,
                'updated_at' => $now,
            ), true);
            if (!empty($insert)) {
                $this->erpDb->table('erp_requests')->insert($insert);
                $erpRequestId = (int) $this->erpDb->insertID();
            }
            if ($erpRequestId > 0) {
                $this->db->table('proc_pm_purchase_returns')->where('id', $returnId)->update($this->onlyColumns('proc_pm_purchase_returns', array(
                    'erp_request_id' => $erpRequestId,
                    'updated_at' => $now,
                )));
                try {
                    $this->erpDb->table('erp_module_integration_requests')->insert($this->onlyColumns('erp_module_integration_requests', array(
                        'request_id' => $erpRequestId,
                        'brand_id' => $brandId,
                        'source_module' => 'procurement',
                        'target_module' => 'inventory',
                        'request_key' => 'procurement.prn.sent_to_inventory',
                        'reference_type' => 'proc_pm_purchase_return',
                        'reference_id' => $returnId,
                        'request_status' => 'pending',
                        'request_json' => $this->encodeJson($payload),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ), true));
                } catch (\Throwable $e) {
                }
                return array('erp_request_id' => $erpRequestId, 'created' => true, 'source' => 'created');
            }
        } catch (\Throwable $e) {
        }

        return array('erp_request_id' => 0, 'created' => false);
    }

    private function acknowledgementDocumentsForReturn($returnId, $brandId = 0)
    {
        $docs = array();
        $returnId = (int) $returnId;
        if ($returnId <= 0) {
            return $docs;
        }
        try {
            $rows = $this->db->table('proc_pm_documents d')
                ->select('d.id, d.document_type, d.document_no, d.file_path, d.original_name, d.mime_type, d.file_size')
                ->join('proc_pm_document_links l', 'l.document_id = d.id', 'inner')
                ->where('l.entity_type', 'purchase_return')
                ->where('l.entity_id', $returnId)
                ->where('d.status', 'active')
                ->whereIn('d.document_type', array('vendor_acknowledgement', 'prn'))
                ->orderBy('d.id', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $docs[] = array(
                    'document_id' => (int) ($row['id'] ?? 0),
                    'document_type' => (string) ($row['document_type'] ?? ''),
                    'document_no' => (string) ($row['document_no'] ?? ''),
                    'file_path' => (string) ($row['file_path'] ?? ''),
                    'original_name' => (string) ($row['original_name'] ?? ''),
                    'mime_type' => (string) ($row['mime_type'] ?? ''),
                    'file_size' => (int) ($row['file_size'] ?? 0),
                );
            }
        } catch (\Throwable $e) {
        }
        return $docs;
    }

    private function creditNoteDocumentsForReturn($returnId, $brandId = 0)
    {
        $docs = array();
        $returnId = (int) $returnId;
        if ($returnId <= 0) {
            return $docs;
        }
        try {
            $rows = $this->db->table('proc_pm_documents d')
                ->select('d.id, d.document_type, d.document_no, d.file_path, d.original_name, d.mime_type, d.file_size')
                ->join('proc_pm_document_links l', 'l.document_id = d.id', 'inner')
                ->where('l.entity_type', 'purchase_return')
                ->where('l.entity_id', $returnId)
                ->where('d.status', 'active')
                ->where('d.document_type', 'credit_note')
                ->orderBy('d.id', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $docs[] = array(
                    'document_id' => (int) ($row['id'] ?? 0),
                    'document_type' => (string) ($row['document_type'] ?? ''),
                    'document_no' => (string) ($row['document_no'] ?? ''),
                    'file_path' => (string) ($row['file_path'] ?? ''),
                    'original_name' => (string) ($row['original_name'] ?? ''),
                    'mime_type' => (string) ($row['mime_type'] ?? ''),
                    'file_size' => (int) ($row['file_size'] ?? 0),
                );
            }
            // Also include CN rows that only have path stored on credit note table.
            $cnRows = $this->db->table('proc_pm_return_credit_notes')
                ->select('id, credit_note_no, document_path, document_original_name')
                ->where('return_id', $returnId)
                ->where('status', 'active')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
            foreach ($cnRows as $cn) {
                $path = trim((string) ($cn['document_path'] ?? ''));
                if ($path === '') {
                    continue;
                }
                $already = false;
                foreach ($docs as $d) {
                    if ((string) ($d['file_path'] ?? '') === $path) {
                        $already = true;
                        break;
                    }
                }
                if ($already) {
                    continue;
                }
                $docs[] = array(
                    'document_id' => 0,
                    'credit_note_id' => (int) ($cn['id'] ?? 0),
                    'document_type' => 'credit_note',
                    'document_no' => (string) ($cn['credit_note_no'] ?? ''),
                    'file_path' => $path,
                    'original_name' => (string) ($cn['document_original_name'] ?? basename($path)),
                    'mime_type' => '',
                    'file_size' => 0,
                );
            }
        } catch (\Throwable $e) {
        }
        return $docs;
    }

   public function sendUpdatedPrnToInventory($user, $returnId)
{
    try {
        $caps = $this->moduleCapsForUser($user);
        if (empty($caps['has_inventory'])) {
            // Proc-only / no Inventory bridge: authorize local dispatch tracking without ERP stock writes.
            $brandId = $this->brandId($user);
            $returnId = (int) $returnId;
            $return = $this->returnById($returnId, $brandId);
            if (!$return) {
                return array('success' => false, 'message' => 'PRN not found.');
            }
            if (strtolower((string) ($return['vendor_accept_status'] ?? '')) !== 'accepted'
                && strtolower((string) ($return['vendor_accept_status'] ?? '')) !== 'partially_accepted') {
                return array('success' => false, 'message' => 'Vendor must acknowledge before dispatch authorization.');
            }
            $now = $this->nowValue();
            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                    'return_status' => 'ready_for_dispatch',
                    'physical_return_status' => 'pending_dispatch',
                    'inventory_status' => 'dispatch_authorized_local',
                    'updated_at' => $now,
                )));
            return array(
                'success' => true,
                'message' => 'Dispatch authorized locally (Inventory module not connected). Record dispatch details when material leaves.',
                'data' => array('return_id' => $returnId, 'local_only' => 1),
            );
        }

        $returnId = (int) $returnId;

        $return = $this->returnById($returnId, null);

        if (!$return) {
            return array(
                'success' => false,
                'message' => 'PRN not found.'
            );
        }

        $erpRequestId = isset($return['erp_request_id']) ? (int) $return['erp_request_id'] : 0;
        if ($erpRequestId <= 0) {
            $ensured = $this->ensureReturnErpRequestId($return);
            $erpRequestId = (int) ($ensured['erp_request_id'] ?? 0);
            if ($erpRequestId > 0) {
                $return['erp_request_id'] = $erpRequestId;
            }
        }

        if ($erpRequestId <= 0) {
            return array(
                'success' => false,
                'message' => 'Original Inventory ERP request ID missing.'
            );
        }

        $vendorStatus = isset($return['vendor_accept_status'])
            ? strtolower((string) $return['vendor_accept_status'])
            : 'pending';

        if ($vendorStatus === 'pending') {
            return array(
                'success' => false,
                'message' => 'Vendor response is still pending.'
            );
        }

        $items = $this->returnItems($returnId);
        $now = $this->nowValue();
        $ackDocs = $this->acknowledgementDocumentsForReturn($returnId, (int) ($return['brand_id'] ?? 0));
        $cnDocs = $this->creditNoteDocumentsForReturn($returnId, (int) ($return['brand_id'] ?? 0));

        $poNo = isset($return['po_no']) ? (string) $return['po_no'] : '';
        $returnType = isset($return['return_type']) ? (string) $return['return_type'] : 'return_credit';

        $creditNoteInstruction = null;

        if ($returnType === 'return_credit' && $vendorStatus === 'accepted') {
            $creditNoteInstruction = array(
                'document_type' => 'supplier_credit_note_instruction',
                'document_title' => 'Supplier Credit Note / Return Refund Instruction',
                'prn_no' => isset($return['return_no']) ? $return['return_no'] : '',
                'po_no' => $poNo,
                'vendor_id' => isset($return['vendor_id']) ? (int) $return['vendor_id'] : 0,
                'vendor_name' => isset($return['vendor_name']) ? $return['vendor_name'] : '',
                'vendor_email' => isset($return['vendor_email']) ? $return['vendor_email'] : '',
                'return_value' => isset($return['return_value']) ? (float) $return['return_value'] : 0,
                'currency_code' => 'INR',
                'status' => 'vendor_accepted',
                'instruction' => 'Vendor accepted return/refund PRN. Inventory should process return dispatch and coordinate supplier credit note / refund with Finance.',
                'items' => $items,
                'created_at' => $now
            );
        }

        $responsePayload = array(
            'source_module' => 'procurement',
            'target_module' => 'inventory',
            'request_type' => 'purchase_return_note_update',
            'original_erp_request_id' => $erpRequestId,
            'procurement_return_id' => $returnId,
            'prn_no' => isset($return['return_no']) ? $return['return_no'] : '',
            'po_no' => $poNo,
            'vendor_id' => isset($return['vendor_id']) ? (int) $return['vendor_id'] : 0,
            'vendor_name' => isset($return['vendor_name']) ? $return['vendor_name'] : '',
            'vendor_email' => isset($return['vendor_email']) ? $return['vendor_email'] : '',
            'return_type' => $returnType,
            'vendor_status' => $vendorStatus,
            'procurement_status' => 'sent_back_to_inventory',
            'inventory_action_required' => true,
            'replacement_required' => $returnType === 'replacement' && $vendorStatus === 'accepted',
            'return_refund_required' => $returnType === 'return_credit' && $vendorStatus === 'accepted',
            'items' => $items,
            'documents' => array(
                'prn_update_document' => array(
                    'document_type' => 'procurement_prn_vendor_response',
                    'document_no' => isset($return['return_no']) ? $return['return_no'] : '',
                    'vendor_status' => $vendorStatus,
                    'generated_at' => $now
                ),
                'vendor_acknowledgement' => $ackDocs,
                'credit_notes' => $cnDocs,
                'supplier_credit_note_instruction' => $creditNoteInstruction
            ),
            'updated_at' => $now
        );

        /*
         * Correct bridge behavior:
         * Update the SAME erp_requests row created by Inventory.
         * Do NOT create another ERP request.
         */
        $this->erpDb->table('erp_requests')
            ->where('id', $erpRequestId)
            ->update($this->onlyColumns('erp_requests', array(
                'request_status' => 'completed',
                'approval_status' => $vendorStatus === 'accepted' ? 'approved' : 'rejected',
                'fulfillment_status' => 'sent_back_to_inventory',
                'response_payload_json' => $this->encodeJson($responsePayload),
                'updated_at' => $now
            ), true));

        $this->erpDb->table('erp_module_integration_requests')
            ->where('request_id', $erpRequestId)
            ->where('target_module', 'procurement')
            ->update($this->onlyColumns('erp_module_integration_requests', array(
                'request_status' => 'completed',
                'response_json' => $this->encodeJson($responsePayload),
                'processed_at' => $now
            ), true));

        /*
         * Local procurement status update only.
         * inventory_update_erp_request_id stores the SAME original ERP request ID.
         */
        $this->db->table('proc_pm_purchase_returns')
            ->where('id', $returnId)
            ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                'return_status' => 'sent_back_to_inventory',
                'inventory_status' => 'sent_back_to_inventory',
                'inventory_update_erp_request_id' => $erpRequestId,
                'sent_back_to_inventory_at' => $now,
                'updated_at' => $now
            )));

        return array(
            'success' => true,
            'message' => 'PRN status updated and sent back to Inventory through the same ERP request row.',
            'data' => array(
                'erp_request_id' => $erpRequestId,
                'return_id' => $returnId,
                'vendor_status' => $vendorStatus
            )
        );
    } catch (\Throwable $e) {
        return array(
            'success' => false,
            'message' => $e->getMessage()
        );
    }
}
    public function sendReturnRefundNoteToFinance($user, $returnId)
    {
        return $this->sendPrnToFinanceSettlement($user, $returnId);
    }

    public function sendPrnToFinanceSettlement($user, $returnId, array $options = array())
    {
        try {
            $caps = $this->moduleCapsForUser($user);
            if (empty($caps['has_finance'])) {
                $brandId = $this->brandId($user);
                $returnId = (int) $returnId;
                $return = $this->returnById($returnId, $brandId);
                if (!$return) {
                    return array('success' => false, 'message' => 'PRN not found.');
                }
                if (!$this->prnNeedsFinance($return)) {
                    return array('success' => true, 'message' => 'No financial adjustment required for this resolution.', 'data' => array('skipped' => 1));
                }
                $now = $this->nowValue();
                $this->db->table('proc_pm_purchase_returns')
                    ->where('id', $returnId)
                    ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                        'finance_send_status' => 'recorded_local',
                        'financial_settlement_status' => 'pending_local',
                        'return_status' => 'finance_settlement_pending',
                        'updated_at' => $now,
                    )));
                return array(
                    'success' => true,
                    'message' => 'Finance note recorded locally (Finance module not connected). Track credit note / refund in Procurement until Finance is available.',
                    'data' => array('return_id' => $returnId, 'local_only' => 1),
                );
            }

            $brandId = $this->brandId($user);
            $returnId = (int) $returnId;
            $return = $this->returnById($returnId, $brandId);

            if (!$return) {
                return array('success' => false, 'message' => 'PRN not found.');
            }

            $vendorStatus = strtolower(trim((string) ($return['vendor_accept_status'] ?? 'pending')));
            if (!in_array($vendorStatus, array('accepted', 'partially_accepted'), true)) {
                return array('success' => false, 'message' => 'Vendor must accept PRN before sending to Finance.');
            }

            $returnType = strtolower(trim((string) ($return['return_type'] ?? 'return_credit')));
            $resolution = strtolower(trim((string) ($return['expected_resolution'] ?? $options['expected_resolution'] ?? '')));
            if ($resolution === '') {
                $resolution = $returnType === 'replacement' ? 'replacement' : ($returnType === 'return_credit' ? 'credit_note' : 'refund');
            }

            if (!in_array($resolution, array('refund', 'credit_note', 'return_credit'), true)) {
                return array('success' => false, 'message' => 'Financial settlement is not required for this resolution type.');
            }

            $settlementType = $resolution === 'return_credit' ? 'credit_note' : $resolution;
            $erpRequestId = (int) ($return['erp_request_id'] ?? 0);
            $refundAmount = round((float) ($options['refund_amount'] ?? ($return['return_value'] ?? 0)), 2);
            $creditAmount = round((float) ($options['credit_note_amount'] ?? ($return['return_value'] ?? 0)), 2);
            $now = $this->nowValue();

            $settlementId = 0;
            try {
                $finance = \Config\Finance_Database::connect();
                // Base table may not exist yet on a fresh Finance DB — create it here so the
                // settlement is never silently dropped (Finance ensureSchema also creates it).
                $finance->query("CREATE TABLE IF NOT EXISTS finance_vendor_return_settlements (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    brand_id INT UNSIGNED NOT NULL DEFAULT 1,
                    procurement_return_id INT UNSIGNED NOT NULL,
                    inventory_return_erp_id INT UNSIGNED NULL,
                    erp_request_id INT UNSIGNED NULL,
                    vendor_id INT UNSIGNED NULL,
                    settlement_type VARCHAR(40) NOT NULL DEFAULT 'credit_note',
                    settlement_status VARCHAR(40) NOT NULL DEFAULT 'pending',
                    refund_amount DECIMAL(14,2) NULL,
                    credit_note_amount DECIMAL(14,2) NULL,
                    credit_note_no VARCHAR(120) NULL,
                    payment_reference_no VARCHAR(120) NULL,
                    settlement_date DATETIME NULL,
                    remarks VARCHAR(255) NULL,
                    finance_response_json LONGTEXT NULL,
                    created_at DATETIME NULL,
                    updated_at DATETIME NULL,
                    PRIMARY KEY (id),
                    KEY idx_fvrs_brand (brand_id, settlement_status),
                    KEY idx_fvrs_return (procurement_return_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                $escapedType = $finance->real_escape_string($settlementType);
                $existing = $finance->query(
                    "SELECT id FROM finance_vendor_return_settlements
                    WHERE brand_id = {$brandId}
                      AND procurement_return_id = {$returnId}
                      AND settlement_type = '{$escapedType}'
                      AND settlement_status IN ('pending','finance_review')
                    ORDER BY id DESC
                    LIMIT 1"
                );
                if ($existing && $existing->num_rows > 0) {
                    $settlementId = (int) ($existing->fetch_assoc()['id'] ?? 0);
                } else {
                    $finance->query("INSERT INTO finance_vendor_return_settlements
                    (brand_id, procurement_return_id, inventory_return_erp_id, erp_request_id, vendor_id, settlement_type, settlement_status, refund_amount, credit_note_amount, remarks, created_at, updated_at)
                    VALUES ({$brandId}, {$returnId}, " . ($erpRequestId > 0 ? $erpRequestId : 'NULL') . ", " . ($erpRequestId > 0 ? $erpRequestId : 'NULL') . ",
                    " . ((int) ($return['vendor_id'] ?? 0) ?: 'NULL') . ", '{$escapedType}', 'pending',
                    " . ($settlementType === 'refund' ? $refundAmount : 'NULL') . ", " . ($settlementType === 'credit_note' ? $creditAmount : 'NULL') . ",
                    '" . $finance->real_escape_string(trim((string) ($options['remarks'] ?? ''))) . "', '{$now}', '{$now}')");
                    $settlementId = (int) $finance->insert_id;
                }
            } catch (\Throwable $e) {
                log_message('error', 'Finance vendor return settlement insert failed for return ' . $returnId . ': ' . $e->getMessage());
            }

            $payload = array(
                'source_module' => 'procurement',
                'target_module' => 'finance',
                'request_type' => 'procurement_vendor_return_settlement',
                'request_key' => 'procurement.vendor_return.settlement_requested',
                'reference_type' => 'procurement_vendor_return',
                'reference_id' => $returnId,
                'amount' => $settlementType === 'refund' ? $refundAmount : $creditAmount,
                'currency_code' => 'INR',
                'procurement_return_id' => $returnId,
                'erp_request_id' => $erpRequestId,
                'finance_settlement_id' => $settlementId,
                'prn_no' => (string) ($return['return_no'] ?? ''),
                'return_type' => $returnType,
                'po_id' => (int) ($return['po_id'] ?? 0),
                'po_no' => (string) ($return['po_no'] ?? ''),
                'invoice_id' => (int) ($return['invoice_id'] ?? 0),
                'invoice_no' => '',
                'parent_request_no' => '',
                'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                'vendor_name' => (string) ($return['vendor_name'] ?? ''),
                'settlement_type' => $settlementType,
                'refund_amount' => $refundAmount,
                'credit_note_amount' => $creditAmount,
                'return_reason' => (string) ($return['return_reason'] ?? ''),
                'items' => $this->returnItems($returnId),
                'documents' => array(
                    'prn' => $this->acknowledgementDocumentsForReturn($returnId, $brandId),
                    'credit_notes' => $this->creditNoteDocumentsForReturn($returnId, $brandId),
                ),
                'package' => array(
                    'purchase_return' => array(
                        'return_id' => $returnId,
                        'return_no' => (string) ($return['return_no'] ?? ''),
                        'return_type' => $returnType,
                        'return_value' => (float) ($return['return_value'] ?? 0),
                    ),
                    'purchase_order' => array(
                        'po_id' => (int) ($return['po_id'] ?? 0),
                        'po_no' => (string) ($return['po_no'] ?? ''),
                    ),
                    'invoice' => array(
                        'invoice_id' => (int) ($return['invoice_id'] ?? 0),
                    ),
                    'dispatch_targets' => array('finance', 'inventory'),
                ),
                'sent_at' => $now,
            );

            if (!empty($return['invoice_id'])) {
                try {
                    $inv = $this->db->table('proc_pm_vendor_invoices')
                        ->select('invoice_no')
                        ->where('id', (int) $return['invoice_id'])
                        ->get(1)
                        ->getRowArray();
                    $payload['invoice_no'] = (string) ($inv['invoice_no'] ?? '');
                    $payload['package']['invoice']['invoice_no'] = $payload['invoice_no'];
                } catch (\Throwable $e) {
                }
            }

            if (!empty($return['po_id'])) {
                try {
                    $src = $this->db->table('proc_pm_purchase_orders po')
                        ->select('sr.request_no')
                        ->join('proc_pm_sourcing_requests sr', 'sr.id = po.sourcing_request_id', 'left')
                        ->where('po.id', (int) $return['po_id'])
                        ->get(1)
                        ->getRowArray();
                    $payload['parent_request_no'] = (string) ($src['request_no'] ?? '');
                    $payload['package']['parent_request_no'] = $payload['parent_request_no'];
                } catch (\Throwable $e) {
                }
            }

            if ($this->erpDb && $erpRequestId > 0) {
                $mirPayload = $this->encodeJson($payload);
                $existingMir = $this->erpDb->table('erp_module_integration_requests')
                    ->where('source_module', 'procurement')
                    ->where('target_module', 'finance')
                    ->where('reference_type', 'procurement_vendor_return')
                    ->where('reference_id', $returnId)
                    ->where('request_status !=', 'cancelled')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();

                if (empty($existingMir['id'])) {
                    $this->erpDb->table('erp_module_integration_requests')->insert($this->onlyColumns('erp_module_integration_requests', array(
                        'request_id' => $erpRequestId,
                        'brand_id' => $brandId,
                        'branch_id' => isset($return['branch_id']) && (int) $return['branch_id'] > 0 ? (int) $return['branch_id'] : null,
                        'source_module' => 'procurement',
                        'target_module' => 'finance',
                        'request_key' => 'procurement.vendor_return.settlement_requested',
                        'reference_type' => 'procurement_vendor_return',
                        'reference_id' => $returnId,
                        'request_status' => 'pending',
                        'payload_json' => $mirPayload,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ), true));
                } else {
                    $this->erpDb->table('erp_module_integration_requests')
                        ->where('id', (int) $existingMir['id'])
                        ->update($this->onlyColumns('erp_module_integration_requests', array(
                            'brand_id' => $brandId,
                            'request_key' => 'procurement.vendor_return.settlement_requested',
                            'request_status' => 'pending',
                            'payload_json' => $mirPayload,
                            'updated_at' => $now,
                        ), true));
                }
            }

            $financialStatus = $settlementType === 'refund' ? 'refund_pending' : 'credit_note_pending';
            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                    'finance_send_status' => 'sent',
                    'finance_sent_at' => $now,
                    'finance_settlement_id' => $settlementId > 0 ? $settlementId : null,
                    'financial_settlement_status' => $financialStatus,
                    'prn_status' => 'finance_settlement_pending',
                    'return_status' => 'finance_settlement_pending',
                    'updated_at' => $now,
                )));

            if ($erpRequestId > 0) {
                $this->updateOriginalErpRequest($erpRequestId, array(
                    'procurement_status' => 'finance_settlement_pending',
                    'procurement_return_id' => $returnId,
                    'return_no' => $return['return_no'] ?? '',
                    'financial_settlement_status' => $financialStatus,
                    'finance_settlement_id' => $settlementId,
                    'sent_to_finance_at' => $now,
                ));
            }

            return array(
                'success' => true,
                'message' => 'Refund / credit note request sent to Finance.',
                'data' => array(
                    'return_id' => $returnId,
                    'finance_settlement_id' => $settlementId,
                    'settlement_type' => $settlementType,
                ),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function recordVendorResponse($user, $returnId, array $input = array())
    {
        try {
            $brandId = $this->brandId($user);
            $returnId = (int) $returnId;
            $return = $this->returnById($returnId, $brandId);

            if (!$return) {
                return array('success' => false, 'message' => 'PRN not found.');
            }

            $decision = strtolower(trim((string) ($input['vendor_response_status'] ?? $input['decision'] ?? '')));
            if ($decision === 'partial') {
                $decision = 'partially_accepted';
            }
            if ($decision === 'more_info' || $decision === 'info_requested') {
                $decision = 'info_requested';
            }
            if (!in_array($decision, array('accepted', 'partially_accepted', 'rejected', 'info_requested'), true)) {
                return array('success' => false, 'message' => 'Vendor response must be accepted, partially accepted, rejected, or more information requested.');
            }

            // Phase 4: strict rejection requirements when dispute workflow enabled.
            if ($decision === 'rejected') {
                $disputeSvc = new \App\Services\procurement\ProcurementPrnDisputeService();
                $evidenceFile = isset($input['_document_file']) ? $input['_document_file'] : (isset($input['_evidence_file']) ? $input['_evidence_file'] : null);
                $strict = $disputeSvc->validateRejection($brandId, $input, $evidenceFile);
                if (empty($strict['success'])) {
                    return $strict;
                }
            }

            $resolution = strtolower(trim((string) ($input['vendor_resolution_type'] ?? $input['resolution'] ?? '')));
            $rmaNo = trim((string) ($input['vendor_rma_no'] ?? $input['rma_no'] ?? $input['vendor_reference'] ?? ''));
            $now = $this->nowValue();

            $earlyIsRepl = false;
            if ($resolution !== '') {
                $earlyIsRepl = in_array($resolution, array('replacement', 'repair'), true);
            } else {
                $earlyIsRepl = strtolower((string) ($return['return_type'] ?? '')) === 'replacement'
                    || in_array(strtolower((string) ($return['expected_resolution'] ?? '')), array('replacement', 'repair'), true);
            }
            if (in_array($decision, array('accepted', 'partially_accepted'), true)) {
                $docFilePre = isset($input['_document_file']) ? $input['_document_file'] : null;
                if (!$docFilePre || !is_object($docFilePre) || !method_exists($docFilePre, 'isValid') || !$docFilePre->isValid()) {
                    return array('success' => false, 'message' => 'Vendor acceptance requires an acknowledgement PDF / document upload.');
                }
            }

            if ($decision === 'accepted') {
                $returnStatus = 'vendor_accepted';
                $prnStatus = 'vendor_accepted';
                $vendorAcceptStatus = 'accepted';
            } elseif ($decision === 'partially_accepted') {
                $returnStatus = 'vendor_partially_accepted';
                $prnStatus = 'vendor_partially_accepted';
                $vendorAcceptStatus = 'partially_accepted';
            } elseif ($decision === 'info_requested') {
                $returnStatus = 'vendor_info_requested';
                $prnStatus = 'vendor_info_requested';
                $vendorAcceptStatus = 'info_requested';
            } else {
                $returnStatus = 'vendor_rejected';
                $prnStatus = 'disputed';
                $vendorAcceptStatus = 'rejected';
            }

            $returnType = $return['return_type'] ?? 'return_credit';
            if (in_array($decision, array('accepted', 'partially_accepted'), true) && $resolution !== '') {
                if (in_array($resolution, array('replacement', 'repair'), true)) {
                    $returnType = 'replacement';
                } elseif (in_array($resolution, array('refund'), true)) {
                    $returnType = 'return_credit';
                } elseif (in_array($resolution, array('credit_note', 'credit note'), true)) {
                    $returnType = 'return_credit';
                }
            }

            $fieldMap = $this->vendorAcceptFieldMap(array_merge($return, array(
                'return_type' => $returnType,
                'expected_resolution' => $resolution !== '' ? $resolution : ($return['expected_resolution'] ?? ''),
            )), in_array($decision, array('accepted', 'partially_accepted'), true) ? 'accepted' : ($decision === 'info_requested' ? 'pending' : 'rejected'));

            $responsePayload = array(
                'decision' => $decision,
                'resolution' => $resolution,
                'accepted_qty' => (float) ($input['accepted_qty'] ?? ($input['vendor_accepted_qty'] ?? 0)),
                'rejected_qty' => (float) ($input['rejected_qty'] ?? ($input['vendor_rejected_qty'] ?? 0)),
                'expected_action_date' => trim((string) ($input['expected_action_date'] ?? '')),
                'line_responses' => isset($input['line_responses']) ? $input['line_responses'] : null,
                'recorded_at' => $now,
            );

            $creditNoteRequired = 0;
            if ($decision === 'partially_accepted') {
                $creditNoteRequired = 1;
            }

            $update = array_merge($fieldMap, array(
                'vendor_accept_status' => $vendorAcceptStatus,
                'return_status' => $returnStatus,
                'prn_status' => $prnStatus,
                'vendor_accept_note' => trim((string) ($input['remarks'] ?? ($decision === 'accepted' ? 'Vendor accepted.' : ($decision === 'partially_accepted' ? 'Vendor partially accepted.' : ($decision === 'info_requested' ? 'Vendor requested more information.' : 'Vendor rejected claim.'))))),
                'vendor_accepted_at' => in_array($decision, array('accepted', 'partially_accepted'), true) ? $now : null,
                'vendor_responded_at' => $now,
                'return_type' => $returnType,
                'expected_resolution' => $resolution !== '' ? $resolution : null,
                'vendor_rma_no' => $rmaNo !== '' ? $rmaNo : null,
                'vendor_reference_no' => $rmaNo !== '' ? $rmaNo : null,
                'vendor_accepted_qty' => $responsePayload['accepted_qty'] > 0 ? $responsePayload['accepted_qty'] : null,
                'vendor_rejected_qty' => $responsePayload['rejected_qty'] > 0 ? $responsePayload['rejected_qty'] : null,
                'vendor_expected_action_date' => $responsePayload['expected_action_date'] !== '' ? $responsePayload['expected_action_date'] : null,
                'vendor_response_json' => $this->encodeJson($responsePayload),
                'credit_note_required' => $creditNoteRequired,
                'updated_at' => $now,
            ));

            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', $update));

            if ($decision === 'rejected') {
                try {
                    $disputeSvc = new \App\Services\procurement\ProcurementPrnDisputeService();
                    $evidenceFile = isset($input['_document_file']) ? $input['_document_file'] : (isset($input['_evidence_file']) ? $input['_evidence_file'] : null);
                    $freshForDispute = $this->returnById($returnId, $brandId);
                    $disputeResult = $disputeSvc->onVendorRejected($user, is_array($freshForDispute) ? $freshForDispute : $return, $input, $evidenceFile);
                    if (isset($disputeResult['success']) && empty($disputeResult['success']) && empty($disputeResult['skipped'])) {
                        return $disputeResult;
                    }
                } catch (\Throwable $e) {
                    log_message('warning', 'PRN dispute onVendorRejected failed: ' . $e->getMessage());
                }
            }

            $this->updateOriginalErpRequest((int) $return['erp_request_id'], array(
                'procurement_status' => $returnStatus,
                'vendor_status' => $decision,
                'vendor_resolution_type' => $resolution,
                'vendor_rma_no' => $rmaNo,
                'return_no' => $return['return_no'] ?? '',
                'procurement_return_id' => $returnId,
                'vendor_responded_at' => $now,
            ));

            $follow = array();
            if ($decision === 'accepted') {
                $isReplNow = $returnType === 'replacement'
                    || in_array($resolution, array('replacement', 'repair'), true);
                $attachCn = !empty($input['attach_credit_note'])
                    || !empty($input['credit_note_provided'])
                    || trim((string) ($input['credit_note_no'] ?? ($input['cn_number'] ?? ''))) !== '';

                // Always upload vendor acknowledgement document (replacement or return).
                $docFile = isset($input['_document_file']) ? $input['_document_file'] : null;
                if (!$docFile || !is_object($docFile) || !method_exists($docFile, 'isValid') || !$docFile->isValid()) {
                    return array('success' => false, 'message' => 'Vendor acceptance requires an acknowledgement PDF / document upload.');
                }
                try {
                    $upload = (new ProcurementReturnDocumentModel())->uploadAndLink($user, array(
                        'document_type' => 'vendor_acknowledgement',
                        'document_no' => (string) ($return['return_no'] ?? ('PRN-' . $returnId)) . '-ACK',
                        'entity_type' => 'purchase_return',
                        'entity_id' => $returnId,
                        'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                    ), $docFile);
                    if (empty($upload['success'])) {
                        return array('success' => false, 'message' => (string) ($upload['message'] ?? 'Unable to save acknowledgement document.'));
                    }
                } catch (\Throwable $e) {
                    return array('success' => false, 'message' => 'Unable to save acknowledgement document: ' . $e->getMessage());
                }

                if ($isReplNow) {
                    $ackNo = trim((string) ($input['vendor_reference'] ?? ($input['replacement_ack_no'] ?? '')));
                    if ($ackNo === '') {
                        $ackNo = 'ACK-' . (string) ($return['return_no'] ?? $returnId);
                    }
                    $this->db->table('proc_pm_purchase_returns')->where('id', $returnId)->update($this->onlyColumns('proc_pm_purchase_returns', array(
                        'replacement_ack_no' => $ackNo,
                        'replacement_ack_date' => date('Y-m-d'),
                        'replacement_expected_date' => trim((string) ($input['expected_delivery_date'] ?? ($input['expected_action_date'] ?? ''))) ?: null,
                        'replacement_status' => 'acknowledged',
                        'return_status' => 'awaiting_replacement',
                        'updated_at' => $now,
                    )));
                }

                // Optional credit note at acceptance (return path).
                if (!$isReplNow && $attachCn) {
                    $cnInput = array(
                        'credit_note_no' => trim((string) ($input['credit_note_no'] ?? ($input['cn_number'] ?? ''))),
                        'credit_note_date' => trim((string) ($input['credit_note_date'] ?? ($input['cn_date'] ?? ''))),
                        'amount' => $input['amount'] ?? ($input['total_credit_amount'] ?? 0),
                        'remarks' => trim((string) ($input['remarks'] ?? '')),
                    );
                    $cnFile = isset($input['_credit_note_file']) ? $input['_credit_note_file'] : null;
                    if ($cnFile && is_object($cnFile) && method_exists($cnFile, 'isValid') && $cnFile->isValid()) {
                        try {
                            $cnUpload = (new ProcurementReturnDocumentModel())->uploadAndLink($user, array(
                                'document_type' => 'credit_note',
                                'document_no' => $cnInput['credit_note_no'],
                                'entity_type' => 'purchase_return',
                                'entity_id' => $returnId,
                                'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                            ), $cnFile);
                            if (!empty($cnUpload['success']) && !empty($cnUpload['data']['file_path'])) {
                                $cnInput['document_path'] = $cnUpload['data']['file_path'];
                                $cnInput['document_original_name'] = (string) ($cnUpload['data']['original_name'] ?? '');
                            }
                        } catch (\Throwable $e) {
                        }
                    }
                    $cnSave = (new ProcurementReturnCaseModel())->saveCreditNote($user, $returnId, $cnInput);
                    if (empty($cnSave['success'])) {
                        return array('success' => false, 'message' => (string) ($cnSave['message'] ?? 'Unable to save credit note.'));
                    }
                }

                $follow = $this->advanceAfterVendorAcknowledgement($user, $returnId, array_merge($input, array(
                    'resolution' => $resolution !== '' ? $resolution : (string) ($return['expected_resolution'] ?? ''),
                    'credit_note_provided' => (!$isReplNow && $attachCn) ? 1 : 0,
                )));
            }

            try {
                (new ProcurementReturnCaseModel())->logEvent(
                    $user,
                    $returnId,
                    'prn_vendor_response',
                    'Vendor response: ' . $decision,
                    (string) ($update['vendor_accept_note'] ?? ''),
                    (string) ($return['return_status'] ?? ''),
                    $returnStatus
                );
            } catch (\Throwable $e) {
            }

            $message = 'Vendor acceptance recorded.';
            if (!empty($follow['message'])) {
                $message .= ' ' . $follow['message'];
            }

            try {
                $fresh = $this->returnById($returnId, $brandId);
                $isRepl = strtolower((string) ($fresh['return_type'] ?? '')) === 'replacement'
                    || in_array(strtolower((string) ($fresh['expected_resolution'] ?? '')), array('replacement', 'repair'), true);
                (new ProcurementReturnDocumentModel())->syncReturnCaseDocuments($user, $returnId, $isRepl ? 'replacement_ack' : 'vendor_ack');
            } catch (\Throwable $e) {
            }

            return array(
                'success' => true,
                'message' => $message,
                'data' => array(
                    'return_id' => $returnId,
                    'vendor_status' => $decision,
                    'follow_up' => $follow,
                ),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * After vendor acknowledgement:
     * - With Inventory: replacement inbound + PRN update to Inventory
     * - Without Inventory: store PRN / dispatch status locally only (no Inv/ERP handoff)
     * - With Finance + CN: settlement to Finance; without Finance: record locally
     */
    public function advanceAfterVendorAcknowledgement($user, $returnId, array $input = array())
    {
        $returnId = (int) $returnId;
        $return = $this->returnById($returnId, $this->brandId($user));
        if (!$return) {
            return array('success' => false, 'message' => 'Return not found.');
        }

        $caps = $this->moduleCapsForUser($user);
        $hasInv = !empty($caps['has_inventory']);
        $hasFin = !empty($caps['has_finance']);

        // A PRN that arrived through the ERP bridge is by definition Inventory-connected,
        // even if the module-caps lookup momentarily fails or reports manual mode.
        if (!$hasInv && (int) ($return['erp_request_id'] ?? 0) > 0) {
            $hasInv = true;
        }

        $resolution = strtolower(trim((string) ($input['resolution'] ?? ($input['vendor_resolution_type'] ?? ($return['expected_resolution'] ?? '')))));
        $timing = strtolower(trim((string) ($input['credit_timing'] ?? ($input['refund_timing'] ?? 'immediate'))));
        // immediate | after_receipt
        if (!in_array($timing, array('immediate', 'after_receipt'), true)) {
            $timing = 'immediate';
        }

        $isReplacement = in_array($resolution, array('replacement', 'repair'), true)
            || strtolower((string) ($return['return_type'] ?? '')) === 'replacement';
        $isRefund = in_array($resolution, array('refund'), true);
        $isCredit = in_array($resolution, array('credit_note', 'return_credit', 'credit note'), true)
            || (!$isReplacement && !$isRefund && strtolower((string) ($return['return_type'] ?? '')) === 'return_credit');

        $steps = array();
        $messages = array();

        if ($isReplacement) {
            if ($hasInv) {
                $repl = $this->createReplacementInboundFromPrn($user, $returnId);
                $steps['replacement'] = $repl;
                $messages[] = !empty($repl['success'])
                    ? 'Replacement path opened with Inventory.'
                    : ('Replacement: ' . (string) ($repl['message'] ?? 'pending'));

                $inv = $this->sendUpdatedPrnToInventory($user, $returnId);
                $steps['inventory'] = $inv;
                $messages[] = !empty($inv['success'])
                    ? 'PRN sent to Inventory for replacement handling.'
                    : ('Inventory: ' . (string) ($inv['message'] ?? 'pending'));
            } else {
                // Procurement-only / no Inventory: store status locally — do not open Inv inbound.
                $inv = $this->sendUpdatedPrnToInventory($user, $returnId);
                $steps['inventory'] = $inv;
                $messages[] = 'Replacement accepted. PRN and acknowledgement stored in Procurement (Inventory not connected).';
            }

            return array('success' => true, 'message' => implode(' ', $messages), 'data' => $steps);
        }

        // Return / credit / refund
        if ($isRefund && $timing === 'after_receipt') {
            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                    'financial_settlement_status' => $hasInv ? 'awaiting_inventory_credit_note' : 'pending_local',
                    'return_status' => 'ready_for_dispatch',
                    'physical_return_status' => 'pending_dispatch',
                    'updated_at' => $this->nowValue(),
                )));

            $inv = $this->sendUpdatedPrnToInventory($user, $returnId);
            $steps['inventory'] = $inv;
            $messages[] = $hasInv
                ? (!empty($inv['success'])
                    ? 'PRN sent to Inventory. Credit note / refund will be recorded after goods are received.'
                    : ('Inventory: ' . (string) ($inv['message'] ?? 'pending')))
                : 'PRN stored in Procurement. Record dispatch and credit note / refund locally (Inventory not connected).';

            return array('success' => true, 'message' => implode(' ', $messages), 'data' => $steps);
        }

        // Persist PRN outcome locally; ERP send only when Inventory is connected.
        $inv = $this->sendUpdatedPrnToInventory($user, $returnId);
        $steps['inventory'] = $inv;
        $messages[] = $hasInv
            ? (!empty($inv['success'])
                ? 'PRN sent to Inventory.'
                : ('Inventory: ' . (string) ($inv['message'] ?? 'pending')))
            : 'PRN stored in Procurement (Inventory not connected).';

        // Finance only when a credit note was (or is being) provided with acceptance.
        $cnProvided = !empty($input['credit_note_provided'])
            || !empty($input['attach_credit_note'])
            || trim((string) ($input['credit_note_no'] ?? ($input['cn_number'] ?? ''))) !== '';
        if (!$cnProvided) {
            try {
                $existingCn = $this->db->table('proc_pm_return_credit_notes')
                    ->where('return_id', $returnId)
                    ->where('status', 'active')
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();
                $cnProvided = !empty($existingCn);
            } catch (\Throwable $e) {
            }
        }

        // A refund is a cash settlement and does not require a supplier credit-note
        // document. Credit-note settlements still require the actual note/reference.
        if ($isRefund || ($isCredit && $cnProvided)) {
            $fin = $this->sendPrnToFinanceSettlement($user, $returnId, array(
                'expected_resolution' => $isRefund ? 'refund' : 'credit_note',
            ));
            $steps['finance'] = $fin;
            if ($hasFin) {
                $messages[] = !empty($fin['success'])
                    ? 'Credit note and PRN sent to Finance.'
                    : ('Finance: ' . (string) ($fin['message'] ?? 'pending'));
            } else {
                $messages[] = 'Credit note / settlement recorded in Procurement (Finance not connected).';
            }
        } elseif ($isCredit) {
            $messages[] = $hasInv
                ? 'No credit note attached — only PRN sent to Inventory.'
                : 'No credit note attached — PRN stored in Procurement only.';
        }

        return array('success' => true, 'message' => implode(' ', $messages), 'data' => $steps);
    }

    public function createReplacementInboundFromPrn($user, $returnId)
    {
        try {
            $brandId = $this->brandId($user);
            $returnId = (int) $returnId;
            $return = $this->returnById($returnId, $brandId);

            if (!$return) {
                return array('success' => false, 'message' => 'PRN not found.');
            }

            $caps = $this->moduleCapsForUser($user);
            // ERP-bridged PRNs are Inventory-connected regardless of a flaky caps lookup.
            $hasInv = !empty($caps['has_inventory']) || (int) ($return['erp_request_id'] ?? 0) > 0;
            if (!$hasInv) {
                return array(
                    'success' => true,
                    'message' => 'Replacement stored in Procurement only (Inventory not connected).',
                    'data' => array('local_only' => 1),
                );
            }

            if (strtolower((string) ($return['vendor_accept_status'] ?? '')) !== 'accepted') {
                return array('success' => false, 'message' => 'Vendor must accept replacement before creating inbound.');
            }

            if (!empty($return['inventory_replacement_erp_request_id'])) {
                return array(
                    'success' => true,
                    'message' => 'Replacement inbound already linked.',
                    'data' => array('replacement_inbound_id' => (int) $return['inventory_replacement_erp_request_id']),
                    'already_exists' => true,
                );
            }

            $poId = $this->resolvePoIdForReturn($brandId, $return);
            if ($poId <= 0) {
                return array('success' => false, 'message' => 'PO reference is required for replacement inbound.');
            }

            if (empty($return['po_id'])) {
                $poNo = trim((string) ($return['po_no'] ?? ''));
                if ($poNo === '' || $this->looksLikeInboundNo($poNo)) {
                    $payload = $this->decodeJson($return['inventory_payload_json'] ?? '');
                    if (is_array($payload)) {
                        $poNo = $this->resolvePrnPoNo($payload, array());
                    }
                }
                $update = array(
                    'po_id' => $poId,
                    'updated_at' => $this->nowValue(),
                );
                if ($poNo !== '' && !$this->looksLikeInboundNo($poNo)) {
                    $update['po_no'] = $poNo;
                }
                $this->db->table('proc_pm_purchase_returns')
                    ->where('id', $returnId)
                    ->update($this->onlyColumns('proc_pm_purchase_returns', $update));
            }

            $logisticsClass = '\\App\\Models\\Inventory\\InventoryLogisticsModel';
            $inbound = array();
            $inboundId = 0;
            $usedFallback = false;

            if (class_exists($logisticsClass)) {
                $logistics = new $logisticsClass();
                $inbound = $logistics->createReplacementInboundFromPrn(array(
                    'brand_id' => $brandId,
                    'branch_id' => (int) ($return['branch_id'] ?? 0),
                    'po_id' => $poId,
                    'vendor_id' => (int) ($return['vendor_id'] ?? 0),
                    'procurement_return_id' => $returnId,
                    'erp_request_id' => (int) ($return['erp_request_id'] ?? 0),
                    'inbound_delivery_id' => (int) ($return['inbound_delivery_id'] ?? 0),
                    'return_no' => (string) ($return['return_no'] ?? ''),
                ));

                $inboundId = (int) ($inbound['id'] ?? 0);

                if ($inboundId > 0 && empty($inbound['already_exists'])) {
                    try {
                        $logistics->seedReplacementReceivingLinesFromPrn($brandId, $inboundId, $returnId);
                    } catch (\Throwable $e) {
                        log_message('error', 'PRN replacement receiving seed failed: ' . $e->getMessage());
                    }
                }
            } else {
                $usedFallback = true;
                $inbound = $this->createReplacementInboundMirFallback($return, $poId, $brandId);
                $inboundId = (int) ($inbound['id'] ?? 0);
            }

            $now = $this->nowValue();

            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                    'inventory_replacement_erp_request_id' => $inboundId > 0 ? $inboundId : null,
                    'replacement_status' => 'expected',
                    'prn_status' => 'replacement_pending',
                    'return_status' => 'replacement_pending',
                    'updated_at' => $now,
                )));

            if ((int) ($return['erp_request_id'] ?? 0) > 0) {
                $this->updateOriginalErpRequest((int) $return['erp_request_id'], array(
                    'procurement_status' => 'replacement_pending',
                    'replacement_inbound_id' => $inboundId,
                    'replacement_inbound_no' => $inbound['delivery_no'] ?? ($inbound['mir_id'] ?? ''),
                    'procurement_return_id' => $returnId,
                    'replacement_dispatch_mode' => $usedFallback ? 'erp_mir_fallback' : 'inventory_logistics',
                ));
            }

            return array(
                'success' => true,
                'message' => !empty($inbound['already_exists'])
                    ? 'Replacement inbound already linked.'
                    : ($usedFallback
                        ? 'Replacement inbound notice sent to Inventory (MIR). Awaiting warehouse receipt of replacement goods.'
                        : 'Replacement inbound created.'),
                'data' => array_merge(is_array($inbound) ? $inbound : array(), array(
                    'next_action' => $this->resolvePrnNextAction(array_merge($return, array(
                        'inventory_replacement_erp_request_id' => $inboundId,
                        'replacement_status' => 'expected',
                        'vendor_accept_status' => 'accepted',
                    ))),
                    'fallback' => $usedFallback,
                )),
            );
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    /**
     * When Inventory logistics model is unavailable, still notify Inventory professionally via ERP MIR.
     */
    private function createReplacementInboundMirFallback(array $return, $poId, $brandId)
    {
        $returnId = (int) ($return['id'] ?? 0);
        $erpRequestId = (int) ($return['erp_request_id'] ?? 0);
        $items = $this->returnItems($returnId);
        $deliveryNo = 'RIN-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));

        $payload = array(
            'source_module' => 'procurement',
            'target_module' => 'inventory',
            'request_type' => 'procurement_prn_replacement_inbound',
            'prn_no' => (string) ($return['return_no'] ?? ''),
            'procurement_return_id' => $returnId,
            'po_id' => (int) $poId,
            'po_no' => (string) ($return['po_no'] ?? ''),
            'invoice_id' => (int) ($return['invoice_id'] ?? 0),
            'vendor_id' => (int) ($return['vendor_id'] ?? 0),
            'vendor_name' => (string) ($return['vendor_name'] ?? ''),
            'brand_id' => (int) $brandId,
            'replacement_status' => 'expected',
            'delivery_no' => $deliveryNo,
            'items' => $items,
            'package' => array(
                'purchase_return' => array(
                    'return_id' => $returnId,
                    'return_no' => (string) ($return['return_no'] ?? ''),
                    'return_type' => 'replacement',
                ),
                'dispatch_targets' => array('inventory'),
            ),
            'sent_at' => $this->nowValue(),
        );

        $mirId = 0;
        if ($this->erpDb) {
            $encoded = $this->encodeJson($payload);
            $existing = $this->erpDb->table('erp_module_integration_requests')
                ->select('id')
                ->where('source_module', 'procurement')
                ->where('target_module', 'inventory')
                ->where('reference_type', 'proc_pm_purchase_return')
                ->where('reference_id', $returnId)
                ->where('request_key', 'procurement.prn.replacement_inbound')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray();

            if (!empty($existing['id'])) {
                $mirId = (int) $existing['id'];
                $this->erpDb->table('erp_module_integration_requests')
                    ->where('id', $mirId)
                    ->update($this->onlyColumns('erp_module_integration_requests', array(
                        'request_status' => 'pending',
                        'payload_json' => $encoded,
                        'request_json' => $encoded,
                        'updated_at' => $this->nowValue(),
                    ), true));
            } else {
                $this->erpDb->table('erp_module_integration_requests')->insert($this->onlyColumns('erp_module_integration_requests', array(
                    'request_id' => $erpRequestId > 0 ? $erpRequestId : null,
                    'brand_id' => (int) $brandId,
                    'branch_id' => (int) ($return['branch_id'] ?? 0),
                    'source_module' => 'procurement',
                    'target_module' => 'inventory',
                    'request_key' => 'procurement.prn.replacement_inbound',
                    'reference_type' => 'proc_pm_purchase_return',
                    'reference_id' => $returnId,
                    'request_status' => 'pending',
                    'payload_json' => $encoded,
                    'request_json' => $encoded,
                    'created_at' => $this->nowValue(),
                    'updated_at' => $this->nowValue(),
                ), true));
                $mirId = (int) $this->erpDb->insertID();
            }
        }

        return array(
            'id' => $mirId > 0 ? $mirId : $returnId,
            'delivery_no' => $deliveryNo,
            'mir_id' => $mirId,
            'already_exists' => false,
            'fallback' => true,
        );
    }

    public function markReplacementInboundReceived($brandId, $procReturnId, $inboundDeliveryId)
    {
        $brandId = (int) $brandId;
        $procReturnId = (int) $procReturnId;
        $inboundDeliveryId = (int) $inboundDeliveryId;
        if ($brandId <= 0 || $procReturnId <= 0 || $inboundDeliveryId <= 0) {
            return array('success' => false, 'message' => 'Replacement inbound context is incomplete.');
        }

        $return = $this->returnById($procReturnId, $brandId);
        if (!$return) {
            return array('success' => false, 'message' => 'PRN not found.');
        }

        $now = $this->nowValue();
        $this->db->table('proc_pm_purchase_returns')
            ->where('id', $procReturnId)
            ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                'replacement_status' => 'received',
                'prn_status' => 'replacement_received',
                'return_status' => 'replacement_received',
                'inventory_replacement_erp_request_id' => $inboundDeliveryId,
                'updated_at' => $now,
            )));

        $erpRequestId = (int) ($return['erp_request_id'] ?? 0);
        if ($erpRequestId > 0) {
            $this->updateOriginalErpRequest($erpRequestId, array(
                'procurement_status' => 'replacement_received',
                'replacement_inbound_id' => $inboundDeliveryId,
                'replacement_received_at' => $now,
                'procurement_return_id' => $procReturnId,
            ));
        }

        return array(
            'success' => true,
            'message' => 'Replacement inbound marked received on PRN.',
            'data' => array('return_id' => $procReturnId, 'replacement_inbound_id' => $inboundDeliveryId),
        );
    }

    public function closePrn($user, $returnId, $note = '')
    {
        $return = $this->returnById($returnId, $this->brandId($user));

        if (!$return) {
            return array('success' => false, 'message' => 'PRN not found.');
        }

        $validation = $this->validatePrnClosure($return, $user);
        if (!$validation['can_close']) {
            return array('success' => false, 'message' => $validation['message']);
        }

        $now = $this->nowValue();

        $this->db->table('proc_pm_purchase_returns')
            ->where('id', (int) $returnId)
            ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                'return_status' => 'closed',
                'prn_status' => 'closed',
                'closure_note' => trim((string) $note),
                'closed_by_user_id' => $this->userId($user),
                'closed_at' => $now,
                'updated_at' => $now
            )));

        $erpRequestId = (int) ($return['erp_request_id'] ?? 0);
        if ($erpRequestId > 0) {
            $this->updateOriginalErpRequest($erpRequestId, array(
                'procurement_status' => 'closed',
                'prn_status' => 'closed',
                'closed_at' => $now,
            ));
        }

        return array('success' => true, 'message' => 'PRN closed.');
    }

    public function validatePrnClosure(array $return, $user = null)
    {
        $caps = is_array($user) ? $this->moduleCapsForUser($user) : array('has_inventory' => true, 'has_finance' => true);
        $hasInventory = !empty($caps['has_inventory']);
        $hasFinance = !empty($caps['has_finance']);

        $financial = strtolower(trim((string) ($return['financial_settlement_status'] ?? 'not_required')));
        $replacement = strtolower(trim((string) ($return['replacement_status'] ?? 'not_required')));
        $physical = strtolower(trim((string) ($return['physical_return_status'] ?? 'not_required')));
        $vendorStatus = strtolower(trim((string) ($return['vendor_accept_status'] ?? 'pending')));
        $prnStatus = strtolower(trim((string) ($return['prn_status'] ?? '')));
        $status = strtolower(trim((string) ($return['return_status'] ?? '')));

        if (in_array($status, array('rejected', 'cancelled'), true)) {
            return array('can_close' => false, 'message' => 'Rejected or cancelled returns do not use the close action.');
        }

        if (in_array($prnStatus, array('disputed', 'vendor_rejected'), true) || $vendorStatus === 'rejected') {
            return array('can_close' => false, 'message' => 'Cannot close disputed PRN without resolution.');
        }

        if ($vendorStatus === 'pending' && in_array($status, array('sent_to_vendor', 'approved', 'under_procurement_review'), true)) {
            return array('can_close' => false, 'message' => 'Cannot close PRN while vendor acknowledgement is pending.');
        }

        if ($hasFinance && in_array($financial, array('pending', 'sent_to_finance', 'finance_review', 'refund_pending', 'credit_note_pending', 'awaiting_inventory_credit_note', 'pending_local'), true)) {
            return array('can_close' => false, 'message' => 'Cannot close PRN with pending finance settlement.');
        }

        if (!$hasFinance && in_array($financial, array('awaiting_inventory_credit_note', 'pending', 'pending_local', 'refund_pending', 'credit_note_pending'), true)) {
            return array('can_close' => false, 'message' => 'Cannot close while credit note / refund is still pending.');
        }

        if ($this->prnIsReplacement($return) && in_array($replacement, array('pending', 'expected'), true)) {
            return array('can_close' => false, 'message' => 'Cannot close PRN with pending replacement.');
        }

        if ($hasInventory && in_array($physical, array('pending_dispatch', 'dispatched', 'in_transit'), true)) {
            return array('can_close' => false, 'message' => 'Cannot close PRN until physical return is complete or not required.');
        }

        if (!$hasInventory && in_array($physical, array('pending_dispatch', 'dispatched', 'in_transit'), true)) {
            $invStatus = strtolower(trim((string) ($return['inventory_status'] ?? '')));
            if ($invStatus !== 'dispatch_authorized_local' && $status !== 'ready_for_dispatch' && $status !== 'finance_settlement_pending') {
                return array('can_close' => false, 'message' => 'Complete vendor acknowledgement and resolution before closing.');
            }
        }

        return array('can_close' => true, 'message' => '');
    }

    /**
     * Returnable PO lines for the create-request picker (includes invoice link).
     */
    public function poItemsForReturn($user, $poId)
    {
        $brandId = $this->brandId($user);
        $poId = (int) $poId;
        if ($brandId <= 0 || $poId <= 0) {
            return array('success' => false, 'message' => 'Purchase order is required.', 'data' => array());
        }

        $po = $this->db->table('proc_pm_purchase_orders')
            ->where('id', $poId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($po)) {
            return array('success' => false, 'message' => 'Purchase order not found.', 'data' => array());
        }

        $invoice = array();
        try {
            $invoice = $this->db->table('proc_pm_vendor_invoices')
                ->select('id, invoice_no, invoice_date, total_amount, status')
                ->where('po_id', $poId)
                ->where('brand_id', $brandId)
                ->where('status !=', 'deleted')
                ->orderBy('id', 'DESC')
                ->get(1)
                ->getRowArray() ?: array();
        } catch (\Throwable $e) {
            $invoice = array();
        }

        $items = $this->db->table('proc_pm_purchase_order_items')
            ->where('po_id', $poId)
            ->orderBy('line_no', 'ASC')
            ->get()
            ->getResultArray();

        $alreadyReturned = array();
        try {
            $rows = $this->db->table('proc_pm_purchase_return_items ri')
                ->select('ri.po_item_id, SUM(ri.return_qty) AS returned_qty', false)
                ->join('proc_pm_purchase_returns r', 'r.id = ri.return_id', 'inner')
                ->where('r.brand_id', $brandId)
                ->where('r.po_id', $poId)
                ->where('r.status !=', 'deleted')
                ->whereNotIn('r.return_status', array('rejected', 'cancelled', 'deleted'))
                ->groupBy('ri.po_item_id')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $alreadyReturned[(int) ($row['po_item_id'] ?? 0)] = (float) ($row['returned_qty'] ?? 0);
            }
        } catch (\Throwable $e) {
        }

        $out = array();
        foreach ($items as $it) {
            $ordered = $this->numberValue($it['ordered_qty'] ?? ($it['qty'] ?? 0));
            $returned = (float) ($alreadyReturned[(int) ($it['id'] ?? 0)] ?? 0);
            $eligible = max(0, $ordered - $returned);
            $out[] = array(
                'po_item_id' => (int) ($it['id'] ?? 0),
                'line_no' => (int) ($it['line_no'] ?? 0),
                'item_code' => (string) ($it['item_code'] ?? ''),
                'item_name' => (string) ($it['item_name'] ?? ''),
                'uom' => (string) ($it['uom'] ?? 'Nos'),
                'ordered_qty' => $ordered,
                'already_returned_qty' => $returned,
                'eligible_qty' => $eligible,
                'unit_price' => $this->numberValue($it['unit_price'] ?? 0),
            );
        }

        return array(
            'success' => true,
            'message' => 'OK',
            'data' => array(
                'po' => array(
                    'id' => (int) $po['id'],
                    'po_no' => (string) ($po['po_no'] ?? ''),
                    'vendor_id' => (int) ($po['vendor_id'] ?? 0),
                    'vendor_name' => (string) ($po['vendor_name'] ?? ''),
                    'total_amount' => $this->numberValue($po['total_amount'] ?? 0),
                ),
                'invoice' => array(
                    'id' => (int) ($invoice['id'] ?? 0),
                    'invoice_no' => (string) ($invoice['invoice_no'] ?? ''),
                    'invoice_date' => (string) ($invoice['invoice_date'] ?? ''),
                    'total_amount' => $this->numberValue($invoice['total_amount'] ?? 0),
                ),
                'items' => $out,
            ),
        );
    }

    public function markVendorReceivedReturn($user, $returnId, array $input = array())
    {
        try {
            $brandId = $this->brandId($user);
            $returnId = (int) $returnId;
            $return = $this->returnById($returnId, $brandId);
            if (!$return) {
                return array('success' => false, 'message' => 'PRN not found.');
            }
            if (strtolower((string) ($return['vendor_accept_status'] ?? '')) !== 'accepted') {
                return array('success' => false, 'message' => 'Vendor must accept return before marking goods received.');
            }
            $now = $this->nowValue();
            $this->db->table('proc_pm_purchase_returns')
                ->where('id', $returnId)
                ->update($this->onlyColumns('proc_pm_purchase_returns', array(
                    'physical_return_status' => 'vendor_received',
                    'prn_status' => 'vendor_received',
                    'return_status' => 'vendor_received',
                    'updated_at' => $now,
                )));
            $this->updateOriginalErpRequest((int) $return['erp_request_id'], array(
                'procurement_status' => 'vendor_received',
                'physical_return_status' => 'vendor_received',
                'procurement_return_id' => $returnId,
                'vendor_received_at' => $now,
            ));
            return array('success' => true, 'message' => 'Vendor received return recorded.');
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => $e->getMessage());
        }
    }

    public function hasOpenPrnForPo($brandId, $poId)
    {
        $brandId = (int) $brandId;
        $poId = (int) $poId;
        if ($brandId <= 0 || $poId <= 0) {
            return false;
        }

        try {
            $row = $this->db->table('proc_pm_purchase_returns')
                ->where('brand_id', $brandId)
                ->where('po_id', $poId)
                ->where('status !=', 'deleted')
                ->whereNotIn('return_status', array('closed', 'cancelled'))
                ->get(1)
                ->getRowArray();

            return !empty($row['id']);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function syncStatus($user)
    {
        $brandId = $this->brandId($user);

        if ($brandId <= 0) {
            return array('success' => false, 'message' => 'Brand not found.');
        }

        $synced = 0;

        try {
            $rows = $this->db->table('proc_pm_purchase_returns')
                ->where('brand_id', (int) $brandId)
                ->where('status !=', 'deleted')
                ->where('erp_request_id IS NOT NULL', null, false)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $overlay = $this->applyErpReturnOverlay($row);
                $update = array();

                foreach (array('return_status', 'vendor_accept_status', 'inventory_status', 'finance_send_status') as $field) {
                    if (isset($overlay[$field]) && (string) $overlay[$field] !== (string) ($row[$field] ?? '')) {
                        $update[$field] = $overlay[$field];
                    }
                }

                if (!empty($update)) {
                    $update['updated_at'] = $this->nowValue();
                    $this->db->table('proc_pm_purchase_returns')
                        ->where('id', (int) $row['id'])
                        ->update($this->onlyColumns('proc_pm_purchase_returns', $update));
                    $synced++;
                }
            }
        } catch (\Throwable $e) {
            return array('success' => false, 'message' => 'PRN sync failed.');
        }

        return array(
            'success' => true,
            'message' => $synced > 0 ? ('PRN statuses synced from ERP (' . $synced . ' updated).') : 'PRN statuses are already up to date with ERP.'
        );
    }

    private function incomingReturnPendingInErp(array $row)
    {
        $integrationStatus = strtolower(trim((string) (isset($row['integration_status']) ? $row['integration_status'] : '')));
        $requestStatus = strtolower(trim((string) (isset($row['request_status']) ? $row['request_status'] : '')));
        $fulfillmentStatus = strtolower(trim((string) (isset($row['fulfillment_status']) ? $row['fulfillment_status'] : '')));

        $integrationResponse = $this->decodeJson(isset($row['integration_response_json']) ? $row['integration_response_json'] : '');
        $erpResponse = $this->decodeJson(isset($row['response_payload_json']) ? $row['response_payload_json'] : '');

        $procurementStatus = '';
        if (isset($integrationResponse['procurement_status'])) {
            $procurementStatus = strtolower(trim((string) $integrationResponse['procurement_status']));
        } elseif (isset($erpResponse['procurement_status'])) {
            $procurementStatus = strtolower(trim((string) $erpResponse['procurement_status']));
        }

        if (in_array($procurementStatus, array(
            'accepted', 'rejected', 'reviewed', 'closed', 'vendor_accepted',
            'replacement_pending', 'replacement_received', 'sent_to_vendor',
            'sent_back_to_inventory', 'finance_settlement_pending',
        ), true)) {
            return false;
        }

        if (in_array($integrationStatus, array('completed', 'approved', 'accepted', 'rejected', 'failed', 'cancelled'), true)) {
            return false;
        }

        if (in_array($requestStatus, array('completed', 'rejected', 'cancelled', 'closed'), true)) {
            return false;
        }

        if (in_array($fulfillmentStatus, array('sent_back_to_inventory', 'closed', 'rejected_by_procurement'), true)) {
            return false;
        }

        return true;
    }

    private function applyErpReturnOverlay(array $row)
    {
        $erpRequestId = (int) (isset($row['erp_request_id']) ? $row['erp_request_id'] : 0);
        $returnId = (int) (isset($row['id']) ? $row['id'] : 0);

        if ($erpRequestId <= 0 || !$this->erpDb) {
            return $row;
        }

        try {
            $erp = $this->erpDb->table('erp_requests')
                ->where('id', $erpRequestId)
                ->get(1)
                ->getRowArray();
        } catch (\Throwable $e) {
            return $row;
        }

        if (empty($erp)) {
            return $row;
        }

        $response = $this->decodeJson(isset($erp['response_payload_json']) ? $erp['response_payload_json'] : '');
        $fulfillment = strtolower(trim((string) (isset($erp['fulfillment_status']) ? $erp['fulfillment_status'] : '')));
        $requestStatus = strtolower(trim((string) (isset($erp['request_status']) ? $erp['request_status'] : '')));
        $procurementStatus = strtolower(trim((string) (isset($response['procurement_status']) ? $response['procurement_status'] : '')));

        $row['erp_request_status'] = $requestStatus;
        $row['erp_fulfillment_status'] = $fulfillment;
        $row['erp_procurement_status'] = $procurementStatus;

        // Only real vendor decisions from ERP/email may mark accept/reject.
        // fulfillment/procurement "sent_to_vendor" means mail was sent — still pending acknowledgement.
        if ($procurementStatus === 'vendor_accepted') {
            $row['return_status'] = 'vendor_accepted';
            $row['vendor_accept_status'] = 'accepted';
        } elseif ($procurementStatus === 'vendor_rejected' || $fulfillment === 'vendor_rejected') {
            $row['return_status'] = 'vendor_rejected';
            $row['vendor_accept_status'] = 'rejected';
        } elseif ($fulfillment === 'sent_to_vendor' || $procurementStatus === 'sent_to_vendor') {
            $localVendor = strtolower(trim((string) ($row['vendor_accept_status'] ?? 'pending')));
            if (!in_array($localVendor, array('accepted', 'rejected'), true)) {
                $row['vendor_accept_status'] = 'pending';
            }
            $localStatus = strtolower(trim((string) ($row['return_status'] ?? '')));
            if (!in_array($localStatus, array('vendor_accepted', 'vendor_rejected', 'closed', 'cancelled', 'rejected', 'sent_back_to_inventory', 'ready_for_dispatch', 'finance_settlement_pending', 'replacement_pending', 'replacement_received', 'material_dispatched'), true)) {
                $row['return_status'] = 'sent_to_vendor';
            }
        } elseif ($fulfillment === 'sent_back_to_inventory' || $requestStatus === 'completed') {
            $row['inventory_status'] = 'sent';
            $procPrnStatus = strtolower(trim((string) ($row['prn_status'] ?? '')));
            $procReturnStatus = strtolower(trim((string) ($row['return_status'] ?? '')));
            if ($procPrnStatus === 'closed' || in_array($procReturnStatus, array('closed', 'deleted'), true)) {
                $row['return_status'] = 'closed';
            }
        } elseif (in_array($procurementStatus, array('accepted', 'reviewed', 'processing'), true)) {
            $row['return_status'] = 'open';
        }

        if ($returnId > 0) {
            try {
                $mir = $this->erpDb->table('erp_module_integration_requests')
                    ->where('request_id', $erpRequestId)
                    ->where('source_module', 'procurement')
                    ->where('target_module', 'inventory')
                    ->where('reference_type', 'proc_pm_purchase_return')
                    ->where('reference_id', $returnId)
                    ->orderBy('id', 'DESC')
                    ->get(1)
                    ->getRowArray();

                if (!empty($mir['request_status'])) {
                    $mirStatus = strtolower((string) $mir['request_status']);

                    if (in_array($mirStatus, array('completed', 'sent', 'processed', 'accepted'), true)) {
                        $row['inventory_status'] = 'sent';
                    } elseif (in_array($mirStatus, array('failed', 'rejected'), true)) {
                        $row['inventory_status'] = 'failed';
                    }
                }
            } catch (\Throwable $e) {
            }
        }

        return $row;
    }

    private function returnById($returnId, $brandId = null)
    {
        $builder = $this->db->table('proc_pm_purchase_returns')
            ->where('id', (int) $returnId)
            ->where('status', 'active');

        if ($brandId !== null && (int) $brandId > 0) {
            $builder->where('brand_id', (int) $brandId);
        }

        return $builder->get(1)->getRowArray();
    }

    private function updateOriginalErpRequest($erpRequestId, $payload, $forceReject = false)
    {
        if ((int) $erpRequestId <= 0) {
            return;
        }

        $now = $this->nowValue();

        $procurementStatus = isset($payload['procurement_status'])
            ? (string) $payload['procurement_status']
            : 'processing';

        $requestStatus = 'processing';
        $approvalStatus = 'pending';

        if ($forceReject || $procurementStatus === 'rejected_by_procurement' || $procurementStatus === 'vendor_rejected') {
            $requestStatus = 'rejected';
            $approvalStatus = 'rejected';
        }

        if ($procurementStatus === 'vendor_accepted') {
            $requestStatus = 'processing';
            $approvalStatus = 'approved';
        }

        if ($procurementStatus === 'sent_back_to_inventory') {
            $requestStatus = 'completed';
            $approvalStatus = 'approved';
        }

        try {
            $this->erpDb->table('erp_requests')
                ->where('id', (int) $erpRequestId)
                ->update($this->onlyColumns('erp_requests', array(
                    'request_status' => $requestStatus,
                    'approval_status' => $approvalStatus,
                    'fulfillment_status' => $procurementStatus,
                    'response_payload_json' => $this->encodeJson($payload),
                    'updated_at' => $now
                ), true));
        } catch (\Throwable $e) {
        }

        try {
            // Only mirror status onto the ORIGINAL intake MIR (targeted at Procurement).
            // Never touch outbound MIRs (e.g. Finance settlement) still waiting to be consumed.
            $this->erpDb->table('erp_module_integration_requests')
                ->where('request_id', (int) $erpRequestId)
                ->where('target_module', 'procurement')
                ->update($this->onlyColumns('erp_module_integration_requests', array(
                    'request_status' => $requestStatus === 'rejected' ? 'rejected' : 'processing',
                    'response_json' => $this->encodeJson($payload),
                    'processed_at' => $now
                ), true));
        } catch (\Throwable $e) {
        }
    }
}