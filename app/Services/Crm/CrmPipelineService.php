<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmOpportunityModel;
use App\Models\Sales\SalesBaseModel;

/**
 * Configurable CRM opportunity pipeline. Falls back to hardcoded stages.
 */
class CrmPipelineService
{
    /** @var SalesBaseModel */
    protected $dbModel;

    public function __construct()
    {
        $this->dbModel = new SalesBaseModel();
    }

    public function stagesFor(array $context): array
    {
        try {
            $pipe = (new CrmLeadConfigService())->defaultOpportunityPipeline($context);
            $names = array();
            foreach ((array) ($pipe['stages'] ?? array()) as $s) {
                if (!empty($s['is_active']) || !isset($s['is_active'])) {
                    $names[] = (string) $s['name'];
                }
            }
            if ($names) {
                return $names;
            }
        } catch (\Throwable $e) {
        }
        return CrmOpportunityModel::stages();
    }

    public function openStagesFor(array $context): array
    {
        $all = $this->stagesFor($context);
        $out = array();
        foreach ($all as $name) {
            if (!in_array($name, array('Won', 'Lost'), true)) {
                $out[] = $name;
            }
        }
        return $out;
    }

    public function probabilityFor(array $context, string $stage): ?int
    {
        try {
            $pipe = (new CrmLeadConfigService())->defaultOpportunityPipeline($context);
            foreach ((array) ($pipe['stages'] ?? array()) as $s) {
                if (strcasecmp((string) $s['name'], $stage) === 0 || strcasecmp((string) ($s['stage_key'] ?? ''), $stage) === 0) {
                    return (int) ($s['probability'] ?? 0);
                }
            }
        } catch (\Throwable $e) {
        }
        return null;
    }

    /**
     * @return array<string,string> stage name/key → readiness key
     */
    public function readinessMap(array $context): array
    {
        $map = array();
        try {
            $pipe = (new CrmLeadConfigService())->defaultOpportunityPipeline($context);
            foreach ((array) ($pipe['stages'] ?? array()) as $s) {
                $key = CrmOpportunityLifecycle::readinessForStageRow($s);
                $name = (string) ($s['name'] ?? '');
                $sk = (string) ($s['stage_key'] ?? '');
                if ($name !== '') {
                    $map[$name] = $key;
                    $map[strtolower($name)] = $key;
                }
                if ($sk !== '') {
                    $map[$sk] = $key;
                    $map[strtolower($sk)] = $key;
                }
            }
        } catch (\Throwable $e) {
        }
        return $map;
    }

    public function readinessFor(array $context, string $stage): string
    {
        $map = $this->readinessMap($context);
        if (isset($map[$stage])) {
            return $map[$stage];
        }
        $lower = strtolower($stage);
        if (isset($map[$lower])) {
            return $map[$lower];
        }
        return CrmOpportunityLifecycle::inferReadinessFromStage($stage, '');
    }

    public function assertCanMove(array $context, array $opportunity, string $from, string $to): void
    {
        $pipe = array();
        try {
            $pipe = (new CrmLeadConfigService())->defaultOpportunityPipeline($context);
        } catch (\Throwable $e) {
        }
        $stageMap = array();
        foreach ((array) ($pipe['stages'] ?? array()) as $s) {
            $stageMap[(string) $s['name']] = $s;
            $stageMap[(string) ($s['stage_key'] ?? '')] = $s;
        }
        $fromRow = $stageMap[$from] ?? null;
        $toRow = $stageMap[$to] ?? null;
        if ($fromRow && !empty($fromRow['allowed_next_json'])) {
            $allowed = json_decode((string) $fromRow['allowed_next_json'], true);
            if (is_array($allowed) && $allowed) {
                $ok = in_array($to, $allowed, true)
                    || in_array($toRow['stage_key'] ?? '', $allowed, true)
                    || in_array($toRow['name'] ?? '', $allowed, true);
                if (!$ok && $from !== $to) {
                    throw new \InvalidArgumentException('Stage "' . $to . '" is not allowed from "' . $from . '".');
                }
            }
        } else {
            $open = $this->openStagesFor($context);
            $iFrom = array_search($from, $open, true);
            $iTo = array_search($to, $open, true);
            if ($iFrom !== false && $iTo !== false && $iTo > $iFrom + 1) {
                throw new \InvalidArgumentException('Invalid stage jump from ' . $from . ' to ' . $to . '. Advance one stage at a time.');
            }
        }

        $required = array();
        if ($toRow && !empty($toRow['mandatory_fields_json'])) {
            $decoded = json_decode((string) $toRow['mandatory_fields_json'], true);
            if (is_array($decoded)) {
                $required = $decoded;
            }
        }
        if ($this->dbModel->tableExists('crm_mandatory_field_rules')) {
            $b = $this->dbModel->db()->table('crm_mandatory_field_rules');
            $this->dbModel->applyTenant($b, $context);
            $b->where('entity_type', 'opportunity')->where('is_active', 1);
            $b->groupStart()->where('stage_key', $to);
            if (!empty($toRow['stage_key'])) {
                $b->orWhere('stage_key', $toRow['stage_key']);
            }
            $b->groupEnd();
            foreach ($b->get()->getResultArray() as $r) {
                $required[] = (string) $r['field_key'];
            }
        }
        $missing = array();
        foreach (array_unique($required) as $field) {
            $val = $opportunity[$field] ?? null;
            if ($val === null || $val === '' || $val === 0 || $val === 0.0) {
                $missing[] = $field;
            }
        }
        if ($missing) {
            throw new \InvalidArgumentException('Cannot move to ' . $to . '. Missing: ' . implode(', ', $missing));
        }

        $toKey = strtolower($toRow['stage_key'] ?? $to);
        if (in_array($toKey, array('proposal', 'proposal_requested', 'proposal_quotation'), true)
            || stripos($to, 'Proposal') !== false) {
            $need = array();
            if (empty($opportunity['expected_value']) && empty($opportunity['amount'])) {
                $need[] = 'opportunity value';
            }
            if (empty($opportunity['expected_close'])) {
                $need[] = 'expected close date';
            }
            if (empty($opportunity['contact_id']) && empty($opportunity['contact_name'])) {
                $need[] = 'primary contact';
            }
            // Requirement row is optional unless a mandatory rule exists; check if table used
            if ($need && $this->hasRequirementMandate($context, $to)) {
                // already covered by missing fields
            }
            if ($this->stageListsRequirement($required)
                && !$this->opportunityHasRequirement($context, (int) ($opportunity['id'] ?? 0), (int) ($opportunity['lead_id'] ?? 0))) {
                $need[] = 'requirement';
            }
            // Extra proposal checks apply when the company configured mandatory fields for this stage.
            if ($need && $required) {
                throw new \InvalidArgumentException('Cannot move to ' . $to . ' unless: ' . implode(', ', $need) . '.');
            }
        }

        $this->assertWonReady($context, $opportunity, $to, $toKey, $required);
    }

