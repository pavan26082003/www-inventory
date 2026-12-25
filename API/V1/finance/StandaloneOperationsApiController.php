<?php

namespace APIs\V1\finance;

use App\Services\finance\FinanceStandaloneOperationsService;

/**
 * Phase 2/3 standalone operations APIs.
 * Additive — does not modify ERP/HRMS/Procurement bridges.
 * PHP 7.4.33 compatible.
 */
class StandaloneOperationsApiController extends FinanceApiBaseController
{
    /** @var FinanceStandaloneOperationsService */
    protected $ops;

    public function __construct()
    {
        parent::__construct();
        $this->ops = new FinanceStandaloneOperationsService();
    }

    public function contract()
    {
        return $this->jsonSuccess(array(
            'module' => 'standalone-operations',
            'phase' => '2-3',
            'source_defaults' => array('source_type' => 'manual', 'source_module' => 'finance'),
            'endpoints' => array(
                'parties' => array('GET/POST parties', 'GET parties/{id}', 'POST parties/{id}', 'DELETE parties/{id}'),
                'ap' => array(
                    'GET/POST ap/{payable|invoices|payments|po}',
                    'GET/POST ap/bills', 'GET ap/bills/{id}', 'POST ap/bills/{id}/validate|approve-post|adjust',
                    'POST ap/payments/create', 'GET ap/outstanding', 'GET ap/payment-history',
                ),
                'ar' => array('GET/POST ar/{receivable|invoices|receipts|so}'),
                'banking' => array('GET/POST banking/{cash|bank|transfer|recon}', 'reconcile match/finalize/unreconciled'),
                'bank_cash_accounts' => array('GET/POST bank-cash-accounts', 'GET/POST/DELETE bank-cash-accounts/{id}'),
                'tax' => array('GET/POST tax/rules', 'GET/POST/DELETE tax/rules/{id}', 'POST tax/rules/preview', 'registers/{tab}'),
                'opening' => array('GET opening-balances', 'POST opening-balances/bulk', 'POST ledgers/{id}/opening-balance', 'POST vouchers/opening'),
                'inventory' => array('GET/POST inventory/{valuation|movement|warehouse|costing|adjustment}'),
                'assets' => array('GET/POST assets/{register|depreciation|...}', 'POST assets/depreciation/run'),
                'payroll' => array('GET/POST payroll/{salary|journal|disbursement|payslip|statutory}'),
                'fy' => array('POST financial-years/{fy}/activate', 'GET financial-years/active'),
                'reports' => array('ap-aging', 'ar-aging', 'bank-unreconciled', 'cash-flow', 'vendor-outstanding', 'customer-outstanding', 'gst-summary', 'day-book', 'journal-register'),
            ),
            'ui_note' => 'Existing Finance pages continue using session AJAX (/finance/...) which wrap the same models. Standalone APIs are the external/product contract for independent Finance operation.',
        ), 'Standalone operations API contract.');
    }

    public function listParties()
    {
        return $this->run('standalone.parties.list', function () {
            $companyId = $this->companyId();
            $branchId = (int) $this->request->getGet('branch_id');
            return $this->ops->listParties($companyId, $branchId, $this->queryFilters());
        }, 'Parties loaded.');
    }

    public function getParty($id = null)
    {
        return $this->run('standalone.parties.get', function () use ($id) {
            return $this->ops->getParty($this->companyId(), (int) $id);
        }, 'Party loaded.');
    }

    public function saveParty($id = null)
    {
        return $this->run('standalone.parties.save', function () use ($id) {
            $body = $this->readJsonBody();
            $companyId = $this->companyId($body);
            $partyId = $id !== null ? (int) $id : (int) ($body['id'] ?? 0);
            return $this->ops->saveParty($companyId, $body, (int) ($body['user_id'] ?? 0), $partyId);
        }, 'Party saved.', 201);
    }

