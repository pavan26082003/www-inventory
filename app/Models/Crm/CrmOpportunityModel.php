<?php

namespace App\Models\Crm;

class CrmOpportunityModel extends CrmBaseModel
{
    protected $table = 'crm_opportunities';

    public static function stages(): array
    {
        return array(
            'Qualification',
            'Discovery',
            'Demo',
            'Evaluation',
            'Proposal Requested',
            'Negotiation',
            'Decision',
            'Sales Ready',
            'Handed to Sales',
            'Won',
            'Lost',
        );
    }

    public function listOpportunities(array $context, array $filters = array()): array
    {
        if (!$this->tableExists($this->table)) {
            return array();
        }
        $builder = $this->db->table($this->table);
        $this->applyTenant($builder, $context);
        try {
            (new \App\Services\Sales\SalesAccessService())->applyOwnership($builder, $context);
        } catch (\Throwable $e) {
        }
        if (!empty($filters['stage'])) {
            $builder->where('stage', $filters['stage']);
        }
        if (!empty($filters['status'])) {
            $builder->where('status', $filters['status']);
        }
        if (!empty($filters['owner_user_id'])) {
            $builder->where('owner_user_id', (int) $filters['owner_user_id']);
        }
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('name', $q)
                ->orLike('opp_no', $q)
                ->orLike('account_name', $q)
                ->orLike('contact_name', $q)
                ->groupEnd();
        }
        $builder->orderBy('id', 'DESC')->limit(300);
        return $builder->get()->getResultArray();
    }

    public function toDto(array $row): array
    {
        $value = (float) ($row['expected_value'] ?? 0);
        $prob = (int) ($row['probability'] ?? 0);
        return array(
            'id' => (string) ($row['opp_no'] ?? $row['id']),
            'numeric_id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'company' => (string) ($row['account_name'] ?? ''),
            'account_id' => (int) ($row['account_id'] ?? 0),
            'contact' => (string) ($row['contact_name'] ?? ''),
            'contact_id' => (int) ($row['contact_id'] ?? 0),
            'crmLeadId' => !empty($row['lead_id']) ? (string) $row['lead_id'] : null,
            'product' => (string) ($row['product'] ?? ''),
            'qty' => (float) ($row['quantity'] ?? 1),
            'amount' => $value,
            'offer' => (float) ($row['won_value'] ?? $value),
            'prob' => $prob,
            'expected_revenue' => round($value * $prob / 100, 2),
            'close' => (string) ($row['expected_close'] ?? ''),
            'stage' => (string) ($row['stage'] ?? 'Qualification'),
            'status' => (string) ($row['status'] ?? 'Open'),
            'owner' => (string) ($row['owner_name'] ?? ''),
            'team' => (string) ($row['team_name'] ?? ''),
            'territory' => (string) ($row['territory'] ?? ''),
            'type' => (string) ($row['sales_type'] ?? 'B2B Sales'),
            'source' => (string) ($row['source'] ?? ''),
            'campaign' => (string) ($row['campaign'] ?? ''),
            'campaign_id' => (int) ($row['campaign_id'] ?? 0) ?: null,
            'competitor' => (string) ($row['competitors'] ?? ''),
            'next' => (string) ($row['next_step'] ?? ''),
            'notes' => (string) ($row['notes'] ?? ''),
            'lost_reason' => (string) ($row['lost_reason'] ?? ''),
            'sales_handoff_id' => (int) ($row['sales_handoff_id'] ?? 0),
            'origin_module' => 'crm',
            'created' => (string) ($row['created_at'] ?? ''),
        );
    }
}
