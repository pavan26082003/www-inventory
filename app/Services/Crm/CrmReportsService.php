<?php

namespace App\Services\Crm;

use App\Models\Crm\CrmReportModel;
use App\Services\Sales\SalesAccessService;

/**
 * CRM report runner — registry dispatch, saved reports, CSV export (Phase 5).
 */
class CrmReportsService
{
    /** @var SalesAccessService */
    protected $access;

    public function __construct()
    {
        $this->access = new SalesAccessService();
        try {
            (new \App\Database\SalesCrmSchemaInstaller())->ensureWorkspaceDashboardsSchema();
        } catch (\Throwable $e) {
        }
    }

    public function catalog(array $context): array
    {
        $this->assertView($context);
        return CrmReportRegistry::catalog();
    }

    public function run(array $context, string $reportKey, array $rawFilters = array()): array
    {
        $this->assertView($context);
        $def = CrmReportRegistry::get($reportKey);
        if (!$def) {
            throw new \InvalidArgumentException('Unknown report: ' . $reportKey);
        }
        $filters = CrmReportFilterHelper::normalize(array_merge($def['defaults'] ?? array(), $rawFilters));
        $handler = $def['handler'];
        $method = $def['method'];
        $svc = $this->handler($handler);
        if (!method_exists($svc, $method)) {
            throw new \RuntimeException('Report handler missing method: ' . $method);
        }
        $result = $svc->{$method}($context, $filters);
        return array(
            'report_key' => $reportKey,
            'title' => $def['title'],
            'category' => $def['category'],
            'description' => $def['description'],
            'filters' => $filters,
            'summary' => $result['summary'] ?? array(),
            'rows' => $result['rows'] ?? array(),
            'charts' => $result['charts'] ?? array(),
            'pagination' => $result['pagination'] ?? array(
                'page' => $filters['page'],
                'per_page' => $filters['per_page'],
                'total' => count($result['rows'] ?? array()),
                'total_pages' => 1,
            ),
        );
    }