    public function deleteParty($id = null)
    {
        return $this->run('standalone.parties.delete', function () use ($id) {
            $body = $this->readJsonBody();
            return $this->ops->deleteParty($this->companyId($body), (int) $id, (int) ($body['user_id'] ?? 0));
        }, 'Party deleted.');
    }

    public function listAp($tab = null)
    {
        return $this->run('standalone.ap.list', function () use ($tab) {
            return $this->ops->listAp($this->companyId(), (string) $tab, $this->queryFilters());
        }, 'AP data loaded.');
    }

    public function saveAp($tab = null)
    {
        return $this->run('standalone.ap.save', function () use ($tab) {
            $body = $this->readJsonBody();
            return $this->ops->saveAp($this->companyId($body), (string) $tab, $body, (int) ($body['user_id'] ?? 0));
        }, 'AP record saved.', 201);
    }

    public function listVendorBills()
    {
        return $this->run('standalone.ap.bills.list', function () {
            return $this->ops->listVendorBills($this->companyId(), $this->queryFilters());
        }, 'Vendor bills loaded.');
    }

    public function getVendorBill($id = null)
    {
        return $this->run('standalone.ap.bills.get', function () use ($id) {
            return $this->ops->getVendorBill($this->companyId(), (int) $id);
        }, 'Vendor bill loaded.');
    }

    public function saveVendorBill($id = null)
    {
        return $this->run('standalone.ap.bills.save', function () use ($id) {
            $body = $this->readJsonBody();
            if ($id !== null && (int) $id > 0) {
                $body['id'] = (int) $id;
            }
            return $this->ops->saveVendorBill($this->companyId($body), $body, (int) ($body['user_id'] ?? 0));
        }, 'Vendor bill saved.', 201);
    }

    public function validateVendorBill($id = null)
    {
        return $this->run('standalone.ap.bills.validate', function () use ($id) {
            $data = $this->ops->validateVendorBill($this->companyId(), (int) $id);
            if (empty($data['valid'])) {
                return $this->response->setStatusCode(422)->setJSON(array(
                    'success' => false,
                    'message' => 'Vendor bill validation failed.',
                    'data' => $data,
                    'errors' => isset($data['errors']) ? $data['errors'] : array(),
                ));
            }
            return $data;
        }, 'Vendor bill is valid.');
    }

    public function approveAndPostVendorBill($id = null)
    {
        return $this->run('standalone.ap.bills.approve_post', function () use ($id) {
            $body = $this->readJsonBody();
            $post = !isset($body['post']) || !empty($body['post']);
            return $this->ops->approveAndPostVendorBill(
                $this->companyId($body),
                (int) $id,
                (int) ($body['user_id'] ?? 0),
                $post
            );
        }, 'Vendor bill approved and purchase voucher posted.', 201);
    }

    public function adjustVendorBill($id = null)
    {
        return $this->run('standalone.ap.bills.adjust', function () use ($id) {
            $body = $this->readJsonBody();
            return $this->ops->adjustVendorBill($this->companyId($body), (int) $id, $body, (int) ($body['user_id'] ?? 0));
        }, 'Vendor bill adjustment applied.');
    }

    public function createVendorPayment()
    {
        return $this->run('standalone.ap.payments.create', function () {
            $body = $this->readJsonBody();
            $post = !isset($body['post']) || !empty($body['post']);
            return $this->ops->createVendorPayment($this->companyId($body), $body, (int) ($body['user_id'] ?? 0), $post);
        }, 'Vendor payment created and posted.', 201);
    }

    public function vendorOutstanding()
    {
        return $this->run('standalone.ap.outstanding', function () {
            return $this->ops->vendorOutstanding($this->companyId(), $this->queryFilters());
        }, 'Vendor outstanding loaded.');
    }

    public function apPaymentHistory()
    {
        return $this->run('standalone.ap.payment_history', function () {
            return $this->ops->apPaymentHistory($this->companyId(), $this->queryFilters());
        }, 'AP payment history loaded.');
    }

