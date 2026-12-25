<?php

namespace App\Services\Sales;

use App\Database\SalesCrmSchemaInstaller;
use App\Models\Sales\SalesBaseModel;

/**
 * Persisted custom reports for Sales (and optional CRM builder saves). PHP 7.4.
 */
class SalesSavedReportService
{
    /** @var SalesBaseModel */
    protected $model;

    public function __construct()
    {
        $this->model = new SalesBaseModel();
        try {
            (new SalesCrmSchemaInstaller($this->model->db()))->ensureWorkspaceDashboardsSchema();
        } catch (\Throwable $e) {
        }
    }

    public function list(array $context, string $module = 'sales'): array
    {
        $module = $this->normModule($module);
        $items = array();
        $db = $this->model->db();
        if (!$db || !$this->model->tableExists('sales_saved_reports')) {
            return array('items' => array(), 'total' => 0);
        }
        $rows = $this->model->applyTenant($db->table('sales_saved_reports'), $context)
            ->where('module', $module)
            ->groupStart()
                ->where('user_id', $this->model->userId($context))
                ->orWhere('is_shared', 1)
            ->groupEnd()
            ->orderBy('updated_at', 'DESC')
            ->get()
            ->getResultArray();
        foreach ($rows as $row) {
            $items[] = $this->dto($row);
        }
        return array('items' => $items, 'total' => count($items));
    }

