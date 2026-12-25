<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmTimelineService;

class CrmTimelineApiController extends CrmBaseController
{
    public function show($entityType = '', $id = '')
    {
        try {
            $entityType = preg_replace('/[^a-z_]/', '', strtolower((string) $entityType));
            $svc = new CrmTimelineService();
            $entityId = $svc->resolveEntityId($this->getSalesContext(), $entityType, $id);
            if ($entityType === '' || $entityId <= 0) {
                return $this->crmJsonError('entityType and a valid id (numeric or public ref) are required.', 422);
            }
            $items = $svc->list($this->getSalesContext(), $entityType, $entityId);
            return $this->crmJsonSuccess(array(
                'items' => $items,
                'total' => count($items),
                'entity_type' => $entityType,
                'entity_id' => $entityId,
            ));
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