    public function listAr($tab = null)
    {
        return $this->run('standalone.ar.list', function () use ($tab) {
            return $this->ops->listAr($this->companyId(), (string) $tab, $this->queryFilters());
        }, 'AR data loaded.');
    }

    public function saveAr($tab = null)
    {
        return $this->run('standalone.ar.save', function () use ($tab) {
            $body = $this->readJsonBody();
            return $this->ops->saveAr($this->companyId($body), (string) $tab, $body, (int) ($body['user_id'] ?? 0));
        }, 'AR record saved.', 201);
    }

    public function listCustomerInvoices()
    {
        return $this->run('standalone.ar.invoices.list', function () {
            return $this->ops->listCustomerInvoices($this->companyId(), $this->queryFilters());
        }, 'Customer invoices loaded.');
    }

    public function getCustomerInvoice($id = null)
    {
        return $this->run('standalone.ar.invoices.get', function () use ($id) {
            return $this->ops->getCustomerInvoice($this->companyId(), (int) $id);
        }, 'Customer invoice loaded.');
    }

    public function saveCustomerInvoice($id = null)
    {
        return $this->run('standalone.ar.invoices.save', function () use ($id) {
            $body = $this->readJsonBody();
            if ($id !== null && (int) $id > 0) {
                $body['id'] = (int) $id;
            }
            return $this->ops->saveCustomerInvoice($this->companyId($body), $body, (int) ($body['user_id'] ?? 0));
        }, 'Customer invoice saved.', 201);
    }

    public function validateCustomerInvoice($id = null)
    {
        return $this->run('standalone.ar.invoices.validate', function () use ($id) {
            $data = $this->ops->validateCustomerInvoice($this->companyId(), (int) $id);
            if (empty($data['valid'])) {
                return $this->response->setStatusCode(422)->setJSON(array(
                    'success' => false,
                    'message' => 'Customer invoice validation failed.',
                    'data' => $data,
                    'errors' => isset($data['errors']) ? $data['errors'] : array(),
                ));
            }
            return $data;
        }, 'Customer invoice is valid.');
    }

    public function approveAndPostCustomerInvoice($id = null)
    {
        return $this->run('standalone.ar.invoices.approve_post', function () use ($id) {
            $body = $this->readJsonBody();
            $post = !isset($body['post']) || !empty($body['post']);
            return $this->ops->approveAndPostCustomerInvoice(
                $this->companyId($body),
                (int) $id,
                (int) ($body['user_id'] ?? 0),
                $post
            );
        }, 'Customer invoice approved and sales voucher posted.', 201);
    }

    public function adjustCustomerInvoice($id = null)
    {
        return $this->run('standalone.ar.invoices.adjust', function () use ($id) {
            $body = $this->readJsonBody();
            return $this->ops->adjustCustomerInvoice($this->companyId($body), (int) $id, $body, (int) ($body['user_id'] ?? 0));
        }, 'Customer invoice adjustment applied.');
    }

    public function createCustomerReceipt()
    {
        return $this->run('standalone.ar.receipts.create', function () {
            $body = $this->readJsonBody();
            $post = !isset($body['post']) || !empty($body['post']);
            return $this->ops->createCustomerReceipt($this->companyId($body), $body, (int) ($body['user_id'] ?? 0), $post);
        }, 'Customer receipt created and posted.', 201);
    }

    public function customerOutstanding()
    {
        return $this->run('standalone.ar.outstanding', function () {
            return $this->ops->customerOutstanding($this->companyId(), $this->queryFilters());
        }, 'Customer outstanding loaded.');
    }

    public function arReceiptHistory()
    {
        return $this->run('standalone.ar.receipt_history', function () {
            return $this->ops->arReceiptHistory($this->companyId(), $this->queryFilters());
        }, 'AR receipt history loaded.');
    }

