<?php

namespace App\Models\AssetManagement;

/**
 * Asset Management owned procurement engine.
 *
 * Ownership rule:
 * - Physical sourcing, RFQ, quotation, PO, receiving, warranty and return data lives in amserp_db.
 * - Digital procurement is Finance-first: approval, payment evidence, activation and renewal.
 * - Only explicit Finance handoffs are created in erp_db through AssetFinanceRequestModel.
 *
 * Supports physical and digital procurement in one workspace without mixing their workflows.
 */
class AmsProcurementModel extends AssetManagementBaseModel
{
    protected $table = 'amserp_procurements';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $allowedFields = array();

    /** Prevents recursive auto-sync when decorateFull → sync → findCase → decorateFull. */
    protected $financeAutoSyncRunning = false;

    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function meta(array $admin)
    {
        $cap = $this->financeCapability($admin);
        $hasFinance = !empty($cap['available']);
        return array(
            'has_finance' => $hasFinance,
            'finance_capability' => (string) ($cap['state'] ?? 'unknown'),
            'finance_unknown' => !empty($cap['unknown']),
            'ams_fallback_ok' => !empty($cap['ams_fallback_ok']),
            'approval_mode' => $hasFinance ? 'finance' : (!empty($cap['ams_fallback_ok']) ? 'ams_local' : 'unknown'),
            'asset_types' => array(
                array('value' => 'physical', 'label' => 'Physical asset'),
                array('value' => 'digital', 'label' => 'Digital asset'),
            ),
            'physical_categories' => array(
                'Computer & Laptop', 'Mobile & Tablet', 'Monitor & Display', 'Network Equipment',
                'Server & Storage', 'Printer & Scanner', 'Furniture', 'HVAC & Electrical',
                'Security & Access', 'Tools & Machinery', 'Vehicle & Mobility', 'Other Physical Asset',
            ),
            'digital_categories' => array(
                'SaaS Subscription', 'Productivity Software', 'Cloud Service', 'Developer Tool',
                'Security Software', 'Design & Creative', 'Communication & Collaboration',
                'Domain & SSL', 'Data & Analytics', 'License / Perpetual Software', 'Other Digital Asset',
            ),
            'currencies' => array('INR', 'USD', 'EUR', 'GBP', 'AED', 'SGD'),
            'sourcing_methods' => array(
                array('value' => 'competitive_rfq', 'label' => 'Competitive RFQ'),
            ),
            'payment_terms' => array(
                '100% after delivery', '100% advance', '50% advance / 50% after delivery',
                '30% advance / 70% after delivery', 'Net 15', 'Net 30', 'Net 45', 'Custom',
            ),
            'return_resolutions' => array(
                array('value' => 'replacement', 'label' => 'Replacement'),
                array('value' => 'refund', 'label' => 'Return & refund'),
            ),
            'prn_reason_codes' => array(
                array('value' => 'damaged_in_transit', 'label' => 'Damaged in transit'),
                array('value' => 'defective', 'label' => 'Defective / not working'),
                array('value' => 'wrong_item', 'label' => 'Wrong item supplied'),
                array('value' => 'specification_mismatch', 'label' => 'Specification mismatch'),
                array('value' => 'quality_failure', 'label' => 'Quality inspection failed'),
                array('value' => 'excess_quantity', 'label' => 'Excess quantity supplied'),
                array('value' => 'incomplete_delivery', 'label' => 'Incomplete / missing accessories'),
                array('value' => 'other', 'label' => 'Other documented reason'),
            ),
            'prn_condition_statuses' => array(
                array('value' => 'unopened', 'label' => 'Unopened'),
                array('value' => 'opened_uninstalled', 'label' => 'Opened, not installed'),
                array('value' => 'installed_defective', 'label' => 'Installed / tested, defective'),
                array('value' => 'damaged', 'label' => 'Physically damaged'),
                array('value' => 'incorrect', 'label' => 'Incorrect item / model'),
                array('value' => 'other', 'label' => 'Other'),
            ),
            'prn_quantity_bases' => array(
                array('value' => 'rejected', 'label' => 'Rejected during GRN inspection'),
                array('value' => 'accepted', 'label' => 'Accepted first, then returned'),
            ),
            'prn_commercial_references' => array(
                array('value' => 'quotation', 'label' => 'Selected quotation'),
                array('value' => 'purchase_order', 'label' => 'Purchase order'),
                array('value' => 'invoice', 'label' => 'Vendor invoice'),
            ),
            'warranty_types' => array('OEM Warranty', 'Vendor Warranty', 'Extended Warranty'),
        );
    }

    public function listCases(array $admin, array $filters = array())
    {
        $brandId = $this->brandId($admin);
        $flow = strtolower(trim((string) ($filters['flow'] ?? 'purchase')));
        if (!in_array($flow, array('purchase', 'return', 'renewal'), true)) {
            $flow = 'purchase';
        }
        if ($flow === 'renewal') {
            return array(
                'items' => array(),
                'summary' => array('total' => 0),
                'flow' => 'purchase',
                'deprecated' => true,
                'canonical_workflow' => 'renewal_request',
                'redirect' => 'renewal-and-repairs',
                'message' => 'Digital renewals are managed in Repairs & Renewals.',
            );
        }
        $builder = $this->db->table('amserp_procurements p')
            ->select('p.*')
            ->where('p.brand_id', $brandId)
            ->where('p.deleted', 0);

        $type = strtolower(trim((string) ($filters['asset_type'] ?? '')));
        if ($flow === 'return') {
            $type = 'physical';
        }
        if (in_array($type, array('physical', 'digital'), true)) {
            $builder->where('p.asset_type', $type);
        }
        $status = trim((string) ($filters['status'] ?? ''));
        if ($status !== '' && $flow === 'purchase') {
            $builder->where('p.status', $status);
        }
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('p.procurement_no', $search)
                ->orLike('p.product_name', $search)
                ->orLike('p.category', $search)
                ->orLike('p.source_request_no', $search)
                ->groupEnd();
        }

        $rows = $builder->orderBy('p.updated_at', 'DESC')->orderBy('p.id', 'DESC')->get(250)->getResultArray();
        $rows = $this->syncPendingFinanceForList($rows, $admin);
        $items = array_map(array($this, 'decorateCase'), $rows);

        if ($flow === 'return') {
            $caseIds = array_map(function ($item) {
                return (int) ($item['id'] ?? 0);
            }, $items);
            $metrics = $this->returnMetricsForCases($caseIds);
            $eligible = array();
            foreach ($items as $item) {
                $metric = $metrics[(int) $item['id']] ?? $this->emptyReturnMetrics();
                $item['return_metrics'] = $metric;
                if ((int) $metric['grn_count'] <= 0 && (int) $metric['prn_total'] <= 0) {
                    continue;
                }
                $matches = $status === ''
                    || ($status === 'eligible' && (int) $metric['grn_count'] > 0 && (int) $metric['prn_total'] === 0)
                    || ($status === 'open' && (int) $metric['open_prns'] > 0)
                    || ($status === 'replacement_pending' && (int) $metric['replacement_pending'] > 0)
                    || ($status === 'overdue' && (int) $metric['overdue'] > 0)
                    || ($status === 'resolved' && (int) $metric['prn_total'] > 0 && (int) $metric['open_prns'] === 0);
                if ($matches) {
                    $eligible[] = $item;
                }
            }
            $summary = array(
                'total' => count($eligible),
                'prn_total' => 0,
                'open_prns' => 0,
                'replacement_pending' => 0,
                'overdue' => 0,
                'resolved' => 0,
            );
            foreach ($eligible as $item) {
                $metric = $item['return_metrics'];
                $summary['prn_total'] += (int) $metric['prn_total'];
                $summary['open_prns'] += (int) $metric['open_prns'];
                $summary['replacement_pending'] += (int) $metric['replacement_pending'];
                $summary['overdue'] += (int) $metric['overdue'];
                $summary['resolved'] += (int) $metric['resolved'];
            }
            return array('items' => $eligible, 'summary' => $summary, 'flow' => 'return');
        }

        if ($type === 'digital') {
            $summary = array('total'=>count($items),'draft'=>0,'finance'=>0,'approved'=>0,'active'=>0,'completed'=>0);
            foreach ($items as $item) {
                $statusValue = (string) ($item['status'] ?? 'draft');
                if (in_array($statusValue, array('draft','finance_rejected'), true)) $summary['draft']++;
                if ($statusValue === 'finance_review') $summary['finance']++;
                if (in_array($statusValue, array('finance_approved','activation_pending'), true)) $summary['approved']++;
                if ($statusValue === 'digital_active') $summary['active']++;
                if ($statusValue === 'completed') $summary['completed']++;
            }
            return array('items'=>$items,'summary'=>$summary,'flow'=>'purchase');
        }

        $summary = array(
            'total' => count($items),
            'draft' => 0,
            'sourcing' => 0,
            'finance' => 0,
            'orders' => 0,
            'receiving' => 0,
            'completed' => 0,
        );
        foreach ($items as $item) {
            $statusValue = (string) ($item['status'] ?? 'draft');
            if ($statusValue === 'draft') {
                $summary['draft']++;
            }
            if (in_array($statusValue, array('vendors_added','rfq_open','quotation_review','quote_selected','finance_rejected'), true)) {
                $summary['sourcing']++;
            }
            if (in_array($statusValue, array('finance_review','payment_review','refund_review'), true)) {
                $summary['finance']++;
            }
            if (in_array($statusValue, array('finance_approved','po_draft','po_sent','po_accepted','po_rejected','advance_payment_pending'), true)) {
                $summary['orders']++;
            }
            if (in_array($statusValue, array('delivery_pending','partially_received','received','final_payment_pending','activation_pending','digital_active'), true)) {
                $summary['receiving']++;
            }
            if ($statusValue === 'completed') {
                $summary['completed']++;
            }
        }

