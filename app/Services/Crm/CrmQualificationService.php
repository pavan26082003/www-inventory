<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmQualificationModel;
use App\Models\Crm\CrmLeadModel;
use App\Models\Sales\SalesBaseModel;
use App\Database\SalesCrmSchemaInstaller;

class CrmQualificationService
{
    /** @var CrmQualificationModel */
    protected $qual;
    /** @var SalesBaseModel */
    protected $dbModel;
    /** @var CrmTimelineService */
    protected $timeline;

    public function __construct()
    {
        (new SalesCrmSchemaInstaller())->ensureCrmHomeSchema();
        $this->qual = new CrmQualificationModel();
        $this->dbModel = new SalesBaseModel();
        $this->timeline = new CrmTimelineService();
    }

    public function get(array $context, int $leadId): array
    {
        $row = $this->qual->forLead($context, $leadId);
        if (!$row) {
            return array(
                'lead_id' => $leadId,
                'score_pct' => 0,
                'status' => 'Pending',
                'buying_intent' => '',
                'criteria' => array(),
                'min_score' => 70,
                'recommendation' => 'Needs More Information',
            );
        }
        $criteria = json_decode((string) ($row['criteria_json'] ?? '{}'), true);
        if (!is_array($criteria)) {
            $criteria = array();
        }
        $score = (int) ($row['score_pct'] ?? 0);
        $min = (int) ($row['min_score'] ?? 70);
        return array(
            'lead_id' => $leadId,
            'score_pct' => $score,
            'status' => (string) ($row['status'] ?? 'Pending'),
            'buying_intent' => (string) ($row['buying_intent'] ?? ''),
            'criteria' => $criteria,
            'min_score' => $min,
            'recommendation' => $this->recommendation($score, $min, (string) ($row['status'] ?? '')),
            'id' => (int) ($row['id'] ?? 0),
            'qualified_by' => (int) ($row['qualified_by'] ?? 0),
            'qualified_at' => (string) ($row['qualified_at'] ?? ''),
            'unqualified_reason' => (string) ($row['unqualified_reason'] ?? ''),
        );
    }

    public function save(array $context, int $leadId, array $payload): array
    {
        if ($leadId <= 0) {
            throw new \InvalidArgumentException('Lead id is required.');
        }
        $lead = (new CrmLeadModel())->findById($context, $leadId);
        if (!$lead) {
            // findById uses sales_leads via CrmLeadModel table
            $b = $this->dbModel->db()->table('sales_leads');
            $this->dbModel->applyTenant($b, $context);
            $lead = $b->where('id', $leadId)->get()->getRowArray();
        }
        if (!$lead) {
            throw new \InvalidArgumentException('Lead not found.');
        }

        $criteria = $payload['criteria'] ?? $payload['qualification'] ?? array();
        if (!is_array($criteria)) {
            $criteria = array();
        }
        $score = isset($payload['score_pct']) ? (int) $payload['score_pct'] : $this->scoreFromCriteria($criteria, $context);
        $min = (int) ($payload['min_score'] ?? $this->thresholdFromSettings($context));
        $decision = strtolower(trim((string) ($payload['decision'] ?? $payload['status'] ?? '')));
        $status = 'In Progress';
        if (in_array($decision, array('qualified', 'qualify'), true)) {
            $status = 'Qualified';
        } elseif (in_array($decision, array('unqualified', 'disqualified'), true)) {
            $status = 'Unqualified';
            if (empty($payload['unqualified_reason']) && empty($payload['disqualify_reason'])) {
                throw new \InvalidArgumentException('Unqualified reason is required.');
            }
        } elseif (in_array($decision, array('needs more information', 'needs_more_information', 'pending'), true)) {
            $status = 'Needs More Information';
        } elseif ($score >= $min && empty($decision)) {
            $status = 'Qualified';
        }

        $data = array(
            'lead_id' => $leadId,
            'score_pct' => $score,
            'status' => $status,
            'buying_intent' => (string) ($payload['buying_intent'] ?? ($status === 'Qualified' ? 'Confirmed' : '')),
            'criteria_json' => json_encode($criteria),
            'min_score' => $min,
        );
        if ($status === 'Qualified') {
            $data['qualified_at'] = date('Y-m-d H:i:s');
            $data['qualified_by'] = $this->dbModel->userId($context);
        }
        $reason = trim((string) ($payload['unqualified_reason'] ?? ($payload['disqualify_reason'] ?? '')));
        if ($reason !== '') {
            $data['unqualified_reason'] = $reason;
        }

        $existing = $this->qual->forLead($context, $leadId);
        $this->rememberHistory($context, $leadId, $existing, $data, $criteria);
        $db = $this->dbModel->db();
        $db->transStart();
        try {
            if ($existing) {
                $this->qual->updateRow($context, (int) $existing['id'], $data);
            } else {
                $this->qual->insertRow($context, $data);
            }

            $leadUpdate = array(
                'qualification_status' => $status,
                'score' => $score,
                'updated_by' => $this->dbModel->userId($context),
            );
            if ($status === 'Qualified') {
                $leadUpdate['status'] = 'Qualified';
            } elseif ($status === 'Unqualified') {
                $leadUpdate['status'] = 'Unqualified';
                if ($this->dbModel->db()->fieldExists('lost_notes', 'sales_leads')) {
                    $leadUpdate['lost_notes'] = (string) ($payload['unqualified_reason'] ?? $payload['disqualify_reason'] ?? '');
                }
            }
            $db->table('sales_leads')->where('id', $leadId)->update($leadUpdate);

            try {
                $leadForScore = is_array($lead) ? $lead : array();
                $leadForScore['qualification'] = $criteria;
                $leadForScore['score'] = $score;
                (new CrmLeadScoringService())->recordEvent($context, $leadId, 0, 'qualification_saved', 'Qualification ' . $status);
                (new CrmLeadScoringService())->recalculate($context, $leadId, $leadForScore, 'qualification');
            } catch (\Throwable $e) {
            }

            $this->timeline->add($context, 'lead', $leadId, 'qualification', 'Qualification ' . $status . ' · score ' . $score . '%', array(
                'score' => $score,
                'status' => $status,
            ));

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Qualification save transaction failed.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            throw $e;
        }

        return $this->get($context, $leadId);
    }

