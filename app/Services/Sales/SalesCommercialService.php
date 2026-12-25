<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;
use Config\ERP_Database;

/**
 * Reads and updates the commercial objects added for Sales/CRM.
 * Does not replace deal, quote, order, or opportunity services.
 * PHP 7.4 compatible.
 */
class SalesCommercialService
{
    /** @var SalesBaseModel */
    protected $model;
    /** @var SalesAccessService */
    protected $access;
    /** @var SalesOperationsService */
    protected $ops;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        $this->access = new SalesAccessService();
        $this->ops = new SalesOperationsService();
    }

    public function dossier(array $context, string $kind, string $ref): array
    {
        $kind = strtolower(trim($kind));
        $ref = trim($ref);
        if ($ref === '') {
            throw new \InvalidArgumentException('A record reference is required.');
        }
        if ($kind === 'opportunity') {
            $this->access->assertCan($context, 'opportunities.view');
            return $this->opportunity($context, $ref);
        }
        if ($kind === 'deal') {
            $this->access->assertCan($context, 'opportunities.view');
            return $this->deal($context, $ref);
        }
        if ($kind === 'quote') {
            $this->access->assertCan($context, 'quotations.view');
            return $this->quote($context, $ref);
        }
        if ($kind === 'account') {
            $this->access->assertCan($context, 'customers.view');
            return $this->account($context, $ref);
        }
        if ($kind === 'po') {
            $this->access->assertCan($context, 'orders.view');
            return $this->purchaseOrder($context, $ref);
        }
        if ($kind === 'contract') {
            $this->access->assertCan($context, 'customers.view');
            return $this->contract($context, $ref);
        }
        throw new \InvalidArgumentException('Unknown commercial record.');
    }

    public function orderContext(array $context, string $ref): array
    {
        $this->access->assertCan($context, 'orders.view');
        $order = $this->find('sales_orders', $ref, 'order_no');
        if (!$order) {
            throw new \InvalidArgumentException('Sales order was not found.');
        }
        $this->assertScope($context, $order);
        $id = (int) $order['id'];
        $finance = !empty($context['integrations']['finance']);
        $inventory = !empty($context['integrations']['inventory']);
        $account = (int) ($order['account_id'] ?? 0) > 0
            ? $this->model->db()->table('sales_accounts')->select('name')->where('id', (int) $order['account_id'])->get()->getRowArray()
            : null;
        $quote = (int) ($order['quote_id'] ?? 0) > 0
            ? $this->model->db()->table('sales_quotes')->select('quote_no')->where('id', (int) $order['quote_id'])->get()->getRowArray()
            : null;
        $deal = (int) ($order['deal_id'] ?? 0) > 0
            ? $this->model->db()->table('sales_deals')->select('deal_no')->where('id', (int) $order['deal_id'])->get()->getRowArray()
            : null;
        return array(
            'order_no' => (string) ($order['order_no'] ?? ''),
            'customer' => (string) ($account['name'] ?? ''),
            'quote_no' => (string) ($quote['quote_no'] ?? ''),
            'deal_no' => (string) ($deal['deal_no'] ?? ''),
            'customer_po' => (string) ($order['customer_po_no'] ?? ''),
            'status' => (string) ($order['status'] ?? ''),
            'payment_status' => (string) ($order['payment_status'] ?? ''),
            'fulfilment_status' => (string) (($order['fulfilment_status'] ?? '') !== '' ? $order['fulfilment_status'] : 'Pending'),
            'invoice_status' => (string) (($order['invoice_status'] ?? '') !== '' ? $order['invoice_status'] : 'Pending'),
            'total' => (float) ($order['total_amount'] ?? 0),
            'outstanding' => (float) ($order['balance_amount'] ?? 0),
            'products' => $this->orderLines($id, $inventory),
            'milestones' => $this->milestoneRows('order', $id),
            'purchase_orders' => $this->poRows($id, 'order_id'),
            'purchase_order' => $this->orderPurchaseOrder($context, $order),
            'invoices' => $this->orderInvoices($context, $id),
            'inventory' => $inventory ? 'Connected' : 'Sync Pending',
            'finance' => $finance ? 'Connected' : 'Sync Pending',
            'note' => 'Delivered quantities and accounting receipts stay with Inventory and Finance. Sales shows the commercial status only.',
        );
    }

    protected function orderLines(int $orderId, bool $inventory): array
    {
        if ($orderId <= 0 || !$this->model->tableExists('sales_order_items')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_order_items')->where('order_id', $orderId)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                (string) ($row['product_name'] ?? ''),
                (string) ($row['sku'] ?? ''),
                (string) ($row['quantity'] ?? ''),
                (string) ($row['unit_price'] ?? ''),
                (string) ($row['line_total'] ?? ''),
                (string) ($row['delivered_quantity'] ?? '0'),
            );
        }
        return $out;
    }

    public function saveStakeholder(array $context, array $payload): array
    {
        $this->access->assertCan($context, 'opportunities.edit');
        $opp = $this->find('crm_opportunities', $payload['opportunity_id'] ?? '', 'opp_no');
        if (!$opp) {
            throw new \InvalidArgumentException('Opportunity was not found.');
        }
        $this->assertScope($context, $opp);
        $contactId = (int) ($payload['contact_id'] ?? 0);
        $contact = $contactId > 0
            ? $this->model->db()->table('sales_contacts')->where('id', $contactId)->get()->getRowArray()
            : null;
        if (!$contact) {
            throw new \InvalidArgumentException('Choose an existing contact.');
        }
        $role = trim((string) ($payload['role_name'] ?? 'Influencer'));
        $allowed = $this->committeeRoles($context);
        if (!in_array($role, $allowed, true)) {
            $role = 'Other';
        }
        $row = array(
            'company_id' => (int) $opp['company_id'],
            'brand_id' => (int) $opp['brand_id'],
            'opportunity_id' => (int) $opp['id'],
            'contact_id' => $contactId,
            'contact_name' => (string) ($contact['name'] ?? ''),
            'role_name' => $role,
            'influence' => in_array($payload['influence'] ?? '', array('Low', 'Medium', 'High'), true) ? $payload['influence'] : 'Medium',
            'decision_authority' => substr((string) ($payload['decision_authority'] ?? ''), 0, 40),
            'is_primary' => !empty($payload['is_primary']) ? 1 : 0,
            'notes' => (string) ($payload['notes'] ?? ''),
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        );
        if (!empty($row['is_primary'])) {
            $this->model->db()->table('crm_opportunity_contacts')->where('opportunity_id', (int) $opp['id'])->update(array('is_primary' => 0));
        }
        $existing = $this->model->db()->table('crm_opportunity_contacts')
            ->where('opportunity_id', (int) $opp['id'])->where('contact_id', $contactId)->get()->getRowArray();
        if ($existing) {
            unset($row['created_at'], $row['created_by']);
            $this->model->db()->table('crm_opportunity_contacts')->where('id', $existing['id'])->update($row);
        } else {
            $this->model->db()->table('crm_opportunity_contacts')->insert($row);
        }
        return $this->opportunity($context, (string) $opp['id']);
    }

    public function removeStakeholder(array $context, int $id): array
    {
        $this->access->assertCan($context, 'opportunities.edit');
        $row = $this->model->db()->table('crm_opportunity_contacts')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Stakeholder was not found.');
        }
        $opp = $this->find('crm_opportunities', (string) $row['opportunity_id'], 'opp_no');
        $this->assertScope($context, $opp ?: array());
        $this->model->db()->table('crm_opportunity_contacts')->where('id', $id)->delete();
        return array('removed' => $id, 'opportunity_id' => (int) $row['opportunity_id']);
    }

    public function actOnPurchaseOrder(array $context, int $id, string $action, array $payload = array()): array
    {
        $this->access->assertCan($context, 'orders.edit');
        $po = $this->model->db()->table('sales_customer_pos')->where('id', $id)->get()->getRowArray();
        if (!$po) {
            throw new \InvalidArgumentException('Customer PO was not found.');
        }
        $this->assertScope($context, $po);
        if ($action === 'verify') {
            $this->model->db()->table('sales_customer_pos')->where('id', $id)->update(array(
                'verification_status' => 'Verified',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        } elseif ($action === 'reject') {
            $this->model->db()->table('sales_customer_pos')->where('id', $id)->update(array(
                'verification_status' => 'Correction requested',
                'notes' => trim((string) ($po['notes'] ?? '') . "\n" . (string) ($payload['note'] ?? 'Correction requested.')),
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        } elseif ($action === 'order') {
            $this->createOrderFromPo($context, $po);
        } else {
            throw new \InvalidArgumentException('That purchase-order action is not available.');
        }
        return $this->purchaseOrder($context, (string) $id);
    }

    public function actOnContract(array $context, int $id, string $action, array $payload = array()): array
    {
        $this->access->assertCan($context, 'customers.view');
        if (!$this->access->can($context, 'opportunities.edit') && !$this->access->can($context, 'orders.edit')) {
            $this->access->assertCan($context, 'settings.manage');
        }
        $contract = $this->model->db()->table('sales_contracts')->where('id', $id)->get()->getRowArray();
        if (!$contract) {
            throw new \InvalidArgumentException('Contract was not found.');
        }
        $this->assertScope($context, $contract);
        if ($action === 'amend') {
            $this->amend($context, $contract, (string) ($payload['summary'] ?? 'Amendment recorded'));
        } elseif ($action === 'renew') {
            $this->startRenewal($context, $contract);
        } else {
            throw new \InvalidArgumentException('That contract action is not available.');
        }
        return $this->contract($context, (string) $id);
    }

    public function forecast(array $context, string $period = 'month'): array
    {
        $this->access->assertCan($context, 'forecasts.view');
        $company = max(1, $this->model->companyId($context));
        $bounds = $this->periodBounds($period);
        $commitAt = (float) $this->setting($company, 'forecast.commit_probability', '70');
        $bestAt = (float) $this->setting($company, 'forecast.best_probability', '40');
        $deals = $this->scopedDeals($context);
        $pipeline = 0.0;
        $weighted = 0.0;
        $best = 0.0;
        $commit = 0.0;
        $won = 0.0;
        $byOwner = array();
        $byTeam = array();
        $byTerritory = array();
        foreach ($deals as $deal) {
            $close = (string) ($deal['expected_close_date'] ?? '');
            $wonAt = (string) ($deal['won_at'] ?? '');
            $amount = (float) ($deal['amount'] ?? 0);
            $prob = (float) ($deal['probability'] ?? 0);
            $status = (string) ($deal['status'] ?? '');
            $isWon = in_array($status, array('Won', 'Closed Won'), true);
            $inPeriod = $close === '' || ($close >= $bounds[0] && $close <= $bounds[1]);
            if ($isWon) {
                $stamp = $wonAt !== '' ? substr($wonAt, 0, 10) : $close;
                if ($stamp === '' || ($stamp >= $bounds[0] && $stamp <= $bounds[1])) {
                    $won += $amount;
                }
                continue;
            }
            if (in_array($status, array('Lost', 'Cancelled', 'Abandoned', 'Closed Lost'), true) || !$inPeriod) {
                continue;
            }
            $weight = round($amount * $prob / 100, 2);
            $pipeline += $amount;
            $weighted += $weight;
            if ($prob >= $bestAt) {
                $best += $amount;
            }
            if ($prob >= $commitAt) {
                $commit += $amount;
            }
            $this->addBucket($byOwner, (string) ($deal['owner_user_id'] ?: 'Unassigned'), $amount, $weight);
            $this->addBucket($byTeam, (string) ($deal['team_id'] ?: 'No team'), $amount, $weight);
            $this->addBucket($byTerritory, (string) ($deal['territory'] ?: 'Unassigned territory'), $amount, $weight);
        }
        $names = $this->names(array_keys($byOwner));
        $ownerRows = array();
        foreach ($byOwner as $key => $bucket) {
            $ownerRows[] = array(
                'name' => $names[(int) $key] ?? ($key === 'Unassigned' ? 'Unassigned' : ('User ' . $key)),
                'pipeline' => $bucket['pipeline'],
                'weighted' => $bucket['weighted'],
            );
        }
        return array(
            'period' => $period,
            'from' => $bounds[0],
            'to' => $bounds[1],
            'commit_probability' => $commitAt,
            'best_probability' => $bestAt,
            'pipeline' => $pipeline,
            'weighted' => $weighted,
            'best_case' => $best,
            'commit' => $commit,
            'closed_won' => $won,
            'forecast' => $won + $weighted,
            'by_salesperson' => $ownerRows,
            'by_team' => $this->namedBuckets($byTeam, 'team'),
            'by_territory' => $this->plainBuckets($byTerritory),
            'by_product' => $this->productForecast($context, $bounds),
        );
    }

    public function targets(array $context): array
    {
        $this->access->assertCan($context, 'targets.view');
        if (!$this->model->tableExists('sales_targets')) {
            return array('items' => array());
        }
        $builder = $this->model->db()->table('sales_targets');
        $this->model->applyTenant($builder, $context);
        $rows = $builder->where('period_end >=', date('Y-m-01'))->orderBy('target_level', 'ASC')->limit(80)->get()->getResultArray();
        $deals = $this->scopedDeals($context);
        $items = array();
        foreach ($rows as $row) {
            $pipeline = 0.0;
            $forecast = 0.0;
            $stored = (float) ($row['achieved_value'] ?? 0);
            $achieved = $stored;
            $owner = (int) ($row['owner_user_id'] ?? 0);
            $metric = strtolower((string) ($row['metric'] ?? 'revenue'));
            $money = !in_array($metric, array('call', 'calls', 'visit', 'visits', 'meeting', 'meetings'), true);
            foreach ($deals as $deal) {
                if ($owner > 0 && (int) ($deal['owner_user_id'] ?? 0) !== $owner) {
                    continue;
                }
                if ($owner === 0 && ($row['target_level'] ?? '') === 'team' && (int) ($row['team_id'] ?? 0) > 0 && (int) ($deal['team_id'] ?? 0) !== (int) $row['team_id']) {
                    continue;
                }
                $amount = (float) ($deal['amount'] ?? 0);
                $status = (string) ($deal['status'] ?? '');
                if (in_array($status, array('Won', 'Closed Won'), true)) {
                    if ($money && $stored <= 0) {
                        $achieved += $amount;
                    }
                } elseif ($money && !in_array($status, array('Lost', 'Cancelled', 'Abandoned', 'Closed Lost'), true)) {
                    $pipeline += $amount;
                    $forecast += $amount * ((float) ($deal['probability'] ?? 0)) / 100;
                }
            }
            $target = (float) ($row['target_value'] ?? 0);
            $items[] = array(
                'level' => (string) ($row['target_level'] ?? 'user'),
                'period' => (string) ($row['period_type'] ?? ''),
                'owner_user_id' => $owner,
                'owner' => $owner > 0 ? ($this->names(array($owner))[$owner] ?? ('User ' . $owner)) : 'Company / team',
                'target' => $target,
                'achieved' => $achieved,
                'pipeline' => $pipeline,
                'forecast' => round($forecast, 2),
                'gap' => $target > 0 ? max(0, $target - $achieved) : null,
                'achievement_pct' => $target > 0 ? round($achieved / $target * 100, 1) : null,
                'status' => $target > 0 ? 'Active' : 'Not Set',
            );
        }
        return array('items' => $items);
    }

    public function reports(array $context): array
    {
        $this->access->assertCan($context, 'reports.view');
        $company = max(1, $this->model->companyId($context));
        return array(
            'lead_funnel' => $this->grouped('sales_leads', $company, 'status'),
            'handoffs' => $this->grouped('crm_sales_handoffs', $company, 'status'),
            'quotes' => $this->grouped('sales_quotes', $company, 'status'),
            'approvals' => $this->grouped('sales_quotes', $company, 'approval_status'),
            'deals' => $this->grouped('sales_deals', $company, 'status'),
            'contracts' => $this->grouped('sales_contracts', $company, 'status'),
            'competitors' => $this->competitorReport($company),
            'outstanding' => $this->outstandingReport($company),
        );
    }

    public function sweep(array $context): array
    {
        $company = max(1, $this->model->companyId($context));
        $created = array();
        $created = array_merge($created, $this->sweepQuotes($context, $company));
        $created = array_merge($created, $this->sweepInactiveOpps($context, $company));
        $created = array_merge($created, $this->sweepHandoffs($context, $company));
        $created = array_merge($created, $this->sweepContracts($context, $company));
        $created = array_merge($created, $this->sweepOverdueTasks($context, $company));
        return array('created' => count($created), 'keys' => $created);
    }

    public function addons(array $context, int $productId): array
    {
        if (!$this->access->can($context, 'products.view') && !$this->access->can($context, 'quotations.view')) {
            $this->access->assertCan($context, 'products.view');
        }
        if ($productId <= 0 || !$this->model->db()->fieldExists('parent_product_id', 'sales_products')) {
            return array('items' => array());
        }
        $rows = $this->model->db()->table('sales_products')
            ->where('parent_product_id', $productId)
            ->where('is_active', 1)
            ->get()->getResultArray();
        $items = array();
        foreach ($rows as $row) {
            $items[] = array(
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'sku' => (string) ($row['sku'] ?? ''),
                'role' => (string) ($row['product_role'] ?? ''),
                'list_price' => (float) ($row['list_price'] ?? 0),
            );
        }
        return array('items' => $items);
    }

    protected function opportunity(array $context, string $ref): array
    {
        $opp = $this->find('crm_opportunities', $ref, 'opp_no');
        if (!$opp) {
            throw new \InvalidArgumentException('Opportunity was not found.');
        }
        $this->assertScope($context, $opp);
        $id = (int) $opp['id'];
        $handoff = $this->model->tableExists('crm_sales_handoffs')
            ? $this->model->db()->table('crm_sales_handoffs')->where('opportunity_id', $id)->get()->getRowArray()
            : null;
        $deal = null;
        if ($handoff && !empty($handoff['sales_record_id'])) {
            $deal = $this->model->db()->table('sales_deals')->where('id', (int) $handoff['sales_record_id'])->get()->getRowArray();
        }
        $accepted = $handoff && in_array((string) ($handoff['status'] ?? ''), array('Accepted', 'Completed'), true);
        return array(
            'kind' => 'opportunity',
            'id' => $id,
            'ref' => (string) $opp['opp_no'],
            'can_edit' => $this->access->can($context, 'opportunities.edit'),
            'can_margin' => $this->canMargin($context),
            'roles' => $this->committeeRoles($context),
            'contacts' => $this->accountContacts((int) ($opp['account_id'] ?? 0)),
            'header' => array(
                array('label' => 'Opportunity', 'value' => (string) $opp['name']),
                array('label' => 'Account', 'value' => (string) ($opp['account_name'] ?: '—')),
                array('label' => 'Primary contact', 'value' => (string) ($opp['contact_name'] ?: '—')),
                array('label' => 'Owner', 'value' => $this->label((int) ($opp['owner_user_id'] ?? 0))),
                array('label' => 'CRM stage', 'value' => (string) $opp['stage']),
                array('label' => 'Expected value', 'value' => (float) $opp['expected_value']),
                array('label' => 'Probability', 'value' => (int) $opp['probability'] . '%'),
                array('label' => 'Expected close', 'value' => (string) ($opp['expected_close'] ?: '—')),
                array('label' => 'Next action', 'value' => (string) ($opp['next_step'] ?: '—')),
            ),
            'sections' => array(
                $this->tableSection('Requirements', array('Product', 'Quantity', 'Use case', 'Technical', 'Budget', 'Timeline'), $this->requirementRows($id)),
                $this->tableSection('Buying committee', array('Contact', 'Role', 'Influence', 'Authority', 'Primary', 'Phone', 'Email', 'Notes'), $this->committeeRows($id)),
                $this->tableSection('Competitors', array('Competitor', 'Product', 'Quoted price', 'Strength', 'Weakness', 'Notes'), $deal ? $this->competitorRows((int) $deal['id']) : array()),
                $this->tableSection('Tasks', array('Task', 'Assigned to', 'Priority', 'Due', 'Status'), $this->taskRows('opportunity', $id)),
                $this->pairsSection('Sales handoff', $this->handoffPairs($handoff, $deal, $accepted)),
                $this->pairsSection('Win / loss', $this->outcomePairs($deal, $accepted, $opp)),
            ),
        );
    }

    protected function deal(array $context, string $ref): array
    {
        $deal = $this->find('sales_deals', $ref, 'deal_no');
        if (!$deal) {
            throw new \InvalidArgumentException('Deal was not found.');
        }
        $this->assertScope($context, $deal);
        $id = (int) $deal['id'];
        $quote = $this->model->db()->table('sales_quotes')->where('deal_id', $id)->orderBy('id', 'DESC')->get()->getRowArray();
        $days = 0;
        if (!empty($deal['stage_entered_at'])) {
            $days = (int) floor((time() - strtotime((string) $deal['stage_entered_at'])) / 86400);
        }
        $sections = array(
            $this->tableSection('Requirements', array('Summary', 'Product', 'Quantity', 'Budget'), $this->requirementsForAccount((int) ($deal['account_id'] ?? 0))),
            $this->tableSection('Competitors', array('Competitor', 'Product', 'Quoted price', 'Strength', 'Weakness', 'Notes'), $this->competitorRows($id)),
            $this->tableSection('Tasks', array('Task', 'Assigned to', 'Priority', 'Due', 'Status'), $this->taskRows('deal', $id)),
            $this->tableSection('Quotation history', array('Quote', 'Version', 'Status', 'Approval', 'Total'), $this->quoteRows($id)),
            $this->tableSection('Customer PO', array('PO', 'Date', 'Amount', 'Verification'), $this->poRows($id, 'deal_id')),
            $this->tableSection('Contracts', array('Contract', 'Type', 'End', 'Status', 'Value'), $this->contractRowsFor('deal_id', $id)),
            $this->tableSection('Payment milestones', array('Milestone', '%', 'Amount', 'Due event', 'Invoice', 'Payment', 'Paid', 'Outstanding'), $this->milestoneRows('quote', (int) ($quote['id'] ?? 0))),
            $this->commercialSection($context, $quote, $deal),
            $this->pairsSection('Credit', $this->creditPairs($context, (int) ($deal['account_id'] ?? 0), (float) ($deal['amount'] ?? 0))),
        );
        return array(
            'kind' => 'deal',
            'id' => $id,
            'ref' => (string) $deal['deal_no'],
            'can_margin' => $this->canMargin($context),
            'header' => array(
                array('label' => 'Deal', 'value' => (string) $deal['name']),
                array('label' => 'Salesperson', 'value' => $this->label((int) ($deal['owner_user_id'] ?? 0))),
                array('label' => 'Stage / status', 'value' => (string) $deal['status']),
                array('label' => 'Value', 'value' => (float) $deal['amount']),
                array('label' => 'Probability', 'value' => (int) $deal['probability'] . '%'),
                array('label' => 'Expected close', 'value' => (string) ($deal['expected_close_date'] ?: '—')),
                array('label' => 'Days in stage', 'value' => $days > 0 ? (string) $days : '—'),
                array('label' => 'Next action', 'value' => (string) ($deal['next_action'] ?: '—')),
            ),
            'sections' => $sections,
        );
    }

    protected function quote(array $context, string $ref): array
    {
        $quote = $this->find('sales_quotes', $ref, 'quote_no');
        if (!$quote) {
            throw new \InvalidArgumentException('Quotation was not found.');
        }
        $this->assertScope($context, $quote);
        $id = (int) $quote['id'];
        $decision = $this->ops->approvalDecision($context, $quote);
        $approval = $this->model->tableExists('sales_approval_requests')
            ? $this->model->db()->table('sales_approval_requests')->where('entity_type', 'quote')->where('entity_id', $id)->orderBy('id', 'DESC')->get()->getRowArray()
            : null;
        $items = $this->model->tableExists('sales_quote_items')
            ? $this->model->db()->table('sales_quote_items')->where('quote_id', $id)->orderBy('sort_order', 'ASC')->get()->getResultArray()
            : array();
        $lines = array();
        $productId = 0;
        foreach ($items as $item) {
            $productId = $productId ?: (int) ($item['product_id'] ?? 0);
            $lines[] = array(
                (string) $item['product_name'],
                (string) $item['quantity'],
                (float) $item['unit_price'],
                (float) $item['discount_amount'],
                (float) $item['line_total'],
                (float) $item['tax_amount'],
            );
        }
        $versions = array();
        if ($this->model->tableExists('sales_quote_versions')) {
            $rows = $this->model->db()->table('sales_quote_versions')->where('quote_id', $id)->orderBy('version_no', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $versions[] = array(
                    'V' . (int) $row['version_no'],
                    (float) $row['total_amount'],
                    (string) $row['status'],
                    (string) ($row['reason'] ?: '—'),
                );
            }
        }
        $addons = $productId ? $this->addons($context, $productId)['items'] : array();
        $addonRows = array();
        foreach ($addons as $addon) {
            $addonRows[] = array($addon['name'], $addon['role'], $addon['list_price']);
        }
        return array(
            'kind' => 'quote',
            'id' => $id,
            'ref' => (string) $quote['quote_no'],
            'can_margin' => $this->canMargin($context),
            'header' => array(
                array('label' => 'Quote', 'value' => (string) $quote['quote_no']),
                array('label' => 'Version', 'value' => 'V' . (int) ($quote['version_count'] ?? 1)),
                array('label' => 'Status', 'value' => (string) $quote['status']),
                array('label' => 'Approval', 'value' => (string) $quote['approval_status']),
                array('label' => 'Valid until', 'value' => (string) ($quote['valid_until'] ?: '—')),
                array('label' => 'Salesperson', 'value' => $this->label((int) ($quote['owner_user_id'] ?? 0))),
            ),
            'sections' => array(
                $this->tableSection('Line items', array('Product', 'Qty', 'List price', 'Discount', 'Selling', 'Tax'), $lines),
                $this->commercialSection($context, $quote, null),
                $this->pairsSection('Terms', array(
                    array('label' => 'Payment terms', 'value' => (string) ($quote['payment_terms'] ?: '—')),
                    array('label' => 'Delivery terms', 'value' => (string) ($quote['delivery_terms'] ?: '—')),
                    array('label' => 'Warranty', 'value' => (string) ($quote['warranty_terms'] ?: '—')),
                    array('label' => 'Notes', 'value' => (string) ($quote['notes'] ?: '—')),
                )),
                $this->pairsSection('Approval', array(
                    array('label' => 'Rule triggered', 'value' => (string) ($decision['rule'] ?: 'None')),
                    array('label' => 'Required approver', 'value' => (string) ($decision['approver_role'] ?: 'Not required')),
                    array('label' => 'Approval status', 'value' => (string) $quote['approval_status']),
                    array('label' => 'Request status', 'value' => $approval ? (string) $approval['status'] : 'No approval request'),
                    array('label' => 'Comments', 'value' => $approval ? (string) ($approval['notes'] ?: '—') : '—'),
                )),
                $this->tableSection('Version history', array('Version', 'Amount', 'Status', 'Reason'), $versions),
                $this->tableSection('Payment milestones', array('Milestone', '%', 'Amount', 'Due event', 'Invoice', 'Payment', 'Paid', 'Outstanding'), $this->milestoneRows('quote', $id)),
                $this->tableSection('Optional add-ons', array('Product', 'Role', 'List price'), $addonRows),
            ),
        );
    }

    protected function account(array $context, string $ref): array
    {
        $account = $this->find('sales_accounts', $ref, 'account_no');
        if (!$account) {
            throw new \InvalidArgumentException('Customer was not found.');
        }
        $this->assertScope($context, $account);
        $id = (int) $account['id'];
        $children = array();
        if ($this->model->db()->fieldExists('parent_account_id', 'sales_accounts')) {
            $rows = $this->model->db()->table('sales_accounts')->where('parent_account_id', $id)->get()->getResultArray();
            foreach ($rows as $row) {
                $children[] = array((string) $row['account_no'], (string) $row['name'], (string) ($row['city'] ?: '—'));
            }
        }
        $parent = '—';
        if (!empty($account['parent_account_id'])) {
            $prow = $this->model->db()->table('sales_accounts')->where('id', (int) $account['parent_account_id'])->get()->getRowArray();
            $parent = $prow ? (string) $prow['name'] : '—';
        }
        $openOpps = $this->model->tableExists('crm_opportunities')
            ? (int) $this->model->db()->table('crm_opportunities')->where('account_id', $id)->where('status', 'Open')->countAllResults()
            : 0;
        $pipeline = 0.0;
        if ($this->model->tableExists('sales_deals')) {
            $sum = $this->model->db()->table('sales_deals')->selectSum('amount', 'v')->where('account_id', $id)
                ->whereNotIn('status', array('Lost', 'Cancelled', 'Abandoned', 'Closed Lost'))->get()->getRowArray();
            $pipeline = (float) ($sum['v'] ?? 0);
        }
        return array(
            'kind' => 'account',
            'id' => $id,
            'ref' => (string) ($account['account_no'] ?? $id),
            'can_margin' => $this->canMargin($context),
            'header' => array(
                array('label' => 'Open opportunities', 'value' => $openOpps),
                array('label' => 'Pipeline value', 'value' => $pipeline),
                array('label' => 'Outstanding', 'value' => (float) ($account['outstanding_amount'] ?? 0)),
                array('label' => 'Parent account', 'value' => $parent),
                array('label' => 'Next follow-up', 'value' => (string) ($account['next_action'] ?? 'See tasks')),
            ),
            'sections' => array(
                $this->tableSection('Child accounts', array('Account', 'Name', 'Location'), $children),
                $this->tableSection('Buying contacts', array('Contact', 'Designation', 'Phone', 'Email'), $this->contactRows($id)),
                $this->pairsSection('Credit', $this->creditPairs($context, $id, 0)),
                $this->tableSection('Customer POs', array('PO', 'Date', 'Amount', 'Verification'), $this->poRows($id, 'account_id')),
                $this->tableSection('Contracts and renewals', array('Contract', 'Type', 'End', 'Status', 'Value'), $this->contractRowsFor('account_id', $id)),
                $this->tableSection('Tasks', array('Task', 'Assigned to', 'Priority', 'Due', 'Status'), $this->taskRows('account', $id)),
            ),
        );
    }

    protected function purchaseOrder(array $context, string $ref): array
    {
        $po = $this->find('sales_customer_pos', $ref, 'po_number');
        if (!$po) {
            throw new \InvalidArgumentException('Customer PO was not found.');
        }
        $this->assertScope($context, $po);
        $order = null;
        if (!empty($po['order_id'])) {
            $order = $this->model->db()->table('sales_orders')->where('id', (int) $po['order_id'])->get()->getRowArray();
        }
        $account = !empty($po['account_id'])
            ? $this->model->db()->table('sales_accounts')->where('id', (int) $po['account_id'])->get()->getRowArray()
            : null;
        $quote = !empty($po['quote_id'])
            ? $this->model->db()->table('sales_quotes')->where('id', (int) $po['quote_id'])->get()->getRowArray()
            : null;
        return array(
            'kind' => 'po',
            'id' => (int) $po['id'],
            'ref' => (string) $po['po_number'],
            'can_order' => $this->access->can($context, 'orders.create') && empty($po['order_id']),
            'header' => array(
                array('label' => 'PO number', 'value' => (string) $po['po_number']),
                array('label' => 'PO date', 'value' => (string) ($po['po_date'] ?: '—')),
                array('label' => 'Customer', 'value' => $account ? (string) $account['name'] : '—'),
                array('label' => 'Quote', 'value' => $quote ? (string) $quote['quote_no'] : '—'),
                array('label' => 'Amount', 'value' => (float) $po['amount']),
                array('label' => 'Verification', 'value' => (string) $po['verification_status']),
                array('label' => 'Payment terms', 'value' => (string) ($po['payment_terms'] ?: '—')),
                array('label' => 'Delivery terms', 'value' => (string) ($po['delivery_terms'] ?: '—')),
                array('label' => 'Billing address', 'value' => (string) ($po['billing_address'] ?: '—')),
                array('label' => 'Shipping address', 'value' => (string) ($po['shipping_address'] ?: '—')),
                array('label' => 'Attachment', 'value' => (string) ($po['attachment_note'] ?: 'No file stored. Attach through documents when DMS is connected.')),
                array('label' => 'Notes', 'value' => (string) ($po['notes'] ?: '—')),
                array('label' => 'Sales order', 'value' => $order ? (string) $order['order_no'] : 'Not created'),
            ),
            'document' => $this->buildPoDocument($context, $po),
            'sections' => array(
                $this->pairsSection('Credit', $this->creditPairs($context, (int) ($po['account_id'] ?? 0), (float) $po['amount'])),
            ),
        );
    }

    public function purchaseOrderDocument(array $context, string $ref): array
    {
        $this->access->assertCan($context, 'orders.view');
        $po = $this->find('sales_customer_pos', $ref, 'po_number');
        if (!$po) {
            throw new \InvalidArgumentException('Customer PO was not found.');
        }
        $this->assertScope($context, $po);
        return $this->buildPoDocument($context, $po);
    }

    protected function orderPurchaseOrder(array $context, array $order): ?array
    {
        if (!$this->model->tableExists('sales_customer_pos')) {
            return null;
        }
        $po = null;
        if (!empty($order['id'])) {
            $po = $this->model->db()->table('sales_customer_pos')->where('order_id', (int) $order['id'])->orderBy('id', 'DESC')->get()->getRowArray();
        }
        if (!$po && !empty($order['customer_po_no'])) {
            $po = $this->model->db()->table('sales_customer_pos')->where('po_number', (string) $order['customer_po_no'])->get()->getRowArray();
        }
        if (!$po) {
            return null;
        }
        return $this->buildPoDocument($context, $po);
    }

    protected function orderInvoices(array $context, int $orderId): array
    {
        try {
            return (new SalesCollectionService())->documentsForOrder($context, $orderId);
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function buildPoDocument(array $context, array $po): array
    {
        $account = !empty($po['account_id']) && $this->model->tableExists('sales_accounts')
            ? $this->model->db()->table('sales_accounts')->where('id', (int) $po['account_id'])->get()->getRowArray()
            : null;
        $quoteNo = '';
        if (!empty($po['quote_id']) && $this->model->tableExists('sales_quotes')) {
            $quote = $this->model->db()->table('sales_quotes')->select('quote_no')->where('id', (int) $po['quote_id'])->get()->getRowArray();
            $quoteNo = (string) ($quote['quote_no'] ?? '');
        }
        $dealNo = '';
        if (!empty($po['deal_id']) && $this->model->tableExists('sales_deals')) {
            $deal = $this->model->db()->table('sales_deals')->select('deal_no')->where('id', (int) $po['deal_id'])->get()->getRowArray();
            $dealNo = (string) ($deal['deal_no'] ?? '');
        }
        $orderNo = '';
        if (!empty($po['order_id']) && $this->model->tableExists('sales_orders')) {
            $order = $this->model->db()->table('sales_orders')->select('order_no')->where('id', (int) $po['order_id'])->get()->getRowArray();
            $orderNo = (string) ($order['order_no'] ?? '');
        }
        $address = '';
        if ($account) {
            $address = trim((string) ($account['billing_address'] ?? ''));
            if ($address === '') {
                $address = trim(implode(', ', array_filter(array(
                    (string) ($account['address'] ?? ''),
                    (string) ($account['city'] ?? ''),
                    (string) ($account['state'] ?? ''),
                    (string) ($account['pincode'] ?? ''),
                ))));
            }
        }
        return array(
            'id' => (int) $po['id'],
            'po_number' => (string) ($po['po_number'] ?? ''),
            'po_date' => (string) ($po['po_date'] ?? ''),
            'amount' => (float) ($po['amount'] ?? 0),
            'buyer' => array(
                'name' => $account ? (string) ($account['name'] ?? '') : '',
                'ref' => $account ? (string) ($account['account_no'] ?? '') : '',
                'gstin' => $account ? (string) ($account['gstin'] ?? '') : '',
                'address' => $address !== '' ? $address : (string) ($po['billing_address'] ?? ''),
                'phone' => $account ? (string) ($account['phone'] ?? '') : '',
                'email' => $account ? (string) ($account['email'] ?? '') : '',
            ),
            'supplier' => $this->supplierParty((int) ($po['brand_id'] ?? $this->model->brandId($context))),
            'quote' => $quoteNo,
            'deal' => $dealNo,
            'order' => $orderNo,
            'lines' => $this->poLines($po),
            'payment_terms' => (string) ($po['payment_terms'] ?? ''),
            'delivery_terms' => (string) ($po['delivery_terms'] ?? ''),
            'shipping_address' => (string) ($po['shipping_address'] ?? ''),
            'notes' => (string) ($po['notes'] ?? ''),
            'received_via' => (string) ($po['received_via'] ?? 'Manual'),
            'integration_status' => (string) ($po['integration_status'] ?? ''),
            'verification_status' => (string) ($po['verification_status'] ?? 'Received'),
        );
    }

    protected function poLines(array $po): array
    {
        $rows = array();
        if (!empty($po['order_id']) && $this->model->tableExists('sales_order_items')) {
            $rows = $this->model->db()->table('sales_order_items')->where('order_id', (int) $po['order_id'])->orderBy('id', 'ASC')->get()->getResultArray();
        }
        if (!$rows && !empty($po['quote_id']) && $this->model->tableExists('sales_quote_items')) {
            $rows = $this->model->db()->table('sales_quote_items')->where('quote_id', (int) $po['quote_id'])->orderBy('sort_order', 'ASC')->get()->getResultArray();
        }
        $lines = array();
        $seen = array();
        foreach ($rows as $row) {
            $sig = strtolower(trim((string) ($row['product_name'] ?? ''))) . '|' . (string) ($row['quantity'] ?? '') . '|' . (string) ($row['unit_price'] ?? '') . '|' . (string) ($row['line_total'] ?? '');
            if (isset($seen[$sig])) {
                continue;
            }
            $seen[$sig] = true;
            $lines[] = array(
                'product' => (string) ($row['product_name'] ?? 'Item'),
                'sku' => (string) ($row['sku'] ?? ''),
                'qty' => (float) ($row['quantity'] ?? 1),
                'uom' => (string) ($row['uom'] ?? ''),
                'rate' => (float) ($row['unit_price'] ?? 0),
                'amount' => (float) ($row['line_total'] ?? 0),
            );
        }
        if (!$lines) {
            $quote = '';
            if (!empty($po['quote_id']) && $this->model->tableExists('sales_quotes')) {
                $row = $this->model->db()->table('sales_quotes')->select('quote_no')->where('id', (int) $po['quote_id'])->get()->getRowArray();
                $quote = (string) ($row['quote_no'] ?? '');
            }
            $lines[] = array(
                'product' => $quote !== '' ? ('As per quotation ' . $quote) : 'As per this purchase order',
                'sku' => '',
                'qty' => 1,
                'uom' => '',
                'rate' => (float) ($po['amount'] ?? 0),
                'amount' => (float) ($po['amount'] ?? 0),
            );
        }
        return $lines;
    }

    protected function supplierParty(int $brandId): array
    {
        $brand = array();
        if ($brandId > 0) {
            try {
                $brand = ERP_Database::ci()->table('erp_brands')->where('id', $brandId)->get()->getRowArray() ?: array();
            } catch (\Throwable $e) {
                $brand = array();
            }
        }
        $address = trim((string) ($brand['address'] ?? ''));
        if ($address === '') {
            $address = trim(implode(', ', array_filter(array(
                (string) ($brand['address_line1'] ?? ''),
                (string) ($brand['address_line2'] ?? ''),
                (string) ($brand['city'] ?? ''),
                (string) ($brand['state'] ?? ''),
                (string) ($brand['pincode'] ?? ''),
            ))));
        }
        return array(
            'name' => (string) ($brand['legal_name'] ?? ($brand['brand_name'] ?? '')),
            'brand' => (string) ($brand['brand_name'] ?? ''),
            'address' => $address,
            'phone' => (string) ($brand['phone'] ?? ''),
            'email' => (string) ($brand['email'] ?? ''),
        );
    }

    protected function contract(array $context, string $ref): array
    {
        $contract = $this->find('sales_contracts', $ref, 'contract_no');
        if (!$contract) {
            throw new \InvalidArgumentException('Contract was not found.');
        }
        $this->assertScope($context, $contract);
        $id = (int) $contract['id'];
        $amendments = array();
        if ($this->model->tableExists('sales_contract_amendments')) {
            $rows = $this->model->db()->table('sales_contract_amendments')->where('contract_id', $id)->orderBy('id', 'ASC')->get()->getResultArray();
            foreach ($rows as $row) {
                $amendments[] = array('V' . (int) $row['version_no'], (string) $row['summary'], (string) $row['created_at']);
            }
        }
        $company = max(1, $this->model->companyId($context));
        $window = $this->setting($company, 'sla.renewal_reminder_days', '90,60,30');
        return array(
            'kind' => 'contract',
            'id' => $id,
            'ref' => (string) $contract['contract_no'],
            'header' => array(
                array('label' => 'Contract', 'value' => (string) $contract['contract_no']),
                array('label' => 'Title', 'value' => (string) $contract['title']),
                array('label' => 'Type', 'value' => (string) $contract['contract_type']),
                array('label' => 'Value', 'value' => (float) $contract['contract_value']),
                array('label' => 'Start', 'value' => (string) ($contract['start_date'] ?: '—')),
                array('label' => 'End', 'value' => (string) ($contract['end_date'] ?: '—')),
                array('label' => 'Renewal date', 'value' => (string) ($contract['renewal_date'] ?: '—')),
                array('label' => 'SLA', 'value' => (string) ($contract['sla_text'] ?: '—')),
                array('label' => 'Payment terms', 'value' => (string) ($contract['payment_terms'] ?: '—')),
                array('label' => 'Warranty', 'value' => (string) ($contract['warranty_text'] ?: '—')),
                array('label' => 'AMC', 'value' => (string) ($contract['amc_type'] ?: '—')),
                array('label' => 'Renewal type', 'value' => (string) ($contract['renewal_type'] ?: '—')),
                array('label' => 'Status', 'value' => (string) $contract['status']),
                array('label' => 'Reminder window', 'value' => $window . ' days'),
            ),
            'sections' => array(
                $this->tableSection('Amendments', array('Version', 'Summary', 'When'), $amendments),
                $this->tableSection('Payment milestones', array('Milestone', '%', 'Amount', 'Due event', 'Invoice', 'Payment', 'Paid', 'Outstanding'), $this->milestoneRows('contract', $id)),
                $this->pairsSection('Renewal', array(
                    array('label' => 'Status', 'value' => (string) $contract['status']),
                    array('label' => 'Next step', 'value' => $contract['status'] === 'Renewed' ? 'Contract renewed' : 'Start renewal creates a CRM opportunity and a follow-up task. It does not close the current contract.'),
                )),
            ),
        );
    }

    protected function createOrderFromPo(array $context, array $po): void
    {
        if (!empty($po['order_id'])) {
            return;
        }
        if ((string) $po['verification_status'] !== 'Verified') {
            throw new \InvalidArgumentException('Verify the customer PO before creating an order.');
        }
        $existing = $this->model->db()->table('sales_orders')->where('customer_po_no', $po['po_number'])->where('company_id', $po['company_id'])->get()->getRowArray();
        if ($existing) {
            $this->model->db()->table('sales_customer_pos')->where('id', $po['id'])->update(array('order_id' => (int) $existing['id']));
            return;
        }
        $credit = $this->ops->creditCheck($context, (int) ($po['account_id'] ?? 0), (float) $po['amount']);
        if ($credit['decision'] === 'Credit Approval Required') {
            throw new \InvalidArgumentException('Credit approval is required before this order can be created. Finance sync: ' . $credit['finance_sync']);
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_orders')->insert(array(
            'order_no' => $this->model->nextNumber($context, 'sales_order', 'SO'),
            'customer_po_no' => (string) $po['po_number'],
            'customer_po_date' => $po['po_date'],
            'company_id' => (int) $po['company_id'],
            'brand_id' => (int) $po['brand_id'],
            'account_id' => $po['account_id'],
            'deal_id' => $po['deal_id'],
            'quote_id' => $po['quote_id'],
            'order_date' => date('Y-m-d'),
            'currency' => 'INR',
            'total_amount' => (float) $po['amount'],
            'balance_amount' => (float) $po['amount'],
            'payment_terms' => (string) ($po['payment_terms'] ?? ''),
            'delivery_terms' => (string) ($po['delivery_terms'] ?? ''),
            'billing_address' => (string) ($po['billing_address'] ?? ''),
            'delivery_address' => (string) ($po['shipping_address'] ?? ''),
            'status' => 'Confirmed',
            'fulfilment_status' => 'Pending',
            'invoice_status' => 'Pending',
            'payment_status' => 'Unpaid',
            'notes' => 'Created from verified customer PO. Inventory and finance remain Sync Pending until those systems are connected.',
            'owner_user_id' => (int) ($po['owner_user_id'] ?? ($context['user_id'] ?? 0)),
            'created_at' => $now,
        ));
        $orderId = (int) $this->model->db()->insertID();
        $this->model->db()->table('sales_customer_pos')->where('id', $po['id'])->update(array(
            'order_id' => $orderId,
            'verification_status' => 'Converted',
            'updated_at' => $now,
        ));
        if (!empty($po['quote_id']) && $this->model->tableExists('sales_payment_milestones')) {
            $milestones = $this->model->db()->table('sales_payment_milestones')->where('entity_type', 'quote')->where('entity_id', (int) $po['quote_id'])->get()->getResultArray();
            foreach ($milestones as $milestone) {
                unset($milestone['id']);
                $milestone['entity_type'] = 'order';
                $milestone['entity_id'] = $orderId;
                $milestone['created_at'] = $now;
                $this->model->db()->table('sales_payment_milestones')->insert($milestone);
            }
        }
    }

    protected function amend(array $context, array $contract, string $summary): void
    {
        $version = (int) ($contract['version_no'] ?? 1) + 1;
        $this->model->db()->table('sales_contract_amendments')->insert(array(
            'company_id' => (int) $contract['company_id'],
            'contract_id' => (int) $contract['id'],
            'version_no' => $version,
            'summary' => $summary !== '' ? $summary : 'Amendment recorded',
            'snapshot_json' => json_encode(array(
                'status' => $contract['status'],
                'value' => $contract['contract_value'],
                'end_date' => $contract['end_date'],
            )),
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->model->db()->table('sales_contracts')->where('id', (int) $contract['id'])->update(array(
            'version_no' => $version,
            'updated_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function startRenewal(array $context, array $contract): void
    {
        $oppNo = 'RNW-' . $contract['contract_no'];
        $existing = $this->model->db()->table('crm_opportunities')->where('opp_no', $oppNo)->get()->getRowArray();
        if (!$existing && $this->model->tableExists('crm_opportunities')) {
            $account = $this->model->db()->table('sales_accounts')->where('id', (int) $contract['account_id'])->get()->getRowArray();
            $this->model->db()->table('crm_opportunities')->insert(array(
                'company_id' => (int) $contract['company_id'],
                'brand_id' => (int) $contract['brand_id'],
                'opp_no' => $oppNo,
                'name' => 'Renewal: ' . $contract['title'],
                'account_id' => $contract['account_id'],
                'account_name' => $account ? (string) $account['name'] : '',
                'expected_value' => (float) $contract['contract_value'],
                'probability' => 40,
                'expected_close' => (string) ($contract['end_date'] ?: date('Y-m-d', strtotime('+30 days'))),
                'stage' => 'Qualification',
                'owner_user_id' => (int) ($contract['owner_user_id'] ?? 0),
                'source' => 'Renewal',
                'next_step' => 'Prepare the renewal quotation before the contract end date.',
                'status' => 'Open',
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
        $this->ensureTask($context, array(
            'title' => 'Renewal follow-up for ' . $contract['contract_no'],
            'assigned_to' => (int) ($contract['owner_user_id'] ?? 0),
            'related_entity_type' => 'contract',
            'related_entity_id' => (int) $contract['id'],
            'related_label' => (string) $contract['contract_no'],
            'source_key' => 'renewal-' . $contract['id'],
            'priority' => 'High',
            'due_at' => date('Y-m-d 17:00:00', strtotime('+2 days')),
            'instructions' => 'Reminder window comes from Business Rules. Do not close the current contract until the customer accepts the renewal.',
        ));
        if (!in_array((string) $contract['status'], array('Renewed', 'Terminated'), true)) {
            $this->model->db()->table('sales_contracts')->where('id', (int) $contract['id'])->update(array(
                'status' => 'Expiring',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
    }

    protected function sweepQuotes(array $context, int $company): array
    {
        $days = (int) $this->setting($company, 'sla.quote_followup_days', '2');
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . max(1, $days) . ' days'));
        $rows = $this->model->db()->table('sales_quotes')->where('company_id', $company)->where('status', 'Sent')->where('sent_at <=', $cutoff)->limit(30)->get()->getResultArray();
        $keys = array();
        foreach ($rows as $row) {
            if ($this->ensureTask($context, array(
                'title' => 'Follow up quotation ' . $row['quote_no'],
                'assigned_to' => (int) $row['owner_user_id'],
                'related_entity_type' => 'quote',
                'related_entity_id' => (int) $row['id'],
                'related_label' => (string) $row['quote_no'],
                'source_key' => 'quote-followup-' . $row['id'],
                'priority' => 'Medium',
                'due_at' => date('Y-m-d 17:00:00'),
                'instructions' => 'Created because the quote has been sent longer than the follow-up rule.',
            ))) {
                $keys[] = 'quote-followup-' . $row['id'];
            }
        }
        return $keys;
    }

    protected function sweepInactiveOpps(array $context, int $company): array
    {
        if (!$this->model->tableExists('crm_opportunities')) {
            return array();
        }
        $days = (int) $this->setting($company, 'sla.opportunity_inactive_days', '7');
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . max(1, $days) . ' days'));
        $rows = $this->model->db()->table('crm_opportunities')->where('company_id', $company)->where('status', 'Open')->where('updated_at <', $cutoff)->limit(30)->get()->getResultArray();
        $keys = array();
        foreach ($rows as $row) {
            if ($this->ensureTask($context, array(
                'title' => 'Follow up inactive opportunity ' . $row['opp_no'],
                'assigned_to' => (int) $row['owner_user_id'],
                'related_entity_type' => 'opportunity',
                'related_entity_id' => (int) $row['id'],
                'related_label' => (string) $row['name'],
                'source_key' => 'opp-inactive-' . $row['id'],
                'priority' => 'Medium',
                'due_at' => date('Y-m-d 17:00:00'),
                'instructions' => 'Inactivity window is configured in Business Rules.',
            ))) {
                $keys[] = 'opp-inactive-' . $row['id'];
            }
        }
        return $keys;
    }

    protected function sweepHandoffs(array $context, int $company): array
    {
        if (!$this->model->tableExists('crm_sales_handoffs')) {
            return array();
        }
        $hours = (int) $this->setting($company, 'sla.handoff_pending_hours', '48');
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . max(1, $hours) . ' hours'));
        $rows = $this->model->db()->table('crm_sales_handoffs')->where('company_id', $company)->where('status', 'Pending')->where('created_at <=', $cutoff)->limit(20)->get()->getResultArray();
        $manager = $this->ops->subjectForRole('sales_manager', $company);
        $keys = array();
        foreach ($rows as $row) {
            $assignee = (int) ($row['sales_owner_user_id'] ?: $manager);
            if ($this->ensureTask($context, array(
                'title' => 'Review pending handoff ' . $row['handoff_no'],
                'assigned_to' => $assignee,
                'related_entity_type' => 'handoff',
                'related_entity_id' => (int) $row['id'],
                'related_label' => (string) $row['handoff_no'],
                'source_key' => 'handoff-pending-' . $row['id'],
                'priority' => 'High',
                'due_at' => date('Y-m-d H:i:s', strtotime('+4 hours')),
                'instructions' => 'Pending longer than the handoff review rule.',
            ))) {
                $keys[] = 'handoff-pending-' . $row['id'];
            }
        }
        return $keys;
    }

    protected function sweepContracts(array $context, int $company): array
    {
        $days = (int) explode(',', $this->setting($company, 'sla.renewal_reminder_days', '90,60,30'))[0];
        $until = date('Y-m-d', strtotime('+' . max(1, $days) . ' days'));
        $rows = $this->model->db()->table('sales_contracts')->where('company_id', $company)
            ->where('end_date <=', $until)->where('end_date >=', date('Y-m-d'))
            ->whereNotIn('status', array('Renewed', 'Terminated', 'Expired'))->limit(20)->get()->getResultArray();
        $keys = array();
        foreach ($rows as $row) {
            if ($this->ensureTask($context, array(
                'title' => 'Renewal window opened for ' . $row['contract_no'],
                'assigned_to' => (int) $row['owner_user_id'],
                'related_entity_type' => 'contract',
                'related_entity_id' => (int) $row['id'],
                'related_label' => (string) $row['contract_no'],
                'source_key' => 'contract-window-' . $row['id'],
                'priority' => 'High',
                'due_at' => date('Y-m-d 17:00:00', strtotime('+3 days')),
                'instructions' => 'Renewal reminder days are configured in Business Rules.',
            ))) {
                $keys[] = 'contract-window-' . $row['id'];
            }
        }
        return $keys;
    }

    protected function sweepOverdueTasks(array $context, int $company): array
    {
        $hours = (int) $this->setting($company, 'sla.task_normal_escalate_hours', '24');
        $cutoff = date('Y-m-d H:i:s', strtotime('-' . max(1, $hours) . ' hours'));
        $rows = $this->model->db()->table('sales_work_tasks')->where('company_id', $company)
            ->where('due_at <', $cutoff)->whereNotIn('status', array('Completed', 'Cancelled'))->limit(40)->get()->getResultArray();
        $manager = $this->ops->subjectForRole('sales_manager', $company);
        foreach ($rows as $row) {
            $this->notifyUser($context, (int) $row['assigned_to'], 'task_overdue', 'Task overdue', (string) $row['title'], (int) $row['id']);
            if ($manager > 0) {
                $this->notifyUser($context, $manager, 'task_escalated', 'Overdue task needs attention', (string) $row['title'], (int) $row['id']);
            }
        }
        return array();
    }

    protected function ensureTask(array $context, array $payload): bool
    {
        $assignee = (int) ($payload['assigned_to'] ?? 0);
        $key = (string) ($payload['source_key'] ?? '');
        if ($assignee <= 0 || $key === '') {
            return false;
        }
        $company = max(1, $this->model->companyId($context));
        $exists = $this->model->db()->table('sales_work_tasks')->where('company_id', $company)->where('source_key', $key)->get()->getRowArray();
        if ($exists) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $this->model->db()->table('sales_work_tasks')->insert(array(
            'company_id' => $company,
            'brand_id' => max(1, $this->model->brandId($context)),
            'task_no' => $this->model->nextNumber($context, 'work_task', 'TSK'),
            'title' => (string) $payload['title'],
            'instructions' => (string) ($payload['instructions'] ?? ''),
            'assigned_by' => (int) ($context['user_id'] ?? 0),
            'assigned_to' => $assignee,
            'related_entity_type' => (string) ($payload['related_entity_type'] ?? 'general'),
            'related_entity_id' => (int) ($payload['related_entity_id'] ?? 0) ?: null,
            'related_label' => (string) ($payload['related_label'] ?? ''),
            'priority' => (string) ($payload['priority'] ?? 'Medium'),
            'due_at' => $payload['due_at'] ?? null,
            'status' => 'Assigned',
            'source_key' => $key,
            'created_by' => (int) ($context['user_id'] ?? 0),
            'created_at' => $now,
        ));
        $id = (int) $this->model->db()->insertID();
        $this->model->db()->table('sales_work_task_events')->insert(array(
            'company_id' => $company,
            'brand_id' => max(1, $this->model->brandId($context)),
            'task_id' => $id,
            'event_type' => 'assigned',
            'note' => 'Created from a business rule',
            'new_value' => 'Assigned',
            'actor_user_id' => (int) ($context['user_id'] ?? 0),
            'created_at' => $now,
        ));
        $this->notifyUser($context, $assignee, 'task_assigned', 'Task assigned', (string) $payload['title'], $id);
        return true;
    }

    protected function notifyUser(array $context, int $userId, string $type, string $title, string $message, int $entityId): void
    {
        if ($userId <= 0 || !$this->model->tableExists('sales_notifications')) {
            return;
        }
        $existing = $this->model->db()->table('sales_notifications')
            ->where('user_id', $userId)->where('type', $type)->where('entity_type', 'task')->where('entity_id', $entityId)->where('is_read', 0)
            ->get()->getRowArray();
        if ($existing) {
            return;
        }
        $this->model->db()->table('sales_notifications')->insert(array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'user_id' => $userId,
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'entity_type' => 'task',
            'entity_id' => $entityId,
            'is_read' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function find(string $table, string $ref, string $numberColumn): ?array
    {
        if (!$this->model->tableExists($table)) {
            return null;
        }
        if (ctype_digit($ref)) {
            $row = $this->model->db()->table($table)->where('id', (int) $ref)->get()->getRowArray();
            if ($row) {
                return $row;
            }
        }
        return $this->model->db()->table($table)->where($numberColumn, $ref)->get()->getRowArray() ?: null;
    }

    protected function assertScope(array $context, array $row): void
    {
        if (!$row) {
            throw new \RuntimeException('Record was not found.', 404);
        }
        if ($this->access->can($context, 'sales.*')) {
            return;
        }
        $scope = (string) ($context['access_scope'] ?? 'own');
        if (in_array($scope, array('organisation', 'company', 'all', 'admin'), true)) {
            return;
        }
        $uid = (int) ($context['user_id'] ?? 0);
        if (!empty($context['preview_active']) && !empty($context['preview_subject_user_id'])) {
            $uid = (int) $context['preview_subject_user_id'];
        }
        $owner = (int) ($row['owner_user_id'] ?? 0);
        if ($scope === 'team' || $scope === 'territory') {
            $teamIds = array_map('intval', (array) ($context['team_ids'] ?? array()));
            $teamId = (int) ($row['team_id'] ?? 0);
            if ($owner === $uid || ($teamId && in_array($teamId, $teamIds, true))) {
                return;
            }
            if ($scope === 'territory') {
                $territory = (string) ($context['territory'] ?? '');
                if ($territory !== '' && $territory === (string) ($row['territory'] ?? '')) {
                    return;
                }
            }
        }
        if ($owner === $uid) {
            return;
        }
        throw new \RuntimeException('This record is outside your data scope.', 403);
    }

    protected function canMargin(array $context): bool
    {
        return $this->access->can($context, 'pricing.view_margin') || $this->access->can($context, 'sales.*');
    }

    protected function committeeRoles(array $context): array
    {
        $raw = $this->setting(max(1, $this->model->companyId($context)), 'committee.roles', 'Decision Maker,Technical Evaluator,Procurement,Finance Approver,End User,Influencer,Champion,Blocker,Other');
        $roles = array_values(array_filter(array_map('trim', explode(',', $raw))));
        return $roles ?: array('Other');
    }

    protected function setting(int $company, string $key, string $default): string
    {
        $row = $this->model->db()->table('sales_module_settings')->where('company_id', $company)->where('setting_key', $key)->get()->getRowArray();
        return $row ? (string) $row['setting_value'] : $default;
    }

    protected function commercialSection(array $context, ?array $quote, ?array $deal): array
    {
        $list = $quote ? (float) $quote['subtotal'] : (float) ($deal['amount'] ?? 0);
        $discount = $quote ? (float) $quote['discount_amount'] : 0;
        $net = $list - $discount;
        $freight = $quote ? (float) ($quote['shipping_amount'] ?? 0) : 0;
        $tax = $quote ? (float) ($quote['tax_amount'] ?? 0) : 0;
        $grand = $quote ? (float) $quote['total_amount'] : $net;
        $pairs = array(
            array('label' => 'List value', 'value' => $list),
            array('label' => 'Discount', 'value' => $discount),
            array('label' => 'Net selling value', 'value' => $net),
            array('label' => 'Freight', 'value' => $freight),
            array('label' => 'Tax', 'value' => $tax),
            array('label' => 'Grand total', 'value' => $grand),
        );
        if ($this->canMargin($context)) {
            $cost = $deal ? (float) ($deal['cost_estimate'] ?? 0) : 0;
            if ($quote && $this->model->tableExists('sales_quote_items')) {
                $sum = $this->model->db()->query(
                    'SELECT SUM(cost_price * quantity) v FROM sales_quote_items WHERE quote_id = ?',
                    array((int) $quote['id'])
                )->getRowArray();
                if ((float) ($sum['v'] ?? 0) > 0) {
                    $cost = (float) $sum['v'];
                }
            }
            $margin = $net - $cost;
            $pct = $net > 0 ? round($margin / $net * 100, 1) : (float) ($quote['margin_pct'] ?? ($deal['margin_pct'] ?? 0));
            $pairs[] = array('label' => 'Product cost', 'value' => $cost > 0 ? $cost : 'Not recorded');
            $pairs[] = array('label' => 'Expected gross margin', 'value' => $cost > 0 ? $margin : 'Not recorded');
            $pairs[] = array('label' => 'Margin %', 'value' => $pct);
            $alert = (float) $this->setting(max(1, $this->model->companyId($context)), 'margin.alert_pct', '15');
            if ($cost > 0 && $pct < $alert) {
                $pairs[] = array('label' => 'Margin alert', 'value' => 'Below the ' . $alert . '% rule');
            }
        }
        return $this->pairsSection('Commercial summary', $pairs);
    }

    protected function creditPairs(array $context, int $accountId, float $newOrder): array
    {
        if ($accountId <= 0) {
            return array(array('label' => 'Credit', 'value' => 'No customer linked'));
        }
        $account = $this->model->db()->table('sales_accounts')->where('id', $accountId)->get()->getRowArray();
        if (!$account) {
            return array(array('label' => 'Credit', 'value' => 'Customer not found'));
        }
        $limit = (float) ($account['credit_limit'] ?? 0);
        $outstanding = (float) ($account['outstanding_amount'] ?? 0);
        $pending = 0.0;
        if ($this->model->tableExists('sales_orders')) {
            $row = $this->model->db()->table('sales_orders')->selectSum('balance_amount', 'v')->where('account_id', $accountId)
                ->whereNotIn('status', array('Cancelled', 'Closed'))->get()->getRowArray();
            $pending = (float) ($row['v'] ?? 0);
        }
        $available = $limit - $outstanding - $pending;
        $decision = 'Not checked';
        if ($limit <= 0) {
            $decision = 'Not checked';
        } elseif (($outstanding + $pending + $newOrder) > $limit) {
            $decision = 'Approval required';
        } else {
            $decision = 'Within limit';
        }
        $sync = !empty($context['integrations']['finance']) ? 'Synced' : 'Sync Pending';
        return array(
            array('label' => 'Credit limit', 'value' => $limit),
            array('label' => 'Current outstanding', 'value' => $outstanding),
            array('label' => 'Available credit', 'value' => $available),
            array('label' => 'Pending exposure', 'value' => $pending),
            array('label' => 'New order value', 'value' => $newOrder),
            array('label' => 'Credit decision', 'value' => $decision),
            array('label' => 'Finance', 'value' => $sync),
        );
    }

    protected function requirementRows(int $oppId): array
    {
        if (!$this->model->tableExists('crm_requirements')) {
            return array();
        }
        $rows = $this->model->db()->table('crm_requirements')->where('opportunity_id', $oppId)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                (string) ($row['product_service'] ?: $row['summary']),
                (string) ($row['quantity'] ?: '—'),
                (string) ($row['use_case'] ?: '—'),
                (string) ($row['technical_requirements'] ?: '—'),
                (float) ($row['budget'] ?? 0),
                (string) ($row['timeline'] ?: '—'),
            );
        }
        return $out;
    }

    protected function requirementsForAccount(int $accountId): array
    {
        if ($accountId <= 0 || !$this->model->tableExists('crm_requirements')) {
            return array();
        }
        $rows = $this->model->db()->table('crm_requirements')->where('account_id', $accountId)->limit(8)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array((string) $row['summary'], (string) ($row['product_service'] ?: '—'), (string) ($row['quantity'] ?: '—'), (float) ($row['budget'] ?? 0));
        }
        return $out;
    }

    protected function committeeRows(int $oppId): array
    {
        $rows = $this->model->db()->table('crm_opportunity_contacts')->where('opportunity_id', $oppId)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $contact = !empty($row['contact_id'])
                ? $this->model->db()->table('sales_contacts')->where('id', (int) $row['contact_id'])->get()->getRowArray()
                : null;
            $out[] = array(
                (string) ($row['contact_name'] ?: ($contact['name'] ?? '—')),
                (string) $row['role_name'],
                (string) $row['influence'],
                (string) ($row['decision_authority'] ?: '—'),
                !empty($row['is_primary']) ? 'Yes' : 'No',
                (string) ($contact['phone'] ?? $contact['mobile'] ?? '—'),
                (string) ($contact['email'] ?? '—'),
                (string) ($row['notes'] ?: '—'),
            );
        }
        return $out;
    }

    protected function competitorRows(int $dealId): array
    {
        if ($dealId <= 0 || !$this->model->tableExists('sales_deal_competitors')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_deal_competitors')->where('deal_id', $dealId)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                (string) $row['competitor_name'],
                (string) ($row['product_offered'] ?: '—'),
                (float) ($row['quoted_price'] ?? 0),
                (string) ($row['strengths'] ?: '—'),
                (string) ($row['weaknesses'] ?: '—'),
                (string) ($row['notes'] ?: '—'),
            );
        }
        return $out;
    }

    protected function taskRows(string $type, int $id): array
    {
        $rows = $this->model->db()->table('sales_work_tasks')->where('related_entity_type', $type)->where('related_entity_id', $id)
            ->orderBy('id', 'DESC')->limit(12)->get()->getResultArray();
        $names = $this->names(array_column($rows, 'assigned_to'));
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                (string) $row['title'],
                $names[(int) $row['assigned_to']] ?? '—',
                (string) $row['priority'],
                (string) ($row['due_at'] ?: '—'),
                (string) $row['status'],
            );
        }
        return $out;
    }

    protected function handoffPairs(?array $handoff, ?array $deal, bool $accepted): array
    {
        if (!$handoff) {
            return array(array('label' => 'Handoff', 'value' => 'Not sent to Sales'));
        }
        return array(
            array('label' => 'Handoff', 'value' => (string) ($handoff['handoff_no'] ?? '')),
            array('label' => 'Status', 'value' => (string) ($handoff['status'] ?? '')),
            array('label' => 'Sent', 'value' => (string) ($handoff['created_at'] ?? '—')),
            array('label' => 'CRM owner', 'value' => $this->label((int) ($handoff['crm_owner_user_id'] ?? 0))),
            array('label' => 'Sales recipient', 'value' => (string) ($handoff['sales_owner_name'] ?: $this->label((int) ($handoff['sales_owner_user_id'] ?? 0)))),
            array('label' => 'Sales deal', 'value' => $deal ? (string) $deal['deal_no'] : (string) ($handoff['sales_record_ref'] ?: '—')),
            array('label' => 'Reason', 'value' => (string) ($handoff['reject_reason'] ?: '—')),
            array('label' => 'Commercial outcome', 'value' => $accepted ? 'Owned by Sales after acceptance. CRM shows the Sales result and does not set a separate win or loss.' : 'Still with CRM until Sales accepts.'),
        );
    }

    protected function outcomePairs(?array $deal, bool $accepted, array $opp): array
    {
        if (!$accepted || !$deal) {
            return array(array('label' => 'Outcome', 'value' => 'Open in CRM. No commercial win or loss yet.'));
        }
        return array(
            array('label' => 'Sales status', 'value' => (string) ($deal['status'] ?? '')),
            array('label' => 'Won amount', 'value' => (float) ($deal['won_amount'] ?? 0)),
            array('label' => 'CRM stage', 'value' => (string) ($opp['stage'] ?? '')),
        );
    }

    protected function quoteRows(int $dealId): array
    {
        $rows = $this->model->db()->table('sales_quotes')->where('deal_id', $dealId)->orderBy('id', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array((string) $row['quote_no'], 'V' . (int) $row['version_count'], (string) $row['status'], (string) $row['approval_status'], (float) $row['total_amount']);
        }
        return $out;
    }

    protected function poRows(int $id, string $column): array
    {
        if (!$this->model->tableExists('sales_customer_pos')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_customer_pos')->where($column, $id)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array((string) $row['po_number'], (string) ($row['po_date'] ?: '—'), (float) $row['amount'], (string) $row['verification_status']);
        }
        return $out;
    }

    protected function contractRowsFor(string $column, int $id): array
    {
        $rows = $this->model->db()->table('sales_contracts')->where($column, $id)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array((string) $row['contract_no'], (string) $row['contract_type'], (string) ($row['end_date'] ?: '—'), (string) $row['status'], (float) $row['contract_value']);
        }
        return $out;
    }

    protected function milestoneRows(string $type, int $id): array
    {
        if ($id <= 0) {
            return array();
        }
        $rows = $this->model->db()->table('sales_payment_milestones')->where('entity_type', $type)->where('entity_id', $id)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $outstanding = (float) $row['amount'] - (float) $row['paid_amount'];
            $out[] = array(
                (string) $row['milestone'],
                (float) $row['percentage'],
                (float) $row['amount'],
                (string) ($row['due_event'] ?: '—'),
                (string) $row['invoice_status'],
                (string) $row['payment_status'],
                (float) $row['paid_amount'],
                $outstanding,
            );
        }
        return $out;
    }

    protected function contactRows(int $accountId): array
    {
        $rows = $this->accountContacts($accountId);
        $out = array();
        foreach ($rows as $row) {
            $out[] = array($row['name'], $row['designation'], $row['phone'], $row['email']);
        }
        return $out;
    }

    protected function accountContacts(int $accountId): array
    {
        if ($accountId <= 0) {
            return array();
        }
        $rows = $this->model->db()->table('sales_contacts')->where('account_id', $accountId)->limit(20)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array(
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'designation' => (string) ($row['designation'] ?: '—'),
                'phone' => (string) ($row['phone'] ?: $row['mobile'] ?: '—'),
                'email' => (string) ($row['email'] ?: '—'),
            );
        }
        return $out;
    }

    protected function scopedDeals(array $context): array
    {
        $builder = $this->model->db()->table('sales_deals');
        $this->model->applyTenant($builder, $context);
        $this->access->applyOwnership($builder, $context);
        return $builder->limit(500)->get()->getResultArray();
    }

    protected function grouped(string $table, int $company, string $column): array
    {
        if (!$this->model->tableExists($table) || !$this->model->db()->fieldExists($column, $table)) {
            return array();
        }
        $rows = $this->model->db()->table($table)->select($column . ' label, COUNT(*) c')->where('company_id', $company)->groupBy($column)->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array('label' => (string) ($row['label'] ?: '—'), 'value' => (int) $row['c']);
        }
        return $out;
    }

    protected function competitorReport(int $company): array
    {
        if (!$this->model->tableExists('sales_deal_competitors')) {
            return array();
        }
        $rows = $this->model->db()->table('sales_deal_competitors')->select('competitor_name label, COUNT(*) c')->where('company_id', $company)->groupBy('competitor_name')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array('label' => (string) $row['label'], 'value' => (int) $row['c']);
        }
        return $out;
    }

    protected function outstandingReport(int $company): array
    {
        if (!$this->model->tableExists('sales_invoices') || !$this->model->db()->fieldExists('outstanding_amount', 'sales_invoices')) {
            $row = $this->model->db()->table('sales_accounts')->selectSum('outstanding_amount', 'v')->where('company_id', $company)->get()->getRowArray();
            return array(array('label' => 'Account outstanding', 'value' => (float) ($row['v'] ?? 0)));
        }
        $row = $this->model->db()->table('sales_invoices')->selectSum('outstanding_amount', 'v')->where('company_id', $company)->get()->getRowArray();
        return array(array('label' => 'Invoice outstanding', 'value' => (float) ($row['v'] ?? 0)));
    }

    protected function productForecast(array $context, array $bounds): array
    {
        if (!$this->model->tableExists('sales_quote_items')) {
            return array();
        }
        $company = max(1, $this->model->companyId($context));
        $rows = $this->model->db()->query(
            'SELECT qi.product_name label, SUM(qi.line_total) pipeline FROM sales_quote_items qi INNER JOIN sales_quotes q ON q.id = qi.quote_id WHERE q.company_id = ? GROUP BY qi.product_name ORDER BY pipeline DESC LIMIT 8',
            array($company)
        )->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $out[] = array('name' => (string) $row['label'], 'pipeline' => (float) $row['pipeline']);
        }
        return $out;
    }

    protected function periodBounds(string $period): array
    {
        if ($period === 'year') {
            return array(date('Y-01-01'), date('Y-12-31'));
        }
        if ($period === 'quarter') {
            $q = (int) floor((date('n') - 1) / 3);
            $startMonth = $q * 3 + 1;
            $start = date('Y') . '-' . str_pad((string) $startMonth, 2, '0', STR_PAD_LEFT) . '-01';
            return array($start, date('Y-m-t', strtotime($start . ' +2 months')));
        }
        return array(date('Y-m-01'), date('Y-m-t'));
    }

    protected function addBucket(array &$bucket, string $key, float $pipeline, float $weighted): void
    {
        if (!isset($bucket[$key])) {
            $bucket[$key] = array('pipeline' => 0, 'weighted' => 0);
        }
        $bucket[$key]['pipeline'] += $pipeline;
        $bucket[$key]['weighted'] += $weighted;
    }

    protected function namedBuckets(array $buckets, string $kind): array
    {
        $out = array();
        foreach ($buckets as $key => $bucket) {
            $name = $key;
            if ($kind === 'team' && ctype_digit((string) $key)) {
                $team = $this->model->db()->table('sales_teams')->where('id', (int) $key)->get()->getRowArray();
                $name = $team ? (string) $team['name'] : ('Team ' . $key);
            }
            $out[] = array('name' => (string) $name, 'pipeline' => $bucket['pipeline'], 'weighted' => $bucket['weighted']);
        }
        return $out;
    }

    protected function plainBuckets(array $buckets): array
    {
        $out = array();
        foreach ($buckets as $key => $bucket) {
            $out[] = array('name' => (string) $key, 'pipeline' => $bucket['pipeline'], 'weighted' => $bucket['weighted']);
        }
        return $out;
    }

    protected function tableSection(string $title, array $columns, array $rows): array
    {
        return array('title' => $title, 'columns' => $columns, 'rows' => $rows);
    }

    protected function pairsSection(string $title, array $pairs): array
    {
        return array('title' => $title, 'pairs' => $pairs);
    }

    protected function label(int $userId): string
    {
        if ($userId <= 0) {
            return '—';
        }
        $names = $this->names(array($userId));
        return $names[$userId] ?? ('User ' . $userId);
    }

    protected function names(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return array();
        }
        try {
            $rows = ERP_Database::ci()->table('erp_users')->select('id, display_name')->whereIn('id', $ids)->get()->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
        $out = array();
        foreach ($rows as $row) {
            $out[(int) $row['id']] = (string) ($row['display_name'] ?: ('User ' . $row['id']));
        }
        return $out;
    }
}