    public function listBankCashAccounts()
    {
        return $this->run('standalone.bank_cash_accounts.list', function () {
            return $this->ops->listBankCashAccounts($this->companyId(), $this->queryFilters());
        }, 'Bank and cash accounts loaded.');
    }

    public function getBankCashAccount($id = null)
    {
        return $this->run('standalone.bank_cash_accounts.get', function () use ($id) {
            return $this->ops->getBankCashAccount($this->companyId(), (int) $id);
        }, 'Bank/cash account loaded.');
    }

    public function saveBankCashAccount($id = null)
    {
        return $this->run('standalone.bank_cash_accounts.save', function () use ($id) {
            $body = $this->readJsonBody();
            $companyId = $this->companyId($body);
            $accountId = $id !== null ? (int) $id : (int) ($body['id'] ?? 0);
            return $this->ops->saveBankCashAccount($companyId, $body, (int) ($body['user_id'] ?? 0), $accountId);
        }, 'Bank/cash account saved.', 201);
    }

    public function deleteBankCashAccount($id = null)
    {
        return $this->run('standalone.bank_cash_accounts.delete', function () use ($id) {
            $body = $this->readJsonBody();
            return $this->ops->deleteBankCashAccount($this->companyId($body), (int) $id, (int) ($body['user_id'] ?? 0));
        }, 'Bank/cash account deleted.');
    }

    public function listBanking($tab = null)
    {
        return $this->run('standalone.banking.list', function () use ($tab) {
            return $this->ops->listBanking($this->companyId(), (string) $tab, $this->queryFilters());
        }, 'Banking data loaded.');
    }

    public function saveBanking($tab = null)
    {
        return $this->run('standalone.banking.save', function () use ($tab) {
            $body = $this->readJsonBody();
            return $this->ops->saveBanking($this->companyId($body), (string) $tab, $body, (int) ($body['user_id'] ?? 0));
        }, 'Banking record saved.', 201);
    }

    public function bankMatchImport()
    {
        return $this->run('standalone.banking.match', function () {
            $body = $this->readJsonBody();
            return $this->ops->matchBankImport($this->companyId($body), (int) ($body['import_id'] ?? 0));
        }, 'Bank statement auto-match completed.');
    }

    public function bankManualMatch()
    {
        return $this->run('standalone.banking.manual_match', function () {
            $body = $this->readJsonBody();
            return $this->ops->manualBankMatch(
                $this->companyId($body),
                (int) ($body['statement_line_id'] ?? 0),
                (int) ($body['ledger_entry_id'] ?? 0),
                (int) ($body['user_id'] ?? 0)
            );
        }, 'Bank line matched.');
    }

    public function bankFinalize($id = null)
    {
        return $this->run('standalone.banking.finalize', function () use ($id) {
            $body = $this->readJsonBody();
            return $this->ops->finalizeBankRecon($this->companyId($body), (int) $id, (int) ($body['user_id'] ?? 0));
        }, 'Reconciliation finalized.');
    }

    public function bankUnreconciled()
    {
        return $this->run('standalone.banking.unreconciled', function () {
            return $this->ops->bankUnreconciledReport($this->companyId(), $this->queryFilters());
        }, 'Unreconciled report loaded.');
    }

    public function listTaxRegister($tab = null)
    {
        return $this->run('standalone.tax.register.list', function () use ($tab) {
            return $this->ops->listTaxRegister($this->companyId(), (string) $tab, $this->queryFilters());
        }, 'Tax register loaded.');
    }

    public function saveTaxRegister($tab = null)
    {
        return $this->run('standalone.tax.register.save', function () use ($tab) {
            $body = $this->readJsonBody();
            return $this->ops->saveTaxRegister($this->companyId($body), (string) $tab, $body, (int) ($body['user_id'] ?? 0));
        }, 'Tax register saved.', 201);
    }

