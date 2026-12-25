<?php

namespace App\Models\finance;

use Config\Finance_Database;
use RuntimeException;

/**
 * FinancePostingRequestModel
 *
 * PHP 7.4 compatible finance-db model for finance_module_posting_requests.
 * This model is intentionally kept in app/Models/Finance/ and does not depend
 * on another module database/controller.
 */
class FinancePostingRequestModel
{
    /**
     * @var \CodeIgniter\Database\BaseConnection
     */
    protected $db;

    /**
     * @var string
     */
    protected $table = 'finance_module_posting_requests';

    public function __construct($db = null)
    {
        $this->db = $db ?: Finance_Database::ci();
    }

    public function table()
    {
        return $this->db->table($this->table);
    }


    public function status($companyId)
    {
        $companyId = (int) $companyId;

        $totals = array(
            'pending' => 0,
            'approved' => 0,
            'posted' => 0,
            'rejected' => 0,
            'failed' => 0,
            'total' => 0,
        );

        $rows = $this->table()
            ->select('status, COUNT(*) AS count_rows')
            ->where('company_id', $companyId)
            ->groupBy('status')
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $status = strtolower((string) ($row['status'] ?? ''));
            $count = (int) ($row['count_rows'] ?? 0);
            if (!array_key_exists($status, $totals)) {
                $totals[$status] = 0;
            }
            $totals[$status] += $count;
            $totals['total'] += $count;
        }

