<?php

namespace Api\V1\Sales;

use App\Controllers\Sales\SalesBaseController;

use App\Services\Sales\SalesImportService;

class SalesImportApiController extends SalesBaseController
{
    public function template()
    {
        try {
            $module = (string) ($this->request->getGet('module') ?? 'inquiries');
            $svc = new SalesImportService();
            $csv = $svc->templateCsv($this->getSalesContext(), $module);
            $spec = $svc->spec($module);
            $name = preg_replace('/[^a-z0-9\-]+/i', '-', strtolower($spec['module'])) . '-import-template.csv';
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=utf-8')
                ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
                ->setBody("\xEF\xBB\xBF" . $csv);
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function meta()
    {
        try {
            $module = (string) ($this->request->getGet('module') ?? $this->salesPayload()['module'] ?? 'inquiries');
            $svc = new SalesImportService();
            $svc->assertCanImport($this->getSalesContext(), $module);
            $spec = $svc->spec($module);
            return $this->salesJsonSuccess(array(
                'module' => $spec['module'],
                'label' => $spec['label'],
                'fields' => $spec['fields'],
                'template' => $spec['template'],
            ));
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function preview()
    {
        try {
            return $this->salesJsonSuccess($this->run(false), 'Validation complete.');
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    public function commit()
    {
        try {
            $result = $this->run(true);
            $imported = (int) ($result['summary']['imported'] ?? 0);
            $message = $imported > 0 ? ($imported . ' row(s) imported.') : 'No rows were imported.';
            return $this->salesJsonSuccess($result, $message);
        } catch (\Throwable $e) {
            return $this->handleSalesException($e);
        }
    }

    protected function run(bool $commit): array
    {
        $svc = new SalesImportService();
        $payload = $this->salesPayload();
        $file = $this->request->getFile('file');
        if ($file && $file->isValid() && !$file->hasMoved()) {
            $parsed = $svc->parseUploadedFile($file->getTempName(), $file->getClientName());
            $payload['headers'] = $parsed['headers'];
            $payload['rows'] = $parsed['rows'];
            if (empty($payload['module'])) {
                $payload['module'] = (string) $this->request->getPost('module');
            }
            $map = $this->request->getPost('mapping');
            if (is_string($map) && $map !== '') {
                $decoded = json_decode($map, true);
                if (is_array($decoded)) {
                    $payload['mapping'] = $decoded;
                }
            }
        }
        return $commit ? $svc->commit($this->getSalesContext(), $payload) : $svc->preview($this->getSalesContext(), $payload);
    }
}
