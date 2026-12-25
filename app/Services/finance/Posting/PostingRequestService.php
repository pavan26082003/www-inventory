<?php

namespace App\Services\Finance\Posting;

use App\Models\Finance\FinanceStore;
use App\Services\Finance\Accounting\AccountingEngine;
use App\Services\Finance\FinanceException;
use App\Services\Finance\Operations\DocumentService;

class PostingRequestService
{
    /** @var FinanceStore */
    protected $store;

    public function __construct(FinanceStore $store = null)
    {
        $this->store = $store ?: new FinanceStore();
    }

    public function listRequests(array $context, $status = '')
    {
        $sql = 'SELECT * FROM fin_posting_requests WHERE company_id = ?';
        $types = 'i';
        $params = array((int) $context['company_id']);
        if ($status !== '') {
            $sql .= ' AND status = ?';
            $types .= 's';
            $params[] = $status;
        }
        $sql .= ' ORDER BY id DESC LIMIT 200';
        return $this->store->all($sql, $types, $params);
    }

    public function accept(array $context, array $input)
    {
        $module = trim((string) ($input['source_module'] ?? ''));
        $docType = trim((string) ($input['source_document_type'] ?? ''));
        $sourceId = trim((string) ($input['source_transaction_id'] ?? ''));
        if ($module === '' || $docType === '' || $sourceId === '') {
            throw new FinanceException('Source module, document type, and transaction id are required.');
        }
        $companyId = (int) $context['company_id'];
        $existing = $this->store->one(
            'SELECT * FROM fin_posting_requests WHERE company_id = ? AND source_module = ? AND source_document_type = ? AND source_transaction_id = ? LIMIT 1',
            'isss',
            array($companyId, $module, $docType, $sourceId)
        );
        if ($existing && (string) $existing['status'] === 'posted' && !empty($existing['voucher_id'])) {
            return $existing;
        }
        $now = $this->store->now();
        $payload = json_encode($input);
        if (!$existing) {
            $created = $this->store->exec(
                'INSERT INTO fin_posting_requests (company_id, branch_id, source_module, source_document_type, source_transaction_id, source_reference, payload_json, status, created_by, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'isssssssiss',
                array(
                    $companyId,
                    trim((string) ($input['branch_id'] ?? '')),
                    $module,
                    $docType,
                    $sourceId,
                    trim((string) ($input['source_reference'] ?? '')),
                    $payload,
                    'pending_validation',
                    (int) ($context['user_id'] ?? 0),
                    $now,
                    $now,
                )
            );
            $requestId = (int) $created['id'];
        } else {
            $requestId = (int) $existing['id'];
            $this->store->exec(
                'UPDATE fin_posting_requests SET payload_json = ?, updated_at = ? WHERE id = ? AND status <> ?',
                'ssis',
                array($payload, $now, $requestId, 'posted')
            );
        }
        if (!empty($input['post_now'])) {
            return $this->post($context, $requestId);
        }
        return $this->store->one('SELECT * FROM fin_posting_requests WHERE id = ?', 'i', array($requestId));
    }

    public function post(array $context, $requestId)
    {
        $row = $this->store->one(
            'SELECT * FROM fin_posting_requests WHERE company_id = ? AND id = ? LIMIT 1',
            'ii',
            array((int) $context['company_id'], (int) $requestId)
        );
        if (!$row) {
            throw new FinanceException('Posting request was not found.', 404);
        }
        if ((string) $row['status'] === 'posted' && !empty($row['voucher_id'])) {
            return $row;
        }
        $payload = json_decode((string) $row['payload_json'], true);
        if (!is_array($payload)) {
            $this->fail($row, 'Posting request payload is not readable.');
            throw new FinanceException('Posting request payload is not readable.');
        }
        try {
            $payload['idempotency_key'] = 'posting:' . (int) $row['id'];
            $payload['source_module'] = (string) $row['source_module'];
            $payload['source_type'] = (string) $row['source_document_type'];
            $payload['source_id'] = (string) $row['source_transaction_id'];
            $payload['branch_id'] = (string) ($payload['branch_id'] ?? $row['branch_id']);
            $payload['date'] = (string) ($payload['date'] ?? ($payload['transaction_date'] ?? date('Y-m-d')));
            $voucher = (new AccountingEngine($this->store))->post($context, $payload);
            (new DocumentService($this->store))->reflectPostedVoucher($context, $voucher);
            $this->store->exec(
                'UPDATE fin_posting_requests SET status = ?, voucher_id = ?, error_message = ?, updated_at = ? WHERE id = ?',
                'sissi',
                array('posted', (int) $voucher['id'], '', $this->store->now(), (int) $row['id'])
            );
        } catch (FinanceException $e) {
            $this->fail($row, $e->getMessage());
            throw $e;
        }
        return $this->store->one('SELECT * FROM fin_posting_requests WHERE id = ?', 'i', array((int) $row['id']));
    }

    protected function fail(array $row, $message)
    {
        $this->store->exec(
            'UPDATE fin_posting_requests SET status = ?, error_message = ?, updated_at = ? WHERE id = ? AND status <> ?',
            'sssis',
            array('failed', substr((string) $message, 0, 500), $this->store->now(), (int) $row['id'], 'posted')
        );
    }
}
