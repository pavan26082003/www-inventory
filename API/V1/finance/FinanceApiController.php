<?php

namespace Api\V1\Finance;

use App\Controllers\Finance\FinanceBaseController;
use App\Services\Finance\DashboardService;
use App\Services\Finance\FinanceCatalog;
use App\Services\Finance\FinanceContextService;
use App\Models\Finance\CompanyModel;

class FinanceApiController extends FinanceBaseController
{
    public function health()
    {
        return $this->ok(array('module' => 'finance', 'status' => 'ok', 'time' => date('c')));
    }

    public function bootstrap()
    {
        try {
            $context = $this->financeContext();
            $company = (new CompanyModel())->find((int) $context['company_id']);
            $years = (new CompanyModel())->years((int) $context['company_id']);
            return $this->ok(array(
                'context' => $this->publicContext($context),
                'navigation' => FinanceCatalog::navigation($context['modules']),
                'company' => $company,
                'years' => $years,
                'branches' => (new CompanyModel())->branches((int) $context['company_id']),
                'branch_options' => isset($context['branch_options']) ? $context['branch_options'] : array(),
                'valuation_method' => 'weighted_average',
            ));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function access()
    {
        return $this->ok($this->publicContext($this->financeContext()));
    }

    public function homeDashboard()
    {
        try {
            $this->requireModule('home');
            return $this->ok((new DashboardService())->home($this->financeContext()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function financeDashboard()
    {
        try {
            $this->requireModule('finance');
            return $this->ok((new DashboardService())->finance($this->financeContext()));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function search()
    {
        try {
            $context = $this->financeContext();
            $q = trim((string) ($this->request->getGet('q') ?? ''));
            $workspace = (string) ($this->request->getGet('workspace') ?? 'home');
            if (!in_array($workspace, array('home', 'finance', 'accounting'), true)) {
                $workspace = 'home';
            }
            $results = array();
            $ledgers = array();
            if ($q === '') {
                return $this->ok(array('results' => $results, 'ledgers' => $ledgers));
            }
            $like = '%' . $q . '%';
            $companyId = (int) $context['company_id'];
            $store = new \App\Models\Finance\FinanceStore();
            if ($workspace !== 'finance') {
                $ledgers = (new \App\Services\Finance\Masters\LedgerService())->listAll($context, $q);
                foreach (array_slice($ledgers, 0, 8) as $row) {
                    $results[] = array(
                        'kind' => 'Ledger',
                        'label' => (string) $row['name'],
                        'detail' => (string) ($row['group_name'] ?? ''),
                        'hash' => 'accounting/ledgers',
                    );
                }
                $ledgers = array_slice($ledgers, 0, 8);
            }
            if ($workspace !== 'accounting') {
                $docs = $store->all(
                    'SELECT doc_number, doc_type, party_name, status FROM fin_documents
                     WHERE company_id = ? AND (doc_number LIKE ? OR party_name LIKE ?)
                     ORDER BY id DESC LIMIT 12',
                    'iss',
                    array($companyId, $like, $like)
                );
                $pages = array(
                    'invoice' => 'invoices', 'quote' => 'quotes', 'sales_order' => 'sales-orders',
                    'credit_note' => 'credit-notes', 'bill' => 'bills', 'purchase_order' => 'purchase-orders',
                    'receipt' => 'payments-received', 'payment' => 'payments-made', 'expense' => 'expenses',
                );
                foreach ($docs as $row) {
                    $type = (string) $row['doc_type'];
                    $results[] = array(
                        'kind' => ucwords(str_replace('_', ' ', $type)),
                        'label' => (string) ($row['doc_number'] !== '' ? $row['doc_number'] : $type),
                        'detail' => trim((string) $row['party_name'] . ' ' . (string) $row['status']),
                        'hash' => 'finance/' . (isset($pages[$type]) ? $pages[$type] : 'documents'),
                    );
                }
            }
            return $this->ok(array('results' => $results, 'ledgers' => $ledgers));
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    public function saveFilter()
    {
        try {
            $input = $this->input();
            (new FinanceContextService())->rememberFilter(session(), (string) ($input['branch_id'] ?? ''), (int) ($input['financial_year_id'] ?? 0));
            $this->financeContext = null;
            return $this->ok($this->publicContext($this->financeContext()), 'Workspace filter saved.');
        } catch (\Throwable $e) {
            return $this->fail($e);
        }
    }

    protected function publicContext(array $context)
    {
        return array(
            'user_id' => (int) ($context['user_id'] ?? 0),
            'display_name' => (string) ($context['display_name'] ?? ''),
            'email' => (string) ($context['email'] ?? ''),
            'brand_id' => (string) ($context['brand_id'] ?? ''),
            'brand_name' => (string) ($context['brand_name'] ?? ''),
            'brand_logo_url' => (string) ($context['brand_logo_url'] ?? ''),
            'profile_photo_url' => (string) ($context['profile_photo_url'] ?? ''),
            'role_name' => (string) ($context['role_name'] ?? ''),
            'branch_options' => isset($context['branch_options']) ? $context['branch_options'] : array(),
            'company_id' => (int) ($context['company_id'] ?? 0),
            'modules' => $context['modules'] ?? array(),
            'abilities' => $context['abilities'] ?? array(),
            'branch_scope' => (string) ($context['branch_scope'] ?? ''),
            'launch_scope' => (string) ($context['launch_scope'] ?? ''),
            'active_branch_id' => (string) ($context['active_branch_id'] ?? ''),
            'authorized_branches' => $context['authorized_branches'] ?? array(),
            'financial_year_id' => (int) ($context['financial_year_id'] ?? 0),
            'is_current_owner' => !empty($context['is_current_owner']),
        );
    }
}
