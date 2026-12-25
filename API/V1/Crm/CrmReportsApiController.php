<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmReportsService;

class CrmReportsApiController extends CrmBaseController
{
    public function catalog()
    {
        try {
            return $this->crmJsonSuccess((new CrmReportsService())->catalog($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    /** Saved reports list (legacy index). */
    public function index()
    {
        try {
            return $this->crmJsonSuccess((new CrmReportsService())->listSaved($this->getSalesContext()));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function run($reportKey = '')
    {
        try {
            $filters = array_merge($this->crmFilters(), $this->crmPayload());
            // Expand filter keys from GET
            foreach (array('period', 'date_from', 'date_to', 'owner_user_id', 'territory', 'source', 'campaign_id', 'product', 'group_by', 'attribution_view', 'sort', 'dir', 'date_by') as $k) {
                $v = $this->request->getGet($k);
                if ($v !== null && $v !== '') {
                    $filters[$k] = $v;
                }
            }
            $data = (new CrmReportsService())->run($this->getSalesContext(), (string) $reportKey, $filters);
            return $this->crmJsonSuccess($data);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function export($reportKey = '')
    {
        try {
            $filters = array_merge($this->crmFilters(), $this->crmPayload());
            foreach (array('period', 'date_from', 'date_to', 'owner_user_id', 'territory', 'source', 'campaign_id', 'product', 'group_by', 'sort', 'dir') as $k) {
                $v = $this->request->getGet($k);
                if ($v !== null && $v !== '') {
                    $filters[$k] = $v;
                }
            }
            $format = strtolower((string) ($this->request->getGet('format') ?: ($filters['format'] ?? 'csv')));
            if ($format !== 'csv') {
                return $this->crmJsonError('Only CSV export is supported in this phase. Excel/PDF remain residual.', 422);
            }
            $file = (new CrmReportsService())->exportCsv($this->getSalesContext(), (string) $reportKey, $filters);
            return $this->response
                ->setHeader('Content-Type', $file['content_type'])
                ->setHeader('Content-Disposition', 'attachment; filename="' . $file['filename'] . '"')
                ->setBody($file['body']);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $dto = (new CrmReportsService())->save($this->getSalesContext(), $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Report saved.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function savedUpdate($id = 0)
    {
        try {
            $dto = (new CrmReportsService())->updateSaved($this->getSalesContext(), (int) $id, $this->crmPayload());
            return $this->crmJsonSuccess($dto, 'Saved report updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function savedDelete($id = 0)
    {
        try {
            $dto = (new CrmReportsService())->deleteSaved($this->getSalesContext(), (int) $id);
            return $this->crmJsonSuccess($dto, 'Saved report deleted.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
