<?php

namespace APIs\V1\dms;

use App\Controllers\Dms\DmsBaseController as WebDmsBaseController;

/**
 * Authenticated base for the legacy DMS API facade.
 *
 * The API shares the same factor_db-backed session, permissions, tenant selection and
 * document visibility rules as the normal DMS controllers.
 */
abstract class DmsBaseApiController extends WebDmsBaseController
{
    protected function ok(array $data = array(), $status = 200)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array('success' => true, 'data' => $data));
    }

    protected function fail($message, $status = 400)
    {
        return $this->response->setStatusCode((int) $status)->setJSON(array('success' => false, 'message' => (string) $message));
    }

    protected function guardPage($page)
    {
        return $this->requireDmsPageAccess((string) $page);
    }

    protected function guardPermission($permission, $action = '')
    {
        return $this->requireDmsPermission((string) $permission, (string) $action);
    }

    protected function guardDocument($documentId, $level, $action = '')
    {
        return $this->requireDocumentPermission((int) $documentId, (string) $level, (string) $action);
    }

    protected function actorFilters(array $extra = array())
    {
        $ctx = $this->userContext();
        return array_merge(array(
            'user_id' => (int) ($ctx['user_id'] ?? 0),
            'brand_id' => (int) ($ctx['brand_id'] ?? 0),
            'branch_id' => (int) ($ctx['branch_id'] ?? 0),
            'department_id' => (int) ($ctx['department_id'] ?? 0),
            'actor_role' => (string) ($ctx['role_key'] ?? 'employee'),
            'actor_is_admin' => !empty($ctx['is_admin']) ? 1 : 0,
            'strict_actor_scope' => 1,
        ), $extra);
    }
}
