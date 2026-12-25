<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

/**
 * Configurable duplicate detection. Never silently creates duplicates.
 */
class CrmLeadDuplicateService
{
    /** @var SalesBaseModel */
    protected $dbModel;

    public function __construct()
    {
        $this->dbModel = new SalesBaseModel();
    }

    /**
     * @return array{matches: array, action: string, blocked: bool, rule: ?array}
     */
    public function check(array $context, array $payload, int $exceptLeadId = 0): array
    {
        $cfg = new CrmLeadConfigService();
        $cfg->ensureSeeded($context);
        $rules = $cfg->listResource($context, 'duplicate-rules');
        $matches = array();
        $strongest = 'allow';
        $hitRule = null;
        $rank = array('allow' => 0, 'warn' => 1, 'open_existing' => 2, 'allow_with_reason' => 2, 'merge' => 3, 'block' => 4);
        foreach (($rules['items'] ?? array()) as $rule) {
            if (empty($rule['is_active'])) {
                continue;
            }
            $found = $this->findMatches($context, (string) $rule['match_on'], $payload, $exceptLeadId);
            if (!$found) {
                continue;
            }
            $action = (string) ($rule['action'] ?? 'warn');
            foreach ($found as $row) {
                $matches[] = array(
                    'lead_id' => (int) $row['id'],
                    'lead_no' => (string) ($row['lead_no'] ?? ''),
                    'name' => (string) ($row['name'] ?? ''),
                    'company_name' => (string) ($row['company_name'] ?? ''),
                    'match_on' => (string) $rule['match_on'],
                    'rule' => (string) $rule['name'],
                    'action' => $action,
                );
            }
            if (($rank[$action] ?? 0) > ($rank[$strongest] ?? 0)) {
                $strongest = $action;
                $hitRule = $rule;
            }
        }
        return array(
            'matches' => $matches,
            'action' => $matches ? $strongest : 'allow',
            'blocked' => $strongest === 'block' && $matches,
            'rule' => $hitRule,
        );
    }

    public function assertCreatable(array $context, array $payload): void
    {
        $result = $this->check($context, $payload, 0);
        if (!empty($result['blocked'])) {
            $ids = array();
            foreach ($result['matches'] as $m) {
                $ids[] = $m['lead_no'] ?: ('#' . $m['lead_id']);
            }
            throw new \InvalidArgumentException('Duplicate lead blocked (' . ($result['rule']['match_on'] ?? 'match') . '). Existing: ' . implode(', ', array_slice($ids, 0, 5)));
        }
        if (($result['action'] ?? '') === 'allow_with_reason' && !empty($result['matches']) && empty($payload['duplicate_reason'])) {
            throw new \InvalidArgumentException('A possible duplicate exists. Provide duplicate_reason to continue.');
        }
    }

    protected function findMatches(array $context, string $matchOn, array $payload, int $exceptLeadId): array
    {
        if (!$this->dbModel->tableExists('sales_leads')) {
            return array();
        }
        $b = $this->dbModel->db()->table('sales_leads');
        $this->dbModel->applyTenant($b, $context);
        if ($this->dbModel->db()->fieldExists('deleted_at', 'sales_leads')) {
            $b->where('deleted_at IS NULL', null, false);
        }
        if ($exceptLeadId > 0) {
            $b->where('id !=', $exceptLeadId);
        }
        if ($matchOn === 'email') {
            $email = strtolower(trim((string) ($payload['email'] ?? '')));
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                return array();
            }
            $b->where('email', $email);
        } elseif ($matchOn === 'phone') {
            $phone = preg_replace('/\D+/', '', (string) ($payload['phone'] ?? ''));
            if (strlen($phone) < 8) {
                return array();
            }
            $b->groupStart()
                ->where('phone', (string) ($payload['phone'] ?? ''))
                ->orLike('phone', substr($phone, -10))
                ->groupEnd();
        } elseif ($matchOn === 'company_contact') {
            $company = trim((string) ($payload['company'] ?? $payload['company_name'] ?? ''));
            $name = trim((string) ($payload['contact'] ?? $payload['name'] ?? ''));
            if ($company === '' || $name === '') {
                return array();
            }
            $b->where('company_name', $company)->where('name', $name);
        } elseif ($matchOn === 'domain') {
            $email = strtolower(trim((string) ($payload['email'] ?? '')));
            $domain = '';
            if (strpos($email, '@') !== false) {
                $domain = substr($email, strpos($email, '@') + 1);
            }
            $website = strtolower(trim((string) ($payload['website'] ?? '')));
            if ($domain === '' && $website !== '') {
                $domain = preg_replace('#^https?://#', '', $website);
                $domain = explode('/', $domain)[0];
            }
            if ($domain === '' || in_array($domain, array('gmail.com', 'yahoo.com', 'hotmail.com', 'outlook.com'), true)) {
                return array();
            }
            $b->like('email', '@' . $domain);
        } elseif ($matchOn === 'gstin') {
            $gst = strtoupper(trim((string) ($payload['gstin'] ?? $payload['tax_id'] ?? '')));
            if ($gst === '' || !$this->dbModel->db()->fieldExists('gstin', 'sales_leads')) {
                return array();
            }
            $b->where('gstin', $gst);
        } else {
            return array();
        }
        $b->limit(10);
        return $b->get()->getResultArray();
    }
}