    public function listTaxRules()
    {
        return $this->run('standalone.tax.rules.list', function () {
            return $this->ops->listTaxRules($this->companyId(), $this->queryFilters());
        }, 'Tax rules loaded.');
    }

    public function getTaxRule($id = null)
    {
        return $this->run('standalone.tax.rules.get', function () use ($id) {
            return $this->ops->getTaxRule($this->companyId(), (int) $id);
        }, 'Tax rule loaded.');
    }

    public function saveTaxRule($id = null)
    {
        return $this->run('standalone.tax.rules.save', function () use ($id) {
            $body = $this->readJsonBody();
            if ($id !== null && (int) $id > 0) {
                $body['id'] = (int) $id;
            }
            $branchId = isset($body['branch_id']) ? (int) $body['branch_id'] : null;
            return $this->ops->saveTaxRule($this->companyId($body), $body, (int) ($body['user_id'] ?? 0), $branchId);
        }, 'Tax rule saved.', 201);
    }

    public function deleteTaxRule($id = null)
    {
        return $this->run('standalone.tax.rules.delete', function () use ($id) {
            $body = $this->readJsonBody();
            return $this->ops->deleteTaxRule($this->companyId($body), (int) $id, (int) ($body['user_id'] ?? 0));
        }, 'Tax rule deactivated.');
    }

    public function previewTaxRule()
    {
        return $this->run('standalone.tax.rules.preview', function () {
            $body = $this->readJsonBody();
            return $this->ops->previewTaxRule($this->companyId($body), $body);
        }, 'Tax preview calculated.');
    }

    public function setOpeningBalance($id = null)
    {
        return $this->run('standalone.opening.ledger', function () use ($id) {
            $body = $this->readJsonBody();
            $amount = isset($body['opening_balance']) ? $body['opening_balance'] : ($body['amount'] ?? 0);
            return $this->ops->setLedgerOpeningBalance(
                $this->companyId($body),
                (int) $id,
                $amount,
                (int) ($body['user_id'] ?? 0)
            );
        }, 'Opening balance updated.');
    }

    public function createOpeningVoucher()
    {
        return $this->run('standalone.opening.voucher', function () {
            $body = $this->readJsonBody();
            return $this->ops->createOpeningVoucher($this->companyId($body), $body, (int) ($body['user_id'] ?? 0));
        }, 'Opening voucher created.', 201);
    }

    public function openingBalanceWorksheet()
    {
        return $this->run('standalone.opening.worksheet', function () {
            return $this->ops->getOpeningBalanceWorksheet($this->companyId());
        }, 'Opening balance worksheet loaded.');
    }

    public function saveOpeningBalancesBulk()
    {
        return $this->run('standalone.opening.bulk', function () {
            $body = $this->readJsonBody();
            return $this->ops->saveOpeningBalancesBulk($this->companyId($body), $body, (int) ($body['user_id'] ?? 0));
        }, 'Opening balances saved.');
    }

    public function listInventory($tab = null)
    {
        return $this->run('standalone.inventory.list', function () use ($tab) {
            return $this->ops->listInventory($this->companyId(), (string) $tab, $this->queryFilters());
        }, 'Inventory data loaded.');
    }

    public function saveInventory($tab = null)
    {
        return $this->run('standalone.inventory.save', function () use ($tab) {
            $body = $this->readJsonBody();
            return $this->ops->saveInventory($this->companyId($body), (string) $tab, $body, (int) ($body['user_id'] ?? 0));
        }, 'Inventory record saved.', 201);
    }

    public function listAssets($tab = null)
    {
        return $this->run('standalone.assets.list', function () use ($tab) {
            return $this->ops->listAssets($this->companyId(), (string) $tab, $this->queryFilters());
        }, 'Assets data loaded.');
    }

    public function saveAsset($tab = null)
    {
        return $this->run('standalone.assets.save', function () use ($tab) {
            $body = $this->readJsonBody();
            return $this->ops->saveAsset($this->companyId($body), (string) $tab, $body, (int) ($body['user_id'] ?? 0));
        }, 'Asset record saved.', 201);
    }

