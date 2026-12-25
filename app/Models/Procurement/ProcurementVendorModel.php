<?php

namespace App\Models\Procurement;

use App\Models\ERP\ErpTagRegistryModel;

class ProcurementVendorModel extends ProcurementBaseModel
{
    private $vendorColumnsCache = null;
    private $tagRegistry = null;

    private function vendorColumns()
    {
        if ($this->vendorColumnsCache !== null) {
            return $this->vendorColumnsCache;
        }

        try {
            $this->vendorColumnsCache = $this->db->getFieldNames('proc_vendors');
        } catch (\Throwable $e) {
            $this->vendorColumnsCache = array();
        }

        return $this->vendorColumnsCache;
    }

    private function hasColumn($column)
    {
        return in_array($column, $this->vendorColumns(), true);
    }

    private function tagService()
    {
        if ($this->tagRegistry === null) {
            $this->tagRegistry = new ErpTagRegistryModel();
        }

        return $this->tagRegistry;
    }

    public function ensureVendorTagColumns()
    {
        try {
            $this->ensureColumn('proc_vendors', 'vendor_tag_uid', "varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `vendor_code`");
            $this->ensureColumn('proc_vendors', 'tag_link_mode', "varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standalone' AFTER `vendor_tag_uid`");
            $this->ensureColumn('proc_vendors', 'tag_entity_type', "varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `tag_link_mode`");
            $this->ensureColumn('proc_vendors', 'tag_display_name', "varchar(220) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `tag_entity_type`");

            // Professional tax / identity
            $this->ensureColumn('proc_vendors', 'gst_registration_type', "varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `gstin`");
            $this->ensureColumn('proc_vendors', 'msme_udyam_no', "varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `pan_no`");
            $this->ensureColumn('proc_vendors', 'cin_no', "varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `msme_udyam_no`");

            // Licenses
            $this->ensureColumn('proc_vendors', 'trade_license_no', "varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'trade_license_valid_until', "date DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'license_authority', "varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL");

            // Bank / payment
            $this->ensureColumn('proc_vendors', 'bank_name', "varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'account_holder_name', "varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'account_number', "varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'account_type', "varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'ifsc_code', "varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'upi_id', "varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'swift_code', "varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL");
            $this->ensureColumn('proc_vendors', 'bank_branch', "varchar(180) COLLATE utf8mb4_unicode_ci DEFAULT NULL");

            // Classification + commercial terms
            $this->ensureColumn('proc_vendors', 'vendor_type', "varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `vendor_tier`");
            $this->ensureColumn('proc_vendors', 'terms_conditions', "text COLLATE utf8mb4_unicode_ci DEFAULT NULL");

            $this->vendorColumnsCache = null;
        } catch (\Throwable $e) {
        }
    }

    private function ensureColumn($table, $column, $definition)
    {
        try {
            $columns = $this->db->getFieldNames($table);
            if (!in_array($column, $columns, true)) {
                $this->db->query('ALTER TABLE `' . $table . '` ADD `' . $column . '` ' . $definition);
            }
        } catch (\Throwable $e) {
        }
    }

    private function procurementContext($user)
    {
        return array(
            'brand_id' => $this->currentBrandId($user),
            'branch_id' => $this->branchId($user),
            'user_id' => $this->userIdValue($user),
            'actor_tag' => is_array($user) && !empty($user['actor_tag']) ? $user['actor_tag'] : null,
        );
    }

    private function onlyExistingColumns($data)
    {
        $columns = $this->vendorColumns();
        $clean = array();

        foreach ($data as $key => $value) {
            if (in_array($key, $columns, true)) {
                $clean[$key] = $value;
            }
        }

        return $clean;
    }

    private function text($input, $key, $default = '')
    {
        return trim((string)(isset($input[$key]) ? $input[$key] : $default));
    }

    private function numeric($input, $key, $default = 0, $min = null, $max = null)
    {
        $value = isset($input[$key]) ? $input[$key] : $default;
        $num = is_numeric($value) ? (float)$value : (float)$default;

        if ($min !== null && $num < $min) {
            $num = $min;
        }

        if ($max !== null && $num > $max) {
            $num = $max;
        }

        return $num;
    }

    private function integer($input, $key, $default = 0, $min = 0)
    {
        $num = (int)$this->numeric($input, $key, $default, $min, null);
        return $num;
    }

    private function rating($input, $key, $default = 0)
    {
        return $this->numeric($input, $key, $default, 0, 5);
    }

    private function userIdValue($user)
    {
        if (method_exists($this, 'userId')) {
            return $this->userId($user);
        }

        if (is_array($user) && isset($user['id'])) {
            return (int)$user['id'];
        }

        if (is_array($user) && isset($user['user_id'])) {
            return (int)$user['user_id'];
        }

        return 0;
    }

    private function currentBrandId($user)
    {
        $brandId = $this->brandId($user);
        return $brandId > 0 ? $brandId : 0;
    }

