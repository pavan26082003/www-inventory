<?php

namespace App\Models\AssetManagement;

/** Public vendor quotation portal for procurement RFQs. */
class AmsVendorQuotationModel extends AssetManagementBaseModel
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    public function publicQuotationData($token)
    {
        $token = trim((string) $token);
        if ($token === '') {
            return null;
        }
        $hash = $this->hashToken($token);
        $row = $this->db->table('amserp_procurement_vendors pv')
            ->select('pv.*,v.name AS vendor_name,v.email AS vendor_email,v.phone AS vendor_phone,v.contact_person,v.address AS vendor_address,v.vendor_code,
                p.id AS procurement_id,p.procurement_no,p.asset_type,p.product_name,p.category,p.subcategory,p.manufacturer,p.model_name,p.specifications,
                p.quantity,p.seat_count,p.currency,p.delivery_address,p.delivery_contact,p.rfq_response_deadline,p.rfq_terms,p.brand_id,
                p.status AS procurement_status,p.stage AS procurement_stage')
            ->join('amserp_vendors v', 'v.id=pv.vendor_id', 'inner')
            ->join('amserp_procurements p', 'p.id=pv.procurement_id', 'inner')
            ->groupStart()
                ->where('pv.public_token_hash', $hash)
                ->orWhere('pv.public_token', $token) // read-only legacy compatibility
            ->groupEnd()
            ->where('p.deleted', 0)
            ->get(1)->getRowArray();
        if (!$row) {
            return null;
        }
        if (in_array(strtolower((string) ($row['procurement_status'] ?? '')), array(
            'completed', 'closed', 'cancelled', 'rejected',
        ), true)) {
            $row['_portal_state'] = 'expired';
            return $row;
        }
        if (strtolower((string) ($row['response_status'] ?? '')) === 'submitted') {
            $row['_portal_state'] = 'submitted';
            return $row;
        }
        $expires = trim((string) ($row['token_expires_at'] ?? ''));
        if ($expires !== '' && strtotime($expires) < time()) {
            $row['_portal_state'] = 'expired';
            return $row;
        }
        $row['_portal_state'] = 'open';
        return $row;
    }

    public function submitPublicQuotation($token, array $input, $attachments = array())
    {
        $data = $this->publicQuotationData($token);
        if (!$data || ($data['_portal_state'] ?? '') !== 'open') {
            throw new \RuntimeException('This quotation link is invalid, expired, or already submitted.');
        }

        $qtyDefault = $data['asset_type'] === 'digital' ? (int) ($data['seat_count'] ?? 1) : (int) ($data['quantity'] ?? 1);
        $qty = max(1, (int) ($input['quantity_quoted'] ?? $qtyDefault));
        $unit = max(0, (float) ($input['unit_price'] ?? 0));
        $subtotal = max(0, (float) ($input['subtotal_amount'] ?? ($qty * $unit)));
        $discount = max(0, (float) ($input['discount_amount'] ?? 0));
        $tax = max(0, (float) ($input['tax_amount'] ?? 0));
        $freight = max(0, (float) ($input['freight_amount'] ?? 0));
        $total = max(0, (float) ($input['total_amount'] ?? ($subtotal - $discount + $tax + $freight)));
        if ($unit <= 0 || $total <= 0) {
            throw new \InvalidArgumentException('Enter a valid unit price and quotation total.');
        }
        $deliveryDays = max(0, (int) ($input['delivery_days'] ?? 0));
        if ($data['asset_type'] === 'physical' && $deliveryDays <= 0) {
            throw new \InvalidArgumentException('Expected delivery days is required for physical assets.');
        }
        $advancePercent = max(0, min(100, (float) ($input['advance_percent'] ?? 0)));
        $advanceAmount = max(0, (float) ($input['advance_amount'] ?? ($total * $advancePercent / 100)));
        $paymentTerms = $this->clean($input['payment_terms'] ?? '', 255) ?: null;
        $advance = AmsProcurementModel::normalizeAdvanceForTerms($paymentTerms, $total, $advancePercent, $advanceAmount);
        $advancePercent = $advance['percent'];
        $advanceAmount = $advance['amount'];
        if (!is_array($attachments)) {
            $attachments = $attachments ? array($attachments) : array();
        }
        $attachments = array_values(array_filter($attachments, function ($file) {
            return $file && method_exists($file, 'isValid') && $file->isValid() && !$file->hasMoved();
        }));
        if (count($attachments) > 10) {
            throw new \InvalidArgumentException('A maximum of 10 quotation/supporting files can be submitted.');
        }
        $brandId = (int) $data['brand_id'];
        $procurementId = (int) $data['procurement_id'];
        $vendorId = (int) $data['vendor_id'];
        $now = date('Y-m-d H:i:s');
        $qNo = $this->nextNumber('amserp_procurement_quotations', 'quotation_no', 'QT-' . date('Ym') . '-', $brandId);

        return $this->transactionResult(function () use ($data, $token, $input, $attachments, $qty, $unit, $subtotal, $discount, $tax, $freight, $total, $deliveryDays, $advancePercent, $advanceAmount, $brandId, $procurementId, $vendorId, $now, $qNo) {
            $this->db->table('amserp_procurement_quotations')->insert(array(
                'brand_id' => $brandId,
                'procurement_id' => $procurementId,
                'vendor_id' => $vendorId,
                'quotation_no' => $qNo,
                'vendor_quotation_ref' => $this->clean($input['vendor_quotation_ref'] ?? '', 80) ?: null,
                'quantity_quoted' => $qty,
                'unit_price' => $unit,
                'subtotal_amount' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'freight_amount' => $freight,
                'total_amount' => $total,
                'currency' => $this->clean($input['currency'] ?? $data['currency'] ?? 'INR', 10) ?: 'INR',
                'delivery_days' => $deliveryDays ?: null,
                'payment_terms' => $this->clean($input['payment_terms'] ?? '', 255) ?: null,
                'advance_percent' => $advancePercent,
                'advance_amount' => $advanceAmount,
                'warranty_months' => max(0, (int) ($input['warranty_months'] ?? 0)),
                'warranty_terms' => trim((string) ($input['warranty_terms'] ?? '')) ?: null,
                'return_policy' => trim((string) ($input['return_policy'] ?? '')) ?: null,
                'replacement_policy' => trim((string) ($input['replacement_policy'] ?? '')) ?: null,
                'valid_until' => $this->dateOrNull($input['valid_until'] ?? ''),
                'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
                'submission_type' => 'vendor_portal',
                'is_selected' => 0,
                'status' => 'received',
                'received_at' => $now,
                'created_at' => $now,
                'updated_at' => $now,
                'deleted' => 0,
            ));
            $quoteId = (int) $this->db->insertID();

            $primaryDocId = 0;
            $documentCount = 0;
            foreach ($attachments as $attachment) {
                $docId = $this->storeQuoteDocument($data, $quoteId, $attachment);
                if ($docId > 0) {
                    $documentCount++;
                    if ($primaryDocId <= 0) {
                        $primaryDocId = $docId;
                    }
                }
            }
            if ($primaryDocId > 0) {
                $this->db->table('amserp_procurement_quotations')->where('id', $quoteId)->update(array('attachment_document_id' => $primaryDocId));
            }

            $this->db->table('amserp_procurement_vendors')->where('id', (int) $data['id'])->update(array(
                'response_status' => 'submitted',
                'quotation_submitted_at' => $now,
                'rfq_status' => 'responded',
                'public_token' => null,
                'public_token_hash' => null,
                'public_url' => null,
                'updated_at' => $now,
            ));
            $this->db->table('amserp_procurements')->where('id', $procurementId)->update(array(
                'status' => 'quotation_review',
                'stage' => 'sourcing',
                'updated_at' => $now,
            ));
            $this->db->table('amserp_procurement_events')->insert(array(
                'brand_id' => $brandId,
                'procurement_id' => $procurementId,
                'event_type' => 'quotation.vendor_submitted',
                'status' => 'quotation_review',
                'actor_user_id' => null,
                'actor_name' => (string) ($data['vendor_name'] ?? 'Vendor'),
                'payload_json' => json_encode(array('quotation_id' => $quoteId, 'quotation_no' => $qNo, 'total' => $total), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at' => $now,
            ));
            return array('quotation_no' => $qNo, 'amount' => $total, 'procurement_no' => $data['procurement_no'] ?? '', 'document_count' => $documentCount);
        });
    }

    protected function storeQuoteDocument(array $data, $quoteId, $file)
    {
        $cfg = config('AssetManagement');
        $max = (int) ($cfg->maxUploadBytes ?? 10485760);
        if ($file->getSize() > $max) {
            throw new \InvalidArgumentException('Quotation attachment exceeds the 10 MB upload limit.');
        }
        $ext = strtolower((string) $file->getClientExtension());
        $allowed = $cfg->allowedUploadExtensions ?? array('pdf','png','jpg','jpeg','webp','doc','docx');
        if (!in_array($ext, $allowed, true)) {
            throw new \InvalidArgumentException('Unsupported quotation attachment type.');
        }
        $dir = 'uploads/asset_management/procurement/' . (int) $data['brand_id'] . '/' . (int) $data['procurement_id'] . '/';
        $storedFile = \App\Libraries\AssetManagement\AmsFileStorage::storeUpload(
            $file,
            array('id' => 0, 'brand_id' => (int) $data['brand_id']),
            'procurement',
            (int) $data['procurement_id'],
            'quotation'
        );
        $this->db->table('amserp_procurement_documents')->insert(array(
            'brand_id' => (int) $data['brand_id'],
            'procurement_id' => (int) $data['procurement_id'],
            'entity_type' => 'quotation',
            'entity_id' => (int) $quoteId,
            'doc_type' => 'quotation',
            'file_name' => $storedFile['original_name'],
            'file_path' => $storedFile['relative_path'],
            'mime_type' => $storedFile['mime'],
            'file_size' => $storedFile['size'],
            'source' => 'vendor',
            'uploaded_by_name' => (string) ($data['vendor_name'] ?? 'Vendor'),
            'created_at' => date('Y-m-d H:i:s'),
            'deleted' => 0,
        ));
        return (int) $this->db->insertID();
    }

    public function publicBaseUrl($brandId = 0)
    {
        $brandId = (int) $brandId;
        if ($brandId > 0) {
            try {
                $emailSettings = new AmsEmailSettingsModel();
                $settings = $emailSettings->getForBrand($brandId);
                if (!empty($settings['has_saved_row']) && trim((string) ($settings['public_base_url'] ?? '')) !== '') {
                    return rtrim(trim((string) $settings['public_base_url']), '/');
                }
                // Fallback direct read when older rows still expose public_base_url only.
                if ($this->db->fieldExists('brand_id', 'amserp_email_settings')) {
                    $row = $this->db->table('amserp_email_settings')->where('brand_id', $brandId)->get(1)->getRowArray();
                } else {
                    $row = null;
                }
                if ($row && trim((string) ($row['public_base_url'] ?? '')) !== '') {
                    return rtrim(trim((string) $row['public_base_url']), '/');
                }
            } catch (\Throwable $e) {
            }
        }
        try {
            $cfg = config('AssetManagementEmail');
            if ($cfg && trim((string) ($cfg->publicBaseUrl ?? '')) !== '') {
                return rtrim(trim((string) $cfg->publicBaseUrl), '/');
            }
        } catch (\Throwable $e) {
        }
        return rtrim(site_url(), '/');
    }

    public function publicQuotationUrl($token, $brandId = 0)
    {
        $base = $this->publicBaseUrl($brandId);
        $path = 'asset-management/quotation/public/' . rawurlencode($token);
        return strpos($base, 'index.php') !== false ? $base . '/' . $path : $base . '/index.php/' . $path;
    }

    public function makeToken()
    {
        return bin2hex(random_bytes(32));
    }

    /**
     * SHA-256 hex digest for at-rest token storage.
     *
     * @param string $token
     * @return string
     */
    public function hashToken($token)
    {
        return hash('sha256', (string) $token);
    }

    /**
     * Constant-time compare of a presented token against a stored hash.
     *
     * @param string $token
     * @param string $hash
     * @return bool
     */
    public function verifyTokenHash($token, $hash)
    {
        $token = (string) $token;
        $hash = (string) $hash;
        if ($token === '' || $hash === '') {
            return false;
        }
        return hash_equals($hash, $this->hashToken($token));
    }

    protected function clean($v, $max)
    {
        $v = trim(preg_replace('/\s+/', ' ', (string) $v));
        if ($max > 0 && strlen($v) > $max) {
            $v = substr($v, 0, $max);
        }
        return $v;
    }

    protected function dateOrNull($v)
    {
        $v = trim((string) $v);
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : null;
    }
}
