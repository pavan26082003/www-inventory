<?php
namespace Api\V1\HRMS\RecruitmentV2;

use App\Controllers\HRMS\HRMSBaseController;
use App\Models\HRMS\RecruitmentV2\RecruitmentV2FoundationModel;
use App\Services\HRMS\Recruitment\RecruitmentPermissionResolver;

class RecruitmentV2BaseApiController extends HRMSBaseController
{
    /** @var RecruitmentV2FoundationModel */
    protected $model;

    public function __construct()
    {
        parent::__construct();
        $this->model = new RecruitmentV2FoundationModel();
    }

    protected function guard(string $intent)
    {
        $login = $this->requireHrmsAjaxLogin();
        if ($login) { return $login; }
        if (!RecruitmentPermissionResolver::can($this->getHrmsPermissions(), $intent)) {
            return $this->hrmsJsonError('You do not have permission to access this Recruitment action.', 403);
        }
        return null;
    }

    protected function input(): array
    {
        if (stripos($this->request->getHeaderLine('Content-Type'), 'application/json') !== false) {
            $data = json_decode((string)$this->request->getBody(), true);
            return is_array($data) ? $data : array();
        }
        $data = $this->request->getPost();
        return is_array($data) ? $data : array();
    }

    protected function ok(callable $fn, string $message = 'Done.')
    {
        try {
            return $this->hrmsJsonSuccess($fn(), $message);
        } catch (\InvalidArgumentException $e) {
            return $this->hrmsJsonError($e->getMessage(), 422);
        } catch (\Throwable $e) {
            log_message('error', 'Recruitment V2 API: ' . $e->getMessage());
            $status = strpos($e->getMessage(), 'foundation schema is not installed') !== false ? 503 : 500;
            return $this->hrmsJsonError($status === 503 ? $e->getMessage() : 'Unable to complete the Recruitment action.', $status);
        }
    }

    protected function id(array $data, string $key = 'id'): int
    {
        $value = $data[$key] ?? $this->request->getGet($key);
        return max(0, (int)$value);
    }
}