    private function currentNow()
    {
        if (method_exists($this, 'now')) {
            return $this->now();
        }

        return date('Y-m-d H:i:s');
    }

    private function normalizedStatus($input, $default = 'active')
    {
        $status = strtolower($this->text($input, 'status', ''));

        if ($status === '') {
            $status = strtolower($this->text($input, 'vendor_status', $default));
        }

        if ($status === 'approved') {
            $status = 'active';
        }

        if ($status === 'suspended') {
            $status = 'blocked';
        }

        if (!in_array($status, array('active', 'inactive', 'blocked', 'deleted'), true)) {
            $status = $default;
        }

        return $status;
    }

    private function normalizedTier($input)
    {
        $tier = strtolower($this->text($input, 'vendor_tier', 'preferred'));
        if (!in_array($tier, array('strategic', 'preferred', 'tactical'), true)) {
            $tier = 'preferred';
        }
        return $tier;
    }

    private function normalizedVendorType($input)
    {
        $type = strtolower(str_replace(array(' ', '-'), '_', $this->text($input, 'vendor_type', 'goods_supplier')));
        $allowed = array(
            'goods_supplier',
            'service_provider',
            'manufacturer',
            'distributor',
            'contractor',
            'consultant',
            'logistics',
            'both',
            'other',
        );
        if (!in_array($type, $allowed, true)) {
            $type = 'goods_supplier';
        }
        return $type;
    }

    private function normalizedCompliance($input)
    {
        $status = strtolower(str_replace(' ', '_', $this->text($input, 'compliance_status', 'pending_review')));
        if (!in_array($status, array('compliant', 'pending_review', 'expired', 'not_available'), true)) {
            $status = 'pending_review';
        }
        return $status;
    }

    private function normalizedBankStatus($input)
    {
        $status = strtolower(str_replace(' ', '_', $this->text($input, 'bank_verification_status', 'pending')));
        if (!in_array($status, array('verified', 'pending', 'failed', 'not_available'), true)) {
            $status = 'pending';
        }
        return $status;
    }

    private function normalizedContractStatus($input)
    {
        $status = strtolower(str_replace(' ', '_', $this->text($input, 'contract_status', 'active')));
        if (!in_array($status, array('active', 'pending_review', 'expiring_soon', 'expired', 'not_available'), true)) {
            $status = 'active';
        }
        return $status;
    }

    private function normalizedIntegrationStatus($input)
    {
        $status = strtolower(str_replace(' ', '_', $this->text($input, 'integration_key_status', 'not_configured')));
        if (!in_array($status, array('active', 'pending_rotation', 'disabled', 'not_configured'), true)) {
            $status = 'not_configured';
        }
        return $status;
    }

