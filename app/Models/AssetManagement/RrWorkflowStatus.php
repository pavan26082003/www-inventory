<?php

namespace App\Models\AssetManagement;

/**
 * Shared Active vs History classification for Repairs & Renewals.
 * Operational status is separate from Finance status — never mix them.
 * PHP 7.4 compatible.
 */
class RrWorkflowStatus
{
    /** Physical repair statuses that belong in Active Requests. */
    public static function repairActiveStatuses()
    {
        return array(
            'pending_lead',
            'submitted',
            'under_review',
            'more_info_required',
            'approved',
            'waiting_handover',
            'received_for_repair',
            'under_diagnosis',
            'waiting_warranty',
            'waiting_finance',
            'waiting_procurement',
            'waiting_parts',
            'under_repair',
            'vendor_service',
            'in_progress',
            'testing',
            'on_hold',
            'finance_rejected',
            'repair_work_completed',
            'returned_to_service',
        );
    }

    /** Physical repair statuses that belong only in History. */
    public static function repairTerminalStatuses()
    {
        return array(
            'completed',
            'closed',
            'rejected',
            'cancelled',
            'beyond_repair',
            'resolved',
            'acknowledged',
        );
    }

    /** Digital renewal statuses for Active Requests (incl. monitoring). */
    public static function renewalActiveStatuses()
    {
        return array(
            'pending_lead',
            'pending_admin_review',
            'submitted',
            'approved',
            'renewal_in_progress',
            'finance_pending',
            'payment_pending',
            'payment_recorded',
            'payment_failed',
            'on_hold',
            'awaiting_access_confirm',
            'upcoming',
            'due',
            'overdue',
            'at_risk',
            'expired',
            'review',
            'renew',
        );
    }

    /** Digital renewal statuses that belong only in History. */
    public static function renewalTerminalStatuses()
    {
        return array(
            'renewed',
            'completed',
            'rejected',
            'cancelled',
            'do_not_renew',
            'skipped',
            'discontinued',
        );
    }

    public static function isRepairActive($status)
    {
        return in_array(strtolower(trim((string) $status)), self::repairActiveStatuses(), true);
    }

    public static function isRepairTerminal($status)
    {
        return in_array(strtolower(trim((string) $status)), self::repairTerminalStatuses(), true);
    }

    public static function isRenewalActive($status)
    {
        return in_array(strtolower(trim((string) $status)), self::renewalActiveStatuses(), true);
    }

    public static function isRenewalTerminal($status)
    {
        return in_array(strtolower(trim((string) $status)), self::renewalTerminalStatuses(), true);
    }

    /**
     * Normalize legacy / alias statuses to canonical DB values.
     * Does not mutate Finance status fields.
     */
    public static function normalizeOperationalStatus($workflow, $status)
    {
        $s = strtolower(trim((string) $status));
        $workflow = strtolower(trim((string) $workflow));
        if ($workflow === 'repair' || $workflow === 'maintenance') {
            $map = array(
                'pending' => 'submitted',
                'closed' => 'completed',
                'resolved' => 'completed',
            );
            return isset($map[$s]) ? $map[$s] : $s;
        }
        if ($workflow === 'renewal' || $workflow === 'digital') {
            $map = array(
                'completed' => 'renewed',
                'discontinued' => 'do_not_renew',
                'skipped' => 'do_not_renew',
                'renew' => 'upcoming',
                'review' => 'upcoming',
            );
            return isset($map[$s]) ? $map[$s] : $s;
        }
        return $s;
    }

    /** Human label for operational repair status (not Finance). */
    public static function repairOperationalLabel($status)
    {
        return AssetLifecycleService::staffStatusLabel($status);
    }

    /** Human label for operational renewal status (not Finance). */
    public static function renewalOperationalLabel($status)
    {
        $s = strtolower(trim((string) $status));
        $map = array(
            'pending_lead' => 'Pending Lead Review',
            'pending_admin_review' => 'Pending Admin Review',
            'submitted' => 'Pending Admin Review',
            'approved' => 'Approved',
            'renewal_in_progress' => 'Renewal In Progress',
            'finance_pending' => 'Renewal In Progress',
            'payment_pending' => 'Renewal In Progress',
            'payment_recorded' => 'Finance Handoff Pending',
            'payment_failed' => 'Renewal In Progress',
            'on_hold' => 'Renewal In Progress',
            'awaiting_access_confirm' => 'Access Verification Pending',
            'upcoming' => 'Upcoming',
            'due' => 'Due',
            'overdue' => 'Overdue',
            'at_risk' => 'Overdue',
            'expired' => 'Overdue',
            'renewed' => 'Completed',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            'do_not_renew' => 'Discontinued',
            'skipped' => 'Skipped',
            'discontinued' => 'Discontinued',
        );
        return isset($map[$s]) ? $map[$s] : ucwords(str_replace('_', ' ', $s));
    }

