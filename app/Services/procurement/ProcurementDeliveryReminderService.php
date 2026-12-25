<?php

namespace App\Services\procurement;

use Config\Database;
use Config\Procurement_Database;
use App\Models\Procurement\ProcurementSettingsModel;

/**
 * Delivery reminder / overdue notices.
 * Idempotent via proc_pm_notification_dedupe.
 * Skips backfill_review_pending, closed, cancelled, hold, completed, and approved future revised dates.
 * Does NOT change vendor ratings.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementDeliveryReminderService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    /** @var ProcurementBrandCapabilityResolver */
    private $caps;

    /** @var ProcurementDeliveryMonitorService */
    private $monitor;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
        $this->caps = new ProcurementBrandCapabilityResolver();
        $this->monitor = new ProcurementDeliveryMonitorService();
    }

    /**
     * Default schedule offsets relative to due date (negative = before).
     */
    public function defaultSchedule()
    {
        return array(
            array('level' => 'reminder_3d', 'offset_days' => -3, 'label' => 'Delivery reminder'),
            array('level' => 'reminder_1d', 'offset_days' => -1, 'label' => 'Delivery confirmation reminder'),
            array('level' => 'due_today', 'offset_days' => 0, 'label' => 'Delivery due today'),
            array('level' => 'overdue_1d', 'offset_days' => 1, 'label' => 'First overdue notice'),
            array('level' => 'overdue_3d', 'offset_days' => 3, 'label' => 'Second overdue notice'),
            array('level' => 'escalation_7d', 'offset_days' => 7, 'label' => 'Escalation notice'),
            array('level' => 'continue_every_7d', 'offset_days' => 14, 'interval_days' => 7, 'label' => 'Ongoing overdue follow-up'),
        );
    }

    public function processBrand($brandId, array $options = array())
    {
        $brandId = (int) $brandId;
        if ($brandId <= 0 || !$this->caps->isWorkflowEnabled($brandId, 'wf_delayed_delivery_enabled')) {
            return array('success' => true, 'skipped' => true, 'processed' => 0, 'sent' => 0);
        }

        $schedule = $this->loadSchedule($brandId);
        $caps = $this->caps->forBrand($brandId, 0);
        $tz = $caps['timezone'] ?? '+05:30';
        $today = $this->todayInTimezone($tz);

        $cases = $this->db->table('proc_pm_po_delivery_cases')
            ->where('brand_id', $brandId)
            ->whereNotIn('case_status', array('delay_closed', 'delivery_completed', 'po_cancelled'))
            ->where('backfill_review_pending', 0)
            ->where('is_on_hold', 0)
            ->get()
            ->getResultArray();

        $sent = 0;
        $processed = 0;
        $errors = 0;

        foreach ($cases as $case) {
            $processed++;
            try {
                $this->monitor->reevaluateCase((int) $case['id']);
                $case = $this->db->table('proc_pm_po_delivery_cases')->where('id', (int) $case['id'])->get(1)->getRowArray();
                if (empty($case) || (int) ($case['backfill_review_pending'] ?? 0) === 1) {
                    continue;
                }
                if ((int) ($case['is_on_hold'] ?? 0) === 1) {
                    continue;
                }
                if (in_array((string) $case['case_status'], array('delay_closed', 'delivery_completed', 'po_cancelled'), true)) {
                    continue;
                }

                $pending = $this->pendingQty((int) $case['id']);
                if ($pending <= 0.0001) {
                    continue;
                }

                $due = $this->monitor->effectiveDueDate($case);
                if (!$due) {
                    continue;
                }

                // Approved revised date in the future: no overdue mail yet.
                if (!empty($case['approved_revised_date']) && $due > $today) {
                    // still allow pre-due reminders against revised date
                }

                foreach ($schedule as $step) {
                    $level = (string) ($step['level'] ?? '');
                    $offset = (int) ($step['offset_days'] ?? 0);
                    $anchor = date('Y-m-d', strtotime($due . ' ' . ($offset >= 0 ? '+' : '') . $offset . ' days'));
                    if ($anchor !== $today) {
                        // interval follow-ups after first continue level
                        if ($level === 'continue_every_7d' && !empty($step['interval_days'])) {
                            $daysLate = (int) floor((strtotime($today) - strtotime($due)) / 86400);
                            $interval = (int) $step['interval_days'];
                            if ($daysLate < $offset || ($daysLate - $offset) % $interval !== 0) {
                                continue;
                            }
                        } else {
                            continue;
                        }
                    }

                    if ($this->sendLevel($brandId, $case, $level, $today, $pending, $step)) {
                        $sent++;
                        if (strpos($level, 'escalation') === 0 || $level === 'continue_every_7d') {
                            $this->db->table('proc_pm_po_delivery_cases')->where('id', (int) $case['id'])->update(array(
                                'case_status' => 'escalated',
                                'updated_at' => date('Y-m-d H:i:s'),
                            ));
                        } elseif ($level === 'due_today') {
                            $this->db->table('proc_pm_po_delivery_cases')->where('id', (int) $case['id'])->update(array(
                                'case_status' => 'due_today',
                                'updated_at' => date('Y-m-d H:i:s'),
                            ));
                        } elseif (strpos($level, 'reminder') === 0) {
                            $this->db->table('proc_pm_po_delivery_cases')->where('id', (int) $case['id'])->update(array(
                                'case_status' => 'reminder_sent',
                                'updated_at' => date('Y-m-d H:i:s'),
                            ));
                        } elseif (strpos($level, 'overdue') === 0) {
                            $this->db->table('proc_pm_po_delivery_cases')->where('id', (int) $case['id'])->update(array(
                                'case_status' => 'overdue',
                                'updated_at' => date('Y-m-d H:i:s'),
                            ));
                        }
                    }
                }
            } catch (\Throwable $e) {
                $errors++;
                log_message('error', 'DeliveryReminder case ' . ($case['id'] ?? 0) . ': ' . $e->getMessage());
            }
        }

        return array('success' => true, 'processed' => $processed, 'sent' => $sent, 'errors' => $errors, 'timezone' => $tz, 'today' => $today);
    }

    private function sendLevel($brandId, array $case, $level, $today, $pendingQty, array $step)
    {
        $idempotency = implode('|', array(
            'delivery',
            $brandId,
            (int) $case['po_id'],
            $level,
            $today,
            number_format((float) $pendingQty, 4, '.', ''),
        ));

        $exists = $this->db->table('proc_pm_notification_dedupe')
            ->where('idempotency_key', $idempotency)
            ->get(1)
            ->getRowArray();
        if (!empty($exists) && !empty($exists['sent_at'])) {
            return false;
        }

        $vendor = $this->db->table('proc_vendors')->where('id', (int) ($case['vendor_id'] ?? 0))->get(1)->getRowArray();
        $po = $this->db->table('proc_pm_purchase_orders')->where('id', (int) $case['po_id'])->get(1)->getRowArray();
        $to = '';
        if (!empty($vendor)) {
            $to = trim((string) ($vendor['email'] ?? ($vendor['primary_contact_email'] ?? '')));
        }
        if ($to === '') {
            $this->rememberDedupe($brandId, $case, $level, $today, $pendingQty, $idempotency, null, 'No vendor email');
            return false;
        }

        $poNo = (string) ($po['po_no'] ?? ('#' . $case['po_id']));
        $label = (string) ($step['label'] ?? $level);
        $subject = '[Procurement] ' . $label . ' · PO ' . $poNo;
        $html = '<p>Dear Vendor,</p>'
            . '<p>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . ' for purchase order <strong>'
            . htmlspecialchars($poNo, ENT_QUOTES, 'UTF-8') . '</strong>.</p>'
            . '<p>Pending quantity: <strong>' . htmlspecialchars((string) $pendingQty, ENT_QUOTES, 'UTF-8') . '</strong></p>'
            . '<p>Current delivery date: <strong>' . htmlspecialchars((string) $this->monitor->effectiveDueDate($case), ENT_QUOTES, 'UTF-8') . '</strong></p>'
            . '<p>Please update delivery status via the vendor portal.</p>';

        $settings = new ProcurementSettingsModel();
        $mail = $settings->dispatchMail($brandId, $to, $subject, $html, strip_tags($html));
        $ok = !empty($mail['success']);

        $this->rememberDedupe(
            $brandId,
            $case,
            $level,
            $today,
            $pendingQty,
            $idempotency,
            $ok ? date('Y-m-d H:i:s') : null,
            $ok ? null : (string) ($mail['message'] ?? 'send failed')
        );

        return $ok;
    }

    private function rememberDedupe($brandId, array $case, $level, $today, $pendingQty, $idempotency, $sentAt, $error)
    {
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('proc_pm_notification_dedupe')->where('idempotency_key', $idempotency)->get(1)->getRowArray();
        if ($existing) {
            $this->db->table('proc_pm_notification_dedupe')->where('id', (int) $existing['id'])->update(array(
                'sent_at' => $sentAt,
                'retry_count' => (int) ($existing['retry_count'] ?? 0) + 1,
                'last_error' => $error,
            ));
            return;
        }
        $this->db->table('proc_pm_notification_dedupe')->insert(array(
            'brand_id' => (int) $brandId,
            'event_key' => 'delivery_' . $level,
            'entity_type' => 'po_delivery_case',
            'entity_id' => (int) $case['id'],
            'level_key' => $level,
            'anchor_date' => $today,
            'pending_qty' => $pendingQty,
            'idempotency_key' => $idempotency,
            'sent_at' => $sentAt,
            'retry_count' => $sentAt ? 0 : 1,
            'last_error' => $error,
            'created_at' => $now,
        ));
    }

    private function pendingQty($caseId)
    {
        $row = $this->db->table('proc_pm_po_delivery_item_status')
            ->selectSum('pending_qty', 'pending_qty')
            ->where('delivery_case_id', (int) $caseId)
            ->get()
            ->getRowArray();
        return (float) ($row['pending_qty'] ?? 0);
    }

    private function loadSchedule($brandId)
    {
        try {
            $row = $this->db->table('proc_company_settings')
                ->select('delivery_reminder_schedule_json')
                ->where('brand_id', (int) $brandId)
                ->get(1)
                ->getRowArray();
            if (!empty($row['delivery_reminder_schedule_json'])) {
                $decoded = json_decode($row['delivery_reminder_schedule_json'], true);
                if (is_array($decoded) && !empty($decoded)) {
                    return $decoded;
                }
            }
        } catch (\Throwable $e) {
        }
        return $this->defaultSchedule();
    }

    private function todayInTimezone($tz)
    {
        try {
            if (preg_match('/^[+-]\d{2}:\d{2}$/', (string) $tz)) {
                $dt = new \DateTime('now', new \DateTimeZone($tz));
                return $dt->format('Y-m-d');
            }
            $dt = new \DateTime('now', new \DateTimeZone((string) $tz));
            return $dt->format('Y-m-d');
        } catch (\Throwable $e) {
            return date('Y-m-d');
        }
    }
}
