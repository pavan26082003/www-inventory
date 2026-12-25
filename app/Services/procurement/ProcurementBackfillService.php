<?php

namespace App\Services\procurement;

use Config\Database;
use Config\Procurement_Database;

/**
 * Idempotent backfill for five workflows.
 * Historical overdue / disputes / advances are marked for review — NO emails.
 * Feature flags remain OFF unless operator enables per brand after regression.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementBackfillService
{
    /** @var \CodeIgniter\Database\BaseConnection */
    private $db;

    /** @var ProcurementBrandCapabilityResolver */
    private $caps;

    public function __construct()
    {
        $this->db = Database::connect((new Procurement_Database())->procurement, false);
        $this->caps = new ProcurementBrandCapabilityResolver();
    }

    /**
     * @param array $options brand_id, dry_run, types[] (delivery|prn|address|advance)
     */
    public function run(array $options = array())
    {
        $onlyBrand = !empty($options['brand_id']) ? (int) $options['brand_id'] : 0;
        $dryRun = !empty($options['dry_run']);
        $types = isset($options['types']) && is_array($options['types']) && !empty($options['types'])
            ? $options['types']
            : array('delivery', 'prn', 'address', 'advance');

        $scheduler = new ProcurementSchedulerService();
        $brands = $onlyBrand > 0 ? array($onlyBrand) : $scheduler->discoverBrandIds();

        $summary = array(
            'success' => true,
            'dry_run' => $dryRun ? 1 : 0,
            'brands' => 0,
            'created' => 0,
            'skipped' => 0,
            'review' => 0,
            'runs' => array(),
        );

        foreach ($brands as $brandId) {
            $summary['brands']++;
            foreach ($types as $type) {
                $runId = $this->startRun($brandId, (string) $type, $dryRun);
                $result = array('created' => 0, 'skipped' => 0, 'review' => 0);
                try {
                    if ($type === 'delivery') {
                        $result = $this->backfillDelivery($brandId, $dryRun, $runId);
                    } elseif ($type === 'prn') {
                        $result = $this->backfillPrnDisputes($brandId, $dryRun, $runId);
                    } elseif ($type === 'address') {
                        $result = $this->backfillAddresses($brandId, $dryRun, $runId);
                    } elseif ($type === 'advance') {
                        $result = $this->backfillAdvances($brandId, $dryRun, $runId);
                    } else {
                        $result['skipped'] = 1;
                        $result['message'] = 'unknown type';
                    }
                    $this->finishRun($runId, 'completed', $result);
                } catch (\Throwable $e) {
                    $result['message'] = $e->getMessage();
                    $this->finishRun($runId, 'failed', $result);
                }
                $summary['created'] += (int) ($result['created'] ?? 0);
                $summary['skipped'] += (int) ($result['skipped'] ?? 0);
                $summary['review'] += (int) ($result['review'] ?? 0);
                $summary['runs'][] = array_merge(array(
                    'brand_id' => $brandId,
                    'type' => $type,
                    'run_id' => $runId,
                ), $result);
            }
        }

        return $summary;
    }

    private function backfillDelivery($brandId, $dryRun, $runId)
    {
        $created = 0;
        $skipped = 0;
        $review = 0;
        $monitor = new ProcurementDeliveryMonitorService();

        $pos = $this->db->table('proc_pm_purchase_orders')
            ->where('brand_id', (int) $brandId)
            ->where('vendor_accept_status', 'accepted')
            ->whereNotIn('po_status', array('cancelled', 'closed', 'completed'))
            ->orderBy('id', 'ASC')
            ->get(500)
            ->getResultArray();

        foreach ($pos as $po) {
            $poId = (int) ($po['id'] ?? 0);
            if ($poId <= 0) {
                continue;
            }
            $existing = $this->db->table('proc_pm_po_delivery_cases')
                ->where('brand_id', (int) $brandId)
                ->where('po_id', $poId)
                ->get(1)
                ->getRowArray();
            if (!empty($existing)) {
                $skipped++;
                $this->recordItem($runId, $brandId, 'po_delivery_case', (int) $existing['id'], 'skipped', 0, $dryRun);
                continue;
            }

            if ($dryRun) {
                $created++;
                $this->recordItem($runId, $brandId, 'purchase_order', $poId, 'would_create', 1, true);
                continue;
            }

            // Force create even if flag OFF — backfill is operator-driven.
            $opened = $monitor->openCaseForPo($poId, array(
                'force' => true,
                'backfill' => true,
                'suppress_emails' => true,
            ));
            if (empty($opened['success'])) {
                $skipped++;
                continue;
            }
            $caseId = (int) ($opened['data']['case_id'] ?? 0);
            $created++;

            // Mark overdue historical for review — never email.
            $case = $this->db->table('proc_pm_po_delivery_cases')->where('id', $caseId)->get(1)->getRowArray();
            $needsReview = 0;
            if (!empty($case['current_delivery_date']) && $case['current_delivery_date'] < date('Y-m-d')) {
                $this->db->table('proc_pm_po_delivery_cases')->where('id', $caseId)->update(array(
                    'backfill_review_pending' => 1,
                    'needs_procurement_review' => 1,
                    'case_status' => 'backfill_review_pending',
                    'updated_at' => date('Y-m-d H:i:s'),
                ));
                $needsReview = 1;
                $review++;
            }
            $this->recordItem($runId, $brandId, 'po_delivery_case', $caseId, 'created', $needsReview, false);
        }

        return array('created' => $created, 'skipped' => $skipped, 'review' => $review);
    }

    private function backfillPrnDisputes($brandId, $dryRun, $runId)
    {
        $created = 0;
        $skipped = 0;
        $review = 0;

        $rows = $this->db->table('proc_pm_purchase_returns')
            ->where('brand_id', (int) $brandId)
            ->groupStart()
                ->where('vendor_accept_status', 'rejected')
                ->orWhere('return_status', 'vendor_rejected')
            ->groupEnd()
            ->groupStart()
                ->where('dispute_status', null)
                ->orWhere('dispute_status', '')
            ->groupEnd()
            ->get(500)
            ->getResultArray();

        foreach ($rows as $row) {
            $returnId = (int) ($row['id'] ?? 0);
            if ($returnId <= 0) {
                continue;
            }
            if ($dryRun) {
                $created++;
                $review++;
                $this->recordItem($runId, $brandId, 'purchase_return', $returnId, 'would_create', 1, true);
                continue;
            }
            $this->db->table('proc_pm_purchase_returns')->where('id', $returnId)->update(array(
                'dispute_status' => 'procurement_review_required',
                'updated_at' => date('Y-m-d H:i:s'),
            ));
            // Do not insert dispute messages that would trigger emails — action-only marker.
            try {
                $this->db->table('proc_pm_prn_dispute_actions')->insert(array(
                    'brand_id' => (int) $brandId,
                    'return_id' => $returnId,
                    'action_key' => 'backfill_open_review',
                    'action_payload_json' => json_encode(array('email_suppressed' => 1)),
                    'remarks' => 'Backfill: historical vendor rejection opened for Procurement review (no email).',
                    'acted_by' => null,
                    'created_at' => date('Y-m-d H:i:s'),
                ));
            } catch (\Throwable $e) {
            }
            $created++;
            $review++;
            $this->recordItem($runId, $brandId, 'purchase_return', $returnId, 'created', 1, false);
        }

        return array('created' => $created, 'skipped' => $skipped, 'review' => $review);
    }

    private function backfillAddresses($brandId, $dryRun, $runId)
    {
        $created = 0;
        $skipped = 0;
        $addr = new ProcurementAddressSnapshotService();

        // RFQs with free-text delivery address and no snapshot FK yet.
        $rfqs = array();
        try {
            $rfqs = $this->db->table('proc_pm_rfqs')
                ->where('brand_id', (int) $brandId)
                ->get(500)
                ->getResultArray();
        } catch (\Throwable $e) {
            $rfqs = array();
        }

        foreach ($rfqs as $rfq) {
            $rfqId = (int) ($rfq['id'] ?? 0);
            if ($rfqId <= 0) {
                continue;
            }
            if (!empty($rfq['delivery_address_snapshot_id'])) {
                $skipped++;
                continue;
            }
            $text = trim((string) ($rfq['delivery_address'] ?? ($rfq['ship_to_address'] ?? '')));
            if ($text === '') {
                $skipped++;
                continue;
            }
            if ($dryRun) {
                $created++;
                $this->recordItem($runId, $brandId, 'rfq', $rfqId, 'would_create', 0, true);
                continue;
            }
            try {
                $snap = $addr->createSnapshot((int) $brandId, array(
                    'address_line1' => $text,
                    'full_address_text' => $text,
                ), array(
                    'source' => 'backfill_rfq',
                ));
                if (!empty($snap['success']) && !empty($snap['data']['id'])) {
                    if ($this->db->fieldExists('delivery_address_snapshot_id', 'proc_pm_rfqs')) {
                        $this->db->table('proc_pm_rfqs')->where('id', $rfqId)->update(array(
                            'delivery_address_snapshot_id' => (int) $snap['data']['id'],
                        ));
                    }
                    $created++;
                    $this->recordItem($runId, $brandId, 'address_snapshot', (int) $snap['data']['id'], 'created', 0, false);
                } else {
                    $skipped++;
                }
            } catch (\Throwable $e) {
                $skipped++;
            }
        }

        return array('created' => $created, 'skipped' => $skipped, 'review' => 0);
    }

    private function backfillAdvances($brandId, $dryRun, $runId)
    {
        $created = 0;
        $skipped = 0;
        $review = 0;

        // Existing advance-type vendor invoices without advance_payment header.
        $invoices = array();
        try {
            $invoices = $this->db->table('proc_pm_vendor_invoices')
                ->where('brand_id', (int) $brandId)
                ->where('invoice_type', 'advance')
                ->get(500)
                ->getResultArray();
        } catch (\Throwable $e) {
            $invoices = array();
        }

        foreach ($invoices as $inv) {
            $poId = (int) ($inv['po_id'] ?? 0);
            $invId = (int) ($inv['id'] ?? 0);
            if ($poId <= 0 || $invId <= 0) {
                $skipped++;
                continue;
            }
            $existing = $this->db->table('proc_pm_advance_payments')
                ->where('brand_id', (int) $brandId)
                ->where('po_id', $poId)
                ->get(1)
                ->getRowArray();
            if (!empty($existing)) {
                $skipped++;
                $this->recordItem($runId, $brandId, 'advance_payment', (int) $existing['id'], 'skipped', 0, $dryRun);
                continue;
            }

            $paidHint = strtolower((string) ($inv['payment_status'] ?? ($inv['status'] ?? '')));
            $status = (strpos($paidHint, 'paid') !== false) ? 'advance_paid' : 'proforma_received';

            if ($dryRun) {
                $created++;
                $review++;
                $this->recordItem($runId, $brandId, 'vendor_invoice', $invId, 'would_create', 1, true);
                continue;
            }

            $now = date('Y-m-d H:i:s');
            $this->db->table('proc_pm_advance_payments')->insert(array(
                'brand_id' => (int) $brandId,
                'po_id' => $poId,
                'vendor_id' => !empty($inv['vendor_id']) ? (int) $inv['vendor_id'] : null,
                'advance_required' => 1,
                'advance_amount' => (float) ($inv['advance_amount'] ?? ($inv['total_amount'] ?? ($inv['invoice_amount'] ?? 0))),
                'status' => $status,
                'proforma_invoice_no' => (string) ($inv['invoice_no'] ?? ''),
                'proforma_invoice_date' => !empty($inv['invoice_date']) ? $inv['invoice_date'] : null,
                'request_date' => $now,
                'remarks' => 'Backfill from advance invoice #' . $invId . ' (no ack reminders).',
                'created_at' => $now,
                'updated_at' => $now,
            ));
            $advId = (int) $this->db->insertID();
            $created++;
            $review++;
            $this->recordItem($runId, $brandId, 'advance_payment', $advId, 'created', 1, false);
        }

        return array('created' => $created, 'skipped' => $skipped, 'review' => $review);
    }

    private function startRun($brandId, $type, $dryRun)
    {
        $this->db->table('proc_pm_backfill_runs')->insert(array(
            'brand_id' => (int) $brandId,
            'backfill_type' => (string) $type,
            'run_status' => 'running',
            'started_at' => date('Y-m-d H:i:s'),
            'finished_at' => null,
            'created_count' => 0,
            'skipped_count' => 0,
            'review_count' => 0,
            'notes' => $dryRun ? 'dry_run=1; email_suppressed=1' : 'email_suppressed=1',
        ));
        return (int) $this->db->insertID();
    }

    private function finishRun($runId, $status, array $result)
    {
        $runId = (int) $runId;
        if ($runId <= 0) {
            return;
        }
        $existing = $this->db->table('proc_pm_backfill_runs')->where('id', $runId)->get(1)->getRowArray();
        $notes = (string) ($existing['notes'] ?? '');
        if (!empty($result['message'])) {
            $notes = trim($notes . ' | ' . (string) $result['message']);
        }
        $this->db->table('proc_pm_backfill_runs')->where('id', $runId)->update(array(
            'run_status' => (string) $status,
            'finished_at' => date('Y-m-d H:i:s'),
            'created_count' => (int) ($result['created'] ?? 0),
            'skipped_count' => (int) ($result['skipped'] ?? 0),
            'review_count' => (int) ($result['review'] ?? 0),
            'notes' => $notes !== '' ? $notes : 'email_suppressed=1',
        ));
    }

    private function recordItem($runId, $brandId, $entityType, $entityId, $itemStatus, $needsReview, $emailSuppressed)
    {
        $runId = (int) $runId;
        if ($runId <= 0) {
            return;
        }
        try {
            $this->db->table('proc_pm_backfill_items')->insert(array(
                'backfill_run_id' => $runId,
                'brand_id' => (int) $brandId,
                'entity_type' => (string) $entityType,
                'entity_id' => (int) $entityId,
                'item_status' => (string) $itemStatus,
                'needs_review' => $needsReview ? 1 : 0,
                'email_suppressed' => $emailSuppressed ? 1 : 1, // always suppress for backfill
                'payload_json' => null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Unique key collision = idempotent skip
        }
    }
}
