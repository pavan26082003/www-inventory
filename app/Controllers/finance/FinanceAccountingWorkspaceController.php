<?php

namespace App\Controllers\finance;

use App\Models\finance\FinanceGeneralLedgerModel;
use App\Services\finance\FinanceAccountingQueryService;
use App\Services\finance\FinanceAccountingWorkspaceSchemaService;
use App\Services\finance\FinanceBillAllocationService;
use App\Services\finance\FinanceSubLedgerService;
use App\Services\finance\FinanceTallyGroupSeedService;
use App\Services\finance\FinanceVoucherEntryService;

/**
 * Tally-style accounting workspace APIs.
 * Posting still goes through AccountingEngine.
 */
class FinanceAccountingWorkspaceController extends Finance_BaseController
{
    public function bootstrap()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $companyId = $this->resolveCompanyId();
        (new FinanceAccountingWorkspaceSchemaService())->ensure();
        $seed = new FinanceTallyGroupSeedService();
        $seed->seed($companyId, $this->resolveUserId());
        (new FinanceSubLedgerService())->backfillFromOperationalMasters($companyId, $this->resolveUserId());
        $context = $this->getSelectedFinanceContext();
        $entry = new FinanceVoucherEntryService();
        $query = new FinanceAccountingQueryService();
        $chart = $query->chartOfAccounts($companyId);
        return $this->financeJsonSuccess(array(
            'company_id' => $companyId,
            'company_name' => (string) ($context['company_name'] ?? ''),
            'voucher_date' => date('Y-m-d'),
            'voucher_types' => $entry->voucherTypes(),
            'groups' => $chart['groups'],
            'ledgers' => $chart['ledgers'],
            'subledgers' => $chart['subledgers'],
            'counts' => $chart['counts'],
            'goto' => $this->gotoItems(),
        ), 'Accounting workspace ready.');
    }

    public function search()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $q = (string) $this->request->getGet('q');
        $query = new FinanceAccountingQueryService();
        return $this->financeJsonSuccess($query->search($this->resolveCompanyId(), $q), 'Search results.');
    }

    public function dayBook()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $query = new FinanceAccountingQueryService();
        return $this->financeJsonSuccess($query->dayBook($this->resolveCompanyId(), (string) $this->request->getGet('date')), 'Day Book loaded.');
    }

    public function ledgerVouchers()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $query = new FinanceAccountingQueryService();
        return $this->financeJsonSuccess($query->ledgerVouchers(
            $this->resolveCompanyId(),
            (int) $this->request->getGet('account_id'),
            (string) $this->request->getGet('from'),
            (string) $this->request->getGet('to'),
            (int) $this->request->getGet('subledger_id')
        ), 'Ledger vouchers loaded.');
    }

    public function chart()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $query = new FinanceAccountingQueryService();
        return $this->financeJsonSuccess($query->chartOfAccounts($this->resolveCompanyId()), 'Chart of Accounts loaded.');
    }

    public function ledgers()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $query = new FinanceAccountingQueryService();
        $context = (string) $this->request->getGet('context');
        return $this->financeJsonSuccess(array(
            'ledgers' => $query->ledgersByContext($this->resolveCompanyId(), $context),
        ), 'Ledgers loaded.');
    }

    public function bills()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $party = (string) $this->request->getGet('party');
        $kind = (string) $this->request->getGet('kind');
        $svc = new FinanceBillAllocationService();
        return $this->financeJsonSuccess(array(
            'bills' => $svc->outstandingForParty($this->resolveCompanyId(), $party, $kind !== '' ? $kind : 'payable'),
        ), 'Outstanding bills loaded.');
    }

    public function createGroup()
    {
        $gate = $this->gate('general-ledger', 'create');
        if ($gate !== null) {
            return $gate;
        }
        $payload = $this->jsonBody();
        $gl = new FinanceGeneralLedgerModel();
        $saved = $gl->saveRecord($this->resolveCompanyId(), $this->resolveUserId(), 'groups', array(
            'Name' => (string) ($payload['name'] ?? ''),
            'Alias' => (string) ($payload['alias'] ?? ''),
            'Under' => (string) ($payload['under'] ?? ''),
            'parent_group' => (string) ($payload['under'] ?? ''),
            'group_name' => (string) ($payload['name'] ?? ''),
        ));
        if (empty($saved['success'])) {
            return $this->financeJsonError((string) ($saved['message'] ?? 'Could not create group.'), 422);
        }
        return $this->financeJsonSuccess($saved, 'Group created.');
    }

    public function createLedger()
    {
        $gate = $this->gate('general-ledger', 'create');
        if ($gate !== null) {
            return $gate;
        }
        $payload = $this->jsonBody();
        $companyId = $this->resolveCompanyId();
        $userId = $this->resolveUserId();
        $under = trim((string) ($payload['under'] ?? ''));
        $name = trim((string) ($payload['name'] ?? ''));
        $gl = new FinanceGeneralLedgerModel();
        $saved = $gl->saveRecord($companyId, $userId, 'chart', array(
            'Name' => $name,
            'Alias' => (string) ($payload['alias'] ?? ''),
            'Under' => $under,
            'Opening Balance' => $payload['opening_balance'] ?? 0,
            'Dr/Cr' => (string) ($payload['opening_side'] ?? ''),
            'Bank Name' => (string) ($payload['bank_name'] ?? ''),
            'Account Number' => (string) ($payload['account_number'] ?? ''),
            'IFSC' => (string) ($payload['ifsc'] ?? ''),
            'Bank Branch' => (string) ($payload['bank_branch'] ?? ''),
            'Account Holder' => (string) ($payload['account_holder'] ?? ''),
            'gstin' => (string) ($payload['gstin'] ?? ''),
            'pan' => (string) ($payload['pan'] ?? ''),
        ));
        if (empty($saved['success'])) {
            return $this->financeJsonError((string) ($saved['message'] ?? 'Could not create ledger.'), 422);
        }

        $subType = (new FinanceSubLedgerService())->inferTypeFromGroup($under);
        $createdSub = null;
        if (in_array($subType, array('customer', 'vendor'), true)) {
            $createdSub = (new FinanceSubLedgerService())->create($companyId, $userId, array(
                'name' => $name,
                'subledger_type' => $subType,
                'gstin' => (string) ($payload['gstin'] ?? ''),
                'pan' => (string) ($payload['pan'] ?? ''),
                'address' => (string) ($payload['address'] ?? ''),
                'state' => (string) ($payload['state'] ?? ''),
                'credit_days' => (int) ($payload['credit_days'] ?? 30),
                'bill_wise_enabled' => 1,
            ));
        }

        return $this->financeJsonSuccess(array(
            'ledger' => $saved['row'] ?? $saved,
            'subledger' => is_array($createdSub) ? ($createdSub['row'] ?? null) : null,
        ), 'Ledger created.');
    }

    public function createSubledger()
    {
        $gate = $this->gate('general-ledger', 'create');
        if ($gate !== null) {
            return $gate;
        }
        $payload = $this->jsonBody();
        $result = (new FinanceSubLedgerService())->create($this->resolveCompanyId(), $this->resolveUserId(), $payload);
        if (empty($result['success'])) {
            return $this->financeJsonError((string) $result['message'], 422);
        }
        return $this->financeJsonSuccess($result, $result['message']);
    }

    public function preview()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $result = (new FinanceVoucherEntryService())->compile($this->resolveCompanyId(), $this->jsonBody());
        if (empty($result['success'])) {
            return $this->financeJsonError((string) $result['message'], 422, $result);
        }
        return $this->financeJsonSuccess($result, 'Accounting view ready.');
    }

    public function save()
    {
        $payload = $this->jsonBody();
        $willPost = strtolower((string) ($payload['status'] ?? 'draft')) === 'posted';
        $gate = $this->gate('vouchers', $willPost ? 'post' : 'create');
        if ($gate !== null) {
            return $gate;
        }
        $result = (new FinanceVoucherEntryService())->save($this->resolveCompanyId(), $this->resolveUserId(), $payload);
        if (empty($result['success'])) {
            return $this->financeJsonError((string) $result['message'], 422, $result);
        }
        return $this->financeJsonSuccess($result, (string) $result['message']);
    }

    public function register()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $query = new FinanceAccountingQueryService();
        $filters = array(
            'status' => (string) $this->request->getGet('status'),
            'voucher_type' => (string) $this->request->getGet('type'),
            'search' => (string) $this->request->getGet('q'),
            'from' => (string) $this->request->getGet('from'),
            'to' => (string) $this->request->getGet('to'),
            'limit' => (int) $this->request->getGet('limit'),
        );
        $data = $query->voucherRegister($this->resolveCompanyId(), $filters);
        $format = strtolower((string) $this->request->getGet('format'));
        if ($format === 'csv') {
            return $this->registerCsv($data['rows']);
        }
        return $this->financeJsonSuccess($data, 'Voucher register loaded.');
    }

    public function pendingApprovals()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $query = new FinanceAccountingQueryService();
        return $this->financeJsonSuccess($query->pendingApprovals($this->resolveCompanyId()), 'Pending approvals loaded.');
    }

    public function printDoc($id = null)
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $svc = new \App\Services\finance\FinanceVoucherPrintService();
        $result = $svc->renderVoucher(
            $this->resolveCompanyId(),
            (int) $id,
            (int) $this->request->getGet('template_id'),
            (string) $this->request->getGet('theme')
        );
        if (empty($result['success'])) {
            return $this->financeJsonError((string) ($result['message'] ?? 'Print failed.'), 404);
        }
        if (strtolower((string) $this->request->getGet('format')) === 'json') {
            return $this->financeJsonSuccess($result, 'Print document ready.');
        }
        return $this->response->setHeader('Content-Type', 'text/html; charset=UTF-8')->setBody((string) $result['html']);
    }

    public function templates()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $svc = new \App\Services\finance\FinanceVoucherPrintService();
        $type = (string) $this->request->getGet('type');
        $payload = $svc->designerPayload($this->resolveCompanyId(), $type !== '' ? $type : 'sales');
        $payload['rows'] = $svc->listTemplates($this->resolveCompanyId(), $type);
        return $this->financeJsonSuccess($payload, 'Templates loaded.');
    }

    public function previewTemplate()
    {
        $gate = $this->gate('vouchers', 'view');
        if ($gate !== null) {
            return $gate;
        }
        $svc = new \App\Services\finance\FinanceVoucherPrintService();
        $body = $this->jsonBody();
        if (empty($body)) {
            $body = array(
                'theme' => (string) $this->request->getGet('theme'),
                'printer' => (string) $this->request->getGet('printer'),
                'voucher_type' => (string) $this->request->getGet('type'),
                'accent' => (string) $this->request->getGet('accent'),
            );
        }
        $html = $svc->previewHtml($this->resolveCompanyId(), $body);
        return $this->response->setHeader('Content-Type', 'text/html; charset=UTF-8')->setBody($html);
    }

    public function saveTemplate()
    {
        $gate = $this->gate('vouchers', 'edit');
        if ($gate !== null) {
            return $gate;
        }
        $svc = new \App\Services\finance\FinanceVoucherPrintService();
        $result = $svc->saveTemplate($this->resolveCompanyId(), $this->jsonBody());
        return $this->financeJsonSuccess($result, (string) ($result['message'] ?? 'Saved.'));
    }

    protected function registerCsv(array $rows)
    {
        $lines = array('Voucher,Date,Type,Particular,Amount,Status,Source');
        foreach ($rows as $row) {
            $lines[] = implode(',', array(
                $this->csvCell($row['voucher_no'] ?? ''),
                $this->csvCell($row['voucher_date'] ?? ''),
                $this->csvCell($row['voucher_type'] ?? ''),
                $this->csvCell($row['particulars'] ?? ''),
                $this->csvCell($row['amount'] ?? 0),
                $this->csvCell($row['status'] ?? ''),
                $this->csvCell($row['source_module'] ?? ''),
            ));
        }
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="voucher-register.csv"')
            ->setBody(implode("\n", $lines));
    }

    protected function csvCell($value): string
    {
        $value = str_replace('"', '""', (string) $value);
        return '"' . $value . '"';
    }

    protected function gate($module, $action)
    {
        $ajaxCheck = $this->requireFinanceAjaxLogin();
        if ($ajaxCheck !== null) {
            return $ajaxCheck;
        }
        return $this->requireFinancePermission($module, $action);
    }

    protected function jsonBody(): array
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
        }
        return is_array($payload) ? $payload : array();
    }

    protected function resolveCompanyId(): int
    {
        $hint = (int) ($this->request->getGet('company_id') ?: ($this->request->getPost('company_id') ?: 0));
        $context = $this->getSelectedFinanceContext();
        $companyId = (int) ($context['company_id'] ?? 0);
        if ($hint > 0) {
            $companyId = $hint;
        }
        return $companyId > 0 ? $companyId : 1;
    }

    protected function resolveUserId(): int
    {
        return (int) $this->getFinanceUserId();
    }

    protected function gotoItems(): array
    {
        return array(
            array('group' => 'Create', 'items' => array(
                array('key' => 'voucher', 'label' => 'Create Voucher'),
                array('key' => 'master', 'label' => 'Create Master'),
            )),
            array('group' => 'Reports', 'items' => array(
                array('key' => 'dashboard', 'label' => 'Dashboard', 'route' => 'dashboard'),
                array('key' => 'balance_sheet', 'label' => 'Balance Sheet', 'route' => 'financial-reports'),
                array('key' => 'profit_loss', 'label' => 'Profit & Loss', 'route' => 'financial-reports'),
                array('key' => 'cash_bank', 'label' => 'Cash/Bank Book', 'route' => 'banking-cash'),
                array('key' => 'daybook', 'label' => 'Day Book'),
                array('key' => 'register', 'label' => 'Voucher Register'),
                array('key' => 'approvals', 'label' => 'Pending Approvals'),
                array('key' => 'ledger', 'label' => 'Ledger Vouchers'),
                array('key' => 'trial_balance', 'label' => 'Trial Balance', 'route' => 'financial-reports'),
                array('key' => 'bills_receivable', 'label' => 'Bills Receivable'),
                array('key' => 'bills_payable', 'label' => 'Bills Payable'),
                array('key' => 'coa', 'label' => 'Chart of Accounts'),
            )),
        );
    }
}