        return array('items' => $items, 'summary' => $summary, 'flow' => 'purchase');
    }

    public function findCase($id, array $admin)
    {
        $row = $this->db->table('amserp_procurements')
            ->where('id', (int) $id)
            ->where('brand_id', $this->brandId($admin))
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        return $row ? $this->decorateFull($row, $admin) : null;
    }

    public function createFromRequest(array $requestRow, array $admin)
    {
        $requestId = (int) ($requestRow['id'] ?? 0);
        if ($requestId > 0) {
            $existing = $this->db->table('amserp_procurements')
                ->where('brand_id', $this->brandId($admin))
                ->where('source_request_id', $requestId)
                ->where('deleted', 0)
                ->orderBy('id', 'DESC')->get(1)->getRowArray();
            if ($existing) {
                return $this->decorateFull($existing, $admin);
            }
        }

        $payload = is_array($requestRow['request_payload'] ?? null)
            ? $requestRow['request_payload']
            : json_decode((string) ($requestRow['request_payload_json'] ?? ''), true);
        if (!is_array($payload)) {
            $payload = array();
        }
        $assetType = strtolower((string) ($requestRow['asset_type'] ?? $payload['asset_type'] ?? 'physical'));
        if (!in_array($assetType, array('physical', 'digital'), true)) {
            $assetType = strpos(strtolower((string) ($requestRow['request_category'] ?? '')), 'digital') !== false ? 'digital' : 'physical';
        }
        $delivery = trim((string) (
            $payload['delivery_address']
            ?? $payload['full_address']
            ?? $payload['shared_full_address']
            ?? $payload['usage_location']
            ?? $requestRow['usage_location']
            ?? ''
        ));
        if ($delivery === '') {
            $parts = array_filter(array(
                trim((string) ($payload['shared_building'] ?? '')),
                trim((string) ($payload['shared_floor'] ?? '')),
                trim((string) ($payload['shared_room'] ?? '')),
                trim((string) ($payload['shared_location'] ?? '')),
                trim((string) ($requestRow['department_name'] ?? $payload['shared_department'] ?? '')),
            ));
            $delivery = implode(', ', $parts);
        }

        return $this->createManual($admin, array(
            'asset_type' => $assetType,
            'source_type' => 'asset_request',
            'source_request_id' => $requestId,
            'source_request_no' => (string) ($requestRow['request_no'] ?? ''),
            'product_name' => (string) ($requestRow['asset_name'] ?? $payload['asset_name'] ?? ''),
            'category' => (string) ($requestRow['asset_category'] ?? $payload['asset_category'] ?? ''),
            'subcategory' => (string) ($requestRow['asset_category'] ?? $payload['asset_category'] ?? ''),
            'specifications' => (string) ($requestRow['asset_details'] ?? $payload['asset_details'] ?? $payload['requirements'] ?? $payload['specifications'] ?? $requestRow['asset_name'] ?? ''),
            'quantity' => (int) ($requestRow['quantity'] ?? $payload['quantity'] ?? 1),
            'seat_count' => (int) ($requestRow['quantity'] ?? $payload['quantity'] ?? 1),
            'delivery_address' => $delivery,
            'delivery_contact' => (string) ($payload['delivery_contact'] ?? ''),
            'department_id' => (int) ($requestRow['department_id'] ?? 0),
            'department_name' => (string) ($requestRow['department_name'] ?? ''),
            'requester_user_id' => (int) ($requestRow['requester_user_id'] ?? $requestRow['requested_by_user_id'] ?? 0),
            'requester_name' => (string) ($requestRow['requester_name'] ?? ''),
            'required_by' => (string) ($requestRow['required_by'] ?? $payload['needed_by_date'] ?? ''),
            'business_reason' => (string) ($requestRow['business_justification'] ?? $payload['purpose'] ?? ''),
            'sourcing_method' => $assetType === 'digital' ? 'finance_direct' : 'competitive_rfq',
        ));
    }

    public function createManual(array $admin, array $input)
    {
        $brandId = $this->brandId($admin);
        $type = strtolower(trim((string) ($input['asset_type'] ?? 'physical')));
        if (!in_array($type, array('physical', 'digital'), true)) {
            throw new \InvalidArgumentException('Choose Physical or Digital asset procurement.');
        }
        $product = $this->clean($input['product_name'] ?? $input['asset_name'] ?? '', 220);
        if ($product === '') {
            throw new \InvalidArgumentException('Product / service name is required.');
        }
        $category = $this->normalizeProcurementCategory(
            $type,
            $this->clean($input['category'] ?? $input['asset_category'] ?? '', 160),
            $admin
        );
        if ($category === '') {
            throw new \InvalidArgumentException('Category is required.');
        }
        $method = $type === 'digital' ? 'finance_direct' : 'competitive_rfq';
        $sourceType = $this->clean($input['source_type'] ?? 'admin', 30) ?: 'admin';
        $specifications = trim((string) ($input['specifications'] ?? ''));
        if ($specifications === '' && $sourceType === 'admin') {
            throw new \InvalidArgumentException($type === 'digital'
                ? 'License / service requirements are required for digital procurement.'
                : 'Technical specifications are required for physical procurement.');
        }
        $deliveryAddress = trim((string) ($input['delivery_address'] ?? ''));
        if ($type === 'physical' && $deliveryAddress === '') {
            if ($sourceType === 'asset_request') {
                $deliveryAddress = 'As specified on the asset request';
            } else {
                throw new \InvalidArgumentException('Delivery address is required for physical procurement.');
            }
        }
        if ($type === 'digital' && $sourceType === 'admin' && trim((string) ($input['digital_billing_cycle'] ?? '')) === '') {
            throw new \InvalidArgumentException('Billing cycle is required for digital procurement.');
        }
        if ($type === 'digital' && $sourceType === 'admin' && trim((string) ($input['digital_plan_name'] ?? '')) === '') {
            throw new \InvalidArgumentException('Plan / tier is required for digital procurement.');
        }
        $digitalAdminEmail = strtolower($this->clean($input['digital_admin_email'] ?? '', 180));
        if ($type === 'digital' && $sourceType === 'admin' && ($digitalAdminEmail === '' || !filter_var($digitalAdminEmail, FILTER_VALIDATE_EMAIL))) {
            throw new \InvalidArgumentException('A valid admin / billing mailbox is required for digital procurement.');
        }
        if ($type === 'digital' && in_array($sourceType, array('admin','renewal'), true) && max(0, (float) ($input['budget_amount'] ?? 0)) <= 0) {
            throw new \InvalidArgumentException('Expected plan amount must be greater than zero.');
        }
        $billingCycle = strtolower(trim((string) ($input['digital_billing_cycle'] ?? '')));
        if ($type === 'digital'
            && $sourceType === 'admin'
            && $billingCycle !== 'one-time / perpetual'
            && !$this->dateOrNull($input['digital_renewal_date'] ?? '')
        ) {
            throw new \InvalidArgumentException('Expected plan end date is required for a renewable Digital Asset.');
        }

        $now = date('Y-m-d H:i:s');
        $no = $this->nextNumber('amserp_procurements', 'procurement_no', 'PRC-' . date('Ym') . '-', $brandId);
        $qty = max(1, (int) ($input['quantity'] ?? 1));
        $seatCount = max(1, (int) ($input['seat_count'] ?? $qty));

        $row = array(
            'brand_id' => $brandId,
            'procurement_no' => $no,
            'asset_type' => $type,
            'sourcing_method' => $method,
            'source_type' => $sourceType,
            'source_request_id' => (int) ($input['source_request_id'] ?? 0) ?: null,
            'source_request_no' => $this->clean($input['source_request_no'] ?? '', 80) ?: null,
            'product_name' => $product,
            'category' => $category,
            'subcategory' => $this->clean($input['subcategory'] ?? '', 160) ?: null,
            'manufacturer' => $this->clean($input['manufacturer'] ?? '', 160) ?: null,
            'model_name' => $this->clean($input['model_name'] ?? '', 160) ?: null,
            'specifications' => $specifications,
            'quantity' => $type === 'physical' ? $qty : 1,
            'seat_count' => $type === 'digital' ? $seatCount : null,
            'currency' => $this->clean($input['currency'] ?? 'INR', 10) ?: 'INR',
            'budget_amount' => max(0, (float) ($input['budget_amount'] ?? 0)),
            'required_by' => $this->dateOrNull($input['required_by'] ?? ''),
            'delivery_address' => $type === 'physical' ? $deliveryAddress : null,
            'delivery_contact' => $this->clean($input['delivery_contact'] ?? '', 180) ?: null,
            'billing_entity' => $this->clean($input['billing_entity'] ?? '', 220) ?: null,
            'department_id' => (int) ($input['department_id'] ?? $admin['department_id'] ?? 0) ?: null,
            'department_name' => $this->clean($input['department_name'] ?? $admin['department_name'] ?? '', 160) ?: null,
            'requester_user_id' => (int) ($input['requester_user_id'] ?? 0) ?: null,
            'requester_name' => $this->clean($input['requester_name'] ?? '', 180) ?: null,
            'business_reason' => trim((string) ($input['business_reason'] ?? $input['notes'] ?? '')),
            'digital_plan_name' => $type === 'digital' ? ($this->clean($input['digital_plan_name'] ?? '', 180) ?: null) : null,
            'digital_admin_email' => $type === 'digital' ? ($digitalAdminEmail ?: null) : null,
            'digital_billing_cycle' => $type === 'digital' ? ($this->clean($input['digital_billing_cycle'] ?? '', 40) ?: null) : null,
            'digital_renewal_date' => $type === 'digital' ? $this->dateOrNull($input['digital_renewal_date'] ?? '') : null,
            'auto_renew' => $type === 'digital'
                && strtolower(trim((string) ($input['digital_billing_cycle'] ?? ''))) !== 'one-time / perpetual'
                ? (!empty($input['auto_renew']) ? 1 : 0)
                : 0,
            'status' => 'draft',
            'stage' => 'requirement',
            'created_by_user_id' => $this->actorId($admin),
            'created_by_name' => $this->actorName($admin),
            'created_at' => $now,
            'updated_at' => $now,
            'deleted' => 0,
        );

        $this->db->table('amserp_procurements')->insert($row);
        $id = (int) $this->db->insertID();
        $this->logEvent($brandId, $id, 'procurement.created', 'draft', $admin, array('asset_type' => $type, 'sourcing_method' => $method));

        if (!empty($row['source_request_id'])) {
            try {
                $requestModel = new AssetRequestModel();
                $request = $requestModel->findForAdmin((int) $row['source_request_id'], $admin);
                if ($request) {
                    $requestModel->linkProcurementCase($request, $admin, $id, $no);
                }
            } catch (\Throwable $e) {
                log_message('error', 'AMS procurement request link failed: {m}', array('m' => $e->getMessage()));
            }
        }

        return $this->findCase($id, $admin);
    }

    public function updateDetails($id, array $admin, array $input)
    {
        $case = $this->requireCase($id, $admin);
        if (in_array($case['status'], array('completed','cancelled'), true)) {
            throw new \RuntimeException('Closed procurement cases cannot be edited.');
        }
        $allowed = array('draft','vendors_added','rfq_open','quotation_review','quote_selected','finance_rejected');
        if (!in_array($case['status'], $allowed, true)) {
            throw new \RuntimeException('Core requirement details are locked after Finance approval.');
        }
        $type = (string) $case['asset_type'];
        $category = $this->normalizeProcurementCategory(
            $type,
            $this->clean($input['category'] ?? $case['category'], 160),
            $admin
        );
        $specifications = trim((string) ($input['specifications'] ?? $case['specifications']));
        if ($specifications === '') {
            throw new \InvalidArgumentException($type === 'digital'
                ? 'License / service requirements are required.'
                : 'Technical specifications are required.');
        }
        $method = $type === 'digital' ? 'finance_direct' : 'competitive_rfq';
        $currency = strtoupper($this->clean($input['currency'] ?? $case['currency'], 10));
        if ($currency === '') {
            $currency = 'INR';
        }
        $data = array(
            'product_name' => $this->clean($input['product_name'] ?? $case['product_name'], 220),
            'category' => $category,
            'subcategory' => $this->clean($input['subcategory'] ?? $case['subcategory'], 160) ?: null,
            'manufacturer' => $this->clean($input['manufacturer'] ?? $case['manufacturer'], 160) ?: null,
            'model_name' => $this->clean($input['model_name'] ?? $case['model_name'], 160) ?: null,
            'specifications' => $specifications,
            'sourcing_method' => $method,
            'currency' => $currency,
            'budget_amount' => max(0, (float) ($input['budget_amount'] ?? $case['budget_amount'])),
            'required_by' => $this->dateOrNull($input['required_by'] ?? $case['required_by']),
            'billing_entity' => $this->clean($input['billing_entity'] ?? $case['billing_entity'], 220) ?: null,
            'business_reason' => trim((string) ($input['business_reason'] ?? $case['business_reason'])),
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($type === 'physical') {
            $data['quantity'] = max(1, (int) ($input['quantity'] ?? $case['quantity']));
            $delivery = trim((string) ($input['delivery_address'] ?? $case['delivery_address']));
            if ($delivery === '') {
                throw new \InvalidArgumentException('Delivery address is required.');
            }
            $data['delivery_address'] = $delivery;
            $data['delivery_contact'] = $this->clean($input['delivery_contact'] ?? $case['delivery_contact'], 180) ?: null;
            $data['seat_count'] = null;
            $data['digital_plan_name'] = null;
            $data['digital_admin_email'] = null;
            $data['digital_billing_cycle'] = null;
            $data['digital_renewal_date'] = null;
            $data['auto_renew'] = 0;
        } else {
            $billingCycle = $this->clean($input['digital_billing_cycle'] ?? $case['digital_billing_cycle'], 40);
            if ($billingCycle === '') {
                throw new \InvalidArgumentException('Billing cycle is required for digital procurement.');
            }
            $renewalDate = $this->dateOrNull($input['digital_renewal_date'] ?? $case['digital_renewal_date']);
            if (strtolower($billingCycle) !== 'one-time / perpetual' && !$renewalDate) {
                throw new \InvalidArgumentException('Expected plan end date is required for a renewable Digital Asset.');
            }
            $data['quantity'] = 1;
            $data['seat_count'] = max(1, (int) ($input['seat_count'] ?? $case['seat_count']));
            $data['digital_plan_name'] = $this->clean($input['digital_plan_name'] ?? $case['digital_plan_name'], 180) ?: null;
            if ($data['digital_plan_name'] === null) {
                throw new \InvalidArgumentException('Plan / tier is required for digital procurement.');
            }
            $digitalAdminEmail = strtolower($this->clean($input['digital_admin_email'] ?? $case['digital_admin_email'], 180));
            if ($digitalAdminEmail === '' || !filter_var($digitalAdminEmail, FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException('A valid admin / billing mailbox is required for digital procurement.');
            }
            $data['digital_admin_email'] = $digitalAdminEmail;
            if ((float)$data['budget_amount'] <= 0) {
                throw new \InvalidArgumentException('Expected plan amount must be greater than zero.');
            }
            $data['digital_billing_cycle'] = $billingCycle;
            $data['digital_renewal_date'] = $renewalDate;
            $data['delivery_address'] = null;
            $data['delivery_contact'] = null;
            if (array_key_exists('auto_renew', $input)) {
                $data['auto_renew'] = !empty($input['auto_renew']) ? 1 : 0;
            }
            if (strtolower($billingCycle) === 'one-time / perpetual') {
                $data['auto_renew'] = 0;
            }
        }
        $this->db->table('amserp_procurements')->where('id', (int) $id)->update($data);
        $this->logEvent((int) $case['brand_id'], (int) $id, 'procurement.updated', $case['status'], $admin, array());
        return $this->findCase($id, $admin);
    }

    /* Vendors */

    public function listVendors(array $admin, $search = '')
    {
        $builder = $this->db->table('amserp_vendors')
            ->where('brand_id', $this->brandId($admin))
            ->where('deleted', 0)
            ->where('status', 'active');
        $search = trim((string) $search);
        if ($search !== '') {
            $builder->groupStart()->like('name', $search)->orLike('email', $search)->orLike('vendor_code', $search)->groupEnd();
        }
        return $builder->orderBy('name', 'ASC')->get(250)->getResultArray();
    }

    public function saveVendor(array $admin, array $input, $id = 0)
    {
        $brandId = $this->brandId($admin);
        $name = $this->clean($input['name'] ?? '', 180);
        $email = strtolower($this->clean($input['email'] ?? '', 180));
        if ($name === '' || $email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Valid vendor name and email are required.');
        }
        $now = date('Y-m-d H:i:s');
        $data = array(
            'name' => $name,
            'email' => $email,
            'phone' => $this->clean($input['phone'] ?? '', 40) ?: null,
            'contact_person' => $this->clean($input['contact_person'] ?? '', 120) ?: null,
            'tax_id' => $this->clean($input['tax_id'] ?? '', 80) ?: null,
            'address' => trim((string) ($input['address'] ?? '')) ?: null,
            'bank_reference' => $this->clean($input['bank_reference'] ?? '', 180) ?: null,
            'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
            'status' => 'active',
            'updated_at' => $now,
        );
        if ((int) $id > 0) {
            $existing = $this->db->table('amserp_vendors')->where('id', (int) $id)->where('brand_id', $brandId)->where('deleted', 0)->get(1)->getRowArray();
            if (!$existing) {
                throw new \RuntimeException('Vendor not found.');
            }
            $this->db->table('amserp_vendors')->where('id', (int) $id)->update($data);
            return $this->db->table('amserp_vendors')->where('id', (int) $id)->get(1)->getRowArray();
        }
        $data['brand_id'] = $brandId;
        $data['vendor_code'] = $this->nextNumber('amserp_vendors', 'vendor_code', 'VND-', $brandId);
        $data['created_at'] = $now;
        $data['deleted'] = 0;
        $this->db->table('amserp_vendors')->insert($data);
        return $this->db->table('amserp_vendors')->where('id', (int) $this->db->insertID())->get(1)->getRowArray();
    }

    /**
     * Create a vendor inside one procurement and attach it immediately.
     * The UI never exposes this record as a reusable vendor-master option.
     */
    public function createCaseVendor($procurementId, array $admin, array $input)
    {
        $case = $this->requireCase($procurementId, $admin);
        if ((string) $case['asset_type'] !== 'physical') {
            throw new \RuntimeException('Vendors are not used for Digital Asset procurement.');
        }
        $input['notes'] = trim((string) ($input['notes'] ?? '') . "\nCase-only vendor for " . (string) $case['procurement_no']);
        $vendor = $this->saveVendor($admin, $input);
        $this->attachVendors($procurementId, $admin, array((int) $vendor['id']));
        return $this->findCase($procurementId, $admin);
    }

    public function attachVendors($procurementId, array $admin, array $vendorIds)
    {
        $case = $this->requireCase($procurementId, $admin);
        if ((string) $case['asset_type'] !== 'physical') {
            throw new \RuntimeException('Vendors are not used for Digital Asset procurement. Send the plan request directly to Finance.');
        }
        if (!in_array($case['status'], array('draft','vendors_added','rfq_open','quotation_review','finance_rejected'), true)) {
            throw new \RuntimeException('Vendors cannot be changed at this stage.');
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $vendorIds))));
        if (empty($ids)) {
            throw new \InvalidArgumentException('Select at least one vendor.');
        }
        $now = date('Y-m-d H:i:s');
        foreach ($ids as $vendorId) {
            $vendor = $this->db->table('amserp_vendors')->where('id', $vendorId)->where('brand_id', (int) $case['brand_id'])->where('deleted', 0)->get(1)->getRowArray();
            if (!$vendor) {
                continue;
            }
            $exists = $this->db->table('amserp_procurement_vendors')->where('procurement_id', (int) $procurementId)->where('vendor_id', $vendorId)->get(1)->getRowArray();
            if (!$exists) {
                $this->db->table('amserp_procurement_vendors')->insert(array(
                    'brand_id' => (int) $case['brand_id'],
                    'procurement_id' => (int) $procurementId,
                    'vendor_id' => $vendorId,
                    'rfq_status' => 'pending',
                    'response_status' => 'not_sent',
                    'created_at' => $now,
                    'updated_at' => $now,
                ));
            }
        }
        if ($case['status'] === 'draft') {
            $this->setCaseStatus((int) $procurementId, 'vendors_added', 'sourcing');
        }
        $this->logEvent((int) $case['brand_id'], (int) $procurementId, 'vendors.attached', 'vendors_added', $admin, array('vendor_ids' => $ids));
        return $this->findCase($procurementId, $admin);
    }

    public function removeVendor($procurementId, array $admin, $vendorId)
    {
        $case = $this->requireCase($procurementId, $admin);
        if (!in_array($case['status'], array('draft','vendors_added'), true)) {
            throw new \RuntimeException('Vendor can only be removed before RFQ is sent.');
        }
        $this->db->table('amserp_procurement_vendors')->where('procurement_id', (int) $procurementId)->where('vendor_id', (int) $vendorId)->delete();
        return $this->findCase($procurementId, $admin);
    }

    /* RFQ & quotations */

    public function sendRfq($procurementId, array $admin, array $input = array())
    {
        $case = $this->requireCase($procurementId, $admin);
        if ((string) $case['asset_type'] !== 'physical') {
            throw new \RuntimeException('RFQs are available only for Physical Asset procurement.');
        }
        if (($case['sourcing_method'] ?? '') !== 'competitive_rfq') {
            throw new \RuntimeException('This case uses direct vendor sourcing. Add a vendor offer instead of sending an RFQ.');
        }
        if (!in_array($case['status'], array('vendors_added','rfq_open','finance_rejected'), true)) {
            throw new \RuntimeException('RFQ can only be sent during sourcing.');
        }
        $links = $this->db->table('amserp_procurement_vendors pv')
            ->select('pv.*,v.name AS vendor_name,v.email AS vendor_email,v.contact_person')
            ->join('amserp_vendors v','v.id=pv.vendor_id','inner')
            ->where('pv.procurement_id',(int)$procurementId)->get()->getResultArray();
        if (empty($links)) {
            throw new \RuntimeException('Add vendors before sending the RFQ.');
        }
        if ($case['asset_type'] === 'physical' && trim((string) ($case['delivery_address'] ?? '')) === '') {
            throw new \RuntimeException('Delivery address is required before RFQ is sent.');
        }

        $deadline = $this->dateOrNull($input['response_deadline'] ?? '') ?: date('Y-m-d', strtotime('+10 days'));
        $terms = trim((string) ($input['rfq_terms'] ?? ''));
        $now = date('Y-m-d H:i:s');
        $rfqNo = $this->nextNumber('amserp_procurement_vendors', 'rfq_no', 'RFQ-' . date('Ym') . '-', (int) $case['brand_id']);
        $mailer = new AmsMailService();
        $portal = new AmsVendorQuotationModel();
        $sent = 0;
        $errors = array();

        foreach ($links as $link) {
            $token = $portal->makeToken();
            $url = $portal->publicQuotationUrl($token, (int) $case['brand_id']);
            $subject = 'RFQ ' . $rfqNo . ' — ' . $case['product_name'];
            $body = $this->rfqEmailBody($case, $link, $rfqNo, $deadline, $terms, $url);
            $result = $mailer->send(
                (string) $link['vendor_email'],
                $subject,
                $body,
                strip_tags($body),
                (int) $case['brand_id'],
                array('public_email' => true, 'vendor_email' => true)
            );
            $ok = !empty($result['success']);
            $this->db->table('amserp_procurement_vendors')->where('id', (int) $link['id'])->update(array(
                'rfq_no' => $rfqNo,
                'rfq_status' => $ok ? 'sent' : 'failed',
                'rfq_sent_at' => $now,
                'rfq_error' => $ok ? null : (string) ($result['message'] ?? 'Email failed'),
                'public_token' => null,
                'public_token_hash' => $portal->hashToken($token),
                'public_url' => null,
                'token_expires_at' => $deadline . ' 23:59:59',
                'response_status' => $ok ? 'waiting' : 'not_sent',
                'updated_at' => $now,
            ));
            if ($ok) {
                $sent++;
            } else {
                $errors[] = (string) $link['vendor_name'] . ': ' . (string) ($result['message'] ?? 'Email failed');
            }
        }
        if ($sent === 0) {
            throw new \RuntimeException('No RFQ email was sent. ' . implode('; ', $errors));
        }
        $this->db->table('amserp_procurements')->where('id', (int)$procurementId)->update(array(
            'rfq_no' => $rfqNo,
            'rfq_response_deadline' => $deadline,
            'rfq_terms' => $terms !== '' ? $terms : null,
            'status' => 'rfq_open',
            'stage' => 'sourcing',
            'updated_at' => $now,
        ));
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'rfq.sent','rfq_open',$admin,array('rfq_no'=>$rfqNo,'sent'=>$sent,'errors'=>$errors));
        $fresh = $this->findCase($procurementId,$admin);
        $fresh['rfq_send_result'] = array('sent'=>$sent,'errors'=>$errors);
        return $fresh;
    }

    public function addManualQuotation($procurementId, array $admin, array $input, $attachment = null)
    {
        $case = $this->requireCase($procurementId, $admin);
        if ((string) $case['asset_type'] !== 'physical') {
            throw new \RuntimeException('Vendor quotations are available only for Physical Asset procurement.');
        }
        if (!in_array($case['status'], array('draft','vendors_added','rfq_open','quotation_review','finance_rejected'), true)) {
            throw new \RuntimeException('Quotation cannot be added at this stage.');
        }
        $vendorId = (int) ($input['vendor_id'] ?? 0);
        if ($vendorId <= 0) {
            throw new \InvalidArgumentException('Vendor is required.');
        }
        $linked = $this->db->table('amserp_procurement_vendors')->where('procurement_id',(int)$procurementId)->where('vendor_id',$vendorId)->get(1)->getRowArray();
        if (!$linked) {
            $this->attachVendors($procurementId,$admin,array($vendorId));
        }
        $qty = $case['asset_type'] === 'digital' ? max(1,(int)($input['quantity_quoted'] ?? $case['seat_count'] ?? 1)) : max(1,(int)($input['quantity_quoted'] ?? $case['quantity'] ?? 1));
        $unit = max(0,(float)($input['unit_price'] ?? 0));
        $subtotal = max(0,(float)($input['subtotal_amount'] ?? ($qty*$unit)));
        $discount = max(0,(float)($input['discount_amount'] ?? 0));
        $tax = max(0,(float)($input['tax_amount'] ?? 0));
        $freight = max(0,(float)($input['freight_amount'] ?? 0));
        $total = max(0,(float)($input['total_amount'] ?? ($subtotal-$discount+$tax+$freight)));
        if ($total <= 0) {
            throw new \InvalidArgumentException('Quotation total must be greater than zero.');
        }
        $advancePercent = max(0,min(100,(float)($input['advance_percent'] ?? 0)));
        $advanceAmount = max(0,(float)($input['advance_amount'] ?? ($total*$advancePercent/100)));
        $paymentTerms = $this->clean($input['payment_terms'] ?? '',255) ?: null;
        $advance = self::normalizeAdvanceForTerms($paymentTerms, $total, $advancePercent, $advanceAmount);
        $advancePercent = $advance['percent'];
        $advanceAmount = $advance['amount'];
        $brandId=(int)$case['brand_id']; $now=date('Y-m-d H:i:s');
        $qNo=$this->nextNumber('amserp_procurement_quotations','quotation_no','QT-'.date('Ym').'-',$brandId);
        $this->db->table('amserp_procurement_quotations')->insert(array(
            'brand_id'=>$brandId,'procurement_id'=>(int)$procurementId,'vendor_id'=>$vendorId,'quotation_no'=>$qNo,
            'vendor_quotation_ref'=>$this->clean($input['vendor_quotation_ref'] ?? '',80) ?: null,
            'quantity_quoted'=>$qty,'unit_price'=>$unit,'subtotal_amount'=>$subtotal,'discount_amount'=>$discount,
            'tax_amount'=>$tax,'freight_amount'=>$freight,'total_amount'=>$total,'currency'=>$this->clean($input['currency'] ?? $case['currency'],10) ?: 'INR',
            'delivery_days'=>max(0,(int)($input['delivery_days'] ?? 0)) ?: null,'payment_terms'=>$paymentTerms,
            'advance_percent'=>$advancePercent,'advance_amount'=>$advanceAmount,
            'warranty_months'=>max(0,(int)($input['warranty_months'] ?? 0)),'warranty_terms'=>trim((string)($input['warranty_terms'] ?? '')) ?: null,
            'return_policy'=>trim((string)($input['return_policy'] ?? '')) ?: null,'replacement_policy'=>trim((string)($input['replacement_policy'] ?? '')) ?: null,
            'valid_until'=>$this->dateOrNull($input['valid_until'] ?? ''),'notes'=>trim((string)($input['notes'] ?? '')) ?: null,
            'submission_type'=>'manual','is_selected'=>0,'status'=>'received','received_at'=>$now,'created_at'=>$now,'updated_at'=>$now,'deleted'=>0,
        ));
        $quoteId=(int)$this->db->insertID();
        $this->db->table('amserp_procurement_vendors')
            ->where('procurement_id',(int)$procurementId)
            ->where('vendor_id',$vendorId)
            ->update(array('response_status'=>'submitted','quotation_submitted_at'=>$now,'updated_at'=>$now));
        if ($attachment && method_exists($attachment,'isValid') && $attachment->isValid()) {
            $doc=$this->storeUploadedFile((int)$procurementId,$admin,'quotation',$attachment,'quotation',$quoteId,null,null);
            if ($doc) $this->db->table('amserp_procurement_quotations')->where('id',$quoteId)->update(array('attachment_document_id'=>(int)$doc['id']));
        }
        $this->setCaseStatus((int)$procurementId,'quotation_review','sourcing');
        $this->logEvent($brandId,(int)$procurementId,'quotation.added','quotation_review',$admin,array('quotation_id'=>$quoteId,'quotation_no'=>$qNo,'total'=>$total));
        return $this->findCase($procurementId,$admin);
    }

    public function selectQuotation($procurementId, array $admin, $quotationId)
    {
        $case=$this->findCase($procurementId,$admin);
        if (!$case) throw new \RuntimeException('Procurement case not found.');
        if ((string) $case['asset_type'] !== 'physical') {
            throw new \RuntimeException('Quotation selection is available only for Physical Asset procurement.');
        }
        if (!in_array($case['status'],array('quotation_review','rfq_open','finance_rejected','quote_selected'),true)) {
            throw new \RuntimeException('Quotation cannot be selected at this stage.');
        }
        $gate=$case['quotation_gate']??array('allowed'=>true);
        if (($case['sourcing_method']??'')==='competitive_rfq' && empty($gate['allowed'])) {
            throw new \RuntimeException((string)($gate['message']??'Wait for all invited vendors to submit quotations or for the RFQ response deadline to pass.'));
        }
        $q=$this->db->table('amserp_procurement_quotations')->where('id',(int)$quotationId)->where('procurement_id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();
        if(!$q) throw new \RuntimeException('Quotation not found.');
        $now=date('Y-m-d H:i:s');
        $this->db->table('amserp_procurement_quotations')->where('procurement_id',(int)$procurementId)->update(array('is_selected'=>0,'status'=>'received','updated_at'=>$now));
        $this->db->table('amserp_procurement_quotations')->where('id',(int)$quotationId)->update(array('is_selected'=>1,'status'=>'selected','updated_at'=>$now));
        $this->db->table('amserp_procurements')->where('id',(int)$procurementId)->update(array(
            'selected_vendor_id'=>(int)$q['vendor_id'],'selected_quotation_id'=>(int)$q['id'],'approved_amount'=>(float)$q['total_amount'],
            'return_adjustment_amount'=>0,'net_payable_amount'=>(float)$q['total_amount'],'outstanding_amount'=>(float)$q['total_amount'],
            'status'=>'quote_selected','stage'=>'finance','finance_status'=>'not_requested','finance_comment'=>null,'updated_at'=>$now,
        ));
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'quotation.selected','quote_selected',$admin,array('quotation_id'=>(int)$q['id'],'amount'=>(float)$q['total_amount']));
        return $this->findCase($procurementId,$admin);
    }

    /* Finance handoffs */

    public function requestFinanceAction($procurementId, array $admin, array $input)
    {
        $case=$this->findCase($procurementId,$admin);
        if(!$case) throw new \RuntimeException('Procurement case not found.');
        $defaultPurpose=(string)($case['asset_type']??'')==='digital'?'digital_purchase':'quote_approval';
        $purpose=strtolower(trim((string)($input['purpose'] ?? $defaultPurpose)));
        if(!in_array($purpose,array('quote_approval','digital_purchase','refund'),true)) throw new \InvalidArgumentException('Choose a valid Finance handoff purpose.');
        if($purpose==='digital_purchase'&&(string)$case['asset_type']!=='digital')throw new \RuntimeException('Digital purchase approval applies only to Digital Assets.');
        if($purpose==='quote_approval'&&(string)$case['asset_type']!=='physical')throw new \RuntimeException('Quotation approval applies only to Physical Assets.');

        $amount=max(0,(float)($input['amount'] ?? 0));
        $returnId=(int)($input['return_id'] ?? 0);
        $existingBuilder=$this->db->table('amserp_procurement_finance_links')->where('procurement_id',(int)$procurementId)->where('purpose',$purpose);
        if($purpose==='refund' && $returnId>0)$existingBuilder->where('return_id',$returnId);
        if($purpose==='refund')$existingBuilder->whereIn('status',array('pending','approved','paid'));
        else $existingBuilder->whereIn('status',array('pending','approved'));
        $existingPending=$existingBuilder->orderBy('id','DESC')->get(1)->getRowArray();
        if($existingPending){
            $message=$purpose==='refund'&&strtolower((string)$existingPending['status'])==='paid'
                ? 'Finance has already completed the refund for this PRN.'
                : 'A Finance request for this purpose is already open. Refresh its status before creating another request.';
            throw new \RuntimeException($message);
        }
        $po=$this->latestPo((int)$procurementId);
        $returnRow=null;
        if($returnId>0){$returnRow=$this->db->table('amserp_procurement_returns')->where('id',$returnId)->where('procurement_id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();}

        if($purpose==='digital_purchase'){
            if(!in_array((string)$case['status'],array('draft','finance_rejected'),true))throw new \RuntimeException('This Digital Asset request cannot be sent to Finance at its current stage.');
            $amount=max(0,(float)($input['amount']??$case['budget_amount']??0));
            if($amount<=0)throw new \InvalidArgumentException('Enter the expected plan amount before sending the Digital Asset request to Finance.');
        }elseif($purpose==='quote_approval'){
            if((int)($case['selected_quotation_id'] ?? 0)<=0) throw new \RuntimeException('Select a quotation / vendor offer first.');
            $gate=$case['quotation_gate']??array('allowed'=>true);
            if (($case['sourcing_method']??'')==='competitive_rfq' && empty($gate['allowed'])) {
                throw new \RuntimeException((string)($gate['message']??'Finance approval cannot be requested until the RFQ response window is complete.'));
            }
            $amount=(float)($case['approved_amount'] ?? 0);
        } else {
            if(!$returnRow) throw new \RuntimeException('Return / cancellation record is required for a refund request.');
            if(($returnRow['resolution']??'')!=='refund')throw new \RuntimeException('Finance refund confirmation applies only to Return & refund PRNs.');
            if(($returnRow['status']??'')!=='goods_returned')throw new \RuntimeException('Record that the vendor collected / received the returned goods before sending the refund to Finance.');
            if(($returnRow['vendor_status']??'')!=='received_by_vendor')throw new \RuntimeException('Vendor receipt of the returned goods is required before Finance handoff.');
            if($amount<=0) $amount=(float)($returnRow['refund_amount'] ?? 0);
            if($amount<=0) throw new \InvalidArgumentException('Refund amount must be greater than zero.');
        }

        $selectedQuotation=null;
        $quotationDocuments=array();
        if($purpose==='quote_approval'){
            $selectedQuotation=$this->db->table('amserp_procurement_quotations q')
                ->select('q.*,v.name AS vendor_name,v.vendor_code,v.email AS vendor_email,v.contact_person AS vendor_contact_person,v.tax_id AS vendor_tax_id')
                ->join('amserp_vendors v','v.id=q.vendor_id','left')
                ->where('q.id',(int)$case['selected_quotation_id'])
                ->where('q.procurement_id',(int)$procurementId)
                ->where('q.deleted',0)->get(1)->getRowArray();
            if(!$selectedQuotation) throw new \RuntimeException('Selected quotation is no longer available. Select a quotation again before sending to Finance.');
            $quotationDocuments=$this->db->table('amserp_procurement_documents')
                ->where('procurement_id',(int)$procurementId)
                ->where('entity_type','quotation')
                ->where('entity_id',(int)$selectedQuotation['id'])
                ->where('deleted',0)->orderBy('id','ASC')->get()->getResultArray();
        }elseif($purpose==='refund'){
            $quotationDocuments=$this->db->table('amserp_procurement_documents')
                ->where('procurement_id',(int)$procurementId)
                ->where('return_id',(int)$returnId)
                ->whereIn('doc_type',array('vendor_acknowledgement','return_dispatch_proof','prn_evidence','return_document'))
                ->where('deleted',0)->orderBy('id','ASC')->get()->getResultArray();
        }

        $financeCapability = $this->knownFinanceCapability($admin);
        $hasFinance = !empty($financeCapability['available']);
        $now = date('Y-m-d H:i:s');
        $erpId = 0;
        $requestNo = '';
        $financeNote = null;

        // Always create the shared erp_requests row. AMS can approve it when Finance is unavailable.
        $erp = new AssetFinanceRequestModel();
        $handoff = $erp->createProcurementFinanceHandoff($admin, array(
            'purpose' => $purpose,
            'procurement' => $case,
            'amount' => $amount,
            'currency' => (string) ($case['currency'] ?? 'INR'),
            'po' => $po,
            'return' => $returnRow,
            'quotation' => $selectedQuotation,
            'documents' => $quotationDocuments,
            'note' => (string) ($input['note'] ?? ''),
        ));
        $erpId = (int) ($handoff['id'] ?? 0);
        if ($erpId <= 0) {
            throw new \RuntimeException('Finance request could not be created.');
        }
        $requestNo = (string) ($handoff['request_no'] ?? '');
        if (!$hasFinance) {
            $financeNote = 'Pending Asset Management approval (Finance module not connected). Shared ERP request ' . $requestNo . '.';
        }

        $this->db->table('amserp_procurement_finance_links')->insert(array(
            'brand_id' => (int) $case['brand_id'],
            'procurement_id' => (int) $procurementId,
            'po_id' => (int) ($po['id'] ?? 0) ?: null,
            'return_id' => $returnId ?: null,
            'purpose' => $purpose,
            'erp_request_id' => $erpId,
            'erp_request_no' => $requestNo,
            'amount' => $amount,
            'currency' => (string) ($case['currency'] ?? 'INR'),
            'status' => 'pending',
            'finance_note' => $financeNote,
            'requested_at' => $now,
            'created_by_user_id' => $this->actorId($admin),
            'created_at' => $now,
            'updated_at' => $now,
        ));
        $linkId = (int) $this->db->insertID();
        if ($purpose === 'quote_approval' && $linkId > 0 && !empty($quotationDocuments)) {
            $documentIds = array_map('intval', array_column($quotationDocuments, 'id'));
            $documentIds = array_values(array_filter($documentIds));
            if (!empty($documentIds)) {
                $this->db->table('amserp_procurement_documents')->whereIn('id', $documentIds)->update(array('finance_link_id' => $linkId));
            }
        }
        $caseUpdate = array(
            'current_finance_request_id' => $erpId > 0 ? $erpId : null,
            'current_finance_request_no' => $requestNo,
            'updated_at' => $now,
        );
        if (in_array($purpose, array('quote_approval', 'digital_purchase'), true)) {
            $caseUpdate['status'] = 'finance_review';
            $caseUpdate['stage'] = 'finance';
            $caseUpdate['finance_status'] = 'pending';
        } elseif ($purpose === 'refund') {
            $caseUpdate['status'] = 'return_open';
            $caseUpdate['stage'] = 'returns';
            $this->db->table('amserp_procurement_returns')->where('id', $returnId)->update(array(
                'status' => 'refund_pending',
                'updated_at' => $now,
            ));
        }
        $this->db->table('amserp_procurements')->where('id', (int) $procurementId)->update($caseUpdate);
        $this->logEvent(
            (int) $case['brand_id'],
            (int) $procurementId,
            $hasFinance ? 'finance.requested' : 'approval.requested',
            $caseUpdate['status'],
            $admin,
            array(
                'purpose' => $purpose,
                'amount' => $amount,
                'erp_request_id' => $erpId,
                'finance_link_id' => $linkId,
                'approval_mode' => $hasFinance ? 'finance' : 'ams_self',
                'local_request_no' => null,
            )
        );

        // No Finance module: Confirm is one step — do not leave a pending "submit for approval" queue.
        if (!$hasFinance && $linkId > 0 && in_array($purpose, array('quote_approval', 'digital_purchase'), true)) {
            try {
                $this->assertAmsMayDecideFinance($admin);
                return $this->approveFinanceFallback($procurementId, $admin, $linkId);
            } catch (\Throwable $e) {
                log_message('error', 'AMS no-finance auto-confirm: {m}', array('m' => $e->getMessage()));
            }
        }

        return $this->findCase($procurementId, $admin);
    }

    /**
     * Standalone / no-Finance refund settlement: mark refund paid and close the PRN in one step.
     * With Finance, use Send refund to Finance + Refresh instead.
     */
    public function settleRefundStandalone($procurementId, array $admin, $returnId)
    {
        $this->assertAmsMayDecideFinance($admin);
        $case = $this->requireCase($procurementId, $admin);
        $returnId = (int) $returnId;
        $row = $this->db->table('amserp_procurement_returns')
            ->where('id', $returnId)
            ->where('procurement_id', (int) $procurementId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$row || (string) ($row['resolution'] ?? '') !== 'refund') {
            throw new \RuntimeException('Return & refund PRN not found.');
        }
        if (!in_array((string) ($row['status'] ?? ''), array('goods_returned', 'refund_pending', 'refund_completed'), true)) {
            throw new \RuntimeException('Record goods returned before settling the refund.');
        }

        $link = $this->db->table('amserp_procurement_finance_links')
            ->where('procurement_id', (int) $procurementId)
            ->where('return_id', $returnId)
            ->where('purpose', 'refund')
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();

        if (!$link) {
            $this->requestFinanceAction($procurementId, $admin, array(
                'purpose' => 'refund',
                'return_id' => $returnId,
                'amount' => (float) ($row['refund_amount'] ?? 0),
            ));
            $link = $this->db->table('amserp_procurement_finance_links')
                ->where('procurement_id', (int) $procurementId)
                ->where('return_id', $returnId)
                ->where('purpose', 'refund')
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();
        }
        if (!$link) {
            throw new \RuntimeException('Could not create the refund settlement record.');
        }
        if (strtolower((string) ($link['status'] ?? '')) !== 'paid') {
            $this->completeRefundFallback($procurementId, $admin, $returnId, (int) $link['id']);
        }
        $fresh = $this->db->table('amserp_procurement_returns')
            ->where('id', $returnId)
            ->get(1)->getRowArray();
        if ($fresh && in_array((string) ($fresh['status'] ?? ''), array('refund_completed', 'resolved'), true)) {
            if ((string) ($fresh['status'] ?? '') === 'refund_completed') {
                return $this->completeRefundPrn($procurementId, $admin, $returnId);
            }
            return $this->findCase($procurementId, $admin);
        }
        return $this->findCase($procurementId, $admin);
    }

    public function syncFinanceLink($procurementId, array $admin, $financeLinkId, $decorate = true)
    {
        $case = $this->requireCase($procurementId, $admin);
        $link = $this->db->table('amserp_procurement_finance_links')
            ->where('id', (int) $financeLinkId)
            ->where('procurement_id', (int) $procurementId)
            ->get(1)->getRowArray();
        if (!$link) {
            throw new \RuntimeException('Finance handoff not found.');
        }

        // Local AMS approval links have no ERP row — status is already authoritative.
        if ((int) ($link['erp_request_id'] ?? 0) <= 0) {
            return $decorate ? $this->findCase($procurementId, $admin) : null;
        }

        $resolved = $this->resolveErpFinanceLocalStatus((int) $link['erp_request_id'], (int) $case['brand_id']);
        if ($resolved === null) {
            throw new \RuntimeException('Finance request is not available in ERP.');
        }
        $localStatus = (string) $resolved['local_status'];
        $note = (string) $resolved['note'];
        if (strtolower((string) ($link['status'] ?? '')) === $localStatus) {
            return $decorate ? $this->findCase($procurementId, $admin) : null;
        }
        return $this->applyFinanceLinkStatus($procurementId, $admin, $link, $localStatus, $note, $case, $decorate);
    }

    /**
     * Finance → AMS write-back after approve/reject/pay.
     * Called from FinanceModuleErpBridgeService when source_module is asset_management.
     */
    public function applyRemoteFinanceDecision($erpRequestId, $decision, $note = '', $procurementId = 0)
    {
        $erpRequestId = (int) $erpRequestId;
        if ($erpRequestId <= 0) {
            return array('updated' => false, 'skipped' => true, 'reason' => 'Missing erp_request_id.');
        }

        $builder = $this->db->table('amserp_procurement_finance_links')
            ->where('erp_request_id', $erpRequestId);
        if ((int) $procurementId > 0) {
            $builder->where('procurement_id', (int) $procurementId);
        }
        $link = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
        if (!$link) {
            return array('updated' => false, 'skipped' => true, 'reason' => 'AMS procurement finance link not found.');
        }

        $decision = strtolower(trim((string) $decision));
        $localStatus = 'pending';
        if (in_array($decision, array('rejected', 'cancelled', 'declined'), true)) {
            $localStatus = 'rejected';
        } elseif (in_array($decision, array('paid', 'payment_completed', 'settled', 'completed'), true)) {
            $localStatus = 'paid';
        } elseif (in_array($decision, array('approved', 'accepted', 'manual_approved'), true)) {
            $localStatus = 'approved';
        } else {
            return array('updated' => false, 'skipped' => true, 'reason' => 'Decision does not map to AMS finance status.');
        }

        $current = strtolower((string) ($link['status'] ?? ''));
        if ($current === $localStatus || ($current === 'paid' && $localStatus === 'approved')) {
            return array(
                'updated' => false,
                'skipped' => true,
                'reason' => 'AMS finance link already at ' . $current . '.',
                'procurement_id' => (int) $link['procurement_id'],
                'finance_link_id' => (int) $link['id'],
            );
        }

        $admin = array(
            'id' => 0,
            'brand_id' => (int) ($link['brand_id'] ?? 0),
            'full_name' => 'Finance',
        );
        $this->applyFinanceLinkStatus(
            (int) $link['procurement_id'],
            $admin,
            $link,
            $localStatus,
            trim((string) $note),
            null,
            false
        );

        return array(
            'updated' => true,
            'skipped' => false,
            'procurement_id' => (int) $link['procurement_id'],
            'finance_link_id' => (int) $link['id'],
            'finance_status' => $localStatus,
        );
    }

    /**
     * AMS fallback approval of a shared ERP Finance request when Finance is unavailable.
     */
    public function approveFinanceFallback($procurementId, array $admin, $financeLinkId)
    {
        $this->assertAmsMayDecideFinance($admin);

        $case = $this->requireCase($procurementId, $admin);
        $link = $this->db->table('amserp_procurement_finance_links')
            ->where('id', (int) $financeLinkId)
            ->where('procurement_id', (int) $procurementId)
            ->whereIn('purpose', array('quote_approval', 'digital_purchase'))
            ->get(1)->getRowArray();
        if (!$link) {
            throw new \RuntimeException('Pending procurement approval request not found.');
        }
        if ((int) ($link['erp_request_id'] ?? 0) <= 0) {
            return $this->applyFinanceLinkStatus(
                $procurementId,
                $admin,
                $link,
                'approved',
                'Approved in Asset Management (Finance module not connected).',
                $case
            );
        }
        $erp = new AssetFinanceRequestModel();
        $erp->approveProcurementFinanceFallback(
            (int) $link['erp_request_id'],
            (int) $case['brand_id'],
            $admin
        );
        return $this->syncFinanceLink($procurementId, $admin, $financeLinkId);
    }

    /**
     * AMS fallback refund completion when Finance is unavailable.
     */
    public function completeRefundFallback($procurementId, array $admin, $returnId, $financeLinkId)
    {
        $this->assertAmsMayDecideFinance($admin);

        $case = $this->requireCase($procurementId, $admin);
        $link = $this->db->table('amserp_procurement_finance_links')
            ->where('id', (int) $financeLinkId)
            ->where('procurement_id', (int) $procurementId)
            ->where('return_id', (int) $returnId)
            ->where('purpose', 'refund')
            ->get(1)->getRowArray();
        if (!$link) {
            throw new \RuntimeException('Pending PRN refund request not found.');
        }
        if ((int) ($link['erp_request_id'] ?? 0) <= 0) {
            return $this->applyFinanceLinkStatus(
                $procurementId,
                $admin,
                $link,
                'paid',
                'Refund completed in Asset Management (Finance module not connected).',
                $case
            );
        }
        (new AssetFinanceRequestModel())->completeProcurementRefundFallback(
            (int) $link['erp_request_id'],
            (int) $case['brand_id'],
            $admin
        );
        return $this->syncFinanceLink($procurementId, $admin, $financeLinkId);
    }

    /**
     * Apply an approval / paid / rejected status to a procurement finance link and case.
     * Shared by ERP sync and AMS-local approval.
     */
    protected function applyFinanceLinkStatus($procurementId, array $admin, array $link, $localStatus, $note, array $case = null, $decorate = true)
    {
        if ($case === null) {
            $case = $this->requireCase($procurementId, $admin);
        }
        $financeLinkId = (int) ($link['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $wasPaid = strtolower((string) ($link['status'] ?? '')) === 'paid';
        $linkUpdate = array(
            'status' => $localStatus,
            'finance_note' => $note !== '' ? $note : null,
            'updated_at' => $now,
        );
        if ($localStatus === 'approved' || $localStatus === 'paid') {
            if (empty($link['approved_at'])) {
                $linkUpdate['approved_at'] = $now;
            }
        }
        if ($localStatus === 'paid' && empty($link['paid_at'])) {
            $linkUpdate['paid_at'] = $now;
        }
        $this->db->table('amserp_procurement_finance_links')->where('id', $financeLinkId)->update($linkUpdate);
        $purpose = (string) $link['purpose'];
        if (in_array($purpose, array('quote_approval', 'digital_purchase'), true)) {
            if ($localStatus === 'rejected') {
                $this->db->table('amserp_procurements')->where('id', (int) $procurementId)->update(array(
                    'status' => 'finance_rejected',
                    'stage' => 'finance',
                    'finance_status' => 'rejected',
                    'finance_comment' => $note,
                    'updated_at' => $now,
                ));
            } elseif (in_array($localStatus, array('approved', 'paid'), true)) {
                if ($purpose === 'digital_purchase') {
                    $amount = (float) ($link['amount'] ?? $case['budget_amount'] ?? 0);
                    $activated = !empty($case['activated_at']);
                    $this->db->table('amserp_procurements')->where('id', (int) $procurementId)->update(array(
                        'status' => $activated ? 'digital_active' : 'activation_pending',
                        'stage' => 'activation',
                        'finance_status' => 'approved',
                        'finance_comment' => $note,
                        'approved_amount' => $amount,
                        'net_payable_amount' => $amount,
                        'outstanding_amount' => $activated ? 0 : $amount,
                        'updated_at' => $now,
                    ));
                } else {
                    $this->db->table('amserp_procurements')->where('id', (int) $procurementId)->update(array(
                        'status' => 'finance_approved',
                        'stage' => 'order',
                        'finance_status' => 'approved',
                        'finance_comment' => $note,
                        'updated_at' => $now,
                    ));
                    $this->ensureDraftPo((int) $procurementId, $admin);
                }
            }
        } elseif (in_array($purpose, array('advance_payment', 'final_payment'), true)) {
            if ($localStatus === 'rejected') {
                $this->db->table('amserp_procurements')->where('id', (int) $procurementId)->update(array(
                    'status' => 'payment_rejected',
                    'stage' => 'payment',
                    'updated_at' => $now,
                ));
            } elseif ($localStatus === 'paid') {
                $paid = (float) $link['amount'];
                if (!$wasPaid) {
                    $this->db->query(
                        'UPDATE `amserp_procurements` SET `total_paid`=COALESCE(`total_paid`,0)+?, `outstanding_amount`=GREATEST(COALESCE(`approved_amount`,0)-(COALESCE(`total_paid`,0)+?),0), `updated_at`=? WHERE `id`=?',
                        array($paid, $paid, $now, (int) $procurementId)
                    );
                }
                $fresh = $this->db->table('amserp_procurements')->where('id', (int) $procurementId)->get(1)->getRowArray();
                $outstanding = (float) ($fresh['outstanding_amount'] ?? 0);
                if ($purpose === 'advance_payment') {
                    $this->setCaseStatus(
                        (int) $procurementId,
                        $case['asset_type'] === 'physical' ? 'delivery_pending' : 'activation_pending',
                        $case['asset_type'] === 'physical' ? 'receiving' : 'activation'
                    );
                } elseif ($outstanding <= 0.009) {
                    $readyToComplete = $case['asset_type'] === 'digital'
                        ? !empty($fresh['activated_at'])
                        : (int) ($fresh['received_qty'] ?? 0) >= (int) ($fresh['quantity'] ?? 1);
                    if ($readyToComplete) {
                        $this->setCaseStatus((int) $procurementId, 'completed', 'completed');
                        $this->completeSourceRequestIfNeeded($fresh ?: $case, $admin);
                    } else {
                        $this->setCaseStatus(
                            (int) $procurementId,
                            $case['asset_type'] === 'digital' ? 'activation_pending' : 'partially_received',
                            $case['asset_type'] === 'digital' ? 'activation' : 'receiving'
                        );
                    }
                }
            }
        } elseif ($purpose === 'refund') {
            if ($localStatus === 'paid') {
                $returnId = (int) ($link['return_id'] ?? 0);
                $returnQtyRow = $returnId > 0
                    ? $this->db->table('amserp_procurement_returns')->select('quantity')->where('id', $returnId)->get(1)->getRowArray()
                    : null;
                $this->db->table('amserp_procurement_returns')->where('id', $returnId)->update(array(
                    'status' => 'resolved',
                    'vendor_status' => 'resolved',
                    'settled_on' => date('Y-m-d'),
                    'settlement_reference' => (string) ($link['erp_request_no'] ?? ''),
                    'resolved_quantity' => (int) ($returnQtyRow['quantity'] ?? 0),
                    'resolved_at' => $now,
                    'updated_at' => $now,
                ));
                $this->recalculateCommercials((int) $procurementId);
                $this->recalculatePhysicalFulfillment((int) $procurementId);
            } elseif ($localStatus === 'rejected') {
                $this->db->table('amserp_procurement_returns')->where('id', (int) ($link['return_id'] ?? 0))->update(array(
                    'status' => 'refund_rejected',
                    'updated_at' => $now,
                ));
            }
        }
        $statusRow = $this->db->table('amserp_procurements')->select('status')->where('id', (int) $procurementId)->get(1)->getRowArray();
        $this->logEvent(
            (int) $case['brand_id'],
            (int) $procurementId,
            ((int) ($link['erp_request_id'] ?? 0) > 0) ? 'finance.synced' : 'approval.resolved',
            (string) ($statusRow['status'] ?? $case['status']),
            $admin,
            array('finance_link_id' => $financeLinkId, 'finance_status' => $localStatus, 'note' => $note)
        );
        return $decorate ? $this->findCase($procurementId, $admin) : null;
    }

    /**
     * Map shared erp_requests approval / fulfillment into AMS finance link status.
     */
    protected function resolveErpFinanceLocalStatus($erpRequestId, $brandId)
    {
        $erp = new AssetFinanceRequestModel();
        $row = $erp->findErpRequestRow((int) $erpRequestId, (int) $brandId);
        if (!$row) {
            return null;
        }
        $approval = strtolower(trim((string) ($row['approval_status'] ?? '')));
        $reqStatus = strtolower(trim((string) ($row['request_status'] ?? '')));
        $fulfillment = strtolower(trim((string) ($row['fulfillment_status'] ?? '')));
        $meta = is_array($row['meta'] ?? null) ? $row['meta'] : array();
        $note = trim((string) ($row['rejection_reason'] ?? $row['finance_comment'] ?? $meta['finance_comment'] ?? $meta['note'] ?? ''));
        $isRejected = in_array($approval, array('rejected', 'cancelled'), true) || in_array($reqStatus, array('rejected', 'cancelled'), true);
        $isApproved = in_array($approval, array('approved', 'manual_approved', 'procurement_approved'), true) || in_array($reqStatus, array('approved', 'completed'), true);
        $isPaid = in_array($fulfillment, array('paid', 'payment_completed', 'payment_evidence_received', 'completed', 'settled'), true) || in_array($reqStatus, array('paid', 'completed', 'settled'), true);
        $localStatus = 'pending';
        if ($isRejected) {
            $localStatus = 'rejected';
        } elseif ($isPaid) {
            $localStatus = 'paid';
        } elseif ($isApproved) {
            $localStatus = 'approved';
        }
        return array('local_status' => $localStatus, 'note' => $note, 'erp' => $row);
    }

    /**
     * Pull Finance decisions into AMS when listing cases still waiting on Finance.
     */
    protected function syncPendingFinanceForList(array $rows, array $admin)
    {
        $cap = $this->financeCapability($admin);
        if (empty($cap['available'])) {
            return $rows;
        }
        $out = array();
        foreach ($rows as $row) {
            $status = strtolower((string) ($row['status'] ?? ''));
            $financeStatus = strtolower((string) ($row['finance_status'] ?? ''));
            if ($financeStatus !== 'pending' || !in_array($status, array('finance_review', 'refund_review'), true)) {
                $out[] = $row;
                continue;
            }
            $link = $this->db->table('amserp_procurement_finance_links')
                ->where('procurement_id', (int) $row['id'])
                ->where('status', 'pending')
                ->where('erp_request_id >', 0)
                ->orderBy('id', 'DESC')
                ->get(1)->getRowArray();
            if (!$link) {
                $out[] = $row;
                continue;
            }
            try {
                $this->syncFinanceLink((int) $row['id'], $admin, (int) $link['id'], false);
                $fresh = $this->db->table('amserp_procurements')
                    ->where('id', (int) $row['id'])
                    ->where('deleted', 0)
                    ->get(1)->getRowArray();
                $out[] = $fresh ?: $row;
            } catch (\Throwable $e) {
                log_message('error', 'AMS list finance auto-sync failed for procurement {id}: {m}', array(
                    'id' => (int) $row['id'],
                    'm' => $e->getMessage(),
                ));
                $out[] = $row;
            }
        }
        return $out;
    }

    protected function nextLocalApprovalNo($brandId)
    {
        $prefix = 'AMS-LOC-';
        $row = $this->db->table('amserp_procurement_finance_links')
            ->select('erp_request_no')
            ->where('brand_id', (int) $brandId)
            ->like('erp_request_no', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->get(1)->getRowArray();
        $next = 1;
        if ($row && preg_match('/(\d+)$/', (string) $row['erp_request_no'], $m)) {
            $next = ((int) $m[1]) + 1;
        }
        return $prefix . str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }

    /* Purchase order */

    public function recordPayment($procurementId, array $admin, array $input, $receiptFile = null)
    {
        $case=$this->requireCase($procurementId,$admin);
        if ((string) ($case['asset_type'] ?? '') !== 'physical') {
            throw new \RuntimeException('PO payment recording applies only to physical procurement. Use digital activation for Digital Assets.');
        }
        $po=$this->latestPo((int)$procurementId);
        if(!$po || ($po['vendor_accept_status']??'')!=='accepted') throw new \RuntimeException('The vendor must accept the purchase order before a payment can be recorded.');
        $amount=round((float)($input['amount']??0),2);
        $commercial=$this->commercialTotals($case);
        $outstanding=(float)$commercial['outstanding_amount'];
        if($amount<=0) throw new \InvalidArgumentException('Payment amount must be greater than zero.');
        if($amount>$outstanding+0.009) throw new \InvalidArgumentException('Payment cannot exceed the outstanding purchase order amount.');
        if(!$receiptFile||!method_exists($receiptFile,'isValid')||!$receiptFile->isValid()) throw new \InvalidArgumentException('Payment receipt is required.');
        $paymentDate=$this->dateOrNull($input['payment_date']??'');
        if(!$paymentDate) throw new \InvalidArgumentException('Payment date is required.');
        $paymentReference=$this->clean($input['payment_reference']??'',160);
        if($paymentReference==='') throw new \InvalidArgumentException('Transaction or payment reference is required.');
        $type=strtolower(trim((string)($input['payment_type']??'final')));
        if(!in_array($type,array('advance','partial','final'),true)) throw new \InvalidArgumentException('Choose advance, partial or final payment.');

        $financeLink=$this->db->table('amserp_procurement_finance_links')
            ->where('procurement_id',(int)$procurementId)
            ->where('purpose','quote_approval')
            ->whereIn('status',array('approved','paid'))
            ->orderBy('id','DESC')->get(1)->getRowArray();
        if(!$financeLink || (int)($financeLink['erp_request_id']??0)<=0){
            throw new \RuntimeException('An approved quotation Finance request is required before payment receipts can be returned to Finance.');
        }

        $brandId=(int)$case['brand_id'];$now=date('Y-m-d H:i:s');
        $paymentNo=$this->nextNumber('amserp_procurement_payments','payment_no','PAY-'.date('Ym').'-',$brandId);
        $this->db->transStart();
        $this->db->table('amserp_procurement_payments')->insert(array(
            'brand_id'=>$brandId,'procurement_id'=>(int)$procurementId,'po_id'=>(int)$po['id'],'payment_no'=>$paymentNo,
            'payment_type'=>$type,'amount'=>$amount,'currency'=>(string)($case['currency']??'INR'),'payment_date'=>$paymentDate,
            'payment_method'=>$this->clean($input['payment_method']??'',60)?:null,'payment_reference'=>$paymentReference,
            'notes'=>trim((string)($input['notes']??''))?:null,'recorded_by_user_id'=>$this->actorId($admin),'created_at'=>$now,'updated_at'=>$now,'deleted'=>0,
        ));
        $paymentId=(int)$this->db->insertID();
        $doc=$this->storeUploadedFile($procurementId,$admin,'payment_receipt',$receiptFile,'payment',$paymentId,(int)$po['id'],null,(int)$financeLink['id'],null);
        $this->db->table('amserp_procurement_payments')->where('id',$paymentId)->update(array('receipt_document_id'=>(int)$doc['id'],'updated_at'=>$now));
        $newPaid=(float)($case['total_paid']??0)+$amount;$newOutstanding=max(0,(float)$commercial['net_payable_amount']-$newPaid);
        $this->db->table('amserp_procurements')->where('id',(int)$procurementId)->update(array(
            'total_paid'=>$newPaid,'outstanding_amount'=>$newOutstanding,'stage'=>$newOutstanding>0.009?'payment':'receiving','updated_at'=>$now,
        ));

        (new AssetFinanceRequestModel())->attachProcurementEvidence(
            (int)$financeLink['erp_request_id'],
            $brandId,
            $admin,
            array($doc),
            array(
                'payment_amount'=>$amount,
                'payment_type'=>$type,
                'payment_no'=>$paymentNo,
                'payment_date'=>$paymentDate,
                'payment_reference'=>$paymentReference,
                'payment_method'=>$this->clean($input['payment_method']??'',60),
                'po_no'=>(string)($po['po_no']??''),
                'po_id'=>(int)$po['id'],
                'procurement_payment_id'=>$paymentId,
                'outstanding_after'=>$newOutstanding,
                'outstanding_cleared'=>$newOutstanding<=0.009,
            )
        );
        $this->db->table('amserp_procurement_finance_links')->where('id',(int)$financeLink['id'])->update(array(
            'receipt_document_id'=>(int)($doc['id']??0),
            'status'=>$newOutstanding<=0.009?'paid':(string)($financeLink['status']??'approved'),
            'paid_at'=>$newOutstanding<=0.009?$now:($financeLink['paid_at']??null),
            'updated_at'=>$now,
        ));

        $this->logEvent($brandId,(int)$procurementId,'payment.recorded',(string)$case['status'],$admin,array(
            'payment_id'=>$paymentId,
            'payment_no'=>$paymentNo,
            'payment_type'=>$type,
            'amount'=>$amount,
            'receipt_document_id'=>(int)$doc['id'],
            'finance_request_id'=>(int)$financeLink['erp_request_id'],
            'finance_request_no'=>(string)($financeLink['erp_request_no']??''),
        ));
        $this->db->transComplete();
        if($this->db->transStatus()===false) throw new \RuntimeException('Payment could not be recorded.');
        return $this->findCase($procurementId,$admin);
    }

    public function ensureDraftPo($procurementId, array $admin)
    {
        $case=$this->requireCase($procurementId,$admin);
        if((string)$case['asset_type']!=='physical')throw new \RuntimeException('Purchase Orders are available only for Physical Asset procurement.');
        $existing=$this->latestPo((int)$procurementId);
        if($existing){
            // After Finance sync, align case stage when a draft PO is already present.
            if(in_array((string)($case['status']??''),array('finance_review','finance_approved'),true)
                && (string)($case['finance_status']??'')==='approved'
            ){
                $now=date('Y-m-d H:i:s');
                $this->db->table('amserp_procurements')->where('id',(int)$procurementId)->update(array(
                    'current_po_id'=>(int)$existing['id'],
                    'status'=>'po_draft',
                    'stage'=>'order',
                    'updated_at'=>$now,
                ));
            }
            return $this->findCase($procurementId,$admin);
        }
        if((string)($case['finance_status']??'')!=='approved') throw new \RuntimeException('Finance approval is required before a PO can be created.');
        $quote=$this->selectedQuote((int)$procurementId);
        if(!$quote) throw new \RuntimeException('Selected quotation is missing.');
        $brandId=(int)$case['brand_id'];$now=date('Y-m-d H:i:s');$poNo=$this->nextNumber('amserp_purchase_orders','po_no','PO-'.date('Ym').'-',$brandId);
        $amount=(float)$quote['total_amount'];
        $advanceNorm=self::normalizeAdvanceForTerms($quote['payment_terms']??'', $amount, $quote['advance_percent']??0, $quote['advance_amount']??0);
        $advance=$advanceNorm['amount'];
        $this->db->table('amserp_purchase_orders')->insert(array(
            'brand_id'=>$brandId,'procurement_id'=>(int)$procurementId,'vendor_id'=>(int)$quote['vendor_id'],'quotation_id'=>(int)$quote['id'],'po_no'=>$poNo,
            'amount'=>$amount,'currency'=>(string)$quote['currency'],'billing_entity'=>$case['billing_entity']??null,'payment_terms'=>$quote['payment_terms']??null,
            'advance_amount'=>$advance,'balance_amount'=>max(0,$amount-$advance),'delivery_address'=>$case['delivery_address']??null,'delivery_days'=>$quote['delivery_days']??null,
            'warranty_terms'=>$quote['warranty_terms']??null,'return_terms'=>$quote['return_policy']??null,'replacement_terms'=>$quote['replacement_policy']??null,'status'=>'draft','vendor_accept_status'=>'pending',
            'created_by_user_id'=>$this->actorId($admin),'created_at'=>$now,'updated_at'=>$now,'deleted'=>0,
        ));
        $poId=(int)$this->db->insertID();
        $this->db->table('amserp_procurements')->where('id',(int)$procurementId)->update(array('current_po_id'=>$poId,'status'=>'po_draft','stage'=>'order','return_adjustment_amount'=>0,'net_payable_amount'=>$amount,'outstanding_amount'=>$amount,'updated_at'=>$now));
        $this->logEvent($brandId,(int)$procurementId,'po.created','po_draft',$admin,array('po_id'=>$poId,'po_no'=>$poNo));
        return $this->findCase($procurementId,$admin);
    }

    public function savePo($procurementId, array $admin, array $input)
    {
        $case=$this->requireCase($procurementId,$admin);$po=$this->latestPo((int)$procurementId);
        if(!$po){$this->ensureDraftPo($procurementId,$admin);$po=$this->latestPo((int)$procurementId);} if(!$po)throw new \RuntimeException('PO not available.');
        if(!in_array($po['status'],array('draft','rejected'),true)) throw new \RuntimeException('Sent/accepted PO cannot be edited.');
        $amount=(float)$po['amount'];
        $paymentTerms=$this->clean($input['payment_terms']??$po['payment_terms'],255)?:null;
        $advanceNorm=self::normalizeAdvanceForTerms($paymentTerms, $amount, 0, $input['advance_amount']??$po['advance_amount']);
        $advance=$advanceNorm['amount'];
        $data=array(
            'billing_entity'=>$this->clean($input['billing_entity']??$po['billing_entity'],220)?:null,
            'payment_terms'=>$paymentTerms,
            'advance_amount'=>$advance,'balance_amount'=>max(0,$amount-$advance),
            'delivery_address'=>trim((string)($input['delivery_address']??$po['delivery_address']))?:null,
            'return_terms'=>trim((string)($input['return_terms']??$po['return_terms']))?:null,
            'replacement_terms'=>trim((string)($input['replacement_terms']??$po['replacement_terms']))?:null,
            'company_bank_name'=>$this->clean($input['company_bank_name']??$po['company_bank_name'],160)?:null,
            'company_account_masked'=>$this->clean($input['company_account_masked']??$po['company_account_masked'],80)?:null,
            'payment_instructions'=>trim((string)($input['payment_instructions']??$po['payment_instructions']))?:null,
            'updated_at'=>date('Y-m-d H:i:s'),
        );
        $this->db->table('amserp_purchase_orders')->where('id',(int)$po['id'])->update($data);
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'po.updated','po_draft',$admin,array('po_id'=>(int)$po['id']));
        return $this->findCase($procurementId,$admin);
    }

    public function sendPoToVendor($procurementId, array $admin)
    {
        $case=$this->requireCase($procurementId,$admin);$po=$this->latestPo((int)$procurementId);if(!$po)throw new \RuntimeException('Create the PO first.');
        if(!in_array($po['status'],array('draft','rejected'),true)) throw new \RuntimeException('PO has already been sent.');
        $vendor=$this->db->table('amserp_vendors')->where('id',(int)$po['vendor_id'])->where('deleted',0)->get(1)->getRowArray();
        if(!$vendor||!filter_var((string)$vendor['email'],FILTER_VALIDATE_EMAIL))throw new \RuntimeException('Selected vendor has no valid email.');
        $portal=new AmsVendorQuotationModel();$token=$portal->makeToken();$url=$this->publicPoUrl($token,(int)$case['brand_id']);$print=$this->publicPoPrintUrl($token,(int)$case['brand_id']);
        $subject='Purchase Order '.$po['po_no'].' — '.$case['product_name'];$body=$this->poEmailBody($case,$po,$vendor,$url,$print);
        $res=(new AmsMailService())->send((string)$vendor['email'],$subject,$body,strip_tags($body),(int)$case['brand_id'],array('public_email'=>true,'vendor_email'=>true));
        if(empty($res['success'])) throw new \RuntimeException('PO email failed: '.(string)($res['message']??'Unknown mail error'));
        $now=date('Y-m-d H:i:s');
        $advanceNorm=self::normalizeAdvanceForTerms($po['payment_terms']??'', $po['amount']??0, 0, $po['advance_amount']??0);
        $this->db->table('amserp_purchase_orders')->where('id',(int)$po['id'])->update(array(
            'advance_amount'=>$advanceNorm['amount'],
            'balance_amount'=>max(0,(float)($po['amount']??0)-$advanceNorm['amount']),
            'vendor_token'=>null,
            'vendor_token_hash'=>$portal->hashToken($token),
            'token_expires_at'=>date('Y-m-d H:i:s', strtotime('+30 days')),
            'vendor_portal_url'=>null,
            'print_url'=>null,
            'status'=>'sent','vendor_accept_status'=>'pending','sent_at'=>$now,'updated_at'=>$now,
        ));
        $this->setCaseStatus((int)$procurementId,'po_sent','order');$this->logEvent((int)$case['brand_id'],(int)$procurementId,'po.sent','po_sent',$admin,array('po_no'=>$po['po_no'],'vendor_email'=>$vendor['email']));
        return $this->findCase($procurementId,$admin);
    }

    public function publicPoData($token)
    {
        $token=trim((string)$token);if($token==='')return null;
        $hash=(new AmsVendorQuotationModel())->hashToken($token);
        $row=$this->db->table('amserp_purchase_orders po')
            ->select('po.*,p.procurement_no,p.product_name,p.category,p.specifications,p.quantity,p.seat_count,p.asset_type,p.delivery_contact,p.billing_entity AS case_billing_entity,p.brand_id AS case_brand_id,p.status AS procurement_status,v.name AS vendor_name,v.email AS vendor_email,v.contact_person,v.address AS vendor_address,q.quotation_no,q.warranty_terms AS quote_warranty_terms,q.return_policy,q.replacement_policy')
            ->join('amserp_procurements p','p.id=po.procurement_id','inner')->join('amserp_vendors v','v.id=po.vendor_id','inner')->join('amserp_procurement_quotations q','q.id=po.quotation_id','left')
            ->groupStart()->where('po.vendor_token_hash',$hash)->orWhere('po.vendor_token',$token)->groupEnd()
            ->where('po.deleted',0)->where('p.deleted',0)->get(1)->getRowArray();
        if(!$row)return null;
        $status=strtolower((string)($row['vendor_accept_status']??''));
        $expired=!empty($row['token_expires_at'])&&strtotime((string)$row['token_expires_at'])<time();
        $procurementTerminal=in_array(strtolower((string)($row['procurement_status']??'')),array('completed','closed','cancelled','rejected'),true);
        $row['_portal_state']=$status==='accepted'?'accepted':($status==='rejected'?'rejected':($expired||$procurementTerminal||in_array((string)$row['status'],array('cancelled','closed'),true)?'expired':'open'));
        return $row;
    }

    public function submitVendorPoResponse($token, array $input, array $files = array())
    {
        $data=$this->publicPoData($token);if(!$data||($data['_portal_state']??'')!=='open')throw new \RuntimeException('This purchase order link is no longer available.');
        $decision=strtolower(trim((string)($input['decision']??'')));if(!in_array($decision,array('accept','reject'),true))throw new \InvalidArgumentException('Choose Accept or Reject.');
        $now=date('Y-m-d H:i:s');$procurementId=(int)$data['procurement_id'];$brandId=(int)$data['case_brand_id'];
        $actor=array('id'=>0,'brand_id'=>$brandId,'full_name'=>(string)$data['vendor_name']);
        if($decision==='reject'){
            $reason=trim((string)($input['reject_reason']??''));if($reason==='')throw new \InvalidArgumentException('Rejection reason is required.');
            $this->db->table('amserp_purchase_orders')->where('id',(int)$data['id'])->update(array('status'=>'rejected','vendor_accept_status'=>'rejected','rejection_reason'=>$reason,'rejected_at'=>$now,'vendor_token'=>null,'vendor_token_hash'=>null,'vendor_portal_url'=>null,'print_url'=>null,'updated_at'=>$now));
            $this->setCaseStatus($procurementId,'po_rejected','order');$this->logEvent($brandId,$procurementId,'po.vendor_rejected','po_rejected',$actor,array('reason'=>$reason));
            return array('po_no'=>$data['po_no'],'message'=>'Purchase order rejected. The buyer can revise the order, select another quotation, or close the procurement.');
        }
        $ackNo=$this->clean($input['acknowledgement_no']??'',80);$expected=$this->dateOrNull($input['expected_delivery_date']??'');
        $requiresAdvance=self::paymentTermsRequireAdvance($data['payment_terms']??'', $data['advance_amount']??0);
        $advanceInvoiceNo=$requiresAdvance ? $this->clean($input['advance_invoice_no']??'',80) : '';
        $advanceInvoiceAmount=$requiresAdvance ? max(0,(float)($input['advance_invoice_amount']??0)) : 0;
        $poAdvance=$requiresAdvance ? max(0,(float)($data['advance_amount']??0)) : 0;
        if($requiresAdvance && $advanceInvoiceAmount>$poAdvance && $poAdvance>0) throw new \InvalidArgumentException('Advance invoice amount cannot exceed the approved PO advance amount.');
        $this->db->table('amserp_purchase_orders')->where('id',(int)$data['id'])->update(array('status'=>'accepted','vendor_accept_status'=>'accepted','acknowledgement_no'=>$ackNo?:null,'advance_invoice_no'=>$advanceInvoiceNo?:null,'advance_invoice_amount'=>$advanceInvoiceAmount,'expected_delivery_date'=>$expected,'accepted_at'=>$now,'vendor_token'=>null,'vendor_token_hash'=>null,'vendor_portal_url'=>null,'print_url'=>null,'updated_at'=>$now));
        $docMap=$requiresAdvance
            ? array('acknowledgement_file'=>'vendor_acknowledgement','invoice_file'=>'advance_invoice')
            : array('acknowledgement_file'=>'vendor_acknowledgement','invoice_file'=>'invoice');
        foreach($docMap as $field=>$docType){
            $file=$files[$field]??null;if($file&&method_exists($file,'isValid')&&$file->isValid())$this->storeUploadedFile($procurementId,$actor,$docType,$file,'purchase_order',(int)$data['id'],(int)$data['id'],null);
        }
        $this->setCaseStatus($procurementId,'po_accepted','order');$this->logEvent($brandId,$procurementId,'po.vendor_accepted','po_accepted',$actor,array('acknowledgement_no'=>$ackNo,'advance_invoice_no'=>$advanceInvoiceNo,'advance_invoice_amount'=>$advanceInvoiceAmount,'expected_delivery_date'=>$expected));
        return array('po_no'=>$data['po_no'],'invoice_no'=>$advanceInvoiceNo,'message'=>'Purchase order accepted. Acknowledgement and invoice details/files were tagged to the PO.');
    }

    public function printablePoHtmlByToken($token){$row=$this->publicPoData($token);return $row?$this->buildPrintablePoHtml($row):'';}
    public function printablePoHtmlById($poId, array $admin = array())
    {
        $builder=$this->db->table('amserp_purchase_orders po')->select('po.*,p.brand_id AS case_brand_id')->join('amserp_procurements p','p.id=po.procurement_id','inner')->where('po.id',(int)$poId)->where('po.deleted',0)->where('p.deleted',0);
        if(!empty($admin))$builder->where('p.brand_id',$this->brandId($admin));
        $po=$builder->get(1)->getRowArray();if(!$po)return'';
        $p=$this->db->table('amserp_procurements')->where('id',(int)$po['procurement_id'])->get(1)->getRowArray();
        $v=$this->db->table('amserp_vendors')->where('id',(int)$po['vendor_id'])->get(1)->getRowArray();
        $q=$this->db->table('amserp_procurement_quotations')->where('id',(int)$po['quotation_id'])->get(1)->getRowArray();
        return $this->buildPrintablePoHtml(array_merge($p?:array(),$v?array('vendor_name'=>$v['name'],'vendor_email'=>$v['email'],'vendor_address'=>$v['address']):array(),$q?array('quotation_no'=>$q['quotation_no']):array(),$po));
    }

    public function printablePrnHtmlById($returnId,array $admin=array())
    {
        $builder=$this->db->table('amserp_procurement_returns r')
            ->select('r.*,p.procurement_no,p.product_name,p.category,p.specifications,p.quantity AS ordered_quantity,p.currency,p.billing_entity,p.delivery_address,p.brand_id AS case_brand_id,
                po.po_no,po.amount AS po_amount,po.return_terms AS po_return_terms,po.replacement_terms AS po_replacement_terms,
                g.grn_no AS source_grn_no,g.delivery_date AS source_delivery_date,g.invoice_no AS source_invoice_no,g.delivery_challan_no AS source_challan_no,
                v.name AS vendor_name,v.email AS vendor_email,v.phone AS vendor_phone,v.address AS vendor_address,
                q.quotation_no,q.vendor_quotation_ref',false)
            ->join('amserp_procurements p','p.id=r.procurement_id','inner')
            ->join('amserp_purchase_orders po','po.id=r.po_id','left')
            ->join('amserp_procurement_grns g','g.id=r.grn_id','left')
            ->join('amserp_vendors v','v.id=po.vendor_id','left')
            ->join('amserp_procurement_quotations q','q.id=po.quotation_id','left')
            ->where('r.id',(int)$returnId)->where('r.deleted',0)->where('p.deleted',0);
        if(!empty($admin))$builder->where('p.brand_id',$this->brandId($admin));
        $row=$builder->get(1)->getRowArray();
        if(!$row)return'';
        $row['documents']=$this->db->table('amserp_procurement_documents')->where('return_id',(int)$returnId)->where('deleted',0)->orderBy('id','ASC')->get()->getResultArray();
        $replacement=$this->db->table('amserp_procurement_grns')->selectSum('accepted_qty','accepted')->where('return_id',(int)$returnId)->where('grn_type','replacement')->where('deleted',0)->get(1)->getRowArray();
        $row['replacement_accepted_qty']=(int)($replacement['accepted']??0);
        return $this->buildPrintablePrnHtml($row);
    }

    /* Receiving / digital activation */

    public function recordGrn($procurementId, array $admin, array $input, array $files = array())
    {
        $case=$this->requireCase($procurementId,$admin);if($case['asset_type']!=='physical')throw new \RuntimeException('GRN applies only to physical assets.');
        $po=$this->latestPo((int)$procurementId);if(!$po||($po['vendor_accept_status']??'')!=='accepted')throw new \RuntimeException('Vendor must accept the PO before goods are received.');
        $received=max(0,(int)($input['received_qty']??0));$accepted=max(0,(int)($input['accepted_qty']??$received));$rejected=max(0,(int)($input['rejected_qty']??max(0,$received-$accepted)));
        if($received<=0||$accepted+$rejected>$received)throw new \InvalidArgumentException('Enter valid received, accepted and rejected quantities.');
        $brandId=(int)$case['brand_id'];$now=date('Y-m-d H:i:s');$grnNo=$this->nextNumber('amserp_procurement_grns','grn_no','GRN-'.date('Ym').'-',$brandId);
        $this->db->table('amserp_procurement_grns')->insert(array(
            'brand_id'=>$brandId,'procurement_id'=>(int)$procurementId,'po_id'=>(int)$po['id'],'grn_no'=>$grnNo,'delivery_date'=>$this->dateOrNull($input['delivery_date']??'')?:date('Y-m-d'),
            'delivery_challan_no'=>$this->clean($input['delivery_challan_no']??'',80)?:null,'invoice_no'=>$this->clean($input['invoice_no']??'',80)?:null,'invoice_amount'=>max(0,(float)($input['invoice_amount']??0)),
            'ordered_qty'=>(int)$case['quantity'],'received_qty'=>$received,'accepted_qty'=>$accepted,'rejected_qty'=>$rejected,'received_by'=>$this->clean($input['received_by']??$this->actorName($admin),180),
            'condition_notes'=>trim((string)($input['condition_notes']??''))?:null,
            'replacement_terms'=>trim((string)($input['replacement_terms']??''))?:null,
            'grn_type'=>'purchase','source_grn_id'=>null,'return_id'=>null,
            'status'=>$rejected>0?'received_with_rejection':($accepted<(int)$case['quantity']?'partial':'accepted'),
            'created_by_user_id'=>$this->actorId($admin),'created_at'=>$now,'updated_at'=>$now,'deleted'=>0,
        ));
        $grnId=(int)$this->db->insertID();
        foreach(array('invoice_file'=>'invoice','challan_file'=>'delivery_challan') as $field=>$docType){$file=$files[$field]??null;if($file&&method_exists($file,'isValid')&&$file->isValid())$this->storeUploadedFile($procurementId,$admin,$docType,$file,'grn',$grnId,(int)$po['id'],$grnId);}
        $fulfillment=$this->recalculatePhysicalFulfillment((int)$procurementId);
        $status=(string)$fulfillment['status'];
        $this->logEvent($brandId,(int)$procurementId,'grn.created',$status,$admin,array('grn_id'=>$grnId,'grn_no'=>$grnNo,'accepted_qty'=>$accepted,'rejected_qty'=>$rejected));
        return $this->findCase($procurementId,$admin);
    }

    public function activateDigital($procurementId, array $admin, array $input, array $files = array())
    {
        $case=$this->requireCase($procurementId,$admin);if($case['asset_type']!=='digital')throw new \RuntimeException('Digital activation applies only to digital assets.');
        if(!in_array($case['status'],array('finance_approved','activation_pending','po_accepted','advance_payment_pending'),true))throw new \RuntimeException('Finance approval is required before activation.');
        $start=$this->dateOrNull($input['start_date']??'')?:date('Y-m-d');$renewal=$this->dateOrNull($input['renewal_date']??'');
        $billing=$this->clean($input['billing_cycle']??$case['digital_billing_cycle'],40);
        if(strtolower($billing)!=='one-time / perpetual'&&!$renewal)throw new \InvalidArgumentException('Plan end / renewal date is required for a recurring digital asset.');
        $receipt=$files['receipt_file']??null;
        if(!$receipt||!method_exists($receipt,'isValid')||!$receipt->isValid())throw new \InvalidArgumentException('Attach the completed payment receipt before activating the digital asset.');
        $paid=max(0,(float)($input['payment_amount']??$case['approved_amount']??0));
        if($paid<=0)throw new \InvalidArgumentException('Enter the completed payment amount.');
        if((float)($case['approved_amount']??0)>0&&$paid>(float)$case['approved_amount']+0.009)throw new \InvalidArgumentException('Completed payment cannot exceed the Finance-approved amount. Resubmit the request if the plan price increased.');
        $subscriptionRef=$this->clean($input['subscription_ref']??'',180);
        if($subscriptionRef==='')throw new \InvalidArgumentException('Subscription / license reference is required.');
        $adminEmail=strtolower($this->clean($input['admin_email']??$case['digital_admin_email']??'',180));
        if($adminEmail===''||!filter_var($adminEmail,FILTER_VALIDATE_EMAIL))throw new \InvalidArgumentException('Enter a valid admin / billing account email.');
        $now=date('Y-m-d H:i:s');
        $activationUpdate=array(
            'digital_plan_name'=>$this->clean($input['plan_name']??$case['digital_plan_name'],180)?:null,'seat_count'=>max(1,(int)($input['seat_count']??$case['seat_count']??1)),
            'digital_subscription_ref'=>$subscriptionRef,'digital_admin_email'=>$adminEmail,
            'digital_start_date'=>$start,'digital_renewal_date'=>$renewal,'digital_billing_cycle'=>$billing?:null,
            'auto_renew'=>strtolower($billing)==='one-time / perpetual'?0:(!empty($input['auto_renew'])?1:0),'invoice_no'=>null,'invoice_amount'=>$paid,
            'total_paid'=>$paid,'net_payable_amount'=>$paid,'outstanding_amount'=>0,
            'status'=>'digital_active','stage'=>'activation','activated_at'=>$now,'updated_at'=>$now,
        );
        $financeLink=$this->db->table('amserp_procurement_finance_links')
            ->where('procurement_id',(int)$procurementId)->where('purpose','digital_purchase')
            ->orderBy('id','DESC')->get(1)->getRowArray();
        if(!$financeLink)throw new \RuntimeException('The approved Digital Asset Finance request is missing.');
        $receiptDoc=$this->storeUploadedFile($procurementId,$admin,'payment_receipt',$receipt,'procurement',(int)$procurementId,null,null,(int)$financeLink['id']);
        (new AssetFinanceRequestModel())->attachProcurementEvidence(
            (int)$financeLink['erp_request_id'],(int)$case['brand_id'],$admin,
            array($receiptDoc),
            array(
                'payment_amount'=>$paid,
                'subscription_reference'=>(string)($input['subscription_ref']??''),
                'plan_start_date'=>$start,
                'plan_end_date'=>$renewal,
            )
        );
        $this->db->table('amserp_procurement_finance_links')->where('id',(int)$financeLink['id'])->update(array(
            'receipt_document_id'=>(int)($receiptDoc['id']??0),'status'=>'paid','paid_at'=>$now,'updated_at'=>$now,
        ));
        $this->db->table('amserp_procurements')->where('id',(int)$procurementId)->update($activationUpdate);
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'digital.activated','digital_active',$admin,array('start_date'=>$start,'renewal_date'=>$renewal,'payment_amount'=>$paid,'receipt_document_id'=>(int)($receiptDoc['id']??0)));
        return $this->findCase($procurementId,$admin);
    }

    /* Documents, warranty, returns */

    public function uploadDocument($procurementId, array $admin, $docType, $file, array $context = array())
    {
        $case=$this->requireCase($procurementId,$admin);$docType=$this->clean($docType,40);if($docType==='')throw new \InvalidArgumentException('Document type is required.');
        if((string)$case['asset_type']==='digital'&&$docType!=='payment_receipt'){
            throw new \RuntimeException('Digital procurement accepts only the payment receipt. License and subscription records belong to Digital Asset registration or tracking.');
        }
        $doc=$this->storeUploadedFile((int)$procurementId,$admin,$docType,$file,$this->clean($context['entity_type']??'procurement',40),(int)($context['entity_id']??$procurementId),(int)($context['po_id']??0)?:null,(int)($context['grn_id']??0)?:null,(int)($context['finance_link_id']??0)?:null,(int)($context['return_id']??0)?:null);
        if(!$doc)throw new \RuntimeException('Document upload failed.');
        $financeLinkId=(int)($context['finance_link_id']??0);
        if($docType==='payment_receipt' && $financeLinkId>0){
            $this->db->table('amserp_procurement_finance_links')->where('id',$financeLinkId)->where('procurement_id',(int)$procurementId)->update(array('receipt_document_id'=>(int)$doc['id'],'updated_at'=>date('Y-m-d H:i:s')));
        }
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'document.uploaded',$case['status'],$admin,array('document_id'=>(int)$doc['id'],'doc_type'=>$docType));
        return $this->findCase($procurementId,$admin);
    }

    public function getDocumentForDownload($docId, array $admin)
    {
        $row=$this->db->table('amserp_procurement_documents d')->select('d.*,p.brand_id AS case_brand_id')->join('amserp_procurements p','p.id=d.procurement_id','inner')->where('d.id',(int)$docId)->where('d.deleted',0)->where('p.deleted',0)->where('p.brand_id',$this->brandId($admin))->get(1)->getRowArray();
        if(!$row)return null;$rel=ltrim(str_replace(array('..','\\'),array('','/'),(string)$row['file_path']),'/');$abs=\App\Libraries\AssetManagement\AmsFileStorage::absolutePath($rel);if(!$abs){return null;}$row['absolute_path']=$abs;return$row;
    }

    public function saveWarranty($procurementId, array $admin, array $input, $file = null)
    {
        $case=$this->requireCase($procurementId,$admin);$now=date('Y-m-d H:i:s');$id=(int)($input['id']??0);
        $data=array('brand_id'=>(int)$case['brand_id'],'procurement_id'=>(int)$procurementId,'po_id'=>(int)($input['po_id']??$case['current_po_id']??0)?:null,'grn_id'=>(int)($input['grn_id']??0)?:null,
            'record_type'=>$this->clean($input['record_type']??'coverage',30)?:'coverage','warranty_type'=>$this->clean($input['warranty_type']??'',80)?:null,'provider'=>$this->clean($input['provider']??'',180)?:null,
            'start_date'=>$this->dateOrNull($input['start_date']??''),'end_date'=>$this->dateOrNull($input['end_date']??''),'coverage'=>trim((string)($input['coverage']??''))?:null,
            'claim_reference'=>$this->clean($input['claim_reference']??'',120)?:null,'claim_status'=>$this->clean($input['claim_status']??'',40)?:null,'notes'=>trim((string)($input['notes']??''))?:null,'updated_at'=>$now,'deleted'=>0);
        if($id>0){$this->db->table('amserp_procurement_warranties')->where('id',$id)->where('procurement_id',(int)$procurementId)->update($data);}else{$data['created_at']=$now;$this->db->table('amserp_procurement_warranties')->insert($data);$id=(int)$this->db->insertID();}
        if($file&&method_exists($file,'isValid')&&$file->isValid()){$doc=$this->storeUploadedFile($procurementId,$admin,'warranty_document',$file,'warranty',$id,(int)($data['po_id']??0)?:null,(int)($data['grn_id']??0)?:null);if($doc)$this->db->table('amserp_procurement_warranties')->where('id',$id)->update(array('document_id'=>(int)$doc['id']));}
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'warranty.saved',$case['status'],$admin,array('warranty_id'=>$id,'record_type'=>$data['record_type']));return$this->findCase($procurementId,$admin);
    }

    public function createReturn($procurementId, array $admin, array $input, $file = null)
    {
        $case=$this->requireCase($procurementId,$admin);
        if((string)$case['asset_type']!=='physical')throw new \RuntimeException('Purchase Return Notes apply only to physical assets.');
        $po=$this->latestPo((int)$procurementId);
        if(!$po||($po['vendor_accept_status']??'')!=='accepted')throw new \RuntimeException('An accepted purchase order is required before a PRN can be created.');
        $grnId=(int)($input['grn_id']??0);
        $grn=$this->db->table('amserp_procurement_grns')->where('id',$grnId)->where('procurement_id',(int)$procurementId)->where('po_id',(int)$po['id'])->where('grn_type','purchase')->where('deleted',0)->get(1)->getRowArray();
        if(!$grn)throw new \InvalidArgumentException('Choose the original purchase GRN for this return.');
        $reason=trim((string)($input['reason']??''));
        if($reason==='')throw new \InvalidArgumentException('Return reason is required.');
        $reasonCode=$this->clean($input['reason_code']??'',40);
        if($reasonCode==='')throw new \InvalidArgumentException('Choose a return reason category.');
        $quantity=max(1,(int)($input['quantity']??1));
        $usedRow=$this->db->table('amserp_procurement_returns')
            ->select('COALESCE(SUM(accepted_return_quantity),0) AS used_accepted,COALESCE(SUM(rejected_return_quantity),0) AS used_rejected',false)
            ->where('grn_id',$grnId)->where('deleted',0)
            ->whereNotIn('status',array('vendor_rejected','cancelled','void'))->get(1)->getRowArray();
        $availableAccepted=max(0,(int)($grn['accepted_qty']??0)-(int)($usedRow['used_accepted']??0));
        $availableRejected=max(0,(int)($grn['rejected_qty']??0)-(int)($usedRow['used_rejected']??0));
        $available=$availableAccepted+$availableRejected;
        if($quantity>$available)throw new \InvalidArgumentException('PRN quantity exceeds the remaining returnable quantity on '.$grn['grn_no'].'. Available: '.$available.'.');
        $rejectedReturnQty=min($quantity,$availableRejected);
        $acceptedReturnQty=$quantity-$rejectedReturnQty;
        $basis=$acceptedReturnQty>0&&$rejectedReturnQty>0?'mixed':($acceptedReturnQty>0?'accepted':'rejected');
        $resolution=strtolower(trim((string)($input['resolution']??'')));
        if(!in_array($resolution,array('replacement','refund'),true))throw new \InvalidArgumentException('Choose Replacement or Return & refund.');

        // Commercial basis is always the accepted PO (and invoice on the GRN when present).
        $referenceType='purchase_order';
        $referenceNo=$this->clean($po['po_no']??'',160);
        $returnPolicy=trim((string)($po['return_terms']??''));
        $replacementPolicy=trim((string)($po['replacement_terms']??$grn['replacement_terms']??''));
        if($replacementPolicy===''){
            $replacementPolicy=$resolution==='replacement'
                ? 'Vendor to replace the returned quantity under the purchase order / invoice terms.'
                : '';
        }
        if($returnPolicy===''){
            $returnPolicy='Return accepted under the purchase order terms.';
        }
        $prnDate=$this->dateOrNull($input['prn_date']??'')?:date('Y-m-d');
        $replacementDue=$this->dateOrNull($input['replacement_due_date']??'');
        if($resolution==='replacement'&&!$replacementDue)throw new \InvalidArgumentException('Promised replacement date is required.');
        if($replacementDue&&strtotime($replacementDue)<strtotime($prnDate))throw new \InvalidArgumentException('Replacement date cannot be earlier than the PRN date.');
        $refundAmount=max(0,(float)($input['refund_amount']??0));
        if($resolution==='refund'&&$refundAmount<=0)throw new \InvalidArgumentException('Expected refund amount is required.');
        $brandId=(int)$case['brand_id'];$now=date('Y-m-d H:i:s');
        $no=$this->nextNumber('amserp_procurement_returns','return_no','PRN-'.date('Ym').'-',$brandId);
        $this->db->table('amserp_procurement_returns')->insert(array(
            'brand_id'=>$brandId,'procurement_id'=>(int)$procurementId,'po_id'=>(int)$po['id'],'grn_id'=>$grnId,'return_no'=>$no,
            'return_type'=>'purchase_return_note','prn_date'=>$prnDate,'quantity'=>$quantity,'quantity_basis'=>$basis,
            'accepted_return_quantity'=>$acceptedReturnQty,'rejected_return_quantity'=>$rejectedReturnQty,'reason_code'=>$reasonCode,'reason'=>$reason,
            'condition_status'=>$this->clean($input['condition_status']??'',40)?:null,'serial_numbers'=>trim((string)($input['serial_numbers']??''))?:null,'resolution'=>$resolution,
            'vendor_status'=>'awaiting_response','vendor_email_status'=>'not_sent','rma_no'=>$this->clean($input['rma_no']??'',100)?:null,
            'commercial_reference_type'=>$referenceType,'commercial_reference_no'=>$referenceNo,
            'return_policy_snapshot'=>$returnPolicy?:null,'replacement_policy_snapshot'=>$replacementPolicy?:null,
            'refund_amount'=>$refundAmount,'credit_amount'=>0,'replacement_reference'=>null,
            'replacement_due_date'=>$replacementDue,'resolved_quantity'=>0,
            'status'=>'vendor_review','requested_at'=>$now,'created_by_user_id'=>$this->actorId($admin),'created_at'=>$now,'updated_at'=>$now,'deleted'=>0,
        ));
        $returnId=(int)$this->db->insertID();
        if($file&&method_exists($file,'isValid')&&$file->isValid())$this->storeUploadedFile($procurementId,$admin,'prn_evidence',$file,'return',$returnId,(int)$po['id'],$grnId,null,$returnId);
        $this->recalculateCommercials((int)$procurementId);
        $this->recalculatePhysicalFulfillment((int)$procurementId);
        $this->logEvent($brandId,(int)$procurementId,'prn.created','return_open',$admin,array(
            'return_id'=>$returnId,'return_no'=>$no,'grn_id'=>$grnId,'quantity'=>$quantity,'quantity_basis'=>$basis,
            'accepted_return_quantity'=>$acceptedReturnQty,'rejected_return_quantity'=>$rejectedReturnQty,
            'resolution'=>$resolution,'commercial_reference_type'=>$referenceType,'commercial_reference_no'=>$referenceNo,'replacement_due_date'=>$replacementDue,
        ));
        try{
            return $this->sendPrnToVendor((int)$procurementId,$admin,$returnId);
        }catch(\Throwable $e){
            $this->db->table('amserp_procurement_returns')->where('id',$returnId)->update(array(
                'vendor_email_status'=>'failed','vendor_email_error'=>$e->getMessage(),'updated_at'=>date('Y-m-d H:i:s'),
            ));
            $this->logEvent($brandId,(int)$procurementId,'prn.email_failed','return_open',$admin,array('return_id'=>$returnId,'return_no'=>$no,'message'=>$e->getMessage()));
            return$this->findCase($procurementId,$admin);
        }
    }

    public function sendPrnToVendor($procurementId,array $admin,$returnId)
    {
        $case=$this->requireCase($procurementId,$admin);
        $row=$this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->where('procurement_id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();
        if(!$row)throw new \RuntimeException('Purchase Return Note not found.');
        if(in_array((string)$row['status'],array('vendor_accepted','goods_returned','replacement_pending','refund_pending','refund_completed','resolved','closed'),true))throw new \RuntimeException('This PRN has already moved beyond vendor review.');
        $po=$this->latestPo((int)$procurementId);
        $vendor=$po?$this->db->table('amserp_vendors')->where('id',(int)$po['vendor_id'])->where('deleted',0)->get(1)->getRowArray():null;
        if(!$vendor||!filter_var((string)($vendor['email']??''),FILTER_VALIDATE_EMAIL))throw new \RuntimeException('The selected PO vendor has no valid email address.');
        $portal=new AmsVendorQuotationModel();
        $token=$portal->makeToken();
        $url=$this->publicPrnUrl($token,(int)$case['brand_id']);
        $print=$this->publicPrnPrintUrl($token,(int)$case['brand_id']);
        $subject='Purchase Return Note '.$row['return_no'].' — '.$case['product_name'];
        $body=$this->prnEmailBody($case,$row,$vendor,$url,$print);
        $result=(new AmsMailService())->send((string)$vendor['email'],$subject,$body,strip_tags($body),(int)$case['brand_id'],array('public_email'=>true,'vendor_email'=>true));
        $now=date('Y-m-d H:i:s');
        if(empty($result['success'])){
            $this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->update(array(
                'vendor_token'=>null,'vendor_token_hash'=>null,'vendor_portal_url'=>null,'vendor_email_status'=>'failed',
                'vendor_email_error'=>(string)($result['message']??'Email failed'),'updated_at'=>$now,
            ));
            throw new \RuntimeException('PRN email failed: '.(string)($result['message']??'Unknown mail error'));
        }
        $this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->update(array(
            'vendor_token'=>null,'vendor_token_hash'=>$portal->hashToken($token),
            'token_expires_at'=>date('Y-m-d H:i:s', strtotime('+30 days')),
            'vendor_portal_url'=>null,'vendor_email_status'=>'sent','vendor_email_error'=>null,
            'vendor_email_sent_at'=>$now,'vendor_status'=>'awaiting_response','status'=>'vendor_review','updated_at'=>$now,
        ));
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'prn.sent_to_vendor','return_open',$admin,array(
            'return_id'=>(int)$returnId,'return_no'=>$row['return_no'],'vendor_email'=>$vendor['email'],
        ));
        return$this->findCase($procurementId,$admin);
    }

    public function publicPrnData($token)
    {
        $token=trim((string)$token);
        if($token==='')return null;
        $hash=(new AmsVendorQuotationModel())->hashToken($token);
        $row=$this->db->table('amserp_procurement_returns r')
            ->select('r.*,p.procurement_no,p.product_name,p.category,p.specifications,p.currency,p.billing_entity,p.delivery_address,p.brand_id AS case_brand_id,p.status AS procurement_status,
                po.po_no,po.vendor_id,g.grn_no AS source_grn_no,g.invoice_no AS source_invoice_no,g.delivery_date AS source_delivery_date,
                v.name AS vendor_name,v.email AS vendor_email,v.contact_person,v.address AS vendor_address',false)
            ->join('amserp_procurements p','p.id=r.procurement_id','inner')
            ->join('amserp_purchase_orders po','po.id=r.po_id','left')
            ->join('amserp_procurement_grns g','g.id=r.grn_id','left')
            ->join('amserp_vendors v','v.id=po.vendor_id','left')
            ->groupStart()->where('r.vendor_token_hash',$hash)->orWhere('r.vendor_token',$token)->groupEnd()
            ->where('r.deleted',0)->where('p.deleted',0)->get(1)->getRowArray();
        if(!$row)return null;
        $status=(string)($row['status']??'');
        $expired=!empty($row['token_expires_at'])&&strtotime((string)$row['token_expires_at'])<time();
        $procurementTerminal=in_array(strtolower((string)($row['procurement_status']??'')),array('completed','closed','cancelled','rejected'),true);
        $row['_portal_state']=$status==='vendor_accepted'?'accepted':($status==='vendor_rejected'?'rejected':($expired||$procurementTerminal||in_array($status,array('goods_returned','replacement_pending','refund_pending','refund_completed','resolved','closed','cancelled','void'),true)?'expired':'open'));
        return$row;
    }

    public function submitVendorPrnResponse($token,array $input,array $files=array())
    {
        $row=$this->publicPrnData($token);
        if(!$row||($row['_portal_state']??'')!=='open')throw new \RuntimeException('This PRN response link is no longer available.');
        $decision=strtolower(trim((string)($input['decision']??'')));
        if(!in_array($decision,array('accept','reject'),true))throw new \InvalidArgumentException('Choose Accept or Reject.');
        $now=date('Y-m-d H:i:s');
        if($decision==='reject'){
            $reason=trim((string)($input['reject_reason']??''));
            if($reason==='')throw new \InvalidArgumentException('Rejection reason is required.');
            $this->db->table('amserp_procurement_returns')->where('id',(int)$row['id'])->update(array(
                'vendor_status'=>'rejected','status'=>'vendor_rejected','vendor_response_at'=>$now,
                'vendor_rejection_reason'=>$reason,'vendor_token'=>null,'vendor_token_hash'=>null,'vendor_portal_url'=>null,'updated_at'=>$now,
            ));
            $this->recalculatePhysicalFulfillment((int)$row['procurement_id']);
            $this->logEvent((int)$row['case_brand_id'],(int)$row['procurement_id'],'prn.vendor_rejected','vendor_rejected',array(),array(
                'return_id'=>(int)$row['id'],'return_no'=>$row['return_no'],'reason'=>$reason,
            ));
            return array('return_no'=>$row['return_no'],'decision'=>'rejected','message'=>'The Purchase Return Note was rejected and the buyer has been notified.');
        }
        $ackFile=$files['acknowledgement_file']??null;
        if(!$ackFile||!method_exists($ackFile,'isValid')||!$ackFile->isValid())throw new \InvalidArgumentException('Signed vendor acknowledgement is required when accepting the PRN.');
        $ackNo=$this->clean($input['acknowledgement_no']??'',100);
        if($ackNo==='')throw new \InvalidArgumentException('Acknowledgement number is required.');
        $rma=$this->clean($input['rma_no']??'',100);
        $actor=array(
            'id'=>0,
            'brand_id'=>(int)($row['case_brand_id']??$row['brand_id']??0),
            'full_name'=>(string)($row['vendor_name']??'Vendor'),
        );
        if((int)$actor['brand_id']<=0)throw new \RuntimeException('Purchase Return Note is missing brand context.');
        $this->storeUploadedFile((int)$row['procurement_id'],$actor,'vendor_acknowledgement',$ackFile,'return',(int)$row['id'],(int)($row['po_id']??0),(int)($row['grn_id']??0),null,(int)$row['id']);
        $this->db->table('amserp_procurement_returns')->where('id',(int)$row['id'])->update(array(
            'vendor_status'=>'accepted','status'=>'vendor_accepted','vendor_response_at'=>$now,'vendor_acknowledged_at'=>$now,
            'vendor_acknowledgement_no'=>$ackNo,'rma_no'=>$rma?:($row['rma_no']??null),'vendor_rejection_reason'=>null,
            'vendor_token'=>null,'vendor_token_hash'=>null,'vendor_portal_url'=>null,'updated_at'=>$now,
        ));
        $this->logEvent((int)$row['case_brand_id'],(int)$row['procurement_id'],'prn.vendor_accepted','return_open',$actor,array(
            'return_id'=>(int)$row['id'],'return_no'=>$row['return_no'],'acknowledgement_no'=>$ackNo,'rma_no'=>$rma,
        ));
        return array('return_no'=>$row['return_no'],'decision'=>'accepted','message'=>'The Purchase Return Note was accepted and the signed acknowledgement was attached.');
    }

    public function printablePrnHtmlByToken($token)
    {
        $row=$this->publicPrnData($token);
        if(!$row)return'';
        $row['documents']=$this->db->table('amserp_procurement_documents')->where('return_id',(int)$row['id'])->where('deleted',0)->orderBy('id','ASC')->get()->getResultArray();
        $replacement=$this->db->table('amserp_procurement_grns')->selectSum('accepted_qty','accepted')->where('return_id',(int)$row['id'])->where('grn_type','replacement')->where('deleted',0)->get(1)->getRowArray();
        $row['replacement_accepted_qty']=(int)($replacement['accepted']??0);
        return$this->buildPrintablePrnHtml($row);
    }

    public function recordReturnedGoods($procurementId,array $admin,$returnId,array $input,$file=null)
    {
        $case=$this->requireCase($procurementId,$admin);
        $row=$this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->where('procurement_id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();
        if(!$row)throw new \RuntimeException('Purchase Return Note not found.');
        if((string)$row['status']!=='vendor_accepted')throw new \RuntimeException('The vendor must accept and acknowledge the PRN before goods are returned.');
        $dispatchDate=$this->dateOrNull($input['dispatch_date']??'');
        $dispatchReference=$this->clean($input['dispatch_reference']??'',160);
        if(!$dispatchDate||$dispatchReference==='')throw new \InvalidArgumentException('Vendor pickup / return date and reference are required.');
        if(!$file||!method_exists($file,'isValid')||!$file->isValid())throw new \InvalidArgumentException('Return pickup, challan or dispatch proof is required.');
        $this->storeUploadedFile($procurementId,$admin,'return_dispatch_proof',$file,'return',(int)$returnId,(int)($row['po_id']??0),(int)($row['grn_id']??0),null,(int)$returnId);
        $now=date('Y-m-d H:i:s');
        $notes=trim((string)($input['notes']??$input['resolution_notes']??''));
        $this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->update(array(
            'dispatch_date'=>$dispatchDate,'dispatch_method'=>$this->clean($input['dispatch_method']??'',80)?:null,
            'dispatch_reference'=>$dispatchReference,'vendor_status'=>'received_by_vendor','status'=>'goods_returned',
            'resolution_notes'=>$notes!==''?$notes:($row['resolution_notes']??null),
            'updated_at'=>$now,
        ));
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'prn.goods_returned','return_open',$admin,array(
            'return_id'=>(int)$returnId,'return_no'=>$row['return_no'],'dispatch_date'=>$dispatchDate,'dispatch_reference'=>$dispatchReference,
        ));
        return$this->findCase($procurementId,$admin);
    }

    public function completeRefundPrn($procurementId,array $admin,$returnId)
    {
        $case=$this->requireCase($procurementId,$admin);
        $row=$this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->where('procurement_id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();
        if(!$row||($row['resolution']??'')!=='refund')throw new \RuntimeException('Return & refund PRN not found.');
        if((string)$row['status']==='resolved'){
            return $this->findCase($procurementId,$admin);
        }
        if(!in_array((string)$row['status'],array('refund_completed','resolved'),true)){
            // Allow close when finance link is already paid (auto-resolve path may have raced).
            $paidLink=$this->db->table('amserp_procurement_finance_links')->where('procurement_id',(int)$procurementId)->where('return_id',(int)$returnId)->where('purpose','refund')->where('status','paid')->orderBy('id','DESC')->get(1)->getRowArray();
            if(!$paidLink && (string)$row['status']!=='refund_completed'){
                throw new \RuntimeException('Refund must be completed before the PRN can be closed.');
            }
        }
        $link=$this->db->table('amserp_procurement_finance_links')->where('procurement_id',(int)$procurementId)->where('return_id',(int)$returnId)->where('purpose','refund')->where('status','paid')->orderBy('id','DESC')->get(1)->getRowArray();
        if(!$link)throw new \RuntimeException('Refund completion is not available for this PRN.');
        $now=date('Y-m-d H:i:s');
        $this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->update(array(
            'status'=>'resolved','vendor_status'=>'resolved','settled_on'=>date('Y-m-d'),
            'settlement_reference'=>(string)($link['erp_request_no']??''),'resolved_quantity'=>(int)$row['quantity'],'resolved_at'=>$now,'updated_at'=>$now,
        ));
        $this->recalculateCommercials((int)$procurementId);
        $fulfillment=$this->recalculatePhysicalFulfillment((int)$procurementId);
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'prn.refund_closed',(string)$fulfillment['status'],$admin,array(
            'return_id'=>(int)$returnId,'return_no'=>$row['return_no'],'finance_request_no'=>$link['erp_request_no']??'',
        ));
        return$this->findCase($procurementId,$admin);
    }

    /**
     * Buyer acknowledges and archives a finished or vendor-rejected PRN.
     * Allowed from: resolved (happy path done), vendor_rejected, refund_rejected.
     */
    public function closePrn($procurementId, array $admin, $returnId, array $input = array())
    {
        $case = $this->requireCase($procurementId, $admin);
        $returnId = (int) $returnId;
        $row = $this->db->table('amserp_procurement_returns')
            ->where('id', $returnId)
            ->where('procurement_id', (int) $procurementId)
            ->where('deleted', 0)
            ->get(1)->getRowArray();
        if (!$row) {
            throw new \RuntimeException('Purchase Return Note not found.');
        }
        $status = strtolower((string) ($row['status'] ?? ''));
        if ($status === 'closed') {
            return $this->findCase($procurementId, $admin);
        }
        $closable = array('resolved', 'vendor_rejected', 'refund_rejected');
        if (!in_array($status, $closable, true)) {
            throw new \RuntimeException('This PRN can be closed only after it is resolved, vendor-rejected, or refund-rejected.');
        }
        $note = trim((string) ($input['resolution_notes'] ?? $input['notes'] ?? $input['close_reason'] ?? ''));
        $now = date('Y-m-d H:i:s');
        $update = array(
            'status' => 'closed',
            'updated_at' => $now,
        );
        if ($status === 'resolved' || empty($row['resolved_at'])) {
            $update['resolved_at'] = $row['resolved_at'] ?: $now;
            $update['resolved_quantity'] = (int) ($row['resolved_quantity'] ?? $row['quantity'] ?? 0);
        }
        if ($note !== '') {
            $existing = trim((string) ($row['resolution_notes'] ?? ''));
            $update['resolution_notes'] = $existing !== '' ? ($existing . "\n" . $note) : $note;
        }
        if ($status === 'vendor_rejected') {
            $update['vendor_status'] = 'rejected';
        }
        $this->db->table('amserp_procurement_returns')->where('id', $returnId)->update($update);
        $this->recalculatePhysicalFulfillment((int) $procurementId);
        $this->logEvent((int) $case['brand_id'], (int) $procurementId, 'prn.closed', 'closed', $admin, array(
            'return_id' => $returnId,
            'return_no' => $row['return_no'],
            'previous_status' => $status,
            'note' => $note,
        ));
        return $this->findCase($procurementId, $admin);
    }

    public function updateReturn($procurementId,array $admin,$returnId,array $input,$file=null)
    {
        $case=$this->requireCase($procurementId,$admin);
        if((string)$case['asset_type']!=='physical')throw new \RuntimeException('PRN updates apply only to physical assets.');
        $row=$this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->where('procurement_id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();
        if(!$row)throw new \RuntimeException('Purchase Return Note not found.');
        $allowedStatuses=array('requested','vendor_acknowledged','approved','goods_ready','in_transit','received_by_vendor','replacement_pending','refund_pending','credit_pending','resolved','vendor_rejected','closed');
        $status=strtolower($this->clean($input['status']??$row['status'],40));
        if(!in_array($status,$allowedStatuses,true))throw new \InvalidArgumentException('Choose a valid PRN status.');
        $vendorStatus=strtolower($this->clean($input['vendor_status']??$row['vendor_status'],40));
        $allowedVendorStatuses=array('requested','acknowledged','approved','rejected','pickup_scheduled','goods_in_transit','received_by_vendor','processing','resolved');
        if(!in_array($vendorStatus,$allowedVendorStatuses,true))throw new \InvalidArgumentException('Choose a valid vendor status.');
        $replacementDue=$this->dateOrNull($input['replacement_due_date']??$row['replacement_due_date']??'');
        if(($row['resolution']??'')==='replacement'&&!$replacementDue)throw new \InvalidArgumentException('Promised replacement date is required until the replacement is completed.');
        $dispatchDate=$this->dateOrNull($input['dispatch_date']??$row['dispatch_date']??'');
        $dispatchReference=$this->clean($input['dispatch_reference']??$row['dispatch_reference']??'',160);
        if(in_array($status,array('in_transit','received_by_vendor'),true)&&(!$dispatchDate||$dispatchReference===''))throw new \InvalidArgumentException('Return dispatch date and tracking / challan reference are required.');
        $settledOn=$this->dateOrNull($input['settled_on']??$row['settled_on']??'');
        $settlementReference=$this->clean($input['settlement_reference']??$row['settlement_reference']??'',160);
        if(in_array($status,array('resolved','closed'),true)&&in_array((string)$row['resolution'],array('refund','credit_note'),true)&&(!$settledOn||$settlementReference==='')){
            throw new \InvalidArgumentException('Settlement date and refund / credit-note reference are required before resolving this PRN.');
        }
        if(in_array($status,array('resolved','closed'),true)&&($row['resolution']??'')==='replacement'){
            $replacement=$this->db->table('amserp_procurement_grns')->selectSum('accepted_qty','accepted')->where('return_id',(int)$returnId)->where('grn_type','replacement')->where('deleted',0)->get(1)->getRowArray();
            if((int)($replacement['accepted']??0)<(int)($row['quantity']??0))throw new \RuntimeException('Record and accept the complete replacement quantity through Replacement GRN before resolving this PRN.');
        }
        $documentType=$this->clean($input['document_type']??'return_document',40);
        $allowedDocumentTypes=array('return_document','vendor_acknowledgement','return_dispatch_proof','refund_receipt','credit_note','vendor_correspondence');
        if(!in_array($documentType,$allowedDocumentTypes,true))$documentType='return_document';
        if(in_array($status,array('resolved','closed'),true)&&($row['resolution']??'')==='refund'&&$file&&method_exists($file,'isValid')&&$file->isValid())$documentType='refund_receipt';
        if(in_array($status,array('resolved','closed'),true)&&($row['resolution']??'')==='credit_note'&&$file&&method_exists($file,'isValid')&&$file->isValid())$documentType='credit_note';
        if(in_array($status,array('resolved','closed'),true)&&in_array((string)$row['resolution'],array('refund','credit_note'),true)&&(!$file||!method_exists($file,'isValid')||!$file->isValid())){
            $requiredDoc=($row['resolution']??'')==='refund'?'refund_receipt':'credit_note';
            $hasProof=$this->db->table('amserp_procurement_documents')->where('return_id',(int)$returnId)->where('doc_type',$requiredDoc)->where('deleted',0)->countAllResults()>0;
            if(!$hasProof)throw new \InvalidArgumentException((($row['resolution']??'')==='refund'?'Refund receipt':'Vendor credit note').' is required before resolving this PRN.');
        }
        $now=date('Y-m-d H:i:s');
        $data=array(
            'vendor_status'=>$vendorStatus,'rma_no'=>$this->clean($input['rma_no']??$row['rma_no'],100)?:null,'status'=>$status,
            'replacement_reference'=>$this->clean($input['replacement_reference']??$row['replacement_reference'],160)?:null,
            'replacement_due_date'=>$replacementDue,'dispatch_date'=>$dispatchDate,
            'dispatch_method'=>$this->clean($input['dispatch_method']??$row['dispatch_method'],80)?:null,'dispatch_reference'=>$dispatchReference?:null,
            'settled_on'=>$settledOn,'settlement_reference'=>$settlementReference?:null,
            'resolution_notes'=>trim((string)($input['resolution_notes']??$row['resolution_notes']??''))?:null,'updated_at'=>$now,
        );
        if(in_array($vendorStatus,array('acknowledged','approved','pickup_scheduled','goods_in_transit','received_by_vendor','processing','resolved'),true)&&empty($row['vendor_acknowledged_at']))$data['vendor_acknowledged_at']=$now;
        if(in_array($status,array('resolved','closed'),true)){
            $data['resolved_at']=$now;
            $data['resolved_quantity']=(int)($row['quantity']??0);
        }
        $this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->update($data);
        if($file&&method_exists($file,'isValid')&&$file->isValid()){
            $this->storeUploadedFile($procurementId,$admin,$documentType,$file,'return',(int)$returnId,(int)($row['po_id']??0)?:null,(int)($row['grn_id']??0)?:null,null,(int)$returnId);
        }
        $this->recalculateCommercials((int)$procurementId);
        $fulfillment=$this->recalculatePhysicalFulfillment((int)$procurementId);
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'prn.updated',(string)$fulfillment['status'],$admin,array('return_id'=>(int)$returnId,'return_no'=>$row['return_no'],'status'=>$status,'vendor_status'=>$vendorStatus,'document_type'=>$file?$documentType:null));
        return$this->findCase($procurementId,$admin);
    }

    public function recordReplacementGrn($procurementId,array $admin,$returnId,array $input,array $files=array())
    {
        $case=$this->requireCase($procurementId,$admin);
        if((string)$case['asset_type']!=='physical')throw new \RuntimeException('Replacement GRN applies only to physical assets.');
        $prn=$this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->where('procurement_id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();
        if(!$prn)throw new \RuntimeException('Purchase Return Note not found.');
        if((string)$prn['resolution']!=='replacement')throw new \RuntimeException('Replacement GRN is available only for PRNs resolved by replacement.');
        if(!in_array((string)$prn['status'],array('goods_returned','replacement_pending'),true))throw new \RuntimeException('Record vendor acceptance and returned-goods proof before receiving the replacement.');
        $received=max(0,(int)($input['received_qty']??0));
        $accepted=max(0,(int)($input['accepted_qty']??$received));
        $rejected=max(0,(int)($input['rejected_qty']??max(0,$received-$accepted)));
        $prior=$this->db->table('amserp_procurement_grns')->selectSum('accepted_qty','accepted')->where('return_id',(int)$returnId)->where('grn_type','replacement')->where('deleted',0)->get(1)->getRowArray();
        $remaining=max(0,(int)$prn['quantity']-(int)($prior['accepted']??0));
        if($remaining<=0)throw new \RuntimeException('The full replacement quantity has already been accepted.');
        if($received<=0||$accepted+$rejected>$received)throw new \InvalidArgumentException('Enter valid replacement received, accepted and rejected quantities.');
        if($accepted>$remaining)throw new \InvalidArgumentException('Accepted replacement quantity cannot exceed the outstanding PRN quantity of '.$remaining.'.');
        $po=$this->latestPo((int)$procurementId);
        if(!$po)throw new \RuntimeException('Purchase order is missing.');
        $brandId=(int)$case['brand_id'];$now=date('Y-m-d H:i:s');
        $grnNo=$this->nextNumber('amserp_procurement_grns','grn_no','RGRN-'.date('Ym').'-',$brandId);
        $deliveryDate=$this->dateOrNull($input['delivery_date']??'')?:date('Y-m-d');
        $this->db->table('amserp_procurement_grns')->insert(array(
            'brand_id'=>$brandId,'procurement_id'=>(int)$procurementId,'po_id'=>(int)$po['id'],'grn_no'=>$grnNo,'delivery_date'=>$deliveryDate,
            'delivery_challan_no'=>$this->clean($input['delivery_challan_no']??'',80)?:null,'invoice_no'=>$this->clean($input['invoice_no']??'',80)?:null,
            'invoice_amount'=>max(0,(float)($input['invoice_amount']??0)),'ordered_qty'=>(int)$prn['quantity'],'received_qty'=>$received,'accepted_qty'=>$accepted,'rejected_qty'=>$rejected,
            'received_by'=>$this->clean($input['received_by']??$this->actorName($admin),180),'condition_notes'=>trim((string)($input['condition_notes']??''))?:null,
            'replacement_terms'=>$prn['replacement_policy_snapshot']??null,'grn_type'=>'replacement','source_grn_id'=>(int)($prn['grn_id']??0)?:null,'return_id'=>(int)$returnId,
            'status'=>$rejected>0?'replacement_with_rejection':($accepted<$remaining?'replacement_partial':'replacement_accepted'),
            'created_by_user_id'=>$this->actorId($admin),'created_at'=>$now,'updated_at'=>$now,'deleted'=>0,
        ));
        $grnId=(int)$this->db->insertID();
        foreach(array('invoice_file'=>'replacement_invoice','challan_file'=>'replacement_challan','inspection_file'=>'replacement_inspection') as $field=>$docType){
            $upload=$files[$field]??null;
            if($upload&&method_exists($upload,'isValid')&&$upload->isValid())$this->storeUploadedFile($procurementId,$admin,$docType,$upload,'grn',$grnId,(int)$po['id'],$grnId,null,(int)$returnId);
        }
        $acceptedTotal=(int)($prior['accepted']??0)+$accepted;
        $resolved=$acceptedTotal>=(int)$prn['quantity'];
        $this->db->table('amserp_procurement_returns')->where('id',(int)$returnId)->update(array(
            'replacement_grn_id'=>$grnId,'replacement_received_date'=>$resolved?$deliveryDate:null,'resolved_quantity'=>$acceptedTotal,
            'vendor_status'=>$resolved?'resolved':'processing','status'=>$resolved?'resolved':'replacement_pending','resolved_at'=>$resolved?$now:null,'updated_at'=>$now,
        ));
        $this->recalculateCommercials((int)$procurementId);
        $fulfillment=$this->recalculatePhysicalFulfillment((int)$procurementId);
        $this->logEvent($brandId,(int)$procurementId,'prn.replacement_grn_created',(string)$fulfillment['status'],$admin,array(
            'return_id'=>(int)$returnId,'return_no'=>$prn['return_no'],'grn_id'=>$grnId,'grn_no'=>$grnNo,'accepted_qty'=>$accepted,'rejected_qty'=>$rejected,'resolved'=>$resolved,
        ));
        return$this->findCase($procurementId,$admin);
    }

    public function closeProcurement($procurementId,array $admin,$reason='')
    {
        $case=$this->requireCase($procurementId,$admin);if($case['status']==='completed')throw new \RuntimeException('Completed procurement cannot be cancelled.');
        $now=date('Y-m-d H:i:s');$this->db->table('amserp_procurements')->where('id',(int)$procurementId)->update(array('status'=>'cancelled','stage'=>'closed','close_reason'=>trim((string)$reason)?:null,'closed_at'=>$now,'updated_at'=>$now));
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'procurement.cancelled','cancelled',$admin,array('reason'=>$reason));return$this->findCase($procurementId,$admin);
    }

    public function completeProcurement($procurementId,array $admin)
    {
        $case=$this->requireCase($procurementId,$admin);
        if (in_array((string) ($case['status'] ?? ''), array('completed', 'cancelled'), true)) {
            throw new \RuntimeException('This procurement is already closed.');
        }
        $this->recalculateCommercials((int)$procurementId);
        $fulfillment=$case['asset_type']==='physical'?$this->recalculatePhysicalFulfillment((int)$procurementId):array();
        $case=$this->requireCase($procurementId,$admin);
        if($case['asset_type']==='physical'){
            $purchaseGrnCount=(int)$this->db->table('amserp_procurement_grns')
                ->where('procurement_id',(int)$procurementId)
                ->where('grn_type','purchase')
                ->where('deleted',0)
                ->countAllResults();
            if($purchaseGrnCount<=0){
                throw new \RuntimeException('Record at least one Goods Receipt Note (GRN) before completing procurement.');
            }
            if((int)($fulfillment['open_prns']??0)>0){
                throw new \RuntimeException('Every Purchase Return Note must be resolved before procurement can be completed.');
            }
        } else {
            if(empty($case['activated_at'])){
                throw new \RuntimeException('Record digital activation before completion.');
            }
        }
        $this->setCaseStatus((int)$procurementId,'completed','completed');
        $fresh=$this->db->table('amserp_procurements')->where('id',(int)$procurementId)->get(1)->getRowArray();
        $this->completeSourceRequestIfNeeded($fresh?:$case,$admin);
        $this->logEvent((int)$case['brand_id'],(int)$procurementId,'procurement.completed','completed',$admin,array());
        return$this->findCase($procurementId,$admin);
    }

    /* Helpers */

    protected function emptyReturnMetrics()
    {
        return array('grn_count'=>0,'prn_total'=>0,'open_prns'=>0,'replacement_pending'=>0,'overdue'=>0,'resolved'=>0);
    }

    protected function returnMetricsForCases(array $caseIds)
    {
        $ids=array_values(array_filter(array_unique(array_map('intval',$caseIds))));
        if(empty($ids))return array();
        $map=array();
        foreach($ids as $id)$map[$id]=$this->emptyReturnMetrics();
        $grns=$this->db->table('amserp_procurement_grns')
            ->select('procurement_id,COUNT(*) AS grn_count',false)->whereIn('procurement_id',$ids)->where('grn_type','purchase')->where('deleted',0)
            ->groupBy('procurement_id')->get()->getResultArray();
        foreach($grns as $row)$map[(int)$row['procurement_id']]['grn_count']=(int)$row['grn_count'];
        $today=date('Y-m-d');
        $returns=$this->db->table('amserp_procurement_returns')
            ->select("procurement_id,
                COUNT(*) AS prn_total,
                SUM(CASE WHEN status NOT IN ('resolved','closed','vendor_rejected','refund_rejected','cancelled','void') THEN 1 ELSE 0 END) AS open_prns,
                SUM(CASE WHEN resolution='replacement' AND status NOT IN ('resolved','closed','vendor_rejected','refund_rejected','cancelled','void') THEN 1 ELSE 0 END) AS replacement_pending,
                SUM(CASE WHEN resolution='replacement' AND replacement_due_date IS NOT NULL AND replacement_due_date<".$this->db->escape($today)." AND status NOT IN ('resolved','closed','vendor_rejected','refund_rejected','cancelled','void') THEN 1 ELSE 0 END) AS overdue,
                SUM(CASE WHEN status IN ('resolved','closed') THEN 1 ELSE 0 END) AS resolved",false)
            ->whereIn('procurement_id',$ids)->where('deleted',0)->groupBy('procurement_id')->get()->getResultArray();
        foreach($returns as $row){
            $id=(int)$row['procurement_id'];
            if(!isset($map[$id]))$map[$id]=$this->emptyReturnMetrics();
            foreach(array('prn_total','open_prns','replacement_pending','overdue','resolved') as $key)$map[$id][$key]=(int)($row[$key]??0);
        }
        return $map;
    }

    protected function commercialTotals(array $case)
    {
        $procurementId=(int)($case['id']??0);
        $row=$this->db->table('amserp_procurement_returns')
            ->select("COALESCE(SUM(CASE WHEN resolution='refund' AND status IN ('resolved','closed') THEN refund_amount WHEN resolution='credit_note' AND status IN ('resolved','closed') THEN credit_amount ELSE 0 END),0) AS adjustment",false)
            ->where('procurement_id',$procurementId)->where('deleted',0)->get(1)->getRowArray();
        $approved=max(0,(float)($case['approved_amount']??0));
        $adjustment=min($approved,max(0,(float)($row['adjustment']??0)));
        $net=max(0,$approved-$adjustment);
        $paid=max(0,(float)($case['total_paid']??0));
        return array(
            'approved_amount'=>$approved,
            'return_adjustment_amount'=>$adjustment,
            'net_payable_amount'=>$net,
            'total_paid'=>$paid,
            'outstanding_amount'=>max(0,$net-$paid),
            'overpaid_amount'=>max(0,$paid-$net),
        );
    }

    protected function recalculateCommercials($procurementId)
    {
        $case=$this->db->table('amserp_procurements')->where('id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();
        if(!$case)return array('approved_amount'=>0,'return_adjustment_amount'=>0,'net_payable_amount'=>0,'total_paid'=>0,'outstanding_amount'=>0,'overpaid_amount'=>0);
        $totals=$this->commercialTotals($case);
        $this->db->table('amserp_procurements')->where('id',(int)$procurementId)->update(array(
            'return_adjustment_amount'=>$totals['return_adjustment_amount'],'net_payable_amount'=>$totals['net_payable_amount'],
            'outstanding_amount'=>$totals['outstanding_amount'],'updated_at'=>date('Y-m-d H:i:s'),
        ));
        return $totals;
    }

    protected function physicalFulfillmentTotals(array $case)
    {
        $id=(int)$case['id'];
        $purchase=$this->db->table('amserp_procurement_grns')->selectSum('accepted_qty','accepted')->where('procurement_id',$id)->where('grn_type','purchase')->where('deleted',0)->get(1)->getRowArray();
        $replacement=$this->db->table('amserp_procurement_grns')->selectSum('accepted_qty','accepted')->where('procurement_id',$id)->where('grn_type','replacement')->where('deleted',0)->get(1)->getRowArray();
        $acceptedReturns=$this->db->table('amserp_procurement_returns')->selectSum('accepted_return_quantity','quantity')->where('procurement_id',$id)->where('deleted',0)->whereNotIn('status',array('vendor_rejected','cancelled','void'))->get(1)->getRowArray();
        $nonReplacement=$this->db->table('amserp_procurement_returns')->selectSum('quantity','quantity')->where('procurement_id',$id)->whereIn('resolution',array('refund','credit_note'))->whereIn('status',array('resolved','closed'))->where('deleted',0)->get(1)->getRowArray();
        $open=$this->db->table('amserp_procurement_returns')->where('procurement_id',$id)->where('deleted',0)->whereNotIn('status',array('resolved','closed','vendor_rejected','refund_rejected','cancelled','void'))->countAllResults();
        $effective=max(0,(int)($case['quantity']??0)-(int)($nonReplacement['quantity']??0));
        $fulfilled=max(0,(int)($purchase['accepted']??0)-(int)($acceptedReturns['quantity']??0)+(int)($replacement['accepted']??0));
        return array(
            'purchase_accepted_qty'=>(int)($purchase['accepted']??0),
            'replacement_accepted_qty'=>(int)($replacement['accepted']??0),
            'accepted_return_qty'=>(int)($acceptedReturns['quantity']??0),
            'commercially_reduced_qty'=>(int)($nonReplacement['quantity']??0),
            'effective_quantity_required'=>$effective,
            'fulfilled_quantity'=>$fulfilled,
            'open_prns'=>(int)$open,
        );
    }

    protected function recalculatePhysicalFulfillment($procurementId)
    {
        $case=$this->db->table('amserp_procurements')->where('id',(int)$procurementId)->where('deleted',0)->get(1)->getRowArray();
        if(!$case||($case['asset_type']??'')!=='physical')return array('status'=>$case['status']??'draft','effective_quantity_required'=>(int)($case['quantity']??0),'fulfilled_quantity'=>(int)($case['received_qty']??0),'open_prns'=>0);
        $totals=$this->physicalFulfillmentTotals($case);
        if($totals['open_prns']>0){$status='return_open';$stage='returns';}
        elseif($totals['fulfilled_quantity']>=$totals['effective_quantity_required']){$status='received';$stage='receiving';}
        else{$status='partially_received';$stage='receiving';}
        if(in_array((string)$case['status'],array('cancelled'),true)){$status=(string)$case['status'];$stage=(string)$case['stage'];}
        $this->db->table('amserp_procurements')->where('id',(int)$procurementId)->update(array(
            'received_qty'=>$totals['fulfilled_quantity'],'status'=>$status,'stage'=>$stage,'updated_at'=>date('Y-m-d H:i:s'),
        ));
        $totals['status']=$status;
        return $totals;
    }

    protected function requireCase($id,array $admin){$row=$this->db->table('amserp_procurements')->where('id',(int)$id)->where('brand_id',$this->brandId($admin))->where('deleted',0)->get(1)->getRowArray();if(!$row)throw new \RuntimeException('Procurement case not found.');return$row;}
    protected function selectedQuote($procurementId){return$this->db->table('amserp_procurement_quotations')->where('procurement_id',(int)$procurementId)->where('is_selected',1)->where('deleted',0)->orderBy('id','DESC')->get(1)->getRowArray();}
    protected function latestPo($procurementId){return$this->db->table('amserp_purchase_orders')->where('procurement_id',(int)$procurementId)->where('deleted',0)->orderBy('id','DESC')->get(1)->getRowArray();}
    protected function setCaseStatus($id,$status,$stage){$this->db->table('amserp_procurements')->where('id',(int)$id)->update(array('status'=>$status,'stage'=>$stage,'updated_at'=>date('Y-m-d H:i:s')));}

    protected function decorateCase(array $row)
    {
        $row['status_label']=$this->statusLabel((string)$row['status']);$row['type_label']=$row['asset_type']==='digital'?'Digital':'Physical';$row['amount']=(float)($row['approved_amount']??0);$row['quantity_display']=$row['asset_type']==='digital'?((int)($row['seat_count']??1).' seats'):((int)($row['quantity']??1).' units');return$row;
    }

    protected function decorateFull(array $row,array $admin)
    {
        $row=$this->decorateCase($row);$id=(int)$row['id'];
        $row['vendors']=$this->db->table('amserp_procurement_vendors pv')->select('pv.*,v.vendor_code,v.name,v.email,v.phone,v.contact_person,v.tax_id,v.address,v.bank_reference')->join('amserp_vendors v','v.id=pv.vendor_id','inner')->where('pv.procurement_id',$id)->orderBy('v.name','ASC')->get()->getResultArray();
        $row['quotations']=$this->db->table('amserp_procurement_quotations q')->select('q.*,v.name AS vendor_name,v.vendor_code')->join('amserp_vendors v','v.id=q.vendor_id','left')->where('q.procurement_id',$id)->where('q.deleted',0)->orderBy('q.is_selected','DESC')->orderBy('q.total_amount','ASC')->get()->getResultArray();
        $row['purchase_order']=$this->latestPo($id);
        if($row['purchase_order']){$v=$this->db->table('amserp_vendors')->where('id',(int)$row['purchase_order']['vendor_id'])->get(1)->getRowArray();$row['purchase_order']['vendor_name']=$v['name']??'';$row['purchase_order']['admin_print_url']=site_url('api/v1/asset-management/admin/procurement/po/document/'.(int)$row['purchase_order']['id']);}
        $row['finance']=$this->db->table('amserp_procurement_finance_links')->where('procurement_id',$id)->orderBy('id','DESC')->get()->getResultArray();
        foreach ($row['finance'] as &$financeLink) {
            $financeLink['is_local'] = (int) ($financeLink['erp_request_id'] ?? 0) <= 0;
        }
        unset($financeLink);

        // When Finance is connected, pull approve/reject/paid from shared ERP before rendering UI.
        if (!$this->financeAutoSyncRunning) {
            $pendingErpLinks = array();
            foreach ($row['finance'] as $financeLink) {
                if (strtolower((string) ($financeLink['status'] ?? '')) !== 'pending') {
                    continue;
                }
                if ((int) ($financeLink['erp_request_id'] ?? 0) <= 0) {
                    continue;
                }
                $pendingErpLinks[] = (int) $financeLink['id'];
            }
            if ($pendingErpLinks) {
                $this->financeAutoSyncRunning = true;
                $didSync = false;
                try {
                    foreach ($pendingErpLinks as $linkId) {
                        try {
                            $before = null;
                            foreach ($row['finance'] as $fl) {
                                if ((int) ($fl['id'] ?? 0) === $linkId) {
                                    $before = strtolower((string) ($fl['status'] ?? ''));
                                    break;
                                }
                            }
                            $this->syncFinanceLink($id, $admin, $linkId, false);
                            $after = $this->db->table('amserp_procurement_finance_links')
                                ->select('status')
                                ->where('id', $linkId)
                                ->get(1)->getRowArray();
                            if ($after && strtolower((string) ($after['status'] ?? '')) !== (string) $before) {
                                $didSync = true;
                            }
                        } catch (\Throwable $e) {
                            log_message('error', 'AMS detail finance auto-sync failed for link {id}: {m}', array(
                                'id' => $linkId,
                                'm' => $e->getMessage(),
                            ));
                        }
                    }
                } finally {
                    $this->financeAutoSyncRunning = false;
                }
                if ($didSync) {
                    $fresh = $this->db->table('amserp_procurements')
                        ->where('id', $id)
                        ->where('brand_id', $this->brandId($admin))
                        ->where('deleted', 0)
                        ->get(1)->getRowArray();
                    if ($fresh) {
                        $row = array_merge($row, $this->decorateCase($fresh));
                    }
                    $row['finance'] = $this->db->table('amserp_procurement_finance_links')
                        ->where('procurement_id', $id)
                        ->orderBy('id', 'DESC')
                        ->get()->getResultArray();
                    foreach ($row['finance'] as &$financeLink) {
                        $financeLink['is_local'] = (int) ($financeLink['erp_request_id'] ?? 0) <= 0;
                    }
                    unset($financeLink);
                }
            }
        }

        $financeCap = $this->financeCapability($admin);
        $row['finance_capability'] = (string) ($financeCap['state'] ?? 'unknown');
        $row['has_finance'] = !empty($financeCap['available']);
        $row['finance_unknown'] = !empty($financeCap['unknown']);
        $row['ams_fallback_ok'] = !empty($financeCap['ams_fallback_ok']);
        $row['finance_capability_message'] = (string) ($financeCap['message'] ?? '');
        $row['approval_mode'] = !empty($row['has_finance'])
            ? 'finance'
            : (!empty($row['ams_fallback_ok']) ? 'ams_local' : 'unknown');
        $row['payments']=$this->db->table('amserp_procurement_payments')->where('procurement_id',$id)->where('deleted',0)->orderBy('payment_date','DESC')->orderBy('id','DESC')->get()->getResultArray();
        foreach($row['payments'] as &$payment){
            $payment['receipt_download_url']=(int)($payment['receipt_document_id']??0)>0?site_url('api/v1/asset-management/admin/procurement/documents/'.(int)$payment['receipt_document_id']):null;
        }unset($payment);
        $row['grns']=$this->db->table('amserp_procurement_grns')->where('procurement_id',$id)->where('deleted',0)->orderBy('id','DESC')->get()->getResultArray();
        $row['returns']=$this->db->table('amserp_procurement_returns')->where('procurement_id',$id)->where('deleted',0)->orderBy('id','DESC')->get()->getResultArray();
        $row['warranties']=$this->db->table('amserp_procurement_warranties')->where('procurement_id',$id)->where('deleted',0)->orderBy('id','DESC')->get()->getResultArray();
        $row['documents']=$this->db->table('amserp_procurement_documents')->where('procurement_id',$id)->where('deleted',0)->orderBy('id','DESC')->get()->getResultArray();
        $quoteDocumentMap=array();$returnDocumentMap=array();$grnDocumentMap=array();
        foreach($row['documents'] as &$doc){
            $doc['download_url']=site_url('api/v1/asset-management/admin/procurement/documents/'.(int)$doc['id']);
            if((string)($doc['entity_type']??'')==='quotation' && (int)($doc['entity_id']??0)>0){
                $quoteDocumentMap[(int)$doc['entity_id']][]=$doc;
            }
            if((int)($doc['return_id']??0)>0)$returnDocumentMap[(int)$doc['return_id']][]=$doc;
            if((int)($doc['grn_id']??0)>0)$grnDocumentMap[(int)$doc['grn_id']][]=$doc;
        }unset($doc);
        foreach($row['quotations'] as &$quotation){
            $quotation['documents']=$quoteDocumentMap[(int)$quotation['id']]??array();
            $quotation['document_count']=count($quotation['documents']);
        }unset($quotation);
        $row['selected_quotation']=null;
        foreach($row['quotations'] as $quotation){
            if((int)($quotation['is_selected']??0)===1){$row['selected_quotation']=$quotation;break;}
        }
        $grnIndex=array();$replacementGrns=array();
        foreach($row['grns'] as $grn){
            $grnIndex[(int)$grn['id']]=$grn;
            if((string)($grn['grn_type']??'purchase')==='replacement'&&(int)($grn['return_id']??0)>0)$replacementGrns[(int)$grn['return_id']][]=$grn;
        }
        $usedByGrn=array();
        foreach($row['returns'] as $return){
            if(in_array((string)($return['status']??''),array('vendor_rejected','cancelled','void'),true))continue;
            $source=(int)($return['grn_id']??0);
            if($source>0){
                $usedByGrn[$source]['accepted']=(int)($usedByGrn[$source]['accepted']??0)+(int)($return['accepted_return_quantity']??0);
                $usedByGrn[$source]['rejected']=(int)($usedByGrn[$source]['rejected']??0)+(int)($return['rejected_return_quantity']??0);
            }
        }
        foreach($row['grns'] as &$grn){
            $grnId=(int)$grn['id'];$grn['documents']=$grnDocumentMap[$grnId]??array();
            if((string)($grn['grn_type']??'purchase')==='purchase'){
                $grn['returnable_accepted_qty']=max(0,(int)($grn['accepted_qty']??0)-(int)($usedByGrn[$grnId]['accepted']??0));
                $grn['returnable_rejected_qty']=max(0,(int)($grn['rejected_qty']??0)-(int)($usedByGrn[$grnId]['rejected']??0));
                $grn['returnable_qty']=$grn['returnable_accepted_qty']+$grn['returnable_rejected_qty'];
            }else{
                $grn['returnable_accepted_qty']=0;$grn['returnable_rejected_qty']=0;$grn['returnable_qty']=0;
            }
        }unset($grn);
        $openStatuses=array('resolved','closed','vendor_rejected','refund_rejected','cancelled','void');
        foreach($row['returns'] as &$return){
            $returnId=(int)$return['id'];
            $return['documents']=$returnDocumentMap[$returnId]??array();
            $return['finance_links']=array_values(array_filter($row['finance'],function($link)use($returnId){
                return (int)($link['return_id']??0)===$returnId&&(string)($link['purpose']??'')==='refund';
            }));
            $return['refund_finance_link']=$return['finance_links'][0]??null;
            $return['source_grn']=$grnIndex[(int)($return['grn_id']??0)]??null;
            $return['replacement_grns']=$replacementGrns[$returnId]??array();
            $replacementAccepted=0;
            foreach($return['replacement_grns'] as $replacementGrn)$replacementAccepted+=(int)($replacementGrn['accepted_qty']??0);
            $return['replacement_accepted_qty']=$replacementAccepted;
            $return['replacement_outstanding_qty']=max(0,(int)($return['quantity']??0)-$replacementAccepted);
            $return['print_url']=site_url('api/v1/asset-management/admin/procurement/prn/document/'.$returnId);
            $isOpen=!in_array((string)($return['status']??''),$openStatuses,true);
            $due=(string)($return['replacement_due_date']??'');
            $return['is_overdue']=$isOpen&&($return['resolution']??'')==='replacement'&&$due!==''&&strtotime($due)<strtotime(date('Y-m-d'));
            $return['days_to_replacement']=$due!==''?(int)floor((strtotime($due)-strtotime(date('Y-m-d')))/86400):null;
        }unset($return);
        $commercial=$this->commercialTotals($row);
        foreach($commercial as $key=>$value)$row[$key]=$value;
        if((string)$row['asset_type']==='physical'){
            $fulfillment=$this->physicalFulfillmentTotals($row);
            foreach($fulfillment as $key=>$value)$row[$key]=$value;
        }else{
            $row['effective_quantity_required']=(int)($row['seat_count']??0);
            $row['fulfilled_quantity']=(int)($row['seat_count']??0);
            $row['open_prns']=0;
        }
        $metricMap=$this->returnMetricsForCases(array($id));
        $row['return_metrics']=$metricMap[$id]??$this->emptyReturnMetrics();
        $row['quotation_gate']=$this->quotationSelectionGate($row);
        $row['events']=$this->db->table('amserp_procurement_events')->where('procurement_id',$id)->orderBy('id','DESC')->get(100)->getResultArray();
        $row['actions']=$this->actionsFor($row);
        return$row;
    }

    protected function quotationSelectionGate(array $row)
    {
        if ((string)($row['asset_type']??'') !== 'physical') {
            return array('allowed'=>false,'invited_count'=>0,'submitted_count'=>0,'waiting_count'=>0,'failed_count'=>0,'deadline_passed'=>false,'message'=>'Digital Asset procurement is sent directly to Finance without vendors, RFQs or quotations.');
        }
        $method=(string)($row['sourcing_method']??'');
        $quotes=$row['quotations']??array();
        $vendors=$row['vendors']??array();
        if($method!=='competitive_rfq'){
            return array('allowed'=>count($quotes)>0,'invited_count'=>count($vendors),'submitted_count'=>count($quotes),'waiting_count'=>0,'failed_count'=>0,'deadline_passed'=>false,'message'=>count($quotes)>0?'Direct vendor offer is ready for selection.':'Record at least one vendor offer before selecting.');
        }
        $invited=count($vendors);$submitted=0;$waiting=0;$failed=0;
        foreach($vendors as $vendor){
            $response=strtolower((string)($vendor['response_status']??''));
            $rfq=strtolower((string)($vendor['rfq_status']??''));
            if($response==='submitted'){$submitted++;continue;}
            if(in_array($rfq,array('failed','pending'),true)||in_array($response,array('not_sent','failed'),true)){$failed++;continue;}
            $waiting++;
        }
        $deadline=(string)($row['rfq_response_deadline']??'');
        $deadlinePassed=$deadline!=='' && strtotime($deadline.' 23:59:59')<time();
        $hasQuote=count($quotes)>0;
        $allSubmitted=$invited>0 && $submitted===$invited;
        $allowed=$hasQuote && $failed===0 && ($allSubmitted||$deadlinePassed);
        if(!$hasQuote)$message='No quotation has been received yet. Selection will unlock after at least one valid quotation is submitted.';
        elseif($failed>0)$message=$failed.' vendor RFQ invitation'.($failed===1?' has':'s have').' not been sent successfully. Resolve the failed invitation or remove that vendor before selecting a quotation.';
        elseif(!$allSubmitted&&!$deadlinePassed)$message='Waiting for '.max(0,$invited-$submitted).' of '.$invited.' invited vendor'.($invited===1?'':'s').' to submit. Selection unlocks when all respond or after the RFQ deadline '.($deadline!==''?date('d M Y',strtotime($deadline)):'is reached').'.';
        elseif($deadlinePassed&&!$allSubmitted)$message='RFQ deadline has passed. '.$submitted.' of '.$invited.' invited vendors responded; you may now select from the received quotations.';
        else $message='All invited vendors have submitted. You may compare and select the preferred quotation.';
        return array('allowed'=>$allowed,'invited_count'=>$invited,'submitted_count'=>$submitted,'waiting_count'=>$waiting,'failed_count'=>$failed,'deadline_passed'=>$deadlinePassed,'message'=>$message);
    }

    protected function actionsFor(array $row)
    {
        $status=(string)$row['status'];$type=(string)$row['asset_type'];$method=(string)$row['sourcing_method'];$po=$row['purchase_order']??null;
        $hasWarranty=count($row['warranties']??array())>0;
        $canCreatePrn=false;
        foreach(($row['grns']??array()) as $grn){
            if((string)($grn['grn_type']??'purchase')==='purchase'&&(int)($grn['returnable_qty']??0)>0){$canCreatePrn=true;break;}
        }
        $effective=(int)($row['effective_quantity_required']??$row['quantity']??0);
        $fulfilled=(int)($row['fulfilled_quantity']??$row['received_qty']??0);
        $openPrns=(int)($row['open_prns']??0);
        $fallbackOk = !empty($row['ams_fallback_ok']);
        $financeAvailable = !empty($row['has_finance']);
        $financeUnknown = !empty($row['finance_unknown']);
        $pendingFinance = false;
        foreach (($row['finance'] ?? array()) as $link) {
            if (in_array((string) ($link['purpose'] ?? ''), array('quote_approval', 'digital_purchase', 'refund'), true)
                && strtolower((string) ($link['status'] ?? '')) === 'pending'
            ) {
                $pendingFinance = true;
                break;
            }
        }
        $purchaseGrnCount = 0;
        foreach (($row['grns'] ?? array()) as $grn) {
            if ((string) ($grn['grn_type'] ?? 'purchase') === 'purchase') {
                $purchaseGrnCount++;
            }
        }
        $notClosed = !in_array($status, array('completed', 'cancelled'), true);
        $canCompletePhysical = $type === 'physical' && $notClosed && $purchaseGrnCount > 0 && $openPrns <= 0;
        $canCompleteDigital = $type === 'digital' && $notClosed && !empty($row['activated_at']);
        $completeBlocker = '';
        if ($type === 'physical' && $notClosed) {
            if ($purchaseGrnCount <= 0) {
                $completeBlocker = 'Record a GRN before marking this procurement completed.';
            } elseif ($openPrns > 0) {
                $completeBlocker = 'Resolve open Purchase Return Notes before completing.';
            }
        } elseif ($type === 'digital' && $notClosed && empty($row['activated_at'])) {
            $completeBlocker = 'Activate the digital asset before completing.';
        }
        return array(
            'can_edit'=>in_array($status,array('draft','vendors_added','rfq_open','quotation_review','quote_selected','finance_rejected'),true),
            'can_add_vendors'=>$type==='physical'&&in_array($status,array('draft','vendors_added','rfq_open','quotation_review','finance_rejected'),true),
            'can_send_rfq'=>$type==='physical'&&$method==='competitive_rfq'&&in_array($status,array('vendors_added','rfq_open','finance_rejected'),true),
            'can_add_offer'=>$type==='physical'&&in_array($status,array('draft','vendors_added','rfq_open','quotation_review','finance_rejected'),true),
            'can_select_quotation'=>$type==='physical'&&!empty(($row['quotation_gate']??array('allowed'=>true))['allowed'])&&in_array($status,array('rfq_open','quotation_review','finance_rejected','quote_selected'),true),
            'can_request_quote_finance'=>$type==='physical'&&in_array($status,array('quote_selected','finance_rejected'),true)&&!empty(($row['quotation_gate']??array('allowed'=>true))['allowed']),
            'can_request_digital_finance'=>$type==='digital'&&in_array($status,array('draft','finance_rejected'),true)&&(float)($row['budget_amount']??0)>0,
            'can_approve_finance_fallback'=>$fallbackOk&&$pendingFinance,
            'can_complete_refund_fallback'=>$fallbackOk,
            'can_sync_finance'=>$financeAvailable||$fallbackOk,
            'show_finance_refresh_only'=>$financeAvailable&&!$fallbackOk,
            'finance_capability_error'=>$financeUnknown,
            'finance_capability_message'=>$financeUnknown
                ? (string) (($row['finance_capability_message'] ?? '') !== ''
                    ? $row['finance_capability_message']
                    : 'Could not verify Finance subscription. Retry shortly before approving in Asset Management.')
                : '',
            'can_edit_po'=>$po&&in_array((string)$po['status'],array('draft','rejected'),true),
            'can_send_po'=>$po&&in_array((string)$po['status'],array('draft','rejected'),true),
            'can_record_payment'=>$po&&($po['vendor_accept_status']??'')==='accepted'&&(float)($row['outstanding_amount']??0)>0.009,
            'can_receive'=>$type==='physical'&&$po&&($po['vendor_accept_status']??'')==='accepted'&&$notClosed,
            'can_create_prn'=>$type==='physical'&&$po&&($po['vendor_accept_status']??'')==='accepted'&&$canCreatePrn,
            'can_activate'=>$type==='digital'&&in_array($status,array('finance_approved','activation_pending','po_accepted','advance_payment_pending'),true),
            'can_complete'=>$canCompletePhysical||$canCompleteDigital,
            'show_complete'=>$type==='physical' ? ($notClosed && $purchaseGrnCount > 0) : ($notClosed && !empty($row['activated_at'])),
            'complete_blocker'=>$completeBlocker,
        );
    }

    protected function statusLabel($status){$map=array('draft'=>'Draft','vendors_added'=>'Vendors added','rfq_open'=>'RFQ open','quotation_review'=>'Quotation review','quote_selected'=>'Quote selected','finance_review'=>'Finance review','finance_rejected'=>'Finance rejected','finance_approved'=>'Finance approved','po_draft'=>'PO draft','po_sent'=>'PO sent','po_accepted'=>'Vendor accepted','po_rejected'=>'Vendor rejected','advance_payment_pending'=>'Advance payment pending','payment_rejected'=>'Payment rejected','delivery_pending'=>'Awaiting delivery','partially_received'=>'Partially received','received'=>'Received','activation_pending'=>'Awaiting activation','digital_active'=>'Digital asset active','final_payment_pending'=>'Final payment pending','return_open'=>'PRN open','refund_review'=>'Refund review','completed'=>'Completed','cancelled'=>'Cancelled');return$map[$status]??ucwords(str_replace('_',' ',$status));}

    protected function logEvent($brandId,$procurementId,$type,$status,array $actor,array $payload=array()){$this->db->table('amserp_procurement_events')->insert(array('brand_id'=>(int)$brandId,'procurement_id'=>(int)$procurementId,'event_type'=>$type,'status'=>$status,'actor_user_id'=>$this->actorId($actor)?:null,'actor_name'=>$this->actorName($actor),'payload_json'=>json_encode($payload,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES),'created_at'=>date('Y-m-d H:i:s')));}

    protected function storeUploadedFile($procurementId,array $actor,$docType,$file,$entityType='procurement',$entityId=null,$poId=null,$grnId=null,$financeLinkId=null,$returnId=null)
    {
        if(!$file||!method_exists($file,'isValid')||!$file->isValid()||$file->hasMoved())throw new \InvalidArgumentException('Choose a valid file.');
        $cfg=config('AssetManagement');$max=(int)($cfg->maxUploadBytes??10485760);if($file->getSize()>$max)throw new \InvalidArgumentException('File exceeds the 10 MB upload limit.');
        $ext=strtolower((string)$file->getClientExtension());$allowed=$cfg->allowedUploadExtensions??array('pdf','png','jpg','jpeg','webp','doc','docx');if(!in_array($ext,$allowed,true))throw new \InvalidArgumentException('Unsupported document type.');
        $case=$this->db->table('amserp_procurements')->where('id',(int)$procurementId)->get(1)->getRowArray();if(!$case)throw new \RuntimeException('Procurement case not found.');
        $storedFile=\App\Libraries\AssetManagement\AmsFileStorage::storeUpload($file,$actor,'procurement',(int)$procurementId,$docType);
        $now=date('Y-m-d H:i:s');$this->db->table('amserp_procurement_documents')->insert(array('brand_id'=>(int)$case['brand_id'],'procurement_id'=>(int)$procurementId,'po_id'=>$poId?:null,'grn_id'=>$grnId?:null,'finance_link_id'=>$financeLinkId?:null,'return_id'=>$returnId?:null,'entity_type'=>$entityType,'entity_id'=>$entityId?:null,'doc_type'=>$docType,'file_name'=>$storedFile['original_name'],'file_path'=>$storedFile['relative_path'],'mime_type'=>$storedFile['mime'],'file_size'=>$storedFile['size'],'source'=>$this->actorId($actor)>0?'admin':'vendor','uploaded_by_user_id'=>$this->actorId($actor)?:null,'uploaded_by_name'=>$this->actorName($actor),'created_at'=>$now,'deleted'=>0));
        return$this->db->table('amserp_procurement_documents')->where('id',(int)$this->db->insertID())->get(1)->getRowArray();
    }

    protected function completeSourceRequestIfNeeded(array $case,array $admin){$id=(int)($case['source_request_id']??0);if($id<=0)return;try{(new AssetRequestModel())->markProcurementPipelineComplete($id,$admin,$case);}catch(\Throwable $e){log_message('error','AMS source request completion: {m}',array('m'=>$e->getMessage()));}}
    protected function dateOrNull($v){$v=trim((string)$v);return preg_match('/^\d{4}-\d{2}-\d{2}$/',$v)?$v:null;}
    protected function clean($v,$max){$v=trim(preg_replace('/\s+/',' ',(string)$v));if($max>0&&strlen($v)>$max)$v=substr($v,0,$max);return$v;}

    /**
     * Advance is only for terms that actually require prepayment.
     * "100% after delivery", Net 15/30/45, etc. must not collect an advance invoice.
     */
    public static function paymentTermsRequireAdvance($terms, $advanceHint = 0)
    {
        $t = strtolower(trim(preg_replace('/\s+/', ' ', (string) $terms)));
        if (preg_match('/100%\s*after\s*(delivery|activation)/', $t)) {
            return false;
        }
        if (preg_match('/\bnet\s*\d+/', $t)) {
            return false;
        }
        if (strpos($t, 'advance') !== false) {
            return true;
        }
        if ($t === '' || $t === 'custom') {
            return (float) $advanceHint > 0.009;
        }
        return false;
    }

    public static function normalizeAdvanceForTerms($terms, $total, $advancePercent, $advanceAmount)
    {
        if (!self::paymentTermsRequireAdvance($terms, $advanceAmount)) {
            return array('percent' => 0, 'amount' => 0.0);
        }
        $pct = max(0, min(100, (float) $advancePercent));
        $amt = max(0, min((float) $total, (float) $advanceAmount));
        if ($amt <= 0 && $pct > 0) {
            $amt = round(((float) $total) * $pct / 100, 2);
        }
        return array('percent' => $pct, 'amount' => $amt);
    }

    /**
     * Map asset-request (and other) category labels onto procurement catalog values.
     * Requests use department catalogs such as "Storage Device"; procurement uses "Server & Storage".
     */
    protected function normalizeProcurementCategory($type, $category, array $admin)
    {
        $category = trim((string) $category);
        if ($category === '') {
            return '';
        }
        $meta = $this->meta($admin);
        $allowed = $type === 'digital'
            ? (array) ($meta['digital_categories'] ?? array())
            : (array) ($meta['physical_categories'] ?? array());
        if (in_array($category, $allowed, true)) {
            return $category;
        }
        foreach ($allowed as $option) {
            if (strcasecmp($category, (string) $option) === 0) {
                return (string) $option;
            }
        }

        $key = strtolower(preg_replace('/[^a-z0-9]+/', ' ', $category));
        $key = trim(preg_replace('/\s+/', ' ', $key));
        $map = $type === 'digital' ? array(
            'software license' => 'License / Perpetual Software',
            'saas subscription' => 'SaaS Subscription',
            'cloud resource' => 'Cloud Service',
            'cloud service' => 'Cloud Service',
            'developer tool ide' => 'Developer Tool',
            'developer tool' => 'Developer Tool',
            'api developer access' => 'Developer Tool',
            'security vpn access' => 'Security Software',
            'security software' => 'Security Software',
            'user account application access' => 'Other Digital Asset',
            'domain hosting' => 'Domain & SSL',
            'digital certificate' => 'Domain & SSL',
            'domain ssl' => 'Domain & SSL',
            'accounting software' => 'Data & Analytics',
            'banking payment access' => 'Other Digital Asset',
            'reporting tool' => 'Data & Analytics',
            'hrms access' => 'Other Digital Asset',
            'learning platform' => 'Other Digital Asset',
            'productivity software' => 'Productivity Software',
            'other' => 'Other Digital Asset',
        ) : array(
            'laptop notebook' => 'Computer & Laptop',
            'desktop workstation' => 'Computer & Laptop',
            'computer laptop' => 'Computer & Laptop',
            'monitor display' => 'Monitor & Display',
            'mobile tablet' => 'Mobile & Tablet',
            'server rack equipment' => 'Server & Storage',
            'server storage' => 'Server & Storage',
            'storage device' => 'Server & Storage',
            'network device' => 'Network Equipment',
            'network equipment' => 'Network Equipment',
            'printer scanner' => 'Printer & Scanner',
            'accessory peripheral' => 'Other Physical Asset',
            'ups power' => 'HVAC & Electrical',
            'hvac electrical' => 'HVAC & Electrical',
            'office equipment' => 'Other Physical Asset',
            'furniture' => 'Furniture',
            'other' => 'Other Physical Asset',
            'other physical asset' => 'Other Physical Asset',
        );
        if (isset($map[$key])) {
            return $map[$key];
        }
        foreach ($map as $from => $to) {
            if ($from !== '' && (strpos($key, $from) !== false || strpos($from, $key) !== false)) {
                return $to;
            }
        }

        $fallback = $type === 'digital' ? 'Other Digital Asset' : 'Other Physical Asset';
        return in_array($fallback, $allowed, true) ? $fallback : (string) ($allowed[0] ?? $category);
    }

    protected function rfqEmailBody(array $case,array $vendor,$rfqNo,$deadline,$terms,$url){$name=htmlspecialchars((string)($vendor['vendor_name']??'Vendor'),ENT_QUOTES,'UTF-8');$product=htmlspecialchars((string)$case['product_name'],ENT_QUOTES,'UTF-8');$spec=nl2br(htmlspecialchars((string)($case['specifications']??''),ENT_QUOTES,'UTF-8'));$address=nl2br(htmlspecialchars((string)($case['delivery_address']??'Digital delivery / online activation'),ENT_QUOTES,'UTF-8'));$qty=$case['asset_type']==='digital'?(int)($case['seat_count']??1):(int)($case['quantity']??1);return '<div style="font-family:Arial,sans-serif;max-width:720px;color:#111827"><h2 style="margin-bottom:6px">Request for Quotation '.$rfqNo.'</h2><p>Hello '.$name.',</p><p>Please submit your commercial quotation for <strong>'.$product.'</strong>.</p><table style="border-collapse:collapse;width:100%;font-size:14px"><tr><td style="padding:8px;border:1px solid #e2e8f0">Quantity / seats</td><td style="padding:8px;border:1px solid #e2e8f0"><strong>'.$qty.'</strong></td></tr><tr><td style="padding:8px;border:1px solid #e2e8f0">Respond by</td><td style="padding:8px;border:1px solid #e2e8f0"><strong>'.htmlspecialchars($deadline,ENT_QUOTES,'UTF-8').'</strong></td></tr><tr><td style="padding:8px;border:1px solid #e2e8f0">Delivery / activation</td><td style="padding:8px;border:1px solid #e2e8f0">'.$address.'</td></tr></table><h3>Specifications</h3><p>'.$spec.'</p>'.($terms!==''?'<h3>RFQ terms</h3><p>'.nl2br(htmlspecialchars($terms,ENT_QUOTES,'UTF-8')).'</p>':'').'<p style="margin-top:24px"><a href="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'" style="display:inline-block;padding:11px 18px;background:#D97706;color:#fff;text-decoration:none;border-radius:6px">Open quotation form</a></p><p style="font-size:12px;color:#64748b">Use the secure form to submit pricing, taxes, delivery, warranty, payment terms, return/replacement policy and your quotation document.</p></div>';}
    protected function poEmailBody(array $case,array $po,array $vendor,$url,$print){$vendorName=htmlspecialchars((string)($vendor['name']??'Vendor'),ENT_QUOTES,'UTF-8');$product=htmlspecialchars((string)$case['product_name'],ENT_QUOTES,'UTF-8');return '<div style="font-family:Arial,sans-serif;max-width:720px;color:#111827"><h2>Purchase Order '.$po['po_no'].'</h2><p>Hello '.$vendorName.',</p><p>Our approved purchase order for <strong>'.$product.'</strong> is ready for your acknowledgement.</p><p><strong>Total:</strong> '.htmlspecialchars((string)$po['currency'],ENT_QUOTES,'UTF-8').' '.number_format((float)$po['amount'],2).'<br><strong>Payment terms:</strong> '.htmlspecialchars((string)($po['payment_terms']??'As agreed'),ENT_QUOTES,'UTF-8').'</p><p><a href="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'" style="display:inline-block;padding:11px 18px;background:#D97706;color:#fff;text-decoration:none;border-radius:6px">Review & respond to PO</a> &nbsp; <a href="'.htmlspecialchars($print,ENT_QUOTES,'UTF-8').'">Print PO</a></p><p style="font-size:12px;color:#64748b">Accept or reject the PO from the secure portal. On acceptance you may upload acknowledgement and advance/proforma invoice.</p></div>';}
    protected function prnEmailBody(array $case,array $prn,array $vendor,$url,$print)
    {
        $e=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
        $resolution=($prn['resolution']??'')==='replacement'?'Replacement':'Return & refund';
        return '<div style="font-family:Arial,sans-serif;max-width:720px;color:#111827"><h2>Purchase Return Note '.$e($prn['return_no']??'').'</h2><p>Hello '.$e($vendor['name']??'Vendor').',</p><p>Please review the Purchase Return Note for <strong>'.$e($case['product_name']??'physical asset').'</strong>.</p><table style="border-collapse:collapse;width:100%;font-size:14px"><tr><td style="padding:8px;border:1px solid #e2e8f0">Return quantity</td><td style="padding:8px;border:1px solid #e2e8f0"><strong>'.(int)($prn['quantity']??0).'</strong></td></tr><tr><td style="padding:8px;border:1px solid #e2e8f0">Requested resolution</td><td style="padding:8px;border:1px solid #e2e8f0"><strong>'.$e($resolution).'</strong></td></tr><tr><td style="padding:8px;border:1px solid #e2e8f0">Reason</td><td style="padding:8px;border:1px solid #e2e8f0">'.$e($prn['reason']??'').'</td></tr></table><p style="margin-top:24px"><a href="'.$e($url).'" style="display:inline-block;padding:11px 18px;background:#D97706;color:#fff;text-decoration:none;border-radius:6px">Review & respond to PRN</a> &nbsp; <a href="'.$e($print).'">View / print PRN</a></p><p style="font-size:12px;color:#64748b">Accept or reject from the secure portal. Acceptance requires your acknowledgement number and signed acknowledgement file; the file is retained against this PRN.</p></div>';
    }
    protected function publicPoUrl($token,$brandId=0){$base=(new AmsVendorQuotationModel())->publicBaseUrl($brandId);$path='asset-management/po/public/'.rawurlencode($token);return strpos($base,'index.php')!==false?$base.'/'.$path:$base.'/index.php/'.$path;}
    protected function publicPoPrintUrl($token,$brandId=0){$base=(new AmsVendorQuotationModel())->publicBaseUrl($brandId);$path='asset-management/po/print/'.rawurlencode($token);return strpos($base,'index.php')!==false?$base.'/'.$path:$base.'/index.php/'.$path;}
    protected function publicPrnUrl($token,$brandId=0){$base=(new AmsVendorQuotationModel())->publicBaseUrl($brandId);$path='asset-management/prn/public/'.rawurlencode($token);return strpos($base,'index.php')!==false?$base.'/'.$path:$base.'/index.php/'.$path;}
    protected function publicPrnPrintUrl($token,$brandId=0){$base=(new AmsVendorQuotationModel())->publicBaseUrl($brandId);$path='asset-management/prn/print/'.rawurlencode($token);return strpos($base,'index.php')!==false?$base.'/'.$path:$base.'/index.php/'.$path;}
    protected function buildPrintablePoHtml(array $r)
    {
        $e=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
        $qty=($r['asset_type']??'physical')==='digital'?((int)($r['seat_count']??1).' seats'):((int)($r['quantity']??1).' units');
        return '<!doctype html><html><head><meta charset="utf-8"><title>'.$e($r['po_no']??'Purchase Order').'</title><style>
        :root{--text:#111827;--muted:#64748b;--border:#e2e8f0;--bg:#f8fafc;--accent:#d97706}
        *{box-sizing:border-box}body{font-family:Arial,sans-serif;color:var(--text);margin:32px}.top{display:flex;justify-content:space-between;border-bottom:2px solid var(--text);padding-bottom:16px}.muted{color:var(--muted)}.box{border:1px solid var(--border);padding:14px;margin-top:16px;line-height:1.55}table{width:100%;border-collapse:collapse;margin-top:20px}th,td{border:1px solid var(--border);padding:10px;text-align:left;vertical-align:top}th{background:var(--bg)}button{margin-top:18px;padding:9px 16px;border:0;background:var(--accent);color:#fff}@media print{button{display:none}}
        </style></head><body><div class="top"><div><h1>Purchase Order</h1><div class="muted">'.$e($r['po_no']??'').'</div></div><div><strong>'.$e($r['billing_entity']??$r['case_billing_entity']??'').'</strong></div></div>
        <div class="box"><strong>Vendor:</strong> '.$e($r['vendor_name']??'').'<br>'.$e($r['vendor_email']??'').'<br>'.$e($r['vendor_address']??'').'</div>
        <table><tr><th>Product / service</th><th>Qty</th><th>Amount</th></tr><tr><td>'.$e($r['product_name']??'').'<br><span class="muted">'.$e($r['specifications']??'').'</span></td><td>'.$e($qty).'</td><td>'.$e($r['currency']??'INR').' '.number_format((float)($r['amount']??0),2).'</td></tr></table>
        <div class="box"><strong>Payment terms:</strong> '.$e($r['payment_terms']??'—').'<br><strong>Advance:</strong> '.$e($r['currency']??'INR').' '.number_format((float)($r['advance_amount']??0),2).'<br><strong>Delivery address:</strong><br>'.nl2br($e($r['delivery_address']??'Digital delivery / activation')).'<br><strong>Return terms:</strong><br>'.nl2br($e($r['return_terms']??'—')).'<br><strong>Replacement terms:</strong><br>'.nl2br($e($r['replacement_terms']??'—')).'<br><strong>Payment bank:</strong> '.$e($r['company_bank_name']??'—').' '.$e($r['company_account_masked']??'').'<br><strong>Payment instructions:</strong> '.$e($r['payment_instructions']??'—').'</div>
        <p class="muted">Quotation: '.$e($r['quotation_no']??'').'</p><button onclick="window.print()">Print</button></body></html>';
    }

    protected function buildPrintablePrnHtml(array $r)
    {
        $e=function($v){return htmlspecialchars((string)$v,ENT_QUOTES,'UTF-8');};
        $d=function($v)use($e){return trim((string)$v)!==''?$e(date('d M Y',strtotime((string)$v))):'—';};
        $basis=($r['quantity_basis']??'rejected')==='mixed'?'Accepted and rejected GRN quantities':(($r['quantity_basis']??'rejected')==='accepted'?'Accepted first, then returned':'Rejected during GRN inspection');
        $resolution=ucwords(str_replace('_',' ',(string)($r['resolution']??'')));
        $docs='';
        foreach(($r['documents']??array()) as $doc)$docs.='<li>'.$e($doc['file_name']??'Document').' <span class="muted">('.$e(ucwords(str_replace('_',' ',(string)($doc['doc_type']??'')))).')</span></li>';
        if($docs==='')$docs='<li class="muted">No supporting file attached</li>';
        return '<!doctype html><html><head><meta charset="utf-8"><title>'.$e($r['return_no']??'Purchase Return Note').'</title><style>
        :root{--text:#111827;--muted:#64748b;--border:#e2e8f0;--bg:#f8fafc;--accent:#d97706;--danger:#dc2626}
        *{box-sizing:border-box}body{font-family:Arial,sans-serif;color:var(--text);margin:28px;font-size:13px}.top{display:flex;justify-content:space-between;gap:24px;border-bottom:2px solid var(--text);padding-bottom:14px}.top h1{margin:0 0 5px;font-size:24px}.ref{text-align:right}.ref strong{display:block;font-size:17px}.muted{color:var(--muted)}.grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-top:14px}.box{border:1px solid var(--border);padding:13px;line-height:1.5}.box h2{margin:0 0 9px;font-size:13px}.label{display:block;color:var(--muted);font-size:10px;margin-top:7px}.value{display:block;font-weight:600;margin-top:2px}.policy{white-space:pre-wrap;font-weight:400}.due{color:var(--danger)}table{width:100%;border-collapse:collapse;margin-top:14px}th,td{border:1px solid var(--border);padding:9px;text-align:left;vertical-align:top}th{background:var(--bg);color:var(--muted);font-size:10px}.signatures{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:48px}.signature{border-top:1px solid var(--text);padding-top:7px;text-align:center;color:var(--muted)}button{margin-top:20px;padding:9px 16px;border:0;background:var(--accent);color:#fff}@media print{button{display:none}}@media(max-width:700px){.grid,.signatures{grid-template-columns:1fr}.ref{text-align:left}}
        </style></head><body>
        <div class="top"><div><h1>Purchase Return Note</h1><div class="muted">Physical asset procurement return / replacement control</div></div><div class="ref"><span class="muted">PRN reference</span><strong>'.$e($r['return_no']??'').'</strong><span>'.$d($r['prn_date']??$r['requested_at']??'').'</span></div></div>
        <div class="grid"><div class="box"><h2>Buyer & vendor</h2><span class="label">Billing entity</span><span class="value">'.$e($r['billing_entity']??'—').'</span><span class="label">Vendor</span><span class="value">'.$e($r['vendor_name']??'—').'</span><div>'.$e($r['vendor_email']??'').' '.$e($r['vendor_phone']??'').'</div><div>'.$e($r['vendor_address']??'').'</div></div>
        <div class="box"><h2>Source references</h2><span class="label">Procurement / PO</span><span class="value">'.$e($r['procurement_no']??'—').' · '.$e($r['po_no']??'—').'</span><span class="label">GRN / invoice</span><span class="value">'.$e($r['source_grn_no']??'—').' · '.$e($r['source_invoice_no']??'—').'</span><span class="label">Commercial replacement basis</span><span class="value">'.$e(ucwords(str_replace('_',' ',(string)($r['commercial_reference_type']??'')))).' · '.$e($r['commercial_reference_no']??'—').'</span></div></div>
        <table><tr><th>Physical asset</th><th>Return quantity</th><th>Quantity basis</th><th>Resolution</th><th>Status</th></tr><tr><td><strong>'.$e($r['product_name']??'').'</strong><br><span class="muted">'.$e($r['category']??'').' · '.$e($r['specifications']??'').'</span></td><td>'.(int)($r['quantity']??0).'</td><td>'.$e($basis).'</td><td>'.$e($resolution).'</td><td>'.$e(ucwords(str_replace('_',' ',(string)($r['status']??'')))).'</td></tr></table>
        <div class="grid"><div class="box"><h2>Inspection & return reason</h2><span class="label">Reason category</span><span class="value">'.$e(ucwords(str_replace('_',' ',(string)($r['reason_code']??'')))).'</span><span class="label">Condition</span><span class="value">'.$e(ucwords(str_replace('_',' ',(string)($r['condition_status']??'')))).'</span><span class="label">Detailed reason</span><span class="value policy">'.$e($r['reason']??'').'</span><span class="label">Serial numbers</span><span class="value policy">'.$e($r['serial_numbers']??'—').'</span></div>
        <div class="box"><h2>Vendor resolution</h2><span class="label">RMA / vendor reference</span><span class="value">'.$e($r['rma_no']??'—').'</span><span class="label">Promised replacement date</span><span class="value '.(($r['resolution']??'')==='replacement'?'due':'').'">'.$d($r['replacement_due_date']??'').'</span><span class="label">Replacement reference</span><span class="value">'.$e($r['replacement_reference']??'—').'</span><span class="label">Replacement received</span><span class="value">'.$d($r['replacement_received_date']??'').' · '.(int)($r['replacement_accepted_qty']??0).' accepted</span></div></div>
        <div class="grid"><div class="box"><h2>Return policy snapshot</h2><div class="policy">'.$e($r['return_policy_snapshot']??'Not stated').'</div></div><div class="box"><h2>Replacement commitment snapshot</h2><div class="policy">'.$e($r['replacement_policy_snapshot']??'Not stated').'</div></div></div>
        <div class="grid"><div class="box"><h2>Dispatch</h2><span class="label">Date / method</span><span class="value">'.$d($r['dispatch_date']??'').' · '.$e($r['dispatch_method']??'—').'</span><span class="label">Tracking / challan</span><span class="value">'.$e($r['dispatch_reference']??'—').'</span></div><div class="box"><h2>Attached evidence</h2><ul>'.$docs.'</ul></div></div>
        <div class="signatures"><div class="signature">Prepared by / Asset Admin</div><div class="signature">Goods handed over by</div><div class="signature">Vendor acknowledgement</div></div>
        <button onclick="window.print()">Print PRN</button></body></html>';
    }
}
