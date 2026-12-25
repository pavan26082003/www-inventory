<?php

namespace App\Services\finance;

use App\Models\finance\FinanceTaxStatutoryRuleModel;
use Config\Finance_Database;

/**
 * Applies Company Setup tax/statutory rules to finance sub-ledger records by module.
 * PHP 7.4.33 compatible.
 */
class FinanceStatutoryTaxApplicationService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    protected $db;

    /** @var FinanceTaxStatutoryRuleModel */
    protected $rules;

    /** @var array<string, array<int, array>> */
    protected $ruleCache = array();

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
        $this->rules = new FinanceTaxStatutoryRuleModel($this->db);
    }

    public function applyModuleRecord(int $companyId, string $module, string $tab, array &$data, array $options = array()): array
    {
        $companyId = (int) $companyId;
        if ($companyId <= 0) {
            return array('applied' => false, 'lines' => array());
        }

        $this->rules->ensureInstalled($companyId, null);
        $module = strtolower(trim($module));
        $tab = strtolower(trim($tab));

        if ($module === 'accounts-payable') {
            return $this->applyGstOnCommercialRecord($companyId, $data, $this->moduleKeys('accounts-payable'), $tab, $options);
        }

        if ($module === 'accounts-receivable') {
            return $this->applyGstOnCommercialRecord($companyId, $data, $this->moduleKeys('accounts-receivable'), $tab, $options);
        }

        if ($module === 'inventory') {
            return $this->applyInventoryTaxes($companyId, $tab, $data, $options);
        }

        if ($module === 'payroll-finance') {
            return $this->applyPayrollStatutory($companyId, $tab, $data, $options);
        }

        return array('applied' => false, 'lines' => array());
    }

    public function calculateForModule(int $companyId, string $module, string $tab, array $payload): array
    {
        $data = $payload;
        $result = $this->applyModuleRecord($companyId, $module, $tab, $data, array(
            'force' => true,
            'preview' => true,
        ));

        return array(
            'success' => true,
            'module' => $module,
            'tab' => $tab,
            'data' => $data,
            'meta' => $result,
        );
    }

    protected function applyGstOnCommercialRecord(int $companyId, array &$data, array $moduleKeys, string $tab, array $options): array
    {
        if (!in_array($tab, array('invoices', 'po', 'so', 'payable', 'receivable', 'sales'), true)) {
            return array('applied' => false, 'lines' => array());
        }

        $subtotal = $this->money($data['subtotal_amount'] ?? ($data['total_amount'] ?? 0));
        if ($subtotal <= 0) {
            $qty = $this->money($data['quantity_total'] ?? ($data['quantity'] ?? 0));
            $unit = $this->money($data['unit_cost'] ?? ($data['rate'] ?? 0));
            if ($qty > 0 && $unit > 0) {
                $subtotal = round($qty * $unit, 2);
                if (empty($data['subtotal_amount'])) {
                    $data['subtotal_amount'] = $subtotal;
                }
            }
        }

        if ($subtotal <= 0) {
            return array('applied' => false, 'lines' => array());
        }

        $manualTax = $this->money($data['tax_amount'] ?? 0);
        $manualFlag = !empty($data['tax_amount_manual']) || !empty($options['tax_amount_manual']);
        if ($manualFlag && $manualTax > 0 && empty($options['force'])) {
            if (empty($data['total_amount'])) {
                $data['total_amount'] = round($subtotal + $manualTax, 2);
            }
            return array('applied' => false, 'lines' => array(), 'skipped' => 'manual_tax');
        }

        $rule = $this->defaultRule($companyId, 'gst', $moduleKeys, (string) ($data['tax_rule_code'] ?? ''));
        if (empty($rule)) {
            return array('applied' => false, 'lines' => array());
        }

        $taxAmount = $this->calculateRuleAmount($rule, $subtotal);
        $data['tax_amount'] = $taxAmount;
        $data['total_amount'] = round($subtotal + $taxAmount, 2);

        return array(
            'applied' => true,
            'lines' => array(array(
                'rule_type' => 'gst',
                'rule_code' => (string) ($rule['rule_code'] ?? ''),
                'base_amount' => $subtotal,
                'tax_amount' => $taxAmount,
                'rate_percent' => $this->money($rule['rate_percent'] ?? 0),
            )),
        );
    }

    protected function applyInventoryTaxes(int $companyId, string $tab, array &$data, array $options): array
    {
        if (!in_array($tab, array('valuation', 'movement', 'costing'), true)) {
            return array('applied' => false, 'lines' => array());
        }

        $base = $this->money($data['value_amount'] ?? ($data['stock_value'] ?? 0));
        if ($base <= 0) {
            $qty = $this->money($data['quantity'] ?? 0);
            $unit = $this->money($data['unit_cost'] ?? ($data['average_cost'] ?? ($data['material_cost'] ?? 0)));
            if ($qty > 0 && $unit > 0) {
                $base = round($qty * $unit, 2);
            }
        }

        if ($base <= 0) {
            return array('applied' => false, 'lines' => array());
        }

        if ($this->money($data['tax_amount'] ?? 0) > 0 && empty($options['force']) && !empty($data['tax_amount_manual'])) {
            return array('applied' => false, 'lines' => array(), 'skipped' => 'manual_tax');
        }

        $rule = $this->defaultRule($companyId, 'gst', $this->moduleKeys('inventory'), (string) ($data['tax_rule_code'] ?? ''));
        if (empty($rule)) {
            if ($tab === 'valuation' && empty($data['stock_value'])) {
                $data['stock_value'] = $base;
            }
            if ($tab === 'movement' && empty($data['value_amount'])) {
                $data['value_amount'] = $base;
            }
            return array('applied' => false, 'lines' => array());
        }

        $taxAmount = $this->calculateRuleAmount($rule, $base);
        $totalValue = round($base + $taxAmount, 2);
        if ($tab === 'valuation') {
            $data['stock_value'] = $totalValue;
        } elseif ($tab === 'movement') {
            $data['value_amount'] = $totalValue;
        } elseif ($tab === 'costing') {
            $data['landed_cost'] = $totalValue;
        }

        return array(
            'applied' => true,
            'lines' => array(array(
                'rule_type' => 'gst',
                'rule_code' => (string) ($rule['rule_code'] ?? ''),
                'base_amount' => $base,
                'tax_amount' => $taxAmount,
                'rate_percent' => $this->money($rule['rate_percent'] ?? 0),
            )),
        );
    }

    protected function applyPayrollStatutory(int $companyId, string $tab, array &$data, array $options): array
    {
        $lines = array();

        if ($tab === 'salary') {
            $basic = $this->money($data['basic_salary'] ?? 0);
            $allowances = $this->money($data['allowances'] ?? 0);
            $overtime = $this->money($data['overtime_amount'] ?? 0);
            $bonus = $this->money($data['bonus_amount'] ?? 0);
            $gross = round($basic + $allowances + $overtime + $bonus, 2);

            if ($this->shouldApplyField($data, 'pf_amount', $options)) {
                $rule = $this->defaultRule($companyId, 'pf', $this->moduleKeys('payroll-finance'));
                if (!empty($rule)) {
                    $data['pf_amount'] = $this->calculateEmployeeAmount($rule, $basic > 0 ? $basic : $gross);
                    $lines[] = $this->lineFromRule($rule, 'pf', $basic > 0 ? $basic : $gross, (float) $data['pf_amount']);
                }
            }

            if ($this->shouldApplyField($data, 'esi_amount', $options)) {
                $rule = $this->defaultRule($companyId, 'esi', $this->moduleKeys('payroll-finance'));
                if (!empty($rule)) {
                    $data['esi_amount'] = $this->calculateEmployeeAmount($rule, $gross);
                    $lines[] = $this->lineFromRule($rule, 'esi', $gross, (float) $data['esi_amount']);
                }
            }

            if ($this->shouldApplyField($data, 'tds_amount', $options)) {
                $rule = $this->defaultRule($companyId, 'tds', $this->moduleKeys('payroll-finance'));
                if (!empty($rule) && $this->money($rule['rate_percent'] ?? 0) > 0) {
                    $data['tds_amount'] = $this->calculateRuleAmount($rule, $gross);
                    $lines[] = $this->lineFromRule($rule, 'tds', $gross, (float) $data['tds_amount']);
                }
            }

            $ptRule = $this->defaultRule($companyId, 'professional_tax', $this->moduleKeys('payroll-finance'));
            if (!empty($ptRule) && $this->shouldApplyField($data, 'other_deductions', $options)) {
                $ptAmount = $this->calculateRuleAmount($ptRule, $gross);
                if ($ptAmount > 0) {
                    $existingOther = $this->money($data['other_deductions'] ?? 0);
                    $data['other_deductions'] = $existingOther > 0 ? $existingOther : $ptAmount;
                    $lines[] = $this->lineFromRule($ptRule, 'professional_tax', $gross, $ptAmount);
                }
            }

            $ded = $this->money($data['pf_amount'] ?? 0)
                + $this->money($data['esi_amount'] ?? 0)
                + $this->money($data['tds_amount'] ?? 0)
                + $this->money($data['lop_amount'] ?? 0)
                + $this->money($data['other_deductions'] ?? 0);
            $data['total_deductions'] = round($ded, 2);
            $data['net_payable'] = round($gross - $ded, 2);

            return array('applied' => !empty($lines), 'lines' => $lines);
        }

        if ($tab === 'statutory') {
            $basic = $this->money($data['basic_salary'] ?? ($data['gross_salary'] ?? 0));
            $gross = $this->money($data['gross_salary'] ?? $basic);

            if ($this->shouldApplyField($data, 'pf_payable', $options)) {
                $rule = $this->defaultRule($companyId, 'pf', $this->moduleKeys('payroll-finance'));
                if (!empty($rule)) {
                    $employee = $this->calculateEmployeeAmount($rule, $basic > 0 ? $basic : $gross);
                    $employer = $this->calculateEmployerAmount($rule, $basic > 0 ? $basic : $gross);
                    $data['pf_payable'] = round($employee + $employer, 2);
                    $lines[] = $this->lineFromRule($rule, 'pf', $basic > 0 ? $basic : $gross, (float) $data['pf_payable']);
                }
            }

            if ($this->shouldApplyField($data, 'esi_payable', $options)) {
                $rule = $this->defaultRule($companyId, 'esi', $this->moduleKeys('payroll-finance'));
                if (!empty($rule)) {
                    $employee = $this->calculateEmployeeAmount($rule, $gross);
                    $employer = $this->calculateEmployerAmount($rule, $gross);
                    $data['esi_payable'] = round($employee + $employer, 2);
                    $lines[] = $this->lineFromRule($rule, 'esi', $gross, (float) $data['esi_payable']);
                }
            }

            if ($this->shouldApplyField($data, 'tds_payable', $options)) {
                $rule = $this->defaultRule($companyId, 'tds', $this->moduleKeys('payroll-finance'));
                if (!empty($rule) && $this->money($rule['rate_percent'] ?? 0) > 0) {
                    $data['tds_payable'] = $this->calculateRuleAmount($rule, $gross);
                    $lines[] = $this->lineFromRule($rule, 'tds', $gross, (float) $data['tds_payable']);
                }
            }

            if ($this->shouldApplyField($data, 'professional_tax', $options)) {
                $rule = $this->defaultRule($companyId, 'professional_tax', $this->moduleKeys('payroll-finance'));
                if (!empty($rule)) {
                    $data['professional_tax'] = $this->calculateRuleAmount($rule, $gross);
                    $lines[] = $this->lineFromRule($rule, 'professional_tax', $gross, (float) $data['professional_tax']);
                }
            }

            $data['total_payable'] = round(
                $this->money($data['pf_payable'] ?? 0)
                + $this->money($data['esi_payable'] ?? 0)
                + $this->money($data['tds_payable'] ?? 0)
                + $this->money($data['professional_tax'] ?? 0),
                2
            );

            return array('applied' => !empty($lines), 'lines' => $lines);
        }

        return array('applied' => false, 'lines' => array());
    }

    protected function defaultRule(int $companyId, string $ruleType, array $moduleKeys, string $preferredCode = ''): array
    {
        $preferredCode = strtoupper(trim($preferredCode));
        $rules = $this->activeRules($companyId, $ruleType, $moduleKeys);

        if ($preferredCode !== '') {
            foreach ($rules as $rule) {
                if (strtoupper((string) ($rule['rule_code'] ?? '')) === $preferredCode) {
                    return $rule;
                }
            }
        }

        return !empty($rules) ? $rules[0] : array();
    }

    protected function activeRules(int $companyId, string $ruleType, array $moduleKeys): array
    {
        $cacheKey = $companyId . ':' . strtolower($ruleType) . ':' . implode(',', $moduleKeys);
        if (isset($this->ruleCache[$cacheKey])) {
            return $this->ruleCache[$cacheKey];
        }

        $rows = $this->rules->getRules($companyId, array(
            'rule_type' => strtolower($ruleType),
            'status' => 'active',
        ));

        $today = date('Y-m-d');
        $filtered = array();
        foreach ($rows as $rule) {
            if ((string) ($rule['status'] ?? '') !== 'active') {
                continue;
            }
            if (!$this->ruleMatchesModule($rule, $moduleKeys)) {
                continue;
            }
            $from = (string) ($rule['effective_from'] ?? '');
            $to = (string) ($rule['effective_to'] ?? '');
            if ($from !== '' && $from > $today) {
                continue;
            }
            if ($to !== '' && $to < $today) {
                continue;
            }
            $filtered[] = $rule;
        }

        usort($filtered, function ($a, $b) {
            $rateA = (float) ($a['rate_percent'] ?? 0);
            $rateB = (float) ($b['rate_percent'] ?? 0);
            if ($rateA !== $rateB) {
                return $rateB <=> $rateA;
            }
            return (int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0);
        });

        $this->ruleCache[$cacheKey] = $filtered;

        return $filtered;
    }

    protected function ruleMatchesModule(array $rule, array $moduleKeys): bool
    {
        $raw = strtolower(trim((string) ($rule['module_key'] ?? '')));
        if ($raw === '') {
            return true;
        }

        $parts = array_filter(array_map('trim', explode(',', $raw)));
        foreach ($moduleKeys as $key) {
            $key = strtolower(trim((string) $key));
            if ($key !== '' && in_array($key, $parts, true)) {
                return true;
            }
        }

        return false;
    }

    protected function moduleKeys(string $module): array
    {
        $map = array(
            'accounts-payable' => array('accounts-payable', 'procurement', 'ap', 'purchase'),
            'accounts-receivable' => array('accounts-receivable', 'sales', 'ar'),
            'inventory' => array('inventory', 'procurement', 'stock'),
            'payroll-finance' => array('payroll-finance', 'payroll', 'hrms'),
        );

        return isset($map[$module]) ? $map[$module] : array($module);
    }

    protected function calculateRuleAmount(array $rule, float $baseAmount): float
    {
        $baseAmount = max(0, $baseAmount);
        $threshold = $this->money($rule['threshold_amount'] ?? 0);
        if ($threshold > 0 && $baseAmount < $threshold) {
            return 0.0;
        }

        $fixed = $this->money($rule['fixed_amount'] ?? 0);
        if ($fixed > 0) {
            $amount = $fixed;
        } else {
            $rate = $this->money($rule['rate_percent'] ?? 0);
            $amount = round(($baseAmount * $rate) / 100, 2);
        }

        $max = $this->money($rule['max_amount'] ?? 0);
        if ($max > 0) {
            $amount = min($amount, $max);
        }

        return round($amount, 2);
    }

    protected function calculateEmployeeAmount(array $rule, float $baseAmount): float
    {
        $rate = $this->money($rule['employee_rate_percent'] ?? ($rule['rate_percent'] ?? 0));
        if ($rate <= 0) {
            return $this->calculateRuleAmount($rule, $baseAmount);
        }

        return $this->capRuleAmount($rule, round(($baseAmount * $rate) / 100, 2));
    }

    protected function calculateEmployerAmount(array $rule, float $baseAmount): float
    {
        $rate = $this->money($rule['employer_rate_percent'] ?? 0);
        if ($rate <= 0) {
            return 0.0;
        }

        return $this->capRuleAmount($rule, round(($baseAmount * $rate) / 100, 2));
    }

    protected function capRuleAmount(array $rule, float $amount): float
    {
        $max = $this->money($rule['max_amount'] ?? 0);
        if ($max > 0) {
            $amount = min($amount, $max);
        }

        return round(max(0, $amount), 2);
    }

    protected function shouldApplyField(array $data, string $field, array $options): bool
    {
        if (!empty($options['force'])) {
            return true;
        }

        if (!empty($data[$field . '_manual'])) {
            return false;
        }

        return $this->money($data[$field] ?? 0) <= 0;
    }

    protected function lineFromRule(array $rule, string $type, float $base, float $amount): array
    {
        return array(
            'rule_type' => $type,
            'rule_code' => (string) ($rule['rule_code'] ?? ''),
            'base_amount' => round($base, 2),
            'tax_amount' => round($amount, 2),
            'rate_percent' => $this->money($rule['rate_percent'] ?? ($rule['employee_rate_percent'] ?? 0)),
        );
    }

    protected function money($value): float
    {
        if (is_string($value)) {
            $value = preg_replace('/[^0-9.\-]/', '', $value);
        }

        return round((float) $value, 2);
    }
}
