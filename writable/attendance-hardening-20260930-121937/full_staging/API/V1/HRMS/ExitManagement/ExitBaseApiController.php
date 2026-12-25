<?php

namespace Api\V1\HRMS\ExitManagement;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\ExitManagement\ExitPermissionResolver;

/** Shared canonical Exit API behavior. PHP 7.4 compatible. */
class ExitBaseApiController extends HRMSBaseController
{
    protected function guardIntent(string $intent)
    {
        $loginError = $this->requireHrmsAjaxLogin();
        if ($loginError) { return $loginError; }
        if (!ExitPermissionResolver::can($this->getHrmsPermissions(), $intent)) {
            return $this->hrmsJsonError('You do not have permission to access this Exit action.', 403);
        }
        return null;
    }

    protected function safeJson(callable $callback, string $message)
    {
        try {
            $data = $callback();
            return $this->hrmsJsonSuccess(is_array($data) ? $data : array(), $message);
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\LogicException $e) {
            return $this->hrmsJsonError($e->getMessage(), 409);
        } catch (\Throwable $e) {
            log_message('error', 'Exit API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete the Exit action.', 500);
        }
    }

    protected function payloadId(array $payload, array $keys): int
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $payload) && is_numeric($payload[$key])) {
                return max(0, (int) $payload[$key]);
            }
        }
        return 0;
    }

    protected function inputData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) { return $json; }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }
}
