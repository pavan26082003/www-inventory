<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

/**
 * Append-only lead score events. Never overwrites history.
 */
class CrmLeadScoringService
{
    /** @var SalesBaseModel */
    protected $dbModel;

    public function __construct()
    {
        $this->dbModel = new SalesBaseModel();
    }

    public function recalculate(array $context, int $leadId, array $lead = array(), string $reason = 'recalculate'): array
    {
        if ($leadId <= 0 || !$this->dbModel->tableExists('crm_lead_scoring_rules')) {
            return array('score' => 0, 'band' => 'cold', 'events' => array());
        }
        if (!$lead) {
            $lead = $this->dbModel->db()->table('sales_leads')->where('id', $leadId)->get()->getRowArray() ?: array();
        }
        $cfg = new CrmLeadConfigService();
        $rules = $cfg->listResource($context, 'scoring-rules');
        $items = $rules['items'] ?? array();
        $before = (int) ($lead['score'] ?? 0);
        $score = 0;
        $applied = array();
        foreach ($items as $rule) {
            if (empty($rule['is_active'])) {
                continue;
            }
            $cond = json_decode((string) ($rule['conditions_json'] ?? '{}'), true);
            if (!is_array($cond) || empty($cond)) {
                continue;
            }
            if (!$this->matches($lead, $cond)) {
                continue;
            }
            $pts = (int) ($rule['points'] ?? 0);
            $score += $pts;
            $applied[] = array('rule_id' => (int) $rule['id'], 'points' => $pts, 'name' => (string) $rule['name']);
        }
        $score = max(0, min(100, $score));
        $this->appendEvent($context, $leadId, null, 'recalculate', $score - $before, $before, $score, $reason, array('applied' => $applied));
        if ($this->dbModel->tableExists('sales_leads')) {
            $this->dbModel->db()->table('sales_leads')->where('id', $leadId)->update(array(
                'score' => $score,
                'updated_at' => date('Y-m-d H:i:s'),
            ));
        }
        $band = $this->bandFor($context, $score);
        if ($this->dbModel->db()->fieldExists('temperature', 'sales_leads')) {
            $temp = $band === 'hot' ? 'Hot' : ($band === 'cold' ? 'Cold' : 'Warm');
            $this->dbModel->db()->table('sales_leads')->where('id', $leadId)->update(array('temperature' => $temp));
        }
        return array('score' => $score, 'band' => $band, 'applied' => $applied);
    }

    public function recordEvent(array $context, int $leadId, int $points, string $eventKey, string $reason = '', $ruleId = null): array
    {
        if ($leadId <= 0 || !$this->dbModel->tableExists('crm_lead_score_events')) {
            return array();
        }
        $row = $this->dbModel->db()->table('sales_leads')->where('id', $leadId)->get()->getRowArray() ?: array();
        $before = (int) ($row['score'] ?? 0);
        $after = max(0, min(100, $before + $points));
        $this->appendEvent($context, $leadId, $ruleId, $eventKey, $points, $before, $after, $reason, array());
        $this->dbModel->db()->table('sales_leads')->where('id', $leadId)->update(array('score' => $after));
        return array('score' => $after, 'band' => $this->bandFor($context, $after));
    }

    public function history(array $context, int $leadId): array
    {
        if (!$this->dbModel->tableExists('crm_lead_score_events')) {
            return array();
        }
        $b = $this->dbModel->db()->table('crm_lead_score_events');
        $this->dbModel->applyTenant($b, $context);
        $b->where('lead_id', $leadId)->orderBy('id', 'ASC');
        return $b->get()->getResultArray();
    }

    public function bandFor(array $context, int $score): string
    {
        $bands = (new CrmLeadConfigService())->listResource($context, 'scoring-bands');
        foreach (($bands['items'] ?? array()) as $b) {
            if ($score >= (int) $b['min_score'] && $score <= (int) $b['max_score']) {
                return (string) $b['band_key'];
            }
        }
        if ($score >= 81) {
            return 'hot';
        }
        if ($score >= 61) {
            return 'qualified';
        }
        if ($score >= 31) {
            return 'warm';
        }
        return 'cold';
    }

    protected function appendEvent(array $context, int $leadId, $ruleId, string $eventKey, int $points, int $before, int $after, string $reason, array $meta): void
    {
        if (!$this->dbModel->tableExists('crm_lead_score_events')) {
            return;
        }
        $this->dbModel->db()->table('crm_lead_score_events')->insert(array(
            'company_id' => $this->dbModel->companyId($context),
            'brand_id' => $this->dbModel->brandId($context),
            'lead_id' => $leadId,
            'rule_id' => $ruleId ? (int) $ruleId : null,
            'event_key' => $eventKey,
            'points' => $points,
            'score_before' => $before,
            'score_after' => $after,
            'reason' => $reason,
            'meta_json' => json_encode($meta),
            'created_by' => $this->dbModel->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        ));
    }

    protected function matches(array $lead, array $cond): bool
    {
        if (isset($cond[0]) && is_array($cond[0])) {
            foreach ($cond as $c) {
                if (!$this->matches($lead, $c)) {
                    return false;
                }
            }
            return true;
        }
        $field = (string) ($cond['field'] ?? '');
        $op = strtolower((string) ($cond['op'] ?? 'equals'));
        $value = $cond['value'] ?? null;
        $actual = $this->readField($lead, $field);
        if ($op === 'is_true') {
            return !empty($actual);
        }
        if ($op === 'is_false') {
            return empty($actual);
        }
        if ($op === 'older_than_days') {
            if (!$actual) {
                return true;
            }
            $ts = strtotime((string) $actual);
            return $ts !== false && $ts < strtotime('-' . ((int) $value) . ' days');
        }
        if ($op === '>' || $op === 'gte' || $op === '>=') {
            return (float) $actual >= (float) $value;
        }
        if ($op === 'equals') {
            return strcasecmp((string) $actual, (string) $value) === 0;
        }
        return !empty($actual);
    }

    protected function readField(array $lead, string $field)
    {
        if (strpos($field, 'qualification.') === 0) {
            $key = substr($field, 14);
            $q = $lead['qualification'] ?? array();
            return is_array($q) ? ($q[$key] ?? null) : null;
        }
        $map = array(
            'source' => 'source',
            'industry' => 'industry',
            'budget' => 'estimated_value',
            'estimated_value' => 'estimated_value',
            'last_activity_at' => 'last_activity_at',
            'status' => 'status',
        );
        $col = $map[$field] ?? $field;
        return $lead[$col] ?? null;
    }
}
