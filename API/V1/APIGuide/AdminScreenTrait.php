<?php

namespace Api\V1\APIGuide;

defined('SYSTEMPATH') || exit('No direct script access allowed');

/**
 * Shared presenter for Manage Catalogue and Roles screens.
 * PHP 7.4.33 compatible.
 */
trait AdminScreenTrait
{
    protected $agApiFragment = false;

    protected function presentAdmin(array $data)
    {
        $payload = $this->baseViewData($data);
        if ($this->agApiFragment) {
            $map = array(
                'admin-catalog' => 'APIGuide/pages/admin-catalog',
                'admin-module-form' => 'APIGuide/pages/admin-module-form',
                'admin-group-form' => 'APIGuide/pages/admin-group-form',
                'admin-endpoint-form' => 'APIGuide/pages/admin-endpoint-form',
                'admin-endpoint-edit' => 'APIGuide/pages/admin-endpoint-edit',
                'admin-import' => 'APIGuide/pages/admin-import',
                'roles-permissions' => 'APIGuide/pages/roles-permissions',
            );
            $pageType = (string) ($data['pageType'] ?? '');
            $viewName = isset($map[$pageType])
                ? $map[$pageType]
                : 'APIGuide/pages/not-found';

            return view($viewName, $payload);
        }

        return view('APIGuide/index', $payload);
    }

    protected function jsonFromAdminResult($result, $unavailableMessage)
    {
        if (is_object($result)) {
            $status = 403;
            if (method_exists($result, 'getStatusCode')) {
                $status = (int) $result->getStatusCode();
            }
            if ($status < 400) {
                $status = 403;
            }
            $message = $status === 404
                ? 'The requested record was not found.'
                : 'You do not have permission for this action.';

            return $this->response->setStatusCode($status)->setJSON(array(
                'success' => false,
                'message' => $message,
            ));
        }

        if (!is_string($result) || $result === '') {
            return $this->response->setStatusCode(503)->setJSON(array(
                'success' => false,
                'unavailable' => true,
                'message' => (string) $unavailableMessage,
            ));
        }

        return $this->response->setJSON(array(
            'success' => true,
            'data' => array(
                'html' => $result,
            ),
        ));
    }
}
