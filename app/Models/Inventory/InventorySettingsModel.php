<?php

namespace App\Models\Inventory;

use Config\Inventory_Database;

/**
 * InventorySettingsModel
 *
 * Dynamic settings backend for Inventory module Settings pages.
 * PHP 7.4.33 compatible.
 *
 * inventory_settings / inventory_audit_logs live in inventory_db.
 * Do not use the default Database::connect() group (factor_db2 on this host).
 */
class InventorySettingsModel
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    protected $settingsTable = 'inventory_settings';
    protected $auditTable = 'inventory_audit_logs';
    protected $numberingTable = 'inventory_numbering_sequences';


    public function __construct()
    {
        $this->db = Inventory_Database::ci();
    }

    public function getInventorySettings(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $stored = $this->getSettingsMap($brandId);
        $settings = $this->mergeInventorySettings($stored);
        $summary = $this->buildInventorySettingsSummary($settings);

        return array(
            'meta' => array(
                'settings_version' => 'inventory_settings_v1_dynamic',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'scope_label' => 'Brand level settings',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'settings' => $settings,
            'summary' => $summary,
            'policy_health' => $this->buildPolicyHealth($settings),
            'audit_preview' => $this->getAuditPreview($brandId),
        );
    }

    public function saveInventorySettings(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = $this->contextInt($context, 'user_id');
        $oldData = $this->mergeInventorySettings($this->getSettingsMap($brandId));
        $settings = $this->sanitizeInventorySettings($payload, $oldData);

        $this->db->transStart();

        foreach ($settings as $key => $value) {
            $this->saveSetting($brandId, null, $key, $value, $userId);
        }

        $this->writeAudit(
            $brandId,
            null,
            $userId,
            'inventory.settings.updated',
            'inventory_settings',
            null,
            $oldData,
            $settings
        );

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new \RuntimeException('Unable to save inventory settings.');
        }

        return $this->getInventorySettings($context);
    }

    public function resetInventorySettings(array $context): array
    {
        return $this->saveInventorySettings($context, $this->defaultInventorySettings());
    }


    public function getNumberingRules(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $db = $this->numberingDb();
        $rules = $this->readNumberingRules($db, $brandId, $branchId);

        if (empty($rules)) {
            $rules = $this->defaultNumberingRules();
        }

        $rows = array();
        foreach ($rules as $rule) {
            $rows[] = $this->normalizeNumberingRule($rule);
        }

        usort($rows, function ($a, $b) {
            return strcmp((string) ($a['sort_order'] ?? ''), (string) ($b['sort_order'] ?? ''));
        });

        return array(
            'meta' => array(
                'settings_version' => 'inventory_numbering_rules_v1_dynamic',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'scope_label' => 'Inventory numbering sequences',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildNumberingSummary($rows),
            'rules' => $rows,
            'preview' => isset($rows[0]) ? $rows[0]['preview'] : $this->buildDocumentNumber('DOC', 1, 6, '', 'yearly'),
        );
    }

    public function saveNumberingRule(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $userId = $this->contextInt($context, 'user_id');
        $db = $this->numberingDb();

        $oldData = $this->readNumberingRules($db, $brandId, $branchId);
        $rule = $this->sanitizeNumberingRule($payload);

        $this->saveNumberingRuleRow($db, $brandId, $branchId, $rule);
        $this->writeAudit(
            $brandId,
            (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
            $userId,
            'inventory.settings.numbering_rule.saved',
            $this->numberingTable,
            isset($rule['sequence_key']) ? $rule['sequence_key'] : null,
            $oldData,
            $rule
        );

        return $this->getNumberingRules($context);
    }

    public function resetNumberingRules(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $userId = $this->contextInt($context, 'user_id');
        $db = $this->numberingDb();
        $oldData = $this->readNumberingRules($db, $brandId, $branchId);
        $defaults = $this->defaultNumberingRules();

        $db->transStart();
        foreach ($defaults as $rule) {
            $this->saveNumberingRuleRow($db, $brandId, $branchId, $rule);
        }
        $db->transComplete();

        if ($db->transStatus() === false) {
            throw new \RuntimeException('Unable to reset numbering rules.');
        }

        $this->writeAudit(
            $brandId,
            (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null,
            $userId,
            'inventory.settings.numbering_rules.reset',
            $this->numberingTable,
            null,
            $oldData,
            $defaults
        );

        return $this->getNumberingRules($context);
    }

    public function previewNumberingRule(array $context, array $payload): array
    {
        $rule = $this->sanitizeNumberingRule($payload);
        $normalized = $this->normalizeNumberingRule($rule);

        return array(
            'preview' => $normalized['preview'],
            'rule' => $normalized,
        );
    }



    public function getValuationMethod(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $stored = $this->readValuationSetting($brandId);
        $valuation = $this->sanitizeValuationMethod($stored, $this->defaultValuationMethod());
        $stockStats = $this->buildValuationStockStats($brandId, $branchId);

        return array(
            'meta' => array(
                'settings_version' => 'inventory_valuation_method_v1_dynamic',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'scope_label' => 'Brand valuation method',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'valuation' => $valuation,
            'methods' => $this->valuationMethodOptions($valuation['method'], $stockStats),
            'summary' => $this->buildValuationSummary($valuation, $stockStats),
            'impact' => $this->buildValuationImpact($valuation, $stockStats),
            'audit_rows' => $this->getValuationAuditRows($brandId, $valuation),
        );
    }

    public function saveValuationMethod(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = $this->contextInt($context, 'user_id');
        $oldData = $this->sanitizeValuationMethod($this->readValuationSetting($brandId), $this->defaultValuationMethod());
        $newData = $this->sanitizeValuationMethod($payload, $oldData);
        $newData['last_recalculated_at'] = date('Y-m-d H:i:s');
        $newData['updated_by_user_id'] = $userId > 0 ? $userId : null;

        $this->db->transStart();
        $this->saveSetting($brandId, null, 'valuation_method', $newData, $userId);
        $this->writeAudit(
            $brandId,
            null,
            $userId,
            'inventory.settings.valuation_method.saved',
            'inventory_settings',
            null,
            $oldData,
            $newData
        );
        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new \RuntimeException('Unable to save valuation method.');
        }

        return $this->getValuationMethod($context);
    }

    public function resetValuationMethod(array $context): array
    {
        return $this->saveValuationMethod($context, $this->defaultValuationMethod());
    }


    public function getApprovalRulesPolicy(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $stored = $this->readApprovalRulesSetting($brandId);

        return $this->sanitizeApprovalRules($stored, $this->defaultApprovalRules());
    }

    public function getApprovalRules(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $branchId = \App\Services\ERP\FactorBranchId::normalize($context['branch_id'] ?? '');
        $stored = $this->readApprovalRulesSetting($brandId);
        $approval = $this->sanitizeApprovalRules($stored, $this->defaultApprovalRules());
        $rules = isset($approval['rules']) && is_array($approval['rules']) ? $approval['rules'] : array();

        return array(
            'meta' => array(
                'settings_version' => 'inventory_approval_rules_v1_dynamic',
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'scope_label' => 'Inventory approval policy',
                'generated_at' => date('Y-m-d H:i:s'),
            ),
            'summary' => $this->buildApprovalRulesSummary($rules),
            'rules' => $rules,
            'builder' => $this->buildApprovalBuilderDefaults($rules),
            'audit_rows' => $this->getApprovalAuditRows($brandId),
        );
    }

    public function saveApprovalRules(array $context, array $payload): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = $this->contextInt($context, 'user_id');
        $oldData = $this->sanitizeApprovalRules($this->readApprovalRulesSetting($brandId), $this->defaultApprovalRules());
        $newData = $this->sanitizeApprovalRules($payload, $oldData);
        $newData['last_updated_at'] = date('Y-m-d H:i:s');
        $newData['updated_by_user_id'] = $userId > 0 ? $userId : null;

        $this->db->transStart();
        $this->saveSetting($brandId, null, 'approval_rules', $newData, $userId);
        $this->writeAudit(
            $brandId,
            null,
            $userId,
            'inventory.settings.approval_rules.saved',
            'inventory_settings',
            null,
            $oldData,
            $newData
        );
        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new \RuntimeException('Unable to save approval rules.');
        }

        return $this->getApprovalRules($context);
    }

    public function resetApprovalRules(array $context): array
    {
        $brandId = $this->scopeBrand($context);
        $userId = $this->contextInt($context, 'user_id');
        $oldData = $this->sanitizeApprovalRules($this->readApprovalRulesSetting($brandId), $this->defaultApprovalRules());
        $defaults = $this->defaultApprovalRules();
        $defaults['last_updated_at'] = date('Y-m-d H:i:s');
        $defaults['updated_by_user_id'] = $userId > 0 ? $userId : null;

        $this->db->transStart();
        $this->saveSetting($brandId, null, 'approval_rules', $defaults, $userId);
        $this->writeAudit(
            $brandId,
            null,
            $userId,
            'inventory.settings.approval_rules.reset',
            'inventory_settings',
            null,
            $oldData,
            $defaults
        );
        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new \RuntimeException('Unable to reset approval rules.');
        }

        return $this->getApprovalRules($context);
    }

    public function simulateApprovalRule(array $context, array $payload): array
    {
        $rule = $this->normalizeApprovalRule($payload, count($this->defaultApprovalRules()['rules']) + 1);
        $steps = $this->approvalRouteSteps($rule);

        return array(
            'rule' => $rule,
            'route' => $steps,
            'message' => count($steps) > 1 ? 'Multi-step approval route required.' : 'Single-step approval route is enough.',
            'risk_tone' => (isset($rule['risk']) && $rule['risk'] === 'high') ? 'red' : ((isset($rule['risk']) && $rule['risk'] === 'medium') ? 'amber' : 'emerald'),
        );
    }

    protected function readApprovalRulesSetting(string $brandId): array
    {
        try {
            $row = $this->db->table($this->settingsTable)
                ->select('setting_value_json')
                ->where('brand_id', $brandId)
                ->where('setting_key', 'approval_rules')
                ->where('status', 'active')
                ->groupStart()
                    ->where('branch_id', null)
                    ->orWhere('branch_id', 0)
                ->groupEnd()
                ->orderBy('updated_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            if ($row && array_key_exists('setting_value_json', $row)) {
                return $this->decodeJson($row['setting_value_json']);
            }
        } catch (\Throwable $e) {
            return array();
        }

        return array();
    }

    protected function defaultApprovalRules(): array
    {
        return array(
            'mode' => 'matrix',
            'enforce_on_api' => true,
            'block_posting_until_approved' => true,
            'rules' => array(
                array('id' => 'apr-adjust-neg', 'action' => 'Adjustment', 'condition' => 'Any negative adjustment', 'threshold' => 'All values', 'threshold_value' => 0, 'approver' => 'Warehouse Manager', 'sla' => '4 hrs', 'status' => 'active', 'risk' => 'medium', 'route' => array('Warehouse Manager review', 'Inventory Admin override if rejected', 'Voucher posting allowed')),
                array('id' => 'apr-adjust-high', 'action' => 'Adjustment', 'condition' => 'Value greater than', 'threshold' => '₹50,000', 'threshold_value' => 50000, 'approver' => 'Inventory Admin', 'sla' => '8 hrs', 'status' => 'active', 'risk' => 'high', 'route' => array('Warehouse Manager review', 'Inventory Admin final approval', 'Finance value sync')),
                array('id' => 'apr-transfer-branch', 'action' => 'Transfer', 'condition' => 'Inter-branch transfer', 'threshold' => 'All values', 'threshold_value' => 0, 'approver' => 'Warehouse Manager', 'sla' => '6 hrs', 'status' => 'active', 'risk' => 'medium', 'route' => array('Source warehouse review', 'Destination warehouse acknowledgement', 'Transfer posting allowed')),
                array('id' => 'apr-transfer-high', 'action' => 'Transfer', 'condition' => 'Value greater than', 'threshold' => '₹1,00,000', 'threshold_value' => 100000, 'approver' => 'Admin + Finance', 'sla' => '12 hrs', 'status' => 'active', 'risk' => 'high', 'route' => array('Warehouse Manager review', 'Inventory Admin approval', 'Finance visibility')),
                array('id' => 'apr-request-urgent', 'action' => 'Request', 'condition' => 'Urgent priority', 'threshold' => 'All values', 'threshold_value' => 0, 'approver' => 'Warehouse Manager', 'sla' => '2 hrs', 'status' => 'active', 'risk' => 'medium', 'route' => array('Warehouse Manager review', 'Stock reservation allowed')),
                array('id' => 'apr-opening-stock', 'action' => 'Opening Stock', 'condition' => 'Post opening stock', 'threshold' => 'All values', 'threshold_value' => 0, 'approver' => 'Inventory Admin', 'sla' => '24 hrs', 'status' => 'draft', 'risk' => 'high', 'route' => array('Inventory Admin review', 'Audit log entry', 'Opening stock posting allowed')),
                array('id' => 'apr-quarantine-release', 'action' => 'Quarantine', 'condition' => 'Release quarantined stock', 'threshold' => 'All values', 'threshold_value' => 0, 'approver' => 'QC + WH Manager', 'sla' => '8 hrs', 'status' => 'active', 'risk' => 'high', 'route' => array('QC approval', 'Warehouse Manager release', 'Stock made available')),
            ),
        );
    }

    protected function sanitizeApprovalRules(array $payload, array $fallback): array
    {
        $rulesSource = array();
        if (isset($payload['rules']) && is_array($payload['rules'])) {
            $rulesSource = $payload['rules'];
        } elseif (isset($payload[0]) && is_array($payload[0])) {
            $rulesSource = $payload;
        } elseif (isset($payload['transfer_approval']) || isset($payload['adjustment_approval']) || isset($payload['opening_stock_approval'])) {
            $rulesSource = $this->legacyApprovalRulesToRows($payload);
        } elseif (isset($fallback['rules']) && is_array($fallback['rules'])) {
            $rulesSource = $fallback['rules'];
        }

        if (empty($rulesSource)) {
            $rulesSource = $this->defaultApprovalRules()['rules'];
        }

        $rules = array();
        $i = 1;
        foreach ($rulesSource as $row) {
            if (!is_array($row)) {
                continue;
            }
            $rules[] = $this->normalizeApprovalRule($row, $i);
            $i++;
        }

        if (empty($rules)) {
            $rules = $this->defaultApprovalRules()['rules'];
        }

        return array(
            'mode' => $this->enumValue($payload, 'mode', array('matrix', 'strict', 'advisory'), (string) ($fallback['mode'] ?? 'matrix')),
            'enforce_on_api' => $this->boolValue($payload, 'enforce_on_api', (bool) ($fallback['enforce_on_api'] ?? true)),
            'block_posting_until_approved' => $this->boolValue($payload, 'block_posting_until_approved', (bool) ($fallback['block_posting_until_approved'] ?? true)),
            'rules' => $rules,
            'last_updated_at' => isset($payload['last_updated_at']) ? (string) $payload['last_updated_at'] : ($fallback['last_updated_at'] ?? null),
            'updated_by_user_id' => isset($payload['updated_by_user_id']) ? (int) $payload['updated_by_user_id'] : ($fallback['updated_by_user_id'] ?? null),
        );
    }

    protected function legacyApprovalRulesToRows(array $payload): array
    {
        $defaults = $this->defaultApprovalRules()['rules'];
        foreach ($defaults as &$rule) {
            if ($rule['action'] === 'Transfer') {
                $rule['status'] = !empty($payload['transfer_approval']) ? 'active' : 'draft';
            }
            if ($rule['action'] === 'Adjustment') {
                $rule['status'] = !empty($payload['adjustment_approval']) ? 'active' : 'draft';
            }
            if ($rule['action'] === 'Opening Stock') {
                $rule['status'] = !empty($payload['opening_stock_approval']) ? 'active' : 'draft';
            }
        }
        unset($rule);
        return $defaults;
    }

    protected function normalizeApprovalRule(array $row, int $index): array
    {
        $id = $this->stringValue($row, 'id', 'apr-' . $index . '-' . substr(md5((string) $index . microtime(true)), 0, 6), 80);
        $action = $this->stringValue($row, 'action', 'Adjustment', 80);
        $condition = $this->stringValue($row, 'condition', 'Value greater than', 120);
        $thresholdValue = isset($row['threshold_value']) ? (float) $row['threshold_value'] : $this->amountFromLabel((string) ($row['threshold'] ?? '0'));
        $threshold = $this->stringValue($row, 'threshold', $thresholdValue > 0 ? $this->formatCurrencyShort($thresholdValue) : 'All values', 80);
        $status = $this->enumValue($row, 'status', array('active', 'draft', 'inactive'), 'active');
        $risk = $this->enumValue($row, 'risk', array('low', 'medium', 'high'), $thresholdValue >= 100000 ? 'high' : ($thresholdValue > 0 ? 'medium' : 'low'));
        $route = isset($row['route']) && is_array($row['route']) ? $row['route'] : array();
        $cleanRoute = array();
        foreach ($route as $step) {
            $step = trim((string) $step);
            if ($step !== '') {
                $cleanRoute[] = substr($step, 0, 120);
            }
        }
        if (empty($cleanRoute)) {
            $cleanRoute = $this->approvalRouteSteps(array('action' => $action, 'risk' => $risk, 'approver' => $this->stringValue($row, 'approver', 'Warehouse Manager', 120)));
        }

        return array(
            'id' => $id,
            'action' => $action,
            'condition' => $condition,
            'threshold' => $threshold,
            'threshold_value' => $thresholdValue,
            'approver' => $this->stringValue($row, 'approver', 'Warehouse Manager', 120),
            'sla' => $this->stringValue($row, 'sla', '8 hrs', 40),
            'status' => $status,
            'risk' => $risk,
            'route' => $cleanRoute,
        );
    }

    protected function amountFromLabel(string $label): float
    {
        $label = str_replace(array('₹', ',', ' '), '', $label);
        if (stripos($label, 'L') !== false) {
            return (float) $label * 100000;
        }
        if (stripos($label, 'Cr') !== false) {
            return (float) $label * 10000000;
        }
        return is_numeric($label) ? (float) $label : 0.0;
    }

    protected function approvalRouteSteps(array $rule): array
    {
        $action = (string) ($rule['action'] ?? 'Adjustment');
        $risk = (string) ($rule['risk'] ?? 'medium');
        $approver = (string) ($rule['approver'] ?? 'Warehouse Manager');
        $steps = array($approver . ' review');

        if ($risk === 'high') {
            $steps[] = 'Inventory Admin final approval';
        }
        if ($action === 'Adjustment' || $action === 'Opening Stock') {
            $steps[] = 'Audit log and stock value check';
        }
        if ($action === 'Transfer') {
            $steps[] = 'Source and destination warehouse acknowledgement';
        }
        if ($action === 'Quarantine') {
            $steps[] = 'QC release confirmation';
        }
        $steps[] = 'Posting allowed after approval';

        return array_values(array_unique($steps));
    }

    protected function buildApprovalRulesSummary(array $rules): array
    {
        $total = count($rules);
        $active = 0;
        $draft = 0;
        $high = 0;
        $pending = 0;
        foreach ($rules as $rule) {
            if (($rule['status'] ?? '') === 'active') {
                $active++;
            } elseif (($rule['status'] ?? '') === 'draft') {
                $draft++;
            }
            if (($rule['risk'] ?? '') === 'high') {
                $high++;
            }
            if (($rule['status'] ?? '') === 'active' && in_array(($rule['risk'] ?? ''), array('medium', 'high'), true)) {
                $pending++;
            }
        }

        return array(
            'total_rules' => $total,
            'active_rules' => $active,
            'draft_rules' => $draft,
            'pending_approval_checks' => $pending,
            'high_risk_actions' => $high,
            'enforcement_status' => $active > 0 ? 'Active' : 'Draft',
        );
    }

    protected function buildApprovalBuilderDefaults(array $rules): array
    {
        $first = isset($rules[0]) && is_array($rules[0]) ? $rules[0] : $this->defaultApprovalRules()['rules'][0];
        return array(
            'action' => $first['action'] ?? 'Adjustment',
            'condition' => $first['condition'] ?? 'Value greater than',
            'threshold_value' => $first['threshold_value'] ?? 50000,
            'approver' => $first['approver'] ?? 'Warehouse Manager',
            'route' => $first['route'] ?? array('Warehouse Manager review', 'Inventory Admin final approval', 'Posting allowed'),
        );
    }

    protected function getApprovalAuditRows(string $brandId): array
    {
        $rows = array();
        try {
            $result = $this->db->table($this->auditTable)
                ->select('id, action_key, user_id, created_at')
                ->where('brand_id', $brandId)
                ->like('action_key', 'inventory.settings.approval_rules', 'after')
                ->orderBy('id', 'DESC')
                ->limit(8)
                ->get()
                ->getResultArray();
            foreach ($result as $row) {
                $rows[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'action' => $this->actionLabel((string) ($row['action_key'] ?? 'inventory.settings.approval_rules.saved')),
                    'user' => !empty($row['user_id']) ? ('User #' . (int) $row['user_id']) : 'System',
                    'date' => $this->dateTimeLabel($row['created_at'] ?? null),
                );
            }
        } catch (\Throwable $e) {
            $rows = array();
        }

        return $rows;
    }

    protected function readValuationSetting(string $brandId): array
    {
        try {
            $row = $this->db->table($this->settingsTable)
                ->select('setting_value_json')
                ->where('brand_id', $brandId)
                ->where('setting_key', 'valuation_method')
                ->where('status', 'active')
                ->groupStart()
                    ->where('branch_id', null)
                    ->orWhere('branch_id', 0)
                ->groupEnd()
                ->orderBy('updated_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(1)
                ->get()
                ->getRowArray();

            if ($row && array_key_exists('setting_value_json', $row)) {
                return $this->decodeJson($row['setting_value_json']);
            }
        } catch (\Throwable $e) {
            return array();
        }

        return array();
    }

    protected function defaultValuationMethod(): array
    {
        return array(
            'method' => 'weighted_average',
            'allowed' => array('weighted_average', 'fifo', 'standard_cost'),
            'approval_required' => true,
            'finance_handoff_enabled' => true,
            'recalculation_policy' => 'on_save',
            'lock_after_financial_close' => true,
            'last_recalculated_at' => null,
            'notes' => 'Weighted Average is the default method for stable inventory valuation.',
        );
    }

    protected function sanitizeValuationMethod(array $payload, array $fallback): array
    {
        $method = $this->normalizeValuationMethod((string) ($payload['method'] ?? ($fallback['method'] ?? 'weighted_average')));
        $allowed = isset($payload['allowed']) && is_array($payload['allowed']) ? $payload['allowed'] : ($fallback['allowed'] ?? array('weighted_average', 'fifo', 'standard_cost'));
        $cleanAllowed = array();

        foreach ($allowed as $value) {
            $normalized = $this->normalizeValuationMethod((string) $value);
            if (!in_array($normalized, $cleanAllowed, true)) {
                $cleanAllowed[] = $normalized;
            }
        }

        if (empty($cleanAllowed)) {
            $cleanAllowed = array('weighted_average', 'fifo', 'standard_cost');
        }
        if (!in_array($method, $cleanAllowed, true)) {
            $cleanAllowed[] = $method;
        }

        return array(
            'method' => $method,
            'allowed' => $cleanAllowed,
            'approval_required' => $this->boolValue($payload, 'approval_required', (bool) ($fallback['approval_required'] ?? true)),
            'finance_handoff_enabled' => $this->boolValue($payload, 'finance_handoff_enabled', (bool) ($fallback['finance_handoff_enabled'] ?? true)),
            'recalculation_policy' => $this->enumValue($payload, 'recalculation_policy', array('on_save', 'manual', 'month_end'), (string) ($fallback['recalculation_policy'] ?? 'on_save')),
            'lock_after_financial_close' => $this->boolValue($payload, 'lock_after_financial_close', (bool) ($fallback['lock_after_financial_close'] ?? true)),
            'last_recalculated_at' => isset($payload['last_recalculated_at']) ? (string) $payload['last_recalculated_at'] : ($fallback['last_recalculated_at'] ?? null),
            'notes' => $this->stringValue($payload, 'notes', (string) ($fallback['notes'] ?? ''), 250),
        );
    }

    protected function normalizeValuationMethod(string $method): string
    {
        $method = strtolower(trim(str_replace(array('-', ' '), '_', $method)));
        $aliases = array(
            'weighted' => 'weighted_average',
            'average' => 'weighted_average',
            'weightedavg' => 'weighted_average',
            'weighted_average' => 'weighted_average',
            'fifo' => 'fifo',
            'first_in_first_out' => 'fifo',
            'standard' => 'standard_cost',
            'standard_cost' => 'standard_cost',
        );

        return isset($aliases[$method]) ? $aliases[$method] : 'weighted_average';
    }

    protected function valuationMethodLabel(string $method): string
    {
        $map = array(
            'weighted_average' => 'Weighted Average',
            'fifo' => 'FIFO',
            'standard_cost' => 'Standard Cost',
        );

        return isset($map[$method]) ? $map[$method] : 'Weighted Average';
    }

    protected function valuationMethodShortLabel(string $method): string
    {
        return $method === 'weighted_average' ? 'Weighted' : $this->valuationMethodLabel($method);
    }

    protected function valuationMethodOptions(string $currentMethod, array $stockStats): array
    {
        $definitions = array(
            'fifo' => array(
                'method' => 'fifo',
                'label' => 'FIFO',
                'tone' => 'emerald',
                'icon' => 'layers',
                'description' => 'First purchased stock is assumed to be issued first.',
                'benefits' => array('Good for expiry-aware inventory', 'Preserves batch-level costing', 'Higher traceability'),
            ),
            'weighted_average' => array(
                'method' => 'weighted_average',
                'label' => 'Weighted Average',
                'tone' => 'blue',
                'icon' => 'divide',
                'description' => 'Average cost is recalculated based on quantity and value.',
                'benefits' => array('Stable cost reporting', 'Easier finance handoff', 'Good for common stock'),
            ),
            'standard_cost' => array(
                'method' => 'standard_cost',
                'label' => 'Standard Cost',
                'tone' => 'violet',
                'icon' => 'target',
                'description' => 'Uses predefined cost from item master or cost sheet.',
                'benefits' => array('Predictable costing', 'Good for manufactured items', 'Variance can go to Finance'),
            ),
        );

        $rows = array();
        foreach (array('fifo', 'weighted_average', 'standard_cost') as $key) {
            $row = $definitions[$key];
            $row['active'] = $key === $currentMethod;
            $row['estimated_variance'] = $this->estimatedValuationVariance($key, $stockStats);
            $row['estimated_variance_formatted'] = $this->formatCurrencyShort($row['estimated_variance']);
            $rows[] = $row;
        }

        return $rows;
    }

    protected function buildValuationStockStats(string $brandId, $branchId): array
    {
        $stats = array(
            'stock_value' => 0.0,
            'standard_value' => 0.0,
            'quantity_on_hand' => 0.0,
            'stock_rows' => 0,
            'stocked_items' => 0,
            'last_movement_at' => null,
            'method_counts' => array('weighted_average' => 0, 'fifo' => 0, 'standard_cost' => 0),
        );

        try {
            $builder = $this->db->table('inventory_stock_balances sb')
                ->select('COUNT(sb.id) AS stock_rows, COUNT(DISTINCT sb.item_id) AS stocked_items, COALESCE(SUM(sb.total_value),0) AS stock_value, COALESCE(SUM(sb.quantity_on_hand),0) AS quantity_on_hand, MAX(sb.last_movement_at) AS last_movement_at, COALESCE(SUM(sb.quantity_on_hand * i.standard_cost),0) AS standard_value', false)
                ->join('inventory_items i', 'i.id = sb.item_id', 'left')
                ->where('sb.brand_id', $brandId)
                ->where('sb.status', 'active');

            if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
                $builder->where('sb.branch_id', $branchId);
            }

            $row = $builder->get()->getRowArray();
            if ($row) {
                $stats['stock_rows'] = (int) ($row['stock_rows'] ?? 0);
                $stats['stocked_items'] = (int) ($row['stocked_items'] ?? 0);
                $stats['stock_value'] = (float) ($row['stock_value'] ?? 0);
                $stats['standard_value'] = (float) ($row['standard_value'] ?? 0);
                $stats['quantity_on_hand'] = (float) ($row['quantity_on_hand'] ?? 0);
                $stats['last_movement_at'] = $row['last_movement_at'] ?? null;
            }
        } catch (\Throwable $e) {
            // Keep safe defaults.
        }

        try {
            $rows = $this->db->table('inventory_items')
                ->select('valuation_method, COUNT(id) AS item_count')
                ->where('brand_id', $brandId)
                ->where('status', 'active')
                ->groupBy('valuation_method')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $method = $this->normalizeValuationMethod((string) ($row['valuation_method'] ?? 'weighted_average'));
                $stats['method_counts'][$method] = (int) ($row['item_count'] ?? 0);
            }
        } catch (\Throwable $e) {
            // Keep safe defaults.
        }

        return $stats;
    }

    protected function buildValuationSummary(array $valuation, array $stats): array
    {
        $method = (string) ($valuation['method'] ?? 'weighted_average');
        $last = $valuation['last_recalculated_at'] ?: ($stats['last_movement_at'] ?? null);

        return array(
            'current_method' => $this->valuationMethodLabel($method),
            'current_method_short' => $this->valuationMethodShortLabel($method),
            'stock_value' => (float) ($stats['stock_value'] ?? 0),
            'stock_value_formatted' => $this->formatCurrencyShort((float) ($stats['stock_value'] ?? 0)),
            'last_recalculated' => $this->humanDateLabel($last),
            'report_impact' => '8 pages',
            'stocked_items' => (int) ($stats['stocked_items'] ?? 0),
            'stock_rows' => (int) ($stats['stock_rows'] ?? 0),
        );
    }

    protected function buildValuationImpact(array $valuation, array $stats): array
    {
        $method = (string) ($valuation['method'] ?? 'weighted_average');
        $variance = $this->estimatedValuationVariance($method, $stats);

        return array(
            array('label' => 'Selected method', 'value' => $this->valuationMethodLabel($method), 'tone' => 'blue'),
            array('label' => 'Valuation report', 'value' => 'Will refresh', 'tone' => 'emerald'),
            array('label' => 'Finance handoff', 'value' => !empty($valuation['finance_handoff_enabled']) ? 'Value basis' : 'Off', 'tone' => !empty($valuation['finance_handoff_enabled']) ? 'emerald' : 'slate'),
            array('label' => 'Approval needed', 'value' => !empty($valuation['approval_required']) ? 'Inventory Admin' : 'Not required', 'tone' => !empty($valuation['approval_required']) ? 'amber' : 'slate'),
            array('label' => 'Estimated variance', 'value' => $this->formatCurrencyShort($variance), 'tone' => abs($variance) > 0 ? 'amber' : 'emerald'),
        );
    }

    protected function estimatedValuationVariance(string $method, array $stats): float
    {
        $stockValue = (float) ($stats['stock_value'] ?? 0);
        $standardValue = (float) ($stats['standard_value'] ?? 0);

        if ($method === 'weighted_average') {
            return 0.0;
        }

        if ($method === 'standard_cost') {
            return $standardValue > 0 ? ($standardValue - $stockValue) : ($stockValue * 0.04);
        }

        return $stockValue * 0.018;
    }

    protected function getValuationAuditRows(string $brandId, array $valuation): array
    {
        $rows = array();

        try {
            $result = $this->db->table($this->auditTable)
                ->select('id, action_key, old_data_json, new_data_json, user_id, created_at')
                ->where('brand_id', $brandId)
                ->like('action_key', 'inventory.settings.valuation_method', 'after')
                ->orderBy('id', 'DESC')
                ->limit(20)
                ->get()
                ->getResultArray();

            foreach ($result as $row) {
                $old = $this->decodeJson($row['old_data_json'] ?? null);
                $new = $this->decodeJson($row['new_data_json'] ?? null);
                $oldMethod = $this->extractValuationMethod($old);
                $newMethod = $this->extractValuationMethod($new);
                $rows[] = array(
                    'id' => (int) ($row['id'] ?? 0),
                    'date' => $this->dateTimeLabel($row['created_at'] ?? null),
                    'action' => $this->actionLabel((string) ($row['action_key'] ?? 'inventory.settings.valuation_method.saved')),
                    'old_method' => $this->valuationMethodLabel($oldMethod),
                    'new_method' => $this->valuationMethodLabel($newMethod),
                    'user' => !empty($row['user_id']) ? ('User #' . (int) $row['user_id']) : 'System',
                    'result' => 'Completed',
                    'tone' => 'emerald',
                );
            }
        } catch (\Throwable $e) {
            $rows = array();
        }

        if (empty($rows)) {
            $method = (string) ($valuation['method'] ?? 'weighted_average');
            $rows[] = array(
                'id' => 0,
                'date' => $this->dateTimeLabel($valuation['last_recalculated_at'] ?? null),
                'action' => 'Current setting',
                'old_method' => $this->valuationMethodLabel($method),
                'new_method' => $this->valuationMethodLabel($method),
                'user' => 'System',
                'result' => 'Active',
                'tone' => 'blue',
            );
        }

        return $rows;
    }

    protected function extractValuationMethod(array $data): string
    {
        if (isset($data['method'])) {
            return $this->normalizeValuationMethod((string) $data['method']);
        }
        if (isset($data['valuation_method']) && is_array($data['valuation_method']) && isset($data['valuation_method']['method'])) {
            return $this->normalizeValuationMethod((string) $data['valuation_method']['method']);
        }

        return 'weighted_average';
    }

    protected function formatCurrencyShort(float $value): string
    {
        $negative = $value < 0;
        $value = abs($value);
        if ($value >= 10000000) {
            $formatted = number_format($value / 10000000, 1) . 'Cr';
        } elseif ($value >= 100000) {
            $formatted = number_format($value / 100000, 1) . 'L';
        } else {
            $formatted = number_format($value, 0);
        }

        return ($negative ? '-' : '') . '₹' . $formatted;
    }

    protected function humanDateLabel($value): string
    {
        if (!$value) {
            return 'Not yet';
        }

        $time = strtotime((string) $value);
        if (!$time) {
            return 'Not yet';
        }

        return date('Y-m-d') === date('Y-m-d', $time) ? 'Today' : date('d M Y', $time);
    }

    protected function dateTimeLabel($value): string
    {
        if (!$value) {
            return 'Not recorded';
        }
        $time = strtotime((string) $value);
        return $time ? date('d M Y, h:i A', $time) : 'Not recorded';
    }

    protected function actionLabel(string $actionKey): string
    {
        $map = array(
            'inventory.settings.valuation_method.saved' => 'Method saved',
            'inventory.settings.valuation_method.reset' => 'Method reset',
            'inventory.settings.approval_rules.saved' => 'Approval rules saved',
            'inventory.settings.approval_rules.reset' => 'Approval rules reset',
        );

        return isset($map[$actionKey]) ? $map[$actionKey] : ucwords(str_replace(array('inventory.settings.', '_', '.'), array('', ' ', ' '), $actionKey));
    }

    protected function numberingDb()
    {
        return $this->db;
    }

    protected function readNumberingRules($db, string $brandId, $branchId): array
    {
        try {
            $builder = $db->table($this->numberingTable)
                ->select('id, brand_id, branch_id, module_key, sequence_key, prefix, current_number, padding_length, suffix, reset_rule, status, created_at, updated_at')
                ->where('brand_id', \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId))
                ->where('module_key', 'inventory')
                ->groupStart()
                    ->where('branch_id', null)
                    ->orWhere('branch_id', 0);

            if ((\App\Services\ERP\FactorBranchId::normalize($branchId) !== '')) {
                $builder->orWhere('branch_id', $branchId);
            }

            $rows = $builder->groupEnd()
                ->orderBy('sequence_key', 'ASC')
                ->orderBy('branch_id', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }

        $map = array();
        foreach ($rows as $row) {
            $key = (string) ($row['sequence_key'] ?? '');
            if ($key === '' || isset($map[$key])) {
                continue;
            }
            $map[$key] = $row;
        }

        $defaults = array();
        foreach ($this->defaultNumberingRules() as $default) {
            $defaults[$default['sequence_key']] = $default;
        }

        foreach ($map as $key => $row) {
            if (isset($defaults[$key])) {
                $defaults[$key] = array_merge($defaults[$key], $row);
            } else {
                $defaults[$key] = $row;
            }
        }

        return array_values($defaults);
    }

    protected function saveNumberingRuleRow($db, string $brandId, $branchId, array $rule): void
    {
        $sequenceKey = (string) ($rule['sequence_key'] ?? '');
        if ($sequenceKey === '') {
            throw new \InvalidArgumentException('Sequence key is required.');
        }

        $scopeBranchId = (\App\Services\ERP\FactorBranchId::normalize($branchId) !== '') ? $branchId : null;
        $data = array(
            'brand_id' => $brandId,
            'branch_id' => $scopeBranchId,
            'module_key' => 'inventory',
            'sequence_key' => $sequenceKey,
            'prefix' => (string) ($rule['prefix'] ?? ''),
            'current_number' => max(0, (int) ($rule['current_number'] ?? 0)),
            'padding_length' => max(3, min(10, (int) ($rule['padding_length'] ?? 5))),
            'suffix' => isset($rule['suffix']) && $rule['suffix'] !== '' ? (string) $rule['suffix'] : null,
            'reset_rule' => $this->enumValue($rule, 'reset_rule', array('never', 'yearly', 'monthly', 'daily'), 'yearly'),
            'status' => $this->enumValue($rule, 'status', array('active', 'inactive'), 'active'),
            'updated_at' => date('Y-m-d H:i:s'),
        );

        $existing = $db->table($this->numberingTable)
            ->select('id')
            ->where('brand_id', $brandId)
            ->where('module_key', 'inventory')
            ->where('sequence_key', $sequenceKey)
            ->where('branch_id', $scopeBranchId)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if ($existing && !empty($existing['id'])) {
            $db->table($this->numberingTable)->where('id', (int) $existing['id'])->update($data);
            return;
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        $db->table($this->numberingTable)->insert($data);
    }

    protected function sanitizeNumberingRule(array $payload): array
    {
        $source = isset($payload['rule']) && is_array($payload['rule']) ? $payload['rule'] : $payload;
        $sequenceKey = trim((string) ($source['sequence_key'] ?? ''));
        $documentName = trim((string) ($source['document_name'] ?? $source['document'] ?? ''));

        if ($sequenceKey === '' && $documentName !== '') {
            $sequenceKey = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $documentName));
            $sequenceKey = trim($sequenceKey, '_');
        }

        if ($sequenceKey === '') {
            $sequenceKey = 'custom_document';
        }

        $known = $this->defaultNumberingRuleMap();
        $fallback = isset($known[$sequenceKey]) ? $known[$sequenceKey] : array(
            'sequence_key' => $sequenceKey,
            'document_name' => $documentName !== '' ? $documentName : ucwords(str_replace('_', ' ', $sequenceKey)),
            'prefix' => strtoupper(str_replace('_', '-', $sequenceKey)),
            'current_number' => 0,
            'padding_length' => 5,
            'suffix' => '',
            'reset_rule' => 'yearly',
            'status' => 'active',
        );

        $nextNumber = isset($source['next_number']) ? (int) $source['next_number'] : null;
        $currentNumber = array_key_exists('current_number', $source) ? (int) $source['current_number'] : (int) ($fallback['current_number'] ?? 0);
        if ($nextNumber !== null) {
            $currentNumber = max(0, $nextNumber - 1);
        }

        $prefix = trim((string) ($source['prefix'] ?? $fallback['prefix'] ?? 'DOC'));
        if ($prefix === '') {
            $prefix = 'DOC';
        }

        return array(
            'sequence_key' => $sequenceKey,
            'document_name' => $documentName !== '' ? substr($documentName, 0, 100) : (string) ($fallback['document_name'] ?? ucwords(str_replace('_', ' ', $sequenceKey))),
            'prefix' => substr($prefix, 0, 50),
            'current_number' => max(0, $currentNumber),
            'padding_length' => max(3, min(10, (int) ($source['padding_length'] ?? $fallback['padding_length'] ?? 5))),
            'suffix' => substr(trim((string) ($source['suffix'] ?? $fallback['suffix'] ?? '')), 0, 50),
            'reset_rule' => $this->enumValue($source, 'reset_rule', array('never', 'yearly', 'monthly', 'daily'), (string) ($fallback['reset_rule'] ?? 'yearly')),
            'status' => $this->enumValue($source, 'status', array('active', 'inactive', 'draft'), (string) ($fallback['status'] ?? 'active')) === 'draft' ? 'inactive' : $this->enumValue($source, 'status', array('active', 'inactive'), (string) ($fallback['status'] ?? 'active')),
        );
    }

    protected function normalizeNumberingRule(array $rule): array
    {
        $sequenceKey = (string) ($rule['sequence_key'] ?? '');
        $map = $this->defaultNumberingRuleMap();
        $fallback = isset($map[$sequenceKey]) ? $map[$sequenceKey] : array();
        $current = max(0, (int) ($rule['current_number'] ?? 0));
        $next = $current + 1;
        $prefix = (string) ($rule['prefix'] ?? ($fallback['prefix'] ?? 'DOC'));
        $padding = max(3, min(10, (int) ($rule['padding_length'] ?? ($fallback['padding_length'] ?? 5))));
        $suffix = (string) ($rule['suffix'] ?? '');
        $resetRule = $this->enumValue($rule, 'reset_rule', array('never', 'yearly', 'monthly', 'daily'), (string) ($fallback['reset_rule'] ?? 'yearly'));
        $status = $this->enumValue($rule, 'status', array('active', 'inactive'), 'active');
        $documentName = trim((string) ($rule['document_name'] ?? ($fallback['document_name'] ?? '')));
        if ($documentName === '') {
            $documentName = ucwords(str_replace('_', ' ', $sequenceKey));
        }

        return array(
            'id' => isset($rule['id']) ? (int) $rule['id'] : 0,
            'sequence_key' => $sequenceKey,
            'sort_order' => isset($fallback['sort_order']) ? (string) $fallback['sort_order'] : '99-' . $sequenceKey,
            'document_name' => $documentName,
            'prefix' => $prefix,
            'current_number' => $current,
            'next_number' => $next,
            'padding_length' => $padding,
            'suffix' => $suffix,
            'reset_rule' => $resetRule,
            'reset_label' => ucfirst($resetRule),
            'status' => $status,
            'status_label' => $status === 'active' ? 'Active' : 'Inactive',
            'format' => $this->buildNumberingFormat($prefix, $padding, $suffix, $resetRule),
            'preview' => $this->buildDocumentNumber($prefix, $next, $padding, $suffix, $resetRule),
            'updated_at' => isset($rule['updated_at']) ? $rule['updated_at'] : null,
        );
    }

    protected function buildNumberingSummary(array $rows): array
    {
        $total = count($rows);
        $active = 0;
        $yearly = 0;
        $maxNext = 0;

        foreach ($rows as $row) {
            if (($row['status'] ?? '') === 'active') {
                $active++;
            }
            if (($row['reset_rule'] ?? '') === 'yearly') {
                $yearly++;
            }
            $maxNext = max($maxNext, (int) ($row['next_number'] ?? 0));
        }

        return array(
            'total_rules' => $total,
            'active_rules' => $active,
            'year_reset_rules' => $yearly,
            'next_sequence' => $maxNext,
            'last_saved_at' => date('Y-m-d H:i:s'),
        );
    }

    protected function buildNumberingFormat(string $prefix, int $padding, string $suffix, string $resetRule): string
    {
        $num = '{' . str_repeat('0', max(3, min(10, $padding))) . '}';
        $parts = array(rtrim($prefix, '-'));

        if ($resetRule === 'yearly') {
            $parts[] = '{YYYY}';
        } elseif ($resetRule === 'monthly') {
            $parts[] = '{YYYY}{MM}';
        } elseif ($resetRule === 'daily') {
            $parts[] = '{YYYY}{MM}{DD}';
        }

        $parts[] = $num;
        $format = implode('-', array_filter($parts, function ($value) { return $value !== ''; }));
        if ($suffix !== '') {
            $format .= '-' . ltrim($suffix, '-');
        }

        return $format;
    }

    protected function buildDocumentNumber(string $prefix, int $nextNumber, int $padding, string $suffix, string $resetRule): string
    {
        $parts = array(rtrim($prefix, '-'));
        if ($resetRule === 'yearly') {
            $parts[] = date('Y');
        } elseif ($resetRule === 'monthly') {
            $parts[] = date('Ym');
        } elseif ($resetRule === 'daily') {
            $parts[] = date('Ymd');
        }
        $parts[] = str_pad((string) max(1, $nextNumber), max(3, min(10, $padding)), '0', STR_PAD_LEFT);
        $number = implode('-', array_filter($parts, function ($value) { return $value !== ''; }));
        if ($suffix !== '') {
            $number .= '-' . ltrim($suffix, '-');
        }
        return $number;
    }

    protected function defaultNumberingRules(): array
    {
        return array_values($this->defaultNumberingRuleMap());
    }

    protected function defaultNumberingRuleMap(): array
    {
        return array(
            'stock_request' => array('sort_order' => '01', 'sequence_key' => 'stock_request', 'document_name' => 'Stock Request', 'prefix' => 'REQ-INV', 'current_number' => 0, 'padding_length' => 6, 'suffix' => '', 'reset_rule' => 'yearly', 'status' => 'active'),
            'stock_in' => array('sort_order' => '02', 'sequence_key' => 'stock_in', 'document_name' => 'Stock In', 'prefix' => 'SIN', 'current_number' => 0, 'padding_length' => 6, 'suffix' => '', 'reset_rule' => 'yearly', 'status' => 'active'),
            'stock_out' => array('sort_order' => '03', 'sequence_key' => 'stock_out', 'document_name' => 'Stock Out', 'prefix' => 'SOUT', 'current_number' => 0, 'padding_length' => 6, 'suffix' => '', 'reset_rule' => 'yearly', 'status' => 'active'),
            'transfer' => array('sort_order' => '04', 'sequence_key' => 'transfer', 'document_name' => 'Transfer', 'prefix' => 'TRF', 'current_number' => 0, 'padding_length' => 6, 'suffix' => '', 'reset_rule' => 'yearly', 'status' => 'active'),
            'adjustment' => array('sort_order' => '05', 'sequence_key' => 'adjustment', 'document_name' => 'Adjustment', 'prefix' => 'ADJ', 'current_number' => 0, 'padding_length' => 6, 'suffix' => '', 'reset_rule' => 'yearly', 'status' => 'active'),
            'count_session' => array('sort_order' => '06', 'sequence_key' => 'count_session', 'document_name' => 'Count Session', 'prefix' => 'CNT', 'current_number' => 0, 'padding_length' => 6, 'suffix' => '', 'reset_rule' => 'yearly', 'status' => 'active'),
            'gate_pass' => array('sort_order' => '07', 'sequence_key' => 'gate_pass', 'document_name' => 'Gate Pass', 'prefix' => 'GP', 'current_number' => 0, 'padding_length' => 6, 'suffix' => '', 'reset_rule' => 'monthly', 'status' => 'active'),
            'item_code' => array('sort_order' => '08', 'sequence_key' => 'item_code', 'document_name' => 'Item Code', 'prefix' => 'ITM', 'current_number' => 0, 'padding_length' => 5, 'suffix' => '', 'reset_rule' => 'never', 'status' => 'active'),
        );
    }

    protected function getSettingsMap(string $brandId): array
    {
        $rows = $this->db->table($this->settingsTable)
            ->select('setting_key, setting_value_json')
            ->where('brand_id', $brandId)
            ->where('status', 'active')
            ->groupStart()
                ->where('branch_id', null)
                ->orWhere('branch_id', 0)
            ->groupEnd()
            ->orderBy('updated_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $map = array();
        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if ($key === '' || array_key_exists($key, $map)) {
                continue;
            }

            $map[$key] = $this->decodeJson($row['setting_value_json'] ?? null);
        }

        return $map;
    }

    protected function mergeInventorySettings(array $stored): array
    {
        $defaults = $this->defaultInventorySettings();

        if (isset($stored['stock_policy']) && is_array($stored['stock_policy'])) {
            $defaults['stock_policy'] = array_merge($defaults['stock_policy'], $stored['stock_policy']);
        }

        if (isset($stored['negative_stock_policy']) && is_array($stored['negative_stock_policy'])) {
            if (array_key_exists('allow_negative_stock', $stored['negative_stock_policy'])) {
                $defaults['stock_policy']['allow_negative_stock'] = (bool) $stored['negative_stock_policy']['allow_negative_stock'];
            }
            if (array_key_exists('approval_required', $stored['negative_stock_policy'])) {
                $defaults['stock_policy']['negative_stock_approval_required'] = (bool) $stored['negative_stock_policy']['approval_required'];
            }
        }

        if (isset($stored['tracking_defaults']) && is_array($stored['tracking_defaults'])) {
            $defaults['tracking_defaults'] = array_merge($defaults['tracking_defaults'], $stored['tracking_defaults']);
        }

        if (isset($stored['barcode_settings']) && is_array($stored['barcode_settings'])) {
            $defaults['tracking_defaults']['barcode_enabled'] = !empty($stored['barcode_settings']['barcode_enabled']);
            $defaults['tracking_defaults']['rfid_enabled'] = !empty($stored['barcode_settings']['rfid_enabled']);
            if (!empty($stored['barcode_settings']['default_label_template'])) {
                $defaults['tracking_defaults']['default_label_template'] = (string) $stored['barcode_settings']['default_label_template'];
            }
        }

        if (isset($stored['reservation_policy']) && is_array($stored['reservation_policy'])) {
            $defaults['reservation_policy'] = array_merge($defaults['reservation_policy'], $stored['reservation_policy']);
        }

        if (isset($stored['reorder_settings']) && is_array($stored['reorder_settings'])) {
            $defaults['reservation_policy']['auto_purchase_suggestion'] = !empty($stored['reorder_settings']['auto_purchase_suggestion']);
            $defaults['reservation_policy']['notify_procurement'] = !empty($stored['reorder_settings']['notify_procurement']);
        }

        if (isset($stored['finance_handoff']) && is_array($stored['finance_handoff'])) {
            $defaults['finance_handoff'] = array_merge($defaults['finance_handoff'], $stored['finance_handoff']);
        }

        return $this->sanitizeInventorySettings($defaults, $this->defaultInventorySettings());
    }

    protected function sanitizeInventorySettings(array $payload, array $fallback): array
    {
        $stock = isset($payload['stock_policy']) && is_array($payload['stock_policy']) ? $payload['stock_policy'] : array();
        $tracking = isset($payload['tracking_defaults']) && is_array($payload['tracking_defaults']) ? $payload['tracking_defaults'] : array();
        $reservation = isset($payload['reservation_policy']) && is_array($payload['reservation_policy']) ? $payload['reservation_policy'] : array();
        $finance = isset($payload['finance_handoff']) && is_array($payload['finance_handoff']) ? $payload['finance_handoff'] : array();
        $itemMaster = isset($payload['item_master']) && is_array($payload['item_master']) ? $payload['item_master'] : array();

        return array(
            'stock_policy' => array(
                'allow_negative_stock' => $this->boolValue($stock, 'allow_negative_stock', (bool) $fallback['stock_policy']['allow_negative_stock']),
                'require_warehouse_location' => $this->boolValue($stock, 'require_warehouse_location', (bool) $fallback['stock_policy']['require_warehouse_location']),
                'negative_stock_approval_required' => $this->boolValue($stock, 'negative_stock_approval_required', (bool) $fallback['stock_policy']['negative_stock_approval_required']),
                'default_stock_issue_method' => $this->enumValue($stock, 'default_stock_issue_method', array('fefo_expiry', 'fifo', 'manual_picker'), (string) $fallback['stock_policy']['default_stock_issue_method']),
                'low_stock_severity' => $this->enumValue($stock, 'low_stock_severity', array('below_reorder_point', 'below_minimum_level', 'zero_available'), (string) $fallback['stock_policy']['low_stock_severity']),
            ),
            'tracking_defaults' => array(
                'batch_required_when_enabled' => $this->boolValue($tracking, 'batch_required_when_enabled', (bool) $fallback['tracking_defaults']['batch_required_when_enabled']),
                'serial_unique_validation' => $this->boolValue($tracking, 'serial_unique_validation', (bool) $fallback['tracking_defaults']['serial_unique_validation']),
                'expiry_alert_notifications' => $this->boolValue($tracking, 'expiry_alert_notifications', (bool) $fallback['tracking_defaults']['expiry_alert_notifications']),
                'expiry_alert_window_days' => $this->enumIntValue($tracking, 'expiry_alert_window_days', array(30, 45, 60), (int) $fallback['tracking_defaults']['expiry_alert_window_days']),
                'barcode_enabled' => $this->boolValue($tracking, 'barcode_enabled', (bool) $fallback['tracking_defaults']['barcode_enabled']),
                'rfid_enabled' => $this->boolValue($tracking, 'rfid_enabled', (bool) $fallback['tracking_defaults']['rfid_enabled']),
                'default_label_template' => $this->stringValue($tracking, 'default_label_template', (string) $fallback['tracking_defaults']['default_label_template'], 80),
            ),
            'reservation_policy' => array(
                'auto_reserve_after_approval' => $this->boolValue($reservation, 'auto_reserve_after_approval', (bool) $fallback['reservation_policy']['auto_reserve_after_approval']),
                'release_expired_reservations' => $this->boolValue($reservation, 'release_expired_reservations', (bool) $fallback['reservation_policy']['release_expired_reservations']),
                'default_hold_time_hours' => $this->enumIntValue($reservation, 'default_hold_time_hours', array(24, 48, 72), (int) $fallback['reservation_policy']['default_hold_time_hours']),
                'shortage_behavior' => $this->enumValue($reservation, 'shortage_behavior', array('send_to_procurement', 'hold_pending', 'auto_reject'), (string) $fallback['reservation_policy']['shortage_behavior']),
                'auto_purchase_suggestion' => $this->boolValue($reservation, 'auto_purchase_suggestion', (bool) $fallback['reservation_policy']['auto_purchase_suggestion']),
                'notify_procurement' => $this->boolValue($reservation, 'notify_procurement', (bool) $fallback['reservation_policy']['notify_procurement']),
            ),
            'finance_handoff' => array(
                'send_grn_value_to_finance' => $this->boolValue($finance, 'send_grn_value_to_finance', (bool) $fallback['finance_handoff']['send_grn_value_to_finance']),
                'send_adjustment_value' => $this->boolValue($finance, 'send_adjustment_value', (bool) $fallback['finance_handoff']['send_adjustment_value']),
                'send_cogs_on_dispatch' => $this->boolValue($finance, 'send_cogs_on_dispatch', (bool) $fallback['finance_handoff']['send_cogs_on_dispatch']),
            ),
            'item_master' => array(
                'item_master_v2_enabled' => $this->boolValue($itemMaster, 'item_master_v2_enabled', (bool) ($fallback['item_master']['item_master_v2_enabled'] ?? true)),
                'item_uom_conversion_enabled' => $this->boolValue($itemMaster, 'item_uom_conversion_enabled', (bool) ($fallback['item_master']['item_uom_conversion_enabled'] ?? false)),
            ),
        );
    }

    protected function defaultInventorySettings(): array
    {
        return array(
            'stock_policy' => array(
                'allow_negative_stock' => false,
                'require_warehouse_location' => true,
                'negative_stock_approval_required' => true,
                'default_stock_issue_method' => 'fefo_expiry',
                'low_stock_severity' => 'below_reorder_point',
            ),
            'tracking_defaults' => array(
                'batch_required_when_enabled' => true,
                'serial_unique_validation' => true,
                'expiry_alert_notifications' => true,
                'expiry_alert_window_days' => 30,
                'barcode_enabled' => true,
                'rfid_enabled' => true,
                'default_label_template' => 'default_item_label',
            ),
            'reservation_policy' => array(
                'auto_reserve_after_approval' => true,
                'release_expired_reservations' => true,
                'default_hold_time_hours' => 48,
                'shortage_behavior' => 'send_to_procurement',
                'auto_purchase_suggestion' => true,
                'notify_procurement' => true,
            ),
            'finance_handoff' => array(
                'send_grn_value_to_finance' => true,
                'send_adjustment_value' => true,
                'send_cogs_on_dispatch' => false,
            ),
            'item_master' => array(
                'item_master_v2_enabled' => true,
                'item_uom_conversion_enabled' => false,
            ),
        );
    }

    protected function buildInventorySettingsSummary(array $settings): array
    {
        $enabled = 0;
        $protected = 0;
        $review = 0;

        foreach ($settings as $group) {
            foreach ($group as $key => $value) {
                if (is_bool($value) && $value) {
                    $enabled++;
                }
            }
        }

        if (!empty($settings['stock_policy']['require_warehouse_location'])) {
            $protected++;
        }
        if (empty($settings['stock_policy']['allow_negative_stock'])) {
            $protected++;
        }
        if (!empty($settings['stock_policy']['negative_stock_approval_required'])) {
            $protected++;
        }
        if (!empty($settings['tracking_defaults']['batch_required_when_enabled'])) {
            $protected++;
        }
        if (!empty($settings['tracking_defaults']['serial_unique_validation'])) {
            $protected++;
        }
        if (!empty($settings['tracking_defaults']['expiry_alert_notifications'])) {
            $protected++;
        }
        if (!empty($settings['reservation_policy']['release_expired_reservations'])) {
            $protected++;
        }
        if (!empty($settings['finance_handoff']['send_adjustment_value'])) {
            $protected++;
        }

        if (!empty($settings['stock_policy']['allow_negative_stock'])) {
            $review++;
        }
        if (empty($settings['stock_policy']['require_warehouse_location'])) {
            $review++;
        }
        if (empty($settings['tracking_defaults']['serial_unique_validation'])) {
            $review++;
        }
        if (empty($settings['finance_handoff']['send_grn_value_to_finance']) && empty($settings['finance_handoff']['send_adjustment_value'])) {
            $review++;
        }

        $financeOn = !empty($settings['finance_handoff']['send_grn_value_to_finance']) || !empty($settings['finance_handoff']['send_adjustment_value']) || !empty($settings['finance_handoff']['send_cogs_on_dispatch']);
        $financeFull = !empty($settings['finance_handoff']['send_grn_value_to_finance']) && !empty($settings['finance_handoff']['send_adjustment_value']);

        return array(
            'active_policies' => max(1, $enabled),
            'protected_actions' => $protected,
            'pending_review' => $review,
            'finance_sync' => $financeFull ? 'On' : ($financeOn ? 'Partial' : 'Off'),
            'last_saved_at' => date('Y-m-d H:i:s'),
        );
    }

    protected function buildPolicyHealth(array $settings): array
    {
        $negativeBlocked = empty($settings['stock_policy']['allow_negative_stock']);
        $adjustmentSync = !empty($settings['finance_handoff']['send_adjustment_value']);
        $expiryDays = (int) ($settings['tracking_defaults']['expiry_alert_window_days'] ?? 30);
        $financeOn = !empty($settings['finance_handoff']['send_grn_value_to_finance']) || !empty($settings['finance_handoff']['send_adjustment_value']);
        $itemMasterV2 = !empty($settings['item_master']['item_master_v2_enabled']);
        $uomConversion = !empty($settings['item_master']['item_uom_conversion_enabled']);

        return array(
            array(
                'label' => 'Negative stock blocked',
                'value' => $negativeBlocked ? 'Good' : 'Review',
                'tone' => $negativeBlocked ? 'emerald' : 'amber',
            ),
            array(
                'label' => 'Adjustment value sync',
                'value' => $adjustmentSync ? 'Good' : 'Off',
                'tone' => $adjustmentSync ? 'emerald' : 'slate',
            ),
            array(
                'label' => 'Reservation hold time',
                'value' => (string) ((int) ($settings['reservation_policy']['default_hold_time_hours'] ?? 48)) . 'h',
                'tone' => 'amber',
            ),
            array(
                'label' => 'Expiry alert window',
                'value' => (string) $expiryDays . 'd',
                'tone' => 'blue',
            ),
            array(
                'label' => 'Finance value handoff',
                'value' => $financeOn ? 'Ready' : 'Off',
                'tone' => $financeOn ? 'emerald' : 'slate',
            ),
            array(
                'label' => 'Item Master v2',
                'value' => $itemMasterV2 ? 'On' : 'Off',
                'tone' => $itemMasterV2 ? 'emerald' : 'slate',
            ),
            array(
                'label' => 'UOM conversion posting',
                'value' => $uomConversion ? 'On' : 'Off (safe)',
                'tone' => $uomConversion ? 'amber' : 'emerald',
            ),
        );
    }

    protected function getAuditPreview(string $brandId): array
    {
        try {
            return $this->db->table($this->auditTable)
                ->select('id, action_key, created_at, user_id')
                ->where('brand_id', $brandId)
                ->like('action_key', 'inventory.settings', 'after')
                ->orderBy('id', 'DESC')
                ->limit(5)
                ->get()
                ->getResultArray();
        } catch (\Throwable $e) {
            return array();
        }
    }

    protected function saveSetting(string $brandId, $branchId, string $key, array $value, int $userId): void
    {
        $json = json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            $json = '{}';
        }

        $builder = $this->db->table($this->settingsTable);
        $existing = $builder
            ->select('id')
            ->where('brand_id', $brandId)
            ->where('setting_key', $key)
            ->where('branch_id', $branchId)
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        $data = array(
            'brand_id' => $brandId,
            'branch_id' => $branchId,
            'setting_key' => $key,
            'setting_value_json' => $json,
            'status' => 'active',
            'updated_by_user_id' => $userId > 0 ? $userId : null,
            'updated_at' => date('Y-m-d H:i:s'),
        );

        if ($existing && !empty($existing['id'])) {
            $this->db->table($this->settingsTable)->where('id', (int) $existing['id'])->update($data);
            return;
        }

        $data['created_by_user_id'] = $userId > 0 ? $userId : null;
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->table($this->settingsTable)->insert($data);
    }

    protected function writeAudit(string $brandId, $branchId, int $userId, string $actionKey, ?string $recordTable, $recordId, $oldData, $newData): void
    {
        try {
            $oldJson = $oldData === null ? null : json_encode($oldData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $newJson = $newData === null ? null : json_encode($newData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

            $this->db->table($this->auditTable)->insert(array(
                'brand_id' => $brandId,
                'branch_id' => $branchId,
                'user_id' => $userId > 0 ? $userId : null,
                'action_key' => $actionKey,
                'record_table' => $recordTable,
                'record_id' => $recordId,
                'old_data_json' => $oldJson,
                'new_data_json' => $newJson,
                'ip_address' => function_exists('service') ? service('request')->getIPAddress() : null,
                'user_agent' => function_exists('service') ? substr((string) service('request')->getUserAgent(), 0, 500) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Audit should never block saving settings.
        }
    }

    protected function decodeJson($json): array
    {
        if ($json === null || $json === '') {
            return array();
        }

        $decoded = json_decode((string) $json, true);
        return is_array($decoded) ? $decoded : array();
    }

    protected function boolValue(array $source, string $key, bool $default): bool
    {
        if (!array_key_exists($key, $source)) {
            return $default;
        }

        $value = $source[$key];
        if (is_bool($value)) {
            return $value;
        }

        if (is_numeric($value)) {
            return ((int) $value) === 1;
        }

        $value = strtolower(trim((string) $value));
        return in_array($value, array('1', 'true', 'yes', 'on', 'enabled'), true);
    }

    protected function enumValue(array $source, string $key, array $allowed, string $default): string
    {
        $value = array_key_exists($key, $source) ? trim((string) $source[$key]) : $default;
        return in_array($value, $allowed, true) ? $value : $default;
    }

    protected function enumIntValue(array $source, string $key, array $allowed, int $default): int
    {
        $value = array_key_exists($key, $source) ? (int) $source[$key] : $default;
        return in_array($value, $allowed, true) ? $value : $default;
    }

    protected function stringValue(array $source, string $key, string $default, int $maxLength): string
    {
        $value = array_key_exists($key, $source) ? trim((string) $source[$key]) : $default;
        if ($value === '') {
            $value = $default;
        }

        return substr($value, 0, $maxLength);
    }

    protected function scopeBrand(array $context): string
    {
        $raw = '';
        if (isset($context['canonical_brand_id']) && trim((string) $context['canonical_brand_id']) !== '') {
            $raw = $context['canonical_brand_id'];
        } elseif (isset($context['brand_id'])) {
            $raw = $context['brand_id'];
        }
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($raw);
    }

    protected function brandMissing($brandId): bool
    {
        return \App\Services\ERP\CanonicalBrandId::grantBrandKey($brandId) === '';
    }

    protected function contextInt(array $context, string $key): int
    {
        return isset($context[$key]) ? (int) $context[$key] : 0;
    }
}