    public function get(array $context, int $id): array
    {
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Saved report not found.');
        }
        return $this->dto($row);
    }

    public function save(array $context, array $payload): array
    {
        $name = trim((string) ($payload['name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Report name is required.');
        }
        $module = $this->normModule((string) ($payload['module'] ?? 'sales'));
        $now = date('Y-m-d H:i:s');
        $data = array(
            'company_id' => max(1, $this->model->companyId($context)),
            'brand_id' => max(1, $this->model->brandId($context)),
            'user_id' => $this->model->userId($context),
            'module' => $module,
            'name' => $name,
            'description' => trim((string) ($payload['description'] ?? '')),
            'dataset' => trim((string) ($payload['dataset'] ?? $payload['report_key'] ?? 'Opportunities')),
            'viz' => trim((string) ($payload['viz'] ?? $payload['chart_type'] ?? 'Table')),
            'group_by' => trim((string) ($payload['group_by'] ?? $payload['group'] ?? 'None')),
            'columns_json' => json_encode($payload['columns'] ?? array()),
            'filters_json' => json_encode($payload['filters'] ?? array()),
            'is_shared' => 0,
            'updated_at' => $now,
        );
        $db = $this->model->db();
        if (!$db || !$this->model->tableExists('sales_saved_reports')) {
            throw new \RuntimeException('Saved reports table is not available.');
        }
        $id = (int) ($payload['id'] ?? 0);
        if ($id > 0) {
            $existing = $this->find($context, $id);
            if (!$existing) {
                throw new \InvalidArgumentException('Saved report not found.');
            }
            $db->table('sales_saved_reports')->where('id', $id)->update($data);
        } else {
            $data['created_at'] = $now;
            $db->table('sales_saved_reports')->insert($data);
            $id = (int) $db->insertID();
        }
        return $this->get($context, $id);
    }

    public function delete(array $context, int $id): array
    {
        $row = $this->find($context, $id);
        if (!$row) {
            throw new \InvalidArgumentException('Saved report not found.');
        }
        $this->model->db()->table('sales_saved_reports')->where('id', $id)->delete();
        return array('deleted' => true, 'id' => $id);
    }

    protected function find(array $context, int $id): ?array
    {
        if ($id <= 0 || !$this->model->tableExists('sales_saved_reports')) {
            return null;
        }
        $row = $this->model->applyTenant($this->model->db()->table('sales_saved_reports'), $context)
            ->where('id', $id)
            ->get()
            ->getRowArray();
        return $row ?: null;
    }

    public function run(array $context, int $id): array
    {
        $dto = $this->get($context, $id);
        $dataset = strtolower(trim((string) ($dto['dataset'] ?? '')));
        if (strtolower((string) ($dto['module'] ?? 'sales')) === 'crm') {
            $raw = $this->crmDatasetRows($context, $dataset);
        } else {
        $typeMap = array(
            'opportunities' => 'pipeline',
            'quotations' => 'quotations',
            'orders' => 'orders',
            'targets' => 'performance',
            'leads' => 'leads',
            'inquiries' => 'leads',
        );
        $type = $typeMap[$dataset] ?? 'pipeline';
        $raw = (new SalesReportService())->named($context, $type);
        if (!is_array($raw)) {
            $raw = array();
        }
        if ($type === 'performance' && isset($raw['kpis']) && is_array($raw['kpis'])) {
            $flat = array();
            foreach ($raw['kpis'] as $k => $v) {
                if (is_array($v)) {
                    continue;
                }
                $flat[] = array('metric' => (string) $k, 'value' => $v, 'amount' => is_numeric($v) ? (float) $v : 0);
            }
            $raw = $flat;
        }
        }
        $filters = is_array($dto['filters'] ?? null) ? $dto['filters'] : array();
        $filtered = array();
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (!$this->rowMatches($row, $filters)) {
                continue;
            }
            $filtered[] = $row;
        }
        $group = strtolower(trim((string) ($dto['group_by'] ?? 'None')));
        $grouped = array();
        $totalValue = 0.0;
        foreach ($filtered as $row) {
            $totalValue += (float) ($row['amount'] ?? $row['offer'] ?? $row['grand_total'] ?? $row['total'] ?? $row['value'] ?? 0);
        }
        if ($group !== '' && $group !== 'none') {
            $buckets = array();
            foreach ($filtered as $row) {
                $label = $this->groupValue($row, $group);
                if (!isset($buckets[$label])) {
                    $buckets[$label] = array('group' => $label, 'count' => 0, 'value' => 0.0);
                }
                $buckets[$label]['count']++;
                $buckets[$label]['value'] += (float) ($row['amount'] ?? $row['offer'] ?? $row['grand_total'] ?? $row['total'] ?? $row['value'] ?? 0);
            }
            $grouped = array_values($buckets);
        }
        $useGrouped = $grouped ? true : false;
        return array_merge($dto, array(
            'rows' => $useGrouped ? $grouped : array_slice($filtered, 0, 200),
            'grouped' => $grouped,
            'summary' => array(
                'records' => count($filtered),
                'groups' => count($grouped),
                'total_value' => $totalValue,
            ),
        ));
    }

    protected function crmDatasetRows(array $context, string $dataset): array
    {
        $out = array();
        $dataset = strtolower(trim($dataset));
        try {
            if ($dataset === 'activities') {
                if (!$this->model->tableExists('sales_activities')) {
                    return array();
                }
                $b = $this->model->applyTenant($this->model->db()->table('sales_activities'), $context);
                $rows = $b->orderBy('id', 'DESC')->limit(300)->get()->getResultArray();
                foreach ($rows as $r) {
                    $out[] = array(
                        'id' => (string) ($r['id'] ?? ''),
                        'name' => (string) ($r['subject'] ?? $r['name'] ?? 'Activity'),
                        'type' => (string) ($r['type'] ?? ''),
                        'owner' => $this->model->personLabel($r['owner_user_id'] ?? 0),
                        'status' => (string) ($r['status'] ?? ''),
                        'source' => (string) ($r['type'] ?? ''),
                        'territory' => '',
                        'stage' => (string) ($r['status'] ?? ''),
                        'product' => '',
                        'amount' => 0,
                    );
                }
                return $out;
            }
            if ($dataset === 'campaigns') {
                if ($this->model->tableExists('crm_campaigns')) {
                    $b = $this->model->applyTenant($this->model->db()->table('crm_campaigns'), $context);
                    $rows = $b->orderBy('id', 'DESC')->limit(200)->get()->getResultArray();
                    foreach ($rows as $r) {
                        $out[] = array(
                            'id' => (string) ($r['campaign_no'] ?? $r['id'] ?? ''),
                            'name' => (string) ($r['name'] ?? ''),
                            'source' => (string) ($r['channel'] ?? $r['source'] ?? ''),
                            'owner' => $this->model->personLabel($r['owner_user_id'] ?? 0),
                            'status' => (string) ($r['status'] ?? ''),
                            'territory' => (string) ($r['territory'] ?? ''),
                            'stage' => (string) ($r['status'] ?? ''),
                            'product' => '',
                            'amount' => (float) ($r['budget'] ?? $r['cost'] ?? 0),
                        );
                    }
                }
                return $out;
            }
            if ($dataset === 'opportunities') {
                if ($this->model->tableExists('crm_opportunities')) {
                    $b = $this->model->applyTenant($this->model->db()->table('crm_opportunities'), $context);
                    $rows = $b->orderBy('id', 'DESC')->limit(300)->get()->getResultArray();
                    foreach ($rows as $r) {
                        $out[] = array(
                            'id' => (string) ($r['opportunity_no'] ?? $r['id'] ?? ''),
                            'name' => (string) ($r['name'] ?? ''),
                            'company' => (string) ($r['account_name'] ?? $r['company'] ?? ''),
                            'source' => (string) ($r['source'] ?? ''),
                            'owner' => $this->model->personLabel($r['owner_user_id'] ?? 0),
                            'status' => (string) ($r['status'] ?? $r['stage'] ?? ''),
                            'stage' => (string) ($r['stage'] ?? $r['status'] ?? ''),
                            'territory' => (string) ($r['territory'] ?? ''),
                            'product' => (string) ($r['product'] ?? ''),
                            'amount' => (float) ($r['amount'] ?? $r['expected_value'] ?? 0),
                        );
                    }
                }
                return $out;
            }
            $leads = (new \App\Models\Crm\CrmLeadModel())->listCrmLeads($context, array());
            foreach ($leads as $r) {
                $out[] = array(
                    'id' => (string) ($r['lead_no'] ?? $r['id'] ?? ''),
                    'name' => (string) ($r['name'] ?? $r['contact'] ?? ''),
                    'company' => (string) ($r['company_name'] ?? $r['company'] ?? ''),
                    'source' => (string) ($r['source'] ?? ''),
                    'owner' => $this->model->personLabel($r['owner_user_id'] ?? 0),
                    'status' => (string) ($r['status'] ?? ''),
                    'stage' => (string) ($r['status'] ?? ''),
                    'territory' => (string) ($r['territory'] ?? ''),
                    'product' => (string) ($r['product_interest'] ?? $r['product'] ?? ''),
                    'score' => $r['lead_score'] ?? $r['score'] ?? '',
                    'amount' => (float) ($r['expected_value'] ?? $r['budget'] ?? 0),
                );
            }
        } catch (\Throwable $e) {
            return array();
        }
        return $out;
    }

    protected function rowMatches(array $row, array $filters): bool
    {
        $owner = trim((string) ($filters['owner'] ?? ''));
        if ($owner !== '' && strcasecmp($owner, 'All') !== 0) {
            $have = (string) ($row['owner'] ?? $row['salesperson'] ?? '');
            if (strcasecmp($have, $owner) !== 0) {
                return false;
            }
        }
        $territory = trim((string) ($filters['territory'] ?? ''));
        if ($territory !== '' && strcasecmp($territory, 'All') !== 0) {
            $have = (string) ($row['territory'] ?? $row['region'] ?? '');
            if ($have !== '' && strcasecmp($have, $territory) !== 0) {
                return false;
            }
        }
        return true;
    }

    protected function groupValue(array $row, string $group): string
    {
        $map = array(
            'owner' => array('owner', 'salesperson', 'owner_name'),
            'territory' => array('territory', 'region'),
            'source' => array('source'),
            'stage' => array('stage', 'status'),
            'product' => array('product', 'product_name'),
        );
        $keys = $map[$group] ?? array($group);
        foreach ($keys as $k) {
            $v = trim((string) ($row[$k] ?? ''));
            if ($v !== '') {
                return $v;
            }
        }
        return 'Unspecified';
    }

    protected function dto(array $row): array
    {
        $cols = json_decode((string) ($row['columns_json'] ?? ''), true);
        $filters = json_decode((string) ($row['filters_json'] ?? ''), true);
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'module' => (string) ($row['module'] ?? 'sales'),
            'dataset' => (string) ($row['dataset'] ?? ''),
            'report' => (string) ($row['dataset'] ?? ''),
            'report_key' => (string) ($row['dataset'] ?? ''),
            'viz' => (string) ($row['viz'] ?? 'Table'),
            'group_by' => (string) ($row['group_by'] ?? ''),
            'columns' => is_array($cols) ? $cols : array(),
            'filters' => is_array($filters) ? $filters : array(),
            'owner' => 'You',
            'last' => (string) ($row['updated_at'] ?? $row['created_at'] ?? ''),
            'widget_id' => 'report:' . (int) ($row['id'] ?? 0),
        );
    }

    protected function normModule(string $module): string
    {
        return strtolower(trim($module)) === 'crm' ? 'crm' : 'sales';
    }
}
