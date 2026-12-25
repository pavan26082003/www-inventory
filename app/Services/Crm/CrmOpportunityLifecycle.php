<?php

namespace App\Services\Crm;

/**
 * Pure CRM ↔ Sales opportunity lifecycle mapping.
 * PHP 7.4 compatible. No DB access — unit-testable.
 */
class CrmOpportunityLifecycle
{
    public static function normalizeReadiness($raw): string
    {
        $v = strtolower(trim(str_replace(array('-', ' '), '_', (string) $raw)));
        if (in_array($v, array('sales_ready', 'salesready', 'ready'), true)) {
            return 'sales_ready';
        }
        if (in_array($v, array('evaluating', 'evaluation', 'evaluate'), true)) {
            return 'evaluating';
        }
        if (in_array($v, array('in_progress', 'inprogress', 'progress'), true)) {
            return 'in_progress';
        }
        if ($v === '' || $v === 'none' || $v === 'n_a' || $v === 'na') {
            return '';
        }
        return self::inferReadinessFromStage((string) $raw, '');
    }

    public static function readinessLabel($key): string
    {
        $key = self::normalizeReadiness($key);
        if ($key === 'sales_ready') {
            return 'Sales Ready';
        }
        if ($key === 'evaluating') {
            return 'Evaluating';
        }
        if ($key === 'in_progress') {
            return 'In Progress';
        }
        return '—';
    }

    /**
     * Heuristic when a pipeline stage has no stored readiness_state.
     * Uses real default names when present; otherwise keyword matching.
     */
    public static function inferReadinessFromStage($name, $key = ''): string
    {
        $blob = strtolower(trim((string) $name . ' ' . (string) $key));
        if ($blob === '') {
            return 'in_progress';
        }
        if (preg_match('/\b(won|lost|closed)\b/', $blob)) {
            return '';
        }
        if (preg_match('/sales.?ready|handed.?to.?sales|sales.?handoff|\bdecision\b/', $blob)) {
            return 'sales_ready';
        }
        if (preg_match('/demo|evaluat|proposal|negotiat|requirement|need.?assess/', $blob)) {
            return 'evaluating';
        }
        return 'in_progress';
    }

    public static function readinessForStageRow(array $stage): string
    {
        $stored = trim((string) ($stage['readiness_state'] ?? ''));
        if ($stored !== '') {
            return self::normalizeReadiness($stored);
        }
        return self::inferReadinessFromStage(
            (string) ($stage['name'] ?? ''),
            (string) ($stage['stage_key'] ?? '')
        );
    }

    public static function normalizeContactStatus($raw): string
    {
        $v = strtolower(trim(str_replace(array('-', ' '), '_', (string) $raw)));
        $map = array(
            'yet_to_contact' => 'not_contacted',
            'not_contacted' => 'not_contacted',
            'uncontacted' => 'not_contacted',
            'attempted' => 'attempted',
            'attempt' => 'attempted',
            'contacted' => 'contacted',
            'follow_up_due' => 'follow_up_due',
            'followup_due' => 'follow_up_due',
            'follow_up' => 'follow_up_due',
            'unresponsive' => 'unresponsive',
            'no_response' => 'unresponsive',
        );
        return isset($map[$v]) ? $map[$v] : '';
    }

    public static function contactStatusLabel($key): string
    {
        $key = self::normalizeContactStatus($key) ?: (string) $key;
        $labels = array(
            'not_contacted' => 'Yet to Contact',
            'attempted' => 'Attempted',
            'contacted' => 'Contacted',
            'follow_up_due' => 'Follow-up Due',
            'unresponsive' => 'Unresponsive',
        );
        if (isset($labels[$key])) {
            return $labels[$key];
        }
        $trimmed = trim((string) $key);
        return $trimmed !== '' ? $trimmed : 'Yet to Contact';
    }