    public function exportCsv(array $context, string $reportKey, array $rawFilters = array()): array
    {
        $this->assertExport($context);
        $rawFilters['page'] = 1;
        $rawFilters['per_page'] = 100;
        // Multi-page gather (cap)
        $allRows = array();
        $page = 1;
        $summary = array();
        $title = $reportKey;
        do {
            $rawFilters['page'] = $page;
            $data = $this->run($context, $reportKey, $rawFilters);
            $title = $data['title'] ?? $title;
            $summary = $data['summary'] ?? $summary;
            $chunk = $data['rows'] ?? array();
            $allRows = array_merge($allRows, $chunk);
            $totalPages = (int) ($data['pagination']['total_pages'] ?? 1);
            $page++;
        } while ($page <= $totalPages && $page <= 40 && count($chunk) > 0);

        $csv = $this->toCsv($allRows);
        return array(
            'filename' => preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($title)) . '-' . date('Ymd') . '.csv',
            'content_type' => 'text/csv; charset=UTF-8',
            'body' => $csv,
            'row_count' => count($allRows),
            'summary' => $summary,
        );
    }

    public function listSaved(array $context): array
    {
        $this->assertView($context);
        $items = (new CrmReportModel())->listByModule($context, 'crm');
        $out = array();
        foreach ($items as $row) {
            if (!$this->canSeeSaved($context, $row)) {
                continue;
            }
            $out[] = $this->savedDto($row);
        }
        return array('items' => $out, 'total' => count($out));
    }

    public function save(array $context, array $payload): array
    {
        $this->assertView($context);
        $name = trim((string) ($payload['name'] ?? ''));
        $key = trim((string) ($payload['report_key'] ?? ''));
        if ($name === '' || $key === '') {
            throw new \InvalidArgumentException('name and report_key are required.');
        }
        if (!CrmReportRegistry::get($key)) {
            throw new \InvalidArgumentException('Unknown report_key.');
        }
        $model = new CrmReportModel();
        $data = array(
            'module_key' => 'crm',
            'name' => $name,
            'report_key' => $key,
            'description' => trim((string) ($payload['description'] ?? '')),
            'owner_user_id' => (int) ($context['user_id'] ?? 0),
            'is_favorite' => !empty($payload['is_favorite']) ? 1 : 0,
            'is_shared' => 0,
            'filters_json' => json_encode($payload['filters'] ?? array()),
            'columns_json' => json_encode($payload['columns'] ?? array()),
            'chart_type' => trim((string) ($payload['chart_type'] ?? '')),
        );
        $safe = array();
        $db = $model->db();
        foreach ($data as $col => $val) {
            try {
                if ($db && $db->tableExists('crm_saved_reports') && $db->fieldExists($col, 'crm_saved_reports')) {
                    $safe[$col] = $val;
                }
            } catch (\Throwable $e) {
            }
        }
        if (!$safe) {
            $safe = $data;
        }
        $id = $model->insertRow($context, $safe);
        return $this->getSaved($context, $id);
    }

    public function updateSaved(array $context, int $id, array $payload): array
    {
        $this->assertView($context);
        $model = new CrmReportModel();
        $row = $model->findById($context, $id);
        if (!$row || !$this->canSeeSaved($context, $row)) {
            throw new \InvalidArgumentException('Saved report not found.');
        }
        if ((int) ($row['owner_user_id'] ?? 0) !== (int) ($context['user_id'] ?? 0) && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed to update this saved report.', 403);
        }
        $data = array();
        if (isset($payload['name'])) {
            $data['name'] = trim((string) $payload['name']);
        }
        if (isset($payload['filters'])) {
            $data['filters_json'] = json_encode($payload['filters']);
        }
        if (isset($payload['columns'])) {
            $data['columns_json'] = json_encode($payload['columns']);
        }
        if (array_key_exists('is_favorite', $payload)) {
            $data['is_favorite'] = !empty($payload['is_favorite']) ? 1 : 0;
        }
        if ($data) {
            $model->updateRow($context, $id, $data);
        }
        return $this->getSaved($context, $id);
    }

    public function deleteSaved(array $context, int $id): array
    {
        $this->assertView($context);
        $model = new CrmReportModel();
        $row = $model->findById($context, $id);
        if (!$row || !$this->canSeeSaved($context, $row)) {
            throw new \InvalidArgumentException('Saved report not found.');
        }
        if ((int) ($row['owner_user_id'] ?? 0) !== (int) ($context['user_id'] ?? 0) && empty($context['is_admin'])) {
            throw new \RuntimeException('Not allowed to delete this saved report.', 403);
        }
        if ($model->db()->fieldExists('deleted_at', 'crm_saved_reports')) {
            $model->updateRow($context, $id, array('deleted_at' => date('Y-m-d H:i:s')));
        } else {
            $model->db()->table('crm_saved_reports')->where('id', $id)->delete();
        }
        return array('deleted' => true, 'id' => $id);
    }

    public function getSaved(array $context, int $id): array
    {
        $row = (new CrmReportModel())->findById($context, $id);
        if (!$row || !$this->canSeeSaved($context, $row)) {
            throw new \InvalidArgumentException('Saved report not found.');
        }
        return $this->savedDto($row);
    }

    protected function handler(string $name)
    {
        switch ($name) {
            case 'leads':
                return new CrmLeadReportsService();
            case 'opportunities':
                return new CrmOpportunityReportsService();
            case 'activities':
                return new CrmActivityReportsService();
            case 'marketing':
                return new CrmMarketingReportsService();
            case 'handoffs':
                return new CrmHandoffReportsService();
            case 'accounts':
                return new CrmAccountReportsService();
            default:
                throw new \InvalidArgumentException('Unknown report handler.');
        }
    }

    protected function assertView(array $context): void
    {
        if (!$this->access->can($context, 'reports.view') && !$this->access->can($context, 'crm.view') && empty($context['is_admin'])) {
            // Allow CRM module users who can view leads
            if (!$this->access->can($context, 'leads.view')) {
                throw new \RuntimeException('Not allowed: reports.view', 403);
            }
        }
    }

    protected function assertExport(array $context): void
    {
        if (!$this->access->can($context, 'reports.export') && !$this->access->can($context, 'reports.view') && empty($context['is_admin'])) {
            if (!$this->access->can($context, 'leads.view')) {
                throw new \RuntimeException('Not allowed: reports.export', 403);
            }
        }
    }

    protected function canSeeSaved(array $context, array $row): bool
    {
        if (!empty($row['deleted_at'])) {
            return false;
        }
        $uid = (int) ($context['user_id'] ?? 0);
        if (!empty($context['is_admin'])) {
            return true;
        }
        return (int) ($row['owner_user_id'] ?? 0) === $uid || !empty($row['is_shared']);
    }

    protected function savedDto(array $row): array
    {
        return array(
            'id' => (int) ($row['id'] ?? 0),
            'name' => (string) ($row['name'] ?? ''),
            'report_key' => (string) ($row['report_key'] ?? ''),
            'description' => (string) ($row['description'] ?? ''),
            'is_favorite' => !empty($row['is_favorite']),
            'is_shared' => false,
            'visibility' => 'private',
            'filters' => json_decode((string) ($row['filters_json'] ?? '{}'), true) ?: array(),
            'columns' => json_decode((string) ($row['columns_json'] ?? '[]'), true) ?: array(),
            'owner_user_id' => (int) ($row['owner_user_id'] ?? 0),
            'created_at' => (string) ($row['created_at'] ?? ''),
            'updated_at' => (string) ($row['updated_at'] ?? ''),
        );
    }

    protected function toCsv(array $rows): string
    {
        if (!$rows) {
            return "message\nNo rows\n";
        }
        $headers = array_keys($rows[0]);
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, $headers);
        foreach ($rows as $row) {
            $line = array();
            foreach ($headers as $h) {
                $v = $row[$h] ?? '';
                if (is_array($v) || is_object($v)) {
                    $v = json_encode($v);
                }
                $line[] = $v;
            }
            fputcsv($fh, $line);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);
        return $csv !== false ? $csv : '';
    }
}
