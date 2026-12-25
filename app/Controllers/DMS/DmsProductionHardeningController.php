<?php

namespace App\Controllers\Dms;

use App\Models\Dms\DmsProductionHardeningModel;

/**
 * Step 21 — Production Hardening / Final QA / Integration Readiness.
 * PHP 7.4.33 compatible.
 */
class DmsProductionHardeningController extends DmsBaseController
{
    /** @var DmsProductionHardeningModel */
    protected $productionModel;

    public function __construct()
    {
        $this->productionModel = new DmsProductionHardeningModel();
    }

    public function data()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('dms.production_qa.view', 'View Production QA Center')) { return $deny; }
            return $this->jsonSuccess($this->productionModel->getCenterData());
        });
    }

    public function runSmokeTests()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('dms.production_qa.run_tests', 'Run Production Smoke Tests')) { return $deny; }
            return $this->respondModelResult($this->productionModel->runSmokeTests());
        });
    }

    public function runIntegrationChecks()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('dms.production_qa.run_integrations', 'Run Integration Readiness Checks')) { return $deny; }
            return $this->respondModelResult($this->productionModel->runIntegrationChecks());
        });
    }

    public function runSchemaCheck()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('dms.production_qa.schema_check', 'Run DMS Schema Check')) { return $deny; }
            return $this->respondModelResult($this->productionModel->runSchemaCheck());
        });
    }

    public function runDeploymentChecklist()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('dms.production_qa.deployment_checklist', 'Run Deployment Checklist')) { return $deny; }
            return $this->respondModelResult($this->productionModel->runDeploymentChecklist());
        });
    }

    public function createReleaseSnapshot()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('dms.production_qa.release_snapshot', 'Create DMS Release Snapshot')) { return $deny; }
            $payload = $this->collectPayload();
            return $this->respondModelResult($this->productionModel->createReleaseSnapshot($payload));
        });
    }

    public function exportChecklist()
    {
        return $this->safeJson(function () {
            if ($deny = $this->requireDmsPermission('dms.production_qa.export', 'Export Production Checklist')) { return $deny; }
            $rows = $this->productionModel->getChecklistItems();
            $csv = "checklist_key,checklist_item,owner_role,status,criticality\n";
            foreach ($rows as $row) {
                $csv .= $this->csvCell($row['checklist_key'] ?? '') . ','
                    . $this->csvCell($row['checklist_item'] ?? '') . ','
                    . $this->csvCell($row['owner_role'] ?? '') . ','
                    . $this->csvCell($row['item_status'] ?? '') . ','
                    . $this->csvCell($row['criticality'] ?? '') . "\n";
            }
            return $this->response
                ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
                ->setHeader('Content-Disposition', 'attachment; filename="dms_production_checklist.csv"')
                ->setBody($csv);
        });
    }

    private function csvCell($value)
    {
        return '"' . str_replace('"', '""', (string) $value) . '"';
    }
}
