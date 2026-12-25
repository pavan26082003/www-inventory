<?php

namespace Api\V1\HRMS\ExitManagementV2;

use App\Controllers\HRMS\HRMSBaseController;
use App\Services\HRMS\ExitManagement\ExitPermissionResolver;

/** Shared API behavior for the clean Exit Management V2 foundation. */
class ExitV2BaseApiController extends HRMSBaseController
{
    protected function guardIntent(string $intent)
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) {
            return $login;
        }
        if (!ExitPermissionResolver::can($this->getHrmsPermissions(), $intent)) {
            return $this->hrmsJsonError('You do not have permission to access this Exit Management V2 action.', 403);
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
            log_message('error', 'Exit Management V2 API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete the Exit Management V2 action.', 500);
        }
    }

    protected function inputData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }
}
