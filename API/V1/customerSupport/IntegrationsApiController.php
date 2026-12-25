<?php

namespace Api\V1\customerSupport;

/**
 * Tickets linked to a source-module record.
 * PHP 7.4.33 compatible.
 */
class IntegrationsApiController extends CustomerSupportApiBaseController
{
    public function tickets($module, $recordType, $recordId)
    {
        $denied = $this->requireAuth('tickets:read');
        if ($denied) {
            return $denied;
        }

        $page = (int) $this->request->getGet('page');
        $perPage = (int) $this->request->getGet('per_page');
        $sort = strtolower(trim((string) $this->request->getGet('sort')));
        if (!in_array($sort, array('created_at', 'updated_at', 'priority'), true)) {
            $sort = 'updated_at';
        }

        $result = $this->apiService->listForRecord(
            $module,
            $recordType,
            $recordId,
            $this->auth,
            $page > 0 ? $page : 1,
            $perPage > 0 ? $perPage : 25,
            $sort
        );

        return $this->finish('integrations.lookup', $result);
    }
}