    /** Filter options for active repair status dropdown (operational only). */
    public static function repairActiveFilterOptions()
    {
        return array(
            '' => 'All active statuses',
            'pending_lead' => 'Pending Lead Review',
            'submitted' => 'Pending Admin Review',
            'approved' => 'Approved',
            'under_repair' => 'In Repair',
            'repair_work_completed' => 'Finance Handoff Pending',
        );
    }

    /** Filter options for active renewal status dropdown (operational only). */
    public static function renewalActiveFilterOptions()
    {
        return array(
            '' => 'All active statuses',
            'pending_lead' => 'Pending Lead Review',
            'pending_admin_review' => 'Pending Admin Review',
            'approved' => 'Approved',
            'renewal_in_progress' => 'Renewal In Progress',
            'awaiting_access_confirm' => 'Access Verification Pending',
            'payment_recorded' => 'Finance Handoff Pending',
            'upcoming' => 'Upcoming',
            'due' => 'Due',
            'overdue' => 'Overdue',
        );
    }

    /** History outcome filter options. */
    public static function historyOutcomeFilterOptions()
    {
        return array(
            '' => 'All outcomes',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            'cancelled' => 'Cancelled',
            'beyond_repair' => 'Beyond Repair',
            'do_not_renew' => 'Discontinued / Skipped',
        );
    }

    /**
     * Expand a UI status filter into concrete DB status values.
     */
    public static function expandRepairStatusFilter($status)
    {
        $s = strtolower(trim((string) $status));
        if ($s === '') {
            return self::repairActiveStatuses();
        }
        if ($s === 'under_repair' || $s === 'in_repair') {
            return array(
                'waiting_handover', 'received_for_repair', 'under_diagnosis',
                'waiting_warranty', 'waiting_finance', 'waiting_procurement',
                'waiting_parts', 'under_repair', 'vendor_service', 'in_progress',
                'testing', 'on_hold',
            );
        }
        if ($s === 'submitted' || $s === 'pending_admin') {
            return array('submitted', 'under_review', 'more_info_required');
        }
        if ($s === 'repair_work_completed' || $s === 'finance_handoff') {
            return array('repair_work_completed', 'returned_to_service', 'finance_rejected');
        }
        return array($s);
    }

    public static function expandRenewalStatusFilter($status)
    {
        $s = strtolower(trim((string) $status));
        if ($s === '') {
            return self::renewalActiveStatuses();
        }
        if ($s === 'pending_admin_review' || $s === 'submitted') {
            return array('pending_admin_review', 'submitted');
        }
        if ($s === 'renewal_in_progress') {
            return array(
                'renewal_in_progress', 'finance_pending', 'payment_pending',
                'payment_failed', 'on_hold',
            );
        }
        if ($s === 'payment_recorded' || $s === 'finance_handoff') {
            return array('payment_recorded');
        }
        if ($s === 'overdue') {
            return array('overdue', 'at_risk', 'expired');
        }
        if ($s === 'completed' || $s === 'renewed') {
            return array('renewed', 'completed');
        }
        if ($s === 'do_not_renew') {
            return array('do_not_renew', 'skipped', 'discontinued');
        }
        return array($s);
    }

    public static function expandHistoryOutcomeFilter($outcome)
    {
        $s = strtolower(trim((string) $outcome));
        if ($s === '') {
            return null;
        }
        if ($s === 'completed' || $s === 'renewed') {
            return array('completed', 'closed', 'resolved', 'acknowledged', 'renewed');
        }
        if ($s === 'rejected') {
            return array('rejected');
        }
        if ($s === 'cancelled') {
            return array('cancelled');
        }
        if ($s === 'beyond_repair') {
            return array('beyond_repair');
        }
        if ($s === 'do_not_renew') {
            return array('do_not_renew', 'skipped', 'discontinued');
        }
        return array($s);
    }
}
