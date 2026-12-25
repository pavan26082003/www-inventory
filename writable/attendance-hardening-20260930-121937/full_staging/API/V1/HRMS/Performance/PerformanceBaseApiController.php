<?php

namespace Api\V1\HRMS\Performance;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\Performance\PerformanceModel;
use App\Services\HRMS\Performance\PerformancePermissionService;

/** Shared authentication, JSON and permission helpers for Performance V1 APIs. */
class PerformanceBaseApiController extends HRMSBaseController
{
    /** @var PerformanceModel */
    protected $performanceModel;
    /** @var PerformancePermissionService */
    protected $performancePermissions;

    public function __construct()
    {
        parent::__construct();
        $this->performanceModel = new PerformanceModel();
        $this->performancePermissions = new PerformancePermissionService($this->performanceModel);
    }

    protected function guardLogin()
    {
        return $this->requireHrmsAjaxLogin();
    }

    protected function context(): array
    {
        return $this->getHrmsContext();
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
            log_message('error', 'Performance V1 API failed: ' . $e->getMessage());
            return $this->hrmsJsonError('Unable to complete the Performance action.', 500);
        }
    }

    protected function forbidden(string $message = 'You do not have permission to perform this Performance action.')
    {
        return $this->hrmsJsonError($message, 403);
    }
}
