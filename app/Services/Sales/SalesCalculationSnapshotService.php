<?php

namespace App\Services\Sales;

use App\Models\Sales\SalesBaseModel;

/**
 * Stores the calculation that produced a quotation total.
 * Customer responses never receive the internal costing block.
 * PHP 7.4 compatible.
 */
class SalesCalculationSnapshotService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
    }

    public function ready()
    {
        return $this->model->tableExists('sales_cpq_snapshots');
    }

    /**
     * @param array<string,mixed> $snapshot
     */
    public function store(array $context, $quoteId, array $snapshot, $versionId = 0)
    {
        $quoteId = (int) $quoteId;
        if ($quoteId <= 0 || !$this->ready()) {
            return 0;
        }
        $json = json_encode($this->internal($snapshot));
        $row = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'quote_id' => $quoteId,
            'quote_version_id' => (int) $versionId > 0 ? (int) $versionId : null,
            'audience' => 'internal',
            'snapshot_json' => $json !== false ? $json : '{}',
            'formula_versions_json' => json_encode((array) ($snapshot['formula_versions'] ?? array())),
            'total_amount' => number_format((float) ($snapshot['total_amount'] ?? 0), 2, '.', ''),
            'created_by' => $this->model->userId($context),
            'created_at' => date('Y-m-d H:i:s'),
        );
        $this->model->db()->table('sales_cpq_snapshots')->insert($row);
        return (int) $this->model->db()->insertID();
    }

    /**
     * Every calculation stored for this quotation, oldest first.
     * Customer audience receives only commercial steps.
     *
     * @return array<int,array<string,mixed>>
     */
    public function forQuote(array $context, $quoteId, $audience = 'staff')
    {
        $quoteId = (int) $quoteId;
        if ($quoteId <= 0 || !$this->ready()) {
            return array();
        }
        $builder = $this->model->db()->table('sales_cpq_snapshots')->where('quote_id', $quoteId);
        $this->model->applyTenant($builder, $context);
        $rows = $builder->orderBy('id', 'ASC')->get()->getResultArray();
        $out = array();
        foreach ($rows as $row) {
            $decoded = json_decode((string) ($row['snapshot_json'] ?? ''), true);
            if (!is_array($decoded)) {
                $decoded = array();
            }
            $decoded['id'] = (int) $row['id'];
            $decoded['total_amount'] = (float) ($row['total_amount'] ?? ($decoded['total_amount'] ?? 0));
            if ($audience !== 'staff') {
                $decoded = $this->customer($decoded);
            }
            $out[] = $decoded;
        }
        return $out;
    }

    /**
     * @return array<string,mixed>|null
     */
    public function latest(array $context, $quoteId, $audience = 'staff')
    {
        $quoteId = (int) $quoteId;
        if ($quoteId <= 0 || !$this->ready()) {
            return null;
        }
        $builder = $this->model->db()->table('sales_cpq_snapshots')->where('quote_id', $quoteId);
        $this->model->applyTenant($builder, $context);
        $row = $builder->orderBy('id', 'DESC')->get(1)->getRowArray();
        if (!$row) {
            return null;
        }
        $decoded = json_decode((string) ($row['snapshot_json'] ?? ''), true);
        if (!is_array($decoded)) {
            $decoded = array();
        }
        $decoded['id'] = (int) $row['id'];
        $decoded['total_amount'] = (float) ($row['total_amount'] ?? ($decoded['total_amount'] ?? 0));
        if ($audience !== 'staff') {
            return $this->customer($decoded);
        }
        return $decoded;
    }

    /**
     * @param array<string,mixed> $snapshot
     * @return array<string,mixed>
     */
    public function customer(array $snapshot)
    {
        $keep = array();
        foreach ((array) ($snapshot['customer_steps'] ?? $snapshot['steps'] ?? array()) as $step) {
            if (!is_array($step) || !empty($step['internal'])) {
                continue;
            }
            $keep[] = array(
                'label' => (string) ($step['label'] ?? ''),
                'amount' => (float) ($step['amount'] ?? 0),
            );
        }
        return array(
            'total_amount' => (float) ($snapshot['total_amount'] ?? 0),
            'steps' => $keep,
        );
    }

    /**
     * @param array<string,mixed> $snapshot
     * @return array<string,mixed>
     */
    protected function internal(array $snapshot)
    {
        unset($snapshot['supplier_notes']);
        return $snapshot;
    }
}