    /**
     * Prefer stored contact_status. Else derive from existing lead fields.
     * Never treats "opportunity exists" as Contacted.
     */
    public static function inferContactStatus(array $lead): string
    {
        $stored = self::normalizeContactStatus($lead['contact_status'] ?? '');
        if ($stored !== '') {
            return $stored;
        }
        $lifecycle = strtolower(trim((string) ($lead['status'] ?? '')));
        if (preg_match('/unresponsive|no.?response|dead/', $lifecycle)) {
            return 'unresponsive';
        }
        $next = trim((string) ($lead['next_follow_up_at'] ?? $lead['next_follow_up'] ?? ''));
        $contactedAt = trim((string) ($lead['contacted_at'] ?? ''));
        $contactedBy = (int) ($lead['contacted_by'] ?? 0);
        $isContacted = $contactedAt !== '' || $contactedBy > 0 || preg_match('/contacted/', $lifecycle);
        if ($isContacted && $next !== '') {
            $ts = strtotime($next);
            if ($ts && $ts <= time()) {
                return 'follow_up_due';
            }
        }
        if (preg_match('/follow.?up/', $lifecycle)) {
            return 'follow_up_due';
        }
        if ($isContacted) {
            return 'contacted';
        }
        if (preg_match('/attempt/', $lifecycle)) {
            return 'attempted';
        }
        $attempts = (int) ($lead['follow_up_count'] ?? 0) + (int) ($lead['unsuccessful_follow_up_count'] ?? 0);
        if ($attempts > 0) {
            return 'attempted';
        }
        return 'not_contacted';
    }

    public static function salesStatusLabel($salesOn, $crmStatus, $handoffStatus, $dealStatus, $dealStage, $quoteStatus): string
    {
        if (strcasecmp((string) $dealStatus, 'Won') === 0) {
            return 'Won';
        }
        if (strcasecmp((string) $dealStatus, 'Lost') === 0) {
            return 'Lost';
        }
        if (!$salesOn) {
            if (strcasecmp((string) $crmStatus, 'Won') === 0) {
                return 'Won';
            }
            if (strcasecmp((string) $crmStatus, 'Lost') === 0) {
                return 'Lost';
            }
            return '—';
        }
        $h = (string) $handoffStatus;
        if ($h === '' || $h === 'Rejected' || $h === 'Failed') {
            if (strcasecmp((string) $crmStatus, 'Won') === 0) {
                return 'Won';
            }
            if (strcasecmp((string) $crmStatus, 'Lost') === 0) {
                return 'Lost';
            }
            return '—';
        }
        if ($h === 'Pending') {
            return 'Pending Handoff';
        }
        $q = strtolower((string) $quoteStatus);
        if (in_array($q, array('sent', 'viewed', 'sent to customer'), true)) {
            return 'Quotation Sent';
        }
        if (in_array($q, array('under negotiation', 'negotiation'), true)) {
            return 'Under Negotiation';
        }
        $st = trim((string) $dealStatus);
        if ($st !== '' && !in_array($st, array('Open'), true)) {
            return $st;
        }
        $stage = trim((string) $dealStage);
        if ($stage !== '' && !in_array($stage, array('Open', 'New Opportunity'), true)) {
            if (stripos($stage, 'quot') !== false) {
                return 'Quotation Sent';
            }
            if (stripos($stage, 'negot') !== false) {
                return 'Under Negotiation';
            }
            return $stage;
        }
        return $st !== '' ? $st : 'Open';
    }

    /**
     * Final Outcome = actual commercial close only.
     * Handoff Accepted / quotation sent stay Pending.
     */
    public static function finalOutcome($salesOn, $crmStatus, $dealStatus): string
    {
        if (strcasecmp((string) $dealStatus, 'Won') === 0) {
            return 'Won';
        }
        if (strcasecmp((string) $dealStatus, 'Lost') === 0) {
            return 'Lost';
        }
        if (!$salesOn) {
            if (strcasecmp((string) $crmStatus, 'Won') === 0) {
                return 'Won';
            }
            if (strcasecmp((string) $crmStatus, 'Lost') === 0) {
                return 'Lost';
            }
            return 'Pending';
        }
        // Linked Sales deal exists but is not terminal → Pending even if CRM was historically Won.
        if ($dealStatus !== null && $dealStatus !== '') {
            return 'Pending';
        }
        if (strcasecmp((string) $crmStatus, 'Won') === 0) {
            return 'Won';
        }
        if (strcasecmp((string) $crmStatus, 'Lost') === 0) {
            return 'Lost';
        }
        return 'Pending';
    }

    public static function canSendToSales($salesOn, $crmStatus, $readinessKey, $activeHandoff): bool
    {
        return (bool) $salesOn
            && strcasecmp((string) $crmStatus, 'Open') === 0
            && self::normalizeReadiness($readinessKey) === 'sales_ready'
            && !$activeHandoff;
    }

    public static function canMarkWon($salesOn, $crmStatus, $activeHandoff): bool
    {
        return !$salesOn && strcasecmp((string) $crmStatus, 'Open') === 0 && !$activeHandoff;
    }

    public static function canMarkLost($crmStatus, $acceptedHandoff): bool
    {
        return strcasecmp((string) $crmStatus, 'Open') === 0 && !$acceptedHandoff;
    }
}
