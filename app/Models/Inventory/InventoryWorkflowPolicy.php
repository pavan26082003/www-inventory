<?php

namespace App\Models\Inventory;

use RuntimeException;

/**
 * Loads inventory workflow settings and enforces approval / reservation policy.
 * PHP 7.4.33 compatible.
 */
class InventoryWorkflowPolicy
{
    /** @var array|null */
    protected $reservationCache;

    /** @var array|null */
    protected $approvalCache;

    public function getReservationPolicy(array $context): array
    {
        if ($this->reservationCache !== null) {
            return $this->reservationCache;
        }

        $defaults = $this->defaultReservationPolicy();

        try {
            $settings = (new InventorySettingsModel())->getInventorySettings($context);
            $policy = isset($settings['settings']['reservation_policy']) && is_array($settings['settings']['reservation_policy'])
                ? $settings['settings']['reservation_policy']
                : array();
            $this->reservationCache = array_merge($defaults, $policy);
        } catch (\Throwable $e) {
            $this->reservationCache = $defaults;
        }

        return $this->reservationCache;
    }

    protected function defaultReservationPolicy(): array
    {
        return array(
            'auto_reserve_after_approval' => false,
            'release_expired_reservations' => true,
            'default_hold_time_hours' => 48,
            'shortage_behavior' => 'send_to_procurement',
            'auto_purchase_suggestion' => false,
            'notify_procurement' => false,
        );
    }

    public function getApprovalRules(array $context): array
    {
        if ($this->approvalCache !== null) {
            return $this->approvalCache;
        }

        try {
            $this->approvalCache = (new InventorySettingsModel())->getApprovalRulesPolicy($context);
        } catch (\Throwable $e) {
            $this->approvalCache = array(
                'enforce_on_api' => false,
                'block_posting_until_approved' => false,
                'rules' => array(),
            );
        }

        return $this->approvalCache;
    }

    public function assertStockPostingAllowed(array $context, string $action, float $totalValue, array $options = array()): void
    {
        $policy = $this->getApprovalRules($context);

        if (empty($policy['enforce_on_api']) || empty($policy['block_posting_until_approved'])) {
            return;
        }

        $rules = isset($policy['rules']) && is_array($policy['rules']) ? $policy['rules'] : array();

        foreach ($rules as $rule) {
            if (!is_array($rule) || (string) ($rule['status'] ?? '') !== 'active') {
                continue;
            }

            if ((string) ($rule['action'] ?? '') !== $action) {
                continue;
            }

            if (!$this->ruleMatches($rule, $totalValue, $options)) {
                continue;
            }

            $label = trim((string) ($rule['condition'] ?? $action));
            $threshold = trim((string) ($rule['threshold'] ?? ''));

            throw new RuntimeException(
                'Posting blocked by inventory approval policy (' . $label
                . ($threshold !== '' ? ' · ' . $threshold : '')
                . '). Manager approval is required before stock is posted.'
            );
        }
    }

    protected function ruleMatches(array $rule, float $totalValue, array $options): bool
    {
        $condition = strtolower((string) ($rule['condition'] ?? ''));
        $threshold = (float) ($rule['threshold_value'] ?? 0);

        if ($condition === 'any negative adjustment' && !empty($options['is_negative_adjustment'])) {
            return true;
        }

        if ($condition === 'value greater than' && $totalValue > $threshold) {
            return true;
        }

        if ($condition === 'inter-branch transfer' && !empty($options['is_inter_branch_transfer'])) {
            return true;
        }

        if ($condition === 'urgent priority' && !empty($options['is_urgent_request'])) {
            return true;
        }

        if ($condition === 'all values' || $condition === 'post opening stock' || $condition === 'release quarantined stock') {
            return !empty($options['match_all_values']);
        }

        return false;
    }

    public function shouldAutoReserveAfterApproval(array $context): bool
    {
        $policy = $this->getReservationPolicy($context);

        return !empty($policy['auto_reserve_after_approval']);
    }

    public function shortageBehavior(array $context): string
    {
        $policy = $this->getReservationPolicy($context);
        $behavior = (string) ($policy['shortage_behavior'] ?? 'send_to_procurement');

        if (!in_array($behavior, array('send_to_procurement', 'hold_pending', 'auto_reject'), true)) {
            return 'send_to_procurement';
        }

        return $behavior;
    }
}
