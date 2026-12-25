<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Services\Finance\Access\AccessService;

class AccessControlApiController extends FinanceBaseController
{
    public function employees()
    {
        try {
            return $this->ok((new AccessService())->employees($this->financeContext()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveRole()
    {
        try {
            $context = $this->financeContext();
            $input = $this->input();
            (new AccessService())->saveRole(
                $context,
                (int) ($input['employee_id'] ?? 0),
                (string) ($input['workspace'] ?? ''),
                (string) ($input['role_key'] ?? 'viewer'),
                (string) ($input['branch_scope'] ?? 'all'),
                (string) ($input['branch_id'] ?? '')
            );
            return $this->ok(array(), 'Role saved for that workspace only.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }
}
