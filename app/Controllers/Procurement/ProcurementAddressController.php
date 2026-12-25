<?php

namespace App\Controllers\Procurement;

use App\Services\procurement\ProcurementAddressSnapshotService;
use App\Services\procurement\ProcurementBrandCapabilityResolver;

/**
 * Delivery-address snapshot create/correct (immutable versions).
 * Gated by wf_rfq_address_enabled.
 *
 * PHP 7.4.33 compatible.
 */
class ProcurementAddressController extends ProcurementBaseController
{
    public function create()
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $caps = new ProcurementBrandCapabilityResolver();
        if (!$caps->isWorkflowEnabled($brandId, 'wf_rfq_address_enabled')) {
            return $this->jsonResult(array('success' => false, 'message' => 'RFQ delivery-address workflow is disabled for this brand.'));
        }

        $input = $this->request->getPost();
        if (!is_array($input)) {
            $input = array();
        }

        $service = new ProcurementAddressSnapshotService();
        $result = $service->createSnapshot($brandId, $input, array(
            'source' => 'procurement',
            'created_by' => (int) ($this->procurementUser['id'] ?? 0),
        ));

        if (!empty($result['success']) && !empty($input['entity_table']) && !empty($input['entity_id']) && !empty($result['data']['id'])) {
            $service->attachToEntity($brandId, (string) $input['entity_table'], (int) $input['entity_id'], (int) $result['data']['id']);
        }

        return $this->jsonResult($result);
    }

    public function correct($snapshotId = 0)
    {
        if (!$this->requireProcurementAccess()) {
            return $this->procurementAccessDeniedJson();
        }

        $brandId = (int) ($this->procurementUser['brand_id'] ?? 0);
        $caps = new ProcurementBrandCapabilityResolver();
        if (!$caps->isWorkflowEnabled($brandId, 'wf_rfq_address_enabled')) {
            return $this->jsonResult(array('success' => false, 'message' => 'RFQ delivery-address workflow is disabled for this brand.'));
        }

        $input = $this->request->getPost();
        if (!is_array($input)) {
            $input = array();
        }

        $service = new ProcurementAddressSnapshotService();
        $result = $service->correctSnapshot($brandId, (int) $snapshotId, $input, array(
            'source' => 'procurement_correction',
            'created_by' => (int) ($this->procurementUser['id'] ?? 0),
        ));

        if (!empty($result['success']) && !empty($input['entity_table']) && !empty($input['entity_id']) && !empty($result['data']['id'])) {
            $service->attachToEntity($brandId, (string) $input['entity_table'], (int) $input['entity_id'], (int) $result['data']['id']);
        }

        return $this->jsonResult($result);
    }
}