    public function runDepreciation()
    {
        return $this->run('standalone.assets.depreciation', function () {
            $body = $this->readJsonBody();
            return $this->ops->runAssetDepreciation(
                $this->companyId($body),
                (int) ($body['user_id'] ?? 0),
                (string) ($body['period_end'] ?? '')
            );
        }, 'Depreciation run completed.');
    }

    public function listPayroll($tab = null)
    {
        return $this->run('standalone.payroll.list', function () use ($tab) {
            return $this->ops->listPayrollManual($this->companyId(), (string) $tab, $this->queryFilters());
        }, 'Payroll data loaded.');
    }

    public function savePayroll($tab = null)
    {
        return $this->run('standalone.payroll.save', function () use ($tab) {
            $body = $this->readJsonBody();
            return $this->ops->savePayrollManual($this->companyId($body), (string) $tab, $body, (int) ($body['user_id'] ?? 0));
        }, 'Payroll record saved.', 201);
    }

    public function activateFinancialYear($fiscalYear = null)
    {
        return $this->run('standalone.fy.activate', function () use ($fiscalYear) {
            $body = $this->readJsonBody();
            $fy = $fiscalYear !== null ? (string) $fiscalYear : (string) ($body['fiscal_year'] ?? '');
            return $this->ops->markActiveFinancialYear($this->companyId($body), $fy, (int) ($body['user_id'] ?? 0));
        }, 'Active financial year marked.');
    }

    public function activeFinancialYear()
    {
        return $this->run('standalone.fy.active', function () {
            return $this->ops->getActiveFinancialYear($this->companyId());
        }, 'Active financial year loaded.');
    }

    public function report($reportKey = null)
    {
        return $this->run('standalone.ops.reports', function () use ($reportKey) {
            return $this->ops->getOperationalReport($this->companyId(), (string) $reportKey, $this->queryFilters());
        }, 'Report loaded.');
    }

    protected function run($authEvent, $callback, $successMessage, $successStatus = 200)
    {
        $auth = $this->requireApiTokenIfConfigured('finance', $authEvent);
        if ($auth !== null) {
            return $auth;
        }

        try {
            $data = $callback();
            if ($data instanceof \CodeIgniter\HTTP\ResponseInterface) {
                return $data;
            }
            if ((int) $successStatus === 201) {
                return $this->response->setStatusCode(201)->setJSON(array(
                    'success' => true,
                    'message' => (string) $successMessage,
                    'data' => $data,
                    'errors' => array(),
                    'meta' => array('source_type' => 'manual', 'source_module' => 'finance'),
                ));
            }
            return $this->jsonSuccess(is_array($data) ? $data : array('result' => $data), $successMessage);
        } catch (\Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    protected function companyId(array $body = array())
    {
        $companyId = 0;
        if (!empty($body)) {
            $companyId = $this->resolveFinanceCompanyId($body);
        }
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getGet('company_id');
        }
        if ($companyId <= 0) {
            $companyId = (int) $this->request->getHeaderLine('X-Company-Id');
        }
        return $companyId > 0 ? $companyId : 1;
    }

    protected function queryFilters()
    {
        return array(
            'search' => (string) $this->request->getGet('search'),
            'status' => (string) $this->request->getGet('status'),
            'period' => (string) $this->request->getGet('period'),
            'from_date' => (string) $this->request->getGet('from_date'),
            'to_date' => (string) $this->request->getGet('to_date'),
            'date_from' => (string) $this->request->getGet('date_from'),
            'date_to' => (string) $this->request->getGet('date_to'),
            'page' => (int) $this->request->getGet('page'),
            'per_page' => (int) $this->request->getGet('per_page'),
            'branch_id' => (int) $this->request->getGet('branch_id'),
            'tab' => (string) $this->request->getGet('tab'),
        );
    }
}
