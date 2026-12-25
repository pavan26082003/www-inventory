<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesReportService;
use App\Services\Sales\SalesSavedReportService;

class SalesReportsApiController extends SalesBaseController
{
    public function bundle()
    {
        try {
            return $this->salesJsonSuccess((new SalesReportService())->bundle($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function download($type = 'leads')
    {
        try {
            $this->accessExport();
            $rows = (new SalesReportService())->named($this->getSalesContext(), (string) $type);
            if (isset($rows[0]) && !is_array($rows[0])) {
                $rows = array($rows);
            }
            $filename = 'sales_' . preg_replace('/[^a-z0-9\-]+/i', '_', $type) . '_' . date('Ymd_His') . '.csv';
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=utf-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
                ->setBody($this->toCsv(is_array($rows) ? $rows : array()));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function savedList()
    {
        try {
            $module = strtolower((string) ($this->request->getGet('module') ?: 'sales'));
            return $this->salesJsonSuccess((new SalesSavedReportService())->list($this->getSalesContext(), $module));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function savedGet($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesSavedReportService())->get($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function savedCreate()
    {
        try {
            return $this->salesJsonSuccess((new SalesSavedReportService())->save($this->getSalesContext(), $this->salesPayload()), 'Report saved.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function savedRun($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesSavedReportService())->run($this->getSalesContext(), (int) $id));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function savedDelete($id = 0)
    {
        try {
            return $this->salesJsonSuccess((new SalesSavedReportService())->delete($this->getSalesContext(), (int) $id), 'Report deleted.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    protected function accessExport(): void
    {
        $access = new \App\Services\Sales\SalesAccessService();
        $access->assertCan($this->getSalesContext(), 'reports.export');
    }

    private function toCsv(array $rows): string
    {
        if (!$rows) {
            return "message\nNo records\n";
        }
        $first = $rows[0];
        if (!is_array($first)) {
            return "value\n" . $this->csvCell($first) . "\n";
        }
        $headers = array_keys($first);
        $lines = array(implode(',', array_map(array($this, 'csvCell'), $headers)));
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $line = array();
            foreach ($headers as $h) {
                $val = $row[$h] ?? '';
                if (is_array($val)) {
                    $val = json_encode($val);
                }
                $line[] = $this->csvCell($val);
            }
            $lines[] = implode(',', $line);
        }
        return implode("\n", $lines) . "\n";
    }

    private function csvCell($value): string
    {
        $s = str_replace('"', '""', (string) $value);
        return '"' . $s . '"';
    }
}