    public function vendors($brandId)
    {
        $this->ensureVendorTagColumns();

        $builder = $this->db->table('proc_vendors')
            ->where('brand_id', (int)$brandId);

        if ($this->hasColumn('status')) {
            $builder->where('status !=', 'deleted');
        } elseif ($this->hasColumn('vendor_status')) {
            $builder->where('vendor_status !=', 'deleted');
        }

        $rows = $builder
            ->orderBy('vendor_name', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($rows as $i => $row) {
            $rows[$i] = $this->normalizeVendorRow($row);
        }

        return $rows;
    }

    private function normalizeVendorRow($row)
    {
        $quality = isset($row['quality_rating']) ? (float)$row['quality_rating'] : 0;
        $delivery = isset($row['delivery_rating']) ? (float)$row['delivery_rating'] : 0;
        $price = isset($row['price_rating']) ? (float)$row['price_rating'] : 0;
        $overall = isset($row['overall_rating']) && $row['overall_rating'] !== '' ? (float)$row['overall_rating'] : 0;

        if ($overall <= 0 && isset($row['rating'])) {
            $overall = (float)$row['rating'];
        }

        if ($overall <= 0 && ($quality + $delivery + $price) > 0) {
            $overall = ($quality + $delivery + $price) / 3;
        }

        $row['overall_rating'] = round($overall, 2);
        $row['rating'] = round($overall, 2);
        $row['vendor_tier'] = isset($row['vendor_tier']) && $row['vendor_tier'] !== '' ? $row['vendor_tier'] : 'preferred';
        $row['vendor_type'] = isset($row['vendor_type']) && $row['vendor_type'] !== '' ? $row['vendor_type'] : 'goods_supplier';
        $row['terms_conditions'] = isset($row['terms_conditions']) ? (string) $row['terms_conditions'] : '';
        $row['legal_entity_name'] = isset($row['legal_entity_name']) && $row['legal_entity_name'] !== '' ? $row['legal_entity_name'] : (isset($row['vendor_name']) ? $row['vendor_name'] : '');
        $row['tax_id'] = isset($row['tax_id']) && $row['tax_id'] !== '' ? $row['tax_id'] : (isset($row['gstin']) ? $row['gstin'] : '');
        $row['certifications'] = isset($row['certifications']) && $row['certifications'] !== '' ? $row['certifications'] : 'Not available';
        $row['compliance_status'] = isset($row['compliance_status']) && $row['compliance_status'] !== '' ? $row['compliance_status'] : 'pending_review';
        $row['contract_status'] = isset($row['contract_status']) && $row['contract_status'] !== '' ? $row['contract_status'] : 'active';
        $row['contract_renewal_date'] = isset($row['contract_renewal_date']) ? $row['contract_renewal_date'] : null;
        $row['total_spend_to_date'] = isset($row['total_spend_to_date']) ? (float)$row['total_spend_to_date'] : 0;
        $row['open_po_count'] = isset($row['open_po_count']) ? (int)$row['open_po_count'] : 0;
        $row['active_invoice_count'] = isset($row['active_invoice_count']) ? (int)$row['active_invoice_count'] : 0;
        $row['bank_verification_status'] = isset($row['bank_verification_status']) && $row['bank_verification_status'] !== '' ? $row['bank_verification_status'] : 'pending';
        $row['bank_name'] = isset($row['bank_name']) ? (string) $row['bank_name'] : '';
        $row['account_holder_name'] = isset($row['account_holder_name']) ? (string) $row['account_holder_name'] : '';
        $row['account_number'] = isset($row['account_number']) ? (string) $row['account_number'] : '';
        $row['account_type'] = isset($row['account_type']) ? (string) $row['account_type'] : '';
        $row['ifsc_code'] = isset($row['ifsc_code']) ? (string) $row['ifsc_code'] : '';
        $row['upi_id'] = isset($row['upi_id']) ? (string) $row['upi_id'] : '';
        $row['swift_code'] = isset($row['swift_code']) ? (string) $row['swift_code'] : '';
        $row['bank_branch'] = isset($row['bank_branch']) ? (string) $row['bank_branch'] : '';
        $row['gst_registration_type'] = isset($row['gst_registration_type']) ? (string) $row['gst_registration_type'] : '';
        $row['msme_udyam_no'] = isset($row['msme_udyam_no']) ? (string) $row['msme_udyam_no'] : '';
        $row['cin_no'] = isset($row['cin_no']) ? (string) $row['cin_no'] : '';
        $row['trade_license_no'] = isset($row['trade_license_no']) ? (string) $row['trade_license_no'] : '';
        $row['trade_license_valid_until'] = isset($row['trade_license_valid_until']) ? $row['trade_license_valid_until'] : null;
        $row['license_authority'] = isset($row['license_authority']) ? (string) $row['license_authority'] : '';
        $row['sla_uptime'] = isset($row['sla_uptime']) ? (float)$row['sla_uptime'] : 0;
        $row['delivery_reliability'] = isset($row['delivery_reliability']) ? (float)$row['delivery_reliability'] : ((float)$delivery * 20);
        $row['quality_score'] = isset($row['quality_score']) ? (float)$row['quality_score'] : ((float)$quality * 20);
        $row['incident_count'] = isset($row['incident_count']) ? (int)$row['incident_count'] : 0;
        $row['security_risk_score'] = isset($row['security_risk_score']) ? (int)$row['security_risk_score'] : 45;
        $row['integration_key_status'] = isset($row['integration_key_status']) && $row['integration_key_status'] !== '' ? $row['integration_key_status'] : 'not_configured';
        $row['communication_log'] = isset($row['communication_log']) && $row['communication_log'] !== '' ? $row['communication_log'] : 'No recent communication log.';
        $row['primary_contact_name'] = isset($row['primary_contact_name']) && $row['primary_contact_name'] !== '' ? $row['primary_contact_name'] : (isset($row['contact_person']) ? $row['contact_person'] : '');
        $row['primary_contact_email'] = isset($row['primary_contact_email']) && $row['primary_contact_email'] !== '' ? $row['primary_contact_email'] : (isset($row['email']) ? $row['email'] : '');
        $row['primary_contact_phone'] = isset($row['primary_contact_phone']) && $row['primary_contact_phone'] !== '' ? $row['primary_contact_phone'] : (isset($row['phone']) ? $row['phone'] : '');
        $row['risk_label'] = ((int)$row['security_risk_score'] >= 70) ? 'high_risk' : (((int)$row['security_risk_score'] >= 40) ? 'medium_risk' : 'low_risk');
        $row['tag_link_mode'] = isset($row['tag_link_mode']) && $row['tag_link_mode'] !== '' ? strtolower((string) $row['tag_link_mode']) : 'standalone';
        $row['vendor_tag_uid'] = isset($row['vendor_tag_uid']) ? (string) $row['vendor_tag_uid'] : '';
        $row['tag_entity_type'] = isset($row['tag_entity_type']) && $row['tag_entity_type'] !== '' ? (string) $row['tag_entity_type'] : ($row['vendor_tag_uid'] !== '' ? 'vendor' : '');
        $row['tag_display_name'] = isset($row['tag_display_name']) && $row['tag_display_name'] !== '' ? (string) $row['tag_display_name'] : (isset($row['vendor_name']) ? (string) $row['vendor_name'] : '');
        if ($row['vendor_tag_uid'] !== '') {
            $row['tag_link_mode'] = 'linked';
            $row['in_ecosystem'] = true;
        } else {
            $row['in_ecosystem'] = false;
        }

        return $row;
    }

    private function findVendor($user, $vendorId)
    {
        return $this->db->table('proc_vendors')
            ->where('id', (int)$vendorId)
            ->where('brand_id', $this->currentBrandId($user))
            ->get()
            ->getRowArray();
    }

    private function clean($input, $user, $isUpdate)
    {
        $quality = $this->rating($input, 'quality_rating', 0);
        $delivery = $this->rating($input, 'delivery_rating', 0);
        $price = $this->rating($input, 'price_rating', 0);
        $overall = $this->rating($input, 'overall_rating', -1);

        if ($overall < 0) {
            $overall = $this->rating($input, 'rating', 0);
        }

        if ($overall <= 0 && ($quality + $delivery + $price) > 0) {
            $overall = ($quality + $delivery + $price) / 3;
        }

        $status = $this->normalizedStatus($input, 'active');

        $tagUid = $this->tagService()->cleanTag($this->text($input, 'vendor_tag_uid'));
        $tagLinkMode = $tagUid ? 'linked' : 'standalone';
        $vendorName = $this->text($input, 'vendor_name');

        $data = array(
            'brand_id' => $this->currentBrandId($user),
            'vendor_code' => $this->text($input, 'vendor_code'),
            'vendor_tag_uid' => $tagUid,
            'tag_link_mode' => $tagLinkMode,
            'tag_entity_type' => $tagUid ? 'vendor' : null,
            'tag_display_name' => $tagUid ? ($vendorName !== '' ? $vendorName : $tagUid) : null,
            'vendor_name' => $vendorName,
            'legal_entity_name' => $this->text($input, 'legal_entity_name'),
            'vendor_tier' => $this->normalizedTier($input),
            'vendor_type' => $this->normalizedVendorType($input),
            'contact_person' => $this->text($input, 'contact_person'),
            'primary_contact_name' => $this->text($input, 'primary_contact_name'),
            'primary_contact_email' => $this->text($input, 'primary_contact_email'),
            'primary_contact_phone' => $this->text($input, 'primary_contact_phone'),
            'email' => $this->text($input, 'email'),
            'phone' => $this->text($input, 'phone'),
            'official_website_url' => $this->text($input, 'official_website_url'),
            'city' => $this->text($input, 'city'),
            'state' => $this->text($input, 'state'),
            'country' => $this->text($input, 'country', 'India'),
            'address' => $this->text($input, 'address'),
            'gstin' => strtoupper($this->text($input, 'gstin')),
            'gst_registration_type' => $this->text($input, 'gst_registration_type'),
            'pan_no' => strtoupper($this->text($input, 'pan_no')),
            'tax_id' => $this->text($input, 'tax_id'),
            'msme_udyam_no' => strtoupper($this->text($input, 'msme_udyam_no')),
            'cin_no' => strtoupper($this->text($input, 'cin_no')),
            'trade_license_no' => $this->text($input, 'trade_license_no'),
            'trade_license_valid_until' => $this->text($input, 'trade_license_valid_until') ?: null,
            'license_authority' => $this->text($input, 'license_authority'),
            'certifications' => $this->text($input, 'certifications'),
            'compliance_status' => $this->normalizedCompliance($input),
            'contract_status' => $this->normalizedContractStatus($input),
            'contract_renewal_date' => $this->text($input, 'contract_renewal_date') ?: null,
            'payment_terms' => $this->text($input, 'payment_terms'),
            'terms_conditions' => $this->text($input, 'terms_conditions'),
            'supply_keywords' => $this->text($input, 'supply_keywords'),
            'bank_name' => $this->text($input, 'bank_name'),
            'account_holder_name' => $this->text($input, 'account_holder_name'),
            'account_number' => $this->text($input, 'account_number'),
            'account_type' => $this->text($input, 'account_type'),
            'ifsc_code' => strtoupper($this->text($input, 'ifsc_code')),
            'upi_id' => $this->text($input, 'upi_id'),
            'swift_code' => strtoupper($this->text($input, 'swift_code')),
            'bank_branch' => $this->text($input, 'bank_branch'),
            'quality_rating' => $quality,
            'delivery_rating' => $delivery,
            'price_rating' => $price,
            'overall_rating' => $overall,
            'rating' => $overall,
            'total_spend_to_date' => $this->numeric($input, 'total_spend_to_date', 0, 0, null),
            'open_po_count' => $this->integer($input, 'open_po_count', 0, 0),
            'active_invoice_count' => $this->integer($input, 'active_invoice_count', 0, 0),
            'bank_verification_status' => $this->normalizedBankStatus($input),
            'sla_uptime' => $this->numeric($input, 'sla_uptime', 0, 0, 100),
            'delivery_reliability' => $this->numeric($input, 'delivery_reliability', 0, 0, 100),
            'quality_score' => $this->numeric($input, 'quality_score', 0, 0, 100),
            'incident_count' => $this->integer($input, 'incident_count', 0, 0),
            'security_risk_score' => $this->integer($input, 'security_risk_score', 0, 0),
            'integration_key_status' => $this->normalizedIntegrationStatus($input),
            'communication_log' => $this->text($input, 'communication_log'),
            'status' => $status,
            'vendor_status' => $status === 'active' ? 'approved' : $status
        );

        if (!$isUpdate) {
            if ($this->hasColumn('created_at')) {
                $data['created_at'] = $this->currentNow();
            }

            if ($this->hasColumn('created_by')) {
                $data['created_by'] = $this->userIdValue($user);
            }

            if ($this->hasColumn('created_by_user_id')) {
                $data['created_by_user_id'] = $this->userIdValue($user);
            }
        } else {
            if ($this->hasColumn('updated_at')) {
                $data['updated_at'] = $this->currentNow();
            }

            if ($this->hasColumn('updated_by')) {
                $data['updated_by'] = $this->userIdValue($user);
            }

            if ($this->hasColumn('updated_by_user_id')) {
                $data['updated_by_user_id'] = $this->userIdValue($user);
            }
        }

        return $this->onlyExistingColumns($data);
    }

    private function validateVendor($data, $user = null)
    {
        if (!isset($data['vendor_name']) || trim((string)$data['vendor_name']) === '') {
            return 'Vendor name is required.';
        }

        if (!isset($data['email']) || trim((string)$data['email']) === '') {
            return 'Vendor email is required for RFQ mail.';
        }

        if (!isset($data['phone']) || trim((string)$data['phone']) === '') {
            return 'Vendor phone is required.';
        }

        return '';
    }

    private function afterVendorTagPersist($user, array $data)
    {
        if (empty($data['vendor_tag_uid'])) {
            return;
        }

        $ctx = $this->procurementContext($user);
        $displayName = isset($data['vendor_name']) ? (string) $data['vendor_name'] : (string) $data['vendor_tag_uid'];

        $this->tagService()->ensureTag($ctx, $data['vendor_tag_uid'], 'vendor', $displayName);
    }

    public function saveVendor($user, $input)
    {
        $this->ensureVendorTagColumns();
        if ($this->currentBrandId($user) <= 0) {
            return array(
                'success' => false,
                'message' => 'Brand context missing. Reload Procurement with brand_id in the URL and try again.'
            );
        }
        $data = $this->clean($input, $user, false);
        $error = $this->validateVendor($data, $user);

        if ($error !== '') {
            return array('success' => false, 'message' => $error);
        }

        $this->db->table('proc_vendors')->insert($data);
        $vendorId = (int) $this->db->insertID();
        $this->afterVendorTagPersist($user, $data);

        return array(
            'success' => true,
            'message' => !empty($data['vendor_tag_uid'])
                ? 'Vendor saved and linked to Tag ID.'
                : 'Vendor added successfully.',
            'data' => array('vendor_id' => $vendorId)
        );
    }

    public function updateVendor($user, $input)
    {
        $this->ensureVendorTagColumns();
        $vendorId = (int)(isset($input['vendor_id']) ? $input['vendor_id'] : 0);

        if ($vendorId <= 0 && isset($input['id'])) {
            $vendorId = (int)$input['id'];
        }

        if ($vendorId <= 0) {
            return array('success' => false, 'message' => 'Invalid vendor.');
        }

        $existing = $this->findVendor($user, $vendorId);

        if (!$existing) {
            return array('success' => false, 'message' => 'Vendor not found.');
        }

        $data = $this->clean($input, $user, true);
        $error = $this->validateVendor($data, $user);

        if ($error !== '') {
            return array('success' => false, 'message' => $error);
        }

        unset($data['brand_id']);

        $this->db->table('proc_vendors')
            ->where('id', $vendorId)
            ->where('brand_id', $this->currentBrandId($user))
            ->update($data);

        $this->afterVendorTagPersist($user, $data);

        return array(
            'success' => true,
            'message' => !empty($data['vendor_tag_uid'])
                ? 'Vendor updated with Tag ID.'
                : 'Vendor updated successfully.'
        );
    }

    public function deleteVendor($user, $vendorId)
    {
        $vendorId = (int)$vendorId;

        if ($vendorId <= 0) {
            return array('success' => false, 'message' => 'Vendor ID is required.');
        }

        $existing = $this->findVendor($user, $vendorId);

        if (!$existing) {
            return array('success' => false, 'message' => 'Vendor not found.');
        }

        $data = array();

        if ($this->hasColumn('status')) {
            $data['status'] = 'deleted';
        }

        if ($this->hasColumn('vendor_status')) {
            $data['vendor_status'] = 'deleted';
        }

        if ($this->hasColumn('updated_at')) {
            $data['updated_at'] = $this->currentNow();
        }

        if ($this->hasColumn('updated_by')) {
            $data['updated_by'] = $this->userIdValue($user);
        }

        if ($this->hasColumn('updated_by_user_id')) {
            $data['updated_by_user_id'] = $this->userIdValue($user);
        }

        if (!empty($data)) {
            $this->db->table('proc_vendors')
                ->where('id', $vendorId)
                ->where('brand_id', $this->currentBrandId($user))
                ->update($data);

            return array('success' => true, 'message' => 'Vendor deleted successfully.');
        }

        $this->db->table('proc_vendors')
            ->where('id', $vendorId)
            ->where('brand_id', $this->currentBrandId($user))
            ->delete();

        return array('success' => true, 'message' => 'Vendor deleted successfully.');
    }

    public function batchStatus($user, $ids, $status)
    {
        if (is_string($ids)) {
            $ids = array_filter(array_map('trim', explode(',', $ids)));
        }

        if (!is_array($ids) || empty($ids)) {
            return array('success' => false, 'message' => 'Select at least one vendor.');
        }

        $cleanIds = array();
        foreach ($ids as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $cleanIds[] = $id;
            }
        }

        if (empty($cleanIds)) {
            return array('success' => false, 'message' => 'No valid vendors selected.');
        }

        $status = $this->normalizedStatus(array('status' => $status), 'active');
        $data = $this->onlyExistingColumns(array(
            'status' => $status,
            'vendor_status' => $status === 'active' ? 'approved' : $status,
            'updated_at' => $this->currentNow(),
            'updated_by' => $this->userIdValue($user),
            'updated_by_user_id' => $this->userIdValue($user)
        ));

        if (empty($data)) {
            return array('success' => false, 'message' => 'No updatable status columns found.');
        }

        $this->db->table('proc_vendors')
            ->where('brand_id', $this->currentBrandId($user))
            ->whereIn('id', $cleanIds)
            ->update($data);

        return array('success' => true, 'message' => count($cleanIds) . ' vendor(s) updated.');
    }

