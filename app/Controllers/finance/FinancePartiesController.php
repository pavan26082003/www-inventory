<?php

namespace App\Controllers\finance;

use App\Services\finance\FinanceStandaloneOperationsService;

/**
 * Vyapar-style Parties workspace over finance_parties.
 * PHP 7.4.33 compatible.
 */
class FinancePartiesController extends Finance_BaseController
{
    public function list()
    {
        $gate = $this->gate();
        if ($gate !== null) {
            return $gate;
        }
        $ops = new FinanceStandaloneOperationsService();
        $search = (string) $this->request->getGet('search');
        $data = $ops->listParties($this->companyId(), 0, array('search' => $search));
        return $this->financeJsonSuccess($data, 'Parties loaded.');
    }

    public function show($id = null)
    {
        $gate = $this->gate();
        if ($gate !== null) {
            return $gate;
        }
        try {
            $ops = new FinanceStandaloneOperationsService();
            return $this->financeJsonSuccess($ops->getParty($this->companyId(), (int) $id), 'Party loaded.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 404);
        }
    }

    public function save($id = null)
    {
        $gate = $this->gate('edit');
        if ($gate !== null) {
            return $gate;
        }
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        if (!is_array($payload)) {
            $payload = array();
        }
        try {
            $ops = new FinanceStandaloneOperationsService();
            $partyId = $id !== null ? (int) $id : (int) ($payload['id'] ?? 0);
            $result = $ops->saveParty($this->companyId(), $payload, $this->getFinanceUserId(), $partyId, array('skip_factor' => true));
            return $this->financeJsonSuccess($result, 'Party saved.');
        } catch (\Throwable $e) {
            return $this->financeJsonError($e->getMessage(), 400);
        }
    }

    protected function gate($action = 'view')
    {
        $ajax = $this->requireFinanceAjaxLogin();
        if ($ajax !== null) {
            return $ajax;
        }
        if ($this->canAccessFinancePage('company-setup', $action)
            || $this->canAccessFinancePage('vouchers', $action)
            || $this->canAccessFinancePage('accounts-receivable', $action)
            || $this->isFinanceAdminContext()) {
            return null;
        }
        return $this->financeJsonError('Forbidden.', 403);
    }

    protected function companyId(): int
    {
        $hint = (int) ($this->request->getGet('company_id') ?: ($this->request->getPost('company_id') ?: 0));
        $context = $this->getSelectedFinanceContext();
        $companyId = (int) ($context['company_id'] ?? 0);
        if ($hint > 0) {
            $companyId = $hint;
        }
        return $companyId > 0 ? $companyId : 1;
    }
}
