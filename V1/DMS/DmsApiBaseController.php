<?php

namespace APIs\V1\dms;

use App\Services\Dms\DmsPermissionService;
use CodeIgniter\Controller;

/**
 * Shared base for external DMS API V1 controllers.
 * Controllers live in: www/APIs/V1/dms/
 *
 * PHP 7.4.33 compatible.
 */
class DmsApiBaseController extends Controller
{
    /**
     * @return array
     */
    protected function readJsonBody()
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    /**
     * @param array  $data
     * @param string $message
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function jsonSuccess(array $data, $message = 'Success.')
    {
        return $this->response->setStatusCode(200)->setJSON(array(
            'success' => true,
            'message' => (string) $message,
            'data' => $data,
        ));
    }

    /**
     * @param string $message
     * @param int    $statusCode
     * @param array  $data
     * @return \CodeIgniter\HTTP\ResponseInterface
     */
    protected function jsonError($message, $statusCode = 400, array $data = array())
    {
        return $this->response->setStatusCode((int) $statusCode)->setJSON(array(
            'success' => false,
            'message' => (string) $message,
            'data' => $data,
        ));
    }

    /**
     * Optional bearer/env token when configured.
     *
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function requireApiTokenIfConfigured()
    {
        $configured = (string) (getenv('DMS_API_TOKEN') ?: getenv('dms.apiToken') ?: '');
        if ($configured === '') {
            return null;
        }

        $token = $this->tokenFromRequest();
        if ($token === '' || !hash_equals($configured, $token)) {
            return $this->jsonError('Unauthorized DMS API request.', 401, array(
                'required_header' => 'Authorization: Bearer <token> or X-Dms-Api-Key',
            ));
        }

        return null;
    }

    /**
     * @return string
     */
    protected function tokenFromRequest()
    {
        $token = '';
        $auth = (string) $this->request->getHeaderLine('Authorization');
        if (preg_match('/Bearer\s+(.+)/i', $auth, $matches)) {
            $token = trim((string) $matches[1]);
        }
        if ($token === '') {
            $token = trim((string) $this->request->getHeaderLine('X-Dms-Api-Key'));
        }

        return $token;
    }

    /**
     * @return array
     */
    protected function collectDocumentFilters()
    {
        return array(
            'module' => trim((string) $this->request->getGet('module')),
            'status' => trim((string) $this->request->getGet('status')),
            'search' => trim((string) ($this->request->getGet('search') ?? $this->request->getGet('q'))),
            'document_type' => trim((string) ($this->request->getGet('document_type') ?? $this->request->getGet('type'))),
            'owner' => trim((string) $this->request->getGet('owner')),
            'date_from' => trim((string) $this->request->getGet('date_from')),
            'date_to' => trim((string) $this->request->getGet('date_to')),
            'limit' => (int) ($this->request->getGet('limit') ?? 50),
            'offset' => (int) ($this->request->getGet('offset') ?? 0),
        );
    }

    /**
     * @param int    $documentId
     * @param string $level
     * @return \CodeIgniter\HTTP\ResponseInterface|null
     */
    protected function requireDocumentPermissionApi($documentId, $level)
    {
        $perm = new DmsPermissionService();
        $ctx = $perm->getUserContext();
        $map = array(
            'view' => 'canViewDocument',
            'download' => 'canDownloadDocument',
            'share' => 'canShareDocument',
            'approve' => 'canApproveDocument',
            'sign' => 'canSignDocument',
            'manage' => 'canManageDocument',
        );
        $method = isset($map[$level]) ? $map[$level] : 'canViewDocument';
        if ($perm->$method((int) $documentId, $ctx)) {
            return null;
        }

        $perm->logAccessDenied('api_' . $level, (int) $documentId, $ctx);

        return $this->jsonError('You do not have permission to perform this action.', 403, array(
            'errors' => array('permission' => 'denied'),
        ));
    }
}