        return $totals;
    }

    public function findById($id)
    {
        return $this->table()
            ->where('id', (int) $id)
            ->get()
            ->getRowArray();
    }

    public function findBySyncKey($sourceModule, $syncKey, $companyId = null)
    {
        if ($syncKey === null || $syncKey === '') {
            return null;
        }

        $builder = $this->table()
            ->where('source_module', (string) $sourceModule)
            ->where('sync_key', (string) $syncKey);

        if ($companyId !== null && (int) $companyId > 0) {
            $builder->where('company_id', (int) $companyId);
        }

        return $builder->get()->getRowArray();
    }

    public function createRequest(array $data)
    {
        $now = date('Y-m-d H:i:s');

        $insert = array(
            'company_id'      => isset($data['company_id']) ? (int) $data['company_id'] : 1,
            'branch_id'       => isset($data['branch_id']) && $data['branch_id'] !== '' ? (int) $data['branch_id'] : null,
            'source_module'   => isset($data['source_module']) ? (string) $data['source_module'] : '',
            'api_source_url'  => isset($data['api_source_url']) ? (string) $data['api_source_url'] : null,
            'source_table'    => isset($data['source_table']) ? (string) $data['source_table'] : null,
            'source_id'       => isset($data['source_id']) && $data['source_id'] !== '' ? (int) $data['source_id'] : null,
            'source_ref_no'   => isset($data['source_ref_no']) ? (string) $data['source_ref_no'] : null,
            'sync_key'        => isset($data['sync_key']) ? (string) $data['sync_key'] : null,
            'sync_hash'       => isset($data['sync_hash']) ? (string) $data['sync_hash'] : null,
            'last_synced_at'  => isset($data['last_synced_at']) ? (string) $data['last_synced_at'] : $now,
            'event_type'      => isset($data['event_type']) ? (string) $data['event_type'] : '',
            'event_date'      => isset($data['event_date']) ? (string) $data['event_date'] : date('Y-m-d'),
            'amount'          => isset($data['amount']) ? round((float) $data['amount'], 2) : 0.00,
            'tax_amount'      => isset($data['tax_amount']) ? round((float) $data['tax_amount'], 2) : 0.00,
            'total_amount'    => isset($data['total_amount']) ? round((float) $data['total_amount'], 2) : 0.00,
            'party_type'      => isset($data['party_type']) ? (string) $data['party_type'] : null,
            'party_id'        => isset($data['party_id']) && $data['party_id'] !== '' ? (int) $data['party_id'] : null,
            'party_name'      => isset($data['party_name']) ? (string) $data['party_name'] : null,
            'status'          => isset($data['status']) ? (string) $data['status'] : 'pending',
            'voucher_id'      => isset($data['voucher_id']) && $data['voucher_id'] !== '' ? (int) $data['voucher_id'] : null,
            'voucher_no'      => isset($data['voucher_no']) ? (string) $data['voucher_no'] : null,
            'payload_json'    => isset($data['payload_json']) ? (string) $data['payload_json'] : (isset($data['payload']) ? json_encode($data['payload']) : null),
            'error_message'   => isset($data['error_message']) ? (string) $data['error_message'] : null,
            'requested_by'    => isset($data['requested_by']) && $data['requested_by'] !== '' ? (int) $data['requested_by'] : null,
            'approved_by'     => isset($data['approved_by']) && $data['approved_by'] !== '' ? (int) $data['approved_by'] : null,
            'posted_by'       => isset($data['posted_by']) && $data['posted_by'] !== '' ? (int) $data['posted_by'] : null,
            'requested_at'    => isset($data['requested_at']) ? (string) $data['requested_at'] : $now,
            'approved_at'     => isset($data['approved_at']) ? (string) $data['approved_at'] : null,
            'posted_at'       => isset($data['posted_at']) ? (string) $data['posted_at'] : null,
            'created_at'      => isset($data['created_at']) ? (string) $data['created_at'] : $now,
            'updated_at'      => isset($data['updated_at']) ? (string) $data['updated_at'] : $now,
        );

        if ($insert['source_module'] === '') {
            throw new RuntimeException('source_module is required.');
        }

        if ($insert['event_type'] === '') {
            throw new RuntimeException('event_type is required.');
        }

        $this->table()->insert($insert);

        return (int) $this->db->insertID();
    }

    public function createIfNotExists(array $data)
    {
        $sourceModule = isset($data['source_module']) ? (string) $data['source_module'] : '';
        $syncKey = isset($data['sync_key']) ? (string) $data['sync_key'] : '';

        if ($sourceModule !== '' && $syncKey !== '') {
            $existing = $this->findBySyncKey($sourceModule, $syncKey, isset($data['company_id']) ? (int) $data['company_id'] : null);

            if ($existing) {
                return array(
                    'created' => false,
                    'id' => (int) $existing['id'],
                    'row' => $existing,
                );
            }
        }

        $id = $this->createRequest($data);

        return array(
            'created' => true,
            'id' => $id,
            'row' => $this->findById($id),
        );
    }

    public function listRequests(array $filters = array(), $limit = 50, $offset = 0)
    {
        $builder = $this->table();

        if (!empty($filters['company_id'])) {
            $builder->where('company_id', (int) $filters['company_id']);
        }

        if (!empty($filters['source_module'])) {
            $builder->where('source_module', (string) $filters['source_module']);
        }

        if (!empty($filters['status'])) {
            $builder->where('status', (string) $filters['status']);
        }

        if (!empty($filters['event_type'])) {
            $builder->where('event_type', (string) $filters['event_type']);
        }

        if (!empty($filters['date_from'])) {
            $builder->where('event_date >=', (string) $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $builder->where('event_date <=', (string) $filters['date_to']);
        }

        return $builder
            ->orderBy('id', 'DESC')
            ->limit((int) $limit, (int) $offset)
            ->get()
            ->getResultArray();
    }

    public function markApproved($id, $approvedBy = null)
    {
        return $this->updateRequest((int) $id, array(
            'status' => 'approved',
            'approved_by' => $approvedBy !== null ? (int) $approvedBy : null,
            'approved_at' => date('Y-m-d H:i:s'),
            'error_message' => null,
        ));
    }

    public function markPosted($id, $voucherId, $voucherNo, $postedBy = null)
    {
        return $this->updateRequest((int) $id, array(
            'status' => 'posted',
            'voucher_id' => (int) $voucherId,
            'voucher_no' => (string) $voucherNo,
            'posted_by' => $postedBy !== null ? (int) $postedBy : null,
            'posted_at' => date('Y-m-d H:i:s'),
            'error_message' => null,
        ));
    }

    public function markFailed($id, $message)
    {
        return $this->updateRequest((int) $id, array(
            'status' => 'failed',
            'error_message' => (string) $message,
        ));
    }

    public function markRejected($id, $message = null)
    {
        return $this->updateRequest((int) $id, array(
            'status' => 'rejected',
            'error_message' => $message !== null ? (string) $message : null,
        ));
    }


    public function isPayableEvent($eventType)
    {
        $eventType = strtolower(trim((string) $eventType));
        return in_array($eventType, array(
            'procurement_vendor_invoice_approved',
            'procurement_vendor_invoice',
            'vendor_invoice',
            'purchase_invoice',
            'vendor_payment',
            'procurement_advance_payment',
            'payroll_payment',
            'salary_disbursement',
            'tax_payment_due',
            'tax_payment',
            'refund_to_customer',
            'customer_refund',
            'asset_purchase_payment',
            'loan_emi_payment',
            'payment'
        ), true);
    }

    public function findLatestBankPayment($postingRequestId)
    {
        if (!$this->db->tableExists('finance_bank_payment_requests')) {
            return null;
        }

        return $this->db->table('finance_bank_payment_requests')
            ->where('posting_request_id', (int) $postingRequestId)
            ->where('status !=', 'cancelled')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
    }

    public function updateRequest($id, array $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');

        return $this->table()
            ->where('id', (int) $id)
            ->update($data);
    }
}
