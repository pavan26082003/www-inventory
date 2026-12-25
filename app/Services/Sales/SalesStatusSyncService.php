<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Keep Opportunities (and related surfaces) aligned with quotation / order status.
 * PHP 7.4 compatible.
 */
class SalesStatusSyncService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function syncFromQuote(array $context, array $quote): void
    {
        $dealId = (int) ($quote['deal_id'] ?? 0);
        if ($dealId <= 0 || !$this->model->tableExists('sales_deals')) {
            return;
        }
        $status = (string) ($quote['status'] ?? '');
        $stage = $this->stageForQuoteStatus($status);
        if ($stage === '') {
            return;
        }
        $deal = $this->model->db()->table('sales_deals')->where('id', $dealId)->get()->getRowArray();
        if (!$deal) {
            return;
        }
        // Do not overwrite terminal Won/Lost.
        if (in_array((string) ($deal['status'] ?? ''), array('Won', 'Lost', 'Abandoned'), true)) {
            return;
        }
        $current = (string) ($deal['next_action'] ?? '');
        if ($current === $stage) {
            return;
        }
        // Don't regress past Negotiation when quote is still Draft after already negotiating.
        $rank = array(
            'New Opportunity' => 1,
            'Need Assessment' => 2,
            'Quotation' => 3,
            'Negotiation' => 4,
            'Decision Pending' => 5,
        );
        $curRank = isset($rank[$current]) ? $rank[$current] : 0;
        $newRank = isset($rank[$stage]) ? $rank[$stage] : 0;
        if ($newRank > 0 && $curRank > $newRank && !in_array($stage, array('Decision Pending'), true)) {
            // Allow move to Decision Pending from Negotiation; block other regressions.
            if (!($current === 'Negotiation' && $stage === 'Quotation')) {
                // still allow Quotation→Negotiation upgrades only
            }
            if ($newRank < $curRank && $stage !== 'Decision Pending') {
                return;
            }
        }

        $update = array(
            'next_action' => $stage,
            'stage_entered_at' => date('Y-m-d H:i:s'),
            'updated_by' => isset($context['user_id']) ? (int) $context['user_id'] : null,
        );
        if ($status === 'Accepted' || $status === 'Converted to Order') {
            // Keep Open until SO confirmed / Won explicitly; stage reflects commercial decision.
            $update['status'] = 'In Progress';
        } elseif ($status === 'Under Negotiation' || $status === 'Internal Approval' || $status === 'Sent') {
            $update['status'] = 'In Progress';
        }
        $this->model->db()->table('sales_deals')->where('id', $dealId)->update($update);
        if ($this->model->tableExists('sales_deal_stage_history')) {
            try {
                $this->model->db()->table('sales_deal_stage_history')->insert(array(
                    'company_id' => $deal['company_id'],
                    'brand_id' => $deal['brand_id'],
                    'deal_id' => $dealId,
                    'from_status' => $current,
                    'to_status' => $stage,
                    'changed_by' => isset($context['user_id']) ? (int) $context['user_id'] : null,
                    'changed_at' => date('Y-m-d H:i:s'),
                    'notes' => 'Synced from quotation ' . (string) ($quote['quote_no'] ?? $quote['id'] ?? '') . ' → ' . $status,
                ));
            } catch (\Throwable $e) {
            }
        }
    }

    public function stageForQuoteStatus($status): string
    {
        $status = (string) $status;
        $map = array(
            'Draft' => 'Quotation',
            'Pending Approval' => 'Decision Pending',
            'Internal Approval' => 'Decision Pending',
            'Approved' => 'Quotation',
            'Sent' => 'Quotation',
            'Viewed' => 'Quotation',
            'Under Negotiation' => 'Negotiation',
            'Negotiation' => 'Negotiation',
            'Accepted' => 'Decision Pending',
            'Converted to Order' => 'Decision Pending',
            'Rejected' => 'Negotiation',
            'Expired' => 'On Hold',
            'Cancelled' => 'On Hold',
        );
        return isset($map[$status]) ? $map[$status] : '';
    }
}