    public function deactivate($user, $vendorId)
    {
        return $this->deleteVendor($user, $vendorId);
    }

    /**
     * Historical purchases (POs + invoices) for a vendor, filterable by period.
     * period: day|week|month|year|all  (optional from/to dates override)
     */
    public function purchaseHistory($user, $vendorId, $period = 'month', $from = null, $to = null)
    {
        $vendorId = (int) $vendorId;
        $brandId = $this->currentBrandId($user);
        if ($vendorId <= 0 || $brandId <= 0) {
            return array('success' => false, 'message' => 'Vendor not found.', 'data' => array());
        }

        $vendor = $this->db->table('proc_vendors')
            ->where('id', $vendorId)
            ->where('brand_id', $brandId)
            ->get(1)
            ->getRowArray();
        if (empty($vendor)) {
            return array('success' => false, 'message' => 'Vendor not found for this brand.', 'data' => array());
        }

        $range = $this->resolveHistoryRange($period, $from, $to);
        $fromDt = $range['from'];
        $toDt = $range['to'];

        $pos = array();
        try {
            $poBuilder = $this->db->table('proc_pm_purchase_orders po')
                ->select('po.id, po.po_no, po.po_date, po.total_amount, po.po_status, po.vendor_accept_status, po.vendor_send_status, po.created_at, po.expected_delivery_date')
                ->where('po.brand_id', $brandId)
                ->where('po.vendor_id', $vendorId)
                ->orderBy('po.id', 'DESC');
            if ($fromDt) {
                $poBuilder->groupStart()
                    ->where('po.po_date >=', $fromDt)
                    ->orWhere('po.created_at >=', $fromDt . ' 00:00:00')
                    ->groupEnd();
            }
            if ($toDt) {
                $poBuilder->groupStart()
                    ->where('po.po_date <=', $toDt)
                    ->orGroupStart()
                        ->where('po.po_date', null)
                        ->where('po.created_at <=', $toDt . ' 23:59:59')
                    ->groupEnd()
                    ->groupEnd();
            }
            $pos = $poBuilder->get()->getResultArray();
        } catch (\Throwable $e) {
            try {
                $pos = $this->db->table('proc_pm_purchase_orders')
                    ->where('brand_id', $brandId)
                    ->where('vendor_id', $vendorId)
                    ->orderBy('id', 'DESC')
                    ->get()
                    ->getResultArray();
                if ($fromDt || $toDt) {
                    $filtered = array();
                    foreach ($pos as $po) {
                        $d = !empty($po['po_date']) ? substr((string) $po['po_date'], 0, 10) : substr((string) ($po['created_at'] ?? ''), 0, 10);
                        if ($fromDt && $d !== '' && $d < $fromDt) {
                            continue;
                        }
                        if ($toDt && $d !== '' && $d > $toDt) {
                            continue;
                        }
                        $filtered[] = $po;
                    }
                    $pos = $filtered;
                }
            } catch (\Throwable $e2) {
                $pos = array();
            }
        }

        $invoices = array();
        try {
            $invBuilder = $this->db->table('proc_pm_vendor_invoices vi')
                ->select('vi.id, vi.invoice_no, vi.invoice_date, vi.invoice_type, vi.total_amount, vi.invoice_status, vi.finance_send_status, vi.finance_payment_status, vi.po_id, vi.attachment_path, vi.created_at, po.po_no')
                ->join('proc_pm_purchase_orders po', 'po.id = vi.po_id', 'left')
                ->where('vi.brand_id', $brandId)
                ->where('vi.vendor_id', $vendorId)
                ->where('vi.status !=', 'deleted')
                ->orderBy('vi.id', 'DESC');
            if ($fromDt) {
                $invBuilder->groupStart()
                    ->where('vi.invoice_date >=', $fromDt)
                    ->orWhere('vi.created_at >=', $fromDt . ' 00:00:00')
                    ->groupEnd();
            }
            if ($toDt) {
                $invBuilder->groupStart()
                    ->where('vi.invoice_date <=', $toDt)
                    ->orWhere('vi.created_at <=', $toDt . ' 23:59:59')
                    ->groupEnd();
            }
            $invoices = $invBuilder->get()->getResultArray();
            // Attach vault document_id when invoice PDF is registered.
            foreach ($invoices as $i => $inv) {
                $invoices[$i]['document_id'] = 0;
                try {
                    $invId = (int) ($inv['id'] ?? 0);
                    $path = trim((string) ($inv['attachment_path'] ?? ''));
                    $doc = null;
                    if ($invId > 0) {
                        $doc = $this->db->table('proc_pm_documents d')
                            ->select('d.id')
                            ->join('proc_pm_document_links l', 'l.document_id = d.id', 'inner')
                            ->where('d.brand_id', $brandId)
                            ->where('d.status', 'active')
                            ->where('l.entity_type', 'invoice')
                            ->where('l.entity_id', $invId)
                            ->orderBy('d.id', 'DESC')
                            ->get(1)
                            ->getRowArray();
                    }
                    if (empty($doc) && $path !== '') {
                        $doc = $this->db->table('proc_pm_documents')
                            ->select('id')
                            ->where('brand_id', $brandId)
                            ->where('status', 'active')
                            ->groupStart()
                                ->where('file_path', $path)
                                ->orWhere('relative_path', $path)
                            ->groupEnd()
                            ->orderBy('id', 'DESC')
                            ->get(1)
                            ->getRowArray();
                    }
                    if (!empty($doc['id'])) {
                        $invoices[$i]['document_id'] = (int) $doc['id'];
                    }
                } catch (\Throwable $eDoc) {
                }
            }
        } catch (\Throwable $e) {
            $invoices = array();
        }

        $poSpend = 0.0;
        foreach ($pos as $po) {
            $poSpend += (float) ($po['total_amount'] ?? 0);
        }
        $invoiceSpend = 0.0;
        $paidSpend = 0.0;
        foreach ($invoices as $inv) {
            $amt = (float) ($inv['total_amount'] ?? 0);
            $invoiceSpend += $amt;
            $pay = strtolower((string) ($inv['finance_payment_status'] ?? ''));
            if ($pay === 'paid' || $pay === 'recorded_in_procurement') {
                $paidSpend += $amt;
            }
        }

        $purchaseItems = $this->purchaseItemsForHistory($pos, $invoices);

        return array(
            'success' => true,
            'message' => 'OK',
            'data' => array(
                'vendor_id' => $vendorId,
                'vendor_name' => (string) ($vendor['vendor_name'] ?? ''),
                'period' => $range['period'],
                'from' => $fromDt,
                'to' => $toDt,
                'summary' => array(
                    'po_count' => count($pos),
                    'invoice_count' => count($invoices),
                    'item_count' => count($purchaseItems),
                    'po_spend' => round($poSpend, 2),
                    'invoice_spend' => round($invoiceSpend, 2),
                    'paid_or_recorded_spend' => round($paidSpend, 2),
                ),
                'purchase_orders' => $pos,
                'invoices' => $invoices,
                'purchase_items' => $purchaseItems,
            ),
        );
    }

