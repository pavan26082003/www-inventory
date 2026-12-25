<?php

namespace App\Controllers\Procurement;

use App\Services\procurement\ProcurementSchedulerService;
use App\Services\procurement\ProcurementVendorRatingReviewService;

/**
 * Manual scheduler trigger + vendor rating review list.
 * PHP 7.4.33 compatible.
 */
class ProcurementSchedulerController extends ProcurementBaseController
{
    public function run()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $brandId = (int) ($this->request->getPost('brand_id') ?? ($this->procurementUser['brand_id'] ?? 0));
        $job = trim((string) ($this->request->getPost('job_name') ?? ($this->request->getGet('job') ?? '')));
        $owner = 'web_' . substr(sha1((string) ($this->procurementUser['id'] ?? 0) . '|' . microtime(true)), 0, 16);

        $svc = new ProcurementSchedulerService();
        $result = $svc->run(array(
            'brand_id' => $brandId,
            'job_name' => $job,
            'owner_token' => $owner,
            'lock_ttl_seconds' => 300,
        ));
        return $this->jsonResult($result);
    }

    public function ratingEvents()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $vendorId = (int) ($this->request->getGet('vendor_id') ?? 0);
        $status = trim((string) ($this->request->getGet('status') ?? ''));
        $rating = new ProcurementVendorRatingReviewService();
        $rows = $rating->listEvents($brandId, array(
            'vendor_id' => $vendorId,
            'event_status' => $status,
        ));
        return $this->jsonResult(array('success' => true, 'data' => $rows));
    }

    public function runBackfill()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }
        $brandId = (int) ($this->request->getPost('brand_id') ?? ($this->procurementUser['brand_id'] ?? 0));
        $dryRun = (int) ($this->request->getPost('dry_run') ?? 1) === 1;
        $typeRaw = trim((string) ($this->request->getPost('types') ?? ''));
        $types = $typeRaw !== '' ? array_filter(array_map('trim', explode(',', $typeRaw))) : array();
        $svc = new \App\Services\procurement\ProcurementBackfillService();
        return $this->jsonResult($svc->run(array(
            'brand_id' => $brandId,
            'dry_run' => $dryRun,
            'types' => $types,
        )));
    }
}
