<?php

namespace App\Services\Crm;

use App\Models\Sales\SalesBaseModel;

/**
 * CRM requirements linked to lead / contact / account / opportunity.
 */
class CrmRequirementService
{
    /** @var SalesBaseModel */
    protected $dbModel;

    public function __construct()
    {
        $this->dbModel = new SalesBaseModel();
    }

    public function listFor(array $context, array $filters = array()): array
    {
        if (!$this->dbModel->tableExists('crm_requirements')) {
            return array('items' => array());
        }
        $b = $this->dbModel->db()->table('crm_requirements');
        $this->dbModel->applyTenant($b, $context);
        if ($this->dbModel->db()->fieldExists('deleted_at', 'crm_requirements')) {
            $b->where('deleted_at IS NULL', null, false);
        }
        foreach (array('lead_id', 'contact_id', 'account_id', 'opportunity_id') as $col) {
            if (!empty($filters[$col])) {
                $b->where($col, (int) $filters[$col]);
            }
        }
        $b->orderBy('id', 'DESC')->limit(100);
        return array('items' => $b->get()->getResultArray());
    }

    public function save(array $context, array $payload, int $id = 0): array
    {
        if (!$this->dbModel->tableExists('crm_requirements')) {
            throw new \RuntimeException('Requirements table is not installed.');
        }
        $summary = trim((string) ($payload['summary'] ?? $payload['requirement'] ?? ''));
        if ($summary === '') {
            throw new \InvalidArgumentException('Requirement summary is required.');
        }
        $data = array(
            'lead_id' => (int) ($payload['lead_id'] ?? 0) ?: null,
            'contact_id' => (int) ($payload['contact_id'] ?? 0) ?: null,
            'account_id' => (int) ($payload['account_id'] ?? 0) ?: null,
            'opportunity_id' => (int) ($payload['opportunity_id'] ?? 0) ?: null,
            'summary' => $summary,
            'product_service' => (string) ($payload['product_service'] ?? $payload['product'] ?? ''),
            'quantity' => isset($payload['quantity']) ? (float) $payload['quantity'] : null,
            'technical_requirements' => (string) ($payload['technical_requirements'] ?? ''),
            'business_requirements' => (string) ($payload['business_requirements'] ?? ''),
            'use_case' => (string) ($payload['use_case'] ?? $payload['application'] ?? ''),
            'budget' => isset($payload['budget']) ? (float) $payload['budget'] : null,
            'timeline' => (string) ($payload['timeline'] ?? ($payload['purchase_timeline'] ?? '')),
            'delivery_location' => (string) ($payload['delivery_location'] ?? ''),
            'expected_purchase_date' => (string) ($payload['expected_purchase_date'] ?? ($payload['purchase'] ?? '')),
            'notes' => (string) ($payload['notes'] ?? ''),
            'updated_by' => $this->dbModel->userId($context),
        );
        if ($data['expected_purchase_date'] === '') {
            unset($data['expected_purchase_date']);
        }
        $data = $this->onlyExisting($data);
        if ($id > 0) {
            $b = $this->dbModel->db()->table('crm_requirements');
            $this->dbModel->applyTenant($b, $context);
            $b->where('id', $id)->update($data);
            return $this->find($context, $id);
        }
        $data['company_id'] = $this->dbModel->companyId($context);
        $data['brand_id'] = $this->dbModel->brandId($context);
        $data['owner_user_id'] = $this->dbModel->userId($context);
        $data['created_by'] = $this->dbModel->userId($context);
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->dbModel->db()->table('crm_requirements')->insert($data);
        return $this->find($context, (int) $this->dbModel->db()->insertID());
    }

    public function find(array $context, int $id): array
    {
        $b = $this->dbModel->db()->table('crm_requirements');
        $this->dbModel->applyTenant($b, $context);
        $row = $b->where('id', $id)->get()->getRowArray();
        if (!$row) {
            throw new \InvalidArgumentException('Requirement not found.');
        }
        return $row;
    }

    protected function onlyExisting(array $row): array
    {
        $out = array();
        foreach ($row as $key => $value) {
            try {
                if ($this->dbModel->db()->fieldExists($key, 'crm_requirements')) {
                    $out[$key] = $value;
                }
            } catch (\Throwable $e) {
            }
        }
        return $out;
    }
}