    /**
     * Flatten PO/invoice line items for vendor purchase history.
     */
    private function purchaseItemsForHistory(array $pos, array $invoices)
    {
        $items = array();
        $poMap = array();
        $poIds = array();
        foreach ($pos as $po) {
            $id = (int) ($po['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $poIds[] = $id;
            $poMap[$id] = $po;
        }

        $invoiceByPo = array();
        foreach ($invoices as $inv) {
            $poId = (int) ($inv['po_id'] ?? 0);
            if ($poId > 0) {
                if (!isset($invoiceByPo[$poId])) {
                    $invoiceByPo[$poId] = array();
                }
                $invoiceByPo[$poId][] = $inv;
            }
        }

        if (!empty($poIds)) {
            try {
                $rows = $this->db->table('proc_pm_purchase_order_items')
                    ->whereIn('po_id', $poIds)
                    ->orderBy('po_id', 'DESC')
                    ->orderBy('line_no', 'ASC')
                    ->get()
                    ->getResultArray();
                foreach ($rows as $row) {
                    $poId = (int) ($row['po_id'] ?? 0);
                    $po = isset($poMap[$poId]) ? $poMap[$poId] : array();
                    $linkedInvoices = isset($invoiceByPo[$poId]) ? $invoiceByPo[$poId] : array();
                    $invoiceNos = array();
                    foreach ($linkedInvoices as $inv) {
                        $no = trim((string) ($inv['invoice_no'] ?? ''));
                        if ($no !== '') {
                            $invoiceNos[] = $no;
                        }
                    }
                    $items[] = array(
                        'source' => 'purchase_order',
                        'item_code' => $row['item_code'] ?? null,
                        'item_name' => $row['item_name'] ?? '',
                        'uom' => $row['uom'] ?? 'Nos',
                        'qty' => isset($row['ordered_qty']) ? (float) $row['ordered_qty'] : 0,
                        'unit_price' => isset($row['unit_price']) ? (float) $row['unit_price'] : 0,
                        'line_total' => isset($row['line_total']) ? (float) $row['line_total'] : 0,
                        'po_id' => $poId,
                        'po_no' => $po['po_no'] ?? null,
                        'po_date' => $po['po_date'] ?? null,
                        'invoice_nos' => $invoiceNos,
                        'invoiced' => !empty($invoiceNos) ? 1 : 0,
                    );
                }
            } catch (\Throwable $e) {
            }
        }

        // Invoice-only lines (when items exist on invoices without PO mapping)
        $invoiceIds = array();
        foreach ($invoices as $inv) {
            $id = (int) ($inv['id'] ?? 0);
            if ($id > 0) {
                $invoiceIds[] = $id;
            }
        }
        if (!empty($invoiceIds)) {
            try {
                $invItemRows = $this->db->table('proc_pm_vendor_invoice_items vii')
                    ->select('vii.*, vi.invoice_no, vi.invoice_date, vi.po_id, po.po_no')
                    ->join('proc_pm_vendor_invoices vi', 'vi.id = vii.invoice_id', 'left')
                    ->join('proc_pm_purchase_orders po', 'po.id = vi.po_id', 'left')
                    ->whereIn('vii.invoice_id', $invoiceIds)
                    ->orderBy('vii.invoice_id', 'DESC')
                    ->get()
                    ->getResultArray();
                foreach ($invItemRows as $row) {
                    $poId = (int) ($row['po_id'] ?? 0);
                    // Prefer PO items when already listed for this PO.
                    if ($poId > 0 && isset($poMap[$poId])) {
                        continue;
                    }
                    $items[] = array(
                        'source' => 'invoice',
                        'item_code' => $row['item_code'] ?? null,
                        'item_name' => $row['item_name'] ?? ($row['description'] ?? ''),
                        'uom' => $row['uom'] ?? 'Nos',
                        'qty' => isset($row['qty']) ? (float) $row['qty'] : (isset($row['quantity']) ? (float) $row['quantity'] : 0),
                        'unit_price' => isset($row['unit_price']) ? (float) $row['unit_price'] : 0,
                        'line_total' => isset($row['line_total']) ? (float) $row['line_total'] : (isset($row['amount']) ? (float) $row['amount'] : 0),
                        'po_id' => $poId,
                        'po_no' => $row['po_no'] ?? null,
                        'po_date' => $row['invoice_date'] ?? null,
                        'invoice_nos' => array_filter(array(trim((string) ($row['invoice_no'] ?? '')))),
                        'invoiced' => 1,
                    );
                }
            } catch (\Throwable $e) {
            }
        }

        return $items;
    }

    private function resolveHistoryRange($period, $from = null, $to = null)
    {
        $period = strtolower(trim((string) $period));
        if (!in_array($period, array('day', 'week', 'month', 'year', 'all', 'custom'), true)) {
            $period = 'month';
        }

        $from = trim((string) $from);
        $to = trim((string) $to);
        if ($from !== '' && strtotime($from) && $to !== '' && strtotime($to)) {
            return array(
                'period' => 'custom',
                'from' => date('Y-m-d', strtotime($from)),
                'to' => date('Y-m-d', strtotime($to)),
            );
        }

        $today = date('Y-m-d');
        if ($period === 'day') {
            return array('period' => 'day', 'from' => $today, 'to' => $today);
        }
        if ($period === 'week') {
            return array('period' => 'week', 'from' => date('Y-m-d', strtotime('-6 days')), 'to' => $today);
        }
        if ($period === 'year') {
            return array('period' => 'year', 'from' => date('Y-01-01'), 'to' => $today);
        }
        if ($period === 'all') {
            return array('period' => 'all', 'from' => null, 'to' => null);
        }
        // month default
        return array('period' => 'month', 'from' => date('Y-m-01'), 'to' => $today);
    }
}