    public function assertWonReady(array $context, array $opportunity, string $to, string $toKey = '', array $required = array()): void
    {
        $toKey = $toKey !== '' ? $toKey : strtolower($to);
        if ($toKey !== 'won' && stripos($to, 'Won') === false) {
            return;
        }
        $need = array();
        $value = (float) ($opportunity['won_value'] ?? $opportunity['expected_value'] ?? $opportunity['amount'] ?? 0);
        if ($value <= 0) {
            $need[] = 'final value';
        }
        foreach (array('payment_terms', 'delivery_terms') as $field) {
            if (in_array($field, $required, true) && empty($opportunity[$field])) {
                $need[] = str_replace('_', ' ', $field);
            }
        }
        $hasConfirm = !empty($opportunity['authorized_confirmation']) || !empty($opportunity['win_confirmation']);
        $hasQuoteOrPo = !empty($opportunity['accepted_quotation_id']) || !empty($opportunity['customer_po_id']) || !empty($opportunity['po_number']);
        $proofKeys = array('accepted_quotation', 'accepted_quotation_id', 'customer_po', 'customer_po_id', 'authorized_confirmation');
        $needsProof = false;
        foreach ($required as $f) {
            if (in_array(strtolower((string) $f), $proofKeys, true)) {
                $needsProof = true;
                break;
            }
        }
        if ($needsProof && !$hasConfirm && !$hasQuoteOrPo) {
            $need[] = 'accepted quotation, customer PO, or authorized confirmation';
        }
        if ($need) {
            throw new \InvalidArgumentException('Cannot move to Won. Missing: ' . implode(', ', $need) . '.');
        }
    }

    public function recordHistory(array $context, int $opportunityId, string $from, string $to): void
    {
        if (!$this->dbModel->tableExists('crm_opportunity_stage_history') || $opportunityId <= 0) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $prev = $this->dbModel->db()->table('crm_opportunity_stage_history')
            ->where('opportunity_id', $opportunityId)
            ->where('exited_at IS NULL', null, false)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();
        if ($prev) {
            $entered = strtotime((string) $prev['entered_at']) ?: time();
            $this->dbModel->db()->table('crm_opportunity_stage_history')->where('id', (int) $prev['id'])->update(array(
                'exited_at' => $now,
                'seconds_in_stage' => max(0, time() - $entered),
            ));
        }
        $this->dbModel->db()->table('crm_opportunity_stage_history')->insert(array(
            'company_id' => $this->dbModel->companyId($context),
            'brand_id' => $this->dbModel->brandId($context),
            'opportunity_id' => $opportunityId,
            'from_stage' => $from,
            'to_stage' => $to,
            'entered_at' => $now,
            'changed_by' => $this->dbModel->userId($context),
            'created_at' => $now,
        ));
    }

    protected function hasRequirementMandate(array $context, string $to): bool
    {
        return $this->stageListsRequirement(array('requirement'));
    }

    protected function stageListsRequirement(array $required): bool
    {
        foreach ($required as $f) {
            if (strtolower((string) $f) === 'requirement') {
                return true;
            }
        }
        return false;
    }

    protected function opportunityHasRequirement(array $context, int $oppId, int $leadId): bool
    {
        if (!$this->dbModel->tableExists('crm_requirements')) {
            return true;
        }
        $b = $this->dbModel->db()->table('crm_requirements');
        $this->dbModel->applyTenant($b, $context);
        $b->groupStart();
        if ($oppId > 0) {
            $b->where('opportunity_id', $oppId);
        }
        if ($leadId > 0) {
            $b->orWhere('lead_id', $leadId);
        }
        $b->groupEnd();
        return (int) $b->countAllResults() > 0;
    }
}
