<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceAccountsPayableModel;
use App\Models\finance\FinanceAccountsReceivableModel;
use App\Models\finance\FinanceAssetsModel;
use App\Models\finance\FinanceInventoryModel;
use App\Models\finance\FinancePayrollFinanceModel;

/**
 * Explicit "Post to GL" for sub-ledger modules.
 * PHP 7.4.33 compatible.
 */
class FinanceSubLedgerController extends Finance_BaseController
{
    /** @var array<string, array{model: string, permission: string}> */
    protected $modules = array(
        'accounts-payable' => array('model' => FinanceAccountsPayableModel::class, 'permission' => 'accounts-payable'),
        'accounts-receivable' => array('model' => FinanceAccountsReceivableModel::class, 'permission' => 'accounts-receivable'),
        'inventory' => array('model' => FinanceInventoryModel::class, 'permission' => 'inventory'),
        'assets' => array('model' => FinanceAssetsModel::class, 'permission' => 'assets'),
        'payroll-finance' => array('model' => FinancePayrollFinanceModel::class, 'permission' => 'payroll-finance'),
    );

    public function post($module = '', $tab = '', $id = 0)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }

        $module = strtolower(trim((string) $module));
        $tab = strtolower(trim((string) $tab));
        $id = (int) $id;

        if ($id <= 0 || $tab === '' || !isset($this->modules[$module])) {
            return $this->financeJsonError('Invalid sub-ledger post request.', 422);
        }

        $cfg = $this->modules[$module];
        $permissionCheck = $this->requireFinancePermission($cfg['permission'], 'edit');
        if ($permissionCheck !== null) {
            return $permissionCheck;
        }

        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }

        $companyId = (int) ($payload['company_id'] ?? 0);
        if ($companyId <= 0) {
            $companyId = $this->getFinanceCompanyId();
        }
        if ($companyId <= 0) {
            return $this->financeJsonError('Finance company context was not found.', 403);
        }

        try {
            $model = new $cfg['model']();
            if (!method_exists($model, 'postRecordToGl')) {
                return $this->financeJsonError('This module does not support GL posting.', 400);
            }

            $result = $model->postRecordToGl($companyId, $this->getFinanceUserId(), $module, $tab, $id);

            if (empty($result['success']) && empty($result['posted']) && empty($result['queued'])) {
                return $this->financeJsonError((string) ($result['message'] ?? 'GL posting failed.'), 400, $result);
            }

            return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Posted to General Ledger.'));
        } catch (\Throwable $e) {
            log_message('error', 'Finance sub-ledger post failed: ' . $e->getMessage());
            return $this->financeJsonError('Unable to post to GL: ' . $e->getMessage(), 500);
        }
    }
}
