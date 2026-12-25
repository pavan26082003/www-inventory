<?php

namespace Api\V1\Crm;

use App\Controllers\Crm\CrmBaseController;

use App\Services\Crm\CrmCompanyService;

class CrmAccountsApiController extends CrmBaseController
{
    public function index()
    {
        try {
            $list = (new CrmCompanyService())->list($this->getSalesContext(), $this->crmFilters());
            return $this->crmJsonSuccess($list);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function create()
    {
        try {
            $payload = $this->crmPayload();
            $force = !empty($payload['force']) || !empty($payload['confirm_duplicate']);
            $result = (new CrmCompanyService())->create($this->getSalesContext(), $payload, $force);
            if (!empty($result['duplicate'])) {
                return $this->crmJsonError(
                    (string) ($result['message'] ?? 'Possible duplicate company.'),
                    !empty($result['blocked']) ? 409 : 409,
                    $result
                );
            }
            return $this->crmJsonSuccess($result, 'Company created.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function update($id = 0)
    {
        try {
            $result = (new CrmCompanyService())->update($this->getSalesContext(), (int) $id, $this->crmPayload());
            if (!empty($result['duplicate'])) {
                return $this->crmJsonError((string) ($result['message'] ?? 'Duplicate company.'), 409, $result);
            }
            return $this->crmJsonSuccess($result, 'Company updated.');
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function show($id = 0)
    {
        try {
            $row = (new CrmCompanyService())->get($this->getSalesContext(), (int) $id);
            return $this->crmJsonSuccess($row);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }

    public function duplicates()
    {
        try {
            $dup = (new CrmCompanyService())->findDuplicates($this->getSalesContext(), $this->crmPayload());
            return $this->crmJsonSuccess($dup);
        } catch (\Throwable $e) {
            return $this->handleCrmException($e);
        }
    }
}
