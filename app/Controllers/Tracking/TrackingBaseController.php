<?php

declare(strict_types=1);

namespace App\Controllers\Tracking;

use App\Controllers\Security_Controller;
use Config\Tracking;

/**
 * Base controller for all tracking APIs/pages.
 *
 * Important: this calls Security_Controller with redirect=false so API calls
 * return JSON instead of receiving an HTML signin page.
 */
class TrackingBaseController extends Security_Controller
{
    protected Tracking $trackingConfig;

    public function __construct()
    {
        parent::__construct(false);
        $this->trackingConfig = new Tracking();
    }

    protected function requestData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();
        if (is_array($post) && !empty($post)) {
            return $post;
        }

        $get = $this->request->getGet();
        return is_array($get) ? $get : array();
    }

    protected function jsonOk(array $data = array(), string $message = 'OK', int $statusCode = 200)
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setContentType('application/json')
            ->setJSON(array(
                'success' => true,
                'message' => $message,
                'data'    => $data,
            ));
    }

    protected function jsonFail(string $message, int $statusCode = 400, array $errors = array())
    {
        return $this->response
            ->setStatusCode($statusCode)
            ->setContentType('application/json')
            ->setJSON(array(
                'success' => false,
                'message' => $message,
                'errors'  => $errors,
            ));
    }

    protected function resolveTrackingActor(array $payload = array()): array
    {
        $actor = array(
            'authenticated' => false,
            'main_user_id' => 0,
            'factor_user_id' => 0,
            'erp_user_id' => 0,
            'hrms_user_id' => 0,
            'employee_id' => 0,
            'brand_id' => 0,
            'branch_id' => 0,
            'department_id' => 0,
            'display_name' => '',
            'email' => '',
            'source' => 'none',
        );

        if ($this->login_user && !empty($this->login_user->id)) {
            $userId = (int) $this->login_user->id;
            $actor['authenticated'] = true;
            $actor['main_user_id'] = $userId;
            $actor['factor_user_id'] = $userId;
            $actor['erp_user_id'] = $userId;
            $actor['source'] = 'main_session';

            foreach (array('name', 'display_name', 'first_name', 'email') as $property) {
                if (!empty($this->login_user->{$property})) {
                    $actor['display_name'] = trim((string) $this->login_user->{$property});
                    break;
                }
            }
            if (!empty($this->login_user->email)) {
                $actor['email'] = trim((string) $this->login_user->email);
            }
        }

        if (!$actor['authenticated'] && $this->trackingConfig->allowRequestUserBridge) {
            $requestUserId = $this->positiveInt($payload, array('main_user_id', 'factor_user_id', 'erp_user_id', 'external_user_id', 'user_id'));
            if ($requestUserId > 0) {
                $actor['authenticated'] = true;
                $actor['main_user_id'] = $requestUserId;
                $actor['factor_user_id'] = $requestUserId;
                $actor['erp_user_id'] = $requestUserId;
                $actor['source'] = 'request_bridge';
                $actor['display_name'] = $this->stringValue($payload, array('display_name', 'employee_name', 'user_name', 'appuser'));
                $actor['email'] = $this->stringValue($payload, array('email', 'user_email', 'external_email'));
            }
        }

        $actor['hrms_user_id'] = $this->positiveInt($payload, array('hrms_user_id'));
        $actor['employee_id'] = $this->positiveInt($payload, array('employee_id'));
        $actor['brand_id'] = $this->positiveInt($payload, array('brand_id', 'company_id'));
        $actor['branch_id'] = $this->positiveInt($payload, array('branch_id'));
        $actor['department_id'] = $this->positiveInt($payload, array('department_id'));

        return $actor;
    }

    protected function requireTrackingActor(array $payload = array())
    {
        $actor = $this->resolveTrackingActor($payload);

        if (empty($actor['authenticated']) || (int) $actor['main_user_id'] <= 0) {
            return array(false, $actor, $this->jsonFail('Tracking authentication required.', 401));
        }

        return array(true, $actor, null);
    }

    protected function positiveInt(array $payload, array $keys): int
    {
        foreach ($keys as $key) {
            if (isset($payload[$key]) && (int) $payload[$key] > 0) {
                return (int) $payload[$key];
            }
        }
        return 0;
    }

    protected function stringValue(array $payload, array $keys): string
    {
        foreach ($keys as $key) {
            if (isset($payload[$key])) {
                $value = trim((string) $payload[$key]);
                if ($value !== '') {
                    return $value;
                }
            }
        }
        return '';
    }
}
