<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

class SalesQuotationService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAuditService */
    protected $audit;
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->audit = new SalesAuditService($this->model);
        $this->access = new SalesAccessService();
    }

    public function list(array $context, array $filters = array()): array
    {
        $this->access->assertCan($context, 'quotations.view');
        if (!$this->model->tableExists('sales_quotes')) {
            return array('items' => array(), 'total' => 0);
        }
        $builder = $this->model->db()->table('sales_quotes');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $builder->where('status', $filters['status']);
        }
        $builder->orderBy('id', 'DESC');
        $page = $this->model->paginateQuery($builder, (int) ($filters['page'] ?? 1), (int) ($filters['per_page'] ?? 50));
        $page['items'] = array_map(array($this, 'toDto'), $page['items']);
        return $page;
    }

    public function get(array $context, $id): array
    {
        $row = $this->findByRef($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Quotation not found.');
        }
        $dto = $this->toDto($row);
        $dto['document_description'] = (string) ($row['document_description'] ?? '');
        $dto['custom_fields'] = (new SalesDocumentFieldService())->valuesFor($context, 'quote', (int) $row['id'], 'staff');
        try {
            $snapshots = new SalesCalculationSnapshotService();
            $saved = $snapshots->forQuote($context, (int) $row['id'], 'staff');
            if ($saved) {
                $snap = $saved[count($saved) - 1];
                $dto['calculation'] = $snapshots->customer($snap);
                $canCost = $this->access->can($context, 'pricing.view_margin') || $this->access->can($context, 'settings.manage');
                if ($canCost) {
                    $dto['costing'] = isset($snap['costing']) ? $snap['costing'] : null;
                }
                $dto['items'] = $this->attachCpqSnapshots($dto['items'], $saved, $canCost);
            }
        } catch (\Throwable $e) {
        }
        return $dto;
    }

    public function create(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'quotations.create');
        $typeName = '';
        $dealIdHint = (int) ($payload['deal_id'] ?? $payload['opportunity_id'] ?? 0);
        if ($dealIdHint <= 0) {
            $dealIdHint = $this->resolveDealId($context, $payload);
        }
        if ($dealIdHint > 0) {
            $dealRow = (new SalesOpportunityService())->find($context, $dealIdHint);
            if ($dealRow) {
                $typeName = (new SalesSettingsService())->typeNameById($context, (int) ($dealRow['sales_type_id'] ?? 0));
            }
        }
        $quoteNo = (new SalesSettingsService())->documentNumber($context, 'QUO', 'quote', 'QT', $typeName);
        $dealId = $this->resolveDealId($context, $payload);
        $customers = new SalesCustomerService();
        $accountId = (int) ($payload['account_id'] ?? 0);
        if ($accountId <= 0) {
            $customerRef = trim((string) ($payload['customerId'] ?? ($payload['customer_id'] ?? '')));
            if ($customerRef !== '') {
                $acc = $customers->findByRef($context, $customerRef);
                $accountId = $acc ? (int) $acc['id'] : 0;
            }
        }
        $deal = null;
        if ($dealId > 0) {
            $deal = (new SalesOpportunityService())->find($context, $dealId);
            if ($accountId <= 0 && $deal) {
                $accountId = (int) ($deal['account_id'] ?? 0);
            }
        }
        $account = null;
        if ($accountId > 0 && $this->model->tableExists('sales_accounts')) {
            $account = $this->model->db()->table('sales_accounts')->where('id', $accountId)->get()->getRowArray();
        }
        $email = $this->normalizeEmail($payload['email'] ?? ($payload['to'] ?? ($payload['customer_email'] ?? '')));
        if ($email === '' && $account) {
            $email = $this->normalizeEmail($account['email'] ?? '');
        }
        $title = trim((string) ($payload['title'] ?? ($payload['customer'] ?? '')));
        if ($title === '' || strcasecmp($title, 'Quotation') === 0) {
            if ($account && trim((string) ($account['name'] ?? '')) !== '') {
                $title = (string) $account['name'];
            } elseif ($deal) {
                $title = (string) ($deal['campaign'] ?? ($deal['name'] ?? 'Quotation'));
            }
            if ($title === '') {
                $title = 'Quotation';
            }
        }
        $subtotal = $this->money($payload['amount'] ?? $payload['subtotal'] ?? 0);
        $discount = $this->money($payload['discount'] ?? 0);
        $tax = $this->money($payload['tax'] ?? 0);
        $ship = $this->money($payload['ship'] ?? $payload['shipping_amount'] ?? 0);
        $total = $this->money(((float) $subtotal) - ((float) $discount) + ((float) $tax) + ((float) $ship));
        $row = array(
            'quote_no' => $quoteNo,
            'title' => $title,
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'deal_id' => $dealId ?: null,
            'lead_id' => (int) ($payload['lead_id'] ?? 0) ?: null,
            'account_id' => $accountId ?: null,
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'shipping_amount' => $ship,
            'total_amount' => $total,
            'valid_until' => $this->dateOrNull($payload['valid'] ?? $payload['valid_until'] ?? null),
            'payment_terms' => (string) ($payload['payment'] ?? $payload['payment_terms'] ?? ''),
            'delivery_terms' => (string) ($payload['delivery'] ?? ''),
            'status' => (string) ($payload['status'] ?? 'Draft'),
            'owner_user_id' => $this->model->userId($context),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        try {
            (new SalesFactorTenantScopeService($this->model->db()))->ensure();
        } catch (\Throwable $e) {
        }
        $stampOpts = array('payload' => $payload);
        if (is_array($deal) && !empty($deal['factor_branch_id'])) {
            $stampOpts['parent'] = $deal;
        } elseif ($dealId > 0) {
            try {
                $stampOpts['parent'] = (new SalesFactorOwnershipService())
                    ->loadAuthorizedParent($this->model, $context, 'sales_deals', $dealId);
            } catch (\Throwable $e) {
            }
        }
        $row = $this->model->stampFactorScope($row, $context, 'sales_quotes', $stampOpts);
        if ($this->hasColumn('document_description')) {
            $row['document_description'] = (string) ($payload['document_description'] ?? ($payload['description'] ?? ''));
        }
        if ($email !== '' && $this->hasColumn('customer_email')) {
            $row['customer_email'] = $email;
        }
        if (!$this->explicitQuoteLines($payload, $context)) {
            throw new \InvalidArgumentException('Select a product before saving this quotation. A product is not added automatically.');
        }
        $this->model->db()->table('sales_quotes')->insert($row);
        $id = (int) $this->model->db()->insertID();
        $items = $this->persistQuoteItems($context, $id, $payload, $deal, $account);
        if ($items['recalculated']) {
            $this->model->db()->table('sales_quotes')->where('id', $id)->update($items['totals']);
            $row = array_merge($row, $items['totals']);
        }
        $this->applyCommercialAdjust($context, $id, $payload);
        $this->storeCpqSnapshots($context, $id, $items);
        if (isset($payload['custom_fields']) && is_array($payload['custom_fields'])) {
            (new SalesDocumentFieldService())->saveValues($context, 'quote', $id, $payload['custom_fields']);
        }
        $this->audit->log($context, 'quotation', $id, 'create', null, $row);
        return $this->get($context, $id);
    }

    public function submit(array $context, $id): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->requireRow($context, $id);
        $numericId = (int) $row['id'];
        $discount = (float) ($row['discount_amount'] ?? 0);
        $subtotal = (float) ($row['subtotal'] ?? $row['total_amount'] ?? 0);
        $pct = $subtotal > 0 ? ($discount / $subtotal) * 100 : 0;
        if ($this->model->db()->fieldExists('discount_pct', 'sales_quotes') && (float) ($row['discount_pct'] ?? 0) > 0) {
            $pct = (float) $row['discount_pct'];
        }
        try {
            $decision = (new \App\Services\Sales\SalesOperationsService())->approvalDecision($context, array(
                'discount_pct' => $pct,
                'margin_pct' => (float) ($row['margin_pct'] ?? 0),
                'total_amount' => (float) ($row['total_amount'] ?? 0),
            ));
            $needsApproval = !empty($decision['required']);
            $approvalNote = (string) ($decision['rule'] ?? '');
        } catch (\Throwable $e) {
            $needsApproval = $pct > 10;
            $approvalNote = '';
        }
        if ($needsApproval) {
            $this->model->db()->table('sales_quotes')->where('id', $numericId)->update(array(
                'status' => 'Internal Approval',
                'approval_status' => 'Pending',
                'updated_by' => $this->model->userId($context),
            ));
            (new SalesApprovalService())->create($context, array(
                'company_id' => $row['company_id'],
                'brand_id' => $row['brand_id'],
                'entity_type' => 'quotation',
                'entity_id' => $numericId,
                'workflow_code' => 'discount_approval',
                'title' => 'Discount approval for ' . $row['quote_no'] . ' (' . round($pct, 1) . '%)',
                'amount' => $discount,
                'notes' => ($approvalNote !== '' ? $approvalNote . ' · ' : '') . round($pct, 1) . '% discount requires approval',
                'priority' => 'High',
            ));
            $fresh = $this->get($context, $numericId);
            (new SalesStatusSyncService())->syncFromQuote($context, array_merge($row, array('status' => 'Internal Approval')));
            $fresh['needs_approval'] = true;
            return $fresh;
        }
        $fresh = $this->setStatus($context, $numericId, 'Approved', 'submit');
        if ($this->model->db()->fieldExists('approval_status', 'sales_quotes')) {
            $this->model->db()->table('sales_quotes')->where('id', $numericId)->update(array(
                'approval_status' => 'Not Required',
            ));
        }
        $fresh['needs_approval'] = false;
        return $fresh;
    }

    public function revise(array $context, $id, array $payload): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->requireRow($context, $id);
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('Accepted', 'Converted to Order', 'Cancelled'), true) || !empty($row['is_locked'])) {
            throw new \InvalidArgumentException('Accepted or locked quotations cannot be revised.');
        }
        $numericId = (int) $row['id'];
        $meta = array();
        if (array_key_exists('document_description', $payload) && $this->hasColumn('document_description')) {
            $meta['document_description'] = (string) $payload['document_description'];
        }
        if (trim((string) ($payload['valid_until'] ?? '')) !== '' && $this->hasColumn('valid_until')) {
            $meta['valid_until'] = (string) $payload['valid_until'];
        }
        if (array_key_exists('payment_terms', $payload) && $this->hasColumn('payment_terms')) {
            $meta['payment_terms'] = (string) $payload['payment_terms'];
        }
        if (array_key_exists('delivery_terms', $payload) && $this->hasColumn('delivery_terms')) {
            $meta['delivery_terms'] = (string) $payload['delivery_terms'];
        }
        if ($meta) {
            $meta['updated_by'] = $this->model->userId($context);
            $this->model->db()->table('sales_quotes')->where('id', $numericId)->update($meta);
        }
        if (isset($payload['items']) || isset($payload['line_items']) || isset($payload['products'])) {
            $savedItems = $this->persistQuoteItems($context, $numericId, $payload, null, null);
            if (!empty($savedItems['recalculated'])) {
                $this->model->db()->table('sales_quotes')->where('id', $numericId)->update($savedItems['totals']);
            }
            $this->storeCpqSnapshots($context, $numericId, $savedItems);
        }
        if (isset($payload['custom_fields']) && is_array($payload['custom_fields'])) {
            (new SalesDocumentFieldService())->saveValues($context, 'quote', $numericId, $payload['custom_fields']);
        }
        $fresh = $this->requireRow($context, $numericId);
        if ($fresh) {
            $row = $fresh;
        }
        $version = ((int) ($row['version_count'] ?? 1)) + 1;
        $revisionLabel = 'R' . max(0, $version - 1);
        $subtotal = (float) ($row['subtotal'] ?? $row['total_amount'] ?? 0);
        if ($subtotal <= 0) {
            $subtotal = (float) ($row['total_amount'] ?? 0);
        }

        $amountChange = (isset($payload['discount_pct']) && $payload['discount_pct'] !== '' && $payload['discount_pct'] !== null)
            || (isset($payload['discount_percent']) && $payload['discount_percent'] !== '' && $payload['discount_percent'] !== null)
            || trim((string) ($payload['discount'] ?? '')) !== ''
            || trim((string) ($payload['total'] ?? '')) !== '';

        $calc = new SalesQuotationCalculationService();
        $discountPct = $subtotal > 0 ? (((float) ($row['discount_amount'] ?? 0)) / $subtotal) * 100 : 0;
        $discount = $this->money($row['discount_amount'] ?? 0);
        $total = $this->money($row['total_amount'] ?? 0);
        $taxAmount = $this->money($row['tax_amount'] ?? 0);
        $needsApproval = false;
        $pricingMessage = '';
        $workflow = 'discount_approval';
        if ($amountChange) {
            $adjusted = $calc->headerAdjustment($row, $payload, $this->linesForHeaderTax($numericId));
            $subtotal = (float) $adjusted['subtotal'];
            $discount = $adjusted['discount_amount'];
            $discountPct = (float) $adjusted['discount_pct'];
            $taxAmount = $adjusted['tax_amount'];
            $total = $adjusted['total_amount'];
            $pricingMessage = (string) ($adjusted['pricing_message'] ?? '');
            if (!empty($adjusted['needs_approval'])) {
                $needsApproval = true;
                $workflow = 'price_override';
            }
            $typeName = '';
            if (!empty($row['deal_id'])) {
                $dealRow = (new SalesOpportunityService())->find($context, (int) $row['deal_id']);
                if ($dealRow) {
                    $typeName = (new SalesSettingsService())->typeNameById($context, (int) ($dealRow['sales_type_id'] ?? 0));
                }
            }
            $maxNoAppr = (new SalesSettingsService())->discountApprovalThreshold($context, $typeName);
            if (((float) $discountPct) > $maxNoAppr) {
                $needsApproval = true;
            }
            $previousApproved = strcasecmp((string) ($row['approval_status'] ?? ''), 'Approved') === 0;
            if ($previousApproved && abs((float) $total - (float) ($row['total_amount'] ?? 0)) > 0.02) {
                $needsApproval = true;
            }
            if (!empty($adjusted['needs_approval']) && $this->hasColumn('manual_total_amount')) {
                $this->model->db()->table('sales_quotes')->where('id', $numericId)->update(array(
                    'manual_total_amount' => $calc->moneyString($adjusted['manual_total_requested']),
                    'manual_total_reason' => (string) ($adjusted['override_reason'] ?? ''),
                    'manual_total_status' => 'Pending',
                ));
            }
        }

        if ($this->model->tableExists('sales_quote_versions')) {
            $current = $this->currentVersionRow($numericId);
            if (!$current && in_array($status, array('Sent', 'Viewed', 'Approved', 'Under Negotiation', 'Negotiation'), true)) {
                $this->insertVersion($context, $row, max(1, $version - 1), 'R' . max(0, $version - 2), 'Superseded', 'Replaced by revision', false);
            }
            $this->model->db()->table('sales_quote_versions')
                ->where('quote_id', $numericId)->where('is_current', 1)
                ->update(array('is_current' => 0, 'status' => 'Superseded', 'updated_at' => date('Y-m-d H:i:s')));
            $newRow = array_merge($row, array(
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'tax_amount' => $taxAmount,
                'total_amount' => $total,
            ));
            $this->insertVersion($context, $newRow, $version, $revisionLabel, 'Draft', (string) ($payload['reason'] ?? 'Customer requested changes'), true);
        }

        $newStatus = $needsApproval ? 'Internal Approval' : 'Under Negotiation';
        $quoteUpdate = array(
            'subtotal' => $this->money($subtotal),
            'total_amount' => $total,
            'discount_amount' => $discount,
            'tax_amount' => $taxAmount,
            'version_count' => $version,
            'status' => $newStatus,
            'approval_status' => $needsApproval ? 'Pending' : (string) ($row['approval_status'] ?? 'Not Required'),
            'updated_by' => $this->model->userId($context),
        );
        if ($this->hasColumn('discount_pct')) {
            $quoteUpdate['discount_pct'] = round((float) $discountPct, 2);
        }
        $this->model->db()->table('sales_quotes')->where('id', $numericId)->update($quoteUpdate);
        if ($needsApproval) {
            (new SalesApprovalService())->create($context, array(
                'company_id' => $row['company_id'],
                'brand_id' => $row['brand_id'],
                'entity_type' => 'quotation',
                'entity_id' => $numericId,
                'workflow_code' => $workflow,
                'title' => ($workflow === 'price_override' ? 'Price override' : 'Discount approval') . ' for ' . $row['quote_no'] . ' ' . $revisionLabel . ' (' . round((float) $discountPct, 1) . '%)',
                'amount' => $discount,
                'notes' => trim($pricingMessage . ' ' . round((float) $discountPct, 1) . '% discount — ' . (string) ($payload['reason'] ?? 'Customer requested discount')),
                'priority' => 'High',
            ));
        }
        $this->audit->log($context, 'quotation', $numericId, 'update', $row, array('revision' => $revisionLabel, 'total' => $total, 'discount_pct' => $discountPct));
        $this->logQuoteActivity(
            $context,
            $row,
            'note',
            'Quotation revised to ' . $revisionLabel,
            (string) ($payload['reason'] ?? 'Customer requested changes') . ($needsApproval ? ' — sent for discount approval' : '')
        );
        $synced = array_merge($row, array('status' => $newStatus, 'discount_amount' => $discount, 'total_amount' => $total));
        (new SalesStatusSyncService())->syncFromQuote($context, $synced);
        $dto = $this->get($context, $numericId);
        $dto['revision'] = $revisionLabel;
        $dto['needs_approval'] = $needsApproval;
        $dto['discount_pct'] = round((float) $discountPct, 2);
        $dto['pricing_message'] = $pricingMessage;
        return $dto;
    }

    /**
     * Set products, discount, and the final price before the quotation is emailed.
     * Does not start a new approval or revision.
     */
    public function updateCommercial(array $context, $id, array $payload): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->requireRow($context, $id);
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('Accepted', 'Converted to Order', 'Cancelled', 'Rejected', 'Expired'), true) || !empty($row['is_locked'])) {
            throw new \InvalidArgumentException('This quotation is already decided. Create a new quotation to change products or price.');
        }
        $numericId = (int) $row['id'];
        if (isset($payload['items']) || isset($payload['line_items']) || isset($payload['products'])) {
            $items = $this->persistQuoteItems($context, $numericId, $payload, null, null);
            if (empty($items['recalculated'])) {
                throw new \InvalidArgumentException('Add at least one product before sending the quotation.');
            }
            $this->model->db()->table('sales_quotes')->where('id', $numericId)->update($items['totals']);
        }
        $this->applyCommercialAdjust($context, $numericId, $payload);
        if (isset($payload['custom_fields']) && is_array($payload['custom_fields'])) {
            (new SalesDocumentFieldService())->saveValues($context, 'quote', $numericId, $payload['custom_fields']);
        }
        $this->audit->log($context, 'quotation', $numericId, 'update', $row, array(
            'discount' => $payload['discount'] ?? null,
            'final_price' => $payload['final_price'] ?? ($payload['total'] ?? null),
        ));
        return $this->get($context, $numericId);
    }

    /**
     * A line discount above the price-book cap is reviewed by a sales manager or owner.
     */
    public function requestDiscountApproval(array $context, $id): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->requireRow($context, $id);
        $over = $this->discountAboveCap((int) $row['id']);
        if (!$over) {
            throw new \InvalidArgumentException('This discount is within the price-book cap. You can email the quotation.');
        }
        $numericId = (int) $row['id'];
        $this->model->db()->table('sales_quotes')->where('id', $numericId)->update(array(
            'status' => 'Internal Approval',
            'approval_status' => 'Pending',
            'updated_by' => $this->model->userId($context),
        ));
        (new SalesApprovalService())->create($context, array(
            'company_id' => $row['company_id'],
            'brand_id' => $row['brand_id'],
            'entity_type' => 'quotation',
            'entity_id' => $numericId,
            'workflow_code' => 'discount_approval',
            'title' => 'Discount above cap for ' . $row['quote_no'],
            'amount' => $row['discount_amount'] ?? 0,
            'notes' => $over['product'] . ' discount ' . $over['asked'] . '% is above the ' . $over['cap'] . '% price-book cap. Sales manager or owner approval is required.',
            'priority' => 'High',
        ));
        $fresh = $this->get($context, $numericId);
        $fresh['needs_approval'] = true;
        $fresh['approval_note'] = 'Sent to Approvals for the sales manager or owner.';
        return $fresh;
    }

    /**
     * @return array<string,mixed>|null
     */
    protected function discountAboveCap(int $quoteId): ?array
    {
        $caps = array();
        if ($this->model->tableExists('sales_price_book_items')) {
            $rows = $this->model->db()->table('sales_price_book_items')->select('product_id, max_discount_pct')->where('is_active', 1)->get()->getResultArray();
            foreach ($rows as $capRow) {
                $caps[(int) $capRow['product_id']] = (float) $capRow['max_discount_pct'];
            }
        }
        foreach ($this->quoteItemsDetailed($quoteId) as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId <= 0 || !array_key_exists($productId, $caps)) {
                continue;
            }
            $cap = (float) $caps[$productId];
            $asked = (float) ($item['discount_pct'] ?? 0);
            if ($asked > $cap + 0.001) {
                return array(
                    'product' => (string) ($item['product'] ?? 'Product'),
                    'cap' => round($cap, 2),
                    'asked' => round($asked, 2),
                );
            }
        }
        return null;
    }

    /**
     * Header discount and shipping. A typed grand total is stored for approval.
     * It does not replace the calculated total.
     */
    protected function applyCommercialAdjust(array $context, int $quoteId, array $payload): void
    {
        if ($quoteId <= 0) {
            return;
        }
        $row = $this->model->db()->table('sales_quotes')->where('id', $quoteId)->get()->getRowArray();
        if (!$row) {
            return;
        }
        if (isset($payload['items']) || isset($payload['line_items']) || isset($payload['products'])) {
            return;
        }
        $hasDiscount = (array_key_exists('discount', $payload) && trim((string) $payload['discount']) !== '')
            || (array_key_exists('discount_pct', $payload) && trim((string) $payload['discount_pct']) !== '')
            || (array_key_exists('discount_percent', $payload) && trim((string) $payload['discount_percent']) !== '');
        $hasFinal = (array_key_exists('final_price', $payload) && trim((string) $payload['final_price']) !== '')
            || (array_key_exists('total', $payload) && trim((string) $payload['total']) !== '');
        if (!$hasDiscount && !$hasFinal) {
            return;
        }
        $calc = new SalesQuotationCalculationService();
        $adjusted = $calc->headerAdjustment($row, $payload, $this->linesForHeaderTax($quoteId));
        $update = array(
            'subtotal' => $adjusted['subtotal'],
            'discount_amount' => $adjusted['discount_amount'],
            'tax_amount' => $adjusted['tax_amount'],
            'shipping_amount' => $adjusted['shipping_amount'],
            'total_amount' => $adjusted['total_amount'],
            'updated_at' => date('Y-m-d H:i:s'),
        );
        if ($this->hasColumn('discount_pct')) {
            $update['discount_pct'] = round((float) $adjusted['discount_pct'], 2);
        }
        if (!empty($adjusted['needs_approval']) && $this->hasColumn('manual_total_amount')) {
            $update['manual_total_amount'] = $calc->moneyString($adjusted['manual_total_requested']);
            $update['manual_total_reason'] = (string) ($adjusted['override_reason'] ?? '');
            $update['manual_total_status'] = 'Pending';
            $update['status'] = 'Internal Approval';
            $update['approval_status'] = 'Pending';
        }
        $this->model->db()->table('sales_quotes')->where('id', $quoteId)->update($update);
        if (!empty($adjusted['needs_approval'])) {
            (new SalesApprovalService())->create($context, array(
                'company_id' => $row['company_id'],
                'brand_id' => $row['brand_id'],
                'entity_type' => 'quotation',
                'entity_id' => $quoteId,
                'workflow_code' => 'price_override',
                'title' => 'Price override for ' . ($row['quote_no'] ?? ''),
                'amount' => $adjusted['manual_total_requested'],
                'notes' => (string) ($adjusted['pricing_message'] ?? ''),
                'priority' => 'High',
            ));
        }
    }

    /**
     * Send the quotation from the real Sales mailbox with Accept / Reject links.
     */
    public function send(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->requireRow($context, $id);
        $numericId = (int) $row['id'];
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('Accepted', 'Converted to Order'), true)) {
            throw new \InvalidArgumentException('This quotation is already accepted. Send an invoice or a follow-up to this lead. Another quotation is not sent.');
        }
        if (in_array($status, array('Rejected', 'Cancelled', 'Expired'), true)) {
            throw new \InvalidArgumentException('This quotation cannot be sent in its current status.');
        }
        if (!$this->hasColumn('public_token')) {
            throw new \RuntimeException('Run php spark sales:install so quotation email links can be created.');
        }

        $to = $this->resolveCustomerEmail($row, $payload);
        if ($to === '') {
            throw new \InvalidArgumentException('Customer email is required to send this quotation.');
        }
        if (!$this->quoteHasChosenProduct($numericId)) {
            throw new \InvalidArgumentException('Add a product before sending this quotation. A product is not added automatically.');
        }
        foreach ($this->quoteItemsDetailed($numericId) as $item) {
            if ((int) ($item['delivery_days'] ?? 0) < 1) {
                throw new \InvalidArgumentException('Enter how many days delivery will take for ' . (string) ($item['product'] ?? 'each product') . '.');
            }
        }
        $overCap = $this->discountAboveCap((int) $row['id']);
        $approved = strcasecmp((string) ($row['approval_status'] ?? ''), 'Approved') === 0;
        if ($overCap && !$approved) {
            throw new \InvalidArgumentException(
                'Discount on ' . $overCap['product'] . ' is ' . $overCap['asked'] . '%, above the ' . $overCap['cap'] . '% price-book cap. Use Request manager approval on this quotation. The sales manager or owner reviews it under Approvals.'
            );
        }
        try {
            $snap = (new SalesCalculationSnapshotService())->latest($context, $numericId, 'staff');
            if ($snap && !empty($snap['needs_approval']) && !$approved) {
                throw new \InvalidArgumentException('This price needs approval before the quotation can be sent.');
            }
        } catch (\InvalidArgumentException $e) {
            throw $e;
        } catch (\Throwable $e) {
        }

        $aligned = (new SalesQuotationCalculationService())->alignStoredTotal($row);
        if (!empty($aligned['changed'])) {
            $alignedTotal = number_format((float) $aligned['total'], 2, '.', '');
            $this->model->db()->table('sales_quotes')->where('id', $numericId)->update(array(
                'total_amount' => $alignedTotal,
            ));
            $row['total_amount'] = $alignedTotal;
        }

        $token = trim((string) ($row['public_token'] ?? ''));
        if ($token === '') {
            $token = bin2hex(random_bytes(24));
        }

        $mail = new SalesMailService();
        $docs = new SalesDocumentService();
        $brandId = (int) ($row['brand_id'] ?? $this->model->brandId($context));
        $publicUrl = $mail->publicQuoteUrl($token, $brandId);
        $versionNo = max(1, (int) ($row['version_count'] ?? 1));
        $acceptUrl = $publicUrl . '/accept?v=' . $versionNo;
        $rejectUrl = $publicUrl . '/reject?v=' . $versionNo;
        $note = trim((string) ($payload['note'] ?? ($payload['message'] ?? ($payload['body'] ?? ''))));
        $kind = strtolower(trim((string) ($payload['kind'] ?? 'quotation')));
        if ($kind === 'follow-up' || $kind === 'followup') {
            $kind = 'follow_up';
        }
        if ($kind === 'follow_up' && $note === '') {
            $note = 'This is a follow-up on the quotation below. Reply to your salesperson if you want a change.';
        }

        $pdf = $docs->quotationPdf($row, $this->quoteItems($numericId), (new SalesDocumentFieldService())->pdfLines($context, 'quote', $numericId));
        $salesperson = (string) ($context['display_name'] ?? 'Sales');
        $subject = $kind === 'follow_up'
            ? ('Follow-up: Quotation ' . $row['quote_no'])
            : ('Quotation ' . $row['quote_no'] . ' — please review');
        $html = $this->customerEmailHtml($row, $publicUrl, $acceptUrl, $rejectUrl, $note, $kind);
        $alt = "Quotation " . $row['quote_no'] . "\n\nAccept: " . $acceptUrl . "\nReject: " . $rejectUrl . "\n" . $publicUrl . "\n";
        $mailFiles = array();
        try {
            $tpls = new SalesEmailTemplateService();
            $event = $kind === 'follow_up' ? 'quote_followup' : 'quote_send';
            $tplId = (int) ($payload['template_id'] ?? 0);
            $tpl = $tplId > 0 ? $tpls->get($context, $tplId) : $tpls->findForEvent($context, $event);
            if ($tpl) {
                $vars = $tpls->varsFromQuote($row, $context, $publicUrl);
                $subject = $tpls->merge((string) $tpl['subject'], $vars);
                $custom = $tpls->merge((string) $tpl['body_html'], $vars);
                if (trim($custom) !== '') {
                    $html = '<div style="font-family:Arial,Helvetica,sans-serif;color:#0f172a;margin:0 0 16px">'
                        . $custom
                        . $tpls->galleryHtml($tpl['layout'] ?? array())
                        . '</div>'
                        . $html;
                }
                if (!empty($tpl['attach_document']) && !empty($pdf['pdf_path']) && is_file((string) $pdf['pdf_path'])) {
                    $mailFiles[] = $pdf['pdf_path'];
                }
                foreach ($tpls->filesFor($context, (int) $tpl['id']) as $file) {
                    if (!empty($file['file_path']) && is_file(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($file['file_path'], '/')))) {
                        $mailFiles[] = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($file['file_path'], '/'));
                    } elseif (!empty($file['file_path']) && is_file($file['file_path'])) {
                        $mailFiles[] = $file['file_path'];
                    }
                }
            }
        } catch (\Throwable $e) {
        }

        if ($brandId <= 0) {
            $brandId = (int) ($context['brand_id'] ?? 0);
        }
        // Match Procurement RFQ: HTML email with Accept/Reject links (no attachment required for delivery).
        $sent = $mail->sendHtml($brandId, $to, $subject, $html, $alt, $mailFiles, array('from_name' => $salesperson));
        // Optional PDF attach once HTML delivery is proven on this mailbox; never block send on attach failure.
        if (!empty($sent['success']) && !empty($pdf['pdf_path']) && is_file((string) $pdf['pdf_path'])) {
            // PDF already archived on disk for Sales; email body has Accept/Reject like vendor PO mail.
        }
        $now = date('Y-m-d H:i:s');
        if (empty($sent['success'])) {
            (new SalesEmailLogService())->log($context, array(
                'entity_type' => 'quotation', 'entity_id' => $numericId, 'entity_ref' => (string) $row['quote_no'],
                'kind' => $kind, 'to_email' => $to, 'subject' => $subject, 'body_html' => $html, 'body_text' => $alt,
                'pdf_path' => $pdf['pdf_path'], 'delivery_status' => 'Failed',
                'provider_message' => (string) ($sent['message'] ?? ''), 'salesperson_name' => $salesperson, 'sent_at' => $now,
            ));
            throw new \RuntimeException((string) ($sent['message'] ?? 'Unable to send the quotation email.'));
        }

        $update = array(
            'status' => 'Sent',
            'sent_at' => $now,
            'public_token' => $token,
            'updated_by' => $this->model->userId($context),
        );
        if ($this->hasColumn('customer_email')) {
            $update['customer_email'] = $to;
        }
        if ($this->hasColumn('pdf_path')) {
            $update['pdf_path'] = $pdf['pdf_path'];
        }
        $this->model->db()->table('sales_quotes')->where('id', $numericId)->update($update);
        $this->freezeVersion(
            $context,
            array_merge($row, $update),
            'Sent',
            $kind === 'follow_up' ? 'follow-up send' : 'customer send',
            (string) ($pdf['pdf_path'] ?? ''),
            $kind === 'follow_up'
        );
        (new SalesStatusSyncService())->syncFromQuote($context, array_merge($row, $update));
        (new SalesEmailLogService())->log($context, array(
            'entity_type' => 'quotation', 'entity_id' => $numericId, 'entity_ref' => (string) $row['quote_no'],
            'kind' => $kind,
            'from_email' => (string) ($sent['data']['from_email'] ?? ''),
            'from_name' => (string) ($sent['data']['from_name'] ?? $salesperson),
            'salesperson_name' => $salesperson, 'to_email' => $to, 'subject' => $subject,
            'body_html' => $html, 'body_text' => $alt, 'pdf_path' => $pdf['pdf_path'],
            'delivery_status' => 'Sent', 'provider_message' => (string) ($sent['message'] ?? 'Email sent.'), 'sent_at' => $now,
        ));
        $this->scheduleFollowUp($context, $row, $to);
        $this->audit->log($context, 'quotation', $numericId, 'send', array('status' => $status), array('status' => 'Sent', 'to' => $to));
        $this->logQuoteActivity($context, $row, 'email', 'Quotation ' . $row['quote_no'] . ' emailed', 'Sent to ' . $to . ' with PDF. Follow-up reminder created.');

        $dto = $this->get($context, $numericId);
        $dto['sent_to'] = $to;
        $dto['public_url'] = $publicUrl;
        $dto['pdf_path'] = $pdf['pdf_path'];
        $dto['example'] = 'Send quotation ' . $row['quote_no'] . ' to ' . $to;
        return $dto;
    }

    public function accept(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->requireRow($context, $id);
        $mode = (string) ($payload['acceptance_mode'] ?? ($payload['mode'] ?? 'online'));
        $evidence = trim((string) ($payload['evidence'] ?? ($payload['evidence_ref'] ?? ($payload['po'] ?? ''))));
        return $this->acceptQuoteRow($context, $row, 'Sales user', $mode, $evidence);
    }

    public function reject(array $context, $id, array $payload = array()): array
    {
        $this->access->assertCan($context, 'quotations.edit');
        $row = $this->requireRow($context, $id);
        return $this->rejectQuoteRow($context, $row, (string) ($payload['reason'] ?? ($payload['rejection_reason'] ?? '')), 'Sales user');
    }

    public function publicView(string $token): array
    {
        $row = $this->requirePublicRow($token);
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('Sent', 'Approved', 'Pending Approval', 'Draft'), true)) {
            $update = array('status' => 'Viewed');
            if ($this->hasColumn('viewed_at') && empty($row['viewed_at'])) {
                $update['viewed_at'] = date('Y-m-d H:i:s');
            }
            $this->model->db()->table('sales_quotes')->where('id', (int) $row['id'])->update($update);
            $row = $this->findByPublicToken($token) ?: $row;
            $row['status'] = 'Viewed';
        }
        return $this->publicDto($row);
    }

    public function publicAccept(string $token, $versionNo = 0): array
    {
        $row = $this->requirePublicRow($token);
        $this->assertCustomerVersion($row, $versionNo);
        $context = $this->systemContextFromQuote($row);
        return $this->acceptQuoteRow($context, $row, 'Customer (email)', 'online', '');
    }

    public function publicReject(string $token, $reason = '', $versionNo = 0): array
    {
        $row = $this->requirePublicRow($token);
        $this->assertCustomerVersion($row, $versionNo);
        $context = $this->systemContextFromQuote($row);
        return $this->rejectQuoteRow($context, $row, (string) $reason, 'Customer (email)');
    }

    protected function assertCustomerVersion(array $row, $versionNo): void
    {
        $current = max(1, (int) ($row['version_count'] ?? 1));
        $asked = (int) $versionNo;
        if ($asked > 0 && $asked !== $current) {
            throw new \InvalidArgumentException('This link is for an older quotation. Open the latest quotation and review the current price.');
        }
        if ($current > 1 && $asked !== $current) {
            throw new \InvalidArgumentException('This quotation was revised. Open the latest link and review the current price before deciding.');
        }
    }

    protected function acceptQuoteRow(array $context, array $row, $source, $mode = 'online', $evidence = ''): array
    {
        $id = (int) $row['id'];
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('Rejected', 'Cancelled', 'Expired'), true)) {
            throw new \InvalidArgumentException('This quotation can no longer be accepted.');
        }
        if (in_array($status, array('Accepted', 'Converted to Order'), true)) {
            $dto = $this->toDto($row);
            $dto['order'] = $this->existingOrderDto($context, $id);
            $dto['already'] = true;
            return $dto;
        }

        $this->assertNotExpired($row);
        $now = date('Y-m-d H:i:s');
        $lock = array(
            'status' => 'Accepted',
            'accepted_at' => $now,
            'updated_by' => $this->model->userId($context),
        );
        if ($this->hasColumn('is_locked')) {
            $lock['is_locked'] = 1;
        }
        if ($this->hasColumn('acceptance_mode')) {
            $lock['acceptance_mode'] = (string) $mode;
        }
        if ($this->hasColumn('acceptance_evidence') && $evidence !== '') {
            $lock['acceptance_evidence'] = $evidence;
        }
        $fromCustomer = stripos((string) $source, 'Customer') !== false;
        if ($fromCustomer) {
            $lock['acceptance_mode'] = 'customer';
        }
        $lock['customer_response'] = $fromCustomer ? 'Lead accepted' : 'Accepted by sales';
        $this->ensureCustomerResponseColumn();
        $this->model->db()->table('sales_quotes')->where('id', $id)->update($lock);
        $this->ensureAcceptedSnapshot($context, array_merge($row, $lock));
        (new SalesStatusSyncService())->syncFromQuote($context, array_merge($row, $lock));
        if ($evidence !== '' && $this->model->tableExists('sales_attachments')) {
            try {
                $this->model->db()->table('sales_attachments')->insert(array(
                    'company_id' => $row['company_id'],
                    'brand_id' => $row['brand_id'],
                    'entity_type' => 'quotation',
                    'entity_id' => $id,
                    'file_name' => 'acceptance_evidence',
                    'original_name' => 'acceptance',
                    'file_path' => $evidence,
                    'category' => 'po',
                    'description' => 'Acceptance via ' . $mode . ' / ' . $source,
                    'uploaded_by' => $this->model->userId($context),
                    'created_at' => $now,
                ));
            } catch (\Throwable $e) {
            }
        }

        $quote = $this->get($context, $id);
        $orders = new SalesOrderService();
        try {
            $order = $orders->createFromQuote($context, $id);
        } catch (\InvalidArgumentException $e) {
            if (stripos($e->getMessage(), 'Already in Sales Order') !== false) {
                $order = $this->existingOrderDto($context, $id);
                $quote['order'] = $order;
                $quote['already'] = true;
                $quote['already_message'] = $e->getMessage();
                return $quote;
            }
            throw $e;
        }
        $quote['order'] = $order;
        $this->logQuoteActivity(
            $context,
            $row,
            'note',
            'Quotation ' . $row['quote_no'] . ' accepted',
            'Accepted via ' . $source . ' (' . $mode . '). Final version locked. Sales order ' . (string) ($order['id'] ?? '') . ' created.'
        );
        return $quote;
    }

    protected function rejectQuoteRow(array $context, array $row, $reason, $source): array
    {
        $id = (int) $row['id'];
        $status = (string) ($row['status'] ?? '');
        if (in_array($status, array('Accepted', 'Converted to Order'), true)) {
            throw new \InvalidArgumentException('This quotation is already accepted.');
        }
        if ($status === 'Rejected') {
            $dto = $this->toDto($row);
            $dto['already'] = true;
            return $dto;
        }

        $reason = trim((string) $reason);
        $update = array(
            'status' => 'Rejected',
            'updated_by' => $this->model->userId($context),
        );
        if ($this->hasColumn('rejected_at')) {
            $update['rejected_at'] = date('Y-m-d H:i:s');
        }
        if ($this->hasColumn('rejection_reason') && $reason !== '') {
            $update['rejection_reason'] = substr($reason, 0, 255);
        }
        $fromCustomer = stripos((string) $source, 'Customer') !== false;
        $update['customer_response'] = $fromCustomer ? 'Lead rejected' : 'Rejected by sales';
        $this->ensureCustomerResponseColumn();
        $this->model->db()->table('sales_quotes')->where('id', $id)->update($update);
        $this->audit->log($context, 'quotation', $id, 'update', array('status' => $status), array('status' => 'Rejected'));
        $this->logQuoteActivity($context, $row, 'note', 'Quotation ' . $row['quote_no'] . ' rejected', 'Rejected via ' . $source . ($reason !== '' ? ': ' . $reason : '.'));
        (new SalesStatusSyncService())->syncFromQuote($context, array_merge($row, $update));
        return $this->toDto($this->find($context, $id) ?: $row);
    }

    protected function setStatus(array $context, int $id, string $status, string $action): array
    {
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Quotation not found.');
        }
        $update = array('status' => $status, 'updated_by' => $this->model->userId($context));
        if ($status === 'Sent') {
            $update['sent_at'] = date('Y-m-d H:i:s');
        }
        if ($status === 'Accepted') {
            $update['accepted_at'] = date('Y-m-d H:i:s');
        }
        $this->model->db()->table('sales_quotes')->where('id', $id)->update($update);
        $this->audit->log($context, 'quotation', $id, $action, array('status' => $row['status']), array('status' => $status));
        (new SalesStatusSyncService())->syncFromQuote($context, array_merge($row, $update));
        return $this->get($context, $id);
    }

    public function find(array $context, int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_quotes')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_quotes')->where('id', $id);
        $this->model->applyTenant($builder, $context);
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function findByRef(array $context, $id): ?array
    {
        if (!$this->model->tableExists('sales_quotes')) {
            return null;
        }
        $raw = trim((string) $id);
        if ($raw === '') {
            return null;
        }
        $builder = $this->model->db()->table('sales_quotes');
        $this->model->applyTenant($builder, $context);
        if (is_numeric($raw) && strpos($raw, '-') === false) {
            $builder->where('id', (int) $raw);
        } else {
            $builder->groupStart()->where('quote_no', $raw)->orWhere('id', (int) $raw)->groupEnd();
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    public function findLatestForDeal(array $context, int $dealId): ?array
    {
        if ($dealId <= 0 || !$this->model->tableExists('sales_quotes')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_quotes')->where('deal_id', $dealId);
        $this->model->applyTenant($builder, $context);
        $row = $builder->orderBy('id', 'DESC')->get()->getRowArray();
        return $row ?: null;
    }

    public function findLatestForLead(array $context, int $leadId): ?array
    {
        if ($leadId <= 0 || !$this->model->tableExists('sales_quotes')) {
            return null;
        }
        if (!$this->model->db()->fieldExists('lead_id', 'sales_quotes')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_quotes')->where('lead_id', $leadId);
        $this->model->applyTenant($builder, $context);
        $row = $builder->orderBy('id', 'DESC')->get()->getRowArray();
        return $row ?: null;
    }

    public function previewHtml(array $row, $note = '', $kind = 'quotation'): string
    {
        $mail = new SalesMailService();
        $brandId = (int) ($row['brand_id'] ?? 0);
        $token = trim((string) ($row['public_token'] ?? ''));
        if ($token === '') {
            $token = 'preview';
        }
        $publicUrl = $mail->publicQuoteUrl($token, $brandId);
        return $this->customerEmailHtml($row, $publicUrl, $publicUrl . '/accept', $publicUrl . '/reject', $note, $kind);
    }

    public function findByPublicToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '' || !$this->model->tableExists('sales_quotes') || !$this->hasColumn('public_token')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_quotes')->where('public_token', $token);
        if ($this->model->db()->fieldExists('deleted_at', 'sales_quotes')) {
            $builder->where('deleted_at', null);
        }
        $row = $builder->get()->getRowArray();
        return $row ?: null;
    }

    protected function resolveDealId(array $context, array $payload): int
    {
        $ref = $payload['deal_id'] ?? $payload['opportunity'] ?? $payload['opp'] ?? $payload['oppId'] ?? '';
        if ($ref === '' || $ref === null) {
            return 0;
        }
        $deal = (new SalesOpportunityService())->findByRef($context, $ref);
        return $deal ? (int) $deal['id'] : (is_numeric($ref) ? (int) $ref : 0);
    }

    public function toDto(array $row): array
    {
        $oppId = null;
        if (!empty($row['deal_id']) && $this->model->tableExists('sales_deals')) {
            $deal = $this->model->db()->table('sales_deals')->select('deal_no')->where('id', (int) $row['deal_id'])->get()->getRowArray();
            $oppId = $deal ? (string) $deal['deal_no'] : (string) $row['deal_id'];
        }
        $customerId = null;
        $customerEmail = (string) ($row['customer_email'] ?? '');
        if (!empty($row['account_id']) && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->select('account_no, email, name')->where('id', (int) $row['account_id'])->get()->getRowArray();
            $customerId = $acc ? (string) $acc['account_no'] : (string) $row['account_id'];
            if ($customerEmail === '' && $acc) {
                $customerEmail = (string) ($acc['email'] ?? '');
            }
        }
        $versionNo = (int) ($row['version_count'] ?? 1);
        $revision = 'R' . max(0, $versionNo - 1);
        $versions = array();
        if ($this->model->tableExists('sales_quote_versions')) {
            $verRows = $this->model->db()->table('sales_quote_versions')
                ->where('quote_id', (int) $row['id'])
                ->orderBy('version_no', 'ASC')
                ->get()->getResultArray();
            foreach ($verRows as $v) {
                $versions[] = array(
                    'id' => (int) ($v['id'] ?? 0),
                    'ver' => (string) ($v['revision_label'] ?? ('R' . max(0, ((int) $v['version_no']) - 1))),
                    'amount' => (float) ($v['total_amount'] ?? 0),
                    'status' => (string) ($v['status'] ?? ''),
                    'date' => (string) ($v['created_at'] ?? ''),
                    'frozen' => trim((string) ($v['snapshot_json'] ?? '')) !== '',
                    'current' => !empty($v['is_current']),
                    'winning' => !empty($v['is_winning']),
                    'readonly' => ((string) ($v['status'] ?? '')) === 'Superseded' || empty($v['is_current']),
                );
            }
        }
        return array(
            'numeric_id' => (int) $row['id'],
            'id' => (string) $row['quote_no'],
            'customer' => (string) ($row['title'] ?? ''),
            'customerId' => $customerId,
            'oppId' => $oppId,
            'date' => (string) ($row['created_at'] ?? ''),
            'valid' => (string) ($row['valid_until'] ?? ''),
            'amount' => (float) ($row['subtotal'] ?? 0),
            'discount' => (float) ($row['discount_amount'] ?? 0),
            'tax' => (float) ($row['tax_amount'] ?? 0),
            'ship' => (float) ($row['shipping_amount'] ?? 0),
            'total' => $this->displayTotal($row),
            'status' => $this->uiStatus((string) ($row['status'] ?? 'Draft')),
            'owner' => (string) ($row['owner_user_id'] ?? ''),
            'version' => $revision,
            'version_no' => $versionNo,
            'versions' => $versions,
            'locked' => !empty($row['is_locked']) || in_array((string) ($row['status'] ?? ''), array('Accepted', 'Converted to Order'), true),
            'acceptance_mode' => (string) ($row['acceptance_mode'] ?? ''),
            'acceptance_evidence' => (string) ($row['acceptance_evidence'] ?? ''),
            'pdf_path' => (string) ($row['pdf_path'] ?? ''),
            'terms' => (string) ($row['payment_terms'] ?? ''),
            'payment' => (string) ($row['payment_terms'] ?? ''),
            'delivery' => (string) ($row['delivery_terms'] ?? ''),
            'email' => $customerEmail,
            'sent_at' => (string) ($row['sent_at'] ?? ''),
            'viewed_at' => (string) ($row['viewed_at'] ?? ''),
            'accepted_at' => (string) ($row['accepted_at'] ?? ''),
            'approval_status' => (string) ($row['approval_status'] ?? 'Not Required'),
            'customer_response' => (string) ($row['customer_response'] ?? ''),
            'rejection_reason' => (string) ($row['rejection_reason'] ?? ''),
            'items' => $this->quoteItemsDetailed((int) $row['id']),
            'order_id' => $this->linkedOrderRef((int) ($row['id'] ?? 0)),
            'current_version_id' => (int) ($row['current_version_id'] ?? 0),
            'accepted_version_id' => (int) ($row['accepted_version_id'] ?? 0),
        );
    }

    public function freezeVersion(array $context, array $row, $status = 'Sent', $reason = '', $pdfPath = '', $keepExistingSnapshot = false): array
    {
        if (!$this->model->tableExists('sales_quote_versions')) {
            return array();
        }
        $quoteId = (int) ($row['id'] ?? 0);
        if ($quoteId <= 0) {
            return array();
        }
        $now = date('Y-m-d H:i:s');
        $current = $this->currentVersionRow($quoteId);
        if ($current && in_array((string) ($current['status'] ?? ''), array('Sent', 'Accepted'), true) && trim((string) ($current['snapshot_json'] ?? '')) !== '') {
            $keepExistingSnapshot = true;
        }
        if ($current && $keepExistingSnapshot && trim((string) ($current['snapshot_json'] ?? '')) !== '') {
            $touch = array('status' => $status, 'updated_at' => $now);
            if ($pdfPath !== '') {
                $touch['pdf_path'] = $pdfPath;
            }
            if ($status === 'Sent' && empty($current['sent_at'])) {
                $touch['sent_at'] = $now;
            }
            $this->model->db()->table('sales_quote_versions')->where('id', (int) $current['id'])->update($touch);
            $this->stampQuoteVersion($quoteId, (int) $current['id'], (int) ($current['version_no'] ?? 1));
            return $this->currentVersionRow($quoteId) ?: $current;
        }
        if ($current && in_array((string) ($current['status'] ?? ''), array('Draft', 'Sent'), true)) {
            $payload = $this->versionRowPayload($context, $row, (int) ($current['version_no'] ?? 1), (string) ($current['revision_label'] ?? 'R0'), $status, $reason, true);
            if ($pdfPath !== '') {
                $payload['pdf_path'] = $pdfPath;
            }
            if ($status === 'Sent') {
                $payload['sent_at'] = $now;
            }
            if ($keepExistingSnapshot && trim((string) ($current['snapshot_json'] ?? '')) !== '') {
                unset($payload['snapshot_json']);
                unset($payload['subtotal'], $payload['discount_amount'], $payload['tax_amount'], $payload['shipping_amount'], $payload['total_amount']);
            }
            $payload['updated_at'] = $now;
            $this->model->db()->table('sales_quote_versions')->where('id', (int) $current['id'])->update($payload);
            $this->stampQuoteVersion($quoteId, (int) $current['id'], (int) ($current['version_no'] ?? 1));
            $this->stampItemsVersion($quoteId, (int) $current['id']);
            return $this->currentVersionRow($quoteId) ?: $current;
        }
        $versionNo = $current ? ((int) $current['version_no'] + 1) : 1;
        return $this->insertVersion($context, $row, $versionNo, 'R' . max(0, $versionNo - 1), $status, $reason, true, $pdfPath);
    }

    public function ensureAcceptedSnapshot(array $context, array $row): array
    {
        $ver = $this->freezeVersion($context, $row, 'Accepted', 'accepted', (string) ($row['pdf_path'] ?? ''), true);
        if (!$ver) {
            return array();
        }
        $this->model->db()->table('sales_quote_versions')->where('id', (int) $ver['id'])->update(array(
            'status' => 'Accepted',
            'is_winning' => 1,
            'is_current' => 1,
        ));
        $this->stampQuoteVersion((int) $row['id'], (int) $ver['id'], (int) ($ver['version_no'] ?? 1), true);
        return $this->currentVersionRow((int) $row['id']) ?: $ver;
    }

    public function currentVersionRow(int $quoteId): ?array
    {
        if ($quoteId <= 0 || !$this->model->tableExists('sales_quote_versions')) {
            return null;
        }
        $row = $this->model->db()->table('sales_quote_versions')->where('quote_id', $quoteId)->where('is_current', 1)->orderBy('version_no', 'DESC')->get()->getRowArray();
        return $row ?: null;
    }

    protected function insertVersion(array $context, array $row, $versionNo, $label, $status, $reason, $current, $pdfPath = ''): array
    {
        $payload = $this->versionRowPayload($context, $row, (int) $versionNo, (string) $label, $status, $reason, $current);
        if ($pdfPath !== '') {
            $payload['pdf_path'] = $pdfPath;
        }
        if ($status === 'Sent') {
            $payload['sent_at'] = date('Y-m-d H:i:s');
        }
        $this->model->db()->table('sales_quote_versions')->insert($payload);
        $id = (int) $this->model->db()->insertID();
        if ($current) {
            $this->stampQuoteVersion((int) $row['id'], $id, (int) $versionNo);
            $this->stampItemsVersion((int) $row['id'], $id);
        }
        $saved = $this->model->db()->table('sales_quote_versions')->where('id', $id)->get()->getRowArray();
        return $saved ?: $payload;
    }

    protected function versionRowPayload(array $context, array $row, int $versionNo, $label, $status, $reason, $current): array
    {
        $snap = json_encode($this->versionSnapshot($context, $row));
        return array(
            'company_id' => $row['company_id'] ?? $this->model->companyId($context),
            'brand_id' => $row['brand_id'] ?? $this->model->brandId($context),
            'quote_id' => (int) $row['id'],
            'version_no' => $versionNo,
            'revision_label' => $label,
            'reason' => $reason,
            'subtotal' => $row['subtotal'] ?? 0,
            'discount_amount' => $row['discount_amount'] ?? 0,
            'tax_amount' => $row['tax_amount'] ?? 0,
            'shipping_amount' => $row['shipping_amount'] ?? 0,
            'total_amount' => $row['total_amount'] ?? 0,
            'valid_until' => $row['valid_until'] ?? null,
            'payment_terms' => $row['payment_terms'] ?? null,
            'delivery_terms' => $row['delivery_terms'] ?? null,
            'terms_conditions' => $row['terms_conditions'] ?? null,
            'snapshot_json' => $snap !== false ? $snap : null,
            'status' => $status,
            'is_current' => $current ? 1 : 0,
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
    }

    protected function versionSnapshot(array $context, array $row): array
    {
        $fields = array();
        try {
            $fields = (new SalesDocumentFieldService())->valuesFor($context, 'quote', (int) $row['id'], 'staff');
        } catch (\Throwable $e) {
        }
        return array(
            'quote_no' => $row['quote_no'] ?? '',
            'title' => $row['title'] ?? '',
            'account_id' => $row['account_id'] ?? null,
            'deal_id' => $row['deal_id'] ?? null,
            'lead_id' => $row['lead_id'] ?? null,
            'subtotal' => (float) ($row['subtotal'] ?? 0),
            'discount_amount' => (float) ($row['discount_amount'] ?? 0),
            'tax_amount' => (float) ($row['tax_amount'] ?? 0),
            'shipping_amount' => (float) ($row['shipping_amount'] ?? 0),
            'total_amount' => (float) ($row['total_amount'] ?? 0),
            'valid_until' => $row['valid_until'] ?? null,
            'payment_terms' => $row['payment_terms'] ?? '',
            'delivery_terms' => $row['delivery_terms'] ?? '',
            'warranty_terms' => $row['warranty_terms'] ?? '',
            'terms_conditions' => $row['terms_conditions'] ?? '',
            'notes' => $row['notes'] ?? '',
            'document_description' => $row['document_description'] ?? '',
            'template_id' => (int) ($row['template_id'] ?? 0),
            'theme_id' => (int) ($row['theme_id'] ?? 0),
            'currency' => $row['currency'] ?? 'INR',
            'items' => $this->quoteItemsDetailed((int) $row['id']),
            'custom_fields' => $fields,
            'commercial_steps' => array(
                array('label' => 'Subtotal', 'amount' => (float) ($row['subtotal'] ?? 0)),
                array('label' => 'Discount', 'amount' => (float) ($row['discount_amount'] ?? 0)),
                array('label' => 'Tax', 'amount' => (float) ($row['tax_amount'] ?? 0)),
                array('label' => 'Shipping', 'amount' => (float) ($row['shipping_amount'] ?? 0)),
                array('label' => 'Total', 'amount' => (float) ($row['total_amount'] ?? 0)),
            ),
            'frozen_at' => date('c'),
        );
    }

    protected function stampQuoteVersion(int $quoteId, int $versionId, int $versionNo, $accepted = false): void
    {
        $update = array();
        if ($this->hasColumn('current_version_id')) {
            $update['current_version_id'] = $versionId;
        }
        if ($this->hasColumn('version_count')) {
            $update['version_count'] = max($versionNo, 1);
        }
        if ($accepted && $this->hasColumn('accepted_version_id')) {
            $update['accepted_version_id'] = $versionId;
        }
        if ($update) {
            $this->model->db()->table('sales_quotes')->where('id', $quoteId)->update($update);
        }
    }

    protected function stampItemsVersion(int $quoteId, int $versionId): void
    {
        if ($quoteId <= 0 || $versionId <= 0 || !$this->model->tableExists('sales_quote_items')) {
            return;
        }
        if (!$this->model->db()->fieldExists('quote_version_id', 'sales_quote_items')) {
            return;
        }
        $this->model->db()->table('sales_quote_items')->where('quote_id', $quoteId)->update(array('quote_version_id' => $versionId));
    }

    protected function publicDto(array $row): array
    {
        $dto = $this->toDto($row);
        unset($dto['costing']);
        $dto['items'] = $this->quoteItems((int) $row['id']);
        $dto['buyer'] = (string) ($row['title'] ?? 'Customer');
        $dto['custom_fields'] = (new SalesDocumentFieldService())->valuesFor($this->systemContextFromQuote($row), 'quote', (int) $row['id'], 'customer');
        $dto['document_html'] = $this->customerDocumentEmbed($row);
        return $dto;
    }

    protected function requireRow(array $context, $id): array
    {
        $row = $this->findByRef($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Quotation not found.');
        }
        return $row;
    }

    protected function requirePublicRow(string $token): array
    {
        $row = $this->findByPublicToken($token);
        if (!$row) {
            throw new \InvalidArgumentException('This quotation link is invalid or has expired.');
        }
        return $row;
    }

    protected function systemContextFromQuote(array $quote): array
    {
        $owner = (int) ($quote['owner_user_id'] ?? ($quote['created_by'] ?? 0));
        return array(
            'user_id' => $owner,
            'company_id' => (int) ($quote['company_id'] ?? 1),
            'brand_id' => (int) ($quote['brand_id'] ?? 1),
            'permissions' => array('sales.*'),
            'can_access' => true,
            'is_admin' => true,
            'access_scope' => 'organisation',
            'display_name' => 'Customer (email)',
            'erp_can_access' => true,
        );
    }

    public function resolveCustomerEmail(array $row, array $payload): string
    {
        $candidates = array(
            $payload['to'] ?? '',
            $payload['email'] ?? '',
            $payload['customer_email'] ?? '',
            $row['customer_email'] ?? '',
        );
        foreach ($candidates as $value) {
            $email = $this->normalizeEmail($value);
            if ($email !== '') {
                return $email;
            }
        }

        $accountId = (int) ($row['account_id'] ?? 0);
        if ($accountId > 0 && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')->where('id', $accountId)->get()->getRowArray();
            $email = $this->normalizeEmail($acc['email'] ?? '');
            if ($email !== '') {
                return $email;
            }
        }

        $contactId = (int) ($row['contact_id'] ?? 0);
        if ($contactId > 0 && $this->model->tableExists('sales_contacts')) {
            $contact = $this->model->db()->table('sales_contacts')->where('id', $contactId)->get()->getRowArray();
            $email = $this->normalizeEmail($contact['email'] ?? '');
            if ($email !== '') {
                return $email;
            }
        }

        $leadId = (int) ($row['lead_id'] ?? 0);
        if ($leadId > 0 && $this->model->tableExists('sales_leads')) {
            $lead = $this->model->db()->table('sales_leads')->where('id', $leadId)->get()->getRowArray();
            $email = $this->normalizeEmail($lead['email'] ?? '');
            if ($email !== '') {
                return $email;
            }
        }

        $dealId = (int) ($row['deal_id'] ?? 0);
        if ($dealId > 0 && $this->model->tableExists('sales_deals')) {
            $deal = $this->model->db()->table('sales_deals')->where('id', $dealId)->get()->getRowArray();
            $accountId = (int) ($deal['account_id'] ?? 0);
            if ($accountId > 0 && $this->model->tableExists('sales_accounts')) {
                $acc = $this->model->db()->table('sales_accounts')->where('id', $accountId)->get()->getRowArray();
                $email = $this->normalizeEmail($acc['email'] ?? '');
                if ($email !== '') {
                    return $email;
                }
            }
            $leadId = (int) ($deal['lead_id'] ?? 0);
            if ($leadId > 0 && $this->model->tableExists('sales_leads')) {
                $lead = $this->model->db()->table('sales_leads')->where('id', $leadId)->get()->getRowArray();
                $email = $this->normalizeEmail($lead['email'] ?? '');
                if ($email !== '') {
                    return $email;
                }
            }
        }

        $title = trim((string) ($row['title'] ?? ($payload['customer'] ?? '')));
        if ($title !== '' && $this->model->tableExists('sales_accounts')) {
            $acc = $this->model->db()->table('sales_accounts')
                ->groupStart()
                    ->where('name', $title)
                    ->orWhere('account_no', $title)
                ->groupEnd()
                ->get()->getRowArray();
            $email = $this->normalizeEmail($acc['email'] ?? '');
            if ($email !== '') {
                return $email;
            }
        }

        return '';
    }

    /**
     * Match stored calculations back to their product lines.
     * Cost figures stay off the line unless this user may see margin.
     *
     * @param array<int,array<string,mixed>> $items
     * @param array<int,array<string,mixed>> $snapshots
     * @return array<int,array<string,mixed>>
     */
    protected function attachCpqSnapshots(array $items, array $snapshots, $canCost)
    {
        $byProduct = array();
        foreach ($snapshots as $snap) {
            if (!is_array($snap)) {
                continue;
            }
            $productId = (int) ($snap['product_id'] ?? 0);
            if ($productId <= 0) {
                continue;
            }
            if (!isset($byProduct[$productId])) {
                $byProduct[$productId] = array();
            }
            $byProduct[$productId][] = $snap;
        }
        $needed = array();
        foreach ($items as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId > 0) {
                $needed[$productId] = isset($needed[$productId]) ? $needed[$productId] + 1 : 1;
            }
        }
        $current = array();
        foreach ($byProduct as $productId => $rows) {
            $count = isset($needed[$productId]) ? (int) $needed[$productId] : 0;
            if ($count > 0 && count($rows) > $count) {
                $rows = array_slice($rows, count($rows) - $count);
            }
            $current[$productId] = $rows;
        }
        $cursor = array();
        foreach ($items as $index => $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId <= 0 || empty($current[$productId])) {
                continue;
            }
            $at = isset($cursor[$productId]) ? (int) $cursor[$productId] : 0;
            if (!isset($current[$productId][$at])) {
                continue;
            }
            $cursor[$productId] = $at + 1;
            $snap = $current[$productId][$at];
            $view = array(
                'inputs' => isset($snap['inputs']) && is_array($snap['inputs']) ? $snap['inputs'] : array(),
                'bindings' => isset($snap['bindings']) && is_array($snap['bindings']) ? $snap['bindings'] : array(),
                'pricing_rule_codes' => isset($snap['pricing_rule_codes']) && is_array($snap['pricing_rule_codes']) ? array_values($snap['pricing_rule_codes']) : array(),
                'customer_steps' => isset($snap['customer_steps']) && is_array($snap['customer_steps']) ? $snap['customer_steps'] : array(),
                'formula_steps' => isset($snap['formula_steps']) && is_array($snap['formula_steps']) ? $snap['formula_steps'] : array(),
                'formula_versions' => isset($snap['formula_versions']) && is_array($snap['formula_versions']) ? $snap['formula_versions'] : array(),
                'total_amount' => (float) ($snap['total_amount'] ?? 0),
            );
            if ($canCost && isset($snap['costing'])) {
                $view['costing'] = $snap['costing'];
            }
            $items[$index]['cpq'] = $view;
        }
        return $items;
    }

    protected function quoteItems(int $quoteId): array
    {
        return array_map(function ($item) {
            return array(
                'name' => (string) ($item['product'] ?? $item['name'] ?? 'Item'),
                'qty' => (float) ($item['qty'] ?? $item['quantity'] ?? 1),
                'uom' => (string) ($item['uom'] ?? 'Nos'),
                'total' => (float) ($item['amount'] ?? $item['line_total'] ?? $item['total'] ?? 0),
                'delivery_days' => (int) ($item['delivery_days'] ?? 0),
            );
        }, $this->quoteItemsDetailed($quoteId));
    }

    protected function quoteItemsDetailed(int $quoteId): array
    {
        if ($quoteId <= 0 || !$this->model->tableExists('sales_quote_items')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_quote_items')->where('quote_id', $quoteId)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $item) {
            $out[] = array(
                'id' => (int) ($item['id'] ?? 0),
                'product_id' => (int) ($item['product_id'] ?? 0) ?: null,
                'product' => (string) ($item['product_name'] ?? 'Item'),
                'name' => (string) ($item['product_name'] ?? 'Item'),
                'sku' => (string) ($item['sku'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
                'qty' => (float) ($item['quantity'] ?? 1),
                'quantity' => (float) ($item['quantity'] ?? 1),
                'uom' => (string) ($item['uom'] ?? 'Nos'),
                'rate' => (float) ($item['unit_price'] ?? 0),
                'unit_price' => (float) ($item['unit_price'] ?? 0),
                'discount_pct' => (float) ($item['discount_pct'] ?? 0),
                'discount' => (float) ($item['discount_amount'] ?? 0),
                'tax_rate' => (float) ($item['tax_rate'] ?? 0),
                'tax' => (float) ($item['tax_amount'] ?? 0),
                'amount' => (float) ($item['line_total'] ?? 0),
                'line_total' => (float) ($item['line_total'] ?? 0),
                'delivery_days' => (int) ($item['delivery_days'] ?? 0),
            );
        }
        return $out;
    }

    /**
     * Replace the quotation lines with the products the user selected.
     *
     * @return array{recalculated:bool,totals:array}
     */
    protected function persistQuoteItems(array $context, int $quoteId, array $payload, ?array $deal, ?array $account): array
    {
        if ($quoteId <= 0 || !$this->model->tableExists('sales_quote_items')) {
            return array('recalculated' => false, 'totals' => array());
        }
        $lines = $this->explicitQuoteLines($payload, $context);
        if (!$lines) {
            return array('recalculated' => false, 'totals' => array());
        }
        $companyId = max(1, $this->model->companyId($context));
        $brandId = max(1, $this->model->brandId($context));
        $subtotal = 0.0;
        $taxTotal = 0.0;
        $discountTotal = 0.0;
        $snapshots = array();
        $prepared = array();
        foreach ($lines as $sort => $line) {
            if (!empty($line['cpq']) && is_array($line['cpq'])) {
                $priced = (new SalesCpqService())->applyLineConfiguration($context, $line['cpq'], $line);
                $line = $priced['line'];
                $snapshots[] = $priced['snapshot'];
            }
            unset($line['cpq']);
            $prepared[] = $line;
        }
        $this->model->db()->table('sales_quote_items')->where('quote_id', $quoteId)->delete();
        foreach ($prepared as $sort => $line) {
            $subtotal += (float) $line['line_subtotal'];
            $taxTotal += (float) $line['tax_amount'];
            $discountTotal += (float) $line['discount_amount'];
            $this->model->db()->table('sales_quote_items')->insert(array(
                'company_id' => $companyId,
                'brand_id' => $brandId,
                'quote_id' => $quoteId,
                'product_id' => $line['product_id'] ?: null,
                'product_name' => $line['product_name'],
                'sku' => $line['sku'],
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'uom' => $line['uom'],
                'unit_price' => $this->money($line['unit_price']),
                'discount_pct' => $line['discount_pct'],
                'discount_amount' => $this->money($line['discount_amount']),
                'tax_rate' => $line['tax_rate'],
                'tax_amount' => $this->money($line['tax_amount']),
                'line_total' => $this->money($line['line_total']),
                'delivery_days' => (int) ($line['delivery_days'] ?? 0),
                'sort_order' => $sort,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        $ship = $this->money($payload['ship'] ?? $payload['shipping_amount'] ?? 0);
        $grand = max(0, $subtotal - $discountTotal + $taxTotal + (float) $ship);
        return array(
            'recalculated' => true,
            'totals' => array(
                'subtotal' => $this->money($subtotal),
                'discount_amount' => $this->money($discountTotal),
                'tax_amount' => $this->money($taxTotal),
                'shipping_amount' => $ship,
                'total_amount' => $this->money($grand),
            ),
            'cpq_snapshots' => $snapshots,
        );
    }

    /**
     * @param array<string,mixed> $saved
     */
    protected function storeCpqSnapshots(array $context, $quoteId, array $saved): void
    {
        if (empty($saved['cpq_snapshots']) || !is_array($saved['cpq_snapshots'])) {
            return;
        }
        $service = new SalesCalculationSnapshotService();
        foreach ($saved['cpq_snapshots'] as $snapshot) {
            if (is_array($snapshot)) {
                $service->store($context, (int) $quoteId, $snapshot);
            }
        }
    }

    /**
     * Use line tax rates when a line has one. Otherwise keep the quotation's existing tax rate.
     *
     * @return array<int,array<string,mixed>>
     */
    protected function linesForHeaderTax(int $quoteId): array
    {
        $lines = $this->quoteItemsDetailed($quoteId);
        foreach ($lines as $line) {
            if ((float) ($line['tax_rate'] ?? 0) > 0) {
                return $lines;
            }
        }
        return array();
    }

    /**
     * Only products the user selected are stored. A deal name or amount never becomes a line.
     *
     * @return array<int,array<string,mixed>>
     */
    protected function explicitQuoteLines(array $payload, array $context = array()): array
    {
        $raw = $payload['items'] ?? $payload['line_items'] ?? $payload['products'] ?? null;
        $lines = array();
        if (!is_array($raw)) {
            return $lines;
        }
        foreach ($raw as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['product_name'] ?? $item['product'] ?? $item['name'] ?? ''));
            $productId = (int) ($item['product_id'] ?? 0);
            if ($productId <= 0 || $name === '' || $this->isPlaceholderProduct($name)) {
                continue;
            }
            $line = $this->normalizeQuoteLine($item, $idx, $context);
            if (!empty($item['cpq']) && is_array($item['cpq'])) {
                $line['cpq'] = $item['cpq'];
            }
            $lines[] = $line;
        }
        return $lines;
    }

    protected function isPlaceholderProduct(string $name): bool
    {
        $name = strtolower(trim($name));
        return in_array($name, array('item', 'commercial line', 'quotation line', 'quotation'), true);
    }

    protected function quoteHasChosenProduct(int $quoteId): bool
    {
        foreach ($this->quoteItemsDetailed($quoteId) as $item) {
            $name = trim((string) ($item['product'] ?? $item['name'] ?? ''));
            if ((int) ($item['product_id'] ?? 0) > 0 && $name !== '' && !$this->isPlaceholderProduct($name)) {
                return true;
            }
        }
        return false;
    }

    protected function normalizeQuoteLine(array $item, int $sort, array $context = array()): array
    {
        if (!$this->taxInputProvided($item)) {
            $productId = (int) ($item['product_id'] ?? 0);
            $rate = $context ? $this->productTaxRate($context, $productId) : null;
            if ($context && $rate === null) {
                $name = trim((string) ($item['product_name'] ?? $item['product'] ?? $item['name'] ?? 'this product'));
                throw new \InvalidArgumentException('Enter a tax rate for ' . $name . '. A missing tax rate is not saved as zero.');
            }
            if ($rate !== null) {
                $item['tax_rate'] = $rate;
            }
        }
        $line = (new SalesQuotationCalculationService())->line($item);
        $line['sort_order'] = $sort;
        return $line;
    }

    /**
     * @param array<string,mixed> $item
     */
    protected function taxInputProvided(array $item): bool
    {
        foreach (array('tax_rate', 'tax_pct', 'tax_amount', 'tax') as $key) {
            if (!array_key_exists($key, $item)) {
                continue;
            }
            if ($item[$key] === null || $item[$key] === '') {
                continue;
            }
            return true;
        }
        return false;
    }

    /**
     * @return float|null
     */
    protected function productTaxRate(array $context, $productId)
    {
        $productId = (int) $productId;
        if ($productId <= 0 || !$this->model->tableExists('sales_products')) {
            return null;
        }
        if (!$this->model->db()->fieldExists('tax_rate', 'sales_products')) {
            return null;
        }
        $builder = $this->model->db()->table('sales_products')->select('tax_rate')->where('id', $productId);
        $this->model->applyTenant($builder, $context);
        $row = $builder->get(1)->getRowArray();
        if (!$row || !array_key_exists('tax_rate', $row) || $row['tax_rate'] === null || $row['tax_rate'] === '') {
            return null;
        }
        return (float) $row['tax_rate'];
    }

    protected function linkedOrderRef(int $quoteId): ?string
    {
        if ($quoteId <= 0 || !$this->model->tableExists('sales_orders')) {
            return null;
        }
        $order = $this->model->db()->table('sales_orders')->select('order_no')->where('quote_id', $quoteId)->orderBy('id', 'DESC')->get()->getRowArray();
        return $order ? (string) ($order['order_no'] ?? '') : null;
    }

    protected function existingOrderDto(array $context, int $quoteId)
    {
        if ($quoteId <= 0 || !$this->model->tableExists('sales_orders')) {
            return null;
        }
        $order = $this->model->db()->table('sales_orders')->where('quote_id', $quoteId)->orderBy('id', 'DESC')->get()->getRowArray();
        if (!$order) {
            return null;
        }
        try {
            return (new SalesOrderService())->get($context, (int) $order['id']);
        } catch (\Throwable $e) {
            return array(
                'numeric_id' => (int) $order['id'],
                'id' => (string) ($order['order_no'] ?? ''),
            );
        }
    }

    protected function assertNotExpired(array $row): void
    {
        $valid = $this->dateOrNull($row['valid_until'] ?? null);
        if ($valid && $valid < date('Y-m-d')) {
            throw new \InvalidArgumentException('This quotation has expired.');
        }
    }

    protected function scheduleFollowUp(array $context, array $row, $toEmail): void
    {
        try {
            $due = date('Y-m-d H:i:s', strtotime('+3 days'));
            (new SalesActivityService())->create($context, array(
                'type' => 'follow_up',
                'subject' => 'Follow up quotation ' . (string) ($row['quote_no'] ?? ''),
                'notes' => 'Auto reminder after sending quotation to ' . $toEmail,
                'due' => $due,
                'when' => $due,
                'status' => 'Open',
                'priority' => 'Medium',
                'related' => !empty($row['deal_id']) ? (string) $row['deal_id'] : (string) ($row['quote_no'] ?? ''),
                'related_entity_type' => !empty($row['deal_id']) ? 'deal' : 'quote',
                'related_entity_id' => !empty($row['deal_id']) ? (int) $row['deal_id'] : (int) ($row['id'] ?? 0),
                'quote_id' => (int) ($row['id'] ?? 0),
            ));
        } catch (\Throwable $e) {
            try {
                if ($this->model->tableExists('sales_activities')) {
                    $this->model->db()->table('sales_activities')->insert(array(
                        'company_id' => $row['company_id'] ?? 1,
                        'brand_id' => $row['brand_id'] ?? 1,
                        'type' => 'follow_up',
                        'subject' => 'Follow up quotation ' . (string) ($row['quote_no'] ?? ''),
                        'notes' => 'Auto reminder after sending quotation to ' . $toEmail,
                        'status' => 'Open',
                        'due_at' => date('Y-m-d H:i:s', strtotime('+3 days')),
                        'related_entity_type' => 'quote',
                        'related_entity_id' => (int) ($row['id'] ?? 0),
                        'owner_user_id' => $this->model->userId($context),
                        'created_by' => $this->model->userId($context),
                        'created_at' => date('Y-m-d H:i:s'),
                    ));
                }
            } catch (\Throwable $e2) {
            }
        }
    }

    protected function logQuoteActivity(array $context, array $row, $type, $subject, $notes): void
    {
        try {
            $payload = array(
                'type' => $type,
                'subject' => $subject,
                'notes' => $notes,
                'status' => 'Completed',
            );
            if (!empty($row['deal_id'])) {
                $payload['related_entity_type'] = 'deal';
                $payload['related_entity_id'] = (int) $row['deal_id'];
            } elseif (!empty($row['account_id'])) {
                $payload['related_entity_type'] = 'account';
                $payload['related_entity_id'] = (int) $row['account_id'];
            } elseif (!empty($row['lead_id'])) {
                $payload['related_entity_type'] = 'lead';
                $payload['related_entity_id'] = (int) $row['lead_id'];
            } else {
                return;
            }
            (new SalesActivityService())->create($context, $payload);
        } catch (\Throwable $e) {
        }
    }

    protected function customerDocumentEmbed(array $row): string
    {
        $id = (int) ($row['id'] ?? 0);
        $fields = new SalesDocumentFieldService();
        $context = $this->systemContextFromQuote($row);
        $blocks = array();
        $seen = array();
        foreach (array('pdf', 'customer') as $audience) {
            try {
                $values = $fields->valuesFor($context, 'quote', $id, $audience);
            } catch (\Throwable $e) {
                $values = array();
            }
            foreach ($values as $field) {
                $key = (string) ($field['field_key'] ?? '');
                if ($key === '' || isset($seen[$key])) {
                    continue;
                }
                $text = $fields->display($field);
                if ($text === '') {
                    continue;
                }
                $seen[$key] = true;
                $blocks[] = array(
                    'label' => (string) ($field['label'] ?? ''),
                    'value' => $text,
                    'type' => (string) ($field['data_type'] ?? 'text'),
                );
            }
        }
        $items = $this->quoteItemsDetailed($id);
        foreach ($items as $idx => $item) {
            $days = (int) ($item['delivery_days'] ?? 0);
            $name = (string) ($item['product'] ?? ($item['name'] ?? 'Item'));
            if ($days > 0) {
                $name .= ' · Delivery in ' . $days . ' days';
            }
            $items[$idx]['product_name'] = $name;
            $items[$idx]['name'] = $name;
        }
        $doc = $row;
        $doc['_field_blocks'] = $blocks;
        $doc['title'] = (string) ($row['title'] ?? 'Customer');
        try {
            return (new SalesDocumentService())->previewHtml('quote', 'Quotation', (string) ($row['quote_no'] ?? 'QT'), $doc, $items, array());
        } catch (\Throwable $e) {
            return '';
        }
    }

    protected function customerEmailHtml(array $row, $publicUrl, $acceptUrl, $rejectUrl, $note, $kind = 'quotation'): string
    {
        $quoteNo = htmlspecialchars((string) $row['quote_no'], ENT_QUOTES, 'UTF-8');
        $buyer = htmlspecialchars((string) ($row['title'] ?? 'Customer'), ENT_QUOTES, 'UTF-8');
        $publicUrlHtml = htmlspecialchars((string) $publicUrl, ENT_QUOTES, 'UTF-8');
        $followUp = $kind === 'follow_up';
        $intro = $followUp
            ? 'This is a follow-up on quotation ' . $quoteNo . '. The quotation below uses your current template. Accept it, or reject it and tell us why.'
            : 'Please review this quotation. It uses your selected template, including any extra fields. Accept it, or reject it and tell us why.';
        $noteHtml = '';
        if (trim((string) $note) !== '') {
            $noteHtml = '<p style="margin:0 0 16px;font-size:14px;line-height:1.7;color:#334155;">'
                . nl2br(htmlspecialchars((string) $note, ENT_QUOTES, 'UTF-8')) . '</p>';
        }
        $document = $this->customerDocumentEmbed($row);

        return '<!DOCTYPE html><html><body style="margin:0;padding:0;background:#f4f7fb;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#f4f7fb;"><tr><td align="center" style="padding:24px 12px;">'
            . '<table role="presentation" width="640" cellpadding="0" cellspacing="0" border="0" style="width:640px;max-width:640px;background:#ffffff;border:1px solid #e5e7eb;">'
            . '<tr><td style="padding:24px;font-family:Arial,Helvetica,sans-serif;color:#0f172a;">'
            . '<p style="margin:0 0 12px;font-size:14px;">Dear <strong>' . $buyer . '</strong>,</p>'
            . '<p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">' . $intro . '</p>'
            . $noteHtml
            . $document
            . '<div style="margin-top:16px">' . $this->customerDecisionButtons($acceptUrl, $rejectUrl) . '</div>'
            . '<p style="margin:16px 0 0;font-size:12px;color:#64748b;">Full quotation: <a href="' . $publicUrlHtml . '" style="color:#1d4ed8;">' . $publicUrlHtml . '</a></p>'
            . '</td></tr></table></td></tr></table></body></html>';
    }

    protected function customerDecisionButtons($acceptUrl, $rejectUrl): string
    {
        $acceptUrl = trim((string) $acceptUrl);
        $rejectUrl = trim((string) $rejectUrl);
        if ($acceptUrl === '' || $rejectUrl === '' || strpos($acceptUrl, 'preview') !== false) {
            return '';
        }
        $acceptUrl = htmlspecialchars($acceptUrl, ENT_QUOTES, 'UTF-8');
        $rejectUrl = htmlspecialchars($rejectUrl, ENT_QUOTES, 'UTF-8');
        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin:8px 0 4px;"><tr>'
            . '<td style="padding:0 10px 0 0;"><a href="' . $acceptUrl . '" style="display:inline-block;background:#16a34a;color:#ffffff;text-decoration:none;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:800;padding:12px 18px;border-radius:8px;">Accept</a></td>'
            . '<td><a href="' . $rejectUrl . '" style="display:inline-block;background:#dc2626;color:#ffffff;text-decoration:none;font-family:Arial,Helvetica,sans-serif;font-size:14px;font-weight:800;padding:12px 18px;border-radius:8px;">Reject</a></td>'
            . '</tr></table>'
            . '<p style="margin:8px 0 0;font-size:12px;color:#64748b;">Accept records this quotation as accepted. Reject asks you to say why.</p>';
    }

    protected function ensureCustomerResponseColumn(): void
    {
        try {
            if ($this->hasColumn('customer_response')) {
                return;
            }
            $this->model->db()->query('ALTER TABLE sales_quotes ADD COLUMN customer_response VARCHAR(80) NULL');
        } catch (\Throwable $e) {
        }
    }

    protected function hasColumn(string $name): bool
    {
        try {
            return $this->model->db()->fieldExists($name, 'sales_quotes');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected function displayTotal(array $row): float
    {
        return (new SalesQuotationCalculationService())->reconcileCommercial($row)['stored_total'];
    }

    protected function uiStatus($status): string
    {
        $status = (string) $status;
        if ($status === 'Under Negotiation') {
            return 'Negotiation';
        }
        if ($status === 'Pending Approval') {
            return 'Internal Approval';
        }
        return $status !== '' ? $status : 'Draft';
    }

    protected function normalizeEmail($value): string
    {
        return SalesEmailNormalizer::normalize($value);
    }

    protected function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    protected function dateOrNull($value): ?string
    {
        $value = trim((string) $value);
        return ($value === '' || $value === '—') ? null : $value;
    }
}