    protected function rememberHistory(array $context, int $leadId, $existing, array $data, array $criteria): void
    {
        try {
            $db = $this->dbModel->db();
            if (!$db->tableExists('crm_qualification_history')) {
                $db->query('CREATE TABLE IF NOT EXISTS crm_qualification_history (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    company_id INT UNSIGNED NOT NULL DEFAULT 1,
                    lead_id INT UNSIGNED NOT NULL,
                    score_pct INT NOT NULL DEFAULT 0,
                    status VARCHAR(40) NOT NULL DEFAULT "",
                    criteria_json TEXT NULL,
                    comment VARCHAR(500) NOT NULL DEFAULT "",
                    changed_by INT UNSIGNED NOT NULL DEFAULT 0,
                    created_at DATETIME NULL,
                    PRIMARY KEY (id),
                    KEY lead_id (lead_id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            }
            $db->table('crm_qualification_history')->insert(array(
                'company_id' => max(1, $this->dbModel->companyId($context)),
                'lead_id' => $leadId,
                'score_pct' => (int) ($data['score_pct'] ?? 0),
                'status' => (string) ($data['status'] ?? ''),
                'criteria_json' => json_encode($criteria),
                'comment' => (string) ($data['unqualified_reason'] ?? ''),
                'changed_by' => $this->dbModel->userId($context),
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
        }
    }

    protected function scoreFromCriteria(array $criteria, array $context = array()): int
    {
        $weights = $context
            ? $this->criteriaWeightsForContext($context)
            : array(
                'contact' => 12, 'requirement' => 12, 'fit' => 10, 'budget' => 12,
                'decision_maker' => 10, 'timeline' => 8, 'qty' => 8, 'demo' => 8,
                'quotation' => 10, 'no_disqualifier' => 10,
            );
        $total = 0;
        $got = 0;
        foreach ($weights as $k => $w) {
            $total += $w;
            if (!empty($criteria[$k])) {
                $got += $w;
            }
        }
        return $total ? (int) round(($got / $total) * 100) : 0;
    }

    protected function thresholdFromSettings(array $context): int
    {
        try {
            $settings = (new \App\Models\Crm\CrmSettingsModel())->getSection($context, 'qualification');
            if (isset($settings['qualThreshold'])) {
                return max(1, min(100, (int) $settings['qualThreshold']));
            }
        } catch (\Throwable $e) {
        }
        return 70;
    }

    /**
     * @param array $context
     * @return array<string,int>
     */
    protected function criteriaWeightsForContext(array $context): array
    {
        $defaults = array(
            'contact' => 12, 'requirement' => 12, 'fit' => 10, 'budget' => 12,
            'decision_maker' => 10, 'timeline' => 8, 'qty' => 8, 'demo' => 8,
            'quotation' => 10, 'no_disqualifier' => 10,
        );
        try {
            $params = (new CrmLeadConfigService())->activeParameters($context);
            if ($params) {
                $fromParams = array();
                foreach ($params as $p) {
                    $key = trim((string) ($p['param_key'] ?? ''));
                    if ($key !== '') {
                        $fromParams[$key] = max(1, (int) ($p['weight'] ?? 10));
                    }
                }
                if ($fromParams) {
                    return $fromParams;
                }
            }
        } catch (\Throwable $e) {
        }
        try {
            $settings = (new \App\Models\Crm\CrmSettingsModel())->getSection($context, 'qualification');
            $list = $settings['qualificationCriteria'] ?? ($settings['criteria'] ?? null);
            if (is_array($list) && $list) {
                $out = array();
                foreach ($list as $c) {
                    if (!is_array($c)) {
                        continue;
                    }
                    $key = trim((string) ($c['key'] ?? ''));
                    if ($key === '') {
                        continue;
                    }
                    $out[$key] = max(1, (int) ($c['weight'] ?? 10));
                }
                if ($out) {
                    return $out;
                }
            }
        } catch (\Throwable $e) {
        }
        return $defaults;
    }

    protected function recommendation(int $score, int $min, string $status): string
    {
        if ($status === 'Qualified') {
            return 'Qualified';
        }
        if ($status === 'Unqualified') {
            return 'Unqualified';
        }
        if ($score >= $min) {
            return 'Qualified';
        }
        return 'Needs More Information';
    }
}
